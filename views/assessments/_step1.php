<?php
$alternatives = $data['alternatives'];
$criteriaCount = count($criteria);
$complete = count(array_filter($alternatives, fn ($a) => count($a['scores']) === $criteriaCount));
?>
<section class="card" data-table data-page-size="20">
    <div class="toolbar">
        <div class="input-group">
            <?= icon('search') ?>
            <label class="sr-only" for="t-search">Cari alternatif</label>
            <input class="input input--sm" type="search" id="t-search" data-table-search placeholder="Cari kode, identitas, atau status">
        </div>
        <span class="small muted"><?= $complete ?> dari <?= count($alternatives) ?> alternatif memiliki skor lengkap</span>
        <span class="toolbar__spacer"></span>
        <?php if (!$canInput): ?><span class="small muted"><?= icon('lock') ?></span><span class="small muted">Pengisian skor dilakukan oleh petugas penilai</span><?php endif; ?>
    </div>
    <?php if ($alternatives): ?>
        <div class="table-wrap">
            <table class="table table--dense">
                <thead>
                <tr>
                    <th>Kode</th><th>Identitas</th>
                    <?php foreach ($criteria as $c): ?><th class="center" title="<?= e($c['name']) ?>"><?= e($c['code']) ?></th><?php endforeach; ?>
                    <th>Kelengkapan</th><th>Status kelayakan</th><th><span class="sr-only">Tindakan</span></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($alternatives as $id => $alt): $filled = count($alt['scores']); ?>
                    <tr data-search="<?= e($alt['code'] . ' ' . $alt['name'] . ' ' . ELIGIBILITY_LABELS[$alt['eligibility_status']] . ($filled < $criteriaCount ? ' belum lengkap' : ' lengkap')) ?>">
                        <td class="code"><?= e($alt['code']) ?></td>
                        <td><?= e($alt['name']) ?></td>
                        <?php foreach ($criteria as $cid => $c): ?>
                            <td class="center num"><?= isset($alt['scores'][$cid]) ? (int) $alt['scores'][$cid] : '<span class="cell-empty">–</span>' ?></td>
                        <?php endforeach; ?>
                        <td><?= $filled === $criteriaCount ? status_tag('layak', ['layak' => 'Lengkap']) : status_tag('menunggu', ['menunggu' => "{$filled}/{$criteriaCount} terisi"]) ?></td>
                        <td><?= status_tag($alt['eligibility_status'], ELIGIBILITY_LABELS) ?></td>
                        <td>
                            <div class="table__actions">
                                <?php if ($canInput): ?>
                                    <button type="button" class="btn btn--secondary btn--sm" data-modal-open="#score-modal"
                                            data-fill-alternative_id="<?= (int) $id ?>" data-fill-code="<?= e($alt['code'] . ' · ' . $alt['name']) ?>"
                                            data-scores="<?= e(json_encode((object) $alt['scores'])) ?>"><?= $filled ? 'Ubah skor' : 'Nilai' ?></button>
                                <?php endif; ?>
                                <?php if ($canVerify): ?>
                                    <button type="button" class="btn btn--ghost btn--icon" data-modal-open="#verify-modal" aria-label="Verifikasi kelayakan <?= e($alt['code']) ?>" title="Verifikasi kelayakan"
                                            data-fill-id="<?= (int) $id ?>" data-fill-code="<?= e($alt['code'] . ' · ' . $alt['name']) ?>"
                                            data-fill-eligibility_status="<?= e($alt['eligibility_status']) ?>" data-fill-verification_note="<?= e($alt['verification_note']) ?>"><?= icon('shield-check') ?></button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div class="empty" data-table-empty hidden><?= icon('search-x') ?><h4>Tidak ada alternatif yang cocok</h4><p>Ubah kata kunci pencarian.</p></div>
        </div>
        <div class="card__foot"><span data-table-info></span><div class="pager" data-table-pager></div></div>
    <?php else: ?>
        <div class="empty">
            <?= icon('inbox') ?><h4>Batch ini belum memiliki calon penerima</h4>
            <p>Tambahkan calon penerima ke batch ini melalui menu Data Calon Penerima, lalu kembali untuk memberi penilaian.</p>
            <a class="btn btn--secondary btn--sm" href="<?= e(url('alternatives', ['batch_id' => $batch['id']])) ?>">Buka data calon penerima</a>
        </div>
    <?php endif; ?>
</section>

<?php if ($canInput): ?>
<div class="modal" id="score-modal" role="dialog" aria-modal="true" aria-labelledby="score-title" aria-hidden="true">
    <div class="modal__scrim"></div>
    <div class="modal__dialog modal__dialog--lg" tabindex="-1">
        <form method="post" action="<?= e(url('assessments/save')) ?>">
            <?= csrf_field() ?><input type="hidden" name="alternative_id">
            <div class="modal__head">
                <div><h3 id="score-title">Penilaian alternatif</h3><p data-bind="code"></p></div>
                <button type="button" class="btn btn--ghost btn--icon modal__close" data-modal-close aria-label="Tutup"><?= icon('x') ?></button>
            </div>
            <div class="modal__body">
                <?php foreach ($criteria as $cid => $c):
                    $labels = array_map(fn ($s) => $s['label'], $subcriteria[$cid] ?? []); ?>
                    <div class="score-row">
                        <div class="score-row__name">
                            <strong><?= e($c['code']) ?></strong> <?= e($c['name']) ?>
                            <span class="tag tag--<?= e($c['attribute']) ?>" style="margin-left:6px"><?= e($c['attribute']) ?></span>
                            <div class="score-row__hint" data-score-hint="<?= (int) $cid ?>" aria-live="polite">Belum dinilai</div>
                        </div>
                        <div class="score" role="radiogroup" aria-label="Skor <?= e($c['code'] . ' ' . $c['name']) ?>" data-criterion="<?= (int) $cid ?>" data-labels="<?= e(json_encode((object) $labels, JSON_UNESCAPED_UNICODE)) ?>">
                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                <label title="<?= e($labels[$s] ?? '') ?>"><input type="radio" name="scores[<?= (int) $cid ?>]" value="<?= $s ?>" required><span><?= $s ?></span></label>
                            <?php endfor; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="modal__foot">
                <button type="button" class="btn btn--secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn--primary" data-loading-text="Menyimpan…"><span data-label>Simpan penilaian</span></button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($canVerify): ?>
<div class="modal" id="verify-modal" role="dialog" aria-modal="true" aria-labelledby="verify-title" aria-hidden="true">
    <div class="modal__scrim"></div>
    <div class="modal__dialog" tabindex="-1">
        <form method="post" action="<?= e(url('alternatives/verify')) ?>">
            <?= csrf_field() ?><input type="hidden" name="id"><input type="hidden" name="back" value="assessments">
            <div class="modal__head">
                <div><h3 id="verify-title">Verifikasi kelayakan</h3><p data-bind="code"></p></div>
                <button type="button" class="btn btn--ghost btn--icon modal__close" data-modal-close aria-label="Tutup"><?= icon('x') ?></button>
            </div>
            <div class="modal__body stack stack--sm">
                <div class="field">
                    <label class="field__label" for="v-status">Status kelayakan</label>
                    <select class="select" id="v-status" name="eligibility_status">
                        <?php foreach (ELIGIBILITY_LABELS as $key => $label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?>
                    </select>
                    <span class="field__hint">Hanya alternatif layak dengan skor lengkap yang masuk matriks keputusan.</span>
                </div>
                <div class="field">
                    <label class="field__label" for="v-note">Keterangan verifikasi</label>
                    <textarea class="textarea" id="v-note" name="verification_note" maxlength="300"></textarea>
                    <span class="field__hint">Wajib diisi bila status tidak layak.</span>
                </div>
            </div>
            <div class="modal__foot">
                <button type="button" class="btn btn--secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn--primary">Simpan verifikasi</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
