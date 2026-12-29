<?php

namespace App\Libraries;

use App\Models\SettingModel;

class WhatsAppMetaService
{
    public const DEFAULT_API_VERSION = 'v22.0';
    public const DEFAULT_COUNTRY_CODE = '91';
    public const DEFAULT_TEMPLATE_LANG = 'en_US';

    protected SettingModel $settingModel;

    public function __construct()
    {
        $this->settingModel = new SettingModel();
    }

    /**
     * Load Meta WhatsApp Cloud API configuration from settings table.
     */
    public function getConfig(): array
    {
        $keys = [
            'whatsapp_enabled',
            'whatsapp_api_version',
            'whatsapp_phone_number_id',
            'whatsapp_waba_id',
            'whatsapp_access_token',
            'whatsapp_default_country_code',
            'whatsapp_default_template_lang',
            'whatsapp_webhook_verify_token',
            'whatsapp_app_secret',
        ];

        $rows = $this->settingModel->whereIn('setting_key', $keys)->findAll();
        $map = [];
        foreach ($rows as $row) {
            $map[$row['setting_key']] = (string) ($row['setting_value'] ?? '');
        }

        return [
            'whatsapp_enabled'              => $map['whatsapp_enabled'] ?? '0',
            'whatsapp_api_version'          => ($map['whatsapp_api_version'] ?? '') !== '' ? $map['whatsapp_api_version'] : self::DEFAULT_API_VERSION,
            'whatsapp_phone_number_id'      => trim($map['whatsapp_phone_number_id'] ?? ''),
            'whatsapp_waba_id'              => trim($map['whatsapp_waba_id'] ?? ''),
            'whatsapp_access_token'         => trim($map['whatsapp_access_token'] ?? ''),
            'whatsapp_default_country_code' => trim($map['whatsapp_default_country_code'] ?? '') !== '' ? preg_replace('/\D+/', '', $map['whatsapp_default_country_code']) : self::DEFAULT_COUNTRY_CODE,
            'whatsapp_default_template_lang' => trim($map['whatsapp_default_template_lang'] ?? '') !== '' ? trim($map['whatsapp_default_template_lang']) : self::DEFAULT_TEMPLATE_LANG,
            'whatsapp_webhook_verify_token' => trim($map['whatsapp_webhook_verify_token'] ?? ''),
            'whatsapp_app_secret'           => trim($map['whatsapp_app_secret'] ?? ''),
        ];
    }

    /**
     * List of supported Meta Graph API versions for the dropdown.
     */
    public static function getSupportedApiVersions(): array
    {
        return ['v22.0', 'v21.0', 'v20.0', 'v19.0'];
    }

    public function isConfigured(?array $config = null): bool
    {
        $cfg = $config ?? $this->getConfig();
        return $cfg['whatsapp_phone_number_id'] !== '' && $cfg['whatsapp_access_token'] !== '';
    }

    public function isEnabled(?array $config = null): bool
    {
        $cfg = $config ?? $this->getConfig();
        return $cfg['whatsapp_enabled'] === '1' && $this->isConfigured($cfg);
    }

    /**
     * Normalize a phone number to E.164 digits-only format required by Meta Cloud API.
     */
    public function formatPhone(string $phone, ?string $defaultCountryCode = null): string
    {
        $digits = preg_replace('/\D+/', '', $phone);
        if ($digits === '' || $digits === null) {
            return '';
        }

        // Remove leading international prefix 00
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        // Remove single leading trunk zero on 11-digit numbers (e.g. 09876543210)
        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        $cc = $defaultCountryCode ?? $this->getConfig()['whatsapp_default_country_code'];
        $cc = preg_replace('/\D+/', '', (string) $cc) ?: self::DEFAULT_COUNTRY_CODE;

        if (strlen($digits) === 10) {
            $digits = $cc . $digits;
        }

        return $digits;
    }

    /**
     * Build Graph API endpoint URL.
     */
    protected function buildUrl(string $path, ?array $config = null): string
    {
        $cfg = $config ?? $this->getConfig();
        $version = ltrim(trim($cfg['whatsapp_api_version'] ?: self::DEFAULT_API_VERSION), '/');
        return 'https://graph.facebook.com/' . $version . '/' . ltrim($path, '/');
    }

    /**
     * Execute an HTTP request against the official Meta Graph API.
     */
    protected function request(string $method, string $path, array $options = [], ?array $config = null): array
    {
        $cfg = $config ?? $this->getConfig();
        $token = $cfg['whatsapp_access_token'];

        if ($token === '') {
            return [
                'success' => false,
                'status'  => 0,
                'message' => 'Meta Access Token is not configured.',
                'data'    => null,
            ];
        }

        $url = $this->buildUrl($path, $cfg);
        if (!empty($options['query']) && is_array($options['query'])) {
            $url .= '?' . http_build_query($options['query']);
        }

        $headers = [
            'Authorization: Bearer ' . $token,
            'Accept: application/json',
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

        $upperMethod = strtoupper($method);
        if ($upperMethod === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if (!empty($options['multipart']) && is_array($options['multipart'])) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $options['multipart']);
            } elseif (isset($options['json'])) {
                $headers[] = 'Content-Type: application/json';
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($options['json']));
            }
        } elseif ($upperMethod !== 'GET') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $upperMethod);
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $raw = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            return [
                'success' => false,
                'status'  => 0,
                'message' => 'Network error connecting to Meta API: ' . ($curlError ?: 'Unknown error'),
                'data'    => null,
            ];
        }

        $decoded = json_decode($raw, true);
        if ($httpCode >= 200 && $httpCode < 300) {
            return [
                'success' => true,
                'status'  => $httpCode,
                'message' => 'OK',
                'data'    => is_array($decoded) ? $decoded : $raw,
            ];
        }

        $errObj = is_array($decoded) && isset($decoded['error']) && is_array($decoded['error']) ? $decoded['error'] : [];
        $errMsg = $errObj['error_user_msg']
            ?? $errObj['message']
            ?? ('Meta API returned HTTP ' . $httpCode);
        if (!empty($errObj['code'])) {
            $errMsg .= ' (Code ' . $errObj['code'] . ')';
        }

        return [
            'success' => false,
            'status'  => $httpCode,
            'message' => $errMsg,
            'data'    => is_array($decoded) ? $decoded : $raw,
        ];
    }

    /**
     * Test connectivity by querying the configured Phone Number ID metadata.
     */
    public function testConnection(): array
    {
        $cfg = $this->getConfig();
        if (!$this->isConfigured($cfg)) {
            return [
                'success' => false,
                'message' => 'Please configure Phone Number ID and Permanent Access Token first.',
            ];
        }

        $res = $this->request('GET', $cfg['whatsapp_phone_number_id'], [
            'query' => [
                'fields' => 'id,display_phone_number,verified_name,quality_rating,code_verification_status',
            ],
        ], $cfg);

        if (!$res['success']) {
            return [
                'success' => false,
                'message' => 'Meta API connection failed: ' . $res['message'],
                'details' => $res['data'],
            ];
        }

        $info = is_array($res['data']) ? $res['data'] : [];
        $name = $info['verified_name'] ?? 'Unknown Business';
        $phone = $info['display_phone_number'] ?? $cfg['whatsapp_phone_number_id'];
        $quality = $info['quality_rating'] ?? 'N/A';

        return [
            'success' => true,
            'message' => "Connected to Meta WhatsApp API! Business: {$name} ({$phone}) · Quality: {$quality}",
            'details' => $info,
        ];
    }

    /**
     * Fetch message templates from the WhatsApp Business Account (WABA).
     */
    public function getMessageTemplates(int $limit = 50): array
    {
        $cfg = $this->getConfig();
        if ($cfg['whatsapp_waba_id'] === '' || $cfg['whatsapp_access_token'] === '') {
            return [
                'success'   => false,
                'message'   => 'Please configure WhatsApp Business Account ID (WABA ID) and Access Token to load templates.',
                'templates' => [],
            ];
        }

        $res = $this->request('GET', $cfg['whatsapp_waba_id'] . '/message_templates', [
            'query' => [
                'fields' => 'name,status,language,category',
                'limit'  => max(1, min(100, $limit)),
            ],
        ], $cfg);

        if (!$res['success']) {
            return [
                'success'   => false,
                'message'   => 'Failed to fetch templates: ' . $res['message'],
                'templates' => [],
            ];
        }

        $templates = $res['data']['data'] ?? [];
        return [
            'success'   => true,
            'message'   => 'Loaded ' . count($templates) . ' template(s).',
            'templates' => is_array($templates) ? $templates : [],
        ];
    }

    /**
     * Send a plain text WhatsApp message (works within 24h customer service window).
     */
    public function sendText(string $to, string $message, bool $previewUrl = false): array
    {
        $cfg = $this->getConfig();
        if (!$this->isConfigured($cfg)) {
            return ['success' => false, 'message' => 'WhatsApp Meta API is not configured.'];
        }

        $formattedTo = $this->formatPhone($to, $cfg['whatsapp_default_country_code']);
        if ($formattedTo === '') {
            return ['success' => false, 'message' => 'Invalid recipient phone number.'];
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type'    => 'individual',
            'to'                => $formattedTo,
            'type'              => 'text',
            'text'              => [
                'preview_url' => $previewUrl,
                'body'        => $message,
            ],
        ];

        $res = $this->request('POST', $cfg['whatsapp_phone_number_id'] . '/messages', [
            'json' => $payload,
        ], $cfg);

        if (!$res['success']) {
            $this->logOutbound($formattedTo, 'text', $message, 'failed', null, $res['message'] ?? null, $payload);
            return [
                'success' => false,
                'message' => 'Failed to send WhatsApp message: ' . $res['message'],
                'details' => $res['data'],
            ];
        }

        $messageId = (string) ($res['data']['messages'][0]['id'] ?? '');
        $this->logOutbound($formattedTo, 'text', $message, 'sent', $messageId, null, $res['data']);
        return [
            'success'    => true,
            'message'    => 'WhatsApp text message sent successfully.',
            'message_id' => $messageId,
            'to'         => $formattedTo,
            'details'    => $res['data'],
        ];
    }

    /**
     * Send an approved WhatsApp Template message via Meta Cloud API.
     */
    public function sendTemplate(string $to, string $templateName, ?string $languageCode = null, array $components = []): array
    {
        $cfg = $this->getConfig();
        if (!$this->isConfigured($cfg)) {
            return ['success' => false, 'message' => 'WhatsApp Meta API is not configured.'];
        }

        $formattedTo = $this->formatPhone($to, $cfg['whatsapp_default_country_code']);
        if ($formattedTo === '') {
            return ['success' => false, 'message' => 'Invalid recipient phone number.'];
        }

        $templateName = trim($templateName);
        if ($templateName === '') {
            return ['success' => false, 'message' => 'Template name is required.'];
        }

        $lang = trim((string) $languageCode);
        if ($lang === '') {
            $lang = $cfg['whatsapp_default_template_lang'];
        }

        $templatePayload = [
            'name'     => $templateName,
            'language' => [
                'code' => $lang,
            ],
        ];
        if (!empty($components)) {
            $templatePayload['components'] = $components;
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'to'                => $formattedTo,
            'type'              => 'template',
            'template'          => $templatePayload,
        ];

        $res = $this->request('POST', $cfg['whatsapp_phone_number_id'] . '/messages', [
            'json' => $payload,
        ], $cfg);

        $paramSummary = [];
        foreach ($components as $comp) {
            if (($comp['type'] ?? '') === 'body' && !empty($comp['parameters'])) {
                foreach ($comp['parameters'] as $p) {
                    if (isset($p['text'])) {
                        $paramSummary[] = (string) $p['text'];
                    }
                }
            }
        }
        $tplBody = "[Template: {$templateName}]" . (!empty($paramSummary) ? ' ' . implode(' | ', $paramSummary) : '');

        if (!$res['success']) {
            $this->logOutbound($formattedTo, 'template', $tplBody, 'failed', null, $res['message'] ?? null, $payload);
            return [
                'success' => false,
                'message' => 'Failed to send template message: ' . $res['message'],
                'details' => $res['data'],
            ];
        }

        $messageId = (string) ($res['data']['messages'][0]['id'] ?? '');
        $this->logOutbound($formattedTo, 'template', $tplBody, 'sent', $messageId, null, $res['data']);
        return [
            'success'    => true,
            'message'    => "Template '{$templateName}' sent successfully.",
            'message_id' => $messageId,
            'to'         => $formattedTo,
            'details'    => $res['data'],
        ];
    }

    /**
     * Upload a local media file (e.g. PDF invoice/payment advice) to Meta Cloud API.
     */
    public function uploadMedia(string $filePath, string $mimeType = 'application/pdf', ?string $filename = null): array
    {
        $cfg = $this->getConfig();
        if (!$this->isConfigured($cfg)) {
            return ['success' => false, 'message' => 'WhatsApp Meta API is not configured.'];
        }

        if (!is_file($filePath) || !is_readable($filePath)) {
            return ['success' => false, 'message' => 'Media file not found or unreadable.'];
        }

        $cfile = new \CURLFile($filePath, $mimeType, $filename ?: basename($filePath));
        $res = $this->request('POST', $cfg['whatsapp_phone_number_id'] . '/media', [
            'multipart' => [
                'messaging_product' => 'whatsapp',
                'type'              => $mimeType,
                'file'              => $cfile,
            ],
        ], $cfg);

        if (!$res['success'] || empty($res['data']['id'])) {
            return [
                'success' => false,
                'message' => 'Failed to upload media to Meta API: ' . $res['message'],
                'details' => $res['data'],
            ];
        }

        return [
            'success'  => true,
            'media_id' => (string) $res['data']['id'],
            'message'  => 'Media uploaded successfully.',
        ];
    }

    /**
     * Send a document (e.g. PDF) using either a Meta media_id or a public URL.
     */
    public function sendDocument(string $to, string $mediaIdOrLink, string $filename = 'document.pdf', string $caption = '', bool $isLink = false): array
    {
        $cfg = $this->getConfig();
        if (!$this->isConfigured($cfg)) {
            return ['success' => false, 'message' => 'WhatsApp Meta API is not configured.'];
        }

        $formattedTo = $this->formatPhone($to, $cfg['whatsapp_default_country_code']);
        if ($formattedTo === '') {
            return ['success' => false, 'message' => 'Invalid recipient phone number.'];
        }

        $document = [
            'filename' => $filename,
        ];
        if ($isLink) {
            $document['link'] = $mediaIdOrLink;
        } else {
            $document['id'] = $mediaIdOrLink;
        }
        if (trim($caption) !== '') {
            $document['caption'] = $caption;
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type'    => 'individual',
            'to'                => $formattedTo,
            'type'              => 'document',
            'document'          => $document,
        ];

        $res = $this->request('POST', $cfg['whatsapp_phone_number_id'] . '/messages', [
            'json' => $payload,
        ], $cfg);

        $docBody = trim("[Document: {$filename}]" . ($caption !== '' ? "\n{$caption}" : ''));

        if (!$res['success']) {
            $this->logOutbound($formattedTo, 'document', $docBody, 'failed', null, $res['message'] ?? null, $payload, $isLink ? $mediaIdOrLink : null);
            return [
                'success' => false,
                'message' => 'Failed to send document via WhatsApp: ' . $res['message'],
                'details' => $res['data'],
            ];
        }

        $messageId = (string) ($res['data']['messages'][0]['id'] ?? '');
        $this->logOutbound($formattedTo, 'document', $docBody, 'sent', $messageId, null, $res['data'], $isLink ? $mediaIdOrLink : null);
        return [
            'success'    => true,
            'message'    => 'WhatsApp document sent successfully.',
            'message_id' => $messageId,
            'to'         => $formattedTo,
            'details'    => $res['data'],
        ];
    }

    /**
     * Persist outbound message to whatsapp_messages for the ERP WhatsApp Inbox.
     */
    protected function logOutbound(
        string $to,
        string $type,
        string $body,
        string $status,
        ?string $waMessageId = null,
        ?string $errorMessage = null,
        $payload = null,
        ?string $mediaUrl = null
    ): void {
        try {
            $model = new \App\Models\WhatsAppMessageModel();
            if (!$model->tableReady()) {
                return;
            }
            $contactName = $model->resolveContactName($to);
            $userId = null;
            if (function_exists('session')) {
                $uid = session('user_id');
                $userId = is_numeric($uid) ? (int) $uid : null;
            }
            $model->logMessage([
                'wa_message_id'     => $waMessageId,
                'contact_phone'     => $to,
                'contact_name'      => $contactName,
                'direction'         => 'outbound',
                'message_type'      => $type,
                'body'              => $body,
                'media_url'         => $mediaUrl,
                'status'            => $status,
                'error_message'     => $errorMessage,
                'is_read'           => 1,
                'meta_payload'      => $payload !== null ? json_encode($payload) : null,
                'message_timestamp' => date('Y-m-d H:i:s'),
                'created_by'        => $userId,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'WhatsAppMetaService::logOutbound error: ' . $e->getMessage());
        }
    }
}
