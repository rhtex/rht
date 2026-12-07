<?php

namespace App\Models;

use CodeIgniter\Model;

class ExpenseItemModel extends Model
{
    protected $table            = 'expense_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'expense_id', 'category_id', 'description', 'hsn_code',
        'quantity', 'rate', 'tax_percentage', 'tax_amount', 'amount',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getItemsByExpense(int $expenseId): array
    {
        return $this->select('expense_items.*, expense_categories.category_name')
            ->join('expense_categories', 'expense_categories.id = expense_items.category_id', 'left')
            ->where('expense_items.expense_id', $expenseId)
            ->orderBy('expense_items.id', 'ASC')
            ->findAll();
    }
}
