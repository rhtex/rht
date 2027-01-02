<?php

namespace App\Libraries;

/**
 * Fetches live consignment status & full transit timeline from A1 Speed Parcel Service
 * (https://a1parcel.in/tracking?handler=TrackFetchData&mobile=...&awb=...).
 */
class A1TrackingClient
{
    public const TRACK_PAGE = 'https://a1parcel.in/tracking';

    public static function isA1Transport(?string $transportName, ?string $trackingUrl = null): bool
    {
        $name = strtolower(trim((string) $transportName));
        $url  = strtolower(trim((string) $trackingUrl));
        return str_contains($url, 'a1parcel.in')
            || $name === 'a1'
            || str_starts_with($name, 'a1 ')
            || str_contains($name, 'a1 speed')
            || str_contains($name, 'a1 parcel');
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

    private static function getJson(string $url, array &$log): array
    {
        $ch = curl_init($url);
        self::applySslOptions($ch);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_REFERER        => self::TRACK_PAGE,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0 Safari/537.36',
            CURLOPT_HTTPHEADER     => ['Accept: application/json, text/plain, */*', 'X-Requested-With: XMLHttpRequest'],
        ]);
        $body  = curl_exec($ch);
        $err   = curl_error($ch);
        $errno = curl_errno($ch);
        $code  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $log[] = "GET {$url} -> HTTP {$code}, bytes=" . ($body !== false ? strlen($body) : 0) . ($err ? ", cURL#{$errno}: {$err}" : '');
        if ($body === false || $code >= 400) {
            return ['ok' => false, 'error' => 'A1 Parcel request failed' . ($err ? " ($err)" : " (HTTP $code)") . '.', 'data' => null];
        }
        $json = json_decode((string) $body, true);
        if (!is_array($json)) {
            return ['ok' => false, 'error' => 'Unexpected non-JSON response from A1 Parcel.', 'data' => null];
        }
        return ['ok' => true, 'error' => null, 'data' => $json];
    }

    /**
     * Fetch live tracking events from A1 Parcel using LR/AWB number and candidate mobile numbers.
     *
     * @param string|array|null $extraMobiles
     */
    public static function fetch(
        string $lrNumber,
        ?string $bookingMobile,
        string|array|null $extraMobiles = null
    ): array {
        $log   = [];
        $log[] = '[' . date('H:i:s') . '] Starting A1 Speed Parcel tracking fetch';

        $awb = trim($lrNumber);
        $log[] = 'Input LR/AWB: ' . $awb;
        if ($awb === '') {
            $log[] = 'ERROR: Empty LR / AWB number.';
            return ['success' => false, 'message' => 'LR / Waybill number is missing.', 'debug_log' => $log];
        }
        if (!function_exists('curl_init')) {
            $log[] = 'ERROR: PHP cURL extension is not available.';
            return ['success' => false, 'message' => 'PHP cURL extension is not available on this server.', 'debug_log' => $log];
        }

        $candidates = [$bookingMobile];
        if (is_array($extraMobiles)) {
            $candidates = array_merge($candidates, $extraMobiles);
        } elseif ($extraMobiles !== null) {
            $candidates[] = $extraMobiles;
        }
        $mobiles = [];
        foreach ($candidates as $cand) {
            $norm = MssTrackingClient::normalizeMobile((string) $cand);
            if (strlen($norm) >= 10 && !in_array($norm, $mobiles, true)) {
                $mobiles[] = $norm;
            }
        }
        $log[] = 'Normalized mobiles to try (in order): ' . (!empty($mobiles) ? implode(', ', $mobiles) : '(none)');
        if (empty($mobiles)) {
            $log[] = 'ERROR: No valid 10-digit mobile number available.';
            return ['success' => false, 'message' => 'Booking or Receiver mobile number is required for A1 Parcel tracking.', 'debug_log' => $log];
        }

        $events     = [];
        $mobileUsed = null;
        $lastError  = "Invalid LR / Mobile Number on A1 Parcel for LR #{$awb}.";

        foreach ($mobiles as $mob) {
            $url = self::TRACK_PAGE . '?handler=TrackFetchData&mobile=' . rawurlencode($mob) . '&awb=' . rawurlencode($awb);
            $res = self::getJson($url, $log);
            if (!$res['ok']) {
                $lastError = $res['error'] ?: $lastError;
                continue;
            }
            if (!empty($res['data']) && is_array($res['data'])) {
                $events     = $res['data'];
                $mobileUsed = $mob;
                break;
            }
            $log[] = "No records for mobile={$mob} (empty array).";
        }

        if (empty($events)) {
            return ['success' => false, 'message' => $lastError, 'debug_log' => $log];
        }

        // Parse A1 status events (1=Booked, 2=Loaded/In Transit, 5=Received, 6=Delivered, 7=Cancelled)
        $fromCity        = '';
        $toCity          = '';
        $destBranchOrgId = null;
        $bookedOn        = '';
        $deliveredOn     = '';
        $deliveredDate   = null;
        $hasBooked       = false;
        $hasTransit      = false;
        $hasDestArrived  = false;
        $hasDelivered    = false;
        $hasCancelled    = false;
        $timeline        = [];

        foreach ($events as $ev) {
            $st      = (int) ($ev['status'] ?? 0);
            $brName  = trim((string) ($ev['branchName'] ?? ''));
            $notes   = trim((string) ($ev['notes'] ?? ''));
            $created = trim((string) ($ev['createdOn'] ?? ''));
            $fmtTime = $created !== '' ? date('d-m-Y h:i A', strtotime($created)) : '';

            if ($fromCity === '' && !empty($ev['originBranchOrg'])) {
                $fromCity = trim((string) $ev['originBranchOrg']);
            }
            if ($toCity === '' && !empty($ev['destinationBranchOrg'])) {
                $toCity = trim((string) $ev['destinationBranchOrg']);
            }
            if ($destBranchOrgId === null && !empty($ev['destinationBranchOrgId'])) {
                $destBranchOrgId = (int) $ev['destinationBranchOrgId'];
            }

            $title = $notes !== '' ? $notes : match ($st) {
                1       => 'Shipment Booked',
                2       => 'In Transit / Loaded',
                5       => 'Reached Branch',
                6       => 'Delivered',
                7       => 'Cancelled',
                default => 'Status Update',
            };
            $loc = $brName;
            if ($st === 2 && !empty($ev['destinationBranch'])) {
                $loc = $brName . ' -> ' . trim((string) $ev['destinationBranch']);
            }

            $timeline[] = [
                'title' => $title,
                'loc'   => $loc,
                'time'  => $fmtTime,
            ];

            if ($st === 7) {
                $hasCancelled = true;
            } elseif ($st === 6) {
                $hasDelivered = true;
                $deliveredOn  = $fmtTime;
                if ($created !== '' && preg_match('/^(\d{4}-\d{2}-\d{2})/', $created, $m)) {
                    $deliveredDate = $m[1];
                }
            } elseif ($st === 5 && (int) ($ev['branchId'] ?? 0) === (int) ($ev['destinationBranchOrgId'] ?? -1)) {
                $hasDestArrived = true;
            } elseif ($st === 2) {
                $hasTransit = true;
            } elseif ($st === 1) {
                $hasBooked = true;
                $bookedOn  = $fmtTime;
            }
        }

        // Fetch destination branch contact details if available
        $deliveryBranch = $toCity;
        $branchAddress  = '';
        $branchPhone    = '';
        if ($destBranchOrgId) {
            $bRes = self::getJson(self::TRACK_PAGE . '?handler=TrackDestinationBranch&id=' . $destBranchOrgId, $log);
            if ($bRes['ok'] && is_array($bRes['data'])) {
                $bd = $bRes['data'];
                if (!empty($bd['branchName'])) {
                    $deliveryBranch = trim((string) $bd['branchName']);
                }
                $addrParts = array_filter([
                    trim((string) ($bd['addressLine1'] ?? '')),
                    trim((string) ($bd['addressLine2'] ?? '')),
                    trim((string) ($bd['placeName'] ?? '')),
                    trim((string) ($bd['postalCode'] ?? '')),
                ]);
                $branchAddress = implode(', ', $addrParts);
                $phoneParts = array_filter([
                    trim((string) ($bd['primaryContactNumber'] ?? '')),
                    trim((string) ($bd['secondaryContactNumber'] ?? '')),
                ]);
                $branchPhone = implode(', ', array_unique($phoneParts));
            }
        }

        if ($hasCancelled) {
            $rawStatus      = 'Cancelled';
            $deliveryStatus = 'Cancelled';
            $stepNum        = 0;
        } elseif ($hasDelivered) {
            $rawStatus      = 'Delivered';
            $deliveryStatus = 'Delivered';
            $stepNum        = 4;
            if ($deliveredDate === null) {
                $deliveredDate = date('Y-m-d');
            }
        } elseif ($hasDestArrived) {
            $rawStatus      = 'Reached Destination';
            $deliveryStatus = 'In Transit';
            $stepNum        = 3;
        } elseif ($hasTransit) {
            $rawStatus      = 'In Transit';
            $deliveryStatus = 'In Transit';
            $stepNum        = 2;
        } else {
            $rawStatus      = 'Booked';
            $deliveryStatus = 'Booked';
            $stepNum        = 1;
        }

        $stepLabels = [1 => 'Booked', 2 => 'In Transit', 3 => 'At Destination', 4 => 'Delivered'];
        $steps = [];
        foreach ($stepLabels as $idx => $lbl) {
            $steps[] = [
                'label'     => $lbl,
                'completed' => $stepNum >= $idx,
                'current'   => $stepNum === $idx,
            ];
        }

        $details = [];
        if ($bookedOn !== '') {
            $details['Booked'] = $bookedOn;
        }
        if ($deliveredOn !== '') {
            $details['Delivered'] = $deliveredOn;
        }
        if (!empty($timeline[0]['title'])) {
            $details['Latest Event'] = $timeline[0]['title'] . (!empty($timeline[0]['loc']) ? (' @ ' . $timeline[0]['loc']) : '');
        }

        $parts = ["A1 Live Status: {$rawStatus}"];
        if ($fromCity !== '' && $toCity !== '') {
            $parts[] = "Route: {$fromCity} -> {$toCity}";
        }
        if ($bookedOn !== '') {
            $parts[] = "Booked: {$bookedOn}";
        }
        if ($deliveredOn !== '') {
            $parts[] = "Delivered: {$deliveredOn}";
        }
        if (!empty($timeline[0]['title'])) {
            $parts[] = "Note: {$timeline[0]['title']}";
        }
        $summary = implode(' | ', $parts);
        $log[]   = 'PARSED OK: ' . $summary;

        return [
            'success'         => true,
            'message'         => "A1 Status: {$rawStatus}" . ($deliveryBranch !== '' ? " ({$deliveryBranch})" : ''),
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
            'mobile_used'     => $mobileUsed,
            'summary'         => $summary,
            'debug_log'       => $log,
        ];
    }
}
