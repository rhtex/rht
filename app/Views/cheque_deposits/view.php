<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><!-- Link Invoice / Payment Modal (after Cleared) -->
<div class="modal fade" id="linkPaymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-link me-2"></i> Link Invoice / Payment for Cheque #<?= esc($deposit['cheque_number']) ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <ul class="nav nav-tabs mb-3" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabCreateInvPayment" type="button" role="tab">
                            <i class="fas fa-file-invoice-dollar me-1"></i> Apply to Invoice (Create Payment)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabExistingPayment" type="button" role="tab">
                            <i class="fas fa-receipt me-1"></i> Link Existing Payment
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="tabCreateInvPayment" role="tabpanel">
                        <form method="post" action="<?= site_url('cheque_deposits/link-payment/' . $deposit['id']) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="link_mode" value="invoice">
                            <?php if (empty($open_invoices)): ?>
                                <div class="alert alert-info mb-0">No unpaid invoices found for <?= esc($deposit['customer_name'] ?? 'this customer') ?>. You can link an existing payment from the second tab.</div>
                            <?php else: ?>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Select Open Invoice <span class="text-danger">*</span></label>
                                    <select name="invoice_id" id="linkInvoiceSelect" class="form-select" required>
                                        <option value="">-- Select Invoice --</option>
                                        <?php foreach ($open_invoices as $inv): ?>
                                            <option value="<?= (int) $inv['id'] ?>" data-balance="<?= (float) $inv['balance'] ?>">
                                                <?= esc($inv['invoice_number']) ?> | <?= date('d M Y', strtotime($inv['invoice_date'])) ?> | Total: ₹<?= number_format((float) $inv['total_amount'], 2) ?> | Balance: ₹<?= number_format((float) $inv['balance'], 2) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Payment Amount (₹) <span class="text-danger">*</span></label>
                                        <input type="number" step="0.01" min="0.01" name="amount" id="linkPaymentAmount" class="form-control fw-bold text-end" value="<?= esc($deposit['amount']) ?>" required>
                                        <div class="form-text">Cheque amount: ₹<?= format_inr((float) $deposit['amount']) ?></div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Payment Date <span class="text-danger">*</span></label>
                                        <input type="date" name="payment_date" class="form-control" value="<?= esc(!empty($deposit['deposit_date']) ? $deposit['deposit_date'] : date('Y-m-d')) ?>" required>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-check me-1"></i> Create Payment &amp; Link</button>
                                </div>
                            <?php endif; ?>
                        </form>
                    </div>

                    <div class="tab-pane fade" id="tabExistingPayment" role="tabpanel">
                        <form method="post" action="<?= site_url('cheque_deposits/link-payment/' . $deposit['id']) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="link_mode" value="existing">
                            <?php if (empty($customer_payments)): ?>
                                <div class="alert alert-info mb-0">No existing payments found for <?= esc($deposit['customer_name'] ?? 'this customer') ?>.</div>
                            <?php else: ?>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Select Customer Payment <span class="text-danger">*</span></label>
                                    <select name="invoice_payment_id" class="form-select" required>
                                        <option value="">-- Select Payment --</option>
                                        <?php foreach ($customer_payments as $cp): ?>
                                            <option value="<?= (int) $cp['id'] ?>">
                                                <?= esc($cp['payment_number']) ?> | <?= date('d M Y', strtotime($cp['payment_date'])) ?> | <?= esc($cp['payment_mode']) ?> | ₹<?= number_format((float) $cp['amount'], 2) ?><?= !empty($cp['invoice_number']) ? ' (' . esc($cp['invoice_number']) . ')' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="text-end">
                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-link me-1"></i> Link Selected Payment</button>
                                </div>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Confirm Cheque Image Upload Modal -->
<div class="modal fade" id="chequePhotoConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white py-2">
                <h6 class="modal-title mb-0"><i class="fas fa-camera me-2"></i>Confirm Cheque Photo Upload</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <p class="small text-muted mb-2">Please review the captured cheque image before uploading:</p>
                <img id="chequeConfirmPreviewImg" src="" alt="Cheque Preview" class="img-fluid img-thumbnail mb-2" style="max-height: 260px;">
                <div class="small text-secondary fw-semibold" id="chequeConfirmFileName"></div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" id="chequeConfirmRetakeBtn" data-bs-dismiss="modal">
                    <i class="fas fa-redo me-1"></i> Retake / Cancel
                </button>
                <button type="button" class="btn btn-sm btn-success fw-semibold" id="chequeConfirmSubmitBtn">
                    <i class="fas fa-check-circle me-1"></i> Confirm &amp; Upload
                </button>
            </div>
        </div>
    </div>
</div>
<input type="file" id="sharedChallanCameraInput" class="d-none" accept="image/*" capture="environment">

<script>
document.addEventListener('DOMContentLoaded', function() {
    const invSel = document.getElementById('linkInvoiceSelect');
    const amtInp = document.getElementById('linkPaymentAmount');
    const chequeAmt = <?= (float) $deposit['amount'] ?>;
    if (invSel && amtInp) {
        invSel.addEventListener('change', function() {
            const opt = this.options[this.selectedIndex];
            const bal = opt ? parseFloat(opt.getAttribute('data-balance') || '0') : 0;
            if (bal > 0) {
                amtInp.value = Math.min(chequeAmt, bal).toFixed(2);
            }
        });
    }

    // Cheque Image Camera + Confirmation before Upload
    const chequeUploadForm = document.getElementById('chequeUploadForm');
    const chequeFileInput  = document.getElementById('viewChequeImageInput');
    const chequeCamBtn     = document.getElementById('btnViewChequeCamera');
    const chequeCamInput   = document.getElementById('viewChequeCameraInput');
    const confirmModalEl   = document.getElementById('chequePhotoConfirmModal');
    const confirmImg       = document.getElementById('chequeConfirmPreviewImg');
    const confirmName      = document.getElementById('chequeConfirmFileName');
    const confirmSubmitBtn = document.getElementById('chequeConfirmSubmitBtn');
    const confirmRetakeBtn = document.getElementById('chequeConfirmRetakeBtn');
    let confirmedUpload = false;

    function openChequeConfirm(file) {
        if (!file || !confirmModalEl) return;
        const reader = new FileReader();
        reader.onload = function(e) {
            confirmImg.src = e.target.result;
            confirmName.textContent = file.name + ' (' + Math.round(file.size / 1024) + ' KB)';
            bootstrap.Modal.getOrCreateInstance(confirmModalEl).show();
        };
        reader.readAsDataURL(file);
    }

    if (chequeCamBtn && chequeCamInput) {
        chequeCamBtn.addEventListener('click', function() {
            chequeCamInput.value = '';
            chequeCamInput.click();
        });
        chequeCamInput.addEventListener('change', function() {
            if (!this.files || !this.files.length) return;
            const file = this.files[0];
            try {
                const dt = new DataTransfer();
                dt.items.add(file);
                chequeFileInput.files = dt.files;
            } catch (e) {
                chequeFileInput.removeAttribute('name');
                this.setAttribute('name', 'cheque_image');
            }
            openChequeConfirm(file);
        });
    }

    if (chequeUploadForm && chequeFileInput) {
        chequeUploadForm.addEventListener('submit', function(e) {
            if (confirmedUpload) {
                confirmedUpload = false;
                return true;
            }
            const activeFile = (chequeFileInput.files && chequeFileInput.files[0])
                || (chequeCamInput && chequeCamInput.files && chequeCamInput.files[0]);
            if (activeFile) {
                e.preventDefault();
                openChequeConfirm(activeFile);
            }
        });
    }

    if (confirmSubmitBtn && chequeUploadForm) {
        confirmSubmitBtn.addEventListener('click', function() {
            confirmedUpload = true;
            bootstrap.Modal.getOrCreateInstance(confirmModalEl).hide();
            chequeUploadForm.submit();
        });
    }

    if (confirmRetakeBtn) {
        confirmRetakeBtn.addEventListener('click', function() {
            if (chequeFileInput) chequeFileInput.value = '';
            if (chequeCamInput) chequeCamInput.value = '';
        });
    }

    // Deposit Challan Camera capture + inline preview
    const sharedCam = document.getElementById('sharedChallanCameraInput');
    let activeTargetId = null;
    let activePreviewId = null;

    function previewChallan(file, previewId) {
        const wrap = document.getElementById(previewId);
        if (!wrap || !file) return;
        const img = wrap.querySelector('img');
        const reader = new FileReader();
        reader.onload = function(e) {
            img.src = e.target.result;
            wrap.classList.remove('d-none');
        };
        reader.readAsDataURL(file);
    }

    document.querySelectorAll('.btn-challan-camera').forEach(function(btn) {
        btn.addEventListener('click', function() {
            activeTargetId = this.getAttribute('data-target');
            activePreviewId = this.getAttribute('data-preview');
            if (sharedCam) {
                sharedCam.value = '';
                sharedCam.click();
            }
        });
    });

    if (sharedCam) {
        sharedCam.addEventListener('change', function() {
            if (!this.files || !this.files.length || !activeTargetId) return;
            const file = this.files[0];
            const targetInp = document.getElementById(activeTargetId);
            if (targetInp) {
                try {
                    const dt = new DataTransfer();
                    dt.items.add(file);
                    targetInp.files = dt.files;
                } catch (e) {}
            }
            if (activePreviewId) previewChallan(file, activePreviewId);
        });
    }

    const depChallanInp = document.getElementById('depositChallanInput');
    if (depChallanInp) {
        depChallanInp.addEventListener('change', function() {
            if (this.files && this.files[0]) previewChallan(this.files[0], 'depositChallanPreview');
        });
    }
    const redepChallanInp = document.getElementById('redepositChallanInput');
    if (redepChallanInp) {
        redepChallanInp.addEventListener('change', function() {
            if (this.files && this.files[0]) previewChallan(this.files[0], 'redepositChallanPreview');
        });
    }
});
</script>
<?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <h1 class="m-0"><i class="fas fa-money-check-alt text-primary me-2"></i><?= esc($deposit['deposit_number']) ?></h1>
        <?php
        $badgeClass = match ($deposit['status']) {
            'Cleared'   => 'bg-success',
            'Deposited' => 'bg-primary',
            'Bounced'   => 'bg-danger',
            default     => 'bg-warning text-dark',
        };
        ?>
        <span class="badge <?= $badgeClass ?>"><?= esc($deposit['status']) ?></span>
        <?php if ((int) ($deposit['redeposit_count'] ?? 0) > 0): ?>
            <span class="badge bg-info text-dark">Redeposited x<?= (int) $deposit['redeposit_count'] ?></span>
        <?php endif; ?>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <?php if (can('cheque_deposit.edit')): ?>
            <?php if ($deposit['status'] === 'Received'): ?>
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#depositModal">
                    <i class="fas fa-university me-1"></i> Deposit to Bank
                </button>
            <?php elseif ($deposit['status'] === 'Deposited'): ?>
                <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#clearModal">
                    <i class="fas fa-check me-1"></i> Mark Cleared
                </button>
                <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#bounceModal">
                    <i class="fas fa-times me-1"></i> Mark Bounced
                </button>
            <?php elseif ($deposit['status'] === 'Bounced'): ?>
                <button type="button" class="btn btn-sm btn-warning text-dark fw-semibold" data-bs-toggle="modal" data-bs-target="#redepositModal">
                    <i class="fas fa-redo me-1"></i> Redeposit Cheque
                </button>
            <?php elseif ($deposit['status'] === 'Cleared' && empty($deposit['invoice_payment_id'])): ?>
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#linkPaymentModal">
                    <i class="fas fa-link me-1"></i> Link Invoice / Payment
                </button>
            <?php endif; ?>
            <a href="<?= site_url('cheque_deposits/edit/' . $deposit['id']) ?>" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-edit me-1"></i> Edit
            </a>
        <?php endif; ?>
        <?php if (can('cheque_deposit.create')): ?>
            <a href="<?= site_url('cheque_deposits/create?clone_id=' . $deposit['id']) ?>" class="btn btn-sm btn-outline-primary" title="Clone except Cheque #">
                <i class="fas fa-copy me-1"></i> Clone
            </a>
        <?php endif; ?>
        <?php if (can('cheque_deposit.delete')): ?>
            <a href="<?= site_url('cheque_deposits/delete/' . $deposit['id']) ?>" class="btn btn-sm btn-outline-danger"
               onclick="return confirm('Delete this cheque deposit record?')">
                <i class="fas fa-trash me-1"></i> Delete
            </a>
        <?php endif; ?>
        <a href="<?= site_url('cheque_deposits') ?>" class="btn btn-sm btn-secondary">
            <i class="fas fa-arrow-left me-1"></i> Back
        </a>
    </div>
</div>
<!-- Link Invoice / Payment Modal (after Cleared) -->
<div class="modal fade" id="linkPaymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-link me-2"></i> Link Invoice / Payment for Cheque #<?= esc($deposit['cheque_number']) ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <ul class="nav nav-tabs mb-3" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabCreateInvPayment" type="button" role="tab">
                            <i class="fas fa-file-invoice-dollar me-1"></i> Apply to Invoice (Create Payment)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabExistingPayment" type="button" role="tab">
                            <i class="fas fa-receipt me-1"></i> Link Existing Payment
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="tabCreateInvPayment" role="tabpanel">
                        <form method="post" action="<?= site_url('cheque_deposits/link-payment/' . $deposit['id']) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="link_mode" value="invoice">
                            <?php if (empty($open_invoices)): ?>
                                <div class="alert alert-info mb-0">No unpaid invoices found for <?= esc($deposit['customer_name'] ?? 'this customer') ?>. You can link an existing payment from the second tab.</div>
                            <?php else: ?>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Select Open Invoice <span class="text-danger">*</span></label>
                                    <select name="invoice_id" id="linkInvoiceSelect" class="form-select" required>
                                        <option value="">-- Select Invoice --</option>
                                        <?php foreach ($open_invoices as $inv): ?>
                                            <option value="<?= (int) $inv['id'] ?>" data-balance="<?= (float) $inv['balance'] ?>">
                                                <?= esc($inv['invoice_number']) ?> | <?= date('d M Y', strtotime($inv['invoice_date'])) ?> | Total: ₹<?= number_format((float) $inv['total_amount'], 2) ?> | Balance: ₹<?= number_format((float) $inv['balance'], 2) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Payment Amount (₹) <span class="text-danger">*</span></label>
                                        <input type="number" step="0.01" min="0.01" name="amount" id="linkPaymentAmount" class="form-control fw-bold text-end" value="<?= esc($deposit['amount']) ?>" required>
                                        <div class="form-text">Cheque amount: ₹<?= format_inr((float) $deposit['amount']) ?></div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Payment Date <span class="text-danger">*</span></label>
                                        <input type="date" name="payment_date" class="form-control" value="<?= esc(!empty($deposit['deposit_date']) ? $deposit['deposit_date'] : date('Y-m-d')) ?>" required>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-check me-1"></i> Create Payment &amp; Link</button>
                                </div>
                            <?php endif; ?>
                        </form>
                    </div>

                    <div class="tab-pane fade" id="tabExistingPayment" role="tabpanel">
                        <form method="post" action="<?= site_url('cheque_deposits/link-payment/' . $deposit['id']) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="link_mode" value="existing">
                            <?php if (empty($customer_payments)): ?>
                                <div class="alert alert-info mb-0">No existing payments found for <?= esc($deposit['customer_name'] ?? 'this customer') ?>.</div>
                            <?php else: ?>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Select Customer Payment <span class="text-danger">*</span></label>
                                    <select name="invoice_payment_id" class="form-select" required>
                                        <option value="">-- Select Payment --</option>
                                        <?php foreach ($customer_payments as $cp): ?>
                                            <option value="<?= (int) $cp['id'] ?>">
                                                <?= esc($cp['payment_number']) ?> | <?= date('d M Y', strtotime($cp['payment_date'])) ?> | <?= esc($cp['payment_mode']) ?> | ₹<?= number_format((float) $cp['amount'], 2) ?><?= !empty($cp['invoice_number']) ? ' (' . esc($cp['invoice_number']) . ')' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="text-end">
                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-link me-1"></i> Link Selected Payment</button>
                                </div>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Confirm Cheque Image Upload Modal -->
<div class="modal fade" id="chequePhotoConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white py-2">
                <h6 class="modal-title mb-0"><i class="fas fa-camera me-2"></i>Confirm Cheque Photo Upload</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <p class="small text-muted mb-2">Please review the captured cheque image before uploading:</p>
                <img id="chequeConfirmPreviewImg" src="" alt="Cheque Preview" class="img-fluid img-thumbnail mb-2" style="max-height: 260px;">
                <div class="small text-secondary fw-semibold" id="chequeConfirmFileName"></div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" id="chequeConfirmRetakeBtn" data-bs-dismiss="modal">
                    <i class="fas fa-redo me-1"></i> Retake / Cancel
                </button>
                <button type="button" class="btn btn-sm btn-success fw-semibold" id="chequeConfirmSubmitBtn">
                    <i class="fas fa-check-circle me-1"></i> Confirm &amp; Upload
                </button>
            </div>
        </div>
    </div>
</div>
<input type="file" id="sharedChallanCameraInput" class="d-none" accept="image/*" capture="environment">

<script>
document.addEventListener('DOMContentLoaded', function() {
    const invSel = document.getElementById('linkInvoiceSelect');
    const amtInp = document.getElementById('linkPaymentAmount');
    const chequeAmt = <?= (float) $deposit['amount'] ?>;
    if (invSel && amtInp) {
        invSel.addEventListener('change', function() {
            const opt = this.options[this.selectedIndex];
            const bal = opt ? parseFloat(opt.getAttribute('data-balance') || '0') : 0;
            if (bal > 0) {
                amtInp.value = Math.min(chequeAmt, bal).toFixed(2);
            }
        });
    }

    // Cheque Image Camera + Confirmation before Upload
    const chequeUploadForm = document.getElementById('chequeUploadForm');
    const chequeFileInput  = document.getElementById('viewChequeImageInput');
    const chequeCamBtn     = document.getElementById('btnViewChequeCamera');
    const chequeCamInput   = document.getElementById('viewChequeCameraInput');
    const confirmModalEl   = document.getElementById('chequePhotoConfirmModal');
    const confirmImg       = document.getElementById('chequeConfirmPreviewImg');
    const confirmName      = document.getElementById('chequeConfirmFileName');
    const confirmSubmitBtn = document.getElementById('chequeConfirmSubmitBtn');
    const confirmRetakeBtn = document.getElementById('chequeConfirmRetakeBtn');
    let confirmedUpload = false;

    function openChequeConfirm(file) {
        if (!file || !confirmModalEl) return;
        const reader = new FileReader();
        reader.onload = function(e) {
            confirmImg.src = e.target.result;
            confirmName.textContent = file.name + ' (' + Math.round(file.size / 1024) + ' KB)';
            bootstrap.Modal.getOrCreateInstance(confirmModalEl).show();
        };
        reader.readAsDataURL(file);
    }

    if (chequeCamBtn && chequeCamInput) {
        chequeCamBtn.addEventListener('click', function() {
            chequeCamInput.value = '';
            chequeCamInput.click();
        });
        chequeCamInput.addEventListener('change', function() {
            if (!this.files || !this.files.length) return;
            const file = this.files[0];
            try {
                const dt = new DataTransfer();
                dt.items.add(file);
                chequeFileInput.files = dt.files;
            } catch (e) {
                chequeFileInput.removeAttribute('name');
                this.setAttribute('name', 'cheque_image');
            }
            openChequeConfirm(file);
        });
    }

    if (chequeUploadForm && chequeFileInput) {
        chequeUploadForm.addEventListener('submit', function(e) {
            if (confirmedUpload) {
                confirmedUpload = false;
                return true;
            }
            const activeFile = (chequeFileInput.files && chequeFileInput.files[0])
                || (chequeCamInput && chequeCamInput.files && chequeCamInput.files[0]);
            if (activeFile) {
                e.preventDefault();
                openChequeConfirm(activeFile);
            }
        });
    }

    if (confirmSubmitBtn && chequeUploadForm) {
        confirmSubmitBtn.addEventListener('click', function() {
            confirmedUpload = true;
            bootstrap.Modal.getOrCreateInstance(confirmModalEl).hide();
            chequeUploadForm.submit();
        });
    }

    if (confirmRetakeBtn) {
        confirmRetakeBtn.addEventListener('click', function() {
            if (chequeFileInput) chequeFileInput.value = '';
            if (chequeCamInput) chequeCamInput.value = '';
        });
    }

    // Deposit Challan Camera capture + inline preview
    const sharedCam = document.getElementById('sharedChallanCameraInput');
    let activeTargetId = null;
    let activePreviewId = null;

    function previewChallan(file, previewId) {
        const wrap = document.getElementById(previewId);
        if (!wrap || !file) return;
        const img = wrap.querySelector('img');
        const reader = new FileReader();
        reader.onload = function(e) {
            img.src = e.target.result;
            wrap.classList.remove('d-none');
        };
        reader.readAsDataURL(file);
    }

    document.querySelectorAll('.btn-challan-camera').forEach(function(btn) {
        btn.addEventListener('click', function() {
            activeTargetId = this.getAttribute('data-target');
            activePreviewId = this.getAttribute('data-preview');
            if (sharedCam) {
                sharedCam.value = '';
                sharedCam.click();
            }
        });
    });

    if (sharedCam) {
        sharedCam.addEventListener('change', function() {
            if (!this.files || !this.files.length || !activeTargetId) return;
            const file = this.files[0];
            const targetInp = document.getElementById(activeTargetId);
            if (targetInp) {
                try {
                    const dt = new DataTransfer();
                    dt.items.add(file);
                    targetInp.files = dt.files;
                } catch (e) {}
            }
            if (activePreviewId) previewChallan(file, activePreviewId);
        });
    }

    const depChallanInp = document.getElementById('depositChallanInput');
    if (depChallanInp) {
        depChallanInp.addEventListener('change', function() {
            if (this.files && this.files[0]) previewChallan(this.files[0], 'depositChallanPreview');
        });
    }
    const redepChallanInp = document.getElementById('redepositChallanInput');
    if (redepChallanInp) {
        redepChallanInp.addEventListener('change', function() {
            if (this.files && this.files[0]) previewChallan(this.files[0], 'redepositChallanPreview');
        });
    }
});
</script>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- Details Card -->
<div class="card shadow-sm mb-3">
    <div class="card-header text-white py-2 px-3">
        <h6 class="mb-0 fw-bold text-uppercase"><i class="fas fa-info-circle me-1"></i> Cheque Deposit Details</h6>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-3">
                <div class="text-muted small">Deposit #</div>
                <div class="fw-bold font-monospace text-primary"><?= esc($deposit['deposit_number']) ?></div>
            </div>
            <div class="col-md-3">
                <div class="text-muted small">Customer</div>
                <div class="fw-semibold"><?= esc($deposit['customer_name'] ?? '-') ?></div>
            </div>
            <div class="col-md-3">
                <div class="text-muted small">Amount</div>
                <div class="fw-bold fs-5 text-dark">₹<?= format_inr((float) $deposit['amount']) ?></div>
            </div>
            <div class="col-md-3">
                <div class="text-muted small">Status</div>
                <div><span class="badge <?= $badgeClass ?>"><?= esc($deposit['status']) ?></span></div>
            </div>

            <div class="col-md-3">
                <div class="text-muted small">Cheque Number</div>
                <div class="fw-bold font-monospace"><?= esc($deposit['cheque_number']) ?></div>
            </div>
            <div class="col-md-3">
                <div class="text-muted small">Cheque Date</div>
                <div class="fw-semibold"><?= !empty($deposit['cheque_date']) ? date('d M Y', strtotime($deposit['cheque_date'])) : '-' ?></div>
            </div>
            <div class="col-md-3">
                <div class="text-muted small">Customer's Bank</div>
                <div class="fw-semibold"><?= esc($deposit['cheque_bank_name'] ?: '-') ?></div>
            </div>
            <div class="col-md-3">
                <div class="text-muted small">Linked Invoice / Payment</div>
                <div class="fw-semibold">
                    <?php if (!empty($deposit['invoice_payment_id'])): ?>
                        <?php if (!empty($deposit['linked_invoice_id']) && !empty($deposit['invoice_number'])): ?>
                            <a href="<?= site_url('invoices/view/' . $deposit['linked_invoice_id']) ?>" class="text-decoration-none">
                                <?= esc($deposit['invoice_number']) ?>
                            </a>
                            <span class="text-muted">&middot;</span>
                        <?php endif; ?>
                        <a href="<?= site_url('invoice_payments/view/' . $deposit['invoice_payment_id']) ?>" class="text-decoration-none">
                            <?= esc($deposit['payment_number'] ?: ('Payment #' . $deposit['invoice_payment_id'])) ?>
                        </a>
                    <?php elseif ($deposit['status'] === 'Cleared' && can('cheque_deposit.edit')): ?>
                        <a href="javascript:void(0)" class="text-primary text-decoration-none" data-bs-toggle="modal" data-bs-target="#linkPaymentModal">
                            <i class="fas fa-link me-1"></i> Link Invoice / Payment
                        </a>
                    <?php else: ?>
                        <span class="text-muted">-</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-md-6">
                <div class="text-muted small">Deposit To Bank Account</div>
                <div class="fw-semibold">
                    <?php if (!empty($deposit['bank_name'])): ?>
                        <?= esc($deposit['bank_name']) ?>
                        <?= !empty($deposit['account_number']) ? '(' . esc($deposit['account_number']) . ')' : '' ?>
                    <?php else: ?>
                        <span class="text-muted">Not deposited yet</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-6">
                <div class="text-muted small">Deposit Date</div>
                <div class="fw-semibold"><?= !empty($deposit['deposit_date']) ? date('d M Y', strtotime($deposit['deposit_date'])) : '-' ?></div>
            </div>

            <?php if (!empty($deposit['notes'])): ?>
            <div class="col-12">
                <div class="text-muted small">Notes</div>
                <div><?= nl2br(esc($deposit['notes'])) ?></div>
            </div>
            <?php endif; ?>

            <div class="col-12">
                <div class="text-muted small mb-1"><i class="fas fa-image text-primary me-1"></i> Cheque Image</div>
                <?php if (!empty($deposit['cheque_image'])): ?>
                    <div class="d-flex flex-wrap align-items-end gap-3">
                        <a href="<?= base_url('uploads/cheque_deposits/' . $deposit['cheque_image']) ?>" class="erp-img-view" data-img-title="Cheque Image" title="Click to view full image">
                            <img src="<?= base_url('uploads/cheque_deposits/' . $deposit['cheque_image']) ?>" alt="Cheque Image" class="img-thumbnail shadow-sm" style="max-height: 180px;">
                        </a>
                        <?php if (can('cheque_deposit.edit')): ?>
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.getElementById('chequeUploadWrap').classList.toggle('d-none')">
                                <i class="fas fa-sync-alt me-1"></i> Replace Image
                            </button>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="text-muted small mb-2">No cheque image uploaded yet.</div>
                <?php endif; ?>

                <?php if (can('cheque_deposit.edit')): ?>
                    <div id="chequeUploadWrap" class="mt-2 p-2 bg-light border rounded-2 <?= !empty($deposit['cheque_image']) ? 'd-none' : '' ?>" style="max-width: 520px;">
                        <form id="chequeUploadForm" method="post" action="<?= site_url('cheque_deposits/upload-image/' . $deposit['id']) ?>" enctype="multipart/form-data" class="d-flex flex-wrap gap-2 align-items-center">
                            <?= csrf_field() ?>
                            <div class="input-group input-group-sm flex-grow-1" style="min-width: 220px;">
                                <input type="file" name="cheque_image" id="viewChequeImageInput" class="form-control" accept="image/*" required>
                                <button type="button" id="btnViewChequeCamera" class="btn btn-outline-primary d-xl-none" title="Take Photo with Camera">
                                    <i class="fas fa-camera me-1"></i> Camera
                                </button>
                            </div>
                            <input type="file" id="viewChequeCameraInput" class="d-none" accept="image/*" capture="environment">
                            <button type="submit" class="btn btn-sm btn-primary">
                                <i class="fas fa-upload me-1"></i> Upload Image
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
            <?php if (!empty($deposit['challan_image'])): ?>
            <div class="col-12">
                <div class="text-muted small mb-1"><i class="fas fa-receipt text-success me-1"></i> Deposit Challan</div>
                <a href="<?= base_url('uploads/cheque_deposits/' . $deposit['challan_image']) ?>" class="erp-img-view" data-img-title="Deposit Challan" title="Click to view full challan">
                    <img src="<?= base_url('uploads/cheque_deposits/' . $deposit['challan_image']) ?>" alt="Deposit Challan" class="img-thumbnail shadow-sm" style="max-height: 180px;">
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- History Card -->
<div class="card shadow-sm">
    <div class="card-header bg-light py-2 px-3">
        <h6 class="mb-0 fw-bold text-uppercase text-dark"><i class="fas fa-history me-1 text-primary"></i> Cheque Deposit History</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date / Time</th>
                        <th>Action</th>
                        <th>Status</th>
                        <th>Bank Account</th>
                        <th>Deposit Date</th>
                        <th>Challan</th>
                        <th>Remarks</th>
                        <th>By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($history)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No history recorded yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($history as $h): ?>
                            <tr>
                                <td class="small text-muted"><?= !empty($h['created_at']) ? date('d M Y, h:i A', strtotime($h['created_at'])) : '-' ?></td>
                                <td class="fw-semibold"><?= esc($h['action']) ?></td>
                                <td>
                                    <?php if (!empty($h['status_from'])): ?>
                                        <span class="text-muted small"><?= esc($h['status_from']) ?> &rarr;</span>
                                    <?php endif; ?>
                                    <span class="fw-bold"><?= esc($h['status_to']) ?></span>
                                </td>
                                <td><?= !empty($h['bank_name']) ? esc($h['bank_name'] . (!empty($h['account_number']) ? ' (' . $h['account_number'] . ')' : '')) : '-' ?></td>
                                <td><?= !empty($h['deposit_date']) ? date('d M Y', strtotime($h['deposit_date'])) : '-' ?></td>
                                <td>
                                    <?php
                                        $rowChallan = !empty($h['challan_image'])
                                            ? $h['challan_image']
                                            : (in_array($h['action'], ['Deposited', 'Redeposited'], true) && empty($h['challan_image']) && $h === reset($history) ? ($deposit['challan_image'] ?? '') : '');
                                    ?>
                                    <?php if (!empty($rowChallan)): ?>
                                        <a href="<?= base_url('uploads/cheque_deposits/' . $rowChallan) ?>" class="d-inline-flex align-items-center gap-1 text-decoration-none erp-img-view" data-img-title="Deposit Challan" title="View Challan">
                                            <img src="<?= base_url('uploads/cheque_deposits/' . $rowChallan) ?>" alt="Challan" class="img-thumbnail" style="max-height: 44px;">
                                            <span class="small text-primary"><i class="fas fa-external-link-alt fa-xs"></i></span>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small"><?= esc($h['remarks'] ?: '-') ?></td>
                                <td class="small text-muted"><?= esc($h['user_name'] ?: '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Deposit Modal -->
<div class="modal fade" id="depositModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= site_url('cheque_deposits/update-status/' . $deposit['id']) ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="status" value="Deposited">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-university me-2"></i> Deposit Cheque #<?= esc($deposit['cheque_number']) ?></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Deposit To Bank Account <span class="text-danger">*</span></label>
                        <select name="bank_account_id" class="form-select" required>
                            <option value="">-- Select Bank Account --</option>
                            <?php foreach ($bank_accounts as $b): ?>
                                <option value="<?= $b['id'] ?>"><?= esc($b['bank_name']) ?> (<?= esc($b['account_number']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Deposit Date <span class="text-danger">*</span></label>
                        <input type="date" name="deposit_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold"><i class="fas fa-receipt text-primary me-1"></i> Upload Deposit Challan (Optional)</label>
                        <div class="input-group input-group-sm">
                            <input type="file" name="challan_image" id="depositChallanInput" class="form-control" accept="image/*">
                            <button type="button" class="btn btn-outline-primary d-xl-none btn-challan-camera" data-target="depositChallanInput" data-preview="depositChallanPreview" title="Take Photo with Camera">
                                <i class="fas fa-camera me-1"></i> Camera
                            </button>
                        </div>
                        <div id="depositChallanPreview" class="mt-2 d-none text-center">
                            <img src="" alt="Challan Preview" class="img-thumbnail" style="max-height: 120px;">
                        </div>
                        <div class="form-text small text-muted">Upload photo/scan of the bank deposit challan (max 5MB).</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Mark Deposited</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Mark Cleared Confirmation Modal -->
<div class="modal fade" id="clearModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="<?= site_url('cheque_deposits/update-status/' . $deposit['id']) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="status" value="Cleared">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="fas fa-check-circle me-2"></i> Confirm Cheque Cleared #<?= esc($deposit['cheque_number']) ?></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-success bg-success-subtle border-success-subtle text-dark py-2 px-3 small mb-3">
                        Are you sure you want to mark this cheque as <strong>Cleared</strong>?
                        <div class="mt-1">
                            Party: <strong><?= esc($deposit['customer_name'] ?? '-') ?></strong> &middot;
                            Amount: <strong>&#8377;<?= number_format((float) $deposit['amount'], 2) ?></strong>
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold small">Clearance Remarks (Optional)</label>
                        <textarea name="remarks" rows="2" class="form-control" placeholder="e.g. Credited in bank statement..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm fw-semibold">
                        <i class="fas fa-check me-1"></i> Yes, Mark Cleared
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Mark Bounced Modal -->
<div class="modal fade" id="bounceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= site_url('cheque_deposits/update-status/' . $deposit['id']) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="status" value="Bounced">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="fas fa-exclamation-triangle me-2"></i> Mark Cheque Bounced #<?= esc($deposit['cheque_number']) ?></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label fw-semibold">Bounce Reason / Remarks</label>
                        <textarea name="remarks" rows="2" class="form-control" placeholder="e.g. Insufficient funds, signature mismatch..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger"><i class="fas fa-times me-1"></i> Mark Bounced</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Redeposit Modal -->
<div class="modal fade" id="redepositModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= site_url('cheque_deposits/redeposit/' . $deposit['id']) ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title"><i class="fas fa-redo me-2"></i> Redeposit Cheque #<?= esc($deposit['cheque_number']) ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Deposit To Bank Account <span class="text-danger">*</span></label>
                        <select name="bank_account_id" class="form-select" required>
                            <option value="">-- Select Bank Account --</option>
                            <?php foreach ($bank_accounts as $b): ?>
                                <option value="<?= $b['id'] ?>" <?= ((int) ($deposit['bank_account_id'] ?? 0) === (int) $b['id']) ? 'selected' : '' ?>>
                                    <?= esc($b['bank_name']) ?> (<?= esc($b['account_number']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Redeposit Date <span class="text-danger">*</span></label>
                        <input type="date" name="deposit_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Remarks</label>
                        <textarea name="remarks" rows="2" class="form-control" placeholder="Optional redeposit note..."></textarea>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold"><i class="fas fa-receipt text-primary me-1"></i> Upload Deposit Challan (Optional)</label>
                        <div class="input-group input-group-sm">
                            <input type="file" name="challan_image" id="redepositChallanInput" class="form-control" accept="image/*">
                            <button type="button" class="btn btn-outline-primary d-xl-none btn-challan-camera" data-target="redepositChallanInput" data-preview="redepositChallanPreview" title="Take Photo with Camera">
                                <i class="fas fa-camera me-1"></i> Camera
                            </button>
                        </div>
                        <div id="redepositChallanPreview" class="mt-2 d-none text-center">
                            <img src="" alt="Challan Preview" class="img-thumbnail" style="max-height: 120px;">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning text-dark fw-semibold"><i class="fas fa-redo me-1"></i> Redeposit Cheque</button>
                </div>
            </div>
        </form>
    </div>
</div>
<!-- Link Invoice / Payment Modal (after Cleared) -->
<div class="modal fade" id="linkPaymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-link me-2"></i> Link Invoice / Payment for Cheque #<?= esc($deposit['cheque_number']) ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <ul class="nav nav-tabs mb-3" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabCreateInvPayment" type="button" role="tab">
                            <i class="fas fa-file-invoice-dollar me-1"></i> Apply to Invoice (Create Payment)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabExistingPayment" type="button" role="tab">
                            <i class="fas fa-receipt me-1"></i> Link Existing Payment
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="tabCreateInvPayment" role="tabpanel">
                        <form method="post" action="<?= site_url('cheque_deposits/link-payment/' . $deposit['id']) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="link_mode" value="invoice">
                            <?php if (empty($open_invoices)): ?>
                                <div class="alert alert-info mb-0">No unpaid invoices found for <?= esc($deposit['customer_name'] ?? 'this customer') ?>. You can link an existing payment from the second tab.</div>
                            <?php else: ?>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Select Open Invoice <span class="text-danger">*</span></label>
                                    <select name="invoice_id" id="linkInvoiceSelect" class="form-select" required>
                                        <option value="">-- Select Invoice --</option>
                                        <?php foreach ($open_invoices as $inv): ?>
                                            <option value="<?= (int) $inv['id'] ?>" data-balance="<?= (float) $inv['balance'] ?>">
                                                <?= esc($inv['invoice_number']) ?> | <?= date('d M Y', strtotime($inv['invoice_date'])) ?> | Total: ₹<?= number_format((float) $inv['total_amount'], 2) ?> | Balance: ₹<?= number_format((float) $inv['balance'], 2) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Payment Amount (₹) <span class="text-danger">*</span></label>
                                        <input type="number" step="0.01" min="0.01" name="amount" id="linkPaymentAmount" class="form-control fw-bold text-end" value="<?= esc($deposit['amount']) ?>" required>
                                        <div class="form-text">Cheque amount: ₹<?= format_inr((float) $deposit['amount']) ?></div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Payment Date <span class="text-danger">*</span></label>
                                        <input type="date" name="payment_date" class="form-control" value="<?= esc(!empty($deposit['deposit_date']) ? $deposit['deposit_date'] : date('Y-m-d')) ?>" required>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-check me-1"></i> Create Payment &amp; Link</button>
                                </div>
                            <?php endif; ?>
                        </form>
                    </div>

                    <div class="tab-pane fade" id="tabExistingPayment" role="tabpanel">
                        <form method="post" action="<?= site_url('cheque_deposits/link-payment/' . $deposit['id']) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="link_mode" value="existing">
                            <?php if (empty($customer_payments)): ?>
                                <div class="alert alert-info mb-0">No existing payments found for <?= esc($deposit['customer_name'] ?? 'this customer') ?>.</div>
                            <?php else: ?>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Select Customer Payment <span class="text-danger">*</span></label>
                                    <select name="invoice_payment_id" class="form-select" required>
                                        <option value="">-- Select Payment --</option>
                                        <?php foreach ($customer_payments as $cp): ?>
                                            <option value="<?= (int) $cp['id'] ?>">
                                                <?= esc($cp['payment_number']) ?> | <?= date('d M Y', strtotime($cp['payment_date'])) ?> | <?= esc($cp['payment_mode']) ?> | ₹<?= number_format((float) $cp['amount'], 2) ?><?= !empty($cp['invoice_number']) ? ' (' . esc($cp['invoice_number']) . ')' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="text-end">
                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-link me-1"></i> Link Selected Payment</button>
                                </div>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Confirm Cheque Image Upload Modal -->
<div class="modal fade" id="chequePhotoConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white py-2">
                <h6 class="modal-title mb-0"><i class="fas fa-camera me-2"></i>Confirm Cheque Photo Upload</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <p class="small text-muted mb-2">Please review the captured cheque image before uploading:</p>
                <img id="chequeConfirmPreviewImg" src="" alt="Cheque Preview" class="img-fluid img-thumbnail mb-2" style="max-height: 260px;">
                <div class="small text-secondary fw-semibold" id="chequeConfirmFileName"></div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" id="chequeConfirmRetakeBtn" data-bs-dismiss="modal">
                    <i class="fas fa-redo me-1"></i> Retake / Cancel
                </button>
                <button type="button" class="btn btn-sm btn-success fw-semibold" id="chequeConfirmSubmitBtn">
                    <i class="fas fa-check-circle me-1"></i> Confirm &amp; Upload
                </button>
            </div>
        </div>
    </div>
</div>
<input type="file" id="sharedChallanCameraInput" class="d-none" accept="image/*" capture="environment">

<script>
document.addEventListener('DOMContentLoaded', function() {
    const invSel = document.getElementById('linkInvoiceSelect');
    const amtInp = document.getElementById('linkPaymentAmount');
    const chequeAmt = <?= (float) $deposit['amount'] ?>;
    if (invSel && amtInp) {
        invSel.addEventListener('change', function() {
            const opt = this.options[this.selectedIndex];
            const bal = opt ? parseFloat(opt.getAttribute('data-balance') || '0') : 0;
            if (bal > 0) {
                amtInp.value = Math.min(chequeAmt, bal).toFixed(2);
            }
        });
    }

    // Cheque Image Camera + Confirmation before Upload
    const chequeUploadForm = document.getElementById('chequeUploadForm');
    const chequeFileInput  = document.getElementById('viewChequeImageInput');
    const chequeCamBtn     = document.getElementById('btnViewChequeCamera');
    const chequeCamInput   = document.getElementById('viewChequeCameraInput');
    const confirmModalEl   = document.getElementById('chequePhotoConfirmModal');
    const confirmImg       = document.getElementById('chequeConfirmPreviewImg');
    const confirmName      = document.getElementById('chequeConfirmFileName');
    const confirmSubmitBtn = document.getElementById('chequeConfirmSubmitBtn');
    const confirmRetakeBtn = document.getElementById('chequeConfirmRetakeBtn');
    let confirmedUpload = false;

    function openChequeConfirm(file) {
        if (!file || !confirmModalEl) return;
        const reader = new FileReader();
        reader.onload = function(e) {
            confirmImg.src = e.target.result;
            confirmName.textContent = file.name + ' (' + Math.round(file.size / 1024) + ' KB)';
            bootstrap.Modal.getOrCreateInstance(confirmModalEl).show();
        };
        reader.readAsDataURL(file);
    }

    if (chequeCamBtn && chequeCamInput) {
        chequeCamBtn.addEventListener('click', function() {
            chequeCamInput.value = '';
            chequeCamInput.click();
        });
        chequeCamInput.addEventListener('change', function() {
            if (!this.files || !this.files.length) return;
            const file = this.files[0];
            try {
                const dt = new DataTransfer();
                dt.items.add(file);
                chequeFileInput.files = dt.files;
            } catch (e) {
                chequeFileInput.removeAttribute('name');
                this.setAttribute('name', 'cheque_image');
            }
            openChequeConfirm(file);
        });
    }

    if (chequeUploadForm && chequeFileInput) {
        chequeUploadForm.addEventListener('submit', function(e) {
            if (confirmedUpload) {
                confirmedUpload = false;
                return true;
            }
            const activeFile = (chequeFileInput.files && chequeFileInput.files[0])
                || (chequeCamInput && chequeCamInput.files && chequeCamInput.files[0]);
            if (activeFile) {
                e.preventDefault();
                openChequeConfirm(activeFile);
            }
        });
    }

    if (confirmSubmitBtn && chequeUploadForm) {
        confirmSubmitBtn.addEventListener('click', function() {
            confirmedUpload = true;
            bootstrap.Modal.getOrCreateInstance(confirmModalEl).hide();
            chequeUploadForm.submit();
        });
    }

    if (confirmRetakeBtn) {
        confirmRetakeBtn.addEventListener('click', function() {
            if (chequeFileInput) chequeFileInput.value = '';
            if (chequeCamInput) chequeCamInput.value = '';
        });
    }

    // Deposit Challan Camera capture + inline preview
    const sharedCam = document.getElementById('sharedChallanCameraInput');
    let activeTargetId = null;
    let activePreviewId = null;

    function previewChallan(file, previewId) {
        const wrap = document.getElementById(previewId);
        if (!wrap || !file) return;
        const img = wrap.querySelector('img');
        const reader = new FileReader();
        reader.onload = function(e) {
            img.src = e.target.result;
            wrap.classList.remove('d-none');
        };
        reader.readAsDataURL(file);
    }

    document.querySelectorAll('.btn-challan-camera').forEach(function(btn) {
        btn.addEventListener('click', function() {
            activeTargetId = this.getAttribute('data-target');
            activePreviewId = this.getAttribute('data-preview');
            if (sharedCam) {
                sharedCam.value = '';
                sharedCam.click();
            }
        });
    });

    if (sharedCam) {
        sharedCam.addEventListener('change', function() {
            if (!this.files || !this.files.length || !activeTargetId) return;
            const file = this.files[0];
            const targetInp = document.getElementById(activeTargetId);
            if (targetInp) {
                try {
                    const dt = new DataTransfer();
                    dt.items.add(file);
                    targetInp.files = dt.files;
                } catch (e) {}
            }
            if (activePreviewId) previewChallan(file, activePreviewId);
        });
    }

    const depChallanInp = document.getElementById('depositChallanInput');
    if (depChallanInp) {
        depChallanInp.addEventListener('change', function() {
            if (this.files && this.files[0]) previewChallan(this.files[0], 'depositChallanPreview');
        });
    }
    const redepChallanInp = document.getElementById('redepositChallanInput');
    if (redepChallanInp) {
        redepChallanInp.addEventListener('change', function() {
            if (this.files && this.files[0]) previewChallan(this.files[0], 'redepositChallanPreview');
        });
    }
});
</script>
<?= $this->endSection() ?>
