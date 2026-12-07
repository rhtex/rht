<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateExpenseItemsTable extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('expense_items')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'expense_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'category_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'description' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                ],
                'hsn_code' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'null'       => true,
                ],
                'quantity' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '10,2',
                    'default'    => '1.00',
                ],
                'rate' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => '0.00',
                ],
                'tax_percentage' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '5,2',
                    'default'    => '0.00',
                ],
                'tax_amount' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => '0.00',
                ],
                'amount' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => '0.00',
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
            $this->forge->addKey('expense_id');
            $this->forge->addForeignKey('expense_id', 'expenses', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('expense_items');
        }

        if (!$this->db->fieldExists('roundoff_amount', 'expenses')) {
            $this->forge->addColumn('expenses', [
                'roundoff_amount' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => '0.00',
                    'after'      => 'is_gst_inclusive',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('expense_items')) {
            $this->forge->dropTable('expense_items', true);
        }
        if ($this->db->fieldExists('roundoff_amount', 'expenses')) {
            $this->forge->dropColumn('expenses', 'roundoff_amount');
        }
    }
}
