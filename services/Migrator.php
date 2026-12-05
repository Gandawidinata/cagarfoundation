<?php
/**
 * Menjalankan berkas migration (.sql / .php) secara berurutan, satu kali per berkas.
 * Aman dijalankan ulang: berkas yang sudah tercatat dilewati dan seluruh
 * perintah seed memakai INSERT OR IGNORE.
 */
final class Migrator
{
    public static function dir(): string
    {
        return dirname(__DIR__) . '/database/migrations';
    }

    /** @return string[] nama berkas yang baru dijalankan */
    public static function run(PDO $pdo): array
    {
        $pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (
            version TEXT PRIMARY KEY,
            applied_at TEXT NOT NULL DEFAULT (datetime(\'now\',\'localtime\'))
        )');
        $applied = $pdo->query('SELECT version FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
        $files = array_merge(glob(self::dir() . '/*.sql') ?: [], glob(self::dir() . '/*.php') ?: []);
        usort($files, fn ($a, $b) => strcmp(basename($a), basename($b)));

        $ran = [];
        foreach ($files as $file) {
            $version = basename($file);
            if (in_array($version, $applied, true)) {
                continue;
            }
            $pdo->beginTransaction();
            try {
                if (str_ends_with($version, '.sql')) {
                    $pdo->exec(file_get_contents($file));
                } else {
                    $migration = require $file;
                    $migration($pdo);
                }
                $stmt = $pdo->prepare('INSERT INTO schema_migrations (version) VALUES (?)');
                $stmt->execute([$version]);
                $pdo->commit();
                $ran[] = $version;
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw new RuntimeException("Migration {$version} gagal: " . $e->getMessage(), 0, $e);
            }
        }
        return $ran;
    }

    /** Dipanggil saat aplikasi dimuat: hanya bekerja bila ada migration yang belum dijalankan. */
    public static function ensure(PDO $pdo): void
    {
        $count = 0;
        try {
            $count = (int) $pdo->query('SELECT COUNT(*) FROM schema_migrations')->fetchColumn();
        } catch (PDOException $e) {
            $count = -1;
        }
        $files = count(glob(self::dir() . '/*.sql') ?: []) + count(glob(self::dir() . '/*.php') ?: []);
        if ($count !== $files) {
            self::run($pdo);
        }
    }
}
