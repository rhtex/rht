<?= $this->extend('layouts/master') ?>

<?= $this->section('content') ?>
<?php
    $tabs = [
        'all'             => ['label' => 'All Tracking', 'icon' => 'fas fa-globe text-primary'],
        'parcel'          => ['label' => 'Parcel Tracking', 'icon' => 'fas fa-truck-loading text-info'],
        'doc'             => ['label' => 'Invoice Doc Tracking', 'icon' => 'fas fa-file-contract text-warning'],
        'return_shipment' => ['label' => 'Return Shipment', 'icon' => 'fas fa-shipping-fast text-danger'],
        'custom'          => ['label' => 'Custom Tracking', 'icon' => 'fas fa-box-open text-success'],
    ];
    $baseQuery = [
        'search'    => $filters['search'],
        'status'    => $filters['status'],
        'from_date' => $filters['from_date'],
        'to_date'   => $filters['to_date'],
    ];
    $hasFilters = ($filters['search'] !== '' || $filters['status'] !== '' || $filters['from_date'] !== '' || $filters['to_date'] !== '');
?>
<style>
    .at-pills .nav-link {
        border-radius: 999px;
        padding: 0.45rem 0.95rem;
        font-size: 0.84rem;
        color: #475569;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        transition: all 0.15s ease;
    }
    .at-pills .nav-link:hover {
        background: #eff6ff;
        color: #1d4ed8;
        border-color: #bfdbfe;
    }
    .at-pills .nav-link.active {
        background: #1e40af;
        color: #ffffff;
        border-color: #1e40af;
        box-shadow: 0 3px 10px rgba(30, 64, 175, 0.22);
    }
    .at-pills .nav-link.active i { color: #ffffff !important; }
    .at-track-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 3px 9px;
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 0.82rem;
        font-weight: 600;
        color: #0f172a;
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h4 class="mb-0 fw-bold"><i class="fas fa-route text-primary me-2"></i>All Tracking</h4>
        <div class="text-muted small">Unified dashboard for Parcel, Invoice Document, Return Shipments &amp; Custom Trackings</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-outline-dark btn-sm shadow-sm d-none" id="btnPrintSelectedLabels" onclick="printSelectedAddressLabels()">
            <i class="fas fa-tags me-1"></i> Print Selected Labels (<span id="selectedLabelsCount">0</span>)
        </button>
        <a href="<?= site_url('all_tracking/create-custom') ?>" class="btn btn-primary btn-sm shadow-sm">
            <i class="fas fa-plus me-1"></i> New Custom Tracking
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

<!-- Pill Tabs -->
<ul class="nav at-pills gap-2 mb-3 flex-nowrap overflow-auto pb-1">
    <?php foreach ($tabs as $tKey => $tMeta): ?>
        <?php $tabUrl = site_url('all_tracking?' . http_build_query(array_merge($baseQuery, ['tab' => $tKey]))); ?>
        <li class="nav-item text-nowrap">
            <a class="nav-link <?= $activeTab === $tKey ? 'active fw-semibold' : '' ?>" href="<?= esc($tabUrl) ?>">
                <i class="<?= esc($tMeta['icon']) ?> me-1"></i>
                <?= esc($tMeta['label']) ?>
                <span class="badge rounded-pill <?= $activeTab === $tKey ? 'bg-white text-primary' : 'bg-white text-dark border' ?> ms-1">
                    <?= (int) ($tabCounts[$tKey] ?? 0) ?>
                </span>
            </a>
        </li>
    <?php endforeach; ?>
</ul>

<!-- KPIs -->
<div class="row g-2 mb-3">
    <div class="col-6 col-md-3">
        <div class="bt-stat bg-white p-3 rounded-3 shadow-sm border-start border-4 border-primary h-100 d-flex justify-content-between align-items-center">
            <div>
                <div class="text-muted small">Total Trackings</div>
                <div class="fs-4 fw-bold"><?= number_format((int) $stats['total']) ?></div>
            </div>
            <div class="rounded-circle bg-primary-subtle text-primary p-2"><i class="fas fa-boxes fa-lg"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="bt-stat bg-white p-3 rounded-3 shadow-sm border-start border-4 border-info h-100 d-flex justify-content-between align-items-center">
            <div>
                <div class="text-muted small">In Transit / Dispatched</div>
                <div class="fs-4 fw-bold text-info"><?= number_format((int) $stats['in_transit']) ?></div>
            </div>
            <div class="rounded-circle bg-info-subtle text-info p-2"><i class="fas fa-shipping-fast fa-lg"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="bt-stat bg-white p-3 rounded-3 shadow-sm border-start border-4 border-success h-100 d-flex justify-content-between align-items-center">
            <div>
                <div class="text-muted small">Delivered / Received</div>
                <div class="fs-4 fw-bold text-success"><?= number_format((int) $stats['delivered']) ?></div>
            </div>
            <div class="rounded-circle bg-success-subtle text-success p-2"><i class="fas fa-check-circle fa-lg"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="bt-stat bg-white p-3 rounded-3 shadow-sm border-start border-4 border-warning h-100 d-flex justify-content-between align-items-center">
            <div>
                <div class="text-muted small">Pending</div>
                <div class="fs-4 fw-bold text-warning"><?= number_format((int) $stats['pending']) ?></div>
            </div>
            <div class="rounded-circle bg-warning-subtle text-warning p-2"><i class="fas fa-clock fa-lg"></i></div>
        </div>
    </div>
</div>

<!-- Collapsible Filters -->
<div class="card shadow-sm border-0 mb-3">
    <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center" style="cursor: pointer;" data-bs-toggle="collapse" data-bs-target="#allTrackingFilterCollapse" aria-expanded="<?= $hasFilters ? 'true' : 'false' ?>">
        <span class="fw-semibold small text-dark"><i class="fas fa-filter text-primary me-2"></i>Search &amp; Filters</span>
        <button type="button" class="btn btn-tool btn-sm text-secondary p-0">
            <i class="fas <?= $hasFilters ? 'fa-minus' : 'fa-plus' ?> filter-toggle-icon"></i>
        </button>
    </div>
    <div id="allTrackingFilterCollapse" class="collapse <?= $hasFilters ? 'show' : '' ?>">
        <div class="card-body py-3">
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
                    <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="fas fa-filter me-1"></i> Apply</button>
                    <a href="<?= site_url('all_tracking?tab=' . esc($activeTab)) ?>" class="btn btn-outline-secondary btn-sm"><i class="fas fa-times"></i></a>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Tracking List -->
<div class="card shadow-sm border-0">
    <div class="card-body p-0">
        <?php if (empty($rows)): ?>
            <div class="text-center py-5 px-3 text-muted">
                <i class="fas fa-route fa-3x text-primary mb-3 opacity-50"></i>
                <h5>No Tracking Records Found</h5>
                <p class="small mb-3">Try adjusting your filters or create a new Custom Tracking entry.</p>
                <a href="<?= site_url('all_tracking/create-custom') ?>" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus me-1"></i> New Custom Tracking
                </a>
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
                    <div class="card mb-2 border shadow-sm erp-mobile-card">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="form-check mb-0">
                                    <input type="checkbox" class="form-check-input at-label-cb" value="<?= esc($r['source'] . ':' . $r['id']) ?>">
                                    <span class="badge bg-light text-dark border ms-1"><?= esc($r['source_label']) ?></span>
                                </div>
                                <span class="badge bg-<?= $stBadge ?>"><?= esc($r['status']) ?></span>
                            </div>
                            <div class="fw-bold mb-1"><?= esc($r['doc_number']) ?></div>
                            <div class="small text-muted mb-2">
                                <i class="fas fa-user me-1"></i><?= esc($r['party_name']) ?>
                                <span class="mx-1">&middot;</span>
                                <i class="fas fa-truck me-1"></i><?= esc($r['courier_transport']) ?>
                            </div>
                            <?php if (!empty($r['tracking_number'])): ?>
                                <div class="mb-2">
                                    <span class="at-track-pill">
                                        <?= esc($r['tracking_number']) ?>
                                        <button type="button" class="btn btn-sm btn-link text-secondary p-0 copy-tracking-btn" data-copy="<?= esc($r['tracking_number']) ?>" title="Copy Tracking #">
                                            <i class="far fa-copy"></i>
                                        </button>
                                    </span>
                                </div>
                            <?php endif; ?>
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                <span class="small text-muted">
                                    <?= !empty($r['dispatch_date']) ? esc(date('d M Y', strtotime($r['dispatch_date']))) : '-' ?>
                                </span>
                                <div class="d-flex gap-1">
                                    <a href="<?= site_url('all_tracking/print-label/' . $r['source'] . '/' . $r['id']) ?>" class="btn btn-sm btn-outline-dark erp-print-modal" title="Print Address Label">
                                        <i class="fas fa-tag me-1"></i> Label
                                    </a>
                                    <?php if ($r['source'] === 'custom'): ?>
                                        <a href="<?= site_url('all_tracking/edit-custom/' . $r['id']) ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit me-1"></i> Edit
                                        </a>
                                    <?php elseif (!empty($r['view_url'])): ?>
                                        <a href="<?= esc($r['view_url']) ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye me-1"></i> View
                                        </a>
                                    <?php endif; ?>
                                </div>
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
                            <th style="width: 34px"><input type="checkbox" id="atSelectAll" class="form-check-input" title="Select All for Label Print"></th>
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
                                    'parcel'          => 'info-subtle text-info-emphasis border border-info-subtle',
                                    'doc'             => 'warning-subtle text-warning-emphasis border border-warning-subtle',
                                    'return_shipment' => 'danger-subtle text-danger-emphasis border border-danger-subtle',
                                    default           => 'success-subtle text-success-emphasis border border-success-subtle',
                                };
                                $sLower = strtolower((string) $r['status']);
                                $stBadge = (str_contains($sLower, 'deliver') || str_contains($sLower, 'receiv'))
                                    ? 'success'
                                    : ((str_contains($sLower, 'transit') || str_contains($sLower, 'dispatch') || str_contains($sLower, 'book')) ? 'info text-dark' : 'warning text-dark');
                            ?>
                            <tr>
                                <td><input type="checkbox" class="form-check-input at-label-cb" value="<?= esc($r['source'] . ':' . $r['id']) ?>"></td>
                                <td><span class="badge bg-<?= $srcBadge ?> px-2 py-1"><?= esc($r['source_label']) ?></span></td>
                                <td>
                                    <div class="fw-bold text-dark"><?= esc($r['doc_number']) ?></div>
                                    <?php if (!empty($r['sub_ref'])): ?>
                                        <div class="small text-muted"><?= esc($r['sub_ref']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= esc($r['party_name']) ?></div>
                                    <?php if (!empty($r['party_phone'])): ?>
                                        <div class="small text-muted"><i class="fas fa-phone-alt me-1"></i><?= esc($r['party_phone']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="small fw-medium"><?= esc($r['courier_transport']) ?></td>
                                <td>
                                    <?php if (!empty($r['tracking_number'])): ?>
                                        <span class="at-track-pill">
                                            <?= esc($r['tracking_number']) ?>
                                            <button type="button" class="btn btn-sm btn-link text-secondary p-0 copy-tracking-btn" data-copy="<?= esc($r['tracking_number']) ?>" title="Copy Tracking #">
                                                <i class="far fa-copy"></i>
                                            </button>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small">
                                    <div><?= !empty($r['dispatch_date']) ? esc(date('d M Y', strtotime($r['dispatch_date']))) : '-' ?></div>
                                    <?php if (!empty($r['delivered_date'])): ?>
                                        <div class="text-success small"><i class="fas fa-check me-1"></i><?= esc(date('d M Y', strtotime($r['delivered_date']))) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge rounded-pill bg-<?= $stBadge ?> px-2 py-1"><?= esc($r['status']) ?></span></td>
                                <td class="text-end text-nowrap">
                                    <a href="<?= site_url('all_tracking/print-label/' . $r['source'] . '/' . $r['id']) ?>" class="btn btn-sm btn-outline-dark erp-print-modal" title="Print Customer Address Label">
                                        <i class="fas fa-tag"></i>
                                    </a>
                                    <?php if ($r['source'] === 'custom'): ?>
                                        <a href="<?= site_url('all_tracking/edit-custom/' . $r['id']) ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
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
<script>
(function() {
    const selectAll = document.getElementById('atSelectAll');
    const bulkBtn   = document.getElementById('btnPrintSelectedLabels');
    const countSpan = document.getElementById('selectedLabelsCount');

    function syncSelectedLabelsCount() {
        const checked = document.querySelectorAll('.at-label-cb:checked');
        const unique = new Set(Array.from(checked).map(cb => cb.value));
        if (countSpan) countSpan.textContent = unique.size;
        if (bulkBtn) bulkBtn.classList.toggle('d-none', unique.size === 0);
    }

    if (selectAll) {
        selectAll.addEventListener('change', function() {
            document.querySelectorAll('.at-label-cb').forEach(cb => { cb.checked = selectAll.checked; });
            syncSelectedLabelsCount();
        });
    }

    document.addEventListener('change', function(e) {
        if (e.target && e.target.classList.contains('at-label-cb')) {
            syncSelectedLabelsCount();
        }
    });

    window.printSelectedAddressLabels = function() {
        const checked = document.querySelectorAll('.at-label-cb:checked');
        const items = Array.from(new Set(Array.from(checked).map(cb => cb.value)));
        if (!items.length) return;

        const url = '<?= site_url('all_tracking/print-labels') ?>?items=' + encodeURIComponent(items.join(','));
        const modalEl = document.getElementById('erpPrintPreviewModal');
        const iframe  = document.getElementById('erpPrintIframe');
        const loading = document.getElementById('erpPrintLoading');
        const titleEl = document.getElementById('erpPrintModalTitle');
        const dlBtn   = document.getElementById('erpPrintDownloadBtn');

        if (modalEl && iframe) {
            if (loading) loading.style.display = 'block';
            if (titleEl) titleEl.textContent = 'Print Address Labels (' + items.length + ')';
            if (dlBtn) dlBtn.href = url;
            iframe.src = url;
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        } else {
            window.open(url, '_blank');
        }
    };
})();
</script>
<?= $this->endSection() ?>
