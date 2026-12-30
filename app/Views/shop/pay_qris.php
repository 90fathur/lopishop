<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div style="max-width:460px;margin:18px auto;">
    <div class="card" style="padding:24px;text-align:center;">
        <div style="display:inline-flex;align-items:center;gap:6px;background:#fff7ed;color:#9a3412;border:1px solid #fed7aa;padding:4px 12px;border-radius:999px;font-size:0.75rem;font-weight:800;margin-bottom:10px;">
            <i class="fa-solid fa-qrcode"></i> QRIS Dinamis • NotivGo
        </div>
        <h1 style="margin:0 0 4px;font-size:1.3rem;">Selesaikan Pembayaran</h1>
        <div style="font-size:0.82rem;color:var(--muted);margin-bottom:14px;">Invoice: <code><strong><?= esc($order['invoice_no']) ?></strong></code></div>

        <div style="background:#f4f5f6;border-radius:12px;padding:12px;margin-bottom:16px;">
            <div style="font-size:0.76rem;color:var(--muted);">Total yang Harus Dibayar</div>
            <div style="font-size:1.65rem;font-weight:800;color:#d9480f;">Rp <?= number_format((float)$order['total_amount'], 0, ',', '.') ?></div>
        </div>

        <?php if (!empty($errorMsg)): ?>
            <div class="alert alert-error" style="text-align:left;">
                <i class="fa-solid fa-triangle-exclamation"></i> <?= esc($errorMsg) ?>
            </div>
            <a href="<?= base_url('track/' . $order['invoice_no']) ?>" class="btn-outline" style="width:100%;">Lihat Status Pesanan</a>
        <?php elseif (!empty($tx)): ?>
            <div style="background:#fff;border:1.5px solid #e5e7eb;border-radius:14px;padding:14px;display:inline-block;margin-bottom:14px;">
                <?php if (!empty($tx['qris_png_base64'])): ?>
                    <img src="<?= str_starts_with((string)$tx['qris_png_base64'], 'data:') ? esc($tx['qris_png_base64']) : 'data:image/png;base64,' . esc($tx['qris_png_base64']) ?>"
                         alt="QRIS Pembayaran" style="width:230px;height:230px;object-fit:contain;display:block;">
                <?php else: ?>
                    <div id="qrisBox" style="width:220px;height:220px;display:flex;align-items:center;justify-content:center;font-size:0.78rem;color:var(--muted);">Menyiapkan QRIS...</div>
                <?php endif; ?>
            </div>

            <div style="font-size:0.8rem;color:var(--muted);margin-bottom:14px;">
                Scan menggunakan <strong>DANA, OVO, GoPay, ShopeePay, LinkAja, atau Mobile Banking</strong>.<br>
                Batas waktu: <strong id="payCountdown" style="color:#dc2626;">15:00</strong>
            </div>

            <div id="payStatusMsg" style="font-size:0.8rem;color:#52525b;margin-bottom:12px;">
                <i class="fa-solid fa-spinner fa-spin"></i> Menunggu pembayaran (cek otomatis tiap 5 detik)...
            </div>

            <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap;">
                <button type="button" class="btn-primary" onclick="checkPaymentNow(true)">
                    <i class="fa-solid fa-rotate"></i> Saya Sudah Bayar
                </button>
                <a href="<?= base_url('track/' . $order['invoice_no']) ?>" class="btn-outline">Lihat Pesanan</a>
            </div>

            <script>
            const PAY_INVOICE = '<?= esc($order['invoice_no']) ?>';
            const PAY_EXPIRES = <?= !empty($tx['expires_at']) ? (strtotime((string)$tx['expires_at']) * 1000) : ((time() + 900) * 1000) ?>;

            function updatePayTimer() {
                const rem = Math.max(0, Math.floor((PAY_EXPIRES - Date.now()) / 1000));
                const m = String(Math.floor(rem / 60)).padStart(2, '0');
                const s = String(rem % 60).padStart(2, '0');
                const el = document.getElementById('payCountdown');
                if (el) el.textContent = m + ':' + s;
            }
            setInterval(updatePayTimer, 1000);
            updatePayTimer();

            async function checkPaymentNow(manual = false) {
                const msg = document.getElementById('payStatusMsg');
                if (manual) msg.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Memeriksa status ke NotivGo...';
                try {
                    const res = await fetch('<?= base_url('api/payment/status/' . $order['invoice_no']) ?>');
                    const data = await res.json();
                    if (data.status === 'paid') {
                        msg.innerHTML = '<strong style="color:#16a34a;"><i class="fa-solid fa-circle-check"></i> Pembayaran diterima! Mengalihkan...</strong>';
                        setTimeout(() => { window.location.href = data.redirect; }, 1000);
                    } else if (data.status === 'expired' || data.status === 'canceled') {
                        msg.innerHTML = '<strong style="color:#dc2626;">QRIS kedaluwarsa. Muat ulang halaman untuk membuat QRIS baru.</strong>';
                    } else if (manual) {
                        msg.innerHTML = 'Belum terdeteksi masuk. Tunggu beberapa detik setelah transfer lalu cek lagi.';
                    }
                } catch (e) {}
            }
            setInterval(() => checkPaymentNow(false), 5000);
            </script>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
