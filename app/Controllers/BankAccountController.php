<?php

namespace App\Controllers;

use App\Models\BankAccountModel;

class BankAccountController extends BaseController
{
    protected $bankAccountModel;

    public function __construct()
    {
        $this->bankAccountModel = new BankAccountModel();
    }

    public function index()
    {
        $filters = [
            'search'       => $this->request->getGet('search'),
            'status'       => $this->request->getGet('status'),
            'account_type' => $this->request->getGet('account_type'),
        ];

        $data['accounts'] = $this->bankAccountModel->getAccountsWithFilters($filters);
        $data['title'] = 'Bank Accounts';
        $data['filters'] = $filters;

        $stats = [
            'total'         => count($data['accounts']),
            'total_balance' => 0.0,
            'active_count'  => 0,
            'bank_count'    => 0,
            'cash_count'    => 0,
        ];
        foreach ($data['accounts'] as $acc) {
            $stats['total_balance'] += (float) ($acc['current_balance'] ?? 0);
            if (($acc['status'] ?? '') === 'active') {
                $stats['active_count']++;
            }
            if (($acc['account_type'] ?? 'Bank') === 'Cash') {
                $stats['cash_count']++;
            } else {
                $stats['bank_count']++;
            }
        }
        $data['stats'] = $stats;

        return view('bank_accounts/index', $data);
    }

    public function create()
    {
        $indianBankModel = new \App\Models\IndianBankModel();
        $data['title'] = 'Add New Bank Account';
        $data['indian_banks'] = $indianBankModel->where('status', 'active')->orderBy('bank_name', 'ASC')->findAll();
        return view('bank_accounts/form', $data);
    }

    public function store()
    {
        $data = $this->request->getPost();
        if (empty($data['account_type'])) {
            $data['account_type'] = 'Bank';
        }
        if (!isset($data['current_balance']) || $data['current_balance'] === '') {
            $data['current_balance'] = 0.00;
        }

        $rules = $this->bankAccountModel->getValidationRules();

        if ($data['account_type'] === 'Bank') {
            $rules['ifsc_code']   = 'required|exact_length[11]|alpha_numeric';
            $rules['bank_name']   = 'required|min_length[2]|max_length[100]';
            $rules['branch_name'] = 'required|min_length[2]|max_length[100]';
            if (!empty($data['ifsc_code'])) {
                $data['ifsc_code'] = strtoupper(trim($data['ifsc_code']));
            }
            if (empty(trim((string) ($data['account_sub_type'] ?? '')))) {
                $data['account_sub_type'] = 'Current Account';
            }
            if (empty(trim((string) ($data['account_name'] ?? '')))) {
                $branch = trim((string) ($data['branch_name'] ?? ''));
                $data['account_name'] = trim((string) ($data['bank_name'] ?? '')) . ($branch !== '' ? ' - ' . $branch : '');
            }
        } else {
            $rules['ifsc_code']      = 'permit_empty';
            $rules['bank_name']      = 'permit_empty|max_length[100]';
            $rules['account_number'] = 'permit_empty|max_length[50]';
            $rules['branch_name']    = 'permit_empty|max_length[100]';
            $data['ifsc_code'] = !empty($data['ifsc_code']) ? trim($data['ifsc_code']) : 'N/A';
            if (empty(trim((string) ($data['account_sub_type'] ?? '')))) {
                $data['account_sub_type'] = 'Cash in Hand';
            }
            if (trim((string) ($data['bank_name'] ?? '')) === '') {
                $data['bank_name'] = $data['account_sub_type'];
            }
            if (trim((string) ($data['account_name'] ?? '')) === '') {
                $data['account_name'] = $data['account_sub_type'];
            }
            if (trim((string) ($data['account_number'] ?? '')) === '') {
                $data['account_number'] = isset($existing['account_number']) && str_starts_with((string) $existing['account_number'], 'CASH-')
                    ? $existing['account_number']
                    : 'CASH-' . strtoupper(substr(uniqid('', true), -6));
            }
            if (trim((string) ($data['branch_name'] ?? '')) === '') {
                $data['branch_name'] = 'N/A';
            }
        }

        if (!$this->validateData($data, $rules, $this->bankAccountModel->getValidationMessages())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->bankAccountModel->save($data);
        return redirect()->to('bank_accounts')->with('success', 'Bank account added successfully.');
    }

    public function edit($id)
    {
        $data['account'] = $this->bankAccountModel->find($id);
        if (!$data['account']) {
            return redirect()->to('bank_accounts')->with('error', 'Bank account not found.');
        }

        $indianBankModel = new \App\Models\IndianBankModel();
        $data['title'] = 'Edit Bank Account';
        $data['indian_banks'] = $indianBankModel->where('status', 'active')->orderBy('bank_name', 'ASC')->findAll();
        return view('bank_accounts/form', $data);
    }

    public function update($id)
    {
        $existing = $this->bankAccountModel->find($id);
        if (!$existing) {
            return redirect()->to('bank_accounts')->with('error', 'Bank account not found.');
        }

        $data = $this->request->getPost();
        if (empty($data['account_type'])) {
            $data['account_type'] = 'Bank';
        }
        if (!isset($data['current_balance']) || $data['current_balance'] === '') {
            $data['current_balance'] = 0.00;
        }

        $rules = $this->bankAccountModel->getValidationRules();
        if (isset($rules['account_number'])) {
            $rules['account_number'] = str_replace('{id}', (string) $id, $rules['account_number']);
        }

        if ($data['account_type'] === 'Bank') {
            $rules['ifsc_code']   = 'required|exact_length[11]|alpha_numeric';
            $rules['bank_name']   = 'required|min_length[2]|max_length[100]';
            $rules['branch_name'] = 'required|min_length[2]|max_length[100]';
            if (!empty($data['ifsc_code'])) {
                $data['ifsc_code'] = strtoupper(trim($data['ifsc_code']));
            }
            if (empty(trim((string) ($data['account_sub_type'] ?? '')))) {
                $data['account_sub_type'] = 'Current Account';
            }
            if (empty(trim((string) ($data['account_name'] ?? '')))) {
                $branch = trim((string) ($data['branch_name'] ?? ''));
                $data['account_name'] = trim((string) ($data['bank_name'] ?? '')) . ($branch !== '' ? ' - ' . $branch : '');
            }
        } else {
            $rules['ifsc_code']      = 'permit_empty';
            $rules['bank_name']      = 'permit_empty|max_length[100]';
            $rules['account_number'] = 'permit_empty|max_length[50]';
            $rules['branch_name']    = 'permit_empty|max_length[100]';
            $data['ifsc_code'] = !empty($data['ifsc_code']) ? trim($data['ifsc_code']) : 'N/A';
            if (empty(trim((string) ($data['account_sub_type'] ?? '')))) {
                $data['account_sub_type'] = 'Cash in Hand';
            }
            if (trim((string) ($data['bank_name'] ?? '')) === '') {
                $data['bank_name'] = $data['account_sub_type'];
            }
            if (trim((string) ($data['account_name'] ?? '')) === '') {
                $data['account_name'] = $data['account_sub_type'];
            }
            if (trim((string) ($data['account_number'] ?? '')) === '') {
                $data['account_number'] = isset($existing['account_number']) && str_starts_with((string) $existing['account_number'], 'CASH-')
                    ? $existing['account_number']
                    : 'CASH-' . strtoupper(substr(uniqid('', true), -6));
            }
            if (trim((string) ($data['branch_name'] ?? '')) === '') {
                $data['branch_name'] = 'N/A';
            }
        }

        if (!$this->validateData($data, $rules, $this->bankAccountModel->getValidationMessages())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $newBalance = round((float) $data['current_balance'], 2);
        $oldBalance = round((float) ($existing['current_balance'] ?? 0), 2);
        $diff = round($newBalance - $oldBalance, 2);

        // Include id so Model's is_unique[...,id,{id}] rule resolves {id} during update()
        $data['id'] = $id;
        if (!$this->bankAccountModel->update($id, $data)) {
            return redirect()->back()->withInput()->with('errors', $this->bankAccountModel->errors() ?: ['Failed to update bank account.']);
        }

        if ($diff != 0.0) {
            (new \App\Models\BankTransactionModel())->save([
                'bank_account_id'  => $id,
                'transaction_date' => date('Y-m-d'),
                'type'             => $diff > 0 ? 'credit' : 'debit',
                'amount'           => abs($diff),
                'description'      => 'Manual Balance Adjustment on Account Edit',
                'balance_after'    => $newBalance,
            ]);
        }

        return redirect()->to('bank_accounts')->with('success', 'Bank account updated successfully.');
    }

    public function delete($id)
    {
        try {
            $this->bankAccountModel->delete($id);
            return redirect()->to('bank_accounts')->with('success', 'Bank account deleted successfully.');
        } catch (\Exception $e) {
            return redirect()->to('bank_accounts')->with('error', 'Unable to delete bank account: ' . $e->getMessage());
        }
    }
}
