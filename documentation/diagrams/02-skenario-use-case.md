# Skenario Use Case — CAGAR FOUNDATION

Dokumen ini menguraikan skenario setiap use case pada `01-use-case.mmd`. Seluruh alur disusun berdasarkan kode sumber aplikasi (`public/index.php`, `middleware/Auth.php`, `controllers/`, `services/`, dan `models/`). Hak akses setiap aktor mengikuti peta izin `Auth::PERMISSIONS`.

## Ringkasan Hak Akses

| Izin (`Auth::PERMISSIONS`) | Administrator | Petugas Penilai | Pengurus |
|---|:---:|:---:|:---:|
| `alternatives.view` — melihat dan mengekspor data calon penerima | Ya | Ya | Ya |
| `alternatives.manage` — menambah, mengubah, mengarsipkan, menghapus, mengimpor, menambah batch | Ya | Ya | Tidak |
| `alternatives.verify` — memverifikasi kelayakan | Ya | Ya | Tidak |
| `criteria.view` — melihat kriteria dan bobot | Ya | Ya | Ya |
| `criteria.manage` — mengubah deskripsi, bobot, dan rubrik skor | Ya | Tidak | Tidak |
| `assessment.view` — melihat enam tahap penilaian dan seleksi | Ya | Ya | Ya |
| `assessment.input` — menginput skor penilaian | Tidak | Ya | Tidak |
| `saw.run` — menjalankan perhitungan SAW | Tidak | Ya | Tidak |
| `decision.manage` — mengatur kuota serta menyetujui atau menolak | Tidak | Tidak | Ya |
| `reports.view` — melihat dan mencetak laporan | Ya | Ya | Ya |
| `settings.manage` — pengguna, aturan seleksi, backup dan restore | Ya | Tidak | Tidak |

Dashboard, halaman Akun Saya, dan logout hanya mensyaratkan pengguna sudah login (`Auth::requireLogin`).

---

## UC-01 Login

| Komponen | Uraian |
|---|---|
| Nama use case | Login |
| Aktor | Administrator, Petugas Penilai, Pengurus |
| Kondisi awal | Pengguna belum login dan memiliki akun aktif yang dibuat oleh Administrator. |
| Alur utama | 1. Pengguna membuka alamat sistem.<br>2. Sistem menampilkan halaman Masuk yang memuat isian nama pengguna dan kata sandi.<br>3. Pengguna mengisi nama pengguna dan kata sandi, lalu menekan tombol **Masuk**.<br>4. Sistem memeriksa token CSRF serta kelengkapan dan format isian.<br>5. Sistem memeriksa jumlah percobaan gagal pada tabel `login_attempts`.<br>6. Sistem mencari akun melalui `User::findByUsername` dan mencocokkan kata sandi dengan `password_verify`.<br>7. Sistem mencatat percobaan, memperbarui ID sesi, menyimpan `user_id` pada sesi, memperbarui `last_login_at`, dan mencatat aktivitas `login`.<br>8. Sistem mengarahkan pengguna ke halaman Dashboard. |
| Alur alternatif | 4a. Nama pengguna atau kata sandi kosong, atau format nama pengguna tidak sesuai (3–30 karakter huruf kecil, angka, titik, tanda hubung): sistem kembali ke halaman Masuk dengan pesan kesalahan pada isian.<br>4b. Token CSRF tidak valid: sistem menampilkan halaman galat 419 "Sesi formulir berakhir".<br>5a. Percobaan gagal untuk nama pengguna dan alamat IP yang sama mencapai 5 kali dalam 10 menit: sistem menampilkan pesan "Terlalu banyak percobaan masuk" dan menolak login.<br>6a. Kata sandi tidak cocok atau akun nonaktif: sistem mencatat aktivitas `login_gagal` dan menampilkan pesan "Nama pengguna atau kata sandi tidak sesuai."<br>8a. Akun masih memakai kata sandi awal (`must_change_password = 1`): sistem menampilkan peringatan untuk mengganti kata sandi pada setiap halaman. |
| Kondisi akhir | Pengguna berhasil login dan berada pada halaman Dashboard dengan menu sesuai perannya. |

## UC-02 Logout

| Komponen | Uraian |
|---|---|
| Nama use case | Logout |
| Aktor | Administrator, Petugas Penilai, Pengurus |
| Kondisi awal | Pengguna sudah login. |
| Alur utama | 1. Pengguna menekan tombol profil pada topbar.<br>2. Sistem menampilkan dropdown profil yang memuat **Akun saya**, **Pengaturan sistem** (hanya Administrator), dan **Keluar**.<br>3. Pengguna memilih **Keluar**.<br>4. Sistem memeriksa token CSRF, mencatat aktivitas `logout`, mengosongkan data sesi, menghapus cookie sesi, dan menghancurkan sesi.<br>5. Sistem mengarahkan pengguna ke halaman Masuk dengan pesan "Anda telah keluar dari sistem." |
| Alur alternatif | 4a. Token CSRF tidak valid: sistem menampilkan halaman galat 419.<br>4b. Sesi berakhir lebih dahulu karena tidak ada aktivitas melebihi batas waktu sesi: sistem menghapus sesi dan menampilkan halaman Masuk dengan pesan "Sesi berakhir karena tidak ada aktivitas." |
| Kondisi akhir | Sesi pengguna berakhir dan halaman yang memerlukan login tidak dapat dibuka tanpa login ulang. |

## UC-03 Melihat Dashboard

| Komponen | Uraian |
|---|---|
| Nama use case | Melihat dashboard |
| Aktor | Administrator, Petugas Penilai, Pengurus |
| Kondisi awal | Pengguna sudah login. |
| Alur utama | 1. Pengguna memilih menu **Dashboard**.<br>2. Sistem menentukan batch donasi aktif (`Batch::current`).<br>3. Sistem menampilkan empat kartu ringkasan: calon penerima, kriteria, alternatif dinilai, dan keputusan disetujui.<br>4. Sistem menampilkan tabel lima prioritas penerima donasi dan kartu perhitungan terakhir.<br>5. Sistem menampilkan grafik distribusi bobot kriteria, status kelayakan, dan status seleksi.<br>6. Sistem menampilkan daftar aktivitas terbaru. |
| Alur alternatif | 2a. Pengguna mengganti batch melalui pilihan batch (tampil bila batch lebih dari satu): sistem memuat ulang ringkasan untuk batch tersebut.<br>4a. Belum ada perhitungan SAW tersimpan: sistem menampilkan keterangan "Belum ada hasil pemeringkatan".<br>4b. Data berubah sejak perhitungan terakhir: sistem menampilkan peringatan dan tombol **Buka pemeringkatan**. |
| Kondisi akhir | Ringkasan seleksi batch aktif tampil kepada pengguna. |

## UC-04 Mengelola Data Calon Penerima

| Komponen | Uraian |
|---|---|
| Nama use case | Mengelola data calon penerima (tambah, ubah, arsipkan, pulihkan, hapus permanen, tambah batch) |
| Aktor | Administrator, Petugas Penilai (Pengurus hanya dapat melihat daftar dan detail) |
| Kondisi awal | Pengguna sudah login dan memiliki izin `alternatives.manage`. Minimal satu batch donasi tersedia. |
| Alur utama | 1. Pengguna memilih menu **Data Calon Penerima**.<br>2. Sistem menampilkan daftar calon penerima beserta pencarian, filter batch, filter status kelayakan, pengurutan, dan penomoran halaman.<br>3. Pengguna menekan **Tambah data**.<br>4. Sistem menampilkan formulir berisi kode alternatif, tanggal pendataan, identitas alternatif, jenis kebutuhan barang, dan batch donasi.<br>5. Pengguna mengisi formulir dan menekan **Simpan data**.<br>6. Sistem memvalidasi data melalui `Alternative::validate`.<br>7. Sistem menyimpan data dengan status kelayakan "menunggu", mencatat aktivitas, dan menampilkan halaman detail. |
| Alur alternatif | 6a. Data tidak valid (kode tidak sesuai pola atau sudah digunakan, identitas atau jenis kebutuhan di luar 3–100 karakter, batch tidak tersedia, tanggal tidak valid atau melewati hari ini): sistem menampilkan kembali formulir dengan pesan pada isian yang keliru.<br>A1. Ubah data: pengguna menekan ikon **Ubah**, memperbarui isian, lalu menekan **Simpan perubahan**; sistem memvalidasi dan menyimpan perubahan.<br>A2. Arsipkan: pengguna menekan ikon **Arsipkan**; sistem menandai data sebagai arsip sehingga tidak ikut perhitungan.<br>A3. Pulihkan: pada tampilan arsip pengguna menekan ikon **Pulihkan**; sistem mengembalikan data ke daftar aktif.<br>A4. Hapus permanen: hanya untuk data yang sudah diarsipkan; sistem menghapus data beserta skor penilaiannya. Jika data belum diarsipkan, sistem menolak dengan pesan "Arsipkan data terlebih dahulu sebelum menghapus permanen."<br>A5. Batch baru: pengguna menekan **Batch baru**, mengisi kode, kuota, nama, jenis donasi, dan periode; sistem memvalidasi dan menyimpan batch.<br>A6. Pengguna tanpa izin `alternatives.manage` membuka alamat pengelolaan: sistem menampilkan halaman galat 403 dan mencatat aktivitas `akses_ditolak`. |
| Kondisi akhir | Data calon penerima tersimpan, diperbarui, diarsipkan, dipulihkan, atau dihapus sesuai tindakan, dan tercatat pada log aktivitas. |

## UC-05 Impor dan Ekspor CSV

| Komponen | Uraian |
|---|---|
| Nama use case | Mengimpor dan mengekspor data calon penerima (CSV) |
| Aktor | Impor: Administrator, Petugas Penilai. Ekspor: Administrator, Petugas Penilai, Pengurus. |
| Kondisi awal | Pengguna sudah login dan berada pada halaman Data Calon Penerima. |
| Alur utama | **Impor**<br>1. Pengguna menekan **Impor CSV**.<br>2. Sistem menampilkan dialog impor beserta tautan unduh templat.<br>3. Pengguna memilih berkas CSV dan menekan **Impor**.<br>4. Sistem memeriksa berkas: ekstensi `.csv`, ukuran paling besar 1 MB, enkode UTF-8, baris judul sesuai templat, dan jumlah baris paling banyak 2.000.<br>5. Sistem memvalidasi setiap baris (data alternatif, kode batch, kode ganda dalam berkas, serta skor C1–C8 bila disertakan).<br>6. Sistem menyimpan seluruh baris beserta skornya dalam satu transaction dan mencatat aktivitas.<br>7. Sistem menampilkan daftar dengan filter status "menunggu" dan pesan jumlah data yang diimpor.<br><br>**Ekspor**<br>1. Pengguna menekan **Ekspor CSV**.<br>2. Sistem menyusun berkas CSV sesuai filter aktif, memuat data alternatif, skor C1–C8, status kelayakan, dan keterangan verifikasi.<br>3. Browser mengunduh berkas `calon-penerima-<tanggal>.csv`. |
| Alur alternatif | 4a. Berkas tidak dipilih, bukan `.csv`, melebihi ukuran, bukan teks UTF-8, atau baris judul tidak sesuai: sistem membatalkan impor dan menampilkan pesan penyebabnya.<br>5a. Terdapat satu atau lebih baris keliru: sistem membatalkan seluruh impor ("Impor dibatalkan. Tidak ada data yang disimpan.") dan menampilkan rincian kesalahan per baris.<br>5b. Skor hanya terisi sebagian: sistem menolak karena skor harus lengkap C1–C8 atau dikosongkan seluruhnya.<br>6a. Terjadi gangguan saat penyimpanan: sistem melakukan rollback sehingga tidak ada data yang tersimpan. |
| Kondisi akhir | Impor: seluruh baris tersimpan dengan status menunggu verifikasi, atau tidak ada satu pun yang tersimpan. Ekspor: berkas CSV terunduh. |

## UC-06 Verifikasi Kelayakan

| Komponen | Uraian |
|---|---|
| Nama use case | Memverifikasi kelayakan calon penerima |
| Aktor | Administrator, Petugas Penilai |
| Kondisi awal | Pengguna memiliki izin `alternatives.verify` dan data calon penerima tersedia. |
| Alur utama | 1. Pengguna membuka halaman detail calon penerima atau tahap 1 Penilaian Alternatif, lalu menekan **Verifikasi kelayakan**.<br>2. Sistem menampilkan dialog berisi pilihan status kelayakan (menunggu, layak, tidak layak) dan keterangan verifikasi.<br>3. Pengguna memilih status, mengisi keterangan, dan menekan **Simpan verifikasi**.<br>4. Sistem menyimpan status, keterangan, petugas, dan waktu verifikasi melalui `Alternative::verify`, lalu mencatat aktivitas `verifikasi`.<br>5. Sistem menampilkan kembali halaman asal dengan status kelayakan terbaru. |
| Alur alternatif | 3a. Status tidak dikenal: sistem menolak dengan pesan "Status kelayakan tidak dikenal."<br>3b. Status "tidak layak" tanpa keterangan: sistem menolak dengan pesan "Keterangan verifikasi wajib diisi untuk status tidak layak." |
| Kondisi akhir | Status kelayakan tersimpan. Hanya alternatif berstatus layak dengan skor lengkap yang ikut diperingkat. |

## UC-07 Mengelola Kriteria dan Bobot

| Komponen | Uraian |
|---|---|
| Nama use case | Mengelola kriteria dan bobot |
| Aktor | Administrator (Petugas Penilai dan Pengurus hanya dapat melihat) |
| Kondisi awal | Pengguna sudah login. Delapan kriteria (C1–C8) dan versi bobot aktif tersedia. |
| Alur utama | 1. Administrator memilih menu **Kriteria dan Bobot**.<br>2. Sistem menampilkan tab **Kriteria dan bobot** yang memuat daftar kriteria, atribut, bobot, proporsi, formulir **Ubah bobot**, dan rumus yang digunakan.<br>3. Administrator mengisi bobot tiap kriteria, nama versi, dan alasan perubahan, lalu menekan tombol simpan.<br>4. Sistem memvalidasi bobot melalui `Criterion::validateWeights`: berupa angka, lebih besar dari 0 dan paling besar 1, paling banyak 4 angka desimal, dan total tepat 1,00.<br>5. Sistem menonaktifkan versi lama, menyimpan versi bobot baru beserta rinciannya (`Criterion::saveWeights`), dan mencatat aktivitas `bobot_ubah`.<br>6. Sistem menampilkan pesan bahwa versi baru diaktifkan dan perhitungan SAW perlu dijalankan ulang. |
| Alur alternatif | 4a. Bobot tidak valid, total bukan 1,00, nama versi kosong, atau alasan kosong: sistem menampilkan pesan "Bobot tidak disimpan" beserta penyebabnya dan mempertahankan isian.<br>4b. Bobot sama dengan versi aktif: sistem menampilkan peringatan bahwa versi baru tidak dibuat.<br>A1. Ubah deskripsi: Administrator menekan ikon ubah pada baris kriteria, memperbarui deskripsi (minimal 10 karakter) dan indikator, lalu menyimpan.<br>A2. Ubah rubrik skor: pada tab **Subkriteria dan skala** Administrator memperbarui keterangan skor 1–5 (2–80 karakter tiap skor), lalu menekan **Simpan rubrik**.<br>A3. Riwayat: pada tab **Riwayat perubahan** sistem menampilkan seluruh versi bobot beserta pembuat, waktu, dan statusnya.<br>A4. Pengguna selain Administrator: formulir perubahan tidak ditampilkan; permintaan langsung ke alamat perubahan ditolak dengan halaman galat 403. |
| Kondisi akhir | Versi bobot baru tersimpan dan aktif, sedangkan versi lama tetap tersimpan sebagai riwayat. |

## UC-08 Input Penilaian

| Komponen | Uraian |
|---|---|
| Nama use case | Menginput penilaian alternatif |
| Aktor | Petugas Penilai |
| Kondisi awal | Petugas Penilai sudah login, batch donasi memiliki calon penerima yang tidak diarsipkan. |
| Alur utama | 1. Petugas Penilai memilih menu **Penilaian dan Seleksi SAW**.<br>2. Sistem menampilkan tahap 1 **Penilaian Alternatif**: tabel alternatif dengan skor C1–C8, kelengkapan, dan status kelayakan.<br>3. Petugas Penilai menekan tombol penilaian pada baris alternatif.<br>4. Sistem menampilkan dialog penilaian dengan pilihan skor 1–5 untuk delapan kriteria beserta keterangan rubrik.<br>5. Petugas Penilai memilih skor seluruh kriteria dan menekan **Simpan penilaian**.<br>6. Sistem memvalidasi skor dan menyimpannya ke tabel `assessments` melalui `SelectionService::saveScores` dalam satu transaction.<br>7. Sistem mencatat aktivitas `penilaian_simpan` (penilaian pertama) atau `penilaian_koreksi` (perubahan skor) beserta rincian perubahannya. |
| Alur alternatif | 5a. Ada skor yang belum diisi atau bukan bilangan bulat 1–5: sistem menampilkan pesan "Penilaian tidak disimpan" beserta kriteria yang keliru.<br>3a. Alternatif tidak berada pada batch aktif atau sudah diarsipkan: sistem menampilkan halaman galat 404.<br>A1. Pengguna selain Petugas Penilai: tabel tampil tanpa tombol penilaian dengan keterangan "Pengisian skor dilakukan oleh petugas penilai". |
| Kondisi akhir | Skor delapan kriteria tersimpan untuk alternatif tersebut dan matriks keputusan pada tahap 2 ikut diperbarui. |

## UC-09 Menjalankan Perhitungan SAW

| Komponen | Uraian |
|---|---|
| Nama use case | Menjalankan perhitungan SAW |
| Aktor | Petugas Penilai |
| Kondisi awal | Terdapat versi bobot aktif dengan total 1,00 dan minimal satu alternatif berstatus layak dengan skor lengkap. |
| Alur utama | 1. Petugas Penilai membuka tahap 5 **Pemeringkatan**.<br>2. Sistem menampilkan informasi perhitungan terakhir dan tombol **Jalankan perhitungan SAW**.<br>3. Petugas Penilai menekan tombol tersebut.<br>4. Sistem menghimpun data batch (`SelectionService::gather`) dan memisahkan alternatif yang ikut diperingkat dari yang ditahan atau dikeluarkan.<br>5. Sistem menghitung nilai acuan, normalisasi (benefit r = x / max, cost r = min / x), perkalian bobot, nilai preferensi, dan peringkat melalui `SAWService::calculate`.<br>6. Sistem menyimpan hasil ke `calculation_runs`, `normalization_results`, dan `preference_results` dalam satu transaction, serta menandai perhitungan sebelumnya bukan yang terbaru.<br>7. Sistem mencatat aktivitas `saw_hitung` dan menampilkan tabel pemeringkatan dengan status rekomendasi sesuai kuota. |
| Alur alternatif | 3a. Sudah ada perhitungan sebelumnya: tombol berlabel **Jalankan ulang perhitungan** dan sistem meminta konfirmasi lebih dahulu.<br>4a. Versi bobot aktif tidak tersedia atau tidak ada alternatif layak dengan skor lengkap: sistem menampilkan pesan "Perhitungan tidak dijalankan" beserta alasannya.<br>4b. Alternatif berstatus menunggu, tidak layak, skornya belum lengkap, atau skor C5 di bawah batas minimum: alternatif tidak ikut diperingkat dan dicantumkan pada daftar "Tidak ikut diperingkat".<br>5a. Dua alternatif atau lebih memiliki nilai preferensi sama: sistem menerapkan aturan pemecah seri yang ditetapkan pada pengaturan sistem.<br>A1. Pengguna selain Petugas Penilai: tombol perhitungan tidak ditampilkan. |
| Kondisi akhir | Satu rangkaian perhitungan tersimpan sebagai perhitungan terbaru beserta snapshot skor dan bobot yang dipakai. |

## UC-10 Mengatur Kuota

| Komponen | Uraian |
|---|---|
| Nama use case | Mengatur kuota bantuan |
| Aktor | Pengurus |
| Kondisi awal | Pengurus sudah login dan batch donasi tersedia. |
| Alur utama | 1. Pengurus membuka tahap 6 **Keputusan Penerima**.<br>2. Sistem menampilkan kartu **Kuota bantuan** dengan isian jumlah penerima.<br>3. Pengurus mengisi jumlah penerima dan menekan **Simpan kuota**.<br>4. Sistem menyimpan kuota pada batch (`Batch::setQuota`), memperbarui tanda `within_quota` pada hasil perhitungan terakhir, dan memperbarui `quota_snapshot`.<br>5. Sistem mencatat aktivitas `kuota_ubah` dan menampilkan rekomendasi terbaru. |
| Alur alternatif | 3a. Kuota bukan bilangan bulat 0 atau lebih, atau melebihi 100.000: sistem menampilkan pesan "Kuota harus bilangan bulat 0 atau lebih."<br>A1. Pengguna selain Pengurus: kuota hanya ditampilkan sebagai angka tanpa formulir. |
| Kondisi akhir | Kuota batch tersimpan dan status "direkomendasikan" mengikuti kuota baru. |

## UC-11 Menyetujui atau Menolak Keputusan

| Komponen | Uraian |
|---|---|
| Nama use case | Menyetujui atau menolak keputusan penerima |
| Aktor | Pengurus |
| Kondisi awal | Terdapat hasil perhitungan SAW terbaru dan data masukan tidak berubah sejak perhitungan tersebut. |
| Alur utama | 1. Pengurus membuka tahap 6 **Keputusan Penerima**.<br>2. Sistem menampilkan ringkasan keputusan, kuota, dan tabel alternatif berperingkat beserta statusnya.<br>3. Pengurus menekan tombol setujui atau tolak pada baris alternatif.<br>4. Sistem menampilkan dialog keputusan dengan isian keterangan.<br>5. Pengurus mengisi keterangan dan menekan **Simpan keputusan**.<br>6. Sistem menandai keputusan sebelumnya tidak berlaku (`is_current = 0`) dan menyimpan keputusan baru pada `donation_decisions` melalui `SelectionService::decide`.<br>7. Sistem mencatat aktivitas `keputusan` dan memperbarui ringkasan serta riwayat keputusan. |
| Alur alternatif | 3a. Belum ada hasil perhitungan: sistem menampilkan pesan "Belum ada hasil perhitungan untuk diputuskan."<br>3b. Data penilaian berubah sejak perhitungan terakhir: tombol keputusan dinonaktifkan; permintaan ditolak dengan pesan agar Petugas Penilai menjalankan ulang perhitungan.<br>5a. Penolakan atau pembatalan tanpa keterangan: sistem menolak dengan pesan "Keterangan wajib diisi untuk penolakan atau pembatalan keputusan."<br>A1. Pembatalan (koreksi): Pengurus menekan ikon batalkan pada alternatif yang sudah diputuskan; sistem menyimpan keputusan berstatus "menunggu" sehingga status kembali mengikuti hasil pemeringkatan.<br>A2. Jumlah disetujui melebihi kuota: sistem menampilkan peringatan pada ringkasan keputusan. |
| Kondisi akhir | Keputusan terkini tersimpan, sedangkan keputusan sebelumnya tetap tersimpan sebagai riwayat. Nilai SAW hanya menjadi rekomendasi; penetapan penerima dilakukan oleh Pengurus. |

## UC-12 Mencetak Laporan

| Komponen | Uraian |
|---|---|
| Nama use case | Melihat dan mencetak laporan |
| Aktor | Administrator, Petugas Penilai, Pengurus |
| Kondisi awal | Pengguna sudah login dan minimal satu batch donasi tersedia. |
| Alur utama | 1. Pengguna membuka menu **Laporan** dan memilih salah satu jenis: Data Calon Penerima, Kriteria dan Bobot, Hasil Perhitungan SAW, atau Keputusan Penerima.<br>2. Sistem menampilkan kartu pengaturan laporan (batch donasi, nomor laporan, periode, tanggal cetak, nama pengurus penanda tangan) dan pratinjau lembar A4.<br>3. Pengguna menyesuaikan pengaturan dan menekan **Terapkan ke pratinjau**.<br>4. Sistem memuat ulang pratinjau yang memuat kop surat, judul, nomor, keterangan, tabel, dan blok tanda tangan.<br>5. Pengguna menekan **Cetak Laporan** atau **Simpan PDF**.<br>6. Browser membuka dialog cetak dengan tata letak cetak (`print.css`). |
| Alur alternatif | 1a. Belum ada batch donasi: sistem menampilkan halaman galat 404 "Belum ada batch donasi untuk dilaporkan."<br>2a. Laporan Data Calon Penerima: tersedia filter status kelayakan.<br>2b. Laporan Hasil Perhitungan SAW: tersedia pilihan lampiran matriks keputusan dan hasil perkalian bobot; lembar berorientasi lanskap.<br>2c. Laporan Hasil SAW atau Keputusan tanpa perhitungan tersimpan: lembar memuat keterangan "Belum ada hasil perhitungan SAW yang tersimpan untuk batch ini."<br>2d. Data berubah sejak perhitungan terakhir: sistem menampilkan peringatan di atas pratinjau.<br>3a. Tanggal cetak tidak valid: sistem memakai tanggal hari ini. |
| Kondisi akhir | Laporan tercetak atau tersimpan sebagai PDF melalui dialog cetak browser. |

## UC-13 Mengelola Pengguna dan Backup

| Komponen | Uraian |
|---|---|
| Nama use case | Mengelola pengguna, aturan seleksi, serta backup dan restore basis data |
| Aktor | Administrator |
| Kondisi awal | Administrator sudah login (izin `settings.manage`). |
| Alur utama | **Pengguna**<br>1. Administrator membuka dropdown profil dan memilih **Pengaturan sistem**.<br>2. Sistem menampilkan aturan seleksi, daftar pengguna, daftar backup, dan log aktivitas.<br>3. Administrator mengisi nama pengguna, nama lengkap, peran, dan kata sandi awal, lalu menyimpan.<br>4. Sistem memvalidasi isian, membuat akun (`User::create`), dan mencatat aktivitas `pengguna_tambah`. Pengguna baru wajib mengganti kata sandi saat pertama masuk.<br><br>**Backup**<br>1. Administrator menekan tombol buat backup.<br>2. Sistem menjalankan WAL checkpoint dan `VACUUM INTO` melalui `BackupService::create`, menyimpan berkas pada `storage/backups`, dan menghapus backup terlama bila melebihi 20 berkas.<br>3. Sistem mencatat aktivitas `backup_buat` dan menampilkan berkas pada daftar backup. |
| Alur alternatif | 3a. Nama pengguna tidak sesuai format atau sudah digunakan, nama lengkap di luar 3–80 karakter, peran tidak dikenal, atau kata sandi tidak memenuhi syarat: sistem menampilkan pesan "Akun tidak dibuat" beserta penyebabnya.<br>A1. Ubah akun: Administrator memperbarui nama lengkap, peran, atau status aktif. Sistem menolak perubahan yang menyebabkan tidak ada administrator aktif tersisa.<br>A2. Atur ulang kata sandi: Administrator mengisi kata sandi baru; pengguna wajib menggantinya saat masuk.<br>A3. Aturan seleksi: Administrator menetapkan pemecah seri, batas minimum skor C5 (1–5), batas waktu sesi (5–480 menit), dan nama penanda tangan laporan.<br>A4. Unduh backup: Administrator mengunduh berkas backup; sistem hanya menerima nama berkas berpola backup.<br>A5. Restore: Administrator memilih berkas dan mengetik `PULIHKAN` sebagai konfirmasi. Sistem memeriksa integritas berkas, membuat backup berakhiran `-prarestore`, lalu menimpa basis data aktif. Tanpa konfirmasi atau bila pemeriksaan integritas gagal, restore dibatalkan.<br>A6. Direktori backup tidak dapat ditulis: sistem menampilkan pesan "Backup gagal dibuat."<br>A7. Ganti kata sandi sendiri (semua aktor): melalui **Akun saya** pengguna mengisi kata sandi saat ini, kata sandi baru, dan konfirmasinya. |
| Kondisi akhir | Akun pengguna, aturan seleksi, atau berkas backup tersimpan sesuai tindakan dan tercatat pada log aktivitas. |
