<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · CAGAR FOUNDATION</title>
    <link rel="stylesheet" href="<?= e(asset('css/tokens.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>">
</head>
<body>
<main class="error-page">
    <div class="error-page__box">
        <div class="error-page__code"><?= (int) $status ?></div>
        <h1><?= e($title) ?></h1>
        <p><?= e($message) ?></p>
        <a class="btn btn--primary" href="<?= e(url(!empty($_SESSION['user_id']) ? 'dashboard' : 'login')) ?>">Kembali ke <?= !empty($_SESSION['user_id']) ? 'dashboard' : 'halaman masuk' ?></a>
    </div>
</main>
</body>
</html>
