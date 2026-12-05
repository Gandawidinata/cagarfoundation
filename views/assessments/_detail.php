<?php /** Rincian perhitungan satu alternatif dari snapshot perhitungan tersimpan. */ ?>
<div class="row row--between" style="margin-bottom: var(--s-4)">
    <div>
        <div class="small muted">Nilai preferensi</div>
        <div class="stat__value" style="margin-top: 2px"><?= num($result['preference_value'], 6) ?></div>
    </div>
    <div class="text-right">
        <div class="small muted">Peringkat</div>
        <div><span class="rank rank--top" style="font-size: var(--text-md); height: 30px; min-width: 36px"><?= (int) $result['rank'] ?></span>
            <?= (int) $result['is_tied'] ? '<span class="tag tag--muted">seri</span>' : '' ?></div>
    </div>
</div>
<div class="table-wrap" style="border: 1px solid var(--border); border-radius: var(--r-md)">
    <table class="table table--dense">
        <thead><tr><th>Kriteria</th><th>Atribut</th><th class="num">Skor (x)</th><th class="num">Acuan</th><th>Normalisasi (r)</th><th class="num">Bobot (w)</th><th class="num">w × r</th></tr></thead>
        <tbody>
        <?php $sum = 0.0; foreach ($criteria as $cid => $c): $cell = $cells[$cid]; $cost = $c['attribute'] === 'cost'; $sum += (float) $cell['weighted_value']; ?>
            <tr>
                <td class="nowrap"><strong><?= e($c['code']) ?></strong> <span class="small muted"><?= e($c['name']) ?></span></td>
                <td><span class="tag tag--<?= e($c['attribute']) ?>"><?= e($c['attribute']) ?></span></td>
                <td class="num"><?= (int) $cell['raw_score'] ?></td>
                <td class="num"><?= $cost ? 'min ' : 'max ' ?><?= (int) $cell['reference_value'] ?></td>
                <td class="num nowrap"><?= $cost ? (int) $cell['reference_value'] . ' / ' . (int) $cell['raw_score'] : (int) $cell['raw_score'] . ' / ' . (int) $cell['reference_value'] ?> = <strong><?= num($cell['normalized_value'], 4) ?></strong></td>
                <td class="num"><?= num($cell['weight'], 2) ?></td>
                <td class="num"><strong><?= num($cell['weighted_value'], 4) ?></strong></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td colspan="6">V = Σ (w × r)</td><td class="num"><?= num($sum, 6) ?></td></tr></tfoot>
    </table>
</div>
<p class="small muted mt-4">Snapshot perhitungan <?= e(date_id($run['created_at'], true)) ?> · bobot versi <?= (int) $run['version_no'] ?>. Nilai acuan diambil dari <?= (int) $run['alternative_count'] ?> alternatif layak pada batch yang sama.</p>
