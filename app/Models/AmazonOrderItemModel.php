<?php

namespace App\Models;

use CodeIgniter\Model;

class AmazonOrderItemModel extends Model
{
    protected $table            = 'amazon_order_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'amazon_order_id_fk',
        'order_item_id',
        'asin',
        'seller_sku',
        'product_id',
        'title',
        'quantity_ordered',
        'quantity_shipped',
        'item_price',
        'item_tax',
        'shipping_price',
        'shipping_tax',
        'promotion_discount',
        'line_total',
    ];
}
