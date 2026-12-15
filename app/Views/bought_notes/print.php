<?php
$isAll = ($period === 'all');
if ($isAll) {
    $periodLabel = 'All Months';
    $forPeriod   = '(All Months)';
} else {
    $monthStart  = $period . '-01';
    $monthEnd    = date('Y-m-t', strtotime($monthStart));
    $periodLabel = date('d M Y', strtotime($monthStart)) . ' to ' . date('d M Y', strtotime($monthEnd));
    $forPeriod   = 'for the Month of ' . date('F Y', strtotime($monthStart));
}
$qtyFmt      = static fn($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ','), '0'), '.') ?: '0';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bought Note <?= esc($forPeriod) ?></title>
    <?= view('layouts/_favicon') ?>
    <style>
        @page {
            size: A4 portrait;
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
        body { font-family: Arial, Helvetica, sans-serif; font-size: 13px; font-weight: 400; color: #111; margin: 0; padding: 14px; }
        .head { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 2px solid #222; padding-bottom: 8px; margin-bottom: 10px; }
        .head h1 { font-size: 19px; margin: 0 0 2px; font-weight: 700; }
        .head .company { font-size: 14px; font-weight: 700; }
        .meta { font-size: 12.5px; color: #333; text-align: right; line-height: 1.5; font-weight: 400; }
        .kpis { display: flex; gap: 8px; margin-bottom: 10px; }
        .kpi { flex: 1; border: 1px solid #999; border-radius: 4px; padding: 6px 8px; }
        .kpi .l { font-size: 10.5px; font-weight: 700; text-transform: uppercase; color: #444; }
        .kpi .v { font-size: 14px; font-weight: 700; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { border: 1px solid #888; padding: 4px 6px; font-size: 12.5px; font-weight: 400; }
        th { background: #eaeaea; text-align: left; font-size: 12px; font-weight: 700; color: #000; }
        td.r, th.r { text-align: right; }
        .total-row td { font-weight: 700; font-size: 13px; background: #f0f0f0; border-top: 2px solid #222; }
        tr { page-break-inside: avoid; }
        thead { display: table-header-group; }
        .toolbar {
            margin-bottom: 14px;
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: 8px;
        }
        .btn-print-primary {
            background: #1d4ed8;
            color: #ffffff;
            border: 0;
            padding: 8px 18px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        .btn-print-primary:hover { background: #1e40af; }
        .btn-print-close {
            background: #ffffff;
            color: #334155;
            border: 1px solid #cbd5e1;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .btn-print-close:hover { background: #f8fafc; }
        .table-wrap { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
        @media (max-width: 640px) {
            body { padding: 10px; }
            .head { flex-direction: column; align-items: flex-start; gap: 6px; }
            .meta { text-align: left; }
            .kpis { flex-wrap: wrap; }
            .kpi { min-width: 120px; }
            .toolbar button { flex: 1 1 auto; }
        }
        @media print { .toolbar { display: none; } body { padding: 0 2px; } .table-wrap { overflow: visible; } }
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
            <h1>Bought Note <?= esc($forPeriod) ?></h1>
        </div>
        <div class="meta">
            <div><strong>Period:</strong> <?= esc($periodLabel) ?></div>
            <div><strong>Generated:</strong> <?= date('d M Y h:i A') ?></div>
        </div>
    </div>

    <div class="kpis">
        <div class="kpi"><div class="l">Entries</div><div class="v"><?= count($entries) ?></div></div>
        <div class="kpi"><div class="l">Total Qty</div><div class="v"><?= esc($qtyFmt($totalQty)) ?></div></div>
        <div class="kpi"><div class="l">Total Amount</div><div class="v">&#8377;<?= number_format($totalAmt, 2) ?></div></div>
    </div>

    <div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Date</th>
                <th>Inv No</th>
                <th>Supplier Name</th>
                <th class="r">Qty</th>
                <th class="r">Amount (&#8377;)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($entries)): ?>
                <tr><td colspan="6" style="text-align:center;">No entries found.</td></tr>
            <?php else: ?>
                <?php foreach ($entries as $idx => $e): ?>
                    <tr>
                        <td><?= $idx + 1 ?></td>
                        <td><?= esc(date('d-m-Y', strtotime($e['entry_date']))) ?></td>
                        <td><?= esc($e['invoice_no']) ?></td>
                        <td><?= esc($e['supplier_name']) ?></td>
                        <td class="r"><?= esc($qtyFmt($e['qty'])) ?></td>
                        <td class="r"><?= number_format((float) $e['amount'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td colspan="4" class="r">TOTAL</td>
                <td class="r"><?= esc($qtyFmt($totalQty)) ?></td>
                <td class="r">&#8377;<?= number_format($totalAmt, 2) ?></td>
            </tr>
        </tfoot>
    </table>
    </div>
</body>
</html>
