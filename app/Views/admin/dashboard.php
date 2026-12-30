<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<?php
    $db = \Config\Database::connect();
    $suspendedStores = (int)$db->table('stores')->where('is_active', 0)->countAllResults();
    $totalUsers = (int)$db->table('users')->countAllResults();
    $enabledShips = $db->tableExists('shipping_methods')
        ? (int)$db->table('shipping_methods')->where('is_enabled', 1)->countAllResults()
        : 0;
?>

<?php if (!empty($isSeller) && !empty($sellerStoreStatus) && ($sellerStoreStatus['approval_status'] ?? 'approved') === 'pending'): ?>
    <div class="alert" style="background:#fffbeb;border:1px solid #fcd34d;color:#92400e;">
        <i class="fa-solid fa-clock"></i> <strong>Menunggu Approval Admin Wilayah:</strong> Toko <strong><?= esc($sellerStoreStatus['name']) ?></strong> sedang direview. Anda sudah bisa menyiapkan produk, namun toko akan tampil ke pembeli setelah disetujui.
    </div>
<?php elseif (!empty($isSeller) && !empty($sellerStoreStatus) && (($sellerStoreStatus['status'] ?? 'active') === 'suspended')): ?>
    <div class="alert alert-error">
        <i class="fa-solid fa-ban"></i> <strong>Toko Anda sedang di-SUSPEND:</strong> <?= esc($sellerStoreStatus['suspend_reason'] ?: 'Hubungi Admin Wilayah untuk informasi lebih lanjut.') ?>
    </div>
<?php endif; ?>

<?php if (empty($isSeller) && !$maijekReady): ?>
    <div class="alert alert-error" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
        <span><i class="fa-solid fa-plug"></i> <strong>Integrasi API Maijek belum lengkap:</strong> Isi <code>api_key</code> &amp; <code>webhook_secret</code> dari <code>maijek.polman.id/admin/api-partners</code>.</span>
        <a href="<?= base_url('admin/settings') ?>" class="btn btn-danger">Buka Pengaturan</a>
    </div>
<?php endif; ?>

<div class="kpi-grid">
    <div class="kpi">
        <div class="kpi-label">Total Pesanan</div>
        <div class="kpi-val"><?= (int)$stats['total_orders'] ?></div>
    </div>
    <div class="kpi">
        <div class="kpi-label">Order Maijek Instan</div>
        <div class="kpi-val" style="color:var(--teal-dark);"><?= (int)$stats['maijek_orders'] ?></div>
    </div>
    <div class="kpi">
        <div class="kpi-label">Toko / Seller</div>
        <div class="kpi-val"><?= (int)$stats['total_stores'] ?> <span style="font-size:11px;font-weight:600;color:#be123c;"><?= $suspendedStores > 0 ? "($suspendedStores suspend)" : '' ?></span></div>
    </div>
    <div class="kpi">
        <div class="kpi-label">Produk Aktif</div>
        <div class="kpi-val"><?= (int)$stats['total_products'] ?></div>
    </div>
    <div class="kpi">
        <div class="kpi-label">Total Pengguna</div>
        <div class="kpi-val"><?= $totalUsers ?></div>
    </div>
    <div class="kpi">
        <div class="kpi-label">Ekspedisi Aktif</div>
        <div class="kpi-val" style="color:#0369a1;"><?= $enabledShips ?></div>
    </div>
</div>

<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;">
    <a href="<?= base_url('admin/stores') ?>" class="btn btn-primary"><i class="fa-solid fa-store"></i> Kelola / Suspend Seller</a>
    <a href="<?= base_url('admin/shipping') ?>" class="btn"><i class="fa-solid fa-truck-fast"></i> Atur Ekspedisi</a>
    <a href="<?= base_url('admin/products') ?>" class="btn"><i class="fa-solid fa-plus"></i> Tambah Produk</a>
    <a href="<?= base_url('admin/users') ?>" class="btn"><i class="fa-solid fa-users"></i> Kelola Pengguna</a>
    <a href="<?= base_url('admin/chat') ?>" class="btn"><i class="fa-solid fa-comments"></i> Inbox Chat <?= !empty($stats['unread_chats']) ? '(' . (int)$stats['unread_chats'] . ')' : '' ?></a>
</div>

<div class="card" style="overflow-x:auto;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
        <strong style="font-size:13.5px;">Pesanan Masuk Terbaru</strong>
        <a href="<?= base_url('admin/orders') ?>" class="btn">Lihat Semua</a>
    </div>
    <?php if (empty($orders)): ?>
        <div style="font-size:12px;color:var(--muted);padding:16px 0;">Belum ada pesanan masuk.</div>
    <?php else: ?>
        <table class="tbl">
            <thead>
                <tr>
                    <th>Invoice &amp; Toko</th>
                    <th>Penerima</th>
                    <th>Ekspedisi &amp; Total</th>
                    <th>Resi / Driver</th>
                    <th>Status</th>
                    <th style="text-align:right;">Aksi Kurir</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td>
                            <a href="<?= base_url('track/' . $o['invoice_no']) ?>" target="_blank" style="font-weight:700;color:var(--teal-dark);text-decoration:none;"><?= esc($o['invoice_no']) ?></a>
                            <div style="font-size:11px;color:var(--muted);"><?= esc($o['store_name']) ?></div>
                        </td>
                        <td><?= esc($o['recipient_name']) ?><div style="font-size:11px;color:var(--muted);"><?= esc($o['recipient_phone']) ?></div></td>
                        <td>
                            <strong><?= esc($o['courier_name']) ?></strong>
                            <div style="font-size:11px;color:var(--teal-dark);">Rp <?= number_format((float)$o['total_amount'], 0, ',', '.') ?></div>
                        </td>
                        <td>
                            <code><?= esc($o['tracking_code'] ?: '-') ?></code>
                            <?php if (!empty($o['driver_name'])): ?>
                                <div style="font-size:11px;color:#0f766e;"><?= esc($o['driver_name']) ?> (<?= esc($o['driver_plate']) ?>)</div>
                            <?php endif; ?>
                        </td>
                        <td><span class="pill pill-blue"><?= esc($o['order_status']) ?></span></td>
                        <td style="text-align:right;white-space:nowrap;">
                            <?php if ($o['courier_code'] === 'maijek' && empty($o['tracking_code'])): ?>
                                <form action="<?= base_url('admin/orders/' . $o['id'] . '/call-maijek') ?>" method="post" style="display:inline;">
                                    <button type="submit" class="btn btn-primary">Panggil Maijek</button>
                                </form>
                            <?php elseif ($o['courier_code'] !== 'maijek' && empty($o['tracking_code'])): ?>
                                <form action="<?= base_url('admin/orders/' . $o['id'] . '/tracking') ?>" method="post" style="display:inline-flex;gap:4px;">
                                    <input type="text" name="tracking_code" placeholder="Input resi" required class="inp" style="width:105px;padding:4px 7px;">
                                    <button type="submit" class="btn btn-primary">Simpan</button>
                                </form>
                            <?php else: ?>
                                <a href="<?= base_url('track/' . $o['invoice_no']) ?>" target="_blank" class="btn">Lacak</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
