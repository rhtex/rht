<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddRescheduledStatusToChequeDeposits extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('cheque_deposits')) {
            $this->db->query("ALTER TABLE `cheque_deposits` MODIFY COLUMN `status` ENUM('Received','Rescheduled','Deposited','Cleared','Bounced') NOT NULL DEFAULT 'Received'");
        }
    }

    public function down()
    {
        if ($this->db->tableExists('cheque_deposits')) {
            $this->db->query("UPDATE `cheque_deposits` SET `status` = 'Received' WHERE `status` = 'Rescheduled'");
            $this->db->query("ALTER TABLE `cheque_deposits` MODIFY COLUMN `status` ENUM('Received','Deposited','Cleared','Bounced') NOT NULL DEFAULT 'Received'");
        }
    }
}
