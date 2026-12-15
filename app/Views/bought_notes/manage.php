<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-3 align-items-center">
    <div class="col-sm-8">
        <h1 class="m-0"><i class="fas fa-clipboard-list text-info me-2"></i>Bought Note &mdash; Add / Manage</h1>
        <div class="text-muted small">Enter procurement bills saved directly in the database</div>
    </div>
    <div class="col-sm-4 text-end">
        <a href="<?= site_url('bought_notes/history?period=' . $period) ?>" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-history me-1"></i> View History
        </a>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?= view('bought_notes/_tabs', ['activeTab' => $activeTab, 'period' => $period]) ?>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-1"></i> <?= esc(session()->getFlashdata('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-triangle me-1"></i> <?= esc(session()->getFlashdata('error')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<?php
$curY = (int) substr($period, 0, 4);
$curM = substr($period, 5, 2);
$periodLabel = date('F Y', strtotime($period . '-01'));
$qtyFmt = static fn($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ','), '0'), '.') ?: '0';
$defaultDate = ($period === date('Y-m')) ? date('Y-m-d') : ($period . '-01');
?>

<!-- 1. Select Month and Year -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bn-card-header bn-hdr-1 py-2"><strong>1. Select Month and Year</strong></div>
    <div class="card-body">
        <form method="get" action="<?= site_url('bought_notes/manage') ?>" class="row g-2 align-items-end">
            <div class="col-6 col-md-4">
                <label class="form-label small fw-semibold mb-1" for="bnMonth">Month</label>
                <select name="month" id="bnMonth" class="form-select form-select-sm no-select2" onchange="this.form.submit()">
                    <?php for ($m = 1; $m <= 12; $m++): $mv = sprintf('%02d', $m); ?>
                        <option value="<?= $mv ?>" <?= $mv === $curM ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-6 col-md-4">
                <label class="form-label small fw-semibold mb-1" for="bnYear">Year</label>
                <select name="year" id="bnYear" class="form-select form-select-sm no-select2" onchange="this.form.submit()">
                    <?php $nowY = (int) date('Y'); for ($y = $nowY - 5; $y <= $nowY + 2; $y++): ?>
                        <option value="<?= $y ?>" <?= $y === $curY ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-12 col-md-4 text-md-end">
                <span class="badge bg-primary-subtle text-primary-emphasis border px-3 py-2">Active Period: <?= esc($periodLabel) ?></span>
            </div>
        </form>
    </div>
</div>

<!-- 2. Add Procurement Bill -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bn-card-header bn-hdr-2 py-2"><strong>2. Add Procurement Bill</strong></div>
    <div class="card-body">
        <form action="<?= site_url('bought_notes/store') ?>" method="post">
            <?= csrf_field() ?>
            <div class="row g-2 align-items-end">
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1" for="bnDate">Date</label>
                    <input type="date" name="entry_date" id="bnDate" class="form-control form-control-sm" value="<?= esc(old('entry_date', $defaultDate)) ?>" required>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1" for="bnInv">Inv No</label>
                    <input type="text" name="invoice_no" id="bnInv" class="form-control form-control-sm" placeholder="No." maxlength="60" value="<?= esc(old('invoice_no', $nextInvNo ?? '1')) ?>" required>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold mb-1" for="bnName">Name</label>
                    <input type="text" name="supplier_name" id="bnName" class="form-control form-control-sm" placeholder="Supplier name" maxlength="180" list="bnSuggestions" value="<?= esc(old('supplier_name')) ?>" required>
                    <datalist id="bnSuggestions">
                        <?php foreach ($suggestions as $s): ?>
                            <option value="<?= esc($s) ?>"></option>
                        <?php endforeach; ?>
                    </datalist>
                </div>
                <div class="col-6 col-md-1">
                    <label class="form-label small fw-semibold mb-1" for="bnQty">Qty</label>
                    <input type="number" step="any" min="0" name="qty" id="bnQty" class="form-control form-control-sm" placeholder="0" value="<?= esc(old('qty')) ?>" required>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1" for="bnAmount">Amount (&#8377;)</label>
                    <input type="number" step="0.01" min="0" name="amount" id="bnAmount" class="form-control form-control-sm" placeholder="0.00" value="<?= esc(old('amount')) ?>" required>
                </div>
                <div class="col-12 col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100"><i class="fas fa-plus me-1"></i> Add Entry</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- 3. Register Table -->
<div class="card border-0 shadow-sm">
    <div class="card-header bn-card-header bn-hdr-3 py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <strong>Procurement Bills &mdash; <?= esc($periodLabel) ?> (<?= count($entries) ?>)</strong>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= site_url('bought_notes/print?period=' . $period) ?>" target="_blank" class="btn btn-sm btn-outline-dark">
                <i class="fas fa-print me-1"></i> Print
            </a>
            <a href="<?= site_url('bought_notes/export-csv?period=' . $period) ?>" class="btn btn-sm btn-outline-success">
                <i class="fas fa-file-csv me-1"></i> Download CSV
            </a>
            <a href="<?= site_url('bought_notes/export-txt?period=' . $period) ?>" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-file-alt me-1"></i> Download TXT
            </a>
            <form action="<?= site_url('bought_notes/import-csv') ?>" method="post" enctype="multipart/form-data" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="period" value="<?= esc($period) ?>">
                <input type="file" name="csv_file" id="bnImportFile" accept=".csv,text/csv" hidden onchange="if(this.files.length) this.form.submit();">
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="document.getElementById('bnImportFile').click();">
                    <i class="fas fa-upload me-1"></i> Import CSV
                </button>
            </form>
            <?php if (!empty($entries)): ?>
            <form action="<?= site_url('bought_notes/clear-period') ?>" method="post" class="d-inline" onsubmit="return confirm('Delete ALL entries for <?= esc($periodLabel) ?>?');">
                <?= csrf_field() ?>
                <input type="hidden" name="period" value="<?= esc($period) ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash-alt me-1"></i> Clear Period</button>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Mobile Cards -->
    <div class="erp-mobile-list p-2">
        <?php if (empty($entries)): ?>
            <div class="text-center text-muted py-4 small">No entries for <?= esc($periodLabel) ?>. Add one above or import a CSV.</div>
        <?php else: ?>
            <?php foreach ($entries as $idx => $e): ?>
                <div class="card mb-2 border shadow-sm">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="badge bg-light text-dark border">#<?= $idx + 1 ?> &middot; Inv <?= esc($e['invoice_no']) ?></span>
                            <span class="small text-muted"><?= esc(date('d-m-Y', strtotime($e['entry_date']))) ?></span>
                        </div>
                        <div class="fw-bold mb-2"><?= esc($e['supplier_name']) ?></div>
                        <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                            <div>
                                <span class="small text-muted me-2">Qty: <strong><?= esc($qtyFmt($e['qty'])) ?></strong></span>
                                <span class="fw-bold text-success">&#8377;<?= number_format((float) $e['amount'], 2) ?></span>
                            </div>
                            <div class="d-flex gap-1">
                                <button type="button" class="btn btn-sm btn-outline-primary bn-edit-btn"
                                    data-id="<?= (int) $e['id'] ?>"
                                    data-date="<?= esc($e['entry_date']) ?>"
                                    data-inv="<?= esc($e['invoice_no']) ?>"
                                    data-name="<?= esc($e['supplier_name']) ?>"
                                    data-qty="<?= esc((string) $e['qty']) ?>"
                                    data-amount="<?= esc(number_format((float) $e['amount'], 2, '.', '')) ?>">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form action="<?= site_url('bought_notes/delete/' . $e['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Delete this entry?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <div class="alert alert-light border d-flex justify-content-between align-items-center mb-0 fw-bold small">
                <span>TOTAL (<?= count($entries) ?>)</span>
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
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($entries)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No entries for <?= esc($periodLabel) ?>. Add one above or import a CSV.</td></tr>
                <?php else: ?>
                    <?php foreach ($entries as $idx => $e): ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td><?= esc(date('d-m-Y', strtotime($e['entry_date']))) ?></td>
                            <td><?= esc($e['invoice_no']) ?></td>
                            <td class="fw-semibold"><?= esc($e['supplier_name']) ?></td>
                            <td class="text-end"><?= esc($qtyFmt($e['qty'])) ?></td>
                            <td class="text-end fw-semibold">&#8377;<?= number_format((float) $e['amount'], 2) ?></td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary bn-edit-btn"
                                    data-id="<?= (int) $e['id'] ?>"
                                    data-date="<?= esc($e['entry_date']) ?>"
                                    data-inv="<?= esc($e['invoice_no']) ?>"
                                    data-name="<?= esc($e['supplier_name']) ?>"
                                    data-qty="<?= esc((string) $e['qty']) ?>"
                                    data-amount="<?= esc(number_format((float) $e['amount'], 2, '.', '')) ?>"
                                    title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form action="<?= site_url('bought_notes/delete/' . $e['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Delete this entry?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot class="table-light fw-bold">
                <tr>
                    <td colspan="4" class="text-end">TOTAL</td>
                    <td class="text-end"><?= esc($qtyFmt($totalQty)) ?></td>
                    <td class="text-end text-success">&#8377;<?= number_format($totalAmt, 2) ?></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<!-- Edit Entry Modal -->
<div class="modal fade" id="bnEditModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" id="bnEditForm" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header py-2">
                <h5 class="modal-title fs-6 fw-bold">Edit Bought Note Entry</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-6">
                    <label class="form-label small fw-semibold mb-1">Date</label>
                    <input type="date" name="entry_date" id="bnEditDate" class="form-control form-control-sm" required>
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold mb-1">Inv No</label>
                    <input type="text" name="invoice_no" id="bnEditInv" class="form-control form-control-sm" required>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold mb-1">Name</label>
                    <input type="text" name="supplier_name" id="bnEditName" class="form-control form-control-sm" list="bnSuggestions" required>
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold mb-1">Qty</label>
                    <input type="number" step="any" min="0" name="qty" id="bnEditQty" class="form-control form-control-sm" required>
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold mb-1">Amount (&#8377;)</label>
                    <input type="number" step="0.01" min="0" name="amount" id="bnEditAmount" class="form-control form-control-sm" required>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('click', function(e) {
    const btn = e.target.closest('.bn-edit-btn');
    if (!btn) return;
    document.getElementById('bnEditForm').action = '<?= site_url('bought_notes/update') ?>/' + btn.dataset.id;
    document.getElementById('bnEditDate').value   = btn.dataset.date || '';
    document.getElementById('bnEditInv').value    = btn.dataset.inv || '';
    document.getElementById('bnEditName').value   = btn.dataset.name || '';
    document.getElementById('bnEditQty').value    = btn.dataset.qty || '';
    document.getElementById('bnEditAmount').value = btn.dataset.amount || '';
    bootstrap.Modal.getOrCreateInstance(document.getElementById('bnEditModal')).show();
});
</script>
<?= $this->endSection() ?>
