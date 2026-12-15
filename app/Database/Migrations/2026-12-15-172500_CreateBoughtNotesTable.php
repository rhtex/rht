<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBoughtNotesTable extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('bought_notes')) {
            return;
        }

        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'period'        => ['type' => 'CHAR', 'constraint' => 7], // YYYY-MM
            'entry_date'    => ['type' => 'DATE'],
            'invoice_no'    => ['type' => 'VARCHAR', 'constraint' => 60],
            'supplier_name' => ['type' => 'VARCHAR', 'constraint' => 180],
            'qty'           => ['type' => 'DECIMAL', 'constraint' => '12,3', 'default' => 0.000],
            'amount'        => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0.00],
            'created_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('period');
        $this->forge->addKey('entry_date');
        $this->forge->addKey('supplier_name');
        $this->forge->createTable('bought_notes');
    }

    public function down()
    {
        $this->forge->dropTable('bought_notes', true);
    }
}
