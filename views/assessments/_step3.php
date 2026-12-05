<?php
/** Tahap 3 — Normalisasi matriks. Nilai acuan dihitung dari alternatif layak pada batch ini. */
$rows = $hasResult ? $result['rows'] : [];
uasort($rows, fn ($a, $b) => strcmp($a['code'], $b['code']));
?>
<?php if (!$hasResult): ?>
    <section class="card"><div class="empty">
        <?= icon('divide') ?><h4>Normalisasi belum dapat dihitung</h4>
        <p>Normalisasi memerlukan matriks keputusan yang berisi minimal satu alternatif layak dengan skor lengkap.</p>
        <a class="btn btn--secondary btn--sm" href="<?= e(url('assessments', ['step' => 1])) ?>">Buka penilaian alternatif</a>
    </div></section>
<?php else: ?>
    <div class="stack">
        <div class="formula-grid">
            <div class="formula"><small>Atribut benefit</small>r<sub>ij</sub> = x<sub>ij</sub> / max(x<sub>ij</sub>)</div>
            <div class="formula"><small>Atribut cost</small>r<sub>ij</sub> = min(x<sub>ij</sub>) / x<sub>ij</sub></div>
        </div>

        <section class="card">
            <div class="card__head">
                <div><h3>Nilai maksimum dan minimum tiap kriteria</h3><p>Dihitung dari <?= count($rows) ?> alternatif pada matriks keputusan batch ini.</p></div>
                <a class="btn btn--secondary btn--sm" href="<?= e(url('assessments/export', ['type' => 'reference'])) ?>"><?= icon('download') ?>Ekspor CSV</a>
            </div>
            <div class="table-wrap">
                <table class="table table--dense">
                    <thead><tr><th>Kode</th><th>Kriteria</th><th>Atribut</th><th class="num">Maksimum</th><th class="num">Minimum</th><th class="num">Nilai acuan</th><th>Dipakai sebagai</th></tr></thead>
                    <tbody>
                    <?php foreach ($criteria as $cid => $c): $ref = $result['references'][$cid]; $cost = $c['attribute'] === 'cost'; ?>
                        <tr>
                            <td class="code"><?= e($c['code']) ?></td><td><?= e($c['name']) ?></td>
                            <td><span class="tag tag--<?= e($c['attribute']) ?>"><?= e($c['attribute']) ?></span></td>
                            <td class="num<?= $cost ? '' : ' cell-max' ?>"><?= (int) $ref['max'] ?></td>
                            <td class="num<?= $cost ? ' cell-max' : '' ?>"><?= (int) $ref['min'] ?></td>
                            <td class="num"><strong><?= (int) $ref['reference'] ?></strong></td>
                            <td class="small muted"><?= $cost ? 'Pembilang: min / x' : 'Penyebut: x / max' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card" data-table data-page-size="20">
            <div class="toolbar">
                <div class="input-group">
                    <?= icon('search') ?>
                    <label class="sr-only" for="t-search">Cari alternatif</label>
                    <input class="input input--sm" type="search" id="t-search" data-table-search placeholder="Cari kode alternatif">
                </div>
                <span class="small muted">Matriks ternormalisasi R, ditampilkan 4 angka desimal</span>
                <span class="toolbar__spacer"></span>
                <a class="btn btn--secondary btn--sm" href="<?= e(url('assessments/export', ['type' => 'normalization'])) ?>"><?= icon('download') ?>Ekspor CSV</a>
            </div>
            <div class="table-wrap">
                <table class="table table--dense">
                    <thead><tr><th>Alternatif</th><?php foreach ($criteria as $c): ?><th class="num" title="<?= e($c['name']) ?>"><?= e($c['code']) ?></th><?php endforeach; ?></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr data-search="<?= e($row['code']) ?>">
                            <td class="code"><?= e($row['code']) ?></td>
                            <?php foreach ($criteria as $cid => $c): $r = $row['normalized'][$cid]; ?>
                                <td class="num<?= abs($r - 1) < 1e-12 ? ' cell-max' : '' ?>"><?= num($r, 4) ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="empty" data-table-empty hidden><?= icon('search-x') ?><h4>Kode tidak ditemukan</h4><p>Periksa kembali kode alternatif yang dicari.</p></div>
            </div>
            <div class="card__foot"><span data-table-info></span><div class="pager" data-table-pager></div></div>
        </section>
    </div>
<?php endif; ?>
