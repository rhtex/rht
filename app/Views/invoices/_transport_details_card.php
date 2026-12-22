<?php
$trType     = trim((string) ($invoice['transport_type'] ?? ''));
$trPaidType = trim((string) ($invoice['transport_paid_type'] ?? ''));
$trName     = trim((string) ($invoice['transport_name'] ?? ''));
$trCost     = ($trType === 'Transport') ? (float) ($invoice['transport_cost'] ?? 0) : 0.0;
$trGst      = (float) ($invoice['transport_gst'] ?? 0);
$trDel      = (float) ($invoice['transport_delivery_charges'] ?? 0);
$trMove     = (float) ($invoice['transport_movement_cost'] ?? 0);
$trDoorDel  = ($trType === 'Transport') ? (float) ($invoice['transport_door_delivery_charges'] ?? 0) : 0.0;
$trLr       = trim((string) ($invoice['transport_lr_image'] ?? ''));
$trGstAmt   = ($trType === 'Transport' && $trGst > 0 && $trCost > 0) ? round($trCost * $trGst / 100, 2) : 0.0;
$trTotal    = round($trCost + ($trType === 'Transport' ? ($trGstAmt + $trDel) : 0.0) + $trMove + $trDoorDel, 2);
$hasTransportInfo = ($trType !== '' || $trName !== '' || $trCost > 0 || $trDel > 0 || $trMove > 0 || $trDoorDel > 0 || $trLr !== '');
?>
<?php if ($hasTransportInfo): ?>
<div class="card card-outline card-info shadow-sm mb-3">
    <div class="card-header py-2 bg-light d-flex justify-content-between align-items-center">
        <h6 class="card-title m-0 fw-bold"><i class="fas fa-truck text-info me-1"></i> Transport &amp; Delivery Details</h6>
        <?php if ($trType !== ''): ?>
            <span class="badge bg-info text-dark"><?= esc($trType) ?></span>
        <?php endif; ?>
    </div>
    <div class="card-body py-2">
        <div class="row g-2 align-items-center small">
            <div class="col-6 col-md-2">
                <div class="text-muted">Transport Type</div>
                <div class="fw-semibold"><?= esc($trType ?: '-') ?></div>
            </div>
            <?php if ($trPaidType !== ''): ?>
                <div class="col-6 col-md-2">
                    <div class="text-muted">Paid Type</div>
                    <div class="fw-semibold">
                        <span class="badge <?= $trPaidType === 'Paid (Company Paid)' ? 'bg-success' : 'bg-secondary' ?>"><?= esc($trPaidType) ?></span>
                    </div>
                </div>
            <?php endif; ?>
            <?php if ($trType === 'Transport'): ?>
                <div class="col-6 col-md-3">
                    <div class="text-muted">Transport Name</div>
                    <div class="fw-semibold"><?= esc($trName ?: '-') ?></div>
                </div>
                <div class="col-6 col-md-2">
                    <div class="text-muted">Transport Cost</div>
                    <div class="fw-semibold">₹<?= number_format($trCost, 2) ?></div>
                </div>
                <div class="col-6 col-md-2">
                    <div class="text-muted">Transport GST</div>
                    <div class="fw-semibold">
                        <?= rtrim(rtrim(number_format($trGst, 2), '0'), '.') ?>%
                        <?php if ($trGstAmt > 0): ?>
                            <span class="text-muted">(₹<?= number_format($trGstAmt, 2) ?>)</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-6 col-md-2">
                    <div class="text-muted">Delivery Charges</div>
                    <div class="fw-semibold">₹<?= number_format($trDel, 2) ?></div>
                </div>
            <?php endif; ?>
            <?php if (!empty($invoice['transport_movement_person'])): ?>
                <div class="col-6 col-md-3">
                    <div class="text-muted">Movement Person</div>
                    <div class="fw-semibold"><?= esc($invoice['transport_movement_person']) ?></div>
                </div>
            <?php endif; ?>
            <?php if (!empty($invoice['transport_movement_vehicle'])): ?>
                <div class="col-6 col-md-2">
                    <div class="text-muted">Movement Vehicle</div>
                    <div class="fw-semibold"><?= esc($invoice['transport_movement_vehicle']) ?></div>
                </div>
            <?php endif; ?>
            <?php if ($trMove > 0): ?>
                <div class="col-6 col-md-2">
                    <div class="text-muted">Movement Cost</div>
                    <div class="fw-semibold">₹<?= number_format($trMove, 2) ?></div>
                </div>
            <?php endif; ?>
            <?php if ($trType === 'Transport' && $trDoorDel > 0): ?>
                <div class="col-6 col-md-2">
                    <div class="text-muted">Door Delivery</div>
                    <div class="fw-semibold">₹<?= number_format($trDoorDel, 2) ?></div>
                </div>
            <?php endif; ?>
            <div class="col-6 col-md-2">
                <div class="text-muted">Total Cost</div>
                <div class="fw-bold text-primary">₹<?= number_format($trTotal, 2) ?></div>
            </div>
            <?php if (!empty($invoice['transport_remarks'])): ?>
                <div class="col-12 mt-1 pt-1 border-top">
                    <span class="text-muted">Remarks:</span>
                    <span class="fw-semibold"><?= esc($invoice['transport_remarks']) ?></span>
                </div>
            <?php endif; ?>
            <?php if ($trType === 'Transport' && $trLr !== ''): ?>
                <div class="col-12 mt-2 pt-2 border-top">
                    <div class="text-muted mb-1"><i class="fas fa-image text-primary me-1"></i> Transport LR Image</div>
                    <a href="<?= base_url(ltrim($trLr, '/')) ?>" class="erp-img-view" data-img-title="Transport LR Image">
                        <img src="<?= base_url(ltrim($trLr, '/')) ?>" alt="Transport LR Image" class="img-thumbnail" style="max-height: 110px;">
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>
