<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:18px;align-items:start;">
    <!-- Form Kirim Iklan / Promo -->
    <div class="card">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:14px;">
            <div style="width:38px;height:38px;border-radius:10px;background:#0e1b38;color:#fdb813;display:flex;align-items:center;justify-content:center;font-size:1.05rem;">
                <i class="fa-solid fa-bullhorn"></i>
            </div>
            <div>
                <h2 style="margin:0;font-size:1.05rem;font-weight:800;color:#0e1b38;">Kirim Iklan In-App</h2>
                <div style="font-size:0.78rem;color:#64748b;">Langsung muncul di ikon lonceng APK Android LopiShop.</div>
            </div>
        </div>

        <form method="post" action="<?= base_url('admin/broadcast/send') ?>">
            <div style="margin-bottom:12px;">
                <label style="display:block;font-size:0.8rem;font-weight:700;margin-bottom:4px;">Judul Promo / Iklan *</label>
                <input type="text" name="title" class="form-control" required maxlength="140" placeholder="Contoh: Flash Sale Akhir Tahun Diskon 50%!">
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:12px;">
                <div>
                    <label style="display:block;font-size:0.8rem;font-weight:700;margin-bottom:4px;">Label / Badge</label>
                    <select name="badge" class="form-control">
                        <option value="Promo">Promo</option>
                        <option value="Flash Sale">Flash Sale</option>
                        <option value="Voucher">Voucher</option>
                        <option value="Gratis Ongkir">Gratis Ongkir</option>
                        <option value="Info">Info</option>
                    </select>
                </div>
                <div>
                    <label style="display:block;font-size:0.8rem;font-weight:700;margin-bottom:4px;">Target Wilayah</label>
                    <select name="target_zone_id" class="form-control">
                        <option value="0">Semua Wilayah</option>
                        <?php foreach ($zones as $z): ?>
                            <option value="<?= (int)$z['id'] ?>"><?= esc($z['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div style="margin-bottom:12px;">
                <label style="display:block;font-size:0.8rem;font-weight:700;margin-bottom:4px;">Kode Voucher (Opsional)</label>
                <input type="text" name="voucher_code" class="form-control" list="voucherList" maxlength="40" placeholder="Misal: LOPI10 atau HEMAT5K" style="text-transform:uppercase;">
                <datalist id="voucherList">
                    <?php foreach ($vouchers as $v): ?>
                        <option value="<?= esc($v['code']) ?>"><?= esc($v['title'] ?? $v['code']) ?></option>
                    <?php endforeach; ?>
                </datalist>
            </div>

            <div style="margin-bottom:14px;">
                <label style="display:block;font-size:0.8rem;font-weight:700;margin-bottom:4px;">Isi Pesan Iklan *</label>
                <textarea name="message" rows="4" class="form-control" required maxlength="1000" placeholder="Tulis detail promo, syarat minimal belanja, dan masa berlaku..."></textarea>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:11px;">
                <i class="fa-solid fa-paper-plane"></i> Kirim ke Notifikasi APK
            </button>
        </form>
    </div>

    <!-- Riwayat Broadcast -->
    <div class="card">
        <h2 style="margin:0 0 12px;font-size:1.05rem;font-weight:800;color:#0e1b38;">
            Riwayat Iklan Promo (<?= count($broadcasts) ?>)
        </h2>

        <?php if (empty($broadcasts)): ?>
            <div style="text-align:center;padding:34px 16px;color:#64748b;font-size:0.88rem;">
                <i class="fa-regular fa-bell-slash" style="font-size:2rem;margin-bottom:8px;opacity:0.5;display:block;"></i>
                Belum ada iklan promo dikirim.<br>Gunakan form di samping untuk mengirim broadcast pertama.
            </div>
        <?php else: ?>
            <div style="display:flex;flex-direction:column;gap:10px;">
                <?php foreach ($broadcasts as $b): ?>
                    <div style="border:1px solid #e2e8f0;border-radius:12px;padding:12px;background:<?= (int)$b['is_active'] === 1 ? '#ffffff' : '#f8fafc' ?>;">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;">
                            <div style="min-width:0;">
                                <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin-bottom:4px;">
                                    <span style="background:#0e1b38;color:#fdb813;font-size:0.68rem;font-weight:800;padding:2px 8px;border-radius:999px;text-transform:uppercase;">
                                        <?= esc($b['badge']) ?>
                                    </span>
                                    <span style="font-size:0.7rem;color:#64748b;">
                                        <?= !empty($b['zone_name']) ? esc($b['zone_name']) : 'Semua Wilayah' ?>
                                    </span>
                                    <?php if ((int)$b['is_active'] === 1): ?>
                                        <span style="background:#dcfce7;color:#15803d;font-size:0.68rem;font-weight:800;padding:2px 7px;border-radius:999px;">Aktif</span>
                                    <?php else: ?>
                                        <span style="background:#e2e8f0;color:#475569;font-size:0.68rem;font-weight:800;padding:2px 7px;border-radius:999px;">Nonaktif</span>
                                    <?php endif; ?>
                                </div>
                                <div style="font-weight:800;font-size:0.93rem;color:#0f172a;"><?= esc($b['title']) ?></div>
                                <div style="font-size:0.82rem;color:#475569;margin-top:3px;line-height:1.45;"><?= nl2br(esc($b['message'])) ?></div>
                                <?php if (!empty($b['voucher_code'])): ?>
                                    <div style="margin-top:6px;display:inline-flex;align-items:center;gap:6px;background:#fff8e7;border:1px dashed #fdb813;color:#92400e;font-size:0.75rem;font-weight:800;padding:3px 9px;border-radius:7px;">
                                        <i class="fa-solid fa-ticket"></i> <?= esc($b['voucher_code']) ?>
                                    </div>
                                <?php endif; ?>
                                <div style="font-size:0.72rem;color:#94a3b8;margin-top:6px;">
                                    <i class="fa-regular fa-clock"></i> <?= esc($b['created_at']) ?>
                                </div>
                            </div>

                            <div style="display:flex;flex-direction:column;gap:5px;flex-shrink:0;">
                                <form method="post" action="<?= base_url('admin/broadcast/' . (int)$b['id'] . '/toggle') ?>">
                                    <button type="submit" class="btn btn-sm" style="background:#f1f5f9;color:#0e1b38;border:1px solid #cbd5e1;font-size:0.72rem;">
                                        <?= (int)$b['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                    </button>
                                </form>
                                <form method="post" action="<?= base_url('admin/broadcast/' . (int)$b['id'] . '/delete') ?>" onsubmit="return confirm('Hapus iklan promo ini?');">
                                    <button type="submit" class="btn btn-sm" style="background:#fee2e2;color:#dc2626;border:1px solid #fecaca;font-size:0.72rem;width:100%;">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection() ?>
