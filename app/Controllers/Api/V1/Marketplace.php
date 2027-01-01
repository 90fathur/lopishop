<?php

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Libraries\Shipping\ShippingManager;
use Config\Database;

/**
 * REST API v1 LopiShop — siap dikonsumsi oleh Aplikasi Android (Flutter) LopiShop.
 */
class Marketplace extends BaseController
{
    public function bootstrap()
    {
        $db = Database::connect();
        return $this->response->setJSON([
            'ok' => true,
            'app' => [
                'name'             => 'LopiShop',
                'tagline'          => 'Belanja Lokal, Kirim ke Mana Saja',
                'version'          => '1.0.0',
                'google_client_id' => $this->getSetting($db, 'google_client_id') ?: (string)(env('GOOGLE_CLIENT_ID') ?? ''),
            ],
            'categories'       => $db->table('categories')->where('is_active', 1)->orderBy('sort_order', 'ASC')->get()->getResultArray(),
            'zones'            => $db->tableExists('zones') ? $db->table('zones')->where('is_active', 1)->orderBy('name', 'ASC')->get()->getResultArray() : [],
            'banners'          => $db->tableExists('banners') ? $db->table('banners')->where('is_active', 1)->orderBy('sort_order', 'ASC')->get()->getResultArray() : [],
            'shipping_methods' => $db->tableExists('shipping_methods') ? $db->table('shipping_methods')->where('is_enabled', 1)->orderBy('sort_order', 'ASC')->get()->getResultArray() : [],
            'vouchers'         => $db->tableExists('vouchers') ? $db->table('vouchers')->where('is_active', 1)->get()->getResultArray() : [],
        ]);
    }

    public function products()
    {
        $db = Database::connect();
        $q = trim((string)($this->request->getGet('q') ?? ''));
        $cat = trim((string)($this->request->getGet('category') ?? ''));
        $zoneId = (int)($this->request->getGet('zone_id') ?? 0);
        $storeId = (int)($this->request->getGet('store_id') ?? 0);
        $promoOnly = (string)($this->request->getGet('promo') ?? '') === '1';
        $sort = trim((string)($this->request->getGet('sort') ?? 'popular'));
        $limit = min(50, max(1, (int)($this->request->getGet('limit') ?? 20)));
        $offset = max(0, (int)($this->request->getGet('offset') ?? 0));

        $b = $db->table('products p')
            ->select('p.id, p.store_id, p.category_id, p.name, p.slug, p.price, p.promo_price, p.weight_grams, p.stock, p.image, p.sold_count, s.name as store_name, s.city as store_city, s.latitude as store_lat, s.longitude as store_lng, c.name as category_name, c.slug as category_slug')
            ->join('stores s', 's.id = p.store_id', 'inner')
            ->join('categories c', 'c.id = p.category_id', 'left')
            ->where('p.is_active', 1)
            ->where('s.is_active', 1);

        if ($cat !== '') {
            $b->where('c.slug', $cat);
        }
        if ($zoneId > 0) {
            $b->where('s.zone_id', $zoneId);
        }
        if ($storeId > 0) {
            $b->where('p.store_id', $storeId);
        }
        if ($promoOnly) {
            $b->where('p.promo_price >', 0)->where('p.promo_price < p.price', null, false);
        }
        if ($q !== '') {
            $b->groupStart()->like('p.name', $q)->orLike('p.description', $q)->orLike('s.name', $q)->groupEnd();
        }

        switch ($sort) {
            case 'newest':
                $b->orderBy('p.id', 'DESC');
                break;
            case 'price_asc':
                $b->orderBy('COALESCE(NULLIF(p.promo_price, 0), p.price)', 'ASC', false);
                break;
            case 'price_desc':
                $b->orderBy('COALESCE(NULLIF(p.promo_price, 0), p.price)', 'DESC', false);
                break;
            default:
                $b->orderBy('p.sold_count', 'DESC')->orderBy('p.id', 'DESC');
                break;
        }

        $rows = $b->limit($limit, $offset)->get()->getResultArray();
        return $this->response->setJSON(['ok' => true, 'data' => $rows]);
    }

    public function productDetail(string $slug)
    {
        $db = Database::connect();
        $p = $db->table('products p')
            ->select('p.*, s.name as store_name, s.city as store_city, s.address as store_address, s.latitude as store_lat, s.longitude as store_lng, c.name as category_name')
            ->join('stores s', 's.id = p.store_id', 'left')
            ->join('categories c', 'c.id = p.category_id', 'left')
            ->where('p.slug', $slug)
            ->where('p.is_active', 1)
            ->get()
            ->getRowArray();

        if (!$p) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Produk tidak ditemukan.']);
        }

        $reviews = $db->table('product_reviews pr')
            ->select('pr.id, pr.rating, pr.comment, pr.created_at, u.name as user_name, u.avatar_url as user_avatar')
            ->join('users u', 'u.id = pr.user_id', 'left')
            ->where('pr.product_id', (int)$p['id'])
            ->orderBy('pr.id', 'DESC')
            ->get()
            ->getResultArray();

        $images = [];
        if ($db->tableExists('product_images')) {
            $imgRows = $db->table('product_images')
                ->select('id, image_url, is_primary, sort_order')
                ->where('product_id', (int)$p['id'])
                ->orderBy('is_primary', 'DESC')
                ->orderBy('sort_order', 'ASC')
                ->get()
                ->getResultArray();
            $images = $imgRows;
        }
        if (empty($images) && !empty($p['image'])) {
            $images = [['id' => 0, 'image_url' => (string)$p['image'], 'is_primary' => 1, 'sort_order' => 0]];
        }

        $variants = [];
        if ($db->tableExists('product_variants')) {
            $variants = $db->table('product_variants')
                ->where('product_id', (int)$p['id'])
                ->where('is_active', 1)
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();
        }

        return $this->response->setJSON([
            'ok'         => true,
            'product'    => $p,
            'images'     => $images,
            'variants'   => $variants,
            'reviews'    => $reviews,
            'avg_rating' => !empty($reviews) ? round(array_sum(array_column($reviews, 'rating')) / count($reviews), 1) : 4.9,
        ]);
    }

    public function stores()
    {
        $db = Database::connect();
        $zoneId = (int)($this->request->getGet('zone_id') ?? 0);
        $b = $db->table('stores')->select('id, name, slug, city, zone_id, address, latitude, longitude, is_verified')->where('is_active', 1);
        if ($zoneId > 0) {
            $b->where('zone_id', $zoneId);
        }
        return $this->response->setJSON(['ok' => true, 'data' => $b->orderBy('name', 'ASC')->get()->getResultArray()]);
    }

    public function storeDetail(string $slug)
    {
        $db = Database::connect();
        $store = $db->table('stores')
            ->select('id, name, slug, city, zone_id, address, latitude, longitude, is_verified')
            ->where('slug', $slug)
            ->where('is_active', 1)
            ->get()
            ->getRowArray();

        if (!$store) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Toko tidak ditemukan.']);
        }

        $storeId = (int)$store['id'];
        $userId = $this->requireAuthUserId($db);
        $followerCount = 0;
        $isFollowing = false;

        if ($db->tableExists('store_followers')) {
            $followerCount = (int)$db->table('store_followers')->where('store_id', $storeId)->countAllResults();
            if ($userId > 0) {
                $isFollowing = $db->table('store_followers')
                    ->where('store_id', $storeId)
                    ->where('user_id', $userId)
                    ->countAllResults() > 0;
            }
        }

        $vouchers = $db->tableExists('vouchers')
            ? $db->table('vouchers')->where('store_id', $storeId)->where('is_active', 1)->get()->getResultArray()
            : [];

        $products = $db->table('products p')
            ->select('p.id, p.store_id, p.category_id, p.name, p.slug, p.price, p.promo_price, p.weight_grams, p.stock, p.image, p.sold_count, s.name as store_name, s.city as store_city, s.latitude as store_lat, s.longitude as store_lng, c.name as category_name, c.slug as category_slug')
            ->join('stores s', 's.id = p.store_id', 'inner')
            ->join('categories c', 'c.id = p.category_id', 'left')
            ->where('p.store_id', $storeId)
            ->where('p.is_active', 1)
            ->orderBy('p.sold_count', 'DESC')
            ->orderBy('p.id', 'DESC')
            ->get()
            ->getResultArray();

        return $this->response->setJSON([
            'ok'             => true,
            'store'          => $store,
            'follower_count' => $followerCount,
            'is_following'   => $isFollowing,
            'vouchers'       => $vouchers,
            'products'       => $products,
        ]);
    }

    public function toggleStoreFollow(int $storeId)
    {
        $db = Database::connect();
        $userId = $this->requireAuthUserId($db);
        if ($userId <= 0) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false, 'message' => 'Silakan login dengan Google untuk mengikuti toko.']);
        }

        if (!$db->tableExists('store_followers')) {
            $db->query("CREATE TABLE `store_followers` (
                `id` INT NOT NULL AUTO_INCREMENT,
                `store_id` INT NOT NULL,
                `user_id` INT NOT NULL,
                `created_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_sf` (`store_id`, `user_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        $exists = $db->table('store_followers')->where('store_id', $storeId)->where('user_id', $userId)->get()->getRowArray();
        if ($exists) {
            $db->table('store_followers')->where('id', (int)$exists['id'])->delete();
            $following = false;
        } else {
            $db->table('store_followers')->insert([
                'store_id'   => $storeId,
                'user_id'    => $userId,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $following = true;
        }
        $count = (int)$db->table('store_followers')->where('store_id', $storeId)->countAllResults();

        return $this->response->setJSON([
            'ok'             => true,
            'is_following'   => $following,
            'follower_count' => $count,
        ]);
    }

    public function checkVoucher()
    {
        $code = strtoupper(trim((string)($this->request->getPost('code') ?? $this->request->getGet('code') ?? '')));
        $subtotal = max(0, (float)($this->request->getPost('subtotal') ?? $this->request->getGet('subtotal') ?? 0));
        $storeId = (int)($this->request->getPost('store_id') ?? $this->request->getGet('store_id') ?? 0);
        if ($code === '') {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'message' => 'Masukkan kode voucher.']);
        }

        $db = Database::connect();
        $v = $db->table('vouchers v')
            ->select('v.*, s.name as store_name')
            ->join('stores s', 's.id = v.store_id', 'left')
            ->where('v.code', $code)
            ->where('v.is_active', 1)
            ->get()
            ->getRowArray();
        if (!$v) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => "Kode voucher '{$code}' tidak ditemukan."]);
        }
        if (!empty($v['store_id']) && $storeId > 0 && (int)$v['store_id'] !== $storeId) {
            return $this->response->setStatusCode(400)->setJSON([
                'ok'      => false,
                'message' => 'Voucher ini khusus untuk toko ' . ($v['store_name'] ?: 'tertentu') . '.',
            ]);
        }
        if (!empty($v['valid_until']) && $v['valid_until'] < date('Y-m-d')) {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'message' => 'Voucher sudah kedaluwarsa.']);
        }
        if ((int)$v['used_count'] >= (int)$v['quota']) {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'message' => 'Kuota voucher sudah habis.']);
        }
        if ($subtotal < (float)$v['min_spend']) {
            return $this->response->setStatusCode(400)->setJSON([
                'ok'      => false,
                'message' => 'Minimal belanja Rp ' . number_format((float)$v['min_spend'], 0, ',', '.') . ' untuk memakai kode ini.',
            ]);
        }

        $discount = $v['discount_type'] === 'percent'
            ? ($subtotal * ((float)$v['discount_value'] / 100))
            : (float)$v['discount_value'];

        if ((float)$v['max_discount'] > 0 && $discount > (float)$v['max_discount']) {
            $discount = (float)$v['max_discount'];
        }
        $discount = min($subtotal, round($discount));

        return $this->response->setJSON([
            'ok'       => true,
            'code'     => $v['code'],
            'title'    => $v['title'],
            'discount' => $discount,
            'message'  => "Voucher {$v['code']} berhasil dipakai! Hemat Rp " . number_format($discount, 0, ',', '.'),
        ]);
    }

    public function shippingRates()
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        $rates = (new ShippingManager())->getAllRates([
            'pickup_lat'   => (float)($payload['pickup_lat'] ?? -3.4324),
            'pickup_lng'   => (float)($payload['pickup_lng'] ?? 119.3414),
            'pickup_city'  => (string)($payload['pickup_city'] ?? 'Polewali Mandar'),
            'dropoff_lat'  => (float)($payload['dropoff_lat'] ?? -3.4250),
            'dropoff_lng'  => (float)($payload['dropoff_lng'] ?? 119.3450),
            'dropoff_city' => (string)($payload['dropoff_city'] ?? 'Polewali Mandar'),
            'weight_grams' => max(100, (int)($payload['weight_grams'] ?? 500)),
        ]);
        return $this->response->setJSON(['ok' => true, 'data' => $rates]);
    }

    public function trackOrder(string $invoiceNo)
    {
        $db = Database::connect();
        $o = $db->table('orders o')
            ->select('o.invoice_no, o.order_status, o.payment_status, o.courier_code, o.courier_name, o.shipping_lat, o.shipping_lng, o.subtotal, o.shipping_fee, o.discount_amount, o.total_amount, o.created_at, s.name as store_name, s.latitude as store_lat, s.longitude as store_lng, sh.provider, sh.tracking_code, sh.status as ship_status, sh.driver_name, sh.driver_plate, sh.driver_phone')
            ->join('stores s', 's.id = o.store_id', 'left')
            ->join('shipments sh', 'sh.order_id = o.id', 'left')
            ->where('o.invoice_no', $invoiceNo)
            ->get()
            ->getRowArray();

        if (!$o) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Pesanan tidak ditemukan.']);
        }

        // Live GPS position polling from Maijek Courier API
        $o['driver_lat'] = null;
        $o['driver_lng'] = null;
        $isMaijek = strtolower((string)($o['provider'] ?? $o['courier_code'] ?? '')) === 'maijek';
        $trackCode = trim((string)($o['tracking_code'] ?? ''));
        if ($isMaijek && $trackCode !== '') {
            try {
                $mjx = (new \App\Libraries\Shipping\MaijekCourierProvider())->trackShipment($trackCode);
                if (!empty($mjx['ok']) && !empty($mjx['data'])) {
                    $d = $mjx['data'];
                    if (!empty($d['status'])) {
                        $o['ship_status'] = (string)$d['status'];
                    }
                    if (!empty($d['driver']) && is_array($d['driver'])) {
                        $drv = $d['driver'];
                        $o['driver_name'] = (string)($drv['name'] ?? $o['driver_name'] ?? '');
                        $o['driver_plate'] = (string)($drv['vehicle_plate'] ?? $o['driver_plate'] ?? '');
                        $o['driver_phone'] = (string)($drv['phone'] ?? $o['driver_phone'] ?? '');
                        $dLat = (float)($drv['latitude'] ?? 0);
                        $dLng = (float)($drv['longitude'] ?? 0);
                        if ($dLat != 0.0 && $dLng != 0.0) {
                            $o['driver_lat'] = $dLat;
                            $o['driver_lng'] = $dLng;
                        }
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        return $this->response->setJSON(['ok' => true, 'data' => $o]);
    }

    private function getSetting($db, string $key): string
    {
        if (!$db->tableExists('settings')) {
            return '';
        }
        $row = $db->table('settings')->where('setting_key', $key)->get()->getRowArray();
        return trim((string)($row['setting_value'] ?? ''));
    }

    public function googleAuth()
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        $idToken = trim((string)($payload['id_token'] ?? ''));
        if ($idToken === '') {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'message' => 'id_token wajib dikirim.']);
        }

        $db = Database::connect();
        $clientId = $this->getSetting($db, 'google_client_id') ?: trim((string)(env('GOOGLE_CLIENT_ID') ?? ''));
        if ($clientId === '') {
            return $this->response->setStatusCode(500)->setJSON(['ok' => false, 'message' => 'Google Client ID belum dikonfigurasi di server.']);
        }

        $ch = curl_init('https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($idToken));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_SSL_VERIFYPEER => !(defined('ENVIRONMENT') && ENVIRONMENT === 'development'),
        ]);
        $raw = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $info = json_decode((string)$raw, true);
        if ($httpCode !== 200 || !is_array($info) || ($info['aud'] ?? '') !== $clientId || empty($info['sub']) || empty($info['email'])) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false, 'message' => 'Verifikasi akun Google gagal.']);
        }

        $googleId = (string)$info['sub'];
        $email    = strtolower(trim((string)$info['email']));
        $name     = trim((string)($info['name'] ?? explode('@', $email)[0]));
        $avatar   = trim((string)($info['picture'] ?? ''));
        $now      = date('Y-m-d H:i:s');

        $user = $db->table('users')
            ->groupStart()
                ->where('google_id', $googleId)
                ->orWhere('email', $email)
            ->groupEnd()
            ->get()
            ->getRowArray();

        if ($user) {
            $userId = (int)$user['id'];
            $db->table('users')->where('id', $userId)->update([
                'google_id'     => $googleId,
                'name'          => $name ?: $user['name'],
                'avatar_url'    => $avatar ?: ($user['avatar_url'] ?? null),
                'auth_provider' => 'google',
                'updated_at'    => $now,
            ]);
            $phone = (string)($user['phone'] ?? '');
        } else {
            $db->table('users')->insert([
                'name'          => $name,
                'email'         => $email,
                'google_id'     => $googleId,
                'avatar_url'    => $avatar ?: null,
                'password'      => password_hash(bin2hex(random_bytes(20)), PASSWORD_DEFAULT),
                'role'          => 'customer',
                'auth_provider' => 'google',
                'status'        => 'active',
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $userId = (int)$db->insertID();
            $phone = '';
        }

        $secret = $this->getSetting($db, 'google_client_secret') ?: 'lopishop_fallback_secret_key';
        $dataB64 = rtrim(strtr(base64_encode(json_encode(['uid' => $userId, 'email' => $email, 'iat' => time()])), '+/', '-_'), '=');
        $sig = rtrim(strtr(base64_encode(hash_hmac('sha256', $dataB64, $secret, true)), '+/', '-_'), '=');
        $token = $dataB64 . '.' . $sig;

        return $this->response->setJSON([
            'ok'    => true,
            'token' => $token,
            'user'  => [
                'id'         => $userId,
                'name'       => $name,
                'email'      => $email,
                'avatar_url' => $avatar,
                'phone'      => $phone,
            ],
        ]);
    }

    public function createOrder()
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        $items = $payload['items'] ?? [];
        if (empty($items) || !is_array($items)) {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'message' => 'Keranjang kosong.']);
        }

        $recipientName  = trim((string)($payload['recipient_name'] ?? ''));
        $recipientPhone = trim((string)($payload['recipient_phone'] ?? ''));
        $address        = trim((string)($payload['shipping_address'] ?? ''));
        $city           = trim((string)($payload['shipping_city'] ?? 'Polewali Mandar'));
        $lat            = (float)($payload['shipping_lat'] ?? 0);
        $lng            = (float)($payload['shipping_lng'] ?? 0);
        $courierCode    = trim((string)($payload['courier_code'] ?? 'maijek'));
        $courierService = trim((string)($payload['courier_service'] ?? 'motor'));
        $courierName    = trim((string)($payload['courier_name'] ?? 'Maijek Instan'));
        $shippingFee    = max(0, (float)($payload['shipping_fee'] ?? 0));
        $paymentMethod  = trim((string)($payload['payment_method'] ?? 'cod'));
        $voucherCode    = strtoupper(trim((string)($payload['voucher_code'] ?? '')));
        $notes          = trim((string)($payload['notes'] ?? 'Order dari Aplikasi Android LopiShop'));

        if ($recipientName === '' || $recipientPhone === '' || $address === '') {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'message' => 'Nama, No. HP, dan alamat wajib diisi.']);
        }

        $db = Database::connect();
        $userId = null;
        $authHeader = $this->request->getHeaderLine('Authorization');
        if (preg_match('/^Bearer\s+(.+)$/i', $authHeader, $m)) {
            $parts = explode('.', trim($m[1]));
            if (count($parts) === 2) {
                $secret = $this->getSetting($db, 'google_client_secret') ?: 'lopishop_fallback_secret_key';
                $expected = rtrim(strtr(base64_encode(hash_hmac('sha256', $parts[0], $secret, true)), '+/', '-_'), '=');
                if (hash_equals($expected, $parts[1])) {
                    $tokData = json_decode((string)base64_decode(strtr($parts[0], '-_', '+/')), true);
                    if (!empty($tokData['uid'])) {
                        $userId = (int)$tokData['uid'];
                    }
                }
            }
        }

        // Validate items & compute real server-side subtotal
        $subtotal = 0.0;
        $resolvedItems = [];
        $storeId = 0;

        foreach ($items as $it) {
            $pid = (int)($it['product_id'] ?? 0);
            $vid = (int)($it['variant_id'] ?? 0);
            $qty = max(1, (int)($it['qty'] ?? 1));
            $prod = $db->table('products')->where('id', $pid)->where('is_active', 1)->get()->getRowArray();
            if (!$prod) {
                continue;
            }
            if ($storeId === 0) {
                $storeId = (int)$prod['store_id'];
            }
            \App\Libraries\PriceHelper::applyPromo($prod);
            $price = (float)$prod['final_price'];
            $vName = null;
            $dispName = (string)$prod['name'];
            if ($vid > 0 && $db->tableExists('product_variants')) {
                $vr = $db->table('product_variants')->where('id', $vid)->where('product_id', $pid)->get()->getRowArray();
                if ($vr) {
                    $price = (float)$vr['price'];
                    $vName = (string)$vr['variant_name'];
                    $dispName = $prod['name'] . ' (' . $vName . ')';
                } else {
                    $vid = 0;
                }
            }
            $lineSub = $price * $qty;
            $subtotal += $lineSub;
            $resolvedItems[] = [
                'product_id'   => $pid,
                'variant_id'   => $vid ?: null,
                'product_name' => $dispName,
                'variant_name' => $vName,
                'price'        => $price,
                'qty'          => $qty,
                'weight_grams' => (int)($prod['weight_grams'] ?? 500),
                'subtotal'     => $lineSub,
            ];
        }

        if (empty($resolvedItems)) {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'message' => 'Tidak ada produk valid di keranjang.']);
        }

        // Voucher check
        $discountAmount = 0.0;
        if ($voucherCode !== '' && $db->tableExists('vouchers')) {
            $v = $db->table('vouchers')->where('code', $voucherCode)->where('is_active', 1)->get()->getRowArray();
            if ($v && (empty($v['store_id']) || (int)$v['store_id'] === $storeId) && (empty($v['valid_until']) || $v['valid_until'] >= date('Y-m-d')) && (int)$v['used_count'] < (int)$v['quota'] && $subtotal >= (float)$v['min_spend']) {
                $discountAmount = $v['discount_type'] === 'percent'
                    ? ($subtotal * ((float)$v['discount_value'] / 100))
                    : (float)$v['discount_value'];
                if ((float)$v['max_discount'] > 0 && $discountAmount > (float)$v['max_discount']) {
                    $discountAmount = (float)$v['max_discount'];
                }
                $discountAmount = min($subtotal, round($discountAmount));
                $db->table('vouchers')->where('id', (int)$v['id'])->set('used_count', 'used_count + 1', false)->update();
            } else {
                $voucherCode = '';
            }
        }

        $total = max(0, $subtotal + $shippingFee - $discountAmount);
        $invoice = 'LPS-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $now = date('Y-m-d H:i:s');

        $db->transStart();
        $db->table('orders')->insert([
            'invoice_no'       => $invoice,
            'user_id'          => $userId,
            'store_id'         => $storeId,
            'recipient_name'   => $recipientName,
            'recipient_phone'  => $recipientPhone,
            'shipping_address' => $address,
            'shipping_city'    => $city,
            'shipping_lat'     => $lat != 0.0 ? $lat : null,
            'shipping_lng'     => $lng != 0.0 ? $lng : null,
            'courier_code'     => $courierCode,
            'courier_service'  => $courierService,
            'courier_name'     => $courierName,
            'shipping_fee'     => $shippingFee,
            'voucher_code'     => $voucherCode ?: null,
            'discount_amount'  => $discountAmount,
            'subtotal'         => $subtotal,
            'total_amount'     => $total,
            'payment_method'   => $paymentMethod,
            'payment_status'   => 'unpaid',
            'order_status'     => 'pending',
            'notes'            => $notes,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);
        $orderId = (int)$db->insertID();

        foreach ($resolvedItems as $ri) {
            // Pengurangan stok atomik: cegah oversell saat banyak pemesan bersamaan (flash sale)
            $db->table('products')
                ->where('id', $ri['product_id'])
                ->where('stock >=', $ri['qty'])
                ->set('stock', 'stock - ' . $ri['qty'], false)
                ->update();
            if ($db->affectedRows() === 0) {
                $db->transRollback();
                return $this->response->setStatusCode(409)->setJSON([
                    'ok'      => false,
                    'message' => 'Stok produk "' . $ri['product_name'] . '" tidak mencukupi.',
                ]);
            }
            if (!empty($ri['variant_id']) && $db->tableExists('product_variants')) {
                $db->table('product_variants')
                    ->where('id', (int)$ri['variant_id'])
                    ->where('stock >=', $ri['qty'])
                    ->set('stock', 'stock - ' . $ri['qty'], false)
                    ->update();
                if ($db->affectedRows() === 0) {
                    $db->transRollback();
                    return $this->response->setStatusCode(409)->setJSON([
                        'ok'      => false,
                        'message' => 'Stok varian "' . $ri['product_name'] . '" tidak mencukupi.',
                    ]);
                }
            }
            $ri['order_id'] = $orderId;
            $db->table('order_items')->insert($ri);
        }

        $db->table('shipments')->insert([
            'order_id'        => $orderId,
            'provider'        => $courierCode,
            'courier_service' => $courierService,
            'external_ref'    => $invoice,
            'status'          => 'waiting_pickup',
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);
        $db->transComplete();

        // Generate NotivGo QRIS immediately if requested
        $qrisData = null;
        if ($paymentMethod === 'qris_notivgo') {
            $nv = new \App\Libraries\NotivgoPayment();
            $orderRef = $invoice . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
            $qRes = $nv->generateQris($orderRef, (int)round($total), 'LopiShop ' . $invoice, 900);
            if (!empty($qRes['ok'])) {
                $db->table('payment_transactions')->insert([
                    'order_id'        => $orderId,
                    'invoice_no'      => $invoice,
                    'gateway'         => 'notivgo',
                    'order_ref'       => $qRes['order_ref'],
                    'amount'          => $total,
                    'qris_payload'    => $qRes['qris_payload'],
                    'qris_png_base64' => $qRes['qris_png_base64'],
                    'status'          => 'open',
                    'expires_at'      => $qRes['expires_at'],
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);
                $qrisData = [
                    'order_ref'       => $qRes['order_ref'],
                    'qris_png_base64' => $qRes['qris_png_base64'],
                    'expires_at'      => $qRes['expires_at'],
                ];
            }
        }

        // Non-blocking CloudChat WA notification
        try {
            $cc = new \App\Libraries\CloudChatService();
            $storeRow = $db->table('stores')->where('id', $storeId)->get()->getRowArray();
            $totFmt = 'Rp ' . number_format($total, 0, ',', '.');
            if ($storeRow && !empty($storeRow['phone'])) {
                $cc->sendText((string)$storeRow['phone'], "🛒 *Pesanan Baru (App Android)!*\nInvoice: *{$invoice}*\nPembeli: {$recipientName} ({$recipientPhone})\nTotal: *{$totFmt}* ({$paymentMethod})");
            }
        } catch (\Throwable $e) {}

        return $this->response->setJSON([
            'ok'             => true,
            'invoice_no'     => $invoice,
            'total_amount'   => $total,
            'payment_method' => $paymentMethod,
            'qris'           => $qrisData,
        ]);
    }

    public function paymentStatus(string $invoiceNo)
    {
        return (new \App\Controllers\Payment())->status($invoiceNo);
    }

    private function requireAuthUserId($db): int
    {
        $authHeader = $this->request->getHeaderLine('Authorization');
        if (!preg_match('/^Bearer\s+(.+)$/i', $authHeader, $m)) {
            return 0;
        }
        $parts = explode('.', trim($m[1]));
        if (count($parts) !== 2) {
            return 0;
        }
        $secret = $this->getSetting($db, 'google_client_secret') ?: 'lopishop_fallback_secret_key';
        $expected = rtrim(strtr(base64_encode(hash_hmac('sha256', $parts[0], $secret, true)), '+/', '-_'), '=');
        if (!hash_equals($expected, $parts[1])) {
            return 0;
        }
        $tokData = json_decode((string)base64_decode(strtr($parts[0], '-_', '+/')), true);
        return (int)($tokData['uid'] ?? 0);
    }

    public function myOrders()
    {
        $db = Database::connect();
        $userId = $this->requireAuthUserId($db);
        if ($userId <= 0) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false, 'need_login' => true, 'message' => 'Silakan login dengan Google terlebih dahulu.']);
        }

        $orders = $db->table('orders o')
            ->select('o.*, s.name as store_name, s.city as store_city, sh.tracking_code, sh.status as ship_status, sh.driver_name, sh.driver_plate')
            ->join('stores s', 's.id = o.store_id', 'left')
            ->join('shipments sh', 'sh.order_id = o.id', 'left')
            ->where('o.user_id', $userId)
            ->orderBy('o.id', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($orders as &$o) {
            $o['items'] = $db->table('order_items oi')
                ->select('oi.id, oi.product_id, oi.product_name, oi.variant_name, oi.price, oi.qty, oi.subtotal, p.slug as product_slug, p.image as product_image')
                ->join('products p', 'p.id = oi.product_id', 'left')
                ->where('oi.order_id', (int)$o['id'])
                ->get()
                ->getResultArray();
        }
        unset($o);

        return $this->response->setJSON(['ok' => true, 'data' => $orders]);
    }

    public function cancelOrder(int $orderId)
    {
        $db = Database::connect();
        $userId = $this->requireAuthUserId($db);
        if ($userId <= 0) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false, 'message' => 'Silakan login terlebih dahulu.']);
        }

        $order = $db->table('orders')->where('id', $orderId)->where('user_id', $userId)->get()->getRowArray();
        if (!$order) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Pesanan tidak ditemukan.']);
        }
        if (($order['order_status'] ?? '') !== 'pending') {
            return $this->response->setStatusCode(409)->setJSON(['ok' => false, 'message' => 'Pesanan sudah diproses atau dikirim sehingga tidak dapat dibatalkan.']);
        }

        $db->transStart();
        $db->table('orders')->where('id', $orderId)->update([
            'order_status' => 'cancelled',
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);
        $items = $db->table('order_items')->where('order_id', $orderId)->get()->getResultArray();
        foreach ($items as $it) {
            $qty = max(1, (int)$it['qty']);
            $db->table('products')->where('id', (int)$it['product_id'])->set('stock', 'stock + ' . $qty, false)->update();
            if (!empty($it['variant_id']) && $db->tableExists('product_variants')) {
                $db->table('product_variants')->where('id', (int)$it['variant_id'])->set('stock', 'stock + ' . $qty, false)->update();
            }
        }
        $db->transComplete();

        return $this->response->setJSON(['ok' => true, 'message' => 'Pesanan berhasil dibatalkan & stok telah dikembalikan.']);
    }

    public function completeOrder(int $orderId)
    {
        $db = Database::connect();
        $userId = $this->requireAuthUserId($db);
        if ($userId <= 0) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false, 'message' => 'Silakan login terlebih dahulu.']);
        }

        $order = $db->table('orders')->where('id', $orderId)->where('user_id', $userId)->get()->getRowArray();
        if (!$order) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Pesanan tidak ditemukan.']);
        }

        $db->table('orders')->where('id', $orderId)->update([
            'order_status'   => 'completed',
            'payment_status' => 'paid',
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
        \App\Libraries\WalletService::creditOrderToSeller($orderId);

        return $this->response->setJSON(['ok' => true, 'message' => 'Pesanan selesai diterima! Silakan beri ulasan produk.']);
    }

    public function addReview(int $productId)
    {
        $db = Database::connect();
        $userId = $this->requireAuthUserId($db);
        if ($userId <= 0) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false, 'message' => 'Silakan login dengan Google untuk memberi ulasan.']);
        }

        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        $rating = min(5, max(1, (int)($payload['rating'] ?? 5)));
        $comment = trim((string)($payload['comment'] ?? ''));

        $product = $db->table('products')->where('id', $productId)->get()->getRowArray();
        if (!$product) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Produk tidak ditemukan.']);
        }

        $db->table('product_reviews')->insert([
            'product_id' => $productId,
            'user_id'    => $userId,
            'rating'     => $rating,
            'comment'    => mb_substr($comment, 0, 1000),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->response->setJSON(['ok' => true, 'message' => 'Terima kasih! Ulasan Anda berhasil dikirim.']);
    }

    public function chatConversations()
    {
        $db = Database::connect();
        $userId = $this->requireAuthUserId($db);
        if ($userId <= 0) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false, 'need_login' => true, 'message' => 'Silakan login dengan Google untuk membuka chat.']);
        }

        $rows = $db->table('conversations c')
            ->select('c.id, c.store_id, c.product_id, c.last_message, c.last_message_at, s.name as store_name, s.city as store_city, p.name as product_name')
            ->select("(SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.sender_role != 'customer' AND m.is_read = 0) as unread_count", false)
            ->join('stores s', 's.id = c.store_id', 'left')
            ->join('products p', 'p.id = c.product_id', 'left')
            ->where('c.user_id', $userId)
            ->orderBy('c.last_message_at', 'DESC')
            ->orderBy('c.id', 'DESC')
            ->get()
            ->getResultArray();

        return $this->response->setJSON(['ok' => true, 'data' => $rows]);
    }

    public function chatStart()
    {
        $db = Database::connect();
        $userId = $this->requireAuthUserId($db);
        if ($userId <= 0) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false, 'need_login' => true, 'message' => 'Silakan login dengan Google untuk chat penjual.']);
        }

        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        $storeId = (int)($payload['store_id'] ?? 0);
        $productId = (int)($payload['product_id'] ?? 0);

        $store = $db->table('stores')->where('id', $storeId)->get()->getRowArray();
        if (!$store) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Toko tidak ditemukan.']);
        }

        $conv = $db->table('conversations')->where('user_id', $userId)->where('store_id', $storeId)->get()->getRowArray();
        $now = date('Y-m-d H:i:s');
        if (!$conv) {
            $db->table('conversations')->insert([
                'user_id'         => $userId,
                'store_id'        => $storeId,
                'product_id'      => $productId > 0 ? $productId : null,
                'last_message'    => 'Obrolan dimulai',
                'last_message_at' => $now,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
            $convId = (int)$db->insertID();
        } else {
            $convId = (int)$conv['id'];
            if ($productId > 0) {
                $db->table('conversations')->where('id', $convId)->update([
                    'product_id' => $productId,
                    'updated_at' => $now,
                ]);
            }
        }

        return $this->response->setJSON([
            'ok'              => true,
            'conversation_id' => $convId,
            'store_name'      => (string)$store['name'],
        ]);
    }

    public function chatMessages(int $convId)
    {
        $db = Database::connect();
        $userId = $this->requireAuthUserId($db);
        if ($userId <= 0) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false, 'need_login' => true]);
        }

        $conv = $db->table('conversations c')
            ->select('c.id, c.store_id, c.product_id, s.name as store_name, s.city as store_city, p.name as product_name, p.price as product_price, p.slug as product_slug')
            ->join('stores s', 's.id = c.store_id', 'left')
            ->join('products p', 'p.id = c.product_id', 'left')
            ->where('c.id', $convId)
            ->where('c.user_id', $userId)
            ->get()
            ->getRowArray();

        if (!$conv) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Percakapan tidak ditemukan.']);
        }

        $db->table('messages')
            ->where('conversation_id', $convId)
            ->where('sender_role !=', 'customer')
            ->where('is_read', 0)
            ->update(['is_read' => 1]);

        $messages = $db->table('messages')
            ->where('conversation_id', $convId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        return $this->response->setJSON([
            'ok'           => true,
            'conversation' => $conv,
            'messages'     => $messages,
        ]);
    }

    public function chatSend(int $convId)
    {
        $db = Database::connect();
        $userId = $this->requireAuthUserId($db);
        if ($userId <= 0) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false, 'message' => 'Silakan login terlebih dahulu.']);
        }

        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        $body = trim((string)($payload['body'] ?? ''));
        if ($body === '') {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'message' => 'Pesan tidak boleh kosong.']);
        }

        $conv = $db->table('conversations')->where('id', $convId)->where('user_id', $userId)->get()->getRowArray();
        if (!$conv) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Percakapan tidak ditemukan.']);
        }

        $now = date('Y-m-d H:i:s');
        $cleanBody = mb_substr($body, 0, 1500);
        $db->table('messages')->insert([
            'conversation_id' => $convId,
            'sender_id'       => $userId,
            'sender_role'     => 'customer',
            'body'            => $cleanBody,
            'is_read'         => 0,
            'created_at'      => $now,
        ]);
        $msgId = (int)$db->insertID();

        $db->table('conversations')->where('id', $convId)->update([
            'last_message'    => mb_substr($cleanBody, 0, 200),
            'last_message_at' => $now,
            'updated_at'      => $now,
        ]);

        return $this->response->setJSON([
            'ok'      => true,
            'message' => [
                'id'          => $msgId,
                'sender_role' => 'customer',
                'body'        => $cleanBody,
                'created_at'  => $now,
            ],
        ]);
    }

    public function notificationsSummary()
    {
        $db = Database::connect();
        \App\Controllers\Admin\Broadcast::ensureTable($db);
        $userId = $this->requireAuthUserId($db);
        $zoneId = (int)($this->request->getGet('zone_id') ?? 0);

        $pb = $db->table('broadcast_notifications')->where('is_active', 1);
        if ($zoneId > 0) {
            $pb->groupStart()->where('target_zone_id', null)->orWhere('target_zone_id', $zoneId)->groupEnd();
        }
        $latestPromo = (clone $pb)->select('id')->orderBy('id', 'DESC')->get()->getRow();
        $promoCount = (int)$pb->countAllResults();
        $latestPromoId = $latestPromo ? (int)$latestPromo->id : 0;

        if ($userId <= 0) {
            return $this->response->setJSON([
                'ok'              => true,
                'unread_chats'    => 0,
                'unpaid_orders'   => 0,
                'shipped_orders'  => 0,
                'promo_count'     => $promoCount,
                'latest_promo_id' => $latestPromoId,
                'total_badge'     => 0,
            ]);
        }

        $unreadChats = (int)$db->table('messages m')
            ->join('conversations c', 'c.id = m.conversation_id', 'inner')
            ->where('c.user_id', $userId)
            ->where('m.sender_role !=', 'customer')
            ->where('m.is_read', 0)
            ->countAllResults();

        $unpaidOrders = (int)$db->table('orders')
            ->where('user_id', $userId)
            ->where('payment_status', 'unpaid')
            ->where('order_status !=', 'cancelled')
            ->countAllResults();

        $shippedOrders = (int)$db->table('orders')
            ->where('user_id', $userId)
            ->where('order_status', 'shipped')
            ->countAllResults();

        return $this->response->setJSON([
            'ok'              => true,
            'unread_chats'    => $unreadChats,
            'unpaid_orders'   => $unpaidOrders,
            'shipped_orders'  => $shippedOrders,
            'promo_count'     => $promoCount,
            'latest_promo_id' => $latestPromoId,
            'total_badge'     => $unreadChats + $unpaidOrders + $shippedOrders,
        ]);
    }

    public function promoNotifications()
    {
        $db = Database::connect();
        \App\Controllers\Admin\Broadcast::ensureTable($db);
        $zoneId = (int)($this->request->getGet('zone_id') ?? 0);

        $b = $db->table('broadcast_notifications bn')
            ->select('bn.id, bn.title, bn.message, bn.badge, bn.voucher_code, bn.target_zone_id, bn.created_at, z.name as zone_name')
            ->join('zones z', 'z.id = bn.target_zone_id', 'left')
            ->where('bn.is_active', 1);

        if ($zoneId > 0) {
            $b->groupStart()->where('bn.target_zone_id', null)->orWhere('bn.target_zone_id', $zoneId)->groupEnd();
        }

        $rows = $b->orderBy('bn.id', 'DESC')->limit(30)->get()->getResultArray();
        return $this->response->setJSON(['ok' => true, 'data' => $rows]);
    }

    public function saveFcmToken()
    {
        $db = Database::connect();
        $userId = $this->requireAuthUserId($db);
        if ($userId <= 0) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false, 'message' => 'Login diperlukan.']);
        }

        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        $token = trim((string)($payload['fcm_token'] ?? ''));
        if ($token === '') {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'message' => 'fcm_token kosong.']);
        }

        if (!$db->fieldExists('fcm_token', 'users')) {
            $db->query("ALTER TABLE users ADD COLUMN fcm_token VARCHAR(255) NULL DEFAULT NULL");
        }
        $db->table('users')->where('id', $userId)->update([
            'fcm_token'  => mb_substr($token, 0, 255),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->response->setJSON(['ok' => true]);
    }

    public function deleteAccount()
    {
        $db = Database::connect();
        $userId = $this->requireAuthUserId($db);
        if ($userId <= 0) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false, 'message' => 'Login diperlukan.']);
        }

        $now = date('Y-m-d H:i:s');
        $updateData = [
            'name'       => 'Akun Dihapus #' . $userId,
            'email'      => 'deleted_' . $userId . '_' . time() . '@lopishop.invalid',
            'google_id'  => null,
            'avatar_url' => null,
            'phone'      => null,
            'status'     => 'inactive',
            'updated_at' => $now,
        ];
        if ($db->fieldExists('fcm_token', 'users')) {
            $updateData['fcm_token'] = null;
        }
        $db->table('users')->where('id', $userId)->update($updateData);

        return $this->response->setJSON([
            'ok'      => true,
            'message' => 'Akun Anda berhasil dihapus dari LopiShop.',
        ]);
    }
}
