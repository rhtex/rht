<?php

namespace App\Models;

use CodeIgniter\Model;

class VendorCreditModel extends Model
{
    protected $table            = 'vendor_credits';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'vendor_id', 'credit_note_date', 'bill_id', 'is_inter_state', 'subtotal',
        'discount_amount', 'discount_type', 'shipping_charge', 'roundoff_amount',
        'transport_type', 'transport_paid_type', 'transport_name', 'transport_cost',
        'transport_gst', 'transport_delivery_charges', 'transport_unloading_cost',
        'transport_door_delivery_charges', 'transport_lr_image',
        'adjustment_label', 'adjustment_amount',
        'cgst_amount', 'sgst_amount', 'igst_amount', 'tax_amount',
        'amount', 'balance', 'reference_no', 'notes', 'status', 'used_amount',
        'created_by', 'updated_by',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'vendor_id' => 'required|integer',
        'amount'    => 'required|decimal',
    ];

    /**
     * Get all credits for a specific vendor
     */
    public function getCreditsByVendor($vendorId, $status = null)
    {
        $builder = $this->where('vendor_id', $vendorId);
        
        if ($status) {
            $builder->where('status', $status);
        }
        
        return $builder->orderBy('created_at', 'DESC')->findAll();
    }

    /**
     * Get available credit balance for a vendor
     */
    public function getAvailableBalance($vendorId)
    {
        $credits = $this->where('vendor_id', $vendorId)
                        ->whereIn('status', ['Unused', 'Partial'])
                        ->findAll();
        
        $balance = 0;
        foreach ($credits as $credit) {
            $balance += ($credit['amount'] - $credit['used_amount']);
        }
        
        return $balance;
    }

    /**
     * Use credit (deduct from available balance)
     */
    public function useCredit($vendorId, $amountToUse)
    {
        $credits = $this->where('vendor_id', $vendorId)
                        ->whereIn('status', ['Unused', 'Partial'])
                        ->orderBy('created_at', 'ASC')
                        ->findAll();
        
        $remaining = $amountToUse;
        
        foreach ($credits as $credit) {
            if ($remaining <= 0) break;
            
            $available = $credit['amount'] - $credit['used_amount'];
            $toDeduct = min($remaining, $available);
            
            $newUsed = $credit['used_amount'] + $toDeduct;
            $newStatus = ($newUsed >= $credit['amount']) ? 'Used' : 'Partial';
            
            $this->update($credit['id'], [
                'used_amount' => $newUsed,
                'status'      => $newStatus
            ]);
            
            $remaining -= $toDeduct;
        }
        
        return ($remaining == 0);
    }

    /**
     * Get vendor credits joined with vendor name and linked bill number, supporting filters and pagination.
     */
    public function getCreditsWithVendor(array $filters = []): array
    {
        $builder = $this->select('vendor_credits.*, vendors.name as vendor_name, bills.bill_number')
            ->join('vendors', 'vendors.id = vendor_credits.vendor_id', 'left')
            ->join('bills', 'bills.id = vendor_credits.bill_id', 'left');

        if (!empty($filters['reference_no'])) {
            $builder->like('vendor_credits.reference_no', trim((string) $filters['reference_no']));
        }
        if (!empty($filters['vendor_id'])) {
            $builder->where('vendor_credits.vendor_id', (int) $filters['vendor_id']);
        }
        if (!empty($filters['status'])) {
            if ($filters['status'] === 'Open') {
                $builder->whereIn('vendor_credits.status', ['Open', 'Unused', 'Partial']);
            } elseif ($filters['status'] === 'Closed') {
                $builder->whereIn('vendor_credits.status', ['Closed', 'Used']);
            } else {
                $builder->where('vendor_credits.status', $filters['status']);
            }
        }
        if (!empty($filters['date_from'])) {
            $builder->where('vendor_credits.credit_note_date >=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $builder->where('vendor_credits.credit_note_date <=', $filters['date_to']);
        }

        $builder->orderBy('vendor_credits.credit_note_date', 'DESC')
                ->orderBy('vendor_credits.id', 'DESC');

        $limit  = isset($filters['limit']) ? (int) $filters['limit'] : 0;
        $offset = isset($filters['offset']) ? (int) $filters['offset'] : 0;
        if ($limit > 0) {
            return $builder->findAll($limit, $offset);
        }

        return $builder->findAll();
    }

    /**
     * Generate next Debit Note / Vendor Credit number in Zoho Books format (e.g. DN-00130).
     */
    public function generateReferenceNumber(): string
    {
        $settingModel  = new SettingModel();
        $prefix        = (string) ($settingModel->getSetting('vendor_credit_prefix', 'DN-') ?: 'DN-');
        $paddingDigits = (int) $settingModel->getSetting('vendor_credit_padding_digits', 5);
        if ($paddingDigits < 1) {
            $paddingDigits = 5;
        }

        $db    = \Config\Database::connect();
        $query = $db->query('SELECT reference_no FROM vendor_credits WHERE reference_no LIKE ' . $db->escape($prefix . '%'));
        $maxNum = 0;

        if ($query) {
            $prefixEscaped = preg_quote($prefix, '/');
            foreach ($query->getResultArray() as $row) {
                if (preg_match('/^' . $prefixEscaped . '(\d+)$/', trim((string) ($row['reference_no'] ?? '')), $matches)) {
                    $num = (int) $matches[1];
                    if ($num > $maxNum) {
                        $maxNum = $num;
                    }
                }
            }
        }

        $configuredNext    = $settingModel->getSetting('vendor_credit_next_number', '');
        $configuredNextNum = is_numeric($configuredNext) ? (int) $configuredNext : 0;
        $nextSequence      = max($maxNum + 1, $configuredNextNum, 1);

        return $prefix . str_pad((string) $nextSequence, $paddingDigits, '0', STR_PAD_LEFT);
    }
}
