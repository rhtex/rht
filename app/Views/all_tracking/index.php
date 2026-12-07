<?= $this->extend('layouts/master') ?>

<?= $this->section('content') ?>
<?php
    $tabs = [
        'all'             => ['label' => 'All Tracking', 'icon' => 'fas fa-globe text-primary'],
        'parcel'          => ['label' => 'Parcel Tracking', 'icon' => 'fas fa-truck-loading text-info'],
        'doc'             => ['label' => 'Invoice Doc Tracking', 'icon' => 'fas fa-file-contract text-warning'],
        'return_shipment' => ['label' => 'Return Shipment Tracking', 'icon' => 'fas fa-shipping-fast text-danger'],
        'custom'          => ['label' => 'Custom Tracking', 'icon' => 'fas fa-plus-square text-success'],
    ];
    $baseQuery = [
        'search'    => $filters['search'],
        'status'    => $filters['status'],
        'from_date' => $filters['from_date'],
        'to_date'   => $filters['to_date'],
    ];
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h4 class="mb-0"><i class="fas fa-route text-primary me-2"></i>All Tracking</h4>
        <div class="text-muted small">Unified tracking for Parcel, Invoice Document, Return Shipments &amp; Custom Trackings</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-primary btn-sm" onclick="openCustomTrackingModal()">
            <i class="fas fa-plus me-1"></i> New Custom Tracking
        </button>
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

<!-- Tabs -->
<ul class="nav nav-tabs mb-3 flex-nowrap overflow-auto">
    <?php foreach ($tabs as $tKey => $tMeta): ?>
        <?php $tabUrl = site_url('all_tracking?' . http_build_query(array_merge($baseQuery, ['tab' => $tKey]))); ?>
        <li class="nav-item text-nowrap">
            <a class="nav-link <?= $activeTab === $tKey ? 'active fw-bold' : '' ?>" href="<?= esc($tabUrl) ?>">
                <i class="<?= esc($tMeta['icon']) ?> me-1"></i>
                <?= esc($tMeta['label']) ?>
                <span class="badge rounded-pill <?= $activeTab === $tKey ? 'bg-primary' : 'bg-light text-dark border' ?> ms-1">
                    <?= (int) ($tabCounts[$tKey] ?? 0) ?>
                </span>
            </a>
        </li>
    <?php endforeach; ?>
</ul>

<!-- KPIs -->
<div class="row g-2 mb-3">
    <div class="col-6 col-md-3">
        <div class="bt-stat bg-white p-3 rounded shadow-sm border-start border-4 border-primary h-100">
            <div class="text-muted small">Total Trackings</div>
            <div class="fs-4 fw-bold"><?= number_format((int) $stats['total']) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="bt-stat bg-white p-3 rounded shadow-sm border-start border-4 border-info h-100">
            <div class="text-muted small">In Transit / Dispatched</div>
            <div class="fs-4 fw-bold text-info"><?= number_format((int) $stats['in_transit']) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="bt-stat bg-white p-3 rounded shadow-sm border-start border-4 border-success h-100">
            <div class="text-muted small">Delivered / Received</div>
            <div class="fs-4 fw-bold text-success"><?= number_format((int) $stats['delivered']) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="bt-stat bg-white p-3 rounded shadow-sm border-start border-4 border-warning h-100">
            <div class="text-muted small">Pending</div>
            <div class="fs-4 fw-bold text-warning"><?= number_format((int) $stats['pending']) ?></div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card shadow-sm border-0 mb-3">
    <div class="card-body py-2">
        <form method="get" action="<?= site_url('all_tracking') ?>" class="row g-2 align-items-end">
            <input type="hidden" name="tab" value="<?= esc($activeTab) ?>">
            <div class="col-12 col-md-4">
                <label class="form-label small text-muted mb-1">Search Tracking # / Doc # / Party / Courier</label>
                <input type="text" name="search" class="form-control form-control-sm" placeholder="LR #, AWB, Invoice #, Vendor, Customer..." value="<?= esc($filters['search']) ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small text-muted mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All</option>
                    <?php foreach (['Pending', 'Booked', 'Dispatched', 'In Transit', 'Out for Delivery', 'Delivered', 'Received', 'Returned', 'Cancelled'] as $st): ?>
                        <option value="<?= esc($st) ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small text-muted mb-1">From Date</label>
                <input type="date" name="from_date" class="form-control form-control-sm" value="<?= esc($filters['from_date']) ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small text-muted mb-1">To Date</label>
                <input type="date" name="to_date" class="form-control form-control-sm" value="<?= esc($filters['to_date']) ?>">
            </div>
            <div class="col-6 col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="fas fa-filter me-1"></i> Filter</button>
                <a href="<?= site_url('all_tracking?tab=' . esc($activeTab)) ?>" class="btn btn-outline-secondary btn-sm"><i class="fas fa-times"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Tracking List -->
<div class="card shadow-sm border-0">
    <div class="card-body p-0">
        <?php if (empty($rows)): ?>
            <div class="text-center py-5 px-3 text-muted">
                <i class="fas fa-route fa-3x text-primary mb-3 opacity-50"></i>
                <h5>No Tracking Records Found</h5>
                <p class="small mb-3">Try adjusting your filters or add a new Custom Tracking entry.</p>
                <button type="button" class="btn btn-primary btn-sm" onclick="openCustomTrackingModal()">
                    <i class="fas fa-plus me-1"></i> New Custom Tracking
                </button>
            </div>
        <?php else: ?>
            <!-- Mobile Cards -->
            <div class="erp-mobile-list p-2">
                <?php foreach ($rows as $r): ?>
                    <?php
                        $sLower = strtolower((string) $r['status']);
                        $stBadge = (str_contains($sLower, 'deliver') || str_contains($sLower, 'receiv'))
                            ? 'success'
                            : ((str_contains($sLower, 'transit') || str_contains($sLower, 'dispatch') || str_contains($sLower, 'book')) ? 'info text-dark' : 'warning text-dark');
                    ?>
                    <div class="card mb-2 border shadow-sm">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <span class="badge bg-light text-dark border"><?= esc($r['source_label']) ?></span>
                                <span class="badge bg-<?= $stBadge ?>"><?= esc($r['status']) ?></span>
                            </div>
                            <div class="fw-bold"><?= esc($r['doc_number']) ?></div>
                            <div class="small text-muted mb-1"><?= esc($r['party_name']) ?> &middot; <?= esc($r['courier_transport']) ?></div>
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                <div class="font-monospace small fw-bold">
                                    <?= esc($r['tracking_number'] ?: '-') ?>
                                    <?php if (!empty($r['tracking_number'])): ?>
                                        <button type="button" class="btn btn-sm btn-link text-secondary p-0 ms-1 copy-tracking-btn" data-copy="<?= esc($r['tracking_number']) ?>" title="Copy Tracking #"><i class="far fa-copy"></i></button>
                                    <?php endif; ?>
                                </div>
                                <?php if ($r['source'] === 'custom'): ?>
                                    <button type="button" class="btn btn-sm btn-outline-primary" onclick='openCustomTrackingModal(<?= json_encode($r["raw"], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit</button>
                                <?php elseif (!empty($r['view_url'])): ?>
                                    <a href="<?= esc($r['view_url']) ?>" class="btn btn-sm btn-outline-primary">View</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Desktop Table -->
            <div class="erp-desktop-wrap table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Type</th>
                            <th>Document / Title</th>
                            <th>Party</th>
                            <th>Courier / Transport</th>
                            <th>Tracking / LR #</th>
                            <th>Dispatch Date</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <?php
                                $srcBadge = match ($r['source']) {
                                    'parcel'          => 'info text-dark',
                                    'doc'             => 'warning text-dark',
                                    'return_shipment' => 'danger',
                                    default           => 'success',
                                };
                                $sLower = strtolower((string) $r['status']);
                                $stBadge = (str_contains($sLower, 'deliver') || str_contains($sLower, 'receiv'))
                                    ? 'success'
                                    : ((str_contains($sLower, 'transit') || str_contains($sLower, 'dispatch') || str_contains($sLower, 'book')) ? 'info text-dark' : 'warning text-dark');
                            ?>
                            <tr>
                                <td><span class="badge bg-<?= $srcBadge ?>"><?= esc($r['source_label']) ?></span></td>
                                <td>
                                    <div class="fw-bold"><?= esc($r['doc_number']) ?></div>
                                    <?php if (!empty($r['sub_ref'])): ?>
                                        <div class="small text-muted"><?= esc($r['sub_ref']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= esc($r['party_name']) ?></div>
                                    <?php if (!empty($r['party_phone'])): ?>
                                        <div class="small text-muted"><?= esc($r['party_phone']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="small"><?= esc($r['courier_transport']) ?></td>
                                <td>
                                    <?php if (!empty($r['tracking_number'])): ?>
                                        <span class="font-monospace fw-bold"><?= esc($r['tracking_number']) ?></span>
                                        <button type="button" class="btn btn-sm btn-link text-secondary p-0 ms-2 copy-tracking-btn" data-copy="<?= esc($r['tracking_number']) ?>" title="Copy Tracking #">
                                            <i class="far fa-copy"></i>
                                        </button>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small">
                                    <?= !empty($r['dispatch_date']) ? esc(date('d M Y', strtotime($r['dispatch_date']))) : '-' ?>
                                    <?php if (!empty($r['delivered_date'])): ?>
                                        <div class="text-success small">Del: <?= esc(date('d M Y', strtotime($r['delivered_date']))) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-<?= $stBadge ?>"><?= esc($r['status']) ?></span></td>
                                <td class="text-end text-nowrap">
                                    <?php if ($r['source'] === 'custom'): ?>
                                        <button type="button" class="btn btn-sm btn-outline-primary" onclick='openCustomTrackingModal(<?= json_encode($r["raw"], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form action="<?= site_url('all_tracking/delete-custom/' . $r['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Delete this custom tracking?');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                                        </form>
                                    <?php else: ?>
                                        <a href="<?= esc($r['module_url']) ?>" class="btn btn-sm btn-outline-secondary" title="Open Module"><i class="fas fa-list"></i></a>
                                        <?php if (!empty($r['view_url']) && $r['view_url'] !== $r['module_url']): ?>
                                            <a href="<?= esc($r['view_url']) ?>" class="btn btn-sm btn-outline-primary" title="View Document"><i class="fas fa-eye"></i></a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add / Edit Custom Tracking Modal -->
<div class="modal fade" id="customTrackingModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="<?= site_url('all_tracking/save-custom') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="ct_id" value="0">
            <div class="modal-header">
                <h5 class="modal-title" id="ctModalTitle"><i class="fas fa-route text-primary me-2"></i>New Custom Tracking</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Tracking Title / Item *</label>
                        <input type="text" name="tracking_title" id="ct_title" class="form-control" placeholder="e.g. Sample Swatches, Machine Spare, Courier Envelope" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Reference No.</label>
                        <input type="text" name="reference_no" id="ct_ref" class="form-control font-monospace" placeholder="Optional internal ref">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Party / Recipient Name</label>
                        <input type="text" name="party_name" id="ct_party" class="form-control" placeholder="Customer / Vendor / Person">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Party Phone</label>
                        <input type="text" name="party_phone" id="ct_phone" class="form-control" placeholder="Mobile number">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Courier / Transport Name</label>
                        <input type="text" name="courier_transport" id="ct_courier" class="form-control" placeholder="e.g. DTDC, BlueDart, ST Courier, VRL">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tracking / AWB / LR #</label>
                        <input type="text" name="tracking_number" id="ct_trackno" class="form-control font-monospace" placeholder="Tracking number">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" id="ct_status" class="form-select">
                            <?php foreach (['Pending', 'Dispatched', 'In Transit', 'Out for Delivery', 'Delivered', 'Returned', 'Cancelled'] as $st): ?>
                                <option value="<?= esc($st) ?>"><?= esc($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Dispatch Date</label>
                        <input type="date" name="dispatch_date" id="ct_dispatch" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Expected Date</label>
                        <input type="date" name="expected_date" id="ct_expected" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Delivered Date</label>
                        <input type="date" name="delivered_date" id="ct_delivered" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Notes</label>
                        <textarea name="notes" id="ct_notes" rows="2" class="form-control" placeholder="Remarks, destination, or delivery proof notes..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Save Tracking</button>
            </div>
        </form>
    </div>
</div>

<script>
function openCustomTrackingModal(data) {
    const isEdit = !!data;
    document.getElementById('ctModalTitle').innerHTML = isEdit
        ? '<i class="fas fa-route text-primary me-2"></i>Edit Custom Tracking'
        : '<i class="fas fa-route text-primary me-2"></i>New Custom Tracking';

    document.getElementById('ct_id').value = isEdit ? data.id : 0;
    document.getElementById('ct_title').value = isEdit ? (data.tracking_title || '') : '';
    document.getElementById('ct_ref').value = isEdit ? (data.reference_no || '') : '';
    document.getElementById('ct_party').value = isEdit ? (data.party_name || '') : '';
    document.getElementById('ct_phone').value = isEdit ? (data.party_phone || '') : '';
    document.getElementById('ct_courier').value = isEdit ? (data.courier_transport || '') : '';
    document.getElementById('ct_trackno').value = isEdit ? (data.tracking_number || '') : '';
    document.getElementById('ct_status').value = isEdit ? (data.status || 'Pending') : 'Pending';
    document.getElementById('ct_dispatch').value = isEdit ? (data.dispatch_date || '') : '<?= date('Y-m-d') ?>';
    document.getElementById('ct_expected').value = isEdit ? (data.expected_date || '') : '';
    document.getElementById('ct_delivered').value = isEdit ? (data.delivered_date || '') : '';
    document.getElementById('ct_notes').value = isEdit ? (data.notes || '') : '';

    new bootstrap.Modal(document.getElementById('customTrackingModal')).show();
}
</script>
<?= $this->endSection() ?>
