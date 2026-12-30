<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<?php if (empty($isSeller)): ?>
<!-- BANNERS (Admin Only) -->
<div class="card" style="margin-bottom:14px;">
    <strong style="display:block;font-size:13px;margin-bottom:10px;"><i class="fa-solid fa-images" style="color:var(--teal);"></i> Tambah Banner Slider Beranda</strong>
    <form method="post" action="<?= base_url('admin/promos/banner/save') ?>" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:8px;align-items:end;margin-bottom:14px;">
        <div><label style="font-size:11px;font-weight:600;">Judul Banner *</label><input type="text" name="title" required class="inp" placeholder="Judul promo menarik"></div>
        <div><label style="font-size:11px;font-weight:600;">Subjudul</label><input type="text" name="subtitle" class="inp" placeholder="Penjelasan singkat"></div>
        <div><label style="font-size:11px;font-weight:600;">Badge Kecil</label><input type="text" name="badge" class="inp" value="Promo Spesial"></div>
        <div><label style="font-size:11px;font-weight:600;">Teks Tombol</label><input type="text" name="cta_text" class="inp" value="Belanja Sekarang"></div>
        <div><label style="font-size:11px;font-weight:600;">Warna Latar</label>
            <select name="bg_style" class="inp">
                <option value="#18181b">Charcoal Hitam</option>
                <option value="#9a3412">Terracotta Tua</option>
                <option value="#27272a">Zinc Gelap</option>
                <option value="#7c2d12">Cokelat Bata</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary" style="height:31px;justify-content:center;"><i class="fa-solid fa-plus"></i> Tambah Banner</button>
    </form>

    <table class="tbl">
        <thead><tr><th>Banner</th><th>Badge &amp; Tombol</th><th>Status</th><th style="text-align:right;">Aksi</th></tr></thead>
        <tbody>
            <?php foreach ($banners as $b): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <span style="width:48px;height:28px;border-radius:6px;background:<?= esc($b['bg_style']) ?>;flex-shrink:0;"></span>
                            <div><strong><?= esc($b['title']) ?></strong><div style="font-size:11px;color:var(--muted);"><?= esc($b['subtitle']) ?></div></div>
                        </div>
                    </td>
                    <td><span class="pill pill-amber"><?= esc($b['badge']) ?></span> <span style="font-size:11px;color:var(--muted);"><?= esc($b['cta_text']) ?></span></td>
                    <td><?= !empty($b['is_active']) ? '<span class="pill pill-green">Aktif</span>' : '<span class="pill pill-gray">Nonaktif</span>' ?></td>
                    <td style="text-align:right;white-space:nowrap;">
                        <form method="post" action="<?= base_url('admin/promos/banner/' . $b['id'] . '/toggle') ?>" style="display:inline;"><button type="submit" class="btn"><?= !empty($b['is_active']) ? 'Off' : 'On' ?></button></form>
                        <form method="post" action="<?= base_url('admin/promos/banner/' . $b['id'] . '/delete') ?>" style="display:inline;" onsubmit="return confirm('Hapus banner?')"><button type="submit" class="btn btn-danger"><i class="fa-solid fa-trash"></i></button></form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- VOUCHERS (Admin & Seller) -->
<div class="card">
    <strong style="display:block;font-size:13px;margin-bottom:4px;"><i class="fa-solid fa-ticket" style="color:var(--amber);"></i> <?= !empty($isSeller) ? 'Buat Voucher Khusus Toko Saya' : 'Buat Voucher Global / Khusus Toko' ?></strong>
    <div style="font-size:11.5px;color:var(--muted);margin-bottom:10px;">
        Voucher toko otomatis tampil di <strong>Halaman Toko Publik</strong> sehingga pembeli bisa langsung klaim &amp; salin kodenya.
    </div>
    <form method="post" action="<?= base_url('admin/promos/voucher/save') ?>" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(135px,1fr));gap:8px;align-items:end;margin-bottom:14px;">
        <div><label style="font-size:11px;font-weight:600;">Kode *</label><input type="text" name="code" required class="inp" placeholder="TOKO15" style="text-transform:uppercase;"></div>
        <div><label style="font-size:11px;font-weight:600;">Judul Promo *</label><input type="text" name="title" required class="inp" placeholder="Diskon Akhir Bulan"></div>
        <div><label style="font-size:11px;font-weight:600;">Berlaku Untuk</label>
            <select name="store_id" class="inp">
                <?php if (empty($isSeller)): ?>
                    <option value="">🌐 Semua Toko (Global)</option>
                <?php endif; ?>
                <?php foreach ($stores as $st): ?>
                    <option value="<?= (int)$st['id'] ?>">🏪 <?= esc($st['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div><label style="font-size:11px;font-weight:600;">Tipe</label>
            <select name="discount_type" class="inp">
                <option value="percent">Persen (%)</option>
                <option value="fixed">Nominal (Rp)</option>
            </select>
        </div>
        <div><label style="font-size:11px;font-weight:600;">Nilai Diskon *</label><input type="number" name="discount_value" required min="1" class="inp" value="10"></div>
        <div><label style="font-size:11px;font-weight:600;">Min. Belanja</label><input type="number" name="min_spend" min="0" class="inp" value="40000"></div>
        <div><label style="font-size:11px;font-weight:600;">Maks. Potongan</label><input type="number" name="max_discount" min="0" class="inp" value="25000"></div>
        <div><label style="font-size:11px;font-weight:600;">Berlaku s/d</label><input type="date" name="valid_until" class="inp"></div>
        <button type="submit" class="btn btn-primary" style="height:31px;justify-content:center;"><i class="fa-solid fa-plus"></i> Buat Voucher</button>
    </form>

    <table class="tbl">
        <thead><tr><th>Kode</th><th>Cakupan Toko</th><th>Diskon</th><th>Syarat</th><th>Kuota</th><th>Status</th><th style="text-align:right;">Aksi</th></tr></thead>
        <tbody>
            <?php if (empty($vouchers)): ?>
                <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:16px;">Belum ada voucher dibuat.</td></tr>
            <?php endif; ?>
            <?php foreach ($vouchers as $v): ?>
                <tr>
                    <td><code><strong><?= esc($v['code']) ?></strong></code><div style="font-size:11px;color:var(--muted);"><?= esc($v['title']) ?></div></td>
                    <td>
                        <?php if (!empty($v['store_id'])): ?>
                            <span class="pill pill-amber"><i class="fa-solid fa-store"></i> <?= esc($v['store_name'] ?: ('Toko #' . $v['store_id'])) ?></span>
                        <?php else: ?>
                            <span class="pill pill-blue"><i class="fa-solid fa-globe"></i> Global</span>
                        <?php endif; ?>
                    </td>
                    <td><strong><?= $v['discount_type'] === 'percent' ? (float)$v['discount_value'] . '%' : 'Rp ' . number_format((float)$v['discount_value'], 0, ',', '.') ?></strong></td>
                    <td style="font-size:11px;">Min Rp <?= number_format((float)$v['min_spend'], 0, ',', '.') ?><?= $v['valid_until'] ? ' • s/d ' . esc($v['valid_until']) : '' ?></td>
                    <td><?= (int)$v['used_count'] ?> / <?= (int)$v['quota'] ?></td>
                    <td><?= !empty($v['is_active']) ? '<span class="pill pill-green">Aktif</span>' : '<span class="pill pill-gray">Nonaktif</span>' ?></td>
                    <td style="text-align:right;white-space:nowrap;">
                        <form method="post" action="<?= base_url('admin/promos/voucher/' . $v['id'] . '/toggle') ?>" style="display:inline;"><button type="submit" class="btn"><?= !empty($v['is_active']) ? 'Off' : 'On' ?></button></form>
                        <form method="post" action="<?= base_url('admin/promos/voucher/' . $v['id'] . '/delete') ?>" style="display:inline;" onsubmit="return confirm('Hapus voucher?')"><button type="submit" class="btn btn-danger"><i class="fa-solid fa-trash"></i></button></form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>
