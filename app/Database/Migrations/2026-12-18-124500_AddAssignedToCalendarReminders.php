<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAssignedToCalendarReminders extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('calendar_reminders') && !$this->db->fieldExists('assigned_to', 'calendar_reminders')) {
            $this->forge->addColumn('calendar_reminders', [
                'assigned_to' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'priority',
                ],
            ]);
            $this->db->query('CREATE INDEX idx_calendar_reminders_assigned_to ON calendar_reminders (assigned_to)');
        }
    }

    public function down()
    {
        if ($this->db->tableExists('calendar_reminders') && $this->db->fieldExists('assigned_to', 'calendar_reminders')) {
            $this->forge->dropColumn('calendar_reminders', 'assigned_to');
        }
    }
}
