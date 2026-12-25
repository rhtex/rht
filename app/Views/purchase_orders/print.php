<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= esc($title) ?></title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 13px; color: #222; margin: 24px; }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #333; padding-bottom: 10px; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        th, td { border: 1px solid #ddd; padding: 6px 8px; }
        th { background: #f4f6f9; text-align: left; }
        .text-end { text-align: right; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 12px;">
        <button onclick="window.print()">Print</button>
    </div>
    <div class="header">
        <div>
            <h2 style="margin:0;"><?= esc($company_name) ?></h2>
            <?php if (!empty($company_address)): ?><div><?= nl2br(esc($company_address)) ?></div><?php endif; ?>
            <?php if (!empty($company_gstin)): ?><div>GSTIN: <?= esc($company_gstin) ?></div><?php endif; ?>
        </div>
        <div class="text-end">
            <h2 style="margin:0;color:#1e3a8a;">PURCHASE ORDER</h2>
            <div><strong>PO #:</strong> <?= esc($po['po_number']) ?></div>
            <div><strong>Date:</strong> <?= date('d/m/Y', strtotime($po['order_date'])) ?></div>
            <?php if (!empty($po['expected_delivery_date'])): ?>
                <div><strong>Expected Delivery:</strong> <?= date('d/m/Y', strtotime($po['expected_delivery_date'])) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <div style="margin-bottom: 14px;">
        <strong>Vendor:</strong> <?= esc($po['vendor_name'] ?? '-') ?>
        <?php if (!empty($po['vendor_gstin'])): ?> | <strong>GSTIN:</strong> <?= esc($po['vendor_gstin']) ?><?php endif; ?>
        <?php if (!empty($po['reference_number'])): ?> | <strong>Ref #:</strong> <?= esc($po['reference_number']) ?><?php endif; ?>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Description</th>
                <th>HSN</th>
                <th class="text-end">Qty</th>
                <th class="text-end">Rate</th>
                <th class="text-end">GST %</th>
                <th class="text-end">Amount</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach (($po['items'] ?? []) as $i => $it): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= esc($it['description']) ?></td>
                    <td><?= esc($it['hsn_code'] ?: '-') ?></td>
                    <td class="text-end"><?= number_format((float) $it['quantity'], 2) ?></td>
                    <td class="text-end">₹<?= number_format((float) $it['rate'], 2) ?></td>
                    <td class="text-end"><?= (float) $it['tax_percentage'] ?>%</td>
                    <td class="text-end">₹<?= number_format((float) $it['amount'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <table style="width: 320px; margin-left: auto;">
        <tr><td>Subtotal</td><td class="text-end">₹<?= number_format((float) $po['subtotal'], 2) ?></td></tr>
        <tr><td>Tax (GST)</td><td class="text-end">₹<?= number_format((float) $po['tax_amount'], 2) ?></td></tr>
        <tr><th>Total</th><th class="text-end">₹<?= number_format((float) $po['total_amount'], 2) ?></th></tr>
    </table>

    <?php if (!empty($po['notes'])): ?><p><strong>Notes:</strong> <?= nl2br(esc($po['notes'])) ?></p><?php endif; ?>
    <?php if (!empty($po['terms'])): ?><p><strong>Terms:</strong> <?= nl2br(esc($po['terms'])) ?></p><?php endif; ?>
    <?php if ($auto_print): ?><script>window.onload = function(){ window.print(); };</script><?php endif; ?>
</body>
</html>
