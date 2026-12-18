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
