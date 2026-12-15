<?php

namespace App\Controllers;

use App\Libraries\QrCodeGenerator;
use App\Models\BankAccountModel;
use App\Models\UpiQrModel;

class UpiQrController extends BaseController
{
    protected UpiQrModel $qrModel;
    protected BankAccountModel $bankModel;

    public function __construct()
    {
        $this->qrModel   = new UpiQrModel();
        $this->bankModel = new BankAccountModel();
    }

    public function index()
    {
        $accounts = $this->bankModel
            ->where('account_type', 'Bank')
            ->where('status', 'active')
            ->orderBy('account_name', 'ASC')
            ->findAll();

        $db = \Config\Database::connect();
        $saved = $db->table('upi_qrs q')
            ->select('q.*, b.account_name, b.bank_name, b.account_number')
            ->join('bank_accounts b', 'b.id = q.bank_account_id', 'left')
            ->orderBy('q.id', 'DESC')
            ->limit(100)
            ->get()
            ->getResultArray();

        $previewId  = (int) ($this->request->getGet('preview_id') ?? 0);
        $previewRow = null;
        foreach ($saved as &$row) {
            $row['qr_data_uri'] = QrCodeGenerator::toDataUri((string) $row['upi_uri'], 5, 2);
            if ($previewId > 0 && (int) $row['id'] === $previewId) {
                $previewRow = $row;
            }
        }
        unset($row);

        $companyName = trim((string) get_setting('company_name', get_setting('company_print_name', 'Rasi Handloom Textiles')));

        return view('upi_qr/index', [
            'title'       => 'UPI QR Generator',
            'accounts'    => $accounts,
            'saved'       => $saved,
            'previewRow'  => $previewRow,
            'companyName' => $companyName,
        ]);
    }

    public function generate()
    {
        $req         = $this->request;
        $upiId       = trim((string) ($req->getPost('upi_id') ?? $req->getGet('upi_id') ?? ''));
        $payeeName   = trim((string) ($req->getPost('payee_name') ?? $req->getGet('payee_name') ?? ''));
        $description = trim((string) ($req->getPost('description') ?? $req->getGet('description') ?? ''));
        $trRef       = trim((string) ($req->getPost('tr_ref') ?? $req->getGet('tr_ref') ?? ''));
        $amountRaw   = trim((string) ($req->getPost('amount') ?? $req->getGet('amount') ?? ''));
        $amount      = ($amountRaw !== '' && (float) $amountRaw > 0) ? round((float) $amountRaw, 2) : null;

        if ($upiId === '' || !str_contains($upiId, '@')) {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'    => false,
                'error' => 'Please enter a valid UPI ID (e.g. name@bank).',
            ]);
        }

        if ($payeeName === '') {
            $payeeName = trim((string) get_setting('company_name', 'Payee'));
        }

        $uri       = QrCodeGenerator::buildUpiUri($upiId, $payeeName, $description, $amount, $trRef);
        $qrDataUri = QrCodeGenerator::toDataUri($uri, 6, 3);

        return $this->response->setJSON([
            'ok'          => true,
            'upi_uri'     => $uri,
            'qr_data_uri' => $qrDataUri,
            'upi_id'      => $upiId,
            'payee_name'  => $payeeName,
            'amount'      => $amount,
            'description' => $description,
            'tr_ref'      => $trRef,
        ]);
    }

    public function save()
    {
        $req           = $this->request;
        $bankAccountId = (int) ($req->getPost('bank_account_id') ?? 0);
        $upiId         = trim((string) $req->getPost('upi_id'));
        $payeeName     = trim((string) $req->getPost('payee_name'));
        $description   = trim((string) $req->getPost('description'));
        $trRef         = trim((string) $req->getPost('tr_ref'));
        $amountRaw     = trim((string) $req->getPost('amount'));
        $amount        = ($amountRaw !== '' && (float) $amountRaw > 0) ? round((float) $amountRaw, 2) : null;
        $saveToBank    = $req->getPost('save_upi_to_bank') === '1';

        if ($upiId === '' || !str_contains($upiId, '@')) {
            return redirect()->back()->withInput()->with('error', 'Please enter a valid UPI ID (e.g. name@bank).');
        }
        if ($payeeName === '') {
            $payeeName = trim((string) get_setting('company_name', 'Payee'));
        }

        if ($saveToBank && $bankAccountId > 0) {
            $this->bankModel->update($bankAccountId, ['upi_id' => $upiId]);
        }

        $uri = QrCodeGenerator::buildUpiUri($upiId, $payeeName, $description, $amount, $trRef);

        $newId = $this->qrModel->insert([
            'bank_account_id' => $bankAccountId > 0 ? $bankAccountId : null,
            'upi_id'          => $upiId,
            'payee_name'      => $payeeName,
            'amount'          => $amount,
            'description'     => $description !== '' ? $description : null,
            'tr_ref'          => $trRef !== '' ? $trRef : null,
            'upi_uri'         => $uri,
            'created_by'      => session('user_id') ?: null,
        ]);

        return redirect()->to(site_url('upi_qr?preview_id=' . $newId))->with('success', 'UPI QR saved successfully.');
    }

    public function printView(int $id)
    {
        $db  = \Config\Database::connect();
        $row = $db->table('upi_qrs q')
            ->select('q.*, b.account_name, b.bank_name, b.account_number')
            ->join('bank_accounts b', 'b.id = q.bank_account_id', 'left')
            ->where('q.id', $id)
            ->get()
            ->getRowArray();

        if (!$row) {
            return redirect()->to(site_url('upi_qr'))->with('error', 'UPI QR record not found.');
        }

        $row['qr_data_uri'] = QrCodeGenerator::toDataUri((string) $row['upi_uri'], 8, 3);

        return view('upi_qr/print', [
            'title' => 'Print UPI QR - ' . ($row['payee_name'] ?? 'UPI'),
            'row'   => $row,
        ]);
    }

    public function delete(int $id)
    {
        $row = $this->qrModel->find($id);
        if (!$row) {
            return redirect()->to(site_url('upi_qr'))->with('error', 'UPI QR record not found.');
        }
        $this->qrModel->delete($id);
        return redirect()->to(site_url('upi_qr'))->with('success', 'UPI QR deleted.');
    }
}
