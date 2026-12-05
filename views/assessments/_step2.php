<?php
/** Tahap 2 — Matriks keputusan X (hanya alternatif layak dengan skor lengkap). */
$rows = $hasResult ? $result['rows'] : [];
uasort($rows, fn ($a, $b) => strcmp($a['code'], $b['code']));
?>
<?php if ($hasResult): ?>
    <section class="card" data-table data-page-size="20">
        <div class="toolbar">
            <div class="input-group">
                <?= icon('search') ?>
                <label class="sr-only" for="t-search">Cari alternatif</label>
                <input class="input input--sm" type="search" id="t-search" data-table-search placeholder="Cari kode alternatif">
            </div>
            <span class="small muted">Matriks X berukuran <?= count($rows) ?> × <?= count($criteria) ?></span>
            <span class="toolbar__spacer"></span>
            <a class="btn btn--secondary btn--sm" href="<?= e(url('assessments/export', ['type' => 'matrix'])) ?>"><?= icon('download') ?>Ekspor CSV</a>
        </div>
        <div class="table-wrap">
            <table class="table table--dense">
                <thead><tr><th>Alternatif</th><?php foreach ($criteria as $c): ?><th class="num" title="<?= e($c['name']) ?>"><?= e($c['code']) ?></th><?php endforeach; ?></tr></thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr data-search="<?= e($row['code']) ?>">
                        <td class="code"><?= e($row['code']) ?></td>
                        <?php foreach ($criteria as $cid => $c): ?><td class="num"><?= (int) $row['scores'][$cid] ?></td><?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div class="empty" data-table-empty hidden><?= icon('search-x') ?><h4>Kode tidak ditemukan</h4><p>Periksa kembali kode alternatif yang dicari.</p></div>
        </div>
        <div class="card__foot"><span data-table-info></span><div class="pager" data-table-pager></div></div>
    </section>
<?php else: ?>
    <section class="card"><div class="empty">
        <?= icon('table-2') ?><h4>Matriks keputusan belum terbentuk</h4>
        <p>Matriks hanya memuat alternatif berstatus layak dengan skor C1–C8 lengkap. Lengkapi penilaian dan verifikasi kelayakan pada tahap 1.</p>
        <a class="btn btn--secondary btn--sm" href="<?= e(url('assessments', ['step' => 1])) ?>">Buka penilaian alternatif</a>
    </div></section>
<?php endif; ?>

<?php if ($data['excluded']): ?>
    <section class="card mt-6">
        <div class="card__head"><div><h3>Tidak ikut diperingkat</h3><p><?= count($data['excluded']) ?> alternatif ditahan atau dikeluarkan dari matriks keputusan.</p></div></div>
        <div class="table-wrap">
            <table class="table table--dense">
                <thead><tr><th>Kode</th><th>Identitas</th><th>Alasan</th></tr></thead>
                <tbody>
                <?php foreach ($data['excluded'] as $x): ?>
                    <tr><td class="code"><?= e($x['code']) ?></td><td><?= e($x['name']) ?></td><td><?= e($x['reason']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>
