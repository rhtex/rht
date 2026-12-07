<?php

namespace App\Models;

use CodeIgniter\Model;

class AmazonProductModel extends Model
{
    protected $table            = 'amazon_products';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'seller_sku',
        'asin',
        'fnsku',
        'title',
        'brand',
        'category',
        'fulfillment_type',
        'mrp',
        'selling_price',
        'gst_rate',
        'stock_qty',
        'reserved_qty',
        'listing_status',
        'notes',
    ];

    public function getFiltered(array $filters = []): array
    {
        $builder = $this->db->table('amazon_products ap')
            ->select('ap.*, COALESCE(SUM(aoi.quantity_ordered), 0) as total_sold_qty')
            ->join('amazon_order_items aoi', 'aoi.seller_sku = ap.seller_sku', 'left')
            ->groupBy('ap.id');

        if (!empty($filters['search'])) {
            $q = trim((string) $filters['search']);
            $builder->groupStart()
                ->like('ap.seller_sku', $q)
                ->orLike('ap.asin', $q)
                ->orLike('ap.fnsku', $q)
                ->orLike('ap.title', $q)
                ->orLike('ap.brand', $q)
                ->groupEnd();
        }

        if (!empty($filters['fulfillment_type'])) {
            $builder->where('ap.fulfillment_type', $filters['fulfillment_type']);
        }

        if (!empty($filters['listing_status'])) {
            $builder->where('ap.listing_status', $filters['listing_status']);
        }

        return $builder->orderBy('ap.id', 'DESC')->get()->getResultArray();
    }

    public function getSummaryStats(): array
    {
        $row = $this->db->table('amazon_products')
            ->select("
                COUNT(*) as total_skus,
                SUM(CASE WHEN listing_status = 'Active' THEN 1 ELSE 0 END) as active_skus,
                SUM(CASE WHEN stock_qty <= 0 OR listing_status = 'Out of Stock' THEN 1 ELSE 0 END) as out_of_stock,
                COALESCE(SUM(stock_qty), 0) as total_stock_units,
                COALESCE(SUM(stock_qty * selling_price), 0) as inventory_value
            ")
            ->get()
            ->getRowArray();

        return $row ?: [
            'total_skus'        => 0,
            'active_skus'       => 0,
            'out_of_stock'      => 0,
            'total_stock_units' => 0,
            'inventory_value'   => 0,
        ];
    }
}
