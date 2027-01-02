<?php

namespace App\Controllers;

use App\Controllers\BaseController;

class Home extends BaseController
{
    public function index()
    {
        $customerModel = new \App\Models\CustomerModel();
        $productModel = new \App\Models\ProductModel();
        $invoiceModel = new \App\Models\InvoiceModel();
        $billModel = new \App\Models\BillModel();
        $userModel = new \App\Models\UserModel();
        $employeeModel = new \App\Models\EmployeeModel();
        $quotationModel = new \App\Models\QuotationModel();
        $salesOrderModel = new \App\Models\SalesOrderModel();
        $returnModel = new \App\Models\SalesReturnModel();
        $weaverModel = new \App\Models\WeaverModel();
        $productionYarnModel = new \App\Models\ProductionYarnModel();
        $yarnPurchaseModel = new \App\Models\YarnPurchaseModel();
        $yarnWeavingDcModel = new \App\Models\YarnWeavingDcModel();
        $db = \Config\Database::connect();

        // 1. Basic Counts & Summary
        $data['totalCustomers'] = $customerModel->countAllResults();
        $data['totalProducts'] = $productModel->countAllResults();
        $data['userCount'] = $userModel->countAllResults();
        $data['employeeCount'] = $employeeModel->where('status', 'active')->countAllResults();

        // 2. Pending Purchase Orders
        $data['pendingPurchaseOrders'] = 0;
        try {
            if ($db->tableExists('purchase_orders')) {
                $data['pendingPurchaseOrders'] = $db->table('purchase_orders')
                    ->whereIn('status', ['Draft', 'Issued', 'Approved', 'Partially Received'])
                    ->countAllResults();
            }
        } catch (\Exception $e) {}

        // 3. Monthly Net GST To Pay (Current Month & Last Month: Invoices - Sales Returns - (Bills - Purchase Returns))
        $currentMonth = (int) date('n');
        $currentYear  = (int) date('Y');
        $fyStartYear  = ($currentMonth < 4) ? $currentYear - 1 : $currentYear;
        $fyEndYear    = $fyStartYear + 1;
        $fyStartDate  = "{$fyStartYear}-04-01";
        $fyEndDate    = "{$fyEndYear}-03-31";

        $curMonthDay     = date('Y-m');
        $lastMonthDay    = date('Y-m', strtotime('first day of last month'));
        $twoMonthsAgoDay = date('Y-m', strtotime('first day of -2 months'));

        $data['currentMonthLabel'] = date('M Y');
        $data['lastMonthLabel']    = date('M Y', strtotime('first day of last month'));

        $twoMonthsAgoGst           = $this->getMonthlyGstSummary($db, $twoMonthsAgoDay);
        $twoMonthsAgoCredit        = max(0.0, -(float) ($twoMonthsAgoGst['to_pay'] ?? 0));

        $data['lastMonthGst']      = $this->getMonthlyGstSummary($db, $lastMonthDay);
        $data['lastMonthGst']['prev_credit'] = $twoMonthsAgoCredit;
        $data['lastMonthGst']['to_pay']      = (float) $data['lastMonthGst']['to_pay'] - $twoMonthsAgoCredit;

        $lastMonthCredit           = max(0.0, -(float) ($data['lastMonthGst']['to_pay'] ?? 0));
        $data['currentMonthGst']   = $this->getMonthlyGstSummary($db, $curMonthDay);
        $data['currentMonthGst']['prev_credit'] = $lastMonthCredit;
        $data['currentMonthGst']['to_pay']      = (float) $data['currentMonthGst']['to_pay'] - $lastMonthCredit;

        // 4. Accounts Receivable & Payable (Matching Zoho Books: Outstanding Invoice & Bill Balances)
        $today = date('Y-m-d');
        $invoiceBalances = $invoiceModel->select("
            COALESCE(SUM(balance), 0) as total,
            COALESCE(SUM(CASE WHEN due_date >= '$today' THEN balance ELSE 0 END), 0) as current,
            COALESCE(SUM(CASE WHEN due_date < '$today' THEN balance ELSE 0 END), 0) as overdue
        ")->whereNotIn('status', ['Void', 'Draft'])->where('balance >', 0)->first();

        $billBalances = $billModel->select("
            COALESCE(SUM(balance), 0) as total,
            COALESCE(SUM(CASE WHEN due_date >= '$today' THEN balance ELSE 0 END), 0) as current,
            COALESCE(SUM(CASE WHEN due_date < '$today' THEN balance ELSE 0 END), 0) as overdue
        ")->whereNotIn('status', ['Void', 'Draft'])->where('balance >', 0)->first();

        $data['accountsReceivable'] = (float) ($invoiceBalances['total'] ?? 0);
        $data['receivableCurrent']  = (float) ($invoiceBalances['current'] ?? 0);
        $data['receivableOverdue']  = (float) ($invoiceBalances['overdue'] ?? 0);

        $data['accountsPayable']    = (float) ($billBalances['total'] ?? 0);
        $data['payableCurrent']     = (float) ($billBalances['current'] ?? 0);
        $data['payableOverdue']     = (float) ($billBalances['overdue'] ?? 0);

        // 5. Sales Funnel & Operational Metrics
        $data['pendingQuotations'] = $quotationModel->whereIn('status', ['Sent', 'Accepted', 'Samples Sent to Customer'])->countAllResults();
        $data['activeSalesOrders'] = $salesOrderModel->whereIn('status', ['Pending', 'Processing'])->countAllResults();
        
        $data['pendingSuspense'] = 0;
        try {
            if ($db->tableExists('purchase_suspenses')) {
                $data['pendingSuspense'] = $db->table('purchase_suspenses')
                    ->whereIn('status', ['Waiting for Data', 'Partially Resolved'])
                    ->countAllResults();
            }
        } catch (\Exception $e) {}

        // 5a. Tracking Summary (Parcel, Doc, Custom, Bill Transport, Bill Copy, Invoice Transport)
        $trackingSummary = [
            'parcel'            => ['waiting' => 0, 'in_transit' => 0, 'total' => 0],
            'doc'               => ['waiting' => 0, 'in_transit' => 0, 'total' => 0],
            'custom'            => ['waiting' => 0, 'in_transit' => 0, 'total' => 0],
            'bill_transport'    => ['no_cost' => 0, 'no_lr' => 0, 'total' => 0],
            'bill_copy'         => ['total' => 0],
            'invoice_transport' => ['no_type' => 0, 'no_cost' => 0, 'total' => 0],
        ];
        try {
            // Parcel Tracking: Invoices (non-void, non-HAND in Person) + Quotations (Samples Sent to Customer)
            if ($db->tableExists('invoices')) {
                $invParcelWait = (int) $db->table('invoices')
                    ->where('status !=', 'Void')
                    ->groupStart()
                        ->where('transport_name !=', 'HAND in Person')
                        ->orWhere('transport_name IS NULL', null, false)
                    ->groupEnd()
                    ->groupStart()
                        ->where('delivery_status', 'Pending')
                        ->orWhere('delivery_status IS NULL', null, false)
                        ->orWhere('delivery_status', '')
                    ->groupEnd()
                    ->countAllResults();

                $invParcelTransit = (int) $db->table('invoices')
                    ->where('status !=', 'Void')
                    ->groupStart()
                        ->where('transport_name !=', 'HAND in Person')
                        ->orWhere('transport_name IS NULL', null, false)
                    ->groupEnd()
                    ->whereIn('delivery_status', ['Booked', 'In Transit'])
                    ->countAllResults();

                $trackingSummary['parcel']['waiting']    += $invParcelWait;
                $trackingSummary['parcel']['in_transit'] += $invParcelTransit;

                // Doc Tracking: Invoices with doc tracking pending or dispatched
                $docWait = (int) $db->table('invoices')
                    ->where('status !=', 'Void')
                    ->groupStart()
                        ->where('doc_tracking_number IS NOT NULL', null, false)
                        ->where('doc_tracking_number !=', '')
                        ->orWhere('doc_courier_name IS NOT NULL', null, false)
                        ->where('doc_courier_name !=', '')
                    ->groupEnd()
                    ->groupStart()
                        ->where('doc_status', 'Pending')
                        ->orWhere('doc_status IS NULL', null, false)
                        ->orWhere('doc_status', '')
                    ->groupEnd()
                    ->countAllResults();

                $docTransit = (int) $db->table('invoices')
                    ->where('status !=', 'Void')
                    ->where('doc_status', 'Dispatched')
                    ->countAllResults();

                $trackingSummary['doc']['waiting']    = $docWait;
                $trackingSummary['doc']['in_transit'] = $docTransit;
                $trackingSummary['doc']['total']      = $docWait + $docTransit;
            }

            if ($db->tableExists('quotations') && $db->fieldExists('delivery_status', 'quotations')) {
                $qParcelWait = (int) $db->table('quotations')
                    ->where('status', 'Samples Sent to Customer')
                    ->groupStart()
                        ->where('transport_name !=', 'HAND in Person')
                        ->orWhere('transport_name IS NULL', null, false)
                    ->groupEnd()
                    ->groupStart()
                        ->where('delivery_status', 'Pending')
                        ->orWhere('delivery_status IS NULL', null, false)
                        ->orWhere('delivery_status', '')
                    ->groupEnd()
                    ->countAllResults();

                $qParcelTransit = (int) $db->table('quotations')
                    ->where('status', 'Samples Sent to Customer')
                    ->groupStart()
                        ->where('transport_name !=', 'HAND in Person')
                        ->orWhere('transport_name IS NULL', null, false)
                    ->groupEnd()
                    ->whereIn('delivery_status', ['Booked', 'In Transit'])
                    ->countAllResults();

                $trackingSummary['parcel']['waiting']    += $qParcelWait;
                $trackingSummary['parcel']['in_transit'] += $qParcelTransit;
            }
            $trackingSummary['parcel']['total'] = $trackingSummary['parcel']['waiting'] + $trackingSummary['parcel']['in_transit'];

            // Custom Tracking
            if ($db->tableExists('custom_trackings')) {
                $custWait = (int) $db->table('custom_trackings')
                    ->groupStart()
                        ->where('status', 'Pending')
                        ->orWhere('status IS NULL', null, false)
                        ->orWhere('status', '')
                    ->groupEnd()
                    ->countAllResults();

                $custTransit = (int) $db->table('custom_trackings')
                    ->whereIn('status', ['Dispatched', 'In Transit', 'Out for Delivery'])
                    ->countAllResults();

                $trackingSummary['custom']['waiting']    = $custWait;
                $trackingSummary['custom']['in_transit'] = $custTransit;
                $trackingSummary['custom']['total']      = $custWait + $custTransit;
            }

            // Bills waiting for Transport details update
            $pendingBillTr = $billModel->getPendingTransportNotifications(200);
            $btNoCost = 0;
            $btNoLr   = 0;
            foreach ($pendingBillTr as $btr) {
                $isVendorPaid = (($btr['transport_paid_type'] ?? '') === 'Paid (Vendor Paid)');
                if (!$isVendorPaid && (float) ($btr['transport_cost'] ?? 0) <= 0) {
                    $btNoCost++;
                }
                if (empty($btr['transport_lr_image'])) {
                    $btNoLr++;
                }
            }
            $trackingSummary['bill_transport'] = [
                'no_cost' => $btNoCost,
                'no_lr'   => $btNoLr,
                'total'   => count($pendingBillTr),
            ];

            // Bills waiting for Bill Copy upload (last 30 days)
            $pendingBillCopies = $billModel->getPendingCopyNotifications(30, 200);
            $trackingSummary['bill_copy'] = [
                'total' => count($pendingBillCopies),
            ];

            // Invoices waiting for Transport details update (last 30 days)
            $pendingInvTr = $invoiceModel->getPendingTransportNotifications(30, 200);
            $itNoType = 0;
            $itNoCost = 0;
            foreach ($pendingInvTr as $itr) {
                if (empty($itr['transport_type'])) {
                    $itNoType++;
                }
                if ((float) ($itr['transport_cost'] ?? 0) <= 0) {
                    $itNoCost++;
                }
            }
            $trackingSummary['invoice_transport'] = [
                'no_type' => $itNoType,
                'no_cost' => $itNoCost,
                'total'   => count($pendingInvTr),
            ];
        } catch (\Throwable $e) {}
        $data['trackingSummary'] = $trackingSummary;

        // 5b. Production Metrics
        $data['totalWeavers'] = 0;
        $data['totalYarnStock'] = 0;
        $data['yarnPurchasedYTD'] = 0;
        $data['pendingWeavingJobs'] = 0;
        try {
            $data['totalWeavers'] = $weaverModel->where('status', 'active')->countAllResults();
            $yarnStockMovementModel = new \App\Models\YarnStockMovementModel();
            $yarnStockRows = $yarnStockMovementModel->getInventory();
            $totalYarnStockKg = 0.0;
            foreach ($yarnStockRows as $ysRow) {
                $totalYarnStockKg += (float) ($ysRow['quantity_available'] ?? 0);
            }
            $data['totalYarnStock'] = $totalYarnStockKg;
            $data['yarnPurchasedYTD'] = $yarnPurchaseModel->selectSum('total_weight_kg')
                ->where('YEAR(purchase_date)', $currentYear)
                ->get()->getRow()->total_weight_kg ?? 0;
            $data['pendingWeavingJobs'] = $yarnWeavingDcModel->whereIn('status', ['Open', 'Partially Received'])->countAllResults();
        } catch (\Exception $e) {}

        // 6. Financial Year Trend Data (Apr to Mar - 12 Months)
        $currentMonth = (int) date('n');
        $currentYear = (int) date('Y');
        $fyStartYear = ($currentMonth < 4) ? $currentYear - 1 : $currentYear;
        $fyEndYear = $fyStartYear + 1;

        $months = [];
        $salesTrend = [];
        $purchaseTrend = [];

        for ($i = 0; $i < 12; $i++) {
            $loopTime = mktime(0, 0, 0, 4 + $i, 1, $fyStartYear);
            $monthDay = date('Y-m', $loopTime);
            $months[] = date('M Y', $loopTime);

            // Sales per month (excluding tax)
            $salesTrend[] = $this->getMonthlyNetTotal($invoiceModel, 'invoice_date', $monthDay);

            // Purchases per month (excluding tax)
            $purchaseTrend[] = $this->getMonthlyNetTotal($billModel, 'bill_date', $monthDay);
        }

        $data['chartLabels'] = $months;
        $data['salesTrend'] = $salesTrend;
        $data['purchaseTrend'] = $purchaseTrend;

        // 7. Category Performance (Default: Current Month)
        [$catStart, $catEnd] = $this->resolveCategoryDateRange('current_month');
        $data['categorySales']     = $this->fetchCategorySales($catStart, $catEnd);
        $data['categoryPurchases'] = $this->fetchCategoryPurchases($catStart, $catEnd);
        $data['categoryExpenses']  = $this->fetchCategoryExpenses($catStart, $catEnd);
        $data['catStartDate']      = $catStart;
        $data['catEndDate']        = $catEnd;

        // 8. Top Products (Default: Current Financial Year)
        $data['topProducts'] = $this->fetchTopProducts($fyStartDate, $fyEndDate);

        // 9. Top Customers (Default: Current Financial Year)
        $data['topCustomers'] = $this->fetchTopCustomers($fyStartDate, $fyEndDate);

        // 10. Recent Lists
        $data['recentInvoices'] = $db->table('invoices')
            ->select('invoices.*, customers.name as customer_name')
            ->join('customers', 'customers.id = invoices.customer_id', 'left')
            ->orderBy('invoices.created_at', 'DESC')
            ->limit(5)
            ->get()->getResultArray();

        $data['recentBills'] = $db->table('bills')
            ->select('bills.*, vendors.name as vendor_name')
            ->join('vendors', 'vendors.id = bills.vendor_id', 'left')
            ->orderBy('bills.created_at', 'DESC')
            ->limit(5)
            ->get()->getResultArray();
            
        $data['recentQuotations'] = $db->table('quotations')
            ->select('quotations.*, customers.name as customer_name')
            ->join('customers', 'customers.id = quotations.customer_id', 'left')
            ->orderBy('quotations.created_at', 'DESC')
            ->limit(5)
            ->get()->getResultArray();

        return view('dashboard/index', $data);
    }

    public function lang($locale)
    {
        $session = session();
        $session->remove('lang');
        $session->set('lang', $locale);
        return redirect()->back();
    }

    /**
     * Compute Payable Tax (Invoices - Sales Returns), Receivable Tax (Bills - Purchase Returns), and Net GST To Pay for a YYYY-MM month.
     */
    private function getMonthlyGstSummary($db, string $monthDay): array
    {
        $invoiceTax = (float) ($db->table('invoices')
            ->select('COALESCE(SUM(tax_amount), 0) AS total_tax', false)
            ->where("DATE_FORMAT(invoice_date, '%Y-%m')", $monthDay)
            ->whereNotIn('status', ['Void', 'Draft'])
            ->get()->getRow()->total_tax ?? 0);

        $salesReturnTax = (float) ($db->table('sales_returns')
            ->select('COALESCE(SUM(tax_amount), 0) AS total_tax', false)
            ->where("DATE_FORMAT(return_date, '%Y-%m')", $monthDay)
            ->whereNotIn('status', ['Void', 'Draft'])
            ->get()->getRow()->total_tax ?? 0);

        $billTax = (float) ($db->table('bills')
            ->select('COALESCE(SUM(tax_amount), 0) AS total_tax', false)
            ->where("DATE_FORMAT(bill_date, '%Y-%m')", $monthDay)
            ->whereNotIn('status', ['Void', 'Draft'])
            ->get()->getRow()->total_tax ?? 0);

        $purchaseReturnTax = (float) ($db->table('vendor_credits vc')
            ->select('COALESCE(SUM(CASE WHEN b.total_amount > 0 THEN vc.amount * (b.tax_amount / b.total_amount) ELSE 0 END), 0) AS total_tax', false)
            ->join('bills b', 'b.id = vc.bill_id', 'left')
            ->where("DATE_FORMAT(vc.credit_note_date, '%Y-%m')", $monthDay)
            ->whereNotIn('vc.status', ['Void', 'Draft'])
            ->get()->getRow()->total_tax ?? 0);

        $payable    = max(0.0, $invoiceTax - $salesReturnTax);
        $receivable = max(0.0, $billTax - $purchaseReturnTax);

        return [
            'payable'    => $payable,
            'receivable' => $receivable,
            'to_pay'     => $payable - $receivable,
        ];
    }

    private function getMonthlyNetTotal($model, string $dateColumn, string $monthDay): float
    {
        $row = $model->select('SUM(total_amount - COALESCE(tax_amount, 0)) AS net_total', false)
            ->where("DATE_FORMAT({$dateColumn}, '%Y-%m')", $monthDay)
            ->whereNotIn('status', ['Void', 'Draft'])
            ->get()
            ->getRow();

        return (float) ($row->net_total ?? 0);
    }

    public function getChartData()
    {
        $invoiceModel = new \App\Models\InvoiceModel();
        $billModel = new \App\Models\BillModel();
        $filter = $this->request->getGet('filter') ?? 'current_fy';

        $months = [];
        $salesTrend = [];
        $purchaseTrend = [];
        $datasets = [];

        $currentMonth = (int) date('n');
        $currentYear = (int) date('Y');
        $fyStartYear = ($currentMonth < 4) ? $currentYear - 1 : $currentYear;

        if ($filter === 'compare_last_year') {
            // Compare 12 months of Current FY (Apr-Mar) with Last FY (Apr-Mar)
            $lastFyStartYear = $fyStartYear - 1;
            $monthNames = ['Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec', 'Jan', 'Feb', 'Mar'];

            $curSales = [];
            $curPurchases = [];
            $lastSales = [];
            $lastPurchases = [];

            for ($i = 0; $i < 12; $i++) {
                $curMonthDay = date('Y-m', mktime(0, 0, 0, 4 + $i, 1, $fyStartYear));
                $lastMonthDay = date('Y-m', mktime(0, 0, 0, 4 + $i, 1, $lastFyStartYear));

                $curSales[] = $this->getMonthlyNetTotal($invoiceModel, 'invoice_date', $curMonthDay);
                $curPurchases[] = $this->getMonthlyNetTotal($billModel, 'bill_date', $curMonthDay);
                $lastSales[] = $this->getMonthlyNetTotal($invoiceModel, 'invoice_date', $lastMonthDay);
                $lastPurchases[] = $this->getMonthlyNetTotal($billModel, 'bill_date', $lastMonthDay);
            }

            return $this->response->setJSON([
                'labels' => $monthNames,
                'is_comparison' => true,
                'datasets' => [
                    [
                        'label' => "Revenue (FY {$fyStartYear}-" . substr($fyStartYear + 1, 2) . ")",
                        'data' => $curSales,
                        'backgroundColor' => '#15803d',
                        'borderRadius' => 4,
                        'barPercentage' => 0.85,
                        'categoryPercentage' => 0.75
                    ],
                    [
                        'label' => "Expense (FY {$fyStartYear}-" . substr($fyStartYear + 1, 2) . ")",
                        'data' => $curPurchases,
                        'backgroundColor' => '#c2410c',
                        'borderRadius' => 4,
                        'barPercentage' => 0.85,
                        'categoryPercentage' => 0.75
                    ],
                    [
                        'label' => "Revenue (FY {$lastFyStartYear}-" . substr($lastFyStartYear + 1, 2) . ")",
                        'data' => $lastSales,
                        'backgroundColor' => '#86efac',
                        'borderRadius' => 4,
                        'barPercentage' => 0.85,
                        'categoryPercentage' => 0.75
                    ],
                    [
                        'label' => "Expense (FY {$lastFyStartYear}-" . substr($lastFyStartYear + 1, 2) . ")",
                        'data' => $lastPurchases,
                        'backgroundColor' => '#fdba74',
                        'borderRadius' => 4,
                        'barPercentage' => 0.85,
                        'categoryPercentage' => 0.75
                    ]
                ]
            ]);
        } elseif ($filter === 'last_fy') {
            $targetStartYear = $fyStartYear - 1;
            for ($i = 0; $i < 12; $i++) {
                $loopTime = mktime(0, 0, 0, 4 + $i, 1, $targetStartYear);
                $monthDay = date('Y-m', $loopTime);
                $months[] = date('M Y', $loopTime);

                $salesTrend[] = $this->getMonthlyNetTotal($invoiceModel, 'invoice_date', $monthDay);
                $purchaseTrend[] = $this->getMonthlyNetTotal($billModel, 'bill_date', $monthDay);
            }
        } elseif ($filter === '6m' || $filter === '12m') {
            $numMonths = ($filter === '12m') ? 11 : 5;
            for ($i = $numMonths; $i >= 0; $i--) {
                $monthDay = date('Y-m', strtotime("-$i months"));
                $months[] = date('M Y', strtotime("-$i months"));

                $salesTrend[] = $this->getMonthlyNetTotal($invoiceModel, 'invoice_date', $monthDay);
                $purchaseTrend[] = $this->getMonthlyNetTotal($billModel, 'bill_date', $monthDay);
            }
        } else {
            // Default: 'current_fy' (12 months: Apr to Mar)
            for ($i = 0; $i < 12; $i++) {
                $loopTime = mktime(0, 0, 0, 4 + $i, 1, $fyStartYear);
                $monthDay = date('Y-m', $loopTime);
                $months[] = date('M Y', $loopTime);

                $salesTrend[] = $this->getMonthlyNetTotal($invoiceModel, 'invoice_date', $monthDay);
                $purchaseTrend[] = $this->getMonthlyNetTotal($billModel, 'bill_date', $monthDay);
            }
        }

        return $this->response->setJSON([
            'labels' => $months,
            'is_comparison' => false,
            'sales' => $salesTrend,
            'purchases' => $purchaseTrend
        ]);
    }

    public function getTopData()
    {
        $filter = $this->request->getGet('filter') ?? 'current_fy';

        $currentMonth = (int) date('n');
        $currentYear  = (int) date('Y');
        $fyStartYear  = ($currentMonth < 4) ? $currentYear - 1 : $currentYear;

        if ($filter === 'compare_both') {
            $curStart  = "{$fyStartYear}-04-01";
            $curEnd    = ($fyStartYear + 1) . "-03-31";
            $lastStart = ($fyStartYear - 1) . "-04-01";
            $lastEnd   = "{$fyStartYear}-03-31";

            $curProducts   = $this->fetchTopProducts($curStart, $curEnd);
            $lastProducts  = $this->fetchTopProducts($lastStart, $lastEnd);
            $curCustomers  = $this->fetchTopCustomers($curStart, $curEnd);
            $lastCustomers = $this->fetchTopCustomers($lastStart, $lastEnd);

            return $this->response->setJSON([
                'is_comparison' => true,
                'current_fy_label' => "FY {$fyStartYear}-" . substr((string) ($fyStartYear + 1), 2),
                'last_fy_label'    => "FY " . ($fyStartYear - 1) . "-" . substr((string) $fyStartYear, 2),
                'current_products' => $curProducts,
                'last_products'    => $lastProducts,
                'current_customers' => $curCustomers,
                'last_customers'   => $lastCustomers
            ]);
        }

        if ($filter === 'last_fy') {
            $startDate = ($fyStartYear - 1) . "-04-01";
            $endDate   = "{$fyStartYear}-03-31";
        } elseif ($filter === '12m') {
            $startDate = date('Y-m-d', strtotime('-12 months'));
            $endDate   = date('Y-m-d');
        } else {
            // Default: current_fy
            $startDate = "{$fyStartYear}-04-01";
            $endDate   = ($fyStartYear + 1) . "-03-31";
        }

        $products  = $this->fetchTopProducts($startDate, $endDate);
        $customers = $this->fetchTopCustomers($startDate, $endDate);

        return $this->response->setJSON([
            'is_comparison' => false,
            'products'      => $products,
            'customers'     => $customers
        ]);
    }

    protected function fetchTopProducts(string $startDate, string $endDate, int $limit = 5): array
    {
        $db = \Config\Database::connect();
        return $db->table('invoice_items')
            ->select('products.id as product_id, products.product_name, SUM(invoice_items.quantity) as total_qty, SUM(invoice_items.amount) as total_revenue')
            ->join('invoices', 'invoices.id = invoice_items.invoice_id')
            ->join('products', 'products.id = invoice_items.product_id')
            ->whereNotIn('invoices.status', ['Void', 'Draft'])
            ->where('invoices.invoice_date >=', $startDate)
            ->where('invoices.invoice_date <=', $endDate)
            ->groupBy('invoice_items.product_id')
            ->orderBy('total_revenue', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();
    }

    protected function fetchTopCustomers(string $startDate, string $endDate, int $limit = 5): array
    {
        $db = \Config\Database::connect();
        return $db->table('invoices')
            ->select('customers.id as customer_id, customers.name, COUNT(invoices.id) as total_orders, SUM(invoices.total_amount) as total_spent')
            ->join('customers', 'customers.id = invoices.customer_id')
            ->whereNotIn('invoices.status', ['Void', 'Draft'])
            ->where('invoices.invoice_date >=', $startDate)
            ->where('invoices.invoice_date <=', $endDate)
            ->groupBy('invoices.customer_id')
            ->orderBy('total_spent', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();
    }

    /**
     * AJAX endpoint for Revenue by Category and Purchase by Category doughnut charts.
     */
    public function categoryChartData()
    {
        $type   = (string) ($this->request->getGet('type') ?: 'revenue');
        $period = (string) ($this->request->getGet('period') ?: 'current_month');

        [$startDate, $endDate] = $this->resolveCategoryDateRange($period);
        $rows = match ($type) {
            'purchase' => $this->fetchCategoryPurchases($startDate, $endDate),
            'expense'  => $this->fetchCategoryExpenses($startDate, $endDate),
            default    => $this->fetchCategorySales($startDate, $endDate),
        };

        return $this->response->setJSON([
            'labels'     => array_column($rows, 'label'),
            'values'     => array_map('floatval', array_column($rows, 'value')),
            'start_date' => $startDate,
            'end_date'   => $endDate,
        ]);
    }

    private function resolveCategoryDateRange(string $period): array
    {
        $curMonth = (int) date('n');
        $curYear  = (int) date('Y');
        $fyStartYear = ($curMonth < 4) ? $curYear - 1 : $curYear;

        return match ($period) {
            'last_month' => [
                date('Y-m-01', strtotime('first day of last month')),
                date('Y-m-t', strtotime('last day of last month')),
            ],
            'current_fy' => [
                sprintf('%04d-04-01', $fyStartYear),
                sprintf('%04d-03-31', $fyStartYear + 1),
            ],
            'last_fy' => [
                sprintf('%04d-04-01', $fyStartYear - 1),
                sprintf('%04d-03-31', $fyStartYear),
            ],
            default => [
                date('Y-m-01'),
                date('Y-m-t'),
            ],
        };
    }

    private function fetchCategorySales(string $startDate, string $endDate): array
    {
        $db = \Config\Database::connect();
        return $db->table('invoice_items')
            ->select('COALESCE(parent_pc.category_name, pc.category_name) as label, SUM(invoice_items.amount) as value', false)
            ->join('invoices', 'invoices.id = invoice_items.invoice_id', 'inner')
            ->join('products', 'products.id = invoice_items.product_id', 'inner')
            ->join('product_categories pc', 'pc.id = products.category_id', 'inner')
            ->join('product_categories parent_pc', 'parent_pc.id = pc.parent_id', 'left')
            ->whereNotIn('invoices.status', ['Void', 'Draft'])
            ->where('invoices.invoice_date >=', $startDate)
            ->where('invoices.invoice_date <=', $endDate)
            ->groupBy('label')
            ->orderBy('value', 'DESC')
            ->limit(6)
            ->get()->getResultArray();
    }

    private function fetchCategoryPurchases(string $startDate, string $endDate): array
    {
        $db = \Config\Database::connect();
        return $db->table('bill_items')
            ->select("COALESCE(expense_categories.category_name, 'Uncategorized') as label, SUM(bill_items.amount) as value", false)
            ->join('bills', 'bills.id = bill_items.bill_id', 'inner')
            ->join('expense_categories', 'expense_categories.id = bill_items.expense_category_id', 'left')
            ->where('bills.status !=', 'Void')
            ->where('bills.bill_date >=', $startDate)
            ->where('bills.bill_date <=', $endDate)
            ->groupBy('bill_items.expense_category_id')
            ->orderBy('value', 'DESC')
            ->limit(6)
            ->get()->getResultArray();
    }

    private function fetchCategoryExpenses(string $startDate, string $endDate): array
    {
        $db = \Config\Database::connect();
        if (!$db->tableExists('expenses')) {
            return [];
        }
        return $db->table('expenses')
            ->select("COALESCE(expense_categories.category_name, expenses.category, 'Uncategorized') as label, SUM(expenses.amount) as value", false)
            ->join('expense_categories', 'expense_categories.id = expenses.category_id', 'left')
            ->where('expenses.expense_date >=', $startDate)
            ->where('expenses.expense_date <=', $endDate)
            ->groupBy('label')
            ->orderBy('value', 'DESC')
            ->limit(8)
            ->get()->getResultArray();
    }
}
