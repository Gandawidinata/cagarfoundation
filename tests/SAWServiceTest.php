<?php
/**
 * Uji mandiri SAWService.
 *     php tests/SAWServiceTest.php
 *
 * Nilai pembanding dihitung ulang oleh fungsi independen di berkas ini
 * (independentSaw) dan dicocokkan dengan Tabel 3.6 / 3.7 dokumen penelitian.
 * Dataset dibaca langsung dari database SQLite.
 */
require dirname(__DIR__) . '/config/database.php';
require dirname(__DIR__) . '/services/SAWService.php';

$results = [];
function check(string $name, bool $ok, string $detail = ''): void
{
    global $results;
    $results[] = [$name, $ok, $detail];
    echo ($ok ? '[LULUS] ' : '[GAGAL] ') . $name . ($detail !== '' ? " — {$detail}" : '') . "\n";
}
function expectException(callable $fn): bool
{
    try {
        $fn();
    } catch (InvalidArgumentException $e) {
        return true;
    }
    return false;
}

/** Implementasi pembanding yang ditulis terpisah dari SAWService. */
function independentSaw(array $matrix, array $weights, array $attributes): array
{
    $n = count($weights);
    $v = [];
    for ($j = 0; $j < $n; $j++) {
        $col = array_column($matrix, $j);
        $ref[$j] = $attributes[$j] === 'cost' ? min($col) : max($col);
    }
    foreach ($matrix as $code => $row) {
        $sum = 0.0;
        for ($j = 0; $j < $n; $j++) {
            $sum += $weights[$j] * ($attributes[$j] === 'cost' ? $ref[$j] / $row[$j] : $row[$j] / $ref[$j]);
        }
        $v[$code] = $sum;
    }
    return $v;
}

$pdo = db();
$criteria = [];
foreach ($pdo->query(
    'SELECT c.id, c.code, c.attribute, d.weight FROM criteria c
     JOIN weight_details d ON d.criterion_id = c.id
     JOIN weight_versions v ON v.id = d.weight_version_id AND v.version_no = 1
     ORDER BY c.sort_order'
) as $row) {
    $criteria[(int) $row['id']] = ['code' => $row['code'], 'attribute' => $row['attribute'], 'weight' => (float) $row['weight']];
}
$alternatives = [];
foreach ($pdo->query(
    "SELECT a.id, a.code, s.criterion_id, s.score FROM alternatives a
     JOIN assessments s ON s.alternative_id = a.id
     WHERE a.code BETWEEN 'CP001' AND 'CP100' AND length(a.code) = 5
     ORDER BY a.code, s.criterion_id"
) as $row) {
    $alternatives[(int) $row['id']]['code'] = $row['code'];
    $alternatives[(int) $row['id']]['scores'][(int) $row['criterion_id']] = (int) $row['score'];
}

$saw = new SAWService();
$res = $saw->calculate($alternatives, $criteria, ['quota' => 10]);
$byCode = [];
foreach ($res['rows'] as $row) {
    $byCode[$row['code']] = $row;
}

// --- Dataset -------------------------------------------------------------
check('Dataset berisi 100 alternatif CP001–CP100', count($alternatives) === 100, count($alternatives) . ' alternatif');
check('Delapan kriteria, 7 benefit dan 1 cost', count($criteria) === 8
    && count(array_filter($criteria, fn ($c) => $c['attribute'] === 'cost')) === 1);
check('Total bobot = 1,00', abs($res['weight_total'] - 1.0) < 1e-9, number_format($res['weight_total'], 2));

// --- Normalisasi ---------------------------------------------------------
$cp001 = $byCode['CP001'];
$ids = array_keys($criteria);
$expectedR = [0.4, 0.4, 0.6, 0.6, 1.0, 0.2, 1.0, 0.6];
$okR = true;
foreach ($ids as $k => $cid) {
    $okR = $okR && abs($cp001['normalized'][$cid] - $expectedR[$k]) < 1e-12;
}
check('Normalisasi CP001 sesuai Tabel 3.6', $okR);
check('Preferensi CP001 = 0,592000', abs($cp001['preference'] - 0.592) < 1e-12, number_format($cp001['preference'], 6));

$c7 = $ids[6];
$c1 = $ids[0];
check('Benefit: r = x / max (CP004 C1 = 5/5 = 1)', abs($byCode['CP004']['normalized'][$c1] - 1.0) < 1e-12);
check('Cost: r = min / x (CP036 C7 = 1/5 = 0,2)', abs($byCode['CP036']['normalized'][$c7] - 0.2) < 1e-12);
check('Nilai acuan dihitung dari data (C7 min = 1, C1 max = 5)',
    $res['references'][$c7]['reference'] === 1 && $res['references'][$c1]['reference'] === 5);

// --- Pembanding mandiri --------------------------------------------------
$matrix = [];
foreach ($alternatives as $alt) {
    $matrix[$alt['code']] = array_values(array_map(fn ($cid) => $alt['scores'][$cid], $ids));
}
$independent = independentSaw($matrix, array_column($criteria, 'weight'), array_column($criteria, 'attribute'));
$maxDiff = 0.0;
foreach ($independent as $code => $v) {
    $maxDiff = max($maxDiff, abs($v - $byCode[$code]['preference']));
}
check('Nilai V 100 alternatif identik dengan pembanding mandiri', $maxDiff < 1e-12, 'selisih maksimum ' . sprintf('%.1e', $maxDiff));

// --- Benchmark sepuluh besar (Tabel 3.7) ---------------------------------
$benchmark = [
    ['CP017', 0.920], ['CP004', 0.910], ['CP007', 0.906], ['CP029', 0.900], ['CP096', 0.866],
    ['CP042', 0.862], ['CP045', 0.860], ['CP063', 0.860], ['CP036', 0.856], ['CP100', 0.850],
];
$okTop = true;
$detail = [];
foreach ($benchmark as $i => [$code, $value]) {
    $row = $res['rows'][$res['order'][$i]];
    $okTop = $okTop && $row['code'] === $code && abs($row['preference'] - $value) < 1e-9;
    $detail[] = $row['rank'] . '.' . $row['code'] . '=' . number_format($row['preference'], 6);
}
check('Sepuluh besar sama dengan benchmark penelitian', $okTop, implode(' ', $detail));

// --- Peringkat seri ------------------------------------------------------
check('Seri: CP045 dan CP063 sama-sama peringkat 7, berikutnya 9',
    $byCode['CP045']['rank'] === 7 && $byCode['CP063']['rank'] === 7 && $byCode['CP036']['rank'] === 9
    && $byCode['CP045']['is_tied'] && $byCode['CP063']['is_tied']);
$resTie = $saw->calculate($alternatives, $criteria, ['quota' => 7, 'tie_breaker' => 'none']);
$t = [];
foreach ($resTie['rows'] as $row) {
    $t[$row['code']] = $row;
}
check('Kuota 7 tanpa pemecah seri: kedua alternatif seri direkomendasikan',
    $t['CP045']['within_quota'] && $t['CP063']['within_quota'] && !$t['CP036']['within_quota']);
$resTie = $saw->calculate($alternatives, $criteria, ['quota' => 7, 'tie_breaker' => 'C4']);
$t = [];
foreach ($resTie['rows'] as $row) {
    $t[$row['code']] = $row;
}
check('Kuota 7 dengan pemecah seri C4: CP063 (C4=5) mendahului CP045 (C4=4)',
    $t['CP063']['position'] === 7 && $t['CP045']['position'] === 8
    && $t['CP063']['within_quota'] && !$t['CP045']['within_quota'] && $t['CP045']['rank'] === 7);

// --- Sifat monoton -------------------------------------------------------
$mod = $alternatives;
$idCp001 = 0;
foreach ($alternatives as $aid => $alt) {
    if ($alt['code'] === 'CP001') {
        $idCp001 = $aid;
    }
}
$c4 = $ids[3];
$mod[$idCp001]['scores'][$c4] = 5;
$r2 = $saw->calculate($mod, $criteria);
check('Benefit: skor C4 naik, kontribusi C4 tidak menurun',
    $r2['rows'][$idCp001]['weighted'][$c4] >= $res['rows'][$idCp001]['weighted'][$c4],
    number_format($res['rows'][$idCp001]['weighted'][$c4], 4) . ' → ' . number_format($r2['rows'][$idCp001]['weighted'][$c4], 4));
$mod = $alternatives;
$mod[$idCp001]['scores'][$c7] = 4;
$r3 = $saw->calculate($mod, $criteria);
check('Cost: skor C7 naik, kontribusi C7 tidak meningkat',
    $r3['rows'][$idCp001]['weighted'][$c7] <= $res['rows'][$idCp001]['weighted'][$c7],
    number_format($res['rows'][$idCp001]['weighted'][$c7], 4) . ' → ' . number_format($r3['rows'][$idCp001]['weighted'][$c7], 4));

// --- Perubahan himpunan alternatif --------------------------------------
$subset = array_filter($alternatives, fn ($a) => $a['scores'][$c7] >= 2);
$r4 = $saw->calculate($subset, $criteria);
check('Nilai minimum cost dihitung ulang saat himpunan berubah', $r4['references'][$c7]['min'] === 2,
    count($subset) . ' alternatif, min C7 = ' . $r4['references'][$c7]['min']);

// --- Perubahan bobot -----------------------------------------------------
$alt = $criteria;
$alt[$ids[0]]['weight'] = 0.10;
$alt[$ids[1]]['weight'] = 0.20;
$r5 = $saw->calculate($alternatives, $alt);
$b5 = [];
foreach ($r5['rows'] as $row) {
    $b5[$row['code']] = $row;
}
// CP004 (C1=5, C2=2): menukar bobot C1 0,20→0,10 dan C2 0,10→0,20 harus menurunkan V sebesar 0,06.
check('Perubahan bobot menghasilkan nilai preferensi baru',
    abs(($byCode['CP004']['preference'] - $b5['CP004']['preference']) - 0.06) < 1e-12,
    'CP004 ' . number_format($byCode['CP004']['preference'], 6) . ' → ' . number_format($b5['CP004']['preference'], 6));

// --- Validasi masukan ----------------------------------------------------
$bad = $criteria;
$bad[$ids[0]]['weight'] = 0.30;
check('Total bobot ≠ 1,00 ditolak', expectException(fn () => $saw->calculate($alternatives, $bad)));
$bad = $alternatives;
$bad[$idCp001]['scores'][$c4] = 6;
check('Skor di luar rentang 1–5 ditolak', expectException(fn () => $saw->calculate($bad, $criteria)));
$bad = $alternatives;
unset($bad[$idCp001]['scores'][$c4]);
check('Skor tidak lengkap ditolak', expectException(fn () => $saw->calculate($bad, $criteria)));
$empty = $saw->calculate([], $criteria);
check('Himpunan kosong menghasilkan keluaran kosong tanpa galat', $empty['count'] === 0 && $empty['order'] === []);

// --- Ringkasan -----------------------------------------------------------
$failed = count(array_filter($results, fn ($r) => !$r[1]));
echo "\n" . count($results) . ' pengujian, ' . (count($results) - $failed) . " lulus, {$failed} gagal.\n";

if (in_array('--write', $argv, true)) {
    $md = "# Hasil Uji SAWService\n\nDijalankan: " . date('Y-m-d H:i:s') . ' · PHP ' . PHP_VERSION
        . "\n\nPerintah: `php tests/SAWServiceTest.php --write`\n\n| No | Pengujian | Hasil | Keterangan |\n|---:|---|---|---|\n";
    foreach ($results as $i => [$name, $ok, $d]) {
        $md .= '| ' . ($i + 1) . " | {$name} | " . ($ok ? 'Lulus' : 'Gagal') . ' | ' . str_replace('|', '/', $d) . " |\n";
    }
    $md .= "\nRingkasan: " . count($results) . ' pengujian, ' . (count($results) - $failed) . " lulus, {$failed} gagal.\n";
    file_put_contents(dirname(__DIR__) . '/documentation/testing/hasil-uji-saw.md', $md);
}
exit($failed > 0 ? 1 : 0);
