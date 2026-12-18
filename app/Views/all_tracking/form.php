<?= $this->extend('layouts/master') ?>

<?= $this->section('content') ?>
<?php
    $isEdit = !empty($tracking);
    $selectedCourier = old('courier_transport', $tracking['courier_transport'] ?? '');
    $knownNames = array_column($transports ?? [], 'transport_name');
?>
<div class="container-fluid px-2 px-md-3">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0">
                <i class="fas fa-route text-primary me-2"></i>
                <?= $isEdit ? 'Edit Custom Tracking' : 'New Custom Tracking' ?>
            </h4>
            <div class="text-muted small">Track any custom parcel, sample dispatch, or courier shipment</div>
        </div>
        <a href="<?= site_url('all_tracking?tab=custom') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1"></i> Back to All Tracking
        </a>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-triangle me-1"></i> <?= esc(session()->getFlashdata('error')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <form action="<?= site_url('all_tracking/save-custom') ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) ($tracking['id'] ?? 0) ?>">

        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card shadow-sm border-0 mb-3">
                    <div class="card-header bg-white py-3">
                        <h6 class="mb-0 fw-bold"><i class="fas fa-box text-primary me-2"></i>Shipment &amp; Party Details</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12 col-md-7">
                                <label class="form-label fw-semibold small">Tracking Title / Item <span class="text-danger">*</span></label>
                                <input type="text" name="tracking_title" class="form-control" placeholder="e.g. Sample Swatches, Machine Spare, Courier Envelope" value="<?= esc(old('tracking_title', $tracking['tracking_title'] ?? '')) ?>" required>
                            </div>
                            <div class="col-12 col-md-5">
                                <label class="form-label fw-semibold small">Reference No.</label>
                                <input type="text" name="reference_no" class="form-control font-monospace" placeholder="Optional internal ref" value="<?= esc(old('reference_no', $tracking['reference_no'] ?? '')) ?>">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold small">Party / Recipient Name</label>
                                <input type="text" name="party_name" class="form-control" placeholder="Customer / Vendor / Person" value="<?= esc(old('party_name', $tracking['party_name'] ?? '')) ?>">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold small">Party Phone</label>
                                <input type="text" name="party_phone" class="form-control" placeholder="Mobile number" value="<?= esc(old('party_phone', $tracking['party_phone'] ?? '')) ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold small">Party / Delivery Address (for Address Label Print)</label>
                                <textarea name="party_address" rows="2" class="form-control" placeholder="Door No, Street, City, State, Pincode..."><?= esc(old('party_address', $tracking['party_address'] ?? '')) ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white py-3">
                        <h6 class="mb-0 fw-bold"><i class="fas fa-truck text-info me-2"></i>Courier / Transport &amp; Tracking</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold small">Courier / Transport Name</label>
                                <select name="courier_transport" class="form-select select2">
                                    <option value="">-- Select Transport / Courier --</option>
                                    <?php foreach ($transports ?? [] as $tr): ?>
                                        <?php
                                            $tName  = (string) ($tr['transport_name'] ?? '');
                                            $tLabel = $tName
                                                . (!empty($tr['branch']) ? ' (' . $tr['branch'] . ')' : '')
                                                . (!empty($tr['transport_type']) ? ' - ' . $tr['transport_type'] : '');
                                        ?>
                                        <option value="<?= esc($tName) ?>" <?= $selectedCourier === $tName ? 'selected' : '' ?>>
                                            <?= esc($tLabel) ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <?php if ($selectedCourier !== '' && !in_array($selectedCourier, $knownNames, true)): ?>
                                        <option value="<?= esc($selectedCourier) ?>" selected><?= esc($selectedCourier) ?></option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold small">Tracking / AWB / LR #</label>
                                <?php $customTrackUrl = \App\Models\TransportModel::resolveTrackingUrl($selectedCourier, old('tracking_number', $tracking['tracking_number'] ?? '')); ?>
                                <div class="input-group">
                                    <input type="text" name="tracking_number" class="form-control font-monospace" placeholder="Enter tracking / LR number" value="<?= esc(old('tracking_number', $tracking['tracking_number'] ?? '')) ?>">
                                    <?php if ($customTrackUrl): ?>
                                        <a href="<?= esc($customTrackUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary" title="Open Tracking Link">
                                            <i class="fas fa-external-link-alt"></i> Track
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold small">Notes / Remarks</label>
                                <textarea name="notes" rows="3" class="form-control" placeholder="Destination, package count, or delivery proof notes..."><?= esc(old('notes', $tracking['notes'] ?? '')) ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card shadow-sm border-0 mb-3">
                    <div class="card-header bg-white py-3">
                        <h6 class="mb-0 fw-bold"><i class="fas fa-calendar-check text-success me-2"></i>Status &amp; Timeline</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Delivery Status</label>
                            <select name="status" class="form-select">
                                <?php $curStatus = old('status', $tracking['status'] ?? 'Pending'); ?>
                                <?php foreach (['Pending', 'Dispatched', 'In Transit', 'Out for Delivery', 'Delivered', 'Returned', 'Cancelled'] as $st): ?>
                                    <option value="<?= esc($st) ?>" <?= $curStatus === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Dispatch Date</label>
                            <input type="date" name="dispatch_date" class="form-control" value="<?= esc(old('dispatch_date', $tracking['dispatch_date'] ?? date('Y-m-d'))) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Expected Delivery Date</label>
                            <input type="date" name="expected_date" class="form-control" value="<?= esc(old('expected_date', $tracking['expected_date'] ?? '')) ?>">
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-semibold small">Delivered Date</label>
                            <input type="date" name="delivered_date" class="form-control" value="<?= esc(old('delivered_date', $tracking['delivered_date'] ?? '')) ?>">
                        </div>
                    </div>
                    <div class="card-footer bg-white d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> <?= $isEdit ? 'Update Custom Tracking' : 'Save Custom Tracking' ?>
                        </button>
                        <a href="<?= site_url('all_tracking?tab=custom') ?>" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
