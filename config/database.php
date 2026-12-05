<?php
/**
 * Koneksi PDO SQLite. Berkas database berada di luar direktori public.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function path(): string
    {
        // CAGAR_DB hanya dipakai saat pengujian agar database utama tidak tersentuh.
        $override = getenv('CAGAR_DB');
        if (is_string($override) && $override !== '') {
            return $override;
        }
        return dirname(__DIR__) . '/database/cagar_foundation.sqlite3';
    }

    public static function connection(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }
        $dir = dirname(self::path());
        if (!is_dir($dir) || !is_writable($dir)) {
            throw new RuntimeException('Direktori database tidak dapat ditulis oleh PHP.');
        }
        if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            throw new RuntimeException('Ekstensi PDO SQLite belum aktif pada PHP.');
        }

        $pdo = new PDO('sqlite:' . self::path());
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA journal_mode = WAL');
        $pdo->exec('PRAGMA busy_timeout = 5000');

        return self::$pdo = $pdo;
    }

    /** Menutup koneksi (dipakai sebelum restore database). */
    public static function disconnect(): void
    {
        self::$pdo = null;
    }
}

function db(): PDO
{
    return Database::connection();
}
