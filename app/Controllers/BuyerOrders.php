<?php

namespace App\Controllers;

use Config\Database;

class BuyerOrders extends BaseController
{
    public function index()
    {
        $userId = (int)(session()->get('lopi_user_id') ?? 0);
        if ($userId <= 0) {
            return redirect()->to('/auth/login')->with('error', 'Silakan masuk dengan Google untuk melihat Pesanan Anda.');
        }

        $db = Database::connect();
        $orders = $db->table('orders o')
            ->select('o.*, s.name as store_name, s.city as store_city, sh.tracking_code, sh.status as ship_status, sh.driver_name, sh.driver_plate')
            ->join('stores s', 's.id = o.store_id', 'left')
            ->join('shipments sh', 'sh.order_id = o.id', 'left')
            ->where('o.user_id', $userId)
            ->orderBy('o.id', 'DESC')
            ->get()
            ->getResultArray();

        // Attach items per order
        foreach ($orders as &$o) {
            $o['items'] = $db->table('order_items oi')
                ->select('oi.*, p.slug as product_slug, p.image as product_image')
                ->join('products p', 'p.id = oi.product_id', 'left')
                ->where('oi.order_id', (int)$o['id'])
                ->get()
                ->getResultArray();
        }
        unset($o);

        $cart = session()->get('lopi_cart') ?? [];

        return view('shop/my_orders', [
            'title'     => 'Pesanan Saya | LopiShop',
            'orders'    => $orders,
            'cartCount' => array_sum(array_column($cart, 'qty')),
        ]);
    }

    public function complete(int $orderId)
    {
        $userId = (int)(session()->get('lopi_user_id') ?? 0);
        if ($userId <= 0) {
            return redirect()->to('/auth/login');
        }

        $db = Database::connect();
        $order = $db->table('orders')
            ->where('id', $orderId)
            ->where('user_id', $userId)
            ->get()
            ->getRowArray();

        if (!$order) {
            return redirect()->to('/pesanan-saya')->with('error', 'Pesanan tidak ditemukan.');
        }

        $db->table('orders')->where('id', $orderId)->update([
            'order_status'   => 'completed',
            'payment_status' => 'paid',
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
        \App\Libraries\WalletService::creditOrderToSeller($orderId);

        return redirect()->to('/pesanan-saya')->with('success', 'Pesanan ' . $order['invoice_no'] . ' selesai diterima! Jangan lupa beri ulasan produk.');
    }

    public function cancel(int $orderId)
    {
        $userId = (int)(session()->get('lopi_user_id') ?? 0);
        if ($userId <= 0) {
            return redirect()->to('/auth/login');
        }

        $db = Database::connect();
        $order = $db->table('orders')
            ->where('id', $orderId)
            ->where('user_id', $userId)
            ->get()
            ->getRowArray();

        if (!$order) {
            return redirect()->to('/pesanan-saya')->with('error', 'Pesanan tidak ditemukan.');
        }
        if (($order['order_status'] ?? '') !== 'pending') {
            return redirect()->to('/pesanan-saya')->with('error', 'Pesanan sudah diproses / dikirim sehingga tidak dapat dibatalkan.');
        }

        $db->transStart();
        $db->table('orders')->where('id', $orderId)->update([
            'order_status' => 'cancelled',
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);
        // Restore product & variant stock
        $items = $db->table('order_items')->where('order_id', $orderId)->get()->getResultArray();
        foreach ($items as $it) {
            $qty = max(1, (int)$it['qty']);
            $db->table('products')->where('id', (int)$it['product_id'])->set('stock', 'stock + ' . $qty, false)->update();
            if (!empty($it['variant_id']) && $db->tableExists('product_variants')) {
                $db->table('product_variants')->where('id', (int)$it['variant_id'])->set('stock', 'stock + ' . $qty, false)->update();
            }
        }
        $db->transComplete();

        return redirect()->to('/pesanan-saya')->with('success', 'Pesanan ' . $order['invoice_no'] . ' berhasil dibatalkan dan stok produk telah dikembalikan.');
    }
}
