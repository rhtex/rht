<?php

namespace App\Controllers;

use App\Models\BoughtNoteModel;

class BoughtNoteController extends BaseController
{
    protected BoughtNoteModel $model;

    public function __construct()
    {
        $this->model = new BoughtNoteModel();
    }

    private function validPeriod(?string $p): string
    {
        $p = trim((string) $p);
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $p) ? $p : date('Y-m', strtotime('first day of last month'));
    }

    private function supplierSuggestions(): array
    {
        $db = \Config\Database::connect();
        $bnNames = array_column(
            $db->table('bought_notes')->select('DISTINCT supplier_name AS name', false)->orderBy('supplier_name', 'ASC')->get()->getResultArray(),
            'name'
        );
        $names = array_unique(array_filter(array_map('trim', $bnNames)));
        sort($names, SORT_NATURAL | SORT_FLAG_CASE);
        return array_values($names);
    }

    /**
     * Dashboard (KPIs, Monthly & Top Suppliers charts, Recent entries)
     */
    public function index()
    {
        $db = \Config\Database::connect();

        $m = (int) date('n');
        $y = (int) date('Y');
        $curFyStart = $m >= 4 ? $y : $y - 1;
        $currentFy  = sprintf('%04d-%02d', $curFyStart, ($curFyStart + 1) % 100);
        $lastFy     = sprintf('%04d-%02d', $curFyStart - 1, $curFyStart % 100);

        $fyList = [];
        for ($yr = $curFyStart; $yr >= $curFyStart - 5; $yr--) {
            $fyList[] = sprintf('%04d-%02d', $yr, ($yr + 1) % 100);
        }

        $fy = trim((string) ($this->request->getGet('fy') ?: $currentFy));
        $from = null;
        $to   = null;
        $fyLabel = 'All Periods';

        if ($fy !== 'all') {
            if (!preg_match('/^\d{4}-\d{2}$/', $fy)) {
                $fy = $currentFy;
            }
            $startY  = (int) substr($fy, 0, 4);
            $from    = sprintf('%04d-04-01', $startY);
            $to      = sprintf('%04d-03-31', $startY + 1);
            $fyLabel = 'FY ' . $fy;
        }

        $applyRange = static function ($builder) use ($from, $to) {
            if ($from !== null && $to !== null) {
                $builder->where('entry_date >=', $from)->where('entry_date <=', $to);
            }
            return $builder;
        };

        $totals = $applyRange($db->table('bought_notes'))
            ->select('COALESCE(SUM(amount),0) AS total_amount, COALESCE(SUM(qty),0) AS total_qty, COUNT(*) AS total_bills, COUNT(DISTINCT supplier_name) AS total_suppliers', false)
            ->get()
            ->getRowArray();

        $monthly = $applyRange($db->table('bought_notes'))
            ->select('period, COALESCE(SUM(amount),0) AS amount, COALESCE(SUM(qty),0) AS qty, COUNT(*) AS count', false)
            ->groupBy('period')
            ->orderBy('period', 'ASC')
            ->get()
            ->getResultArray();

        $topSuppliers = $applyRange($db->table('bought_notes'))
            ->select('supplier_name AS name, COALESCE(SUM(amount),0) AS amount, COALESCE(SUM(qty),0) AS qty, COUNT(*) AS count', false)
            ->groupBy('supplier_name')
            ->orderBy('amount', 'DESC')
            ->limit(10)
            ->get()
            ->getResultArray();

        $recentBuilder = $db->table('bought_notes');
        $applyRange($recentBuilder);
        $recent = $recentBuilder
            ->orderBy('entry_date', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit(10)
            ->get()
            ->getResultArray();

        $monthlyBySupplier = $applyRange($db->table('bought_notes'))
            ->select('period, supplier_name, COUNT(*) AS count', false)
            ->groupBy('period, supplier_name')
            ->orderBy('period', 'ASC')
            ->get()
            ->getResultArray();

        $fyMonths = [];
        if ($fy !== 'all') {
            $startY = (int) substr($fy, 0, 4);
            for ($i = 0; $i < 12; $i++) {
                $mo = 4 + $i;
                $yr = $startY;
                if ($mo > 12) {
                    $mo -= 12;
                    $yr++;
                }
                $fyMonths[] = sprintf('%04d-%02d', $yr, $mo);
            }
        }

        $allMonthlyCounts = [];
        $allCountRows = $db->table('bought_notes')
            ->select('period, COUNT(*) AS count', false)
            ->groupBy('period')
            ->orderBy('period', 'ASC')
            ->get()
            ->getResultArray();
        foreach ($allCountRows as $acr) {
            $allMonthlyCounts[$acr['period']] = (int) $acr['count'];
        }

        return view('bought_notes/dashboard', [
            'title'             => 'Bought Note - Dashboard',
            'activeTab'         => 'dashboard',
            'fy'                => $fy,
            'currentFy'         => $currentFy,
            'lastFy'            => $lastFy,
            'fyList'            => $fyList,
            'fyLabel'           => $fyLabel,
            'totals'            => $totals,
            'monthly'           => $monthly,
            'fyMonths'          => $fyMonths,
            'allMonthlyCounts'  => $allMonthlyCounts,
            'monthlyBySupplier' => $monthlyBySupplier,
            'topSuppliers'      => $topSuppliers,
            'recent'            => $recent,
        ]);
    }

    /**
     * Add / Manage monthly register
     */
    public function manage()
    {
        $period = $this->request->getGet('period');
        $month  = $this->request->getGet('month');
        $year   = $this->request->getGet('year');
        if (!$period && $month && $year) {
            $period = sprintf('%04d-%02d', (int) $year, (int) $month);
        }
        $period = $this->validPeriod($period);

        $entries = $this->model
            ->where('period', $period)
            ->orderBy('entry_date', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();

        $totalQty = 0.0;
        $totalAmt = 0.0;
        foreach ($entries as $e) {
            $totalQty += (float) $e['qty'];
            $totalAmt += (float) $e['amount'];
        }

        $db = \Config\Database::connect();
        $maxInvRow = $db->table('bought_notes')
            ->select('MAX(CAST(invoice_no AS UNSIGNED)) AS max_inv', false)
            ->where('period <=', $period)
            ->where("invoice_no REGEXP '^[0-9]+$'", null, false)
            ->get()
            ->getRowArray();
        $nextInvNo = (string) (((int) ($maxInvRow['max_inv'] ?? 0)) + 1);

        return view('bought_notes/manage', [
            'title'       => 'Bought Note - Add / Manage',
            'activeTab'   => 'manage',
            'period'      => $period,
            'entries'     => $entries,
            'totalQty'    => $totalQty,
            'totalAmt'    => $totalAmt,
            'nextInvNo'   => $nextInvNo,
            'suggestions' => $this->supplierSuggestions(),
        ]);
    }

    /**
     * Read-only History view (monthly-wise list filtered by Financial Year)
     */
    public function history()
    {
        $db = \Config\Database::connect();

        $m = (int) date('n');
        $y = (int) date('Y');
        $curFyStart = $m >= 4 ? $y : $y - 1;
        $currentFy  = sprintf('%04d-%02d', $curFyStart, ($curFyStart + 1) % 100);
        $lastFy     = sprintf('%04d-%02d', $curFyStart - 1, $curFyStart % 100);

        $fyList = [];
        for ($yr = $curFyStart; $yr >= $curFyStart - 5; $yr--) {
            $fyList[] = sprintf('%04d-%02d', $yr, ($yr + 1) % 100);
        }

        $fy = trim((string) ($this->request->getGet('fy') ?: $currentFy));
        $from = null;
        $to   = null;
        $fyLabel = 'All Time';
        if ($fy !== 'all') {
            if (!preg_match('/^\d{4}-\d{2}$/', $fy)) {
                $fy = $currentFy;
            }
            $startY  = (int) substr($fy, 0, 4);
            $from    = sprintf('%04d-04-01', $startY);
            $to      = sprintf('%04d-03-31', $startY + 1);
            $fyLabel = 'FY ' . $fy;
        }

        $monthBuilder = $db->table('bought_notes')
            ->select('period, COUNT(*) AS cnt, COALESCE(SUM(qty),0) AS total_qty, COALESCE(SUM(amount),0) AS total_amt', false);
        if ($from !== null && $to !== null) {
            $monthBuilder->where('entry_date >=', $from)->where('entry_date <=', $to);
        }
        $savedMonths = $monthBuilder
            ->groupBy('period')
            ->orderBy('period', 'DESC')
            ->get()
            ->getResultArray();

        $viewPeriod = trim((string) ($this->request->getGet('view') ?? ''));
        if ($viewPeriod !== '' && !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $viewPeriod)) {
            $viewPeriod = '';
        }

        $entries  = [];
        $totalQty = 0.0;
        $totalAmt = 0.0;
        if ($viewPeriod !== '') {
            $entries = $this->model
                ->where('period', $viewPeriod)
                ->orderBy('entry_date', 'ASC')
                ->orderBy('id', 'ASC')
                ->findAll();
            foreach ($entries as $e) {
                $totalQty += (float) $e['qty'];
                $totalAmt += (float) $e['amount'];
            }
        }

        return view('bought_notes/history', [
            'title'       => 'Bought Note - History',
            'activeTab'   => 'history',
            'fy'          => $fy,
            'currentFy'   => $currentFy,
            'lastFy'      => $lastFy,
            'fyList'      => $fyList,
            'fyLabel'     => $fyLabel,
            'savedMonths' => $savedMonths,
            'viewPeriod'  => $viewPeriod,
            'entries'     => $entries,
            'totalQty'    => $totalQty,
            'totalAmt'    => $totalAmt,
        ]);
    }

    /**
     * Suppliers summary and entire bills for a selected supplier in one page
     */
    public function suppliers()
    {
        $db = \Config\Database::connect();

        $supplierSummary = $db->table('bought_notes')
            ->select('supplier_name, COUNT(*) AS bills, COALESCE(SUM(qty),0) AS total_qty, COALESCE(SUM(amount),0) AS total_amt, MIN(entry_date) AS first_date, MAX(entry_date) AS last_date', false)
            ->groupBy('supplier_name')
            ->orderBy('total_amt', 'DESC')
            ->get()
            ->getResultArray();

        $selectedSupplier = trim((string) ($this->request->getGet('supplier') ?? ''));
        $entries          = [];
        $totalQty         = 0.0;
        $totalAmt         = 0.0;

        if ($selectedSupplier !== '') {
            $entries = $this->model
                ->where('supplier_name', $selectedSupplier)
                ->orderBy('entry_date', 'DESC')
                ->orderBy('id', 'DESC')
                ->findAll();

            foreach ($entries as $e) {
                $totalQty += (float) $e['qty'];
                $totalAmt += (float) $e['amount'];
            }
        }

        return view('bought_notes/suppliers', [
            'title'            => 'Bought Note - Suppliers',
            'activeTab'        => 'suppliers',
            'supplierSummary'  => $supplierSummary,
            'selectedSupplier' => $selectedSupplier,
            'entries'          => $entries,
            'totalQty'         => $totalQty,
            'totalAmt'         => $totalAmt,
        ]);
    }

    public function store()
    {
        $req          = $this->request;
        $entryDate    = trim((string) $req->getPost('entry_date'));
        $invoiceNo    = trim((string) $req->getPost('invoice_no'));
        $supplierName = trim((string) $req->getPost('supplier_name'));
        $qty          = (float) $req->getPost('qty');
        $amount       = round((float) $req->getPost('amount'), 2);

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $entryDate)) {
            return redirect()->back()->withInput()->with('error', 'Please enter a valid date.');
        }
        if ($invoiceNo === '' || $supplierName === '') {
            return redirect()->back()->withInput()->with('error', 'Invoice No and Supplier Name are required.');
        }

        $period = substr($entryDate, 0, 7);

        $this->model->insert([
            'period'        => $period,
            'entry_date'    => $entryDate,
            'invoice_no'    => $invoiceNo,
            'supplier_name' => $supplierName,
            'qty'           => $qty,
            'amount'        => $amount,
            'created_by'    => session('user_id') ?: null,
        ]);

        return redirect()->to(site_url('bought_notes/manage?period=' . $period))->with('success', 'Bought Note entry added.');
    }

    public function update(int $id)
    {
        $existing = $this->model->find($id);
        if (!$existing) {
            return redirect()->to(site_url('bought_notes/manage'))->with('error', 'Entry not found.');
        }

        $req          = $this->request;
        $entryDate    = trim((string) $req->getPost('entry_date'));
        $invoiceNo    = trim((string) $req->getPost('invoice_no'));
        $supplierName = trim((string) $req->getPost('supplier_name'));
        $qty          = (float) $req->getPost('qty');
        $amount       = round((float) $req->getPost('amount'), 2);

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $entryDate) || $invoiceNo === '' || $supplierName === '') {
            return redirect()->back()->with('error', 'Valid Date, Invoice No, and Name are required.');
        }

        $period = substr($entryDate, 0, 7);

        $this->model->update($id, [
            'period'        => $period,
            'entry_date'    => $entryDate,
            'invoice_no'    => $invoiceNo,
            'supplier_name' => $supplierName,
            'qty'           => $qty,
            'amount'        => $amount,
        ]);

        return redirect()->to(site_url('bought_notes/manage?period=' . $period))->with('success', 'Entry updated.');
    }

    public function delete(int $id)
    {
        $row = $this->model->find($id);
        if (!$row) {
            return redirect()->to(site_url('bought_notes/manage'))->with('error', 'Entry not found.');
        }
        $this->model->delete($id);
        return redirect()->to(site_url('bought_notes/manage?period=' . $row['period']))->with('success', 'Entry deleted.');
    }

    public function clearPeriod()
    {
        $period = $this->validPeriod($this->request->getPost('period'));
        $this->model->where('period', $period)->delete();
        return redirect()->to(site_url('bought_notes/manage?period=' . $period))->with('success', 'Cleared all entries for ' . date('F Y', strtotime($period . '-01')) . '.');
    }

    public function importCsv()
    {
        $fallbackPeriod = $this->validPeriod($this->request->getPost('period'));
        $file           = $this->request->getFile('csv_file');

        if (!$file || !$file->isValid()) {
            return redirect()->to(site_url('bought_notes/manage?period=' . $fallbackPeriod))->with('error', 'Please choose a valid CSV file.');
        }

        $content = file_get_contents($file->getTempName());
        if ($content === false) {
            return redirect()->to(site_url('bought_notes/manage?period=' . $fallbackPeriod))->with('error', 'Could not read CSV file.');
        }

        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $lines   = preg_split('/\r?\n/', $content);
        $batch   = [];
        $now     = date('Y-m-d H:i:s');
        $userId  = session('user_id') ?: null;
        $lastPeriod = $fallbackPeriod;

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $cols = str_getcsv($line);
            if (count($cols) < 5) {
                continue;
            }

            $date = $inv = $name = $qty = $amt = null;
            if (count($cols) >= 6 && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim((string) ($cols[1] ?? '')))) {
                $date = trim($cols[1]);
                $inv  = trim((string) ($cols[2] ?? ''));
                $name = trim((string) ($cols[3] ?? ''));
                $qty  = $cols[4];
                $amt  = $cols[5];
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', trim((string) ($cols[0] ?? '')))) {
                $date = trim($cols[0]);
                $inv  = trim((string) ($cols[1] ?? ''));
                $name = trim((string) ($cols[2] ?? ''));
                $qty  = $cols[3];
                $amt  = $cols[4];
            } else {
                continue;
            }

            if ($name === '' || strtoupper($name) === 'TOTAL') {
                continue;
            }

            $p = substr($date, 0, 7);
            $lastPeriod = $p;
            $batch[] = [
                'period'        => $p,
                'entry_date'    => $date,
                'invoice_no'    => $inv,
                'supplier_name' => $name,
                'qty'           => (float) $qty,
                'amount'        => round((float) $amt, 2),
                'created_by'    => $userId,
                'created_at'    => $now,
                'updated_at'    => $now,
            ];
        }

        if (empty($batch)) {
            return redirect()->to(site_url('bought_notes/manage?period=' . $fallbackPeriod))->with('error', 'No valid procurement rows found in CSV.');
        }

        $this->model->insertBatch($batch);

        return redirect()->to(site_url('bought_notes/manage?period=' . $lastPeriod))
            ->with('success', 'Imported ' . count($batch) . ' Bought Note entries.');
    }

    public function exportCsv()
    {
        $rawPeriod = (string) $this->request->getGet('period');
        $isAll     = ($rawPeriod === 'all');
        $period    = $isAll ? 'all' : $this->validPeriod($rawPeriod);
        $entries   = $isAll
            ? $this->model->orderBy('entry_date', 'DESC')->orderBy('id', 'DESC')->findAll()
            : $this->model->where('period', $period)->orderBy('entry_date', 'ASC')->orderBy('id', 'ASC')->findAll();
        $label     = $isAll ? 'All Months' : date('F Y', strtotime($period . '-01'));

        $fp = fopen('php://temp', 'r+');
        fputcsv($fp, ['Procurement Bills', $label]);
        fputcsv($fp, []);
        fputcsv($fp, ['S.no', 'Date', 'Inv No', 'Name', 'Qty', 'Amount']);

        $tQty = 0.0;
        $tAmt = 0.0;
        foreach ($entries as $i => $e) {
            $tQty += (float) $e['qty'];
            $tAmt += (float) $e['amount'];
            fputcsv($fp, [
                $i + 1,
                $e['entry_date'],
                $e['invoice_no'],
                $e['supplier_name'],
                rtrim(rtrim(number_format((float) $e['qty'], 3, '.', ''), '0'), '.'),
                number_format((float) $e['amount'], 2, '.', ''),
            ]);
        }

        fputcsv($fp, []);
        fputcsv($fp, ['', '', '', 'TOTAL', rtrim(rtrim(number_format($tQty, 3, '.', ''), '0'), '.'), number_format($tAmt, 2, '.', '')]);
        rewind($fp);
        $csv = stream_get_contents($fp);
        fclose($fp);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="bought-note-' . $period . '.csv"')
            ->setBody($csv);
    }

    public function exportTxt()
    {
        $period  = $this->validPeriod($this->request->getGet('period'));
        $entries = $this->model->where('period', $period)->orderBy('entry_date', 'ASC')->orderBy('id', 'ASC')->findAll();
        $label   = date('F Y', strtotime($period . '-01'));

        $lines   = [];
        $lines[] = "BOUGHT NOTE - {$label}";
        $lines[] = str_repeat('=', 74);
        $lines[] = sprintf("%-5s %-12s %-10s %-26s %8s %12s", 'S.no', 'Date', 'Inv No', 'Name', 'Qty', 'Amount');
        $lines[] = str_repeat('-', 74);

        $tQty = 0.0;
        $tAmt = 0.0;
        foreach ($entries as $i => $e) {
            $tQty += (float) $e['qty'];
            $tAmt += (float) $e['amount'];
            $lines[] = sprintf(
                "%-5d %-12s %-10s %-26s %8s %12s",
                $i + 1,
                date('d-m-Y', strtotime($e['entry_date'])),
                mb_substr((string) $e['invoice_no'], 0, 10),
                mb_substr((string) $e['supplier_name'], 0, 26),
                rtrim(rtrim(number_format((float) $e['qty'], 3, '.', ''), '0'), '.'),
                number_format((float) $e['amount'], 2)
            );
        }

        $lines[] = str_repeat('-', 74);
        $lines[] = sprintf(
            "%-55s %8s %12s",
            'TOTAL',
            rtrim(rtrim(number_format($tQty, 3, '.', ''), '0'), '.'),
            number_format($tAmt, 2)
        );

        return $this->response
            ->setHeader('Content-Type', 'text/plain; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="bought-note-' . $period . '.txt"')
            ->setBody(implode("\r\n", $lines));
    }

    public function printRegister()
    {
        $rawPeriod = (string) $this->request->getGet('period');
        $isAll     = ($rawPeriod === 'all');
        $period    = $isAll ? 'all' : $this->validPeriod($rawPeriod);
        $entries   = $isAll
            ? $this->model->orderBy('entry_date', 'DESC')->orderBy('id', 'DESC')->findAll()
            : $this->model->where('period', $period)->orderBy('entry_date', 'ASC')->orderBy('id', 'ASC')->findAll();

        $tQty = 0.0;
        $tAmt = 0.0;
        foreach ($entries as $e) {
            $tQty += (float) $e['qty'];
            $tAmt += (float) $e['amount'];
        }

        return view('bought_notes/print', [
            'title'    => 'Bought Note - ' . ($isAll ? 'All Months' : date('F Y', strtotime($period . '-01'))),
            'period'   => $period,
            'entries'  => $entries,
            'totalQty' => $tQty,
            'totalAmt' => $tAmt,
        ]);
    }
}
