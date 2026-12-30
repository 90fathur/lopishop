<?php

namespace App\Libraries;

use Config\Database;

/**
 * Integrasi QRIS Dinamis NotivGo (Opsi 1):
 * - Menggunakan POST /v1/generate & GET /v1/orders/{order_ref}
 * - Tidak mengubah webhook Maijek sama sekali (auto-cek status via API polling).
 */
class NotivgoPayment
{
    private string $baseUrl = 'https://portal.notivgo.com';
    private string $apiKey = '';
    private ?int $qrisId = 14;
    private bool $enabled = false;

    public function __construct()
    {
        try {
            $db = Database::connect();
            if ($db->tableExists('settings')) {
                $rows = $db->table('settings')
                    ->whereIn('setting_key', ['notivgo_enabled', 'notivgo_api_key', 'notivgo_qris_id'])
                    ->get()
                    ->getResultArray();
                foreach ($rows as $r) {
                    if ($r['setting_key'] === 'notivgo_enabled') {
                        $this->enabled = trim((string)$r['setting_value']) === '1';
                    } elseif ($r['setting_key'] === 'notivgo_api_key') {
                        $this->apiKey = trim((string)$r['setting_value']);
                    } elseif ($r['setting_key'] === 'notivgo_qris_id') {
                        $val = trim((string)$r['setting_value']);
                        $this->qrisId = ($val !== '' && is_numeric($val) && (int)$val > 0) ? (int)$val : null;
                    }
                }
            }
        } catch (\Throwable $e) {
        }
    }

    public function isAvailable(): bool
    {
        return $this->enabled && $this->apiKey !== '';
    }

    public function generateQris(string $orderRef, int $amount, string $note = '', int $expiresIn = 900): array
    {
        if ($this->apiKey === '') {
            return ['ok' => false, 'message' => 'NotivGo API Key belum diisi di Pengaturan Admin.'];
        }

        $payload = [
            'order_ref'    => $orderRef,
            'amount'       => max(1, (int)round($amount)),
            'currency'     => 'IDR',
            'format'       => 'png',
            'create_order' => true,
            'expires_in'   => $expiresIn,
            'note'         => mb_substr($note, 0, 200),
        ];
        if ($this->qrisId !== null && $this->qrisId > 0) {
            $payload['qris_id'] = $this->qrisId;
        }

        $resp = $this->http('POST', '/v1/generate', $payload);
        if ((empty($resp['ok']) || empty($resp['data']['qris_payload'])) && isset($payload['qris_id'])) {
            unset($payload['qris_id']);
            $resp = $this->http('POST', '/v1/generate', $payload);
        }

        if (!empty($resp['ok']) && !empty($resp['data']['qris_payload'])) {
            $d = $resp['data'];
            return [
                'ok'              => true,
                'order_ref'       => (string)($d['order_ref'] ?? $orderRef),
                'qris_payload'    => (string)$d['qris_payload'],
                'qris_png_base64' => $d['qris_png_base64'] ?? null,
                'expires_at'      => date('Y-m-d H:i:s', is_numeric($d['expires_at'] ?? null) ? (int)$d['expires_at'] : (time() + $expiresIn)),
            ];
        }

        return [
            'ok'      => false,
            'message' => (string)($resp['data']['message'] ?? $resp['data']['error'] ?? 'Gagal membuat QRIS NotivGo (HTTP ' . ($resp['http_code'] ?? 0) . ').'),
        ];
    }

    public function checkStatus(string $orderRef): array
    {
        if ($this->apiKey === '') {
            return ['ok' => false, 'status' => 'error', 'message' => 'API Key kosong'];
        }
        $resp = $this->http('GET', '/v1/orders/' . urlencode($orderRef));
        if (!empty($resp['ok']) && is_array($resp['data'])) {
            $d = $resp['data'];
            return [
                'ok'       => true,
                'status'   => strtolower((string)($d['status'] ?? 'open')),
                'paid_at'  => $d['paid_at'] ?? null,
                'paid_via' => $d['paid_via'] ?? null,
                'amount'   => (int)($d['amount'] ?? 0),
            ];
        }
        return ['ok' => false, 'status' => 'unknown', 'message' => 'Status belum tersedia.'];
    }

    private function http(string $method, string $path, ?array $payload = null): array
    {
        $ch = curl_init($this->baseUrl . $path);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $this->apiKey,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
        ];
        if (strtoupper($method) === 'POST') {
            $opts[CURLOPT_POST] = true;
            $opts[CURLOPT_POSTFIELDS] = json_encode($payload ?? []);
        }
        if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
            $opts[CURLOPT_SSL_VERIFYPEER] = false;
            $opts[CURLOPT_SSL_VERIFYHOST] = 0;
        }
        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            return ['ok' => false, 'http_code' => 0, 'data' => ['message' => $err]];
        }
        return [
            'ok'        => ($code >= 200 && $code < 300),
            'http_code' => $code,
            'data'      => json_decode($raw, true) ?: [],
        ];
    }
}
