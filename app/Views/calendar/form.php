<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><script>
document.addEventListener('DOMContentLoaded', function() {
    var empSel = document.getElementById('calEmp');
    var stSel  = document.getElementById('calStatus');
    function syncStatusWithEmp() {
        if (!empSel || !stSel) return;
        if (stSel.value === 'completed' || stSel.value === 'cancelled' || stSel.value === 'rescheduled') return;
        stSel.value = empSel.value ? 'in_progress' : 'yet_to_assign';
    }
    if (empSel) {
        empSel.addEventListener('change', syncStatusWithEmp);
        if (window.jQuery) {
            jQuery(empSel).on('change.select2', syncStatusWithEmp);
        }
    }
});
</script>
<?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-3 align-items-center">
    <div class="col-sm-8">
        <h1 class="m-0">
            <i class="fas fa-calendar-plus text-primary me-2"></i><?= esc($title) ?>
        </h1>
        <div class="text-muted small"><?= $reminder ? 'Update task details or review its change history' : 'Create a new task or reminder for the calendar' ?></div>
    </div>
    <div class="col-sm-4 text-end">
        <a href="<?= site_url('calendar') ?>" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Back to Calendar
        </a>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var empSel = document.getElementById('calEmp');
    var stSel  = document.getElementById('calStatus');
    function syncStatusWithEmp() {
        if (!empSel || !stSel) return;
        if (stSel.value === 'completed' || stSel.value === 'cancelled' || stSel.value === 'rescheduled') return;
        stSel.value = empSel.value ? 'in_progress' : 'yet_to_assign';
    }
    if (empSel) {
        empSel.addEventListener('change', syncStatusWithEmp);
        if (window.jQuery) {
            jQuery(empSel).on('change.select2', syncStatusWithEmp);
        }
    }
});
</script>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$isEdit     = !empty($reminder);
$formAction = $isEdit ? site_url('calendar/update/' . $reminder['id']) : site_url('calendar/store');
$curPri     = old('priority', $reminder['priority'] ?? 'medium');
$curEmp     = (string) old('assigned_to', $reminder['assigned_to'] ?? '');
$curStatus  = old('status', $reminder['status'] ?? ($curEmp !== '' ? 'in_progress' : 'new'));
$curTime    = old('reminder_time', isset($reminder['reminder_time']) ? substr((string) $reminder['reminder_time'], 0, 5) : '');
?>

<?php if (session()->has('errors')): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach (session('errors') as $err): ?>
                <li><?= esc($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-2">
        <strong><i class="fas fa-tasks text-primary me-1"></i> Task / Reminder Details</strong>
    </div>
    <div class="card-body">
        <form action="<?= $formAction ?>" method="post">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label for="calTitle" class="form-label small fw-semibold mb-1">Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" id="calTitle" class="form-control" maxlength="100" required
                           value="<?= esc(old('title', $reminder['title'] ?? '')) ?>" placeholder="Enter task or reminder title">
                </div>

                <div class="col-12 col-md-4">
                    <label for="calEmp" class="form-label small fw-semibold mb-1">Assign To Employee</label>
                    <select name="assigned_to" id="calEmp" class="form-select select2">
                        <option value="">-- Unassigned --</option>
                        <?php foreach ($employees ?? [] as $emp): ?>
                            <option value="<?= (int) $emp['id'] ?>" <?= $curEmp === (string) $emp['id'] ? 'selected' : '' ?>>
                                <?= esc($emp['full_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12 col-md-4">
                    <label for="calPriority" class="form-label small fw-semibold mb-1">Priority</label>
                    <select name="priority" id="calPriority" class="form-select no-select2">
                        <option value="low" <?= $curPri === 'low' ? 'selected' : '' ?>>Low</option>
                        <option value="medium" <?= $curPri === 'medium' ? 'selected' : '' ?>>Medium</option>
                        <option value="high" <?= $curPri === 'high' ? 'selected' : '' ?>>High</option>
                    </select>
                </div>

                <div class="col-12">
                    <label for="calDesc" class="form-label small fw-semibold mb-1">Description</label>
                    <textarea name="description" id="calDesc" class="form-control" rows="3" placeholder="Optional notes or details..."><?= esc(old('description', $reminder['description'] ?? '')) ?></textarea>
                </div>

                <div class="col-6 col-md-4">
                    <label for="calDate" class="form-label small fw-semibold mb-1">Date <span class="text-danger">*</span></label>
                    <input type="date" name="reminder_date" id="calDate" class="form-control" required
                           value="<?= esc(old('reminder_date', $reminder['reminder_date'] ?? ($prefillDate ?? date('Y-m-d')))) ?>">
                </div>

                <div class="col-6 col-md-4">
                    <label for="calTime" class="form-label small fw-semibold mb-1">Time (Optional)</label>
                    <input type="time" name="reminder_time" id="calTime" class="form-control" value="<?= esc($curTime) ?>">
                </div>

                <div class="col-12 col-md-4">
                    <label for="calStatus" class="form-label small fw-semibold mb-1">Status</label>
                    <select name="status" id="calStatus" class="form-select no-select2">
                        <option value="new" <?= $curStatus === 'new' ? 'selected' : '' ?>>New</option>
                        <option value="yet_to_assign" <?= $curStatus === 'yet_to_assign' ? 'selected' : '' ?>>Yet to Assign</option>
                        <option value="in_progress" <?= $curStatus === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                        <option value="rescheduled" <?= $curStatus === 'rescheduled' ? 'selected' : '' ?>>Rescheduled</option>
                        <option value="completed" <?= $curStatus === 'completed' ? 'selected' : '' ?>>Completed</option>
                        <option value="cancelled" <?= $curStatus === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    </select>
                </div>

                <div class="col-12 d-flex flex-wrap gap-2 pt-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i> <?= $isEdit ? 'Update Task' : 'Save Task' ?>
                    </button>
                    <a href="<?= site_url('calendar') ?>" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </div>
        </form>
    </div>
</div>

<?php if ($isEdit): ?>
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
                            'completed'  => 'success',
                            'cancelled'  => 'danger',
                            'reopened'   => 'warning text-dark',
                            'reassigned' => 'secondary',
                            'deleted'    => 'dark',
                            default      => 'info text-dark',
                        };
                    ?>
                    <div class="list-group-item">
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
<?php endif; ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var empSel = document.getElementById('calEmp');
    var stSel  = document.getElementById('calStatus');
    function syncStatusWithEmp() {
        if (!empSel || !stSel) return;
        if (stSel.value === 'completed' || stSel.value === 'cancelled' || stSel.value === 'rescheduled') return;
        stSel.value = empSel.value ? 'in_progress' : 'yet_to_assign';
    }
    if (empSel) {
        empSel.addEventListener('change', syncStatusWithEmp);
        if (window.jQuery) {
            jQuery(empSel).on('change.select2', syncStatusWithEmp);
        }
    }
});
</script>
<?= $this->endSection() ?>
