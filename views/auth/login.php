<?php $formError = $GLOBALS['__errors']['form'] ?? ''; $failed = !empty($GLOBALS['__errors']); ?>
<div class="auth">
    <canvas class="auth__canvas" data-dither aria-hidden="true"></canvas>
    <div class="auth__shade" aria-hidden="true"></div>

    <section class="auth__brand">
        <div class="auth__logo">
            <span class="brand-mark"><img src="<?= e(logo_mark_url()) ?>" alt="Logo Cagar Foundation"></span>
            <span class="brand-name"><strong>CAGAR</strong><span>FOUNDATION</span></span>
        </div>
        <div class="auth__bottom">
            <div class="auth__meta">Yayasan Cahaya Keluarga Fitrah<br>Jl. Dr. Ratna No. 10 B, Jatikramat, Jatiasih, Bekasi</div>
            <button type="button" class="auth__motion" data-dither-toggle aria-pressed="false" aria-label="Jeda animasi latar" title="Jeda animasi latar"><?= icon('pause') ?></button>
        </div>
    </section>

    <section class="auth__panel">
        <div class="login" data-failed="<?= $failed ? '1' : '0' ?>">
            <h2>Masuk</h2>
            <p class="login__lead">Gunakan akun yang diberikan administrator.</p>

            <?php if ($formError !== ''): ?>
                <div class="notice notice--danger" role="alert" style="margin-bottom: var(--s-4)">
                    <?= icon('circle-alert') ?><div><?= e($formError) ?></div>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= e(url('login/submit')) ?>" novalidate>
                <?= csrf_field() ?>
                <div class="field<?= has_error('username') ? ' has-error' : '' ?>">
                    <label class="field__label" for="username">Nama pengguna</label>
                    <div class="input-group">
                        <?= icon('user-round') ?>
                        <input class="input" type="text" id="username" name="username" value="<?= e(old('username')) ?>"
                               autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="30" required
                               <?= $failed ? '' : 'autofocus' ?> aria-describedby="username-error">
                    </div>
                    <span id="username-error"><?= field_error('username') ?></span>
                </div>
                <div class="field<?= has_error('password') ? ' has-error' : '' ?>">
                    <label class="field__label" for="password">Kata sandi</label>
                    <div class="input-group input-group--action">
                        <?= icon('lock-keyhole') ?>
                        <input class="input" type="password" id="password" name="password" autocomplete="current-password"
                               maxlength="200" required aria-describedby="password-error">
                        <button type="button" class="input-group__btn" data-toggle-password="#password"
                                aria-label="Tampilkan kata sandi" aria-pressed="false"><?= icon('eye') ?></button>
                    </div>
                    <span id="password-error"><?= field_error('password') ?></span>
                </div>
                <button type="submit" class="btn btn--primary" data-loading-text="Memeriksa…">
                    <span data-label>Masuk</span><?= icon('arrow-right') ?>
                </button>
            </form>

            <p class="login__foot">Akses dibatasi sesuai peran: Administrator, Petugas Penilai, dan Pengurus. Sesi berakhir otomatis setelah tidak ada aktivitas.</p>
        </div>
    </section>
</div>
