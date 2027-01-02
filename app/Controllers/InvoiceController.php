<?php

namespace App\Controllers;

use App\Models\InvoiceModel;
use App\Models\InvoiceItemModel;
use App\Models\InvoicePaymentModel;
use App\Models\CustomerModel;
use App\Models\ProductModel;
use App\Models\BankAccountModel;
use App\Models\AgentModel;
use App\Models\TransportModel;

class InvoiceController extends BaseController
{
    protected $invoiceModel;
    protected $itemModel;
    protected $paymentModel;
    protected $customerModel;
    protected $productModel;
    protected $bankAccountModel;
    protected $agentModel;
    protected $transportModel;
    protected $taxModel;
    protected $accountingModel;
    protected $historyModel;
    protected $expenseModel;

    public function __construct()
    {
        $this->invoiceModel = new InvoiceModel();
        $this->itemModel = new InvoiceItemModel();
        $this->paymentModel = new InvoicePaymentModel();
        $this->customerModel = new CustomerModel();
        $this->productModel = new ProductModel();
        $this->bankAccountModel = new BankAccountModel();
        $this->agentModel = new AgentModel();
        $this->transportModel = new TransportModel();
        $this->taxModel = new \App\Models\TaxModel();
        $this->accountingModel = new \App\Models\AccountingModel();
        $this->historyModel = new \App\Models\InvoiceStatusHistoryModel();
        $this->expenseModel = new \App\Models\ExpenseModel();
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
        if (!$db->tableExists('invoices')) {
            return;
        }
        if (!$db->fieldExists('transport_type', 'invoices')) {
            $db->query("ALTER TABLE `invoices` ADD COLUMN `transport_type` VARCHAR(50) NULL DEFAULT NULL");
        }
        if (!$db->fieldExists('transport_paid_type', 'invoices')) {
            $db->query("ALTER TABLE `invoices` ADD COLUMN `transport_paid_type` VARCHAR(50) NULL DEFAULT NULL");
        }
        if (!$db->fieldExists('transport_cost', 'invoices')) {
            $db->query("ALTER TABLE `invoices` ADD COLUMN `transport_cost` DECIMAL(15,2) NOT NULL DEFAULT 0.00");
        }
        if (!$db->fieldExists('transport_gst', 'invoices')) {
            $db->query("ALTER TABLE `invoices` ADD COLUMN `transport_gst` DECIMAL(5,2) NOT NULL DEFAULT 0.00");
        }
        if (!$db->fieldExists('transport_delivery_charges', 'invoices')) {
            $db->query("ALTER TABLE `invoices` ADD COLUMN `transport_delivery_charges` DECIMAL(15,2) NOT NULL DEFAULT 0.00");
        }
        if (!$db->fieldExists('transport_movement_cost', 'invoices')) {
            $db->query("ALTER TABLE `invoices` ADD COLUMN `transport_movement_cost` DECIMAL(15,2) NOT NULL DEFAULT 0.00");
        }
        if (!$db->fieldExists('transport_movement_person', 'invoices')) {
            $db->query("ALTER TABLE `invoices` ADD COLUMN `transport_movement_person` VARCHAR(150) NULL DEFAULT NULL");
        }
        if (!$db->fieldExists('transport_movement_vehicle', 'invoices')) {
            $db->query("ALTER TABLE `invoices` ADD COLUMN `transport_movement_vehicle` VARCHAR(100) NULL DEFAULT NULL");
        }
        if (!$db->fieldExists('booking_mobile', 'invoices')) {
            $db->query("ALTER TABLE `invoices` ADD COLUMN `booking_mobile` VARCHAR(20) NULL DEFAULT NULL");
        }
        if (!$db->fieldExists('receiver_mobile', 'invoices')) {
            $db->query("ALTER TABLE `invoices` ADD COLUMN `receiver_mobile` VARCHAR(20) NULL DEFAULT NULL");
        }
        if (!$db->fieldExists('carrier_live_status', 'invoices')) {
            $db->query("ALTER TABLE `invoices` ADD COLUMN `carrier_live_status` VARCHAR(120) NULL DEFAULT NULL");
        }
        if (!$db->fieldExists('carrier_transit_details', 'invoices')) {
            $db->query("ALTER TABLE `invoices` ADD COLUMN `carrier_transit_details` TEXT NULL DEFAULT NULL");
        }
        if (!$db->fieldExists('carrier_last_synced_at', 'invoices')) {
            $db->query("ALTER TABLE `invoices` ADD COLUMN `carrier_last_synced_at` DATETIME NULL DEFAULT NULL");
        }
        if (!$db->fieldExists('doc_live_status', 'invoices')) {
            $db->query("ALTER TABLE `invoices` ADD COLUMN `doc_live_status` VARCHAR(120) NULL DEFAULT NULL");
        }
        if (!$db->fieldExists('doc_transit_details', 'invoices')) {
            $db->query("ALTER TABLE `invoices` ADD COLUMN `doc_transit_details` TEXT NULL DEFAULT NULL");
        }
        if (!$db->fieldExists('doc_last_synced_at', 'invoices')) {
            $db->query("ALTER TABLE `invoices` ADD COLUMN `doc_last_synced_at` DATETIME NULL DEFAULT NULL");
        }
        if (!$db->fieldExists('transport_door_delivery_charges', 'invoices')) {
            $db->query("ALTER TABLE `invoices` ADD COLUMN `transport_door_delivery_charges` DECIMAL(15,2) NOT NULL DEFAULT 0.00");
        }
        if (!$db->fieldExists('transport_lr_image', 'invoices')) {
            $db->query("ALTER TABLE `invoices` ADD COLUMN `transport_lr_image` VARCHAR(255) NULL DEFAULT NULL");
        }
        if (!$db->fieldExists('doc_cost', 'invoices')) {
            $db->query("ALTER TABLE `invoices` ADD COLUMN `doc_cost` DECIMAL(15,2) NOT NULL DEFAULT 0.00");
        }
        if (!$db->fieldExists('doc_gst', 'invoices')) {
            $db->query("ALTER TABLE `invoices` ADD COLUMN `doc_gst` DECIMAL(5,2) NOT NULL DEFAULT 0.00");
        }
        if (!$db->fieldExists('doc_total_cost', 'invoices')) {
            $db->query("ALTER TABLE `invoices` ADD COLUMN `doc_total_cost` DECIMAL(15,2) NOT NULL DEFAULT 0.00");
        }
        if (!$db->fieldExists('doc_movement_person', 'invoices')) {
            $db->query("ALTER TABLE `invoices` ADD COLUMN `doc_movement_person` VARCHAR(150) NULL DEFAULT NULL");
        }
        if (!$db->fieldExists('transport_remarks', 'invoices')) {
            $db->query("ALTER TABLE `invoices` ADD COLUMN `transport_remarks` TEXT NULL DEFAULT NULL");
        }
    }

    private function extractTransportData(?array $existing = null): array
    {
        $tType     = trim((string) ($this->request->getPost('transport_type') ?? ''));
        $tPaidType = trim((string) ($this->request->getPost('transport_paid_type') ?? ''));
        if (!in_array($tPaidType, ['Topay (Customer Paid)', 'Paid (Company Paid)'], true)) {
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
            'booking_mobile'                  => null,
            'receiver_mobile'                 => null,
        ];

        if ($tType === 'Transport') {
            $data['transport_name']                  = trim((string) ($this->request->getPost('transport_name') ?? '')) ?: null;
            $data['booking_mobile']                  = trim((string) ($this->request->getPost('booking_mobile') ?? '')) ?: null;
            $data['receiver_mobile']                 = trim((string) ($this->request->getPost('receiver_mobile') ?? '')) ?: null;
            $data['transport_cost']                  = round(max(0.0, (float) ($this->request->getPost('transport_cost') ?? 0)), 2);
            $data['transport_gst']                   = round(max(0.0, (float) ($this->request->getPost('transport_gst') ?? 0)), 2);
            $data['transport_delivery_charges']      = round(max(0.0, (float) ($this->request->getPost('transport_delivery_charges') ?? 0)), 2);
            $data['transport_door_delivery_charges'] = round(max(0.0, (float) ($this->request->getPost('transport_door_delivery_charges') ?? 0)), 2);
            $data['transport_lr_image']              = $existing['transport_lr_image'] ?? null;

            $lrFile = $this->request->getFile('transport_lr_image');
            if ($lrFile && $lrFile->isValid() && !$lrFile->hasMoved()) {
                $ext = strtolower($lrFile->getExtension());
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && $lrFile->getSizeByUnit('mb') <= 15) {
                    $uploadDir = FCPATH . 'uploads/invoice_transport';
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
                    $data['transport_lr_image'] = 'uploads/invoice_transport/' . $newName;
                }
            }
        }

        return $data;
    }

    private function syncTransportExpense(int $invoiceId, string $invNumber, string $invDate, array $tr): void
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

        $refKey       = 'INV-TR-' . $invoiceId;
        $expenseModel = new \App\Models\ExpenseModel();
        $existing     = $expenseModel
            ->where('reference_number', $refKey)
            ->where('category', 'Transport Cost')
            ->first();

        if ($totalAmt <= 0 || $tPaidType !== 'Paid (Company Paid)') {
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

        $desc = 'Transport Cost for Invoice ' . $invNumber . ' (' . $tType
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
            'expense_date'     => $invDate ?: date('Y-m-d'),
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
            'invoice_number' => $this->request->getGet('invoice_number'),
            'customer_id'    => $this->request->getGet('customer_id'),
            'status'         => $this->request->getGet('status'),
            'category'       => $this->request->getGet('category'),
            'date_from'      => $this->request->getGet('date_from'),
            'so_number'      => $this->request->getGet('so_number'),
            'date_to'        => $this->request->getGet('date_to'),
            'limit'          => 100,
        ];

        // Overall Aggregate stats across all invoices (or filtered)
        $summaryBuilder = $this->invoiceModel->select('
            COUNT(*) as total_count,
            COALESCE(SUM(total_amount), 0) as total_amount,
            COALESCE(SUM(paid_amount), 0) as paid_amount,
            COALESCE(SUM(balance), 0) as total_receivables,
            COALESCE(SUM(CASE WHEN due_date < CURDATE() AND balance > 0 THEN balance ELSE 0 END), 0) as overdue_amount,
            COALESCE(SUM(CASE WHEN due_date >= CURDATE() AND balance > 0 THEN balance ELSE 0 END), 0) as current_amount,
            COUNT(CASE WHEN due_date < CURDATE() AND balance > 0 THEN 1 END) as overdue_count,
            COUNT(CASE WHEN due_date >= CURDATE() AND balance > 0 THEN 1 END) as current_count
        ')->where('status !=', 'Void');

        if (!empty($filters['customer_id'])) {
            $summaryBuilder->where('customer_id', $filters['customer_id']);
        }
        if (!empty($filters['status'])) {
            if ($filters['status'] === 'Unpaid') {
                $summaryBuilder->groupStart()
                    ->whereIn('status', ['Open', 'Partially Paid', 'Overdue'])
                    ->orGroupStart()
                        ->where('balance >', 0.01)
                        ->where('status !=', 'Void')
                    ->groupEnd()
                ->groupEnd();
            } elseif ($filters['status'] === 'TransportPending') {
                $summaryBuilder->where('status !=', 'Void')
                    ->where('invoice_date >=', date('Y-m-d', strtotime('-30 days')))
                    ->groupStart()
                        ->where('delivery_status !=', 'Delivered')
                        ->orWhere('delivery_status IS NULL', null, false)
                    ->groupEnd()
                    ->groupStart()
                        ->where('transport_name !=', 'HAND in Person')
                        ->orWhere('transport_name IS NULL', null, false)
                    ->groupEnd()
                    ->groupStart()
                        ->where('transport_type IS NULL', null, false)
                        ->orWhere('transport_type', '')
                        ->orWhere('transport_type', 'Transport')
                    ->groupEnd()
                    ->groupStart()
                        ->where('waybill_number IS NULL', null, false)
                        ->orWhere('waybill_number', '')
                    ->groupEnd();
            } else {
                $summaryBuilder->where('status', $filters['status']);
            }
        }
        if (!empty($filters['date_from'])) {
            $summaryBuilder->where('invoice_date >=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $summaryBuilder->where('invoice_date <=', $filters['date_to']);
        }
        $totals = $summaryBuilder->first();

        // Calculate Average No. of Days for Getting Paid
        $db = \Config\Database::connect();
        $avgDaysQuery = $db->table('invoice_payments p')
            ->select('ROUND(AVG(DATEDIFF(p.payment_date, i.invoice_date))) as avg_days')
            ->join('invoices i', 'i.id = p.invoice_id')
            ->where('p.payment_date >=', 'i.invoice_date', false)
            ->where('i.status !=', 'Void');
        if (!empty($filters['customer_id'])) {
            $avgDaysQuery->where('i.customer_id', $filters['customer_id']);
        }
        if (!empty($filters['date_from'])) {
            $avgDaysQuery->where('p.payment_date >=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $avgDaysQuery->where('p.payment_date <=', $filters['date_to']);
        }
        $avgDaysRow = $avgDaysQuery->get()->getRowArray();
        $avgDaysToPay = !empty($avgDaysRow['avg_days']) ? (int) $avgDaysRow['avg_days'] : 0;

        // If AJAX request asking for more rows (infinite scroll)
        if ($this->request->isAJAX() && $this->request->getGet('load_more') == 1) {
            $offset = max(0, (int) ($this->request->getGet('offset') ?? 0));
            $limit  = max(1, (int) ($this->request->getGet('limit') ?? 20));
            $filters['offset'] = $offset;
            $filters['limit']  = $limit;

            $moreInvoices = $this->invoiceModel->getInvoicesWithCustomer($filters);
            return view('invoices/list_rows', ['invoices' => $moreInvoices]);
        }

        // Default initial load: 50 invoices
        $filters['offset'] = 0;
        $filters['limit']  = 50;

        $data['invoices'] = $this->invoiceModel->getInvoicesWithCustomer($filters);
        $data['customers'] = $this->customerModel->getActiveCustomersWithCity();
        $data['filters'] = $filters;
        $data['title'] = 'Invoices';

        $stats = [
            'total_receivables' => (float) ($totals['total_receivables'] ?? 0),
            'overdue_amount'    => (float) ($totals['overdue_amount'] ?? 0),
            'current_amount'    => (float) ($totals['current_amount'] ?? 0),
            'avg_days_to_pay'   => $avgDaysToPay,
            'overdue_count'     => (int) ($totals['overdue_count'] ?? 0),
            'current_count'     => (int) ($totals['current_count'] ?? 0),
            'total'             => (int) ($totals['total_count'] ?? count($data['invoices'])),
            'total_amount'      => (float) ($totals['total_amount'] ?? 0),
            'paid_amount'       => (float) ($totals['paid_amount'] ?? 0),
            'balance'           => (float) ($totals['total_receivables'] ?? 0),
        ];
        $data['stats'] = $stats;

        return view('invoices/index', $data);
    }

    public function create()
    {
        // Check if creating from a Sales Order
        $soId = $this->request->getGet('so_id');
        $salesOrder = null;
        if ($soId) {
            $salesOrderModel = new \App\Models\SalesOrderModel();
            $salesOrder = $salesOrderModel->getOrderById($soId) ?: $salesOrderModel->find($soId);
        }
        $data['sales_order'] = $salesOrder;

        // Check if creating from a Quotation
        $quotationId = $this->request->getGet('quotation_id');
        $quotation = null;
        if ($quotationId) {
            $quotationModel = new \App\Models\QuotationModel();
            $quotation = $quotationModel->getQuotationById($quotationId);
        }
        $data['quotation'] = $quotation;

        $data['customers'] = $this->customerModel->getActiveCustomersWithCity();
        $data['agents'] = $this->agentModel->findAll();
        $data['transports'] = $this->transportModel->orderBy('transport_name', 'ASC')->findAll();
        $data['products'] = $this->productModel->getProductsWithCategory();
        $data['taxes'] = $this->taxModel->where('status', 'Active')->findAll();
        $data['invoice_number'] = $this->invoiceModel->generateInvoiceNumber();
        $data['title'] = 'Create New Invoice';
        $data['invoice'] = null;
        $data['preselected_customer_id'] = (int) ($this->request->getGet('customer_id') ?? 0);
        $data['is_clone'] = false;

        return view('invoices/form', $data);
    }

    public function clone($id)
    {
        $src = $this->invoiceModel->getInvoiceById($id);
        if (!$src) {
            return redirect()->to('invoices')->with('error', 'Invoice not found.');
        }

        $src['invoice_number']  = $this->invoiceModel->generateInvoiceNumber();
        $src['invoice_date']    = date('Y-m-d');
        $src['due_date']        = date('Y-m-d', strtotime('+30 days'));
        $src['waybill_number']  = '';
        $src['waybill_date']    = '';
        $src['ewaybill_number'] = '';
        $src['so_number']       = '';
        $src['so_date']         = '';

        return view('invoices/form', [
            'sales_order'             => null,
            'quotation'               => null,
            'customers'               => $this->customerModel->getActiveCustomersWithCity(),
            'agents'                  => $this->agentModel->findAll(),
            'transports'              => $this->transportModel->orderBy('transport_name', 'ASC')->findAll(),
            'products'                => $this->productModel->getProductsWithCategory(),
            'taxes'                   => $this->taxModel->where('status', 'Active')->findAll(),
            'invoice_number'          => $src['invoice_number'],
            'title'                   => 'Clone Invoice',
            'invoice'                 => $src,
            'preselected_customer_id' => 0,
            'is_clone'                => true,
        ]);
    }

    public function store()
    {
        $selType = trim((string) ($this->request->getPost('selection_type') ?? ''));
        if (!in_array($selType, ['Personal Selection', 'Company Selection', 'Whatsapp Selection', 'Online Selection'], true)) {
            return redirect()->back()->withInput()->with('error', 'Please select a Selection Type.');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $invoiceData = [
            'customer_id' => $this->request->getPost('customer_id'),
            'agent_id' => $this->request->getPost('agent_id') ?: null,
            'agent_commission_percent' => $this->request->getPost('agent_commission_percent') ?? 0,
            'invoice_number' => $this->request->getPost('invoice_number'),
            'invoice_date' => $this->request->getPost('invoice_date'),
            'due_date' => $this->request->getPost('due_date'),
            'reference_number' => $this->request->getPost('reference_number'),
            'po_date' => $this->request->getPost('po_date') ?: null,
            'so_number' => $this->request->getPost('so_number') ?: null,
            'so_date' => $this->request->getPost('so_date') ?: null,
            'selection_type' => $this->request->getPost('selection_type') ?: null,
            'transport_name' => $this->request->getPost('transport_name'),
            'waybill_number' => $this->request->getPost('waybill_number'),
            'waybill_date' => $this->request->getPost('waybill_date') ?: null,
            'ewaybill_number' => $this->request->getPost('ewaybill_number'),
            'packages_count' => $this->request->getPost('bales_count') ?: ($this->request->getPost('packages_count') ?: null),
            'bales_count' => $this->request->getPost('bales_count') ?: ($this->request->getPost('packages_count') ?: null),
            'notes' => $this->request->getPost('notes'),
            'terms' => $this->request->getPost('terms'),
            'discount_amount' => $this->request->getPost('discount_amount') ?? 0,
            'discount_type' => $this->request->getPost('discount_type') ?? 'Fixed',
            'shipping_charge' => $this->request->getPost('shipping_charge') ?? 0,
            'roundoff_amount' => $this->request->getPost('roundoff_amount') ?? 0,
            'adjustment_label' => trim((string) ($this->request->getPost('adjustment_label') ?? '')) ?: 'Adjustment',
            'adjustment_amount' => (float) ($this->request->getPost('adjustment_amount') ?? 0),
            'is_inter_state' => $this->request->getPost('is_inter_state') ?? 0,
            'created_by' => session('user_id'),
            'status' => 'Draft'
        ];

        // If converting from a Quotation (directly or via Sales Order), carry over any recorded transport & tracking details
        $srcQuotationId = (int) ($this->request->getPost('quotation_id') ?? 0);
        if ($srcQuotationId <= 0) {
            $srcSoId = (int) ($this->request->getPost('sales_order_id') ?? 0);
            if ($srcSoId > 0) {
                $srcSo = (new \App\Models\SalesOrderModel())->find($srcSoId);
                if (!empty($srcSo['quotation_id'])) {
                    $srcQuotationId = (int) $srcSo['quotation_id'];
                }
            }
        }
        if ($srcQuotationId > 0) {
            $srcQuote = (new \App\Models\QuotationModel())->find($srcQuotationId);
            if ($srcQuote) {
                if (empty($invoiceData['transport_name']) && !empty($srcQuote['transport_name'])) {
                    $invoiceData['transport_name'] = $srcQuote['transport_name'];
                }
                if (empty($invoiceData['waybill_number']) && !empty($srcQuote['waybill_number'])) {
                    $invoiceData['waybill_number'] = $srcQuote['waybill_number'];
                }
                if (empty($invoiceData['waybill_date']) && !empty($srcQuote['waybill_date'])) {
                    $invoiceData['waybill_date'] = $srcQuote['waybill_date'];
                }
                if (empty($invoiceData['bales_count']) && !empty($srcQuote['bales_count'])) {
                    $invoiceData['bales_count']    = (int) $srcQuote['bales_count'];
                    $invoiceData['packages_count'] = (int) $srcQuote['bales_count'];
                }
                if (!empty($srcQuote['waybill_image'])) {
                    $invoiceData['waybill_image'] = $srcQuote['waybill_image'];
                }
                if (!empty($srcQuote['delivery_status']) && $srcQuote['delivery_status'] !== 'Pending') {
                    $invoiceData['delivery_status'] = $srcQuote['delivery_status'];
                }
                if (!empty($srcQuote['delivered_date'])) {
                    $invoiceData['delivered_date'] = $srcQuote['delivered_date'];
                }
                if (!empty($invoiceData['transport_name']) && (!empty($invoiceData['waybill_number']) || !empty($invoiceData['waybill_image']))) {
                    $invoiceData['transport_type'] = 'Transport';
                }
            }
        }

        $rawItems = $this->request->getPost('items') ?? [];
        $items = [];
        foreach ($rawItems as $item) {
            $hasProduct = !empty($item['product_id']);
            $hasDesc = !empty(trim($item['description'] ?? ''));
            $hasDesign = !empty(trim($item['design_no'] ?? ''));
            $qty = floatval($item['quantity'] ?? 0);
            if (($hasProduct || $hasDesc || $hasDesign) && $qty > 0) {
                $items[] = $item;
            }
        }

        if (empty($items)) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', 'Please add at least one line item with quantity.');
        }

        if (!$this->invoiceModel->insert($invoiceData)) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('errors', $this->invoiceModel->errors());
        }

        $invoiceId = $this->invoiceModel->getInsertID();

        foreach ($items as $item) {
            $desc = trim((string) ($item['description'] ?? ''));
            if ($desc === '' && !empty($item['product_id'])) {
                $prod = (new \App\Models\ProductModel())->find((int) $item['product_id']);
                $desc = $prod['product_name'] ?? '';
            }
            if ($desc === '' && !empty($item['design_no'])) {
                $desc = trim((string) $item['design_no']);
            }
            $enteredRate = floatval($item['rate']);
            $pid = !empty($item['product_id']) ? (int) $item['product_id'] : null;

            $this->itemModel->insert([
                'invoice_id' => $invoiceId,
                'product_id' => $pid,
                'description' => $desc,
                'design_no' => trim((string) ($item['design_no'] ?? '')) ?: null,
                'customer_order_id' => !empty($item['customer_order_id']) ? (int) $item['customer_order_id'] : null,
                'hsn_code' => $item['hsn_code'] ?? '',
                'quantity' => floatval($item['quantity']),
                'rate' => $enteredRate,
                'tax_percentage' => floatval($item['tax_percentage'] ?? 0),
                'amount' => floatval($item['quantity']) * $enteredRate
            ]);

            if ($pid && $enteredRate > 0) {
                $db->table('products')
                    ->where('id', $pid)
                    ->update(['selling_price' => $enteredRate]);
            }
        }

        // Calculate Taxes and Totals
        $companyStateId = get_setting('company_state');

        // Get customer state
        $customerAddress = $db->table('addresses')
            ->where('owner_id', $invoiceData['customer_id'])
            ->where('owner_type', 'customer')
            ->where('address_type', 'billing')
            ->get()->getRowArray();

        $customerStateId = $customerAddress['state_id'] ?? null;

        // Use company state if customer state is missing (fallback to intra-state)
        if ($customerStateId === null) {
            $customerStateId = $companyStateId;
        }

        $this->invoiceModel->calculateGST($invoiceId, $customerStateId, $companyStateId);

        // Calculate Agent Commission
        if ($invoiceData['agent_id']) {
            $updatedInvoice = $this->invoiceModel->find($invoiceId);
            $commissionPercent = $this->request->getPost('agent_commission_percent') ?: 0;

            // If percent is 0 but an agent is selected, try to get their default percent
            if ($commissionPercent == 0) {
                $agent = $this->agentModel->find($invoiceData['agent_id']);
                $commissionPercent = $agent['commission_percentage'] ?? 0;
            }

            $taxableSubtotal = $updatedInvoice['subtotal'];
            $discountValue = ($updatedInvoice['discount_type'] == 'Percentage') ? ($taxableSubtotal * $updatedInvoice['discount_amount'] / 100) : $updatedInvoice['discount_amount'];
            $commissionAmount = (($taxableSubtotal - $discountValue) * $commissionPercent) / 100;

            $this->invoiceModel->update($invoiceId, [
                'agent_commission_percent' => $commissionPercent,
                'agent_commission_amount' => $commissionAmount,
                'agent_commission_status' => 'Unpaid'
            ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', 'Failed to create invoice.');
        }

        // --- ACCOUNTING LEDGER ---
        $this->syncAccountingLedger($invoiceId);
        // ------------------------

        // --- MARK SALES ORDER AS CONVERTED ---
        $soId = $this->request->getPost('sales_order_id');
        if ($soId) {
            $salesOrderModel = new \App\Models\SalesOrderModel();
            $salesOrderModel->markConverted((int)$soId, $invoiceId);

            // If the Sales Order was linked to a quotation, also update that quotation
            $so = $salesOrderModel->find((int)$soId);
            if (!empty($so['quotation_id'])) {
                $quotationModel = new \App\Models\QuotationModel();
                $quotationModel->markConvertedToInvoice((int)$so['quotation_id'], $invoiceId);
            }
        }
        // -------------------------------------

        // --- MARK QUOTATION AS CONVERTED (direct conversion) ---
        $quotationId = $this->request->getPost('quotation_id');
        if ($quotationId) {
            $quotationModel = new \App\Models\QuotationModel();
            $quotationModel->markConvertedToInvoice((int)$quotationId, $invoiceId);
        }
        // --------------------------------------------------------

        if (function_exists('zoho_auto_sync')) {
            zoho_auto_sync('invoices', (int) $invoiceId, 'CREATE');
        }

        return redirect()->to('invoices/view/' . $invoiceId)->with('success', 'Invoice created successfully.');
    }

    public function view($id)
    {
        $data['invoice'] = $this->invoiceModel->getInvoiceById($id);
        if (!$data['invoice']) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(404)->setJSON(['error' => 'Invoice not found.']);
            }
            return redirect()->to('invoices')->with('error', 'Invoice not found.');
        }

        // Auto-backfill items from Zoho Books if line items are missing but invoice is mapped to Zoho
        if (empty($data['invoice']['items'])) {
            try {
                $invSync = new \App\Services\Zoho\Modules\InvoiceSyncService();
                $pullRes = $invSync->pullSingleInvoiceFromZoho((int) $id);
                if (!empty($pullRes['success'])) {
                    // Reload fresh invoice data including items
                    $data['invoice'] = $this->invoiceModel->getInvoiceById($id);
                }
            } catch (\Throwable $e) {
                log_message('error', 'InvoiceController::view on-demand Zoho sync error: ' . $e->getMessage());
            }
        }

        // Load agent information if agent is assigned
        if ($data['invoice']['agent_id']) {
            $data['agent'] = $this->agentModel->find($data['invoice']['agent_id']);
        }

        $data['history'] = $this->historyModel->getHistoryByInvoice($id);

        $salesOrderModel = new \App\Models\SalesOrderModel();
        $data['linked_sales_order'] = $salesOrderModel->where('converted_to_invoice_id', $id)->first();

        $quotationModel = new \App\Models\QuotationModel();
        $data['linked_quotation'] = $quotationModel->where('converted_to_invoice_id', $id)->first();

        $data['title'] = 'Invoice #' . $data['invoice']['invoice_number'];

        $ewayBillModel = new \App\Models\EwayBillModel();
        $data['ewbState'] = $ewayBillModel->getActionStateForDocument('invoice', (int) $id);

        // AJAX request for side panel view
        if ($this->request->isAJAX() || $this->request->getGet('ajax') == 1) {
            return view('invoices/detail_pane', $data);
        }

        // Check if single standalone view is requested
        $data['is_single'] = ($this->request->getGet('mode') === 'single');

        return view('invoices/view', $data);
    }

    public function edit($id)
    {
        $data['invoice'] = $this->invoiceModel->getInvoiceById($id);
        if (!$data['invoice']) {
            return redirect()->to('invoices')->with('error', 'Invoice not found.');
        }

        $data['customers'] = $this->customerModel->getActiveCustomersWithCity();
        $data['agents'] = $this->agentModel->findAll();
        $data['transports'] = $this->transportModel->orderBy('transport_name', 'ASC')->findAll();
        $data['products'] = $this->productModel->getProductsWithCategory();
        $data['taxes'] = $this->taxModel->where('status', 'Active')->findAll();
        $data['title'] = 'Edit Invoice #' . $data['invoice']['invoice_number'];
        $data['sales_order'] = null; // Not converting from SO when editing

        return view('invoices/form', $data);
    }


    public function update($id)
    {
        $selType = trim((string) ($this->request->getPost('selection_type') ?? ''));
        if (!in_array($selType, ['Personal Selection', 'Company Selection', 'Whatsapp Selection', 'Online Selection'], true)) {
            return redirect()->back()->withInput()->with('error', 'Please select a Selection Type.');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $invoiceData = [
            'customer_id' => $this->request->getPost('customer_id'),
            'agent_id' => $this->request->getPost('agent_id') ?: null,
            'agent_commission_percent' => $this->request->getPost('agent_commission_percent') ?? 0,
            'invoice_date' => $this->request->getPost('invoice_date'),
            'due_date' => $this->request->getPost('due_date'),
            'reference_number' => $this->request->getPost('reference_number'),
            'po_date' => $this->request->getPost('po_date') ?: null,
            'so_number' => $this->request->getPost('so_number') ?: null,
            'so_date' => $this->request->getPost('so_date') ?: null,
            'selection_type' => $this->request->getPost('selection_type') ?: null,
            'transport_name' => $this->request->getPost('transport_name'),
            'waybill_number' => $this->request->getPost('waybill_number'),
            'waybill_date' => $this->request->getPost('waybill_date') ?: null,
            'ewaybill_number' => $this->request->getPost('ewaybill_number'),
            'packages_count' => $this->request->getPost('bales_count') ?: ($this->request->getPost('packages_count') ?: null),
            'bales_count' => $this->request->getPost('bales_count') ?: ($this->request->getPost('packages_count') ?: null),
            'notes' => $this->request->getPost('notes'),
            'terms' => $this->request->getPost('terms'),
            'discount_amount' => $this->request->getPost('discount_amount') ?? 0,
            'discount_type' => $this->request->getPost('discount_type') ?? 'Fixed',
            'shipping_charge' => $this->request->getPost('shipping_charge') ?? 0,
            'roundoff_amount' => $this->request->getPost('roundoff_amount') ?? 0,
            'adjustment_label' => trim((string) ($this->request->getPost('adjustment_label') ?? '')) ?: 'Adjustment',
            'adjustment_amount' => (float) ($this->request->getPost('adjustment_amount') ?? 0),
            'is_inter_state' => $this->request->getPost('is_inter_state') ?? 0,
            'updated_by' => session('user_id'),
        ];

        $rawItems = $this->request->getPost('items') ?? [];
        $items = [];
        foreach ($rawItems as $item) {
            $hasProduct = !empty($item['product_id']);
            $hasDesc = !empty(trim($item['description'] ?? ''));
            $hasDesign = !empty(trim($item['design_no'] ?? ''));
            $qty = floatval($item['quantity'] ?? 0);
            if (($hasProduct || $hasDesc || $hasDesign) && $qty > 0) {
                $items[] = $item;
            }
        }

        if (empty($items)) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', 'Please add at least one line item with quantity.');
        }

        $this->invoiceModel->update($id, $invoiceData);

        // Update items
        $this->itemModel->where('invoice_id', $id)->delete();

        foreach ($items as $item) {
            $desc = trim((string) ($item['description'] ?? ''));
            if ($desc === '' && !empty($item['product_id'])) {
                $prod = (new \App\Models\ProductModel())->find((int) $item['product_id']);
                $desc = $prod['product_name'] ?? '';
            }
            if ($desc === '' && !empty($item['design_no'])) {
                $desc = trim((string) $item['design_no']);
            }
            $this->itemModel->insert([
                'invoice_id' => $id,
                'product_id' => !empty($item['product_id']) ? $item['product_id'] : null,
                'description' => $desc,
                'design_no' => trim((string) ($item['design_no'] ?? '')) ?: null,
                'customer_order_id' => !empty($item['customer_order_id']) ? (int) $item['customer_order_id'] : null,
                'hsn_code' => $item['hsn_code'] ?? '',
                'quantity' => floatval($item['quantity']),
                'rate' => floatval($item['rate']),
                'tax_percentage' => floatval($item['tax_percentage'] ?? 0),
                'amount' => floatval($item['quantity']) * floatval($item['rate'])
            ]);
        }

        // Recalculate
        $companyStateId = get_setting('company_state');
        $customerAddress = $db->table('addresses')
            ->where('owner_id', $invoiceData['customer_id'])
            ->where('owner_type', 'customer')
            ->where('address_type', 'billing')
            ->get()->getRowArray();

        $customerStateId = $customerAddress['state_id'] ?? null;

        if ($customerStateId === null) {
            $customerStateId = $companyStateId;
        }

        $this->invoiceModel->calculateGST($id, $customerStateId, $companyStateId);
        $this->invoiceModel->updateBalance($id);

        // Calculate Agent Commission
        if ($invoiceData['agent_id']) {
            $updatedInvoice = $this->invoiceModel->find($id);
            $commissionPercent = $this->request->getPost('agent_commission_percent') ?: 0;

            // If percent is 0 but an agent is selected, try to get their default percent
            if ($commissionPercent == 0) {
                $agent = $this->agentModel->find($invoiceData['agent_id']);
                $commissionPercent = $agent['commission_percentage'] ?? 0;
            }

            $taxableSubtotal = $updatedInvoice['subtotal'];
            $discountValue = ($updatedInvoice['discount_type'] == 'Percentage') ? ($taxableSubtotal * $updatedInvoice['discount_amount'] / 100) : $updatedInvoice['discount_amount'];
            $commissionAmount = (($taxableSubtotal - $discountValue) * $commissionPercent) / 100;

            $this->invoiceModel->update($id, [
                'agent_commission_percent' => $commissionPercent,
                'agent_commission_amount' => $commissionAmount,
                'agent_commission_status' => $updatedInvoice['agent_commission_status'] ?: 'Unpaid'
            ]);
        } else {
            $this->invoiceModel->update($id, [
                'agent_commission_amount' => 0,
                'agent_commission_status' => null
            ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', 'Failed to update invoice.');
        }

        // --- ACCOUNTING LEDGER ---
        $this->syncAccountingLedger($id);
        // ------------------------

        if (function_exists('zoho_auto_sync')) {
            zoho_auto_sync('invoices', (int) $id, 'UPDATE');
        }

        return redirect()->to('invoices/view/' . $id)->with('success', 'Invoice updated successfully.');
    }

    public function delete($id)
    {
        $invoice = $this->invoiceModel->find($id);
        if (!$invoice) {
            return redirect()->to('invoices')->with('error', 'Invoice not found.');
        }

        // Check if there are payments
        if ((float) ($invoice['paid_amount'] ?? 0) > 0.005) {
            return redirect()->back()->with('error', 'Cannot delete invoice with payments. Please delete the receipt(s) first.');
        }

        $zohoMsg = '';
        if (function_exists('zoho_auto_sync')) {
            $zohoRes = zoho_auto_sync('invoices', (int) $id, 'DELETE');
            if (is_array($zohoRes) && empty($zohoRes['success'])) {
                return redirect()->back()->with('error', 'Zoho delete failed: ' . ($zohoRes['message'] ?? 'Unknown error'));
            }
            if (!empty($zohoRes['message'])) {
                $zohoMsg = ' (' . $zohoRes['message'] . ')';
            }
        }

        $db = \Config\Database::connect();
        $db->transStart();
        $this->itemModel->where('invoice_id', $id)->delete();
        $db->table('zoho_sync_mapping')->where('module', 'invoices')->where('local_record_id', (int) $id)->delete();
        $this->invoiceModel->delete($id);
        // Remove ledger entries
        $this->accountingModel->deleteEntries('invoice', $id);
        $this->expenseModel->where('reference_number', 'INV-TR-' . (int) $id)->where('category', 'Transport Cost')->delete();
        $this->expenseModel->where('reference_number', 'INV-DOC-' . (int) $id)->where('category', 'Transport Cost')->delete();
        if (!empty($invoice['transport_lr_image'])) {
            $lrPath = FCPATH . ltrim((string) $invoice['transport_lr_image'], '/');
            if (is_file($lrPath)) {
                @unlink($lrPath);
            }
        }
        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->with('error', 'Failed to delete invoice.');
        }

        return redirect()->to('invoices')->with('success', "Invoice #{$invoice['invoice_number']} deleted successfully{$zohoMsg}.");
    }

    /**
     * Check associated records before deleting an invoice.
     */
    public function deleteCheck(int $id)
    {
        $invoice = $this->invoiceModel->find($id);
        if (!$invoice) {
            return $this->response->setStatusCode(404)->setJSON(['can_delete' => false, 'message' => 'Invoice not found.', 'associations' => []]);
        }

        $db = \Config\Database::connect();
        $associations = [];
        $canDelete = true;

        $receipts = $db->table('invoice_payments')->where('invoice_id', $id)->get()->getResultArray();
        if (!empty($receipts) || (float) ($invoice['paid_amount'] ?? 0) > 0.005) {
            $canDelete = false;
            $nums = array_filter(array_column($receipts, 'payment_number'));
            $associations[] = [
                'label'    => 'Customer Receipts (' . count($receipts) . ')',
                'detail'   => !empty($nums) ? 'Receipts: ' . implode(', ', $nums) . ' — delete receipts first.' : 'Paid amount ₹' . number_format((float) $invoice['paid_amount'], 2) . ' — delete receipts first.',
                'blocking' => true,
            ];
        }

        $returns = $db->table('sales_returns')->where('invoice_id', $id)->get()->getResultArray();
        if (!empty($returns)) {
            $canDelete = false;
            $nums = array_filter(array_column($returns, 'return_number'));
            $associations[] = [
                'label'    => 'Sales Returns / Credit Notes (' . count($returns) . ')',
                'detail'   => !empty($nums) ? implode(', ', $nums) . ' — delete or unlink sales returns first.' : 'Linked sales returns exist.',
                'blocking' => true,
            ];
        }

        $ewbs = $db->table('eway_bills')->where('document_type', 'invoice')->where('document_id', $id)->get()->getResultArray();
        if (!empty($ewbs)) {
            $nums = array_filter(array_column($ewbs, 'ewaybill_number'));
            $associations[] = [
                'label'    => 'e-Way Bills (' . count($ewbs) . ')',
                'detail'   => !empty($nums) ? implode(', ', $nums) : 'Linked e-Way Bill record(s)',
                'blocking' => false,
            ];
        }

        $zohoMap = $db->table('zoho_sync_mapping')->where('module', 'invoices')->where('local_record_id', $id)->get()->getRowArray();
        if ($zohoMap && !empty($zohoMap['zoho_record_id'])) {
            $associations[] = [
                'label'    => 'Zoho Books',
                'detail'   => 'Synced (ID: ' . $zohoMap['zoho_record_id'] . ') — will also be deleted/voided in Zoho Books.',
                'blocking' => false,
            ];
        }

        return $this->response->setJSON([
            'can_delete'   => $canDelete,
            'title'        => 'Delete Invoice #' . $invoice['invoice_number'],
            'message'      => $canDelete
                ? 'Are you sure you want to permanently delete this invoice and its accounting entries?'
                : 'This invoice cannot be deleted until the blocking associations below are removed:',
            'associations' => $associations,
        ]);
    }

    /**
     * Synchronize double-entry accounting ledger entries for an invoice
     */
    private function syncAccountingLedger($invoiceId)
    {
        $finalInvoice = $this->invoiceModel->find($invoiceId);
        if (!$finalInvoice) {
            return;
        }

        // Clear existing entries for this invoice to prevent duplicates
        $this->accountingModel->deleteEntries('invoice', $invoiceId);

        $invDate = $finalInvoice['invoice_date'];
        $invRef = "Sale Invoice: " . $finalInvoice['invoice_number'];

        // 1. Calculations for Ledger
        $totalDiscount = 0;
        if ($finalInvoice['discount_type'] == 'Percentage') {
            $totalDiscount = ($finalInvoice['subtotal'] * $finalInvoice['discount_amount']) / 100;
        } else {
            $totalDiscount = (float)$finalInvoice['discount_amount'];
        }

        // 2. Dr Accounts Receivable (Total amount due)
        $this->accountingModel->postEntry('Accounts Receivable', $invDate, $finalInvoice['total_amount'], 0, $invRef, 'invoice', $invoiceId);

        // 3. Dr Customer Discount (Expense - if any)
        if ($totalDiscount > 0) {
            $this->accountingModel->postEntry('Customer Discount', $invDate, $totalDiscount, 0, "Discount Allowed on $invRef", 'invoice', $invoiceId);
        }

        // 4. Cr Sales Income (Gross Subtotal)
        $this->accountingModel->postEntry('Sales Income', $invDate, 0, $finalInvoice['subtotal'], $invRef, 'invoice', $invoiceId);

        // 5. Cr GST Payable (Tax)
        if ($finalInvoice['tax_amount'] > 0) {
            $this->accountingModel->postEntry('GST Payable', $invDate, 0, $finalInvoice['tax_amount'], "GST on $invRef", 'invoice', $invoiceId);
        }

        // 6. Cr Shipping Income (If any)
        if ($finalInvoice['shipping_charge'] > 0) {
            $this->accountingModel->postEntry('Sales Income', $invDate, 0, $finalInvoice['shipping_charge'], "Shipping handling for $invRef", 'invoice', $invoiceId);
        }

        // 7. Round Off balancing entry
        $roundoff = (float)($finalInvoice['roundoff_amount'] ?? 0);
        if ($roundoff > 0) {
            // Invoice total was rounded UP -> Credits need to match Debits
            $this->accountingModel->postEntry('Round Off', $invDate, 0, abs($roundoff), "Round off on $invRef", 'invoice', $invoiceId);
        } elseif ($roundoff < 0) {
            // Invoice total was rounded DOWN -> Debits need to match Credits
            $this->accountingModel->postEntry('Round Off', $invDate, abs($roundoff), 0, "Round off on $invRef", 'invoice', $invoiceId);
        }

        // 8. Custom Adjustment (without taxes) balancing entry
        $adjAmount = (float)($finalInvoice['adjustment_amount'] ?? 0);
        $adjLabel  = trim((string)($finalInvoice['adjustment_label'] ?? '')) ?: 'Adjustment';
        if ($adjAmount > 0) {
            $this->accountingModel->postEntry('Round Off', $invDate, 0, abs($adjAmount), "$adjLabel on $invRef", 'invoice', $invoiceId);
        } elseif ($adjAmount < 0) {
            $this->accountingModel->postEntry('Round Off', $invDate, abs($adjAmount), 0, "$adjLabel on $invRef", 'invoice', $invoiceId);
        }
    }

    public function recordPayment($invoiceId)
    {
        $data['invoice'] = $this->invoiceModel->getInvoiceById($invoiceId);
        if (!$data['invoice']) {
            return redirect()->to('invoices')->with('error', 'Invoice not found.');
        }

        $totalAmt   = round((float) ($data['invoice']['total_amount'] ?? 0), 2);
        $paidAmt    = round((float) ($data['invoice']['paid_amount'] ?? 0), 2);
        $pendingAmt = round(max(0.0, $totalAmt - $paidAmt), 2);
        if (abs($pendingAmt - (float) ($data['invoice']['balance'] ?? 0)) > 0.01) {
            $this->invoiceModel->update((int) $invoiceId, ['balance' => $pendingAmt]);
            $data['invoice']['balance'] = $pendingAmt;
        }
        $data['pending_amount'] = $pendingAmt;

        // Fetch any unapplied customer advances / excess receipts for this customer
        $customerId = (int) ($data['invoice']['customer_id'] ?? 0);
        $data['available_advances'] = $customerId > 0
            ? $this->paymentModel
                ->where('customer_id', $customerId)
                ->where('unapplied_amount >', 0.005)
                ->orderBy('payment_date', 'ASC')
                ->orderBy('id', 'ASC')
                ->findAll()
            : [];

        $data['bank_accounts'] = $this->bankAccountModel->findAll();
        $data['title'] = 'Record Payment - Invoice #' . $data['invoice']['invoice_number'];

        return view('invoices/payment_form', $data);
    }

    public function storePayment($invoiceId)
    {
        $invoice = $this->invoiceModel->find($invoiceId);
        if (!$invoice) {
            return redirect()->to('invoices')->with('error', 'Invoice not found.');
        }

        $grossEntered    = round((float) $this->request->getPost('gross_settlement'), 2);
        $discount        = round(max(0.0, (float) ($this->request->getPost('discount_amount') ?? 0)), 2);
        $mahimai         = round(max(0.0, (float) ($this->request->getPost('mahimai_amount') ?? 0)), 2);
        $postal          = round(max(0.0, (float) ($this->request->getPost('postal_charges') ?? 0)), 2);
        $rawAdvances     = $this->request->getPost('apply_advances') ?? [];

        if ($grossEntered <= 0) {
            return redirect()->back()->withInput()->with('error', 'Payment amount must be greater than 0.');
        }

        // Strictly cap what is applied to this invoice at its live pending balance;
        // any extra amount paid by the customer is recorded as unapplied Customer Advance.
        $pendingBalance    = round(max(0.0, (float) ($invoice['total_amount'] ?? 0) - (float) ($invoice['paid_amount'] ?? 0)), 2);
        $invoiceSettlement = round(min($grossEntered, $pendingBalance), 2);
        $excessAdvance     = round(max(0.0, $grossEntered - $pendingBalance), 2);

        $totalDeductions = round($discount + $mahimai + $postal, 2);
        if ($totalDeductions > $invoiceSettlement + 0.01) {
            return redirect()->back()->withInput()->with('error', 'Deductions (discount/mahimai/postal) cannot exceed invoice pending balance (₹' . number_format($invoiceSettlement, 2) . ').');
        }

        $appliedAdvances = [];
        $totalAdvApplied = 0.0;
        // Only allow applying existing customer advances when there is no new excess overpayment
        if ($excessAdvance <= 0.005 && is_array($rawAdvances)) {
            foreach ($rawAdvances as $advId => $val) {
                $amt = round(max(0.0, (float) $val), 2);
                if ($amt <= 0) {
                    continue;
                }
                $advRow = $this->paymentModel->find((int) $advId);
                if (!$advRow || (int) ($advRow['customer_id'] ?? 0) !== (int) ($invoice['customer_id'] ?? 0)) {
                    return redirect()->back()->withInput()->with('error', 'Invalid customer advance selected.');
                }
                if ($amt > (float) ($advRow['unapplied_amount'] ?? 0) + 0.01) {
                    return redirect()->back()->withInput()->with('error', "Applied advance exceeds available balance on #{$advRow['payment_number']}.");
                }
                $appliedAdvances[] = ['row' => $advRow, 'amount' => $amt];
                $totalAdvApplied   = round($totalAdvApplied + $amt, 2);
            }
        }

        if ($totalAdvApplied > $invoiceSettlement + 0.01) {
            return redirect()->back()->withInput()->with('error', 'Applied advance cannot exceed invoice settlement amount (₹' . number_format($invoiceSettlement, 2) . ').');
        }

        // Recalculate net cash/bank received safely (includes any excess customer advance)
        $amount = round(max(0.0, $grossEntered - $discount - $mahimai - $postal - $totalAdvApplied), 2);

        $db = \Config\Database::connect();
        $db->transStart();

        $paymentDate = (string) ($this->request->getPost('payment_date') ?: date('Y-m-d'));

        // 1. Apply any selected customer advances (decrement unapplied_amount + audit note)
        $advNoteParts = [];
        foreach ($appliedAdvances as $aa) {
            $adv          = $aa['row'];
            $amt          = $aa['amount'];
            $newUnapplied = round(max(0.0, (float) $adv['unapplied_amount'] - $amt), 2);
            $auditLine    = 'Applied ₹' . number_format($amt, 2) . ' to ' . $invoice['invoice_number'] . ' on ' . $paymentDate;
            $updatedNotes = trim((string) ($adv['notes'] ?? ''));
            $updatedNotes = $updatedNotes !== '' ? ($updatedNotes . "\n" . $auditLine) : $auditLine;
            $this->paymentModel->update((int) $adv['id'], [
                'unapplied_amount' => $newUnapplied,
                'notes'            => $updatedNotes,
                'updated_by'       => session('user_id'),
            ]);
            $advNoteParts[] = '#' . ($adv['payment_number'] ?? $adv['id']) . ' (₹' . number_format($amt, 2) . ')';
        }

        // Accounting ledger for applied advances
        if ($totalAdvApplied > 0.005) {
            $advRef = 'Advance applied to ' . $invoice['invoice_number'] . ': ' . implode(', ', $advNoteParts);
            $this->accountingModel->postEntry('Customer Advance', $paymentDate, $totalAdvApplied, 0, $advRef, 'invoice_payment', (int) $invoiceId);
            $this->accountingModel->postEntry('Accounts Receivable', $paymentDate, 0, $totalAdvApplied, $advRef, 'invoice_payment', (int) $invoiceId);
        }

        $paymentId = 0;
        $cashAndDedForInvoice = round(max(0.0, $invoiceSettlement - $totalAdvApplied), 2);
        // 2. Create receipt voucher if cash/bank, excess advance, or deductions are present
        if ($amount > 0.005 || $discount > 0.005 || $mahimai > 0.005 || $postal > 0.005) {
            $paymentNumber = $this->paymentModel->generatePaymentNumber();
            $notesText     = trim((string) ($this->request->getPost('notes') ?? ''));
            if (!empty($advNoteParts)) {
                $advSummary = 'Advance applied: ' . implode(', ', $advNoteParts);
                $notesText  = $notesText !== '' ? ($notesText . "\n" . $advSummary) : $advSummary;
            }
            if ($excessAdvance > 0.005) {
                $excessNote = 'Excess ₹' . number_format($excessAdvance, 2) . ' recorded as Customer Advance (unapplied balance).';
                $notesText  = $notesText !== '' ? ($notesText . "\n" . $excessNote) : $excessNote;
            }

            $isPureAdvance = ($invoiceSettlement <= 0.005);
            $paymentData = [
                'invoice_id'       => $isPureAdvance ? null : $invoiceId,
                'customer_id'      => $invoice['customer_id'],
                'payment_type'     => $isPureAdvance ? 'customer_advance' : 'invoice_payment',
                'payment_number'   => $paymentNumber,
                'payment_date'     => $paymentDate,
                'payment_mode'     => $this->request->getPost('payment_mode') ?: 'Bank Transfer',
                'amount'           => $amount,
                'unapplied_amount' => $excessAdvance,
                'discount_amount'  => $discount,
                'mahimai_amount'   => $mahimai,
                'postal_charges'   => $postal,
                'reference_number' => $this->request->getPost('reference_number'),
                'bank_account_id'  => $this->request->getPost('bank_account_id') ?: null,
                'notes'            => $notesText,
                'created_by'       => session('user_id'),
                'updated_by'       => session('user_id'),
            ];

            $this->paymentModel->insert($paymentData);
            $paymentId = (int) $this->paymentModel->getInsertID();

            // --- ACCOUNTING LEDGER ---
            $paymentRef = 'Payment: ' . $paymentNumber . ' (Ref: ' . $invoice['invoice_number'] . ')';
            if ($amount > 0.005) {
                $paymentAccount = ($paymentData['payment_mode'] == 'Cash') ? 'Cash' : 'Bank Account';
                $this->accountingModel->postEntry($paymentAccount, $paymentDate, $amount, 0, $paymentRef, 'invoice_payment', $paymentId);
            }
            if ($discount > 0.005) {
                $this->accountingModel->postEntry('Customer Discount', $paymentDate, $discount, 0, "Discount allowed on $paymentNumber", 'invoice_payment', $paymentId);
            }
            if ($cashAndDedForInvoice > 0.005) {
                $this->accountingModel->postEntry('Accounts Receivable', $paymentDate, 0, $cashAndDedForInvoice, "Invoice settlement for $paymentNumber", 'invoice_payment', $paymentId);
            }
            if ($excessAdvance > 0.005) {
                $this->accountingModel->postEntry('Customer Advance', $paymentDate, 0, $excessAdvance, "Excess customer advance on $paymentNumber", 'invoice_payment', $paymentId);
            }
            if ($mahimai > 0.005) {
                $this->accountingModel->postEntry('Mahimai Income', $paymentDate, 0, $mahimai, "Mahimai collected in $paymentNumber", 'invoice_payment', $paymentId);
            }
            if ($postal > 0.005) {
                $this->accountingModel->postEntry('Postal Charges', $paymentDate, 0, $postal, "Postal charges collected in $paymentNumber", 'invoice_payment', $paymentId);
            }
        }

        // 3. Update invoice paid amount & balance — strictly capped at invoice total_amount
        if ($invoiceSettlement > 0.005) {
            $newPaidAmount = round(min((float) ($invoice['total_amount'] ?? 0), (float) ($invoice['paid_amount'] ?? 0) + $invoiceSettlement), 2);
            $this->invoiceModel->update($invoiceId, ['paid_amount' => $newPaidAmount]);
            $this->invoiceModel->updateBalance($invoiceId);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', 'Failed to record payment.');
        }

        if (function_exists('zoho_auto_sync')) {
            if ($paymentId > 0) {
                zoho_auto_sync('customer_payments', $paymentId, 'CREATE');
            }
            if ($invoiceSettlement > 0.005) {
                zoho_auto_sync('invoices', (int) $invoiceId, 'UPDATE');
            }
        }

        if ($excessAdvance > 0.005) {
            $msg = 'Payment recorded: ₹' . number_format($invoiceSettlement, 2)
                . ' applied to invoice and excess ₹' . number_format($excessAdvance, 2)
                . ' saved as Customer Advance.';
        } elseif ($totalAdvApplied > 0.005) {
            $msg = 'Payment recorded successfully (including ₹' . number_format($totalAdvApplied, 2) . ' customer advance applied).';
        } else {
            $msg = 'Payment recorded successfully.';
        }

        return redirect()->to('invoices/view/' . $invoiceId)->with('success', $msg);
    }

    public function print($id)
    {
        $data['invoice'] = $this->invoiceModel->getInvoiceById($id);
        if (!$data['invoice'])
            return 'Invoice not found';

        // Auto-backfill items from Zoho Books if line items are missing but invoice is mapped to Zoho
        if (empty($data['invoice']['items'])) {
            try {
                $invSync = new \App\Services\Zoho\Modules\InvoiceSyncService();
                $pullRes = $invSync->pullSingleInvoiceFromZoho((int) $id);
                if (!empty($pullRes['success'])) {
                    $data['invoice'] = $this->invoiceModel->getInvoiceById($id);
                }
            } catch (\Throwable $e) {
                log_message('error', 'InvoiceController::print on-demand Zoho sync error: ' . $e->getMessage());
            }
        }

        $data['company_name'] = get_setting('app_name', 'RasiDev');
        $data['company_address'] = get_setting('company_address', '');
        $data['company_gstin'] = get_setting('company_gstin', '');
        $data['title'] = 'Invoice ' . $data['invoice']['invoice_number'];

        $ewayBillModel = new \App\Models\EwayBillModel();
        $ewayBill = $ewayBillModel->where('document_type', 'invoice')
            ->where('document_id', (int) $id)
            ->whereNotIn('status', ['cancelled', 'failed'])
            ->orderBy('id', 'DESC')
            ->first();

        $isHtmlFormat = $this->request->getGet('format') === 'html';

        // Default page: show Print Preview with 3 checkboxes (Original for Recipient, Transporter Copy, E-Way Bill)
        if (!$isHtmlFormat && $this->request->getGet('pdf') !== '1') {
            return view('invoices/print_preview', array_merge($data, [
                'hasEwayBill' => !empty($ewayBill),
            ]));
        }

        $incOriginal    = $this->request->getGet('original') !== '0';
        $incTransporter = $this->request->getGet('transporter') !== '0';
        $incEwaybill    = $this->request->getGet('ewaybill') !== '0';

        $sections = [];
        if ($incOriginal) {
            $sections[] = [
                'type' => 'invoice',
                'html' => view('invoices/print', array_merge($data, [
                    'auto_print' => false,
                    'copy_label' => 'ORIGINAL FOR RECIPIENT',
                ])),
            ];
        }
        if ($incTransporter) {
            $sections[] = [
                'type' => 'invoice',
                'html' => view('invoices/print', array_merge($data, [
                    'auto_print' => false,
                    'copy_label' => 'TRANSPORTER COPY',
                ])),
            ];
        }
        if ($incEwaybill && !empty($ewayBill)) {
            $ewbData = EwayBillController::buildPrintData($ewayBill);
            $sections[] = [
                'type' => 'ewaybill',
                'html' => view('eway_bills/print', $ewbData),
            ];
        }

        if (empty($sections)) {
            return $this->response->setStatusCode(400)->setBody('No printable document selected or E-Way Bill not generated.');
        }

        $combinedHtml = count($sections) === 1
            ? $sections[0]['html']
            : $this->combinePrintSections($sections);

        if ($isHtmlFormat) {
            return $this->response->setContentType('text/html')->setBody($combinedHtml);
        }

        try {
            $docType = (count($sections) === 1 && $sections[0]['type'] === 'ewaybill') ? 'eway_bill' : 'invoice';

            $invDatePart = !empty($data['invoice']['invoice_date']) ? '_' . date('Y-m-d', strtotime((string) $data['invoice']['invoice_date'])) : '';
            $filename = 'Invoice_' . $data['invoice']['invoice_number'] . $invDatePart;
            $response = \App\Libraries\PdfRenderer::streamDocument($docType, $combinedHtml, $filename);
            if ($this->request->getGet('download') === '1') {
                $safeName = preg_replace('/[^A-Za-z0-9_.-]/', '_', $filename) . '.pdf';
                $response->setHeader('Content-Disposition', 'attachment; filename="' . $safeName . '"');
            }
            return $response;
        } catch (\Throwable $e) {
            log_message('error', 'Invoice PDF generation error: ' . $e->getMessage());
        }

        return view('invoices/print', $data);
    }

    /**
     * Combine multiple rendered print HTML documents into a single Dompdf-ready HTML document
     * with page breaks between sections and scoped E-Way Bill styles.
     */
    private function combinePrintSections(array $sections): string
    {
        $baseHtml = $sections[0]['html'];
        $headHtml = '';
        if (preg_match('/<head[^>]*>(.*?)<\/head>/is', $baseHtml, $m)) {
            $headHtml = $m[1];
        }

        $extraStyles = '';
        $bodyParts   = [];
        $total       = count($sections);

        foreach ($sections as $idx => $sec) {
            $html = $sec['html'];
            $bodyInner = preg_match('/<body[^>]*>(.*?)<\/body>/is', $html, $bm) ? $bm[1] : $html;

            if ($sec['type'] === 'ewaybill') {
                if (preg_match('/<style[^>]*>(.*?)<\/style>/is', $html, $sm)) {
                    $css = $sm[1];
                    $css = preg_replace('/@page\s*\{[^}]*\}/is', '', $css);
                    $css = preg_replace('/@media\s+print\s*\{.*?\}\s*\}/is', '', $css);
                    $css = preg_replace('/\bbody\s*\{/', '.ewb-embed-scope {', $css);
                    $extraStyles .= '<style>.ewb-embed-scope { padding: 1.6mm 1.6mm 0 1.6mm; } ' . $css . '</style>';
                }
                $bodyInner = '<div class="ewb-embed-scope">' . $bodyInner . '</div>';
            }

            $breakStyle = ($idx < $total - 1) ? ' style="page-break-after: always;"' : '';
            $bodyParts[] = '<div class="combined-print-section"' . $breakStyle . '>' . $bodyInner . '</div>';
        }

        return '<!DOCTYPE html><html lang="en"><head>' . $headHtml . $extraStyles . '</head><body>' . implode("\n", $bodyParts) . '</body></html>';
    }

    public function markAsSent($id)
    {
        $invoice = $this->invoiceModel->find($id);
        if (!$invoice) {
            return redirect()->back()->with('error', 'Invoice not found.');
        }

        if ($invoice['status'] !== 'Draft') {
            return redirect()->back()->with('error', 'Only draft invoices can be marked as sent.');
        }

        $this->invoiceModel->update($id, ['status' => 'Open']);

        if (function_exists('zoho_auto_sync')) {
            zoho_auto_sync('invoices', (int) $id, 'UPDATE');
        }

        return redirect()->back()->with('success', 'Invoice marked as sent and is now open.');
    }

    private function getTrackingTabPendingCounts(): array
    {
        $db = \Config\Database::connect();
        $parcelPending = (int) $db->table('invoices')
            ->groupStart()
                ->where('transport_name !=', 'HAND in Person')
                ->orWhere('transport_name IS NULL', null, false)
            ->groupEnd()
            ->whereIn('delivery_status', ['Pending', 'Booked', 'In Transit'])
            ->countAllResults();

        \App\Models\QuotationModel::ensureTrackingColumns();
        if ($db->tableExists('quotations')) {
            $parcelPending += (int) $db->table('quotations')
                ->where('status', 'Samples Sent to Customer')
                ->groupStart()
                    ->where('transport_name !=', 'HAND in Person')
                    ->orWhere('transport_name IS NULL', null, false)
                ->groupEnd()
                ->whereIn('delivery_status', ['Pending', 'Booked', 'In Transit'])
                ->countAllResults();
        }

        $docPending = (int) $db->table('invoices')
            ->whereIn('doc_status', ['Pending', 'Dispatched', 'Returned'])
            ->countAllResults();

        return [
            'parcel_pending' => $parcelPending,
            'doc_pending'    => $docPending,
        ];
    }

    public function tracking()
    {
        $this->ensureBookedDeliveryStatusEnum();
        $limit = 25;
        $offset = intval($this->request->getGet('offset') ?? 0);

        $customer_id = $this->request->getGet('customer_id');
        $delivery_status = $this->request->getGet('delivery_status');
        if ($delivery_status === null || $delivery_status === '') {
            $delivery_status = 'pending_active';
        }
        $search = $this->request->getGet('search');

        $this->invoiceModel->select('invoices.*, customers.name as customer_name, customers.phone as customer_phone')
            ->join('customers', 'customers.id = invoices.customer_id', 'left');

        // Base Tracking Condition: Exclude "HAND in Person"
        $this->invoiceModel->groupStart()
            ->where('invoices.transport_name !=', 'HAND in Person')
            ->orWhere('invoices.transport_name', null)
            ->groupEnd();

        // Dynamic Filters
        if ($customer_id !== null && $customer_id !== '') {
            $this->invoiceModel->where('invoices.customer_id', $customer_id);
        }
        if ($delivery_status === 'pending_active') {
            $this->invoiceModel->whereIn('invoices.delivery_status', ['Pending', 'Booked', 'In Transit']);
        } elseif ($delivery_status !== 'all') {
            $this->invoiceModel->where('invoices.delivery_status', $delivery_status);
        }
        if ($search !== null && $search !== '') {
            $this->invoiceModel->like('invoices.invoice_number', $search);
        }

        // Get count before limit
        $totalResults = $this->invoiceModel->countAllResults(false);

        $invoices = $this->invoiceModel->orderBy('invoices.invoice_date', 'DESC')
            ->findAll($limit, $offset);

        // Fetch "Samples Sent to Customer" quotations for Parcel Tracking
        \App\Models\QuotationModel::ensureTrackingColumns();
        $db = \Config\Database::connect();
        $qBuilder = $db->table('quotations q')
            ->select('q.*, customers.name as customer_name')
            ->join('customers', 'customers.id = q.customer_id', 'left')
            ->where('q.status', 'Samples Sent to Customer')
            ->groupStart()
                ->where('q.transport_name !=', 'HAND in Person')
                ->orWhere('q.transport_name IS NULL', null, false)
            ->groupEnd();
        if ($customer_id !== null && $customer_id !== '') {
            $qBuilder->where('q.customer_id', $customer_id);
        }
        if ($delivery_status === 'pending_active') {
            $qBuilder->whereIn('q.delivery_status', ['Pending', 'Booked', 'In Transit']);
        } elseif ($delivery_status !== 'all') {
            $qBuilder->where('q.delivery_status', $delivery_status);
        }
        if ($search !== null && $search !== '') {
            $qBuilder->like('q.quotation_number', $search);
        }
        $quotationParcels = $qBuilder->orderBy('q.quotation_date', 'DESC')->limit(100)->get()->getResultArray();

        $data = [
            'title' => 'Invoice Tracking',
            'invoices' => $invoices,
            'quotation_parcels' => $quotationParcels,
            'customers' => $this->customerModel->where('status', 'active')->findAll(),
            'transports' => $this->transportModel->orderBy('transport_name', 'ASC')->findAll(),
            'employees'  => (new \App\Models\EmployeeModel())->groupStart()->where('status !=', 'Inactive')->orWhere('status', null)->groupEnd()->orderBy('first_name', 'ASC')->orderBy('last_name', 'ASC')->findAll(),
            'vehicles'   => (new \App\Models\VehicleModel())->where('status', 'active')->orderBy('vehicle_number', 'ASC')->findAll(),
            'total_count' => $totalResults,
            'tab_counts' => $this->getTrackingTabPendingCounts(),
            'filters' => [
                'customer_id' => $customer_id,
                'delivery_status' => $delivery_status,
                'search' => $search,
            ],
            'limit' => $limit,
            'offset' => $offset,
            'has_more' => ($offset + $limit) < $totalResults
        ];

        if ($this->request->isAJAX()) {
            return view('invoices/tracking_rows', $data);
        }

        return view('invoices/tracking', $data);
    }

    /**
     * Pull e-Way Bill details from Zoho Books for an invoice
     */
    public function pullEwaybill($id)
    {
        try {
            $syncService = new \App\Services\Zoho\Modules\InvoiceSyncService();
            $res = $syncService->pullEwayBillForInvoice((int) $id);

            if ($this->request->isAJAX()) {
                return $this->response->setJSON($res);
            }

            if (!empty($res['success'])) {
                return redirect()->back()->with('success', $res['message'] ?? 'e-Way Bill pulled from Zoho Books.');
            }
            return redirect()->back()->with('error', $res['message'] ?? 'Failed to pull e-Way Bill from Zoho Books.');
        } catch (\Throwable $e) {
            $msg = 'Zoho Pull Error: ' . $e->getMessage();
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => $msg]);
            }
            return redirect()->back()->with('error', $msg);
        }
    }

    /**
     * Shared helper to update a customer's GST and Billing/Shipping address details.
     *
     * @return array{ok:bool, error:?string}
     */
    protected function saveCustomerGstAndAddresses(int $customerId): array
    {
        $customer = $this->customerModel->find($customerId);
        if (!$customer) {
            return ['ok' => false, 'error' => 'Customer not found.'];
        }

        $gstType = trim((string) ($this->request->getPost('gst_type') ?? 'Unregistered'));
        if (!in_array($gstType, ['Regular', 'Composition', 'Unregistered', 'Consumer'], true)) {
            $gstType = 'Unregistered';
        }
        $gstin    = strtoupper(trim((string) ($this->request->getPost('gstin') ?? '')));
        $phone    = trim((string) ($this->request->getPost('phone') ?? ''));
        $whatsapp = trim((string) ($this->request->getPost('whatsapp_number') ?? ''));

        if (in_array($gstType, ['Regular', 'Composition'], true) && $gstin !== '' && strlen($gstin) !== 15) {
            return ['ok' => false, 'error' => 'GSTIN must be 15 characters for Regular / Composition GST type.'];
        }

        $billLine1   = trim((string) ($this->request->getPost('billing_address_line1') ?? ''));
        $billLine2   = trim((string) ($this->request->getPost('billing_address_line2') ?? ''));
        $billCity    = trim((string) ($this->request->getPost('billing_city') ?? ''));
        $billStateId = (int) ($this->request->getPost('billing_state_id') ?? 0);
        $billPincode = trim((string) ($this->request->getPost('billing_pincode') ?? ''));

        if ($billLine1 === '' || $billCity === '' || $billStateId <= 0 || $billPincode === '') {
            return ['ok' => false, 'error' => 'Billing Address Line 1, City, State, and Pincode are required.'];
        }

        $sameAsBilling = !empty($this->request->getPost('same_as_billing'));
        if ($sameAsBilling) {
            $shipLine1   = $billLine1;
            $shipLine2   = $billLine2;
            $shipCity    = $billCity;
            $shipStateId = $billStateId;
            $shipPincode = $billPincode;
        } else {
            $shipLine1   = trim((string) ($this->request->getPost('shipping_address_line1') ?? ''));
            $shipLine2   = trim((string) ($this->request->getPost('shipping_address_line2') ?? ''));
            $shipCity    = trim((string) ($this->request->getPost('shipping_city') ?? ''));
            $shipStateId = (int) ($this->request->getPost('shipping_state_id') ?? 0);
            $shipPincode = trim((string) ($this->request->getPost('shipping_pincode') ?? ''));
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $custUpdate = [
            'gst_type' => $gstType,
            'gstin'    => $gstin !== '' ? $gstin : null,
        ];
        if ($this->request->getPost('phone') !== null) {
            $custUpdate['phone'] = $phone;
        }
        if ($this->request->getPost('whatsapp_number') !== null) {
            $custUpdate['whatsapp_number'] = $whatsapp;
        }
        $this->customerModel->skipValidation(true)->update($customerId, $custUpdate);

        $addressModel = new \App\Models\AddressModel();
        $upsertAddress = function (string $type, array $data) use ($addressModel, $customerId): void {
            $existing = $addressModel->getActiveAddress('customer', $customerId, $type);
            $payload  = [
                'owner_type'    => 'customer',
                'owner_id'      => $customerId,
                'address_type'  => $type,
                'address_line1' => $data['address_line1'],
                'address_line2' => $data['address_line2'] !== '' ? $data['address_line2'] : null,
                'city'          => $data['city'],
                'state_id'      => $data['state_id'],
                'pincode'       => $data['pincode'],
                'country_id'    => (int) ($existing['country_id'] ?? 1) ?: 1,
                'is_active'     => 1,
            ];
            if ($existing) {
                $addressModel->skipValidation(true)->update((int) $existing['id'], $payload);
            } else {
                $addressModel->skipValidation(true)->insert($payload);
            }
        };

        $upsertAddress('billing', [
            'address_line1' => $billLine1,
            'address_line2' => $billLine2,
            'city'          => $billCity,
            'state_id'      => $billStateId,
            'pincode'       => $billPincode,
        ]);

        if ($shipLine1 !== '' && $shipCity !== '' && $shipStateId > 0 && $shipPincode !== '') {
            $upsertAddress('shipping', [
                'address_line1' => $shipLine1,
                'address_line2' => $shipLine2,
                'city'          => $shipCity,
                'state_id'      => $shipStateId,
                'pincode'       => $shipPincode,
            ]);
        }

        $db->transComplete();
        if ($db->transStatus() === false) {
            return ['ok' => false, 'error' => 'Failed to save GST & Address details.'];
        }

        if (function_exists('zoho_auto_sync')) {
            try {
                zoho_auto_sync('customers', $customerId, 'UPDATE');
            } catch (\Throwable $e) {
                log_message('warning', 'Zoho customer sync after GST/Address update failed: ' . $e->getMessage());
            }
        }

        return ['ok' => true, 'error' => null];
    }

    /**
     * Update GST & Address details from Invoice Full View / Split View modal.
     */
    public function updateGstAddress($id)
    {
        $invoice = $this->invoiceModel->find($id);
        if (!$invoice) {
            return redirect()->back()->with('error', 'Invoice not found.');
        }

        $customerId = (int) ($invoice['customer_id'] ?? 0);
        $res = $this->saveCustomerGstAndAddresses($customerId);
        if (!$res['ok']) {
            return redirect()->back()->with('error', $res['error'] ?? 'Could not update GST & Address details.');
        }

        return redirect()->back()->with('success', 'GST & Address details updated successfully.');
    }

    /**
     * AJAX endpoint to update a customer's GST & Address details right from the Invoice Create/Edit form.
     */
    public function quickUpdateCustomerGstAddress($customerId)
    {
        $res = $this->saveCustomerGstAndAddresses((int) $customerId);
        $csrfHash = csrf_hash();
        if (!$res['ok']) {
            return $this->response->setJSON([
                'status'    => 'error',
                'message'   => $res['error'] ?? 'Could not update GST & Address details.',
                'csrf_hash' => $csrfHash,
            ])->setStatusCode(422);
        }

        return $this->response->setJSON([
            'status'    => 'success',
            'message'   => 'GST & Address details updated successfully.',
            'csrf_hash' => $csrfHash,
        ]);
    }

    public function updateWaybill($id)
    {
        $this->ensureBookedDeliveryStatusEnum();
        $invoice = $this->invoiceModel->find($id);
        if (!$invoice) {
            return redirect()->back()->with('error', 'Invoice not found.');
        }

        $tType = trim((string) ($this->request->getPost('transport_type') ?? ''));
        $validationRules = [
            'transport_type' => 'required|in_list[Transport,Customer Pickup,Company Delivery]',
        ];
        if ($tType === 'Transport') {
            $validationRules['waybill_number'] = 'required';
            $validationRules['waybill_date']   = 'required|valid_date';
            $validationRules['waybill_image']  = 'permit_empty|max_size[waybill_image,2048]|is_image[waybill_image]';
        }

        if (!$this->validate($validationRules)) {
            return redirect()->back()->with('error', 'Validation failed: ' . implode(', ', $this->validator->getErrors()));
        }

        $transportData = $this->extractTransportData($invoice);
        $trRemarks     = trim((string) ($this->request->getPost('transport_remarks') ?? '')) ?: null;

        $updateData = [
            'waybill_number'                  => ($tType === 'Transport') ? $this->request->getPost('waybill_number') : null,
            'waybill_date'                    => ($tType === 'Transport') ? $this->request->getPost('waybill_date') : null,
            'booking_mobile'                  => ($tType === 'Transport') ? $transportData['booking_mobile'] : null,
            'receiver_mobile'                 => ($tType === 'Transport') ? $transportData['receiver_mobile'] : null,
            'transport_type'                  => $transportData['transport_type'],
            'transport_paid_type'             => $transportData['transport_paid_type'],
            'transport_cost'                  => $transportData['transport_cost'],
            'transport_gst'                   => $transportData['transport_gst'],
            'transport_delivery_charges'      => $transportData['transport_delivery_charges'],
            'transport_movement_cost'         => $transportData['transport_movement_cost'],
            'transport_movement_person'       => $transportData['transport_movement_person'],
            'transport_movement_vehicle'      => $transportData['transport_movement_vehicle'],
            'transport_door_delivery_charges' => $transportData['transport_door_delivery_charges'],
            'transport_lr_image'              => $transportData['transport_lr_image'],
            'transport_remarks'               => ($tType !== 'Transport') ? $trRemarks : null,
            'delivery_status'                 => 'Booked'
        ];
        if ($transportData['transport_type'] === 'Transport' && !empty($transportData['transport_name'])) {
            $updateData['transport_name'] = $transportData['transport_name'];
        }

        $autoMarkedSent = false;
        if ($invoice['status'] === 'Draft') {
            $updateData['status'] = 'Open';
            $autoMarkedSent = true;
        }

        if ($tType === 'Transport') {
            $img = $this->request->getFile('waybill_image');
            if ($img && $img->isValid() && !$img->hasMoved()) {
                $newName = $img->getRandomName();
                $img->move(ROOTPATH . 'public/uploads/waybills', $newName);
                \App\Libraries\ImageCompressor::compress(ROOTPATH . 'public/uploads/waybills/' . $newName);
                $updateData['waybill_image'] = $newName;
            }
        }

        if ($this->invoiceModel->update($id, $updateData)) {
            $waybill_number = $updateData['waybill_number'];
            $invoice_no = $invoice['invoice_number'];

            $this->syncTransportExpense(
                (int) $id,
                (string) $invoice_no,
                (string) ($updateData['waybill_date'] ?: ($invoice['invoice_date'] ?: date('Y-m-d'))),
                $transportData
            );

            $payLabel = $transportData['transport_paid_type'] ?: ($transportData['transport_type'] ?: 'N/A');
            $histDesc = ($tType === 'Transport')
                ? "Waybill updated: " . $waybill_number . " (Transport: $payLabel)"
                : "Transport updated: " . $tType . " ($payLabel)"
                    . (!empty($transportData['transport_movement_person']) ? " | Person: " . $transportData['transport_movement_person'] : "")
                    . (!empty($transportData['transport_movement_vehicle']) ? " | Vehicle: " . $transportData['transport_movement_vehicle'] : "")
                    . ($trRemarks ? " - " . $trRemarks : "");

            // Log history
            $this->historyModel->insert([
                'invoice_id' => $id,
                'status' => 'Booked',
                'description' => $histDesc,
                'created_by' => session('user_id')
            ]);

            if ($autoMarkedSent) {
                $this->historyModel->insert([
                    'invoice_id' => $id,
                    'status' => 'Open',
                    'description' => "Invoice automatically marked as sent (Open) upon waybill booking",
                    'created_by' => session('user_id')
                ]);
            }

            $successMsg = 'Waybill information updated and expenses recorded successfully.' . ($autoMarkedSent ? ' Invoice was automatically marked as sent.' : '');
            return redirect()->back()->with('success', $successMsg);
        }

        return redirect()->back()->with('error', 'Failed to update waybill information.');
    }

    public function updateDeliveryStatus($id)
    {
        $this->ensureBookedDeliveryStatusEnum();
        $invoice = $this->invoiceModel->find($id);
        if (!$invoice) {
            return redirect()->back()->with('error', 'Invoice not found.');
        }

        $validationRules = [
            'delivery_status' => 'required|in_list[Pending,Booked,In Transit,Delivered,Cancelled]',
            'delivered_date' => 'permit_empty|valid_date'
        ];

        if (!$this->validate($validationRules)) {
            return redirect()->back()->with('error', 'Validation failed: ' . implode(', ', $this->validator->getErrors()));
        }

        $newStatus = $this->request->getPost('delivery_status');
        $deliveredDate = $this->request->getPost('delivered_date');

        $updateData = ['delivery_status' => $newStatus];
        if ($newStatus === 'Delivered' && !empty($deliveredDate)) {
            $updateData['delivered_date'] = $deliveredDate;
        }

        $autoMarkedSent = false;
        if (in_array($newStatus, ['Booked', 'In Transit', 'Delivered']) && $invoice['status'] === 'Draft') {
            $updateData['status'] = 'Open';
            $autoMarkedSent = true;
        }

        if ($this->invoiceModel->update($id, $updateData)) {
            // Log history
            $this->historyModel->insert([
                'invoice_id' => $id,
                'status' => $newStatus,
                'description' => "Status updated to " . $newStatus . ($newStatus === 'Delivered' ? " on " . $deliveredDate : ""),
                'created_by' => session('user_id')
            ]);

            if ($autoMarkedSent) {
                $this->historyModel->insert([
                    'invoice_id' => $id,
                    'status' => 'Open',
                    'description' => "Invoice automatically marked as sent (Open) due to delivery status: " . $newStatus,
                    'created_by' => session('user_id')
                ]);
            }

            $successMsg = 'Delivery status updated successfully.' . ($autoMarkedSent ? ' Invoice was automatically marked as sent.' : '');
            return redirect()->back()->with('success', $successMsg);
        }

        return redirect()->back()->with('error', 'Failed to update delivery status.');
    }

    /**
     * Fetch live consignment status from supported carrier websites (MSS, AKR Express, A1, India Post)
     * and update invoice delivery_status (or doc_status when mode=doc).
     */
    public function syncCarrierStatus($id)
    {
        $this->ensureBookedDeliveryStatusEnum();
        $this->ensureTransportColumns();

        $invoice = $this->invoiceModel->find($id);
        if (!$invoice) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Invoice not found.']);
        }

        $mode          = strtolower(trim((string) ($this->request->getPost('mode') ?? $this->request->getGet('mode') ?? 'parcel')));
        $isDocMode     = ($mode === 'doc');
        $lrNumber      = trim((string) ($isDocMode ? ($invoice['doc_tracking_number'] ?? '') : ($invoice['waybill_number'] ?? '')));
        $transportName = trim((string) ($isDocMode ? ($invoice['doc_courier_name'] ?? '') : ($invoice['transport_name'] ?? '')));
        if ($lrNumber === '') {
            return $this->response->setJSON(['success' => false, 'message' => $isDocMode ? 'No Document tracking number found on this invoice.' : 'No LR / Waybill number found on this invoice.']);
        }

        $trackingUrl = '';
        if ($transportName !== '') {
            $db  = \Config\Database::connect();
            $trRow = $db->table('transports')
                ->select('tracking_url')
                ->where('LOWER(TRIM(transport_name))', strtolower($transportName))
                ->get()
                ->getRowArray();
            $trackingUrl = trim((string) ($trRow['tracking_url'] ?? ''));
        }

        $isMss = \App\Libraries\MssTrackingClient::isMssTransport($transportName, $trackingUrl);
        $isAkr = \App\Libraries\AkrTrackingClient::isAkrTransport($transportName, $trackingUrl);
        $isA1  = \App\Libraries\A1TrackingClient::isA1Transport($transportName, $trackingUrl);
        $isVrl = \App\Libraries\VrlTrackingClient::isVrlTransport($transportName, $trackingUrl);
        $isIp  = \App\Libraries\IndiaPostTrackingClient::isIndiaPost($transportName, $trackingUrl);

        if (!$isMss && !$isAkr && !$isA1 && !$isVrl && !$isIp) {
            return $this->response->setJSON([
                'success'        => false,
                'message'        => 'Automatic backend status fetch is currently enabled for MSS, AKR Express, A1 Speed Parcel, VRL Logistics, and India Post only.',
                'invoice_number' => $invoice['invoice_number'] ?? ('#' . $id),
                'transport_name' => $transportName,
                'lr_number'      => $lrNumber,
                'tracking_url'   => $trackingUrl,
                'csrf_hash'      => csrf_hash(),
            ]);
        }

        $primaryMobile  = '';
        $receiverMobile = '';
        if ($isIp) {
            $res = \App\Libraries\IndiaPostTrackingClient::fetch($lrNumber, $trackingUrl);
            $effectiveUrl = \App\Models\TransportModel::resolveTrackingUrl($transportName, $lrNumber)
                ?: str_replace('{tracking_no}', rawurlencode($lrNumber), \App\Libraries\IndiaPostTrackingClient::DEFAULT_URL);
        } elseif ($isVrl) {
            $res = \App\Libraries\VrlTrackingClient::fetch($lrNumber);
            $effectiveUrl = $trackingUrl ?: \App\Libraries\VrlTrackingClient::TRACK_PAGE;
        } elseif ($isAkr) {
            $res = \App\Libraries\AkrTrackingClient::fetch($lrNumber);
            $effectiveUrl = $trackingUrl ?: \App\Libraries\AkrTrackingClient::TRACK_PAGE;
        } else {
            $bookingMobile  = trim((string) ($invoice['booking_mobile'] ?? ''));
            $receiverMobile = trim((string) ($invoice['receiver_mobile'] ?? ''));
            $companyPhone   = trim((string) get_setting('company_phone', ''));
            $companyMobile  = trim((string) get_setting('company_mobile', ''));
            $customerPhone  = '';

            if (!empty($invoice['customer_id'])) {
                $cust = \Config\Database::connect()->table('customers')
                    ->select('phone')
                    ->where('id', (int) $invoice['customer_id'])
                    ->get()
                    ->getRowArray();
                $customerPhone = trim((string) ($cust['phone'] ?? ''));
            }

            // Try in order: invoice booking_mobile -> company_phone -> company_mobile -> invoice receiver_mobile -> customer phone
            $primaryMobile   = $bookingMobile !== '' ? $bookingMobile : ($companyPhone !== '' ? $companyPhone : $companyMobile);
            $fallbackMobiles = array_values(array_filter([
                $companyPhone,
                $companyMobile,
                $receiverMobile,
                $customerPhone,
            ], static fn($v) => $v !== ''));
            if ($receiverMobile === '') {
                $receiverMobile = $customerPhone;
            }

            if ($isA1) {
                $res = \App\Libraries\A1TrackingClient::fetch($lrNumber, $primaryMobile, $fallbackMobiles);
                $effectiveUrl = $trackingUrl ?: \App\Libraries\A1TrackingClient::TRACK_PAGE;
            } else {
                $res = \App\Libraries\MssTrackingClient::fetch($trackingUrl, $lrNumber, $primaryMobile, $fallbackMobiles);
                $effectiveUrl = $trackingUrl ?: \App\Libraries\MssTrackingClient::DEFAULT_URL;
            }
        }

        try {
            $syncedAt = (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s');
        } catch (\Throwable $e) {
            $syncedAt = date('Y-m-d H:i:s');
        }

        if (empty($res['success'])) {
            // Still record last checked time even if the carrier returned an error
            \Config\Database::connect()->table('invoices')->where('id', (int) $id)->update([
                $isDocMode ? 'doc_last_synced_at' : 'carrier_last_synced_at' => $syncedAt,
            ]);
            return $this->response->setJSON([
                'success'        => false,
                'captcha'        => !empty($res['captcha']),
                'message'        => $res['message'] ?? 'Unable to fetch status from carrier website.',
                'invoice_number' => $invoice['invoice_number'] ?? ('#' . $id),
                'transport_name' => $transportName,
                'lr_number'      => $lrNumber,
                'tracking_url'   => $effectiveUrl,
                'booking_mobile' => $primaryMobile,
                'receiver_mobile'=> $receiverMobile,
                'synced_at'      => $syncedAt,
                'debug_log'      => $res['debug_log'] ?? [],
                'csrf_hash'      => csrf_hash(),
            ]);
        }

        $deliveredDate = $res['delivered_date'] ?? null;

        if ($isDocMode) {
            $newDocStatus = (string) ($res['doc_status'] ?? (($res['delivery_status'] ?? '') === 'Delivered' ? 'Delivered' : 'Dispatched'));
            $docTransitPayload = [
                'carrier'         => $transportName,
                'tracking_number' => $lrNumber,
                'raw_status'      => $res['raw_status'] ?? $newDocStatus,
                'from'            => $res['from'] ?? '',
                'to'              => $res['to'] ?? '',
                'delivery_branch' => $res['delivery_branch'] ?? '',
                'steps'           => $res['steps'] ?? [],
                'timeline'        => $res['timeline'] ?? [],
                'details'         => $res['details'] ?? [],
                'summary'         => $res['summary'] ?? '',
                'synced_at'       => $syncedAt,
            ];
            $updateData   = [
                'doc_status'          => $newDocStatus,
                'doc_received_date'   => ($newDocStatus === 'Delivered') ? ($deliveredDate ?: date('Y-m-d')) : ($invoice['doc_received_date'] ?? null),
                'doc_live_status'     => mb_substr((string) ($res['raw_status'] ?? $newDocStatus), 0, 120),
                'doc_transit_details' => json_encode($docTransitPayload, JSON_UNESCAPED_UNICODE),
                'doc_last_synced_at'  => $syncedAt,
                'updated_at'          => $syncedAt,
            ];
            \Config\Database::connect()->table('invoices')->where('id', (int) $id)->update($updateData);
            \App\Libraries\CarrierTrackingSyncService::recordTransitHistory((int) $id, 'doc', $transportName, $lrNumber, $res['timeline'] ?? []);

            $this->historyModel->insert([
                'invoice_id'  => (int) $id,
                'status'      => $newDocStatus,
                'description' => '[Doc Tracking] ' . (string) ($res['summary'] ?? ($res['raw_status'] ?? $newDocStatus)),
                'created_by'  => session('user_id'),
            ]);

            return $this->response->setJSON([
                'success'         => true,
                'mode'            => 'doc',
                'doc_status'      => $newDocStatus,
                'delivery_status' => $newDocStatus,
                'raw_status'      => $res['raw_status'] ?? $newDocStatus,
                'delivered_date'  => $updateData['doc_received_date'],
                'delivery_branch' => $res['delivery_branch'] ?? '',
                'transit_details' => $docTransitPayload,
                'synced_at'       => $syncedAt,
                'summary'         => $res['summary'] ?? '',
                'message'         => ($res['message'] ?? 'Doc status updated') . " → Updated to {$newDocStatus}",
                'csrf_hash'       => csrf_hash(),
            ]);
        }

        $newStatus      = (string) ($res['delivery_status'] ?? 'In Transit');
        $transitPayload = [
            'carrier'         => $transportName,
            'lr_number'       => $lrNumber,
            'raw_status'      => $res['raw_status'] ?? $newStatus,
            'from'            => $res['from'] ?? '',
            'to'              => $res['to'] ?? '',
            'delivery_branch' => $res['delivery_branch'] ?? '',
            'branch_address'  => $res['branch_address'] ?? '',
            'branch_phone'    => $res['branch_phone'] ?? '',
            'steps'           => $res['steps'] ?? [],
            'timeline'        => $res['timeline'] ?? [],
            'details'         => $res['details'] ?? [],
            'summary'         => $res['summary'] ?? '',
            'synced_at'       => $syncedAt,
        ];

        $updateData = [
            'delivery_status'         => $newStatus,
            'delivered_date'          => ($newStatus === 'Delivered') ? ($deliveredDate ?: date('Y-m-d')) : ($invoice['delivered_date'] ?? null),
            'carrier_live_status'     => mb_substr((string) ($res['raw_status'] ?? $newStatus), 0, 120),
            'carrier_transit_details' => json_encode($transitPayload, JSON_UNESCAPED_UNICODE),
            'carrier_last_synced_at'  => $syncedAt,
            'updated_at'              => $syncedAt,
        ];
        if (in_array($newStatus, ['Booked', 'In Transit', 'Delivered'], true) && ($invoice['status'] ?? '') === 'Draft') {
            $updateData['status'] = 'Open';
        }

        \Config\Database::connect()->table('invoices')->where('id', (int) $id)->update($updateData);
        \App\Libraries\CarrierTrackingSyncService::recordTransitHistory((int) $id, 'parcel', $transportName, $lrNumber, $res['timeline'] ?? []);

        $this->historyModel->insert([
            'invoice_id'  => (int) $id,
            'status'      => $newStatus,
            'description' => (string) ($res['summary'] ?? ('Carrier Live Status: ' . ($res['raw_status'] ?? $newStatus))),
            'created_by'  => session('user_id'),
        ]);

        return $this->response->setJSON([
            'success'         => true,
            'mode'            => 'parcel',
            'delivery_status' => $newStatus,
            'raw_status'      => $res['raw_status'] ?? $newStatus,
            'delivered_date'  => $updateData['delivered_date'],
            'delivery_branch' => $res['delivery_branch'] ?? '',
            'transit_details' => $transitPayload,
            'synced_at'       => $syncedAt,
            'summary'         => $res['summary'] ?? '',
            'message'         => ($res['message'] ?? 'Status updated') . " → Updated to {$newStatus}",
            'csrf_hash'       => csrf_hash(),
        ]);
    }

    /**
     * Sync all active shipments across supported carriers (MSS, AKR Express, A1) on demand.
     * Manual triggers show errors in the modal without creating Calendar Tasks.
     */
    public function syncAllCarriers()
    {
        $res = \App\Libraries\CarrierTrackingSyncService::syncAllActive(null, 30, false);
        $debugLog = [];
        foreach ($res['errors'] ?? [] as $idx => $e) {
            $debugLog[] = sprintf('[%d] %s | %s | LR: %s | %s', $idx + 1, $e['invoice_number'], $e['transport_name'], $e['lr_number'], $e['message']);
            foreach (array_slice($e['debug_log'] ?? [], -2) as $dl) {
                $debugLog[] = '    ' . $dl;
            }
        }
        return $this->response->setJSON([
            'success'   => ($res['failed'] ?? 0) === 0,
            'checked'   => $res['checked'] ?? 0,
            'updated'   => $res['updated'] ?? 0,
            'failed'    => $res['failed'] ?? 0,
            'message'   => sprintf(
                'Checked %d shipment(s): %d updated, %d failed.',
                $res['checked'] ?? 0,
                $res['updated'] ?? 0,
                $res['failed'] ?? 0
            ),
            'debug_log' => $debugLog,
            'csrf_hash' => csrf_hash(),
        ]);
    }

    /**
     * Ensure invoices.delivery_status ENUM includes 'Booked' and repair any rows
     * truncated to '' before the migration ran (e.g. on cPanel deployments).
     */
    private function ensureBookedDeliveryStatusEnum(): void
    {
        $db = \Config\Database::connect();
        $col = $db->query("SHOW COLUMNS FROM `invoices` LIKE 'delivery_status'")->getRowArray();
        if ($col && stripos((string) ($col['Type'] ?? ''), "'Booked'") === false) {
            $db->query("ALTER TABLE `invoices` MODIFY COLUMN `delivery_status` ENUM('Pending','Booked','In Transit','Delivered','Cancelled') NULL DEFAULT 'Pending'");
            $db->query("UPDATE `invoices` SET `delivery_status` = 'Booked' WHERE `delivery_status` = ''");
        }
    }

    public function getHistory($id)
    {
        $history = $this->historyModel->getHistoryByInvoice($id);

        $db = \Config\Database::connect();
        if ($db->tableExists('carrier_transit_history')) {
            $transitRows = $db->table('carrier_transit_history')
                ->where('invoice_id', (int) $id)
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();
            foreach ($transitRows as $tr) {
                $prefix = ($tr['mode'] === 'doc') ? '[Doc Transit]' : '[Carrier Transit]';
                $loc    = !empty($tr['event_location']) ? (' @ ' . $tr['event_location']) : '';
                $tm     = !empty($tr['event_time']) ? (' (' . $tr['event_time'] . ')') : '';
                $history[] = [
                    'status'      => $prefix . ' ' . ($tr['carrier_name'] ?: 'Carrier'),
                    'description' => ($tr['event_title'] ?? '') . $loc . $tm,
                    'user_name'   => $tr['carrier_name'] ?: 'Carrier',
                    'created_at'  => $tr['created_at'] ?: date('Y-m-d H:i:s'),
                ];
            }
        }

        return $this->response->setJSON($history);
    }

    /**
     * Ensure invoices.doc_image exists for Doc Tracking LR image uploads.
     */
    private function ensureDocImageColumn(): void
    {
        $db = \Config\Database::connect();
        if (!$db->fieldExists('doc_image', 'invoices')) {
            $db->query("ALTER TABLE `invoices` ADD COLUMN `doc_image` VARCHAR(255) NULL AFTER `doc_dispatched_date`");
        }
    }

    /**
     * Ensure invoices.doc_status ENUM includes 'Not Needed' and backfill up to INV-001942.
     */
    private function ensureNotNeededDocStatusEnum(): void
    {
        $db = \Config\Database::connect();
        $col = $db->query("SHOW COLUMNS FROM `invoices` LIKE 'doc_status'")->getRowArray();
        if ($col && stripos((string) ($col['Type'] ?? ''), "'Not Needed'") === false) {
            $db->query("ALTER TABLE `invoices` MODIFY COLUMN `doc_status` ENUM('Pending','Dispatched','Delivered','Returned','Not Needed') NULL DEFAULT 'Pending'");
            $rows = $db->table('invoices')->select('id, invoice_number')->get()->getResultArray();
            $ids = [];
            foreach ($rows as $row) {
                if (preg_match('/(\d+)$/', (string) ($row['invoice_number'] ?? ''), $m) && (int) $m[1] <= 1942) {
                    $ids[] = (int) $row['id'];
                }
            }
            foreach (array_chunk($ids, 500) as $chunk) {
                $db->table('invoices')->whereIn('id', $chunk)->update(['doc_status' => 'Not Needed']);
            }
        }
    }

    public function docTracking()
    {
        $this->ensureDocImageColumn();
        $this->ensureNotNeededDocStatusEnum();
        $limit = 25;
        $offset = intval($this->request->getGet('offset') ?? 0);

        $customer_id = $this->request->getGet('customer_id');
        $doc_status = $this->request->getGet('doc_status');
        if ($doc_status === null || $doc_status === '') {
            $doc_status = 'pending_active';
        }
        $search = $this->request->getGet('search');

        $this->invoiceModel->select('invoices.*, customers.name as customer_name, customers.phone as customer_phone')
            ->join('customers', 'customers.id = invoices.customer_id', 'left');

        // Dynamic Filters
        if ($customer_id !== null && $customer_id !== '') {
            $this->invoiceModel->where('invoices.customer_id', $customer_id);
        }
        if ($doc_status === 'pending_active') {
            $this->invoiceModel->whereIn('invoices.doc_status', ['Pending', 'Dispatched', 'Returned']);
        } elseif ($doc_status !== 'all') {
            $this->invoiceModel->where('invoices.doc_status', $doc_status);
        }
        if ($search !== null && $search !== '') {
            $this->invoiceModel->like('invoices.invoice_number', $search);
        }

        // Get count before limit
        $totalResults = $this->invoiceModel->countAllResults(false);

        $invoices = $this->invoiceModel->orderBy('invoices.invoice_date', 'DESC')
            ->findAll($limit, $offset);

        $transportModel = new \App\Models\TransportModel();
        $couriers = $transportModel->where('transport_type', 'Courier Service')
            ->orderBy('transport_name', 'ASC')
            ->findAll();

        $data = [
            'title' => 'Invoice Document Tracking',
            'invoices' => $invoices,
            'customers' => $this->customerModel->where('status', 'active')->findAll(),
            'couriers' => $couriers,
            'employees' => (new \App\Models\EmployeeModel())->groupStart()->where('status !=', 'Inactive')->orWhere('status', null)->groupEnd()->orderBy('first_name', 'ASC')->orderBy('last_name', 'ASC')->findAll(),
            'total_count' => $totalResults,
            'tab_counts' => $this->getTrackingTabPendingCounts(),
            'filters' => [
                'customer_id' => $customer_id,
                'doc_status' => $doc_status,
                'search' => $search,
            ],
            'limit' => $limit,
            'offset' => $offset,
            'has_more' => ($offset + $limit) < $totalResults
        ];

        if ($this->request->isAJAX()) {
            return view('invoices/doc_tracking_rows', $data);
        }

        return view('invoices/doc_tracking', $data);
    }

    public function printDispatch($id)
    {
        $invoice = $this->invoiceModel->getInvoiceById($id);
        if (!$invoice) {
            return redirect()->to('invoices/doc-tracking')->with('error', 'Invoice not found.');
        }

        $ewbModel  = new \App\Models\EwayBillModel();
        $activeEwb = $ewbModel->getActiveByDocument('invoice', (int) $id);

        $companyName = get_setting('company_print_name')
            ?: (get_setting('org_name') ?: get_setting('app_name', 'RasiDev'));
        $companyGstin = get_setting('company_print_gstin') ?: get_setting('company_gstin', '');
        $companyPhone = get_setting('company_print_phone') ?: (get_setting('company_phone') ?: get_setting('company_mobile', ''));
        $companyAddress = get_setting('company_print_address') ?: trim(implode(', ', array_filter([
            get_setting('company_address_1', ''),
            get_setting('company_address_2', ''),
            get_setting('company_city', ''),
            get_setting('company_pincode', ''),
        ])));

        return view('invoices/print_dispatch', [
            'title'           => 'Goods Dispatch Details - ' . $invoice['invoice_number'],
            'invoice'         => $invoice,
            'ewayBill'        => $activeEwb,
            'company_name'    => $companyName,
            'company_gstin'   => $companyGstin,
            'company_phone'   => $companyPhone,
            'company_address' => $companyAddress,
        ]);
    }

    public function updateDocDetails($id)
    {
        $this->ensureDocImageColumn();
        $invoice = $this->invoiceModel->find($id);
        if (!$invoice) {
            return redirect()->back()->with('error', 'Invoice not found.');
        }

        $validationRules = [
            'doc_courier_name' => 'required',
            'doc_tracking_number' => 'required',
            'doc_dispatched_date' => 'required|valid_date',
            'doc_image' => 'permit_empty|max_size[doc_image,4096]|is_image[doc_image]'
        ];

        if (!$this->validate($validationRules)) {
            return redirect()->back()->with('error', 'Validation failed: ' . implode(', ', $this->validator->getErrors()));
        }

        $docCost  = round(max(0.0, (float) ($this->request->getPost('doc_cost') ?? 0)), 2);
        $docGst   = round(max(0.0, (float) ($this->request->getPost('doc_gst') ?? 0)), 2);
        $docGstAmt = ($docGst > 0 && $docCost > 0) ? round($docCost * $docGst / 100, 2) : 0.0;
        $docTotal = round($docCost + $docGstAmt, 2);
        $docMp    = trim((string) ($this->request->getPost('doc_movement_person') ?? ''));
        if ($docMp === 'Others') {
            $docMp = trim((string) ($this->request->getPost('doc_movement_person_other') ?? ''));
        }

        $updateData = [
            'doc_courier_name'    => $this->request->getPost('doc_courier_name'),
            'doc_tracking_number' => $this->request->getPost('doc_tracking_number'),
            'doc_dispatched_date' => $this->request->getPost('doc_dispatched_date'),
            'doc_cost'            => $docCost,
            'doc_gst'             => $docGst,
            'doc_total_cost'      => $docTotal,
            'doc_movement_person' => $docMp !== '' ? $docMp : null,
            'doc_status'          => 'Dispatched'
        ];

        $img = $this->request->getFile('doc_image');
        if ($img && $img->isValid() && !$img->hasMoved()) {
            $uploadDir = ROOTPATH . 'public/uploads/doc_tracking';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $newName = $img->getRandomName();
            $img->move($uploadDir, $newName);
            \App\Libraries\ImageCompressor::compress($uploadDir . '/' . $newName);
            $updateData['doc_image'] = $newName;
        }

        if ($this->invoiceModel->update($id, $updateData)) {
            // Sync Document Courier Cost to Expenses under Transport Cost
            $refKey = 'INV-DOC-' . (int) $id;
            $existingExp = $this->expenseModel
                ->where('reference_number', $refKey)
                ->where('category', 'Transport Cost')
                ->first();
            if ($docTotal > 0) {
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
                $isGstBill = $docGstAmt > 0 ? 1 : 0;
                $cgstAmt   = $isGstBill ? round($docGstAmt / 2, 2) : 0.0;
                $sgstAmt   = $isGstBill ? round($docGstAmt - $cgstAmt, 2) : 0.0;
                $userId    = session()->get('user_id') ? (int) session()->get('user_id') : null;
                $expData   = [
                    'expense_date'     => $updateData['doc_dispatched_date'] ?: date('Y-m-d'),
                    'category_id'      => $catId,
                    'category'         => 'Transport Cost',
                    'vendor_id'        => null,
                    'paid_to'          => (string) $updateData['doc_courier_name'],
                    'is_gst_bill'      => $isGstBill,
                    'is_inter_state'   => 0,
                    'vendor_gstin'     => null,
                    'subtotal'         => $docCost,
                    'tax_percentage'   => $docGst,
                    'tax_amount'       => $docGstAmt,
                    'cgst_amount'      => $cgstAmt,
                    'sgst_amount'      => $sgstAmt,
                    'igst_amount'      => 0.0,
                    'is_gst_inclusive' => 0,
                    'roundoff_amount'  => 0.0,
                    'amount'           => $docTotal,
                    'description'      => 'Doc Courier Cost for Invoice ' . ($invoice['invoice_number'] ?? ('#' . $id)) . ' (' . $updateData['doc_courier_name'] . ' | Tracking: ' . $updateData['doc_tracking_number'] . ')',
                    'payment_mode'     => 'Cash',
                    'bank_account_id'  => null,
                    'reference_number' => $refKey,
                    'updated_by'       => $userId,
                ];
                if ($existingExp) {
                    $this->expenseModel->skipValidation(true)->update((int) $existingExp['id'], $expData);
                } else {
                    $expData['created_by'] = $userId;
                    $this->expenseModel->skipValidation(true)->insert($expData);
                }
            } elseif ($existingExp) {
                $this->expenseModel->delete((int) $existingExp['id']);
            }

            // Log history
            $this->historyModel->insert([
                'invoice_id' => $id,
                'status' => 'Dispatched',
                'description' => "Doc Dispatched via " . $updateData['doc_courier_name'] . " (Tracking: " . $updateData['doc_tracking_number'] . ($docTotal > 0 ? ", Cost: ₹" . number_format($docTotal, 2) : '') . ($docMp !== '' ? ", Person: " . $docMp : '') . ")",
                'created_by' => session('user_id')
            ]);

            return redirect()->back()->with('success', 'Document tracking information updated successfully.');
        }

        return redirect()->back()->with('error', 'Failed to update document tracking information.');
    }

    public function updateDocStatus($id)
    {
        $this->ensureNotNeededDocStatusEnum();
        $invoice = $this->invoiceModel->find($id);
        if (!$invoice) {
            return redirect()->back()->with('error', 'Invoice not found.');
        }

        $validationRules = [
            'doc_status' => 'required|in_list[Pending,Dispatched,Delivered,Returned,Not Needed]',
            'doc_received_date' => 'permit_empty|valid_date'
        ];

        if (!$this->validate($validationRules)) {
            return redirect()->back()->with('error', 'Validation failed: ' . implode(', ', $this->validator->getErrors()));
        }

        $newStatus = $this->request->getPost('doc_status');
        $receivedDate = $this->request->getPost('doc_received_date');

        $updateData = ['doc_status' => $newStatus];
        if ($newStatus === 'Delivered' && !empty($receivedDate)) {
            $updateData['doc_received_date'] = $receivedDate;
        }

        if ($this->invoiceModel->update($id, $updateData)) {
            // Log history
            $this->historyModel->insert([
                'invoice_id' => $id,
                'status' => "Doc $newStatus",
                'description' => "Document status updated to " . $newStatus . ($newStatus === 'Delivered' ? " on " . $receivedDate : ""),
                'created_by' => session('user_id')
            ]);

            return redirect()->back()->with('success', 'Document status updated successfully.');
        }

        return redirect()->back()->with('error', 'Failed to update document status.');
    }

    /**
     * Send Invoice summary to customer via official Meta WhatsApp Cloud API.
     * Note: Does NOT send payment reminders or payment receipts to customers.
     */
    public function sendWhatsAppInvoice($id)
    {
        $notifier = new \App\Libraries\WhatsAppNotifier();
        $overridePhone = trim((string) $this->request->getPost('phone'));
        $res = $notifier->sendInvoiceToCustomer((int) $id, $overridePhone !== '' ? $overridePhone : null);

        if (!empty($res['success'])) {
            $this->historyModel->insert([
                'invoice_id'  => (int) $id,
                'status'      => 'WhatsApp Sent',
                'description' => 'Invoice details sent via Meta WhatsApp API to ' . ($res['to'] ?? 'customer'),
                'created_by'  => session('user_id'),
            ]);
        }

        if ($this->request->isAJAX()) {
            return $this->response->setJSON($res);
        }

        return redirect()->back()->with(!empty($res['success']) ? 'success' : 'error', $res['message'] ?? 'Done');
    }

    /**
     * Send Dispatch / LR Tracking update to customer via official Meta WhatsApp Cloud API.
     */
    public function sendWhatsAppDispatch($id)
    {
        $notifier = new \App\Libraries\WhatsAppNotifier();
        $overridePhone = trim((string) $this->request->getPost('phone'));
        $res = $notifier->sendDispatchUpdateToCustomer((int) $id, $overridePhone !== '' ? $overridePhone : null);

        if (!empty($res['success'])) {
            $this->historyModel->insert([
                'invoice_id'  => (int) $id,
                'status'      => 'Dispatch WA Sent',
                'description' => 'Dispatch/LR tracking update sent via Meta WhatsApp API to ' . ($res['to'] ?? 'customer'),
                'created_by'  => session('user_id'),
            ]);
        }

        if ($this->request->isAJAX()) {
            return $this->response->setJSON($res);
        }

        return redirect()->back()->with(!empty($res['success']) ? 'success' : 'error', $res['message'] ?? 'Done');
    }
}
