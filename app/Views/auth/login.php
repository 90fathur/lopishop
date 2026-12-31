<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div style="max-width:440px;margin:28px auto;">
    <div class="card" style="padding:30px 26px;text-align:center;">
        <img src="<?= base_url('assets/img/lopishop-logo.png') ?>" alt="LopiShop" width="60" height="60" style="border-radius:16px;margin-bottom:14px;display:inline-block;box-shadow:0 8px 20px rgba(14,27,56,0.28);">
        <h1 style="margin:0 0 6px;font-size:1.45rem;letter-spacing:-0.4px;">Masuk ke LopiShop</h1>
        <p style="margin:0 0 22px;font-size:0.86rem;color:var(--muted);line-height:1.5;">
            Praktis &amp; aman tanpa hafal password. Gunakan <strong>Akun Google</strong> Anda untuk chat penjual, simpan wishlist, tulis ulasan, dan pantau pesanan.
        </p>

        <a href="<?= base_url('auth/google') ?>" style="display:flex;align-items:center;justify-content:center;gap:10px;width:100%;padding:12px 18px;border-radius:12px;background:#ffffff;border:1.5px solid #cbd5e1;color:#0f172a;font-weight:700;font-size:0.94rem;text-decoration:none;box-shadow:0 3px 10px rgba(15,23,42,0.06);transition:border-color .15s;">
            <svg width="20" height="20" viewBox="0 0 48 48" aria-hidden="true"><path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.3 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 8 3l5.7-5.7C34.1 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/><path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 8 3l5.7-5.7C34.1 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.3 0-9.7-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/></svg>
            <span>Lanjutkan dengan Google</span>
        </a>

        <?php if (empty($googleReady)): ?>
            <div style="margin-top:16px;text-align:left;background:#fffbeb;border:1px solid #fcd34d;border-radius:12px;padding:12px;font-size:0.78rem;color:#92400e;line-height:1.5;">
                <strong><i class="fa-solid fa-gear"></i> Setup Admin Diperlukan:</strong><br>
                Isi <code>Google Client ID</code> &amp; <code>Google Client Secret</code> di menu <a href="<?= base_url('admin/settings') ?>" style="font-weight:700;text-decoration:underline;color:#92400e;">Admin → Pengaturan</a>.<br>
                Redirect URI:<br>
                <code style="word-break:break-all;font-size:0.72rem;"><?= esc($redirectUri ?? base_url('auth/google/callback')) ?></code>
            </div>
        <?php endif; ?>

        <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--border);font-size:0.78rem;color:var(--muted);">
            Admin / Penjual toko? <a href="<?= base_url('admin/login') ?>" style="color:var(--teal-dark);font-weight:700;">Masuk Panel Seller</a>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
