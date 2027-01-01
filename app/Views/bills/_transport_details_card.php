<?php
$billId     = (int) ($bill['id'] ?? 0);
$trType     = trim((string) ($bill['transport_type'] ?? ''));
$trPaidType = trim((string) ($bill['transport_paid_type'] ?? ''));
$trName     = trim((string) ($bill['transport_name'] ?? ''));
$trCost     = (float) ($bill['transport_cost'] ?? 0);
$trGst      = (float) ($bill['transport_gst'] ?? 0);
$trDel      = (float) ($bill['transport_delivery_charges'] ?? 0);
$trUnload   = (float) ($bill['transport_unloading_cost'] ?? 0);
$trDoorDel  = ($trType === 'Transport') ? (float) ($bill['transport_door_delivery_charges'] ?? 0) : 0.0;
$trLr       = trim((string) ($bill['transport_lr_image'] ?? ''));
$trGstAmt   = ($trType === 'Transport' && $trGst > 0 && $trCost > 0) ? round($trCost * $trGst / 100, 2) : 0.0;
$trTotal    = round($trCost + ($trType === 'Transport' ? ($trGstAmt + $trDel) : 0.0) + $trUnload + $trDoorDel, 2);
$hasTransportInfo = ($trType !== '' || $trName !== '' || $trCost > 0 || $trDel > 0 || $trUnload > 0 || $trDoorDel > 0 || $trLr !== '');

$transportsList = $transports ?? [];
if (empty($transportsList)) {
    $db = \Config\Database::connect();
    if ($db->tableExists('transports')) {
        $transportsList = $db->table('transports')
            ->select('id, transport_name, branch, transport_type')
            ->orderBy('transport_name', 'ASC')
            ->get()
            ->getResultArray();
    }
}
$modalId = 'billUpdateTransportModal_' . $billId;
?>
<div class="card card-outline card-info shadow-sm mb-3">
    <div class="card-header py-2 bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h6 class="card-title m-0 fw-bold"><i class="fas fa-truck text-info me-1"></i> Transport &amp; Delivery Details</h6>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <?php if ($trType !== ''): ?>
                <span class="badge bg-info text-dark"><?= esc($trType) ?></span>
            <?php endif; ?>
            <?php if (function_exists('has_permission') ? has_permission('bill.edit') : true): ?>
                <button type="button" class="btn btn-outline-primary btn-xs py-1 px-2" data-bs-toggle="modal" data-bs-target="#<?= $modalId ?>">
                    <i class="fas fa-edit me-1"></i> <?= $hasTransportInfo ? 'Update Transport' : 'Add Transport Details' ?>
                </button>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body py-2 bg-light-subtle">
        <?php if ($hasTransportInfo): ?>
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
        <?php else: ?>
            <div class="text-muted small py-1">
                <i class="fas fa-info-circle me-1"></i> No transport &amp; delivery details recorded yet. Click <strong>Add Transport Details</strong> to update.
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($billId > 0 && ($trType === 'Transport' || $trLr !== '')): ?>
<?= view('common/_copy_upload_card', [
    'title'     => 'Transport LR Image',
    'filePath'  => $trLr,
    'uploadUrl' => site_url('bills/upload-transport-lr/' . $billId),
    'deleteUrl' => site_url('bills/delete-transport-lr/' . $billId),
    'fieldName' => 'transport_lr_image',
    'canEdit'   => function_exists('can') ? can('bill.edit') : (function_exists('has_permission') ? has_permission('bill.edit') : true),
    'emptyText' => 'No transport LR image uploaded.',
]) ?>
<?php endif; ?>

<?php if ($billId > 0 && (function_exists('has_permission') ? has_permission('bill.edit') : true)): ?>
<div class="modal fade bill-transport-modal" id="<?= $modalId ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-fullscreen-sm-down modal-dialog-scrollable">
        <div class="modal-content">
            <form action="<?= site_url('bills/update-transport/' . $billId) ?>" method="post" enctype="multipart/form-data" class="d-flex flex-column h-100" style="min-height: 0; max-height: 100%; overflow: hidden;" onsubmit="var f=this.querySelector('.bill-tr-lr-input'); if(f && f.files && f.files.length){ return confirm('<?= $trLr !== '' ? 'Replace' : 'Upload' ?> this Transport LR Image and save Transport & Delivery Details?'); } return confirm('Save Transport & Delivery Details?');">
                <?= csrf_field() ?>
                <div class="modal-header py-2">
                    <h6 class="modal-title fw-bold mb-0"><i class="fas fa-truck text-primary me-2"></i>Update Transport &amp; Delivery Details (Bill #<?= esc($bill['bill_number'] ?? $billId) ?>)</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-2 p-sm-3">
                    <div class="d-flex justify-content-end mb-2">
                        <span class="badge bg-primary fs-6 bill-tr-total-badge">Total: ₹<?= number_format($trTotal, 2) ?></span>
                    </div>
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-sm-6 col-lg-4">
                            <label class="form-label small fw-semibold mb-1">Transport Type <span class="text-danger">*</span></label>
                            <select name="transport_type" class="form-select form-select-sm no-select2 bill-tr-type" required>
                                <option value="">-- Select Transport Type --</option>
                                <?php foreach (['Transport', 'Self Pickup', 'Vendor Delivery'] as $opt): ?>
                                    <option value="<?= $opt ?>" <?= $trType === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-4">
                            <label class="form-label small fw-semibold mb-1">Paid Type</label>
                            <select name="transport_paid_type" class="form-select form-select-sm no-select2 bill-tr-paid-type">
                                <option value="">-- Select Paid Type --</option>
                                <?php
                                $paidTypeSelected = $trPaidType;
                                if ($paidTypeSelected === 'Topay') {
                                    $paidTypeSelected = 'Topay (Company Paid)';
                                } elseif ($paidTypeSelected === 'Paid') {
                                    $paidTypeSelected = 'Paid (Vendor Paid)';
                                }
                                ?>
                                <?php foreach (['Topay (Company Paid)', 'Paid (Vendor Paid)'] as $pOpt): ?>
                                    <option value="<?= $pOpt ?>" <?= $paidTypeSelected === $pOpt ? 'selected' : '' ?>><?= $pOpt ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-4 bill-tr-only <?= $trType === 'Transport' ? '' : 'd-none' ?>">
                            <label class="form-label small fw-semibold mb-1">Transport Name</label>
                            <select name="transport_name" class="form-select form-select-sm no-select2 bill-tr-name">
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
                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-semibold mb-1">Transport Cost</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">₹</span>
                                <input type="number" step="0.01" min="0" name="transport_cost" class="form-control text-end bill-tr-cost" value="<?= esc($trCost) ?>">
                            </div>
                        </div>
                        <div class="col-6 col-sm-4 col-lg-3 bill-tr-only <?= $trType === 'Transport' ? '' : 'd-none' ?>">
                            <label class="form-label small fw-semibold mb-1">GST (%)</label>
                            <select name="transport_gst" class="form-select form-select-sm no-select2 bill-tr-gst">
                                <?php foreach ([0, 5, 12, 18, 28] as $g): ?>
                                    <option value="<?= $g ?>" <?= (float) $trGst == $g ? 'selected' : '' ?>><?= $g ?>%</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6 col-sm-4 col-lg-3">
                            <label class="form-label small fw-semibold mb-1">Unloading</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">₹</span>
                                <input type="number" step="0.01" min="0" name="transport_unloading_cost" class="form-control text-end bill-tr-unloading" value="<?= esc($trUnload) ?>">
                            </div>
                        </div>
                        <div class="col-6 col-sm-4 col-lg-3 bill-tr-only <?= $trType === 'Transport' ? '' : 'd-none' ?>">
                            <label class="form-label small fw-semibold mb-1">Door Delivery</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">₹</span>
                                <input type="number" step="0.01" min="0" name="transport_door_delivery_charges" class="form-control text-end bill-tr-door-delivery" value="<?= esc($trDoorDel) ?>">
                            </div>
                        </div>
                        <div class="col-12 col-sm-8 col-lg-6 bill-tr-only <?= $trType === 'Transport' ? '' : 'd-none' ?>">
                            <label class="form-label small fw-semibold mb-1">Transport LR Image</label>
                            <div class="d-flex align-items-center gap-2">
                                <input type="file" name="transport_lr_image" class="form-control form-control-sm bill-tr-lr-input" accept="image/*">
                                <button type="button" class="btn btn-outline-secondary btn-sm d-md-none bill-tr-lr-cam" title="Take Photo"><i class="fas fa-camera"></i></button>
                            </div>
                            <div class="mt-2 bill-tr-lr-preview-wrap <?= $trLr !== '' ? '' : 'd-none' ?>">
                                <div class="d-flex align-items-start gap-2 border rounded p-2 bg-light">
                                    <img src="<?= $trLr !== '' ? base_url(ltrim($trLr, '/')) : '' ?>" alt="LR Preview" class="img-thumbnail bill-tr-lr-preview" style="max-height: 95px;">
                                    <div class="small flex-grow-1">
                                        <div class="fw-semibold text-success bill-tr-lr-status d-none"><i class="fas fa-check-circle me-1"></i>Image ready — confirm on Save</div>
                                        <div class="text-muted bill-tr-lr-filename small"></div>
                                        <button type="button" class="btn btn-xs btn-outline-danger mt-1 bill-tr-lr-clear d-none">
                                            <i class="fas fa-times me-1"></i> Clear / Retake
                                        </button>
                                    </div>
                                </div>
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
(function () {
    var modal = document.getElementById('<?= $modalId ?>');
    if (!modal || modal.dataset.lrConfirmBound === '1') return;
    modal.dataset.lrConfirmBound = '1';
    var inp = modal.querySelector('.bill-tr-lr-input');
    var wrap = modal.querySelector('.bill-tr-lr-preview-wrap');
    var img = modal.querySelector('.bill-tr-lr-preview');
    var statusEl = modal.querySelector('.bill-tr-lr-status');
    var nameEl = modal.querySelector('.bill-tr-lr-filename');
    var clearBtn = modal.querySelector('.bill-tr-lr-clear');
    var existingSrc = <?= json_encode($trLr !== '' ? base_url(ltrim($trLr, '/')) : '') ?>;

    if (inp) {
        inp.addEventListener('change', function () {
            var file = this.files && this.files[0];
            if (!file) return;
            if (img) img.src = URL.createObjectURL(file);
            if (wrap) wrap.classList.remove('d-none');
            if (statusEl) statusEl.classList.remove('d-none');
            if (nameEl) nameEl.textContent = file.name || 'Captured photo';
            if (clearBtn) clearBtn.classList.remove('d-none');
        });
    }
    if (clearBtn && inp) {
        clearBtn.addEventListener('click', function () {
            inp.value = '';
            if (statusEl) statusEl.classList.add('d-none');
            if (nameEl) nameEl.textContent = '';
            clearBtn.classList.add('d-none');
            if (existingSrc && img) {
                img.src = existingSrc;
            } else if (wrap) {
                wrap.classList.add('d-none');
                if (img) img.src = '';
            }
        });
    }
})();
</script>
<?php endif; ?>
