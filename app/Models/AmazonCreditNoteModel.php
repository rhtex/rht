<?php

namespace App\Models;

use CodeIgniter\Model;

class AmazonCreditNoteModel extends Model
{
    protected $table            = 'amazon_credit_notes';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'credit_note_number',
        'amazon_order_id_fk',
        'amazon_order_id',
        'credit_note_date',
        'return_type',
        'buyer_name',
        'reason',
        'subtotal',
        'tax_amount',
        'restocking_fee',
        'refund_amount',
        'currency',
        'status',
        'notes',
    ];

    public function generateNumber(): string
    {
        $prefix = 'AMZ-CN-' . date('Ym') . '-';
        $last = $this->db->table('amazon_credit_notes')
            ->select('credit_note_number')
            ->like('credit_note_number', $prefix, 'after')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        $nextSeq = 1;
        if ($last && !empty($last['credit_note_number'])) {
            $suffix = (int) substr($last['credit_note_number'], strlen($prefix));
            $nextSeq = $suffix + 1;
        }

        return $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }

    public function getFiltered(array $filters = []): array
    {
        $builder = $this->db->table('amazon_credit_notes cn')
            ->select('cn.*, COUNT(cni.id) as items_count, COALESCE(SUM(cni.quantity), 0) as total_qty')
            ->join('amazon_credit_note_items cni', 'cni.credit_note_id = cn.id', 'left')
            ->groupBy('cn.id');

        if (!empty($filters['search'])) {
            $q = trim((string) $filters['search']);
            $builder->groupStart()
                ->like('cn.credit_note_number', $q)
                ->orLike('cn.amazon_order_id', $q)
                ->orLike('cn.buyer_name', $q)
                ->orLike('cn.reason', $q)
                ->groupEnd();
        }

        if (!empty($filters['return_type'])) {
            $builder->where('cn.return_type', $filters['return_type']);
        }

        if (!empty($filters['status'])) {
            $builder->where('cn.status', $filters['status']);
        }

        if (!empty($filters['from_date'])) {
            $builder->where('cn.credit_note_date >=', $filters['from_date']);
        }

        if (!empty($filters['to_date'])) {
            $builder->where('cn.credit_note_date <=', $filters['to_date']);
        }

        return $builder->orderBy('cn.credit_note_date', 'DESC')->orderBy('cn.id', 'DESC')->get()->getResultArray();
    }

    public function getSummaryStats(): array
    {
        $row = $this->db->table('amazon_credit_notes')
            ->select("
                COUNT(*) as total_notes,
                SUM(CASE WHEN status IN ('Issued', 'Refunded') THEN 1 ELSE 0 END) as active_notes,
                SUM(CASE WHEN return_type = 'Customer Return' THEN 1 ELSE 0 END) as customer_returns,
                SUM(CASE WHEN return_type = 'RTO' THEN 1 ELSE 0 END) as rto_count,
                COALESCE(SUM(CASE WHEN status != 'Cancelled' THEN refund_amount ELSE 0 END), 0) as total_refund_amount
            ")
            ->get()
            ->getRowArray();

        return $row ?: [
            'total_notes'         => 0,
            'active_notes'        => 0,
            'customer_returns'    => 0,
            'rto_count'           => 0,
            'total_refund_amount' => 0,
        ];
    }

    public function findWithItems(int $id): ?array
    {
        $note = $this->find($id);
        if (!$note) {
            return null;
        }

        $note['items'] = $this->db->table('amazon_credit_note_items')
            ->where('credit_note_id', $id)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        return $note;
    }
}
