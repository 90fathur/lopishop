<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Config\Database;

class Auth extends BaseController
{
    public function login()
    {
        if (session()->get('lopi_admin_logged')) {
            return redirect()->to('/admin');
        }
        return view('admin/login', ['title' => 'Login Admin | LopiShop']);
    }

    public function attempt()
    {
        $email = trim((string)$this->request->getPost('email'));
        $password = (string)$this->request->getPost('password');
        $db = Database::connect();

        $user = $db->table('users')
            ->where('email', $email)
            ->whereIn('role', ['admin', 'seller'])
            ->where('status', 'active')
            ->get()
            ->getRowArray();

        if (!$user || !password_verify($password, (string)$user['password'])) {
            return redirect()->back()->with('error', 'Email atau kata sandi salah.');
        }

        $zoneName = 'Semua Wilayah';
        $zoneId = !empty($user['zone_id']) ? (int)$user['zone_id'] : null;
        if ($zoneId !== null) {
            $zone = $db->table('zones')->where('id', $zoneId)->get()->getRowArray();
            $zoneName = $zone ? (string)$zone['name'] : ('Wilayah #' . $zoneId);
        }

        session()->set([
            'lopi_admin_logged'    => true,
            'lopi_admin_id'        => (int)$user['id'],
            'lopi_admin_name'      => (string)$user['name'],
            'lopi_admin_role'      => (string)$user['role'],
            'lopi_admin_zone_id'   => $zoneId,
            'lopi_admin_zone_name' => $zoneName,
        ]);
        return redirect()->to('/admin');
    }

    public function logout()
    {
        session()->remove(['lopi_admin_logged', 'lopi_admin_id', 'lopi_admin_name', 'lopi_admin_role', 'lopi_admin_zone_id', 'lopi_admin_zone_name']);
        return redirect()->to('/admin/login');
    }
}
