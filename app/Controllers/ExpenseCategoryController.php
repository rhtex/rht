<?php

namespace App\Controllers;

use App\Models\ExpenseCategoryModel;

class ExpenseCategoryController extends BaseController
{
    protected $categoryModel;

    public function __construct()
    {
        $this->categoryModel = new ExpenseCategoryModel();
    }

    public function index()
    {
        $filters = [
            'search' => $this->request->getGet('search'),
            'status' => $this->request->getGet('status'),
        ];

        $data['categories'] = $this->categoryModel->getCategoriesWithFilters($filters);
        $data['title'] = 'Expense Categories';
        $data['filters'] = $filters;

        return view('expense_categories/index', $data);
    }

    public function view($id)
    {
        $category = $this->categoryModel->find((int) $id);
        if (!$category) {
            return redirect()->to('expense_categories')->with('error', 'Expense category not found.');
        }

        $filters = [
            'category_id'     => (int) $id,
            'search'          => trim((string) $this->request->getGet('search')),
            'vendor_id'       => $this->request->getGet('vendor_id') ?: '',
            'bank_account_id' => $this->request->getGet('bank_account_id') ?: '',
            'date_from'       => $this->request->getGet('date_from') ?: '',
            'date_to'         => $this->request->getGet('date_to') ?: '',
        ];

        $expenseModel = new \App\Models\ExpenseModel();
        $expenses = $expenseModel->getExpensesWithFilters($filters);

        $totalAmount = 0.0;
        $totalTax    = 0.0;
        foreach ($expenses as $ex) {
            $totalAmount += (float) ($ex['amount'] ?? 0);
            $totalTax    += (float) ($ex['tax_amount'] ?? 0);
        }

        $vendorModel = new \App\Models\VendorModel();
        $bankModel   = new \App\Models\BankAccountModel();

        return view('expense_categories/view', [
            'title'        => 'Category Expenses - ' . $category['category_name'],
            'category'     => $category,
            'expenses'     => $expenses,
            'filters'      => $filters,
            'vendors'      => $vendorModel->orderBy('name', 'ASC')->findAll(),
            'bankAccounts' => $bankModel->orderBy('bank_name', 'ASC')->findAll(),
            'totalCount'   => count($expenses),
            'totalAmount'  => $totalAmount,
            'totalTax'     => $totalTax,
        ]);
    }

    public function create()
    {
        $data['title'] = 'Add New Expense Category';
        return view('expense_categories/form', $data);
    }

    public function store()
    {
        if (!$this->categoryModel->insert($this->request->getPost())) {
            return redirect()->back()->withInput()->with('errors', $this->categoryModel->errors());
        }

        return redirect()->to('expense_categories')->with('success', 'Category created successfully.');
    }

    public function edit($id)
    {
        $data['category'] = $this->categoryModel->find($id);
        if (!$data['category']) {
            return redirect()->to('expense_categories')->with('error', 'Category not found.');
        }

        $data['title'] = 'Edit Expense Category';
        return view('expense_categories/form', $data);
    }

    public function update($id)
    {
        $data = $this->request->getPost();
        $data['id'] = (int) $id;

        if (!$this->categoryModel->update($id, $data)) {
            return redirect()->back()->withInput()->with('errors', $this->categoryModel->errors());
        }

        return redirect()->to('expense_categories')->with('success', 'Category updated successfully.');
    }

    public function delete($id)
    {
        // Check if category is used in expenses
        $db = \Config\Database::connect();
        if ($db->table('expenses')->where('category_id', $id)->countAllResults() > 0) {
            return redirect()->to('expense_categories')->with('error', 'Cannot delete category as it is currently being used in expenses.');
        }

        $this->categoryModel->delete($id);
        return redirect()->to('expense_categories')->with('success', 'Category deleted successfully.');
    }
}
