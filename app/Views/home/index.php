<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<style>
    /* Modern Hero Grid */
    .hero-grid {
        display: grid;
        grid-template-columns: 1.75fr 1fr;
        gap: 14px;
        margin-bottom: 22px;
    }
    @media (max-width: 860px) { .hero-grid { grid-template-columns: 1fr; } }

    .hero-main {
        background: radial-gradient(circle at 85% 20%, rgba(20, 184, 166, 0.35), transparent 55%),
                    linear-gradient(135deg, #0f172a 0%, #115e59 100%);
        color: #fff;
        border-radius: 20px;
        padding: 32px 28px;
        position: relative;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 260px;
        box-shadow: var(--shadow-md);
    }
    .hero-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 999px;
        background: rgba(245, 158, 11, 0.22);
        border: 1px solid rgba(251, 191, 36, 0.45);
        color: #fde68a;
        font-size: 0.74rem;
        font-weight: 800;
        width: fit-content;
        margin-bottom: 12px;
    }
    .hero-main h1 {
        margin: 0 0 10px;
        font-size: clamp(1.55rem, 2.8vw, 2.15rem);
        line-height: 1.18;
        letter-spacing: -0.6px;
    }
    .hero-main p {
        margin: 0 0 18px;
        color: #ccfbf1;
        font-size: 0.92rem;
        line-height: 1.6;
        max-width: 520px;
    }
    .hero-cta-row { display: flex; gap: 10px; flex-wrap: wrap; }
    .hero-btn-amber {
        background: #ffffff;
        color: #18181b;
        padding: 10px 18px;
        border-radius: 10px;
        font-weight: 800;
        font-size: 0.85rem;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 7px;
    }
    .hero-btn-ghost {
        background: rgba(255,255,255,0.12);
        border: 1px solid rgba(255,255,255,0.28);
        color: #fff;
        padding: 11px 18px;
        border-radius: 12px;
        font-weight: 700;
        font-size: 0.86rem;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        cursor: pointer;
    }

    .hero-side { display: grid; gap: 14px; }
    .mini-banner {
        border-radius: 18px;
        padding: 18px 20px;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        text-decoration: none;
        box-shadow: var(--shadow-sm);
        transition: transform .15s;
    }
    .mini-banner:hover { transform: translateY(-2px); }
    .mini-banner-1 { background: #9a3412; }
    .mini-banner-2 { background: #27272a; }
    .mini-banner h3 { margin: 0 0 4px; font-size: 1rem; }
    .mini-banner p { margin: 0; font-size: 0.78rem; opacity: 0.88; }
    .mini-icon {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        background: rgba(255,255,255,0.18);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        flex-shrink: 0;
    }

    /* Trust Features Strip */
    .trust-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 12px;
        margin-bottom: 22px;
    }
    .trust-item {
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 14px;
        padding: 12px 14px;
        display: flex;
        align-items: center;
        gap: 12px;
        box-shadow: var(--shadow-sm);
    }
    .trust-icon {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        flex-shrink: 0;
    }

    /* Category Row */
    .section-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 12px;
        flex-wrap: wrap;
    }
    .section-head h2 { margin: 0; font-size: 1.15rem; font-weight: 800; letter-spacing: -0.3px; }
    .cat-row {
        display: flex;
        gap: 10px;
        overflow-x: auto;
        padding-bottom: 6px;
        margin-bottom: 22px;
    }
    .cat-pill {
        white-space: nowrap;
        padding: 9px 16px;
        border-radius: 999px;
        font-size: 0.82rem;
        font-weight: 700;
        text-decoration: none;
        background: #fff;
        border: 1px solid var(--border);
        color: var(--navy);
        display: inline-flex;
        align-items: center;
        gap: 7px;
        box-shadow: var(--shadow-sm);
        transition: all .15s;
    }
    .cat-pill.active, .cat-pill:hover {
        background: var(--teal);
        border-color: var(--teal);
        color: #fff;
    }

    /* Flash Sale Bar */
    .flash-box {
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 18px;
        padding: 16px 18px;
        margin-bottom: 24px;
        box-shadow: var(--shadow-sm);
    }
    .countdown {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.78rem;
        font-weight: 800;
    }
    .cd-chip {
        background: var(--navy);
        color: #fff;
        padding: 3px 7px;
        border-radius: 6px;
        min-width: 28px;
        text-align: center;
    }

    /* Product Grid */
    .product-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(225px, 1fr));
        gap: 16px;
    }
    @media (max-width: 640px) {
        .hero-main { padding: 22px 18px; min-height: auto; border-radius: 16px; }
        .hero-main h1 { font-size: 1.38rem; }
        .hero-main p { font-size: 0.84rem; margin-bottom: 14px; }
        .hero-btn-amber, .hero-btn-ghost { padding: 9px 14px; font-size: 0.8rem; }
        .mini-banner { padding: 14px 16px; border-radius: 14px; }
        .trust-grid { grid-template-columns: 1fr 1fr; gap: 8px; }
        .trust-item { padding: 10px; gap: 8px; }
        .trust-icon { width: 34px; height: 34px; font-size: 0.9rem; }
        .flash-box { padding: 12px; border-radius: 14px; }
        .product-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .p-thumb { height: 130px; }
        .p-body { padding: 9px 10px 11px; }
        .p-title { font-size: 0.82rem; }
        .p-store { font-size: 0.68rem; margin-bottom: 5px; }
        .p-price { font-size: 0.92rem; }
        .p-meta { font-size: 0.66rem; }
        .p-actions { gap: 4px; margin-top: 8px; padding-top: 8px; }
        .p-act-btn { padding: 5px 6px; font-size: 0.68rem; }
    }
    .p-card {
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 16px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        position: relative;
        transition: transform .16s, box-shadow .16s;
        box-shadow: var(--shadow-sm);
    }
    .p-card:hover {
        transform: translateY(-3px);
        box-shadow: var(--shadow-md);
    }
    .p-thumb-link { text-decoration: none; display: block; position: relative; }
    .p-thumb {
        height: 175px;
        background: #f4f4f5;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #a1a1aa;
        font-size: 2.4rem;
        overflow: hidden;
    }
    .p-thumb img { width: 100%; height: 100%; object-fit: cover; transition: transform .25s; }
    .p-card:hover .p-thumb img { transform: scale(1.04); }
    .p-badge {
        position: absolute;
        top: 10px;
        left: 10px;
        background: rgba(15, 23, 42, 0.85);
        color: #fde68a;
        padding: 3px 8px;
        border-radius: 999px;
        font-size: 0.68rem;
        font-weight: 800;
        backdrop-filter: blur(4px);
    }
    .wish-btn {
        position: absolute;
        top: 10px;
        right: 10px;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        border: 1px solid rgba(255,255,255,0.8);
        background: rgba(255,255,255,0.92);
        color: #64748b;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        box-shadow: 0 3px 10px rgba(0,0,0,0.08);
    }
    .wish-btn.saved { color: var(--rose); }
    .p-body { padding: 12px 14px 14px; flex: 1; display: flex; flex-direction: column; }
    .p-title {
        font-size: 0.92rem;
        font-weight: 700;
        margin-bottom: 5px;
        color: var(--navy);
        line-height: 1.35;
        text-decoration: none;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .p-store { font-size: 0.74rem; color: var(--muted); margin-bottom: 8px; display: flex; align-items: center; gap: 5px; }
    .p-price { font-size: 1.08rem; font-weight: 800; color: var(--teal-dark); margin-top: auto; }
    .p-meta {
        font-size: 0.72rem;
        color: var(--muted);
        margin-top: 6px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .p-rating { color: #d97706; font-weight: 700; }
    .p-actions {
        display: flex;
        gap: 6px;
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px solid #f1f5f9;
    }
    .p-act-btn {
        flex: 1;
        border: 1px solid var(--border);
        background: #f8fafc;
        color: var(--navy);
        border-radius: 8px;
        padding: 6px 8px;
        font-size: 0.72rem;
        font-weight: 700;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
    }
    .p-act-btn:hover { background: #f0fdfa; border-color: var(--teal); color: var(--teal-dark); }
    .p-act-btn.primary { background: var(--teal); border-color: var(--teal); color: #fff; }
    .p-act-btn.primary:hover { background: var(--teal-dark); }
</style>

<!-- HERO SLIDER (DINAMIS DARI ADMIN) -->
<section class="hero-grid">
    <div style="position:relative;border-radius:20px;overflow:hidden;box-shadow:var(--shadow-md);">
        <?php
            $heroSlides = !empty($banners) ? $banners : [[
                'badge' => 'Marketplace Lokal Generasi Baru',
                'title' => 'Belanja Produk Mandar & UMKM Pilihan, Sampai Lebih Cepat!',
                'subtitle' => 'Live Chat Penjual, Login Akun Google satu klik, kirim instan via Kurir Maijek serta JNE, J&T, SiCepat & POS.',
                'cta_text' => 'Belanja Sekarang',
                'link_url' => '#katalog',
                'bg_style' => 'linear-gradient(135deg, #0f172a 0%, #115e59 100%)',
            ]];
        ?>
        <?php foreach ($heroSlides as $idx => $sl): ?>
            <div class="hero-main hero-slide" data-slide="<?= $idx ?>" style="background:<?= esc($sl['bg_style']) ?>;border-radius:0;box-shadow:none;display:<?= $idx === 0 ? 'flex' : 'none' ?>;">
                <div>
                    <div class="hero-badge"><i class="fa-solid fa-sparkles"></i> <?= esc($sl['badge'] ?: 'Promo LopiShop') ?></div>
                    <h1><?= esc($sl['title']) ?></h1>
                    <p><?= esc($sl['subtitle'] ?: '') ?></p>
                </div>
                <div class="hero-cta-row">
                    <a href="<?= esc($sl['link_url'] ?: '#katalog') ?>" class="hero-btn-amber"><i class="fa-solid fa-bag-shopping"></i> <?= esc($sl['cta_text'] ?: 'Belanja Sekarang') ?></a>
                    <button type="button" class="hero-btn-ghost" onclick="openLopiChat()"><i class="fa-solid fa-comments"></i> Chat Penjual</button>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (count($heroSlides) > 1): ?>
            <div style="position:absolute;bottom:14px;right:18px;display:flex;gap:6px;z-index:5;">
                <?php foreach ($heroSlides as $idx => $sl): ?>
                    <button type="button" class="hero-dot" onclick="goHeroSlide(<?= $idx ?>)" style="width:<?= $idx === 0 ? '22px' : '8px' ?>;height:8px;border-radius:999px;border:none;background:<?= $idx === 0 ? '#fde68a' : 'rgba(255,255,255,0.45)' ?>;cursor:pointer;transition:all .2s;" aria-label="Slide <?= $idx + 1 ?>"></button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <div class="hero-side">
        <a href="#katalog" class="mini-banner mini-banner-1">
            <div>
                <h3><i class="fa-solid fa-bolt" style="color:#fde68a;"></i> Kirim Instan Maijek</h3>
                <p>Diantar langsung dalam kota Polewali &amp; sekitarnya.</p>
            </div>
            <span class="mini-icon"><i class="fa-solid fa-motorcycle"></i></span>
        </a>
        <a href="<?= base_url('auth/login') ?>" class="mini-banner mini-banner-2">
            <div>
                <h3>Login Cepat Google</h3>
                <p>Simpan Wishlist, Ulasan &amp; Riwayat Chat otomatis.</p>
            </div>
            <span class="mini-icon"><i class="fa-brands fa-google"></i></span>
        </a>
    </div>
</section>

<!-- TRUST FEATURES -->
<section class="trust-grid">
    <div class="trust-item">
        <span class="trust-icon" style="background:#ccfbf1;color:#0f766e;"><i class="fa-solid fa-comments"></i></span>
        <div>
            <div style="font-size:0.84rem;font-weight:800;">Live Chat Penjual</div>
            <div style="font-size:0.74rem;color:var(--muted);">Tanya stok &amp; kirim instan</div>
        </div>
    </div>
    <div class="trust-item">
        <span class="trust-icon" style="background:#fef3c7;color:#b45309;"><i class="fa-solid fa-truck-fast"></i></span>
        <div>
            <div style="font-size:0.84rem;font-weight:800;">Multi-Ekspedisi</div>
            <div style="font-size:0.74rem;color:var(--muted);">Maijek, JNE, J&amp;T, SiCepat, POS</div>
        </div>
    </div>
    <div class="trust-item">
        <span class="trust-icon" style="background:#e0f2fe;color:#0369a1;"><i class="fa-brands fa-google"></i></span>
        <div>
            <div style="font-size:0.84rem;font-weight:800;">Login Akun Google</div>
            <div style="font-size:0.74rem;color:var(--muted);">Tanpa ribet hafal password</div>
        </div>
    </div>
    <div class="trust-item">
        <span class="trust-icon" style="background:#ffe4e6;color:#be123c;"><i class="fa-solid fa-heart"></i></span>
        <div>
            <div style="font-size:0.84rem;font-weight:800;">Wishlist &amp; Ulasan</div>
            <div style="font-size:0.74rem;color:var(--muted);">Simpan &amp; beri rating produk</div>
        </div>
    </div>
</section>

<!-- FLASH SALE LOKAL -->
<?php if (!empty($flashProducts) && empty($q) && empty($activeCat)): ?>
<section class="flash-box">
    <div class="section-head">
        <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
            <h2 style="color:var(--rose);"><i class="fa-solid fa-fire"></i> Pilihan Kilat Hari Ini</h2>
            <div class="countdown" id="lopiCountdown">
                <span class="cd-chip" id="cdH">05</span>:
                <span class="cd-chip" id="cdM">42</span>:
                <span class="cd-chip" id="cdS">18</span>
            </div>
        </div>
        <a href="#katalog" style="font-size:0.8rem;font-weight:700;color:var(--teal-dark);text-decoration:none;">Lihat Semua <i class="fa-solid fa-arrow-right"></i></a>
    </div>
    <div class="product-grid">
        <?php foreach ($flashProducts as $p): ?>
            <div class="p-card">
                <a href="<?= base_url('product/' . $p['slug']) ?>" class="p-thumb-link">
                    <div class="p-thumb" style="height:145px;">
                        <?php if (!empty($p['image'])): ?>
                            <img src="<?= esc($p['image']) ?>" alt="<?= esc($p['name']) ?>">
                        <?php else: ?>
                            <i class="fa-solid fa-bag-shopping"></i>
                        <?php endif; ?>
                    </div>
                    <span class="p-badge"><i class="fa-solid fa-bolt"></i> Instan</span>
                </a>
                <button type="button" class="wish-btn <?= !empty($p['in_wishlist']) ? 'saved' : '' ?>" onclick="toggleWishlist(this, <?= (int)$p['id'] ?>)" title="Simpan ke Wishlist">
                    <i class="<?= !empty($p['in_wishlist']) ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
                </button>
                <div class="p-body">
                    <a href="<?= base_url('product/' . $p['slug']) ?>" class="p-title"><?= esc($p['name']) ?></a>
                    <div class="p-price">Rp <?= number_format((float)$p['price'], 0, ',', '.') ?></div>
                    <div class="p-meta">
                        <span class="p-rating"><i class="fa-solid fa-star"></i> <?= number_format((float)($p['avg_rating'] ?? 4.9), 1) ?></span>
                        <span>Terjual <?= (int)$p['sold_count'] ?></span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- CATEGORY PILLS -->
<div id="katalog" class="section-head">
    <h2><?= !empty($q) ? 'Hasil pencarian: "' . esc($q) . '"' : 'Jelajahi Produk Pilihan' ?></h2>
    <span style="font-size:0.78rem;color:var(--muted);"><?= count($products) ?> produk ditemukan</span>
</div>
<div class="cat-row">
    <a href="<?= base_url('/') ?>" class="cat-pill <?= empty($activeCat) ? 'active' : '' ?>"><i class="fa-solid fa-border-all"></i> Semua</a>
    <?php foreach ($categories as $c): ?>
        <a href="<?= base_url('/?category=' . urlencode($c['slug'])) ?>" class="cat-pill <?= ($activeCat ?? '') === $c['slug'] ? 'active' : '' ?>">
            <i class="fa-solid <?= esc($c['icon'] ?? 'fa-box') ?>"></i> <?= esc($c['name']) ?>
        </a>
    <?php endforeach; ?>
</div>

<?php if (empty($products)): ?>
    <div class="card" style="text-align:center;padding:48px;color:var(--muted);">
        <i class="fa-solid fa-box-open" style="font-size:2.4rem;color:#cbd5e1;margin-bottom:10px;"></i>
        <div style="font-weight:700;color:var(--navy);margin-bottom:4px;">Belum ada produk ditemukan</div>
        <div style="font-size:0.84rem;">Coba kata kunci lain atau pilih kategori "Semua".</div>
    </div>
<?php else: ?>
    <div class="product-grid">
        <?php foreach ($products as $p): ?>
            <div class="p-card">
                <a href="<?= base_url('product/' . $p['slug']) ?>" class="p-thumb-link">
                    <div class="p-thumb">
                        <?php if (!empty($p['image'])): ?>
                            <img src="<?= esc($p['image']) ?>" alt="<?= esc($p['name']) ?>">
                        <?php else: ?>
                            <i class="fa-solid fa-bag-shopping"></i>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($p['is_promo'])): ?>
                        <span class="p-badge" style="background:#dc2626;color:#fff;">-<?= (int)$p['discount_percent'] ?>%</span>
                    <?php else: ?>
                        <span class="p-badge"><i class="fa-solid fa-bolt"></i> Maijek</span>
                    <?php endif; ?>
                </a>
                <button type="button" class="wish-btn <?= !empty($p['in_wishlist']) ? 'saved' : '' ?>" onclick="toggleWishlist(this, <?= (int)$p['id'] ?>)" title="Simpan ke Wishlist">
                    <i class="<?= !empty($p['in_wishlist']) ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
                </button>
                <div class="p-body">
                    <a href="<?= base_url('product/' . $p['slug']) ?>" class="p-title"><?= esc($p['name']) ?></a>
                    <div class="p-store">
                        <i class="fa-solid fa-store" style="color:var(--teal);"></i>
                        <?php if (!empty($p['store_slug'])): ?>
                            <a href="<?= base_url('toko/' . $p['store_slug']) ?>" style="text-decoration:none;color:inherit;font-weight:600;"><?= esc($p['store_name'] ?: 'Toko LopiShop') ?></a>
                        <?php else: ?>
                            <?= esc($p['store_name'] ?: 'Toko LopiShop') ?>
                        <?php endif; ?>
                        • <?= esc($p['store_city'] ?: '-') ?>
                    </div>
                    <?php if (!empty($p['is_promo'])): ?>
                        <div style="font-size:0.72rem;color:var(--muted);text-decoration:line-through;margin-top:auto;">Rp <?= number_format((float)$p['price'], 0, ',', '.') ?></div>
                        <div class="p-price" style="color:#dc2626;margin-top:0;">Rp <?= number_format((float)$p['final_price'], 0, ',', '.') ?></div>
                    <?php else: ?>
                        <div class="p-price">Rp <?= number_format((float)$p['price'], 0, ',', '.') ?></div>
                    <?php endif; ?>
                    <div class="p-meta">
                        <span class="p-rating"><i class="fa-solid fa-star"></i> <?= number_format((float)($p['avg_rating'] ?? 4.9), 1) ?></span>
                        <span>Stok <?= (int)$p['stock'] ?> • Terjual <?= (int)$p['sold_count'] ?></span>
                    </div>
                    <div class="p-actions">
                        <button type="button" class="p-act-btn" onclick="openLopiChat(<?= (int)$p['store_id'] ?>, <?= (int)$p['id'] ?>)">
                            <i class="fa-regular fa-comment-dots"></i> Chat
                        </button>
                        <a href="<?= base_url('product/' . $p['slug']) ?>" class="p-act-btn primary">
                            <i class="fa-solid fa-bag-shopping"></i> Lihat
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<script>
(function(){
    const hEl = document.getElementById('cdH');
    const mEl = document.getElementById('cdM');
    const sEl = document.getElementById('cdS');
    if (!hEl) return;
    let total = 5 * 3600 + 42 * 60 + 18;
    setInterval(() => {
        total = total > 0 ? total - 1 : 6 * 3600;
        const h = String(Math.floor(total / 3600)).padStart(2, '0');
        const m = String(Math.floor((total % 3600) / 60)).padStart(2, '0');
        const s = String(total % 60).padStart(2, '0');
        hEl.textContent = h; mEl.textContent = m; sEl.textContent = s;
    }, 1000);
})();

let heroIdx = 0;
function goHeroSlide(n) {
    const slides = document.querySelectorAll('.hero-slide');
    const dots = document.querySelectorAll('.hero-dot');
    if (slides.length <= 1) return;
    heroIdx = (n + slides.length) % slides.length;
    slides.forEach((el, i) => { el.style.display = i === heroIdx ? 'flex' : 'none'; });
    dots.forEach((d, i) => {
        d.style.width = i === heroIdx ? '22px' : '8px';
        d.style.background = i === heroIdx ? '#fde68a' : 'rgba(255,255,255,0.45)';
    });
}
if (document.querySelectorAll('.hero-slide').length > 1) {
    setInterval(() => goHeroSlide(heroIdx + 1), 5500);
}
</script>
<?= $this->endSection() ?>
