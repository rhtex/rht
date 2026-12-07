<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Invoice <?= esc($invoice['invoice_number'] ?? '') ?></title>
    <?= view('layouts/_favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        html, body {
            height: 100%;
            margin: 0;
            background: #2b3035;
            overflow: hidden;
        }
        .print-toolbar {
            background: #ffffff;
            border-bottom: 1px solid #dee2e6;
            padding: 10px 18px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08);
            position: relative;
            z-index: 10;
        }
        .print-options {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 18px;
        }
        .print-options .form-check {
            margin-bottom: 0;
            cursor: pointer;
        }
        .print-options .form-check-input,
        .print-options .form-check-label {
            cursor: pointer;
        }
        .preview-stage {
            height: calc(100vh - 58px);
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #525659;
        }
        #pdfPreviewFrame {
            width: 100%;
            height: 100%;
            border: none;
            background: #525659;
        }
        #emptyNotice {
            display: none;
            color: #f8f9fa;
            text-align: center;
            padding: 24px;
        }
    </style>
</head>
<body>
    <?php
    $basePdfUrl = site_url('invoices/print/' . ($invoice['id'] ?? 0));
    $initialPdfUrl = $basePdfUrl . '?pdf=1&original=1&transporter=1&ewaybill=1';
    ?>
    <div class="print-toolbar">
        <div class="d-flex align-items-center gap-3 flex-wrap">
            <span class="fw-bold text-dark">
                <i class="fas fa-file-invoice text-primary me-1"></i>
                Invoice <?= esc($invoice['invoice_number'] ?? '') ?>
            </span>
            <span class="text-muted d-none d-md-inline">|</span>
            <div class="print-options">
                <div class="form-check">
                    <input class="form-check-input copy-checkbox" type="checkbox" id="chkOriginal" value="1" checked>
                    <label class="form-check-label fw-semibold" for="chkOriginal">
                        Original for Recipient
                    </label>
                </div>
                <div class="form-check">
                    <input class="form-check-input copy-checkbox" type="checkbox" id="chkTransporter" value="1" checked>
                    <label class="form-check-label fw-semibold" for="chkTransporter">
                        Transporter Copy
                    </label>
                </div>
                <div class="form-check">
                    <input class="form-check-input copy-checkbox" type="checkbox" id="chkEwaybill" value="1" checked>
                    <label class="form-check-label fw-semibold" for="chkEwaybill">
                        E-Way Bill
                        <?php if (empty($hasEwayBill)): ?>
                            <span class="text-muted small fw-normal">(Not generated)</span>
                        <?php endif; ?>
                    </label>
                </div>
            </div>
        </div>

    </div>

    <div class="preview-stage">
        <iframe id="pdfPreviewFrame" src="about:blank" title="Invoice PDF Preview"></iframe>
        <div id="emptyNotice">
            <i class="fas fa-check-square fa-2x mb-2 text-warning"></i>
            <div class="fs-6">Select at least one copy above to generate the PDF.</div>
        </div>
    </div>

    <script>
        (function() {
            const baseUrl     = <?= json_encode($basePdfUrl) ?>;
            const isMobile    = (window.innerWidth < 992) || /Android|iPhone|iPad|iPod/i.test(navigator.userAgent || '');
            const chkOrig     = document.getElementById('chkOriginal');
            const chkTrans    = document.getElementById('chkTransporter');
            const chkEwb      = document.getElementById('chkEwaybill');
            const frame       = document.getElementById('pdfPreviewFrame');
            const emptyNotice = document.getElementById('emptyNotice');

            function updatePreview() {
                const orig  = chkOrig.checked ? '1' : '0';
                const trans = chkTrans.checked ? '1' : '0';
                const ewb   = chkEwb.checked ? '1' : '0';

                if (orig === '0' && trans === '0' && ewb === '0') {
                    frame.style.display = 'none';
                    emptyNotice.style.display = 'block';
                    return;
                }

                const qs = `?pdf=1&original=${orig}&transporter=${trans}&ewaybill=${ewb}`;
                frame.style.display = 'block';
                emptyNotice.style.display = 'none';

                frame.src = isMobile
                    ? `${baseUrl}?format=html&auto_print=0&original=${orig}&transporter=${trans}&ewaybill=${ewb}`
                    : (baseUrl + qs);
                try {
                    const parentDl = window.parent && window.parent.document.getElementById('erpPrintDownloadBtn');
                    if (parentDl) parentDl.href = baseUrl + qs + '&download=1';
                } catch (e) {}
            }

            if (isMobile) {
                frame.style.background = '#ffffff';
                frame.addEventListener('load', function() {
                    try {
                        const doc = frame.contentDocument;
                        if (doc && doc.body && frame.src !== 'about:blank') {
                            const availW = Math.max(300, frame.clientWidth - 16);
                            const docW = Math.max(doc.documentElement.scrollWidth || 794, 794);
                            const scale = Math.min(1, availW / docW);
                            if (scale < 0.98) {
                                const style = doc.createElement('style');
                                style.textContent = `@media screen { body { transform: scale(${scale.toFixed(3)}); transform-origin: top left; width: ${docW}px !important; } }`;
                                doc.head && doc.head.appendChild(style);
                            }
                        }
                    } catch (err) {}
                });
            }
            updatePreview();

            [chkOrig, chkTrans, chkEwb].forEach(el => {
                el.addEventListener('change', updatePreview);
            });
        })();

        function printIframePdf() {
            const frame = document.getElementById('pdfPreviewFrame');
            if (frame && frame.contentWindow) {
                try {
                    frame.contentWindow.focus();
                    frame.contentWindow.print();
                } catch (e) {
                    window.open(frame.src, '_blank');
                }
            }
        }
    </script>
</body>
</html>
