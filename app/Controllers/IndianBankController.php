<?php

namespace App\Controllers;

use App\Models\IndianBankModel;

class IndianBankController extends BaseController
{
    protected $bankModel;

    public function __construct()
    {
        $this->bankModel = new IndianBankModel();
        helper(['form', 'url']);
    }

    public function index()
    {
        $search = trim((string) ($this->request->getGet('search') ?? ''));
        $status = trim((string) ($this->request->getGet('status') ?? 'all'));

        $builder = $this->bankModel;
        if ($status !== 'all' && in_array($status, ['active', 'inactive'], true)) {
            $builder = $builder->where('status', $status);
        }
        if ($search !== '') {
            $builder = $builder->groupStart()
                ->like('bank_name', $search)
                ->orLike('short_code', $search)
                ->groupEnd();
        }

        $data = [
            'title'  => 'Indian Banks',
            'banks'  => $builder->orderBy('bank_name', 'ASC')->findAll(),
            'search' => $search,
            'status' => $status,
        ];

        return view('indian_banks/index', $data);
    }

    public function create()
    {
        return view('indian_banks/form', [
            'title' => 'Add Indian Bank',
            'bank'  => null,
        ]);
    }

    public function store()
    {
        $rules = [
            'bank_name'  => 'required|max_length[150]|is_unique[indian_banks.bank_name]',
            'short_code' => 'permit_empty|max_length[30]',
            'status'     => 'required|in_list[active,inactive]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->bankModel->insert([
            'bank_name'  => trim((string) $this->request->getPost('bank_name')),
            'short_code' => strtoupper(trim((string) ($this->request->getPost('short_code') ?? ''))) ?: null,
            'status'     => (string) $this->request->getPost('status'),
        ]);

        return redirect()->to(site_url('indian_banks'))->with('success', 'Bank added successfully.');
    }

    public function edit($id)
    {
        $bank = $this->bankModel->find((int) $id);
        if (!$bank) {
            return redirect()->to(site_url('indian_banks'))->with('error', 'Bank not found.');
        }

        return view('indian_banks/form', [
            'title' => 'Edit Indian Bank',
            'bank'  => $bank,
        ]);
    }

    public function update($id)
    {
        $bank = $this->bankModel->find((int) $id);
        if (!$bank) {
            return redirect()->to(site_url('indian_banks'))->with('error', 'Bank not found.');
        }

        $rules = [
            'bank_name'  => "required|max_length[150]|is_unique[indian_banks.bank_name,id,{$id}]",
            'short_code' => 'permit_empty|max_length[30]',
            'status'     => 'required|in_list[active,inactive]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->bankModel->update((int) $id, [
            'bank_name'  => trim((string) $this->request->getPost('bank_name')),
            'short_code' => strtoupper(trim((string) ($this->request->getPost('short_code') ?? ''))) ?: null,
            'status'     => (string) $this->request->getPost('status'),
        ]);

        return redirect()->to(site_url('indian_banks'))->with('success', 'Bank updated successfully.');
    }

    public function delete($id)
    {
        $bank = $this->bankModel->find((int) $id);
        if (!$bank) {
            return redirect()->to(site_url('indian_banks'))->with('error', 'Bank not found.');
        }

        $this->bankModel->delete((int) $id);
        return redirect()->to(site_url('indian_banks'))->with('success', 'Bank deleted.');
    }
}
