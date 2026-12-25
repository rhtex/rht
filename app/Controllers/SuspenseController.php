<?php

namespace App\Controllers;

use App\Models\SuspenseModel;
use App\Models\VendorModel;
use App\Models\BankAccountModel;
use App\Models\BillModel;

class SuspenseController extends BaseController
{
    protected $suspenseModel;
    protected $vendorModel;
    protected $bankAccountModel;
    protected $billModel;

    public const STATUSES = [
        'Waiting for Data',
        'Partially Resolved',
        'Resolved',
        'Cancelled',
    ];

    public const WAITING_FOR_OPTIONS = [
        'Vendor Bill / Tax Invoice',
        'Vendor Identification',
        'GST / HSN Details',
        'Rate / Qty Confirmation',
        'Transport / LR Copy',
        'Management Approval',
        'Other',
    ];

    public const PAYMENT_MODES = [
        'Bank Transfer',
        'UPI',
        'Cash',
        'Cheque',
        'Card',
        'Other',
    ];

    public function __construct()
    {
        $this->suspenseModel    = new SuspenseModel();
        $this->vendorModel      = new VendorModel();
        $this->bankAccountModel = new BankAccountModel();
        $this->billModel        = new BillModel();
    }

    public function index()
    {
        $filters = [
            'search'    => $this->request->getGet('search'),
            'status'    => $this->request->getGet('status'),
            'vendor_id' => $this->request->getGet('vendor_id'),
            'date_from' => $this->request->getGet('date_from'),
            'date_to'   => $this->request->getGet('date_to'),
        ];

        $rows = $this->suspenseModel->getFilteredList($filters);

        $stats = [
            'total_count'    => count($rows),
            'total_amount'   => 0.0,
            'waiting_count'  => 0,
            'waiting_amount' => 0.0,
            'resolved_count' => 0,
        ];
        foreach ($rows as $r) {
            $amt = (float) ($r['amount'] ?? 0);
            $stats['total_amount'] += $amt;
            $st = $r['status'] ?? 'Waiting for Data';
            if (in_array($st, ['Waiting for Data', 'Partially Resolved'], true)) {
                $stats['waiting_count']++;
                $stats['waiting_amount'] += $amt;
            } elseif ($st === 'Resolved') {
                $stats['resolved_count']++;
            }
        }

        return view('suspense/index', [
            'title'     => 'Purchase Suspense Transactions',
            'suspenses' => $rows,
            'vendors'   => $this->vendorModel->where('status', 'active')->orderBy('name', 'ASC')->findAll(),
            'filters'   => $filters,
            'stats'     => $stats,
        ]);
    }

    public function create()
    {
        return view('suspense/form', [
            'title'           => 'New Suspense Transaction',
            'suspense'        => null,
            'suspense_number' => $this->suspenseModel->generateSuspenseNumber(),
            'vendors'         => $this->vendorModel->where('status', 'active')->orderBy('name', 'ASC')->findAll(),
            'bank_accounts'   => $this->bankAccountModel->where('status', 'Active')->orderBy('bank_name', 'ASC')->findAll(),
            'bills'           => $this->billModel->select('id, bill_number, bill_date, total_amount')->orderBy('id', 'DESC')->findAll(100),
        ]);
    }

    public function store()
    {
        $amount = (float) ($this->request->getPost('amount') ?? 0);
        if ($amount <= 0) {
            return redirect()->back()->withInput()->with('error', 'Amount must be greater than zero.');
        }

        $transDate = trim((string) $this->request->getPost('transaction_date'));
        if ($transDate === '') {
            return redirect()->back()->withInput()->with('error', 'Transaction date is required.');
        }

        $vendorId = $this->request->getPost('vendor_id') ?: null;
        $partyName = trim((string) $this->request->getPost('party_name'));
        if (!$vendorId && $partyName === '') {
            return redirect()->back()->withInput()->with('error', 'Please select a Vendor or enter a Party / Payee Name.');
        }

        $status = trim((string) ($this->request->getPost('status') ?? 'Waiting for Data'));
        if (!in_array($status, self::STATUSES, true)) {
            $status = 'Waiting for Data';
        }

        $waitingFor = trim((string) $this->request->getPost('waiting_for'));
        if ($waitingFor === 'Other') {
            $waitingForOther = trim((string) $this->request->getPost('waiting_for_other'));
            if ($waitingForOther === '') {
                return redirect()->back()->withInput()->with('error', 'Please specify what data you are waiting for.');
            }
            $waitingFor = $waitingForOther;
        }

        $attachmentPath = $this->handleAttachmentUpload();
        if ($attachmentPath === false) {
            return redirect()->back()->withInput();
        }

        $suspenseNumber = trim((string) $this->request->getPost('suspense_number'));
        if ($suspenseNumber === '') {
            $suspenseNumber = $this->suspenseModel->generateSuspenseNumber();
        }

        $data = [
            'suspense_number'  => $suspenseNumber,
            'transaction_date' => $transDate,
            'vendor_id'        => $vendorId ? (int) $vendorId : null,
            'party_name'       => $partyName !== '' ? $partyName : null,
            'amount'           => round($amount, 2),
            'payment_mode'     => trim((string) $this->request->getPost('payment_mode')) ?: null,
            'bank_account_id'  => $this->request->getPost('bank_account_id') ? (int) $this->request->getPost('bank_account_id') : null,
            'reference_no'     => trim((string) $this->request->getPost('reference_no')) ?: null,
            'waiting_for'      => $waitingFor !== '' ? $waitingFor : null,
            'expected_date'    => trim((string) $this->request->getPost('expected_date')) ?: null,
            'status'           => $status,
            'resolved_bill_id' => $this->request->getPost('resolved_bill_id') ? (int) $this->request->getPost('resolved_bill_id') : null,
            'attachment'       => $attachmentPath,
            'notes'            => trim((string) $this->request->getPost('notes')) ?: null,
            'created_by'       => session('user_id'),
        ];

        $this->suspenseModel->insert($data);
        $newId = (int) $this->suspenseModel->getInsertID();

        return redirect()->to('suspense/view/' . $newId)->with('success', 'Suspense transaction recorded successfully.');
    }

    public function view($id)
    {
        $suspense = $this->suspenseModel->getById((int) $id);
        if (!$suspense) {
            return redirect()->to('suspense')->with('error', 'Suspense transaction not found.');
        }

        return view('suspense/view', [
            'title'    => 'Suspense #' . $suspense['suspense_number'],
            'suspense' => $suspense,
            'bills'    => $this->billModel->select('id, bill_number, bill_date, total_amount')->orderBy('id', 'DESC')->findAll(100),
        ]);
    }

    public function edit($id)
    {
        $suspense = $this->suspenseModel->find((int) $id);
        if (!$suspense) {
            return redirect()->to('suspense')->with('error', 'Suspense transaction not found.');
        }

        return view('suspense/form', [
            'title'           => 'Edit Suspense #' . $suspense['suspense_number'],
            'suspense'        => $suspense,
            'suspense_number' => $suspense['suspense_number'],
            'vendors'         => $this->vendorModel->where('status', 'active')->orderBy('name', 'ASC')->findAll(),
            'bank_accounts'   => $this->bankAccountModel->where('status', 'Active')->orderBy('bank_name', 'ASC')->findAll(),
            'bills'           => $this->billModel->select('id, bill_number, bill_date, total_amount')->orderBy('id', 'DESC')->findAll(100),
        ]);
    }

    public function update($id)
    {
        $id = (int) $id;
        $existing = $this->suspenseModel->find($id);
        if (!$existing) {
            return redirect()->to('suspense')->with('error', 'Suspense transaction not found.');
        }

        $amount = (float) ($this->request->getPost('amount') ?? 0);
        if ($amount <= 0) {
            return redirect()->back()->withInput()->with('error', 'Amount must be greater than zero.');
        }

        $transDate = trim((string) $this->request->getPost('transaction_date'));
        if ($transDate === '') {
            return redirect()->back()->withInput()->with('error', 'Transaction date is required.');
        }

        $vendorId = $this->request->getPost('vendor_id') ?: null;
        $partyName = trim((string) $this->request->getPost('party_name'));
        if (!$vendorId && $partyName === '') {
            return redirect()->back()->withInput()->with('error', 'Please select a Vendor or enter a Party / Payee Name.');
        }

        $status = trim((string) ($this->request->getPost('status') ?? ($existing['status'] ?? 'Waiting for Data')));
        if (!in_array($status, self::STATUSES, true)) {
            $status = $existing['status'] ?? 'Waiting for Data';
        }

        $waitingFor = trim((string) $this->request->getPost('waiting_for'));
        if ($waitingFor === 'Other') {
            $waitingForOther = trim((string) $this->request->getPost('waiting_for_other'));
            if ($waitingForOther === '') {
                return redirect()->back()->withInput()->with('error', 'Please specify what data you are waiting for.');
            }
            $waitingFor = $waitingForOther;
        }

        $attachmentPath = $this->handleAttachmentUpload($existing['attachment'] ?? null);
        if ($attachmentPath === false) {
            return redirect()->back()->withInput();
        }

        $data = [
            'suspense_number'  => trim((string) $this->request->getPost('suspense_number')) ?: $existing['suspense_number'],
            'transaction_date' => $transDate,
            'vendor_id'        => $vendorId ? (int) $vendorId : null,
            'party_name'       => $partyName !== '' ? $partyName : null,
            'amount'           => round($amount, 2),
            'payment_mode'     => trim((string) $this->request->getPost('payment_mode')) ?: null,
            'bank_account_id'  => $this->request->getPost('bank_account_id') ? (int) $this->request->getPost('bank_account_id') : null,
            'reference_no'     => trim((string) $this->request->getPost('reference_no')) ?: null,
            'waiting_for'      => $waitingFor !== '' ? $waitingFor : null,
            'expected_date'    => trim((string) $this->request->getPost('expected_date')) ?: null,
            'status'           => $status,
            'resolved_bill_id' => $this->request->getPost('resolved_bill_id') ? (int) $this->request->getPost('resolved_bill_id') : null,
            'attachment'       => $attachmentPath,
            'notes'            => trim((string) $this->request->getPost('notes')) ?: null,
            'updated_by'       => session('user_id'),
        ];

        $this->suspenseModel->update($id, $data);

        return redirect()->to('suspense/view/' . $id)->with('success', 'Suspense transaction updated successfully.');
    }

    public function updateStatus($id)
    {
        $id = (int) $id;
        $existing = $this->suspenseModel->find($id);
        if (!$existing) {
            return redirect()->to('suspense')->with('error', 'Suspense transaction not found.');
        }

        $status = trim((string) $this->request->getPost('status'));
        if (!in_array($status, self::STATUSES, true)) {
            return redirect()->back()->with('error', 'Invalid status selected.');
        }

        $updateData = [
            'status'     => $status,
            'updated_by' => session('user_id'),
        ];
        if ($this->request->getPost('resolved_bill_id') !== null) {
            $billId = (int) $this->request->getPost('resolved_bill_id');
            $updateData['resolved_bill_id'] = $billId > 0 ? $billId : null;
        }

        $this->suspenseModel->update($id, $updateData);

        return redirect()->back()->with('success', 'Suspense status updated to "' . $status . '".');
    }

    public function deleteCheck(int $id)
    {
        $row = $this->suspenseModel->find($id);
        if (!$row) {
            return $this->response->setStatusCode(404)->setJSON([
                'can_delete'   => false,
                'message'      => 'Suspense transaction not found.',
                'associations' => [],
            ]);
        }

        $num = $row['suspense_number'] ?? ('#' . $id);
        return $this->response->setJSON([
            'can_delete'   => true,
            'title'        => "Delete Suspense {$num}",
            'message'      => "Are you sure you want to delete Suspense transaction {$num}? This action cannot be undone.",
            'associations' => [],
        ]);
    }

    public function delete($id)
    {
        $id = (int) $id;
        $row = $this->suspenseModel->find($id);
        if (!$row) {
            return redirect()->to('suspense')->with('error', 'Suspense transaction not found.');
        }

        $this->suspenseModel->delete($id);

        if (!empty($row['attachment'])) {
            $path = FCPATH . ltrim((string) $row['attachment'], '/');
            if (is_file($path)) {
                @unlink($path);
            }
        }

        return redirect()->to('suspense')->with('success', 'Suspense transaction deleted successfully.');
    }

    /**
     * Handle optional attachment upload; returns existing path if no file uploaded,
     * new relative path on success, or false on validation error.
     */
    private function handleAttachmentUpload(?string $existingPath = null)
    {
        $file = $this->request->getFile('attachment');
        if (!$file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return $existingPath;
        }
        if (!$file->isValid() || $file->hasMoved()) {
            session()->setFlashdata('error', 'Invalid attachment file.');
            return false;
        }

        $ext = strtolower($file->getExtension());
        if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true)) {
            session()->setFlashdata('error', 'Attachment must be PDF, JPG, PNG, or WEBP.');
            return false;
        }
        if ($file->getSizeByUnit('mb') > 10) {
            session()->setFlashdata('error', 'Attachment size must be 10 MB or less.');
            return false;
        }

        $uploadDir = FCPATH . 'uploads/suspense';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $newName = $file->getRandomName();
        $file->move($uploadDir, $newName);
        if (class_exists('\App\Libraries\ImageCompressor')) {
            \App\Libraries\ImageCompressor::compress($uploadDir . '/' . $newName);
        }

        if ($existingPath) {
            $oldPath = FCPATH . ltrim($existingPath, '/');
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        return 'uploads/suspense/' . $newName;
    }
}
