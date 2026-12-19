<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddChallanImageToChequeDeposits extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('cheque_deposits') && !$this->db->fieldExists('challan_image', 'cheque_deposits')) {
            $this->forge->addColumn('cheque_deposits', [
                'challan_image' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'cheque_image',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('cheque_deposits') && $this->db->fieldExists('challan_image', 'cheque_deposits')) {
            $this->forge->dropColumn('cheque_deposits', 'challan_image');
        }
    }
}
