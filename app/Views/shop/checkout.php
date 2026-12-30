<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<h1 style="margin:0 0 16px;font-size:1.35rem;"><i class="fa-solid fa-bag-shopping" style="color:var(--teal);"></i> Checkout Multi-Ekspedisi</h1>

<?php if (empty($cart)): ?>
    <div class="card" style="text-align:center;padding:42px;">
        <p style="color:var(--muted);margin:0 0 14px;">Keranjang belanja Anda masih kosong.</p>
        <a href="<?= base_url('/') ?>" class="btn-primary">Mulai Belanja</a>
    </div>
<?php else: ?>
<form action="<?= base_url('checkout/place') ?>" method="post" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:18px;align-items:start;">
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:12px;flex-wrap:wrap;">
            <h2 style="margin:0;font-size:1.02rem;">Data Penerima &amp; Alamat</h2>
            <?php if (session()->get('lopi_user_id')): ?>
                <button type="button" onclick="saveCurrentAddress()" style="border:1px solid #d9480f;background:#fff7ed;color:#9a3412;border-radius:7px;padding:4px 10px;font-size:0.74rem;font-weight:700;cursor:pointer;">
                    <i class="fa-solid fa-bookmark"></i> Simpan Penerima Ini
                </button>
            <?php endif; ?>
        </div>

        <?php if (!empty($addresses)): ?>
            <div style="margin-bottom:12px;">
                <div style="font-size:0.76rem;font-weight:700;color:var(--muted);margin-bottom:6px;">
                    <i class="fa-solid fa-address-book" style="color:#d9480f;"></i> Penerima Tersimpan (klik untuk mengisi otomatis):
                </div>
                <div id="savedAddrList" style="display:flex;flex-direction:column;gap:6px;max-height:190px;overflow-y:auto;">
                    <?php foreach ($addresses as $ad): ?>
                        <div class="saved-addr-card" id="addr-card-<?= (int)$ad['id'] ?>" style="border:1.5px solid #e5e7eb;border-radius:10px;padding:8px 10px;font-size:0.78rem;display:flex;justify-content:space-between;align-items:flex-start;gap:8px;cursor:pointer;background:#fafafa;"
                             onclick='pickSavedAddress(<?= json_encode([
                                 "id" => (int)$ad["id"],
                                 "name" => (string)$ad["recipient_name"],
                                 "phone" => (string)$ad["recipient_phone"],
                                 "city" => (string)$ad["shipping_city"],
                                 "address" => (string)$ad["shipping_address"],
                                 "lat" => (float)($ad["shipping_lat"] ?? 0),
                                 "lng" => (float)($ad["shipping_lng"] ?? 0),
                             ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>, this)'>
                            <div style="min-width:0;">
                                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                    <span style="background:#18181b;color:#fff;padding:1px 6px;border-radius:5px;font-size:0.66rem;font-weight:700;"><?= esc($ad['label']) ?></span>
                                    <strong><?= esc($ad['recipient_name']) ?></strong>
                                    <span style="color:var(--muted);"><?= esc($ad['recipient_phone']) ?></span>
                                </div>
                                <div style="color:#52525b;margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:340px;"><?= esc($ad['shipping_address']) ?>, <?= esc($ad['shipping_city']) ?></div>
                            </div>
                            <button type="button" onclick="event.stopPropagation();deleteSavedAddress(<?= (int)$ad['id'] ?>)" style="border:none;background:transparent;color:#dc2626;cursor:pointer;font-size:0.8rem;padding:2px 4px;" title="Hapus alamat">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div style="margin-bottom:10px;">
            <label style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:4px;">Nama Penerima</label>
            <input type="text" id="recName" name="recipient_name" required style="width:100%;padding:9px 12px;border:1px solid var(--border);border-radius:8px;">
        </div>
        <div style="margin-bottom:10px;">
            <label style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:4px;">No. HP / WhatsApp</label>
            <input type="text" id="recPhone" name="recipient_phone" required placeholder="0812xxxxxxxx" style="width:100%;padding:9px 12px;border:1px solid var(--border);border-radius:8px;">
        </div>
        <div style="margin-bottom:10px;">
            <label style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:4px;">Kota / Kabupaten Tujuan</label>
            <input type="text" id="shipCity" name="shipping_city" value="Polewali Mandar" required style="width:100%;padding:9px 12px;border:1px solid var(--border);border-radius:8px;">
        </div>
        <div style="margin-bottom:10px;">
            <label style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:4px;">Alamat Lengkap</label>
            <textarea id="shipAddress" name="shipping_address" rows="2" required placeholder="Nama jalan, nomor rumah, kelurahan/kecamatan" style="width:100%;padding:9px 12px;border:1px solid var(--border);border-radius:8px;"></textarea>
        </div>
        <?php if (session()->get('lopi_user_id')): ?>
            <div style="background:#fff7ed;border:1px solid #fed7aa;border-radius:9px;padding:8px 10px;margin-bottom:12px;display:flex;align-items:center;gap:8px;flex-wrap:wrap;font-size:0.78rem;">
                <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;font-weight:600;color:#9a3412;">
                    <input type="checkbox" name="save_address" value="1">
                    Simpan ke buku alamat untuk order berikutnya
                </label>
                <input type="text" id="addrLabel" name="address_label" value="Rumah" placeholder="Label: Rumah / Kantor" style="width:120px;padding:4px 8px;border:1px solid #fdba74;border-radius:6px;font-size:0.75rem;background:#fff;">
            </div>
        <?php endif; ?>
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
        <div style="margin-bottom:12px;">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:6px;flex-wrap:wrap;">
                <label style="font-size:0.82rem;font-weight:700;"><i class="fa-solid fa-map-location-dot" style="color:#d9480f;"></i> Pilih Titik Antar di Peta (Kurir Maijek)</label>
                <button type="button" onclick="useMyGps()" style="border:1px solid #d9480f;background:#fff7ed;color:#9a3412;border-radius:7px;padding:4px 9px;font-size:0.74rem;font-weight:700;cursor:pointer;">
                    <i class="fa-solid fa-location-crosshairs"></i> Pakai Lokasi Saya
                </button>
            </div>
            <div id="checkoutMap" style="height:220px;width:100%;border-radius:10px;border:1px solid var(--border);z-index:1;"></div>
            <div id="mapDistInfo" style="font-size:0.74rem;color:var(--muted);margin-top:5px;">Klik atau geser pin oranye untuk menentukan titik antar yang akurat.</div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:12px;">
            <div>
                <label style="display:block;font-size:0.76rem;color:var(--muted);margin-bottom:3px;">Latitude Tujuan</label>
                <input type="number" step="any" id="shipLat" name="shipping_lat" value="-3.4250" readonly style="width:100%;padding:7px 9px;border:1px solid var(--border);border-radius:8px;font-family:monospace;font-size:0.78rem;background:#f8fafc;">
            </div>
            <div>
                <label style="display:block;font-size:0.76rem;color:var(--muted);margin-bottom:3px;">Longitude Tujuan</label>
                <input type="number" step="any" id="shipLng" name="shipping_lng" value="119.3460" readonly style="width:100%;padding:7px 9px;border:1px solid var(--border);border-radius:8px;font-family:monospace;font-size:0.78rem;background:#f8fafc;">
            </div>
        </div>
        <div style="margin-bottom:12px;">
            <label style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:4px;">Metode Pembayaran</label>
            <select name="payment_method" style="width:100%;padding:9px 12px;border:1px solid var(--border);border-radius:8px;background:#fff;">
                <?php if (!empty($notivgoEnabled)): ?>
                    <option value="qris_notivgo">QRIS Otomatis (NotivGo — E-Wallet / m-Banking)</option>
                <?php endif; ?>
                <option value="cod">COD (Bayar di Tempat)</option>
                <option value="transfer">Transfer Bank Manual</option>
            </select>
        </div>
        <div>
            <label style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:4px;">Catatan Pesanan</label>
            <input type="text" name="notes" placeholder="Patokan rumah / catatan untuk penjual & kurir" style="width:100%;padding:9px 12px;border:1px solid var(--border);border-radius:8px;">
        </div>
    </div>

    <div class="card">
        <h2 style="margin:0 0 12px;font-size:1.02rem;">Ringkasan Belanja &amp; Pilih Kurir</h2>
        <?php foreach ($cart as $it): ?>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid #f1f5f9;font-size:0.86rem;">
                <div>
                    <div style="font-weight:700;"><?= esc($it['name']) ?></div>
                    <div style="color:var(--muted);font-size:0.76rem;"><?= (int)$it['qty'] ?> x Rp <?= number_format((float)$it['price'], 0, ',', '.') ?></div>
                </div>
                <div style="display:flex;align-items:center;gap:10px;">
                    <strong>Rp <?= number_format((float)$it['price'] * (int)$it['qty'], 0, ',', '.') ?></strong>
                    <a href="<?= base_url('cart/remove/' . $it['product_id']) ?>" style="color:#ef4444;font-size:0.8rem;" title="Hapus"><i class="fa-solid fa-trash"></i></a>
                </div>
            </div>
        <?php endforeach; ?>

        <div style="margin:14px 0 8px;display:flex;justify-content:space-between;align-items:center;">
            <strong style="font-size:0.9rem;">Pilih Ekspedisi</strong>
            <button type="button" onclick="loadRates()" style="border:1px solid var(--teal);color:var(--teal);background:#f0fdfa;border-radius:7px;padding:4px 10px;font-size:0.75rem;font-weight:700;cursor:pointer;">
                <i class="fa-solid fa-rotate"></i> Cek Ongkir
            </button>
        </div>
        <div id="ratesList" style="display:flex;flex-direction:column;gap:8px;margin-bottom:14px;">
            <div style="font-size:0.82rem;color:var(--muted);">Memuat opsi pengiriman...</div>
        </div>

        <input type="hidden" id="cCode" name="courier_code" value="">
        <input type="hidden" id="cService" name="courier_service" value="">
        <input type="hidden" id="cName" name="courier_name" value="">
        <input type="hidden" id="cFee" name="shipping_fee" value="0">
        <input type="hidden" id="vCode" name="voucher_code" value="">
        <input type="hidden" id="vDiscount" name="discount_amount" value="0">

        <div style="background:#f8fafc;border:1px dashed #cbd5e1;border-radius:10px;padding:10px;margin-bottom:12px;">
            <div style="font-size:0.78rem;font-weight:700;margin-bottom:6px;"><i class="fa-solid fa-ticket" style="color:var(--amber);"></i> Punya Kode Voucher? <span style="font-weight:500;color:var(--muted);">(Coba: <code>LOPI10</code> / <code>HEMAT5K</code>)</span></div>
            <div style="display:flex;gap:6px;">
                <input type="text" id="voucherInput" placeholder="Masukkan kode promo" style="flex:1;padding:7px 10px;border:1px solid #cbd5e1;border-radius:8px;text-transform:uppercase;font-size:0.82rem;">
                <button type="button" onclick="applyVoucher()" class="btn-outline" style="padding:7px 12px;font-size:0.78rem;">Pakai</button>
            </div>
            <div id="voucherMsg" style="font-size:0.74rem;margin-top:5px;"></div>
        </div>

        <div style="border-top:1px solid var(--border);padding-top:12px;font-size:0.88rem;line-height:1.9;">
            <div style="display:flex;justify-content:space-between;"><span>Subtotal Produk</span><strong>Rp <?= number_format($subtotal, 0, ',', '.') ?></strong></div>
            <div style="display:flex;justify-content:space-between;"><span>Ongkos Kirim</span><strong id="feeDisplay">Rp 0</strong></div>
            <div id="discountRow" style="display:none;justify-content:space-between;color:#16a34a;"><span>Diskon Voucher</span><strong id="discountDisplay">- Rp 0</strong></div>
            <div style="display:flex;justify-content:space-between;font-size:1.08rem;color:var(--teal-dark);margin-top:4px;"><span>Total Bayar</span><strong id="totalDisplay">Rp <?= number_format($subtotal, 0, ',', '.') ?></strong></div>
        </div>

        <button type="submit" class="btn-primary" style="width:100%;margin-top:14px;padding:12px;">
            <i class="fa-solid fa-check-circle"></i> Buat Pesanan Sekarang
        </button>
    </div>
</form>

<script>
    const subtotal = <?= (float)$subtotal ?>;
    const storeId = <?= (int)($store['store_id'] ?? 1) ?>;
    const weightGrams = <?= (int)$totalWeight ?>;

    function fmtRp(n) {
        return 'Rp ' + Math.round(n).toLocaleString('id-ID');
    }

    let currentShippingFee = 0;
    let currentDiscount = 0;

    function recalcTotal() {
        document.getElementById('totalDisplay').textContent = fmtRp(Math.max(0, subtotal + currentShippingFee - currentDiscount));
    }

    function selectRate(r, el) {
        currentShippingFee = Number(r.fee);
        document.getElementById('cCode').value = r.code;
        document.getElementById('cService').value = r.service;
        document.getElementById('cName').value = r.name;
        document.getElementById('cFee').value = r.fee;
        document.getElementById('feeDisplay').textContent = fmtRp(r.fee);
        recalcTotal();
        document.querySelectorAll('.rate-opt').forEach(x => x.style.borderColor = '#e2e8f0');
        el.style.borderColor = '#0d9488';
    }

    async function applyVoucher() {
        const code = document.getElementById('voucherInput').value.trim().toUpperCase();
        const msg = document.getElementById('voucherMsg');
        if (!code) { msg.innerHTML = '<span style="color:#be123c;">Masukkan kode voucher dulu.</span>'; return; }
        const fd = new FormData();
        fd.append('code', code);
        fd.append('subtotal', subtotal);
        fd.append('store_id', storeId);
        const res = await fetch('<?= base_url('api/voucher/check') ?>', { method: 'POST', body: fd });
        const data = await res.json();
        if (!data.ok) {
            currentDiscount = 0;
            document.getElementById('vCode').value = '';
            document.getElementById('vDiscount').value = '0';
            document.getElementById('discountRow').style.display = 'none';
            msg.innerHTML = '<span style="color:#be123c;">' + (data.message || 'Voucher tidak valid') + '</span>';
            recalcTotal();
            return;
        }
        currentDiscount = Number(data.discount);
        document.getElementById('vCode').value = data.code;
        document.getElementById('vDiscount').value = data.discount;
        document.getElementById('discountDisplay').textContent = '- ' + fmtRp(currentDiscount);
        document.getElementById('discountRow').style.display = 'flex';
        msg.innerHTML = '<span style="color:#16a34a;font-weight:700;">' + data.message + '</span>';
        recalcTotal();
    }

    function loadRates() {
        const box = document.getElementById('ratesList');
        box.innerHTML = '<div style="font-size:0.82rem;color:#64748b;">Menghitung tarif multi-ekspedisi...</div>';
        fetch('<?= base_url('api/shipping/rates') ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                store_id: storeId,
                dropoff_city: document.getElementById('shipCity').value,
                dropoff_lat: parseFloat(document.getElementById('shipLat').value || 0),
                dropoff_lng: parseFloat(document.getElementById('shipLng').value || 0),
                weight_grams: weightGrams
            })
        })
        .then(r => r.json())
        .then(res => {
            const list = res.data || [];
            if (!list.length) {
                box.innerHTML = '<div style="font-size:0.82rem;color:#dc2626;">Tidak ada opsi ekspedisi tersedia.</div>';
                return;
            }
            box.innerHTML = '';
            list.forEach((rate, idx) => {
                const isInstant = rate.category === 'instant';
                const div = document.createElement('label');
                div.className = 'rate-opt';
                div.style.cssText = 'display:flex;justify-content:space-between;align-items:center;padding:10px 12px;border:1.5px solid #e2e8f0;border-radius:10px;cursor:pointer;background:' + (isInstant ? '#f0fdfa' : '#fff');
                div.innerHTML = '<div><div style="font-weight:700;font-size:0.86rem;">' + (isInstant ? '⚡ ' : '📦 ') + rate.name + '</div><div style="font-size:0.74rem;color:#64748b;">Estimasi: ' + rate.etd + '</div></div><strong style="color:#0f766e;font-size:0.88rem;">' + fmtRp(rate.fee) + '</strong>';
                div.onclick = () => selectRate(rate, div);
                box.appendChild(div);
                if (idx === 0) selectRate(rate, div);
            });
        })
        .catch(() => {
            box.innerHTML = '<div style="font-size:0.82rem;color:#dc2626;">Gagal memuat tarif ekspedisi.</div>';
        });
    }

    loadRates();
</script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    (function initCheckoutMap() {
        const el = document.getElementById('checkoutMap');
        if (!el || typeof L === 'undefined') return;

        const storeLat = <?= (float)($store['store_lat'] ?? -3.4324) ?>;
        const storeLng = <?= (float)($store['store_lng'] ?? 119.3414) ?>;
        const initLat = parseFloat(document.getElementById('shipLat').value) || (storeLat + 0.008);
        const initLng = parseFloat(document.getElementById('shipLng').value) || (storeLng + 0.008);

        const map = L.map('checkoutMap').setView([initLat, initLng], 14);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        const storeIcon = L.divIcon({
            html: '<div style="background:#18181b;color:#fff;width:26px;height:26px;border-radius:50%;display:flex;align-items:center;justify-content:center;border:2px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.3);font-size:12px;">🏪</div>',
            iconSize: [26, 26], iconAnchor: [13, 13], className: ''
        });
        const buyerIcon = L.divIcon({
            html: '<div style="background:#d9480f;color:#fff;width:30px;height:30px;border-radius:50%;display:flex;align-items:center;justify-content:center;border:2.5px solid #fff;box-shadow:0 3px 8px rgba(217,72,15,.45);font-size:14px;">📍</div>',
            iconSize: [30, 30], iconAnchor: [15, 15], className: ''
        });

        L.marker([storeLat, storeLng], { icon: storeIcon }).addTo(map).bindPopup('Titik Jemput Toko');
        const buyerMarker = L.marker([initLat, initLng], { draggable: true, icon: buyerIcon }).addTo(map).bindPopup('Titik Antar Pembeli');
        const line = L.polyline([[storeLat, storeLng], [initLat, initLng]], { color: '#d9480f', weight: 2, dashArray: '5,6' }).addTo(map);

        function haversineKm(lat1, lon1, lat2, lon2) {
            const R = 6371, dLat = (lat2 - lat1) * Math.PI / 180, dLon = (lon2 - lon1) * Math.PI / 180;
            const a = Math.sin(dLat / 2) ** 2 + Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * Math.sin(dLon / 2) ** 2;
            return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        }

        function updatePoint(lat, lng, refreshRates = true) {
            document.getElementById('shipLat').value = lat.toFixed(6);
            document.getElementById('shipLng').value = lng.toFixed(6);
            buyerMarker.setLatLng([lat, lng]);
            line.setLatLngs([[storeLat, storeLng], [lat, lng]]);
            const km = haversineKm(storeLat, storeLng, lat, lng);
            document.getElementById('mapDistInfo').innerHTML = 'Jarak lurus toko → titik antar: <strong style="color:#d9480f;">± ' + km.toFixed(2) + ' km</strong> (geser pin untuk mengubah).';
            if (refreshRates) loadRates();
        }

        buyerMarker.on('dragend', () => {
            const p = buyerMarker.getLatLng();
            updatePoint(p.lat, p.lng, true);
        });
        map.on('click', (e) => {
            updatePoint(e.latlng.lat, e.latlng.lng, true);
        });

        updatePoint(initLat, initLng, false);

        window.pickSavedAddress = function (ad, el) {
            document.getElementById('recName').value = ad.name || '';
            document.getElementById('recPhone').value = ad.phone || '';
            document.getElementById('shipCity').value = ad.city || 'Polewali Mandar';
            document.getElementById('shipAddress').value = ad.address || '';
            document.querySelectorAll('.saved-addr-card').forEach(c => {
                c.style.borderColor = '#e5e7eb';
                c.style.background = '#fafafa';
            });
            if (el) {
                el.style.borderColor = '#d9480f';
                el.style.background = '#fff7ed';
            }
            if (ad.lat && ad.lng && window.setCheckoutMapPoint) {
                window.setCheckoutMapPoint(Number(ad.lat), Number(ad.lng));
            } else {
                loadRates();
            }
        };

        window.saveCurrentAddress = async function () {
            const name = document.getElementById('recName').value.trim();
            const phone = document.getElementById('recPhone').value.trim();
            const city = document.getElementById('shipCity').value.trim();
            const address = document.getElementById('shipAddress').value.trim();
            if (!name || !phone || !address) {
                alert('Isi Nama Penerima, No. HP, dan Alamat Lengkap terlebih dahulu.');
                return;
            }
            const label = prompt('Label alamat ini? (Contoh: Rumah, Kantor, Orang Tua)', (document.getElementById('addrLabel')?.value || 'Rumah'));
            if (label === null) return;
            const fd = new FormData();
            fd.append('label', label.trim() || 'Rumah');
            fd.append('recipient_name', name);
            fd.append('recipient_phone', phone);
            fd.append('shipping_city', city);
            fd.append('shipping_address', address);
            fd.append('shipping_lat', document.getElementById('shipLat').value);
            fd.append('shipping_lng', document.getElementById('shipLng').value);
            const res = await fetch('<?= base_url('api/addresses/save') ?>', { method: 'POST', body: fd });
            const data = await res.json();
            if (!data.ok) {
                alert(data.message || 'Gagal menyimpan alamat.');
                return;
            }
            location.reload();
        };

        window.deleteSavedAddress = async function (id) {
            if (!confirm('Hapus alamat penerima tersimpan ini?')) return;
            const res = await fetch('<?= base_url('api/addresses/delete') ?>/' + id, { method: 'POST' });
            const data = await res.json();
            if (data.ok) {
                const card = document.getElementById('addr-card-' + id);
                if (card) card.remove();
            }
        };

        window.setCheckoutMapPoint = function (lat, lng) {
            if (!lat || !lng) return;
            map.setView([lat, lng], 15);
            updatePoint(lat, lng, true);
        };

        window.useMyGps = function () {
            if (!navigator.geolocation) {
                alert('Browser tidak mendukung GPS.');
                return;
            }
            document.getElementById('mapDistInfo').textContent = 'Mengambil lokasi GPS Anda...';
            navigator.geolocation.getCurrentPosition(pos => {
                const { latitude, longitude } = pos.coords;
                map.setView([latitude, longitude], 15);
                updatePoint(latitude, longitude, true);
            }, () => {
                alert('Izin lokasi ditolak. Silakan klik/geser pin langsung di peta.');
            }, { enableHighAccuracy: true, timeout: 10000 });
        };
    })();
</script>
<?php endif; ?>
<?= $this->endSection() ?>
