<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAmazonCatalogAndCreditNotesTables extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('amazon_products')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'seller_sku' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 80,
                ],
                'asin' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'null'       => true,
                ],
                'fnsku' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 40,
                    'null'       => true,
                ],
                'title' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                ],
                'brand' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
                'category' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
                'fulfillment_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'default'    => 'MFN',
                ],
                'mrp' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
                'selling_price' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
                'gst_rate' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '5,2',
                    'default'    => 0.00,
                ],
                'stock_qty' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 0,
                ],
                'reserved_qty' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 0,
                ],
                'listing_status' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'default'    => 'Active',
                ],
                'notes' => [
                    'type' => 'TEXT',
                    'null' => true,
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
            $this->forge->addUniqueKey('seller_sku');
            $this->forge->addKey('asin');
            $this->forge->addKey('listing_status');
            $this->forge->createTable('amazon_products');
        }

        if (!$this->db->tableExists('amazon_credit_notes')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'credit_note_number' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                ],
                'amazon_order_id_fk' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'amazon_order_id' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 64,
                    'null'       => true,
                ],
                'credit_note_date' => [
                    'type' => 'DATE',
                ],
                'return_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'default'    => 'Customer Return',
                ],
                'buyer_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 150,
                    'null'       => true,
                ],
                'reason' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'subtotal' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
                'tax_amount' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
                'restocking_fee' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
                'refund_amount' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
                'currency' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 10,
                    'default'    => 'INR',
                ],
                'status' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'default'    => 'Issued',
                ],
                'notes' => [
                    'type' => 'TEXT',
                    'null' => true,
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
            $this->forge->addUniqueKey('credit_note_number');
            $this->forge->addKey('amazon_order_id');
            $this->forge->addKey('credit_note_date');
            $this->forge->addForeignKey('amazon_order_id_fk', 'amazon_orders', 'id', 'SET NULL', 'CASCADE');
            $this->forge->createTable('amazon_credit_notes');
        }

        if (!$this->db->tableExists('amazon_credit_note_items')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'credit_note_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'seller_sku' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 80,
                    'null'       => true,
                ],
                'asin' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'null'       => true,
                ],
                'title' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                ],
                'quantity' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 1,
                ],
                'unit_price' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
                'tax_amount' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
                'line_total' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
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
            $this->forge->addKey('credit_note_id');
            $this->forge->addForeignKey('credit_note_id', 'amazon_credit_notes', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('amazon_credit_note_items');
        }
    }

    public function down()
    {
        $this->forge->dropTable('amazon_credit_note_items', true);
        $this->forge->dropTable('amazon_credit_notes', true);
        $this->forge->dropTable('amazon_products', true);
    }
}
