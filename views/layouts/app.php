<?php
$user = Auth::user();
$route = (string) ($_GET['r'] ?? 'dashboard');
$section = explode('/', $route)[0];
$reportType = (string) ($_GET['type'] ?? 'alternatives');
$nav = [
    ['dashboard', 'Dashboard', 'layout-dashboard', true],
    ['alternatives', 'Data Calon Penerima', 'users', Auth::can('alternatives.view')],
    ['criteria', 'Kriteria dan Bobot', 'sliders-horizontal', Auth::can('criteria.view')],
    ['assessments', 'Penilaian dan Seleksi SAW', 'calculator', Auth::can('assessment.view')],
];
$crumbs = [
    'dashboard' => 'Ringkasan', 'alternatives' => 'Data Calon Penerima', 'batches' => 'Data Calon Penerima',
    'criteria' => 'Kriteria dan Bobot', 'assessments' => 'Penilaian dan Seleksi SAW', 'reports' => 'Laporan',
    'account' => 'Akun', 'settings' => 'Pengaturan',
];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Dashboard') ?> · <?= e(config('name')) ?></title>
    <link rel="icon" href="<?= e(logo_mark_url()) ?>">
    <link rel="preload" href="<?= e(base_path()) ?>/assets/fonts/dm-sans-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e(asset('css/tokens.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/responsive.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/print.css')) ?>">
</head>
<body>
<a class="skip-link" href="#konten">Lewati ke konten</a>
<div class="shell">
    <aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
        <a class="sidebar__brand" href="<?= e(url('dashboard')) ?>">
            <span class="brand-mark"><img src="<?= e(logo_mark_url()) ?>" alt=""></span>
            <span class="brand-name"><strong>CAGAR</strong><span>FOUNDATION</span></span>
        </a>
        <nav class="sidebar__nav">
            <span class="nav-indicator" aria-hidden="true"></span>
            <div class="nav-label">Menu</div>
            <?php foreach ($nav as [$key, $label, $ico, $allowed]): if (!$allowed) continue; ?>
                <a class="nav-item<?= $section === $key || ($key === 'alternatives' && $section === 'batches') ? ' is-active' : '' ?>"
                   href="<?= e(url($key)) ?>"<?= $section === $key ? ' aria-current="page"' : '' ?>>
                    <?= icon($ico) ?><span><?= e($label) ?></span>
                </a>
            <?php endforeach; ?>
            <?php if (Auth::can('reports.view')): ?>
                <div class="nav-group<?= $section === 'reports' ? ' is-open' : '' ?>">
                    <button type="button" class="nav-item<?= $section === 'reports' ? ' is-active' : '' ?>" data-nav-group
                            aria-expanded="<?= $section === 'reports' ? 'true' : 'false' ?>" aria-controls="nav-laporan">
                        <?= icon('file-text') ?><span>Laporan</span><?= icon('chevron-down', 'nav-item__chevron') ?>
                    </button>
                    <div class="nav-sub" id="nav-laporan">
                        <div class="nav-sub__inner">
                            <?php foreach (ReportController::TYPES as $typeKey => $typeMeta): ?>
                                <a href="<?= e(url('reports', ['type' => $typeKey])) ?>"
                                   class="<?= $section === 'reports' && $reportType === $typeKey ? 'is-active' : '' ?>"><?= e($typeMeta['menu']) ?></a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </nav>
        <div class="sidebar__foot">Yayasan Cahaya Keluarga Fitrah<br>Metode Simple Additive Weighting</div>
    </aside>
    <div class="scrim" aria-hidden="true"></div>

    <div class="main">
        <header class="topbar">
            <button type="button" class="btn btn--ghost btn--icon topbar__menu" data-nav-toggle aria-label="Buka menu navigasi" aria-controls="sidebar">
                <?= icon('menu') ?>
            </button>
            <div class="topbar__title">
                <div class="topbar__crumb"><?= e($crumbs[$section] ?? 'Cagar Foundation') ?></div>
                <h1><?= e($title ?? '') ?></h1>
            </div>
            <div class="topbar__spacer"></div>
            <div class="topbar__date"><?= e(date_id(date('Y-m-d'))) ?></div>
            <div class="profile">
                <button type="button" class="profile__btn" data-menu-toggle="#profile-menu" aria-haspopup="true" aria-expanded="false">
                    <span class="avatar" aria-hidden="true"><?= e(user_initials($user['full_name'])) ?></span>
                    <span class="profile__meta"><strong><?= e($user['full_name']) ?></strong><span><?= e(ROLE_LABELS[$user['role']]) ?></span></span>
                    <?= icon('chevron-down', 'profile__chev') ?>
                    <span class="sr-only">Menu akun</span>
                </button>
                <div class="menu" id="profile-menu">
                    <div class="menu__head"><strong><?= e($user['full_name']) ?></strong><span>@<?= e($user['username']) ?> · <?= e(ROLE_LABELS[$user['role']]) ?></span></div>
                    <a class="menu__item" href="<?= e(url('account')) ?>"><?= icon('user-round') ?>Akun saya</a>
                    <?php if (Auth::can('settings.manage')): ?>
                        <a class="menu__item" href="<?= e(url('settings')) ?>"><?= icon('settings') ?>Pengaturan sistem</a>
                    <?php endif; ?>
                    <div class="menu__sep"></div>
                    <form method="post" action="<?= e(url('logout')) ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="menu__item menu__item--danger"><?= icon('log-out') ?>Keluar</button>
                    </form>
                </div>
            </div>
        </header>

        <main class="content" id="konten" tabindex="-1">
            <?php if ((int) $user['must_change_password'] === 1 && $route !== 'account'): ?>
                <div class="notice notice--warning no-print" style="margin-bottom: var(--s-6)">
                    <?= icon('key-round') ?>
                    <div><strong>Akun ini masih memakai kata sandi awal.</strong> Ganti kata sandi sebelum sistem digunakan secara operasional.</div>
                    <a class="btn btn--secondary btn--sm notice__action" href="<?= e(url('account')) ?>">Ganti kata sandi</a>
                </div>
            <?php endif; ?>
            <?= $content ?>
        </main>
        <footer class="page-foot">Cagar Foundation · Sistem Pendukung Keputusan Pemilihan Penerima Donasi Barang</footer>
    </div>
</div>

<div class="toasts" aria-live="polite">
    <?php foreach (take_flashes() as $f):
        $ico = ['success' => 'circle-check', 'error' => 'circle-alert', 'warning' => 'triangle-alert'][$f['type']] ?? 'info'; ?>
        <div class="toast toast--<?= e($f['type']) ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>">
            <?= icon($ico) ?>
            <div class="toast__text"><?= e($f['message']) ?></div>
            <button type="button" class="toast__close" aria-label="Tutup pemberitahuan"><?= icon('x') ?></button>
        </div>
    <?php endforeach; ?>
</div>

<div class="modal" id="confirm-modal" role="dialog" aria-modal="true" aria-labelledby="confirm-title" aria-hidden="true">
    <div class="modal__scrim"></div>
    <div class="modal__dialog" tabindex="-1" style="max-width: 420px">
        <div class="modal__head"><h3 id="confirm-title">Konfirmasi tindakan</h3></div>
        <div class="modal__body"><p data-confirm-text></p></div>
        <div class="modal__foot">
            <button type="button" class="btn btn--secondary" data-modal-close>Batal</button>
            <button type="button" class="btn btn--primary" data-confirm-ok>Lanjutkan</button>
        </div>
    </div>
</div>

<script src="<?= e(asset('vendor/lucide.min.js')) ?>"></script>
<?php foreach (($scripts ?? []) as $script): ?>
    <script src="<?= e(asset($script)) ?>"></script>
<?php endforeach; ?>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
