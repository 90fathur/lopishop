<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\WalletService;
use Config\Database;

class Finance extends BaseController
{
    private function guard()
    {
        if (!session()->get('lopi_admin_logged')) {
            return redirect()->to('/admin/login');
        }
        return null;
    }

    private function isSeller(): bool
    {
        return (string)(session()->get('lopi_admin_role') ?? '') === 'seller';
    }

    private function adminZoneId(): ?int
    {
        $z = session()->get('lopi_admin_zone_id');
        return ($z !== null && (int)$z > 0) ? (int)$z : null;
    }

    private function sellerStores(): array
    {
        $uid = (int)(session()->get('lopi_admin_id') ?? 0);
        if ($uid <= 0) return [];
        return Database::connect()->table('stores')->where('owner_user_id', $uid)->get()->getResultArray();
    }

    public function index()
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $isSeller = $this->isSeller();
        $cfg = WalletService::getCommissionConfig();

        if ($isSeller) {
            $stores = $this->sellerStores();
            $sIds = array_map('intval', array_column($stores, 'id'));
            $withdrawals = empty($sIds) ? [] : $db->table('withdrawals w')
                ->select('w.*, s.name as store_name')
                ->join('stores s', 's.id = w.store_id', 'left')
                ->whereIn('w.store_id', $sIds)
                ->orderBy('w.id', 'DESC')
                ->get()->getResultArray();
            $logs = empty($sIds) ? [] : $db->table('store_wallet_logs l')
                ->select('l.*, s.name as store_name')
                ->join('stores s', 's.id = l.store_id', 'left')
                ->whereIn('l.store_id', $sIds)
                ->orderBy('l.id', 'DESC')
                ->limit(40)
                ->get()->getResultArray();
            $totalBalance = array_sum(array_map(static fn ($s) => (float)($s['balance'] ?? 0), $stores));
            $totalCommission = 0;
        } else {
            $stores = $db->table('stores')->orderBy('balance', 'DESC')->get()->getResultArray();
            $withdrawals = $db->table('withdrawals w')
                ->select('w.*, s.name as store_name, u.name as requester_name')
                ->join('stores s', 's.id = w.store_id', 'left')
                ->join('users u', 'u.id = w.user_id', 'left')
                ->orderBy("CASE WHEN w.status = 'pending' THEN 0 ELSE 1 END", 'ASC', false)
                ->orderBy('w.id', 'DESC')
                ->get()->getResultArray();
            $logs = $db->table('store_wallet_logs l')
                ->select('l.*, s.name as store_name')
                ->join('stores s', 's.id = l.store_id', 'left')
                ->orderBy('l.id', 'DESC')
                ->limit(40)
                ->get()->getResultArray();
            $totalBalance = array_sum(array_map(static fn ($s) => (float)($s['balance'] ?? 0), $stores));
            $commRow = $db->table('orders')->selectSum('platform_fee_amount', 'fee')->get()->getRowArray();
            $totalCommission = (float)($commRow['fee'] ?? 0);
        }

        return view('admin/finance', [
            'title'           => $isSeller ? 'Saldo & Pencairan | LopiShop' : 'Keuangan & Withdraw | LopiShop Admin',
            'pageHeading'     => $isSeller ? 'Saldo Toko & Tarik Dana' : 'Keuangan, Komisi & Pencairan Dana',
            'isSeller'        => $isSeller,
            'stores'          => $stores,
            'withdrawals'     => $withdrawals,
            'logs'            => $logs,
            'cfg'             => $cfg,
            'totalBalance'    => $totalBalance,
            'totalCommission' => $totalCommission,
        ]);
    }

    public function requestWithdraw()
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $cfg = WalletService::getCommissionConfig();

        $storeId = (int)$this->request->getPost('store_id');
        $amount = (float)$this->request->getPost('amount');
        $bankName = trim((string)$this->request->getPost('bank_name'));
        $accountNumber = trim((string)$this->request->getPost('account_number'));
        $accountHolder = trim((string)$this->request->getPost('account_holder'));

        if ($storeId <= 0 || $bankName === '' || $accountNumber === '' || $accountHolder === '') {
            return redirect()->to('/admin/finance')->with('error', 'Semua kolom rekening tujuan wajib diisi.');
        }
        if ($amount < $cfg['min_withdraw']) {
            return redirect()->to('/admin/finance')->with('error', 'Minimal pencairan adalah Rp ' . number_format($cfg['min_withdraw'], 0, ',', '.'));
        }

        $store = $db->table('stores')->where('id', $storeId)->get()->getRowArray();
        if (!$store) {
            return redirect()->to('/admin/finance')->with('error', 'Toko tidak ditemukan.');
        }
        if ($this->isSeller() && (int)($store['owner_user_id'] ?? 0) !== (int)session()->get('lopi_admin_id')) {
            return redirect()->to('/admin/finance')->with('error', 'Anda hanya bisa menarik saldo toko Anda sendiri.');
        }
        if ((float)$store['balance'] < $amount) {
            return redirect()->to('/admin/finance')->with('error', 'Saldo toko tidak mencukupi.');
        }

        $now = date('Y-m-d H:i:s');
        $newBalance = (float)$store['balance'] - $amount;

        $db->transStart();
        $db->table('stores')->where('id', $storeId)->update(['balance' => $newBalance, 'updated_at' => $now]);
        $db->table('withdrawals')->insert([
            'store_id'       => $storeId,
            'user_id'        => (int)session()->get('lopi_admin_id'),
            'amount'         => $amount,
            'bank_name'      => $bankName,
            'account_number' => $accountNumber,
            'account_holder' => $accountHolder,
            'status'         => 'pending',
            'created_at'     => $now,
        ]);
        $db->table('store_wallet_logs')->insert([
            'store_id'      => $storeId,
            'type'          => 'debit',
            'amount'        => $amount,
            'balance_after' => $newBalance,
            'note'          => "Pengajuan pencairan ke {$bankName} - {$accountNumber}",
            'created_at'    => $now,
        ]);
        $db->transComplete();

        return redirect()->to('/admin/finance')->with('success', 'Pengajuan pencairan dana berhasil dikirim. Menunggu proses Admin.');
    }

    public function reviewWithdraw(int $id)
    {
        if ($r = $this->guard()) return $r;
        if ($this->isSeller()) {
            return redirect()->to('/admin/finance')->with('error', 'Hanya Admin yang dapat memproses pencairan.');
        }

        $db = Database::connect();
        $w = $db->table('withdrawals')->where('id', $id)->get()->getRowArray();
        if (!$w || $w['status'] !== 'pending') {
            return redirect()->to('/admin/finance')->with('error', 'Pengajuan tidak valid atau sudah diproses.');
        }

        $decision = (string)$this->request->getPost('decision');
        $note = trim((string)$this->request->getPost('admin_note'));
        $now = date('Y-m-d H:i:s');
        $adminId = (int)session()->get('lopi_admin_id');

        if ($decision === 'approve') {
            $db->table('withdrawals')->where('id', $id)->update([
                'status'       => 'approved',
                'admin_note'   => $note ?: 'Sudah ditransfer',
                'processed_by' => $adminId,
                'processed_at' => $now,
            ]);
            return redirect()->to('/admin/finance')->with('success', 'Pencairan dana ditandai DISETUJUI / SUDAH TRANSFER.');
        }

        // Reject -> refund balance
        $store = $db->table('stores')->where('id', (int)$w['store_id'])->get()->getRowArray();
        $refundBal = (float)($store['balance'] ?? 0) + (float)$w['amount'];
        $db->transStart();
        $db->table('stores')->where('id', (int)$w['store_id'])->update(['balance' => $refundBal, 'updated_at' => $now]);
        $db->table('withdrawals')->where('id', $id)->update([
            'status'       => 'rejected',
            'admin_note'   => $note ?: 'Ditolak Admin, saldo dikembalikan',
            'processed_by' => $adminId,
            'processed_at' => $now,
        ]);
        $db->table('store_wallet_logs')->insert([
            'store_id'      => (int)$w['store_id'],
            'type'          => 'credit',
            'amount'        => (float)$w['amount'],
            'balance_after' => $refundBal,
            'note'          => 'Pengembalian saldo: pengajuan withdraw #' . $id . ' ditolak',
            'created_at'    => $now,
        ]);
        $db->transComplete();

        return redirect()->to('/admin/finance')->with('success', 'Pencairan ditolak dan saldo telah dikembalikan ke toko.');
    }

    public function saveCommission()
    {
        if ($r = $this->guard()) return $r;
        if ($this->isSeller()) {
            return redirect()->to('/admin/finance')->with('error', 'Hanya Admin yang dapat mengubah komisi.');
        }

        $db = Database::connect();
        $pairs = [
            'platform_commission_type'  => $this->request->getPost('platform_commission_type') === 'fixed' ? 'fixed' : 'percent',
            'platform_commission_value' => (string)max(0, (float)$this->request->getPost('platform_commission_value')),
            'min_withdraw_amount'       => (string)max(1000, (float)$this->request->getPost('min_withdraw_amount')),
        ];
        $now = date('Y-m-d H:i:s');
        foreach ($pairs as $k => $v) {
            $ex = $db->table('settings')->where('setting_key', $k)->get()->getRowArray();
            if ($ex) {
                $db->table('settings')->where('id', (int)$ex['id'])->update(['setting_value' => $v, 'updated_at' => $now]);
            } else {
                $db->table('settings')->insert(['setting_key' => $k, 'setting_value' => $v, 'updated_at' => $now]);
            }
        }
        return redirect()->to('/admin/finance')->with('success', 'Pengaturan komisi platform berhasil disimpan.');
    }

    // ==================== LAPORAN PENJUALAN & CSV ====================
    private function buildReportRows(string $from, string $to, ?int $zoneId): array
    {
        $db = Database::connect();
        $b = $db->table('orders o')
            ->select('o.*, s.name as store_name, z.name as zone_name')
            ->join('stores s', 's.id = o.store_id', 'left')
            ->join('zones z', 'z.id = s.zone_id', 'left')
            ->where('DATE(o.created_at) >=', $from)
            ->where('DATE(o.created_at) <=', $to);

        if ($zoneId !== null && $zoneId > 0) {
            $b->where('s.zone_id', $zoneId);
        }
        return $b->orderBy('o.id', 'DESC')->get()->getResultArray();
    }

    public function reports()
    {
        if ($r = $this->guard()) return $r;
        if ($this->isSeller()) {
            return redirect()->to('/admin/finance');
        }
        $from = trim((string)($this->request->getGet('from') ?: date('Y-m-01')));
        $to = trim((string)($this->request->getGet('to') ?: date('Y-m-d')));
        $myZone = $this->adminZoneId();
        $zoneFilter = $myZone ?? ((int)($this->request->getGet('zone_id') ?? 0) ?: null);

        $rows = $this->buildReportRows($from, $to, $zoneFilter);
        $summary = [
            'count'      => count($rows),
            'gross'      => array_sum(array_map(static fn ($r) => (float)$r['total_amount'], $rows)),
            'commission' => array_sum(array_map(static fn ($r) => (float)($r['platform_fee_amount'] ?? 0), $rows)),
            'seller_net' => array_sum(array_map(static fn ($r) => (float)($r['seller_net_amount'] ?? 0), $rows)),
        ];
        $zones = Database::connect()->table('zones')->orderBy('name', 'ASC')->get()->getResultArray();

        return view('admin/reports', [
            'title'       => 'Laporan Penjualan | LopiShop Admin',
            'pageHeading' => 'Laporan Penjualan & Export CSV',
            'rows'        => $rows,
            'summary'     => $summary,
            'from'        => $from,
            'to'          => $to,
            'zones'       => $zones,
            'myZone'      => $myZone,
            'zoneFilter'  => $zoneFilter,
        ]);
    }

    public function exportCsv()
    {
        if ($r = $this->guard()) return $r;
        if ($this->isSeller()) {
            return redirect()->to('/admin/finance');
        }
        $from = trim((string)($this->request->getGet('from') ?: date('Y-m-01')));
        $to = trim((string)($this->request->getGet('to') ?: date('Y-m-d')));
        $myZone = $this->adminZoneId();
        $zoneFilter = $myZone ?? ((int)($this->request->getGet('zone_id') ?? 0) ?: null);

        $rows = $this->buildReportRows($from, $to, $zoneFilter);
        $fp = fopen('php://temp', 'r+');
        fputcsv($fp, ['Invoice', 'Tanggal', 'Wilayah', 'Toko', 'Penerima', 'Kurir', 'Pembayaran', 'Status', 'Subtotal', 'Ongkir', 'Diskon', 'Total', 'Komisi Platform', 'Bersih Seller']);
        foreach ($rows as $o) {
            fputcsv($fp, [
                $o['invoice_no'], $o['created_at'], $o['zone_name'] ?? '-', $o['store_name'] ?? '-',
                $o['recipient_name'], $o['courier_name'], $o['payment_method'], $o['order_status'],
                $o['subtotal'], $o['shipping_fee'], $o['discount_amount'] ?? 0, $o['total_amount'],
                $o['platform_fee_amount'] ?? 0, $o['seller_net_amount'] ?? 0,
            ]);
        }
        rewind($fp);
        $csv = stream_get_contents($fp);
        fclose($fp);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="laporan-lopishop-' . $from . '-sd-' . $to . '.csv"')
            ->setBody("\xEF\xBB\xBF" . $csv);
    }
}
