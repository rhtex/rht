<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddFinancialFieldsToVendorCredits extends Migration
{
    public function up()
    {
        $fields = [];
        $candidates = [
            'is_inter_state'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'after' => 'bill_id'],
            'subtotal'        => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00, 'after' => 'is_inter_state'],
            'discount_amount' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00, 'after' => 'subtotal'],
            'discount_type'   => ['type' => 'ENUM', 'constraint' => ['Fixed', 'Percentage'], 'default' => 'Percentage', 'after' => 'discount_amount'],
            'shipping_charge' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00, 'after' => 'discount_type'],
            'roundoff_amount' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0.00, 'after' => 'shipping_charge'],
            'cgst_amount'     => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00, 'after' => 'roundoff_amount'],
            'sgst_amount'     => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00, 'after' => 'cgst_amount'],
            'igst_amount'     => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00, 'after' => 'sgst_amount'],
            'tax_amount'      => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00, 'after' => 'igst_amount'],
        ];

        foreach ($candidates as $col => $def) {
            if (!$this->db->fieldExists($col, 'vendor_credits')) {
                $fields[$col] = $def;
            }
        }

        if (!empty($fields)) {
            $this->forge->addColumn('vendor_credits', $fields);
        }
    }

    public function down()
    {
        foreach (['is_inter_state', 'subtotal', 'discount_amount', 'discount_type', 'shipping_charge', 'roundoff_amount', 'cgst_amount', 'sgst_amount', 'igst_amount', 'tax_amount'] as $col) {
            if ($this->db->fieldExists($col, 'vendor_credits')) {
                $this->forge->dropColumn('vendor_credits', $col);
            }
        }
    }
}
