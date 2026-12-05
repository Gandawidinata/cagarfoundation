# CAGAR FOUNDATION

Sistem Pendukung Keputusan Pemilihan Penerima Donasi Barang pada Yayasan Cagar Foundation
menggunakan metode Simple Additive Weighting (SAW), berbasis web.

- Backend: PHP Native 8.2+ (PDO SQLite, session, arsitektur mirip MVC)
- Database: satu berkas SQLite, `database/cagar_foundation.sqlite3`
- Frontend: HTML5, CSS3, Vanilla JavaScript, Chart.js, Lucide Icons (semuanya tersimpan lokal, berjalan tanpa internet)

Tidak memerlukan MySQL, phpMyAdmin, Composer, Node.js, maupun Python untuk dijalankan.

## 1. Menjalankan aplikasi

### Cara A — PHP Built-in Server (paling sederhana)

1. Pasang PHP 8.2 atau lebih baru. Di Windows: `winget install PHP.PHP.8.3`.
2. Aktifkan ekstensi SQLite. Buka `php.ini` (bila belum ada, salin `php.ini-development` menjadi `php.ini` di folder PHP), lalu pastikan tiga baris ini tidak diawali titik koma:

   ```ini
   extension_dir = "ext"
   extension=pdo_sqlite
   extension=sqlite3
   ```

   `extension=mbstring` juga diperlukan. Periksa dengan `php -m` — daftar harus memuat `pdo_sqlite`, `sqlite3`, dan `mbstring`.
3. Buka terminal di folder `cagar-foundation`, lalu jalankan:

   ```
   php -S localhost:8000 -t public
   ```

4. Buka `http://localhost:8000` di peramban.

### Cara B — XAMPP

1. Salin folder `cagar-foundation` ke `C:\xampp\htdocs`.
2. Jalankan Apache saja dari XAMPP Control Panel. MySQL tidak perlu dinyalakan.
3. Pastikan `extension=pdo_sqlite` dan `extension=sqlite3` aktif di `C:\xampp\php\php.ini`, lalu mulai ulang Apache.
4. Buka `http://localhost/cagar-foundation/public`.

Berkas `.htaccess` di akar project mengarahkan semua permintaan ke folder `public`, dan folder `database`, `storage`, `config`, serta kode sumber ditolak aksesnya. Untuk pemasangan permanen, lebih baik arahkan DocumentRoot langsung ke folder `public`.

Tidak ada langkah impor database. Berkas SQLite sudah siap pakai, dan aplikasi menjalankan migration yang belum tercatat secara otomatis saat pertama dibuka.

## 2. Akun awal

| Peran | Nama pengguna | Kata sandi awal |
|---|---|---|
| Administrator | `admin` | `Cagar#Admin2026` |
| Petugas Penilai | `penilai` | `Cagar#Penilai2026` |
| Pengurus | `pengurus` | `Cagar#Pengurus2026` |

Kata sandi awal **wajib diganti sebelum penggunaan operasional** melalui menu profil → *Akun saya*. Selama belum diganti, aplikasi menampilkan peringatan di setiap halaman. Kata sandi disimpan sebagai hash (`password_hash`), tidak pernah dalam bentuk teks.

## 3. Struktur menu dan peran

Enam modul: Login, Dashboard, Data Calon Penerima, Kriteria dan Bobot, Penilaian dan Seleksi SAW, Laporan (empat jenis). Keluar, Akun saya, dan Pengaturan sistem berada di dropdown profil.

| Tindakan | Administrator | Petugas Penilai | Pengurus |
|---|:--:|:--:|:--:|
| Melihat dashboard, data, kriteria, hasil, laporan | ya | ya | ya |
| Tambah / ubah / arsip / impor data calon penerima | ya | ya | – |
| Verifikasi kelayakan | ya | ya | – |
| Mengubah deskripsi kriteria, rubrik skor, dan bobot | ya | – | – |
| Mengisi skor penilaian C1–C8 | – | ya | – |
| Menjalankan perhitungan SAW | – | ya | – |
| Mengatur kuota, menyetujui / menolak keputusan | – | – | ya |
| Aturan seleksi, akun pengguna, backup | ya | – | – |

Pembatasan ditegakkan di server (`middleware/Auth.php`); permintaan yang tidak berhak dijawab HTTP 403 dan dicatat pada log audit.

## 4. Alur kerja seleksi

1. **Penilaian** — petugas memilih batch, mengisi skor 1–5 untuk C1–C8, dan memverifikasi kelayakan.
2. **Matriks keputusan** — hanya alternatif *layak* dengan skor lengkap (dan C5 tidak di bawah batas minimum) yang masuk matriks X.
3. **Normalisasi** — benefit `r = x / max`, cost (C7) `r = min / x`. Nilai maksimum dan minimum dihitung dari alternatif pada matriks batch tersebut.
4. **Nilai preferensi** — `V = Σ (w × r)`; perhitungan presisi penuh, pembulatan hanya pada tampilan.
5. **Pemeringkatan** — petugas menekan *Jalankan perhitungan SAW*; hasil beserta snapshot skor dan versi bobot disimpan dalam satu transaction. Nilai sama memperoleh peringkat sama (1, 2, 2, 4 …).
6. **Keputusan** — pengurus mengatur kuota lalu menyetujui atau menolak. Sistem hanya memberi status *direkomendasikan*; penerima tidak pernah ditetapkan otomatis.

Bila skor, bobot, kelayakan, atau aturan berubah setelah perhitungan, aplikasi menampilkan peringatan *data berubah* dan keputusan dikunci sampai perhitungan dijalankan ulang.

Aturan yang dapat dikonfigurasi administrator (*Pengaturan sistem*): pemecah seri, batas minimum C5, batas waktu sesi, dan nama pengurus pada laporan.

## 5. Dataset

Database awal memuat 100 alternatif anonim (CP001–CP100), 8 kriteria, dan 800 skor, disalin apa adanya dari Tabel 3.5 dokumen penelitian. **Ini data uji penelitian (simulasi), bukan hasil pendataan calon penerima nyata**, dan bobot awal adalah rancangan penelitian yang belum disahkan yayasan. Seluruh alternatif awal berstatus layak agar hasil dapat dibandingkan dengan Tabel 3.7.

Perhitungan ulang oleh sistem menghasilkan sepuluh besar yang sama dengan Tabel 3.7 (CP017 0,920000 … CP100 0,850000). Satu perbedaan penyajian: CP045 dan CP063 sama-sama bernilai 0,860000, sehingga sistem memberi keduanya peringkat 7 dan CP036 peringkat 9, sedangkan tabel dokumen menomorinya 7 dan 8.

## 6. Laporan

Menu Laporan memuat empat laporan dengan kop surat, nomor, periode, tanggal cetak, batch, tabel, nomor halaman, dan kolom tanda tangan. Tombol *Cetak Laporan* membuka dialog cetak peramban; *Simpan PDF* memakai dialog yang sama dengan tujuan "Simpan sebagai PDF". Ukuran A4; laporan hasil SAW memakai orientasi landscape. Gunakan Chrome atau Edge agar orientasi dan nomor halaman tercetak sesuai.

## 7. Logo

Emblem pada aplikasi (`public/assets/images/logo-mark.svg`) digambar ulang dari logo rancangan yang diberikan. Untuk memakai berkas asli, simpan emblemnya sebagai `public/assets/images/logo-mark.png`; aplikasi otomatis memakai PNG tersebut di sidebar, halaman masuk, dan kop laporan. Logo adalah identitas rancangan aplikasi, bukan logo resmi yang telah disahkan yayasan.

## 8. Backup dan restore

- **Backup:** profil → *Pengaturan sistem* → *Buat backup*. Aplikasi menjalankan WAL checkpoint lalu `VACUUM INTO`, sehingga salinan di `storage/backups` konsisten dan memuat semua transaksi.
- **Restore:** pada daftar backup, klik ikon *Pulihkan* dan ketik `PULIHKAN`. Backup diperiksa integritasnya, lalu kondisi saat ini disalin dulu sebagai backup berakhiran `-prarestore`.
- **Manual:** hentikan server, lalu salin `database/cagar_foundation.sqlite3`. Bila ada berkas `-wal` dan `-shm` di sebelahnya, salin ketiganya bersama-sama.
- **Pindah perangkat:** salin seluruh folder `cagar-foundation`.

## 9. Migration

```
php database/migrate.php
```

Berkas di `database/migrations` dijalankan berurutan dan dicatat pada tabel `schema_migrations`, sehingga aman dijalankan ulang. `database/schema.sql` dan `database/seed.sql` adalah salinan skema dan data awal untuk dokumentasi. Untuk kembali ke kondisi awal, hapus berkas `.sqlite3` lalu jalankan perintah di atas.

## 10. Pengujian

```
php tests/SAWServiceTest.php          # 21 uji algoritma SAW + benchmark
php tests/DatabaseValidation.php      # 20 pemeriksaan dataset dan integritas
php tests/ExportCalculations.php      # ekspor CSV perhitungan ke documentation/calculations
```

Uji black-box (62 skenario lewat HTTP, memerlukan ekstensi cURL) dijalankan terhadap **salinan** database supaya data utama tidak berubah; langkahnya ada di bagian atas `tests/BlackBoxTest.php`. Hasil seluruh pengujian tersimpan di `documentation/testing`.

## 11. Keamanan

Prepared statement PDO di seluruh kueri, hash kata sandi, regenerasi dan batas waktu sesi, token CSRF pada semua POST, escaping keluaran, validasi sisi server, RBAC, pembatasan percobaan login (5 kali gagal per 10 menit), validasi berkas CSV, transaction, log audit, header keamanan (CSP tanpa skrip inline), dan database di luar folder `public`. Mode produksi tidak menampilkan stack trace; galat dicatat di `storage/logs`. Untuk pengembangan, setel variabel lingkungan `APP_ENV=development`.

Folder `database` dan `storage` harus dapat ditulis oleh PHP.

## 12. Dokumentasi penelitian

Folder `documentation` berisi design system, diagram UML (Mermaid), wireframe, screenshot aplikasi yang dijalankan, CSV perhitungan, dan hasil pengujian. Dokumentasi ini tidak ditampilkan pada menu aplikasi.

## 13. Lisensi pustaka pihak ketiga

Chart.js (MIT) dan Lucide (ISC) — berkas lisensi ada di `public/assets/vendor`. Fonta Manrope dan DM Sans berlisensi SIL Open Font License.
# cagarfoundation
