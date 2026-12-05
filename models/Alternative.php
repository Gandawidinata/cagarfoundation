<?php
final class Alternative
{
    public const SORTABLE = [
        'code' => 'a.code', 'name' => 'a.name', 'need_type' => 'a.need_type', 'batch' => 'b.code',
        'status' => 'a.eligibility_status', 'registered_at' => 'a.registered_at',
    ];

    /** Pencarian, filter, sorting, dan pagination di sisi server. */
    public static function search(array $f, ?int $perPage = null): array
    {
        $where = ['a.is_archived = ?'];
        $params = [!empty($f['archived']) ? 1 : 0];
        if (($f['q'] ?? '') !== '') {
            $where[] = '(a.code LIKE ? OR a.name LIKE ? OR a.need_type LIKE ?)';
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $f['q']) . '%';
            array_push($params, $like, $like, $like);
        }
        if (!empty($f['batch'])) {
            $where[] = 'a.batch_id = ?';
            $params[] = (int) $f['batch'];
        }
        if (isset(ELIGIBILITY_LABELS[$f['status'] ?? ''])) {
            $where[] = 'a.eligibility_status = ?';
            $params[] = $f['status'];
        }
        $whereSql = implode(' AND ', $where);
        $whereSql = str_replace('LIKE ?', "LIKE ? ESCAPE '\\'", $whereSql);

        $count = db()->prepare("SELECT COUNT(*) FROM alternatives a WHERE {$whereSql}");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $sort = self::SORTABLE[$f['sort'] ?? 'code'] ?? 'a.code';
        $dir = strtolower($f['dir'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';
        $sql = "SELECT a.*, b.code AS batch_code, b.name AS batch_name,
                       (SELECT COUNT(*) FROM assessments s WHERE s.alternative_id = a.id AND s.batch_id = a.batch_id) AS score_count
                FROM alternatives a JOIN donation_batches b ON b.id = a.batch_id
                WHERE {$whereSql} ORDER BY {$sort} {$dir}, a.code ASC";
        $pager = null;
        if ($perPage !== null) {
            $pager = paginate($total, (int) ($f['page'] ?? 1), $perPage);
            $sql .= ' LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $pager['offset'];
        }
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return ['rows' => $stmt->fetchAll(), 'pager' => $pager, 'total' => $total];
    }

    public static function find(int $id): ?array
    {
        $stmt = db()->prepare(
            'SELECT a.*, b.code AS batch_code, b.name AS batch_name, b.donation_type, u.full_name AS verifier_name
             FROM alternatives a JOIN donation_batches b ON b.id = a.batch_id
             LEFT JOIN users u ON u.id = a.verified_by WHERE a.id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function findByCode(string $code): ?array
    {
        $stmt = db()->prepare('SELECT * FROM alternatives WHERE code = ? COLLATE NOCASE');
        $stmt->execute([$code]);
        return $stmt->fetch() ?: null;
    }

    /** Kode berikutnya mengikuti pola CPnnn (CP101, CP102, …). */
    public static function nextCode(): string
    {
        $max = 0;
        foreach (db()->query("SELECT code FROM alternatives WHERE code LIKE 'CP%'")->fetchAll(PDO::FETCH_COLUMN) as $code) {
            if (preg_match('/^CP(\d+)$/', $code, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }
        return 'CP' . str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);
    }

    public static function validate(array $d, ?int $ignoreId = null): array
    {
        $errors = [];
        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9-]{2,19}$/', $d['code'] ?? '')) {
            $errors['code'] = 'Kode 3–20 karakter, hanya huruf, angka, dan tanda hubung.';
        } else {
            $existing = self::findByCode($d['code']);
            if ($existing && (int) $existing['id'] !== $ignoreId) {
                $errors['code'] = 'Kode alternatif sudah digunakan.';
            }
        }
        $name = $d['name'] ?? '';
        if (mb_strlen($name) < 3 || mb_strlen($name) > 100) {
            $errors['name'] = 'Identitas alternatif 3–100 karakter.';
        }
        $need = $d['need_type'] ?? '';
        if (mb_strlen($need) < 3 || mb_strlen($need) > 100) {
            $errors['need_type'] = 'Jenis kebutuhan barang 3–100 karakter.';
        }
        if (empty($d['batch_id']) || !Batch::find((int) $d['batch_id'])) {
            $errors['batch_id'] = 'Pilih batch donasi yang tersedia.';
        }
        $date = $d['registered_at'] ?? '';
        $dt = DateTime::createFromFormat('Y-m-d', $date);
        if (!$dt || $dt->format('Y-m-d') !== $date) {
            $errors['registered_at'] = 'Tanggal pendataan tidak valid.';
        } elseif ($date > date('Y-m-d')) {
            $errors['registered_at'] = 'Tanggal pendataan tidak boleh melewati hari ini.';
        }
        return $errors;
    }

    public static function create(array $d): int
    {
        $stmt = db()->prepare(
            'INSERT INTO alternatives (code, name, need_type, batch_id, registered_at) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([strtoupper($d['code']), $d['name'], $d['need_type'], (int) $d['batch_id'], $d['registered_at']]);
        return (int) db()->lastInsertId();
    }

    public static function update(int $id, array $d): void
    {
        $stmt = db()->prepare(
            "UPDATE alternatives SET code = ?, name = ?, need_type = ?, batch_id = ?, registered_at = ?,
                    updated_at = datetime('now','localtime') WHERE id = ?"
        );
        $stmt->execute([strtoupper($d['code']), $d['name'], $d['need_type'], (int) $d['batch_id'], $d['registered_at'], $id]);
        // Skor mengikuti batch alternatif agar tidak ada penilaian tertinggal di batch lama.
        db()->prepare('UPDATE assessments SET batch_id = ? WHERE alternative_id = ?')->execute([(int) $d['batch_id'], $id]);
    }

    public static function setArchived(int $id, bool $archived): void
    {
        db()->prepare("UPDATE alternatives SET is_archived = ?, updated_at = datetime('now','localtime') WHERE id = ?")
            ->execute([$archived ? 1 : 0, $id]);
    }

    public static function delete(int $id): void
    {
        db()->prepare('DELETE FROM alternatives WHERE id = ?')->execute([$id]);
    }

    public static function verify(int $id, string $status, string $note, int $userId): void
    {
        $stmt = db()->prepare(
            "UPDATE alternatives SET eligibility_status = ?, verification_note = ?, verified_by = ?,
                    verified_at = datetime('now','localtime'), updated_at = datetime('now','localtime') WHERE id = ?"
        );
        $stmt->execute([$status, $note, $userId, $id]);
    }

    public static function scores(int $id): array
    {
        $stmt = db()->prepare(
            'SELECT c.id AS criterion_id, c.code, c.name, c.attribute, s.score, sc.label, s.updated_at
             FROM criteria c
             LEFT JOIN assessments s ON s.criterion_id = c.id AND s.alternative_id = ?
             LEFT JOIN subcriteria sc ON sc.criterion_id = c.id AND sc.score = s.score
             ORDER BY c.sort_order'
        );
        $stmt->execute([$id]);
        return $stmt->fetchAll();
    }

    public static function counts(): array
    {
        $row = db()->query(
            "SELECT COUNT(*) AS total,
                    SUM(eligibility_status = 'layak') AS layak,
                    SUM(eligibility_status = 'menunggu') AS menunggu,
                    SUM(eligibility_status = 'tidak_layak') AS tidak_layak
             FROM alternatives WHERE is_archived = 0"
        )->fetch();
        return array_map('intval', $row);
    }
}
