<?php

namespace App\Models;

use CodeIgniter\Model;

class BillModel extends Model
{
    protected $table = 'bills';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'vendor_id',
        'bill_number',
        'bill_date',
        'due_date',
        'reference_number',
        'bill_copy',
        'status',
        'is_inter_state',
        'subtotal',
        'discount_amount',
        'discount_type',
        'shipping_charge',
        'transport_type',
        'transport_paid_type',
        'transport_name',
        'transport_cost',
        'transport_gst',
        'transport_delivery_charges',
        'transport_unloading_cost',
        'transport_door_delivery_charges',
        'transport_lr_image',
        'transport_delivery_date',
        'roundoff_amount',
        'adjustment_label',
        'adjustment_amount',
        'cgst_amount',
        'sgst_amount',
        'igst_amount',
        'tax_amount',
        'total_amount',
        'paid_amount',
        'balance',
        'notes',
        'terms',
        'created_by',
        'updated_by'
    ];

    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    protected $validationRules = [
        'vendor_id'      => 'required|integer',
        'bill_date'      => 'required|valid_date',
        'due_date'       => 'required|valid_date',
        'transport_type' => 'permit_empty|in_list[Transport,Self Pickup,Vendor Delivery]',
    ];

    /**
     * Get bills with vendor details
     */
    public function getBillsWithVendor($filters = [])
    {
        $builder = $this->select('bills.*, vendors.name as vendor_name, addresses.city as vendor_city')
            ->join('vendors', 'vendors.id = bills.vendor_id', 'left')
            ->join('addresses', 'addresses.owner_id = vendors.id AND addresses.owner_type = "vendor" AND addresses.address_type = "billing" AND addresses.is_active = 1', 'left');

        if (!empty($filters['bill_number'])) {
            $builder->groupStart()
                ->like('bills.bill_number', $filters['bill_number'])
                ->orLike('bills.reference_number', $filters['bill_number'])
                ->groupEnd();
        }

        if (!empty($filters['vendor_id'])) {
            $builder->where('bills.vendor_id', $filters['vendor_id']);
        }

        if (!empty($filters['status'])) {
            if ($filters['status'] === 'Unpaid') {
                $builder->groupStart()
                    ->whereIn('bills.status', ['Open', 'Partially Paid', 'Overdue'])
                    ->orGroupStart()
                        ->where('bills.balance >', 0.01)
                        ->where('bills.status !=', 'Void')
                    ->groupEnd()
                ->groupEnd();
            } elseif ($filters['status'] === 'DueToday') {
                $builder->where('bills.due_date', date('Y-m-d'))
                    ->where('bills.balance >', 0.01)
                    ->where('bills.status !=', 'Void');
            } elseif ($filters['status'] === 'DueWithin30') {
                $builder->where('bills.due_date >=', date('Y-m-d'))
                    ->where('bills.due_date <=', date('Y-m-d', strtotime('+30 days')))
                    ->where('bills.balance >', 0.01)
                    ->where('bills.status !=', 'Void');
            } elseif ($filters['status'] === 'Overdue') {
                $builder->groupStart()
                    ->where('bills.status', 'Overdue')
                    ->orGroupStart()
                        ->where('bills.due_date <', date('Y-m-d'))
                        ->where('bills.balance >', 0.01)
                        ->where('bills.status !=', 'Void')
                    ->groupEnd()
                ->groupEnd();
            } elseif ($filters['status'] === 'TransportPending') {
                $builder->where('bills.status !=', 'Void')
                    ->groupStart()
                        ->where('bills.transport_type IS NULL', null, false)
                        ->orWhere('bills.transport_type', '')
                        ->orGroupStart()
                            ->where('bills.transport_type', 'Transport')
                            ->groupStart()
                                ->where('bills.transport_name IS NULL', null, false)
                                ->orWhere('bills.transport_name', '')
                                ->orGroupStart()
                                    ->groupStart()
                                        ->where('bills.transport_paid_type !=', 'Paid (Vendor Paid)')
                                        ->orWhere('bills.transport_paid_type IS NULL', null, false)
                                    ->groupEnd()
                                    ->where('bills.transport_cost <=', 0)
                                    ->groupStart()
                                        ->where('bills.transport_lr_image IS NULL', null, false)
                                        ->orWhere('bills.transport_lr_image', '')
                                    ->groupEnd()
                                ->groupEnd()
                            ->groupEnd()
                        ->groupEnd()
                    ->groupEnd();
            } elseif ($filters['status'] === 'BillCopyPending') {
                $builder->where('bills.status !=', 'Void')
                    ->where('bills.bill_date >=', date('Y-m-d', strtotime('-30 days')))
                    ->groupStart()
                        ->where('bills.bill_copy IS NULL', null, false)
                        ->orWhere('bills.bill_copy', '')
                    ->groupEnd();
            } else {
                $builder->where('bills.status', $filters['status']);
            }
        }

        if (!empty($filters['date_from'])) {
            $builder->where('bills.bill_date >=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $builder->where('bills.bill_date <=', $filters['date_to']);
        }

        if (!empty($filters['category'])) {
            $catName = trim((string) $filters['category']);
            $builder->where('bills.status !=', 'Void');
            if ($catName === 'Uncategorized') {
                $builder->where("EXISTS (SELECT 1 FROM bill_items bi LEFT JOIN expense_categories ec ON ec.id = bi.expense_category_id WHERE bi.bill_id = bills.id AND ec.category_name IS NULL)", null, false);
            } else {
                $catEsc = $this->db->escape($catName);
                $builder->where("EXISTS (SELECT 1 FROM bill_items bi INNER JOIN expense_categories ec ON ec.id = bi.expense_category_id WHERE bi.bill_id = bills.id AND ec.category_name = {$catEsc})", null, false);
            }
        }

        $builder->orderBy('bills.bill_date', 'DESC')->orderBy('bills.id', 'DESC');

        if (isset($filters['limit'])) {
            $limit = (int) $filters['limit'];
            $offset = (int) ($filters['offset'] ?? 0);
            return $builder->findAll($limit, $offset);
        }

        return $builder->findAll();
    }

    /**
     * Get bill by ID with items and vendor
     */
    public function getBillById($id)
    {
        $bill = $this->select('bills.*, vendors.name as vendor_name, vendors.phone as vendor_phone, vendors.whatsapp_number as vendor_whatsapp, vendors.gstin as vendor_gstin, vendors.gst_type as vendor_gst_type, states.id as vendor_state_id, states.name as vendor_state, addresses.address_line1 as vendor_address1, addresses.address_line2 as vendor_address2, addresses.city as vendor_city, addresses.pincode as vendor_pincode')
            ->join('vendors', 'vendors.id = bills.vendor_id', 'left')
            ->join('addresses', 'addresses.owner_id = vendors.id AND addresses.owner_type = "vendor" AND addresses.address_type = "billing" AND addresses.is_active = 1', 'left')
            ->join('states', 'states.id = addresses.state_id', 'left')
            ->find($id);

        if ($bill) {
            $itemModel = new \App\Models\BillItemModel();
            $bill['items'] = $itemModel->getItemsByBill($id);

            $paymentModel = new \App\Models\PaymentModel();
            $bill['payments'] = $paymentModel->where('bill_id', $id)->orderBy('payment_date', 'DESC')->findAll();
        }

        return $bill;
    }

    /**
     * Update bill balance after payment
     */
    public function updateBalance($billId)
    {
        $bill = $this->find($billId);
        if (!$bill)
            return false;

        $balance = $bill['total_amount'] - $bill['paid_amount'];

        $status = 'Open';
        if ($balance <= 0) {
            $status = 'Paid';
        } elseif ($bill['paid_amount'] > 0) {
            $status = 'Partially Paid';
        } elseif (strtotime($bill['due_date']) < time() && $balance > 0) {
            $status = 'Overdue';
        }

        return $this->update($billId, [
            'balance' => $balance,
            'status' => $status
        ]);
    }

    /**
     * Get overdue bills
     */
    public function getOverdueBills()
    {
        return $this->where('due_date <', date('Y-m-d'))
            ->whereIn('status', ['Open', 'Partially Paid'])
            ->findAll();
    }

    /**
     * Calculate GST based on vendor state
     */
    public function calculateGST($billId, $vendorStateId, $companyStateId)
    {
        $itemModel = new \App\Models\BillItemModel();
        $items = $itemModel->where('bill_id', $billId)->findAll();

        // Get current bill data for discount, shipping, roundoff
        $currentBill = $this->find($billId);
        $discountAmount = $currentBill['discount_amount'] ?? 0;
        $discountType = $currentBill['discount_type'] ?? 'Amount';
        $shippingCharge = $currentBill['shipping_charge'] ?? 0;
        $roundoffAmount = $currentBill['roundoff_amount'] ?? 0;
        $adjustmentAmount = (float) ($currentBill['adjustment_amount'] ?? 0);

        // 1. Calculate Gross Subtotal
        $subtotal = 0;
        foreach ($items as $item) {
            $subtotal += ($item['quantity'] * $item['rate']);
        }

        // 2. Calculate Total Discount
        $totalDiscount = 0;
        if ($discountType == 'Percentage') {
            $totalDiscount = ($subtotal * $discountAmount) / 100;
        } else {
            $totalDiscount = $discountAmount;
        }

        // 3. Calculate Taxable Amounts and Taxes (round each displayed GST component to 2 decimals)
        $cgst = 0;
        $sgst = 0;
        $igst = 0;
        $taxByRate = [];

        // Prioritize the is_inter_state flag if it's explicitly set on the bill
        $isInterState = isset($currentBill['is_inter_state']) ? (bool) $currentBill['is_inter_state'] : ($vendorStateId != $companyStateId);

        foreach ($items as $item) {
            $itemAmount = $item['quantity'] * $item['rate'];

            // Apportion discount to this item proportionally
            $itemDiscount = ($subtotal > 0) ? ($itemAmount / $subtotal * $totalDiscount) : 0;
            $taxableValue = $itemAmount - $itemDiscount;

            $rate = (float) ($item['tax_percentage'] ?? 0);
            $taxAmount = ($taxableValue * $rate) / 100;

            if ($rate > 0) {
                $rateKey = (string) $rate;
                $taxByRate[$rateKey] = ($taxByRate[$rateKey] ?? 0) + $taxAmount;
            }
        }

        foreach ($taxByRate as $rateTax) {
            if ($isInterState) {
                $igst += round($rateTax, 2);
            } else {
                $halfRounded = round($rateTax / 2, 2);
                $cgst += $halfRounded;
                $sgst += $halfRounded;
            }
        }

        $cgst = round($cgst, 2);
        $sgst = round($sgst, 2);
        $igst = round($igst, 2);
        $totalTax = round($cgst + $sgst + $igst, 2);

        // Total = (Subtotal - TotalDiscount) + Tax + Shipping + Roundoff
        $total = round(($subtotal - $totalDiscount) + $totalTax + $shippingCharge + $roundoffAmount + $adjustmentAmount, 2);

        $this->update($billId, [
            'subtotal' => $subtotal,
            'cgst_amount' => $cgst,
            'sgst_amount' => $sgst,
            'igst_amount' => $igst,
            'tax_amount' => $totalTax,
            'total_amount' => $total,
            'balance' => $total - ($currentBill['paid_amount'] ?? 0)
        ]);

        return true;
    }

    /**
     * Generate next bill number
     */
    public function generateBillNumber()
    {
        $prefix = 'BILL-' . date('Ym') . '-';
        $lastBill = $this->like('bill_number', $prefix, 'after')
            ->orderBy('id', 'DESC')
            ->first();

        if ($lastBill) {
            $lastNumber = (int) substr($lastBill['bill_number'], -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Get recent non-void purchase bills (last N days) waiting for Bill Copy document upload.
     */
    public function getPendingCopyNotifications(int $days = 30, int $limit = 30): array
    {
        $db = \Config\Database::connect();
        if (!$db->tableExists('bills') || !$db->fieldExists('bill_copy', 'bills')) {
            return [];
        }
        $cutoff = date('Y-m-d', strtotime("-{$days} days"));
        return $db->table('bills')
            ->select('bills.id, bills.bill_number, bills.bill_date, bills.total_amount, bills.status, vendors.name as vendor_name')
            ->join('vendors', 'vendors.id = bills.vendor_id', 'left')
            ->where('bills.status !=', 'Void')
            ->where('bills.bill_date >=', $cutoff)
            ->groupStart()
                ->where('bills.bill_copy IS NULL', null, false)
                ->orWhere('bills.bill_copy', '')
            ->groupEnd()
            ->orderBy('bills.bill_date', 'DESC')
            ->orderBy('bills.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /**
     * Get non-void purchase bills (within the last $days days) waiting for Transport details / LR image / cost update.
     */
    public function getPendingTransportNotifications(int $limit = 30, int $days = 30): array
    {
        $db = \Config\Database::connect();
        if (!$db->tableExists('bills') || !$db->fieldExists('transport_type', 'bills')) {
            return [];
        }
        $cutoff = date('Y-m-d', strtotime("-{$days} days"));
        return $db->table('bills')
            ->select('bills.id, bills.bill_number, bills.bill_date, bills.total_amount, bills.status, bills.transport_type, bills.transport_paid_type, bills.transport_name, bills.transport_cost, bills.transport_lr_image, vendors.name as vendor_name')
            ->join('vendors', 'vendors.id = bills.vendor_id', 'left')
            ->where('bills.status !=', 'Void')
            ->where('bills.bill_date >=', $cutoff)
            ->groupStart()
                ->where('bills.transport_type IS NULL', null, false)
                ->orWhere('bills.transport_type', '')
                ->orGroupStart()
                    ->where('bills.transport_type', 'Transport')
                    ->groupStart()
                        ->where('bills.transport_name IS NULL', null, false)
                        ->orWhere('bills.transport_name', '')
                        ->orWhere('bills.transport_lr_image IS NULL', null, false)
                        ->orWhere('bills.transport_lr_image', '')
                        ->orGroupStart()
                            ->groupStart()
                                ->where('bills.transport_paid_type !=', 'Paid (Vendor Paid)')
                                ->orWhere('bills.transport_paid_type IS NULL', null, false)
                            ->groupEnd()
                            ->groupStart()
                                ->where('bills.transport_cost IS NULL', null, false)
                                ->orWhere('bills.transport_cost <=', 0)
                            ->groupEnd()
                        ->groupEnd()
                    ->groupEnd()
                ->groupEnd()
            ->groupEnd()
            ->orderBy('bills.bill_date', 'DESC')
            ->orderBy('bills.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }
}
