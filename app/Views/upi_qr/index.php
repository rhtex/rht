<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-3 align-items-center">
    <div class="col-sm-8">
        <h1 class="m-0"><i class="fas fa-qrcode text-primary me-2"></i>UPI QR</h1>
        <div class="text-muted small">Generate and save UPI payment QR codes for your bank accounts with optional amount, description, and reference</div>
    </div>
    <div class="col-sm-4 text-end">
        <a href="<?= site_url('bank_accounts') ?>" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-university me-1"></i> Bank Accounts
        </a>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-1"></i> <?= esc(session()->getFlashdata('success')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-triangle me-1"></i> <?= esc(session()->getFlashdata('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <!-- Left: Generator & Save Form -->
    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-2">
                <strong><i class="fas fa-sliders-h text-primary me-1"></i> Create UPI QR</strong>
            </div>
            <div class="card-body">
                <form action="<?= site_url('upi_qr/save') ?>" method="post" id="upiQrForm">
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="uqBankSelect" class="form-label small fw-semibold mb-1">Bank Account</label>
                            <select name="bank_account_id" id="uqBankSelect" class="form-select form-select-sm no-select2">
                                <option value="">-- Select Bank Account (or enter UPI ID manually) --</option>
                                <?php foreach ($accounts as $acc): ?>
                                    <?php
                                        $sel = isset($previewRow['bank_account_id']) && (int) $previewRow['bank_account_id'] === (int) $acc['id'];
                                        $accLabel = ($acc['account_name'] ?: $acc['bank_name']) . ' (' . $acc['bank_name'] . ' - ' . substr((string) $acc['account_number'], -4) . ')';
                                        if (!empty($acc['upi_id'])) {
                                            $accLabel .= ' [' . $acc['upi_id'] . ']';
                                        }
                                    ?>
                                    <option value="<?= (int) $acc['id'] ?>"
                                        data-upi="<?= esc($acc['upi_id'] ?? '') ?>"
                                        data-name="<?= esc($acc['account_name'] ?: $companyName) ?>"
                                        <?= $sel ? 'selected' : '' ?>>
                                        <?= esc($accLabel) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="uqUpiId" class="form-label small fw-semibold mb-1">UPI ID (VPA) <span class="text-danger">*</span></label>
                            <input type="text" name="upi_id" id="uqUpiId" class="form-control form-control-sm" placeholder="e.g. rhtex@cub" maxlength="100"
                                value="<?= esc(old('upi_id', $previewRow['upi_id'] ?? '')) ?>" required>
                            <div class="form-check mt-1">
                                <input class="form-check-input" type="checkbox" name="save_upi_to_bank" value="1" id="uqSaveUpiToBank">
                                <label class="form-check-label small text-muted" for="uqSaveUpiToBank">Save this UPI ID to selected Bank Account</label>
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="uqPayeeName" class="form-label small fw-semibold mb-1">Payee Name <span class="text-danger">*</span></label>
                            <input type="text" name="payee_name" id="uqPayeeName" class="form-control form-control-sm" maxlength="150"
                                value="<?= esc(old('payee_name', $previewRow['payee_name'] ?? $companyName)) ?>" required>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="uqAmount" class="form-label small fw-semibold mb-1">Amount (&#8377;)</label>
                            <input type="number" step="0.01" min="0" name="amount" id="uqAmount" class="form-control form-control-sm" placeholder="Optional (Open amount)"
                                value="<?= esc(old('amount', isset($previewRow['amount']) && $previewRow['amount'] !== null ? number_format((float) $previewRow['amount'], 2, '.', '') : '')) ?>">
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="uqTrRef" class="form-label small fw-semibold mb-1">Reference / Invoice #</label>
                            <input type="text" name="tr_ref" id="uqTrRef" class="form-control form-control-sm" maxlength="60" placeholder="Optional"
                                value="<?= esc(old('tr_ref', $previewRow['tr_ref'] ?? '')) ?>">
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="uqDesc" class="form-label small fw-semibold mb-1">Description / Note</label>
                            <input type="text" name="description" id="uqDesc" class="form-control form-control-sm" maxlength="150" placeholder="e.g. Saree Payment"
                                value="<?= esc(old('description', $previewRow['description'] ?? '')) ?>">
                        </div>

                        <div class="col-12 d-flex flex-wrap gap-2 pt-2">
                            <button type="button" class="btn btn-primary btn-sm" id="uqGenerateBtn">
                                <i class="fas fa-qrcode me-1"></i> Generate Preview
                            </button>
                            <button type="submit" class="btn btn-success btn-sm">
                                <i class="fas fa-save me-1"></i> Save QR
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Right: Live QR Preview -->
    <div class="col-12 col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                <strong><i class="fas fa-eye text-success me-1"></i> QR Preview</strong>
                <div class="d-flex gap-1" id="uqPreviewActions" style="<?= $previewRow ? '' : 'display:none!important;' ?>">
                    <a href="#" id="uqDownloadBtn" class="btn btn-xs btn-sm btn-outline-secondary py-0 px-2" download="upi-qr.png">
                        <i class="fas fa-download me-1"></i> PNG
                    </a>
                    <button type="button" id="uqCopyUriBtn" class="btn btn-xs btn-sm btn-outline-primary py-0 px-2">
                        <i class="far fa-copy me-1"></i> Copy Link
                    </button>
                    <?php if ($previewRow): ?>
                        <a href="<?= site_url('upi_qr/print/' . $previewRow['id']) ?>" target="_blank" id="uqPrintLink" class="btn btn-xs btn-sm btn-outline-dark py-0 px-2">
                            <i class="fas fa-print me-1"></i> Print
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-body d-flex flex-column align-items-center justify-content-center text-center">
                <div id="uqEmptyPreview" class="text-muted py-4 <?= $previewRow ? 'd-none' : '' ?>">
                    <i class="fas fa-qrcode fa-3x mb-2 opacity-25"></i>
                    <div class="fw-semibold">No QR Generated Yet</div>
                    <div class="small">Select a bank account or enter a UPI ID and click <strong>Generate Preview</strong>.</div>
                </div>
                <div id="uqLivePreview" class="<?= $previewRow ? '' : 'd-none' ?> w-100">
                    <div class="p-3 border rounded bg-white d-inline-block mb-2">
                        <img id="uqQrImg" src="<?= $previewRow ? esc($previewRow['qr_data_uri']) : '' ?>" alt="UPI QR" style="width: 220px; height: 220px; image-rendering: pixelated;">
                    </div>
                    <div class="fw-bold fs-6" id="uqPrevPayee"><?= esc($previewRow['payee_name'] ?? '') ?></div>
                    <div class="small text-muted" id="uqPrevUpi"><?= esc($previewRow['upi_id'] ?? '') ?></div>
                    <div class="fw-bold text-success mt-1" id="uqPrevAmount">
                        <?php if ($previewRow && $previewRow['amount'] !== null && (float) $previewRow['amount'] > 0): ?>
                            &#8377;<?= number_format((float) $previewRow['amount'], 2) ?>
                        <?php elseif ($previewRow): ?>
                            Open Amount
                        <?php endif; ?>
                    </div>
                    <div class="small text-secondary" id="uqPrevDesc"><?= esc($previewRow['description'] ?? '') ?></div>
                    <div class="mt-2">
                        <code class="small d-block text-truncate" style="max-width: 100%;" id="uqPrevUri"><?= esc($previewRow['upi_uri'] ?? '') ?></code>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Saved UPI QRs -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
        <strong><i class="fas fa-history text-secondary me-1"></i> Saved UPI QRs (<?= count($saved) ?>)</strong>
    </div>
    <div class="card-body p-0">
        <?php if (empty($saved)): ?>
            <div class="text-center text-muted py-4">No saved UPI QRs yet. Create one above and click <strong>Save QR</strong>.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 70px;">QR</th>
                            <th>Bank Account</th>
                            <th>UPI ID / Payee</th>
                            <th class="text-end">Amount</th>
                            <th>Description / Ref</th>
                            <th>Created</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($saved as $r): ?>
                            <tr>
                                <td>
                                    <img src="<?= esc($r['qr_data_uri']) ?>" alt="QR" style="width: 48px; height: 48px; image-rendering: pixelated;" class="border rounded bg-white p-1">
                                </td>
                                <td>
                                    <?php if (!empty($r['bank_name'])): ?>
                                        <div class="fw-semibold"><?= esc($r['account_name'] ?: $r['bank_name']) ?></div>
                                        <div class="text-muted"><?= esc($r['bank_name']) ?> &middot; <?= esc(substr((string) $r['account_number'], -4)) ?></div>
                                    <?php else: ?>
                                        <span class="text-muted">Manual UPI</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= esc($r['upi_id']) ?></div>
                                    <div class="text-muted"><?= esc($r['payee_name']) ?></div>
                                </td>
                                <td class="text-end fw-bold">
                                    <?= ($r['amount'] !== null && (float) $r['amount'] > 0) ? '&#8377;' . number_format((float) $r['amount'], 2) : '<span class="badge bg-light text-dark border">Open</span>' ?>
                                </td>
                                <td>
                                    <div><?= !empty($r['description']) ? esc($r['description']) : '<span class="text-muted">-</span>' ?></div>
                                    <?php if (!empty($r['tr_ref'])): ?>
                                        <div class="text-muted">Ref: <?= esc($r['tr_ref']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted"><?= !empty($r['created_at']) ? esc(date('d M Y, h:i A', strtotime($r['created_at']))) : '-' ?></td>
                                <td class="text-end text-nowrap">
                                    <a href="<?= esc($r['qr_data_uri']) ?>" download="upi-qr-<?= (int) $r['id'] ?>.png" class="btn btn-sm btn-outline-secondary" title="Download PNG">
                                        <i class="fas fa-download"></i>
                                    </a>
                                    <a href="<?= site_url('upi_qr/print/' . $r['id']) ?>" target="_blank" class="btn btn-sm btn-outline-dark" title="Print QR Card">
                                        <i class="fas fa-print"></i>
                                    </a>
                                    <form action="<?= site_url('upi_qr/delete/' . $r['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Delete this saved UPI QR?');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
(function() {
    const bankSel     = document.getElementById('uqBankSelect');
    const upiInput    = document.getElementById('uqUpiId');
    const payeeInput  = document.getElementById('uqPayeeName');
    const amountInput = document.getElementById('uqAmount');
    const descInput   = document.getElementById('uqDesc');
    const refInput    = document.getElementById('uqTrRef');
    const genBtn      = document.getElementById('uqGenerateBtn');
    const emptyBox    = document.getElementById('uqEmptyPreview');
    const liveBox     = document.getElementById('uqLivePreview');
    const actionsBox  = document.getElementById('uqPreviewActions');
    const qrImg       = document.getElementById('uqQrImg');
    const dlBtn       = document.getElementById('uqDownloadBtn');
    const copyBtn     = document.getElementById('uqCopyUriBtn');

    if (bankSel) {
        bankSel.addEventListener('change', function() {
            const opt = bankSel.options[bankSel.selectedIndex];
            if (!opt) return;
            const bankUpi  = opt.getAttribute('data-upi') || '';
            const bankName = opt.getAttribute('data-name') || '';
            if (bankUpi && upiInput) upiInput.value = bankUpi;
            if (bankName && payeeInput && !payeeInput.dataset.touched) payeeInput.value = bankName;
        });
    }

    if (payeeInput) {
        payeeInput.addEventListener('input', function() { payeeInput.dataset.touched = '1'; });
    }

    async function generateQr() {
        const params = new URLSearchParams({
            upi_id: upiInput ? upiInput.value.trim() : '',
            payee_name: payeeInput ? payeeInput.value.trim() : '',
            amount: amountInput ? amountInput.value.trim() : '',
            description: descInput ? descInput.value.trim() : '',
            tr_ref: refInput ? refInput.value.trim() : ''
        });

        try {
            const res = await fetch('<?= site_url('upi_qr/generate') ?>?' + params.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                alert(data.error || 'Could not generate UPI QR.');
                return;
            }

            if (qrImg) qrImg.src = data.qr_data_uri;
            if (dlBtn) {
                dlBtn.href = data.qr_data_uri;
                dlBtn.download = 'upi-' + (data.upi_id || 'qr').replace(/[^a-zA-Z0-9_-]/g, '_') + '.png';
            }
            document.getElementById('uqPrevPayee').textContent = data.payee_name || '';
            document.getElementById('uqPrevUpi').textContent   = data.upi_id || '';
            document.getElementById('uqPrevAmount').textContent = (data.amount && data.amount > 0)
                ? ('₹' + Number(data.amount).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }))
                : 'Open Amount';
            document.getElementById('uqPrevDesc').textContent = data.description || '';
            document.getElementById('uqPrevUri').textContent  = data.upi_uri || '';

            if (emptyBox) emptyBox.classList.add('d-none');
            if (liveBox) liveBox.classList.remove('d-none');
            if (actionsBox) actionsBox.setAttribute('style', '');
        } catch (err) {
            alert('Error generating QR: ' + err.message);
        }
    }

    if (genBtn) genBtn.addEventListener('click', generateQr);

    if (copyBtn) {
        copyBtn.addEventListener('click', function() {
            const uri = document.getElementById('uqPrevUri').textContent.trim();
            if (!uri) return;
            navigator.clipboard.writeText(uri).then(function() {
                const orig = copyBtn.innerHTML;
                copyBtn.innerHTML = '<i class="fas fa-check me-1"></i> Copied';
                setTimeout(function() { copyBtn.innerHTML = orig; }, 1500);
            });
        });
    }
})();
</script>
<?= $this->endSection() ?>
