<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= isset($expense) ? 'Edit Expense' : 'Record Expense' ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$isEdit      = !empty($expense);
$actionUrl   = $isEdit ? site_url('expenses/update/' . $expense['id']) : site_url('expenses/store');
$curCatId    = old('category_id', $expense['category_id'] ?? '');
$curVendorId = old('vendor_id', $expense['vendor_id'] ?? (!empty($preselected_vendor_id) ? $preselected_vendor_id : ''));
$curPaidTo   = old('paid_to', $expense['paid_to'] ?? '');
$curDate     = old('expense_date', $isEdit ? date('Y-m-d', strtotime($expense['expense_date'])) : date('Y-m-d'));
$curRefNo    = old('reference_number', $expense['reference_number'] ?? ($next_reference_no ?? ''));
$curGstBill  = (int) old('is_gst_bill', ($expense['is_gst_bill'] ?? ((!empty($expense['tax_amount']) && (float) $expense['tax_amount'] > 0) ? 1 : 0)));
$curInter    = (int) old('is_inter_state', $expense['is_inter_state'] ?? 0);
$curGstin    = old('vendor_gstin', $expense['vendor_gstin'] ?? '');
$curIncl     = (int) old('is_gst_inclusive', $expense['is_gst_inclusive'] ?? 0);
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

$expenseItems = !empty($items) ? $items : [];
if (empty($expenseItems)) {
    if ($isEdit && (float) ($expense['amount'] ?? 0) > 0) {
        $expenseItems[] = [
            'category_id'    => $expense['category_id'] ?? '',
            'description'    => $expense['description'] ?: ($expense['category'] ?? 'Expense'),
            'hsn_code'       => '',
            'quantity'       => 1,
            'rate'           => ($curIncl === 1) ? (float) $expense['amount'] : ((float) ($expense['subtotal'] ?? 0) > 0 ? (float) $expense['subtotal'] : (float) $expense['amount']),
            'tax_percentage' => (float) ($expense['tax_percentage'] ?? 0),
            'amount'         => (float) $expense['amount'],
        ];
    } else {
        $expenseItems[] = [
            'category_id'    => '',
            'description'    => '',
            'hsn_code'       => '',
            'quantity'       => 1,
            'rate'           => 0,
            'tax_percentage' => 0,
            'amount'         => 0,
        ];
    }
}
?>

<style>
    .gst-container { font-size: 0.85rem; }
    .gst-container .form-label {
        font-weight: 600;
        margin-bottom: 2px;
        color: #444;
        font-size: 0.75rem;
        text-transform: uppercase;
    }
    .gst-table th {
        background-color: #f8fafc !important;
        color: #475569;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        vertical-align: middle;
        padding: 8px 6px !important;
        border-bottom: 2px solid #e2e8f0 !important;
    }
    .gst-table td { padding: 4px !important; vertical-align: middle; }
    .gst-summary-table td { padding: 6px 12px; vertical-align: middle; border-bottom: 1px solid #dee2e6; }
    .gst-summary-label { font-weight: 600; color: #333; }
    .grand-total-row { background-color: #e9ecef; font-size: 1.05rem; font-weight: bold; }
</style>

<div class="gst-container container-fluid px-2 px-sm-3 mb-4">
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
                    <i class="fas fa-file-invoice-dollar me-2"></i><?= $isEdit ? 'Edit Itemised Expense Bill' : 'New Itemised Expense Bill' ?>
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

                    <div class="row g-2">
                        <div class="col-sm-6">
                            <label for="expense_date" class="form-label">Expense Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="expense_date" id="expense_date" value="<?= esc($curDate) ?>" required>
                        </div>

                        <div class="col-sm-6">
                            <label for="reference_number" class="form-label">Reference / Bill #</label>
                            <input type="text" class="form-control fw-semibold" name="reference_number" id="reference_number" value="<?= esc($curRefNo) ?>" placeholder="EXP-0001 / Bill # / UTR">
                        </div>

                        <div class="col-12">
                            <label for="category_id" class="form-label">Primary Expense Category <span class="text-danger">*</span></label>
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
                            <label for="vendor_id" class="form-label">Vendor / Supplier (Optional)</label>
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
                            <label for="paid_to" class="form-label">Paid To / Payee Name</label>
                            <input type="text" class="form-control" name="paid_to" id="paid_to" value="<?= esc($curPaidTo) ?>" placeholder="e.g. TNEB, Courier, Staff Name">
                        </div>
                    </div>
                </div>

                <!-- RIGHT: Payment & Tax Mode -->
                <div class="col-lg-6 p-3 bg-light bg-opacity-25">
                    <div class="rounded-2 px-3 py-2 mb-3 text-white" style="background: linear-gradient(135deg, #4338ca 0%, #6366f1 100%);">
                        <h6 class="fw-bold mb-0 text-uppercase"><i class="fas fa-credit-card me-1"></i> Payment &amp; Tax Settings</h6>
                    </div>

                    <div class="row g-2">
                        <div class="col-sm-6">
                            <label for="payment_mode" class="form-label">Payment Mode <span class="text-danger">*</span></label>
                            <select class="form-select no-select2" name="payment_mode" id="payment_mode" required onchange="toggleBankAccount()">
                                <?php foreach (['Cash', 'Bank Transfer', 'UPI', 'Cheque', 'Card'] as $pm): ?>
                                    <option value="<?= $pm ?>" <?= ($curMode === $pm) ? 'selected' : '' ?>><?= $pm ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-sm-6">
                            <label for="is_gst_bill" class="form-label">Bill Type (GST / Non-GST)</label>
                            <select name="is_gst_bill" id="is_gst_bill" class="form-select no-select2 fw-semibold">
                                <option value="0" <?= $curGstBill === 0 ? 'selected' : '' ?>>Non-GST Bill (No Tax)</option>
                                <option value="1" <?= $curGstBill === 1 ? 'selected' : '' ?>>GST Bill (Item-wise Tax)</option>
                            </select>
                        </div>

                        <div class="col-sm-4 exp-gst-only" style="<?= $curGstBill === 1 ? '' : 'display: none;' ?>">
                            <label for="is_inter_state" class="form-label">Supply Type</label>
                            <select name="is_inter_state" id="is_inter_state" class="form-select no-select2">
                                <option value="0" <?= $curInter === 0 ? 'selected' : '' ?>>Intra-State (CGST+SGST)</option>
                                <option value="1" <?= $curInter === 1 ? 'selected' : '' ?>>Inter-State (IGST)</option>
                            </select>
                        </div>

                        <div class="col-sm-4 exp-gst-only" style="<?= $curGstBill === 1 ? '' : 'display: none;' ?>">
                            <label for="is_gst_inclusive" class="form-label">Rate Tax Mode</label>
                            <select name="is_gst_inclusive" id="is_gst_inclusive" class="form-select no-select2">
                                <option value="0" <?= $curIncl === 0 ? 'selected' : '' ?>>GST Exclusive</option>
                                <option value="1" <?= $curIncl === 1 ? 'selected' : '' ?>>GST Inclusive</option>
                            </select>
                        </div>

                        <div class="col-sm-4 exp-gst-only" style="<?= $curGstBill === 1 ? '' : 'display: none;' ?>">
                            <label for="vendor_gstin" class="form-label">Vendor GSTIN</label>
                            <input type="text" class="form-control text-uppercase" name="vendor_gstin" id="vendor_gstin" value="<?= esc($curGstin) ?>" placeholder="33AAAAA0000A1Z5">
                        </div>

                        <div class="col-12" id="bank_account_div" style="display: none;">
                            <label for="bank_account_id" class="form-label">Paid Through (Bank Account) <span class="text-danger">*</span></label>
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

                        <div class="col-12">
                            <label for="receipt_file" class="form-label">Receipt / Bill Attachment (Optional)</label>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <input type="file" class="form-control flex-grow-1" name="receipt_file" id="receipt_file" accept=".jpg,.jpeg,.png,.webp,.pdf" style="min-width: 190px;">
                                <input type="file" id="expReceiptCamFallback" accept="image/*" capture="environment" class="d-none">
                                <button type="button" class="btn btn-sm btn-outline-success text-nowrap erp-touch-only" id="btnOpenExpCamera">
                                    <i class="fas fa-camera me-1"></i> Camera
                                </button>
                            </div>
                            <div id="expReceiptPreviewWrap" class="mt-2 d-none">
                                <img id="expReceiptPreviewImg" src="" alt="Receipt Preview" class="img-thumbnail" style="max-height: 80px;">
                                <span id="expReceiptPreviewName" class="small text-success fw-semibold ms-2"></span>
                            </div>
                            <?php if (!empty($expense['receipt_file']) && file_exists(FCPATH . 'uploads/expenses/' . $expense['receipt_file'])): ?>
                                <div class="mt-1">
                                    <a href="<?= base_url('uploads/expenses/' . rawurlencode($expense['receipt_file'])) ?>" target="_blank" class="btn btn-xs btn-outline-info py-0 px-2 small">
                                        <i class="fas fa-paperclip me-1"></i> View Current Receipt
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ITEMISED EXPENSE LINE ITEMS HEADER -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 text-white border-bottom border-secondary-subtle p-2 px-3" style="background: linear-gradient(135deg, #5b21b6 0%, #7c3aed 100%);">
                <h6 class="mb-0 text-uppercase fw-bold"><i class="fas fa-list me-1"></i> Expense Line Items</h6>
                <button type="button" id="btnAddExpItem" class="btn btn-sm btn-success">
                    <i class="fas fa-plus me-1"></i> Add Item Row
                </button>
            </div>

            <!-- ITEMISED EXPENSE TABLE -->
            <div class="table-responsive erp-table-wrap-visible p-0 m-0 border-bottom border-secondary-subtle">
                <table class="table table-bordered gst-table mb-0 align-middle erp-responsive-items-table" id="expenseItemsTable">
                    <thead>
                        <tr>
                            <th width="4%" class="text-center">#</th>
                            <th width="22%">Sub-Category (Optional)</th>
                            <th width="26%">Item / Expense Description</th>
                            <th width="10%">HSN / SAC</th>
                            <th width="8%" class="text-center">Qty</th>
                            <th width="11%" class="text-end">Rate (₹)</th>
                            <th width="9%" class="exp-gst-col" style="<?= $curGstBill === 1 ? '' : 'display: none;' ?>">GST %</th>
                            <th width="12%" class="text-end">Amount (₹)</th>
                            <th width="5%" class="text-center"><i class="fas fa-trash"></i></th>
                        </tr>
                    </thead>
                    <tbody id="expItemsBody">
                        <?php foreach ($expenseItems as $idx => $it): ?>
                        <tr class="exp-item-row">
                            <td class="text-center fw-bold text-muted exp-row-num erp-col-num"><?= $idx + 1 ?></td>
                            <td data-label="Sub-Category">
                                <select name="items[<?= $idx ?>][category_id]" class="form-select form-select-sm exp-cat-select">
                                    <option value="">-- Same as Primary --</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= (int) $cat['id'] ?>" <?= ((int) ($it['category_id'] ?? 0) === (int) $cat['id']) ? 'selected' : '' ?>>
                                            <?= esc($cat['category_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td class="erp-col-full" data-label="Item / Expense Description">
                                <input type="text" name="items[<?= $idx ?>][description]" class="form-control form-control-sm exp-desc" value="<?= esc($it['description'] ?? '') ?>" placeholder="e.g. Loom Belt, Electricity Unit Charge, Tea &amp; Snacks...">
                            </td>
                            <td data-label="HSN / SAC"><input type="text" name="items[<?= $idx ?>][hsn_code]" class="form-control form-control-sm exp-hsn" value="<?= esc($it['hsn_code'] ?? '') ?>"></td>
                            <td data-label="Qty"><input type="number" step="any" min="0.01" name="items[<?= $idx ?>][quantity]" class="form-control form-control-sm text-center exp-qty no-spinner" value="<?= esc($it['quantity'] ?? 1) ?>"></td>
                            <td data-label="Rate (₹)"><input type="number" step="any" min="0" name="items[<?= $idx ?>][rate]" class="form-control form-control-sm text-end exp-rate no-spinner" value="<?= esc($it['rate'] ?? 0) ?>"></td>
                            <td data-label="GST %" class="exp-gst-col" style="<?= $curGstBill === 1 ? '' : 'display: none;' ?>">
                                <select name="items[<?= $idx ?>][tax_percentage]" class="form-select form-select-sm exp-tax">
                                    <option value="0">GST 0%</option>
                                    <?php foreach ($taxes ?? [] as $tx): ?>
                                        <option value="<?= (float) $tx['percentage'] ?>" <?= (abs((float) ($it['tax_percentage'] ?? 0) - (float) $tx['percentage']) < 0.01) ? 'selected' : '' ?>>
                                            GST <?= (float) $tx['percentage'] + 0 ?>%
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td class="erp-col-amount" data-label="Amount (₹)"><input type="text" class="form-control form-control-sm text-end fw-bold exp-amt bg-light" value="<?= number_format((float) ($it['amount'] ?? 0), 2, '.', '') ?>" readonly></td>
                            <td class="text-center text-nowrap erp-col-actions">
                                <button type="button" class="btn btn-sm btn-link text-success p-0 me-1 exp-add-below" title="Add Row Below"><i class="fas fa-plus-circle"></i></button>
                                <button type="button" class="btn btn-sm btn-link text-danger p-0 exp-del-row" title="Remove"><i class="fas fa-times-circle"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- BOTTOM: Notes & Summary -->
            <div class="row g-0">
                <div class="col-lg-7 border-bottom border-bottom-lg-0 border-end-lg border-secondary-subtle p-3">
                    <label for="description" class="form-label">Notes / Overall Remarks</label>
                    <textarea class="form-control bg-light" name="description" id="description" rows="4" placeholder="Additional bill remarks or approval notes..."><?= esc($curDesc) ?></textarea>
                </div>
                <div class="col-lg-5">
                    <table class="table table-borderless gst-summary-table mb-0 w-100">
                        <tr>
                            <td width="45%" class="gst-summary-label">Total Quantity</td>
                            <td width="55%"><input type="text" id="expTotalQty" class="form-control text-end fw-bold bg-light" readonly value="0"></td>
                        </tr>
                        <tr>
                            <td class="gst-summary-label">Subtotal (Excl. GST)</td>
                            <td><input type="text" id="expSubtotal" class="form-control text-end fw-bold bg-light" readonly value="0.00"></td>
                        </tr>
                        <tbody id="expTaxBreakdownBody" class="exp-gst-only" style="<?= $curGstBill === 1 ? '' : 'display: none;' ?>"></tbody>
                        <tr class="exp-gst-only" style="<?= $curGstBill === 1 ? '' : 'display: none;' ?>">
                            <td class="gst-summary-label">Total GST</td>
                            <td><input type="text" id="expTaxTotal" class="form-control text-end fw-bold text-primary bg-light" readonly value="0.00"></td>
                        </tr>
                        <tr>
                            <td class="gst-summary-label">Round Off</td>
                            <td>
                                <input type="number" step="any" name="roundoff_amount" id="expRoundoff" class="form-control text-end no-spinner"
                                    data-auto="<?= $isEdit ? 'false' : 'true' ?>"
                                    value="<?= esc(number_format((float) old('roundoff_amount', $expense['roundoff_amount'] ?? 0), 2, '.', '')) ?>">
                            </td>
                        </tr>
                        <tr class="grand-total-row border-top border-secondary-subtle">
                            <td class="py-3">Total Paid (₹)</td>
                            <td class="py-3">
                                <input type="text" name="amount" id="expGrandTotal" class="form-control text-end fw-bold bg-transparent border-0 fs-5 text-danger" readonly value="<?= esc(number_format((float) ($expense['amount'] ?? 0), 2, '.', '')) ?>">
                            </td>
                        </tr>
                    </table>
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

document.addEventListener('DOMContentLoaded', function() {
    toggleBankAccount();

    const bodyEl      = document.getElementById('expItemsBody');
    const btnAdd      = document.getElementById('btnAddExpItem');
    const gstBillSel  = document.getElementById('is_gst_bill');
    const interSel    = document.getElementById('is_inter_state');
    const inclSel     = document.getElementById('is_gst_inclusive');
    const vendorSel   = document.getElementById('vendor_id');
    const gstinInp    = document.getElementById('vendor_gstin');
    const taxBodyEl   = document.getElementById('expTaxBreakdownBody');
    const roundoffInp = document.getElementById('expRoundoff');
    let rowIdx        = <?= count($expenseItems) ?>;

    function isGstBillEnabled() {
        return gstBillSel && gstBillSel.value === '1';
    }

    function applyGstBillVisibility() {
        const enabled = isGstBillEnabled();
        document.querySelectorAll('.exp-gst-only').forEach(el => {
            el.style.display = enabled ? '' : 'none';
        });
        document.querySelectorAll('.exp-gst-col').forEach(el => {
            el.style.display = enabled ? '' : 'none';
        });
        recalcExpItems();
    }

    const catOptsHtml = `<option value="">-- Same as Primary --</option><?php foreach ($categories as $cat): ?><option value="<?= (int) $cat['id'] ?>"><?= esc($cat['category_name']) ?></option><?php endforeach; ?>`;
    const taxOptsHtml = `<option value="0">GST 0%</option><?php foreach ($taxes ?? [] as $tx): ?><option value="<?= (float) $tx['percentage'] ?>">GST <?= (float) $tx['percentage'] + 0 ?>%</option><?php endforeach; ?>`;

    function renumberExpRows() {
        bodyEl.querySelectorAll('.exp-item-row').forEach((tr, i) => {
            const n = tr.querySelector('.exp-row-num');
            if (n) n.textContent = String(i + 1);
        });
    }

    function recalcExpItems() {
        const gstEnabled = isGstBillEnabled();
        const isInter    = gstEnabled && interSel && interSel.value === '1';
        const isIncl     = gstEnabled && inclSel && inclSel.value === '1';
        let totalQty = 0;
        let subSum   = 0;
        let taxSum   = 0;
        const taxBuckets = {};

        bodyEl.querySelectorAll('.exp-item-row').forEach(tr => {
            const qty  = parseFloat(tr.querySelector('.exp-qty')?.value || 0) || 0;
            const rate = parseFloat(tr.querySelector('.exp-rate')?.value || 0) || 0;
            const pct  = gstEnabled ? (parseFloat(tr.querySelector('.exp-tax')?.value || 0) || 0) : 0;
            const gross = qty * rate;

            let base = gross, tax = 0, amt = gross;
            if (pct > 0) {
                if (isIncl) {
                    amt  = gross;
                    base = gross / (1 + (pct / 100));
                    tax  = amt - base;
                } else {
                    base = gross;
                    tax  = gross * (pct / 100);
                    amt  = base + tax;
                }
                const key = pct.toString();
                taxBuckets[key] = (taxBuckets[key] || 0) + tax;
            }
            const amtEl = tr.querySelector('.exp-amt');
            if (amtEl) amtEl.value = amt.toFixed(2);
            totalQty += qty;
            subSum   += base;
            taxSum   += tax;
        });

        if (taxBodyEl) {
            let html = '';
            if (gstEnabled) {
                Object.keys(taxBuckets).sort((a, b) => parseFloat(a) - parseFloat(b)).forEach(rateStr => {
                    const amt = taxBuckets[rateStr];
                    if (isInter) {
                        html += `<tr><td class="gst-summary-label text-primary">Add: IGST (${rateStr}%)</td><td class="text-end fw-semibold text-primary">₹${amt.toFixed(2)}</td></tr>`;
                    } else {
                        const halfRate = (parseFloat(rateStr) / 2).toFixed(2).replace(/\.00$/, '').replace(/(\.\d)0$/, '$1');
                        const halfAmt  = (amt / 2).toFixed(2);
                        html += `<tr><td class="gst-summary-label text-primary">Add: CGST (${halfRate}%)</td><td class="text-end fw-semibold text-primary">₹${halfAmt}</td></tr>`;
                        html += `<tr><td class="gst-summary-label text-primary">Add: SGST (${halfRate}%)</td><td class="text-end fw-semibold text-primary">₹${halfAmt}</td></tr>`;
                    }
                });
            }
            taxBodyEl.innerHTML = html;
        }

        const preRound = subSum + taxSum;
        let roundoff = parseFloat(roundoffInp?.value || 0) || 0;
        if (roundoffInp && roundoffInp.dataset.auto !== 'false') {
            roundoff = Math.round(preRound) - preRound;
            roundoffInp.value = roundoff.toFixed(2);
        }

        const qtyEl = document.getElementById('expTotalQty');
        const subEl = document.getElementById('expSubtotal');
        const taxEl = document.getElementById('expTaxTotal');
        const totEl = document.getElementById('expGrandTotal');
        if (qtyEl) qtyEl.value = Number.isInteger(totalQty) ? String(totalQty) : totalQty.toFixed(2);
        if (subEl) subEl.value = subSum.toFixed(2);
        if (taxEl) taxEl.value = taxSum.toFixed(2);
        if (totEl) totEl.value = Math.max(0, preRound + roundoff).toFixed(2);
    }

    function addExpRow(afterRow = null) {
        const idx = rowIdx++;
        const gstStyle = isGstBillEnabled() ? '' : 'display: none;';
        const tr = document.createElement('tr');
        tr.className = 'exp-item-row';
        tr.innerHTML = `
            <td class="text-center fw-bold text-muted exp-row-num erp-col-num">1</td>
            <td data-label="Sub-Category"><select name="items[${idx}][category_id]" class="form-select form-select-sm exp-cat-select">${catOptsHtml}</select></td>
            <td class="erp-col-full" data-label="Item / Expense Description"><input type="text" name="items[${idx}][description]" class="form-control form-control-sm exp-desc" placeholder="e.g. Loom Belt, Electricity Unit Charge, Tea &amp; Snacks..."></td>
            <td data-label="HSN / SAC"><input type="text" name="items[${idx}][hsn_code]" class="form-control form-control-sm exp-hsn"></td>
            <td data-label="Qty"><input type="number" step="any" min="0.01" name="items[${idx}][quantity]" class="form-control form-control-sm text-center exp-qty no-spinner" value="1"></td>
            <td data-label="Rate (₹)"><input type="number" step="any" min="0" name="items[${idx}][rate]" class="form-control form-control-sm text-end exp-rate no-spinner" value="0"></td>
            <td data-label="GST %" class="exp-gst-col" style="${gstStyle}"><select name="items[${idx}][tax_percentage]" class="form-select form-select-sm exp-tax">${taxOptsHtml}</select></td>
            <td class="erp-col-amount" data-label="Amount (₹)"><input type="text" class="form-control form-control-sm text-end fw-bold exp-amt bg-light" value="0.00" readonly></td>
            <td class="text-center text-nowrap erp-col-actions">
                <button type="button" class="btn btn-sm btn-link text-success p-0 me-1 exp-add-below" title="Add Row Below"><i class="fas fa-plus-circle"></i></button>
                <button type="button" class="btn btn-sm btn-link text-danger p-0 exp-del-row" title="Remove"><i class="fas fa-times-circle"></i></button>
            </td>
        `;
        if (afterRow && afterRow.parentNode === bodyEl) {
            afterRow.insertAdjacentElement('afterend', tr);
        } else {
            bodyEl.appendChild(tr);
        }
        if (window.initStyledSelects) window.initStyledSelects(tr);
        renumberExpRows();
        recalcExpItems();
        return tr;
    }

    if (btnAdd) btnAdd.addEventListener('click', () => addExpRow());
    if (gstBillSel) gstBillSel.addEventListener('change', applyGstBillVisibility);
    if (interSel) interSel.addEventListener('change', recalcExpItems);
    if (inclSel) inclSel.addEventListener('change', recalcExpItems);
    if (vendorSel) {
        $(vendorSel).on('change', function() {
            const vid = this.value;
            if (!vid) return;
            fetch('<?= site_url('vendors/details') ?>/' + vid)
                .then(r => r.json())
                .then(data => {
                    if (!data || data.status !== 'success') return;
                    if (interSel) interSel.value = data.is_inter_state ? '1' : '0';
                    if (gstinInp && data.gstin && data.gstin !== 'N/A') {
                        gstinInp.value = data.gstin;
                        if (gstBillSel && gstBillSel.value === '0') {
                            gstBillSel.value = '1';
                        }
                    }
                    applyGstBillVisibility();
                })
                .catch(() => {});
        });
    }
    if (roundoffInp) {
        roundoffInp.addEventListener('input', function() {
            this.dataset.auto = 'false';
            recalcExpItems();
        });
    }

    $(document).on('input change', '.exp-qty, .exp-rate, .exp-tax', recalcExpItems);
    $(document).on('click', '.exp-add-below', function() { addExpRow(this.closest('tr')); });
    $(document).on('click', '.exp-del-row', function() {
        if (bodyEl.querySelectorAll('.exp-item-row').length <= 1) {
            const tr = this.closest('tr');
            $(tr.querySelector('.exp-cat-select')).val('').trigger('change.select2');
            tr.querySelector('.exp-desc').value = '';
            tr.querySelector('.exp-hsn').value  = '';
            tr.querySelector('.exp-qty').value  = '1';
            tr.querySelector('.exp-rate').value = '0';
            $(tr.querySelector('.exp-tax')).val('0').trigger('change.select2');
        } else {
            this.closest('tr').remove();
            renumberExpRows();
        }
        recalcExpItems();
    });

    $(document).on('input', '.exp-desc', function() {
        const tr = this.closest('tr');
        const rows = bodyEl.querySelectorAll('.exp-item-row');
        if (this.value.trim() !== '' && rows.length && tr === rows[rows.length - 1]) {
            addExpRow();
        }
    });

    $(document).on('keydown', '.exp-desc', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const tr = this.closest('tr');
            let nextRow = tr ? tr.nextElementSibling : null;
            if (!nextRow || !nextRow.classList.contains('exp-item-row')) {
                nextRow = addExpRow();
            }
            const nextDesc = nextRow ? nextRow.querySelector('.exp-desc') : null;
            if (nextDesc) nextDesc.focus();
        }
    });

    recalcExpItems();
});
</script>
<div class="modal fade" id="expCameraModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title fw-bold"><i class="fas fa-camera text-success me-1"></i> Capture Receipt / Bill</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-2 bg-dark">
                <video id="expCamVideo" autoplay muted playsinline webkit-playsinline class="w-100 rounded" style="max-height: 60vh;"></video>
                <canvas id="expCamCanvas" class="d-none"></canvas>
            </div>
            <div class="modal-footer py-2 justify-content-between">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-sm btn-success px-3" id="expCamCaptureBtn">
                    <i class="fas fa-camera me-1"></i> Capture Photo
                </button>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const camBtn       = document.getElementById('btnOpenExpCamera');
    const fileInput    = document.getElementById('receipt_file');
    const fallbackInp  = document.getElementById('expReceiptCamFallback');
    const previewWrap  = document.getElementById('expReceiptPreviewWrap');
    const previewImg   = document.getElementById('expReceiptPreviewImg');
    const previewName  = document.getElementById('expReceiptPreviewName');
    const modalEl      = document.getElementById('expCameraModal');
    const videoEl      = document.getElementById('expCamVideo');
    const canvasEl     = document.getElementById('expCamCanvas');
    const captureBtn   = document.getElementById('expCamCaptureBtn');
    let activeStream   = null;

    function stopExpStream() {
        if (activeStream) {
            activeStream.getTracks().forEach(t => t.stop());
            activeStream = null;
        }
        if (videoEl) videoEl.srcObject = null;
    }

    function attachFileAndPreview(file) {
        if (!file || !fileInput) return;
        const dt = new DataTransfer();
        dt.items.add(file);
        fileInput.files = dt.files;
        if (previewWrap && previewName) {
            previewWrap.classList.remove('d-none');
            previewName.textContent = file.name;
            if (previewImg && file.type.startsWith('image/')) {
                previewImg.src = URL.createObjectURL(file);
                previewImg.classList.remove('d-none');
            } else if (previewImg) {
                previewImg.classList.add('d-none');
            }
        }
    }

    if (fileInput) {
        fileInput.addEventListener('change', function() {
            if (this.files && this.files[0]) attachFileAndPreview(this.files[0]);
        });
    }

    if (modalEl) modalEl.addEventListener('hidden.bs.modal', stopExpStream);

    if (camBtn) {
        camBtn.addEventListener('click', function() {
            var isIOS = Boolean(window.ERP_IS_IOS) || /iPad|iPhone|iPod/i.test(navigator.userAgent || '') || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
            if (isIOS || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                if (fallbackInp) {
                    fallbackInp.value = '';
                    fallbackInp.click();
                }
                return;
            }
            navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false })
                .then(stream => {
                    activeStream = stream;
                    videoEl.muted = true;
                    videoEl.setAttribute('playsinline', '');
                    videoEl.setAttribute('webkit-playsinline', '');
                    videoEl.srcObject = stream;
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                    videoEl.play().catch(function() {});
                })
                .catch(() => {
                    if (fallbackInp) {
                        fallbackInp.value = '';
                        fallbackInp.click();
                    }
                });
        });
    }

    if (fallbackInp) {
        fallbackInp.addEventListener('change', function() {
            if (this.files && this.files[0]) attachFileAndPreview(this.files[0]);
        });
    }

    if (captureBtn) {
        captureBtn.addEventListener('click', function() {
            if (!videoEl || !canvasEl) return;
            canvasEl.width  = videoEl.videoWidth || 1280;
            canvasEl.height = videoEl.videoHeight || 720;
            canvasEl.getContext('2d').drawImage(videoEl, 0, 0, canvasEl.width, canvasEl.height);
            canvasEl.toBlob(function(blob) {
                if (!blob) return;
                const file = new File([blob], 'expense_receipt_' + Date.now() + '.jpg', { type: 'image/jpeg' });
                attachFileAndPreview(file);
                bootstrap.Modal.getInstance(modalEl)?.hide();
            }, 'image/jpeg', 0.88);
        });
    }
});
</script>
<?= $this->endSection() ?>
