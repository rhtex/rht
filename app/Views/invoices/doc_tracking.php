<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?>Invoice Document Tracking<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-fluid">
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0 text-dark">Sales Tracking</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-end">
                <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= base_url('invoices') ?>">Invoices</a></li>
                <li class="breadcrumb-item active">Tracking</li>
            </ol>
        </div>
    </div>

    <ul class="nav nav-tabs mb-3">
        <li class="nav-item">
            <a class="nav-link fw-semibold" href="<?= site_url('invoices/tracking') ?>">
                <i class="fas fa-truck-loading text-info me-1"></i> <?= lang('App.invoice_tracking') ?>
                <span class="ms-1 d-inline-flex align-items-center justify-content-center" style="min-width: 22px; height: 22px; padding: 0 6px; border-radius: 999px; background-color: #dc2626; color: #ffffff; font-size: 0.72rem; font-weight: 700; line-height: 1;">
                    <?= (int) ($tab_counts['parcel_pending'] ?? 0) ?>
                </span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link active fw-semibold" href="<?= site_url('invoices/doc-tracking') ?>">
                <i class="fas fa-file-contract text-warning me-1"></i> <?= lang('App.invoice_doc_tracking') ?>
                <span class="ms-1 d-inline-flex align-items-center justify-content-center" style="min-width: 22px; height: 22px; padding: 0 6px; border-radius: 999px; background-color: #dc2626; color: #ffffff; font-size: 0.72rem; font-weight: 700; line-height: 1;">
                    <?= (int) ($tab_counts['doc_pending'] ?? 0) ?>
                </span>
            </a>
        </li>
    </ul>

    <!-- Filters -->
    <?php $hasActiveFilters = !empty($filters['customer_id']) || (!empty($filters['doc_status']) && $filters['doc_status'] !== 'pending_active') || !empty($filters['search']); ?>
    <div class="card card-outline card-info mb-4">
        <div class="card-header d-flex justify-content-between align-items-center" style="cursor: pointer;" data-bs-toggle="collapse" data-bs-target="#docTrackingFilterCollapse" aria-expanded="<?= $hasActiveFilters ? 'true' : 'false' ?>">
            <h3 class="card-title mb-0"><i class="fas fa-filter me-2"></i>Filters</h3>
            <div class="card-tools ms-auto">
                <button type="button" class="btn btn-tool" aria-label="Toggle Filters">
                    <i class="fas <?= $hasActiveFilters ? 'fa-minus' : 'fa-plus' ?> filter-toggle-icon"></i>
                </button>
            </div>
        </div>
        <div id="docTrackingFilterCollapse" class="collapse <?= $hasActiveFilters ? 'show' : '' ?>">
        <div class="card-body">
            <form action="" method="get" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Customer</label>
                    <select name="customer_id" class="form-select select2">
                        <option value="">All Customers</option>
                        <?php foreach($customers as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= (strval($filters['customer_id']) === strval($c['id'])) ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Document Status</label>
                    <select name="doc_status" class="form-select">
                        <option value="pending_active" <?= ($filters['doc_status'] == 'pending_active') ? 'selected' : '' ?>>Pending, Dispatched & Returned</option>
                        <option value="all" <?= ($filters['doc_status'] == 'all') ? 'selected' : '' ?>>All Statuses</option>
                        <option value="Pending" <?= ($filters['doc_status'] == 'Pending') ? 'selected' : '' ?>>Pending</option>
                        <option value="Dispatched" <?= ($filters['doc_status'] == 'Dispatched') ? 'selected' : '' ?>>Dispatched</option>
                        <option value="Delivered" <?= ($filters['doc_status'] == 'Delivered') ? 'selected' : '' ?>>Delivered</option>
                        <option value="Returned" <?= ($filters['doc_status'] == 'Returned') ? 'selected' : '' ?>>Returned</option>
                        <option value="Not Needed" <?= ($filters['doc_status'] == 'Not Needed') ? 'selected' : '' ?>>Not Needed</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Search Invoice #</label>
                    <input type="text" name="search" class="form-control" value="<?= esc($filters['search']) ?>" placeholder="Search...">
                </div>
                <div class="col-md-3 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                    <a href="<?= site_url('invoices/doc-tracking') ?>" class="btn btn-secondary w-100">Reset</a>
                </div>
            </form>
        </div>
        </div>
    </div>

    <div class="card card-outline card-primary">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title">Document Deliveries (Total: <?= $total_count ?>)</h3>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0 lu-keep-actions">
                    <thead class="table-light">
                        <tr>
                            <th>Invoice #</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Courier Details</th>
                            <th>Doc Status</th>
                            <th width="200">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="doc-tracking-tbody">
                        <?php if (empty($invoices)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4">
                                    <div class="text-muted">
                                        <i class="fas fa-file-check fa-3x mb-3 text-success"></i>
                                        <p class="mb-0">No document deliveries found!</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?= view('invoices/doc_tracking_rows', ['invoices' => $invoices]) ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php if ($has_more): ?>
        <div class="card-footer text-center">
            <button id="load-more-btn" class="btn btn-outline-primary" data-offset="<?= $offset + $limit ?>">
                View More <i class="fas fa-chevron-down ms-2"></i>
            </button>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Doc Details Update Modal -->
<div class="modal fade" id="updateDocDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-fullscreen-sm-down modal-dialog-scrollable">
        <div class="modal-content">
            <form id="updateDocDetailsForm" action="" method="post" enctype="multipart/form-data" class="d-flex flex-column h-100" style="min-height: 0; max-height: 100%; overflow: hidden;">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-paper-plane text-primary me-2"></i>Doc Dispatch Details: <span id="docInvoiceNumber"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-2 p-sm-3">
                    <div class="card border shadow-none mb-3">
                        <div class="card-header py-2 bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <span class="fw-bold small text-uppercase"><i class="fas fa-shipping-fast text-primary me-1"></i> Courier &amp; Movement Details</span>
                        </div>
                        <div class="card-body p-2 p-sm-3">
                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-sm-6 col-lg-4">
                                    <label class="form-label small fw-semibold mb-1">Courier Name <span class="text-danger">*</span></label>
                                    <select name="doc_courier_name" id="modalDocCourierName" class="form-select form-select-sm no-select2" required>
                                        <option value="">-- Select Courier --</option>
                                        <?php foreach (($couriers ?? []) as $courier): ?>
                                            <option value="<?= esc($courier['transport_name']) ?>"><?= esc($courier['transport_name']) ?><?= !empty($courier['branch']) ? ' (' . esc($courier['branch']) . ')' : '' ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-sm-6 col-lg-4">
                                    <label class="form-label small fw-semibold mb-1">Tracking Number <span class="text-danger">*</span></label>
                                    <input type="text" name="doc_tracking_number" id="modalDocTrackingNumber" class="form-control form-control-sm" placeholder="Enter tracking number" required>
                                </div>
                                <div class="col-12 col-sm-6 col-lg-4">
                                    <label class="form-label small fw-semibold mb-1">Dispatch Date <span class="text-danger">*</span></label>
                                    <input type="date" name="doc_dispatched_date" id="modalDocDispatchedDate" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                                </div>
                                <div class="col-12 col-sm-6 col-lg-6">
                                    <label class="form-label small fw-semibold mb-1">Movement Person</label>
                                    <select name="doc_movement_person" id="modalDocMovementPerson" class="form-select form-select-sm no-select2">
                                        <option value="">-- Select Employee --</option>
                                        <?php foreach ($employees ?? [] as $emp): ?>
                                            <?php
                                                $empName = trim(($emp['first_name'] ?? '') . ' ' . ($emp['last_name'] ?? ''));
                                                if ($empName === '') continue;
                                                $empMeta = array_filter([
                                                    trim((string) ($emp['employee_role'] ?? '')),
                                                    trim((string) ($emp['mobile_number'] ?? '')),
                                                ]);
                                                $empLabel = $empName . (!empty($empMeta) ? ' (' . implode(' - ', $empMeta) . ')' : '');
                                            ?>
                                            <option value="<?= esc($empName) ?>"><?= esc($empLabel) ?></option>
                                        <?php endforeach; ?>
                                        <option value="Others">Others</option>
                                    </select>
                                </div>
                                <div class="col-12 col-sm-6 col-lg-6 d-none" id="modalDocMovementPersonOtherWrap">
                                    <label class="form-label small fw-semibold mb-1">Movement Person Name</label>
                                    <input type="text" name="doc_movement_person_other" id="modalDocMovementPersonOther" class="form-control form-control-sm" placeholder="Enter name manually">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border shadow-none mb-3">
                        <div class="card-header py-2 bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <span class="fw-bold small text-uppercase"><i class="fas fa-rupee-sign text-primary me-1"></i> Courier Cost</span>
                        </div>
                        <div class="card-body p-2 p-sm-3">
                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-sm-5">
                                    <label class="form-label small fw-semibold mb-1">Cost</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">₹</span>
                                        <input type="number" step="0.01" min="0" name="doc_cost" id="modalDocCost" class="form-control text-end" value="0">
                                    </div>
                                </div>
                                <div class="col-6 col-sm-3">
                                    <label class="form-label small fw-semibold mb-1">GST (%)</label>
                                    <select name="doc_gst" id="modalDocGst" class="form-select form-select-sm no-select2">
                                        <?php foreach ([0, 5, 12, 18, 28] as $g): ?>
                                            <option value="<?= $g ?>"><?= $g ?>%</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-6 col-sm-4">
                                    <label class="form-label small fw-semibold mb-1">Total Cost</label>
                                    <input type="text" id="modalDocTotalDisplay" class="form-control form-control-sm text-end fw-bold bg-light text-primary" readonly value="₹0.00">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-1">
                        <label class="form-label small fw-semibold mb-1">LR / Document Image</label>
                        <div class="input-group input-group-sm">
                            <input type="file" name="doc_image" id="modalDocImage" class="form-control" accept="image/*" data-skip-global-img-confirm="1">
                            <button type="button" class="btn btn-outline-primary" id="btnDocCamera" title="Take Photo with Camera">
                                <i class="fas fa-camera me-1"></i> Camera
                            </button>
                        </div>
                        <input type="file" id="modalDocCameraInput" accept="image/*" capture="environment" class="d-none" data-skip-global-img-confirm="1">
                        <small class="text-muted d-block" id="docImageHelp">Accepted formats: JPG, PNG. Max size: 4MB</small>
                        <div id="docCapturedThumbWrap" class="mt-2 d-none">
                            <img id="docCapturedThumbImg" src="" alt="LR Preview" class="img-thumbnail" style="max-height: 75px;">
                        </div>
                        <div id="docExistingImageWrap" class="mt-2" style="display: none;">
                            <a id="docExistingImageLink" href="#" target="_blank" class="small text-decoration-none">
                                <i class="fas fa-image me-1"></i> View Uploaded LR Image
                            </a>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Update Details</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Doc Tracking LR / Document Image Preview & Confirm Modal -->
<div class="modal" id="docLrConfirmModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" style="z-index: 1090;">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content bg-dark text-white border-0">
            <div class="modal-header py-2 border-secondary">
                <h6 class="modal-title fw-bold mb-0"><i class="fas fa-image text-success me-2"></i>Confirm LR / Document Image</h6>
                <button type="button" class="btn-close btn-close-white doc-lr-confirm-cancel" aria-label="Close"></button>
            </div>
            <div class="modal-body p-2 text-center d-flex flex-column justify-content-center align-items-center">
                <img src="" alt="LR / Document Preview" class="img-fluid rounded" id="docLrConfirmImg" style="max-height: 65vh; object-fit: contain;">
                <div class="text-white-50 small mt-2">Review the image and tap <strong>Confirm</strong> to attach it, or <strong>Retake</strong> to open the camera again.</div>
            </div>
            <div class="modal-footer py-2 border-secondary justify-content-between">
                <button type="button" class="btn btn-sm btn-warning fw-semibold" id="docLrConfirmRetakeBtn">
                    <i class="fas fa-redo me-1"></i> Retake
                </button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-secondary doc-lr-confirm-cancel">Cancel</button>
                    <button type="button" class="btn btn-sm btn-success fw-bold px-3" id="docLrConfirmOkBtn">
                        <i class="fas fa-check me-1"></i> Confirm Image
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Doc Status Update Modal -->
<div class="modal fade" id="updateDocStatusModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <form id="updateDocStatusForm" action="" method="post" class="d-flex flex-column h-100" style="min-height: 0; max-height: 100%; overflow: hidden;">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Doc Status: <span id="docStatusInvoiceNumber"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Update Status <span class="text-danger">*</span></label>
                        <select name="doc_status" id="modalDocStatus" class="form-select no-select2" required>
                            <option value="Pending">Pending</option>
                            <option value="Dispatched">Dispatched</option>
                            <option value="Delivered">Delivered</option>
                            <option value="Returned">Returned</option>
                            <option value="Not Needed">Not Needed</option>
                        </select>
                    </div>
                    <div class="mb-3" id="docReceivedDateGroup" style="display: none;">
                        <label class="form-label">Received Date <span class="text-danger">*</span></label>
                        <input type="date" name="doc_received_date" id="modalDocReceivedDate" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-info">Update Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Doc Tracking Details Modal -->
<div class="modal fade" id="docTrackingDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-fullscreen-sm-down modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-file-contract text-primary me-2"></i>Document Tracking Details: <span id="dtdInvoiceNumber"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="docTrackingDetailBody"></div>
            <div class="modal-footer d-flex flex-wrap justify-content-between gap-2">
                <div class="d-flex flex-wrap gap-2">
                    <a id="dtdViewInvoiceLink" href="#" class="btn btn-outline-dark btn-sm"><i class="fas fa-external-link-alt me-1"></i> View Invoice</a>
                    <a id="dtdPrintDispatchLink" href="#" target="_blank" class="btn btn-dark btn-sm"><i class="fas fa-print me-1"></i> Print</a>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-primary btn-sm" id="dtdOpenDispatchBtn"><i class="fas fa-paper-plane me-1"></i> Dispatch</button>
                    <button type="button" class="btn btn-success btn-sm" id="dtdOpenStatusBtn"><i class="fas fa-check-double me-1"></i> Status</button>
                    <button type="button" class="btn btn-info btn-sm text-white" id="dtdOpenHistoryBtn"><i class="fas fa-history me-1"></i> History</button>
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- History Modal (Reused) -->
<div class="modal fade" id="historyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-fullscreen-sm-down modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Status History: <span id="historyInvoiceNumber"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="historyTimeline" class="timeline-v2">
                    <!-- Loaded via JS -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<style>
.timeline-v2 { position: relative; padding: 20px 0; }
.timeline-item { padding: 10px 0 10px 40px; position: relative; border-left: 2px solid #e9ecef; margin-left: 20px; }
.timeline-item::before { content: ''; position: absolute; left: -9px; top: 15px; width: 16px; height: 16px; border-radius: 50%; background: #007bff; border: 3px solid #fff; }
.timeline-date { font-size: 0.85rem; color: #6c757d; margin-bottom: 5px; }
.timeline-content { background: #f8f9fa; padding: 10px 15px; border-radius: 8px; }
.timeline-status { font-weight: 600; color: #343a40; }
</style>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    $('#load-more-btn').on('click', function() {
        const btn = $(this);
        const offset = btn.data('offset');
        const originalText = btn.html();
        
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>Loading...');

        const urlParams = new URLSearchParams(window.location.search);
        urlParams.set('offset', offset);

        $.ajax({
            url: '<?= site_url('invoices/doc-tracking') ?>?' + urlParams.toString(),
            method: 'GET',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            success: function(html) {
                if (html.trim()) {
                    $('#doc-tracking-tbody').append(html);
                    const newOffset = offset + <?= $limit ?>;
                    btn.data('offset', newOffset);
                    btn.prop('disabled', false).html(originalText);
                    
                    if (newOffset >= <?= $total_count ?>) { btn.parent().hide(); }
                } else { btn.parent().hide(); }
            },
            error: function() {
                btn.prop('disabled', false).html(originalText);
                alert('Error loading more records.');
            }
        });
    });

    // Click row to view all document tracking details
    $('#doc-tracking-tbody').on('click', 'tr.doc-tracking-row', function(e) {
        if ($(e.target).closest('a, button, input, select, textarea, label, form, .btn').length) return;
        const raw = $(this).attr('data-doc-tracking');
        if (!raw) return;
        try {
            openDocTrackingDetailModal(JSON.parse(raw));
        } catch (err) {
            console.error('Failed to parse doc tracking data', err);
        }
    });

    // Camera capture & file selection with Preview + Confirm/Retake modal
    let docPendingFile = null;
    let docPendingUrl  = null;
    const docConfirmModalEl = document.getElementById('docLrConfirmModal');
    const docConfirmImgEl   = document.getElementById('docLrConfirmImg');
    const docThumbWrap      = document.getElementById('docCapturedThumbWrap');
    const docThumbImg       = document.getElementById('docCapturedThumbImg');
    const docMainInput      = document.getElementById('modalDocImage');
    const docCamInput       = document.getElementById('modalDocCameraInput');
    const docHelpEl         = document.getElementById('docImageHelp');

    function revokeDocPendingUrl() {
        if (docPendingUrl) {
            try { URL.revokeObjectURL(docPendingUrl); } catch (e) {}
            docPendingUrl = null;
        }
    }

    function openDocLrConfirm(file) {
        if (!file || !docConfirmModalEl) return;
        docPendingFile = file;
        revokeDocPendingUrl();
        docPendingUrl = URL.createObjectURL(file);
        if (docConfirmImgEl) docConfirmImgEl.src = docPendingUrl;
        setTimeout(function() {
            bootstrap.Modal.getOrCreateInstance(docConfirmModalEl).show();
        }, 80);
    }

    if (docConfirmModalEl) {
        docConfirmModalEl.addEventListener('shown.bs.modal', function() {
            const backdrops = document.querySelectorAll('.modal-backdrop');
            if (backdrops.length > 1) {
                backdrops[backdrops.length - 1].style.zIndex = '1088';
            }
        });
        docConfirmModalEl.addEventListener('hidden.bs.modal', function() {
            if (document.querySelector('.modal.show')) {
                document.body.classList.add('modal-open');
            }
        });
    }

    $('#btnDocCamera').on('click', function() {
        if (docCamInput) {
            docCamInput.value = '';
            docCamInput.click();
        }
    });

    $('#modalDocCameraInput').on('change', function() {
        const file = this.files && this.files[0];
        if (!file) return;
        openDocLrConfirm(file);
    });

    $('#modalDocImage').on('change', function() {
        const file = this.files && this.files[0];
        if (!file) return;
        openDocLrConfirm(file);
    });

    $('#docLrConfirmOkBtn').on('click', function() {
        if (docPendingFile && docMainInput) {
            try {
                const dt = new DataTransfer();
                dt.items.add(docPendingFile);
                docMainInput.files = dt.files;
                docMainInput.setAttribute('name', 'doc_image');
                if (docCamInput) docCamInput.removeAttribute('name');
            } catch (err) {
                docMainInput.removeAttribute('name');
                if (docCamInput) docCamInput.setAttribute('name', 'doc_image');
            }
            if (docHelpEl) docHelpEl.textContent = 'Confirmed: ' + docPendingFile.name;
            if (docThumbImg && docPendingUrl) docThumbImg.src = docPendingUrl;
            if (docThumbWrap) docThumbWrap.classList.remove('d-none');
        }
        bootstrap.Modal.getOrCreateInstance(docConfirmModalEl).hide();
    });

    $('#docLrConfirmRetakeBtn').on('click', function() {
        docPendingFile = null;
        if (docMainInput) docMainInput.value = '';
        if (docCamInput) docCamInput.value = '';
        revokeDocPendingUrl();
        if (docThumbImg) docThumbImg.src = '';
        if (docThumbWrap) docThumbWrap.classList.add('d-none');
        if (docHelpEl) docHelpEl.textContent = 'Accepted formats: JPG, PNG. Max size: 4MB';
        bootstrap.Modal.getOrCreateInstance(docConfirmModalEl).hide();
        setTimeout(function() {
            if (docCamInput) {
                docCamInput.value = '';
                docCamInput.click();
            }
        }, 120);
    });

    $('.doc-lr-confirm-cancel').on('click', function() {
        docPendingFile = null;
        if (docMainInput) docMainInput.value = '';
        if (docCamInput) docCamInput.value = '';
        revokeDocPendingUrl();
        if (docThumbImg) docThumbImg.src = '';
        if (docThumbWrap) docThumbWrap.classList.add('d-none');
        if (docHelpEl) docHelpEl.textContent = 'Accepted formats: JPG, PNG. Max size: 4MB';
        bootstrap.Modal.getOrCreateInstance(docConfirmModalEl).hide();
    });
});

function calcDocModalTotal() {
    const cost = parseFloat(document.getElementById('modalDocCost').value) || 0;
    const gst = parseFloat(document.getElementById('modalDocGst').value) || 0;
    const total = cost + (gst > 0 && cost > 0 ? (cost * gst / 100) : 0);
    document.getElementById('modalDocTotalDisplay').value = '₹' + total.toFixed(2);
}

document.getElementById('modalDocCost').addEventListener('input', calcDocModalTotal);
document.getElementById('modalDocGst').addEventListener('change', calcDocModalTotal);

function toggleDocMovementPersonOther() {
    if ($('#modalDocMovementPerson').val() === 'Others') {
        $('#modalDocMovementPersonOtherWrap').removeClass('d-none');
    } else {
        $('#modalDocMovementPersonOtherWrap').addClass('d-none');
        $('#modalDocMovementPersonOther').val('');
    }
}

$('#modalDocMovementPerson').on('change', toggleDocMovementPersonOther);

function openDocDetailsModal(data) {
    const modal = new bootstrap.Modal(document.getElementById('updateDocDetailsModal'));
    document.getElementById('docInvoiceNumber').textContent = data.invoice_number;
    const courierSelect = document.getElementById('modalDocCourierName');
    const savedCourier = (data.doc_courier_name || '').trim();
    if (savedCourier && !Array.from(courierSelect.options).some(opt => opt.value === savedCourier)) {
        const opt = document.createElement('option');
        opt.value = savedCourier;
        opt.textContent = savedCourier;
        courierSelect.appendChild(opt);
    }
    courierSelect.value = savedCourier;
    document.getElementById('modalDocTrackingNumber').value = data.doc_tracking_number || '';
    const dispatchDateVal = data.doc_dispatched_date || '<?= date('Y-m-d') ?>';
    const dispatchDateEl = document.getElementById('modalDocDispatchedDate');
    dispatchDateEl.value = dispatchDateVal;
    if (dispatchDateEl._flatpickr) {
        dispatchDateEl._flatpickr.setDate(dispatchDateVal, false);
    }

    document.getElementById('modalDocCost').value = data.doc_cost !== undefined && data.doc_cost !== null ? data.doc_cost : '0';
    document.getElementById('modalDocGst').value = data.doc_gst !== undefined && data.doc_gst !== null ? String(parseFloat(data.doc_gst) || 0) : '0';
    calcDocModalTotal();

    if ($.fn.select2 && !$('#modalDocMovementPerson').hasClass('select2-hidden-accessible')) {
        $('#modalDocMovementPerson').select2({
            theme: 'bootstrap-5',
            width: '100%',
            allowClear: true,
            placeholder: '-- Select Employee --',
            dropdownParent: $('#updateDocDetailsModal')
        });
    }
    const docMpVal = data.doc_movement_person || '';
    if (docMpVal && $('#modalDocMovementPerson option[value="' + docMpVal.replace(/"/g, '\\"') + '"]').length === 0) {
        $('#modalDocMovementPerson').val('Others').trigger('change');
        $('#modalDocMovementPersonOther').val(docMpVal);
    } else {
        $('#modalDocMovementPerson').val(docMpVal).trigger('change');
        $('#modalDocMovementPersonOther').val('');
    }
    toggleDocMovementPersonOther();

    const mainImgInput = document.getElementById('modalDocImage');
    const camImgInput = document.getElementById('modalDocCameraInput');
    if (mainImgInput) {
        mainImgInput.value = '';
        mainImgInput.setAttribute('name', 'doc_image');
    }
    if (camImgInput) {
        camImgInput.value = '';
        camImgInput.removeAttribute('name');
    }
    document.getElementById('docImageHelp').textContent = 'Accepted formats: JPG, PNG. Max size: 4MB';
    const thumbWrap = document.getElementById('docCapturedThumbWrap');
    const thumbImg = document.getElementById('docCapturedThumbImg');
    if (thumbImg) thumbImg.src = '';
    if (thumbWrap) thumbWrap.classList.add('d-none');

    const existingWrap = document.getElementById('docExistingImageWrap');
    const existingLink = document.getElementById('docExistingImageLink');
    if (data.doc_image) {
        existingLink.href = '<?= base_url('uploads/doc_tracking') ?>/' + encodeURIComponent(data.doc_image);
        existingLink.classList.add('erp-img-view');
        existingLink.setAttribute('data-img-title', 'Document LR Image');
        existingLink.removeAttribute('target');
        existingWrap.style.display = 'block';
    } else {
        existingWrap.style.display = 'none';
    }

    document.getElementById('updateDocDetailsForm').action = '<?= site_url('invoices/update-doc-details') ?>/' + data.id;
    modal.show();
}

function openDocStatusModal(data) {
    const modal = new bootstrap.Modal(document.getElementById('updateDocStatusModal'));
    document.getElementById('docStatusInvoiceNumber').textContent = data.invoice_number;
    document.getElementById('modalDocStatus').value = data.doc_status || 'Pending';
    
    const dateGroup = document.getElementById('docReceivedDateGroup');
    const statusSelect = document.getElementById('modalDocStatus');
    
    dateGroup.style.display = statusSelect.value === 'Delivered' ? 'block' : 'none';
    
    statusSelect.onchange = function() {
        dateGroup.style.display = this.value === 'Delivered' ? 'block' : 'none';
        document.getElementById('modalDocReceivedDate').required = this.value === 'Delivered';
    };

    document.getElementById('updateDocStatusForm').action = '<?= site_url('invoices/update-doc-status') ?>/' + data.id;
    modal.show();
}

function openHistoryModal(data) {
    const modal = new bootstrap.Modal(document.getElementById('historyModal'));
    document.getElementById('historyInvoiceNumber').textContent = data.invoice_number;
    const historyContainer = document.getElementById('historyTimeline');
    
    historyContainer.innerHTML = '<div class="text-center p-4"><div class="spinner-border text-primary"></div></div>';
    
    fetch('<?= site_url('invoices/history') ?>/' + data.id)
        .then(response => response.json())
        .then(history => {
            if (history.length === 0) {
                historyContainer.innerHTML = '<div class="alert alert-info">No history recorded yet.</div>';
            } else {
                let html = '';
                history.forEach(item => {
                    const date = new Date(item.created_at).toLocaleString();
                    html += `
                        <div class="timeline-item">
                            <div class="timeline-date">${date} by ${item.user_name || 'System'}</div>
                            <div class="timeline-content">
                                <span class="timeline-status text-primary">${item.status}</span>
                                <div class="mt-1">${item.description || ''}</div>
                            </div>
                        </div>
                    `;
                });
                historyContainer.innerHTML = html;
            }
        });
        
    modal.show();
}

function escDocTrackingHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
}

function fmtDocTrackingDate(val) {
    if (!val) return '-';
    const parts = String(val).split('-');
    return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : val;
}

function openDocTrackingDetailModal(data) {
    const modalEl = document.getElementById('docTrackingDetailModal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    document.getElementById('dtdInvoiceNumber').textContent = data.invoice_number || '';
    document.getElementById('dtdViewInvoiceLink').href = '<?= site_url('invoices/view') ?>/' + data.id + '?mode=single';
    document.getElementById('dtdPrintDispatchLink').href = '<?= site_url('invoices/print-dispatch') ?>/' + data.id;

    const waybillImgHtml = data.waybill_image
        ? `<div class="mt-2"><a href="<?= base_url('uploads/waybills') ?>/${encodeURIComponent(data.waybill_image)}" class="erp-img-view" data-img-title="Waybill LR Image"><img src="<?= base_url('uploads/waybills') ?>/${encodeURIComponent(data.waybill_image)}" alt="Waybill LR Image" class="img-fluid rounded border" style="max-height: 220px;"></a></div>`
        : '<span class="text-muted">Not Uploaded</span>';

    const docImgHtml = data.doc_image
        ? `<div class="mt-2"><a href="<?= base_url('uploads/doc_tracking') ?>/${encodeURIComponent(data.doc_image)}" class="erp-img-view" data-img-title="Document LR Image"><img src="<?= base_url('uploads/doc_tracking') ?>/${encodeURIComponent(data.doc_image)}" alt="Document LR Image" class="img-fluid rounded border" style="max-height: 220px;"></a></div>`
        : '<span class="text-muted">Not Uploaded</span>';

    document.getElementById('docTrackingDetailBody').innerHTML = `
        <div class="row g-3">
            <div class="col-md-6">
                <div class="card h-100 border">
                    <div class="card-header py-2 bg-light fw-bold">Invoice & Transport</div>
                    <div class="card-body p-2">
                        <table class="table table-sm table-borderless mb-0">
                            <tr><th class="text-muted" width="44%">Invoice #</th><td class="fw-bold">${escDocTrackingHtml(data.invoice_number)} (${escDocTrackingHtml(data.status || '-')})</td></tr>
                            <tr><th class="text-muted">Invoice Date</th><td>${fmtDocTrackingDate(data.invoice_date)}</td></tr>
                            <tr><th class="text-muted">Customer</th><td>${escDocTrackingHtml(data.customer_name || 'N/A')}</td></tr>
                            <tr><th class="text-muted">Transport</th><td>${escDocTrackingHtml(data.transport_name || 'Not Selected')}</td></tr>
                            <tr><th class="text-muted">Bales / Pkgs</th><td>${escDocTrackingHtml(data.bales_count || '-')}</td></tr>
                            <tr><th class="text-muted">E-Way Bill #</th><td>${escDocTrackingHtml(data.ewaybill_number || '-')}</td></tr>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100 border">
                    <div class="card-header py-2 bg-light fw-bold">Document Dispatch & Status</div>
                    <div class="card-body p-2">
                        <table class="table table-sm table-borderless mb-0">
                            <tr><th class="text-muted" width="44%">Courier</th><td>${escDocTrackingHtml(data.doc_courier_name || '-')}</td></tr>
                            <tr><th class="text-muted">Doc Tracking #</th><td class="fw-bold">${data.doc_tracking_url ? `<a href="${escDocTrackingHtml(data.doc_tracking_url)}" target="_blank" rel="noopener noreferrer" class="text-decoration-none">${escDocTrackingHtml(data.doc_tracking_number || '-')} <i class="fas fa-external-link-alt fa-xs ms-1"></i></a>` : escDocTrackingHtml(data.doc_tracking_number || '-')} ${data.doc_tracking_number ? `<button type="button" class="btn btn-sm btn-link text-secondary p-0 ms-2 copy-tracking-btn" data-copy="${escDocTrackingHtml(data.doc_tracking_number)}" title="Copy Tracking Number"><i class="far fa-copy"></i></button>` : ''}</td></tr>
                            <tr><th class="text-muted">Dispatched Date</th><td>${fmtDocTrackingDate(data.doc_dispatched_date)}</td></tr>
                            <tr><th class="text-muted">Cost (Incl. GST)</th><td class="fw-semibold text-primary">₹${parseFloat(data.doc_total_cost || 0).toFixed(2)} ${parseFloat(data.doc_gst || 0) > 0 ? `<span class="text-muted small">(₹${parseFloat(data.doc_cost || 0).toFixed(2)} + ${parseFloat(data.doc_gst || 0)}% GST)</span>` : ''}</td></tr>
                            ${data.doc_movement_person ? `<tr><th class="text-muted">Movement Person</th><td>${escDocTrackingHtml(data.doc_movement_person)}</td></tr>` : ''}
                            <tr><th class="text-muted">Doc Status</th><td><span class="badge bg-info text-dark">${escDocTrackingHtml(data.doc_status || 'Pending')}</span>${data.doc_live_status ? ` <span class="badge bg-primary ms-1">${escDocTrackingHtml(data.doc_live_status)}</span>` : ''}</td></tr>
                            <tr><th class="text-muted">Received Date</th><td>${fmtDocTrackingDate(data.doc_received_date)}</td></tr>
                        </table>
                    </div>
                </div>
            </div>
            ${data.doc_transit_details ? (() => {
                const td = data.doc_transit_details;
                const stepsHtml = Array.isArray(td.steps) && td.steps.length
                    ? `<div class="d-flex flex-wrap gap-1 mb-2">${td.steps.map(s => `<span class="badge ${s.current ? 'bg-primary' : (s.completed ? 'bg-success' : 'bg-light text-muted border')}">${s.completed ? '✓ ' : ''}${escDocTrackingHtml(s.label)}</span>`).join('<span class="text-muted small align-self-center">→</span>')}</div>`
                    : '';
                const detRows = td.details ? Object.entries(td.details).map(([k, v]) => `<tr><th class="text-muted" width="38%">${escDocTrackingHtml(k)}</th><td>${escDocTrackingHtml(v)}</td></tr>`).join('') : '';
                const timelineHtml = Array.isArray(td.timeline) && td.timeline.length
                    ? `<div class="mt-2 pt-2 border-top"><div class="small fw-bold text-muted mb-1"><i class="fas fa-history me-1"></i> Transit History (${td.timeline.length})</div><ul class="list-unstyled mb-0 small" style="max-height:240px;overflow-y:auto;">${td.timeline.map(ev => `<li class="mb-1"><i class="fas fa-dot-circle text-primary me-1"></i><strong>${escDocTrackingHtml(ev.title || '')}</strong>${ev.loc ? ` &mdash; ${escDocTrackingHtml(ev.loc)}` : ''}${ev.time ? ` <span class="text-muted">(${escDocTrackingHtml(ev.time)})</span>` : ''}</li>`).join('')}</ul></div>`
                    : '';
                return `
                <div class="col-12">
                    <div class="card border border-primary">
                        <div class="card-header py-2 bg-primary bg-opacity-10 fw-bold d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <span><i class="fas fa-route text-primary me-1"></i> Carrier Live Transit Details (${escDocTrackingHtml(td.carrier || data.doc_courier_name || '')})</span>
                            ${td.synced_at ? `<small class="text-muted fw-normal">Synced: ${escDocTrackingHtml(td.synced_at)}</small>` : ''}
                        </div>
                        <div class="card-body p-2">
                            ${stepsHtml}
                            <table class="table table-sm table-borderless mb-0">
                                ${(td.from || td.to) ? `<tr><th class="text-muted" width="38%">Route</th><td class="fw-semibold">${escDocTrackingHtml(td.from || '-')} &rarr; ${escDocTrackingHtml(td.to || '-')}</td></tr>` : ''}
                                ${detRows}
                                ${td.delivery_branch ? `<tr><th class="text-muted">Current / Delivery Office</th><td class="fw-semibold">${escDocTrackingHtml(td.delivery_branch)}</td></tr>` : ''}
                            </table>
                            ${timelineHtml}
                        </div>
                    </div>
                </div>`;
            })() : ''}
            <div class="col-md-6">
                <div class="card h-100 border">
                    <div class="card-header py-2 bg-light fw-bold">Waybill & Delivery</div>
                    <div class="card-body p-2">
                        <table class="table table-sm table-borderless mb-0">
                            <tr><th class="text-muted" width="44%">Waybill / LR #</th><td class="fw-bold">${data.waybill_tracking_url ? `<a href="${escDocTrackingHtml(data.waybill_tracking_url)}" target="_blank" rel="noopener noreferrer" class="text-decoration-none">${escDocTrackingHtml(data.waybill_number || '-')} <i class="fas fa-external-link-alt fa-xs ms-1"></i></a>` : escDocTrackingHtml(data.waybill_number || '-')} ${data.waybill_number ? `<button type="button" class="btn btn-sm btn-link text-secondary p-0 ms-2 copy-tracking-btn" data-copy="${escDocTrackingHtml(data.waybill_number)}" title="Copy Waybill / LR #"><i class="far fa-copy"></i></button>` : ''}</td></tr>
                            <tr><th class="text-muted">Waybill Date</th><td>${fmtDocTrackingDate(data.waybill_date)}</td></tr>
                            <tr><th class="text-muted">Delivery Status</th><td><span class="badge bg-secondary">${escDocTrackingHtml(data.delivery_status || 'Pending')}</span></td></tr>
                            <tr><th class="text-muted">Delivered Date</th><td>${fmtDocTrackingDate(data.delivered_date)}</td></tr>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100 border">
                    <div class="card-header py-2 bg-light fw-bold">Waybill LR Image</div>
                    <div class="card-body p-2 text-center">${waybillImgHtml}</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100 border">
                    <div class="card-header py-2 bg-light fw-bold">Document LR Image</div>
                    <div class="card-body p-2 text-center">${docImgHtml}</div>
                </div>
            </div>
        </div>
    `;

    document.getElementById('dtdOpenDispatchBtn').onclick = function() {
        modal.hide();
        openDocDetailsModal(data);
    };
    document.getElementById('dtdOpenStatusBtn').onclick = function() {
        modal.hide();
        openDocStatusModal(data);
    };
    document.getElementById('dtdOpenHistoryBtn').onclick = function() {
        modal.hide();
        openHistoryModal(data);
    };

    modal.show();
}

function copyDocText(text, onDone) {
    if (!text) { if (onDone) onDone(); return; }
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(function() { if (onDone) onDone(); }).catch(function() {
            fallbackCopyDocText(text, onDone);
        });
    } else {
        fallbackCopyDocText(text, onDone);
    }
}
function fallbackCopyDocText(val, cb) {
    const ta = document.createElement('textarea');
    ta.value = val;
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    try { document.execCommand('copy'); } catch (err) {}
    document.body.removeChild(ta);
    if (cb) cb();
}
function showDocTrackToast(msg) {
    let el = document.getElementById('erpTrackToast');
    if (!el) {
        el = document.createElement('div');
        el.id = 'erpTrackToast';
        el.style.cssText = 'position:fixed;bottom:20px;right:20px;z-index:1090;background:#1e293b;color:#fff;padding:10px 16px;border-radius:8px;box-shadow:0 6px 20px rgba(0,0,0,0.25);font-size:0.85rem;font-weight:600;max-width:90vw;';
        document.body.appendChild(el);
    }
    el.innerHTML = '<i class="fas fa-clipboard-check text-warning me-2"></i>' + msg;
    el.style.display = 'block';
    clearTimeout(el._t);
    el._t = setTimeout(function() { el.style.display = 'none'; }, 4000);
}
function trackAndUpdateDoc(data) {
    const num = (data.doc_tracking_number || '').trim();
    const courier = (data.doc_courier_name || '').trim();
    const targetUrl = (data.tracking_url || '').trim()
        || (courier ? ('https://www.google.com/search?q=' + encodeURIComponent(courier + ' courier tracking')) : '');

    copyDocText(num, function() {
        if (num) {
            showDocTrackToast('Tracking #' + num + ' copied — paste on courier site, then update status here.');
        }
    });
    if (targetUrl) {
        window.open(targetUrl, '_blank', 'noopener,noreferrer');
    }
    openDocStatusModal(data);
}

let erpDocIpCsrf = '<?= csrf_hash() ?>';
function syncDocIndiaPost(invoiceId, btnEl) {
    if (!btnEl || btnEl.disabled) return;
    const origHtml = btnEl.innerHTML;
    btnEl.disabled = true;
    btnEl.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span> Fetching...</span>';

    const fd = new FormData();
    fd.append('<?= csrf_token() ?>', erpDocIpCsrf);
    fd.append('mode', 'doc');

    fetch('<?= site_url('invoices/sync-carrier-status') ?>/' + invoiceId, {
        method: 'POST',
        body: fd,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.text().then(txt => {
        try { return { ok: r.ok, status: r.status, data: JSON.parse(txt) }; }
        catch (e) { return { ok: false, status: r.status, data: { success: false, message: 'Invalid server response (HTTP ' + r.status + ').', debug_log: ['HTTP Status: ' + r.status, txt.slice(0, 1200)] } }; }
    }))
    .then(({ ok, status, data: res }) => {
        if (res.csrf_hash) erpDocIpCsrf = res.csrf_hash;
        if (!ok || !res.success) {
            if (typeof window.showMssSyncErrorModal === 'function') {
                window.showMssSyncErrorModal(res, 'HTTP ' + status + ' error while fetching India Post status.');
            }
            btnEl.disabled = false;
            btnEl.innerHTML = origHtml;
            return;
        }
        showDocTrackToast('<span class="text-success">' + (res.message || 'Status updated!') + '</span>');
        const tr = btnEl.closest('tr');
        if (tr && tr.cells[4]) {
            const st = res.doc_status || res.delivery_status || 'Dispatched';
            const colMap = { 'Pending': 'secondary', 'Dispatched': 'primary', 'Delivered': 'success', 'Returned': 'danger', 'Not Needed': 'dark' };
            let html = '<span class="badge bg-' + (colMap[st] || 'primary') + '">' + st + '</span>';
            if (res.raw_status && res.raw_status.toLowerCase() !== st.toLowerCase()) {
                html += '<div class="small mt-1 text-primary fw-semibold">' + res.raw_status + '</div>';
            }
            if (res.delivery_branch) {
                html += '<div class="small text-muted" style="font-size:0.74rem;"><i class="fas fa-map-marker-alt me-1"></i>' + res.delivery_branch + '</div>';
            }
            if (res.synced_at) {
                html += '<div class="small text-muted" style="font-size:0.7rem;"><i class="far fa-clock me-1"></i>Checked: ' + res.synced_at + '</div>';
            }
            if (st === 'Delivered' && res.delivered_date) {
                const p = res.delivered_date.split('-');
                if (p.length === 3) html += '<div class="small mt-1 text-muted">Rec\'d: ' + p[2] + '/' + p[1] + '/' + p[0] + '</div>';
            }
            tr.cells[4].innerHTML = html;
            try {
                const payload = JSON.parse(tr.getAttribute('data-doc-tracking') || '{}');
                payload.doc_status = st;
                if (res.delivered_date) payload.doc_received_date = res.delivered_date;
                payload.doc_live_status = res.raw_status || payload.doc_live_status;
                if (res.transit_details) payload.doc_transit_details = res.transit_details;
                tr.setAttribute('data-doc-tracking', JSON.stringify(payload));
            } catch (e) {}
        }
        btnEl.disabled = false;
        btnEl.innerHTML = '<i class="fas fa-check text-success"></i><span> Synced</span>';
        setTimeout(() => { btnEl.innerHTML = origHtml; }, 2500);
    })
    .catch((err) => {
        if (typeof window.showMssSyncErrorModal === 'function') {
            window.showMssSyncErrorModal({ message: 'Network error while fetching India Post status.', debug_log: [String(err)] });
        }
        btnEl.disabled = false;
        btnEl.innerHTML = origHtml;
    });
}

document.addEventListener('click', function(e) {
    const btn = e.target.closest('.copy-tracking-btn');
    if (!btn) return;
    e.stopPropagation();
    e.preventDefault();
    const text = btn.getAttribute('data-copy') || '';
    if (!text) return;

    const showCopied = function() {
        const origHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check text-success"></i>';
        setTimeout(function() { btn.innerHTML = origHtml; }, 1500);
    };

    copyDocText(text, showCopied);
});
</script>
<?= view('common/_mss_error_log_modal') ?>
<?= $this->endSection() ?>
