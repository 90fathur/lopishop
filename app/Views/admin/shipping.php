<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<div class="alert" style="background:#f0f9ff;border:1px solid #bae6fd;color:#0c4a6e;">
    <i class="fa-solid fa-circle-info"></i> Aktifkan atau nonaktifkan ekspedisi secara langsung. Ekspedisi yang dinonaktifkan otomatis <strong>hilang dari halaman Checkout</strong> pembeli.
    Untuk <strong>Maijek Instan</strong>, tarif dihitung live dari API Maijek (<code>maijek.polman.id</code>).
</div>

<div class="card" style="overflow-x:auto;">
    <table class="tbl">
        <thead>
            <tr>
                <th>Ekspedisi &amp; Layanan</th>
                <th>Kategori</th>
                <th>Tarif Dasar (Rp/kg)</th>
                <th>Estimasi Lokal</th>
                <th>Estimasi Luar Kota</th>
                <th>Status</th>
                <th style="text-align:right;">Kontrol</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($methods as $m): ?>
                <?php $on = !empty($m['is_enabled']); ?>
                <tr>
                    <td>
                        <strong><?= esc($m['name']) ?></strong>
                        <div style="font-size:10.5px;color:var(--muted);"><code><?= esc($m['code']) ?> / <?= esc($m['service']) ?></code></div>
                    </td>
                    <td>
                        <?= $m['category'] === 'instant'
                            ? '<span class="pill pill-amber"><i class="fa-solid fa-bolt"></i> Instan</span>'
                            : '<span class="pill pill-blue">Reguler</span>' ?>
                    </td>
                    <td colspan="3">
                        <form method="post" action="<?= base_url('admin/shipping/' . $m['id'] . '/update') ?>" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                            <input type="number" name="base_fee" value="<?= (float)$m['base_fee'] ?>" min="0" class="inp" style="width:95px;padding:4px 7px;font-size:11.5px;">
                            <input type="text" name="etd_local" value="<?= esc($m['etd_local']) ?>" class="inp" style="width:95px;padding:4px 7px;font-size:11.5px;" placeholder="Lokal">
                            <input type="text" name="etd_outside" value="<?= esc($m['etd_outside']) ?>" class="inp" style="width:95px;padding:4px 7px;font-size:11.5px;" placeholder="Luar kota">
                            <button type="submit" class="btn">Simpan</button>
                        </form>
                    </td>
                    <td>
                        <?= $on
                            ? '<span class="pill pill-green"><i class="fa-solid fa-check"></i> AKTIF</span>'
                            : '<span class="pill pill-red"><i class="fa-solid fa-ban"></i> NONAKTIF</span>' ?>
                    </td>
                    <td style="text-align:right;white-space:nowrap;">
                        <form method="post" action="<?= base_url('admin/shipping/' . $m['id'] . '/toggle') ?>" style="display:inline;">
                            <button type="submit" class="btn <?= $on ? 'btn-danger' : 'btn-ok' ?>">
                                <?= $on ? 'Nonaktifkan' : 'Aktifkan' ?>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>
