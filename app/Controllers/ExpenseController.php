<?php

namespace App\Controllers;

use App\Models\ExpenseModel;
use App\Models\BankAccountModel;
use App\Models\ExpenseCategoryModel;

class ExpenseController extends BaseController
{
    protected $expenseModel;
    protected $expenseItemModel;
    protected $bankAccountModel;

    protected $accountingModel;

    public function __construct()
    {
        $this->expenseModel = new ExpenseModel();
        $this->expenseItemModel = new \App\Models\ExpenseItemModel();
        $this->bankAccountModel = new BankAccountModel();
        $this->accountingModel = new \App\Models\AccountingModel();
    }

    public function index()
    {
        $filters = [
            'category_id'     => $this->request->getGet('category_id'),
            'category'        => $this->request->getGet('category'),
            'bank_account_id' => $this->request->getGet('bank_account_id'),
            'date_from'       => $this->request->getGet('date_from'),
            'date_to'         => $this->request->getGet('date_to'),
        ];

        $data['expenses'] = $this->expenseModel->getExpensesWithFilters($filters);
        
        $categoryModel = new ExpenseCategoryModel();
        $data['categories'] = $categoryModel->where('status', 'active')->orderBy('category_name', 'ASC')->findAll();
        $data['bank_accounts'] = $this->bankAccountModel->where('status', 'active')->orderBy('bank_name', 'ASC')->findAll();
        
        $data['title'] = 'Expense Management';
        $data['filters'] = $filters;

        $stats = [
            'total'        => count($data['expenses']),
            'total_amount' => 0.0,
            'cash_amount'  => 0.0,
            'bank_amount'  => 0.0,
        ];
        foreach ($data['expenses'] as $exp) {
            $amt = (float) ($exp['amount'] ?? 0);
            $stats['total_amount'] += $amt;
            $mode = strtolower($exp['payment_mode'] ?? '');
            if (strpos($mode, 'cash') !== false) {
                $stats['cash_amount'] += $amt;
            } else {
                $stats['bank_amount'] += $amt;
            }
        }
        $data['stats'] = $stats;
        
        return view('expenses/index', $data);
    }

    public function create()
    {
        $categoryModel = new ExpenseCategoryModel();
        $vendorModel   = new \App\Models\VendorModel();
        $taxModel      = new \App\Models\TaxModel();

        $last = $this->expenseModel->select('id')->orderBy('id', 'DESC')->first();
        $nextRef = 'EXP-' . str_pad((string) (($last['id'] ?? 0) + 1), 4, '0', STR_PAD_LEFT);

        $data['categories']        = $categoryModel->where('status', 'active')->orderBy('category_name', 'ASC')->findAll();
        $data['bank_accounts']     = $this->bankAccountModel->where('status', 'active')->orderBy('bank_name', 'ASC')->findAll();
        $data['vendors']           = $vendorModel->orderBy('name', 'ASC')->findAll();
        $data['taxes']             = $taxModel->orderBy('percentage', 'ASC')->findAll();
        $data['next_reference_no']     = $nextRef;
        $data['preselected_vendor_id'] = (int) ($this->request->getGet('vendor_id') ?? 0);
        $data['title']                 = 'Add New Expense';
        return view('expenses/form', $data);
    }

    public function store()
    {
        [$payload, $parsedItems] = $this->buildExpensePayload();
        if (!$this->expenseModel->insert($payload)) {
            return redirect()->back()->withInput()->with('errors', $this->expenseModel->errors());
        }

        $expenseId = (int) $this->expenseModel->getInsertID();
        if (!empty($parsedItems)) {
            foreach ($parsedItems as &$it) {
                $it['expense_id'] = $expenseId;
            }
            unset($it);
            $this->expenseItemModel->insertBatch($parsedItems);
        }

        // --- ACCOUNTING LEDGER ---
        $categoryName   = $payload['category'] ?: 'General Expense';
        $paymentAccount = (strpos(strtolower($payload['payment_mode']), 'cash') !== false) ? 'Cash' : 'Bank Account';

        // Dr Expense
        $this->accountingModel->postEntry($categoryName, $payload['expense_date'], $payload['amount'], 0, $payload['description'] ?? '', 'expense', $expenseId);
        // Cr Bank/Cash
        $this->accountingModel->postEntry($paymentAccount, $payload['expense_date'], 0, $payload['amount'], "Expense: $categoryName", 'expense', $expenseId);
        // ------------------------

        if (!empty($payload['bank_account_id'])) {
            $this->bankAccountModel->where('id', $payload['bank_account_id'])
                ->set('current_balance', 'current_balance - ' . (float) $payload['amount'], false)
                ->update();
        }

        if (function_exists('zoho_auto_sync')) {
            zoho_auto_sync('expenses', (int) $expenseId, 'CREATE');
        }

        return redirect()->to('expenses')->with('success', 'Expense recorded successfully.');
    }

    public function edit($id)
    {
        $data['expense'] = $this->expenseModel->find($id);
        if (!$data['expense']) {
            return redirect()->to('expenses')->with('error', 'Expense not found.');
        }

        $categoryModel = new ExpenseCategoryModel();
        $vendorModel   = new \App\Models\VendorModel();
        $taxModel      = new \App\Models\TaxModel();

        $data['categories']    = $categoryModel->where('status', 'active')->orderBy('category_name', 'ASC')->findAll();
        $data['bank_accounts'] = $this->bankAccountModel->where('status', 'active')->orderBy('bank_name', 'ASC')->findAll();
        $data['vendors']       = $vendorModel->orderBy('name', 'ASC')->findAll();
        $data['taxes']         = $taxModel->orderBy('percentage', 'ASC')->findAll();
        $data['items']         = $this->expenseItemModel->getItemsByExpense((int) $id);
        $data['title']         = 'Edit Expense';
        return view('expenses/form', $data);
    }

    public function update($id)
    {
        $oldExpense = $this->expenseModel->find($id);
        if (!$oldExpense) {
            return redirect()->to('expenses')->with('error', 'Expense not found.');
        }

        [$payload, $parsedItems] = $this->buildExpensePayload($oldExpense);
        if (!$this->expenseModel->update($id, $payload)) {
            return redirect()->back()->withInput()->with('errors', $this->expenseModel->errors());
        }

        $this->expenseItemModel->where('expense_id', (int) $id)->delete();
        if (!empty($parsedItems)) {
            foreach ($parsedItems as &$it) {
                $it['expense_id'] = (int) $id;
            }
            unset($it);
            $this->expenseItemModel->insertBatch($parsedItems);
        }

        // Adjust bank balances if changed
        if (!empty($oldExpense['bank_account_id'])) {
            $this->bankAccountModel->where('id', $oldExpense['bank_account_id'])
                ->set('current_balance', 'current_balance + ' . (float) $oldExpense['amount'], false)
                ->update();
        }

        if (!empty($payload['bank_account_id'])) {
            $this->bankAccountModel->where('id', $payload['bank_account_id'])
                ->set('current_balance', 'current_balance - ' . (float) $payload['amount'], false)
                ->update();
        }

        if (function_exists('zoho_auto_sync')) {
            zoho_auto_sync('expenses', (int) $id, 'UPDATE');
        }

        return redirect()->to('expenses')->with('success', 'Expense updated successfully.');
    }

    private function buildExpensePayload(?array $existing = null): array
    {
        $categoryId    = (int) $this->request->getPost('category_id');
        $categoryModel = new ExpenseCategoryModel();
        $cat           = $categoryId > 0 ? $categoryModel->find($categoryId) : null;
        $categoryName  = $cat ? $cat['category_name'] : ($existing['category'] ?? 'General Expense');

        $vendorId = (int) ($this->request->getPost('vendor_id') ?? 0);
        $paidTo   = trim((string) ($this->request->getPost('paid_to') ?? ''));

        $isGstBill    = ((int) ($this->request->getPost('is_gst_bill') ?? 0) === 1) ? 1 : 0;
        $isInterState = $isGstBill === 1 ? (((int) ($this->request->getPost('is_inter_state') ?? 0) === 1) ? 1 : 0) : 0;
        $vendorGstin  = $isGstBill === 1 ? (trim((string) ($this->request->getPost('vendor_gstin') ?? '')) ?: null) : null;
        $inclusive    = ($isGstBill === 1 && (int) ($this->request->getPost('is_gst_inclusive') ?? 0) === 1) ? 1 : 0;
        $roundoff     = round((float) ($this->request->getPost('roundoff_amount') ?? 0), 2);
        $rawItems     = $this->request->getPost('items');
        $parsedItems  = [];
        $subtotal     = 0.0;
        $taxAmt       = 0.0;
        $taxPct       = 0.0;

        if (is_array($rawItems)) {
            foreach ($rawItems as $row) {
                $desc   = trim((string) ($row['description'] ?? ''));
                $itemCat = (int) ($row['category_id'] ?? 0) ?: null;
                $hsn    = trim((string) ($row['hsn_code'] ?? '')) ?: null;
                $qty    = max(0.01, (float) ($row['quantity'] ?? 1));
                $rate   = max(0, (float) ($row['rate'] ?? 0));
                $rowTax = $isGstBill === 1 ? max(0, (float) ($row['tax_percentage'] ?? 0)) : 0.0;
                if ($desc === '' && $rate <= 0) {
                    continue;
                }
                if ($desc === '') {
                    $desc = $categoryName;
                }
                $gross = round($qty * $rate, 2);
                if ($inclusive === 1 && $rowTax > 0) {
                    $rowAmt    = $gross;
                    $rowBase   = round($gross / (1 + ($rowTax / 100)), 2);
                    $rowTaxAmt = round($rowAmt - $rowBase, 2);
                } else {
                    $rowBase   = $gross;
                    $rowTaxAmt = round($rowBase * ($rowTax / 100), 2);
                    $rowAmt    = round($rowBase + $rowTaxAmt, 2);
                }
                $subtotal += $rowBase;
                $taxAmt   += $rowTaxAmt;
                if ($rowTax > 0 && $taxPct <= 0) {
                    $taxPct = $rowTax;
                }
                $parsedItems[] = [
                    'category_id'    => $itemCat,
                    'description'    => $desc,
                    'hsn_code'       => $hsn,
                    'quantity'       => $qty,
                    'rate'           => $rate,
                    'tax_percentage' => $rowTax,
                    'tax_amount'     => $rowTaxAmt,
                    'amount'         => $rowAmt,
                ];
            }
        }

        if (!empty($parsedItems)) {
            $subtotal = round($subtotal, 2);
            $taxAmt   = round($taxAmt, 2);
            $total    = max(0, round($subtotal + $taxAmt + $roundoff, 2));
        } else {
            $enteredAmt = max(0, (float) ($this->request->getPost('amount') ?? 0));
            $taxPct     = $isGstBill === 1 ? max(0, (float) ($this->request->getPost('tax_percentage') ?? 0)) : 0.0;
            if ($taxPct > 0) {
                if ($inclusive === 1) {
                    $total    = round($enteredAmt, 2);
                    $subtotal = round($total / (1 + ($taxPct / 100)), 2);
                    $taxAmt   = round($total - $subtotal, 2);
                } else {
                    $subtotal = round($enteredAmt, 2);
                    $taxAmt   = round($subtotal * ($taxPct / 100), 2);
                    $total    = round($subtotal + $taxAmt, 2);
                }
            } else {
                $subtotal = round($enteredAmt, 2);
                $taxAmt   = 0.0;
                $total    = round($enteredAmt, 2);
            }
            $roundoff = 0.0;
        }

        $paymentMode = trim((string) ($this->request->getPost('payment_mode') ?? 'Cash'));
        $isCash      = strtolower($paymentMode) === 'cash';
        $bankId      = $isCash ? null : ((int) ($this->request->getPost('bank_account_id') ?? 0) ?: null);

        $receiptFile = $existing['receipt_file'] ?? null;
        $file        = $this->request->getFile('receipt_file');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $ext = strtolower($file->getExtension());
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true)) {
                $uploadDir = FCPATH . 'uploads/expenses/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $newName = $file->getRandomName();
                $file->move($uploadDir, $newName);
                \App\Libraries\ImageCompressor::compress($uploadDir . $newName);
                if (!empty($receiptFile) && file_exists($uploadDir . $receiptFile)) {
                    @unlink($uploadDir . $receiptFile);
                }
                $receiptFile = $newName;
            }
        }

        $cgstAmt = ($isGstBill === 1 && $isInterState === 0) ? round($taxAmt / 2, 2) : 0.0;
        $sgstAmt = ($isGstBill === 1 && $isInterState === 0) ? round($taxAmt - $cgstAmt, 2) : 0.0;
        $igstAmt = ($isGstBill === 1 && $isInterState === 1) ? round($taxAmt, 2) : 0.0;

        $userId = (int) (session()->get('user_id') ?? 0) ?: null;
        $data = [
            'expense_date'     => $this->request->getPost('expense_date') ?: date('Y-m-d'),
            'category_id'      => $categoryId,
            'category'         => $categoryName,
            'vendor_id'        => $vendorId > 0 ? $vendorId : null,
            'paid_to'          => $paidTo !== '' ? $paidTo : null,
            'is_gst_bill'      => $isGstBill,
            'is_inter_state'   => $isInterState,
            'vendor_gstin'     => $vendorGstin,
            'subtotal'         => $subtotal,
            'tax_percentage'   => $taxPct,
            'tax_amount'       => $taxAmt,
            'cgst_amount'      => $cgstAmt,
            'sgst_amount'      => $sgstAmt,
            'igst_amount'      => $igstAmt,
            'is_gst_inclusive' => $inclusive,
            'roundoff_amount'  => $roundoff,
            'amount'           => $total,
            'description'      => trim((string) ($this->request->getPost('description') ?? '')) ?: null,
            'payment_mode'     => $paymentMode,
            'bank_account_id'  => $bankId,
            'reference_number' => trim((string) ($this->request->getPost('reference_number') ?? '')) ?: null,
            'receipt_file'     => $receiptFile,
            'updated_by'       => $userId,
        ];
        if (!$existing) {
            $data['created_by'] = $userId;
        }
        return [$data, $parsedItems];
    }

    public function view($id)
    {
        $expense = $this->expenseModel
            ->select('expenses.*, bank_accounts.bank_name, bank_accounts.account_number, expense_categories.category_name, vendors.name as vendor_name')
            ->join('bank_accounts', 'bank_accounts.id = expenses.bank_account_id', 'left')
            ->join('expense_categories', 'expense_categories.id = expenses.category_id', 'left')
            ->join('vendors', 'vendors.id = expenses.vendor_id', 'left')
            ->find((int) $id);

        if (!$expense) {
            return redirect()->to('expenses')->with('error', 'Expense not found.');
        }

        return view('expenses/view', [
            'title'   => 'Expense ' . ($expense['reference_number'] ?: ('#' . $expense['id'])),
            'expense' => $expense,
            'items'   => $this->expenseItemModel->getItemsByExpense((int) $id),
        ]);
    }

    public function uploadReceipt($id)
    {
        $expense = $this->expenseModel->find((int) $id);
        if (!$expense) {
            return redirect()->to('expenses')->with('error', 'Expense not found.');
        }

        $file = $this->request->getFile('receipt_file');
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return redirect()->back()->with('error', 'Please select or capture a valid receipt file.');
        }

        $ext = strtolower($file->getExtension());
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true)) {
            return redirect()->back()->with('error', 'Only JPG, PNG, WEBP, or PDF files are allowed.');
        }

        $uploadDir = FCPATH . 'uploads/expenses/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $newName = $file->getRandomName();
        $file->move($uploadDir, $newName);
        \App\Libraries\ImageCompressor::compress($uploadDir . $newName);

        if (!empty($expense['receipt_file']) && file_exists($uploadDir . $expense['receipt_file'])) {
            @unlink($uploadDir . $expense['receipt_file']);
        }

        $this->expenseModel->update((int) $id, ['receipt_file' => $newName]);
        return redirect()->back()->with('success', 'Receipt attached successfully.');
    }

    public function deleteReceipt($id)
    {
        $expense = $this->expenseModel->find((int) $id);
        if (!$expense) {
            return redirect()->to('expenses')->with('error', 'Expense not found.');
        }

        $uploadDir = FCPATH . 'uploads/expenses/';
        if (!empty($expense['receipt_file']) && file_exists($uploadDir . $expense['receipt_file'])) {
            @unlink($uploadDir . $expense['receipt_file']);
        }

        $this->expenseModel->update((int) $id, ['receipt_file' => null]);
        return redirect()->back()->with('success', 'Receipt removed.');
    }

    public function delete($id)
    {
        $expense = $this->expenseModel->find($id);
        if ($expense) {
            if (function_exists('zoho_auto_sync')) {
                zoho_auto_sync('expenses', (int) $id, 'DELETE');
            }
            // Revert bank balance
            if (!empty($expense['bank_account_id'])) {
                $this->bankAccountModel->where('id', $expense['bank_account_id'])
                    ->set('current_balance', 'current_balance + ' . $expense['amount'], false)
                    ->update();
            }
            $this->expenseModel->delete($id);
        }
        return redirect()->to('expenses')->with('success', 'Expense deleted successfully.');
    }
}
