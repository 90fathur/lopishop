<?php

namespace App\Libraries;

use Config\Database;

/**
 * Layanan Notifikasi WhatsApp Otomatis LopiShop via CloudChat (sama seperti Maijek).
 * Endpoint: https://app.cloudchat.id/api/public/v1/messages
 */
class CloudChatService
{
    private bool $enabled = false;
    private string $apiKey = '';
    private string $adminPhone = '';

    public function __construct()
    {
        try {
            $db = Database::connect();
            if ($db->tableExists('settings')) {
                $rows = $db->table('settings')
                    ->whereIn('setting_key', ['cloudchat_enabled', 'cloudchat_api_key', 'admin_wa_phone'])
                    ->get()
                    ->getResultArray();
                foreach ($rows as $r) {
                    if ($r['setting_key'] === 'cloudchat_enabled') $this->enabled = trim((string)$r['setting_value']) === '1';
                    if ($r['setting_key'] === 'cloudchat_api_key') $this->apiKey = trim((string)$r['setting_value']);
                    if ($r['setting_key'] === 'admin_wa_phone') $this->adminPhone = trim((string)$r['setting_value']);
                }
            }
        } catch (\Throwable $e) {
        }
    }

    public function isConfigured(): bool
    {
        return $this->enabled && $this->apiKey !== '';
    }

    public function getAdminPhone(): string
    {
        return $this->adminPhone;
    }

    public static function normalizePhone(string $phone): string
    {
        $clean = preg_replace('/\D+/', '', $phone) ?: '';
        if ($clean === '') return '';
        if (str_starts_with($clean, '0')) {
            return '62' . substr($clean, 1);
        }
        if (str_starts_with($clean, '8')) {
            return '62' . $clean;
        }
        return $clean;
    }

    public function sendText(string $phone, string $message, bool $force = false): array
    {
        if (!$force && !$this->enabled) {
            return ['ok' => false, 'message' => 'Notifikasi CloudChat belum diaktifkan.'];
        }
        if ($this->apiKey === '') {
            return ['ok' => false, 'message' => 'CloudChat API Key belum diisi di Pengaturan.'];
        }
        $to = self::normalizePhone($phone);
        if ($to === '') {
            return ['ok' => false, 'message' => 'Nomor WhatsApp tujuan tidak valid.'];
        }

        $payload = [
            'channel' => 'whatsapp',
            'type'    => 'text',
            'to'      => $to,
            'content' => ['text' => $message],
        ];

        $resp = $this->postJson('https://app.cloudchat.id/api/public/v1/messages', $payload);
        if ($resp['ok']) {
            return ['ok' => true, 'message' => 'Pesan WhatsApp terkirim ke ' . $to];
        }

        // Fallback Meta API endpoint (sama seperti Maijek)
        $meta = $this->postJson('https://app.cloudchat.id/api/public/v1/meta/messages', $payload);
        if ($meta['ok']) {
            return ['ok' => true, 'message' => 'Pesan WhatsApp terkirim (Meta API) ke ' . $to];
        }

        return ['ok' => false, 'message' => $resp['message'] ?: 'Gagal mengirim pesan CloudChat.'];
    }

    private function postJson(string $url, array $body): array
    {
        try {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode($body),
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $this->apiKey,
                ],
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_TIMEOUT        => 12,
                CURLOPT_CONNECTTIMEOUT => 5,
            ]);
            $raw = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);

            if ($code === 200 || $code === 201) {
                $d = json_decode((string)$raw, true);
                if (is_array($d) && !isset($d['error']) && (!isset($d['success']) || $d['success'] !== false)) {
                    return ['ok' => true, 'message' => 'ok'];
                }
            }
            return ['ok' => false, 'message' => "HTTP {$code}: " . ($err ?: (string)$raw)];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }
}
