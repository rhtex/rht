<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?>Invoices<?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-3 align-items-center">
    <div class="col-sm-6">
        <h1 class="m-0"><i class="fas fa-file-invoice-dollar text-primary me-2"></i><?= lang('App.invoices') ?></h1>
    </div>
    <div class="col-sm-6 text-end">
        <div class="d-inline-flex gap-2 align-items-center">
            <!-- View Mode Toggle: Split View vs Full List View -->
            <button type="button" id="btnToggleSplit" class="btn btn-sm btn-outline-primary fw-semibold shadow-sm" title="Toggle between Split View and Full View">
                <i class="fas fa-expand me-1" id="splitToggleIcon"></i> <span id="splitToggleText"><?= lang('App.full_page_view') ?></span>
            </button>
            <a href="<?= site_url('invoices') ?>" class="btn btn-sm btn-outline-secondary" title="<?= esc(lang('App.refresh')) ?>">
                <i class="fas fa-sync-alt me-1"></i> <?= lang('App.refresh') ?>
            </a>
            <?php if (can('invoice.create')): ?>
            <a href="<?= site_url('invoices/create') ?>" class="btn btn-sm btn-primary">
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
    <!-- Total Outstanding Receivables (current and Due) -->
    <div class="col-xl-3 col-sm-6">
        <a href="<?= site_url('invoices?status=Unpaid') ?>" class="bt-stat bt-g-blue text-decoration-none <?= in_array($filters['status'] ?? '', ['Unpaid', 'Open', 'Overdue', 'Partially Paid']) ? 'active' : '' ?>">
            <i class="fas fa-hand-holding-usd bt-stat-icon"></i>
            <div class="bt-stat-num">₹<?= number_format($stats['total_receivables'] ?? 0, 2) ?></div>
            <div class="bt-stat-label">Total Outstanding Receivables</div>
            <div class="progress"><div class="progress-bar" style="width:100%"></div></div>
        </a>
    </div>

    <!-- Overdue Invoice Amount -->
    <div class="col-xl-3 col-sm-6">
        <a href="<?= site_url('invoices?status=Overdue') ?>" class="bt-stat bt-g-red text-decoration-none <?= ($filters['status'] ?? '') === 'Overdue' ? 'active' : '' ?>">
            <i class="fas fa-exclamation-triangle bt-stat-icon"></i>
            <div class="bt-stat-num">₹<?= number_format($stats['overdue_amount'] ?? 0, 2) ?></div>
            <div class="bt-stat-label">Overdue Invoice Amount (<?= $stats['overdue_count'] ?? 0 ?>)</div>
            <div class="progress">
                <div class="progress-bar" style="width:<?= (!empty($stats['total_receivables']) && $stats['total_receivables'] > 0) ? min(100, round(($stats['overdue_amount'] / $stats['total_receivables']) * 100)) : 0 ?>%"></div>
            </div>
        </a>
    </div>

    <!-- Current Invoice Amount -->
    <div class="col-xl-3 col-sm-6">
        <a href="<?= site_url('invoices?status=Open') ?>" class="bt-stat bt-g-green text-decoration-none">
            <i class="fas fa-calendar-check bt-stat-icon"></i>
            <div class="bt-stat-num">₹<?= number_format($stats['current_amount'] ?? 0, 2) ?></div>
            <div class="bt-stat-label">Current Invoice Amount (<?= $stats['current_count'] ?? 0 ?>)</div>
            <div class="progress">
                <div class="progress-bar" style="width:<?= (!empty($stats['total_receivables']) && $stats['total_receivables'] > 0) ? min(100, round(($stats['current_amount'] / $stats['total_receivables']) * 100)) : 0 ?>%"></div>
            </div>
        </a>
    </div>

    <!-- Average No. of Days for Getting Paid -->
    <div class="col-xl-3 col-sm-6">
        <div class="bt-stat bt-g-purple" style="cursor:default;">
            <i class="fas fa-stopwatch bt-stat-icon"></i>
            <div class="bt-stat-num"><?= (int) ($stats['avg_days_to_pay'] ?? 0) ?> <span style="font-size: 0.72rem; font-weight: normal;">Days</span></div>
            <div class="bt-stat-label">Avg. Days for Getting Paid</div>
            <div class="progress"><div class="progress-bar" style="width:100%"></div></div>
        </div>
    </div>
</div>

<!-- Filter Card -->
<div class="card card-outline card-primary mb-3 shadow-sm">
    <div class="card-header py-2 text-white d-flex justify-content-between align-items-center" style="cursor: pointer;" data-bs-toggle="collapse" data-bs-target="#filterCollapse" aria-expanded="false">
        <h3 class="card-title fw-bold mb-0"><i class="fas fa-filter me-1"></i> <?= lang('App.filter') ?></h3>
        <div class="card-tools ms-auto">
            <button type="button" class="btn btn-tool" data-bs-toggle="collapse" data-bs-target="#filterCollapse" aria-label="Toggle Filters">
                <i class="fas fa-plus filter-toggle-icon"></i>
            </button>
        </div>
    </div>
    <div id="filterCollapse" class="collapse">
    <div class="card-body">
        <form method="get" class="row g-2 align-items-end" id="invoiceFilterForm">
            <div class="col-lg-2 col-md-4 col-sm-6">
                <label class="form-label"><?= lang('App.invoices') ?> #</label>
                <input type="text" name="invoice_number" id="filter_invoice_number" class="form-control" placeholder="<?= esc(lang('App.search_placeholder')) ?>" value="<?= esc($filters['invoice_number'] ?? '') ?>">
            </div>
            <div class="col-lg-3 col-md-4 col-sm-6">
                <label class="form-label"><?= lang('App.customers') ?></label>
                <select name="customer_id" id="filter_customer_id" class="form-select select2">
                    <option value=""><?= lang('App.all_customers') ?></option>
                    <?php foreach ($customers as $customer): ?>
                        <option value="<?= $customer['id'] ?>" <?= (isset($filters['customer_id']) && $filters['customer_id'] == $customer['id']) ? 'selected' : '' ?>>
                            <?= esc($customer['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-4 col-sm-6">
                <label class="form-label"><?= lang('App.status') ?></label>
                <select name="status" id="filter_status" class="form-select">
                    <option value=""><?= lang('App.all_statuses') ?></option>
                    <option value="Unpaid" <?= (isset($filters['status']) && $filters['status'] == 'Unpaid') ? 'selected' : '' ?>>Unpaid (Open / Partial / Overdue)</option>
                    <option value="Draft" <?= (isset($filters['status']) && $filters['status'] == 'Draft') ? 'selected' : '' ?>>Draft</option>
                    <option value="Open" <?= (isset($filters['status']) && $filters['status'] == 'Open') ? 'selected' : '' ?>>Open</option>
                    <option value="Paid" <?= (isset($filters['status']) && $filters['status'] == 'Paid') ? 'selected' : '' ?>>Paid</option>
                    <option value="Partially Paid" <?= (isset($filters['status']) && $filters['status'] == 'Partially Paid') ? 'selected' : '' ?>>Partially Paid</option>
                    <option value="Overdue" <?= (isset($filters['status']) && $filters['status'] == 'Overdue') ? 'selected' : '' ?>>Overdue</option>
                    <option value="Void" <?= (isset($filters['status']) && $filters['status'] == 'Void') ? 'selected' : '' ?>>Void</option>
                </select>
            </div>
            <div class="col-lg-2 col-md-4 col-sm-6">
                <label class="form-label"><?= lang('App.from_date') ?></label>
                <input type="date" name="date_from" id="filter_date_from" class="form-control" value="<?= esc($filters['date_from'] ?? '') ?>">
            </div>
            <div class="col-lg-2 col-md-4 col-sm-6">
                <label class="form-label"><?= lang('App.to_date') ?></label>
                <input type="date" name="date_to" id="filter_date_to" class="form-control" value="<?= esc($filters['date_to'] ?? '') ?>">
            </div>
            <div class="col-lg-1 col-md-4 col-12 d-flex gap-1">
                <button type="submit" class="btn btn-primary w-100" title="<?= esc(lang('App.apply_filters')) ?>"><i class="fas fa-search"></i></button>
                <a href="<?= site_url('invoices') ?>" class="btn btn-outline-secondary" title="<?= esc(lang('App.reset_filters')) ?>"><i class="fas fa-undo"></i></a>
            </div>
        </form>
    </div>
    </div>
</div>

<!-- Split View Workspace Layout -->
<div class="row g-3 align-items-start" id="invoiceSplitRow">
    <!-- Center Invoices List Column -->
    <div class="col-12 col-xl-5 transition-col" id="invoiceListCol">
        <div class="card card-outline card-secondary shadow-sm mb-3" id="invoiceListCard">
            <div class="card-header text-white py-2 d-flex justify-content-between align-items-center" id="invoiceListCardHeader" style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%) !important;">
                <h3 class="card-title fw-bold text-white m-0"><i class="fas fa-list me-2"></i>Invoice List</h3>
                <span class="badge bg-light text-dark fw-semibold">Loaded <strong id="loadedInvoicesCount"><?= count($invoices) ?></strong> invoices</span>
            </div>
            <div class="card-body p-0 position-relative" id="invoiceListBody">
                <div class="erp-mobile-list p-2 bg-light" id="invoiceMobileList">
                    <?php if (empty($invoices)): ?>
                        <div class="text-center py-4 text-muted">No invoices found matching criteria.</div>
                    <?php else: ?>
                        <?php
                        $mobileStatusColors = [
                            'Draft'          => 'secondary',
                            'Open'           => 'primary',
                            'Paid'           => 'success',
                            'Partially Paid' => 'info',
                            'Overdue'        => 'danger',
                            'Void'           => 'dark'
                        ];
                        ?>
                        <?php foreach ($invoices as $invoice): ?>
                            <?php
                                $mColor = $mobileStatusColors[$invoice['status']] ?? 'secondary';
                                $iZohoMap = function_exists('zoho_get_mapping') ? zoho_get_mapping('invoices', (int) $invoice['id']) : null;
                                $iSynced  = ($iZohoMap && ($iZohoMap['sync_status'] ?? '') === 'SYNCED');
                            ?>
                            <a href="<?= site_url('invoices/view/' . $invoice['id']) ?>" class="erp-mobile-card <?= !$iSynced ? 'bg-danger-subtle border-danger-subtle' : '' ?>">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div class="fw-bold text-dark" style="white-space: normal; word-break: break-word; line-height: 1.35; min-width: 0; flex: 1 1 auto;">
                                        <?= esc($invoice['customer_name']) ?>
                                    </div>
                                    <span class="badge text-bg-<?= $mColor ?>" style="font-size: 0.68rem; flex: 0 0 auto;">
                                        <?= esc($invoice['status']) ?>
                                    </span>
                                </div>
                                <div class="d-flex justify-content-between align-items-start gap-2 mt-1">
                                    <span class="text-muted small" style="white-space: normal; word-break: break-word; min-width: 0; flex: 1 1 auto;">
                                        <?= esc($invoice['invoice_number']) ?> &middot; <?= date('d/m/Y', strtotime($invoice['invoice_date'])) ?>
                                    </span>
                                    <span class="fw-bold small text-dark" style="flex: 0 0 auto; white-space: nowrap;">
                                        &#8377;<?= format_inr((float)$invoice['total_amount']) ?>
                                    </span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                        <?php if (count($invoices) >= 20): ?>
                            <div class="text-center pt-1 pb-2" id="invoiceMobileLoadMoreWrap">
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-4" onclick="loadMoreInvoices()">
                                    View More <i class="fas fa-chevron-down ms-1"></i>
                                </button>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <div id="invoiceListScrollContainer" class="erp-desktop-wrap" style="overflow-y: auto; overflow-x: hidden;">
                <table class="table table-hover align-middle mb-0 w-100" id="invoicesMasterTable" data-no-enhance="true">
                    <thead class="table-light sticky-top bg-light" style="z-index: 10;">
                        <tr>
                            <th style="width: 28%;">Invoice</th>
                            <th>Customer</th>
                            <th class="text-end text-nowrap" style="width: 1%;">Amount</th>
                            <th class="text-center" style="width: 42px;"></th>
                        </tr>
                    </thead>
                    <tbody id="invoicesMasterTbody">
                        <?php if (empty($invoices)): ?>
                            <tr id="noInvoicesRow">
                                <td colspan="4" class="text-center py-5 text-muted">
                                    <i class="fas fa-file-invoice fa-3x text-muted mb-3 d-block opacity-50"></i>
                                    No invoices found matching criteria.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($invoices as $idx => $invoice): ?>
                                <?php
                                $statusColors = [
                                    'Draft'          => 'secondary',
                                    'Open'           => 'primary',
                                    'Paid'           => 'success',
                                    'Partially Paid' => 'info',
                                    'Overdue'        => 'danger',
                                    'Void'           => 'dark'
                                ];
                                $color = $statusColors[$invoice['status']] ?? 'secondary';
                                $iZohoMap = function_exists('zoho_get_mapping') ? zoho_get_mapping('invoices', (int) $invoice['id']) : null;
                                $iSynced  = ($iZohoMap && ($iZohoMap['sync_status'] ?? '') === 'SYNCED');
                                ?>
                                <tr class="invoice-row cursor-pointer <?= !$iSynced ? 'table-danger' : '' ?> <?= $idx === 0 ? 'table-active border-primary' : '' ?>" 
                                    data-id="<?= $invoice['id'] ?>"
                                    id="inv-row-<?= $invoice['id'] ?>"
                                    style="cursor: pointer;">
                                    <td style="white-space: normal; word-break: break-word;">
                                        <div class="fw-bold text-primary"><?= esc($invoice['invoice_number']) ?></div>
                                        <small class="text-muted d-block"><?= date('d/m/Y', strtotime($invoice['invoice_date'])) ?></small>
                                        <span class="badge text-bg-<?= $color ?>" style="font-size:0.68rem;"><?= esc($invoice['status']) ?></span>
                                    </td>
                                    <td style="white-space: normal; word-break: break-word;">
                                        <div class="fw-semibold text-dark">
                                            <?= esc($invoice['customer_name']) ?>
                                        </div>
                                        <?php if (!empty($invoice['customer_city'])): ?>
                                            <small class="text-muted d-block"><i class="fas fa-map-marker-alt text-danger me-1"></i><?= esc($invoice['customer_city']) ?></small>
                                        <?php endif; ?>
                                        <?php if (!empty($invoice['so_number'])): ?>
                                            <span class="badge bg-light text-secondary border small" style="font-size:0.65rem;">SO: <?= esc($invoice['so_number']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <div class="fw-bold text-dark">₹<?= number_format($invoice['total_amount'], 2) ?></div>
                                        <?php if ($invoice['balance'] > 0): ?>
                                            <small class="text-danger fw-semibold d-block">Bal: ₹<?= number_format($invoice['balance'], 2) ?></small>
                                        <?php else: ?>
                                            <small class="text-success d-block"><i class="fas fa-check me-1"></i>Paid</small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <a href="<?= site_url('invoices/view/' . $invoice['id']) ?>?mode=single" 
                                           class="btn btn-sm btn-outline-secondary p-1" 
                                           title="Open Standalone Single Page View"
                                           onclick="event.stopPropagation();">
                                            <i class="fas fa-external-link-alt"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <!-- Infinite Scroll Loading Indicator -->
                <div id="infiniteScrollSpinner" class="text-center py-2 bg-light border-top" style="display: none;">
                    <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                    <small class="text-muted fw-semibold">Loading 20 more invoices...</small>
                </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Side Invoice View Column (No scrollbar, full content flows naturally; hidden on mobile) -->
    <div class="col-xl-7 transition-col d-none d-xl-block" id="invoiceDetailCol">
        <div class="card card-outline card-primary shadow-sm mb-3" id="invoiceDetailCard">
            <div class="card-header text-white py-2 d-flex justify-content-between align-items-center" id="invoiceDetailCardHeader" style="background: linear-gradient(135deg, #4338ca 0%, #6366f1 100%) !important;">
                <h5 class="card-title fw-bold text-white m-0" id="detailPaneTitle">
                    <i class="fas fa-eye me-2"></i>Invoice Details
                </h5>
                <div class="d-flex align-items-center gap-2">
                    <a href="#" id="btnOpenSinglePage" class="btn btn-sm btn-light border fw-semibold shadow-sm text-dark" target="_blank" title="Open this invoice in standalone full page">
                        <i class="fas fa-external-link-alt me-1 text-primary"></i> Single Page View
                    </a>
                </div>
            </div>
            <!-- Invoice Details: No inner scrollbar, expands cleanly to full content height -->
            <div class="card-body p-3" id="invoiceDetailContainer" style="overflow: visible;">
                <div class="text-center py-5 text-muted" id="detailPlaceholder">
                    <div class="spinner-border text-primary mb-2" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <div class="text-muted">Loading invoice details...</div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.invoice-row {
    transition: background-color 0.15s ease-in-out;
}
.invoice-row:hover {
    background-color: #f1f5f9 !important;
}
.invoice-row.table-active {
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
    const listCol = document.getElementById('invoiceListCol');
    const detailCol = document.getElementById('invoiceDetailCol');
    const splitBtn = document.getElementById('btnToggleSplit');
    const splitText = document.getElementById('splitToggleText');
    const splitIcon = document.getElementById('splitToggleIcon');
    const container = document.getElementById('invoiceDetailContainer');
    const fullPageBtn = document.getElementById('btnOpenSinglePage');
    const scrollContainer = document.getElementById('invoiceListScrollContainer');
    const tbody = document.getElementById('invoicesMasterTbody');
    const spinner = document.getElementById('infiniteScrollSpinner');
    const countBadge = document.getElementById('loadedInvoicesCount');

    // Default is split view: ON for desktop (lg+), OFF for mobile
    const isMobile = window.innerWidth < 1200;
    let isSplitOn = !isMobile;
    let activeInvoiceId = null;

    // Infinite scroll state: initial loaded count is 100 (or initial rows count)
    let currentOffset = document.querySelectorAll('.invoice-row').length;
    let isLoadingMore = false;
    let hasMoreRows = true;

    // Load invoice detail via AJAX into the right pane
    function loadInvoiceDetail(invoiceId) {
        if (!invoiceId) return;
        activeInvoiceId = invoiceId;
        try { sessionStorage.setItem('erp_split_active_invoices', String(invoiceId)); } catch (e) {}

        // Update active row highlighting
        document.querySelectorAll('.invoice-row').forEach(r => r.classList.remove('table-active', 'border-primary'));
        const activeRow = document.getElementById('inv-row-' + invoiceId);
        if (activeRow) {
            activeRow.classList.add('table-active');
        }

        // Update standalone full page button link
        if (fullPageBtn) {
            fullPageBtn.href = '<?= site_url('invoices/view/') ?>' + invoiceId + '?mode=single';
        }

        // Reset list container height prior to loading new details so natural height can shrink
        if (scrollContainer) {
            scrollContainer.style.height = '';
            scrollContainer.style.maxHeight = '';
        }

        container.innerHTML = `
            <div class="text-center py-5 text-muted">
                <div class="spinner-border text-primary mb-2" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <div class="text-muted">Loading invoice #${invoiceId}...</div>
            </div>
        `;

        fetch('<?= site_url('invoices/view/') ?>' + invoiceId + '?ajax=1', {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'text/html, */*'
            }
        })
        .then(response => {
            if (!response.ok) throw new Error('HTTP ' + response.status + ': Invoice details could not be loaded.');
            return response.text();
        })
        .then(html => {
            // Check if returned content is login redirect or empty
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
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="loadInvoiceDetail(${invoiceId})">
                            <i class="fas fa-redo me-1"></i> Retry
                        </button>
                    </div>
                </div>
            `;
            requestAnimationFrame(() => {
                syncPaneHeights();
            });
        });
    }

    // Function to calculate exact height of 20 table rows dynamically
    function getTwentyRowsHeight() {
        const rows = tbody.querySelectorAll('.invoice-row');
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
            // Include the table header height
            const thead = document.querySelector('#invoicesMasterTable thead');
            const theadH = thead ? thead.offsetHeight : 42;
            return Math.ceil(total + theadH + 4);
        }
        return 980; // reliable default fallback
    }

    // Function to synchronize heights:
    // 1. Invoice details does not scroll internally and renders at its natural height.
    // 2. Invoice list minimum height is 20 rows.
    // 3. When an invoice with more items is selected, list height expands to match details.
    // 4. When an invoice with fewer items is selected, list height decreases back to match details or minimum 20 rows.
    function syncPaneHeights() {
        if (!isSplitOn || window.innerWidth < 1200) {
            if (scrollContainer) {
                scrollContainer.style.height = '';
                scrollContainer.style.maxHeight = '';
                scrollContainer.style.overflowY = 'visible';
            }
            return;
        }

        const detailCard = document.getElementById('invoiceDetailCard');
        const detailContainer = document.getElementById('invoiceDetailContainer');
        const listHeader = document.getElementById('invoiceListCardHeader');
        if (!scrollContainer) return;

        // Base 20-row height
        const minHeight = getTwentyRowsHeight();

        // Calculate natural height of invoice detail card
        let targetScrollHeight = minHeight;
        if (detailCard && detailContainer) {
            const listHeaderHeight = listHeader ? listHeader.offsetHeight : 45;
            const detailCardHeader = document.getElementById('invoiceDetailCardHeader');
            const detailHeaderHeight = detailCardHeader ? detailCardHeader.offsetHeight : 45;
            const detailContentHeight = detailContainer.scrollHeight || detailContainer.offsetHeight || 0;
            const naturalDetailCardHeight = detailHeaderHeight + detailContentHeight;

            targetScrollHeight = Math.max(minHeight, naturalDetailCardHeight - listHeaderHeight);
        }

        scrollContainer.style.height = targetScrollHeight + 'px';
        scrollContainer.style.maxHeight = targetScrollHeight + 'px';
        scrollContainer.style.overflowY = 'auto';
    }

    // Watch for detail card size changes without recursive loops
    if (window.ResizeObserver) {
        let isSyncing = false;
        const resizeObserver = new ResizeObserver(() => {
            if (isSyncing) return;
            isSyncing = true;
            syncPaneHeights();
            setTimeout(() => { isSyncing = false; }, 50);
        });
        const detailContainerEl = document.getElementById('invoiceDetailContainer');
        if (detailContainerEl) {
            resizeObserver.observe(detailContainerEl);
        }
    }

    window.addEventListener('resize', syncPaneHeights);
    syncPaneHeights();

    // Attach row click listeners
    function bindRowClicks(scope) {
        const rowsToBind = (scope || document).querySelectorAll('.invoice-row:not([data-bound])');
        rowsToBind.forEach(row => {
            row.setAttribute('data-bound', '1');
            row.addEventListener('click', function(e) {
                // If user clicks on an interactive element (button, link, input), let it handle its own event
                if (e.target.closest('a') || e.target.closest('button')) {
                    return;
                }
                const id = this.getAttribute('data-id');
                // On mobile devices (<992px), open invoice directly in the same tab
                if (window.innerWidth < 1200 || !isSplitOn) {
                    window.location.href = '<?= site_url('invoices/view/') ?>' + id + '?mode=single';
                } else {
                    loadInvoiceDetail(id);
                }
            });
        });
    }

    bindRowClicks(tbody);

    // Auto-load previously selected (or first) invoice on page load by default (desktop only)
    const initialRows = document.querySelectorAll('.invoice-row');
    if (initialRows.length > 0) {
        let savedId = null;
        try { savedId = sessionStorage.getItem('erp_split_active_invoices'); } catch (e) {}
        const savedRow = savedId ? document.getElementById('inv-row-' + savedId) : null;
        const targetId = savedRow ? savedId : initialRows[0].getAttribute('data-id');
        if (window.innerWidth >= 1200 && isSplitOn) {
            loadInvoiceDetail(targetId);
            if (savedRow) savedRow.scrollIntoView({ block: 'nearest' });
        }
    } else {
        container.innerHTML = '<div class="text-center py-5 text-muted">No invoices found.</div>';
    }

    // Infinite Scroll Handler:
    // Triggers when user scrolls down near the bottom of invoiceListScrollContainer
    if (scrollContainer) {
        scrollContainer.addEventListener('scroll', function() {
            if (isLoadingMore || !hasMoreRows) return;

            // Trigger when within 100px of the bottom
            const distanceToBottom = scrollContainer.scrollHeight - (scrollContainer.scrollTop + scrollContainer.clientHeight);
            if (distanceToBottom <= 100) {
                loadMoreInvoices();
            }
        });
    }

    function loadMoreInvoices() {
        if (isLoadingMore || !hasMoreRows) return;
        isLoadingMore = true;
        if (spinner) spinner.style.display = 'block';

        const filterForm = document.getElementById('invoiceFilterForm');
        const params = new URLSearchParams(filterForm ? new FormData(filterForm) : []);
        params.set('load_more', '1');
        params.set('offset', currentOffset);
        params.set('limit', '20');

        fetch('<?= site_url('invoices') ?>?' + params.toString(), {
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
                    spinner.innerHTML = '<small class="text-muted"><i class="fas fa-check-circle me-1 text-success"></i>All invoices loaded.</small>';
                    spinner.style.display = 'block';
                }
            } else {
                tbody.insertAdjacentHTML('beforeend', html);
                const newlyAdded = tbody.querySelectorAll('.invoice-row:not([data-bound])');
                const mobileList = document.getElementById('invoiceMobileList');
                const mobileLoadWrap = document.getElementById('invoiceMobileLoadMoreWrap');
                if (mobileList) {
                    const escapeHtml = (s) => String(s || '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
                    newlyAdded.forEach(tr => {
                        const id = tr.dataset.id;
                        const docNo = tr.querySelector('td:nth-child(1) .fw-bold')?.textContent.trim() || '';
                        const docDate = tr.querySelector('td:nth-child(1) small')?.textContent.trim() || '';
                        const statusBadge = tr.querySelector('td:nth-child(1) .badge');
                        const statusText = statusBadge ? statusBadge.textContent.trim() : '';
                        const statusClass = statusBadge ? statusBadge.className : 'badge text-bg-secondary';
                        const party = tr.querySelector('td:nth-child(2) .fw-semibold')?.textContent.trim() || '';
                        const amt = tr.querySelector('td:nth-child(3) .fw-bold')?.textContent.trim() || '';
                        const unsyncedCls = tr.classList.contains('table-danger') ? ' bg-danger-subtle border-danger-subtle' : '';
                        const cardHtml = `
                            <a href="<?= site_url('invoices/view/') ?>${id}" class="erp-mobile-card${unsyncedCls}">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div class="fw-bold text-dark" style="white-space: normal; word-break: break-word; line-height: 1.35; min-width: 0; flex: 1 1 auto;">${escapeHtml(party)}</div>
                                    ${statusText ? `<span class="${escapeHtml(statusClass)}" style="font-size: 0.68rem; flex: 0 0 auto;">${escapeHtml(statusText)}</span>` : ''}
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
                    countBadge.textContent = document.querySelectorAll('.invoice-row').length;
                }
                bindRowClicks(tbody);
                syncPaneHeights();

                if (newlyAdded.length < 20) {
                    hasMoreRows = false;
                    if (mobileLoadWrap) mobileLoadWrap.remove();
                    if (spinner) {
                        spinner.innerHTML = '<small class="text-muted"><i class="fas fa-check-circle me-1 text-success"></i>All invoices loaded.</small>';
                        spinner.style.display = 'block';
                    }
                } else if (spinner) {
                    spinner.style.display = 'none';
                }
            }
        })
        .catch(err => {
            console.error('Error loading more invoices:', err);
            if (spinner) {
                spinner.innerHTML = `<small class="text-danger"><i class="fas fa-exclamation-triangle me-1"></i>Failed to load more (${err.message}). <a href="javascript:void(0)" onclick="loadMoreInvoices()" class="fw-bold">Retry</a></small>`;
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
                // Switch to Split View
                listCol.className = 'col-12 col-xl-5 transition-col d-flex flex-column';
                detailCol.classList.remove('d-none');
                detailCol.style.display = 'flex';
                splitText.textContent = 'Full View';
                splitIcon.className = 'fas fa-expand me-1';
                splitBtn.classList.remove('btn-primary');
                splitBtn.classList.add('btn-outline-primary');
                if (activeInvoiceId) {
                    loadInvoiceDetail(activeInvoiceId);
                } else {
                    syncPaneHeights();
                }
            } else {
                // Switch to Full View (list takes full width 12 cols, detail pane hidden)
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

    // Pull e-Way Bill from Zoho inside Split View Detail Pane
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-pull-zoho-ewb');
        if (!btn) return;

        const url = btn.dataset.url;
        const invoiceId = btn.dataset.invoiceId;
        const csrfName = btn.dataset.csrfName;
        const csrfHash = btn.dataset.csrfHash;
        if (!url) return;

        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Pulling...';

        const body = new URLSearchParams();
        if (csrfName && csrfHash) {
            body.append(csrfName, csrfHash);
        }

        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: body
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                loadInvoiceDetail(invoiceId);
            } else {
                alert(data.message || 'Failed to pull e-Way Bill from Zoho Books.');
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        })
        .catch(() => {
            alert('Network error while pulling e-Way Bill from Zoho Books.');
            btn.disabled = false;
            btn.innerHTML = origHtml;
        });
    });
});
</script>
<?= $this->endSection() ?>
