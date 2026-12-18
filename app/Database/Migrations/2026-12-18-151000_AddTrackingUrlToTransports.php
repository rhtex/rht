<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTrackingUrlToTransports extends Migration
{
    public function up()
    {
        if (!$this->db->fieldExists('tracking_url', 'transports')) {
            $this->forge->addColumn('transports', [
                'tracking_url' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 500,
                    'null'       => true,
                    'after'      => 'zoho_transporter_id',
                ],
            ]);
        }

        if (!$this->db->fieldExists('tracking_query_params', 'transports')) {
            $this->forge->addColumn('transports', [
                'tracking_query_params' => [
                    'type'  => 'TEXT',
                    'null'  => true,
                    'after' => 'tracking_url',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('tracking_query_params', 'transports')) {
            $this->forge->dropColumn('transports', 'tracking_query_params');
        }
        if ($this->db->fieldExists('tracking_url', 'transports')) {
            $this->forge->dropColumn('transports', 'tracking_url');
        }
    }
}
