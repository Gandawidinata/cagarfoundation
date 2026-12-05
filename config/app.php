<?php
/**
 * Konfigurasi aplikasi.
 * Ubah 'env' menjadi 'development' hanya saat pengembangan agar detail galat tampil.
 */
return [
    'name'              => 'CAGAR FOUNDATION',
    'tagline'           => 'Sistem Pendukung Keputusan Donasi Barang',
    'foundation_name'   => 'YAYASAN CAHAYA KELUARGA FITRAH',
    'foundation_brand'  => 'CAGAR FOUNDATION',
    'foundation_address'=> 'Jl. Dr. Ratna No. 10 B, Jatikramat, Kecamatan Jatiasih, Bekasi.',
    'city'              => 'Bekasi',
    'env'               => getenv('APP_ENV') ?: 'production',
    'timezone'          => 'Asia/Jakarta',
    'session_name'      => 'cagar_session',
    'session_timeout'   => 30,      // menit tanpa aktivitas (dapat ditimpa oleh pengaturan sistem)
    'login_max_attempts'=> 5,       // percobaan gagal sebelum dikunci
    'login_lock_minutes'=> 10,
    'per_page'          => 20,
    'csv_max_bytes'     => 1048576, // 1 MB
    'csv_max_rows'      => 2000,
    'backup_keep'       => 20,
];
