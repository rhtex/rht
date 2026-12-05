<?php

namespace App\Models;

use CodeIgniter\Model;

class VendorCreditItemModel extends Model
{
    protected $table            = 'vendor_credit_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'vendor_credit_id',
        'product_id',
        'description',
        'hsn_code',
        'unit',
        'quantity',
        'rate',
        'tax_percentage',
        'tax_amount',
        'amount',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getItemsByCredit(int $creditId): array
    {
        return $this->select('vendor_credit_items.*, products.product_name, products.barcode')
            ->join('products', 'products.id = vendor_credit_items.product_id', 'left')
            ->where('vendor_credit_items.vendor_credit_id', $creditId)
            ->orderBy('vendor_credit_items.id', 'ASC')
            ->findAll();
    }
}
