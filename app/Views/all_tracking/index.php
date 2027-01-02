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
    .at-kpi-card {
        border-radius: 14px;
        padding: 1rem 1.2rem;
        color: #ffffff;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.12);
        transition: transform 0.16s ease, box-shadow 0.16s ease;
        position: relative;
        overflow: hidden;
        display: flex;
        justify-content: space-between;
        align-items: center;
        text-decoration: none;
    }
    .at-kpi-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.18);
        color: #ffffff;
    }
    .at-kpi-primary { background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%); }
    .at-kpi-info    { background: linear-gradient(135deg, #0e7490 0%, #06b6d4 100%); }
    .at-kpi-success { background: linear-gradient(135deg, #166534 0%, #16a34a 100%); }
    .at-kpi-warning { background: linear-gradient(135deg, #b45309 0%, #f59e0b 100%); }
    .at-kpi-label {
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: rgba(255, 255, 255, 0.85);
        margin-bottom: 0.25rem;
    }
    .at-kpi-value {
        font-size: 1.75rem;
        font-weight: 800;
        line-height: 1.1;
        color: #ffffff;
        font-variant-numeric: tabular-nums;
    }
    .at-kpi-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.18);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.3rem;
        flex-shrink: 0;
        backdrop-filter: blur(4px);
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h4 class="mb-0 fw-bold"><i class="fas fa-route text-primary me-2"></i>All Tracking</h4>
        <div class="text-muted small">Unified dashboard for Parcel, Invoice Document, Return Shipments &amp; Custom Trackings</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (can('invoice.edit')): ?>
        <button type="button" class="btn btn-dark btn-sm shadow-sm" id="atSyncAllCarriersBtn" title="Auto-syncs every hour (9 AM–7 PM IST, Mon–Sat). Click to sync all pending MSS / AKR / A1 / VRL / India Post shipments now.">
            <i class="fas fa-sync-alt me-1"></i> Sync Carriers (MSS / AKR / A1 / VRL / India Post)
        </button>
        <?php endif; ?>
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
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <a href="<?= esc(site_url('all_tracking?' . http_build_query(array_merge($baseQuery, ['tab' => $activeTab, 'status' => 'all'])))) ?>" class="at-kpi-card at-kpi-primary h-100 gap-2">
            <div>
                <div class="at-kpi-label">Total Trackings</div>
                <div class="at-kpi-value"><?= number_format((int) $stats['total']) ?></div>
            </div>
            <div class="at-kpi-icon"><i class="fas fa-boxes"></i></div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="<?= esc(site_url('all_tracking?' . http_build_query(array_merge($baseQuery, ['tab' => $activeTab, 'status' => 'In Transit'])))) ?>" class="at-kpi-card at-kpi-info h-100 gap-2">
            <div>
                <div class="at-kpi-label">In Transit / Dispatched</div>
                <div class="at-kpi-value"><?= number_format((int) $stats['in_transit']) ?></div>
            </div>
            <div class="at-kpi-icon"><i class="fas fa-shipping-fast"></i></div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="<?= esc(site_url('all_tracking?' . http_build_query(array_merge($baseQuery, ['tab' => $activeTab, 'status' => 'Delivered'])))) ?>" class="at-kpi-card at-kpi-success h-100 gap-2">
            <div>
                <div class="at-kpi-label">Delivered / Received</div>
                <div class="at-kpi-value"><?= number_format((int) $stats['delivered']) ?></div>
            </div>
            <div class="at-kpi-icon"><i class="fas fa-check-circle"></i></div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="<?= esc(site_url('all_tracking?' . http_build_query(array_merge($baseQuery, ['tab' => $activeTab, 'status' => 'Pending'])))) ?>" class="at-kpi-card at-kpi-warning h-100 gap-2">
            <div>
                <div class="at-kpi-label">Pending</div>
                <div class="at-kpi-value"><?= number_format((int) $stats['pending']) ?></div>
            </div>
            <div class="at-kpi-icon"><i class="fas fa-clock"></i></div>
        </a>
    </div>
</div>

<!-- Collapsible Filters -->
<div class="card shadow-sm border-0 mb-3">
    <div class="card-header bg-white py-2" style="cursor: pointer;" data-bs-toggle="collapse" data-bs-target="#allTrackingFilterCollapse" aria-expanded="<?= $hasFilters ? 'true' : 'false' ?>">
        <div class="d-flex justify-content-between align-items-center w-100">
            <span class="fw-semibold small text-dark"><i class="fas fa-filter text-primary me-2"></i>Search &amp; Filters</span>
            <button type="button" class="btn btn-tool btn-sm text-secondary p-0 ms-auto">
                <i class="fas <?= $hasFilters ? 'fa-minus' : 'fa-plus' ?> filter-toggle-icon"></i>
            </button>
        </div>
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
                        <option value="" <?= $filters['status'] === '' ? 'selected' : '' ?>>Active (Hide Delivered)</option>
                        <option value="all" <?= $filters['status'] === 'all' ? 'selected' : '' ?>>All (Including Delivered)</option>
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
                            : (str_contains($sLower, 'cancel')
                                ? 'danger'
                                : (str_contains($sLower, 'return')
                                    ? 'secondary'
                                    : ((str_contains($sLower, 'transit') || str_contains($sLower, 'dispatch') || str_contains($sLower, 'book')) ? 'info text-dark' : 'warning text-dark')));
                    ?>
                    <div class="card mb-2 border shadow-sm erp-mobile-card">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start mb-2 gap-2">
                                <span class="badge bg-light text-dark border"><?= esc($r['source_label']) ?></span>
                                <div class="text-end">
                                    <span class="badge bg-<?= $stBadge ?>"><?= esc($r['status']) ?></span>
                                    <?php if (!empty($r['carrier_live_status']) && strcasecmp((string) $r['carrier_live_status'], (string) $r['status']) !== 0): ?>
                                        <div class="small mt-1 text-primary fw-semibold"><?= esc($r['carrier_live_status']) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($r['carrier_delivery_branch'])): ?>
                                        <div class="small text-muted" style="font-size:0.74rem;"><i class="fas fa-map-marker-alt me-1"></i><?= esc($r['carrier_delivery_branch']) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($r['carrier_last_synced_at'])): ?>
                                        <div class="small text-muted" style="font-size:0.7rem;"><i class="far fa-clock me-1"></i>Checked: <?= esc(date('d M, h:i A', strtotime($r['carrier_last_synced_at']))) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="fw-bold mb-1"><?= esc($r['doc_number']) ?></div>
                            <div class="small text-muted mb-2">
                                <i class="fas fa-user me-1"></i><?= esc($r['party_name']) ?>
                                <span class="mx-1">&middot;</span>
                                <i class="fas fa-truck me-1"></i><?= esc($r['courier_transport']) ?>
                            </div>
                            <?php if (!empty($r['tracking_number'])): ?>
                                <?php $trackHref = \App\Models\TransportModel::resolveTrackingUrl($r['courier_transport'] ?? '', $r['tracking_number']); ?>
                                <div class="mb-2">
                                    <span class="at-track-pill">
                                        <?php if ($trackHref): ?>
                                            <a href="<?= esc($trackHref) ?>" target="_blank" rel="noopener noreferrer" class="text-primary text-decoration-none" title="Track Shipment">
                                                <?= esc($r['tracking_number']) ?> <i class="fas fa-external-link-alt fa-xs ms-1"></i>
                                            </a>
                                        <?php else: ?>
                                            <?= esc($r['tracking_number']) ?>
                                        <?php endif; ?>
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
                                <div class="d-flex gap-1 flex-wrap">
                                    <?php
                                        $mRaw = $r['raw'] ?? [];
                                        $mTrackUrl = \App\Models\TransportModel::resolveTrackingUrl($r['courier_transport'] ?? '', $r['tracking_number'] ?? '');
                                        $mPayload = htmlspecialchars(json_encode([
                                            'id'                => $r['id'],
                                            'source'            => $r['source'],
                                            'source_label'      => $r['source_label'],
                                            'tracking_title'    => $r['doc_number'],
                                            'reference_no'      => $r['sub_ref'] ?? '',
                                            'party_name'        => $r['party_name'] ?? '-',
                                            'party_phone'       => $r['party_phone'] ?? '',
                                            'party_address'     => $mRaw['party_address'] ?? '',
                                            'transport_type'    => $mRaw['transport_type'] ?? '',
                                            'courier_transport' => $r['courier_transport'] ?? '-',
                                            'tracking_number'   => $r['tracking_number'] ?? '',
                                            'waybill_image'     => $mRaw['waybill_image'] ?? '',
                                            'track_url'         => $mTrackUrl ?? '',
                                            'dispatch_date'     => $r['dispatch_date'] ?? '',
                                            'expected_date'     => $r['expected_date'] ?? '',
                                            'delivered_date'    => $r['delivered_date'] ?? '',
                                            'status'                  => $r['status'] ?? 'Pending',
                                            'carrier_live_status'     => $r['carrier_live_status'] ?? '',
                                            'carrier_transit_details' => $r['carrier_transit_details'] ?? null,
                                            'carrier_last_synced_at'  => $r['carrier_last_synced_at'] ?? '',
                                            'notes'                   => $r['notes'] ?? '',
                                            'view_url'          => $r['view_url'] ?? '',
                                        ]), ENT_QUOTES, 'UTF-8');
                                        $mIsMss = ($r['source'] === 'parcel') && !empty($r['tracking_number'])
                                            && \App\Libraries\MssTrackingClient::isMssTransport($r['courier_transport'] ?? '', $mTrackUrl ?? '');
                                        $mIsAkr = ($r['source'] === 'parcel') && !empty($r['tracking_number'])
                                            && \App\Libraries\AkrTrackingClient::isAkrTransport($r['courier_transport'] ?? '', $mTrackUrl ?? '');
                                        $mIsA1  = ($r['source'] === 'parcel') && !empty($r['tracking_number'])
                                            && \App\Libraries\A1TrackingClient::isA1Transport($r['courier_transport'] ?? '', $mTrackUrl ?? '');
                                        $mIsVrl = ($r['source'] === 'parcel') && !empty($r['tracking_number'])
                                            && \App\Libraries\VrlTrackingClient::isVrlTransport($r['courier_transport'] ?? '', $mTrackUrl ?? '');
                                        $mIsIp  = in_array($r['source'], ['parcel', 'doc'], true) && !empty($r['tracking_number'])
                                            && \App\Libraries\IndiaPostTrackingClient::isIndiaPost($r['courier_transport'] ?? '', $mTrackUrl ?? '');
                                        $mLiveLbl = $mIsAkr ? 'AKR' : ($mIsA1 ? 'A1' : ($mIsVrl ? 'VRL' : ($mIsIp ? 'India Post' : 'MSS')));
                                        $mMode    = ($r['source'] === 'doc') ? 'doc' : 'parcel';
                                    ?>
                                    <?php if ($mIsMss || $mIsAkr || $mIsA1 || $mIsVrl || $mIsIp): ?>
                                        <button type="button" class="btn btn-sm btn-dark at-fetch-mss-btn" data-invoice-id="<?= (int) $r['id'] ?>" data-mode="<?= $mMode ?>" title="Fetch live status from <?= $mLiveLbl ?> website">
                                            <i class="fas fa-cloud-download-alt"></i> <?= $mLiveLbl ?>
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($r['source'] === 'custom'): ?>
                                        <a href="<?= site_url('all_tracking/view-custom/' . $r['id']) ?>" class="btn btn-sm btn-info text-white" title="View Tracking">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-sm btn-info text-white view-tracking-btn" data-track="<?= $mPayload ?>" title="View Tracking">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    <?php endif; ?>
                                    <button type="button" class="btn btn-sm btn-warning text-dark status-tracking-btn" data-track="<?= $mPayload ?>" title="Update Status">
                                        <i class="fas fa-sync-alt"></i>
                                    </button>
                                    <?php if ($r['source'] === 'custom'): ?>
                                        <a href="<?= site_url('all_tracking/edit-custom/' . $r['id']) ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-danger delete-custom-btn" data-id="<?= (int) $r['id'] ?>" data-title="<?= esc($r['doc_number']) ?>" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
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
                                    'parcel'           => 'info-subtle text-info-emphasis border border-info-subtle',
            'quotation_parcel' => 'primary-subtle text-primary-emphasis border border-primary-subtle',
                                    'doc'             => 'warning-subtle text-warning-emphasis border border-warning-subtle',
                                    'return_shipment' => 'danger-subtle text-danger-emphasis border border-danger-subtle',
                                    default           => 'success-subtle text-success-emphasis border border-success-subtle',
                                };
                                $sLower = strtolower((string) $r['status']);
                                $stBadge = (str_contains($sLower, 'deliver') || str_contains($sLower, 'receiv'))
                                    ? 'success'
                                    : (str_contains($sLower, 'cancel')
                                        ? 'danger'
                                        : (str_contains($sLower, 'return')
                                            ? 'secondary'
                                            : ((str_contains($sLower, 'transit') || str_contains($sLower, 'dispatch') || str_contains($sLower, 'book')) ? 'info text-dark' : 'warning text-dark')));
                            ?>
                            <tr>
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
                                        <?php $trackHref = \App\Models\TransportModel::resolveTrackingUrl($r['courier_transport'] ?? '', $r['tracking_number']); ?>
                                        <span class="at-track-pill">
                                            <?php if ($trackHref): ?>
                                                <a href="<?= esc($trackHref) ?>" target="_blank" rel="noopener noreferrer" class="text-primary text-decoration-none" title="Track Shipment">
                                                    <?= esc($r['tracking_number']) ?> <i class="fas fa-external-link-alt fa-xs ms-1"></i>
                                                </a>
                                            <?php else: ?>
                                                <?= esc($r['tracking_number']) ?>
                                            <?php endif; ?>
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
                                <td class="at-status-cell">
                                    <span class="badge rounded-pill bg-<?= $stBadge ?> px-2 py-1"><?= esc($r['status']) ?></span>
                                    <?php if (!empty($r['carrier_live_status']) && strcasecmp((string) $r['carrier_live_status'], (string) $r['status']) !== 0): ?>
                                        <div class="small mt-1 text-primary fw-semibold"><?= esc($r['carrier_live_status']) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($r['carrier_delivery_branch'])): ?>
                                        <div class="small text-muted" style="font-size:0.74rem;"><i class="fas fa-map-marker-alt me-1"></i><?= esc($r['carrier_delivery_branch']) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($r['carrier_last_synced_at'])): ?>
                                        <div class="small text-muted" style="font-size:0.7rem;" title="Last Checked Time"><i class="far fa-clock me-1"></i>Checked: <?= esc(date('d M, h:i A', strtotime($r['carrier_last_synced_at']))) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <?php
                                        $dRaw = $r['raw'] ?? [];
                                        $dTrackUrl = \App\Models\TransportModel::resolveTrackingUrl($r['courier_transport'] ?? '', $r['tracking_number'] ?? '');
                                        $dPayload = htmlspecialchars(json_encode([
                                            'id'                => $r['id'],
                                            'source'            => $r['source'],
                                            'source_label'      => $r['source_label'],
                                            'tracking_title'    => $r['doc_number'],
                                            'reference_no'      => $r['sub_ref'] ?? '',
                                            'party_name'        => $r['party_name'] ?? '-',
                                            'party_phone'       => $r['party_phone'] ?? '',
                                            'party_address'     => $dRaw['party_address'] ?? '',
                                            'transport_type'    => $dRaw['transport_type'] ?? '',
                                            'courier_transport' => $r['courier_transport'] ?? '-',
                                            'tracking_number'   => $r['tracking_number'] ?? '',
                                            'waybill_image'     => $dRaw['waybill_image'] ?? '',
                                            'track_url'         => $dTrackUrl ?? '',
                                            'dispatch_date'     => $r['dispatch_date'] ?? '',
                                            'expected_date'     => $r['expected_date'] ?? '',
                                            'delivered_date'    => $r['delivered_date'] ?? '',
                                            'status'                  => $r['status'] ?? 'Pending',
                                            'carrier_live_status'     => $r['carrier_live_status'] ?? '',
                                            'carrier_transit_details' => $r['carrier_transit_details'] ?? null,
                                            'carrier_last_synced_at'  => $r['carrier_last_synced_at'] ?? '',
                                            'notes'                   => $r['notes'] ?? '',
                                            'view_url'          => $r['view_url'] ?? '',
                                        ]), ENT_QUOTES, 'UTF-8');
                                        $dIsMss = ($r['source'] === 'parcel') && !empty($r['tracking_number'])
                                            && \App\Libraries\MssTrackingClient::isMssTransport($r['courier_transport'] ?? '', $dTrackUrl ?? '');
                                        $dIsAkr = ($r['source'] === 'parcel') && !empty($r['tracking_number'])
                                            && \App\Libraries\AkrTrackingClient::isAkrTransport($r['courier_transport'] ?? '', $dTrackUrl ?? '');
                                        $dIsA1  = ($r['source'] === 'parcel') && !empty($r['tracking_number'])
                                            && \App\Libraries\A1TrackingClient::isA1Transport($r['courier_transport'] ?? '', $dTrackUrl ?? '');
                                        $dIsVrl = ($r['source'] === 'parcel') && !empty($r['tracking_number'])
                                            && \App\Libraries\VrlTrackingClient::isVrlTransport($r['courier_transport'] ?? '', $dTrackUrl ?? '');
                                        $dIsIp  = in_array($r['source'], ['parcel', 'doc'], true) && !empty($r['tracking_number'])
                                            && \App\Libraries\IndiaPostTrackingClient::isIndiaPost($r['courier_transport'] ?? '', $dTrackUrl ?? '');
                                        $dLiveLbl = $dIsAkr ? 'AKR' : ($dIsA1 ? 'A1' : ($dIsVrl ? 'VRL' : ($dIsIp ? 'India Post' : 'MSS')));
                                        $dMode    = ($r['source'] === 'doc') ? 'doc' : 'parcel';
                                    ?>
                                    <?php if ($dIsMss || $dIsAkr || $dIsA1 || $dIsVrl || $dIsIp): ?>
                                        <button type="button" class="btn btn-sm btn-dark at-fetch-mss-btn" data-invoice-id="<?= (int) $r['id'] ?>" data-mode="<?= $dMode ?>" title="Fetch live status from <?= $dLiveLbl ?> website">
                                            <i class="fas fa-cloud-download-alt"></i> <?= $dLiveLbl ?>
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($r['source'] === 'custom'): ?>
                                        <a href="<?= site_url('all_tracking/view-custom/' . $r['id']) ?>" class="btn btn-sm btn-info text-white" title="View Tracking">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-sm btn-info text-white view-tracking-btn" data-track="<?= $dPayload ?>" title="View Tracking">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    <?php endif; ?>
                                    <button type="button" class="btn btn-sm btn-warning text-dark status-tracking-btn" data-track="<?= $dPayload ?>" title="Update Status">
                                        <i class="fas fa-sync-alt"></i>
                                    </button>
                                    <?php if ($r['source'] === 'custom'): ?>
                                        <a href="<?= site_url('all_tracking/edit-custom/' . $r['id']) ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-danger delete-custom-btn" data-id="<?= (int) $r['id'] ?>" data-title="<?= esc($r['doc_number']) ?>" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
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

<!-- View Custom Tracking Modal -->
<div class="modal fade" id="viewCustomTrackingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white py-2">
                <h6 class="modal-title mb-0"><i class="fas fa-route me-2"></i>Tracking Details: <span id="vcViewTitle"></span></h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="vcViewBody"></div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-sm btn-warning text-dark" id="vcViewOpenStatusBtn">
                    <i class="fas fa-sync-alt me-1"></i> Update Status
                </button>
                <a href="#" id="vcViewEditBtn" class="btn btn-sm btn-primary">
                    <i class="fas fa-edit me-1"></i> Edit
                </a>
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Update Custom Tracking Status Modal -->
<div class="modal fade" id="updateCustomStatusModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content border-0 shadow">
            <form id="vcUpdateStatusForm" action="" method="post" enctype="multipart/form-data" class="d-flex flex-column h-100" style="min-height: 0; max-height: 100%; overflow: hidden;">
                <?= csrf_field() ?>
                <div class="modal-header bg-warning text-dark py-2">
                    <h6 class="modal-title mb-0 fw-bold"><i class="fas fa-sync-alt me-2"></i>Update Tracking Status</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2 small text-muted">
                        <strong class="text-dark" id="vcStatusTitle"></strong>
                        <span id="vcStatusTrackNo" class="ms-2 font-monospace badge bg-light text-dark border"></span>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Delivery Status</label>
                        <select name="status" id="vcStatusSelect" class="form-select">
                            <option value="Pending">Pending</option>
                            <option value="Dispatched">Dispatched</option>
                            <option value="In Transit">In Transit</option>
                            <option value="Out for Delivery">Out for Delivery</option>
                            <option value="Delivered">Delivered</option>
                            <option value="Returned">Returned</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div id="vcDispatchFieldsWrap" class="d-none border rounded p-2 mb-3 bg-light">
                        <div class="small fw-bold text-primary mb-2"><i class="fas fa-truck me-1"></i> Dispatch &amp; Waybill Details</div>
                        <div class="row g-2">
                            <div class="col-12 col-sm-6">
                                <label class="form-label fw-semibold small mb-1">Transport Type</label>
                                <select name="transport_type" id="vcStatusTransportType" class="form-select form-select-sm">
                                    <option value="">-- Select Type --</option>
                                    <option value="Parcel Service">Parcel Service</option>
                                    <option value="Courier Service">Courier Service</option>
                                </select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label fw-semibold small mb-1">Courier / Transport</label>
                                <select name="courier_transport" id="vcStatusCourier" class="form-select form-select-sm">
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
                                        <option value="<?= esc($tName) ?>" data-type="<?= esc($tType) ?>"><?= esc($tLabel) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold small mb-1">Waybill / LR / Tracking # <span class="text-danger vc-req-star">*</span></label>
                                <input type="text" name="tracking_number" id="vcStatusWaybill" class="form-control form-control-sm font-monospace" placeholder="Enter Waybill / LR / AWB number">
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label fw-semibold small mb-1">Dispatch Date <span class="text-danger vc-req-star">*</span></label>
                                <input type="date" name="dispatch_date" id="vcStatusDispatchDate" class="form-control form-control-sm">
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label fw-semibold small mb-1">Expected Date</label>
                                <input type="date" name="expected_date" id="vcStatusExpectedDate" class="form-control form-control-sm">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold small mb-1"><i class="fas fa-image text-primary me-1"></i> Waybill / LR Image</label>
                                <div class="input-group input-group-sm">
                                    <input type="file" name="waybill_image" id="vcStatusWaybillImage" class="form-control" accept="image/*">
                                    <button type="button" id="vcStatusCameraBtn" class="btn btn-outline-primary d-xl-none" title="Take Photo">
                                        <i class="fas fa-camera me-1"></i> Camera
                                    </button>
                                </div>
                                <input type="file" id="vcStatusCameraInput" class="d-none" accept="image/*" capture="environment">
                                <div id="vcStatusWaybillPreview" class="mt-2 d-none text-center">
                                    <img src="" alt="Waybill Preview" class="img-thumbnail" style="max-height: 110px;">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Delivered Date</label>
                        <div class="input-group">
                            <input type="date" name="delivered_date" id="vcStatusDeliveredDate" class="form-control">
                            <button type="button" class="btn btn-outline-danger" id="vcStatusClearDateBtn" title="Remove Delivered Date">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <div class="form-text small text-muted">Auto-fills today when set to Delivered; click &times; to clear.</div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold small">Notes / Remarks</label>
                        <textarea name="notes" id="vcStatusNotes" rows="3" class="form-control" placeholder="Add status update remarks..."></textarea>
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

<!-- Delete Custom Tracking Modal -->
<div class="modal fade" id="deleteCustomIndexModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <form id="deleteCustomIndexForm" method="post" action="">
                <?= csrf_field() ?>
                <div class="modal-header bg-danger text-white py-2">
                    <h6 class="modal-title fw-bold mb-0"><i class="fas fa-trash-alt me-2"></i> Delete Tracking</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body small">
                    Are you sure you want to delete <strong id="deleteCustomIndexTitle"></strong>? This action cannot be undone.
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
    function escAt(str) {
        return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
    function fmtAtDate(d) {
        if (!d) return '-';
        var p = String(d).split('T')[0].split('-');
        if (p.length !== 3) return escAt(d);
        var m = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        return p[2] + ' ' + (m[parseInt(p[1], 10) - 1] || p[1]) + ' ' + p[0];
    }

    var viewModalEl = document.getElementById('viewCustomTrackingModal');
    var statusModalEl = document.getElementById('updateCustomStatusModal');
    var currentTrackData = null;

    var statusMap = {
        parcel: ['Pending', 'Booked', 'In Transit', 'Delivered', 'Cancelled'],
        quotation_parcel: ['Pending', 'Booked', 'In Transit', 'Delivered', 'Cancelled'],
        doc: ['Pending', 'Dispatched', 'Delivered', 'Returned', 'Not Needed'],
        return_shipment: ['Pending', 'Dispatched', 'In Transit', 'Delivered', 'Cancelled'],
        custom: ['Pending', 'Dispatched', 'In Transit', 'Out for Delivery', 'Delivered', 'Returned', 'Cancelled']
    };

    function openStatusModal(data) {
        currentTrackData = data;
        var src = data.source || 'custom';
        document.getElementById('vcUpdateStatusForm').action = '<?= site_url('all_tracking/update-status') ?>/' + encodeURIComponent(src) + '/' + data.id;
        document.getElementById('vcStatusTitle').textContent = (data.source_label ? '[' + data.source_label + '] ' : '') + (data.tracking_title || '');
        var tnEl = document.getElementById('vcStatusTrackNo');
        if (data.tracking_number) {
            tnEl.textContent = data.tracking_number;
            tnEl.classList.remove('d-none');
        } else {
            tnEl.classList.add('d-none');
        }

        var sel = document.getElementById('vcStatusSelect');
        var opts = statusMap[src] || statusMap.custom;
        if (src === 'custom') {
            opts = ((data.status || 'Pending') === 'Pending')
                ? ['Dispatched', 'Cancelled']
                : ['Dispatched', 'In Transit', 'Out for Delivery', 'Delivered', 'Returned', 'Cancelled'];
        }
        sel.innerHTML = '';
        opts.forEach(function(st) {
            var opt = document.createElement('option');
            opt.value = st;
            opt.textContent = st;
            if (st === (data.status || 'Pending')) opt.selected = true;
            sel.appendChild(opt);
        });
        if (src === 'custom' && (data.status || 'Pending') === 'Pending') {
            sel.value = 'Dispatched';
        }

        var dateWrap = document.getElementById('vcStatusDeliveredDate').closest('.mb-3');
        if (dateWrap) {
            dateWrap.classList.toggle('d-none', src === 'return_shipment');
        }
        document.getElementById('vcStatusDeliveredDate').value = data.delivered_date || '';

        var notesWrap = document.getElementById('vcStatusNotes').closest('.mb-0');
        if (notesWrap) {
            notesWrap.classList.toggle('d-none', src === 'parcel' || src === 'quotation_parcel' || src === 'doc');
        }
        document.getElementById('vcStatusNotes').value = data.notes || '';

        var trTypeEl   = document.getElementById('vcStatusTransportType');
        var courierEl  = document.getElementById('vcStatusCourier');
        var waybillEl  = document.getElementById('vcStatusWaybill');
        var dispDateEl = document.getElementById('vcStatusDispatchDate');
        var expDateEl  = document.getElementById('vcStatusExpectedDate');
        if (trTypeEl) trTypeEl.value = data.transport_type || '';
        if (courierEl) {
            var curCourier = (data.courier_transport && data.courier_transport !== '-') ? data.courier_transport : '';
            if (curCourier && !Array.from(courierEl.options).some(function(o) { return o.value === curCourier; })) {
                var extra = document.createElement('option');
                extra.value = curCourier;
                extra.textContent = curCourier;
                courierEl.appendChild(extra);
            }
            courierEl.value = curCourier;
        }
        if (waybillEl) waybillEl.value = data.tracking_number || '';
        if (dispDateEl) dispDateEl.value = data.dispatch_date || '<?= date('Y-m-d') ?>';
        if (expDateEl) expDateEl.value = data.expected_date || '';
        var wbImgInp = document.getElementById('vcStatusWaybillImage');
        var wbPrev   = document.getElementById('vcStatusWaybillPreview');
        if (wbImgInp) wbImgInp.value = '';
        if (wbPrev) {
            if (data.waybill_image) {
                wbPrev.querySelector('img').src = '<?= base_url('uploads/custom_trackings') ?>/' + encodeURIComponent(data.waybill_image);
                wbPrev.classList.remove('d-none');
            } else {
                wbPrev.classList.add('d-none');
            }
        }
        filterModalCouriers();
        toggleCustomDispatchFields();

        bootstrap.Modal.getOrCreateInstance(statusModalEl).show();
    }

    function toggleCustomDispatchFields() {
        var wrap = document.getElementById('vcDispatchFieldsWrap');
        var sel  = document.getElementById('vcStatusSelect');
        if (!wrap || !sel) return;
        var src  = currentTrackData ? (currentTrackData.source || 'custom') : 'custom';
        var curSt = currentTrackData ? (currentTrackData.status || 'Pending') : 'Pending';
        var st   = sel.value;
        var show = (src === 'custom' && curSt === 'Pending' && st === 'Dispatched');
        wrap.classList.toggle('d-none', !show);
        var wb = document.getElementById('vcStatusWaybill');
        var dd = document.getElementById('vcStatusDispatchDate');
        if (wb) wb.required = show;
        if (dd) {
            dd.required = show;
            if (show && !dd.value) dd.value = '<?= date('Y-m-d') ?>';
        }
    }

    function openViewModal(data) {
        currentTrackData = data;
        document.getElementById('vcViewTitle').textContent = (data.source_label ? data.source_label + ' — ' : '') + (data.tracking_title || '');
        var editBtn = document.getElementById('vcViewEditBtn');
        if (data.source === 'custom') {
            editBtn.href = '<?= site_url('all_tracking/edit-custom') ?>/' + data.id;
            editBtn.innerHTML = '<i class="fas fa-edit me-1"></i> Edit';
            editBtn.classList.remove('d-none');
        } else if (data.view_url) {
            editBtn.href = data.view_url;
            editBtn.innerHTML = '<i class="fas fa-file-alt me-1"></i> Open Document';
            editBtn.classList.remove('d-none');
        } else {
            editBtn.classList.add('d-none');
        }

        var trackHtml = '-';
        if (data.tracking_number) {
            if (data.track_url) {
                trackHtml = '<a href="' + escAt(data.track_url) + '" target="_blank" rel="noopener noreferrer" class="fw-bold text-decoration-none">'
                    + escAt(data.tracking_number) + ' <i class="fas fa-external-link-alt fa-xs ms-1"></i></a>';
            } else {
                trackHtml = '<span class="fw-bold font-monospace">' + escAt(data.tracking_number) + '</span>';
            }
        }

        document.getElementById('vcViewBody').innerHTML = ''
            + '<div class="row g-3">'
            + '  <div class="col-md-6">'
            + '    <div class="border rounded p-3 h-100">'
            + '      <div class="fw-bold text-primary small text-uppercase mb-2">Shipment &amp; Party</div>'
            + '      <table class="table table-sm table-borderless mb-0">'
            + '        <tr><th class="text-muted" width="40%">Type</th><td><span class="badge bg-light text-dark border">' + escAt(data.source_label || '-') + '</span></td></tr>'
            + '        <tr><th class="text-muted">Doc / Title</th><td class="fw-semibold">' + escAt(data.tracking_title) + '</td></tr>'
            + '        <tr><th class="text-muted">Reference</th><td>' + escAt(data.reference_no || '-') + '</td></tr>'
            + '        <tr><th class="text-muted">Party</th><td>' + escAt(data.party_name || '-') + '</td></tr>'
            + (data.party_phone ? '<tr><th class="text-muted">Phone</th><td>' + escAt(data.party_phone) + '</td></tr>' : '')
            + (data.party_address ? '<tr><th class="text-muted">Address</th><td>' + escAt(data.party_address) + '</td></tr>' : '')
            + '      </table>'
            + '    </div>'
            + '  </div>'
            + '  <div class="col-md-6">'
            + '    <div class="border rounded p-3 h-100">'
            + '      <div class="fw-bold text-info small text-uppercase mb-2">Transport &amp; Status</div>'
            + '      <table class="table table-sm table-borderless mb-0">'
            + (data.transport_type ? '<tr><th class="text-muted" width="42%">Transport Type</th><td>' + escAt(data.transport_type) + '</td></tr>' : '')
            + '        <tr><th class="text-muted" width="42%">Courier / Transport</th><td>' + escAt(data.courier_transport || '-') + '</td></tr>'
            + '        <tr><th class="text-muted">Tracking #</th><td>' + trackHtml + '</td></tr>'
            + '        <tr><th class="text-muted">Status</th><td><span class="badge bg-primary">' + escAt(data.status || 'Pending') + '</span>' + (data.carrier_live_status ? ' <span class="badge bg-info text-dark ms-1">' + escAt(data.carrier_live_status) + '</span>' : '') + '</td></tr>'
            + '        <tr><th class="text-muted">Dispatch Date</th><td>' + fmtAtDate(data.dispatch_date) + '</td></tr>'
            + (data.expected_date ? '<tr><th class="text-muted">Expected Date</th><td>' + fmtAtDate(data.expected_date) + '</td></tr>' : '')
            + '        <tr><th class="text-muted">Delivered / Recv</th><td class="' + (data.delivered_date ? 'text-success fw-semibold' : '') + '">' + fmtAtDate(data.delivered_date) + '</td></tr>'
            + '      </table>'
            + '    </div>'
            + '  </div>'
            + (data.carrier_transit_details ? (function(td) {
                var stepsHtml = Array.isArray(td.steps) && td.steps.length
                    ? '<div class="d-flex flex-wrap gap-1 mb-2">' + td.steps.map(function(s) { return '<span class="badge ' + (s.current ? 'bg-primary' : (s.completed ? 'bg-success' : 'bg-light text-muted border')) + '">' + (s.completed ? '✓ ' : '') + escAt(s.label) + '</span>'; }).join('<span class="text-muted small align-self-center">→</span>') + '</div>'
                    : '';
                var detRows = td.details ? Object.keys(td.details).map(function(k) { return '<tr><th class="text-muted" width="38%">' + escAt(k) + '</th><td>' + escAt(td.details[k]) + '</td></tr>'; }).join('') : '';
                var tlHtml = Array.isArray(td.timeline) && td.timeline.length
                    ? '<div class="mt-2 pt-2 border-top"><div class="small fw-bold text-muted mb-1"><i class="fas fa-history me-1"></i> Transit History (' + td.timeline.length + ')</div><ul class="list-unstyled mb-0 small" style="max-height:240px;overflow-y:auto;">' + td.timeline.map(function(ev) { return '<li class="mb-1"><i class="fas fa-dot-circle text-primary me-1"></i><strong>' + escAt(ev.title || '') + '</strong>' + (ev.loc ? ' &mdash; ' + escAt(ev.loc) : '') + (ev.time ? ' <span class="text-muted">(' + escAt(ev.time) + ')</span>' : '') + '</li>'; }).join('') + '</ul></div>'
                    : '';
                return '<div class="col-12"><div class="border border-primary rounded overflow-hidden">'
                    + '<div class="bg-primary bg-opacity-10 px-3 py-2 fw-bold small d-flex justify-content-between align-items-center flex-wrap gap-2">'
                    + '<span><i class="fas fa-route text-primary me-1"></i> Carrier Live Transit Details (' + escAt(td.carrier || data.courier_transport || '') + ')</span>'
                    + (td.synced_at || data.carrier_last_synced_at ? '<span class="text-muted fw-normal">Synced: ' + escAt(td.synced_at || data.carrier_last_synced_at) + '</span>' : '')
                    + '</div><div class="p-3">' + stepsHtml + '<table class="table table-sm table-borderless mb-0">'
                    + ((td.from || td.to) ? '<tr><th class="text-muted" width="38%">Route</th><td class="fw-semibold">' + escAt(td.from || '-') + ' &rarr; ' + escAt(td.to || '-') + '</td></tr>' : '')
                    + detRows
                    + (td.delivery_branch ? '<tr><th class="text-muted">Branch / Office</th><td class="fw-semibold">' + escAt(td.delivery_branch) + (td.branch_address ? '<div class="small text-muted fw-normal">' + escAt(td.branch_address) + '</div>' : '') + (td.branch_phone ? '<div class="small text-primary fw-normal"><i class="fas fa-phone-alt me-1"></i>' + escAt(td.branch_phone) + '</div>' : '') + '</td></tr>' : '')
                    + '</table>' + tlHtml + '</div></div></div>';
            })(data.carrier_transit_details) : '')
            + (data.waybill_image ? '<div class="col-12"><div class="border rounded p-2 text-center"><div class="small text-muted mb-1">Waybill / LR Image</div><a href="<?= base_url('uploads/custom_trackings') ?>/' + encodeURIComponent(data.waybill_image) + '" class="erp-img-view" data-img-title="Waybill / LR Image"><img src="<?= base_url('uploads/custom_trackings') ?>/' + encodeURIComponent(data.waybill_image) + '" class="img-thumbnail" style="max-height:160px;"></a></div></div>' : '')
            + (data.notes ? '<div class="col-12"><div class="border rounded p-2 bg-light small"><strong>Notes:</strong> ' + escAt(data.notes) + '</div></div>' : '')
            + '</div>';

        bootstrap.Modal.getOrCreateInstance(viewModalEl).show();
    }

    document.addEventListener('click', function(e) {
        var viewBtn = e.target.closest('.view-tracking-btn');
        if (viewBtn) {
            try { openViewModal(JSON.parse(viewBtn.getAttribute('data-track'))); } catch (err) {}
            return;
        }
        var stBtn = e.target.closest('.status-tracking-btn');
        if (stBtn) {
            try { openStatusModal(JSON.parse(stBtn.getAttribute('data-track'))); } catch (err) {}
            return;
        }
        var delBtn = e.target.closest('.delete-custom-btn');
        if (delBtn) {
            var delModalEl = document.getElementById('deleteCustomIndexModal');
            var delForm    = document.getElementById('deleteCustomIndexForm');
            var delTitle   = document.getElementById('deleteCustomIndexTitle');
            if (delModalEl && delForm) {
                delForm.action = '<?= site_url('all_tracking/delete-custom') ?>/' + delBtn.getAttribute('data-id');
                if (delTitle) delTitle.textContent = delBtn.getAttribute('data-title') || 'this custom tracking';
                bootstrap.Modal.getOrCreateInstance(delModalEl).show();
            }
        }
    });

    var viewOpenStBtn = document.getElementById('vcViewOpenStatusBtn');
    if (viewOpenStBtn) {
        viewOpenStBtn.addEventListener('click', function() {
            bootstrap.Modal.getOrCreateInstance(viewModalEl).hide();
            if (currentTrackData) openStatusModal(currentTrackData);
        });
    }

    var stSel = document.getElementById('vcStatusSelect');
    var stDate = document.getElementById('vcStatusDeliveredDate');
    var stClear = document.getElementById('vcStatusClearDateBtn');
    if (stSel && stDate) {
        stSel.addEventListener('change', function() {
            if (this.value === 'Delivered' && !stDate.value) {
                var d = new Date();
                stDate.value = d.toISOString().slice(0, 10);
            }
            toggleCustomDispatchFields();
        });
    }
    if (stClear && stDate) {
        stClear.addEventListener('click', function() {
            stDate.value = '';
        });
    }

    var mTypeSel = document.getElementById('vcStatusTransportType');
    var mCourierSel = document.getElementById('vcStatusCourier');
    var mCourierOpts = mCourierSel ? Array.from(mCourierSel.options).map(function(o) {
        return { value: o.value, text: o.textContent, type: o.getAttribute('data-type') || '' };
    }) : [];
    function filterModalCouriers() {
        if (!mTypeSel || !mCourierSel) return;
        var chosen = mTypeSel.value;
        var cur = mCourierSel.value;
        mCourierSel.innerHTML = '';
        mCourierOpts.forEach(function(o) {
            if (o.value === '' || !chosen || !o.type || o.type === chosen) {
                var opt = document.createElement('option');
                opt.value = o.value;
                opt.textContent = o.text;
                if (o.type) opt.setAttribute('data-type', o.type);
                if (o.value === cur) opt.selected = true;
                mCourierSel.appendChild(opt);
            }
        });
    }
    if (mTypeSel) mTypeSel.addEventListener('change', filterModalCouriers);

    var mWbInp = document.getElementById('vcStatusWaybillImage');
    var mWbPrev = document.getElementById('vcStatusWaybillPreview');
    var mCamBtn = document.getElementById('vcStatusCameraBtn');
    var mCamInp = document.getElementById('vcStatusCameraInput');
    function previewModalWb(file) {
        if (!file || !mWbPrev) return;
        var r = new FileReader();
        r.onload = function(ev) {
            mWbPrev.querySelector('img').src = ev.target.result;
            mWbPrev.classList.remove('d-none');
        };
        r.readAsDataURL(file);
    }
    if (mWbInp) {
        mWbInp.addEventListener('change', function() {
            if (this.files && this.files[0]) previewModalWb(this.files[0]);
        });
    }
    if (mCamBtn && mCamInp) {
        mCamBtn.addEventListener('click', function() { mCamInp.value = ''; mCamInp.click(); });
        mCamInp.addEventListener('change', function() {
            if (!this.files || !this.files.length) return;
            var file = this.files[0];
            try {
                var dt = new DataTransfer();
                dt.items.add(file);
                mWbInp.files = dt.files;
            } catch (e) {}
            previewModalWb(file);
        });
    }

    // Live MSS / AKR status fetch on All Tracking page
    var atMssCsrf = '<?= csrf_hash() ?>';
    var atSyncAllBtn = document.getElementById('atSyncAllCarriersBtn');
    if (atSyncAllBtn) {
        atSyncAllBtn.addEventListener('click', function() {
            if (atSyncAllBtn.disabled) return;
            var orig = atSyncAllBtn.innerHTML;
            atSyncAllBtn.disabled = true;
            atSyncAllBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Syncing...';
            var fd = new FormData();
            fd.append('<?= csrf_token() ?>', atMssCsrf);
            fetch('<?= site_url('invoices/sync-all-carriers') ?>', {
                method: 'POST',
                body: fd,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function(r) {
                return r.text().then(function(txt) {
                    try { return { ok: r.ok, status: r.status, data: JSON.parse(txt) }; }
                    catch (err) { return { ok: false, status: r.status, data: { success: false, message: 'Invalid server response (HTTP ' + r.status + ').', debug_log: ['HTTP Status: ' + r.status, txt.slice(0, 1200)] } }; }
                });
            })
            .then(function(resp) {
                var res = resp.data || {};
                if (res.csrf_hash) atMssCsrf = res.csrf_hash;
                atSyncAllBtn.disabled = false;
                atSyncAllBtn.innerHTML = orig;
                if (!resp.ok || !res.success) {
                    if (typeof window.showMssSyncErrorModal === 'function') {
                        window.showMssSyncErrorModal(res, 'Carrier sync reported errors.');
                    }
                    return;
                }
                location.reload();
            })
            .catch(function(err) {
                atSyncAllBtn.disabled = false;
                atSyncAllBtn.innerHTML = orig;
                if (typeof window.showMssSyncErrorModal === 'function') {
                    window.showMssSyncErrorModal({ message: 'Network error during carrier sync.', debug_log: [String(err)] });
                }
            });
        });
    }
    document.addEventListener('click', function(e) {
        var btn = e.target.closest('.at-fetch-mss-btn');
        if (!btn || btn.disabled) return;
        e.preventDefault();
        e.stopPropagation();

        var invId = btn.getAttribute('data-invoice-id');
        var mode  = btn.getAttribute('data-mode') || 'parcel';
        if (!invId) return;
        var origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

        var fd = new FormData();
        fd.append('<?= csrf_token() ?>', atMssCsrf);
        fd.append('mode', mode);

        fetch('<?= site_url('invoices/sync-carrier-status') ?>/' + invId, {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(r) {
            return r.text().then(function(txt) {
                try { return { ok: r.ok, status: r.status, data: JSON.parse(txt) }; }
                catch (err) { return { ok: false, status: r.status, data: { success: false, message: 'Invalid server response (HTTP ' + r.status + ').', debug_log: ['HTTP Status: ' + r.status, 'Raw response:', txt.slice(0, 1200)] } }; }
            });
        })
        .then(function(resp) {
            var res = resp.data || {};
            if (res.csrf_hash) atMssCsrf = res.csrf_hash;
            if (!resp.ok || !res.success) {
                if (typeof window.showMssSyncErrorModal === 'function') {
                    window.showMssSyncErrorModal(res, 'HTTP ' + resp.status + ' error while fetching MSS status.');
                }
                btn.disabled = false;
                btn.innerHTML = origHtml;
                return;
            }
            var container = btn.closest('tr') || btn.closest('.erp-mobile-card');
            if (container) {
                var cell = container.querySelector('.at-status-cell');
                if (cell) {
                    var sLow = String(res.delivery_status || '').toLowerCase();
                    var bCol = sLow.indexOf('deliver') !== -1 ? 'success' : (sLow.indexOf('cancel') !== -1 ? 'danger' : 'info text-dark');
                    var html = '<span class="badge rounded-pill bg-' + bCol + ' px-2 py-1">' + (res.delivery_status || '') + '</span>';
                    if (res.raw_status && res.raw_status.toLowerCase() !== sLow) {
                        html += '<div class="small mt-1 text-primary fw-semibold">' + res.raw_status + '</div>';
                    }
                    if (res.delivery_branch) {
                        html += '<div class="small text-muted" style="font-size:0.74rem;"><i class="fas fa-map-marker-alt me-1"></i>' + res.delivery_branch + '</div>';
                    }
                    if (res.synced_at) {
                        html += '<div class="small text-muted" style="font-size:0.7rem;"><i class="far fa-clock me-1"></i>Checked: ' + res.synced_at + '</div>';
                    }
                    cell.innerHTML = html;
                }
                var viewBtn = container.querySelector('.view-tracking-btn');
                if (viewBtn) {
                    try {
                        var vp = JSON.parse(viewBtn.getAttribute('data-track') || '{}');
                        vp.status = res.delivery_status || vp.status;
                        if (res.delivered_date) vp.delivered_date = res.delivered_date;
                        vp.carrier_live_status = res.raw_status || vp.carrier_live_status;
                        if (res.transit_details) vp.carrier_transit_details = res.transit_details;
                        if (res.synced_at) vp.carrier_last_synced_at = res.synced_at;
                        viewBtn.setAttribute('data-track', JSON.stringify(vp));
                    } catch (e) {}
                }
            }
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-check text-success"></i>';
            setTimeout(function() { btn.innerHTML = origHtml; }, 2500);
        })
        .catch(function(err) {
            if (typeof window.showMssSyncErrorModal === 'function') {
                window.showMssSyncErrorModal({
                    message: 'Network error while fetching MSS status.',
                    debug_log: ['Client fetch() failed:', String(err && err.message ? err.message : err)]
                });
            }
            btn.disabled = false;
            btn.innerHTML = origHtml;
        });
    });
});
</script>
<?= view('common/_mss_error_log_modal') ?>
<?= $this->endSection() ?>
