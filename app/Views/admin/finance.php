<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<div class="kpi-grid">
    <div class="kpi">
        <div class="kpi-label"><?= !empty($isSeller) ? 'Saldo Toko Saya' : 'Total Saldo Semua Toko' ?></div>
        <div class="kpi-val" style="color:var(--teal-dark);">Rp <?= number_format((float)$totalBalance, 0, ',', '.') ?></div>
    </div>
    <?php if (empty($isSeller)): ?>
        <div class="kpi">
            <div class="kpi-label">Total Komisi Platform</div>
            <div class="kpi-val" style="color:#16a34a;">Rp <?= number_format((float)$totalCommission, 0, ',', '.') ?></div>
        </div>
    <?php endif; ?>
    <div class="kpi">
        <div class="kpi-label">Tarif Komisi Platform</div>
        <div class="kpi-val"><?= $cfg['type'] === 'percent' ? (float)$cfg['value'] . '%' : 'Rp ' . number_format((float)$cfg['value'], 0, ',', '.') ?></div>
    </div>
    <div class="kpi">
        <div class="kpi-label">Min. Tarik Dana</div>
        <div class="kpi-val">Rp <?= number_format((float)$cfg['min_withdraw'], 0, ',', '.') ?></div>
    </div>
</div>

<?php if (!empty($isSeller)): ?>
    <!-- Seller Withdraw Request Form -->
    <div class="card" style="margin-bottom:14px;">
        <strong style="display:block;font-size:13px;margin-bottom:10px;"><i class="fa-solid fa-money-bill-transfer" style="color:var(--teal);"></i> Ajukan Tarik Dana (Withdraw)</strong>
        <form method="post" action="<?= base_url('admin/finance/withdraw') ?>" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:8px;align-items:end;">
            <div><label style="font-size:11px;font-weight:600;">Toko</label>
                <select name="store_id" class="inp" required>
                    <?php foreach ($stores as $s): ?>
                        <option value="<?= (int)$s['id'] ?>"><?= esc($s['name']) ?> (Rp <?= number_format((float)($s['balance'] ?? 0), 0, ',', '.') ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div><label style="font-size:11px;font-weight:600;">Jumlah (Rp)</label><input type="number" name="amount" required min="<?= (int)$cfg['min_withdraw'] ?>" class="inp" placeholder="50000"></div>
            <div><label style="font-size:11px;font-weight:600;">Bank / E-Wallet</label><input type="text" name="bank_name" required class="inp" placeholder="BRI / BCA / DANA"></div>
            <div><label style="font-size:11px;font-weight:600;">No. Rekening / HP</label><input type="text" name="account_number" required class="inp" placeholder="0123456789"></div>
            <div><label style="font-size:11px;font-weight:600;">Atas Nama</label><input type="text" name="account_holder" required class="inp" placeholder="Nama pemilik rekening"></div>
            <button type="submit" class="btn btn-primary" style="height:31px;justify-content:center;">Ajukan Tarik Dana</button>
        </form>
    </div>
<?php else: ?>
    <!-- Admin Commission Settings -->
    <div class="card" style="margin-bottom:14px;">
        <strong style="display:block;font-size:13px;margin-bottom:10px;"><i class="fa-solid fa-percent" style="color:var(--teal);"></i> Pengaturan Komisi Platform (Otomatis Dipotong Saat Order Selesai)</strong>
        <form method="post" action="<?= base_url('admin/finance/commission') ?>" style="display:flex;gap:8px;flex-wrap:wrap;align-items:end;">
            <div><label style="font-size:11px;font-weight:600;">Tipe Komisi</label>
                <select name="platform_commission_type" class="inp" style="width:140px;">
                    <option value="percent" <?= $cfg['type'] === 'percent' ? 'selected' : '' ?>>Persen (%)</option>
                    <option value="fixed" <?= $cfg['type'] === 'fixed' ? 'selected' : '' ?>>Tetap (Rp)</option>
                </select>
            </div>
            <div><label style="font-size:11px;font-weight:600;">Nilai Komisi</label><input type="number" step="0.1" name="platform_commission_value" value="<?= (float)$cfg['value'] ?>" class="inp" style="width:120px;"></div>
            <div><label style="font-size:11px;font-weight:600;">Min. Withdraw (Rp)</label><input type="number" name="min_withdraw_amount" value="<?= (float)$cfg['min_withdraw'] ?>" class="inp" style="width:140px;"></div>
            <button type="submit" class="btn btn-primary" style="height:31px;">Simpan Komisi</button>
        </form>
    </div>
<?php endif; ?>

<!-- Withdrawals List -->
<div class="card" style="margin-bottom:14px;">
    <strong style="display:block;font-size:13px;margin-bottom:10px;">Daftar Pengajuan Pencairan Dana (<?= count($withdrawals) ?>)</strong>
    <table class="tbl">
        <thead><tr><th>Toko</th><th>Tujuan Transfer</th><th>Jumlah</th><th>Status</th><th style="text-align:right;">Aksi</th></tr></thead>
        <tbody>
            <?php if (empty($withdrawals)): ?>
                <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:16px;">Belum ada pengajuan pencairan.</td></tr>
            <?php endif; ?>
            <?php foreach ($withdrawals as $w): ?>
                <tr>
                    <td><strong><?= esc($w['store_name']) ?></strong><div style="font-size:10.5px;color:var(--muted);"><?= esc($w['created_at']) ?></div></td>
                    <td><strong><?= esc($w['bank_name']) ?></strong> — <code><?= esc($w['account_number']) ?></code><div style="font-size:11px;color:var(--muted);">a.n <?= esc($w['account_holder']) ?></div></td>
                    <td><strong>Rp <?= number_format((float)$w['amount'], 0, ',', '.') ?></strong></td>
                    <td>
                        <?php if ($w['status'] === 'approved'): ?><span class="pill pill-green">Disetujui</span>
                        <?php elseif ($w['status'] === 'rejected'): ?><span class="pill pill-red">Ditolak</span>
                        <?php else: ?><span class="pill pill-amber">Pending</span><?php endif; ?>
                    </td>
                    <td style="text-align:right;white-space:nowrap;">
                        <?php if (empty($isSeller) && $w['status'] === 'pending'): ?>
                            <form method="post" action="<?= base_url('admin/finance/withdraw/' . $w['id'] . '/review') ?>" style="display:inline-flex;gap:4px;">
                                <input type="text" name="admin_note" placeholder="Catatan" class="inp" style="width:100px;padding:3px 6px;font-size:11px;">
                                <button type="submit" name="decision" value="approve" class="btn btn-ok">Setujui</button>
                                <button type="submit" name="decision" value="reject" class="btn btn-danger">Tolak</button>
                            </form>
                        <?php else: ?>
                            <span style="font-size:11px;color:var(--muted);"><?= esc($w['admin_note'] ?: '-') ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Mutation Logs -->
<div class="card">
    <strong style="display:block;font-size:13px;margin-bottom:10px;">Riwayat Mutasi Saldo Toko</strong>
    <table class="tbl">
        <thead><tr><th>Waktu</th><th>Toko</th><th>Keterangan</th><th>Nominal</th><th>Saldo Akhir</th></tr></thead>
        <tbody>
            <?php if (empty($logs)): ?>
                <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:16px;">Belum ada mutasi saldo.</td></tr>
            <?php endif; ?>
            <?php foreach ($logs as $l): ?>
                <tr>
                    <td style="font-size:11px;color:var(--muted);"><?= esc($l['created_at']) ?></td>
                    <td><strong><?= esc($l['store_name']) ?></strong></td>
                    <td><?= esc($l['note']) ?></td>
                    <td style="font-weight:700;color:<?= $l['type'] === 'credit' ? '#16a34a' : '#dc2626' ?>;">
                        <?= $l['type'] === 'credit' ? '+' : '-' ?> Rp <?= number_format((float)$l['amount'], 0, ',', '.') ?>
                    </td>
                    <td>Rp <?= number_format((float)$l['balance_after'], 0, ',', '.') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>
