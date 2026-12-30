<?php

namespace App\Libraries\Shipping;

use Config\Database;

/**
 * Provider Ekspedisi Reguler (JNE, J&T, SiCepat, POS).
 * Membaca status aktif/nonaktif & tarif dasar dari tabel shipping_methods
 * yang bisa diatur Admin dari menu Admin → Ekspedisi & Pengiriman.
 */
class RegularCourierProvider implements CourierProviderInterface
{
    public function getCode(): string
    {
        return 'regular';
    }

    public function getRates(array $route): array
    {
        $weightGrams = max(100, (int)($route['weight_grams'] ?? 1000));
        $weightKg = max(1, (int)ceil($weightGrams / 1000));
        $destCity = strtolower(trim((string)($route['dropoff_city'] ?? '')));
        $origCity = strtolower(trim((string)($route['pickup_city'] ?? 'polewali mandar')));

        $isSameRegion = ($destCity !== '' && (str_contains($destCity, 'polewali') || str_contains($destCity, 'polman') || str_contains($destCity, 'majene') || str_contains($destCity, $origCity)));
        $mult = $isSameRegion ? 1.0 : 1.8;

        $methods = $this->loadMethods();
        $rates = [];
        foreach ($methods as $m) {
            if (((int)($m['is_enabled'] ?? 1)) !== 1) {
                continue;
            }
            $base = (float)($m['base_fee'] ?? 10000);
            $rates[] = [
                'code'     => (string)$m['code'],
                'service'  => (string)$m['service'],
                'name'     => (string)$m['name'],
                'category' => 'regular',
                'fee'      => round(($base * $mult * $weightKg) / 500) * 500,
                'etd'      => $isSameRegion ? (string)($m['etd_local'] ?? '1-2 hari') : (string)($m['etd_outside'] ?? '3-5 hari'),
            ];
        }

        return $rates;
    }

    private function loadMethods(): array
    {
        try {
            $db = Database::connect();
            if ($db->tableExists('shipping_methods')) {
                $rows = $db->table('shipping_methods')
                    ->where('category', 'regular')
                    ->orderBy('sort_order', 'ASC')
                    ->get()
                    ->getResultArray();
                if (!empty($rows)) {
                    return $rows;
                }
            }
        } catch (\Throwable $e) {
            // Fallback to defaults below
        }

        return [
            ['code' => 'jne', 'service' => 'REG', 'name' => 'JNE Reguler', 'base_fee' => 12000, 'etd_local' => '1-2 hari', 'etd_outside' => '3-5 hari', 'is_enabled' => 1],
            ['code' => 'jnt', 'service' => 'EZ', 'name' => 'J&T Express EZ', 'base_fee' => 11000, 'etd_local' => '1-2 hari', 'etd_outside' => '2-4 hari', 'is_enabled' => 1],
            ['code' => 'sicepat', 'service' => 'REG', 'name' => 'SiCepat Reguler', 'base_fee' => 10500, 'etd_local' => '1-2 hari', 'etd_outside' => '3-5 hari', 'is_enabled' => 1],
            ['code' => 'pos', 'service' => 'KILAT', 'name' => 'POS Indonesia Kilat', 'base_fee' => 10000, 'etd_local' => '2-3 hari', 'etd_outside' => '4-6 hari', 'is_enabled' => 1],
        ];
    }
}
