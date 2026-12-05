<?php
/**
 * Menghubungkan data di database dengan SAWService:
 * menghimpun masukan, menyaring kelayakan, menyimpan satu rangkaian perhitungan
 * dalam transaction, serta mengelola kuota dan keputusan pengurus.
 */
final class SelectionService
{
    private SAWService $saw;

    public function __construct(?SAWService $saw = null)
    {
        $this->saw = $saw ?? new SAWService();
    }

    public function settings(): array
    {
        $tie = Setting::get('tie_breaker', 'none');
        return [
            'tie_breaker'  => isset(SAWService::TIE_BREAKERS[$tie]) ? $tie : 'none',
            'min_c5_score' => min(5, max(1, (int) Setting::get('min_c5_score', '1'))),
        ];
    }

    /**
     * Menghimpun masukan satu batch dan memisahkan alternatif yang ikut
     * diperingkat dari yang ditahan/dikeluarkan beserta alasannya.
     */
    public function gather(array $batch): array
    {
        $settings = $this->settings();
        $version = Criterion::activeVersion();
        $criteria = [];
        $c5Id = null;
        foreach (Criterion::all() as $c) {
            $criteria[(int) $c['id']] = [
                'code' => $c['code'], 'name' => $c['name'], 'attribute' => $c['attribute'],
                'weight' => (float) $c['weight'],
            ];
            if ($c['code'] === 'C5') {
                $c5Id = (int) $c['id'];
            }
        }

        $stmt = db()->prepare(
            'SELECT a.id, a.code, a.name, a.need_type, a.eligibility_status, a.verification_note, a.registered_at
             FROM alternatives a WHERE a.batch_id = ? AND a.is_archived = 0 ORDER BY a.code'
        );
        $stmt->execute([$batch['id']]);
        $alternatives = [];
        foreach ($stmt as $row) {
            $row['scores'] = [];
            $alternatives[(int) $row['id']] = $row;
        }
        $stmt = db()->prepare(
            'SELECT s.alternative_id, s.criterion_id, s.score FROM assessments s
             JOIN alternatives a ON a.id = s.alternative_id
             WHERE s.batch_id = ? AND a.batch_id = ? AND a.is_archived = 0'
        );
        $stmt->execute([$batch['id'], $batch['id']]);
        foreach ($stmt as $row) {
            $alternatives[(int) $row['alternative_id']]['scores'][(int) $row['criterion_id']] = (int) $row['score'];
        }

        $eligible = [];
        $excluded = [];
        foreach ($alternatives as $id => $alt) {
            $complete = count(array_intersect_key($alt['scores'], $criteria)) === count($criteria);
            $reason = null;
            if ($alt['eligibility_status'] === 'tidak_layak') {
                $reason = 'Tidak layak';
            } elseif ($alt['eligibility_status'] === 'menunggu') {
                $reason = 'Menunggu verifikasi kelayakan';
            } elseif (!$complete) {
                $reason = 'Skor belum lengkap (' . count($alt['scores']) . '/' . count($criteria) . ')';
            } elseif ($c5Id !== null && $alt['scores'][$c5Id] < $settings['min_c5_score']) {
                $reason = 'Kesesuaian barang (C5) di bawah batas minimum ' . $settings['min_c5_score'];
            }
            if ($reason === null) {
                $eligible[$id] = ['code' => $alt['code'], 'scores' => $alt['scores'], 'registered_at' => $alt['registered_at']];
            } else {
                $excluded[$id] = ['code' => $alt['code'], 'name' => $alt['name'], 'reason' => $reason];
            }
        }

        return [
            'batch' => $batch, 'settings' => $settings, 'version' => $version,
            'criteria' => $criteria, 'alternatives' => $alternatives,
            'eligible' => $eligible, 'excluded' => $excluded,
        ];
    }

    /** Perhitungan langsung dari data terkini (belum disimpan). */
    public function preview(array $batch): array
    {
        $data = $this->gather($batch);
        $out = ['data' => $data, 'result' => null, 'error' => null];
        try {
            $out['result'] = $this->saw->calculate($data['eligible'], $data['criteria'], [
                'quota' => (int) $batch['quota'], 'tie_breaker' => $data['settings']['tie_breaker'],
            ]);
        } catch (InvalidArgumentException $e) {
            $out['error'] = $e->getMessage();
        }
        return $out;
    }

    private function hashInputs(array $data): string
    {
        return sha1(json_encode([
            $data['eligible'], $data['criteria'], $data['settings'], (int) ($data['version']['id'] ?? 0),
        ]));
    }

    /** Menjalankan SAW dan menyimpan seluruh hasil dalam satu transaction. */
    public function run(array $batch, int $userId): int
    {
        $data = $this->gather($batch);
        if (!$data['version']) {
            throw new InvalidArgumentException('Versi bobot aktif belum tersedia.');
        }
        if ($data['eligible'] === []) {
            throw new InvalidArgumentException('Batch ini belum memiliki alternatif layak dengan skor lengkap untuk dihitung.');
        }
        $result = $this->saw->calculate($data['eligible'], $data['criteria'], [
            'quota' => (int) $batch['quota'], 'tie_breaker' => $data['settings']['tie_breaker'],
        ]);

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE calculation_runs SET is_latest = 0 WHERE batch_id = ?')->execute([$batch['id']]);
            $pdo->prepare(
                'INSERT INTO calculation_runs (batch_id, weight_version_id, run_by, alternative_count, excluded_count,
                    quota_snapshot, tie_breaker, min_c5_score, input_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $batch['id'], $data['version']['id'], $userId, $result['count'], count($data['excluded']),
                (int) $batch['quota'], $data['settings']['tie_breaker'], $data['settings']['min_c5_score'],
                $this->hashInputs($data),
            ]);
            $runId = (int) $pdo->lastInsertId();

            $norm = $pdo->prepare(
                'INSERT INTO normalization_results (run_id, alternative_id, criterion_id, raw_score, reference_value,
                    normalized_value, weight, weighted_value) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $pref = $pdo->prepare(
                'INSERT INTO preference_results (run_id, alternative_id, preference_value, rank, position, is_tied, within_quota)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($result['rows'] as $aid => $row) {
                foreach ($data['criteria'] as $cid => $criterion) {
                    $norm->execute([
                        $runId, $aid, $cid, $row['scores'][$cid], $result['references'][$cid]['reference'],
                        $row['normalized'][$cid], $criterion['weight'], $row['weighted'][$cid],
                    ]);
                }
                $pref->execute([
                    $runId, $aid, $row['preference'], $row['rank'], $row['position'],
                    $row['is_tied'] ? 1 : 0, $row['within_quota'] ? 1 : 0,
                ]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        return $runId;
    }

    public function latestRun(int $batchId): ?array
    {
        $stmt = db()->prepare(
            'SELECT r.*, u.full_name AS runner, v.version_no, v.label AS weight_label
             FROM calculation_runs r LEFT JOIN users u ON u.id = r.run_by
             JOIN weight_versions v ON v.id = r.weight_version_id
             WHERE r.batch_id = ? AND r.is_latest = 1 ORDER BY r.id DESC LIMIT 1'
        );
        $stmt->execute([$batchId]);
        return $stmt->fetch() ?: null;
    }

    public function runHistory(int $batchId, int $limit = 10): array
    {
        $stmt = db()->prepare(
            'SELECT r.*, u.full_name AS runner, v.version_no FROM calculation_runs r
             LEFT JOIN users u ON u.id = r.run_by JOIN weight_versions v ON v.id = r.weight_version_id
             WHERE r.batch_id = ? ORDER BY r.id DESC LIMIT ?'
        );
        $stmt->execute([$batchId, $limit]);
        return $stmt->fetchAll();
    }

    /** Apakah data masukan berubah sejak perhitungan terakhir disimpan. */
    public function isStale(array $batch, array $run): bool
    {
        return $this->hashInputs($this->gather($batch)) !== $run['input_hash'];
    }

    /** Hasil pemeringkatan tersimpan beserta keputusan terkini, urut posisi. */
    public function results(int $runId): array
    {
        $stmt = db()->prepare(
            "SELECT p.*, a.code, a.name, a.need_type, a.eligibility_status,
                    d.status AS decision_status, d.note AS decision_note, d.decided_at, du.full_name AS decider
             FROM preference_results p
             JOIN alternatives a ON a.id = p.alternative_id
             LEFT JOIN donation_decisions d ON d.run_id = p.run_id AND d.alternative_id = p.alternative_id AND d.is_current = 1
             LEFT JOIN users du ON du.id = d.decided_by
             WHERE p.run_id = ? ORDER BY p.position"
        );
        $stmt->execute([$runId]);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $row['status'] = self::statusOf($row);
        }
        return $rows;
    }

    /**
     * Status seleksi yang ditampilkan. Nilai SAW hanya menghasilkan rekomendasi;
     * "disetujui"/"tidak_disetujui" hanya berasal dari keputusan pengurus.
     */
    public static function statusOf(array $row): string
    {
        if (in_array($row['decision_status'] ?? null, ['disetujui', 'tidak_disetujui'], true)) {
            return $row['decision_status'];
        }
        return (int) $row['within_quota'] === 1 ? 'direkomendasikan' : 'menunggu';
    }

    /** Matriks tersimpan satu run: [altId => [criterionId => baris normalisasi]]. */
    public function runMatrix(int $runId): array
    {
        $stmt = db()->prepare('SELECT * FROM normalization_results WHERE run_id = ?');
        $stmt->execute([$runId]);
        $out = [];
        foreach ($stmt as $row) {
            $out[(int) $row['alternative_id']][(int) $row['criterion_id']] = $row;
        }
        return $out;
    }

    /** Kriteria dan bobot sebagaimana tersimpan pada run (snapshot). */
    public function runCriteria(int $runId): array
    {
        $stmt = db()->prepare(
            'SELECT c.id, c.code, c.name, c.attribute, n.weight, n.reference_value,
                    MAX(n.raw_score) AS max_score, MIN(n.raw_score) AS min_score
             FROM normalization_results n JOIN criteria c ON c.id = n.criterion_id
             WHERE n.run_id = ? GROUP BY c.id ORDER BY c.sort_order'
        );
        $stmt->execute([$runId]);
        $out = [];
        foreach ($stmt as $row) {
            $out[(int) $row['id']] = $row;
        }
        return $out;
    }

    /** Mengubah kuota batch dan memperbarui tanda rekomendasi pada perhitungan terakhir. */
    public function setQuota(array $batch, int $quota): void
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            Batch::setQuota((int) $batch['id'], $quota);
            $run = $this->latestRun((int) $batch['id']);
            if ($run) {
                $basis = $run['tie_breaker'] === 'none' ? 'rank' : 'position';
                $pdo->prepare("UPDATE preference_results SET within_quota = CASE WHEN ? > 0 AND {$basis} <= ? THEN 1 ELSE 0 END WHERE run_id = ?")
                    ->execute([$quota, $quota, $run['id']]);
                $pdo->prepare('UPDATE calculation_runs SET quota_snapshot = ? WHERE id = ?')->execute([$quota, $run['id']]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Mencatat keputusan pengurus; keputusan sebelumnya tetap tersimpan sebagai riwayat. */
    public function decide(array $run, int $alternativeId, string $status, string $note, int $userId): void
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE donation_decisions SET is_current = 0 WHERE run_id = ? AND alternative_id = ?')
                ->execute([$run['id'], $alternativeId]);
            $pdo->prepare(
                'INSERT INTO donation_decisions (run_id, batch_id, alternative_id, status, note, decided_by) VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([$run['id'], $run['batch_id'], $alternativeId, $status, $note, $userId]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function decisionHistory(int $batchId, int $limit = 50): array
    {
        $stmt = db()->prepare(
            'SELECT d.*, a.code, a.name, u.full_name AS decider FROM donation_decisions d
             JOIN alternatives a ON a.id = d.alternative_id LEFT JOIN users u ON u.id = d.decided_by
             WHERE d.batch_id = ? ORDER BY d.id DESC LIMIT ?'
        );
        $stmt->execute([$batchId, $limit]);
        return $stmt->fetchAll();
    }

    public function decisionCounts(int $runId): array
    {
        $counts = ['menunggu' => 0, 'direkomendasikan' => 0, 'disetujui' => 0, 'tidak_disetujui' => 0];
        foreach ($this->results($runId) as $row) {
            $counts[$row['status']]++;
        }
        return $counts;
    }

    /** Menyimpan skor satu alternatif (8 kriteria) dan mencatat koreksinya. */
    public function saveScores(array $alternative, array $scores, int $userId): array
    {
        $criteria = Criterion::all();
        $clean = [];
        $errors = [];
        foreach ($criteria as $c) {
            $raw = $scores[$c['id']] ?? '';
            if ($raw === '' || $raw === null) {
                $errors[] = "Skor {$c['code']} belum diisi.";
                continue;
            }
            if (!ctype_digit((string) $raw) || (int) $raw < SAWService::SCORE_MIN || (int) $raw > SAWService::SCORE_MAX) {
                $errors[] = "Skor {$c['code']} harus bilangan bulat 1–5.";
                continue;
            }
            $clean[(int) $c['id']] = (int) $raw;
        }
        if ($errors !== []) {
            return $errors;
        }

        $pdo = db();
        $old = [];
        $stmt = $pdo->prepare('SELECT criterion_id, score FROM assessments WHERE alternative_id = ? AND batch_id = ?');
        $stmt->execute([$alternative['id'], $alternative['batch_id']]);
        foreach ($stmt as $row) {
            $old[(int) $row['criterion_id']] = (int) $row['score'];
        }

        $pdo->beginTransaction();
        try {
            $upsert = $pdo->prepare(
                "INSERT INTO assessments (batch_id, alternative_id, criterion_id, score, assessed_by) VALUES (?, ?, ?, ?, ?)
                 ON CONFLICT(batch_id, alternative_id, criterion_id)
                 DO UPDATE SET score = excluded.score, assessed_by = excluded.assessed_by, updated_at = datetime('now','localtime')"
            );
            $changes = [];
            foreach ($criteria as $c) {
                $cid = (int) $c['id'];
                if (($old[$cid] ?? null) === $clean[$cid]) {
                    continue;
                }
                $upsert->execute([$alternative['batch_id'], $alternative['id'], $cid, $clean[$cid], $userId]);
                $changes[] = $c['code'] . ': ' . ($old[$cid] ?? '–') . '→' . $clean[$cid];
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        if ($changes !== []) {
            ActivityLog::record(
                $old === [] ? 'penilaian_simpan' : 'penilaian_koreksi', 'alternative', (int) $alternative['id'],
                ($old === [] ? 'Penilaian ' : 'Koreksi skor ') . $alternative['code'] . ' (' . implode(', ', $changes) . ').'
            );
        }
        return [];
    }
}
