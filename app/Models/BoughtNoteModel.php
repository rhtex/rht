<?php

namespace App\Models;

use CodeIgniter\Model;

class BoughtNoteModel extends Model
{
    protected $table            = 'bought_notes';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'period',
        'entry_date',
        'invoice_no',
        'supplier_name',
        'qty',
        'amount',
        'created_by',
    ];
}
