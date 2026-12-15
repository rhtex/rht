<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-3 align-items-center">
    <div class="col-sm-8">
        <h1 class="m-0"><i class="fas fa-clipboard-list text-info me-2"></i>Bought Note</h1>
        <div class="text-muted small">Procurement overview &amp; monthly register</div>
    </div>
    <div class="col-sm-4 text-end">
        <a href="<?= site_url('bought_notes/manage') ?>" class="btn btn-primary btn-sm">
            <i class="fas fa-plus me-1"></i> Add Entry
        </a>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?= view('bought_notes/_tabs', ['activeTab' => $activeTab]) ?>

<?php
$fmt = static fn($n) => '&#8377;' . number_format((float) $n, 2);
$qtyFmt = static fn($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ','), '0'), '.');
?>

<!-- Financial Year Filter -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex flex-wrap gap-1 align-items-center">
            <span class="small fw-semibold text-muted me-1"><i class="fas fa-filter me-1"></i>Period:</span>
            <a href="<?= site_url('bought_notes?fy=' . $currentFy) ?>" class="btn btn-sm <?= $fy === $currentFy ? 'btn-primary' : 'btn-outline-primary' ?>">
                This FY (<?= esc($currentFy) ?>)
            </a>
            <a href="<?= site_url('bought_notes?fy=' . $lastFy) ?>" class="btn btn-sm <?= $fy === $lastFy ? 'btn-primary' : 'btn-outline-primary' ?>">
                Last FY (<?= esc($lastFy) ?>)
            </a>
            <a href="<?= site_url('bought_notes?fy=all') ?>" class="btn btn-sm <?= $fy === 'all' ? 'btn-primary' : 'btn-outline-secondary' ?>">
                All Time
            </a>
        </div>
        <form method="get" action="<?= site_url('bought_notes') ?>" class="d-flex align-items-center gap-2">
            <label for="bnDashFy" class="small text-muted mb-0 text-nowrap">Financial Year:</label>
            <select name="fy" id="bnDashFy" class="form-select form-select-sm no-select2" style="width: auto;" onchange="this.form.submit()">
                <?php foreach ($fyList as $f): ?>
                    <option value="<?= esc($f) ?>" <?= $f === $fy ? 'selected' : '' ?>>FY <?= esc($f) ?></option>
                <?php endforeach; ?>
                <option value="all" <?= $fy === 'all' ? 'selected' : '' ?>>All Time</option>
            </select>
        </form>
    </div>
</div>

<!-- KPIs -->
<div class="row g-3 mb-3">
    <div class="col-xl-3 col-sm-6">
        <div class="bt-stat bt-g-blue">
            <i class="fas fa-rupee-sign bt-stat-icon"></i>
            <div class="bt-stat-num"><?= $fmt($totals['total_amount'] ?? 0) ?></div>
            <div class="bt-stat-label" style="font-size:.72rem;">Total Amount (<?= esc($fyLabel) ?>)</div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="bt-stat bt-g-green">
            <i class="fas fa-cubes bt-stat-icon"></i>
            <div class="bt-stat-num"><?= esc($qtyFmt($totals['total_qty'] ?? 0) ?: '0') ?></div>
            <div class="bt-stat-label" style="font-size:.72rem;">Total Qty (<?= esc($fyLabel) ?>)</div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="bt-stat bt-g-amber">
            <i class="fas fa-receipt bt-stat-icon"></i>
            <div class="bt-stat-num"><?= number_format((int) ($totals['total_bills'] ?? 0)) ?></div>
            <div class="bt-stat-label" style="font-size:.72rem;">Bills Recorded (<?= esc($fyLabel) ?>)</div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="bt-stat bt-g-purple">
            <i class="fas fa-users bt-stat-icon"></i>
            <div class="bt-stat-num"><?= number_format((int) ($totals['total_suppliers'] ?? 0)) ?></div>
            <div class="bt-stat-label" style="font-size:.72rem;">Unique Suppliers (<?= esc($fyLabel) ?>)</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bn-card-header bn-hdr-1 py-2"><strong>Monthly Procurement Amount</strong></div>
            <div class="card-body"><div style="position:relative; height:260px;"><canvas id="bnChartMonthly"></canvas></div></div>
        </div>
    </div>
    <div class="col-12 col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bn-card-header bn-hdr-2 py-2"><strong>Top Suppliers by Amount</strong></div>
            <div class="card-body"><div style="position:relative; height:260px;"><canvas id="bnChartSuppliers"></canvas></div></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bn-card-header bn-hdr-3 py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <strong>Monthly Bill Count</strong>
                <div class="d-flex flex-wrap gap-1 align-items-center">
                    <select id="bnCountSupplierFilter" class="form-select form-select-sm no-select2" style="width:auto; max-width:160px;">
                        <option value="">All Suppliers</option>
                    </select>
                    <?php if (!empty($fyMonths)): ?>
                    <select id="bnCountSpanFilter" class="form-select form-select-sm no-select2" style="width:auto;">
                        <option value="full_fy" selected>Full FY (12M)</option>
                        <option value="recorded">Recorded Only</option>
                    </select>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-body"><div style="position:relative; height:240px;"><canvas id="bnChartCounts"></canvas></div></div>
        </div>
    </div>
    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bn-card-header bn-hdr-4 py-2 d-flex justify-content-between align-items-center">
                <strong>Recent Entries</strong>
                <a href="<?= site_url('bought_notes/history') ?>" class="btn btn-sm btn-outline-secondary py-0 px-2">View all</a>
            </div>
            <!-- Mobile Compact List -->
            <div class="erp-mobile-list p-2">
                <?php if (empty($recent)): ?>
                    <div class="text-center text-muted py-4 small">No bought note entries yet.</div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recent as $r): ?>
                            <div class="list-group-item px-2 py-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-semibold text-dark text-truncate me-2"><?= esc($r['supplier_name']) ?></span>
                                    <span class="fw-bold text-success text-nowrap"><?= $fmt($r['amount']) ?></span>
                                </div>
                                <div class="d-flex justify-content-between small text-muted">
                                    <span>Inv <?= esc($r['invoice_no']) ?> &middot; <?= esc(date('d-m-Y', strtotime($r['entry_date']))) ?></span>
                                    <span>Qty: <?= esc($qtyFmt($r['qty']) ?: '0') ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Desktop Table -->
            <div class="erp-desktop-wrap table-responsive">
                <table class="table table-hover align-middle mb-0 small" data-no-enhance>
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Inv</th>
                            <th>Name</th>
                            <th class="text-end">Qty</th>
                            <th class="text-end">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No bought note entries yet. Click <strong>Add Entry</strong> or import a CSV.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recent as $r): ?>
                                <tr>
                                    <td><?= esc(date('d-m-Y', strtotime($r['entry_date']))) ?></td>
                                    <td><?= esc($r['invoice_no']) ?></td>
                                    <td class="fw-semibold"><?= esc($r['supplier_name']) ?></td>
                                    <td class="text-end"><?= esc($qtyFmt($r['qty']) ?: '0') ?></td>
                                    <td class="text-end fw-semibold"><?= $fmt($r['amount']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js"></script>
<script>
(function() {
    const monthly           = <?= json_encode($monthly, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const fyMonths          = <?= json_encode($fyMonths ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const monthlyBySupplier = <?= json_encode($monthlyBySupplier ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const suppliers         = <?= json_encode($topSuppliers, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

    const monthLabel = (ym) => {
        const [y, m] = String(ym).split('-');
        const names = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        return (names[Number(m) - 1] || m) + ' ' + y;
    };

    const mLabels = monthly.map(r => monthLabel(r.period));
    const mAmts   = monthly.map(r => Number(r.amount || 0));
    const mCnts   = monthly.map(r => Number(r.count || 0));

    if (document.getElementById('bnChartMonthly')) {
        new Chart(document.getElementById('bnChartMonthly'), {
            type: 'bar',
            data: {
                labels: mLabels,
                datasets: [{ label: 'Amount (₹)', data: mAmts, backgroundColor: 'rgba(29, 78, 216, 0.75)', borderRadius: 4 }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
        });
    }

    if (document.getElementById('bnChartSuppliers')) {
        new Chart(document.getElementById('bnChartSuppliers'), {
            type: 'doughnut',
            data: {
                labels: suppliers.map(s => s.name),
                datasets: [{
                    data: suppliers.map(s => Number(s.amount || 0)),
                    backgroundColor: ['#1d4ed8','#059669','#d97706','#7c3aed','#e11d48','#0891b2','#ca8a04','#4f46e5','#db2777','#0d9488']
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'right', labels: { boxWidth: 12, font: { size: 11 } } } } }
        });
    }

    if (document.getElementById('bnChartCounts')) {
        const supSel  = document.getElementById('bnCountSupplierFilter');
        const spanSel = document.getElementById('bnCountSpanFilter');

        const uniqueSuppliers = Array.from(new Set(monthlyBySupplier.map(r => r.supplier_name))).sort();
        uniqueSuppliers.forEach(function(name) {
            const opt = document.createElement('option');
            opt.value = name;
            opt.textContent = name;
            supSel.appendChild(opt);
        });

        const countChart = new Chart(document.getElementById('bnChartCounts'), {
            type: 'line',
            data: {
                labels: [],
                datasets: [{ label: 'Bills', data: [], borderColor: '#059669', backgroundColor: 'rgba(5, 150, 105, 0.15)', fill: true, tension: 0.3 }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });

        function updateCountChart() {
            const supFilter  = supSel ? supSel.value : '';
            const spanMode   = spanSel ? spanSel.value : (fyMonths.length ? 'full_fy' : 'recorded');
            const countByYm  = {};

            if (supFilter === '') {
                monthly.forEach(r => { countByYm[r.period] = Number(r.count || 0); });
            } else {
                monthlyBySupplier.forEach(r => {
                    if (r.supplier_name === supFilter) {
                        countByYm[r.period] = (countByYm[r.period] || 0) + Number(r.count || 0);
                    }
                });
            }

            const periods = (spanMode === 'full_fy' && fyMonths.length)
                ? fyMonths
                : monthly.map(r => r.period);

            countChart.data.labels = periods.map(monthLabel);
            countChart.data.datasets[0].data = periods.map(ym => countByYm[ym] || 0);
            countChart.update();
        }

        if (supSel) supSel.addEventListener('change', updateCountChart);
        if (spanSel) spanSel.addEventListener('change', updateCountChart);
        updateCountChart();
    }
})();
</script>
<?= $this->endSection() ?>
