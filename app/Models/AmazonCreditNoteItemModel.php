<?php

namespace App\Models;

use CodeIgniter\Model;

class AmazonCreditNoteItemModel extends Model
{
    protected $table            = 'amazon_credit_note_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'credit_note_id',
        'seller_sku',
        'asin',
        'title',
        'quantity',
        'unit_price',
        'tax_amount',
        'line_total',
    ];
}
