<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTransportFieldsToVendorCredits extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('vendor_credits')) {
            return;
        }
        $cols = [];
        if (!$this->db->fieldExists('transport_type', 'vendor_credits')) {
            $cols['transport_type'] = ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null, 'after' => 'shipping_charge'];
        }
        if (!$this->db->fieldExists('transport_paid_type', 'vendor_credits')) {
            $cols['transport_paid_type'] = ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null, 'after' => 'transport_type'];
        }
        if (!$this->db->fieldExists('transport_name', 'vendor_credits')) {
            $cols['transport_name'] = ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null, 'after' => 'transport_paid_type'];
        }
        if (!$this->db->fieldExists('transport_cost', 'vendor_credits')) {
            $cols['transport_cost'] = ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00, 'after' => 'transport_name'];
        }
        if (!$this->db->fieldExists('transport_gst', 'vendor_credits')) {
            $cols['transport_gst'] = ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0.00, 'after' => 'transport_cost'];
        }
        if (!$this->db->fieldExists('transport_delivery_charges', 'vendor_credits')) {
            $cols['transport_delivery_charges'] = ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00, 'after' => 'transport_gst'];
        }
        if (!$this->db->fieldExists('transport_unloading_cost', 'vendor_credits')) {
            $cols['transport_unloading_cost'] = ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00, 'after' => 'transport_delivery_charges'];
        }
        if (!$this->db->fieldExists('transport_door_delivery_charges', 'vendor_credits')) {
            $cols['transport_door_delivery_charges'] = ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00, 'after' => 'transport_unloading_cost'];
        }
        if (!$this->db->fieldExists('transport_lr_image', 'vendor_credits')) {
            $cols['transport_lr_image'] = ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null, 'after' => 'transport_door_delivery_charges'];
        }
        if (!empty($cols)) {
            $this->forge->addColumn('vendor_credits', $cols);
        }
    }

    public function down()
    {
        if (!$this->db->tableExists('vendor_credits')) {
            return;
        }
        foreach ([
            'transport_lr_image', 'transport_door_delivery_charges', 'transport_unloading_cost',
            'transport_delivery_charges', 'transport_gst', 'transport_cost',
            'transport_name', 'transport_paid_type', 'transport_type',
        ] as $col) {
            if ($this->db->fieldExists($col, 'vendor_credits')) {
                $this->forge->dropColumn('vendor_credits', $col);
            }
        }
    }
}
