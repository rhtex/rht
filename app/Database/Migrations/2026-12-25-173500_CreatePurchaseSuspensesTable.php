<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePurchaseSuspensesTable extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('purchase_suspenses')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'suspense_number' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                ],
                'transaction_date' => [
                    'type' => 'DATE',
                ],
                'vendor_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'party_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 200,
                    'null'       => true,
                ],
                'amount' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
                'payment_mode' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'null'       => true,
                ],
                'bank_account_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'reference_no' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
                'waiting_for' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'expected_date' => [
                    'type' => 'DATE',
                    'null' => true,
                ],
                'status' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'default'    => 'Waiting for Data',
                ],
                'resolved_bill_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'attachment' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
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
            $this->forge->addKey('suspense_number');
            $this->forge->addKey('transaction_date');
            $this->forge->addKey('vendor_id');
            $this->forge->addKey('status');
            $this->forge->createTable('purchase_suspenses', true);
        }

        // Seed module & CRUD permissions
        $now = date('Y-m-d H:i:s');
        $module = $this->db->table('modules')->where('module_slug', 'suspense')->get()->getRowArray();
        if (!$module) {
            $this->db->table('modules')->insert([
                'module_name' => 'Suspense',
                'module_slug' => 'suspense',
                'status'      => 'active',
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
            $moduleId = (int) $this->db->insertID();
        } else {
            $moduleId = (int) $module['id'];
        }

        $perms = [
            ['permission_key' => 'suspense.view',   'permission_name' => 'View Suspense Transactions'],
            ['permission_key' => 'suspense.create', 'permission_name' => 'Create Suspense Transaction'],
            ['permission_key' => 'suspense.edit',   'permission_name' => 'Edit Suspense Transaction'],
            ['permission_key' => 'suspense.delete', 'permission_name' => 'Delete Suspense Transaction'],
        ];

        $adminRoles = $this->db->table('roles')
            ->whereIn('role_name', ['admin', 'Admin', 'Super Admin', 'super_admin'])
            ->get()
            ->getResultArray();
        $adminRoleIds = array_map(static fn($r) => (int) $r['id'], $adminRoles);
        if (empty($adminRoleIds)) {
            $adminRoleIds = [1];
        }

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

            foreach ($adminRoleIds as $roleId) {
                $rpExists = $this->db->table('role_permissions')
                    ->where('role_id', $roleId)
                    ->where('permission_id', $permId)
                    ->countAllResults();
                if ($rpExists === 0) {
                    $this->db->table('role_permissions')->insert([
                        'role_id'       => $roleId,
                        'permission_id' => $permId,
                    ]);
                }
            }
        }
    }

    public function down()
    {
        $this->forge->dropTable('purchase_suspenses', true);
        $keys = ['suspense.view', 'suspense.create', 'suspense.edit', 'suspense.delete'];
        $perms = $this->db->table('permissions')->whereIn('permission_key', $keys)->get()->getResultArray();
        $permIds = array_map(static fn($p) => (int) $p['id'], $perms);
        if (!empty($permIds)) {
            $this->db->table('role_permissions')->whereIn('permission_id', $permIds)->delete();
            $this->db->table('permissions')->whereIn('id', $permIds)->delete();
        }
        $this->db->table('modules')->where('module_slug', 'suspense')->delete();
    }
}
