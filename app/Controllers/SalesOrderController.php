<?php

namespace App\Controllers;

use App\Models\SalesOrderModel;
use App\Models\SalesOrderItemModel;
use App\Models\CustomerModel;
use App\Models\ProductModel;
use App\Models\TransportModel;

class SalesOrderController extends BaseController
{
    protected $orderModel;
    protected $itemModel;
    protected $customerModel;
    protected $productModel;
    protected $taxModel;
    protected $agentModel;
    protected $transportModel;
    protected $quotationModel;

    public function __construct()
    {
        $this->orderModel = new SalesOrderModel();
        $this->itemModel = new SalesOrderItemModel();
        $this->customerModel = new CustomerModel();
        $this->productModel = new ProductModel();
        $this->taxModel = new \App\Models\TaxModel();
        $this->agentModel = new \App\Models\AgentModel();
        $this->transportModel = new TransportModel();
        $this->quotationModel = new \App\Models\QuotationModel();
    }

    public function index()
    {
        $filters = [
            'sales_order_number' => $this->request->getGet('sales_order_number'),
            'customer_id'        => $this->request->getGet('customer_id'),
            'status'             => $this->request->getGet('status'),
            'date_from'          => $this->request->getGet('date_from'),
            'date_to'            => $this->request->getGet('date_to'),
        ];

        // Overall Aggregate stats across all matching orders
        $summaryBuilder = $this->orderModel->select('COUNT(*) as total_count, COALESCE(SUM(total_amount), 0) as total_amount');
        if (!empty($filters['sales_order_number'])) {
            $summaryBuilder->like('sales_order_number', trim($filters['sales_order_number']));
        }
        if (!empty($filters['customer_id'])) {
            $summaryBuilder->where('customer_id', $filters['customer_id']);
        }
        if (!empty($filters['status'])) {
            $summaryBuilder->where('status', $filters['status']);
        }
        if (!empty($filters['date_from'])) {
            $summaryBuilder->where('order_date >=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $summaryBuilder->where('order_date <=', $filters['date_to']);
        }
        $totals = $summaryBuilder->first();

        // If AJAX request asking for more rows (infinite scroll)
        if ($this->request->isAJAX() && $this->request->getGet('load_more') == 1) {
            $offset = max(0, (int) ($this->request->getGet('offset') ?? 0));
            $limit  = max(1, (int) ($this->request->getGet('limit') ?? 20));
            $filters['offset'] = $offset;
            $filters['limit']  = $limit;

            $moreOrders = $this->orderModel->getOrdersWithCustomer($filters);
            return view('sales_orders/list_rows', ['orders' => $moreOrders]);
        }

        // Default initial load: 50 orders
        $filters['offset'] = 0;
        $filters['limit']  = 50;

        $data['orders'] = $this->orderModel->getOrdersWithCustomer($filters);
        $data['customers'] = $this->customerModel->where('status', 'active')->findAll();
        $data['filters'] = $filters;
        $data['title'] = 'Sales Orders';

        $stats = [
            'total'           => (int) ($totals['total_count'] ?? count($data['orders'])),
            'total_amount'    => (float) ($totals['total_amount'] ?? 0),
            'confirmed_count' => 0,
            'converted_count' => 0,
            'draft_count'     => 0,
        ];
        foreach ($data['orders'] as $ord) {
            $st = $ord['status'] ?? '';
            if ($st === 'Confirmed') {
                $stats['confirmed_count']++;
            } elseif ($st === 'Draft') {
                $stats['draft_count']++;
            }
            if (!empty($ord['converted_to_invoice_id'])) {
                $stats['converted_count']++;
            }
        }
        $data['stats'] = $stats;

        return view('sales_orders/index', $data);
    }

    public function create()
    {
        $quotationId = $this->request->getGet('quotation_id');
        $quotation = null;
        if ($quotationId) {
            $quotation = $this->quotationModel->getQuotationById($quotationId);
        }

        $data['customers'] = $this->customerModel->where('status', 'active')->findAll();
        $data['products'] = $this->productModel->getProductsWithCategory();
        $data['taxes'] = $this->taxModel->where('status', 'Active')->findAll();
        $data['agents'] = $this->agentModel->findAll();
        $data['transports'] = $this->transportModel->orderBy('transport_name', 'ASC')->findAll();
        $data['order_number'] = $this->orderModel->generateOrderNumber();
        $data['title'] = 'Create Sales Order';
        $data['order'] = null;
        $data['quotation'] = $quotation;
        $data['preselected_customer_id'] = (int) ($this->request->getGet('customer_id') ?? 0);

        return view('sales_orders/form', $data);
    }

    public function store()
    {
        $db = \Config\Database::connect();
        $db->transStart();

        $orderData = [
            'customer_id' => $this->request->getPost('customer_id'),
            'quotation_id' => $this->request->getPost('quotation_id') ?: null,
            'agent_id' => $this->request->getPost('agent_id') ?: null,
            'agent_commission_percent' => $this->request->getPost('agent_commission_percent') ?? 0,
            'sales_order_number' => $this->request->getPost('sales_order_number'),
            'order_date' => $this->request->getPost('order_date'),
            'shipment_date' => $this->request->getPost('shipment_date') ?: null,
            'reference_number' => $this->request->getPost('reference_number'),
            'selection_type' => $this->request->getPost('selection_type') ?: null,
            'transport_name' => $this->request->getPost('transport_name'),
            'waybill_number' => $this->request->getPost('waybill_number'),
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

        $rawItems = $this->request->getPost('items') ?? [];
        $items = [];
        foreach ($rawItems as $item) {
            $hasProduct = !empty($item['product_id']);
            $hasDesc = !empty(trim($item['description'] ?? ''));
            $qty = floatval($item['quantity'] ?? 0);
            if (($hasProduct || $hasDesc) && $qty > 0) {
                $items[] = $item;
            }
        }

        if (empty($items)) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', 'Please add at least one line item with quantity.');
        }
        $totals = $this->calculateOrderTotals($items, $orderData);
        $orderData['subtotal'] = $totals['subtotal'];
        $orderData['tax_amount'] = $totals['tax_amount'];
        $orderData['total_amount'] = $totals['total_amount'];

        if (!$this->orderModel->insert($orderData)) {
            return redirect()->back()->withInput()->with('errors', $this->orderModel->errors());
        }

        $orderId = $this->orderModel->getInsertID();

        foreach ($items as $item) {
            $this->itemModel->insert([
                'sales_order_id' => $orderId,
                'product_id' => $item['product_id'] ?: null,
                'description' => $item['description'],
                'hsn_code' => $item['hsn_code'],
                'quantity' => $item['quantity'],
                'rate' => $item['rate'],
                'tax_percentage' => $item['tax_percentage'],
                'amount' => $item['quantity'] * $item['rate']
            ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', 'Failed to create sales order.');
        }

        $quotationId = $this->request->getPost('quotation_id');
        if (!empty($quotationId)) {
            $this->quotationModel->markConvertedToSo((int) $quotationId, $orderId);
            if (function_exists('zoho_auto_sync')) {
                zoho_auto_sync('quotations', (int) $quotationId, 'UPDATE');
            }
        }

        if (function_exists('zoho_auto_sync')) {
            zoho_auto_sync('sales_orders', (int) $orderId, 'CREATE');
        }

        return redirect()->to('sales_orders/view/' . $orderId)->with('success', 'Sales Order created successfully.');
    }

    public function view($id)
    {
        $data['order'] = $this->orderModel->getOrderById($id);
        if (!$data['order']) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(404)->setJSON(['error' => 'Order not found.']);
            }
            return redirect()->to('sales_orders')->with('error', 'Order not found.');
        }

        if ($data['order']['agent_id']) {
            $data['agent'] = $this->agentModel->find($data['order']['agent_id']);
        }

        $data['title'] = 'Sales Order #' . $data['order']['sales_order_number'];

        // AJAX request for side panel view
        if ($this->request->isAJAX() || $this->request->getGet('ajax') == 1) {
            return view('sales_orders/detail_pane', $data);
        }

        $data['is_single'] = ($this->request->getGet('mode') === 'single');

        return view('sales_orders/view', $data);
    }

    public function edit($id)
    {
        $data['order'] = $this->orderModel->getOrderById($id);
        if (!$data['order']) {
            return redirect()->to('sales_orders')->with('error', 'Order not found.');
        }

        if (!empty($data['order']['converted_to_invoice_id']) || $data['order']['status'] == 'Closed') {
            return redirect()->to('sales_orders/view/' . $id)->with('error', 'Cannot edit a sales order that has already been converted to an invoice.');
        }

        $data['customers'] = $this->customerModel->where('status', 'active')->findAll();
        $data['agents'] = $this->agentModel->findAll();
        $data['transports'] = $this->transportModel->orderBy('transport_name', 'ASC')->findAll();
        $data['products'] = $this->productModel->getProductsWithCategory();
        $data['taxes'] = $this->taxModel->where('status', 'Active')->findAll();
        $data['title'] = 'Edit Sales Order #' . $data['order']['sales_order_number'];

        return view('sales_orders/form', $data);
    }

    public function update($id)
    {
        $order = $this->orderModel->find($id);
        if (!$order) {
            return redirect()->to('sales_orders')->with('error', 'Order not found.');
        }
        if (!empty($order['converted_to_invoice_id']) || $order['status'] == 'Closed') {
            return redirect()->to('sales_orders/view/' . $id)->with('error', 'Cannot edit a sales order that has already been converted to an invoice.');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $orderData = [
            'customer_id' => $this->request->getPost('customer_id'),
            'quotation_id' => $this->request->getPost('quotation_id') ?: null,
            'agent_id' => $this->request->getPost('agent_id') ?: null,
            'agent_commission_percent' => $this->request->getPost('agent_commission_percent') ?? 0,
            'order_date' => $this->request->getPost('order_date'),
            'shipment_date' => $this->request->getPost('shipment_date') ?: null,
            'reference_number' => $this->request->getPost('reference_number'),
            'selection_type' => $this->request->getPost('selection_type') ?: null,
            'transport_name' => $this->request->getPost('transport_name'),
            'waybill_number' => $this->request->getPost('waybill_number'),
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
            $qty = floatval($item['quantity'] ?? 0);
            if (($hasProduct || $hasDesc) && $qty > 0) {
                $items[] = $item;
            }
        }

        if (empty($items)) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', 'Please add at least one line item with quantity.');
        }
        $totals = $this->calculateOrderTotals($items, $orderData);
        $orderData['subtotal'] = $totals['subtotal'];
        $orderData['tax_amount'] = $totals['tax_amount'];
        $orderData['total_amount'] = $totals['total_amount'];

        $this->orderModel->update($id, $orderData);

        $this->itemModel->where('sales_order_id', $id)->delete();
        foreach ($items as $item) {
            $this->itemModel->insert([
                'sales_order_id' => $id,
                'product_id' => $item['product_id'] ?: null,
                'description' => $item['description'],
                'hsn_code' => $item['hsn_code'],
                'quantity' => $item['quantity'],
                'rate' => $item['rate'],
                'tax_percentage' => $item['tax_percentage'],
                'amount' => $item['quantity'] * $item['rate']
            ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', 'Failed to update sales order.');
        }

        if (function_exists('zoho_auto_sync')) {
            zoho_auto_sync('sales_orders', (int) $id, 'UPDATE');
        }

        return redirect()->to('sales_orders/view/' . $id)->with('success', 'Sales Order updated successfully.');
    }

    public function convertToInvoice($id)
    {
        $order = $this->orderModel->getOrderById($id);
        if (!$order) {
            return redirect()->to('sales_orders')->with('error', 'Sales Order not found.');
        }

        if (!empty($order['converted_to_invoice_id']) || $order['status'] == 'Closed') {
            if (!empty($order['converted_to_invoice_id'])) {
                return redirect()->to('invoices/view/' . $order['converted_to_invoice_id'])
                    ->with('info', 'This Sales Order has already been converted to an invoice.');
            }
            return redirect()->to('sales_orders/view/' . $id)
                ->with('error', 'This Sales Order has already been closed/converted and cannot be converted again.');
        }

        // Redirect to invoice creation page with SO id
        return redirect()->to('invoices/create?so_id=' . $id);
    }

    /**
     * Calculate subtotal, 2-decimal-rounded GST total, and grand total for a sales order.
     */
    private function calculateOrderTotals(array $items, array $orderData): array
    {
        $subtotal = 0.0;
        foreach ($items as $item) {
            $subtotal += ((float) $item['quantity']) * ((float) $item['rate']);
        }

        $discAmt = (float) ($orderData['discount_amount'] ?? 0);
        $totalDiscount = ($orderData['discount_type'] ?? 'Fixed') === 'Percentage'
            ? ($subtotal * $discAmt / 100)
            : $discAmt;

        $isInterState = !empty($orderData['is_inter_state']);
        $taxByRate = [];
        foreach ($items as $item) {
            $itemAmt = ((float) $item['quantity']) * ((float) $item['rate']);
            $itemDiscount = ($subtotal > 0) ? ($itemAmt / $subtotal * $totalDiscount) : 0;
            $rate = (float) ($item['tax_percentage'] ?? 0);
            if ($rate > 0) {
                $key = (string) $rate;
                $taxByRate[$key] = ($taxByRate[$key] ?? 0.0) + max(0.0, $itemAmt - $itemDiscount) * ($rate / 100);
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
        $shipping = (float) ($orderData['shipping_charge'] ?? 0);
        $roundoff = (float) ($orderData['roundoff_amount'] ?? 0);
        $adjAmount = (float) ($orderData['adjustment_amount'] ?? 0);
        $totalAmount = round(($subtotal - $totalDiscount) + $taxAmount + $shipping + $roundoff + $adjAmount, 2);

        return [
            'subtotal'     => round($subtotal, 2),
            'tax_amount'   => $taxAmount,
            'total_amount' => $totalAmount,
        ];
    }

    public function deleteCheck(int $id)
    {
        $order = $this->orderModel->find($id);
        if (!$order) {
            return $this->response->setJSON([
                'can_delete'   => false,
                'message'      => 'Sales Order not found.',
                'associations' => [],
            ]);
        }

        $associations = [];
        $canDelete = true;

        if (!empty($order['converted_to_invoice_id'])) {
            $canDelete = false;
            $inv = (new \App\Models\InvoiceModel())->find((int) $order['converted_to_invoice_id']);
            $associations[] = [
                'label'    => 'Converted to Invoice',
                'detail'   => $inv['invoice_number'] ?? ('#' . $order['converted_to_invoice_id']),
                'blocking' => true,
            ];
        }

        if ($canDelete && ($order['status'] ?? '') === 'Closed') {
            $canDelete = false;
            $associations[] = [
                'label'    => 'Order Status',
                'detail'   => 'Closed',
                'blocking' => true,
            ];
        }

        $soNum = $order['sales_order_number'] ?? ('#' . $id);
        $message = $canDelete
            ? "Are you sure you want to delete Sales Order {$soNum}? This action cannot be undone."
            : "Sales Order {$soNum} cannot be deleted because it has already been converted or closed.";

        return $this->response->setJSON([
            'can_delete'   => $canDelete,
            'title'        => $canDelete ? "Delete Sales Order {$soNum}" : "Cannot Delete Sales Order {$soNum}",
            'message'      => $message,
            'associations' => $associations,
        ]);
    }

    public function delete($id)
    {
        $order = $this->orderModel->find($id);
        if (!$order) {
            return redirect()->to('sales_orders')->with('error', 'Order not found.');
        }

        if (!empty($order['converted_to_invoice_id']) || $order['status'] == 'Closed') {
            return redirect()->to('sales_orders/view/' . $id)->with('error', 'Cannot delete a sales order that has already been converted to an invoice.');
        }

        if (function_exists('zoho_auto_sync')) {
            zoho_auto_sync('sales_orders', (int) $id, 'DELETE');
        }

        $db = \Config\Database::connect();
        $db->transStart();
        $this->itemModel->where('sales_order_id', $id)->delete();
        $this->orderModel->delete($id);
        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->to('sales_orders')->with('error', 'Failed to delete order.');
        }


        return redirect()->to('sales_orders')->with('success', 'Sales Order deleted successfully.');
    }


    public function print($id)
    {
        $data['order'] = $this->orderModel->getOrderById($id);
        if (!$data['order'])
            return 'Order not found';

        $data['company_name'] = get_setting('app_name', 'RasiDev');
        $data['company_address'] = get_setting('company_address', '');
        $data['company_gstin'] = get_setting('company_gstin', '');
        $data['title'] = 'Sales Order ' . $data['order']['sales_order_number'];

        if ($this->request->getGet('format') !== 'html') {
            try {
                $html = view('sales_orders/print', array_merge($data, ['auto_print' => false]));
                $soDatePart = !empty($data['order']['order_date']) ? '_' . date('Y-m-d', strtotime((string) $data['order']['order_date'])) : '';
                return \App\Libraries\PdfRenderer::streamDocument('sales_order', $html, 'SalesOrder_' . $data['order']['sales_order_number'] . $soDatePart);
            } catch (\Throwable $e) {
                log_message('error', 'Sales Order PDF generation error: ' . $e->getMessage());
            }
        }

        return view('sales_orders/print', $data);
    }
}
