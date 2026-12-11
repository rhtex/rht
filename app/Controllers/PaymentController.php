<?php

namespace App\Controllers;

use App\Models\PaymentModel;
use App\Models\BillModel;
use App\Models\VendorModel;
use App\Models\BankAccountModel;

class PaymentController extends BaseController
{
    protected $paymentModel;
    protected $billModel;
    protected $vendorModel;
    protected $bankAccountModel;

    public function __construct()
    {
        $this->paymentModel = new PaymentModel();
        $this->billModel = new BillModel();
        $this->vendorModel = new VendorModel();
        $this->bankAccountModel = new BankAccountModel();
    }

    public function index()
    {
        $filters = [
            'vendor_id' => $this->request->getGet('vendor_id'),
            'payment_mode' => $this->request->getGet('payment_mode'),
            'date_from' => $this->request->getGet('date_from'),
            'date_to' => $this->request->getGet('date_to'),
        ];

        $data['payments'] = $this->paymentModel->getPaymentsWithFilters($filters);
        $data['vendors'] = $this->vendorModel->where('status', 'active')->orderBy('name', 'ASC')->findAll();
        $data['title'] = 'Payments History';
        $data['filters'] = $filters;

        $stats = [
            'total'            => count($data['payments']),
            'total_amount'     => 0.0,
            'total_deductions' => 0.0,
            'total_settlement' => 0.0,
        ];
        foreach ($data['payments'] as $p) {
            $ded = (float) ($p['discount_amount'] ?? 0) + (float) ($p['mahimai_amount'] ?? 0) + (float) ($p['postal_charges'] ?? 0);
            $amt = (float) ($p['amount'] ?? 0);
            $stats['total_amount']     += $amt;
            $stats['total_deductions'] += $ded;
            $stats['total_settlement'] += ($amt + $ded);
        }
        $data['stats'] = $stats;

        return view('payments/index', $data);
    }

    /**
     * Multi-bill + Advance payment form for a vendor.
     */
    public function create($vendorId = null)
    {
        $selectedVendorId = (int) ($vendorId ?? $this->request->getGet('vendor_id') ?? 0);
        $unpaidBills = [];
        if ($selectedVendorId > 0) {
            $unpaidBills = $this->getUnpaidVendorBills($selectedVendorId);
        }

        return view('payments/create', [
            'title'              => 'Record Vendor Payment / Advance',
            'vendors'            => $this->vendorModel->where('status', 'active')->orderBy('name', 'ASC')->findAll(),
            'bank_accounts'      => $this->bankAccountModel->where('status', 'active')->orderBy('bank_name', 'ASC')->findAll(),
            'selected_vendor_id' => $selectedVendorId,
            'unpaid_bills'       => $unpaidBills,
        ]);
    }

    /**
     * AJAX endpoint returning unpaid bills for a vendor.
     */
    public function vendorBills(int $vendorId)
    {
        return $this->response->setJSON([
            'status' => 'success',
            'bills'  => $this->getUnpaidVendorBills($vendorId),
        ]);
    }

    private function getUnpaidVendorBills(int $vendorId): array
    {
        if ($vendorId <= 0) {
            return [];
        }

        return $this->billModel
            ->where('vendor_id', $vendorId)
            ->where('balance >', 0.005)
            ->where('status !=', 'Void')
            ->orderBy('bill_date', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    /**
     * Store a single vendor transfer split across multiple bills and/or recorded as Advance.
     */
    public function store()
    {
        $vendorId      = (int) $this->request->getPost('vendor_id');
        $paymentDate   = trim((string) $this->request->getPost('payment_date'));
        $paymentMode   = trim((string) ($this->request->getPost('payment_mode') ?: 'Bank Transfer'));
        $bankAccountId = (int) $this->request->getPost('bank_account_id');
        $refNo         = trim((string) $this->request->getPost('reference_number'));
        $notes         = trim((string) $this->request->getPost('notes'));
        $totalTransfer = round((float) $this->request->getPost('total_transfer_amount'), 2);
        $rawAllocs     = $this->request->getPost('allocations') ?? [];

        if ($vendorId <= 0) {
            return redirect()->back()->withInput()->with('error', 'Please select a vendor.');
        }
        if ($bankAccountId <= 0) {
            return redirect()->back()->withInput()->with('error', 'Bank / Cash account is required.');
        }
        if ($totalTransfer <= 0) {
            return redirect()->back()->withInput()->with('error', 'Total payment amount must be greater than 0.');
        }

        $allocations = [];
        $totalAllocatedCash = 0.0;

        foreach ($rawAllocs as $billId => $row) {
            $billId   = (int) $billId;
            $payAmt   = round(max(0.0, (float) ($row['pay_amount'] ?? 0)), 2);
            $discAmt  = round(max(0.0, (float) ($row['discount_amount'] ?? 0)), 2);
            if ($payAmt <= 0 && $discAmt <= 0) {
                continue;
            }
            $bill = $this->billModel->find($billId);
            if (!$bill || (int) $bill['vendor_id'] !== $vendorId || ($bill['status'] ?? '') === 'Void') {
                return redirect()->back()->withInput()->with('error', 'Invalid bill selected for allocation.');
            }
            $gross = round($payAmt + $discAmt, 2);
            if ($gross > (float) $bill['balance'] + 0.01) {
                return redirect()->back()->withInput()->with('error', "Payment + discount for Bill #{$bill['bill_number']} exceeds its balance due.");
            }
            $allocations[] = [
                'bill'     => $bill,
                'pay_amt'  => $payAmt,
                'disc_amt' => $discAmt,
                'gross'    => $gross,
            ];
            $totalAllocatedCash = round($totalAllocatedCash + $payAmt, 2);
        }

        if ($totalAllocatedCash > $totalTransfer + 0.01) {
            return redirect()->back()->withInput()->with('error', 'Total allocated to bills (₹' . number_format($totalAllocatedCash, 2) . ') cannot exceed Total Payment Amount (₹' . number_format($totalTransfer, 2) . ').');
        }

        $advanceAmount   = round(max(0.0, $totalTransfer - $totalAllocatedCash), 2);
        $totalDiscount   = round(array_sum(array_column($allocations, 'disc_amt')), 2);
        $totalSettlement = round($totalTransfer + $totalDiscount, 2);

        $accountingModel = new \App\Models\AccountingModel();
        $db = \Config\Database::connect();
        $db->transStart();

        $payNo          = $this->paymentModel->generatePaymentNumber();
        $singleBillId   = (count($allocations) === 1 && $advanceAmount <= 0.005) ? (int) $allocations[0]['bill']['id'] : null;
        $paymentType    = (empty($allocations) && $advanceAmount > 0.005) ? 'supplier_advance' : 'bill_payment';
        $paymentAccount = ($paymentMode === 'Cash') ? 'Cash' : 'Bank Account';

        $this->paymentModel->insert([
            'bill_id'          => $singleBillId,
            'vendor_id'        => $vendorId,
            'payment_type'     => $paymentType,
            'payment_number'   => $payNo,
            'payment_date'     => $paymentDate,
            'payment_mode'     => $paymentMode,
            'amount'           => $totalTransfer,
            'unapplied_amount' => $advanceAmount,
            'discount_amount'  => $totalDiscount,
            'mahimai_amount'   => 0.00,
            'postal_charges'   => 0.00,
            'reference_number' => $refNo ?: null,
            'bank_account_id'  => $bankAccountId,
            'notes'            => $notes ?: null,
            'created_by'       => session('user_id'),
            'updated_by'       => session('user_id'),
        ]);
        $paymentId = (int) $this->paymentModel->getInsertID();

        $updatedBillIds = [];
        $billRefs       = [];
        foreach ($allocations as $alloc) {
            $bill    = $alloc['bill'];
            $billId  = (int) $bill['id'];
            $payAmt  = $alloc['pay_amt'];
            $discAmt = $alloc['disc_amt'];
            $gross   = $alloc['gross'];

            $db->table('payment_allocations')->insert([
                'payment_id'      => $paymentId,
                'bill_id'         => $billId,
                'amount'          => $payAmt,
                'discount_amount' => $discAmt,
            ]);

            $newPaid = round((float) $bill['paid_amount'] + $gross, 2);
            $this->billModel->update($billId, ['paid_amount' => $newPaid]);
            $this->billModel->updateBalance($billId);
            $updatedBillIds[] = $billId;
            $billRefs[]       = $bill['bill_number'];
        }

        $refDesc = !empty($billRefs)
            ? 'Bills: ' . implode(', ', $billRefs)
            : 'Supplier Advance';
        $accountingModel->postEntry('Accounts Payable', $paymentDate, $totalSettlement, 0, "Gross settlement for {$payNo} ({$refDesc})", 'vendor_payment', $paymentId);
        $accountingModel->postEntry($paymentAccount, $paymentDate, 0, $totalTransfer, "Vendor Payment: {$payNo} ({$refDesc})", 'vendor_payment', $paymentId);
        if ($totalDiscount > 0) {
            $accountingModel->postEntry('Vendor Payment Discount', $paymentDate, 0, $totalDiscount, "Discount received on {$payNo}", 'vendor_payment', $paymentId);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', 'Failed to record vendor payment.');
        }

        if (function_exists('zoho_auto_sync')) {
            zoho_auto_sync('vendor_payments', $paymentId, 'CREATE');
            foreach (array_unique($updatedBillIds) as $bid) {
                zoho_auto_sync('bills', $bid, 'UPDATE');
            }
        }

        $parts = [];
        if (!empty($allocations)) {
            $parts[] = count($allocations) . ' bill(s) settled (₹' . number_format($totalAllocatedCash, 2) . ')';
        }
        if ($advanceAmount > 0.005) {
            $parts[] = '₹' . number_format($advanceAmount, 2) . ' recorded as Advance';
        }

        return redirect()->to('payments/view/' . $paymentId)
            ->with('success', 'Payment #' . $payNo . ' recorded: ' . implode(' and ', $parts) . '.');
    }

    public function view($id)
    {
        $data['payment'] = $this->paymentModel->select('payments.*, bills.bill_number, vendors.name as vendor_name, vendors.email as vendor_email, bank_accounts.bank_name, bank_accounts.account_number')
            ->join('bills', 'bills.id = payments.bill_id', 'left')
            ->join('vendors', 'vendors.id = payments.vendor_id')
            ->join('bank_accounts', 'bank_accounts.id = payments.bank_account_id', 'left')
            ->find($id);

        if (!$data['payment']) {
            if ($this->request->getGet('ajax') === '1' || $this->request->isAJAX()) {
                return $this->response->setStatusCode(404)->setBody('<div class="alert alert-danger m-3">Payment not found.</div>');
            }
            return redirect()->to('payments')->with('error', 'Payment not found.');
        }

        $data['allocations'] = $this->paymentModel->getAllocationsByPayment((int) $id);
        $data['title'] = 'Payment Details - ' . $data['payment']['payment_number'];
        if ($this->request->getGet('ajax') === '1') {
            return view('payments/detail_pane', $data);
        }
        return view('payments/view', $data);
    }

    public function edit($id)
    {
        $data['payment'] = $this->paymentModel->find($id);
        if (!$data['payment']) {
            return redirect()->to('payments')->with('error', 'Payment not found.');
        }

        $data['bill'] = $this->billModel->getBillById($data['payment']['bill_id']);
        $data['bank_accounts'] = $this->bankAccountModel->findAll();
        $data['title'] = 'Edit Payment - ' . $data['payment']['payment_number'];

        return view('payments/edit', $data);
    }

    public function update($id)
    {
        $payment = $this->paymentModel->find($id);
        if (!$payment) {
            return redirect()->to('payments')->with('error', 'Payment not found.');
        }

        $bill = $this->billModel->find($payment['bill_id']);

        $grossSettlement = (float) $this->request->getPost('gross_settlement');
        $amount = (float) $this->request->getPost('amount');
        $discount = (float) $this->request->getPost('discount_amount') ?? 0;
        $mahimai = (float) $this->request->getPost('mahimai_amount') ?? 0;
        $postal = (float) $this->request->getPost('postal_charges') ?? 0;

        // Current settlement in DB for this payment
        $oldSettlement = $payment['amount'] + $payment['discount_amount'] + $payment['mahimai_amount'] + $payment['postal_charges'];

        // Validation: New balance if we revert old and apply new
        $currentBillBalance = $bill['balance'] + $oldSettlement;
        if ($grossSettlement > $currentBillBalance + 0.01) {
            return redirect()->back()->withInput()->with('error', 'Gross settlement cannot exceed bill balance.');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $paymentData = [
            'payment_date' => $this->request->getPost('payment_date'),
            'payment_mode' => $this->request->getPost('payment_mode'),
            'amount' => $amount,
            'discount_amount' => $discount,
            'mahimai_amount' => $mahimai,
            'postal_charges' => $postal,
            'reference_number' => $this->request->getPost('reference_number'),
            'bank_account_id' => $this->request->getPost('bank_account_id') ?: null,
            'notes' => $this->request->getPost('notes'),
            'updated_by' => session('user_id'),
        ];

        $this->paymentModel->update($id, $paymentData);

        // Update bill paid amount: Subtract old, Add new
        $newPaidAmount = ($bill['paid_amount'] - $oldSettlement) + $grossSettlement;
        $this->billModel->update($bill['id'], ['paid_amount' => $newPaidAmount]);
        $this->billModel->updateBalance($bill['id']);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', 'Failed to update payment.');
        }

        if (function_exists('zoho_auto_sync')) {
            zoho_auto_sync('vendor_payments', (int) $id, 'UPDATE');
        }

        return redirect()->to('payments/view/' . $id)->with('success', 'Payment updated successfully.');
    }

    public function delete($id)
    {
        $payment = $this->paymentModel->find($id);
        if (!$payment) {
            return redirect()->to('payments')->with('error', 'Payment not found.');
        }

        if (function_exists('zoho_auto_sync')) {
            zoho_auto_sync('vendor_payments', (int) $id, 'DELETE');
        }

        $allocations = $this->paymentModel->getAllocationsByPayment((int) $id);
        $bill = $payment['bill_id'] ? $this->billModel->find($payment['bill_id']) : null;
        $settlement = $payment['amount'] + $payment['discount_amount'] + $payment['mahimai_amount'] + $payment['postal_charges'];

        $db = \Config\Database::connect();
        $db->transStart();

        // Revert bill totals (multi-bill allocations or single bill)
        if (!empty($allocations)) {
            foreach ($allocations as $alloc) {
                $allocBill = $this->billModel->find((int) $alloc['bill_id']);
                if ($allocBill) {
                    $allocGross = (float) $alloc['amount'] + (float) $alloc['discount_amount'];
                    $newPaid = max(0, (float) $allocBill['paid_amount'] - $allocGross);
                    $this->billModel->update($allocBill['id'], ['paid_amount' => $newPaid]);
                    $this->billModel->updateBalance($allocBill['id']);
                }
            }
            $db->table('payment_allocations')->where('payment_id', (int) $id)->delete();
        } elseif ($bill) {
            $newPaidAmount = max(0, $bill['paid_amount'] - $settlement);
            $this->billModel->update($bill['id'], ['paid_amount' => $newPaidAmount]);
            $this->billModel->updateBalance($bill['id']);
        }

        // Delete payment
        $this->paymentModel->delete($id);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->with('error', 'Failed to delete payment.');
        }

        return redirect()->to('payments')->with('success', 'Payment deleted successfully.');
    }
}
