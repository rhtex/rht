<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$exp      = $expense ?? [];
$isGst    = !empty($exp['is_gst_bill']) || ((float) ($exp['tax_amount'] ?? 0) > 0);
$isInter  = !empty($exp['is_inter_state']);
$receiptRelPath = !empty($exp['receipt_file']) ? ('uploads/expenses/' . $exp['receipt_file']) : '';
$totalQty = 0.0;
foreach (($items ?? []) as $it) {
    $totalQty += (float) ($it['quantity'] ?? 0);
}
if (empty($items)) {
    $totalQty = 1.0;
}
?>
<div class="container-fluid px-2 px-sm-3 mb-4">
    <div class="row mb-2 align-items-center">
        <div class="col-12 col-sm-6">
            <h1 class="m-0 text-dark fs-4 fs-sm-3"><?= esc($title) ?></h1>
        </div>
        <div class="col-sm-6 d-none d-sm-block">
            <ol class="breadcrumb float-sm-end mb-0">
                <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= base_url('expenses') ?>">Expenses</a></li>
                <li class="breadcrumb-item active">View</li>
            </ol>
        </div>
    </div>

    <!-- Expense Header Card -->
    <div class="card card-outline card-primary shadow-sm mb-3">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h3 class="card-title fw-bold mb-0"><i class="fas fa-receipt me-1"></i> Expense Information</h3>
            <div class="card-tools d-flex flex-wrap gap-2 align-items-center ms-auto">
                <a href="<?= site_url('expenses') ?>" class="btn btn-sm btn-light border fw-semibold text-dark">
                    <i class="fas fa-arrow-left me-1"></i> Back
                </a>
                <?php if (can('expense.edit')): ?>
                    <a href="<?= site_url('expenses/edit/' . $exp['id']) ?>" class="btn btn-sm btn-warning">
                        <i class="fas fa-edit me-1"></i> Edit
                    </a>
                <?php endif; ?>
                <?php if (can('expense.delete')): ?>
                    <a href="<?= site_url('expenses/delete/' . $exp['id']) ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this expense?')">
                        <i class="fas fa-trash me-1"></i> Delete
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-lg-6 border-bottom border-bottom-lg-0 border-end-lg pb-2 pb-lg-0">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><th width="42%" class="text-muted text-uppercase small">Reference #:</th><td class="fw-bold text-primary"><?= esc($exp['reference_number'] ?: ('EXP-' . $exp['id'])) ?></td></tr>
                        <tr><th class="text-muted text-uppercase small">Expense Date:</th><td class="fw-bold"><?= !empty($exp['expense_date']) ? date('d/m/Y', strtotime($exp['expense_date'])) : '-' ?></td></tr>
                        <tr><th class="text-muted text-uppercase small">Category:</th><td><span class="badge bg-light text-primary border"><?= esc($exp['category_name'] ?? ($exp['category'] ?? 'N/A')) ?></span></td></tr>
                        <tr><th class="text-muted text-uppercase small">Vendor / Payee:</th><td class="fw-semibold"><?= esc($exp['vendor_name'] ?: ($exp['paid_to'] ?: '-')) ?></td></tr>
                        <?php if ($isGst && !empty($exp['vendor_gstin'])): ?>
                            <tr><th class="text-muted text-uppercase small">Vendor GSTIN:</th><td><code><?= esc($exp['vendor_gstin']) ?></code></td></tr>
                        <?php endif; ?>
                    </table>
                </div>
                <div class="col-lg-6">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><th width="42%" class="text-muted text-uppercase small">Payment Mode:</th><td><span class="badge text-bg-info"><?= esc(ucfirst($exp['payment_mode'] ?? 'Cash')) ?></span></td></tr>
                        <tr><th class="text-muted text-uppercase small">Bank Account:</th><td><?= !empty($exp['bank_name']) ? esc($exp['bank_name']) . ' (... ' . esc(substr((string) ($exp['account_number'] ?? ''), -4)) . ')' : '-' ?></td></tr>
                        <tr>
                            <th class="text-muted text-uppercase small">Bill Type:</th>
                            <td>
                                <?php if ($isGst): ?>
                                    <span class="badge bg-primary">GST Bill (<?= $isInter ? 'Inter-State IGST' : 'Intra-State CGST+SGST' ?>)</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Non-GST Bill</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr><th class="text-muted text-uppercase small">Total Paid:</th><td class="fw-bold fs-5 text-danger">₹<?= number_format((float) ($exp['amount'] ?? 0), 2) ?></td></tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Receipt / Bill Attachment with Mobile Camera Option -->
    <?= view('common/_copy_upload_card', [
        'title'     => 'Receipt / Bill Attachment',
        'filePath'  => $receiptRelPath,
        'uploadUrl' => site_url('expenses/upload-receipt/' . $exp['id']),
        'deleteUrl' => site_url('expenses/delete-receipt/' . $exp['id']),
        'fieldName' => 'receipt_file',
        'canEdit'   => can('expense.edit'),
        'emptyText' => 'No receipt attached.',
    ]) ?>

    <!-- Itemised Line Items -->
    <div class="card card-outline card-secondary shadow-sm mb-3">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h3 class="card-title fw-bold mb-0"><i class="fas fa-list me-1"></i> Expense Line Items</h3>
            <span class="badge bg-primary ms-auto">Total Quantity: <?= $totalQty + 0 ?></span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive erp-table-wrap-visible">
                <table class="table table-bordered table-hover align-middle mb-0 erp-responsive-items-table">
                    <thead class="table-light">
                        <tr>
                            <th width="4%" class="text-center">#</th>
                            <th>Sub-Category</th>
                            <th>Item / Expense Description</th>
                            <th>HSN / SAC</th>
                            <th class="text-center">Qty</th>
                            <th class="text-end">Rate (₹)</th>
                            <?php if ($isGst): ?>
                                <th class="text-center">GST %</th>
                                <th class="text-end">Tax (₹)</th>
                            <?php endif; ?>
                            <th class="text-end">Amount (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($items)): ?>
                            <?php foreach ($items as $idx => $it): ?>
                                <tr>
                                    <td class="text-center text-muted erp-col-num" data-label="#"><?= $idx + 1 ?></td>
                                    <td data-label="Sub-Category"><?= esc($it['category_name'] ?: ($exp['category_name'] ?? ($exp['category'] ?? '-'))) ?></td>
                                    <td class="erp-col-full fw-semibold" data-label="Description"><?= esc($it['description']) ?></td>
                                    <td data-label="HSN / SAC"><?= esc($it['hsn_code'] ?: '-') ?></td>
                                    <td class="text-center" data-label="Qty"><?= $it['quantity'] + 0 ?></td>
                                    <td class="text-end" data-label="Rate (₹)">₹<?= number_format((float) $it['rate'], 2) ?></td>
                                    <?php if ($isGst): ?>
                                        <td class="text-center" data-label="GST %"><?= (float) $it['tax_percentage'] ?>%</td>
                                        <td class="text-end" data-label="Tax (₹)">₹<?= number_format((float) $it['tax_amount'], 2) ?></td>
                                    <?php endif; ?>
                                    <td class="text-end fw-bold erp-col-amount" data-label="Amount (₹)">₹<?= number_format((float) $it['amount'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td class="text-center text-muted erp-col-num" data-label="#">1</td>
                                <td data-label="Sub-Category"><?= esc($exp['category_name'] ?? ($exp['category'] ?? '-')) ?></td>
                                <td class="erp-col-full fw-semibold" data-label="Description"><?= esc($exp['description'] ?: ($exp['category_name'] ?? 'Expense')) ?></td>
                                <td data-label="HSN / SAC">-</td>
                                <td class="text-center" data-label="Qty">1</td>
                                <td class="text-end" data-label="Rate (₹)">₹<?= number_format((float) ($exp['subtotal'] > 0 ? $exp['subtotal'] : $exp['amount']), 2) ?></td>
                                <?php if ($isGst): ?>
                                    <td class="text-center" data-label="GST %"><?= (float) ($exp['tax_percentage'] ?? 0) ?>%</td>
                                    <td class="text-end" data-label="Tax (₹)">₹<?= number_format((float) ($exp['tax_amount'] ?? 0), 2) ?></td>
                                <?php endif; ?>
                                <td class="text-end fw-bold erp-col-amount" data-label="Amount (₹)">₹<?= number_format((float) $exp['amount'], 2) ?></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                    <tfoot class="table-secondary">
                        <?php $colSpan = $isGst ? 8 : 6; ?>
                        <tr>
                            <td colspan="<?= $colSpan ?>" class="text-end fw-bold">Subtotal:</td>
                            <td class="text-end fw-bold">₹<?= number_format((float) ($exp['subtotal'] > 0 ? $exp['subtotal'] : $exp['amount']), 2) ?></td>
                        </tr>
                        <?php if ($isGst): ?>
                            <?php if ($isInter && (float) ($exp['igst_amount'] ?? 0) > 0): ?>
                                <tr><td colspan="<?= $colSpan ?>" class="text-end">IGST:</td><td class="text-end">₹<?= number_format((float) $exp['igst_amount'], 2) ?></td></tr>
                            <?php else: ?>
                                <?php if ((float) ($exp['cgst_amount'] ?? 0) > 0): ?>
                                    <tr><td colspan="<?= $colSpan ?>" class="text-end">CGST:</td><td class="text-end">₹<?= number_format((float) $exp['cgst_amount'], 2) ?></td></tr>
                                <?php endif; ?>
                                <?php if ((float) ($exp['sgst_amount'] ?? 0) > 0): ?>
                                    <tr><td colspan="<?= $colSpan ?>" class="text-end">SGST:</td><td class="text-end">₹<?= number_format((float) $exp['sgst_amount'], 2) ?></td></tr>
                                <?php endif; ?>
                            <?php endif; ?>
                            <tr><td colspan="<?= $colSpan ?>" class="text-end fw-bold">Total GST:</td><td class="text-end fw-bold">₹<?= number_format((float) ($exp['tax_amount'] ?? 0), 2) ?></td></tr>
                        <?php endif; ?>
                        <?php if (abs((float) ($exp['roundoff_amount'] ?? 0)) > 0.001): ?>
                            <tr><td colspan="<?= $colSpan ?>" class="text-end">Round Off:</td><td class="text-end">₹<?= number_format((float) $exp['roundoff_amount'], 2) ?></td></tr>
                        <?php endif; ?>
                        <tr class="table-primary">
                            <td colspan="<?= $colSpan ?>" class="text-end fw-bold fs-6">Total Paid:</td>
                            <td class="text-end fw-bold fs-6 text-danger">₹<?= number_format((float) $exp['amount'], 2) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <?php if (!empty($exp['description'])): ?>
    <div class="card card-outline card-info shadow-sm">
        <div class="card-header bg-light py-2"><h6 class="card-title fw-bold mb-0"><i class="fas fa-sticky-note me-1"></i> Notes</h6></div>
        <div class="card-body py-2"><?= nl2br(esc($exp['description'])) ?></div>
    </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
