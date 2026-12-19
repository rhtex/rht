<?php

namespace App\Models;

use CodeIgniter\Model;

class CustomTrackingModel extends Model
{
    protected $table            = 'custom_trackings';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'tracking_title',
        'reference_no',
        'party_name',
        'party_phone',
        'party_address',
        'transport_type',
        'courier_transport',
        'tracking_number',
        'waybill_image',
        'dispatch_date',
        'expected_date',
        'delivered_date',
        'status',
        'notes',
        'created_by',
    ];

    private static bool $tableChecked = false;

    public static function ensureTableExists(): void
    {
        if (self::$tableChecked) {
            return;
        }
        self::$tableChecked = true;

        $db = db_connect();
        if ($db->tableExists('custom_trackings')) {
            if (!$db->fieldExists('party_address', 'custom_trackings')) {
                $db->query("ALTER TABLE `custom_trackings` ADD COLUMN `party_address` TEXT NULL DEFAULT NULL AFTER `party_phone`");
            }
            if (!$db->fieldExists('transport_type', 'custom_trackings')) {
                $db->query("ALTER TABLE `custom_trackings` ADD COLUMN `transport_type` VARCHAR(50) NULL DEFAULT NULL AFTER `party_address`");
            }
            if (!$db->fieldExists('waybill_image', 'custom_trackings')) {
                $db->query("ALTER TABLE `custom_trackings` ADD COLUMN `waybill_image` VARCHAR(255) NULL DEFAULT NULL AFTER `tracking_number`");
            }
            return;
        }

        $db->query("CREATE TABLE IF NOT EXISTS `custom_trackings` (
            `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
            `tracking_title` VARCHAR(150) NOT NULL,
            `reference_no` VARCHAR(80) NULL DEFAULT NULL,
            `party_name` VARCHAR(150) NULL DEFAULT NULL,
            `party_phone` VARCHAR(40) NULL DEFAULT NULL,
            `party_address` TEXT NULL DEFAULT NULL,
            `transport_type` VARCHAR(50) NULL DEFAULT NULL,
            `courier_transport` VARCHAR(120) NULL DEFAULT NULL,
            `tracking_number` VARCHAR(100) NULL DEFAULT NULL,
            `waybill_image` VARCHAR(255) NULL DEFAULT NULL,
            `dispatch_date` DATE NULL DEFAULT NULL,
            `expected_date` DATE NULL DEFAULT NULL,
            `delivered_date` DATE NULL DEFAULT NULL,
            `status` VARCHAR(40) NOT NULL DEFAULT 'Pending',
            `notes` TEXT NULL DEFAULT NULL,
            `created_by` INT(11) UNSIGNED NULL DEFAULT NULL,
            `created_at` DATETIME NULL DEFAULT NULL,
            `updated_at` DATETIME NULL DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `status` (`status`),
            KEY `dispatch_date` (`dispatch_date`),
            KEY `tracking_number` (`tracking_number`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
}
