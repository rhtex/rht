<?php

namespace App\Models;

use CodeIgniter\Model;

class PurchaseOrderModel extends Model
{
    protected $table            = 'purchase_orders';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'purchase_order_number',
        'vendor_id',
        'order_date',
        'delivery_date',
        'reference_number',
        'status',
        'converted_to_bill_id',
        'is_inter_state',
        'subtotal',
        'discount_amount',
        'discount_type',
        'shipping_charge',
        'roundoff_amount',
        'adjustment_label',
        'adjustment_amount',
        'cgst_amount',
        'sgst_amount',
        'igst_amount',
        'tax_amount',
        'total_amount',
        'notes',
        'terms',
        'created_by',
        'updated_by',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function generatePoNumber(): string
    {
        $last = $this->select('id')->orderBy('id', 'DESC')->first();
        $next = $last ? ((int) $last['id'] + 1) : 1;
        return 'PO-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    public function getFilteredOrders(array $filters = []): array
    {
        $builder = $this->select('purchase_orders.*, vendors.name as vendor_name, bills.bill_number as converted_bill_number')
            ->join('vendors', 'vendors.id = purchase_orders.vendor_id', 'left')
            ->join('bills', 'bills.id = purchase_orders.converted_to_bill_id', 'left');

        if (!empty($filters['status'])) {
            $builder->where('purchase_orders.status', $filters['status']);
        }
        if (!empty($filters['vendor_id'])) {
            $builder->where('purchase_orders.vendor_id', (int) $filters['vendor_id']);
        }
        if (!empty($filters['date_from'])) {
            $builder->where('purchase_orders.order_date >=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $builder->where('purchase_orders.order_date <=', $filters['date_to']);
        }
        if (!empty($filters['search'])) {
            $s = trim((string) $filters['search']);
            $builder->groupStart()
                ->like('purchase_orders.purchase_order_number', $s)
                ->orLike('purchase_orders.reference_number', $s)
                ->orLike('vendors.name', $s)
                ->groupEnd();
        }

        return $builder->orderBy('purchase_orders.order_date', 'DESC')
            ->orderBy('purchase_orders.id', 'DESC')
            ->findAll();
    }

    public function getOrderById(int $id): ?array
    {
        $po = $this->select('purchase_orders.*, vendors.name as vendor_name, vendors.phone as vendor_phone, vendors.email as vendor_email, vendors.gstin as vendor_gstin, bills.bill_number as converted_bill_number, u1.name as created_by_name')
            ->join('vendors', 'vendors.id = purchase_orders.vendor_id', 'left')
            ->join('bills', 'bills.id = purchase_orders.converted_to_bill_id', 'left')
            ->join('users u1', 'u1.id = purchase_orders.created_by', 'left')
            ->where('purchase_orders.id', $id)
            ->first();

        if (!$po) {
            return null;
        }

        $po['items'] = (new PurchaseOrderItemModel())
            ->select('purchase_order_items.*, products.product_name, products.barcode')
            ->join('products', 'products.id = purchase_order_items.product_id', 'left')
            ->where('purchase_order_id', $id)
            ->findAll();

        return $po;
    }
}
