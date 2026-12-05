<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h1 class="m-0"><i class="fas fa-undo-alt text-primary me-2"></i><?= esc($title) ?></h1>
    <a href="<?= site_url('vendor_credits') ?>" class="btn btn-sm btn-secondary">
        <i class="fas fa-arrow-left me-1"></i> Back to Vendor Credits
    </a>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$isEdit    = !empty($credit);
$actionUrl = $isEdit ? site_url('vendor_credits/update/' . $credit['id']) : site_url('vendor_credits/store');
$vendorId  = old('vendor_id', $credit['vendor_id'] ?? ($prefill_vendor_id ?? ''));
$billId    = old('bill_id', $credit['bill_id'] ?? ($prefill_bill_id ?? ''));
$refNo     = old('reference_no', $credit['reference_no'] ?? $reference_no);
$dateVal   = old('credit_note_date', $credit['credit_note_date'] ?? date('Y-m-d'));
$amountVal = old('amount', $credit['amount'] ?? '');
$notesVal  = old('notes', $credit['notes'] ?? '');
?>

<div class="card shadow-sm">
    <div class="card-header text-white py-2 px-3">
        <h6 class="mb-0 fw-bold text-uppercase">
            <i class="fas fa-file-invoice-dollar me-1"></i> <?= $isEdit ? 'Edit Vendor Credit / Debit Note' : 'New Vendor Credit / Debit Note' ?>
        </h6>
    </div>
    <form method="post" action="<?= $actionUrl ?>">
        <?= csrf_field() ?>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label fw-semibold">Vendor <span class="text-danger">*</span></label>
                    <select name="vendor_id" id="vendorSelect" class="form-select select2" required>
                        <option value="">-- Select Vendor --</option>
                        <?php foreach ($vendors as $v): ?>
                            <option value="<?= (int) $v['id'] ?>" <?= ((string) $vendorId === (string) $v['id']) ? 'selected' : '' ?>>
                                <?= esc($v['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Reference # <span class="text-danger">*</span></label>
                    <input type="text" name="reference_no" class="form-control fw-bold" value="<?= esc($refNo) ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Credit / Debit Note Date <span class="text-danger">*</span></label>
                    <input type="date" name="credit_note_date" class="form-control" value="<?= esc($dateVal) ?>" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Linked Bill (Optional)</label>
                    <select name="bill_id" id="billSelect" class="form-select select2">
                        <option value="">-- None / General Vendor Credit --</option>
                        <?php foreach ($bills as $b): ?>
                            <option value="<?= (int) $b['id'] ?>" <?= ((string) $billId === (string) $b['id']) ? 'selected' : '' ?>>
                                <?= esc($b['bill_number']) ?> | <?= date('d M Y', strtotime($b['bill_date'])) ?> | ₹<?= number_format((float) $b['total_amount'], 2) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Credit Amount (₹) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="amount" class="form-control text-end fw-bold" value="<?= esc($amountVal) ?>" required>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold">Notes</label>
                    <textarea name="notes" rows="2" class="form-control" placeholder="Reason for vendor credit / debit note..."><?= esc($notesVal) ?></textarea>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="<?= site_url('vendor_credits') ?>" class="btn btn-secondary btn-sm">Cancel</a>
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fas fa-save me-1"></i> <?= $isEdit ? 'Update Vendor Credit' : 'Save Vendor Credit' ?>
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const vendorSel = document.getElementById('vendorSelect');
    const billSel   = document.getElementById('billSelect');
    if (vendorSel && billSel) {
        $(vendorSel).on('change select2:select', function() {
            const vid = this.value;
            billSel.innerHTML = '<option value="">-- None / General Vendor Credit --</option>';
            if (!vid) {
                $(billSel).trigger('change.select2');
                return;
            }
            fetch('<?= site_url('vendor_credits/vendor-bills') ?>/' + vid)
                .then(r => r.json())
                .then(rows => {
                    rows.forEach(b => {
                        const opt = document.createElement('option');
                        opt.value = b.id;
                        opt.textContent = `${b.bill_number} | ${b.bill_date} | ₹${Number(b.total_amount || 0).toFixed(2)}`;
                        billSel.appendChild(opt);
                    });
                    $(billSel).trigger('change.select2');
                })
                .catch(() => {});
        });
    }
});
</script>
<?= $this->endSection() ?>
