<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-3 align-items-center">
    <div class="col-sm-8">
        <h1 class="m-0"><i class="fas fa-history text-primary me-2"></i>Calendar &amp; Task History</h1>
        <div class="text-muted small">Audit trail of all created, edited, completed, reopened, and deleted tasks</div>
    </div>
    <div class="col-sm-4 text-end d-flex gap-2 justify-content-sm-end mt-2 mt-sm-0">
        <a href="<?= site_url('calendar') ?>" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Calendar
        </a>
        <?php if (can('calendar.create')): ?>
        <a href="<?= site_url('calendar/create') ?>" class="btn btn-sm btn-primary">
            <i class="fas fa-plus me-1"></i> New Task
        </a>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-2">
        <strong>Recent Activity (<?= count($history) ?>)</strong>
    </div>

    <!-- Mobile Cards -->
    <div class="erp-mobile-list p-2">
        <?php if (empty($history)): ?>
            <div class="text-center text-muted py-4 small">No task history recorded yet.</div>
        <?php else: ?>
            <?php foreach ($history as $h): ?>
                <?php
                    $badge = match ($h['action']) {
                        'created'    => 'primary',
                        'completed'  => 'success',
                        'reopened'   => 'warning text-dark',
                        'reassigned' => 'secondary',
                        'deleted'    => 'danger',
                        default      => 'info text-dark',
                    };
                ?>
                <div class="card mb-2 border shadow-sm">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="badge bg-<?= $badge ?> text-uppercase"><?= esc($h['action']) ?></span>
                            <span class="small text-muted"><?= !empty($h['created_at']) ? esc(date('d M Y, h:i A', strtotime($h['created_at']))) : '-' ?></span>
                        </div>
                        <div class="fw-bold mb-1"><?= esc($h['reminder_title'] ?: 'Task #' . $h['reminder_id']) ?></div>
                        <div class="small text-muted mb-1"><?= esc($h['summary'] ?: '-') ?></div>
                        <div class="d-flex justify-content-between align-items-center small pt-1 border-top">
                            <span class="text-muted">By: <?= esc($h['changed_by_name'] ?: 'System') ?></span>
                            <?php if ($h['action'] !== 'deleted' && can('calendar.edit')): ?>
                                <a href="<?= site_url('calendar/edit/' . $h['reminder_id']) ?>" class="btn btn-xs btn-sm btn-outline-primary py-0 px-2">Edit Task</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Desktop Table -->
    <div class="erp-desktop-wrap table-responsive">
        <table class="table table-hover align-middle mb-0 small" data-no-enhance>
            <thead class="table-light">
                <tr>
                    <th>When</th>
                    <th>Action</th>
                    <th>Task Title</th>
                    <th>Changes / Details</th>
                    <th>Updated By</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($history)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No task history recorded yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($history as $h): ?>
                        <?php
                            $badge = match ($h['action']) {
                                'created'    => 'primary',
                                'completed'  => 'success',
                                'reopened'   => 'warning text-dark',
                                'reassigned' => 'secondary',
                                'deleted'    => 'danger',
                                default      => 'info text-dark',
                            };
                        ?>
                        <tr>
                            <td class="text-nowrap text-muted"><?= !empty($h['created_at']) ? esc(date('d M Y, h:i A', strtotime($h['created_at']))) : '-' ?></td>
                            <td><span class="badge bg-<?= $badge ?> text-uppercase"><?= esc($h['action']) ?></span></td>
                            <td class="fw-semibold"><?= esc($h['reminder_title'] ?: 'Task #' . $h['reminder_id']) ?></td>
                            <td><?= esc($h['summary'] ?: '-') ?></td>
                            <td><?= esc($h['changed_by_name'] ?: 'System') ?></td>
                            <td class="text-end">
                                <?php if ($h['action'] !== 'deleted' && can('calendar.edit')): ?>
                                    <a href="<?= site_url('calendar/edit/' . $h['reminder_id']) ?>" class="btn btn-sm btn-outline-primary py-0 px-2">
                                        <i class="fas fa-edit me-1"></i> Edit
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
