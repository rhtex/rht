<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($category['category_name']) ?> - Expenses<?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
    <div>
        <h1 class="h3 mb-1">
            <i class="fas fa-tag text-primary me-2"></i><?= esc($category['category_name']) ?>
            <span class="badge text-bg-<?= ($category['status'] ?? '') === 'active' ? 'success' : 'secondary' ?> fs-6 align-middle ms-1">
                <?= ucfirst($category['status'] ?? 'inactive') ?>
            </span>
        </h1>
        <?php if (!empty($category['description'])): ?>
            <p class="text-muted small mb-0"><?= esc($category['description']) ?></p>
        <?php endif; ?>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (can('expense.create')): ?>
            <a href="<?= site_url('expenses/create') ?>" class="btn btn-primary btn-sm">
                <i class="fas fa-plus me-1"></i> New Expense
            </a>
        <?php endif; ?>
        <?php if (can('expense.edit')): ?>
            <a href="<?= site_url('expense_categories/edit/' . $category['id']) ?>" class="btn btn-warning btn-sm">
                <i class="fas fa-edit me-1"></i> Edit Category
            </a>
        <?php endif; ?>
        <a href="<?= site_url('expense_categories') ?>" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left me-1"></i> Back to Categories
        </a>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- Summary KPIs -->
<div class="row g-3 mb-3">
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3">
                <div class="small text-muted text-uppercase fw-semibold">Expenses (<?= number_format((int) $totalCount) ?>)</div>
                <div class="fs-4 fw-bold text-danger">₹<?= format_inr((float) $totalAmount) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3">
                <div class="small text-muted text-uppercase fw-semibold">Expense GST</div>
                <div class="fs-4 fw-bold text-info">₹<?= format_inr((float) $totalTax) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3">
                <div class="small text-muted text-uppercase fw-semibold">Bill Items (<?= number_format((int) ($billTotalCount ?? 0)) ?>)</div>
                <div class="fs-4 fw-bold text-primary">₹<?= format_inr((float) ($billTotalAmount ?? 0)) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3">
                <div class="small text-muted text-uppercase fw-semibold">Combined Total</div>
                <div class="fs-4 fw-bold text-dark">₹<?= format_inr((float) $totalAmount + (float) ($billTotalAmount ?? 0)) ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card card-outline card-primary shadow-sm mb-3">
    <div class="card-header py-2">
        <h3 class="card-title fw-bold mb-0"><i class="fas fa-filter me-1"></i> Filter Expenses</h3>
    </div>
    <div class="card-body">
        <form action="<?= site_url('expense_categories/view/' . $category['id']) ?>" method="get" class="row g-2 align-items-end">
            <div class="col-md-3 col-sm-6">
                <label class="form-label small fw-semibold mb-1">Search</label>
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Ref #, Paid To, Vendor, Notes..." value="<?= esc($filters['search'] ?? '') ?>">
            </div>
            <div class="col-md-2 col-sm-6">
                <label class="form-label small fw-semibold mb-1">From Date</label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="<?= esc($filters['date_from'] ?? '') ?>">
            </div>
            <div class="col-md-2 col-sm-6">
                <label class="form-label small fw-semibold mb-1">To Date</label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="<?= esc($filters['date_to'] ?? '') ?>">
            </div>
            <div class="col-md-2 col-sm-6">
                <label class="form-label small fw-semibold mb-1">Vendor</label>
                <select name="vendor_id" class="form-select form-select-sm">
                    <option value="">All Vendors</option>
                    <?php foreach ($vendors as $v): ?>
                        <option value="<?= (int) $v['id'] ?>" <?= ((string) ($filters['vendor_id'] ?? '') === (string) $v['id']) ? 'selected' : '' ?>>
                            <?= esc($v['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 col-sm-6">
                <label class="form-label small fw-semibold mb-1">Paid From (Bank)</label>
                <select name="bank_account_id" class="form-select form-select-sm">
                    <option value="">All Accounts</option>
                    <?php foreach ($bankAccounts as $b): ?>
                        <option value="<?= (int) $b['id'] ?>" <?= ((string) ($filters['bank_account_id'] ?? '') === (string) $b['id']) ? 'selected' : '' ?>>
                            <?= esc($b['bank_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-1 col-sm-6 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm w-100" title="Apply Filters"><i class="fas fa-search"></i></button>
                <a href="<?= site_url('expense_categories/view/' . $category['id']) ?>" class="btn btn-outline-secondary btn-sm" title="Reset"><i class="fas fa-undo"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Expenses List -->
<div class="card card-outline card-secondary shadow-sm">
    <div class="card-header py-2 bg-white">
        <h3 class="card-title fw-bold mb-0">Expenses in <?= esc($category['category_name']) ?></h3>
    </div>
    <div class="card-body p-0">
        <!-- Mobile Cards -->
        <div class="erp-mobile-list p-2 bg-light">
            <?php if (!empty($expenses)): ?>
                <?php foreach ($expenses as $ex): ?>
                    <a href="<?= site_url('expenses/view/' . $ex['id']) ?>" class="erp-mobile-card">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div class="fw-bold text-dark">
                                <?= esc($ex['vendor_name'] ?: ($ex['paid_to'] ?: 'Expense #' . $ex['id'])) ?>
                            </div>
                            <span class="fw-bold text-danger">₹<?= format_inr((float) ($ex['amount'] ?? 0)) ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center gap-2 mt-1 small text-muted">
                            <span><?= !empty($ex['expense_date']) ? date('d/m/Y', strtotime($ex['expense_date'])) : '-' ?> &middot; <?= esc($ex['reference_number'] ?: '-') ?></span>
                            <span><?= esc($ex['payment_mode'] ?? '-') ?></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center py-4 text-muted">No expenses found for this category.</div>
            <?php endif; ?>
        </div>

        <!-- Desktop Table -->
        <div class="table-responsive erp-desktop-wrap">
            <table class="table table-striped table-hover align-middle mb-0 w-100">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Date</th>
                        <th>Reference #</th>
                        <th>Vendor / Paid To</th>
                        <th>Account</th>
                        <th>Mode</th>
                        <th class="text-end">GST</th>
                        <th class="text-end">Amount</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($expenses)): ?>
                        <?php foreach ($expenses as $idx => $ex): ?>
                            <tr>
                                <td class="text-muted fw-semibold"><?= $idx + 1 ?></td>
                                <td><?= !empty($ex['expense_date']) ? date('d/m/Y', strtotime($ex['expense_date'])) : '-' ?></td>
                                <td>
                                    <a href="<?= site_url('expenses/view/' . $ex['id']) ?>" class="fw-semibold text-decoration-none">
                                        <?= esc($ex['reference_number'] ?: ('EXP-' . $ex['id'])) ?>
                                    </a>
                                </td>
                                <td>
                                    <?= esc($ex['vendor_name'] ?: ($ex['paid_to'] ?: '-')) ?>
                                    <?php if (!empty($ex['notes'])): ?>
                                        <div class="small text-muted text-truncate" style="max-width: 240px;"><?= esc($ex['notes']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= esc($ex['bank_name'] ?: '-') ?></td>
                                <td><span class="badge bg-light text-dark border"><?= esc($ex['payment_mode'] ?? '-') ?></span></td>
                                <td class="text-end">₹<?= number_format((float) ($ex['tax_amount'] ?? 0), 2) ?></td>
                                <td class="text-end fw-bold text-danger">₹<?= number_format((float) ($ex['amount'] ?? 0), 2) ?></td>
                                <td class="text-end">
                                    <a href="<?= site_url('expenses/view/' . $ex['id']) ?>" class="btn btn-sm btn-outline-info" title="View Expense">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">
                                No expenses found for this category matching the selected filters.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
                <?php if (!empty($expenses)): ?>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="6" class="text-end">Total (<?= (int) $totalCount ?>):</td>
                            <td class="text-end">₹<?= number_format((float) $totalTax, 2) ?></td>
                            <td class="text-end text-danger">₹<?= number_format((float) $totalAmount, 2) ?></td>
                            <td></td>
                        </tr>
                    </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>

<!-- Purchase Bill Items List -->
<div class="card card-outline card-primary shadow-sm mt-3">
    <div class="card-header py-2 bg-white">
        <h3 class="card-title fw-bold mb-0"><i class="fas fa-file-invoice-dollar text-primary me-1"></i> Purchase Bill Items in <?= esc($category['category_name']) ?></h3>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle mb-0 w-100">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Bill Date</th>
                        <th>Bill #</th>
                        <th>Vendor</th>
                        <th>Product / Description</th>
                        <th class="text-end">Qty</th>
                        <th class="text-end">Rate</th>
                        <th class="text-end">Amount</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($billItems)): ?>
                        <?php foreach ($billItems as $idx => $bi): ?>
                            <tr>
                                <td class="text-muted fw-semibold"><?= $idx + 1 ?></td>
                                <td><?= !empty($bi['bill_date']) ? date('d/m/Y', strtotime($bi['bill_date'])) : '-' ?></td>
                                <td>
                                    <a href="<?= site_url('bills/view/' . $bi['bill_id']) ?>" class="fw-semibold text-decoration-none">
                                        <?= esc($bi['bill_number']) ?>
                                    </a>
                                </td>
                                <td><?= esc($bi['vendor_name'] ?: '-') ?></td>
                                <td>
                                    <strong><?= esc($bi['product_name'] ?: $bi['description']) ?></strong>
                                    <?php if (!empty($bi['product_name']) && !empty($bi['description']) && $bi['description'] !== $bi['product_name']): ?>
                                        <div class="small text-muted"><?= esc($bi['description']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end"><?= number_format((float) ($bi['quantity'] ?? 0), 2) ?></td>
                                <td class="text-end">₹<?= number_format((float) ($bi['rate'] ?? 0), 2) ?></td>
                                <td class="text-end fw-bold text-primary">₹<?= number_format((float) ($bi['amount'] ?? 0), 2) ?></td>
                                <td class="text-end">
                                    <a href="<?= site_url('bills/view/' . $bi['bill_id']) ?>" class="btn btn-sm btn-outline-info" title="View Bill">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">No purchase bill items tagged with this category.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
                <?php if (!empty($billItems)): ?>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="7" class="text-end">Total (<?= (int) ($billTotalCount ?? 0) ?>):</td>
                            <td class="text-end text-primary">₹<?= number_format((float) ($billTotalAmount ?? 0), 2) ?></td>
                            <td></td>
                        </tr>
                    </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
