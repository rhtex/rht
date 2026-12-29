<?= $this->extend('layouts/master') ?>

<?= $this->section('content') ?>
<?php
$badgeMap = [
    'Draft'              => 'secondary',
    'Issued'             => 'info',
    'Approved'           => 'primary',
    'Partially Received' => 'warning',
    'Billed'             => 'success',
    'Cancelled'          => 'danger',
];
$badge = $badgeMap[$po['status'] ?? ''] ?? 'secondary';
$isBilled = !empty($po['converted_to_bill_id']) || ($po['status'] ?? '') === 'Billed';
?>
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <h1 class="h3 mb-0 fw-bold text-dark"><i class="fas fa-file-signature text-primary me-2"></i><?= esc($po['purchase_order_number']) ?></h1>
            <span class="badge text-bg-<?= $badge ?> fs-6"><?= esc($po['status']) ?></span>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="<?= site_url('purchase_orders') ?>" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> <?= lang('App.back') ?>
            </a>
            <?php if (!$isBilled && ($po['status'] ?? '') !== 'Cancelled' && can('bill.create')): ?>
                <a href="<?= site_url('purchase_orders/convert-bill/' . $po['id']) ?>" class="btn btn-sm btn-success"
                   onclick="return confirm('Convert this Purchase Order to a Draft Bill?');">
                    <i class="fas fa-file-invoice-dollar me-1"></i> <?= lang('App.convert_to_bill') ?>
                </a>
            <?php elseif (!empty($po['converted_to_bill_id'])): ?>
                <a href="<?= site_url('bills/view/' . $po['converted_to_bill_id']) ?>" class="btn btn-sm btn-success">
                    <i class="fas fa-file-invoice-dollar me-1"></i> <?= lang('App.view') ?> <?= lang('App.bills') ?> <?= !empty($po['converted_bill_number']) ? '(' . esc($po['converted_bill_number']) . ')' : '' ?>
                </a>
            <?php endif; ?>
            <?php if (!$isBilled && can('purchase_order.edit')): ?>
                <a href="<?= site_url('purchase_orders/edit/' . $po['id']) ?>" class="btn btn-sm btn-warning">
                    <i class="fas fa-edit me-1"></i> <?= lang('App.edit') ?>
                </a>
            <?php endif; ?>
            <a href="<?= site_url('purchase_orders/print/' . $po['id']) ?>" target="_blank" class="btn btn-sm btn-info text-white">
                <i class="fas fa-print me-1"></i> <?= lang('App.print_pdf') ?>
            </a>
            <?php if (can('purchase_order.delete')): ?>
                <button type="button" class="btn btn-sm btn-danger"
                        data-erp-delete-check="<?= site_url('purchase_orders/delete-check/' . $po['id']) ?>"
                        data-erp-delete-url="<?= site_url('purchase_orders/delete/' . $po['id']) ?>">
                    <i class="fas fa-trash me-1"></i> <?= lang('App.delete') ?>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-light fw-bold"><i class="fas fa-store text-primary me-1"></i> Vendor Details</div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><th width="38%" class="text-muted">Vendor:</th><td class="fw-bold"><a href="<?= site_url('vendors/view/' . $po['vendor_id']) ?>" class="text-decoration-none"><?= esc($po['vendor_name'] ?? '-') ?></a></td></tr>
                        <tr><th class="text-muted">Phone:</th><td><?= esc($po['vendor_phone'] ?: '-') ?></td></tr>
                        <tr><th class="text-muted">Email:</th><td><?= esc($po['vendor_email'] ?: '-') ?></td></tr>
                        <tr><th class="text-muted">GSTIN:</th><td><?= esc($po['vendor_gstin'] ?: '-') ?></td></tr>
                        <tr><th class="text-muted">Reference #:</th><td><?= esc($po['reference_number'] ?: '-') ?></td></tr>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-light fw-bold"><i class="fas fa-calendar-alt text-info me-1"></i> Order Dates & Status</div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><th width="42%" class="text-muted">Order Date:</th><td class="fw-semibold"><?= !empty($po['order_date']) ? date('d/m/Y', strtotime($po['order_date'])) : '-' ?></td></tr>
                        <tr><th class="text-muted">Expected Delivery:</th><td><?= !empty($po['delivery_date']) ? date('d/m/Y', strtotime($po['delivery_date'])) : '-' ?></td></tr>
                        <tr><th class="text-muted">Tax Mode:</th><td><span class="badge bg-light text-dark border"><?= !empty($po['is_inter_state']) ? 'IGST' : 'CGST + SGST' ?></span></td></tr>
                        <tr>
                            <th class="text-muted align-middle">Status:</th>
                            <td>
                                <?php if (!$isBilled && can('purchase_order.edit')): ?>
                                    <form action="<?= site_url('purchase_orders/update-status/' . $po['id']) ?>" method="post" class="d-inline-flex align-items-center gap-1">
                                        <?= csrf_field() ?>
                                        <select name="status" class="form-select form-select-sm" style="width: auto;">
                                            <?php foreach (\App\Controllers\PurchaseOrderController::MANUAL_STATUSES as $st): ?>
                                                <option value="<?= esc($st) ?>" <?= ($po['status'] ?? '') === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Update</button>
                                    </form>
                                <?php else: ?>
                                    <span class="badge text-bg-<?= $badge ?>"><?= esc($po['status']) ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr><th class="text-muted">Grand Total:</th><td class="fw-bold fs-5 text-primary">₹<?= number_format((float) ($po['total_amount'] ?? 0), 2) ?></td></tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Line Items -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-light fw-bold"><i class="fas fa-boxes text-secondary me-1"></i> Line Items (<?= count($po['items'] ?? []) ?>)</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Description</th>
                            <th>HSN</th>
                            <th class="text-end">Qty</th>
                            <th class="text-end">Rate</th>
                            <th class="text-end">GST %</th>
                            <th class="text-end">Tax</th>
                            <th class="text-end">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (($po['items'] ?? []) as $i => $it): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td class="fw-semibold"><?= esc($it['description']) ?></td>
                                <td><?= esc($it['hsn_code'] ?: '-') ?></td>
                                <td class="text-end"><?= number_format((float) $it['quantity'], 2) ?></td>
                                <td class="text-end">₹<?= number_format((float) $it['rate'], 2) ?></td>
                                <td class="text-end"><?= (float) $it['tax_percentage'] ?>%</td>
                                <td class="text-end">₹<?= number_format(round((float) $it['quantity'] * (float) $it['rate'] * (float) $it['tax_percentage'] / 100, 2), 2) ?></td>
                                <td class="text-end fw-bold">₹<?= number_format((float) $it['amount'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <?php if (!empty($po['notes']) || !empty($po['terms'])): ?>
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body">
                        <?php if (!empty($po['notes'])): ?>
                            <div class="mb-2"><strong>Notes:</strong><div class="text-muted small" style="white-space: pre-wrap;"><?= esc($po['notes']) ?></div></div>
                        <?php endif; ?>
                        <?php if (!empty($po['terms'])): ?>
                            <div><strong>Terms:</strong><div class="text-muted small" style="white-space: pre-wrap;"><?= esc($po['terms']) ?></div></div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <div class="col-md-6 ms-auto">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <tr><td class="text-muted">Subtotal</td><td class="text-end">₹<?= number_format((float) $po['subtotal'], 2) ?></td></tr>
                        <?php if ((float) $po['discount_amount'] > 0): ?>
                            <tr><td class="text-muted">Discount (<?= esc($po['discount_type']) ?>)</td><td class="text-end">- ₹<?= number_format((float) $po['discount_amount'], 2) ?></td></tr>
                        <?php endif; ?>
                        <tr><td class="text-muted">Tax (GST)</td><td class="text-end">₹<?= number_format((float) $po['tax_amount'], 2) ?></td></tr>
                        <?php if ((float) $po['shipping_charge'] > 0): ?>
                            <tr><td class="text-muted">Shipping</td><td class="text-end">₹<?= number_format((float) $po['shipping_charge'], 2) ?></td></tr>
                        <?php endif; ?>
                        <?php if ((float) ($po['adjustment_amount'] ?? 0) != 0): ?>
                            <tr><td class="text-muted"><?= esc($po['adjustment_label'] ?: 'Adjustment') ?></td><td class="text-end">₹<?= number_format((float) $po['adjustment_amount'], 2) ?></td></tr>
                        <?php endif; ?>
                        <?php if ((float) $po['roundoff_amount'] != 0): ?>
                            <tr><td class="text-muted">Round Off</td><td class="text-end">₹<?= number_format((float) $po['roundoff_amount'], 2) ?></td></tr>
                        <?php endif; ?>
                        <tr class="table-light"><td class="fw-bold fs-5">Total</td><td class="text-end fw-bold fs-5 text-primary">₹<?= number_format((float) $po['total_amount'], 2) ?></td></tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
