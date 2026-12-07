<?php

namespace App\Services\Amazon;

class AmazonSchemaService
{
    private static bool $checked = false;

    /**
     * Ensures standalone Amazon module tables exist when deployed without CLI migrate access.
     */
    public static function ensureTablesExist(): void
    {
        if (self::$checked) {
            return;
        }
        self::$checked = true;

        $db = db_connect();
        if (
            $db->tableExists('amazon_orders')
            && $db->tableExists('amazon_order_items')
            && $db->tableExists('amazon_products')
            && $db->tableExists('amazon_credit_notes')
            && $db->tableExists('amazon_credit_note_items')
        ) {
            return;
        }

        $queries = [
            "CREATE TABLE IF NOT EXISTS `amazon_orders` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `amazon_order_id` VARCHAR(64) NOT NULL,
                `purchase_date` DATETIME NULL DEFAULT NULL,
                `last_update_date` DATETIME NULL DEFAULT NULL,
                `order_status` VARCHAR(40) NOT NULL DEFAULT 'Pending',
                `fulfillment_channel` VARCHAR(20) NOT NULL DEFAULT 'MFN',
                `sales_channel` VARCHAR(60) NOT NULL DEFAULT 'Amazon.in',
                `buyer_name` VARCHAR(150) NULL DEFAULT NULL,
                `buyer_email` VARCHAR(150) NULL DEFAULT NULL,
                `buyer_phone` VARCHAR(40) NULL DEFAULT NULL,
                `shipping_address_line1` VARCHAR(255) NULL DEFAULT NULL,
                `shipping_city` VARCHAR(100) NULL DEFAULT NULL,
                `shipping_state` VARCHAR(100) NULL DEFAULT NULL,
                `shipping_postal_code` VARCHAR(30) NULL DEFAULT NULL,
                `shipping_country` VARCHAR(10) NOT NULL DEFAULT 'IN',
                `payment_method` VARCHAR(40) NOT NULL DEFAULT 'Prepaid',
                `order_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `currency` VARCHAR(10) NOT NULL DEFAULT 'INR',
                `tax_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `shipping_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `discount_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `marketplace_fee` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `net_payout` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `tracking_number` VARCHAR(100) NULL DEFAULT NULL,
                `courier_name` VARCHAR(100) NULL DEFAULT NULL,
                `shipped_date` DATE NULL DEFAULT NULL,
                `erp_processing_status` VARCHAR(40) NOT NULL DEFAULT 'New',
                `invoice_id` INT(11) UNSIGNED NULL DEFAULT NULL,
                `raw_payload` LONGTEXT NULL DEFAULT NULL,
                `notes` TEXT NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `amazon_order_id` (`amazon_order_id`),
                KEY `purchase_date` (`purchase_date`),
                KEY `order_status` (`order_status`),
                KEY `erp_processing_status` (`erp_processing_status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `amazon_order_items` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `amazon_order_id_fk` INT(11) UNSIGNED NOT NULL,
                `order_item_id` VARCHAR(80) NULL DEFAULT NULL,
                `asin` VARCHAR(30) NULL DEFAULT NULL,
                `seller_sku` VARCHAR(80) NULL DEFAULT NULL,
                `product_id` INT(11) UNSIGNED NULL DEFAULT NULL,
                `title` VARCHAR(255) NULL DEFAULT NULL,
                `quantity_ordered` INT(11) NOT NULL DEFAULT 1,
                `quantity_shipped` INT(11) NOT NULL DEFAULT 0,
                `item_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `item_tax` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `shipping_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `shipping_tax` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `promotion_discount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `line_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `amazon_order_id_fk` (`amazon_order_id_fk`),
                KEY `seller_sku` (`seller_sku`),
                CONSTRAINT `fk_amazon_order_items_order` FOREIGN KEY (`amazon_order_id_fk`) REFERENCES `amazon_orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `amazon_products` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `seller_sku` VARCHAR(80) NOT NULL,
                `asin` VARCHAR(30) NULL DEFAULT NULL,
                `fnsku` VARCHAR(40) NULL DEFAULT NULL,
                `title` VARCHAR(255) NOT NULL,
                `brand` VARCHAR(100) NULL DEFAULT NULL,
                `category` VARCHAR(100) NULL DEFAULT NULL,
                `fulfillment_type` VARCHAR(20) NOT NULL DEFAULT 'MFN',
                `mrp` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `selling_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `gst_rate` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                `stock_qty` INT(11) NOT NULL DEFAULT 0,
                `reserved_qty` INT(11) NOT NULL DEFAULT 0,
                `listing_status` VARCHAR(30) NOT NULL DEFAULT 'Active',
                `notes` TEXT NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `seller_sku` (`seller_sku`),
                KEY `asin` (`asin`),
                KEY `listing_status` (`listing_status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `amazon_credit_notes` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `credit_note_number` VARCHAR(50) NOT NULL,
                `amazon_order_id_fk` INT(11) UNSIGNED NULL DEFAULT NULL,
                `amazon_order_id` VARCHAR(64) NULL DEFAULT NULL,
                `credit_note_date` DATE NOT NULL,
                `return_type` VARCHAR(50) NOT NULL DEFAULT 'Customer Return',
                `buyer_name` VARCHAR(150) NULL DEFAULT NULL,
                `reason` VARCHAR(255) NULL DEFAULT NULL,
                `subtotal` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `tax_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `restocking_fee` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `refund_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `currency` VARCHAR(10) NOT NULL DEFAULT 'INR',
                `status` VARCHAR(30) NOT NULL DEFAULT 'Issued',
                `notes` TEXT NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `credit_note_number` (`credit_note_number`),
                KEY `amazon_order_id` (`amazon_order_id`),
                KEY `credit_note_date` (`credit_note_date`),
                CONSTRAINT `fk_amazon_credit_notes_order` FOREIGN KEY (`amazon_order_id_fk`) REFERENCES `amazon_orders` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `amazon_credit_note_items` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `credit_note_id` INT(11) UNSIGNED NOT NULL,
                `seller_sku` VARCHAR(80) NULL DEFAULT NULL,
                `asin` VARCHAR(30) NULL DEFAULT NULL,
                `title` VARCHAR(255) NOT NULL,
                `quantity` INT(11) NOT NULL DEFAULT 1,
                `unit_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `tax_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `line_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `credit_note_id` (`credit_note_id`),
                CONSTRAINT `fk_amazon_cn_items_cn` FOREIGN KEY (`credit_note_id`) REFERENCES `amazon_credit_notes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ];

        foreach ($queries as $sql) {
            $db->query($sql);
        }
    }
}
