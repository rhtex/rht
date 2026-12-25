<?= $this->extend('layouts/master') ?>

<?= $this->section('content') ?>
<?php
$badgeMap = [
    'Waiting for Data'   => 'warning',
    'Partially Resolved' => 'info',
    'Resolved'           => 'success',
    'Cancelled'          => 'danger',
];
$badge = $badgeMap[$suspense['status'] ?? ''] ?? 'secondary';
?>
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <h1 class="h3 mb-0 fw-bold text-dark"><i class="fas fa-hourglass-half text-warning me-2"></i><?= esc($suspense['suspense_number']) ?></h1>
            <span class="badge text-bg-<?= $badge ?> fs-6"><?= esc($suspense['status']) ?></span>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="<?= site_url('suspense') ?>" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back
            </a>
            <?php if (can('suspense.edit')): ?>
                <a href="<?= site_url('suspense/edit/' . $suspense['id']) ?>" class="btn btn-sm btn-warning">
                    <i class="fas fa-edit me-1"></i> Edit
                </a>
            <?php endif; ?>
            <?php if (can('suspense.delete')): ?>
                <button type="button" class="btn btn-sm btn-danger"
                        data-erp-delete-check="<?= site_url('suspense/delete-check/' . $suspense['id']) ?>"
                        data-erp-delete-url="<?= site_url('suspense/delete/' . $suspense['id']) ?>">
                    <i class="fas fa-trash me-1"></i> Delete
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-light fw-bold">
                    <i class="fas fa-info-circle text-primary me-1"></i> Transaction & Pending Data Details
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="text-muted small text-uppercase">Transaction Date</div>
                            <div class="fw-semibold"><?= !empty($suspense['transaction_date']) ? date('d/m/Y', strtotime($suspense['transaction_date'])) : '-' ?></div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted small text-uppercase">Amount</div>
                            <div class="fs-5 fw-bold text-primary">₹<?= number_format((float) ($suspense['amount'] ?? 0), 2) ?></div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted small text-uppercase">Vendor</div>
                            <div class="fw-semibold">
                                <?php if (!empty($suspense['vendor_id'])): ?>
                                    <a href="<?= site_url('vendors/view/' . $suspense['vendor_id']) ?>" class="text-decoration-none">
                                        <?= esc($suspense['vendor_name']) ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">Not linked yet</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted small text-uppercase">Party / Payee Name</div>
                            <div class="fw-semibold"><?= esc($suspense['party_name'] ?: '-') ?></div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted small text-uppercase">Payment Mode</div>
                            <div class="fw-semibold"><?= esc($suspense['payment_mode'] ?: '-') ?></div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted small text-uppercase">Bank Account</div>
                            <div class="fw-semibold">
                                <?= !empty($suspense['bank_name']) ? esc($suspense['bank_name'] . (!empty($suspense['account_name']) ? ' - ' . $suspense['account_name'] : '')) : '-' ?>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted small text-uppercase">Reference / UTR #</div>
                            <div class="fw-semibold"><?= esc($suspense['reference_no'] ?: '-') ?></div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted small text-uppercase">Waiting For</div>
                            <div class="fw-semibold text-warning-emphasis"><?= esc($suspense['waiting_for'] ?: '-') ?></div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted small text-uppercase">Expected Resolution Date</div>
                            <div class="fw-semibold"><?= !empty($suspense['expected_date']) ? date('d/m/Y', strtotime($suspense['expected_date'])) : '-' ?></div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted small text-uppercase">Resolved Bill</div>
                            <div class="fw-semibold">
                                <?php if (!empty($suspense['resolved_bill_id'])): ?>
                                    <a href="<?= site_url('bills/view/' . $suspense['resolved_bill_id']) ?>" class="badge text-bg-success text-decoration-none">
                                        <i class="fas fa-file-invoice-dollar me-1"></i><?= esc($suspense['resolved_bill_number'] ?? ('Bill #' . $suspense['resolved_bill_id'])) ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">Not linked</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="text-muted small text-uppercase">Notes / Pending Remarks</div>
                            <div class="p-2 bg-light rounded border mt-1" style="white-space: pre-wrap;"><?= esc($suspense['notes'] ?: 'No notes recorded.') ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <?php if (can('suspense.edit')): ?>
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-header bg-light fw-bold">
                    <i class="fas fa-tasks text-primary me-1"></i> Update Resolution Status
                </div>
                <div class="card-body">
                    <form action="<?= site_url('suspense/update-status/' . $suspense['id']) ?>" method="post">
                        <?= csrf_field() ?>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Status</label>
                            <select name="status" class="form-select form-select-sm">
                                <?php foreach (\App\Controllers\SuspenseController::STATUSES as $st): ?>
                                    <option value="<?= esc($st) ?>" <?= ($suspense['status'] ?? '') === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Link Resolved Bill (Optional)</label>
                            <select name="resolved_bill_id" class="form-select form-select-sm select2">
                                <option value="">-- Not Linked --</option>
                                <?php foreach ($bills as $b): ?>
                                    <option value="<?= $b['id'] ?>" <?= (string) ($suspense['resolved_bill_id'] ?? '') === (string) $b['id'] ? 'selected' : '' ?>>
                                        <?= esc($b['bill_number']) ?> (₹<?= number_format((float) ($b['total_amount'] ?? 0), 2) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-sm btn-primary w-100">
                            <i class="fas fa-check me-1"></i> Save Status
                        </button>
                    </form>
                </div>
            </div>
            <?php endif; ?>

            <div class="card shadow-sm border-0">
                <div class="card-header bg-light fw-bold">
                    <i class="fas fa-paperclip text-secondary me-1"></i> Attachment & Audit
                </div>
                <div class="card-body">
                    <?php if (!empty($suspense['attachment'])): ?>
                        <?php $ext = strtolower(pathinfo($suspense['attachment'], PATHINFO_EXTENSION)); ?>
                        <?php if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)): ?>
                            <a href="<?= base_url($suspense['attachment']) ?>" target="_blank">
                                <img src="<?= base_url($suspense['attachment']) ?>" alt="Attachment" class="img-fluid rounded border mb-2" style="max-height: 220px;">
                            </a>
                        <?php endif; ?>
                        <div>
                            <a href="<?= base_url($suspense['attachment']) ?>" target="_blank" class="btn btn-sm btn-outline-primary w-100 mb-3">
                                <i class="fas fa-external-link-alt me-1"></i> Open Attachment
                            </a>
                        </div>
                    <?php else: ?>
                        <p class="text-muted small mb-3">No attachment uploaded.</p>
                    <?php endif; ?>

                    <div class="small text-muted border-top pt-2">
                        <div>Created: <?= !empty($suspense['created_at']) ? date('d/m/Y h:i A', strtotime($suspense['created_at'])) : '-' ?> <?= !empty($suspense['created_by_name']) ? '(' . esc($suspense['created_by_name']) . ')' : '' ?></div>
                        <?php if (!empty($suspense['updated_at'])): ?>
                            <div>Updated: <?= date('d/m/Y h:i A', strtotime($suspense['updated_at'])) ?> <?= !empty($suspense['updated_by_name']) ? '(' . esc($suspense['updated_by_name']) . ')' : '' ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
