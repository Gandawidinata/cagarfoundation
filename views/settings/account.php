<?php $field = fn (string $key) => 'field' . (has_error($key) ? ' has-error' : ''); ?>
<div class="page-head">
    <div><h2>Akun saya</h2><p>Informasi akun dan penggantian kata sandi.</p></div>
</div>

<div class="grid grid--1-1" style="max-width: 1040px">
    <section class="card">
        <div class="card__head"><h3>Informasi akun</h3></div>
        <div class="card__body">
            <dl class="dl" style="grid-template-columns: 140px minmax(0, 1fr)">
                <dt>Nama lengkap</dt><dd><?= e($user['full_name']) ?></dd>
                <dt>Nama pengguna</dt><dd><?= e($user['username']) ?></dd>
                <dt>Peran</dt><dd><?= e(ROLE_LABELS[$user['role']]) ?></dd>
                <dt>Masuk terakhir</dt><dd><?= e(date_id($user['last_login_at'], true)) ?></dd>
                <dt>Kata sandi</dt><dd><?= (int) $user['must_change_password'] ? status_tag('tidak_layak', ['tidak_layak' => 'Masih kata sandi awal']) : status_tag('layak', ['layak' => 'Sudah diganti']) ?></dd>
            </dl>
        </div>
    </section>

    <section class="card">
        <div class="card__head"><div><h3>Ganti kata sandi</h3><p>Minimal 10 karakter, memuat huruf dan angka.</p></div></div>
        <form method="post" action="<?= e(url('account/password')) ?>" novalidate>
            <?= csrf_field() ?>
            <div class="card__body stack stack--sm">
                <div class="<?= $field('current_password') ?>">
                    <label class="field__label" for="current_password">Kata sandi saat ini</label>
                    <input class="input" type="password" id="current_password" name="current_password" autocomplete="current-password" required>
                    <?= field_error('current_password') ?>
                </div>
                <div class="<?= $field('password') ?>">
                    <label class="field__label" for="password">Kata sandi baru</label>
                    <div class="input-group input-group--action">
                        <?= icon('lock-keyhole') ?>
                        <input class="input" type="password" id="password" name="password" autocomplete="new-password" minlength="10" required>
                        <button type="button" class="input-group__btn" data-toggle-password="#password" aria-label="Tampilkan kata sandi" aria-pressed="false"><?= icon('eye') ?></button>
                    </div>
                    <?= field_error('password') ?>
                </div>
                <div class="<?= $field('password_confirmation') ?>">
                    <label class="field__label" for="password_confirmation">Ulangi kata sandi baru</label>
                    <input class="input" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
                    <?= field_error('password_confirmation') ?>
                </div>
                <div class="form-actions" style="margin-top: var(--s-2)">
                    <button type="submit" class="btn btn--primary" data-loading-text="Menyimpan…"><span data-label>Ganti kata sandi</span></button>
                </div>
            </div>
        </form>
    </section>
</div>
