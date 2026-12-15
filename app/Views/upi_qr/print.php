<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Print UPI QR') ?></title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 20px;
            font-family: Arial, Helvetica, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
        }
        .toolbar {
            max-width: 420px;
            margin: 0 auto 12px auto;
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: 8px;
        }
        .btn-print {
            background: #1d4ed8;
            color: #fff;
            border: 0;
            padding: 8px 18px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-print:hover { background: #1e40af; }
        .btn-close {
            background: #ffffff;
            color: #334155;
            border: 1px solid #cbd5e1;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-close:hover { background: #f8fafc; }
        @media (max-width: 480px) {
            body { padding: 10px; }
            .toolbar button { flex: 1 1 auto; }
            .qr-img { width: 200px; height: 200px; }
        }
        .qr-card {
            max-width: 420px;
            margin: 0 auto;
            background: #ffffff;
            border: 2px solid #0f172a;
            border-radius: 12px;
            padding: 24px 20px;
            text-align: center;
        }
        .payee { font-size: 20px; font-weight: 800; margin-bottom: 4px; }
        .bank { font-size: 13px; color: #475569; margin-bottom: 14px; }
        .qr-img { width: 250px; height: 250px; image-rendering: pixelated; border: 1px solid #e2e8f0; padding: 8px; border-radius: 8px; }
        .amount { font-size: 22px; font-weight: 800; color: #15803d; margin-top: 12px; }
        .desc { font-size: 14px; color: #334155; margin-top: 6px; }
        .upi-id { font-size: 14px; font-weight: 700; margin-top: 12px; background: #f8fafc; padding: 6px 10px; border-radius: 6px; display: inline-block; }
        .scan-note { font-size: 12px; color: #64748b; margin-top: 14px; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .qr-card { border-radius: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" class="btn-print" onclick="window.print()">&#128424; Print QR</button>
        <button type="button" class="btn-close" onclick="window.close()">Close</button>
    </div>
    <div class="qr-card">
        <div class="payee"><?= esc($row['payee_name']) ?></div>
        <?php if (!empty($row['bank_name'])): ?>
            <div class="bank"><?= esc($row['bank_name']) ?><?= !empty($row['account_number']) ? ' (' . esc(substr((string) $row['account_number'], -4)) . ')' : '' ?></div>
        <?php endif; ?>
        <img class="qr-img" src="<?= esc($row['qr_data_uri']) ?>" alt="UPI QR">
        <?php if ($row['amount'] !== null && (float) $row['amount'] > 0): ?>
            <div class="amount">&#8377;<?= number_format((float) $row['amount'], 2) ?></div>
        <?php endif; ?>
        <?php if (!empty($row['description'])): ?>
            <div class="desc"><?= esc($row['description']) ?></div>
        <?php endif; ?>
        <?php if (!empty($row['tr_ref'])): ?>
            <div class="desc">Ref: <?= esc($row['tr_ref']) ?></div>
        <?php endif; ?>
        <div class="upi-id">UPI ID: <?= esc($row['upi_id']) ?></div>
        <div class="scan-note">Scan with any UPI app (GPay, PhonePe, Paytm, BHIM)</div>
    </div>
</body>
</html>
