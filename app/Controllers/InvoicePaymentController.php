<?php

namespace App\Controllers;

use App\Models\InvoicePaymentModel;
use App\Models\InvoiceModel;
use App\Models\CustomerModel;
use App\Models\BankAccountModel;

class InvoicePaymentController extends BaseController
{
    protected $paymentModel;
    protected $invoiceModel;
    protected $customerModel;
    protected $bankAccountModel;

    public function __construct()
    {
        $this->paymentModel = new InvoicePaymentModel();
        $this->invoiceModel = new InvoiceModel();
        $this->customerModel = new CustomerModel();
        $this->bankAccountModel = new BankAccountModel();
    }

    public function index()
    {
        $filters = [
            'customer_id' => $this->request->getGet('customer_id'),
            'payment_mode' => $this->request->getGet('payment_mode'),
            'date_from' => $this->request->getGet('date_from'),
            'date_to' => $this->request->getGet('date_to'),
        ];

        $data['payments'] = $this->paymentModel->getPaymentsWithFilters($filters);
        $data['customers'] = $this->customerModel->where('status', 'active')->orderBy('name', 'ASC')->findAll();
        $data['title'] = 'Customer Receipts';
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

        return view('invoice_payments/index', $data);
    }

    public function view($id)
    {
        $data['payment'] = $this->paymentModel->select('invoice_payments.*, invoices.invoice_number, customers.name as customer_name, bank_accounts.bank_name, bank_accounts.account_number')
            ->join('invoices', 'invoices.id = invoice_payments.invoice_id', 'left')
            ->join('customers', 'customers.id = invoice_payments.customer_id')
            ->join('bank_accounts', 'bank_accounts.id = invoice_payments.bank_account_id', 'left')
            ->find($id);

        if (!$data['payment']) {
            return redirect()->to('invoice_payments')->with('error', 'Receipt not found.');
        }

        $data['title'] = 'Receipt Details - ' . $data['payment']['payment_number'];
        return view('invoice_payments/view', $data);
    }

    public function edit($id)
    {
        $data['payment'] = $this->paymentModel->find($id);
        if (!$data['payment']) {
            return redirect()->to('invoice_payments')->with('error', 'Receipt not found.');
        }

        $data['invoice'] = $this->invoiceModel->getInvoiceById($data['payment']['invoice_id']);
        $data['bank_accounts'] = $this->bankAccountModel->findAll();
        $data['title'] = 'Edit Receipt - ' . $data['payment']['payment_number'];

        return view('invoice_payments/edit', $data);
    }

    public function update($id)
    {
        $payment = $this->paymentModel->find($id);
        if (!$payment) {
            return redirect()->to('invoice_payments')->with('error', 'Receipt not found.');
        }

        $invoice = $this->invoiceModel->find($payment['invoice_id']);

        $grossSettlement = round((float) $this->request->getPost('gross_settlement'), 2);
        $discount        = round(max(0.0, (float) ($this->request->getPost('discount_amount') ?? 0)), 2);
        $mahimai         = round(max(0.0, (float) ($this->request->getPost('mahimai_amount') ?? 0)), 2);
        $postal          = round(max(0.0, (float) ($this->request->getPost('postal_charges') ?? 0)), 2);
        $amount          = round(max(0.0, $grossSettlement - $discount - $mahimai - $postal), 2);

        $oldUnapplied = max(0.0, (float) ($payment['unapplied_amount'] ?? 0));
        $oldInvoiceApplied = round(max(0.0, (float) $payment['amount'] - $oldUnapplied)
            + (float) ($payment['discount_amount'] ?? 0)
            + (float) ($payment['mahimai_amount'] ?? 0)
            + (float) ($payment['postal_charges'] ?? 0), 2);

        $currentInvoiceBalance = $invoice
            ? round(max(0.0, ((float) ($invoice['total_amount'] ?? 0) - (float) ($invoice['paid_amount'] ?? 0)) + $oldInvoiceApplied), 2)
            : 0.0;

        $newInvoiceApplied = $invoice ? round(min($grossSettlement, $currentInvoiceBalance), 2) : 0.0;
        $newUnapplied      = round(max(0.0, $grossSettlement - $newInvoiceApplied), 2);

        $db = \Config\Database::connect();
        $db->transStart();

        $paymentData = [
            'payment_date'     => $this->request->getPost('payment_date'),
            'payment_mode'     => $this->request->getPost('payment_mode'),
            'amount'           => $amount,
            'unapplied_amount' => $newUnapplied,
            'discount_amount'  => $discount,
            'mahimai_amount'   => $mahimai,
            'postal_charges'   => $postal,
            'reference_number' => $this->request->getPost('reference_number'),
            'bank_account_id'  => $this->request->getPost('bank_account_id') ?: null,
            'notes'            => $this->request->getPost('notes'),
            'updated_by'       => session('user_id'),
        ];

        $this->paymentModel->update($id, $paymentData);

        if ($invoice) {
            $newPaidAmount = round(max(0.0, min((float) ($invoice['total_amount'] ?? 0), ((float) $invoice['paid_amount'] - $oldInvoiceApplied) + $newInvoiceApplied)), 2);
            $this->invoiceModel->update($invoice['id'], ['paid_amount' => $newPaidAmount]);
            $this->invoiceModel->updateBalance($invoice['id']);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', 'Failed to update receipt.');
        }

        $zohoWarning = null;
        if (function_exists('zoho_auto_sync')) {
            $zohoRes = zoho_auto_sync('customer_payments', (int) $id, 'UPDATE');
            if (is_array($zohoRes) && empty($zohoRes['success']) && empty($zohoRes['skipped'])) {
                $zohoWarning = $zohoRes['message'] ?? 'Zoho sync failed.';
            }
        }

        $redirect = redirect()->to('invoice_payments/view/' . $id)->with('success', 'Receipt updated successfully.');
        if ($zohoWarning) {
            $redirect->with('warning', 'Receipt updated locally, but Zoho sync failed: ' . $zohoWarning);
        }
        return $redirect;
    }

    public function delete($id)
    {
        $payment = $this->paymentModel->find($id);
        if (!$payment) {
            return redirect()->to('invoice_payments')->with('error', 'Receipt not found.');
        }

        $zohoMsg = '';
        if (function_exists('zoho_auto_sync')) {
            $zohoRes = zoho_auto_sync('customer_payments', (int) $id, 'DELETE');
            if (is_array($zohoRes) && empty($zohoRes['success'])) {
                return redirect()->back()->with('error', 'Zoho delete failed: ' . ($zohoRes['message'] ?? 'Unknown error'));
            }
            if (!empty($zohoRes['message'])) {
                $zohoMsg = ' (' . $zohoRes['message'] . ')';
            }
        }

        $invoice = $payment['invoice_id'] ? $this->invoiceModel->find($payment['invoice_id']) : null;
        $unapplied = max(0.0, (float) ($payment['unapplied_amount'] ?? 0));
        $settlement = round(max(0.0, (float) $payment['amount'] - $unapplied)
            + (float) ($payment['discount_amount'] ?? 0)
            + (float) ($payment['mahimai_amount'] ?? 0)
            + (float) ($payment['postal_charges'] ?? 0), 2);

        $db = \Config\Database::connect();
        $db->transStart();

        if ($invoice) {
            $newPaidAmount = max(0, $invoice['paid_amount'] - $settlement);
            $this->invoiceModel->update($invoice['id'], ['paid_amount' => $newPaidAmount]);
            $this->invoiceModel->updateBalance($invoice['id']);
        }

        $db->table('ledger_entries')->where('reference_type', 'customer_payment')->where('reference_id', (int) $id)->delete();
        $db->table('zoho_sync_mapping')->where('module', 'customer_payments')->where('local_record_id', (int) $id)->delete();
        $this->paymentModel->delete($id);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->with('error', 'Failed to delete receipt.');
        }

        if ($invoice && function_exists('zoho_auto_sync')) {
            zoho_auto_sync('invoices', (int) $invoice['id'], 'UPDATE');
        }

        return redirect()->to('invoice_payments')->with('success', "Receipt deleted successfully{$zohoMsg}.");
    }

    /**
     * Check associated records before deleting a customer receipt.
     */
    public function deleteCheck(int $id)
    {
        $payment = $this->paymentModel->find($id);
        if (!$payment) {
            return $this->response->setStatusCode(404)->setJSON(['can_delete' => false, 'message' => 'Receipt not found.', 'associations' => []]);
        }

        $db = \Config\Database::connect();
        $associations = [];

        if (!empty($payment['invoice_id'])) {
            $inv = $this->invoiceModel->find((int) $payment['invoice_id']);
            if ($inv) {
                $unappliedAmt = max(0.0, (float) ($payment['unapplied_amount'] ?? 0));
                $appliedToInv = max(0.0, (float) $payment['amount'] - $unappliedAmt) + (float) ($payment['discount_amount'] ?? 0);
                $associations[] = [
                    'label'    => 'Linked Invoice',
                    'detail'   => '#' . $inv['invoice_number'] . ' — balance will be restored by ₹' . number_format($appliedToInv, 2),
                    'blocking' => false,
                ];
            }
        }

        if (!empty($payment['bank_transaction_id'])) {
            $associations[] = [
                'label'    => 'Bank Reconciliation',
                'detail'   => 'Linked to Bank Transaction #' . $payment['bank_transaction_id'],
                'blocking' => false,
            ];
        }

        $zohoMap = $db->table('zoho_sync_mapping')->where('module', 'customer_payments')->where('local_record_id', $id)->get()->getRowArray();
        if ($zohoMap && !empty($zohoMap['zoho_record_id'])) {
            $associations[] = [
                'label'    => 'Zoho Books',
                'detail'   => 'Synced (ID: ' . $zohoMap['zoho_record_id'] . ') — will also be deleted from Zoho Books.',
                'blocking' => false,
            ];
        }

        return $this->response->setJSON([
            'can_delete'   => true,
            'title'        => 'Delete Receipt #' . ($payment['payment_number'] ?: $id),
            'message'      => 'Deleting this receipt will revert the invoice balance and remove its accounting entries.',
            'associations' => $associations,
        ]);
    }
}
