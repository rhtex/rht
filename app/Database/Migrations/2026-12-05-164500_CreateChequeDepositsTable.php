<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateChequeDepositsTable extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('cheque_deposits')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'deposit_number' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                ],
                'customer_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'invoice_payment_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'bank_account_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'cheque_number' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                ],
                'cheque_date' => [
                    'type' => 'DATE',
                ],
                'cheque_bank_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                ],
                'deposit_date' => [
                    'type' => 'DATE',
                    'null' => true,
                ],
                'amount' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '12,2',
                    'default'    => 0.00,
                ],
                'status' => [
                    'type'       => 'ENUM',
                    'constraint' => ['Received', 'Deposited', 'Cleared', 'Bounced'],
                    'default'    => 'Received',
                ],
                'notes' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'created_by' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'updated_by' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('deposit_number');
            $this->forge->addKey('customer_id');
            $this->forge->addKey('invoice_payment_id');
            $this->forge->addKey('bank_account_id');
            $this->forge->addKey('status');
            $this->forge->createTable('cheque_deposits', true);
        }

        // Seed module & permissions
        $now = date('Y-m-d H:i:s');
        $module = $this->db->table('modules')->where('module_slug', 'cheque_deposits')->get()->getRowArray();
        if (!$module) {
            $this->db->table('modules')->insert([
                'module_name' => 'Cheque Deposit',
                'module_slug' => 'cheque_deposits',
                'status'      => 'active',
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
            $moduleId = (int) $this->db->insertID();
        } else {
            $moduleId = (int) $module['id'];
        }

        $perms = [
            ['permission_key' => 'cheque_deposit.view',   'permission_name' => 'View Cheque Deposits'],
            ['permission_key' => 'cheque_deposit.create', 'permission_name' => 'Create Cheque Deposits'],
            ['permission_key' => 'cheque_deposit.edit',   'permission_name' => 'Edit Cheque Deposits'],
            ['permission_key' => 'cheque_deposit.delete', 'permission_name' => 'Delete Cheque Deposits'],
        ];

        $adminRole = $this->db->table('roles')->where('role_name', 'admin')->get()->getRowArray();
        $adminRoleId = $adminRole ? (int) $adminRole['id'] : 1;

        foreach ($perms as $p) {
            $existing = $this->db->table('permissions')->where('permission_key', $p['permission_key'])->get()->getRowArray();
            if (!$existing) {
                $this->db->table('permissions')->insert([
                    'permission_key'  => $p['permission_key'],
                    'permission_name' => $p['permission_name'],
                    'module_id'       => $moduleId,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);
                $permId = (int) $this->db->insertID();
            } else {
                $permId = (int) $existing['id'];
            }

            $rpExists = $this->db->table('role_permissions')
                ->where('role_id', $adminRoleId)
                ->where('permission_id', $permId)
                ->countAllResults();
            if ($rpExists === 0) {
                $this->db->table('role_permissions')->insert([
                    'role_id'       => $adminRoleId,
                    'permission_id' => $permId,
                ]);
            }
        }
    }

    public function down()
    {
        $this->forge->dropTable('cheque_deposits', true);
    }
}
