<?php

namespace App\Controllers;

use App\Models\AmazonProductModel;
use App\Services\Amazon\AmazonSchemaService;

class AmazonProductController extends BaseController
{
    protected AmazonProductModel $productModel;

    public function __construct()
    {
        AmazonSchemaService::ensureTablesExist();
        $this->productModel = new AmazonProductModel();
    }

    public function index()
    {
        $filters = [
            'search'           => $this->request->getGet('search'),
            'fulfillment_type' => $this->request->getGet('fulfillment_type'),
            'listing_status'   => $this->request->getGet('listing_status'),
        ];

        return view('amazon_products/index', [
            'title'    => 'Amazon Products & Catalog',
            'products' => $this->productModel->getFiltered($filters),
            'stats'    => $this->productModel->getSummaryStats(),
            'filters'  => $filters,
        ]);
    }

    public function save()
    {
        $post      = $this->request->getPost();
        $id        = (int) ($post['id'] ?? 0);
        $sellerSku = trim((string) ($post['seller_sku'] ?? ''));
        $title     = trim((string) ($post['title'] ?? ''));

        if ($sellerSku === '' || $title === '') {
            return redirect()->to('amazon_products')->with('error', 'Seller SKU and Product Title are required.');
        }

        $dup = $this->productModel->where('seller_sku', $sellerSku);
        if ($id > 0) {
            $dup->where('id !=', $id);
        }
        if ($dup->first()) {
            return redirect()->to('amazon_products')->with('error', "Seller SKU '{$sellerSku}' already exists in Amazon catalog.");
        }

        $stockQty      = (int) ($post['stock_qty'] ?? 0);
        $listingStatus = trim((string) ($post['listing_status'] ?? 'Active'));
        if ($stockQty <= 0 && $listingStatus === 'Active' && !empty($post['auto_oos'])) {
            $listingStatus = 'Out of Stock';
        }

        $data = [
            'seller_sku'       => $sellerSku,
            'asin'             => trim((string) ($post['asin'] ?? '')) ?: null,
            'fnsku'            => trim((string) ($post['fnsku'] ?? '')) ?: null,
            'title'            => $title,
            'brand'            => trim((string) ($post['brand'] ?? '')) ?: null,
            'category'         => trim((string) ($post['category'] ?? '')) ?: null,
            'fulfillment_type' => trim((string) ($post['fulfillment_type'] ?? 'MFN')),
            'mrp'              => (float) ($post['mrp'] ?? 0),
            'selling_price'    => (float) ($post['selling_price'] ?? 0),
            'gst_rate'         => (float) ($post['gst_rate'] ?? 0),
            'stock_qty'        => $stockQty,
            'reserved_qty'     => (int) ($post['reserved_qty'] ?? 0),
            'listing_status'   => $listingStatus,
            'notes'            => trim((string) ($post['notes'] ?? '')) ?: null,
        ];

        if ($id > 0) {
            $this->productModel->update($id, $data);
            return redirect()->to('amazon_products')->with('success', "Amazon SKU '{$sellerSku}' updated.");
        }

        $this->productModel->insert($data);
        return redirect()->to('amazon_products')->with('success', "Amazon SKU '{$sellerSku}' added to catalog.");
    }

    public function syncFromOrders()
    {
        $db = db_connect();
        $rows = $db->table('amazon_order_items')
            ->select('seller_sku, MAX(asin) as asin, MAX(title) as title, MAX(item_price / GREATEST(quantity_ordered, 1)) as unit_price')
            ->where('seller_sku IS NOT NULL', null, false)
            ->where('seller_sku !=', '')
            ->groupBy('seller_sku')
            ->get()
            ->getResultArray();

        $added = 0;
        foreach ($rows as $r) {
            $sku = trim((string) $r['seller_sku']);
            if ($sku === '' || $this->productModel->where('seller_sku', $sku)->first()) {
                continue;
            }
            $this->productModel->insert([
                'seller_sku'       => $sku,
                'asin'             => $r['asin'] ?: null,
                'title'            => $r['title'] ?: $sku,
                'fulfillment_type' => 'MFN',
                'selling_price'    => round((float) ($r['unit_price'] ?? 0), 2),
                'mrp'              => round((float) ($r['unit_price'] ?? 0), 2),
                'listing_status'   => 'Active',
            ]);
            $added++;
        }

        return redirect()->to('amazon_products')->with('success', "Synced Amazon catalog: {$added} new SKU(s) discovered from Amazon orders.");
    }

    public function delete(int $id)
    {
        $row = $this->productModel->find($id);
        if (!$row) {
            return redirect()->to('amazon_products')->with('error', 'Amazon product not found.');
        }
        $this->productModel->delete($id);
        return redirect()->to('amazon_products')->with('success', "Amazon SKU '{$row['seller_sku']}' deleted.");
    }
}
