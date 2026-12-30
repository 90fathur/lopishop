<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:14px;max-width:900px;">
    <div class="card">
        <strong style="display:block;font-size:13.5px;margin-bottom:12px;"><i class="fa-solid fa-user-pen" style="color:var(--teal);"></i> Data Profil &amp; Kontak WhatsApp</strong>
        <form method="post" action="<?= base_url('admin/profile/save') ?>">
            <div style="margin-bottom:10px;">
                <label style="display:block;font-size:11px;font-weight:600;margin-bottom:3px;">Nama Lengkap</label>
                <input type="text" name="name" value="<?= esc($user['name'] ?? '') ?>" required class="inp">
            </div>
            <div style="margin-bottom:10px;">
                <label style="display:block;font-size:11px;font-weight:600;margin-bottom:3px;">Email Login</label>
                <input type="email" name="email" value="<?= esc($user['email'] ?? '') ?>" required class="inp">
            </div>
            <div style="margin-bottom:14px;">
                <label style="display:block;font-size:11px;font-weight:600;margin-bottom:3px;">No. WhatsApp (untuk notif otomatis)</label>
                <input type="text" name="phone" value="<?= esc($user['phone'] ?? '') ?>" placeholder="0812xxxxxxxx" class="inp">
            </div>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Profil</button>
        </form>
    </div>

    <div class="card">
        <strong style="display:block;font-size:13.5px;margin-bottom:12px;"><i class="fa-solid fa-key" style="color:var(--amber);"></i> Ganti Password</strong>
        <form method="post" action="<?= base_url('admin/profile/password') ?>">
            <div style="margin-bottom:10px;">
                <label style="display:block;font-size:11px;font-weight:600;margin-bottom:3px;">Password Saat Ini</label>
                <input type="password" name="current_password" required class="inp">
            </div>
            <div style="margin-bottom:10px;">
                <label style="display:block;font-size:11px;font-weight:600;margin-bottom:3px;">Password Baru (min. 6 karakter)</label>
                <input type="password" name="new_password" required minlength="6" class="inp">
            </div>
            <div style="margin-bottom:14px;">
                <label style="display:block;font-size:11px;font-weight:600;margin-bottom:3px;">Ulangi Password Baru</label>
                <input type="password" name="confirm_password" required minlength="6" class="inp">
            </div>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-shield-halved"></i> Ubah Password</button>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
