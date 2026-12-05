<?php
/** Fungsi bantu umum: konfigurasi, URL, escaping, CSRF, flash, format, dan view. */

function config(string $key, mixed $default = null): mixed
{
    static $config = null;
    $config ??= require dirname(__DIR__) . '/config/app.php';
    return $config[$key] ?? $default;
}

function is_debug(): bool
{
    return config('env') === 'development';
}

/** Escape keluaran HTML (pencegahan XSS). */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_path(): string
{
    static $base = null;
    if ($base === null) {
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    }
    return $base;
}

/** URL rute aplikasi, mis. url('alternatives', ['page' => 2]). */
function url(string $route = 'dashboard', array $params = []): string
{
    $query = http_build_query(array_merge(['r' => $route], $params));
    return base_path() . '/index.php?' . $query;
}

function asset(string $path): string
{
    $file = dirname(__DIR__) . '/public/assets/' . $path;
    $version = is_file($file) ? filemtime($file) : 1;
    return base_path() . '/assets/' . $path . '?v=' . $version;
}

function redirect(string $route, array $params = []): never
{
    header('Location: ' . url($route, $params));
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function input(string $key, mixed $default = ''): mixed
{
    $value = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $value;
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

// --- CSRF ------------------------------------------------------------------

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = (string) ($_POST['_csrf'] ?? '');
    if ($token === '' || empty($_SESSION['_csrf']) || !hash_equals($_SESSION['_csrf'], $token)) {
        abort(419, 'Sesi formulir sudah tidak berlaku. Muat ulang halaman lalu coba lagi.');
    }
}

// --- Flash & input lama ------------------------------------------------------

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $flashes = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $flashes;
}

function keep_old(array $data, array $errors = []): void
{
    unset($data['_csrf'], $data['password'], $data['password_confirmation'], $data['current_password']);
    $_SESSION['_old'] = $data;
    $_SESSION['_errors'] = $errors;
}

function old(string $key, mixed $default = ''): mixed
{
    return $GLOBALS['__old'][$key] ?? $default;
}

function field_error(string $key): string
{
    $message = $GLOBALS['__errors'][$key] ?? '';
    return $message === '' ? '' : '<p class="field__error" role="alert">' . e($message) . '</p>';
}

function has_error(string $key): bool
{
    return isset($GLOBALS['__errors'][$key]);
}

// --- Format ------------------------------------------------------------------

/** Angka desimal gaya Indonesia (koma sebagai pemisah desimal). */
function num(float|int|string|null $value, int $decimals = 4): string
{
    return $value === null || $value === '' ? '–' : number_format((float) $value, $decimals, ',', '.');
}

function date_id(?string $date, bool $withTime = false): string
{
    if (!$date) {
        return '–';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return '–';
    }
    $months = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
        'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $text = (int) date('j', $ts) . ' ' . $months[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    return $withTime ? $text . ', ' . date('H.i', $ts) : $text;
}

function roman_month(int $month): string
{
    return ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][$month] ?? '';
}

function time_ago(string $datetime): string
{
    $diff = time() - strtotime($datetime);
    if ($diff < 60) {
        return 'baru saja';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . ' menit lalu';
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . ' jam lalu';
    }
    if ($diff < 604800) {
        return floor($diff / 86400) . ' hari lalu';
    }
    return date_id($datetime);
}

const ROLE_LABELS = ['admin' => 'Administrator', 'penilai' => 'Petugas Penilai', 'pengurus' => 'Pengurus'];
const ELIGIBILITY_LABELS = ['menunggu' => 'Menunggu verifikasi', 'layak' => 'Layak', 'tidak_layak' => 'Tidak layak'];
const DECISION_LABELS = [
    'menunggu' => 'Menunggu verifikasi', 'direkomendasikan' => 'Direkomendasikan',
    'disetujui' => 'Disetujui', 'tidak_disetujui' => 'Tidak disetujui',
];
const STATUS_TONES = [
    'menunggu' => 'neutral', 'layak' => 'success', 'tidak_layak' => 'danger',
    'direkomendasikan' => 'accent', 'disetujui' => 'success', 'tidak_disetujui' => 'danger',
];

/** Penanda status: titik berwarna + teks (tidak bergantung pada warna saja). */
function status_tag(string $status, array $labels): string
{
    $tone = STATUS_TONES[$status] ?? 'neutral';
    return '<span class="status status--' . $tone . '"><span class="status__dot" aria-hidden="true"></span>'
        . e($labels[$status] ?? $status) . '</span>';
}

function icon(string $name, string $class = ''): string
{
    return '<i data-lucide="' . e($name) . '" class="icon ' . e($class) . '" aria-hidden="true"></i>';
}

// --- View & galat --------------------------------------------------------------

/** Merender view di dalam layout. */
function view(string $__template, array $__data = [], string $__layout = 'app'): never
{
    $GLOBALS['__old'] = $_SESSION['_old'] ?? [];
    $GLOBALS['__errors'] = $_SESSION['_errors'] ?? [];
    unset($_SESSION['_old'], $_SESSION['_errors']);

    extract($__data, EXTR_SKIP);
    ob_start();
    require dirname(__DIR__) . '/views/' . $__template . '.php';
    $content = ob_get_clean();
    require dirname(__DIR__) . '/views/layouts/' . $__layout . '.php';
    exit;
}

/** Merender potongan view tanpa layout (mis. isi modal). */
function partial(string $__template, array $__data = []): string
{
    extract($__data, EXTR_SKIP);
    ob_start();
    require dirname(__DIR__) . '/views/' . $__template . '.php';
    return ob_get_clean();
}

function abort(int $status, string $message = ''): never
{
    http_response_code($status);
    $titles = [
        403 => 'Akses tidak diizinkan', 404 => 'Halaman tidak ditemukan',
        419 => 'Sesi formulir berakhir', 500 => 'Terjadi gangguan pada sistem',
    ];
    $title = $titles[$status] ?? 'Permintaan tidak dapat diproses';
    $message = $message !== '' ? $message : match ($status) {
        403 => 'Peran akun Anda tidak memiliki izin untuk tindakan ini.',
        404 => 'Alamat yang dibuka tidak tersedia atau data sudah dipindahkan.',
        default => 'Silakan coba kembali beberapa saat lagi.',
    };
    if (ob_get_level() > 0) {
        ob_end_clean();
    }
    require dirname(__DIR__) . '/views/errors/error.php';
    exit;
}

function app_log(string $message): void
{
    $file = dirname(__DIR__) . '/storage/logs/app-' . date('Y-m') . '.log';
    @file_put_contents($file, '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, FILE_APPEND | LOCK_EX);
}

function paginate(int $total, int $page, int $perPage): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $page), $pages);
    return [
        'total' => $total, 'page' => $page, 'per_page' => $perPage, 'pages' => $pages,
        'offset' => ($page - 1) * $perPage,
        'from' => $total === 0 ? 0 : ($page - 1) * $perPage + 1,
        'to' => min($total, $page * $perPage),
    ];
}

/** Mengirim CSV sebagai unduhan. Sel berawalan = + - @ dinetralkan (CSV injection). */
function send_csv(string $filename, array $header, iterable $rows): never
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) . '"');
    header('X-Content-Type-Options: nosniff');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $header, ',', '"', '');
    foreach ($rows as $row) {
        fputcsv($out, array_map('csv_safe', $row), ',', '"', '');
    }
    fclose($out);
    exit;
}

function csv_safe(mixed $value): mixed
{
    if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) && !is_numeric($value)) {
        return "'" . $value;
    }
    return $value;
}

/** Emblem logo: logo-mark.png dipakai bila tersedia, selain itu logo-mark.svg. */
function logo_mark_url(): string
{
    $png = dirname(__DIR__) . '/public/assets/images/logo-mark.png';
    return asset(is_file($png) ? 'images/logo-mark.png' : 'images/logo-mark.svg');
}

function user_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $initials = mb_substr($parts[0] ?? '', 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '');
    return mb_strtoupper($initials);
}
