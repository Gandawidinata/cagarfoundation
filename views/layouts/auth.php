<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Masuk') ?> · <?= e(config('name')) ?></title>
    <link rel="icon" href="<?= e(logo_mark_url()) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/tokens.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/responsive.css')) ?>">
</head>
<body class="auth-page">
<?= $content ?>
<div class="toasts" aria-live="polite">
    <?php foreach (take_flashes() as $f):
        $ico = ['success' => 'circle-check', 'error' => 'circle-alert', 'warning' => 'triangle-alert'][$f['type']] ?? 'info'; ?>
        <div class="toast toast--<?= e($f['type']) ?>" role="status">
            <?= icon($ico) ?>
            <div class="toast__text"><?= e($f['message']) ?></div>
            <button type="button" class="toast__close" aria-label="Tutup pemberitahuan"><?= icon('x') ?></button>
        </div>
    <?php endforeach; ?>
</div>
<script src="<?= e(asset('vendor/lucide.min.js')) ?>"></script>
<script src="<?= e(asset('js/dither.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
