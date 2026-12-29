<?php

namespace App\Controllers;

use App\Models\VendorCreditItemModel;
use App\Models\VendorCreditModel;
use App\Models\VendorModel;
use App\Models\BillModel;
use App\Models\ProductModel;
use App\Models\TaxModel;

class VendorCreditController extends BaseController
{
    protected $creditModel;
    protected $creditItemModel;
    protected $vendorModel;
    protected $billModel;

    public function __construct()
    {
        $this->creditModel     = new VendorCreditModel();
        $this->creditItemModel = new VendorCreditItemModel();
        $this->vendorModel     = new VendorModel();
        $this->billModel       = new BillModel();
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
        if (!$db->tableExists('vendor_credits')) {
            return;
        }
        if (!$db->fieldExists('transport_type', 'vendor_credits')) {
            $db->query("ALTER TABLE `vendor_credits` ADD COLUMN `transport_type` VARCHAR(40) NULL DEFAULT NULL AFTER `shipping_charge`");
        }
        if (!$db->fieldExists('transport_paid_type', 'vendor_credits')) {
            $db->query("ALTER TABLE `vendor_credits` ADD COLUMN `transport_paid_type` VARCHAR(40) NULL DEFAULT NULL AFTER `transport_type`");
        }
        if (!$db->fieldExists('transport_name', 'vendor_credits')) {
            $db->query("ALTER TABLE `vendor_credits` ADD COLUMN `transport_name` VARCHAR(150) NULL DEFAULT NULL AFTER `transport_paid_type`");
        }
        if (!$db->fieldExists('transport_cost', 'vendor_credits')) {
            $db->query("ALTER TABLE `vendor_credits` ADD COLUMN `transport_cost` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `transport_name`");
        }
        if (!$db->fieldExists('transport_gst', 'vendor_credits')) {
            $db->query("ALTER TABLE `vendor_credits` ADD COLUMN `transport_gst` DECIMAL(5,2) NOT NULL DEFAULT 0.00 AFTER `transport_cost`");
        }
        if (!$db->fieldExists('transport_delivery_charges', 'vendor_credits')) {
            $db->query("ALTER TABLE `vendor_credits` ADD COLUMN `transport_delivery_charges` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `transport_gst`");
        }
        if (!$db->fieldExists('transport_unloading_cost', 'vendor_credits')) {
            $db->query("ALTER TABLE `vendor_credits` ADD COLUMN `transport_unloading_cost` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `transport_delivery_charges`");
        }
        if (!$db->fieldExists('transport_door_delivery_charges', 'vendor_credits')) {
            $db->query("ALTER TABLE `vendor_credits` ADD COLUMN `transport_door_delivery_charges` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `transport_unloading_cost`");
        }
        if (!$db->fieldExists('transport_lr_image', 'vendor_credits')) {
            $db->query("ALTER TABLE `vendor_credits` ADD COLUMN `transport_lr_image` VARCHAR(255) NULL DEFAULT NULL AFTER `transport_door_delivery_charges`");
        }
    }

    private function getTransportsList(): array
    {
        $db = \Config\Database::connect();
        if (!$db->tableExists('transports')) {
            return [];
        }
        return $db->table('transports')
            ->select('id, transport_name, branch, transport_type')
            ->orderBy('transport_name', 'ASC')
            ->get()
            ->getResultArray();
    }

    private function extractTransportData(?array $existing = null): array
    {
        $tType     = trim((string) ($this->request->getPost('transport_type') ?? ''));
        $tPaidType = trim((string) ($this->request->getPost('transport_paid_type') ?? ''));
        if (!in_array($tPaidType, ['Topay (Company Paid)', 'Paid (Vendor Paid)'], true)) {
            $tPaidType = null;
        }

        $tCost      = max(0.0, (float) ($this->request->getPost('transport_cost') ?? 0));
        $tUnloading = max(0.0, (float) ($this->request->getPost('transport_unloading_cost') ?? 0));
        $data = [
            'transport_type'                  => $tType,
            'transport_paid_type'             => $tPaidType,
            'transport_name'                  => null,
            'transport_cost'                  => round($tCost, 2),
            'transport_gst'                   => 0.00,
            'transport_delivery_charges'      => 0.00,
            'transport_unloading_cost'        => round($tUnloading, 2),
            'transport_door_delivery_charges' => 0.00,
            'transport_lr_image'              => null,
        ];

        if ($tType === 'Transport') {
            $data['transport_name']                  = trim((string) ($this->request->getPost('transport_name') ?? '')) ?: null;
            $data['transport_gst']                   = round(max(0.0, (float) ($this->request->getPost('transport_gst') ?? 0)), 2);
            $data['transport_delivery_charges']      = round(max(0.0, (float) ($this->request->getPost('transport_delivery_charges') ?? 0)), 2);
            $data['transport_door_delivery_charges'] = round(max(0.0, (float) ($this->request->getPost('transport_door_delivery_charges') ?? 0)), 2);
            $data['transport_lr_image']              = $existing['transport_lr_image'] ?? null;

            $lrFile = $this->request->getFile('transport_lr_image');
            if ($lrFile && $lrFile->isValid() && !$lrFile->hasMoved()) {
                $ext = strtolower($lrFile->getExtension());
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && $lrFile->getSizeByUnit('mb') <= 15) {
                    $uploadDir = FCPATH . 'uploads/vendor_credit_transport';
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
                    $data['transport_lr_image'] = 'uploads/vendor_credit_transport/' . $newName;
                }
            }
        }

        return $data;
    }

    private function syncTransportExpense(int $vcId, string $refNo, string $vcDate, array $tr): void
    {
        $tType      = (string) ($tr['transport_type'] ?? '');
        $tPaidType  = (string) ($tr['transport_paid_type'] ?? '');
        $tName      = trim((string) ($tr['transport_name'] ?? ''));
        $tCost      = max(0.0, (float) ($tr['transport_cost'] ?? 0));
        $tGst       = ($tType === 'Transport') ? max(0.0, (float) ($tr['transport_gst'] ?? 0)) : 0.0;
        $tDel       = ($tType === 'Transport') ? max(0.0, (float) ($tr['transport_delivery_charges'] ?? 0)) : 0.0;
        $tUnloading = max(0.0, (float) ($tr['transport_unloading_cost'] ?? 0));
        $tDoorDel   = ($tType === 'Transport') ? max(0.0, (float) ($tr['transport_door_delivery_charges'] ?? 0)) : 0.0;

        $gstAmt   = ($tGst > 0 && $tCost > 0) ? round($tCost * $tGst / 100, 2) : 0.0;
        $subtotal = round($tCost + $tDel + $tUnloading + $tDoorDel, 2);
        $totalAmt = round($subtotal + $gstAmt, 2);

        $refKey       = 'VC-TR-' . $vcId;
        $expenseModel = new \App\Models\ExpenseModel();
        $existing     = $expenseModel
            ->where('reference_number', $refKey)
            ->where('category', 'Transport Cost')
            ->first();

        if ($totalAmt <= 0 || $tPaidType !== 'Topay (Company Paid)') {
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

        $desc = 'Transport Cost for Purchase Return ' . $refNo . ' (' . $tType
            . ($tName !== '' ? ' - ' . $tName : '') . ' | ' . $tPaidType . ')';
        $parts = [];
        if ($tCost > 0) $parts[] = 'Transport: ₹' . number_format($tCost, 2);
        if ($gstAmt > 0) $parts[] = 'GST ' . rtrim(rtrim(number_format($tGst, 2), '0'), '.') . '%: ₹' . number_format($gstAmt, 2);
        if ($tDel > 0) $parts[] = 'Delivery: ₹' . number_format($tDel, 2);
        if ($tUnloading > 0) $parts[] = 'Unloading: ₹' . number_format($tUnloading, 2);
        if ($tDoorDel > 0) $parts[] = 'Door Delivery: ₹' . number_format($tDoorDel, 2);
        if (!empty($parts)) {
            $desc .= ' [' . implode(', ', $parts) . ']';
        }

        $expData = [
            'expense_date'     => $vcDate ?: date('Y-m-d'),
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
            'reference_no' => $this->request->getGet('reference_no'),
            'vendor_id'    => $this->request->getGet('vendor_id'),
            'status'       => $this->request->getGet('status'),
            'date_from'    => $this->request->getGet('date_from'),
            'date_to'      => $this->request->getGet('date_to'),
        ];

        // Aggregate totals for stats cards
        $db = \Config\Database::connect();
        $summaryBuilder = $db->table('vendor_credits vc')
            ->select('
                COUNT(*) as total_count,
                COALESCE(SUM(vc.amount), 0) as total_amount,
                COALESCE(SUM(vc.used_amount), 0) as used_amount,
                COALESCE(SUM(vc.balance), 0) as total_balance,
                COUNT(CASE WHEN vc.status IN (\'Open\', \'Unused\', \'Partial\') AND vc.balance > 0.01 THEN 1 END) as open_count,
                COALESCE(SUM(CASE WHEN vc.status IN (\'Open\', \'Unused\', \'Partial\') AND vc.balance > 0.01 THEN vc.balance ELSE 0 END), 0) as open_balance,
                COUNT(CASE WHEN vc.status IN (\'Closed\', \'Used\') OR vc.balance <= 0.009 THEN 1 END) as closed_count,
                COALESCE(SUM(CASE WHEN vc.status IN (\'Closed\', \'Used\') OR vc.balance <= 0.009 THEN vc.amount ELSE 0 END), 0) as closed_amount
            ', false);

        if (!empty($filters['reference_no'])) {
            $summaryBuilder->like('vc.reference_no', trim($filters['reference_no']));
        }
        if (!empty($filters['vendor_id'])) {
            $summaryBuilder->where('vc.vendor_id', $filters['vendor_id']);
        }
        if (!empty($filters['status'])) {
            if ($filters['status'] === 'Open') {
                $summaryBuilder->whereIn('vc.status', ['Open', 'Unused', 'Partial']);
            } elseif ($filters['status'] === 'Closed') {
                $summaryBuilder->whereIn('vc.status', ['Closed', 'Used']);
            } else {
                $summaryBuilder->where('vc.status', $filters['status']);
            }
        }
        if (!empty($filters['date_from'])) {
            $summaryBuilder->where('vc.credit_note_date >=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $summaryBuilder->where('vc.credit_note_date <=', $filters['date_to']);
        }
        $totals = $summaryBuilder->get()->getRowArray();

        // AJAX infinite scroll
        if ($this->request->isAJAX() && $this->request->getGet('load_more') == 1) {
            $offset = max(0, (int) ($this->request->getGet('offset') ?? 0));
            $limit  = max(1, (int) ($this->request->getGet('limit') ?? 20));
            $filters['offset'] = $offset;
            $filters['limit']  = $limit;

            $moreCredits = $this->creditModel->getCreditsWithVendor($filters);
            return view('vendor_credits/list_rows', ['credits' => $moreCredits]);
        }

        // Initial 50 records
        $filters['offset'] = 0;
        $filters['limit']  = 50;

        $data['credits'] = $this->creditModel->getCreditsWithVendor($filters);
        $data['vendors'] = $this->vendorModel->findAll();
        $data['filters'] = $filters;
        $data['title']   = 'Vendor Credit/Purchase Returns';

        $data['stats'] = [
            'total'         => (int) ($totals['total_count'] ?? 0),
            'total_amount'  => (float) ($totals['total_amount'] ?? 0),
            'used_amount'   => (float) ($totals['used_amount'] ?? 0),
            'total_balance' => (float) ($totals['total_balance'] ?? 0),
            'open_count'    => (int) ($totals['open_count'] ?? 0),
            'open_balance'  => (float) ($totals['open_balance'] ?? 0),
            'closed_count'  => (int) ($totals['closed_count'] ?? 0),
            'closed_amount' => (float) ($totals['closed_amount'] ?? 0),
        ];

        return view('vendor_credits/index', $data);
    }

    public function view($id)
    {
        $credit = $this->creditModel->select('vendor_credits.*, vendors.name as vendor_name, vendors.phone as vendor_phone, vendors.whatsapp_number as vendor_whatsapp, vendors.email as vendor_email, vendors.gstin as vendor_gstin, vendors.gst_type as vendor_gst_type, bills.bill_number, bills.bill_date, bills.total_amount as bill_total_amount, addresses.address_line1 as vendor_address1, addresses.address_line2 as vendor_address2, addresses.city as vendor_city, addresses.pincode as vendor_pincode, addresses.state_id as vendor_state_id, states.name as vendor_state, u.name as created_by_name')
            ->join('vendors', 'vendors.id = vendor_credits.vendor_id', 'left')
            ->join('bills', 'bills.id = vendor_credits.bill_id', 'left')
            ->join('addresses', 'addresses.owner_id = vendors.id AND addresses.owner_type = "vendor" AND addresses.address_type = "billing" AND addresses.is_active = 1', 'left')
            ->join('states', 'states.id = addresses.state_id', 'left')
            ->join('users u', 'u.id = vendor_credits.created_by', 'left')
            ->find($id);

        if (!$credit) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(404)->setBody('Vendor Credit not found.');
            }
            return redirect()->to(site_url('vendor_credits'))->with('error', 'Vendor Credit not found.');
        }

        $credit['items'] = $this->creditItemModel->getItemsByCredit((int) $id);
        if (empty($credit['items'])) {
            try {
                $vcSync = new \App\Services\Zoho\Modules\VendorCreditSyncService();
                $pullRes = $vcSync->pullSingleVendorCreditFromZoho((int) $id);
                if (!empty($pullRes['success'])) {
                    $credit['items'] = $this->creditItemModel->getItemsByCredit((int) $id);
                }
            } catch (\Throwable $e) {
                log_message('error', 'VendorCreditController::view Zoho line items backfill error: ' . $e->getMessage());
            }
        }

        $companyStateId = (int) get_setting('company_state', 33);

        if ($this->request->isAJAX()) {
            return view('vendor_credits/detail_pane', [
                'credit'           => $credit,
                'company_state_id' => $companyStateId,
            ]);
        }

        return view('vendor_credits/view', [
            'credit'           => $credit,
            'title'            => 'Vendor Credit ' . $credit['reference_no'],
            'company_state_id' => $companyStateId,
        ]);
    }

    public function print($id)
    {
        $credit = $this->creditModel->select('vendor_credits.*, vendors.name as vendor_name, vendors.phone as vendor_phone, vendors.whatsapp_number as vendor_whatsapp, vendors.email as vendor_email, vendors.gstin as vendor_gstin, vendors.gst_type as vendor_gst_type, bills.bill_number, addresses.address_line1 as vendor_address1, addresses.address_line2 as vendor_address2, addresses.city as vendor_city, addresses.pincode as vendor_pincode, addresses.state_id as vendor_state_id, states.name as vendor_state')
            ->join('vendors', 'vendors.id = vendor_credits.vendor_id', 'left')
            ->join('bills', 'bills.id = vendor_credits.bill_id', 'left')
            ->join('addresses', 'addresses.owner_id = vendors.id AND addresses.owner_type = "vendor" AND addresses.address_type = "billing" AND addresses.is_active = 1', 'left')
            ->join('states', 'states.id = addresses.state_id', 'left')
            ->find($id);

        if (!$credit) {
            return redirect()->to(site_url('vendor_credits'))->with('error', 'Debit note not found.');
        }

        $credit['items'] = $this->creditItemModel->getItemsByCredit((int) $id);
        if (empty($credit['items'])) {
            try {
                $vcSync = new \App\Services\Zoho\Modules\VendorCreditSyncService();
                $pullRes = $vcSync->pullSingleVendorCreditFromZoho((int) $id);
                if (!empty($pullRes['success'])) {
                    $credit['items'] = $this->creditItemModel->getItemsByCredit((int) $id);
                }
            } catch (\Throwable $e) {
                log_message('error', 'VendorCreditController::print Zoho line items backfill error: ' . $e->getMessage());
            }
        }
        $printData = ['credit' => $credit, 'title' => 'Debit Note ' . $credit['reference_no']];

        if ($this->request->getGet('format') !== 'html') {
            try {
                $html = view('vendor_credits/print', array_merge($printData, ['auto_print' => false]));
                $vcBillPart = !empty($credit['bill_number']) ? '_Bill_' . $credit['bill_number'] : '';
                $vcDatePart = !empty($credit['credit_note_date']) ? '_' . date('Y-m-d', strtotime((string) $credit['credit_note_date'])) : '';
                return \App\Libraries\PdfRenderer::streamDocument('debit_note', $html, 'DebitNote_' . ($credit['reference_no'] ?: $credit['id']) . $vcBillPart . $vcDatePart);
            } catch (\Throwable $e) {
                log_message('error', 'Debit Note PDF generation error: ' . $e->getMessage());
            }
        }

        $printData['auto_print'] = $this->request->getGet('auto_print') !== '0';
        return view('vendor_credits/print', $printData);
    }

    public function syncZoho()
    {
        try {
            $service = new \App\Services\Zoho\Modules\VendorCreditSyncService();
            $res = $service->pullFromZoho(false, false);
            return redirect()->to(site_url('vendor_credits'))->with('success', 'Vendor credits pulled from Zoho Books successfully. Created: ' . ($res['created_count'] ?? 0) . ', Updated: ' . ($res['updated_count'] ?? 0));
        } catch (\Throwable $e) {
            return redirect()->to(site_url('vendor_credits'))->with('error', 'Zoho sync failed: ' . $e->getMessage());
        }
    }

    public function create()
    {
        $vendorId = (int) ($this->request->getGet('vendor_id') ?? 0);
        $billId   = (int) ($this->request->getGet('bill_id') ?? 0);
        if ($billId > 0 && $vendorId <= 0) {
            $billRow = $this->billModel->find($billId);
            if ($billRow) {
                $vendorId = (int) ($billRow['vendor_id'] ?? 0);
            }
        }
        $bills    = $vendorId > 0
            ? $this->billModel->where('vendor_id', $vendorId)->whereNotIn('status', ['Void', 'Draft'])->orderBy('bill_date', 'DESC')->findAll(100)
            : [];

        $productModel = new ProductModel();
        $taxModel     = new TaxModel();

        return view('vendor_credits/form', [
            'title'             => 'New Vendor Credit',
            'credit'            => null,
            'reference_no'      => $this->generateReferenceNo(),
            'vendors'           => $this->vendorModel->orderBy('name', 'ASC')->findAll(),
            'bills'             => $bills,
            'products'          => $productModel->select('products.*, taxes.percentage as tax_percentage')->join('taxes', 'taxes.id = products.tax_id', 'left')->orderBy('products.product_name', 'ASC')->findAll(),
            'taxes'             => $taxModel->orderBy('percentage', 'ASC')->findAll(),
            'transports'        => $this->getTransportsList(),
            'prefill_vendor_id' => $vendorId,
            'prefill_bill_id'   => $billId,
        ]);
    }

    public function store()
    {
        $rules = [
            'vendor_id'        => 'required|integer',
            'credit_note_date' => 'required|valid_date',
            'amount'           => 'required|decimal|greater_than[0]',
            'reference_no'     => 'permit_empty|max_length[100]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $refNo = trim((string) ($this->request->getPost('reference_no') ?? ''));
        if ($refNo === '') {
            $refNo = $this->generateReferenceNo();
        }

        $transportData = $this->extractTransportData(null);
        if (!in_array($transportData['transport_type'], ['Transport', 'Self Pickup', 'Vendor Delivery'], true)) {
            return redirect()->back()->withInput()->with('error', 'Please select a Transport Type.');
        }

        $parsedItems = $this->parsePostedItems($this->request->getPost('items') ?? []);
        $fin         = $this->computeFinancialTotals($parsedItems);
        $amount      = $fin['amount'];
        $billId      = (int) ($this->request->getPost('bill_id') ?? 0);

        $id = (int) $this->creditModel->insert([
            'vendor_id'        => (int) $this->request->getPost('vendor_id'),
            'credit_note_date' => (string) $this->request->getPost('credit_note_date'),
            'bill_id'          => $billId > 0 ? $billId : null,
            'is_inter_state'   => $fin['is_inter_state'],
            'subtotal'         => $fin['subtotal'],
            'discount_amount'  => $fin['discount_amount'],
            'discount_type'    => $fin['discount_type'],
            'shipping_charge'  => $fin['shipping_charge'],
            'roundoff_amount'  => $fin['roundoff_amount'],
            'adjustment_label' => $fin['adjustment_label'],
            'adjustment_amount'=> $fin['adjustment_amount'],
            'cgst_amount'      => $fin['cgst_amount'],
            'sgst_amount'      => $fin['sgst_amount'],
            'igst_amount'      => $fin['igst_amount'],
            'tax_amount'       => $fin['tax_amount'],
            'amount'           => $amount,
            'used_amount'      => 0,
            'balance'          => $amount,
            'reference_no'     => $refNo,
            'notes'            => trim((string) ($this->request->getPost('notes') ?? '')) ?: null,
            'status'           => 'Open',
            'created_by'       => session()->get('user_id') ? (int) session()->get('user_id') : null,
        ] + $transportData, true);

        if ($id > 0 && !empty($parsedItems)) {
            foreach ($parsedItems as $it) {
                $it['vendor_credit_id'] = $id;
                $this->creditItemModel->insert($it);
            }
        }

        if ($id > 0) {
            $this->syncTransportExpense($id, $refNo, (string) $this->request->getPost('credit_note_date'), $transportData);
        }

        if (function_exists('zoho_auto_sync') && $id > 0) {
            zoho_auto_sync('vendor_credits', $id, 'CREATE');
        }

        return redirect()->to(site_url('vendor_credits'))->with('success', 'Vendor Credit ' . $refNo . ' created.');
    }

    public function edit($id)
    {
        $credit = $this->creditModel->find((int) $id);
        if (!$credit) {
            return redirect()->to(site_url('vendor_credits'))->with('error', 'Vendor credit not found.');
        }

        $credit['items'] = $this->creditItemModel->getItemsByCredit((int) $id);
        $bills = $this->billModel
            ->where('vendor_id', (int) $credit['vendor_id'])
            ->whereNotIn('status', ['Void', 'Draft'])
            ->orderBy('bill_date', 'DESC')
            ->findAll(100);

        $productModel = new ProductModel();
        $taxModel     = new TaxModel();

        return view('vendor_credits/form', [
            'title'             => 'Edit Vendor Credit ' . $credit['reference_no'],
            'credit'            => $credit,
            'reference_no'      => $credit['reference_no'],
            'vendors'           => $this->vendorModel->orderBy('name', 'ASC')->findAll(),
            'bills'             => $bills,
            'products'          => $productModel->select('products.*, taxes.percentage as tax_percentage')->join('taxes', 'taxes.id = products.tax_id', 'left')->orderBy('products.product_name', 'ASC')->findAll(),
            'taxes'             => $taxModel->orderBy('percentage', 'ASC')->findAll(),
            'transports'        => $this->getTransportsList(),
            'prefill_vendor_id' => (int) $credit['vendor_id'],
            'prefill_bill_id'   => (int) ($credit['bill_id'] ?? 0),
        ]);
    }

    public function update($id)
    {
        $credit = $this->creditModel->find((int) $id);
        if (!$credit) {
            return redirect()->to(site_url('vendor_credits'))->with('error', 'Vendor credit not found.');
        }

        $rules = [
            'vendor_id'        => 'required|integer',
            'credit_note_date' => 'required|valid_date',
            'amount'           => 'required|decimal|greater_than[0]',
            'reference_no'     => 'required|max_length[100]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $transportData = $this->extractTransportData($credit);
        if (!in_array($transportData['transport_type'], ['Transport', 'Self Pickup', 'Vendor Delivery'], true)) {
            return redirect()->back()->withInput()->with('error', 'Please select a Transport Type.');
        }

        $parsedItems = $this->parsePostedItems($this->request->getPost('items') ?? []);
        $fin         = $this->computeFinancialTotals($parsedItems);
        $amount      = $fin['amount'];
        $usedAmount = (float) ($credit['used_amount'] ?? 0);
        if ($amount < $usedAmount) {
            return redirect()->back()->withInput()->with('error', 'Amount cannot be less than already used amount (₹' . number_format($usedAmount, 2) . ').');
        }

        $balance = max(0.0, $amount - $usedAmount);
        $status  = $balance <= 0.009 ? 'Closed' : ($usedAmount > 0 ? 'Partial' : 'Open');
        $billId  = (int) ($this->request->getPost('bill_id') ?? 0);
        $refNo   = trim((string) $this->request->getPost('reference_no'));

        $this->creditModel->update((int) $id, [
            'vendor_id'        => (int) $this->request->getPost('vendor_id'),
            'credit_note_date' => (string) $this->request->getPost('credit_note_date'),
            'bill_id'          => $billId > 0 ? $billId : null,
            'is_inter_state'   => $fin['is_inter_state'],
            'subtotal'         => $fin['subtotal'],
            'discount_amount'  => $fin['discount_amount'],
            'discount_type'    => $fin['discount_type'],
            'shipping_charge'  => $fin['shipping_charge'],
            'roundoff_amount'  => $fin['roundoff_amount'],
            'adjustment_label' => $fin['adjustment_label'],
            'adjustment_amount'=> $fin['adjustment_amount'],
            'cgst_amount'      => $fin['cgst_amount'],
            'sgst_amount'      => $fin['sgst_amount'],
            'igst_amount'      => $fin['igst_amount'],
            'tax_amount'       => $fin['tax_amount'],
            'amount'           => $amount,
            'balance'          => $balance,
            'reference_no'     => $refNo,
            'notes'            => trim((string) ($this->request->getPost('notes') ?? '')) ?: null,
            'status'           => $status,
            'updated_by'       => session()->get('user_id') ? (int) session()->get('user_id') : null,
        ] + $transportData);

        $this->creditItemModel->where('vendor_credit_id', (int) $id)->delete();
        foreach ($parsedItems as $it) {
            $it['vendor_credit_id'] = (int) $id;
            $this->creditItemModel->insert($it);
        }

        $this->syncTransportExpense((int) $id, $refNo, (string) $this->request->getPost('credit_note_date'), $transportData);

        if (function_exists('zoho_auto_sync')) {
            zoho_auto_sync('vendor_credits', (int) $id, 'UPDATE');
        }

        return redirect()->to(site_url('vendor_credits'))->with('success', 'Vendor Credit updated.');
    }

    public function deleteCheck(int $id)
    {
        $credit = $this->creditModel->find($id);
        if (!$credit) {
            return $this->response->setJSON([
                'can_delete'   => false,
                'message'      => 'Vendor credit not found.',
                'associations' => [],
            ]);
        }

        $associations = [];
        $canDelete = true;

        if ((float) ($credit['used_amount'] ?? 0) > 0) {
            $canDelete = false;
            $associations[] = [
                'label'    => 'Applied to Bills',
                'detail'   => '₹' . number_format((float) $credit['used_amount'], 2) . ' already used',
                'blocking' => true,
            ];
        }

        $refNo = $credit['reference_no'] ?? ('#' . $id);
        $message = $canDelete
            ? "Are you sure you want to delete Vendor Credit {$refNo}? This action cannot be undone."
            : "Vendor Credit {$refNo} cannot be deleted because it has already been applied to a bill.";

        return $this->response->setJSON([
            'can_delete'   => $canDelete,
            'title'        => $canDelete ? "Delete Vendor Credit {$refNo}" : "Cannot Delete Vendor Credit {$refNo}",
            'message'      => $message,
            'associations' => $associations,
        ]);
    }

    public function delete($id)
    {
        $credit = $this->creditModel->find((int) $id);
        if (!$credit) {
            return redirect()->to(site_url('vendor_credits'))->with('error', 'Vendor credit not found.');
        }
        if ((float) ($credit['used_amount'] ?? 0) > 0) {
            return redirect()->back()->with('error', 'Cannot delete a vendor credit that has already been applied to a bill.');
        }

        $this->creditItemModel->where('vendor_credit_id', (int) $id)->delete();
        $this->creditModel->delete((int) $id);
        (new \App\Models\ExpenseModel())
            ->where('reference_number', 'VC-TR-' . (int) $id)
            ->where('category', 'Transport Cost')
            ->delete();
        return redirect()->to(site_url('vendor_credits'))->with('success', 'Vendor credit deleted.');
    }

    private function computeFinancialTotals(array $parsedItems): array
    {
        $isInterState   = (int) ($this->request->getPost('is_inter_state') ?? 0) === 1 ? 1 : 0;
        $discVal        = (float) ($this->request->getPost('discount_amount') ?? 0);
        $discType       = ($this->request->getPost('discount_type') ?? 'Percentage') === 'Fixed' ? 'Fixed' : 'Percentage';
        $shipping       = (float) ($this->request->getPost('shipping_charge') ?? 0);
        $roundoff       = (float) ($this->request->getPost('roundoff_amount') ?? 0);
        $adjLabel       = trim((string) ($this->request->getPost('adjustment_label') ?? '')) ?: 'Adjustment';
        $adjAmount      = (float) ($this->request->getPost('adjustment_amount') ?? 0);

        if (empty($parsedItems)) {
            $amt = (float) ($this->request->getPost('amount') ?? 0);
            return [
                'is_inter_state'    => $isInterState,
                'subtotal'          => $amt,
                'discount_amount'   => $discVal,
                'discount_type'     => $discType,
                'shipping_charge'   => $shipping,
                'roundoff_amount'   => $roundoff,
                'adjustment_label'  => $adjLabel,
                'adjustment_amount' => round($adjAmount, 2),
                'cgst_amount'       => 0.0,
                'sgst_amount'       => 0.0,
                'igst_amount'       => 0.0,
                'tax_amount'        => 0.0,
                'amount'            => round($amt, 2),
            ];
        }

        $subtotal = 0.0;
        foreach ($parsedItems as $it) {
            $subtotal += (float) $it['quantity'] * (float) $it['rate'];
        }

        $discountAmt = $discType === 'Percentage'
            ? round($subtotal * ($discVal / 100), 2)
            : round($discVal, 2);
        $discountRatio = $subtotal > 0 ? max(0.0, ($subtotal - $discountAmt) / $subtotal) : 1.0;

        $taxByRate = [];
        foreach ($parsedItems as $it) {
            $rate = (float) $it['tax_percentage'];
            if ($rate > 0) {
                $rowBase = ((float) $it['quantity'] * (float) $it['rate']) * $discountRatio;
                $key = (string) $rate;
                $taxByRate[$key] = ($taxByRate[$key] ?? 0.0) + ($rowBase * ($rate / 100));
            }
        }

        $cgst = 0.0;
        $sgst = 0.0;
        $igst = 0.0;
        foreach ($taxByRate as $rateTax) {
            if ($isInterState) {
                $igst += round($rateTax, 2);
            } else {
                $half = round($rateTax / 2, 2);
                $cgst += $half;
                $sgst += $half;
            }
        }
        $cgst = round($cgst, 2);
        $sgst = round($sgst, 2);
        $igst = round($igst, 2);
        $totalTax = round($cgst + $sgst + $igst, 2);

        $grandTotal = round(max(0.0, $subtotal - $discountAmt) + $totalTax + $shipping + $roundoff + $adjAmount, 2);

        return [
            'is_inter_state'    => $isInterState,
            'subtotal'          => round($subtotal, 2),
            'discount_amount'   => $discVal,
            'discount_type'     => $discType,
            'shipping_charge'   => round($shipping, 2),
            'roundoff_amount'   => round($roundoff, 2),
            'adjustment_label'  => $adjLabel,
            'adjustment_amount' => round($adjAmount, 2),
            'cgst_amount'     => $cgst,
            'sgst_amount'     => $sgst,
            'igst_amount'     => $igst,
            'tax_amount'      => $totalTax,
            'amount'          => $grandTotal,
        ];
    }

    private function parsePostedItems($rawItems): array
    {
        if (!is_array($rawItems)) {
            return [];
        }
        $rows = [];
        foreach ($rawItems as $it) {
            $desc = trim((string) ($it['description'] ?? ''));
            $pid  = (int) ($it['product_id'] ?? 0);
            $qty  = (float) ($it['quantity'] ?? 0);
            $rate = (float) ($it['rate'] ?? 0);
            $taxPct = (float) ($it['tax_percentage'] ?? 0);

            if ($desc === '' && $pid <= 0 && $rate <= 0) {
                continue;
            }
            if ($desc === '' && $pid > 0) {
                $prod = (new ProductModel())->find($pid);
                $desc = $prod['product_name'] ?? 'Item';
            }

            $base   = $qty * $rate;
            $taxAmt = round($base * ($taxPct / 100), 2);
            $amt    = round($base + $taxAmt, 2);

            $rows[] = [
                'product_id'     => $pid > 0 ? $pid : null,
                'description'    => $desc ?: 'Vendor Credit Item',
                'hsn_code'       => trim((string) ($it['hsn_code'] ?? '')) ?: null,
                'unit'           => trim((string) ($it['unit'] ?? '')) ?: null,
                'quantity'       => $qty > 0 ? $qty : 1,
                'rate'           => $rate,
                'tax_percentage' => $taxPct,
                'tax_amount'     => $taxAmt,
                'amount'         => $amt,
            ];
        }
        return $rows;
    }

    public function vendorBills($vendorId)
    {
        $bills = $this->billModel
            ->select('id, bill_number, bill_date, total_amount, balance')
            ->where('vendor_id', (int) $vendorId)
            ->whereNotIn('status', ['Void', 'Draft'])
            ->orderBy('bill_date', 'DESC')
            ->findAll(100);

        return $this->response->setJSON($bills);
    }

    public function billItems($billId)
    {
        $bill = $this->billModel->find((int) $billId);
        if (!$bill) {
            return $this->response->setJSON(['status' => 'error', 'items' => []]);
        }

        $billItemModel = new \App\Models\BillItemModel();
        $items         = $billItemModel->getItemsByBill((int) $billId);

        return $this->response->setJSON([
            'status' => 'success',
            'bill'   => [
                'id'              => (int) $bill['id'],
                'bill_number'     => $bill['bill_number'] ?? '',
                'discount_amount' => (float) ($bill['discount_amount'] ?? 0),
                'discount_type'   => $bill['discount_type'] ?? 'Fixed',
                'shipping_charge' => (float) ($bill['shipping_charge'] ?? 0),
                'is_inter_state'  => (int) ($bill['is_inter_state'] ?? 0),
            ],
            'items'  => $items,
        ]);
    }

    private function generateReferenceNo(): string
    {
        return $this->creditModel->generateReferenceNumber();
    }
}
