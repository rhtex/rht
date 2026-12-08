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
            color: #0f172a;
        }
        .label-sheet {
            max-width: 580px;
            margin: 0 auto;
            background: #ffffff;
            border: 2px solid #0f172a;
            border-radius: 6px;
            overflow: hidden;
        }
        .label-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 14px;
            background: #0f172a;
            color: #ffffff;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.4px;
        }
        .section {
            padding: 12px 16px;
            border-bottom: 1.5px dashed #94a3b8;
        }
        .section:last-child {
            border-bottom: 0;
        }
        .lbl-heading {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            color: #475569;
            letter-spacing: 0.8px;
            margin-bottom: 4px;
        }
        .to-name {
            font-size: 20px;
            font-weight: 800;
            margin-bottom: 4px;
            color: #000000;
        }
        .to-address {
            font-size: 14px;
            line-height: 1.45;
            white-space: pre-line;
            color: #1e293b;
        }
        .to-phone {
            margin-top: 6px;
            font-size: 14px;
            font-weight: 700;
        }
        .from-box {
            font-size: 12px;
            line-height: 1.4;
            color: #334155;
        }
        .from-name {
            font-weight: 700;
            font-size: 13px;
            color: #0f172a;
        }
        .meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px 14px;
            font-size: 12px;
        }
        .meta-val {
            font-weight: 700;
            font-size: 13px;
            color: #0f172a;
        }
        .mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        }
        .toolbar-actions {
            max-width: 580px;
            margin: 0 auto 12px auto;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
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
        <div class="label-top">
            <span><?= esc(strtoupper($label['source_label'] ?? 'SHIPPING LABEL')) ?></span>
            <span class="mono"><?= esc($label['doc_number'] ?: '-') ?></span>
        </div>

        <!-- TO: CUSTOMER / PARTY ADDRESS -->
        <div class="section">
            <div class="lbl-heading">Deliver To :</div>
            <div class="to-name"><?= esc($label['party_name'] ?: 'Customer / Recipient') ?></div>
            <div class="to-address"><?= !empty($label['party_address']) ? esc($label['party_address']) : '<span style="color:#94a3b8;">Address not recorded</span>' ?></div>
            <?php if (!empty($label['party_phone'])): ?>
                <div class="to-phone">Ph: <?= esc($label['party_phone']) ?></div>
            <?php endif; ?>
        </div>

        <!-- DISPATCH META -->
        <div class="section">
            <div class="meta-grid">
                <div>
                    <div class="lbl-heading">Courier / Transport</div>
                    <div class="meta-val"><?= esc($label['courier_transport'] ?: '-') ?></div>
                </div>
                <div>
                    <div class="lbl-heading">Tracking / LR #</div>
                    <div class="meta-val mono"><?= esc($label['tracking_number'] ?: '-') ?></div>
                </div>
                <div>
                    <div class="lbl-heading">Dispatch Date</div>
                    <div class="meta-val"><?= !empty($label['dispatch_date']) ? esc(date('d/m/Y', strtotime($label['dispatch_date']))) : '-' ?></div>
                </div>
                <div>
                    <div class="lbl-heading">Remarks</div>
                    <div class="meta-val"><?= esc($label['notes'] ?: '-') ?></div>
                </div>
            </div>
        </div>

        <!-- FROM: COMPANY ADDRESS -->
        <div class="section from-box">
            <div class="lbl-heading">From :</div>
            <div class="from-name"><?= esc($fromName) ?></div>
            <?php if (!empty($fromAddress)): ?>
                <div><?= esc($fromAddress) ?></div>
            <?php endif; ?>
            <div>
                <?php if (!empty($fromPhone)): ?>Ph: <?= esc($fromPhone) ?><?php endif; ?>
                <?php if (!empty($fromGstin)): ?> &middot; GSTIN: <?= esc($fromGstin) ?><?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
