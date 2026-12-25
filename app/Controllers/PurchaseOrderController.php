<?php

namespace App\Controllers;

use App\Models\PurchaseOrderModel;
use App\Models\PurchaseOrderItemModel;
use App\Models\VendorModel;
use App\Models\ProductModel;
use App\Models\TaxModel;
use App\Models\BillModel;
use App\Models\BillItemModel;

class PurchaseOrderController extends BaseController
{
    protected $poModel;
    protected $itemModel;
    protected $vendorModel;
    protected $productModel;
    protected $taxModel;

    public const MANUAL_STATUSES = [
        'Draft',
        'Issued',
        'Approved',
        'Partially Received',
        'Cancelled',
    ];

    public const ALL_STATUSES = [
        'Draft',
        'Issued',
        'Approved',
        'Partially Received',
        'Billed',
        'Cancelled',
    ];

    public function __construct()
    {
        $this->poModel      = new PurchaseOrderModel();
        $this->itemModel    = new PurchaseOrderItemModel();
        $this->vendorModel  = new VendorModel();
        $this->productModel = new ProductModel();
        $this->taxModel     = new TaxModel();
    }

    public function index()
    {
        $filters = [
            'search'    => $this->request->getGet('search'),
            'status'    => $this->request->getGet('status'),
            'vendor_id' => $this->request->getGet('vendor_id'),
            'date_from' => $this->request->getGet('date_from'),
            'date_to'   => $this->request->getGet('date_to'),
        ];

        $orders = $this->poModel->getFilteredOrders($filters);

        $stats = [
            'total_count'  => count($orders),
            'total_amount' => 0.0,
            'open_count'   => 0,
            'billed_count' => 0,
        ];
        foreach ($orders as $o) {
            $stats['total_amount'] += (float) ($o['total_amount'] ?? 0);
            $st = $o['status'] ?? 'Draft';
            if ($st === 'Billed') {
                $stats['billed_count']++;
            } elseif (in_array($st, ['Draft', 'Issued', 'Approved', 'Partially Received'], true)) {
                $stats['open_count']++;
            }
        }

        return view('purchase_orders/index', [
            'title'   => 'Purchase Orders',
            'orders'  => $orders,
            'vendors' => $this->vendorModel->where('status', 'active')->orderBy('name', 'ASC')->findAll(),
            'filters' => $filters,
            'stats'   => $stats,
        ]);
    }

    public function create()
    {
        return view('purchase_orders/form', [
            'title'     => 'New Purchase Order',
            'po'        => null,
            'po_number' => $this->poModel->generatePoNumber(),
            'vendors'   => $this->getVendorsWithLocation(),
            'products'  => $this->productModel->getProductsWithCategory(),
            'taxes'     => $this->taxModel->where('status', 'Active')->orderBy('percentage', 'ASC')->findAll(),
        ]);
    }

    public function store()
    {
        $vendorId = (int) ($this->request->getPost('vendor_id') ?? 0);
        if ($vendorId <= 0) {
            return redirect()->back()->withInput()->with('error', 'Please select a vendor.');
        }

        $parsed = $this->parseLineItemsAndTotals();
        if (isset($parsed['error'])) {
            return redirect()->back()->withInput()->with('error', $parsed['error']);
        }

        $status = trim((string) ($this->request->getPost('status') ?? 'Draft'));
        if (!in_array($status, self::MANUAL_STATUSES, true)) {
            $status = 'Draft';
        }

        $poNumber = trim((string) $this->request->getPost('purchase_order_number'));
        if ($poNumber === '') {
            $poNumber = $this->poModel->generatePoNumber();
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $this->poModel->insert([
            'purchase_order_number' => $poNumber,
            'vendor_id'             => $vendorId,
            'order_date'            => $this->request->getPost('order_date') ?: date('Y-m-d'),
            'delivery_date'         => $this->request->getPost('delivery_date') ?: null,
            'reference_number'      => trim((string) $this->request->getPost('reference_number')) ?: null,
            'status'                => $status,
            'is_inter_state'        => $parsed['is_inter_state'],
            'subtotal'              => $parsed['subtotal'],
            'discount_amount'       => $parsed['discount_amount'],
            'discount_type'         => $parsed['discount_type'],
            'shipping_charge'       => $parsed['shipping_charge'],
            'cgst_amount'           => $parsed['cgst_amount'],
            'sgst_amount'           => $parsed['sgst_amount'],
            'igst_amount'           => $parsed['igst_amount'],
            'tax_amount'            => $parsed['tax_amount'],
            'roundoff_amount'       => $parsed['roundoff_amount'],
            'adjustment_label'      => $parsed['adjustment_label'],
            'adjustment_amount'     => $parsed['adjustment_amount'],
            'total_amount'          => $parsed['total_amount'],
            'notes'                 => trim((string) $this->request->getPost('notes')) ?: null,
            'terms'                 => trim((string) $this->request->getPost('terms')) ?: null,
            'created_by'            => session('user_id'),
        ]);

        $poId = (int) $this->poModel->getInsertID();
        foreach ($parsed['items'] as $item) {
            $item['purchase_order_id'] = $poId;
            $this->itemModel->insert($item);
        }

        $db->transComplete();
        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', 'Failed to save purchase order.');
        }

        return redirect()->to('purchase_orders/view/' . $poId)->with('success', 'Purchase Order created successfully.');
    }

    public function view($id)
    {
        $po = $this->poModel->getOrderById((int) $id);
        if (!$po) {
            return redirect()->to('purchase_orders')->with('error', 'Purchase Order not found.');
        }

        return view('purchase_orders/view', [
            'title' => 'Purchase Order ' . $po['purchase_order_number'],
            'po'    => $po,
        ]);
    }

    public function edit($id)
    {
        $po = $this->poModel->getOrderById((int) $id);
        if (!$po) {
            return redirect()->to('purchase_orders')->with('error', 'Purchase Order not found.');
        }
        if (!empty($po['converted_to_bill_id']) || ($po['status'] ?? '') === 'Billed') {
            return redirect()->to('purchase_orders/view/' . $id)->with('error', 'Cannot edit a Purchase Order that has already been converted to a Bill.');
        }

        return view('purchase_orders/form', [
            'title'     => 'Edit Purchase Order ' . $po['purchase_order_number'],
            'po'        => $po,
            'po_number' => $po['purchase_order_number'],
            'vendors'   => $this->getVendorsWithLocation(),
            'products'  => $this->productModel->getProductsWithCategory(),
            'taxes'     => $this->taxModel->where('status', 'Active')->orderBy('percentage', 'ASC')->findAll(),
        ]);
    }

    public function update($id)
    {
        $id = (int) $id;
        $existing = $this->poModel->find($id);
        if (!$existing) {
            return redirect()->to('purchase_orders')->with('error', 'Purchase Order not found.');
        }
        if (!empty($existing['converted_to_bill_id']) || ($existing['status'] ?? '') === 'Billed') {
            return redirect()->to('purchase_orders/view/' . $id)->with('error', 'Cannot edit a Purchase Order that has already been converted to a Bill.');
        }

        $vendorId = (int) ($this->request->getPost('vendor_id') ?? 0);
        if ($vendorId <= 0) {
            return redirect()->back()->withInput()->with('error', 'Please select a vendor.');
        }

        $parsed = $this->parseLineItemsAndTotals();
        if (isset($parsed['error'])) {
            return redirect()->back()->withInput()->with('error', $parsed['error']);
        }

        $status = trim((string) ($this->request->getPost('status') ?? ($existing['status'] ?? 'Draft')));
        if (!in_array($status, self::MANUAL_STATUSES, true)) {
            $status = $existing['status'] ?? 'Draft';
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $this->poModel->update($id, [
            'purchase_order_number' => trim((string) $this->request->getPost('purchase_order_number')) ?: $existing['purchase_order_number'],
            'vendor_id'             => $vendorId,
            'order_date'            => $this->request->getPost('order_date') ?: $existing['order_date'],
            'delivery_date'         => $this->request->getPost('delivery_date') ?: null,
            'reference_number'      => trim((string) $this->request->getPost('reference_number')) ?: null,
            'status'                => $status,
            'is_inter_state'        => $parsed['is_inter_state'],
            'subtotal'              => $parsed['subtotal'],
            'discount_amount'       => $parsed['discount_amount'],
            'discount_type'         => $parsed['discount_type'],
            'shipping_charge'       => $parsed['shipping_charge'],
            'cgst_amount'           => $parsed['cgst_amount'],
            'sgst_amount'           => $parsed['sgst_amount'],
            'igst_amount'           => $parsed['igst_amount'],
            'tax_amount'            => $parsed['tax_amount'],
            'roundoff_amount'       => $parsed['roundoff_amount'],
            'adjustment_label'      => $parsed['adjustment_label'],
            'adjustment_amount'     => $parsed['adjustment_amount'],
            'total_amount'          => $parsed['total_amount'],
            'notes'                 => trim((string) $this->request->getPost('notes')) ?: null,
            'terms'                 => trim((string) $this->request->getPost('terms')) ?: null,
            'updated_by'            => session('user_id'),
        ]);

        $this->itemModel->where('purchase_order_id', $id)->delete();
        foreach ($parsed['items'] as $item) {
            $item['purchase_order_id'] = $id;
            $this->itemModel->insert($item);
        }

        $db->transComplete();
        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', 'Failed to update purchase order.');
        }

        return redirect()->to('purchase_orders/view/' . $id)->with('success', 'Purchase Order updated successfully.');
    }

    public function updateStatus($id)
    {
        $id = (int) $id;
        $po = $this->poModel->find($id);
        if (!$po) {
            return redirect()->to('purchase_orders')->with('error', 'Purchase Order not found.');
        }
        if (!empty($po['converted_to_bill_id']) || ($po['status'] ?? '') === 'Billed') {
            return redirect()->back()->with('error', 'Cannot change status of a Purchase Order that has already been converted to a Bill.');
        }

        $status = trim((string) $this->request->getPost('status'));
        if (!in_array($status, self::MANUAL_STATUSES, true)) {
            return redirect()->back()->with('error', 'Invalid status selected.');
        }

        $this->poModel->update($id, [
            'status'     => $status,
            'updated_by' => session('user_id'),
        ]);

        return redirect()->back()->with('success', 'Purchase Order status updated to "' . $status . '".');
    }

    public function convertToBill($id)
    {
        $id = (int) $id;
        $po = $this->poModel->getOrderById($id);
        if (!$po) {
            return redirect()->to('purchase_orders')->with('error', 'Purchase Order not found.');
        }
        if (!empty($po['converted_to_bill_id'])) {
            return redirect()->to('bills/view/' . $po['converted_to_bill_id'])
                ->with('info', 'This Purchase Order has already been converted to Bill.');
        }
        if (($po['status'] ?? '') === 'Cancelled') {
            return redirect()->back()->with('error', 'Cannot convert a cancelled Purchase Order to a Bill.');
        }

        $billModel     = new BillModel();
        $billItemModel = new BillItemModel();

        $db = \Config\Database::connect();
        $db->transStart();

        $billNumber = $billModel->generateBillNumber();
        $billModel->insert([
            'vendor_id'         => (int) $po['vendor_id'],
            'bill_number'       => $billNumber,
            'bill_date'         => date('Y-m-d'),
            'due_date'          => $po['delivery_date'] ?: date('Y-m-d', strtotime('+30 days')),
            'reference_number'  => $po['purchase_order_number'],
            'status'            => 'Draft',
            'is_inter_state'    => (int) ($po['is_inter_state'] ?? 0),
            'subtotal'          => (float) $po['subtotal'],
            'discount_amount'   => (float) $po['discount_amount'],
            'discount_type'     => $po['discount_type'] ?? 'Fixed',
            'shipping_charge'   => (float) $po['shipping_charge'],
            'tax_amount'        => (float) $po['tax_amount'],
            'roundoff_amount'   => (float) $po['roundoff_amount'],
            'adjustment_label'  => $po['adjustment_label'] ?? 'Adjustment',
            'adjustment_amount' => (float) ($po['adjustment_amount'] ?? 0),
            'total_amount'      => (float) $po['total_amount'],
            'paid_amount'       => 0.00,
            'balance'           => (float) $po['total_amount'],
            'notes'             => $po['notes'],
            'created_by'        => session('user_id'),
        ]);

        $billId = (int) $billModel->getInsertID();
        $isInterState = !empty($po['is_inter_state']);

        foreach (($po['items'] ?? []) as $item) {
            $taxPct = (float) ($item['tax_percentage'] ?? 0);
            $billItemModel->insert([
                'bill_id'        => $billId,
                'product_id'     => !empty($item['product_id']) ? (int) $item['product_id'] : null,
                'description'    => $item['description'],
                'hsn_code'       => $item['hsn_code'] ?? null,
                'quantity'       => (float) $item['quantity'],
                'rate'           => (float) $item['rate'],
                'tax_percentage' => $taxPct,
                'cgst_rate'      => $isInterState ? 0 : round($taxPct / 2, 2),
                'sgst_rate'      => $isInterState ? 0 : round($taxPct / 2, 2),
                'igst_rate'      => $isInterState ? $taxPct : 0,
                'amount'         => (float) $item['amount'],
            ]);
        }

        $this->poModel->update($id, [
            'status'               => 'Billed',
            'converted_to_bill_id' => $billId,
            'updated_by'           => session('user_id'),
        ]);

        $db->transComplete();
        if ($db->transStatus() === false) {
            return redirect()->back()->with('error', 'Failed to convert Purchase Order to Bill.');
        }

        return redirect()->to('bills/edit/' . $billId)
            ->with('success', 'Draft Bill created from Purchase Order ' . $po['purchase_order_number'] . '. Please review and save.');
    }

    public function print($id)
    {
        $po = $this->poModel->getOrderById((int) $id);
        if (!$po) {
            return 'Purchase Order not found.';
        }

        return view('purchase_orders/print', [
            'title'           => 'Purchase Order ' . $po['purchase_order_number'],
            'po'              => $po,
            'company_name'    => get_setting('app_name', 'Rasi Handloom Textiles'),
            'company_address' => get_setting('company_address', ''),
            'company_gstin'   => get_setting('company_gstin', ''),
            'auto_print'      => $this->request->getGet('auto_print') !== '0',
        ]);
    }

    public function deleteCheck(int $id)
    {
        $po = $this->poModel->find($id);
        if (!$po) {
            return $this->response->setStatusCode(404)->setJSON([
                'can_delete'   => false,
                'message'      => 'Purchase Order not found.',
                'associations' => [],
            ]);
        }

        $associations = [];
        $canDelete = true;

        if (!empty($po['converted_to_bill_id'])) {
            $canDelete = false;
            $bill = (new BillModel())->find((int) $po['converted_to_bill_id']);
            $associations[] = [
                'label'    => 'Converted to Bill',
                'detail'   => $bill['bill_number'] ?? ('#' . $po['converted_to_bill_id']),
                'blocking' => true,
            ];
        } elseif (($po['status'] ?? '') === 'Billed') {
            $canDelete = false;
            $associations[] = [
                'label'    => 'Status',
                'detail'   => 'Billed',
                'blocking' => true,
            ];
        }

        $poNum = $po['purchase_order_number'] ?? ('#' . $id);
        return $this->response->setJSON([
            'can_delete'   => $canDelete,
            'title'        => $canDelete ? "Delete Purchase Order {$poNum}" : "Cannot Delete Purchase Order {$poNum}",
            'message'      => $canDelete
                ? "Are you sure you want to delete Purchase Order {$poNum}? This action cannot be undone."
                : "Purchase Order {$poNum} cannot be deleted because it has already been billed.",
            'associations' => $associations,
        ]);
    }

    public function delete($id)
    {
        $id = (int) $id;
        $po = $this->poModel->find($id);
        if (!$po) {
            return redirect()->to('purchase_orders')->with('error', 'Purchase Order not found.');
        }
        if (!empty($po['converted_to_bill_id']) || ($po['status'] ?? '') === 'Billed') {
            return redirect()->to('purchase_orders/view/' . $id)->with('error', 'Cannot delete a Purchase Order that has already been billed.');
        }

        $db = \Config\Database::connect();
        $db->transStart();
        $this->itemModel->where('purchase_order_id', $id)->delete();
        $this->poModel->delete($id);
        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->to('purchase_orders')->with('error', 'Failed to delete Purchase Order.');
        }

        return redirect()->to('purchase_orders')->with('success', 'Purchase Order deleted successfully.');
    }

    private function getVendorsWithLocation(): array
    {
        return $this->vendorModel
            ->select('vendors.*, MAX(addresses.city) as city, MAX(states.name) as state_name')
            ->join('addresses', "addresses.owner_id = vendors.id AND addresses.owner_type = 'vendor' AND addresses.address_type = 'billing'", 'left')
            ->join('states', 'states.id = addresses.state_id', 'left')
            ->where('vendors.status', 'active')
            ->groupBy('vendors.id')
            ->orderBy('vendors.name', 'ASC')
            ->findAll();
    }

    private function parseLineItemsAndTotals(): array
    {
        $rawItems = $this->request->getPost('items') ?? [];
        $items = [];
        $lastIdx = count($rawItems) - 1;
        foreach (array_values($rawItems) as $idx => $item) {
            $hasProduct = !empty($item['product_id']) || trim((string) ($item['description'] ?? '')) !== '';
            $qty  = (float) ($item['quantity'] ?? 0);
            $rate = (float) ($item['rate'] ?? 0);
            if (!$hasProduct && $idx === $lastIdx && $qty <= 0 && $rate <= 0) {
                continue;
            }
            if (!$hasProduct) {
                continue;
            }
            if ($qty <= 0 || $rate <= 0) {
                return ['error' => 'Each line item must have Quantity and Rate greater than zero.'];
            }
            $items[] = $item;
        }

        if (empty($items)) {
            return ['error' => 'Please add at least one valid line item with quantity and rate.'];
        }

        $subtotal = 0.0;
        foreach ($items as $item) {
            $subtotal += ((float) $item['quantity']) * ((float) $item['rate']);
        }
        $subtotal = round($subtotal, 2);

        $discountAmount = (float) ($this->request->getPost('discount_amount') ?? 0);
        $discountType   = ($this->request->getPost('discount_type') ?? 'Fixed') === 'Percentage' ? 'Percentage' : 'Fixed';
        $totalDiscount  = $discountType === 'Percentage' ? ($subtotal * $discountAmount / 100) : $discountAmount;

        $isInterState = !empty($this->request->getPost('is_inter_state')) ? 1 : 0;
        $taxByRate = [];
        $preparedItems = [];

        foreach ($items as $item) {
            $qty    = (float) $item['quantity'];
            $rate   = (float) $item['rate'];
            $taxPct = (float) ($item['tax_percentage'] ?? 0);
            $lineBase = round($qty * $rate, 2);
            $itemDiscount = ($subtotal > 0) ? ($lineBase / $subtotal * $totalDiscount) : 0;
            $taxableVal = max(0.0, $lineBase - $itemDiscount);
            $lineTax = ($taxPct > 0) ? round($taxableVal * $taxPct / 100, 2) : 0.0;

            if ($taxPct > 0) {
                $k = (string) $taxPct;
                $taxByRate[$k] = ($taxByRate[$k] ?? 0.0) + ($taxableVal * ($taxPct / 100));
            }

            $preparedItems[] = [
                'product_id'     => !empty($item['product_id']) ? (int) $item['product_id'] : null,
                'description'    => trim((string) $item['description']),
                'hsn_code'       => trim((string) ($item['hsn_code'] ?? '')) ?: null,
                'quantity'       => $qty,
                'rate'           => $rate,
                'tax_percentage' => $taxPct,
                'cgst_rate'      => $isInterState ? 0 : round($taxPct / 2, 2),
                'sgst_rate'      => $isInterState ? 0 : round($taxPct / 2, 2),
                'igst_rate'      => $isInterState ? $taxPct : 0,
                'amount'         => round($lineBase + $lineTax, 2),
            ];
        }

        $taxAmount  = 0.0;
        $cgstAmount = 0.0;
        $sgstAmount = 0.0;
        $igstAmount = 0.0;
        foreach ($taxByRate as $rateTax) {
            if ($isInterState) {
                $igst = round($rateTax, 2);
                $igstAmount += $igst;
                $taxAmount += $igst;
            } else {
                $half = round($rateTax / 2, 2);
                $cgstAmount += $half;
                $sgstAmount += $half;
                $taxAmount += $half + $half;
            }
        }
        $taxAmount = round($taxAmount, 2);

        $shippingCharge   = (float) ($this->request->getPost('shipping_charge') ?? 0);
        $roundoffAmount   = (float) ($this->request->getPost('roundoff_amount') ?? 0);
        $adjustmentLabel  = trim((string) ($this->request->getPost('adjustment_label') ?? '')) ?: 'Adjustment';
        $adjustmentAmount = (float) ($this->request->getPost('adjustment_amount') ?? 0);
        $totalAmount      = round(max(0.0, ($subtotal - $totalDiscount) + $taxAmount + $shippingCharge + $roundoffAmount + $adjustmentAmount), 2);

        return [
            'items'             => $preparedItems,
            'is_inter_state'    => $isInterState,
            'subtotal'          => $subtotal,
            'discount_amount'   => $discountAmount,
            'discount_type'     => $discountType,
            'shipping_charge'   => $shippingCharge,
            'cgst_amount'       => round($cgstAmount, 2),
            'sgst_amount'       => round($sgstAmount, 2),
            'igst_amount'       => round($igstAmount, 2),
            'tax_amount'        => $taxAmount,
            'roundoff_amount'   => $roundoffAmount,
            'adjustment_label'  => $adjustmentLabel,
            'adjustment_amount' => $adjustmentAmount,
            'total_amount'      => $totalAmount,
        ];
    }
}
