<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-3 align-items-center">
    <div class="col-sm-8">
        <h1 class="m-0"><i class="fas fa-users text-warning me-2"></i>Bought Note &mdash; Suppliers</h1>
        <div class="text-muted small">View any supplier's entire procurement bills in one place</div>
    </div>
    <div class="col-sm-4 text-end">
        <a href="<?= site_url('bought_notes/manage') ?>" class="btn btn-sm btn-primary">
            <i class="fas fa-plus me-1"></i> Add Entry
        </a>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?= view('bought_notes/_tabs', ['activeTab' => $activeTab]) ?>

<?php
$qtyFmt = static fn($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ','), '0'), '.') ?: '0';
?>

<!-- Supplier Picker -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bn-card-header bn-hdr-1 py-2">
        <strong><i class="fas fa-search me-1"></i> Select Supplier</strong>
    </div>
    <div class="card-body">
        <form method="get" action="<?= site_url('bought_notes/suppliers') ?>" class="row g-2 align-items-end">
            <div class="col-12 col-md-8">
                <label for="bnSupplierSel" class="form-label small fw-semibold mb-1">Supplier Name</label>
                <select name="supplier" id="bnSupplierSel" class="form-select form-select-sm select2" onchange="this.form.submit()">
                    <option value="">-- Choose a Supplier to view all bills --</option>
                    <?php foreach ($supplierSummary as $ss): ?>
                        <option value="<?= esc($ss['supplier_name']) ?>" <?= $selectedSupplier === $ss['supplier_name'] ? 'selected' : '' ?>>
                            <?= esc($ss['supplier_name']) ?> (<?= (int) $ss['bills'] ?> bills &middot; &#8377;<?= number_format((float) $ss['total_amt'], 2) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-eye me-1"></i> View Bills</button>
                <?php if ($selectedSupplier !== ''): ?>
                    <a href="<?= site_url('bought_notes/suppliers') ?>" class="btn btn-outline-secondary btn-sm">Clear</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<?php if ($selectedSupplier !== ''): ?>
<!-- Selected Supplier's Entire Bills -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bn-card-header bn-hdr-2 py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <strong><i class="fas fa-file-invoice me-1"></i> <?= esc($selectedSupplier) ?> &mdash; All Bills (<?= count($entries) ?>)</strong>
        <span class="small fw-semibold">
            Total Qty: <?= esc($qtyFmt($totalQty)) ?> &middot; Total: &#8377;<?= number_format($totalAmt, 2) ?>
        </span>
    </div>

    <!-- Mobile Cards -->
    <div class="erp-mobile-list p-2">
        <?php if (empty($entries)): ?>
            <div class="text-center text-muted py-4 small">No bills found for <?= esc($selectedSupplier) ?>.</div>
        <?php else: ?>
            <?php foreach ($entries as $idx => $e): ?>
                <div class="card mb-2 border shadow-sm">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="badge bg-light text-dark border">#<?= $idx + 1 ?> &middot; Inv <?= esc($e['invoice_no']) ?></span>
                            <span class="small text-muted"><?= esc(date('d-m-Y', strtotime($e['entry_date']))) ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small pt-1">
                            <span class="text-muted"><?= esc(date('M Y', strtotime($e['period'] . '-01'))) ?> &middot; Qty: <strong><?= esc($qtyFmt($e['qty'])) ?></strong></span>
                            <span class="fw-bold text-success">&#8377;<?= number_format((float) $e['amount'], 2) ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <div class="alert alert-light border d-flex justify-content-between align-items-center mb-0 fw-bold small">
                <span>TOTAL (<?= count($entries) ?>)</span>
                <span>Qty: <?= esc($qtyFmt($totalQty)) ?> &middot; <span class="text-success">&#8377;<?= number_format($totalAmt, 2) ?></span></span>
            </div>
        <?php endif; ?>
    </div>

    <!-- Desktop Table -->
    <div class="erp-desktop-wrap table-responsive">
        <table class="table table-hover align-middle mb-0 small" data-no-enhance>
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Month</th>
                    <th>Date</th>
                    <th>Inv No</th>
                    <th class="text-end">Qty</th>
                    <th class="text-end">Amount (&#8377;)</th>
                    <th class="text-end">Manage</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($entries)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No bills found for <?= esc($selectedSupplier) ?>.</td></tr>
                <?php else: ?>
                    <?php foreach ($entries as $idx => $e): ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td><span class="badge bg-light text-dark border"><?= esc(date('M Y', strtotime($e['period'] . '-01'))) ?></span></td>
                            <td><?= esc(date('d-m-Y', strtotime($e['entry_date']))) ?></td>
                            <td class="fw-semibold"><?= esc($e['invoice_no']) ?></td>
                            <td class="text-end"><?= esc($qtyFmt($e['qty'])) ?></td>
                            <td class="text-end fw-semibold">&#8377;<?= number_format((float) $e['amount'], 2) ?></td>
                            <td class="text-end">
                                <a href="<?= site_url('bought_notes/manage?period=' . $e['period']) ?>" class="btn btn-sm btn-outline-secondary py-0 px-2" title="Open Month">
                                    <i class="fas fa-edit"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot class="table-light fw-bold">
                <tr>
                    <td colspan="4" class="text-end">TOTAL</td>
                    <td class="text-end"><?= esc($qtyFmt($totalQty)) ?></td>
                    <td class="text-end text-success">&#8377;<?= number_format($totalAmt, 2) ?></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- All Suppliers Summary List -->
<div class="card border-0 shadow-sm">
    <div class="card-header bn-card-header bn-hdr-3 py-2">
        <strong><i class="fas fa-list me-1"></i> All Suppliers Summary (<?= count($supplierSummary) ?>)</strong>
    </div>

    <!-- Mobile Cards -->
    <div class="erp-mobile-list p-2">
        <?php if (empty($supplierSummary)): ?>
            <div class="text-center text-muted py-4 small">No suppliers recorded yet.</div>
        <?php else: ?>
            <?php foreach ($supplierSummary as $idx => $ss): ?>
                <div class="card mb-2 border shadow-sm <?= $selectedSupplier === $ss['supplier_name'] ? 'border-primary' : '' ?>">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-bold"><?= esc($ss['supplier_name']) ?></span>
                            <span class="badge bg-primary-subtle text-primary-emphasis border"><?= (int) $ss['bills'] ?> Bills</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small mb-2">
                            <span class="text-muted">Qty: <strong><?= esc($qtyFmt($ss['total_qty'])) ?></strong></span>
                            <span class="fw-bold text-success">&#8377;<?= number_format((float) $ss['total_amt'], 2) ?></span>
                        </div>
                        <a href="<?= site_url('bought_notes/suppliers?supplier=' . urlencode($ss['supplier_name'])) ?>" class="btn btn-sm btn-outline-primary w-100">
                            <i class="fas fa-eye me-1"></i> View All Bills
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Desktop Table -->
    <div class="erp-desktop-wrap table-responsive">
        <table class="table table-hover align-middle mb-0 small" data-no-enhance>
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Supplier Name</th>
                    <th class="text-end">Bills</th>
                    <th class="text-end">Total Qty</th>
                    <th class="text-end">Total Amount (&#8377;)</th>
                    <th>Last Bill</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($supplierSummary)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No suppliers recorded yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($supplierSummary as $idx => $ss): ?>
                        <tr class="<?= $selectedSupplier === $ss['supplier_name'] ? 'table-primary' : '' ?>">
                            <td><?= $idx + 1 ?></td>
                            <td class="fw-semibold"><?= esc($ss['supplier_name']) ?></td>
                            <td class="text-end"><?= (int) $ss['bills'] ?></td>
                            <td class="text-end"><?= esc($qtyFmt($ss['total_qty'])) ?></td>
                            <td class="text-end fw-semibold">&#8377;<?= number_format((float) $ss['total_amt'], 2) ?></td>
                            <td class="text-muted"><?= !empty($ss['last_date']) ? esc(date('d-m-Y', strtotime($ss['last_date']))) : '-' ?></td>
                            <td class="text-end">
                                <a href="<?= site_url('bought_notes/suppliers?supplier=' . urlencode($ss['supplier_name'])) ?>" class="btn btn-sm <?= $selectedSupplier === $ss['supplier_name'] ? 'btn-primary' : 'btn-outline-primary' ?>">
                                    <i class="fas fa-eye me-1"></i> View All Bills
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
