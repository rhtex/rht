<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class EnhanceExpensesTable extends Migration
{
    public function up()
    {
        $fields = [
            'vendor_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'category',
            ],
            'paid_to' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
                'after'      => 'vendor_id',
            ],
            'subtotal' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => '0.00',
                'after'      => 'paid_to',
            ],
            'tax_percentage' => [
                'type'       => 'DECIMAL',
                'constraint' => '5,2',
                'default'    => '0.00',
                'after'      => 'subtotal',
            ],
            'tax_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => '0.00',
                'after'      => 'tax_percentage',
            ],
            'is_gst_inclusive' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'after'      => 'tax_amount',
            ],
            'receipt_file' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'reference_number',
            ],
            'created_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'receipt_file',
            ],
            'updated_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'created_by',
            ],
        ];

        $toAdd = [];
        foreach ($fields as $col => $def) {
            if (!$this->db->fieldExists($col, 'expenses')) {
                $toAdd[$col] = $def;
            }
        }
        if (!empty($toAdd)) {
            $this->forge->addColumn('expenses', $toAdd);
        }
    }

    public function down()
    {
        $cols = ['vendor_id', 'paid_to', 'subtotal', 'tax_percentage', 'tax_amount', 'is_gst_inclusive', 'receipt_file', 'created_by', 'updated_by'];
        foreach ($cols as $col) {
            if ($this->db->fieldExists($col, 'expenses')) {
                $this->forge->dropColumn('expenses', $col);
            }
        }
    }
}
