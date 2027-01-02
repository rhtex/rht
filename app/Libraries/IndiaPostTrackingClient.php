<?php

namespace App\Libraries;

/**
 * Fetches live India Post (Speed Post / EMS) consignment status via myspeedpost.com
 * (https://myspeedpost.com/track-ems-speedpost?n={tracking_no}&sync=true).
 *
 * Respects Turnstile/CAPTCHA gates: if turnstileEnabled is true, stops immediately
 * and reports it rather than attempting any bypass.
 */
class IndiaPostTrackingClient
{
    public const DEFAULT_URL = 'https://myspeedpost.com/track-ems-speedpost?n={tracking_no}&sync=true';

    public static function isIndiaPost(?string $name, ?string $url = null): bool
    {
        $n = strtolower(trim((string) $name));
        $u = strtolower(trim((string) $url));
        return str_contains($u, 'myspeedpost.com')
            || str_contains($u, 'indiapost.gov.in')
            || str_contains($n, 'india post')
            || str_contains($n, 'indiapost')
            || str_contains($n, 'speed post')
            || str_contains($n, 'speedpost');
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

    public static function fetch(string $trackingNumber, ?string $trackingUrl = null): array
    {
        $log   = [];
        $log[] = '[' . date('H:i:s') . '] Starting India Post tracking fetch';

        $num = strtoupper(preg_replace('/\s+/', '', trim($trackingNumber)));
        $log[] = 'Input Tracking #: ' . $num;
        if ($num === '') {
            $log[] = 'ERROR: Empty India Post tracking number.';
            return ['success' => false, 'message' => 'Tracking number is missing.', 'debug_log' => $log];
        }
        if (!function_exists('curl_init')) {
            $log[] = 'ERROR: PHP cURL extension is not available.';
            return ['success' => false, 'message' => 'PHP cURL extension is not available on this server.', 'debug_log' => $log];
        }

        $base = trim((string) $trackingUrl);
        if ($base === '' || !str_contains(strtolower($base), 'myspeedpost.com')) {
            $base = self::DEFAULT_URL;
        }
        if (preg_match('/\{(tracking_no|tracking_number|lr|waybill)\}/i', $base)) {
            $url = preg_replace('/\{(tracking_no|tracking_number|lr|waybill)\}/i', rawurlencode($num), $base);
        } else {
            $sep = str_contains($base, '?') ? '&' : '?';
            $url = $base . $sep . 'n=' . rawurlencode($num) . '&sync=true';
        }

        $ch = curl_init($url);
        self::applySslOptions($ch);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0 Safari/537.36',
            CURLOPT_HTTPHEADER     => ['Accept: text/html,application/xhtml+xml'],
        ]);
        $html  = curl_exec($ch);
        $err   = curl_error($ch);
        $errno = curl_errno($ch);
        $code  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $log[] = "GET {$url} -> HTTP {$code}, bytes=" . ($html !== false ? strlen($html) : 0) . ($err ? ", cURL#{$errno}: {$err}" : '');

        if ($html === false || $code >= 400) {
            return [
                'success'   => false,
                'message'   => 'Could not reach India Post tracking portal' . ($err ? " ($err)" : " (HTTP $code)") . '.',
                'debug_log' => $log,
            ];
        }

        if (preg_match('/turnstileEnabled:\s*true/i', (string) $html)) {
            $log[] = 'BLOCKED: Cloudflare Turnstile is currently enabled on myspeedpost.com.';
            return [
                'success'   => false,
                'captcha'   => true,
                'message'   => 'India Post tracking portal currently requires Turnstile verification. Please use Track & Update manually.',
                'debug_log' => $log,
            ];
        }

        $prev = libxml_use_internal_errors(true);
        $dom  = new \DOMDocument();
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $xpath = new \DOMXPath($dom);
        $nodes = $xpath->query("//*[contains(text(),'Current Status')]/ancestor::div[5]");
        if (!$nodes || $nodes->length === 0) {
            $log[] = 'PARSE RESULT: Consignment Details block not found in HTML.';
            return [
                'success'   => false,
                'message'   => "No tracking details found for India Post #{$num}.",
                'debug_log' => $log,
            ];
        }

        $block = trim(preg_replace('/\s+/', ' ', (string) $nodes->item(0)->textContent));
        $log[] = 'Extracted summary block (' . strlen($block) . ' chars).';

        $extract = static function (string $pattern) use ($block): string {
            if (preg_match($pattern, $block, $m)) {
                return trim(preg_replace('/^[\p{So}\p{Cs}\s]+/u', '', $m[1]));
            }
            return '';
        };

        $rawStatus      = $extract('/Current Status\s+(.+?)\s+(?:Booked On|Last Updated|Article Type|Delivery Summary|$)/u');
        $bookedOn       = $extract('/Booked On\s+(\d{1,2}\s+[A-Za-z]{3,9}\s+\d{4}(?:,\s*\d{1,2}:\d{2}\s*(?:AM|PM))?)/i');
        $lastUpdated    = $extract('/Last Updated\s+(\d{1,2}\s+[A-Za-z]{3,9}\s+\d{4}(?:,\s*\d{1,2}:\d{2}\s*(?:AM|PM))?)/i');
        $deliveredAt    = $extract('/Delivered At\s+(\d{1,2}\s+[A-Za-z]{3,9}\s+\d{4}(?:,\s*\d{1,2}:\d{2}\s*(?:AM|PM))?)/i');
        $articleType    = $extract('/Article Type\s+(.+?)\s+(?:Tariff|Delivery Summary|Origin|$)/i');
        $tariff         = $extract('/Tariff\s+([0-9.,]+\s*[A-Z]{2,4})/i');
        $deliveryLoc    = $extract('/Delivery Location\s+(.+?)\s+(?:Origin|Destination|Booking Office|$)/i');
        $bookingOffice  = $extract('/Booking Office\s+(.+?)\s+(?:Origin Pincode|City|State|Destination|$)/i');
        $destOffice     = $extract('/Destination Office\s+(.+?)\s+(?:Destination Pincode|City|State|Country|$)/i');

        if ($rawStatus === '') {
            $log[] = 'PARSE RESULT: Could not parse Current Status from block: ' . substr($block, 0, 300);
            return [
                'success'   => false,
                'message'   => "Could not extract status for India Post #{$num}.",
                'debug_log' => $log,
            ];
        }

        $sLower = strtolower($rawStatus);
        if (str_contains($sLower, 'return')) {
            $deliveryStatus = 'Cancelled';
            $docStatus      = 'Returned';
            $stepNum        = 0;
        } elseif (str_contains($sLower, 'deliver') && !str_contains($sLower, 'out for') && !str_contains($sLower, 'not deliver') && !str_contains($sLower, 'attempt')) {
            $deliveryStatus = 'Delivered';
            $docStatus      = 'Delivered';
            $stepNum        = 4;
        } elseif (str_contains($sLower, 'received') || str_contains($sLower, 'out for') || str_contains($sLower, 'bagged') || str_contains($sLower, 'dispatched') || str_contains($sLower, 'transit')) {
            $deliveryStatus = 'In Transit';
            $docStatus      = 'Dispatched';
            $stepNum        = str_contains($sLower, 'received') || str_contains($sLower, 'out for') ? 3 : 2;
        } elseif (str_contains($sLower, 'book')) {
            $deliveryStatus = 'Booked';
            $docStatus      = 'Dispatched';
            $stepNum        = 1;
        } else {
            $deliveryStatus = 'In Transit';
            $docStatus      = 'Dispatched';
            $stepNum        = 2;
        }

        $deliveredDate = null;
        if ($deliveryStatus === 'Delivered') {
            $dateSrc = $deliveredAt ?: $lastUpdated;
            if ($dateSrc !== '' && ($ts = strtotime(str_replace(',', '', $dateSrc))) !== false) {
                $deliveredDate = date('Y-m-d', $ts);
            } else {
                $deliveredDate = date('Y-m-d');
            }
        }

        $stepLabels = [1 => 'Booked', 2 => 'In Transit', 3 => 'At Destination PO', 4 => 'Delivered'];
        $steps = [];
        foreach ($stepLabels as $idx => $lbl) {
            $steps[] = [
                'label'     => $lbl,
                'completed' => $stepNum >= $idx,
                'current'   => $stepNum === $idx,
            ];
        }

        $details = [];
        if ($articleType !== '') $details['Article Type'] = $articleType;
        if ($bookedOn !== '')    $details['Booked On']    = $bookedOn;
        if ($lastUpdated !== '') $details['Last Updated'] = $lastUpdated;
        if ($deliveredAt !== '') $details['Delivered At'] = $deliveredAt;
        if ($tariff !== '')      $details['Tariff']       = $tariff;

        // Extract full tracking_events timeline from the embedded tracking-request JSON attribute
        $timeline     = [];
        $latestOffice = '';
        if (preg_match('/tracking-request="([^"]+)"/i', (string) $html, $trMatch)) {
            $trJson = json_decode(html_entity_decode($trMatch[1], ENT_QUOTES, 'UTF-8'), true);
            if (is_array($trJson) && !empty($trJson['tracking_events']) && is_array($trJson['tracking_events'])) {
                $istTz = new \DateTimeZone('Asia/Kolkata');
                $evList = $trJson['tracking_events'];
                // Sort newest first by tracked_at
                usort($evList, static fn($a, $b) => strcmp((string) ($b['tracked_at'] ?? ''), (string) ($a['tracked_at'] ?? '')));
                foreach ($evList as $ev) {
                    $evTitle  = trim((string) ($ev['event'] ?? ''));
                    $evOffice = trim((string) ($ev['office'] ?? ''));
                    $evPin    = trim((string) ($ev['pincode'] ?? ''));
                    $evRem    = trim((string) ($ev['remarks'] ?? ''));
                    $evAtRaw  = trim((string) ($ev['tracked_at'] ?? ''));
                    $evTime   = $evAtRaw;
                    if ($evAtRaw !== '') {
                        try {
                            $dt = new \DateTimeImmutable($evAtRaw);
                            $evTime = $dt->setTimezone($istTz)->format('d-m-Y h:i A');
                        } catch (\Throwable $e) {
                        }
                    }
                    if ($latestOffice === '' && $evOffice !== '') {
                        $latestOffice = $evOffice;
                    }
                    $loc = $evOffice . ($evPin !== '' ? " ({$evPin})" : '');
                    $titleFull = $evTitle . ($evRem !== '' && strcasecmp($evRem, $evTitle) !== 0 ? " — {$evRem}" : '');
                    if ($titleFull !== '') {
                        $timeline[] = [
                            'title' => $titleFull,
                            'loc'   => $loc,
                            'time'  => $evTime,
                        ];
                    }
                }
            }
        }

        $branch = $latestOffice ?: ($deliveryLoc ?: $destOffice);
        $parts  = ["India Post Live Status: {$rawStatus}"];
        if ($bookingOffice !== '' && $branch !== '') {
            $parts[] = "Route: {$bookingOffice} -> {$branch}";
        }
        if ($bookedOn !== '')    $parts[] = "Booked: {$bookedOn}";
        if ($deliveredAt !== '') $parts[] = "Delivered: {$deliveredAt}";
        elseif ($lastUpdated !== '') $parts[] = "Updated: {$lastUpdated}";

        $summary = implode(' | ', $parts);
        $log[]   = 'PARSED OK: ' . $summary . ' (' . count($timeline) . ' timeline events)';

        return [
            'success'         => true,
            'message'         => "India Post: {$rawStatus}" . ($branch !== '' ? " ({$branch})" : ''),
            'raw_status'      => $rawStatus,
            'delivery_status' => $deliveryStatus,
            'doc_status'      => $docStatus,
            'delivered_date'  => $deliveredDate,
            'from'            => $bookingOffice,
            'to'              => $destOffice ?: $deliveryLoc,
            'delivery_branch' => $branch,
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
