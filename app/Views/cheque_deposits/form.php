<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h1 class="m-0"><i class="fas fa-money-check-alt text-primary me-2"></i><?= esc($title) ?></h1>
    <a href="<?= site_url('cheque_deposits') ?>" class="btn btn-sm btn-secondary">
        <i class="fas fa-arrow-left me-1"></i> Back to Cheque Deposits
    </a>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$isEdit = !empty($deposit);
$actionUrl = $isEdit ? site_url('cheque_deposits/update/' . $deposit['id']) : site_url('cheque_deposits/store');

$selectedPaymentId = old('invoice_payment_id', $deposit['invoice_payment_id'] ?? ($prefill_payment['id'] ?? ''));
$selectedCustId    = old('customer_id', $deposit['customer_id'] ?? ($prefill_payment['customer_id'] ?? ''));
$selectedBankId    = old('bank_account_id', $deposit['bank_account_id'] ?? ($prefill_payment['bank_account_id'] ?? ''));
$chequeNumber      = old('cheque_number', $deposit['cheque_number'] ?? ($prefill_payment['reference_number'] ?? ''));
$chequeDate        = old('cheque_date', $deposit['cheque_date'] ?? ($prefill_payment['payment_date'] ?? date('Y-m-d')));
$chequeBankName    = old('cheque_bank_name', $deposit['cheque_bank_name'] ?? '');
$depositDate       = old('deposit_date', $deposit['deposit_date'] ?? date('Y-m-d'));
$amount            = old('amount', $deposit['amount'] ?? ($prefill_payment['amount'] ?? ''));
$status            = old('status', $deposit['status'] ?? 'Received');
$notes             = old('notes', $deposit['notes'] ?? ($prefill_payment['notes'] ?? ''));
?>

<div class="card shadow-sm">
    <div class="card-header text-white py-2 px-3">
        <h6 class="mb-0 fw-bold text-uppercase">
            <i class="fas fa-university me-1"></i> <?= $isEdit ? 'Update Cheque Deposit' : 'Deposit Received Cheque' ?>
        </h6>
    </div>
    <form method="post" action="<?= $actionUrl ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12">
                    <div class="p-3 bg-light border rounded-2">
                        <label class="form-label fw-semibold"><i class="fas fa-image text-primary me-1"></i> Cheque Image</label>
                        <div class="input-group">
                            <input type="file" name="cheque_image" id="chequeImageInput" class="form-control" accept="image/*">
                            <button type="button" id="btnChequeCamera" class="btn btn-outline-secondary d-lg-none" title="Take Photo with Camera">
                                <i class="fas fa-camera me-1"></i> Camera
                            </button>
                        </div>
                        <input type="file" id="chequeCameraInput" class="d-none" accept="image/*" capture="environment">
                        <div id="chequeImagePreviewWrap" class="mt-2 <?= empty($deposit['cheque_image']) ? 'd-none' : '' ?>">
                            <?php $existingImgUrl = !empty($deposit['cheque_image']) ? base_url('uploads/cheque_deposits/' . $deposit['cheque_image']) : ''; ?>
                            <div class="d-flex align-items-start gap-2 flex-wrap">
                                <a id="chequeImageLink" href="<?= esc($existingImgUrl ?: '#') ?>" target="_blank">
                                    <img id="chequeImagePreview" src="<?= esc($existingImgUrl) ?>" alt="Cheque Image" class="img-thumbnail" style="max-height: 110px;">
                                </a>
                                <div>
                                    <button type="button" id="btnExtractCheque" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-magic me-1"></i> Extract Details (OCR)
                                    </button>
                                    <div id="ocrStatusMsg" class="small text-muted mt-1"></div>
                                    <details id="ocrDebugWrap" class="mt-1 d-none">
                                        <summary class="small text-muted" style="cursor:pointer;">View detected text</summary>
                                        <pre id="ocrDebugText" class="small bg-white border rounded p-2 mt-1 mb-0" style="max-height:110px;overflow:auto;white-space:pre-wrap;font-size:11px;"></pre>
                                    </details>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Deposit #</label>
                    <input type="text" name="deposit_number" class="form-control fw-bold bg-light" value="<?= esc($deposit_number) ?>" readonly>
                </div>
                <div class="col-md-5">
                    <label class="form-label fw-semibold">Customer <span class="text-danger">*</span></label>
                    <select name="customer_id" id="customerIdSelect" class="form-select select2" required>
                        <option value="">-- Select Customer --</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= ((string) $selectedCustId === (string) $c['id']) ? 'selected' : '' ?>>
                                <?= esc($c['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                    <select name="status" id="statusSelect" class="form-select" required>
                        <?php foreach (['Received', 'Deposited', 'Cleared', 'Bounced'] as $st): ?>
                            <option value="<?= $st ?>" <?= ($status === $st) ? 'selected' : '' ?>><?= $st ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Cheque Number <span class="text-danger">*</span></label>
                    <input type="text" name="cheque_number" id="chequeNumberInput" class="form-control fw-bold" value="<?= esc($chequeNumber) ?>" placeholder="e.g. 007344" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Cheque Date <span class="text-danger">*</span></label>
                    <input type="date" name="cheque_date" id="chequeDateInput" class="form-control" value="<?= esc($chequeDate) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Customer's Bank</label>
                    <?php
                    $bankNamesList = array_column($indian_banks ?? [], 'bank_name');
                    $isKnownBank = $chequeBankName !== '' && in_array($chequeBankName, $bankNamesList, true);
                    $isOtherBank = $chequeBankName !== '' && !$isKnownBank;
                    ?>
                    <select id="chequeBankSelect" class="form-select select2">
                        <option value="">-- Select Bank --</option>
                        <?php foreach ($indian_banks ?? [] as $ib): ?>
                            <option value="<?= esc($ib['bank_name']) ?>" <?= ($chequeBankName === $ib['bank_name']) ? 'selected' : '' ?>>
                                <?= esc($ib['bank_name']) ?><?= !empty($ib['short_code']) ? ' (' . esc($ib['short_code']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                        <option value="__other__" <?= $isOtherBank ? 'selected' : '' ?>>Other (Enter Manually)</option>
                    </select>
                    <input type="text" id="chequeBankManual" class="form-control mt-2 <?= $isOtherBank ? '' : 'd-none' ?>" value="<?= esc($isOtherBank ? $chequeBankName : '') ?>" placeholder="Enter bank name manually...">
                    <input type="hidden" name="cheque_bank_name" id="chequeBankValue" value="<?= esc($chequeBankName) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Amount (₹) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="amount" id="amountInput" class="form-control text-end fw-bold" value="<?= esc($amount) ?>" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Deposit To Bank Account</label>
                    <select name="bank_account_id" id="bankAccountSelect" class="form-select select2">
                        <option value="">-- Select Bank Account --</option>
                        <?php foreach ($bank_accounts as $b): ?>
                            <option value="<?= (int) $b['id'] ?>" <?= ((string) $selectedBankId === (string) $b['id']) ? 'selected' : '' ?>>
                                <?= esc($b['bank_name']) ?> (<?= esc($b['account_number']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Deposit Date</label>
                    <input type="date" name="deposit_date" class="form-control" value="<?= esc($depositDate) ?>">
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold">Notes</label>
                    <textarea name="notes" id="notesInput" rows="2" class="form-control" placeholder="Optional remarks..."><?= esc($notes) ?></textarea>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="<?= site_url('cheque_deposits') ?>" class="btn btn-secondary btn-sm">Cancel</a>
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fas fa-save me-1"></i> <?= $isEdit ? 'Update Cheque Deposit' : 'Save Cheque Deposit' ?>
            </button>
        </div>
    </form>
</div>

<?php if ($isEdit && !empty($history)): ?>
<div class="card shadow-sm mt-3">
    <div class="card-header bg-light py-2 px-3">
        <h6 class="mb-0 fw-bold text-uppercase text-dark"><i class="fas fa-history me-1 text-primary"></i> Cheque Deposit History</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date / Time</th>
                        <th>Action</th>
                        <th>Status</th>
                        <th>Bank Account</th>
                        <th>Deposit Date</th>
                        <th>Remarks</th>
                        <th>By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $h): ?>
                        <tr>
                            <td class="small text-muted"><?= esc($h['created_at'] ?? '-') ?></td>
                            <td class="fw-semibold"><?= esc($h['action']) ?></td>
                            <td>
                                <?php if (!empty($h['status_from'])): ?>
                                    <span class="text-muted small"><?= esc($h['status_from']) ?> &rarr;</span>
                                <?php endif; ?>
                                <span class="fw-bold"><?= esc($h['status_to']) ?></span>
                            </td>
                            <td><?= !empty($h['bank_name']) ? esc($h['bank_name'] . (!empty($h['account_number']) ? ' (' . $h['account_number'] . ')' : '')) : '-' ?></td>
                            <td><?= !empty($h['deposit_date']) ? date('d M Y', strtotime($h['deposit_date'])) : '-' ?></td>
                            <td class="small"><?= esc($h['remarks'] ?? '-') ?></td>
                            <td class="small text-muted"><?= esc($h['user_name'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const bankSelect = document.getElementById('chequeBankSelect');
    const bankManual = document.getElementById('chequeBankManual');
    const bankValue  = document.getElementById('chequeBankValue');
    const custSelect = document.getElementById('customerIdSelect');
    const isCreate   = <?= $isEdit ? 'false' : 'true' ?>;

    function syncBankHidden() {
        if (!bankSelect || !bankManual || !bankValue) return;
        if (bankSelect.value === '__other__') {
            bankManual.classList.remove('d-none');
            bankValue.value = bankManual.value.trim();
        } else {
            bankManual.classList.add('d-none');
            bankValue.value = bankSelect.value;
        }
    }

    function setBankValue(name) {
        if (!bankSelect || !bankManual || !bankValue) return;
        const clean = (name || '').trim();
        if (!clean) {
            $(bankSelect).val('').trigger('change.select2');
            bankManual.value = '';
            syncBankHidden();
            return;
        }
        const hasOption = Array.from(bankSelect.options).some(opt => opt.value === clean);
        if (hasOption) {
            $(bankSelect).val(clean).trigger('change.select2');
            bankManual.value = '';
        } else {
            $(bankSelect).val('__other__').trigger('change.select2');
            bankManual.value = clean;
        }
        syncBankHidden();
    }

    if (bankSelect && bankManual) {
        $(bankSelect).on('change select2:select', function() {
            syncBankHidden();
            if (this.value === '__other__') {
                bankManual.focus();
            }
        });
        bankManual.addEventListener('input', syncBankHidden);
        syncBankHidden();
    }

    if (isCreate && custSelect) {
        $(custSelect).on('change select2:select', function() {
            const custId = this.value;
            if (!custId) return;
            fetch('<?= site_url('cheque_deposits/customer-last-bank') ?>/' + custId)
                .then(r => r.json())
                .then(data => {
                    if (data && data.bank_name) {
                        setBankValue(data.bank_name);
                    }
                })
                .catch(() => {});
        });
    }

    const imgInput    = document.getElementById('chequeImageInput');
    const camInput    = document.getElementById('chequeCameraInput');
    const btnCamera   = document.getElementById('btnChequeCamera');
    const imgWrap     = document.getElementById('chequeImagePreviewWrap');
    const imgPrev    = document.getElementById('chequeImagePreview');
    const imgLink    = document.getElementById('chequeImageLink');
    const btnExtract = document.getElementById('btnExtractCheque');
    const ocrStatus  = document.getElementById('ocrStatusMsg');
    const indianBanksCatalog = <?= json_encode(array_map(static fn($b) => [
        'bank_name'  => (string) ($b['bank_name'] ?? ''),
        'short_code' => (string) ($b['short_code'] ?? ''),
    ], $indian_banks ?? [])) ?>;

    const ifscBankMap = {
        'SBIN': 'State Bank of India',
        'HDFC': 'HDFC Bank',
        'ICIC': 'ICICI Bank',
        'UTIB': 'Axis Bank',
        'KKBK': 'Kotak Mahindra Bank',
        'KVBL': 'Karur Vysya Bank',
        'CIUB': 'City Union Bank',
        'TMBL': 'Tamilnad Mercantile Bank',
        'IDIB': 'Indian Bank',
        'IOBA': 'Indian Overseas Bank',
        'CNRB': 'Canara Bank',
        'BARB': 'Bank of Baroda',
        'PUNB': 'Punjab National Bank',
        'UBIN': 'Union Bank of India',
        'FDRL': 'Federal Bank',
        'SIBL': 'South Indian Bank',
        'INDB': 'IndusInd Bank',
        'IBKL': 'IDBI Bank',
        'YESB': 'Yes Bank',
        'IDFB': 'IDFC First Bank',
        'BKID': 'Bank of India',
        'CBIN': 'Central Bank of India',
        'UCBA': 'UCO Bank',
        'MAHB': 'Bank of Maharashtra',
        'PSIB': 'Punjab & Sind Bank',
        'BDBL': 'Bandhan Bank',
        'RATN': 'RBL Bank',
        'KARB': 'Karnataka Bank',
        'CSBK': 'CSB Bank',
        'DLXB': 'Dhanlaxmi Bank',
        'DBSS': 'DBS Bank India',
        'ESFB': 'Equitas Small Finance Bank',
        'AUBL': 'AU Small Finance Bank',
        'UJVN': 'Ujjivan Small Finance Bank',
        'ESMF': 'ESAF Small Finance Bank',
        'SCBL': 'Standard Chartered Bank',
        'HSBC': 'HSBC Bank',
        'CITI': 'Citibank',
        'DEUT': 'Deutsche Bank',
        'SRCB': 'Saraswat Co-operative Bank',
    };

    function preprocessChequeImage(imageSrc, cropRect = null, rotateDeg = 0) {
        return new Promise((resolve) => {
            const img = new Image();
            if (!/^blob:|^data:/i.test(imageSrc)) {
                img.crossOrigin = 'anonymous';
            }
            img.onload = function() {
                const srcW = img.naturalWidth || img.width;
                const srcH = img.naturalHeight || img.height;
                if (!srcW || !srcH) return resolve(imageSrc);

                // Mobile portrait photo of landscape cheque -> rotate to landscape
                let rot = rotateDeg;
                if (rot === 0 && srcH > srcW * 1.15) {
                    rot = 90;
                }

                const tempCanvas = document.createElement('canvas');
                const rotRad = (rot * Math.PI) / 180;
                const landW = (rot === 90 || rot === 270) ? srcH : srcW;
                const landH = (rot === 90 || rot === 270) ? srcW : srcH;
                tempCanvas.width = landW;
                tempCanvas.height = landH;
                const tctx = tempCanvas.getContext('2d');
                tctx.translate(landW / 2, landH / 2);
                tctx.rotate(rotRad);
                tctx.drawImage(img, -srcW / 2, -srcH / 2);

                const rx = cropRect ? cropRect.x : 0;
                const ry = cropRect ? cropRect.y : 0;
                const rw = cropRect ? cropRect.w : 1;
                const rh = cropRect ? cropRect.h : 1;

                const sx = Math.floor(landW * rx);
                const sy = Math.floor(landH * ry);
                const sw = Math.max(1, Math.floor(landW * rw));
                const sh = Math.max(1, Math.floor(landH * rh));

                const targetW = cropRect ? Math.min(1400, Math.max(sw * 2, 900)) : Math.min(1800, Math.max(landW, 1300));
                const scale = targetW / sw;
                const targetH = Math.max(1, Math.round(sh * scale));

                const canvas = document.createElement('canvas');
                canvas.width = targetW;
                canvas.height = targetH;
                const ctx = canvas.getContext('2d');
                ctx.drawImage(tempCanvas, sx, sy, sw, sh, 0, 0, targetW, targetH);

                // Integral-image adaptive thresholding to remove mobile camera shadows & uneven lighting
                const imgData = ctx.getImageData(0, 0, targetW, targetH);
                const d = imgData.data;
                const total = targetW * targetH;
                const gray = new Uint8Array(total);
                for (let i = 0, p = 0; i < total; i++, p += 4) {
                    gray[i] = Math.round(0.299 * d[p] + 0.587 * d[p + 1] + 0.114 * d[p + 2]);
                }

                const integral = new Uint32Array(total);
                for (let y = 0; y < targetH; y++) {
                    let rowSum = 0;
                    const rowOffset = y * targetW;
                    for (let x = 0; x < targetW; x++) {
                        rowSum += gray[rowOffset + x];
                        integral[rowOffset + x] = (y > 0 ? integral[(y - 1) * targetW + x] : 0) + rowSum;
                    }
                }

                const radius = Math.max(12, Math.round(targetW / 45));
                const thresholdBias = 10;
                for (let y = 0; y < targetH; y++) {
                    const y1 = Math.max(0, y - radius);
                    const y2 = Math.min(targetH - 1, y + radius);
                    const rowOffset = y * targetW;
                    for (let x = 0; x < targetW; x++) {
                        const x1 = Math.max(0, x - radius);
                        const x2 = Math.min(targetW - 1, x + radius);
                        const count = (x2 - x1 + 1) * (y2 - y1 + 1);
                        const sum = integral[y2 * targetW + x2]
                            - (y1 > 0 ? integral[(y1 - 1) * targetW + x2] : 0)
                            - (x1 > 0 ? integral[y2 * targetW + (x1 - 1)] : 0)
                            + (y1 > 0 && x1 > 0 ? integral[(y1 - 1) * targetW + (x1 - 1)] : 0);
                        const localMean = sum / count;
                        const val = gray[rowOffset + x] < (localMean - thresholdBias) ? 0 : 255;
                        const p = (rowOffset + x) * 4;
                        d[p] = d[p + 1] = d[p + 2] = val;
                    }
                }

                ctx.putImageData(imgData, 0, 0);
                resolve(canvas.toDataURL('image/png'));
            };
            img.onerror = () => resolve(imageSrc);
            img.src = imageSrc;
        });
    }

    function parseChequeOcrText(rawText, micrText = '') {
        const text = (rawText || '').replace(/\r/g, '\n');
        const combined = text + '\n' + (micrText || '');
        const upper = combined.toUpperCase();
        const found = { bank: '', chequeNo: '', date: '', amount: '' };

        // 1. Match Bank via IFSC code prefix (e.g. SBIN0..., KVBL0..., HDFC0...)
        const ifscMatch = upper.match(/\b([A-Z]{4})0[A-Z0-9]{6}\b/);
        if (ifscMatch && ifscBankMap[ifscMatch[1]]) {
            found.bank = ifscBankMap[ifscMatch[1]];
        }

        // Fallback: Match Bank Name or Short Code against Indian Banks catalog
        if (!found.bank) {
            for (const b of indianBanksCatalog) {
                const bUpper = b.bank_name.toUpperCase();
                if (bUpper && upper.includes(bUpper)) {
                    found.bank = b.bank_name;
                    break;
                }
            }
        }
        if (!found.bank) {
            for (const b of indianBanksCatalog) {
                const core = b.bank_name.toUpperCase().replace(/\b(BANK|OF|INDIA|LIMITED|LTD)\b/g, ' ').replace(/\s+/g, ' ').trim();
                if (core.length >= 4 && upper.includes(core)) {
                    found.bank = b.bank_name;
                    break;
                }
            }
        }
        if (!found.bank) {
            for (const b of indianBanksCatalog) {
                const code = b.short_code.toUpperCase().trim();
                if (code.length >= 3 && new RegExp('\\b' + code.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '\\b').test(upper)) {
                    found.bank = b.bank_name;
                    break;
                }
            }
        }

        // 2. Match 6-digit Cheque Number (prefer MICR strip first, then full text)
        const micrSource = micrText || text;
        const micrMatch = micrSource.match(/(?:^|[^\d])(\d{6})[^\d]{1,6}\d{6,9}/);
        if (micrMatch) {
            found.chequeNo = micrMatch[1];
        } else {
            const lines = micrSource.split('\n').map(l => l.trim()).filter(Boolean);
            for (let i = lines.length - 1; i >= 0; i--) {
                const m = lines[i].match(/\b(\d{6})\b/);
                if (m) {
                    found.chequeNo = m[1];
                    break;
                }
            }
        }

        // 3. Match Cheque Date (DD/MM/YYYY, DD-MM-YYYY, DD MM YYYY, or 8-digit CTS boxes DDMMYYYY)
        const dateSepMatch = text.match(/\b(0?[1-9]|[12]\d|3[01])\s*[\/\-. ]\s*(0?[1-9]|1[0-2])\s*[\/\-. ]\s*(20[1-3]\d)\b/);
        if (dateSepMatch) {
            const dd = dateSepMatch[1].padStart(2, '0');
            const mm = dateSepMatch[2].padStart(2, '0');
            found.date = `${dateSepMatch[3]}-${mm}-${dd}`;
        } else {
            const compactDate = text.match(/\b(0[1-9]|[12]\d|3[01])(0[1-9]|1[0-2])(20[1-3]\d)\b/);
            if (compactDate) {
                found.date = `${compactDate[3]}-${compactDate[2]}-${compactDate[1]}`;
            }
        }

        // 4. Match Amount (Rs / INR / ₹ / ** prefix, /- suffix, or Indian comma-formatted decimal)
        const amtMatch = text.match(/(?:RS\.?|INR|₹|¥|\*\*)\s*([\d,]+(?:\.\d{1,2})?)/i)
            || text.match(/\b([\d,]{3,}(?:\.\d{1,2})?)\s*\/[-=]/i)
            || text.match(/\b(\d{1,3}(?:,\d{2,3})+\.\d{2})\b/);
        if (amtMatch) {
            const num = parseFloat(amtMatch[1].replace(/,/g, ''));
            if (!isNaN(num) && num > 0) {
                found.amount = num.toFixed(2);
            }
        }

        return found;
    }

    let ocrRunning = false;

    async function runChequeOcr(imageSrc) {
        if (!imageSrc || ocrRunning) return;
        ocrRunning = true;
        if (btnExtract) btnExtract.disabled = true;
        const debugWrap = document.getElementById('ocrDebugWrap');
        const debugText = document.getElementById('ocrDebugText');
        if (ocrStatus) {
            ocrStatus.className = 'small text-primary mt-1';
            ocrStatus.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Reading cheque details...';
        }

        try {
            // 1. Try server-side Gemini Vision API if GEMINI_API_KEY is configured
            const currentFile = imgInput && imgInput.files && imgInput.files[0] ? imgInput.files[0] : null;
            if (currentFile) {
                try {
                    const fd = new FormData();
                    fd.append('cheque_image', currentFile);
                    const csrfInput = document.querySelector('input[name="<?= csrf_token() ?>"]');
                    if (csrfInput) fd.append(csrfInput.name, csrfInput.value);

                    const apiRes = await fetch('<?= site_url('cheque_deposits/extract-ocr') ?>', {
                        method: 'POST',
                        body: fd,
                    });
                    if (apiRes.ok) {
                        const apiJson = await apiRes.json();
                        if (apiJson && apiJson.mode === 'gemini' && apiJson.data) {
                            const d = apiJson.data;
                            const filled = [];
                            if (d.bank_name) { setBankValue(d.bank_name); filled.push('Bank'); }
                            if (d.cheque_number) { document.getElementById('chequeNumberInput').value = d.cheque_number; filled.push('Cheque #'); }
                            if (d.cheque_date) { document.getElementById('chequeDateInput').value = d.cheque_date; filled.push('Date'); }
                            if (d.amount) { document.getElementById('amountInput').value = d.amount; filled.push('Amount'); }
                            if (ocrStatus) {
                                ocrStatus.className = 'small text-success mt-1';
                                ocrStatus.innerHTML = '<i class="fas fa-check-circle me-1"></i> Extracted (AI): <strong>' + (filled.join(', ') || 'Done') + '</strong> (please verify).';
                            }
                            return;
                        }
                    }
                } catch (e) {}
            }

            if (typeof Tesseract === 'undefined') return;
            const worker = await Tesseract.createWorker('eng');

            async function scanOrientation(rotDeg) {
                const [fullImg, dateImg, amtImg, micrImg] = await Promise.all([
                    preprocessChequeImage(imageSrc, null, rotDeg),
                    preprocessChequeImage(imageSrc, { x: 0.55, y: 0.0, w: 0.45, h: 0.30 }, rotDeg),
                    preprocessChequeImage(imageSrc, { x: 0.58, y: 0.25, w: 0.42, h: 0.40 }, rotDeg),
                    preprocessChequeImage(imageSrc, { x: 0.0, y: 0.65, w: 1.0, h: 0.35 }, rotDeg),
                ]);
                await worker.setParameters({ tessedit_pageseg_mode: '11', tessedit_char_whitelist: '' });
                const fullRes = await worker.recognize(fullImg);

                await worker.setParameters({ tessedit_pageseg_mode: '6', tessedit_char_whitelist: '0123456789/- ' });
                const dateRes = await worker.recognize(dateImg);

                await worker.setParameters({ tessedit_pageseg_mode: '6', tessedit_char_whitelist: '0123456789.,/- ' });
                const amtRes = await worker.recognize(amtImg);

                await worker.setParameters({ tessedit_pageseg_mode: '6', tessedit_char_whitelist: '0123456789 ' });
                const micrRes = await worker.recognize(micrImg);

                const fullTxt = fullRes?.data?.text || '';
                const dateTxt = dateRes?.data?.text || '';
                const amtTxt  = amtRes?.data?.text || '';
                const micrTxt = micrRes?.data?.text || '';

                const parsed = parseChequeOcrText(fullTxt + '\n' + dateTxt + '\n' + amtTxt, micrTxt);
                return { fullTxt, dateTxt, amtTxt, micrTxt, parsed };
            }

            let best = await scanOrientation(0);
            const countFound = (p) => [p.bank, p.chequeNo, p.date, p.amount].filter(Boolean).length;
            if (countFound(best.parsed) === 0) {
                const imgDims = await new Promise((res) => {
                    const im = new Image();
                    im.onload = () => res({ w: im.naturalWidth, h: im.naturalHeight });
                    im.onerror = () => res({ w: 1, h: 1 });
                    im.src = imageSrc;
                });
                const altRot = imgDims.h > imgDims.w * 1.15 ? 270 : 180;
                const alt = await scanOrientation(altRot);
                if (countFound(alt.parsed) > countFound(best.parsed) || alt.fullTxt.length > best.fullTxt.length) {
                    best = alt;
                }
            }

            await worker.terminate();

            if (debugWrap && debugText) {
                debugText.textContent = [
                    best.fullTxt.trim(),
                    '--- DATE ZONE ---\n' + best.dateTxt.trim(),
                    '--- AMOUNT ZONE ---\n' + best.amtTxt.trim(),
                    '--- MICR ZONE ---\n' + best.micrTxt.trim(),
                ].join('\n\n') || '(No text detected)';
                debugWrap.classList.remove('d-none');
            }

            const parsed = best.parsed;
            const filled = [];

            if (parsed.bank) {
                setBankValue(parsed.bank);
                filled.push('Bank');
            }
            if (parsed.chequeNo) {
                document.getElementById('chequeNumberInput').value = parsed.chequeNo;
                filled.push('Cheque #');
            }
            if (parsed.date) {
                document.getElementById('chequeDateInput').value = parsed.date;
                filled.push('Date');
            }
            if (parsed.amount) {
                document.getElementById('amountInput').value = parsed.amount;
                filled.push('Amount');
            }

            if (ocrStatus) {
                if (filled.length > 0) {
                    ocrStatus.className = 'small text-success mt-1';
                    ocrStatus.innerHTML = '<i class="fas fa-check-circle me-1"></i> Extracted: <strong>' + filled.join(', ') + '</strong> (please verify).';
                } else {
                    ocrStatus.className = 'small text-warning mt-1';
                    ocrStatus.innerHTML = '<i class="fas fa-exclamation-circle me-1"></i> Could not auto-detect fields cleanly. Please enter manually.';
                }
            }
        } catch (err) {
            if (ocrStatus) {
                ocrStatus.className = 'small text-danger mt-1';
                ocrStatus.textContent = 'OCR failed on this image. Please enter details manually.';
            }
        } finally {
            ocrRunning = false;
            if (btnExtract) btnExtract.disabled = false;
        }
    }

    function handleSelectedChequeFile(file) {
        if (!file) return;
        const url = URL.createObjectURL(file);
        imgPrev.src = url;
        if (imgLink) imgLink.href = url;
        imgWrap.classList.remove('d-none');
        runChequeOcr(url);
    }

    if (imgInput && imgWrap && imgPrev) {
        imgInput.addEventListener('change', function() {
            const file = this.files && this.files[0];
            handleSelectedChequeFile(file);
        });
    }

    if (btnCamera && camInput && imgInput) {
        btnCamera.addEventListener('click', function() {
            camInput.click();
        });
        camInput.addEventListener('change', function() {
            const file = this.files && this.files[0];
            if (!file) return;
            try {
                const dt = new DataTransfer();
                dt.items.add(file);
                imgInput.files = dt.files;
            } catch (e) {}
            handleSelectedChequeFile(file);
        });
    }

    if (btnExtract && imgPrev) {
        btnExtract.addEventListener('click', function() {
            if (imgPrev.src) {
                runChequeOcr(imgPrev.src);
            }
        });
    }
});
</script>
<?= $this->endSection() ?>
