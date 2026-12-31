<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<a href="<?= base_url('admin') ?>" style="display:inline-flex;align-items:center;gap:6px;text-decoration:none;color:var(--muted);font-size:0.84rem;margin-bottom:12px;">
    <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
</a>

<div class="card" style="max-width:760px;margin-bottom:20px;">
    <h1 style="margin:0 0 6px;font-size:1.25rem;"><i class="fa-solid fa-plug" style="color:var(--teal);"></i> Pengaturan &amp; Integrasi Kurir Maijek</h1>
    <p style="margin:0 0 16px;font-size:0.84rem;color:var(--muted);">
        Salin <strong>API Key</strong> &amp; <strong>Webhook Secret</strong> dari <code>maijek.polman.id/admin/api-partners</code> (mitra <strong>LopiShop</strong>).
    </p>
    <div style="background:#f0f9ff;border:1px solid #bae6fd;border-radius:10px;padding:10px 12px;margin-bottom:16px;font-size:0.82rem;color:#0c4a6e;">
        <strong>Webhook URL LopiShop (pasang di Admin Maijek):</strong><br>
        <code><?= esc(base_url('api/webhooks/maijek')) ?></code>
    </div>
    <form method="post" action="<?= base_url('admin/settings') ?>">
        <div style="margin-bottom:12px;">
            <label style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:4px;">Nama Marketplace</label>
            <input type="text" name="site_name" value="<?= esc($settings['site_name'] ?? 'LopiShop') ?>" style="width:100%;padding:9px 12px;border:1px solid var(--border);border-radius:8px;">
        </div>
        <div style="margin-bottom:12px;">
            <label style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:4px;">Tagline</label>
            <input type="text" name="site_tagline" value="<?= esc($settings['site_tagline'] ?? 'Belanja Lokal, Kirim ke Mana Saja') ?>" style="width:100%;padding:9px 12px;border:1px solid var(--border);border-radius:8px;">
        </div>
        <div style="margin-bottom:12px;">
            <label style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:4px;">Maijek Shipping API URL</label>
            <input type="url" name="maijek_api_url" value="<?= esc($settings['maijek_api_url'] ?? 'https://maijek.polman.id/api/external/shipping') ?>" style="width:100%;padding:9px 12px;border:1px solid var(--border);border-radius:8px;font-family:monospace;font-size:0.84rem;">
        </div>
        <div style="margin-bottom:12px;">
            <label style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:4px;">Maijek API Key (<code>X-API-Key</code>)</label>
            <input type="text" name="maijek_api_key" value="<?= esc($settings['maijek_api_key'] ?? '') ?>" placeholder="mjx_live_..." style="width:100%;padding:9px 12px;border:1px solid var(--border);border-radius:8px;font-family:monospace;font-size:0.84rem;">
        </div>
        <div style="margin-bottom:16px;">
            <label style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:4px;">Maijek Webhook Secret (HMAC-SHA256)</label>
            <input type="text" name="maijek_webhook_secret" value="<?= esc($settings['maijek_webhook_secret'] ?? '') ?>" placeholder="whsec_..." style="width:100%;padding:9px 12px;border:1px solid var(--border);border-radius:8px;font-family:monospace;font-size:0.84rem;">
        </div>

        <hr style="border:none;border-top:1px solid var(--border);margin:20px 0;">
        <h2 style="margin:0 0 6px;font-size:1.05rem;"><i class="fa-brands fa-google" style="color:#ea4335;"></i> Login Akun Google (OAuth 2.0)</h2>
        <p style="margin:0 0 10px;font-size:0.8rem;color:var(--muted);">
            Buat OAuth Client ID (tipe <strong>Web application</strong>) di Google Cloud Console. Tambahkan <strong>Authorized Redirect URI</strong> berikut:
        </p>
        <div style="background:#f8fafc;border:1px solid var(--border);border-radius:8px;padding:8px 10px;margin-bottom:12px;font-size:0.78rem;word-break:break-all;">
            <code><?= esc(base_url('auth/google/callback')) ?></code>
        </div>
        <div style="margin-bottom:12px;">
            <label style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:4px;">Google Client ID</label>
            <input type="text" name="google_client_id" value="<?= esc($settings['google_client_id'] ?? '') ?>" placeholder="xxxxx.apps.googleusercontent.com" style="width:100%;padding:9px 12px;border:1px solid var(--border);border-radius:8px;font-family:monospace;font-size:0.82rem;">
        </div>
        <div style="margin-bottom:16px;">
            <label style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:4px;">Google Client Secret</label>
            <input type="text" name="google_client_secret" value="<?= esc($settings['google_client_secret'] ?? '') ?>" placeholder="GOCSPX-..." style="width:100%;padding:9px 12px;border:1px solid var(--border);border-radius:8px;font-family:monospace;font-size:0.82rem;">
        </div>

        <hr style="border:none;border-top:1px solid var(--border);margin:20px 0;">
        <h2 style="margin:0 0 6px;font-size:1.05rem;"><i class="fa-solid fa-qrcode" style="color:#0e1b38;"></i> Pembayaran QRIS NotivGo (Opsi 1 — Tanpa Ubah Webhook Maijek)</h2>
        <p style="margin:0 0 10px;font-size:0.8rem;color:var(--muted);">
            Memakai API Key NotivGo yang sama dengan <strong>QRIS ID berbeda</strong> (default: <code>14</code>). Webhook di portal NotivGo <strong>tetap untuk Maijek</strong>; LopiShop otomatis cek status lunas via API <code>GET /v1/orders/{ref}</code>.
        </p>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:12px;">
            <div>
                <label style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:4px;">Status QRIS NotivGo</label>
                <select name="notivgo_enabled" style="width:100%;padding:9px 12px;border:1px solid var(--border);border-radius:8px;background:#fff;">
                    <option value="0" <?= ($settings['notivgo_enabled'] ?? '0') === '0' ? 'selected' : '' ?>>Nonaktif</option>
                    <option value="1" <?= ($settings['notivgo_enabled'] ?? '0') === '1' ? 'selected' : '' ?>>Aktif di Checkout</option>
                </select>
            </div>
            <div>
                <label style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:4px;">QRIS ID NotivGo (LopiShop)</label>
                <input type="text" name="notivgo_qris_id" value="<?= esc($settings['notivgo_qris_id'] ?? '14') ?>" placeholder="14" style="width:100%;padding:9px 12px;border:1px solid var(--border);border-radius:8px;font-family:monospace;font-size:0.84rem;">
            </div>
        </div>
        <div style="margin-bottom:16px;">
            <label style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:4px;">NotivGo API Key (Bearer Token)</label>
            <input type="text" name="notivgo_api_key" value="<?= esc($settings['notivgo_api_key'] ?? '') ?>" placeholder="Tempel API Key dari portal.notivgo.com" style="width:100%;padding:9px 12px;border:1px solid var(--border);border-radius:8px;font-family:monospace;font-size:0.82rem;">
        </div>

        <hr style="border:none;border-top:1px solid var(--border);margin:20px 0;">
        <h2 style="margin:0 0 6px;font-size:1.05rem;"><i class="fa-brands fa-whatsapp" style="color:#16a34a;"></i> Notifikasi WhatsApp Otomatis (CloudChat)</h2>
        <p style="margin:0 0 10px;font-size:0.8rem;color:var(--muted);">
            Menggunakan endpoint CloudChat yang sama seperti Maijek (<code>app.cloudchat.id</code>). Mengirim notif otomatis saat pendaftaran toko baru, pesanan baru, QRIS lunas, dan resi keluar.
        </p>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:12px;">
            <div>
                <label style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:4px;">Status CloudChat</label>
                <select name="cloudchat_enabled" style="width:100%;padding:9px 12px;border:1px solid var(--border);border-radius:8px;background:#fff;">
                    <option value="0" <?= ($settings['cloudchat_enabled'] ?? '0') === '0' ? 'selected' : '' ?>>Nonaktif</option>
                    <option value="1" <?= ($settings['cloudchat_enabled'] ?? '0') === '1' ? 'selected' : '' ?>>Aktif</option>
                </select>
            </div>
            <div>
                <label style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:4px;">No. WA Admin Pusat (Notif Toko Baru)</label>
                <input type="text" name="admin_wa_phone" value="<?= esc($settings['admin_wa_phone'] ?? '') ?>" placeholder="0812xxxxxxxx" style="width:100%;padding:9px 12px;border:1px solid var(--border);border-radius:8px;font-size:0.84rem;">
            </div>
        </div>
        <div style="margin-bottom:16px;">
            <label style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:4px;">CloudChat API Key (Bearer Token)</label>
            <input type="text" name="cloudchat_api_key" value="<?= esc($settings['cloudchat_api_key'] ?? '') ?>" placeholder="Tempel API Key CloudChat" style="width:100%;padding:9px 12px;border:1px solid var(--border);border-radius:8px;font-family:monospace;font-size:0.82rem;">
        </div>

        <button type="submit" class="btn btn-primary" style="padding:10px 20px;font-size:0.86rem;border-radius:10px;font-weight:700;box-shadow:0 4px 12px rgba(217,72,15,0.22);">
            <i class="fa-solid fa-floppy-disk"></i> Simpan Pengaturan
        </button>
    </form>

    <form method="post" action="<?= base_url('admin/settings/test-wa') ?>" style="margin-top:14px;padding-top:12px;border-top:1px dashed var(--border);display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
        <input type="text" name="test_phone" value="<?= esc($settings['admin_wa_phone'] ?? '') ?>" placeholder="No. WA tujuan tes (0812...)" style="flex:1;min-width:190px;padding:8px 10px;border:1px solid var(--border);border-radius:8px;font-size:0.82rem;">
        <button type="submit" class="btn btn-ok"><i class="fa-brands fa-whatsapp"></i> Kirim Tes WA CloudChat</button>
    </form>
</div>

<div class="card" style="overflow-x:auto;">
    <h2 style="margin:0 0 10px;font-size:0.98rem;">Log Webhook Masuk dari Maijek</h2>
    <?php if (empty($logs)): ?>
        <div style="font-size:0.82rem;color:var(--muted);">Belum ada webhook masuk.</div>
    <?php else: ?>
        <table style="width:100%;border-collapse:collapse;font-size:0.78rem;">
            <thead>
                <tr style="background:#f8fafc;border-bottom:1px solid var(--border);text-align:left;">
                    <th style="padding:8px;">Waktu</th>
                    <th style="padding:8px;">Event</th>
                    <th style="padding:8px;">Signature</th>
                    <th style="padding:8px;">Catatan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $l): ?>
                    <tr style="border-bottom:1px solid #f1f5f9;">
                        <td style="padding:8px;"><?= esc($l['created_at']) ?></td>
                        <td style="padding:8px;"><code><?= esc($l['event']) ?></code></td>
                        <td style="padding:8px;"><?= !empty($l['signature_valid']) ? '✅ Valid' : '❌ Invalid' ?></td>
                        <td style="padding:8px;"><?= esc($l['response_note']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
