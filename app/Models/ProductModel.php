<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductModel extends Model
{
    protected $table            = 'products';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'product_name', 'barcode', 'category_id', 'hsn_code', 'description', 'unit', 'selling_price', 'tax_id', 'total_stock', 'status'
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules      = [
        'product_name' => 'required|min_length[2]|max_length[255]',
        'category_id'  => 'required|integer',
        'status'       => 'required|in_list[active,inactive]',
    ];
    protected $validationMessages   = [];
    protected $skipValidation       = false;

    public function getProductsWithCategory()
    {
        return $this->select('products.*, product_categories.category_name, product_images.image_path as primary_image, taxes.percentage as tax_percentage')
                    ->join('product_categories', 'product_categories.id = products.category_id', 'left')
                    ->join('taxes', 'taxes.id = products.tax_id', 'left')
                    ->join('product_images', 'product_images.product_id = products.id AND product_images.is_primary = 1', 'left')
                    ->findAll();
    }

    public function getFilteredProducts($filters = [])
    {
        $builder = $this->select('products.*, product_categories.category_name, product_images.image_path as primary_image, taxes.percentage as tax_percentage')
                        ->join('product_categories', 'product_categories.id = products.category_id', 'left')
                        ->join('taxes', 'taxes.id = products.tax_id', 'left')
                        ->join('product_images', 'product_images.product_id = products.id AND product_images.is_primary = 1', 'left');

        if (!empty($filters['category_id'])) {
            $builder->where('products.category_id', $filters['category_id']);
        }

        if (!empty($filters['search'])) {
            $builder->groupStart()
                    ->like('products.product_name', $filters['search'])
                    ->orLike('products.hsn_code', $filters['search'])
                    ->groupEnd();
        }

        if (!empty($filters['status'])) {
            $builder->where('products.status', $filters['status']);
        }

        return $builder->orderBy('products.id', 'DESC')->findAll();
    }

    public function updateStock($productId)
    {
        $itemModel = new ProductItemModel();
        $count = $itemModel->where('product_id', $productId)
                           ->where('status', 'available')
                           ->countAllResults();
        
        return $this->update($productId, ['total_stock' => $count]);
    }

    /**
     * Fetch active products ordered from most sold to least sold (by invoiced quantity),
     * then alphabetically by product_name.
     */
    public function getActiveProductsSortedBySales(): array
    {
        $db = \Config\Database::connect();
        $hasSalesTables = $db->tableExists('invoice_items') && $db->tableExists('invoices');

        $builder = $db->table('products')
            ->select('products.id, products.product_name, products.barcode, products.category_id, products.hsn_code, products.unit, products.selling_price, products.tax_id, products.total_stock, products.status, taxes.percentage as tax_percentage, product_categories.category_name' . ($hasSalesTables ? ', COALESCE(sales.sold_qty, 0) as sold_qty' : ', 0 as sold_qty'))
            ->join('taxes', 'taxes.id = products.tax_id', 'left')
            ->join('product_categories', 'product_categories.id = products.category_id', 'left');

        if ($hasSalesTables) {
            $salesSubquery = "(SELECT ii.product_id, SUM(ii.quantity) AS sold_qty
                               FROM invoice_items ii
                               INNER JOIN invoices inv ON inv.id = ii.invoice_id
                               WHERE inv.status NOT IN ('Void', 'Draft') AND ii.product_id IS NOT NULL
                               GROUP BY ii.product_id) sales";
            $builder->join($salesSubquery, 'sales.product_id = products.id', 'left', false)
                    ->orderBy('sold_qty', 'DESC');
        }

        return $builder->orderBy('products.product_name', 'ASC')
                       ->where('products.status', 'active')
                       ->get()
                       ->getResultArray();
    }
}
