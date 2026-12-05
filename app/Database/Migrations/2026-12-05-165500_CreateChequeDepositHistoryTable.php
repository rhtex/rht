<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateChequeDepositHistoryTable extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('cheque_deposit_history')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'cheque_deposit_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'action' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                ],
                'status_from' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'null'       => true,
                ],
                'status_to' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                ],
                'bank_account_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'deposit_date' => [
                    'type' => 'DATE',
                    'null' => true,
                ],
                'remarks' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'created_by' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('cheque_deposit_id');
            $this->forge->createTable('cheque_deposit_history', true);
        }

        // Backfill initial history for any existing cheque_deposits rows
        $existing = $this->db->table('cheque_deposits')->get()->getResultArray();
        foreach ($existing as $row) {
            $hasHistory = $this->db->table('cheque_deposit_history')
                ->where('cheque_deposit_id', (int) $row['id'])
                ->countAllResults();
            if ($hasHistory === 0) {
                $this->db->table('cheque_deposit_history')->insert([
                    'cheque_deposit_id' => (int) $row['id'],
                    'action'            => $row['status'] === 'Received' ? 'Created' : $row['status'],
                    'status_from'       => null,
                    'status_to'         => $row['status'],
                    'bank_account_id'   => $row['bank_account_id'],
                    'deposit_date'      => $row['deposit_date'],
                    'remarks'           => $row['notes'],
                    'created_by'        => $row['created_by'],
                    'created_at'        => $row['created_at'] ?: date('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    public function down()
    {
        $this->forge->dropTable('cheque_deposit_history', true);
    }
}
