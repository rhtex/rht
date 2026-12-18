<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?>Calendar & Tasks<?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-3 align-items-center">
    <div class="col-sm-8">
        <h1 class="m-0"><i class="fas fa-calendar-alt text-primary me-2"></i>Calendar &amp; Tasks</h1>
        <div class="text-muted small">Schedule tasks, assign employees, and track each task's history</div>
    </div>
    <div class="col-sm-4 text-end d-flex gap-2 justify-content-sm-end mt-2 mt-sm-0">
        <a href="<?= site_url('calendar/notifications') ?>" class="btn btn-outline-warning btn-sm text-dark">
            <i class="fas fa-bell me-1"></i> Notifications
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
$cntActive = 0; $cntUnassigned = 0; $cntInProg = 0; $cntCompleted = 0;
foreach ($reminders as $rem) {
    $rst = $rem['status'] ?? 'new';
    if (in_array($rst, ['new', 'yet_to_assign', 'in_progress', 'rescheduled'], true)) {
        $cntActive++;
    }
    if (in_array($rst, ['new', 'yet_to_assign'], true)) {
        $cntUnassigned++;
    }
    if (in_array($rst, ['in_progress', 'rescheduled'], true)) {
        $cntInProg++;
    }
    if ($rst === 'completed') {
        $cntCompleted++;
    }
}
?>

<!-- Summary KPI Strip -->
<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3">
        <div class="bt-stat bt-g-blue">
            <i class="fas fa-tasks bt-stat-icon"></i>
            <div class="bt-stat-num"><?= $cntActive ?></div>
            <div class="bt-stat-label" style="font-size:.72rem;">Active Tasks</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="bt-stat bt-g-amber">
            <i class="fas fa-user-clock bt-stat-icon"></i>
            <div class="bt-stat-num"><?= $cntUnassigned ?></div>
            <div class="bt-stat-label" style="font-size:.72rem;">New / Yet to Assign</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="bt-stat bt-g-purple">
            <i class="fas fa-spinner bt-stat-icon"></i>
            <div class="bt-stat-num"><?= $cntInProg ?></div>
            <div class="bt-stat-label" style="font-size:.72rem;">In Progress / Rescheduled</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="bt-stat bt-g-green">
            <i class="fas fa-check-circle bt-stat-icon"></i>
            <div class="bt-stat-num"><?= $cntCompleted ?></div>
            <div class="bt-stat-label" style="font-size:.72rem;">Completed</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h3 class="card-title mb-0 d-flex align-items-center gap-2">
                    <i class="fas fa-list-ul"></i> Tasks
                    <span class="badge bg-white text-primary rounded-pill" id="visibleTaskCount"><?= $cntActive ?></span>
                </h3>
                <div class="d-flex align-items-center flex-wrap gap-1">
                    <select id="taskStatusFilter" class="form-select form-select-sm no-select2" style="width:auto;">
                        <option value="active" selected>Active</option>
                        <option value="new">New</option>
                        <option value="yet_to_assign">Yet to Assign</option>
                        <option value="in_progress">In Progress</option>
                        <option value="rescheduled">Rescheduled</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                        <option value="all">All</option>
                    </select>
                    <?php if (can('calendar.create')): ?>
                    <a href="<?= site_url('calendar/create') ?>" class="btn btn-light btn-sm fw-semibold text-primary">
                        <i class="fas fa-plus me-1"></i> Add
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="px-2 py-2 bg-light border-bottom d-flex flex-wrap align-items-center gap-2">
                <div class="input-group input-group-sm" style="flex: 1 1 180px;">
                    <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                    <input type="text" id="taskNameSearch" class="form-control" placeholder="Search task or employee...">
                </div>
                <div class="d-flex align-items-center gap-1" style="flex: 1 1 120px;">
                    <span class="small text-muted">From</span>
                    <input type="date" id="taskDateFrom" class="form-control form-control-sm" placeholder="From date">
                </div>
                <div class="d-flex align-items-center gap-1" style="flex: 1 1 120px;">
                    <span class="small text-muted">To</span>
                    <input type="date" id="taskDateTo" class="form-control form-control-sm" placeholder="To date">
                </div>
                <button type="button" id="taskDateClear" class="btn btn-sm btn-outline-secondary d-none" title="Clear filters">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush" id="pendingTasksList" style="max-height: 600px; overflow-y: auto;">
                    <?php if (empty($reminders)): ?>
                        <li class="list-group-item text-muted text-center py-4">No tasks found.</li>
                    <?php else: ?>
                        <?php foreach ($reminders as $reminder): ?>
                            <?php
                                $st = $reminder['status'] ?? 'new';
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
                                $isActive  = in_array($st, ['new', 'yet_to_assign', 'in_progress', 'rescheduled'], true);
                                $isOverdue = $isActive && (string) ($reminder['reminder_date'] ?? '') < date('Y-m-d');
                            ?>
                            <li class="list-group-item cal-task-item prio-<?= esc($reminder['priority']) ?> <?= $isOverdue ? 'cal-task-overdue' : '' ?> <?= !$isActive ? 'd-none' : '' ?>"
                                data-status="<?= esc($st) ?>"
                                data-date="<?= esc($reminder['reminder_date']) ?>"
                                data-search="<?= esc(strtolower($reminder['title'] . ' ' . ($reminder['assigned_name'] ?? ''))) ?>">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <span class="badge bg-light text-dark border cal-task-idx mt-1">#</span>
                                    <div style="min-width: 0; flex: 1;">
                                        <a href="<?= site_url('calendar/view/' . $reminder['id']) ?>" class="fw-bold d-block text-truncate text-decoration-none text-dark">
                                            <?= esc($reminder['title']) ?>
                                        </a>
                                        <small class="<?= $isOverdue ? 'text-danger fw-semibold' : 'text-muted' ?> d-block">
                                            <i class="far fa-calendar-alt"></i> <?= date('d M, Y', strtotime($reminder['reminder_date'])) ?>
                                            <?= !empty($reminder['reminder_time']) ? ' &middot; ' . esc(substr((string) $reminder['reminder_time'], 0, 5)) : '' ?>
                                            <?php if ($isOverdue): ?><span class="badge bg-danger ms-1">Overdue</span><?php endif; ?>
                                        </small>
                                        <?php if (!empty($reminder['assigned_name'])): ?>
                                            <div class="small text-primary mt-1"><i class="fas fa-user-check me-1"></i><?= esc($reminder['assigned_name']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="d-flex flex-column align-items-end gap-1 flex-shrink-0">
                                        <span class="badge bg-<?= $reminder['priority'] === 'high' ? 'danger' : ($reminder['priority'] === 'medium' ? 'warning text-dark' : 'info text-dark') ?>">
                                            <?= ucfirst($reminder['priority']) ?>
                                        </span>
                                        <span class="badge bg-<?= $stBadge ?>"><?= esc($stLabel) ?></span>
                                    </div>
                                </div>
                                <div class="d-flex gap-2 mt-2 pt-2 border-top">
                                    <a href="<?= site_url('calendar/view/' . $reminder['id']) ?>" class="btn btn-sm btn-info text-white py-0 px-2 fw-semibold" title="View &amp; History">
                                        <i class="fas fa-eye me-1"></i> View
                                    </a>
                                    <?php if (can('calendar.edit')): ?>
                                    <a href="<?= site_url('calendar/edit/' . $reminder['id']) ?>" class="btn btn-sm btn-primary py-0 px-2 fw-semibold" title="Edit Task">
                                        <i class="fas fa-edit me-1"></i> Edit
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                        <li class="list-group-item text-muted text-center py-4 d-none" id="noFilteredTasks">No tasks in this status.</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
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
                <div id="calendar" style="min-height: 560px;"></div>
            </div>
        </div>
    </div>
</div>

<!-- Task Details Modal (clicking a calendar event) -->
<div class="modal fade" id="eventDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="eventTitle"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p id="eventDescription" class="mb-3"></p>
                <div class="d-flex justify-content-between align-items-center bg-light p-2 rounded flex-wrap gap-2">
                    <div>
                        <i class="far fa-clock text-muted me-1"></i>
                        <span id="eventDate" class="text-muted small"></span>
                        <div class="small text-primary mt-1 d-none" id="eventAssignedWrap"><i class="fas fa-user-check me-1"></i><span id="eventAssigned"></span></div>
                    </div>
                    <div class="d-flex flex-column align-items-end gap-1">
                        <span id="eventPriority" class="badge"></span>
                        <span id="eventStatusBadge" class="badge"></span>
                    </div>
                </div>
            </div>
            <div class="modal-footer flex-wrap gap-1">
                <a href="#" class="btn btn-outline-secondary btn-sm" id="viewEventLink">
                    <i class="fas fa-eye"></i> View &amp; History
                </a>
                <?php if (can('calendar.edit')): ?>
                <a href="#" class="btn btn-outline-primary btn-sm" id="editEventLink">
                    <i class="fas fa-edit"></i> Edit
                </a>
                <button type="button" class="btn btn-success btn-sm" id="completeEventBtn">
                    <i class="fas fa-check"></i> Complete
                </button>
                <button type="button" class="btn btn-outline-primary btn-sm" id="reopenEventBtn">
                    <i class="fas fa-redo"></i> Reopen
                </button>
                <button type="button" class="btn btn-outline-warning text-dark btn-sm" id="cancelEventBtn">
                    <i class="fas fa-ban"></i> Cancel
                </button>
                <?php endif; ?>
                <?php if (can('calendar.delete')): ?>
                <button type="button" class="btn btn-outline-danger btn-sm" id="deleteEventBtn">
                    <i class="fas fa-trash"></i> Delete
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Styled Complete Task Confirmation Modal -->
<div class="modal fade" id="calCompleteConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white py-2">
                <h5 class="modal-title fs-6 fw-bold"><i class="fas fa-check-circle me-2"></i>Mark Task Completed</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Are you sure you want to mark <strong id="calCompleteTaskName"></strong> as completed?</p>
                <div class="mb-0">
                    <label for="calCompleteNote" class="form-label small fw-semibold mb-1">Completion Remarks (Optional)</label>
                    <textarea id="calCompleteNote" class="form-control form-control-sm" rows="2" placeholder="Optional completion notes for task history..."></textarea>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Not Yet</button>
                <button type="button" class="btn btn-sm btn-success" id="confirmCompleteTaskBtn">
                    <i class="fas fa-check me-1"></i> Yes, Mark Completed
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Styled Cancel Task Confirmation Modal -->
<div class="modal fade" id="calCancelConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white py-2">
                <h5 class="modal-title fs-6 fw-bold"><i class="fas fa-ban me-2"></i>Cancel Task</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Are you sure you want to cancel <strong id="calCancelTaskName"></strong>?</p>
                <div class="mb-0">
                    <label for="calCancelReason" class="form-label small fw-semibold mb-1">Cancellation Reason (Optional)</label>
                    <textarea id="calCancelReason" class="form-control form-control-sm" rows="2" placeholder="Optional reason for task history..."></textarea>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Keep Task</button>
                <button type="button" class="btn btn-sm btn-danger" id="confirmCancelTaskBtn">
                    <i class="fas fa-ban me-1"></i> Yes, Cancel Task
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
                <?php if (can('calendar.create')): ?>
                <a href="#" id="calDateAddTaskBtn" class="btn btn-sm btn-primary fw-semibold">
                    <i class="fas fa-plus me-1"></i> Add Task on This Date
                </a>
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

    var statusFilter  = document.getElementById('taskStatusFilter');
    var nameSearch    = document.getElementById('taskNameSearch');
    var dateFromInput = document.getElementById('taskDateFrom');
    var dateToInput   = document.getElementById('taskDateTo');
    var dateClearBtn  = document.getElementById('taskDateClear');
    function filterTaskList() {
        var val      = statusFilter ? statusFilter.value : 'active';
        var query    = nameSearch ? nameSearch.value.trim().toLowerCase() : '';
        var fromDate = dateFromInput ? dateFromInput.value.trim() : '';
        var toDate   = dateToInput ? dateToInput.value.trim() : '';
        if (dateClearBtn) dateClearBtn.classList.toggle('d-none', !query && !fromDate && !toDate);

        var visible = 0;
        document.querySelectorAll('.cal-task-item').forEach(function(item) {
            var st   = item.getAttribute('data-status');
            var dt   = item.getAttribute('data-date') || '';
            var hay  = item.getAttribute('data-search') || '';
            var matchStatus = (val === 'all')
                || (val === 'active' && (st === 'new' || st === 'yet_to_assign' || st === 'in_progress' || st === 'rescheduled'))
                || (st === val);
            var matchName = !query || hay.indexOf(query) !== -1;
            var matchFrom = !fromDate || (dt && dt >= fromDate);
            var matchTo   = !toDate || (dt && dt <= toDate);
            var show      = matchStatus && matchName && matchFrom && matchTo;
            item.classList.toggle('d-none', !show);
            if (show) {
                visible++;
                item.classList.toggle('cal-row-alt', visible % 2 === 0);
                var idxEl = item.querySelector('.cal-task-idx');
                if (idxEl) idxEl.textContent = '#' + visible;
            } else {
                item.classList.remove('cal-row-alt');
            }
        });
        var emptyEl = document.getElementById('noFilteredTasks');
        if (emptyEl) emptyEl.classList.toggle('d-none', visible > 0);
        var countEl = document.getElementById('visibleTaskCount');
        if (countEl) countEl.textContent = String(visible);
    }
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

    var allTasksData = <?= json_encode(array_map(static function ($r) {
        return [
            'id'            => (int) $r['id'],
            'title'         => (string) $r['title'],
            'description'   => (string) ($r['description'] ?? ''),
            'reminder_date' => (string) $r['reminder_date'],
            'reminder_time' => !empty($r['reminder_time']) ? substr((string) $r['reminder_time'], 0, 5) : '',
            'priority'      => (string) ($r['priority'] ?? 'medium'),
            'status'        => (string) ($r['status'] ?? 'new'),
            'assigned_name' => (string) ($r['assigned_name'] ?? ''),
        ];
    }, $reminders), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

    function escHtml(s) {
        return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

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

            var dtObj = new Date(dateIso + 'T00:00:00');
            var niceDate = dtObj.toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' });
            $('#calDateModalTitle').text(niceDate);

            var addBtn = document.getElementById('calDateAddTaskBtn');
            if (addBtn) addBtn.href = '<?= site_url('calendar/create') ?>?date=' + encodeURIComponent(dateIso);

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
                    + '<div class="small">No tasks found on ' + escHtml(niceDate) + '.</div>'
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
                        + (t.assigned_name ? '<span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle fw-normal"><i class="fas fa-user-check me-1"></i>' + escHtml(t.assigned_name) + '</span>' : '<span class="badge bg-light text-muted border fw-normal">Unassigned</span>')
                        + '</div>'
                        + (t.description ? '<div class="small text-secondary bg-light rounded p-2 mb-2 border">' + escHtml(t.description) + '</div>' : '')
                        + '<div class="d-flex gap-2 pt-2 border-top">'
                        + '<a href="<?= site_url('calendar/view') ?>/' + t.id + '" class="btn btn-sm btn-outline-secondary py-1 px-2"><i class="fas fa-eye me-1"></i> View &amp; History</a>'
                        + '<?php if (can('calendar.edit')): ?><a href="<?= site_url('calendar/edit') ?>/' + t.id + '" class="btn btn-sm btn-outline-primary py-1 px-2"><i class="fas fa-edit me-1"></i> Edit</a><?php endif; ?>'
                        + '</div>'
                        + '</div>'
                        + '</div>';
                });
            }
            $('#calDateModalBody').html(bodyHtml);
            $('#calDateTasksModal').modal('show');
        },
        eventClick: function(info) {
            currentEventId = info.event.id;
            $('#eventTitle').text(info.event.title);
            $('#eventDescription').text(info.event.extendedProps.description || 'No description provided.');

            let dateStr = info.event.start.toLocaleDateString('en-IN', {
                day: 'numeric', month: 'short', year: 'numeric',
                hour: '2-digit', minute: '2-digit'
            });
            $('#eventDate').text(dateStr);

            var badgeClass = 'bg-info text-dark';
            var priorityText = 'Low';
            if (info.event.extendedProps.priority === 'high') {
                badgeClass = 'bg-danger';
                priorityText = 'High';
            } else if (info.event.extendedProps.priority === 'medium') {
                badgeClass = 'bg-warning text-dark';
                priorityText = 'Medium';
            }
            $('#eventPriority').attr('class', 'badge ' + badgeClass).text(priorityText + ' Priority');

            var st = info.event.extendedProps.status || 'new';
            var stMap = {
                new:           ['bg-info text-dark', 'New'],
                yet_to_assign: ['bg-secondary', 'Yet to Assign'],
                in_progress:   ['bg-primary', 'In Progress'],
                rescheduled:   ['bg-warning text-dark', 'Rescheduled'],
                completed:     ['bg-success', 'Completed'],
                cancelled:     ['bg-danger', 'Cancelled']
            };
            var stMeta = stMap[st] || ['bg-secondary', st];
            $('#eventStatusBadge').attr('class', 'badge ' + stMeta[0]).text(stMeta[1]);

            if (info.event.extendedProps.assigned_name) {
                $('#eventAssigned').text('Assigned to: ' + info.event.extendedProps.assigned_name);
                $('#eventAssignedWrap').removeClass('d-none');
            } else {
                $('#eventAssignedWrap').addClass('d-none');
            }

            $('#viewEventLink').attr('href', '<?= site_url('calendar/view') ?>/' + currentEventId);
            $('#editEventLink').attr('href', '<?= site_url('calendar/edit') ?>/' + currentEventId);

            var hasEmp = !!(info.event.extendedProps.assigned_name);
            $('#reopenEventBtn').data('reopen-status', hasEmp ? 'in_progress' : 'yet_to_assign');
            $('#completeEventBtn').toggle(st !== 'completed');
            $('#cancelEventBtn').toggle(st !== 'cancelled');
            $('#reopenEventBtn').toggle(st === 'completed' || st === 'cancelled');

            $('#eventDetailsModal').modal('show');
        }
    });
    calendar.render();

    function setEventStatus(newStatus, extraData) {
        var payload = Object.assign({
            status: newStatus,
            '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
        }, extraData || {});
        $.post('<?= base_url('calendar/update/') ?>' + currentEventId, payload, function(response) {
            if (response.success) {
                $('#calCompleteConfirmModal').modal('hide');
                $('#calCancelConfirmModal').modal('hide');
                $('#eventDetailsModal').modal('hide');
                location.reload();
            }
        });
    }

    $('#completeEventBtn').on('click', function() {
        $('#calCompleteTaskName').text($('#eventTitle').text() || 'this task');
        $('#calCompleteNote').val('');
        $('#eventDetailsModal').modal('hide');
        $('#calCompleteConfirmModal').modal('show');
    });
    $('#confirmCompleteTaskBtn').on('click', function() {
        setEventStatus('completed', { complete_note: $('#calCompleteNote').val().trim() });
    });
    $('#reopenEventBtn').on('click', function() { setEventStatus($(this).data('reopen-status') || 'yet_to_assign'); });
    $('#cancelEventBtn').on('click', function() {
        $('#calCancelTaskName').text($('#eventTitle').text() || 'this task');
        $('#calCancelReason').val('');
        $('#eventDetailsModal').modal('hide');
        $('#calCancelConfirmModal').modal('show');
    });
    $('#confirmCancelTaskBtn').on('click', function() {
        setEventStatus('cancelled', { cancel_reason: $('#calCancelReason').val().trim() });
    });

    $('#deleteEventBtn').on('click', function() {
        if (confirm('Are you sure you want to delete this task?')) {
            $.post('<?= base_url('calendar/delete/') ?>' + currentEventId, {
                '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
            }, function(response) {
                if (response.success) {
                    $('#eventDetailsModal').modal('hide');
                    location.reload();
                }
            });
        }
    });
});
</script>
<style>
    .cal-task-item {
        border-left: 4px solid #0dcaf0;
        padding: 12px 14px;
        transition: background-color 0.15s ease, transform 0.12s ease;
    }
    .cal-task-item.prio-high { border-left-color: #dc3545; }
    .cal-task-item.prio-medium { border-left-color: #f59e0b; }
    .cal-task-item.prio-low { border-left-color: #0ea5e9; }
    .cal-task-item { background-color: #ffffff; }
    .cal-task-item.cal-row-alt { background-color: #f1f5f9; }
    .cal-task-item.cal-task-overdue { background-color: #fff5f5; }
    .cal-task-item.cal-task-overdue.cal-row-alt { background-color: #fee2e2; }
    .cal-task-item:hover { background-color: #e2e8f0; }
    #calendar .fc-toolbar-title { font-size: 1.15rem; font-weight: 700; color: #0f172a; }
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
    #calendar .fc-day-past { background-color: #f1f5f9 !important; }
    #calendar .fc-day-past .fc-daygrid-day-number { color: #94a3b8 !important; }
    #calendar .fc-daygrid-day { cursor: pointer; transition: background-color 0.12s ease; }
    #calendar .fc-daygrid-day:hover { background-color: #f8fafc; }
    .fc-event { cursor: pointer; border: none; border-radius: 6px; font-weight: 600; font-size: 0.78rem; }
    .fc-daygrid-event { padding: 2px 6px; }
</style>
<?= $this->endSection() ?>
