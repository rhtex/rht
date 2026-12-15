<?php
$isDebit  = $type === 'debit-notes';
$isCredit = $type === 'credit-notes';
$partyName = '';
if (!empty($filters['party_id'])) {
    foreach ($parties as $p) {
        if ((int) $p['id'] === (int) $filters['party_id']) { $partyName = $p['name']; break; }
    }
}
$periodLabel = ($filters['date_from'] ? date('d M Y', strtotime($filters['date_from'])) : 'Beginning')
    . ' to ' . ($filters['date_to'] ? date('d M Y', strtotime($filters['date_to'])) : 'Today');
$n = static fn($v) => number_format((float) $v, 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($def['title']) ?> - <?= esc($periodLabel) ?></title>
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
        body { font-family: Arial, Helvetica, sans-serif; font-size: 13px; font-weight: 400; color: #111; margin: 0; padding: 14px; }
        .head { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 2px solid #222; padding-bottom: 8px; margin-bottom: 10px; }
        .head h1 { font-size: 19px; margin: 0 0 2px; font-weight: 700; }
        .head .company { font-size: 14px; font-weight: 700; }
        .meta { font-size: 12.5px; color: #333; text-align: right; line-height: 1.5; font-weight: 400; }
        .kpis { display: flex; gap: 8px; margin-bottom: 10px; }
        .kpi { flex: 1; border: 1px solid #999; border-radius: 4px; padding: 6px 8px; }
        .kpi .l { font-size: 10.5px; font-weight: 700; text-transform: uppercase; color: #444; }
        .kpi .v { font-size: 14px; font-weight: 700; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #888; padding: 4px 6px; font-size: 12.5px; font-weight: 400; }
        th { background: #eaeaea; text-align: left; font-size: 12px; font-weight: 700; color: #000; }
        td.r, th.r { text-align: right; }
        .total-row td { font-weight: 700; font-size: 13px; background: #f0f0f0; border-top: 2px solid #222; }
        tr { page-break-inside: avoid; }
        thead { display: table-header-group; }
        .void td { color: #999; text-decoration: line-through; }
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
        @media (max-width: 640px) {
            body { padding: 10px; }
            .head { flex-direction: column; align-items: flex-start; gap: 6px; }
            .meta { text-align: left; }
            .kpis { flex-wrap: wrap; }
            .kpi { min-width: 140px; }
            .toolbar button { flex: 1 1 auto; }
            table { display: block; overflow-x: auto; -webkit-overflow-scrolling: touch; }
        }
        @media print { .toolbar { display: none; } body { padding: 0; } table { display: table; overflow: visible; } }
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
            <h1><?= esc($def['title']) ?></h1>
        </div>
        <div class="meta">
            <div><strong>Period:</strong> <?= esc($periodLabel) ?></div>
            <?php if ($partyName): ?><div><strong><?= esc($def['party_label']) ?>:</strong> <?= esc($partyName) ?></div><?php endif; ?>
            <div><strong>Generated:</strong> <?= date('d M Y h:i A') ?></div>
        </div>
    </div>

    <div class="kpis">
        <div class="kpi"><div class="l">Documents</div><div class="v"><?= number_format($totals['count']) ?></div></div>
        <?php if (!$isDebit): ?>
            <div class="kpi"><div class="l">Subtotal</div><div class="v">₹<?= $n($totals['subtotal']) ?></div></div>
            <div class="kpi"><div class="l">GST / Tax</div><div class="v">₹<?= $n($totals['tax']) ?></div></div>
        <?php endif; ?>
        <div class="kpi"><div class="l">Total Amount</div><div class="v">₹<?= $n($totals['total']) ?></div></div>
        <?php if (!$isCredit): ?>
            <div class="kpi"><div class="l"><?= $isDebit ? 'Used' : 'Paid' ?></div><div class="v">₹<?= $n($totals['paid']) ?></div></div>
            <div class="kpi"><div class="l"><?= $isDebit ? 'Unused Balance' : 'Balance Due' ?></div><div class="v">₹<?= $n($totals['balance']) ?></div></div>
        <?php endif; ?>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Date</th>
                <th><?= $isDebit ? 'Reference #' : 'Number' ?></th>
                <th><?= esc($def['party_label']) ?></th>
                <?php if ($isCredit || $isDebit): ?><th><?= $isCredit ? 'Invoice #' : 'Bill #' ?></th><?php endif; ?>
                <?php if (!$isDebit): ?>
                    <th class="r">Subtotal</th>
                    <th class="r">Tax</th>
                <?php endif; ?>
                <th class="r">Total</th>
                <?php if (!$isCredit): ?>
                    <th class="r"><?= $isDebit ? 'Used' : 'Paid' ?></th>
                    <th class="r">Balance</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($items)): ?>
                <tr><td colspan="10" style="text-align:center;padding:12px;">No records found for the selected filters.</td></tr>
            <?php endif; ?>
            <?php foreach ($items as $i => $it): ?>
                <tr class="<?= $it['is_void'] ? 'void' : '' ?>">
                    <td><?= $i + 1 ?></td>
                    <td><?= $it['date'] ? date('d/m/Y', strtotime($it['date'])) : '-' ?></td>
                    <td><?= esc($it['number'] ?: ('#' . $it['id'])) ?></td>
                    <td><?= esc($it['party_name']) ?></td>
                    <?php if ($isCredit || $isDebit): ?><td><?= esc($it['ref_doc'] ?: '-') ?></td><?php endif; ?>
                    <?php if (!$isDebit): ?>
                        <td class="r"><?= $n($it['subtotal']) ?></td>
                        <td class="r"><?= $n($it['tax']) ?></td>
                    <?php endif; ?>
                    <td class="r"><?= $n($it['total']) ?></td>
                    <?php if (!$isCredit): ?>
                        <td class="r"><?= $n($it['paid']) ?></td>
                        <td class="r"><?= $n($it['balance']) ?></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php if (!empty($items)): ?>
            <tr class="total-row">
                <td colspan="<?= ($isCredit || $isDebit) ? 5 : 4 ?>" class="r">Total (excl. Void)</td>
                <?php if (!$isDebit): ?>
                    <td class="r"><?= $n($totals['subtotal']) ?></td>
                    <td class="r"><?= $n($totals['tax']) ?></td>
                <?php endif; ?>
                <td class="r"><?= $n($totals['total']) ?></td>
                <?php if (!$isCredit): ?>
                    <td class="r"><?= $n($totals['paid']) ?></td>
                    <td class="r"><?= $n($totals['balance']) ?></td>
                <?php endif; ?>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
