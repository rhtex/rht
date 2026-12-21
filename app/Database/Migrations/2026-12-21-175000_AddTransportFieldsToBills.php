<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTransportFieldsToBills extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('bills')) {
            return;
        }
        $cols = [];
        if (!$this->db->fieldExists('transport_type', 'bills')) {
            $cols['transport_type'] = [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'null'       => true,
                'default'    => 'Vendor Delivery',
                'after'      => 'shipping_charge',
            ];
        }
        if (!$this->db->fieldExists('transport_name', 'bills')) {
            $cols['transport_name'] = [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
                'default'    => null,
                'after'      => 'transport_type',
            ];
        }
        if (!$this->db->fieldExists('transport_cost', 'bills')) {
            $cols['transport_cost'] = [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0.00,
                'after'      => 'transport_name',
            ];
        }
        if (!$this->db->fieldExists('transport_gst', 'bills')) {
            $cols['transport_gst'] = [
                'type'       => 'DECIMAL',
                'constraint' => '5,2',
                'default'    => 0.00,
                'after'      => 'transport_cost',
            ];
        }
        if (!$this->db->fieldExists('transport_delivery_charges', 'bills')) {
            $cols['transport_delivery_charges'] = [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0.00,
                'after'      => 'transport_gst',
            ];
        }
        if (!$this->db->fieldExists('transport_lr_image', 'bills')) {
            $cols['transport_lr_image'] = [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'default'    => null,
                'after'      => 'transport_delivery_charges',
            ];
        }
        if (!empty($cols)) {
            $this->forge->addColumn('bills', $cols);
        }
    }

    public function down()
    {
        if (!$this->db->tableExists('bills')) {
            return;
        }
        foreach (['transport_lr_image', 'transport_delivery_charges', 'transport_gst', 'transport_cost', 'transport_name', 'transport_type'] as $col) {
            if ($this->db->fieldExists($col, 'bills')) {
                $this->forge->dropColumn('bills', $col);
            }
        }
    }
}
