<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Config\Database;

class Broadcast extends BaseController
{
    public static function ensureTable($db): void
    {
        if (!$db->tableExists('broadcast_notifications')) {
            $db->query("CREATE TABLE `broadcast_notifications` (
                `id` INT NOT NULL AUTO_INCREMENT,
                `title` VARCHAR(140) NOT NULL,
                `message` TEXT NOT NULL,
                `badge` VARCHAR(40) NOT NULL DEFAULT 'Promo',
                `voucher_code` VARCHAR(40) NULL DEFAULT NULL,
                `target_zone_id` INT NULL DEFAULT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_by` INT NULL DEFAULT NULL,
                `created_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `idx_bn_active` (`is_active`, `id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    private function guard()
    {
        if (!session()->get('lopi_admin_logged')) {
            return redirect()->to('/admin/login');
        }
        if ((string)(session()->get('lopi_admin_role') ?? '') === 'seller') {
            return redirect()->to('/admin')->with('error', 'Menu Notif Promo hanya untuk Admin Pusat.');
        }
        return null;
    }

    public function index()
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        self::ensureTable($db);

        $rows = $db->table('broadcast_notifications bn')
            ->select('bn.*, z.name as zone_name')
            ->join('zones z', 'z.id = bn.target_zone_id', 'left')
            ->orderBy('bn.id', 'DESC')
            ->get()
            ->getResultArray();

        $zones = $db->tableExists('zones')
            ? $db->table('zones')->where('is_active', 1)->orderBy('name', 'ASC')->get()->getResultArray()
            : [];

        $vouchers = $db->tableExists('vouchers')
            ? $db->table('vouchers')->where('is_active', 1)->orderBy('id', 'DESC')->get()->getResultArray()
            : [];

        return view('admin/broadcast', [
            'title'      => 'Notifikasi Promo & Iklan In-App',
            'broadcasts' => $rows,
            'zones'      => $zones,
            'vouchers'   => $vouchers,
        ]);
    }

    public function send()
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        self::ensureTable($db);

        $title = trim((string)($this->request->getPost('title') ?? ''));
        $message = trim((string)($this->request->getPost('message') ?? ''));
        $badge = trim((string)($this->request->getPost('badge') ?? 'Promo'));
        $voucherCode = strtoupper(trim((string)($this->request->getPost('voucher_code') ?? '')));
        $targetZoneId = (int)($this->request->getPost('target_zone_id') ?? 0);

        if ($title === '' || $message === '') {
            return redirect()->to('/admin/broadcast')->with('error', 'Judul dan isi pesan iklan wajib diisi.');
        }

        $db->table('broadcast_notifications')->insert([
            'title'          => mb_substr($title, 0, 140),
            'message'        => mb_substr($message, 0, 1000),
            'badge'          => mb_substr($badge !== '' ? $badge : 'Promo', 0, 40),
            'voucher_code'   => $voucherCode !== '' ? mb_substr($voucherCode, 0, 40) : null,
            'target_zone_id' => $targetZoneId > 0 ? $targetZoneId : null,
            'is_active'      => 1,
            'created_by'     => (int)(session()->get('lopi_admin_id') ?? 0) ?: null,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
        $notifId = (int)$db->insertID();

        // Kirim Push Notification FCM (berbunyi walau APK ditutup/mati!)
        $pushNote = '';
        try {
            $fcm = new \App\Libraries\FcmService();
            if ($fcm->isConfigured()) {
                $topic = $targetZoneId > 0 ? ('lopishop_zone_' . $targetZoneId) : 'lopishop_promo';
                $pushBody = $voucherCode !== '' ? ($message . " (Kode: {$voucherCode})") : $message;
                $res = $fcm->sendToTopic($topic, $title, mb_substr($pushBody, 0, 240), [
                    'type'         => 'promo',
                    'notif_id'     => (string)$notifId,
                    'voucher_code' => $voucherCode,
                ]);
                $pushNote = !empty($res['ok'])
                    ? ' + Push Notification suara terkirim ke semua HP!'
                    : ' (Tersimpan di In-App; push gagal: ' . ($res['message'] ?? '') . ')';
            } else {
                $pushNote = ' (Tersimpan di In-App; upload firebase-adminsdk.json ke server agar HP berbunyi saat aplikasi mati.)';
            }
        } catch (\Throwable $e) {
            log_message('error', 'Broadcast FCM error: ' . $e->getMessage());
        }

        return redirect()->to('/admin/broadcast')->with('success', 'Iklan promo berhasil disimpan!' . $pushNote);
    }

    public function toggle(int $id)
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        self::ensureTable($db);
        $row = $db->table('broadcast_notifications')->where('id', $id)->get()->getRowArray();
        if ($row) {
            $newVal = ((int)$row['is_active'] === 1) ? 0 : 1;
            $db->table('broadcast_notifications')->where('id', $id)->update(['is_active' => $newVal]);
        }
        return redirect()->to('/admin/broadcast')->with('success', 'Status notifikasi diperbarui.');
    }

    public function delete(int $id)
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        self::ensureTable($db);
        $db->table('broadcast_notifications')->where('id', $id)->delete();
        return redirect()->to('/admin/broadcast')->with('success', 'Notifikasi promo dihapus.');
    }
}
