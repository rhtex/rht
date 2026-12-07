<?= $this->extend('layouts/master') ?>

<?= $this->section('content') ?>
<div class="container-fluid px-2 px-sm-3">
    <div class="row mb-2 align-items-center">
        <div class="col-12 col-sm-6">
            <h1 class="m-0 text-dark fs-4 fs-sm-3"><?= $title ?></h1>
        </div>
        <div class="col-sm-6 d-none d-sm-block">
            <ol class="breadcrumb float-sm-end mb-0">
                <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= base_url('agent-payments') ?>">Agent Payments</a></li>
                <li class="breadcrumb-item active">Waiting Reports</li>
            </ol>
        </div>
    </div>

    <!-- Filters -->
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-filter"></i> Filters</h3>
        </div>
        <div class="card-body">
            <form method="get" action="<?= site_url('agent-payments/reports') ?>">
                <div class="row g-2">
                    <div class="col-sm-6 col-lg-4">
                        <div class="mb-2 mb-lg-0">
                            <label class="form-label">Agent</label>
                            <select name="agent_id" class="form-select">
                                <option value="">-- All Agents --</option>
                                <?php foreach ($agents as $agent): ?>
                                <option value="<?= $agent['id'] ?>" <?= ($filters['agent_id'] == $agent['id']) ? 'selected' : '' ?>>
                                    <?= esc($agent['agent_name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <div class="mb-2 mb-lg-0">
                            <label class="form-label">From Date</label>
                            <input type="date" name="date_from" class="form-control" value="<?= $filters['date_from'] ?? '' ?>">
                        </div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <div class="mb-2 mb-lg-0">
                            <label class="form-label">To Date</label>
                            <input type="date" name="date_to" class="form-control" value="<?= $filters['date_to'] ?? '' ?>">
                        </div>
                    </div>
                    <div class="col-sm-6 col-lg-2 d-flex flex-column justify-content-end">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-grow-1"><i class="fas fa-search"></i> Filter</button>
                            <a href="<?= site_url('agent-payments/reports') ?>" class="btn btn-outline-secondary" title="Clear Filters"><i class="fas fa-times"></i></a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Commission Summary -->
    <div class="card card-outline card-success">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-chart-bar"></i> Waiting Payment / Commission Summary</h3>
        </div>
        <div class="card-body p-0">
            <!-- Mobile / Tablet Card List -->
            <div class="erp-mobile-list p-2 bg-light">
                <?php if (empty($summary)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                        No commission data found
                    </div>
                <?php else: ?>
                    <?php $mobileGrandPending = 0; ?>
                    <?php foreach ($summary as $row): $mobileGrandPending += $row['pending_commission']; ?>
                        <div class="erp-mobile-card mb-2" style="cursor: default;">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="fw-bold text-dark"><?= esc($row['agent_name']) ?></div>
                                <span class="badge bg-light text-dark border"><?= number_format($row['commission_percentage'], 2) ?>%</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top small">
                                <span class="text-muted">Pending Invoices: <strong class="text-dark"><?= $row['pending_invoices_count'] ?></strong></span>
                                <span class="fw-bold text-warning">₹<?= number_format($row['pending_commission'], 2) ?></span>
                            </div>
                            <div class="mt-2 pt-2 border-top d-flex gap-2">
                                <?php if ($row['pending_commission'] > 0): ?>
                                    <a href="<?= site_url('agent-payments/create/' . $row['id']) ?>" class="btn btn-sm btn-success flex-grow-1">
                                        <i class="fas fa-hand-holding-usd me-1"></i> Pay
                                    </a>
                                    <a href="<?= site_url('agent-payments/preview-report?agent_id=' . $row['id'] . '&date_from=' . ($filters['date_from'] ?? '') . '&date_to=' . ($filters['date_to'] ?? '')) ?>" target="_blank" class="btn btn-sm btn-warning flex-grow-1">
                                        <i class="fas fa-file-invoice me-1"></i> Report
                                    </a>
                                <?php else: ?>
                                    <span class="badge text-bg-success"><i class="fas fa-check me-1"></i> All Paid</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <div class="bg-primary-subtle border border-primary-subtle rounded p-2 d-flex justify-content-between align-items-center fw-bold">
                        <span>Grand Total Pending</span>
                        <span class="text-warning-emphasis">₹<?= number_format($mobileGrandPending, 2) ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="table-responsive erp-desktop-wrap">
                <table class="table table-striped table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Agent Name</th>
                            <th class="text-center">Commission %</th>
                            <th class="text-center">Pending Invoices</th>
                            <th class="text-end">Pending Commission</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($summary)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                    No commission data found
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php 
                            $grandTotalPending = 0;
                            foreach ($summary as $row): 
                                $grandTotalPending += $row['pending_commission'];
                            ?>
                                <tr>
                                    <td><strong><?= esc($row['agent_name']) ?></strong></td>
                                    <td class="text-center"><?= number_format($row['commission_percentage'], 2) ?>%</td>
                                    <td class="text-center fw-bold"><?= $row['pending_invoices_count'] ?></td>
                                    <td class="text-end fw-bold text-warning">₹<?= number_format($row['pending_commission'], 2) ?></td>
                                    <td class="text-center">
                                        <?php if ($row['pending_commission'] > 0): ?>
                                             <div class="btn-group">
                                                 <a href="<?= site_url('agent-payments/create/' . $row['id']) ?>" class="btn btn-sm btn-success" title="Record Payment">
                                                     <i class="fas fa-hand-holding-usd"></i> Pay
                                                 </a>
                                                 <a href="<?= site_url('agent-payments/preview-report?agent_id=' . $row['id'] . '&date_from=' . ($filters['date_from'] ?? '') . '&date_to=' . ($filters['date_to'] ?? '')) ?>" 
                                                    target="_blank" class="btn btn-sm btn-warning" title="Waiting Payment Report">
                                                     <i class="fas fa-file-invoice"></i> Report
                                                 </a>
                                             </div>
                                         <?php else: ?>
                                             <span class="badge text-bg-success"><i class="fas fa-check"></i> All Paid</span>
                                         <?php endif; ?>
                                     </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="table-primary fw-bold">
                                <td colspan="3" class="text-end">Grand Total Pending:</td>
                                <td class="text-end text-warning">₹<?= number_format($grandTotalPending, 2) ?></td>
                                <td></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
