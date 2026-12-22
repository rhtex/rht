<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTransportFieldsToInvoicesAndSalesReturns extends Migration
{
    public function up()
    {
        $fields = [
            'transport_type' => [
                'type' => 'VARCHAR',
                'constraint' => 50,
                'null' => true,
            ],
            'transport_paid_type' => [
                'type' => 'VARCHAR',
                'constraint' => 50,
                'null' => true,
            ],
            'transport_cost' => [
                'type' => 'DECIMAL',
                'constraint' => '15,2',
                'default' => 0.00,
                'null' => false,
            ],
            'transport_gst' => [
                'type' => 'DECIMAL',
                'constraint' => '5,2',
                'default' => 0.00,
                'null' => false,
            ],
            'transport_delivery_charges' => [
                'type' => 'DECIMAL',
                'constraint' => '15,2',
                'default' => 0.00,
                'null' => false,
            ],
            'transport_unloading_cost' => [
                'type' => 'DECIMAL',
                'constraint' => '15,2',
                'default' => 0.00,
                'null' => false,
            ],
            'transport_door_delivery_charges' => [
                'type' => 'DECIMAL',
                'constraint' => '15,2',
                'default' => 0.00,
                'null' => false,
            ],
            'transport_lr_image' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => true,
            ],
        ];

        foreach (['invoices', 'sales_returns'] as $table) {
            $toAdd = [];
            foreach ($fields as $col => $def) {
                if (!$this->db->fieldExists($col, $table)) {
                    $toAdd[$col] = $def;
                }
            }
            if (!empty($toAdd)) {
                $this->forge->addColumn($table, $toAdd);
            }
        }
    }

    public function down()
    {
        $cols = [
            'transport_type',
            'transport_paid_type',
            'transport_cost',
            'transport_gst',
            'transport_delivery_charges',
            'transport_unloading_cost',
            'transport_door_delivery_charges',
            'transport_lr_image',
        ];

        foreach (['invoices', 'sales_returns'] as $table) {
            foreach ($cols as $col) {
                if ($this->db->fieldExists($col, $table)) {
                    $this->forge->dropColumn($table, $col);
                }
            }
        }
    }
}
