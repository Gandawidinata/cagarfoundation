<div class="page-head">
    <div><h2>Pengaturan sistem</h2><p>Aturan seleksi, akun pengguna, dan backup database. Hanya dapat diakses administrator.</p></div>
</div>

<div class="stack">
    <div class="grid grid--1-1">
        <section class="card">
            <div class="card__head"><div><h3>Aturan seleksi</h3><p>Berlaku pada perhitungan SAW berikutnya.</p></div></div>
            <form method="post" action="<?= e(url('settings/rules')) ?>">
                <?= csrf_field() ?>
                <div class="card__body stack stack--sm">
                    <div class="field">
                        <label class="field__label" for="tie_breaker">Pemecah seri</label>
                        <select class="select" id="tie_breaker" name="tie_breaker">
                            <?php foreach ($tieBreakers as $key => $label): ?><option value="<?= e($key) ?>"<?= $rules['tie_breaker'] === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                        </select>
                        <span class="field__hint">Nilai preferensi yang sama selalu memperoleh peringkat sama. Pemecah seri hanya menentukan urutan dan siapa yang masuk batas kuota.</span>
                    </div>
                    <div class="field">
                        <label class="field__label" for="min_c5_score">Batas minimum kesesuaian barang (C5)</label>
                        <select class="select" id="min_c5_score" name="min_c5_score">
                            <?php for ($i = 1; $i <= 5; $i++): ?><option value="<?= $i ?>"<?= $rules['min_c5_score'] === $i ? ' selected' : '' ?>><?= $i ?><?= $i === 1 ? ' — tanpa pembatasan' : '' ?></option><?php endfor; ?>
                        </select>
                        <span class="field__hint">Alternatif dengan skor C5 di bawah batas ini dikeluarkan sebelum perhitungan.</span>
                    </div>
                    <div class="form-grid">
                        <div class="field">
                            <label class="field__label" for="session_timeout_minutes">Batas sesi tanpa aktivitas (menit)</label>
                            <input class="input num" type="number" id="session_timeout_minutes" name="session_timeout_minutes" min="5" max="480" value="<?= e($timeout) ?>" required>
                        </div>
                        <div class="field">
                            <label class="field__label" for="signatory_name">Nama pengurus pada laporan</label>
                            <input class="input" id="signatory_name" name="signatory_name" maxlength="80" value="<?= e($signatory) ?>" placeholder="Kosongkan untuk diisi tangan">
                        </div>
                    </div>
                    <div class="form-actions" style="margin-top: var(--s-2)"><button type="submit" class="btn btn--primary">Simpan aturan</button></div>
                </div>
            </form>
        </section>

        <section class="card">
            <div class="card__head">
                <div><h3>Backup database</h3><p>Salinan konsisten berkas SQLite, disimpan di storage/backups.</p></div>
                <form method="post" action="<?= e(url('settings/backup')) ?>"><?= csrf_field() ?>
                    <button type="submit" class="btn btn--secondary btn--sm" data-loading-text="Membuat…"><?= icon('database-backup') ?><span data-label>Buat backup</span></button></form>
            </div>
            <?php if ($backups): ?>
                <div class="table-wrap">
                    <table class="table table--dense">
                        <thead><tr><th>Berkas</th><th class="num">Ukuran</th><th>Dibuat</th><th><span class="sr-only">Tindakan</span></th></tr></thead>
                        <tbody>
                        <?php foreach (array_slice($backups, 0, 8) as $b): ?>
                            <tr>
                                <td class="small"><?= e($b['name']) ?></td>
                                <td class="num"><?= num($b['size'] / 1024, 0) ?> KB</td>
                                <td class="nowrap"><?= e(date_id(date('Y-m-d H:i:s', $b['time']), true)) ?></td>
                                <td><div class="table__actions">
                                    <a class="btn btn--ghost btn--icon" href="<?= e(url('settings/backup/download', ['file' => $b['name']])) ?>" aria-label="Unduh <?= e($b['name']) ?>" title="Unduh"><?= icon('download') ?></a>
                                    <button type="button" class="btn btn--ghost btn--icon" data-modal-open="#restore-modal" data-fill-file="<?= e($b['name']) ?>" aria-label="Pulihkan dari <?= e($b['name']) ?>" title="Pulihkan"><?= icon('history') ?></button>
                                </div></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty"><?= icon('database') ?><h4>Belum ada backup</h4><p>Buat backup sebelum mengubah bobot, mengimpor data dalam jumlah besar, atau memindahkan aplikasi.</p></div>
            <?php endif; ?>
        </section>
    </div>

    <section class="card">
        <div class="card__head">
            <div><h3>Akun pengguna</h3><p>Tiga peran: Administrator, Petugas Penilai, dan Pengurus.</p></div>
            <button type="button" class="btn btn--secondary btn--sm" data-modal-open="#user-modal"><?= icon('user-plus') ?>Akun baru</button>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Nama pengguna</th><th>Nama lengkap</th><th>Peran</th><th>Status</th><th>Kata sandi</th><th>Masuk terakhir</th><th><span class="sr-only">Tindakan</span></th></tr></thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td class="code"><?= e($u['username']) ?></td>
                        <td><?= e($u['full_name']) ?></td>
                        <td><?= e(ROLE_LABELS[$u['role']]) ?></td>
                        <td><?= (int) $u['is_active'] ? status_tag('layak', ['layak' => 'Aktif']) : status_tag('menunggu', ['menunggu' => 'Nonaktif']) ?></td>
                        <td><?= (int) $u['must_change_password'] ? status_tag('direkomendasikan', ['direkomendasikan' => 'Perlu diganti']) : status_tag('layak', ['layak' => 'Sudah diganti']) ?></td>
                        <td class="nowrap"><?= e(date_id($u['last_login_at'], true)) ?></td>
                        <td><div class="table__actions">
                            <button type="button" class="btn btn--ghost btn--icon" data-modal-open="#user-edit-modal" aria-label="Ubah akun <?= e($u['username']) ?>" title="Ubah akun"
                                    data-fill-id="<?= (int) $u['id'] ?>" data-fill-username="<?= e($u['username']) ?>" data-fill-full_name="<?= e($u['full_name']) ?>"
                                    data-fill-role="<?= e($u['role']) ?>" data-fill-is_active="<?= (int) $u['is_active'] ?>"><?= icon('pencil') ?></button>
                            <button type="button" class="btn btn--ghost btn--icon" data-modal-open="#user-reset-modal" aria-label="Atur ulang kata sandi <?= e($u['username']) ?>" title="Atur ulang kata sandi"
                                    data-fill-id="<?= (int) $u['id'] ?>" data-fill-username="<?= e($u['username']) ?>"><?= icon('key-round') ?></button>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <div class="card__head"><div><h3>Log audit</h3><p>Lima belas catatan terakhir, termasuk percobaan masuk dan akses yang ditolak.</p></div></div>
        <div class="table-wrap">
            <table class="table table--dense">
                <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Keterangan</th><th>Alamat IP</th></tr></thead>
                <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr><td class="nowrap"><?= e(date_id($log['created_at'], true)) ?></td><td><?= e($log['full_name'] ?? '–') ?></td>
                        <td class="small"><?= e($log['action']) ?></td><td><?= e($log['description']) ?></td><td class="num small"><?= e($log['ip_address']) ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$logs): ?><tr><td colspan="5" class="muted">Belum ada catatan.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<div class="modal" id="user-modal" role="dialog" aria-modal="true" aria-labelledby="user-title" aria-hidden="true">
    <div class="modal__scrim"></div>
    <div class="modal__dialog" tabindex="-1">
        <form method="post" action="<?= e(url('settings/users/store')) ?>" autocomplete="off">
            <?= csrf_field() ?>
            <div class="modal__head"><div><h3 id="user-title">Akun baru</h3><p>Pengguna diminta mengganti kata sandi saat pertama masuk.</p></div>
                <button type="button" class="btn btn--ghost btn--icon modal__close" data-modal-close aria-label="Tutup"><?= icon('x') ?></button></div>
            <div class="modal__body"><div class="form-grid">
                <div class="field"><label class="field__label" for="u-username">Nama pengguna<span class="req">*</span></label><input class="input" id="u-username" name="username" maxlength="30" required autocapitalize="none" spellcheck="false"></div>
                <div class="field"><label class="field__label" for="u-role">Peran<span class="req">*</span></label>
                    <select class="select" id="u-role" name="role"><?php foreach (ROLE_LABELS as $key => $label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?></select></div>
                <div class="field span-2"><label class="field__label" for="u-name">Nama lengkap<span class="req">*</span></label><input class="input" id="u-name" name="full_name" maxlength="80" required></div>
                <div class="field span-2"><label class="field__label" for="u-password">Kata sandi awal<span class="req">*</span></label><input class="input" type="password" id="u-password" name="password" minlength="10" required autocomplete="new-password">
                    <span class="field__hint">Minimal 10 karakter, memuat huruf dan angka.</span></div>
            </div></div>
            <div class="modal__foot"><button type="button" class="btn btn--secondary" data-modal-close>Batal</button><button type="submit" class="btn btn--primary">Buat akun</button></div>
        </form>
    </div>
</div>

<div class="modal" id="user-edit-modal" role="dialog" aria-modal="true" aria-labelledby="user-edit-title" aria-hidden="true">
    <div class="modal__scrim"></div>
    <div class="modal__dialog" tabindex="-1">
        <form method="post" action="<?= e(url('settings/users/update')) ?>">
            <?= csrf_field() ?><input type="hidden" name="id">
            <div class="modal__head"><div><h3 id="user-edit-title">Ubah akun</h3><p>@<span data-bind="username"></span></p></div>
                <button type="button" class="btn btn--ghost btn--icon modal__close" data-modal-close aria-label="Tutup"><?= icon('x') ?></button></div>
            <div class="modal__body stack stack--sm">
                <div class="field"><label class="field__label" for="ue-name">Nama lengkap</label><input class="input" id="ue-name" name="full_name" maxlength="80" required></div>
                <div class="field"><label class="field__label" for="ue-role">Peran</label>
                    <select class="select" id="ue-role" name="role"><?php foreach (ROLE_LABELS as $key => $label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?></select></div>
                <label class="row small"><input type="checkbox" name="is_active" value="1"> Akun aktif dan dapat masuk ke sistem</label>
            </div>
            <div class="modal__foot"><button type="button" class="btn btn--secondary" data-modal-close>Batal</button><button type="submit" class="btn btn--primary">Simpan</button></div>
        </form>
    </div>
</div>

<div class="modal" id="user-reset-modal" role="dialog" aria-modal="true" aria-labelledby="user-reset-title" aria-hidden="true">
    <div class="modal__scrim"></div>
    <div class="modal__dialog" tabindex="-1">
        <form method="post" action="<?= e(url('settings/users/reset')) ?>" autocomplete="off">
            <?= csrf_field() ?><input type="hidden" name="id">
            <div class="modal__head"><div><h3 id="user-reset-title">Atur ulang kata sandi</h3><p>@<span data-bind="username"></span></p></div>
                <button type="button" class="btn btn--ghost btn--icon modal__close" data-modal-close aria-label="Tutup"><?= icon('x') ?></button></div>
            <div class="modal__body"><div class="field"><label class="field__label" for="ur-password">Kata sandi sementara</label>
                <input class="input" type="password" id="ur-password" name="password" minlength="10" required autocomplete="new-password">
                <span class="field__hint">Minimal 10 karakter, memuat huruf dan angka. Pengguna diminta menggantinya saat masuk.</span></div></div>
            <div class="modal__foot"><button type="button" class="btn btn--secondary" data-modal-close>Batal</button><button type="submit" class="btn btn--primary">Atur ulang</button></div>
        </form>
    </div>
</div>

<div class="modal" id="restore-modal" role="dialog" aria-modal="true" aria-labelledby="restore-title" aria-hidden="true">
    <div class="modal__scrim"></div>
    <div class="modal__dialog" tabindex="-1">
        <form method="post" action="<?= e(url('settings/backup/restore')) ?>" autocomplete="off">
            <?= csrf_field() ?><input type="hidden" name="file">
            <div class="modal__head"><div><h3 id="restore-title">Pulihkan database</h3><p data-bind="file"></p></div>
                <button type="button" class="btn btn--ghost btn--icon modal__close" data-modal-close aria-label="Tutup"><?= icon('x') ?></button></div>
            <div class="modal__body stack stack--sm">
                <div class="notice notice--danger"><?= icon('triangle-alert') ?><div>Seluruh data saat ini digantikan isi backup ini. Salinan kondisi sekarang dibuat otomatis lebih dulu (berakhiran <strong>-prarestore</strong>).</div></div>
                <div class="field"><label class="field__label" for="restore-confirm">Ketik PULIHKAN untuk melanjutkan</label>
                    <input class="input" id="restore-confirm" name="confirm" required pattern="PULIHKAN" autocapitalize="characters"></div>
            </div>
            <div class="modal__foot"><button type="button" class="btn btn--secondary" data-modal-close>Batal</button><button type="submit" class="btn btn--danger-solid">Pulihkan database</button></div>
        </form>
    </div>
</div>
