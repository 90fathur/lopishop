<?php

namespace App\Controllers;

use Config\Database;

class Home extends BaseController
{
    public function index(): string
    {
        $db = Database::connect();
        $q = trim((string)($this->request->getGet('q') ?? ''));
        $catSlug = trim((string)($this->request->getGet('category') ?? ''));

        $categories = $db->table('categories')
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->get()
            ->getResultArray();

        $builder = $db->table('products p')
            ->select('p.*, s.name as store_name, s.slug as store_slug, s.city as store_city, c.name as category_name, c.slug as category_slug')
            ->join('stores s', 's.id = p.store_id', 'left')
            ->join('categories c', 'c.id = p.category_id', 'left')
            ->where('p.is_active', 1)
            ->where('s.is_active', 1);

        if ($catSlug !== '') {
            $builder->where('c.slug', $catSlug);
        }
        if ($q !== '') {
            $builder->groupStart()
                ->like('p.name', $q)
                ->orLike('p.description', $q)
                ->orLike('s.name', $q)
                ->groupEnd();
        }

        $products = $builder->orderBy('p.sold_count', 'DESC')->orderBy('p.id', 'DESC')->get()->getResultArray();
        $cart = session()->get('lopi_cart') ?? [];
        $cartCount = array_sum(array_column($cart, 'qty'));

        // Attach ratings & wishlist state
        $userId = (int)(session()->get('lopi_user_id') ?? 0);
        $wishlistIds = [];
        if ($userId > 0) {
            $wRows = $db->table('wishlists')->select('product_id')->where('user_id', $userId)->get()->getResultArray();
            $wishlistIds = array_map('intval', array_column($wRows, 'product_id'));
        }

        $ratingMap = [];
        $rRows = $db->table('product_reviews')
            ->select('product_id, AVG(rating) as avg_rating, COUNT(*) as review_count')
            ->groupBy('product_id')
            ->get()
            ->getResultArray();
        foreach ($rRows as $rr) {
            $ratingMap[(int)$rr['product_id']] = [
                'avg'   => round((float)$rr['avg_rating'], 1),
                'count' => (int)$rr['review_count'],
            ];
        }

        foreach ($products as &$prod) {
            \App\Libraries\PriceHelper::applyPromo($prod);
            $pid = (int)$prod['id'];
            $prod['avg_rating']   = $ratingMap[$pid]['avg'] ?? 4.9;
            $prod['review_count'] = $ratingMap[$pid]['count'] ?? 0;
            $prod['in_wishlist']  = in_array($pid, $wishlistIds, true);
        }
        unset($prod);

        $flashProducts = array_slice($products, 0, 4);
        $banners = $db->tableExists('banners')
            ? $db->table('banners')->where('is_active', 1)->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray()
            : [];

        return view('home/index', [
            'title'         => 'LopiShop — Belanja Lokal, Kirim ke Mana Saja',
            'categories'    => $categories,
            'products'      => $products,
            'flashProducts' => $flashProducts,
            'banners'       => $banners,
            'q'             => $q,
            'activeCat'     => $catSlug,
            'cartCount'     => $cartCount,
            'wishlistIds'   => $wishlistIds,
        ]);
    }
}
