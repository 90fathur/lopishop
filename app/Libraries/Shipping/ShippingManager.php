<?php

namespace App\Libraries\Shipping;

use Config\Database;

/**
 * Agregator multi-ekspedisi LopiShop: menggabungkan Kurir Instan Maijek
 * dengan ekspedisi reguler (JNE, J&T, SiCepat, POS) dan mematuhi status
 * aktif/nonaktif dari menu Admin → Pengiriman.
 */
class ShippingManager
{
    /** @var CourierProviderInterface[] */
    private array $providers;

    public function __construct()
    {
        $this->providers = [
            new MaijekCourierProvider(),
            new RegularCourierProvider(),
        ];
    }

    public function getAllRates(array $route): array
    {
        $enabledMap = $this->loadEnabledMap();
        $results = [];

        foreach ($this->providers as $provider) {
            try {
                foreach ($provider->getRates($route) as $rate) {
                    $code = strtolower((string)($rate['code'] ?? ''));
                    $service = strtolower((string)($rate['service'] ?? ''));
                    $key = $code . ':' . $service;

                    // If shipping_methods table has rules, skip disabled methods
                    if ($enabledMap !== null && isset($enabledMap[$key]) && !$enabledMap[$key]['is_enabled']) {
                        continue;
                    }
                    // Also handle Maijek motor/mobil matched by name/service
                    if ($code === 'maijek' && $enabledMap !== null) {
                        $matchedKey = str_contains(strtolower((string)($rate['name'] ?? '')), 'mobil') || str_contains($service, 'mobil')
                            ? 'maijek:mobil'
                            : 'maijek:motor';
                        if (isset($enabledMap[$matchedKey]) && !$enabledMap[$matchedKey]['is_enabled']) {
                            continue;
                        }
                    }

                    $results[] = $rate;
                }
            } catch (\Throwable $e) {
                log_message('error', 'ShippingManager provider ' . $provider->getCode() . ' error: ' . $e->getMessage());
            }
        }
        return $results;
    }

    private function loadEnabledMap(): ?array
    {
        try {
            $db = Database::connect();
            if (!$db->tableExists('shipping_methods')) {
                return null;
            }
            $rows = $db->table('shipping_methods')->get()->getResultArray();
            $map = [];
            foreach ($rows as $r) {
                $key = strtolower((string)$r['code']) . ':' . strtolower((string)$r['service']);
                $map[$key] = [
                    'is_enabled' => ((int)$r['is_enabled']) === 1,
                    'base_fee'   => (float)$r['base_fee'],
                ];
            }
            return $map;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function maijek(): MaijekCourierProvider
    {
        return new MaijekCourierProvider();
    }
}
