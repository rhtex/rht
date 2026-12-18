<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-3 align-items-center">
    <div class="col-sm-7">
        <h1 class="m-0"><i class="fas fa-tasks text-primary me-2"></i><?= esc($reminder['title']) ?></h1>
        <div class="text-muted small">Task Details &amp; History</div>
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
<?php
$statusBadge = match ($reminder['status']) {
    'completed'   => 'success',
    'cancelled'   => 'danger',
    'in_progress' => 'primary',
    default       => 'secondary',
};
$statusLabel = match ($reminder['status']) {
    'yet_to_assign' => 'Yet to Assign',
    'in_progress'   => 'In Progress',
    'completed'     => 'Completed',
    'cancelled'     => 'Cancelled',
    default         => ucfirst(str_replace('_', ' ', (string) $reminder['status'])),
};
$priorityBadge = match ($reminder['priority']) {
    'high'   => 'danger',
    'medium' => 'warning text-dark',
    default  => 'info text-dark',
};
?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <strong><i class="fas fa-info-circle text-primary me-1"></i> Task Information</strong>
        <div class="d-flex gap-2">
            <span class="badge bg-<?= $statusBadge ?>"><?= esc($statusLabel) ?></span>
            <span class="badge bg-<?= $priorityBadge ?>"><?= esc(ucfirst($reminder['priority'])) ?> Priority</span>
        </div>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-12 col-md-4">
                <div class="small text-muted">Scheduled Date &amp; Time</div>
                <div class="fw-semibold">
                    <i class="far fa-calendar-alt me-1 text-primary"></i>
                    <?= esc(date('d M Y', strtotime($reminder['reminder_date']))) ?>
                    <?= !empty($reminder['reminder_time']) ? ' &middot; ' . esc(substr((string) $reminder['reminder_time'], 0, 5)) : '' ?>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="small text-muted">Assigned Employee</div>
                <div class="fw-semibold">
                    <i class="fas fa-user-check me-1 text-primary"></i>
                    <?= !empty($reminder['assigned_name']) ? esc($reminder['assigned_name']) : '<span class="text-muted">Unassigned</span>' ?>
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

        <?php if (can('calendar.edit') && in_array($reminder['status'], ['yet_to_assign', 'in_progress'], true)): ?>
        <div class="d-flex flex-wrap gap-2 mt-3 pt-3 border-top">
            <form action="<?= site_url('calendar/update/' . $reminder['id']) ?>" method="post" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="status" value="completed">
                <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-check me-1"></i> Mark Completed</button>
            </form>
            <form action="<?= site_url('calendar/update/' . $reminder['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Cancel this task?');">
                <?= csrf_field() ?>
                <input type="hidden" name="status" value="cancelled">
                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-ban me-1"></i> Cancel Task</button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>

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
<?= $this->endSection() ?>
