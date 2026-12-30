<?php

namespace App\Controllers;

use Config\Database;

class SellerRegister extends BaseController
{
    public function index()
    {
        $db = Database::connect();
        $zones = $db->table('zones')->where('is_active', 1)->orderBy('name', 'ASC')->get()->getResultArray();
        $cart = session()->get('lopi_cart') ?? [];

        return view('seller/register', [
            'title'     => 'Daftar Buka Toko | LopiShop',
            'zones'     => $zones,
            'cartCount' => array_sum(array_column($cart, 'qty')),
        ]);
    }

    public function submit()
    {
        $db = Database::connect();
        $storeName = trim((string)$this->request->getPost('store_name'));
        $ownerName = trim((string)$this->request->getPost('owner_name'));
        $email     = strtolower(trim((string)$this->request->getPost('email')));
        $phone     = trim((string)$this->request->getPost('phone'));
        $zoneId    = (int)$this->request->getPost('zone_id');
        $address   = trim((string)$this->request->getPost('address'));
        $password  = (string)($this->request->getPost('password') ?? '');

        if ($storeName === '' || $ownerName === '' || $phone === '' || $zoneId <= 0 || $address === '') {
            return redirect()->back()->withInput()->with('error', 'Semua kolom wajib termasuk Wilayah harus diisi.');
        }

        $zone = $db->table('zones')->where('id', $zoneId)->where('is_active', 1)->get()->getRowArray();
        if (!$zone) {
            return redirect()->back()->withInput()->with('error', 'Wilayah yang dipilih tidak valid.');
        }

        $loggedUserId = (int)(session()->get('lopi_user_id') ?? 0);
        $now = date('Y-m-d H:i:s');

        if ($loggedUserId > 0) {
            $ownerUserId = $loggedUserId;
        } else {
            if ($email === '' || strlen($password) < 6) {
                return redirect()->back()->withInput()->with('error', 'Email valid dan password minimal 6 karakter wajib diisi.');
            }
            $exists = $db->table('users')->where('email', $email)->get()->getRowArray();
            if ($exists) {
                return redirect()->back()->withInput()->with('error', 'Email sudah terdaftar. Silakan masuk dengan Google atau gunakan email lain.');
            }
            $db->table('users')->insert([
                'name'          => $ownerName,
                'email'         => $email,
                'phone'         => $phone,
                'password'      => password_hash($password, PASSWORD_DEFAULT),
                'role'          => 'seller',
                'zone_id'       => $zoneId,
                'auth_provider' => 'local',
                'status'        => 'active',
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $ownerUserId = (int)$db->insertID();
        }

        $slug = url_title($storeName, '-', true) . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
        $db->table('stores')->insert([
            'owner_user_id'   => $ownerUserId,
            'name'            => $storeName,
            'slug'            => $slug,
            'phone'           => $phone,
            'city'            => (string)$zone['name'],
            'zone_id'         => $zoneId,
            'address'         => $address,
            'is_active'       => 0,
            'status'          => 'pending',
            'approval_status' => 'pending',
            'is_verified'     => 0,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);

        // Notify regional admin (and central admin fallback) via CloudChat WA
        try {
            $cc = new \App\Libraries\CloudChatService();
            $msg = "🏪 *Pendaftaran Toko Baru LopiShop*\n"
                . "Toko: *{$storeName}*\nPemilik: {$ownerName}\nWilayah: *{$zone['name']}*\nWA: {$phone}\n"
                . "Segera review di: " . base_url('admin/stores?approval=pending');
            $regAdmins = $db->table('users')->where('role', 'admin')->where('zone_id', $zoneId)->where('phone !=', '')->get()->getResultArray();
            $sent = false;
            foreach ($regAdmins as $ra) {
                if (!empty($ra['phone'])) {
                    $cc->sendText((string)$ra['phone'], $msg);
                    $sent = true;
                }
            }
            if (!$sent && $cc->getAdminPhone() !== '') {
                $cc->sendText($cc->getAdminPhone(), $msg);
            }
        } catch (\Throwable $e) {}

        return redirect()->to('/daftar-toko')->with(
            'success',
            "Pendaftaran toko '{$storeName}' di wilayah {$zone['name']} berhasil dikirim! Mohon tunggu persetujuan (approval) dari Admin Wilayah {$zone['name']}."
        );
    }
}
