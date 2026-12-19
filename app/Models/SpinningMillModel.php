<?php

namespace App\Models;

use CodeIgniter\Model;

class SpinningMillModel extends Model
{
    protected $table            = 'production_spinning_mills';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'name',
        'code',
        'location',
        'contact_person',
        'phone',
        'notes',
        'status',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'name'           => 'required|min_length[2]|max_length[150]',
        'code'           => 'permit_empty|max_length[50]',
        'location'       => 'permit_empty|max_length[150]',
        'contact_person' => 'permit_empty|max_length[100]',
        'phone'          => 'permit_empty|max_length[30]',
        'status'         => 'required|in_list[Active,Inactive]',
    ];

    private static bool $tableChecked = false;

    public static function ensureTableExists(): void
    {
        if (self::$tableChecked) {
            return;
        }
        self::$tableChecked = true;

        $db = db_connect();
        if ($db->tableExists('production_spinning_mills')) {
            return;
        }

        $db->query("CREATE TABLE IF NOT EXISTS `production_spinning_mills` (
            `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
            `name` VARCHAR(150) NOT NULL,
            `code` VARCHAR(50) NULL DEFAULT NULL,
            `location` VARCHAR(150) NULL DEFAULT NULL,
            `contact_person` VARCHAR(100) NULL DEFAULT NULL,
            `phone` VARCHAR(30) NULL DEFAULT NULL,
            `notes` TEXT NULL DEFAULT NULL,
            `status` VARCHAR(20) NOT NULL DEFAULT 'Active',
            `created_at` DATETIME NULL DEFAULT NULL,
            `updated_at` DATETIME NULL DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
}
