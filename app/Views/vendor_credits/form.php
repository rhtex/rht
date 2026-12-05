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
                    <label class="form-label fw-semibold">Total Credit Amount (₹) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="amount" id="totalCreditAmount" class="form-control text-end fw-bold" value="<?= esc($amountVal) ?>" required>
                </div>

                <!-- Line Items -->
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label fw-bold mb-0"><i class="fas fa-list me-1 text-primary"></i> Line Items (Optional)</label>
                        <button type="button" id="btnAddVcItem" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-plus me-1"></i> Add Item
                        </button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle mb-0" id="vcItemsTable">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 24%;">Product</th>
                                    <th style="width: 24%;">Description</th>
                                    <th style="width: 11%;">HSN</th>
                                    <th style="width: 10%;" class="text-center">Qty</th>
                                    <th style="width: 12%;" class="text-end">Rate</th>
                                    <th style="width: 11%;">GST %</th>
                                    <th style="width: 12%;" class="text-end">Amount</th>
                                    <th style="width: 4%;"></th>
                                </tr>
                            </thead>
                            <tbody id="vcItemsBody">
                                <?php
                                $existingItems = !empty($credit['items']) ? $credit['items'] : [];
                                foreach ($existingItems as $idx => $it):
                                ?>
                                <tr class="vc-item-row">
                                    <td>
                                        <select name="items[<?= $idx ?>][product_id]" class="form-select form-select-sm vc-prod-select select2">
                                            <option value="">-- Custom --</option>
                                            <?php foreach ($products ?? [] as $p): ?>
                                                <option value="<?= (int) $p['id'] ?>"
                                                    data-name="<?= esc($p['product_name']) ?>"
                                                    data-hsn="<?= esc($p['hsn_code'] ?? '') ?>"
                                                    data-rate="<?= esc($p['purchase_rate'] ?? ($p['rate'] ?? 0)) ?>"
                                                    data-tax="<?= esc($p['tax_percentage'] ?? 0) ?>"
                                                    <?= ((int) ($it['product_id'] ?? 0) === (int) $p['id']) ? 'selected' : '' ?>>
                                                    <?= esc($p['product_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td><input type="text" name="items[<?= $idx ?>][description]" class="form-control form-control-sm vc-desc" value="<?= esc($it['description'] ?? '') ?>"></td>
                                    <td><input type="text" name="items[<?= $idx ?>][hsn_code]" class="form-control form-control-sm vc-hsn" value="<?= esc($it['hsn_code'] ?? '') ?>"></td>
                                    <td><input type="number" step="any" min="0.01" name="items[<?= $idx ?>][quantity]" class="form-control form-control-sm text-center vc-qty" value="<?= esc($it['quantity'] ?? 1) ?>"></td>
                                    <td><input type="number" step="any" min="0" name="items[<?= $idx ?>][rate]" class="form-control form-control-sm text-end vc-rate" value="<?= esc($it['rate'] ?? 0) ?>"></td>
                                    <td>
                                        <select name="items[<?= $idx ?>][tax_percentage]" class="form-select form-select-sm vc-tax">
                                            <option value="0">GST 0%</option>
                                            <?php foreach ($taxes ?? [] as $tx): ?>
                                                <option value="<?= $tx['percentage'] ?>" <?= ((float) ($it['tax_percentage'] ?? 0) == (float) $tx['percentage']) ? 'selected' : '' ?>>
                                                    GST <?= $tx['percentage'] + 0 ?>%
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td><input type="text" class="form-control form-control-sm text-end fw-bold vc-amt bg-light" value="<?= number_format((float) ($it['amount'] ?? 0), 2, '.', '') ?>" readonly></td>
                                    <td class="text-center"><button type="button" class="btn btn-sm btn-link text-danger p-0 vc-del-row"><i class="fas fa-times"></i></button></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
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
    const itemsBody = document.getElementById('vcItemsBody');
    const btnAddItem = document.getElementById('btnAddVcItem');
    const totalAmountInp = document.getElementById('totalCreditAmount');
    let rowIdx = <?= !empty($credit['items']) ? count($credit['items']) : 0 ?>;

    const prodOptionsHtml = `<option value="">-- Custom --</option><?php foreach ($products ?? [] as $p): ?><option value="<?= (int) $p['id'] ?>" data-name="<?= esc($p['product_name']) ?>" data-hsn="<?= esc($p['hsn_code'] ?? '') ?>" data-rate="<?= esc($p['purchase_rate'] ?? ($p['rate'] ?? 0)) ?>" data-tax="<?= esc($p['tax_percentage'] ?? 0) ?>"><?= esc($p['product_name']) ?></option><?php endforeach; ?>`;
    const taxOptionsHtml = `<option value="0">GST 0%</option><?php foreach ($taxes ?? [] as $tx): ?><option value="<?= $tx['percentage'] ?>">GST <?= $tx['percentage'] + 0 ?>%</option><?php endforeach; ?>`;

    function recalcVcItems() {
        let sum = 0;
        let hasRows = false;
        itemsBody.querySelectorAll('.vc-item-row').forEach(tr => {
            hasRows = true;
            const qty  = parseFloat(tr.querySelector('.vc-qty')?.value || 0) || 0;
            const rate = parseFloat(tr.querySelector('.vc-rate')?.value || 0) || 0;
            const tax  = parseFloat(tr.querySelector('.vc-tax')?.value || 0) || 0;
            const base = qty * rate;
            const amt  = base + (base * (tax / 100));
            const amtEl = tr.querySelector('.vc-amt');
            if (amtEl) amtEl.value = amt.toFixed(2);
            sum += amt;
        });
        if (hasRows && totalAmountInp && sum > 0) {
            totalAmountInp.value = sum.toFixed(2);
        }
    }

    if (btnAddItem && itemsBody) {
        btnAddItem.addEventListener('click', function() {
            const idx = rowIdx++;
            const tr = document.createElement('tr');
            tr.className = 'vc-item-row';
            tr.innerHTML = `
                <td><select name="items[${idx}][product_id]" class="form-select form-select-sm vc-prod-select select2">${prodOptionsHtml}</select></td>
                <td><input type="text" name="items[${idx}][description]" class="form-control form-control-sm vc-desc" placeholder="Item description"></td>
                <td><input type="text" name="items[${idx}][hsn_code]" class="form-control form-control-sm vc-hsn"></td>
                <td><input type="number" step="any" min="0.01" name="items[${idx}][quantity]" class="form-control form-control-sm text-center vc-qty" value="1"></td>
                <td><input type="number" step="any" min="0" name="items[${idx}][rate]" class="form-control form-control-sm text-end vc-rate" value="0"></td>
                <td><select name="items[${idx}][tax_percentage]" class="form-select form-select-sm vc-tax">${taxOptionsHtml}</select></td>
                <td><input type="text" class="form-control form-control-sm text-end fw-bold vc-amt bg-light" value="0.00" readonly></td>
                <td class="text-center"><button type="button" class="btn btn-sm btn-link text-danger p-0 vc-del-row"><i class="fas fa-times"></i></button></td>
            `;
            itemsBody.appendChild(tr);
            if (window.initStyledSelects) window.initStyledSelects(tr);
        });

        $(document).on('change select2:select', '.vc-prod-select', function() {
            const opt = this.options[this.selectedIndex];
            const tr = this.closest('tr');
            if (!opt || !opt.value || !tr) return;
            tr.querySelector('.vc-desc').value = opt.getAttribute('data-name') || '';
            tr.querySelector('.vc-hsn').value  = opt.getAttribute('data-hsn') || '';
            tr.querySelector('.vc-rate').value = opt.getAttribute('data-rate') || '0';
            const taxSel = tr.querySelector('.vc-tax');
            if (taxSel) {
                $(taxSel).val(opt.getAttribute('data-tax') || '0').trigger('change.select2');
            }
            recalcVcItems();
        });

        $(document).on('input change', '.vc-qty, .vc-rate, .vc-tax', recalcVcItems);
        $(document).on('click', '.vc-del-row', function() {
            this.closest('tr').remove();
            recalcVcItems();
        });
    }
});
</script>
<?= $this->endSection() ?>
