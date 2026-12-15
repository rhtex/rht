<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-3 align-items-center">
    <div class="col-sm-7">
        <h1 class="m-0"><i class="fas fa-file-invoice text-success me-2"></i>GST Filings</h1>
        <div class="text-muted small">Track actual filed GST returns, approximate figures before filing, payments and ERP variance</div>
    </div>
    <div class="col-sm-5 text-end">
        <a href="<?= site_url('gst_filings/create') ?>" class="btn btn-success btn-sm"><i class="fas fa-plus me-1"></i> New Filing</a>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$fmt = static fn($n) => '₹' . number_format((float) $n, 2);
$statusBadge = static function (string $s): string {
    return match ($s) {
        'Filed'      => 'success',
        'Late Filed' => 'warning text-dark',
        'Nil Return' => 'info text-dark',
        'Prepared'   => 'primary',
        default      => 'secondary',
    };
};
$varDiff = $kpi['erp_compared_filed_net'] - $kpi['erp_net'];
?>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-1"></i> <?= esc(session()->getFlashdata('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-triangle me-1"></i> <?= esc(session()->getFlashdata('error')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<!-- Filters -->
<form method="get" class="card shadow-sm mb-3">
    <div class="card-body py-2">
        <div class="row g-2 align-items-end">
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1">Financial Year</label>
                <select name="fy" class="form-select form-select-sm no-select2" onchange="this.form.submit()">
                    <?php foreach ($fyList as $f): ?>
                        <option value="<?= esc($f) ?>" <?= $f === $fy ? 'selected' : '' ?>><?= esc($f) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small mb-1">Return</label>
                <select name="type" class="form-select form-select-sm no-select2" onchange="this.form.submit()">
                    <option value="">All returns</option>
                    <?php foreach ($types as $k => $label): ?>
                        <option value="<?= esc($k) ?>" <?= $k === $type ? 'selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1">Status</label>
                <select name="status" class="form-select form-select-sm no-select2" onchange="this.form.submit()">
                    <option value="">All statuses</option>
                    <?php foreach ($statuses as $s): ?>
                        <option value="<?= esc($s) ?>" <?= $s === $status ? 'selected' : '' ?>><?= esc($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <a href="<?= site_url('gst_filings') ?>" class="btn btn-sm btn-outline-secondary w-100">Reset</a>
            </div>
        </div>
    </div>
</form>

<!-- KPIs -->
<div class="row g-3 mb-3">
    <div class="col-xl col-sm-6"><div class="bt-stat bt-g-blue"><i class="fas fa-file-invoice-dollar bt-stat-icon"></i>
        <div class="bt-stat-num"><?= $fmt($kpi['output']) ?></div><div class="bt-stat-label" style="font-size:.72rem;">Output Tax Filed (3B)</div></div></div>
    <div class="col-xl col-sm-6"><div class="bt-stat bt-g-purple"><i class="fas fa-hand-holding-usd bt-stat-icon"></i>
        <div class="bt-stat-num"><?= $fmt($kpi['itc']) ?></div><div class="bt-stat-label" style="font-size:.72rem;">ITC Claimed (net of reversal)</div></div></div>
    <div class="col-xl col-sm-6"><div class="bt-stat bt-g-green"><i class="fas fa-rupee-sign bt-stat-icon"></i>
        <div class="bt-stat-num"><?= $fmt($kpi['cash']) ?></div><div class="bt-stat-label" style="font-size:.72rem;">Cash Tax Paid</div></div></div>
    <div class="col-xl col-sm-6"><div class="bt-stat bt-g-amber"><i class="fas fa-exclamation-circle bt-stat-icon"></i>
        <div class="bt-stat-num"><?= $fmt($kpi['extra']) ?></div><div class="bt-stat-label" style="font-size:.72rem;">Interest + Late Fee + Penalty</div></div></div>
    <div class="col-xl col-sm-6"><div class="bt-stat bt-g-red"><i class="fas fa-clock bt-stat-icon"></i>
        <div class="bt-stat-num"><?= (int) $kpi['pending'] ?> <small style="font-size:.6em;">(<?= (int) $kpi['overdue'] ?> overdue)</small></div><div class="bt-stat-label" style="font-size:.72rem;">Pending Filings</div></div></div>
</div>

<?php if ($kpi['erp_compared_filed_net'] != 0 || $kpi['erp_net'] != 0): ?>
<div class="alert <?= abs($varDiff) < 1 ? 'alert-success' : 'alert-warning' ?> py-2 small">
    <i class="fas fa-balance-scale me-1"></i>
    <strong>ERP vs Filed (GSTR-3B net payable, filed months only):</strong>
    ERP computed <?= $fmt($kpi['erp_net']) ?> &middot; Filed <?= $fmt($kpi['erp_compared_filed_net']) ?> &middot;
    Variance <strong class="<?= abs($varDiff) < 1 ? 'text-success' : 'text-danger' ?>"><?= ($varDiff >= 0 ? '+' : '-') . $fmt(abs($varDiff)) ?></strong>
</div>
<?php endif; ?>

<!-- Compliance calendar -->
<div class="card shadow-sm mb-3">
    <div class="card-header py-2"><strong><i class="fas fa-calendar-check text-primary me-1"></i> Monthly Compliance Calendar &mdash; FY <?= esc($fy) ?></strong></div>
    <div class="card-body p-2">
        <div class="table-responsive">
            <table class="table table-sm table-bordered text-center align-middle mb-0">
                <thead class="table-light"><tr><th class="text-start">Month</th><th>GSTR-1</th><th>GSTR-3B</th></tr></thead>
                <tbody>
                <?php foreach ($months as $m): ?>
                    <tr>
                        <td class="text-start fw-semibold"><?= esc($m['label']) ?></td>
                        <?php foreach (['GSTR-1', 'GSTR-3B'] as $rt): $e = $m[$rt]; ?>
                            <td>
                                <span class="d-md-none text-muted small me-1"><?= esc($rt) ?>:</span>
                                <?php if ($e):
                                    $filed = in_array($e['status'], ['Filed', 'Late Filed', 'Nil Return'], true);
                                    $over  = !$filed && !empty($e['due_date']) && $e['due_date'] < $today; ?>
                                    <a href="<?= site_url('gst_filings/edit/' . $e['id']) ?>" class="badge bg-<?= $over ? 'danger' : $statusBadge($e['status']) ?> text-decoration-none">
                                        <?= esc($over ? 'Overdue' : $e['status']) ?><?= $filed && $e['filed_date'] ? ' · ' . esc(date('d M', strtotime($e['filed_date']))) : '' ?>
                                    </a>
                                <?php else: ?>
                                    <a href="<?= site_url('gst_filings/create?type=' . $rt . '&period=' . $m['ym']) ?>" class="small text-muted text-decoration-none"><i class="fas fa-plus"></i> Add</a>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Filings list -->
<div class="card shadow-sm">
    <div class="card-header py-2"><strong>Filings (<?= count($rows) ?>)</strong></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Return</th><th>Period</th><th>Status</th><th>Due</th><th>Filed / ARN</th>
                    <th class="text-end">Est. Net</th><th class="text-end">Output Tax</th><th class="text-end">ITC (net)</th>
                    <th class="text-end">Net Payable</th><th class="text-end">Cash Paid</th><th class="text-end">Int+Fee</th>
                    <th class="text-end">ERP Net</th><th class="text-end">Variance</th><th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="14" class="text-center text-muted py-4">No GST filings recorded for FY <?= esc($fy) ?>. Click <strong>New Filing</strong> to add one.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r):
                $hasErp = $r['_erp'] !== null;
                $var    = $hasErp ? ($r['_net'] - $r['_erp']['net_payable']) : null; ?>
                <tr class="<?= $r['_overdue'] ? 'table-danger' : '' ?>">
                    <td class="fw-semibold"><?= esc($r['return_type']) ?></td>
                    <td><?= $r['tax_period'] ? esc(date('M Y', strtotime($r['tax_period'] . '-01'))) : 'FY ' . esc($r['financial_year']) ?></td>
                    <td><span class="badge bg-<?= $statusBadge($r['status']) ?>"><?= esc($r['status']) ?></span>
                        <?php if ($r['_overdue']): ?><span class="badge bg-danger">Overdue</span><?php endif; ?></td>
                    <td><?= $r['due_date'] ? esc(date('d M Y', strtotime($r['due_date']))) : '-' ?></td>
                    <td><?= $r['filed_date'] ? esc(date('d M Y', strtotime($r['filed_date']))) : '-' ?>
                        <?php if ($r['arn']): ?><div class="text-muted" style="font-size:.72rem;"><?= esc($r['arn']) ?></div><?php endif; ?></td>
                    <td class="text-end"><?= (float) $r['est_net_payable'] != 0 ? $fmt($r['est_net_payable']) : '-' ?></td>
                    <td class="text-end"><?= $fmt($r['_output']) ?></td>
                    <td class="text-end"><?= $fmt($r['_itc']) ?></td>
                    <td class="text-end fw-semibold"><?= $fmt($r['_net']) ?></td>
                    <td class="text-end"><?= $fmt($r['_cash']) ?></td>
                    <td class="text-end"><?= $r['_extra'] > 0 ? $fmt($r['_extra']) : '-' ?></td>
                    <td class="text-end"><?= $hasErp ? $fmt($r['_erp']['net_payable']) : '-' ?></td>
                    <td class="text-end">
                        <?php if ($hasErp && $r['_filed']): ?>
                            <span class="<?= abs($var) < 1 ? 'text-success' : 'text-danger' ?> fw-semibold"><?= ($var >= 0 ? '+' : '-') . $fmt(abs($var)) ?></span>
                        <?php else: ?>-<?php endif; ?>
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="<?= site_url('gst_filings/edit/' . $r['id']) ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fas fa-edit"></i></a>
                        <form action="<?= site_url('gst_filings/delete/' . $r['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Delete this GST filing record?');">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
