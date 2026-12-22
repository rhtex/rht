<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$partBVehicles = json_decode((string) ($ewayBill['vehicle_details'] ?? ''), true);
if (!is_array($partBVehicles)) {
    $partBVehicles = [];
}
$hasPartB = !empty($partBVehicles) || !empty($ewayBill['vehicle_number']) || !empty($ewayBill['transporter_doc_number']);
if ($hasPartB && empty($partBVehicles)) {
    $partBVehicles = [[
        'transport_mode'         => $ewayBill['transport_mode'] ?? 'Road',
        'vehicle_number'         => $ewayBill['vehicle_number'] ?? null,
        'vehicle_type'           => $ewayBill['vehicle_type'] ?? null,
        'from_place'             => $ewayBill['from_place'] ?? null,
        'transporter_doc_number' => $ewayBill['transporter_doc_number'] ?? null,
        'transporter_doc_date'   => $ewayBill['transporter_doc_date'] ?? null,
        'entered_date'           => $ewayBill['ewaybill_date'] ?? null,
    ]];
}
if (count($partBVehicles) > 1) {
    usort($partBVehicles, static function ($a, $b) {
        $ta = strtotime((string) ($a['entered_date'] ?? ($a['transporter_doc_date'] ?? ''))) ?: 0;
        $tb = strtotime((string) ($b['entered_date'] ?? ($b['transporter_doc_date'] ?? ''))) ?: 0;
        return $ta <=> $tb;
    });
}
$statusBadge = match ($ewayBill['status'] ?? '') {
    'generated'        => 'success',
    'part_a_generated' => 'info',
    'cancelled'        => 'danger',
    'failed'           => 'warning',
    default            => 'secondary',
};
?>
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h4 mb-0 fw-bold"><i class="fas fa-truck text-primary me-2"></i>e-Way Bill #<?= esc($ewayBill['ewaybill_number'] ?: 'Pending') ?></h1>
            <small class="text-muted">Document: <?= esc($ewayBill['document_number']) ?> (<?= esc(strtoupper(str_replace('_', ' ', $ewayBill['document_type']))) ?>)</small>
        </div>
        <div class="d-flex flex-wrap gap-2 d-print-none">
            <a href="<?= site_url('eway_bills') ?>" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back
            </a>
            <?php if (($ewayBill['document_type'] ?? '') === 'invoice' && !empty($ewayBill['document_id']) && can('eway_bill.view')): ?>
                <a href="<?= site_url('eway_bills/pull-zoho/' . $ewayBill['id']) ?>" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-cloud-download-alt me-1"></i> Pull from Zoho
                </a>
            <?php endif; ?>
            <a href="<?= site_url('eway_bills/print/' . $ewayBill['id']) ?>" target="_blank" class="btn btn-sm btn-dark">
                <i class="fas fa-print me-1"></i> Print
            </a>
        </div>
    </div>

    <!-- Summary & Part-B Status -->
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card card-primary h-100">
                <div class="card-header"><h6 class="card-title mb-0"><i class="fas fa-file-invoice me-1"></i> e-Way Bill Status</h6></div>
                <div class="card-body">
                    <div class="mb-2"><strong>EWB Number:</strong> <span class="fs-5 fw-bold text-primary"><?= esc($ewayBill['ewaybill_number'] ?: 'Not Generated') ?></span></div>
                    <div class="mb-2"><strong>Status:</strong> <span class="badge bg-<?= $statusBadge ?>"><?= esc(strtoupper(str_replace('_', ' ', $ewayBill['status']))) ?></span></div>
                    <div class="mb-2"><strong>Part-B Status:</strong>
                        <?php if ($hasPartB): ?>
                            <span class="badge bg-success">Part-B Present (Full EWB)</span>
                        <?php else: ?>
                            <span class="badge bg-warning text-dark">Part-A Only (Part-B Not Generated)</span>
                        <?php endif; ?>
                    </div>
                    <div class="mb-1"><strong>Generated At:</strong> <?= !empty($ewayBill['ewaybill_date']) ? date('d M Y, h:i A', strtotime($ewayBill['ewaybill_date'])) : '-' ?></div>
                    <div><strong>Valid Until:</strong>
                        <?php if (!empty($ewayBill['valid_until'])): ?>
                            <span class="<?= strtotime($ewayBill['valid_until']) < time() ? 'text-danger fw-bold' : 'text-success fw-bold' ?>">
                                <?= date('d M Y, h:i A', strtotime($ewayBill['valid_until'])) ?>
                            </span>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card card-info h-100">
                <div class="card-header"><h6 class="card-title mb-0"><i class="fas fa-route me-1"></i> Part-A (Consignment &amp; Route)</h6></div>
                <div class="card-body small">
                    <div><strong>Supply / Sub-Supply:</strong> <?= esc($ewayBill['supply_type']) ?> / <?= esc($ewayBill['sub_supply_type']) ?></div>
                    <div><strong>From:</strong> <?= esc($ewayBill['from_place'] ?: '-') ?> (State <?= esc($ewayBill['from_state_code']) ?>, <?= esc($ewayBill['from_pincode']) ?>)</div>
                    <div><strong>To:</strong> <?= esc($ewayBill['to_place'] ?: '-') ?> (State <?= esc($ewayBill['to_state_code']) ?>, <?= esc($ewayBill['to_pincode']) ?>)</div>
                    <div><strong>Distance:</strong> <?= (int) $ewayBill['distance_km'] ?> Km</div>
                    <div class="mt-2"><strong>Invoice Value:</strong> <span class="fw-bold text-success">₹<?= number_format((float) $ewayBill['total_amount'], 2) ?></span></div>
                    <div class="text-muted">CGST: ₹<?= number_format((float) $ewayBill['cgst_amount'], 2) ?> | SGST: ₹<?= number_format((float) $ewayBill['sgst_amount'], 2) ?> | IGST: ₹<?= number_format((float) $ewayBill['igst_amount'], 2) ?></div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card card-secondary h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="card-title mb-0"><i class="fas fa-truck-moving me-1"></i> Part-B (Conveyance)</h6>
                    <?php if (count($partBVehicles) > 1): ?>
                        <span class="badge bg-info text-dark"><?= count($partBVehicles) ?> Vehicles</span>
                    <?php endif; ?>
                </div>
                <div class="card-body small">
                    <?php if (!$hasPartB): ?>
                        <div class="alert alert-warning py-2 px-2 mb-2">
                            <i class="fas fa-info-circle me-1"></i> Part-B is not generated in Zoho yet.
                        </div>
                        <div><strong>Transporter:</strong> <?= esc($ewayBill['transporter_name'] ?: '-') ?> <?= !empty($ewayBill['transporter_registration_id']) ? '(' . esc($ewayBill['transporter_registration_id']) . ')' : '' ?></div>
                    <?php else: ?>
                        <div class="mb-2"><strong>Transporter:</strong> <?= esc($ewayBill['transporter_name'] ?: '-') ?> <?= !empty($ewayBill['transporter_registration_id']) ? '(' . esc($ewayBill['transporter_registration_id']) . ')' : '' ?></div>
                        <?php foreach ($partBVehicles as $vIdx => $vItem): ?>
                            <div class="border rounded p-2 mb-2 bg-light">
                                <?php if (count($partBVehicles) > 1): ?>
                                    <div class="fw-bold text-primary mb-1">Vehicle #<?= $vIdx + 1 ?></div>
                                <?php endif; ?>
                                <div><strong>Mode:</strong> <?= esc($vItem['transport_mode'] ?: ($ewayBill['transport_mode'] ?: 'Road')) ?><?= !empty($vItem['vehicle_type']) ? ' (' . esc($vItem['vehicle_type']) . ')' : '' ?></div>
                                <div><strong>Vehicle #:</strong> <span class="fw-bold"><?= esc($vItem['vehicle_number'] ?: '-') ?></span></div>
                                <?php if (!empty($vItem['from_place'])): ?>
                                    <div><strong>From:</strong> <?= esc($vItem['from_place']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($vItem['transporter_doc_number'])): ?>
                                    <div><strong>LR / Doc #:</strong> <?= esc($vItem['transporter_doc_number']) ?> <?= !empty($vItem['transporter_doc_date']) ? '(' . esc($vItem['transporter_doc_date']) . ')' : '' ?></div>
                                <?php endif; ?>
                                <?php if (!empty($vItem['entered_date'])): ?>
                                    <?php $vTs = strtotime((string) $vItem['entered_date']); ?>
                                    <div class="text-muted"><strong>Updated:</strong> <?= $vTs ? date('d M Y, h:i A', $vTs) : esc($vItem['entered_date']) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <?php if (($ewayBill['status'] ?? '') === 'cancelled'): ?>
                        <div class="alert alert-danger mt-2 mb-0 py-1 px-2">
                            <strong>Cancelled:</strong> <?= esc($ewayBill['cancel_remarks']) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if (!empty($ewayBill['error_message']) && ($ewayBill['status'] ?? '') !== 'generated'): ?>
        <div class="alert alert-danger py-2"><?= esc($ewayBill['error_message']) ?></div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
