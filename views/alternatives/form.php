<?php
$isEdit = $alternative !== null;
$val = fn (string $key, $default = '') => old($key, $isEdit ? $alternative[$key] : $default);
$action = $isEdit ? url('alternatives/update', ['id' => $alternative['id']]) : url('alternatives/store');
$field = fn (string $key) => 'field' . (has_error($key) ? ' has-error' : '');
?>
<div class="page-head">
    <div>
        <h2><?= $isEdit ? 'Ubah data ' . e($alternative['code']) : 'Tambah calon penerima' ?></h2>
        <p>Identitas dicatat secara anonim. Jangan memasukkan nama asli, alamat, atau nomor telepon sebelum ada persetujuan penggunaan data.</p>
    </div>
    <a class="btn btn--ghost" href="<?= e($isEdit ? url('alternatives/show', ['id' => $alternative['id']]) : url('alternatives')) ?>"><?= icon('arrow-left') ?>Kembali</a>
</div>

<section class="card" style="max-width: 820px">
    <form method="post" action="<?= e($action) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="card__body">
            <div class="form-grid">
                <div class="<?= $field('code') ?>">
                    <label class="field__label" for="code">Kode alternatif<span class="req">*</span></label>
                    <input class="input" id="code" name="code" value="<?= e($val('code', $nextCode)) ?>" maxlength="20" required autocapitalize="characters" spellcheck="false">
                    <?= field_error('code') ?: '<span class="field__hint">Kode unik, mis. CP101. Dipakai sebagai identitas pada matriks dan laporan.</span>' ?>
                </div>
                <div class="<?= $field('registered_at') ?>">
                    <label class="field__label" for="registered_at">Tanggal pendataan<span class="req">*</span></label>
                    <input class="input" type="date" id="registered_at" name="registered_at" value="<?= e($val('registered_at', date('Y-m-d'))) ?>" max="<?= date('Y-m-d') ?>" required>
                    <?= field_error('registered_at') ?>
                </div>
                <div class="<?= $field('name') ?> span-2">
                    <label class="field__label" for="name">Identitas alternatif<span class="req">*</span></label>
                    <input class="input" id="name" name="name" value="<?= e($val('name')) ?>" maxlength="100" required placeholder="Mis. Calon Penerima 101">
                    <?= field_error('name') ?: '<span class="field__hint">Gunakan alias atau kode keluarga, bukan identitas pribadi.</span>' ?>
                </div>
                <div class="<?= $field('need_type') ?>">
                    <label class="field__label" for="need_type">Jenis kebutuhan barang<span class="req">*</span></label>
                    <input class="input" id="need_type" name="need_type" value="<?= e($val('need_type', $defaultBatch['donation_type'] ?? '')) ?>" maxlength="100" required>
                    <?= field_error('need_type') ?>
                </div>
                <div class="<?= $field('batch_id') ?>">
                    <label class="field__label" for="batch_id">Batch donasi<span class="req">*</span></label>
                    <select class="select" id="batch_id" name="batch_id" required>
                        <?php $selected = (int) $val('batch_id', $defaultBatch['id'] ?? 0); foreach ($batches as $b): ?>
                            <option value="<?= (int) $b['id'] ?>"<?= $selected === (int) $b['id'] ? ' selected' : '' ?>><?= e($b['code'] . ' · ' . $b['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error('batch_id') ?>
                </div>
            </div>
            <?php if (!$isEdit): ?>
                <div class="notice notice--info mt-6"><?= icon('info') ?><div>Data baru berstatus <strong>menunggu verifikasi</strong>. Penilaian C1–C8 dan verifikasi kelayakan dilakukan pada menu Penilaian dan Seleksi SAW.</div></div>
            <?php endif; ?>
            <div class="form-actions">
                <a class="btn btn--secondary" href="<?= e($isEdit ? url('alternatives/show', ['id' => $alternative['id']]) : url('alternatives')) ?>">Batal</a>
                <button type="submit" class="btn btn--primary" data-loading-text="Menyimpan…"><span data-label><?= $isEdit ? 'Simpan perubahan' : 'Simpan data' ?></span></button>
            </div>
        </div>
    </form>
</section>
