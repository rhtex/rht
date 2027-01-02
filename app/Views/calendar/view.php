<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-3 align-items-center">
    <div class="col-sm-7">
        <h1 class="m-0"><i class="fas fa-tasks text-primary me-2"></i><?= esc($reminder['title']) ?></h1>
        <div class="text-muted small">Task Details, Progress Update &amp; History</div>
    </div>
    <div class="col-sm-5 text-end d-flex flex-wrap gap-2 justify-content-sm-end mt-2 mt-sm-0">
        <?php if (can('calendar.edit')): ?>
        <a href="<?= site_url('calendar/edit/' . $reminder['id']) ?>" class="btn btn-sm btn-primary">
            <i class="fas fa-edit me-1"></i> Edit
        </a>
        <?php endif; ?>
        <a href="<?= site_url('calendar') ?>" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Back to Calendar
        </a>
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
$statusBadge = match ($reminder['status']) {
    'completed'   => 'success',
    'cancelled'   => 'danger',
    'in_progress' => 'primary',
    'rescheduled' => 'warning text-dark',
    'new'         => 'info text-dark',
    default       => 'secondary',
};
$statusLabel = match ($reminder['status']) {
    'new'           => 'New',
    'yet_to_assign' => 'Yet to Assign',
    'in_progress'   => 'In Progress',
    'rescheduled'   => 'Rescheduled',
    'completed'     => 'Completed',
    'cancelled'     => 'Cancelled',
    default         => ucfirst(str_replace('_', ' ', (string) $reminder['status'])),
};
$priorityBadge = match ($reminder['priority']) {
    'high'   => 'danger',
    'medium' => 'warning text-dark',
    default  => 'info text-dark',
};
$curEmpId  = (int) ($reminder['assigned_to'] ?? 0);
$todayIst  = $today ?? date('Y-m-d');
$isOverdue = !in_array($reminder['status'], ['completed', 'cancelled'], true)
    && (string) ($reminder['reminder_date'] ?? '') < $todayIst;
?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <strong><i class="fas fa-info-circle text-primary me-1"></i> Task Information</strong>
        <div class="d-flex gap-2">
            <?php if ($isOverdue): ?>
                <span class="badge bg-danger">Overdue</span>
            <?php endif; ?>
            <span class="badge bg-<?= $statusBadge ?>"><?= esc($statusLabel) ?></span>
            <span class="badge bg-<?= $priorityBadge ?>"><?= esc(ucfirst($reminder['priority'])) ?> Priority</span>
        </div>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-12 col-md-4">
                <div class="small text-muted">Scheduled Date &amp; Time</div>
                <div class="fw-semibold <?= $isOverdue ? 'text-danger' : '' ?>">
                    <i class="far fa-calendar-alt me-1 <?= $isOverdue ? 'text-danger' : 'text-primary' ?>"></i>
                    <?= esc(date('d M Y', strtotime($reminder['reminder_date']))) ?>
                    <?= !empty($reminder['reminder_time']) ? ' &middot; ' . esc(substr((string) $reminder['reminder_time'], 0, 5)) : '' ?>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="small text-muted">Assigned Employee</div>
                <div class="fw-semibold">
                    <i class="fas fa-user-check me-1 text-primary"></i>
                    <?= !empty($reminder['assigned_name']) ? esc($reminder['assigned_name']) : '<span class="badge bg-secondary">Unassigned</span>' ?>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="small text-muted">Last Updated</div>
                <div class="fw-semibold">
                    <?= !empty($reminder['updated_at']) ? esc(date('d M Y, h:i A', strtotime($reminder['updated_at']))) : '-' ?>
                </div>
            </div>
            <div class="col-12">
                <div class="small text-muted">Description</div>
                <div class="p-2 bg-light rounded border mt-1">
                    <?= !empty($reminder['description']) ? nl2br(esc($reminder['description'])) : '<span class="text-muted">No description provided.</span>' ?>
                </div>
            </div>
        </div>

        <?php if (can('calendar.edit')): ?>
        <div class="d-flex flex-wrap gap-2 mt-3 pt-3 border-top">
            <?php if ($reminder['status'] !== 'completed'): ?>
            <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#calViewCompleteModal">
                <i class="fas fa-check me-1"></i> Mark Completed
            </button>
            <?php endif; ?>
            <?php if (in_array($reminder['status'], ['completed', 'cancelled'], true)): ?>
            <form action="<?= site_url('calendar/update/' . $reminder['id']) ?>" method="post" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="status" value="<?= $curEmpId > 0 ? 'in_progress' : 'yet_to_assign' ?>">
                <button type="submit" class="btn btn-sm btn-outline-primary"><i class="fas fa-redo me-1"></i> Reopen Task</button>
            </form>
            <?php endif; ?>
            <?php if ($reminder['status'] !== 'cancelled'): ?>
            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#calViewCancelModal">
                <i class="fas fa-ban me-1"></i> Cancel Task
            </button>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php if (can('calendar.edit')): ?>
<!-- Allocate Employee, Change Status & Log Progress -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <strong>
            <i class="fas fa-clipboard-check text-success me-1"></i>
            <?= $curEmpId <= 0 ? 'Allocate Employee, Update Status &amp; Progress' : 'Update Progress, Status &amp; Follow-up Date' ?>
        </strong>
        <?php if ($curEmpId <= 0): ?>
            <span class="badge bg-warning text-dark">Employee Not Allocated</span>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <form action="<?= site_url('calendar/progress/' . $reminder['id']) ?>" method="post">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label for="pvEmp" class="form-label small fw-semibold mb-1">
                        <?= $curEmpId <= 0 ? 'Allocate Employee' : 'Assigned Employee' ?>
                    </label>
                    <select name="assigned_to" id="pvEmp" class="form-select select2">
                        <option value="">-- Unassigned --</option>
                        <?php foreach ($employees ?? [] as $emp): ?>
                            <option value="<?= (int) $emp['id'] ?>" <?= $curEmpId === (int) $emp['id'] ? 'selected' : '' ?>>
                                <?= esc($emp['full_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-6 col-md-4">
                    <label for="pvStatus" class="form-label small fw-semibold mb-1">Status</label>
                    <select name="status" id="pvStatus" class="form-select no-select2">
                        <option value="new" <?= $reminder['status'] === 'new' ? 'selected' : '' ?>>New</option>
                        <option value="yet_to_assign" <?= $reminder['status'] === 'yet_to_assign' ? 'selected' : '' ?>>Yet to Assign</option>
                        <option value="in_progress" <?= $reminder['status'] === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                        <option value="rescheduled" <?= $reminder['status'] === 'rescheduled' ? 'selected' : '' ?>>Rescheduled</option>
                        <option value="completed" <?= $reminder['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                        <option value="cancelled" <?= $reminder['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    </select>
                </div>

                <div class="col-6 col-md-4">
                    <label for="pvNextDate" class="form-label small fw-semibold mb-1">
                        Reschedule / Follow-up Date <span class="text-muted fw-normal" id="pvNextDateHint">(Optional)</span>
                    </label>
                    <input type="date" name="next_date" id="pvNextDate" class="form-control" min="<?= esc($todayIst) ?>" value="<?= esc(old('next_date', '')) ?>">
                    <div class="d-flex flex-wrap gap-1 mt-1">
                        <button type="button" class="btn btn-outline-secondary py-0 px-2 pv-date-chip" style="font-size:.7rem;" data-date="<?= esc($todayIst) ?>">Today</button>
                        <button type="button" class="btn btn-outline-secondary py-0 px-2 pv-date-chip" style="font-size:.7rem;" data-date="<?= esc(date('Y-m-d', strtotime($todayIst . ' +1 day'))) ?>">Tomorrow</button>
                        <button type="button" class="btn btn-outline-secondary py-0 px-2 pv-date-chip" style="font-size:.7rem;" data-date="<?= esc(date('Y-m-d', strtotime($todayIst . ' +3 days'))) ?>">+3d</button>
                        <button type="button" class="btn btn-outline-secondary py-0 px-2 pv-date-chip" style="font-size:.7rem;" data-date="<?= esc(date('Y-m-d', strtotime($todayIst . ' +7 days'))) ?>">+1w</button>
                    </div>
                    <div class="form-check mt-1">
                        <input class="form-check-input" type="checkbox" name="update_reminder_date" value="1" id="pvMoveDate" checked>
                        <label class="form-check-label small text-muted" for="pvMoveDate">Move task date when a date is entered</label>
                    </div>
                </div>

                <div class="col-12">
                    <label for="pvProgress" class="form-label small fw-semibold mb-1">Current Progress / Remarks (for History)</label>
                    <textarea name="progress_note" id="pvProgress" class="form-control" rows="2" placeholder="Enter current progress, remarks, or follow-up notes..."><?= esc(old('progress_note', '')) ?></textarea>
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-success btn-sm">
                        <i class="fas fa-save me-1"></i> Save Progress &amp; Update
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var empSel   = document.getElementById('pvEmp');
    var stSel    = document.getElementById('pvStatus');
    var nextDate = document.getElementById('pvNextDate');
    var nextHint = document.getElementById('pvNextDateHint');
    function syncDateRequired() {
        if (!stSel || !nextDate) return;
        var isResched = (stSel.value === 'rescheduled');
        nextDate.required = isResched;
        if (nextHint) {
            nextHint.innerHTML = isResched ? '<span class="text-danger">*</span>' : '(Optional)';
        }
    }
    function syncViewStatus() {
        if (!empSel || !stSel) return;
        if (stSel.value !== 'completed' && stSel.value !== 'cancelled' && stSel.value !== 'rescheduled') {
            stSel.value = empSel.value ? 'in_progress' : 'yet_to_assign';
        }
        syncDateRequired();
    }
    if (stSel) stSel.addEventListener('change', syncDateRequired);
    if (empSel) {
        empSel.addEventListener('change', syncViewStatus);
        if (window.jQuery) {
            jQuery(empSel).on('change.select2', syncViewStatus);
        }
    }
    document.querySelectorAll('.pv-date-chip').forEach(function(chip) {
        chip.addEventListener('click', function() {
            var d = chip.getAttribute('data-date') || '';
            if (!nextDate) return;
            if (nextDate._flatpickr) nextDate._flatpickr.setDate(d, true);
            else nextDate.value = d;
        });
    });
    syncDateRequired();
    setTimeout(function() {
        if (nextDate && nextDate._flatpickr) {
            nextDate._flatpickr.set('minDate', '<?= esc($todayIst) ?>');
        }
    }, 0);
});
</script>
<?php endif; ?>

<!-- Task's Own History -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-2">
        <strong><i class="fas fa-history text-secondary me-1"></i> Task History (<?= count($history) ?>)</strong>
    </div>
    <div class="card-body p-0">
        <?php if (empty($history)): ?>
            <div class="text-center text-muted py-4 small">No history logged for this task yet.</div>
        <?php else: ?>
            <div class="list-group list-group-flush">
                <?php foreach ($history as $h): ?>
                    <?php
                        $badge = match ($h['action']) {
                            'created'    => 'primary',
                            'progress'   => 'info text-dark',
                            'completed'  => 'success',
                            'cancelled'  => 'danger',
                            'reopened'   => 'warning text-dark',
                            'reassigned' => 'secondary',
                            'notified'   => 'success',
                            'deleted'    => 'dark',
                            default      => 'info text-dark',
                        };
                    ?>
                    <?php
                        $thPayload = htmlspecialchars(json_encode([
                            'action'     => (string) ($h['action'] ?? ''),
                            'badge'      => $badge,
                            'title'      => (string) ($h['reminder_title'] ?? ($reminder['title'] ?? '')),
                            'summary'    => (string) ($h['summary'] ?? ''),
                            'changed_by' => (string) ($h['changed_by_name'] ?: 'System'),
                            'created_at' => !empty($h['created_at']) ? date('d M Y, h:i A', strtotime($h['created_at'])) : '-',
                            'old_values' => $h['old_values'] ?? null,
                            'new_values' => $h['new_values'] ?? null,
                        ]), ENT_QUOTES, 'UTF-8');
                    ?>
                    <div class="list-group-item list-group-item-action task-history-item" data-history="<?= $thPayload ?>" style="cursor: pointer;" title="Click to view full details">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-1">
                            <div>
                                <span class="badge bg-<?= $badge ?> text-uppercase me-1"><?= esc($h['action']) ?></span>
                                <span class="small fw-semibold"><?= esc($h['changed_by_name'] ?: 'System') ?></span>
                            </div>
                            <span class="small text-muted"><?= !empty($h['created_at']) ? esc(date('d M Y, h:i A', strtotime($h['created_at']))) : '-' ?></span>
                        </div>
                        <div class="small text-dark"><?= esc($h['summary'] ?: '-') ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if (can('calendar.edit') && $reminder['status'] !== 'completed'): ?>
<!-- Styled Complete Task Modal -->
<div class="modal fade" id="calViewCompleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= site_url('calendar/update/' . $reminder['id']) ?>" method="post" class="modal-content border-0 shadow">
            <?= csrf_field() ?>
            <input type="hidden" name="status" value="completed">
            <div class="modal-header bg-success text-white py-2">
                <h5 class="modal-title fs-6 fw-bold"><i class="fas fa-check-circle me-2"></i>Mark Task Completed</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Are you sure you want to mark <strong><?= esc($reminder['title']) ?></strong> as completed?</p>
                <div class="mb-0">
                    <label for="calViewCompleteNote" class="form-label small fw-semibold mb-1">Completion Remarks (Optional)</label>
                    <textarea name="complete_note" id="calViewCompleteNote" class="form-control form-control-sm" rows="2" placeholder="Optional completion notes for task history..."></textarea>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Not Yet</button>
                <button type="submit" class="btn btn-sm btn-success">
                    <i class="fas fa-check me-1"></i> Yes, Mark Completed
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if (can('calendar.edit') && $reminder['status'] !== 'cancelled'): ?>
<!-- Styled Cancel Task Modal -->
<div class="modal fade" id="calViewCancelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= site_url('calendar/update/' . $reminder['id']) ?>" method="post" class="modal-content border-0 shadow">
            <?= csrf_field() ?>
            <input type="hidden" name="status" value="cancelled">
            <div class="modal-header bg-danger text-white py-2">
                <h5 class="modal-title fs-6 fw-bold"><i class="fas fa-ban me-2"></i>Cancel Task</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Are you sure you want to cancel <strong><?= esc($reminder['title']) ?></strong>?</p>
                <div class="mb-0">
                    <label for="calViewCancelReason" class="form-label small fw-semibold mb-1">Cancellation Reason (Optional)</label>
                    <textarea name="cancel_reason" id="calViewCancelReason" class="form-control form-control-sm" rows="2" placeholder="Optional reason for task history..."></textarea>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Keep Task</button>
                <button type="submit" class="btn btn-sm btn-danger">
                    <i class="fas fa-ban me-1"></i> Yes, Cancel Task
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Task History Detail Modal -->
<div class="modal fade" id="taskHistoryDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white py-2">
                <h6 class="modal-title fw-bold mb-0"><i class="fas fa-history me-2"></i>Task History Details</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="taskHistoryDetailBody"></div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    function escTh(s) {
        return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
    function parseObj(v) {
        if (!v) return null;
        if (typeof v === 'object') return v;
        try { return JSON.parse(v); } catch (e) { return null; }
    }
    document.addEventListener('click', function(e) {
        if (e.target.closest('a, button')) return;
        var el = e.target.closest('.task-history-item');
        if (!el) return;
        try {
            var d = JSON.parse(el.getAttribute('data-history') || '{}');
            var html = '<table class="table table-sm table-borderless mb-0">'
                + '<tr><th class="text-muted" width="32%">Action</th><td><span class="badge bg-' + escTh(d.badge || 'primary') + ' text-uppercase">' + escTh(d.action) + '</span></td></tr>'
                + '<tr><th class="text-muted">Task</th><td class="fw-semibold">' + escTh(d.title || '-') + '</td></tr>'
                + '<tr><th class="text-muted">Date / Time</th><td>' + escTh(d.created_at) + '</td></tr>'
                + '<tr><th class="text-muted">Updated By</th><td>' + escTh(d.changed_by || 'System') + '</td></tr>'
                + '</table>'
                + '<div class="mt-2 pt-2 border-top"><div class="small text-muted fw-semibold mb-1">Summary / Details</div>'
                + '<div class="p-2 bg-light rounded small" style="white-space: pre-wrap;">' + escTh(d.summary || '-') + '</div></div>';

            var oldObj = parseObj(d.old_values);
            var newObj = parseObj(d.new_values);
            var keys = [];
            if (oldObj) Object.keys(oldObj).forEach(function(k) { if (keys.indexOf(k) === -1) keys.push(k); });
            if (newObj) Object.keys(newObj).forEach(function(k) { if (keys.indexOf(k) === -1) keys.push(k); });
            var changeRows = '';
            keys.forEach(function(k) {
                var ov = oldObj && oldObj[k] !== undefined && oldObj[k] !== null ? String(oldObj[k]) : '';
                var nv = newObj && newObj[k] !== undefined && newObj[k] !== null ? String(newObj[k]) : '';
                if (ov !== nv && (ov !== '' || nv !== '')) {
                    var label = k.replace(/_/g, ' ').replace(/\b\w/g, function(c) { return c.toUpperCase(); });
                    changeRows += '<tr><th class="text-muted small">' + escTh(label) + '</th>'
                        + '<td class="small text-danger">' + escTh(ov || '-') + '</td>'
                        + '<td class="small text-success fw-semibold">' + escTh(nv || '-') + '</td></tr>';
                }
            });
            if (changeRows) {
                html += '<div class="mt-3 pt-2 border-top"><div class="small text-muted fw-semibold mb-1">Field Changes</div>'
                    + '<div class="table-responsive"><table class="table table-sm table-bordered mb-0">'
                    + '<thead class="table-light"><tr><th>Field</th><th>Previous</th><th>Updated</th></tr></thead>'
                    + '<tbody>' + changeRows + '</tbody></table></div></div>';
            }
            document.getElementById('taskHistoryDetailBody').innerHTML = html;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('taskHistoryDetailModal')).show();
        } catch (err) {}
    });
});
</script>
<?= $this->endSection() ?>
