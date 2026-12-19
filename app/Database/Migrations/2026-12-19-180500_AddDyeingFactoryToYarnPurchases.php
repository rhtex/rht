<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDyeingFactoryToYarnPurchases extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('production_yarn_purchases') && !$this->db->fieldExists('dyeing_factory_name', 'production_yarn_purchases')) {
            $this->forge->addColumn('production_yarn_purchases', [
                'dyeing_factory_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 150,
                    'null'       => true,
                    'default'    => null,
                    'after'      => 'color',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('production_yarn_purchases') && $this->db->fieldExists('dyeing_factory_name', 'production_yarn_purchases')) {
            $this->forge->dropColumn('production_yarn_purchases', 'dyeing_factory_name');
        }
    }
}
