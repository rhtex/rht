<?php

namespace App\Libraries;

/**
 * Fetches live consignment status from Mettur Transports (MSS) public tracking portal
 * (https://www.metturtransports.com/tracking/) using LR/GC number and booking/receiver mobile.
 *
 * Strictly respects anti-bot/CAPTCHA gates: if the portal returns a CAPTCHA challenge,
 * stops immediately and reports it to the user rather than attempting any bypass.
 */
class MssTrackingClient
{
    public const DEFAULT_URL = 'https://www.metturtransports.com/tracking/';

    /**
     * Normalize mobile number to digits (last 10 digits for Indian numbers).
     */
    public static function normalizeMobile(?string $mobile): string
    {
        $digits = preg_replace('/\D+/', '', (string) $mobile);
        if (strlen($digits) > 10 && str_starts_with($digits, '91')) {
            $digits = substr($digits, -10);
        }
        return $digits;
    }

    /**
     * Check whether a transport name / URL corresponds to MSS (Mettur Transports).
     */
    public static function isMssTransport(?string $transportName, ?string $trackingUrl = null): bool
    {
        $name = strtolower(trim((string) $transportName));
        $url  = strtolower(trim((string) $trackingUrl));
        return str_contains($url, 'metturtransports.com')
            || str_contains($url, 'metturtp.com')
            || $name === 'mss'
            || str_contains($name, 'mss ')
            || str_contains($name, ' mss')
            || str_contains($name, 'mettur');
    }

    /**
     * Fetch tracking details from MSS website.
     * Tries $bookingMobile first, then any $extraMobiles (e.g. company_phone, company_mobile,
     * receiver_mobile, customer_phone) in order if an earlier mobile does not match.
     *
     * @param string|array|null $receiverOrExtraMobiles Single mobile string or array of fallback mobiles
     * @return array{
     *   success:bool,
     *   captcha?:bool,
     *   message:string,
     *   raw_status?:string,
     *   delivery_status?:string,
     *   delivered_date?:?string,
     *   from?:string,
     *   to?:string,
     *   delivery_branch?:string,
     *   details?:array<string,string>,
     *   mobile_used?:string,
     *   debug_log?:string[],
     *   summary?:string
     * }
     */
    public static function fetch(
        ?string $trackingUrl,
        string $lrNumber,
        ?string $bookingMobile,
        string|array|null $receiverOrExtraMobiles = null
    ): array {
        $log = [];
        $log[] = '[' . date('H:i:s') . '] Starting MSS tracking fetch';
        $log[] = 'Input LR: ' . $lrNumber . ' | URL: ' . ($trackingUrl ?: '(default)');

        $lr = preg_replace('/\s+/', '', trim($lrNumber));
        if ($lr === '') {
            $log[] = 'ERROR: Empty LR / Waybill number.';
            return ['success' => false, 'message' => 'LR / Waybill number is missing.', 'debug_log' => $log];
        }

        $candidates = [$bookingMobile];
        if (is_array($receiverOrExtraMobiles)) {
            $candidates = array_merge($candidates, $receiverOrExtraMobiles);
        } elseif ($receiverOrExtraMobiles !== null) {
            $candidates[] = $receiverOrExtraMobiles;
        }

        $mobiles = [];
        foreach ($candidates as $cand) {
            $norm = self::normalizeMobile((string) $cand);
            if (strlen($norm) >= 10 && !in_array($norm, $mobiles, true)) {
                $mobiles[] = $norm;
            }
        }
        $log[] = 'Normalized mobiles to try (in order): ' . (!empty($mobiles) ? implode(', ', $mobiles) : '(none)');
        if (empty($mobiles)) {
            $log[] = 'ERROR: No valid 10-digit Booking or Receiver mobile number available.';
            return [
                'success'   => false,
                'message'   => 'Booking Mobile Number (or Receiver Mobile Number) is required to fetch MSS tracking status.',
                'debug_log' => $log,
            ];
        }

        $url = trim((string) $trackingUrl);
        if ($url === '' || !str_contains(strtolower($url), 'metturtransports.com')) {
            $url = self::DEFAULT_URL;
        }
        if (!str_ends_with($url, '/')) {
            $url .= '/';
        }
        $log[] = 'Resolved endpoint: ' . $url;

        $lastError = 'No tracking record found on MSS website.';
        foreach ($mobiles as $mobile) {
            $log[] = "--- Attempt with LR={$lr}, mobile={$mobile} ---";
            $res = self::postAndParse($url, $lr, $mobile, $log);
            if (!empty($res['success']) || !empty($res['captcha'])) {
                $res['mobile_used'] = $mobile;
                $res['debug_log']   = $log;
                return $res;
            }
            $lastError = $res['message'] ?? $lastError;
        }

        return ['success' => false, 'message' => $lastError, 'debug_log' => $log];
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

    private static function postAndParse(string $url, string $lr, string $mobile, array &$log): array
    {
        if (!function_exists('curl_init')) {
            $log[] = 'ERROR: PHP cURL extension not loaded.';
            return ['success' => false, 'message' => 'PHP cURL extension is not available on this server.'];
        }

        $cookieFile = tempnam(sys_get_temp_dir(), 'mss_trk_');
        try {
            // 1. Initial GET to establish PHP session cookie
            $ch = curl_init($url);
            self::applySslOptions($ch);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS      => 5,
                CURLOPT_TIMEOUT        => 15,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_COOKIEJAR      => $cookieFile,
                CURLOPT_COOKIEFILE     => $cookieFile,
                CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0 Safari/537.36',
                CURLOPT_HTTPHEADER     => ['Accept: text/html,application/xhtml+xml'],
            ]);
            $initHtml = curl_exec($ch);
            $initErr  = curl_error($ch);
            $initErrno = curl_errno($ch);
            $initCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            $log[] = "GET {$url} -> HTTP {$initCode}, bytes=" . ($initHtml !== false ? strlen($initHtml) : 0) . ($initErr ? ", cURL#{$initErrno}: {$initErr}" : '');

            if ($initHtml === false || $initCode >= 400) {
                return ['success' => false, 'message' => 'Could not reach MSS tracking website' . ($initErr ? " ($initErr)" : " (HTTP $initCode)") . '.'];
            }
            if (self::hasCaptcha($initHtml)) {
                $log[] = 'BLOCKED: CAPTCHA detected on initial GET page.';
                return [
                    'success' => false,
                    'captcha' => true,
                    'message' => 'MSS website requested CAPTCHA verification. Please check manually using Track & Update.',
                ];
            }

            // 2. POST tracking_number + tracking_mobile
            $ch = curl_init($url);
            self::applySslOptions($ch);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS      => 5,
                CURLOPT_TIMEOUT        => 15,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => http_build_query([
                    'tracking_number' => $lr,
                    'tracking_mobile' => $mobile,
                ]),
                CURLOPT_COOKIEJAR      => $cookieFile,
                CURLOPT_COOKIEFILE     => $cookieFile,
                CURLOPT_REFERER        => $url,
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

            $log[] = "POST {$url} (tracking_number={$lr}, tracking_mobile={$mobile}) -> HTTP {$code}, bytes=" . ($html !== false ? strlen($html) : 0) . ($err ? ", cURL#{$errno}: {$err}" : '');

            if ($html === false || $code >= 400) {
                return ['success' => false, 'message' => 'MSS tracking request failed' . ($err ? " ($err)" : " (HTTP $code)") . '.'];
            }
            if (self::hasCaptcha($html)) {
                $log[] = 'BLOCKED: CAPTCHA detected in POST response.';
                return [
                    'success' => false,
                    'captcha' => true,
                    'message' => 'MSS website requested CAPTCHA verification. Please check manually using Track & Update.',
                ];
            }

            $parsed = self::parseResultHtml((string) $html, $lr);
            $log[]  = !empty($parsed['success'])
                ? ('PARSED OK: ' . ($parsed['summary'] ?? $parsed['message']))
                : ('PARSE RESULT: ' . ($parsed['message'] ?? 'Not found'));
            return $parsed;
        } finally {
            if ($cookieFile && is_file($cookieFile)) {
                @unlink($cookieFile);
            }
        }
    }

    private static function hasCaptcha(string $html): bool
    {
        // Note: the page's footer JS always mentions "captcha-image" in a listener;
        // an actual active CAPTCHA gate renders an <img id="captcha-image" or <input id="tracking-captcha"
        return (bool) preg_match('/<img[^>]+id=["\']captcha-image["\']/i', $html)
            || (bool) preg_match('/<input[^>]+name=["\']tracking_captcha["\']/i', $html)
            || str_contains(strtolower($html), 'cf-turnstile')
            || str_contains(strtolower($html), 'g-recaptcha');
    }

    private static function parseResultHtml(string $html, string $lr): array
    {
        $prev = libxml_use_internal_errors(true);
        $dom  = new \DOMDocument();
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $xpath = new \DOMXPath($dom);

        // Look for <article class="result-card">
        $cards = $xpath->query("//article[contains(concat(' ', normalize-space(@class), ' '), ' result-card ')]");
        if (!$cards || $cards->length === 0) {
            // Check if the page displayed a specific error/alert message
            $errNodes = $xpath->query("//*[contains(@class, 'error') or contains(@class, 'alert') or @role='alert']");
            $errText  = '';
            if ($errNodes && $errNodes->length > 0) {
                $errText = trim(preg_replace('/\s+/', ' ', (string) $errNodes->item(0)->textContent));
            }
            return [
                'success' => false,
                'message' => $errText !== '' ? ('MSS: ' . $errText) : "No tracking result found on MSS for LR #{$lr} with the provided mobile number.",
            ];
        }

        $card = $cards->item(0);

        // Raw status badge inside .result-heading .badge
        $badgeNodes = $xpath->query(".//*[contains(concat(' ', normalize-space(@class), ' '), ' badge ')]", $card);
        $rawStatus  = ($badgeNodes && $badgeNodes->length > 0)
            ? trim(preg_replace('/\s+/', ' ', (string) $badgeNodes->item(0)->textContent))
            : '';

        // Active step fallback if badge was empty
        if ($rawStatus === '') {
            $stepNodes = $xpath->query(".//ol[contains(@class,'progress')]//li[@aria-current='step']//b", $card);
            if ($stepNodes && $stepNodes->length > 0) {
                $rawStatus = trim((string) $stepNodes->item(0)->textContent);
            }
        }

        // Route FROM / TO
        $routeStrong = $xpath->query(".//*[contains(@class,'route')]//strong", $card);
        $fromCity    = ($routeStrong && $routeStrong->length >= 1) ? trim((string) $routeStrong->item(0)->textContent) : '';
        $toCity      = ($routeStrong && $routeStrong->length >= 2) ? trim((string) $routeStrong->item(1)->textContent) : '';

        // Details <dl class="details"><div><dt>..</dt><dd>..</dd></div></dl>
        $details = [];
        $dtNodes = $xpath->query(".//dl[contains(@class,'details')]//dt", $card);
        if ($dtNodes) {
            foreach ($dtNodes as $dt) {
                $label = trim(preg_replace('/\s+/', ' ', (string) $dt->textContent));
                $dd    = $xpath->query("following-sibling::dd[1]", $dt);
                $val   = ($dd && $dd->length > 0) ? trim(preg_replace('/\s+/', ' ', (string) $dd->item(0)->textContent)) : '';
                if ($label !== '' && $val !== '') {
                    $details[$label] = $val;
                }
            }
        }

        // Progress steps <ol class="progress"><li class="complete" aria-current="step">...<b>Booked</b></li></ol>
        $steps     = [];
        $stepItems = $xpath->query(".//ol[contains(@class,'progress')]//li", $card);
        if ($stepItems) {
            foreach ($stepItems as $li) {
                $bNode = $xpath->query(".//b", $li);
                $label = ($bNode && $bNode->length > 0) ? trim((string) $bNode->item(0)->textContent) : trim((string) $li->textContent);
                if ($label === '') {
                    continue;
                }
                $cls = ' ' . strtolower((string) $li->getAttribute('class')) . ' ';
                $steps[] = [
                    'label'     => $label,
                    'completed' => str_contains($cls, ' complete '),
                    'current'   => strtolower((string) $li->getAttribute('aria-current')) === 'step',
                ];
            }
        }

        // Delivery branch name, address & phone
        $branchNodes    = $xpath->query(".//*[contains(@class,'branch-name')]", $card);
        $deliveryBranch = ($branchNodes && $branchNodes->length > 0)
            ? trim(preg_replace('/\s+/', ' ', (string) $branchNodes->item(0)->textContent))
            : '';
        $branchAddrNodes = $xpath->query(".//*[contains(concat(' ', normalize-space(@class), ' '), ' branch ')]//p[1]", $card);
        $branchAddress   = ($branchAddrNodes && $branchAddrNodes->length > 0)
            ? trim(preg_replace('/\s+/', ' ', (string) $branchAddrNodes->item(0)->textContent))
            : '';
        $branchPhoneNodes = $xpath->query(".//*[contains(@class,'branch-phones')]//a", $card);
        $branchPhones     = [];
        if ($branchPhoneNodes) {
            foreach ($branchPhoneNodes as $ph) {
                $pt = trim((string) $ph->textContent);
                if ($pt !== '') {
                    $branchPhones[] = $pt;
                }
            }
        }
        $branchPhone = implode(', ', $branchPhones);

        $deliveryStatus = self::mapStatus($rawStatus);
        $deliveredDate  = null;
        if ($deliveryStatus === 'Delivered') {
            foreach ($details as $k => $v) {
                if (str_contains(strtolower($k), 'deliver') && preg_match('/(\d{2})-(\d{2})-(\d{4})/', $v, $m)) {
                    $deliveredDate = $m[3] . '-' . $m[2] . '-' . $m[1];
                    break;
                }
            }
            if ($deliveredDate === null) {
                $deliveredDate = date('Y-m-d');
            }
        }

        $parts = ["MSS Live Status: {$rawStatus}"];
        if ($fromCity !== '' && $toCity !== '') {
            $parts[] = "Route: {$fromCity} -> {$toCity}";
        }
        if ($deliveryBranch !== '') {
            $parts[] = "Branch: {$deliveryBranch}";
        }
        foreach (['Booked', 'Branch arrival', 'Delivered', 'Payment'] as $dk) {
            if (!empty($details[$dk])) {
                $parts[] = "{$dk}: {$details[$dk]}";
            }
        }

        $timeline = [];
        if (!empty($details['Delivered'])) {
            $timeline[] = [
                'title' => 'Delivered',
                'loc'   => $deliveryBranch ?: $toCity,
                'time'  => $details['Delivered'],
            ];
        }
        if (!empty($details['Branch arrival'])) {
            $timeline[] = [
                'title' => 'Arrived at Destination Branch',
                'loc'   => $deliveryBranch ?: $toCity,
                'time'  => $details['Branch arrival'],
            ];
        }
        if (!empty($details['Booked'])) {
            $timeline[] = [
                'title' => 'Consignment Booked',
                'loc'   => $fromCity,
                'time'  => $details['Booked'],
            ];
        }

        return [
            'success'         => true,
            'message'         => "MSS Status: {$rawStatus}" . ($deliveryBranch !== '' ? " ({$deliveryBranch})" : ''),
            'raw_status'      => $rawStatus,
            'delivery_status' => $deliveryStatus,
            'delivered_date'  => $deliveredDate,
            'from'            => $fromCity,
            'to'              => $toCity,
            'delivery_branch' => $deliveryBranch,
            'branch_address'  => $branchAddress,
            'branch_phone'    => $branchPhone,
            'steps'           => $steps,
            'timeline'        => $timeline,
            'details'         => $details,
            'summary'         => implode(' | ', $parts),
        ];
    }

    private static function mapStatus(string $rawStatus): string
    {
        $s = strtolower(trim($rawStatus));
        if ($s === '') {
            return 'In Transit';
        }
        if (str_contains($s, 'cancel')) {
            return 'Cancelled';
        }
        if (str_contains($s, 'deliver') && !str_contains($s, 'out for') && !str_contains($s, 'branch delivery') && !str_contains($s, 'not deliver')) {
            return 'Delivered';
        }
        if (str_contains($s, 'transit') || str_contains($s, 'destination') || str_contains($s, 'arrived') || str_contains($s, 'arrival') || str_contains($s, 'out for') || str_contains($s, 'dispatch')) {
            return 'In Transit';
        }
        if (str_contains($s, 'book')) {
            return 'Booked';
        }
        return 'In Transit';
    }
}
