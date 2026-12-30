<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\Shipping\ShippingManager;
use Config\Database;

class Shipping extends BaseController
{
    /**
     * Ambil semua opsi ekspedisi (Maijek Instan + JNE/J&T/SiCepat/POS) untuk checkout
     * POST /api/shipping/rates
     */
    public function rates()
    {
        $input = $this->request->getJSON(true);
        if (!is_array($input)) {
            $input = $this->request->getPost() ?: [];
        }

        $storeId = (int)($input['store_id'] ?? 0);
        $dLat = (float)($input['dropoff_lat'] ?? 0);
        $dLng = (float)($input['dropoff_lng'] ?? 0);
        $dCity = (string)($input['dropoff_city'] ?? '');
        $weightGrams = max(100, (int)($input['weight_grams'] ?? 500));

        $db = Database::connect();
        $store = $storeId > 0
            ? $db->table('stores')->where('id', $storeId)->get()->getRowArray()
            : $db->table('stores')->where('is_active', 1)->get()->getRowArray();

        if (!$store) {
            return $this->response->setJSON(['status' => 404, 'message' => 'Toko tidak ditemukan', 'data' => []])->setStatusCode(404);
        }

        $manager = new ShippingManager();
        $rates = $manager->getAllRates([
            'pickup_lat'   => (float)($store['latitude'] ?? 0),
            'pickup_lng'   => (float)($store['longitude'] ?? 0),
            'pickup_city'  => (string)($store['city'] ?? 'Polewali Mandar'),
            'dropoff_lat'  => $dLat,
            'dropoff_lng'  => $dLng,
            'dropoff_city' => $dCity,
            'weight_grams' => $weightGrams,
        ]);

        return $this->response->setJSON([
            'status' => 200,
            'data'   => $rates,
        ]);
    }
}
