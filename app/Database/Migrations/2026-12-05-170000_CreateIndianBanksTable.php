<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateIndianBanksTable extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('indian_banks')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'bank_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 150,
                ],
                'short_code' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'null'       => true,
                ],
                'status' => [
                    'type'       => 'ENUM',
                    'constraint' => ['active', 'inactive'],
                    'default'    => 'active',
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
            $this->forge->addUniqueKey('bank_name');
            $this->forge->createTable('indian_banks', true);
        }

        $now = date('Y-m-d H:i:s');
        $banks = [
            ['State Bank of India', 'SBI'],
            ['HDFC Bank', 'HDFC'],
            ['ICICI Bank', 'ICICI'],
            ['Axis Bank', 'AXIS'],
            ['Kotak Mahindra Bank', 'KOTAK'],
            ['Karur Vysya Bank', 'KVB'],
            ['City Union Bank', 'CUB'],
            ['Tamilnad Mercantile Bank', 'TMB'],
            ['Indian Bank', 'IB'],
            ['Indian Overseas Bank', 'IOB'],
            ['Canara Bank', 'CANARA'],
            ['Bank of Baroda', 'BOB'],
            ['Punjab National Bank', 'PNB'],
            ['Union Bank of India', 'UBI'],
            ['Federal Bank', 'FEDERAL'],
            ['South Indian Bank', 'SIB'],
            ['IndusInd Bank', 'INDUSIND'],
            ['IDBI Bank', 'IDBI'],
            ['Yes Bank', 'YES'],
            ['IDFC First Bank', 'IDFC'],
            ['Bank of India', 'BOI'],
            ['Central Bank of India', 'CBI'],
            ['UCO Bank', 'UCO'],
            ['Bank of Maharashtra', 'BOM'],
            ['Punjab & Sind Bank', 'PSB'],
            ['Bandhan Bank', 'BANDHAN'],
            ['RBL Bank', 'RBL'],
            ['Karnataka Bank', 'KBL'],
            ['CSB Bank', 'CSB'],
            ['Dhanlaxmi Bank', 'DLB'],
            ['DBS Bank India', 'DBS'],
            ['Equitas Small Finance Bank', 'EQUITAS'],
            ['AU Small Finance Bank', 'AU'],
            ['Ujjivan Small Finance Bank', 'UJJIVAN'],
            ['ESAF Small Finance Bank', 'ESAF'],
            ['Standard Chartered Bank', 'SCB'],
            ['HSBC Bank', 'HSBC'],
            ['Citibank', 'CITI'],
            ['Deutsche Bank', 'DB'],
            ['Saraswat Co-operative Bank', 'SARASWAT'],
        ];

        foreach ($banks as [$name, $code]) {
            $exists = $this->db->table('indian_banks')->where('bank_name', $name)->countAllResults();
            if ($exists === 0) {
                $this->db->table('indian_banks')->insert([
                    'bank_name'  => $name,
                    'short_code' => $code,
                    'status'     => 'active',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Seed module & permissions
        $module = $this->db->table('modules')->where('module_slug', 'indian_banks')->get()->getRowArray();
        if (!$module) {
            $this->db->table('modules')->insert([
                'module_name' => 'Indian Banks',
                'module_slug' => 'indian_banks',
                'status'      => 'active',
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
            $moduleId = (int) $this->db->insertID();
        } else {
            $moduleId = (int) $module['id'];
        }

        $perms = [
            ['permission_key' => 'indian_bank.view',   'permission_name' => 'View Indian Banks'],
            ['permission_key' => 'indian_bank.create', 'permission_name' => 'Create Indian Banks'],
            ['permission_key' => 'indian_bank.edit',   'permission_name' => 'Edit Indian Banks'],
            ['permission_key' => 'indian_bank.delete', 'permission_name' => 'Delete Indian Banks'],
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
        $this->forge->dropTable('indian_banks', true);
    }
}
