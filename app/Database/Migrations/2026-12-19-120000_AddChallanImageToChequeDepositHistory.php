<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddChallanImageToChequeDepositHistory extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('cheque_deposit_history') && !$this->db->fieldExists('challan_image', 'cheque_deposit_history')) {
            $this->forge->addColumn('cheque_deposit_history', [
                'challan_image' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'deposit_date',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('cheque_deposit_history') && $this->db->fieldExists('challan_image', 'cheque_deposit_history')) {
            $this->forge->dropColumn('cheque_deposit_history', 'challan_image');
        }
    }
}
