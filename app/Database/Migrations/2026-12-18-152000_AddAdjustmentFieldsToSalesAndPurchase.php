<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAdjustmentFieldsToSalesAndPurchase extends Migration
{
    private array $tables = [
        'quotations',
        'sales_orders',
        'invoices',
        'sales_returns',
        'bills',
        'vendor_credits',
    ];

    public function up()
    {
        foreach ($this->tables as $table) {
            if (!$this->db->tableExists($table)) {
                continue;
            }
            if (!$this->db->fieldExists('adjustment_label', $table)) {
                $this->forge->addColumn($table, [
                    'adjustment_label' => [
                        'type'       => 'VARCHAR',
                        'constraint' => 100,
                        'null'       => true,
                    ],
                ]);
            }
            if (!$this->db->fieldExists('adjustment_amount', $table)) {
                $this->forge->addColumn($table, [
                    'adjustment_amount' => [
                        'type'       => 'DECIMAL',
                        'constraint' => '15,2',
                        'default'    => 0.00,
                    ],
                ]);
            }
        }
    }

    public function down()
    {
        foreach ($this->tables as $table) {
            if (!$this->db->tableExists($table)) {
                continue;
            }
            if ($this->db->fieldExists('adjustment_amount', $table)) {
                $this->forge->dropColumn($table, 'adjustment_amount');
            }
            if ($this->db->fieldExists('adjustment_label', $table)) {
                $this->forge->dropColumn($table, 'adjustment_label');
            }
        }
    }
}
