<?php

namespace App\Libraries;

class PriceHelper
{
    /**
     * Menghitung harga aktif produk dengan mempertimbangkan harga promo (coret)
     * dan rentang tanggal promo_start / promo_end.
     */
    public static function applyPromo(array &$product): array
    {
        $base = (float)($product['price'] ?? 0);
        $promo = isset($product['promo_price']) && $product['promo_price'] !== null && $product['promo_price'] !== ''
            ? (float)$product['promo_price']
            : 0.0;

        $now = date('Y-m-d H:i:s');
        $startOk = empty($product['promo_start']) || $product['promo_start'] <= $now;
        $endOk = empty($product['promo_end']) || $product['promo_end'] >= $now;

        $isPromo = ($promo > 0 && $promo < $base && $startOk && $endOk);
        $product['is_promo'] = $isPromo;
        $product['final_price'] = $isPromo ? $promo : $base;
        $product['discount_percent'] = $isPromo && $base > 0
            ? (int)round((($base - $promo) / $base) * 100)
            : 0;

        return $product;
    }

    public static function applyPromoList(array &$products): array
    {
        foreach ($products as &$p) {
            self::applyPromo($p);
        }
        unset($p);
        return $products;
    }
}
