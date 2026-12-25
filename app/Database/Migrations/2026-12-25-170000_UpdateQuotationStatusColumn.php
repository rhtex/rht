<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateQuotationStatusColumn extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('quotations')) {
            $this->db->query("ALTER TABLE `quotations` MODIFY COLUMN `status` VARCHAR(50) NOT NULL DEFAULT 'Draft'");
        }
    }

    public function down()
    {
        if ($this->db->tableExists('quotations')) {
            $this->db->query("ALTER TABLE `quotations` MODIFY COLUMN `status` ENUM('Draft', 'Sent', 'Accepted', 'Declined', 'Invoiced', 'Expired') NOT NULL DEFAULT 'Draft'");
        }
    }
}
