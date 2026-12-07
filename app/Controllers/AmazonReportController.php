<?php

namespace App\Controllers;

use App\Services\Amazon\AmazonSchemaService;

class AmazonReportController extends BaseController
{
    public function __construct()
    {
        AmazonSchemaService::ensureTablesExist();
    }

    public function index()
    {
        $fromDate = $this->request->getGet('from_date') ?: date('Y-m-01');
        $toDate   = $this->request->getGet('to_date') ?: date('Y-m-d');
        $channel  = $this->request->getGet('fulfillment_channel') ?: '';

        $db = db_connect();

        // 1. Order Financial Summary
        $orderAgg = $db->table('amazon_orders')
            ->select("
                COUNT(*) as order_count,
                COALESCE(SUM(CASE WHEN order_status NOT IN ('Canceled', 'Cancelled') THEN order_total ELSE 0 END), 0) as gross_sales,
                COALESCE(SUM(CASE WHEN order_status NOT IN ('Canceled', 'Cancelled') THEN tax_total ELSE 0 END), 0) as tax_total,
                COALESCE(SUM(CASE WHEN order_status NOT IN ('Canceled', 'Cancelled') THEN shipping_total ELSE 0 END), 0) as shipping_total,
                COALESCE(SUM(CASE WHEN order_status NOT IN ('Canceled', 'Cancelled') THEN discount_total ELSE 0 END), 0) as discount_total,
                COALESCE(SUM(CASE WHEN order_status NOT IN ('Canceled', 'Cancelled') THEN marketplace_fee ELSE 0 END), 0) as marketplace_fee,
                COALESCE(SUM(CASE WHEN order_status NOT IN ('Canceled', 'Cancelled') THEN net_payout ELSE 0 END), 0) as net_payout
            ")
            ->where('DATE(purchase_date) >=', $fromDate)
            ->where('DATE(purchase_date) <=', $toDate);

        if ($channel !== '') {
            $orderAgg->where('fulfillment_channel', $channel);
        }
        $salesSummary = $orderAgg->get()->getRowArray() ?: [];

        // 2. Credit Notes / Refunds Summary
        $cnSummary = $db->table('amazon_credit_notes')
            ->select("
                COUNT(*) as cn_count,
                COALESCE(SUM(CASE WHEN status != 'Cancelled' THEN refund_amount ELSE 0 END), 0) as total_refunds,
                COALESCE(SUM(CASE WHEN status != 'Cancelled' THEN tax_amount ELSE 0 END), 0) as refund_tax
            ")
            ->where('credit_note_date >=', $fromDate)
            ->where('credit_note_date <=', $toDate)
            ->get()
            ->getRowArray() ?: [];

        // 3. Fulfillment Channel Breakdown
        $channelRows = $db->table('amazon_orders')
            ->select("fulfillment_channel, COUNT(*) as orders, COALESCE(SUM(order_total), 0) as sales, COALESCE(SUM(net_payout), 0) as payout")
            ->where('DATE(purchase_date) >=', $fromDate)
            ->where('DATE(purchase_date) <=', $toDate)
            ->whereNotIn('order_status', ['Canceled', 'Cancelled'])
            ->groupBy('fulfillment_channel')
            ->get()
            ->getResultArray();

        // 4. Top SKUs
        $skuBuilder = $db->table('amazon_order_items aoi')
            ->select("COALESCE(NULLIF(aoi.seller_sku, ''), 'UNMAPPED') as sku, MAX(aoi.asin) as asin, MAX(aoi.title) as title, SUM(aoi.quantity_ordered) as qty_sold, SUM(aoi.line_total) as revenue, SUM(aoi.item_tax) as tax")
            ->join('amazon_orders ao', 'ao.id = aoi.amazon_order_id_fk', 'inner')
            ->where('DATE(ao.purchase_date) >=', $fromDate)
            ->where('DATE(ao.purchase_date) <=', $toDate)
            ->whereNotIn('ao.order_status', ['Canceled', 'Cancelled']);
        if ($channel !== '') {
            $skuBuilder->where('ao.fulfillment_channel', $channel);
        }
        $topSkus = $skuBuilder
            ->groupBy('aoi.seller_sku')
            ->orderBy('revenue', 'DESC')
            ->limit(25)
            ->get()
            ->getResultArray();

        // 5. State-wise GST & Sales Breakdown
        $stateBuilder = $db->table('amazon_orders')
            ->select("COALESCE(NULLIF(shipping_state, ''), 'Unspecified') as state_name, COUNT(*) as orders, COALESCE(SUM(order_total), 0) as gross_sales, COALESCE(SUM(tax_total), 0) as tax_total")
            ->where('DATE(purchase_date) >=', $fromDate)
            ->where('DATE(purchase_date) <=', $toDate)
            ->whereNotIn('order_status', ['Canceled', 'Cancelled']);
        if ($channel !== '') {
            $stateBuilder->where('fulfillment_channel', $channel);
        }
        $stateRows = $stateBuilder
            ->groupBy('state_name')
            ->orderBy('gross_sales', 'DESC')
            ->get()
            ->getResultArray();

        return view('amazon_reports/index', [
            'title'        => 'Amazon Reports & Analytics',
            'fromDate'     => $fromDate,
            'toDate'       => $toDate,
            'channel'      => $channel,
            'salesSummary' => $salesSummary,
            'cnSummary'    => $cnSummary,
            'channelRows'  => $channelRows,
            'topSkus'      => $topSkus,
            'stateRows'    => $stateRows,
        ]);
    }

    public function exportCsv()
    {
        $type     = $this->request->getGet('type') ?: 'orders';
        $fromDate = $this->request->getGet('from_date') ?: date('Y-m-01');
        $toDate   = $this->request->getGet('to_date') ?: date('Y-m-d');
        $db       = db_connect();

        $filename = "amazon_{$type}_{$fromDate}_to_{$toDate}.csv";
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');

        if ($type === 'sku') {
            fputcsv($out, ['SKU', 'ASIN', 'Title', 'Qty Sold', 'Gross Revenue', 'Tax']);
            $rows = $db->table('amazon_order_items aoi')
                ->select("COALESCE(NULLIF(aoi.seller_sku, ''), 'UNMAPPED') as sku, MAX(aoi.asin) as asin, MAX(aoi.title) as title, SUM(aoi.quantity_ordered) as qty_sold, SUM(aoi.line_total) as revenue, SUM(aoi.item_tax) as tax")
                ->join('amazon_orders ao', 'ao.id = aoi.amazon_order_id_fk', 'inner')
                ->where('DATE(ao.purchase_date) >=', $fromDate)
                ->where('DATE(ao.purchase_date) <=', $toDate)
                ->whereNotIn('ao.order_status', ['Canceled', 'Cancelled'])
                ->groupBy('aoi.seller_sku')
                ->orderBy('revenue', 'DESC')
                ->get()
                ->getResultArray();
            foreach ($rows as $r) {
                fputcsv($out, [$r['sku'], $r['asin'], $r['title'], $r['qty_sold'], $r['revenue'], $r['tax']]);
            }
        } elseif ($type === 'state') {
            fputcsv($out, ['State', 'Orders', 'Gross Sales', 'Tax Total']);
            $rows = $db->table('amazon_orders')
                ->select("COALESCE(NULLIF(shipping_state, ''), 'Unspecified') as state_name, COUNT(*) as orders, COALESCE(SUM(order_total), 0) as gross_sales, COALESCE(SUM(tax_total), 0) as tax_total")
                ->where('DATE(purchase_date) >=', $fromDate)
                ->where('DATE(purchase_date) <=', $toDate)
                ->whereNotIn('order_status', ['Canceled', 'Cancelled'])
                ->groupBy('state_name')
                ->orderBy('gross_sales', 'DESC')
                ->get()
                ->getResultArray();
            foreach ($rows as $r) {
                fputcsv($out, [$r['state_name'], $r['orders'], $r['gross_sales'], $r['tax_total']]);
            }
        } elseif ($type === 'credit_notes') {
            fputcsv($out, ['Credit Note #', 'Date', 'Amazon Order ID', 'Return Type', 'Buyer', 'Status', 'Subtotal', 'Tax', 'Restocking Fee', 'Refund Amount']);
            $rows = $db->table('amazon_credit_notes')
                ->where('credit_note_date >=', $fromDate)
                ->where('credit_note_date <=', $toDate)
                ->orderBy('credit_note_date', 'DESC')
                ->get()
                ->getResultArray();
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['credit_note_number'], $r['credit_note_date'], $r['amazon_order_id'],
                    $r['return_type'], $r['buyer_name'], $r['status'],
                    $r['subtotal'], $r['tax_amount'], $r['restocking_fee'], $r['refund_amount'],
                ]);
            }
        } else {
            fputcsv($out, ['Amazon Order ID', 'Purchase Date', 'Status', 'Processing', 'Channel', 'Buyer', 'City', 'State', 'Total', 'Tax', 'Amazon Fee', 'Net Payout']);
            $rows = $db->table('amazon_orders')
                ->where('DATE(purchase_date) >=', $fromDate)
                ->where('DATE(purchase_date) <=', $toDate)
                ->orderBy('purchase_date', 'DESC')
                ->get()
                ->getResultArray();
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['amazon_order_id'], $r['purchase_date'], $r['order_status'], $r['erp_processing_status'],
                    $r['fulfillment_channel'], $r['buyer_name'], $r['shipping_city'], $r['shipping_state'],
                    $r['order_total'], $r['tax_total'], $r['marketplace_fee'], $r['net_payout'],
                ]);
            }
        }

        fclose($out);
        exit;
    }
}
