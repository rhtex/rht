<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCancelledStatusToCalendarReminders extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('calendar_reminders')) {
            $this->db->query("ALTER TABLE calendar_reminders MODIFY COLUMN status ENUM('pending','completed','cancelled') NOT NULL DEFAULT 'pending'");
        }
    }

    public function down()
    {
        if ($this->db->tableExists('calendar_reminders')) {
            $this->db->query("UPDATE calendar_reminders SET status = 'pending' WHERE status = 'cancelled'");
            $this->db->query("ALTER TABLE calendar_reminders MODIFY COLUMN status ENUM('pending','completed') NOT NULL DEFAULT 'pending'");
        }
    }
}
