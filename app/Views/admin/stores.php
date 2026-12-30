<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
    <div style="display:flex;gap:6px;flex-wrap:wrap;">
        <a href="<?= base_url('admin/stores') ?>" class="btn <?= empty($approvalFilter) ? 'btn-primary' : '' ?>">Semua Toko</a>
        <a href="<?= base_url('admin/stores?approval=pending') ?>" class="btn <?= ($approvalFilter ?? '') === 'pending' ? 'btn-primary' : 'btn-warn' ?>">
            <i class="fa-solid fa-clock"></i> Menunggu Approval <?= !empty($pendingCount) ? '(' . (int)$pendingCount . ')' : '' ?>
        </a>
        <a href="<?= base_url('admin/stores?approval=approved') ?>" class="btn <?= ($approvalFilter ?? '') === 'approved' ? 'btn-primary' : '' ?>">Disetujui</a>
        <a href="<?= base_url('admin/stores?approval=rejected') ?>" class="btn <?= ($approvalFilter ?? '') === 'rejected' ? 'btn-primary' : '' ?>">Ditolak</a>
    </div>
    <?php if ($myZone === null): ?>
        <form method="get" action="<?= base_url('admin/stores') ?>" style="display:flex;gap:6px;align-items:center;">
            <?php if (!empty($approvalFilter)): ?><input type="hidden" name="approval" value="<?= esc($approvalFilter) ?>"><?php endif; ?>
            <select name="zone_id" class="inp" style="width:170px;padding:5px 8px;" onchange="this.form.submit()">
                <option value="">Semua Wilayah</option>
                <?php foreach ($zones as $z): ?>
                    <option value="<?= (int)$z['id'] ?>" <?= (int)($zoneFilter ?? 0) === (int)$z['id'] ? 'selected' : '' ?>><?= esc($z['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    <?php else: ?>
        <span class="pill pill-blue"><i class="fa-solid fa-location-dot"></i> Wilayah: <?= esc(session()->get('lopi_admin_zone_name')) ?></span>
    <?php endif; ?>
</div>

<div class="card" style="margin-bottom:14px;">
    <strong style="display:block;font-size:13px;margin-bottom:10px;"><i class="fa-solid fa-plus" style="color:var(--teal);"></i> Tambah Toko / Seller Baru (Langsung Disetujui)</strong>
    <form method="post" action="<?= base_url('admin/stores/save') ?>" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:8px;align-items:end;">
        <div><label style="font-size:11px;font-weight:600;">Nama Toko *</label><input type="text" name="name" required class="inp" placeholder="Contoh: Toko Mandar Jaya"></div>
        <div><label style="font-size:11px;font-weight:600;">Wilayah *</label>
            <select name="zone_id" class="inp" required <?= $myZone !== null ? 'disabled' : '' ?>>
                <?php foreach ($zones as $z): ?>
                    <option value="<?= (int)$z['id'] ?>" <?= ($myZone !== null && $myZone === (int)$z['id']) ? 'selected' : '' ?>><?= esc($z['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div><label style="font-size:11px;font-weight:600;">No. HP / WA</label><input type="text" name="phone" class="inp" placeholder="0812..."></div>
        <div><label style="font-size:11px;font-weight:600;">Pemilik (User)</label>
            <select name="owner_user_id" class="inp">
                <option value="">-- Pilih Opsional --</option>
                <?php foreach ($users as $u): ?>
                    <option value="<?= (int)$u['id'] ?>"><?= esc($u['name']) ?> (<?= esc($u['role']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div><label style="font-size:11px;font-weight:600;">Alamat</label><input type="text" name="address" class="inp" placeholder="Alamat lengkap toko"></div>
        <button type="submit" class="btn btn-primary" style="height:31px;justify-content:center;"><i class="fa-solid fa-plus"></i> Tambah Toko</button>
    </form>
</div>

<div class="card" style="overflow-x:auto;">
    <strong style="display:block;font-size:13px;margin-bottom:10px;">Daftar Toko &amp; Approval Seller (<?= count($stores) ?>)</strong>
    <table class="tbl">
        <thead>
            <tr>
                <th>Toko &amp; Wilayah</th>
                <th>Pemilik</th>
                <th>Produk / Order</th>
                <th>Approval</th>
                <th>Status</th>
                <th style="text-align:right;">Aksi Approval / Suspend</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($stores)): ?>
                <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:18px;">Belum ada toko untuk filter/wilayah ini.</td></tr>
            <?php endif; ?>
            <?php foreach ($stores as $s): ?>
                <?php
                    $approval = (string)($s['approval_status'] ?? 'approved');
                    $isSuspended = ($s['status'] ?? 'active') === 'suspended' || empty($s['is_active']);
                ?>
                <tr>
                    <td>
                        <strong><?= esc($s['name']) ?></strong>
                        <div style="font-size:11px;color:var(--teal-dark);font-weight:600;">
                            <i class="fa-solid fa-location-dot"></i> <?= esc($s['zone_name'] ?: ($s['city'] ?: '-')) ?> • <?= esc($s['phone'] ?: '-') ?>
                        </div>
                        <?php if ($approval === 'rejected' && !empty($s['approval_note'])): ?>
                            <div style="font-size:10.5px;color:#be123c;margin-top:2px;">Ditolak: <?= esc($s['approval_note']) ?></div>
                        <?php elseif ($isSuspended && !empty($s['suspend_reason'])): ?>
                            <div style="font-size:10.5px;color:#be123c;margin-top:2px;"><i class="fa-solid fa-ban"></i> Alasan: <?= esc($s['suspend_reason']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?= esc($s['owner_name'] ?: '-') ?><div style="font-size:11px;color:var(--muted);"><?= esc($s['owner_email'] ?: '') ?></div></td>
                    <td><?= (int)$s['product_count'] ?> produk • <?= (int)$s['order_count'] ?> order</td>
                    <td>
                        <?php if ($approval === 'pending'): ?>
                            <span class="pill pill-amber"><i class="fa-solid fa-clock"></i> Pending</span>
                        <?php elseif ($approval === 'rejected'): ?>
                            <span class="pill pill-red"><i class="fa-solid fa-xmark"></i> Ditolak</span>
                        <?php else: ?>
                            <span class="pill pill-blue"><i class="fa-solid fa-check-double"></i> Disetujui</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($approval === 'pending'): ?>
                            <span class="pill pill-gray">Belum Aktif</span>
                        <?php elseif ($isSuspended): ?>
                            <span class="pill pill-red"><i class="fa-solid fa-ban"></i> SUSPENDED</span>
                        <?php else: ?>
                            <span class="pill pill-green"><i class="fa-solid fa-check"></i> AKTIF</span>
                        <?php endif; ?>
                    </td>
                    <td style="text-align:right;white-space:nowrap;">
                        <?php if ($approval === 'pending'): ?>
                            <form method="post" action="<?= base_url('admin/stores/' . $s['id'] . '/review') ?>" style="display:inline-flex;gap:4px;align-items:center;">
                                <input type="text" name="approval_note" placeholder="Catatan..." class="inp" style="width:110px;padding:4px 6px;font-size:11px;">
                                <button type="submit" name="decision" value="approve" class="btn btn-ok"><i class="fa-solid fa-check"></i> Setujui</button>
                                <button type="submit" name="decision" value="reject" class="btn btn-danger"><i class="fa-solid fa-xmark"></i> Tolak</button>
                            </form>
                        <?php elseif (!$isSuspended): ?>
                            <form method="post" action="<?= base_url('admin/stores/' . $s['id'] . '/status') ?>" style="display:inline-flex;gap:5px;align-items:center;">
                                <input type="hidden" name="action" value="suspend">
                                <input type="text" name="suspend_reason" placeholder="Alasan suspend..." class="inp" style="width:130px;padding:4px 7px;font-size:11px;">
                                <button type="submit" class="btn btn-danger" onclick="return confirm('Suspend toko <?= esc(addslashes($s['name'])) ?>? Produknya akan disembunyikan.')">
                                    <i class="fa-solid fa-ban"></i> Suspend
                                </button>
                            </form>
                        <?php else: ?>
                            <form method="post" action="<?= base_url('admin/stores/' . $s['id'] . '/status') ?>" style="display:inline;">
                                <input type="hidden" name="action" value="activate">
                                <button type="submit" class="btn btn-ok"><i class="fa-solid fa-rotate-left"></i> Aktifkan</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>
