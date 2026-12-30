<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class LopiShopDemoSeeder extends Seeder
{
    public function run()
    {
        $db = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        // Helper: find zone ID
        $zoneId = static function (string $slug) use ($db): ?int {
            $r = $db->table('zones')->where('slug', $slug)->get()->getRowArray();
            return $r ? (int)$r['id'] : null;
        };
        $polmanId = $zoneId('polewali-mandar');
        $majeneId = $zoneId('majene');
        $mamasaId = $zoneId('mamasa');
        $mamujuId = $zoneId('mamuju');

        // Helper: upsert user by email
        $ensureUser = static function (string $email, array $data) use ($db, $now): int {
            $u = $db->table('users')->where('email', $email)->get()->getRowArray();
            if ($u) {
                return (int)$u['id'];
            }
            $data['email'] = $email;
            $data['created_at'] = $now;
            $data['updated_at'] = $now;
            $db->table('users')->insert($data);
            return (int)$db->insertID();
        };

        // 1. Regional Admins + Demo Buyers
        $ensureUser('admin.polman@lopishop.id', [
            'name' => 'Admin Wilayah Polman', 'phone' => '081241001101',
            'password' => password_hash('AdminPolman2026!', PASSWORD_DEFAULT),
            'role' => 'admin', 'zone_id' => $polmanId, 'auth_provider' => 'local', 'status' => 'active',
        ]);
        $ensureUser('admin.majene@lopishop.id', [
            'name' => 'Admin Wilayah Majene', 'phone' => '081241001102',
            'password' => password_hash('AdminMajene2026!', PASSWORD_DEFAULT),
            'role' => 'admin', 'zone_id' => $majeneId, 'auth_provider' => 'local', 'status' => 'active',
        ]);

        $buyer1 = $ensureUser('siti.aisyah@gmail.com', [
            'name' => 'Siti Aisyah', 'phone' => '085241223344',
            'password' => password_hash('demo', PASSWORD_DEFAULT),
            'role' => 'customer', 'auth_provider' => 'google', 'status' => 'active',
        ]);
        $buyer2 = $ensureUser('andi.rahman@gmail.com', [
            'name' => 'Andi Rahman', 'phone' => '085341556677',
            'password' => password_hash('demo', PASSWORD_DEFAULT),
            'role' => 'customer', 'auth_provider' => 'google', 'status' => 'active',
        ]);
        $buyer3 = $ensureUser('nur.hidayah@gmail.com', [
            'name' => 'Nur Hidayah', 'phone' => '081341889900',
            'password' => password_hash('demo', PASSWORD_DEFAULT),
            'role' => 'customer', 'auth_provider' => 'google', 'status' => 'active',
        ]);

        // Helper: ensure store by slug
        $ensureStore = static function (string $slug, array $data) use ($db, $now): int {
            $s = $db->table('stores')->where('slug', $slug)->get()->getRowArray();
            if ($s) return (int)$s['id'];
            $data['slug'] = $slug;
            $data['created_at'] = $now;
            $data['updated_at'] = $now;
            $db->table('stores')->insert($data);
            return (int)$db->insertID();
        };

        $existingSeller = $db->table('users')->where('email', 'toko@lopishop.id')->get()->getRowArray();
        $sellerId = $existingSeller ? (int)$existingSeller['id'] : null;

        // 2. Stores (including 1 pending approval in Majene!)
        $storeMajenePending = $ensureStore('oleh-oleh-mandar-majene', [
            'owner_user_id' => $buyer3, 'name' => 'Oleh-Oleh Mandar Asli',
            'phone' => '085299112233', 'city' => 'Majene', 'zone_id' => $majeneId,
            'address' => 'Jl. Jenderal Sudirman No. 45, Banggae, Majene',
            'latitude' => -3.5403, 'longitude' => 118.9707,
            'is_active' => 0, 'status' => 'pending', 'approval_status' => 'pending', 'is_verified' => 0,
        ]);
        $storeMamasa = $ensureStore('roastery-kopi-mamasa', [
            'owner_user_id' => $sellerId, 'name' => 'Roastery Kopi Mamasa',
            'phone' => '085244556677', 'city' => 'Mamasa', 'zone_id' => $mamasaId,
            'address' => 'Jl. Poros Mamasa No. 12, Tawalian',
            'latitude' => -2.9382, 'longitude' => 119.3736,
            'is_active' => 1, 'status' => 'active', 'approval_status' => 'approved', 'is_verified' => 1,
        ]);
        $storeMamuju = $ensureStore('tenun-mandar-nusantara', [
            'owner_user_id' => $sellerId, 'name' => 'Galeri Tenun Nusantara',
            'phone' => '085277889900', 'city' => 'Mamuju', 'zone_id' => $mamujuId,
            'address' => 'Jl. Yos Sudarso No. 18, Binanga, Mamuju',
            'latitude' => -2.6770, 'longitude' => 118.8878,
            'is_active' => 1, 'status' => 'active', 'approval_status' => 'approved', 'is_verified' => 1,
        ]);

        // Helper: generate crisp local SVG dummy image
        $imgDir = FCPATH . 'uploads/products/';
        if (!is_dir($imgDir)) {
            mkdir($imgDir, 0775, true);
        }
        $makeImg = static function (string $filename, string $label, string $c1, string $c2) use ($imgDir): string {
            $path = $imgDir . $filename;
            if (!file_exists($path)) {
                $safe = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
                $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="600" height="450" viewBox="0 0 600 450">'
                    . '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">'
                    . '<stop offset="0%" stop-color="' . $c1 . '"/><stop offset="100%" stop-color="' . $c2 . '"/></linearGradient></defs>'
                    . '<rect width="600" height="450" fill="url(#g)"/>'
                    . '<circle cx="490" cy="95" r="120" fill="rgba(255,255,255,0.12)"/>'
                    . '<circle cx="110" cy="360" r="140" fill="rgba(255,255,255,0.08)"/>'
                    . '<text x="50%" y="48%" dominant-baseline="middle" text-anchor="middle" fill="#ffffff" font-family="Arial,sans-serif" font-weight="800" font-size="34">' . $safe . '</text>'
                    . '<text x="50%" y="60%" dominant-baseline="middle" text-anchor="middle" fill="rgba(255,255,255,0.82)" font-family="Arial,sans-serif" font-size="18">LopiShop Official Demo</text>'
                    . '</svg>';
                file_put_contents($path, $svg);
            }
            return base_url('uploads/products/' . $filename);
        };

        // Category map
        $cats = $db->table('categories')->get()->getResultArray();
        $firstCatId = !empty($cats) ? (int)$cats[0]['id'] : null;
        $catByIdx = static fn (int $i): ?int => isset($cats[$i]) ? (int)$cats[$i]['id'] : $firstCatId;

        $firstStore = $db->table('stores')->where('is_active', 1)->get()->getRowArray();
        $polmanStoreId = $firstStore ? (int)$firstStore['id'] : $storeMamasa;

        // 3. Demo Products
        $demoProducts = [
            ['slug' => 'kopi-arabika-mamasa-250g', 'store_id' => $storeMamasa, 'category_id' => $catByIdx(0),
             'name' => 'Kopi Arabika Mamasa Sangrai Medium 250g', 'price' => 65000, 'weight_grams' => 300, 'stock' => 45, 'sold_count' => 128,
             'img' => $makeImg('demo_kopi.svg', 'Kopi Arabika Mamasa', '#3e2723', '#0f766e'),
             'desc' => 'Biji kopi arabika asli dataran tinggi Mamasa, aroma cokelat dan karamel lembut.'],
            ['slug' => 'minyak-kelapa-mandar-500ml', 'store_id' => $polmanStoreId, 'category_id' => $catByIdx(0),
             'name' => 'Minyak Kelapa Murni Mandar (VCO) 500ml', 'price' => 48000, 'weight_grams' => 600, 'stock' => 32, 'sold_count' => 94,
             'img' => $makeImg('demo_vco.svg', 'VCO Mandar Murni', '#0f766e', '#14b8a6'),
             'desc' => 'Diproses tradisional tanpa pemanasan berlebih, jernih & harum alami.'],
            ['slug' => 'sarung-sutera-mandar-eksklusif', 'store_id' => $storeMamuju, 'category_id' => $catByIdx(1),
             'name' => 'Sarung Sutera Mandar Motif Sureq Eksklusif', 'price' => 285000, 'weight_grams' => 450, 'stock' => 12, 'sold_count' => 41,
             'img' => $makeImg('demo_sarung.svg', 'Sutera Mandar', '#1e1b4b', '#4338ca'),
             'desc' => 'Tenun asli khas Sulawesi Barat, halus, mewah, cocok untuk acara adat & hadiah.'],
            ['slug' => 'sambal-ikan-roa-mandar-jar', 'store_id' => $polmanStoreId, 'category_id' => $catByIdx(0),
             'name' => 'Sambal Ikan Roa Asap Mandar 200g', 'price' => 42000, 'weight_grams' => 300, 'stock' => 60, 'sold_count' => 176,
             'img' => $makeImg('demo_sambal.svg', 'Sambal Roa Mandar', '#7c2d12', '#d97706'),
             'desc' => 'Pedas gurih autentik dari ikan roa asap pilihan, tanpa bahan pengawet.'],
            ['slug' => 'tas-anyaman-lontar-lokal', 'store_id' => $storeMamuju, 'category_id' => $catByIdx(1),
             'name' => 'Tas Anyaman Lontar Handmade Polman', 'price' => 95000, 'weight_grams' => 400, 'stock' => 18, 'sold_count' => 29,
             'img' => $makeImg('demo_tas.svg', 'Tas Anyaman Lontar', '#92400e', '#f59e0b'),
             'desc' => 'Kerajinan tangan lokal berbahan daun lontar pilihan, kuat & estetik.'],
            ['slug' => 'madu-hutan-mamasa-murni-350ml', 'store_id' => $storeMamasa, 'category_id' => $catByIdx(2),
             'name' => 'Madu Hutan Asli Mamasa 350ml', 'price' => 115000, 'weight_grams' => 500, 'stock' => 24, 'sold_count' => 67,
             'img' => $makeImg('demo_madu.svg', 'Madu Hutan Mamasa', '#b45309', '#fbbf24'),
             'desc' => 'Madu liar murni dari hutan pegunungan Mamasa, kaya antioksidan.'],
            ['slug' => 'keripik-pisang-manis-mandar', 'store_id' => $polmanStoreId, 'category_id' => $catByIdx(0),
             'name' => 'Keripik Pisang Kepok Cokelat Lumer 250g', 'price' => 24000, 'weight_grams' => 280, 'stock' => 80, 'sold_count' => 210,
             'img' => $makeImg('demo_keripik.svg', 'Keripik Pisang', '#831843', '#be123c'),
             'desc' => 'Renyah di luar, balutan cokelat tebal yang nagih untuk camilan keluarga.'],
            ['slug' => 'earphone-bluetooth-tws-pro', 'store_id' => $storeMamuju, 'category_id' => $catByIdx(3),
             'name' => 'TWS Wireless Earbuds Bass HD Garansi', 'price' => 149000, 'weight_grams' => 200, 'stock' => 30, 'sold_count' => 53,
             'img' => $makeImg('demo_tws.svg', 'TWS Bass HD', '#0f172a', '#334155'),
             'desc' => 'Koneksi Bluetooth 5.3 stabil, baterai tahan hingga 24 jam dengan charging case.'],
        ];

        $productIds = [];
        foreach ($demoProducts as $dp) {
            $ex = $db->table('products')->where('slug', $dp['slug'])->get()->getRowArray();
            if ($ex) {
                $productIds[] = (int)$ex['id'];
                if (empty($ex['image'])) {
                    $db->table('products')->where('id', (int)$ex['id'])->update(['image' => $dp['img']]);
                }
            } else {
                $db->table('products')->insert([
                    'store_id' => $dp['store_id'], 'category_id' => $dp['category_id'],
                    'name' => $dp['name'], 'slug' => $dp['slug'], 'description' => $dp['desc'],
                    'price' => $dp['price'], 'weight_grams' => $dp['weight_grams'], 'stock' => $dp['stock'],
                    'image' => $dp['img'], 'is_active' => 1, 'sold_count' => $dp['sold_count'],
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $productIds[] = (int)$db->insertID();
            }
        }

        // Also assign nice SVG images to earlier seeded products if they had empty image
        $noImg = $db->table('products')->groupStart()->where('image', null)->orWhere('image', '')->groupEnd()->get()->getResultArray();
        $palette = [['#18181b', '#d9480f'], ['#9a3412', '#f59e0b'], ['#27272a', '#52525b'], ['#7c2d12', '#b45309']];
        foreach ($noImg as $idx => $row) {
            $c = $palette[$idx % count($palette)];
            $short = mb_strimwidth((string)$row['name'], 0, 22, '…');
            $url = $makeImg('prod_seed_' . $row['id'] . '.svg', $short, $c[0], $c[1]);
            $db->table('products')->where('id', (int)$row['id'])->update(['image' => $url]);
        }

        // 3b. Ensure multi-photo gallery (3 sample photos per product) for demo showcase
        if ($db->tableExists('product_images')) {
            $allProds = $db->table('products')->get()->getResultArray();
            $variantPalettes = [
                ['label' => 'Detail Tekstur', 'c1' => '#18181b', 'c2' => '#3f3f46'],
                ['label' => 'Kemasan Resmi',  'c1' => '#9a3412', 'c2' => '#ea580c'],
            ];
            foreach ($allProds as $pr) {
                $pid = (int)$pr['id'];
                $mainImg = (string)($pr['image'] ?? '');
                if ($mainImg !== '') {
                    $hasMain = $db->table('product_images')->where('product_id', $pid)->where('is_primary', 1)->countAllResults();
                    if ($hasMain === 0) {
                        $db->table('product_images')->insert([
                            'product_id' => $pid, 'image_url' => $mainImg,
                            'sort_order' => 0, 'is_primary' => 1, 'created_at' => $now,
                        ]);
                    }
                }
                $cnt = (int)$db->table('product_images')->where('product_id', $pid)->countAllResults();
                if ($cnt < 3) {
                    $shortTitle = mb_strimwidth((string)$pr['name'], 0, 20, '…');
                    foreach ($variantPalettes as $vi => $vp) {
                        if ($cnt >= 3) break;
                        $vUrl = $makeImg('gal_' . $pid . '_' . ($vi + 2) . '.svg', $shortTitle . ' • ' . $vp['label'], $vp['c1'], $vp['c2']);
                        $existsUrl = $db->table('product_images')->where('product_id', $pid)->where('image_url', $vUrl)->countAllResults();
                        if ($existsUrl === 0) {
                            $db->table('product_images')->insert([
                                'product_id' => $pid, 'image_url' => $vUrl,
                                'sort_order' => $vi + 1, 'is_primary' => 0, 'created_at' => $now,
                            ]);
                            $cnt++;
                        }
                    }
                }
            }
        }

        // 4. Sample Orders
        if ((int)$db->table('orders')->countAllResults() === 0 && !empty($productIds)) {
            $demoOrders = [
                [
                    'invoice_no' => 'LPS-DEMO-001', 'user_id' => $buyer1, 'store_id' => $polmanStoreId,
                    'recipient_name' => 'Siti Aisyah', 'recipient_phone' => '085241223344',
                    'shipping_address' => 'Jl. Ahmad Yani No. 10, Polewali', 'shipping_city' => 'Polewali Mandar',
                    'courier_code' => 'maijek', 'courier_service' => 'motor', 'courier_name' => 'Maijek Instan (Motor)',
                    'shipping_fee' => 8000, 'voucher_code' => 'HEMAT5K', 'discount_amount' => 5000,
                    'subtotal' => 48000, 'total_amount' => 51000, 'payment_method' => 'cod',
                    'payment_status' => 'unpaid', 'order_status' => 'searching_driver',
                    'tracking' => '', 'driver' => '', 'plate' => '',
                ],
                [
                    'invoice_no' => 'LPS-DEMO-002', 'user_id' => $buyer2, 'store_id' => $storeMamasa,
                    'recipient_name' => 'Andi Rahman', 'recipient_phone' => '085341556677',
                    'shipping_address' => 'Perum Griya Indah Blok B3, Wonomulyo', 'shipping_city' => 'Polewali Mandar',
                    'courier_code' => 'jnt', 'courier_service' => 'EZ', 'courier_name' => 'J&T Express EZ',
                    'shipping_fee' => 11000, 'voucher_code' => 'LOPI10', 'discount_amount' => 13000,
                    'subtotal' => 130000, 'total_amount' => 128000, 'payment_method' => 'transfer',
                    'payment_status' => 'paid', 'order_status' => 'completed',
                    'tracking' => 'JT8829104451', 'driver' => '', 'plate' => '',
                ],
                [
                    'invoice_no' => 'LPS-DEMO-003', 'user_id' => $buyer3, 'store_id' => $storeMamuju,
                    'recipient_name' => 'Nur Hidayah', 'recipient_phone' => '081341889900',
                    'shipping_address' => 'Jl. Sultan Hasanuddin No. 7, Majene', 'shipping_city' => 'Majene',
                    'courier_code' => 'jne', 'courier_service' => 'REG', 'courier_name' => 'JNE Reguler',
                    'shipping_fee' => 12000, 'voucher_code' => null, 'discount_amount' => 0,
                    'subtotal' => 285000, 'total_amount' => 297000, 'payment_method' => 'cod',
                    'payment_status' => 'unpaid', 'order_status' => 'pending',
                    'tracking' => '', 'driver' => '', 'plate' => '',
                ],
            ];

            foreach ($demoOrders as $idx => $do) {
                $db->table('orders')->insert([
                    'invoice_no' => $do['invoice_no'], 'user_id' => $do['user_id'], 'store_id' => $do['store_id'],
                    'recipient_name' => $do['recipient_name'], 'recipient_phone' => $do['recipient_phone'],
                    'shipping_address' => $do['shipping_address'], 'shipping_city' => $do['shipping_city'],
                    'courier_code' => $do['courier_code'], 'courier_service' => $do['courier_service'],
                    'courier_name' => $do['courier_name'], 'shipping_fee' => $do['shipping_fee'],
                    'voucher_code' => $do['voucher_code'], 'discount_amount' => $do['discount_amount'],
                    'subtotal' => $do['subtotal'], 'total_amount' => $do['total_amount'],
                    'payment_method' => $do['payment_method'], 'payment_status' => $do['payment_status'],
                    'order_status' => $do['order_status'], 'notes' => 'Pesanan contoh demo LopiShop',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $oid = (int)$db->insertID();
                $pid = $productIds[$idx % count($productIds)];
                $pRow = $db->table('products')->where('id', $pid)->get()->getRowArray();
                $db->table('order_items')->insert([
                    'order_id' => $oid, 'product_id' => $pid,
                    'product_name' => $pRow ? $pRow['name'] : 'Produk Demo',
                    'price' => $pRow ? $pRow['price'] : $do['subtotal'],
                    'qty' => 1, 'subtotal' => $do['subtotal'],
                ]);
                $db->table('shipments')->insert([
                    'order_id' => $oid, 'provider' => $do['courier_code'],
                    'tracking_code' => $do['tracking'] ?: null,
                    'status' => $do['order_status'], 'updated_at' => $now,
                ]);
            }
        }

        // 5. Sample Reviews
        if ((int)$db->table('product_reviews')->countAllResults() === 0 && !empty($productIds)) {
            $revs = [
                ['pid' => $productIds[0], 'uid' => $buyer1, 'rating' => 5, 'comment' => 'Kopinya wangi banget, fresh roast! Pengiriman pakai kurir Maijek cepat sampai.'],
                ['pid' => $productIds[0], 'uid' => $buyer2, 'rating' => 5, 'comment' => 'Recommended buat pecinta kopi lokal Sulawesi Barat.'],
                ['pid' => $productIds[1] ?? $productIds[0], 'uid' => $buyer3, 'rating' => 5, 'comment' => 'VCO jernih dan wangi kelapa asli, packing rapi dan aman.'],
                ['pid' => $productIds[3] ?? $productIds[0], 'uid' => $buyer1, 'rating' => 4, 'comment' => 'Sambalnya pedas mantap, cocok sama nasi hangat!'],
            ];
            foreach ($revs as $rv) {
                $db->table('product_reviews')->insert([
                    'product_id' => $rv['pid'], 'user_id' => $rv['uid'],
                    'rating' => $rv['rating'], 'comment' => $rv['comment'], 'created_at' => $now,
                ]);
            }
        }

        // 6. Sample Live Chat Conversation (unread badge in Admin!)
        if ((int)$db->table('conversations')->countAllResults() === 0 && !empty($productIds)) {
            $db->table('conversations')->insert([
                'user_id' => $buyer1, 'store_id' => $polmanStoreId, 'product_id' => $productIds[0],
                'last_message' => 'Halo kak, apakah bisa kirim instan pakai Kurir Maijek hari ini?',
                'last_message_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $cid = (int)$db->insertID();
            $db->table('messages')->insert([
                'conversation_id' => $cid, 'sender_id' => $buyer1, 'sender_role' => 'customer',
                'body' => 'Halo kak, apakah bisa kirim instan pakai Kurir Maijek hari ini?',
                'is_read' => 0, 'created_at' => $now,
            ]);
        }

        echo "LopiShopDemoSeeder completed!\n";
    }
}
