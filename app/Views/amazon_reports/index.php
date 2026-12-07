<?= $this->extend('layouts/master') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h4 class="mb-0"><i class="fab fa-amazon text-warning me-2"></i>Amazon Reports &amp; Analytics</h4>
        <div class="text-muted small">Sales, Net Payout, SKU performance, State-wise GST &amp; Credit Notes</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= site_url("amazon_reports/export-csv?type=orders&from_date={$fromDate}&to_date={$toDate}") ?>" class="btn btn-outline-success btn-sm">
            <i class="fas fa-file-csv me-1"></i> Export Orders
        </a>
        <a href="<?= site_url("amazon_reports/export-csv?type=sku&from_date={$fromDate}&to_date={$toDate}") ?>" class="btn btn-outline-primary btn-sm">
            <i class="fas fa-file-csv me-1"></i> Export SKUs
        </a>
        <a href="<?= site_url("amazon_reports/export-csv?type=state&from_date={$fromDate}&to_date={$toDate}") ?>" class="btn btn-outline-info btn-sm">
            <i class="fas fa-file-csv me-1"></i> Export State GST
        </a>
        <a href="<?= site_url("amazon_reports/export-csv?type=credit_notes&from_date={$fromDate}&to_date={$toDate}") ?>" class="btn btn-outline-danger btn-sm">
            <i class="fas fa-file-csv me-1"></i> Export Credit Notes
        </a>
    </div>
</div>

<!-- Filter Bar -->
<div class="card shadow-sm border-0 mb-3">
    <div class="card-body py-2">
        <form method="get" action="<?= site_url('amazon_reports') ?>" class="row g-2 align-items-end">
            <div class="col-6 col-md-3">
                <label class="form-label small text-muted mb-1">From Date</label>
                <input type="date" name="from_date" class="form-control form-control-sm" value="<?= esc($fromDate) ?>">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small text-muted mb-1">To Date</label>
                <input type="date" name="to_date" class="form-control form-control-sm" value="<?= esc($toDate) ?>">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small text-muted mb-1">Fulfillment Channel</label>
                <select name="fulfillment_channel" class="form-select form-select-sm">
                    <option value="">All Channels</option>
                    <option value="MFN" <?= $channel === 'MFN' ? 'selected' : '' ?>>MFN (Seller)</option>
                    <option value="AFN" <?= $channel === 'AFN' ? 'selected' : '' ?>>AFN (FBA)</option>
                </select>
            </div>
            <div class="col-6 col-md-3 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="fas fa-chart-bar me-1"></i> Generate</button>
                <a href="<?= site_url('amazon_reports') ?>" class="btn btn-outline-secondary btn-sm"><i class="fas fa-undo"></i></a>
            </div>
        </form>
    </div>
</div>

<?php
    $grossSales = (float) ($salesSummary['gross_sales'] ?? 0);
    $taxTotal   = (float) ($salesSummary['tax_total'] ?? 0);
    $fees       = (float) ($salesSummary['marketplace_fee'] ?? 0);
    $netPayout  = (float) ($salesSummary['net_payout'] ?? 0);
    $refunds    = (float) ($cnSummary['total_refunds'] ?? 0);
    $netAfterRefund = $netPayout - $refunds;
?>

<!-- KPI Cards -->
<div class="row g-2 mb-3">
    <div class="col-6 col-md-4 col-lg-2">
        <div class="bt-stat bg-white p-3 rounded shadow-sm border-start border-4 border-primary h-100">
            <div class="text-muted small">Orders</div>
            <div class="fs-4 fw-bold"><?= number_format((int) ($salesSummary['order_count'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="bt-stat bg-white p-3 rounded shadow-sm border-start border-4 border-info h-100">
            <div class="text-muted small">Gross Sales</div>
            <div class="fs-5 fw-bold text-info">&#8377;<?= number_format($grossSales, 2) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="bt-stat bg-white p-3 rounded shadow-sm border-start border-4 border-secondary h-100">
            <div class="text-muted small">GST / Tax</div>
            <div class="fs-5 fw-bold">&#8377;<?= number_format($taxTotal, 2) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="bt-stat bg-white p-3 rounded shadow-sm border-start border-4 border-warning h-100">
            <div class="text-muted small">Amazon Fees</div>
            <div class="fs-5 fw-bold text-warning">&#8377;<?= number_format($fees, 2) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="bt-stat bg-white p-3 rounded shadow-sm border-start border-4 border-danger h-100">
            <div class="text-muted small">Refunds (<?= (int) ($cnSummary['cn_count'] ?? 0) ?>)</div>
            <div class="fs-5 fw-bold text-danger">&#8377;<?= number_format($refunds, 2) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="bt-stat bg-white p-3 rounded shadow-sm border-start border-4 border-success h-100">
            <div class="text-muted small">Net Revenue</div>
            <div class="fs-5 fw-bold text-success">&#8377;<?= number_format($netAfterRefund, 2) ?></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Top SKUs -->
    <div class="col-lg-7">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold"><i class="fas fa-star text-warning me-2"></i>Top Selling Amazon SKUs</h6>
            </div>
            <div class="card-body p-0">
                <?php if (empty($topSkus)): ?>
                    <div class="p-4 text-center text-muted small">No order item data in this date range.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>SKU / Product</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Tax</th>
                                    <th class="text-end">Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topSkus as $sku): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold font-monospace small"><?= esc($sku['sku']) ?></div>
                                            <div class="small text-muted text-truncate" style="max-width: 280px"><?= esc($sku['title']) ?></div>
                                        </td>
                                        <td class="text-center fw-bold"><?= (int) $sku['qty_sold'] ?></td>
                                        <td class="text-end small">&#8377;<?= number_format((float) $sku['tax'], 2) ?></td>
                                        <td class="text-end fw-bold">&#8377;<?= number_format((float) $sku['revenue'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- State-wise GST & Fulfillment Split -->
    <div class="col-lg-5">
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold"><i class="fas fa-truck text-info me-2"></i>Fulfillment Channel Split</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Channel</th>
                                <th class="text-center">Orders</th>
                                <th class="text-end">Sales</th>
                                <th class="text-end">Payout</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($channelRows)): ?>
                                <tr><td colspan="4" class="text-center text-muted small py-3">No data</td></tr>
                            <?php else: ?>
                                <?php foreach ($channelRows as $ch): ?>
                                    <tr>
                                        <td><span class="badge bg-<?= $ch['fulfillment_channel'] === 'AFN' ? 'info text-dark' : 'secondary' ?>"><?= esc($ch['fulfillment_channel']) ?></span></td>
                                        <td class="text-center"><?= (int) $ch['orders'] ?></td>
                                        <td class="text-end">&#8377;<?= number_format((float) $ch['sales'], 2) ?></td>
                                        <td class="text-end fw-bold text-success">&#8377;<?= number_format((float) $ch['payout'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold"><i class="fas fa-map-marked-alt text-primary me-2"></i>State-wise Sales &amp; Tax (GST)</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height: 300px;">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>State</th>
                                <th class="text-center">Orders</th>
                                <th class="text-end">Tax</th>
                                <th class="text-end">Sales</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($stateRows)): ?>
                                <tr><td colspan="4" class="text-center text-muted small py-3">No data</td></tr>
                            <?php else: ?>
                                <?php foreach ($stateRows as $sr): ?>
                                    <tr>
                                        <td class="small fw-semibold"><?= esc($sr['state_name']) ?></td>
                                        <td class="text-center"><?= (int) $sr['orders'] ?></td>
                                        <td class="text-end small">&#8377;<?= number_format((float) $sr['tax_total'], 2) ?></td>
                                        <td class="text-end fw-bold">&#8377;<?= number_format((float) $sr['gross_sales'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
