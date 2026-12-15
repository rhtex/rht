<?php

namespace App\Models;

use CodeIgniter\Model;

class UpiQrModel extends Model
{
    protected $table            = 'upi_qrs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'bank_account_id',
        'upi_id',
        'payee_name',
        'amount',
        'description',
        'tr_ref',
        'upi_uri',
        'created_by',
    ];
}
