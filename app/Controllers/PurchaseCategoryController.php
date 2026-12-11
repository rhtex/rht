<?php

namespace App\Controllers;

use App\Models\PurchaseCategoryModel;

class PurchaseCategoryController extends BaseController
{
    protected $categoryModel;

    public function __construct()
    {
        $this->categoryModel = new PurchaseCategoryModel();
    }

    public function index()
    {
        $filters = [
            'search' => $this->request->getGet('search'),
            'status' => $this->request->getGet('status'),
        ];

        return view('purchase_categories/index', [
            'title'      => 'Purchase Categories',
            'categories' => $this->categoryModel->getCategoriesWithFilters($filters),
            'filters'    => $filters,
        ]);
    }

    public function view($id)
    {
        $category = $this->categoryModel->find((int) $id);
        if (!$category) {
            return redirect()->to('purchase_categories')->with('error', 'Purchase category not found.');
        }

        $filters = [
            'search'    => trim((string) $this->request->getGet('search')),
            'vendor_id' => $this->request->getGet('vendor_id') ?: '',
            'date_from' => $this->request->getGet('date_from') ?: '',
            'date_to'   => $this->request->getGet('date_to') ?: '',
        ];

        $db = \Config\Database::connect();
        $builder = $db->table('bill_items bi')
            ->select('bi.*, b.id AS bill_id, b.bill_number, b.bill_date, b.status AS bill_status, v.name AS vendor_name, p.product_name')
            ->join('bills b', 'b.id = bi.bill_id', 'inner')
            ->join('vendors v', 'v.id = b.vendor_id', 'left')
            ->join('products p', 'p.id = bi.product_id', 'left')
            ->where('bi.purchase_category_id', (int) $id)
            ->where('b.status !=', 'Void');

        if ($filters['vendor_id'] !== '') {
            $builder->where('b.vendor_id', (int) $filters['vendor_id']);
        }
        if ($filters['date_from'] !== '') {
            $builder->where('b.bill_date >=', $filters['date_from']);
        }
        if ($filters['date_to'] !== '') {
            $builder->where('b.bill_date <=', $filters['date_to']);
        }
        if ($filters['search'] !== '') {
            $term = $filters['search'];
            $builder->groupStart()
                ->like('b.bill_number', $term)
                ->orLike('v.name', $term)
                ->orLike('bi.description', $term)
                ->orLike('p.product_name', $term)
                ->groupEnd();
        }

        $items = $builder->orderBy('b.bill_date', 'DESC')->orderBy('bi.id', 'DESC')->get()->getResultArray();

        $totalAmount = 0.0;
        $totalQty    = 0.0;
        foreach ($items as $it) {
            $totalAmount += (float) ($it['amount'] ?? 0);
            $totalQty    += (float) ($it['quantity'] ?? 0);
        }

        $vendorModel = new \App\Models\VendorModel();

        return view('purchase_categories/view', [
            'title'       => 'Purchase Category - ' . $category['category_name'],
            'category'    => $category,
            'items'       => $items,
            'filters'     => $filters,
            'vendors'     => $vendorModel->orderBy('name', 'ASC')->findAll(),
            'totalCount'  => count($items),
            'totalQty'    => $totalQty,
            'totalAmount' => $totalAmount,
        ]);
    }

    public function create()
    {
        return view('purchase_categories/form', ['title' => 'Add Purchase Category']);
    }

    public function store()
    {
        if (!$this->categoryModel->save($this->request->getPost())) {
            return redirect()->back()->withInput()->with('errors', $this->categoryModel->errors());
        }

        return redirect()->to('purchase_categories')->with('success', 'Purchase category added successfully.');
    }

    public function edit($id)
    {
        $category = $this->categoryModel->find($id);
        if (!$category) {
            return redirect()->to('purchase_categories')->with('error', 'Purchase category not found.');
        }

        return view('purchase_categories/form', [
            'title'    => 'Edit Purchase Category',
            'category' => $category,
        ]);
    }

    public function update($id)
    {
        $data = $this->request->getPost();
        $data['id'] = (int) $id;

        if (!$this->categoryModel->update($id, $data)) {
            return redirect()->back()->withInput()->with('errors', $this->categoryModel->errors());
        }

        return redirect()->to('purchase_categories')->with('success', 'Purchase category updated successfully.');
    }

    public function delete($id)
    {
        $db = \Config\Database::connect();
        if ($db->table('bill_items')->where('purchase_category_id', $id)->countAllResults() > 0) {
            return redirect()->to('purchase_categories')->with('error', 'Cannot delete category as it is currently used in bills.');
        }

        $this->categoryModel->delete($id);
        return redirect()->to('purchase_categories')->with('success', 'Purchase category deleted successfully.');
    }
}
