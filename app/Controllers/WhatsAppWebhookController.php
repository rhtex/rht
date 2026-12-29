<?php

namespace App\Controllers;

use App\Libraries\WhatsAppMetaService;
use App\Models\WhatsAppMessageModel;

/**
 * Official Meta WhatsApp Business Cloud API Webhook receiver.
 *
 * Configure in Meta App Dashboard → WhatsApp → Configuration → Webhook:
 *   Callback URL: https://your-domain/webhook/whatsapp
 *   Verify Token: same value saved in Settings → Integrations → WhatsApp Meta API
 *   Subscribed field: messages
 */
class WhatsAppWebhookController extends BaseController
{
    /**
     * GET /webhook/whatsapp — Meta Webhook verification challenge.
     */
    public function verify()
    {
        $mode      = (string) ($this->request->getGet('hub_mode') ?? $this->request->getGet('hub.mode') ?? '');
        $token     = (string) ($this->request->getGet('hub_verify_token') ?? $this->request->getGet('hub.verify_token') ?? '');
        $challenge = (string) ($this->request->getGet('hub_challenge') ?? $this->request->getGet('hub.challenge') ?? '');

        $meta = new WhatsAppMetaService();
        $cfg  = $meta->getConfig();
        $expectedToken = trim((string) ($cfg['whatsapp_webhook_verify_token'] ?? ''));

        if ($mode === 'subscribe' && $expectedToken !== '' && hash_equals($expectedToken, $token)) {
            return $this->response->setStatusCode(200)->setBody($challenge);
        }

        return $this->response->setStatusCode(403)->setBody('Verification failed.');
    }

    /**
     * POST /webhook/whatsapp — Receives incoming messages and delivery/read status updates.
     */
    public function receive()
    {
        $rawBody = (string) $this->request->getBody();

        // Optional HMAC-SHA256 verification when Meta App Secret is configured
        $meta = new WhatsAppMetaService();
        $cfg  = $meta->getConfig();
        $appSecret = trim((string) ($cfg['whatsapp_app_secret'] ?? ''));

        if ($appSecret !== '') {
            $sigHeader = (string) $this->request->getHeaderLine('X-Hub-Signature-256');
            $expected  = 'sha256=' . hash_hmac('sha256', $rawBody, $appSecret);
            if ($sigHeader === '' || !hash_equals($expected, $sigHeader)) {
                log_message('warning', 'WhatsApp webhook signature mismatch.');
                return $this->response->setStatusCode(403)->setJSON(['error' => 'Invalid signature']);
            }
        }

        $payload = json_decode($rawBody, true);
        if (!is_array($payload) || empty($payload['entry'])) {
            return $this->response->setStatusCode(200)->setJSON(['status' => 'ignored']);
        }

        $model = new WhatsAppMessageModel();
        if (!$model->tableReady()) {
            return $this->response->setStatusCode(200)->setJSON(['status' => 'table_not_ready']);
        }

        foreach ($payload['entry'] as $entry) {
            foreach (($entry['changes'] ?? []) as $change) {
                if (($change['field'] ?? '') !== 'messages') {
                    continue;
                }
                $value = $change['value'] ?? [];

                // Map contact profile names by wa_id
                $contactNames = [];
                foreach (($value['contacts'] ?? []) as $c) {
                    $waId = preg_replace('/\D+/', '', (string) ($c['wa_id'] ?? ''));
                    if ($waId !== '') {
                        $contactNames[$waId] = trim((string) ($c['profile']['name'] ?? ''));
                    }
                }

                // Handle inbound messages
                foreach (($value['messages'] ?? []) as $msg) {
                    $from = preg_replace('/\D+/', '', (string) ($msg['from'] ?? ''));
                    if ($from === '') {
                        continue;
                    }
                    $waMsgId = (string) ($msg['id'] ?? '');
                    $type    = (string) ($msg['type'] ?? 'text');
                    $tsRaw   = isset($msg['timestamp']) && is_numeric($msg['timestamp']) ? (int) $msg['timestamp'] : time();
                    $body    = $this->extractMessageBody($msg, $type);

                    $name = $model->resolveContactName($from) ?: ($contactNames[$from] ?? null);

                    $model->logMessage([
                        'wa_message_id'     => $waMsgId,
                        'contact_phone'     => $from,
                        'contact_name'      => $name,
                        'direction'         => 'inbound',
                        'message_type'      => $type,
                        'body'              => $body,
                        'status'            => 'received',
                        'is_read'           => 0,
                        'meta_payload'      => json_encode($msg),
                        'message_timestamp' => date('Y-m-d H:i:s', $tsRaw),
                    ]);
                }

                // Handle outbound delivery/read/failed status updates
                foreach (($value['statuses'] ?? []) as $st) {
                    $stId     = (string) ($st['id'] ?? '');
                    $stStatus = (string) ($st['status'] ?? '');
                    if ($stId === '' || $stStatus === '') {
                        continue;
                    }
                    $errText = null;
                    if ($stStatus === 'failed' && !empty($st['errors'][0])) {
                        $err = $st['errors'][0];
                        $errText = trim(($err['title'] ?? 'Failed') . ': ' . ($err['message'] ?? ($err['error_data']['details'] ?? '')));
                    }
                    $model->updateStatusByWaId($stId, $stStatus, $errText);
                }
            }
        }

        return $this->response->setStatusCode(200)->setJSON(['status' => 'ok']);
    }

    /**
     * Extract human-readable text body from any Meta inbound message object.
     */
    protected function extractMessageBody(array $msg, string $type): string
    {
        return match ($type) {
            'text'        => (string) ($msg['text']['body'] ?? ''),
            'button'      => (string) ($msg['button']['text'] ?? '[Button reply]'),
            'interactive' => (string) (
                $msg['interactive']['button_reply']['title']
                ?? $msg['interactive']['list_reply']['title']
                ?? '[Interactive reply]'
            ),
            'image'       => trim('[Image]' . (!empty($msg['image']['caption']) ? ' ' . $msg['image']['caption'] : '')),
            'video'       => trim('[Video]' . (!empty($msg['video']['caption']) ? ' ' . $msg['video']['caption'] : '')),
            'audio'       => '[Audio message]',
            'sticker'     => '[Sticker]',
            'document'    => trim('[Document: ' . ($msg['document']['filename'] ?? 'file') . ']' . (!empty($msg['document']['caption']) ? ' ' . $msg['document']['caption'] : '')),
            'location'    => trim('[Location: ' . ($msg['location']['name'] ?? '') . ' ' . ($msg['location']['latitude'] ?? '') . ',' . ($msg['location']['longitude'] ?? '') . ']'),
            'contacts'    => '[Shared contact]',
            'reaction'    => '[Reaction: ' . ($msg['reaction']['emoji'] ?? '') . ']',
            default       => "[{$type} message]",
        };
    }
}
