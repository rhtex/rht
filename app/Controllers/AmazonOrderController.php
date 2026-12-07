<?php

namespace App\Controllers;

use App\Models\AmazonOrderItemModel;
use App\Models\AmazonOrderModel;
use App\Models\InvoiceItemModel;
use App\Models\InvoiceModel;
use App\Services\Amazon\AmazonSpApiService;

class AmazonOrderController extends BaseController
{
    protected AmazonOrderModel $orderModel;
    protected AmazonOrderItemModel $itemModel;
    protected AmazonSpApiService $amazonService;

    public function __construct()
    {
        $this->orderModel    = new AmazonOrderModel();
        $this->itemModel     = new AmazonOrderItemModel();
        $this->amazonService = new AmazonSpApiService();
    }

    public function index()
    {
        $filters = [
            'search'              => $this->request->getGet('search'),
            'order_status'        => $this->request->getGet('order_status'),
            'processing_status'   => $this->request->getGet('processing_status'),
            'fulfillment_channel' => $this->request->getGet('fulfillment_channel'),
            'from_date'           => $this->request->getGet('from_date'),
            'to_date'             => $this->request->getGet('to_date'),
        ];

        $orders = $this->orderModel
            ->getFilteredBuilder($filters)
            ->limit(250)
            ->get()
            ->getResultArray();

        $stats = $this->orderModel->getSummaryStats();

        return view('amazon_orders/index', [
            'title'         => 'Amazon E-Commerce Orders',
            'orders'        => $orders,
            'stats'         => $stats,
            'filters'       => $filters,
            'amazonEnabled' => get_setting('amazon_enabled', '0') === '1',
            'lastSyncAt'    => get_setting('amazon_last_sync_at', ''),
        ]);
    }

    public function view(int $id)
    {
        $order = $this->orderModel->findWithItems($id);
        if (!$order) {
            return redirect()->to('amazon_orders')->with('error', 'Amazon order not found.');
        }

        $db = db_connect();
        $customers = $db->table('customers')
            ->select('id, name, contact_person')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        return view('amazon_orders/view', [
            'title'             => 'Amazon Order ' . $order['amazon_order_id'],
            'order'             => $order,
            'customers'         => $customers,
            'defaultCustomerId' => get_setting('amazon_default_customer_id', ''),
        ]);
    }

    public function updateProcessing(int $id)
    {
        $order = $this->orderModel->find($id);
        if (!$order) {
            return redirect()->to('amazon_orders')->with('error', 'Amazon order not found.');
        }

        $post           = $this->request->getPost();
        $marketplaceFee = (float) ($post['marketplace_fee'] ?? 0);
        $orderTotal     = (float) ($order['order_total'] ?? 0);
        $netPayout      = max(0, $orderTotal - $marketplaceFee);

        $this->orderModel->update($id, [
            'erp_processing_status' => trim((string) ($post['erp_processing_status'] ?? $order['erp_processing_status'])),
            'courier_name'          => trim((string) ($post['courier_name'] ?? '')) ?: null,
            'tracking_number'       => trim((string) ($post['tracking_number'] ?? '')) ?: null,
            'shipped_date'          => !empty($post['shipped_date']) ? $post['shipped_date'] : null,
            'marketplace_fee'       => $marketplaceFee,
            'net_payout'            => $netPayout,
            'notes'                 => trim((string) ($post['notes'] ?? '')) ?: null,
        ]);

        return redirect()->to("amazon_orders/view/{$id}")->with('success', 'Order processing & fulfillment details updated.');
    }

    public function sync()
    {
        $days = (int) ($this->request->getPost('days') ?: 30);
        $days = max(1, min(90, $days));

        $res = $this->amazonService->pullOrders($days);
        if ($res['success']) {
            return redirect()->to('amazon_orders')->with('success', $res['message']);
        }
        return redirect()->to('amazon_orders')->with('error', $res['message']);
    }

    public function importReport()
    {
        $file = $this->request->getFile('report_file');
        if (!$file || !$file->isValid()) {
            return redirect()->to('amazon_orders')->with('error', 'Please select a valid Amazon Order Report (.tsv, .txt, or .csv) file.');
        }

        $ext = strtolower($file->getClientExtension());
        if (!in_array($ext, ['tsv', 'txt', 'csv'], true)) {
            return redirect()->to('amazon_orders')->with('error', 'Invalid file format. Allowed formats: .tsv, .txt, .csv');
        }

        $uploadDir = WRITEPATH . 'uploads/amazon_reports';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $newName = $file->getRandomName();
        $file->move($uploadDir, $newName);
        $fullPath = $uploadDir . DIRECTORY_SEPARATOR . $newName;

        $res = $this->amazonService->importReportFile($fullPath);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }

        if ($res['success']) {
            return redirect()->to('amazon_orders')->with('success', $res['message']);
        }
        return redirect()->to('amazon_orders')->with('error', $res['message']);
    }

    public function storeManual()
    {
        $post       = $this->request->getPost();
        $amzOrderId = trim((string) ($post['amazon_order_id'] ?? ''));

        if ($amzOrderId === '') {
            return redirect()->to('amazon_orders')->with('error', 'Amazon Order ID is required.');
        }

        if ($this->orderModel->where('amazon_order_id', $amzOrderId)->first()) {
            return redirect()->to('amazon_orders')->with('error', "Amazon Order {$amzOrderId} already exists.");
        }

        $qty        = max(1, (int) ($post['quantity'] ?? 1));
        $itemPrice  = (float) ($post['item_price'] ?? 0);
        $itemTax    = (float) ($post['item_tax'] ?? 0);
        $shipping   = (float) ($post['shipping_price'] ?? 0);
        $orderTotal = ($itemPrice + $itemTax + $shipping);

        $orderId = (int) $this->orderModel->insert([
            'amazon_order_id'       => $amzOrderId,
            'purchase_date'         => !empty($post['purchase_date']) ? date('Y-m-d H:i:s', strtotime($post['purchase_date'])) : date('Y-m-d H:i:s'),
            'order_status'          => trim((string) ($post['order_status'] ?? 'Unshipped')),
            'fulfillment_channel'   => trim((string) ($post['fulfillment_channel'] ?? 'MFN')),
            'sales_channel'         => 'Amazon.in',
            'buyer_name'            => trim((string) ($post['buyer_name'] ?? '')) ?: null,
            'shipping_city'         => trim((string) ($post['shipping_city'] ?? '')) ?: null,
            'shipping_state'        => trim((string) ($post['shipping_state'] ?? '')) ?: null,
            'payment_method'        => trim((string) ($post['payment_method'] ?? 'Prepaid')),
            'order_total'           => $orderTotal,
            'currency'              => 'INR',
            'tax_total'             => $itemTax,
            'shipping_total'        => $shipping,
            'net_payout'            => $orderTotal,
            'erp_processing_status' => 'New',
        ], true);

        $this->itemModel->insert([
            'amazon_order_id_fk' => $orderId,
            'asin'               => trim((string) ($post['asin'] ?? '')) ?: null,
            'seller_sku'         => trim((string) ($post['seller_sku'] ?? '')) ?: null,
            'title'              => trim((string) ($post['title'] ?? 'Amazon Item')),
            'quantity_ordered'   => $qty,
            'item_price'         => $itemPrice,
            'item_tax'           => $itemTax,
            'shipping_price'     => $shipping,
            'line_total'         => $orderTotal,
        ]);

        return redirect()->to("amazon_orders/view/{$orderId}")->with('success', "Amazon Order {$amzOrderId} recorded.");
    }

    public function createInvoice(int $id)
    {
        $order = $this->orderModel->findWithItems($id);
        if (!$order) {
            return redirect()->to('amazon_orders')->with('error', 'Amazon order not found.');
        }

        if (!empty($order['invoice_id'])) {
            return redirect()->to('invoices/view/' . $order['invoice_id']);
        }

        $customerId = (int) ($this->request->getPost('customer_id') ?: get_setting('amazon_default_customer_id', '0'));
        if ($customerId <= 0) {
            return redirect()->to("amazon_orders/view/{$id}")->with('error', 'Please select an ERP customer to create an invoice, or set a default customer in Amazon Settings.');
        }

        $invoiceModel     = new InvoiceModel();
        $invoiceItemModel = new InvoiceItemModel();

        $invoiceNumber = method_exists($invoiceModel, 'generateInvoiceNumber')
            ? $invoiceModel->generateInvoiceNumber()
            : ('AMZ-' . date('YmdHis'));

        $orderTotal = (float) ($order['order_total'] ?? 0);
        $taxTotal   = (float) ($order['tax_total'] ?? 0);
        $shipping   = (float) ($order['shipping_total'] ?? 0);
        $discount   = (float) ($order['discount_total'] ?? 0);
        $subtotal   = max(0, $orderTotal - $taxTotal - $shipping + $discount);

        $db = db_connect();
        $db->transStart();

        $invoiceId = (int) $invoiceModel->insert([
            'customer_id'      => $customerId,
            'invoice_number'   => $invoiceNumber,
            'invoice_date'     => !empty($order['purchase_date']) ? date('Y-m-d', strtotime($order['purchase_date'])) : date('Y-m-d'),
            'due_date'         => date('Y-m-d'),
            'reference_number' => $order['amazon_order_id'],
            'transport_name'   => $order['courier_name'] ?? null,
            'waybill_number'   => $order['tracking_number'] ?? null,
            'status'           => 'Sent',
            'subtotal'         => $subtotal,
            'discount_amount'  => $discount,
            'shipping_charge'  => $shipping,
            'tax_amount'       => $taxTotal,
            'total_amount'     => $orderTotal,
            'paid_amount'      => 0.00,
            'balance'          => $orderTotal,
            'notes'            => 'Converted from Amazon Order #' . $order['amazon_order_id'] . ' (' . ($order['sales_channel'] ?? 'Amazon.in') . ')',
            'created_by'       => session('user_id') ?? 1,
        ], true);

        foreach ($order['items'] as $item) {
            $qty = max(1, (int) ($item['quantity_ordered'] ?? 1));
            $rate = round(((float) ($item['item_price'] ?? 0)) / $qty, 2);
            $invoiceItemModel->insert([
                'invoice_id'  => $invoiceId,
                'product_id'  => !empty($item['product_id']) ? (int) $item['product_id'] : null,
                'description' => trim(($item['title'] ?? 'Amazon Item') . (!empty($item['seller_sku']) ? ' [SKU: ' . $item['seller_sku'] . ']' : '')),
                'quantity'    => $qty,
                'rate'        => $rate,
                'amount'      => (float) ($item['line_total'] ?? 0),
            ]);
        }

        $this->orderModel->update($id, ['invoice_id' => $invoiceId]);
        $db->transComplete();

        if (!$db->transStatus()) {
            return redirect()->to("amazon_orders/view/{$id}")->with('error', 'Failed to create ERP invoice from Amazon order.');
        }

        return redirect()->to("invoices/view/{$invoiceId}")->with('success', "ERP Invoice {$invoiceNumber} created for Amazon Order {$order['amazon_order_id']}.");
    }

    public function delete(int $id)
    {
        $order = $this->orderModel->find($id);
        if (!$order) {
            return redirect()->to('amazon_orders')->with('error', 'Amazon order not found.');
        }

        $this->orderModel->delete($id);
        return redirect()->to('amazon_orders')->with('success', "Amazon order {$order['amazon_order_id']} deleted.");
    }
}
