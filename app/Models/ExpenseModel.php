<?php

namespace App\Models;

use CodeIgniter\Model;

class ExpenseModel extends Model
{
    protected $table            = 'expenses';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'expense_date', 'category_id', 'category', 'vendor_id', 'paid_to',
        'is_gst_bill', 'is_inter_state', 'vendor_gstin',
        'subtotal', 'tax_percentage', 'tax_amount', 'cgst_amount', 'sgst_amount', 'igst_amount',
        'is_gst_inclusive', 'roundoff_amount',
        'amount', 'description', 'payment_mode', 'bank_account_id',
        'bank_transaction_id', 'reference_number', 'receipt_file',
        'created_by', 'updated_by'
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // Validation
    protected $validationRules      = [
        'expense_date'    => 'required|valid_date',
        'category_id'     => 'required|integer|is_not_unique[expense_categories.id]',
        'amount'          => 'required|numeric',
        'payment_mode'    => 'required',
        'bank_account_id' => 'permit_empty|integer',
    ];
    /**
     * Get expenses with filters
     */
    public function getExpensesWithFilters($filters = [])
    {
        $builder = $this->select('expenses.*, bank_accounts.bank_name, bank_accounts.account_number, expense_categories.category_name, vendors.name as vendor_name')
                        ->join('bank_accounts', 'bank_accounts.id = expenses.bank_account_id', 'left')
                        ->join('expense_categories', 'expense_categories.id = expenses.category_id', 'left')
                        ->join('vendors', 'vendors.id = expenses.vendor_id', 'left');

        if (!empty($filters['category_id'])) {
            $builder->where('expenses.category_id', $filters['category_id']);
        }

        if (!empty($filters['category'])) {
            $catEsc = $this->db->escape(trim((string) $filters['category']));
            $builder->where("COALESCE(expense_categories.category_name, expenses.category, 'Uncategorized') = {$catEsc}", null, false);
        }

        if (!empty($filters['vendor_id'])) {
            $builder->where('expenses.vendor_id', $filters['vendor_id']);
        }

        if (!empty($filters['bank_account_id'])) {
            $builder->where('expenses.bank_account_id', $filters['bank_account_id']);
        }

        if (!empty($filters['date_from'])) {
            $builder->where('expenses.expense_date >=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $builder->where('expenses.expense_date <=', $filters['date_to']);
        }

        if (!empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $builder->groupStart()
                ->like('expenses.reference_number', $term)
                ->orLike('expenses.paid_to', $term)
                ->orLike('expenses.notes', $term)
                ->orLike('vendors.name', $term)
                ->groupEnd();
        }

        return $builder->orderBy('expenses.expense_date', 'DESC')->orderBy('expenses.id', 'DESC')->findAll();
    }
}
