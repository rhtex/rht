<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
    $st = (string) ($tracking['status'] ?? 'Pending');
    $sLower = strtolower($st);
    $stBadge = (str_contains($sLower, 'deliver') || str_contains($sLower, 'receiv'))
        ? 'success'
        : ((str_contains($sLower, 'transit') || str_contains($sLower, 'dispatch') || str_contains($sLower, 'book')) ? 'info text-dark' : 'warning text-dark');
?>
<div class="container-fluid px-2 px-md-3">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="fas fa-route text-primary me-2"></i><?= esc($tracking['tracking_title']) ?>
                <span class="badge bg-<?= $stBadge ?> ms-2 fs-6 align-middle"><?= esc($st) ?></span>
            </h4>
            <div class="text-muted small">Custom Tracking #<?= (int) $tracking['id'] ?><?= !empty($tracking['reference_no']) ? ' &middot; Ref: ' . esc($tracking['reference_no']) : '' ?></div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= site_url('all_tracking/edit-custom/' . (int) $tracking['id']) ?>" class="btn btn-primary btn-sm">
                <i class="fas fa-edit me-1"></i> Edit
            </a>
            <form action="<?= site_url('all_tracking/delete-custom/' . (int) $tracking['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Delete this custom tracking?');">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline-danger btn-sm">
                    <i class="fas fa-trash me-1"></i> Delete
                </button>
            </form>
            <a href="<?= site_url('all_tracking?tab=custom') ?>" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left me-1"></i> Back to All Tracking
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

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-box text-primary me-2"></i>Shipment &amp; Party Details</h6>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><th class="text-muted" width="38%">Title / Item</th><td class="fw-semibold"><?= esc($tracking['tracking_title']) ?></td></tr>
                        <tr><th class="text-muted">Reference #</th><td><?= esc($tracking['reference_no'] ?: '-') ?></td></tr>
                        <tr><th class="text-muted">Party Name</th><td><?= esc($tracking['party_name'] ?: '-') ?></td></tr>
                        <tr><th class="text-muted">Phone</th><td><?= esc($tracking['party_phone'] ?: '-') ?></td></tr>
                        <tr><th class="text-muted">Address</th><td><?= !empty($tracking['party_address']) ? nl2br(esc($tracking['party_address'])) : '-' ?></td></tr>
                        <tr><th class="text-muted">Notes / Remarks</th><td><?= !empty($tracking['notes']) ? nl2br(esc($tracking['notes'])) : '-' ?></td></tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-truck text-info me-2"></i>Transport, Waybill &amp; Timeline</h6>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><th class="text-muted" width="40%">Status</th><td><span class="badge bg-<?= $stBadge ?>"><?= esc($st) ?></span></td></tr>
                        <tr><th class="text-muted">Transport Type</th><td><?= esc($tracking['transport_type'] ?: '-') ?></td></tr>
                        <tr><th class="text-muted">Courier / Transport</th><td><?= esc($tracking['courier_transport'] ?: '-') ?></td></tr>
                        <tr>
                            <th class="text-muted">Waybill / LR / Tracking #</th>
                            <td>
                                <?php if (!empty($tracking['tracking_number'])): ?>
                                    <?php if (!empty($track_url)): ?>
                                        <a href="<?= esc($track_url) ?>" target="_blank" rel="noopener noreferrer" class="fw-bold font-monospace text-decoration-none">
                                            <?= esc($tracking['tracking_number']) ?> <i class="fas fa-external-link-alt fa-xs ms-1"></i>
                                        </a>
                                    <?php else: ?>
                                        <span class="fw-bold font-monospace"><?= esc($tracking['tracking_number']) ?></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr><th class="text-muted">Dispatch Date</th><td><?= !empty($tracking['dispatch_date']) ? esc(date('d M Y', strtotime($tracking['dispatch_date']))) : '-' ?></td></tr>
                        <tr><th class="text-muted">Expected Delivery</th><td><?= !empty($tracking['expected_date']) ? esc(date('d M Y', strtotime($tracking['expected_date']))) : '-' ?></td></tr>
                        <tr>
                            <th class="text-muted">Delivered Date</th>
                            <td class="<?= !empty($tracking['delivered_date']) ? 'text-success fw-semibold' : '' ?>">
                                <?= !empty($tracking['delivered_date']) ? esc(date('d M Y', strtotime($tracking['delivered_date']))) : '-' ?>
                            </td>
                        </tr>
                    </table>

                    <?php if (!empty($tracking['waybill_image'])): ?>
                        <div class="mt-3 pt-3 border-top">
                            <div class="small text-muted fw-semibold mb-2"><i class="fas fa-image text-primary me-1"></i> Waybill / LR Image</div>
                            <a href="<?= base_url('uploads/custom_trackings/' . rawurlencode($tracking['waybill_image'])) ?>" target="_blank" title="View full image">
                                <img src="<?= base_url('uploads/custom_trackings/' . rawurlencode($tracking['waybill_image'])) ?>" alt="Waybill Image" class="img-thumbnail shadow-sm" style="max-height: 220px;">
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
