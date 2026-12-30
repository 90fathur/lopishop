<?php

namespace App\Controllers;

use Config\Database;

class Chat extends BaseController
{
    private function currentUserId(): int
    {
        return (int)(session()->get('lopi_user_id') ?? 0);
    }

    public function conversations()
    {
        $userId = $this->currentUserId();
        if ($userId <= 0) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false, 'need_login' => true, 'message' => 'Silakan masuk dengan Google terlebih dahulu.']);
        }

        $db = Database::connect();
        $rows = $db->table('conversations c')
            ->select('c.*, s.name as store_name, s.city as store_city, p.name as product_name')
            ->select("(SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.sender_role != 'customer' AND m.is_read = 0) as unread_count", false)
            ->join('stores s', 's.id = c.store_id', 'left')
            ->join('products p', 'p.id = c.product_id', 'left')
            ->where('c.user_id', $userId)
            ->orderBy('c.last_message_at', 'DESC')
            ->orderBy('c.id', 'DESC')
            ->get()
            ->getResultArray();

        $stores = $db->table('stores')->select('id, name, city')->where('is_active', 1)->get()->getResultArray();

        return $this->response->setJSON([
            'ok'            => true,
            'conversations' => $rows,
            'stores'        => $stores,
        ]);
    }

    public function start()
    {
        $userId = $this->currentUserId();
        if ($userId <= 0) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false, 'need_login' => true, 'message' => 'Silakan masuk dengan Google untuk mulai chat penjual.']);
        }

        $storeId = (int)($this->request->getPost('store_id') ?? 0);
        $productId = (int)($this->request->getPost('product_id') ?? 0);

        $db = Database::connect();
        if ($storeId <= 0) {
            $firstStore = $db->table('stores')->where('is_active', 1)->get()->getRowArray();
            $storeId = (int)($firstStore['id'] ?? 0);
        }
        $store = $db->table('stores')->where('id', $storeId)->get()->getRowArray();
        if (!$store) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Toko tidak ditemukan.']);
        }

        $conv = $db->table('conversations')
            ->where('user_id', $userId)
            ->where('store_id', $storeId)
            ->get()
            ->getRowArray();

        $now = date('Y-m-d H:i:s');
        if (!$conv) {
            $db->table('conversations')->insert([
                'user_id'         => $userId,
                'store_id'        => $storeId,
                'product_id'      => $productId > 0 ? $productId : null,
                'last_message'    => 'Obrolan dimulai',
                'last_message_at' => $now,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
            $convId = (int)$db->insertID();
        } else {
            $convId = (int)$conv['id'];
            if ($productId > 0) {
                $db->table('conversations')->where('id', $convId)->update([
                    'product_id' => $productId,
                    'updated_at' => $now,
                ]);
            }
        }

        return $this->response->setJSON([
            'ok'              => true,
            'conversation_id' => $convId,
            'store_name'      => $store['name'],
        ]);
    }

    public function messages(int $conversationId)
    {
        $userId = $this->currentUserId();
        if ($userId <= 0) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false, 'need_login' => true]);
        }

        $db = Database::connect();
        $conv = $db->table('conversations c')
            ->select('c.*, s.name as store_name, s.city as store_city, p.name as product_name, p.price as product_price, p.slug as product_slug')
            ->join('stores s', 's.id = c.store_id', 'left')
            ->join('products p', 'p.id = c.product_id', 'left')
            ->where('c.id', $conversationId)
            ->where('c.user_id', $userId)
            ->get()
            ->getRowArray();

        if (!$conv) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Percakapan tidak ditemukan.']);
        }

        $db->table('messages')
            ->where('conversation_id', $conversationId)
            ->where('sender_role !=', 'customer')
            ->where('is_read', 0)
            ->update(['is_read' => 1]);

        $messages = $db->table('messages')
            ->where('conversation_id', $conversationId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        return $this->response->setJSON([
            'ok'           => true,
            'conversation' => $conv,
            'messages'     => $messages,
        ]);
    }

    public function send()
    {
        $userId = $this->currentUserId();
        if ($userId <= 0) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false, 'need_login' => true, 'message' => 'Silakan masuk dengan Google dulu.']);
        }

        $convId = (int)($this->request->getPost('conversation_id') ?? 0);
        $body = trim((string)($this->request->getPost('body') ?? ''));
        if ($convId <= 0 || $body === '') {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'message' => 'Pesan tidak boleh kosong.']);
        }

        $db = Database::connect();
        $conv = $db->table('conversations')
            ->where('id', $convId)
            ->where('user_id', $userId)
            ->get()
            ->getRowArray();
        if (!$conv) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Percakapan tidak ditemukan.']);
        }

        $now = date('Y-m-d H:i:s');
        $db->table('messages')->insert([
            'conversation_id' => $convId,
            'sender_id'       => $userId,
            'sender_role'     => 'customer',
            'body'            => mb_substr($body, 0, 1500),
            'is_read'         => 0,
            'created_at'      => $now,
        ]);
        $msgId = (int)$db->insertID();

        $db->table('conversations')->where('id', $convId)->update([
            'last_message'    => mb_substr($body, 0, 200),
            'last_message_at' => $now,
            'updated_at'      => $now,
        ]);

        return $this->response->setJSON([
            'ok'      => true,
            'message' => [
                'id'          => $msgId,
                'sender_role' => 'customer',
                'body'        => mb_substr($body, 0, 1500),
                'created_at'  => $now,
            ],
        ]);
    }
}
