<?php

namespace App\Libraries;

/**
 * Pure-PHP Firebase Cloud Messaging (HTTP v1 API) untuk LopiShop.
 * Tidak membutuhkan composer google/apiclient.
 * Letakkan service account JSON dari Firebase Console di root project sebagai:
 *   firebase-adminsdk.json  (atau *firebase-adminsdk*.json)
 */
class FcmService
{
    private ?array $serviceAccount = null;

    public function __construct()
    {
        $candidates = [ROOTPATH . 'firebase-adminsdk.json'];
        $glob = glob(ROOTPATH . '*firebase-adminsdk*.json');
        if (is_array($glob)) {
            $candidates = array_merge($candidates, $glob);
        }
        foreach ($candidates as $file) {
            if (is_file($file)) {
                $data = json_decode((string)file_get_contents($file), true);
                if (is_array($data) && !empty($data['project_id']) && !empty($data['client_email']) && !empty($data['private_key'])) {
                    $this->serviceAccount = $data;
                    break;
                }
            }
        }
    }

    public function isConfigured(): bool
    {
        return $this->serviceAccount !== null;
    }

    private function getAccessToken(): ?string
    {
        if (!$this->serviceAccount) {
            return null;
        }

        $now = time();
        $header = $this->b64url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claim = $this->b64url(json_encode([
            'iss'   => $this->serviceAccount['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud'   => 'https://oauth2.googleapis.com/token',
            'iat'   => $now,
            'exp'   => $now + 3600,
        ]));

        $input = $header . '.' . $claim;
        $signature = '';
        if (!openssl_sign($input, $signature, $this->serviceAccount['private_key'], OPENSSL_ALGO_SHA256)) {
            log_message('error', 'FcmService: gagal sign JWT.');
            return null;
        }
        $jwt = $input . '.' . $this->b64url($signature);

        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_POSTFIELDS     => http_build_query([
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'  => $jwt,
            ]),
            CURLOPT_SSL_VERIFYPEER => !(defined('ENVIRONMENT') && ENVIRONMENT === 'development'),
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);

        $decoded = json_decode((string)$raw, true);
        return !empty($decoded['access_token']) ? (string)$decoded['access_token'] : null;
    }

    public function sendToTopic(string $topic, string $title, string $body, array $data = []): array
    {
        return $this->sendMessage([
            'topic' => $topic,
        ], $title, $body, $data);
    }

    public function sendToToken(string $token, string $title, string $body, array $data = []): array
    {
        $clean = trim($token);
        if ($clean === '') {
            return ['ok' => false, 'message' => 'FCM token kosong.'];
        }
        return $this->sendMessage([
            'token' => $clean,
        ], $title, $body, $data);
    }

    public function sendToUser(int $userId, string $title, string $body, array $data = []): array
    {
        if ($userId <= 0 || !$this->isConfigured()) {
            return ['ok' => false, 'message' => 'Skip FCM user.'];
        }
        try {
            $db = \Config\Database::connect();
            if (!$db->fieldExists('fcm_token', 'users')) {
                return ['ok' => false, 'message' => 'Kolom fcm_token belum ada.'];
            }
            $u = $db->table('users')->select('fcm_token')->where('id', $userId)->get()->getRowArray();
            $tok = trim((string)($u['fcm_token'] ?? ''));
            if ($tok === '') {
                return ['ok' => false, 'message' => 'User belum punya FCM token.'];
            }
            return $this->sendToToken($tok, $title, $body, $data);
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    private function sendMessage(array $target, string $title, string $body, array $data = []): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'message' => 'File firebase-adminsdk.json belum ditaruh di root server LopiShop.'];
        }

        $accessToken = $this->getAccessToken();
        if (!$accessToken) {
            return ['ok' => false, 'message' => 'Gagal mendapatkan access token FCM.'];
        }

        $stringData = [];
        foreach ($data as $k => $v) {
            $stringData[(string)$k] = (string)$v;
        }

        $message = array_merge($target, [
            'notification' => [
                'title' => $title,
                'body'  => $body,
            ],
            'data'    => $stringData,
            'android' => [
                'priority'     => 'high',
                'ttl'          => '86400s',
                'notification' => [
                    'channel_id'              => 'lopishop_signature_sound_v2',
                    'sound'                   => 'lopishop_chime',
                    'default_sound'           => false,
                    'default_vibrate_timings' => true,
                    'notification_priority'   => 'PRIORITY_MAX',
                    'visibility'              => 'PUBLIC',
                ],
            ],
        ]);

        $projectId = $this->serviceAccount['project_id'];
        $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $accessToken,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS     => json_encode(['message' => $message]),
            CURLOPT_SSL_VERIFYPEER => !(defined('ENVIRONMENT') && ENVIRONMENT === 'development'),
        ]);
        $raw = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $decoded = json_decode((string)$raw, true);
        if ($httpCode >= 200 && $httpCode < 300) {
            return ['ok' => true, 'response' => $decoded];
        }
        log_message('error', 'FcmService HTTP ' . $httpCode . ': ' . $raw);
        return ['ok' => false, 'http_code' => $httpCode, 'message' => (string)($decoded['error']['message'] ?? 'Gagal kirim FCM.')];
    }

    private function b64url(string $str): string
    {
        return rtrim(strtr(base64_encode($str), '+/', '-_'), '=');
    }
}
