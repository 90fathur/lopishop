<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<style>
    .store-hero {
        background: #18181b;
        color: #fff;
        border-radius: 16px;
        padding: 22px;
        margin-bottom: 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
        flex-wrap: wrap;
    }
    .store-avatar {
        width: 68px;
        height: 68px;
        border-radius: 16px;
        background: #0e1b38;
        color: #fff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.6rem;
        font-weight: 800;
        flex-shrink: 0;
    }
    .store-stats {
        display: flex;
        gap: 20px;
        flex-wrap: wrap;
        font-size: 0.8rem;
        color: #d4d4d8;
        margin-top: 8px;
    }
    .store-stats strong { color: #fff; }
    .voucher-strip {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }
    .voucher-card {
        background: #f1f5f9;
        border: 1.5px dashed #fb923c;
        border-radius: 12px;
        padding: 12px 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .sp-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(215px, 1fr));
        gap: 14px;
    }
    @media (max-width: 640px) {
        .sp-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    }
    .sp-card {
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 14px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        position: relative;
        box-shadow: var(--shadow-sm);
    }
    .disc-badge {
        position: absolute;
        top: 8px;
        left: 8px;
        background: #dc2626;
        color: #fff;
        padding: 2px 7px;
        border-radius: 6px;
        font-size: 0.68rem;
        font-weight: 800;
    }
    .wish-mini {
        position: absolute;
        top: 8px;
        right: 8px;
        width: 30px;
        height: 30px;
        border-radius: 50%;
        border: 1px solid #e5e7eb;
        background: rgba(255,255,255,0.94);
        color: #71717a;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }
    .wish-mini.saved { color: #dc2626; }
</style>

<a href="<?= base_url('/') ?>" style="display:inline-flex;align-items:center;gap:6px;text-decoration:none;color:var(--muted);font-size:0.82rem;font-weight:600;margin-bottom:12px;">
    <i class="fa-solid fa-arrow-left"></i> Kembali ke Beranda
</a>

<?php if (($store['status'] ?? 'active') === 'suspended' || empty($store['is_active'])): ?>
    <div class="alert alert-error">
        <i class="fa-solid fa-ban"></i> Toko ini sedang tidak aktif atau dalam peninjauan admin.
    </div>
<?php endif; ?>

<section class="store-hero">
    <div style="display:flex;align-items:center;gap:14px;min-width:0;flex:1;">
        <div class="store-avatar"><?= esc(strtoupper(mb_substr((string)$store['name'], 0, 2))) ?></div>
        <div style="min-width:0;">
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <h1 style="margin:0;font-size:1.3rem;"><?= esc($store['name']) ?></h1>
                <?php if (!empty($store['is_verified'])): ?>
                    <span style="background:#0e1b38;color:#fff;padding:2px 8px;border-radius:999px;font-size:0.68rem;font-weight:800;">
                        <i class="fa-solid fa-circle-check"></i> Official / Verified
                    </span>
                <?php endif; ?>
            </div>
            <div style="font-size:0.8rem;color:#a1a1aa;margin-top:3px;">
                <i class="fa-solid fa-location-dot" style="color:#fb923c;"></i> <?= esc($store['zone_name'] ?: $store['city']) ?>
                <?php if (!empty($store['address'])): ?> • <?= esc($store['address']) ?><?php endif; ?>
            </div>
            <div class="store-stats">
                <span><i class="fa-solid fa-box" style="color:#fb923c;"></i> <strong><?= count($products) ?></strong> Produk</span>
                <span><i class="fa-solid fa-star" style="color:#f59e0b;"></i> <strong><?= number_format((float)$avgRating, 1) ?></strong> (<?= (int)$reviewCount ?> ulasan)</span>
                <span><i class="fa-solid fa-bag-shopping" style="color:#fb923c;"></i> <strong><?= (int)$totalSold ?></strong> Terjual</span>
                <span><i class="fa-solid fa-users" style="color:#fb923c;"></i> <strong id="followerCount"><?= (int)$followerCount ?></strong> Pengikut</span>
            </div>
        </div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <button type="button" id="followBtn" onclick="toggleStoreFollow(<?= (int)$store['id'] ?>)" class="<?= !empty($isFollowing) ? 'btn-outline' : 'btn-primary' ?>" style="<?= !empty($isFollowing) ? 'background:#27272a;color:#fff;border-color:#52525b;' : '' ?>">
            <i class="fa-solid <?= !empty($isFollowing) ? 'fa-check' : 'fa-plus' ?>"></i>
            <span><?= !empty($isFollowing) ? 'Mengikuti' : 'Ikuti Toko' ?></span>
        </button>
        <button type="button" class="btn-outline" style="background:transparent;color:#fff;border-color:#52525b;" onclick="openLopiChat(<?= (int)$store['id'] ?>, 0)">
            <i class="fa-regular fa-comment-dots"></i> Chat Toko
        </button>
    </div>
</section>

<!-- VOUCHER KHUSUS TOKO -->
<?php if (!empty($vouchers)): ?>
    <div style="font-weight:800;font-size:0.95rem;margin-bottom:8px;"><i class="fa-solid fa-ticket" style="color:#0e1b38;"></i> Voucher Eksklusif Toko Ini</div>
    <div class="voucher-strip">
        <?php foreach ($vouchers as $v): ?>
            <div class="voucher-card">
                <div>
                    <div style="font-weight:800;font-size:0.9rem;color:#9a3412;">
                        <?= $v['discount_type'] === 'percent' ? 'Diskon ' . (float)$v['discount_value'] . '%' : 'Potongan Rp ' . number_format((float)$v['discount_value'], 0, ',', '.') ?>
                    </div>
                    <div style="font-size:0.74rem;color:#7c2d12;margin-top:2px;">Min. belanja Rp <?= number_format((float)$v['min_spend'], 0, ',', '.') ?></div>
                    <div style="font-size:0.72rem;color:#9a3412;margin-top:2px;">Kode: <code><strong><?= esc($v['code']) ?></strong></code></div>
                </div>
                <button type="button" class="btn-primary" style="padding:6px 10px;font-size:0.72rem;white-space:nowrap;" onclick="copyVoucherCode('<?= esc($v['code']) ?>', this)">
                    Salin
                </button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Filter & Search inside store -->
<div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:14px;">
    <div style="display:flex;gap:6px;flex-wrap:wrap;">
        <a href="<?= base_url('toko/' . $store['slug']) ?>" class="btn-outline" style="padding:5px 12px;font-size:0.78rem;<?= empty($activeCat) ? 'background:#0e1b38;color:#fff;border-color:#0e1b38;' : 'border-color:#e5e7eb;color:#18181b;' ?>">Semua Produk</a>
        <?php foreach ($categories as $c): ?>
            <a href="<?= base_url('toko/' . $store['slug'] . '?category=' . urlencode($c['slug'])) ?>" class="btn-outline" style="padding:5px 12px;font-size:0.78rem;<?= ($activeCat ?? '') === $c['slug'] ? 'background:#0e1b38;color:#fff;border-color:#0e1b38;' : 'border-color:#e5e7eb;color:#18181b;' ?>">
                <?= esc($c['name']) ?>
            </a>
        <?php endforeach; ?>
    </div>
    <form method="get" action="<?= base_url('toko/' . $store['slug']) ?>" style="display:flex;gap:6px;">
        <input type="text" name="q" value="<?= esc($q ?? '') ?>" placeholder="Cari di toko ini..." style="padding:7px 11px;border:1px solid #d4d4d8;border-radius:8px;font-size:0.82rem;">
        <button type="submit" class="btn-primary" style="padding:7px 12px;font-size:0.8rem;"><i class="fa-solid fa-magnifying-glass"></i></button>
    </form>
</div>

<?php if (empty($products)): ?>
    <div class="card" style="text-align:center;padding:38px;color:var(--muted);">Belum ada produk yang cocok di toko ini.</div>
<?php else: ?>
    <div class="sp-grid">
        <?php foreach ($products as $p): ?>
            <div class="sp-card">
                <a href="<?= base_url('product/' . $p['slug']) ?>" style="text-decoration:none;display:block;position:relative;height:160px;background:#f4f4f5;overflow:hidden;">
                    <?php if (!empty($p['image'])): ?>
                        <img src="<?= esc($p['image']) ?>" alt="<?= esc($p['name']) ?>" style="width:100%;height:100%;object-fit:cover;">
                    <?php else: ?>
                        <div style="height:100%;display:flex;align-items:center;justify-content:center;color:#a1a1aa;font-size:2rem;"><i class="fa-solid fa-bag-shopping"></i></div>
                    <?php endif; ?>
                    <?php if (!empty($p['is_promo'])): ?>
                        <span class="disc-badge">-<?= (int)$p['discount_percent'] ?>%</span>
                    <?php endif; ?>
                </a>
                <button type="button" class="wish-mini <?= !empty($p['in_wishlist']) ? 'saved' : '' ?>" onclick="toggleWishlist(this, <?= (int)$p['id'] ?>)">
                    <i class="<?= !empty($p['in_wishlist']) ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
                </button>
                <div style="padding:10px 12px 12px;flex:1;display:flex;flex-direction:column;">
                    <a href="<?= base_url('product/' . $p['slug']) ?>" style="font-weight:700;font-size:0.88rem;color:var(--text);text-decoration:none;line-height:1.3;margin-bottom:6px;"><?= esc($p['name']) ?></a>
                    <div style="margin-top:auto;">
                        <?php if (!empty($p['is_promo'])): ?>
                            <div style="font-size:0.72rem;color:var(--muted);text-decoration:line-through;">Rp <?= number_format((float)$p['price'], 0, ',', '.') ?></div>
                            <div style="font-size:1.02rem;font-weight:800;color:#0e1b38;">Rp <?= number_format((float)$p['final_price'], 0, ',', '.') ?></div>
                        <?php else: ?>
                            <div style="font-size:1.02rem;font-weight:800;color:var(--text);">Rp <?= number_format((float)$p['price'], 0, ',', '.') ?></div>
                        <?php endif; ?>
                        <div style="font-size:0.7rem;color:var(--muted);margin-top:4px;display:flex;justify-content:space-between;">
                            <span style="color:#d97706;font-weight:700;"><i class="fa-solid fa-star"></i> <?= number_format((float)$p['avg_rating'], 1) ?></span>
                            <span>Terjual <?= (int)$p['sold_count'] ?></span>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<script>
async function toggleStoreFollow(storeId) {
    const fd = new FormData();
    fd.append('store_id', storeId);
    const res = await fetch('<?= base_url('api/store/follow') ?>', { method: 'POST', body: fd });
    const data = await res.json();
    if (!data.ok) {
        if (data.need_login) { window.location.href = '<?= base_url('auth/login') ?>'; return; }
        alert(data.message || 'Gagal mengikuti toko.');
        return;
    }
    document.getElementById('followerCount').textContent = data.count;
    const btn = document.getElementById('followBtn');
    if (data.following) {
        btn.innerHTML = '<i class="fa-solid fa-check"></i> <span>Mengikuti</span>';
        btn.style.background = '#27272a';
        btn.style.color = '#fff';
        btn.style.borderColor = '#52525b';
    } else {
        btn.innerHTML = '<i class="fa-solid fa-plus"></i> <span>Ikuti Toko</span>';
        btn.style.background = '';
        btn.style.color = '';
        btn.style.borderColor = '';
    }
}

function copyVoucherCode(code, btn) {
    navigator.clipboard.writeText(code).then(() => {
        const old = btn.textContent;
        btn.textContent = 'Disalin!';
        setTimeout(() => { btn.textContent = old; }, 1600);
    });
}
</script>
<?= $this->endSection() ?>
