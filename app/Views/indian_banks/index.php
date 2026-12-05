<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h1 class="m-0"><i class="fas fa-landmark text-primary me-2"></i><?= esc($title) ?></h1>
    <?php if (can('indian_bank.create')): ?>
        <a href="<?= site_url('indian_banks/create') ?>" class="btn btn-primary btn-sm">
            <i class="fas fa-plus me-1"></i> Add Indian Bank
        </a>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card shadow-sm mb-3">
    <div class="card-body py-2">
        <form method="get" action="<?= site_url('indian_banks') ?>" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label mb-1">Search</label>
                <input type="text" name="search" class="form-control form-control-sm" value="<?= esc($search) ?>" placeholder="Bank name or short code...">
            </div>
            <div class="col-md-3">
                <label class="form-label mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>All</option>
                    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search me-1"></i> Filter</button>
                <a href="<?= site_url('indian_banks') ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Bank Name</th>
                        <th>Short Code</th>
                        <th class="text-center">Status</th>
                        <th class="text-end" style="width: 140px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($banks)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">No Indian banks found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($banks as $i => $b): ?>
                            <tr>
                                <td class="text-muted"><?= $i + 1 ?></td>
                                <td class="fw-semibold"><?= esc($b['bank_name']) ?></td>
                                <td><span class="badge bg-light text-dark border font-monospace"><?= esc($b['short_code'] ?: '-') ?></span></td>
                                <td class="text-center">
                                    <span class="badge <?= $b['status'] === 'active' ? 'bg-success' : 'bg-secondary' ?>">
                                        <?= ucfirst(esc($b['status'])) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <?php if (can('indian_bank.edit')): ?>
                                            <a href="<?= site_url('indian_banks/edit/' . $b['id']) ?>" class="btn btn-outline-secondary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        <?php endif; ?>
                                        <?php if (can('indian_bank.delete')): ?>
                                            <a href="<?= site_url('indian_banks/delete/' . $b['id']) ?>" class="btn btn-outline-danger" title="Delete"
                                               onclick="return confirm('Delete this bank?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
