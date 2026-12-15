<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateUpiQrTables extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('bank_accounts') && !$this->db->fieldExists('upi_id', 'bank_accounts')) {
            $this->forge->addColumn('bank_accounts', [
                'upi_id' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                    'after'      => 'ifsc_code',
                ],
            ]);
        }

        if (!$this->db->tableExists('upi_qrs')) {
            $this->forge->addField([
                'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'bank_account_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'upi_id'          => ['type' => 'VARCHAR', 'constraint' => 100],
                'payee_name'      => ['type' => 'VARCHAR', 'constraint' => 150],
                'amount'          => ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => true],
                'description'     => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'tr_ref'          => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
                'upi_uri'         => ['type' => 'TEXT'],
                'created_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'      => ['type' => 'DATETIME', 'null' => true],
                'updated_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('bank_account_id');
            $this->forge->createTable('upi_qrs');
        }
    }

    public function down()
    {
        $this->forge->dropTable('upi_qrs', true);
        if ($this->db->tableExists('bank_accounts') && $this->db->fieldExists('upi_id', 'bank_accounts')) {
            $this->forge->dropColumn('bank_accounts', 'upi_id');
        }
    }
}
