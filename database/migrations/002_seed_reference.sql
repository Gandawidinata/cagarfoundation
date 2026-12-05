-- Data acuan: batch, kriteria, subkriteria, bobot, dan pengaturan.
-- INSERT OR IGNORE menjaga migration tetap aman dijalankan ulang.

INSERT OR IGNORE INTO donation_batches (id, code, name, donation_type, quota, period_label, notes) VALUES
(1, 'BATCH-2026-01', 'Paket Barang Kebutuhan Pokok', 'Paket barang kebutuhan pokok', 10, 'Oktober 2026 - Januari 2027',
 'Batch data uji penelitian. Seluruh alternatif pada batch ini adalah data simulasi, bukan hasil pendataan lapangan.');

INSERT OR IGNORE INTO criteria (id, code, name, description, indicator, attribute, sort_order) VALUES
(1,'C1','Keterbatasan ekonomi','Tingkat keterbatasan kemampuan ekonomi calon penerima untuk memenuhi kebutuhan barang.','Penilaian terstruktur atas penghasilan dan kemampuan membeli barang.','benefit',1),
(2,'C2','Jumlah tanggungan','Jumlah orang yang menjadi tanggungan calon penerima.','Jumlah tanggungan dalam satu rumah tangga.','benefit',2),
(3,'C3','Kondisi hunian','Tingkat kelayakan tempat tinggal calon penerima.','Penilaian terstruktur atas kondisi fisik hunian.','benefit',3),
(4,'C4','Urgensi kebutuhan barang','Tingkat desakan kebutuhan barang pada saat program diselenggarakan.','Penilaian terstruktur atas tingkat urgensi kebutuhan.','benefit',4),
(5,'C5','Kesesuaian jenis barang','Tingkat kecocokan antara jenis barang donasi dan kebutuhan calon penerima.','Kecocokan barang pada batch dengan kebutuhan yang diajukan.','benefit',5),
(6,'C6','Ketersediaan barang yang dibutuhkan','Ketersediaan barang yang dibutuhkan pada calon penerima saat ini.','Ada atau tidaknya barang sejenis yang sudah dimiliki.','benefit',6),
(7,'C7','Frekuensi bantuan 12 bulan','Jumlah bantuan yang diterima calon dalam 12 bulan terakhir.','Jumlah penerimaan bantuan dalam periode pengamatan.','cost',7),
(8,'C8','Keterbatasan akses bantuan lain','Tingkat keterbatasan calon penerima dalam mengakses sumber bantuan lain.','Penilaian terstruktur atas akses terhadap bantuan lain.','benefit',8);

-- source = 'dokumen'  : definisi tercantum pada pedoman skor penelitian.
-- source = 'rancangan': kategori antara, perlu divalidasi sebelum penggunaan nyata.
INSERT OR IGNORE INTO subcriteria (criterion_id, score, label, source) VALUES
(1,1,'Sangat mampu','dokumen'),(1,2,'Mampu','rancangan'),(1,3,'Cukup terbatas','rancangan'),(1,4,'Terbatas','rancangan'),(1,5,'Sangat terbatas','dokumen'),
(2,1,'0-1 orang','dokumen'),(2,2,'2 orang','dokumen'),(2,3,'3 orang','dokumen'),(2,4,'4 orang','dokumen'),(2,5,'5 orang atau lebih','dokumen'),
(3,1,'Sangat layak','dokumen'),(3,2,'Layak','rancangan'),(3,3,'Cukup layak','rancangan'),(3,4,'Kurang layak','rancangan'),(3,5,'Tidak layak','dokumen'),
(4,1,'Urgensi rendah','dokumen'),(4,2,'Agak rendah','rancangan'),(4,3,'Sedang','rancangan'),(4,4,'Mendesak','rancangan'),(4,5,'Sangat mendesak','dokumen'),
(5,1,'Tidak sesuai','dokumen'),(5,2,'Kurang sesuai','rancangan'),(5,3,'Cukup sesuai','rancangan'),(5,4,'Sesuai','rancangan'),(5,5,'Sangat sesuai','dokumen'),
(6,1,'Tersedia memadai','dokumen'),(6,2,'Sebagian besar tersedia','rancangan'),(6,3,'Tersedia sebagian','rancangan'),(6,4,'Hampir tidak tersedia','rancangan'),(6,5,'Tidak tersedia','dokumen'),
(7,1,'0 kali','dokumen'),(7,2,'1 kali','dokumen'),(7,3,'2 kali','dokumen'),(7,4,'3 kali','dokumen'),(7,5,'4 kali atau lebih','dokumen'),
(8,1,'Akses sangat mudah','dokumen'),(8,2,'Akses mudah','rancangan'),(8,3,'Akses cukup','rancangan'),(8,4,'Akses terbatas','rancangan'),(8,5,'Akses sangat terbatas','dokumen');

INSERT OR IGNORE INTO weight_versions (id, version_no, label, note, is_active) VALUES
(1, 1, 'Bobot rancangan penelitian', 'Bobot awal rancangan penelitian; belum disahkan sebagai kebijakan resmi yayasan.', 1);

INSERT OR IGNORE INTO weight_details (weight_version_id, criterion_id, weight) VALUES
(1,1,0.20),(1,2,0.10),(1,3,0.10),(1,4,0.20),(1,5,0.15),(1,6,0.10),(1,7,0.08),(1,8,0.07);

INSERT OR IGNORE INTO system_settings (setting_key, setting_value) VALUES
('tie_breaker','none'),
('min_c5_score','1'),
('signatory_name',''),
('session_timeout_minutes','30');
