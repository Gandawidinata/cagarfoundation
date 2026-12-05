<?php
/**
 * Mengekspor seluruh data perhitungan SAW ke CSV (documentation/calculations)
 * dan menyusun perbandingan nilai dokumen penelitian dengan keluaran sistem.
 *     php tests/ExportCalculations.php
 * Hanya membaca database; tidak menyimpan perhitungan apa pun.
 */
$root = dirname(__DIR__);
require $root . '/helpers/functions.php';
require $root . '/config/database.php';
foreach (['models', 'services'] as $dir) {
    foreach (glob("{$root}/{$dir}/*.php") as $file) {
        require_once $file;
    }
}
$out = $root . '/documentation/calculations';
$write = function (string $name, array $header, array $rows) use ($out): void {
    $fh = fopen("{$out}/{$name}", 'w');
    fwrite($fh, "\xEF\xBB\xBF");
    fputcsv($fh, $header, ',', '"', '');
    foreach ($rows as $row) {
        fputcsv($fh, $row, ',', '"', '');
    }
    fclose($fh);
    echo "{$name}: " . count($rows) . " baris\n";
};
$f = fn (float $v, int $d = 10) => number_format($v, $d, '.', '');

$batch = Batch::find(1);
$service = new SelectionService();
$preview = $service->preview($batch);
$criteria = $preview['data']['criteria'];
$result = $preview['result'];
$rows = $result['rows'];
uasort($rows, fn ($a, $b) => strcmp($a['code'], $b['code']));
$codes = array_column($criteria, 'code');

$write('02_kriteria_dan_bobot.csv', ['kode', 'kriteria', 'bobot', 'atribut'],
    array_merge(array_map(fn ($c) => [$c['code'], $c['name'], $f($c['weight'], 2), $c['attribute']], array_values($criteria)),
        [['', 'Total', $f(array_sum(array_column($criteria, 'weight')), 2), '']]));

$sub = [];
foreach (db()->query('SELECT c.code, c.name, s.score, s.label, s.source FROM subcriteria s JOIN criteria c ON c.id = s.criterion_id ORDER BY c.sort_order, s.score') as $r) {
    $sub[] = [$r['code'], $r['name'], $r['score'], $r['label'], $r['source'] === 'dokumen' ? 'pedoman skor penelitian' : 'rubrik rancangan (perlu divalidasi)'];
}
$write('03_subkriteria.csv', ['kode', 'kriteria', 'skor', 'keterangan', 'sumber'], $sub);

$write('04_matriks_keputusan.csv', array_merge(['alternatif'], $codes),
    array_map(fn ($r) => array_merge([$r['code']], array_values($r['scores'])), array_values($rows)));

$write('05_nilai_maksimum_minimum.csv', ['kode', 'atribut', 'maksimum', 'minimum', 'nilai_acuan'],
    array_map(fn ($cid) => [$criteria[$cid]['code'], $criteria[$cid]['attribute'], $result['references'][$cid]['max'],
        $result['references'][$cid]['min'], $result['references'][$cid]['reference']], array_keys($criteria)));

$write('06_matriks_normalisasi.csv', array_merge(['alternatif'], $codes),
    array_map(fn ($r) => array_merge([$r['code']], array_map($f, array_values($r['normalized']))), array_values($rows)));

$write('07_perkalian_bobot_dan_preferensi.csv',
    array_merge(['alternatif'], array_map(fn ($c) => "{$c}xW" . substr($c, 1), $codes), ['nilai_preferensi']),
    array_map(fn ($r) => array_merge([$r['code']], array_map($f, array_values($r['weighted'])), [$f($r['preference'])]), array_values($rows)));

$ranked = [];
foreach ($result['order'] as $id) {
    $r = $result['rows'][$id];
    $ranked[] = [$r['rank'], $r['code'], $f($r['preference'], 6), $r['is_tied'] ? 'seri' : ''];
}
$write('08_pemeringkatan.csv', ['peringkat', 'alternatif', 'nilai_preferensi', 'catatan'], $ranked);

// Perbandingan dokumen penelitian (Tabel 3.6 dan 3.7) dengan keluaran sistem.
$byCode = [];
foreach ($rows as $r) {
    $byCode[$r['code']] = $r;
}
$manual = ['C1' => [0.4, 0.08], 'C2' => [0.4, 0.04], 'C3' => [0.6, 0.06], 'C4' => [0.6, 0.12], 'C5' => [1.0, 0.15], 'C6' => [0.2, 0.02], 'C7' => [1.0, 0.08], 'C8' => [0.6, 0.042]];
$cmp = [];
foreach ($criteria as $cid => $c) {
    [$r, $k] = $manual[$c['code']];
    $sr = $byCode['CP001']['normalized'][$cid];
    $sk = $byCode['CP001']['weighted'][$cid];
    $cmp[] = ['Tabel 3.6', "CP001 {$c['code']} normalisasi", $f($r, 4), $f($sr, 4), abs($r - $sr) < 1e-9 ? 'sama' : 'beda'];
    $cmp[] = ['Tabel 3.6', "CP001 {$c['code']} kontribusi", $f($k, 4), $f($sk, 4), abs($k - $sk) < 1e-9 ? 'sama' : 'beda'];
}
$cmp[] = ['Tabel 3.6', 'CP001 nilai preferensi', '0.592000', $f($byCode['CP001']['preference'], 6), abs(0.592 - $byCode['CP001']['preference']) < 1e-9 ? 'sama' : 'beda'];
$bench = ['CP017' => [1, 0.92], 'CP004' => [2, 0.91], 'CP007' => [3, 0.906], 'CP029' => [4, 0.9], 'CP096' => [5, 0.866],
    'CP042' => [6, 0.862], 'CP045' => [7, 0.86], 'CP063' => [8, 0.86], 'CP036' => [9, 0.856], 'CP100' => [10, 0.85]];
foreach ($bench as $code => [$rank, $v]) {
    $s = $byCode[$code];
    $note = abs($v - $s['preference']) < 1e-9 ? 'sama' : 'beda';
    if ($code === 'CP063') {
        $note .= '; dokumen menomori urut 8, sistem memberi peringkat seri 7 karena nilainya sama dengan CP045';
    }
    $cmp[] = ['Tabel 3.7', "{$code} nilai preferensi (peringkat dokumen {$rank})", $f($v, 6), $f($s['preference'], 6) . " (peringkat sistem {$s['rank']})", $note];
}
$write('09_perbandingan_manual_dan_sistem.csv', ['sumber', 'butir', 'nilai_dokumen', 'nilai_sistem', 'hasil'], $cmp);
