<?php

namespace App\Libraries;

/**
 * Fetches live consignment status from AKR Express official tracking endpoint
 * (https://akrexpress.com/wp-admin/admin-ajax.php?action=akr_lr_track).
 */
class AkrTrackingClient
{
    public const AJAX_ENDPOINT = 'https://akrexpress.com/wp-admin/admin-ajax.php';
    public const TRACK_PAGE    = 'https://akrexpress.com/track/';

    public static function isAkrTransport(?string $transportName, ?string $trackingUrl = null): bool
    {
        $name = strtolower(trim((string) $transportName));
        $url  = strtolower(trim((string) $trackingUrl));
        return str_contains($url, 'akrexpress.com')
            || str_contains($url, 'akr-express')
            || $name === 'akr'
            || str_starts_with($name, 'akr ')
            || str_contains($name, ' akr')
            || str_contains($name, 'akr express');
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

    /**
     * Fetch live tracking JSON from AKR Express.
     */
    public static function fetch(string $lrNumber): array
    {
        $log = [];
        $log[] = '[' . date('H:i:s') . '] Starting AKR Express tracking fetch';

        $lr = strtoupper(preg_replace('/\s+/', '', trim($lrNumber)));
        $log[] = 'Input LR: ' . $lr;
        if ($lr === '') {
            $log[] = 'ERROR: Empty LR / Waybill number.';
            return ['success' => false, 'message' => 'LR / Waybill number is missing.', 'debug_log' => $log];
        }

        if (!function_exists('curl_init')) {
            $log[] = 'ERROR: PHP cURL extension is not available.';
            return ['success' => false, 'message' => 'PHP cURL extension is not available on this server.', 'debug_log' => $log];
        }

        $ch = curl_init(self::AJAX_ENDPOINT);
        self::applySslOptions($ch);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'action'    => 'akr_lr_track',
                'lr_number' => $lr,
            ]),
            CURLOPT_REFERER        => self::TRACK_PAGE,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0 Safari/537.36',
            CURLOPT_HTTPHEADER     => [
                'Accept: application/json, text/plain, */*',
                'Content-Type: application/x-www-form-urlencoded; charset=UTF-8',
                'X-Requested-With: XMLHttpRequest',
            ],
        ]);
        $body  = curl_exec($ch);
        $err   = curl_error($ch);
        $errno = curl_errno($ch);
        $code  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $log[] = 'POST ' . self::AJAX_ENDPOINT . " (action=akr_lr_track, lr_number={$lr}) -> HTTP {$code}, bytes=" . ($body !== false ? strlen($body) : 0) . ($err ? ", cURL#{$errno}: {$err}" : '');

        if ($body === false || $code >= 400) {
            return [
                'success'   => false,
                'message'   => 'Could not reach AKR Express tracking service' . ($err ? " ($err)" : " (HTTP $code)") . '.',
                'debug_log' => $log,
            ];
        }

        $json = json_decode((string) $body, true);
        if (!is_array($json)) {
            $log[] = 'ERROR: Non-JSON response: ' . substr(strip_tags((string) $body), 0, 300);
            return [
                'success'   => false,
                'message'   => 'Unexpected response from AKR Express tracking service.',
                'debug_log' => $log,
            ];
        }

        if (($json['status'] ?? '') !== 'success' || empty($json['data']) || !is_array($json['data'])) {
            $errMsg = trim((string) ($json['message'] ?? 'LR number not found on AKR Express.'));
            $log[]  = 'AKR RESPONSE: ' . $errMsg;
            return [
                'success'   => false,
                'message'   => 'AKR Express: ' . $errMsg,
                'debug_log' => $log,
            ];
        }

        $d = $json['data'];
        $rawStatus = trim((string) ($d['statusLabel'] ?? $d['currentStatus'] ?? $d['status'] ?? ''));
        $statusKey = strtolower(trim((string) ($d['status'] ?? $rawStatus)));
        $fromCity  = trim((string) ($d['bookingStation'] ?? ''));
        $toCity    = trim((string) ($d['destination'] ?? ''));
        $curCity   = trim((string) ($d['currentCity'] ?? $toCity));
        $bookedOn  = trim((string) ($d['bookedOn'] ?? ''));
        $delDay    = trim((string) ($d['deliveryDay'] ?? ''));
        $lrType    = trim((string) ($d['lrType'] ?? ''));
        $articles  = $d['articles'] ?? null;
        $weight    = $d['chargedWeight'] ?? null;

        $deliveryStatus = self::mapStatus($statusKey, $rawStatus);

        $deliveredDate = null;
        if ($deliveryStatus === 'Delivered') {
            if (preg_match('/(\d{2})\/(\d{2})\/(\d{4})/', $delDay, $m)) {
                $deliveredDate = $m[3] . '-' . $m[2] . '-' . $m[1];
            } elseif (preg_match('/(\d{2})-(\d{2})-(\d{4})/', $delDay, $m)) {
                $deliveredDate = $m[3] . '-' . $m[2] . '-' . $m[1];
            } else {
                $deliveredDate = date('Y-m-d');
            }
        }

        $details = [];
        if ($bookedOn !== '' && strtoupper($bookedOn) !== 'NA') {
            $details['Booked'] = $bookedOn;
        }
        if ($lrType !== '' && strtoupper($lrType) !== 'NA') {
            $details['LR Type'] = $lrType;
        }
        if ($articles !== null && $articles !== '') {
            $details['Articles'] = (string) $articles;
        }
        if ($weight !== null && $weight !== '') {
            $details['Charged Weight'] = $weight . ' kg';
        }
        if ($delDay !== '' && strtoupper($delDay) !== 'NA') {
            $details['Delivery Date'] = $delDay;
        }

        // Build progress steps (1=Booked, 2=In Transit, 3=Reached Destination, 4=Delivered)
        $stepNum = (int) ($d['step'] ?? 0);
        $stepLabels = [1 => 'Booked', 2 => 'In Transit', 3 => 'At Destination', 4 => 'Delivered'];
        $steps = [];
        foreach ($stepLabels as $idx => $lbl) {
            $steps[] = [
                'label'     => $lbl,
                'completed' => $stepNum >= $idx,
                'current'   => $stepNum === $idx,
            ];
        }

        $timeline = [];
        if (!empty($d['timeline']) && is_array($d['timeline'])) {
            foreach ($d['timeline'] as $ev) {
                $timeline[] = [
                    'title' => trim((string) ($ev['title'] ?? '')),
                    'loc'   => trim((string) ($ev['loc'] ?? '')),
                    'time'  => trim((string) ($ev['time'] ?? '')),
                ];
            }
        }

        $parts = ["AKR Live Status: {$rawStatus}"];
        if ($fromCity !== '' && $toCity !== '') {
            $parts[] = "Route: {$fromCity} -> {$toCity}";
        }
        if ($curCity !== '' && strcasecmp($curCity, $toCity) !== 0) {
            $parts[] = "Current: {$curCity}";
        }
        if ($bookedOn !== '' && strtoupper($bookedOn) !== 'NA') {
            $parts[] = "Booked: {$bookedOn}";
        }
        if ($delDay !== '' && strtoupper($delDay) !== 'NA') {
            $parts[] = "Delivered: {$delDay}";
        }
        if ($articles !== null && $articles !== '') {
            $parts[] = "Articles: {$articles}";
        }
        if ($lrType !== '') {
            $parts[] = "Type: {$lrType}";
        }

        $summary = implode(' | ', $parts);
        $log[]   = 'PARSED OK: ' . $summary;

        return [
            'success'         => true,
            'message'         => "AKR Status: {$rawStatus}" . ($curCity !== '' ? " ({$curCity})" : ''),
            'raw_status'      => $rawStatus ?: $deliveryStatus,
            'delivery_status' => $deliveryStatus,
            'delivered_date'  => $deliveredDate,
            'from'            => $fromCity,
            'to'              => $toCity,
            'delivery_branch' => $curCity,
            'branch_address'  => '',
            'branch_phone'    => '',
            'steps'           => $steps,
            'timeline'        => $timeline,
            'details'         => $details,
            'summary'         => $summary,
            'debug_log'       => $log,
        ];
    }

    private static function mapStatus(string $statusKey, string $rawStatus): string
    {
        $s = strtolower(trim($statusKey . ' ' . $rawStatus));
        if (str_contains($s, 'cancel')) {
            return 'Cancelled';
        }
        if (str_contains($s, 'deliver') && !str_contains($s, 'out for') && !str_contains($s, 'yet to') && !str_contains($s, 'not deliver')) {
            return 'Delivered';
        }
        if (str_contains($s, 'transit') || str_contains($s, 'dispatch') || str_contains($s, 'destination') || str_contains($s, 'arrived') || str_contains($s, 'out for')) {
            return 'In Transit';
        }
        if (str_contains($s, 'book')) {
            return 'Booked';
        }
        return 'In Transit';
    }
}
