<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class LopiShopSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        // Default Admin & Seller
        if ($this->db->table('users')->where('email', 'admin@lopishop.id')->countAllResults() === 0) {
            $this->db->table('users')->insert([
                'name'       => 'Admin LopiShop',
                'email'      => 'admin@lopishop.id',
                'phone'      => '081100000001',
                'password'   => password_hash('AdminLopi2026!', PASSWORD_BCRYPT),
                'role'       => 'admin',
                'status'     => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $seller = $this->db->table('users')->where('email', 'toko@lopishop.id')->get()->getRowArray();
        if (!$seller) {
            $this->db->table('users')->insert([
                'name'       => 'Mitra Toko Mandar',
                'email'      => 'toko@lopishop.id',
                'phone'      => '081242000002',
                'password'   => password_hash('SellerLopi2026!', PASSWORD_BCRYPT),
                'role'       => 'seller',
                'status'     => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $sellerId = (int)$this->db->insertID();
        } else {
            $sellerId = (int)$seller['id'];
        }

        // Categories
        $cats = [
            ['name' => 'Kuliner & Oleh-Oleh', 'slug' => 'kuliner-oleh-oleh', 'icon' => 'fa-utensils', 'sort_order' => 1],
            ['name' => 'Fashion & Kain', 'slug' => 'fashion-kain', 'icon' => 'fa-shirt', 'sort_order' => 2],
            ['name' => 'Kebutuhan Harian', 'slug' => 'kebutuhan-harian', 'icon' => 'fa-basket-shopping', 'sort_order' => 3],
            ['name' => 'Kerajinan & Kriya', 'slug' => 'kerajinan-kriya', 'icon' => 'fa-gem', 'sort_order' => 4],
            ['name' => 'Elektronik', 'slug' => 'elektronik', 'icon' => 'fa-plug', 'sort_order' => 5],
        ];
        foreach ($cats as $c) {
            if ($this->db->table('categories')->where('slug', $c['slug'])->countAllResults() === 0) {
                $this->db->table('categories')->insert($c + ['is_active' => 1]);
            }
        }
        $catMap = [];
        foreach ($this->db->table('categories')->get()->getResultArray() as $row) {
            $catMap[$row['slug']] = (int)$row['id'];
        }

        // Sample Multi-Vendor Stores (real Polewali Mandar coords for Maijek Instan quote)
        $stores = [
            [
                'owner_user_id' => $sellerId,
                'name'          => 'Kriya Mandar Official',
                'slug'          => 'kriya-mandar-official',
                'phone'         => '081242000002',
                'city'          => 'Polewali Mandar',
                'address'       => 'Jl. Ahmad Yani No. 18, Polewali',
                'latitude'      => -3.4324000,
                'longitude'     => 119.3414000,
            ],
            [
                'owner_user_id' => $sellerId,
                'name'          => 'Dapur Oleh-Oleh Sulbar',
                'slug'          => 'dapur-oleh-oleh-sulbar',
                'phone'         => '081355000003',
                'city'          => 'Wonomulyo',
                'address'       => 'Jl. Trans Sulawesi, Wonomulyo',
                'latitude'      => -3.4215860,
                'longitude'     => 119.2221580,
            ],
        ];
        foreach ($stores as $s) {
            if ($this->db->table('stores')->where('slug', $s['slug'])->countAllResults() === 0) {
                $this->db->table('stores')->insert($s + ['is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
        $storeMap = [];
        foreach ($this->db->table('stores')->get()->getResultArray() as $row) {
            $storeMap[$row['slug']] = (int)$row['id'];
        }

        // Sample Products
        $products = [
            [
                'store_id'     => $storeMap['kriya-mandar-official'] ?? 1,
                'category_id'  => $catMap['fashion-kain'] ?? null,
                'name'         => 'Sarung Sutra Mandar Motif Saqbe Asli',
                'slug'         => 'sarung-sutra-mandar-motif-saqbe',
                'description'  => 'Tenun tangan khas pengrajin Mandar dengan motif klasik elegan, cocok untuk acara adat & hadiah.',
                'price'        => 285000,
                'weight_grams' => 450,
                'stock'        => 18,
                'sold_count'   => 42,
            ],
            [
                'store_id'     => $storeMap['kriya-mandar-official'] ?? 1,
                'category_id'  => $catMap['kerajinan-kriya'] ?? null,
                'name'         => 'Miniatur Perahu Sandeq Kayu Ukir',
                'slug'         => 'miniatur-perahu-sandeq-kayu',
                'description'  => 'Pajangan meja miniatur perahu Sandeq khas Sulawesi Barat lengkap dengan tatakan kayu.',
                'price'        => 165000,
                'weight_grams' => 600,
                'stock'        => 10,
                'sold_count'   => 19,
            ],
            [
                'store_id'     => $storeMap['dapur-oleh-oleh-sulbar'] ?? 1,
                'category_id'  => $catMap['kuliner-oleh-oleh'] ?? null,
                'name'         => 'Minyak Mandar Asli Botol 250ml',
                'slug'         => 'minyak-mandar-asli-250ml',
                'description'  => 'Minyak kelapa tradisional murni olahan lokal Sulbar, wangi dan tahan lama.',
                'price'        => 38000,
                'weight_grams' => 350,
                'stock'        => 50,
                'sold_count'   => 112,
            ],
            [
                'store_id'     => $storeMap['dapur-oleh-oleh-sulbar'] ?? 1,
                'category_id'  => $catMap['kuliner-oleh-oleh'] ?? null,
                'name'         => 'Kopi Robusta Polewali Sangrai 250g',
                'slug'         => 'kopi-robusta-polewali-250g',
                'description'  => 'Kopi pilihan lereng pegunungan Polewali dengan aroma kuat & cita rasa mantap.',
                'price'        => 45000,
                'weight_grams' => 280,
                'stock'        => 35,
                'sold_count'   => 68,
            ],
        ];
        foreach ($products as $p) {
            if ($this->db->table('products')->where('slug', $p['slug'])->countAllResults() === 0) {
                $this->db->table('products')->insert($p + ['is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            }
        }

        // Default Settings
        $settings = [
            ['setting_key' => 'site_name', 'setting_value' => 'LopiShop', 'description' => 'Nama marketplace'],
            ['setting_key' => 'site_tagline', 'setting_value' => 'Belanja Lokal, Kirim ke Mana Saja', 'description' => 'Tagline marketplace'],
            ['setting_key' => 'maijek_api_url', 'setting_value' => 'https://maijek.polman.id/api/external/shipping', 'description' => 'Endpoint Partner Shipping API Maijek'],
            ['setting_key' => 'maijek_api_key', 'setting_value' => '', 'description' => 'API Key dari Maijek Admin -> Mitra API'],
            ['setting_key' => 'maijek_webhook_secret', 'setting_value' => '', 'description' => 'Webhook Secret HMAC-SHA256 dari Maijek'],
        ];
        foreach ($settings as $st) {
            if ($this->db->table('settings')->where('setting_key', $st['setting_key'])->countAllResults() === 0) {
                $this->db->table('settings')->insert($st + ['updated_at' => $now]);
            }
        }
    }
}
