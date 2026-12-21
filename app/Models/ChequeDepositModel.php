<?php

namespace App\Models;

use CodeIgniter\Model;

class ChequeDepositModel extends Model
{
    protected $table            = 'cheque_deposits';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'deposit_number',
        'customer_id',
        'invoice_payment_id',
        'bank_account_id',
        'cheque_number',
        'cheque_date',
        'cheque_bank_name',
        'deposit_date',
        'amount',
        'status',
        'notes',
        'cheque_image',
        'challan_image',
        'created_by',
        'updated_by',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function generateDepositNumber(): string
    {
        $last = $this->select('deposit_number')
            ->orderBy('id', 'DESC')
            ->first();

        $nextNum = 1;
        if ($last && preg_match('/(\d+)$/', (string) $last['deposit_number'], $m)) {
            $nextNum = (int) $m[1] + 1;
        }

        return 'CD-' . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
    }

    public function getDepositById(int $id): ?array
    {
        $row = $this->select('cheque_deposits.*, customers.name as customer_name, bank_accounts.bank_name, bank_accounts.account_number, invoice_payments.invoice_id as linked_invoice_id, invoice_payments.payment_number, invoice_payments.amount as linked_payment_amount, invoice_payments.payment_date as linked_payment_date, invoices.invoice_number, (SELECT COUNT(*) FROM cheque_deposit_history cdh WHERE cdh.cheque_deposit_id = cheque_deposits.id AND cdh.action = "Redeposited") as redeposit_count')
            ->join('customers', 'customers.id = cheque_deposits.customer_id', 'left')
            ->join('bank_accounts', 'bank_accounts.id = cheque_deposits.bank_account_id', 'left')
            ->join('invoice_payments', 'invoice_payments.id = cheque_deposits.invoice_payment_id', 'left')
            ->join('invoices', 'invoices.id = invoice_payments.invoice_id', 'left')
            ->where('cheque_deposits.id', $id)
            ->first();

        return $row ?: null;
    }

    public function getDepositsWithDetails(array $filters = []): array
    {
        $builder = $this->select('cheque_deposits.*, customers.name as customer_name, bank_accounts.bank_name, bank_accounts.account_number, invoice_payments.payment_number, invoices.invoice_number, (SELECT COUNT(*) FROM cheque_deposit_history cdh WHERE cdh.cheque_deposit_id = cheque_deposits.id AND cdh.action = "Redeposited") as redeposit_count, (SELECT COUNT(*) FROM cheque_deposit_history cdh WHERE cdh.cheque_deposit_id = cheque_deposits.id) as history_count')
            ->join('customers', 'customers.id = cheque_deposits.customer_id', 'left')
            ->join('bank_accounts', 'bank_accounts.id = cheque_deposits.bank_account_id', 'left')
            ->join('invoice_payments', 'invoice_payments.id = cheque_deposits.invoice_payment_id', 'left')
            ->join('invoices', 'invoices.id = invoice_payments.invoice_id', 'left');

        $statusFilter = $filters['status'] ?? 'active';
        if ($statusFilter === '' || $statusFilter === 'active') {
            $builder->where('cheque_deposits.status !=', 'Cleared');
        } elseif ($statusFilter !== 'all') {
            $builder->where('cheque_deposits.status', $statusFilter);
        }
        if (!empty($filters['customer_id'])) {
            $builder->where('cheque_deposits.customer_id', (int) $filters['customer_id']);
        }
        if (!empty($filters['bank_account_id'])) {
            $builder->where('cheque_deposits.bank_account_id', (int) $filters['bank_account_id']);
        }
        if (!empty($filters['search'])) {
            $s = trim((string) $filters['search']);
            $builder->groupStart()
                ->like('cheque_deposits.deposit_number', $s)
                ->orLike('cheque_deposits.cheque_number', $s)
                ->orLike('cheque_deposits.cheque_bank_name', $s)
                ->orLike('customers.name', $s)
                ->groupEnd();
        }

        return $builder->orderBy('COALESCE(cheque_deposits.deposit_date, cheque_deposits.cheque_date)', 'ASC', false)
            ->orderBy('cheque_deposits.id', 'ASC')
            ->findAll();
    }

    public function getStats(): array
    {
        $rows = $this->select('status, COUNT(*) as cnt, COALESCE(SUM(amount), 0) as total_amt')
            ->groupBy('status')
            ->findAll();

        $stats = [
            'total_count'        => 0,
            'total_amount'       => 0.0,
            'received_count'     => 0,
            'received_amount'    => 0.0,
            'rescheduled_count'  => 0,
            'rescheduled_amount' => 0.0,
            'deposited_count'    => 0,
            'deposited_amount'   => 0.0,
            'cleared_count'      => 0,
            'cleared_amount'     => 0.0,
            'bounced_count'      => 0,
            'bounced_amount'     => 0.0,
        ];

        foreach ($rows as $r) {
            $cnt = (int) $r['cnt'];
            $amt = (float) $r['total_amt'];
            $stats['total_count']  += $cnt;
            $stats['total_amount'] += $amt;
            $key = strtolower((string) $r['status']);
            if (isset($stats[$key . '_count'])) {
                $stats[$key . '_count']  = $cnt;
                $stats[$key . '_amount'] = $amt;
            }
        }

        return $stats;
    }

    /**
     * Fetch received customer cheque payments from invoice_payments that are not yet deposited.
     */
    public function getPendingChequePayments(int $includePaymentId = 0): array
    {
        $db = \Config\Database::connect();
        $sql = "SELECT ip.id, ip.customer_id, ip.invoice_id, ip.payment_number, ip.payment_date, ip.amount, ip.reference_number, ip.notes,
                       c.name AS customer_name, inv.invoice_number
                FROM invoice_payments ip
                LEFT JOIN customers c ON c.id = ip.customer_id
                LEFT JOIN invoices inv ON inv.id = ip.invoice_id
                LEFT JOIN cheque_deposits cd ON cd.invoice_payment_id = ip.id
                WHERE ip.payment_mode IN ('Check', 'Cheque')
                  AND (cd.id IS NULL OR ip.id = ?)
                ORDER BY ip.payment_date DESC, ip.id DESC
                LIMIT 200";

        return $db->query($sql, [$includePaymentId])->getResultArray();
    }

    public function logHistory(
        int $depositId,
        string $action,
        ?string $statusFrom,
        string $statusTo,
        ?int $bankAccountId = null,
        ?string $depositDate = null,
        ?string $remarks = null,
        ?string $challanImage = null
    ): void {
        $db = \Config\Database::connect();
        $db->table('cheque_deposit_history')->insert([
            'cheque_deposit_id' => $depositId,
            'action'            => $action,
            'status_from'       => $statusFrom,
            'status_to'         => $statusTo,
            'bank_account_id'   => $bankAccountId ?: null,
            'deposit_date'      => $depositDate ?: null,
            'challan_image'     => $challanImage ?: null,
            'remarks'           => $remarks ?: null,
            'created_by'        => session()->get('user_id') ? (int) session()->get('user_id') : null,
            'created_at'        => date('Y-m-d H:i:s'),
        ]);
    }

    public function getHistoryForDeposit(int $depositId): array
    {
        $db = \Config\Database::connect();
        return $db->table('cheque_deposit_history cdh')
            ->select('cdh.*, ba.bank_name, ba.account_number, u.name as user_name')
            ->join('bank_accounts ba', 'ba.id = cdh.bank_account_id', 'left')
            ->join('users u', 'u.id = cdh.created_by', 'left')
            ->where('cdh.cheque_deposit_id', $depositId)
            ->orderBy('cdh.id', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * Ensure challan_image column exists on cheque_deposits.
     */
    public static function ensureChallanColumn(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        $db = \Config\Database::connect();
        if ($db->tableExists('cheque_deposits') && !$db->fieldExists('challan_image', 'cheque_deposits')) {
            $db->query("ALTER TABLE `cheque_deposits` ADD COLUMN `challan_image` VARCHAR(255) NULL AFTER `cheque_image`");
        }
        if ($db->tableExists('cheque_deposit_history') && !$db->fieldExists('challan_image', 'cheque_deposit_history')) {
            $db->query("ALTER TABLE `cheque_deposit_history` ADD COLUMN `challan_image` VARCHAR(255) NULL AFTER `deposit_date`");
        }
    }

    /**
     * Get undeposited cheques (Received or Rescheduled) whose deposit date (or cheque date if deposit date is empty) is on or before today.
     */
    public function getPendingNotifications(): array
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }

        $db = \Config\Database::connect();
        if (!$db->tableExists('cheque_deposits')) {
            return $cached = [];
        }

        $cached = $db->table('cheque_deposits cd')
            ->select('cd.*, c.name AS customer_name, i.invoice_number')
            ->join('customers c', 'c.id = cd.customer_id', 'left')
            ->join('invoice_payments ip', 'ip.id = cd.invoice_payment_id', 'left')
            ->join('invoices i', 'i.id = ip.invoice_id', 'left')
            ->whereIn('cd.status', ['Received', 'Rescheduled'])
            ->where('COALESCE(cd.deposit_date, cd.cheque_date) <=', date('Y-m-d'))
            ->orderBy('COALESCE(cd.deposit_date, cd.cheque_date)', 'ASC', false)
            ->orderBy('cd.id', 'ASC')
            ->get()
            ->getResultArray();

        return $cached;
    }
}
