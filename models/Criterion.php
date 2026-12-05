<?php
/** Kriteria, subkriteria, dan versi bobot. */
final class Criterion
{
    public static function activeVersion(): ?array
    {
        return db()->query(
            'SELECT v.*, u.full_name AS author FROM weight_versions v LEFT JOIN users u ON u.id = v.created_by
             WHERE v.is_active = 1 ORDER BY v.version_no DESC LIMIT 1'
        )->fetch() ?: null;
    }

    /** Kriteria beserta bobot versi tertentu (bawaan: versi aktif). */
    public static function all(?int $versionId = null): array
    {
        $versionId ??= (int) (self::activeVersion()['id'] ?? 0);
        $stmt = db()->prepare(
            'SELECT c.*, d.weight FROM criteria c
             LEFT JOIN weight_details d ON d.criterion_id = c.id AND d.weight_version_id = ?
             ORDER BY c.sort_order'
        );
        $stmt->execute([$versionId]);
        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM criteria WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function updateInfo(int $id, string $description, string $indicator): void
    {
        db()->prepare("UPDATE criteria SET description = ?, indicator = ?, updated_at = datetime('now','localtime') WHERE id = ?")
            ->execute([$description, $indicator, $id]);
    }

    /** @return array<int,array<int,array>> [criterionId => [score => row]] */
    public static function subcriteria(): array
    {
        $out = [];
        foreach (db()->query('SELECT * FROM subcriteria ORDER BY criterion_id, score') as $row) {
            $out[(int) $row['criterion_id']][(int) $row['score']] = $row;
        }
        return $out;
    }

    public static function updateSubcriteria(int $criterionId, array $labels): void
    {
        $stmt = db()->prepare(
            "UPDATE subcriteria SET label = ?, updated_at = datetime('now','localtime') WHERE criterion_id = ? AND score = ?"
        );
        foreach ($labels as $score => $label) {
            $stmt->execute([$label, $criterionId, (int) $score]);
        }
    }

    public static function versions(): array
    {
        $versions = db()->query(
            'SELECT v.*, u.full_name AS author FROM weight_versions v LEFT JOIN users u ON u.id = v.created_by
             ORDER BY v.version_no DESC'
        )->fetchAll();
        $details = [];
        foreach (db()->query(
            'SELECT d.weight_version_id, c.code, d.weight FROM weight_details d JOIN criteria c ON c.id = d.criterion_id ORDER BY c.sort_order'
        ) as $row) {
            $details[(int) $row['weight_version_id']][$row['code']] = (float) $row['weight'];
        }
        foreach ($versions as &$v) {
            $v['weights'] = $details[(int) $v['id']] ?? [];
        }
        return $versions;
    }

    /**
     * Validasi bobot: tiap bobot > 0, paling banyak 4 angka desimal, total tepat 1,00.
     * @param array<int,string> $input [criterionId => teks bobot]
     * @return array{weights:array<int,float>,errors:string[],total:float}
     */
    public static function validateWeights(array $input): array
    {
        $errors = [];
        $weights = [];
        $units = 0; // dijumlahkan dalam satuan 1/10000 agar pemeriksaan total tidak terganggu pecahan biner
        foreach (self::all() as $criterion) {
            $raw = str_replace(',', '.', trim((string) ($input[$criterion['id']] ?? '')));
            if ($raw === '' || !is_numeric($raw)) {
                $errors[] = "Bobot {$criterion['code']} harus berupa angka.";
                continue;
            }
            $value = (float) $raw;
            if ($value <= 0 || $value > 1) {
                $errors[] = "Bobot {$criterion['code']} harus lebih besar dari 0 dan paling besar 1.";
                continue;
            }
            if (abs($value * 10000 - round($value * 10000)) > 1e-6) {
                $errors[] = "Bobot {$criterion['code']} paling banyak 4 angka desimal.";
                continue;
            }
            $weights[(int) $criterion['id']] = round($value, 4);
            $units += (int) round($value * 10000);
        }
        $total = $units / 10000;
        if ($errors === [] && $units !== 10000) {
            $errors[] = 'Total bobot harus 1,00. Total saat ini ' . number_format($total, 4, ',', '.') . '.';
        }
        return ['weights' => $weights, 'errors' => $errors, 'total' => $total];
    }

    /** Menyimpan bobot sebagai versi baru dan mengaktifkannya. */
    public static function saveWeights(array $weights, string $label, string $note, int $userId): int
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $next = (int) $pdo->query('SELECT COALESCE(MAX(version_no), 0) + 1 FROM weight_versions')->fetchColumn();
            $pdo->exec('UPDATE weight_versions SET is_active = 0');
            $pdo->prepare('INSERT INTO weight_versions (version_no, label, note, is_active, created_by) VALUES (?, ?, ?, 1, ?)')
                ->execute([$next, $label, $note, $userId]);
            $versionId = (int) $pdo->lastInsertId();
            $stmt = $pdo->prepare('INSERT INTO weight_details (weight_version_id, criterion_id, weight) VALUES (?, ?, ?)');
            foreach ($weights as $criterionId => $weight) {
                $stmt->execute([$versionId, $criterionId, $weight]);
            }
            $pdo->commit();
            return $next;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
