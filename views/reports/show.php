<?php
$landscape = $meta['orientation'] === 'landscape';
$run = $data['run'] ?? null;
$needsRun = in_array($type, ['saw', 'decisions'], true);
$printDateText = date_id($options['print_date']);
$signName = $options['signatory'] !== '' ? $options['signatory'] : '........................................';

/** Kop surat — dipakai pada seluruh laporan. */
$kop = function () {
    ?>
    <div class="kop">
        <img class="kop__logo" src="<?= e(logo_mark_url()) ?>" alt="Logo Cagar Foundation">
        <div class="kop__text">
            <div class="kop__foundation"><?= e(config('foundation_name')) ?></div>
            <div class="kop__brand"><?= e(config('foundation_brand')) ?></div>
            <div class="kop__address"><?= e(config('foundation_address')) ?></div>
        </div>
        <div></div>
    </div>
    <?php
};
$sign = function () use ($printDateText, $signName) {
    ?>
    <div class="sign">
        <div><?= e(config('city')) ?>, <?= e($printDateText) ?></div>
        <div>Mengetahui,</div>
        <div>Pengurus Cagar Foundation</div>
        <div class="sign__space"></div>
        <div class="sign__name">(<?= e($signName) ?>)</div>
    </div>
    <?php
};
?>
<div class="page-head no-print">
    <div>
        <h2><?= e($meta['title']) ?></h2>
        <p>Data diambil langsung dari database saat halaman dibuka. Atur keterangan laporan, periksa pratinjau, lalu cetak atau simpan sebagai PDF.</p>
    </div>
    <div class="page-head__actions">
        <button type="button" class="btn btn--secondary" data-scroll-to="#pratinjau"><?= icon('eye') ?>Preview Laporan</button>
        <button type="button" class="btn btn--secondary" data-print="pdf"><?= icon('file-down') ?>Simpan PDF</button>
        <button type="button" class="btn btn--primary" data-print="print"><?= icon('printer') ?>Cetak Laporan</button>
    </div>
</div>

<section class="card no-print" style="margin-bottom: var(--s-6)">
    <form method="get" data-no-lock>
        <input type="hidden" name="r" value="reports"><input type="hidden" name="type" value="<?= e($type) ?>">
        <div class="card__body">
            <div class="form-grid" style="grid-template-columns: repeat(auto-fit, minmax(190px, 1fr))">
                <div class="field"><label class="field__label" for="r-batch">Batch donasi</label>
                    <select class="select" id="r-batch" name="batch">
                        <?php foreach ($batches as $b): ?><option value="<?= (int) $b['id'] ?>"<?= (int) $b['id'] === (int) $batch['id'] ? ' selected' : '' ?>><?= e($b['code']) ?></option><?php endforeach; ?>
                    </select></div>
                <div class="field"><label class="field__label" for="r-number">Nomor laporan</label>
                    <input class="input" id="r-number" name="number" value="<?= e($options['number']) ?>" maxlength="60"></div>
                <div class="field"><label class="field__label" for="r-period">Periode laporan</label>
                    <input class="input" id="r-period" name="period" value="<?= e($options['period']) ?>" maxlength="60"></div>
                <div class="field"><label class="field__label" for="r-date">Tanggal cetak</label>
                    <input class="input" type="date" id="r-date" name="print_date" value="<?= e($options['print_date']) ?>"></div>
                <div class="field"><label class="field__label" for="r-sign">Nama pengurus (tanda tangan)</label>
                    <input class="input" id="r-sign" name="signatory" value="<?= e($options['signatory']) ?>" maxlength="80" placeholder="Kosongkan untuk diisi tangan"></div>
                <?php if ($type === 'alternatives'): ?>
                    <div class="field"><label class="field__label" for="r-status">Status kelayakan</label>
                        <select class="select" id="r-status" name="status"><option value="">Semua status</option>
                            <?php foreach (ELIGIBILITY_LABELS as $key => $label): ?><option value="<?= e($key) ?>"<?= $options['status'] === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                        </select></div>
                <?php endif; ?>
            </div>
            <?php if ($type === 'saw'): ?>
                <div class="row mt-4">
                    <span class="small" style="font-weight:600; color: var(--navy-800)">Lampiran detail:</span>
                    <label class="row small" style="gap:6px"><input type="checkbox" name="with_matrix" value="1"<?= $options['with_matrix'] ? ' checked' : '' ?>>Matriks keputusan</label>
                    <label class="row small" style="gap:6px"><input type="checkbox" name="with_weighted" value="1"<?= $options['with_weighted'] ? ' checked' : '' ?>>Hasil perkalian bobot</label>
                </div>
            <?php endif; ?>
            <div class="form-actions" style="margin-top: var(--s-4)">
                <button type="submit" class="btn btn--secondary"><?= icon('refresh-cw') ?>Terapkan ke pratinjau</button>
            </div>
        </div>
    </form>
</section>

<?php if ($needsRun && $run && !empty($data['stale'])): ?>
    <div class="notice notice--warning no-print" style="margin-bottom: var(--s-6)"><?= icon('triangle-alert') ?><div><strong>Data berubah sejak perhitungan terakhir.</strong> Laporan ini memuat rekaman perhitungan <?= e(date_id($run['created_at'], true)) ?>. Jalankan ulang perhitungan bila laporan harus mengikuti data terkini.</div></div>
<?php endif; ?>

<div class="report-stage" id="pratinjau">
    <article class="sheet<?= $landscape ? ' sheet--landscape' : '' ?>">
        <?php $kop(); ?>
        <h1 class="sheet__title">Laporan <?= e($meta['title']) ?></h1>
        <div class="sheet__number">Nomor: <?= e($options['number']) ?></div>
        <table class="sheet__meta">
            <tr><td>Periode laporan</td><td>:</td><td><?= e($options['period'] !== '' ? $options['period'] : '–') ?></td></tr>
            <tr><td>Tanggal cetak</td><td>:</td><td><?= e($printDateText) ?></td></tr>
            <tr><td>Batch donasi</td><td>:</td><td><?= e($batch['code'] . ' — ' . $batch['name']) ?></td></tr>
            <?php if ($needsRun && $run): ?>
                <tr><td>Waktu perhitungan</td><td>:</td><td><?= e(date_id($run['created_at'], true)) ?> (bobot versi <?= (int) $run['version_no'] ?>, <?= (int) $run['alternative_count'] ?> alternatif)</td></tr>
            <?php endif; ?>
            <?php if ($type === 'decisions' && $run): ?>
                <tr><td>Kuota bantuan</td><td>:</td><td><?= (int) $batch['quota'] ?> penerima</td></tr>
            <?php endif; ?>
        </table>

        <?php if ($type === 'alternatives'): ?>
            <table class="rtable rtable--md">
                <thead><tr><th style="width:9mm">No.</th><th style="width:19mm">Kode Alternatif</th><th style="width:37mm">Identitas Alternatif</th><th>Jenis Kebutuhan Barang</th><th style="width:29mm">Batch Donasi</th><th style="width:26mm">Status Kelayakan</th></tr></thead>
                <tbody>
                <?php foreach ($data['rows'] as $i => $row): ?>
                    <tr><td class="c"><?= $i + 1 ?></td><td class="c"><?= e($row['code']) ?></td><td><?= e($row['name']) ?></td><td><?= e($row['need_type']) ?></td><td class="c nw"><?= e($row['batch_code']) ?></td><td class="c"><?= e(ELIGIBILITY_LABELS[$row['eligibility_status']]) ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$data['rows']): ?><tr><td colspan="6" class="c">Tidak ada data calon penerima pada batch dan status yang dipilih.</td></tr><?php endif; ?>
                </tbody>
            </table>
            <div class="sheet__tail">
                <p class="sheet__note">Jumlah data: <?= count($data['rows']) ?> alternatif.</p>
                <?php $sign(); ?>
            </div>

        <?php elseif ($type === 'criteria'): $total = array_sum(array_map(fn ($c) => (float) $c['weight'], $data['criteria'])); ?>
            <table class="rtable">
                <thead><tr><th style="width:10mm">No.</th><th style="width:26mm">Kode Kriteria</th><th>Nama Kriteria</th><th style="width:22mm">Bobot</th><th style="width:26mm">Atribut</th></tr></thead>
                <tbody>
                <?php foreach ($data['criteria'] as $i => $c): ?>
                    <tr><td class="c"><?= $i + 1 ?></td><td class="c"><?= e($c['code']) ?></td><td><?= e($c['name']) ?></td><td class="c"><?= num($c['weight'], 2) ?></td><td class="c"><?= e(ucfirst($c['attribute'])) ?></td></tr>
                <?php endforeach; ?>
                <tr><td colspan="3" class="r"><strong>Total Bobot</strong></td><td class="c"><strong><?= num($total, 2) ?></strong></td><td></td></tr>
                </tbody>
            </table>
            <div class="sheet__tail">
                <p class="sheet__note">Versi bobot <?= (int) $data['version']['version_no'] ?>: <?= e($data['version']['label']) ?>. Skala penilaian 1–5.</p>
                <?php $sign(); ?>
            </div>

        <?php elseif (!$run): ?>
            <table class="rtable"><tbody><tr><td class="c">Belum ada hasil perhitungan SAW yang tersimpan untuk batch ini.</td></tr></tbody></table>
            <div class="sheet__tail"><?php $sign(); ?></div>

        <?php elseif ($type === 'saw'): $criteria = $data['criteria']; $matrix = $data['matrix']; ?>
            <table class="rtable rtable--sm">
                <thead>
                <tr><th rowspan="2" style="width:9mm">No.</th><th rowspan="2" style="width:22mm">Kode Alternatif</th><th colspan="<?= count($criteria) ?>">Normalisasi</th><th rowspan="2" style="width:28mm">Nilai Preferensi</th><th rowspan="2" style="width:20mm">Peringkat</th></tr>
                <tr><?php foreach ($criteria as $c): ?><th><?= e($c['code']) ?></th><?php endforeach; ?></tr>
                </thead>
                <tbody>
                <?php foreach ($data['results'] as $i => $row): ?>
                    <tr><td class="c"><?= $i + 1 ?></td><td class="c"><?= e($row['code']) ?></td>
                        <?php foreach ($criteria as $cid => $c): ?><td class="c"><?= num($matrix[(int) $row['alternative_id']][$cid]['normalized_value'], 4) ?></td><?php endforeach; ?>
                        <td class="c"><?= num($row['preference_value'], 6) ?></td><td class="c"><?= (int) $row['rank'] ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <?php if ($options['with_matrix']): ?>
                <h2 class="sheet__section">Lampiran A. Matriks Keputusan</h2>
                <table class="rtable rtable--sm">
                    <thead><tr><th style="width:9mm">No.</th><th style="width:22mm">Alternatif</th><?php foreach ($criteria as $c): ?><th><?= e($c['code']) ?></th><?php endforeach; ?></tr></thead>
                    <tbody>
                    <?php $sorted = $data['results']; usort($sorted, fn ($a, $b) => strcmp($a['code'], $b['code'])); foreach ($sorted as $i => $row): ?>
                        <tr><td class="c"><?= $i + 1 ?></td><td class="c"><?= e($row['code']) ?></td>
                            <?php foreach ($criteria as $cid => $c): ?><td class="c"><?= (int) $matrix[(int) $row['alternative_id']][$cid]['raw_score'] ?></td><?php endforeach; ?></tr>
                    <?php endforeach; ?>
                    <tr><td colspan="2" class="r"><strong>Nilai acuan</strong></td><?php foreach ($criteria as $c): ?><td class="c"><strong><?= ($c['attribute'] === 'cost' ? 'min ' : 'max ') . (int) $c['reference_value'] ?></strong></td><?php endforeach; ?></tr>
                    </tbody>
                </table>
            <?php endif; ?>

            <?php if ($options['with_weighted']): ?>
                <h2 class="sheet__section">Lampiran <?= $options['with_matrix'] ? 'B' : 'A' ?>. Hasil Perkalian Normalisasi dengan Bobot</h2>
                <table class="rtable rtable--sm">
                    <thead><tr><th style="width:9mm">No.</th><th style="width:22mm">Alternatif</th><?php foreach ($criteria as $c): ?><th><?= e($c['code']) ?> × <?= num($c['weight'], 2) ?></th><?php endforeach; ?><th style="width:28mm">Total (V)</th></tr></thead>
                    <tbody>
                    <?php $sorted = $data['results']; usort($sorted, fn ($a, $b) => strcmp($a['code'], $b['code'])); foreach ($sorted as $i => $row): ?>
                        <tr><td class="c"><?= $i + 1 ?></td><td class="c"><?= e($row['code']) ?></td>
                            <?php foreach ($criteria as $cid => $c): ?><td class="c"><?= num($matrix[(int) $row['alternative_id']][$cid]['weighted_value'], 4) ?></td><?php endforeach; ?>
                            <td class="c"><?= num($row['preference_value'], 6) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            <div class="sheet__tail">
                <p class="sheet__note">Normalisasi benefit: r = x / max; cost (<?= e(implode(', ', array_column(array_filter($criteria, fn ($c) => $c['attribute'] === 'cost'), 'code'))) ?>): r = min / x. Nilai preferensi V = Σ (w × r). Alternatif dengan nilai preferensi sama memperoleh peringkat yang sama.</p>
                <?php $sign(); ?>
            </div>

        <?php else: ?>
            <table class="rtable rtable--md">
                <thead><tr><th style="width:8mm">No.</th><th style="width:17mm">Kode Alternatif</th><th style="width:30mm">Identitas Alternatif</th><th style="width:30mm">Jenis Donasi</th><th style="width:19mm">Nilai Preferensi</th><th style="width:16mm">Peringkat</th><th style="width:25mm">Status Keputusan</th><th>Keterangan</th></tr></thead>
                <tbody>
                <?php foreach ($data['results'] as $i => $row): ?>
                    <tr><td class="c"><?= $i + 1 ?></td><td class="c"><?= e($row['code']) ?></td><td><?= e($row['name']) ?></td><td><?= e($batch['donation_type']) ?></td>
                        <td class="c"><?= num($row['preference_value'], 6) ?></td><td class="c"><?= (int) $row['rank'] ?></td>
                        <td class="c"><?= e(DECISION_LABELS[$row['status']]) ?></td><td><?= e($row['decision_note'] ?? '') ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php $dc = ['disetujui' => 0, 'tidak_disetujui' => 0, 'direkomendasikan' => 0, 'menunggu' => 0]; foreach ($data['results'] as $row) { $dc[$row['status']]++; } ?>
            <div class="sheet__tail">
                <p class="sheet__note">Rekapitulasi: disetujui <?= $dc['disetujui'] ?>, tidak disetujui <?= $dc['tidak_disetujui'] ?>, direkomendasikan <?= $dc['direkomendasikan'] ?>, menunggu verifikasi <?= $dc['menunggu'] ?>. Status "direkomendasikan" adalah hasil pemeringkatan dalam batas kuota dan belum merupakan keputusan pengurus.</p>
                <?php $sign(); ?>
            </div>
        <?php endif; ?>
    </article>
</div>
