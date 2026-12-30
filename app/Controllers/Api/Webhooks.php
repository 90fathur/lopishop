<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\Shipping\MaijekCourierProvider;
use Config\Database;

class Webhooks extends BaseController
{
    /**
     * Webhook Receiver Resmi dari Server Maijek
     * POST /api/webhooks/maijek
     * Header: X-Maijek-Signature: sha256=<HMAC-SHA256>
     */
    public function maijek()
    {
        $rawBody = (string)$this->request->getBody();
        $sigHeader = trim((string)$this->request->getHeaderLine('X-Maijek-Signature'));
        $eventHeader = trim((string)$this->request->getHeaderLine('X-Maijek-Event'));

        $provider = new MaijekCourierProvider();
        $secret = $provider->getWebhookSecret();

        $sigValid = false;
        if ($secret !== '' && $sigHeader !== '') {
            $expected = 'sha256=' . hash_hmac('sha256', $rawBody, $secret);
            $sigValid = hash_equals($expected, $sigHeader);
        }

        $db = Database::connect();
        $payload = json_decode($rawBody, true);
        if (!is_array($payload)) {
            $this->logWebhook($db, $eventHeader ?: 'invalid_json', false, $rawBody, 'Invalid JSON');
            return $this->response->setJSON(['status' => 400, 'message' => 'Invalid JSON'])->setStatusCode(400);
        }

        if ($secret !== '' && !$sigValid) {
            $this->logWebhook($db, (string)($payload['event'] ?? $eventHeader), false, $rawBody, 'Invalid signature');
            return $this->response->setJSON(['status' => 401, 'message' => 'Invalid signature'])->setStatusCode(401);
        }

        $event = (string)($payload['event'] ?? $eventHeader);
        $trackingCode = (string)($payload['tracking_code'] ?? '');
        $externalRef = (string)($payload['external_order_ref'] ?? '');
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $status = (string)($data['status'] ?? '');

        $shipment = null;
        if ($trackingCode !== '') {
            $shipment = $db->table('shipments')->where('tracking_code', $trackingCode)->get()->getRowArray();
        }
        if (!$shipment && $externalRef !== '') {
            $shipment = $db->table('shipments')->where('external_ref', $externalRef)->get()->getRowArray();
        }

        if ($shipment) {
            $updateShip = [
                'last_event'   => $event,
                'last_payload' => substr($rawBody, 0, 4000),
                'updated_at'   => date('Y-m-d H:i:s'),
            ];
            if ($status !== '') {
                $updateShip['status'] = $status;
            }
            if (!empty($data['driver']) && is_array($data['driver'])) {
                $drv = $data['driver'];
                $updateShip['driver_name']  = (string)($drv['name'] ?? $shipment['driver_name']);
                $updateShip['driver_phone'] = (string)($drv['phone'] ?? $shipment['driver_phone']);
                $updateShip['driver_plate'] = (string)($drv['vehicle_plate'] ?? $shipment['driver_plate']);
                $updateShip['driver_lat']   = $drv['latitude'] ?? $shipment['driver_lat'];
                $updateShip['driver_lng']   = $drv['longitude'] ?? $shipment['driver_lng'];
            }
            if (!empty($data['proof_of_pickup_url'])) {
                $updateShip['proof_pickup_url'] = (string)$data['proof_of_pickup_url'];
            }
            if (!empty($data['proof_of_delivery_url'])) {
                $updateShip['proof_delivery_url'] = (string)$data['proof_of_delivery_url'];
            }
            if (($data['proof_type'] ?? '') === 'pickup' && !empty($data['proof_url'])) {
                $updateShip['proof_pickup_url'] = (string)$data['proof_url'];
            }
            if (($data['proof_type'] ?? '') === 'delivery' && !empty($data['proof_url'])) {
                $updateShip['proof_delivery_url'] = (string)$data['proof_url'];
            }

            $db->table('shipments')->where('id', (int)$shipment['id'])->update($updateShip);

            // Sinkronkan status order LopiShop
            $orderStatusMap = [
                'accepted'    => 'driver_assigned',
                'arrived'     => 'picking_up',
                'in_progress' => 'shipped',
                'completed'   => 'completed',
                'cancelled'   => 'cancelled',
            ];
            if (isset($orderStatusMap[$status])) {
                $db->table('orders')->where('id', (int)$shipment['order_id'])->update([
                    'order_status' => $orderStatusMap[$status],
                    'updated_at'   => date('Y-m-d H:i:s'),
                ]);
            }
        }

        $this->logWebhook($db, $event, $sigValid || $secret === '', $rawBody, $shipment ? 'Updated shipment #' . $shipment['id'] : 'Shipment not found');
        return $this->response->setJSON(['status' => 200, 'message' => 'Webhook received']);
    }

    private function logWebhook($db, string $event, bool $valid, string $payload, string $note): void
    {
        try {
            if ($db->tableExists('webhook_logs')) {
                $db->table('webhook_logs')->insert([
                    'provider'        => 'maijek',
                    'event'           => $event,
                    'signature_valid' => $valid ? 1 : 0,
                    'payload'         => substr($payload, 0, 4000),
                    'response_note'   => $note,
                    'created_at'      => date('Y-m-d H:i:s'),
                ]);
            }
        } catch (\Throwable $e) {
        }
    }
}
