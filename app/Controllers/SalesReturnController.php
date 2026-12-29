<?php

namespace App\Controllers;

use App\Models\SalesReturnModel;
use App\Models\SalesReturnItemModel;
use App\Models\InvoiceModel;
use App\Models\CustomerModel;
use App\Models\ProductModel;

class SalesReturnController extends BaseController
{
    protected $returnModel;
    protected $itemModel;
    protected $invoiceModel;
    protected $customerModel;
    protected $productModel;

    public function __construct()
    {
        $this->returnModel = new SalesReturnModel();
        $this->itemModel = new SalesReturnItemModel();
        $this->invoiceModel = new InvoiceModel();
        $this->customerModel = new CustomerModel();
        $this->productModel = new ProductModel();
        $this->ensureTransportColumns();
    }

    private function ensureTransportColumns(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        $db = \Config\Database::connect();
        if (!$db->tableExists('sales_returns')) {
            return;
        }
        if (!$db->fieldExists('transport_type', 'sales_returns')) {
            $db->query("ALTER TABLE `sales_returns` ADD COLUMN `transport_type` VARCHAR(50) NULL DEFAULT NULL");
        }
        if (!$db->fieldExists('transport_paid_type', 'sales_returns')) {
            $db->query("ALTER TABLE `sales_returns` ADD COLUMN `transport_paid_type` VARCHAR(50) NULL DEFAULT NULL");
        }
        if (!$db->fieldExists('transport_cost', 'sales_returns')) {
            $db->query("ALTER TABLE `sales_returns` ADD COLUMN `transport_cost` DECIMAL(15,2) NOT NULL DEFAULT 0.00");
        }
        if (!$db->fieldExists('transport_gst', 'sales_returns')) {
            $db->query("ALTER TABLE `sales_returns` ADD COLUMN `transport_gst` DECIMAL(5,2) NOT NULL DEFAULT 0.00");
        }
        if (!$db->fieldExists('transport_delivery_charges', 'sales_returns')) {
            $db->query("ALTER TABLE `sales_returns` ADD COLUMN `transport_delivery_charges` DECIMAL(15,2) NOT NULL DEFAULT 0.00");
        }
        if (!$db->fieldExists('transport_movement_cost', 'sales_returns')) {
            $db->query("ALTER TABLE `sales_returns` ADD COLUMN `transport_movement_cost` DECIMAL(15,2) NOT NULL DEFAULT 0.00");
        }
        if (!$db->fieldExists('transport_movement_person', 'sales_returns')) {
            $db->query("ALTER TABLE `sales_returns` ADD COLUMN `transport_movement_person` VARCHAR(150) NULL DEFAULT NULL");
        }
        if (!$db->fieldExists('transport_movement_vehicle', 'sales_returns')) {
            $db->query("ALTER TABLE `sales_returns` ADD COLUMN `transport_movement_vehicle` VARCHAR(100) NULL DEFAULT NULL");
        }
        if (!$db->fieldExists('transport_door_delivery_charges', 'sales_returns')) {
            $db->query("ALTER TABLE `sales_returns` ADD COLUMN `transport_door_delivery_charges` DECIMAL(15,2) NOT NULL DEFAULT 0.00");
        }
        if (!$db->fieldExists('transport_lr_image', 'sales_returns')) {
            $db->query("ALTER TABLE `sales_returns` ADD COLUMN `transport_lr_image` VARCHAR(255) NULL DEFAULT NULL");
        }
    }

    private function extractTransportData(?array $existing = null): array
    {
        $tType     = trim((string) ($this->request->getPost('transport_type') ?? ''));
        $tPaidType = trim((string) ($this->request->getPost('transport_paid_type') ?? ''));
        if (!in_array($tPaidType, ['Customer Paid', 'Company Paid'], true)) {
            $tPaidType = null;
        }

        $tMovement  = max(0.0, (float) ($this->request->getPost('transport_movement_cost') ?? 0));
        $mpVal      = trim((string) ($this->request->getPost('transport_movement_person') ?? ''));
        if ($mpVal === 'Others') {
            $mpVal = trim((string) ($this->request->getPost('transport_movement_person_other') ?? ''));
        }
        $mvVal      = trim((string) ($this->request->getPost('transport_movement_vehicle') ?? ''));
        if ($mvVal === 'Others') {
            $mvVal = trim((string) ($this->request->getPost('transport_movement_vehicle_other') ?? ''));
        }
        $data = [
            'transport_type'                  => $tType,
            'transport_paid_type'             => $tPaidType,
            'transport_name'                  => null,
            'transport_cost'                  => 0.00,
            'transport_gst'                   => 0.00,
            'transport_delivery_charges'      => 0.00,
            'transport_movement_cost'         => round($tMovement, 2),
            'transport_movement_person'       => $mpVal !== '' ? $mpVal : null,
            'transport_movement_vehicle'      => $mvVal !== '' ? $mvVal : null,
            'transport_door_delivery_charges' => 0.00,
            'transport_lr_image'              => null,
        ];

        if ($tType === 'Transport') {
            $data['transport_name']                  = trim((string) ($this->request->getPost('transport_name') ?? '')) ?: null;
            $data['transport_cost']                  = round(max(0.0, (float) ($this->request->getPost('transport_cost') ?? 0)), 2);
            $data['transport_gst']                   = round(max(0.0, (float) ($this->request->getPost('transport_gst') ?? 0)), 2);
            $data['transport_delivery_charges']      = round(max(0.0, (float) ($this->request->getPost('transport_delivery_charges') ?? 0)), 2);
            $data['transport_door_delivery_charges'] = round(max(0.0, (float) ($this->request->getPost('transport_door_delivery_charges') ?? 0)), 2);
            $data['transport_lr_image']              = $existing['transport_lr_image'] ?? null;

            $lrFile = $this->request->getFile('transport_lr_image');
            if ($lrFile && $lrFile->isValid() && !$lrFile->hasMoved()) {
                $ext = strtolower($lrFile->getExtension());
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && $lrFile->getSizeByUnit('mb') <= 15) {
                    $uploadDir = FCPATH . 'uploads/sales_return_transport';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0775, true);
                    }
                    $newName = $lrFile->getRandomName();
                    $lrFile->move($uploadDir, $newName);
                    \App\Libraries\ImageCompressor::compress($uploadDir . '/' . $newName);

                    if (!empty($existing['transport_lr_image'])) {
                        $oldPath = FCPATH . ltrim((string) $existing['transport_lr_image'], '/');
                        if (is_file($oldPath)) {
                            @unlink($oldPath);
                        }
                    }
                    $data['transport_lr_image'] = 'uploads/sales_return_transport/' . $newName;
                }
            }
        }

        return $data;
    }

    private function syncTransportExpense(int $returnId, string $returnNumber, string $returnDate, array $tr): void
    {
        $tType      = (string) ($tr['transport_type'] ?? '');
        $tPaidType  = (string) ($tr['transport_paid_type'] ?? '');
        $tName      = trim((string) ($tr['transport_name'] ?? ''));
        $tCost      = ($tType === 'Transport') ? max(0.0, (float) ($tr['transport_cost'] ?? 0)) : 0.0;
        $tGst       = ($tType === 'Transport') ? max(0.0, (float) ($tr['transport_gst'] ?? 0)) : 0.0;
        $tDel       = ($tType === 'Transport') ? max(0.0, (float) ($tr['transport_delivery_charges'] ?? 0)) : 0.0;
        $tMovement  = max(0.0, (float) ($tr['transport_movement_cost'] ?? 0));
        $tDoorDel   = ($tType === 'Transport') ? max(0.0, (float) ($tr['transport_door_delivery_charges'] ?? 0)) : 0.0;

        $gstAmt   = ($tGst > 0 && $tCost > 0) ? round($tCost * $tGst / 100, 2) : 0.0;
        $subtotal = round($tCost + $tDel + $tMovement + $tDoorDel, 2);
        $totalAmt = round($subtotal + $gstAmt, 2);

        $refKey       = 'SR-TR-' . $returnId;
        $expenseModel = new \App\Models\ExpenseModel();
        $existing     = $expenseModel
            ->where('reference_number', $refKey)
            ->where('category', 'Transport Cost')
            ->first();

        if ($totalAmt <= 0 || $tPaidType !== 'Company Paid') {
            if ($existing) {
                $expenseModel->delete((int) $existing['id']);
            }
            return;
        }

        $catModel = new \App\Models\ExpenseCategoryModel();
        $catRow   = $catModel->where('category_name', 'Transport Cost')->first();
        if ($catRow) {
            $catId = (int) $catRow['id'];
        } else {
            $catModel->skipValidation(true)->insert([
                'category_name' => 'Transport Cost',
                'description'   => 'Transport cost, GST, and delivery charges',
                'status'        => 'active',
            ]);
            $catId = (int) $catModel->getInsertID();
        }

        $isGstBill = $gstAmt > 0 ? 1 : 0;
        $cgstAmt   = $isGstBill ? round($gstAmt / 2, 2) : 0.0;
        $sgstAmt   = $isGstBill ? round($gstAmt - $cgstAmt, 2) : 0.0;
        $userId    = session()->get('user_id') ? (int) session()->get('user_id') : null;
        $paidTo    = $tName !== '' ? $tName : $tType;

        $desc = 'Transport Cost for Sales Return ' . $returnNumber . ' (' . $tType
            . ($tName !== '' ? ' - ' . $tName : '') . ' | ' . $tPaidType . ')';
        $parts = [];
        if ($tCost > 0) $parts[] = 'Transport: ₹' . number_format($tCost, 2);
        if ($gstAmt > 0) $parts[] = 'GST ' . rtrim(rtrim(number_format($tGst, 2), '0'), '.') . '%: ₹' . number_format($gstAmt, 2);
        if ($tDel > 0) $parts[] = 'Delivery: ₹' . number_format($tDel, 2);
        if ($tMovement > 0) $parts[] = 'Movement: ₹' . number_format($tMovement, 2);
        if ($tDoorDel > 0) $parts[] = 'Door Delivery: ₹' . number_format($tDoorDel, 2);
        if (!empty($parts)) {
            $desc .= ' [' . implode(', ', $parts) . ']';
        }

        $expData = [
            'expense_date'     => $returnDate ?: date('Y-m-d'),
            'category_id'      => $catId,
            'category'         => 'Transport Cost',
            'vendor_id'        => null,
            'paid_to'          => $paidTo,
            'is_gst_bill'      => $isGstBill,
            'is_inter_state'   => 0,
            'vendor_gstin'     => null,
            'subtotal'         => $subtotal,
            'tax_percentage'   => $tGst,
            'tax_amount'       => $gstAmt,
            'cgst_amount'      => $cgstAmt,
            'sgst_amount'      => $sgstAmt,
            'igst_amount'      => 0.0,
            'is_gst_inclusive' => 0,
            'roundoff_amount'  => 0.0,
            'amount'           => $totalAmt,
            'description'      => $desc,
            'payment_mode'     => 'Cash',
            'bank_account_id'  => null,
            'reference_number' => $refKey,
            'updated_by'       => $userId,
        ];

        if ($existing) {
            $expenseModel->skipValidation(true)->update((int) $existing['id'], $expData);
        } else {
            $expData['created_by'] = $userId;
            $expenseModel->skipValidation(true)->insert($expData);
        }
    }

    public function index()
    {
        $filters = [
            'customer_id' => $this->request->getGet('customer_id'),
            'status' => $this->request->getGet('status'),
            'date_from' => $this->request->getGet('date_from'),
            'date_to' => $this->request->getGet('date_to'),
        ];

        // Overall aggregate stats
        $summaryBuilder = $this->returnModel->select('COUNT(*) as total_count, COALESCE(SUM(total_amount), 0) as total_amount');
        if (!empty($filters['customer_id'])) {
            $summaryBuilder->where('customer_id', $filters['customer_id']);
        }
        if (!empty($filters['status'])) {
            $summaryBuilder->where('status', $filters['status']);
        }
        if (!empty($filters['date_from'])) {
            $summaryBuilder->where('return_date >=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $summaryBuilder->where('return_date <=', $filters['date_to']);
        }
        $totals = $summaryBuilder->first();

        // If AJAX request asking for more rows (infinite scroll)
        if ($this->request->isAJAX() && $this->request->getGet('load_more') == 1) {
            $offset = max(0, (int) ($this->request->getGet('offset') ?? 0));
            $limit  = max(1, (int) ($this->request->getGet('limit') ?? 20));
            $filters['offset'] = $offset;
            $filters['limit']  = $limit;

            $moreReturns = $this->returnModel->getReturnsWithFilters($filters);
            return view('sales_returns/list_rows', ['returns' => $moreReturns]);
        }

        // Default initial load: 50 credit notes
        $filters['offset'] = 0;
        $filters['limit']  = 50;

        $data['returns'] = $this->returnModel->getReturnsWithFilters($filters);
        $data['customers'] = $this->customerModel->where('status', 'active')->orderBy('name', 'ASC')->findAll();
        $data['title'] = 'Sales Returns (Credit Notes)';
        $data['filters'] = $filters;

        $stats = [
            'total'         => (int) ($totals['total_count'] ?? count($data['returns'])),
            'total_amount'  => (float) ($totals['total_amount'] ?? 0),
            'open_count'    => 0,
            'closed_count'  => 0,
        ];
        foreach ($data['returns'] as $r) {
            $st = $r['status'] ?? '';
            if ($st === 'Open') {
                $stats['open_count']++;
            } elseif ($st === 'Closed') {
                $stats['closed_count']++;
            }
        }
        $data['stats'] = $stats;

        return view('sales_returns/index', $data);
    }

    private function ensureDiscountAndAdjustmentColumns(): void
    {
        $db = \Config\Database::connect();
        if (!$db->fieldExists('discount_amount', 'sales_returns')) {
            $db->query("ALTER TABLE `sales_returns` ADD COLUMN `discount_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `subtotal`");
        }
        if (!$db->fieldExists('discount_type', 'sales_returns')) {
            $db->query("ALTER TABLE `sales_returns` ADD COLUMN `discount_type` VARCHAR(20) NOT NULL DEFAULT 'Fixed' AFTER `discount_amount`");
        }
        if (!$db->fieldExists('adjustment', 'sales_returns')) {
            $db->query("ALTER TABLE `sales_returns` ADD COLUMN `adjustment` DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `tax_amount`");
        }
        if (!$db->fieldExists('customer_debit_note_no', 'sales_returns')) {
            $db->query("ALTER TABLE `sales_returns` ADD COLUMN `customer_debit_note_no` VARCHAR(100) NULL AFTER `invoice_id`");
        }
        if (!$db->fieldExists('transport_name', 'sales_returns')) {
            $db->query("ALTER TABLE `sales_returns` ADD COLUMN `transport_name` VARCHAR(150) NULL AFTER `return_date`");
        }
        if (!$db->fieldExists('bales_count', 'sales_returns')) {
            $db->query("ALTER TABLE `sales_returns` ADD COLUMN `bales_count` INT NULL AFTER `transport_name`");
        }
        if (!$db->fieldExists('lr_number', 'sales_returns')) {
            $db->query("ALTER TABLE `sales_returns` ADD COLUMN `lr_number` VARCHAR(100) NULL AFTER `bales_count`");
        }
        if (!$db->fieldExists('transport_amount', 'sales_returns')) {
            $db->query("ALTER TABLE `sales_returns` ADD COLUMN `transport_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `lr_number`");
        }
        if (!$db->fieldExists('transport_paid_by', 'sales_returns')) {
            $db->query("ALTER TABLE `sales_returns` ADD COLUMN `transport_paid_by` VARCHAR(20) NULL AFTER `lr_number`");
        }
        if (!$db->fieldExists('agent_id', 'sales_returns')) {
            $db->query("ALTER TABLE `sales_returns` ADD COLUMN `agent_id` INT NULL AFTER `transport_paid_by`");
        }
        if (!$db->fieldExists('agent_commission_percent', 'sales_returns')) {
            $db->query("ALTER TABLE `sales_returns` ADD COLUMN `agent_commission_percent` DECIMAL(5,2) NOT NULL DEFAULT 0.00 AFTER `agent_id`");
        }
        if (!$db->fieldExists('agent_amount_adjustment', 'sales_returns')) {
            $db->query("ALTER TABLE `sales_returns` ADD COLUMN `agent_amount_adjustment` DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `adjustment`");
        }
    }

    public function create()
    {
        $this->ensureDiscountAndAdjustmentColumns();
        $data['customers'] = $this->customerModel->where('status', 'active')->orderBy('name', 'ASC')->findAll();
        $data['products'] = $this->productModel->getProductsWithCategory();
        $data['taxes'] = (new \App\Models\TaxModel())->where('status', 'Active')->orderBy('percentage', 'ASC')->findAll();
        $data['transports'] = (new \App\Models\TransportModel())->orderBy('transport_name', 'ASC')->findAll();
        $data['employees'] = (new \App\Models\EmployeeModel())->groupStart()->where('status !=', 'Inactive')->orWhere('status', null)->groupEnd()->orderBy('first_name', 'ASC')->orderBy('last_name', 'ASC')->findAll();
        $data['vehicles'] = (new \App\Models\VehicleModel())->where('status', 'active')->orderBy('vehicle_number', 'ASC')->findAll();
        $data['title'] = 'Record Sales Return';
        $data['return_number'] = $this->returnModel->generateReturnNumber();
        $data['preselected_invoice_id'] = (int) ($this->request->getGet('invoice_id') ?? 0);
        $data['preselected_customer_id'] = (int) ($this->request->getGet('customer_id') ?? 0);

        if ($data['preselected_invoice_id'] > 0 && $data['preselected_customer_id'] === 0) {
            $inv = $this->invoiceModel->find($data['preselected_invoice_id']);
            if ($inv) {
                $data['preselected_customer_id'] = (int) ($inv['customer_id'] ?? 0);
            }
        }

        return view('sales_returns/form', $data);
    }

    public function getCustomerInvoices($customerId)
    {
        $invoices = $this->invoiceModel
            ->select('id, invoice_number, invoice_date, total_amount, paid_amount, balance, status, is_inter_state')
            ->where('customer_id', (int) $customerId)
            ->where('status !=', 'Void')
            ->orderBy('invoice_date', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit(100)
            ->findAll();

        return $this->response->setJSON([
            'status'   => 'success',
            'invoices' => $invoices,
        ]);
    }

    public function getInvoiceItems($invoiceId)
    {
        $invoice = $this->invoiceModel->getInvoiceById((int) $invoiceId);
        if (!$invoice) {
            return $this->response->setStatusCode(404)->setJSON(['status' => 'error', 'message' => 'Invoice not found.']);
        }

        $invAgentId   = !empty($invoice['agent_id']) ? (int) $invoice['agent_id'] : null;
        $invAgentPct  = (float) ($invoice['agent_commission_percent'] ?? 0);
        $invAgentName = '';
        if ($invAgentId) {
            $agentRow = (new \App\Models\AgentModel())->find($invAgentId);
            if ($agentRow) {
                $invAgentName = (string) ($agentRow['agent_name'] ?? '');
                if ($invAgentPct <= 0) {
                    $invAgentPct = (float) ($agentRow['commission_percentage'] ?? 0);
                }
            }
        }

        $items = $invoice['items'] ?? [];
        foreach ($items as &$it) {
            $pct = (float) ($it['tax_percentage'] ?? 0);
            if ($pct <= 0) {
                $pct = (float) ($it['cgst_rate'] ?? 0) + (float) ($it['sgst_rate'] ?? 0) + (float) ($it['igst_rate'] ?? 0);
            }
            if ($pct <= 0 && !empty($it['product_id'])) {
                $prod = $this->productModel->select('taxes.percentage as tax_percentage')
                    ->join('taxes', 'taxes.id = products.tax_id', 'left')
                    ->find((int) $it['product_id']);
                $pct = (float) ($prod['tax_percentage'] ?? 0);
            }
            $it['tax_percentage'] = $pct;
        }
        unset($it);

        return $this->response->setJSON([
            'status'  => 'success',
            'invoice' => [
                'id'                       => $invoice['id'],
                'invoice_number'           => $invoice['invoice_number'],
                'invoice_date'             => $invoice['invoice_date'],
                'status'                   => $invoice['status'],
                'subtotal'                 => (float) ($invoice['subtotal'] ?? 0),
                'discount_amount'          => (float) ($invoice['discount_amount'] ?? 0),
                'discount_type'            => (string) ($invoice['discount_type'] ?? 'Fixed'),
                'roundoff_amount'          => (float) ($invoice['roundoff_amount'] ?? 0),
                'total_amount'             => $invoice['total_amount'],
                'paid_amount'              => $invoice['paid_amount'],
                'balance'                  => $invoice['balance'],
                'is_inter_state'           => !empty($invoice['is_inter_state']) ? 1 : 0,
                'agent_id'                 => $invAgentId,
                'agent_name'               => $invAgentName,
                'agent_commission_percent' => $invAgentPct,
            ],
            'items'   => $items,
        ]);
    }

    public function store()
    {
        $this->ensureDiscountAndAdjustmentColumns();
        $items = $this->request->getPost('items') ?? [];
        $validItems = [];
        foreach ($items as $item) {
            $qty = (float) ($item['quantity'] ?? 0);
            $hasProdOrDesc = !empty($item['product_id']) || !empty(trim((string) ($item['description'] ?? '')));
            if ($hasProdOrDesc && $qty > 0) {
                $validItems[] = $item;
            }
        }

        if (empty($validItems)) {
            return redirect()->back()->withInput()->with('error', 'Please add at least one item with quantity greater than 0.');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $returnDate = $this->request->getPost('return_date');
        $customerId = $this->request->getPost('customer_id');
        $invoiceId = $this->request->getPost('invoice_id') ?: null;
        $customReturnNo = trim((string) $this->request->getPost('return_number'));

        $balesPost = trim((string) $this->request->getPost('bales_count'));

        if ($balesPost === '' || (int) $balesPost < 1) {
            return redirect()->back()->withInput()->with('error', 'No. of Bales is required and must be at least 1.');
        }

        $tType = trim((string) ($this->request->getPost('transport_type') ?? ''));
        if (!in_array($tType, ['Transport', 'Company Pickup', 'Customer Delivery'], true)) {
            return redirect()->back()->withInput()->with('error', 'Please select a Transport Type.');
        }
        $transportData = $this->extractTransportData(null);
        $trGstAmt = ($tType === 'Transport' && $transportData['transport_gst'] > 0 && $transportData['transport_cost'] > 0)
            ? round($transportData['transport_cost'] * $transportData['transport_gst'] / 100, 2)
            : 0.0;
        $trTotalAmount = round(
            $transportData['transport_cost'] + $trGstAmt + $transportData['transport_delivery_charges'] + $transportData['transport_movement_cost'] + $transportData['transport_door_delivery_charges'],
            2
        );
        $derivedPaidBy = ($transportData['transport_paid_type'] === 'Company Paid')
            ? 'Company'
            : (($transportData['transport_paid_type'] === 'Customer Paid') ? 'Customer' : null);

        // Auto-resolve Agent & Commission % from linked invoice or customer (no manual entry required)
        $linkedInvoice = $invoiceId ? $this->invoiceModel->find($invoiceId) : null;
        $agentId = !empty($linkedInvoice['agent_id']) ? (int) $linkedInvoice['agent_id'] : null;
        $agentPct = $linkedInvoice ? (float) ($linkedInvoice['agent_commission_percent'] ?? 0) : 0.0;

        if (!$agentId && $customerId) {
            $custRow = $this->customerModel->find($customerId);
            if (!empty($custRow['agent_id'])) {
                $agentId = (int) $custRow['agent_id'];
            }
        }
        if ($agentId && $agentPct <= 0) {
            $agentRow = (new \App\Models\AgentModel())->find($agentId);
            $agentPct = (float) ($agentRow['commission_percentage'] ?? 0);
        }

        $returnNumber = $customReturnNo !== '' ? $customReturnNo : $this->returnModel->generateReturnNumber();

        $returnId = $this->returnModel->insert([
            'customer_id' => $customerId,
            'invoice_id' => $invoiceId,
            'customer_debit_note_no' => trim((string) $this->request->getPost('customer_debit_note_no')) ?: null,
            'return_number' => $returnNumber,
            'return_date' => $returnDate,
            'transport_name' => $transportData['transport_name'],
            'transport_type' => $transportData['transport_type'],
            'transport_paid_type' => $transportData['transport_paid_type'],
            'transport_cost' => $transportData['transport_cost'],
            'transport_gst' => $transportData['transport_gst'],
            'transport_delivery_charges' => $transportData['transport_delivery_charges'],
            'transport_movement_cost' => $transportData['transport_movement_cost'],
            'transport_movement_person' => $transportData['transport_movement_person'],
            'transport_movement_vehicle' => $transportData['transport_movement_vehicle'],
            'transport_door_delivery_charges' => $transportData['transport_door_delivery_charges'],
            'transport_lr_image' => $transportData['transport_lr_image'],
            'bales_count' => $balesPost !== '' ? (int) $balesPost : null,
            'lr_number' => trim((string) $this->request->getPost('lr_number')) ?: null,
            'transport_amount' => $trTotalAmount,
            'transport_paid_by' => $derivedPaidBy,
            'agent_id' => $agentId,
            'agent_commission_percent' => $agentPct,
            'agent_amount_adjustment' => (float) ($this->request->getPost('agent_amount_adjustment') ?? 0),
            'reason' => $this->request->getPost('reason'),
            'status' => 'Open',
            'is_inter_state' => $this->request->getPost('is_inter_state') ?? 0,
            'created_by' => session('user_id'),
        ]);

        $subtotal = 0;
        $taxByRate = [];

        foreach ($validItems as $item) {
            $qty  = (float) ($item['quantity'] ?? 0);
            $rate = (float) ($item['rate'] ?? 0);
            $taxPct = (float) ($item['tax_percentage'] ?? 0);
            $lineAmount = $qty * $rate;
            $lineTax = ($lineAmount * $taxPct) / 100;

            $desc = trim((string) ($item['description'] ?? ''));
            if ($desc === '' && !empty($item['product_id'])) {
                $prod = $this->productModel->find((int) $item['product_id']);
                $desc = $prod['product_name'] ?? '';
            }

            $this->itemModel->insert([
                'sales_return_id' => $returnId,
                'product_id' => !empty($item['product_id']) ? $item['product_id'] : null,
                'description' => $desc,
                'quantity' => $qty,
                'rate' => $rate,
                'tax_percentage' => $taxPct,
                'amount' => $lineAmount
            ]);

            $subtotal += $lineAmount;
            if ($taxPct > 0) {
                $key = (string) $taxPct;
                $taxByRate[$key] = ($taxByRate[$key] ?? 0.0) + $lineTax;
            }
        }

        $includeDiscount = !empty($this->request->getPost('include_discount'));
        $rawDiscount     = $includeDiscount ? max(0.0, (float) ($this->request->getPost('discount_amount') ?? 0)) : 0.0;
        $discountType    = ($this->request->getPost('discount_type') === 'Percentage') ? 'Percentage' : 'Fixed';
        $adjustment      = (float) ($this->request->getPost('adjustment') ?? 0);

        $discountValue = ($discountType === 'Percentage')
            ? round(($subtotal * $rawDiscount) / 100, 2)
            : min($subtotal, $rawDiscount);

        $taxFactor = ($subtotal > 0 && $discountValue > 0)
            ? max(0.0, ($subtotal - $discountValue) / $subtotal)
            : 1.0;

        $isInterState = !empty($this->request->getPost('is_inter_state'));
        $effectiveTax = 0.0;
        foreach ($taxByRate as $rateTax) {
            $scaled = $rateTax * $taxFactor;
            if ($isInterState) {
                $effectiveTax += round($scaled, 2);
            } else {
                $half = round($scaled / 2, 2);
                $effectiveTax += $half + $half;
            }
        }
        $effectiveTax = round($effectiveTax, 2);
        $adjLabel     = trim((string) ($this->request->getPost('adjustment_label') ?? ''));
        $adjAmount    = (float) ($this->request->getPost('adjustment_amount') ?? 0);
        $totalAmount  = round(max(0.0, $subtotal - $discountValue) + $effectiveTax + $adjustment + $adjAmount, 2);

        $agentAmountAdjustment = ($agentId && $agentPct > 0)
            ? round((max(0.0, $subtotal - $discountValue) * $agentPct) / 100, 2)
            : 0.0;

        $returnUpdate = [
            'subtotal'                => $subtotal,
            'discount_amount'         => $rawDiscount,
            'discount_type'           => $discountType,
            'tax_amount'              => $effectiveTax,
            'adjustment'              => $adjustment,
            'adjustment_label'        => $adjLabel !== '' ? $adjLabel : 'Adjustment',
            'adjustment_amount'       => $adjAmount,
            'agent_amount_adjustment' => $agentAmountAdjustment,
            'total_amount'            => $totalAmount,
        ];

        // Apply Credit Note directly to linked Invoice (update invoice paid_amount, balance, status)
        if ($linkedInvoice && ($linkedInvoice['status'] ?? '') !== 'Void') {
            $invId = (int) $linkedInvoice['id'];
            $invBeforeBalance = (float) ($linkedInvoice['balance'] ?? 0);

            if ($invBeforeBalance > 0 && $totalAmount > 0) {
                $returnUpdate['status'] = 'Closed';
            }

            $this->returnModel->update($returnId, $returnUpdate);

            $payRow = $db->table('invoice_payments')
                ->select('COALESCE(SUM(amount + COALESCE(discount_amount,0) + COALESCE(mahimai_amount,0) + COALESCE(postal_charges,0)), 0) as total_paid')
                ->where('invoice_id', $invId)
                ->get()->getRowArray();
            $retRow = $db->table('sales_returns')
                ->select('COALESCE(SUM(total_amount), 0) as total_returns')
                ->where('invoice_id', $invId)
                ->where('status !=', 'Void')
                ->get()->getRowArray();

            $totalDeductions = (float) ($payRow['total_paid'] ?? 0) + (float) ($retRow['total_returns'] ?? 0);
            $invTotal        = (float) ($linkedInvoice['total_amount'] ?? 0);
            $newBalance      = max(0.0, round($invTotal - $totalDeductions, 2));
            $newStatus       = $linkedInvoice['status'];
            if ($newStatus !== 'Draft') {
                if ($newBalance <= 0.009) {
                    $newStatus = 'Paid';
                } elseif ($totalDeductions > 0) {
                    $newStatus = 'Partially Paid';
                } else {
                    $newStatus = 'Open';
                }
            }

            $invUpdate = [
                'paid_amount' => round($totalDeductions, 2),
                'balance'     => $newBalance,
                'status'      => $newStatus,
            ];

            // Automatically reduce unpaid agent commission amount on the linked invoice
            if ($agentAmountAdjustment > 0 && ($linkedInvoice['agent_commission_status'] ?? '') === 'Unpaid') {
                $currentInvComm = (float) ($linkedInvoice['agent_commission_amount'] ?? 0);
                if ($currentInvComm > 0) {
                    $invUpdate['agent_commission_amount'] = max(0.0, round($currentInvComm - $agentAmountAdjustment, 2));
                }
            }

            $this->invoiceModel->update($invId, $invUpdate);
        } else {
            $this->returnModel->update($returnId, $returnUpdate);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', 'Failed to save return.');
        }

        $this->syncTransportExpense(
            (int) $returnId,
            $returnNumber,
            (string) ($returnDate ?: date('Y-m-d')),
            $transportData
        );

        if (function_exists('zoho_auto_sync')) {
            zoho_auto_sync('credit_notes', (int) $returnId, 'CREATE');
        }

        return redirect()->to('sales_returns')->with('success', 'Sales return recorded successfully.');
    }

    public function view($id)
    {
        $data['return'] = $this->returnModel->getReturnById($id);

        if (!$data['return']) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(404)->setJSON(['error' => 'Return not found.']);
            }
            return redirect()->to('sales_returns')->with('error', 'Return not found.');
        }

        $data['items'] = $data['return']['items'] ?? [];
        $data['title'] = 'Sales Return Details - ' . $data['return']['return_number'];

        // AJAX request for side panel view
        if ($this->request->isAJAX() || $this->request->getGet('ajax') == 1) {
            return view('sales_returns/detail_pane', $data);
        }

        $data['is_single'] = ($this->request->getGet('mode') === 'single');

        return view('sales_returns/view', $data);
    }

    public function print($id)
    {
        $data['return'] = $this->returnModel->getReturnById($id);
        if (!$data['return']) {
            return redirect()->to('sales_returns')->with('error', 'Credit note not found.');
        }

        $data['items'] = $data['return']['items'] ?? [];
        $data['title'] = 'Credit Note ' . $data['return']['return_number'];

        if ($this->request->getGet('format') !== 'html') {
            try {
                $html = view('sales_returns/print', array_merge($data, ['auto_print' => false]));
                $srInvPart  = !empty($data['return']['invoice_number']) ? '_Inv_' . $data['return']['invoice_number'] : '';
                $srDatePart = !empty($data['return']['return_date']) ? '_' . date('Y-m-d', strtotime((string) $data['return']['return_date'])) : '';
                return \App\Libraries\PdfRenderer::streamDocument('credit_note', $html, 'CreditNote_' . $data['return']['return_number'] . $srInvPart . $srDatePart);
            } catch (\Throwable $e) {
                log_message('error', 'Credit Note PDF generation error: ' . $e->getMessage());
            }
        }

        $data['auto_print'] = $this->request->getGet('auto_print') !== '0';
        return view('sales_returns/print', $data);
    }

    /**
     * Ensure `sales_returns.return_copy` exists even if migration has not run yet.
     */
    private function ensureReturnCopyColumn(): void
    {
        $db = \Config\Database::connect();
        if (!$db->fieldExists('return_copy', 'sales_returns')) {
            $db->query("ALTER TABLE `sales_returns` ADD COLUMN `return_copy` VARCHAR(255) NULL AFTER `reason`");
        }
    }

    /**
     * Upload or replace a scanned return/debit note copy (PDF / image) for a sales return.
     */
    public function uploadCopy($id)
    {
        $this->ensureReturnCopyColumn();
        $ret = $this->returnModel->find($id);
        if (!$ret) {
            return redirect()->to('sales_returns')->with('error', 'Credit note not found.');
        }

        $file = $this->request->getFile('return_copy');
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return redirect()->back()->with('error', 'Please select a valid sales return copy file.');
        }

        $ext = strtolower($file->getExtension());
        if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true)) {
            return redirect()->back()->with('error', 'Only PDF, JPG, PNG, or WEBP files are allowed.');
        }
        if ($file->getSizeByUnit('mb') > 10) {
            return redirect()->back()->with('error', 'File size must be 10 MB or less.');
        }

        $uploadDir = FCPATH . 'uploads/sales_returns';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $newName = $file->getRandomName();
        $file->move($uploadDir, $newName);
        \App\Libraries\ImageCompressor::compress($uploadDir . '/' . $newName);

        if (!empty($ret['return_copy'])) {
            $oldPath = FCPATH . ltrim((string) $ret['return_copy'], '/');
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        $this->returnModel->update($id, [
            'return_copy' => 'uploads/sales_returns/' . $newName,
            'updated_by'  => session('user_id'),
        ]);

        return redirect()->back()->with('success', 'Sales return copy uploaded successfully.');
    }

    /**
     * Remove the uploaded sales return copy.
     */
    public function deleteCopy($id)
    {
        $this->ensureReturnCopyColumn();
        $ret = $this->returnModel->find($id);
        if (!$ret) {
            return redirect()->to('sales_returns')->with('error', 'Credit note not found.');
        }

        if (!empty($ret['return_copy'])) {
            $oldPath = FCPATH . ltrim((string) $ret['return_copy'], '/');
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
            $this->returnModel->update($id, [
                'return_copy' => null,
                'updated_by'  => session('user_id'),
            ]);
        }

        return redirect()->back()->with('success', 'Sales return copy removed.');
    }

    public function deleteCheck(int $id)
    {
        $ret = $this->returnModel->find($id);
        if (!$ret) {
            return $this->response->setJSON([
                'can_delete'   => false,
                'message'      => 'Sales return not found.',
                'associations' => [],
            ]);
        }

        $associations = [];
        if (!empty($ret['invoice_id'])) {
            $inv = $this->invoiceModel->find((int) $ret['invoice_id']);
            if ($inv) {
                $associations[] = [
                    'label'    => 'Linked Invoice (balance will be recalculated)',
                    'detail'   => $inv['invoice_number'] ?? ('#' . $ret['invoice_id']),
                    'blocking' => false,
                ];
            }
        }

        $retNum = $ret['return_number'] ?? ('#' . $id);
        return $this->response->setJSON([
            'can_delete'   => true,
            'title'        => "Delete Sales Return {$retNum}",
            'message'      => "Are you sure you want to delete Sales Return {$retNum}? This action cannot be undone.",
            'associations' => $associations,
        ]);
    }

    public function delete($id)
    {
        $id = (int) $id;
        $ret = $this->returnModel->find($id);
        if (!$ret) {
            return redirect()->to('sales_returns')->with('error', 'Credit note not found.');
        }

        if (function_exists('zoho_auto_sync')) {
            zoho_auto_sync('credit_notes', $id, 'DELETE');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $this->itemModel->where('sales_return_id', $id)->delete();
        $this->returnModel->delete($id);

        if ($db->tableExists('zoho_sync_mapping')) {
            $db->table('zoho_sync_mapping')
                ->where('entity_type', 'credit_notes')
                ->where('local_id', $id)
                ->delete();
        }

        (new \App\Models\ExpenseModel())
            ->where('reference_number', 'SR-TR-' . $id)
            ->where('category', 'Transport Cost')
            ->delete();

        // Recalculate linked invoice balance & status if applicable
        if (!empty($ret['invoice_id'])) {
            $invId = (int) $ret['invoice_id'];
            $linkedInvoice = $this->invoiceModel->find($invId);
            if ($linkedInvoice && ($linkedInvoice['status'] ?? '') !== 'Void') {
                $payRow = $db->table('invoice_payments')
                    ->select('COALESCE(SUM(amount + COALESCE(discount_amount,0) + COALESCE(mahimai_amount,0) + COALESCE(postal_charges,0)), 0) as total_paid')
                    ->where('invoice_id', $invId)
                    ->get()->getRowArray();
                $retRow = $db->table('sales_returns')
                    ->select('COALESCE(SUM(total_amount), 0) as total_returns')
                    ->where('invoice_id', $invId)
                    ->where('status !=', 'Void')
                    ->get()->getRowArray();

                $totalDeductions = (float) ($payRow['total_paid'] ?? 0) + (float) ($retRow['total_returns'] ?? 0);
                $invTotal        = (float) ($linkedInvoice['total_amount'] ?? 0);
                $newBalance      = max(0.0, round($invTotal - $totalDeductions, 2));
                $newStatus       = $linkedInvoice['status'];
                if ($newStatus !== 'Draft') {
                    if ($newBalance <= 0.009) {
                        $newStatus = 'Paid';
                    } elseif ($totalDeductions > 0) {
                        $newStatus = 'Partially Paid';
                    } else {
                        $newStatus = 'Open';
                    }
                }

                $invUpdate = [
                    'paid_amount' => round($totalDeductions, 2),
                    'balance'     => $newBalance,
                    'status'      => $newStatus,
                ];

                $agentAdj = (float) ($ret['agent_amount_adjustment'] ?? 0);
                if ($agentAdj > 0 && ($linkedInvoice['agent_commission_status'] ?? '') === 'Unpaid') {
                    $currentInvComm = (float) ($linkedInvoice['agent_commission_amount'] ?? 0);
                    $invUpdate['agent_commission_amount'] = round($currentInvComm + $agentAdj, 2);
                }

                $this->invoiceModel->update($invId, $invUpdate);
            }
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->to('sales_returns')->with('error', 'Failed to delete sales return.');
        }

        foreach (['return_copy', 'transport_lr_image'] as $fileCol) {
            if (!empty($ret[$fileCol])) {
                $path = FCPATH . ltrim((string) $ret[$fileCol], '/');
                if (is_file($path)) {
                    @unlink($path);
                }
            }
        }

        return redirect()->to('sales_returns')->with('success', 'Sales return deleted successfully.');
    }
}
