<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?>Transport Check Logs<?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-3 align-items-center">
    <div class="col-sm-8">
        <h1 class="m-0"><i class="fas fa-shipping-fast text-info me-2"></i>Transport Check Logs</h1>
        <div class="text-muted small">
            Cron log viewer for <code><?= esc($logPath) ?></code>
            <?php if ($logExists): ?>
                (<?= number_format((float) $logSizeKb, 1) ?> KB)
            <?php endif; ?>
            &middot; <span class="text-success fw-semibold"><i class="fas fa-broom me-1"></i>Logs older than <?= (int) $retentionDays ?> days are auto-removed</span>
        </div>
    </div>
    <div class="col-sm-4 text-end d-flex flex-wrap gap-2 justify-content-sm-end mt-2 mt-sm-0">
        <a href="<?= site_url('settings/transport-check-logs') ?>" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-sync-alt me-1"></i> Refresh
        </a>
        <a href="<?= site_url('all_tracking') ?>" class="btn btn-sm btn-outline-primary">
            <i class="fas fa-route me-1"></i> All Tracking
        </a>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- KPI Summary Cards -->
<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3">
        <div class="bt-stat bt-g-blue">
            <i class="fas fa-clock bt-stat-icon"></i>
            <div class="bt-stat-num"><?= number_format((int) $stats['total_runs']) ?></div>
            <div class="bt-stat-label">Total Cron Runs (Last <?= (int) $retentionDays ?>d)</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="bt-stat bt-g-green">
            <i class="fas fa-check-circle bt-stat-icon"></i>
            <div class="bt-stat-num"><?= number_format((int) $stats['ok_runs']) ?></div>
            <div class="bt-stat-label">Successful Runs</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="bt-stat bt-g-red">
            <i class="fas fa-exclamation-triangle bt-stat-icon"></i>
            <div class="bt-stat-num"><?= number_format((int) $stats['failed_runs']) ?></div>
            <div class="bt-stat-label">Runs With Errors</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="bt-stat bt-g-purple">
            <i class="far fa-calendar-check bt-stat-icon"></i>
            <div class="bt-stat-num" style="font-size:1.1rem;">
                <?= !empty($stats['last_run']) ? esc(date('d M, h:i A', strtotime($stats['last_run']))) : 'Not Run Yet' ?>
            </div>
            <div class="bt-stat-label">Last Cron Run (IST)</div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card shadow-sm mb-3">
    <div class="card-body py-2">
        <form method="get" action="<?= site_url('settings/transport-check-logs') ?>" class="row g-2 align-items-end">
            <div class="col-lg-4 col-md-5 col-sm-6">
                <label class="form-label small fw-semibold mb-1">Search</label>
                <input type="text" name="search" class="form-control form-control-sm" value="<?= esc($filters['search']) ?>" placeholder="Invoice #, LR #, transport, error...">
            </div>
            <div class="col-lg-2 col-md-3 col-sm-6">
                <label class="form-label small fw-semibold mb-1">Run Status</label>
                <select name="status" class="form-select form-select-sm no-select2">
                    <option value="">All Statuses</option>
                    <option value="success" <?= $filters['status'] === 'success' ? 'selected' : '' ?>>Success</option>
                    <option value="failed" <?= $filters['status'] === 'failed' ? 'selected' : '' ?>>Has Errors</option>
                    <option value="skipped" <?= $filters['status'] === 'skipped' ? 'selected' : '' ?>>Skipped (Off-hours / Sun)</option>
                </select>
            </div>
            <div class="col-lg-4 col-md-4 col-sm-8">
                <label class="form-label small fw-semibold mb-1">Date Range</label>
                <div class="input-group input-group-sm">
                    <input type="date" name="from_date" class="form-control" value="<?= esc($filters['from_date']) ?>">
                    <span class="input-group-text">to</span>
                    <input type="date" name="to_date" class="form-control" value="<?= esc($filters['to_date']) ?>">
                </div>
            </div>
            <div class="col-lg-2 col-md-12 col-sm-4 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary flex-fill"><i class="fas fa-filter me-1"></i> Filter</button>
                <a href="<?= site_url('settings/transport-check-logs') ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Cron Runs Table -->
<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3 class="card-title mb-0"><i class="fas fa-history me-2 text-primary"></i>Cron Execution History (<?= (int) $totalFiltered ?>)</h3>
        <span class="badge bg-light text-dark border small">Schedule: Mon–Sat Hourly &amp; Sun Every 3h (9:00 AM – 7:00 PM IST)</span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($runs)): ?>
            <div class="text-center text-muted py-5 px-3">
                <i class="far fa-file-alt fa-3x mb-2 opacity-50 d-block"></i>
                <h6 class="mb-1">No Cron Logs Found</h6>
                <p class="small mb-0">
                    Once your cPanel cron runs <code>spark tracking:sync &gt;&gt; writable/logs/tracking_cron.log 2&gt;&amp;1</code>, each hourly execution and shipment update will appear here.
                </p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover table-sm align-middle mb-0" data-no-enhance>
                    <thead class="table-light">
                        <tr>
                            <th style="width:165px;">Run Time (IST)</th>
                            <th style="width:110px;">Result</th>
                            <th style="width:190px;">Counts</th>
                            <th>Summary &amp; Shipment Details</th>
                            <th class="text-end" style="width:90px;">Raw Log</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($runs as $run): ?>
                            <?php
                                $bClass = match ($run['status']) {
                                    'success' => 'bg-success',
                                    'failed'  => 'bg-danger',
                                    'skipped' => 'bg-secondary',
                                    default   => 'bg-info text-dark',
                                };
                                $bLabel = match ($run['status']) {
                                    'success' => 'Success',
                                    'failed'  => 'Error',
                                    'skipped' => 'Skipped',
                                    default   => 'Info',
                                };
                                $rawPayload = htmlspecialchars(json_encode([
                                    'datetime' => $run['datetime'] ? date('d M Y, h:i A', strtotime($run['datetime'])) . ' IST' : '-',
                                    'status'   => $run['status'],
                                    'raw'      => implode("\n", $run['raw_lines']),
                                ]), ENT_QUOTES, 'UTF-8');
                            ?>
                            <tr class="<?= $run['status'] === 'failed' ? 'table-danger bg-opacity-25' : '' ?>">
                                <td class="text-nowrap small">
                                    <?php if (!empty($run['datetime'])): ?>
                                        <div class="fw-semibold"><?= esc(date('d M Y', strtotime($run['datetime']))) ?></div>
                                        <div class="text-muted"><?= esc(date('h:i A', strtotime($run['datetime']))) ?> IST</div>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= $bClass ?>"><?= $bLabel ?></span>
                                </td>
                                <td class="text-nowrap small">
                                    <?php if ($run['status'] === 'skipped'): ?>
                                        <span class="text-muted">Outside schedule</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-dark border">Checked: <?= (int) $run['checked'] ?></span>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">OK: <?= (int) $run['updated'] ?></span>
                                        <?php if ((int) $run['failed'] > 0): ?>
                                            <span class="badge bg-danger">Err: <?= (int) $run['failed'] ?></span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td class="small">
                                    <div class="fw-semibold text-dark"><?= esc($run['summary']) ?></div>
                                    <?php if (!empty($run['items'])): ?>
                                        <div class="mt-1 d-flex flex-column gap-1">
                                            <?php foreach ($run['items'] as $it): ?>
                                                <div class="d-flex align-items-start gap-1">
                                                    <span class="badge <?= $it['ok'] ? 'bg-success' : 'bg-danger' ?> flex-shrink-0" style="font-size:0.65rem;"><?= $it['ok'] ? 'OK' : 'ERR' ?></span>
                                                    <span>
                                                        <strong><?= esc($it['invoice']) ?></strong>
                                                        <span class="text-muted">&middot; <?= esc($it['transport']) ?></span>
                                                        <?php if ($it['lr'] !== '' && $it['lr'] !== '-'): ?>
                                                            <code class="ms-1"><?= esc($it['lr']) ?></code>
                                                        <?php endif; ?>
                                                        &mdash; <?= esc($it['detail']) ?>
                                                    </span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2 tcl-raw-btn" data-raw="<?= $rawPayload ?>">
                                        <i class="fas fa-terminal me-1"></i> Raw
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Raw Log Modal -->
<div class="modal fade" id="tclRawModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white py-2">
                <h5 class="modal-title fs-6 fw-bold"><i class="fas fa-terminal me-2"></i>Raw Cron Log &mdash; <span id="tclRawTitle"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <pre id="tclRawContent" class="bg-dark text-light p-3 rounded small mb-0" style="max-height:360px;overflow:auto;white-space:pre-wrap;word-break:break-word;"></pre>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" id="tclRawCopyBtn"><i class="far fa-copy me-1"></i> Copy</button>
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.addEventListener('click', function(e) {
        var btn = e.target.closest('.tcl-raw-btn');
        if (!btn) return;
        try {
            var d = JSON.parse(btn.getAttribute('data-raw') || '{}');
            document.getElementById('tclRawTitle').textContent = d.datetime || '';
            document.getElementById('tclRawContent').textContent = d.raw || '';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('tclRawModal')).show();
        } catch (err) {}
    });

    var cp = document.getElementById('tclRawCopyBtn');
    if (cp) {
        cp.addEventListener('click', function() {
            var txt = document.getElementById('tclRawContent').textContent || '';
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(txt).then(function() {
                    cp.innerHTML = '<i class="fas fa-check text-success me-1"></i> Copied';
                    setTimeout(function() { cp.innerHTML = '<i class="far fa-copy me-1"></i> Copy'; }, 1500);
                });
            }
        });
    }
});
</script>
<?= $this->endSection() ?>
