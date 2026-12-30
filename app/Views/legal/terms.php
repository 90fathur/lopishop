<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="card" style="max-width:820px;margin:12px auto;padding:26px 24px;line-height:1.75;font-size:0.9rem;">
    <h1 style="margin:0 0 6px;font-size:1.45rem;">Syarat &amp; Ketentuan LopiShop</h1>
    <div style="font-size:0.78rem;color:var(--muted);margin-bottom:18px;">Terakhir diperbarui: <?= date('d F Y') ?></div>

    <h3 style="margin:14px 0 6px;font-size:1rem;">1. Ketentuan Umum</h3>
    <p>LopiShop adalah platform marketplace multi-wilayah yang mempertemukan penjual lokal/UMKM dengan pembeli. Setiap transaksi yang dilakukan di LopiShop tunduk pada ketentuan ini.</p>

    <h3 style="margin:14px 0 6px;font-size:1rem;">2. Pendaftaran &amp; Approval Seller</h3>
    <p>Pendaftaran toko wajib menyertakan wilayah operasional yang benar dan akan melalui proses persetujuan (approval) oleh Admin Wilayah terkait. Admin berhak menangguhkan (suspend) toko yang melanggar ketentuan atau menjual barang terlarang.</p>

    <h3 style="margin:14px 0 6px;font-size:1rem;">3. Pembayaran, Komisi &amp; Pencairan Dana</h3>
    <p>Pembayaran dapat dilakukan melalui COD, Transfer Manual, atau QRIS Dinamis (NotivGo). Dana bersih transaksi yang telah selesai diterima pembeli akan masuk ke saldo toko setelah dipotong komisi platform sesuai tarif yang berlaku di sistem.</p>

    <h3 style="margin:14px 0 6px;font-size:1rem;">4. Pengiriman</h3>
    <p>Pengiriman instan dalam kota didukung oleh mitra <strong>Kurir Maijek</strong>, sedangkan pengiriman luar kota didukung oleh ekspedisi reguler (JNE, J&amp;T, SiCepat, POS Indonesia). Estimasi waktu kirim bersifat perkiraan.</p>
</div>
<?= $this->endSection() ?>
