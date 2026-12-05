<?php
/** Tahap 6 — Keputusan penerima. Nilai SAW hanya rekomendasi; keputusan akhir oleh pengurus. */
$results = $results ?? [];
$counts = ['menunggu' => 0, 'direkomendasikan' => 0, 'disetujui' => 0, 'tidak_disetujui' => 0];
foreach ($results as $r) {
    $counts[$r['status']]++;
}
$quota = (int) $batch['quota'];
$lastInQuota = null;
foreach ($results as $i => $r) {
    if ((int) $r['within_quota'] === 1) {
        $lastInQuota = $i;
    }
}
$locked = $run && $stale;
?>
<div class="stack">
    <div class="grid grid--2-1" style="align-items: start">
        <section class="card">
            <div class="card__head"><div><h3>Ringkasan keputusan</h3><p>Sistem tidak menetapkan penerima secara otomatis. Persetujuan dan penolakan dicatat oleh pengurus.</p></div></div>
            <div class="card__body">
                <div class="grid grid--stats" style="gap: var(--s-4)">
                    <?php foreach (['direkomendasikan' => 'Direkomendasikan', 'disetujui' => 'Disetujui', 'tidak_disetujui' => 'Tidak disetujui', 'menunggu' => 'Menunggu verifikasi'] as $key => $label): ?>
                        <div>
                            <div class="small"><?= status_tag($key, [$key => $label]) ?></div>
                            <div class="stat__value" style="font-size: var(--text-xl)"><?= (int) $counts[$key] ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if ($quota > 0 && $counts['disetujui'] > $quota): ?>
                    <div class="notice notice--warning mt-4"><?= icon('triangle-alert') ?><div>Jumlah yang disetujui (<?= (int) $counts['disetujui'] ?>) melebihi kuota bantuan (<?= $quota ?>). Sesuaikan kuota atau tinjau kembali keputusan.</div></div>
                <?php endif; ?>
            </div>
        </section>

        <section class="card">
            <div class="card__head"><div><h3>Kuota bantuan</h3><p><?= e($batch['donation_type']) ?></p></div></div>
            <div class="card__body">
                <?php if ($canDecide): ?>
                    <form method="post" action="<?= e(url('assessments/quota')) ?>" class="row" style="align-items: flex-end">
                        <?= csrf_field() ?>
                        <div class="field" style="flex: 1; min-width: 120px">
                            <label class="field__label" for="quota">Jumlah penerima</label>
                            <input class="input num" type="number" id="quota" name="quota" min="0" max="100000" value="<?= $quota ?>" required>
                        </div>
                        <button type="submit" class="btn btn--secondary">Simpan kuota</button>
                    </form>
                <?php else: ?>
                    <div class="stat__value"><?= $quota ?></div><div class="small muted">penerima · diatur oleh pengurus</div>
                <?php endif; ?>
                <p class="small muted mt-4">Pemecah seri: <?= e($tieBreakers[$run['tie_breaker'] ?? $data['settings']['tie_breaker']] ?? '–') ?>. Aturan ini diatur administrator pada Pengaturan sistem.</p>
            </div>
        </section>
    </div>

    <?php if ($run && $results): ?>
        <section class="card" data-table data-page-size="20">
            <div class="toolbar">
                <div class="input-group">
                    <?= icon('search') ?>
                    <label class="sr-only" for="t-search">Cari alternatif</label>
                    <input class="input input--sm" type="search" id="t-search" data-table-search placeholder="Cari kode, identitas, atau status">
                </div>
                <span class="small muted">Garis putus-putus menandai batas kuota <?= $quota ?> penerima</span>
                <?php if (!$canDecide): ?><span class="toolbar__spacer"></span><span class="small muted">Keputusan hanya dapat dicatat oleh pengurus</span><?php endif; ?>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Peringkat</th><th>Kode</th><th>Identitas alternatif</th><th class="num">Nilai preferensi</th><th>Status</th><th>Keterangan keputusan</th><?php if ($canDecide): ?><th><span class="sr-only">Tindakan</span></th><?php endif; ?></tr></thead>
                    <tbody>
                    <?php foreach ($results as $i => $row): ?>
                        <tr class="<?= $i === $lastInQuota && $i < count($results) - 1 ? 'is-cut' : '' ?>" data-search="<?= e($row['code'] . ' ' . $row['name'] . ' ' . DECISION_LABELS[$row['status']]) ?>">
                            <td><span class="rank<?= (int) $row['within_quota'] ? ' rank--top' : '' ?>"><?= (int) $row['rank'] ?></span><?= (int) $row['is_tied'] ? ' <span class="tag tag--muted">seri</span>' : '' ?></td>
                            <td class="code"><?= e($row['code']) ?></td>
                            <td><?= e($row['name']) ?></td>
                            <td class="num"><?= num($row['preference_value'], 6) ?></td>
                            <td><?= status_tag($row['status'], DECISION_LABELS) ?></td>
                            <td class="small"><?= ($row['decision_note'] ?? '') !== '' ? e($row['decision_note']) : '<span class="cell-empty">–</span>' ?>
                                <?php if ($row['decider'] && in_array($row['decision_status'], ['disetujui', 'tidak_disetujui'], true)): ?><div class="xsmall muted"><?= e($row['decider']) ?> · <?= e(date_id($row['decided_at'], true)) ?></div><?php endif; ?></td>
                            <?php if ($canDecide): ?>
                                <td><div class="table__actions">
                                    <?php $decided = in_array($row['decision_status'], ['disetujui', 'tidak_disetujui'], true); ?>
                                    <?php if ($row['decision_status'] !== 'disetujui'): ?>
                                        <button type="button" class="btn btn--secondary btn--sm" data-modal-open="#decide-modal"<?= $locked ? ' disabled' : '' ?>
                                                data-fill-alternative_id="<?= (int) $row['alternative_id'] ?>" data-fill-status="disetujui" data-fill-note=""
                                                data-fill-code="<?= e($row['code'] . ' · ' . $row['name']) ?>" data-fill-heading="Setujui sebagai penerima"><?= icon('check') ?>Setujui</button>
                                    <?php endif; ?>
                                    <?php if ($row['decision_status'] !== 'tidak_disetujui'): ?>
                                        <button type="button" class="btn btn--danger btn--sm" data-modal-open="#decide-modal"<?= $locked ? ' disabled' : '' ?>
                                                data-fill-alternative_id="<?= (int) $row['alternative_id'] ?>" data-fill-status="tidak_disetujui" data-fill-note=""
                                                data-fill-code="<?= e($row['code'] . ' · ' . $row['name']) ?>" data-fill-heading="Tolak sebagai penerima"><?= icon('x') ?>Tolak</button>
                                    <?php endif; ?>
                                    <?php if ($decided): ?>
                                        <button type="button" class="btn btn--ghost btn--icon" data-modal-open="#decide-modal"<?= $locked ? ' disabled' : '' ?> aria-label="Batalkan keputusan <?= e($row['code']) ?>" title="Batalkan keputusan (koreksi)"
                                                data-fill-alternative_id="<?= (int) $row['alternative_id'] ?>" data-fill-status="menunggu" data-fill-note=""
                                                data-fill-code="<?= e($row['code'] . ' · ' . $row['name']) ?>" data-fill-heading="Batalkan keputusan"><?= icon('undo-2') ?></button>
                                    <?php endif; ?>
                                </div></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="empty" data-table-empty hidden><?= icon('search-x') ?><h4>Tidak ada alternatif yang cocok</h4><p>Ubah kata kunci pencarian.</p></div>
            </div>
            <div class="card__foot"><span data-table-info></span><div class="pager" data-table-pager></div></div>
        </section>
    <?php else: ?>
        <section class="card"><div class="empty">
            <?= icon('gavel') ?><h4>Belum ada hasil pemeringkatan untuk diputuskan</h4>
            <p>Keputusan penerima dicatat setelah perhitungan SAW dijalankan pada tahap pemeringkatan.</p>
            <a class="btn btn--secondary btn--sm" href="<?= e(url('assessments', ['step' => 5])) ?>">Buka pemeringkatan</a>
        </div></section>
    <?php endif; ?>

    <section class="card">
        <div class="card__head"><div><h3>Riwayat keputusan dan koreksi</h3><p>Setiap persetujuan, penolakan, dan pembatalan tersimpan beserta waktu dan pengurus yang mencatatnya.</p></div></div>
        <?php if ($decisionHistory): ?>
            <div class="table-wrap">
                <table class="table table--dense">
                    <thead><tr><th>Waktu</th><th>Kode</th><th>Keputusan</th><th>Keterangan</th><th>Oleh</th><th>Catatan</th></tr></thead>
                    <tbody>
                    <?php foreach ($decisionHistory as $h): ?>
                        <tr>
                            <td class="nowrap"><?= e(date_id($h['decided_at'], true)) ?></td>
                            <td class="code"><?= e($h['code']) ?></td>
                            <td><?= $h['status'] === 'menunggu' ? status_tag('menunggu', ['menunggu' => 'Keputusan dibatalkan']) : status_tag($h['status'], DECISION_LABELS) ?></td>
                            <td><?= $h['note'] !== '' ? e($h['note']) : '<span class="cell-empty">–</span>' ?></td>
                            <td class="nowrap"><?= e($h['decider'] ?? '–') ?></td>
                            <td class="small muted"><?= (int) $h['is_current'] && $run && (int) $h['run_id'] === (int) $run['id'] ? 'Berlaku' : 'Digantikan' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="card__body"><p class="muted">Belum ada keputusan yang dicatat untuk batch ini.</p></div>
        <?php endif; ?>
    </section>
</div>

<?php if ($canDecide): ?>
<div class="modal" id="decide-modal" role="dialog" aria-modal="true" aria-labelledby="decide-title" aria-hidden="true">
    <div class="modal__scrim"></div>
    <div class="modal__dialog" tabindex="-1">
        <form method="post" action="<?= e(url('assessments/decide')) ?>">
            <?= csrf_field() ?><input type="hidden" name="alternative_id"><input type="hidden" name="status">
            <div class="modal__head">
                <div><h3 id="decide-title" data-bind="heading">Keputusan penerima</h3><p data-bind="code"></p></div>
                <button type="button" class="btn btn--ghost btn--icon modal__close" data-modal-close aria-label="Tutup"><?= icon('x') ?></button>
            </div>
            <div class="modal__body">
                <div class="field">
                    <label class="field__label" for="d-note">Keterangan keputusan</label>
                    <textarea class="textarea" id="d-note" name="note" maxlength="300" placeholder="Mis. hasil verifikasi stok dan kelengkapan berkas"></textarea>
                    <span class="field__hint">Opsional untuk persetujuan; wajib untuk penolakan dan pembatalan keputusan.</span>
                </div>
            </div>
            <div class="modal__foot">
                <button type="button" class="btn btn--secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn--primary" data-loading-text="Menyimpan…"><span data-label>Simpan keputusan</span></button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
