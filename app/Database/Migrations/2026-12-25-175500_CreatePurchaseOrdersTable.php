<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePurchaseOrdersTable extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('purchase_orders')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'po_number' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                ],
                'vendor_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'order_date' => [
                    'type' => 'DATE',
                ],
                'expected_delivery_date' => [
                    'type' => 'DATE',
                    'null' => true,
                ],
                'reference_number' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
                'status' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'default'    => 'Draft',
                ],
                'converted_to_bill_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'is_inter_state' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                ],
                'subtotal' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
                'discount_amount' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
                'discount_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'default'    => 'Fixed',
                ],
                'shipping_charge' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
                'tax_amount' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
                'roundoff_amount' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
                'adjustment_label' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'default'    => 'Adjustment',
                ],
                'adjustment_amount' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
                'total_amount' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
                'notes' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'terms' => [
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
            $this->forge->addKey('po_number');
            $this->forge->addKey('vendor_id');
            $this->forge->addKey('order_date');
            $this->forge->addKey('status');
            $this->forge->createTable('purchase_orders', true);
        }

        if (!$this->db->tableExists('purchase_order_items')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'purchase_order_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'product_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'description' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                ],
                'hsn_code' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'null'       => true,
                ],
                'quantity' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '12,2',
                    'default'    => 0.00,
                ],
                'rate' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
                'tax_percentage' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '5,2',
                    'default'    => 0.00,
                ],
                'tax_amount' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
                'amount' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('purchase_order_id');
            $this->forge->addForeignKey('purchase_order_id', 'purchase_orders', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('purchase_order_items', true);
        }

        // Seed module & CRUD permissions
        $now = date('Y-m-d H:i:s');
        $module = $this->db->table('modules')->where('module_slug', 'purchase_orders')->get()->getRowArray();
        if (!$module) {
            $this->db->table('modules')->insert([
                'module_name' => 'Purchase Orders',
                'module_slug' => 'purchase_orders',
                'status'      => 'active',
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
            $moduleId = (int) $this->db->insertID();
        } else {
            $moduleId = (int) $module['id'];
        }

        $perms = [
            ['permission_key' => 'purchase_order.view',   'permission_name' => 'View Purchase Orders'],
            ['permission_key' => 'purchase_order.create', 'permission_name' => 'Create Purchase Order'],
            ['permission_key' => 'purchase_order.edit',   'permission_name' => 'Edit Purchase Order'],
            ['permission_key' => 'purchase_order.delete', 'permission_name' => 'Delete Purchase Order'],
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
        $this->forge->dropTable('purchase_order_items', true);
        $this->forge->dropTable('purchase_orders', true);
        $keys = ['purchase_order.view', 'purchase_order.create', 'purchase_order.edit', 'purchase_order.delete'];
        $perms = $this->db->table('permissions')->whereIn('permission_key', $keys)->get()->getResultArray();
        $permIds = array_map(static fn($p) => (int) $p['id'], $perms);
        if (!empty($permIds)) {
            $this->db->table('role_permissions')->whereIn('permission_id', $permIds)->delete();
            $this->db->table('permissions')->whereIn('id', $permIds)->delete();
        }
        $this->db->table('modules')->where('module_slug', 'purchase_orders')->delete();
    }
}
