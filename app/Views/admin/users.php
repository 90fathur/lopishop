<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<div class="card" style="overflow-x:auto;">
    <strong style="display:block;font-size:13px;margin-bottom:10px;">Manajemen Pengguna &amp; Akun Google (<?= count($users) ?>)</strong>
    <table class="tbl">
        <thead>
            <tr>
                <th>Pengguna</th>
                <th>Login Via</th>
                <th>Role</th>
                <th>Wilayah Admin / Toko</th>
                <th>Status</th>
                <th style="text-align:right;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
                <?php $isSusp = ($u['status'] ?? 'active') === 'suspended'; ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <?php if (!empty($u['avatar_url'])): ?>
                                <img src="<?= esc($u['avatar_url']) ?>" alt="" style="width:26px;height:26px;border-radius:50%;object-fit:cover;">
                            <?php else: ?>
                                <i class="fa-solid fa-circle-user" style="font-size:22px;color:#94a3b8;"></i>
                            <?php endif; ?>
                            <div>
                                <strong><?= esc($u['name']) ?></strong>
                                <div style="font-size:11px;color:var(--muted);"><?= esc($u['email']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <?php if (($u['auth_provider'] ?? 'local') === 'google'): ?>
                            <span class="pill pill-blue"><i class="fa-brands fa-google"></i> Google</span>
                        <?php else: ?>
                            <span class="pill pill-gray">Lokal</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="post" action="<?= base_url('admin/users/' . $u['id'] . '/role') ?>" style="display:inline-flex;gap:4px;">
                            <select name="role" class="inp" style="width:105px;padding:3px 6px;font-size:11px;">
                                <option value="customer" <?= $u['role'] === 'customer' ? 'selected' : '' ?>>customer</option>
                                <option value="seller" <?= $u['role'] === 'seller' ? 'selected' : '' ?>>seller</option>
                                <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>admin</option>
                            </select>
                            <button type="submit" class="btn">Ubah</button>
                        </form>
                    </td>
                    <td>
                        <form method="post" action="<?= base_url('admin/users/' . $u['id'] . '/zone') ?>" style="display:inline-flex;gap:4px;">
                            <select name="zone_id" class="inp" style="width:140px;padding:3px 6px;font-size:11px;">
                                <option value="" <?= empty($u['zone_id']) ? 'selected' : '' ?>>Semua Wilayah (Super)</option>
                                <?php foreach ($zones as $z): ?>
                                    <option value="<?= (int)$z['id'] ?>" <?= (int)($u['zone_id'] ?? 0) === (int)$z['id'] ? 'selected' : '' ?>><?= esc($z['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn">Simpan</button>
                        </form>
                    </td>
                    <td>
                        <?= $isSusp ? '<span class="pill pill-red">SUSPENDED</span>' : '<span class="pill pill-green">AKTIF</span>' ?>
                    </td>
                    <td style="text-align:right;">
                        <?php if ((int)$u['id'] !== (int)session()->get('lopi_admin_id')): ?>
                            <form method="post" action="<?= base_url('admin/users/' . $u['id'] . '/status') ?>" style="display:inline;">
                                <button type="submit" class="btn <?= $isSusp ? 'btn-ok' : 'btn-danger' ?>">
                                    <?= $isSusp ? 'Aktifkan' : 'Suspend' ?>
                                </button>
                            </form>
                        <?php else: ?>
                            <span style="font-size:11px;color:var(--muted);">Akun Anda</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>
