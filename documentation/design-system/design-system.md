# Design System — CAGAR FOUNDATION

Implementasi: `public/assets/css/tokens.css` (token), `app.css` (kerangka), `components.css` (komponen), `responsive.css`, `print.css`.

## 1. Sumber dan cara penyusunan

Design system disusun dengan UI/UX Pro Max Skill (repository `nextlevelbuilder/ui-ux-pro-max-skill`, dijalankan lokal dengan Python).

- Keluaran mentah generator `--design-system`: `ui-ux-pro-max-keluaran-generator.md`.
- Keluaran pencarian domain yang dipakai untuk audit: `ui-ux-pro-max-keluaran-audit.txt`.
- Hasil audit dan tindak lanjutnya: `audit-visual.md`.

Yang diambil dari generator dan yang tidak:

| Rekomendasi generator | Keputusan | Alasan |
|---|---|---|
| Gaya **Glassmorphism** (blur 10–20 px, border tipis, hindari berlebihan) | Dipakai terbatas | Hanya pada chip logo dan identitas di halaman masuk, dropdown profil, dan topbar; panel form masuk dibuat solid dengan garis pembatas emas |
| Checklist pra-rilis (ikon SVG, kontras 4,5:1, fokus terlihat, transisi 150–300 ms, reduced motion, tanpa emoji) | Dipakai penuh | Menjadi dasar audit |
| Anti-pola "animasi berlebihan" dan "dark mode sebagai bawaan" | Dipakai | Antarmuka kerja terang; gerak hanya sebagai umpan balik |
| Palet biru `#2563EB` + oranye | Tidak dipakai | Brief menetapkan navy dan champagne gold yang selaras dengan logo |
| Fonta Plus Jakarta Sans | Tidak dipakai | Brief menetapkan Manrope (judul) dan DM Sans (isi) |
| Pola halaman "Hero + Features + CTA" | Tidak dipakai | Pola landing page; brief melarang hero pada dashboard operasional |

## 2. Warna

| Token | Nilai | Pemakaian |
|---|---|---|
| `--navy-800` | `#142B3D` | Primer: sidebar, tombol utama, judul |
| `--navy-600` | `#34586D` | Sekunder: tautan, batang grafik benefit |
| `--gold-500` | `#C2A164` | Aksen: indikator aktif, ring fokus, batang cost, ripple |
| `--gold-700` | `#8A6D32` | Teks emas di atas putih (kontras 4,6:1) |
| `--bg` | `#F4F5F7` | Latar halaman |
| `--surface` | `#FFFFFF` | Kartu, tabel, formulir |
| `--text` | `#243A4B` | Teks utama (kontras 11,6:1 di atas putih) |
| `--text-muted` | `#647480` | Teks sekunder (kontras 4,9:1 di atas putih) |
| `--border` | `#E0E5E8` | Garis pemisah |
| `--success` / `--warning` / `--danger` | `#287A54` / `#B7791F` / `#B84040` | Status |

Champagne gold `#C2A164` tidak dipakai sebagai warna teks di atas putih (kontras hanya 2,5:1); untuk teks dipakai `--gold-700`. Status selalu berupa titik berwarna **dan** teks, tidak hanya warna.

## 3. Tipografi

- Judul: **Manrope** 700–800, jarak huruf −0,01em.
- Isi: **DM Sans** 400–600, ukuran dasar 14 px, tinggi baris 1,5.
- Angka pada tabel: `font-variant-numeric: tabular-nums`.
- Laporan cetak: Times New Roman 12 pt (tabel 9,5–11 pt).
- Skala: 12 · 13 · 14 · 16 · 18 · 22 · 28 px. Ukuran terbesar hanya untuk angka statistik dan judul halaman masuk.
- Kedua fonta disimpan lokal (`public/assets/fonts`, WOFF2 variable).

## 4. Spasi, bentuk, elevasi

- Basis 4 px; skala 4, 8, 12, 16, 24, 32, 48 px.
- Radius 6 px (kontrol kecil), 8 px (tombol, input), 12 px (kartu, modal).
- Elevasi: garis 1 px + bayangan sangat tipis untuk kartu; bayangan lebih dalam hanya untuk modal dan menu melayang.
- Sentuhan *clay*: bayangan dalam 1–2 px pada tombol utama dan ubin statistik, tidak lebih.

## 5. Tata letak

- Sidebar 248 px (navy), topbar 64 px (putih semi-transparan), konten maksimal 1560 px.
- Dashboard: empat ubin ringkasan, lalu tabel prioritas + rincian perhitungan, tiga grafik, dan linimasa aktivitas. Tidak semua informasi dijadikan kartu.
- Titik henti: 1400, 1180, 960 (sidebar menjadi drawer), 640 px.

## 6. Komponen

| Komponen | Catatan |
|---|---|
| Tombol | primer (navy), aksen (gold), sekunder, ghost, bahaya; tinggi 38 px (44 px di ponsel) |
| Input, select, textarea | tinggi 40 px, label selalu terlihat, pesan galat di bawah isian |
| Skor 1–5 | kelompok radio bersegmen, keterangan rubrik tampil saat dipilih |
| Tabel | judul kolom 12 px huruf besar, baris 44 px, sorot saat hover, angka rata kanan |
| Status | titik + teks: layak, menunggu, tidak layak, direkomendasikan, disetujui, tidak disetujui |
| Tahapan SAW | enam langkah bernomor; langkah aktif bergaris emas |
| Modal, menu profil, toast | modal dengan scrim; menu profil kaca; toast di kanan atas |
| Lembar laporan | pratinjau A4 di layar, identik dengan hasil cetak |

Ikon: Lucide, ukuran 18 px (16 px di dalam tombol), tebal garis 1,75. Tidak ada emoji.

## 7. Gerak dan interaksi

| Interaksi | Perilaku |
|---|---|
| Tombol ditekan | skala 0,97 + ripple emas dari titik klik (±460 ms) |
| Tombol kirim | berganti spinner + teks proses, terkunci agar tidak terkirim dua kali |
| Login gagal | panel bergetar ±6 px, fokus kembali ke kata sandi |
| Sidebar | indikator emas bergeser ke menu aktif/hover; submenu Laporan membuka halus |
| Statistik | angka menghitung naik sekali saat dimuat |
| Modal / menu | fade + geser 8 px |
| Latar halaman masuk | pola dither navy–gold bergerak, mengikuti kursor; dapat dijeda |

Durasi 150–250 ms. Pada `prefers-reduced-motion`, umpan balik kecil (warna, ripple, tekan) tetap ada, sedangkan getar, geser, animasi masuk, dan hitung naik dimatikan. Latar dither tetap bergerak lebih pelan dan menyediakan tombol jeda yang pilihannya tersimpan di peramban.

## 8. Latar dither halaman masuk

`public/assets/js/dither.js`: kanvas penuh, grid 8 px. Tiap sel menghitung nilai bidang aliran dari gabungan gelombang sinus, dikuantisasi dengan matriks Bayer 4×4 menjadi lima tingkat ukuran kotak emas di atas navy. Dibatasi ±24 fps dan berhenti saat tab tersembunyi. Pola hanya dipakai di halaman masuk; halaman kerja tetap polos agar tabel mudah dibaca.

## 9. Aksesibilitas

- Tautan "Lewati ke konten", urutan fokus mengikuti tata letak, ring fokus emas 3 px.
- Semua isian berlabel; tombol ikon memiliki `aria-label`; modal memakai `role="dialog"` dan dapat ditutup dengan Esc.
- Toast memakai `aria-live`; pesan galat menetap sampai ditutup.
- Target sentuh minimal 44 px pada layar ≤ 640 px.
- Tabel lebar digulir di dalam pembungkusnya; halaman tidak pernah bergulir horizontal.

## 10. Cetak

A4; margin 20/18 mm (portrait) dan 15 mm (landscape); judul kolom berulang; baris tidak terpotong; blok tanda tangan tidak terpisah halaman; sidebar, topbar, dan tombol tidak tercetak; nomor halaman di kaki halaman.
