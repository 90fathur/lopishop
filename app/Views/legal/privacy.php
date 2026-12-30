<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="card" style="max-width:820px;margin:12px auto;padding:26px 24px;line-height:1.75;font-size:0.9rem;">
    <h1 style="margin:0 0 6px;font-size:1.45rem;">Kebijakan Privasi LopiShop</h1>
    <div style="font-size:0.78rem;color:var(--muted);margin-bottom:18px;">Terakhir diperbarui: <?= date('d F Y') ?></div>

    <h3 style="margin:14px 0 6px;font-size:1rem;">1. Data yang Kami Kumpulkan</h3>
    <p>Saat Anda menggunakan LopiShop, kami mengumpulkan data dasar yang diperlukan untuk memproses belanja, yaitu nama, email, foto profil (melalui <strong>Login Akun Google</strong>), nomor telepon/WhatsApp, alamat pengiriman, serta titik koordinat lokasi pengiriman yang Anda pilih sendiri di peta.</p>

    <h3 style="margin:14px 0 6px;font-size:1rem;">2. Penggunaan Data</h3>
    <ul style="margin:0 0 12px;padding-left:20px;">
        <li>Memproses pesanan, menghitung ongkos kirim multi-ekspedisi, dan menampilkan status pelacakan.</li>
        <li>Menghubungkan komunikasi antara Pembeli dan Penjual melalui fitur Live Chat.</li>
        <li>Menyimpan wishlist, buku alamat penerima, dan ulasan produk Anda.</li>
        <li>Menjalankan proses pembayaran QRIS (NotivGo) atau COD secara aman.</li>
    </ul>

    <h3 style="margin:14px 0 6px;font-size:1rem;">3. Pembagian Data ke Pihak Ketiga</h3>
    <p>Kami hanya membagikan informasi pengiriman yang relevan (nama penerima, nomor HP, alamat, dan titik peta) kepada penjual dan mitra kurir yang Anda pilih (seperti <strong>Kurir Instan Maijek</strong>, JNE, J&amp;T, SiCepat, atau POS Indonesia) untuk menyelesaikan pengantaran.</p>

    <h3 style="margin:14px 0 6px;font-size:1rem;">4. Hak Pengguna &amp; Penghapusan Akun</h3>
    <p>Anda dapat meminta pembaruan atau penghapusan data akun Anda kapan saja dengan menghubungi layanan admin LopiShop.</p>
</div>
<?= $this->endSection() ?>
