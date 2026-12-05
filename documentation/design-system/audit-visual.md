# Audit Visual dan Kegunaan

Metode: aplikasi dijalankan dengan PHP Built-in Server, dibuka dengan Chrome (otomasi Puppeteer) pada 1440×900, 1920×1080, 1366×768, 768×1024, dan 375×812. Screenshot diperiksa satu per satu, lalu dibandingkan dengan checklist pra-rilis dan hasil pencarian domain `ux`, `style`, dan `chart` dari UI/UX Pro Max Skill (`ui-ux-pro-max-keluaran-audit.txt`).

## Temuan yang diperbaiki

| No | Temuan | Sumber | Perbaikan |
|---:|---|---|---|
| 1 | Tombol menu (hamburger) tampil di desktop | Pemeriksaan screenshot | Aturan tampil dibatasi pada lebar ≤ 960 px |
| 2 | Tabel data calon penerima terlalu lebar; ikon arsip terpotong dan baris menjadi dua baris teks | Pemeriksaan screenshot | Judul kolom diringkas, padding sel 12 px; seluruh tindakan terlihat |
| 3 | Modal detail perhitungan memotong kolom terakhir | Pemeriksaan screenshot | Lebar modal 920 px, nama kriteria satu baris |
| 4 | Pesan galat hilang otomatis setelah beberapa detik | Skill, domain `ux`: *Persistent Error Messages* | Toast galat menetap sampai ditutup pengguna |
| 5 | Peringatan kata sandi awal berdesakan di ponsel | Screenshot 375 px | Isi dan tombol disusun vertikal pada ≤ 640 px |
| 6 | Laporan data calon 7 halaman karena teks sel terlipat | Pemeriksaan PDF | Lebar kolom diatur, kode batch satu baris; menjadi 4 halaman |
| 7 | Garis ganda kop terlihat tunggal pada pratinjau diperkecil | Screenshot pratinjau | Tebal garis ganda 4 px |
| 8 | Laporan gagal dimuat (HTTP 500) | Uji black-box | Tabrakan nama variabel pada fungsi `view()` diperbaiki |
| 9 | Latar dan efek tombol diam pada perangkat dengan *reduced motion* | Umpan balik pemilik aplikasi | Umpan balik kecil dipertahankan; latar dither bergerak pelan dengan tombol jeda |
| 10 | Blok teks di panel kiri halaman masuk | Umpan balik pemilik aplikasi | Dihapus; panel kiri hanya logo dan identitas yayasan |

## Hasil per butir pemeriksaan

| Butir | Hasil | Catatan |
|---|---|---|
| Tipografi | Sesuai | Dua fonta, tujuh ukuran, angka tabular |
| Perataan dan hierarki | Sesuai | Judul halaman → kartu → tabel; angka rata kanan |
| Spasi | Sesuai | Kelipatan 4 px |
| Kontras warna | Sesuai | Teks utama 11,6:1; teks sekunder 4,9:1; emas untuk teks memakai `#8A6D32` (4,6:1) |
| Konsistensi komponen | Sesuai | Satu gaya tombol, isian, tabel, status di seluruh halaman |
| Keterbacaan tabel | Sesuai | Baris 44 px, sorot hover, pencarian dan pagination |
| Kegunaan formulir | Sebagian | Formulir halaman mempertahankan isian saat gagal; formulir di dalam modal (penilaian, batch, keputusan) belum mempertahankan isian |
| Navigasi sidebar | Sesuai | Lima menu + empat submenu laporan; drawer di ≤ 960 px |
| Responsif | Sesuai | 32 pemeriksaan halaman × ukuran layar tanpa overflow horizontal (`documentation/screenshots/_laporan-otomatis.txt`) |
| Status memuat | Sesuai | Spinner pada tombol kirim; skeleton pada rincian yang dimuat terpisah |
| Status kosong | Sesuai | Pesan dan tindakan lanjutan pada tabel, peringkat, backup, arsip |
| Status galat | Sesuai | Pesan per isian, ringkasan galat impor, halaman 403/404/419/500 |
| Tata letak cetak | Sesuai | Diperiksa dari PDF hasil cetak Chrome |
| Aksesibilitas | Sebagian | Lihat keterbatasan di bawah |

## Keterbatasan yang belum ditangani

- Belum diuji dengan pembaca layar (NVDA/JAWS); pemeriksaan aksesibilitas terbatas pada kontras, label, fokus, dan navigasi papan ketik.
- Fokus belum dikurung di dalam modal (focus trap); Tab dapat keluar ke elemen di belakangnya.
- Formulir di dalam modal tidak mempertahankan isian setelah galat validasi server.
- Emblem logo adalah gambar ulang SVG; bentuknya mendekati, tidak identik dengan berkas asli.
- Pemeriksaan visual dilakukan pada Chrome; Firefox dan Safari belum diperiksa. Nomor halaman cetak bergantung pada dukungan `@page` margin box (Chrome/Edge versi baru).
