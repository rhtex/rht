<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?>Vendor Payments<?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-3 align-items-center">
    <div class="col-sm-6">
        <h1 class="m-0"><i class="fas fa-hand-holding-usd text-primary me-2"></i>Vendor Payment History</h1>
    </div>
    <div class="col-sm-6 text-end">
        <div class="d-inline-flex gap-2 align-items-center flex-wrap">
            <!-- View Mode Toggle: Split View vs Full View (Desktop) -->
            <button type="button" id="btnTogglePaymentSplit" class="btn btn-sm btn-outline-primary fw-semibold shadow-sm d-none d-lg-inline-flex align-items-center" title="Toggle between Split View and Full View">
                <i class="fas fa-expand me-1" id="paymentSplitIcon"></i> <span id="paymentSplitText">Full View</span>
            </button>
            <a href="<?= site_url('payments') ?>" class="btn btn-sm btn-outline-secondary" title="Refresh List">
                <i class="fas fa-sync-alt me-1"></i> Refresh
            </a>
            <?php if (can('bill.edit')): ?>
            <a href="<?= site_url('payments/create') ?>" class="btn btn-sm btn-success">
                <i class="fas fa-plus me-1"></i> Record Payment / Advance
            </a>
            <?php endif; ?>
            <a href="<?= site_url('bills') ?>" class="btn btn-sm btn-primary">
                <i class="fas fa-file-invoice me-1"></i> View Purchase Bills
            </a>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- Summary Stat Cards -->
<div class="row g-3 mb-3">
    <div class="col-xl-3 col-sm-6">
        <a href="<?= site_url('payments') ?>" class="bt-stat bt-g-blue text-decoration-none">
            <i class="fas fa-receipt bt-stat-icon"></i>
            <div class="bt-stat-num"><?= number_format($stats['total'] ?? count($payments)) ?></div>
            <div class="bt-stat-label">Total Payment Vouchers</div>
            <div class="progress"><div class="progress-bar" style="width:100%"></div></div>
        </a>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="bt-stat bt-g-green" style="cursor:default;">
            <i class="fas fa-money-check-alt bt-stat-icon"></i>
            <div class="bt-stat-num">&#8377;<?= number_format($stats['total_amount'] ?? 0, 2) ?></div>
            <div class="bt-stat-label">Net Disbursed Amount</div>
            <div class="progress"><div class="progress-bar" style="width:100%"></div></div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="bt-stat bt-g-amber" style="cursor:default;">
            <i class="fas fa-cut bt-stat-icon"></i>
            <div class="bt-stat-num">&#8377;<?= number_format($stats['total_deductions'] ?? 0, 2) ?></div>
            <div class="bt-stat-label">Discounts &amp; Deductions</div>
            <div class="progress"><div class="progress-bar" style="width:100%"></div></div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="bt-stat bt-g-purple" style="cursor:default;">
            <i class="fas fa-check-double bt-stat-icon"></i>
            <div class="bt-stat-num">&#8377;<?= number_format($stats['total_settlement'] ?? 0, 2) ?></div>
            <div class="bt-stat-label">Total Debt Settled</div>
            <div class="progress"><div class="progress-bar" style="width:100%"></div></div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card card-outline card-primary mb-3 shadow-sm">
    <div class="card-header py-2 d-flex justify-content-between align-items-center" style="cursor: pointer;" data-bs-toggle="collapse" data-bs-target="#filterCollapse" aria-expanded="false">
        <h3 class="card-title fw-bold"><i class="fas fa-filter me-1"></i> Filter Payments</h3>
        <div class="card-tools ms-auto">
            <button type="button" class="btn btn-tool" data-bs-toggle="collapse" data-bs-target="#filterCollapse" aria-label="Toggle Filters">
                <i class="fas fa-plus filter-toggle-icon"></i>
            </button>
        </div>
    </div>
    <div id="filterCollapse" class="collapse">
        <div class="card-body">
            <form action="<?= site_url('payments') ?>" method="get" class="row g-2 align-items-end">
                <div class="col-md-3 col-sm-6">
                    <label for="vendor_id" class="form-label">Vendor</label>
                    <select name="vendor_id" id="vendor_id" class="form-select select2">
                        <option value="">All Vendors</option>
                        <?php foreach($vendors as $v): ?>
                            <option value="<?= $v['id'] ?>" <?= (($filters['vendor_id'] ?? '') == $v['id']) ? 'selected' : '' ?>><?= esc($v['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 col-sm-6">
                    <label for="payment_mode" class="form-label">Payment Mode</label>
                    <select name="payment_mode" id="payment_mode" class="form-select">
                        <option value="">All Modes</option>
                        <option value="Cash" <?= (($filters['payment_mode'] ?? '') == 'Cash') ? 'selected' : '' ?>>Cash</option>
                        <option value="Bank Transfer" <?= (($filters['payment_mode'] ?? '') == 'Bank Transfer') ? 'selected' : '' ?>>Bank Transfer</option>
                        <option value="Cheque" <?= (($filters['payment_mode'] ?? '') == 'Cheque') ? 'selected' : '' ?>>Cheque</option>
                        <option value="Other" <?= (($filters['payment_mode'] ?? '') == 'Other') ? 'selected' : '' ?>>Other</option>
                    </select>
                </div>
                <div class="col-md-2 col-sm-4">
                    <label for="date_from" class="form-label">From Date</label>
                    <input type="date" name="date_from" id="date_from" class="form-control" value="<?= esc($filters['date_from'] ?? '') ?>">
                </div>
                <div class="col-md-2 col-sm-4">
                    <label for="date_to" class="form-label">To Date</label>
                    <input type="date" name="date_to" id="date_to" class="form-control" value="<?= esc($filters['date_to'] ?? '') ?>">
                </div>
                <div class="col-md-2 col-sm-4 d-flex gap-1">
                    <button type="submit" class="btn btn-primary w-100" title="Apply Filter"><i class="fas fa-search"></i> Search</button>
                    <a href="<?= site_url('payments') ?>" class="btn btn-outline-secondary" title="Reset Filters"><i class="fas fa-undo"></i></a>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Split View / Full View Workspace -->
<div class="row g-3 align-items-start" id="paymentSplitRow">
    <!-- Payments List Column -->
    <div class="col-12 col-xl-5" id="paymentListCol">
        <div class="card card-outline card-secondary shadow-sm">
            <div class="card-body p-0">
                <!-- Mobile List -->
                <div class="erp-mobile-list p-2 bg-light">
                    <?php if (!empty($payments)): ?>
                        <?php foreach ($payments as $payment): ?>
                            <?php
                                $zohoMap = function_exists('zoho_get_mapping') ? zoho_get_mapping('vendor_payments', (int) $payment['id']) : null;
                                $isZohoSynced = ($zohoMap && ($zohoMap['sync_status'] ?? '') === 'SYNCED');
                                $zohoIconHtml = $isZohoSynced
                                    ? '<i class="fas fa-sync-alt text-success" title="Zoho Synced"></i>'
                                    : '<i class="fas fa-sync-alt text-danger" title="Not Synced to Zoho"></i>';
                            ?>
                            <a href="<?= site_url('payments/view/' . $payment['id']) ?>" class="erp-mobile-card <?= !$isZohoSynced ? 'bg-danger-subtle border-danger-subtle' : '' ?>">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div class="fw-bold text-dark" style="white-space: normal; word-break: break-word; line-height: 1.35;">
                                        <?= esc($payment['vendor_name'] ?? 'Vendor') ?>
                                    </div>
                                    <div><?= $zohoIconHtml ?></div>
                                </div>
                                <div class="d-flex justify-content-between align-items-start gap-2 mt-1">
                                    <span class="text-muted small" style="white-space: normal; word-break: break-word; min-width: 0; flex: 1 1 auto;">
                                        <?= esc($payment['payment_number']) ?> &middot; <?= date('d M Y', strtotime($payment['payment_date'])) ?>
                                        <?php $billRefText = !empty($payment['allocated_bill_numbers']) ? $payment['allocated_bill_numbers'] : ($payment['bill_number'] ?? ''); ?>
                                        <?php if ($billRefText !== ''): ?>
                                            &middot; <?= esc($billRefText) ?>
                                        <?php elseif (($payment['payment_type'] ?? '') === 'supplier_advance'): ?>
                                            &middot; Advance
                                        <?php endif; ?>
                                    </span>
                                    <span class="fw-bold small text-danger" style="flex: 0 0 auto; white-space: nowrap;">
                                        &#8377;<?= format_inr((float)$payment['amount']) ?>
                                    </span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-4 text-muted">No vendor payments found matching the filters.</div>
                    <?php endif; ?>
                </div>

                <!-- Desktop Table (Compact in Split View, All Columns in Full View) -->
                <div class="erp-desktop-wrap" id="paymentListScrollContainer" style="max-height: 70vh; overflow-y: auto; overflow-x: hidden;">
                    <table class="table table-striped table-hover align-middle mb-0 w-100" id="paymentsMasterTable" data-no-enhance="true" style="table-layout: fixed;">
                        <thead class="table-light sticky-top" style="z-index: 10;">
                            <tr>
                                <th style="width: 36%;">Payment #</th>
                                <th class="pay-col-full-only d-none">Date</th>
                                <th style="width: 40%;">Vendor</th>
                                <th class="pay-col-full-only d-none">Bill #</th>
                                <th class="pay-col-full-only d-none">Zoho Sync</th>
                                <th class="text-end" style="width: 24%;">Paid</th>
                                <th class="text-end pay-col-full-only d-none">Deductions</th>
                                <th class="text-end pay-col-full-only d-none">Total Settled</th>
                                <th class="text-end pay-col-full-only d-none">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($payments)): ?>
                                <?php foreach ($payments as $payment): ?>
                                    <?php
                                        $deductions = ($payment['discount_amount'] ?? 0) + ($payment['mahimai_amount'] ?? 0) + ($payment['postal_charges'] ?? 0);
                                        $settlement = $payment['amount'] + $deductions;
                                        $zohoMap = function_exists('zoho_get_mapping') ? zoho_get_mapping('vendor_payments', (int) $payment['id']) : null;
                                        $isZohoSynced = ($zohoMap && ($zohoMap['sync_status'] ?? '') === 'SYNCED');
                                        $zohoIconHtml = $isZohoSynced
                                            ? '<i class="fas fa-sync-alt text-success" title="Zoho Synced"></i>'
                                            : '<i class="fas fa-sync-alt text-danger" title="Not Synced to Zoho"></i>';
                                    ?>
                                    <tr class="payment-row <?= !$isZohoSynced ? 'table-danger' : '' ?>" data-id="<?= (int) $payment['id'] ?>" style="cursor: pointer;">
                                        <td class="text-truncate">
                                            <a href="<?= site_url('payments/view/' . $payment['id']) ?>" class="fw-bold text-primary text-decoration-none payment-view-link d-block text-truncate" data-id="<?= (int) $payment['id'] ?>">
                                                <?= esc($payment['payment_number']) ?>
                                            </a>
                                            <div class="pay-split-only small text-muted mt-1">
                                                <?= date('d/m/y', strtotime($payment['payment_date'])) ?>
                                                <span class="ms-1"><?= $zohoIconHtml ?></span>
                                            </div>
                                        </td>
                                        <td class="small pay-col-full-only d-none"><?= date('d/m/Y', strtotime($payment['payment_date'])) ?></td>
                                        <td class="text-truncate">
                                            <div class="fw-semibold text-dark text-truncate" title="<?= esc($payment['vendor_name']) ?>">
                                                <?= esc($payment['vendor_name']) ?>
                                            </div>
                                            <?php $billRefText = !empty($payment['allocated_bill_numbers']) ? $payment['allocated_bill_numbers'] : ($payment['bill_number'] ?? ''); ?>
                                            <?php if ($billRefText !== ''): ?>
                                                <div class="pay-split-only small text-muted text-truncate">
                                                    <i class="fas fa-file-invoice me-1"></i><?= esc($billRefText) ?>
                                                </div>
                                            <?php elseif (($payment['payment_type'] ?? '') === 'supplier_advance'): ?>
                                                <div class="pay-split-only small text-info text-truncate">
                                                    <i class="fas fa-wallet me-1"></i>Advance
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="pay-col-full-only d-none">
                                            <?php if (!empty($payment['allocated_bill_numbers'])): ?>
                                                <span class="badge bg-light text-primary border"><?= esc($payment['allocated_bill_numbers']) ?></span>
                                            <?php elseif (!empty($payment['bill_id'])): ?>
                                                <a href="<?= site_url('bills/view/' . $payment['bill_id']) ?>" class="badge bg-light text-primary border text-decoration-none" onclick="event.stopPropagation();">
                                                    <i class="fas fa-file-invoice me-1"></i><?= esc($payment['bill_number']) ?>
                                                </a>
                                            <?php elseif (($payment['payment_type'] ?? '') === 'supplier_advance'): ?>
                                                <span class="badge bg-info text-dark">Advance</span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                            <?php if ((float) ($payment['unapplied_amount'] ?? 0) > 0.005 && !empty($payment['allocated_bill_numbers'])): ?>
                                                <span class="badge bg-warning text-dark ms-1">+Advance</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="pay-col-full-only d-none text-center">
                                            <?= $zohoIconHtml ?>
                                        </td>
                                        <td class="text-end text-success fw-bold text-nowrap">&#8377;<?= number_format($payment['amount'], 2) ?></td>
                                        <td class="text-end text-danger pay-col-full-only d-none">
                                            <?= $deductions > 0 ? '&#8377;' . number_format($deductions, 2) : '<span class="text-muted">-</span>' ?>
                                        </td>
                                        <td class="text-end fw-bold text-dark pay-col-full-only d-none">&#8377;<?= number_format($settlement, 2) ?></td>
                                        <td class="text-end text-nowrap pay-col-full-only d-none" onclick="event.stopPropagation();">
                                            <div class="btn-group btn-group-sm">
                                                <a href="<?= site_url('payments/view/' . $payment['id']) ?>" class="btn btn-outline-primary" title="View">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="<?= site_url('payments/edit/' . $payment['id']) ?>" class="btn btn-outline-warning" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <button type="button" class="btn btn-outline-danger" onclick="deletePayment(<?= $payment['id'] ?>)" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">
                                        <i class="fas fa-receipt fa-2x text-muted mb-2 d-block"></i>
                                        No vendor payments found matching the filters.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Split View Right Detail Pane -->
    <div class="col-12 col-xl-7 d-none d-xl-block" id="paymentDetailCol">
        <div id="paymentDetailContainer">
            <div class="card shadow-sm border-0">
                <div class="card-body text-center py-5 text-muted">
                    <i class="fas fa-hand-pointer fa-2x mb-2 opacity-50"></i>
                    <div>Select a payment voucher from the list to view details</div>
                </div>
            </div>
        </div>
    </div>
</div>

<form id="deleteForm" action="" method="post" style="display: none;">
    <?= csrf_field() ?>
</form>

<script>
function deletePayment(id) {
    if (confirm('Are you sure you want to delete this payment? This will increase the bill balance accordingly.')) {
        const form = document.getElementById('deleteForm');
        form.action = '<?= site_url('payments/delete/') ?>' + id;
        form.submit();
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const listCol   = document.getElementById('paymentListCol');
    const detailCol = document.getElementById('paymentDetailCol');
    const container = document.getElementById('paymentDetailContainer');
    const splitBtn  = document.getElementById('btnTogglePaymentSplit');
    const splitText = document.getElementById('paymentSplitText');
    const splitIcon = document.getElementById('paymentSplitIcon');
    const scrollBox = document.getElementById('paymentListScrollContainer');

    let isSplitOn = window.innerWidth >= 1200;
    let activeId  = null;

    function applyModeUI() {
        const fullCols  = document.querySelectorAll('.pay-col-full-only');
        const splitMeta = document.querySelectorAll('.pay-split-only');
        const tbl       = document.getElementById('paymentsMasterTable');
        if (isSplitOn && window.innerWidth >= 1200) {
            listCol.className = 'col-12 col-xl-5';
            detailCol.classList.remove('d-none');
            detailCol.classList.add('d-xl-block');
            if (scrollBox) scrollBox.style.maxHeight = '70vh';
            if (tbl) tbl.style.tableLayout = 'fixed';
            fullCols.forEach(el => el.classList.add('d-none'));
            splitMeta.forEach(el => el.classList.remove('d-none'));
            if (splitText) splitText.textContent = 'Full View';
            if (splitIcon) splitIcon.className = 'fas fa-expand me-1';
            if (splitBtn) { splitBtn.classList.remove('btn-primary'); splitBtn.classList.add('btn-outline-primary'); }
        } else {
            listCol.className = 'col-12';
            detailCol.classList.add('d-none');
            detailCol.classList.remove('d-xl-block');
            if (scrollBox) scrollBox.style.maxHeight = '';
            if (tbl) tbl.style.tableLayout = 'auto';
            fullCols.forEach(el => el.classList.remove('d-none'));
            splitMeta.forEach(el => el.classList.add('d-none'));
            if (splitText) splitText.textContent = 'Split View';
            if (splitIcon) splitIcon.className = 'fas fa-columns me-1';
            if (splitBtn) { splitBtn.classList.remove('btn-outline-primary'); splitBtn.classList.add('btn-primary'); }
        }
    }

    function loadPaymentDetail(id) {
        if (!id || !container) return;
        activeId = id;
        try { sessionStorage.setItem('erp_split_active_payments', String(id)); } catch (e) {}
        document.querySelectorAll('.payment-row').forEach(r => {
            r.classList.toggle('table-active', r.getAttribute('data-id') === String(id));
        });
        container.innerHTML = '<div class="card shadow-sm border-0"><div class="card-body text-center py-5"><div class="spinner-border text-primary"></div></div></div>';
        fetch('<?= site_url('payments/view/') ?>' + id + '?ajax=1', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(r => r.text())
            .then(html => { container.innerHTML = html; })
            .catch(() => {
                container.innerHTML = '<div class="alert alert-danger">Failed to load payment details.</div>';
            });
    }

    document.querySelectorAll('.payment-row').forEach(row => {
        row.addEventListener('click', function(e) {
            const id = this.getAttribute('data-id');
            if (isSplitOn && window.innerWidth >= 1200) {
                e.preventDefault();
                loadPaymentDetail(id);
            } else {
                window.location.href = '<?= site_url('payments/view/') ?>' + id;
            }
        });
    });

    if (splitBtn) {
        splitBtn.addEventListener('click', function() {
            isSplitOn = !isSplitOn;
            applyModeUI();
            if (isSplitOn && activeId) {
                loadPaymentDetail(activeId);
            } else if (isSplitOn) {
                const firstRow = document.querySelector('.payment-row');
                if (firstRow) loadPaymentDetail(firstRow.getAttribute('data-id'));
            }
        });
    }

    applyModeUI();
    if (isSplitOn) {
        let savedId = null;
        try { savedId = sessionStorage.getItem('erp_split_active_payments'); } catch (e) {}
        const savedRow = savedId ? document.querySelector('.payment-row[data-id="' + savedId + '"]') : null;
        const firstRow = savedRow || document.querySelector('.payment-row');
        if (firstRow) {
            loadPaymentDetail(firstRow.getAttribute('data-id'));
            if (savedRow) savedRow.scrollIntoView({ block: 'nearest' });
        }
    }
});
</script>
<?= $this->endSection() ?>
