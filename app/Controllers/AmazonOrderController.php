<?php

namespace App\Controllers;

use App\Models\AmazonOrderItemModel;
use App\Models\AmazonOrderModel;
use App\Services\Amazon\AmazonSchemaService;
use App\Services\Amazon\AmazonSpApiService;

class AmazonOrderController extends BaseController
{
    protected AmazonOrderModel $orderModel;
    protected AmazonOrderItemModel $itemModel;
    protected AmazonSpApiService $amazonService;

    public function __construct()
    {
        AmazonSchemaService::ensureTablesExist();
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

        return view('amazon_orders/view', [
            'title' => 'Amazon Order ' . $order['amazon_order_id'],
            'order' => $order,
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
