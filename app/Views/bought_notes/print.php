<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title) ?></title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; margin: 20px; color: #0f172a; }
        .toolbar { display: flex; justify-content: flex-end; margin-bottom: 12px; }
        .btn-print { background: #1d4ed8; color: #fff; border: 0; padding: 8px 16px; border-radius: 6px; font-weight: 600; cursor: pointer; }
        h2 { margin: 0 0 4px 0; text-align: center; }
        .period { text-align: center; font-weight: 700; color: #334155; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        th { background: #f1f5f9; text-align: left; }
        .num { text-align: right; }
        tfoot td { background: #f8fafc; font-weight: 700; }
        @media print {
            body { margin: 0; }
            .toolbar { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" class="btn-print" onclick="window.print()">Print Register</button>
    </div>
    <h2>Procurement Bills (Bought Note)</h2>
    <div class="period"><?= esc(date('F Y', strtotime($period . '-01'))) ?></div>

    <?php $qtyFmt = static fn($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ','), '0'), '.') ?: '0'; ?>
    <table>
        <thead>
            <tr>
                <th>S.no</th>
                <th>Date</th>
                <th>Inv No</th>
                <th>Name</th>
                <th class="num">Qty</th>
                <th class="num">Amount (&#8377;)</th>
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
                        <td class="num"><?= esc($qtyFmt($e['qty'])) ?></td>
                        <td class="num"><?= number_format((float) $e['amount'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" class="num">TOTAL</td>
                <td class="num"><?= esc($qtyFmt($totalQty)) ?></td>
                <td class="num">&#8377;<?= number_format($totalAmt, 2) ?></td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
