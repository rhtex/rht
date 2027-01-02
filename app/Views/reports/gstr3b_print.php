<?php
$df = $filters['date_from'] ?? '';
$dt = $filters['date_to'] ?? '';
$periodLabel = ($df ? date('d M Y', strtotime($df)) : 'Beginning')
    . ' to ' . ($dt ? date('d M Y', strtotime($dt)) : 'Today');
if ($df && $dt && date('Y-m-01', strtotime($df)) === $df && date('Y-m-t', strtotime($df)) === $dt) {
    $forPeriod = 'for the Month of ' . date('F Y', strtotime($df));
} elseif ($df && $dt) {
    $forPeriod = 'from ' . date('d M Y', strtotime($df)) . ' to ' . date('d M Y', strtotime($dt));
} elseif ($df) {
    $forPeriod = 'from ' . date('d M Y', strtotime($df));
} elseif ($dt) {
    $forPeriod = 'up to ' . date('d M Y', strtotime($dt));
} else {
    $forPeriod = '(All Time)';
}
$n      = static fn($v) => number_format((float) $v, 2);
$fmtQty = static fn($q) => rtrim(rtrim(number_format((float) $q, 2, '.', ''), '0'), '.');
$reportHeading = 'GSTR-3B Bought Notes Report ' . $forPeriod;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($reportHeading) ?></title>
    <?= view('layouts/_favicon') ?>
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm 10mm 14mm 10mm;
            @bottom-right {
                content: "Page " counter(page) " of " counter(pages);
                font-family: Helvetica, Arial, sans-serif;
                font-size: 11px;
                font-weight: 600;
                color: #333;
            }
        }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 13px; color: #111; margin: 0; padding: 14px; }
        .head { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 2px solid #222; padding-bottom: 8px; margin-bottom: 10px; }
        .head h1 { font-size: 19px; margin: 0 0 2px; font-weight: 700; }
        .head .company { font-size: 14px; font-weight: 700; }
        .meta { font-size: 12.5px; color: #333; text-align: right; line-height: 1.5; }
        .kpis { display: flex; gap: 8px; margin-bottom: 12px; }
        .kpi { flex: 1; border: 1px solid #999; border-radius: 4px; padding: 6px 8px; }
        .kpi .l { font-size: 10.5px; font-weight: 700; text-transform: uppercase; color: #444; }
        .kpi .v { font-size: 14px; font-weight: 700; }
        h2 { font-size: 14px; font-weight: 700; margin: 14px 0 5px; border-bottom: 1px solid #bbb; padding-bottom: 2px; page-break-after: avoid; break-after: avoid; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #888; padding: 4px 6px; font-size: 12.5px; }
        th { background: #eaeaea; text-align: left; font-size: 12px; font-weight: 700; color: #000; }
        td.r, th.r { text-align: right; }
        .total-row td { font-weight: 700; font-size: 13px; background: #f0f0f0; border-top: 2px solid #222; }
        tr { page-break-inside: avoid; }
        thead { display: table-header-group; }
        .toolbar { margin-bottom: 14px; display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 8px; }
        .btn-print-primary { background: #1d4ed8; color: #fff; border: 0; padding: 8px 18px; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; }
        .btn-print-close { background: #fff; color: #334155; border: 1px solid #cbd5e1; padding: 8px 16px; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; }
        @media print { .toolbar { display: none; } body { padding: 0; } }
    </style>
</head>
<body onload="window.print()">
    <div class="toolbar">
        <button type="button" class="btn-print-primary" onclick="window.print()">&#128424; Print</button>
        <button type="button" class="btn-print-close" onclick="window.close()">Close</button>
    </div>

    <div class="head">
        <div>
            <div class="company"><?= esc(get_setting('app_name', 'RasiDev')) ?></div>
            <?php if ($g = get_setting('company_gstin', '')): ?><div>GSTIN: <?= esc($g) ?></div><?php endif; ?>
            <h1><?= esc($reportHeading) ?></h1>
        </div>
        <div class="meta">
            <div><strong>Period:</strong> <?= esc($periodLabel) ?></div>
            <?php if (!empty($supplier)): ?><div><strong>Supplier:</strong> <?= esc($supplier) ?></div><?php endif; ?>
            <div><strong>Generated:</strong> <?= date('d M Y h:i A') ?></div>
        </div>
    </div>

    <div class="kpis">
        <div class="kpi"><div class="l">Total Bought Note Value</div><div class="v">₹<?= $n($totals['amount']) ?></div></div>
        <div class="kpi"><div class="l">Total Entries</div><div class="v"><?= (int) $totals['count'] ?></div></div>
        <div class="kpi"><div class="l">Total Quantity</div><div class="v"><?= $fmtQty($totals['qty']) ?></div></div>
        <div class="kpi"><div class="l">Unique Suppliers</div><div class="v"><?= (int) $totals['suppliers'] ?></div></div>
    </div>

    <h2>Bought Note Entries (GSTR-3B Table 5 &mdash; Exempt / Non-GST Inward Supplies) (<?= count($rows) ?>)</h2>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Date</th>
                <th>Period</th>
                <th>Supplier Name</th>
                <th>Invoice #</th>
                <th class="r">Qty</th>
                <th class="r">Amount (₹)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="7" style="text-align:center;">No Bought Note entries found for this period.</td></tr>
            <?php else: ?>
                <?php foreach ($rows as $i => $bn): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= !empty($bn['entry_date']) ? date('d/m/Y', strtotime($bn['entry_date'])) : '-' ?></td>
                    <td><?= esc($bn['period'] ?? '-') ?></td>
                    <td><?= esc($bn['supplier_name'] ?? '-') ?></td>
                    <td><?= esc($bn['invoice_no'] ?: '-') ?></td>
                    <td class="r"><?= $fmtQty($bn['qty'] ?? 0) ?></td>
                    <td class="r"><?= $n($bn['amount'] ?? 0) ?></td>
                </tr>
                <?php endforeach; ?>
                <tr class="total-row">
                    <td colspan="5" class="r">Total Bought Notes (GSTR-3B Table 5)</td>
                    <td class="r"><?= $fmtQty($totals['qty']) ?></td>
                    <td class="r"><?= $n($totals['amount']) ?></td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
