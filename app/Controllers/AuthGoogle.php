<?php

namespace App\Controllers;

use Config\Database;

class AuthGoogle extends BaseController
{
    private function getGoogleConfig(): array
    {
        $db = Database::connect();
        $rows = $db->table('settings')
            ->whereIn('setting_key', ['google_client_id', 'google_client_secret'])
            ->get()
            ->getResultArray();
        $map = [];
        foreach ($rows as $r) {
            $map[$r['setting_key']] = trim((string)$r['setting_value']);
        }

        $clientId = $map['google_client_id'] ?? '';
        $clientSecret = $map['google_client_secret'] ?? '';

        if ($clientId === '') {
            $clientId = trim((string)(env('GOOGLE_CLIENT_ID') ?? ''));
        }
        if ($clientSecret === '') {
            $clientSecret = trim((string)(env('GOOGLE_CLIENT_SECRET') ?? ''));
        }

        return [
            'client_id'     => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri'  => base_url('auth/google/callback'),
        ];
    }

    public function login()
    {
        if (session()->get('lopi_user_id')) {
            return redirect()->to('/');
        }
        $cfg = $this->getGoogleConfig();
        return view('auth/login', [
            'title'       => 'Masuk dengan Google | LopiShop',
            'googleReady' => $cfg['client_id'] !== '' && $cfg['client_secret'] !== '',
            'clientId'    => $cfg['client_id'],
            'redirectUri' => $cfg['redirect_uri'],
        ]);
    }

    public function redirect()
    {
        $cfg = $this->getGoogleConfig();
        if ($cfg['client_id'] === '' || $cfg['client_secret'] === '') {
            return redirect()->to('/auth/login')->with('error', 'Login Google belum dikonfigurasi oleh Admin. Silakan isi Google Client ID & Secret di Admin → Pengaturan.');
        }

        $state = bin2hex(random_bytes(16));
        session()->set('lopi_google_state', $state);

        $params = [
            'client_id'     => $cfg['client_id'],
            'redirect_uri'  => $cfg['redirect_uri'],
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'access_type'   => 'online',
            'prompt'        => 'select_account',
            'state'         => $state,
        ];

        return redirect()->to('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params));
    }

    public function callback()
    {
        $error = (string)($this->request->getGet('error') ?? '');
        if ($error !== '') {
            return redirect()->to('/auth/login')->with('error', 'Login Google dibatalkan.');
        }

        $state = (string)($this->request->getGet('state') ?? '');
        $savedState = (string)(session()->get('lopi_google_state') ?? '');
        session()->remove('lopi_google_state');

        if ($state === '' || $savedState === '' || !hash_equals($savedState, $state)) {
            return redirect()->to('/auth/login')->with('error', 'Sesi login Google tidak valid. Silakan coba lagi.');
        }

        $code = (string)($this->request->getGet('code') ?? '');
        if ($code === '') {
            return redirect()->to('/auth/login')->with('error', 'Kode otorisasi Google tidak ditemukan.');
        }

        $cfg = $this->getGoogleConfig();
        $client = \Config\Services::curlrequest(['timeout' => 15, 'http_errors' => false]);

        $tokenResp = $client->post('https://oauth2.googleapis.com/token', [
            'form_params' => [
                'code'          => $code,
                'client_id'     => $cfg['client_id'],
                'client_secret' => $cfg['client_secret'],
                'redirect_uri'  => $cfg['redirect_uri'],
                'grant_type'    => 'authorization_code',
            ],
        ]);
        $tokenData = json_decode((string)$tokenResp->getBody(), true) ?? [];
        $accessToken = (string)($tokenData['access_token'] ?? '');

        if ($accessToken === '') {
            return redirect()->to('/auth/login')->with('error', 'Gagal menukar token Google. Periksa Client ID, Secret, & Redirect URI.');
        }

        $userResp = $client->get('https://www.googleapis.com/oauth2/v3/userinfo', [
            'headers' => ['Authorization' => 'Bearer ' . $accessToken],
        ]);
        $profile = json_decode((string)$userResp->getBody(), true) ?? [];

        $googleId = (string)($profile['sub'] ?? '');
        $email    = strtolower(trim((string)($profile['email'] ?? '')));
        $name     = trim((string)($profile['name'] ?? ($email !== '' ? explode('@', $email)[0] : 'Pembeli LopiShop')));
        $avatar   = trim((string)($profile['picture'] ?? ''));

        if ($googleId === '' || $email === '') {
            return redirect()->to('/auth/login')->with('error', 'Profil Google tidak lengkap.');
        }

        $this->upsertAndLogin($googleId, $email, $name, $avatar);

        return redirect()->to('/')->with('success', 'Selamat datang, ' . $name . '! Berhasil masuk dengan akun Google.');
    }

    public function credential()
    {
        $cfg = $this->getGoogleConfig();
        $idToken = trim((string)($this->request->getPost('credential') ?? ''));
        if ($idToken === '' || $cfg['client_id'] === '') {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'message' => 'Token Google tidak valid.']);
        }

        $client = \Config\Services::curlrequest(['timeout' => 15, 'http_errors' => false]);
        $resp = $client->get('https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($idToken));
        $payload = json_decode((string)$resp->getBody(), true) ?? [];

        if (($payload['aud'] ?? '') !== $cfg['client_id'] || empty($payload['sub']) || empty($payload['email'])) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false, 'message' => 'Verifikasi akun Google gagal.']);
        }

        $this->upsertAndLogin(
            (string)$payload['sub'],
            strtolower(trim((string)$payload['email'])),
            trim((string)($payload['name'] ?? explode('@', (string)$payload['email'])[0])),
            trim((string)($payload['picture'] ?? ''))
        );

        return $this->response->setJSON(['ok' => true, 'redirect' => base_url('/')]);
    }

    private function upsertAndLogin(string $googleId, string $email, string $name, string $avatar): void
    {
        $db = Database::connect();
        $now = date('Y-m-d H:i:s');

        $user = $db->table('users')
            ->groupStart()
                ->where('google_id', $googleId)
                ->orWhere('email', $email)
            ->groupEnd()
            ->get()
            ->getRowArray();

        if ($user) {
            $userId = (int)$user['id'];
            $db->table('users')->where('id', $userId)->update([
                'google_id'     => $googleId,
                'name'          => $name ?: $user['name'],
                'avatar_url'    => $avatar ?: ($user['avatar_url'] ?? null),
                'auth_provider' => 'google',
                'updated_at'    => $now,
            ]);
            $role = (string)$user['role'];
        } else {
            $db->table('users')->insert([
                'name'          => $name,
                'email'         => $email,
                'google_id'     => $googleId,
                'avatar_url'    => $avatar ?: null,
                'password'      => password_hash(bin2hex(random_bytes(20)), PASSWORD_DEFAULT),
                'role'          => 'customer',
                'auth_provider' => 'google',
                'status'        => 'active',
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $userId = (int)$db->insertID();
            $role = 'customer';
        }

        session()->set([
            'lopi_user_id'     => $userId,
            'lopi_user_name'   => $name,
            'lopi_user_email'  => $email,
            'lopi_user_avatar' => $avatar,
            'lopi_user_role'   => $role,
        ]);
    }

    public function logout()
    {
        session()->remove(['lopi_user_id', 'lopi_user_name', 'lopi_user_email', 'lopi_user_avatar', 'lopi_user_role']);
        return redirect()->to('/')->with('success', 'Anda sudah keluar dari akun LopiShop.');
    }
}
