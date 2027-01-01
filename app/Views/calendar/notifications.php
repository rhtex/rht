<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?>Notifications<?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-3 align-items-center">
    <div class="col-sm-7">
        <h1 class="m-0"><i class="fas fa-bell text-warning me-2"></i>Notifications</h1>
        <div class="text-muted small">Uncompleted tasks &amp; undeposited cheques for today and past days</div>
    </div>
    <div class="col-sm-5 text-end d-flex gap-2 justify-content-sm-end mt-2 mt-sm-0">
        <a href="<?= site_url('calendar') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-calendar-alt me-1"></i> Calendar &amp; Tasks
        </a>
        <?php if (can('calendar.create')): ?>
        <a href="<?= site_url('calendar/create') ?>" class="btn btn-primary btn-sm">
            <i class="fas fa-plus me-1"></i> New Task
        </a>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$chequeNotifications           = $chequeNotifications ?? [];
$billCopyNotifications         = $billCopyNotifications ?? [];
$billTransportNotifications    = $billTransportNotifications ?? [];
$invoiceTransportNotifications = $invoiceTransportNotifications ?? [];
$cntTotal   = count($notifications) + count($chequeNotifications) + count($billCopyNotifications) + count($billTransportNotifications) + count($invoiceTransportNotifications);
$cntOverdue = 0;
$cntToday   = 0;
foreach ($notifications as $n) {
    if ((string) $n['reminder_date'] < $today) {
        $cntOverdue++;
    } else {
        $cntToday++;
    }
}
foreach ($chequeNotifications as $c) {
    $cDueDate = !empty($c['deposit_date']) ? (string) $c['deposit_date'] : (string) $c['cheque_date'];
    if ($cDueDate < $today) {
        $cntOverdue++;
    } else {
        $cntToday++;
    }
}
foreach ($billCopyNotifications as $bc) {
    if ((string) ($bc['bill_date'] ?? '') < $today) {
        $cntOverdue++;
    } else {
        $cntToday++;
    }
}
foreach ($billTransportNotifications as $bt) {
    if ((string) ($bt['bill_date'] ?? '') < $today) {
        $cntOverdue++;
    } else {
        $cntToday++;
    }
}
foreach ($invoiceTransportNotifications as $it) {
    if ((string) ($it['invoice_date'] ?? '') < $today) {
        $cntOverdue++;
    } else {
        $cntToday++;
    }
}
?>

<div class="row g-3 mb-3">
    <div class="col-12 col-sm-4">
        <div class="notif-kpi-card notif-kpi-primary h-100" data-filter="all">
            <div>
                <div class="notif-kpi-label">All Pending</div>
                <div class="notif-kpi-value"><?= $cntTotal ?></div>
            </div>
            <div class="notif-kpi-icon"><i class="fas fa-bell"></i></div>
        </div>
    </div>
    <div class="col-6 col-sm-4">
        <div class="notif-kpi-card notif-kpi-danger h-100" data-filter="overdue">
            <div>
                <div class="notif-kpi-label">Overdue (Past)</div>
                <div class="notif-kpi-value"><?= $cntOverdue ?></div>
            </div>
            <div class="notif-kpi-icon"><i class="fas fa-exclamation-triangle"></i></div>
        </div>
    </div>
    <div class="col-6 col-sm-4">
        <div class="notif-kpi-card notif-kpi-warning h-100" data-filter="today">
            <div>
                <div class="notif-kpi-label">Due Today</div>
                <div class="notif-kpi-value"><?= $cntToday ?></div>
            </div>
            <div class="notif-kpi-icon"><i class="fas fa-calendar-day"></i></div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm notif-main-card">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="btn-group btn-group-sm" role="group" aria-label="Category filter">
                <button type="button" class="btn btn-dark notif-cat-btn active" data-cat="all">
                    All Categories (<?= $cntTotal ?>)
                </button>
                <button type="button" class="btn btn-outline-info text-dark notif-cat-btn" data-cat="cheques">
                    <i class="fas fa-money-check-alt me-1"></i> Cheques (<?= count($chequeNotifications) ?>)
                </button>
                <button type="button" class="btn btn-outline-primary notif-cat-btn" data-cat="tasks">
                    <i class="fas fa-calendar-check me-1"></i> Tasks (<?= count($notifications) ?>)
                </button>
                <button type="button" class="btn btn-outline-warning text-dark notif-cat-btn" data-cat="bill_transport">
                    <i class="fas fa-truck me-1"></i> Bill Transport (<?= count($billTransportNotifications) ?>)
                </button>
                <button type="button" class="btn btn-outline-danger notif-cat-btn" data-cat="bill_copy">
                    <i class="fas fa-file-upload me-1"></i> Bill Copy (<?= count($billCopyNotifications) ?>)
                </button>
                <button type="button" class="btn btn-outline-secondary notif-cat-btn" data-cat="invoice_transport">
                    <i class="fas fa-shipping-fast me-1"></i> Invoice Transport (<?= count($invoiceTransportNotifications) ?>)
                </button>
            </div>
            <div class="btn-group btn-group-sm" role="group" aria-label="Filter notifications">
                <button type="button" class="btn btn-primary notif-filter-btn active" data-filter="all">All (<?= $cntTotal ?>)</button>
                <button type="button" class="btn btn-outline-danger notif-filter-btn" data-filter="overdue">Overdue (<?= $cntOverdue ?>)</button>
                <button type="button" class="btn btn-outline-warning notif-filter-btn" data-filter="today">Today (<?= $cntToday ?>)</button>
            </div>
        </div>
        <div class="input-group input-group-sm notif-search-wrap">
            <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
            <input type="text" id="notifSearchInput" class="form-control" placeholder="Search task, cheque, party...">
        </div>
    </div>

    <div class="card-body p-0">
        <?php if (empty($notifications) && empty($chequeNotifications) && empty($billCopyNotifications) && empty($billTransportNotifications) && empty($invoiceTransportNotifications)): ?>
            <div class="text-center py-5 text-muted">
                <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                <div class="fw-semibold">All caught up!</div>
                <div class="small">No pending tasks, cheques, or bills waiting for document/transport updates.</div>
            </div>
        <?php else: ?>
            <div id="notifList">
                <?php if (!empty($invoiceTransportNotifications)): ?>
                    <div class="notif-cat-section" data-cat="invoice_transport">
                        <div class="px-3 py-2 bg-primary-subtle border-bottom d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-primary-emphasis small text-uppercase">
                                <i class="fas fa-shipping-fast me-1"></i> Sales Invoices Waiting for Transport Details (Last 30 Days)
                            </span>
                            <span class="badge bg-primary text-white rounded-pill notif-cat-count"><?= count($invoiceTransportNotifications) ?></span>
                        </div>
                        <div class="list-group list-group-flush">
                            <?php foreach ($invoiceTransportNotifications as $it): ?>
                                <?php
                                    $itDate = (string) ($it['invoice_date'] ?? '');
                                    $itOverdue = $itDate !== '' && $itDate < $today;
                                    $itMissing = [];
                                    if (empty($it['transport_type'])) $itMissing[] = 'Transport Type';
                                    if (empty($it['waybill_number'])) $itMissing[] = 'Waybill / LR No';
                                    if ((float) ($it['transport_cost'] ?? 0) <= 0) $itMissing[] = 'Transport Cost';
                                ?>
                                <div class="list-group-item notif-item <?= $itOverdue ? 'notif-overdue' : '' ?>"
                                     data-cat="invoice_transport"
                                     data-kind="<?= $itOverdue ? 'overdue' : 'today' ?>"
                                     data-search="<?= esc(strtolower('invoice transport ' . ($it['invoice_number'] ?? '') . ' ' . ($it['customer_name'] ?? '') . ' ' . ($it['transport_name'] ?? ''))) ?>">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <div>
                                            <a href="<?= site_url('invoices/view/' . (int) $it['id']) ?>" class="fw-bold text-dark text-decoration-none">
                                                <i class="fas fa-shipping-fast text-primary me-1"></i><?= esc($it['invoice_number']) ?> — <?= esc($it['customer_name'] ?? 'Customer') ?>
                                            </a>
                                            <div class="small text-muted mt-1">
                                                <i class="far fa-calendar-alt me-1"></i><?= $itDate !== '' ? date('d M, Y', strtotime($itDate)) : '-' ?>
                                                &middot; <strong>&#8377;<?= number_format((float) ($it['total_amount'] ?? 0), 2) ?></strong>
                                                <?php if (!empty($itMissing)): ?>
                                                    &middot; <span class="text-danger">Missing: <?= esc(implode(', ', $itMissing)) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <a href="<?= site_url('invoices/view/' . (int) $it['id']) ?>" class="btn btn-sm btn-primary fw-semibold">
                                            <i class="fas fa-edit me-1"></i> Update Transport
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($billTransportNotifications)): ?>
                    <div class="notif-cat-section" data-cat="bill_transport">
                        <div class="px-3 py-2 bg-warning-subtle border-bottom d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-warning-emphasis small text-uppercase">
                                <i class="fas fa-truck me-1"></i> Purchase Bills Waiting for Transport Details
                            </span>
                            <span class="badge bg-warning text-dark rounded-pill notif-cat-count"><?= count($billTransportNotifications) ?></span>
                        </div>
                        <div class="list-group list-group-flush">
                            <?php foreach ($billTransportNotifications as $bt): ?>
                                <?php
                                    $btDate = (string) ($bt['bill_date'] ?? '');
                                    $btOverdue = $btDate !== '' && $btDate < $today;
                                    $missingParts = [];
                                    if (empty($bt['transport_type'])) $missingParts[] = 'Transport Type';
                                    if (empty($bt['transport_name'])) $missingParts[] = 'Transport Name';
                                    if ((float) ($bt['transport_cost'] ?? 0) <= 0) $missingParts[] = 'Transport Cost';
                                    if (empty($bt['transport_lr_image'])) $missingParts[] = 'LR Image';
                                ?>
                                <div class="list-group-item notif-item <?= $btOverdue ? 'notif-overdue' : '' ?>"
                                     data-cat="bill_transport"
                                     data-kind="<?= $btOverdue ? 'overdue' : 'today' ?>"
                                     data-search="<?= esc(strtolower('bill transport ' . ($bt['bill_number'] ?? '') . ' ' . ($bt['vendor_name'] ?? '') . ' ' . ($bt['transport_name'] ?? ''))) ?>">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <div>
                                            <a href="<?= site_url('bills/view/' . (int) $bt['id']) ?>" class="fw-bold text-dark text-decoration-none">
                                                <i class="fas fa-truck text-warning me-1"></i>Bill #<?= esc($bt['bill_number']) ?> — <?= esc($bt['vendor_name'] ?? 'Vendor') ?>
                                            </a>
                                            <div class="small text-muted mt-1">
                                                <i class="far fa-calendar-alt me-1"></i><?= $btDate !== '' ? date('d M, Y', strtotime($btDate)) : '-' ?>
                                                &middot; <strong>&#8377;<?= number_format((float) ($bt['total_amount'] ?? 0), 2) ?></strong>
                                                <?php if (!empty($missingParts)): ?>
                                                    &middot; <span class="text-danger">Missing: <?= esc(implode(', ', $missingParts)) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <a href="<?= site_url('bills/view/' . (int) $bt['id']) ?>" class="btn btn-sm btn-warning fw-semibold">
                                            <i class="fas fa-edit me-1"></i> Update Transport
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($billCopyNotifications)): ?>
                    <div class="notif-cat-section" data-cat="bill_copy">
                        <div class="px-3 py-2 bg-danger-subtle border-bottom d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-danger-emphasis small text-uppercase">
                                <i class="fas fa-file-upload me-1"></i> Purchase Bills Waiting for Bill Document Upload (Last 30 Days)
                            </span>
                            <span class="badge bg-danger text-white rounded-pill notif-cat-count"><?= count($billCopyNotifications) ?></span>
                        </div>
                        <div class="list-group list-group-flush">
                            <?php foreach ($billCopyNotifications as $bc): ?>
                                <?php
                                    $bcDate = (string) ($bc['bill_date'] ?? '');
                                    $bcOverdue = $bcDate !== '' && $bcDate < $today;
                                ?>
                                <div class="list-group-item notif-item <?= $bcOverdue ? 'notif-overdue' : '' ?>"
                                     data-cat="bill_copy"
                                     data-kind="<?= $bcOverdue ? 'overdue' : 'today' ?>"
                                     data-search="<?= esc(strtolower('bill copy document ' . ($bc['bill_number'] ?? '') . ' ' . ($bc['vendor_name'] ?? ''))) ?>">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <div>
                                            <a href="<?= site_url('bills/view/' . (int) $bc['id']) ?>" class="fw-bold text-dark text-decoration-none">
                                                <i class="fas fa-file-invoice-dollar text-danger me-1"></i>Bill #<?= esc($bc['bill_number']) ?> — <?= esc($bc['vendor_name'] ?? 'Vendor') ?>
                                            </a>
                                            <div class="small text-muted mt-1">
                                                <i class="far fa-calendar-alt me-1"></i><?= $bcDate !== '' ? date('d M, Y', strtotime($bcDate)) : '-' ?>
                                                &middot; <strong>&#8377;<?= number_format((float) ($bc['total_amount'] ?? 0), 2) ?></strong>
                                                &middot; <span class="text-danger">Bill copy not uploaded</span>
                                            </div>
                                        </div>
                                        <a href="<?= site_url('bills/view/' . (int) $bc['id']) ?>" class="btn btn-sm btn-danger fw-semibold">
                                            <i class="fas fa-upload me-1"></i> Upload Bill
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if (!empty($chequeNotifications)): ?>
                    <div class="notif-cat-section" data-cat="cheques">
                        <div class="px-3 py-2 bg-info-subtle border-bottom d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-info-emphasis small text-uppercase">
                                <i class="fas fa-money-check-alt me-1"></i> Cheque Deposits (Not Deposited)
                            </span>
                            <span class="badge bg-info text-dark rounded-pill notif-cat-count"><?= count($chequeNotifications) ?></span>
                        </div>
                        <div class="list-group list-group-flush">
                            <?php foreach ($chequeNotifications as $cIdx => $c): ?>
                                <?php
                                    $cDueDate      = !empty($c['deposit_date']) ? (string) $c['deposit_date'] : (string) $c['cheque_date'];
                                    $cOverdue      = $cDueDate < $today;
                                    $cRescheduled  = (($c['status'] ?? '') === 'Rescheduled');
                                ?>
                                <div class="list-group-item notif-item <?= $cOverdue ? 'notif-overdue' : '' ?>"
                                     data-cat="cheques"
                                     data-kind="<?= $cOverdue ? 'overdue' : 'today' ?>"
                                     data-search="<?= esc(strtolower('cheque ' . ($c['cheque_number'] ?? '') . ' ' . ($c['customer_name'] ?? '') . ' ' . ($c['cheque_bank_name'] ?? '') . ' ' . ($c['deposit_number'] ?? '') . ' ' . ($c['status'] ?? ''))) ?>">
                                    <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
                                        <div class="d-flex align-items-start gap-2" style="min-width: 0; flex: 1;">
                                            <span class="badge bg-light text-dark border mt-1">#<?= $cIdx + 1 ?></span>
                                            <div style="min-width: 0; flex: 1;">
                                                <a href="<?= site_url('cheque_deposits/view/' . $c['id']) ?>" class="fw-bold text-dark text-decoration-none d-block text-truncate">
                                                    <i class="fas fa-money-check-alt text-info me-1"></i>
                                                    Cheque #<?= esc($c['cheque_number']) ?> &mdash; <?= esc($c['customer_name'] ?? 'Customer') ?>
                                                </a>
                                                <div class="d-flex flex-wrap align-items-center gap-2 mt-1 small">
                                                    <span class="<?= $cOverdue ? 'text-danger fw-semibold' : 'text-muted' ?>">
                                                        <i class="far fa-calendar-alt me-1"></i><?= $cRescheduled ? 'Rescheduled Deposit: ' : 'Deposit Date: ' ?><?= date('d M, Y', strtotime($cDueDate)) ?>
                                                    </span>
                                                    <span class="badge <?= $cOverdue ? 'bg-danger' : 'bg-warning text-dark' ?>">
                                                        <?= $cOverdue ? 'Not Deposited (Past)' : 'Cheque Due Today' ?>
                                                    </span>
                                                    <?php if (!empty($c['cheque_bank_name'])): ?>
                                                        <span class="text-muted"><i class="fas fa-university me-1"></i><?= esc($c['cheque_bank_name']) ?></span>
                                                    <?php endif; ?>
                                                    <span class="fw-semibold text-dark">&#8377;<?= number_format((float) $c['amount'], 2) ?></span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center gap-2 flex-shrink-0 notif-actions">
                                            <span class="badge bg-info text-dark">Cheque</span>
                                            <span class="badge <?= $cRescheduled ? 'bg-warning text-dark' : 'bg-secondary' ?>">
                                                <?= esc($c['status'] ?: 'Received') ?>
                                            </span>
                                            <a href="<?= site_url('cheque_deposits/view/' . $c['id']) ?>" class="btn btn-sm btn-info text-white py-0 px-2" title="View Cheque">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <?php if (can('cheque_deposit.edit')): ?>
                                            <a href="<?= site_url('cheque_deposits/edit/' . $c['id']) ?>" class="btn btn-sm btn-primary py-0 px-2" title="Deposit / Edit Cheque">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($notifications)): ?>
                    <div class="notif-cat-section" data-cat="tasks">
                        <div class="px-3 py-2 bg-primary-subtle border-bottom border-top d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-primary-emphasis small text-uppercase">
                                <i class="fas fa-calendar-check me-1"></i> Calendar &amp; Tasks
                            </span>
                            <span class="badge bg-primary rounded-pill notif-cat-count"><?= count($notifications) ?></span>
                        </div>
                        <div class="list-group list-group-flush">
                            <?php foreach ($notifications as $idx => $t): ?>
                                <?php $rowNo = $idx + 1; ?>
                    <?php
                        $isOverdue = (string) $t['reminder_date'] < $today;
                        $st = $t['status'] ?? 'new';
                        $stBadge = match ($st) {
                            'in_progress' => 'primary',
                            'rescheduled' => 'warning text-dark',
                            'new'         => 'info text-dark',
                            default       => 'secondary',
                        };
                        $stLabel = match ($st) {
                            'new'           => 'New',
                            'yet_to_assign' => 'Yet to Assign',
                            'in_progress'   => 'In Progress',
                            'rescheduled'   => 'Rescheduled',
                            default         => ucfirst(str_replace('_', ' ', $st)),
                        };
                        $prioBadge = $t['priority'] === 'high' ? 'danger' : ($t['priority'] === 'medium' ? 'warning text-dark' : 'info text-dark');
                    ?>
                    <div class="list-group-item notif-item <?= $isOverdue ? 'notif-overdue' : '' ?>"
                         data-cat="tasks"
                         data-kind="<?= $isOverdue ? 'overdue' : 'today' ?>"
                         data-search="<?= esc(strtolower($t['title'] . ' ' . ($t['assigned_name'] ?? ''))) ?>">
                        <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
                            <div class="d-flex align-items-start gap-2" style="min-width: 0; flex: 1;">
                                <span class="badge bg-light text-dark border mt-1">#<?= $rowNo ?></span>
                                <div style="min-width: 0; flex: 1;">
                                    <a href="<?= site_url('calendar/view/' . $t['id']) ?>" class="fw-bold text-dark text-decoration-none d-block text-truncate">
                                        <?= esc($t['title']) ?>
                                    </a>
                                    <?php if (!empty($t['description'])): ?>
                                        <div class="small text-muted text-truncate"><?= esc($t['description']) ?></div>
                                    <?php endif; ?>
                                    <div class="d-flex flex-wrap align-items-center gap-2 mt-1 small">
                                        <span class="<?= $isOverdue ? 'text-danger fw-semibold' : 'text-muted' ?>">
                                            <i class="far fa-calendar-alt me-1"></i><?= date('d M, Y', strtotime($t['reminder_date'])) ?>
                                            <?= !empty($t['reminder_time']) ? ' &middot; ' . esc(substr((string) $t['reminder_time'], 0, 5)) : '' ?>
                                        </span>
                                        <?php if ($isOverdue): ?>
                                            <span class="badge bg-danger">Overdue</span>
                                        <?php else: ?>
                                            <span class="badge bg-info text-dark">Today</span>
                                        <?php endif; ?>
                                        <?php if (!empty($t['assigned_name'])): ?>
                                            <span class="text-primary"><i class="fas fa-user-check me-1"></i><?= esc($t['assigned_name']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted"><i class="fas fa-user-slash me-1"></i>Unassigned</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2 flex-shrink-0 notif-actions">
                                <span class="badge bg-<?= $prioBadge ?>"><?= ucfirst($t['priority']) ?></span>
                                <span class="badge bg-<?= $stBadge ?>"><?= esc($stLabel) ?></span>
                                <a href="<?= site_url('calendar/view/' . $t['id']) ?>" class="btn btn-sm btn-info text-white py-0 px-2" title="View Task">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <?php if (can('calendar.edit')): ?>
                                <a href="<?= site_url('calendar/edit/' . $t['id']) ?>" class="btn btn-sm btn-primary py-0 px-2" title="Edit Task">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <div id="notifEmptyFilter" class="text-center py-4 text-muted d-none">
                No matching notifications found.
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
    .notif-kpi-card {
        border-radius: 14px;
        padding: 1rem 1.2rem;
        color: #ffffff;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.12);
        transition: transform 0.16s ease, box-shadow 0.16s ease;
        display: flex;
        justify-content: space-between;
        align-items: center;
        cursor: pointer;
    }
    .notif-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 22px rgba(15, 23, 42, 0.18);
    }
    .notif-kpi-primary { background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%); }
    .notif-kpi-danger  { background: linear-gradient(135deg, #991b1b 0%, #dc2626 100%); }
    .notif-kpi-warning { background: linear-gradient(135deg, #b45309 0%, #f59e0b 100%); }
    .notif-kpi-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: rgba(255, 255, 255, 0.85);
        margin-bottom: 0.2rem;
    }
    .notif-kpi-value {
        font-size: 1.65rem;
        font-weight: 800;
        line-height: 1.1;
        font-variant-numeric: tabular-nums;
    }
    .notif-kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.18);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
    }
    .notif-main-card {
        border-radius: 14px;
        overflow: hidden;
    }
    .notif-search-wrap {
        width: 100%;
        max-width: 280px;
    }
    @media (max-width: 767.98px) {
        .notif-search-wrap {
            max-width: 100%;
        }
        .notif-actions {
            width: 100%;
            justify-content: flex-end;
            padding-top: 0.35rem;
            border-top: 1px dashed #e2e8f0;
        }
    }
    .notif-item {
        padding: 0.85rem 1rem;
        transition: background-color 0.15s ease;
    }
    .notif-item.notif-overdue {
        border-left: 4px solid #dc3545;
        background-color: #fff5f5;
    }
    .notif-item:not(.notif-overdue) {
        border-left: 4px solid #0ea5e9;
    }
    .notif-item:hover {
        background-color: #f8fafc;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var activeFilter = 'all';
    var activeCat = 'all';
    var searchInput = document.getElementById('notifSearchInput');
    var items = document.querySelectorAll('.notif-item');
    var sections = document.querySelectorAll('.notif-cat-section');
    var emptyMsg = document.getElementById('notifEmptyFilter');

    function applyFilter() {
        var q = (searchInput ? searchInput.value : '').trim().toLowerCase();
        var visible = 0;
        items.forEach(function(el) {
            var catOk  = (activeCat === 'all') || (el.getAttribute('data-cat') === activeCat);
            var kindOk = (activeFilter === 'all') || (el.getAttribute('data-kind') === activeFilter);
            var textOk = !q || (el.getAttribute('data-search') || '').indexOf(q) !== -1;
            if (catOk && kindOk && textOk) {
                el.classList.remove('d-none');
                visible++;
            } else {
                el.classList.add('d-none');
            }
        });
        sections.forEach(function(sec) {
            var secCat = sec.getAttribute('data-cat');
            var secVisible = sec.querySelectorAll('.notif-item:not(.d-none)').length;
            var showSec = ((activeCat === 'all') || (secCat === activeCat)) && secVisible > 0;
            sec.classList.toggle('d-none', !showSec);
            var cntEl = sec.querySelector('.notif-cat-count');
            if (cntEl) cntEl.textContent = secVisible;
        });
        if (emptyMsg) {
            emptyMsg.classList.toggle('d-none', visible > 0 || items.length === 0);
        }
    }

    function setCategory(cat) {
        activeCat = cat;
        document.querySelectorAll('.notif-cat-btn').forEach(function(btn) {
            var c = btn.getAttribute('data-cat');
            var isMatch = c === cat;
            if (c === 'all') {
                btn.className = 'btn notif-cat-btn ' + (isMatch ? 'btn-dark active' : 'btn-outline-dark');
            } else if (c === 'cheques') {
                btn.className = 'btn notif-cat-btn ' + (isMatch ? 'btn-info text-dark active' : 'btn-outline-info text-dark');
            } else {
                btn.className = 'btn notif-cat-btn ' + (isMatch ? 'btn-primary active' : 'btn-outline-primary');
            }
        });
        applyFilter();
    }

    document.querySelectorAll('.notif-cat-btn').forEach(function(el) {
        el.addEventListener('click', function() {
            setCategory(this.getAttribute('data-cat'));
        });
    });

    function setFilter(f) {
        activeFilter = f;
        document.querySelectorAll('.notif-filter-btn').forEach(function(btn) {
            var isMatch = btn.getAttribute('data-filter') === f;
            btn.classList.toggle('active', isMatch);
            if (btn.getAttribute('data-filter') === 'all') {
                btn.className = 'btn notif-filter-btn ' + (isMatch ? 'btn-primary active' : 'btn-outline-primary');
            } else if (btn.getAttribute('data-filter') === 'overdue') {
                btn.className = 'btn notif-filter-btn ' + (isMatch ? 'btn-danger active' : 'btn-outline-danger');
            } else {
                btn.className = 'btn notif-filter-btn ' + (isMatch ? 'btn-warning active' : 'btn-outline-warning');
            }
        });
        applyFilter();
    }

    document.querySelectorAll('.notif-filter-btn, .notif-kpi-card').forEach(function(el) {
        el.addEventListener('click', function() {
            setFilter(this.getAttribute('data-filter'));
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', applyFilter);
    }
});
</script>
<?= $this->endSection() ?>
