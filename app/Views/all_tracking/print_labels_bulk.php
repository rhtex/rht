<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Print Address Labels') ?></title>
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
            max-width: 900px;
            margin: 0 auto 14px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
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
        .labels-grid {
            max-width: 900px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 14px;
        }
        .label-card {
            background: #ffffff;
            border: 2px solid #0f172a;
            border-radius: 6px;
            padding: 16px 18px;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .to-label {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #334155;
            margin-bottom: 4px;
        }
        .to-name {
            font-size: 18px;
            font-weight: 800;
            margin-bottom: 6px;
            color: #000000;
        }
        .to-address {
            font-size: 14px;
            line-height: 1.5;
            white-space: pre-line;
            color: #0f172a;
        }
        .to-phone {
            margin-top: 8px;
            font-size: 14px;
            font-weight: 700;
            color: #000000;
        }
        @media (max-width: 640px) {
            .labels-grid {
                grid-template-columns: 1fr;
            }
        }
        @media print {
            body { background: #ffffff; padding: 0; }
            .toolbar-actions { display: none !important; }
            .labels-grid { max-width: 100%; gap: 10px; }
            .label-card { border-radius: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar-actions">
        <strong><?= count($labels ?? []) ?> Address Label(s)</strong>
        <button type="button" class="btn-print" onclick="window.print()">Print All Labels</button>
    </div>

    <div class="labels-grid">
        <?php foreach ($labels ?? [] as $label): ?>
            <div class="label-card">
                <div class="to-label">To:</div>
                <div class="to-name"><?= esc($label['party_name'] ?: 'Customer / Recipient') ?></div>
                <div class="to-address"><?= !empty($label['party_address']) ? esc($label['party_address']) : '<span style="color:#94a3b8;">Address not recorded</span>' ?></div>
                <?php if (!empty($label['party_phone'])): ?>
                    <div class="to-phone">Ph: <?= esc($label['party_phone']) ?></div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>
