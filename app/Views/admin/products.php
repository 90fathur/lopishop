<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<div class="card" style="margin-bottom:14px;">
    <strong style="display:block;font-size:13px;margin-bottom:10px;"><i class="fa-solid fa-plus" style="color:var(--teal);"></i> Tambah Produk Baru (Upload Foto Asli)</strong>
    <form method="post" action="<?= base_url('admin/products/save') ?>" enctype="multipart/form-data" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:8px;align-items:end;">
        <div><label style="font-size:11px;font-weight:600;">Nama Produk *</label><input type="text" name="name" required class="inp" placeholder="Nama produk"></div>
        <div><label style="font-size:11px;font-weight:600;">Toko *</label>
            <select name="store_id" required class="inp">
                <?php foreach ($stores as $s): ?>
                    <option value="<?= (int)$s['id'] ?>"><?= esc($s['name']) ?> <?= ($s['status'] ?? 'active') === 'suspended' ? '(SUSPEND)' : '' ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div><label style="font-size:11px;font-weight:600;">Kategori</label>
            <select name="category_id" class="inp">
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['id'] ?>"><?= esc($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div><label style="font-size:11px;font-weight:600;">Harga (Rp) *</label><input type="number" name="price" required min="0" class="inp" value="25000"></div>
        <div><label style="font-size:11px;font-weight:600;">Harga Promo (Coret)</label><input type="number" name="promo_price" min="0" class="inp" placeholder="Opsional"></div>
        <div><label style="font-size:11px;font-weight:600;">Promo s/d Tanggal</label><input type="date" name="promo_end" class="inp"></div>
        <div><label style="font-size:11px;font-weight:600;">Stok *</label><input type="number" name="stock" required min="0" class="inp" value="20"></div>
        <div><label style="font-size:11px;font-weight:600;">Berat (gram)</label><input type="number" name="weight_grams" min="100" class="inp" value="500"></div>
        <div><label style="font-size:11px;font-weight:600;">Foto Utama (JPG/PNG/WebP)</label><input type="file" name="image_file" accept=".jpg,.jpeg,.png,.webp" class="inp" style="padding:4px 6px;"></div>
        <div><label style="font-size:11px;font-weight:600;">Foto Galeri Tambahan (Bisa Banyak)</label><input type="file" name="gallery_files[]" accept=".jpg,.jpeg,.png,.webp" multiple class="inp" style="padding:4px 6px;"></div>
        <div><label style="font-size:11px;font-weight:600;">Atau URL Foto</label><input type="url" name="image" class="inp" placeholder="https://..."></div>
        <div style="grid-column:1 / -1;display:flex;gap:8px;align-items:end;flex-wrap:wrap;">
            <div style="flex:1;min-width:220px;"><label style="font-size:11px;font-weight:600;">Deskripsi</label><input type="text" name="description" class="inp" placeholder="Deskripsi singkat produk..."></div>
            <button type="submit" class="btn btn-primary" style="height:32px;"><i class="fa-solid fa-cloud-arrow-up"></i> Simpan Produk</button>
        </div>
    </form>
</div>

<div class="card">
    <strong style="display:block;font-size:13px;margin-bottom:10px;">Daftar Produk (<?= count($products) ?>)</strong>
    <table class="tbl">
        <thead>
            <tr>
                <th>Produk</th>
                <th>Toko &amp; Kategori</th>
                <th>Harga</th>
                <th>Stok / Terjual</th>
                <th>Status</th>
                <th style="text-align:right;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($products)): ?>
                <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:18px;">Belum ada produk.</td></tr>
            <?php endif; ?>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <div style="width:40px;height:40px;border-radius:8px;background:#f0fdfa;display:flex;align-items:center;justify-content:center;color:var(--teal);overflow:hidden;flex-shrink:0;">
                                <?php if (!empty($p['image'])): ?>
                                    <img src="<?= esc($p['image']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                                <?php else: ?>
                                    <i class="fa-solid fa-bag-shopping"></i>
                                <?php endif; ?>
                            </div>
                            <div>
                                <a href="<?= base_url('product/' . $p['slug']) ?>" target="_blank" style="font-weight:700;color:var(--navy);text-decoration:none;"><?= esc($p['name']) ?></a>
                                <div style="font-size:10.5px;color:var(--muted);"><?= (int)$p['weight_grams'] ?>g</div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <?= esc($p['store_name']) ?>
                        <?php if (($p['store_status'] ?? 'active') === 'suspended'): ?><span class="pill pill-red">Suspend</span><?php endif; ?>
                        <div style="font-size:11px;color:var(--muted);"><?= esc($p['category_name'] ?: '-') ?></div>
                    </td>
                    <td>
                        <?php if (!empty($p['promo_price']) && (float)$p['promo_price'] < (float)$p['price']): ?>
                            <div style="font-size:10.5px;color:var(--muted);text-decoration:line-through;">Rp <?= number_format((float)$p['price'], 0, ',', '.') ?></div>
                            <strong style="color:#dc2626;">Rp <?= number_format((float)$p['promo_price'], 0, ',', '.') ?></strong>
                        <?php else: ?>
                            <strong>Rp <?= number_format((float)$p['price'], 0, ',', '.') ?></strong>
                        <?php endif; ?>
                    </td>
                    <td><?= (int)$p['stock'] ?> / <?= (int)$p['sold_count'] ?></td>
                    <td><?= !empty($p['is_active']) ? '<span class="pill pill-green">Tayang</span>' : '<span class="pill pill-gray">Nonaktif</span>' ?></td>
                    <td style="text-align:right;white-space:nowrap;">
                        <button type="button" class="btn btn-primary" onclick='openEditModal(<?= json_encode([
                            "id" => (int)$p["id"],
                            "name" => (string)$p["name"],
                            "category_id" => (int)($p["category_id"] ?? 0),
                            "price" => (float)$p["price"],
                            "promo_price" => $p["promo_price"] !== null ? (float)$p["promo_price"] : "",
                            "promo_end" => !empty($p["promo_end"]) ? substr((string)$p["promo_end"], 0, 10) : "",
                            "stock" => (int)$p["stock"],
                            "weight_grams" => (int)$p["weight_grams"],
                            "description" => (string)($p["description"] ?? ""),
                            "image" => (string)($p["image"] ?? ""),
                            "gallery" => $p["gallery"] ?? [],
                            "variants" => $p["variants"] ?? [],
                        ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'><i class="fa-solid fa-pen"></i> Edit</button>
                        <form method="post" action="<?= base_url('admin/products/' . $p['id'] . '/toggle') ?>" style="display:inline;">
                            <button type="submit" class="btn <?= !empty($p['is_active']) ? 'btn-warn' : 'btn-ok' ?>">
                                <?= !empty($p['is_active']) ? 'Off' : 'On' ?>
                            </button>
                        </form>
                        <form method="post" action="<?= base_url('admin/products/' . $p['id'] . '/delete') ?>" style="display:inline;" onsubmit="return confirm('Hapus produk ini?')">
                            <button type="submit" class="btn btn-danger"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Edit Product Modal -->
<div id="editModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:100;align-items:center;justify-content:center;padding:16px;">
    <div class="card" style="width:100%;max-width:500px;padding:18px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <strong style="font-size:14px;">Edit Produk</strong>
            <button type="button" class="btn" onclick="closeEditModal()"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="editForm" method="post" enctype="multipart/form-data">
            <div style="margin-bottom:8px;"><label style="font-size:11px;font-weight:600;">Nama Produk</label><input type="text" name="name" id="edName" required class="inp"></div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px;">
                <div><label style="font-size:11px;font-weight:600;">Harga (Rp)</label><input type="number" name="price" id="edPrice" required class="inp"></div>
                <div><label style="font-size:11px;font-weight:600;">Harga Promo (Coret)</label><input type="number" name="promo_price" id="edPromo" min="0" class="inp" placeholder="Kosongkan jika tidak promo"></div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px;">
                <div><label style="font-size:11px;font-weight:600;">Promo s/d Tanggal</label><input type="date" name="promo_end" id="edPromoEnd" class="inp"></div>
                <div><label style="font-size:11px;font-weight:600;">Stok</label><input type="number" name="stock" id="edStock" required class="inp"></div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px;">
                <div><label style="font-size:11px;font-weight:600;">Berat (g)</label><input type="number" name="weight_grams" id="edWeight" required class="inp"></div>
                <div><label style="font-size:11px;font-weight:600;">Kategori</label>
                    <select name="category_id" id="edCat" class="inp">
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int)$c['id'] ?>"><?= esc($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div style="margin-bottom:8px;"><label style="font-size:11px;font-weight:600;">Deskripsi</label><textarea name="description" id="edDesc" rows="2" class="inp"></textarea></div>
            <div style="margin-bottom:8px;"><label style="font-size:11px;font-weight:600;">Ganti Foto Utama (Upload)</label><input type="file" name="image_file" accept=".jpg,.jpeg,.png,.webp" class="inp"></div>
            <div style="margin-bottom:8px;"><label style="font-size:11px;font-weight:600;">Tambah Foto Galeri (Bisa Pilih Banyak Sekaligus)</label><input type="file" name="gallery_files[]" accept=".jpg,.jpeg,.png,.webp" multiple class="inp"></div>
            <div id="edGalleryWrap" style="margin-bottom:8px;"></div>
            <div style="background:#f8fafc;border:1px solid var(--border);border-radius:8px;padding:8px;margin-bottom:10px;">
                <div style="font-size:11px;font-weight:700;margin-bottom:5px;">Varian Produk (Ukuran / Warna / Rasa)</div>
                <div id="edVarList" style="display:flex;flex-direction:column;gap:4px;margin-bottom:6px;"></div>
                <div style="display:flex;gap:4px;flex-wrap:wrap;">
                    <input type="text" id="newVarName" placeholder="Contoh: Merah XL" class="inp" style="flex:1;min-width:110px;padding:4px 7px;font-size:11px;">
                    <input type="number" id="newVarPrice" placeholder="Harga" class="inp" style="width:90px;padding:4px 7px;font-size:11px;">
                    <input type="number" id="newVarStock" placeholder="Stok" class="inp" style="width:65px;padding:4px 7px;font-size:11px;">
                    <button type="button" class="btn btn-primary" onclick="addProductVariant()" style="padding:4px 8px;font-size:10.5px;">+ Varian</button>
                </div>
            </div>
            <div style="margin-bottom:12px;"><label style="font-size:11px;font-weight:600;">Atau URL Foto Utama</label><input type="text" name="image" id="edImage" class="inp"></div>
            <div style="display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" class="btn" onclick="closeEditModal()">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
<script>
function openEditModal(p) {
    document.getElementById('editForm').action = '<?= base_url('admin/products') ?>/' + p.id + '/update';
    document.getElementById('edName').value = p.name;
    document.getElementById('edPrice').value = p.price;
    document.getElementById('edPromo').value = p.promo_price;
    document.getElementById('edPromoEnd').value = p.promo_end;
    document.getElementById('edStock').value = p.stock;
    document.getElementById('edWeight').value = p.weight_grams;
    document.getElementById('edCat').value = p.category_id;
    document.getElementById('edDesc').value = p.description;
    document.getElementById('edImage').value = p.image;
    window.edProductId = p.id;
    renderEditGallery(p.gallery || []);
    renderEditVariants(p.variants || []);
    document.getElementById('editModal').style.display = 'flex';
}
function renderEditVariants(list) {
    const box = document.getElementById('edVarList');
    if (!list.length) { box.innerHTML = '<div style="font-size:10.5px;color:#64748b;">Belum ada varian.</div>'; return; }
    box.innerHTML = list.map(v =>
        '<div id="pvar-' + v.id + '" style="display:flex;justify-content:space-between;align-items:center;font-size:11px;background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:4px 7px;">'
        + '<span><strong>' + v.variant_name + '</strong> • Rp ' + Math.round(v.price).toLocaleString('id-ID') + ' • Stok ' + v.stock + '</span>'
        + '<button type="button" onclick="deleteProductVariant(' + v.id + ')" style="border:none;background:#fee2e2;color:#991b1b;border-radius:4px;padding:2px 6px;cursor:pointer;font-size:10px;">Hapus</button>'
        + '</div>'
    ).join('');
}
async function addProductVariant() {
    const name = document.getElementById('newVarName').value.trim();
    const price = document.getElementById('newVarPrice').value || document.getElementById('edPrice').value;
    const stock = document.getElementById('newVarStock').value || 10;
    if (!name || !window.edProductId) return;
    const fd = new FormData();
    fd.append('variant_name', name);
    fd.append('price', price);
    fd.append('stock', stock);
    const res = await fetch('<?= base_url('admin/products') ?>/' + window.edProductId + '/variants/save', { method: 'POST', body: fd });
    const data = await res.json();
    if (data.ok) { location.reload(); } else { alert(data.message || 'Gagal menambah varian'); }
}
async function deleteProductVariant(id) {
    const res = await fetch('<?= base_url('admin/products/variants') ?>/' + id + '/delete', { method: 'POST' });
    const data = await res.json();
    if (data.ok) { const el = document.getElementById('pvar-' + id); if (el) el.remove(); }
}
function renderEditGallery(list) {
    const wrap = document.getElementById('edGalleryWrap');
    if (!list.length) { wrap.innerHTML = ''; return; }
    let html = '<div style="font-size:11px;font-weight:600;margin-bottom:4px;">Galeri Saat Ini (' + list.length + ' foto)</div><div style="display:flex;gap:8px;flex-wrap:wrap;">';
    list.forEach(img => {
        html += '<div id="gimg-' + img.id + '" style="border:1.5px solid ' + (img.is_primary ? '#0e1b38' : '#e5e7eb') + ';border-radius:8px;padding:4px;background:#fff;text-align:center;width:82px;">'
            + '<img src="' + img.image_url + '" style="width:72px;height:56px;object-fit:cover;border-radius:5px;display:block;margin-bottom:4px;">'
            + (img.is_primary
                ? '<div style="font-size:9px;font-weight:800;color:#0e1b38;">UTAMA</div>'
                : '<button type="button" onclick="setPrimaryImg(' + img.id + ')" style="font-size:9px;padding:2px 4px;border:1px solid #cbd5e1;border-radius:4px;background:#f8fafc;cursor:pointer;margin-right:2px;">Utama</button>')
            + '<button type="button" onclick="deleteGalleryImg(' + img.id + ')" style="font-size:9px;padding:2px 4px;border:1px solid #fca5a5;border-radius:4px;background:#fee2e2;color:#991b1b;cursor:pointer;">Hapus</button>'
            + '</div>';
    });
    html += '</div>';
    wrap.innerHTML = html;
}
async function deleteGalleryImg(id) {
    if (!confirm('Hapus foto ini dari galeri?')) return;
    const res = await fetch('<?= base_url('admin/products/images') ?>/' + id + '/delete', { method: 'POST' });
    const data = await res.json();
    if (data.ok) { const el = document.getElementById('gimg-' + id); if (el) el.remove(); }
}
async function setPrimaryImg(id) {
    const res = await fetch('<?= base_url('admin/products/images') ?>/' + id + '/primary', { method: 'POST' });
    const data = await res.json();
    if (data.ok) location.reload();
}
function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
}
</script>
<?= $this->endSection() ?>
