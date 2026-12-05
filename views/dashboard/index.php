<?php
$scripts = ['vendor/chart.umd.js', 'js/charts.js'];
$chartData = [
    'weights' => array_map(fn ($c) => ['code' => $c['code'], 'name' => $c['name'], 'weight' => (float) $c['weight'], 'attribute' => $c['attribute']], $criteria),
    'eligibility' => ['layak' => $counts['layak'], 'menunggu' => $counts['menunggu'], 'tidak_layak' => $counts['tidak_layak']],
    'selection' => $selection,
];
$selectionTotal = array_sum($selection);
?>
<div class="page-head">
    <div>
        <h2>Ringkasan seleksi</h2>
        <p><?= $batch ? e($batch['code'] . ' · ' . $batch['name']) : 'Belum ada batch donasi' ?><?= $batch && $batch['period_label'] !== '' ? ' · ' . e($batch['period_label']) : '' ?></p>
    </div>
    <?php if (count($batches) > 1): ?>
        <form method="get" class="batch-pick">
            <input type="hidden" name="r" value="dashboard">
            <label for="batch">Batch</label>
            <select class="select select--sm" id="batch" name="batch" data-autosubmit>
                <?php foreach ($batches as $b): ?>
                    <option value="<?= (int) $b['id'] ?>"<?= $batch && (int) $b['id'] === (int) $batch['id'] ? ' selected' : '' ?>><?= e($b['code']) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    <?php endif; ?>
</div>

<div class="stack">
    <section class="grid grid--stats" aria-label="Ringkasan angka">
        <div class="stat">
            <div class="stat__label"><?= icon('users') ?>Calon penerima</div>
            <div class="stat__value" data-count="<?= (int) $stats['alternatives'] ?>"><?= (int) $stats['alternatives'] ?></div>
            <div class="stat__note">Seluruh batch, tidak termasuk arsip</div>
        </div>
        <div class="stat">
            <div class="stat__label"><?= icon('sliders-horizontal') ?>Kriteria</div>
            <div class="stat__value" data-count="<?= (int) $stats['criteria'] ?>"><?= (int) $stats['criteria'] ?></div>
            <div class="stat__note"><?= count(array_filter($criteria, fn ($c) => $c['attribute'] === 'benefit')) ?> benefit · <?= count(array_filter($criteria, fn ($c) => $c['attribute'] === 'cost')) ?> cost</div>
        </div>
        <div class="stat">
            <div class="stat__label"><?= icon('clipboard-check') ?>Alternatif dinilai</div>
            <div class="stat__value" data-count="<?= (int) $stats['assessed'] ?>"><?= (int) $stats['assessed'] ?></div>
            <div class="stat__note">Skor lengkap pada seluruh kriteria</div>
        </div>
        <div class="stat">
            <div class="stat__label"><?= icon('badge-check') ?>Keputusan disetujui</div>
            <div class="stat__value" data-count="<?= (int) $stats['approved'] ?>"><?= (int) $stats['approved'] ?></div>
            <div class="stat__note">Persetujuan pengurus pada perhitungan terakhir</div>
        </div>
    </section>

    <?php if ($run && $stale): ?>
        <div class="notice notice--warning">
            <?= icon('triangle-alert') ?>
            <div><strong>Data berubah sejak perhitungan terakhir.</strong> Skor, bobot, kelayakan, atau aturan seleksi telah diperbarui, sehingga peringkat di bawah belum mencerminkan data terkini.</div>
            <a class="btn btn--secondary btn--sm notice__action" href="<?= e(url('assessments', ['step' => 5])) ?>">Buka pemeringkatan</a>
        </div>
    <?php endif; ?>

    <div class="grid grid--2-1">
        <section class="card">
            <div class="card__head">
                <div><h3>Lima prioritas penerima donasi</h3><p>Urutan nilai preferensi tertinggi pada perhitungan terakhir.</p></div>
                <a class="btn btn--ghost btn--sm" href="<?= e(url('assessments', ['step' => 5])) ?>">Lihat semua<?= icon('arrow-right') ?></a>
            </div>
            <?php if ($top): ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Peringkat</th><th>Kode</th><th>Identitas</th><th class="num">Nilai preferensi</th><th>Status seleksi</th></tr></thead>
                        <tbody>
                        <?php foreach ($top as $row): ?>
                            <tr>
                                <td><span class="rank<?= (int) $row['rank'] <= 3 ? ' rank--top' : '' ?>"><?= (int) $row['rank'] ?></span></td>
                                <td class="code"><?= e($row['code']) ?></td>
                                <td><?= e($row['name']) ?></td>
                                <td class="num"><?= num($row['preference_value'], 6) ?></td>
                                <td><?= status_tag($row['status'], DECISION_LABELS) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty">
                    <?= icon('list-ordered') ?>
                    <h4>Belum ada hasil pemeringkatan</h4>
                    <p>Peringkat muncul setelah petugas penilai menjalankan perhitungan SAW untuk batch ini.</p>
                    <a class="btn btn--secondary btn--sm" href="<?= e(url('assessments', ['step' => 1])) ?>">Buka penilaian</a>
                </div>
            <?php endif; ?>
        </section>

        <section class="card">
            <div class="card__head"><div><h3>Perhitungan terakhir</h3><p>Rekam proses SAW yang tersimpan.</p></div></div>
            <div class="card__body">
                <?php if ($run): ?>
                    <dl class="dl" style="grid-template-columns: 130px minmax(0, 1fr)">
                        <dt>Waktu</dt><dd><?= e(date_id($run['created_at'], true)) ?></dd>
                        <dt>Dijalankan oleh</dt><dd><?= e($run['runner'] ?? '–') ?></dd>
                        <dt>Alternatif dihitung</dt><dd class="num"><?= (int) $run['alternative_count'] ?> <span class="muted small">(<?= (int) $run['excluded_count'] ?> tidak ikut)</span></dd>
                        <dt>Versi bobot</dt><dd>Versi <?= (int) $run['version_no'] ?> · <?= e($run['weight_label']) ?></dd>
                        <dt>Kuota bantuan</dt><dd class="num"><?= (int) $run['quota_snapshot'] ?> penerima</dd>
                        <dt>Pemecah seri</dt><dd><?= e(SAWService::TIE_BREAKERS[$run['tie_breaker']] ?? $run['tie_breaker']) ?></dd>
                    </dl>
                <?php else: ?>
                    <p class="muted">Belum ada perhitungan yang disimpan untuk batch ini.</p>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <div class="grid grid--3">
        <section class="card">
            <div class="card__head"><div><h3>Distribusi bobot kriteria</h3><p>Versi bobot aktif, total <?= num(array_sum(array_column($criteria, 'weight')), 2) ?>.</p></div></div>
            <div class="card__body">
                <div class="chart-box"><canvas id="chart-weights" role="img" aria-label="Grafik batang bobot delapan kriteria"></canvas></div>
                <div class="row small muted mt-4">
                    <span class="row" style="gap:6px"><span class="legend__swatch" style="background:#34586D"></span>Benefit</span>
                    <span class="row" style="gap:6px"><span class="legend__swatch" style="background:#C2A164"></span>Cost</span>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card__head"><div><h3>Status kelayakan</h3><p><?= (int) $counts['total'] ?> calon penerima.</p></div></div>
            <div class="card__body">
                <div class="chart-box chart-box--sm"><canvas id="chart-eligibility" role="img" aria-label="Grafik status kelayakan calon penerima"></canvas></div>
                <div class="legend">
                    <div class="legend__item"><span class="legend__swatch" style="background:#287A54"></span>Layak<span class="legend__value"><?= (int) $counts['layak'] ?></span></div>
                    <div class="legend__item"><span class="legend__swatch" style="background:#B8C3CA"></span>Menunggu verifikasi<span class="legend__value"><?= (int) $counts['menunggu'] ?></span></div>
                    <div class="legend__item"><span class="legend__swatch" style="background:#B84040"></span>Tidak layak<span class="legend__value"><?= (int) $counts['tidak_layak'] ?></span></div>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card__head"><div><h3>Status seleksi</h3><p><?= $selectionTotal ?> alternatif pada perhitungan terakhir.</p></div></div>
            <div class="card__body">
                <div class="chart-box chart-box--sm"><canvas id="chart-selection" role="img" aria-label="Grafik status seleksi penerima"></canvas></div>
                <div class="legend">
                    <div class="legend__item"><span class="legend__swatch" style="background:#287A54"></span>Disetujui<span class="legend__value"><?= (int) $selection['disetujui'] ?></span></div>
                    <div class="legend__item"><span class="legend__swatch" style="background:#C2A164"></span>Direkomendasikan<span class="legend__value"><?= (int) $selection['direkomendasikan'] ?></span></div>
                    <div class="legend__item"><span class="legend__swatch" style="background:#B8C3CA"></span>Menunggu verifikasi<span class="legend__value"><?= (int) $selection['menunggu'] ?></span></div>
                    <div class="legend__item"><span class="legend__swatch" style="background:#B84040"></span>Tidak disetujui<span class="legend__value"><?= (int) $selection['tidak_disetujui'] ?></span></div>
                </div>
            </div>
        </section>
    </div>

    <section class="card">
        <div class="card__head"><div><h3>Aktivitas terbaru</h3><p>Perubahan data dan keputusan yang tercatat pada log audit.</p></div></div>
        <div class="card__body">
            <?php if ($activities): ?>
                <ul class="timeline">
                    <?php foreach ($activities as $a): ?>
                        <li>
                            <div class="timeline__text"><?= e($a['description']) ?></div>
                            <div class="timeline__meta"><?= e($a['full_name'] ?? 'Sistem') ?> · <?= e(time_ago($a['created_at'])) ?></div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="muted">Belum ada aktivitas yang tercatat. Penambahan data, penilaian, dan keputusan akan muncul di sini.</p>
            <?php endif; ?>
        </div>
    </section>
</div>

<script type="application/json" id="dashboard-data"><?= json_encode($chartData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
