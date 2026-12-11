<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($category['category_name']) ?> - Purchase Bills<?= $this->endSection() ?>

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
        <?php if (can('bill.create')): ?>
            <a href="<?= site_url('bills/create') ?>" class="btn btn-primary btn-sm">
                <i class="fas fa-plus me-1"></i> New Bill
            </a>
        <?php endif; ?>
        <?php if (can('bill.edit')): ?>
            <a href="<?= site_url('purchase_categories/edit/' . $category['id']) ?>" class="btn btn-warning btn-sm">
                <i class="fas fa-edit me-1"></i> Edit Category
            </a>
        <?php endif; ?>
        <a href="<?= site_url('purchase_categories') ?>" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left me-1"></i> Back to Categories
        </a>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row g-3 mb-3">
    <div class="col-md-4 col-sm-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3">
                <div class="small text-muted text-uppercase fw-semibold">Bill Line Items</div>
                <div class="fs-4 fw-bold text-primary"><?= number_format((int) $totalCount) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-sm-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3">
                <div class="small text-muted text-uppercase fw-semibold">Total Quantity</div>
                <div class="fs-4 fw-bold text-info"><?= number_format((float) $totalQty, 2) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-sm-12">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3">
                <div class="small text-muted text-uppercase fw-semibold">Total Taxable Amount</div>
                <div class="fs-4 fw-bold text-danger">₹<?= format_inr((float) $totalAmount) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card card-outline card-primary shadow-sm mb-3">
    <div class="card-header py-2">
        <h3 class="card-title fw-bold mb-0"><i class="fas fa-filter me-1"></i> Filter Bill Items</h3>
    </div>
    <div class="card-body">
        <form action="<?= site_url('purchase_categories/view/' . $category['id']) ?>" method="get" class="row g-2 align-items-end">
            <div class="col-md-4 col-sm-6">
                <label class="form-label small fw-semibold mb-1">Search</label>
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Bill #, Vendor, Product, Description..." value="<?= esc($filters['search'] ?? '') ?>">
            </div>
            <div class="col-md-3 col-sm-6">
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
                <label class="form-label small fw-semibold mb-1">From Date</label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="<?= esc($filters['date_from'] ?? '') ?>">
            </div>
            <div class="col-md-2 col-sm-6">
                <label class="form-label small fw-semibold mb-1">To Date</label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="<?= esc($filters['date_to'] ?? '') ?>">
            </div>
            <div class="col-md-1 col-sm-12 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm w-100" title="Apply Filters"><i class="fas fa-search"></i></button>
                <a href="<?= site_url('purchase_categories/view/' . $category['id']) ?>" class="btn btn-outline-secondary btn-sm" title="Reset"><i class="fas fa-undo"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card card-outline card-secondary shadow-sm">
    <div class="card-header py-2 bg-white">
        <h3 class="card-title fw-bold mb-0">Purchased Items in <?= esc($category['category_name']) ?></h3>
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
                    <?php if (!empty($items)): ?>
                        <?php foreach ($items as $idx => $it): ?>
                            <tr>
                                <td class="text-muted fw-semibold"><?= $idx + 1 ?></td>
                                <td><?= !empty($it['bill_date']) ? date('d/m/Y', strtotime($it['bill_date'])) : '-' ?></td>
                                <td>
                                    <a href="<?= site_url('bills/view/' . $it['bill_id']) ?>" class="fw-semibold text-decoration-none">
                                        <?= esc($it['bill_number']) ?>
                                    </a>
                                </td>
                                <td><?= esc($it['vendor_name'] ?: '-') ?></td>
                                <td>
                                    <strong><?= esc($it['product_name'] ?: $it['description']) ?></strong>
                                    <?php if (!empty($it['product_name']) && !empty($it['description']) && $it['description'] !== $it['product_name']): ?>
                                        <div class="small text-muted"><?= esc($it['description']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end"><?= number_format((float) ($it['quantity'] ?? 0), 2) ?></td>
                                <td class="text-end">₹<?= number_format((float) ($it['rate'] ?? 0), 2) ?></td>
                                <td class="text-end fw-bold text-danger">₹<?= number_format((float) ($it['amount'] ?? 0), 2) ?></td>
                                <td class="text-end">
                                    <a href="<?= site_url('bills/view/' . $it['bill_id']) ?>" class="btn btn-sm btn-outline-info" title="View Bill">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">No bill items found for this purchase category.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
                <?php if (!empty($items)): ?>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="5" class="text-end">Total (<?= (int) $totalCount ?>):</td>
                            <td class="text-end"><?= number_format((float) $totalQty, 2) ?></td>
                            <td></td>
                            <td class="text-end text-danger">₹<?= number_format((float) $totalAmount, 2) ?></td>
                            <td></td>
                        </tr>
                    </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
