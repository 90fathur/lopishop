<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<div class="card" style="margin-bottom:14px;">
    <form method="get" action="<?= base_url('admin/reports') ?>" style="display:flex;gap:8px;flex-wrap:wrap;align-items:end;">
        <div><label style="font-size:11px;font-weight:600;">Dari Tanggal</label><input type="date" name="from" value="<?= esc($from) ?>" class="inp"></div>
        <div><label style="font-size:11px;font-weight:600;">Sampai Tanggal</label><input type="date" name="to" value="<?= esc($to) ?>" class="inp"></div>
        <?php if ($myZone === null): ?>
            <div><label style="font-size:11px;font-weight:600;">Wilayah</label>
                <select name="zone_id" class="inp">
                    <option value="">Semua Wilayah</option>
                    <?php foreach ($zones as $z): ?>
                        <option value="<?= (int)$z['id'] ?>" <?= (int)($zoneFilter ?? 0) === (int)$z['id'] ? 'selected' : '' ?>><?= esc($z['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <button type="submit" class="btn btn-primary" style="height:31px;"><i class="fa-solid fa-filter"></i> Filter</button>
        <a href="<?= base_url('admin/reports/csv?from=' . urlencode($from) . '&to=' . urlencode($to) . ($zoneFilter ? '&zone_id=' . $zoneFilter : '')) ?>" class="btn btn-ok" style="height:31px;">
            <i class="fa-solid fa-file-csv"></i> Export CSV / Excel
        </a>
    </form>
</div>

<div class="kpi-grid">
    <div class="kpi"><div class="kpi-label">Jumlah Transaksi</div><div class="kpi-val"><?= (int)$summary['count'] ?></div></div>
    <div class="kpi"><div class="kpi-label">Total Omzet (Bruto)</div><div class="kpi-val">Rp <?= number_format((float)$summary['gross'], 0, ',', '.') ?></div></div>
    <div class="kpi"><div class="kpi-label">Komisi Platform</div><div class="kpi-val" style="color:#16a34a;">Rp <?= number_format((float)$summary['commission'], 0, ',', '.') ?></div></div>
    <div class="kpi"><div class="kpi-label">Hak Bersih Seller</div><div class="kpi-val" style="color:var(--teal-dark);">Rp <?= number_format((float)$summary['seller_net'], 0, ',', '.') ?></div></div>
</div>

<div class="card">
    <table class="tbl">
        <thead><tr><th>Invoice</th><th>Tanggal</th><th>Wilayah / Toko</th><th>Pembayaran</th><th>Status</th><th>Total</th><th>Komisi</th><th>Bersih Seller</th></tr></thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:16px;">Tidak ada transaksi pada rentang tanggal ini.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $o): ?>
                <tr>
                    <td><code><strong><?= esc($o['invoice_no']) ?></strong></code></td>
                    <td style="font-size:11px;"><?= esc(substr((string)$o['created_at'], 0, 16)) ?></td>
                    <td><strong><?= esc($o['store_name']) ?></strong><div style="font-size:10.5px;color:var(--muted);"><?= esc($o['zone_name'] ?: '-') ?></div></td>
                    <td><span class="pill pill-gray"><?= esc($o['payment_method']) ?></span></td>
                    <td><span class="pill pill-blue"><?= esc($o['order_status']) ?></span></td>
                    <td><strong>Rp <?= number_format((float)$o['total_amount'], 0, ',', '.') ?></strong></td>
                    <td style="color:#16a34a;">Rp <?= number_format((float)($o['platform_fee_amount'] ?? 0), 0, ',', '.') ?></td>
                    <td>Rp <?= number_format((float)($o['seller_net_amount'] ?? 0), 0, ',', '.') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>
