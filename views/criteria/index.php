<?php
$total = array_sum(array_map(fn ($c) => (float) $c['weight'], $criteria));
$maxWeight = max(array_map(fn ($c) => (float) $c['weight'], $criteria));
$oldWeights = old('weights', []);
$tabs = ['bobot' => 'Kriteria dan bobot', 'subkriteria' => 'Subkriteria dan skala', 'riwayat' => 'Riwayat perubahan'];
?>
<div class="page-head">
    <div>
        <h2>Kriteria dan bobot penilaian</h2>
        <p>Delapan kriteria rancangan penelitian dengan skala skor 1–5. Bobot awal belum disahkan sebagai kebijakan resmi yayasan.</p>
    </div>
</div>

<nav class="tabs" aria-label="Bagian kriteria">
    <?php foreach ($tabs as $key => $label): ?>
        <a href="<?= e(url('criteria', ['tab' => $key])) ?>" class="<?= $tab === $key ? 'is-active' : '' ?>"<?= $tab === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>

<?php if ($tab === 'bobot'): ?>
    <div class="grid grid--2-1 step-panel">
        <section class="card">
            <div class="card__head">
                <div><h3>Daftar kriteria</h3><p>Versi bobot aktif: versi <?= (int) $version['version_no'] ?> · <?= e($version['label']) ?></p></div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Kode</th><th>Kriteria</th><th>Atribut</th><th class="num">Bobot</th><th>Proporsi</th><?php if ($canManage): ?><th><span class="sr-only">Tindakan</span></th><?php endif; ?></tr></thead>
                    <tbody>
                    <?php foreach ($criteria as $c): ?>
                        <tr>
                            <td class="code"><?= e($c['code']) ?></td>
                            <td><strong><?= e($c['name']) ?></strong><div class="small muted"><?= e($c['description']) ?></div></td>
                            <td><span class="tag tag--<?= e($c['attribute']) ?>"><?= e($c['attribute']) ?></span></td>
                            <td class="num"><strong><?= num($c['weight'], 2) ?></strong></td>
                            <td>
                                <div class="weight-bar">
                                    <div class="weight-bar__track"><div class="weight-bar__fill<?= $c['attribute'] === 'cost' ? ' weight-bar__fill--cost' : '' ?>" style="width: <?= round((float) $c['weight'] / $maxWeight * 100) ?>%"></div></div>
                                    <span class="num small muted"><?= num((float) $c['weight'] * 100, 0) ?>%</span>
                                </div>
                            </td>
                            <?php if ($canManage): ?>
                                <td><div class="table__actions">
                                    <button type="button" class="btn btn--ghost btn--icon" data-modal-open="#criterion-modal" aria-label="Ubah deskripsi <?= e($c['code']) ?>" title="Ubah deskripsi"
                                            data-fill-id="<?= (int) $c['id'] ?>" data-fill-code="<?= e($c['code'] . ' · ' . $c['name']) ?>"
                                            data-fill-description="<?= e($c['description']) ?>" data-fill-indicator="<?= e($c['indicator']) ?>"><?= icon('pencil') ?></button>
                                </div></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot><tr><td colspan="3">Total bobot</td><td class="num"><?= num($total, 2) ?></td><td colspan="<?= $canManage ? 2 : 1 ?>"><?= abs($total - 1) < 1e-9 ? status_tag('layak', ['layak' => 'Valid (1,00)']) : status_tag('tidak_layak', ['tidak_layak' => 'Tidak valid']) ?></td></tr></tfoot>
                </table>
            </div>
        </section>

        <?php if ($canManage): ?>
            <section class="card">
                <div class="card__head"><div><h3>Ubah bobot</h3><p>Perubahan disimpan sebagai versi baru; versi lama tetap tersimpan.</p></div></div>
                <form method="post" action="<?= e(url('criteria/weights')) ?>" data-weights>
                    <?= csrf_field() ?>
                    <div class="card__body stack stack--sm">
                        <?php foreach ($criteria as $c): ?>
                            <div class="row row--between" style="flex-wrap: nowrap">
                                <label for="w-<?= (int) $c['id'] ?>" class="small"><strong><?= e($c['code']) ?></strong> <?= e($c['name']) ?></label>
                                <input class="input input--sm num" style="width: 92px; text-align: right; flex: none" id="w-<?= (int) $c['id'] ?>" name="weights[<?= (int) $c['id'] ?>]" data-weight
                                       inputmode="decimal" autocomplete="off" value="<?= e($oldWeights[$c['id']] ?? num($c['weight'], 2)) ?>" required>
                            </div>
                        <?php endforeach; ?>
                        <div class="weight-total" style="padding-top: var(--s-3); border-top: 1px solid var(--border)">
                            <span class="muted">Total</span><strong data-weight-total><?= num($total, 2) ?></strong>
                        </div>
                        <p class="small muted" data-weight-msg aria-live="polite"></p>
                        <div class="field">
                            <label class="field__label" for="label">Nama versi<span class="req">*</span></label>
                            <input class="input" id="label" name="label" maxlength="80" value="<?= e(old('label')) ?>" required placeholder="Mis. Hasil validasi bersama pengurus">
                        </div>
                        <div class="field">
                            <label class="field__label" for="note">Alasan perubahan<span class="req">*</span></label>
                            <textarea class="textarea" id="note" name="note" maxlength="300" required><?= e(old('note')) ?></textarea>
                        </div>
                        <button type="submit" class="btn btn--primary btn--block" data-weight-submit
                                data-loading-text="Menyimpan…"><span data-label>Simpan sebagai versi baru</span></button>
                    </div>
                </form>
            </section>
        <?php else: ?>
            <section class="card">
                <div class="card__head"><h3>Rumus yang digunakan</h3></div>
                <div class="card__body stack stack--sm">
                    <div class="formula"><small class="muted xsmall">Benefit</small><br>r<sub>ij</sub> = x<sub>ij</sub> / max(x<sub>ij</sub>)</div>
                    <div class="formula"><small class="muted xsmall">Cost</small><br>r<sub>ij</sub> = min(x<sub>ij</sub>) / x<sub>ij</sub></div>
                    <div class="formula"><small class="muted xsmall">Preferensi</small><br>V<sub>i</sub> = Σ (w<sub>j</sub> × r<sub>ij</sub>)</div>
                    <p class="small muted">Perubahan bobot hanya dapat dilakukan oleh administrator dan selalu tercatat sebagai versi baru.</p>
                </div>
            </section>
        <?php endif; ?>
    </div>

<?php elseif ($tab === 'subkriteria'): ?>
    <div class="notice notice--info step-panel" style="margin-bottom: var(--s-6)">
        <?= icon('info') ?>
        <div>Keterangan bertanda <span class="tag tag--muted">Dokumen</span> berasal dari pedoman skor penelitian. Keterangan bertanda <span class="tag tag--muted">Rancangan</span> adalah kategori antara yang disusun sebagai rubrik awal dan perlu divalidasi bersama pengelola sebelum dipakai pada data nyata.</div>
    </div>
    <div class="grid grid--1-1 step-panel">
        <?php foreach ($criteria as $c): $subs = $subcriteria[(int) $c['id']] ?? []; ?>
            <section class="card">
                <div class="card__head">
                    <div><h3><?= e($c['code']) ?> · <?= e($c['name']) ?></h3><p><?= e($c['indicator']) ?></p></div>
                    <div class="row">
                        <span class="tag tag--<?= e($c['attribute']) ?>"><?= e($c['attribute']) ?></span>
                        <?php if ($canManage): ?>
                            <button type="button" class="btn btn--ghost btn--icon" data-modal-open="#sub-modal" aria-label="Ubah rubrik <?= e($c['code']) ?>" title="Ubah rubrik"
                                    data-fill-id="<?= (int) $c['id'] ?>" data-fill-code="<?= e($c['code'] . ' · ' . $c['name']) ?>"
                                    data-fields="<?= e(json_encode(array_combine(array_map(fn ($k) => "labels[{$k}]", array_keys($subs)), array_column($subs, 'label')), JSON_UNESCAPED_UNICODE)) ?>"><?= icon('pencil') ?></button>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="table table--dense">
                        <thead><tr><th class="center" style="width:72px">Skor</th><th>Keterangan</th><th>Sumber</th></tr></thead>
                        <tbody>
                        <?php foreach ($subs as $score => $s): ?>
                            <tr><td class="center num"><strong><?= (int) $score ?></strong></td><td><?= e($s['label']) ?></td>
                                <td><span class="tag tag--muted"><?= $s['source'] === 'dokumen' ? 'Dokumen' : 'Rancangan' ?></span></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endforeach; ?>
    </div>

<?php else: ?>
    <section class="card step-panel">
        <div class="card__head"><div><h3>Riwayat versi bobot</h3><p>Setiap perhitungan SAW menyimpan versi bobot yang dipakai, sehingga hasil lama dapat diperiksa kembali.</p></div></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Versi</th><th>Nama dan alasan</th><?php foreach ($criteria as $c): ?><th class="num"><?= e($c['code']) ?></th><?php endforeach; ?><th>Oleh</th><th>Waktu</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($versions as $v): ?>
                    <tr>
                        <td class="code">v<?= (int) $v['version_no'] ?></td>
                        <td><strong><?= e($v['label']) ?></strong><div class="small muted"><?= e($v['note']) ?></div></td>
                        <?php foreach ($criteria as $c): ?><td class="num"><?= isset($v['weights'][$c['code']]) ? num($v['weights'][$c['code']], 2) : '–' ?></td><?php endforeach; ?>
                        <td class="nowrap"><?= e($v['author'] ?? 'Data awal') ?></td>
                        <td class="nowrap"><?= e(date_id($v['created_at'], true)) ?></td>
                        <td><?= (int) $v['is_active'] ? status_tag('layak', ['layak' => 'Aktif']) : status_tag('menunggu', ['menunggu' => 'Arsip']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php if ($canManage): ?>
<div class="modal" id="criterion-modal" role="dialog" aria-modal="true" aria-labelledby="criterion-title" aria-hidden="true">
    <div class="modal__scrim"></div>
    <div class="modal__dialog" tabindex="-1">
        <form method="post" action="<?= e(url('criteria/update')) ?>">
            <?= csrf_field() ?><input type="hidden" name="id">
            <div class="modal__head">
                <div><h3 id="criterion-title">Ubah deskripsi kriteria</h3><p data-bind="code"></p></div>
                <button type="button" class="btn btn--ghost btn--icon modal__close" data-modal-close aria-label="Tutup"><?= icon('x') ?></button>
            </div>
            <div class="modal__body stack stack--sm">
                <div class="field"><label class="field__label" for="c-description">Deskripsi</label>
                    <textarea class="textarea" id="c-description" name="description" maxlength="300" required></textarea></div>
                <div class="field"><label class="field__label" for="c-indicator">Indikator penilaian</label>
                    <textarea class="textarea" id="c-indicator" name="indicator" maxlength="300"></textarea>
                    <span class="field__hint">Nama, kode, dan atribut kriteria dikunci agar perhitungan tetap sesuai rancangan penelitian.</span></div>
            </div>
            <div class="modal__foot">
                <button type="button" class="btn btn--secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn--primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div class="modal" id="sub-modal" role="dialog" aria-modal="true" aria-labelledby="sub-title" aria-hidden="true">
    <div class="modal__scrim"></div>
    <div class="modal__dialog" tabindex="-1">
        <form method="post" action="<?= e(url('criteria/subcriteria')) ?>">
            <?= csrf_field() ?><input type="hidden" name="id">
            <div class="modal__head">
                <div><h3 id="sub-title">Ubah rubrik skor</h3><p data-bind="code"></p></div>
                <button type="button" class="btn btn--ghost btn--icon modal__close" data-modal-close aria-label="Tutup"><?= icon('x') ?></button>
            </div>
            <div class="modal__body stack stack--sm">
                <?php for ($score = 1; $score <= 5; $score++): ?>
                    <div class="field"><label class="field__label" for="sub-<?= $score ?>">Skor <?= $score ?></label>
                        <input class="input" id="sub-<?= $score ?>" name="labels[<?= $score ?>]" maxlength="80" required></div>
                <?php endfor; ?>
            </div>
            <div class="modal__foot">
                <button type="button" class="btn btn--secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn--primary">Simpan rubrik</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
