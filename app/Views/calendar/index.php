<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?>Calendar & Tasks<?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-3 align-items-center">
    <div class="col-sm-8">
        <h1 class="m-0"><i class="fas fa-calendar-check text-primary me-2"></i>Calendar &amp; Tasks</h1>
        <div class="text-muted small">Click any card to filter, or use <strong>Update</strong> / <strong>Done</strong> on any task to update it right here</div>
    </div>
    <div class="col-sm-4 text-end d-flex gap-2 justify-content-sm-end mt-2 mt-sm-0">
        <a href="<?= site_url('calendar/notifications') ?>" class="btn btn-outline-warning btn-sm text-dark">
            <i class="fas fa-bell me-1"></i> Notifications
        </a>
        <?php if (can('calendar.create')): ?>
        <button type="button" class="btn btn-primary btn-sm" id="openQuickAddBtn">
            <i class="fas fa-plus me-1"></i> New Task
        </button>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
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

<?php
$todayIst   = $today ?? date('Y-m-d');
$tomorrowIst = date('Y-m-d', strtotime($todayIst . ' +1 day'));
$plus3Ist    = date('Y-m-d', strtotime($todayIst . ' +3 days'));
$plus7Ist    = date('Y-m-d', strtotime($todayIst . ' +7 days'));

$cntOverdue = 0; $cntToday = 0; $cntUnassigned = 0; $cntActive = 0; $cntCompleted = 0;
foreach ($reminders as $rem) {
    $rst = (string) ($rem['status'] ?? 'new');
    $rdt = (string) ($rem['reminder_date'] ?? '');
    $isOpen = in_array($rst, ['new', 'yet_to_assign', 'in_progress', 'rescheduled'], true);
    if ($isOpen) {
        $cntActive++;
        if ($rdt !== '' && $rdt < $todayIst) {
            $cntOverdue++;
        } elseif ($rdt === $todayIst) {
            $cntToday++;
        }
        if (empty($rem['assigned_to']) || in_array($rst, ['new', 'yet_to_assign'], true)) {
            $cntUnassigned++;
        }
    }
    if ($rst === 'completed') {
        $cntCompleted++;
    }
}
$canEdit   = can('calendar.edit');
$canCreate = can('calendar.create');
$canDelete = can('calendar.delete');
?>

<!-- Clickable Summary KPI Cards -->
<div class="row g-2 g-md-3 mb-3">
    <div class="col-6 col-md-4 col-xl">
        <div class="bt-stat bt-g-red cal-kpi-card" role="button" data-kpi-filter="overdue" title="Click to show overdue tasks">
            <i class="fas fa-exclamation-circle bt-stat-icon"></i>
            <div class="bt-stat-num"><?= $cntOverdue ?></div>
            <div class="bt-stat-label" style="font-size:.74rem;">Overdue</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl">
        <div class="bt-stat bt-g-blue cal-kpi-card" role="button" data-kpi-filter="today" title="Click to show today's tasks">
            <i class="fas fa-calendar-day bt-stat-icon"></i>
            <div class="bt-stat-num"><?= $cntToday ?></div>
            <div class="bt-stat-label" style="font-size:.74rem;">Due Today</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl">
        <div class="bt-stat bt-g-amber cal-kpi-card" role="button" data-kpi-filter="unassigned" title="Click to show unassigned tasks">
            <i class="fas fa-user-clock bt-stat-icon"></i>
            <div class="bt-stat-num"><?= $cntUnassigned ?></div>
            <div class="bt-stat-label" style="font-size:.74rem;">Unassigned</div>
        </div>
    </div>
    <div class="col-6 col-md-6 col-xl">
        <div class="bt-stat bt-g-purple cal-kpi-card cal-kpi-active" role="button" data-kpi-filter="active" title="Click to show all open tasks">
            <i class="fas fa-tasks bt-stat-icon"></i>
            <div class="bt-stat-num"><?= $cntActive ?></div>
            <div class="bt-stat-label" style="font-size:.74rem;">All Open Tasks</div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl">
        <div class="bt-stat bt-g-green cal-kpi-card" role="button" data-kpi-filter="completed" title="Click to show completed tasks">
            <i class="fas fa-check-circle bt-stat-icon"></i>
            <div class="bt-stat-num"><?= $cntCompleted ?></div>
            <div class="bt-stat-label" style="font-size:.74rem;">Completed</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Left Column: Task List -->
    <div class="col-12 col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h3 class="card-title mb-0 d-flex align-items-center gap-2">
                    <i class="fas fa-list-check"></i> Tasks
                    <span class="badge bg-white text-primary rounded-pill" id="visibleTaskCount"><?= $cntActive ?></span>
                </h3>
                <div class="d-flex align-items-center flex-wrap gap-1">
                    <select id="taskStatusFilter" class="form-select form-select-sm no-select2" style="width:auto;">
                        <option value="active" selected>All Open</option>
                        <option value="due">Overdue &amp; Today</option>
                        <option value="overdue">Overdue Only</option>
                        <option value="today">Today Only</option>
                        <option value="unassigned">Unassigned</option>
                        <option value="in_progress">In Progress</option>
                        <option value="rescheduled">Rescheduled</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                        <option value="all">Everything</option>
                    </select>
                    <?php if ($canCreate): ?>
                    <button type="button" class="btn btn-light btn-sm fw-semibold text-primary" id="openQuickAddBtn2">
                        <i class="fas fa-plus me-1"></i> Add
                    </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Filter Tabs + Search -->
            <div class="px-3 py-2 bg-light border-bottom">
                <div class="d-flex flex-wrap gap-1 mb-2" id="quickFilterPills">
                    <button type="button" class="btn btn-xs cal-pill-btn" data-pill="due">
                        Overdue &amp; Today <span class="badge bg-danger ms-1"><?= $cntOverdue + $cntToday ?></span>
                    </button>
                    <button type="button" class="btn btn-xs cal-pill-btn active" data-pill="active">
                        All Open <span class="badge bg-primary ms-1"><?= $cntActive ?></span>
                    </button>
                    <button type="button" class="btn btn-xs cal-pill-btn" data-pill="unassigned">
                        Unassigned <span class="badge bg-warning text-dark ms-1"><?= $cntUnassigned ?></span>
                    </button>
                    <button type="button" class="btn btn-xs cal-pill-btn" data-pill="completed">
                        Completed
                    </button>
                    <button type="button" class="btn btn-xs cal-pill-btn" data-pill="all">
                        All
                    </button>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="input-group input-group-sm" style="flex: 1 1 200px;">
                        <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" id="taskNameSearch" class="form-control" placeholder="Search task, description, or employee...">
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="toggleDateFilterBtn" title="Filter by date range">
                        <i class="far fa-calendar-alt"></i>
                    </button>
                    <button type="button" id="taskDateClear" class="btn btn-sm btn-outline-danger d-none" title="Clear filters">
                        <i class="fas fa-times"></i> Clear
                    </button>
                </div>
                <div class="row g-2 mt-2 d-none" id="dateFilterWrap">
                    <div class="col-6">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white small text-muted">From</span>
                            <input type="date" id="taskDateFrom" class="form-control">
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white small text-muted">To</span>
                            <input type="date" id="taskDateTo" class="form-control">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-body p-0">
                <ul class="list-group list-group-flush" id="pendingTasksList" style="max-height: 620px; overflow-y: auto;">
                    <?php if (empty($reminders)): ?>
                        <li class="list-group-item text-muted text-center py-5">
                            <i class="far fa-calendar-check fa-2x mb-2 opacity-50 d-block"></i>
                            No tasks yet. Click <strong>New Task</strong> to create your first task.
                        </li>
                    <?php else: ?>
                        <?php foreach ($reminders as $reminder): ?>
                            <?php
                                $st = (string) ($reminder['status'] ?? 'new');
                                $rdt = (string) ($reminder['reminder_date'] ?? '');
                                $stBadge = match ($st) {
                                    'completed'   => 'success',
                                    'cancelled'   => 'danger',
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
                                    'completed'     => 'Completed',
                                    'cancelled'     => 'Cancelled',
                                    default         => ucfirst(str_replace('_', ' ', $st)),
                                };
                                $isActive     = in_array($st, ['new', 'yet_to_assign', 'in_progress', 'rescheduled'], true);
                                $isOverdue    = $isActive && $rdt !== '' && $rdt < $todayIst;
                                $isToday      = $isActive && $rdt === $todayIst;
                                $isUnassigned = $isActive && (empty($reminder['assigned_to']) || in_array($st, ['new', 'yet_to_assign'], true));

                                // Friendly relative date tag
                                $dueTagHtml = '';
                                if ($isOverdue) {
                                    $diffDays = max(1, (int) round((strtotime($todayIst) - strtotime($rdt)) / 86400));
                                    $dueTagHtml = '<span class="badge bg-danger ms-1">Overdue ' . $diffDays . 'd</span>';
                                } elseif ($isToday) {
                                    $dueTagHtml = '<span class="badge bg-primary ms-1">Today</span>';
                                } elseif ($isActive && $rdt === $tomorrowIst) {
                                    $dueTagHtml = '<span class="badge bg-info text-dark ms-1">Tomorrow</span>';
                                }

                                $descShort = trim((string) ($reminder['description'] ?? ''));
                                $searchHay = strtolower($reminder['title'] . ' ' . ($reminder['assigned_name'] ?? '') . ' ' . $descShort);
                            ?>
                            <li class="list-group-item cal-task-item prio-<?= esc($reminder['priority']) ?> <?= $isOverdue ? 'cal-task-overdue' : ($isToday ? 'cal-task-today' : '') ?> <?= !$isActive ? 'd-none' : '' ?>"
                                data-id="<?= (int) $reminder['id'] ?>"
                                data-status="<?= esc($st) ?>"
                                data-date="<?= esc($rdt) ?>"
                                data-overdue="<?= $isOverdue ? '1' : '0' ?>"
                                data-today="<?= $isToday ? '1' : '0' ?>"
                                data-unassigned="<?= $isUnassigned ? '1' : '0' ?>"
                                data-search="<?= esc($searchHay) ?>">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div style="min-width: 0; flex: 1;">
                                        <div class="d-flex align-items-center gap-1 flex-wrap mb-1">
                                            <a href="<?= site_url('calendar/view/' . $reminder['id']) ?>" class="fw-bold text-decoration-none text-dark cal-task-title">
                                                <?= esc($reminder['title']) ?>
                                            </a>
                                            <?= $dueTagHtml ?>
                                        </div>

                                        <?php if ($descShort !== ''): ?>
                                            <div class="small text-secondary mb-1 cal-desc-clamp"><?= esc($descShort) ?></div>
                                        <?php endif; ?>

                                        <div class="d-flex flex-wrap align-items-center gap-2 small">
                                            <span class="<?= $isOverdue ? 'text-danger fw-semibold' : ($isToday ? 'text-primary fw-semibold' : 'text-muted') ?>">
                                                <i class="far fa-calendar-alt me-1"></i><?= date('d M Y', strtotime($rdt)) ?>
                                                <?= !empty($reminder['reminder_time']) ? ' &middot; ' . esc(date('h:i A', strtotime($reminder['reminder_time']))) : '' ?>
                                            </span>
                                            <?php if (!empty($reminder['assigned_name'])): ?>
                                                <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle fw-normal">
                                                    <i class="fas fa-user-check me-1"></i><?= esc($reminder['assigned_name']) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-warning-subtle text-dark border border-warning-subtle fw-normal">
                                                    <i class="fas fa-user-plus me-1"></i>Unassigned
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="d-flex flex-column align-items-end gap-1 flex-shrink-0">
                                        <span class="badge bg-<?= $stBadge ?>"><?= esc($stLabel) ?></span>
                                        <span class="badge bg-<?= $reminder['priority'] === 'high' ? 'danger' : ($reminder['priority'] === 'medium' ? 'warning text-dark' : 'light text-dark border') ?>" style="font-size:.68rem;">
                                            <?= ucfirst($reminder['priority']) ?>
                                        </span>
                                    </div>
                                </div>

                                <!-- Direct 1-click Action Bar -->
                                <div class="d-flex flex-wrap align-items-center gap-1 mt-2 pt-2 border-top">
                                    <?php if ($canEdit): ?>
                                        <button type="button" class="btn btn-sm btn-primary py-0 px-2 fw-semibold cal-quick-update-btn" data-id="<?= (int) $reminder['id'] ?>" title="Update status, assignee, reschedule, or add note">
                                            <i class="fas fa-sliders-h me-1"></i> Update
                                        </button>
                                        <?php if ($st !== 'completed'): ?>
                                        <button type="button" class="btn btn-sm btn-success py-0 px-2 fw-semibold cal-quick-done-btn" data-id="<?= (int) $reminder['id'] ?>" data-title="<?= esc($reminder['title']) ?>" title="Mark Completed">
                                            <i class="fas fa-check me-1"></i> Done
                                        </button>
                                        <?php else: ?>
                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 fw-semibold cal-quick-reopen-btn" data-id="<?= (int) $reminder['id'] ?>" data-emp="<?= (int) ($reminder['assigned_to'] ?? 0) ?>" title="Reopen Task">
                                            <i class="fas fa-redo me-1"></i> Reopen
                                        </button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <a href="<?= site_url('calendar/view/' . $reminder['id']) ?>" class="btn btn-sm btn-outline-secondary py-0 px-2" title="View Details &amp; History">
                                        <i class="fas fa-history me-1"></i> History
                                    </a>
                                    <?php if ($canEdit): ?>
                                    <a href="<?= site_url('calendar/edit/' . $reminder['id']) ?>" class="btn btn-sm btn-outline-dark py-0 px-2 ms-auto" title="Edit title, description &amp; time">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                        <li class="list-group-item text-muted text-center py-5 d-none" id="noFilteredTasks">
                            <i class="far fa-check-circle fa-2x mb-2 opacity-50 d-block"></i>
                            No tasks match this filter.
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>

    <!-- Right Column: Interactive Calendar -->
    <div class="col-12 col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2" style="background: linear-gradient(135deg, #065f46 0%, #059669 100%) !important;">
                <h3 class="card-title mb-0"><i class="far fa-calendar-alt me-1"></i> Calendar Schedule</h3>
                <div class="d-flex flex-wrap gap-1 small">
                    <span class="badge bg-danger">High</span>
                    <span class="badge bg-warning text-dark">Medium</span>
                    <span class="badge bg-success border border-light">Low</span>
                    <span class="badge bg-secondary">Completed</span>
                </div>
            </div>
            <div class="card-body p-3">
                <div class="small text-muted mb-2">
                    <i class="fas fa-info-circle me-1 text-primary"></i>Click any <strong>task</strong> to quick-update it, or click any <strong>date</strong> to view or add tasks for that day.
                </div>
                <div id="calendar" style="min-height: 540px;"></div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Update Task Modal (No Page Reload Needed!) -->
<?php if ($canEdit): ?>
<div class="modal fade" id="calQuickUpdateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="calQuickUpdateForm" class="modal-content border-0 shadow-lg">
            <?= csrf_field() ?>
            <input type="hidden" id="quTaskId" value="">
            <div class="modal-header text-white py-2" style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);">
                <div style="min-width:0;">
                    <h5 class="modal-title fs-6 fw-bold text-truncate mb-0"><i class="fas fa-sliders-h me-2"></i><span id="quModalTitle">Update Task</span></h5>
                    <div class="small text-white-50" id="quModalSub"></div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="quErrorBox" class="alert alert-danger py-2 small d-none"></div>
                <div id="quDescBox" class="small text-secondary bg-light rounded p-2 mb-3 border d-none" style="white-space: pre-line;"></div>

                <div class="row g-3">
                    <div class="col-12 col-sm-6">
                        <label for="quEmployee" class="form-label small fw-semibold mb-1">Assign Employee</label>
                        <select name="assigned_to" id="quEmployee" class="form-select form-select-sm no-select2">
                            <option value="">-- Unassigned --</option>
                            <?php foreach ($employees ?? [] as $emp): ?>
                                <option value="<?= (int) $emp['id'] ?>"><?= esc($emp['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 col-sm-6">
                        <label for="quStatus" class="form-label small fw-semibold mb-1">Status</label>
                        <select name="status" id="quStatus" class="form-select form-select-sm no-select2">
                            <option value="new">New</option>
                            <option value="yet_to_assign">Yet to Assign</option>
                            <option value="in_progress">In Progress</option>
                            <option value="rescheduled">Rescheduled</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>

                    <div class="col-12 col-sm-6">
                        <label for="quPriority" class="form-label small fw-semibold mb-1">Priority</label>
                        <select name="priority" id="quPriority" class="form-select form-select-sm no-select2">
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                        </select>
                    </div>

                    <div class="col-12 col-sm-6">
                        <label for="quNextDate" class="form-label small fw-semibold mb-1">Reschedule Date <span class="text-muted fw-normal">(Optional)</span></label>
                        <input type="date" name="next_date" id="quNextDate" class="form-control form-control-sm" min="<?= esc($todayIst) ?>">
                        <input type="hidden" name="update_reminder_date" value="1">
                    </div>

                    <div class="col-12 mt-1">
                        <div class="d-flex flex-wrap align-items-center gap-1">
                            <span class="small text-muted me-1">Quick move:</span>
                            <button type="button" class="btn btn-xs btn-outline-secondary qu-date-chip" data-date="<?= esc($todayIst) ?>">Today</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary qu-date-chip" data-date="<?= esc($tomorrowIst) ?>">Tomorrow</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary qu-date-chip" data-date="<?= esc($plus3Ist) ?>">+3 Days</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary qu-date-chip" data-date="<?= esc($plus7Ist) ?>">+1 Week</button>
                            <button type="button" class="btn btn-xs btn-outline-danger qu-date-chip" data-date="">Clear</button>
                        </div>
                    </div>

                    <div class="col-12">
                        <label for="quNote" class="form-label small fw-semibold mb-1">Progress Note / Remarks <span class="text-muted fw-normal">(Optional)</span></label>
                        <textarea name="progress_note" id="quNote" class="form-control form-control-sm" rows="2" placeholder="What was done or what's next?"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2 justify-content-between flex-wrap gap-2">
                <div class="d-flex gap-1">
                    <a href="#" id="quHistoryLink" class="btn btn-sm btn-outline-secondary" title="Full View &amp; History">
                        <i class="fas fa-history me-1"></i> History
                    </a>
                    <a href="#" id="quFullEditLink" class="btn btn-sm btn-outline-dark" title="Edit Title/Description">
                        <i class="fas fa-edit me-1"></i> Full Edit
                    </a>
                    <?php if ($canDelete): ?>
                    <button type="button" id="quDeleteBtn" class="btn btn-sm btn-outline-danger" title="Delete Task">
                        <i class="fas fa-trash"></i>
                    </button>
                    <?php endif; ?>
                </div>
                <div class="d-flex gap-1">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-semibold" id="quSaveBtn">
                        <i class="fas fa-save me-1"></i> Save Update
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Quick Add Task Modal -->
<?php if ($canCreate): ?>
<div class="modal fade" id="calQuickAddModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="calQuickAddForm" class="modal-content border-0 shadow-lg">
            <?= csrf_field() ?>
            <div class="modal-header bg-primary text-white py-2">
                <h5 class="modal-title fs-6 fw-bold mb-0"><i class="fas fa-plus-circle me-2"></i>Add New Task</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="qaErrorBox" class="alert alert-danger py-2 small d-none"></div>
                <div class="row g-3">
                    <div class="col-12">
                        <label for="qaTitle" class="form-label small fw-semibold mb-1">Task Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="qaTitle" class="form-control form-control-sm" maxlength="100" required placeholder="e.g. Follow up with customer, Prepare GST report...">
                    </div>
                    <div class="col-6">
                        <label for="qaDate" class="form-label small fw-semibold mb-1">Date <span class="text-danger">*</span></label>
                        <input type="date" name="reminder_date" id="qaDate" class="form-control form-control-sm" required value="<?= esc($todayIst) ?>">
                    </div>
                    <div class="col-6">
                        <label for="qaTime" class="form-label small fw-semibold mb-1">Time <span class="text-muted fw-normal">(Optional)</span></label>
                        <input type="time" name="reminder_time" id="qaTime" class="form-control form-control-sm">
                    </div>
                    <div class="col-6">
                        <label for="qaEmployee" class="form-label small fw-semibold mb-1">Assign Employee</label>
                        <select name="assigned_to" id="qaEmployee" class="form-select form-select-sm no-select2">
                            <option value="">-- Unassigned --</option>
                            <?php foreach ($employees ?? [] as $emp): ?>
                                <option value="<?= (int) $emp['id'] ?>"><?= esc($emp['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label for="qaPriority" class="form-label small fw-semibold mb-1">Priority</label>
                        <select name="priority" id="qaPriority" class="form-select form-select-sm no-select2">
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium</option>
                            <option value="high">High</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label for="qaDesc" class="form-label small fw-semibold mb-1">Notes / Description <span class="text-muted fw-normal">(Optional)</span></label>
                        <textarea name="description" id="qaDesc" class="form-control form-control-sm" rows="2" placeholder="Optional details..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary fw-semibold" id="qaSaveBtn">
                    <i class="fas fa-check me-1"></i> Create Task
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Styled Complete Task Confirmation Modal -->
<div class="modal fade" id="calCompleteConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white py-2">
                <h5 class="modal-title fs-6 fw-bold"><i class="fas fa-check-circle me-2"></i>Mark Task Completed</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Mark <strong id="calCompleteTaskName"></strong> as completed?</p>
                <div class="mb-0">
                    <label for="calCompleteNote" class="form-label small fw-semibold mb-1">Completion Remarks (Optional)</label>
                    <textarea id="calCompleteNote" class="form-control form-control-sm" rows="2" placeholder="Optional note for history..."></textarea>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Not Yet</button>
                <button type="button" class="btn btn-sm btn-success fw-semibold" id="confirmCompleteTaskBtn">
                    <i class="fas fa-check me-1"></i> Yes, Mark Completed
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Tasks on Clicked Date Modal -->
<div class="modal fade" id="calDateTasksModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg overflow-hidden">
            <div class="modal-header text-white py-3 border-0" style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);">
                <div class="d-flex align-items-center gap-2">
                    <span class="rounded-circle bg-white bg-opacity-25 d-inline-flex align-items-center justify-content-center" style="width:34px;height:34px;">
                        <i class="far fa-calendar-alt"></i>
                    </span>
                    <div>
                        <h5 class="modal-title fs-6 fw-bold mb-0">Tasks on <span id="calDateModalTitle"></span></h5>
                        <div class="small text-white-50" id="calDateModalSubtitle"></div>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3" id="calDateModalBody" style="max-height: 62vh; overflow-y: auto; background: #f8fafc;"></div>
            <div class="modal-footer py-2 bg-white border-top justify-content-between">
                <?php if ($canCreate): ?>
                <button type="button" id="calDateAddTaskBtn" class="btn btn-sm btn-primary fw-semibold">
                    <i class="fas fa-plus me-1"></i> Add Task on This Date
                </button>
                <?php else: ?>
                <span></span>
                <?php endif; ?>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<link href='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/main.min.css' rel='stylesheet' />
<script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js'></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('calendar');
    var currentEventId = null;
    var clickedDateIso = '<?= esc($todayIst) ?>';
    var csrfName = '<?= csrf_token() ?>';
    var csrfHash = '<?= csrf_hash() ?>';

    var allTasksData = <?= json_encode(array_map(static function ($r) {
        return [
            'id'            => (int) $r['id'],
            'title'         => (string) $r['title'],
            'description'   => (string) ($r['description'] ?? ''),
            'reminder_date' => (string) $r['reminder_date'],
            'reminder_time' => !empty($r['reminder_time']) ? substr((string) $r['reminder_time'], 0, 5) : '',
            'priority'      => (string) ($r['priority'] ?? 'medium'),
            'status'        => (string) ($r['status'] ?? 'new'),
            'assigned_to'   => (int) ($r['assigned_to'] ?? 0),
            'assigned_name' => (string) ($r['assigned_name'] ?? ''),
        ];
    }, $reminders), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

    var tasksById = {};
    allTasksData.forEach(function(t) { tasksById[t.id] = t; });

    function escHtml(s) {
        return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    // ---- Filtering Logic ----
    var statusFilter  = document.getElementById('taskStatusFilter');
    var nameSearch    = document.getElementById('taskNameSearch');
    var dateFromInput = document.getElementById('taskDateFrom');
    var dateToInput   = document.getElementById('taskDateTo');
    var dateClearBtn  = document.getElementById('taskDateClear');
    var dateFilterWrap = document.getElementById('dateFilterWrap');
    var toggleDateBtn = document.getElementById('toggleDateFilterBtn');

    if (toggleDateBtn && dateFilterWrap) {
        toggleDateBtn.addEventListener('click', function() {
            dateFilterWrap.classList.toggle('d-none');
        });
    }

    function syncFilterHighlights(val) {
        document.querySelectorAll('.cal-pill-btn').forEach(function(btn) {
            btn.classList.toggle('active', btn.getAttribute('data-pill') === val);
        });
        document.querySelectorAll('.cal-kpi-card').forEach(function(card) {
            card.classList.toggle('cal-kpi-active', card.getAttribute('data-kpi-filter') === val);
        });
    }

    function filterTaskList() {
        var val      = statusFilter ? statusFilter.value : 'active';
        var query    = nameSearch ? nameSearch.value.trim().toLowerCase() : '';
        var fromDate = dateFromInput ? dateFromInput.value.trim() : '';
        var toDate   = dateToInput ? dateToInput.value.trim() : '';
        if (dateClearBtn) dateClearBtn.classList.toggle('d-none', !query && !fromDate && !toDate);
        syncFilterHighlights(val);

        var visible = 0;
        document.querySelectorAll('.cal-task-item').forEach(function(item) {
            var st         = item.getAttribute('data-status');
            var dt         = item.getAttribute('data-date') || '';
            var isOverdue  = item.getAttribute('data-overdue') === '1';
            var isToday    = item.getAttribute('data-today') === '1';
            var isUnass    = item.getAttribute('data-unassigned') === '1';
            var hay        = item.getAttribute('data-search') || '';
            var isOpen     = (st === 'new' || st === 'yet_to_assign' || st === 'in_progress' || st === 'rescheduled');

            var matchStatus = false;
            if (val === 'all') matchStatus = true;
            else if (val === 'active') matchStatus = isOpen;
            else if (val === 'due') matchStatus = isOverdue || isToday;
            else if (val === 'overdue') matchStatus = isOverdue;
            else if (val === 'today') matchStatus = isToday;
            else if (val === 'unassigned') matchStatus = isUnass;
            else matchStatus = (st === val);

            var matchName = !query || hay.indexOf(query) !== -1;
            var matchFrom = !fromDate || (dt && dt >= fromDate);
            var matchTo   = !toDate || (dt && dt <= toDate);
            var show      = matchStatus && matchName && matchFrom && matchTo;

            item.classList.toggle('d-none', !show);
            if (show) {
                visible++;
                item.classList.toggle('cal-row-alt', visible % 2 === 0);
            } else {
                item.classList.remove('cal-row-alt');
            }
        });
        var emptyEl = document.getElementById('noFilteredTasks');
        if (emptyEl) emptyEl.classList.toggle('d-none', visible > 0);
        var countEl = document.getElementById('visibleTaskCount');
        if (countEl) countEl.textContent = String(visible);
    }

    document.querySelectorAll('.cal-kpi-card').forEach(function(card) {
        card.addEventListener('click', function() {
            var f = card.getAttribute('data-kpi-filter');
            if (statusFilter && f) {
                statusFilter.value = f;
                filterTaskList();
            }
        });
    });

    document.querySelectorAll('.cal-pill-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var f = btn.getAttribute('data-pill');
            if (statusFilter && f) {
                statusFilter.value = f;
                filterTaskList();
            }
        });
    });

    if (statusFilter) statusFilter.addEventListener('change', filterTaskList);
    if (nameSearch) nameSearch.addEventListener('input', filterTaskList);
    [dateFromInput, dateToInput].forEach(function(el) {
        if (!el) return;
        el.addEventListener('change', filterTaskList);
        el.addEventListener('input', filterTaskList);
    });
    if (dateClearBtn) {
        dateClearBtn.addEventListener('click', function() {
            if (nameSearch) nameSearch.value = '';
            [dateFromInput, dateToInput].forEach(function(el) {
                if (!el) return;
                if (el._flatpickr) el._flatpickr.clear();
                else el.value = '';
            });
            filterTaskList();
        });
    }
    filterTaskList();

    // ---- Quick Update Modal ----
    function openQuickUpdate(taskId) {
        var t = tasksById[Number(taskId)];
        if (!t) return;
        currentEventId = t.id;

        var errBox = document.getElementById('quErrorBox');
        if (errBox) { errBox.classList.add('d-none'); errBox.textContent = ''; }

        document.getElementById('quTaskId').value = t.id;
        document.getElementById('quModalTitle').textContent = t.title;
        var dtObj = new Date(t.reminder_date + 'T00:00:00');
        var niceDate = dtObj.toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' });
        document.getElementById('quModalSub').textContent = 'Scheduled: ' + niceDate + (t.reminder_time ? ' · ' + t.reminder_time : '');

        var descBox = document.getElementById('quDescBox');
        if (descBox) {
            if (t.description) {
                descBox.textContent = t.description;
                descBox.classList.remove('d-none');
            } else {
                descBox.classList.add('d-none');
            }
        }

        var empSel = document.getElementById('quEmployee');
        var stSel  = document.getElementById('quStatus');
        var prSel  = document.getElementById('quPriority');
        var dtInp  = document.getElementById('quNextDate');
        var ntInp  = document.getElementById('quNote');

        if (empSel) empSel.value = t.assigned_to > 0 ? String(t.assigned_to) : '';
        if (stSel)  stSel.value  = t.status || 'new';
        if (prSel)  prSel.value  = t.priority || 'medium';
        if (dtInp)  {
            if (dtInp._flatpickr) dtInp._flatpickr.clear();
            else dtInp.value = '';
        }
        if (ntInp)  ntInp.value  = '';

        document.getElementById('quHistoryLink').href = '<?= site_url('calendar/view') ?>/' + t.id;
        document.getElementById('quFullEditLink').href = '<?= site_url('calendar/edit') ?>/' + t.id;

        $('#calDateTasksModal').modal('hide');
        $('#calQuickUpdateModal').modal('show');
    }

    // Auto-switch status when employee is chosen in Quick Update modal
    var quEmpSel = document.getElementById('quEmployee');
    var quStSel  = document.getElementById('quStatus');
    if (quEmpSel && quStSel) {
        quEmpSel.addEventListener('change', function() {
            if (quStSel.value !== 'completed' && quStSel.value !== 'cancelled' && quStSel.value !== 'rescheduled') {
                quStSel.value = quEmpSel.value ? 'in_progress' : 'yet_to_assign';
            }
        });
    }

    // Quick reschedule date chips
    document.querySelectorAll('.qu-date-chip').forEach(function(chip) {
        chip.addEventListener('click', function() {
            var d = chip.getAttribute('data-date') || '';
            var dtInp = document.getElementById('quNextDate');
            if (!dtInp) return;
            if (dtInp._flatpickr) {
                if (d) dtInp._flatpickr.setDate(d, true);
                else dtInp._flatpickr.clear();
            } else {
                dtInp.value = d;
            }
        });
    });

    // Submit Quick Update via AJAX
    $('#calQuickUpdateForm').on('submit', function(e) {
        e.preventDefault();
        var taskId = document.getElementById('quTaskId').value;
        var saveBtn = document.getElementById('quSaveBtn');
        var errBox  = document.getElementById('quErrorBox');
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
                    if (errBox) {
                        errBox.textContent = (res && res.message) ? res.message : 'Could not save update.';
                        errBox.classList.remove('d-none');
                    }
                    if (saveBtn) { saveBtn.disabled = false; saveBtn.innerHTML = '<i class="fas fa-save me-1"></i> Save Update'; }
                }
            },
            error: function() {
                if (errBox) {
                    errBox.textContent = 'Network or server error. Please try again.';
                    errBox.classList.remove('d-none');
                }
                if (saveBtn) { saveBtn.disabled = false; saveBtn.innerHTML = '<i class="fas fa-save me-1"></i> Save Update'; }
            }
        });
    });

    $('#quDeleteBtn').on('click', function() {
        var taskId = document.getElementById('quTaskId').value;
        if (!taskId) return;
        if (!confirm('Are you sure you want to delete this task?')) return;
        var payload = {};
        payload[csrfName] = csrfHash;
        $.post('<?= site_url('calendar/delete') ?>/' + taskId, payload, function(res) {
            if (res && res.success) location.reload();
        });
    });

    // ---- Quick Add Task Modal ----
    function openQuickAdd(dateIso) {
        var errBox = document.getElementById('qaErrorBox');
        if (errBox) { errBox.classList.add('d-none'); errBox.textContent = ''; }
        var form = document.getElementById('calQuickAddForm');
        if (form) form.reset();
        var dtInp = document.getElementById('qaDate');
        var useDate = dateIso || '<?= esc($todayIst) ?>';
        if (dtInp) {
            if (dtInp._flatpickr) dtInp._flatpickr.setDate(useDate, true);
            else dtInp.value = useDate;
        }
        $('#calDateTasksModal').modal('hide');
        $('#calQuickAddModal').modal('show');
        setTimeout(function() {
            var titleInp = document.getElementById('qaTitle');
            if (titleInp) titleInp.focus();
        }, 200);
    }

    $('#openQuickAddBtn, #openQuickAddBtn2').on('click', function() { openQuickAdd('<?= esc($todayIst) ?>'); });
    $('#calDateAddTaskBtn').on('click', function() { openQuickAdd(clickedDateIso); });

    $('#calQuickAddForm').on('submit', function(e) {
        e.preventDefault();
        var saveBtn = document.getElementById('qaSaveBtn');
        var errBox  = document.getElementById('qaErrorBox');
        if (errBox) errBox.classList.add('d-none');
        if (saveBtn) { saveBtn.disabled = true; saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Creating...'; }

        $.ajax({
            url: '<?= site_url('calendar/store') ?>',
            method: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            success: function(res) {
                if (res && res.success) {
                    location.reload();
                } else {
                    var msg = (res && res.message) ? res.message : 'Failed to create task.';
                    if (res && res.errors) {
                        msg = Object.values(res.errors).join(' ');
                    }
                    if (errBox) { errBox.textContent = msg; errBox.classList.remove('d-none'); }
                    if (saveBtn) { saveBtn.disabled = false; saveBtn.innerHTML = '<i class="fas fa-check me-1"></i> Create Task'; }
                }
            },
            error: function() {
                if (errBox) { errBox.textContent = 'Network or server error. Please try again.'; errBox.classList.remove('d-none'); }
                if (saveBtn) { saveBtn.disabled = false; saveBtn.innerHTML = '<i class="fas fa-check me-1"></i> Create Task'; }
            }
        });
    });

    // ---- List Button Handlers (Delegated so Date Modal buttons work too) ----
    $(document).on('click', '.cal-quick-update-btn', function() {
        openQuickUpdate($(this).data('id'));
    });

    $(document).on('click', '.cal-quick-done-btn', function() {
        currentEventId = $(this).data('id');
        $('#calCompleteTaskName').text($(this).data('title') || 'this task');
        $('#calCompleteNote').val('');
        $('#calDateTasksModal').modal('hide');
        $('#calCompleteConfirmModal').modal('show');
    });

    $('#confirmCompleteTaskBtn').on('click', function() {
        var payload = { status: 'completed', complete_note: $('#calCompleteNote').val().trim() };
        payload[csrfName] = csrfHash;
        $.post('<?= site_url('calendar/update') ?>/' + currentEventId, payload, function(res) {
            if (res && res.success) location.reload();
        });
    });

    $(document).on('click', '.cal-quick-reopen-btn', function() {
        var id  = $(this).data('id');
        var emp = Number($(this).data('emp') || 0);
        var payload = { status: emp > 0 ? 'in_progress' : 'yet_to_assign' };
        payload[csrfName] = csrfHash;
        $.post('<?= site_url('calendar/update') ?>/' + id, payload, function(res) {
            if (res && res.success) location.reload();
        });
    });

    // ---- FullCalendar ----
    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        height: 'auto',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,listMonth'
        },
        themeSystem: 'bootstrap5',
        events: '<?= base_url('calendar/fetch') ?>',
        dateClick: function(info) {
            var dateIso = info.dateStr ? info.dateStr.substring(0, 10) : '';
            if (!dateIso) return;
            clickedDateIso = dateIso;

            var dtObj = new Date(dateIso + 'T00:00:00');
            var niceDate = dtObj.toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' });
            $('#calDateModalTitle').text(niceDate);

            var matches = allTasksData.filter(function(t) { return t.reminder_date === dateIso; });
            var stMap = {
                new:           ['bg-info text-dark', 'New'],
                yet_to_assign: ['bg-secondary', 'Yet to Assign'],
                in_progress:   ['bg-primary', 'In Progress'],
                rescheduled:   ['bg-warning text-dark', 'Rescheduled'],
                completed:     ['bg-success', 'Completed'],
                cancelled:     ['bg-danger', 'Cancelled']
            };
            var prMap = {
                high:   ['bg-danger', 'High'],
                medium: ['bg-warning text-dark', 'Medium'],
                low:    ['bg-info text-dark', 'Low']
            };

            var bodyHtml = '';
            $('#calDateModalSubtitle').text(matches.length + ' task' + (matches.length === 1 ? '' : 's') + ' scheduled');
            if (!matches.length) {
                bodyHtml = '<div class="text-center text-muted py-5">'
                    + '<i class="far fa-calendar-times fa-2x mb-2 opacity-50"></i>'
                    + '<div class="fw-semibold">No tasks scheduled</div>'
                    + '<div class="small">Click <strong>Add Task on This Date</strong> below to schedule one.</div>'
                    + '</div>';
            } else {
                var prioBorder = { high: '#dc3545', medium: '#f59e0b', low: '#0ea5e9' };
                matches.forEach(function(t, idx) {
                    var sm = stMap[t.status] || ['bg-secondary', t.status];
                    var pm = prMap[t.priority] || ['bg-info text-dark', t.priority];
                    var bColor = prioBorder[t.priority] || '#0ea5e9';
                    bodyHtml += '<div class="card border-0 shadow-sm mb-2" style="border-left: 4px solid ' + bColor + ' !important;">'
                        + '<div class="card-body p-3">'
                        + '<div class="d-flex justify-content-between align-items-start gap-2 mb-2">'
                        + '<div class="d-flex align-items-center gap-2" style="min-width:0;flex:1;">'
                        + '<span class="badge bg-light text-dark border">#' + (idx + 1) + '</span>'
                        + '<a href="<?= site_url('calendar/view') ?>/' + t.id + '" class="fw-bold text-dark text-decoration-none text-truncate">' + escHtml(t.title) + '</a>'
                        + '</div>'
                        + '<div class="d-flex flex-wrap gap-1 flex-shrink-0">'
                        + '<span class="badge rounded-pill ' + pm[0] + '">' + escHtml(pm[1]) + '</span>'
                        + '<span class="badge rounded-pill ' + sm[0] + '">' + escHtml(sm[1]) + '</span>'
                        + '</div>'
                        + '</div>'
                        + '<div class="d-flex flex-wrap gap-2 small mb-2">'
                        + (t.reminder_time ? '<span class="badge bg-light text-secondary border fw-normal"><i class="far fa-clock me-1"></i>' + escHtml(t.reminder_time) + '</span>' : '')
                        + (t.assigned_name ? '<span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle fw-normal"><i class="fas fa-user-check me-1"></i>' + escHtml(t.assigned_name) + '</span>' : '<span class="badge bg-warning-subtle text-dark border fw-normal">Unassigned</span>')
                        + '</div>'
                        + (t.description ? '<div class="small text-secondary bg-light rounded p-2 mb-2 border">' + escHtml(t.description) + '</div>' : '')
                        + '<div class="d-flex flex-wrap gap-2 pt-2 border-top">'
                        + '<?php if ($canEdit): ?><button type="button" class="btn btn-sm btn-primary py-1 px-2 cal-quick-update-btn" data-id="' + t.id + '"><i class="fas fa-sliders-h me-1"></i> Update</button><?php endif; ?>'
                        + '<?php if ($canEdit): ?>' + (t.status !== 'completed' ? '<button type="button" class="btn btn-sm btn-success py-1 px-2 cal-quick-done-btn" data-id="' + t.id + '" data-title="' + escHtml(t.title) + '"><i class="fas fa-check me-1"></i> Done</button>' : '') + '<?php endif; ?>'
                        + '<a href="<?= site_url('calendar/view') ?>/' + t.id + '" class="btn btn-sm btn-outline-secondary py-1 px-2"><i class="fas fa-history me-1"></i> History</a>'
                        + '</div>'
                        + '</div>'
                        + '</div>';
                });
            }
            $('#calDateModalBody').html(bodyHtml);
            $('#calDateTasksModal').modal('show');
        },
        eventClick: function(info) {
            <?php if ($canEdit): ?>
            openQuickUpdate(info.event.id);
            <?php else: ?>
            window.location.href = '<?= site_url('calendar/view') ?>/' + info.event.id;
            <?php endif; ?>
        }
    });
    calendar.render();
});
</script>
<style>
    .cal-kpi-card {
        cursor: pointer;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .cal-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.14);
    }
    .cal-kpi-card.cal-kpi-active {
        outline: 3px solid rgba(37, 99, 235, 0.55);
        outline-offset: 2px;
    }
    .cal-pill-btn {
        font-size: 0.74rem;
        padding: 0.22rem 0.6rem;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        font-weight: 600;
    }
    .cal-pill-btn:hover { background: #e2e8f0; color: #0f172a; }
    .cal-pill-btn.active { background: #1e40af; border-color: #1e40af; color: #ffffff; }
    .btn-xs { font-size: 0.72rem; padding: 0.16rem 0.5rem; }
    .cal-desc-clamp {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .cal-task-item {
        border-left: 4px solid #0dcaf0;
        padding: 12px 14px;
        background-color: #ffffff;
        transition: background-color 0.15s ease;
    }
    .cal-task-item.prio-high { border-left-color: #dc3545; }
    .cal-task-item.prio-medium { border-left-color: #f59e0b; }
    .cal-task-item.prio-low { border-left-color: #0ea5e9; }
    .cal-task-item.cal-row-alt { background-color: #f8fafc; }
    .cal-task-item.cal-task-today { background-color: #eff6ff; }
    .cal-task-item.cal-task-overdue { background-color: #fff5f5; }
    .cal-task-item.cal-task-overdue.cal-row-alt { background-color: #fee2e2; }
    .cal-task-item:hover { background-color: #e2e8f0; }
    #calendar .fc-toolbar-title { font-size: 1.1rem; font-weight: 700; color: #0f172a; }
    #calendar .fc-button-primary {
        background-color: #1e40af;
        border-color: #1e40af;
        font-size: 0.8rem;
        padding: 0.3rem 0.65rem;
    }
    #calendar .fc-button-primary:hover,
    #calendar .fc-button-primary.fc-button-active {
        background-color: #1e3a8a;
        border-color: #1e3a8a;
    }
    #calendar .fc-day-today { background-color: #eff6ff !important; }
    #calendar .fc-day-past { background-color: #f8fafc !important; }
    #calendar .fc-day-past .fc-daygrid-day-number { color: #94a3b8 !important; }
    #calendar .fc-daygrid-day { cursor: pointer; transition: background-color 0.12s ease; }
    #calendar .fc-daygrid-day:hover { background-color: #f1f5f9; }
    .fc-event { cursor: pointer; border: none; border-radius: 6px; font-weight: 600; font-size: 0.78rem; }
    .fc-daygrid-event { padding: 2px 6px; }
</style>
<?= $this->endSection() ?>
