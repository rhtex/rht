<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCalendarReminderHistoryTable extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('calendar_reminder_history')) {
            return;
        }

        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'reminder_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'reminder_title'  => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'action'          => ['type' => 'VARCHAR', 'constraint' => 30], // created, updated, completed, reopened, deleted
            'summary'         => ['type' => 'TEXT', 'null' => true],
            'old_values'      => ['type' => 'TEXT', 'null' => true],
            'new_values'      => ['type' => 'TEXT', 'null' => true],
            'changed_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'changed_by_name' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('reminder_id');
        $this->forge->addKey('created_at');
        $this->forge->createTable('calendar_reminder_history');
    }

    public function down()
    {
        $this->forge->dropTable('calendar_reminder_history', true);
    }
}
