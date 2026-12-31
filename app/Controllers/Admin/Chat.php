<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Config\Database;

class Chat extends BaseController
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
        $db = Database::connect();

        $conversations = $db->table('conversations c')
            ->select('c.*, u.name as customer_name, u.email as customer_email, u.avatar_url as customer_avatar, s.name as store_name, p.name as product_name')
            ->select("(SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.sender_role = 'customer' AND m.is_read = 0) as unread_count", false)
            ->join('users u', 'u.id = c.user_id', 'left')
            ->join('stores s', 's.id = c.store_id', 'left')
            ->join('products p', 'p.id = c.product_id', 'left')
            ->orderBy('c.last_message_at', 'DESC')
            ->orderBy('c.id', 'DESC')
            ->get()
            ->getResultArray();

        return view('admin/chat', [
            'title'         => 'Inbox Chat Pembeli | LopiShop Admin',
            'conversations' => $conversations,
        ]);
    }

    public function messages(int $conversationId)
    {
        if (!session()->get('lopi_admin_logged')) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false]);
        }

        $db = Database::connect();
        $conv = $db->table('conversations c')
            ->select('c.*, u.name as customer_name, u.email as customer_email, s.name as store_name, p.name as product_name')
            ->join('users u', 'u.id = c.user_id', 'left')
            ->join('stores s', 's.id = c.store_id', 'left')
            ->join('products p', 'p.id = c.product_id', 'left')
            ->where('c.id', $conversationId)
            ->get()
            ->getRowArray();

        if (!$conv) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false]);
        }

        $db->table('messages')
            ->where('conversation_id', $conversationId)
            ->where('sender_role', 'customer')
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
        if (!session()->get('lopi_admin_logged')) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false]);
        }

        $convId = (int)($this->request->getPost('conversation_id') ?? 0);
        $body = trim((string)($this->request->getPost('body') ?? ''));
        if ($convId <= 0 || $body === '') {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'message' => 'Pesan kosong.']);
        }

        $db = Database::connect();
        $now = date('Y-m-d H:i:s');
        $db->table('messages')->insert([
            'conversation_id' => $convId,
            'sender_id'       => (int)(session()->get('lopi_admin_id') ?? 1),
            'sender_role'     => 'seller',
            'body'            => mb_substr($body, 0, 1500),
            'is_read'         => 0,
            'created_at'      => $now,
        ]);

        $db->table('conversations')->where('id', $convId)->update([
            'last_message'    => mb_substr($body, 0, 200),
            'last_message_at' => $now,
            'updated_at'      => $now,
        ]);

        // Push Notification FCM bersuara ke HP pembeli
        try {
            $conv = $db->table('conversations c')
                ->select('c.user_id, s.name as store_name')
                ->join('stores s', 's.id = c.store_id', 'left')
                ->where('c.id', $convId)
                ->get()
                ->getRowArray();
            if ($conv && !empty($conv['user_id'])) {
                $storeName = trim((string)($conv['store_name'] ?? 'Penjual LopiShop'));
                (new \App\Libraries\FcmService())->sendToUser(
                    (int)$conv['user_id'],
                    "Pesan dari {$storeName} 💬",
                    mb_substr($body, 0, 140),
                    ['type' => 'chat', 'conversation_id' => (string)$convId]
                );
            }
        } catch (\Throwable $e) {}

        return $this->response->setJSON(['ok' => true]);
    }
}
