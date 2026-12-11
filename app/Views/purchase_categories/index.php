<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?>Purchase Categories<?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-2">
    <div class="col-sm-6">
        <h1 class="m-0"><i class="fas fa-tags text-primary me-2"></i>Purchase Categories</h1>
    </div>
    <div class="col-sm-6 text-end">
        <?php if (can('bill.create')): ?>
            <a href="<?= site_url('purchase_categories/create') ?>" class="btn btn-primary btn-sm">
                <i class="fas fa-plus me-1"></i> Add Purchase Category
            </a>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary shadow-sm mb-3">
    <div class="card-header py-2 d-flex justify-content-between align-items-center" style="cursor: pointer;" data-bs-toggle="collapse" data-bs-target="#filterCollapse" aria-expanded="false">
        <h3 class="card-title fw-bold mb-0"><i class="fas fa-filter me-1"></i> Filter Categories</h3>
        <div class="card-tools ms-auto">
            <button type="button" class="btn btn-tool" data-bs-toggle="collapse" data-bs-target="#filterCollapse" aria-label="Toggle Filters">
                <i class="fas fa-plus filter-toggle-icon"></i>
            </button>
        </div>
    </div>
    <div id="filterCollapse" class="collapse">
        <div class="card-body">
            <form action="<?= site_url('purchase_categories') ?>" method="get" class="row g-2 align-items-end">
                <div class="col-md-7 col-sm-8">
                    <label for="search" class="form-label">Search Name</label>
                    <input type="text" name="search" id="search" class="form-control" placeholder="Search category name..." value="<?= esc($filters['search'] ?? '') ?>">
                </div>
                <div class="col-md-3 col-sm-4">
                    <label for="status" class="form-label">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="active" <?= (($filters['status'] ?? '') === 'active') ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= (($filters['status'] ?? '') === 'inactive') ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
                <div class="col-md-2 col-sm-12 d-flex gap-1">
                    <button type="submit" class="btn btn-primary w-100" title="Apply Filter"><i class="fas fa-search"></i> Search</button>
                    <a href="<?= site_url('purchase_categories') ?>" class="btn btn-outline-secondary" title="Reset Filters"><i class="fas fa-undo"></i></a>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="card card-outline card-secondary shadow-sm">
    <div class="card-header py-2 bg-white">
        <h3 class="card-title fw-bold mb-0">Purchase Categories</h3>
    </div>
    <div class="card-body p-0">
        <div class="erp-mobile-list p-2 bg-light">
            <?php if (!empty($categories)): ?>
                <?php foreach ($categories as $category): ?>
                    <a href="<?= site_url('purchase_categories/view/' . $category['id']) ?>" class="erp-mobile-card">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div class="fw-bold text-dark"><?= esc($category['category_name']) ?></div>
                            <span class="badge text-bg-<?= ($category['status'] ?? '') === 'active' ? 'success' : 'secondary' ?>">
                                <?= ucfirst($category['status'] ?? 'inactive') ?>
                            </span>
                        </div>
                        <div class="text-muted small mt-1"><?= esc($category['description'] ?: 'No description provided') ?></div>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center py-4 text-muted">No purchase categories found.</div>
            <?php endif; ?>
        </div>
        <div class="table-responsive erp-desktop-wrap">
            <table class="table table-striped table-hover align-middle mb-0 w-100">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Category Name</th>
                        <th>Description</th>
                        <th class="text-center">Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($categories)): ?>
                        <?php foreach ($categories as $index => $category): ?>
                            <tr>
                                <td class="text-muted fw-semibold"><?= $index + 1 ?></td>
                                <td><strong class="text-dark"><i class="fas fa-tag text-primary me-2"></i><?= esc($category['category_name']) ?></strong></td>
                                <td><?= esc($category['description'] ?: 'No description provided') ?></td>
                                <td class="text-center">
                                    <span class="badge text-bg-<?= ($category['status'] ?? '') === 'active' ? 'success' : 'secondary' ?>">
                                        <?= ucfirst($category['status'] ?? 'inactive') ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= site_url('purchase_categories/view/' . $category['id']) ?>" class="btn btn-outline-info" title="View Bill Items">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php if (can('bill.edit')): ?>
                                            <a href="<?= site_url('purchase_categories/edit/' . $category['id']) ?>" class="btn btn-outline-warning" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        <?php endif; ?>
                                        <?php if (can('bill.delete')): ?>
                                            <a href="<?= site_url('purchase_categories/delete/' . $category['id']) ?>" class="btn btn-outline-danger" onclick="return confirm('Are you sure you want to delete this purchase category?')" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">
                                <i class="fas fa-tags fa-2x text-muted mb-2 d-block"></i>
                                No purchase categories found.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
