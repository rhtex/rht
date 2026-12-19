<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
    $st = (string) ($tracking['status'] ?? 'Pending');
    $sLower = strtolower($st);
    $stBadge = (str_contains($sLower, 'deliver') || str_contains($sLower, 'receiv'))
        ? 'success'
        : (str_contains($sLower, 'cancel')
            ? 'danger'
            : (str_contains($sLower, 'return')
                ? 'secondary'
                : ((str_contains($sLower, 'transit') || str_contains($sLower, 'dispatch') || str_contains($sLower, 'book')) ? 'info text-dark' : 'warning text-dark')));
    $isPending = ($st === 'Pending');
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
            <button type="button" class="btn btn-warning btn-sm text-dark fw-semibold" data-bs-toggle="modal" data-bs-target="#viewUpdateStatusModal">
                <i class="fas fa-sync-alt me-1"></i> Update Status
            </button>
            <a href="<?= site_url('all_tracking/print-label/custom/' . (int) $tracking['id']) ?>" target="_blank" class="btn btn-outline-dark btn-sm">
                <i class="fas fa-print me-1"></i> Print Label
            </a>
            <a href="<?= site_url('all_tracking/edit-custom/' . (int) $tracking['id']) ?>" class="btn btn-primary btn-sm">
                <i class="fas fa-edit me-1"></i> Edit
            </a>
            <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteCustomViewModal">
                <i class="fas fa-trash me-1"></i> Delete
            </button>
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
                                    <span class="d-inline-flex align-items-center gap-2 flex-wrap">
                                        <?php if (!empty($track_url)): ?>
                                            <a href="<?= esc($track_url) ?>" target="_blank" rel="noopener noreferrer" class="fw-bold font-monospace text-decoration-none">
                                                <?= esc($tracking['tracking_number']) ?> <i class="fas fa-external-link-alt fa-xs ms-1"></i>
                                            </a>
                                        <?php else: ?>
                                            <span class="fw-bold font-monospace"><?= esc($tracking['tracking_number']) ?></span>
                                        <?php endif; ?>
                                        <button type="button" id="copyLrBtn" class="btn btn-sm btn-outline-secondary py-0 px-2" data-copy="<?= esc($tracking['tracking_number']) ?>" title="Copy LR / Tracking #">
                                            <i class="far fa-copy me-1"></i><span>Copy</span>
                                        </button>
                                    </span>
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

<!-- Update Status Modal -->
<div class="modal fade" id="viewUpdateStatusModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="<?= site_url('all_tracking/update-custom-status/' . (int) $tracking['id']) ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="modal-header bg-light py-2">
                    <h6 class="modal-title fw-bold mb-0">
                        <i class="fas fa-sync-alt text-warning me-2"></i> Update Tracking Status
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Delivery Status</label>
                        <?php
                            $modalStatuses = $isPending
                                ? ['Dispatched', 'Cancelled']
                                : ['Dispatched', 'In Transit', 'Out for Delivery', 'Delivered', 'Returned', 'Cancelled'];
                        ?>
                        <select name="status" id="vStatusSelect" class="form-select">
                            <?php foreach ($modalStatuses as $ms): ?>
                                <option value="<?= esc($ms) ?>" <?= ($isPending && $ms === 'Dispatched') || (!$isPending && $ms === $st) ? 'selected' : '' ?>><?= esc($ms) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if ($isPending): ?>
                        <div id="vDispatchFieldsWrap" class="border rounded p-2 mb-3 bg-light">
                            <div class="small fw-bold text-primary mb-2"><i class="fas fa-truck me-1"></i> Dispatch &amp; Waybill Details</div>
                            <div class="row g-2">
                                <div class="col-12 col-sm-6">
                                    <label class="form-label fw-semibold small mb-1">Transport Type</label>
                                    <select name="transport_type" id="vStatusTransportType" class="form-select form-select-sm">
                                        <option value="">-- Select Type --</option>
                                        <option value="Parcel Service" <?= ($tracking['transport_type'] ?? '') === 'Parcel Service' ? 'selected' : '' ?>>Parcel Service</option>
                                        <option value="Courier Service" <?= ($tracking['transport_type'] ?? '') === 'Courier Service' ? 'selected' : '' ?>>Courier Service</option>
                                    </select>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label class="form-label fw-semibold small mb-1">Courier / Transport</label>
                                    <select name="courier_transport" id="vStatusCourier" class="form-select form-select-sm">
                                        <option value="">-- Select --</option>
                                        <?php foreach ($transports ?? [] as $tr): ?>
                                            <?php
                                                $tName   = (string) ($tr['transport_name'] ?? '');
                                                $tBranch = trim((string) ($tr['branch'] ?? ''));
                                                if (strcasecmp($tBranch, 'Main Branch') === 0) {
                                                    $tBranch = '';
                                                }
                                                $tType  = trim((string) ($tr['transport_type'] ?? ''));
                                                $tLabel = $tName . ($tBranch !== '' ? ' (' . $tBranch . ')' : '');
                                            ?>
                                            <option value="<?= esc($tName) ?>" data-type="<?= esc($tType) ?>" <?= ($tracking['courier_transport'] ?? '') === $tName ? 'selected' : '' ?>><?= esc($tLabel) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-semibold small mb-1">Waybill / LR / Tracking # <span class="text-danger">*</span></label>
                                    <input type="text" name="tracking_number" id="vStatusWaybill" class="form-control form-control-sm font-monospace" value="<?= esc($tracking['tracking_number'] ?? '') ?>" placeholder="Enter Waybill / LR / AWB number" required>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label class="form-label fw-semibold small mb-1">Dispatch Date <span class="text-danger">*</span></label>
                                    <input type="date" name="dispatch_date" id="vStatusDispatchDate" class="form-control form-control-sm" value="<?= esc($tracking['dispatch_date'] ?: date('Y-m-d')) ?>" required>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label class="form-label fw-semibold small mb-1">Expected Date</label>
                                    <input type="date" name="expected_date" class="form-control form-control-sm" value="<?= esc($tracking['expected_date'] ?? '') ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-semibold small mb-1"><i class="fas fa-image text-primary me-1"></i> Waybill / LR Image</label>
                                    <div class="input-group input-group-sm">
                                        <input type="file" name="waybill_image" id="vStatusWaybillImage" class="form-control" accept="image/*">
                                        <button type="button" id="vStatusCameraBtn" class="btn btn-outline-primary d-xl-none" title="Take Photo">
                                            <i class="fas fa-camera me-1"></i> Camera
                                        </button>
                                    </div>
                                    <input type="file" id="vStatusCameraInput" class="d-none" accept="image/*" capture="environment">
                                    <div id="vStatusWaybillPreview" class="mt-2 d-none text-center">
                                        <img src="" alt="Waybill Preview" class="img-thumbnail" style="max-height: 110px;">
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Delivered / Received Date</label>
                        <div class="input-group input-group-sm">
                            <input type="date" name="delivered_date" id="vStatusDeliveredDate" class="form-control" value="<?= esc($tracking['delivered_date'] ?? '') ?>">
                            <button type="button" class="btn btn-outline-danger" id="vStatusClearDateBtn" title="Clear Delivered Date">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold small">Remarks / Notes</label>
                        <textarea name="notes" rows="2" class="form-control form-control-sm" placeholder="Optional status remarks..."><?= esc($tracking['notes'] ?? '') ?></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-semibold">
                        <i class="fas fa-save me-1"></i> Save Status
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteCustomViewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <form action="<?= site_url('all_tracking/delete-custom/' . (int) $tracking['id']) ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-header bg-danger text-white py-2">
                    <h6 class="modal-title fw-bold mb-0"><i class="fas fa-trash-alt me-2"></i> Delete Tracking</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body small">
                    Are you sure you want to delete <strong><?= esc($tracking['tracking_title']) ?></strong>? This action cannot be undone.
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-danger fw-semibold">Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var vStSel   = document.getElementById('vStatusSelect');
    var vDispWrap = document.getElementById('vDispatchFieldsWrap');
    var vWbInp   = document.getElementById('vStatusWaybill');
    var vDdInp   = document.getElementById('vStatusDispatchDate');
    var vDelInp  = document.getElementById('vStatusDeliveredDate');
    var vClrBtn  = document.getElementById('vStatusClearDateBtn');

    function syncViewDispatchFields() {
        if (!vStSel || !vDispWrap) return;
        var show = (vStSel.value === 'Dispatched');
        vDispWrap.classList.toggle('d-none', !show);
        if (vWbInp) vWbInp.required = show;
        if (vDdInp) vDdInp.required = show;
    }
    if (vStSel) {
        vStSel.addEventListener('change', function() {
            if (this.value === 'Delivered' && vDelInp && !vDelInp.value) {
                vDelInp.value = new Date().toISOString().slice(0, 10);
            }
            syncViewDispatchFields();
        });
        syncViewDispatchFields();
    }
    if (vClrBtn && vDelInp) {
        vClrBtn.addEventListener('click', function() { vDelInp.value = ''; });
    }

    var vTypeSel = document.getElementById('vStatusTransportType');
    var vCourSel = document.getElementById('vStatusCourier');
    if (vTypeSel && vCourSel) {
        var vOpts = Array.from(vCourSel.options).map(function(o) {
            return { value: o.value, text: o.textContent, type: o.getAttribute('data-type') || '' };
        });
        function filterViewCouriers() {
            var chosen = vTypeSel.value;
            var cur = vCourSel.value;
            vCourSel.innerHTML = '';
            vOpts.forEach(function(o) {
                if (o.value === '' || !chosen || !o.type || o.type === chosen) {
                    var opt = document.createElement('option');
                    opt.value = o.value;
                    opt.textContent = o.text;
                    if (o.type) opt.setAttribute('data-type', o.type);
                    if (o.value === cur) opt.selected = true;
                    vCourSel.appendChild(opt);
                }
            });
        }
        vTypeSel.addEventListener('change', filterViewCouriers);
        if (vTypeSel.value) filterViewCouriers();
    }

    var imgInp = document.getElementById('vStatusWaybillImage');
    var imgPrev = document.getElementById('vStatusWaybillPreview');
    var camBtn = document.getElementById('vStatusCameraBtn');
    var camInp = document.getElementById('vStatusCameraInput');
    function prevViewImg(file) {
        if (!file || !imgPrev) return;
        var r = new FileReader();
        r.onload = function(ev) {
            imgPrev.querySelector('img').src = ev.target.result;
            imgPrev.classList.remove('d-none');
        };
        r.readAsDataURL(file);
    }
    if (imgInp) {
        imgInp.addEventListener('change', function() {
            if (this.files && this.files[0]) prevViewImg(this.files[0]);
        });
    }
    if (camBtn && camInp) {
        camBtn.addEventListener('click', function() { camInp.value = ''; camInp.click(); });
        camInp.addEventListener('change', function() {
            if (!this.files || !this.files.length) return;
            var file = this.files[0];
            try {
                var dt = new DataTransfer();
                dt.items.add(file);
                imgInp.files = dt.files;
            } catch (e) {}
            prevViewImg(file);
        });
    }

    var copyLrBtn = document.getElementById('copyLrBtn');
    if (copyLrBtn) {
        copyLrBtn.addEventListener('click', function() {
            var val = this.getAttribute('data-copy') || '';
            if (!val) return;
            var btn = this;
            function showCopied() {
                var icon = btn.querySelector('i');
                var lbl  = btn.querySelector('span');
                if (icon) icon.className = 'fas fa-check text-success me-1';
                if (lbl) lbl.textContent = 'Copied';
                btn.classList.remove('btn-outline-secondary');
                btn.classList.add('btn-outline-success');
                setTimeout(function() {
                    if (icon) icon.className = 'far fa-copy me-1';
                    if (lbl) lbl.textContent = 'Copy';
                    btn.classList.remove('btn-outline-success');
                    btn.classList.add('btn-outline-secondary');
                }, 1500);
            }
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(val).then(showCopied).catch(function() {
                    var ta = document.createElement('textarea');
                    ta.value = val;
                    ta.style.position = 'fixed';
                    ta.style.opacity = '0';
                    document.body.appendChild(ta);
                    ta.select();
                    try { document.execCommand('copy'); showCopied(); } catch (e) {}
                    document.body.removeChild(ta);
                });
            } else {
                var ta = document.createElement('textarea');
                ta.value = val;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand('copy'); showCopied(); } catch (e) {}
                document.body.removeChild(ta);
            }
        });
    }
});
</script>
<?= $this->endSection() ?>
