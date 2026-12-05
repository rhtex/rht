<?php

namespace App\Controllers;

use App\Models\BankAccountModel;
use App\Models\ChequeDepositModel;
use App\Models\CustomerModel;
use App\Models\InvoicePaymentModel;

class ChequeDepositController extends BaseController
{
    protected $chequeModel;
    protected $customerModel;
    protected $bankModel;
    protected $paymentModel;

    public function __construct()
    {
        $this->chequeModel   = new ChequeDepositModel();
        $this->customerModel = new CustomerModel();
        $this->bankModel     = new BankAccountModel();
        $this->paymentModel  = new InvoicePaymentModel();
        helper(['form', 'url']);
    }

    public function index()
    {
        $filters = [
            'status'          => $this->request->getGet('status') ?: 'all',
            'customer_id'     => $this->request->getGet('customer_id') ?: '',
            'bank_account_id' => $this->request->getGet('bank_account_id') ?: '',
            'search'          => $this->request->getGet('search') ?: '',
        ];

        $data = [
            'title'         => 'Cheque Deposits',
            'deposits'      => $this->chequeModel->getDepositsWithDetails($filters),
            'stats'         => $this->chequeModel->getStats(),
            'filters'       => $filters,
            'customers'     => $this->customerModel->orderBy('name', 'ASC')->findAll(),
            'bank_accounts' => $this->bankModel->where('account_type', 'Bank')->where('status', 'active')->orderBy('bank_name', 'ASC')->findAll(),
        ];

        return view('cheque_deposits/index', $data);
    }

    public function create()
    {
        $prefillPayment = null;
        $paymentId = (int) ($this->request->getGet('payment_id') ?? 0);
        if ($paymentId > 0) {
            $prefillPayment = $this->paymentModel->find($paymentId);
        }

        $data = [
            'title'            => 'New Cheque Deposit',
            'deposit'          => null,
            'deposit_number'   => $this->chequeModel->generateDepositNumber(),
            'prefill_payment'  => $prefillPayment,
            'pending_payments' => $this->chequeModel->getPendingChequePayments($paymentId),
            'customers'        => $this->customerModel->orderBy('name', 'ASC')->findAll(),
            'bank_accounts'    => $this->bankModel->where('account_type', 'Bank')->where('status', 'active')->orderBy('bank_name', 'ASC')->findAll(),
        ];

        return view('cheque_deposits/form', $data);
    }

    public function store()
    {
        $rules = [
            'customer_id'   => 'required|integer',
            'cheque_number' => 'required|max_length[100]',
            'cheque_date'   => 'required|valid_date',
            'amount'        => 'required|decimal|greater_than[0]',
            'status'        => 'required|in_list[Received,Deposited,Cleared,Bounced]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $status = (string) $this->request->getPost('status');
        $bankAccountId = (int) ($this->request->getPost('bank_account_id') ?? 0);
        $depositDate = trim((string) ($this->request->getPost('deposit_date') ?? ''));
        $invoicePaymentId = (int) ($this->request->getPost('invoice_payment_id') ?? 0);

        if (in_array($status, ['Deposited', 'Cleared'], true) && $bankAccountId <= 0) {
            return redirect()->back()->withInput()->with('error', 'Please select a Bank Account when status is Deposited or Cleared.');
        }

        if (in_array($status, ['Deposited', 'Cleared'], true) && $depositDate === '') {
            $depositDate = date('Y-m-d');
        }

        $depositNo = trim((string) ($this->request->getPost('deposit_number') ?? ''));
        if ($depositNo === '') {
            $depositNo = $this->chequeModel->generateDepositNumber();
        }

        $payload = [
            'deposit_number'     => $depositNo,
            'customer_id'        => (int) $this->request->getPost('customer_id'),
            'invoice_payment_id' => $invoicePaymentId > 0 ? $invoicePaymentId : null,
            'bank_account_id'    => $bankAccountId > 0 ? $bankAccountId : null,
            'cheque_number'      => trim((string) $this->request->getPost('cheque_number')),
            'cheque_date'        => (string) $this->request->getPost('cheque_date'),
            'cheque_bank_name'   => trim((string) ($this->request->getPost('cheque_bank_name') ?? '')) ?: null,
            'deposit_date'       => $depositDate !== '' ? $depositDate : null,
            'amount'             => (float) $this->request->getPost('amount'),
            'status'             => $status,
            'notes'              => trim((string) ($this->request->getPost('notes') ?? '')) ?: null,
            'created_by'         => session()->get('user_id') ? (int) session()->get('user_id') : null,
        ];

        $newId = (int) $this->chequeModel->insert($payload, true);
        $this->chequeModel->logHistory(
            $newId,
            $status === 'Received' ? 'Created' : $status,
            null,
            $status,
            $bankAccountId > 0 ? $bankAccountId : null,
            $depositDate !== '' ? $depositDate : null,
            $payload['notes']
        );

        // Sync bank_account_id back to linked invoice_payment if deposited/cleared and currently unset
        if ($invoicePaymentId > 0 && $bankAccountId > 0 && in_array($status, ['Deposited', 'Cleared'], true)) {
            $pmt = $this->paymentModel->find($invoicePaymentId);
            if ($pmt && empty($pmt['bank_account_id'])) {
                $this->paymentModel->update($invoicePaymentId, ['bank_account_id' => $bankAccountId]);
            }
        }

        return redirect()->to(site_url('cheque_deposits'))->with('success', 'Cheque Deposit ' . $depositNo . ' saved successfully.');
    }

    public function view($id)
    {
        $deposit = $this->chequeModel->getDepositById((int) $id);
        if (!$deposit) {
            return redirect()->to(site_url('cheque_deposits'))->with('error', 'Cheque deposit record not found.');
        }

        $data = [
            'title'         => 'Cheque Deposit ' . $deposit['deposit_number'],
            'deposit'       => $deposit,
            'history'       => $this->chequeModel->getHistoryForDeposit((int) $id),
            'bank_accounts' => $this->bankModel->where('account_type', 'Bank')->where('status', 'active')->orderBy('bank_name', 'ASC')->findAll(),
        ];

        return view('cheque_deposits/view', $data);
    }

    public function edit($id)
    {
        $deposit = $this->chequeModel->find((int) $id);
        if (!$deposit) {
            return redirect()->to(site_url('cheque_deposits'))->with('error', 'Cheque deposit record not found.');
        }

        $data = [
            'title'            => 'Edit Cheque Deposit ' . $deposit['deposit_number'],
            'deposit'          => $deposit,
            'deposit_number'   => $deposit['deposit_number'],
            'prefill_payment'  => null,
            'pending_payments' => $this->chequeModel->getPendingChequePayments((int) ($deposit['invoice_payment_id'] ?? 0)),
            'customers'        => $this->customerModel->orderBy('name', 'ASC')->findAll(),
            'bank_accounts'    => $this->bankModel->where('account_type', 'Bank')->where('status', 'active')->orderBy('bank_name', 'ASC')->findAll(),
            'history'          => $this->chequeModel->getHistoryForDeposit((int) $id),
        ];

        return view('cheque_deposits/form', $data);
    }

    public function update($id)
    {
        $deposit = $this->chequeModel->find((int) $id);
        if (!$deposit) {
            return redirect()->to(site_url('cheque_deposits'))->with('error', 'Cheque deposit record not found.');
        }

        $rules = [
            'customer_id'   => 'required|integer',
            'cheque_number' => 'required|max_length[100]',
            'cheque_date'   => 'required|valid_date',
            'amount'        => 'required|decimal|greater_than[0]',
            'status'        => 'required|in_list[Received,Deposited,Cleared,Bounced]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $status = (string) $this->request->getPost('status');
        $bankAccountId = (int) ($this->request->getPost('bank_account_id') ?? 0);
        $depositDate = trim((string) ($this->request->getPost('deposit_date') ?? ''));
        $invoicePaymentId = (int) ($this->request->getPost('invoice_payment_id') ?? 0);

        if (in_array($status, ['Deposited', 'Cleared'], true) && $bankAccountId <= 0) {
            return redirect()->back()->withInput()->with('error', 'Please select a Bank Account when status is Deposited or Cleared.');
        }

        if (in_array($status, ['Deposited', 'Cleared'], true) && $depositDate === '') {
            $depositDate = date('Y-m-d');
        }

        $payload = [
            'customer_id'        => (int) $this->request->getPost('customer_id'),
            'invoice_payment_id' => $invoicePaymentId > 0 ? $invoicePaymentId : null,
            'bank_account_id'    => $bankAccountId > 0 ? $bankAccountId : null,
            'cheque_number'      => trim((string) $this->request->getPost('cheque_number')),
            'cheque_date'        => (string) $this->request->getPost('cheque_date'),
            'cheque_bank_name'   => trim((string) ($this->request->getPost('cheque_bank_name') ?? '')) ?: null,
            'deposit_date'       => $depositDate !== '' ? $depositDate : null,
            'amount'             => (float) $this->request->getPost('amount'),
            'status'             => $status,
            'notes'              => trim((string) ($this->request->getPost('notes') ?? '')) ?: null,
            'updated_by'         => session()->get('user_id') ? (int) session()->get('user_id') : null,
        ];

        $this->chequeModel->update((int) $id, $payload);

        if (
            $deposit['status'] !== $status
            || (int) ($deposit['bank_account_id'] ?? 0) !== $bankAccountId
            || (string) ($deposit['deposit_date'] ?? '') !== $depositDate
        ) {
            $action = ($deposit['status'] === 'Bounced' && $status === 'Deposited') ? 'Redeposited' : 'Updated';
            $this->chequeModel->logHistory(
                (int) $id,
                $action,
                $deposit['status'],
                $status,
                $bankAccountId > 0 ? $bankAccountId : null,
                $depositDate !== '' ? $depositDate : null,
                $payload['notes']
            );
        }

        if ($invoicePaymentId > 0 && $bankAccountId > 0 && in_array($status, ['Deposited', 'Cleared'], true)) {
            $pmt = $this->paymentModel->find($invoicePaymentId);
            if ($pmt && empty($pmt['bank_account_id'])) {
                $this->paymentModel->update($invoicePaymentId, ['bank_account_id' => $bankAccountId]);
            }
        }

        return redirect()->to(site_url('cheque_deposits'))->with('success', 'Cheque Deposit ' . $deposit['deposit_number'] . ' updated.');
    }

    public function updateStatus($id)
    {
        $deposit = $this->chequeModel->find((int) $id);
        if (!$deposit) {
            return redirect()->to(site_url('cheque_deposits'))->with('error', 'Cheque deposit record not found.');
        }

        $newStatus = trim((string) ($this->request->getPost('status') ?? ''));
        if (!in_array($newStatus, ['Received', 'Deposited', 'Cleared', 'Bounced'], true)) {
            return redirect()->back()->with('error', 'Invalid status.');
        }

        $bankAccountId = (int) ($this->request->getPost('bank_account_id') ?? ($deposit['bank_account_id'] ?? 0));
        $depositDate = trim((string) ($this->request->getPost('deposit_date') ?? ($deposit['deposit_date'] ?? '')));

        if (in_array($newStatus, ['Deposited', 'Cleared'], true) && $bankAccountId <= 0) {
            return redirect()->back()->with('error', 'Please select a Bank Account to deposit this cheque.');
        }
        if (in_array($newStatus, ['Deposited', 'Cleared'], true) && $depositDate === '') {
            $depositDate = date('Y-m-d');
        }

        $remarks = trim((string) ($this->request->getPost('remarks') ?? ''));

        $this->chequeModel->update((int) $id, [
            'status'          => $newStatus,
            'bank_account_id' => $bankAccountId > 0 ? $bankAccountId : null,
            'deposit_date'    => $depositDate !== '' ? $depositDate : null,
            'updated_by'      => session()->get('user_id') ? (int) session()->get('user_id') : null,
        ]);

        $this->chequeModel->logHistory(
            (int) $id,
            $newStatus,
            $deposit['status'],
            $newStatus,
            $bankAccountId > 0 ? $bankAccountId : null,
            $depositDate !== '' ? $depositDate : null,
            $remarks !== '' ? $remarks : null
        );

        return redirect()->to(site_url('cheque_deposits'))->with('success', 'Cheque ' . $deposit['cheque_number'] . ' marked as ' . $newStatus . '.');
    }

    public function redeposit($id)
    {
        $deposit = $this->chequeModel->find((int) $id);
        if (!$deposit) {
            return redirect()->to(site_url('cheque_deposits'))->with('error', 'Cheque deposit record not found.');
        }

        if ($deposit['status'] !== 'Bounced') {
            return redirect()->back()->with('error', 'Only bounced cheques can be redeposited.');
        }

        $bankAccountId = (int) ($this->request->getPost('bank_account_id') ?? 0);
        $depositDate   = trim((string) ($this->request->getPost('deposit_date') ?? ''));
        $remarks       = trim((string) ($this->request->getPost('remarks') ?? ''));

        if ($bankAccountId <= 0) {
            return redirect()->back()->with('error', 'Please select a Bank Account to redeposit this cheque.');
        }
        if ($depositDate === '') {
            $depositDate = date('Y-m-d');
        }

        $this->chequeModel->update((int) $id, [
            'status'          => 'Deposited',
            'bank_account_id' => $bankAccountId,
            'deposit_date'    => $depositDate,
            'updated_by'      => session()->get('user_id') ? (int) session()->get('user_id') : null,
        ]);

        $this->chequeModel->logHistory(
            (int) $id,
            'Redeposited',
            'Bounced',
            'Deposited',
            $bankAccountId,
            $depositDate,
            $remarks !== '' ? $remarks : 'Cheque redeposited after bounce'
        );

        return redirect()->to(site_url('cheque_deposits'))->with('success', 'Cheque ' . $deposit['cheque_number'] . ' redeposited successfully.');
    }

    public function history($id)
    {
        $deposit = $this->chequeModel->find((int) $id);
        if (!$deposit) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Not found']);
        }

        return $this->response->setJSON([
            'deposit' => $deposit,
            'history' => $this->chequeModel->getHistoryForDeposit((int) $id),
        ]);
    }

    public function delete($id)
    {
        $deposit = $this->chequeModel->find((int) $id);
        if (!$deposit) {
            return redirect()->to(site_url('cheque_deposits'))->with('error', 'Cheque deposit record not found.');
        }

        $this->chequeModel->delete((int) $id);
        return redirect()->to(site_url('cheque_deposits'))->with('success', 'Cheque deposit deleted.');
    }
}
