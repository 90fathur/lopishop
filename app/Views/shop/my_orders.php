<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px;flex-wrap:wrap;">
    <div>
        <h1 style="margin:0;font-size:1.35rem;"><i class="fa-solid fa-box-open" style="color:var(--teal);"></i> Pesanan Saya</h1>
        <div style="font-size:0.82rem;color:var(--muted);">Pantau status pengiriman, resi kurir, &amp; beri ulasan produk</div>
    </div>
    <a href="<?= base_url('/') ?>" class="btn-outline" style="padding:7px 14px;font-size:0.82rem;">Lanjut Belanja</a>
</div>

<?php if (empty($orders)): ?>
    <div class="card" style="text-align:center;padding:48px;color:var(--muted);">
        <i class="fa-solid fa-bag-shopping" style="font-size:2.5rem;color:#cbd5e1;margin-bottom:10px;"></i>
        <div style="font-weight:700;color:var(--navy);margin-bottom:4px;">Belum ada pesanan</div>
        <div style="font-size:0.84rem;margin-bottom:14px;">Yuk temukan produk lokal favoritmu di LopiShop!</div>
        <a href="<?= base_url('/') ?>" class="btn-primary">Mulai Belanja</a>
    </div>
<?php else: ?>
    <div style="display:flex;flex-direction:column;gap:14px;">
        <?php foreach ($orders as $o): ?>
            <?php
                $st = (string)$o['order_status'];
                $stColor = match ($st) {
                    'completed' => ['bg' => '#dcfce7', 'tx' => '#166534', 'lbl' => 'Selesai'],
                    'cancelled' => ['bg' => '#fee2e2', 'tx' => '#991b1b', 'lbl' => 'Dibatalkan'],
                    'shipped', 'searching_driver' => ['bg' => '#dbeafe', 'tx' => '#1e40af', 'lbl' => $st === 'shipped' ? 'Dikirim' : 'Cari Driver Maijek'],
                    'processing', 'paid' => ['bg' => '#fef3c7', 'tx' => '#92400e', 'lbl' => ucfirst($st)],
                    default => ['bg' => '#f1f5f9', 'tx' => '#475569', 'lbl' => 'Menunggu Diproses'],
                };
            ?>
            <div class="card" style="padding:16px;">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;padding-bottom:10px;border-bottom:1px solid #f1f5f9;margin-bottom:10px;">
                    <div>
                        <strong style="font-size:0.9rem;"><?= esc($o['invoice_no']) ?></strong>
                        <span style="font-size:0.76rem;color:var(--muted);margin-left:6px;"><i class="fa-solid fa-store"></i> <?= esc($o['store_name']) ?></span>
                    </div>
                    <span style="padding:3px 10px;border-radius:999px;font-size:0.72rem;font-weight:800;background:<?= $stColor['bg'] ?>;color:<?= $stColor['tx'] ?>;">
                        <?= esc($stColor['lbl']) ?>
                    </span>
                </div>

                <?php foreach ($o['items'] as $it): ?>
                    <div style="display:flex;align-items:center;gap:12px;margin-bottom:8px;">
                        <div style="width:52px;height:52px;border-radius:10px;background:#f0fdfa;display:flex;align-items:center;justify-content:center;color:var(--teal);overflow:hidden;flex-shrink:0;">
                            <?php if (!empty($it['product_image'])): ?>
                                <img src="<?= esc($it['product_image']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                            <?php else: ?>
                                <i class="fa-solid fa-bag-shopping"></i>
                            <?php endif; ?>
                        </div>
                        <div style="flex:1;min-width:0;">
                            <div style="font-weight:700;font-size:0.86rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= esc($it['product_name']) ?></div>
                            <div style="font-size:0.75rem;color:var(--muted);"><?= (int)$it['qty'] ?> × Rp <?= number_format((float)$it['price'], 0, ',', '.') ?></div>
                        </div>
                        <?php if ($st === 'completed' && !empty($it['product_slug'])): ?>
                            <a href="<?= base_url('product/' . $it['product_slug']) ?>" class="btn-outline" style="padding:5px 10px;font-size:0.72rem;">Beri Ulasan</a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;padding-top:10px;border-top:1px solid #f1f5f9;margin-top:8px;">
                    <div style="font-size:0.78rem;color:var(--muted);">
                        <strong style="color:var(--navy);"><?= esc($o['courier_name']) ?></strong>
                        <?php if (!empty($o['tracking_code'])): ?>
                            • Resi: <code><?= esc($o['tracking_code']) ?></code>
                        <?php endif; ?>
                        <?php if (!empty($o['driver_name'])): ?>
                            • Driver: <strong style="color:#0f766e;"><?= esc($o['driver_name']) ?></strong>
                        <?php endif; ?>
                        <div style="margin-top:2px;font-size:0.9rem;color:var(--teal-dark);font-weight:800;">Total: Rp <?= number_format((float)$o['total_amount'], 0, ',', '.') ?></div>
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <a href="<?= base_url('track/' . $o['invoice_no']) ?>" class="btn-outline" style="padding:7px 12px;font-size:0.78rem;">
                            <i class="fa-solid fa-location-crosshairs"></i> Lacak
                        </a>
                        <button type="button" class="btn-outline" style="padding:7px 12px;font-size:0.78rem;" onclick="openLopiChat(<?= (int)$o['store_id'] ?>, 0)">
                            <i class="fa-regular fa-comment-dots"></i> Chat Toko
                        </button>
                        <?php if ($st === 'pending'): ?>
                            <form method="post" action="<?= base_url('pesanan-saya/' . $o['id'] . '/batal') ?>" style="display:inline;" onsubmit="return confirm('Batalkan pesanan ini? Stok produk akan dikembalikan.')">
                                <button type="submit" class="btn-outline" style="padding:7px 12px;font-size:0.78rem;border-color:#fca5a5;color:#dc2626;">
                                    <i class="fa-solid fa-ban"></i> Batalkan
                                </button>
                            </form>
                        <?php endif; ?>
                        <?php if (in_array($st, ['shipped', 'processing', 'searching_driver'], true)): ?>
                            <form method="post" action="<?= base_url('pesanan-saya/' . $o['id'] . '/selesai') ?>" style="display:inline;" onsubmit="return confirm('Konfirmasi bahwa pesanan sudah diterima dengan baik?')">
                                <button type="submit" class="btn-primary" style="padding:7px 12px;font-size:0.78rem;">
                                    <i class="fa-solid fa-check"></i> Pesanan Diterima
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
