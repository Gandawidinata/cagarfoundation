<?php
final class AssessmentController
{
    public const STEPS = [
        1 => ['Penilaian', 'Penilaian Alternatif'],
        2 => ['Matriks', 'Matriks Keputusan'],
        3 => ['Normalisasi', 'Normalisasi Matriks'],
        4 => ['Preferensi', 'Nilai Preferensi'],
        5 => ['Peringkat', 'Pemeringkatan'],
        6 => ['Keputusan', 'Keputusan Penerima'],
    ];

    private SelectionService $service;

    public function __construct()
    {
        $this->service = new SelectionService();
    }

    private function batchOrFail(): array
    {
        $batch = Batch::current();
        if (!$batch) {
            abort(404, 'Belum ada batch donasi. Tambahkan batch melalui menu Data Calon Penerima.');
        }
        return $batch;
    }

    public function index(): void
    {
        Auth::authorize('assessment.view');
        $batch = $this->batchOrFail();
        $step = (int) input('step', 1);
        $step = isset(self::STEPS[$step]) ? $step : 1;

        $preview = $this->service->preview($batch);
        $run = $this->service->latestRun((int) $batch['id']);
        $data = [
            'title' => 'Penilaian dan Seleksi SAW',
            'step' => $step,
            'steps' => self::STEPS,
            'batch' => $batch,
            'batches' => Batch::all(),
            'preview' => $preview,
            'criteria' => $preview['data']['criteria'],
            'run' => $run,
            'stale' => $run ? $this->service->isStale($batch, $run) : false,
            'canInput' => Auth::can('assessment.input'),
            'canVerify' => Auth::can('alternatives.verify'),
            'canRun' => Auth::can('saw.run'),
            'canDecide' => Auth::can('decision.manage'),
        ];
        if ($step === 1) {
            $data['subcriteria'] = Criterion::subcriteria();
        }
        if ($step >= 5 && $run) {
            $data['results'] = $this->service->results((int) $run['id']);
        }
        if ($step === 5) {
            $data['runHistory'] = $this->service->runHistory((int) $batch['id']);
        }
        if ($step === 6) {
            $data['decisionHistory'] = $this->service->decisionHistory((int) $batch['id']);
            $data['tieBreakers'] = SAWService::TIE_BREAKERS;
        }
        view('assessments/index', $data);
    }

    public function saveScores(): void
    {
        Auth::authorize('assessment.input');
        $batch = $this->batchOrFail();
        $alternative = Alternative::find((int) input('alternative_id', 0));
        if (!$alternative || (int) $alternative['batch_id'] !== (int) $batch['id'] || (int) $alternative['is_archived']) {
            abort(404, 'Alternatif tidak ditemukan pada batch ini.');
        }
        $scores = is_array($_POST['scores'] ?? null) ? $_POST['scores'] : [];
        $errors = $this->service->saveScores($alternative, $scores, (int) Auth::id());
        if ($errors !== []) {
            flash('error', "Penilaian {$alternative['code']} tidak disimpan. " . implode(' ', $errors));
        } else {
            flash('success', "Penilaian {$alternative['code']} disimpan.");
        }
        redirect('assessments', ['step' => 1]);
    }

    public function run(): void
    {
        Auth::authorize('saw.run');
        $batch = $this->batchOrFail();
        try {
            $runId = $this->service->run($batch, (int) Auth::id());
        } catch (InvalidArgumentException $e) {
            flash('error', 'Perhitungan tidak dijalankan. ' . $e->getMessage());
            redirect('assessments', ['step' => 5]);
        }
        $run = $this->service->latestRun((int) $batch['id']);
        ActivityLog::record('saw_hitung', 'calculation_run', $runId,
            "Menjalankan perhitungan SAW batch {$batch['code']}: {$run['alternative_count']} alternatif, bobot versi {$run['version_no']}.");
        flash('success', "Perhitungan SAW selesai untuk {$run['alternative_count']} alternatif.");
        redirect('assessments', ['step' => 5]);
    }

    public function quota(): void
    {
        Auth::authorize('decision.manage');
        $batch = $this->batchOrFail();
        $quota = (string) input('quota');
        if (!ctype_digit($quota) || (int) $quota > 100000) {
            flash('error', 'Kuota harus bilangan bulat 0 atau lebih.');
            redirect('assessments', ['step' => 6]);
        }
        $this->service->setQuota($batch, (int) $quota);
        ActivityLog::record('kuota_ubah', 'batch', (int) $batch['id'], "Mengubah kuota batch {$batch['code']} dari {$batch['quota']} menjadi {$quota}.");
        flash('success', "Kuota bantuan diatur menjadi {$quota} penerima.");
        redirect('assessments', ['step' => 6]);
    }

    public function decide(): void
    {
        Auth::authorize('decision.manage');
        $batch = $this->batchOrFail();
        $run = $this->service->latestRun((int) $batch['id']);
        if (!$run) {
            flash('error', 'Belum ada hasil perhitungan untuk diputuskan.');
            redirect('assessments', ['step' => 6]);
        }
        if ($this->service->isStale($batch, $run)) {
            flash('error', 'Data penilaian berubah sejak perhitungan terakhir. Minta petugas penilai menjalankan ulang perhitungan sebelum memutuskan.');
            redirect('assessments', ['step' => 6]);
        }
        $status = (string) input('status');
        $note = mb_substr((string) input('note'), 0, 300);
        $alternativeId = (int) input('alternative_id', 0);
        $target = null;
        foreach ($this->service->results((int) $run['id']) as $row) {
            if ((int) $row['alternative_id'] === $alternativeId) {
                $target = $row;
            }
        }
        if (!$target) {
            abort(404, 'Alternatif tidak termasuk dalam hasil perhitungan terakhir.');
        }
        if (!in_array($status, ['disetujui', 'tidak_disetujui', 'menunggu'], true)) {
            flash('error', 'Pilihan keputusan tidak dikenal.');
            redirect('assessments', ['step' => 6]);
        }
        if ($status !== 'disetujui' && $note === '') {
            flash('error', 'Keterangan wajib diisi untuk penolakan atau pembatalan keputusan.');
            redirect('assessments', ['step' => 6]);
        }
        $this->service->decide($run, $alternativeId, $status, $note, (int) Auth::id());
        $label = $status === 'menunggu' ? 'Keputusan dibatalkan' : DECISION_LABELS[$status];
        ActivityLog::record('keputusan', 'alternative', $alternativeId, "Keputusan {$target['code']}: {$label}.");
        flash('success', "{$target['code']}: {$label}.");
        redirect('assessments', ['step' => 6]);
    }

    /** Potongan HTML rincian perhitungan satu alternatif (dimuat ke dalam modal). */
    public function detail(): void
    {
        Auth::authorize('assessment.view');
        $batch = $this->batchOrFail();
        $run = $this->service->latestRun((int) $batch['id']);
        $alternative = Alternative::find((int) input('id', 0));
        if (!$run || !$alternative) {
            abort(404);
        }
        $matrix = $this->service->runMatrix((int) $run['id']);
        if (!isset($matrix[(int) $alternative['id']])) {
            abort(404);
        }
        $result = null;
        foreach ($this->service->results((int) $run['id']) as $row) {
            if ((int) $row['alternative_id'] === (int) $alternative['id']) {
                $result = $row;
            }
        }
        header('Content-Type: text/html; charset=UTF-8');
        echo partial('assessments/_detail', [
            'alternative' => $alternative,
            'cells' => $matrix[(int) $alternative['id']],
            'criteria' => $this->service->runCriteria((int) $run['id']),
            'result' => $result,
            'run' => $run,
        ]);
        exit;
    }

    public function export(): void
    {
        Auth::authorize('assessment.view');
        $batch = $this->batchOrFail();
        $type = (string) input('type');
        $stamp = $batch['code'] . '-' . date('Ymd-His') . '.csv';
        $preview = $this->service->preview($batch);
        $criteria = $preview['data']['criteria'];
        $codes = array_column($criteria, 'code');
        $result = $preview['result'];

        if (in_array($type, ['matrix', 'normalization', 'weighted', 'reference'], true)) {
            if (!$result || $result['count'] === 0) {
                flash('error', 'Belum ada alternatif layak dengan skor lengkap untuk diekspor.');
                redirect('assessments', ['step' => 2]);
            }
            $rows = [];
            if ($type === 'reference') {
                foreach ($criteria as $cid => $c) {
                    $ref = $result['references'][$cid];
                    $rows[] = [$c['code'], $c['name'], $c['attribute'], $ref['max'], $ref['min'], $ref['reference']];
                }
                send_csv("nilai-acuan-{$stamp}", ['kode', 'kriteria', 'atribut', 'maksimum', 'minimum', 'nilai_acuan'], $rows);
            }
            $alternativeRows = $result['rows'];
            uasort($alternativeRows, fn ($a, $b) => strcmp($a['code'], $b['code']));
            foreach ($alternativeRows as $row) {
                $line = [$row['code']];
                foreach ($criteria as $cid => $c) {
                    $line[] = match ($type) {
                        'matrix' => $row['scores'][$cid],
                        'normalization' => sprintf('%.10F', $row['normalized'][$cid]),
                        default => sprintf('%.10F', $row['weighted'][$cid]),
                    };
                }
                if ($type === 'weighted') {
                    $line[] = sprintf('%.10F', $row['preference']);
                }
                $rows[] = $line;
            }
            $header = array_merge(['alternatif'], $type === 'weighted'
                ? array_map(fn ($c) => "{$c}xW" . substr($c, 1), $codes) : $codes);
            if ($type === 'weighted') {
                $header[] = 'nilai_preferensi';
            }
            $names = ['matrix' => 'matriks-keputusan', 'normalization' => 'matriks-normalisasi', 'weighted' => 'nilai-preferensi'];
            send_csv("{$names[$type]}-{$stamp}", $header, $rows);
        }

        if ($type === 'ranking') {
            $run = $this->service->latestRun((int) $batch['id']);
            if (!$run) {
                flash('error', 'Belum ada hasil perhitungan tersimpan untuk diekspor.');
                redirect('assessments', ['step' => 5]);
            }
            $rows = [];
            foreach ($this->service->results((int) $run['id']) as $row) {
                $rows[] = [$row['rank'], $row['code'], $row['name'], sprintf('%.10F', $row['preference_value']),
                    ELIGIBILITY_LABELS[$row['eligibility_status']], DECISION_LABELS[$row['status']], $row['decision_note'] ?? ''];
            }
            send_csv("pemeringkatan-{$stamp}",
                ['peringkat', 'kode', 'identitas', 'nilai_preferensi', 'status_kelayakan', 'status_seleksi', 'keterangan'], $rows);
        }
        abort(404);
    }
}
