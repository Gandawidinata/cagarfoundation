# Ringkasan Pengujian, Kendala, Kelebihan, dan Kelemahan

Lingkungan uji: Windows 11, PHP 8.3.37 (server bawaan), SQLite bawaan PHP, Chrome (otomasi Puppeteer). Seluruh angka di bawah berasal dari keluaran skrip, bukan diisi manual.

## 1. Hasil

| Pengujian | Berkas hasil | Hasil |
|---|---|---|
| Uji mandiri algoritma SAW | `hasil-uji-saw.md` | 21 dari 21 lulus |
| Validasi database dan dataset | `validasi-database.md` | 20 dari 20 lulus |
| Black-box lewat HTTP | `black-box-testing.md` | 62 dari 62 skenario lulus |
| Perbandingan dokumen penelitian dan sistem | `../calculations/09_perbandingan_manual_dan_sistem.csv` | 27 butir, seluruh nilai sama |
| Responsif | `../screenshots/_laporan-otomatis.txt` | 32 pemeriksaan tanpa overflow horizontal |
| Cetak / simpan PDF | `../screenshots/17…20-laporan-*.pdf` | 4 laporan tercetak; A4 portrait 4, 1, dan 8 halaman; laporan SAW A4 landscape 14 halaman (dengan dua lampiran) |

Pemetaan ke rencana uji Tabel 3.8: skor tidak valid (black-box: validasi rentang skor), data tidak lengkap (validasi kelengkapan), tidak memenuhi syarat (perubahan himpunan alternatif, alternatif menunggu verifikasi tidak ikut), bobot tidak sah (validasi total bobot), normalisasi benefit dan cost (uji SAW dan black-box), validasi preferensi (pembanding mandiri 100 alternatif), peringkat dan kuota (pengaturan kuota), ubah data (perubahan skor dan bobot), akses dan keamanan (pembatasan peran).

## 2. Perbandingan dengan dokumen penelitian

- Nilai normalisasi, kontribusi, dan preferensi CP001 sama dengan Tabel 3.6 (V = 0,592000).
- Sepuluh nilai preferensi tertinggi sama dengan Tabel 3.7.
- Perbedaan penyajian: CP045 dan CP063 sama-sama 0,860000. Sistem memberi keduanya peringkat 7 dan CP036 peringkat 9; Tabel 3.7 menomorinya 7 dan 8. Ini mengikuti ketentuan peringkat seri, bukan perbedaan hasil hitung.
- Hasil berubah bila himpunan alternatif berubah: saat satu alternatif tambahan dengan skor sama seperti CP017 diikutkan, keduanya seri di peringkat 1 dan CP004 turun ke peringkat 3 (lihat black-box "Perubahan himpunan alternatif").

## 3. Kendala selama pengembangan dan pengujian

1. **Berkas database awal dan logo tidak tersedia sebagai berkas.** Database dibangun dari Tabel 3.5 dokumen penelitian melalui migration; emblem logo digambar ulang sebagai SVG dari gambar yang diberikan.
2. **Status kelayakan tidak tercantum pada Tabel 3.5.** Seluruh 100 alternatif awal ditetapkan layak agar hasil dapat dibandingkan dengan benchmark; status dapat diubah lewat verifikasi.
3. **Batas waktu sesi tidak diuji otomatis.** Batas minimum 5 menit membuat pengujian otomatis tidak praktis; logika ada di `middleware/Auth.php` dan belum dibuktikan dengan skenario uji.
4. **Dialog cetak peramban tidak dapat diotomasi.** Pencetakan diuji lewat fungsi cetak-ke-PDF Chrome dengan CSS cetak yang sama; tombol *Cetak* dan *Simpan PDF* di aplikasi memanggil dialog tersebut.
5. **XAMPP tidak dipasang pada mesin uji.** Seluruh pengujian memakai server bawaan PHP; berkas `.htaccess` untuk Apache disediakan tetapi belum diuji pada Apache.
6. **Hanya Chrome yang diperiksa.** Firefox, Safari, dan perangkat fisik belum diuji.
7. **Pembaca layar belum diuji.**

## 4. Kelebihan sistem

- Setiap perhitungan menyimpan snapshot skor, nilai acuan, bobot, dan versi bobot, sehingga hasil lama dapat diperiksa kembali.
- Kelayakan dipisahkan dari pemeringkatan; nilai maksimum dan minimum dihitung ulang setiap himpunan alternatif berubah.
- Keputusan akhir selalu oleh pengurus, dengan riwayat persetujuan, penolakan, dan koreksi.
- Perubahan data setelah perhitungan terdeteksi dan keputusan dikunci sampai dihitung ulang.
- Satu berkas SQLite: mudah dipindahkan, tanpa server database.
- Berjalan tanpa internet; fonta, ikon, dan grafik tersimpan lokal.
- Pembatasan peran ditegakkan di server dan penolakan dicatat.

## 5. Kelemahan sistem

- Data dan bobot masih simulasi dan rancangan; belum divalidasi dengan pengelola yayasan dan belum diuji di lapangan.
- Rubrik skor antara (skor 2–4 pada C1, C3, C4, C5, C6, C8) adalah rancangan yang perlu disahkan.
- Belum ada mekanisme pengajuan keberatan oleh calon penerima; hanya koreksi oleh pengurus.
- Belum ada analisis sensitivitas bobot di dalam aplikasi.
- Satu alternatif hanya dapat berada pada satu batch.
- Keputusan pengurus melekat pada satu perhitungan; setelah hitung ulang, keputusan harus ditinjau kembali.
- SQLite cocok untuk pemakaian oleh sedikit pengguna bersamaan; belum diuji beban.
- Belum ada pemulihan kata sandi mandiri; pengaturan ulang dilakukan administrator.
- Stok barang dan logistik penyaluran berada di luar cakupan.
