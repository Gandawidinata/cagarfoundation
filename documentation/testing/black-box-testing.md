# Pengujian Black-Box

Dijalankan: 2026-11-27 04:11:48 · PHP 8.3.37 · server bawaan PHP

Perintah: `php tests/BlackBoxTest.php http://localhost:8001 --write` terhadap salinan database (variabel `CAGAR_DB`).
Kolom *Hasil aktual* ditulis otomatis oleh skrip dari respons aplikasi, bukan diisi manual.

| No | Modul | Skenario | Input | Hasil yang diharapkan | Hasil aktual | Status |
|---:|---|---|---|---|---|---|
| 1 | Login | Akses halaman tanpa sesi | Buka dashboard tanpa masuk | Dialihkan ke halaman masuk | Halaman masuk ditampilkan | Lulus |
| 2 | Login | Login tidak valid | penilai / kata sandi salah | Ditolak dengan pesan galat | Nama pengguna atau kata sandi tidak sesuai. | Lulus |
| 3 | Login | Isian kosong | Nama pengguna dan kata sandi kosong | Pesan validasi tiap isian | Pesan "wajib diisi" tampil di kedua isian | Lulus |
| 4 | Login | Login valid (Petugas Penilai) | penilai / kata sandi awal | Masuk ke dashboard | Dashboard ditampilkan | Lulus |
| 5 | Login | Login valid (Administrator dan Pengurus) | admin, pengurus | Keduanya masuk ke dashboard | Dashboard ditampilkan untuk kedua akun | Lulus |
| 6 | Login | Pembatasan percobaan login | 6 kali gagal berturut-turut | Percobaan ke-6 dikunci sementara | Terlalu banyak percobaan masuk. Coba lagi dalam 10 menit. | Lulus |
| 7 | Keamanan | Proteksi CSRF | POST tanpa token _csrf | Ditolak (HTTP 419), data tidak tersimpan | HTTP 419; CP999 tidak tersimpan | Lulus |
| 8 | Keamanan | Berkas database tidak dapat diunduh | Permintaan langsung ke berkas .sqlite3 | Isi database tidak pernah dikirim | /database/cagar_foundation.sqlite3 → HTTP 404; /../database/cagar_foundation.sqlite3 → HTTP 404; /index.php/../../database/cagar_foundation.sqlite3 → HTTP 404 | Lulus |
| 9 | Hak akses | Pembatasan peran di backend | Penilai ubah bobot & memutuskan; Pengurus isi skor, buka pengaturan & tambah data; Admin jalankan SAW | Seluruhnya ditolak HTTP 403 | HTTP 403, 403, 403, 403, 403, 403 | Lulus |
| 10 | Hak akses | Penolakan tercatat pada log audit | Lihat activity_logs | Ada catatan akses_ditolak | 6 catatan | Lulus |
| 11 | SAW | Perhitungan dan pemeringkatan 100 alternatif | Jalankan perhitungan pada BATCH-2026-01 | Sepuluh besar sama dengan benchmark penelitian | 100 alternatif; 1.CP017=0.920000 2.CP004=0.910000 3.CP007=0.906000 4.CP029=0.900000 5.CP096=0.866000 6.CP042=0.862000 7.CP045=0.860000 7.CP063=0.860000 9.CP036=0.856000 10.CP100=0.850000 | Lulus |
| 12 | SAW | Peringkat seri | CP045 dan CP063 (V = 0,860000) | Keduanya peringkat 7; berikutnya peringkat 9 | CP045→7, CP063→7, CP036→9 | Lulus |
| 13 | SAW | Normalisasi benefit | CP001: C1 = 2, max C1 = 5 | r = 2/5 = 0,4000 | r(CP001,C1) = 0.4000 | Lulus |
| 14 | SAW | Normalisasi cost | CP036: C7 = 5, min C7 = 1 | r = 1/5 = 0,2000 | r(CP036,C7) = 0.2000 | Lulus |
| 15 | SAW | Nilai preferensi | CP001 (Tabel 3.6) | V = 0,592000 | V(CP001) = 0.592000 | Lulus |
| 16 | Data calon | Tambah alternatif | CP101, isian lengkap | Tersimpan dengan status menunggu verifikasi | Calon penerima CP101 ditambahkan dengan status menunggu verifikasi. | Lulus |
| 17 | Data calon | Kode duplikat | Tambah lagi dengan kode CP101 | Ditolak, pesan kode sudah digunakan | Pesan "Kode alternatif sudah digunakan" | Lulus |
| 18 | Data calon | Validasi isian | Identitas kosong, batch tidak ada, tanggal 2026-13-40 | Ditolak dengan pesan pada tiap isian | CP102 tidak tersimpan; pesan validasi tampil | Lulus |
| 19 | Keamanan | Pencegahan XSS | Identitas berisi <script>alert(1)</script> | Ditampilkan sebagai teks, tidak dieksekusi | Keluaran di-escape menjadi &lt;script&gt;… | Lulus |
| 20 | Data calon | Edit alternatif | Ubah identitas CP101 | Perubahan tersimpan | Data CP101 diperbarui. | Lulus |
| 21 | Data calon | Pencarian | Kata kunci "CP09" | 10 data (CP090–CP099) | 10 data ditemukan | Lulus |
| 22 | Data calon | Filter status | Status = menunggu verifikasi | 2 data (CP101, CP103) | 2 data ditemukan | Lulus |
| 23 | Data calon | Pagination | Halaman 2 (20 data per halaman) | Menampilkan data ke-21 sampai ke-40 | Menampilkan 21–40 dari 102 data | Lulus |
| 24 | Data calon | Sorting | Urutkan kode menurun | CP103 berada di baris pertama | CP103 tampil sebelum CP100 | Lulus |
| 25 | Impor CSV | Berkas valid | 2 baris; CP201 dengan 8 skor, CP202 tanpa skor | Keduanya tersimpan; 8 skor CP201 tersimpan | 2 calon penerima diimpor dengan status menunggu verifikasi. | Lulus |
| 26 | Impor CSV | Berkas memuat baris keliru | Skor 9, kode duplikat CP001, batch tidak dikenal | Seluruh impor dibatalkan; CP203 pun tidak tersimpan | Impor dibatalkan; daftar galat per baris ditampilkan | Lulus |
| 27 | Impor CSV | Validasi jenis berkas | Berkas berekstensi .php | Ditolak | Pesan "Berkas harus berekstensi .csv" | Lulus |
| 28 | Ekspor CSV | Ekspor data calon penerima | Tanpa filter | Berkas CSV berisi judul + 104 baris | text/csv; charset=UTF-8; 105 baris | Lulus |
| 29 | Penilaian | Validasi rentang skor | CP101: C1 = 6 | Ditolak; tidak ada skor tersimpan | Penilaian CP101 tidak disimpan. Skor C1 harus bilangan bulat 1–5. | Lulus |
| 30 | Penilaian | Validasi kelengkapan | CP101: hanya C1–C3 diisi | Ditolak; skor belum lengkap | Penilaian CP101 tidak disimpan. Skor C4 belum diisi. Skor C5 belum diisi. Skor C6 belum diisi. Skor C7 belum diisi. Skor C8 belum diisi. | Lulus |
| 31 | Penilaian | Simpan penilaian | CP101: skor sama dengan CP017 | 8 skor tersimpan | Penilaian CP101 disimpan. | Lulus |
| 32 | Penilaian | Verifikasi tanpa keterangan | CP101 → tidak layak, keterangan kosong | Ditolak | Keterangan verifikasi wajib diisi untuk status tidak layak. | Lulus |
| 33 | Penilaian | Verifikasi kelayakan | CP101 → layak | Status berubah menjadi layak | Status kelayakan CP101: Layak. | Lulus |
| 34 | SAW | Deteksi data berubah | Buka pemeringkatan setelah CP101 menjadi layak | Peringatan data berubah sejak perhitungan terakhir | Peringatan ditampilkan | Lulus |
| 35 | SAW | Perubahan himpunan alternatif | Hitung ulang dengan CP101 (skor = CP017) | 101 alternatif; CP017 dan CP101 seri di peringkat 1, CP004 peringkat 3 | 101 alternatif; CP017→1, CP101→1, CP004→3 | Lulus |
| 36 | SAW | Perubahan skor | CP001: C4 dari 3 menjadi 5, hitung ulang | V naik dari 0,592000 menjadi 0,672000; koreksi tercatat | V(CP001) = 0.672000; 1 catatan koreksi | Lulus |
| 37 | Bobot | Validasi total bobot | C1 diubah menjadi 0,30 (total 1,10) | Ditolak; versi bobot tidak bertambah | Bobot tidak disimpan. Total bobot harus 1,00. Total saat ini 1,1000. | Lulus |
| 38 | Bobot | Perubahan bobot | C1 = 0,10 dan C2 = 0,20 (total 1,00) | Tersimpan sebagai versi 2 dan aktif | Bobot versi 2 disimpan dan diaktifkan. Jalankan ulang perhitungan SAW agar peringkat mengikuti bobot baru. | Lulus |
| 39 | Bobot | Hitung ulang dengan bobot baru | Jalankan perhitungan setelah versi 2 aktif | V(CP004) turun dari 0,910000 menjadi 0,850000 | V(CP004) = 0.850000 | Lulus |
| 40 | SAW | Batch tanpa alternatif layak | Jalankan perhitungan pada BATCH-UJI (kosong) | Ditolak dengan pesan; tidak ada perhitungan tersimpan | Perhitungan tidak dijalankan. Batch ini belum memiliki alternatif layak dengan skor lengkap untuk dihitung. | Lulus |
| 41 | Data calon | Arsipkan alternatif | Arsipkan CP101 | Tidak lagi tampil di data aktif dan tidak ikut perhitungan | CP101 diarsipkan dan tidak lagi ikut perhitungan. | Lulus |
| 42 | SAW | Kembali ke himpunan dan bobot awal | CP101 diarsipkan, bobot rancangan, hitung ulang | Sepuluh besar kembali sama dengan benchmark (CP201 tidak ikut karena menunggu verifikasi) | 100 alternatif; 1.CP017=0.920000 2.CP004=0.910000 3.CP007=0.906000 4.CP029=0.900000 … | Lulus |
| 43 | Keputusan | Pengaturan kuota | Kuota = 7 (peringkat 7 seri dua alternatif) | 8 alternatif direkomendasikan; tidak ada yang otomatis disetujui | 8 direkomendasikan; 0 disetujui otomatis | Lulus |
| 44 | Keputusan | Persetujuan oleh pengurus | Setujui CP017 | Status menjadi disetujui | CP017: Disetujui. | Lulus |
| 45 | Keputusan | Penolakan tanpa keterangan | Tolak CP004, keterangan kosong | Ditolak oleh validasi | Keterangan wajib diisi untuk penolakan atau pembatalan keputusan. | Lulus |
| 46 | Keputusan | Penolakan oleh pengurus | Tolak CP004 dengan keterangan | Status menjadi tidak disetujui | CP004: Tidak disetujui. | Lulus |
| 47 | Keputusan | Riwayat koreksi | Batalkan keputusan CP004 | Keputusan lama tetap tersimpan sebagai riwayat | 2 baris riwayat untuk CP004 | Lulus |
| 48 | Laporan | Laporan Data Calon Penerima Donasi | Buka laporan dengan nama pengurus "Nama Uji" | Kop surat, nomor, tabel data, dan kolom tanda tangan tampil | HTTP 200; kop, nomor, tabel, tanda tangan lengkap | Lulus |
| 49 | Laporan | Laporan Kriteria dan Bobot Penilaian | Buka laporan dengan nama pengurus "Nama Uji" | Kop surat, nomor, tabel data, dan kolom tanda tangan tampil | HTTP 200; kop, nomor, tabel, tanda tangan lengkap | Lulus |
| 50 | Laporan | Laporan Hasil Perhitungan dan Pemeringkatan SAW | Buka laporan dengan nama pengurus "Nama Uji" | Kop surat, nomor, tabel data, dan kolom tanda tangan tampil | HTTP 200; kop, nomor, tabel, tanda tangan lengkap; lampiran A dan B ada | Lulus |
| 51 | Laporan | Laporan Keputusan Penerima Donasi | Buka laporan dengan nama pengurus "Nama Uji" | Kop surat, nomor, tabel data, dan kolom tanda tangan tampil | HTTP 200; kop, nomor, tabel, tanda tangan lengkap | Lulus |
| 52 | Data calon | Hapus tanpa arsip | Hapus permanen CP202 yang masih aktif | Ditolak; harus diarsipkan dulu | Arsipkan data terlebih dahulu sebelum menghapus permanen. | Lulus |
| 53 | Data calon | Hapus permanen dari arsip | Arsipkan lalu hapus CP202 | Data terhapus | CP202 dihapus permanen. | Lulus |
| 54 | Data calon | Pulihkan dari arsip | Pulihkan CP101 | Kembali ke data aktif | CP101 dipulihkan dari arsip. | Lulus |
| 55 | Backup | Buat backup database | Administrator menekan Buat backup | Berkas backup terbentuk dan lolos integrity_check | cagar_foundation-20261127-111147.sqlite3 · integrity_check ok | Lulus |
| 56 | Keamanan | Path traversal pada unduhan backup | file=../../database/cagar_foundation.sqlite3 | Ditolak (HTTP 404) | HTTP 404 | Lulus |
| 57 | Akun | Ganti kata sandi dengan sandi lama keliru | Kata sandi saat ini salah | Ditolak | Pesan "Kata sandi saat ini tidak sesuai" | Lulus |
| 58 | Akun | Aturan kata sandi | Kata sandi baru 7 karakter | Ditolak (minimal 10 karakter) | Pesan "Kata sandi minimal 10 karakter" | Lulus |
| 59 | Akun | Ganti kata sandi | Sandi lama benar, sandi baru memenuhi aturan | Tersimpan sebagai hash; penanda sandi awal hilang | Kata sandi berhasil diganti. Tersimpan sebagai hash bcrypt. | Lulus |
| 60 | Akun | Login setelah ganti kata sandi | Sandi lama lalu sandi baru | Sandi lama ditolak, sandi baru diterima | Sandi lama ditolak; sandi baru diterima | Lulus |
| 61 | Login | Logout | Keluar lalu buka dashboard | Sesi berakhir; dialihkan ke halaman masuk | Halaman masuk ditampilkan | Lulus |
| 62 | Database | Integritas setelah seluruh skenario | PRAGMA integrity_check dan foreign_key_check | ok dan tanpa pelanggaran foreign key | integrity_check: ok; pelanggaran FK: 0 | Lulus |

Ringkasan: 62 skenario, 62 lulus, 0 gagal.
