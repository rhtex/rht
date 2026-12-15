<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-3 align-items-center">
    <div class="col-sm-8">
        <h1 class="m-0"><i class="fas fa-clipboard-list text-info me-2"></i>Bought Note &mdash; View / History</h1>
        <div class="text-muted small">Monthly-wise summary and register viewer</div>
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

<!-- Monthly-wise Summary List -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <strong><i class="fas fa-calendar-alt text-primary me-1"></i> Monthly-wise List (<?= count($savedMonths) ?>)</strong>
        <form method="get" action="<?= site_url('bought_notes/history') ?>" class="d-flex flex-wrap gap-2 align-items-center">
            <select name="month" class="form-select form-select-sm no-select2" style="width:auto;" onchange="this.form.submit()">
                <option value="all" <?= $curM === 'all' ? 'selected' : '' ?>>All Months (Summary)</option>
                <?php for ($m = 1; $m <= 12; $m++): $mv = sprintf('%02d', $m); ?>
                    <option value="<?= $mv ?>" <?= $mv === $curM ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option>
                <?php endfor; ?>
            </select>
            <select name="year" class="form-select form-select-sm no-select2" style="width:auto;" onchange="this.form.submit()">
                <?php $nowY = (int) date('Y'); for ($y = $nowY - 5; $y <= $nowY + 2; $y++): ?>
                    <option value="<?= $y ?>" <?= $y === $curY ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Month</th>
                    <th class="text-end">Bills</th>
                    <th class="text-end">Total Qty</th>
                    <th class="text-end">Total Amount (&#8377;)</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($savedMonths)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No saved Bought Note months yet.</td></tr>
                <?php else: ?>
                    <?php
                        $sumBills = 0; $sumQty = 0.0; $sumAmt = 0.0;
                        foreach ($savedMonths as $idx => $sm):
                            $sumBills += (int) $sm['cnt'];
                            $sumQty   += (float) $sm['total_qty'];
                            $sumAmt   += (float) $sm['total_amt'];
                            $isCur = ($period === $sm['period']);
                    ?>
                        <tr class="<?= $isCur ? 'table-primary' : '' ?>">
                            <td><?= $idx + 1 ?></td>
                            <td class="fw-semibold"><?= esc(date('F Y', strtotime($sm['period'] . '-01'))) ?></td>
                            <td class="text-end"><?= (int) $sm['cnt'] ?></td>
                            <td class="text-end"><?= esc($qtyFmt($sm['total_qty'])) ?></td>
                            <td class="text-end fw-semibold">&#8377;<?= number_format((float) $sm['total_amt'], 2) ?></td>
                            <td class="text-end text-nowrap">
                                <a href="<?= site_url('bought_notes/history?period=' . $sm['period']) ?>" class="btn btn-sm <?= $isCur ? 'btn-primary' : 'btn-outline-primary' ?>">
                                    <i class="fas fa-eye me-1"></i> View
                                </a>
                                <a href="<?= site_url('bought_notes/print?period=' . $sm['period']) ?>" target="_blank" class="btn btn-sm btn-outline-dark" title="Print / PDF">
                                    <i class="fas fa-print me-1"></i> Print
                                </a>
                                <a href="<?= site_url('bought_notes/export-csv?period=' . $sm['period']) ?>" class="btn btn-sm btn-outline-success" title="Download CSV">
                                    <i class="fas fa-file-csv me-1"></i> CSV
                                </a>
                                <a href="<?= site_url('bought_notes/manage?period=' . $sm['period']) ?>" class="btn btn-sm btn-outline-secondary" title="Manage">
                                    <i class="fas fa-edit"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <?php if (!empty($savedMonths)): ?>
            <tfoot class="table-light fw-bold">
                <tr>
                    <td colspan="2" class="text-end">ALL MONTHS TOTAL</td>
                    <td class="text-end"><?= $sumBills ?></td>
                    <td class="text-end"><?= esc($qtyFmt($sumQty)) ?></td>
                    <td class="text-end text-success">&#8377;<?= number_format($sumAmt, 2) ?></td>
                    <td></td>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>

<!-- Selected Month Entries (only shown when a specific month is selected) -->
<?php if (!$isAll): ?>
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <strong><?= esc($periodLabel) ?> &mdash; Entries (<?= count($entries) ?>)</strong>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= site_url('bought_notes/print?period=' . $period) ?>" target="_blank" class="btn btn-sm btn-outline-dark">
                <i class="fas fa-print me-1"></i> Print / PDF
            </a>
            <a href="<?= site_url('bought_notes/export-csv?period=' . $period) ?>" class="btn btn-sm btn-outline-success">
                <i class="fas fa-file-csv me-1"></i> Download CSV
            </a>
            <a href="<?= site_url('bought_notes/history?period=all') ?>" class="btn btn-sm btn-outline-secondary">
                Close View
            </a>
        </div>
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
                    <tr><td colspan="6" class="text-center text-muted py-4">No saved entries for <?= esc($periodLabel) ?>. Click <strong>View</strong> on any month above.</td></tr>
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
<?php endif; ?>
<?= $this->endSection() ?>
