<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?>Purchase Bills<?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-3 align-items-center">
    <div class="col-sm-6">
        <h1 class="m-0"><i class="fas fa-file-invoice-dollar text-primary me-2"></i><?= lang('App.bills') ?></h1>
    </div>
    <div class="col-sm-6 text-end">
        <div class="d-inline-flex gap-2 align-items-center">
            <!-- View Mode Toggle: Split View vs Full List View -->
            <button type="button" id="btnToggleSplit" class="btn btn-sm btn-outline-primary fw-semibold shadow-sm" title="Toggle between Split View and Full View">
                <i class="fas fa-expand me-1" id="splitToggleIcon"></i> <span id="splitToggleText"><?= lang('App.full_page_view') ?></span>
            </button>
            <a href="<?= site_url('bills') ?>" class="btn btn-sm btn-outline-secondary" title="<?= esc(lang('App.refresh')) ?>">
                <i class="fas fa-sync-alt me-1"></i> <?= lang('App.refresh') ?>
            </a>
            <?php if (can('bill.create')): ?>
            <a href="<?= site_url('bills/create') ?>" class="btn btn-sm btn-primary">
                <i class="fas fa-plus me-1"></i> <?= lang('App.create_new') ?>
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- Summary Stat Cards -->
<div class="row g-3 mb-3">
    <!-- Total Outstanding Payables -->
    <div class="col-xl-3 col-sm-6">
        <a href="<?= site_url('bills?status=Unpaid') ?>" class="bt-stat bt-g-blue text-decoration-none <?= ($filters['status'] ?? '') === 'Unpaid' ? 'active' : '' ?>">
            <i class="fas fa-hand-holding-usd bt-stat-icon"></i>
            <div class="bt-stat-num">₹<?= number_format($stats['unpaid_amount'] ?? 0, 2) ?></div>
            <div class="bt-stat-label">Total Outstanding Payables (<?= number_format($stats['unpaid_count'] ?? 0) ?>)</div>
            <div class="progress">
                <div class="progress-bar" style="width:100%"></div>
            </div>
        </a>
    </div>

    <!-- Due Today -->
    <div class="col-xl-3 col-sm-6">
        <a href="<?= site_url('bills?status=DueToday') ?>" class="bt-stat bt-g-amber text-decoration-none <?= ($filters['status'] ?? '') === 'DueToday' ? 'active' : '' ?>">
            <i class="fas fa-calendar-day bt-stat-icon"></i>
            <div class="bt-stat-num">₹<?= number_format($stats['due_today_amount'] ?? 0, 2) ?></div>
            <div class="bt-stat-label">Due Today (<?= number_format($stats['due_today_count'] ?? 0) ?>)</div>
            <div class="progress">
                <div class="progress-bar" style="width:<?= (!empty($stats['unpaid_amount']) && $stats['unpaid_amount'] > 0) ? min(100, round(($stats['due_today_amount'] / $stats['unpaid_amount']) * 100)) : 0 ?>%"></div>
            </div>
        </a>
    </div>

    <!-- Due Within 30 Days -->
    <div class="col-xl-3 col-sm-6">
        <a href="<?= site_url('bills?status=DueWithin30') ?>" class="bt-stat bt-g-green text-decoration-none <?= ($filters['status'] ?? '') === 'DueWithin30' ? 'active' : '' ?>">
            <i class="fas fa-calendar-alt bt-stat-icon"></i>
            <div class="bt-stat-num">₹<?= number_format($stats['due_30_amount'] ?? 0, 2) ?></div>
            <div class="bt-stat-label">Due Within 30 Days (<?= number_format($stats['due_30_count'] ?? 0) ?>)</div>
            <div class="progress">
                <div class="progress-bar" style="width:<?= (!empty($stats['unpaid_amount']) && $stats['unpaid_amount'] > 0) ? min(100, round(($stats['due_30_amount'] / $stats['unpaid_amount']) * 100)) : 0 ?>%"></div>
            </div>
        </a>
    </div>

    <!-- Overdue Bills -->
    <div class="col-xl-3 col-sm-6">
        <a href="<?= site_url('bills?status=Overdue') ?>" class="bt-stat bt-g-red text-decoration-none <?= ($filters['status'] ?? '') === 'Overdue' ? 'active' : '' ?>">
            <i class="fas fa-exclamation-triangle bt-stat-icon"></i>
            <div class="bt-stat-num">₹<?= number_format($stats['overdue_amount'] ?? 0, 2) ?></div>
            <div class="bt-stat-label">OverDue Bills (<?= number_format($stats['overdue_count'] ?? 0) ?>)</div>
            <div class="progress">
                <div class="progress-bar" style="width:<?= (!empty($stats['unpaid_amount']) && $stats['unpaid_amount'] > 0) ? min(100, round(($stats['overdue_amount'] / $stats['unpaid_amount']) * 100)) : 0 ?>%"></div>
            </div>
        </a>
    </div>
</div>

<!-- Filter Card -->
<div class="card card-outline card-primary mb-3 shadow-sm">
    <div class="card-header py-2 d-flex justify-content-between align-items-center" style="cursor: pointer;" data-bs-toggle="collapse" data-bs-target="#filterCollapse" aria-expanded="false">
        <h3 class="card-title fw-bold m-0"><i class="fas fa-filter me-1 text-primary"></i> <?= lang('App.filter') ?></h3>
        <?php if (!empty(array_filter($filters ?? []))): ?>
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 small">
                <i class="fas fa-check-circle me-1"></i><?= lang('App.filters_active') ?>
            </span>
        <?php endif; ?>
        <div class="card-tools ms-auto">
            <button type="button" class="btn btn-tool" data-bs-toggle="collapse" data-bs-target="#filterCollapse" aria-label="Toggle Filters">
                <i class="fas fa-plus filter-toggle-icon"></i>
            </button>
        </div>
    </div>
    <div id="filterCollapse" class="collapse">
    <div class="card-body py-3">
        <form method="get" class="row g-2 align-items-end" id="billFilterForm">
            <div class="col-xl-2 col-md-3 col-sm-6">
                <label class="form-label small fw-semibold text-muted mb-1"><?= lang('App.bills') ?> #</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light"><i class="fas fa-hashtag text-muted"></i></span>
                    <input type="text" name="bill_number" class="form-control" placeholder="<?= esc(lang('App.search_placeholder')) ?>" value="<?= esc($filters['bill_number'] ?? '') ?>">
                </div>
            </div>
            <div class="col-xl-2 col-md-3 col-sm-6">
                <label class="form-label small fw-semibold text-muted mb-1"><?= lang('App.vendors') ?></label>
                <select name="vendor_id" class="form-select form-select-sm select2">
                    <option value=""><?= lang('App.all_vendors') ?></option>
                    <?php foreach ($vendors as $vendor): ?>
                        <option value="<?= $vendor['id'] ?>" <?= (isset($filters['vendor_id']) && $filters['vendor_id'] == $vendor['id']) ? 'selected' : '' ?>>
                            <?= esc($vendor['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-xl-2 col-md-3 col-sm-6">
                <label class="form-label small fw-semibold text-muted mb-1"><?= lang('App.status') ?></label>
                <select name="status" class="form-select form-select-sm">
                    <option value=""><?= lang('App.all_statuses') ?></option>
                    <option value="Unpaid" <?= (isset($filters['status']) && $filters['status'] == 'Unpaid') ? 'selected' : '' ?>>Unpaid (Open / Partial / Overdue)</option>
                    <option value="DueToday" <?= (isset($filters['status']) && $filters['status'] == 'DueToday') ? 'selected' : '' ?>>Due Today</option>
                    <option value="DueWithin30" <?= (isset($filters['status']) && $filters['status'] == 'DueWithin30') ? 'selected' : '' ?>>Due Within 30 Days</option>
                    <option value="Overdue" <?= (isset($filters['status']) && $filters['status'] == 'Overdue') ? 'selected' : '' ?>>Overdue</option>
                    <option value="Open" <?= (isset($filters['status']) && $filters['status'] == 'Open') ? 'selected' : '' ?>>Open</option>
                    <option value="Paid" <?= (isset($filters['status']) && $filters['status'] == 'Paid') ? 'selected' : '' ?>>Paid</option>
                    <option value="Partially Paid" <?= (isset($filters['status']) && $filters['status'] == 'Partially Paid') ? 'selected' : '' ?>>Partially Paid</option>
                    <option value="Draft" <?= (isset($filters['status']) && $filters['status'] == 'Draft') ? 'selected' : '' ?>>Draft</option>
                    <option value="Void" <?= (isset($filters['status']) && $filters['status'] == 'Void') ? 'selected' : '' ?>>Void</option>
                </select>
            </div>
            <div class="col-xl-2 col-md-3 col-sm-6">
                <label class="form-label small fw-semibold text-muted mb-1"><?= lang('App.from_date') ?></label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="<?= esc($filters['date_from'] ?? '') ?>">
            </div>
            <div class="col-xl-2 col-md-3 col-sm-6">
                <label class="form-label small fw-semibold text-muted mb-1"><?= lang('App.to_date') ?></label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="<?= esc($filters['date_to'] ?? '') ?>">
            </div>
            <div class="col-xl-2 col-md-3 col-sm-6 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary flex-fill text-nowrap" title="Apply Filters">
                    <i class="fas fa-search me-1"></i>Filter
                </button>
                <a href="<?= site_url('bills') ?>" class="btn btn-sm btn-outline-secondary text-nowrap" title="Reset Filters">
                    <i class="fas fa-undo me-1"></i>Reset
                </a>
            </div>
        </form>
    </div>
    </div>
</div>

<!-- Split View Workspace Layout -->
<div class="row g-3 align-items-start" id="billSplitRow">
    <!-- Center Bills List Column -->
    <div class="col-12 col-xl-5 transition-col" id="billListCol">
        <div class="card card-outline card-secondary shadow-sm mb-3" id="billListCard">
            <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center" id="billListCardHeader">
                <h3 class="card-title fw-bold text-dark m-0"><i class="fas fa-list text-primary me-2"></i>Bills List</h3>
                <span class="text-muted small">Loaded <strong id="loadedBillsCount"><?= count($bills) ?></strong> bills</span>
            </div>
            <div class="card-body p-0 position-relative" id="billListBody">
                <div class="erp-mobile-list p-2 bg-light" id="billMobileList">
                    <?php if (empty($bills)): ?>
                        <div class="text-center py-4 text-muted">No purchase bills found matching criteria.</div>
                    <?php else: ?>
                        <?php
                        $statusColors = [
                            'Draft'          => 'secondary',
                            'Open'           => 'primary',
                            'Paid'           => 'success',
                            'Partially Paid' => 'info',
                            'Overdue'        => 'danger',
                            'Void'           => 'dark',
                        ];
                        ?>
                        <?php foreach ($bills as $b): ?>
                            <?php
                                $bZohoMap = function_exists('zoho_get_mapping') ? zoho_get_mapping('bills', (int) $b['id']) : null;
                                $bSynced  = ($bZohoMap && ($bZohoMap['sync_status'] ?? '') === 'SYNCED');
                                $mColor   = $statusColors[$b['status'] ?? ''] ?? 'secondary';
                            ?>
                            <a href="<?= site_url('bills/view/' . $b['id']) ?>" class="erp-mobile-card <?= !$bSynced ? 'bg-danger-subtle border-danger-subtle' : '' ?>">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div class="fw-bold text-dark" style="white-space: normal; word-break: break-word; line-height: 1.35; min-width: 0; flex: 1 1 auto;">
                                        <?= esc($b['vendor_name']) ?>
                                    </div>
                                    <span class="badge text-bg-<?= $mColor ?> flex-shrink-0" style="font-size:0.68rem;">
                                        <?= esc($b['status']) ?>
                                    </span>
                                </div>
                                <div class="d-flex justify-content-between align-items-start gap-2 mt-1">
                                    <span class="text-muted small" style="white-space: normal; word-break: break-word; min-width: 0; flex: 1 1 auto;">
                                        <?= esc($b['bill_number']) ?> &middot; <?= date('d/m/Y', strtotime($b['bill_date'])) ?>
                                        <?php if (!empty($b['vendor_city'])): ?>
                                            &middot; <?= esc($b['vendor_city']) ?>
                                        <?php endif; ?>
                                    </span>
                                    <span class="fw-bold small text-dark" style="flex: 0 0 auto; white-space: nowrap;">
                                        &#8377;<?= format_inr((float)$b['total_amount']) ?>
                                    </span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                        <?php if (count($bills) >= 20): ?>
                            <div class="text-center pt-1 pb-2" id="billMobileLoadMoreWrap">
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-4" onclick="loadMoreBills()">
                                    View More <i class="fas fa-chevron-down ms-1"></i>
                                </button>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <div id="billListScrollContainer" class="erp-desktop-wrap" style="overflow-y: auto; overflow-x: hidden;">
                    <table class="table table-hover align-middle mb-0 w-100" id="billsMasterTable" data-no-enhance="true" style="table-layout: fixed;">
                        <thead class="table-light sticky-top bg-light" style="z-index: 10;">
                            <tr>
                                <th style="width: 32%;">Bill #</th>
                                <th style="width: 38%;">Vendor</th>
                                <th class="text-end" style="width: 20%;">Total</th>
                                <th class="text-center" style="width: 10%;"></th>
                            </tr>
                        </thead>
                        <tbody id="billsMasterTbody">
                            <?php if (empty($bills)): ?>
                                <tr id="noBillsRow">
                                    <td colspan="4" class="text-center py-5 text-muted">
                                        <i class="fas fa-file-invoice-dollar fa-3x text-muted mb-3 d-block opacity-50"></i>
                                        No purchase bills found matching criteria.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($bills as $idx => $b): ?>
                                    <?php
                                    $statusColors = [
                                        'Draft'          => 'secondary',
                                        'Open'           => 'primary',
                                        'Paid'           => 'success',
                                        'Partially Paid' => 'info',
                                        'Overdue'        => 'danger',
                                        'Void'           => 'dark'
                                    ];
                                    $color = $statusColors[$b['status']] ?? 'secondary';
                                    $bZohoMap = function_exists('zoho_get_mapping') ? zoho_get_mapping('bills', (int) $b['id']) : null;
                                    $bSynced  = ($bZohoMap && ($bZohoMap['sync_status'] ?? '') === 'SYNCED');
                                    ?>
                                    <tr class="bill-row cursor-pointer <?= !$bSynced ? 'table-danger' : '' ?> <?= $idx === 0 ? 'table-active border-primary' : '' ?>" 
                                        data-id="<?= $b['id'] ?>"
                                        id="bill-row-<?= $b['id'] ?>"
                                        style="cursor: pointer;">
                                        <td class="text-truncate">
                                            <div class="fw-bold text-primary text-truncate"><?= esc($b['bill_number']) ?></div>
                                            <small class="text-muted d-block"><?= date('d/m/Y', strtotime($b['bill_date'])) ?></small>
                                            <span class="badge text-bg-<?= $color ?>" style="font-size:0.68rem;"><?= esc($b['status']) ?></span>
                                        </td>
                                        <td class="text-truncate">
                                            <div class="fw-semibold text-dark text-truncate" title="<?= esc($b['vendor_name']) ?>"><?= esc($b['vendor_name']) ?></div>
                                            <small class="text-muted d-block text-truncate">
                                                <?= !empty($b['vendor_city']) ? esc($b['vendor_city']) : '-' ?>
                                            </small>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <div class="fw-bold text-dark fs-6">₹<?= number_format($b['total_amount'], 2) ?></div>
                                            <small class="text-danger d-block">Bal: ₹<?= number_format($b['balance'], 2) ?></small>
                                        </td>
                                        <td class="text-center">
                                            <a href="<?= site_url('bills/view/' . $b['id']) ?>?mode=single" class="btn btn-sm btn-light border p-1" title="Open Standalone Page">
                                                <i class="fas fa-external-link-alt text-muted"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>

                    <!-- Infinite Scroll Spinner -->
                    <div id="infiniteScrollSpinner" class="text-center py-2 bg-light border-top" style="display: none;">
                        <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                        <small class="text-muted fw-semibold">Loading 20 more bills...</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Side Bill View Column (hidden on mobile) -->
    <div class="col-xl-7 transition-col d-none d-xl-block" id="billDetailCol">
        <div class="card card-outline card-info shadow-sm mb-3" id="billDetailCard">
            <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center" id="billDetailCardHeader">
                <h5 class="card-title fw-bold text-dark m-0" id="detailPaneTitle">
                    <i class="fas fa-eye text-primary me-2"></i>Bill Details
                </h5>
                <div class="d-flex align-items-center gap-2">
                    <a href="#" id="btnOpenSinglePage" class="btn btn-sm btn-light border fw-semibold shadow-sm text-dark" target="_blank" title="Open in standalone full page">
                        <i class="fas fa-external-link-alt me-1 text-primary"></i> Single Page View
                    </a>
                </div>
            </div>
            <!-- Bill Details Container: natural height, no inner scroll -->
            <div class="card-body p-3" id="billDetailContainer" style="overflow: visible;">
                <div class="text-center py-5 text-muted" id="detailPlaceholder">
                    <div class="spinner-border text-primary mb-2" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <div class="text-muted">Loading bill details...</div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.bill-row {
    transition: background-color 0.15s ease-in-out;
}
.bill-row:hover {
    background-color: #f1f5f9 !important;
}
.bill-row.table-active {
    background-color: #e0f2fe !important;
    border-left: 4px solid #0284c7 !important;
}
.transition-col {
    transition: all 0.25s ease-in-out;
}
</style>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const listCol = document.getElementById('billListCol');
    const detailCol = document.getElementById('billDetailCol');
    const splitBtn = document.getElementById('btnToggleSplit');
    const splitText = document.getElementById('splitToggleText');
    const splitIcon = document.getElementById('splitToggleIcon');
    const container = document.getElementById('billDetailContainer');
    const fullPageBtn = document.getElementById('btnOpenSinglePage');
    const scrollContainer = document.getElementById('billListScrollContainer');
    const tbody = document.getElementById('billsMasterTbody');
    const spinner = document.getElementById('infiniteScrollSpinner');
    const countBadge = document.getElementById('loadedBillsCount');

    const isMobile = window.innerWidth < 1200;
    let isSplitOn = !isMobile;
    let activeBillId = null;
    let currentOffset = document.querySelectorAll('.bill-row').length;
    let isLoadingMore = false;
    let hasMoreRows = true;

    // Load bill details via AJAX into the right pane
    window.loadBillDetail = function(billId) {
        if (!billId) return;
        activeBillId = billId;
        try { sessionStorage.setItem('erp_split_active_bills', String(billId)); } catch (e) {}

        document.querySelectorAll('.bill-row').forEach(r => r.classList.remove('table-active', 'border-primary'));
        const activeRow = document.getElementById('bill-row-' + billId);
        if (activeRow) {
            activeRow.classList.add('table-active');
        }

        if (fullPageBtn) {
            fullPageBtn.href = '<?= site_url('bills/view/') ?>' + billId + '?mode=single';
        }

        if (scrollContainer) {
            scrollContainer.style.height = '';
            scrollContainer.style.maxHeight = '';
        }

        container.innerHTML = `
            <div class="text-center py-5 text-muted">
                <div class="spinner-border text-primary mb-2" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <div class="text-muted">Loading bill #${billId}...</div>
            </div>
        `;

        fetch('<?= site_url('bills/view/') ?>' + billId + '?ajax=1', {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'text/html, */*'
            }
        })
        .then(response => {
            if (!response.ok) throw new Error('HTTP ' + response.status + ': Bill details could not be loaded.');
            return response.text();
        })
        .then(html => {
            if (html.includes('login-box') || html.includes('Sign in to start your session')) {
                container.innerHTML = `
                    <div class="alert alert-warning m-3">
                        <i class="fas fa-sign-in-alt me-2"></i> Your session has expired. Please <a href="<?= site_url('login') ?>" target="_blank" class="alert-link">log in again</a> and refresh this page.
                    </div>
                `;
                return;
            }
            container.innerHTML = html;
            requestAnimationFrame(() => {
                syncPaneHeights();
            });
        })
        .catch(err => {
            container.innerHTML = `
                <div class="alert alert-danger m-3">
                    <i class="fas fa-exclamation-triangle me-2"></i> ${err.message}
                    <div class="mt-2">
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="loadBillDetail(${billId})">
                            <i class="fas fa-redo me-1"></i> Retry
                        </button>
                    </div>
                </div>
            `;
            requestAnimationFrame(() => {
                syncPaneHeights();
            });
        });
    };

    // Calculate height of 20 table rows dynamically
    function getTwentyRowsHeight() {
        const rows = tbody.querySelectorAll('.bill-row');
        if (rows.length > 0) {
            let total = 0;
            const count = Math.min(20, rows.length);
            for (let i = 0; i < count; i++) {
                total += rows[i].offsetHeight || 48;
            }
            if (rows.length < 20) {
                const avg = total / rows.length;
                total += avg * (20 - rows.length);
            }
            const thead = document.querySelector('#billsMasterTable thead');
            const theadH = thead ? thead.offsetHeight : 42;
            return Math.ceil(total + theadH + 4);
        }
        return 980;
    }

    // Synchronize heights:
    // Expands when detail is taller, shrinks back to natural height (minimum 20 rows)
    function syncPaneHeights() {
        if (!isSplitOn || window.innerWidth < 1200) {
            if (scrollContainer) {
                scrollContainer.style.height = '';
                scrollContainer.style.maxHeight = '';
                scrollContainer.style.overflowY = 'visible';
            }
            return;
        }

        const detailCard = document.getElementById('billDetailCard');
        const detailContainer = document.getElementById('billDetailContainer');
        const listHeader = document.getElementById('billListCardHeader');
        if (!scrollContainer) return;

        const minHeight = getTwentyRowsHeight();

        let targetScrollHeight = minHeight;
        if (detailCard && detailContainer) {
            const listHeaderHeight = listHeader ? listHeader.offsetHeight : 45;
            const detailCardHeader = document.getElementById('billDetailCardHeader');
            const detailHeaderHeight = detailCardHeader ? detailCardHeader.offsetHeight : 45;
            const detailContentHeight = detailContainer.scrollHeight || detailContainer.offsetHeight || 0;
            const naturalDetailCardHeight = detailHeaderHeight + detailContentHeight;

            targetScrollHeight = Math.max(minHeight, naturalDetailCardHeight - listHeaderHeight);
        }

        scrollContainer.style.height = targetScrollHeight + 'px';
        scrollContainer.style.maxHeight = targetScrollHeight + 'px';
        scrollContainer.style.overflowY = 'auto';
    }

    // Watch for detail content size changes
    if (window.ResizeObserver) {
        let isSyncing = false;
        const resizeObserver = new ResizeObserver(() => {
            if (isSyncing) return;
            isSyncing = true;
            syncPaneHeights();
            setTimeout(() => { isSyncing = false; }, 50);
        });
        const detailContainerEl = document.getElementById('billDetailContainer');
        if (detailContainerEl) {
            resizeObserver.observe(detailContainerEl);
        }
    }

    window.addEventListener('resize', syncPaneHeights);
    syncPaneHeights();

    // Attach row click listeners
    function bindRowClicks(scope) {
        const rowsToBind = (scope || document).querySelectorAll('.bill-row:not([data-bound])');
        rowsToBind.forEach(row => {
            row.setAttribute('data-bound', '1');
            row.addEventListener('click', function(e) {
                if (e.target.closest('a') || e.target.closest('button')) {
                    return;
                }
                const id = this.getAttribute('data-id');
                if (window.innerWidth < 1200 || !isSplitOn) {
                    window.location.href = '<?= site_url('bills/view/') ?>' + id + '?mode=single';
                } else {
                    loadBillDetail(id);
                }
            });
        });
    }

    bindRowClicks(tbody);

    // Auto-load previously selected (or first) bill on page load (desktop only)
    const initialRows = document.querySelectorAll('.bill-row');
    if (initialRows.length > 0) {
        let savedId = null;
        try { savedId = sessionStorage.getItem('erp_split_active_bills'); } catch (e) {}
        const savedRow = savedId ? document.getElementById('bill-row-' + savedId) : null;
        const targetId = savedRow ? savedId : initialRows[0].getAttribute('data-id');
        if (window.innerWidth >= 1200 && isSplitOn) {
            loadBillDetail(targetId);
            if (savedRow) savedRow.scrollIntoView({ block: 'nearest' });
        }
    } else {
        container.innerHTML = '<div class="text-center py-5 text-muted">No purchase bills found.</div>';
    }

    // Infinite scroll handler
    if (scrollContainer) {
        scrollContainer.addEventListener('scroll', function() {
            if (isLoadingMore || !hasMoreRows) return;
            const distanceToBottom = scrollContainer.scrollHeight - (scrollContainer.scrollTop + scrollContainer.clientHeight);
            if (distanceToBottom <= 100) {
                loadMoreBills();
            }
        });
    }

    function loadMoreBills() {
        if (isLoadingMore || !hasMoreRows) return;
        isLoadingMore = true;
        if (spinner) spinner.style.display = 'block';

        const filterForm = document.getElementById('billFilterForm');
        const params = new URLSearchParams(filterForm ? new FormData(filterForm) : []);
        params.set('load_more', '1');
        params.set('offset', currentOffset);
        params.set('limit', '20');

        fetch('<?= site_url('bills') ?>?' + params.toString(), {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'text/html, */*'
            }
        })
        .then(response => {
            if (!response.ok) throw new Error('Network error: ' + response.status);
            return response.text();
        })
        .then(html => {
            if (!html || html.trim() === '') {
                hasMoreRows = false;
                if (spinner) {
                    spinner.innerHTML = '<small class="text-muted"><i class="fas fa-check-circle me-1 text-success"></i>All bills loaded.</small>';
                    spinner.style.display = 'block';
                }
            } else {
                tbody.insertAdjacentHTML('beforeend', html);
                const newlyAdded = tbody.querySelectorAll('.bill-row:not([data-bound])');
                const mobileList = document.getElementById('billMobileList');
                const mobileLoadWrap = document.getElementById('billMobileLoadMoreWrap');
                if (mobileList) {
                    const escapeHtml = (s) => String(s || '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
                    newlyAdded.forEach(tr => {
                        const id = tr.dataset.id;
                        const docNo = tr.querySelector('td:nth-child(1) .fw-bold')?.textContent.trim() || '';
                        const docDate = tr.querySelector('td:nth-child(1) small')?.textContent.trim() || '';
                        const party = tr.querySelector('td:nth-child(2) .fw-semibold')?.textContent.trim() || '';
                        const amt = tr.querySelector('td:nth-child(3) .fw-bold')?.textContent.trim() || '';
                        const statusEl = tr.querySelector('td:nth-child(1) .badge');
                        const statusHtml = statusEl ? `<span class="${statusEl.className} flex-shrink-0" style="font-size:0.68rem;">${escapeHtml(statusEl.textContent.trim())}</span>` : '';
                        const unsyncedCls = tr.classList.contains('table-danger') ? ' bg-danger-subtle border-danger-subtle' : '';
                        const cardHtml = `
                            <a href="<?= site_url('bills/view/') ?>${id}" class="erp-mobile-card${unsyncedCls}">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div class="fw-bold text-dark" style="white-space: normal; word-break: break-word; line-height: 1.35; min-width: 0; flex: 1 1 auto;">${escapeHtml(party)}</div>
                                    ${statusHtml}
                                </div>
                                <div class="d-flex justify-content-between align-items-start gap-2 mt-1">
                                    <span class="text-muted small" style="white-space: normal; word-break: break-word; min-width: 0; flex: 1 1 auto;">${escapeHtml(docNo)} &middot; ${escapeHtml(docDate)}</span>
                                    <span class="fw-bold small text-dark" style="flex: 0 0 auto; white-space: nowrap;">${escapeHtml(amt)}</span>
                                </div>
                            </a>`;
                        if (mobileLoadWrap) {
                            mobileLoadWrap.insertAdjacentHTML('beforebegin', cardHtml);
                        } else {
                            mobileList.insertAdjacentHTML('beforeend', cardHtml);
                        }
                    });
                }
                currentOffset += newlyAdded.length;
                if (countBadge) {
                    countBadge.textContent = document.querySelectorAll('.bill-row').length;
                }
                bindRowClicks(tbody);
                syncPaneHeights();

                if (newlyAdded.length < 20) {
                    hasMoreRows = false;
                    if (mobileLoadWrap) mobileLoadWrap.remove();
                    if (spinner) {
                        spinner.innerHTML = '<small class="text-muted"><i class="fas fa-check-circle me-1 text-success"></i>All bills loaded.</small>';
                        spinner.style.display = 'block';
                    }
                } else if (spinner) {
                    spinner.style.display = 'none';
                }
            }
        })
        .catch(err => {
            console.error('Error loading more bills:', err);
            if (spinner) {
                spinner.innerHTML = `<small class="text-danger"><i class="fas fa-exclamation-triangle me-1"></i>Failed to load more (${err.message}). <a href="javascript:void(0)" onclick="loadMoreBills()" class="fw-bold">Retry</a></small>`;
                spinner.style.display = 'block';
            }
        })
        .finally(() => {
            isLoadingMore = false;
        });
    }

    // Toggle View Mode: Split View (Default) <-> Full View
    if (splitBtn) {
        splitBtn.addEventListener('click', function() {
            isSplitOn = !isSplitOn;
            if (isSplitOn) {
                listCol.className = 'col-12 col-xl-5 transition-col';
                detailCol.classList.remove('d-none');
                detailCol.style.display = 'block';
                splitText.textContent = 'Full View';
                splitIcon.className = 'fas fa-expand me-1';
                splitBtn.classList.remove('btn-primary');
                splitBtn.classList.add('btn-outline-primary');
                if (activeBillId) {
                    loadBillDetail(activeBillId);
                } else {
                    syncPaneHeights();
                }
            } else {
                listCol.className = 'col-12 transition-col';
                detailCol.classList.add('d-none');
                detailCol.style.display = 'none';
                splitText.textContent = 'Split View';
                splitIcon.className = 'fas fa-columns me-1';
                splitBtn.classList.remove('btn-outline-primary');
                splitBtn.classList.add('btn-primary');
                syncPaneHeights();
            }
        });
    }
});
</script>
<?= $this->endSection() ?>
