<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Address Label') ?></title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 16px;
            font-family: Arial, Helvetica, sans-serif;
            background: #f1f5f9;
            color: #000000;
        }
        .toolbar-actions {
            max-width: 540px;
            margin: 0 auto 12px auto;
            display: flex;
            justify-content: flex-end;
        }
        .btn-print {
            background: #1d4ed8;
            color: #fff;
            border: 0;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            font-size: 13px;
        }
        .label-sheet {
            max-width: 540px;
            margin: 0 auto;
            background: #ffffff;
            border: 2px solid #0f172a;
            border-radius: 6px;
            padding: 20px 22px;
        }
        .to-label {
            font-size: 14px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #334155;
            margin-bottom: 6px;
        }
        .to-name {
            font-size: 22px;
            font-weight: 800;
            margin-bottom: 8px;
            color: #000000;
        }
        .to-address {
            font-size: 16px;
            line-height: 1.55;
            white-space: pre-line;
            color: #0f172a;
        }
        .to-phone {
            margin-top: 12px;
            font-size: 16px;
            font-weight: 700;
            color: #000000;
        }
        @media print {
            body { background: #ffffff; padding: 0; }
            .toolbar-actions { display: none !important; }
            .label-sheet { max-width: 100%; border-radius: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar-actions">
        <button type="button" class="btn-print" onclick="window.print()">Print Address Label</button>
    </div>

    <div class="label-sheet">
        <div class="to-label">To:</div>
        <div class="to-name"><?= esc($label['party_name'] ?: 'Customer / Recipient') ?></div>
        <div class="to-address"><?= !empty($label['party_address']) ? esc($label['party_address']) : '<span style="color:#94a3b8;">Address not recorded</span>' ?></div>
        <?php if (!empty($label['party_phone'])): ?>
            <div class="to-phone">Ph: <?= esc($label['party_phone']) ?></div>
        <?php endif; ?>
    </div>
</body>
</html>
