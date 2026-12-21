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
                    $thPayload = htmlspecialchars(json_encode([
                        'action'     => (string) ($h['action'] ?? ''),
                        'badge'      => $badge,
                        'title'      => (string) ($h['reminder_title'] ?: 'Task #' . $h['reminder_id']),
                        'summary'    => (string) ($h['summary'] ?? ''),
                        'changed_by' => (string) ($h['changed_by_name'] ?: 'System'),
                        'created_at' => !empty($h['created_at']) ? date('d M Y, h:i A', strtotime($h['created_at'])) : '-',
                        'old_values' => $h['old_values'] ?? null,
                        'new_values' => $h['new_values'] ?? null,
                    ]), ENT_QUOTES, 'UTF-8');
                ?>
                <div class="card mb-2 border shadow-sm task-history-item" data-history="<?= $thPayload ?>" style="cursor: pointer;" title="Click to view full details">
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
                            $thPayload = htmlspecialchars(json_encode([
                                'action'     => (string) ($h['action'] ?? ''),
                                'badge'      => $badge,
                                'title'      => (string) ($h['reminder_title'] ?: 'Task #' . $h['reminder_id']),
                                'summary'    => (string) ($h['summary'] ?? ''),
                                'changed_by' => (string) ($h['changed_by_name'] ?: 'System'),
                                'created_at' => !empty($h['created_at']) ? date('d M Y, h:i A', strtotime($h['created_at'])) : '-',
                                'old_values' => $h['old_values'] ?? null,
                                'new_values' => $h['new_values'] ?? null,
                            ]), ENT_QUOTES, 'UTF-8');
                        ?>
                        <tr class="task-history-item" data-history="<?= $thPayload ?>" style="cursor: pointer;" title="Click to view full details">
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
