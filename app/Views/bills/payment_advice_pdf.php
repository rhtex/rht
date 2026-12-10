<?php
$deductions = (float) ($payment['discount_amount'] ?? 0)
    + (float) ($payment['mahimai_amount'] ?? 0)
    + (float) ($payment['postal_charges'] ?? 0);
$settled = (float) ($payment['amount'] ?? 0) + $deductions;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment Advice - <?= esc($payment['payment_number'] ?? '') ?></title>
    <style>
        @page {
            margin: 10mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 11px;
            color: #1e293b;
            margin: 0;
            padding: 12px;
            line-height: 1.45;
        }
        .header-box {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .company-name {
            font-size: 16px;
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 2px;
        }
        .doc-title {
            font-size: 18px;
            font-weight: bold;
            color: #1e3a8a;
            text-align: right;
            letter-spacing: 0.6px;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .info-table td {
            vertical-align: top;
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
            width: 50%;
        }
        .lbl {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 3px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .items-table th {
            background: #f1f5f9;
            border: 1px solid #94a3b8;
            padding: 7px 8px;
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
            color: #0f172a;
        }
        .items-table td {
            border: 1px solid #cbd5e1;
            padding: 7px 8px;
        }
        .text-right {
            text-align: right;
        }
        .summary-table {
            width: 52%;
            margin-left: 48%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }
        .summary-table td {
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
        }
        .summary-total td {
            background: #eff6ff;
            font-weight: bold;
            font-size: 12px;
            color: #1e3a8a;
        }
        .footer-sign {
            margin-top: 28px;
            width: 100%;
            border-collapse: collapse;
        }
        .footer-sign td {
            width: 50%;
            vertical-align: bottom;
            font-size: 10px;
            color: #475569;
        }
    </style>
</head>
<body>
    <div class="header-box">
        <table class="header-table">
            <tr>
                <td style="width: 62%;">
                    <div class="company-name"><?= esc($company_name ?? 'RASI HANDLOOM TEXTILES') ?></div>
                    <?php if (!empty($company_address)): ?>
                        <div><?= nl2br(esc(preg_replace('/,\s*(?!\n)/', ",\n", trim((string) $company_address)))) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($company_phone)): ?>
                        <div>Ph: <?= esc($company_phone) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($company_email)): ?>
                        <div>Email: <?= esc($company_email) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($company_gstin)): ?>
                        <div>GSTIN: <strong><?= esc($company_gstin) ?></strong></div>
                    <?php endif; ?>
                </td>
                <td style="width: 38%; vertical-align: top;">
                    <div class="doc-title">PAYMENT ADVICE</div>
                    <div class="text-right" style="margin-top: 4px;">
                        <strong>Voucher #:</strong> <?= esc($payment['payment_number'] ?? '') ?><br>
                        <strong>Date:</strong> <?= !empty($payment['payment_date']) ? date('d/m/Y', strtotime($payment['payment_date'])) : '-' ?>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <table class="info-table">
        <tr>
            <td>
                <div class="lbl">Paid To (Vendor)</div>
                <strong style="font-size: 12px;"><?= esc($vendor['name'] ?? ($bill['vendor_name'] ?? '')) ?></strong><br>
                <?php if (!empty($vendor_address)): ?>
                    <?= nl2br(esc(preg_replace('/,\s*(?!\n)/', ",\n", trim((string) $vendor_address)))) ?><br>
                <?php endif; ?>
                <?php if (!empty($vendor['gstin'])): ?>
                    GSTIN: <?= esc($vendor['gstin']) ?><br>
                <?php endif; ?>
                <?php if (!empty($vendor['phone'])): ?>
                    Ph: <?= esc($vendor['phone']) ?><br>
                <?php endif; ?>
                <?php if (!empty($vendor['email'])): ?>
                    Email: <?= esc($vendor['email']) ?>
                <?php endif; ?>
            </td>
            <td>
                <div class="lbl">Payment Details</div>
                <strong>Payment Mode:</strong> <?= esc($payment['payment_mode'] ?? '-') ?><br>
                <strong>Reference / UTR #:</strong> <?= esc($payment['reference_number'] ?: '-') ?>
                <?php if (!empty($vendor['bank_account_no'])): ?>
                    <br><strong>Paid To Account #:</strong> <?= esc($vendor['bank_account_no']) ?>
                    <?php if (!empty($vendor['bank_name'])): ?> (<?= esc($vendor['bank_name']) ?>)<?php endif; ?>
                    <?php if (!empty($vendor['bank_ifsc'])): ?><br><strong>IFSC:</strong> <?= esc($vendor['bank_ifsc']) ?><?php endif; ?>
                <?php endif; ?>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th>Bill #</th>
                <th>Bill Date</th>
                <th class="text-right">Bill Amount</th>
                <th class="text-right">Paid Amount</th>
                <th class="text-right">Deductions</th>
                <th class="text-right">Total Settled</th>
                <th class="text-right">Bill Balance</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong><?= esc($bill['bill_number'] ?? '') ?></strong></td>
                <td><?= !empty($bill['bill_date']) ? date('d/m/Y', strtotime($bill['bill_date'])) : '-' ?></td>
                <td class="text-right">Rs. <?= number_format((float) ($bill['total_amount'] ?? 0), 2) ?></td>
                <td class="text-right">Rs. <?= number_format((float) ($payment['amount'] ?? 0), 2) ?></td>
                <td class="text-right">Rs. <?= number_format($deductions, 2) ?></td>
                <td class="text-right"><strong>Rs. <?= number_format($settled, 2) ?></strong></td>
                <td class="text-right">Rs. <?= number_format((float) ($bill['balance'] ?? 0), 2) ?></td>
            </tr>
        </tbody>
    </table>

    <table class="summary-table">
        <tr>
            <td>Cash / Bank Paid</td>
            <td class="text-right">Rs. <?= number_format((float) ($payment['amount'] ?? 0), 2) ?></td>
        </tr>
        <?php if ((float) ($payment['discount_amount'] ?? 0) > 0): ?>
            <tr>
                <td>Post-sale Discount</td>
                <td class="text-right">Rs. <?= number_format((float) $payment['discount_amount'], 2) ?></td>
            </tr>
        <?php endif; ?>
        <?php if ((float) ($payment['mahimai_amount'] ?? 0) > 0): ?>
            <tr>
                <td>Mahimai Amount</td>
                <td class="text-right">Rs. <?= number_format((float) $payment['mahimai_amount'], 2) ?></td>
            </tr>
        <?php endif; ?>
        <?php if ((float) ($payment['postal_charges'] ?? 0) > 0): ?>
            <tr>
                <td>Postal Charges</td>
                <td class="text-right">Rs. <?= number_format((float) $payment['postal_charges'], 2) ?></td>
            </tr>
        <?php endif; ?>
        <tr class="summary-total">
            <td>Total Amount Settled</td>
            <td class="text-right">Rs. <?= number_format($settled, 2) ?></td>
        </tr>
    </table>

    <?php if (!empty($payment['notes'])): ?>
        <div style="margin-bottom: 12px; font-size: 10px; color: #475569;">
            <strong>Notes:</strong> <?= nl2br(esc($payment['notes'])) ?>
        </div>
    <?php endif; ?>

    <table class="footer-sign">
        <tr>
            <td>This is a computer-generated Payment Advice.</td>
            <td class="text-right">
                For <strong><?= esc($company_name ?? 'RASI HANDLOOM TEXTILES') ?></strong><br><br><br>
                Authorized Signatory
            </td>
        </tr>
    </table>
</body>
</html>
