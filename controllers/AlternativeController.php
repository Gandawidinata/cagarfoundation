<?php
final class AlternativeController
{
    private const CSV_HEADER = ['kode', 'identitas', 'jenis_kebutuhan', 'kode_batch', 'tanggal_pendataan',
        'c1', 'c2', 'c3', 'c4', 'c5', 'c6', 'c7', 'c8'];

    private function filters(): array
    {
        return [
            'q' => mb_substr((string) input('q'), 0, 60),
            'batch' => (int) input('batch_id', 0),
            'status' => (string) input('status'),
            'archived' => input('archived') === '1',
            'sort' => (string) input('sort', 'code'),
            'dir' => (string) input('dir', 'asc'),
            'page' => (int) input('page', 1),
        ];
    }

    public function index(): void
    {
        Auth::authorize('alternatives.view');
        $filters = $this->filters();
        $result = Alternative::search($filters, (int) config('per_page'));
        view('alternatives/index', [
            'title' => 'Data Calon Penerima',
            'filters' => $filters,
            'rows' => $result['rows'],
            'pager' => $result['pager'],
            'batches' => Batch::all(),
            'counts' => Alternative::counts(),
            'criteriaCount' => count(Criterion::all()),
            'importErrors' => $_SESSION['_import_errors'] ?? [],
        ] + $this->forgetImportErrors());
    }

    private function forgetImportErrors(): array
    {
        unset($_SESSION['_import_errors']);
        return [];
    }

    public function create(): void
    {
        Auth::authorize('alternatives.manage');
        view('alternatives/form', [
            'title' => 'Tambah Calon Penerima',
            'alternative' => null,
            'batches' => Batch::all(),
            'nextCode' => Alternative::nextCode(),
            'defaultBatch' => Batch::current(),
        ]);
    }

    private function formData(): array
    {
        return [
            'code' => strtoupper((string) input('code')),
            'name' => (string) input('name'),
            'need_type' => (string) input('need_type'),
            'batch_id' => (int) input('batch_id', 0),
            'registered_at' => (string) input('registered_at'),
        ];
    }

    public function store(): void
    {
        Auth::authorize('alternatives.manage');
        $data = $this->formData();
        $errors = Alternative::validate($data);
        if ($errors !== []) {
            keep_old($data, $errors);
            flash('error', 'Data belum dapat disimpan. Periksa isian yang ditandai.');
            redirect('alternatives/create');
        }
        $id = Alternative::create($data);
        ActivityLog::record('alternatif_tambah', 'alternative', $id, "Menambahkan calon penerima {$data['code']}.");
        flash('success', "Calon penerima {$data['code']} ditambahkan dengan status menunggu verifikasi.");
        redirect('alternatives/show', ['id' => $id]);
    }

    private function findOrFail(): array
    {
        $alternative = Alternative::find((int) input('id', 0));
        if (!$alternative) {
            abort(404, 'Data calon penerima tidak ditemukan.');
        }
        return $alternative;
    }

    public function show(): void
    {
        Auth::authorize('alternatives.view');
        $alternative = $this->findOrFail();
        view('alternatives/show', [
            'title' => 'Detail ' . $alternative['code'],
            'alternative' => $alternative,
            'scores' => Alternative::scores((int) $alternative['id']),
            'history' => ActivityLog::forEntity('alternative', (int) $alternative['id']),
        ]);
    }

    public function edit(): void
    {
        Auth::authorize('alternatives.manage');
        view('alternatives/form', [
            'title' => 'Ubah Calon Penerima',
            'alternative' => $this->findOrFail(),
            'batches' => Batch::all(),
            'nextCode' => '',
            'defaultBatch' => null,
        ]);
    }

    public function update(): void
    {
        Auth::authorize('alternatives.manage');
        $alternative = $this->findOrFail();
        $data = $this->formData();
        $errors = Alternative::validate($data, (int) $alternative['id']);
        if ($errors !== []) {
            keep_old($data, $errors);
            flash('error', 'Perubahan belum dapat disimpan. Periksa isian yang ditandai.');
            redirect('alternatives/edit', ['id' => $alternative['id']]);
        }
        Alternative::update((int) $alternative['id'], $data);
        ActivityLog::record('alternatif_ubah', 'alternative', (int) $alternative['id'], "Mengubah data {$data['code']}.");
        flash('success', "Data {$data['code']} diperbarui.");
        redirect('alternatives/show', ['id' => $alternative['id']]);
    }

    public function archive(): void
    {
        Auth::authorize('alternatives.manage');
        $alternative = $this->findOrFail();
        Alternative::setArchived((int) $alternative['id'], true);
        ActivityLog::record('alternatif_arsip', 'alternative', (int) $alternative['id'], "Mengarsipkan {$alternative['code']}.");
        flash('success', "{$alternative['code']} diarsipkan dan tidak lagi ikut perhitungan.");
        redirect('alternatives');
    }

    public function restore(): void
    {
        Auth::authorize('alternatives.manage');
        $alternative = $this->findOrFail();
        Alternative::setArchived((int) $alternative['id'], false);
        ActivityLog::record('alternatif_pulihkan', 'alternative', (int) $alternative['id'], "Memulihkan {$alternative['code']} dari arsip.");
        flash('success', "{$alternative['code']} dipulihkan dari arsip.");
        redirect('alternatives', ['archived' => 1]);
    }

    /** Hapus permanen hanya untuk data yang sudah diarsipkan. */
    public function destroy(): void
    {
        Auth::authorize('alternatives.manage');
        $alternative = $this->findOrFail();
        if (!(int) $alternative['is_archived']) {
            flash('error', 'Arsipkan data terlebih dahulu sebelum menghapus permanen.');
            redirect('alternatives');
        }
        Alternative::delete((int) $alternative['id']);
        ActivityLog::record('alternatif_hapus', 'alternative', null, "Menghapus permanen {$alternative['code']} beserta skor penilaiannya.");
        flash('success', "{$alternative['code']} dihapus permanen.");
        redirect('alternatives', ['archived' => 1]);
    }

    public function verify(): void
    {
        Auth::authorize('alternatives.verify');
        $alternative = $this->findOrFail();
        $status = (string) input('eligibility_status');
        $note = mb_substr((string) input('verification_note'), 0, 300);
        $back = input('back') === 'assessments' ? ['assessments', ['step' => 1]] : ['alternatives/show', ['id' => $alternative['id']]];
        if (!isset(ELIGIBILITY_LABELS[$status])) {
            flash('error', 'Status kelayakan tidak dikenal.');
            redirect(...$back);
        }
        if ($status === 'tidak_layak' && $note === '') {
            flash('error', 'Keterangan verifikasi wajib diisi untuk status tidak layak.');
            redirect(...$back);
        }
        Alternative::verify((int) $alternative['id'], $status, $note, (int) Auth::id());
        ActivityLog::record('verifikasi', 'alternative', (int) $alternative['id'],
            "Verifikasi kelayakan {$alternative['code']}: " . ELIGIBILITY_LABELS[$status] . '.');
        flash('success', "Status kelayakan {$alternative['code']}: " . ELIGIBILITY_LABELS[$status] . '.');
        redirect(...$back);
    }

    public function storeBatch(): void
    {
        Auth::authorize('alternatives.manage');
        $data = [
            'code' => strtoupper((string) input('code')), 'name' => (string) input('name'),
            'donation_type' => (string) input('donation_type'), 'quota' => (string) input('quota', '0'),
            'period_label' => (string) input('period_label'), 'notes' => mb_substr((string) input('notes'), 0, 300),
        ];
        $errors = Batch::validate($data);
        if ($errors !== []) {
            flash('error', 'Batch belum dapat disimpan: ' . implode(' ', $errors));
            redirect('alternatives');
        }
        $id = Batch::create($data);
        ActivityLog::record('batch_tambah', 'batch', $id, "Menambahkan batch {$data['code']}.");
        flash('success', "Batch {$data['code']} ditambahkan.");
        redirect('alternatives', ['batch_id' => $id]);
    }

    public function export(): void
    {
        Auth::authorize('alternatives.view');
        $filters = $this->filters();
        $rows = Alternative::search($filters)['rows'];
        $scores = [];
        foreach (db()->query('SELECT s.alternative_id, c.code, s.score FROM assessments s JOIN criteria c ON c.id = s.criterion_id') as $s) {
            $scores[(int) $s['alternative_id']][strtolower($s['code'])] = $s['score'];
        }
        ActivityLog::record('alternatif_ekspor', 'alternative', null, 'Mengekspor ' . count($rows) . ' data calon penerima ke CSV.');
        send_csv('calon-penerima-' . date('Ymd-His') . '.csv',
            array_merge(self::CSV_HEADER, ['status_kelayakan', 'keterangan_verifikasi']),
            (function () use ($rows, $scores) {
                foreach ($rows as $r) {
                    $line = [$r['code'], $r['name'], $r['need_type'], $r['batch_code'], $r['registered_at']];
                    foreach (['c1', 'c2', 'c3', 'c4', 'c5', 'c6', 'c7', 'c8'] as $c) {
                        $line[] = $scores[(int) $r['id']][$c] ?? '';
                    }
                    $line[] = ELIGIBILITY_LABELS[$r['eligibility_status']];
                    $line[] = $r['verification_note'];
                    yield $line;
                }
            })());
    }

    public function template(): void
    {
        Auth::authorize('alternatives.manage');
        $batch = Batch::current();
        send_csv('templat-impor-calon-penerima.csv', self::CSV_HEADER, [
            [Alternative::nextCode(), 'Calon Penerima ' . substr(Alternative::nextCode(), 2), $batch['donation_type'] ?? '',
                $batch['code'] ?? '', date('Y-m-d'), '', '', '', '', '', '', '', ''],
        ]);
    }

    /** Impor CSV: seluruh baris divalidasi dulu; bila ada satu galat, tidak ada yang disimpan. */
    public function import(): void
    {
        Auth::authorize('alternatives.manage');
        $file = $_FILES['csv'] ?? null;
        $fail = function (array $messages): never {
            $_SESSION['_import_errors'] = array_slice($messages, 0, 30);
            flash('error', 'Impor dibatalkan. Tidak ada data yang disimpan.');
            redirect('alternatives');
        };

        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            $fail(['Berkas CSV belum dipilih atau gagal diunggah.']);
        }
        if (strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'csv') {
            $fail(['Berkas harus berekstensi .csv.']);
        }
        if ($file['size'] <= 0 || $file['size'] > (int) config('csv_max_bytes')) {
            $fail(['Ukuran berkas harus lebih dari 0 dan paling besar 1 MB.']);
        }
        $content = file_get_contents($file['tmp_name']);
        if ($content === false || str_contains($content, "\0") || !mb_check_encoding($content, 'UTF-8')) {
            $fail(['Isi berkas bukan teks CSV berenkode UTF-8.']);
        }
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $lines = preg_split('/\r\n|\n|\r/', trim($content));
        $delimiter = substr_count($lines[0], ';') > substr_count($lines[0], ',') ? ';' : ',';
        $header = array_map(fn ($h) => strtolower(trim($h)), str_getcsv($lines[0], $delimiter, '"', ''));
        if (array_slice($header, 0, 5) !== array_slice(self::CSV_HEADER, 0, 5)) {
            $fail(['Baris judul tidak sesuai templat. Kolom wajib: ' . implode(', ', array_slice(self::CSV_HEADER, 0, 5)) . '.']);
        }
        $hasScores = count($header) >= 13 && array_slice($header, 5, 8) === array_slice(self::CSV_HEADER, 5, 8);
        if (count($lines) - 1 > (int) config('csv_max_rows')) {
            $fail(['Jumlah baris melebihi batas ' . config('csv_max_rows') . ' baris.']);
        }
        if (count($lines) < 2) {
            $fail(['Berkas tidak memuat baris data.']);
        }

        $criteriaIds = array_column(Criterion::all(), 'id');
        $errors = [];
        $records = [];
        $seen = [];
        foreach (array_slice($lines, 1) as $i => $line) {
            $no = $i + 2;
            if (trim($line) === '') {
                continue;
            }
            $cols = array_map('trim', str_getcsv($line, $delimiter, '"', ''));
            if (count($cols) < 5) {
                $errors[] = "Baris {$no}: jumlah kolom kurang.";
                continue;
            }
            $batch = Batch::findByCode($cols[3]);
            $data = [
                'code' => strtoupper($cols[0]), 'name' => $cols[1], 'need_type' => $cols[2],
                'batch_id' => $batch['id'] ?? 0, 'registered_at' => $cols[4],
            ];
            foreach (Alternative::validate($data) as $message) {
                $errors[] = "Baris {$no} ({$data['code']}): {$message}";
            }
            if (isset($seen[$data['code']])) {
                $errors[] = "Baris {$no}: kode {$data['code']} ganda di dalam berkas.";
            }
            $seen[$data['code']] = true;

            $scores = [];
            if ($hasScores) {
                $raw = array_slice(array_pad($cols, 13, ''), 5, 8);
                $filled = array_filter($raw, fn ($v) => $v !== '');
                if ($filled !== [] && count($filled) < 8) {
                    $errors[] = "Baris {$no} ({$data['code']}): skor harus diisi lengkap C1–C8 atau dikosongkan seluruhnya.";
                }
                foreach ($filled as $k => $v) {
                    if (!ctype_digit($v) || (int) $v < 1 || (int) $v > 5) {
                        $errors[] = "Baris {$no} ({$data['code']}): skor C" . ($k + 1) . ' harus bilangan bulat 1–5.';
                    } else {
                        $scores[$criteriaIds[$k]] = (int) $v;
                    }
                }
            }
            $records[] = [$data, $scores];
        }
        if ($errors !== []) {
            $fail($errors);
        }
        if ($records === []) {
            $fail(['Berkas tidak memuat baris data.']);
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $insertScore = $pdo->prepare(
                'INSERT INTO assessments (batch_id, alternative_id, criterion_id, score, assessed_by) VALUES (?, ?, ?, ?, ?)'
            );
            foreach ($records as [$data, $scores]) {
                $id = Alternative::create($data);
                foreach ($scores as $criterionId => $score) {
                    $insertScore->execute([$data['batch_id'], $id, $criterionId, $score, Auth::id()]);
                }
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            app_log('Impor CSV gagal: ' . $e->getMessage());
            $fail(['Terjadi gangguan saat menyimpan. Tidak ada data yang disimpan.']);
        }
        ActivityLog::record('alternatif_impor', 'alternative', null, 'Mengimpor ' . count($records) . ' calon penerima dari CSV.');
        flash('success', count($records) . ' calon penerima diimpor dengan status menunggu verifikasi.');
        redirect('alternatives', ['status' => 'menunggu']);
    }
}
