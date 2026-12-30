<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<div class="card" style="margin-bottom:14px;">
    <strong style="display:block;font-size:13px;margin-bottom:10px;"><i class="fa-solid fa-map-location-dot" style="color:var(--teal);"></i> Tambah Wilayah / Kabupaten Baru</strong>
    <form method="post" action="<?= base_url('admin/zones/save') ?>" style="display:flex;gap:8px;flex-wrap:wrap;align-items:end;">
        <div style="flex:1;min-width:200px;"><label style="font-size:11px;font-weight:600;">Nama Wilayah *</label><input type="text" name="name" required class="inp" placeholder="Contoh: Pinrang / Parepare / Makassar"></div>
        <div style="width:120px;"><label style="font-size:11px;font-weight:600;">Kode</label><input type="text" name="code" class="inp" placeholder="PRG"></div>
        <button type="submit" class="btn btn-primary" style="height:31px;"><i class="fa-solid fa-plus"></i> Tambah Wilayah</button>
    </form>
</div>

<div class="card" style="overflow-x:auto;">
    <strong style="display:block;font-size:13px;margin-bottom:10px;">Daftar Wilayah Operasional (<?= count($zones) ?>)</strong>
    <table class="tbl">
        <thead>
            <tr>
                <th>Wilayah</th>
                <th>Kode</th>
                <th>Jumlah Toko</th>
                <th>Menunggu Approval</th>
                <th>Admin Wilayah</th>
                <th>Status</th>
                <th style="text-align:right;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($zones as $z): ?>
                <tr>
                    <td><strong><?= esc($z['name']) ?></strong><div style="font-size:10.5px;color:var(--muted);"><code><?= esc($z['slug']) ?></code></div></td>
                    <td><code><?= esc($z['code'] ?: '-') ?></code></td>
                    <td><?= (int)$z['store_count'] ?> toko</td>
                    <td>
                        <?php if ((int)$z['pending_count'] > 0): ?>
                            <a href="<?= base_url('admin/stores?zone_id=' . $z['id'] . '&approval=pending') ?>" class="pill pill-amber" style="text-decoration:none;"><?= (int)$z['pending_count'] ?> pending</a>
                        <?php else: ?>
                            <span style="color:var(--muted);">0</span>
                        <?php endif; ?>
                    </td>
                    <td><?= (int)$z['admin_count'] ?> admin</td>
                    <td><?= !empty($z['is_active']) ? '<span class="pill pill-green">AKTIF</span>' : '<span class="pill pill-gray">Nonaktif</span>' ?></td>
                    <td style="text-align:right;">
                        <form method="post" action="<?= base_url('admin/zones/' . $z['id'] . '/toggle') ?>" style="display:inline;">
                            <button type="submit" class="btn <?= !empty($z['is_active']) ? 'btn-warn' : 'btn-ok' ?>">
                                <?= !empty($z['is_active']) ? 'Nonaktifkan' : 'Aktifkan' ?>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>
