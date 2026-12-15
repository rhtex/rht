<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateGstFilingsTable extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('gst_filings')) {
            return;
        }

        $money = static fn(): array => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00];

        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            // Return identity
            'return_type'    => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'GSTR-3B'],
            'financial_year' => ['type' => 'VARCHAR', 'constraint' => 9, 'null' => true],
            'tax_period'     => ['type' => 'CHAR', 'constraint' => 7, 'null' => true], // YYYY-MM (null for annual returns)
            'gstin'          => ['type' => 'VARCHAR', 'constraint' => 15, 'null' => true],
            // Filing status
            'status'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Pending'],
            'due_date'       => ['type' => 'DATE', 'null' => true],
            'filed_date'     => ['type' => 'DATE', 'null' => true],
            'arn'            => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            // Approximate / estimated figures (before filing)
            'est_output_tax'   => $money(),
            'est_itc'          => $money(),
            'est_net_payable'  => $money(),
            // Actual filed - outward supplies (output tax liability)
            'out_taxable'    => $money(),
            'out_igst'       => $money(),
            'out_cgst'       => $money(),
            'out_sgst'       => $money(),
            'out_cess'       => $money(),
            // Actual filed - ITC claimed
            'itc_igst'       => $money(),
            'itc_cgst'       => $money(),
            'itc_sgst'       => $money(),
            'itc_cess'       => $money(),
            'itc_reversed'   => $money(),
            // Actual payment
            'paid_igst'      => $money(),
            'paid_cgst'      => $money(),
            'paid_sgst'      => $money(),
            'paid_cess'      => $money(),
            'interest'       => $money(),
            'late_fee'       => $money(),
            'penalty'        => $money(),
            'payment_date'   => ['type' => 'DATE', 'null' => true],
            'challan_no'     => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            // Balances / refunds
            'itc_carry_forward' => $money(),
            'refund_claimed'    => $money(),
            'notes'          => ['type' => 'TEXT', 'null' => true],
            'created_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['financial_year', 'return_type']);
        $this->forge->addKey('tax_period');
        $this->forge->addKey('status');
        $this->forge->createTable('gst_filings');
    }

    public function down()
    {
        $this->forge->dropTable('gst_filings', true);
    }
}
