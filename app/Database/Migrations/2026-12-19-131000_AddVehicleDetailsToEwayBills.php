<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddVehicleDetailsToEwayBills extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('eway_bills') && !$this->db->fieldExists('vehicle_details', 'eway_bills')) {
            $this->forge->addColumn('eway_bills', [
                'vehicle_details' => [
                    'type'  => 'TEXT',
                    'null'  => true,
                    'after' => 'vehicle_type',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('eway_bills') && $this->db->fieldExists('vehicle_details', 'eway_bills')) {
            $this->forge->dropColumn('eway_bills', 'vehicle_details');
        }
    }
}
