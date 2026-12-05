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

        $indianBankModel = new \App\Models\IndianBankModel();

        $data = [
            'title'            => 'New Cheque Deposit',
            'deposit'          => null,
            'deposit_number'   => $this->chequeModel->generateDepositNumber(),
            'prefill_payment'  => $prefillPayment,
            'pending_payments' => $this->chequeModel->getPendingChequePayments($paymentId),
            'customers'        => $this->customerModel->orderBy('name', 'ASC')->findAll(),
            'bank_accounts'    => $this->bankModel->where('account_type', 'Bank')->where('status', 'active')->orderBy('bank_name', 'ASC')->findAll(),
            'indian_banks'     => $indianBankModel->where('status', 'active')->orderBy('bank_name', 'ASC')->findAll(),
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
            'cheque_image'  => 'permit_empty|max_size[cheque_image,5120]|is_image[cheque_image]',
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
            'cheque_image'       => $this->handleChequeImageUpload(),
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

        $invoiceModel = new \App\Models\InvoiceModel();
        $openInvoices = $invoiceModel->where('customer_id', (int) $deposit['customer_id'])
            ->where('balance >', 0)
            ->where('status !=', 'Void')
            ->orderBy('invoice_date', 'DESC')
            ->findAll();

        $customerPayments = $this->paymentModel->select('invoice_payments.*, invoices.invoice_number')
            ->join('invoices', 'invoices.id = invoice_payments.invoice_id', 'left')
            ->where('invoice_payments.customer_id', (int) $deposit['customer_id'])
            ->orderBy('invoice_payments.payment_date', 'DESC')
            ->orderBy('invoice_payments.id', 'DESC')
            ->findAll(100);

        $data = [
            'title'             => 'Cheque Deposit ' . $deposit['deposit_number'],
            'deposit'           => $deposit,
            'history'           => $this->chequeModel->getHistoryForDeposit((int) $id),
            'bank_accounts'     => $this->bankModel->where('account_type', 'Bank')->where('status', 'active')->orderBy('bank_name', 'ASC')->findAll(),
            'open_invoices'     => $openInvoices,
            'customer_payments' => $customerPayments,
        ];

        return view('cheque_deposits/view', $data);
    }

    public function edit($id)
    {
        $deposit = $this->chequeModel->find((int) $id);
        if (!$deposit) {
            return redirect()->to(site_url('cheque_deposits'))->with('error', 'Cheque deposit record not found.');
        }

        $indianBankModel = new \App\Models\IndianBankModel();

        $data = [
            'title'            => 'Edit Cheque Deposit ' . $deposit['deposit_number'],
            'deposit'          => $deposit,
            'deposit_number'   => $deposit['deposit_number'],
            'prefill_payment'  => null,
            'pending_payments' => $this->chequeModel->getPendingChequePayments((int) ($deposit['invoice_payment_id'] ?? 0)),
            'customers'        => $this->customerModel->orderBy('name', 'ASC')->findAll(),
            'bank_accounts'    => $this->bankModel->where('account_type', 'Bank')->where('status', 'active')->orderBy('bank_name', 'ASC')->findAll(),
            'indian_banks'     => $indianBankModel->where('status', 'active')->orderBy('bank_name', 'ASC')->findAll(),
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
            'cheque_image'  => 'permit_empty|max_size[cheque_image,5120]|is_image[cheque_image]',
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
            'cheque_image'       => $this->handleChequeImageUpload($deposit['cheque_image'] ?? null),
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

    public function linkPayment($id)
    {
        $deposit = $this->chequeModel->find((int) $id);
        if (!$deposit) {
            return redirect()->to(site_url('cheque_deposits'))->with('error', 'Cheque deposit record not found.');
        }

        if ($deposit['status'] !== 'Cleared') {
            return redirect()->back()->with('error', 'Only cleared cheques can be linked to an invoice or payment.');
        }

        $linkMode = (string) ($this->request->getPost('link_mode') ?? 'invoice');

        if ($linkMode === 'existing') {
            $paymentId = (int) ($this->request->getPost('invoice_payment_id') ?? 0);
            if ($paymentId <= 0) {
                return redirect()->back()->with('error', 'Please select an existing payment.');
            }
            $pmt = $this->paymentModel->find($paymentId);
            if (!$pmt || (int) $pmt['customer_id'] !== (int) $deposit['customer_id']) {
                return redirect()->back()->with('error', 'Selected payment does not belong to this customer.');
            }

            $this->chequeModel->update((int) $id, [
                'invoice_payment_id' => $paymentId,
                'updated_by'         => session()->get('user_id') ? (int) session()->get('user_id') : null,
            ]);

            if (!empty($deposit['bank_account_id']) && empty($pmt['bank_account_id'])) {
                $this->paymentModel->update($paymentId, ['bank_account_id' => (int) $deposit['bank_account_id']]);
            }

            $this->chequeModel->logHistory(
                (int) $id,
                'Linked Payment',
                $deposit['status'],
                $deposit['status'],
                !empty($deposit['bank_account_id']) ? (int) $deposit['bank_account_id'] : null,
                $deposit['deposit_date'] ?: null,
                'Linked to existing payment ' . ($pmt['payment_number'] ?? ('#' . $paymentId))
            );

            return redirect()->to(site_url('cheque_deposits/view/' . $id))->with('success', 'Cheque linked to payment ' . ($pmt['payment_number'] ?? '') . '.');
        }

        // Create new invoice payment and apply to selected invoice
        $invoiceId   = (int) ($this->request->getPost('invoice_id') ?? 0);
        $payAmount   = (float) ($this->request->getPost('amount') ?? $deposit['amount']);
        $paymentDate = trim((string) ($this->request->getPost('payment_date') ?? ''));
        if ($paymentDate === '') {
            $paymentDate = !empty($deposit['deposit_date']) ? $deposit['deposit_date'] : date('Y-m-d');
        }

        $invoiceModel = new \App\Models\InvoiceModel();
        $invoice = $invoiceModel->find($invoiceId);
        if (!$invoice || (int) $invoice['customer_id'] !== (int) $deposit['customer_id']) {
            return redirect()->back()->with('error', 'Please select a valid invoice for this customer.');
        }

        if ($payAmount <= 0 || $payAmount > ((float) $invoice['balance'] + 0.01)) {
            return redirect()->back()->with('error', 'Payment amount must be greater than 0 and cannot exceed invoice balance (₹' . number_format((float) $invoice['balance'], 2) . ').');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $paymentNumber = $this->paymentModel->generatePaymentNumber();
        $paymentData = [
            'invoice_id'       => $invoiceId,
            'customer_id'      => (int) $deposit['customer_id'],
            'payment_type'     => 'invoice_payment',
            'payment_number'   => $paymentNumber,
            'payment_date'     => $paymentDate,
            'payment_mode'     => 'Check',
            'amount'           => $payAmount,
            'discount_amount'  => 0,
            'mahimai_amount'   => 0,
            'postal_charges'   => 0,
            'reference_number' => $deposit['cheque_number'],
            'bank_account_id'  => !empty($deposit['bank_account_id']) ? (int) $deposit['bank_account_id'] : null,
            'notes'            => 'Cheque Deposit ' . $deposit['deposit_number'] . ' (Chq #' . $deposit['cheque_number'] . ')',
            'created_by'       => session()->get('user_id') ? (int) session()->get('user_id') : null,
            'updated_by'       => session()->get('user_id') ? (int) session()->get('user_id') : null,
        ];

        $this->paymentModel->insert($paymentData);
        $paymentId = (int) $this->paymentModel->getInsertID();

        $accountingModel = new \App\Models\AccountingModel();
        $paymentRef = 'Payment: ' . $paymentNumber . ' (Ref: ' . $invoice['invoice_number'] . ')';
        $accountingModel->postEntry('Bank Account', $paymentDate, $payAmount, 0, $paymentRef, 'invoice_payment', $paymentId);
        $accountingModel->postEntry('Accounts Receivable', $paymentDate, 0, $payAmount, 'Gross settlement for ' . $paymentNumber, 'invoice_payment', $paymentId);

        $newPaidAmount = (float) $invoice['paid_amount'] + $payAmount;
        $invoiceModel->update($invoiceId, ['paid_amount' => $newPaidAmount]);
        $invoiceModel->updateBalance($invoiceId);

        $this->chequeModel->update((int) $id, [
            'invoice_payment_id' => $paymentId,
            'updated_by'         => session()->get('user_id') ? (int) session()->get('user_id') : null,
        ]);

        $this->chequeModel->logHistory(
            (int) $id,
            'Linked to Invoice',
            $deposit['status'],
            $deposit['status'],
            !empty($deposit['bank_account_id']) ? (int) $deposit['bank_account_id'] : null,
            $deposit['deposit_date'] ?: null,
            'Applied ₹' . number_format($payAmount, 2) . ' to ' . $invoice['invoice_number'] . ' via Payment ' . $paymentNumber
        );

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->with('error', 'Failed to link invoice and create payment.');
        }

        return redirect()->to(site_url('cheque_deposits/view/' . $id))->with('success', 'Created payment ' . $paymentNumber . ' and linked to invoice ' . $invoice['invoice_number'] . '.');
    }

    public function customerLastBank($customerId)
    {
        $last = $this->chequeModel
            ->select('cheque_bank_name')
            ->where('customer_id', (int) $customerId)
            ->where('cheque_bank_name IS NOT NULL')
            ->where('cheque_bank_name !=', '')
            ->orderBy('id', 'DESC')
            ->first();

        return $this->response->setJSON([
            'bank_name' => $last['cheque_bank_name'] ?? '',
        ]);
    }

    public function extractOcr()
    {
        $apiKey = trim((string) (env('GEMINI_API_KEY') ?: get_setting('gemini_api_key', '')));
        if ($apiKey === '') {
            return $this->response->setJSON(['mode' => 'client_ocr']);
        }

        $img = $this->request->getFile('cheque_image');
        if (!$img || !$img->isValid()) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Invalid cheque image']);
        }

        $mime = $img->getMimeType() ?: 'image/jpeg';
        $b64  = base64_encode((string) file_get_contents($img->getTempName()));

        $prompt = 'Extract these fields from this Indian bank cheque image and return strict JSON with keys: '
            . 'bank_name (string, full bank name), '
            . 'cheque_number (string, 6-digit cheque number from bottom MICR band), '
            . 'cheque_date (string in YYYY-MM-DD format, or empty string if unreadable), '
            . 'amount (number or string numeric value without commas/symbols, or empty string), '
            . 'payee_name (string, name on the Pay line, or empty string). '
            . 'If a field is not legible, return empty string.';

        $payload = json_encode([
            'contents' => [[
                'parts' => [
                    ['text' => $prompt],
                    ['inline_data' => ['mime_type' => $mime, 'data' => $b64]],
                ],
            ]],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'temperature'      => 0.1,
            ],
        ]);

        $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . urlencode($apiKey));
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_TIMEOUT        => 25,
        ]);
        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code < 200 || $code >= 300 || !$resp) {
            return $this->response->setJSON(['mode' => 'client_ocr', 'fallback_reason' => 'API error ' . $code]);
        }

        $decoded = json_decode($resp, true);
        $jsonText = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? '';
        $fields = json_decode($jsonText, true);
        if (!is_array($fields)) {
            return $this->response->setJSON(['mode' => 'client_ocr']);
        }

        return $this->response->setJSON([
            'mode' => 'gemini',
            'data' => [
                'bank_name'     => trim((string) ($fields['bank_name'] ?? '')),
                'cheque_number' => preg_replace('/\D/', '', (string) ($fields['cheque_number'] ?? '')),
                'cheque_date'   => trim((string) ($fields['cheque_date'] ?? '')),
                'amount'        => is_numeric($fields['amount'] ?? null) ? number_format((float) $fields['amount'], 2, '.', '') : '',
                'payee_name'    => trim((string) ($fields['payee_name'] ?? '')),
            ],
        ]);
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

        if (!empty($deposit['cheque_image'])) {
            $imgPath = ROOTPATH . 'public/uploads/cheque_deposits/' . $deposit['cheque_image'];
            if (is_file($imgPath)) {
                @unlink($imgPath);
            }
        }

        $this->chequeModel->delete((int) $id);
        return redirect()->to(site_url('cheque_deposits'))->with('success', 'Cheque deposit deleted.');
    }

    private function handleChequeImageUpload(?string $existingFilename = null): ?string
    {
        $img = $this->request->getFile('cheque_image');
        if (!$img || !$img->isValid() || $img->hasMoved()) {
            return $existingFilename;
        }

        $uploadDir = ROOTPATH . 'public/uploads/cheque_deposits';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $newName = $img->getRandomName();
        $img->move($uploadDir, $newName);

        if ($existingFilename) {
            $oldPath = $uploadDir . '/' . $existingFilename;
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        return $newName;
    }
}
