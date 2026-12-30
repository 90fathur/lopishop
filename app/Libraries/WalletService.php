<?php

namespace App\Libraries;

use Config\Database;

class WalletService
{
    public static function getCommissionConfig(): array
    {
        $type = 'percent';
        $val = 3.0;
        $minWithdraw = 20000.0;
        try {
            $db = Database::connect();
            if ($db->tableExists('settings')) {
                $rows = $db->table('settings')
                    ->whereIn('setting_key', ['platform_commission_type', 'platform_commission_value', 'min_withdraw_amount'])
                    ->get()
                    ->getResultArray();
                foreach ($rows as $r) {
                    if ($r['setting_key'] === 'platform_commission_type') $type = trim((string)$r['setting_value']) === 'fixed' ? 'fixed' : 'percent';
                    if ($r['setting_key'] === 'platform_commission_value') $val = max(0, (float)$r['setting_value']);
                    if ($r['setting_key'] === 'min_withdraw_amount') $minWithdraw = max(1000, (float)$r['setting_value']);
                }
            }
        } catch (\Throwable $e) {
        }
        return [
            'type'         => $type,
            'value'        => $val,
            'min_withdraw' => $minWithdraw,
        ];
    }

    /**
     * Settle dana bersih pesanan selesai ke saldo toko (idempoten).
     */
    public static function creditOrderToSeller(int $orderId): bool
    {
        $db = Database::connect();
        if (!$db->tableExists('store_wallet_logs')) {
            return false;
        }
        $order = $db->table('orders')->where('id', $orderId)->get()->getRowArray();
        if (!$order || !empty($order['settled_to_wallet']) || ($order['order_status'] ?? '') !== 'completed') {
            return false;
        }

        $storeId = (int)$order['store_id'];
        $store = $db->table('stores')->where('id', $storeId)->get()->getRowArray();
        if (!$store) {
            return false;
        }

        $base = max(0, (float)$order['subtotal'] - (float)($order['discount_amount'] ?? 0));
        $cfg = self::getCommissionConfig();
        $fee = $cfg['type'] === 'fixed'
            ? min($base, $cfg['value'])
            : round($base * ($cfg['value'] / 100));
        $net = max(0, $base - $fee);
        $newBalance = (float)($store['balance'] ?? 0) + $net;
        $now = date('Y-m-d H:i:s');

        $db->transStart();
        $db->table('orders')->where('id', $orderId)->update([
            'platform_fee_amount' => $fee,
            'seller_net_amount'   => $net,
            'settled_to_wallet'   => 1,
            'updated_at'          => $now,
        ]);
        $db->table('stores')->where('id', $storeId)->update([
            'balance'    => $newBalance,
            'updated_at' => $now,
        ]);
        $db->table('store_wallet_logs')->insert([
            'store_id'      => $storeId,
            'order_id'      => $orderId,
            'type'          => 'credit',
            'amount'        => $net,
            'balance_after' => $newBalance,
            'note'          => "Hasil penjualan {$order['invoice_no']} (komisi platform Rp " . number_format($fee, 0, ',', '.') . ')',
            'created_at'    => $now,
        ]);
        $db->transComplete();

        return $db->transStatus();
    }
}
