<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?>Notifications<?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-3 align-items-center">
    <div class="col-sm-7">
        <h1 class="m-0"><i class="fas fa-bell text-warning me-2"></i>Notifications</h1>
        <div class="text-muted small">Pending tasks, cheques, and bill/invoice updates needing attention — update tasks right here</div>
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
$employees                     = $employees ?? [];
$todayIst                      = $today ?? date('Y-m-d');
$tomorrowIst                   = date('Y-m-d', strtotime($todayIst . ' +1 day'));
$plus3Ist                      = date('Y-m-d', strtotime($todayIst . ' +3 days'));
$plus7Ist                      = date('Y-m-d', strtotime($todayIst . ' +7 days'));
$canEditTask                   = can('calendar.edit');

$cntTasks   = count($notifications);
$cntCheques = count($chequeNotifications);
$cntBillTr  = count($billTransportNotifications);
$cntBillCp  = count($billCopyNotifications);
$cntInvTr   = count($invoiceTransportNotifications);
$cntTotal   = $cntTasks + $cntCheques + $cntBillTr + $cntBillCp + $cntInvTr;

$cntOverdue = 0;
$cntToday   = 0;
foreach ($notifications as $n) {
    if ((string) $n['reminder_date'] < $todayIst) $cntOverdue++; else $cntToday++;
}
foreach ($chequeNotifications as $c) {
    $cDueDate = !empty($c['deposit_date']) ? (string) $c['deposit_date'] : (string) $c['cheque_date'];
    if ($cDueDate < $todayIst) $cntOverdue++; else $cntToday++;
}
foreach ($billCopyNotifications as $bc) {
    if ((string) ($bc['bill_date'] ?? '') < $todayIst) $cntOverdue++; else $cntToday++;
}
foreach ($billTransportNotifications as $bt) {
    if ((string) ($bt['bill_date'] ?? '') < $todayIst) $cntOverdue++; else $cntToday++;
}
foreach ($invoiceTransportNotifications as $it) {
    if ((string) ($it['invoice_date'] ?? '') < $todayIst) $cntOverdue++; else $cntToday++;
}

$daysOverdueLabel = static function (string $dateStr) use ($todayIst): string {
    if ($dateStr === '' || $dateStr >= $todayIst) return '';
    $d = max(1, (int) round((strtotime($todayIst) - strtotime($dateStr)) / 86400));
    return $d . 'd overdue';
};
?>

<!-- Clickable KPI Filter Cards -->
<div class="row g-2 g-md-3 mb-3">
    <div class="col-12 col-sm-4">
        <div class="notif-kpi-card notif-kpi-primary notif-kpi-active h-100" data-filter="all" title="Show all pending notifications">
            <div>
                <div class="notif-kpi-label">All Pending</div>
                <div class="notif-kpi-value"><?= $cntTotal ?></div>
            </div>
            <div class="notif-kpi-icon"><i class="fas fa-bell"></i></div>
        </div>
    </div>
    <div class="col-6 col-sm-4">
        <div class="notif-kpi-card notif-kpi-danger h-100" data-filter="overdue" title="Show overdue items only">
            <div>
                <div class="notif-kpi-label">Overdue (Past)</div>
                <div class="notif-kpi-value"><?= $cntOverdue ?></div>
            </div>
            <div class="notif-kpi-icon"><i class="fas fa-exclamation-triangle"></i></div>
        </div>
    </div>
    <div class="col-6 col-sm-4">
        <div class="notif-kpi-card notif-kpi-warning h-100" data-filter="today" title="Show items due today only">
            <div>
                <div class="notif-kpi-label">Due Today</div>
                <div class="notif-kpi-value"><?= $cntToday ?></div>
            </div>
            <div class="notif-kpi-icon"><i class="fas fa-calendar-day"></i></div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm notif-main-card">
    <div class="card-header bg-white py-3">
        <!-- Category Pills (wrap cleanly on mobile) -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <div class="d-flex flex-wrap gap-1" id="notifCatPills">
                <button type="button" class="btn btn-xs notif-pill-btn active" data-cat="all">
                    All <span class="badge bg-dark ms-1"><?= $cntTotal ?></span>
                </button>
                <button type="button" class="btn btn-xs notif-pill-btn <?= $cntTasks === 0 ? 'opacity-50' : '' ?>" data-cat="tasks">
                    <i class="fas fa-calendar-check text-primary me-1"></i>Tasks <span class="badge bg-primary ms-1"><?= $cntTasks ?></span>
                </button>
                <button type="button" class="btn btn-xs notif-pill-btn <?= $cntCheques === 0 ? 'opacity-50' : '' ?>" data-cat="cheques">
                    <i class="fas fa-money-check-alt text-info me-1"></i>Cheques <span class="badge bg-info text-dark ms-1"><?= $cntCheques ?></span>
                </button>
                <button type="button" class="btn btn-xs notif-pill-btn <?= $cntBillTr === 0 ? 'opacity-50' : '' ?>" data-cat="bill_transport">
                    <i class="fas fa-truck text-warning me-1"></i>Bill Transport <span class="badge bg-warning text-dark ms-1"><?= $cntBillTr ?></span>
                </button>
                <button type="button" class="btn btn-xs notif-pill-btn <?= $cntBillCp === 0 ? 'opacity-50' : '' ?>" data-cat="bill_copy">
                    <i class="fas fa-file-upload text-danger me-1"></i>Bill Copy <span class="badge bg-danger ms-1"><?= $cntBillCp ?></span>
                </button>
                <button type="button" class="btn btn-xs notif-pill-btn <?= $cntInvTr === 0 ? 'opacity-50' : '' ?>" data-cat="invoice_transport">
                    <i class="fas fa-shipping-fast text-secondary me-1"></i>Invoice Transport <span class="badge bg-secondary ms-1"><?= $cntInvTr ?></span>
                </button>
            </div>
        </div>

        <!-- Due Filter + Search -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="btn-group btn-group-sm" role="group" aria-label="Filter notifications">
                <button type="button" class="btn btn-primary notif-filter-btn active" data-filter="all">All (<?= $cntTotal ?>)</button>
                <button type="button" class="btn btn-outline-danger notif-filter-btn" data-filter="overdue">Overdue (<?= $cntOverdue ?>)</button>
                <button type="button" class="btn btn-outline-warning text-dark notif-filter-btn" data-filter="today">Today (<?= $cntToday ?>)</button>
            </div>
            <div class="input-group input-group-sm notif-search-wrap">
                <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
                <input type="text" id="notifSearchInput" class="form-control" placeholder="Search task, cheque, bill, party...">
                <button type="button" class="btn btn-outline-secondary d-none" id="notifClearSearch" title="Clear search"><i class="fas fa-times"></i></button>
            </div>
        </div>
    </div>

    <div class="card-body p-0">
        <?php if ($cntTotal === 0): ?>
            <div class="text-center py-5 text-muted">
                <i class="fas fa-check-circle fa-3x text-success mb-2 d-block"></i>
                <h6 class="fw-bold mb-1">All caught up!</h6>
                <div class="small">No pending tasks, cheques, or bills/invoices waiting for updates.</div>
            </div>
        <?php else: ?>
            <div id="notifList">
                <!-- 1. Calendar & Tasks (Top Priority with 1-Click Quick Update & Done) -->
                <?php if (!empty($notifications)): ?>
                    <div class="notif-cat-section" data-cat="tasks">
                        <div class="px-3 py-2 bg-primary-subtle border-bottom d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-primary-emphasis small text-uppercase">
                                <i class="fas fa-calendar-check me-1"></i> Calendar &amp; Tasks (Due Today &amp; Past)
                            </span>
                            <span class="badge bg-primary rounded-pill notif-cat-count"><?= $cntTasks ?></span>
                        </div>
                        <div class="list-group list-group-flush">
                            <?php foreach ($notifications as $t): ?>
                                <?php
                                    $tDate     = (string) ($t['reminder_date'] ?? '');
                                    $isOverdue = $tDate !== '' && $tDate < $todayIst;
                                    $st        = (string) ($t['status'] ?? 'new');
                                    $stBadge   = match ($st) {
                                        'in_progress' => 'primary',
                                        'rescheduled' => 'warning text-dark',
                                        'new'         => 'info text-dark',
                                        default       => 'secondary',
                                    };
                                    $stLabel   = match ($st) {
                                        'new'           => 'New',
                                        'yet_to_assign' => 'Yet to Assign',
                                        'in_progress'   => 'In Progress',
                                        'rescheduled'   => 'Rescheduled',
                                        default         => ucfirst(str_replace('_', ' ', $st)),
                                    };
                                    $prioBadge = $t['priority'] === 'high' ? 'danger' : ($t['priority'] === 'medium' ? 'warning text-dark' : 'light text-dark border');
                                    $odLabel   = $daysOverdueLabel($tDate);
                                ?>
                                <div class="list-group-item notif-item <?= $isOverdue ? 'notif-overdue' : 'notif-today' ?>"
                                     data-cat="tasks"
                                     data-kind="<?= $isOverdue ? 'overdue' : 'today' ?>"
                                     data-search="<?= esc(strtolower('task ' . $t['title'] . ' ' . ($t['description'] ?? '') . ' ' . ($t['assigned_name'] ?? ''))) ?>">
                                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                        <div style="min-width: 0; flex: 1;">
                                            <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                                                <a href="<?= site_url('calendar/view/' . $t['id']) ?>" class="fw-bold text-dark text-decoration-none">
                                                    <?= esc($t['title']) ?>
                                                </a>
                                                <?php if ($isOverdue): ?>
                                                    <span class="badge bg-danger"><?= esc($odLabel ?: 'Overdue') ?></span>
                                                <?php else: ?>
                                                    <span class="badge bg-primary">Today</span>
                                                <?php endif; ?>
                                                <span class="badge bg-<?= $stBadge ?>"><?= esc($stLabel) ?></span>
                                                <span class="badge bg-<?= $prioBadge ?>" style="font-size:.68rem;"><?= ucfirst($t['priority']) ?></span>
                                            </div>
                                            <?php if (!empty($t['description'])): ?>
                                                <div class="small text-secondary mb-1 notif-desc-clamp"><?= esc($t['description']) ?></div>
                                            <?php endif; ?>
                                            <div class="d-flex flex-wrap align-items-center gap-2 small">
                                                <span class="<?= $isOverdue ? 'text-danger fw-semibold' : 'text-muted' ?>">
                                                    <i class="far fa-calendar-alt me-1"></i><?= date('d M Y', strtotime($tDate)) ?>
                                                    <?= !empty($t['reminder_time']) ? ' &middot; ' . esc(date('h:i A', strtotime($t['reminder_time']))) : '' ?>
                                                </span>
                                                <?php if (!empty($t['assigned_name'])): ?>
                                                    <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle fw-normal">
                                                        <i class="fas fa-user-check me-1"></i><?= esc($t['assigned_name']) ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning-subtle text-dark border border-warning-subtle fw-normal">
                                                        <i class="fas fa-user-plus me-1"></i>Unassigned
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <div class="d-flex flex-wrap align-items-center gap-1 flex-shrink-0">
                                            <?php if ($canEditTask): ?>
                                                <button type="button" class="btn btn-sm btn-primary fw-semibold notif-quick-update-btn" data-id="<?= (int) $t['id'] ?>" title="Assign, change status, reschedule, or add note">
                                                    <i class="fas fa-sliders-h me-1"></i> Update
                                                </button>
                                                <button type="button" class="btn btn-sm btn-success fw-semibold notif-quick-done-btn" data-id="<?= (int) $t['id'] ?>" data-title="<?= esc($t['title']) ?>" title="Mark Completed">
                                                    <i class="fas fa-check me-1"></i> Done
                                                </button>
                                            <?php endif; ?>
                                            <a href="<?= site_url('calendar/view/' . $t['id']) ?>" class="btn btn-sm btn-outline-secondary" title="View &amp; History">
                                                <i class="fas fa-history"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- 2. Cheque Deposits -->
                <?php if (!empty($chequeNotifications)): ?>
                    <div class="notif-cat-section" data-cat="cheques">
                        <div class="px-3 py-2 bg-info-subtle border-bottom border-top d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-info-emphasis small text-uppercase">
                                <i class="fas fa-money-check-alt me-1"></i> Cheque Deposits Waiting for Deposit
                            </span>
                            <span class="badge bg-info text-dark rounded-pill notif-cat-count"><?= $cntCheques ?></span>
                        </div>
                        <div class="list-group list-group-flush">
                            <?php foreach ($chequeNotifications as $c): ?>
                                <?php
                                    $cDueDate     = !empty($c['deposit_date']) ? (string) $c['deposit_date'] : (string) $c['cheque_date'];
                                    $cOverdue     = $cDueDate < $todayIst;
                                    $cRescheduled = (($c['status'] ?? '') === 'Rescheduled');
                                    $odLabel      = $daysOverdueLabel($cDueDate);
                                ?>
                                <div class="list-group-item notif-item <?= $cOverdue ? 'notif-overdue' : 'notif-today' ?>"
                                     data-cat="cheques"
                                     data-kind="<?= $cOverdue ? 'overdue' : 'today' ?>"
                                     data-search="<?= esc(strtolower('cheque ' . ($c['cheque_number'] ?? '') . ' ' . ($c['customer_name'] ?? '') . ' ' . ($c['cheque_bank_name'] ?? '') . ' ' . ($c['status'] ?? ''))) ?>">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <div style="min-width: 0; flex: 1;">
                                            <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                                                <a href="<?= site_url('cheque_deposits/view/' . $c['id']) ?>" class="fw-bold text-dark text-decoration-none">
                                                    <i class="fas fa-money-check-alt text-info me-1"></i>Cheque #<?= esc($c['cheque_number']) ?> — <?= esc($c['customer_name'] ?? 'Customer') ?>
                                                </a>
                                                <span class="badge <?= $cOverdue ? 'bg-danger' : 'bg-warning text-dark' ?>">
                                                    <?= $cOverdue ? esc($odLabel ?: 'Not Deposited') : 'Due Today' ?>
                                                </span>
                                                <span class="badge <?= $cRescheduled ? 'bg-warning text-dark' : 'bg-secondary' ?>">
                                                    <?= esc($c['status'] ?: 'Received') ?>
                                                </span>
                                            </div>
                                            <div class="d-flex flex-wrap align-items-center gap-2 small text-muted">
                                                <span class="<?= $cOverdue ? 'text-danger fw-semibold' : '' ?>">
                                                    <i class="far fa-calendar-alt me-1"></i><?= $cRescheduled ? 'Rescheduled: ' : 'Deposit Date: ' ?><?= date('d M Y', strtotime($cDueDate)) ?>
                                                </span>
                                                <strong class="text-dark">&#8377;<?= number_format((float) $c['amount'], 2) ?></strong>
                                                <?php if (!empty($c['cheque_bank_name'])): ?>
                                                    <span><i class="fas fa-university me-1"></i><?= esc($c['cheque_bank_name']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="d-flex flex-wrap gap-1 flex-shrink-0">
                                            <?php if (can('cheque_deposit.edit')): ?>
                                            <a href="<?= site_url('cheque_deposits/edit/' . $c['id']) ?>" class="btn btn-sm btn-primary fw-semibold">
                                                <i class="fas fa-edit me-1"></i> Deposit / Update
                                            </a>
                                            <?php endif; ?>
                                            <a href="<?= site_url('cheque_deposits/view/' . $c['id']) ?>" class="btn btn-sm btn-outline-secondary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- 3. Sales Invoices Waiting for Transport Details -->
                <?php if (!empty($invoiceTransportNotifications)): ?>
                    <div class="notif-cat-section" data-cat="invoice_transport">
                        <div class="px-3 py-2 bg-secondary-subtle border-bottom border-top d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-dark small text-uppercase">
                                <i class="fas fa-shipping-fast me-1 text-primary"></i> Sales Invoices Waiting for Transport Details (Last 30 Days)
                            </span>
                            <span class="badge bg-secondary text-white rounded-pill notif-cat-count"><?= $cntInvTr ?></span>
                        </div>
                        <div class="list-group list-group-flush">
                            <?php foreach ($invoiceTransportNotifications as $it): ?>
                                <?php
                                    $itDate    = (string) ($it['invoice_date'] ?? '');
                                    $itOverdue = $itDate !== '' && $itDate < $todayIst;
                                    $itMissing = [];
                                    if (empty($it['transport_type'])) $itMissing[] = 'Transport Details';
                                    if (empty($it['waybill_number'])) $itMissing[] = 'Waybill / LR No';
                                ?>
                                <div class="list-group-item notif-item <?= $itOverdue ? 'notif-overdue' : 'notif-today' ?>"
                                     data-cat="invoice_transport"
                                     data-kind="<?= $itOverdue ? 'overdue' : 'today' ?>"
                                     data-search="<?= esc(strtolower('invoice transport ' . ($it['invoice_number'] ?? '') . ' ' . ($it['customer_name'] ?? '') . ' ' . ($it['transport_name'] ?? ''))) ?>">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <div style="min-width: 0; flex: 1;">
                                            <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                                                <a href="<?= site_url('invoices/view/' . (int) $it['id']) ?>" class="fw-bold text-dark text-decoration-none">
                                                    <i class="fas fa-shipping-fast text-primary me-1"></i><?= esc($it['invoice_number']) ?> — <?= esc($it['customer_name'] ?? 'Customer') ?>
                                                </a>
                                                <?php if (!empty($itMissing)): ?>
                                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Missing: <?= esc(implode(', ', $itMissing)) ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="small text-muted">
                                                <i class="far fa-calendar-alt me-1"></i><?= $itDate !== '' ? date('d M Y', strtotime($itDate)) : '-' ?>
                                                &middot; <strong class="text-dark">&#8377;<?= number_format((float) ($it['total_amount'] ?? 0), 2) ?></strong>
                                            </div>
                                        </div>
                                        <a href="<?= site_url('invoices/view/' . (int) $it['id']) ?>" class="btn btn-sm btn-primary fw-semibold flex-shrink-0">
                                            <i class="fas fa-edit me-1"></i> Update Transport
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- 4. Purchase Bills Waiting for Transport Details -->
                <?php if (!empty($billTransportNotifications)): ?>
                    <div class="notif-cat-section" data-cat="bill_transport">
                        <div class="px-3 py-2 bg-warning-subtle border-bottom border-top d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-warning-emphasis small text-uppercase">
                                <i class="fas fa-truck me-1"></i> Purchase Bills Waiting for Transport Details
                            </span>
                            <span class="badge bg-warning text-dark rounded-pill notif-cat-count"><?= $cntBillTr ?></span>
                        </div>
                        <div class="list-group list-group-flush">
                            <?php foreach ($billTransportNotifications as $bt): ?>
                                <?php
                                    $btDate       = (string) ($bt['bill_date'] ?? '');
                                    $btOverdue    = $btDate !== '' && $btDate < $todayIst;
                                    $missingParts = [];
                                    if (empty($bt['transport_type'])) $missingParts[] = 'Transport Type';
                                    if (empty($bt['transport_name'])) $missingParts[] = 'Transport Name';
                                    if (($bt['transport_paid_type'] ?? '') !== 'Paid (Vendor Paid)' && (float) ($bt['transport_cost'] ?? 0) <= 0) {
                                        $missingParts[] = 'Transport Cost';
                                    }
                                    if (empty($bt['transport_lr_image'])) {
                                        $missingParts[] = 'LR / Transport Slip';
                                    }
                                ?>
                                <div class="list-group-item notif-item <?= $btOverdue ? 'notif-overdue' : 'notif-today' ?>"
                                     data-cat="bill_transport"
                                     data-kind="<?= $btOverdue ? 'overdue' : 'today' ?>"
                                     data-search="<?= esc(strtolower('bill transport ' . ($bt['bill_number'] ?? '') . ' ' . ($bt['vendor_name'] ?? '') . ' ' . ($bt['transport_name'] ?? ''))) ?>">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <div style="min-width: 0; flex: 1;">
                                            <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                                                <a href="<?= site_url('bills/view/' . (int) $bt['id']) ?>" class="fw-bold text-dark text-decoration-none">
                                                    <i class="fas fa-truck text-warning me-1"></i>Bill #<?= esc($bt['bill_number']) ?> — <?= esc($bt['vendor_name'] ?? 'Vendor') ?>
                                                </a>
                                                <?php if (!empty($missingParts)): ?>
                                                    <span class="badge bg-warning-subtle text-dark border border-warning-subtle">Missing: <?= esc(implode(', ', $missingParts)) ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="small text-muted">
                                                <i class="far fa-calendar-alt me-1"></i><?= $btDate !== '' ? date('d M Y', strtotime($btDate)) : '-' ?>
                                                &middot; <strong class="text-dark">&#8377;<?= number_format((float) ($bt['total_amount'] ?? 0), 2) ?></strong>
                                            </div>
                                        </div>
                                        <a href="<?= site_url('bills/view/' . (int) $bt['id']) ?>" class="btn btn-sm btn-warning fw-semibold flex-shrink-0">
                                            <i class="fas fa-edit me-1"></i> Update Transport
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- 5. Purchase Bills Waiting for Bill Copy Upload -->
                <?php if (!empty($billCopyNotifications)): ?>
                    <div class="notif-cat-section" data-cat="bill_copy">
                        <div class="px-3 py-2 bg-danger-subtle border-bottom border-top d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-danger-emphasis small text-uppercase">
                                <i class="fas fa-file-upload me-1"></i> Purchase Bills Waiting for Bill Document Upload (Last 30 Days)
                            </span>
                            <span class="badge bg-danger text-white rounded-pill notif-cat-count"><?= $cntBillCp ?></span>
                        </div>
                        <div class="list-group list-group-flush">
                            <?php foreach ($billCopyNotifications as $bc): ?>
                                <?php
                                    $bcDate    = (string) ($bc['bill_date'] ?? '');
                                    $bcOverdue = $bcDate !== '' && $bcDate < $todayIst;
                                ?>
                                <div class="list-group-item notif-item <?= $bcOverdue ? 'notif-overdue' : 'notif-today' ?>"
                                     data-cat="bill_copy"
                                     data-kind="<?= $bcOverdue ? 'overdue' : 'today' ?>"
                                     data-search="<?= esc(strtolower('bill copy document ' . ($bc['bill_number'] ?? '') . ' ' . ($bc['vendor_name'] ?? ''))) ?>">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <div style="min-width: 0; flex: 1;">
                                            <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                                                <a href="<?= site_url('bills/view/' . (int) $bc['id']) ?>" class="fw-bold text-dark text-decoration-none">
                                                    <i class="fas fa-file-invoice-dollar text-danger me-1"></i>Bill #<?= esc($bc['bill_number']) ?> — <?= esc($bc['vendor_name'] ?? 'Vendor') ?>
                                                </a>
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Bill Copy Not Uploaded</span>
                                            </div>
                                            <div class="small text-muted">
                                                <i class="far fa-calendar-alt me-1"></i><?= $bcDate !== '' ? date('d M Y', strtotime($bcDate)) : '-' ?>
                                                &middot; <strong class="text-dark">&#8377;<?= number_format((float) ($bc['total_amount'] ?? 0), 2) ?></strong>
                                            </div>
                                        </div>
                                        <a href="<?= site_url('bills/view/' . (int) $bc['id']) ?>" class="btn btn-sm btn-danger fw-semibold flex-shrink-0">
                                            <i class="fas fa-upload me-1"></i> Upload Bill
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <div id="notifEmptyFilter" class="text-center py-5 text-muted d-none">
                <i class="far fa-check-circle fa-2x mb-2 opacity-50 d-block"></i>
                No matching notifications found for this filter.
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Quick Update Task Modal (Same effortless UX as Calendar & Tasks) -->
<?php if ($canEditTask): ?>
<div class="modal fade" id="notifQuickUpdateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="notifQuickUpdateForm" class="modal-content border-0 shadow-lg">
            <?= csrf_field() ?>
            <input type="hidden" id="nquTaskId" value="">
            <div class="modal-header text-white py-2" style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);">
                <div style="min-width:0;">
                    <h5 class="modal-title fs-6 fw-bold text-truncate mb-0"><i class="fas fa-sliders-h me-2"></i><span id="nquModalTitle">Update Task</span></h5>
                    <div class="small text-white-50" id="nquModalSub"></div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="nquErrorBox" class="alert alert-danger py-2 small d-none"></div>
                <div id="nquDescBox" class="small text-secondary bg-light rounded p-2 mb-3 border d-none" style="white-space: pre-line;"></div>

                <div class="row g-3">
                    <div class="col-12 col-sm-6">
                        <label for="nquEmployee" class="form-label small fw-semibold mb-1">Assign Employee</label>
                        <select name="assigned_to" id="nquEmployee" class="form-select form-select-sm no-select2">
                            <option value="">-- Unassigned --</option>
                            <?php foreach ($employees as $emp): ?>
                                <option value="<?= (int) $emp['id'] ?>"><?= esc($emp['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 col-sm-6">
                        <label for="nquStatus" class="form-label small fw-semibold mb-1">Status</label>
                        <select name="status" id="nquStatus" class="form-select form-select-sm no-select2">
                            <option value="new">New</option>
                            <option value="yet_to_assign">Yet to Assign</option>
                            <option value="in_progress">In Progress</option>
                            <option value="rescheduled">Rescheduled</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>

                    <div class="col-12 col-sm-6">
                        <label for="nquPriority" class="form-label small fw-semibold mb-1">Priority</label>
                        <select name="priority" id="nquPriority" class="form-select form-select-sm no-select2">
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                        </select>
                    </div>

                    <div class="col-12 col-sm-6">
                        <label for="nquNextDate" class="form-label small fw-semibold mb-1">Reschedule Date <span class="text-muted fw-normal">(Optional)</span></label>
                        <input type="date" name="next_date" id="nquNextDate" class="form-control form-control-sm" min="<?= esc($todayIst) ?>">
                        <input type="hidden" name="update_reminder_date" value="1">
                    </div>

                    <div class="col-12 mt-1">
                        <div class="d-flex flex-wrap align-items-center gap-1">
                            <span class="small text-muted me-1">Quick move:</span>
                            <button type="button" class="btn btn-xs btn-outline-secondary nqu-date-chip" data-date="<?= esc($todayIst) ?>">Today</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary nqu-date-chip" data-date="<?= esc($tomorrowIst) ?>">Tomorrow</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary nqu-date-chip" data-date="<?= esc($plus3Ist) ?>">+3 Days</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary nqu-date-chip" data-date="<?= esc($plus7Ist) ?>">+1 Week</button>
                            <button type="button" class="btn btn-xs btn-outline-danger nqu-date-chip" data-date="">Clear</button>
                        </div>
                    </div>

                    <div class="col-12">
                        <label for="nquNote" class="form-label small fw-semibold mb-1">Progress Note / Remarks <span class="text-muted fw-normal">(Optional)</span></label>
                        <textarea name="progress_note" id="nquNote" class="form-control form-control-sm" rows="2" placeholder="What was done or what's next?"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2 justify-content-between">
                <a href="#" id="nquHistoryLink" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-history me-1"></i> Full History
                </a>
                <div class="d-flex gap-1">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-semibold" id="nquSaveBtn">
                        <i class="fas fa-save me-1"></i> Save Update
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Mark Task Completed Confirmation Modal -->
<div class="modal fade" id="notifCompleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white py-2">
                <h5 class="modal-title fs-6 fw-bold"><i class="fas fa-check-circle me-2"></i>Mark Task Completed</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Mark <strong id="notifCompleteTaskName"></strong> as completed?</p>
                <div class="mb-0">
                    <label for="notifCompleteNote" class="form-label small fw-semibold mb-1">Completion Remarks (Optional)</label>
                    <textarea id="notifCompleteNote" class="form-control form-control-sm" rows="2" placeholder="Optional note for history..."></textarea>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Not Yet</button>
                <button type="button" class="btn btn-sm btn-success fw-semibold" id="notifConfirmDoneBtn">
                    <i class="fas fa-check me-1"></i> Yes, Mark Completed
                </button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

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
    .notif-kpi-card.notif-kpi-active {
        outline: 3px solid rgba(37, 99, 235, 0.55);
        outline-offset: 2px;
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
        font-size: 1.7rem;
        font-weight: 800;
        line-height: 1.1;
    }
    .notif-kpi-icon {
        font-size: 1.65rem;
        opacity: 0.28;
    }
    .notif-pill-btn {
        font-size: 0.76rem;
        padding: 0.28rem 0.68rem;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        font-weight: 600;
    }
    .notif-pill-btn:hover { background: #e2e8f0; color: #0f172a; }
    .notif-pill-btn.active { background: #1e293b; border-color: #1e293b; color: #ffffff; }
    .btn-xs { font-size: 0.72rem; padding: 0.16rem 0.5rem; }
    .notif-search-wrap { width: 260px; max-width: 100%; }
    .notif-desc-clamp {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .notif-item {
        padding: 12px 16px;
        border-left: 4px solid #cbd5e1;
        transition: background-color 0.15s ease;
    }
    .notif-item.notif-overdue { border-left-color: #dc3545; background-color: #fff8f8; }
    .notif-item.notif-today   { border-left-color: #2563eb; background-color: #ffffff; }
    .notif-item:hover         { background-color: #f1f5f9; }
</style>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var activeFilter = 'all';
    var activeCat    = 'all';
    var searchInput  = document.getElementById('notifSearchInput');
    var clearBtn     = document.getElementById('notifClearSearch');
    var emptyEl      = document.getElementById('notifEmptyFilter');
    var csrfName     = '<?= csrf_token() ?>';
    var csrfHash     = '<?= csrf_hash() ?>';
    var completeId   = null;

    var notifTasks = <?= json_encode(array_map(static function ($r) {
        return [
            'id'            => (int) $r['id'],
            'title'         => (string) $r['title'],
            'description'   => (string) ($r['description'] ?? ''),
            'reminder_date' => (string) $r['reminder_date'],
            'reminder_time' => !empty($r['reminder_time']) ? substr((string) $r['reminder_time'], 0, 5) : '',
            'priority'      => (string) ($r['priority'] ?? 'medium'),
            'status'        => (string) ($r['status'] ?? 'new'),
            'assigned_to'   => (int) ($r['assigned_to'] ?? 0),
        ];
    }, $notifications), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    var tasksById = {};
    notifTasks.forEach(function(t) { tasksById[t.id] = t; });

    function applyNotifFilters() {
        var q = searchInput ? searchInput.value.trim().toLowerCase() : '';
        if (clearBtn) clearBtn.classList.toggle('d-none', !q);

        var totalVisible = 0;
        document.querySelectorAll('.notif-cat-section').forEach(function(sec) {
            var secCat = sec.getAttribute('data-cat');
            var secVisible = 0;
            sec.querySelectorAll('.notif-item').forEach(function(item) {
                var kind = item.getAttribute('data-kind');
                var hay  = item.getAttribute('data-search') || '';
                var matchCat  = (activeCat === 'all' || secCat === activeCat);
                var matchKind = (activeFilter === 'all' || kind === activeFilter);
                var matchQ    = !q || hay.indexOf(q) !== -1;
                var show      = matchCat && matchKind && matchQ;
                item.classList.toggle('d-none', !show);
                if (show) { secVisible++; totalVisible++; }
            });
            sec.classList.toggle('d-none', secVisible === 0);
            var cntBadge = sec.querySelector('.notif-cat-count');
            if (cntBadge) cntBadge.textContent = String(secVisible);
        });

        if (emptyEl) emptyEl.classList.toggle('d-none', totalVisible > 0);
    }

    function setDueFilter(f) {
        activeFilter = f;
        document.querySelectorAll('.notif-filter-btn').forEach(function(btn) {
            var isAct = btn.getAttribute('data-filter') === f;
            btn.classList.toggle('active', isAct);
        });
        document.querySelectorAll('.notif-kpi-card').forEach(function(card) {
            card.classList.toggle('notif-kpi-active', card.getAttribute('data-filter') === f);
        });
        applyNotifFilters();
    }

    document.querySelectorAll('.notif-kpi-card, .notif-filter-btn').forEach(function(el) {
        el.addEventListener('click', function() {
            setDueFilter(el.getAttribute('data-filter') || 'all');
        });
    });

    document.querySelectorAll('.notif-pill-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            activeCat = btn.getAttribute('data-cat') || 'all';
            document.querySelectorAll('.notif-pill-btn').forEach(function(b) {
                b.classList.toggle('active', b === btn);
            });
            applyNotifFilters();
        });
    });

    if (searchInput) searchInput.addEventListener('input', applyNotifFilters);
    if (clearBtn) {
        clearBtn.addEventListener('click', function() {
            if (searchInput) searchInput.value = '';
            applyNotifFilters();
        });
    }

    // ---- Quick Update Modal for Tasks ----
    $(document).on('click', '.notif-quick-update-btn', function() {
        var t = tasksById[Number($(this).data('id'))];
        if (!t) return;

        var errBox = document.getElementById('nquErrorBox');
        if (errBox) { errBox.classList.add('d-none'); errBox.textContent = ''; }

        document.getElementById('nquTaskId').value = t.id;
        document.getElementById('nquModalTitle').textContent = t.title;
        var dtObj = new Date(t.reminder_date + 'T00:00:00');
        var niceDate = dtObj.toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' });
        document.getElementById('nquModalSub').textContent = 'Scheduled: ' + niceDate + (t.reminder_time ? ' · ' + t.reminder_time : '');

        var descBox = document.getElementById('nquDescBox');
        if (descBox) {
            if (t.description) { descBox.textContent = t.description; descBox.classList.remove('d-none'); }
            else { descBox.classList.add('d-none'); }
        }

        document.getElementById('nquEmployee').value = t.assigned_to > 0 ? String(t.assigned_to) : '';
        document.getElementById('nquStatus').value   = t.status || 'new';
        document.getElementById('nquPriority').value = t.priority || 'medium';
        var dtInp = document.getElementById('nquNextDate');
        if (dtInp._flatpickr) dtInp._flatpickr.clear();
        else dtInp.value = '';
        document.getElementById('nquNote').value = '';
        document.getElementById('nquHistoryLink').href = '<?= site_url('calendar/view') ?>/' + t.id;

        $('#notifQuickUpdateModal').modal('show');
    });

    var nquEmp = document.getElementById('nquEmployee');
    var nquSt  = document.getElementById('nquStatus');
    if (nquEmp && nquSt) {
        nquEmp.addEventListener('change', function() {
            if (nquSt.value !== 'completed' && nquSt.value !== 'cancelled' && nquSt.value !== 'rescheduled') {
                nquSt.value = nquEmp.value ? 'in_progress' : 'yet_to_assign';
            }
        });
    }

    document.querySelectorAll('.nqu-date-chip').forEach(function(chip) {
        chip.addEventListener('click', function() {
            var d = chip.getAttribute('data-date') || '';
            var dtInp = document.getElementById('nquNextDate');
            if (!dtInp) return;
            if (dtInp._flatpickr) {
                if (d) dtInp._flatpickr.setDate(d, true);
                else dtInp._flatpickr.clear();
            } else {
                dtInp.value = d;
            }
        });
    });

    $('#notifQuickUpdateForm').on('submit', function(e) {
        e.preventDefault();
        var taskId  = document.getElementById('nquTaskId').value;
        var saveBtn = document.getElementById('nquSaveBtn');
        var errBox  = document.getElementById('nquErrorBox');
        if (errBox) errBox.classList.add('d-none');
        if (saveBtn) { saveBtn.disabled = true; saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Saving...'; }

        $.ajax({
            url: '<?= site_url('calendar/progress') ?>/' + taskId,
            method: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            success: function(res) {
                if (res && res.success) {
                    location.reload();
                } else {
                    if (errBox) { errBox.textContent = (res && res.message) ? res.message : 'Could not save update.'; errBox.classList.remove('d-none'); }
                    if (saveBtn) { saveBtn.disabled = false; saveBtn.innerHTML = '<i class="fas fa-save me-1"></i> Save Update'; }
                }
            },
            error: function() {
                if (errBox) { errBox.textContent = 'Network or server error. Please try again.'; errBox.classList.remove('d-none'); }
                if (saveBtn) { saveBtn.disabled = false; saveBtn.innerHTML = '<i class="fas fa-save me-1"></i> Save Update'; }
            }
        });
    });

    // ---- Quick Mark Done for Tasks ----
    $(document).on('click', '.notif-quick-done-btn', function() {
        completeId = $(this).data('id');
        $('#notifCompleteTaskName').text($(this).data('title') || 'this task');
        $('#notifCompleteNote').val('');
        $('#notifCompleteModal').modal('show');
    });

    $('#notifConfirmDoneBtn').on('click', function() {
        if (!completeId) return;
        var payload = { status: 'completed', complete_note: $('#notifCompleteNote').val().trim() };
        payload[csrfName] = csrfHash;
        $.post('<?= site_url('calendar/update') ?>/' + completeId, payload, function(res) {
            if (res && res.success) location.reload();
        });
    });
});
</script>
<?= $this->endSection() ?>
