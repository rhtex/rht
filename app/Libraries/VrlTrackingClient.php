<?php

namespace App\Libraries;

/**
 * Fetches live consignment status & full transit timeline from VRL Logistics
 * (https://www.vrlgroup.in/Tracking/TrackShipment) using IPv4 + ASP.NET anti-forgery token.
 */
class VrlTrackingClient
{
    public const TRACK_PAGE = 'https://www.vrlgroup.in/Tracking/TrackShipment';

    public static function isVrlTransport(?string $transportName, ?string $trackingUrl = null): bool
    {
        $name = strtolower(trim((string) $transportName));
        $url  = strtolower(trim((string) $trackingUrl));
        return str_contains($url, 'vrlgroup.in')
            || str_contains($url, 'vrl-logistics')
            || str_contains($url, '/carriers/vrl')
            || $name === 'vrl'
            || str_starts_with($name, 'vrl ')
            || str_contains($name, ' vrl')
            || str_contains($name, 'vrl logistics');
    }

    private static function applySslOptions($ch): void
    {
        if (defined('CURLSSLOPT_NATIVE_CA')) {
            curl_setopt($ch, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
            return;
        }
        $candidates = array_filter([
            (string) ini_get('curl.cainfo'),
            (string) ini_get('openssl.cafile'),
            '/etc/ssl/certs/ca-certificates.crt',
            '/etc/pki/tls/certs/ca-bundle.crt',
            'D:\\xampp\\apache\\bin\\curl-ca-bundle.crt',
        ]);
        foreach ($candidates as $path) {
            if ($path !== '' && is_file($path)) {
                curl_setopt($ch, CURLOPT_CAINFO, $path);
                return;
            }
        }
    }

    public static function fetch(string $lrNumber): array
    {
        $log   = [];
        $log[] = '[' . date('H:i:s') . '] Starting VRL Logistics tracking fetch';

        $lr = preg_replace('/\D+/', '', trim($lrNumber));
        $log[] = 'Input LR: ' . $lr;
        if ($lr === '') {
            $log[] = 'ERROR: Empty or non-numeric VRL LR number.';
            return ['success' => false, 'message' => 'Valid numeric VRL LR number is required.', 'debug_log' => $log];
        }
        if (!function_exists('curl_init')) {
            $log[] = 'ERROR: PHP cURL extension is not available.';
            return ['success' => false, 'message' => 'PHP cURL extension is not available on this server.', 'debug_log' => $log];
        }

        $cookieFile = tempnam(sys_get_temp_dir(), 'vrl_trk_');
        try {
            // 1. GET TrackShipment page over IPv4 to obtain session cookie & __RequestVerificationToken
            $ch = curl_init(self::TRACK_PAGE);
            self::applySslOptions($ch);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS      => 5,
                CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
                CURLOPT_TIMEOUT        => 20,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_COOKIEJAR      => $cookieFile,
                CURLOPT_COOKIEFILE     => $cookieFile,
                CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0 Safari/537.36',
                CURLOPT_HTTPHEADER     => ['Accept: text/html,application/xhtml+xml'],
            ]);
            $initHtml  = curl_exec($ch);
            $initErr   = curl_error($ch);
            $initErrno = curl_errno($ch);
            $initCode  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            $log[] = 'GET ' . self::TRACK_PAGE . " -> HTTP {$initCode}, bytes=" . ($initHtml !== false ? strlen($initHtml) : 0) . ($initErr ? ", cURL#{$initErrno}: {$initErr}" : '');
            if ($initHtml === false || $initCode >= 400) {
                return [
                    'success'   => false,
                    'message'   => 'Could not reach VRL Logistics tracking portal' . ($initErr ? " ($initErr)" : " (HTTP $initCode)") . '.',
                    'debug_log' => $log,
                ];
            }

            $token = '';
            if (preg_match('/name="__RequestVerificationToken"[^>]+value="([^"]+)"/i', (string) $initHtml, $tm)) {
                $token = $tm[1];
            }
            $log[] = 'Anti-forgery token length: ' . strlen($token);

            // 2. POST lrno + __RequestVerificationToken
            $ch = curl_init(self::TRACK_PAGE);
            self::applySslOptions($ch);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS      => 5,
                CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
                CURLOPT_TIMEOUT        => 20,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => http_build_query([
                    'lrno'                       => $lr,
                    '__RequestVerificationToken' => $token,
                ]),
                CURLOPT_COOKIEJAR      => $cookieFile,
                CURLOPT_COOKIEFILE     => $cookieFile,
                CURLOPT_REFERER        => self::TRACK_PAGE,
                CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0 Safari/537.36',
                CURLOPT_HTTPHEADER     => [
                    'Accept: text/html,application/xhtml+xml',
                    'Content-Type: application/x-www-form-urlencoded',
                ],
            ]);
            $html  = curl_exec($ch);
            $err   = curl_error($ch);
            $errno = curl_errno($ch);
            $code  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            $log[] = 'POST ' . self::TRACK_PAGE . " (lrno={$lr}) -> HTTP {$code}, bytes=" . ($html !== false ? strlen($html) : 0) . ($err ? ", cURL#{$errno}: {$err}" : '');
            if ($html === false || $code >= 400) {
                return [
                    'success'   => false,
                    'message'   => 'VRL Logistics tracking request failed' . ($err ? " ($err)" : " (HTTP $code)") . '.',
                    'debug_log' => $log,
                ];
            }

            return self::parseResultHtml((string) $html, $lr, $log);
        } finally {
            if ($cookieFile && is_file($cookieFile)) {
                @unlink($cookieFile);
            }
        }
    }

    private static function parseResultHtml(string $html, string $lr, array &$log): array
    {
        $prev = libxml_use_internal_errors(true);
        $dom  = new \DOMDocument();
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $xpath = new \DOMXPath($dom);

        $detailsCard = $xpath->query("//section[contains(@class,'track-card--details')]");
        if (!$detailsCard || $detailsCard->length === 0) {
            $errNodes = $xpath->query("//*[contains(@class,'alert') or contains(@class,'error') or contains(@class,'text-danger')]");
            $errTxt   = '';
            if ($errNodes && $errNodes->length > 0) {
                $errTxt = trim(preg_replace('/\s+/', ' ', (string) $errNodes->item(0)->textContent));
            }
            $log[] = 'PARSE RESULT: No Shipment Details card found' . ($errTxt !== '' ? " ({$errTxt})" : '') . '.';
            return [
                'success'   => false,
                'message'   => $errTxt !== '' ? ('VRL: ' . $errTxt) : "No tracking details found on VRL Logistics for LR #{$lr}.",
                'debug_log' => $log,
            ];
        }

        // Extract all label -> value pairs across track-card--details and track-card--timeline
        $kv = [];
        $labelNodes = $xpath->query("//section[contains(@class,'track-card')]//p[contains(@class,'track-label')]");
        if ($labelNodes) {
            foreach ($labelNodes as $ln) {
                $k = trim(preg_replace('/\s+/', ' ', (string) $ln->textContent));
                $vn = $xpath->query("following-sibling::p[contains(@class,'track-value')][1]", $ln);
                $v  = ($vn && $vn->length > 0) ? trim(preg_replace('/\s+/', ' ', (string) $vn->item(0)->textContent)) : '';
                if ($k !== '' && $v !== '' && !isset($kv[$k])) {
                    $kv[$k] = $v;
                }
            }
        }

        $metaNodes = $xpath->query("//section[contains(@class,'track-card--details')]//p[contains(@class,'track-meta')]");
        $metaStatus = ($metaNodes && $metaNodes->length > 0)
            ? trim(preg_replace('/\s+/', ' ', (string) $metaNodes->item(0)->textContent))
            : '';

        $rawStatus = $kv['Current Status'] ?? $metaStatus;
        $fromCity  = $kv['Booking From'] ?? ($kv['From'] ?? '');
        $toCity    = $kv['Delivery To'] ?? ($kv['To'] ?? '');
        $arrivedAt = $kv['Consignment Arrived At'] ?? $toCity;

        // Parse transit steps from .track-progress.lg-scr-progress .track-step
        $timeline  = [];
        $stepNodes = $xpath->query("//div[contains(@class,'lg-scr-progress')]//span[contains(@class,'track-step')]");
        if ($stepNodes) {
            foreach ($stepNodes as $stNode) {
                $labels = [];
                foreach ($xpath->query(".//label", $stNode) as $lbl) {
                    $t = trim(preg_replace('/\s+/', ' ', (string) $lbl->textContent));
                    $t = rtrim($t, ',');
                    if ($t !== '') {
                        $labels[] = $t;
                    }
                }
                if (empty($labels)) {
                    continue;
                }
                $firstUpper = strtoupper($labels[0]);
                if ($firstUpper === 'DESTINATION') {
                    continue;
                }
                if ($firstUpper === 'ORIGIN') {
                    $timeline[] = [
                        'title' => 'Booked at Origin',
                        'loc'   => $labels[1] ?? $fromCity,
                        'time'  => $labels[2] ?? ($kv['Booking Date'] ?? ''),
                    ];
                } else {
                    // Format: [0]=STATUS, [1]=Date, [2]=Time, [3]=Code, [4]=City, [5]=Description
                    $evStatus = $labels[0] ?? '';
                    $evDate   = $labels[1] ?? '';
                    $evTime   = $labels[2] ?? '';
                    $evCity   = $labels[4] ?? ($labels[3] ?? '');
                    $evDesc   = $labels[5] ?? $evStatus;
                    $timeline[] = [
                        'title' => $evDesc !== '' ? $evDesc : $evStatus,
                        'loc'   => $evCity,
                        'time'  => trim($evDate . ($evTime !== '' ? ' ' . $evTime : '')),
                    ];
                }
            }
        }
        // Reverse so newest transit event is first
        $timeline = array_reverse($timeline);

        $sLower = strtolower($rawStatus);
        if (str_contains($sLower, 'cancel')) {
            $deliveryStatus = 'Cancelled';
            $stepNum        = 0;
        } elseif (str_contains($sLower, 'deliver') && !str_contains($sLower, 'out for') && !str_contains($sLower, 'door delivery') && !str_contains($sLower, 'not deliver')) {
            $deliveryStatus = 'Delivered';
            $stepNum        = 4;
        } elseif (str_contains($sLower, 'arrived') || str_contains($sLower, 'destination') || str_contains($sLower, 'out for')) {
            $deliveryStatus = 'In Transit';
            $stepNum        = 3;
        } elseif (str_contains($sLower, 'transit') || str_contains($sLower, 'dispatch')) {
            $deliveryStatus = 'In Transit';
            $stepNum        = 2;
        } elseif (str_contains($sLower, 'book')) {
            $deliveryStatus = 'Booked';
            $stepNum        = 1;
        } else {
            $deliveryStatus = 'In Transit';
            $stepNum        = 2;
        }

        $deliveredDate = null;
        if ($deliveryStatus === 'Delivered') {
            foreach ($kv as $k => $v) {
                if (str_contains(strtolower($k), 'deliver') && ($ts = strtotime($v)) !== false) {
                    $deliveredDate = date('Y-m-d', $ts);
                    break;
                }
            }
            if ($deliveredDate === null && !empty($timeline[0]['time']) && ($ts = strtotime($timeline[0]['time'])) !== false) {
                $deliveredDate = date('Y-m-d', $ts);
            }
            if ($deliveredDate === null) {
                $deliveredDate = date('Y-m-d');
            }
        }

        $stepLabels = [1 => 'Booked', 2 => 'In Transit', 3 => 'Arrived at Destination', 4 => 'Delivered'];
        $steps = [];
        foreach ($stepLabels as $idx => $lbl) {
            $steps[] = [
                'label'     => $lbl,
                'completed' => $stepNum >= $idx,
                'current'   => $stepNum === $idx,
            ];
        }

        $details = [];
        foreach (['Booking Date', 'Number of Package', 'Delivery Type', 'Consignment Arrived At', 'Arrived On', 'Delivered On'] as $dk) {
            if (!empty($kv[$dk])) {
                $details[$dk] = $kv[$dk];
            }
        }

        $parts = ["VRL Live Status: {$rawStatus}"];
        if ($fromCity !== '' && $toCity !== '') {
            $parts[] = "Route: {$fromCity} -> {$toCity}";
        }
        if (!empty($kv['Booking Date'])) $parts[] = "Booked: {$kv['Booking Date']}";
        if (!empty($kv['Arrived On']))   $parts[] = "Arrived: {$kv['Arrived On']}";
        if (!empty($kv['Delivery Type'])) $parts[] = "Type: {$kv['Delivery Type']}";
        $summary = implode(' | ', $parts);

        $log[] = 'PARSED OK: ' . $summary . ' (' . count($timeline) . ' timeline events)';

        return [
            'success'         => true,
            'message'         => "VRL Status: {$rawStatus}" . ($arrivedAt !== '' ? " ({$arrivedAt})" : ''),
            'raw_status'      => $rawStatus ?: $deliveryStatus,
            'delivery_status' => $deliveryStatus,
            'delivered_date'  => $deliveredDate,
            'from'            => $fromCity,
            'to'              => $toCity,
            'delivery_branch' => $arrivedAt,
            'branch_address'  => '',
            'branch_phone'    => '',
            'steps'           => $steps,
            'timeline'        => $timeline,
            'details'         => $details,
            'summary'         => $summary,
            'debug_log'       => $log,
        ];
    }
}
