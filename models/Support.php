<?php
/** Model pendukung: pengaturan sistem, log aktivitas, dan batch donasi. */

final class Setting
{
    private static ?array $cache = null;

    public static function get(string $key, string $default = ''): string
    {
        if (self::$cache === null) {
            self::$cache = db()->query('SELECT setting_key, setting_value FROM system_settings')->fetchAll(PDO::FETCH_KEY_PAIR);
        }
        return self::$cache[$key] ?? $default;
    }

    public static function set(string $key, string $value): void
    {
        $stmt = db()->prepare(
            "INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?)
             ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value, updated_at = datetime('now','localtime')"
        );
        $stmt->execute([$key, $value]);
        self::$cache = null;
    }
}

final class ActivityLog
{
    public static function record(string $action, string $entity = '', ?int $entityId = null, string $description = '', ?int $userId = -1): void
    {
        if ($userId === -1) {
            $userId = $_SESSION['user_id'] ?? null;
        }
        try {
            $stmt = db()->prepare(
                'INSERT INTO activity_logs (user_id, action, entity, entity_id, description, ip_address) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$userId, $action, $entity, $entityId, mb_substr($description, 0, 500), client_ip()]);
        } catch (Throwable $e) {
            app_log('Gagal mencatat aktivitas: ' . $e->getMessage());
        }
    }

    public static function recent(int $limit = 8, bool $operationalOnly = true): array
    {
        $where = $operationalOnly ? "WHERE l.action NOT IN ('login','logout','login_gagal','akses_ditolak')" : '';
        $stmt = db()->prepare(
            "SELECT l.*, u.full_name, u.role FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id
             {$where} ORDER BY l.id DESC LIMIT ?"
        );
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    public static function forEntity(string $entity, int $entityId, int $limit = 20): array
    {
        $stmt = db()->prepare(
            'SELECT l.*, u.full_name FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id
             WHERE l.entity = ? AND l.entity_id = ? ORDER BY l.id DESC LIMIT ?'
        );
        $stmt->execute([$entity, $entityId, $limit]);
        return $stmt->fetchAll();
    }
}

final class Batch
{
    public static function all(): array
    {
        return db()->query(
            'SELECT b.*, (SELECT COUNT(*) FROM alternatives a WHERE a.batch_id = b.id AND a.is_archived = 0) AS alternative_count
             FROM donation_batches b ORDER BY b.id'
        )->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM donation_batches WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function findByCode(string $code): ?array
    {
        $stmt = db()->prepare('SELECT * FROM donation_batches WHERE code = ? COLLATE NOCASE');
        $stmt->execute([$code]);
        return $stmt->fetch() ?: null;
    }

    /** Batch yang dipilih pengguna (tersimpan di sesi), atau batch pertama. */
    public static function current(): ?array
    {
        $requested = (int) ($_GET['batch'] ?? 0);
        if ($requested > 0 && self::find($requested)) {
            $_SESSION['batch_id'] = $requested;
        }
        $batch = !empty($_SESSION['batch_id']) ? self::find((int) $_SESSION['batch_id']) : null;
        if (!$batch) {
            $batch = db()->query('SELECT * FROM donation_batches ORDER BY id LIMIT 1')->fetch() ?: null;
        }
        return $batch;
    }

    public static function validate(array $data, ?int $ignoreId = null): array
    {
        $errors = [];
        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{2,29}$/', $data['code'])) {
            $errors['code'] = 'Kode batch 3–30 karakter: huruf, angka, titik, atau tanda hubung.';
        } else {
            $existing = self::findByCode($data['code']);
            if ($existing && (int) $existing['id'] !== $ignoreId) {
                $errors['code'] = 'Kode batch sudah digunakan.';
            }
        }
        if (mb_strlen($data['name']) < 3 || mb_strlen($data['name']) > 100) {
            $errors['name'] = 'Nama batch 3–100 karakter.';
        }
        if (mb_strlen($data['donation_type']) < 3 || mb_strlen($data['donation_type']) > 100) {
            $errors['donation_type'] = 'Jenis donasi 3–100 karakter.';
        }
        if (!ctype_digit((string) $data['quota']) || (int) $data['quota'] > 100000) {
            $errors['quota'] = 'Kuota harus bilangan bulat 0 atau lebih.';
        }
        if (mb_strlen($data['period_label']) > 60) {
            $errors['period_label'] = 'Periode maksimal 60 karakter.';
        }
        return $errors;
    }

    public static function create(array $data): int
    {
        $stmt = db()->prepare(
            'INSERT INTO donation_batches (code, name, donation_type, quota, period_label, notes) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([strtoupper($data['code']), $data['name'], $data['donation_type'], (int) $data['quota'], $data['period_label'], $data['notes'] ?? '']);
        return (int) db()->lastInsertId();
    }

    public static function setQuota(int $id, int $quota): void
    {
        $stmt = db()->prepare("UPDATE donation_batches SET quota = ?, updated_at = datetime('now','localtime') WHERE id = ?");
        $stmt->execute([$quota, $id]);
    }
}
