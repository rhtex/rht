<?php
$invId      = (int) ($invoice['id'] ?? 0);
$trType     = trim((string) ($invoice['transport_type'] ?? ''));
$trPaidType = trim((string) ($invoice['transport_paid_type'] ?? ''));
if ($trPaidType === 'Topay' || $trPaidType === 'To Pay') {
    $trPaidType = 'Topay (Customer Paid)';
} elseif ($trPaidType === 'Paid') {
    $trPaidType = 'Paid (Company Paid)';
}
$trName     = trim((string) ($invoice['transport_name'] ?? ''));
$trCost     = ($trType === 'Transport') ? (float) ($invoice['transport_cost'] ?? 0) : 0.0;
$trGst      = (float) ($invoice['transport_gst'] ?? 0);
$trDel      = (float) ($invoice['transport_delivery_charges'] ?? 0);
$trMove     = (float) ($invoice['transport_movement_cost'] ?? 0);
$trMp       = trim((string) ($invoice['transport_movement_person'] ?? ''));
$trMv       = trim((string) ($invoice['transport_movement_vehicle'] ?? ''));
$trDoorDel  = ($trType === 'Transport') ? (float) ($invoice['transport_door_delivery_charges'] ?? 0) : 0.0;
$trLr       = trim((string) ($invoice['transport_lr_image'] ?? ''));
$trRemarks  = trim((string) ($invoice['transport_remarks'] ?? ''));
$wbNumber   = trim((string) ($invoice['waybill_number'] ?? ''));
$wbDate     = trim((string) ($invoice['waybill_date'] ?? ''));
$trGstAmt   = ($trType === 'Transport' && $trGst > 0 && $trCost > 0) ? round($trCost * $trGst / 100, 2) : 0.0;
$trTotal    = round($trCost + ($trType === 'Transport' ? ($trGstAmt + $trDel) : 0.0) + $trMove + $trDoorDel, 2);
$hasTransportInfo = ($trType !== '' || $trName !== '' || $trCost > 0 || $trDel > 0 || $trMove > 0 || $trDoorDel > 0 || $trLr !== '' || $trRemarks !== '' || $trMp !== '' || $trMv !== '');

$transportsList = $transports ?? [];
$employeesList  = $employees ?? [];
$vehiclesList   = $vehicles ?? [];
$db = \Config\Database::connect();
if (empty($transportsList) && $db->tableExists('transports')) {
    $transportsList = $db->table('transports')
        ->select('id, transport_name, branch, transport_type')
        ->orderBy('transport_name', 'ASC')
        ->get()->getResultArray();
}
if (empty($employeesList) && $db->tableExists('employees')) {
    $employeesList = (new \App\Models\EmployeeModel())
        ->groupStart()->where('status !=', 'Inactive')->orWhere('status', null)->groupEnd()
        ->orderBy('first_name', 'ASC')->orderBy('last_name', 'ASC')
        ->findAll();
}
if (empty($vehiclesList) && $db->tableExists('vehicles')) {
    $vehiclesList = (new \App\Models\VehicleModel())
        ->where('status', 'active')->orderBy('vehicle_number', 'ASC')
        ->findAll();
}

$empNames = [];
foreach ($employeesList as $e) {
    $n = trim(($e['first_name'] ?? '') . ' ' . ($e['last_name'] ?? ''));
    if ($n !== '') $empNames[] = $n;
}
$vehNums = [];
foreach ($vehiclesList as $v) {
    $vn = trim((string) ($v['vehicle_number'] ?? ''));
    if ($vn !== '') $vehNums[] = $vn;
}
$mpIsOther = ($trMp !== '' && !in_array($trMp, $empNames, true));
$mvIsOther = ($trMv !== '' && !in_array($trMv, $vehNums, true));
$modalId   = 'invUpdateTransportModal_' . $invId;
$canEditInv = function_exists('can') ? can('invoice.edit') : (function_exists('has_permission') ? has_permission('invoice.edit') : true);
?>
<div class="card card-outline card-info shadow-sm mb-3">
    <div class="card-header py-2 bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h6 class="card-title m-0 fw-bold"><i class="fas fa-truck text-info me-1"></i> Transport &amp; Delivery Details</h6>
        <div class="d-flex flex-wrap align-items-center gap-1 gap-sm-2">
            <?php if ($trType !== ''): ?>
                <span class="badge bg-info text-dark"><?= esc($trType) ?></span>
            <?php endif; ?>
            <?php if ($trPaidType !== ''): ?>
                <span class="badge <?= $trPaidType === 'Paid (Company Paid)' ? 'bg-success' : 'bg-secondary' ?>"><?= esc($trPaidType) ?></span>
            <?php endif; ?>
            <?php if ($hasTransportInfo): ?>
                <span class="badge bg-primary">Total: ₹<?= number_format($trTotal, 2) ?></span>
            <?php endif; ?>
            <?php if ($invId > 0 && $canEditInv): ?>
                <button type="button" class="btn btn-outline-primary btn-xs py-1 px-2" data-bs-toggle="modal" data-bs-target="#<?= $modalId ?>">
                    <i class="fas fa-edit me-1"></i> <?= $hasTransportInfo ? 'Update Transport' : 'Add Transport Details' ?>
                </button>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body py-2 bg-light-subtle">
        <?php if ($hasTransportInfo): ?>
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
                <?php if ($trMp !== ''): ?>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="border rounded px-2 py-1 bg-white h-100">
                            <div class="text-muted">Movement Person</div>
                            <div class="fw-semibold"><?= esc($trMp) ?></div>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if ($trMv !== ''): ?>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="border rounded px-2 py-1 bg-white h-100">
                            <div class="text-muted">Movement Vehicle</div>
                            <div class="fw-semibold"><?= esc($trMv) ?></div>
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
                <?php if ($trRemarks !== ''): ?>
                    <div class="col-12">
                        <div class="border rounded px-2 py-1 bg-white">
                            <span class="text-muted">Remarks:</span>
                            <span class="fw-semibold"><?= esc($trRemarks) ?></span>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if ($trType === 'Transport' && $trLr !== ''): ?>
                    <?php $imgUrl = base_url(ltrim($trLr, '/')); ?>
                    <div class="col-12 mt-1">
                        <div class="border rounded p-2 bg-white">
                            <div class="text-muted mb-1"><i class="fas fa-image text-primary me-1"></i> Transport LR Image</div>
                            <a href="<?= $imgUrl ?>" class="erp-img-view" data-img-title="Transport LR Image">
                                <img src="<?= $imgUrl ?>" alt="Transport LR Image" class="img-thumbnail" style="max-height: 110px;">
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="text-muted small py-1">
                <i class="fas fa-info-circle me-1"></i> No transport &amp; delivery details recorded yet. Click <strong>Add Transport Details</strong> to update.
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($invId > 0 && $canEditInv): ?>
<div class="modal fade inv-transport-modal" id="<?= $modalId ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-fullscreen-sm-down modal-dialog-scrollable">
        <div class="modal-content">
            <form action="<?= site_url('invoices/update-waybill/' . $invId) ?>" method="post" enctype="multipart/form-data" class="d-flex flex-column h-100" style="min-height: 0; max-height: 100%; overflow: hidden;">
                <?= csrf_field() ?>
                <div class="modal-header py-2">
                    <h6 class="modal-title fw-bold mb-0"><i class="fas fa-truck text-primary me-2"></i>Update Transport &amp; Delivery Details (<?= esc($invoice['invoice_number'] ?? ('#' . $invId)) ?>)</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-2 p-sm-3">
                    <div class="card border shadow-none mb-2">
                        <div class="card-header py-2 bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <span class="fw-bold small text-uppercase"><i class="fas fa-shipping-fast text-primary me-1"></i> Transport &amp; Movement</span>
                            <span class="badge bg-primary fs-6 inv-tr-total-badge <?= $trType !== '' ? '' : 'd-none' ?>">Total: ₹<?= number_format($trTotal, 2) ?></span>
                        </div>
                        <div class="card-body p-2 p-sm-3">
                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-sm-6 col-lg-4">
                                    <label class="form-label small fw-semibold mb-1">Transport Type <span class="text-danger">*</span></label>
                                    <select name="transport_type" class="form-select form-select-sm no-select2 inv-tr-type" required>
                                        <option value="">-- Select Transport Type --</option>
                                        <?php foreach (['Transport', 'Customer Pickup', 'Company Delivery'] as $opt): ?>
                                            <option value="<?= $opt ?>" <?= $trType === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-sm-6 col-lg-4 inv-tr-selected <?= $trType !== '' ? '' : 'd-none' ?>">
                                    <label class="form-label small fw-semibold mb-1">Paid Type</label>
                                    <select name="transport_paid_type" class="form-select form-select-sm no-select2 inv-tr-paid-type">
                                        <option value="">-- Select Paid Type --</option>
                                        <?php foreach (['Topay (Customer Paid)', 'Paid (Company Paid)'] as $pOpt): ?>
                                            <option value="<?= $pOpt ?>" <?= $trPaidType === $pOpt ? 'selected' : '' ?>><?= $pOpt ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-sm-6 col-lg-4 inv-tr-only <?= $trType === 'Transport' ? '' : 'd-none' ?>">
                                    <label class="form-label small fw-semibold mb-1">Transport Name</label>
                                    <select name="transport_name" class="form-select form-select-sm no-select2 inv-tr-name">
                                        <option value="">-- Select Transport --</option>
                                        <?php foreach ($transportsList as $tr): ?>
                                            <option value="<?= esc($tr['transport_name']) ?>" <?= $trName === $tr['transport_name'] ? 'selected' : '' ?>>
                                                <?= esc($tr['transport_name']) ?><?= !empty($tr['branch']) ? ' (' . esc($tr['branch']) . ')' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                        <?php if ($trName !== '' && !in_array($trName, array_column($transportsList, 'transport_name'), true)): ?>
                                            <option value="<?= esc($trName) ?>" selected><?= esc($trName) ?></option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-sm-6 col-lg-4 inv-tr-selected <?= $trType !== '' ? '' : 'd-none' ?>">
                                    <label class="form-label small fw-semibold mb-1">Movement Person</label>
                                    <select name="transport_movement_person" class="form-select form-select-sm no-select2 inv-tr-mp">
                                        <option value="">-- Select Employee --</option>
                                        <?php foreach ($employeesList as $emp): ?>
                                            <?php
                                                $empName = trim(($emp['first_name'] ?? '') . ' ' . ($emp['last_name'] ?? ''));
                                                if ($empName === '') continue;
                                                $empMeta = array_filter([
                                                    trim((string) ($emp['employee_role'] ?? '')),
                                                    trim((string) ($emp['mobile_number'] ?? '')),
                                                ]);
                                                $empLabel = $empName . (!empty($empMeta) ? ' (' . implode(' - ', $empMeta) . ')' : '');
                                            ?>
                                            <option value="<?= esc($empName) ?>" <?= $trMp === $empName ? 'selected' : '' ?>><?= esc($empLabel) ?></option>
                                        <?php endforeach; ?>
                                        <option value="Others" <?= $mpIsOther ? 'selected' : '' ?>>Others</option>
                                    </select>
                                </div>
                                <div class="col-12 col-sm-6 col-lg-4 inv-tr-mp-other-wrap <?= ($trType !== '' && $mpIsOther) ? '' : 'd-none' ?>">
                                    <label class="form-label small fw-semibold mb-1">Movement Person Name</label>
                                    <input type="text" name="transport_movement_person_other" class="form-control form-control-sm inv-tr-mp-other" placeholder="Enter name manually" value="<?= esc($mpIsOther ? $trMp : '') ?>">
                                </div>
                                <div class="col-12 col-sm-6 col-lg-4 inv-tr-selected <?= $trType !== '' ? '' : 'd-none' ?>">
                                    <label class="form-label small fw-semibold mb-1">Movement Vehicle</label>
                                    <select name="transport_movement_vehicle" class="form-select form-select-sm no-select2 inv-tr-mv">
                                        <option value="">-- Select Vehicle --</option>
                                        <?php foreach ($vehiclesList as $veh): ?>
                                            <?php
                                                $vNum = trim((string) ($veh['vehicle_number'] ?? ''));
                                                if ($vNum === '') continue;
                                                $vName = trim((string) ($veh['vehicle_name'] ?? ''));
                                                $vLabel = $vNum . ($vName !== '' ? ' (' . $vName . ')' : '');
                                            ?>
                                            <option value="<?= esc($vNum) ?>" <?= $trMv === $vNum ? 'selected' : '' ?>><?= esc($vLabel) ?></option>
                                        <?php endforeach; ?>
                                        <option value="Others" <?= $mvIsOther ? 'selected' : '' ?>>Others</option>
                                    </select>
                                </div>
                                <div class="col-12 col-sm-6 col-lg-4 inv-tr-mv-other-wrap <?= ($trType !== '' && $mvIsOther) ? '' : 'd-none' ?>">
                                    <label class="form-label small fw-semibold mb-1">Vehicle Number</label>
                                    <input type="text" name="transport_movement_vehicle_other" class="form-control form-control-sm inv-tr-mv-other" placeholder="Enter vehicle number" value="<?= esc($mvIsOther ? $trMv : '') ?>">
                                </div>
                            </div>

                            <!-- Charges -->
                            <div class="inv-tr-selected <?= $trType !== '' ? '' : 'd-none' ?> mt-3 pt-2 border-top">
                                <div class="small fw-bold text-muted text-uppercase mb-2"><i class="fas fa-rupee-sign me-1"></i> Charges</div>
                                <div class="row g-2 align-items-end">
                                    <div class="col-12 col-sm-6 col-lg-3 inv-tr-only <?= $trType === 'Transport' ? '' : 'd-none' ?>">
                                        <label class="form-label small fw-semibold mb-1">Transport Cost</label>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text">₹</span>
                                            <input type="number" step="0.01" min="0" name="transport_cost" class="form-control text-end inv-tr-cost" value="<?= esc($trCost) ?>">
                                        </div>
                                    </div>
                                    <div class="col-6 col-sm-4 col-lg-3 inv-tr-only <?= $trType === 'Transport' ? '' : 'd-none' ?>">
                                        <label class="form-label small fw-semibold mb-1">GST %</label>
                                        <select name="transport_gst" class="form-select form-select-sm no-select2 inv-tr-gst">
                                            <?php foreach ([0, 5, 12, 18, 28] as $g): ?>
                                                <option value="<?= $g ?>" <?= (float) $trGst == $g ? 'selected' : '' ?>><?= $g ?>%</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-6 col-sm-4 col-lg-3 inv-tr-only <?= $trType === 'Transport' ? '' : 'd-none' ?>">
                                        <label class="form-label small fw-semibold mb-1">Door Delivery</label>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text">₹</span>
                                            <input type="number" step="0.01" min="0" name="transport_door_delivery_charges" class="form-control text-end inv-tr-door" value="<?= esc($trDoorDel) ?>">
                                        </div>
                                    </div>
                                    <div class="col-12 col-sm-4 col-lg-3">
                                        <label class="form-label small fw-semibold mb-1">Movement Cost</label>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text">₹</span>
                                            <input type="number" step="0.01" min="0" name="transport_movement_cost" class="form-control text-end inv-tr-move" value="<?= esc($trMove) ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Waybill Details (Transport only) -->
                            <div class="inv-tr-wb-wrap <?= $trType === 'Transport' ? '' : 'd-none' ?> mt-3 pt-2 border-top">
                                <div class="small fw-bold text-muted text-uppercase mb-2"><i class="fas fa-receipt me-1"></i> Waybill / LR Details</div>
                                <div class="row g-2">
                                    <div class="col-12 col-sm-6">
                                        <label class="form-label small fw-semibold mb-1">Waybill / LR Number <span class="text-danger">*</span></label>
                                        <input type="text" name="waybill_number" class="form-control form-control-sm inv-tr-wb-no" value="<?= esc($wbNumber) ?>" placeholder="Enter Waybill / LR No." <?= $trType === 'Transport' ? 'required' : '' ?>>
                                    </div>
                                    <div class="col-12 col-sm-6">
                                        <label class="form-label small fw-semibold mb-1">Waybill Date <span class="text-danger">*</span></label>
                                        <input type="date" name="waybill_date" class="form-control form-control-sm inv-tr-wb-date" value="<?= esc($wbDate) ?>" <?= $trType === 'Transport' ? 'required' : '' ?>>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold mb-1">Waybill Image / Photo</label>
                                        <div class="input-group input-group-sm">
                                            <input type="file" name="waybill_image" class="form-control inv-tr-wb-img" accept="image/*">
                                            <button type="button" class="btn btn-outline-primary d-md-none inv-tr-wb-cam" title="Take Photo"><i class="fas fa-camera"></i></button>
                                        </div>
                                        <small class="text-muted">Accepted formats: JPG, PNG. Max size: 2MB</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Remarks (Customer Pickup / Company Delivery) -->
                            <div class="inv-tr-remarks-wrap <?= ($trType !== '' && $trType !== 'Transport') ? '' : 'd-none' ?> mt-3 pt-2 border-top">
                                <label class="form-label small fw-semibold mb-1"><i class="fas fa-comment-alt me-1"></i> Remarks</label>
                                <textarea name="transport_remarks" rows="2" class="form-control form-control-sm" placeholder="Enter pickup / delivery remarks..."><?= esc($trRemarks) ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i> Save Transport Details</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
(function() {
    var modalEl = document.getElementById('<?= $modalId ?>');
    if (!modalEl) return;

    function recalcInvTrTotal() {
        var tType = modalEl.querySelector('.inv-tr-type').value;
        var cost = tType === 'Transport' ? (parseFloat(modalEl.querySelector('.inv-tr-cost').value) || 0) : 0;
        var gst = tType === 'Transport' ? (parseFloat(modalEl.querySelector('.inv-tr-gst').value) || 0) : 0;
        var door = tType === 'Transport' ? (parseFloat(modalEl.querySelector('.inv-tr-door').value) || 0) : 0;
        var move = parseFloat(modalEl.querySelector('.inv-tr-move').value) || 0;
        var gstAmt = (gst > 0 && cost > 0) ? (cost * gst / 100) : 0;
        var total = cost + gstAmt + door + move;
        var badge = modalEl.querySelector('.inv-tr-total-badge');
        if (badge) {
            badge.textContent = 'Total: ₹' + total.toFixed(2);
            badge.classList.toggle('d-none', !tType);
        }
    }

    function toggleInvMpOther() {
        var tType = modalEl.querySelector('.inv-tr-type').value;
        var mp = modalEl.querySelector('.inv-tr-mp').value;
        var wrap = modalEl.querySelector('.inv-tr-mp-other-wrap');
        var inp = modalEl.querySelector('.inv-tr-mp-other');
        if (tType && mp === 'Others') {
            wrap.classList.remove('d-none');
        } else {
            wrap.classList.add('d-none');
            if (inp && mp !== 'Others') inp.value = '';
        }
    }

    function toggleInvMvOther() {
        var tType = modalEl.querySelector('.inv-tr-type').value;
        var mv = modalEl.querySelector('.inv-tr-mv').value;
        var wrap = modalEl.querySelector('.inv-tr-mv-other-wrap');
        var inp = modalEl.querySelector('.inv-tr-mv-other');
        if (tType && mv === 'Others') {
            wrap.classList.remove('d-none');
        } else {
            wrap.classList.add('d-none');
            if (inp && mv !== 'Others') inp.value = '';
        }
    }

    function initInvModalSelect2() {
        if (!window.jQuery || !jQuery.fn.select2) return;
        var $m = jQuery(modalEl);
        var opts = [
            { sel: '.inv-tr-name', ph: '-- Select Transport --', show: modalEl.querySelector('.inv-tr-type').value === 'Transport' },
            { sel: '.inv-tr-mp', ph: '-- Select Employee --', show: !!modalEl.querySelector('.inv-tr-type').value },
            { sel: '.inv-tr-mv', ph: '-- Select Vehicle --', show: !!modalEl.querySelector('.inv-tr-type').value }
        ];
        opts.forEach(function(o) {
            var $el = $m.find(o.sel);
            if (o.show && $el.length && !$el.hasClass('select2-hidden-accessible')) {
                $el.select2({ theme: 'bootstrap-5', width: '100%', allowClear: true, placeholder: o.ph, dropdownParent: $m });
            }
        });
    }

    function toggleInvTrFields() {
        var tType = modalEl.querySelector('.inv-tr-type').value;
        modalEl.querySelectorAll('.inv-tr-selected').forEach(function(el) {
            el.classList.toggle('d-none', !tType);
        });
        modalEl.querySelectorAll('.inv-tr-only').forEach(function(el) {
            el.classList.toggle('d-none', tType !== 'Transport');
        });
        var wbWrap = modalEl.querySelector('.inv-tr-wb-wrap');
        var remWrap = modalEl.querySelector('.inv-tr-remarks-wrap');
        var wbNo = modalEl.querySelector('.inv-tr-wb-no');
        var wbDate = modalEl.querySelector('.inv-tr-wb-date');
        if (tType === 'Transport') {
            if (wbWrap) wbWrap.classList.remove('d-none');
            if (remWrap) remWrap.classList.add('d-none');
            if (wbNo) wbNo.required = true;
            if (wbDate) wbDate.required = true;
        } else if (tType) {
            if (wbWrap) wbWrap.classList.add('d-none');
            if (remWrap) remWrap.classList.remove('d-none');
            if (wbNo) wbNo.required = false;
            if (wbDate) wbDate.required = false;
        } else {
            if (wbWrap) wbWrap.classList.add('d-none');
            if (remWrap) remWrap.classList.add('d-none');
            if (wbNo) wbNo.required = false;
            if (wbDate) wbDate.required = false;
        }
        initInvModalSelect2();
        toggleInvMpOther();
        toggleInvMvOther();
        recalcInvTrTotal();
    }

    modalEl.querySelector('.inv-tr-type').addEventListener('change', toggleInvTrFields);
    if (window.jQuery) {
        jQuery(modalEl).on('change', '.inv-tr-mp', toggleInvMpOther);
        jQuery(modalEl).on('change', '.inv-tr-mv', toggleInvMvOther);
    } else {
        modalEl.querySelector('.inv-tr-mp').addEventListener('change', toggleInvMpOther);
        modalEl.querySelector('.inv-tr-mv').addEventListener('change', toggleInvMvOther);
    }

    ['.inv-tr-cost', '.inv-tr-gst', '.inv-tr-door', '.inv-tr-move'].forEach(function(sel) {
        var el = modalEl.querySelector(sel);
        if (el) {
            el.addEventListener('input', recalcInvTrTotal);
            el.addEventListener('change', recalcInvTrTotal);
        }
    });

    var camBtn = modalEl.querySelector('.inv-tr-wb-cam');
    var wbImg = modalEl.querySelector('.inv-tr-wb-img');
    if (camBtn && wbImg) {
        camBtn.addEventListener('click', function() {
            wbImg.setAttribute('capture', 'environment');
            wbImg.click();
        });
    }

    modalEl.addEventListener('shown.bs.modal', toggleInvTrFields);
    toggleInvTrFields();
})();
</script>
<?php endif; ?>
