<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddYarnTypeToYarnPurchases extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('production_yarn_purchases')) {
            if (!$this->db->fieldExists('yarn_type', 'production_yarn_purchases')) {
                $this->forge->addColumn('production_yarn_purchases', [
                    'yarn_type' => [
                        'type'       => 'VARCHAR',
                        'constraint' => 20,
                        'default'    => 'Raw',
                        'after'      => 'material_type',
                    ],
                ]);
            }
            if (!$this->db->fieldExists('color', 'production_yarn_purchases')) {
                $this->forge->addColumn('production_yarn_purchases', [
                    'color' => [
                        'type'       => 'VARCHAR',
                        'constraint' => 100,
                        'null'       => true,
                        'default'    => 'Raw',
                        'after'      => 'yarn_type',
                    ],
                ]);
            }
        }
    }

    public function down()
    {
        if ($this->db->tableExists('production_yarn_purchases')) {
            if ($this->db->fieldExists('color', 'production_yarn_purchases')) {
                $this->forge->dropColumn('production_yarn_purchases', 'color');
            }
            if ($this->db->fieldExists('yarn_type', 'production_yarn_purchases')) {
                $this->forge->dropColumn('production_yarn_purchases', 'yarn_type');
            }
        }
    }
}
