<?php
/**
 * Backup dan restore database SQLite.
 *
 * Backup memakai WAL checkpoint lalu VACUUM INTO, sehingga salinan yang
 * dihasilkan konsisten dan memuat seluruh transaksi yang sudah di-commit.
 * Berkas backup disimpan di storage/backups (di luar direktori public).
 */
final class BackupService
{
    private const PATTERN = '/^cagar_foundation-\d{8}-\d{6}(-[a-z]+)?\.sqlite3$/';

    public static function dir(): string
    {
        return dirname(__DIR__) . '/storage/backups';
    }

    public static function create(string $suffix = ''): string
    {
        if (!is_dir(self::dir()) || !is_writable(self::dir())) {
            throw new RuntimeException('Direktori backup tidak dapat ditulis.');
        }
        $name = 'cagar_foundation-' . date('Ymd-His') . ($suffix !== '' ? '-' . $suffix : '') . '.sqlite3';
        $target = self::dir() . '/' . $name;
        $pdo = db();
        $pdo->exec('PRAGMA wal_checkpoint(TRUNCATE)');
        $pdo->exec('VACUUM INTO ' . $pdo->quote($target));
        self::prune();
        return $name;
    }

    public static function all(): array
    {
        $files = [];
        foreach (glob(self::dir() . '/*.sqlite3') ?: [] as $file) {
            if (preg_match(self::PATTERN, basename($file))) {
                $files[] = ['name' => basename($file), 'size' => filesize($file), 'time' => filemtime($file)];
            }
        }
        usort($files, fn ($a, $b) => $b['time'] <=> $a['time']);
        return $files;
    }

    /** Hanya nama berkas berpola backup yang diterima (mencegah path traversal). */
    public static function path(string $name): ?string
    {
        if (!preg_match(self::PATTERN, $name)) {
            return null;
        }
        $path = self::dir() . '/' . $name;
        return is_file($path) ? $path : null;
    }

    public static function restore(string $name): void
    {
        $source = self::path($name);
        if ($source === null) {
            throw new RuntimeException('Berkas backup tidak ditemukan.');
        }
        // Periksa integritas backup sebelum menimpa database aktif.
        $check = new PDO('sqlite:' . $source);
        $check->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $ok = $check->query('PRAGMA integrity_check')->fetchColumn() === 'ok'
            && (int) $check->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name IN ('users','alternatives','criteria','assessments')")->fetchColumn() === 4;
        $check = null;
        if (!$ok) {
            throw new RuntimeException('Berkas backup tidak lolos pemeriksaan integritas.');
        }

        self::create('prarestore');
        db()->exec('PRAGMA wal_checkpoint(TRUNCATE)');
        Database::disconnect();
        $target = Database::path();
        if (!copy($source, $target)) {
            throw new RuntimeException('Gagal menyalin berkas backup ke database aktif.');
        }
        foreach (['-wal', '-shm'] as $ext) {
            if (is_file($target . $ext)) {
                @unlink($target . $ext);
            }
        }
    }

    private static function prune(): void
    {
        $keep = (int) config('backup_keep');
        foreach (array_slice(self::all(), $keep) as $old) {
            @unlink(self::dir() . '/' . $old['name']);
        }
    }
}
