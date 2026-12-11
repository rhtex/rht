<?php

namespace App\Models;

use CodeIgniter\Model;

class PurchaseCategoryModel extends Model
{
    protected $table            = 'purchase_categories';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['category_name', 'description', 'status'];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'id'            => 'permit_empty|integer',
        'category_name' => 'required|min_length[2]|is_unique[purchase_categories.category_name,id,{id}]',
        'status'        => 'required|in_list[active,inactive]',
    ];

    /**
     * Get purchase categories with optional search and status filters.
     */
    public function getCategoriesWithFilters(array $filters = []): array
    {
        $builder = $this->builder();

        if (!empty($filters['search'])) {
            $builder->like('category_name', $filters['search']);
        }

        if (!empty($filters['status'])) {
            $builder->where('status', $filters['status']);
        }

        return $builder->orderBy('category_name', 'ASC')->get()->getResultArray();
    }
}
