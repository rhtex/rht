<?php

namespace App\Models;

use CodeIgniter\Model;

class InvoiceModel extends Model
{
    protected $table = 'invoices';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'customer_id',
        'agent_id',
        'agent_commission_percent',
        'agent_commission_amount',
        'agent_commission_status',
        'agent_commission_paid_at',
        'invoice_number',
        'invoice_date',
        'due_date',
        'reference_number',
        'po_date',
        'transport_name',
        'waybill_number',
        'booking_mobile',
        'receiver_mobile',
        'carrier_live_status',
        'carrier_transit_details',
        'carrier_last_synced_at',
        'packages_count',
        'bales_count',
        'waybill_date',
        'ewaybill_number',
        'waybill_image',
        'transport_amount',
        'transport_pay_type',
        'waybill_shipping_charge',
        'transport_type',
        'transport_paid_type',
        'transport_cost',
        'transport_gst',
        'transport_delivery_charges',
        'transport_movement_cost',
        'transport_movement_person',
        'transport_movement_vehicle',
        'transport_door_delivery_charges',
        'transport_lr_image',
        'transport_remarks',
        'doc_courier_name',
        'doc_tracking_number',
        'doc_dispatched_date',
        'doc_image',
        'doc_cost',
        'doc_gst',
        'doc_total_cost',
        'doc_movement_person',
        'doc_status',
        'doc_received_date',
        'delivery_status',
        'delivered_date',
        'status',
        'is_inter_state',
        'subtotal',
        'discount_amount',
        'discount_type',
        'shipping_charge',
        'cgst_amount',
        'sgst_amount',
        'igst_amount',
        'tax_amount',
        'roundoff_amount',
        'adjustment_label',
        'adjustment_amount',
        'total_amount',
        'paid_amount',
        'balance',
        'notes',
        'terms',
        'created_by',
        'updated_by',
        'so_number',
        'so_date',
        'selection_type'
    ];

    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    protected $validationRules = [
        'customer_id' => 'required|integer',
        'invoice_date' => 'required|valid_date',
        'due_date' => 'required|valid_date',
    ];

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = ['autoMarkAsSentOnDelivery'];
    protected $beforeUpdate   = ['autoMarkAsSentOnDelivery'];

    /**
     * Automatically mark invoice as Open (Sent) if delivery status is Booked, In Transit, or Delivered
     */
    protected function autoMarkAsSentOnDelivery(array $data)
    {
        if (!isset($data['data'])) {
            return $data;
        }

        $triggerStatuses = ['Booked', 'In Transit', 'Delivered'];
        if (isset($data['data']['delivery_status']) && in_array($data['data']['delivery_status'], $triggerStatuses)) {
            if (isset($data['data']['status'])) {
                if ($data['data']['status'] === 'Draft') {
                    $data['data']['status'] = 'Open';
                }
            } else {
                $id = is_array($data['id'] ?? null) ? ($data['id'][0] ?? null) : ($data['id'] ?? null);
                if ($id) {
                    $existing = $this->select('status')->find($id);
                    if ($existing && $existing['status'] === 'Draft') {
                        $data['data']['status'] = 'Open';
                    }
                }
            }
        }

        return $data;
    }

    /**
     * Get invoices with customer details
     */
    public function getInvoicesWithCustomer($filters = [])
    {
        $builder = $this->select('invoices.*, customers.name as customer_name, addresses.city as customer_city')
            ->join('customers', 'customers.id = invoices.customer_id', 'left')
            ->join('addresses', 'addresses.owner_id = customers.id AND addresses.owner_type = "customer" AND addresses.address_type = "billing" AND addresses.is_active = 1', 'left');

        if (!empty($filters['invoice_number'])) {
            $builder->like('invoices.invoice_number', trim($filters['invoice_number']));
        }

        if (!empty($filters['so_number'])) {
            $builder->like('invoices.so_number', trim($filters['so_number']));
        }

        if (!empty($filters['customer_id'])) {
            $builder->where('invoices.customer_id', $filters['customer_id']);
        }

        if (!empty($filters['status'])) {
            if ($filters['status'] === 'Unpaid') {
                $builder->groupStart()
                    ->whereIn('invoices.status', ['Open', 'Partially Paid', 'Overdue'])
                    ->orGroupStart()
                        ->where('invoices.balance >', 0.01)
                        ->where('invoices.status !=', 'Void')
                    ->groupEnd()
                ->groupEnd();
            } elseif ($filters['status'] === 'TransportPending') {
                $builder->where('invoices.status !=', 'Void')
                    ->where('invoices.invoice_date >=', date('Y-m-d', strtotime('-30 days')))
                    ->groupStart()
                        ->where('invoices.delivery_status !=', 'Delivered')
                        ->orWhere('invoices.delivery_status IS NULL', null, false)
                    ->groupEnd()
                    ->groupStart()
                        ->where('invoices.transport_name !=', 'HAND in Person')
                        ->orWhere('invoices.transport_name IS NULL', null, false)
                    ->groupEnd()
                    ->groupStart()
                        ->where('invoices.transport_type IS NULL', null, false)
                        ->orWhere('invoices.transport_type', '')
                        ->orWhere('invoices.transport_type', 'Transport')
                    ->groupEnd()
                    ->groupStart()
                        ->where('invoices.waybill_number IS NULL', null, false)
                        ->orWhere('invoices.waybill_number', '')
                    ->groupEnd();
            } else {
                $builder->where('invoices.status', $filters['status']);
            }
        }

        if (!empty($filters['date_from'])) {
            $builder->where('invoices.invoice_date >=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $builder->where('invoices.invoice_date <=', $filters['date_to']);
        }

        if (!empty($filters['category'])) {
            $catEsc = $this->db->escape(trim((string) $filters['category']));
            $builder->whereNotIn('invoices.status', ['Void', 'Draft']);
            $builder->where("EXISTS (SELECT 1 FROM invoice_items ii INNER JOIN products p ON p.id = ii.product_id INNER JOIN product_categories pc ON pc.id = p.category_id LEFT JOIN product_categories parent_pc ON parent_pc.id = pc.parent_id WHERE ii.invoice_id = invoices.id AND COALESCE(parent_pc.category_name, pc.category_name) = {$catEsc})", null, false);
        }

        $limit = $filters['limit'] ?? 100;
        $offset = $filters['offset'] ?? 0;

        return $builder->orderBy('invoices.invoice_date', 'DESC')
            ->orderBy('invoices.id', 'DESC')
            ->findAll($limit, $offset);
    }

    /**
     * Get invoice by ID with items and customer
     */
    public function getInvoiceById($id)
    {
        $invoice = $this->select('invoices.*, 
            customers.name as customer_name, 
            customers.gst_type as customer_gst_type,
            customers.gstin as customer_gstin,
            customers.email as customer_email,
            customers.phone as customer_phone,
            customers.whatsapp_number as customer_whatsapp,
            customers.credit_period_days as customer_credit_period_days,
            states.id as customer_state_id, 
            states.name as customer_state,
            states.gst_state_code as customer_state_gst_code,
            addresses.address_line1 as customer_address_1,
            addresses.address_line2 as customer_address_2,
            addresses.city as customer_city,
            addresses.pincode as customer_pincode,
            addresses.country_id as customer_country_id,
            ship_addr.address_line1 as shipping_address_1,
            ship_addr.address_line2 as shipping_address_2,
            ship_addr.city as shipping_city,
            ship_addr.pincode as shipping_pincode,
            ship_addr.state_id as shipping_state_id,
            ship_addr.country_id as shipping_country_id,
            ship_states.name as shipping_state,
            ship_states.gst_state_code as shipping_state_gst_code')
            ->join('customers', 'customers.id = invoices.customer_id', 'left')
            ->join('addresses', 'addresses.owner_id = customers.id AND addresses.owner_type = "customer" AND addresses.address_type = "billing" AND addresses.is_active = 1', 'left')
            ->join('states', 'states.id = addresses.state_id', 'left')
            ->join('addresses as ship_addr', 'ship_addr.owner_id = customers.id AND ship_addr.owner_type = "customer" AND ship_addr.address_type = "shipping" AND ship_addr.is_active = 1', 'left')
            ->join('states as ship_states', 'ship_states.id = ship_addr.state_id', 'left')
            ->find($id);

        if ($invoice) {
            $itemModel = new \App\Models\InvoiceItemModel();
            $invoice['items'] = $itemModel->getItemsByInvoice($id);

            $paymentModel = new \App\Models\InvoicePaymentModel();
            $invoice['payments'] = $paymentModel->where('invoice_id', $id)->orderBy('payment_date', 'DESC')->findAll();

            $salesReturnModel = new \App\Models\SalesReturnModel();
            $invoice['credit_notes'] = $salesReturnModel->where('invoice_id', $id)->orderBy('return_date', 'DESC')->findAll();
        }

        return $invoice;
    }

    /**
     * Update invoice balance after payment
     */
    public function updateBalance($invoiceId)
    {
        $invoice = $this->find($invoiceId);
        if (!$invoice)
            return false;

        $balance = $invoice['total_amount'] - $invoice['paid_amount'];

        $status = 'Open';
        if ($balance <= 0) {
            $status = 'Paid';
        } elseif ($invoice['paid_amount'] > 0) {
            $status = 'Partially Paid';
        } elseif (strtotime($invoice['due_date']) < time() && $balance > 0) {
            $status = 'Overdue';
        }

        return $this->update($invoiceId, [
            'balance' => $balance,
            'status' => $status
        ]);
    }

    /**
     * Calculate GST based on customer state
     */
    public function calculateGST($invoiceId, $customerStateId, $companyStateId)
    {
        $itemModel = new \App\Models\InvoiceItemModel();
        $items = $itemModel->where('invoice_id', $invoiceId)->findAll();

        $currentInvoice = $this->find($invoiceId);
        $discountAmount = $currentInvoice['discount_amount'] ?? 0;
        $discountType = $currentInvoice['discount_type'] ?? 'Fixed';
        $shippingCharge = $currentInvoice['shipping_charge'] ?? 0;
        $roundoffAmount = $currentInvoice['roundoff_amount'] ?? 0;
        $adjustmentAmount = (float) ($currentInvoice['adjustment_amount'] ?? 0);

        $subtotal = 0;
        foreach ($items as $item) {
            $subtotal += ($item['quantity'] * $item['rate']);
        }

        $totalDiscount = 0;
        if ($discountType == 'Percentage') {
            $totalDiscount = ($subtotal * $discountAmount) / 100;
        } else {
            $totalDiscount = $discountAmount;
        }

        $cgst = 0;
        $sgst = 0;
        $igst = 0;
        $taxByRate = [];

        // Priority 1: Use the flag store on the invoice record if available
        // Priority 2: Use the newly fetched state comparison
        $isInterState = (isset($currentInvoice['is_inter_state']) && $currentInvoice['is_inter_state'] !== null)
            ? (bool) $currentInvoice['is_inter_state']
            : ($customerStateId != $companyStateId);

        foreach ($items as $item) {
            $itemAmount = $item['quantity'] * $item['rate'];
            $itemDiscount = ($subtotal > 0) ? ($itemAmount / $subtotal * $totalDiscount) : 0;
            $taxableValue = $itemAmount - $itemDiscount;

            $rate = (float) ($item['tax_percentage'] ?? 0);
            $taxAmount = ($taxableValue * $rate) / 100;

            if ($rate > 0) {
                $rateKey = (string) $rate;
                $taxByRate[$rateKey] = ($taxByRate[$rateKey] ?? 0) + $taxAmount;
            }

            if ($isInterState) {
                $itemModel->update($item['id'], [
                    'igst_rate' => $rate,
                    'cgst_rate' => 0,
                    'sgst_rate' => 0
                ]);
            } else {
                $itemModel->update($item['id'], [
                    'cgst_rate' => $rate / 2,
                    'sgst_rate' => $rate / 2,
                    'igst_rate' => 0
                ]);
            }
        }

        // Round each displayed GST component to 2 decimals before summing totalTax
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
        $total = round(($subtotal - $totalDiscount) + $totalTax + $shippingCharge + $roundoffAmount + $adjustmentAmount, 2);

        // Explicitly set non-applicable taxes to 0 to avoid residual values
        $updateData = [
            'subtotal' => $subtotal,
            'tax_amount' => $totalTax,
            'total_amount' => $total,
            'balance' => $total - ($currentInvoice['paid_amount'] ?? 0)
        ];

        if ($isInterState) {
            $updateData['igst_amount'] = $igst;
            $updateData['cgst_amount'] = 0;
            $updateData['sgst_amount'] = 0;
            $updateData['is_inter_state'] = 1;
        } else {
            $updateData['cgst_amount'] = $cgst;
            $updateData['sgst_amount'] = $sgst;
            $updateData['igst_amount'] = 0;
            $updateData['is_inter_state'] = 0;
        }

        $this->update($invoiceId, $updateData);

        // Post-update verification
        $updatedInvoice = $this->find($invoiceId);
        if ($isInterState && (!empty($updatedInvoice['cgst_amount']) && $updatedInvoice['cgst_amount'] > 0 || !empty($updatedInvoice['sgst_amount']) && $updatedInvoice['sgst_amount'] > 0)) {
            log_message('error', "InvoiceModel::calculateGST mismatch: Invoice {$invoiceId} marked inter-state but cgst/sgst non-zero. cgst={$updatedInvoice['cgst_amount']}, sgst={$updatedInvoice['sgst_amount']}, igst={$updatedInvoice['igst_amount']}");
        }

        return true;
    }

    /**
     * Generate next invoice number based on system settings
     */
    public function generateInvoiceNumber()
    {
        $settingModel = new \App\Models\SettingModel();
        $format = $settingModel->getSetting('invoice_number_format', 'zoho'); // 'zoho' or 'yearly_month'
        $prefix = $settingModel->getSetting('invoice_prefix', 'INV-');
        $paddingDigits = (int) $settingModel->getSetting('invoice_padding_digits', 6);
        if ($paddingDigits < 1) {
            $paddingDigits = 6;
        }

        if ($format === 'yearly_month') {
            $patternPrefix = $prefix . date('Ym') . '-';
            $lastInvoice = $this->like('invoice_number', $patternPrefix, 'after')
                ->orderBy('id', 'DESC')
                ->first();

            $nextNumber = 1;
            if ($lastInvoice && !empty($lastInvoice['invoice_number'])) {
                $suffix = substr($lastInvoice['invoice_number'], strlen($patternPrefix));
                if (is_numeric($suffix)) {
                    $nextNumber = ((int) $suffix) + 1;
                }
            }

            return $patternPrefix . str_pad($nextNumber, max(4, $paddingDigits), '0', STR_PAD_LEFT);
        }

        // Zoho Books format: {prefix}{padded_sequence}, e.g. INV-001939
        // 1. Check max existing sequence number matching {prefix}\d+
        $db = \Config\Database::connect();
        $query = $db->query("SELECT invoice_number FROM invoices WHERE invoice_number LIKE " . $db->escape($prefix . '%'));
        $maxNum = 0;
        if ($query) {
            $rows = $query->getResultArray();
            $prefixEscaped = preg_quote($prefix, '/');
            foreach ($rows as $row) {
                if (preg_match('/^' . $prefixEscaped . '(\d+)$/', $row['invoice_number'], $matches)) {
                    $num = (int) $matches[1];
                    if ($num > $maxNum) {
                        $maxNum = $num;
                    }
                }
            }
        }

        // 2. Check if a custom next number is configured in settings
        $configuredNext = $settingModel->getSetting('invoice_next_number', '');
        $configuredNextNum = is_numeric($configuredNext) ? (int) $configuredNext : 0;

        // Next number is whichever is larger: (maxNum + 1) or configuredNextNum
        $nextSequence = max($maxNum + 1, $configuredNextNum);
        if ($nextSequence < 1) {
            $nextSequence = 1;
        }

        return $prefix . str_pad($nextSequence, $paddingDigits, '0', STR_PAD_LEFT);
    }

    /**
     * Get recent non-void sales invoices (last N days) waiting for Transport details update.
     */
    public function getPendingTransportNotifications(int $days = 30, int $limit = 30): array
    {
        $db = \Config\Database::connect();
        if (!$db->tableExists('invoices') || !$db->fieldExists('transport_type', 'invoices')) {
            return [];
        }
        $cutoff = date('Y-m-d', strtotime("-{$days} days"));
        return $db->table('invoices')
            ->select('invoices.id, invoices.invoice_number, invoices.invoice_date, invoices.total_amount, invoices.status, invoices.transport_type, invoices.transport_name, invoices.waybill_number, invoices.transport_cost, customers.name as customer_name')
            ->join('customers', 'customers.id = invoices.customer_id', 'left')
            ->where('invoices.status !=', 'Void')
            ->where('invoices.invoice_date >=', $cutoff)
            ->groupStart()
                ->where('invoices.delivery_status !=', 'Delivered')
                ->orWhere('invoices.delivery_status IS NULL', null, false)
            ->groupEnd()
            ->groupStart()
                ->where('invoices.transport_name !=', 'HAND in Person')
                ->orWhere('invoices.transport_name IS NULL', null, false)
            ->groupEnd()
            ->groupStart()
                ->where('invoices.transport_type IS NULL', null, false)
                ->orWhere('invoices.transport_type', '')
                ->orWhere('invoices.transport_type', 'Transport')
            ->groupEnd()
            ->groupStart()
                ->where('invoices.waybill_number IS NULL', null, false)
                ->orWhere('invoices.waybill_number', '')
            ->groupEnd()
            ->orderBy('invoices.invoice_date', 'DESC')
            ->orderBy('invoices.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }
}
