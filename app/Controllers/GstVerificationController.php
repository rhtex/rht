<?php

namespace App\Controllers;

class GstVerificationController extends BaseController
{
    private static bool $schemaChecked = false;

    protected array $tableMap = [
        'invoice'         => 'invoices',
        'bill'            => 'bills',
        'sales_return'    => 'sales_returns',
        'purchase_return' => 'vendor_credits',
        'expense'         => 'expenses',
    ];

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
        foreach (array_values($this->tableMap) as $table) {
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
        $activeTab = (string) ($this->request->getGet('tab') ?: $this->request->getGet('doc_type') ?: 'invoice');
        if (!isset($this->tableMap[$activeTab])) {
            $activeTab = 'invoice';
        }

        $filters = [
            'doc_type'   => $activeTab,
            'gst_status' => $this->request->getGet('gst_status') ?: 'all',
            'from_date'  => $this->request->getGet('from_date') ?: date('Y-m-01'),
            'to_date'    => $this->request->getGet('to_date') ?: date('Y-m-d'),
            'search'     => trim((string) $this->request->getGet('search')),
        ];

        $tabCounts = [];
        foreach (array_keys($this->tableMap) as $typeKey) {
            $f = $filters;
            $f['doc_type'] = $typeKey;
            $tabCounts[$typeKey] = count($this->fetchGstDocuments($f));
        }

        $rows = $this->fetchGstDocuments($filters);

        $stats = [
            'total_count'     => count($rows),
            'filed_count'     => 0,
            'not_filed_count' => 0,
            'mismatch_count'  => 0,
            'filed_tax'       => 0.0,
            'pending_tax'     => 0.0,
            'total_tax'       => 0.0,
        ];

        foreach ($rows as $r) {
            $tax = (float) $r['tax_amount'];
            $stats['total_tax'] += $tax;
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
        }

        return view('gst_verification/index', [
            'title'     => 'GST Verification (Filed / Not Filed)',
            'activeTab' => $activeTab,
            'tabCounts' => $tabCounts,
            'rows'      => $rows,
            'stats'     => $stats,
            'filters'   => $filters,
        ]);
    }

    protected function applyCommonFilters($builder, string $dateCol, string $alias, array $filters, array $searchCols): void
    {
        $from   = $filters['from_date'] ?? '';
        $to     = $filters['to_date'] ?? '';
        $status = $filters['gst_status'] ?? 'all';
        $search = $filters['search'] ?? '';

        if ($from !== '') {
            $builder->where("{$alias}.{$dateCol} >=", $from);
        }
        if ($to !== '') {
            $builder->where("{$alias}.{$dateCol} <=", $to);
        }
        if ($status !== 'all') {
            if ($status === 'Not Filed') {
                $builder->groupStart()
                    ->where("{$alias}.gst_filed_status", 'Not Filed')
                    ->orWhere("{$alias}.gst_filed_status IS NULL", null, false)
                    ->orWhere("{$alias}.gst_filed_status", '')
                    ->groupEnd();
            } else {
                $builder->where("{$alias}.gst_filed_status", $status);
            }
        }
        if ($search !== '' && !empty($searchCols)) {
            $builder->groupStart();
            foreach ($searchCols as $idx => $col) {
                if ($idx === 0) {
                    $builder->like($col, $search);
                } else {
                    $builder->orLike($col, $search);
                }
            }
            $builder->groupEnd();
        }
    }

    protected function fetchGstDocuments(array $filters): array
    {
        $db      = db_connect();
        $docType = $filters['doc_type'] ?? 'invoice';
        $results = [];

        if ($docType === 'invoice') {
            $q = $db->table('invoices inv')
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

            $this->applyCommonFilters($q, 'invoice_date', 'inv', $filters, ['inv.invoice_number', 'c.name', 'c.gstin']);
            foreach ($q->orderBy('inv.invoice_date', 'DESC')->get()->getResultArray() as $row) {
                $row['view_url'] = site_url('invoices/view/' . $row['doc_id']);
                $results[] = $row;
            }
        } elseif ($docType === 'bill') {
            $q = $db->table('bills bl')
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

            $this->applyCommonFilters($q, 'bill_date', 'bl', $filters, ['bl.bill_number', 'v.name', 'v.gstin']);
            foreach ($q->orderBy('bl.bill_date', 'DESC')->get()->getResultArray() as $row) {
                $row['view_url'] = site_url('bills/view/' . $row['doc_id']);
                $results[] = $row;
            }
        } elseif ($docType === 'sales_return') {
            $q = $db->table('sales_returns sr')
                ->select("
                    'sales_return' AS doc_type,
                    sr.id AS doc_id,
                    sr.return_number AS doc_number,
                    sr.return_date AS doc_date,
                    c.name AS party_name,
                    c.gstin AS party_gstin,
                    sr.subtotal,
                    0 AS cgst_amount,
                    0 AS sgst_amount,
                    0 AS igst_amount,
                    COALESCE(sr.tax_amount, 0) AS tax_amount,
                    sr.total_amount,
                    COALESCE(NULLIF(sr.gst_filed_status, ''), 'Not Filed') AS gst_filed_status,
                    sr.gst_filed_period,
                    sr.gst_filed_date,
                    sr.gst_verification_notes
                ")
                ->join('customers c', 'c.id = sr.customer_id', 'left')
                ->where('sr.tax_amount >', 0);

            $this->applyCommonFilters($q, 'return_date', 'sr', $filters, ['sr.return_number', 'sr.customer_debit_note_no', 'c.name', 'c.gstin']);
            foreach ($q->orderBy('sr.return_date', 'DESC')->get()->getResultArray() as $row) {
                $row['view_url'] = site_url('sales_returns/view/' . $row['doc_id']);
                $results[] = $row;
            }
        } elseif ($docType === 'purchase_return') {
            $q = $db->table('vendor_credits vc')
                ->select("
                    'purchase_return' AS doc_type,
                    vc.id AS doc_id,
                    COALESCE(NULLIF(vc.reference_no, ''), CONCAT('PR-', vc.id)) AS doc_number,
                    vc.credit_note_date AS doc_date,
                    v.name AS party_name,
                    v.gstin AS party_gstin,
                    vc.subtotal,
                    vc.cgst_amount,
                    vc.sgst_amount,
                    vc.igst_amount,
                    GREATEST(COALESCE(vc.tax_amount, 0), COALESCE(vc.cgst_amount, 0) + COALESCE(vc.sgst_amount, 0) + COALESCE(vc.igst_amount, 0)) AS tax_amount,
                    vc.amount AS total_amount,
                    COALESCE(NULLIF(vc.gst_filed_status, ''), 'Not Filed') AS gst_filed_status,
                    vc.gst_filed_period,
                    vc.gst_filed_date,
                    vc.gst_verification_notes
                ")
                ->join('vendors v', 'v.id = vc.vendor_id', 'left')
                ->groupStart()
                    ->where('vc.tax_amount >', 0)
                    ->orWhere('vc.cgst_amount >', 0)
                    ->orWhere('vc.sgst_amount >', 0)
                    ->orWhere('vc.igst_amount >', 0)
                ->groupEnd();

            $this->applyCommonFilters($q, 'credit_note_date', 'vc', $filters, ['vc.reference_no', 'v.name', 'v.gstin']);
            foreach ($q->orderBy('vc.credit_note_date', 'DESC')->get()->getResultArray() as $row) {
                $row['view_url'] = site_url('vendor_credits/view/' . $row['doc_id']);
                $results[] = $row;
            }
        } elseif ($docType === 'expense') {
            $q = $db->table('expenses ex')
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

            $this->applyCommonFilters($q, 'expense_date', 'ex', $filters, ['ex.reference_number', 'ex.paid_to', 'ex.vendor_gstin', 'v.name', 'v.gstin']);
            foreach ($q->orderBy('ex.expense_date', 'DESC')->get()->getResultArray() as $row) {
                $row['view_url'] = site_url('expenses/view/' . $row['doc_id']);
                $results[] = $row;
            }
        }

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

        if (!isset($this->tableMap[$docType]) || $docId <= 0) {
            return redirect()->back()->with('error', 'Invalid document reference.');
        }

        $db = db_connect();
        $db->table($this->tableMap[$docType])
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
            return redirect()->back()->with('error', 'Please select at least one GST document to update.');
        }

        $db    = db_connect();
        $count = 0;

        foreach ($items as $token) {
            if (!str_contains((string) $token, ':')) {
                continue;
            }
            [$type, $id] = explode(':', (string) $token, 2);
            $id = (int) $id;
            if (!isset($this->tableMap[$type]) || $id <= 0) {
                continue;
            }
            $db->table($this->tableMap[$type])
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
        $activeTab = (string) ($this->request->getGet('tab') ?: $this->request->getGet('doc_type') ?: 'invoice');
        if (!isset($this->tableMap[$activeTab])) {
            $activeTab = 'invoice';
        }

        $filters = [
            'doc_type'   => $activeTab,
            'gst_status' => $this->request->getGet('gst_status') ?: 'all',
            'from_date'  => $this->request->getGet('from_date') ?: date('Y-m-01'),
            'to_date'    => $this->request->getGet('to_date') ?: date('Y-m-d'),
            'search'     => trim((string) $this->request->getGet('search')),
        ];

        $rows     = $this->fetchGstDocuments($filters);
        $filename = "gst_verification_{$activeTab}_{$filters['from_date']}_to_{$filters['to_date']}.csv";

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['Type', 'Document #', 'Date', 'Party Name', 'GSTIN', 'Subtotal', 'CGST', 'SGST', 'IGST', 'Total Tax', 'Total Amount', 'GST Status', 'Return Period', 'Verified Date', 'Notes']);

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
