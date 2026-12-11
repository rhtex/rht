<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentModel extends Model
{
    protected $table            = 'payments';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'bill_id', 'vendor_id', 'payment_type', 'bank_transaction_id', 'payment_number',
        'payment_date', 'payment_mode', 'amount', 'unapplied_amount', 'discount_amount', 'mahimai_amount',
        'postal_charges', 'reference_number', 'bank_account_id',
        'notes', 'created_by', 'updated_by'
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'bill_id'      => 'permit_empty|integer',
        'vendor_id'    => 'required|integer',
        'payment_date' => 'required|valid_date',
        'amount'       => 'required|decimal',
    ];

    /**
     * Get payments with filters
     */
    public function getPaymentsWithFilters($filters = [])
    {
        $builder = $this->select("payments.*, bills.bill_number, vendors.name as vendor_name, (SELECT GROUP_CONCAT(b2.bill_number ORDER BY pa2.id SEPARATOR ', ') FROM payment_allocations pa2 JOIN bills b2 ON b2.id = pa2.bill_id WHERE pa2.payment_id = payments.id) as allocated_bill_numbers")
                        ->join('bills', 'bills.id = payments.bill_id', 'left')
                        ->join('vendors', 'vendors.id = payments.vendor_id', 'left');

        if (!empty($filters['vendor_id'])) {
            $builder->where('payments.vendor_id', $filters['vendor_id']);
        }

        if (!empty($filters['payment_mode'])) {
            $builder->where('payments.payment_mode', $filters['payment_mode']);
        }

        if (!empty($filters['date_from'])) {
            $builder->where('payments.payment_date >=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $builder->where('payments.payment_date <=', $filters['date_to']);
        }

        return $builder->orderBy('payments.payment_date', 'DESC')->findAll();
    }

    /**
     * Get payments by bill ID (including multi-bill payment allocations)
     */
    public function getPaymentsByBill($billId)
    {
        return $this->db->table('payments p')
            ->select('p.*, COALESCE(pa.amount, p.amount) AS amount, COALESCE(pa.discount_amount, p.discount_amount) AS discount_amount')
            ->join('payment_allocations pa', 'pa.payment_id = p.id AND pa.bill_id = ' . (int) $billId, 'left')
            ->groupStart()
                ->where('p.bill_id', (int) $billId)
                ->orWhere('pa.bill_id IS NOT NULL', null, false)
            ->groupEnd()
            ->orderBy('p.payment_date', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * Get multi-bill allocations for a payment voucher.
     */
    public function getAllocationsByPayment(int $paymentId): array
    {
        return $this->db->table('payment_allocations pa')
            ->select('pa.*, b.bill_number, b.bill_date, b.total_amount, b.balance')
            ->join('bills b', 'b.id = pa.bill_id', 'inner')
            ->where('pa.payment_id', $paymentId)
            ->orderBy('b.bill_date', 'ASC')
            ->orderBy('pa.id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Get payments by vendor ID
     */
    public function getPaymentsByVendor($vendorId)
    {
        return $this->select('payments.*, bills.bill_number, bills.reference_number')
                    ->join('bills', 'bills.id = payments.bill_id', 'left')
                    ->where('payments.vendor_id', $vendorId)
                    ->orderBy('payments.payment_date', 'DESC')
                    ->findAll();
    }

    /**
     * Link payment to bank transaction
     */
    public function linkToBankTransaction($paymentId, $transactionId)
    {
        // Update payment
        $this->update($paymentId, ['bank_transaction_id' => $transactionId]);

        // Mark bank transaction as reconciled
        $transactionModel = new \App\Models\BankTransactionModel();
        $transactionModel->update($transactionId, ['is_reconciled' => 1]);

        return true;
    }

    /**
     * Generate next payment number based on Zoho Books sequential numbers
     */
    public function generatePaymentNumber()
    {
        // Check for numeric payment numbers (Zoho Books sequential numbering)
        $maxRecord = $this->select('MAX(CAST(payment_number AS UNSIGNED)) as max_num')
                          ->where("payment_number REGEXP '^[0-9]+$'")
                          ->first();

        if (!empty($maxRecord['max_num']) && (int) $maxRecord['max_num'] > 0) {
            return (string) ((int) $maxRecord['max_num'] + 1);
        }

        // Fallback to legacy format if no numeric numbers exist
        $prefix = 'PAY-' . date('Ym') . '-';
        $lastPayment = $this->like('payment_number', $prefix, 'after')
                            ->orderBy('id', 'DESC')
                            ->first();

        if ($lastPayment) {
            $lastNumber = (int) substr($lastPayment['payment_number'], -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }
}
