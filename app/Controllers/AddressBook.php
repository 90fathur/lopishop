<?php

namespace App\Controllers;

use Config\Database;

class AddressBook extends BaseController
{
    public function save()
    {
        $userId = (int)(session()->get('lopi_user_id') ?? 0);
        if ($userId <= 0) {
            return $this->response->setStatusCode(401)->setJSON([
                'ok' => false, 'need_login' => true, 'message' => 'Silakan masuk dengan Google untuk menyimpan alamat.',
            ]);
        }

        $label   = trim((string)($this->request->getPost('label') ?: 'Rumah'));
        $name    = trim((string)($this->request->getPost('recipient_name') ?? ''));
        $phone   = trim((string)($this->request->getPost('recipient_phone') ?? ''));
        $city    = trim((string)($this->request->getPost('shipping_city') ?: 'Polewali Mandar'));
        $address = trim((string)($this->request->getPost('shipping_address') ?? ''));
        $lat     = (float)($this->request->getPost('shipping_lat') ?? 0);
        $lng     = (float)($this->request->getPost('shipping_lng') ?? 0);

        if ($name === '' || $phone === '' || $address === '') {
            return $this->response->setStatusCode(400)->setJSON([
                'ok' => false, 'message' => 'Nama penerima, No. HP, dan alamat wajib diisi.',
            ]);
        }

        $db = Database::connect();
        $isFirst = ((int)$db->table('user_addresses')->where('user_id', $userId)->countAllResults()) === 0;
        $now = date('Y-m-d H:i:s');

        $db->table('user_addresses')->insert([
            'user_id'          => $userId,
            'label'            => mb_substr($label, 0, 60),
            'recipient_name'   => mb_substr($name, 0, 120),
            'recipient_phone'  => mb_substr($phone, 0, 30),
            'shipping_city'    => mb_substr($city, 0, 100),
            'shipping_address' => $address,
            'shipping_lat'     => $lat != 0.0 ? $lat : null,
            'shipping_lng'     => $lng != 0.0 ? $lng : null,
            'is_default'       => $isFirst ? 1 : 0,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);

        $newId = (int)$db->insertID();
        $row = $db->table('user_addresses')->where('id', $newId)->get()->getRowArray();

        return $this->response->setJSON([
            'ok'      => true,
            'message' => "Alamat '{$label}' berhasil disimpan!",
            'address' => $row,
        ]);
    }

    public function delete(int $id)
    {
        $userId = (int)(session()->get('lopi_user_id') ?? 0);
        if ($userId <= 0) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false]);
        }
        $db = Database::connect();
        $db->table('user_addresses')->where('id', $id)->where('user_id', $userId)->delete();
        return $this->response->setJSON(['ok' => true]);
    }
}
