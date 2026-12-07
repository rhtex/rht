<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddGstBillFieldsToExpenses extends Migration
{
    public function up()
    {
        $fields = [
            'is_gst_bill' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'after'      => 'paid_to',
            ],
            'is_inter_state' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'after'      => 'is_gst_bill',
            ],
            'vendor_gstin' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
                'after'      => 'is_inter_state',
            ],
            'cgst_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => '0.00',
                'after'      => 'tax_amount',
            ],
            'sgst_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => '0.00',
                'after'      => 'cgst_amount',
            ],
            'igst_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => '0.00',
                'after'      => 'sgst_amount',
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
        foreach (['is_gst_bill', 'is_inter_state', 'vendor_gstin', 'cgst_amount', 'sgst_amount', 'igst_amount'] as $col) {
            if ($this->db->fieldExists($col, 'expenses')) {
                $this->forge->dropColumn('expenses', $col);
            }
        }
    }
}
