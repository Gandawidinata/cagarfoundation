<?php
final class DashboardController
{
    public function index(): void
    {
        Auth::requireLogin();
        $pdo = db();
        $service = new SelectionService();
        $batch = Batch::current();
        $counts = Alternative::counts();

        $assessed = (int) $pdo->query(
            'SELECT COUNT(*) FROM (
                SELECT s.alternative_id FROM assessments s JOIN alternatives a ON a.id = s.alternative_id AND a.batch_id = s.batch_id
                WHERE a.is_archived = 0 GROUP BY s.alternative_id
                HAVING COUNT(*) = (SELECT COUNT(*) FROM criteria))'
        )->fetchColumn();

        $approved = (int) $pdo->query(
            "SELECT COUNT(*) FROM donation_decisions d JOIN calculation_runs r ON r.id = d.run_id
             WHERE d.is_current = 1 AND r.is_latest = 1 AND d.status = 'disetujui'"
        )->fetchColumn();

        $criteria = Criterion::all();
        $run = $batch ? $service->latestRun((int) $batch['id']) : null;
        $results = $run ? $service->results((int) $run['id']) : [];
        $selection = ['menunggu' => 0, 'direkomendasikan' => 0, 'disetujui' => 0, 'tidak_disetujui' => 0];
        foreach ($results as $row) {
            $selection[$row['status']]++;
        }

        view('dashboard/index', [
            'title' => 'Dashboard',
            'batch' => $batch,
            'batches' => Batch::all(),
            'stats' => [
                'alternatives' => $counts['total'], 'criteria' => count($criteria),
                'assessed' => $assessed, 'approved' => $approved,
            ],
            'counts' => $counts,
            'criteria' => $criteria,
            'run' => $run,
            'stale' => $run && $batch ? $service->isStale($batch, $run) : false,
            'top' => array_slice($results, 0, 5),
            'selection' => $selection,
            'activities' => ActivityLog::recent(7),
        ]);
    }
}
