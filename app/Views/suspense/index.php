<?= $this->extend('layouts/master') ?>

<?= $this->section('content') ?>
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h3 mb-0 fw-bold text-dark"><i class="fas fa-hourglass-half text-warning me-2"></i><?= esc($title) ?></h1>
            <small class="text-muted">Record and track purchase transactions waiting for bills, vendor details, or confirmations</small>
        </div>
        <div class="d-flex gap-2">
            <?php if (can('suspense.create')): ?>
                <a href="<?= site_url('suspense/create') ?>" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus me-1"></i> New Suspense Transaction
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Summary KPI Cards -->
    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-warning">
                <div class="card-body py-2 px-3">
                    <div class="small text-muted text-uppercase fw-semibold">Waiting / Pending</div>
                    <div class="fs-5 fw-bold text-warning"><?= (int) ($stats['waiting_count'] ?? 0) ?></div>
                    <div class="small text-muted">₹<?= number_format((float) ($stats['waiting_amount'] ?? 0), 2) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-success">
                <div class="card-body py-2 px-3">
                    <div class="small text-muted text-uppercase fw-semibold">Resolved</div>
                    <div class="fs-5 fw-bold text-success"><?= (int) ($stats['resolved_count'] ?? 0) ?></div>
                    <div class="small text-muted">Completed records</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-primary">
                <div class="card-body py-2 px-3">
                    <div class="small text-muted text-uppercase fw-semibold">Total Transactions</div>
                    <div class="fs-5 fw-bold text-primary"><?= (int) ($stats['total_count'] ?? 0) ?></div>
                    <div class="small text-muted">Filtered count</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-dark">
                <div class="card-body py-2 px-3">
                    <div class="small text-muted text-uppercase fw-semibold">Total Amount</div>
                    <div class="fs-5 fw-bold text-dark">₹<?= number_format((float) ($stats['total_amount'] ?? 0), 2) ?></div>
                    <div class="small text-muted">Across filtered records</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body py-2">
            <form method="get" action="<?= site_url('suspense') ?>" class="row g-2 align-items-end">
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small fw-semibold mb-1">Search</label>
                    <input type="text" name="search" class="form-control form-control-sm" value="<?= esc($filters['search'] ?? '') ?>" placeholder="Suspense #, Party, Ref #, Waiting for...">
                </div>
                <div class="col-md-2 col-sm-6">
                    <label class="form-label small fw-semibold mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <?php foreach (\App\Controllers\SuspenseController::STATUSES as $st): ?>
                            <option value="<?= esc($st) ?>" <?= ($filters['status'] ?? '') === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small fw-semibold mb-1">Vendor</label>
                    <select name="vendor_id" class="form-select form-select-sm select2">
                        <option value="">All Vendors</option>
                        <?php foreach ($vendors as $v): ?>
                            <option value="<?= $v['id'] ?>" <?= (string) ($filters['vendor_id'] ?? '') === (string) $v['id'] ? 'selected' : '' ?>><?= esc($v['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 col-sm-6">
                    <label class="form-label small fw-semibold mb-1">From Date</label>
                    <input type="date" name="date_from" class="form-control form-control-sm" value="<?= esc($filters['date_from'] ?? '') ?>">
                </div>
                <div class="col-md-2 col-sm-6 d-flex gap-1">
                    <div class="flex-grow-1">
                        <label class="form-label small fw-semibold mb-1">To Date</label>
                        <input type="date" name="date_to" class="form-control form-control-sm" value="<?= esc($filters['date_to'] ?? '') ?>">
                    </div>
                    <div class="align-self-end d-flex gap-1">
                        <button type="submit" class="btn btn-sm btn-primary" title="Filter"><i class="fas fa-search"></i></button>
                        <a href="<?= site_url('suspense') ?>" class="btn btn-sm btn-outline-secondary" title="Reset"><i class="fas fa-undo"></i></a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Table -->
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Suspense #</th>
                            <th>Date</th>
                            <th>Vendor / Party</th>
                            <th>Waiting For</th>
                            <th>Payment / Ref</th>
                            <th class="text-end">Amount</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($suspenses)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">
                                    <i class="fas fa-inbox fa-2x mb-2 d-block opacity-50"></i>
                                    No suspense transactions found.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php
                            $badgeMap = [
                                'Waiting for Data'   => 'warning',
                                'Partially Resolved' => 'info',
                                'Resolved'           => 'success',
                                'Cancelled'          => 'danger',
                            ];
                            ?>
                            <?php foreach ($suspenses as $row): ?>
                                <?php $badge = $badgeMap[$row['status'] ?? ''] ?? 'secondary'; ?>
                                <tr>
                                    <td>
                                        <a href="<?= site_url('suspense/view/' . $row['id']) ?>" class="fw-bold text-decoration-none text-primary">
                                            <?= esc($row['suspense_number']) ?>
                                        </a>
                                    </td>
                                    <td><?= !empty($row['transaction_date']) ? date('d/m/Y', strtotime($row['transaction_date'])) : '-' ?></td>
                                    <td>
                                        <?php if (!empty($row['vendor_name'])): ?>
                                            <div class="fw-semibold text-dark"><?= esc($row['vendor_name']) ?></div>
                                            <?php if (!empty($row['party_name'])): ?>
                                                <small class="text-muted"><?= esc($row['party_name']) ?></small>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <div class="fw-semibold text-dark"><?= esc($row['party_name'] ?: '-') ?></div>
                                            <small class="text-muted">Unlinked Party</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="text-dark"><?= esc($row['waiting_for'] ?: '-') ?></span>
                                        <?php if (!empty($row['expected_date'])): ?>
                                            <small class="d-block text-muted">Exp: <?= date('d/m/Y', strtotime($row['expected_date'])) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div><?= esc($row['payment_mode'] ?: '-') ?></div>
                                        <?php if (!empty($row['reference_no'])): ?>
                                            <small class="text-muted">Ref: <?= esc($row['reference_no']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end fw-bold text-dark">₹<?= number_format((float) ($row['amount'] ?? 0), 2) ?></td>
                                    <td>
                                        <span class="badge text-bg-<?= $badge ?>"><?= esc($row['status']) ?></span>
                                        <?php if (!empty($row['resolved_bill_number'])): ?>
                                            <small class="d-block text-success mt-1">
                                                <i class="fas fa-link me-1"></i><?= esc($row['resolved_bill_number']) ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="<?= site_url('suspense/view/' . $row['id']) ?>" class="btn btn-sm btn-outline-primary" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php if (can('suspense.edit')): ?>
                                            <a href="<?= site_url('suspense/edit/' . $row['id']) ?>" class="btn btn-sm btn-outline-warning" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        <?php endif; ?>
                                        <?php if (can('suspense.delete')): ?>
                                            <button type="button" class="btn btn-sm btn-outline-danger" title="Delete"
                                                    data-erp-delete-check="<?= site_url('suspense/delete-check/' . $row['id']) ?>"
                                                    data-erp-delete-url="<?= site_url('suspense/delete/' . $row['id']) ?>">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
