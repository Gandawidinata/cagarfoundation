<?php
/**
 * CAGAR FOUNDATION — front controller.
 * Seluruh permintaan masuk melalui berkas ini: index.php?r=<rute>
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require $root . '/helpers/functions.php';
require $root . '/config/database.php';

date_default_timezone_set(config('timezone'));
mb_internal_encoding('UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', is_debug() ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', $root . '/storage/logs/php-error.log');

set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});
set_exception_handler(function (Throwable $e): void {
    app_log(get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (is_debug()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=UTF-8');
        echo $e;
        exit;
    }
    // Mode production: tanpa stack trace maupun detail internal.
    abort(500);
});

foreach (['models', 'services', 'middleware', 'controllers'] as $dir) {
    foreach (glob($root . "/{$dir}/*.php") as $file) {
        require_once $file;
    }
}

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");
header('Cache-Control: no-store, max-age=0');

Migrator::ensure(db());
Auth::start();

// [metode, controller, aksi]. Rute POST selalu melewati pemeriksaan CSRF.
$routes = [
    'login'                  => ['GET',  AuthController::class, 'showLogin'],
    'login/submit'           => ['POST', AuthController::class, 'login'],
    'logout'                 => ['POST', AuthController::class, 'logout'],
    'dashboard'              => ['GET',  DashboardController::class, 'index'],

    'alternatives'           => ['GET',  AlternativeController::class, 'index'],
    'alternatives/create'    => ['GET',  AlternativeController::class, 'create'],
    'alternatives/store'     => ['POST', AlternativeController::class, 'store'],
    'alternatives/show'      => ['GET',  AlternativeController::class, 'show'],
    'alternatives/edit'      => ['GET',  AlternativeController::class, 'edit'],
    'alternatives/update'    => ['POST', AlternativeController::class, 'update'],
    'alternatives/archive'   => ['POST', AlternativeController::class, 'archive'],
    'alternatives/restore'   => ['POST', AlternativeController::class, 'restore'],
    'alternatives/delete'    => ['POST', AlternativeController::class, 'destroy'],
    'alternatives/verify'    => ['POST', AlternativeController::class, 'verify'],
    'alternatives/import'    => ['POST', AlternativeController::class, 'import'],
    'alternatives/export'    => ['GET',  AlternativeController::class, 'export'],
    'alternatives/template'  => ['GET',  AlternativeController::class, 'template'],
    'batches/store'          => ['POST', AlternativeController::class, 'storeBatch'],

    'criteria'               => ['GET',  CriteriaController::class, 'index'],
    'criteria/update'        => ['POST', CriteriaController::class, 'updateInfo'],
    'criteria/weights'       => ['POST', CriteriaController::class, 'saveWeights'],
    'criteria/subcriteria'   => ['POST', CriteriaController::class, 'updateSubcriteria'],

    'assessments'            => ['GET',  AssessmentController::class, 'index'],
    'assessments/save'       => ['POST', AssessmentController::class, 'saveScores'],
    'assessments/run'        => ['POST', AssessmentController::class, 'run'],
    'assessments/export'     => ['GET',  AssessmentController::class, 'export'],
    'assessments/detail'     => ['GET',  AssessmentController::class, 'detail'],
    'assessments/quota'      => ['POST', AssessmentController::class, 'quota'],
    'assessments/decide'     => ['POST', AssessmentController::class, 'decide'],

    'reports'                => ['GET',  ReportController::class, 'show'],

    'account'                => ['GET',  SettingsController::class, 'account'],
    'account/password'       => ['POST', SettingsController::class, 'changePassword'],
    'settings'               => ['GET',  SettingsController::class, 'index'],
    'settings/rules'         => ['POST', SettingsController::class, 'saveRules'],
    'settings/users/store'   => ['POST', SettingsController::class, 'userStore'],
    'settings/users/update'  => ['POST', SettingsController::class, 'userUpdate'],
    'settings/users/reset'   => ['POST', SettingsController::class, 'userReset'],
    'settings/backup'        => ['POST', SettingsController::class, 'backupCreate'],
    'settings/backup/download' => ['GET', SettingsController::class, 'backupDownload'],
    'settings/backup/restore'  => ['POST', SettingsController::class, 'backupRestore'],
];

$route = trim((string) ($_GET['r'] ?? ''), '/');
if ($route === '') {
    redirect(Auth::check() ? 'dashboard' : 'login');
}
if (!isset($routes[$route])) {
    abort(404);
}
[$method, $controller, $action] = $routes[$route];
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== $method) {
    if ($method === 'POST') {
        // Rute aksi dibuka langsung lewat alamat: kembalikan ke halaman induknya.
        redirect(Auth::check() ? 'dashboard' : 'login');
    }
    abort(404);
}
if ($method === 'POST') {
    verify_csrf();
}

(new $controller())->{$action}();
