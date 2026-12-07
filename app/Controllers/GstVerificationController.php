<?php

namespace App\Controllers;

class GstVerificationController extends BaseController
{
    private static bool $schemaChecked = false;

    public function __construct()
    {
        $this->ensureColumnsExist();
    }

    protected function ensureColumnsExist(): void
    {
        if (self::$schemaChecked) {
            return;
        }
        self::$schemaChecked = true;

        $db = db_connect();
        foreach (['bills', 'expenses', 'invoices'] as $table) {
            if (!$db->tableExists($table) || $db->fieldExists('gst_filed_status', $table)) {
                continue;
            }
            $db->query("ALTER TABLE `{$table}`
                ADD COLUMN `gst_filed_status` VARCHAR(20) NOT NULL DEFAULT 'Not Filed',
                ADD COLUMN `gst_filed_period` VARCHAR(30) NULL DEFAULT NULL,
                ADD COLUMN `gst_filed_date` DATE NULL DEFAULT NULL,
                ADD COLUMN `gst_verified_by` INT(11) UNSIGNED NULL DEFAULT NULL,
                ADD COLUMN `gst_verification_notes` TEXT NULL DEFAULT NULL");
        }
    }

    public function index()
    {
        $filters = [
            'doc_type'   => $this->request->getGet('doc_type') ?: 'all',
            'gst_status' => $this->request->getGet('gst_status') ?: 'all',
            'from_date'  => $this->request->getGet('from_date') ?: date('Y-m-01'),
            'to_date'    => $this->request->getGet('to_date') ?: date('Y-m-d'),
            'search'     => trim((string) $this->request->getGet('search')),
        ];

        $rows = $this->fetchGstDocuments($filters);

        $stats = [
            'total_count'     => count($rows),
            'filed_count'     => 0,
            'not_filed_count' => 0,
            'mismatch_count'  => 0,
            'filed_tax'       => 0.0,
            'pending_tax'     => 0.0,
            'input_gst'       => 0.0,
            'output_gst'      => 0.0,
        ];

        foreach ($rows as $r) {
            $tax = (float) $r['tax_amount'];
            $st  = $r['gst_filed_status'] ?: 'Not Filed';
            if ($st === 'Filed') {
                $stats['filed_count']++;
                $stats['filed_tax'] += $tax;
            } elseif ($st === 'Mismatch') {
                $stats['mismatch_count']++;
                $stats['pending_tax'] += $tax;
            } else {
                $stats['not_filed_count']++;
                $stats['pending_tax'] += $tax;
            }

            if ($r['doc_type'] === 'invoice') {
                $stats['output_gst'] += $tax;
            } else {
                $stats['input_gst'] += $tax;
            }
        }

        return view('gst_verification/index', [
            'title'   => 'GST Verification (Filed / Not Filed)',
            'rows'    => $rows,
            'stats'   => $stats,
            'filters' => $filters,
        ]);
    }

    protected function fetchGstDocuments(array $filters): array
    {
        $db      = db_connect();
        $results = [];
        $docType = $filters['doc_type'] ?? 'all';
        $status  = $filters['gst_status'] ?? 'all';
        $search  = $filters['search'] ?? '';
        $from    = $filters['from_date'] ?? '';
        $to      = $filters['to_date'] ?? '';

        // 1. Purchase Bills with GST
        if ($docType === 'all' || $docType === 'bill') {
            $b = $db->table('bills bl')
                ->select("
                    'bill' AS doc_type,
                    bl.id AS doc_id,
                    bl.bill_number AS doc_number,
                    bl.bill_date AS doc_date,
                    v.name AS party_name,
                    v.gstin AS party_gstin,
                    bl.subtotal,
                    bl.cgst_amount,
                    bl.sgst_amount,
                    bl.igst_amount,
                    GREATEST(COALESCE(bl.tax_amount, 0), COALESCE(bl.cgst_amount, 0) + COALESCE(bl.sgst_amount, 0) + COALESCE(bl.igst_amount, 0)) AS tax_amount,
                    bl.total_amount,
                    COALESCE(NULLIF(bl.gst_filed_status, ''), 'Not Filed') AS gst_filed_status,
                    bl.gst_filed_period,
                    bl.gst_filed_date,
                    bl.gst_verification_notes
                ")
                ->join('vendors v', 'v.id = bl.vendor_id', 'left')
                ->groupStart()
                    ->where('bl.tax_amount >', 0)
                    ->orWhere('bl.cgst_amount >', 0)
                    ->orWhere('bl.sgst_amount >', 0)
                    ->orWhere('bl.igst_amount >', 0)
                ->groupEnd();

            if ($from !== '') {
                $b->where('bl.bill_date >=', $from);
            }
            if ($to !== '') {
                $b->where('bl.bill_date <=', $to);
            }
            if ($status !== 'all') {
                if ($status === 'Not Filed') {
                    $b->groupStart()->where('bl.gst_filed_status', 'Not Filed')->orWhere('bl.gst_filed_status IS NULL', null, false)->orWhere('bl.gst_filed_status', '')->groupEnd();
                } else {
                    $b->where('bl.gst_filed_status', $status);
                }
            }
            if ($search !== '') {
                $b->groupStart()
                    ->like('bl.bill_number', $search)
                    ->orLike('v.name', $search)
                    ->orLike('v.gstin', $search)
                    ->groupEnd();
            }

            foreach ($b->get()->getResultArray() as $row) {
                $row['view_url'] = site_url('bills/view/' . $row['doc_id']);
                $results[] = $row;
            }
        }

        // 2. GST Expenses
        if ($docType === 'all' || $docType === 'expense') {
            $e = $db->table('expenses ex')
                ->select("
                    'expense' AS doc_type,
                    ex.id AS doc_id,
                    COALESCE(NULLIF(ex.reference_number, ''), CONCAT('EXP-', ex.id)) AS doc_number,
                    ex.expense_date AS doc_date,
                    COALESCE(v.name, ex.paid_to, ex.category, 'Expense') AS party_name,
                    COALESCE(NULLIF(ex.vendor_gstin, ''), v.gstin) AS party_gstin,
                    ex.subtotal,
                    ex.cgst_amount,
                    ex.sgst_amount,
                    ex.igst_amount,
                    GREATEST(COALESCE(ex.tax_amount, 0), COALESCE(ex.cgst_amount, 0) + COALESCE(ex.sgst_amount, 0) + COALESCE(ex.igst_amount, 0)) AS tax_amount,
                    ex.amount AS total_amount,
                    COALESCE(NULLIF(ex.gst_filed_status, ''), 'Not Filed') AS gst_filed_status,
                    ex.gst_filed_period,
                    ex.gst_filed_date,
                    ex.gst_verification_notes
                ")
                ->join('vendors v', 'v.id = ex.vendor_id', 'left')
                ->groupStart()
                    ->where('ex.is_gst_bill', 1)
                    ->orWhere('ex.tax_amount >', 0)
                    ->orWhere('ex.cgst_amount >', 0)
                    ->orWhere('ex.sgst_amount >', 0)
                    ->orWhere('ex.igst_amount >', 0)
                ->groupEnd();

            if ($from !== '') {
                $e->where('ex.expense_date >=', $from);
            }
            if ($to !== '') {
                $e->where('ex.expense_date <=', $to);
            }
            if ($status !== 'all') {
                if ($status === 'Not Filed') {
                    $e->groupStart()->where('ex.gst_filed_status', 'Not Filed')->orWhere('ex.gst_filed_status IS NULL', null, false)->orWhere('ex.gst_filed_status', '')->groupEnd();
                } else {
                    $e->where('ex.gst_filed_status', $status);
                }
            }
            if ($search !== '') {
                $e->groupStart()
                    ->like('ex.reference_number', $search)
                    ->orLike('ex.paid_to', $search)
                    ->orLike('ex.vendor_gstin', $search)
                    ->orLike('v.name', $search)
                    ->orLike('v.gstin', $search)
                    ->groupEnd();
            }

            foreach ($e->get()->getResultArray() as $row) {
                $row['view_url'] = site_url('expenses/view/' . $row['doc_id']);
                $results[] = $row;
            }
        }

        // 3. Sales Invoices with GST
        if ($docType === 'all' || $docType === 'invoice') {
            $i = $db->table('invoices inv')
                ->select("
                    'invoice' AS doc_type,
                    inv.id AS doc_id,
                    inv.invoice_number AS doc_number,
                    inv.invoice_date AS doc_date,
                    c.name AS party_name,
                    c.gstin AS party_gstin,
                    inv.subtotal,
                    inv.cgst_amount,
                    inv.sgst_amount,
                    inv.igst_amount,
                    GREATEST(COALESCE(inv.tax_amount, 0), COALESCE(inv.cgst_amount, 0) + COALESCE(inv.sgst_amount, 0) + COALESCE(inv.igst_amount, 0)) AS tax_amount,
                    inv.total_amount,
                    COALESCE(NULLIF(inv.gst_filed_status, ''), 'Not Filed') AS gst_filed_status,
                    inv.gst_filed_period,
                    inv.gst_filed_date,
                    inv.gst_verification_notes
                ")
                ->join('customers c', 'c.id = inv.customer_id', 'left')
                ->groupStart()
                    ->where('inv.tax_amount >', 0)
                    ->orWhere('inv.cgst_amount >', 0)
                    ->orWhere('inv.sgst_amount >', 0)
                    ->orWhere('inv.igst_amount >', 0)
                ->groupEnd();

            if ($from !== '') {
                $i->where('inv.invoice_date >=', $from);
            }
            if ($to !== '') {
                $i->where('inv.invoice_date <=', $to);
            }
            if ($status !== 'all') {
                if ($status === 'Not Filed') {
                    $i->groupStart()->where('inv.gst_filed_status', 'Not Filed')->orWhere('inv.gst_filed_status IS NULL', null, false)->orWhere('inv.gst_filed_status', '')->groupEnd();
                } else {
                    $i->where('inv.gst_filed_status', $status);
                }
            }
            if ($search !== '') {
                $i->groupStart()
                    ->like('inv.invoice_number', $search)
                    ->orLike('c.name', $search)
                    ->orLike('c.gstin', $search)
                    ->groupEnd();
            }

            foreach ($i->get()->getResultArray() as $row) {
                $row['view_url'] = site_url('invoices/view/' . $row['doc_id']);
                $results[] = $row;
            }
        }

        usort($results, static function ($a, $b) {
            return strcmp((string) ($b['doc_date'] ?? ''), (string) ($a['doc_date'] ?? ''));
        });

        return $results;
    }

    public function updateStatus()
    {
        $post    = $this->request->getPost();
        $docType = trim((string) ($post['doc_type'] ?? ''));
        $docId   = (int) ($post['doc_id'] ?? 0);
        $status  = trim((string) ($post['gst_filed_status'] ?? 'Not Filed'));
        $period  = trim((string) ($post['gst_filed_period'] ?? '')) ?: null;
        $date    = !empty($post['gst_filed_date']) ? $post['gst_filed_date'] : ($status === 'Filed' ? date('Y-m-d') : null);
        $notes   = trim((string) ($post['gst_verification_notes'] ?? '')) ?: null;

        $tableMap = [
            'bill'    => 'bills',
            'expense' => 'expenses',
            'invoice' => 'invoices',
        ];

        if (!isset($tableMap[$docType]) || $docId <= 0) {
            return redirect()->back()->with('error', 'Invalid document reference.');
        }

        $db = db_connect();
        $db->table($tableMap[$docType])
            ->where('id', $docId)
            ->update([
                'gst_filed_status'       => $status,
                'gst_filed_period'       => $period,
                'gst_filed_date'         => $date,
                'gst_verified_by'        => session('user_id') ?? null,
                'gst_verification_notes' => $notes,
            ]);

        return redirect()->back()->with('success', 'GST verification status updated.');
    }

    public function bulkUpdate()
    {
        $post   = $this->request->getPost();
        $items  = $post['selected_docs'] ?? [];
        $status = trim((string) ($post['bulk_status'] ?? 'Filed'));
        $period = trim((string) ($post['bulk_period'] ?? '')) ?: date('M Y');
        $date   = !empty($post['bulk_date']) ? $post['bulk_date'] : ($status === 'Filed' ? date('Y-m-d') : null);

        if (empty($items) || !is_array($items)) {
            return redirect()->back()->with('error', 'Please select at least one GST bill to update.');
        }

        $tableMap = [
            'bill'    => 'bills',
            'expense' => 'expenses',
            'invoice' => 'invoices',
        ];

        $db    = db_connect();
        $count = 0;

        foreach ($items as $token) {
            if (!str_contains((string) $token, ':')) {
                continue;
            }
            [$type, $id] = explode(':', (string) $token, 2);
            $id = (int) $id;
            if (!isset($tableMap[$type]) || $id <= 0) {
                continue;
            }
            $db->table($tableMap[$type])
                ->where('id', $id)
                ->update([
                    'gst_filed_status' => $status,
                    'gst_filed_period' => $period,
                    'gst_filed_date'   => $date,
                    'gst_verified_by'  => session('user_id') ?? null,
                ]);
            $count++;
        }

        return redirect()->back()->with('success', "Updated GST verification status to '{$status}' for {$count} document(s).");
    }

    public function exportCsv()
    {
        $filters = [
            'doc_type'   => $this->request->getGet('doc_type') ?: 'all',
            'gst_status' => $this->request->getGet('gst_status') ?: 'all',
            'from_date'  => $this->request->getGet('from_date') ?: date('Y-m-01'),
            'to_date'    => $this->request->getGet('to_date') ?: date('Y-m-d'),
            'search'     => trim((string) $this->request->getGet('search')),
        ];

        $rows     = $this->fetchGstDocuments($filters);
        $filename = 'gst_verification_' . $filters['from_date'] . '_to_' . $filters['to_date'] . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['Type', 'Document #', 'Date', 'Party Name', 'GSTIN', 'Subtotal', 'CGST', 'SGST', 'IGST', 'Total Tax', 'Bill Total', 'GST Status', 'Return Period', 'Verified Date', 'Notes']);

        foreach ($rows as $r) {
            fputcsv($out, [
                strtoupper($r['doc_type']),
                $r['doc_number'],
                $r['doc_date'],
                $r['party_name'],
                $r['party_gstin'],
                $r['subtotal'],
                $r['cgst_amount'],
                $r['sgst_amount'],
                $r['igst_amount'],
                $r['tax_amount'],
                $r['total_amount'],
                $r['gst_filed_status'],
                $r['gst_filed_period'],
                $r['gst_filed_date'],
                $r['gst_verification_notes'],
            ]);
        }

        fclose($out);
        exit;
    }
}
