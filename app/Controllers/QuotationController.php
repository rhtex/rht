<?php

namespace App\Controllers;

use App\Models\QuotationModel;
use App\Models\QuotationItemModel;
use App\Models\CustomerModel;
use App\Models\ProductModel;
use App\Models\TransportModel;

class QuotationController extends BaseController
{
    protected $quotationModel;
    protected $itemModel;
    protected $customerModel;
    protected $productModel;
    protected $taxModel;
    protected $agentModel;
    protected $transportModel;

    public const MANUAL_STATUSES = [
        'Sent',
        'Samples Sent to Customer',
        'Accepted',
        'Declined',
    ];

    public function __construct()
    {
        QuotationModel::ensureTrackingColumns();
        $this->quotationModel = new QuotationModel();
        $this->itemModel = new QuotationItemModel();
        $this->customerModel = new CustomerModel();
        $this->productModel = new ProductModel();
        $this->taxModel = new \App\Models\TaxModel();
        $this->agentModel = new \App\Models\AgentModel();
        $this->transportModel = new TransportModel();
        $this->ensureStatusColumn();
    }

    private function ensureStatusColumn(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        $db = \Config\Database::connect();
        if (!$db->tableExists('quotations')) {
            return;
        }
        $col = $db->query("SHOW COLUMNS FROM `quotations` LIKE 'status'")->getRowArray();
        if ($col && stripos((string) ($col['Type'] ?? ''), 'enum') !== false) {
            $db->query("ALTER TABLE `quotations` MODIFY COLUMN `status` VARCHAR(50) NOT NULL DEFAULT 'Draft'");
        }
    }

    public function index()
    {
        $hasExplicitParams = $this->request->getGet('all') !== null
            || $this->request->getGet('status') !== null
            || $this->request->getGet('date_from') !== null
            || $this->request->getGet('date_to') !== null
            || $this->request->getGet('quotation_number') !== null
            || $this->request->getGet('customer_id') !== null;

        $filters = [
            'quotation_number' => $this->request->getGet('quotation_number'),
            'customer_id'      => $this->request->getGet('customer_id'),
            'status'           => $hasExplicitParams ? $this->request->getGet('status') : 'active_or_recent',
            'date_from'        => $this->request->getGet('date_from'),
            'date_to'          => $this->request->getGet('date_to'),
        ];

        // Overall Aggregate stats
        $summaryBuilder = $this->quotationModel->select('COUNT(*) as total_count, COALESCE(SUM(total_amount), 0) as total_amount');
        if (!empty($filters['quotation_number'])) {
            $summaryBuilder->like('quotation_number', trim($filters['quotation_number']));
        }
        if (!empty($filters['customer_id'])) {
            $summaryBuilder->where('customer_id', $filters['customer_id']);
        }
        if ($filters['status'] === 'active_or_recent') {
            $oneMonthAgo = date('Y-m-d', strtotime('-1 month'));
            $summaryBuilder->groupStart()
                ->whereIn('status', ['Sent', 'Samples Sent to Customer', 'Accepted'])
                ->orWhere('quotation_date >=', $oneMonthAgo)
            ->groupEnd();
        } elseif (!empty($filters['status'])) {
            $summaryBuilder->where('status', $filters['status']);
        }
        if (!empty($filters['date_from'])) {
            $summaryBuilder->where('quotation_date >=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $summaryBuilder->where('quotation_date <=', $filters['date_to']);
        }
        $totals = $summaryBuilder->first();

        // If AJAX request asking for more rows (infinite scroll)
        if ($this->request->isAJAX() && $this->request->getGet('load_more') == 1) {
            $offset = max(0, (int) ($this->request->getGet('offset') ?? 0));
            $limit  = max(1, (int) ($this->request->getGet('limit') ?? 20));
            $filters['offset'] = $offset;
            $filters['limit']  = $limit;

            $moreQuotations = $this->quotationModel->getQuotationsWithCustomer($filters);
            return view('quotations/list_rows', ['quotations' => $moreQuotations]);
        }

        // Default initial load: 50 quotations
        $filters['offset'] = 0;
        $filters['limit']  = 50;

        $data['quotations'] = $this->quotationModel->getQuotationsWithCustomer($filters);
        $data['customers']  = $this->customerModel->where('status', 'active')->findAll();
        $data['filters']    = $filters;
        $data['title']      = 'Quotations / Estimates';

        $stats = [
            'total'          => (int) ($totals['total_count'] ?? count($data['quotations'])),
            'total_amount'   => (float) ($totals['total_amount'] ?? 0),
            'accepted_count' => 0,
            'invoiced_count' => 0,
            'sent_count'     => 0,
            'draft_count'    => 0,
        ];
        foreach ($data['quotations'] as $q) {
            $st = $q['status'] ?? '';
            if ($st === 'Accepted') {
                $stats['accepted_count']++;
            } elseif ($st === 'Invoiced') {
                $stats['invoiced_count']++;
            } elseif ($st === 'Sent') {
                $stats['sent_count']++;
            } elseif ($st === 'Draft') {
                $stats['draft_count']++;
            }
        }
        $data['stats'] = $stats;

        return view('quotations/index', $data);
    }

    public function create()
    {
        $data['customers']        = $this->customerModel->where('status', 'active')->findAll();
        $data['products']         = $this->productModel->getProductsWithCategory();
        $data['taxes']            = $this->taxModel->where('status', 'Active')->findAll();
        $data['agents']           = $this->agentModel->findAll();
        $data['transports']       = $this->transportModel->orderBy('transport_name', 'ASC')->findAll();
        $data['quotation_number'] = $this->quotationModel->generateQuotationNumber();
        $data['title']            = 'Create Quotation / Estimate';
        $data['quotation']        = null;
        $data['preselected_customer_id'] = (int) ($this->request->getGet('customer_id') ?? 0);

        return view('quotations/form', $data);
    }

    public function store()
    {
        $db = \Config\Database::connect();
        $db->transStart();

        $rawItems = $this->request->getPost('items') ?? [];
        $items = [];
        foreach ($rawItems as $item) {
            if (!empty($item['description']) || !empty($item['product_id'])) {
                $qty = (float) ($item['quantity'] ?? 0);
                $rate = (float) ($item['rate'] ?? 0);
                if ($qty > 0 && $rate >= 0) {
                    $items[] = $item;
                }
            }
        }

        if (empty($items)) {
            return redirect()->back()->withInput()->with('error', 'Please add at least one valid line item with quantity and rate.');
        }

        $subtotal = 0;
        foreach ($items as $item) {
            $subtotal += ((float) $item['quantity'] * (float) $item['rate']);
        }

        $discountAmount = (float) ($this->request->getPost('discount_amount') ?? 0);
        $discountType = $this->request->getPost('discount_type') ?? 'Fixed';
        $totalDiscount = ($discountType == 'Percentage') ? ($subtotal * $discountAmount / 100) : $discountAmount;

        $isInterState = (bool) $this->request->getPost('is_inter_state');
        $taxByRate = [];
        foreach ($items as $item) {
            $itemAmt = ((float) $item['quantity']) * ((float) $item['rate']);
            $itemDiscount = ($subtotal > 0) ? ($itemAmt / $subtotal * $totalDiscount) : 0;
            $taxableVal = max(0, $itemAmt - $itemDiscount);
            $rate = (float) ($item['tax_percentage'] ?? 0);
            if ($rate > 0) {
                $key = (string) $rate;
                $taxByRate[$key] = ($taxByRate[$key] ?? 0.0) + ($taxableVal * ($rate / 100));
            }
        }
        $taxAmount = 0.0;
        foreach ($taxByRate as $rateTax) {
            if ($isInterState) {
                $taxAmount += round($rateTax, 2);
            } else {
                $half = round($rateTax / 2, 2);
                $taxAmount += $half + $half;
            }
        }
        $taxAmount = round($taxAmount, 2);

        $shippingCharge = (float) ($this->request->getPost('shipping_charge') ?? 0);
        $roundoffAmount = (float) ($this->request->getPost('roundoff_amount') ?? 0);
        $adjLabel       = trim((string) ($this->request->getPost('adjustment_label') ?? ''));
        $adjAmount      = (float) ($this->request->getPost('adjustment_amount') ?? 0);
        $totalAmount    = round(max(0, ($subtotal - $totalDiscount) + $taxAmount + $shippingCharge + $roundoffAmount + $adjAmount), 2);

        $agentId = $this->request->getPost('agent_id') ?: null;
        $agentCommissionPercent = (float) ($this->request->getPost('agent_commission_percent') ?? 0);
        $agentCommissionAmount = ($agentId && $agentCommissionPercent > 0) ? ($subtotal * $agentCommissionPercent / 100) : 0;

        $postedStatus = trim((string) ($this->request->getPost('status') ?? 'Sent'));
        $finalStatus = in_array($postedStatus, self::MANUAL_STATUSES, true) ? $postedStatus : 'Sent';

        $quotationData = [
            'customer_id'              => $this->request->getPost('customer_id'),
            'agent_id'                 => $agentId,
            'agent_commission_percent' => $agentCommissionPercent,
            'agent_commission_amount'  => $agentCommissionAmount,
            'quotation_number'         => $this->request->getPost('quotation_number'),
            'quotation_date'           => $this->request->getPost('quotation_date'),
            'expiry_date'              => $this->request->getPost('expiry_date') ?: null,
            'reference_number'         => $this->request->getPost('reference_number'),
            'transport_name'           => $finalStatus === 'Samples Sent to Customer' ? ($this->request->getPost('transport_name') ?: null) : null,
            'waybill_number'           => $finalStatus === 'Samples Sent to Customer' ? ($this->request->getPost('waybill_number') ?: null) : null,
            'notes'                    => $this->request->getPost('notes'),
            'terms'                    => $this->request->getPost('terms'),
            'subtotal'                 => $subtotal,
            'discount_amount'          => $discountAmount,
            'discount_type'            => $discountType,
            'tax_amount'               => $taxAmount,
            'shipping_charge'          => $shippingCharge,
            'roundoff_amount'          => $roundoffAmount,
            'adjustment_label'         => $adjLabel !== '' ? $adjLabel : 'Adjustment',
            'adjustment_amount'        => $adjAmount,
            'total_amount'             => $totalAmount,
            'is_inter_state'           => $this->request->getPost('is_inter_state') ? 1 : 0,
            'created_by'               => session('user_id'),
            'status'                   => $finalStatus,
        ];

        if (!$this->quotationModel->insert($quotationData)) {
            return redirect()->back()->withInput()->with('errors', $this->quotationModel->errors());
        }

        $quotationId = $this->quotationModel->getInsertID();

        foreach ($items as $item) {
            $this->itemModel->insert([
                'quotation_id'   => $quotationId,
                'product_id'     => !empty($item['product_id']) ? $item['product_id'] : null,
                'description'    => $item['description'],
                'hsn_code'       => $item['hsn_code'] ?? null,
                'quantity'       => (float) $item['quantity'],
                'rate'           => (float) $item['rate'],
                'tax_percentage' => (float) ($item['tax_percentage'] ?? 0),
                'amount'         => (float) $item['quantity'] * (float) $item['rate']
            ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', 'Failed to create quotation.');
        }

        if (function_exists('zoho_auto_sync')) {
            zoho_auto_sync('quotations', (int) $quotationId, 'CREATE');
        }

        return redirect()->to('quotations/view/' . $quotationId)->with('success', 'Quotation created successfully.');
    }

    public function view($id)
    {
        $data['quotation'] = $this->quotationModel->getQuotationById($id);
        if (!$data['quotation']) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(404)->setJSON(['error' => 'Quotation not found.']);
            }
            return redirect()->to('quotations')->with('error', 'Quotation not found.');
        }

        $data['title'] = 'Quotation #' . $data['quotation']['quotation_number'];
        $data['transports'] = $this->transportModel->orderBy('transport_name', 'ASC')->findAll();

        // AJAX request for side panel view
        if ($this->request->isAJAX() || $this->request->getGet('ajax') == 1) {
            return view('quotations/detail_pane', $data);
        }

        $data['is_single'] = ($this->request->getGet('mode') === 'single');

        return view('quotations/view', $data);
    }

    public function edit($id)
    {
        $data['quotation'] = $this->quotationModel->getQuotationById($id);
        if (!$data['quotation']) {
            return redirect()->to('quotations')->with('error', 'Quotation not found.');
        }

        $isConverted = !empty($data['quotation']['converted_to_so_id']) || !empty($data['quotation']['converted_to_invoice_id']) || !empty($data['quotation']['linked_so_id']) || in_array($data['quotation']['status'], ['Accepted', 'Invoiced']);
        if ($isConverted) {
            return redirect()->to('quotations/view/' . $id)->with('error', 'Cannot edit a quotation that has already been converted.');
        }

        $data['customers'] = $this->customerModel->where('status', 'active')->findAll();
        $data['agents'] = $this->agentModel->findAll();
        $data['transports'] = $this->transportModel->orderBy('transport_name', 'ASC')->findAll();
        $data['products'] = $this->productModel->getProductsWithCategory();
        $data['taxes'] = $this->taxModel->where('status', 'Active')->findAll();
        $data['title'] = 'Edit Quotation #' . $data['quotation']['quotation_number'];

        return view('quotations/form', $data);
    }

    public function update($id)
    {
        $quotation = $this->quotationModel->find($id);
        if (!$quotation) {
            return redirect()->to('quotations')->with('error', 'Quotation not found.');
        }

        if (!empty($quotation['converted_to_so_id']) || !empty($quotation['converted_to_invoice_id']) || in_array($quotation['status'], ['Accepted', 'Invoiced'])) {
            return redirect()->to('quotations/view/' . $id)->with('error', 'Cannot edit a quotation that has already been converted.');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $rawItems = $this->request->getPost('items') ?? [];
        $items = [];
        foreach ($rawItems as $item) {
            if (!empty($item['description']) || !empty($item['product_id'])) {
                $qty = (float) ($item['quantity'] ?? 0);
                $rate = (float) ($item['rate'] ?? 0);
                if ($qty > 0 && $rate >= 0) {
                    $items[] = $item;
                }
            }
        }

        if (empty($items)) {
            return redirect()->back()->withInput()->with('error', 'Please add at least one valid line item with quantity and rate.');
        }

        $subtotal = 0;
        foreach ($items as $item) {
            $subtotal += ((float) $item['quantity'] * (float) $item['rate']);
        }

        $discountAmount = (float) ($this->request->getPost('discount_amount') ?? 0);
        $discountType = $this->request->getPost('discount_type') ?? 'Fixed';
        $totalDiscount = ($discountType == 'Percentage') ? ($subtotal * $discountAmount / 100) : $discountAmount;

        $isInterState = (bool) $this->request->getPost('is_inter_state');
        $taxByRate = [];
        foreach ($items as $item) {
            $itemAmt = ((float) $item['quantity']) * ((float) $item['rate']);
            $itemDiscount = ($subtotal > 0) ? ($itemAmt / $subtotal * $totalDiscount) : 0;
            $taxableVal = max(0, $itemAmt - $itemDiscount);
            $rate = (float) ($item['tax_percentage'] ?? 0);
            if ($rate > 0) {
                $key = (string) $rate;
                $taxByRate[$key] = ($taxByRate[$key] ?? 0.0) + ($taxableVal * ($rate / 100));
            }
        }
        $taxAmount = 0.0;
        foreach ($taxByRate as $rateTax) {
            if ($isInterState) {
                $taxAmount += round($rateTax, 2);
            } else {
                $half = round($rateTax / 2, 2);
                $taxAmount += $half + $half;
            }
        }
        $taxAmount = round($taxAmount, 2);

        $shippingCharge = (float) ($this->request->getPost('shipping_charge') ?? 0);
        $roundoffAmount = (float) ($this->request->getPost('roundoff_amount') ?? 0);
        $adjLabel       = trim((string) ($this->request->getPost('adjustment_label') ?? ''));
        $adjAmount      = (float) ($this->request->getPost('adjustment_amount') ?? 0);
        $totalAmount    = round(max(0, ($subtotal - $totalDiscount) + $taxAmount + $shippingCharge + $roundoffAmount + $adjAmount), 2);

        $agentId = $this->request->getPost('agent_id') ?: null;
        $agentCommissionPercent = (float) ($this->request->getPost('agent_commission_percent') ?? 0);
        $agentCommissionAmount = ($agentId && $agentCommissionPercent > 0) ? ($subtotal * $agentCommissionPercent / 100) : 0;

        $requestedStatus = trim((string) ($this->request->getPost('status') ?? ($quotation['status'] ?? 'Draft')));
        $status = in_array($requestedStatus, self::MANUAL_STATUSES, true) ? $requestedStatus : ($quotation['status'] ?? 'Sent');

        $quotationData = [
            'customer_id'              => $this->request->getPost('customer_id'),
            'agent_id'                 => $agentId,
            'agent_commission_percent' => $agentCommissionPercent,
            'agent_commission_amount'  => $agentCommissionAmount,
            'quotation_date'           => $this->request->getPost('quotation_date'),
            'expiry_date'              => $this->request->getPost('expiry_date') ?: null,
            'reference_number'         => $this->request->getPost('reference_number'),
            'transport_name'           => $status === 'Samples Sent to Customer' ? ($this->request->getPost('transport_name') ?: null) : null,
            'waybill_number'           => $status === 'Samples Sent to Customer' ? ($this->request->getPost('waybill_number') ?: null) : null,
            'notes'                    => $this->request->getPost('notes'),
            'terms'                    => $this->request->getPost('terms'),
            'subtotal'                 => $subtotal,
            'discount_amount'          => $discountAmount,
            'discount_type'            => $discountType,
            'tax_amount'               => $taxAmount,
            'shipping_charge'          => $shippingCharge,
            'roundoff_amount'          => $roundoffAmount,
            'adjustment_label'         => $adjLabel !== '' ? $adjLabel : 'Adjustment',
            'adjustment_amount'        => $adjAmount,
            'total_amount'             => $totalAmount,
            'is_inter_state'           => $this->request->getPost('is_inter_state') ? 1 : 0,
            'status'                   => $status,
            'updated_by'               => session('user_id'),
        ];

        $this->quotationModel->update($id, $quotationData);

        $this->itemModel->where('quotation_id', $id)->delete();
        foreach ($items as $item) {
            $this->itemModel->insert([
                'quotation_id'   => $id,
                'product_id'     => !empty($item['product_id']) ? $item['product_id'] : null,
                'description'    => $item['description'],
                'hsn_code'       => $item['hsn_code'] ?? null,
                'quantity'       => (float) $item['quantity'],
                'rate'           => (float) $item['rate'],
                'tax_percentage' => (float) ($item['tax_percentage'] ?? 0),
                'amount'         => (float) $item['quantity'] * (float) $item['rate']
            ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', 'Failed to update quotation.');
        }

        if (function_exists('zoho_auto_sync')) {
            zoho_auto_sync('quotations', (int) $id, 'UPDATE');
        }
        try {
            $zohoSettings = new \App\Models\Zoho\ZohoSettingModel();
            if (!empty($zohoSettings->getConfig(false)['organization_id'])) {
                (new \App\Services\Zoho\Modules\EstimateSyncService())->syncStatusInZoho((int) $id, $status);
            }
        } catch (\Throwable $e) {
            log_message('error', 'QuotationController::update Zoho status sync error: ' . $e->getMessage());
        }

        return redirect()->to('quotations/view/' . $id)->with('success', 'Quotation updated successfully.');
    }

    public function updateStatus($id)
    {
        $quotation = $this->quotationModel->find($id);
        if (!$quotation) {
            return redirect()->to('quotations')->with('error', 'Quotation not found.');
        }

        if (!empty($quotation['converted_to_so_id']) || !empty($quotation['converted_to_invoice_id']) || ($quotation['status'] ?? '') === 'Invoiced') {
            return redirect()->back()->with('error', 'Cannot change status of a quotation that has already been converted.');
        }

        $newStatus = trim((string) $this->request->getPost('status'));
        if (!in_array($newStatus, self::MANUAL_STATUSES, true)) {
            return redirect()->back()->with('error', 'Invalid quotation status selected.');
        }

        $this->quotationModel->update($id, [
            'status'     => $newStatus,
            'updated_by' => session('user_id'),
        ]);

        try {
            $zohoSettings = new \App\Models\Zoho\ZohoSettingModel();
            if (!empty($zohoSettings->getConfig(false)['organization_id'])) {
                (new \App\Services\Zoho\Modules\EstimateSyncService())->syncStatusInZoho((int) $id, $newStatus);
            }
        } catch (\Throwable $e) {
            log_message('error', 'QuotationController::updateStatus Zoho status sync error: ' . $e->getMessage());
        }

        return redirect()->back()->with('success', 'Quotation status updated to "' . $newStatus . '".');
    }

    public function deleteCheck(int $id)
    {
        $quotation = $this->quotationModel->find($id);
        if (!$quotation) {
            return $this->response->setJSON([
                'can_delete'   => false,
                'message'      => 'Quotation not found.',
                'associations' => [],
            ]);
        }

        $associations = [];
        $canDelete = true;

        if (!empty($quotation['converted_to_so_id'])) {
            $canDelete = false;
            $so = (new \App\Models\SalesOrderModel())->find((int) $quotation['converted_to_so_id']);
            $associations[] = [
                'label'    => 'Converted to Sales Order',
                'detail'   => $so['sales_order_number'] ?? ('#' . $quotation['converted_to_so_id']),
                'blocking' => true,
            ];
        }

        if (!empty($quotation['converted_to_invoice_id'])) {
            $canDelete = false;
            $inv = (new \App\Models\InvoiceModel())->find((int) $quotation['converted_to_invoice_id']);
            $associations[] = [
                'label'    => 'Converted to Invoice',
                'detail'   => $inv['invoice_number'] ?? ('#' . $quotation['converted_to_invoice_id']),
                'blocking' => true,
            ];
        }

        if ($canDelete && in_array($quotation['status'] ?? '', ['Accepted', 'Invoiced'], true)) {
            $canDelete = false;
            $associations[] = [
                'label'    => 'Quotation Status',
                'detail'   => $quotation['status'],
                'blocking' => true,
            ];
        }

        $qNum = $quotation['quotation_number'] ?? ('#' . $id);
        $message = $canDelete
            ? "Are you sure you want to delete Quotation {$qNum}? This action cannot be undone."
            : "Quotation {$qNum} cannot be deleted because it has already been converted.";

        return $this->response->setJSON([
            'can_delete'   => $canDelete,
            'title'        => $canDelete ? "Delete Quotation {$qNum}" : "Cannot Delete Quotation {$qNum}",
            'message'      => $message,
            'associations' => $associations,
        ]);
    }

    public function delete($id)
    {
        $quotation = $this->quotationModel->find($id);
        if (!$quotation) {
            return redirect()->to('quotations')->with('error', 'Quotation not found.');
        }

        if (!empty($quotation['converted_to_so_id']) || !empty($quotation['converted_to_invoice_id']) || in_array($quotation['status'], ['Accepted', 'Invoiced'])) {
            return redirect()->to('quotations/view/' . $id)->with('error', 'Cannot delete a quotation that has already been converted.');
        }

        if (function_exists('zoho_auto_sync')) {
            zoho_auto_sync('quotations', (int) $id, 'DELETE');
        }

        $db = \Config\Database::connect();
        $db->transStart();
        $this->itemModel->where('quotation_id', $id)->delete();
        $this->quotationModel->delete($id);
        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->to('quotations')->with('error', 'Failed to delete quotation.');
        }

        return redirect()->to('quotations')->with('success', 'Quotation deleted successfully.');
    }

    public function convertToSalesOrder($id)
    {
        $quotation = $this->quotationModel->getQuotationById($id);
        if (!$quotation) {
            return redirect()->to('quotations')->with('error', 'Quotation not found.');
        }

        $soId = $quotation['converted_to_so_id'] ?: ($quotation['linked_so_id'] ?? null);
        if (!empty($soId)) {
            return redirect()->to('sales_orders/view/' . $soId)
                ->with('info', 'This quotation has already been converted to Sales Order ' . (!empty($quotation['converted_so_number']) ? '#' . $quotation['converted_so_number'] : '') . '.');
        }

        if (!empty($quotation['converted_to_invoice_id'])) {
            return redirect()->to('invoices/view/' . $quotation['converted_to_invoice_id'])
                ->with('info', 'This quotation has already been converted to an Invoice.');
        }

        if (in_array($quotation['status'], ['Accepted', 'Invoiced'])) {
            return redirect()->to('quotations/view/' . $id)
                ->with('error', 'This quotation has already been converted and cannot be converted again.');
        }

        return redirect()->to('sales_orders/create?quotation_id=' . $id);
    }

    public function convertToInvoice($id)
    {
        $quotation = $this->quotationModel->getQuotationById($id);
        if (!$quotation) {
            return redirect()->to('quotations')->with('error', 'Quotation not found.');
        }

        if (!empty($quotation['converted_to_invoice_id'])) {
            return redirect()->to('invoices/view/' . $quotation['converted_to_invoice_id'])
                ->with('info', 'This quotation has already been converted to Invoice ' . (!empty($quotation['converted_invoice_number']) ? '#' . $quotation['converted_invoice_number'] : '') . '.');
        }

        $soId = $quotation['converted_to_so_id'] ?: ($quotation['linked_so_id'] ?? null);
        if (!empty($soId)) {
            return redirect()->to('sales_orders/view/' . $soId)
                ->with('info', 'This quotation has already been converted to a Sales Order.');
        }

        if (in_array($quotation['status'], ['Accepted', 'Invoiced'])) {
            return redirect()->to('quotations/view/' . $id)
                ->with('error', 'This quotation has already been converted and cannot be converted again.');
        }

        return redirect()->to('invoices/create?quotation_id=' . $id);
    }

    public function print($id)
    {
        $data['quotation'] = $this->quotationModel->getQuotationById($id);
        if (!$data['quotation']) {
            return redirect()->to('quotations')->with('error', 'Quotation not found.');
        }

        $data['company_name']    = get_setting('app_name', 'RasiDev');
        $data['company_address'] = get_setting('company_address', '');
        $data['company_gstin']   = get_setting('company_gstin', '');
        $data['company_contact'] = get_setting('company_phone', '');
        $data['title']           = 'Quotation / Estimate #' . $data['quotation']['quotation_number'];

        if ($this->request->getGet('format') !== 'html') {
            try {
                $html = view('quotations/print', array_merge($data, ['auto_print' => false]));
                $qDatePart = !empty($data['quotation']['quotation_date']) ? '_' . date('Y-m-d', strtotime((string) $data['quotation']['quotation_date'])) : '';
                return \App\Libraries\PdfRenderer::streamDocument('quotation', $html, 'Quotation_' . $data['quotation']['quotation_number'] . $qDatePart);
            } catch (\Throwable $e) {
                log_message('error', 'Quotation PDF generation error: ' . $e->getMessage());
            }
        }

        return view('quotations/print', $data);
    }

    /**
     * Update Transport Name, Waybill/LR, Bales, Delivery Status & Waybill Image
     * directly from Quotation View modal or Parcel Tracking page.
     * Allowed only when quotation status is "Samples Sent to Customer".
     */
    public function updateTransport($id)
    {
        $quotation = $this->quotationModel->find($id);
        if (!$quotation) {
            return redirect()->back()->with('error', 'Quotation not found.');
        }

        if (($quotation['status'] ?? '') !== 'Samples Sent to Customer') {
            return redirect()->back()->with('error', 'Transport details can only be updated when status is "Samples Sent to Customer".');
        }

        $transportName = trim((string) $this->request->getPost('transport_name'));
        $waybillNumber = trim((string) $this->request->getPost('waybill_number'));
        $waybillDate   = trim((string) $this->request->getPost('waybill_date'));
        $balesRaw      = trim((string) $this->request->getPost('bales_count'));
        $delStatus     = trim((string) ($this->request->getPost('delivery_status') ?? ''));
        $deliveredDate = trim((string) ($this->request->getPost('delivered_date') ?? ''));

        $allowedDel = ['Pending', 'Booked', 'In Transit', 'Delivered', 'Cancelled'];
        if (!in_array($delStatus, $allowedDel, true)) {
            $delStatus = $quotation['delivery_status'] ?: 'Pending';
            if ($waybillNumber !== '' && $delStatus === 'Pending') {
                $delStatus = 'Booked';
            }
        }
        if ($delStatus === 'Delivered' && $deliveredDate === '') {
            $deliveredDate = date('Y-m-d');
        }

        $update = [
            'transport_name'  => $transportName !== '' ? $transportName : null,
            'waybill_number'  => $waybillNumber !== '' ? $waybillNumber : null,
            'waybill_date'    => $waybillDate !== '' ? $waybillDate : ($waybillNumber !== '' && empty($quotation['waybill_date']) ? date('Y-m-d') : ($quotation['waybill_date'] ?? null)),
            'bales_count'     => $balesRaw !== '' && is_numeric($balesRaw) ? (int) $balesRaw : null,
            'delivery_status' => $delStatus,
            'delivered_date'  => $delStatus === 'Delivered' ? $deliveredDate : ($deliveredDate !== '' ? $deliveredDate : null),
            'updated_by'      => session('user_id'),
        ];

        $imgFile = $this->request->getFile('waybill_image');
        if ($imgFile && $imgFile->getError() !== UPLOAD_ERR_NO_FILE && $imgFile->isValid() && !$imgFile->hasMoved()) {
            $uploadDir = FCPATH . 'uploads/waybills/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $newName = 'qwb_' . $id . '_' . time() . '.' . strtolower($imgFile->getExtension());
            $imgFile->move($uploadDir, $newName);
            try {
                \App\Libraries\ImageCompressor::compress($uploadDir . $newName);
            } catch (\Throwable $e) {
                log_message('error', 'Quotation waybill compress error: ' . $e->getMessage());
            }
            $update['waybill_image'] = $newName;
        }

        $this->quotationModel->update($id, $update);

        return redirect()->back()->with('success', 'Quotation transport & parcel tracking details updated successfully.');
    }

    /**
     * Update only parcel delivery status for a "Samples Sent to Customer" quotation.
     */
    public function updateDeliveryStatus($id)
    {
        $quotation = $this->quotationModel->find($id);
        if (!$quotation) {
            return redirect()->back()->with('error', 'Quotation not found.');
        }

        $status = trim((string) ($this->request->getPost('delivery_status') ?? ''));
        $allowed = ['Pending', 'Booked', 'In Transit', 'Delivered', 'Cancelled'];
        if (!in_array($status, $allowed, true)) {
            return redirect()->back()->with('error', 'Invalid delivery status.');
        }

        $deliveredDate = trim((string) ($this->request->getPost('delivered_date') ?? ''));
        if ($status === 'Delivered' && $deliveredDate === '') {
            $deliveredDate = date('Y-m-d');
        }

        $this->quotationModel->update($id, [
            'delivery_status' => $status,
            'delivered_date'  => $status === 'Delivered' ? $deliveredDate : null,
            'updated_by'      => session('user_id'),
        ]);

        return redirect()->back()->with('success', 'Quotation delivery status updated to ' . $status . '.');
    }

    /**
     * Mark all Draft quotations older than 1 month as Expired in the app and in Zoho Books.
     */
    public function expireOldDrafts()
    {
        $summary = $this->runExpireOldDrafts();

        if ($this->request->isAJAX()) {
            return $this->response->setJSON($summary);
        }

        return redirect()->to('quotations')->with(
            $summary['zoho_failed'] > 0 ? 'warning' : 'success',
            $summary['message']
        );
    }

    /**
     * Bulk-sync all local Accepted / Invoiced / Converted-to-SO / Declined quotation statuses to Zoho Books.
     */
    public function syncStatusesToZoho()
    {
        @set_time_limit(180);

        try {
            $zohoSettings = new \App\Models\Zoho\ZohoSettingModel();
            if (empty($zohoSettings->getConfig(false)['organization_id'])) {
                return redirect()->to('quotations')->with('error', 'Zoho Books is not connected.');
            }
            $res = (new \App\Services\Zoho\Modules\EstimateSyncService())->syncAllQuotationStatusesToZoho();
        } catch (\Throwable $e) {
            return redirect()->to('quotations')->with('error', 'Zoho status sync failed: ' . $e->getMessage());
        }

        if ($this->request->isAJAX()) {
            return $this->response->setJSON($res);
        }

        return redirect()->to('quotations')->with(
            !empty($res['failed']) ? 'warning' : 'success',
            $res['message'] ?? 'Zoho quotation statuses synced.'
        );
    }

    /**
     * Token-protected cron endpoint for shared hosting to auto-expire >1 month old Draft quotations.
     * GET /cron/quotations/expire-old-drafts?key=<whatsapp_cron_key>
     */
    public function cronExpireOldDrafts()
    {
        $providedKey = trim((string) $this->request->getGet('key'));
        $settingModel = new \App\Models\SettingModel();
        $row = $settingModel->where('setting_key', 'whatsapp_cron_key')->first();
        $storedKey = trim((string) ($row['setting_value'] ?? ''));

        if ($storedKey === '' || $providedKey === '' || !hash_equals($storedKey, $providedKey)) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Invalid or missing cron key.',
            ]);
        }

        $summary = $this->runExpireOldDrafts();
        return $this->response->setJSON($summary);
    }

    /**
     * Core helper: expire all Draft quotations with quotation_date <= 1 month ago
     * in the local DB and sync expiry to Zoho Books when connected.
     */
    protected function runExpireOldDrafts(): array
    {
        @set_time_limit(180);

        $cutoffDate = date('Y-m-d', strtotime('-30 days'));
        $yesterday  = date('Y-m-d', strtotime('-1 day'));
        $today      = date('Y-m-d');

        $oldQuotes = $this->quotationModel
            ->whereIn('status', ['Draft', 'Sent', 'Samples Sent to Customer'])
            ->groupStart()
                ->where('converted_to_so_id', null)
                ->orWhere('converted_to_so_id', 0)
            ->groupEnd()
            ->groupStart()
                ->where('converted_to_invoice_id', null)
                ->orWhere('converted_to_invoice_id', 0)
            ->groupEnd()
            ->where('quotation_date <=', $cutoffDate)
            ->orderBy('id', 'ASC')
            ->findAll();

        $declinedLocal = 0;
        foreach ($oldQuotes as $q) {
            $qId = (int) $q['id'];
            $expiryDate = (string) ($q['expiry_date'] ?? '');
            if ($expiryDate === '' || $expiryDate === '0000-00-00' || $expiryDate >= $today) {
                $plus30 = !empty($q['quotation_date']) ? date('Y-m-d', strtotime($q['quotation_date'] . ' +30 days')) : $yesterday;
                $expiryDate = ($plus30 < $today) ? $plus30 : $yesterday;
            }

            $this->quotationModel->update($qId, [
                'status'      => 'Declined',
                'expiry_date' => $expiryDate,
                'updated_by'  => session('user_id') ?: null,
            ]);
            $declinedLocal++;
        }

        $zohoSynced  = 0;
        $zohoSkipped = 0;
        $zohoFailed  = 0;
        $zohoErrors  = [];
        $zohoRan     = false;

        try {
            $zohoSettings = new \App\Models\Zoho\ZohoSettingModel();
            $zCfg = $zohoSettings->getConfig(false);
            if (!empty($zCfg['organization_id'])) {
                $zohoRan = true;
                $estimateSync = new \App\Services\Zoho\Modules\EstimateSyncService();
                $zSummary = $estimateSync->declineOldDraftsInZoho($cutoffDate);
                $zohoSynced  = (int) ($zSummary['declined'] ?? 0);
                $zohoSkipped = (int) ($zSummary['skipped'] ?? 0);
                $zohoFailed  = (int) ($zSummary['failed'] ?? 0);
                $zohoErrors  = $zSummary['errors'] ?? [];
            }
        } catch (\Throwable $e) {
            $zohoRan = true;
            $zohoFailed++;
            $zohoErrors[] = $e->getMessage();
            log_message('error', 'QuotationController::runExpireOldDrafts Zoho error: ' . $e->getMessage());
        }

        if ($declinedLocal === 0 && $zohoSynced === 0 && $zohoFailed === 0) {
            $msg = 'No Sent/Draft quotations older than 30 days (on or before ' . date('d/m/Y', strtotime($cutoffDate)) . ') found.';
        } else {
            $msg = "Marked {$declinedLocal} quotation(s) older than 30 days as Declined in ERP.";
            if ($zohoRan) {
                $msg .= " Marked Declined in Zoho: {$zohoSynced}, skipped: {$zohoSkipped}, failed: {$zohoFailed}.";
                if (!empty($zohoErrors)) {
                    $msg .= ' Errors: ' . implode(' | ', array_slice($zohoErrors, 0, 3));
                }
            }
        }

        return [
            'success'       => true,
            'cutoff_date'   => $cutoffDate,
            'expired_local' => $declinedLocal,
            'zoho_synced'   => $zohoSynced,
            'zoho_skipped'  => $zohoSkipped,
            'zoho_failed'   => $zohoFailed,
            'zoho_errors'   => $zohoErrors,
            'message'       => $msg,
        ];
    }
}
