<?php

namespace App\Models;

use CodeIgniter\Model;

class SuspenseModel extends Model
{
    protected $table            = 'purchase_suspenses';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'suspense_number',
        'transaction_date',
        'vendor_id',
        'party_name',
        'amount',
        'payment_mode',
        'bank_account_id',
        'reference_no',
        'waiting_for',
        'expected_date',
        'status',
        'resolved_bill_id',
        'attachment',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function generateSuspenseNumber(): string
    {
        $last = $this->select('id')->orderBy('id', 'DESC')->first();
        $next = $last ? ((int) $last['id'] + 1) : 1;
        return 'SUSP-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    public function getFilteredList(array $filters = []): array
    {
        $builder = $this->select('purchase_suspenses.*, vendors.name as vendor_name, bank_accounts.bank_name, bank_accounts.account_name, bills.bill_number as resolved_bill_number')
            ->join('vendors', 'vendors.id = purchase_suspenses.vendor_id', 'left')
            ->join('bank_accounts', 'bank_accounts.id = purchase_suspenses.bank_account_id', 'left')
            ->join('bills', 'bills.id = purchase_suspenses.resolved_bill_id', 'left');

        if (!empty($filters['status'])) {
            $builder->where('purchase_suspenses.status', $filters['status']);
        }
        if (!empty($filters['vendor_id'])) {
            $builder->where('purchase_suspenses.vendor_id', (int) $filters['vendor_id']);
        }
        if (!empty($filters['date_from'])) {
            $builder->where('purchase_suspenses.transaction_date >=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $builder->where('purchase_suspenses.transaction_date <=', $filters['date_to']);
        }
        if (!empty($filters['search'])) {
            $s = trim((string) $filters['search']);
            $builder->groupStart()
                ->like('purchase_suspenses.suspense_number', $s)
                ->orLike('purchase_suspenses.party_name', $s)
                ->orLike('purchase_suspenses.reference_no', $s)
                ->orLike('purchase_suspenses.waiting_for', $s)
                ->orLike('purchase_suspenses.notes', $s)
                ->orLike('vendors.name', $s)
                ->groupEnd();
        }

        return $builder->orderBy('purchase_suspenses.transaction_date', 'DESC')
            ->orderBy('purchase_suspenses.id', 'DESC')
            ->findAll();
    }

    public function getById(int $id): ?array
    {
        $row = $this->select('purchase_suspenses.*, vendors.name as vendor_name, vendors.phone as vendor_phone, bank_accounts.bank_name, bank_accounts.account_name, bank_accounts.account_number, bills.bill_number as resolved_bill_number, u1.username as created_by_name, u2.username as updated_by_name')
            ->join('vendors', 'vendors.id = purchase_suspenses.vendor_id', 'left')
            ->join('bank_accounts', 'bank_accounts.id = purchase_suspenses.bank_account_id', 'left')
            ->join('bills', 'bills.id = purchase_suspenses.resolved_bill_id', 'left')
            ->join('users u1', 'u1.id = purchase_suspenses.created_by', 'left')
            ->join('users u2', 'u2.id = purchase_suspenses.updated_by', 'left')
            ->where('purchase_suspenses.id', $id)
            ->first();

        return $row ?: null;
    }
}
