# Validasi Database dan Dataset

Dijalankan: 2026-11-27 04:24:23 · SQLite 3.54.1

Perintah: `php tests/DatabaseValidation.php --write` terhadap `database/cagar_foundation.sqlite3` pada kondisi awal.

| No | Pemeriksaan | Diharapkan | Aktual | Status |
|---:|---|---|---|---|
| 1 | Alternatif CP001–CP100 | 100 | 100 | Lulus |
| 2 | Jumlah alternatif pada kondisi awal | 100 | 100 | Lulus |
| 3 | Kode alternatif duplikat | 0 | 0 | Lulus |
| 4 | Jumlah kriteria | 8 | 8 | Lulus |
| 5 | Atribut kriteria | 7 benefit, 1 cost | 7 benefit, 1 cost | Lulus |
| 6 | Kriteria cost | C7 | C7 | Lulus |
| 7 | Jumlah skor penilaian | 800 | 800 | Lulus |
| 8 | Alternatif dengan delapan skor | 100 | 100 | Lulus |
| 9 | Skor di luar rentang 1–5 | 0 | 0 | Lulus |
| 10 | Rentang skor aktual | 1 sampai 5 | 1 sampai 5 | Lulus |
| 11 | Total bobot versi aktif | 1,00 | 1,00 | Lulus |
| 12 | Bobot rancangan penelitian (versi 1) | C1=0.20 C2=0.10 C3=0.10 C4=0.20 C5=0.15 C6=0.10 C7=0.08 C8=0.07 | C1=0.20 C2=0.10 C3=0.10 C4=0.20 C5=0.15 C6=0.10 C7=0.08 C8=0.07 | Lulus |
| 13 | Subkriteria (8 kriteria × 5 skor) | 40 | 40 | Lulus |
| 14 | Kata sandi tersimpan sebagai hash | 3 dari 3 akun | 3 dari 3 akun | Lulus |
| 15 | PRAGMA foreign_key_check | 0 pelanggaran | 0 pelanggaran | Lulus |
| 16 | PRAGMA integrity_check | ok | ok | Lulus |
| 17 | Foreign key aktif pada koneksi aplikasi | 1 | 1 | Lulus |
| 18 | Empat belas tabel utama tersedia | 14 tabel | 14 tabel | Lulus |
| 19 | Penilaian ganda (alternatif + kriteria + batch sama) | Ditolak UNIQUE constraint | Ditolak | Lulus |
| 20 | Skor 6 pada tingkat database | Ditolak CHECK constraint | Ditolak | Lulus |

Ringkasan: 20 pemeriksaan, 20 lulus, 0 gagal.

Dataset adalah data uji penelitian (simulasi) dari Tabel 3.5, bukan hasil pendataan calon penerima nyata.
