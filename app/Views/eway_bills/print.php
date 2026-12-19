<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>E-Way Bill <?= esc($ewayBill['ewaybill_number'] ?: $ewayBill['document_number']) ?></title>
    <style>
        @page {
            size: A4 portrait;
            margin: 9.6mm 9.6mm 11mm 9.6mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Times, serif;
            font-size: 10.5pt;
            color: #000000;
            margin: 0;
            padding: 0;
            line-height: 1.3;
        }
        .ewb-outer-box {
            border: none;
            padding: 0;
        }
        .ewb-header-box {
            border: 0.75pt solid #aaaaaa;
            padding: 8pt 10pt 10pt 10pt;
            text-align: center;
            margin-bottom: 5pt;
        }
        .ewb-title {
            text-align: center;
            font-size: 18pt;
            font-weight: bold;
            margin: 0 0 8pt 0;
        }
        .qr-wrap {
            text-align: center;
            margin: 0;
        }
        .qr-wrap img {
            width: 118px;
            height: 118px;
            border: 0.75pt solid #cccccc;
        }
        table.ewb-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 0;
        }
        table.ewb-grid td,
        table.ewb-grid th {
            border: 0.75pt solid #aaaaaa;
            padding: 4.5pt 6pt;
            vertical-align: middle;
            text-align: left;
            font-size: 10.5pt;
        }
        table.ewb-grid td.lbl {
            width: 28%;
            font-weight: normal;
        }
        table.ewb-grid td.val {
            width: 72%;
            font-weight: bold;
        }
        table.ewb-grid td.val-lg {
            width: 72%;
            font-weight: bold;
            font-size: 12pt;
        }
        table.ewb-grid tr.sec-hdr td {
            font-weight: bold;
            font-size: 10.5pt;
            padding: 5pt 6pt;
            background: #ffffff;
        }
        table.partb-grid {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5pt;
        }
        table.partb-grid th,
        table.partb-grid td {
            border: 0.75pt solid #aaaaaa;
            padding: 4.5pt 6pt;
            text-align: left;
            vertical-align: middle;
            font-size: 10pt;
        }
        table.partb-grid th {
            font-weight: bold;
        }
        .barcode-wrap {
            text-align: center;
            margin: 10pt 0 4pt 0;
        }
        .barcode-wrap img {
            height: 36px;
            max-width: 220px;
        }
        .barcode-num {
            font-size: 9.5pt;
            margin-top: 2pt;
            letter-spacing: 0.5px;
        }
        @media print {
            body { padding: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <?php if (!empty($auto_print)): ?>
        <div class="no-print" style="text-align: right; margin-bottom: 8px;">
            <button onclick="window.print()" style="padding: 6px 14px; cursor: pointer;">Print</button>
        </div>
    <?php endif; ?>

    <div class="ewb-outer-box">
        <div class="ewb-header-box">
            <div class="ewb-title">E-Way Bill</div>

            <?php if (!empty($qrDataUri)): ?>
                <div class="qr-wrap">
                    <img src="<?= $qrDataUri ?>" alt="E-Way Bill QR Code">
                </div>
            <?php endif; ?>
        </div>

        <table class="ewb-grid">
            <tr>
                <td class="lbl">E-Way Bill No.:</td>
                <td class="val-lg"><?= esc($ewbNo ?: '-') ?></td>
            </tr>
        <tr>
            <td class="lbl">E-Way Bill Date:</td>
            <td class="val"><?= esc($ewbDateFormatted) ?></td>
        </tr>
        <tr>
            <td class="lbl">E-Way Bill Status:</td>
            <td class="val"><?= esc($ewbStatusFormatted) ?></td>
        </tr>
        <tr>
            <td class="lbl">Valid From:</td>
            <td class="val"><?= esc($validFromFormatted) ?></td>
        </tr>
        <tr>
            <td class="lbl">Valid Until:</td>
            <td class="val"><?= esc($validUntilFormatted) ?></td>
        </tr>

        <tr class="sec-hdr">
            <td colspan="2">Part - A</td>
        </tr>
        <tr>
            <td class="lbl">GSTIN of Supplier</td>
            <td class="val"><?= nl2br(esc($supplierDisplay)) ?></td>
        </tr>
        <tr>
            <td class="lbl">Place of Dispatch</td>
            <td class="val"><?= esc($dispatchDisplay) ?></td>
        </tr>
        <tr>
            <td class="lbl">GSTIN of Recipient</td>
            <td class="val"><?= esc($recipientDisplay) ?></td>
        </tr>
        <tr>
            <td class="lbl">Place of Delivery</td>
            <td class="val"><?= esc($deliveryDisplay) ?></td>
        </tr>
        <tr>
            <td class="lbl">Document No.</td>
            <td class="val"><?= esc($ewayBill['document_number'] ?? '-') ?></td>
        </tr>
        <tr>
            <td class="lbl">Document Date</td>
            <td class="val"><?= esc($docDateFormatted) ?></td>
        </tr>
        <tr>
            <td class="lbl">Transaction Type</td>
            <td class="val"><?= esc($ewayBill['transaction_type'] ?: 'Regular') ?></td>
        </tr>
        <tr>
            <td class="lbl">Value of Goods</td>
            <td class="val"><?= number_format((float) ($ewayBill['total_amount'] ?? 0), 2) ?></td>
        </tr>
        <tr>
            <td class="lbl">HSN Code</td>
            <td class="val"><?= esc($hsnDisplay) ?></td>
        </tr>
        <tr>
            <td class="lbl">Reason for Transportation</td>
            <td class="val"><?= esc($reasonDisplay) ?></td>
        </tr>
        <tr>
            <td class="lbl">Transporter:</td>
            <td class="val"><?= esc($transporterDisplay) ?></td>
        </tr>

        <tr class="sec-hdr">
            <td colspan="2">Part - B</td>
        </tr>
    </table>

    <table class="partb-grid">
        <thead>
            <tr>
                <th width="10%">Mode</th>
                <th width="22%">Vehicle / Trans<br>Doc. No. &amp; Dt.</th>
                <th width="16%">From</th>
                <th width="22%">Entered Date</th>
                <th width="14%">CEWB No.</th>
                <th width="16%">Multi Veh. Info</th>
            </tr>
        </thead>
        <tbody>
            <?php $hasPartBPrint = !empty($ewayBill['vehicle_number']) || !empty($ewayBill['transporter_doc_number']); ?>
            <?php if ($hasPartBPrint): ?>
            <tr>
                <td><?= esc(ucfirst((string) ($ewayBill['transport_mode'] ?: 'Road'))) ?></td>
                <td><?= esc($partBVehicleDoc) ?></td>
                <td><?= esc($ewayBill['from_place'] ?: '-') ?></td>
                <td><?= esc($ewbDateFormatted) ?></td>
                <td>-</td>
                <td>-</td>
            </tr>
            <?php else: ?>
            <tr>
                <td colspan="6" style="text-align: center; font-weight: bold; color: #666666; padding: 8pt;">
                    Part - B Not Generated (Part - A Only)
                </td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <?php if (!empty($barcodeDataUri) && !empty($ewbNo)): ?>
        <div class="barcode-wrap">
            <img src="<?= $barcodeDataUri ?>" alt="Barcode">
            <div class="barcode-num"><?= esc($ewbNo) ?></div>
        </div>
    <?php endif; ?>
    </div>

    <?php if (!empty($auto_print)): ?>
        <script>window.addEventListener('load', function() { window.print(); });</script>
    <?php endif; ?>
</body>
</html>
