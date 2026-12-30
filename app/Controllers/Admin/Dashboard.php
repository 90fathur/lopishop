<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Shipping\MaijekCourierProvider;
use Config\Database;

class Dashboard extends BaseController
{
    private function guard()
    {
        if (!session()->get('lopi_admin_logged')) {
            return redirect()->to('/admin/login');
        }
        return null;
    }

    public function index()
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $isSeller = (string)(session()->get('lopi_admin_role') ?? '') === 'seller';
        $adminId = (int)(session()->get('lopi_admin_id') ?? 0);
        $sellerStoreIds = [];
        $sellerStoreStatus = null;
        if ($isSeller) {
            $sRows = $db->table('stores')->where('owner_user_id', $adminId)->get()->getResultArray();
            $sellerStoreIds = array_map('intval', array_column($sRows, 'id'));
            $sellerStoreStatus = !empty($sRows) ? $sRows[0] : null;
        }

        $ob = $db->table('orders o')
            ->select('o.*, s.name as store_name, sh.tracking_code, sh.status as ship_status, sh.driver_name, sh.driver_plate, sh.provider as ship_provider')
            ->join('stores s', 's.id = o.store_id', 'left')
            ->join('shipments sh', 'sh.order_id = o.id', 'left');

        if ($isSeller) {
            $orders = empty($sellerStoreIds) ? [] : $ob->whereIn('o.store_id', $sellerStoreIds)->orderBy('o.id', 'DESC')->limit(50)->get()->getResultArray();
            $stats = [
                'total_orders'   => empty($sellerStoreIds) ? 0 : (int)$db->table('orders')->whereIn('store_id', $sellerStoreIds)->countAllResults(),
                'total_products' => empty($sellerStoreIds) ? 0 : (int)$db->table('products')->whereIn('store_id', $sellerStoreIds)->countAllResults(),
                'total_stores'   => count($sellerStoreIds),
                'maijek_orders'  => empty($sellerStoreIds) ? 0 : (int)$db->table('orders')->whereIn('store_id', $sellerStoreIds)->where('courier_code', 'maijek')->countAllResults(),
                'unread_chats'   => (int)$db->table('messages')->where('sender_role', 'customer')->where('is_read', 0)->countAllResults(),
            ];
        } else {
            $orders = $ob->orderBy('o.id', 'DESC')->limit(50)->get()->getResultArray();
            $stats = [
                'total_orders'   => (int)$db->table('orders')->countAllResults(),
                'total_products' => (int)$db->table('products')->countAllResults(),
                'total_stores'   => (int)$db->table('stores')->countAllResults(),
                'maijek_orders'  => (int)$db->table('orders')->where('courier_code', 'maijek')->countAllResults(),
                'unread_chats'   => (int)$db->table('messages')->where('sender_role', 'customer')->where('is_read', 0)->countAllResults(),
            ];
        }

        $maijekReady = (new MaijekCourierProvider())->isConfigured();

        return view('admin/dashboard', [
            'title'             => $isSeller ? 'Dashboard Seller | LopiShop' : 'Dashboard Admin | LopiShop',
            'pageHeading'       => $isSeller ? 'Dashboard Toko Saya' : 'Dashboard Admin LopiShop',
            'orders'            => $orders,
            'stats'             => $stats,
            'maijekReady'       => $maijekReady,
            'isSeller'          => $isSeller,
            'sellerStoreStatus' => $sellerStoreStatus,
        ]);
    }

    public function callMaijek(int $orderId)
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();

        $order = $db->table('orders')->where('id', $orderId)->get()->getRowArray();
        if (!$order) {
            return redirect()->to('/admin')->with('error', 'Pesanan tidak ditemukan.');
        }

        $store = $db->table('stores')->where('id', (int)$order['store_id'])->get()->getRowArray();
        $items = $db->table('order_items')->where('order_id', $orderId)->get()->getResultArray();
        $itemSummary = implode(', ', array_map(static fn ($i) => $i['qty'] . 'x ' . $i['product_name'], $items));

        $provider = new MaijekCourierProvider();
        $res = $provider->createShipment([
            'external_order_ref' => (string)$order['invoice_no'],
            'pickup_lat'         => (float)($store['latitude'] ?? -3.4324),
            'pickup_lng'         => (float)($store['longitude'] ?? 119.3414),
            'pickup_address'     => (string)(($store['name'] ?? 'Toko') . ' — ' . ($store['address'] ?? '')),
            'sender_name'        => (string)($store['name'] ?? 'LopiShop'),
            'sender_phone'       => (string)($store['phone'] ?? ''),
            'dropoff_lat'        => (float)($order['shipping_lat'] ?: ($store['latitude'] ?? -3.425)),
            'dropoff_lng'        => (float)($order['shipping_lng'] ?: ($store['longitude'] ?? 119.345)),
            'dropoff_address'    => (string)$order['shipping_address'],
            'recipient_name'     => (string)$order['recipient_name'],
            'recipient_phone'    => (string)$order['recipient_phone'],
            'item_description'   => $itemSummary ?: 'Paket LopiShop',
            'vehicle_type'       => str_contains(strtolower((string)$order['courier_service']), 'mobil') ? 'mobil' : 'motor',
            'cod_item_amount'    => $order['payment_method'] === 'cod' ? (float)$order['subtotal'] : 0,
            'notes'              => (string)($order['notes'] ?? ''),
        ]);

        if (empty($res['ok'])) {
            return redirect()->to('/admin')->with('error', 'Gagal panggil kurir Maijek: ' . $res['message']);
        }

        $d = $res['data'];
        $db->table('shipments')->where('order_id', $orderId)->update([
            'tracking_code' => (string)($d['tracking_code'] ?? ''),
            'status'        => (string)($d['status'] ?? 'pending'),
            'last_event'    => 'shipment.created',
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        $db->table('orders')->where('id', $orderId)->update([
            'order_status' => 'searching_driver',
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        // WA notif to buyer
        try {
            if (!empty($order['recipient_phone'])) {
                (new \App\Libraries\CloudChatService())->sendText(
                    (string)$order['recipient_phone'],
                    "🚚 *LopiShop — Kurir Maijek Dipanggil!*\nPesanan *{$order['invoice_no']}* sedang dicarikan driver Maijek.\nResi: *" . ($d['tracking_code'] ?? '-') . "*\nLacak: " . base_url('track/' . $order['invoice_no'])
                );
            }
        } catch (\Throwable $e) {}

        return redirect()->to('/admin')->with('success', 'Kurir Maijek dipanggil! Resi: ' . ($d['tracking_code'] ?? '-'));
    }

    public function updateTracking(int $orderId)
    {
        if ($r = $this->guard()) return $r;
        $resi = trim((string)$this->request->getPost('tracking_code'));
        if ($resi === '') {
            return redirect()->to('/admin')->with('error', 'Nomor resi wajib diisi.');
        }

        $db = Database::connect();
        $db->table('shipments')->where('order_id', $orderId)->update([
            'tracking_code' => $resi,
            'status'        => 'shipped',
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        $db->table('orders')->where('id', $orderId)->update([
            'order_status' => 'shipped',
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        // WA notif to buyer with tracking code
        try {
            $ord = $db->table('orders')->where('id', $orderId)->get()->getRowArray();
            if ($ord && !empty($ord['recipient_phone'])) {
                (new \App\Libraries\CloudChatService())->sendText(
                    (string)$ord['recipient_phone'],
                    "📦 *LopiShop — Pesanan Dikirim!*\nInvoice: *{$ord['invoice_no']}*\nKurir: *{$ord['courier_name']}*\nNo. Resi: *{$resi}*\nLacak: " . base_url('track/' . $ord['invoice_no'])
                );
            }
        } catch (\Throwable $e) {}

        return redirect()->to('/admin')->with('success', "Resi {$resi} berhasil disimpan.");
    }

    public function settings()
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $rows = $db->table('settings')->get()->getResultArray();
        $map = [];
        foreach ($rows as $row) {
            $map[$row['setting_key']] = $row['setting_value'];
        }
        $logs = $db->table('webhook_logs')->orderBy('id', 'DESC')->limit(25)->get()->getResultArray();

        return view('admin/settings', [
            'title'    => 'Pengaturan & API Maijek | LopiShop',
            'settings' => $map,
            'logs'     => $logs,
        ]);
    }

    public function saveSettings()
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $keys = ['site_name', 'site_tagline', 'maijek_api_url', 'maijek_api_key', 'maijek_webhook_secret', 'google_client_id', 'google_client_secret', 'notivgo_enabled', 'notivgo_api_key', 'notivgo_qris_id', 'cloudchat_enabled', 'cloudchat_api_key', 'admin_wa_phone'];
        foreach ($keys as $key) {
            $val = trim((string)($this->request->getPost($key) ?? ''));
            $exists = $db->table('settings')->where('setting_key', $key)->get()->getRowArray();
            if ($exists) {
                $db->table('settings')->where('id', (int)$exists['id'])->update([
                    'setting_value' => $val,
                    'updated_at'    => date('Y-m-d H:i:s'),
                ]);
            } else {
                $db->table('settings')->insert([
                    'setting_key'   => $key,
                    'setting_value' => $val,
                    'updated_at'    => date('Y-m-d H:i:s'),
                ]);
            }
        }
        return redirect()->to('/admin/settings')->with('success', 'Pengaturan LopiShop & Integrasi Maijek berhasil disimpan.');
    }

    public function testCloudChat()
    {
        if ($r = $this->guard()) return $r;
        $phone = trim((string)$this->request->getPost('test_phone'));
        if ($phone === '') {
            return redirect()->to('/admin/settings')->with('error', 'Isi nomor WhatsApp tujuan untuk tes.');
        }
        $res = (new \App\Libraries\CloudChatService())->sendText(
            $phone,
            "✅ *Tes Notifikasi CloudChat LopiShop*\nKoneksi WhatsApp otomatis berhasil terhubung dari " . base_url('/'),
            true
        );
        return redirect()->to('/admin/settings')->with($res['ok'] ? 'success' : 'error', $res['message']);
    }
}
