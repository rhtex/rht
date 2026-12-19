<?= $this->extend('layouts/master') ?>

<?= $this->section('content') ?>
<?php
    $isEdit = !empty($tracking);
    $selectedType    = old('transport_type', $tracking['transport_type'] ?? '');
    $selectedCourier = old('courier_transport', $tracking['courier_transport'] ?? '');
    $knownNames = array_column($transports ?? [], 'transport_name');
    if ($selectedType === '' && $selectedCourier !== '') {
        foreach ($transports ?? [] as $tr) {
            if (($tr['transport_name'] ?? '') === $selectedCourier && !empty($tr['transport_type'])) {
                $selectedType = (string) $tr['transport_type'];
                break;
            }
        }
    }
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

    <form action="<?= site_url('all_tracking/save-custom') ?>" method="post" enctype="multipart/form-data">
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
                        <h6 class="mb-0 fw-bold"><i class="fas fa-truck text-info me-2"></i><?= $isEdit ? 'Courier / Transport &amp; Tracking' : 'Remarks / Notes' ?></h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12 col-md-4 custom-dispatch-field <?= !$isEdit ? 'd-none' : '' ?>">
                                <label class="form-label fw-semibold small">Transport Type</label>
                                <select name="transport_type" id="customTransportType" class="form-select">
                                    <option value="">-- All Types --</option>
                                    <option value="Parcel Service" <?= $selectedType === 'Parcel Service' ? 'selected' : '' ?>>Parcel Service</option>
                                    <option value="Courier Service" <?= $selectedType === 'Courier Service' ? 'selected' : '' ?>>Courier Service</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-4 custom-dispatch-field <?= !$isEdit ? 'd-none' : '' ?>">
                                <label class="form-label fw-semibold small">Courier / Transport Name</label>
                                <select name="courier_transport" id="customCourierSelect" class="form-select select2">
                                    <option value="">-- Select Transport / Courier --</option>
                                    <?php foreach ($transports ?? [] as $tr): ?>
                                        <?php
                                            $tName   = (string) ($tr['transport_name'] ?? '');
                                            $tBranch = trim((string) ($tr['branch'] ?? ''));
                                            if (strcasecmp($tBranch, 'Main Branch') === 0) {
                                                $tBranch = '';
                                            }
                                            $tType  = trim((string) ($tr['transport_type'] ?? ''));
                                            $tLabel = $tName
                                                . ($tBranch !== '' ? ' (' . $tBranch . ')' : '')
                                                . ($tType !== '' ? ' - ' . $tType : '');
                                        ?>
                                        <option value="<?= esc($tName) ?>" data-type="<?= esc($tType) ?>" <?= $selectedCourier === $tName ? 'selected' : '' ?>>
                                            <?= esc($tLabel) ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <?php if ($selectedCourier !== '' && !in_array($selectedCourier, $knownNames, true)): ?>
                                        <option value="<?= esc($selectedCourier) ?>" selected><?= esc($selectedCourier) ?></option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="col-12 col-md-4 custom-dispatch-field <?= !$isEdit ? 'd-none' : '' ?>">
                                <label class="form-label fw-semibold small">
                                    Tracking / AWB / LR # <span class="text-danger d-none" id="lrReqStar">*</span>
                                    <span class="text-muted fw-normal" id="lrOptHint">(Optional while Pending)</span>
                                </label>
                                <?php $customTrackUrl = \App\Models\TransportModel::resolveTrackingUrl($selectedCourier, old('tracking_number', $tracking['tracking_number'] ?? '')); ?>
                                <div class="input-group">
                                    <input type="text" name="tracking_number" id="customTrackingNumber" class="form-control font-monospace" placeholder="Enter tracking / LR number" value="<?= esc(old('tracking_number', $tracking['tracking_number'] ?? '')) ?>">
                                    <?php if ($customTrackUrl): ?>
                                        <a href="<?= esc($customTrackUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary" title="Open Tracking Link">
                                            <i class="fas fa-external-link-alt"></i> Track
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-12 custom-dispatch-field <?= !$isEdit ? 'd-none' : '' ?>">
                                <label class="form-label fw-semibold small"><i class="fas fa-image text-primary me-1"></i> Waybill / LR Image</label>
                                <div class="input-group">
                                    <input type="file" name="waybill_image" id="customFormWaybillImage" class="form-control" accept="image/*">
                                    <button type="button" id="customFormCameraBtn" class="btn btn-outline-primary d-xl-none" title="Take Photo">
                                        <i class="fas fa-camera me-1"></i> Camera
                                    </button>
                                </div>
                                <input type="file" id="customFormCameraInput" class="d-none" accept="image/*" capture="environment">
                                <?php $existingWbImg = $tracking['waybill_image'] ?? ''; ?>
                                <div id="customFormWaybillPreview" class="mt-2 <?= empty($existingWbImg) ? 'd-none' : '' ?>">
                                    <img src="<?= !empty($existingWbImg) ? base_url('uploads/custom_trackings/' . rawurlencode($existingWbImg)) : '' ?>" alt="Waybill Image" class="img-thumbnail" style="max-height: 140px;">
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
                    <?php if ($isEdit): ?>
                        <div class="card-header bg-white py-3">
                            <h6 class="mb-0 fw-bold"><i class="fas fa-calendar-check text-success me-2"></i>Status &amp; Timeline</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Delivery Status</label>
                                <?php
                                    $dbStatus = (string) ($tracking['status'] ?? 'Pending');
                                    $curStatus = old('status', $dbStatus);
                                    $statusChoices = ($dbStatus === 'Pending')
                                        ? ['Pending', 'Dispatched', 'Cancelled']
                                        : ['Dispatched', 'In Transit', 'Out for Delivery', 'Delivered', 'Returned', 'Cancelled'];
                                ?>
                                <select name="status" id="customStatusSelect" class="form-select">
                                    <?php foreach ($statusChoices as $st): ?>
                                        <option value="<?= esc($st) ?>" <?= $curStatus === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold small">
                                    Dispatch Date <span class="text-danger d-none" id="dispReqStar">*</span>
                                </label>
                                <input type="date" name="dispatch_date" id="customDispatchDate" class="form-control" value="<?= esc(old('dispatch_date', $tracking['dispatch_date'] ?? '')) ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Expected Delivery Date</label>
                                <input type="date" name="expected_date" class="form-control" value="<?= esc(old('expected_date', $tracking['expected_date'] ?? '')) ?>">
                            </div>
                            <div class="mb-0">
                                <label class="form-label fw-semibold small">Delivered Date</label>
                                <div class="input-group">
                                    <input type="date" name="delivered_date" id="customDeliveredDate" class="form-control" value="<?= esc(old('delivered_date', $tracking['delivered_date'] ?? '')) ?>">
                                    <button type="button" class="btn btn-outline-danger" id="clearDeliveredDateBtn" title="Remove Delivered Date">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                <div class="form-text small text-muted">Click <i class="fas fa-times text-danger"></i> to clear if selected by mistake.</div>
                            </div>
                        </div>
                    <?php else: ?>
                        <input type="hidden" name="status" value="Pending">
                        <div class="card-header bg-white py-3">
                            <h6 class="mb-0 fw-bold"><i class="fas fa-save text-primary me-2"></i>Save Tracking</h6>
                        </div>
                        <div class="card-body small text-muted">
                            Created as <span class="badge bg-warning text-dark">Pending</span>. Dispatch, waybill, and timeline details can be added when updating status.
                        </div>
                    <?php endif; ?>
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
<script>
document.addEventListener('DOMContentLoaded', function() {
    var typeSel = document.getElementById('customTransportType');
    var courierSel = document.getElementById('customCourierSelect');
    if (typeSel && courierSel) {
        var allOptions = Array.from(courierSel.querySelectorAll('option')).map(function(opt) {
            return {
                value: opt.value,
                text: opt.textContent,
                type: opt.getAttribute('data-type') || '',
                selected: opt.selected
            };
        });

        function filterCouriersByType() {
            var chosenType = typeSel.value;
            var curVal = courierSel.value;
            courierSel.innerHTML = '';
            allOptions.forEach(function(o) {
                if (o.value === '' || !chosenType || !o.type || o.type === chosenType) {
                    var opt = document.createElement('option');
                    opt.value = o.value;
                    opt.textContent = o.text;
                    if (o.type) opt.setAttribute('data-type', o.type);
                    if (o.value === curVal) opt.selected = true;
                    courierSel.appendChild(opt);
                }
            });
            if (window.jQuery && jQuery(courierSel).hasClass('select2-hidden-accessible')) {
                jQuery(courierSel).trigger('change.select2');
            }
        }

        typeSel.addEventListener('change', filterCouriersByType);
        if (typeSel.value) {
            filterCouriersByType();
        }
    }

    var clearBtn = document.getElementById('clearDeliveredDateBtn');
    var delInput = document.getElementById('customDeliveredDate');
    if (clearBtn && delInput) {
        clearBtn.addEventListener('click', function() {
            if (delInput._flatpickr) {
                delInput._flatpickr.clear();
            }
            delInput.value = '';
        });
    }

    var stSelect = document.getElementById('customStatusSelect');
    var lrInput  = document.getElementById('customTrackingNumber');
    var dispInp  = document.getElementById('customDispatchDate');
    var lrStar   = document.getElementById('lrReqStar');
    var dispStar = document.getElementById('dispReqStar');
    var lrHint   = document.getElementById('lrOptHint');

    function syncStatusRequirements() {
        if (!stSelect) return;
        var st = stSelect.value;
        var needDispatch = (st !== 'Pending' && st !== 'Cancelled');
        if (lrInput) lrInput.required = needDispatch;
        if (dispInp) {
            dispInp.required = needDispatch;
            if (needDispatch && !dispInp.value) {
                dispInp.value = '<?= date('Y-m-d') ?>';
            }
        }
        if (lrStar) lrStar.classList.toggle('d-none', !needDispatch);
        if (dispStar) dispStar.classList.toggle('d-none', !needDispatch);
        if (lrHint) lrHint.classList.toggle('d-none', needDispatch);
        <?php if (!$isEdit): ?>
        document.querySelectorAll('.custom-dispatch-field').forEach(function(el) {
            el.classList.toggle('d-none', st === 'Pending');
        });
        <?php endif; ?>
    }

    if (stSelect) {
        stSelect.addEventListener('change', syncStatusRequirements);
        syncStatusRequirements();
    }

    var fWbInp  = document.getElementById('customFormWaybillImage');
    var fWbPrev = document.getElementById('customFormWaybillPreview');
    var fCamBtn = document.getElementById('customFormCameraBtn');
    var fCamInp = document.getElementById('customFormCameraInput');
    function previewFormWb(file) {
        if (!file || !fWbPrev) return;
        var r = new FileReader();
        r.onload = function(ev) {
            fWbPrev.querySelector('img').src = ev.target.result;
            fWbPrev.classList.remove('d-none');
        };
        r.readAsDataURL(file);
    }
    if (fWbInp) {
        fWbInp.addEventListener('change', function() {
            if (this.files && this.files[0]) previewFormWb(this.files[0]);
        });
    }
    if (fCamBtn && fCamInp) {
        fCamBtn.addEventListener('click', function() { fCamInp.value = ''; fCamInp.click(); });
        fCamInp.addEventListener('change', function() {
            if (!this.files || !this.files.length) return;
            var file = this.files[0];
            try {
                var dt = new DataTransfer();
                dt.items.add(file);
                fWbInp.files = dt.files;
            } catch (e) {}
            previewFormWb(file);
        });
    }
});
</script>
<?= $this->endSection() ?>
