<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAmazonOrdersTables extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('amazon_orders')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'amazon_order_id' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 64,
                ],
                'purchase_date' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'last_update_date' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'order_status' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 40,
                    'default'    => 'Pending',
                ],
                'fulfillment_channel' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'default'    => 'MFN',
                ],
                'sales_channel' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 60,
                    'default'    => 'Amazon.in',
                ],
                'buyer_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 150,
                    'null'       => true,
                ],
                'buyer_email' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 150,
                    'null'       => true,
                ],
                'buyer_phone' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 40,
                    'null'       => true,
                ],
                'shipping_address_line1' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'shipping_city' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
                'shipping_state' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
                'shipping_postal_code' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'null'       => true,
                ],
                'shipping_country' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 10,
                    'default'    => 'IN',
                ],
                'payment_method' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 40,
                    'default'    => 'Prepaid',
                ],
                'order_total' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
                'currency' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 10,
                    'default'    => 'INR',
                ],
                'tax_total' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
                'shipping_total' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
                'discount_total' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
                'marketplace_fee' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
                'net_payout' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
                'tracking_number' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
                'courier_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
                'shipped_date' => [
                    'type' => 'DATE',
                    'null' => true,
                ],
                'erp_processing_status' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 40,
                    'default'    => 'New',
                ],
                'invoice_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'raw_payload' => [
                    'type' => 'LONGTEXT',
                    'null' => true,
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
            $this->forge->addUniqueKey('amazon_order_id');
            $this->forge->addKey('purchase_date');
            $this->forge->addKey('order_status');
            $this->forge->addKey('erp_processing_status');
            $this->forge->createTable('amazon_orders');
        }

        if (!$this->db->tableExists('amazon_order_items')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'amazon_order_id_fk' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'order_item_id' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 80,
                    'null'       => true,
                ],
                'asin' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'null'       => true,
                ],
                'seller_sku' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 80,
                    'null'       => true,
                ],
                'product_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'title' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'quantity_ordered' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 1,
                ],
                'quantity_shipped' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 0,
                ],
                'item_price' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
                'item_tax' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
                'shipping_price' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
                'shipping_tax' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0.00,
                ],
                'promotion_discount' => [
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
            $this->forge->addKey('amazon_order_id_fk');
            $this->forge->addKey('seller_sku');
            $this->forge->addForeignKey('amazon_order_id_fk', 'amazon_orders', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('amazon_order_items');
        }
    }

    public function down()
    {
        $this->forge->dropTable('amazon_order_items', true);
        $this->forge->dropTable('amazon_orders', true);
    }
}
