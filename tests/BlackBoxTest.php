<?php
/**
 * Pengujian black-box melalui HTTP terhadap aplikasi yang sedang berjalan.
 *
 * Jalankan terhadap SALINAN database agar data utama tidak berubah:
 *
 *   copy database\cagar_foundation.sqlite3 storage\cache\uji.sqlite3
 *   set CAGAR_DB=<path lengkap>\storage\cache\uji.sqlite3
 *   php -S localhost:8001 -t public
 *   (terminal lain, CAGAR_DB yang sama)  php tests/BlackBoxTest.php http://localhost:8001 --write
 *
 * Memerlukan ekstensi cURL. Hasil aktual ditulis apa adanya ke
 * documentation/testing/black-box-testing.md bila memakai --write.
 */
if (PHP_SAPI !== 'cli') {
    exit('CLI saja.');
}
$base = rtrim($argv[1] ?? 'http://localhost:8001', '/');
$write = in_array('--write', $argv, true);
require dirname(__DIR__) . '/config/database.php';

final class Client
{
    private string $jar;
    public string $body = '';
    public int $status = 0;
    public string $location = '';
    public string $contentType = '';
    private bool $pathAsIs = false;

    public function __construct(private string $base)
    {
        $this->jar = tempnam(sys_get_temp_dir(), 'cagar');
    }

    private function request(string $url, ?array $post = null, bool $follow = true): self
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => $follow,
            CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_TIMEOUT => 30,
        ]);
        if ($this->pathAsIs) {
            curl_setopt($ch, CURLOPT_PATH_AS_IS, true);
        }
        if ($post !== null) {
            curl_setopt($ch, CURLOPT_POST, true);
            $hasFile = (bool) array_filter($post, fn ($v) => $v instanceof CURLFile);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $hasFile ? $post : http_build_query($post));
        }
        $raw = curl_exec($ch);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $this->status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $this->contentType = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        $headers = substr((string) $raw, 0, $headerSize);
        $this->body = substr((string) $raw, $headerSize);
        $this->location = preg_match('/^Location:\s*(.+)$/mi', $headers, $m) ? trim($m[1]) : '';
        curl_close($ch);
        return $this;
    }

    public function get(string $route, array $params = [], bool $follow = true): self
    {
        return $this->request($this->base . '/index.php?' . http_build_query(['r' => $route] + $params), null, $follow);
    }

    public function raw(string $path): self
    {
        $this->pathAsIs = true;
        $out = $this->request($this->base . $path, null, false);
        $this->pathAsIs = false;
        return $out;
    }

    /** POST dengan token CSRF yang diambil dari halaman $from. */
    public function post(string $route, array $fields = [], string $from = 'dashboard', array $query = [], bool $csrf = true): self
    {
        if ($csrf) {
            $this->get($from);
            if (preg_match('/name="_csrf" value="([a-f0-9]+)"/', $this->body, $m)) {
                $fields['_csrf'] = $m[1];
            }
        }
        return $this->request($this->base . '/index.php?' . http_build_query(['r' => $route] + $query), $fields);
    }

    public function login(string $username, string $password): self
    {
        return $this->post('login/submit', ['username' => $username, 'password' => $password], 'login');
    }

    public function has(string $text): bool
    {
        return str_contains(html_entity_decode(strip_tags($this->body), ENT_QUOTES, 'UTF-8'), $text);
    }

    /** Teks pemberitahuan (toast/notice) pada halaman hasil. */
    public function message(): string
    {
        if (preg_match_all('/class="(?:toast__text|notice notice--danger)"[^>]*>(.*?)<\/div>/s', $this->body, $m)) {
            return trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(implode(' | ', $m[1])), ENT_QUOTES, 'UTF-8')));
        }
        return '';
    }
}

const ReportTitles = ['alternatives' => 'Data Calon Penerima Donasi', 'criteria' => 'Kriteria dan Bobot Penilaian', 'saw' => 'Hasil Perhitungan dan Pemeringkatan SAW', 'decisions' => 'Keputusan Penerima Donasi'];
$rows = [];
$results = [];
$detail = [];
function t(string $group, string $scenario, string $input, string $expected, bool $ok, string $actual): void
{
    global $rows;
    $rows[] = [$group, $scenario, $input, $expected, $actual, $ok];
    echo ($ok ? '[LULUS] ' : '[GAGAL] ') . "{$group} — {$scenario}: {$actual}\n";
}
function altId(string $code): int
{
    $s = db()->prepare('SELECT id FROM alternatives WHERE code = ?');
    $s->execute([$code]);
    return (int) $s->fetchColumn();
}
function scalar(string $sql, array $params = [])
{
    $s = db()->prepare($sql);
    $s->execute($params);
    return $s->fetchColumn();
}
function weightsPayload(array $override = []): array
{
    $out = [];
    foreach (db()->query('SELECT c.id, c.code, d.weight FROM criteria c JOIN weight_details d ON d.criterion_id = c.id JOIN weight_versions v ON v.id = d.weight_version_id AND v.is_active = 1') as $r) {
        $out["weights[{$r['id']}]"] = number_format((float) ($override[$r['code']] ?? $r['weight']), 2, ',', '');
    }
    return $out;
}
function scoresPayload(int $altId, array $override = []): array
{
    $out = ['alternative_id' => $altId];
    foreach (db()->query('SELECT id, code FROM criteria ORDER BY sort_order') as $c) {
        $cur = scalar('SELECT score FROM assessments WHERE alternative_id = ? AND criterion_id = ?', [$altId, $c['id']]);
        $val = $override[$c['code']] ?? $cur;
        if ($val !== false && $val !== null && $val !== '') {
            $out["scores[{$c['id']}]"] = $val;
        }
    }
    return $out;
}
function ranking(Client $c): array
{
    $c->get('assessments/export', ['type' => 'ranking']);
    $lines = array_map(fn ($l) => str_getcsv($l, ',', '"', ''), array_filter(explode("\n", trim(preg_replace('/^\xEF\xBB\xBF/', '', $c->body)))));
    array_shift($lines);
    return $lines;
}

$pw = ['admin' => 'Cagar#Admin2026', 'penilai' => 'Cagar#Penilai2026', 'pengurus' => 'Cagar#Pengurus2026'];
$anon = new Client($base);
$penilai = new Client($base);
$admin = new Client($base);
$pengurus = new Client($base);

// ---------------------------------------------------------------- Autentikasi
$anon->get('dashboard');
t('Login', 'Akses halaman tanpa sesi', 'Buka dashboard tanpa masuk', 'Dialihkan ke halaman masuk',
    $anon->has('Gunakan akun yang diberikan administrator'), $anon->has('Gunakan akun') ? 'Halaman masuk ditampilkan' : "HTTP {$anon->status}");

$anon->login('penilai', 'salah-sandi-123');
t('Login', 'Login tidak valid', 'penilai / kata sandi salah', 'Ditolak dengan pesan galat',
    $anon->has('Nama pengguna atau kata sandi tidak sesuai'), $anon->message() ?: 'tanpa pesan');

$anon->login('', '');
t('Login', 'Isian kosong', 'Nama pengguna dan kata sandi kosong', 'Pesan validasi tiap isian',
    $anon->has('Nama pengguna wajib diisi') && $anon->has('Kata sandi wajib diisi'), $anon->has('wajib diisi') ? 'Pesan "wajib diisi" tampil di kedua isian' : 'tanpa pesan');

$penilai->login('penilai', $pw['penilai']);
t('Login', 'Login valid (Petugas Penilai)', 'penilai / kata sandi awal', 'Masuk ke dashboard',
    $penilai->has('Ringkasan seleksi'), $penilai->has('Ringkasan seleksi') ? 'Dashboard ditampilkan' : "HTTP {$penilai->status}");
$admin->login('admin', $pw['admin']);
$pengurus->login('pengurus', $pw['pengurus']);
t('Login', 'Login valid (Administrator dan Pengurus)', 'admin, pengurus', 'Keduanya masuk ke dashboard',
    $admin->has('Ringkasan seleksi') && $pengurus->has('Ringkasan seleksi'), 'Dashboard ditampilkan untuk kedua akun');

for ($i = 0; $i < 6; $i++) {
    $anon->login('akun.uji.batas', 'tidak-ada-akun-ini');
}
t('Login', 'Pembatasan percobaan login', '6 kali gagal berturut-turut', 'Percobaan ke-6 dikunci sementara',
    $anon->has('Terlalu banyak percobaan masuk'), $anon->message());

$penilai->post('alternatives/store', ['code' => 'CP999', 'name' => 'Tanpa token', 'need_type' => 'Uji', 'batch_id' => 1, 'registered_at' => date('Y-m-d')], 'dashboard', [], false);
t('Keamanan', 'Proteksi CSRF', 'POST tanpa token _csrf', 'Ditolak (HTTP 419), data tidak tersimpan',
    $penilai->status === 419 && altId('CP999') === 0, "HTTP {$penilai->status}; CP999 " . (altId('CP999') ? 'tersimpan' : 'tidak tersimpan'));

foreach (['/database/cagar_foundation.sqlite3', '/../database/cagar_foundation.sqlite3', '/index.php/../../database/cagar_foundation.sqlite3'] as $path) {
    $anon->raw($path);
    $leak = str_starts_with($anon->body, 'SQLite format 3');
    $results[] = !$leak;
    $detail[] = "{$path} → HTTP {$anon->status}";
}
t('Keamanan', 'Berkas database tidak dapat diunduh', 'Permintaan langsung ke berkas .sqlite3', 'Isi database tidak pernah dikirim',
    !in_array(false, $results, true), implode('; ', $detail));

// ---------------------------------------------------------------- Pembatasan peran
$penilai->post('criteria/weights', weightsPayload() + ['label' => 'x', 'note' => 'x'], 'criteria');
$s1 = $penilai->status;
$penilai->post('assessments/decide', ['alternative_id' => 1, 'status' => 'disetujui'], 'assessments');
$s2 = $penilai->status;
$pengurus->post('assessments/save', scoresPayload(1), 'assessments');
$s3 = $pengurus->status;
$pengurus->get('settings');
$s4 = $pengurus->status;
$pengurus->get('alternatives/create');
$s5 = $pengurus->status;
$admin->post('assessments/run', [], 'assessments');
$s6 = $admin->status;
t('Hak akses', 'Pembatasan peran di backend', 'Penilai ubah bobot & memutuskan; Pengurus isi skor, buka pengaturan & tambah data; Admin jalankan SAW',
    'Seluruhnya ditolak HTTP 403', [$s1, $s2, $s3, $s4, $s5, $s6] === [403, 403, 403, 403, 403, 403], 'HTTP ' . implode(', ', [$s1, $s2, $s3, $s4, $s5, $s6]));
t('Hak akses', 'Penolakan tercatat pada log audit', 'Lihat activity_logs', 'Ada catatan akses_ditolak',
    (int) scalar("SELECT COUNT(*) FROM activity_logs WHERE action = 'akses_ditolak'") >= 6, scalar("SELECT COUNT(*) FROM activity_logs WHERE action = 'akses_ditolak'") . ' catatan');

// ---------------------------------------------------------------- Perhitungan awal & benchmark
$penilai->post('assessments/run', [], 'assessments', ['batch' => 1]);
$rank = ranking($penilai);
$top = array_map(fn ($r) => "{$r[0]}.{$r[1]}=" . number_format((float) $r[3], 6), array_slice($rank, 0, 10));
$expected = ['1.CP017=0.920000', '2.CP004=0.910000', '3.CP007=0.906000', '4.CP029=0.900000', '5.CP096=0.866000',
    '6.CP042=0.862000', '7.CP045=0.860000', '7.CP063=0.860000', '9.CP036=0.856000', '10.CP100=0.850000'];
t('SAW', 'Perhitungan dan pemeringkatan 100 alternatif', 'Jalankan perhitungan pada BATCH-2026-01', 'Sepuluh besar sama dengan benchmark penelitian',
    $top === $expected && count($rank) === 100, count($rank) . ' alternatif; ' . implode(' ', $top));
t('SAW', 'Peringkat seri', 'CP045 dan CP063 (V = 0,860000)', 'Keduanya peringkat 7; berikutnya peringkat 9',
    $rank[6][0] === '7' && $rank[7][0] === '7' && $rank[8][0] === '9', "{$rank[6][1]}→{$rank[6][0]}, {$rank[7][1]}→{$rank[7][0]}, {$rank[8][1]}→{$rank[8][0]}");

$penilai->get('assessments/export', ['type' => 'normalization']);
$norm = [];
foreach (array_slice(explode("\n", trim($penilai->body)), 1) as $l) {
    $c = str_getcsv($l, ',', '"', '');
    $norm[$c[0]] = $c;
}
t('SAW', 'Normalisasi benefit', 'CP001: C1 = 2, max C1 = 5', 'r = 2/5 = 0,4000',
    abs((float) $norm['CP001'][1] - 0.4) < 1e-9, 'r(CP001,C1) = ' . number_format((float) $norm['CP001'][1], 4));
t('SAW', 'Normalisasi cost', 'CP036: C7 = 5, min C7 = 1', 'r = 1/5 = 0,2000',
    abs((float) $norm['CP036'][7] - 0.2) < 1e-9, 'r(CP036,C7) = ' . number_format((float) $norm['CP036'][7], 4));
$penilai->get('assessments/export', ['type' => 'weighted']);
$cp001 = null;
foreach (explode("\n", trim($penilai->body)) as $l) {
    if (str_starts_with($l, 'CP001,')) {
        $cp001 = str_getcsv($l, ',', '"', '');
    }
}
t('SAW', 'Nilai preferensi', 'CP001 (Tabel 3.6)', 'V = 0,592000', abs((float) end($cp001) - 0.592) < 1e-9, 'V(CP001) = ' . number_format((float) end($cp001), 6));

// ---------------------------------------------------------------- Data calon penerima
$today = date('Y-m-d');
$penilai->post('alternatives/store', ['code' => 'CP101', 'name' => 'Calon Penerima 101', 'need_type' => 'Paket barang kebutuhan pokok', 'batch_id' => 1, 'registered_at' => $today], 'alternatives/create');
t('Data calon', 'Tambah alternatif', 'CP101, isian lengkap', 'Tersimpan dengan status menunggu verifikasi',
    altId('CP101') > 0 && scalar("SELECT eligibility_status FROM alternatives WHERE code = 'CP101'") === 'menunggu', $penilai->message());
$penilai->post('alternatives/store', ['code' => 'CP101', 'name' => 'Duplikat', 'need_type' => 'Paket barang', 'batch_id' => 1, 'registered_at' => $today], 'alternatives/create');
t('Data calon', 'Kode duplikat', 'Tambah lagi dengan kode CP101', 'Ditolak, pesan kode sudah digunakan',
    $penilai->has('Kode alternatif sudah digunakan') && (int) scalar("SELECT COUNT(*) FROM alternatives WHERE code = 'CP101'") === 1, $penilai->has('Kode alternatif sudah digunakan') ? 'Pesan "Kode alternatif sudah digunakan"' : 'tanpa pesan');
$penilai->post('alternatives/store', ['code' => 'CP102', 'name' => '', 'need_type' => '', 'batch_id' => 99, 'registered_at' => '2026-13-40'], 'alternatives/create');
t('Data calon', 'Validasi isian', 'Identitas kosong, batch tidak ada, tanggal 2026-13-40', 'Ditolak dengan pesan pada tiap isian',
    altId('CP102') === 0 && $penilai->has('Tanggal pendataan tidak valid') && $penilai->has('Pilih batch donasi'), 'CP102 tidak tersimpan; pesan validasi tampil');
$penilai->post('alternatives/store', ['code' => 'CP103', 'name' => '<script>alert(1)</script>', 'need_type' => 'Paket barang kebutuhan pokok', 'batch_id' => 1, 'registered_at' => $today], 'alternatives/create');
$penilai->get('alternatives', ['q' => 'CP103']);
t('Keamanan', 'Pencegahan XSS', 'Identitas berisi <script>alert(1)</script>', 'Ditampilkan sebagai teks, tidak dieksekusi',
    str_contains($penilai->body, '&lt;script&gt;alert(1)&lt;/script&gt;') && !str_contains($penilai->body, '<script>alert(1)</script>'), 'Keluaran di-escape menjadi &lt;script&gt;…');
$id101 = altId('CP101');
$penilai->post('alternatives/update', ['code' => 'CP101', 'name' => 'Calon Penerima 101 (diperbarui)', 'need_type' => 'Paket barang kebutuhan pokok', 'batch_id' => 1, 'registered_at' => $today], 'alternatives', ['id' => $id101]);
t('Data calon', 'Edit alternatif', 'Ubah identitas CP101', 'Perubahan tersimpan',
    scalar("SELECT name FROM alternatives WHERE code = 'CP101'") === 'Calon Penerima 101 (diperbarui)', $penilai->message());

$penilai->get('alternatives', ['q' => 'CP09']);
$n = preg_match('/dari (\d+) data/', $penilai->body, $m) ? (int) $m[1] : -1;
t('Data calon', 'Pencarian', 'Kata kunci "CP09"', '10 data (CP090–CP099)', $n === 10, "{$n} data ditemukan");
$penilai->get('alternatives', ['status' => 'menunggu']);
$n = preg_match('/dari (\d+) data/', $penilai->body, $m) ? (int) $m[1] : -1;
t('Data calon', 'Filter status', 'Status = menunggu verifikasi', '2 data (CP101, CP103)', $n === 2 && $penilai->has('CP101') && $penilai->has('CP103'), "{$n} data ditemukan");
$penilai->get('alternatives', ['page' => 2]);
t('Data calon', 'Pagination', 'Halaman 2 (20 data per halaman)', 'Menampilkan data ke-21 sampai ke-40', $penilai->has('Menampilkan 21–40 dari 102 data') && $penilai->has('CP021') && !$penilai->has('CP020'), $penilai->has('Menampilkan 21–40 dari 102 data') ? 'Menampilkan 21–40 dari 102 data' : 'rentang tidak sesuai');
$penilai->get('alternatives', ['sort' => 'code', 'dir' => 'desc']);
t('Data calon', 'Sorting', 'Urutkan kode menurun', 'CP103 berada di baris pertama', strpos($penilai->body, 'CP103') < strpos($penilai->body, 'CP100'), 'CP103 tampil sebelum CP100');

// ---------------------------------------------------------------- Impor / ekspor CSV
$tmp = sys_get_temp_dir();
file_put_contents("{$tmp}/impor-valid.csv", "kode,identitas,jenis_kebutuhan,kode_batch,tanggal_pendataan,c1,c2,c3,c4,c5,c6,c7,c8\nCP201,Calon Penerima 201,Paket barang kebutuhan pokok,BATCH-2026-01,{$today},4,3,3,4,4,4,2,3\nCP202,Calon Penerima 202,Paket barang kebutuhan pokok,BATCH-2026-01,{$today},,,,,,,,\n");
$penilai->post('alternatives/import', ['csv' => new CURLFile("{$tmp}/impor-valid.csv", 'text/csv', 'impor-valid.csv')], 'alternatives');
t('Impor CSV', 'Berkas valid', '2 baris; CP201 dengan 8 skor, CP202 tanpa skor', 'Keduanya tersimpan; 8 skor CP201 tersimpan',
    altId('CP201') > 0 && altId('CP202') > 0 && (int) scalar('SELECT COUNT(*) FROM assessments WHERE alternative_id = ?', [altId('CP201')]) === 8, $penilai->message());
file_put_contents("{$tmp}/impor-galat.csv", "kode,identitas,jenis_kebutuhan,kode_batch,tanggal_pendataan,c1,c2,c3,c4,c5,c6,c7,c8\nCP203,Calon Penerima 203,Paket barang kebutuhan pokok,BATCH-2026-01,{$today},4,3,3,4,4,4,2,3\nCP204,Calon Penerima 204,Paket barang kebutuhan pokok,BATCH-2026-01,{$today},9,3,3,4,4,4,2,3\nCP001,Duplikat,Paket,BATCH-TIDAK-ADA,{$today},,,,,,,,\n");
$penilai->post('alternatives/import', ['csv' => new CURLFile("{$tmp}/impor-galat.csv", 'text/csv', 'impor-galat.csv')], 'alternatives');
t('Impor CSV', 'Berkas memuat baris keliru', 'Skor 9, kode duplikat CP001, batch tidak dikenal', 'Seluruh impor dibatalkan; CP203 pun tidak tersimpan',
    altId('CP203') === 0 && altId('CP204') === 0 && $penilai->has('skor C1 harus bilangan bulat 1–5') && $penilai->has('Kode alternatif sudah digunakan'), 'Impor dibatalkan; daftar galat per baris ditampilkan');
file_put_contents("{$tmp}/bukan-csv.txt", "<?php echo 1;");
$penilai->post('alternatives/import', ['csv' => new CURLFile("{$tmp}/bukan-csv.txt", 'text/plain', 'bukan-csv.php')], 'alternatives');
t('Impor CSV', 'Validasi jenis berkas', 'Berkas berekstensi .php', 'Ditolak', $penilai->has('Berkas harus berekstensi .csv'), $penilai->has('Berkas harus berekstensi .csv') ? 'Pesan "Berkas harus berekstensi .csv"' : 'tanpa pesan');
$penilai->get('alternatives/export');
$lines = count(array_filter(explode("\n", trim($penilai->body))));
t('Ekspor CSV', 'Ekspor data calon penerima', 'Tanpa filter', 'Berkas CSV berisi judul + 104 baris', str_contains($penilai->contentType, 'text/csv') && $lines === 105, "{$penilai->contentType}; {$lines} baris");

// ---------------------------------------------------------------- Penilaian
$penilai->post('assessments/save', scoresPayload($id101, ['C1' => 6, 'C2' => 3, 'C3' => 3, 'C4' => 3, 'C5' => 3, 'C6' => 3, 'C7' => 3, 'C8' => 3]), 'assessments', ['batch' => 1]);
t('Penilaian', 'Validasi rentang skor', 'CP101: C1 = 6', 'Ditolak; tidak ada skor tersimpan',
    $penilai->has('Skor C1 harus bilangan bulat 1–5') && (int) scalar('SELECT COUNT(*) FROM assessments WHERE alternative_id = ?', [$id101]) === 0, $penilai->message());
$penilai->post('assessments/save', scoresPayload($id101, ['C1' => 4, 'C2' => 3, 'C3' => 3]), 'assessments');
t('Penilaian', 'Validasi kelengkapan', 'CP101: hanya C1–C3 diisi', 'Ditolak; skor belum lengkap',
    $penilai->has('Skor C4 belum diisi') && (int) scalar('SELECT COUNT(*) FROM assessments WHERE alternative_id = ?', [$id101]) === 0, $penilai->message());
$penilai->post('assessments/save', scoresPayload($id101, ['C1' => 5, 'C2' => 4, 'C3' => 5, 'C4' => 5, 'C5' => 3, 'C6' => 5, 'C7' => 1, 'C8' => 5]), 'assessments');
t('Penilaian', 'Simpan penilaian', 'CP101: skor sama dengan CP017', '8 skor tersimpan', (int) scalar('SELECT COUNT(*) FROM assessments WHERE alternative_id = ?', [$id101]) === 8, $penilai->message());
$penilai->post('alternatives/verify', ['id' => $id101, 'eligibility_status' => 'tidak_layak', 'verification_note' => '', 'back' => 'assessments'], 'assessments');
t('Penilaian', 'Verifikasi tanpa keterangan', 'CP101 → tidak layak, keterangan kosong', 'Ditolak', scalar("SELECT eligibility_status FROM alternatives WHERE code = 'CP101'") === 'menunggu', $penilai->message());
$penilai->post('alternatives/verify', ['id' => $id101, 'eligibility_status' => 'layak', 'verification_note' => 'Berkas lengkap', 'back' => 'assessments'], 'assessments');
t('Penilaian', 'Verifikasi kelayakan', 'CP101 → layak', 'Status berubah menjadi layak', scalar("SELECT eligibility_status FROM alternatives WHERE code = 'CP101'") === 'layak', $penilai->message());

$penilai->get('assessments', ['step' => 5]);
t('SAW', 'Deteksi data berubah', 'Buka pemeringkatan setelah CP101 menjadi layak', 'Peringatan data berubah sejak perhitungan terakhir', $penilai->has('Data berubah sejak perhitungan terakhir'), $penilai->has('Data berubah sejak perhitungan terakhir') ? 'Peringatan ditampilkan' : 'tanpa peringatan');
$penilai->post('assessments/run', [], 'assessments');
$rank = ranking($penilai);
t('SAW', 'Perubahan himpunan alternatif', 'Hitung ulang dengan CP101 (skor = CP017)', '101 alternatif; CP017 dan CP101 seri di peringkat 1, CP004 peringkat 3',
    count($rank) === 101 && $rank[0][0] === '1' && $rank[1][0] === '1' && $rank[2][1] === 'CP004' && $rank[2][0] === '3',
    count($rank) . " alternatif; {$rank[0][1]}→{$rank[0][0]}, {$rank[1][1]}→{$rank[1][0]}, {$rank[2][1]}→{$rank[2][0]}");

$id001 = altId('CP001');
$penilai->post('assessments/save', scoresPayload($id001, ['C4' => 5]), 'assessments');
$penilai->post('assessments/run', [], 'assessments');
$v = (float) scalar('SELECT p.preference_value FROM preference_results p JOIN calculation_runs r ON r.id = p.run_id AND r.is_latest = 1 AND r.batch_id = 1 WHERE p.alternative_id = ?', [$id001]);
t('SAW', 'Perubahan skor', 'CP001: C4 dari 3 menjadi 5, hitung ulang', 'V naik dari 0,592000 menjadi 0,672000; koreksi tercatat',
    abs($v - 0.672) < 1e-9 && (int) scalar("SELECT COUNT(*) FROM activity_logs WHERE action = 'penilaian_koreksi' AND entity_id = ?", [$id001]) === 1, 'V(CP001) = ' . number_format($v, 6) . '; 1 catatan koreksi');
$penilai->post('assessments/save', scoresPayload($id001, ['C4' => 3]), 'assessments');

// ---------------------------------------------------------------- Bobot
$admin->post('criteria/weights', weightsPayload(['C1' => 0.30]) + ['label' => 'Uji total tidak valid', 'note' => 'Pengujian'], 'criteria');
t('Bobot', 'Validasi total bobot', 'C1 diubah menjadi 0,30 (total 1,10)', 'Ditolak; versi bobot tidak bertambah',
    $admin->has('Total bobot harus 1,00') && (int) scalar('SELECT COUNT(*) FROM weight_versions') === 1, $admin->message());
$admin->post('criteria/weights', weightsPayload(['C1' => 0.10, 'C2' => 0.20]) + ['label' => 'Uji perubahan bobot', 'note' => 'Pengujian tukar bobot C1 dan C2'], 'criteria');
t('Bobot', 'Perubahan bobot', 'C1 = 0,10 dan C2 = 0,20 (total 1,00)', 'Tersimpan sebagai versi 2 dan aktif',
    (int) scalar('SELECT version_no FROM weight_versions WHERE is_active = 1') === 2, $admin->message());
$penilai->post('assessments/run', [], 'assessments');
$v = (float) scalar("SELECT p.preference_value FROM preference_results p JOIN calculation_runs r ON r.id = p.run_id AND r.is_latest = 1 AND r.batch_id = 1 JOIN alternatives a ON a.id = p.alternative_id WHERE a.code = 'CP004'");
t('Bobot', 'Hitung ulang dengan bobot baru', 'Jalankan perhitungan setelah versi 2 aktif', 'V(CP004) turun dari 0,910000 menjadi 0,850000',
    abs($v - 0.85) < 1e-9, 'V(CP004) = ' . number_format($v, 6));
$admin->post('criteria/weights', weightsPayload(['C1' => 0.20, 'C2' => 0.10]) + ['label' => 'Kembali ke bobot rancangan', 'note' => 'Mengembalikan bobot rancangan penelitian setelah pengujian'], 'criteria');

// ---------------------------------------------------------------- Batch tanpa alternatif layak
$admin->post('batches/store', ['code' => 'BATCH-UJI', 'name' => 'Batch Uji Kosong', 'donation_type' => 'Perlengkapan pendidikan', 'quota' => 5, 'period_label' => 'Uji'], 'alternatives');
$batchUji = (int) scalar("SELECT id FROM donation_batches WHERE code = 'BATCH-UJI'");
$penilai->post('assessments/run', [], 'assessments', ['batch' => $batchUji]);
t('SAW', 'Batch tanpa alternatif layak', 'Jalankan perhitungan pada BATCH-UJI (kosong)', 'Ditolak dengan pesan; tidak ada perhitungan tersimpan',
    $penilai->has('belum memiliki alternatif layak') && (int) scalar('SELECT COUNT(*) FROM calculation_runs WHERE batch_id = ?', [$batchUji]) === 0, $penilai->message());
$penilai->get('assessments', ['batch' => 1]);

// ---------------------------------------------------------------- Keputusan
$penilai->post('alternatives/archive', ['id' => $id101], 'alternatives');
t('Data calon', 'Arsipkan alternatif', 'Arsipkan CP101', 'Tidak lagi tampil di data aktif dan tidak ikut perhitungan',
    (int) scalar("SELECT is_archived FROM alternatives WHERE code = 'CP101'") === 1, $penilai->message());
$penilai->post('assessments/run', [], 'assessments');
$rank = ranking($penilai);
$top = array_map(fn ($r) => "{$r[0]}.{$r[1]}=" . number_format((float) $r[3], 6), array_slice($rank, 0, 10));
t('SAW', 'Kembali ke himpunan dan bobot awal', 'CP101 diarsipkan, bobot rancangan, hitung ulang', 'Sepuluh besar kembali sama dengan benchmark (CP201 tidak ikut karena menunggu verifikasi)',
    $top === $expected && count($rank) === 100, count($rank) . ' alternatif; ' . implode(' ', array_slice($top, 0, 4)) . ' …');

$pengurus->get('assessments', ['batch' => 1]);
$pengurus->post('assessments/quota', ['quota' => 7], 'assessments');
$rec = (int) scalar('SELECT COUNT(*) FROM preference_results p JOIN calculation_runs r ON r.id = p.run_id AND r.is_latest = 1 AND r.batch_id = 1 WHERE p.within_quota = 1');
t('Keputusan', 'Pengaturan kuota', 'Kuota = 7 (peringkat 7 seri dua alternatif)', '8 alternatif direkomendasikan; tidak ada yang otomatis disetujui',
    $rec === 8 && (int) scalar("SELECT COUNT(*) FROM donation_decisions WHERE status = 'disetujui' AND is_current = 1 AND run_id = (SELECT id FROM calculation_runs WHERE is_latest = 1 AND batch_id = 1)") === 0, "{$rec} direkomendasikan; 0 disetujui otomatis");
$id017 = altId('CP017');
$id004 = altId('CP004');
$pengurus->post('assessments/decide', ['alternative_id' => $id017, 'status' => 'disetujui', 'note' => 'Stok tersedia'], 'assessments');
$cur = fn (int $id) => scalar('SELECT status FROM donation_decisions WHERE alternative_id = ? AND is_current = 1 ORDER BY id DESC LIMIT 1', [$id]);
t('Keputusan', 'Persetujuan oleh pengurus', 'Setujui CP017', 'Status menjadi disetujui', $cur($id017) === 'disetujui', $pengurus->message());
$pengurus->post('assessments/decide', ['alternative_id' => $id004, 'status' => 'tidak_disetujui', 'note' => ''], 'assessments');
t('Keputusan', 'Penolakan tanpa keterangan', 'Tolak CP004, keterangan kosong', 'Ditolak oleh validasi', $cur($id004) === false, $pengurus->message());
$pengurus->post('assessments/decide', ['alternative_id' => $id004, 'status' => 'tidak_disetujui', 'note' => 'Sudah menerima bantuan sejenis'], 'assessments');
t('Keputusan', 'Penolakan oleh pengurus', 'Tolak CP004 dengan keterangan', 'Status menjadi tidak disetujui', $cur($id004) === 'tidak_disetujui', $pengurus->message());
$pengurus->post('assessments/decide', ['alternative_id' => $id004, 'status' => 'menunggu', 'note' => 'Koreksi: data bantuan keliru'], 'assessments');
t('Keputusan', 'Riwayat koreksi', 'Batalkan keputusan CP004', 'Keputusan lama tetap tersimpan sebagai riwayat',
    (int) scalar('SELECT COUNT(*) FROM donation_decisions WHERE alternative_id = ?', [$id004]) === 2 && $cur($id004) === 'menunggu', scalar('SELECT COUNT(*) FROM donation_decisions WHERE alternative_id = ?', [$id004]) . ' baris riwayat untuk CP004');

// ---------------------------------------------------------------- Laporan
foreach (['alternatives' => 'Kode Alternatif', 'criteria' => 'Total Bobot', 'saw' => 'Normalisasi', 'decisions' => 'Status Keputusan'] as $type => $needle) {
    $pengurus->get('reports', ['type' => $type, 'signatory' => 'Nama Uji', 'with_matrix' => 1, 'with_weighted' => 1]);
    $ok = $pengurus->status === 200 && $pengurus->has('YAYASAN CAHAYA KELUARGA FITRAH') && $pengurus->has('Jl. Dr. Ratna No. 10 B')
        && $pengurus->has($needle) && $pengurus->has('Pengurus Cagar Foundation') && $pengurus->has('(Nama Uji)') && $pengurus->has('Nomor: 001/LAP-');
    $extra = $type === 'saw' ? ($pengurus->has('Lampiran A. Matriks Keputusan') && $pengurus->has('Lampiran B. Hasil Perkalian') ? '; lampiran A dan B ada' : '; lampiran tidak ada') : '';
    $ok = $ok && ($type !== 'saw' || str_contains($extra, 'ada') && !str_contains($extra, 'tidak'));
    t('Laporan', 'Laporan ' . ReportTitles[$type], 'Buka laporan dengan nama pengurus "Nama Uji"', 'Kop surat, nomor, tabel data, dan kolom tanda tangan tampil', $ok,
        "HTTP {$pengurus->status}; kop, nomor, tabel, tanda tangan " . ($ok ? 'lengkap' : 'tidak lengkap') . $extra);
}

// ---------------------------------------------------------------- Arsip, hapus, backup, logout
$penilai->post('alternatives/delete', ['id' => altId('CP202')], 'alternatives');
t('Data calon', 'Hapus tanpa arsip', 'Hapus permanen CP202 yang masih aktif', 'Ditolak; harus diarsipkan dulu', altId('CP202') > 0, $penilai->message());
$penilai->post('alternatives/archive', ['id' => altId('CP202')], 'alternatives');
$penilai->post('alternatives/delete', ['id' => altId('CP202')], 'alternatives', ['archived' => 1]);
t('Data calon', 'Hapus permanen dari arsip', 'Arsipkan lalu hapus CP202', 'Data terhapus', altId('CP202') === 0, $penilai->message());
$penilai->post('alternatives/restore', ['id' => $id101], 'alternatives');
t('Data calon', 'Pulihkan dari arsip', 'Pulihkan CP101', 'Kembali ke data aktif', (int) scalar("SELECT is_archived FROM alternatives WHERE code = 'CP101'") === 0, $penilai->message());

$admin->post('settings/backup', [], 'settings');
$backup = glob(dirname(__DIR__) . '/storage/backups/cagar_foundation-*.sqlite3');
$last = $backup ? end($backup) : '';
$okBackup = $last !== '' && (new PDO('sqlite:' . $last))->query('PRAGMA integrity_check')->fetchColumn() === 'ok';
t('Backup', 'Buat backup database', 'Administrator menekan Buat backup', 'Berkas backup terbentuk dan lolos integrity_check', $okBackup, $last !== '' ? basename($last) . ' · integrity_check ok' : 'berkas tidak ditemukan');
$admin->get('settings/backup/download', ['file' => '../../database/cagar_foundation.sqlite3']);
t('Keamanan', 'Path traversal pada unduhan backup', 'file=../../database/cagar_foundation.sqlite3', 'Ditolak (HTTP 404)', $admin->status === 404, "HTTP {$admin->status}");

$admin->post('account/password', ['current_password' => 'keliru', 'password' => 'SandiBaru#2026', 'password_confirmation' => 'SandiBaru#2026'], 'account');
t('Akun', 'Ganti kata sandi dengan sandi lama keliru', 'Kata sandi saat ini salah', 'Ditolak', (int) scalar("SELECT must_change_password FROM users WHERE username = 'admin'") === 1 && $admin->has('Kata sandi saat ini tidak sesuai'), $admin->has('Kata sandi saat ini tidak sesuai') ? 'Pesan "Kata sandi saat ini tidak sesuai"' : 'tanpa pesan');
$admin->post('account/password', ['current_password' => $pw['admin'], 'password' => 'pendek1', 'password_confirmation' => 'pendek1'], 'account');
t('Akun', 'Aturan kata sandi', 'Kata sandi baru 7 karakter', 'Ditolak (minimal 10 karakter)', $admin->has('Kata sandi minimal 10 karakter'), $admin->has('Kata sandi minimal 10 karakter') ? 'Pesan "Kata sandi minimal 10 karakter"' : 'tanpa pesan');
$admin->post('account/password', ['current_password' => $pw['admin'], 'password' => 'SandiBaru#2026', 'password_confirmation' => 'SandiBaru#2026'], 'account');
$hash = (string) scalar("SELECT password_hash FROM users WHERE username = 'admin'");
t('Akun', 'Ganti kata sandi', 'Sandi lama benar, sandi baru memenuhi aturan', 'Tersimpan sebagai hash; penanda sandi awal hilang',
    password_verify('SandiBaru#2026', $hash) && str_starts_with($hash, '$2y$') && (int) scalar("SELECT must_change_password FROM users WHERE username = 'admin'") === 0, $admin->message() . ' Tersimpan sebagai hash bcrypt.');
$relogin = new Client($base);
$relogin->login('admin', $pw['admin']);
$old = $relogin->has('Ringkasan seleksi');
$relogin->login('admin', 'SandiBaru#2026');
t('Akun', 'Login setelah ganti kata sandi', 'Sandi lama lalu sandi baru', 'Sandi lama ditolak, sandi baru diterima', !$old && $relogin->has('Ringkasan seleksi'), 'Sandi lama ' . ($old ? 'diterima' : 'ditolak') . '; sandi baru ' . ($relogin->has('Ringkasan seleksi') ? 'diterima' : 'ditolak'));

$penilai->post('logout', [], 'dashboard');
$penilai->get('dashboard');
t('Login', 'Logout', 'Keluar lalu buka dashboard', 'Sesi berakhir; dialihkan ke halaman masuk', $penilai->has('Gunakan akun yang diberikan administrator'), 'Halaman masuk ditampilkan');

// ---------------------------------------------------------------- Integritas
$fk = db()->query('PRAGMA foreign_key_check')->fetchAll();
$ic = db()->query('PRAGMA integrity_check')->fetchColumn();
t('Database', 'Integritas setelah seluruh skenario', 'PRAGMA integrity_check dan foreign_key_check', 'ok dan tanpa pelanggaran foreign key', $ic === 'ok' && $fk === [], "integrity_check: {$ic}; pelanggaran FK: " . count($fk));

$failed = count(array_filter($rows, fn ($r) => !$r[5]));
echo "\n" . count($rows) . ' skenario, ' . (count($rows) - $failed) . " lulus, {$failed} gagal.\n";

if ($write) {
    $md = "# Pengujian Black-Box\n\nDijalankan: " . date('Y-m-d H:i:s') . ' · PHP ' . PHP_VERSION . " · server bawaan PHP\n\n"
        . "Perintah: `php tests/BlackBoxTest.php {$base} --write` terhadap salinan database (variabel `CAGAR_DB`).\n"
        . "Kolom *Hasil aktual* ditulis otomatis oleh skrip dari respons aplikasi, bukan diisi manual.\n\n"
        . "| No | Modul | Skenario | Input | Hasil yang diharapkan | Hasil aktual | Status |\n|---:|---|---|---|---|---|---|\n";
    foreach ($rows as $i => $r) {
        $cell = fn ($s) => str_replace(['|', "\n"], ['/', ' '], $s);
        $md .= '| ' . ($i + 1) . " | {$r[0]} | {$cell($r[1])} | {$cell($r[2])} | {$cell($r[3])} | {$cell($r[4])} | " . ($r[5] ? 'Lulus' : 'Gagal') . " |\n";
    }
    $md .= "\nRingkasan: " . count($rows) . ' skenario, ' . (count($rows) - $failed) . " lulus, {$failed} gagal.\n";
    file_put_contents(dirname(__DIR__) . '/documentation/testing/black-box-testing.md', $md);
}
exit($failed > 0 ? 1 : 0);
