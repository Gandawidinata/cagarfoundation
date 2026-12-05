<?php
/**
 * Akun awal instalasi lokal. Password awal tercantum pada README dan wajib
 * diganti sebelum penggunaan operasional (must_change_password = 1).
 */
return function (PDO $pdo): void {
    $accounts = [
        ['admin',    'Administrator',   'admin',    'Cagar#Admin2026'],
        ['penilai',  'Petugas Penilai', 'penilai',  'Cagar#Penilai2026'],
        ['pengurus', 'Pengurus',        'pengurus', 'Cagar#Pengurus2026'],
    ];
    $stmt = $pdo->prepare(
        'INSERT OR IGNORE INTO users (username, password_hash, full_name, role, must_change_password)
         VALUES (?, ?, ?, ?, 1)'
    );
    foreach ($accounts as [$username, $fullName, $role, $password]) {
        $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $fullName, $role]);
    }
};
