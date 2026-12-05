<?php
$canManage = Auth::can('alternatives.manage');
$canVerify = Auth::can('alternatives.verify');
$filled = count(array_filter($scores, fn ($s) => $s['score'] !== null));
?>
<div class="page-head">
    <div>
        <h2><?= e($alternative['code']) ?> · <?= e($alternative['name']) ?></h2>
        <p><?= e($alternative['batch_code'] . ' · ' . $alternative['batch_name']) ?><?= (int) $alternative['is_archived'] ? ' · Diarsipkan' : '' ?></p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--ghost" href="<?= e(url('alternatives')) ?>"><?= icon('arrow-left') ?>Daftar</a>
        <?php if ($canVerify && !(int) $alternative['is_archived']): ?>
            <button type="button" class="btn btn--secondary" data-modal-open="#verify-modal"><?= icon('shield-check') ?>Verifikasi kelayakan</button>
        <?php endif; ?>
        <?php if ($canManage && !(int) $alternative['is_archived']): ?>
            <a class="btn btn--primary" href="<?= e(url('alternatives/edit', ['id' => $alternative['id']])) ?>"><?= icon('pencil') ?>Ubah data</a>
        <?php endif; ?>
    </div>
</div>

<div class="grid grid--2-1">
    <div class="stack">
        <section class="card">
            <div class="card__head"><h3>Data alternatif</h3></div>
            <div class="card__body">
                <dl class="dl">
                    <dt>ID</dt><dd class="num"><?= (int) $alternative['id'] ?></dd>
                    <dt>Kode alternatif</dt><dd><?= e($alternative['code']) ?></dd>
                    <dt>Identitas alternatif</dt><dd><?= e($alternative['name']) ?></dd>
                    <dt>Jenis kebutuhan barang</dt><dd><?= e($alternative['need_type']) ?></dd>
                    <dt>Batch donasi</dt><dd><?= e($alternative['batch_code'] . ' · ' . $alternative['batch_name']) ?></dd>
                    <dt>Status kelayakan</dt><dd><?= status_tag($alternative['eligibility_status'], ELIGIBILITY_LABELS) ?></dd>
                    <dt>Keterangan verifikasi</dt><dd><?= $alternative['verification_note'] !== '' ? e($alternative['verification_note']) : '<span class="muted">Belum ada keterangan</span>' ?></dd>
                    <dt>Diverifikasi oleh</dt><dd><?= $alternative['verifier_name'] ? e($alternative['verifier_name']) . ' · ' . e(date_id($alternative['verified_at'], true)) : '<span class="muted">–</span>' ?></dd>
                    <dt>Tanggal pendataan</dt><dd><?= e(date_id($alternative['registered_at'])) ?></dd>
                    <dt>Dibuat</dt><dd><?= e(date_id($alternative['created_at'], true)) ?></dd>
                    <dt>Diperbarui</dt><dd><?= e(date_id($alternative['updated_at'], true)) ?></dd>
                </dl>
            </div>
        </section>

        <section class="card">
            <div class="card__head">
                <div><h3>Skor penilaian</h3><p><?= $filled ?> dari <?= count($scores) ?> kriteria terisi.</p></div>
                <a class="btn btn--ghost btn--sm" href="<?= e(url('assessments', ['step' => 1, 'batch' => $alternative['batch_id']])) ?>">Buka penilaian<?= icon('arrow-right') ?></a>
            </div>
            <div class="table-wrap">
                <table class="table table--dense">
                    <thead><tr><th>Kode</th><th>Kriteria</th><th>Atribut</th><th class="center">Skor</th><th>Keterangan skor</th></tr></thead>
                    <tbody>
                    <?php foreach ($scores as $s): ?>
                        <tr>
                            <td class="code"><?= e($s['code']) ?></td>
                            <td><?= e($s['name']) ?></td>
                            <td><span class="tag tag--<?= e($s['attribute']) ?>"><?= e($s['attribute']) ?></span></td>
                            <td class="center num"><?= $s['score'] !== null ? '<strong>' . (int) $s['score'] . '</strong>' : '<span class="cell-empty">–</span>' ?></td>
                            <td><?= $s['label'] !== null ? e($s['label']) : '<span class="muted">Belum dinilai</span>' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <section class="card">
        <div class="card__head"><div><h3>Riwayat perubahan</h3><p>Catatan audit untuk alternatif ini.</p></div></div>
        <div class="card__body">
            <?php if ($history): ?>
                <ul class="timeline">
                    <?php foreach ($history as $h): ?>
                        <li><div class="timeline__text"><?= e($h['description']) ?></div>
                            <div class="timeline__meta"><?= e($h['full_name'] ?? 'Sistem') ?> · <?= e(date_id($h['created_at'], true)) ?></div></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="muted">Belum ada perubahan yang tercatat sejak data dimuat ke sistem.</p>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php if ($canVerify): ?>
<div class="modal" id="verify-modal" role="dialog" aria-modal="true" aria-labelledby="verify-title" aria-hidden="true">
    <div class="modal__scrim"></div>
    <div class="modal__dialog" tabindex="-1">
        <form method="post" action="<?= e(url('alternatives/verify', ['id' => $alternative['id']])) ?>">
            <?= csrf_field() ?>
            <div class="modal__head">
                <div><h3 id="verify-title">Verifikasi kelayakan <?= e($alternative['code']) ?></h3><p>Hanya alternatif berstatus layak yang ikut diperingkat.</p></div>
                <button type="button" class="btn btn--ghost btn--icon modal__close" data-modal-close aria-label="Tutup"><?= icon('x') ?></button>
            </div>
            <div class="modal__body stack stack--sm">
                <div class="field">
                    <label class="field__label" for="eligibility_status">Status kelayakan</label>
                    <select class="select" id="eligibility_status" name="eligibility_status">
                        <?php foreach (ELIGIBILITY_LABELS as $key => $label): ?>
                            <option value="<?= e($key) ?>"<?= $alternative['eligibility_status'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label class="field__label" for="verification_note">Keterangan verifikasi</label>
                    <textarea class="textarea" id="verification_note" name="verification_note" maxlength="300"><?= e($alternative['verification_note']) ?></textarea>
                    <span class="field__hint">Wajib diisi bila status tidak layak.</span>
                </div>
            </div>
            <div class="modal__foot">
                <button type="button" class="btn btn--secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn--primary">Simpan verifikasi</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
