<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\ProductModel;
use App\Models\ProductCategoryModel;
use App\Models\ProductItemModel;
use App\Models\ProductImageModel;
use App\Models\VendorModel;

class ProductController extends BaseController
{
    protected $productModel;
    protected $categoryModel;
    protected $itemModel;
    protected $imageModel;
    protected $vendorModel;

    public function __construct()
    {
        $this->productModel  = new ProductModel();
        $this->categoryModel = new ProductCategoryModel();
        $this->itemModel     = new ProductItemModel();
        $this->imageModel    = new ProductImageModel();
        $this->vendorModel   = new VendorModel();
    }

    public function index()
    {
        $filters = [
            'category_id' => $this->request->getGet('category_id'),
            'search'      => $this->request->getGet('search'),
            'status'      => $this->request->getGet('status'),
        ];

        $data['products']     = $this->productModel->getFilteredProducts($filters);
        $data['categories']   = $this->categoryModel->getCategoryTree();
        $data['category_paths'] = $this->categoryModel->getCategoryPaths();
        $data['total_count']  = count($data['products']);
        $data['applied_filters'] = $filters;

        $stats = [
            'total'     => count($data['products']),
            'active'    => 0,
            'inactive'  => 0,
            'out_stock' => 0,
        ];
        foreach ($data['products'] as $p) {
            if (($p['status'] ?? '') === 'active') {
                $stats['active']++;
            } else {
                $stats['inactive']++;
            }
            if (($p['total_stock'] ?? 0) <= 0) {
                $stats['out_stock']++;
            }
        }
        $data['stats'] = $stats;

        return view('products/index', $data);
    }

    public function create()
    {
        $data['categories'] = $this->categoryModel->getCategoryTree();
        $taxModel = new \App\Models\TaxModel();
        $data['taxes'] = $taxModel->where('status', 'Active')->findAll();
        return view('products/create', $data);
    }

    public function store()
    {
        $rules = $this->productModel->getValidationRules();

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', $this->validator->listErrors());
        }

        $data = [
            'product_name'  => $this->request->getPost('product_name'),
            'barcode'       => $this->request->getPost('barcode') ?: null,
            'category_id'   => $this->request->getPost('category_id'),
            'hsn_code'      => $this->request->getPost('hsn_code'),
            'description'   => $this->request->getPost('description'),
            'unit'          => $this->request->getPost('unit'),
            'selling_price' => $this->request->getPost('selling_price'),
            'tax_id'        => $this->request->getPost('tax_id') ?: null,
            'status'        => $this->request->getPost('status'),
        ];

        $productId = $this->productModel->insert($data);

        if (!$productId) {
            return redirect()->back()->withInput()->with('error', 'Failed to save product information.');
        }

        // Handle Multiple Common Images
        $files = $this->request->getFileMultiple('product_images');
        if ($files) {
            foreach ($files as $index => $file) {
                if ($file->isValid() && !$file->hasMoved()) {
                    $newName = $file->getRandomName();
                    $file->move('uploads/products', $newName);
                    \App\Libraries\ImageCompressor::compress(FCPATH . 'uploads/products/' . $newName);
                    $this->imageModel->insert([
                        'product_id' => $productId,
                        'image_path' => 'uploads/products/' . $newName,
                        'is_primary' => ($index === 0) ? 1 : 0
                    ]);
                }
            }
        }

        if (function_exists('zoho_auto_sync')) {
            zoho_auto_sync('items', (int) $productId, 'CREATE');
        }

        return redirect()->to('products')->with('success', 'Product created successfully');
    }

    public function view($id)
    {
        $data['product']    = $this->productModel->select('products.*, product_categories.category_name, taxes.percentage as tax_percentage')
                                             ->join('product_categories', 'product_categories.id = products.category_id', 'left')
                                             ->join('taxes', 'taxes.id = products.tax_id', 'left')
                                             ->where('products.id', $id)
                                             ->first();
        
        if (!$data['product']) {
            return redirect()->to('products')->with('error', 'Product not found.');
        }

        $data['images']     = $this->imageModel->getProductImages($id);

        // Filter Logic
        $filters = [
            'status'      => $this->request->getGet('status'),
            'is_approved' => $this->request->getGet('approval_status'),
        ];
        $data['filters']    = $filters;
        $data['items']      = $this->itemModel->getItemsByProduct($id, $filters);
        $data['vendors']    = $this->vendorModel->findAll();

        // Fetch last item to pre-fill form
        $lastItem = $this->itemModel->where('product_id', $id)->orderBy('id', 'DESC')->first() ?: [];
        
        $nextBarcode = '';
        if (!empty($lastItem)) {
            $barcode = $lastItem['barcode'];
            if (preg_match('/^(.*?)(\d+)$/', $barcode, $matches)) {
                $nextBarcode = $matches[1] . str_pad((int)$matches[2] + 1, strlen($matches[2]), '0', STR_PAD_LEFT);
            } else {
                $nextBarcode = $barcode . '1';
            }
        }
        $data['last_item'] = $lastItem;
        $data['next_barcode'] = $nextBarcode;

        $db = \Config\Database::connect();
        $perPage = 100;

        $analyticsFilters = [
            'customer_id' => trim((string) ($this->request->getGet('customer_id') ?? '')),
            'date_from'   => trim((string) ($this->request->getGet('date_from') ?? '')),
            'date_to'     => trim((string) ($this->request->getGet('date_to') ?? '')),
        ];
        $data['analyticsFilters'] = $analyticsFilters;

        // Customers list for filter dropdown (customers who have billed or returned this product)
        $data['filterCustomers'] = $db->table('customers')
            ->select('customers.id, customers.name')
            ->orderBy('customers.name', 'ASC')
            ->get()->getResultArray();

        $applyBilledFilters = function ($builder) use ($id, $analyticsFilters) {
            $builder->where('invoice_items.product_id', $id)
                ->where('invoices.status !=', 'Void');
            if ($analyticsFilters['customer_id'] !== '') {
                $builder->where('invoices.customer_id', (int) $analyticsFilters['customer_id']);
            }
            if ($analyticsFilters['date_from'] !== '') {
                $builder->where('invoices.invoice_date >=', $analyticsFilters['date_from']);
            }
            if ($analyticsFilters['date_to'] !== '') {
                $builder->where('invoices.invoice_date <=', $analyticsFilters['date_to']);
            }
            return $builder;
        };

        // Billed Analytics (across all matching non-Void invoices for this product)
        $billedAggBuilder = $db->table('invoice_items')
            ->select('COUNT(invoice_items.id) as row_count, COUNT(DISTINCT invoices.customer_id) as unique_customers, COALESCE(SUM(invoice_items.quantity), 0) as total_qty, COALESCE(SUM(invoice_items.amount), 0) as total_amount')
            ->join('invoices', 'invoices.id = invoice_items.invoice_id');
        $billedAgg = $applyBilledFilters($billedAggBuilder)->get()->getRowArray();

        $totalBilledRows = (int) ($billedAgg['row_count'] ?? 0);
        $billedPage = max(1, (int) ($this->request->getGet('billed_page') ?? 1));
        $billedTotalPages = max(1, (int) ceil($totalBilledRows / $perPage));
        if ($billedPage > $billedTotalPages) $billedPage = $billedTotalPages;

        // Billed History (100 rows per page)
        $billedListBuilder = $db->table('invoice_items')
            ->select('invoices.id as invoice_id, invoices.invoice_number, invoices.invoice_date, invoices.status, customers.id as customer_id, customers.name as customer_name, invoice_items.quantity, invoice_items.rate, invoice_items.amount')
            ->join('invoices', 'invoices.id = invoice_items.invoice_id')
            ->join('customers', 'customers.id = invoices.customer_id', 'left');
        $data['billedHistory'] = $applyBilledFilters($billedListBuilder)
            ->orderBy('invoices.invoice_date', 'DESC')
            ->orderBy('invoices.id', 'DESC')
            ->limit($perPage, ($billedPage - 1) * $perPage)
            ->get()->getResultArray();

        $data['billedPagination'] = [
            'page'       => $billedPage,
            'perPage'    => $perPage,
            'total'      => $totalBilledRows,
            'totalPages' => $billedTotalPages,
        ];

        $applyReturnFilters = function ($builder) use ($id, $analyticsFilters) {
            $builder->where('sales_return_items.product_id', $id)
                ->where('sales_returns.status !=', 'Void');
            if ($analyticsFilters['customer_id'] !== '') {
                $builder->where('sales_returns.customer_id', (int) $analyticsFilters['customer_id']);
            }
            if ($analyticsFilters['date_from'] !== '') {
                $builder->where('sales_returns.return_date >=', $analyticsFilters['date_from']);
            }
            if ($analyticsFilters['date_to'] !== '') {
                $builder->where('sales_returns.return_date <=', $analyticsFilters['date_to']);
            }
            return $builder;
        };

        // Customer Returns Analytics
        $returnAggBuilder = $db->table('sales_return_items')
            ->select('COUNT(sales_return_items.id) as row_count, COALESCE(SUM(sales_return_items.quantity), 0) as total_qty, COALESCE(SUM(sales_return_items.amount), 0) as total_amount')
            ->join('sales_returns', 'sales_returns.id = sales_return_items.sales_return_id');
        $returnAgg = $applyReturnFilters($returnAggBuilder)->get()->getRowArray();

        $totalReturnRows = (int) ($returnAgg['row_count'] ?? 0);
        $returnPage = max(1, (int) ($this->request->getGet('return_page') ?? 1));
        $returnTotalPages = max(1, (int) ceil($totalReturnRows / $perPage));
        if ($returnPage > $returnTotalPages) $returnPage = $returnTotalPages;

        // Customer Returns History (100 rows per page)
        $returnListBuilder = $db->table('sales_return_items')
            ->select('sales_returns.id as return_id, sales_returns.return_number, sales_returns.return_date, sales_returns.status, sales_returns.reason, customers.id as customer_id, customers.name as customer_name, sales_return_items.quantity, sales_return_items.rate, sales_return_items.amount')
            ->join('sales_returns', 'sales_returns.id = sales_return_items.sales_return_id')
            ->join('customers', 'customers.id = sales_returns.customer_id', 'left');
        $data['returnHistory'] = $applyReturnFilters($returnListBuilder)
            ->orderBy('sales_returns.return_date', 'DESC')
            ->orderBy('sales_returns.id', 'DESC')
            ->limit($perPage, ($returnPage - 1) * $perPage)
            ->get()->getResultArray();

        $data['returnPagination'] = [
            'page'       => $returnPage,
            'perPage'    => $perPage,
            'total'      => $totalReturnRows,
            'totalPages' => $returnTotalPages,
        ];

        $billedQty = (float) ($billedAgg['total_qty'] ?? 0);
        $billedAmt = (float) ($billedAgg['total_amount'] ?? 0);
        $returnQty = (float) ($returnAgg['total_qty'] ?? 0);
        $returnAmt = (float) ($returnAgg['total_amount'] ?? 0);

        $data['productAnalytics'] = [
            'billed_count'     => $totalBilledRows,
            'billed_qty'       => $billedQty,
            'billed_amount'    => $billedAmt,
            'unique_customers' => (int) ($billedAgg['unique_customers'] ?? 0),
            'avg_rate'         => $billedQty > 0 ? ($billedAmt / $billedQty) : 0,
            'return_count'     => $totalReturnRows,
            'return_qty'       => $returnQty,
            'return_amount'    => $returnAmt,
            'net_qty'          => $billedQty - $returnQty,
            'net_revenue'      => $billedAmt - $returnAmt,
            'return_rate_pct'  => $billedQty > 0 ? (($returnQty / $billedQty) * 100) : 0,
        ];

        return view('products/view', $data);
    }

    // Manage Quantity (Items)
    public function addItem($productId)
    {
        $product = $this->productModel->find($productId);
        $rules = [
            'barcode'        => "required|is_unique[product_items.barcode]",
            'purchase_price' => 'required|decimal',
            'selling_price'  => 'permit_empty|decimal',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', $this->validator->listErrors());
        }


        $receivedImage = null;
        $file = $this->request->getFile('received_image');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $newName = $file->getRandomName();
            $file->move('uploads/items', $newName);
            \App\Libraries\ImageCompressor::compress(FCPATH . 'uploads/items/' . $newName);
            $receivedImage = 'uploads/items/' . $newName;
        }

        $data = [
            'product_id'        => $productId,
            'barcode'           => $this->request->getPost('barcode'),
            'purchase_price'    => $this->request->getPost('purchase_price'),
            'selling_price'     => $this->request->getPost('selling_price') ?: $product['selling_price'],
            'vendor_id'         => $this->request->getPost('vendor_id') ?: null,
            'vendor_invoice_no' => $this->request->getPost('vendor_invoice_no'),
            'remarks'           => $this->request->getPost('remarks'),
            'status'            => 'received',
            'is_approved'       => 'Pending',
            'received_image'    => $receivedImage,
            'created_by'        => session()->get('user_id'),
        ];

        $this->itemModel->insert($data);
        $this->productModel->updateStock($productId);

        return redirect()->back()->with('success', 'Item added to inventory');
    }

    public function edit($id)
    {
        $data['product']    = $this->productModel->find($id);
        $data['categories'] = $this->categoryModel->getCategoryTree();
        $taxModel = new \App\Models\TaxModel();
        $data['taxes'] = $taxModel->where('status', 'Active')->findAll();
        return view('products/edit', $data);
    }

    public function update($id)
    {
        $rules = $this->productModel->getValidationRules();

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', $this->validator->listErrors());
        }

        $data = [
            'product_name'  => $this->request->getPost('product_name'),
            'barcode'       => $this->request->getPost('barcode') ?: null,
            'category_id'   => $this->request->getPost('category_id'),
            'hsn_code'      => $this->request->getPost('hsn_code'),
            'description'   => $this->request->getPost('description'),
            'unit'          => $this->request->getPost('unit'),
            'selling_price' => $this->request->getPost('selling_price'),
            'tax_id'        => $this->request->getPost('tax_id') ?: null,
            'status'        => $this->request->getPost('status'),
        ];

        $this->productModel->update($id, $data);
        if (function_exists('zoho_auto_sync')) {
            zoho_auto_sync('items', (int) $id, 'UPDATE');
        }
        return redirect()->to('products')->with('success', 'Product updated successfully');
    }

    public function delete($id)
    {
        if (function_exists('zoho_auto_sync')) {
            zoho_auto_sync('items', (int) $id, 'DELETE');
        }
        // Should handle deleting items and images too, but maybe just logical delete or restricted
        $this->productModel->delete($id);
        return redirect()->to('products')->with('success', 'Product deleted');
    }

    public function approveItem($itemId)
    {
        $item = $this->itemModel->find($itemId);
        if (!$item) {
            return redirect()->back()->with('error', 'Item not found');
        }

        $verifiedImage = null;
        $file = $this->request->getFile('verified_image');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $newName = $file->getRandomName();
            $file->move('uploads/items', $newName);
            \App\Libraries\ImageCompressor::compress(FCPATH . 'uploads/items/' . $newName);
            $verifiedImage = 'uploads/items/' . $newName;
        } else {
            return redirect()->back()->with('error', 'Verification image is required for approval.');
        }

        $data = [
            'verified_image' => $verifiedImage,
            'is_approved'    => 'Approved',
            'status'         => 'available',
            'approved_by'    => session()->get('user_id'),
            'approved_at'    => date('Y-m-d H:i:s')
        ];

        $this->itemModel->update($itemId, $data);
        $this->productModel->updateStock($item['product_id']); // Update stock only after approval
        return redirect()->back()->with('success', 'Item approved and added to inventory');
    }

    public function rejectItem($itemId)
    {
        $item = $this->itemModel->find($itemId);
        if (!$item) {
            return redirect()->back()->with('error', 'Item not found');
        }

        $rejectionImage = null;
        $file = $this->request->getFile('rejection_image');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $newName = $file->getRandomName();
            $file->move('uploads/items', $newName);
            \App\Libraries\ImageCompressor::compress(FCPATH . 'uploads/items/' . $newName);
            $rejectionImage = 'uploads/items/' . $newName;
        }

        $data = [
            'rejection_image'  => $rejectionImage,
            'rejection_reason' => $this->request->getPost('rejection_reason'),
            'is_approved'      => 'Rejected',
            'status'           => 'rejected',
            'approved_by'      => session()->get('user_id'), // Track who rejected it
            'approved_at'      => date('Y-m-d H:i:s')
        ];

        $this->itemModel->update($itemId, $data);
        return redirect()->back()->with('success', 'Item rejected');
    }

    public function markDamaged($itemId)
    {
        $item = $this->itemModel->find($itemId);
        if (!$item) {
            return redirect()->back()->with('error', 'Item not found');
        }

        $damageImage = null;
        $file = $this->request->getFile('damage_image');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $newName = $file->getRandomName();
            $file->move('uploads/items', $newName);
            \App\Libraries\ImageCompressor::compress(FCPATH . 'uploads/items/' . $newName);
            $damageImage = 'uploads/items/' . $newName;
        }

        $data = [
            'rejection_image'  => $damageImage, // Reuse rejection_image for damage evidence
            'rejection_reason' => $this->request->getPost('damage_reason'),
            'damage_price'     => $this->request->getPost('damage_price'),
            'status'           => 'damaged',
            // Keep is_approved as Approved since it was approved previously
        ];

        $this->itemModel->update($itemId, $data);
        $this->productModel->updateStock($item['product_id']); // Update stock as damaged items might not count as available
        return redirect()->back()->with('success', 'Item marked as damaged');
    }

    public function approvals()
    {
        $filters = [
            'is_approved' => $this->request->getGet('is_approved') ?? 'Pending',
            'barcode'     => $this->request->getGet('barcode')
        ];

        $data = [
            'title'   => 'Inventory Approvals',
            'items'   => $this->itemModel->getAllItems($filters),
            'filters' => $filters
        ];

        return view('products/approvals', $data);
    }

    public function getByBarcode($barcode)
    {
        // 1. Try to find in main products table
        $product = $this->productModel->select('products.*, taxes.percentage as tax_percentage')
                                      ->join('taxes', 'taxes.id = products.tax_id', 'left')
                                      ->where('barcode', $barcode)
                                      ->first();

        if (!$product) {
            // 2. Try to find in product items table
            $item = $this->itemModel->select('product_items.*, products.product_name, products.hsn_code, taxes.percentage as tax_percentage')
                                    ->join('products', 'products.id = product_items.product_id', 'left')
                                    ->join('taxes', 'taxes.id = products.tax_id', 'left')
                                    ->where('product_items.barcode', $barcode)
                                    ->where('product_items.status', 'available')
                                    ->first();
            
            if ($item) {
                // Map item to product structure
                $product = [
                    'id'             => $item['product_id'],
                    'product_name'   => $item['product_name'],
                    'hsn_code'       => $item['hsn_code'],
                    'selling_price'  => $item['selling_price'],
                    'tax_percentage' => $item['tax_percentage']
                ];
            }
        }

        if ($product) {
            return $this->response->setJSON([
                'status'  => 'success',
                'product' => $product
            ]);
        }

        return $this->response->setJSON([
            'status'  => 'error',
            'message' => 'Product not found'
        ]);
    }

    /**
     * Always fetch active inventory products directly from DB for line-item dropdowns.
     */
    public function liveList()
    {
        $products = $this->productModel
            ->select('products.id, products.product_name, products.barcode, products.category_id, products.hsn_code, products.unit, products.selling_price, products.tax_id, products.total_stock, products.status, taxes.percentage as tax_percentage, product_categories.category_name')
            ->join('taxes', 'taxes.id = products.tax_id', 'left')
            ->join('product_categories', 'product_categories.id = products.category_id', 'left')
            ->where('products.status', 'active')
            ->orderBy('products.product_name', 'ASC')
            ->findAll();

        return $this->response
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setJSON([
                'success'  => true,
                'products' => $products,
            ]);
    }

    /**
     * Return categories and taxes for the Quick Add Product modal.
     */
    public function quickMeta()
    {
        $categories = $this->categoryModel->getCategoryTree();
        $taxModel = new \App\Models\TaxModel();
        $taxes = $taxModel->where('status', 'Active')->orderBy('percentage', 'ASC')->findAll();

        return $this->response->setJSON([
            'success'    => true,
            'categories' => $categories,
            'taxes'      => $taxes,
        ]);
    }

    /**
     * Create a new inventory product via modal from any line-item form.
     */
    public function quickStore()
    {
        $rules = [
            'product_name'  => 'required|min_length[2]|max_length[255]',
            'category_id'   => 'required|integer',
            'selling_price' => 'permit_empty|numeric',
        ];

        if (!$this->validate($rules)) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => implode(' ', $this->validator->getErrors()),
            ]);
        }

        $status = $this->request->getPost('status');
        if (!in_array($status, ['active', 'inactive'], true)) {
            $status = 'active';
        }

        $data = [
            'product_name'  => trim((string) $this->request->getPost('product_name')),
            'barcode'       => trim((string) $this->request->getPost('barcode')) ?: null,
            'category_id'   => (int) $this->request->getPost('category_id'),
            'hsn_code'      => trim((string) $this->request->getPost('hsn_code')),
            'description'   => trim((string) $this->request->getPost('description')),
            'unit'          => trim((string) $this->request->getPost('unit')) ?: 'Pcs',
            'selling_price' => (float) ($this->request->getPost('selling_price') ?: 0),
            'tax_id'        => $this->request->getPost('tax_id') ? (int) $this->request->getPost('tax_id') : null,
            'status'        => $status,
        ];

        $productId = $this->productModel->insert($data);
        if (!$productId) {
            $modelErrs = $this->productModel->errors();
            return $this->response->setStatusCode(422)->setJSON([
                'success'   => false,
                'message'   => !empty($modelErrs) ? implode(' ', $modelErrs) : 'Failed to save product.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        // Handle Multiple Common Images (same as ProductController::store)
        $files = $this->request->getFileMultiple('product_images');
        if ($files) {
            $uploadDir = FCPATH . 'uploads/products/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            foreach ($files as $index => $file) {
                if ($file && $file->isValid() && !$file->hasMoved()) {
                    $newName = $file->getRandomName();
                    $file->move($uploadDir, $newName);
                    try {
                        \App\Libraries\ImageCompressor::compress($uploadDir . $newName);
                    } catch (\Throwable $e) {
                        log_message('error', 'ImageCompressor quickStore error: ' . $e->getMessage());
                    }
                    $this->imageModel->insert([
                        'product_id' => $productId,
                        'image_path' => 'uploads/products/' . $newName,
                        'is_primary' => ($index === 0) ? 1 : 0,
                    ]);
                }
            }
        }

        if (function_exists('zoho_auto_sync')) {
            try {
                zoho_auto_sync('items', (int) $productId, 'CREATE');
            } catch (\Throwable $e) {
                log_message('error', 'ProductController::quickStore Zoho sync error: ' . $e->getMessage());
            }
        }

        $created = $this->productModel
            ->select('products.id, products.product_name, products.barcode, products.category_id, products.hsn_code, products.unit, products.selling_price, products.tax_id, products.total_stock, products.status, taxes.percentage as tax_percentage, product_categories.category_name')
            ->join('taxes', 'taxes.id = products.tax_id', 'left')
            ->join('product_categories', 'product_categories.id = products.category_id', 'left')
            ->where('products.id', (int) $productId)
            ->first();

        return $this->response->setJSON([
            'success'   => true,
            'message'   => 'Product added to inventory successfully.',
            'product'   => $created,
            'csrf_hash' => csrf_hash(),
        ]);
    }
}
