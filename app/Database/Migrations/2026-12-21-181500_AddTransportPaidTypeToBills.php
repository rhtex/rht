<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTransportPaidTypeToBills extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('bills') && !$this->db->fieldExists('transport_paid_type', 'bills')) {
            $this->forge->addColumn('bills', [
                'transport_paid_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'null'       => true,
                    'default'    => null,
                    'after'      => 'transport_type',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('bills') && $this->db->fieldExists('transport_paid_type', 'bills')) {
            $this->forge->dropColumn('bills', 'transport_paid_type');
        }
    }
}
