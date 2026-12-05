# Hasil Uji SAWService

Dijalankan: 2026-11-27 04:24:23 · PHP 8.3.37

Perintah: `php tests/SAWServiceTest.php --write`

| No | Pengujian | Hasil | Keterangan |
|---:|---|---|---|
| 1 | Dataset berisi 100 alternatif CP001–CP100 | Lulus | 100 alternatif |
| 2 | Delapan kriteria, 7 benefit dan 1 cost | Lulus |  |
| 3 | Total bobot = 1,00 | Lulus | 1.00 |
| 4 | Normalisasi CP001 sesuai Tabel 3.6 | Lulus |  |
| 5 | Preferensi CP001 = 0,592000 | Lulus | 0.592000 |
| 6 | Benefit: r = x / max (CP004 C1 = 5/5 = 1) | Lulus |  |
| 7 | Cost: r = min / x (CP036 C7 = 1/5 = 0,2) | Lulus |  |
| 8 | Nilai acuan dihitung dari data (C7 min = 1, C1 max = 5) | Lulus |  |
| 9 | Nilai V 100 alternatif identik dengan pembanding mandiri | Lulus | selisih maksimum 0.0e+0 |
| 10 | Sepuluh besar sama dengan benchmark penelitian | Lulus | 1.CP017=0.920000 2.CP004=0.910000 3.CP007=0.906000 4.CP029=0.900000 5.CP096=0.866000 6.CP042=0.862000 7.CP045=0.860000 7.CP063=0.860000 9.CP036=0.856000 10.CP100=0.850000 |
| 11 | Seri: CP045 dan CP063 sama-sama peringkat 7, berikutnya 9 | Lulus |  |
| 12 | Kuota 7 tanpa pemecah seri: kedua alternatif seri direkomendasikan | Lulus |  |
| 13 | Kuota 7 dengan pemecah seri C4: CP063 (C4=5) mendahului CP045 (C4=4) | Lulus |  |
| 14 | Benefit: skor C4 naik, kontribusi C4 tidak menurun | Lulus | 0.1200 → 0.2000 |
| 15 | Cost: skor C7 naik, kontribusi C7 tidak meningkat | Lulus | 0.0800 → 0.0200 |
| 16 | Nilai minimum cost dihitung ulang saat himpunan berubah | Lulus | 59 alternatif, min C7 = 2 |
| 17 | Perubahan bobot menghasilkan nilai preferensi baru | Lulus | CP004 0.910000 → 0.850000 |
| 18 | Total bobot ≠ 1,00 ditolak | Lulus |  |
| 19 | Skor di luar rentang 1–5 ditolak | Lulus |  |
| 20 | Skor tidak lengkap ditolak | Lulus |  |
| 21 | Himpunan kosong menghasilkan keluaran kosong tanpa galat | Lulus |  |

Ringkasan: 21 pengujian, 21 lulus, 0 gagal.
