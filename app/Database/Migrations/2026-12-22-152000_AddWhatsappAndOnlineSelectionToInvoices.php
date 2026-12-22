<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddWhatsappAndOnlineSelectionToInvoices extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('invoices') && $this->db->fieldExists('selection_type', 'invoices')) {
            $this->db->query("ALTER TABLE `invoices` MODIFY COLUMN `selection_type` ENUM('Personal Selection', 'Company Selection', 'Whatsapp Selection', 'Online Selection') NULL DEFAULT NULL");
        }
        if ($this->db->tableExists('sales_orders') && $this->db->fieldExists('selection_type', 'sales_orders')) {
            $this->db->query("ALTER TABLE `sales_orders` MODIFY COLUMN `selection_type` ENUM('Personal Selection', 'Company Selection', 'Whatsapp Selection', 'Online Selection') NULL DEFAULT NULL");
        }
    }

    public function down()
    {
        if ($this->db->tableExists('invoices') && $this->db->fieldExists('selection_type', 'invoices')) {
            $this->db->query("ALTER TABLE `invoices` MODIFY COLUMN `selection_type` ENUM('Personal Selection', 'Company Selection') NULL DEFAULT NULL");
        }
    }
}
