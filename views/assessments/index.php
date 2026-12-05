<?php
$data = $preview['data'];
$result = $preview['result'];
$eligibleCount = count($data['eligible']);
$excludedCount = count($data['excluded']);
$hasResult = $result !== null && $result['count'] > 0;
$stepUrl = fn (int $n) => url('assessments', ['step' => $n]);
?>
<div class="page-head">
    <div>
        <h2><?= e($steps[$step][1]) ?></h2>
        <p><?= e($batch['code'] . ' · ' . $batch['name']) ?> · <?= $eligibleCount ?> alternatif ikut diperingkat<?= $excludedCount ? ", {$excludedCount} ditahan atau dikeluarkan" : '' ?> · bobot versi <?= (int) ($data['version']['version_no'] ?? 0) ?></p>
    </div>
    <form method="get" class="batch-pick">
        <input type="hidden" name="r" value="assessments"><input type="hidden" name="step" value="<?= $step ?>">
        <label for="batch">Batch donasi</label>
        <select class="select select--sm" id="batch" name="batch" data-autosubmit>
            <?php foreach ($batches as $b): ?>
                <option value="<?= (int) $b['id'] ?>"<?= (int) $b['id'] === (int) $batch['id'] ? ' selected' : '' ?>><?= e($b['code'] . ' · ' . $b['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<nav class="steps" aria-label="Tahapan seleksi SAW">
    <?php foreach ($steps as $n => [$short, $long]): ?>
        <a class="step<?= $n === $step ? ' is-active' : ($n < $step ? ' is-done' : '') ?>" href="<?= e($stepUrl($n)) ?>"<?= $n === $step ? ' aria-current="step"' : '' ?>>
            <span class="step__no"><?= $n ?></span>
            <span class="step__text"><small>Tahap <?= $n ?></small><strong><?= e($short) ?></strong></span>
        </a>
    <?php endforeach; ?>
</nav>

<?php if ($preview['error'] !== null): ?>
    <div class="notice notice--danger" role="alert" style="margin-bottom: var(--s-6)">
        <?= icon('circle-alert') ?><div><strong>Perhitungan belum dapat dilakukan.</strong> <?= e($preview['error']) ?></div>
    </div>
<?php endif; ?>

<?php if ($run && $stale && $step >= 5): ?>
    <div class="notice notice--warning" style="margin-bottom: var(--s-6)">
        <?= icon('triangle-alert') ?>
        <div><strong>Data berubah sejak perhitungan terakhir (<?= e(date_id($run['created_at'], true)) ?>).</strong> Hasil di bawah adalah rekaman perhitungan sebelumnya. Jalankan ulang perhitungan agar peringkat mengikuti skor, bobot, kelayakan, dan aturan terkini.</div>
    </div>
<?php endif; ?>

<div class="step-panel">
    <?php require __DIR__ . "/_step{$step}.php"; ?>
</div>

<div class="row row--between mt-6 no-print">
    <?php if ($step > 1): ?><a class="btn btn--secondary" href="<?= e($stepUrl($step - 1)) ?>"><?= icon('arrow-left') ?><?= e($steps[$step - 1][1]) ?></a><?php else: ?><span></span><?php endif; ?>
    <?php if ($step < 6): ?><a class="btn btn--secondary" href="<?= e($stepUrl($step + 1)) ?>"><?= e($steps[$step + 1][1]) ?><?= icon('arrow-right') ?></a><?php endif; ?>
</div>
