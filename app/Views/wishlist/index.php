<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px;flex-wrap:wrap;">
    <div>
        <h1 style="margin:0;font-size:1.35rem;"><i class="fa-solid fa-heart" style="color:var(--rose);"></i> Wishlist Saya</h1>
        <div style="font-size:0.82rem;color:var(--muted);">Produk favorit yang Anda simpan di LopiShop</div>
    </div>
    <a href="<?= base_url('/') ?>" class="btn-outline" style="padding:7px 14px;font-size:0.82rem;">Jelajahi Produk</a>
</div>

<?php if (empty($products)): ?>
    <div class="card" style="text-align:center;padding:48px;color:var(--muted);">
        <i class="fa-regular fa-heart" style="font-size:2.5rem;color:#cbd5e1;margin-bottom:10px;"></i>
        <div style="font-weight:700;color:var(--navy);margin-bottom:4px;">Wishlist Anda masih kosong</div>
        <div style="font-size:0.84rem;">Klik ikon hati pada produk untuk menyimpannya di sini.</div>
    </div>
<?php else: ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:16px;">
        <?php foreach ($products as $p): ?>
            <div class="card" style="padding:0;overflow:hidden;display:flex;flex-direction:column;">
                <a href="<?= base_url('product/' . $p['slug']) ?>" style="height:155px;background:linear-gradient(135deg,#f0fdfa,#e2e8f0);display:flex;align-items:center;justify-content:center;color:var(--teal);font-size:2.2rem;text-decoration:none;overflow:hidden;">
                    <?php if (!empty($p['image'])): ?>
                        <img src="<?= esc($p['image']) ?>" alt="<?= esc($p['name']) ?>" style="width:100%;height:100%;object-fit:cover;">
                    <?php else: ?>
                        <i class="fa-solid fa-bag-shopping"></i>
                    <?php endif; ?>
                </a>
                <div style="padding:12px 14px;flex:1;display:flex;flex-direction:column;">
                    <a href="<?= base_url('product/' . $p['slug']) ?>" style="font-weight:700;font-size:0.9rem;text-decoration:none;color:var(--navy);margin-bottom:4px;"><?= esc($p['name']) ?></a>
                    <div style="font-size:0.74rem;color:var(--muted);margin-bottom:8px;"><?= esc($p['store_name'] ?: 'LopiShop') ?></div>
                    <div style="font-size:1.05rem;font-weight:800;color:var(--teal-dark);margin-top:auto;">Rp <?= number_format((float)$p['price'], 0, ',', '.') ?></div>
                    <div style="display:flex;gap:6px;margin-top:10px;">
                        <a href="<?= base_url('product/' . $p['slug']) ?>" class="btn-primary" style="flex:1;padding:6px 10px;font-size:0.74rem;">Lihat</a>
                        <button type="button" onclick="toggleWishlist(this, <?= (int)$p['id'] ?>).then(()=>location.reload())" style="border:1px solid #fda4af;background:#fff1f2;color:#be123c;border-radius:8px;padding:6px 10px;cursor:pointer;font-size:0.74rem;" title="Hapus">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
