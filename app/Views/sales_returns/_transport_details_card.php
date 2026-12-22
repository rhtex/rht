<?php
$trType     = trim((string) ($return['transport_type'] ?? ''));
$trPaidType = trim((string) ($return['transport_paid_type'] ?? ''));
$trName     = trim((string) ($return['transport_name'] ?? ''));
$trCost     = ($trType === 'Transport') ? (float) ($return['transport_cost'] ?? 0) : 0.0;
$trGst      = (float) ($return['transport_gst'] ?? 0);
$trDel      = (float) ($return['transport_delivery_charges'] ?? 0);
$trMove     = (float) ($return['transport_movement_cost'] ?? 0);
$trDoorDel  = ($trType === 'Transport') ? (float) ($return['transport_door_delivery_charges'] ?? 0) : 0.0;
$trLr       = trim((string) ($return['transport_lr_image'] ?? ''));
$trGstAmt   = ($trType === 'Transport' && $trGst > 0 && $trCost > 0) ? round($trCost * $trGst / 100, 2) : 0.0;
$trTotal    = round($trCost + ($trType === 'Transport' ? ($trGstAmt + $trDel) : 0.0) + $trMove + $trDoorDel, 2);
$hasTransportInfo = ($trType !== '' || $trName !== '' || $trCost > 0 || $trDel > 0 || $trMove > 0 || $trDoorDel > 0 || $trLr !== '' || !empty($return['transport_movement_person']) || !empty($return['transport_movement_vehicle']));
?>
<?php if ($hasTransportInfo): ?>
<div class="card card-outline card-info shadow-sm mb-3">
    <div class="card-header py-2 bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h6 class="card-title m-0 fw-bold"><i class="fas fa-truck text-info me-1"></i> Transport &amp; Delivery Details</h6>
        <div class="d-flex flex-wrap align-items-center gap-1 gap-sm-2">
            <?php if ($trType !== ''): ?>
                <span class="badge bg-info text-dark"><?= esc($trType) ?></span>
            <?php endif; ?>
            <?php if ($trPaidType !== ''): ?>
                <span class="badge <?= $trPaidType === 'Company Paid' ? 'bg-success' : 'bg-secondary' ?>"><?= esc($trPaidType) ?></span>
            <?php endif; ?>
            <span class="badge bg-primary">Total: ₹<?= number_format($trTotal, 2) ?></span>
        </div>
    </div>
    <div class="card-body py-2 bg-light-subtle">
        <div class="row g-2 small">
            <?php if ($trType === 'Transport'): ?>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="border rounded px-2 py-1 bg-white h-100">
                        <div class="text-muted">Transport Name</div>
                        <div class="fw-semibold"><?= esc($trName ?: '-') ?></div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="border rounded px-2 py-1 bg-white h-100">
                        <div class="text-muted">Transport Cost</div>
                        <div class="fw-semibold">₹<?= number_format($trCost, 2) ?></div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <div class="border rounded px-2 py-1 bg-white h-100">
                        <div class="text-muted">Transport GST</div>
                        <div class="fw-semibold">
                            <?= rtrim(rtrim(number_format($trGst, 2), '0'), '.') ?>%
                            <?php if ($trGstAmt > 0): ?>
                                <span class="text-muted">(₹<?= number_format($trGstAmt, 2) ?>)</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php if ($trDel > 0): ?>
                    <div class="col-12 col-sm-6 col-lg-2">
                        <div class="border rounded px-2 py-1 bg-white h-100">
                            <div class="text-muted">Delivery Charges</div>
                            <div class="fw-semibold">₹<?= number_format($trDel, 2) ?></div>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if ($trDoorDel > 0): ?>
                    <div class="col-12 col-sm-6 col-lg-2">
                        <div class="border rounded px-2 py-1 bg-white h-100">
                            <div class="text-muted">Door Delivery</div>
                            <div class="fw-semibold">₹<?= number_format($trDoorDel, 2) ?></div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            <?php if (!empty($return['transport_movement_person'])): ?>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="border rounded px-2 py-1 bg-white h-100">
                        <div class="text-muted">Movement Person</div>
                        <div class="fw-semibold"><?= esc($return['transport_movement_person']) ?></div>
                    </div>
                </div>
            <?php endif; ?>
            <?php if (!empty($return['transport_movement_vehicle'])): ?>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="border rounded px-2 py-1 bg-white h-100">
                        <div class="text-muted">Movement Vehicle</div>
                        <div class="fw-semibold"><?= esc($return['transport_movement_vehicle']) ?></div>
                    </div>
                </div>
            <?php endif; ?>
            <?php if ($trMove > 0): ?>
                <div class="col-12 col-sm-6 col-lg-2">
                    <div class="border rounded px-2 py-1 bg-white h-100">
                        <div class="text-muted">Movement Cost</div>
                        <div class="fw-semibold">₹<?= number_format($trMove, 2) ?></div>
                    </div>
                </div>
            <?php endif; ?>
            <?php if ($trType === 'Transport' && $trLr !== ''): ?>
                <div class="col-12 mt-1">
                    <div class="border rounded p-2 bg-white">
                        <div class="text-muted mb-1"><i class="fas fa-image text-primary me-1"></i> Transport LR Image</div>
                        <a href="<?= base_url(ltrim($trLr, '/')) ?>" class="erp-img-view" data-img-title="Transport LR Image">
                            <img src="<?= base_url(ltrim($trLr, '/')) ?>" alt="Transport LR Image" class="img-thumbnail" style="max-height: 110px;">
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>
