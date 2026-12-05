<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddChequeImageToChequeDeposits extends Migration
{
    public function up()
    {
        if (!$this->db->fieldExists('cheque_image', 'cheque_deposits')) {
            $this->forge->addColumn('cheque_deposits', [
                'cheque_image' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'notes',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('cheque_image', 'cheque_deposits')) {
            $this->forge->dropColumn('cheque_deposits', 'cheque_image');
        }
    }
}
