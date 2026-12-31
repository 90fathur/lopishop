<?php

namespace App\Controllers;

use App\Libraries\NotivgoPayment;
use Config\Database;

class Payment extends BaseController
{
    public function show(string $invoiceNo)
    {
        $db = Database::connect();
        $order = $db->table('orders')->where('invoice_no', $invoiceNo)->get()->getRowArray();
        if (!$order) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Pesanan tidak ditemukan.');
        }

        if ($order['payment_status'] === 'paid') {
            return redirect()->to('/track/' . $invoiceNo)->with('success', 'Pembayaran sudah lunas!');
        }

        $tx = $db->table('payment_transactions')
            ->where('invoice_no', $invoiceNo)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        $errorMsg = null;
        if (!$tx || ($tx['status'] === 'expired')) {
            $nv = new NotivgoPayment();
            $orderRef = $invoiceNo . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
            $res = $nv->generateQris($orderRef, (int)round((float)$order['total_amount']), 'LopiShop ' . $invoiceNo, 900);
            if (!empty($res['ok'])) {
                $now = date('Y-m-d H:i:s');
                $txData = [
                    'order_id'        => (int)$order['id'],
                    'invoice_no'      => $invoiceNo,
                    'gateway'         => 'notivgo',
                    'order_ref'       => $res['order_ref'],
                    'amount'          => (float)$order['total_amount'],
                    'qris_payload'    => $res['qris_payload'],
                    'qris_png_base64' => $res['qris_png_base64'],
                    'status'          => 'open',
                    'expires_at'      => $res['expires_at'],
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ];
                $db->table('payment_transactions')->insert($txData);
                $tx = $txData;
            } else {
                $errorMsg = $res['message'] ?? 'Gagal membuat QRIS NotivGo.';
            }
        }

        $cart = session()->get('lopi_cart') ?? [];
        return view('shop/pay_qris', [
            'title'     => 'Bayar QRIS ' . $invoiceNo . ' | LopiShop',
            'order'     => $order,
            'tx'        => $tx,
            'errorMsg'  => $errorMsg,
            'cartCount' => array_sum(array_column($cart, 'qty')),
        ]);
    }

    public function status(string $invoiceNo)
    {
        $db = Database::connect();
        $order = $db->table('orders')->where('invoice_no', $invoiceNo)->get()->getRowArray();
        if (!$order) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Order tidak ditemukan.']);
        }
        if ($order['payment_status'] === 'paid') {
            return $this->response->setJSON(['ok' => true, 'status' => 'paid', 'redirect' => base_url('track/' . $invoiceNo)]);
        }

        $tx = $db->table('payment_transactions')
            ->where('invoice_no', $invoiceNo)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        if (!$tx) {
            return $this->response->setJSON(['ok' => false, 'status' => 'missing']);
        }

        $nv = new NotivgoPayment();
        $res = $nv->checkStatus((string)$tx['order_ref']);
        $st = (string)($res['status'] ?? 'open');

        if ($st === 'paid') {
            $now = date('Y-m-d H:i:s');
            $db->table('payment_transactions')->where('id', (int)$tx['id'])->update([
                'status'     => 'paid',
                'paid_at'    => $res['paid_at'] ?? $now,
                'paid_via'   => $res['paid_via'] ?? 'QRIS NotivGo',
                'updated_at' => $now,
            ]);
            $db->table('orders')->where('id', (int)$order['id'])->update([
                'payment_status' => 'paid',
                'order_status'   => $order['order_status'] === 'pending' ? 'processing' : $order['order_status'],
                'updated_at'     => $now,
            ]);

            // Notify store seller & buyer via CloudChat WA
            try {
                $cc = new \App\Libraries\CloudChatService();
                $store = $db->table('stores')->where('id', (int)$order['store_id'])->get()->getRowArray();
                $amtFmt = 'Rp ' . number_format((float)$order['total_amount'], 0, ',', '.');
                if ($store && !empty($store['phone'])) {
                    $cc->sendText((string)$store['phone'], "💰 *QRIS Lunas — LopiShop!*\nInvoice: *{$order['invoice_no']}*\nTotal: *{$amtFmt}*\nSegera proses & kirim pesanan dari " . base_url('admin/orders'));
                }
                if (!empty($order['recipient_phone'])) {
                    $cc->sendText((string)$order['recipient_phone'], "✅ *Pembayaran LopiShop Diterima!*\nInvoice: *{$order['invoice_no']}* ({$amtFmt}) sudah LUNAS via QRIS NotivGo. Penjual akan segera memproses pesanan Anda.");
                }
            } catch (\Throwable $e) {}

            // Push Notification FCM bersuara ke HP pembeli
            try {
                if (!empty($order['user_id'])) {
                    $amtFmt = 'Rp ' . number_format((float)$order['total_amount'], 0, ',', '.');
                    (new \App\Libraries\FcmService())->sendToUser(
                        (int)$order['user_id'],
                        'Pembayaran Lunas! 🎉',
                        "Invoice {$order['invoice_no']} ({$amtFmt}) sudah diterima. Penjual segera memproses pesananmu.",
                        ['type' => 'order_paid', 'invoice_no' => (string)$order['invoice_no']]
                    );
                }
            } catch (\Throwable $e) {}

            return $this->response->setJSON(['ok' => true, 'status' => 'paid', 'redirect' => base_url('track/' . $invoiceNo)]);
        }

        if (in_array($st, ['expired', 'canceled'], true)) {
            $db->table('payment_transactions')->where('id', (int)$tx['id'])->update([
                'status'     => $st,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }

        return $this->response->setJSON(['ok' => true, 'status' => $st]);
    }
}
