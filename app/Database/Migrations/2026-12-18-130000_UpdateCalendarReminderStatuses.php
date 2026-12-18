<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateCalendarReminderStatuses extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('calendar_reminders')) {
            return;
        }

        $this->db->query("ALTER TABLE calendar_reminders MODIFY COLUMN status ENUM('pending','yet_to_assign','in_progress','completed','cancelled') NOT NULL DEFAULT 'yet_to_assign'");
        $this->db->query("UPDATE calendar_reminders SET status = 'yet_to_assign' WHERE status = 'pending' AND (assigned_to IS NULL OR assigned_to = 0)");
        $this->db->query("UPDATE calendar_reminders SET status = 'in_progress' WHERE status = 'pending' AND assigned_to IS NOT NULL AND assigned_to > 0");
        $this->db->query("ALTER TABLE calendar_reminders MODIFY COLUMN status ENUM('yet_to_assign','in_progress','completed','cancelled') NOT NULL DEFAULT 'yet_to_assign'");
    }

    public function down()
    {
        if (!$this->db->tableExists('calendar_reminders')) {
            return;
        }

        $this->db->query("ALTER TABLE calendar_reminders MODIFY COLUMN status ENUM('pending','yet_to_assign','in_progress','completed','cancelled') NOT NULL DEFAULT 'pending'");
        $this->db->query("UPDATE calendar_reminders SET status = 'pending' WHERE status IN ('yet_to_assign','in_progress')");
        $this->db->query("ALTER TABLE calendar_reminders MODIFY COLUMN status ENUM('pending','completed','cancelled') NOT NULL DEFAULT 'pending'");
    }
}
