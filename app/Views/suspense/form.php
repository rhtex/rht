<?= $this->extend('layouts/master') ?>

<?= $this->section('content') ?>
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h3 mb-0 fw-bold text-dark"><i class="fas fa-hourglass-half text-warning me-2"></i><?= esc($title) ?></h1>
            <small class="text-muted">Record purchase payment or transaction waiting for supporting data</small>
        </div>
        <a href="<?= site_url('suspense') ?>" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Back to List
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <form action="<?= $suspense ? site_url('suspense/update/' . $suspense['id']) : site_url('suspense/store') ?>"
                  method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>

                <div class="row g-3">
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Suspense # <span class="text-danger">*</span></label>
                        <input type="text" name="suspense_number" class="form-control fw-bold"
                               value="<?= esc(old('suspense_number', $suspense['suspense_number'] ?? $suspense_number)) ?>" required>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Transaction Date <span class="text-danger">*</span></label>
                        <input type="date" name="transaction_date" class="form-control"
                               value="<?= esc(old('transaction_date', $suspense['transaction_date'] ?? date('Y-m-d'))) ?>" required>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Amount (₹) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" class="form-control fw-bold"
                               value="<?= esc(old('amount', $suspense['amount'] ?? '')) ?>" placeholder="0.00" required>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Status</label>
                        <?php $curStatus = old('status', $suspense['status'] ?? 'Waiting for Data'); ?>
                        <select name="status" class="form-select">
                            <?php foreach (\App\Controllers\SuspenseController::STATUSES as $st): ?>
                                <option value="<?= esc($st) ?>" <?= $curStatus === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Vendor (Optional if unknown yet)</label>
                        <?php $curVendor = old('vendor_id', $suspense['vendor_id'] ?? ''); ?>
                        <select name="vendor_id" class="form-select select2">
                            <option value="">-- Select Vendor (if known) --</option>
                            <?php foreach ($vendors as $v): ?>
                                <option value="<?= $v['id'] ?>" <?= (string) $curVendor === (string) $v['id'] ? 'selected' : '' ?>>
                                    <?= esc($v['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Party / Payee Name (Required if no Vendor selected)</label>
                        <input type="text" name="party_name" class="form-control"
                               value="<?= esc(old('party_name', $suspense['party_name'] ?? '')) ?>"
                               placeholder="Enter payee / party name as on bank statement or slip">
                    </div>

                    <div class="col-md-4 col-sm-6">
                        <label class="form-label fw-semibold">Payment Mode</label>
                        <?php $curMode = old('payment_mode', $suspense['payment_mode'] ?? 'Bank Transfer'); ?>
                        <select name="payment_mode" class="form-select">
                            <option value="">-- Select Mode --</option>
                            <?php foreach (\App\Controllers\SuspenseController::PAYMENT_MODES as $pm): ?>
                                <option value="<?= esc($pm) ?>" <?= $curMode === $pm ? 'selected' : '' ?>><?= esc($pm) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <label class="form-label fw-semibold">Bank Account</label>
                        <?php $curBank = old('bank_account_id', $suspense['bank_account_id'] ?? ''); ?>
                        <select name="bank_account_id" class="form-select select2">
                            <option value="">-- Select Bank Account --</option>
                            <?php foreach ($bank_accounts as $ba): ?>
                                <option value="<?= $ba['id'] ?>" <?= (string) $curBank === (string) $ba['id'] ? 'selected' : '' ?>>
                                    <?= esc($ba['bank_name'] . (!empty($ba['account_name']) ? ' - ' . $ba['account_name'] : '')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">UTR / Cheque / Reference #</label>
                        <input type="text" name="reference_no" class="form-control"
                               value="<?= esc(old('reference_no', $suspense['reference_no'] ?? '')) ?>"
                               placeholder="UTR / Cheque / Transaction Ref">
                    </div>

                    <div class="col-md-4 col-sm-6">
                        <label class="form-label fw-semibold">Waiting For</label>
                        <?php
                        $curWaitRaw = old('waiting_for', $suspense['waiting_for'] ?? 'Vendor Bill / Tax Invoice');
                        $knownWaitOptions = \App\Controllers\SuspenseController::WAITING_FOR_OPTIONS;
                        $isCustomWait = ($curWaitRaw !== '' && !in_array($curWaitRaw, $knownWaitOptions, true)) || $curWaitRaw === 'Other';
                        $curWaitSelect = $isCustomWait ? 'Other' : $curWaitRaw;
                        $curWaitOther = old('waiting_for_other', ($curWaitRaw !== '' && !in_array($curWaitRaw, $knownWaitOptions, true)) ? $curWaitRaw : '');
                        ?>
                        <select name="waiting_for" id="waitingForSelect" class="form-select">
                            <option value="">-- Select Pending Data --</option>
                            <?php foreach ($knownWaitOptions as $opt): ?>
                                <option value="<?= esc($opt) ?>" <?= $curWaitSelect === $opt ? 'selected' : '' ?>><?= esc($opt) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div id="waitingForOtherWrap" class="mt-2" style="<?= $curWaitSelect === 'Other' ? '' : 'display: none;' ?>">
                            <input type="text" name="waiting_for_other" id="waitingForOtherInput" class="form-control form-control-sm"
                                   value="<?= esc($curWaitOther) ?>"
                                   placeholder="Enter what data is pending..." <?= $curWaitSelect === 'Other' ? 'required' : '' ?>>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <label class="form-label fw-semibold">Expected Resolution Date</label>
                        <input type="date" name="expected_date" class="form-control"
                               value="<?= esc(old('expected_date', $suspense['expected_date'] ?? '')) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Linked / Resolved Bill (Optional)</label>
                        <?php $curBill = old('resolved_bill_id', $suspense['resolved_bill_id'] ?? ''); ?>
                        <select name="resolved_bill_id" class="form-select select2">
                            <option value="">-- Not Linked Yet --</option>
                            <?php foreach ($bills as $b): ?>
                                <option value="<?= $b['id'] ?>" <?= (string) $curBill === (string) $b['id'] ? 'selected' : '' ?>>
                                    <?= esc($b['bill_number']) ?> (₹<?= number_format((float) ($b['total_amount'] ?? 0), 2) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Attachment / Payment Slip (PDF, JPG, PNG, WEBP)</label>
                        <input type="file" name="attachment" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp">
                        <?php if (!empty($suspense['attachment'])): ?>
                            <div class="mt-1 small">
                                Current file: <a href="<?= base_url($suspense['attachment']) ?>" target="_blank" class="text-primary">View Attachment</a>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Notes / Details Pending</label>
                        <textarea name="notes" rows="2" class="form-control" placeholder="Describe what details are pending or follow-up remarks..."><?= esc(old('notes', $suspense['notes'] ?? '')) ?></textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                    <a href="<?= site_url('suspense') ?>" class="btn btn-light border">Cancel</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i> <?= $suspense ? 'Update Suspense Transaction' : 'Save Suspense Transaction' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const sel = document.getElementById('waitingForSelect');
    const wrap = document.getElementById('waitingForOtherWrap');
    const inp = document.getElementById('waitingForOtherInput');
    if (!sel || !wrap || !inp) return;

    function toggleWaitingForOther() {
        const isOther = sel.value === 'Other';
        wrap.style.display = isOther ? '' : 'none';
        inp.required = isOther;
        if (isOther) {
            inp.focus();
        } else {
            inp.value = '';
        }
    }
    sel.addEventListener('change', toggleWaitingForOther);
});
</script>
<?= $this->endSection() ?>
