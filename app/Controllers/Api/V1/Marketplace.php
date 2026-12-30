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
        $limit = min(50, max(1, (int)($this->request->getGet('limit') ?? 20)));
        $offset = max(0, (int)($this->request->getGet('offset') ?? 0));

        $b = $db->table('products p')
            ->select('p.id, p.store_id, p.category_id, p.name, p.slug, p.price, p.weight_grams, p.stock, p.image, p.sold_count, s.name as store_name, s.city as store_city, c.name as category_name, c.slug as category_slug')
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
        if ($q !== '') {
            $b->groupStart()->like('p.name', $q)->orLike('p.description', $q)->orLike('s.name', $q)->groupEnd();
        }

        $rows = $b->orderBy('p.sold_count', 'DESC')->orderBy('p.id', 'DESC')->limit($limit, $offset)->get()->getResultArray();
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
            ->select('o.invoice_no, o.order_status, o.payment_status, o.courier_name, o.subtotal, o.shipping_fee, o.discount_amount, o.total_amount, o.created_at, s.name as store_name, sh.tracking_code, sh.status as ship_status, sh.driver_name, sh.driver_plate')
            ->join('stores s', 's.id = o.store_id', 'left')
            ->join('shipments sh', 'sh.order_id = o.id', 'left')
            ->where('o.invoice_no', $invoiceNo)
            ->get()
            ->getRowArray();

        if (!$o) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Pesanan tidak ditemukan.']);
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
            $ri['order_id'] = $orderId;
            $db->table('order_items')->insert($ri);
            $db->table('products')->where('id', $ri['product_id'])->set('stock', 'GREATEST(0, stock - ' . $ri['qty'] . ')', false)->update();
            if (!empty($ri['variant_id']) && $db->tableExists('product_variants')) {
                $db->table('product_variants')->where('id', (int)$ri['variant_id'])->set('stock', 'GREATEST(0, stock - ' . $ri['qty'] . ')', false)->update();
            }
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
}
