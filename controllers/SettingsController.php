<?php
/**
 * Pengaturan internal (diakses dari dropdown profil, bukan menu utama):
 * akun sendiri untuk semua peran; aturan seleksi, pengguna, dan backup untuk administrator.
 */
final class SettingsController
{
    public function account(): void
    {
        Auth::requireLogin();
        view('settings/account', ['title' => 'Akun Saya', 'user' => Auth::user()]);
    }

    public function changePassword(): void
    {
        Auth::requireLogin();
        $user = Auth::user();
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');
        $errors = [];
        if (!password_verify($current, $user['password_hash'])) {
            $errors['current_password'] = 'Kata sandi saat ini tidak sesuai.';
        }
        if (($message = User::passwordError($new)) !== '') {
            $errors['password'] = $message;
        } elseif ($new === $current) {
            $errors['password'] = 'Kata sandi baru harus berbeda dari kata sandi saat ini.';
        }
        if ($new !== $confirm) {
            $errors['password_confirmation'] = 'Konfirmasi kata sandi tidak sama.';
        }
        if ($errors !== []) {
            keep_old([], $errors);
            flash('error', 'Kata sandi belum diganti. Periksa isian yang ditandai.');
            redirect('account');
        }
        User::setPassword((int) $user['id'], $new, false);
        session_regenerate_id(true);
        ActivityLog::record('sandi_ganti', 'user', (int) $user['id'], 'Mengganti kata sandi akun.');
        flash('success', 'Kata sandi berhasil diganti.');
        redirect('account');
    }

    public function index(): void
    {
        Auth::authorize('settings.manage');
        view('settings/index', [
            'title' => 'Pengaturan Sistem',
            'users' => User::all(),
            'backups' => BackupService::all(),
            'rules' => (new SelectionService())->settings(),
            'tieBreakers' => SAWService::TIE_BREAKERS,
            'signatory' => Setting::get('signatory_name'),
            'timeout' => Setting::get('session_timeout_minutes', '30'),
            'logs' => ActivityLog::recent(15, false),
        ]);
    }

    public function saveRules(): void
    {
        Auth::authorize('settings.manage');
        $tie = (string) input('tie_breaker');
        $minC5 = (string) input('min_c5_score');
        $timeout = (string) input('session_timeout_minutes');
        $signatory = mb_substr((string) input('signatory_name'), 0, 80);
        if (!isset(SAWService::TIE_BREAKERS[$tie]) || !in_array($minC5, ['1', '2', '3', '4', '5'], true)
            || !ctype_digit($timeout) || (int) $timeout < 5 || (int) $timeout > 480) {
            flash('error', 'Pengaturan tidak disimpan. Periksa pilihan pemecah seri, batas C5 (1–5), dan batas sesi (5–480 menit).');
            redirect('settings');
        }
        Setting::set('tie_breaker', $tie);
        Setting::set('min_c5_score', $minC5);
        Setting::set('session_timeout_minutes', $timeout);
        Setting::set('signatory_name', $signatory);
        ActivityLog::record('aturan_ubah', 'setting', null,
            "Mengubah aturan seleksi: pemecah seri {$tie}, batas minimum C5 {$minC5}, batas sesi {$timeout} menit.");
        flash('success', 'Aturan seleksi disimpan. Jalankan ulang perhitungan agar aturan baru berlaku pada peringkat.');
        redirect('settings');
    }

    public function userStore(): void
    {
        Auth::authorize('settings.manage');
        $data = [
            'username' => strtolower((string) input('username')), 'full_name' => (string) input('full_name'),
            'role' => (string) input('role'), 'password' => (string) ($_POST['password'] ?? ''),
        ];
        $errors = [];
        if (!preg_match('/^[a-z0-9._-]{3,30}$/', $data['username'])) {
            $errors[] = 'Nama pengguna 3–30 karakter: huruf kecil, angka, titik, atau tanda hubung.';
        } elseif (User::findByUsername($data['username'])) {
            $errors[] = 'Nama pengguna sudah digunakan.';
        }
        if (mb_strlen($data['full_name']) < 3 || mb_strlen($data['full_name']) > 80) {
            $errors[] = 'Nama lengkap 3–80 karakter.';
        }
        if (!isset(ROLE_LABELS[$data['role']])) {
            $errors[] = 'Peran tidak dikenal.';
        }
        if (($message = User::passwordError($data['password'])) !== '') {
            $errors[] = $message;
        }
        if ($errors !== []) {
            flash('error', 'Akun tidak dibuat. ' . implode(' ', $errors));
            redirect('settings');
        }
        $id = User::create($data);
        ActivityLog::record('pengguna_tambah', 'user', $id, "Membuat akun {$data['username']} (" . ROLE_LABELS[$data['role']] . ').');
        flash('success', "Akun {$data['username']} dibuat. Pengguna perlu mengganti kata sandi saat pertama masuk.");
        redirect('settings');
    }

    public function userUpdate(): void
    {
        Auth::authorize('settings.manage');
        $user = User::find((int) input('id', 0));
        if (!$user) {
            abort(404);
        }
        $data = [
            'full_name' => (string) input('full_name'), 'role' => (string) input('role'),
            'is_active' => input('is_active') === '1' ? 1 : 0,
        ];
        if (mb_strlen($data['full_name']) < 3 || mb_strlen($data['full_name']) > 80 || !isset(ROLE_LABELS[$data['role']])) {
            flash('error', 'Akun tidak diperbarui. Periksa nama lengkap (3–80 karakter) dan peran.');
            redirect('settings');
        }
        $losesAdmin = $user['role'] === 'admin' && (int) $user['is_active'] === 1
            && ($data['role'] !== 'admin' || $data['is_active'] === 0);
        if ($losesAdmin && User::activeAdminCount() <= 1) {
            flash('error', 'Harus tersisa minimal satu administrator aktif.');
            redirect('settings');
        }
        User::update((int) $user['id'], $data);
        ActivityLog::record('pengguna_ubah', 'user', (int) $user['id'], "Memperbarui akun {$user['username']}.");
        flash('success', "Akun {$user['username']} diperbarui.");
        redirect('settings');
    }

    public function userReset(): void
    {
        Auth::authorize('settings.manage');
        $user = User::find((int) input('id', 0));
        if (!$user) {
            abort(404);
        }
        $password = (string) ($_POST['password'] ?? '');
        if (($message = User::passwordError($password)) !== '') {
            flash('error', "Kata sandi {$user['username']} tidak diatur ulang. {$message}");
            redirect('settings');
        }
        User::setPassword((int) $user['id'], $password, true);
        ActivityLog::record('sandi_atur_ulang', 'user', (int) $user['id'], "Mengatur ulang kata sandi {$user['username']}.");
        flash('success', "Kata sandi {$user['username']} diatur ulang. Pengguna perlu menggantinya saat masuk.");
        redirect('settings');
    }

    public function backupCreate(): void
    {
        Auth::authorize('settings.manage');
        try {
            $name = BackupService::create();
        } catch (Throwable $e) {
            app_log('Backup gagal: ' . $e->getMessage());
            flash('error', 'Backup gagal dibuat. Pastikan folder storage/backups dapat ditulis.');
            redirect('settings');
        }
        ActivityLog::record('backup_buat', 'backup', null, "Membuat backup database {$name}.");
        flash('success', "Backup {$name} dibuat.");
        redirect('settings');
    }

    public function backupDownload(): void
    {
        Auth::authorize('settings.manage');
        $path = BackupService::path((string) input('file'));
        if ($path === null) {
            abort(404, 'Berkas backup tidak ditemukan.');
        }
        ActivityLog::record('backup_unduh', 'backup', null, 'Mengunduh backup ' . basename($path) . '.');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }

    public function backupRestore(): void
    {
        Auth::authorize('settings.manage');
        $name = (string) input('file');
        if (input('confirm') !== 'PULIHKAN') {
            flash('error', 'Restore dibatalkan. Ketik PULIHKAN untuk mengonfirmasi.');
            redirect('settings');
        }
        try {
            BackupService::restore($name);
        } catch (Throwable $e) {
            app_log('Restore gagal: ' . $e->getMessage());
            flash('error', 'Restore gagal: ' . ($e instanceof RuntimeException ? $e->getMessage() : 'terjadi gangguan.'));
            redirect('settings');
        }
        ActivityLog::record('backup_pulihkan', 'backup', null, "Memulihkan database dari {$name}.");
        flash('success', "Database dipulihkan dari {$name}. Salinan sebelum restore tersimpan sebagai backup berakhiran -prarestore.");
        redirect('settings');
    }
}
