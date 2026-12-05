<?php
final class ReportController
{
    public const TYPES = [
        'alternatives' => ['title' => 'Data Calon Penerima Donasi', 'menu' => 'Data Calon Penerima', 'code' => 'CP', 'orientation' => 'portrait'],
        'criteria'     => ['title' => 'Kriteria dan Bobot Penilaian', 'menu' => 'Kriteria dan Bobot', 'code' => 'KB', 'orientation' => 'portrait'],
        'saw'          => ['title' => 'Hasil Perhitungan dan Pemeringkatan SAW', 'menu' => 'Hasil Perhitungan SAW', 'code' => 'SAW', 'orientation' => 'landscape'],
        'decisions'    => ['title' => 'Keputusan Penerima Donasi', 'menu' => 'Keputusan Penerima', 'code' => 'KP', 'orientation' => 'portrait'],
    ];

    public function show(): void
    {
        Auth::authorize('reports.view');
        $type = (string) input('type', 'alternatives');
        if (!isset(self::TYPES[$type])) {
            abort(404);
        }
        $meta = self::TYPES[$type];
        $batch = Batch::current();
        if (!$batch) {
            abort(404, 'Belum ada batch donasi untuk dilaporkan.');
        }
        $service = new SelectionService();

        $printDate = (string) input('print_date', date('Y-m-d'));
        $dt = DateTime::createFromFormat('Y-m-d', $printDate);
        if (!$dt || $dt->format('Y-m-d') !== $printDate) {
            $printDate = date('Y-m-d');
        }
        $ts = strtotime($printDate);
        $defaultNumber = sprintf('001/LAP-%s/CF/%s/%s', $meta['code'], roman_month((int) date('n', $ts)), date('Y', $ts));

        $options = [
            'number' => mb_substr((string) input('number', $defaultNumber), 0, 60) ?: $defaultNumber,
            'period' => mb_substr((string) input('period', $batch['period_label']), 0, 60),
            'print_date' => $printDate,
            'signatory' => mb_substr((string) input('signatory', Setting::get('signatory_name')), 0, 80),
            'with_matrix' => input('with_matrix') === '1',
            'with_weighted' => input('with_weighted') === '1',
            'status' => (string) input('status'),
        ];

        $data = [];
        if ($type === 'alternatives') {
            $data['rows'] = Alternative::search([
                'batch' => (int) $batch['id'], 'status' => $options['status'], 'sort' => 'code',
            ])['rows'];
        } elseif ($type === 'criteria') {
            $data['criteria'] = Criterion::all();
            $data['version'] = Criterion::activeVersion();
        } else {
            $run = $service->latestRun((int) $batch['id']);
            $data['run'] = $run;
            $data['stale'] = $run ? $service->isStale($batch, $run) : false;
            if ($run) {
                $data['results'] = $service->results((int) $run['id']);
                if ($type === 'saw') {
                    $data['matrix'] = $service->runMatrix((int) $run['id']);
                    $data['criteria'] = $service->runCriteria((int) $run['id']);
                }
            }
        }

        view('reports/show', [
            'title' => 'Laporan ' . $meta['title'],
            'type' => $type,
            'meta' => $meta,
            'types' => self::TYPES,
            'batch' => $batch,
            'batches' => Batch::all(),
            'options' => $options,
            'data' => $data,
        ]);
    }
}
