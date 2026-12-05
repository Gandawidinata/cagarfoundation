<?php
final class AuthController
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            redirect('dashboard');
        }
        view('auth/login', ['title' => 'Masuk'], 'auth');
    }

    public function login(): void
    {
        if (Auth::check()) {
            redirect('dashboard');
        }
        $username = strtolower((string) input('username'));
        $password = (string) ($_POST['password'] ?? '');
        $errors = [];
        if ($username === '') {
            $errors['username'] = 'Nama pengguna wajib diisi.';
        } elseif (!preg_match('/^[a-z0-9._-]{3,30}$/', $username)) {
            $errors['username'] = 'Nama pengguna 3–30 karakter: huruf kecil, angka, titik, atau tanda hubung.';
        }
        if ($password === '') {
            $errors['password'] = 'Kata sandi wajib diisi.';
        }
        if ($errors === []) {
            $result = Auth::attempt($username, $password);
            if ($result['ok']) {
                redirect('dashboard');
            }
            $errors['form'] = $result['message'];
        }
        keep_old(['username' => $username], $errors);
        redirect('login');
    }

    public function logout(): void
    {
        Auth::logout();
        session_start();
        flash('success', 'Anda telah keluar dari sistem.');
        redirect('login');
    }
}
