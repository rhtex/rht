<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddNewAndRescheduledCalendarStatuses extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('calendar_reminders')) {
            $this->db->query("ALTER TABLE calendar_reminders MODIFY COLUMN status ENUM('new','yet_to_assign','in_progress','rescheduled','completed','cancelled') NOT NULL DEFAULT 'new'");
        }
    }

    public function down()
    {
        if ($this->db->tableExists('calendar_reminders')) {
            $this->db->query("UPDATE calendar_reminders SET status = 'yet_to_assign' WHERE status IN ('new','rescheduled')");
            $this->db->query("ALTER TABLE calendar_reminders MODIFY COLUMN status ENUM('yet_to_assign','in_progress','completed','cancelled') NOT NULL DEFAULT 'yet_to_assign'");
        }
    }
}
