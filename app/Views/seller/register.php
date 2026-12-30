<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div style="max-width:620px;margin:16px auto;">
    <div class="card" style="padding:26px 24px;">
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;">
            <span style="width:46px;height:46px;border-radius:14px;background:linear-gradient(135deg,#0d9488,#0f766e);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:1.25rem;">
                <i class="fa-solid fa-store"></i>
            </span>
            <div>
                <h1 style="margin:0;font-size:1.35rem;">Daftar Buka Toko di LopiShop</h1>
                <div style="font-size:0.82rem;color:var(--muted);">Pendaftaran akan direview &amp; disetujui oleh Admin Wilayah setempat</div>
            </div>
        </div>

        <form method="post" action="<?= base_url('daftar-toko') ?>">
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin-bottom:12px;">
                <div>
                    <label style="display:block;font-size:0.8rem;font-weight:700;margin-bottom:4px;">Nama Toko *</label>
                    <input type="text" name="store_name" value="<?= esc(old('store_name')) ?>" required placeholder="Contoh: Warung Kopi Mandar" style="width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:10px;font-family:inherit;">
                </div>
                <div>
                    <label style="display:block;font-size:0.8rem;font-weight:700;margin-bottom:4px;">Nama Pemilik *</label>
                    <input type="text" name="owner_name" value="<?= esc(old('owner_name') ?: session()->get('lopi_user_name')) ?>" required placeholder="Nama lengkap Anda" style="width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:10px;font-family:inherit;">
                </div>
            </div>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin-bottom:12px;">
                <div>
                    <label style="display:block;font-size:0.8rem;font-weight:700;margin-bottom:4px;">Wilayah / Kabupaten *</label>
                    <select name="zone_id" required style="width:100%;padding:9px 12px;border:1.5px solid var(--teal);border-radius:10px;font-family:inherit;background:#f0fdfa;font-weight:600;">
                        <option value="">-- Pilih Wilayah Toko --</option>
                        <?php foreach ($zones as $z): ?>
                            <option value="<?= (int)$z['id'] ?>" <?= old('zone_id') == $z['id'] ? 'selected' : '' ?>><?= esc($z['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label style="display:block;font-size:0.8rem;font-weight:700;margin-bottom:4px;">No. WhatsApp / HP *</label>
                    <input type="text" name="phone" value="<?= esc(old('phone')) ?>" required placeholder="0812xxxxxxxx" style="width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:10px;font-family:inherit;">
                </div>
            </div>

            <?php if (!session()->get('lopi_user_id')): ?>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin-bottom:12px;">
                    <div>
                        <label style="display:block;font-size:0.8rem;font-weight:700;margin-bottom:4px;">Email Login Seller *</label>
                        <input type="email" name="email" value="<?= esc(old('email')) ?>" required placeholder="toko@email.com" style="width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:10px;font-family:inherit;">
                    </div>
                    <div>
                        <label style="display:block;font-size:0.8rem;font-weight:700;margin-bottom:4px;">Password (min. 6 karakter) *</label>
                        <input type="password" name="password" required minlength="6" placeholder="••••••" style="width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:10px;font-family:inherit;">
                    </div>
                </div>
            <?php else: ?>
                <div style="background:#f0fdfa;border:1px solid #99f6e4;border-radius:10px;padding:10px 12px;margin-bottom:12px;font-size:0.8rem;color:var(--teal-dark);">
                    <i class="fa-brands fa-google"></i> Terhubung dengan akun Google: <strong><?= esc(session()->get('lopi_user_email')) ?></strong>
                </div>
            <?php endif; ?>

            <div style="margin-bottom:16px;">
                <label style="display:block;font-size:0.8rem;font-weight:700;margin-bottom:4px;">Alamat Lengkap Toko *</label>
                <textarea name="address" rows="3" required placeholder="Jalan, desa/kelurahan, kecamatan, patokan lokasi..." style="width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:10px;font-family:inherit;"><?= esc(old('address')) ?></textarea>
            </div>

            <div style="background:#fffbeb;border:1px solid #fcd34d;border-radius:10px;padding:10px 12px;margin-bottom:16px;font-size:0.78rem;color:#92400e;">
                <i class="fa-solid fa-clock"></i> Setelah mendaftar, status toko Anda adalah <strong>Menunggu Approval</strong>. Admin Wilayah yang Anda pilih akan memeriksa dan mengaktifkan toko Anda.
            </div>

            <button type="submit" class="btn-primary" style="width:100%;padding:12px;">
                <i class="fa-solid fa-paper-plane"></i> Kirim Pendaftaran Toko
            </button>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
