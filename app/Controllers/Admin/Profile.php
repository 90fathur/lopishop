<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Config\Database;

class Profile extends BaseController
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
        $uid = (int)session()->get('lopi_admin_id');
        $user = Database::connect()->table('users')
            ->select('id, name, email, phone, role, zone_id')
            ->where('id', $uid)
            ->get()
            ->getRowArray();

        return view('admin/profile', [
            'title'       => 'Profil & Ganti Password | LopiShop',
            'pageHeading' => 'Profil & Ganti Password',
            'user'        => $user,
        ]);
    }

    public function updateProfile()
    {
        if ($r = $this->guard()) return $r;
        $uid = (int)session()->get('lopi_admin_id');
        $name = trim((string)$this->request->getPost('name'));
        $phone = trim((string)$this->request->getPost('phone'));
        $email = strtolower(trim((string)$this->request->getPost('email')));

        if ($name === '' || $email === '') {
            return redirect()->to('/admin/profile')->with('error', 'Nama dan email wajib diisi.');
        }

        $db = Database::connect();
        $dup = $db->table('users')->where('email', $email)->where('id !=', $uid)->countAllResults();
        if ($dup > 0) {
            return redirect()->to('/admin/profile')->with('error', 'Email sudah digunakan akun lain.');
        }

        $db->table('users')->where('id', $uid)->update([
            'name'       => $name,
            'email'      => $email,
            'phone'      => $phone,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        session()->set('lopi_admin_name', $name);

        return redirect()->to('/admin/profile')->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword()
    {
        if ($r = $this->guard()) return $r;
        $uid = (int)session()->get('lopi_admin_id');
        $current = (string)$this->request->getPost('current_password');
        $new = (string)$this->request->getPost('new_password');
        $confirm = (string)$this->request->getPost('confirm_password');

        if (strlen($new) < 6) {
            return redirect()->to('/admin/profile')->with('error', 'Password baru minimal 6 karakter.');
        }
        if ($new !== $confirm) {
            return redirect()->to('/admin/profile')->with('error', 'Konfirmasi password baru tidak sama.');
        }

        $db = Database::connect();
        $user = $db->table('users')->where('id', $uid)->get()->getRowArray();
        if (!$user || !password_verify($current, (string)$user['password'])) {
            return redirect()->to('/admin/profile')->with('error', 'Password lama salah.');
        }

        $db->table('users')->where('id', $uid)->update([
            'password'   => password_hash($new, PASSWORD_DEFAULT),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        return redirect()->to('/admin/profile')->with('success', 'Password berhasil diganti! Gunakan password baru saat login berikutnya.');
    }
}
