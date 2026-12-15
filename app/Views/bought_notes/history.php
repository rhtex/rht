<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-3 align-items-center">
    <div class="col-sm-8">
        <h1 class="m-0"><i class="fas fa-clipboard-list text-info me-2"></i>Bought Note &mdash; View / History</h1>
        <div class="text-muted small">Monthly-wise summary by Financial Year</div>
    </div>
    <div class="col-sm-4 text-end">
        <a href="<?= site_url('bought_notes/manage' . ($viewPeriod !== '' ? '?period=' . $viewPeriod : '')) ?>" class="btn btn-sm btn-primary">
            <i class="fas fa-plus me-1"></i> Add / Manage
        </a>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?= view('bought_notes/_tabs', ['activeTab' => $activeTab]) ?>

<?php
$qtyFmt = static fn($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ','), '0'), '.') ?: '0';
?>

<!-- Financial Year Filter -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex flex-wrap gap-1 align-items-center">
            <span class="small fw-semibold text-muted me-1"><i class="fas fa-filter me-1"></i>Period:</span>
            <a href="<?= site_url('bought_notes/history?fy=' . $currentFy) ?>" class="btn btn-sm <?= $fy === $currentFy ? 'btn-primary' : 'btn-outline-primary' ?>">
                This FY (<?= esc($currentFy) ?>)
            </a>
            <a href="<?= site_url('bought_notes/history?fy=' . $lastFy) ?>" class="btn btn-sm <?= $fy === $lastFy ? 'btn-primary' : 'btn-outline-primary' ?>">
                Last FY (<?= esc($lastFy) ?>)
            </a>
            <a href="<?= site_url('bought_notes/history?fy=all') ?>" class="btn btn-sm <?= $fy === 'all' ? 'btn-primary' : 'btn-outline-secondary' ?>">
                All Time
            </a>
        </div>
        <form method="get" action="<?= site_url('bought_notes/history') ?>" class="d-flex align-items-center gap-2">
            <label for="bnhFy" class="small text-muted mb-0 text-nowrap">Financial Year:</label>
            <select name="fy" id="bnhFy" class="form-select form-select-sm no-select2" style="width:auto;" onchange="this.form.submit()">
                <?php foreach ($fyList as $f): ?>
                    <option value="<?= esc($f) ?>" <?= $f === $fy ? 'selected' : '' ?>>FY <?= esc($f) ?></option>
                <?php endforeach; ?>
                <option value="all" <?= $fy === 'all' ? 'selected' : '' ?>>All Time</option>
            </select>
        </form>
    </div>
</div>

<!-- Monthly-wise Summary List -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bn-card-header bn-hdr-1 py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <strong><i class="fas fa-calendar-alt text-primary me-1"></i> Monthly-wise List &mdash; <?= esc($fyLabel) ?> (<?= count($savedMonths) ?>)</strong>
    </div>

    <!-- Mobile Monthly Cards -->
    <div class="erp-mobile-list p-2">
        <?php if (empty($savedMonths)): ?>
            <div class="text-center text-muted py-4 small">No Bought Note entries found for <?= esc($fyLabel) ?>.</div>
        <?php else: ?>
            <?php
                $mSumBills = 0; $mSumQty = 0.0; $mSumAmt = 0.0;
                foreach ($savedMonths as $sm):
                    $mSumBills += (int) $sm['cnt'];
                    $mSumQty   += (float) $sm['total_qty'];
                    $mSumAmt   += (float) $sm['total_amt'];
                    $isCur = ($viewPeriod === $sm['period']);
            ?>
                <div class="card mb-2 border shadow-sm <?= $isCur ? 'border-primary' : '' ?>">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold"><?= esc(date('F Y', strtotime($sm['period'] . '-01'))) ?></span>
                            <span class="badge bg-primary-subtle text-primary-emphasis border"><?= (int) $sm['cnt'] ?> Bills</span>
                        </div>
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">Qty: <strong><?= esc($qtyFmt($sm['total_qty'])) ?></strong></span>
                            <span class="fw-bold text-success">&#8377;<?= number_format((float) $sm['total_amt'], 2) ?></span>
                        </div>
                        <div class="d-flex flex-wrap gap-1 pt-2 border-top">
                            <a href="<?= site_url('bought_notes/history?fy=' . $fy . '&view=' . $sm['period']) ?>" class="btn btn-sm <?= $isCur ? 'btn-primary' : 'btn-outline-primary' ?> flex-fill">
                                <i class="fas fa-eye me-1"></i> View
                            </a>
                            <a href="<?= site_url('bought_notes/print?period=' . $sm['period']) ?>" target="_blank" class="btn btn-sm btn-outline-dark flex-fill">
                                <i class="fas fa-print me-1"></i> Print
                            </a>
                            <a href="<?= site_url('bought_notes/export-csv?period=' . $sm['period']) ?>" class="btn btn-sm btn-outline-success flex-fill">
                                <i class="fas fa-file-csv me-1"></i> CSV
                            </a>
                            <a href="<?= site_url('bought_notes/manage?period=' . $sm['period']) ?>" class="btn btn-sm btn-outline-secondary">
                                <i class="fas fa-edit"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <div class="alert alert-light border d-flex justify-content-between align-items-center mb-0 fw-bold small">
                <span>TOTAL (<?= $mSumBills ?>)</span>
                <span>Qty: <?= esc($qtyFmt($mSumQty)) ?> &middot; <span class="text-success">&#8377;<?= number_format($mSumAmt, 2) ?></span></span>
            </div>
        <?php endif; ?>
    </div>

    <!-- Desktop Table -->
    <div class="erp-desktop-wrap table-responsive">
        <table class="table table-hover align-middle mb-0 small" data-no-enhance>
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
                    <tr><td colspan="6" class="text-center text-muted py-4">No Bought Note entries found for <?= esc($fyLabel) ?>.</td></tr>
                <?php else: ?>
                    <?php
                        $sumBills = 0; $sumQty = 0.0; $sumAmt = 0.0;
                        foreach ($savedMonths as $idx => $sm):
                            $sumBills += (int) $sm['cnt'];
                            $sumQty   += (float) $sm['total_qty'];
                            $sumAmt   += (float) $sm['total_amt'];
                            $isCur = ($viewPeriod === $sm['period']);
                    ?>
                        <tr class="<?= $isCur ? 'table-primary' : '' ?>">
                            <td><?= $idx + 1 ?></td>
                            <td class="fw-semibold"><?= esc(date('F Y', strtotime($sm['period'] . '-01'))) ?></td>
                            <td class="text-end"><?= (int) $sm['cnt'] ?></td>
                            <td class="text-end"><?= esc($qtyFmt($sm['total_qty'])) ?></td>
                            <td class="text-end fw-semibold">&#8377;<?= number_format((float) $sm['total_amt'], 2) ?></td>
                            <td class="text-end text-nowrap">
                                <a href="<?= site_url('bought_notes/history?fy=' . $fy . '&view=' . $sm['period']) ?>" class="btn btn-sm <?= $isCur ? 'btn-primary' : 'btn-outline-primary' ?>">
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
                    <td colspan="2" class="text-end">TOTAL (<?= esc($fyLabel) ?>)</td>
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

<!-- Selected Month Entries (only shown when clicking View on a month) -->
<?php if ($viewPeriod !== ''): ?>
<?php $viewLabel = date('F Y', strtotime($viewPeriod . '-01')); ?>
<div class="card border-0 shadow-sm">
    <div class="card-header bn-card-header bn-hdr-2 py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <strong><?= esc($viewLabel) ?> &mdash; Entries (<?= count($entries) ?>)</strong>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= site_url('bought_notes/print?period=' . $viewPeriod) ?>" target="_blank" class="btn btn-sm btn-outline-dark">
                <i class="fas fa-print me-1"></i> Print / PDF
            </a>
            <a href="<?= site_url('bought_notes/export-csv?period=' . $viewPeriod) ?>" class="btn btn-sm btn-outline-success">
                <i class="fas fa-file-csv me-1"></i> Download CSV
            </a>
            <a href="<?= site_url('bought_notes/history?fy=' . $fy) ?>" class="btn btn-sm btn-outline-secondary">
                Close View
            </a>
        </div>
    </div>

    <!-- Mobile Selected Month Cards -->
    <div class="erp-mobile-list p-2">
        <?php if (empty($entries)): ?>
            <div class="text-center text-muted py-4 small">No saved entries for <?= esc($viewLabel) ?>.</div>
        <?php else: ?>
            <?php foreach ($entries as $idx => $e): ?>
                <div class="card mb-2 border shadow-sm">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="badge bg-light text-dark border">#<?= $idx + 1 ?> &middot; Inv <?= esc($e['invoice_no']) ?></span>
                            <span class="small text-muted"><?= esc(date('d-m-Y', strtotime($e['entry_date']))) ?></span>
                        </div>
                        <div class="fw-bold mb-1"><?= esc($e['supplier_name']) ?></div>
                        <div class="d-flex justify-content-between small">
                            <span class="text-muted">Qty: <strong><?= esc($qtyFmt($e['qty'])) ?></strong></span>
                            <span class="fw-bold text-success">&#8377;<?= number_format((float) $e['amount'], 2) ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <div class="alert alert-light border d-flex justify-content-between align-items-center mb-0 fw-bold small">
                <span>TOTAL</span>
                <span>Qty: <?= esc($qtyFmt($totalQty)) ?> &middot; <span class="text-success">&#8377;<?= number_format($totalAmt, 2) ?></span></span>
            </div>
        <?php endif; ?>
    </div>

    <!-- Desktop Table -->
    <div class="erp-desktop-wrap table-responsive">
        <table class="table table-hover align-middle mb-0 small" data-no-enhance>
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
                    <tr><td colspan="6" class="text-center text-muted py-4">No saved entries for <?= esc($viewLabel) ?>.</td></tr>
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
