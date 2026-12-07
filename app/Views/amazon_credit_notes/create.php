<?= $this->extend('layouts/master') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h4 class="mb-0"><i class="fab fa-amazon text-warning me-2"></i>New Amazon Credit Note</h4>
        <div class="text-muted small">Create return / refund adjustment credit note for Amazon E-Commerce</div>
    </div>
    <a href="<?= site_url('amazon_credit_notes') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-arrow-left me-1"></i> Back to Credit Notes
    </a>
</div>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-triangle me-1"></i> <?= esc(session()->getFlashdata('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<form action="<?= site_url('amazon_credit_notes/store') ?>" method="post">
    <?= csrf_field() ?>
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Credit Note #</label>
                    <input type="text" name="credit_note_number" class="form-control font-monospace" value="<?= esc($creditNoteNumber) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Date</label>
                    <input type="date" name="credit_note_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Return Type</label>
                    <select name="return_type" class="form-select">
                        <option value="Customer Return">Customer Return</option>
                        <option value="RTO">RTO (Undelivered Return)</option>
                        <option value="Refund Adjustment">Refund Adjustment</option>
                        <option value="Damaged in Transit">Damaged in Transit</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="status" class="form-select">
                        <option value="Issued">Issued</option>
                        <option value="Refunded">Refunded</option>
                        <option value="Draft">Draft</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Link Amazon Order (Optional)</label>
                    <select name="amazon_order_id_fk" class="form-select" id="cnOrderSelect">
                        <option value="">-- Standalone / Not Linked --</option>
                        <?php foreach ($recentOrders as $ro): ?>
                            <option value="<?= (int) $ro['id'] ?>" <?= (!empty($sourceOrder) && (int) $sourceOrder['id'] === (int) $ro['id']) ? 'selected' : '' ?>>
                                <?= esc($ro['amazon_order_id']) ?> (<?= esc($ro['buyer_name'] ?: 'Customer') ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Amazon Order ID</label>
                    <input type="text" name="amazon_order_id" class="form-control font-monospace" placeholder="408-..." value="<?= esc($sourceOrder['amazon_order_id'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Buyer Name</label>
                    <input type="text" name="buyer_name" class="form-control" value="<?= esc($sourceOrder['buyer_name'] ?? '') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Return / Refund Reason</label>
                    <input type="text" name="reason" class="form-control" placeholder="e.g. Size issue, Damaged item, Courier RTO, Price adjustment...">
                </div>
            </div>
        </div>
    </div>

    <!-- Line Items -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-bold">Returned / Adjusted Items</h6>
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="addCnRow()">
                <i class="fas fa-plus me-1"></i> Add Item
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0 erp-responsive-items-table" id="cnItemsTable">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 16%">SKU</th>
                            <th style="width: 14%">ASIN</th>
                            <th style="width: 28%">Product Title *</th>
                            <th style="width: 9%">Qty *</th>
                            <th style="width: 12%">Unit Price</th>
                            <th style="width: 11%">Tax</th>
                            <th style="width: 10%" class="text-end">Total</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $prefillItems = $sourceOrder['items'] ?? [['seller_sku' => '', 'asin' => '', 'title' => '', 'quantity_ordered' => 1, 'item_price' => 0, 'item_tax' => 0]]; ?>
                        <?php foreach ($prefillItems as $it): ?>
                            <?php
                                $q = max(1, (int) ($it['quantity_ordered'] ?? 1));
                                $up = round(((float) ($it['item_price'] ?? 0)) / $q, 2);
                                $tx = (float) ($it['item_tax'] ?? 0);
                            ?>
                            <tr>
                                <td data-label="SKU"><input type="text" name="item_sku[]" class="form-control form-control-sm font-monospace" value="<?= esc($it['seller_sku'] ?? '') ?>"></td>
                                <td data-label="ASIN"><input type="text" name="item_asin[]" class="form-control form-control-sm font-monospace" value="<?= esc($it['asin'] ?? '') ?>"></td>
                                <td data-label="Title"><input type="text" name="item_title[]" class="form-control form-control-sm" value="<?= esc($it['title'] ?? '') ?>" required></td>
                                <td data-label="Qty"><input type="number" name="item_qty[]" class="form-control form-control-sm cn-calc" min="1" value="<?= $q ?>" required></td>
                                <td data-label="Unit Price"><input type="number" step="0.01" name="item_price[]" class="form-control form-control-sm cn-calc" value="<?= number_format($up, 2, '.', '') ?>" required></td>
                                <td data-label="Tax"><input type="number" step="0.01" name="item_tax[]" class="form-control form-control-sm cn-calc" value="<?= number_format($tx, 2, '.', '') ?>"></td>
                                <td data-label="Total" class="text-end fw-bold cn-row-total">&#8377;0.00</td>
                                <td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeCnRow(this)"><i class="fas fa-times"></i></button></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-white">
            <div class="row g-3 align-items-end">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Internal Notes</label>
                    <textarea name="notes" rows="2" class="form-control form-control-sm" placeholder="Settlement ID or warehouse inspection notes..."></textarea>
                </div>
                <div class="col-md-6">
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="text-muted">Subtotal:</span>
                        <span id="cnSubtotal" class="fw-semibold">&#8377;0.00</span>
                    </div>
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="text-muted">Tax Total:</span>
                        <span id="cnTaxTotal" class="fw-semibold">&#8377;0.00</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center small mb-2">
                        <span class="text-muted">Restocking / Deduction Fee (&#8377;):</span>
                        <input type="number" step="0.01" name="restocking_fee" id="cnRestockingFee" class="form-control form-control-sm text-end cn-calc" style="width: 120px" value="0.00">
                    </div>
                    <div class="d-flex justify-content-between border-top pt-2">
                        <span class="fw-bold">Net Refund Amount:</span>
                        <span id="cnRefundTotal" class="fw-bold fs-5 text-danger">&#8377;0.00</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2">
        <a href="<?= site_url('amazon_credit_notes') ?>" class="btn btn-light">Cancel</a>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Save Credit Note</button>
    </div>
</form>

<script>
function calcCnTotals() {
    let sub = 0, tax = 0;
    document.querySelectorAll('#cnItemsTable tbody tr').forEach(function (tr) {
        const q = parseFloat(tr.querySelector('input[name="item_qty[]"]').value) || 0;
        const p = parseFloat(tr.querySelector('input[name="item_price[]"]').value) || 0;
        const t = parseFloat(tr.querySelector('input[name="item_tax[]"]').value) || 0;
        const rowSub = q * p;
        const rowTot = rowSub + t;
        sub += rowSub;
        tax += t;
        tr.querySelector('.cn-row-total').textContent = '₹' + rowTot.toFixed(2);
    });
    const fee = parseFloat(document.getElementById('cnRestockingFee').value) || 0;
    const refund = Math.max(0, (sub + tax) - fee);
    document.getElementById('cnSubtotal').textContent = '₹' + sub.toFixed(2);
    document.getElementById('cnTaxTotal').textContent = '₹' + tax.toFixed(2);
    document.getElementById('cnRefundTotal').textContent = '₹' + refund.toFixed(2);
}

function addCnRow() {
    const tbody = document.querySelector('#cnItemsTable tbody');
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td data-label="SKU"><input type="text" name="item_sku[]" class="form-control form-control-sm font-monospace"></td>
        <td data-label="ASIN"><input type="text" name="item_asin[]" class="form-control form-control-sm font-monospace"></td>
        <td data-label="Title"><input type="text" name="item_title[]" class="form-control form-control-sm" required></td>
        <td data-label="Qty"><input type="number" name="item_qty[]" class="form-control form-control-sm cn-calc" min="1" value="1" required></td>
        <td data-label="Unit Price"><input type="number" step="0.01" name="item_price[]" class="form-control form-control-sm cn-calc" value="0.00" required></td>
        <td data-label="Tax"><input type="number" step="0.01" name="item_tax[]" class="form-control form-control-sm cn-calc" value="0.00"></td>
        <td data-label="Total" class="text-end fw-bold cn-row-total">₹0.00</td>
        <td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeCnRow(this)"><i class="fas fa-times"></i></button></td>
    `;
    tbody.appendChild(tr);
    calcCnTotals();
}

function removeCnRow(btn) {
    const tbody = document.querySelector('#cnItemsTable tbody');
    if (tbody.rows.length > 1) {
        btn.closest('tr').remove();
        calcCnTotals();
    }
}

document.addEventListener('input', function (e) {
    if (e.target.classList.contains('cn-calc')) {
        calcCnTotals();
    }
});
document.addEventListener('DOMContentLoaded', calcCnTotals);
</script>
<?= $this->endSection() ?>
