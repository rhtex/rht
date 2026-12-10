<?php

namespace App\Libraries;

/**
 * Lightweight Telegram Bot API client for sending payment notifications and PDF documents.
 */
class TelegramService
{
    private const API_BASE = 'https://api.telegram.org/bot';

    /**
     * Send a plain/HTML text message via Telegram Bot API sendMessage.
     *
     * @return array{ok: bool, error: ?string, result?: array}
     */
    public static function sendMessage(string $botToken, string $chatId, string $text, string $parseMode = 'HTML'): array
    {
        $botToken = trim($botToken);
        $chatId   = trim($chatId);
        if ($botToken === '' || $chatId === '') {
            return ['ok' => false, 'error' => 'Telegram Bot Token and Chat ID are required.'];
        }

        $payload = [
            'chat_id'    => $chatId,
            'text'       => $text,
            'parse_mode' => $parseMode,
        ];

        return self::request($botToken, 'sendMessage', $payload, false);
    }

    /**
     * Send a PDF/document with an optional caption via Telegram Bot API sendDocument.
     *
     * @return array{ok: bool, error: ?string, result?: array}
     */
    public static function sendDocument(
        string $botToken,
        string $chatId,
        string $fileBinary,
        string $filename,
        string $caption = '',
        string $parseMode = 'HTML'
    ): array {
        $botToken = trim($botToken);
        $chatId   = trim($chatId);
        if ($botToken === '' || $chatId === '') {
            return ['ok' => false, 'error' => 'Telegram Bot Token and Chat ID are required.'];
        }

        $tmpDir = rtrim(WRITEPATH, "\\/") . DIRECTORY_SEPARATOR . 'cache';
        if (!is_dir($tmpDir)) {
            @mkdir($tmpDir, 0755, true);
        }
        $tmpFile = $tmpDir . DIRECTORY_SEPARATOR . uniqid('tg_doc_', true) . '_' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $filename);
        file_put_contents($tmpFile, $fileBinary);

        try {
            $payload = [
                'chat_id'  => $chatId,
                'document' => new \CURLFile($tmpFile, 'application/pdf', $filename),
            ];
            if ($caption !== '') {
                $payload['caption']    = mb_substr($caption, 0, 1024);
                $payload['parse_mode'] = $parseMode;
            }
            return self::request($botToken, 'sendDocument', $payload, true);
        } finally {
            if (is_file($tmpFile)) {
                @unlink($tmpFile);
            }
        }
    }

    /**
     * Fetch recent incoming updates (e.g. /start messages) from Telegram Bot API getUpdates.
     *
     * @return array{ok: bool, error: ?string, result?: array}
     */
    public static function getUpdates(string $botToken, int $limit = 100): array
    {
        $botToken = trim($botToken);
        if ($botToken === '') {
            return ['ok' => false, 'error' => 'Telegram Bot Token is not configured.'];
        }

        return self::request($botToken, 'getUpdates', ['limit' => $limit], false);
    }

    /**
     * Execute a Telegram Bot API HTTP POST call via cURL.
     *
     * @return array{ok: bool, error: ?string, result?: array}
     */
    private static function request(string $botToken, string $method, array $payload, bool $isMultipart): array
    {
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'error' => 'PHP cURL extension is not enabled.'];
        }

        $url    = self::API_BASE . $botToken . '/' . $method;
        $isProd = defined('ENVIRONMENT') && ENVIRONMENT === 'production';

        $raw      = false;
        $curlErr  = '';
        $httpCode = 0;

        for ($attempt = 0; $attempt < 2; $attempt++) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
                CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
                CURLOPT_TIMEOUT        => 30,
                CURLOPT_CONNECTTIMEOUT => 15,
                CURLOPT_SSL_VERIFYPEER => $isProd,
                CURLOPT_SSL_VERIFYHOST => $isProd ? 2 : 0,
                CURLOPT_POSTFIELDS     => $isMultipart ? $payload : http_build_query($payload),
            ]);

            $raw      = curl_exec($ch);
            $curlErr  = curl_error($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($raw !== false) {
                break;
            }
        }

        if ($raw === false) {
            return ['ok' => false, 'error' => 'Telegram API connection failed: ' . ($curlErr ?: 'Unknown cURL error')];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return ['ok' => false, 'error' => "Invalid Telegram API response (HTTP {$httpCode})."];
        }

        if (empty($decoded['ok'])) {
            $desc = $decoded['description'] ?? "Telegram API error (HTTP {$httpCode})";
            return ['ok' => false, 'error' => $desc];
        }

        return ['ok' => true, 'error' => null, 'result' => $decoded['result'] ?? []];
    }
}
