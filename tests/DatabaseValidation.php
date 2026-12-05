<?php
/**
 * Validasi dataset dan integritas database SQLite.
 *     php tests/DatabaseValidation.php [--write]
 */
require dirname(__DIR__) . '/config/database.php';
$pdo = db();
$one = fn (string $sql) => $pdo->query($sql)->fetchColumn();
$checks = [];
$add = function (string $name, string $expected, $actual, bool $ok) use (&$checks) {
    $checks[] = [$name, $expected, (string) $actual, $ok];
    echo ($ok ? '[LULUS] ' : '[GAGAL] ') . "{$name}: {$actual}\n";
};

$n = (int) $one("SELECT COUNT(*) FROM alternatives WHERE code GLOB 'CP[0-9][0-9][0-9]' AND CAST(substr(code,3) AS INTEGER) BETWEEN 1 AND 100");
$add('Alternatif CP001–CP100', '100', $n, $n === 100);
$n = (int) $one('SELECT COUNT(*) FROM alternatives');
$add('Jumlah alternatif pada kondisi awal', '100', $n, $n === 100);
$n = (int) $one('SELECT COUNT(*) FROM (SELECT code FROM alternatives GROUP BY code COLLATE NOCASE HAVING COUNT(*) > 1)');
$add('Kode alternatif duplikat', '0', $n, $n === 0);
$n = (int) $one('SELECT COUNT(*) FROM criteria');
$add('Jumlah kriteria', '8', $n, $n === 8);
$b = (int) $one("SELECT COUNT(*) FROM criteria WHERE attribute = 'benefit'");
$c = (int) $one("SELECT COUNT(*) FROM criteria WHERE attribute = 'cost'");
$add('Atribut kriteria', '7 benefit, 1 cost', "{$b} benefit, {$c} cost", $b === 7 && $c === 1);
$add('Kriteria cost', 'C7', $one("SELECT group_concat(code) FROM criteria WHERE attribute = 'cost'"), $one("SELECT group_concat(code) FROM criteria WHERE attribute = 'cost'") === 'C7');
$n = (int) $one('SELECT COUNT(*) FROM assessments');
$add('Jumlah skor penilaian', '800', $n, $n === 800);
$n = (int) $one('SELECT COUNT(*) FROM (SELECT alternative_id FROM assessments GROUP BY alternative_id HAVING COUNT(*) = 8)');
$add('Alternatif dengan delapan skor', '100', $n, $n === 100);
$n = (int) $one('SELECT COUNT(*) FROM assessments WHERE score < 1 OR score > 5 OR score != CAST(score AS INTEGER)');
$add('Skor di luar rentang 1–5', '0', $n, $n === 0);
$min = $one('SELECT MIN(score) FROM assessments');
$max = $one('SELECT MAX(score) FROM assessments');
$add('Rentang skor aktual', '1 sampai 5', "{$min} sampai {$max}", (int) $min === 1 && (int) $max === 5);
$units = (int) $one('SELECT SUM(CAST(ROUND(d.weight * 10000) AS INTEGER)) FROM weight_details d JOIN weight_versions v ON v.id = d.weight_version_id WHERE v.is_active = 1');
$add('Total bobot versi aktif', '1,00', number_format($units / 10000, 2, ',', ''), $units === 10000);
$w = $one("SELECT group_concat(printf('%s=%.2f', c.code, d.weight), ' ') FROM weight_details d JOIN criteria c ON c.id = d.criterion_id JOIN weight_versions v ON v.id = d.weight_version_id WHERE v.version_no = 1 ORDER BY c.sort_order");
$add('Bobot rancangan penelitian (versi 1)', 'C1=0.20 C2=0.10 C3=0.10 C4=0.20 C5=0.15 C6=0.10 C7=0.08 C8=0.07', $w,
    $w === 'C1=0.20 C2=0.10 C3=0.10 C4=0.20 C5=0.15 C6=0.10 C7=0.08 C8=0.07');
$n = (int) $one('SELECT COUNT(*) FROM subcriteria');
$add('Subkriteria (8 kriteria × 5 skor)', '40', $n, $n === 40);
$n = (int) $one("SELECT COUNT(*) FROM users WHERE password_hash LIKE '$2y$%' AND length(password_hash) >= 60");
$t = (int) $one('SELECT COUNT(*) FROM users');
$add('Kata sandi tersimpan sebagai hash', "{$t} dari {$t} akun", "{$n} dari {$t} akun", $n === $t && $t >= 3);
$fk = $pdo->query('PRAGMA foreign_key_check')->fetchAll();
$add('PRAGMA foreign_key_check', '0 pelanggaran', count($fk) . ' pelanggaran', $fk === []);
$ic = $one('PRAGMA integrity_check');
$add('PRAGMA integrity_check', 'ok', $ic, $ic === 'ok');
$fkOn = (int) $one('PRAGMA foreign_keys');
$add('Foreign key aktif pada koneksi aplikasi', '1', $fkOn, $fkOn === 1);
$tables = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
$required = ['activity_logs', 'alternatives', 'assessments', 'calculation_runs', 'criteria', 'donation_batches', 'donation_decisions',
    'normalization_results', 'preference_results', 'subcriteria', 'system_settings', 'users', 'weight_details', 'weight_versions'];
$missing = array_diff($required, $tables);
$add('Empat belas tabel utama tersedia', '14 tabel', (14 - count($missing)) . ' tabel' . ($missing ? ' (kurang: ' . implode(', ', $missing) . ')' : ''), $missing === []);
try {
    $pdo->exec('INSERT INTO assessments (batch_id, alternative_id, criterion_id, score) VALUES (1, 1, 1, 3)');
    $dup = false;
} catch (PDOException $e) {
    $dup = true;
}
$add('Penilaian ganda (alternatif + kriteria + batch sama)', 'Ditolak UNIQUE constraint', $dup ? 'Ditolak' : 'Diterima', $dup);
try {
    $pdo->exec('UPDATE assessments SET score = 6 WHERE id = 1');
    $chk = false;
    $pdo->exec('UPDATE assessments SET score = 2 WHERE id = 1');
} catch (PDOException $e) {
    $chk = true;
}
$add('Skor 6 pada tingkat database', 'Ditolak CHECK constraint', $chk ? 'Ditolak' : 'Diterima', $chk);

$failed = count(array_filter($checks, fn ($c) => !$c[3]));
echo "\n" . count($checks) . ' pemeriksaan, ' . (count($checks) - $failed) . " lulus, {$failed} gagal.\n";
if (in_array('--write', $argv, true)) {
    $md = "# Validasi Database dan Dataset\n\nDijalankan: " . date('Y-m-d H:i:s') . ' · SQLite ' . $one('SELECT sqlite_version()')
        . "\n\nPerintah: `php tests/DatabaseValidation.php --write` terhadap `database/cagar_foundation.sqlite3` pada kondisi awal.\n\n"
        . "| No | Pemeriksaan | Diharapkan | Aktual | Status |\n|---:|---|---|---|---|\n";
    foreach ($checks as $i => $c) {
        $md .= '| ' . ($i + 1) . " | {$c[0]} | {$c[1]} | {$c[2]} | " . ($c[3] ? 'Lulus' : 'Gagal') . " |\n";
    }
    $md .= "\nRingkasan: " . count($checks) . ' pemeriksaan, ' . (count($checks) - $failed) . " lulus, {$failed} gagal.\n\n"
        . "Dataset adalah data uji penelitian (simulasi) dari Tabel 3.5, bukan hasil pendataan calon penerima nyata.\n";
    file_put_contents(dirname(__DIR__) . '/documentation/testing/validasi-database.md', $md);
}
exit($failed > 0 ? 1 : 0);
