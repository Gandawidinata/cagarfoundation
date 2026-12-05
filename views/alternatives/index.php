<?php
$canManage = Auth::can('alternatives.manage');
$query = array_filter([
    'q' => $filters['q'], 'batch_id' => $filters['batch'] ?: '', 'status' => $filters['status'],
    'archived' => $filters['archived'] ? '1' : '', 'sort' => $filters['sort'], 'dir' => $filters['dir'],
], fn ($v) => $v !== '' && $v !== null);
$sortLink = function (string $key, string $label) use ($query, $filters): string {
    $active = $filters['sort'] === $key;
    $dir = $active && strtolower($filters['dir']) === 'asc' ? 'desc' : 'asc';
    $cls = 'th-sort' . ($active ? ' is-active' . (strtolower($filters['dir']) === 'desc' ? ' is-desc' : '') : '');
    return '<a class="' . $cls . '" href="' . e(url('alternatives', array_merge($query, ['sort' => $key, 'dir' => $dir]))) . '"'
        . ($active ? ' aria-sort="' . (strtolower($filters['dir']) === 'desc' ? 'descending' : 'ascending') . '"' : '') . '>'
        . e($label) . icon('arrow-up') . '</a>';
};
$hasFilter = $filters['q'] !== '' || $filters['batch'] || $filters['status'] !== '';
?>
<div class="page-head">
    <div>
        <h2><?= $filters['archived'] ? 'Arsip calon penerima' : 'Calon penerima donasi' ?></h2>
        <p><?= (int) $counts['total'] ?> data aktif · <?= (int) $counts['layak'] ?> layak · <?= (int) $counts['menunggu'] ?> menunggu verifikasi · <?= (int) $counts['tidak_layak'] ?> tidak layak</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--secondary" href="<?= e(url('alternatives/export', $query)) ?>"><?= icon('download') ?>Ekspor CSV</a>
        <?php if ($canManage): ?>
            <button type="button" class="btn btn--secondary" data-modal-open="#import-modal"><?= icon('upload') ?>Impor CSV</button>
            <a class="btn btn--primary" href="<?= e(url('alternatives/create')) ?>"><?= icon('plus') ?>Tambah data</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($importErrors): ?>
    <div class="notice notice--danger" role="alert" style="margin-bottom: var(--s-6)">
        <?= icon('circle-alert') ?>
        <div><strong>Impor CSV dibatalkan.</strong> Perbaiki baris berikut lalu unggah ulang berkasnya.
            <ul><?php foreach ($importErrors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?></ul>
        </div>
    </div>
<?php endif; ?>

<section class="card">
    <form method="get" class="toolbar" role="search">
        <input type="hidden" name="r" value="alternatives">
        <?php if ($filters['archived']): ?><input type="hidden" name="archived" value="1"><?php endif; ?>
        <div class="input-group">
            <?= icon('search') ?>
            <label class="sr-only" for="q">Cari kode, identitas, atau jenis kebutuhan</label>
            <input class="input input--sm" type="search" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Cari kode atau identitas" maxlength="60">
        </div>
        <label class="sr-only" for="f-batch">Batch donasi</label>
        <select class="select select--sm" id="f-batch" name="batch_id" data-autosubmit>
            <option value="">Semua batch</option>
            <?php foreach ($batches as $b): ?>
                <option value="<?= (int) $b['id'] ?>"<?= $filters['batch'] === (int) $b['id'] ? ' selected' : '' ?>><?= e($b['code']) ?> (<?= (int) $b['alternative_count'] ?>)</option>
            <?php endforeach; ?>
        </select>
        <label class="sr-only" for="f-status">Status kelayakan</label>
        <select class="select select--sm" id="f-status" name="status" data-autosubmit>
            <option value="">Semua status</option>
            <?php foreach (ELIGIBILITY_LABELS as $key => $label): ?>
                <option value="<?= e($key) ?>"<?= $filters['status'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn--secondary btn--sm">Terapkan</button>
        <?php if ($hasFilter): ?>
            <a class="btn btn--ghost btn--sm" href="<?= e(url('alternatives', $filters['archived'] ? ['archived' => 1] : [])) ?>">Hapus filter</a>
        <?php endif; ?>
        <span class="toolbar__spacer"></span>
        <?php if ($canManage): ?>
            <button type="button" class="btn btn--ghost btn--sm" data-modal-open="#batch-modal"><?= icon('folder-plus') ?>Batch baru</button>
        <?php endif; ?>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('alternatives', $filters['archived'] ? [] : ['archived' => 1])) ?>">
            <?= icon($filters['archived'] ? 'arrow-left' : 'archive') ?><?= $filters['archived'] ? 'Data aktif' : 'Arsip' ?>
        </a>
    </form>

    <?php if ($rows): ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th><?= $sortLink('code', 'Kode') ?></th>
                    <th><?= $sortLink('name', 'Identitas') ?></th>
                    <th><?= $sortLink('need_type', 'Kebutuhan barang') ?></th>
                    <th><?= $sortLink('batch', 'Batch') ?></th>
                    <th><?= $sortLink('status', 'Kelayakan') ?></th>
                    <th class="center">Skor</th>
                    <th><?= $sortLink('registered_at', 'Pendataan') ?></th>
                    <th><span class="sr-only">Tindakan</span></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td class="code"><a href="<?= e(url('alternatives/show', ['id' => $row['id']])) ?>"><?= e($row['code']) ?></a></td>
                        <td><?= e($row['name']) ?></td>
                        <td><?= e($row['need_type']) ?></td>
                        <td class="nowrap"><?= e($row['batch_code']) ?></td>
                        <td><?= status_tag($row['eligibility_status'], ELIGIBILITY_LABELS) ?></td>
                        <td class="center num<?= (int) $row['score_count'] < $criteriaCount ? ' cell-empty' : '' ?>"><?= (int) $row['score_count'] ?>/<?= $criteriaCount ?></td>
                        <td class="nowrap"><?= e(date_id($row['registered_at'])) ?></td>
                        <td>
                            <div class="table__actions">
                                <a class="btn btn--ghost btn--icon" href="<?= e(url('alternatives/show', ['id' => $row['id']])) ?>" aria-label="Lihat detail <?= e($row['code']) ?>" title="Detail"><?= icon('eye') ?></a>
                                <?php if ($canManage && !$filters['archived']): ?>
                                    <a class="btn btn--ghost btn--icon" href="<?= e(url('alternatives/edit', ['id' => $row['id']])) ?>" aria-label="Ubah <?= e($row['code']) ?>" title="Ubah"><?= icon('pencil') ?></a>
                                    <form method="post" action="<?= e(url('alternatives/archive')) ?>" data-confirm="Arsipkan <?= e($row['code']) ?>? Data tidak ikut perhitungan sampai dipulihkan." data-confirm-label="Arsipkan">
                                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                        <button type="submit" class="btn btn--ghost btn--icon" aria-label="Arsipkan <?= e($row['code']) ?>" title="Arsipkan"><?= icon('archive') ?></button>
                                    </form>
                                <?php elseif ($canManage): ?>
                                    <form method="post" action="<?= e(url('alternatives/restore')) ?>">
                                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                        <button type="submit" class="btn btn--ghost btn--icon" aria-label="Pulihkan <?= e($row['code']) ?>" title="Pulihkan"><?= icon('archive-restore') ?></button>
                                    </form>
                                    <form method="post" action="<?= e(url('alternatives/delete')) ?>" data-confirm="Hapus permanen <?= e($row['code']) ?> beserta seluruh skor penilaiannya? Tindakan ini tidak dapat dibatalkan." data-confirm-label="Hapus permanen" data-confirm-tone="danger">
                                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                        <button type="submit" class="btn btn--ghost btn--icon" aria-label="Hapus permanen <?= e($row['code']) ?>" title="Hapus permanen"><?= icon('trash-2') ?></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card__foot">
            <span>Menampilkan <?= (int) $pager['from'] ?>–<?= (int) $pager['to'] ?> dari <?= (int) $pager['total'] ?> data</span>
            <?php if ($pager['pages'] > 1): ?>
                <nav class="pager" aria-label="Halaman data">
                    <?php $p = $pager['page']; $link = fn ($n) => e(url('alternatives', array_merge($query, ['page' => $n]))); ?>
                    <?php if ($p > 1): ?><a href="<?= $link($p - 1) ?>" aria-label="Halaman sebelumnya"><?= icon('chevron-left') ?></a><?php else: ?><span class="is-disabled"><?= icon('chevron-left') ?></span><?php endif; ?>
                    <?php for ($n = 1; $n <= $pager['pages']; $n++): ?>
                        <?php if ($n === $p): ?><span class="is-current" aria-current="page"><?= $n ?></span>
                        <?php elseif ($n <= 2 || $n > $pager['pages'] - 2 || abs($n - $p) <= 1): ?><a href="<?= $link($n) ?>"><?= $n ?></a>
                        <?php elseif ($n === 3 || $n === $pager['pages'] - 2): ?><span>…</span><?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($p < $pager['pages']): ?><a href="<?= $link($p + 1) ?>" aria-label="Halaman berikutnya"><?= icon('chevron-right') ?></a><?php else: ?><span class="is-disabled"><?= icon('chevron-right') ?></span><?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="empty">
            <?= icon($hasFilter ? 'search-x' : 'inbox') ?>
            <?php if ($hasFilter): ?>
                <h4>Tidak ada data yang cocok</h4>
                <p>Ubah kata kunci atau hapus filter untuk melihat data lainnya.</p>
                <a class="btn btn--secondary btn--sm" href="<?= e(url('alternatives', $filters['archived'] ? ['archived' => 1] : [])) ?>">Hapus filter</a>
            <?php elseif ($filters['archived']): ?>
                <h4>Arsip kosong</h4>
                <p>Data yang diarsipkan akan tersimpan di sini dan dapat dipulihkan kapan saja.</p>
            <?php else: ?>
                <h4>Belum ada calon penerima</h4>
                <p>Tambahkan data satu per satu atau impor dari berkas CSV.</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>

<?php if ($canManage): ?>
<div class="modal" id="import-modal" role="dialog" aria-modal="true" aria-labelledby="import-title" aria-hidden="true">
    <div class="modal__scrim"></div>
    <div class="modal__dialog" tabindex="-1">
        <form method="post" action="<?= e(url('alternatives/import')) ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="modal__head">
                <div><h3 id="import-title">Impor calon penerima dari CSV</h3><p>Seluruh baris diperiksa lebih dulu. Jika ada satu baris keliru, tidak ada data yang disimpan.</p></div>
                <button type="button" class="btn btn--ghost btn--icon modal__close" data-modal-close aria-label="Tutup"><?= icon('x') ?></button>
            </div>
            <div class="modal__body stack stack--sm">
                <div class="field">
                    <label class="field__label" for="csv">Berkas CSV</label>
                    <input class="input" style="padding-top:8px" type="file" id="csv" name="csv" accept=".csv,text/csv" required data-file-input="#csv-name">
                    <span class="field__hint" id="csv-name">Belum ada berkas dipilih</span>
                </div>
                <div class="notice notice--info">
                    <?= icon('info') ?>
                    <div>Kolom wajib: <strong>kode, identitas, jenis_kebutuhan, kode_batch, tanggal_pendataan</strong> (format tanggal TTTT-BB-HH). Kolom c1–c8 opsional, bernilai 1–5. Ukuran maksimal 1 MB, enkode UTF-8.
                        <br><a href="<?= e(url('alternatives/template')) ?>">Unduh templat CSV</a></div>
                </div>
            </div>
            <div class="modal__foot">
                <button type="button" class="btn btn--secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn--primary" data-loading-text="Memeriksa…"><?= icon('upload') ?><span data-label>Impor</span></button>
            </div>
        </form>
    </div>
</div>

<div class="modal" id="batch-modal" role="dialog" aria-modal="true" aria-labelledby="batch-title" aria-hidden="true">
    <div class="modal__scrim"></div>
    <div class="modal__dialog" tabindex="-1">
        <form method="post" action="<?= e(url('batches/store')) ?>">
            <?= csrf_field() ?>
            <div class="modal__head">
                <div><h3 id="batch-title">Batch donasi baru</h3><p>Satu batch memuat calon penerima untuk jenis barang yang sama.</p></div>
                <button type="button" class="btn btn--ghost btn--icon modal__close" data-modal-close aria-label="Tutup"><?= icon('x') ?></button>
            </div>
            <div class="modal__body">
                <div class="form-grid">
                    <div class="field"><label class="field__label" for="b-code">Kode batch<span class="req">*</span></label>
                        <input class="input" id="b-code" name="code" required maxlength="30" placeholder="BATCH-2026-02"></div>
                    <div class="field"><label class="field__label" for="b-quota">Kuota penerima<span class="req">*</span></label>
                        <input class="input num" id="b-quota" name="quota" type="number" min="0" max="100000" value="0" required></div>
                    <div class="field span-2"><label class="field__label" for="b-name">Nama batch<span class="req">*</span></label>
                        <input class="input" id="b-name" name="name" required maxlength="100"></div>
                    <div class="field span-2"><label class="field__label" for="b-type">Jenis donasi<span class="req">*</span></label>
                        <input class="input" id="b-type" name="donation_type" required maxlength="100" placeholder="Mis. perlengkapan pendidikan"></div>
                    <div class="field span-2"><label class="field__label" for="b-period">Periode</label>
                        <input class="input" id="b-period" name="period_label" maxlength="60" placeholder="Mis. Februari 2027"></div>
                </div>
            </div>
            <div class="modal__foot">
                <button type="button" class="btn btn--secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn--primary">Simpan batch</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
