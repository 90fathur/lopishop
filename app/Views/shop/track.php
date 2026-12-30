<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="card" style="max-width:760px;margin:0 auto;">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;border-bottom:1px solid var(--border);padding-bottom:14px;margin-bottom:16px;">
        <div>
            <div style="font-size:0.78rem;color:var(--muted);">Invoice Pesanan</div>
            <h1 style="margin:2px 0;font-size:1.35rem;"><?= esc($order['invoice_no']) ?></h1>
            <div style="font-size:0.84rem;color:var(--muted);"><?= esc($order['store_name']) ?> • <?= esc($order['courier_name']) ?></div>
        </div>
        <div style="text-align:right;">
            <span style="display:inline-block;padding:5px 12px;border-radius:999px;background:#ccfbf1;color:#0f766e;font-weight:700;font-size:0.8rem;">
                <?= strtoupper(esc($order['order_status'])) ?>
            </span>
            <div style="font-size:1.15rem;font-weight:800;margin-top:6px;">Rp <?= number_format((float)$order['total_amount'], 0, ',', '.') ?></div>
        </div>
    </div>

    <div style="background:#f8fafc;border:1px solid var(--border);border-radius:10px;padding:14px;margin-bottom:16px;font-size:0.86rem;">
        <div><strong>Resi / Tracking:</strong> <code><?= esc($shipment['tracking_code'] ?: 'Menunggu pickup / input resi') ?></code></div>
        <div style="margin-top:4px;"><strong>Status Kurir:</strong> <?= strtoupper(esc($shipment['status'] ?? 'waiting_pickup')) ?></div>
        <?php if (!empty($shipment['driver_name'])): ?>
            <div style="margin-top:8px;padding-top:8px;border-top:1px dashed #cbd5e1;">
                <strong><i class="fa-solid fa-motorcycle" style="color:var(--teal);"></i> Kurir Maijek:</strong>
                <?= esc($shipment['driver_name']) ?> (<?= esc($shipment['driver_plate'] ?: '-') ?>) • HP: <?= esc($shipment['driver_phone'] ?: '-') ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($shipment['proof_pickup_url']) || !empty($shipment['proof_delivery_url'])): ?>
            <div style="margin-top:10px;display:flex;gap:10px;flex-wrap:wrap;">
                <?php if (!empty($shipment['proof_pickup_url'])): ?>
                    <a href="<?= esc($shipment['proof_pickup_url']) ?>" target="_blank" style="color:var(--teal-dark);font-weight:700;">Lihat Foto Ambil</a>
                <?php endif; ?>
                <?php if (!empty($shipment['proof_delivery_url'])): ?>
                    <a href="<?= esc($shipment['proof_delivery_url']) ?>" target="_blank" style="color:var(--teal-dark);font-weight:700;">Lihat Foto Terima</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <h3 style="margin:0 0 8px;font-size:0.95rem;">Produk</h3>
    <?php foreach ($items as $it): ?>
        <div style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid #f1f5f9;font-size:0.86rem;">
            <span><?= (int)$it['qty'] ?>x <?= esc($it['product_name']) ?></span>
            <strong>Rp <?= number_format((float)$it['subtotal'], 0, ',', '.') ?></strong>
        </div>
    <?php endforeach; ?>
    <div style="display:flex;justify-content:space-between;padding:8px 0;font-size:0.86rem;color:var(--muted);">
        <span>Ongkos Kirim (<?= esc($order['courier_name']) ?>)</span>
        <span>Rp <?= number_format((float)$order['shipping_fee'], 0, ',', '.') ?></span>
    </div>
</div>
<?= $this->endSection() ?>
