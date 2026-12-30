<?php

namespace App\Libraries\Shipping;

use Config\Database;

/**
 * Integrasi langsung ke Partner Shipping API Maijek:
 * - POST /quote  (cek zona & ongkir instan)
 * - POST /create (panggil kurir Maijek terdekat)
 * - GET  /track/{code}
 * - POST /cancel
 */
class MaijekCourierProvider implements CourierProviderInterface
{
    private string $apiUrl;
    private string $apiKey;
    private string $webhookSecret;

    public function __construct()
    {
        $dbUrl = '';
        $dbKey = '';
        $dbSecret = '';
        try {
            $db = Database::connect();
            if ($db->tableExists('settings')) {
                $rows = $db->table('settings')
                    ->whereIn('setting_key', ['maijek_api_url', 'maijek_api_key', 'maijek_webhook_secret'])
                    ->get()
                    ->getResultArray();
                foreach ($rows as $r) {
                    if ($r['setting_key'] === 'maijek_api_url') $dbUrl = trim((string)$r['setting_value']);
                    if ($r['setting_key'] === 'maijek_api_key') $dbKey = trim((string)$r['setting_value']);
                    if ($r['setting_key'] === 'maijek_webhook_secret') $dbSecret = trim((string)$r['setting_value']);
                }
            }
        } catch (\Throwable $e) {
        }

        $this->apiUrl = rtrim($dbUrl !== '' ? $dbUrl : (string)(env('MAIJEK_API_URL') ?: 'https://maijek.polman.id/api/external/shipping'), '/');
        $this->apiKey = $dbKey !== '' ? $dbKey : (string)(env('MAIJEK_API_KEY') ?: '');
        $this->webhookSecret = $dbSecret !== '' ? $dbSecret : (string)(env('MAIJEK_WEBHOOK_SECRET') ?: '');
    }

    public function getCode(): string
    {
        return 'maijek';
    }

    public function isConfigured(): bool
    {
        return $this->apiUrl !== '' && $this->apiKey !== '';
    }

    public function getWebhookSecret(): string
    {
        return $this->webhookSecret;
    }

    public function getRates(array $route): array
    {
        if (!$this->isConfigured()) {
            return [];
        }

        $pLat = (float)($route['pickup_lat'] ?? 0);
        $pLng = (float)($route['pickup_lng'] ?? 0);
        $dLat = (float)($route['dropoff_lat'] ?? 0);
        $dLng = (float)($route['dropoff_lng'] ?? 0);
        if ($pLat == 0.0 || $pLng == 0.0 || $dLat == 0.0 || $dLng == 0.0) {
            return [];
        }

        $rates = [];
        foreach (['motor' => 'Maijek Instan (Motor)', 'mobil' => 'Maijek Instan (Mobil)'] as $vType => $label) {
            $resp = $this->request('POST', '/quote', [
                'pickup_lat'   => $pLat,
                'pickup_lng'   => $pLng,
                'dropoff_lat'  => $dLat,
                'dropoff_lng'  => $dLng,
                'vehicle_type' => $vType,
            ]);

            if (!empty($resp['ok']) && !empty($resp['body']['data']['in_coverage'])) {
                $d = $resp['body']['data'];
                $rates[] = [
                    'code'        => 'maijek',
                    'service'     => (string)($d['service_type'] ?? ($vType === 'mobil' ? 'mai_send_mobil' : 'mai_send_motor')),
                    'name'        => (string)($d['service_name'] ?? $label),
                    'category'    => 'instant',
                    'fee'         => (float)($d['shipping_fee'] ?? 0),
                    'distance_km' => (float)($d['distance_km'] ?? 0),
                    'etd'         => ((int)($d['duration_minutes'] ?? 20)) . ' mnt (Instan)',
                ];
            }
        }
        return $rates;
    }

    public function createShipment(array $payload): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'message' => 'API Key Maijek belum diatur di Pengaturan LopiShop.'];
        }
        $resp = $this->request('POST', '/create', $payload);
        if (!empty($resp['ok']) && !empty($resp['body']['data'])) {
            return [
                'ok'      => true,
                'message' => (string)($resp['body']['message'] ?? 'Kurir Maijek berhasil dipanggil.'),
                'data'    => $resp['body']['data'],
            ];
        }
        return [
            'ok'      => false,
            'message' => (string)($resp['body']['message'] ?? 'Gagal memanggil kurir Maijek (HTTP ' . ($resp['http_code'] ?? 0) . ').'),
            'raw'     => $resp['body'] ?? null,
        ];
    }

    public function trackShipment(string $trackingCode): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'message' => 'API Key Maijek belum diatur.'];
        }
        $resp = $this->request('GET', '/track/' . urlencode($trackingCode));
        if (!empty($resp['ok']) && !empty($resp['body']['data'])) {
            return ['ok' => true, 'data' => $resp['body']['data']];
        }
        return ['ok' => false, 'message' => (string)($resp['body']['message'] ?? 'Tracking tidak ditemukan.')];
    }

    public function cancelShipment(string $trackingCode, string $reason = ''): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'message' => 'API Key Maijek belum diatur.'];
        }
        $resp = $this->request('POST', '/cancel', [
            'tracking_code' => $trackingCode,
            'reason'        => $reason,
        ]);
        return [
            'ok'      => !empty($resp['ok']),
            'message' => (string)($resp['body']['message'] ?? 'Gagal membatalkan pengiriman.'),
        ];
    }

    private function request(string $method, string $path, ?array $body = null): array
    {
        $url = $this->apiUrl . $path;
        try {
            $ch = curl_init($url);
            $opts = [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 8,
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_HTTPHEADER     => [
                    'Accept: application/json',
                    'Content-Type: application/json',
                    'X-API-Key: ' . $this->apiKey,
                ],
            ];
            if (strtoupper($method) === 'POST') {
                $opts[CURLOPT_POST] = true;
                $opts[CURLOPT_POSTFIELDS] = json_encode($body ?? []);
            }
            if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
                $opts[CURLOPT_SSL_VERIFYPEER] = false;
                $opts[CURLOPT_SSL_VERIFYHOST] = 0;
            }
            curl_setopt_array($ch, $opts);
            $raw = curl_exec($ch);
            $curlErr = curl_error($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($raw === false && $curlErr !== '') {
                log_message('error', 'MaijekCourierProvider cURL error: ' . $curlErr);
            }

            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            return [
                'ok'        => ($httpCode >= 200 && $httpCode < 300),
                'http_code' => $httpCode,
                'body'      => is_array($decoded) ? $decoded : null,
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'http_code' => 0, 'body' => ['message' => $e->getMessage()]];
        }
    }
}
