<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= isset($expense) ? 'Edit Expense' : 'Record Expense' ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$isEdit      = !empty($expense);
$actionUrl   = $isEdit ? site_url('expenses/update/' . $expense['id']) : site_url('expenses/store');
$curCatId    = old('category_id', $expense['category_id'] ?? '');
$curVendorId = old('vendor_id', $expense['vendor_id'] ?? '');
$curPaidTo   = old('paid_to', $expense['paid_to'] ?? '');
$curDate     = old('expense_date', $isEdit ? date('Y-m-d', strtotime($expense['expense_date'])) : date('Y-m-d'));
$curRefNo    = old('reference_number', $expense['reference_number'] ?? ($next_reference_no ?? ''));
$curTaxPct   = (float) old('tax_percentage', $expense['tax_percentage'] ?? 0);
$curIncl     = (int) old('is_gst_inclusive', $expense['is_gst_inclusive'] ?? 0);
$curSubtotal = (float) ($expense['subtotal'] ?? 0);
$curAmount   = $isEdit
    ? ($curIncl === 1 ? (float) ($expense['amount'] ?? 0) : ($curSubtotal > 0 ? $curSubtotal : (float) ($expense['amount'] ?? 0)))
    : '';
$enteredVal  = old('amount', $curAmount !== '' ? number_format((float) $curAmount, 2, '.', '') : '');
$rawMode     = trim((string) old('payment_mode', $expense['payment_mode'] ?? 'Cash'));
$modeMap     = [
    'cash'          => 'Cash',
    'bank'          => 'Bank Transfer',
    'bank transfer' => 'Bank Transfer',
    'upi'           => 'UPI',
    'cheque'        => 'Cheque',
    'card'          => 'Card',
];
$curMode     = $modeMap[strtolower($rawMode)] ?? ($rawMode ?: 'Cash');
$curBankId   = old('bank_account_id', $expense['bank_account_id'] ?? '');
$curDesc     = old('description', $expense['description'] ?? '');
?>

<div class="container-fluid px-2 px-sm-3 mb-4">
    <div class="row mb-2 align-items-center">
        <div class="col-12 col-sm-6">
            <h1 class="m-0 text-dark fs-4 fs-sm-3">
                <i class="fas fa-receipt text-danger me-2"></i><?= $isEdit ? 'Edit Expense' : 'Record Expense' ?>
            </h1>
        </div>
        <div class="col-sm-6 d-none d-sm-block">
            <ol class="breadcrumb float-sm-end mb-0">
                <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= base_url('expenses') ?>">Expenses</a></li>
                <li class="breadcrumb-item active"><?= $isEdit ? 'Edit' : 'Create' ?></li>
            </ol>
        </div>
    </div>

    <form action="<?= $actionUrl ?>" method="post" enctype="multipart/form-data" id="expenseForm">
        <?= csrf_field() ?>
        <div class="card border-0 rounded-4 shadow-sm overflow-hidden">
            <div class="card-header text-white py-3 px-3 px-sm-4 d-flex flex-wrap align-items-center gap-2" style="background: linear-gradient(135deg, #1e293b 0%, #334155 100%);">
                <h5 class="mb-0 fw-bold">
                    <i class="fas fa-file-invoice-dollar me-2"></i><?= $isEdit ? 'Edit Expense Voucher' : 'New Expense Voucher' ?>
                </h5>
                <a href="<?= site_url('expenses') ?>" class="btn btn-sm btn-light text-dark fw-semibold ms-auto">
                    <i class="fas fa-arrow-left me-1"></i> Back
                </a>
            </div>

            <div class="row g-0 border-bottom border-secondary-subtle">
                <!-- LEFT: Expense & Vendor Details -->
                <div class="col-lg-6 border-bottom border-bottom-lg-0 border-end-lg border-secondary-subtle p-3">
                    <div class="rounded-2 px-3 py-2 mb-3 text-white" style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);">
                        <h6 class="fw-bold mb-0 text-uppercase"><i class="fas fa-tags me-1"></i> Expense &amp; Vendor Details</h6>
                    </div>

                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label for="expense_date" class="form-label fw-semibold">Expense Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="expense_date" id="expense_date" value="<?= esc($curDate) ?>" required>
                        </div>

                        <div class="col-sm-6">
                            <label for="reference_number" class="form-label fw-semibold">Reference / Bill #</label>
                            <input type="text" class="form-control fw-semibold" name="reference_number" id="reference_number" value="<?= esc($curRefNo) ?>" placeholder="EXP-0001 / Bill # / UTR">
                        </div>

                        <div class="col-12">
                            <label for="category_id" class="form-label fw-semibold">Expense Category <span class="text-danger">*</span></label>
                            <select name="category_id" id="category_id" class="form-select select2" required>
                                <option value="">-- Select Expense Category --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= (int) $cat['id'] ?>" <?= ((string) $curCatId === (string) $cat['id']) ? 'selected' : '' ?>>
                                        <?= esc($cat['category_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-sm-6">
                            <label for="vendor_id" class="form-label fw-semibold">Vendor / Supplier (Optional)</label>
                            <select name="vendor_id" id="vendor_id" class="form-select select2">
                                <option value="">-- Non-Vendor / Petty Cash --</option>
                                <?php foreach ($vendors ?? [] as $v): ?>
                                    <option value="<?= (int) $v['id'] ?>" <?= ((string) $curVendorId === (string) $v['id']) ? 'selected' : '' ?>>
                                        <?= esc($v['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-sm-6">
                            <label for="paid_to" class="form-label fw-semibold">Paid To / Payee Name</label>
                            <input type="text" class="form-control" name="paid_to" id="paid_to" value="<?= esc($curPaidTo) ?>" placeholder="e.g. TNEB, Courier, Staff Name">
                        </div>
                    </div>
                </div>

                <!-- RIGHT: Amount, GST & Payment -->
                <div class="col-lg-6 p-3 bg-light bg-opacity-25">
                    <div class="rounded-2 px-3 py-2 mb-3 text-white" style="background: linear-gradient(135deg, #4338ca 0%, #6366f1 100%);">
                        <h6 class="fw-bold mb-0 text-uppercase"><i class="fas fa-rupee-sign me-1"></i> Amount, GST &amp; Payment</h6>
                    </div>

                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label for="amount" class="form-label fw-semibold">Amount (₹) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">₹</span>
                                <input type="number" step="any" min="0.01" class="form-control fw-bold text-end no-spinner" name="amount" id="amount" value="<?= esc($enteredVal) ?>" placeholder="0.00" required>
                            </div>
                        </div>

                        <div class="col-6 col-sm-3">
                            <label for="tax_percentage" class="form-label fw-semibold">GST %</label>
                            <select name="tax_percentage" id="tax_percentage" class="form-select no-select2">
                                <option value="0" <?= $curTaxPct == 0 ? 'selected' : '' ?>>GST 0%</option>
                                <?php foreach ($taxes ?? [] as $tx): ?>
                                    <option value="<?= (float) $tx['percentage'] ?>" <?= abs($curTaxPct - (float) $tx['percentage']) < 0.01 ? 'selected' : '' ?>>
                                        GST <?= (float) $tx['percentage'] + 0 ?>%
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-6 col-sm-3">
                            <label for="is_gst_inclusive" class="form-label fw-semibold">Tax Mode</label>
                            <select name="is_gst_inclusive" id="is_gst_inclusive" class="form-select no-select2">
                                <option value="0" <?= $curIncl === 0 ? 'selected' : '' ?>>Exclusive</option>
                                <option value="1" <?= $curIncl === 1 ? 'selected' : '' ?>>Inclusive</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <div class="bg-white border rounded p-2 d-flex flex-wrap justify-content-between align-items-center gap-2 small">
                                <span>Subtotal: <strong id="expSubPreview">₹0.00</strong></span>
                                <span>GST: <strong id="expTaxPreview" class="text-primary">₹0.00</strong></span>
                                <span>Total Paid: <strong id="expTotalPreview" class="text-danger fs-6">₹0.00</strong></span>
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <label for="payment_mode" class="form-label fw-semibold">Payment Mode <span class="text-danger">*</span></label>
                            <select class="form-select no-select2" name="payment_mode" id="payment_mode" required onchange="toggleBankAccount()">
                                <?php foreach (['Cash', 'Bank Transfer', 'UPI', 'Cheque', 'Card'] as $pm): ?>
                                    <option value="<?= $pm ?>" <?= ($curMode === $pm) ? 'selected' : '' ?>><?= $pm ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-sm-6" id="bank_account_div" style="display: none;">
                            <label for="bank_account_id" class="form-label fw-semibold">Paid Through (Bank) <span class="text-danger">*</span></label>
                            <select class="form-select select2" name="bank_account_id" id="bank_account_id">
                                <option value="">-- Select Bank Account --</option>
                                <?php if (!empty($bank_accounts)): ?>
                                    <?php foreach ($bank_accounts as $account): ?>
                                        <option value="<?= (int) $account['id'] ?>" <?= ((string) $curBankId === (string) $account['id']) ? 'selected' : '' ?>>
                                            <?= esc($account['bank_name']) ?> - <?= esc($account['account_number']) ?> (Bal: ₹<?= number_format((float) $account['current_balance'], 2) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- BOTTOM: Receipt & Notes -->
            <div class="p-3">
                <div class="row g-3">
                    <div class="col-lg-5">
                        <label for="receipt_file" class="form-label fw-semibold">Receipt / Bill Attachment (Optional)</label>
                        <input type="file" class="form-control" name="receipt_file" id="receipt_file" accept=".jpg,.jpeg,.png,.webp,.pdf">
                        <small class="text-muted">Upload bill photo or PDF (JPG, PNG, WEBP, PDF).</small>
                        <?php if (!empty($expense['receipt_file']) && file_exists(FCPATH . 'uploads/expenses/' . $expense['receipt_file'])): ?>
                            <div class="mt-2">
                                <a href="<?= base_url('uploads/expenses/' . rawurlencode($expense['receipt_file'])) ?>" target="_blank" class="btn btn-sm btn-outline-info">
                                    <i class="fas fa-paperclip me-1"></i> View Current Receipt
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-lg-7">
                        <label for="description" class="form-label fw-semibold">Notes / Description</label>
                        <textarea class="form-control" name="description" id="description" rows="2" placeholder="What was this expense for? (e.g. Electricity bill for May, Loom spares, Courier charges...)"><?= esc($curDesc) ?></textarea>
                    </div>
                </div>
            </div>

            <div class="card-footer bg-light p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <a href="<?= site_url('expenses') ?>" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Cancel
                </a>
                <button type="submit" class="btn btn-primary fw-bold px-4 ms-auto">
                    <i class="fas fa-save me-1"></i> <?= $isEdit ? 'Update Expense' : 'Save Expense' ?>
                </button>
            </div>
        </div>
    </form>
</div>

<script>
function toggleBankAccount() {
    const mode = (document.getElementById('payment_mode').value || '').toLowerCase();
    const bankDiv = document.getElementById('bank_account_div');
    const bankSelect = document.getElementById('bank_account_id');

    if (mode !== 'cash') {
        bankDiv.style.display = 'block';
        bankSelect.setAttribute('required', 'required');
    } else {
        bankDiv.style.display = 'none';
        bankSelect.removeAttribute('required');
        if (window.jQuery && $(bankSelect).data('select2')) {
            $(bankSelect).val('').trigger('change.select2');
        } else {
            bankSelect.value = '';
        }
    }
}

function recalcExpensePreview() {
    const amt = Math.max(0, parseFloat(document.getElementById('amount')?.value || 0) || 0);
    const pct = Math.max(0, parseFloat(document.getElementById('tax_percentage')?.value || 0) || 0);
    const incl = document.getElementById('is_gst_inclusive')?.value === '1';

    let sub = amt, tax = 0, total = amt;
    if (pct > 0) {
        if (incl) {
            total = amt;
            sub = amt / (1 + (pct / 100));
            tax = total - sub;
        } else {
            sub = amt;
            tax = amt * (pct / 100);
            total = sub + tax;
        }
    }
    const fmt = n => '₹' + n.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const subEl = document.getElementById('expSubPreview');
    const taxEl = document.getElementById('expTaxPreview');
    const totEl = document.getElementById('expTotalPreview');
    if (subEl) subEl.textContent = fmt(sub);
    if (taxEl) taxEl.textContent = fmt(tax);
    if (totEl) totEl.textContent = fmt(total);
}

document.addEventListener('DOMContentLoaded', function() {
    toggleBankAccount();
    recalcExpensePreview();
    ['amount', 'tax_percentage', 'is_gst_inclusive'].forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input', recalcExpensePreview);
            el.addEventListener('change', recalcExpensePreview);
        }
    });
});
</script>
<?= $this->endSection() ?>
