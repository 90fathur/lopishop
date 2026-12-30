<?php

namespace App\Controllers;

use Config\Database;

class Wishlist extends BaseController
{
    public function index()
    {
        $userId = (int)(session()->get('lopi_user_id') ?? 0);
        if ($userId <= 0) {
            return redirect()->to('/auth/login')->with('error', 'Silakan masuk dengan Google untuk melihat Wishlist Anda.');
        }

        $db = Database::connect();
        $products = $db->table('wishlists w')
            ->select('p.*, s.name as store_name, s.city as store_city')
            ->join('products p', 'p.id = w.product_id', 'inner')
            ->join('stores s', 's.id = p.store_id', 'left')
            ->where('w.user_id', $userId)
            ->orderBy('w.id', 'DESC')
            ->get()
            ->getResultArray();

        $cart = session()->get('lopi_cart') ?? [];

        return view('wishlist/index', [
            'title'     => 'Wishlist Saya | LopiShop',
            'products'  => $products,
            'cartCount' => array_sum(array_column($cart, 'qty')),
        ]);
    }

    public function toggle()
    {
        $userId = (int)(session()->get('lopi_user_id') ?? 0);
        if ($userId <= 0) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false, 'need_login' => true, 'message' => 'Masuk dengan Google untuk menyimpan produk favorit.']);
        }

        $productId = (int)($this->request->getPost('product_id') ?? 0);
        if ($productId <= 0) {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'message' => 'Produk tidak valid.']);
        }

        $db = Database::connect();
        $existing = $db->table('wishlists')
            ->where('user_id', $userId)
            ->where('product_id', $productId)
            ->get()
            ->getRowArray();

        if ($existing) {
            $db->table('wishlists')->where('id', (int)$existing['id'])->delete();
            $saved = false;
        } else {
            $db->table('wishlists')->insert([
                'user_id'    => $userId,
                'product_id' => $productId,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $saved = true;
        }

        return $this->response->setJSON(['ok' => true, 'saved' => $saved]);
    }
}
