<?php
/**
 * Sesi, autentikasi, dan otorisasi berbasis peran (RBAC).
 * Seluruh pemeriksaan izin dilakukan di server melalui Auth::authorize().
 */
final class Auth
{
    /** Izin per peran. Frontend hanya menyesuaikan tampilan; penegakan ada di sini. */
    private const PERMISSIONS = [
        'alternatives.view'   => ['admin', 'penilai', 'pengurus'],
        'alternatives.manage' => ['admin', 'penilai'],
        'alternatives.verify' => ['admin', 'penilai'],
        'criteria.view'       => ['admin', 'penilai', 'pengurus'],
        'criteria.manage'     => ['admin'],
        'assessment.view'     => ['admin', 'penilai', 'pengurus'],
        'assessment.input'    => ['penilai'],
        'saw.run'             => ['penilai'],
        'decision.manage'     => ['pengurus'],
        'reports.view'        => ['admin', 'penilai', 'pengurus'],
        'settings.manage'     => ['admin'],
    ];

    private static ?array $user = null;

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        session_name(config('session_name'));
        session_set_cookie_params([
            'lifetime' => 0, 'path' => '/', 'secure' => $secure,
            'httponly' => true, 'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        $savePath = dirname(__DIR__) . '/storage/cache/sessions';
        if (!is_dir($savePath)) {
            @mkdir($savePath, 0700, true);
        }
        if (is_writable($savePath)) {
            session_save_path($savePath);
        }
        session_start();

        // Session timeout berdasarkan waktu tanpa aktivitas.
        if (!empty($_SESSION['user_id'])) {
            $timeout = max(5, (int) Setting::get('session_timeout_minutes', (string) config('session_timeout'))) * 60;
            if (time() - (int) ($_SESSION['last_activity'] ?? 0) > $timeout) {
                self::destroy();
                session_start();
                flash('warning', 'Sesi berakhir karena tidak ada aktivitas. Silakan masuk kembali.');
                return;
            }
            $_SESSION['last_activity'] = time();
        }
    }

    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user;
        }
        if (empty($_SESSION['user_id'])) {
            return null;
        }
        $user = User::find((int) $_SESSION['user_id']);
        if (!$user || !(int) $user['is_active']) {
            self::destroy();
            return null;
        }
        return self::$user = $user;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            redirect('login');
        }
    }

    public static function can(string $permission): bool
    {
        $user = self::user();
        return $user !== null && in_array($user['role'], self::PERMISSIONS[$permission] ?? [], true);
    }

    public static function authorize(string $permission): void
    {
        self::requireLogin();
        if (!self::can($permission)) {
            ActivityLog::record('akses_ditolak', 'auth', null, "Akses ditolak untuk izin {$permission} (rute " . input('r') . ').');
            abort(403);
        }
    }

    /** @return array{ok:bool,message:string} */
    public static function attempt(string $username, string $password): array
    {
        $ip = client_ip();
        $lockMinutes = (int) config('login_lock_minutes');
        $max = (int) config('login_max_attempts');
        $pdo = db();

        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM login_attempts
             WHERE success = 0 AND username = ? AND ip_address = ?
               AND attempted_at >= datetime('now','localtime', ?)"
        );
        $stmt->execute([$username, $ip, "-{$lockMinutes} minutes"]);
        if ((int) $stmt->fetchColumn() >= $max) {
            return ['ok' => false, 'message' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$lockMinutes} menit."];
        }

        $user = User::findByUsername($username);
        // password_verify tetap dijalankan agar waktu respons tidak membocorkan keberadaan akun.
        $hash = $user['password_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
        $valid = password_verify($password, $hash) && $user && (int) $user['is_active'] === 1;

        $pdo->prepare('INSERT INTO login_attempts (username, ip_address, success) VALUES (?, ?, ?)')
            ->execute([$username, $ip, $valid ? 1 : 0]);

        if (!$valid) {
            ActivityLog::record('login_gagal', 'auth', null, "Percobaan masuk gagal untuk nama pengguna \"{$username}\".", null);
            return ['ok' => false, 'message' => 'Nama pengguna atau kata sandi tidak sesuai.'];
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['last_activity'] = time();
        unset($_SESSION['_csrf']);
        $pdo->prepare('DELETE FROM login_attempts WHERE username = ? AND ip_address = ? AND success = 0')
            ->execute([$username, $ip]);
        $pdo->prepare("UPDATE users SET last_login_at = datetime('now','localtime') WHERE id = ?")
            ->execute([$user['id']]);
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            User::setPassword((int) $user['id'], $password, (bool) $user['must_change_password']);
        }
        self::$user = null;
        ActivityLog::record('login', 'auth', (int) $user['id'], 'Masuk ke sistem.', (int) $user['id']);
        return ['ok' => true, 'message' => ''];
    }

    public static function logout(): void
    {
        if (self::check()) {
            ActivityLog::record('logout', 'auth', self::id(), 'Keluar dari sistem.');
        }
        self::destroy();
    }

    private static function destroy(): void
    {
        self::$user = null;
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'],
                'httponly' => true, 'samesite' => 'Lax',
            ]);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}
