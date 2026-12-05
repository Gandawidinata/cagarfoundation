<?php
/** Tahap 5 — Pemeringkatan dari hasil perhitungan yang tersimpan. */
$results = $results ?? [];
$tiedCount = count(array_filter($results, fn ($r) => (int) $r['is_tied'] === 1));
?>
<div class="stack">
    <section class="card">
        <div class="card__body row row--between">
            <div>
                <?php if ($run): ?>
                    <strong style="color: var(--navy-800)">Perhitungan terakhir: <?= e(date_id($run['created_at'], true)) ?></strong>
                    <div class="small muted"><?= (int) $run['alternative_count'] ?> alternatif · bobot versi <?= (int) $run['version_no'] ?> · oleh <?= e($run['runner'] ?? '–') ?> · pemecah seri: <?= e(SAWService::TIE_BREAKERS[$run['tie_breaker']] ?? $run['tie_breaker']) ?></div>
                <?php else: ?>
                    <strong style="color: var(--navy-800)">Belum ada perhitungan yang disimpan</strong>
                    <div class="small muted"><?= $eligibleCount ?> alternatif siap dihitung dengan bobot versi <?= (int) ($data['version']['version_no'] ?? 0) ?>.</div>
                <?php endif; ?>
            </div>
            <div class="row">
                <?php if ($run): ?><a class="btn btn--secondary" href="<?= e(url('assessments/export', ['type' => 'ranking'])) ?>"><?= icon('download') ?>Ekspor CSV</a><?php endif; ?>
                <?php if ($canRun): ?>
                    <form method="post" action="<?= e(url('assessments/run')) ?>"<?= $run ? ' data-confirm="Jalankan ulang perhitungan SAW? Hasil sebelumnya tetap tersimpan sebagai riwayat, dan keputusan pengurus perlu ditinjau kembali pada hasil baru." data-confirm-label="Jalankan ulang"' : '' ?>>
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn--primary" data-loading-text="Menghitung…"<?= $eligibleCount === 0 || $preview['error'] !== null ? ' disabled' : '' ?>>
                            <?= icon('play') ?><span data-label><?= $run ? 'Jalankan ulang perhitungan' : 'Jalankan perhitungan SAW' ?></span>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <?php if ($run && $results): ?>
        <section class="card" data-table data-page-size="20">
            <div class="toolbar">
                <div class="input-group">
                    <?= icon('search') ?>
                    <label class="sr-only" for="t-search">Cari alternatif</label>
                    <input class="input input--sm" type="search" id="t-search" data-table-search placeholder="Cari kode, identitas, atau status">
                </div>
                <span class="small muted">Diurutkan dari nilai preferensi terbesar<?= $tiedCount ? " · {$tiedCount} alternatif bernilai seri" : '' ?></span>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Peringkat</th><th>Kode</th><th>Identitas alternatif</th><th class="num">Nilai preferensi</th><th>Status kelayakan</th><th>Status rekomendasi</th><th><span class="sr-only">Detail</span></th></tr></thead>
                    <tbody>
                    <?php foreach ($results as $row): ?>
                        <tr data-search="<?= e($row['code'] . ' ' . $row['name'] . ' ' . DECISION_LABELS[$row['status']]) ?>">
                            <td><span class="rank<?= (int) $row['rank'] <= 3 ? ' rank--top' : '' ?>"><?= (int) $row['rank'] ?></span><?= (int) $row['is_tied'] ? ' <span class="tag tag--muted" title="Nilai preferensi sama dengan alternatif lain">seri</span>' : '' ?></td>
                            <td class="code"><?= e($row['code']) ?></td>
                            <td><?= e($row['name']) ?></td>
                            <td class="num"><strong><?= num($row['preference_value'], 6) ?></strong></td>
                            <td><?= status_tag($row['eligibility_status'], ELIGIBILITY_LABELS) ?></td>
                            <td><?= status_tag($row['status'], DECISION_LABELS) ?></td>
                            <td><div class="table__actions">
                                <button type="button" class="btn btn--ghost btn--sm" data-modal-open="#detail-modal"
                                        data-fill-code="<?= e($row['code'] . ' · ' . $row['name']) ?>"
                                        data-remote="<?= e(url('assessments/detail', ['id' => $row['alternative_id']])) ?>">Detail perhitungan</button>
                            </div></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="empty" data-table-empty hidden><?= icon('search-x') ?><h4>Tidak ada alternatif yang cocok</h4><p>Ubah kata kunci pencarian.</p></div>
            </div>
            <div class="card__foot"><span data-table-info></span><div class="pager" data-table-pager></div></div>
        </section>

        <?php if (count($runHistory) > 1): ?>
            <section class="card">
                <div class="card__head"><div><h3>Riwayat perhitungan</h3><p>Setiap proses menyimpan snapshot skor dan bobot yang dipakai.</p></div></div>
                <div class="table-wrap">
                    <table class="table table--dense">
                        <thead><tr><th>Waktu</th><th>Dijalankan oleh</th><th class="num">Alternatif</th><th class="num">Tidak ikut</th><th>Versi bobot</th><th class="num">Kuota</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($runHistory as $h): ?>
                            <tr><td class="nowrap"><?= e(date_id($h['created_at'], true)) ?></td><td><?= e($h['runner'] ?? '–') ?></td>
                                <td class="num"><?= (int) $h['alternative_count'] ?></td><td class="num"><?= (int) $h['excluded_count'] ?></td>
                                <td>Versi <?= (int) $h['version_no'] ?></td><td class="num"><?= (int) $h['quota_snapshot'] ?></td>
                                <td><?= (int) $h['is_latest'] ? status_tag('layak', ['layak' => 'Terakhir']) : status_tag('menunggu', ['menunggu' => 'Riwayat']) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>
    <?php elseif (!$run): ?>
        <section class="card"><div class="empty">
            <?= icon('list-ordered') ?>
            <?php if ($eligibleCount === 0): ?>
                <h4>Batch ini belum memiliki alternatif layak</h4>
                <p>Pemeringkatan memerlukan minimal satu alternatif berstatus layak dengan skor C1–C8 lengkap.</p>
                <a class="btn btn--secondary btn--sm" href="<?= e(url('assessments', ['step' => 1])) ?>">Buka penilaian alternatif</a>
            <?php else: ?>
                <h4>Peringkat belum dihitung</h4>
                <p><?= $canRun ? 'Jalankan perhitungan SAW untuk menyimpan nilai preferensi dan peringkat batch ini.' : 'Peringkat tersedia setelah petugas penilai menjalankan perhitungan SAW.' ?></p>
            <?php endif; ?>
        </div></section>
    <?php endif; ?>
</div>

<div class="modal" id="detail-modal" role="dialog" aria-modal="true" aria-labelledby="detail-title" aria-hidden="true">
    <div class="modal__scrim"></div>
    <div class="modal__dialog modal__dialog--xl" tabindex="-1">
        <div class="modal__head">
            <div><h3 id="detail-title">Detail perhitungan</h3><p data-bind="code"></p></div>
            <button type="button" class="btn btn--ghost btn--icon modal__close" data-modal-close aria-label="Tutup"><?= icon('x') ?></button>
        </div>
        <div class="modal__body" data-remote-body></div>
        <div class="modal__foot"><button type="button" class="btn btn--secondary" data-modal-close>Tutup</button></div>
    </div>
</div>
