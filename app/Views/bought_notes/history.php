<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-3 align-items-center">
    <div class="col-sm-8">
        <h1 class="m-0"><i class="fas fa-clipboard-list text-info me-2"></i>Bought Note &mdash; View / History</h1>
        <div class="text-muted small">Read-only register for saved months</div>
    </div>
    <div class="col-sm-4 text-end">
        <a href="<?= site_url('bought_notes/manage' . ($period !== 'all' ? '?period=' . $period : '')) ?>" class="btn btn-sm btn-primary">
            <i class="fas fa-edit me-1"></i> Add / Manage
        </a>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?= view('bought_notes/_tabs', ['activeTab' => $activeTab, 'period' => $period !== 'all' ? $period : '']) ?>

<?php
$isAll       = ($period === 'all');
$curY        = $isAll ? (int) date('Y') : (int) substr($period, 0, 4);
$curM        = $isAll ? 'all' : substr($period, 5, 2);
$periodLabel = $isAll ? 'All Months' : date('F Y', strtotime($period . '-01'));
$qtyFmt      = static fn($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ','), '0'), '.') ?: '0';
?>

<!-- Quick Saved Months Bar -->
<?php if (!empty($savedMonths)): ?>
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2 d-flex flex-wrap align-items-center gap-2">
        <span class="small fw-semibold text-muted me-1"><i class="fas fa-calendar-alt me-1"></i>Saved Months:</span>
        <a href="<?= site_url('bought_notes/history?period=all') ?>" class="btn btn-sm <?= $isAll ? 'btn-primary' : 'btn-outline-primary' ?>">
            All Months
        </a>
        <?php foreach ($savedMonths as $sm): ?>
            <a href="<?= site_url('bought_notes/history?period=' . $sm['period']) ?>"
               class="btn btn-sm <?= $period === $sm['period'] ? 'btn-primary' : 'btn-outline-secondary' ?>">
                <?= esc(date('M Y', strtotime($sm['period'] . '-01'))) ?>
                <span class="badge <?= $period === $sm['period'] ? 'bg-white text-primary' : 'bg-light text-dark border' ?> ms-1"><?= (int) $sm['cnt'] ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-white py-2">
        <form method="get" action="<?= site_url('bought_notes/history') ?>" class="row g-2 align-items-end">
            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold mb-1" for="bnhMonth">Month</label>
                <select name="month" id="bnhMonth" class="form-select form-select-sm no-select2" onchange="this.form.submit()">
                    <option value="all" <?= $curM === 'all' ? 'selected' : '' ?>>All Months</option>
                    <?php for ($m = 1; $m <= 12; $m++): $mv = sprintf('%02d', $m); ?>
                        <option value="<?= $mv ?>" <?= $mv === $curM ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold mb-1" for="bnhYear">Year</label>
                <select name="year" id="bnhYear" class="form-select form-select-sm no-select2" onchange="this.form.submit()">
                    <?php $nowY = (int) date('Y'); for ($y = $nowY - 5; $y <= $nowY + 2; $y++): ?>
                        <option value="<?= $y ?>" <?= $y === $curY ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-12 col-md-6 d-flex flex-wrap gap-2 justify-content-md-end">
                <a href="<?= site_url('bought_notes/print?period=' . $period) ?>" target="_blank" class="btn btn-sm btn-outline-dark">
                    <i class="fas fa-print me-1"></i> Print / PDF
                </a>
                <a href="<?= site_url('bought_notes/export-csv?period=' . $period) ?>" class="btn btn-sm btn-outline-success">
                    <i class="fas fa-file-csv me-1"></i> Download CSV
                </a>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>S.no</th>
                    <th>Date</th>
                    <th>Inv No</th>
                    <th>Name</th>
                    <th class="text-end">Qty</th>
                    <th class="text-end">Amount (&#8377;)</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($entries)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No saved entries for <?= esc($periodLabel) ?>.</td></tr>
                <?php else: ?>
                    <?php foreach ($entries as $idx => $e): ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td><?= esc(date('d-m-Y', strtotime($e['entry_date']))) ?></td>
                            <td><?= esc($e['invoice_no']) ?></td>
                            <td class="fw-semibold"><?= esc($e['supplier_name']) ?></td>
                            <td class="text-end"><?= esc($qtyFmt($e['qty'])) ?></td>
                            <td class="text-end fw-semibold">&#8377;<?= number_format((float) $e['amount'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot class="table-light fw-bold">
                <tr>
                    <td colspan="4" class="text-end">TOTAL</td>
                    <td class="text-end"><?= esc($qtyFmt($totalQty)) ?></td>
                    <td class="text-end text-success">&#8377;<?= number_format($totalAmt, 2) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<?php if (!$isAll && !empty($prevEntries)): ?>
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
        <strong><i class="fas fa-history text-secondary me-1"></i> Previous Months Entries (<?= count($prevEntries) ?>)</strong>
        <a href="<?= site_url('bought_notes/history?period=all') ?>" class="btn btn-xs btn-sm btn-outline-primary py-0 px-2">View All Combined</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>S.no</th>
                    <th>Month</th>
                    <th>Date</th>
                    <th>Inv No</th>
                    <th>Name</th>
                    <th class="text-end">Qty</th>
                    <th class="text-end">Amount (&#8377;)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($prevEntries as $idx => $e): ?>
                    <tr>
                        <td><?= $idx + 1 ?></td>
                        <td><a href="<?= site_url('bought_notes/history?period=' . $e['period']) ?>" class="badge bg-light text-primary border text-decoration-none"><?= esc(date('M Y', strtotime($e['period'] . '-01'))) ?></a></td>
                        <td><?= esc(date('d-m-Y', strtotime($e['entry_date']))) ?></td>
                        <td><?= esc($e['invoice_no']) ?></td>
                        <td class="fw-semibold"><?= esc($e['supplier_name']) ?></td>
                        <td class="text-end"><?= esc($qtyFmt($e['qty'])) ?></td>
                        <td class="text-end fw-semibold">&#8377;<?= number_format((float) $e['amount'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot class="table-light fw-bold">
                <tr>
                    <td colspan="5" class="text-end">PREVIOUS MONTHS TOTAL</td>
                    <td class="text-end"><?= esc($qtyFmt($prevQty)) ?></td>
                    <td class="text-end text-success">&#8377;<?= number_format($prevAmt, 2) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
