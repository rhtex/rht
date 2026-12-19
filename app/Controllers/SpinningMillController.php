<?php

namespace App\Controllers;

use App\Models\SpinningMillModel;

class SpinningMillController extends BaseController
{
    protected SpinningMillModel $millModel;

    public function __construct()
    {
        SpinningMillModel::ensureTableExists();
        $this->millModel = new SpinningMillModel();
    }

    public function index()
    {
        return view('production/spinning_mills/index', [
            'title' => 'Spinning Mills',
            'mills' => $this->millModel->orderBy('name', 'ASC')->findAll(),
        ]);
    }

    public function create()
    {
        return view('production/spinning_mills/form', [
            'title' => 'Add Spinning Mill',
        ]);
    }

    public function store()
    {
        $data = [
            'name'           => trim((string) $this->request->getPost('name')),
            'code'           => trim((string) $this->request->getPost('code')) ?: null,
            'location'       => trim((string) $this->request->getPost('location')) ?: null,
            'contact_person' => trim((string) $this->request->getPost('contact_person')) ?: null,
            'phone'          => trim((string) $this->request->getPost('phone')) ?: null,
            'notes'          => trim((string) $this->request->getPost('notes')) ?: null,
            'status'         => $this->request->getPost('status') ?: 'Active',
        ];

        if (!$this->millModel->save($data)) {
            return redirect()->back()->withInput()->with('errors', $this->millModel->errors());
        }

        return redirect()->to('production/spinning-mills')->with('success', 'Spinning mill added successfully.');
    }

    public function edit(int $id)
    {
        $mill = $this->millModel->find($id);
        if (!$mill) {
            return redirect()->to('production/spinning-mills')->with('error', 'Spinning mill not found.');
        }

        return view('production/spinning_mills/form', [
            'title' => 'Edit Spinning Mill',
            'mill'  => $mill,
        ]);
    }

    public function update(int $id)
    {
        $mill = $this->millModel->find($id);
        if (!$mill) {
            return redirect()->to('production/spinning-mills')->with('error', 'Spinning mill not found.');
        }

        $data = [
            'id'             => $id,
            'name'           => trim((string) $this->request->getPost('name')),
            'code'           => trim((string) $this->request->getPost('code')) ?: null,
            'location'       => trim((string) $this->request->getPost('location')) ?: null,
            'contact_person' => trim((string) $this->request->getPost('contact_person')) ?: null,
            'phone'          => trim((string) $this->request->getPost('phone')) ?: null,
            'notes'          => trim((string) $this->request->getPost('notes')) ?: null,
            'status'         => $this->request->getPost('status') ?: 'Active',
        ];

        if (!$this->millModel->save($data)) {
            return redirect()->back()->withInput()->with('errors', $this->millModel->errors());
        }

        return redirect()->to('production/spinning-mills')->with('success', 'Spinning mill updated successfully.');
    }

    public function delete(int $id)
    {
        $mill = $this->millModel->find($id);
        if (!$mill) {
            return redirect()->to('production/spinning-mills')->with('error', 'Spinning mill not found.');
        }

        $this->millModel->delete($id);
        return redirect()->to('production/spinning-mills')->with('success', 'Spinning mill deleted successfully.');
    }
}
