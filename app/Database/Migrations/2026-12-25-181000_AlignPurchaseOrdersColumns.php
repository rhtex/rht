<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AlignPurchaseOrdersColumns extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('purchase_orders')) {
            $col = $this->db->query("SHOW COLUMNS FROM `purchase_orders` LIKE 'status'")->getRowArray();
            if ($col && stripos((string) ($col['Type'] ?? ''), 'enum') !== false) {
                $this->db->query("ALTER TABLE `purchase_orders` MODIFY COLUMN `status` VARCHAR(50) NOT NULL DEFAULT 'Draft'");
            }
            if (!$this->db->fieldExists('adjustment_label', 'purchase_orders')) {
                $this->db->query("ALTER TABLE `purchase_orders` ADD COLUMN `adjustment_label` VARCHAR(100) NOT NULL DEFAULT 'Adjustment' AFTER `roundoff_amount`");
            }
            if (!$this->db->fieldExists('adjustment_amount', 'purchase_orders')) {
                $this->db->query("ALTER TABLE `purchase_orders` ADD COLUMN `adjustment_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `adjustment_label`");
            }
            if (!$this->db->fieldExists('created_by', 'purchase_orders')) {
                $this->db->query("ALTER TABLE `purchase_orders` ADD COLUMN `created_by` INT(11) UNSIGNED NULL DEFAULT NULL AFTER `terms`");
            }
            if (!$this->db->fieldExists('updated_by', 'purchase_orders')) {
                $this->db->query("ALTER TABLE `purchase_orders` ADD COLUMN `updated_by` INT(11) UNSIGNED NULL DEFAULT NULL AFTER `created_by`");
            }
        }
    }

    public function down()
    {
        // Keep columns on rollback
    }
}
