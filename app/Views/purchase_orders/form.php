<?= $this->extend('layouts/master') ?>

<?= $this->section('content') ?>
<?php
$companyState = strtolower(trim((string) get_setting('company_state', 'Tamil Nadu')));
$existingItems = $po['items'] ?? [];
?>
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h3 mb-0 fw-bold text-dark"><i class="fas fa-file-signature text-primary me-2"></i><?= esc($title) ?></h1>
            <small class="text-muted">Prepare vendor purchase order with GST and line items</small>
        </div>
        <a href="<?= site_url('purchase_orders') ?>" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Back to List
        </a>
    </div>

    <form id="poForm" action="<?= $po ? site_url('purchase_orders/update/' . $po['id']) : site_url('purchase_orders/store') ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="is_inter_state" id="isInterStateField" value="<?= (int) ($po['is_inter_state'] ?? 0) ?>">

        <div class="card shadow-sm border-0 mb-3">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Vendor <span class="text-danger">*</span></label>
                        <select name="vendor_id" id="vendorSelect" class="form-select select2" required>
                            <option value="">-- Select Vendor --</option>
                            <?php foreach ($vendors as $v): ?>
                                <?php $vState = strtolower(trim((string) ($v['state_name'] ?? ''))); ?>
                                <option value="<?= $v['id'] ?>"
                                        data-state="<?= esc($vState) ?>"
                                        <?= (string) old('vendor_id', $po['vendor_id'] ?? '') === (string) $v['id'] ? 'selected' : '' ?>>
                                    <?= esc($v['name']) ?><?= !empty($v['city']) ? ' (' . esc($v['city']) . ')' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small id="taxModeBadge" class="d-inline-block mt-1 badge bg-light text-dark border">
                            <?= !empty($po['is_inter_state']) ? 'Inter-State (IGST)' : 'Intra-State (CGST + SGST)' ?>
                        </small>
                    </div>
                    <div class="col-md-2 col-sm-6">
                        <label class="form-label fw-semibold">PO # <span class="text-danger">*</span></label>
                        <input type="text" name="po_number" class="form-control fw-bold"
                               value="<?= esc(old('po_number', $po['po_number'] ?? $po_number)) ?>" required>
                    </div>
                    <div class="col-md-2 col-sm-6">
                        <label class="form-label fw-semibold">Order Date <span class="text-danger">*</span></label>
                        <input type="date" name="order_date" class="form-control"
                               value="<?= esc(old('order_date', $po['order_date'] ?? date('Y-m-d'))) ?>" required>
                    </div>
                    <div class="col-md-2 col-sm-6">
                        <label class="form-label fw-semibold">Expected Delivery</label>
                        <input type="date" name="expected_delivery_date" class="form-control"
                               value="<?= esc(old('expected_delivery_date', $po['expected_delivery_date'] ?? date('Y-m-d', strtotime('+7 days')))) ?>">
                    </div>
                    <div class="col-md-2 col-sm-6">
                        <label class="form-label fw-semibold">Status</label>
                        <?php $curStatus = old('status', $po['status'] ?? 'Draft'); ?>
                        <select name="status" class="form-select">
                            <?php foreach (\App\Controllers\PurchaseOrderController::MANUAL_STATUSES as $st): ?>
                                <option value="<?= esc($st) ?>" <?= $curStatus === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Reference / Quote #</label>
                        <input type="text" name="reference_number" class="form-control"
                               value="<?= esc(old('reference_number', $po['reference_number'] ?? '')) ?>" placeholder="Vendor Quote / Enquiry Ref">
                    </div>
                </div>
            </div>
        </div>

        <!-- Line Items -->
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header text-white d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #4338ca 0%, #6366f1 100%);">
                <h6 class="mb-0 fw-bold"><i class="fas fa-list me-1"></i> ITEM DETAILS</h6>
                <button type="button" id="addPoRowBtn" class="btn btn-sm btn-success fw-semibold">
                    <i class="fas fa-plus me-1"></i> Add Item
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0" id="poItemsTable">
                        <thead class="table-light">
                            <tr>
                                <th width="25%">Product</th>
                                <th width="23%">Description</th>
                                <th width="10%">HSN</th>
                                <th width="10%" class="text-end">Qty</th>
                                <th width="12%" class="text-end">Rate (₹)</th>
                                <th width="10%">GST %</th>
                                <th width="12%" class="text-end">Amount (₹)</th>
                                <th width="4%"></th>
                            </tr>
                        </thead>
                        <tbody id="poItemsBody">
                            <?php
                            $rowsToRender = !empty($existingItems) ? $existingItems : [['product_id' => '', 'description' => '', 'hsn_code' => '', 'quantity' => 1, 'rate' => 0, 'tax_percentage' => 5]];
                            ?>
                            <?php foreach ($rowsToRender as $idx => $item): ?>
                                <tr class="po-item-row">
                                    <td>
                                        <select name="items[<?= $idx ?>][product_id]" class="form-select form-select-sm po-product-select">
                                            <option value="">-- Custom / Select --</option>
                                            <?php foreach ($products as $prod): ?>
                                                <option value="<?= $prod['id'] ?>"
                                                        data-name="<?= esc($prod['product_name']) ?>"
                                                        data-hsn="<?= esc($prod['hsn_code'] ?? '') ?>"
                                                        data-rate="<?= (float) ($prod['purchase_price'] ?? $prod['price'] ?? 0) ?>"
                                                        data-tax="<?= (float) ($prod['tax_percentage'] ?? 5) ?>"
                                                        <?= (string) ($item['product_id'] ?? '') === (string) $prod['id'] ? 'selected' : '' ?>>
                                                    <?= esc($prod['product_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td><input type="text" name="items[<?= $idx ?>][description]" class="form-control form-control-sm po-desc" value="<?= esc($item['description'] ?? '') ?>" placeholder="Item description"></td>
                                    <td><input type="text" name="items[<?= $idx ?>][hsn_code]" class="form-control form-control-sm po-hsn" value="<?= esc($item['hsn_code'] ?? '') ?>"></td>
                                    <td><input type="number" step="0.01" min="0" name="items[<?= $idx ?>][quantity]" class="form-control form-control-sm text-end po-qty" value="<?= esc($item['quantity'] ?? 1) ?>"></td>
                                    <td><input type="number" step="0.01" min="0" name="items[<?= $idx ?>][rate]" class="form-control form-control-sm text-end po-rate" value="<?= esc($item['rate'] ?? 0) ?>"></td>
                                    <td>
                                        <select name="items[<?= $idx ?>][tax_percentage]" class="form-select form-select-sm po-tax">
                                            <option value="0" <?= (float) ($item['tax_percentage'] ?? 0) == 0 ? 'selected' : '' ?>>0%</option>
                                            <?php foreach ($taxes as $tx): ?>
                                                <option value="<?= (float) $tx['percentage'] ?>" <?= (float) ($item['tax_percentage'] ?? 0) == (float) $tx['percentage'] ? 'selected' : '' ?>>
                                                    <?= (float) $tx['percentage'] ?>%
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td class="text-end fw-semibold po-line-amt">0.00</td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm text-danger p-0 po-remove-row" title="Remove"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Totals & Notes -->
        <div class="row g-3 mb-4">
            <div class="col-lg-6">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Notes</label>
                            <textarea name="notes" rows="2" class="form-control" placeholder="Notes for vendor..."><?= esc(old('notes', $po['notes'] ?? '')) ?></textarea>
                        </div>
                        <div>
                            <label class="form-label fw-semibold">Terms & Conditions</label>
                            <textarea name="terms" rows="2" class="form-control" placeholder="Delivery / payment terms..."><?= esc(old('terms', $po['terms'] ?? '')) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body">
                        <table class="table table-sm mb-0">
                            <tr>
                                <td class="text-muted">Subtotal</td>
                                <td class="text-end fw-semibold" id="poSubtotal">₹0.00</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Discount</td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1 align-items-center">
                                        <input type="number" step="0.01" min="0" name="discount_amount" id="poDiscount" class="form-control form-control-sm text-end" style="width:90px;" value="<?= esc(old('discount_amount', $po['discount_amount'] ?? 0)) ?>">
                                        <select name="discount_type" id="poDiscountType" class="form-select form-select-sm" style="width:70px;">
                                            <option value="Fixed" <?= old('discount_type', $po['discount_type'] ?? 'Fixed') === 'Fixed' ? 'selected' : '' ?>>₹</option>
                                            <option value="Percentage" <?= old('discount_type', $po['discount_type'] ?? 'Fixed') === 'Percentage' ? 'selected' : '' ?>>%</option>
                                        </select>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted">Tax (GST)</td>
                                <td class="text-end fw-semibold" id="poTaxTotal">₹0.00</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Shipping Charge</td>
                                <td class="text-end">
                                    <input type="number" step="0.01" min="0" name="shipping_charge" id="poShipping" class="form-control form-control-sm text-end d-inline-block" style="width:120px;" value="<?= esc(old('shipping_charge', $po['shipping_charge'] ?? 0)) ?>">
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <input type="text" name="adjustment_label" class="form-control form-control-sm d-inline-block" style="width:140px;" value="<?= esc(old('adjustment_label', $po['adjustment_label'] ?? 'Adjustment')) ?>">
                                </td>
                                <td class="text-end">
                                    <input type="number" step="0.01" name="adjustment_amount" id="poAdjustment" class="form-control form-control-sm text-end d-inline-block" style="width:120px;" value="<?= esc(old('adjustment_amount', $po['adjustment_amount'] ?? 0)) ?>">
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted">Round Off</td>
                                <td class="text-end">
                                    <input type="number" step="0.01" name="roundoff_amount" id="poRoundoff" class="form-control form-control-sm text-end d-inline-block" style="width:120px;" value="<?= esc(old('roundoff_amount', $po['roundoff_amount'] ?? 0)) ?>">
                                </td>
                            </tr>
                            <tr class="table-light">
                                <td class="fw-bold fs-5">Grand Total</td>
                                <td class="text-end fw-bold fs-5 text-primary" id="poGrandTotal">₹0.00</td>
                            </tr>
                        </table>
                        <div class="d-flex justify-content-end gap-2 mt-3">
                            <a href="<?= site_url('purchase_orders') ?>" class="btn btn-light border">Cancel</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> <?= $po ? 'Update Purchase Order' : 'Save Purchase Order' ?>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const companyState = <?= json_encode($companyState) ?>;
    const vendorSel = document.getElementById('vendorSelect');
    const interStateInput = document.getElementById('isInterStateField');
    const taxModeBadge = document.getElementById('taxModeBadge');
    const body = document.getElementById('poItemsBody');

    function updateTaxMode() {
        const opt = vendorSel.options[vendorSel.selectedIndex];
        const vState = opt ? (opt.getAttribute('data-state') || '').toLowerCase().trim() : '';
        const isInter = (vState && companyState && vState !== companyState) ? 1 : 0;
        interStateInput.value = isInter;
        taxModeBadge.textContent = isInter ? 'Inter-State (IGST)' : 'Intra-State (CGST + SGST)';
    }

    function recalcTotals() {
        let subtotal = 0;
        const rows = body.querySelectorAll('.po-item-row');
        rows.forEach(r => {
            const qty = parseFloat(r.querySelector('.po-qty').value) || 0;
            const rate = parseFloat(r.querySelector('.po-rate').value) || 0;
            const taxPct = parseFloat(r.querySelector('.po-tax').value) || 0;
            const base = qty * rate;
            subtotal += base;
            const lineAmt = base + (base * taxPct / 100);
            r.querySelector('.po-line-amt').textContent = lineAmt.toFixed(2);
        });

        const discVal = parseFloat(document.getElementById('poDiscount').value) || 0;
        const discType = document.getElementById('poDiscountType').value;
        const totalDisc = discType === 'Percentage' ? (subtotal * discVal / 100) : discVal;

        let taxTotal = 0;
        rows.forEach(r => {
            const qty = parseFloat(r.querySelector('.po-qty').value) || 0;
            const rate = parseFloat(r.querySelector('.po-rate').value) || 0;
            const taxPct = parseFloat(r.querySelector('.po-tax').value) || 0;
            const base = qty * rate;
            const itemDisc = subtotal > 0 ? (base / subtotal * totalDisc) : 0;
            const taxable = Math.max(0, base - itemDisc);
            taxTotal += taxable * taxPct / 100;
        });

        const shipping = parseFloat(document.getElementById('poShipping').value) || 0;
        const adj = parseFloat(document.getElementById('poAdjustment').value) || 0;
        const roundoff = parseFloat(document.getElementById('poRoundoff').value) || 0;
        const grand = Math.max(0, (subtotal - totalDisc) + taxTotal + shipping + adj + roundoff);

        document.getElementById('poSubtotal').textContent = '₹' + subtotal.toFixed(2);
        document.getElementById('poTaxTotal').textContent = '₹' + taxTotal.toFixed(2);
        document.getElementById('poGrandTotal').textContent = '₹' + grand.toFixed(2);
    }

    function reindexRows() {
        body.querySelectorAll('.po-item-row').forEach((r, idx) => {
            r.querySelector('.po-product-select').name = `items[${idx}][product_id]`;
            r.querySelector('.po-desc').name = `items[${idx}][description]`;
            r.querySelector('.po-hsn').name = `items[${idx}][hsn_code]`;
            r.querySelector('.po-qty').name = `items[${idx}][quantity]`;
            r.querySelector('.po-rate').name = `items[${idx}][rate]`;
            r.querySelector('.po-tax').name = `items[${idx}][tax_percentage]`;
        });
    }

    body.addEventListener('change', function (e) {
        if (e.target.classList.contains('po-product-select')) {
            const opt = e.target.options[e.target.selectedIndex];
            const row = e.target.closest('.po-item-row');
            if (opt && opt.value) {
                row.querySelector('.po-desc').value = opt.getAttribute('data-name') || '';
                row.querySelector('.po-hsn').value = opt.getAttribute('data-hsn') || '';
                row.querySelector('.po-rate').value = opt.getAttribute('data-rate') || '0';
                row.querySelector('.po-tax').value = opt.getAttribute('data-tax') || '0';
            }
        }
        recalcTotals();
    });

    body.addEventListener('input', recalcTotals);
    ['poDiscount', 'poDiscountType', 'poShipping', 'poAdjustment', 'poRoundoff'].forEach(id => {
        document.getElementById(id).addEventListener('input', recalcTotals);
        document.getElementById(id).addEventListener('change', recalcTotals);
    });

    body.addEventListener('click', function (e) {
        const btn = e.target.closest('.po-remove-row');
        if (!btn) return;
        const rows = body.querySelectorAll('.po-item-row');
        if (rows.length <= 1) return;
        btn.closest('.po-item-row').remove();
        reindexRows();
        recalcTotals();
    });

    document.getElementById('addPoRowBtn').addEventListener('click', function () {
        const first = body.querySelector('.po-item-row');
        const clone = first.cloneNode(true);
        clone.querySelector('.po-product-select').value = '';
        clone.querySelector('.po-desc').value = '';
        clone.querySelector('.po-hsn').value = '';
        clone.querySelector('.po-qty').value = '1';
        clone.querySelector('.po-rate').value = '0';
        clone.querySelector('.po-tax').value = '5';
        clone.querySelector('.po-line-amt').textContent = '0.00';
        body.appendChild(clone);
        reindexRows();
        recalcTotals();
    });

    document.getElementById('poForm').addEventListener('submit', function (e) {
        body.querySelectorAll('.po-inline-err').forEach(el => el.remove());
        body.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));

        const rows = Array.from(body.querySelectorAll('.po-item-row'));
        let hasError = false;
        rows.forEach((r, idx) => {
            const desc = r.querySelector('.po-desc').value.trim();
            const prod = r.querySelector('.po-product-select').value;
            const qtyEl = r.querySelector('.po-qty');
            const rateEl = r.querySelector('.po-rate');
            const qty = parseFloat(qtyEl.value) || 0;
            const rate = parseFloat(rateEl.value) || 0;
            const isLastBlank = (idx === rows.length - 1 && !desc && !prod && qty <= 0 && rate <= 0);
            if (isLastBlank) return;

            if (qty <= 0) {
                qtyEl.classList.add('is-invalid');
                hasError = true;
            }
            if (rate <= 0) {
                rateEl.classList.add('is-invalid');
                hasError = true;
            }
        });
        if (hasError) {
            e.preventDefault();
            alert('Please enter Quantity and Rate greater than 0 for all line items.');
        }
    });

    if (vendorSel) {
        vendorSel.addEventListener('change', updateTaxMode);
        if (typeof jQuery !== 'undefined') {
            jQuery(vendorSel).on('change', updateTaxMode);
        }
        updateTaxMode();
    }
    recalcTotals();
});
</script>
<?= $this->endSection() ?>
