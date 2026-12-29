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
        $availableAdvances = [];
        $availableCredits = [];
        if ($selectedVendorId > 0) {
            $unpaidBills = $this->getUnpaidVendorBills($selectedVendorId);
            $availableAdvances = $this->getAvailableVendorAdvances($selectedVendorId);
            $availableCredits = $this->getAvailableVendorCredits($selectedVendorId);
        }

        return view('payments/create', [
            'title'              => 'Record Vendor Payment / Advance',
            'vendors'            => $this->vendorModel->where('status', 'active')->orderBy('name', 'ASC')->findAll(),
            'bank_accounts'      => $this->bankAccountModel->where('status', 'active')->orderBy('bank_name', 'ASC')->findAll(),
            'selected_vendor_id' => $selectedVendorId,
            'unpaid_bills'       => $unpaidBills,
            'available_advances' => $availableAdvances,
            'available_credits'  => $availableCredits,
        ]);
    }

    /**
     * AJAX endpoint returning unpaid bills and available advances/credits for a vendor.
     */
    public function vendorBills(int $vendorId)
    {
        return $this->response->setJSON([
            'status'   => 'success',
            'bills'    => $this->getUnpaidVendorBills($vendorId),
            'advances' => $this->getAvailableVendorAdvances($vendorId),
            'credits'  => $this->getAvailableVendorCredits($vendorId),
        ]);
    }

    private function getAvailableVendorAdvances(int $vendorId): array
    {
        if ($vendorId <= 0) {
            return [];
        }
        return $this->paymentModel
            ->where('vendor_id', $vendorId)
            ->where('payment_type', 'supplier_advance')
            ->where('unapplied_amount >', 0.005)
            ->orderBy('payment_date', 'ASC')
            ->findAll();
    }

    private function getAvailableVendorCredits(int $vendorId): array
    {
        if ($vendorId <= 0) {
            return [];
        }
        return (new \App\Models\VendorCreditModel())
            ->where('vendor_id', $vendorId)
            ->where('balance >', 0.005)
            ->whereNotIn('status', ['Void', 'Draft', 'Closed', 'Used'])
            ->orderBy('credit_note_date', 'ASC')
            ->findAll();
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
        $totalTransfer = round(max(0.0, (float) $this->request->getPost('total_transfer_amount')), 2);
        $rawAllocs     = $this->request->getPost('allocations') ?? [];
        $rawAdvances   = $this->request->getPost('apply_advances') ?? [];
        $rawCredits    = $this->request->getPost('apply_credits') ?? [];

        if ($vendorId <= 0) {
            return redirect()->back()->withInput()->with('error', 'Please select a vendor.');
        }

        $appliedAdvances = [];
        $totalAdvApplied = 0.0;
        foreach ($rawAdvances as $advId => $val) {
            $amt = round(max(0.0, (float) $val), 2);
            if ($amt <= 0) continue;
            $advRow = $this->paymentModel->find((int) $advId);
            if (!$advRow || (int) $advRow['vendor_id'] !== $vendorId || ($advRow['payment_type'] ?? '') !== 'supplier_advance') {
                return redirect()->back()->withInput()->with('error', 'Invalid advance selected.');
            }
            if ($amt > (float) $advRow['unapplied_amount'] + 0.01) {
                return redirect()->back()->withInput()->with('error', "Applied advance exceeds available balance on #{$advRow['payment_number']}.");
            }
            $appliedAdvances[] = ['row' => $advRow, 'amount' => $amt];
            $totalAdvApplied = round($totalAdvApplied + $amt, 2);
        }

        $vcModel = new \App\Models\VendorCreditModel();
        $appliedCredits = [];
        $totalCredApplied = 0.0;
        foreach ($rawCredits as $credId => $val) {
            $amt = round(max(0.0, (float) $val), 2);
            if ($amt <= 0) continue;
            $credRow = $vcModel->find((int) $credId);
            if (!$credRow || (int) $credRow['vendor_id'] !== $vendorId) {
                return redirect()->back()->withInput()->with('error', 'Invalid vendor credit selected.');
            }
            if ($amt > (float) $credRow['balance'] + 0.01) {
                return redirect()->back()->withInput()->with('error', 'Applied vendor credit exceeds available credit balance.');
            }
            $appliedCredits[] = ['row' => $credRow, 'amount' => $amt];
            $totalCredApplied = round($totalCredApplied + $amt, 2);
        }

        $totalFunding = round($totalTransfer + $totalAdvApplied + $totalCredApplied, 2);
        if ($totalFunding <= 0.005) {
            return redirect()->back()->withInput()->with('error', 'Please enter a payment amount or apply an existing Advance / Credit.');
        }
        if ($totalTransfer > 0.005 && $bankAccountId <= 0) {
            return redirect()->back()->withInput()->with('error', 'Bank / Cash account is required when paying a new transfer amount.');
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

        if ($totalAllocatedCash > $totalFunding + 0.01) {
            return redirect()->back()->withInput()->with('error', 'Total allocated to bills (₹' . number_format($totalAllocatedCash, 2) . ') cannot exceed available funds (₹' . number_format($totalFunding, 2) . ').');
        }
        if ($totalTransfer <= 0.005 && abs($totalAllocatedCash - $totalFunding) > 0.01) {
            return redirect()->back()->withInput()->with('error', 'When applying only existing Advance / Credit (₹0 transfer), total allocated to bills must equal the applied Advance / Credit.');
        }

        $advanceAmount   = $totalTransfer > 0.005 ? round(max(0.0, $totalFunding - $totalAllocatedCash), 2) : 0.0;
        $totalDiscount   = round(array_sum(array_column($allocations, 'disc_amt')), 2);
        $totalSettlement = round($totalTransfer + $totalDiscount, 2);

        $accountingModel = new \App\Models\AccountingModel();
        $db = \Config\Database::connect();
        $db->transStart();

        // Deduct applied advances & credits
        $advPool = $totalAdvApplied;
        $advBillQueue = [];
        foreach ($allocations as $alloc) {
            if ($advPool <= 0.005) break;
            $take = round(min($advPool, $alloc['pay_amt']), 2);
            if ($take > 0) {
                $advBillQueue[] = ['bill_id' => (int) $alloc['bill']['id'], 'amount' => $take];
                $advPool = round($advPool - $take, 2);
            }
        }
        $qIdx = 0;
        foreach ($appliedAdvances as $aa) {
            $adv = $aa['row'];
            $amt = $aa['amount'];
            $newUnapplied = round(max(0.0, (float) $adv['unapplied_amount'] - $amt), 2);
            $this->paymentModel->update((int) $adv['id'], ['unapplied_amount' => $newUnapplied]);
            $rem = $amt;
            while ($rem > 0.005 && $qIdx < count($advBillQueue)) {
                $need = $advBillQueue[$qIdx]['amount'];
                $give = round(min($rem, $need), 2);
                if ($give > 0) {
                    $db->table('payment_allocations')->insert([
                        'payment_id'      => (int) $adv['id'],
                        'bill_id'         => $advBillQueue[$qIdx]['bill_id'],
                        'amount'          => $give,
                        'discount_amount' => 0.00,
                    ]);
                    $advBillQueue[$qIdx]['amount'] = round($need - $give, 2);
                    $rem = round($rem - $give, 2);
                }
                if ($advBillQueue[$qIdx]['amount'] <= 0.005) $qIdx++;
            }
        }

        foreach ($appliedCredits as $ac) {
            $cred = $ac['row'];
            $amt  = $ac['amount'];
            $newUsed = round((float) ($cred['used_amount'] ?? 0) + $amt, 2);
            $newBal  = round(max(0.0, (float) $cred['balance'] - $amt), 2);
            $vcModel->update((int) $cred['id'], [
                'used_amount' => $newUsed,
                'balance'     => $newBal,
                'status'      => $newBal <= 0.005 ? 'Closed' : 'Partial',
            ]);
        }

        $paymentId      = 0;
        $payNo          = '';
        $paymentAccount = ($paymentMode === 'Cash') ? 'Cash' : 'Bank Account';
        $updatedBillIds = [];
        $billRefs       = [];

        if ($totalTransfer > 0.005 || $totalDiscount > 0.005) {
            $payNo        = $this->paymentModel->generatePaymentNumber();
            $singleBillId = (count($allocations) === 1 && $advanceAmount <= 0.005 && $totalAdvApplied <= 0.005 && $totalCredApplied <= 0.005)
                ? (int) $allocations[0]['bill']['id']
                : null;
            $paymentType  = (empty($allocations) && $advanceAmount > 0.005) ? 'supplier_advance' : 'bill_payment';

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
                'bank_account_id'  => $bankAccountId ?: null,
                'notes'            => $notes ?: null,
                'created_by'       => session('user_id'),
                'updated_by'       => session('user_id'),
            ]);
            $paymentId = (int) $this->paymentModel->getInsertID();
        }

        // Track remaining cash+disc per bill after advance/credit
        $nonCashPool = round($totalAdvApplied + $totalCredApplied, 2);
        foreach ($allocations as $alloc) {
            $bill    = $alloc['bill'];
            $billId  = (int) $bill['id'];
            $payAmt  = $alloc['pay_amt'];
            $discAmt = $alloc['disc_amt'];
            $gross   = $alloc['gross'];

            $usedNonCash = round(min($nonCashPool, $payAmt), 2);
            $nonCashPool = round($nonCashPool - $usedNonCash, 2);
            $cashPart    = round(max(0.0, $payAmt - $usedNonCash), 2);

            if ($paymentId > 0 && ($cashPart > 0.005 || $discAmt > 0.005)) {
                $db->table('payment_allocations')->insert([
                    'payment_id'      => $paymentId,
                    'bill_id'         => $billId,
                    'amount'          => $cashPart,
                    'discount_amount' => $discAmt,
                ]);
            }

            $newPaid = round((float) $bill['paid_amount'] + $gross, 2);
            $this->billModel->update($billId, ['paid_amount' => $newPaid]);
            $this->billModel->updateBalance($billId);
            $updatedBillIds[] = $billId;
            $billRefs[]       = $bill['bill_number'];
        }

        if ($paymentId > 0) {
            $refDesc = !empty($billRefs) ? 'Bills: ' . implode(', ', $billRefs) : 'Supplier Advance';
            $accountingModel->postEntry('Accounts Payable', $paymentDate, $totalSettlement, 0, "Gross settlement for {$payNo} ({$refDesc})", 'vendor_payment', $paymentId);
            if ($totalTransfer > 0.005) {
                $accountingModel->postEntry($paymentAccount, $paymentDate, 0, $totalTransfer, "Vendor Payment: {$payNo} ({$refDesc})", 'vendor_payment', $paymentId);
            }
            if ($totalDiscount > 0.005) {
                $accountingModel->postEntry('Vendor Payment Discount', $paymentDate, 0, $totalDiscount, "Discount received on {$payNo}", 'vendor_payment', $paymentId);
            }
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', 'Failed to record vendor payment.');
        }

        if (function_exists('zoho_auto_sync')) {
            if ($paymentId > 0) {
                zoho_auto_sync('vendor_payments', $paymentId, 'CREATE');
            }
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
        if ($totalAdvApplied > 0.005 || $totalCredApplied > 0.005) {
            $parts[] = '₹' . number_format($totalAdvApplied + $totalCredApplied, 2) . ' applied from Advance/Credit';
        }

        $dest = $paymentId > 0 ? 'payments/view/' . $paymentId : 'vendors/view/' . $vendorId;
        $prefix = $payNo !== '' ? 'Payment #' . $payNo . ' recorded: ' : 'Advance/Credit applied: ';
        return redirect()->to($dest)
            ->with('success', $prefix . implode(' and ', $parts) . '.');
    }

    public function view($id)
    {
        $data['payment'] = $this->paymentModel->select('payments.*, bills.bill_number, vendors.name as vendor_name, vendors.email as vendor_email, vendors.telegram_chat_id as vendor_telegram_chat_id, bank_accounts.bank_name, bank_accounts.account_number')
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

        $zohoWarning = null;
        if (function_exists('zoho_auto_sync')) {
            $zohoRes = zoho_auto_sync('vendor_payments', (int) $id, 'UPDATE');
            if (is_array($zohoRes) && empty($zohoRes['success']) && empty($zohoRes['skipped'])) {
                $zohoWarning = $zohoRes['message'] ?? 'Zoho sync failed.';
            }
        }

        $redirect = redirect()->to('payments/view/' . $id)->with('success', 'Payment updated successfully.');
        if ($zohoWarning) {
            $redirect->with('warning', 'Payment updated locally, but Zoho sync failed: ' . $zohoWarning);
        }
        return $redirect;
    }

    public function delete($id)
    {
        $payment = $this->paymentModel->find($id);
        if (!$payment) {
            return redirect()->to('payments')->with('error', 'Payment not found.');
        }

        $zohoMsg = '';
        if (function_exists('zoho_auto_sync')) {
            $zohoRes = zoho_auto_sync('vendor_payments', (int) $id, 'DELETE');
            if (is_array($zohoRes) && empty($zohoRes['success'])) {
                return redirect()->back()->with('error', 'Zoho delete failed: ' . ($zohoRes['message'] ?? 'Unknown error'));
            }
            if (!empty($zohoRes['message'])) {
                $zohoMsg = ' (' . $zohoRes['message'] . ')';
            }
        }

        $allocations = $this->paymentModel->getAllocationsByPayment((int) $id);
        $bill = $payment['bill_id'] ? $this->billModel->find($payment['bill_id']) : null;
        $settlement = $payment['amount'] + $payment['discount_amount'] + $payment['mahimai_amount'] + $payment['postal_charges'];

        $db = \Config\Database::connect();
        $db->transStart();

        $revertedBillIds = [];
        // Revert bill totals (multi-bill allocations or single bill)
        if (!empty($allocations)) {
            foreach ($allocations as $alloc) {
                $allocBill = $this->billModel->find((int) $alloc['bill_id']);
                if ($allocBill) {
                    $allocGross = (float) $alloc['amount'] + (float) $alloc['discount_amount'];
                    $newPaid = max(0, (float) $allocBill['paid_amount'] - $allocGross);
                    $this->billModel->update($allocBill['id'], ['paid_amount' => $newPaid]);
                    $this->billModel->updateBalance($allocBill['id']);
                    $revertedBillIds[] = (int) $allocBill['id'];
                }
            }
            $db->table('payment_allocations')->where('payment_id', (int) $id)->delete();
        } elseif ($bill) {
            $newPaidAmount = max(0, $bill['paid_amount'] - $settlement);
            $this->billModel->update($bill['id'], ['paid_amount' => $newPaidAmount]);
            $this->billModel->updateBalance($bill['id']);
            $revertedBillIds[] = (int) $bill['id'];
        }

        $db->table('ledger_entries')->where('reference_type', 'vendor_payment')->where('reference_id', (int) $id)->delete();
        $db->table('zoho_sync_mapping')->where('module', 'vendor_payments')->where('local_record_id', (int) $id)->delete();
        // Delete payment
        $this->paymentModel->delete($id);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->with('error', 'Failed to delete payment.');
        }

        if (function_exists('zoho_auto_sync')) {
            foreach (array_unique($revertedBillIds) as $bid) {
                zoho_auto_sync('bills', $bid, 'UPDATE');
            }
        }

        return redirect()->to('payments')->with('success', "Payment deleted successfully{$zohoMsg}.");
    }

    /**
     * Check associated records before deleting a vendor payment.
     */
    public function deleteCheck(int $id)
    {
        $payment = $this->paymentModel->find($id);
        if (!$payment) {
            return $this->response->setStatusCode(404)->setJSON(['can_delete' => false, 'message' => 'Payment not found.', 'associations' => []]);
        }

        $db = \Config\Database::connect();
        $associations = [];
        $allocations  = $this->paymentModel->getAllocationsByPayment($id);

        if (!empty($allocations)) {
            $billParts = array_map(fn($a) => '#' . $a['bill_number'] . ' (₹' . number_format((float) $a['amount'], 2) . ')', $allocations);
            $associations[] = [
                'label'    => 'Settled Bills (' . count($allocations) . ')',
                'detail'   => implode(', ', $billParts) . ' — bill balances will be restored.',
                'blocking' => false,
            ];
        } elseif (!empty($payment['bill_id'])) {
            $bill = $this->billModel->find((int) $payment['bill_id']);
            if ($bill) {
                $associations[] = [
                    'label'    => 'Linked Bill',
                    'detail'   => '#' . $bill['bill_number'] . ' — balance will be restored by ₹' . number_format((float) $payment['amount'] + (float) ($payment['discount_amount'] ?? 0), 2),
                    'blocking' => false,
                ];
            }
        }

        if ((float) ($payment['unapplied_amount'] ?? 0) > 0.005) {
            $associations[] = [
                'label'    => 'Unapplied Vendor Advance',
                'detail'   => '₹' . number_format((float) $payment['unapplied_amount'], 2) . ' advance will be removed from vendor balance.',
                'blocking' => false,
            ];
        }

        if (!empty($payment['bank_transaction_id'])) {
            $associations[] = [
                'label'    => 'Bank Reconciliation',
                'detail'   => 'Linked to Bank Transaction #' . $payment['bank_transaction_id'],
                'blocking' => false,
            ];
        }

        $zohoMap = $db->table('zoho_sync_mapping')->where('module', 'vendor_payments')->where('local_record_id', $id)->get()->getRowArray();
        if ($zohoMap && !empty($zohoMap['zoho_record_id'])) {
            $associations[] = [
                'label'    => 'Zoho Books',
                'detail'   => 'Synced (ID: ' . $zohoMap['zoho_record_id'] . ') — will also be deleted from Zoho Books.',
                'blocking' => false,
            ];
        }

        return $this->response->setJSON([
            'can_delete'   => true,
            'title'        => 'Delete Payment #' . ($payment['payment_number'] ?: $id),
            'message'      => 'Deleting this payment will restore linked bill balance(s) and remove its accounting entries.',
            'associations' => $associations,
        ]);
    }
}
