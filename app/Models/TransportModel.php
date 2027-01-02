<?php

namespace App\Models;

use CodeIgniter\Model;

class TransportModel extends Model
{
    protected $table            = 'transports';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'transport_name', 'transport_type', 'transport_code', 'zoho_transporter_id',
        'tracking_url', 'tracking_query_params',
        'branch', 'branch_address', 'branch_phone_number', 'branch_gst_number', 'state_id', 'country_id'
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // Validation
    protected $validationRules      = [
        'id'                  => 'permit_empty|integer',
        'transport_name'      => 'required|min_length[2]|max_length[100]',
        'transport_type'      => 'required|in_list[Courier Service,Parcel Service]',
        'branch'              => 'required',
        'branch_phone_number' => 'required',
        'branch_address'      => 'required',
    ];
    protected $validationMessages   = [];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    /**
     * Get transports with filters
     */
    public function getTransportsWithFilters($filters = [])
    {
        $builder = $this->select('transports.*, states.name as state_name, countries.name as country_name')
                        ->join('states', 'states.id = transports.state_id', 'left')
                        ->join('countries', 'countries.id = transports.country_id', 'left');

        if (!empty($filters['search'])) {
            $builder->groupStart()
                    ->like('transport_name', $filters['search'])
                    ->orLike('transport_code', $filters['search'])
                    ->orLike('branch_phone_number', $filters['search'])
                    ->orLike('branch', $filters['search'])
                    ->orLike('branch_gst_number', $filters['search'])
                    ->orLike('zoho_transporter_id', $filters['search'])
                    ->groupEnd();
        }

        return $builder->orderBy('transport_name', 'ASC')->findAll();
    }

    /**
     * Ensure tracking_url and tracking_query_params columns exist on transports table.
     */
    public static function ensureTrackingColumns(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        $db = \Config\Database::connect();
        if (!$db->fieldExists('tracking_url', 'transports')) {
            $db->query("ALTER TABLE `transports` ADD COLUMN `tracking_url` VARCHAR(500) NULL AFTER `zoho_transporter_id`");
        }
        if (!$db->fieldExists('tracking_query_params', 'transports')) {
            $db->query("ALTER TABLE `transports` ADD COLUMN `tracking_query_params` TEXT NULL AFTER `tracking_url`");
        }

        self::seedKnownTrackingUrls();
    }

    /**
     * Safely backfill official tracking URLs for known carriers where tracking_url is currently empty.
     * Never overwrites any URL already configured by the user.
     */
    public static function seedKnownTrackingUrls(bool $force = false): int
    {
        static $ran = false;
        if ($ran && !$force) {
            return 0;
        }
        $ran = true;

        $flagFile = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'transports_tracking_urls_v1.flag';
        if (!$force && is_file($flagFile)) {
            return 0;
        }

        $db = \Config\Database::connect();
        if (!$db->tableExists('transports') || !$db->fieldExists('tracking_url', 'transports')) {
            return 0;
        }

        // Verified carrier tracking URLs (no trailing slash on homepage URLs so buildTrackingUrl doesn't append LR path)
        $known = [
            'a1 speed parcel service' => 'https://a1parcel.in',
            'abt parcel service'      => 'https://www.abtlogistics.com',
            'arc parcel service'      => 'https://arcglobal.co.in',
            'kerala roadways (p) ltd' => 'https://www.krs.in',
            'kmp speed parcel service'=> 'https://kmpfreight.com/tracking-your.php',
            'mss'                     => 'https://www.metturtp.com',
            'navata road transport'   => 'https://www.navata.com/track-consignment',
            'orange cargo'            => 'https://www.orangecargo.co.in',
            'professional courier'    => 'https://www.tpcindia.com',
            'srmt'                    => 'https://tpt.srmt.in',
            'st courier'              => 'https://stcourier.com',
            'vrl logistics limited'   => 'https://www.vrlgroup.in/Tracking/TrackShipment',
        ];

        $rows = $db->table('transports')
            ->select('id, transport_name, tracking_url')
            ->get()
            ->getResultArray();

        $updated = 0;
        foreach ($rows as $row) {
            $existing = trim((string) ($row['tracking_url'] ?? ''));
            if ($existing !== '') {
                continue;
            }
            $key = strtolower(trim((string) ($row['transport_name'] ?? '')));
            if (isset($known[$key])) {
                $db->table('transports')
                    ->where('id', (int) $row['id'])
                    ->update(['tracking_url' => $known[$key]]);
                $updated++;
            }
        }

        $cacheDir = dirname($flagFile);
        if (is_dir($cacheDir) && is_writable($cacheDir)) {
            @file_put_contents($flagFile, date('Y-m-d H:i:s'));
        }

        return $updated;
    }

    /**
     * Build a clickable tracking URL from a transport record and a tracking/LR number.
     */
    public static function buildTrackingUrl(?array $transport, ?string $trackingNumber): ?string
    {
        $trackingNumber = trim((string) $trackingNumber);
        if ($trackingNumber === '' || empty($transport)) {
            return null;
        }

        $baseUrl = trim((string) ($transport['tracking_url'] ?? ''));
        if ($baseUrl === '') {
            return null;
        }

        if (!preg_match('#^https?://#i', $baseUrl)) {
            $baseUrl = 'https://' . ltrim($baseUrl, '/');
        }

        $encoded       = rawurlencode($trackingNumber);
        $hadPlaceholder = (bool) preg_match('/\{(tracking_no|tracking_number|lr|waybill)\}/i', $baseUrl);
        $url           = preg_replace('/\{(tracking_no|tracking_number|lr|waybill)\}/i', $encoded, $baseUrl);

        $rawParams = $transport['tracking_query_params'] ?? '';
        $params    = is_array($rawParams) ? $rawParams : (json_decode((string) $rawParams, true) ?: []);

        $extraQuery = [];
        if (is_array($params)) {
            foreach ($params as $p) {
                $k = trim((string) ($p['key'] ?? ''));
                if ($k === '') {
                    continue;
                }
                $v = (string) ($p['value'] ?? '');
                if (trim($v) === '') {
                    $v = $trackingNumber;
                } else {
                    $v = preg_replace('/\{(tracking_no|tracking_number|lr|waybill)\}/i', $trackingNumber, $v);
                }
                $extraQuery[$k] = $v;
            }
        }

        if (!empty($extraQuery)) {
            $sep  = str_contains($url, '?') ? (str_ends_with($url, '?') || str_ends_with($url, '&') ? '' : '&') : '?';
            $url .= $sep . http_build_query($extraQuery);
        } elseif (!$hadPlaceholder) {
            if (str_ends_with($url, '=') || str_ends_with($url, '/')) {
                $url .= $encoded;
            }
        }

        return $url;
    }

    /**
     * Resolve a tracking URL by transport name (cached per request).
     */
    public static function resolveTrackingUrl(?string $transportName, ?string $trackingNumber): ?string
    {
        $transportName  = trim((string) $transportName);
        $trackingNumber = trim((string) $trackingNumber);
        if ($transportName === '' || $trackingNumber === '') {
            return null;
        }

        static $cache = null;
        if ($cache === null) {
            self::ensureTrackingColumns();
            $cache = [];
            $rows  = \Config\Database::connect()->table('transports')
                ->select('transport_name, tracking_url, tracking_query_params')
                ->where('tracking_url IS NOT NULL', null, false)
                ->where('tracking_url !=', '')
                ->get()
                ->getResultArray();
            foreach ($rows as $row) {
                $cache[strtolower(trim((string) $row['transport_name']))] = $row;
            }
        }

        $key = strtolower($transportName);
        if (!isset($cache[$key])) {
            return null;
        }

        return self::buildTrackingUrl($cache[$key], $trackingNumber);
    }
}
