<?= $this->extend('layouts/master') ?>

<?= $this->section('content') ?>
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h3 mb-0 fw-bold text-dark"><i class="fas fa-file-signature text-primary me-2"></i><?= lang('App.purchase_orders') ?></h1>
            <small class="text-muted"><?= lang('App.purchase_orders') ?></small>
        </div>
        <div class="d-flex gap-2">
            <?php if (can('purchase_order.create')): ?>
                <a href="<?= site_url('purchase_orders/create') ?>" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus me-1"></i> <?= lang('App.new_purchase_order') ?>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-primary">
                <div class="card-body py-2 px-3">
                    <div class="small text-muted text-uppercase fw-semibold">Total POs</div>
                    <div class="fs-5 fw-bold text-primary"><?= (int) ($stats['total_count'] ?? 0) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-warning">
                <div class="card-body py-2 px-3">
                    <div class="small text-muted text-uppercase fw-semibold">Open / Pending</div>
                    <div class="fs-5 fw-bold text-warning"><?= (int) ($stats['open_count'] ?? 0) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-success">
                <div class="card-body py-2 px-3">
                    <div class="small text-muted text-uppercase fw-semibold">Billed</div>
                    <div class="fs-5 fw-bold text-success"><?= (int) ($stats['billed_count'] ?? 0) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-dark">
                <div class="card-body py-2 px-3">
                    <div class="small text-muted text-uppercase fw-semibold"><?= lang('App.total_value') ?></div>
                    <div class="fs-5 fw-bold text-dark">₹<?= number_format((float) ($stats['total_amount'] ?? 0), 2) ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body py-2">
            <form method="get" action="<?= site_url('purchase_orders') ?>" class="row g-2 align-items-end">
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small fw-semibold mb-1"><?= lang('App.search') ?></label>
                    <input type="text" name="search" class="form-control form-control-sm" value="<?= esc($filters['search'] ?? '') ?>" placeholder="<?= esc(lang('App.search_po_hint')) ?>">
                </div>
                <div class="col-md-2 col-sm-6">
                    <label class="form-label small fw-semibold mb-1"><?= lang('App.status') ?></label>
                    <select name="status" class="form-select form-select-sm">
                        <option value=""><?= lang('App.all_statuses') ?></option>
                        <?php foreach (\App\Controllers\PurchaseOrderController::ALL_STATUSES as $st): ?>
                            <option value="<?= esc($st) ?>" <?= ($filters['status'] ?? '') === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small fw-semibold mb-1"><?= lang('App.vendors') ?></label>
                    <select name="vendor_id" class="form-select form-select-sm select2">
                        <option value=""><?= lang('App.all_vendors') ?></option>
                        <?php foreach ($vendors as $v): ?>
                            <option value="<?= $v['id'] ?>" <?= (string) ($filters['vendor_id'] ?? '') === (string) $v['id'] ? 'selected' : '' ?>><?= esc($v['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 col-sm-6">
                    <label class="form-label small fw-semibold mb-1"><?= lang('App.from_date') ?></label>
                    <input type="date" name="date_from" class="form-control form-control-sm" value="<?= esc($filters['date_from'] ?? '') ?>">
                </div>
                <div class="col-md-2 col-sm-6 d-flex gap-1">
                    <div class="flex-grow-1">
                        <label class="form-label small fw-semibold mb-1"><?= lang('App.to_date') ?></label>
                        <input type="date" name="date_to" class="form-control form-control-sm" value="<?= esc($filters['date_to'] ?? '') ?>">
                    </div>
                    <div class="align-self-end d-flex gap-1">
                        <button type="submit" class="btn btn-sm btn-primary" title="<?= esc(lang('App.apply_filters')) ?>"><i class="fas fa-search"></i></button>
                        <a href="<?= site_url('purchase_orders') ?>" class="btn btn-sm btn-outline-secondary" title="<?= esc(lang('App.reset_filters')) ?>"><i class="fas fa-undo"></i></a>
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
                            <th>PO #</th>
                            <th><?= lang('App.order_date') ?></th>
                            <th><?= lang('App.vendors') ?></th>
                            <th><?= lang('App.expected_delivery') ?></th>
                            <th><?= lang('App.reference_number') ?></th>
                            <th class="text-end"><?= lang('App.total') ?></th>
                            <th><?= lang('App.status') ?></th>
                            <th class="text-end"><?= lang('App.actions') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orders)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">
                                    <i class="fas fa-file-signature fa-2x mb-2 d-block opacity-50"></i>
                                    No purchase orders found.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php
                            $badgeMap = [
                                'Draft'              => 'secondary',
                                'Issued'             => 'info',
                                'Approved'           => 'primary',
                                'Partially Received' => 'warning',
                                'Billed'             => 'success',
                                'Cancelled'          => 'danger',
                            ];
                            ?>
                            <?php foreach ($orders as $row): ?>
                                <?php $badge = $badgeMap[$row['status'] ?? ''] ?? 'secondary'; ?>
                                <tr>
                                    <td>
                                        <a href="<?= site_url('purchase_orders/view/' . $row['id']) ?>" class="fw-bold text-decoration-none text-primary">
                                            <?= esc($row['purchase_order_number']) ?>
                                        </a>
                                    </td>
                                    <td><?= !empty($row['order_date']) ? date('d/m/Y', strtotime($row['order_date'])) : '-' ?></td>
                                    <td class="fw-semibold text-dark"><?= esc($row['vendor_name'] ?? '-') ?></td>
                                    <td><?= !empty($row['delivery_date']) ? date('d/m/Y', strtotime($row['delivery_date'])) : '-' ?></td>
                                    <td><?= esc($row['reference_number'] ?: '-') ?></td>
                                    <td class="text-end fw-bold text-dark">₹<?= number_format((float) ($row['total_amount'] ?? 0), 2) ?></td>
                                    <td>
                                        <span class="badge text-bg-<?= $badge ?>"><?= esc($row['status']) ?></span>
                                        <?php if (!empty($row['converted_bill_number'])): ?>
                                            <small class="d-block text-success mt-1">
                                                <a href="<?= site_url('bills/view/' . $row['converted_to_bill_id']) ?>" class="text-decoration-none text-success">
                                                    <i class="fas fa-link me-1"></i><?= esc($row['converted_bill_number']) ?>
                                                </a>
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="<?= site_url('purchase_orders/view/' . $row['id']) ?>" class="btn btn-sm btn-outline-primary" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php if (empty($row['converted_to_bill_id']) && ($row['status'] ?? '') !== 'Billed' && can('purchase_order.edit')): ?>
                                            <a href="<?= site_url('purchase_orders/edit/' . $row['id']) ?>" class="btn btn-sm btn-outline-warning" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        <?php endif; ?>
                                        <a href="<?= site_url('purchase_orders/print/' . $row['id']) ?>" target="_blank" class="btn btn-sm btn-outline-info" title="Print">
                                            <i class="fas fa-print"></i>
                                        </a>
                                        <?php if (can('purchase_order.delete')): ?>
                                            <button type="button" class="btn btn-sm btn-outline-danger" title="Delete"
                                                    data-erp-delete-check="<?= site_url('purchase_orders/delete-check/' . $row['id']) ?>"
                                                    data-erp-delete-url="<?= site_url('purchase_orders/delete/' . $row['id']) ?>">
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
