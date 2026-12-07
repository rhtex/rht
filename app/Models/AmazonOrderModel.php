<?php

namespace App\Models;

use CodeIgniter\Model;

class AmazonOrderModel extends Model
{
    protected $table            = 'amazon_orders';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'amazon_order_id',
        'purchase_date',
        'last_update_date',
        'order_status',
        'fulfillment_channel',
        'sales_channel',
        'buyer_name',
        'buyer_email',
        'buyer_phone',
        'shipping_address_line1',
        'shipping_city',
        'shipping_state',
        'shipping_postal_code',
        'shipping_country',
        'payment_method',
        'order_total',
        'currency',
        'tax_total',
        'shipping_total',
        'discount_total',
        'marketplace_fee',
        'net_payout',
        'tracking_number',
        'courier_name',
        'shipped_date',
        'erp_processing_status',
        'invoice_id',
        'raw_payload',
        'notes',
    ];

    public function getFilteredBuilder(array $filters = [])
    {
        $builder = $this->db->table('amazon_orders ao')
            ->select('ao.*, inv.invoice_number, COUNT(aoi.id) as items_count, COALESCE(SUM(aoi.quantity_ordered), 0) as total_qty')
            ->join('amazon_order_items aoi', 'aoi.amazon_order_id_fk = ao.id', 'left')
            ->join('invoices inv', 'inv.id = ao.invoice_id', 'left')
            ->groupBy('ao.id');

        if (!empty($filters['search'])) {
            $q = trim((string) $filters['search']);
            $builder->groupStart()
                ->like('ao.amazon_order_id', $q)
                ->orLike('ao.buyer_name', $q)
                ->orLike('ao.shipping_city', $q)
                ->orLike('ao.tracking_number', $q)
                ->orLike('aoi.seller_sku', $q)
                ->orLike('aoi.asin', $q)
                ->groupEnd();
        }

        if (!empty($filters['order_status'])) {
            $builder->where('ao.order_status', $filters['order_status']);
        }

        if (!empty($filters['processing_status'])) {
            $builder->where('ao.erp_processing_status', $filters['processing_status']);
        }

        if (!empty($filters['fulfillment_channel'])) {
            $builder->where('ao.fulfillment_channel', $filters['fulfillment_channel']);
        }

        if (!empty($filters['from_date'])) {
            $builder->where('DATE(ao.purchase_date) >=', $filters['from_date']);
        }

        if (!empty($filters['to_date'])) {
            $builder->where('DATE(ao.purchase_date) <=', $filters['to_date']);
        }

        $builder->orderBy('ao.purchase_date', 'DESC')->orderBy('ao.id', 'DESC');
        return $builder;
    }

    public function getSummaryStats(): array
    {
        $row = $this->db->table('amazon_orders')
            ->select("
                COUNT(*) AS total_orders,
                SUM(CASE WHEN order_status IN ('Pending', 'Unshipped', 'PartiallyShipped') THEN 1 ELSE 0 END) AS pending_orders,
                SUM(CASE WHEN order_status = 'Shipped' THEN 1 ELSE 0 END) AS shipped_orders,
                SUM(CASE WHEN order_status IN ('Canceled', 'Cancelled', 'Unfulfillable') OR erp_processing_status IN ('Cancelled', 'Returned') THEN 1 ELSE 0 END) AS cancelled_returned,
                COALESCE(SUM(CASE WHEN order_status NOT IN ('Canceled', 'Cancelled') THEN order_total ELSE 0 END), 0) AS total_sales,
                COALESCE(SUM(CASE WHEN order_status NOT IN ('Canceled', 'Cancelled') THEN net_payout ELSE 0 END), 0) AS total_payout
            ")
            ->get()
            ->getRowArray();

        return $row ?: [
            'total_orders'       => 0,
            'pending_orders'     => 0,
            'shipped_orders'     => 0,
            'cancelled_returned' => 0,
            'total_sales'        => 0,
            'total_payout'       => 0,
        ];
    }

    public function findWithItems(int $id): ?array
    {
        $order = $this->db->table('amazon_orders ao')
            ->select('ao.*, inv.invoice_number')
            ->join('invoices inv', 'inv.id = ao.invoice_id', 'left')
            ->where('ao.id', $id)
            ->get()
            ->getRowArray();

        if (!$order) {
            return null;
        }

        $items = $this->db->table('amazon_order_items aoi')
            ->select('aoi.*, p.product_name as erp_product_name, p.product_code as erp_product_code')
            ->join('products p', 'p.id = aoi.product_id', 'left')
            ->where('aoi.amazon_order_id_fk', $id)
            ->orderBy('aoi.id', 'ASC')
            ->get()
            ->getResultArray();

        $order['items'] = $items;
        return $order;
    }
}
