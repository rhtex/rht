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
        ChequeDepositModel::ensureChallanColumn();
        $this->chequeModel   = new ChequeDepositModel();
        $this->customerModel = new CustomerModel();
        $this->bankModel     = new BankAccountModel();
        $this->paymentModel  = new InvoicePaymentModel();
        helper(['form', 'url']);
    }

    public function index()
    {
        $filters = [
            'status'          => $this->request->getGet('status') ?: 'active',
            'customer_id'     => $this->request->getGet('customer_id') ?: '',
            'bank_account_id' => $this->request->getGet('bank_account_id') ?: '',
            'search'          => $this->request->getGet('search') ?: '',
        ];

        $data = [
            'title'         => 'Cheque Deposits',
            'deposits'      => $this->chequeModel->getDepositsWithDetails($filters),
            'stats'         => $this->chequeModel->getStats(),
            'filters'       => $filters,
            'customers'     => $this->customerModel->getActiveCustomersWithCity(),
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

        $cloneDeposit = null;
        $cloneId = (int) ($this->request->getGet('clone_id') ?? 0);
        if ($cloneId > 0) {
            $cloneDeposit = $this->chequeModel->find($cloneId);
        }

        $indianBankModel = new \App\Models\IndianBankModel();

        $data = [
            'title'            => $cloneDeposit ? 'Clone Cheque Deposit' : 'New Cheque Deposit',
            'deposit'          => null,
            'clone_deposit'    => $cloneDeposit,
            'deposit_number'   => $this->chequeModel->generateDepositNumber(),
            'prefill_payment'  => $prefillPayment,
            'pending_payments' => $this->chequeModel->getPendingChequePayments($paymentId),
            'customers'        => $this->customerModel->getActiveCustomersWithCity(),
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
            'status'        => 'required|in_list[Received,Rescheduled,Deposited,Cleared,Bounced]',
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

        if ($this->request->getPost('save_action') === 'save_and_clone') {
            return redirect()->to(site_url('cheque_deposits/create?clone_id=' . $newId))
                ->with('success', 'Cheque Deposit ' . $depositNo . ' saved. Ready to enter next cheque number.');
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
            'customers'        => $this->customerModel->getActiveCustomersWithCity(),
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
            'status'        => 'required|in_list[Received,Rescheduled,Deposited,Cleared,Bounced]',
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
        if (!in_array($newStatus, ['Received', 'Rescheduled', 'Deposited', 'Cleared', 'Bounced'], true)) {
            return redirect()->back()->with('error', 'Invalid status.');
        }

        $bankAccountId = (int) ($this->request->getPost('bank_account_id') ?? ($deposit['bank_account_id'] ?? 0));
        $depositDate = trim((string) ($this->request->getPost('deposit_date') ?? ($deposit['deposit_date'] ?? '')));

        if ($newStatus === 'Deposited' && $bankAccountId <= 0) {
            return redirect()->back()->with('error', 'Please select a Bank Account to deposit this cheque.');
        }
        if (in_array($newStatus, ['Deposited', 'Cleared'], true) && $depositDate === '') {
            $depositDate = date('Y-m-d');
        }

        $remarks = trim((string) ($this->request->getPost('remarks') ?? ''));

        $challanFile = $this->request->getFile('challan_image');
        if ($challanFile && $challanFile->getError() !== UPLOAD_ERR_NO_FILE) {
            if (!$this->validate(['challan_image' => 'max_size[challan_image,15360]|is_image[challan_image]'])) {
                $errMsg = implode(' ', $this->validator->getErrors());
                return redirect()->back()->with('error', $errMsg ?: 'Challan must be a valid image file (max 15MB).');
            }
        }
        $uploadedChallan = $this->handleChequeImageUpload(null, 'challan_image');
        $challanImage    = $uploadedChallan ?: ($deposit['challan_image'] ?? null);

        $this->chequeModel->update((int) $id, [
            'status'          => $newStatus,
            'bank_account_id' => $bankAccountId > 0 ? $bankAccountId : null,
            'deposit_date'    => $depositDate !== '' ? $depositDate : null,
            'challan_image'   => $challanImage,
            'updated_by'      => session()->get('user_id') ? (int) session()->get('user_id') : null,
        ]);

        $bounceExpenseNote = '';
        if ($newStatus === 'Bounced') {
            $bankFees   = max(0.0, (float) ($this->request->getPost('bank_fees') ?? 0));
            $gstPercent = max(0.0, (float) ($this->request->getPost('gst_percent') ?? 0));
            $bounceDate = trim((string) ($this->request->getPost('bounce_date') ?? ''));
            if ($bounceDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $bounceDate)) {
                $bounceDate = date('Y-m-d');
            }

            if ($bankFees > 0) {
                $catModel = new \App\Models\ExpenseCategoryModel();
                $catRow   = $catModel->where('category_name', 'Cheque Bounce Charges')->first();
                if ($catRow) {
                    $catId = (int) $catRow['id'];
                } else {
                    $catModel->skipValidation(true)->insert([
                        'category_name' => 'Cheque Bounce Charges',
                        'description'   => 'Bank fees and GST charged for bounced cheques',
                        'status'        => 'active',
                    ]);
                    $catId = (int) $catModel->getInsertID();
                }

                $subtotal  = round($bankFees, 2);
                $isGstBill = $gstPercent > 0 ? 1 : 0;
                $taxAmt    = $isGstBill ? round($subtotal * $gstPercent / 100, 2) : 0.0;
                $cgstAmt   = $isGstBill ? round($taxAmt / 2, 2) : 0.0;
                $sgstAmt   = $isGstBill ? round($taxAmt - $cgstAmt, 2) : 0.0;
                $totalAmt  = round($subtotal + $taxAmt, 2);

                $paidTo = 'Bank';
                if ($bankAccountId > 0) {
                    $ba = $this->bankAccountModel->find($bankAccountId);
                    if ($ba && !empty($ba['bank_name'])) {
                        $paidTo = (string) $ba['bank_name'];
                    }
                }

                $userId = session()->get('user_id') ? (int) session()->get('user_id') : null;
                $expDesc = 'Cheque Bounce Charges for Cheque #' . $deposit['cheque_number']
                    . ' (' . $deposit['deposit_number'] . ')'
                    . ($remarks !== '' ? ' - ' . $remarks : '');

                $expenseModel = new \App\Models\ExpenseModel();
                $expenseModel->skipValidation(true)->insert([
                    'expense_date'     => $bounceDate,
                    'category_id'      => $catId,
                    'category'         => 'Cheque Bounce Charges',
                    'vendor_id'        => null,
                    'paid_to'          => $paidTo,
                    'is_gst_bill'      => $isGstBill,
                    'is_inter_state'   => 0,
                    'vendor_gstin'     => null,
                    'subtotal'         => $subtotal,
                    'tax_percentage'   => $gstPercent,
                    'tax_amount'       => $taxAmt,
                    'cgst_amount'      => $cgstAmt,
                    'sgst_amount'      => $sgstAmt,
                    'igst_amount'      => 0.0,
                    'is_gst_inclusive' => 0,
                    'roundoff_amount'  => 0.0,
                    'amount'           => $totalAmt,
                    'description'      => $expDesc,
                    'payment_mode'     => 'Bank Transfer',
                    'bank_account_id'  => $bankAccountId > 0 ? $bankAccountId : null,
                    'reference_number' => $deposit['cheque_number'],
                    'created_by'       => $userId,
                    'updated_by'       => $userId,
                ]);

                $bounceExpenseNote = 'Bank Fees: ₹' . number_format($subtotal, 2)
                    . ($isGstBill ? ' + GST ' . rtrim(rtrim(number_format($gstPercent, 2), '0'), '.') . '% (₹' . number_format($taxAmt, 2) . ')' : '')
                    . ' = ₹' . number_format($totalAmt, 2) . ' recorded in Expenses (Cheque Bounce Charges).';
            }
        }

        $historyRemarks = trim($remarks . ($bounceExpenseNote !== '' ? ($remarks !== '' ? ' | ' : '') . $bounceExpenseNote : ''));

        $this->chequeModel->logHistory(
            (int) $id,
            $newStatus,
            $deposit['status'],
            $newStatus,
            $bankAccountId > 0 ? $bankAccountId : null,
            $depositDate !== '' ? $depositDate : null,
            $historyRemarks !== '' ? $historyRemarks : null,
            $uploadedChallan
        );

        $successMsg = 'Cheque ' . $deposit['cheque_number'] . ' marked as ' . $newStatus . '.'
            . ($bounceExpenseNote !== '' ? ' ' . $bounceExpenseNote : '');
        return redirect()->to(site_url('cheque_deposits'))->with('success', $successMsg);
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

        $challanFile = $this->request->getFile('challan_image');
        if ($challanFile && $challanFile->getError() !== UPLOAD_ERR_NO_FILE) {
            if (!$this->validate(['challan_image' => 'max_size[challan_image,15360]|is_image[challan_image]'])) {
                $errMsg = implode(' ', $this->validator->getErrors());
                return redirect()->back()->with('error', $errMsg ?: 'Challan must be a valid image file (max 15MB).');
            }
        }
        $uploadedChallan = $this->handleChequeImageUpload(null, 'challan_image');
        $challanImage    = $uploadedChallan ?: ($deposit['challan_image'] ?? null);

        $this->chequeModel->update((int) $id, [
            'status'          => 'Deposited',
            'bank_account_id' => $bankAccountId,
            'deposit_date'    => $depositDate,
            'challan_image'   => $challanImage,
            'updated_by'      => session()->get('user_id') ? (int) session()->get('user_id') : null,
        ]);

        $this->chequeModel->logHistory(
            (int) $id,
            'Redeposited',
            'Bounced',
            'Deposited',
            $bankAccountId,
            $depositDate,
            $remarks !== '' ? $remarks : 'Cheque redeposited after bounce',
            $uploadedChallan
        );

        return redirect()->to(site_url('cheque_deposits'))->with('success', 'Cheque ' . $deposit['cheque_number'] . ' redeposited successfully.');
    }

    public function reschedule($id)
    {
        $deposit = $this->chequeModel->find((int) $id);
        if (!$deposit) {
            return redirect()->to(site_url('cheque_deposits'))->with('error', 'Cheque deposit record not found.');
        }

        if (!in_array($deposit['status'], ['Received', 'Rescheduled', 'Deposited'], true)) {
            return redirect()->back()->with('error', 'Only Received, Rescheduled, or Deposited cheques can be rescheduled for balance check failure.');
        }

        $newDate        = trim((string) ($this->request->getPost('deposit_date') ?? ''));
        $remarks        = trim((string) ($this->request->getPost('remarks') ?? ''));
        $rescheduleType = trim((string) ($this->request->getPost('reschedule_type') ?? 'balance_failed'));
        $reason         = trim((string) ($this->request->getPost('reason') ?? ''));
        $otherReason    = trim((string) ($this->request->getPost('other_reason') ?? ''));

        if ($newDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $newDate)) {
            return redirect()->back()->with('error', 'Please select a valid new deposit date.');
        }

        if ($rescheduleType === 'general') {
            $allowedReasons = ['On Customer Request', 'Missed the Schedule', 'Others'];
            if (!in_array($reason, $allowedReasons, true)) {
                return redirect()->back()->with('error', 'Please select a valid reschedule reason.');
            }
            if ($reason === 'Others' && $otherReason === '') {
                return redirect()->back()->with('error', 'Please enter comments for the Other reason.');
            }
        }

        // Ensure Rescheduled exists in ENUM on deployed servers even if migration hasn't run yet
        $dbEnum = \Config\Database::connect();
        $colInfo = $dbEnum->query("SHOW COLUMNS FROM `cheque_deposits` LIKE 'status'")->getRowArray();
        if ($colInfo && !str_contains((string) ($colInfo['Type'] ?? ''), 'Rescheduled')) {
            $dbEnum->query("ALTER TABLE `cheque_deposits` MODIFY COLUMN `status` ENUM('Received','Rescheduled','Deposited','Cleared','Bounced') NOT NULL DEFAULT 'Received'");
        }

        $oldDate    = !empty($deposit['deposit_date']) ? date('d M Y', strtotime($deposit['deposit_date'])) : 'Not set';
        $newDateFmt = date('d M Y', strtotime($newDate));

        if ($rescheduleType === 'general') {
            $reasonText = $reason === 'Others' ? ('Others: ' . $otherReason) : $reason;
            $historyAction  = 'Cheque Rescheduled';
            $historyRemarks = 'Rescheduled from ' . $oldDate . ' to ' . $newDateFmt
                . ' | Reason: ' . $reasonText
                . ($remarks !== '' ? ' | Remarks: ' . $remarks : '');
        } else {
            $historyAction  = 'Balance Failed / Rescheduled';
            $historyRemarks = 'Balance check failed before bounce — rescheduled from ' . $oldDate . ' to ' . $newDateFmt
                . ($remarks !== '' ? '. ' . $remarks : '');
        }

        $this->chequeModel->update((int) $id, [
            'status'       => 'Rescheduled',
            'deposit_date' => $newDate,
            'updated_by'   => session()->get('user_id') ? (int) session()->get('user_id') : null,
        ]);

        $this->chequeModel->logHistory(
            (int) $id,
            $historyAction,
            $deposit['status'],
            'Rescheduled',
            !empty($deposit['bank_account_id']) ? (int) $deposit['bank_account_id'] : null,
            $newDate,
            $historyRemarks
        );

        if ($rescheduleType === 'general') {
            return redirect()->back()->with('success', 'Cheque ' . $deposit['cheque_number'] . ' rescheduled to ' . $newDateFmt . ' (' . $reasonText . ').');
        }

        // Auto-create a high-priority task to contact the concerned customer
        $customerName  = 'Customer';
        $customerPhone = '';
        if (!empty($deposit['customer_id'])) {
            $cust = $this->customerModel->find((int) $deposit['customer_id']);
            if ($cust) {
                $customerName  = (string) ($cust['name'] ?? 'Customer');
                $customerPhone = trim((string) ($cust['phone'] ?? ($cust['whatsapp_number'] ?? '')));
            }
        }

        \App\Models\CalendarReminderModel::ensureSchema();
        $reminderModel = new \App\Models\CalendarReminderModel();
        $taskTitle = 'Contact ' . $customerName . ' - Cheque #' . $deposit['cheque_number'] . ' Balance Failed';
        $taskDesc  = 'Balance check failed before bounce for Cheque #' . $deposit['cheque_number']
            . ' (' . $deposit['deposit_number'] . '), Amount: ₹' . number_format((float) $deposit['amount'], 2) . '.'
            . ($customerPhone !== '' ? ' Phone: ' . $customerPhone . '.' : '')
            . ' Deposit rescheduled from ' . $oldDate . ' to ' . $newDateFmt . '.'
            . ($remarks !== '' ? ' Remarks: ' . $remarks : '');

        $taskData = [
            'title'         => mb_substr($taskTitle, 0, 150),
            'description'   => $taskDesc,
            'reminder_date' => date('Y-m-d'),
            'reminder_time' => null,
            'priority'      => 'high',
            'assigned_to'   => null,
            'status'        => 'yet_to_assign',
            'is_notified'   => 0,
        ];
        $reminderModel->insert($taskData);
        $taskId = (int) $reminderModel->getInsertID();

        if ($taskId > 0) {
            $db = \Config\Database::connect();
            if ($db->tableExists('calendar_reminder_history')) {
                $db->table('calendar_reminder_history')->insert([
                    'reminder_id'     => $taskId,
                    'reminder_title'  => $taskData['title'],
                    'action'          => 'created',
                    'summary'         => 'Auto-created from Cheque Deposit #' . $deposit['deposit_number'] . ' (Balance Check Failed)',
                    'old_values'      => null,
                    'new_values'      => json_encode($taskData),
                    'changed_by'      => session()->get('user_id') ? (int) session()->get('user_id') : null,
                    'changed_by_name' => (string) (session()->get('name') ?? session()->get('username') ?? 'System'),
                    'created_at'      => date('Y-m-d H:i:s'),
                ]);
            }
        }

        return redirect()->back()->with('success', 'Cheque ' . $deposit['cheque_number'] . ' rescheduled to ' . $newDateFmt . ' and a follow-up task was created to contact ' . $customerName . '.');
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

    public function uploadImage($id)
    {
        $deposit = $this->chequeModel->find((int) $id);
        if (!$deposit) {
            return redirect()->to(site_url('cheque_deposits'))->with('error', 'Cheque deposit record not found.');
        }

        $rules = [
            'cheque_image' => 'uploaded[cheque_image]|max_size[cheque_image,15360]|is_image[cheque_image]',
        ];
        if (!$this->validate($rules)) {
            $errMsg = implode(' ', $this->validator->getErrors());
            return redirect()->back()->with('error', $errMsg ?: 'Please select a valid image file (max 15MB).');
        }

        $newFilename = $this->handleChequeImageUpload($deposit['cheque_image'] ?? null);
        $this->chequeModel->update((int) $id, [
            'cheque_image' => $newFilename,
            'updated_by'   => session()->get('user_id') ? (int) session()->get('user_id') : null,
        ]);

        return redirect()->to(site_url('cheque_deposits/view/' . $id))->with('success', 'Cheque image uploaded successfully.');
    }

    public function uploadChallan($id)
    {
        $deposit = $this->chequeModel->find((int) $id);
        if (!$deposit) {
            return redirect()->to(site_url('cheque_deposits'))->with('error', 'Cheque deposit record not found.');
        }

        $rules = [
            'challan_image' => 'uploaded[challan_image]|max_size[challan_image,15360]|is_image[challan_image]',
        ];
        if (!$this->validate($rules)) {
            $errMsg = implode(' ', $this->validator->getErrors());
            return redirect()->back()->with('error', $errMsg ?: 'Please select a valid challan image file (max 15MB).');
        }

        $oldChallan  = !empty($deposit['challan_image']) ? (string) $deposit['challan_image'] : null;
        // Pass null so the old challan file is preserved on disk for history display
        $newFilename = $this->handleChequeImageUpload(null, 'challan_image');

        // If an old challan existed on the deposit but wasn't recorded on any history row yet, preserve it in history
        if ($oldChallan !== null) {
            $db = \Config\Database::connect();
            $existsInHistory = $db->table('cheque_deposit_history')
                ->where('cheque_deposit_id', (int) $id)
                ->where('challan_image', $oldChallan)
                ->countAllResults();
            if ($existsInHistory === 0) {
                $this->chequeModel->logHistory(
                    (int) $id,
                    'Previous Challan',
                    $deposit['status'],
                    $deposit['status'],
                    !empty($deposit['bank_account_id']) ? (int) $deposit['bank_account_id'] : null,
                    !empty($deposit['deposit_date']) ? $deposit['deposit_date'] : null,
                    'Previous deposit challan archived before reupload',
                    $oldChallan
                );
            }
        }

        $this->chequeModel->update((int) $id, [
            'challan_image' => $newFilename,
            'updated_by'    => session()->get('user_id') ? (int) session()->get('user_id') : null,
        ]);

        $this->chequeModel->logHistory(
            (int) $id,
            $oldChallan !== null ? 'Challan Reuploaded' : 'Challan Uploaded',
            $deposit['status'],
            $deposit['status'],
            !empty($deposit['bank_account_id']) ? (int) $deposit['bank_account_id'] : null,
            !empty($deposit['deposit_date']) ? $deposit['deposit_date'] : null,
            $oldChallan !== null ? 'Deposit challan image reuploaded' : 'Deposit challan image uploaded',
            $newFilename
        );

        return redirect()->to(site_url('cheque_deposits/view/' . $id))->with('success', 'Deposit challan image uploaded successfully.');
    }

    private function handleChequeImageUpload(?string $existingFilename = null, string $fieldName = 'cheque_image'): ?string
    {
        $img = $this->request->getFile($fieldName);
        if (!$img || !$img->isValid() || $img->hasMoved()) {
            return $existingFilename;
        }

        $uploadDir = ROOTPATH . 'public/uploads/cheque_deposits';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $newName = $img->getRandomName();
        $img->move($uploadDir, $newName);
        \App\Libraries\ImageCompressor::compress($uploadDir . '/' . $newName);

        if ($existingFilename) {
            $oldPath = $uploadDir . '/' . $existingFilename;
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        return $newName;
    }
}
