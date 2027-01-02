<?php

namespace App\Controllers;

use App\Models\BillModel;
use App\Models\BillItemModel;
use App\Models\PaymentModel;
use App\Models\VendorModel;
use App\Models\ProductModel;
use App\Models\BankAccountModel;

class BillController extends BaseController
{
    protected $billModel;
    protected $itemModel;
    protected $paymentModel;
    protected $vendorModel;
    protected $productModel;
    protected $bankAccountModel;
    protected $taxModel;
    protected $accountingModel;

    public function __construct()
    {
        $this->billModel = new BillModel();
        $this->itemModel = new BillItemModel();
        $this->paymentModel = new PaymentModel();
        $this->vendorModel = new VendorModel();
        $this->productModel = new ProductModel();
        $this->bankAccountModel = new BankAccountModel();
        $this->taxModel = new \App\Models\TaxModel();
        $this->accountingModel = new \App\Models\AccountingModel();
        $this->ensureBillTransportColumns();
    }

    private function ensureBillTransportColumns(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        $db = \Config\Database::connect();
        if (!$db->tableExists('bills')) {
            return;
        }
        if (!$db->fieldExists('transport_type', 'bills')) {
            $db->query("ALTER TABLE `bills` ADD COLUMN `transport_type` VARCHAR(40) NULL DEFAULT 'Vendor Delivery' AFTER `shipping_charge`");
        }
        if (!$db->fieldExists('transport_paid_type', 'bills')) {
            $db->query("ALTER TABLE `bills` ADD COLUMN `transport_paid_type` VARCHAR(40) NULL DEFAULT NULL AFTER `transport_type`");
        } else {
            $col = $db->query("SHOW COLUMNS FROM `bills` LIKE 'transport_paid_type'")->getRowArray();
            if ($col && str_contains(strtolower((string) ($col['Type'] ?? '')), 'varchar(20)')) {
                $db->query("ALTER TABLE `bills` MODIFY COLUMN `transport_paid_type` VARCHAR(40) NULL DEFAULT NULL");
            }
        }
        if (!$db->fieldExists('transport_name', 'bills')) {
            $db->query("ALTER TABLE `bills` ADD COLUMN `transport_name` VARCHAR(150) NULL DEFAULT NULL AFTER `transport_type`");
        }
        if (!$db->fieldExists('transport_cost', 'bills')) {
            $db->query("ALTER TABLE `bills` ADD COLUMN `transport_cost` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `transport_name`");
        }
        if (!$db->fieldExists('transport_gst', 'bills')) {
            $db->query("ALTER TABLE `bills` ADD COLUMN `transport_gst` DECIMAL(5,2) NOT NULL DEFAULT 0.00 AFTER `transport_cost`");
        }
        if (!$db->fieldExists('transport_delivery_charges', 'bills')) {
            $db->query("ALTER TABLE `bills` ADD COLUMN `transport_delivery_charges` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `transport_gst`");
        }
        if (!$db->fieldExists('transport_unloading_cost', 'bills')) {
            $db->query("ALTER TABLE `bills` ADD COLUMN `transport_unloading_cost` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `transport_delivery_charges`");
        }
        if (!$db->fieldExists('transport_door_delivery_charges', 'bills')) {
            $db->query("ALTER TABLE `bills` ADD COLUMN `transport_door_delivery_charges` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `transport_unloading_cost`");
        }
        if (!$db->fieldExists('transport_lr_image', 'bills')) {
            $db->query("ALTER TABLE `bills` ADD COLUMN `transport_lr_image` VARCHAR(255) NULL DEFAULT NULL AFTER `transport_delivery_charges`");
        }
        if (!$db->fieldExists('transport_delivery_date', 'bills')) {
            $db->query("ALTER TABLE `bills` ADD COLUMN `transport_delivery_date` DATE NULL DEFAULT NULL AFTER `transport_name`");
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

    private function extractTransportData(?array $existingBill = null): array
    {
        $tType     = trim((string) ($this->request->getPost('transport_type') ?? ''));
        $tPaidType = trim((string) ($this->request->getPost('transport_paid_type') ?? ''));
        if (!in_array($tPaidType, ['Topay (Company Paid)', 'Paid (Vendor Paid)'], true)) {
            $tPaidType = null;
        }

        $tCost      = max(0.0, (float) ($this->request->getPost('transport_cost') ?? 0));
        $tUnloading = max(0.0, (float) ($this->request->getPost('transport_unloading_cost') ?? 0));
        $tDelDate   = trim((string) ($this->request->getPost('transport_delivery_date') ?? ''));
        if ($tDelDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tDelDate)) {
            $parsedTs = strtotime($tDelDate);
            $tDelDate = $parsedTs ? date('Y-m-d', $parsedTs) : '';
        }
        $data = [
            'transport_type'                  => $tType,
            'transport_paid_type'             => $tPaidType,
            'transport_name'                  => null,
            'transport_delivery_date'         => $tDelDate !== '' ? $tDelDate : null,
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
            $data['transport_lr_image']              = $existingBill['transport_lr_image'] ?? null;

            $lrFile = $this->request->getFile('transport_lr_image');
            if ($lrFile && $lrFile->isValid() && !$lrFile->hasMoved()) {
                $ext = strtolower($lrFile->getExtension());
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && $lrFile->getSizeByUnit('mb') <= 15) {
                    $uploadDir = FCPATH . 'uploads/bill_transport';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0775, true);
                    }
                    $newName = $lrFile->getRandomName();
                    $lrFile->move($uploadDir, $newName);
                    \App\Libraries\ImageCompressor::compress($uploadDir . '/' . $newName);

                    if (!empty($existingBill['transport_lr_image'])) {
                        $oldPath = FCPATH . ltrim((string) $existingBill['transport_lr_image'], '/');
                        if (is_file($oldPath)) {
                            @unlink($oldPath);
                        }
                    }
                    $data['transport_lr_image'] = 'uploads/bill_transport/' . $newName;
                }
            }
        }

        return $data;
    }

    private function syncBillTransportExpense(int $billId, string $billNumber, string $billDate, array $tr): void
    {
        $tType     = (string) ($tr['transport_type'] ?? 'Vendor Delivery');
        $tPaidType = (string) ($tr['transport_paid_type'] ?? '');
        $tName     = trim((string) ($tr['transport_name'] ?? ''));
        $tCost      = max(0.0, (float) ($tr['transport_cost'] ?? 0));
        $tGst       = ($tType === 'Transport') ? max(0.0, (float) ($tr['transport_gst'] ?? 0)) : 0.0;
        $tDel       = ($tType === 'Transport') ? max(0.0, (float) ($tr['transport_delivery_charges'] ?? 0)) : 0.0;
        $tUnloading = max(0.0, (float) ($tr['transport_unloading_cost'] ?? 0));
        $tDoorDel   = ($tType === 'Transport') ? max(0.0, (float) ($tr['transport_door_delivery_charges'] ?? 0)) : 0.0;

        $gstAmt   = ($tGst > 0 && $tCost > 0) ? round($tCost * $tGst / 100, 2) : 0.0;
        $subtotal = round($tCost + $tDel + $tUnloading + $tDoorDel, 2);
        $totalAmt = round($subtotal + $gstAmt, 2);

        $refKey       = 'BILL-TR-' . $billId;
        $expenseModel = new \App\Models\ExpenseModel();
        $existing     = $expenseModel
            ->where('reference_number', $refKey)
            ->where('category', 'Transport Cost')
            ->first();

        // Only Topay (Company Paid) transport charges are recorded as Expense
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
                'description'   => 'Transport cost, GST, and delivery charges for purchase bills',
                'status'        => 'active',
            ]);
            $catId = (int) $catModel->getInsertID();
        }

        $isGstBill = $gstAmt > 0 ? 1 : 0;
        $cgstAmt   = $isGstBill ? round($gstAmt / 2, 2) : 0.0;
        $sgstAmt   = $isGstBill ? round($gstAmt - $cgstAmt, 2) : 0.0;
        $userId    = session('user_id') ? (int) session('user_id') : null;
        $paidTo    = $tName !== '' ? $tName : $tType;

        $desc = 'Transport Cost for Purchase Bill #' . $billNumber . ' (' . $tType
            . ($tName !== '' ? ' - ' . $tName : '') . ' | ' . $tPaidType . ')';
        if ($tDel > 0 || $gstAmt > 0 || $tUnloading > 0 || $tDoorDel > 0) {
            $parts = [];
            if ($tCost > 0) $parts[] = 'Transport: ₹' . number_format($tCost, 2);
            if ($gstAmt > 0) $parts[] = 'GST ' . rtrim(rtrim(number_format($tGst, 2), '0'), '.') . '%: ₹' . number_format($gstAmt, 2);
            if ($tDel > 0) $parts[] = 'Delivery: ₹' . number_format($tDel, 2);
            if ($tUnloading > 0) $parts[] = 'Unloading: ₹' . number_format($tUnloading, 2);
            if ($tDoorDel > 0) $parts[] = 'Door Delivery: ₹' . number_format($tDoorDel, 2);
            if (!empty($parts)) {
                $desc .= ' [' . implode(', ', $parts) . ']';
            }
        }

        $expenseDate = !empty($tr['transport_delivery_date'])
            ? (string) $tr['transport_delivery_date']
            : ($billDate ?: date('Y-m-d'));

        $expData = [
            'expense_date'     => $expenseDate,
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
            'bill_number' => $this->request->getGet('bill_number'),
            'vendor_id'   => $this->request->getGet('vendor_id'),
            'status'      => $this->request->getGet('status'),
            'category'    => $this->request->getGet('category'),
            'date_from'   => $this->request->getGet('date_from'),
            'date_to'     => $this->request->getGet('date_to'),
        ];

        // Overall aggregate stats across all bills (or filtered by other criteria)
        $summaryBuilder = $this->billModel->select('
            COUNT(*) as total_count,
            COALESCE(SUM(total_amount), 0) as total_amount,
            COALESCE(SUM(paid_amount), 0) as paid_amount,
            COALESCE(SUM(balance), 0) as total_balance,
            COUNT(CASE WHEN (bills.status IN (\'Open\', \'Partially Paid\', \'Overdue\') OR bills.balance > 0.01) AND bills.status != \'Void\' THEN 1 END) as unpaid_count,
            COALESCE(SUM(CASE WHEN (bills.status IN (\'Open\', \'Partially Paid\', \'Overdue\') OR bills.balance > 0.01) AND bills.status != \'Void\' THEN bills.balance ELSE 0 END), 0) as unpaid_amount,
            COUNT(CASE WHEN bills.due_date = CURDATE() AND bills.balance > 0.01 AND bills.status != \'Void\' THEN 1 END) as due_today_count,
            COALESCE(SUM(CASE WHEN bills.due_date = CURDATE() AND bills.balance > 0.01 AND bills.status != \'Void\' THEN bills.balance ELSE 0 END), 0) as due_today_amount,
            COUNT(CASE WHEN bills.due_date >= CURDATE() AND bills.due_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) AND bills.balance > 0.01 AND bills.status != \'Void\' THEN 1 END) as due_30_count,
            COALESCE(SUM(CASE WHEN bills.due_date >= CURDATE() AND bills.due_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) AND bills.balance > 0.01 AND bills.status != \'Void\' THEN bills.balance ELSE 0 END), 0) as due_30_amount,
            COUNT(CASE WHEN (bills.status = \'Overdue\' OR bills.due_date < CURDATE()) AND bills.balance > 0.01 AND bills.status != \'Void\' THEN 1 END) as overdue_count,
            COALESCE(SUM(CASE WHEN (bills.status = \'Overdue\' OR bills.due_date < CURDATE()) AND bills.balance > 0.01 AND bills.status != \'Void\' THEN bills.balance ELSE 0 END), 0) as overdue_amount,
            COUNT(CASE WHEN bills.status = \'Open\' THEN 1 END) as open_count,
            COALESCE(SUM(CASE WHEN bills.status = \'Open\' THEN bills.balance ELSE 0 END), 0) as open_amount,
            COUNT(CASE WHEN bills.status = \'Partially Paid\' THEN 1 END) as partially_paid_count,
            COALESCE(SUM(CASE WHEN bills.status = \'Partially Paid\' THEN bills.balance ELSE 0 END), 0) as partially_paid_amount,
            COUNT(CASE WHEN bills.status = \'Paid\' THEN 1 END) as paid_count,
            COALESCE(SUM(CASE WHEN bills.status = \'Paid\' THEN bills.paid_amount ELSE 0 END), 0) as paid_total
        ', false);
        if (!empty($filters['bill_number'])) {
            $summaryBuilder->groupStart()
                ->like('bills.bill_number', trim($filters['bill_number']))
                ->orLike('bills.reference_number', trim($filters['bill_number']))
                ->groupEnd();
        }
        if (!empty($filters['vendor_id'])) {
            $summaryBuilder->where('vendor_id', $filters['vendor_id']);
        }
        if (!empty($filters['status'])) {
            if ($filters['status'] === 'Unpaid') {
                $summaryBuilder->groupStart()
                    ->whereIn('bills.status', ['Open', 'Partially Paid', 'Overdue'])
                    ->orGroupStart()
                        ->where('bills.balance >', 0.01)
                        ->where('bills.status !=', 'Void')
                    ->groupEnd()
                ->groupEnd();
            } elseif ($filters['status'] === 'DueToday') {
                $summaryBuilder->where('bills.due_date', date('Y-m-d'))
                    ->where('bills.balance >', 0.01)
                    ->where('bills.status !=', 'Void');
            } elseif ($filters['status'] === 'DueWithin30') {
                $summaryBuilder->where('bills.due_date >=', date('Y-m-d'))
                    ->where('bills.due_date <=', date('Y-m-d', strtotime('+30 days')))
                    ->where('bills.balance >', 0.01)
                    ->where('bills.status !=', 'Void');
            } elseif ($filters['status'] === 'Overdue') {
                $summaryBuilder->groupStart()
                    ->where('bills.status', 'Overdue')
                    ->orGroupStart()
                        ->where('bills.due_date <', date('Y-m-d'))
                        ->where('bills.balance >', 0.01)
                        ->where('bills.status !=', 'Void')
                    ->groupEnd()
                ->groupEnd();
            } elseif ($filters['status'] === 'TransportPending') {
                $summaryBuilder->where('bills.status !=', 'Void')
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
                $summaryBuilder->where('bills.status !=', 'Void')
                    ->where('bills.bill_date >=', date('Y-m-d', strtotime('-30 days')))
                    ->groupStart()
                        ->where('bills.bill_copy IS NULL', null, false)
                        ->orWhere('bills.bill_copy', '')
                    ->groupEnd();
            } else {
                $summaryBuilder->where('status', $filters['status']);
            }
        }
        if (!empty($filters['date_from'])) {
            $summaryBuilder->where('bill_date >=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $summaryBuilder->where('bill_date <=', $filters['date_to']);
        }
        $totals = $summaryBuilder->first();

        // If AJAX request asking for more rows (infinite scroll)
        if ($this->request->isAJAX() && $this->request->getGet('load_more') == 1) {
            $offset = max(0, (int) ($this->request->getGet('offset') ?? 0));
            $limit  = max(1, (int) ($this->request->getGet('limit') ?? 20));
            $filters['offset'] = $offset;
            $filters['limit']  = $limit;

            $moreBills = $this->billModel->getBillsWithVendor($filters);
            return view('bills/list_rows', ['bills' => $moreBills]);
        }

        // Default initial load: 50 bills
        $filters['offset'] = 0;
        $filters['limit']  = 50;

        $data['bills'] = $this->billModel->getBillsWithVendor($filters);
        $data['vendors'] = $this->vendorModel->findAll();
        $data['filters'] = $filters;
        $data['title'] = 'Purchase Bills';

        $data['stats'] = [
            'total'                 => (int) ($totals['total_count'] ?? 0),
            'total_amount'          => (float) ($totals['total_amount'] ?? 0),
            'paid_amount'           => (float) ($totals['paid_amount'] ?? 0),
            'balance'               => (float) ($totals['total_balance'] ?? 0),
            'unpaid_amount'         => (float) ($totals['unpaid_amount'] ?? 0),
            'unpaid_count'          => (int) ($totals['unpaid_count'] ?? 0),
            'due_today_amount'      => (float) ($totals['due_today_amount'] ?? 0),
            'due_today_count'       => (int) ($totals['due_today_count'] ?? 0),
            'due_30_amount'         => (float) ($totals['due_30_amount'] ?? 0),
            'due_30_count'          => (int) ($totals['due_30_count'] ?? 0),
            'overdue_amount'        => (float) ($totals['overdue_amount'] ?? 0),
            'overdue_count'         => (int) ($totals['overdue_count'] ?? 0),
            'open_amount'           => (float) ($totals['open_amount'] ?? 0),
            'open_count'            => (int) ($totals['open_count'] ?? 0),
            'partially_paid_amount' => (float) ($totals['partially_paid_amount'] ?? 0),
            'partially_paid_count'  => (int) ($totals['partially_paid_count'] ?? 0),
            'paid_count'            => (int) ($totals['paid_count'] ?? 0),
        ];

        return view('bills/index', $data);
    }

    /**
     * Fetch Purchase Orders for a given vendor (used by bill form dropdown & prefill).
     */
    private function vendorPurchaseOrdersList(int $vendorId): array
    {
        if ($vendorId <= 0) {
            return [];
        }
        $db = \Config\Database::connect();
        if (!$db->tableExists('purchase_orders')) {
            return [];
        }
        return $db->table('purchase_orders')
            ->select('id, purchase_order_number, order_date, total_amount, status, converted_to_bill_id')
            ->where('vendor_id', $vendorId)
            ->whereNotIn('status', ['Void', 'Cancelled'])
            ->orderBy('order_date', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * AJAX endpoint: return Purchase Orders for a vendor as JSON.
     */
    public function getVendorPurchaseOrders($vendorId)
    {
        return $this->response->setJSON([
            'purchase_orders' => $this->vendorPurchaseOrdersList((int) $vendorId),
        ]);
    }

    public function create()
    {
        $data['vendors'] = $this->vendorModel->findAll();
        $data['products'] = $this->productModel->getProductsWithCategory();
        $data['taxes'] = $this->taxModel->where('status', 'Active')->findAll();
        $data['expense_categories'] = (new \App\Models\ExpenseCategoryModel())->where('status', 'active')->orderBy('category_name', 'ASC')->findAll();
        $data['transports'] = $this->getTransportsList();
        $data['title'] = 'Create Purchase Bill';
        $data['bill'] = null;
        $data['is_clone'] = false;

        $poId = (int) ($this->request->getGet('po_id') ?? 0);
        if ($poId > 0) {
            $poModel = new \App\Models\PurchaseOrderModel();
            $po = $poModel->getOrderById($poId);
            if ($po) {
                $data['title'] = 'Convert PO #' . $po['purchase_order_number'] . ' to Bill';
                $data['bill'] = [
                    'vendor_id'        => $po['vendor_id'],
                    'bill_number'      => '',
                    'bill_date'        => date('Y-m-d'),
                    'due_date'         => date('Y-m-d', strtotime('+30 days')),
                    'reference_number' => $po['purchase_order_number'],
                    'is_inter_state'   => $po['is_inter_state'] ?? 0,
                    'discount_amount'  => $po['discount_amount'] ?? 0,
                    'discount_type'    => $po['discount_type'] ?? 'Amount',
                    'shipping_charge'  => $po['shipping_charge'] ?? 0,
                    'roundoff_amount'  => $po['roundoff_amount'] ?? 0,
                    'notes'            => $po['notes'] ?? '',
                    'terms'            => $po['terms'] ?? '',
                    'items'            => $po['items'] ?? [],
                ];
            }
        }

        $preselectedVendorId = (int) ($this->request->getGet('vendor_id') ?? 0);
        $data['preselected_vendor_id'] = $preselectedVendorId;

        $vendorId = (int) ($data['bill']['vendor_id'] ?? old('vendor_id') ?? $preselectedVendorId);
        $data['vendor_pos'] = $this->vendorPurchaseOrdersList($vendorId);

        return view('bills/form', $data);
    }

    public function clone($id)
    {
        $src = $this->billModel->getBillById($id);
        if (!$src) {
            return redirect()->to('bills')->with('error', 'Bill not found.');
        }

        $src['bill_number']      = '';
        $src['reference_number'] = '';
        $src['bill_date']        = date('Y-m-d');
        $src['due_date']         = date('Y-m-d', strtotime('+30 days'));

        return view('bills/form', [
            'vendors'    => $this->vendorModel->findAll(),
            'products'   => $this->productModel->getProductsWithCategory(),
            'taxes'               => $this->taxModel->where('status', 'Active')->findAll(),
            'expense_categories' => (new \App\Models\ExpenseCategoryModel())->where('status', 'active')->orderBy('category_name', 'ASC')->findAll(),
            'transports'         => $this->getTransportsList(),
            'title'      => 'Clone Purchase Bill',
            'bill'       => $src,
            'is_clone'   => true,
            'vendor_pos' => $this->vendorPurchaseOrdersList((int) ($src['vendor_id'] ?? 0)),
        ]);
    }

    public function store()
    {
        $customNumber = trim((string) $this->request->getPost('bill_number'));
        if ($customNumber === '' || $customNumber === 'Auto-Generated') {
            return redirect()->back()->withInput()->with('error', 'Bill Number is required.');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $billNumber = $customNumber;

        $transportData = $this->extractTransportData(null);
        if (!in_array($transportData['transport_type'], ['Transport', 'Self Pickup', 'Vendor Delivery'], true)) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', 'Please select a Transport Type.');
        }

        // Create bill
        $billData = [
            'vendor_id' => $this->request->getPost('vendor_id'),
            'bill_number' => $billNumber,
            'bill_date' => $this->request->getPost('bill_date'),
            'due_date' => $this->request->getPost('due_date'),
            'reference_number' => $this->request->getPost('reference_number'),
            'notes' => $this->request->getPost('notes'),
            'terms' => $this->request->getPost('terms'),
            'discount_amount' => $this->request->getPost('discount_amount') ?? 0,
            'discount_type' => $this->request->getPost('discount_type') ?? 'Amount',
            'shipping_charge' => $this->request->getPost('shipping_charge') ?? 0,
            'roundoff_amount' => $this->request->getPost('roundoff_amount') ?? 0,
            'adjustment_label' => trim((string) ($this->request->getPost('adjustment_label') ?? '')) ?: 'Adjustment',
            'adjustment_amount' => (float) ($this->request->getPost('adjustment_amount') ?? 0),
            'is_inter_state' => $this->request->getPost('is_inter_state') ?? 0,
            'status' => 'Draft',
            'created_by' => session('user_id'),
            'updated_by' => session('user_id'),
        ] + $transportData;

        if (!$this->billModel->insert($billData)) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('errors', $this->billModel->errors());
        }

        $billId = $this->billModel->getInsertID();

        // Get vendor state for GST calculation
        $vendor = $this->vendorModel->select('vendors.*, addresses.state_id')
            ->join('addresses', 'addresses.owner_id = vendors.id AND addresses.owner_type = "vendor" AND addresses.address_type = "billing"', 'left')
            ->find($billData['vendor_id']);

        $vendorStateId = $vendor['state_id'] ?? null;

        // Get company state from settings
        $settingsModel = new \App\Models\SettingModel();
        $companyStateId = $settingsModel->getSetting('company_state') ?? null;

        $isInterState = ($vendorStateId != $companyStateId);

        // Save bill items
        $rawItems = $this->request->getPost('items') ?? [];
        $validItems = [];
        foreach ($rawItems as $item) {
            $hasProduct = !empty($item['product_id']);
            $hasDesc = !empty(trim($item['description'] ?? ''));
            $qty = floatval($item['quantity'] ?? 0);
            if (($hasProduct || $hasDesc) && $qty > 0) {
                $validItems[] = $item;
            }
        }

        if (empty($validItems)) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', 'Please add at least one valid item with quantity and rate.');
        }

        foreach ($validItems as $item) {
            $itemData = [
                'bill_id'              => $billId,
                'product_id'           => !empty($item['product_id']) ? $item['product_id'] : null,
                'expense_category_id' => !empty($item['expense_category_id']) ? (int) $item['expense_category_id'] : null,
                'description'    => $item['description'] ?? '',
                'hsn_code'       => trim((string) ($item['hsn_code'] ?? '')) ?: '5208',
                'quantity'       => floatval($item['quantity']),
                'rate'           => floatval($item['rate']),
                'tax_percentage' => floatval($item['tax_percentage'] ?? 0),
            ];

            // Apply GST rates
            $this->itemModel->applyGSTRates($itemData, $isInterState);
            $this->itemModel->insert($itemData);
        }

        // Calculate GST and totals
        $this->billModel->calculateGST($billId, $vendorStateId, $companyStateId);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', 'Failed to create bill.');
        }

        // Link matching Purchase Order as Billed when reference_number matches a vendor PO
        $refPoNumber = trim((string) ($billData['reference_number'] ?? ''));
        if ($refPoNumber !== '' && $db->tableExists('purchase_orders')) {
            $db->table('purchase_orders')
                ->where('vendor_id', (int) $billData['vendor_id'])
                ->where('purchase_order_number', $refPoNumber)
                ->update(['status' => 'Billed', 'converted_to_bill_id' => $billId]);
        }

        // --- ACCOUNTING LEDGER ---
        $finalBill = $this->billModel->find($billId);
        $billDate = $finalBill['bill_date'];
        $billRef = "Purchase Bill: " . $finalBill['bill_number'];

        // Calculations for Ledger
        $totalDiscount = 0;
        if ($finalBill['discount_type'] == 'Percentage') {
            $totalDiscount = ($finalBill['subtotal'] * $finalBill['discount_amount']) / 100;
        } else {
            $totalDiscount = $finalBill['discount_amount'];
        }

        // 1. Dr Cost of Purchase (Gross Subtotal)
        $this->accountingModel->postEntry('Cost of Purchase', $billDate, $finalBill['subtotal'], 0, $billRef, 'bill', $billId);

        // 2. Dr GST Receivable (Input Tax)
        if ($finalBill['tax_amount'] > 0) {
            $this->accountingModel->postEntry('GST Receivable', $billDate, $finalBill['tax_amount'], 0, "GST on $billRef", 'bill', $billId);
        }

        // 3. Dr Shipping / Other Expense (If any)
        if ($finalBill['shipping_charge'] > 0) {
            $this->accountingModel->postEntry('Cost of Purchase', $billDate, $finalBill['shipping_charge'], 0, "Shipping handling for $billRef", 'bill', $billId);
        }

        // 3b. Custom Adjustment (without taxes) balancing entry
        $adjAmount = (float) ($finalBill['adjustment_amount'] ?? 0);
        $adjLabel  = trim((string) ($finalBill['adjustment_label'] ?? '')) ?: 'Adjustment';
        if ($adjAmount > 0) {
            $this->accountingModel->postEntry('Round Off', $billDate, abs($adjAmount), 0, "$adjLabel on $billRef", 'bill', $billId);
        } elseif ($adjAmount < 0) {
            $this->accountingModel->postEntry('Round Off', $billDate, 0, abs($adjAmount), "$adjLabel on $billRef", 'bill', $billId);
        }

        // 4. Cr Vendor Payment Discount (Income from discount)
        if ($totalDiscount > 0) {
            $this->accountingModel->postEntry('Vendor Payment Discount', $billDate, 0, $totalDiscount, "Discount Received on $billRef", 'bill', $billId);
        }

        // 5. Cr Accounts Payable (Total amount owed)
        $this->accountingModel->postEntry('Accounts Payable', $billDate, 0, $finalBill['total_amount'], $billRef, 'bill', $billId);
        // ------------------------

        $this->syncBillTransportExpense((int) $billId, (string) $billNumber, (string) $billDate, $billData);

        if (function_exists('zoho_auto_sync')) {
            zoho_auto_sync('bills', (int) $billId, 'CREATE');
        }

        return redirect()->to('bills')->with('success', 'Bill created successfully.');
    }

    public function view($id)
    {
        $data['bill'] = $this->billModel->getBillById($id);

        if (!$data['bill']) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(404)->setJSON(['error' => 'Bill not found.']);
            }
            return redirect()->to('bills')->with('error', 'Bill not found.');
        }

        $data['title'] = 'Bill #' . $data['bill']['bill_number'];
        $data['transports'] = $this->getTransportsList();

        // AJAX request for side panel view
        if ($this->request->isAJAX() || $this->request->getGet('ajax') == 1) {
            return view('bills/detail_pane', $data);
        }

        $data['is_single'] = ($this->request->getGet('mode') === 'single');

        return view('bills/view', $data);
    }

    public function updateTransport($id)
    {
        $bill = $this->billModel->find($id);
        if (!$bill) {
            return redirect()->to('bills')->with('error', 'Bill not found.');
        }

        $tType = trim((string) ($this->request->getPost('transport_type') ?? ''));
        if (!in_array($tType, ['Transport', 'Self Pickup', 'Vendor Delivery'], true)) {
            return redirect()->back()->with('error', 'Please select a valid Transport Type.');
        }

        $transportData = $this->extractTransportData($bill);
        $this->billModel->update($id, $transportData);

        $this->syncBillTransportExpense(
            (int) $id,
            (string) ($bill['bill_number'] ?? ('#' . $id)),
            (string) ($bill['bill_date'] ?? date('Y-m-d')),
            $transportData
        );

        return redirect()->back()->with('success', 'Transport & delivery details updated successfully.');
    }

    public function edit($id)
    {
        $data['bill'] = $this->billModel->getBillById($id);

        if (!$data['bill']) {
            return redirect()->to('bills')->with('error', 'Bill not found.');
        }

        $data['vendors'] = $this->vendorModel->findAll();
        $data['products'] = $this->productModel->getProductsWithCategory();
        $data['taxes'] = $this->taxModel->where('status', 'Active')->findAll();
        $data['expense_categories'] = (new \App\Models\ExpenseCategoryModel())->where('status', 'active')->orderBy('category_name', 'ASC')->findAll();
        $data['transports'] = $this->getTransportsList();
        $data['title'] = 'Edit Bill #' . $data['bill']['bill_number'];
        $data['vendor_pos'] = $this->vendorPurchaseOrdersList((int) ($data['bill']['vendor_id'] ?? 0));

        return view('bills/form', $data);
    }

    public function update($id)
    {
        $bill = $this->billModel->find($id);
        if (!$bill) {
            return redirect()->to('bills')->with('error', 'Bill not found.');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $transportData = $this->extractTransportData($bill);
        if (!in_array($transportData['transport_type'], ['Transport', 'Self Pickup', 'Vendor Delivery'], true)) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', 'Please select a Transport Type.');
        }

        // Update bill
        $billData = [
            'vendor_id' => $this->request->getPost('vendor_id'),
            'bill_number' => trim((string) $this->request->getPost('bill_number')) ?: $bill['bill_number'],
            'bill_date' => $this->request->getPost('bill_date'),
            'due_date' => $this->request->getPost('due_date'),
            'reference_number' => $this->request->getPost('reference_number'),
            'notes' => $this->request->getPost('notes'),
            'terms' => $this->request->getPost('terms'),
            'discount_amount' => $this->request->getPost('discount_amount') ?? 0,
            'discount_type' => $this->request->getPost('discount_type') ?? 'Amount',
            'shipping_charge' => $this->request->getPost('shipping_charge') ?? 0,
            'roundoff_amount' => $this->request->getPost('roundoff_amount') ?? 0,
            'adjustment_label' => trim((string) ($this->request->getPost('adjustment_label') ?? '')) ?: 'Adjustment',
            'adjustment_amount' => (float) ($this->request->getPost('adjustment_amount') ?? 0),
            'is_inter_state' => $this->request->getPost('is_inter_state') ?? 0,
            'updated_by' => session('user_id'),
        ] + $transportData;

        if (!$this->billModel->update($id, $billData)) {
            log_message('error', 'Bill update failed: ' . json_encode($this->billModel->errors()));
            return redirect()->back()->withInput()->with('errors', $this->billModel->errors());
        }

        // Delete existing items and re-add
        $this->itemModel->where('bill_id', $id)->delete();

        // Get vendor state
        $vendor = $this->vendorModel->select('vendors.*, addresses.state_id')
            ->join('addresses', 'addresses.owner_id = vendors.id AND addresses.owner_type = "vendor" AND addresses.address_type = "billing"', 'left')
            ->find($billData['vendor_id']);

        $vendorStateId = $vendor['state_id'] ?? null;
        $settingsModel = new \App\Models\SettingModel();
        $companyStateId = $settingsModel->getSetting('company_state') ?? null;
        $isInterState = ($vendorStateId != $companyStateId);

        // Re-save items
        $rawItems = $this->request->getPost('items') ?? [];
        $validItems = [];
        foreach ($rawItems as $item) {
            $hasProduct = !empty($item['product_id']);
            $hasDesc = !empty(trim($item['description'] ?? ''));
            $qty = floatval($item['quantity'] ?? 0);
            if (($hasProduct || $hasDesc) && $qty > 0) {
                $validItems[] = $item;
            }
        }

        if (empty($validItems)) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', 'Please add at least one valid item with quantity and rate.');
        }

        foreach ($validItems as $item) {
            $itemData = [
                'bill_id'              => $id,
                'product_id'           => !empty($item['product_id']) ? $item['product_id'] : null,
                'expense_category_id' => !empty($item['expense_category_id']) ? (int) $item['expense_category_id'] : null,
                'description'    => $item['description'] ?? '',
                'hsn_code'       => trim((string) ($item['hsn_code'] ?? '')) ?: '5208',
                'quantity'       => floatval($item['quantity']),
                'rate'           => floatval($item['rate']),
                'tax_percentage' => floatval($item['tax_percentage'] ?? 0),
            ];

            $this->itemModel->applyGSTRates($itemData, $isInterState);
            $this->itemModel->insert($itemData);
        }

        // Recalculate GST and refresh balance/status (important when editing Paid/Partially Paid bills)
        $this->billModel->calculateGST($id, $vendorStateId, $companyStateId);
        $this->billModel->updateBalance($id);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', 'Failed to update bill.');
        }

        $this->syncBillTransportExpense((int) $id, (string) $billData['bill_number'], (string) $billData['bill_date'], $billData);

        if (function_exists('zoho_auto_sync')) {
            zoho_auto_sync('bills', (int) $id, 'UPDATE');
        }

        return redirect()->to('bills/view/' . $id)->with('success', 'Bill updated successfully.');
    }

    public function delete($id)
    {
        $bill = $this->billModel->find($id);
        if (!$bill) {
            return redirect()->to('bills')->with('error', 'Bill not found.');
        }

        // Void bill instead of deleting
        $this->billModel->update($id, [
            'status' => 'Void',
            'updated_by' => session('user_id')
        ]);

        // Remove linked Transport Cost expense when bill is voided
        (new \App\Models\ExpenseModel())
            ->where('reference_number', 'BILL-TR-' . (int) $id)
            ->where('category', 'Transport Cost')
            ->delete();

        if (function_exists('zoho_auto_sync')) {
            zoho_auto_sync('bills', (int) $id, 'VOID');
        }

        return redirect()->to('bills')->with('success', 'Bill voided successfully.');
    }

    /**
     * Permanently delete a bill from the ERP and Zoho Books (if synced).
     */
    public function destroy(int $id)
    {
        $bill = $this->billModel->find($id);
        if (!$bill) {
            return redirect()->to('bills')->with('error', 'Bill not found.');
        }

        $db = \Config\Database::connect();
        $hasDirectPay = $this->paymentModel->where('bill_id', $id)->countAllResults() > 0;
        $hasAllocPay  = $db->table('payment_allocations')->where('bill_id', $id)->countAllResults() > 0;
        if ($hasDirectPay || $hasAllocPay || (float) ($bill['paid_amount'] ?? 0) > 0.005) {
            return redirect()->back()->with('error', "Cannot delete Bill #{$bill['bill_number']} because payments are applied. Please delete the payment(s) first.");
        }

        $zohoMsg = '';
        if (function_exists('zoho_auto_sync')) {
            $zohoRes = zoho_auto_sync('bills', $id, 'DELETE');
            if (is_array($zohoRes) && empty($zohoRes['success'])) {
                return redirect()->back()->with('error', 'Zoho delete failed: ' . ($zohoRes['message'] ?? 'Unknown error'));
            }
            if (!empty($zohoRes['message'])) {
                $zohoMsg = ' (' . $zohoRes['message'] . ')';
            }
        }

        $db->transStart();
        $this->itemModel->where('bill_id', $id)->delete();
        $db->table('ledger_entries')->where('reference_type', 'bill')->where('reference_id', $id)->delete();
        $db->table('zoho_sync_mapping')->where('module', 'bills')->where('local_record_id', $id)->delete();
        $this->billModel->delete($id);
        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->with('error', 'Failed to delete bill.');
        }

        return redirect()->to('bills')->with('success', "Bill #{$bill['bill_number']} deleted successfully{$zohoMsg}.");
    }

    /**
     * Check associated records before deleting a bill.
     */
    public function deleteCheck(int $id)
    {
        $bill = $this->billModel->find($id);
        if (!$bill) {
            return $this->response->setStatusCode(404)->setJSON(['can_delete' => false, 'message' => 'Bill not found.', 'associations' => []]);
        }

        $db = \Config\Database::connect();
        $associations = [];
        $canDelete = true;

        $directPays = $db->table('payments')->where('bill_id', $id)->get()->getResultArray();
        $allocPays  = $db->table('payment_allocations pa')
            ->select('p.payment_number')
            ->join('payments p', 'p.id = pa.payment_id', 'inner')
            ->where('pa.bill_id', $id)
            ->get()->getResultArray();
        $allPayNums = array_unique(array_filter(array_merge(
            array_column($directPays, 'payment_number'),
            array_column($allocPays, 'payment_number')
        )));

        if (!empty($directPays) || !empty($allocPays) || (float) ($bill['paid_amount'] ?? 0) > 0.005) {
            $canDelete = false;
            $associations[] = [
                'label'    => 'Vendor Payments (' . max(count($allPayNums), 1) . ')',
                'detail'   => !empty($allPayNums) ? 'Payments: ' . implode(', ', $allPayNums) . ' — delete payment(s) first.' : 'Paid amount ₹' . number_format((float) $bill['paid_amount'], 2) . ' — delete payment(s) first.',
                'blocking' => true,
            ];
        }

        $credits = $db->table('vendor_credits')->where('bill_id', $id)->get()->getResultArray();
        if (!empty($credits)) {
            $canDelete = false;
            $associations[] = [
                'label'    => 'Vendor Credits / Purchase Returns (' . count($credits) . ')',
                'detail'   => 'Linked purchase returns exist — delete or unlink them first.',
                'blocking' => true,
            ];
        }

        $zohoMap = $db->table('zoho_sync_mapping')->where('module', 'bills')->where('local_record_id', $id)->get()->getRowArray();
        if ($zohoMap && !empty($zohoMap['zoho_record_id'])) {
            $associations[] = [
                'label'    => 'Zoho Books',
                'detail'   => 'Synced (ID: ' . $zohoMap['zoho_record_id'] . ') — will also be deleted from Zoho Books.',
                'blocking' => false,
            ];
        }

        return $this->response->setJSON([
            'can_delete'   => $canDelete,
            'title'        => 'Delete Bill #' . $bill['bill_number'],
            'message'      => $canDelete
                ? 'Are you sure you want to permanently delete this purchase bill and its accounting entries?'
                : 'This bill cannot be deleted until the blocking associations below are removed:',
            'associations' => $associations,
        ]);
    }

    public function markAsOpen($id)
    {
        $bill = $this->billModel->find($id);
        if (!$bill) {
            return redirect()->to('bills')->with('error', 'Bill not found.');
        }

        if ($bill['status'] !== 'Draft') {
            return redirect()->to('bills/view/' . $id)->with('error', 'Only Draft bills can be marked as Open.');
        }

        $this->billModel->update($id, [
            'status' => 'Open',
            'updated_by' => session('user_id')
        ]);

        if (function_exists('zoho_auto_sync')) {
            zoho_auto_sync('bills', (int) $id, 'UPDATE');
        }

        return redirect()->to('bills/view/' . $id)->with('success', 'Bill marked as Open successfully.');
    }

    public function recordPayment($billId)
    {
        $data['bill'] = $this->billModel->getBillById($billId);

        if (!$data['bill']) {
            return redirect()->to('bills')->with('error', 'Bill not found.');
        }

        // Ensure paid_amount & pending balance are strictly up to date before rendering payment form
        $db = \Config\Database::connect();
        $directPay = (float) ($db->table('payments')
            ->select('COALESCE(SUM(amount + COALESCE(discount_amount,0) + COALESCE(mahimai_amount,0) + COALESCE(postal_charges,0)), 0) as total', false)
            ->where('bill_id', (int) $billId)
            ->get()->getRow()->total ?? 0);
        $allocPay = $db->tableExists('payment_allocations')
            ? (float) ($db->table('payment_allocations')
                ->select('COALESCE(SUM(amount), 0) as total', false)
                ->where('bill_id', (int) $billId)
                ->get()->getRow()->total ?? 0)
            : 0.0;
        $totalAmt      = round((float) ($data['bill']['total_amount'] ?? 0), 2);
        $storedPaid    = round((float) ($data['bill']['paid_amount'] ?? 0), 2);
        $effectivePaid = round(max($storedPaid, $directPay + $allocPay), 2);
        $pendingAmt    = round(max(0.0, $totalAmt - $effectivePaid), 2);

        if (abs($effectivePaid - $storedPaid) > 0.01 || abs($pendingAmt - (float) ($data['bill']['balance'] ?? 0)) > 0.01) {
            $this->billModel->update((int) $billId, [
                'paid_amount' => $effectivePaid,
                'balance'     => $pendingAmt,
            ]);
            $data['bill']['paid_amount'] = $effectivePaid;
            $data['bill']['balance']     = $pendingAmt;
        }
        $data['pending_amount'] = $pendingAmt;

        $vendorId = (int) ($data['bill']['vendor_id'] ?? 0);
        $data['available_advances'] = $this->paymentModel
            ->where('vendor_id', $vendorId)
            ->where('payment_type', 'supplier_advance')
            ->where('unapplied_amount >', 0.005)
            ->orderBy('payment_date', 'ASC')
            ->findAll();

        $vcModel = new \App\Models\VendorCreditModel();
        $data['available_credits'] = $vcModel
            ->where('vendor_id', $vendorId)
            ->where('balance >', 0.005)
            ->whereNotIn('status', ['Void', 'Draft', 'Closed', 'Used'])
            ->orderBy('credit_note_date', 'ASC')
            ->findAll();

        $data['bank_accounts'] = $this->bankAccountModel->findAll();
        $data['title'] = 'Record Payment - Bill #' . $data['bill']['bill_number'];

        return view('bills/payment_form', $data);
    }

    public function storePayment($billId)
    {
        $bill = $this->billModel->find($billId);
        if (!$bill) {
            return redirect()->to('bills')->with('error', 'Bill not found.');
        }

        $grossSettlement = round((float) $this->request->getPost('gross_settlement'), 2);
        $amount          = round(max(0.0, (float) $this->request->getPost('amount')), 2);
        $discount        = round(max(0.0, (float) ($this->request->getPost('discount_amount') ?? 0)), 2);
        $mahimai         = round(max(0.0, (float) ($this->request->getPost('mahimai_amount') ?? 0)), 2);
        $postal          = round(max(0.0, (float) ($this->request->getPost('postal_charges') ?? 0)), 2);
        $bankAccountId   = $this->request->getPost('bank_account_id');
        $rawAdvances     = $this->request->getPost('apply_advances') ?? [];
        $rawCredits      = $this->request->getPost('apply_credits') ?? [];

        if ($amount > 0.005 && empty($bankAccountId)) {
            return redirect()->back()->withInput()->with('error', 'Bank account is mandatory when paying cash/bank amount.');
        }

        if ($grossSettlement <= 0) {
            return redirect()->back()->withInput()->with('error', 'Gross settlement must be greater than 0.');
        }

        $pendingBalance = round(max(0.0, (float) ($bill['total_amount'] ?? 0) - (float) ($bill['paid_amount'] ?? 0)), 2);
        if ($grossSettlement > $pendingBalance + 0.01) {
            return redirect()->back()->withInput()->with('error', 'Gross settlement cannot exceed pending bill balance (₹' . number_format($pendingBalance, 2) . ').');
        }

        $appliedAdvances = [];
        $totalAdvApplied = 0.0;
        foreach ($rawAdvances as $advId => $val) {
            $amt = round(max(0.0, (float) $val), 2);
            if ($amt <= 0) continue;
            $advRow = $this->paymentModel->find((int) $advId);
            if (!$advRow || (int) $advRow['vendor_id'] !== (int) $bill['vendor_id'] || ($advRow['payment_type'] ?? '') !== 'supplier_advance') {
                return redirect()->back()->withInput()->with('error', 'Invalid advance selected.');
            }
            if ($amt > (float) $advRow['unapplied_amount'] + 0.01) {
                return redirect()->back()->withInput()->with('error', "Applied advance exceeds available balance on #{$advRow['payment_number']}.");
            }
            $appliedAdvances[] = ['row' => $advRow, 'amount' => $amt];
            $totalAdvApplied = round($totalAdvApplied + $amt, 2);
        }

        $vcModel = new \App\Models\VendorCreditModel();
        $appliedCredits = [];
        $totalCredApplied = 0.0;
        foreach ($rawCredits as $credId => $val) {
            $amt = round(max(0.0, (float) $val), 2);
            if ($amt <= 0) continue;
            $credRow = $vcModel->find((int) $credId);
            if (!$credRow || (int) $credRow['vendor_id'] !== (int) $bill['vendor_id']) {
                return redirect()->back()->withInput()->with('error', 'Invalid vendor credit selected.');
            }
            if ($amt > (float) $credRow['balance'] + 0.01) {
                return redirect()->back()->withInput()->with('error', 'Applied vendor credit exceeds available credit balance.');
            }
            $appliedCredits[] = ['row' => $credRow, 'amount' => $amt];
            $totalCredApplied = round($totalCredApplied + $amt, 2);
        }

        $db = \Config\Database::connect();
        $db->transStart();

        // 1. Apply existing Supplier Advances
        foreach ($appliedAdvances as $aa) {
            $adv = $aa['row'];
            $amt = $aa['amount'];
            $newUnapplied = round(max(0.0, (float) $adv['unapplied_amount'] - $amt), 2);
            $this->paymentModel->update((int) $adv['id'], ['unapplied_amount' => $newUnapplied]);
            $db->table('payment_allocations')->insert([
                'payment_id'      => (int) $adv['id'],
                'bill_id'         => (int) $billId,
                'amount'          => $amt,
                'discount_amount' => 0.00,
            ]);
        }

        // 2. Apply unused Vendor Credits
        foreach ($appliedCredits as $ac) {
            $cred = $ac['row'];
            $amt  = $ac['amount'];
            $newUsed = round((float) ($cred['used_amount'] ?? 0) + $amt, 2);
            $newBal  = round(max(0.0, (float) $cred['balance'] - $amt), 2);
            $vcModel->update((int) $cred['id'], [
                'used_amount' => $newUsed,
                'balance'     => $newBal,
                'status'      => $newBal <= 0.005 ? 'Closed' : 'Partial',
            ]);
        }

        $paymentId     = 0;
        $paymentNumber = '';
        // 3. Create new payment voucher if cash/bank or deductions are present
        if ($amount > 0.005 || $discount > 0.005 || $mahimai > 0.005 || $postal > 0.005) {
            $paymentNumber = $this->paymentModel->generatePaymentNumber();
            $paymentData = [
                'bill_id'             => $billId,
                'vendor_id'           => $bill['vendor_id'],
                'payment_number'      => $paymentNumber,
                'payment_date'        => $this->request->getPost('payment_date'),
                'payment_mode'        => $this->request->getPost('payment_mode'),
                'amount'              => $amount,
                'discount_amount'     => $discount,
                'mahimai_amount'      => $mahimai,
                'postal_charges'      => $postal,
                'reference_number'    => $this->request->getPost('reference_number'),
                'bank_account_id'     => $bankAccountId ?: null,
                'bank_transaction_id' => $this->request->getPost('bank_transaction_id') ?: null,
                'notes'               => $this->request->getPost('notes'),
                'created_by'          => session('user_id'),
                'updated_by'          => session('user_id'),
            ];

            $this->paymentModel->insert($paymentData);
            $paymentId = (int) $this->paymentModel->getInsertID();

            $paymentDate = $paymentData['payment_date'];
            $paymentRef = "Vendor Payment: " . $paymentNumber . " (Ref: " . $bill['bill_number'] . ")";
            $cashAndDed = round($amount + $discount + $mahimai + $postal, 2);

            $this->accountingModel->postEntry('Accounts Payable', $paymentDate, $cashAndDed, 0, "Gross settlement for $paymentNumber", 'vendor_payment', $paymentId);
            if ($amount > 0) {
                $paymentAccount = ($paymentData['payment_mode'] == 'Cash') ? 'Cash' : 'Bank Account';
                $this->accountingModel->postEntry($paymentAccount, $paymentDate, 0, $amount, $paymentRef, 'vendor_payment', $paymentId);
            }
            if ($discount > 0) {
                $this->accountingModel->postEntry('Vendor Payment Discount', $paymentDate, 0, $discount, "Discount received on $paymentNumber", 'vendor_payment', $paymentId);
            }

            if ($paymentData['bank_transaction_id']) {
                $this->paymentModel->linkToBankTransaction($paymentId, $paymentData['bank_transaction_id']);
            }
        }

        // Update bill paid amount with gross settlement
        $newPaidAmount = round((float) $bill['paid_amount'] + $grossSettlement, 2);
        $this->billModel->update($billId, ['paid_amount' => $newPaidAmount]);

        // Update balance and status
        $this->billModel->updateBalance($billId);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', 'Failed to record payment.');
        }

        $zohoSyncWarning = null;
        if (function_exists('zoho_auto_sync')) {
            if ($paymentId > 0) {
                $paySyncRes = zoho_auto_sync('vendor_payments', $paymentId, 'CREATE');
                if (!empty($paySyncRes['success'])) {
                    zoho_auto_sync('bills', (int) $billId, 'UPDATE');
                } else {
                    $zohoSyncWarning = $paySyncRes['message'] ?? 'Unknown Zoho sync error.';
                    try {
                        $mapModel = new \App\Models\Zoho\ZohoSyncMappingModel();
                        if ($mapModel->findByLocal('bills', (int) $billId)) {
                            $mapModel->markStatus('bills', (int) $billId, 'FAILED', 'Payment #' . $paymentId . ' sync failed: ' . $zohoSyncWarning);
                        }
                    } catch (\Throwable $e) {
                        log_message('error', 'BillController::recordPayment mark bill FAILED error: ' . $e->getMessage());
                    }
                }
            } elseif ($totalAdvApplied > 0 || $totalCredApplied > 0) {
                zoho_auto_sync('bills', (int) $billId, 'UPDATE');
            }
        }

        $vendor = !empty($bill['vendor_id'])
            ? (new \App\Models\VendorModel())->find((int) $bill['vendor_id'])
            : null;
        $vendorEmail = trim((string) ($vendor['email'] ?? ''));
        $promptAdvice = ($paymentId > 0 && $vendorEmail !== '' && filter_var($vendorEmail, FILTER_VALIDATE_EMAIL))
            ? [
                'payment_id'     => (int) $paymentId,
                'payment_number' => $paymentNumber,
                'vendor_name'    => $vendor['name'] ?? 'Vendor',
                'vendor_email'   => $vendorEmail,
                'amount'         => $amount,
                'bill_number'    => $bill['bill_number'] ?? '',
            ]
            : null;

        $redirect = redirect()->to('bills/view/' . $billId);
        if ($promptAdvice) {
            $redirect->with('prompt_payment_advice', $promptAdvice);
        }

        if ($zohoSyncWarning !== null) {
            return $redirect
                ->with('success', 'Payment recorded locally.')
                ->with('error', 'Zoho Books was NOT updated for this payment: ' . $zohoSyncWarning);
        }

        return $redirect->with('success', 'Payment recorded successfully.');
    }

    protected function buildPaymentAdviceData(int $paymentId): ?array
    {
        $payment = $this->paymentModel->find($paymentId);
        if (!$payment) {
            return null;
        }

        $billId = (int) ($payment['bill_id'] ?? 0);
        $bill   = $billId > 0 ? $this->billModel->getBillById($billId) : null;
        $vendor = !empty($payment['vendor_id'])
            ? (new \App\Models\VendorModel())->find((int) $payment['vendor_id'])
            : null;
        $bank = !empty($payment['bank_account_id'])
            ? $this->bankAccountModel->find((int) $payment['bank_account_id'])
            : null;

        $db   = \Config\Database::connect();
        $addr = !empty($payment['vendor_id']) ? $db->table('addresses a')
            ->select('a.address_line1, a.address_line2, a.city, a.pincode, s.name as state_name')
            ->join('states s', 's.id = a.state_id', 'left')
            ->where('a.owner_id', (int) $payment['vendor_id'])
            ->where('a.owner_type', 'vendor')
            ->where('a.is_active', 1)
            ->get()
            ->getRowArray() : null;

        $vendorAddr = $addr ? implode(', ', array_filter([
            trim((string) ($addr['address_line1'] ?? '')),
            trim((string) ($addr['address_line2'] ?? '')),
            trim((string) ($addr['city'] ?? '')),
            trim((string) ($addr['state_name'] ?? '')),
            trim((string) ($addr['pincode'] ?? '')),
        ])) : '';

        $companyName    = get_setting('company_print_name', get_setting('org_name', get_setting('app_name', 'RASI HANDLOOM TEXTILES')));
        $companyAddress = trim((string) get_setting('company_print_address', ''));
        if ($companyAddress === '') {
            $companyAddress = trim(implode(', ', array_filter([
                get_setting('company_address_1', ''),
                get_setting('company_address_2', ''),
                get_setting('company_city', ''),
                get_setting('company_state', ''),
                get_setting('company_pincode', ''),
            ])));
        }
        $companyEmail   = get_setting('company_print_email', get_setting('company_email', 'noreply@rhtex.in'));
        $companyPhone   = get_setting('company_print_phone', get_setting('company_phone', get_setting('company_mobile', '')));
        $companyGstin   = get_setting('company_print_gstin', get_setting('company_gstin', ''));

        $billNo = $bill['bill_number'] ?? ('#' . $billId);
        $payNo  = $payment['payment_number'] ?? ('PAY-' . $paymentId);
        $vName  = $vendor['name'] ?? ($bill['vendor_name'] ?? 'Vendor');

        $defaultSubject = "Payment Advice - {$payNo} (Bill #{$billNo})";
        $defaultBody    = "Dear {$vName},\n\n"
            . "Please find attached the Payment Advice for payment {$payNo} against Bill #{$billNo} dated "
            . date('d/m/Y', strtotime($payment['payment_date'])) . ".\n\n"
            . "Amount Paid: Rs. " . number_format((float) $payment['amount'], 2) . "\n"
            . "Payment Mode: " . ($payment['payment_mode'] ?? '-') . "\n\n"
            . "Regards,\n{$companyName}";

        return [
            'bill_id'         => $billId,
            'payment'         => $payment,
            'bill'            => $bill ?? [],
            'vendor'          => $vendor ?? [],
            'vendor_address'  => $vendorAddr,
            'bank'            => $bank ?? [],
            'company_name'    => $companyName,
            'company_address' => $companyAddress,
            'company_email'   => $companyEmail,
            'company_phone'   => $companyPhone,
            'company_gstin'   => $companyGstin,
            'default_subject' => $defaultSubject,
            'default_body'    => $defaultBody,
        ];
    }

    public function previewPaymentAdvice(int $paymentId)
    {
        $adviceData = $this->buildPaymentAdviceData($paymentId);
        if (!$adviceData) {
            return $this->response->setStatusCode(404)->setBody('Payment not found.');
        }

        if ($this->request->getGet('download') === '1' || $this->request->getGet('pdf') === '1') {
            $html      = view('bills/payment_advice_pdf', $adviceData);
            $pdfBinary = \App\Libraries\PdfRenderer::render($html);
            $payNo       = $adviceData['payment']['payment_number'] ?? ('PAY-' . $paymentId);
            $safePayNo   = preg_replace('/[^A-Za-z0-9_.-]/', '_', $payNo);
            $billNums    = [];
            $allocs      = method_exists($this->paymentModel, 'getAllocationsByPayment')
                ? $this->paymentModel->getAllocationsByPayment($paymentId)
                : [];
            foreach ($allocs as $al) {
                if (!empty($al['bill_number'])) {
                    $billNums[] = (string) $al['bill_number'];
                }
            }
            if (empty($billNums) && !empty($adviceData['bill']['bill_number'])) {
                $billNums[] = (string) $adviceData['bill']['bill_number'];
            }
            $billNums    = array_values(array_unique($billNums));
            $safeBillStr = !empty($billNums)
                ? '_Bill_' . preg_replace('/[^A-Za-z0-9_.-]+/', '_', implode('_', $billNums))
                : '';
            $payDateRaw  = $adviceData['payment']['payment_date'] ?? '';
            $safePayDate = $payDateRaw !== '' ? '_' . date('Y-m-d', strtotime((string) $payDateRaw)) : '';
            $disp        = $this->request->getGet('download') === '1' ? 'attachment' : 'inline';

            return $this->response
                ->setHeader('Content-Type', 'application/pdf')
                ->setHeader('Content-Disposition', $disp . '; filename="Payment_Advice_' . $safePayNo . $safeBillStr . $safePayDate . '.pdf"')
                ->setBody($pdfBinary);
        }

        return view('bills/payment_advice_pdf', $adviceData);
    }

    public function advicePreviewData(int $paymentId)
    {
        $adviceData = $this->buildPaymentAdviceData($paymentId);
        if (!$adviceData) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Payment not found.']);
        }

        return $this->response->setJSON([
            'payment_id'     => $paymentId,
            'payment_number' => $adviceData['payment']['payment_number'] ?? ('#' . $paymentId),
            'vendor_name'    => $adviceData['vendor']['name'] ?? ($adviceData['bill']['vendor_name'] ?? 'Vendor'),
            'vendor_email'   => trim((string) ($adviceData['vendor']['email'] ?? '')),
            'subject'        => $adviceData['default_subject'],
            'body'           => $adviceData['default_body'],
        ]);
    }

    /**
     * Generate Payment Advice PDF and email it to the vendor after user confirmation.
     */
    public function sendPaymentAdvice(int $paymentId)
    {
        $adviceData = $this->buildPaymentAdviceData($paymentId);
        if (!$adviceData) {
            return redirect()->to('bills')->with('error', 'Payment record not found.');
        }

        $payment = $adviceData['payment'];
        $billId  = (int) $adviceData['bill_id'];
        $vendor  = $adviceData['vendor'];

        $toEmail = trim((string) ($this->request->getPost('recipient_email') ?: ($vendor['email'] ?? '')));
        if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return redirect()->to($billId > 0 ? 'bills/view/' . $billId : 'payments/view/' . $paymentId)
                ->with('error', 'Valid vendor email address is required to send Payment Advice.');
        }

        try {
            $html      = view('bills/payment_advice_pdf', $adviceData);
            $pdfBinary = \App\Libraries\PdfRenderer::render($html);

            $email        = new \App\Libraries\AppEmail(config('Email'));
            $smtpHost     = trim((string) get_setting('smtp_host', ''));
            $mailProtocol = trim((string) get_setting('mail_protocol', $smtpHost !== '' ? 'smtp' : 'mail'));
            $fromEmail    = trim((string) get_setting('smtp_from_email', $adviceData['company_email']));
            $fromName     = trim((string) get_setting('smtp_from_name', $adviceData['company_name']));

            if ($smtpHost !== '' || $mailProtocol !== 'mail') {
                $email->initialize([
                    'protocol'    => $mailProtocol ?: 'smtp',
                    'SMTPHost'    => $smtpHost,
                    'SMTPPort'    => (int) get_setting('smtp_port', 587),
                    'SMTPCrypto'  => (string) get_setting('smtp_crypto', 'tls'),
                    'SMTPUser'    => trim((string) get_setting('smtp_user', '')),
                    'SMTPPass'    => (string) get_setting('smtp_pass', ''),
                    'SMTPTimeout' => 15,
                    'mailType'    => 'html',
                    'charset'     => 'utf-8',
                    'newline'     => "\r\n",
                    'CRLF'        => "\r\n",
                ]);
            }

            if ($fromEmail !== '') {
                $email->setFrom($fromEmail, $fromName ?: $adviceData['company_name']);
            }
            $email->setTo($toEmail);
            $email->setMailType('html');

            $customSubject = trim((string) $this->request->getPost('email_subject'));
            $customBody    = trim((string) $this->request->getPost('email_body'));

            $email->setSubject($customSubject !== '' ? $customSubject : $adviceData['default_subject']);
            $bodyHtml = nl2br(esc($customBody !== '' ? $customBody : $adviceData['default_body']));
            $email->setMessage($bodyHtml);

            $payNo     = $payment['payment_number'] ?? ('PAY-' . $paymentId);
            $safePayNo = preg_replace('/[^A-Za-z0-9_.-]/', '_', $payNo);
            $email->attach($pdfBinary, 'attachment', "Payment_Advice_{$safePayNo}.pdf", 'application/pdf');

            if ($email->send(false)) {
                return redirect()->to($billId > 0 ? 'bills/view/' . $billId : 'payments/view/' . $paymentId)
                    ->with('success', "Payment Advice PDF emailed successfully to {$toEmail}.");
            }

            $errInfo = trim(preg_replace('/\s+/', ' ', strip_tags((string) $email->printDebugger([]))));
            log_message('error', 'Payment Advice email failed: ' . $errInfo);
            $shortErr = $errInfo !== '' ? mb_substr($errInfo, 0, 350) : 'Verify SMTP host, port, encryption, username, and password in Settings.';
            return redirect()->to($billId > 0 ? 'bills/view/' . $billId : 'payments/view/' . $paymentId)
                ->with('error', 'Failed to send Payment Advice email: ' . $shortErr);
        } catch (\Throwable $e) {
            log_message('error', 'Payment Advice PDF/Email error: ' . $e->getMessage());
            return redirect()->to($billId > 0 ? 'bills/view/' . $billId : 'payments/view/' . $paymentId)
                ->with('error', 'Error sending Payment Advice: ' . $e->getMessage());
        }
    }

    /**
     * Print bill
     */
    /**
     * Ensure `bills.bill_copy` exists even if migration has not run yet.
     */
    private function ensureBillCopyColumn(): void
    {
        $db = \Config\Database::connect();
        if (!$db->fieldExists('bill_copy', 'bills')) {
            $db->query("ALTER TABLE `bills` ADD COLUMN `bill_copy` VARCHAR(255) NULL AFTER `reference_number`");
        }
    }

    /**
     * Upload or replace a scanned bill copy (PDF / image) for an existing bill.
     */
    public function uploadCopy($id)
    {
        $this->ensureBillCopyColumn();
        $bill = $this->billModel->find($id);
        if (!$bill) {
            return redirect()->to('bills')->with('error', 'Bill not found.');
        }

        $file = $this->request->getFile('bill_copy');
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return redirect()->back()->with('error', 'Please select a valid bill copy file.');
        }

        $ext = strtolower($file->getExtension());
        if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true)) {
            return redirect()->back()->with('error', 'Only PDF, JPG, PNG, or WEBP files are allowed.');
        }
        if ($file->getSizeByUnit('mb') > 10) {
            return redirect()->back()->with('error', 'File size must be 10 MB or less.');
        }

        $uploadDir = FCPATH . 'uploads/bills';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $newName = $file->getRandomName();
        $file->move($uploadDir, $newName);
        \App\Libraries\ImageCompressor::compress($uploadDir . '/' . $newName);

        // Remove previous file if replacing
        if (!empty($bill['bill_copy'])) {
            $oldPath = FCPATH . ltrim((string) $bill['bill_copy'], '/');
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        $this->billModel->update($id, [
            'bill_copy'  => 'uploads/bills/' . $newName,
            'updated_by' => session('user_id'),
        ]);

        return redirect()->back()->with('success', 'Bill copy uploaded successfully.');
    }

    /**
     * Remove the uploaded bill copy from an existing bill.
     */
    public function deleteCopy($id)
    {
        $this->ensureBillCopyColumn();
        $bill = $this->billModel->find($id);
        if (!$bill) {
            return redirect()->to('bills')->with('error', 'Bill not found.');
        }

        if (!empty($bill['bill_copy'])) {
            $oldPath = FCPATH . ltrim((string) $bill['bill_copy'], '/');
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
            $this->billModel->update($id, [
                'bill_copy'  => null,
                'updated_by' => session('user_id'),
            ]);
        }

        return redirect()->back()->with('success', 'Bill copy removed.');
    }

    /**
     * Upload or replace the Transport LR Image for an existing bill (with confirmation flow matching Bill Copy).
     */
    public function uploadTransportLr($id)
    {
        $bill = $this->billModel->find($id);
        if (!$bill) {
            return redirect()->to('bills')->with('error', 'Bill not found.');
        }

        $file = $this->request->getFile('transport_lr_image');
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return redirect()->back()->with('error', 'Please select a valid Transport LR image file.');
        }

        $ext = strtolower($file->getExtension());
        if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true)) {
            return redirect()->back()->with('error', 'Only PDF, JPG, PNG, or WEBP files are allowed.');
        }
        if ($file->getSizeByUnit('mb') > 10) {
            return redirect()->back()->with('error', 'File size must be 10 MB or less.');
        }

        $uploadDir = FCPATH . 'uploads/transport_lr';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $newName = $file->getRandomName();
        $file->move($uploadDir, $newName);
        \App\Libraries\ImageCompressor::compress($uploadDir . '/' . $newName);

        if (!empty($bill['transport_lr_image'])) {
            $oldPath = FCPATH . ltrim((string) $bill['transport_lr_image'], '/');
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        $updateData = [
            'transport_lr_image' => 'uploads/transport_lr/' . $newName,
            'updated_by'         => session('user_id'),
        ];
        if (empty($bill['transport_type'])) {
            $updateData['transport_type'] = 'Transport';
        }
        $this->billModel->update($id, $updateData);

        return redirect()->back()->with('success', 'Transport LR image uploaded successfully.');
    }

    /**
     * Remove the uploaded Transport LR Image from an existing bill.
     */
    public function deleteTransportLr($id)
    {
        $bill = $this->billModel->find($id);
        if (!$bill) {
            return redirect()->to('bills')->with('error', 'Bill not found.');
        }

        if (!empty($bill['transport_lr_image'])) {
            $oldPath = FCPATH . ltrim((string) $bill['transport_lr_image'], '/');
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
            $this->billModel->update($id, [
                'transport_lr_image' => null,
                'updated_by'         => session('user_id'),
            ]);
        }

        return redirect()->back()->with('success', 'Transport LR image removed.');
    }

    public function print($id)
    {
        $bill = $this->billModel->getBillById($id);
        if (!$bill) {
            return redirect()->to('bills')->with('error', 'Bill not found.');
        }

        $settingsModel = new \App\Models\SettingModel();
        $data = [
            'bill'            => $bill,
            'settings'        => $settingsModel->getAllSettings(),
            'company_name'    => get_setting('app_name', 'RasiDev'),
            'company_address' => get_setting('company_address', ''),
            'company_gstin'   => get_setting('company_gstin', ''),
            'company_contact' => get_setting('company_phone', ''),
            'title'           => 'Purchase Bill - ' . $bill['bill_number']
        ];

        if ($this->request->getGet('format') !== 'html') {
            try {
                $html = view('bills/print', array_merge($data, ['auto_print' => false]));
                $billDatePart = !empty($bill['bill_date']) ? '_' . date('Y-m-d', strtotime((string) $bill['bill_date'])) : '';
                return \App\Libraries\PdfRenderer::streamDocument('bill', $html, 'Bill_' . $bill['bill_number'] . $billDatePart);
            } catch (\Throwable $e) {
                log_message('error', 'Bill PDF generation error: ' . $e->getMessage());
            }
        }

        $data['auto_print'] = $this->request->getGet('auto_print') !== '0';
        return view('bills/print', $data);
    }

    /**
     * AJAX endpoint to check if a bill number already exists for a vendor.
     */
    public function checkDuplicate()
    {
        $vendorId   = (int) $this->request->getGet('vendor_id');
        $billNumber = trim((string) $this->request->getGet('bill_number'));
        $excludeId  = (int) ($this->request->getGet('exclude_id') ?? 0);

        if ($vendorId <= 0 || $billNumber === '') {
            return $this->response->setJSON(['has_duplicate' => false, 'bills' => []]);
        }

        $builder = $this->billModel
            ->select('bills.id, bills.bill_number, bills.reference_number, bills.bill_date, bills.due_date, bills.total_amount, bills.paid_amount, bills.balance, bills.status, vendors.name as vendor_name')
            ->join('vendors', 'vendors.id = bills.vendor_id', 'left')
            ->where('bills.vendor_id', $vendorId)
            ->groupStart()
                ->where('bills.bill_number', $billNumber)
                ->orWhere('bills.reference_number', $billNumber)
            ->groupEnd();

        if ($excludeId > 0) {
            $builder->where('bills.id !=', $excludeId);
        }

        $existingBills = $builder->orderBy('bills.bill_date', 'DESC')->findAll();

        return $this->response->setJSON([
            'has_duplicate' => count($existingBills) > 0,
            'count'         => count($existingBills),
            'bills'         => $existingBills,
        ]);
    }
}

