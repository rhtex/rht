<?php

namespace App\Controllers;

use App\Models\GstFilingModel;

/**
 * GST Filings tracker (Reports -> GST Filings).
 * Stores the actual filed GST figures (GSTR-1 / GSTR-3B / annual returns), approximate figures
 * before filing, payment details, and compares them against what the ERP computes.
 */
class GstFilingController extends BaseController
{
    protected GstFilingModel $model;

    public function __construct()
    {
        $this->model = new GstFilingModel();
    }

    // ---------------------------------------------------------------- helpers

    /** '2026-04' -> '2026-27' */
    private static function fyOfPeriod(string $ym): string
    {
        [$y, $m] = array_map('intval', explode('-', $ym));
        $start = $m >= 4 ? $y : $y - 1;
        return sprintf('%04d-%02d', $start, ($start + 1) % 100);
    }

    private static function currentFy(): string
    {
        return self::fyOfPeriod(date('Y-m'));
    }

    /** '2026-27' -> [2026-04-01, 2027-03-31] */
    private static function fyRange(string $fy): array
    {
        $start = (int) substr($fy, 0, 4);
        return [sprintf('%04d-04-01', $start), sprintf('%04d-03-31', $start + 1)];
    }

    private static function fyList(): array
    {
        $cur  = (int) substr(self::currentFy(), 0, 4);
        $list = [];
        for ($y = $cur + 1; $y >= $cur - 6; $y--) {
            $list[] = sprintf('%04d-%02d', $y, ($y + 1) % 100);
        }
        return $list;
    }

    /**
     * Figures computed from ERP documents for a date range.
     */
    private function erpFigures(string $from, string $to, float $recordedReversal = 0.0): array
    {
        $db = \Config\Database::connect();

        $inv = $db->table('invoices')
            ->select('COALESCE(SUM(subtotal - discount_amount),0) taxable, COALESCE(SUM(igst_amount),0) igst, COALESCE(SUM(cgst_amount),0) cgst, COALESCE(SUM(sgst_amount),0) sgst', false)
            ->where('status !=', 'Void')
            ->where('invoice_date >=', $from)->where('invoice_date <=', $to)
            ->get()->getRowArray();

        $ret = $db->table('sales_returns')
            ->select('COALESCE(SUM(CASE WHEN is_inter_state = 1 THEN tax_amount ELSE 0 END),0) igst, COALESCE(SUM(CASE WHEN is_inter_state = 1 THEN 0 ELSE tax_amount END),0) intra, COALESCE(SUM(subtotal),0) taxable', false)
            ->where('return_date >=', $from)->where('return_date <=', $to)
            ->get()->getRowArray();

        $bill = $db->table('bills b')
            ->select('COALESCE(SUM(b.igst_amount),0) igst, COALESCE(SUM(b.cgst_amount),0) cgst, COALESCE(SUM(b.sgst_amount),0) sgst', false)
            ->join('vendors v', 'v.id = b.vendor_id', 'left')
            ->where('b.status !=', 'Void')
            ->where("v.gstin IS NOT NULL AND v.gstin != ''", null, false)
            ->where('b.bill_date >=', $from)->where('b.bill_date <=', $to)
            ->get()->getRowArray();

        // Purchase returns (debit notes) on registered vendors reduce ITC
        $dn = $db->table('vendor_credits vc')
            ->select('COALESCE(SUM(vc.igst_amount),0) igst, COALESCE(SUM(vc.cgst_amount),0) cgst, COALESCE(SUM(vc.sgst_amount),0) sgst', false)
            ->join('vendors v', 'v.id = vc.vendor_id', 'left')
            ->where('vc.status !=', 'Void')
            ->where("v.gstin IS NOT NULL AND v.gstin != ''", null, false)
            ->where('vc.credit_note_date >=', $from)->where('vc.credit_note_date <=', $to)
            ->get()->getRowArray();

        // Rule 37: ITC on bills unpaid for more than 180 days (as on period end) must be reversed.
        $limit = date('Y-m-d', strtotime($to . ' -180 days'));
        $r37 = $db->table('bills b')
            ->select('COALESCE(SUM(b.tax_amount * b.balance / NULLIF(b.total_amount,0)),0) exposure', false)
            ->join('vendors v', 'v.id = b.vendor_id', 'left')
            ->where('b.status !=', 'Void')
            ->where('b.balance >', 0)
            ->where("v.gstin IS NOT NULL AND v.gstin != ''", null, false)
            ->where('b.bill_date <=', $limit)
            ->get()->getRowArray();

        $retIntra = (float) ($ret['intra'] ?? 0);
        $igst = (float) $inv['igst'] - (float) $ret['igst'];
        $cgst = (float) $inv['cgst'] - $retIntra / 2;
        $sgst = (float) $inv['sgst'] - $retIntra / 2;

        $itcGross = (float) $bill['igst'] + (float) $bill['cgst'] + (float) $bill['sgst'];
        $dnTotal  = (float) $dn['igst'] + (float) $dn['cgst'] + (float) $dn['sgst'];

        // ITC per head, net of debit notes
        $itcIgst = (float) $bill['igst'] - (float) $dn['igst'];
        $itcCgst = (float) $bill['cgst'] - (float) $dn['cgst'];
        $itcSgst = (float) $bill['sgst'] - (float) $dn['sgst'];

        $outputTax = $igst + $cgst + $sgst;
        // Net ITC = bills ITC - debit-note ITC - ITC reversals recorded on the filing
        $itcTotal  = $itcIgst + $itcCgst + $itcSgst - $recordedReversal;

        // Bought Notes (GSTR-3B Table 5: Exempt / Nil-rated / Non-GST Inward Supplies)
        $bnInward = 0.0;
        $bnCount  = 0;
        if ($db->tableExists('bought_notes')) {
            $bn = $db->table('bought_notes')
                ->select('COALESCE(SUM(amount),0) total_amount, COUNT(*) cnt', false)
                ->where('entry_date >=', $from)->where('entry_date <=', $to)
                ->get()->getRowArray();
            $bnInward = (float) ($bn['total_amount'] ?? 0);
            $bnCount  = (int) ($bn['cnt'] ?? 0);
        }

        $r2 = static fn($n) => round((float) $n, 2);
        return [
            'taxable'      => $r2((float) $inv['taxable'] - (float) $ret['taxable']),
            'igst'         => $r2($igst), 'cgst' => $r2($cgst), 'sgst' => $r2($sgst),
            'output_tax'   => $r2($outputTax),
            'itc_igst'     => $r2($itcIgst), 'itc_cgst' => $r2($itcCgst), 'itc_sgst' => $r2($itcSgst),
            'itc_gross'    => $r2($itcGross),
            'debit_note_itc' => $r2($dnTotal),
            'itc_reversed' => $r2($recordedReversal),
            'rule37_exposure' => $r2((float) ($r37['exposure'] ?? 0)),
            'itc_total'    => $r2($itcTotal),
            'net_payable'  => $r2($outputTax - $itcTotal),
            'bought_notes_inward' => $r2($bnInward),
            'bought_notes_count'  => $bnCount,
        ];
    }

    private function periodRange(array $row): array
    {
        if (!empty($row['tax_period'])) {
            $from = $row['tax_period'] . '-01';
            return [$from, date('Y-m-t', strtotime($from))];
        }
        return self::fyRange((string) $row['financial_year']);
    }

    // ---------------------------------------------------------------- pages

    public function index()
    {
        $fy     = (string) ($this->request->getGet('fy') ?: self::currentFy());
        $type   = (string) ($this->request->getGet('type') ?? '');
        $status = (string) ($this->request->getGet('status') ?? '');

        $b = $this->model->where('financial_year', $fy);
        if ($type !== '') {
            $b->where('return_type', $type);
        }
        if ($status !== '') {
            $b->where('status', $status);
        }
        $rows = $b->orderBy('tax_period', 'DESC')->orderBy('return_type', 'ASC')->findAll();

        $today = date('Y-m-d');
        $k = [
            'count' => 0, 'output' => 0.0, 'itc' => 0.0, 'cash' => 0.0, 'extra' => 0.0,
            'pending' => 0, 'overdue' => 0, 'est_net' => 0.0, 'filed_net' => 0.0,
            'erp_net' => 0.0, 'erp_compared_filed_net' => 0.0,
        ];
        foreach ($rows as &$r) {
            $r['_output']  = GstFilingModel::outputTax($r);
            $r['_itc']     = GstFilingModel::netItc($r);
            $r['_net']     = GstFilingModel::netPayable($r);
            $r['_cash']    = GstFilingModel::cashPaid($r);
            $r['_extra']   = GstFilingModel::extraCharges($r);
            $isFiled       = in_array($r['status'], ['Filed', 'Late Filed', 'Nil Return'], true);
            $r['_filed']   = $isFiled;
            $r['_overdue'] = !$isFiled && !empty($r['due_date']) && $r['due_date'] < $today;

            // ERP comparison only meaningful for the summary return of a period
            $r['_erp'] = null;
            if (in_array($r['return_type'], ['GSTR-3B', 'GSTR-1', 'GSTR-9'], true)) {
                [$f, $t] = $this->periodRange($r);
                $r['_erp'] = $this->erpFigures($f, $t, (float) $r['itc_reversed']);
            }

            $k['count']++;
            if ($isFiled) {
                if ($r['return_type'] === 'GSTR-3B') {
                    $k['output']    += $r['_output'];
                    $k['itc']       += $r['_itc'];
                    $k['cash']      += $r['_cash'];
                    $k['filed_net'] += $r['_net'];
                    if ($r['_erp']) {
                        $k['erp_net']               += $r['_erp']['net_payable'];
                        $k['erp_compared_filed_net'] += $r['_net'];
                    }
                }
                $k['extra'] += $r['_extra'];
            } else {
                $k['pending']++;
                if ($r['return_type'] === 'GSTR-3B') {
                    $k['est_net'] += (float) $r['est_net_payable'];
                }
            }
            if ($r['_overdue']) {
                $k['overdue']++;
            }
        }
        unset($r);

        // Compliance calendar (GSTR-1 + GSTR-3B per month of the FY)
        $all = $this->model->where('financial_year', $fy)->whereIn('return_type', ['GSTR-1', 'GSTR-3B'])->findAll();
        $idx = [];
        foreach ($all as $a) {
            $idx[$a['tax_period']][$a['return_type']] = $a;
        }
        $startYear = (int) substr($fy, 0, 4);
        $months = [];
        for ($i = 0; $i < 12; $i++) {
            $m = 4 + $i;
            $y = $startYear;
            if ($m > 12) {
                $m -= 12;
                $y++;
            }
            $ym = sprintf('%04d-%02d', $y, $m);
            $months[] = ['ym' => $ym, 'label' => date('M Y', strtotime($ym . '-01')), 'GSTR-1' => $idx[$ym]['GSTR-1'] ?? null, 'GSTR-3B' => $idx[$ym]['GSTR-3B'] ?? null];
        }

        return view('gst_filings/index', [
            'title'    => 'GST Filings',
            'rows'     => $rows,
            'kpi'      => $k,
            'months'   => $months,
            'fy'       => $fy,
            'fyList'   => self::fyList(),
            'type'     => $type,
            'status'   => $status,
            'types'    => GstFilingModel::RETURN_TYPES,
            'statuses' => GstFilingModel::STATUSES,
            'today'    => $today,
        ]);
    }

    public function create()
    {
        $prefill = [
            'return_type' => (string) ($this->request->getGet('type') ?: 'GSTR-3B'),
            'tax_period'  => (string) ($this->request->getGet('period') ?: date('Y-m', strtotime('first day of last month'))),
        ];
        $last = $this->model->where('gstin IS NOT NULL')->orderBy('id', 'DESC')->first();
        $defaultGstin = trim((string) get_setting('company_gstin', get_setting('company_print_gstin', '')))
            ?: ($last['gstin'] ?? '');

        return view('gst_filings/form', [
            'title'    => 'New GST Filing',
            'row'      => null,
            'prefill'  => $prefill,
            'lastGstin' => $defaultGstin,
            'types'    => GstFilingModel::RETURN_TYPES,
            'statuses' => GstFilingModel::STATUSES,
            'fyList'   => self::fyList(),
        ]);
    }

    public function edit(int $id)
    {
        $row = $this->model->find($id);
        if (!$row) {
            return redirect()->to(site_url('gst_filings'))->with('error', 'GST filing not found.');
        }

        $defaultGstin = trim((string) get_setting('company_gstin', get_setting('company_print_gstin', '')));

        return view('gst_filings/form', [
            'title'    => 'Edit GST Filing',
            'row'      => $row,
            'prefill'  => [],
            'lastGstin' => $row['gstin'] ?: $defaultGstin,
            'types'    => GstFilingModel::RETURN_TYPES,
            'statuses' => GstFilingModel::STATUSES,
            'fyList'   => self::fyList(),
        ]);
    }

    public function save()
    {
        $req = $this->request;
        $id  = (int) $req->getPost('id');

        $type = (string) $req->getPost('return_type');
        if (!array_key_exists($type, GstFilingModel::RETURN_TYPES)) {
            return redirect()->back()->withInput()->with('error', 'Please choose a valid return type.');
        }
        $status = (string) $req->getPost('status');
        if (!in_array($status, GstFilingModel::STATUSES, true)) {
            $status = 'Pending';
        }

        $period = trim((string) $req->getPost('tax_period'));
        if ($period !== '' && !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
            return redirect()->back()->withInput()->with('error', 'Tax period must be in YYYY-MM format.');
        }
        $fy = trim((string) $req->getPost('financial_year'));
        if ($period !== '') {
            $fy = self::fyOfPeriod($period);
        }
        if (!preg_match('/^\d{4}-\d{2}$/', $fy)) {
            return redirect()->back()->withInput()->with('error', 'Please select a tax period or financial year.');
        }

        // Prevent duplicates for the same return + period
        $dup = $this->model->where('return_type', $type)->where('financial_year', $fy);
        $period !== '' ? $dup->where('tax_period', $period) : $dup->where('tax_period IS NULL');
        if ($id > 0) {
            $dup->where('id !=', $id);
        }
        if ($dup->first()) {
            return redirect()->back()->withInput()->with('error', "A {$type} entry already exists for this period.");
        }

        $date = static function ($v) {
            $v = trim((string) $v);
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
        };

        $data = [
            'return_type'    => $type,
            'financial_year' => $fy,
            'tax_period'     => $period !== '' ? $period : null,
            'gstin'          => strtoupper(trim((string) $req->getPost('gstin'))) ?: null,
            'status'         => $status,
            'due_date'       => $date($req->getPost('due_date')),
            'filed_date'     => $date($req->getPost('filed_date')),
            'arn'            => trim((string) $req->getPost('arn')) ?: null,
            'payment_date'   => $date($req->getPost('payment_date')),
            'challan_no'     => trim((string) $req->getPost('challan_no')) ?: null,
            'notes'          => trim((string) $req->getPost('notes')) ?: null,
        ];
        foreach (GstFilingModel::MONEY_FIELDS as $f) {
            $data[$f] = round((float) str_replace(',', '', (string) $req->getPost($f)), 2);
        }

        if (in_array($status, ['Filed', 'Late Filed', 'Nil Return'], true) && empty($data['filed_date'])) {
            $data['filed_date'] = date('Y-m-d');
        }

        if ($id > 0) {
            if (!$this->model->find($id)) {
                return redirect()->to(site_url('gst_filings'))->with('error', 'GST filing not found.');
            }
            $this->model->update($id, $data);
        } else {
            $data['created_by'] = session('user_id') ?: null;
            $this->model->insert($data);
        }

        return redirect()->to(site_url('gst_filings?fy=' . $fy))->with('success', 'GST filing saved.');
    }

    public function delete(int $id)
    {
        $row = $this->model->find($id);
        if (!$row) {
            return redirect()->to(site_url('gst_filings'))->with('error', 'GST filing not found.');
        }
        $this->model->delete($id);
        return redirect()->to(site_url('gst_filings?fy=' . $row['financial_year']))->with('success', 'GST filing deleted.');
    }

    /** JSON: figures computed from the ERP for ?period=YYYY-MM or ?fy=YYYY-YY */
    public function erpFiguresJson()
    {
        $period = (string) $this->request->getGet('period');
        $fy     = (string) $this->request->getGet('fy');

        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
            $from = $period . '-01';
            $to   = date('Y-m-t', strtotime($from));
        } elseif (preg_match('/^\d{4}-\d{2}$/', $fy)) {
            [$from, $to] = self::fyRange($fy);
        } else {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Provide period or fy.']);
        }

        return $this->response->setJSON($this->erpFigures($from, $to, (float) $this->request->getGet('reversed')));
    }
}
