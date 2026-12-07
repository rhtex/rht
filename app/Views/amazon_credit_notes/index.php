<?= $this->extend('layouts/master') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h4 class="mb-0"><i class="fab fa-amazon text-warning me-2"></i>Amazon Credit Notes &amp; Returns</h4>
        <div class="text-muted small">Track Amazon customer returns, RTOs, refund adjustments &amp; credit notes</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= site_url('amazon_credit_notes/create') ?>" class="btn btn-primary btn-sm">
            <i class="fas fa-plus me-1"></i> New Credit Note
        </a>
    </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-1"></i> <?= esc(session()->getFlashdata('success')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-triangle me-1"></i> <?= esc(session()->getFlashdata('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- KPI Summary -->
<div class="row g-2 mb-3">
    <div class="col-6 col-md-3">
        <div class="bt-stat bg-white p-3 rounded shadow-sm border-start border-4 border-primary h-100">
            <div class="text-muted small">Total Credit Notes</div>
            <div class="fs-4 fw-bold"><?= number_format((int) ($stats['total_notes'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="bt-stat bg-white p-3 rounded shadow-sm border-start border-4 border-warning h-100">
            <div class="text-muted small">Customer Returns</div>
            <div class="fs-4 fw-bold text-warning"><?= number_format((int) ($stats['customer_returns'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="bt-stat bg-white p-3 rounded shadow-sm border-start border-4 border-info h-100">
            <div class="text-muted small">RTO Returns</div>
            <div class="fs-4 fw-bold text-info"><?= number_format((int) ($stats['rto_count'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="bt-stat bg-white p-3 rounded shadow-sm border-start border-4 border-danger h-100">
            <div class="text-muted small">Total Refund Value</div>
            <div class="fs-5 fw-bold text-danger">&#8377;<?= number_format((float) ($stats['total_refund_amount'] ?? 0), 2) ?></div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card shadow-sm border-0 mb-3">
    <div class="card-body py-2">
        <form method="get" action="<?= site_url('amazon_credit_notes') ?>" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <label class="form-label small text-muted mb-1">Search CN # / Order ID / Buyer</label>
                <input type="text" name="search" class="form-control form-control-sm" placeholder="AMZ-CN-..., 408-..." value="<?= esc($filters['search'] ?? '') ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small text-muted mb-1">Return Type</label>
                <select name="return_type" class="form-select form-select-sm">
                    <option value="">All</option>
                    <?php foreach (['Customer Return', 'RTO', 'Refund Adjustment', 'Damaged in Transit'] as $rt): ?>
                        <option value="<?= esc($rt) ?>" <?= ($filters['return_type'] ?? '') === $rt ? 'selected' : '' ?>><?= esc($rt) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small text-muted mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All</option>
                    <?php foreach (['Draft', 'Issued', 'Refunded', 'Cancelled'] as $st): ?>
                        <option value="<?= esc($st) ?>" <?= ($filters['status'] ?? '') === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small text-muted mb-1">From Date</label>
                <input type="date" name="from_date" class="form-control form-control-sm" value="<?= esc($filters['from_date'] ?? '') ?>">
            </div>
            <div class="col-6 col-md-3 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="fas fa-filter me-1"></i> Filter</button>
                <a href="<?= site_url('amazon_credit_notes') ?>" class="btn btn-outline-secondary btn-sm"><i class="fas fa-times"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Credit Notes Table -->
<div class="card shadow-sm border-0">
    <div class="card-body p-0">
        <?php if (empty($creditNotes)): ?>
            <div class="text-center py-5 px-3 text-muted">
                <i class="fas fa-undo-alt fa-3x text-warning mb-3 opacity-75"></i>
                <h5>No Amazon Credit Notes Yet</h5>
                <p class="small mb-3">Record customer returns, RTOs, or refund adjustments against Amazon orders.</p>
                <a href="<?= site_url('amazon_credit_notes/create') ?>" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus me-1"></i> Create Credit Note
                </a>
            </div>
        <?php else: ?>
            <div class="erp-mobile-list p-2">
                <?php foreach ($creditNotes as $cn): ?>
                    <div class="card mb-2 border shadow-sm">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <a href="<?= site_url('amazon_credit_notes/view/' . $cn['id']) ?>" class="fw-bold text-decoration-none font-monospace">
                                    <?= esc($cn['credit_note_number']) ?>
                                </a>
                                <span class="badge bg-<?= $cn['status'] === 'Refunded' ? 'success' : ($cn['status'] === 'Cancelled' ? 'danger' : 'warning text-dark') ?>">
                                    <?= esc($cn['status']) ?>
                                </span>
                            </div>
                            <div class="small text-muted mb-1">
                                <?= esc(date('d M Y', strtotime($cn['credit_note_date']))) ?> &middot; <?= esc($cn['return_type']) ?>
                            </div>
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                <span class="small"><?= esc($cn['amazon_order_id'] ?: ($cn['buyer_name'] ?: '-')) ?></span>
                                <span class="fw-bold text-danger">&#8377;<?= number_format((float) $cn['refund_amount'], 2) ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="erp-desktop-wrap table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Credit Note # &amp; Date</th>
                            <th>Amazon Order ID</th>
                            <th>Buyer &amp; Reason</th>
                            <th>Return Type</th>
                            <th class="text-center">Qty</th>
                            <th>Status</th>
                            <th class="text-end">Refund Amount</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($creditNotes as $cn): ?>
                            <tr>
                                <td>
                                    <a href="<?= site_url('amazon_credit_notes/view/' . $cn['id']) ?>" class="fw-bold text-decoration-none font-monospace">
                                        <?= esc($cn['credit_note_number']) ?>
                                    </a>
                                    <div class="small text-muted"><?= esc(date('d M Y', strtotime($cn['credit_note_date']))) ?></div>
                                </td>
                                <td>
                                    <?php if (!empty($cn['amazon_order_id_fk'])): ?>
                                        <a href="<?= site_url('amazon_orders/view/' . $cn['amazon_order_id_fk']) ?>" class="font-monospace text-decoration-none">
                                            <?= esc($cn['amazon_order_id']) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="font-monospace text-muted"><?= esc($cn['amazon_order_id'] ?: '-') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= esc($cn['buyer_name'] ?: 'Amazon Customer') ?></div>
                                    <div class="small text-muted"><?= esc($cn['reason'] ?: '-') ?></div>
                                </td>
                                <td><span class="badge bg-light text-dark border"><?= esc($cn['return_type']) ?></span></td>
                                <td class="text-center"><?= (int) $cn['total_qty'] ?></td>
                                <td>
                                    <?php
                                        $stBadge = match ($cn['status']) {
                                            'Refunded' => 'success',
                                            'Cancelled' => 'danger',
                                            'Issued' => 'info text-dark',
                                            default => 'secondary',
                                        };
                                    ?>
                                    <span class="badge bg-<?= $stBadge ?>"><?= esc($cn['status']) ?></span>
                                </td>
                                <td class="text-end fw-bold text-danger">&#8377;<?= number_format((float) $cn['refund_amount'], 2) ?></td>
                                <td class="text-end">
                                    <a href="<?= site_url('amazon_credit_notes/view/' . $cn['id']) ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
