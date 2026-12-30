<?php

namespace App\Controllers;

use App\Libraries\PriceHelper;
use Config\Database;

class StorePage extends BaseController
{
    public function show(string $slug)
    {
        $db = Database::connect();
        $store = $db->table('stores s')
            ->select('s.*, z.name as zone_name')
            ->join('zones z', 'z.id = s.zone_id', 'left')
            ->where('s.slug', $slug)
            ->get()
            ->getRowArray();

        if (!$store) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Toko tidak ditemukan.');
        }

        $storeId = (int)$store['id'];
        $q = trim((string)($this->request->getGet('q') ?? ''));
        $catSlug = trim((string)($this->request->getGet('category') ?? ''));

        $pb = $db->table('products p')
            ->select('p.*, c.name as category_name, c.slug as category_slug')
            ->join('categories c', 'c.id = p.category_id', 'left')
            ->where('p.store_id', $storeId)
            ->where('p.is_active', 1);

        if ($catSlug !== '') {
            $pb->where('c.slug', $catSlug);
        }
        if ($q !== '') {
            $pb->like('p.name', $q);
        }

        $products = $pb->orderBy('p.sold_count', 'DESC')->orderBy('p.id', 'DESC')->get()->getResultArray();
        PriceHelper::applyPromoList($products);

        // Categories present in this store
        $categories = $db->table('products p')
            ->select('c.name, c.slug, c.icon')
            ->join('categories c', 'c.id = p.category_id', 'inner')
            ->where('p.store_id', $storeId)
            ->where('p.is_active', 1)
            ->groupBy('c.id')
            ->get()
            ->getResultArray();

        // Store vouchers (store-specific active vouchers)
        $today = date('Y-m-d');
        $vouchers = $db->table('vouchers')
            ->where('store_id', $storeId)
            ->where('is_active', 1)
            ->groupStart()
                ->where('valid_until', null)
                ->orWhere('valid_until >=', $today)
            ->groupEnd()
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        // Stats
        $followerCount = $db->tableExists('store_followers')
            ? (int)$db->table('store_followers')->where('store_id', $storeId)->countAllResults()
            : 0;
        $userId = (int)(session()->get('lopi_user_id') ?? 0);
        $isFollowing = ($userId > 0 && $db->tableExists('store_followers'))
            ? (bool)$db->table('store_followers')->where('store_id', $storeId)->where('user_id', $userId)->countAllResults()
            : false;

        $wishlistIds = [];
        if ($userId > 0) {
            $wRows = $db->table('wishlists')->select('product_id')->where('user_id', $userId)->get()->getResultArray();
            $wishlistIds = array_map('intval', array_column($wRows, 'product_id'));
        }

        $totalSold = (int)array_sum(array_column($products, 'sold_count'));
        $avgRatingRow = $db->table('product_reviews pr')
            ->select('AVG(pr.rating) as avg_rating, COUNT(*) as cnt')
            ->join('products p', 'p.id = pr.product_id', 'inner')
            ->where('p.store_id', $storeId)
            ->get()
            ->getRowArray();

        $avgRating = !empty($avgRatingRow['cnt']) ? round((float)$avgRatingRow['avg_rating'], 1) : 4.9;
        $reviewCount = (int)($avgRatingRow['cnt'] ?? 0);

        $ratingMap = [];
        $rRows = $db->table('product_reviews')
            ->select('product_id, AVG(rating) as avg_rating')
            ->groupBy('product_id')
            ->get()
            ->getResultArray();
        foreach ($rRows as $rr) {
            $ratingMap[(int)$rr['product_id']] = round((float)$rr['avg_rating'], 1);
        }
        foreach ($products as &$prod) {
            $pid = (int)$prod['id'];
            $prod['avg_rating'] = $ratingMap[$pid] ?? 4.9;
            $prod['in_wishlist'] = in_array($pid, $wishlistIds, true);
        }
        unset($prod);

        $cart = session()->get('lopi_cart') ?? [];

        return view('shop/store', [
            'title'         => $store['name'] . ' — Toko Resmi | LopiShop',
            'store'         => $store,
            'products'      => $products,
            'categories'    => $categories,
            'vouchers'      => $vouchers,
            'followerCount' => $followerCount,
            'isFollowing'   => $isFollowing,
            'totalSold'     => $totalSold,
            'avgRating'     => $avgRating,
            'reviewCount'   => $reviewCount,
            'q'             => $q,
            'activeCat'     => $catSlug,
            'cartCount'     => array_sum(array_column($cart, 'qty')),
            'og'            => [
                'type'        => 'website',
                'title'       => $store['name'] . ' — Official Store LopiShop',
                'description' => 'Belanja produk pilihan dari ' . $store['name'] . ' (' . ($store['zone_name'] ?: $store['city']) . ') di LopiShop.',
                'image'       => base_url('assets/logo-lopishop.svg'),
                'url'         => base_url('toko/' . $store['slug']),
            ],
        ]);
    }

    public function toggleFollow()
    {
        $userId = (int)(session()->get('lopi_user_id') ?? 0);
        if ($userId <= 0) {
            return $this->response->setStatusCode(401)->setJSON([
                'ok' => false, 'need_login' => true, 'message' => 'Silakan masuk dengan Google untuk mengikuti toko.',
            ]);
        }

        $storeId = (int)($this->request->getPost('store_id') ?? 0);
        if ($storeId <= 0) {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'message' => 'Toko tidak valid.']);
        }

        $db = Database::connect();
        $ex = $db->table('store_followers')->where('store_id', $storeId)->where('user_id', $userId)->get()->getRowArray();
        if ($ex) {
            $db->table('store_followers')->where('id', (int)$ex['id'])->delete();
            $following = false;
        } else {
            $db->table('store_followers')->insert([
                'store_id'   => $storeId,
                'user_id'    => $userId,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $following = true;
        }

        $count = (int)$db->table('store_followers')->where('store_id', $storeId)->countAllResults();
        return $this->response->setJSON(['ok' => true, 'following' => $following, 'count' => $count]);
    }
}
