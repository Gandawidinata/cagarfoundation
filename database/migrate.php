<?php
/**
 * Menjalankan migration dari command line:
 *     php database/migrate.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Hanya dapat dijalankan melalui command line.');
}
require dirname(__DIR__) . '/config/database.php';
require dirname(__DIR__) . '/services/Migrator.php';

$ran = Migrator::run(db());
echo $ran ? "Migration dijalankan:\n - " . implode("\n - ", $ran) . "\n" : "Tidak ada migration baru.\n";

$pdo = db();
printf(
    "Alternatif: %d | Kriteria: %d | Skor: %d | Total bobot aktif: %.2f\n",
    $pdo->query('SELECT COUNT(*) FROM alternatives')->fetchColumn(),
    $pdo->query('SELECT COUNT(*) FROM criteria')->fetchColumn(),
    $pdo->query('SELECT COUNT(*) FROM assessments')->fetchColumn(),
    $pdo->query('SELECT COALESCE(SUM(d.weight),0) FROM weight_details d JOIN weight_versions v ON v.id = d.weight_version_id WHERE v.is_active = 1')->fetchColumn()
);
