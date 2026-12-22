<?php
$trType     = trim((string) ($credit['transport_type'] ?? ''));
$trPaidType = trim((string) ($credit['transport_paid_type'] ?? ''));
$trName     = trim((string) ($credit['transport_name'] ?? ''));
$trCost     = (float) ($credit['transport_cost'] ?? 0);
$trGst      = (float) ($credit['transport_gst'] ?? 0);
$trDel      = (float) ($credit['transport_delivery_charges'] ?? 0);
$trUnload   = (float) ($credit['transport_unloading_cost'] ?? 0);
$trDoorDel  = ($trType === 'Transport') ? (float) ($credit['transport_door_delivery_charges'] ?? 0) : 0.0;
$trLr       = trim((string) ($credit['transport_lr_image'] ?? ''));
$trGstAmt   = ($trType === 'Transport' && $trGst > 0 && $trCost > 0) ? round($trCost * $trGst / 100, 2) : 0.0;
$trTotal    = round($trCost + ($trType === 'Transport' ? ($trGstAmt + $trDel) : 0.0) + $trUnload + $trDoorDel, 2);
$hasTransportInfo = ($trType !== '' || $trName !== '' || $trCost > 0 || $trDel > 0 || $trUnload > 0 || $trDoorDel > 0 || $trLr !== '');
?>
<?php if ($hasTransportInfo): ?>
<div class="card card-outline card-info shadow-sm mb-3">
    <div class="card-header py-2 bg-light d-flex justify-content-between align-items-center">
        <h6 class="card-title m-0 fw-bold"><i class="fas fa-truck text-info me-1"></i> Transport &amp; Delivery Details</h6>
        <?php if ($trType !== ''): ?>
            <span class="badge bg-info text-dark"><?= esc($trType) ?></span>
        <?php endif; ?>
    </div>
    <div class="card-body py-2 bg-light-subtle">
        <div class="row g-2 small">
            <div class="col-6 col-sm-4 col-xl-3">
                <div class="border rounded px-2 py-1 bg-white h-100">
                    <div class="text-muted">Transport Type</div>
                    <div class="fw-semibold"><?= esc($trType ?: '-') ?></div>
                </div>
            </div>
            <?php if ($trPaidType !== ''): ?>
                <div class="col-6 col-sm-4 col-xl-3">
                    <div class="border rounded px-2 py-1 bg-white h-100">
                        <div class="text-muted">Paid Type</div>
                        <div class="fw-semibold">
                            <span class="badge text-wrap text-start <?= $trPaidType === 'Topay (Company Paid)' ? 'bg-success' : 'bg-secondary' ?>"><?= esc($trPaidType) ?></span>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            <?php if ($trType === 'Transport'): ?>
                <div class="col-12 col-sm-4 col-xl-3">
                    <div class="border rounded px-2 py-1 bg-white h-100">
                        <div class="text-muted">Transport Name</div>
                        <div class="fw-semibold text-break"><?= esc($trName ?: '-') ?></div>
                    </div>
                </div>
            <?php endif; ?>
            <div class="col-6 col-sm-4 col-xl-3">
                <div class="border rounded px-2 py-1 bg-white h-100">
                    <div class="text-muted">Transport Cost</div>
                    <div class="fw-semibold">₹<?= number_format($trCost, 2) ?></div>
                </div>
            </div>
            <?php if ($trType === 'Transport'): ?>
                <div class="col-6 col-sm-4 col-xl-3">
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
                    <div class="col-6 col-sm-4 col-xl-3">
                        <div class="border rounded px-2 py-1 bg-white h-100">
                            <div class="text-muted">Delivery Charges</div>
                            <div class="fw-semibold">₹<?= number_format($trDel, 2) ?></div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($trUnload > 0): ?>
                <div class="col-6 col-sm-4 col-xl-3">
                    <div class="border rounded px-2 py-1 bg-white h-100">
                        <div class="text-muted">Unloading Cost</div>
                        <div class="fw-semibold">₹<?= number_format($trUnload, 2) ?></div>
                    </div>
                </div>
            <?php endif; ?>
            <?php if ($trType === 'Transport' && $trDoorDel > 0): ?>
                <div class="col-6 col-sm-4 col-xl-3">
                    <div class="border rounded px-2 py-1 bg-white h-100">
                        <div class="text-muted">Door Delivery</div>
                        <div class="fw-semibold">₹<?= number_format($trDoorDel, 2) ?></div>
                    </div>
                </div>
            <?php endif; ?>
            <div class="col-6 col-sm-4 col-xl-3">
                <div class="border rounded px-2 py-1 bg-white h-100">
                    <div class="text-muted">Total Cost</div>
                    <div class="fw-bold text-primary">₹<?= number_format($trTotal, 2) ?></div>
                </div>
            </div>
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
