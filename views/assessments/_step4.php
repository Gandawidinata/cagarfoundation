<?php
/** Tahap 4 — Nilai preferensi: hasil perkalian normalisasi dengan bobot beserta totalnya. */
$rows = $hasResult ? $result['rows'] : [];
uasort($rows, fn ($a, $b) => strcmp($a['code'], $b['code']));
?>
<?php if (!$hasResult): ?>
    <section class="card"><div class="empty">
        <?= icon('sigma') ?><h4>Nilai preferensi belum dapat dihitung</h4>
        <p>Nilai preferensi dihitung setelah matriks keputusan dan normalisasi tersedia.</p>
        <a class="btn btn--secondary btn--sm" href="<?= e(url('assessments', ['step' => 1])) ?>">Buka penilaian alternatif</a>
    </div></section>
<?php else: ?>
    <div class="stack">
        <div class="formula-grid">
            <div class="formula"><small>Nilai preferensi</small>V<sub>i</sub> = Σ<sub>j=1..<?= count($criteria) ?></sub> (w<sub>j</sub> × r<sub>ij</sub>)</div>
            <div class="formula"><small>Bobot yang dipakai (versi <?= (int) $data['version']['version_no'] ?>)</small>
                <span style="font-size: var(--text-base)">W = (<?= implode('; ', array_map(fn ($c) => num($c['weight'], 2), $criteria)) ?>)</span></div>
        </div>

        <section class="card" data-table data-page-size="20">
            <div class="toolbar">
                <div class="input-group">
                    <?= icon('search') ?>
                    <label class="sr-only" for="t-search">Cari alternatif</label>
                    <input class="input input--sm" type="search" id="t-search" data-table-search placeholder="Cari kode alternatif">
                </div>
                <span class="small muted">Perhitungan memakai presisi penuh; pembulatan hanya pada tampilan</span>
                <span class="toolbar__spacer"></span>
                <a class="btn btn--secondary btn--sm" href="<?= e(url('assessments/export', ['type' => 'weighted'])) ?>"><?= icon('download') ?>Ekspor CSV</a>
            </div>
            <div class="table-wrap">
                <table class="table table--dense">
                    <thead>
                    <tr><th>Alternatif</th>
                        <?php foreach ($criteria as $c): $n = substr($c['code'], 1); ?><th class="num" title="<?= e($c['name']) ?> × bobot <?= num($c['weight'], 2) ?>"><?= e($c['code']) ?> × W<?= e($n) ?></th><?php endforeach; ?>
                        <th class="num">Nilai preferensi (V)</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr data-search="<?= e($row['code']) ?>">
                            <td class="code"><?= e($row['code']) ?></td>
                            <?php foreach ($criteria as $cid => $c): ?><td class="num"><?= num($row['weighted'][$cid], 4) ?></td><?php endforeach; ?>
                            <td class="num"><strong><?= num($row['preference'], 6) ?></strong></td>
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
