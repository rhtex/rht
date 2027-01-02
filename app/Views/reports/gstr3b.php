<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?>GSTR-3B Report<?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-3 align-items-center">
    <div class="col-sm-6">
        <h1 class="m-0"><i class="fas fa-file-alt text-primary me-2"></i>GSTR-3B Report</h1>
        <div class="text-muted small">Bought Note Entries (GSTR-3B Table 5 &mdash; Exempt / Non-GST Inward Supplies)</div>
    </div>
    <div class="col-sm-6 text-end d-flex flex-wrap gap-2 justify-content-sm-end mt-2 mt-sm-0">
        <?php
        $printQuery = $_GET;
        $printQuery['print'] = '1';
        $printUrl = site_url('reports/gstr3b') . '?' . http_build_query($printQuery);
        ?>
        <a href="<?= site_url('bought_notes') ?>" class="btn btn-sm btn-outline-success">
            <i class="fas fa-clipboard-list me-1"></i> Open Bought Notes
        </a>
        <a href="<?= esc($printUrl) ?>" target="_blank" class="btn btn-sm btn-outline-dark">
            <i class="fas fa-print me-1"></i> Print Report
        </a>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$fmt    = static fn($n) => '₹' . number_format((float) $n, 2);
$fmtQty = static fn($q) => rtrim(rtrim(number_format((float) $q, 2, '.', ''), '0'), '.');
$period = $filters['period'] ?? 'last_month';
$df     = $filters['date_from'] ?? '';
$dt     = $filters['date_to'] ?? '';
?>

<!-- Filters -->
<div class="card shadow-sm mb-3">
    <div class="card-body py-2">
        <form method="get" action="<?= site_url('reports/gstr3b') ?>" class="row g-2 align-items-end">
            <div class="col-lg-2 col-md-4 col-sm-6">
                <label class="form-label small fw-semibold mb-1">Period</label>
                <select name="period" id="gstr3bPeriod" class="form-select form-select-sm no-select2">
                    <?php foreach ($periodOptions as $k => $lbl): ?>
                        <option value="<?= esc($k) ?>" <?= $period === $k ? 'selected' : '' ?>><?= esc($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-4 col-sm-6">
                <label class="form-label small fw-semibold mb-1">From Date</label>
                <input type="date" name="date_from" id="gstr3bFrom" class="form-control form-control-sm" value="<?= esc($df) ?>">
            </div>
            <div class="col-lg-2 col-md-4 col-sm-6">
                <label class="form-label small fw-semibold mb-1">To Date</label>
                <input type="date" name="date_to" id="gstr3bTo" class="form-control form-control-sm" value="<?= esc($dt) ?>">
            </div>
            <div class="col-lg-3 col-md-6 col-sm-6">
                <label class="form-label small fw-semibold mb-1">Supplier</label>
                <select name="supplier" class="form-select form-select-sm select2">
                    <option value="">All Suppliers</option>
                    <?php foreach ($suppliersList as $sup): ?>
                        <option value="<?= esc($sup) ?>" <?= $supplier === $sup ? 'selected' : '' ?>><?= esc($sup) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-3 col-md-6 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-filter me-1"></i> Apply</button>
                <a href="<?= site_url('reports/gstr3b') ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Summary KPIs -->
<div class="row g-3 mb-3">
    <div class="col-xl-3 col-sm-6">
        <div class="bt-stat bt-g-green">
            <i class="fas fa-rupee-sign bt-stat-icon"></i>
            <div class="bt-stat-num"><?= $fmt($totals['amount']) ?></div>
            <div class="bt-stat-label">Total Bought Note Value (GSTR-3B Table 5)</div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="bt-stat bt-g-blue">
            <i class="fas fa-receipt bt-stat-icon"></i>
            <div class="bt-stat-num"><?= (int) $totals['count'] ?></div>
            <div class="bt-stat-label">Total Entries</div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="bt-stat bt-g-purple">
            <i class="fas fa-boxes bt-stat-icon"></i>
            <div class="bt-stat-num"><?= $fmtQty($totals['qty']) ?></div>
            <div class="bt-stat-label">Total Quantity</div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="bt-stat bt-g-amber">
            <i class="fas fa-users bt-stat-icon"></i>
            <div class="bt-stat-num"><?= (int) $totals['suppliers'] ?></div>
            <div class="bt-stat-label">Unique Suppliers</div>
        </div>
    </div>
</div>

<?php if (!empty($supplierSummary)): ?>
<!-- Supplier-wise Summary -->
<div class="card shadow-sm mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0"><i class="fas fa-layer-group text-info me-2"></i>Supplier-wise Summary</h3>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive" style="max-height:40vh;">
            <table class="table table-sm table-hover align-middle mb-0" data-no-enhance>
                <thead class="table-light" style="position:sticky;top:0;z-index:1;">
                    <tr>
                        <th style="width:45px;">#</th>
                        <th>Supplier Name</th>
                        <th class="text-end">Entries</th>
                        <th class="text-end">Total Qty</th>
                        <th class="text-end">Total Amount (₹)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $si = 0; foreach ($supplierSummary as $supName => $s): $si++; ?>
                    <tr>
                        <td class="text-muted"><?= $si ?></td>
                        <td class="fw-semibold"><?= esc($supName) ?></td>
                        <td class="text-end"><?= (int) $s['count'] ?></td>
                        <td class="text-end"><?= $fmtQty($s['qty']) ?></td>
                        <td class="text-end fw-semibold"><?= number_format((float) $s['amount'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td colspan="2" class="text-end">Total</td>
                        <td class="text-end"><?= (int) $totals['count'] ?></td>
                        <td class="text-end"><?= $fmtQty($totals['qty']) ?></td>
                        <td class="text-end text-success"><?= number_format((float) $totals['amount'], 2) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Bought Notes Entries Table -->
<div class="card shadow-sm mb-4">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <h3 class="card-title mb-0">
            <i class="fas fa-receipt text-success me-2"></i>Bought Note Entries (GSTR-3B Table 5)
            <small class="text-muted fw-normal ms-2">(<?= count($rows) ?> &middot; Qty <?= $fmtQty($totals['qty']) ?>)</small>
        </h3>
        <div class="d-flex flex-wrap gap-2 ms-auto">
            <input type="search" id="gstr3bSearch" class="form-control form-control-sm" style="width:200px;" placeholder="Search entries...">
            <button type="button" id="gstr3bCsvBtn" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-file-csv me-1"></i> CSV
            </button>
            <a href="<?= esc($printUrl) ?>" target="_blank" class="btn btn-sm btn-outline-dark">
                <i class="fas fa-print me-1"></i> Print Report
            </a>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive" style="max-height:60vh;">
            <table class="table table-hover table-sm align-middle mb-0" id="gstr3bTable" data-no-enhance>
                <thead class="table-light" style="position:sticky;top:0;z-index:1;">
                    <tr>
                        <th style="width:45px;">#</th>
                        <th>Date</th>
                        <th>Period</th>
                        <th>Supplier Name</th>
                        <th>Invoice #</th>
                        <th class="text-end">Qty</th>
                        <th class="text-end">Amount (₹)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No Bought Note entries found for this period.</td></tr>
                    <?php else: ?>
                        <?php foreach ($rows as $idx => $bn): ?>
                            <tr>
                                <td class="text-muted"><?= $idx + 1 ?></td>
                                <td><?= !empty($bn['entry_date']) ? date('d/m/Y', strtotime($bn['entry_date'])) : '-' ?></td>
                                <td><span class="badge bg-light text-dark border"><?= esc($bn['period'] ?? '-') ?></span></td>
                                <td class="fw-semibold"><?= esc($bn['supplier_name'] ?? '-') ?></td>
                                <td class="small text-muted"><?= esc($bn['invoice_no'] ?: '-') ?></td>
                                <td class="text-end"><?= $fmtQty($bn['qty'] ?? 0) ?></td>
                                <td class="text-end fw-semibold"><?= number_format((float) ($bn['amount'] ?? 0), 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <?php if (!empty($rows)): ?>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td colspan="5" class="text-end">Total Bought Notes (GSTR-3B Table 5)</td>
                        <td class="text-end"><?= $fmtQty($totals['qty']) ?></td>
                        <td class="text-end text-success"><?= number_format((float) $totals['amount'], 2) ?></td>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    var periodSel = document.getElementById('gstr3bPeriod');
    var fromInp   = document.getElementById('gstr3bFrom');
    var toInp     = document.getElementById('gstr3bTo');
    [fromInp, toInp].forEach(function (el) {
        if (!el) return;
        el.addEventListener('change', function () {
            if (periodSel) periodSel.value = 'custom';
        });
    });

    var searchInp = document.getElementById('gstr3bSearch');
    var table     = document.getElementById('gstr3bTable');
    if (searchInp && table && table.tBodies.length) {
        searchInp.addEventListener('input', function () {
            var q = searchInp.value.trim().toLowerCase();
            Array.prototype.forEach.call(table.tBodies[0].rows, function (tr) {
                if (tr.cells.length <= 1) return;
                tr.style.display = !q || tr.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
            });
        });
    }

    var csvBtn = document.getElementById('gstr3bCsvBtn');
    if (csvBtn && table) {
        csvBtn.addEventListener('click', function () {
            var esc = function (s) { s = (s || '').replace(/\s+/g, ' ').trim(); return '"' + s.replace(/"/g, '""') + '"'; };
            var lines = [];
            lines.push(Array.prototype.slice.call(table.tHead.rows[0].cells).map(function (c) { return esc(c.textContent); }).join(','));
            Array.prototype.forEach.call(table.tBodies[0].rows, function (tr) {
                if (tr.cells.length <= 1 || tr.style.display === 'none') return;
                lines.push(Array.prototype.slice.call(tr.cells).map(function (c) { return esc(c.textContent); }).join(','));
            });
            var a = document.createElement('a');
            a.href = URL.createObjectURL(new Blob(['\ufeff' + lines.join('\n')], { type: 'text/csv;charset=utf-8;' }));
            a.download = 'gstr3b_bought_notes_<?= esc($df ?: 'all') ?>_<?= esc($dt ?: 'all') ?>.csv';
            document.body.appendChild(a);
            a.click();
            a.remove();
        });
    }
})();
</script>
<?= $this->endSection() ?>
