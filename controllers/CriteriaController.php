<?php
final class CriteriaController
{
    public function index(): void
    {
        Auth::authorize('criteria.view');
        $tab = in_array(input('tab'), ['bobot', 'subkriteria', 'riwayat'], true) ? input('tab') : 'bobot';
        view('criteria/index', [
            'title' => 'Kriteria dan Bobot',
            'tab' => $tab,
            'criteria' => Criterion::all(),
            'version' => Criterion::activeVersion(),
            'subcriteria' => Criterion::subcriteria(),
            'versions' => Criterion::versions(),
            'canManage' => Auth::can('criteria.manage'),
        ]);
    }

    public function updateInfo(): void
    {
        Auth::authorize('criteria.manage');
        $criterion = Criterion::find((int) input('id', 0));
        if (!$criterion) {
            abort(404);
        }
        $description = mb_substr((string) input('description'), 0, 300);
        $indicator = mb_substr((string) input('indicator'), 0, 300);
        if (mb_strlen($description) < 10) {
            flash('error', "Deskripsi {$criterion['code']} minimal 10 karakter.");
            redirect('criteria');
        }
        Criterion::updateInfo((int) $criterion['id'], $description, $indicator);
        ActivityLog::record('kriteria_ubah', 'criterion', (int) $criterion['id'], "Memperbarui deskripsi dan indikator {$criterion['code']}.");
        flash('success', "Deskripsi {$criterion['code']} diperbarui.");
        redirect('criteria');
    }

    public function saveWeights(): void
    {
        Auth::authorize('criteria.manage');
        $input = is_array($_POST['weights'] ?? null) ? $_POST['weights'] : [];
        $label = mb_substr((string) input('label'), 0, 80);
        $note = mb_substr((string) input('note'), 0, 300);
        $check = Criterion::validateWeights($input);
        if ($label === '') {
            $check['errors'][] = 'Nama versi bobot wajib diisi.';
        }
        if ($note === '') {
            $check['errors'][] = 'Alasan perubahan wajib diisi agar riwayat dapat ditelusuri.';
        }
        if ($check['errors'] !== []) {
            keep_old(['weights' => $input, 'label' => $label, 'note' => $note]);
            flash('error', 'Bobot tidak disimpan. ' . implode(' ', $check['errors']));
            redirect('criteria');
        }
        $current = array_column(Criterion::all(), 'weight', 'id');
        $changed = false;
        foreach ($check['weights'] as $id => $weight) {
            $changed = $changed || abs((float) $current[$id] - $weight) > 1e-9;
        }
        if (!$changed) {
            flash('warning', 'Bobot tidak berubah dari versi aktif, sehingga versi baru tidak dibuat.');
            redirect('criteria');
        }
        $versionNo = Criterion::saveWeights($check['weights'], $label, $note, (int) Auth::id());
        ActivityLog::record('bobot_ubah', 'weight_version', $versionNo, "Menyimpan bobot versi {$versionNo}: {$label}.");
        flash('success', "Bobot versi {$versionNo} disimpan dan diaktifkan. Jalankan ulang perhitungan SAW agar peringkat mengikuti bobot baru.");
        redirect('criteria');
    }

    public function updateSubcriteria(): void
    {
        Auth::authorize('criteria.manage');
        $criterion = Criterion::find((int) input('id', 0));
        if (!$criterion) {
            abort(404);
        }
        $labels = is_array($_POST['labels'] ?? null) ? $_POST['labels'] : [];
        $clean = [];
        for ($score = 1; $score <= 5; $score++) {
            $label = trim((string) ($labels[$score] ?? ''));
            if (mb_strlen($label) < 2 || mb_strlen($label) > 80) {
                flash('error', "Keterangan skor {$score} pada {$criterion['code']} harus 2–80 karakter.");
                redirect('criteria', ['tab' => 'subkriteria']);
            }
            $clean[$score] = $label;
        }
        Criterion::updateSubcriteria((int) $criterion['id'], $clean);
        ActivityLog::record('subkriteria_ubah', 'criterion', (int) $criterion['id'], "Memperbarui rubrik skor {$criterion['code']}.");
        flash('success', "Rubrik skor {$criterion['code']} diperbarui.");
        redirect('criteria', ['tab' => 'subkriteria']);
    }
}
