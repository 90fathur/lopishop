<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<a href="<?= base_url('/') ?>" style="display:inline-flex;align-items:center;gap:6px;text-decoration:none;color:var(--muted);font-size:0.84rem;font-weight:600;margin-bottom:14px;">
    <i class="fa-solid fa-arrow-left"></i> Kembali ke Katalog
</a>

<div class="card" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(290px,1fr));gap:28px;margin-bottom:20px;">
    <?php
        $galList = !empty($gallery) ? $gallery : (!empty($product['image']) ? [['image_url' => $product['image']]] : []);
    ?>
    <div>
        <div style="min-height:310px;border-radius:16px;background:#f4f4f5;display:flex;align-items:center;justify-content:center;color:#a1a1aa;font-size:4.2rem;overflow:hidden;position:relative;">
            <?php if (!empty($galList)): ?>
                <img id="mainProdImg" src="<?= esc($galList[0]['image_url']) ?>" alt="<?= esc($product['name']) ?>" style="width:100%;height:340px;object-fit:cover;display:block;">
            <?php else: ?>
                <i class="fa-solid fa-bag-shopping"></i>
            <?php endif; ?>
            <span style="position:absolute;top:12px;left:12px;background:rgba(24,24,27,0.85);color:#fde68a;padding:4px 10px;border-radius:999px;font-size:0.72rem;font-weight:800;">
                <i class="fa-solid fa-bolt"></i> Siap Kirim Maijek
            </span>
        </div>
        <?php if (count($galList) > 1): ?>
            <div style="display:flex;gap:8px;overflow-x:auto;margin-top:10px;padding-bottom:4px;">
                <?php foreach ($galList as $gi => $gimg): ?>
                    <img src="<?= esc($gimg['image_url']) ?>"
                         onclick="switchProdImg(this)"
                         class="prod-thumb <?= $gi === 0 ? 'active' : '' ?>"
                         alt="Foto <?= $gi + 1 ?>"
                         style="width:66px;height:66px;object-fit:cover;border-radius:10px;cursor:pointer;flex-shrink:0;border:2px solid <?= $gi === 0 ? '#d9480f' : '#e5e7eb' ?>;">
                <?php endforeach; ?>
            </div>
            <script>
            function switchProdImg(el) {
                document.getElementById('mainProdImg').src = el.src;
                document.querySelectorAll('.prod-thumb').forEach(t => t.style.borderColor = '#e5e7eb');
                el.style.borderColor = '#d9480f';
            }
            </script>
        <?php endif; ?>
    </div>
    <div style="display:flex;flex-direction:column;">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:6px;">
            <span style="font-size:0.76rem;font-weight:800;color:var(--teal-dark);background:#f0fdfa;border:1px solid #99f6e4;padding:3px 10px;border-radius:999px;">
                <?= esc($product['category_name'] ?? 'Produk') ?>
            </span>
            <span style="font-size:0.82rem;color:#d97706;font-weight:800;">
                <i class="fa-solid fa-star"></i> <?= number_format((float)($avgRating ?? 4.9), 1) ?>
                <span style="color:var(--muted);font-weight:500;">(<?= count($reviews ?? []) ?> ulasan)</span>
            </span>
        </div>

        <h1 style="margin:4px 0 10px;font-size:1.55rem;line-height:1.25;letter-spacing:-0.4px;"><?= esc($product['name']) ?></h1>

        <?php if (!empty($product['is_promo'])): ?>
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:4px;">
                <span style="background:#dc2626;color:#fff;padding:2px 8px;border-radius:6px;font-size:0.74rem;font-weight:800;">-<?= (int)$product['discount_percent'] ?>%</span>
                <span style="font-size:0.95rem;color:var(--muted);text-decoration:line-through;">Rp <?= number_format((float)$product['price'], 0, ',', '.') ?></span>
            </div>
            <div id="prodPriceDisp" style="font-size:1.85rem;font-weight:800;color:#dc2626;margin-bottom:14px;">
                Rp <?= number_format((float)$product['final_price'], 0, ',', '.') ?>
            </div>
        <?php else: ?>
            <div id="prodPriceDisp" style="font-size:1.8rem;font-weight:800;color:var(--teal-dark);margin-bottom:14px;">
                Rp <?= number_format((float)$product['price'], 0, ',', '.') ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($variants)): ?>
            <div style="margin-bottom:14px;">
                <div style="font-size:0.8rem;font-weight:700;margin-bottom:6px;">Pilih Varian:</div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <?php foreach ($variants as $vi => $vr): ?>
                        <button type="button"
                                class="var-pill"
                                onclick="pickVariant(<?= (int)$vr['id'] ?>, <?= (float)$vr['price'] ?>, <?= (int)$vr['stock'] ?>, this)"
                                style="padding:7px 13px;border-radius:9px;border:1.5px solid <?= $vi === 0 ? '#d9480f' : '#d4d4d8' ?>;background:<?= $vi === 0 ? '#fff7ed' : '#fff' ?>;color:#18181b;font-size:0.8rem;font-weight:700;cursor:pointer;">
                            <?= esc($vr['variant_name']) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
                <div id="varStockNote" style="font-size:0.74rem;color:var(--muted);margin-top:5px;">
                    Stok varian: <strong><?= (int)$variants[0]['stock'] ?></strong>
                </div>
            </div>
        <?php endif; ?>

        <p style="font-size:0.9rem;color:#334155;line-height:1.65;margin:0 0 16px;">
            <?= nl2br(esc($product['description'] ?: 'Produk pilihan berkualitas di LopiShop.')) ?>
        </p>

        <div style="background:#f8fafc;border:1px solid var(--border);border-radius:12px;padding:13px 15px;font-size:0.83rem;margin-bottom:18px;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
                <div>
                    <strong><i class="fa-solid fa-store" style="color:var(--teal);"></i>
                        <?php if (!empty($product['store_slug'])): ?>
                            <a href="<?= base_url('toko/' . $product['store_slug']) ?>" style="text-decoration:none;color:var(--text);"><?= esc($product['store_name']) ?></a>
                        <?php else: ?>
                            <?= esc($product['store_name']) ?>
                        <?php endif; ?>
                    </strong> — <?= esc($product['store_city']) ?>
                    <?php if (!empty($product['store_slug'])): ?>
                        <a href="<?= base_url('toko/' . $product['store_slug']) ?>" style="margin-left:6px;font-size:0.74rem;color:var(--teal-dark);font-weight:700;text-decoration:none;">Kunjungi Toko →</a>
                    <?php endif; ?>
                </div>
                <button type="button" class="btn-outline" style="padding:5px 12px;font-size:0.76rem;" onclick="openLopiChat(<?= (int)$product['store_id'] ?>, <?= (int)$product['id'] ?>)">
                    <i class="fa-regular fa-comment-dots"></i> Chat Penjual
                </button>
            </div>
            <div style="color:var(--muted);margin-top:6px;">Berat: <?= (int)$product['weight_grams'] ?> gram • Stok: <strong><?= (int)$product['stock'] ?></strong> • Terjual: <strong><?= (int)$product['sold_count'] ?></strong></div>
            <div style="color:#0f766e;margin-top:5px;font-weight:700;"><i class="fa-solid fa-truck-fast"></i> Mendukung Kurir Instan Maijek &amp; JNE / J&amp;T / SiCepat / POS</div>
        </div>

        <form action="<?= base_url('cart/add') ?>" method="post" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:auto;">
            <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
            <input type="hidden" id="selectedVariantId" name="variant_id" value="<?= !empty($variants) ? (int)$variants[0]['id'] : 0 ?>">
            <input type="number" name="qty" min="1" max="<?= max(1, (int)$product['stock']) ?>" value="1" style="width:78px;padding:10px 12px;border:1.5px solid #cbd5e1;border-radius:10px;font-size:0.95rem;font-weight:800;">
            <button type="submit" class="btn-primary" style="flex:1;min-width:170px;">
                <i class="fa-solid fa-cart-plus"></i> Tambah &amp; Checkout
            </button>
            <button type="button" class="btn-outline <?= !empty($inWishlist) ? 'saved' : '' ?>" style="border-color:var(--rose);color:var(--rose);" onclick="toggleWishlist(this, <?= (int)$product['id'] ?>)">
                <i class="<?= !empty($inWishlist) ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i> Wishlist
            </button>
        </form>
    </div>
</div>

<!-- Ulasan Pembeli -->
<div class="card">
    <h2 style="margin:0 0 14px;font-size:1.1rem;"><i class="fa-solid fa-star" style="color:#f59e0b;"></i> Ulasan Pembeli (<?= count($reviews ?? []) ?>)</h2>

    <?php if (session()->get('lopi_user_id')): ?>
        <form action="<?= base_url('product/' . (int)$product['id'] . '/review') ?>" method="post" style="background:#f8fafc;border:1px solid var(--border);border-radius:12px;padding:14px;margin-bottom:18px;">
            <div style="font-size:0.82rem;font-weight:700;margin-bottom:8px;">Tulis Ulasan Anda</div>
            <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:8px;">
                <label style="font-size:0.8rem;color:var(--muted);">Rating:</label>
                <select name="rating" style="padding:6px 10px;border:1px solid #cbd5e1;border-radius:8px;font-weight:700;">
                    <option value="5">⭐⭐⭐⭐⭐ (5 - Sangat Bagus)</option>
                    <option value="4">⭐⭐⭐⭐ (4 - Bagus)</option>
                    <option value="3">⭐⭐⭐ (3 - Cukup)</option>
                    <option value="2">⭐⭐ (2 - Kurang)</option>
                    <option value="1">⭐ (1 - Buruk)</option>
                </select>
            </div>
            <textarea name="comment" rows="2" placeholder="Bagikan pengalaman Anda belanja produk ini..." style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:10px;font-family:inherit;font-size:0.84rem;margin-bottom:8px;"></textarea>
            <button type="submit" class="btn-primary" style="padding:8px 14px;font-size:0.82rem;">Kirim Ulasan</button>
        </form>
    <?php else: ?>
        <div style="background:#f8fafc;border:1px dashed #cbd5e1;border-radius:12px;padding:12px 14px;margin-bottom:16px;font-size:0.82rem;color:var(--muted);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
            <span>Ingin menulis ulasan? Masuk dulu menggunakan akun Google Anda.</span>
            <a href="<?= base_url('auth/login') ?>" class="btn-outline" style="padding:6px 12px;font-size:0.78rem;"><i class="fa-brands fa-google"></i> Masuk Google</a>
        </div>
    <?php endif; ?>

    <?php if (empty($reviews)): ?>
        <div style="font-size:0.84rem;color:var(--muted);padding:12px 0;">Belum ada ulasan untuk produk ini. Jadilah yang pertama!</div>
    <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:12px;">
            <?php foreach ($reviews as $rv): ?>
                <div style="border-bottom:1px solid #f1f5f9;padding-bottom:12px;">
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;">
                        <?php if (!empty($rv['user_avatar'])): ?>
                            <img src="<?= esc($rv['user_avatar']) ?>" alt="" style="width:26px;height:26px;border-radius:50%;object-fit:cover;">
                        <?php else: ?>
                            <i class="fa-solid fa-circle-user" style="font-size:1.3rem;color:#94a3b8;"></i>
                        <?php endif; ?>
                        <strong style="font-size:0.84rem;"><?= esc($rv['user_name'] ?: 'Pembeli LopiShop') ?></strong>
                        <span style="color:#f59e0b;font-size:0.78rem;"><?= str_repeat('★', (int)$rv['rating']) ?></span>
                        <span style="font-size:0.72rem;color:var(--muted);margin-left:auto;"><?= esc(substr((string)$rv['created_at'], 0, 10)) ?></span>
                    </div>
                    <div style="font-size:0.84rem;color:#334155;padding-left:34px;"><?= nl2br(esc($rv['comment'])) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<script>
function pickVariant(id, price, stock, btn) {
    document.getElementById('selectedVariantId').value = id;
    document.getElementById('prodPriceDisp').textContent = 'Rp ' + Math.round(price).toLocaleString('id-ID');
    const st = document.getElementById('varStockNote');
    if (st) st.innerHTML = 'Stok varian: <strong>' + stock + '</strong>';
    document.querySelectorAll('.var-pill').forEach(b => {
        b.style.borderColor = '#d4d4d8';
        b.style.background = '#fff';
    });
    btn.style.borderColor = '#d9480f';
    btn.style.background = '#fff7ed';
}
</script>
<?= $this->endSection() ?>
