<?php

namespace App\Controllers;

use Config\Database;

class Shop extends BaseController
{
    public function product(string $slug)
    {
        $db = Database::connect();
        $product = $db->table('products p')
            ->select('p.*, s.name as store_name, s.slug as store_slug, s.city as store_city, s.address as store_address, c.name as category_name')
            ->join('stores s', 's.id = p.store_id', 'left')
            ->join('categories c', 'c.id = p.category_id', 'left')
            ->where('p.slug', $slug)
            ->where('p.is_active', 1)
            ->get()
            ->getRowArray();

        if (!$product) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Produk tidak ditemukan.');
        }
        \App\Libraries\PriceHelper::applyPromo($product);

        $cart = session()->get('lopi_cart') ?? [];
        $userId = (int)(session()->get('lopi_user_id') ?? 0);
        $inWishlist = false;
        if ($userId > 0) {
            $inWishlist = (bool)$db->table('wishlists')
                ->where('user_id', $userId)
                ->where('product_id', (int)$product['id'])
                ->countAllResults();
        }

        $reviews = $db->table('product_reviews pr')
            ->select('pr.*, u.name as user_name, u.avatar_url as user_avatar')
            ->join('users u', 'u.id = pr.user_id', 'left')
            ->where('pr.product_id', (int)$product['id'])
            ->orderBy('pr.id', 'DESC')
            ->get()
            ->getResultArray();

        $avgRating = 4.9;
        if (!empty($reviews)) {
            $avgRating = round(array_sum(array_column($reviews, 'rating')) / count($reviews), 1);
        }

        $gallery = [];
        if ($db->tableExists('product_images')) {
            $gallery = $db->table('product_images')
                ->where('product_id', (int)$product['id'])
                ->orderBy('is_primary', 'DESC')
                ->orderBy('sort_order', 'ASC')
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();
        }
        if (empty($gallery) && !empty($product['image'])) {
            $gallery = [['image_url' => (string)$product['image'], 'is_primary' => 1]];
        }

        $variants = [];
        if ($db->tableExists('product_variants')) {
            $variants = $db->table('product_variants')
                ->where('product_id', (int)$product['id'])
                ->where('is_active', 1)
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();
        }

        $ogPrice = 'Rp ' . number_format((float)$product['final_price'], 0, ',', '.');
        return view('shop/product', [
            'title'      => $product['name'] . ' | LopiShop',
            'product'    => $product,
            'gallery'    => $gallery,
            'variants'   => $variants,
            'cartCount'  => array_sum(array_column($cart, 'qty')),
            'inWishlist' => $inWishlist,
            'reviews'    => $reviews,
            'avgRating'  => $avgRating,
            'og'         => [
                'type'        => 'product',
                'title'       => $product['name'] . ' — ' . $ogPrice,
                'description' => mb_strimwidth(strip_tags((string)($product['description'] ?: 'Beli di LopiShop sekarang!')), 0, 150, '…'),
                'image'       => !empty($product['image']) ? $product['image'] : base_url('assets/logo-lopishop.svg'),
                'url'         => base_url('product/' . $product['slug']),
            ],
        ]);
    }

    public function addReview(int $productId)
    {
        $userId = (int)(session()->get('lopi_user_id') ?? 0);
        if ($userId <= 0) {
            return redirect()->to('/auth/login')->with('error', 'Silakan masuk dengan Google untuk menulis ulasan.');
        }

        $rating = max(1, min(5, (int)$this->request->getPost('rating')));
        $comment = trim((string)($this->request->getPost('comment') ?? ''));

        $db = Database::connect();
        $product = $db->table('products')->where('id', $productId)->get()->getRowArray();
        if (!$product) {
            return redirect()->back()->with('error', 'Produk tidak ditemukan.');
        }

        $db->table('product_reviews')->insert([
            'product_id' => $productId,
            'user_id'    => $userId,
            'rating'     => $rating,
            'comment'    => mb_substr($comment, 0, 1000),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/product/' . $product['slug'])->with('success', 'Terima kasih! Ulasan Anda berhasil ditambahkan.');
    }

    public function addToCart()
    {
        $productId = (int)$this->request->getPost('product_id');
        $qty = max(1, (int)$this->request->getPost('qty'));
        $db = Database::connect();
        $p = $db->table('products p')
            ->select('p.*, s.name as store_name, s.city as store_city, s.latitude as store_lat, s.longitude as store_lng')
            ->join('stores s', 's.id = p.store_id', 'left')
            ->where('p.id', $productId)
            ->where('p.is_active', 1)
            ->get()
            ->getRowArray();

        if (!$p) {
            return redirect()->back()->with('error', 'Produk tidak tersedia.');
        }

        \App\Libraries\PriceHelper::applyPromo($p);
        $variantId = (int)($this->request->getPost('variant_id') ?? 0);
        $variantName = null;
        $itemPrice = (float)$p['final_price'];
        $displayName = (string)$p['name'];

        if ($variantId > 0 && $db->tableExists('product_variants')) {
            $vr = $db->table('product_variants')
                ->where('id', $variantId)
                ->where('product_id', $productId)
                ->where('is_active', 1)
                ->get()
                ->getRowArray();
            if ($vr) {
                $variantName = (string)$vr['variant_name'];
                $itemPrice = (float)$vr['price'];
                $displayName = $p['name'] . ' (' . $variantName . ')';
            } else {
                $variantId = 0;
            }
        }

        $cart = session()->get('lopi_cart') ?? [];
        if (isset($cart[$productId])) {
            $cart[$productId]['qty'] += $qty;
            $cart[$productId]['price'] = $itemPrice;
            $cart[$productId]['variant_id'] = $variantId ?: null;
            $cart[$productId]['variant_name'] = $variantName;
            $cart[$productId]['name'] = $displayName;
        } else {
            $cart[$productId] = [
                'product_id'   => (int)$p['id'],
                'variant_id'   => $variantId ?: null,
                'variant_name' => $variantName,
                'store_id'     => (int)$p['store_id'],
                'store_name'   => (string)($p['store_name'] ?? 'Toko'),
                'store_city'   => (string)($p['store_city'] ?? 'Polewali Mandar'),
                'store_lat'    => (float)($p['store_lat'] ?? -3.4324),
                'store_lng'    => (float)($p['store_lng'] ?? 119.3414),
                'name'         => $displayName,
                'slug'         => (string)$p['slug'],
                'price'        => $itemPrice,
                'weight_grams' => (int)($p['weight_grams'] ?? 500),
                'qty'          => $qty,
            ];
        }
        session()->set('lopi_cart', $cart);
        return redirect()->to('/checkout')->with('success', "'{$displayName}' ditambahkan ke keranjang.");
    }

    public function removeCart(int $productId)
    {
        $cart = session()->get('lopi_cart') ?? [];
        unset($cart[$productId]);
        session()->set('lopi_cart', $cart);
        return redirect()->to('/checkout');
    }

    public function checkout()
    {
        $cart = session()->get('lopi_cart') ?? [];
        $subtotal = 0;
        $totalWeight = 0;
        $firstItem = null;
        foreach ($cart as $item) {
            if ($firstItem === null) $firstItem = $item;
            $subtotal += ((float)$item['price']) * ((int)$item['qty']);
            $totalWeight += ((int)$item['weight_grams']) * ((int)$item['qty']);
        }

        $userId = (int)(session()->get('lopi_user_id') ?? 0);
        $addresses = [];
        if ($userId > 0) {
            $db = Database::connect();
            if ($db->tableExists('user_addresses')) {
                $addresses = $db->table('user_addresses')
                    ->where('user_id', $userId)
                    ->orderBy('is_default', 'DESC')
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->getResultArray();
            }
        }

        return view('shop/checkout', [
            'title'           => 'Checkout Multi-Ekspedisi | LopiShop',
            'cart'            => $cart,
            'cartCount'       => array_sum(array_column($cart, 'qty')),
            'subtotal'        => $subtotal,
            'totalWeight'     => $totalWeight ?: 500,
            'store'           => $firstItem,
            'addresses'       => $addresses,
            'notivgoEnabled'  => (new \App\Libraries\NotivgoPayment())->isAvailable(),
        ]);
    }

    public function placeOrder()
    {
        $cart = session()->get('lopi_cart') ?? [];
        if (empty($cart)) {
            return redirect()->to('/')->with('error', 'Keranjang belanja kosong.');
        }

        $first = reset($cart);
        $storeId = (int)$first['store_id'];
        $recipientName = trim((string)$this->request->getPost('recipient_name'));
        $recipientPhone = trim((string)$this->request->getPost('recipient_phone'));
        $address = trim((string)$this->request->getPost('shipping_address'));
        $city = trim((string)$this->request->getPost('shipping_city'));
        $lat = (float)$this->request->getPost('shipping_lat');
        $lng = (float)$this->request->getPost('shipping_lng');
        $courierCode = trim((string)($this->request->getPost('courier_code') ?: 'jne'));
        $courierService = trim((string)($this->request->getPost('courier_service') ?: 'REG'));
        $courierName = trim((string)($this->request->getPost('courier_name') ?: 'JNE Reguler'));
        $shippingFee = max(0, (float)$this->request->getPost('shipping_fee'));
        $paymentMethod = trim((string)($this->request->getPost('payment_method') ?: 'cod'));
        $notes = trim((string)$this->request->getPost('notes'));

        if ($recipientName === '' || $recipientPhone === '' || $address === '') {
            return redirect()->back()->withInput()->with('error', 'Nama, No. HP, dan alamat pengiriman wajib diisi.');
        }

        $subtotal = 0;
        foreach ($cart as $it) {
            $subtotal += ((float)$it['price']) * ((int)$it['qty']);
        }

        // Server-side voucher verification
        $voucherCode = strtoupper(trim((string)($this->request->getPost('voucher_code') ?? '')));
        $discountAmount = 0;
        $db = Database::connect();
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
            'user_id'          => (int)(session()->get('lopi_user_id') ?? 0) ?: null,
            'store_id'         => $storeId,
            'recipient_name'   => $recipientName,
            'recipient_phone'  => $recipientPhone,
            'shipping_address' => $address,
            'shipping_city'    => $city,
            'shipping_lat'     => $lat ?: null,
            'shipping_lng'     => $lng ?: null,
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

        // Save recipient address if requested and logged in
        $uid = (int)(session()->get('lopi_user_id') ?? 0);
        if ($uid > 0 && !empty($this->request->getPost('save_address')) && $db->tableExists('user_addresses')) {
            $addrLabel = trim((string)($this->request->getPost('address_label') ?: 'Rumah'));
            $isFirst = ((int)$db->table('user_addresses')->where('user_id', $uid)->countAllResults()) === 0;
            $db->table('user_addresses')->insert([
                'user_id'          => $uid,
                'label'            => mb_substr($addrLabel, 0, 60),
                'recipient_name'   => $recipientName,
                'recipient_phone'  => $recipientPhone,
                'shipping_city'    => $city ?: 'Polewali Mandar',
                'shipping_address' => $address,
                'shipping_lat'     => $lat ?: null,
                'shipping_lng'     => $lng ?: null,
                'is_default'       => $isFirst ? 1 : 0,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
        }

        foreach ($cart as $it) {
            $db->table('order_items')->insert([
                'order_id'     => $orderId,
                'product_id'   => (int)$it['product_id'],
                'variant_id'   => !empty($it['variant_id']) ? (int)$it['variant_id'] : null,
                'product_name' => (string)$it['name'],
                'variant_name' => $it['variant_name'] ?? null,
                'price'        => (float)$it['price'],
                'qty'          => (int)$it['qty'],
                'weight_grams' => (int)$it['weight_grams'],
                'subtotal'     => ((float)$it['price']) * ((int)$it['qty']),
            ]);
            if (!empty($it['variant_id']) && $db->tableExists('product_variants')) {
                $db->table('product_variants')
                    ->where('id', (int)$it['variant_id'])
                    ->set('stock', 'GREATEST(0, stock - ' . (int)$it['qty'] . ')', false)
                    ->update();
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

        session()->remove('lopi_cart');

        // Send WA notifications via CloudChat (non-blocking)
        try {
            $cc = new \App\Libraries\CloudChatService();
            $storeRow = $db->table('stores')->where('id', $storeId)->get()->getRowArray();
            $totFmt = 'Rp ' . number_format((float)$total, 0, ',', '.');
            if ($storeRow && !empty($storeRow['phone'])) {
                $cc->sendText((string)$storeRow['phone'], "🛒 *Pesanan Baru LopiShop!*\nInvoice: *{$invoice}*\nPembeli: {$recipientName} ({$recipientPhone})\nTotal: *{$totFmt}* ({$paymentMethod})\nKurir: {$courierName}\nCek di: " . base_url('admin/orders'));
            }
            if ($recipientPhone !== '') {
                $cc->sendText($recipientPhone, "✅ *Terima kasih belanja di LopiShop!*\nInvoice: *{$invoice}*\nTotal: *{$totFmt}*\nKurir: {$courierName}\nLacak: " . base_url('track/' . $invoice));
            }
        } catch (\Throwable $e) {}

        if ($paymentMethod === 'qris_notivgo') {
            return redirect()->to('/bayar/' . $invoice)->with('success', "Pesanan {$invoice} dibuat! Silakan scan QRIS untuk menyelesaikan pembayaran.");
        }
        return redirect()->to('/track/' . $invoice)->with('success', "Pesanan {$invoice} berhasil dibuat!");
    }

    public function track(string $invoice)
    {
        $db = Database::connect();
        $order = $db->table('orders o')
            ->select('o.*, s.name as store_name, s.city as store_city, s.address as store_address')
            ->join('stores s', 's.id = o.store_id', 'left')
            ->where('o.invoice_no', $invoice)
            ->get()
            ->getRowArray();

        if (!$order) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Invoice tidak ditemukan.');
        }

        $items = $db->table('order_items')->where('order_id', (int)$order['id'])->get()->getResultArray();
        $shipment = $db->table('shipments')->where('order_id', (int)$order['id'])->get()->getRowArray();
        $cart = session()->get('lopi_cart') ?? [];

        return view('shop/track', [
            'title'     => 'Lacak ' . $invoice . ' | LopiShop',
            'order'     => $order,
            'items'     => $items,
            'shipment'  => $shipment,
            'cartCount' => array_sum(array_column($cart, 'qty')),
        ]);
    }
}
