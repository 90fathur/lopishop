<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px;">
    <?php foreach (['' => 'Semua', 'pending' => 'Pending', 'paid' => 'Dibayar', 'processing' => 'Diproses', 'searching_driver' => 'Cari Driver', 'shipped' => 'Dikirim', 'completed' => 'Selesai', 'cancelled' => 'Batal'] as $val => $lbl): ?>
        <a href="<?= base_url('admin/orders' . ($val !== '' ? '?status=' . $val : '')) ?>" class="btn <?= ($statusFilter ?? '') === $val ? 'btn-primary' : '' ?>"><?= $lbl ?></a>
    <?php endforeach; ?>
</div>

<div class="card" style="overflow-x:auto;">
    <?php if (empty($orders)): ?>
        <div style="font-size:12px;color:var(--muted);padding:18px 0;">Tidak ada pesanan untuk filter ini.</div>
    <?php else: ?>
        <table class="tbl">
            <thead>
                <tr>
                    <th>Invoice &amp; Toko</th>
                    <th>Penerima</th>
                    <th>Ekspedisi &amp; Total</th>
                    <th>Resi / Driver</th>
                    <th>Ubah Status</th>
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
                        <td><strong><?= esc($o['courier_name']) ?></strong><div style="font-size:11px;color:var(--teal-dark);">Rp <?= number_format((float)$o['total_amount'], 0, ',', '.') ?></div></td>
                        <td><code><?= esc($o['tracking_code'] ?: '-') ?></code><?php if (!empty($o['driver_name'])): ?><div style="font-size:11px;color:#0f766e;"><?= esc($o['driver_name']) ?></div><?php endif; ?></td>
                        <td>
                            <form method="post" action="<?= base_url('admin/orders/' . $o['id'] . '/status') ?>" style="display:inline-flex;gap:4px;">
                                <select name="order_status" class="inp" style="width:120px;padding:3px 6px;font-size:11px;">
                                    <?php foreach (['pending','paid','processing','searching_driver','shipped','completed','cancelled'] as $st): ?>
                                        <option value="<?= $st ?>" <?= $o['order_status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn">Simpan</button>
                            </form>
                        </td>
                        <td style="text-align:right;white-space:nowrap;">
                            <?php if ($o['courier_code'] === 'maijek' && empty($o['tracking_code'])): ?>
                                <form action="<?= base_url('admin/orders/' . $o['id'] . '/call-maijek') ?>" method="post" style="display:inline;">
                                    <button type="submit" class="btn btn-primary">Panggil Maijek</button>
                                </form>
                            <?php elseif ($o['courier_code'] !== 'maijek' && empty($o['tracking_code'])): ?>
                                <form action="<?= base_url('admin/orders/' . $o['id'] . '/tracking') ?>" method="post" style="display:inline-flex;gap:4px;">
                                    <input type="text" name="tracking_code" placeholder="Input resi" required class="inp" style="width:95px;padding:3px 6px;font-size:11px;">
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
