<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUnloadingAndDoorDeliveryToBills extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('bills')) {
            return;
        }
        $cols = [];
        if (!$this->db->fieldExists('transport_unloading_cost', 'bills')) {
            $cols['transport_unloading_cost'] = [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0.00,
                'after'      => 'transport_delivery_charges',
            ];
        }
        if (!$this->db->fieldExists('transport_door_delivery_charges', 'bills')) {
            $cols['transport_door_delivery_charges'] = [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0.00,
                'after'      => 'transport_unloading_cost',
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
        foreach (['transport_door_delivery_charges', 'transport_unloading_cost'] as $col) {
            if ($this->db->fieldExists($col, 'bills')) {
                $this->forge->dropColumn('bills', $col);
            }
        }
    }
}
