<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= lang('App.executive_dashboard') ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row align-items-center mb-0 g-2">
    <div class="col-12 col-lg-4">
        <h3 class="fw-bolder text-uppercase ls-1 mb-0" style="color: #1e293b; letter-spacing: -0.5px;"><?= lang('App.analytics') ?> <span class="text-primary"><?= lang('App.studio') ?></span></h3>
        <p class="text-muted small fw-bold mb-0"><?= lang('App.comprehensive_business_overview') ?></p>
    </div>
    <div class="col-12 col-lg-8 d-flex flex-wrap gap-2 justify-content-lg-end align-items-center">
        <div class="d-flex flex-wrap gap-1">
            <?php if (can('invoice.view')): ?>
            <a href="<?= site_url('invoices') ?>" class="btn btn-primary text-white btn-sm fw-bold shadow-sm"><i class="fas fa-list me-1"></i> Invoices</a>
            <?php endif; ?>
            <?php if (can('bill.view')): ?>
            <a href="<?= site_url('bills') ?>" class="btn btn-info text-dark btn-sm fw-bold shadow-sm"><i class="fas fa-list me-1"></i> Bills</a>
            <?php endif; ?>
            <?php if (can('invoice.create')): ?>
            <a href="<?= site_url('invoices/create') ?>" class="btn btn-outline-success btn-sm fw-bold shadow-sm"><i class="fas fa-plus me-1"></i> <?= lang('App.invoice') ?></a>
            <?php endif; ?>
            <?php if (can('bill.create')): ?>
            <a href="<?= site_url('bills/create') ?>" class="btn btn-sm fw-bold shadow-sm" style="color: #7c3aed; border: 1px solid #7c3aed; background-color: #f5f3ff;"><i class="fas fa-plus me-1"></i> <?= lang('App.bill') ?></a>
            <?php endif; ?>
            <?php if (can('expense.create')): ?>
            <a href="<?= site_url('expenses/create') ?>" class="btn btn-outline-danger btn-sm fw-bold shadow-sm"><i class="fas fa-plus me-1"></i> Expense</a>
            <?php endif; ?>
            <?php if (can('all_tracking.view')): ?>
            <a href="<?= site_url('all_tracking') ?>" class="btn btn-sm fw-bold shadow-sm text-white" style="background-color: #0f766e; border-color: #0f766e;"><i class="fas fa-route me-1"></i> <?= lang('App.all_tracking') ?></a>
            <?php endif; ?>
        </div>
        <div class="btn-group shadow-sm rounded-3 d-none d-sm-inline-flex">
            <button class="btn btn-white btn-sm fw-bold border-0 px-3"><i class="fas fa-sync-alt me-1 text-primary"></i> <?= lang('App.live') ?></button>
            <button class="btn btn-primary btn-sm fw-bold border-0 px-3"><?= date('M d, Y') ?></button>
        </div>
    </div>
</div>

<style>
    :root {
        --glass-bg: rgba(255, 255, 255, 0.95);
    }

    .dashboard-container { padding: 8px; background: #f8fafc; border-radius: 12px; }
    .compact-row { margin-left: -6px; margin-right: -6px; }
    .compact-row > [class*="col-"] { padding-left: 6px; padding-right: 6px; }

    .kpi-card-v3 {
        background: #ffffff;
        border: 1px solid rgba(0,0,0,0.03);
        border-radius: 16px;
        box-shadow: 0 4px 15px -5px rgba(0,0,0,0.06);
        transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.3s ease;
    }
    .kpi-card-v3:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 25px -10px rgba(0,0,0,0.12);
    }
    .kpi-icon-wrap {
        width: 40px; height: 40px;
        border-radius: 10px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.1rem;
    }
    .dash-kpi-card {
        position: relative;
        overflow: hidden;
        border: 0 !important;
        border-radius: 14px !important;
        padding: 14px 16px;
        color: #ffffff;
        box-shadow: 0 6px 18px rgba(15, 23, 42, 0.12) !important;
        transition: transform 0.18s ease, box-shadow 0.18s ease;
    }
    .dash-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.18) !important;
    }
    .dash-kpi-card.grad-blue    { background: linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 100%); }
    .dash-kpi-card.grad-emerald { background: linear-gradient(135deg, #064e3b 0%, #047857 100%); }
    .dash-kpi-card.grad-amber   { background: linear-gradient(135deg, #78350f 0%, #b45309 100%); }
    .dash-kpi-card.grad-rose    { background: linear-gradient(135deg, #881337 0%, #be123c 100%); }
    .dash-kpi-icon {
        position: absolute;
        right: 12px;
        top: 10px;
        font-size: 2rem;
        opacity: 0.22;
        pointer-events: none;
    }
    .dash-kpi-label {
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        opacity: 0.92;
    }
    .dash-kpi-num {
        font-size: 1.3rem;
        font-weight: 800;
        line-height: 1.2;
        margin: 4px 0;
    }
    .dash-kpi-sub {
        font-size: 0.74rem;
        opacity: 0.9;
    }

    .metric-box-v2 {
        background: linear-gradient(145deg, #ffffff, #f8fafc);
        border-radius: 16px; 
        border: 1px solid #f1f5f9;
        padding: 12px; 
        text-align: center;
        box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        transition: all 0.3s;
    }
    .metric-box-v2:hover {
        background: #ffffff;
        box-shadow: 0 8px 20px -5px rgba(0,0,0,0.08);
        transform: translateY(-2px);
    }
    .metric-box-v2 .val { font-size: 1.25rem; font-weight: 800; letter-spacing: -0.5px; }
    .metric-box-v2 .lbl { font-size: 0.65rem; font-weight: 700; color: #1e293b !important; text-transform: uppercase; margin-top: 4px; letter-spacing: 0.5px; }

    .chart-card {
        background: white; border-radius: 16px; border: 1px solid #f1f5f9;
        box-shadow: 0 4px 15px -5px rgba(0,0,0,0.05); margin-bottom: 12px;
    }
    .chart-card .card-header {
        border-bottom: none; padding: 10px 14px;
        font-weight: 700; color: #ffffff; font-size: 0.9rem;
        border-top-left-radius: 16px; border-top-right-radius: 16px;
    }

    .list-card { height: 100%; border-radius: 16px; border: 1px solid #f1f5f9; box-shadow: 0 4px 15px -5px rgba(0,0,0,0.05); }
    .list-card .card-header {
        border-bottom: none !important; padding: 10px 14px !important;
        color: #ffffff !important; font-size: 0.9rem;
        border-top-left-radius: 16px; border-top-right-radius: 16px;
    }
    .custom-table { font-size: 0.75rem; }
    .custom-table th { color: #94a3b8; font-weight: 700; text-transform: uppercase; font-size: 0.65rem; border-bottom: 2px solid #f1f5f9 !important; letter-spacing: 0.5px; }
    .custom-table td { font-weight: 600; color: #334155; padding: 8px 8px; vertical-align: middle; border-bottom: 1px solid #f8fafc; }
    .badge-soft { font-weight: 700; font-size: 0.65rem; padding: 4px 8px; border-radius: 6px; }
    .chart-body-wrap { height: 320px; }
    .list-card-body-min { min-height: 310px; }
    .cat-legend-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(135px, 1fr));
        gap: 6px;
        width: 100%;
    }
    .cat-legend-item {
        line-height: 1.25;
        border-radius: 8px;
        white-space: normal;
        word-break: normal;
        min-width: 0;
    }
    .cat-legend-val {
        font-size: 0.76rem;
        margin-top: 2px;
        white-space: nowrap !important;
        word-break: keep-all !important;
    }
    @media (max-width: 991.98px) {
        .dashboard-container { padding: 2px; border-radius: 8px; }
        .chart-body-wrap { height: 240px !important; }
        .list-card-body-min { min-height: auto !important; }
        .metric-box-v2 { padding: 10px 8px; border-radius: 12px; }
        .metric-box-v2 .lbl { font-size: 0.72rem !important; }
        .custom-table { font-size: 0.85rem !important; }
        .custom-table td { padding: 8px 6px; }
        .cat-legend-grid {
            grid-template-columns: repeat(auto-fit, minmax(145px, 1fr));
            gap: 6px;
        }
        .cat-legend-val {
            font-size: 0.74rem;
        }
        .dash-kpi-num,
        .metric-box-v2 .val {
            white-space: nowrap !important;
            word-break: keep-all !important;
            font-size: clamp(0.95rem, 4vw, 1.35rem) !important;
        }
        .dash-kpi-sub span,
        .dash-kpi-sub strong {
            white-space: nowrap;
        }
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="dashboard-container">

    <!-- Top Row: Financial KPIs -->
    <div class="row compact-row mb-3">
        <div class="col-xl-3 col-sm-6 mb-2 d-flex">
            <a href="<?= site_url('reports/gst?period=this_month') ?>" class="text-decoration-none d-flex flex-fill">
                <div class="dash-kpi-card grad-blue flex-fill d-flex flex-column justify-content-between">
                    <i class="fas fa-landmark dash-kpi-icon"></i>
                    <div>
                        <div class="dash-kpi-label"><?= lang("App.approx_gst_to_pay") ?> (<?= esc($currentMonthLabel) ?>)</div>
                        <div class="dash-kpi-num">
                            <?php if ($currentMonthGst['to_pay'] >= 0): ?>
                                ₹<?= format_inr($currentMonthGst['to_pay']) ?>
                            <?php else: ?>
                                -₹<?= format_inr(abs($currentMonthGst['to_pay'])) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="dash-kpi-sub d-flex flex-wrap gap-1 mt-1">
                        <span><?= lang("App.output_short") ?>: <strong>₹<?= format_inr($currentMonthGst['payable']) ?></strong></span>
                        <span>-</span>
                        <span><?= lang("App.input_short") ?>: <strong>₹<?= format_inr($currentMonthGst['receivable']) ?></strong></span>
                        <span>-</span>
                        <span><?= lang("App.prev_itc") ?>: <strong>₹<?= format_inr((float) ($currentMonthGst['prev_credit'] ?? 0)) ?></strong></span>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-xl-3 col-sm-6 mb-2 d-flex">
            <a href="<?= site_url('reports/gst?period=last_month') ?>" class="text-decoration-none d-flex flex-fill">
                <div class="dash-kpi-card grad-emerald flex-fill d-flex flex-column justify-content-between">
                    <i class="fas fa-calendar-check dash-kpi-icon"></i>
                    <div>
                        <div class="dash-kpi-label"><?= lang("App.approx_gst_to_pay") ?> (<?= esc($lastMonthLabel) ?>)</div>
                        <div class="dash-kpi-num">
                            <?php if ($lastMonthGst['to_pay'] >= 0): ?>
                                ₹<?= format_inr($lastMonthGst['to_pay']) ?>
                            <?php else: ?>
                                -₹<?= format_inr(abs($lastMonthGst['to_pay'])) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="dash-kpi-sub d-flex flex-wrap gap-1 mt-1">
                        <span><?= lang("App.output_short") ?>: <strong>₹<?= format_inr($lastMonthGst['payable']) ?></strong></span>
                        <span>-</span>
                        <span><?= lang("App.input_short") ?>: <strong>₹<?= format_inr($lastMonthGst['receivable']) ?></strong></span>
                        <span>-</span>
                        <span><?= lang("App.prev_itc") ?>: <strong>₹<?= format_inr((float) ($lastMonthGst['prev_credit'] ?? 0)) ?></strong></span>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-xl-3 col-sm-6 mb-2 d-flex">
            <a href="<?= site_url('invoices?status=Unpaid') ?>" class="text-decoration-none d-flex flex-fill">
                <div class="dash-kpi-card grad-amber flex-fill d-flex flex-column justify-content-between">
                    <i class="fas fa-hand-holding-usd dash-kpi-icon"></i>
                    <div>
                        <div class="dash-kpi-label"><?= lang('App.total_receivables_unpaid') ?></div>
                        <div class="dash-kpi-num">₹<?= format_inr($accountsReceivable) ?></div>
                    </div>
                    <div class="dash-kpi-sub d-flex flex-wrap gap-2 mt-1">
                        <span><?= lang('App.cur_short') ?>: <strong>₹<?= format_inr($receivableCurrent) ?></strong></span>
                        <span>|</span>
                        <span><?= lang('App.overdue') ?>: <strong>₹<?= format_inr($receivableOverdue) ?></strong></span>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-xl-3 col-sm-6 mb-2 d-flex">
            <a href="<?= site_url('bills?status=Unpaid') ?>" class="text-decoration-none d-flex flex-fill">
                <div class="dash-kpi-card grad-rose flex-fill d-flex flex-column justify-content-between">
                    <i class="fas fa-file-invoice-dollar dash-kpi-icon"></i>
                    <div>
                        <div class="dash-kpi-label"><?= lang('App.total_payables_unpaid') ?></div>
                        <div class="dash-kpi-num">₹<?= format_inr($accountsPayable) ?></div>
                    </div>
                    <div class="dash-kpi-sub d-flex flex-wrap gap-2 mt-1">
                        <span><?= lang('App.cur_short') ?>: <strong>₹<?= format_inr($payableCurrent) ?></strong></span>
                        <span>|</span>
                        <span><?= lang('App.overdue') ?>: <strong>₹<?= format_inr($payableOverdue) ?></strong></span>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- Tracking & Pending Uploads Overview Row -->
    <?php
    $ts = $trackingSummary ?? [
        'parcel'            => ['waiting' => 0, 'in_transit' => 0, 'total' => 0],
        'doc'               => ['waiting' => 0, 'in_transit' => 0, 'total' => 0],
        'custom'            => ['waiting' => 0, 'in_transit' => 0, 'total' => 0],
        'bill_transport'    => ['no_cost' => 0, 'no_lr' => 0, 'total' => 0],
        'bill_copy'         => ['total' => 0],
        'invoice_transport' => ['no_type' => 0, 'no_cost' => 0, 'total' => 0],
    ];
    ?>
    <div class="row compact-row mb-3">
        <div class="col-12 col-sm-6 col-xl-4 mb-2 d-flex">
            <a href="<?= site_url('all_tracking?tab=parcel') ?>" class="text-decoration-none d-flex flex-fill">
                <div class="card border-0 shadow-sm flex-fill mb-0 text-white" style="border-radius: 14px; background: linear-gradient(135deg, #0f766e 0%, #0891b2 100%);">
                    <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center gap-2">
                        <div style="min-width: 0;">
                            <div class="text-uppercase fw-bold" style="font-size: 0.72rem; letter-spacing: 0.5px; color: rgba(255,255,255,0.92);">
                                <i class="fas fa-truck-loading me-1"></i> Parcel Tracking
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-1 mt-2">
                                <span class="badge fw-semibold" style="background: #fef08a; color: #713f12;">Waiting: <?= number_format((int) $ts['parcel']['waiting']) ?></span>
                                <span class="badge fw-semibold text-white" style="background: rgba(255,255,255,0.22); border: 1px solid rgba(255,255,255,0.28);">Transit: <?= number_format((int) $ts['parcel']['in_transit']) ?></span>
                            </div>
                        </div>
                        <div class="text-end flex-shrink-0">
                            <div class="fw-bolder text-white" style="font-size: 1.55rem; line-height: 1;"><?= number_format((int) $ts['parcel']['total']) ?></div>
                            <div style="font-size: 0.68rem; color: rgba(255,255,255,0.85);">Pending</div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-12 col-sm-6 col-xl-4 mb-2 d-flex">
            <a href="<?= site_url('all_tracking?tab=doc') ?>" class="text-decoration-none d-flex flex-fill">
                <div class="card border-0 shadow-sm flex-fill mb-0 text-white" style="border-radius: 14px; background: linear-gradient(135deg, #4338ca 0%, #7c3aed 100%);">
                    <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center gap-2">
                        <div style="min-width: 0;">
                            <div class="text-uppercase fw-bold" style="font-size: 0.72rem; letter-spacing: 0.5px; color: rgba(255,255,255,0.92);">
                                <i class="fas fa-file-signature me-1"></i> Doc Tracking
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-1 mt-2">
                                <span class="badge fw-semibold" style="background: #fde68a; color: #78350f;">Waiting: <?= number_format((int) $ts['doc']['waiting']) ?></span>
                                <span class="badge fw-semibold text-white" style="background: rgba(255,255,255,0.22); border: 1px solid rgba(255,255,255,0.28);">Dispatched: <?= number_format((int) $ts['doc']['in_transit']) ?></span>
                            </div>
                        </div>
                        <div class="text-end flex-shrink-0">
                            <div class="fw-bolder text-white" style="font-size: 1.55rem; line-height: 1;"><?= number_format((int) $ts['doc']['total']) ?></div>
                            <div style="font-size: 0.68rem; color: rgba(255,255,255,0.85);">Pending</div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-12 col-sm-6 col-xl-4 mb-2 d-flex">
            <a href="<?= site_url('all_tracking?tab=custom') ?>" class="text-decoration-none d-flex flex-fill">
                <div class="card border-0 shadow-sm flex-fill mb-0 text-white" style="border-radius: 14px; background: linear-gradient(135deg, #9d174d 0%, #c026d3 100%);">
                    <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center gap-2">
                        <div style="min-width: 0;">
                            <div class="text-uppercase fw-bold" style="font-size: 0.72rem; letter-spacing: 0.5px; color: rgba(255,255,255,0.92);">
                                <i class="fas fa-route me-1"></i> Custom Tracking
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-1 mt-2">
                                <span class="badge fw-semibold" style="background: #fed7aa; color: #7c2d12;">Waiting: <?= number_format((int) $ts['custom']['waiting']) ?></span>
                                <span class="badge fw-semibold text-white" style="background: rgba(255,255,255,0.22); border: 1px solid rgba(255,255,255,0.28);">Transit: <?= number_format((int) $ts['custom']['in_transit']) ?></span>
                            </div>
                        </div>
                        <div class="text-end flex-shrink-0">
                            <div class="fw-bolder text-white" style="font-size: 1.55rem; line-height: 1;"><?= number_format((int) $ts['custom']['total']) ?></div>
                            <div style="font-size: 0.68rem; color: rgba(255,255,255,0.85);">Pending</div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-12 col-sm-6 col-xl-4 mb-2 d-flex">
            <a href="<?= site_url('bills?status=TransportPending') ?>" class="text-decoration-none d-flex flex-fill">
                <div class="card border-0 shadow-sm flex-fill mb-0 text-white" style="border-radius: 14px; background: linear-gradient(135deg, #7c2d12 0%, #ea580c 100%);">
                    <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center gap-2">
                        <div style="min-width: 0;">
                            <div class="text-uppercase fw-bold" style="font-size: 0.72rem; letter-spacing: 0.5px; color: rgba(255,255,255,0.92);">
                                <i class="fas fa-truck me-1"></i> Bill Transport
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-1 mt-2">
                                <span class="badge fw-semibold" style="background: #fef08a; color: #713f12;">No LR: <?= number_format((int) ($ts['bill_transport']['no_lr'] ?? 0)) ?></span>
                                <span class="badge fw-semibold text-white" style="background: rgba(255,255,255,0.22); border: 1px solid rgba(255,255,255,0.28);">No Cost: <?= number_format((int) ($ts['bill_transport']['no_cost'] ?? 0)) ?></span>
                            </div>
                        </div>
                        <div class="text-end flex-shrink-0">
                            <div class="fw-bolder text-white" style="font-size: 1.55rem; line-height: 1;"><?= number_format((int) ($ts['bill_transport']['total'] ?? 0)) ?></div>
                            <div style="font-size: 0.68rem; color: rgba(255,255,255,0.85);">Waiting Update</div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-12 col-sm-6 col-xl-4 mb-2 d-flex">
            <a href="<?= site_url('bills?status=BillCopyPending') ?>" class="text-decoration-none d-flex flex-fill">
                <div class="card border-0 shadow-sm flex-fill mb-0 text-white" style="border-radius: 14px; background: linear-gradient(135deg, #881337 0%, #e11d48 100%);">
                    <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center gap-2">
                        <div style="min-width: 0;">
                            <div class="text-uppercase fw-bold" style="font-size: 0.72rem; letter-spacing: 0.5px; color: rgba(255,255,255,0.92);">
                                <i class="fas fa-file-upload me-1"></i> Bill Copy Upload
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-1 mt-2">
                                <span class="badge fw-semibold text-white" style="background: rgba(255,255,255,0.22); border: 1px solid rgba(255,255,255,0.28);">Last 30 Days</span>
                            </div>
                        </div>
                        <div class="text-end flex-shrink-0">
                            <div class="fw-bolder text-white" style="font-size: 1.55rem; line-height: 1;"><?= number_format((int) ($ts['bill_copy']['total'] ?? 0)) ?></div>
                            <div style="font-size: 0.68rem; color: rgba(255,255,255,0.85);">Waiting Upload</div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-12 col-sm-6 col-xl-4 mb-2 d-flex">
            <a href="<?= site_url('invoices?status=TransportPending') ?>" class="text-decoration-none d-flex flex-fill">
                <div class="card border-0 shadow-sm flex-fill mb-0 text-white" style="border-radius: 14px; background: linear-gradient(135deg, #1e293b 0%, #0284c7 100%);">
                    <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center gap-2">
                        <div style="min-width: 0;">
                            <div class="text-uppercase fw-bold" style="font-size: 0.72rem; letter-spacing: 0.5px; color: rgba(255,255,255,0.92);">
                                <i class="fas fa-shipping-fast me-1"></i> Invoice Transport
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-1 mt-2">
                                <span class="badge fw-semibold" style="background: #bae6fd; color: #0c4a6e;">No Details: <?= number_format((int) ($ts['invoice_transport']['no_type'] ?? 0)) ?></span>
                                <span class="badge fw-semibold text-white" style="background: rgba(255,255,255,0.22); border: 1px solid rgba(255,255,255,0.28);">No Cost: <?= number_format((int) ($ts['invoice_transport']['no_cost'] ?? 0)) ?></span>
                            </div>
                        </div>
                        <div class="text-end flex-shrink-0">
                            <div class="fw-bolder text-white" style="font-size: 1.55rem; line-height: 1;"><?= number_format((int) ($ts['invoice_transport']['total'] ?? 0)) ?></div>
                            <div style="font-size: 0.68rem; color: rgba(255,255,255,0.85);">Waiting Update</div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- Second Row: Operational Metrics -->
    <div class="row compact-row mb-3">
        <div class="col-6 col-xl-3 mb-2">
            <a href="<?= site_url('quotations') ?>" class="text-decoration-none d-block h-100">
                <div class="metric-box-v2 h-100">
                    <div class="val" style="color: #1e3a8a !important;"><?= number_format($pendingQuotations) ?></div>
                    <div class="lbl"><?= lang("App.active_quotes") ?></div>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-3 mb-2">
            <a href="<?= site_url('sales_orders') ?>" class="text-decoration-none d-block h-100">
                <div class="metric-box-v2 h-100">
                    <div class="val" style="color: #0e7490 !important;"><?= number_format($activeSalesOrders) ?></div>
                    <div class="lbl"><?= lang("App.pending_sales_orders") ?></div>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-3 mb-2">
            <a href="<?= site_url('suspense') ?>" class="text-decoration-none d-block h-100">
                <div class="metric-box-v2 h-100">
                    <div class="val" style="color: #9a3412 !important;"><?= number_format($pendingSuspense) ?></div>
                    <div class="lbl"><?= lang("App.pending_suspense") ?></div>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-3 mb-2">
            <a href="<?= site_url('purchase_orders') ?>" class="text-decoration-none d-block h-100">
                <div class="metric-box-v2 h-100">
                    <div class="val" style="color: #065f46 !important;"><?= number_format($pendingPurchaseOrders) ?></div>
                    <div class="lbl"><?= lang("App.pending_purchase_orders") ?></div>
                </div>
            </a>
        </div>
    </div>

    <!-- Third Row: Production Metrics -->
    <div class="row compact-row mb-3">
        <div class="col-6 col-xl-3 mb-2">
            <a href="<?= site_url('production/weavers') ?>" class="text-decoration-none d-block h-100">
                <div class="metric-box-v2 h-100">
                    <div class="val" style="color: #5b21b6 !important;"><?= number_format($totalWeavers) ?></div>
                    <div class="lbl"><?= lang("App.active_weavers") ?></div>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-3 mb-2">
            <a href="<?= site_url('production/yarn-inventory') ?>" class="text-decoration-none d-block h-100">
                <div class="metric-box-v2 h-100">
                    <div class="val" style="color: #1d4ed8 !important;"><?= number_format($totalYarnStock) ?> <span style="font-size: 0.8rem; font-weight: 700;">kg</span></div>
                    <div class="lbl"><?= lang("App.total_yarn_stock") ?></div>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-3 mb-2">
            <a href="<?= site_url('production/yarn-purchases') ?>" class="text-decoration-none d-block h-100">
                <div class="metric-box-v2 h-100">
                    <div class="val" style="color: #9d174d !important;"><?= number_format($yarnPurchasedYTD) ?> <span style="font-size: 0.8rem; font-weight: 700;">kg</span></div>
                    <div class="lbl"><?= lang("App.yarn_purchased_ytd") ?></div>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-3 mb-2">
            <a href="<?= site_url('production/yarn-weaving') ?>" class="text-decoration-none d-block h-100">
                <div class="metric-box-v2 h-100">
                    <div class="val" style="color: #92400e !important;"><?= number_format($pendingWeavingJobs) ?></div>
                    <div class="lbl"><?= lang("App.pending_weaving_jobs") ?></div>
                </div>
            </a>
        </div>
    </div>

    <!-- Main Analytics Row -->
    <div class="row compact-row mb-3">
        <div class="col-12">
            <div class="card chart-card card-primary">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span id="chartTitle"><?= lang("App.financial_velocity") ?></span>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <select id="chartFilter" class="form-select form-select-sm border-0 fw-bold" style="background-color: rgba(255,255,255,0.1); color: #fff; width: auto; cursor: pointer; border-radius: 8px;">
                            <option value="current_fy" style="color:#000;" selected><?= lang("App.financial_year") ?></option>
                            <option value="compare_last_year" style="color:#000;"><?= lang("App.compare_last_year") ?></option>
                            <option value="last_fy" style="color:#000;"><?= lang("App.last_financial_year") ?></option>
                            <option value="12m" style="color:#000;"><?= lang("App.last_12_months") ?></option>
                            <option value="6m" style="color:#000;"><?= lang("App.last_6_months") ?></option>
                        </select>
                        <div id="chartLegendNormal" class="d-flex gap-2 text-white">
                            <span class="small d-flex align-items-center"><i class="fas fa-circle me-1" style="color: #15803d; font-size: 10px;"></i> <?= lang("App.revenue") ?></span>
                            <span class="small d-flex align-items-center"><i class="fas fa-circle me-1" style="color: #c2410c; font-size: 10px;"></i> <?= lang("App.expense") ?></span>
                        </div>
                        <div id="chartLegendCompare" class="d-none flex-wrap gap-2 text-white">
                            <span class="small d-flex align-items-center"><i class="fas fa-circle me-1" style="color: #15803d; font-size: 10px;"></i> <?= lang('App.rev_cur_fy') ?></span>
                            <span class="small d-flex align-items-center"><i class="fas fa-circle me-1" style="color: #c2410c; font-size: 10px;"></i> <?= lang('App.exp_cur_fy') ?></span>
                            <span class="small d-flex align-items-center"><i class="fas fa-circle me-1" style="color: #86efac; font-size: 10px;"></i> <?= lang('App.rev_last_fy') ?></span>
                            <span class="small d-flex align-items-center"><i class="fas fa-circle me-1" style="color: #fdba74; font-size: 10px;"></i> <?= lang('App.exp_last_fy') ?></span>
                        </div>
                    </div>
                </div>
                <div class="card-body chart-body-wrap">
                    <canvas id="mainBarChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Category Breakdown Row -->
    <div class="row compact-row mb-3">
        <div class="col-xl-4 col-md-6 mb-3 mb-xl-0">
            <div class="card chart-card card-info h-100 mb-0">
                <div class="card-header d-flex justify-content-between align-items-center gap-1">
                    <span class="text-truncate"><?= lang("App.revenue_by_category") ?></span>
                    <select id="revenueCategoryFilter" class="form-select form-select-sm border-0 fw-semibold text-white" style="background-color: rgba(255,255,255,0.18); width: auto; font-size: 0.72rem; padding: 2px 22px 2px 8px; cursor: pointer; border-radius: 6px;">
                        <option value="current_month" style="color:#000;" selected>Current Month</option>
                        <option value="last_month" style="color:#000;">Last Month</option>
                        <option value="current_fy" style="color:#000;">Current FY</option>
                        <option value="last_fy" style="color:#000;">Last FY</option>
                    </select>
                </div>
                <div class="card-body d-flex flex-column p-3">
                    <div style="position: relative; height: 200px; width: 100%; flex: 0 0 auto; padding: 4px;">
                        <canvas id="categoryDoughnutChart"></canvas>
                    </div>
                    <div id="revCatLegend" class="mt-3 cat-legend-grid"></div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-md-6 mb-3 mb-xl-0">
            <div class="card chart-card card-warning h-100 mb-0">
                <div class="card-header d-flex justify-content-between align-items-center gap-1">
                    <span class="text-truncate"><?= lang("App.purchase_by_category") ?></span>
                    <select id="purchaseCategoryFilter" class="form-select form-select-sm border-0 fw-semibold text-dark" style="background-color: rgba(255,255,255,0.55); width: auto; font-size: 0.72rem; padding: 2px 22px 2px 8px; cursor: pointer; border-radius: 6px;">
                        <option value="current_month" style="color:#000;" selected>Current Month</option>
                        <option value="last_month" style="color:#000;">Last Month</option>
                        <option value="current_fy" style="color:#000;">Current FY</option>
                        <option value="last_fy" style="color:#000;">Last FY</option>
                    </select>
                </div>
                <div class="card-body d-flex flex-column p-3">
                    <div style="position: relative; height: 200px; width: 100%; flex: 0 0 auto; padding: 4px;">
                        <canvas id="purchaseCategoryDoughnutChart"></canvas>
                    </div>
                    <div id="purCatLegend" class="mt-3 cat-legend-grid"></div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-md-12">
            <div class="card chart-card card-danger h-100 mb-0">
                <div class="card-header d-flex justify-content-between align-items-center gap-1">
                    <span class="text-truncate"><?= lang("App.expense_single") ?></span>
                    <select id="expenseCategoryFilter" class="form-select form-select-sm border-0 fw-semibold text-white" style="background-color: rgba(255,255,255,0.18); width: auto; font-size: 0.72rem; padding: 2px 22px 2px 8px; cursor: pointer; border-radius: 6px;">
                        <option value="current_month" style="color:#000;" selected>Current Month</option>
                        <option value="last_month" style="color:#000;">Last Month</option>
                        <option value="current_fy" style="color:#000;">Current FY</option>
                        <option value="last_fy" style="color:#000;">Last FY</option>
                    </select>
                </div>
                <div class="card-body d-flex flex-column p-3">
                    <div style="position: relative; height: 200px; width: 100%; flex: 0 0 auto; padding: 4px;">
                        <canvas id="expenseCategoryDoughnutChart"></canvas>
                    </div>
                    <div id="expCatLegend" class="mt-3 cat-legend-grid"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Data Grid -->
    <div class="row compact-row">
        <!-- Top Products -->
        <div class="col-xl-4 col-md-6 mb-3">
            <div class="card list-card border-0 card-success">
                <div class="card-header fw-bold d-flex justify-content-between align-items-center">
                    <span style="font-size: 0.85rem;"><?= lang("App.top_performing_products") ?></span>
                    <select id="topProductsFilter" class="form-select form-select-sm border-0 fw-semibold text-white" style="background-color: rgba(255,255,255,0.15); width: auto; font-size: 0.72rem; padding: 2px 24px 2px 8px; cursor: pointer; border-radius: 6px;">
                        <option value="current_fy" style="color:#000;" selected><?= lang('App.this_fy') ?></option>
                        <option value="last_fy" style="color:#000;"><?= lang('App.last_fy') ?></option>
                        <option value="12m" style="color:#000;"><?= lang('App.last_12m') ?></option>
                        <option value="compare_both" style="color:#000;"><?= lang('App.compare_both_fy') ?></option>
                    </select>
                </div>
                <div class="card-body px-3 list-card-body-min">
                    <div id="topProductsContainer" class="list-group list-group-flush">
                        <?php foreach ($topProducts as $index => $prod): ?>
                            <a href="<?= !empty($prod['product_id']) ? site_url('products/view/' . $prod['product_id']) : site_url('products') ?>" class="list-group-item list-group-item-action px-0 d-flex align-items-center gap-2 border-bottom border-light text-decoration-none">
                                <div class="bg-primary bg-opacity-10 rounded text-primary fw-bold text-center" style="width: 32px; height: 32px; line-height: 32px; flex: 0 0 auto;">
                                    <?= $index + 1 ?>
                                </div>
                                <div style="min-width: 0; flex: 1 1 auto;">
                                    <div class="fw-bold text-dark small" style="white-space: normal; word-break: break-word;"><?= esc($prod['product_name']) ?></div>
                                    <div class="text-muted small"><?= lang('App.vol_short') ?>: <?= number_format($prod['total_qty']) ?> <?= lang('App.units') ?></div>
                                </div>
                                <div class="text-end fw-bolder text-success" style="font-size: 0.85rem; flex: 0 0 auto; white-space: nowrap;">
                                    ₹<?= number_format($prod['total_revenue'], 2) ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                        <?php if(empty($topProducts)): ?>
                            <div class="text-center text-muted small py-4"><?= lang('App.no_data_available') ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- <?= lang("App.top_customers") ?> -->
        <div class="col-xl-4 col-md-6 mb-3">
            <div class="card list-card border-0 card-secondary">
                <div class="card-header fw-bold d-flex justify-content-between align-items-center">
                    <span style="font-size: 0.85rem;"><?= lang("App.top_customers") ?></span>
                    <select id="topCustomersFilter" class="form-select form-select-sm border-0 fw-semibold text-white" style="background-color: rgba(255,255,255,0.15); width: auto; font-size: 0.72rem; padding: 2px 24px 2px 8px; cursor: pointer; border-radius: 6px;">
                        <option value="current_fy" style="color:#000;" selected><?= lang('App.this_fy') ?></option>
                        <option value="last_fy" style="color:#000;"><?= lang('App.last_fy') ?></option>
                        <option value="12m" style="color:#000;"><?= lang('App.last_12m') ?></option>
                        <option value="compare_both" style="color:#000;"><?= lang('App.compare_both_fy') ?></option>
                    </select>
                </div>
                <div class="card-body px-3 list-card-body-min">
                    <div id="topCustomersContainer" class="list-group list-group-flush">
                        <?php foreach ($topCustomers as $index => $cust): ?>
                            <a href="<?= !empty($cust['customer_id']) ? site_url('customers/view/' . $cust['customer_id']) : site_url('customers') ?>" class="list-group-item list-group-item-action px-0 d-flex align-items-center gap-2 border-bottom border-light text-decoration-none">
                                <div class="bg-info bg-opacity-10 rounded-circle text-info fw-bold text-center" style="width: 32px; height: 32px; line-height: 32px; font-size: 14px; flex: 0 0 auto;">
                                    <?= substr($cust['name'] ?? 'C', 0, 1) ?>
                                </div>
                                <div style="min-width: 0; flex: 1 1 auto;">
                                    <div class="fw-bold text-dark small" style="white-space: normal; word-break: break-word;"><?= esc($cust['name']) ?></div>
                                    <div class="text-muted small"><?= lang('App.orders') ?>: <?= $cust['total_orders'] ?></div>
                                </div>
                                <div class="text-end fw-bolder text-primary" style="font-size: 0.85rem; flex: 0 0 auto; white-space: nowrap;">
                                    ₹<?= number_format($cust['total_spent'], 2) ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                        <?php if(empty($topCustomers)): ?>
                            <div class="text-center text-muted small py-4"><?= lang('App.no_data_available') ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- <?= lang("App.recent_activity") ?> -->
        <div class="col-xl-4 col-md-12 mb-3">
            <div class="card list-card border-0 card-warning h-100">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span class="fw-bold text-white"><?= lang("App.recent_activity") ?></span>
                    <ul class="nav nav-pills nav-sm" id="recentTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active py-1 px-3 recent-tab-btn" id="inv-tab" data-bs-toggle="tab" data-bs-target="#inv" type="button" role="tab"><?= lang('App.invoices') ?></button>
                        </li>
                        <li class="nav-item ms-1" role="presentation">
                            <button class="nav-link py-1 px-3 recent-tab-btn" id="bil-tab" data-bs-toggle="tab" data-bs-target="#bil" type="button" role="tab"><?= lang('App.bills') ?></button>
                        </li>
                    </ul>
                </div>
                <style>
                    #recentTab .recent-tab-btn { font-size: 0.8rem; color: rgba(255,255,255,0.8); background: transparent; border-radius: 6px; }
                    #recentTab .recent-tab-btn.active { color: #fff !important; background: rgba(255,255,255,0.24) !important; font-weight: 700; }
                    .recent-activity-item { transition: background-color 0.15s ease; }
                    .recent-activity-item:hover { background-color: #f8fafc; }
                </style>
                <div class="card-body p-0">
                    <div class="tab-content" id="recentTabContent">
                        <div class="tab-pane fade show active" id="inv" role="tabpanel">
                            <?php if (!empty($recentInvoices)): ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($recentInvoices as $inv): ?>
                                        <div class="list-group-item recent-activity-item px-3 py-2" style="cursor: pointer;" onclick="window.location='<?= site_url('invoices/view/' . $inv['id']) ?>'">
                                            <div class="d-flex justify-content-between align-items-center gap-2">
                                                <a href="<?= site_url('invoices/view/' . $inv['id']) ?>" class="fw-bold text-primary text-decoration-none" onclick="event.stopPropagation();">
                                                    <?= esc($inv['invoice_number']) ?>
                                                </a>
                                                <span class="fw-bold text-dark text-nowrap">₹<?= number_format((float) ($inv['total_amount'] ?? 0), 2) ?></span>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-start gap-2 mt-1">
                                                <div class="small" style="min-width: 0; flex: 1 1 auto; white-space: normal; word-break: break-word;">
                                                    <?php if (!empty($inv['customer_id'])): ?>
                                                        <a href="<?= site_url('customers/view/' . $inv['customer_id']) ?>" class="text-secondary text-decoration-none" onclick="event.stopPropagation();">
                                                            <?= esc($inv['customer_name'] ?? 'N/A') ?>
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="text-secondary"><?= esc($inv['customer_name'] ?? 'N/A') ?></span>
                                                    <?php endif; ?>
                                                </div>
                                                <span class="text-muted text-nowrap" style="font-size: 0.72rem; flex: 0 0 auto;">
                                                    <?= date('d M Y', strtotime($inv['invoice_date'])) ?>
                                                </span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center text-muted py-4 small"><?= lang("App.no_recent_invoices") ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="tab-pane fade" id="bil" role="tabpanel">
                            <?php if (!empty($recentBills)): ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($recentBills as $bill): ?>
                                        <div class="list-group-item recent-activity-item px-3 py-2" style="cursor: pointer;" onclick="window.location='<?= site_url('bills/view/' . $bill['id']) ?>'">
                                            <div class="d-flex justify-content-between align-items-center gap-2">
                                                <a href="<?= site_url('bills/view/' . $bill['id']) ?>" class="fw-bold text-warning-emphasis text-decoration-none" onclick="event.stopPropagation();">
                                                    <?= esc($bill['bill_number']) ?>
                                                </a>
                                                <span class="fw-bold text-dark text-nowrap">₹<?= number_format((float) ($bill['total_amount'] ?? 0), 2) ?></span>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-start gap-2 mt-1">
                                                <div class="small" style="min-width: 0; flex: 1 1 auto; white-space: normal; word-break: break-word;">
                                                    <?php if (!empty($bill['vendor_id'])): ?>
                                                        <a href="<?= site_url('vendors/view/' . $bill['vendor_id']) ?>" class="text-secondary text-decoration-none" onclick="event.stopPropagation();">
                                                            <?= esc($bill['vendor_name'] ?? 'N/A') ?>
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="text-secondary"><?= esc($bill['vendor_name'] ?? 'N/A') ?></span>
                                                    <?php endif; ?>
                                                </div>
                                                <span class="text-muted text-nowrap" style="font-size: 0.72rem; flex: 0 0 auto;">
                                                    <?= date('d M Y', strtotime($bill['bill_date'])) ?>
                                                </span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center text-muted py-4 small"><?= lang("App.no_recent_bills") ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        Chart.defaults.font.family = "'Inter', sans-serif";
        Chart.defaults.font.weight = '600';
        Chart.defaults.color = '#64748b';

        // Main Bar Chart
        const mainCtx = document.getElementById('mainBarChart').getContext('2d');
        window.mainChart = new Chart(mainCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($chartLabels) ?>,
                datasets: [
                    { label: 'Revenue', data: <?= json_encode($salesTrend) ?>, backgroundColor: '#15803d', borderRadius: 4, barPercentage: 0.85, categoryPercentage: 0.75 },
                    { label: 'Expense', data: <?= json_encode($purchaseTrend) ?>, backgroundColor: '#c2410c', borderRadius: 4, barPercentage: 0.85, categoryPercentage: 0.75 }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': ₹' + Number(context.raw).toLocaleString('en-IN');
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { borderDash: [2, 2], color: '#f1f5f9' },
                        ticks: {
                            font: { size: window.innerWidth < 992 ? 10 : 12 },
                            callback: function (v) {
                                const num = Number(v);
                                if (window.innerWidth < 992) {
                                    const abs = Math.abs(num);
                                    if (abs >= 10000000) return '₹' + (num / 10000000).toFixed(1).replace(/\.0$/, '') + 'Cr';
                                    if (abs >= 100000) return '₹' + (num / 100000).toFixed(1).replace(/\.0$/, '') + 'L';
                                    if (abs >= 1000) return '₹' + (num / 1000).toFixed(1).replace(/\.0$/, '') + 'K';
                                }
                                return '₹' + num.toLocaleString('en-IN');
                            }
                        }
                    },
                    x: {
                        grid: { display: false },
                        ticks: {
                            autoSkip: true,
                            maxRotation: window.innerWidth < 992 ? 45 : 0,
                            font: { size: window.innerWidth < 992 ? 10 : 12 }
                        }
                    }
                }
            }
        });

        // Filter Logic
        document.getElementById('chartFilter').addEventListener('change', function() {
            let filter = this.value;
            fetch('<?= site_url('dashboard/chart-data') ?>?filter=' + filter)
                .then(res => res.json())
                .then(data => {
                    window.mainChart.data.labels = data.labels;
                    if (data.is_comparison && data.datasets) {
                        window.mainChart.data.datasets = data.datasets;
                        document.getElementById('chartLegendNormal').classList.remove('d-flex');
                        document.getElementById('chartLegendNormal').classList.add('d-none');
                        document.getElementById('chartLegendCompare').classList.remove('d-none');
                        document.getElementById('chartLegendCompare').classList.add('d-flex');
                    } else {
                        window.mainChart.data.datasets = [
                            { label: 'Revenue', data: data.sales, backgroundColor: '#15803d', borderRadius: 4, barPercentage: 0.85, categoryPercentage: 0.75 },
                            { label: 'Expense', data: data.purchases, backgroundColor: '#c2410c', borderRadius: 4, barPercentage: 0.85, categoryPercentage: 0.75 }
                        ];
                        document.getElementById('chartLegendCompare').classList.remove('d-flex');
                        document.getElementById('chartLegendCompare').classList.add('d-none');
                        document.getElementById('chartLegendNormal').classList.remove('d-none');
                        document.getElementById('chartLegendNormal').classList.add('d-flex');
                    }
                    window.mainChart.update();
                })
                .catch(err => console.error("Error fetching chart data:", err));
        });

        const defaultCatStart = <?= json_encode($catStartDate ?? date('Y-m-01')) ?>;
        const defaultCatEnd   = <?= json_encode($catEndDate ?? date('Y-m-t')) ?>;

        function renderCategoryHtmlLegend(chart, containerId, baseUrl) {
            const container = document.getElementById(containerId);
            if (!container || !chart) return;
            const labels = chart.data.labels || [];
            const dataset = (chart.data.datasets && chart.data.datasets[0]) || {};
            const values = dataset.data || [];
            const colors = dataset.backgroundColor || [];
            container.innerHTML = '';

            if (!labels.length) {
                container.innerHTML = '<span class="text-muted small">No data</span>';
                return;
            }

            const startDate = chart.startDate || defaultCatStart;
            const endDate   = chart.endDate || defaultCatEnd;

            labels.forEach((label, i) => {
                const num = parseFloat(values[i] || 0);
                const formatted = '₹' + num.toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
                const color = colors[i] || '#64748b';
                const href = baseUrl + '?category=' + encodeURIComponent(label) + '&date_from=' + encodeURIComponent(startDate) + '&date_to=' + encodeURIComponent(endDate);

                const item = document.createElement('a');
                item.href = href;
                item.target = '_blank';
                item.rel = 'noopener noreferrer';
                item.className = 'btn btn-light btn-sm border px-2 py-1 text-center w-100 text-decoration-none cat-legend-item';
                item.title = 'View ' + label + ' records';

                const top = document.createElement('div');
                top.className = 'd-flex align-items-center justify-content-center gap-1';
                top.style.cssText = 'font-size: 0.7rem; color: #475569;';

                const dot = document.createElement('span');
                dot.style.cssText = 'width: 8px; height: 8px; border-radius: 50%; display: inline-block; flex: 0 0 auto; background-color: ' + color + ';';

                const lbl = document.createElement('span');
                lbl.style.cssText = 'word-break: normal; overflow-wrap: break-word;';
                lbl.textContent = label;

                const val = document.createElement('div');
                val.className = 'fw-bold text-dark cat-legend-val';
                val.textContent = formatted;

                top.appendChild(dot);
                top.appendChild(lbl);
                item.appendChild(top);
                item.appendChild(val);

                container.appendChild(item);
            });
        }

        // Category Doughnut Chart
        const catCtx = document.getElementById('categoryDoughnutChart').getContext('2d');
        window.revCatChart = new Chart(catCtx, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(array_column($categorySales, 'label')) ?>,
                datasets: [{
                    data: <?= json_encode(array_map('floatval', array_column($categorySales, 'value'))) ?>,
                    backgroundColor: ['#4f46e5', '#10b981', '#f59e0b', '#0ea5e9', '#ec4899', '#64748b'],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false, cutout: '68%',
                layout: { padding: 10 },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) {
                                const val = parseFloat(ctx.parsed || 0);
                                return ' ' + ctx.label + ': ₹' + val.toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
                            }
                        }
                    }
                }
            }
        });
        window.revCatChart.startDate = defaultCatStart;
        window.revCatChart.endDate   = defaultCatEnd;
        renderCategoryHtmlLegend(window.revCatChart, 'revCatLegend', '<?= site_url('invoices') ?>');

        // Purchase by Category Doughnut Chart
        const purchCatEl = document.getElementById('purchaseCategoryDoughnutChart');
        if (purchCatEl) {
            window.purchCatChart = new Chart(purchCatEl.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: <?= json_encode(array_column($categoryPurchases ?? [], 'label')) ?>,
                    datasets: [{
                        data: <?= json_encode(array_map('floatval', array_column($categoryPurchases ?? [], 'value'))) ?>,
                        backgroundColor: ['#c2410c', '#0284c7', '#7c3aed', '#16a34a', '#d97706', '#64748b'],
                        borderWidth: 0,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false, cutout: '68%',
                    layout: { padding: 10 },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(ctx) {
                                    const val = parseFloat(ctx.parsed || 0);
                                    return ' ' + ctx.label + ': ₹' + val.toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
                                }
                            }
                        }
                    }
                }
            });
            window.purchCatChart.startDate = defaultCatStart;
            window.purchCatChart.endDate   = defaultCatEnd;
            renderCategoryHtmlLegend(window.purchCatChart, 'purCatLegend', '<?= site_url('bills') ?>');
        }

        // Expense Doughnut Chart
        const expCatEl = document.getElementById('expenseCategoryDoughnutChart');
        if (expCatEl) {
            window.expCatChart = new Chart(expCatEl.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: <?= json_encode(array_column($categoryExpenses ?? [], 'label')) ?>,
                    datasets: [{
                        data: <?= json_encode(array_map('floatval', array_column($categoryExpenses ?? [], 'value'))) ?>,
                        backgroundColor: ['#dc2626', '#ea580c', '#d97706', '#0d9488', '#2563eb', '#7c3aed', '#db2777', '#64748b'],
                        borderWidth: 0,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false, cutout: '68%',
                    layout: { padding: 10 },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(ctx) {
                                    const val = parseFloat(ctx.parsed || 0);
                                    return ' ' + ctx.label + ': ₹' + val.toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
                                }
                            }
                        }
                    }
                }
            });
            window.expCatChart.startDate = defaultCatStart;
            window.expCatChart.endDate   = defaultCatEnd;
            renderCategoryHtmlLegend(window.expCatChart, 'expCatLegend', '<?= site_url('expenses') ?>');
        }

        function bindCategoryFilter(selectId, type, chartGetter, legendId, baseUrl) {
            const sel = document.getElementById(selectId);
            if (!sel) return;
            sel.addEventListener('change', function() {
                const chart = chartGetter();
                if (!chart) return;
                fetch('<?= site_url('dashboard/category-chart-data') ?>?type=' + encodeURIComponent(type) + '&period=' + encodeURIComponent(this.value))
                    .then(r => r.json())
                    .then(data => {
                        chart.data.labels = data.labels || [];
                        chart.data.datasets[0].data = data.values || [];
                        if (data.start_date) chart.startDate = data.start_date;
                        if (data.end_date) chart.endDate = data.end_date;
                        chart.update();
                        renderCategoryHtmlLegend(chart, legendId, baseUrl);
                    })
                    .catch(err => console.error('Error updating category chart:', err));
            });
        }
        bindCategoryFilter('revenueCategoryFilter', 'revenue', () => window.revCatChart, 'revCatLegend', '<?= site_url('invoices') ?>');
        bindCategoryFilter('purchaseCategoryFilter', 'purchase', () => window.purchCatChart, 'purCatLegend', '<?= site_url('bills') ?>');
        bindCategoryFilter('expenseCategoryFilter', 'expense', () => window.expCatChart, 'expCatLegend', '<?= site_url('expenses') ?>');

        // Top Products Filter
        const topProductsFilter = document.getElementById('topProductsFilter');
        if (topProductsFilter) {
            topProductsFilter.addEventListener('change', function() {
                const filter = this.value;
                const container = document.getElementById('topProductsContainer');
                container.innerHTML = '<div class="text-center py-4"><div class="spinner-border spinner-border-sm text-primary"></div></div>';

                fetch('<?= site_url('dashboard/top-data') ?>?filter=' + filter)
                    .then(res => res.json())
                    .then(data => {
                        let html = '';
                        if (data.is_comparison) {
                            html += '<div class="fw-bold small text-muted text-uppercase mb-2" style="font-size: 0.68rem;">' + data.current_fy_label + ' (<?= esc(lang('App.current'), 'js') ?>)</div>';
                            if (data.current_products && data.current_products.length > 0) {
                                data.current_products.forEach((prod, i) => {
                                    html += renderProductRow(prod, i + 1, 'bg-primary text-primary');
                                });
                            } else {
                                html += '<div class="text-muted small py-1"><?= esc(lang('App.no_data'), 'js') ?></div>';
                            }

                            html += '<div class="fw-bold small text-muted text-uppercase mt-3 mb-2" style="font-size: 0.68rem;">' + data.last_fy_label + ' (<?= esc(lang('App.previous'), 'js') ?>)</div>';
                            if (data.last_products && data.last_products.length > 0) {
                                data.last_products.forEach((prod, i) => {
                                    html += renderProductRow(prod, i + 1, 'bg-secondary text-secondary');
                                });
                            } else {
                                html += '<div class="text-muted small py-1"><?= esc(lang('App.no_data'), 'js') ?></div>';
                            }
                        } else {
                            if (data.products && data.products.length > 0) {
                                data.products.forEach((prod, i) => {
                                    html += renderProductRow(prod, i + 1, 'bg-primary text-primary');
                                });
                            } else {
                                html = '<div class="text-center text-muted small py-4"><?= esc(lang('App.no_data_available'), 'js') ?></div>';
                            }
                        }
                        container.innerHTML = html;
                    })
                    .catch(err => {
                        console.error('Error fetching top products:', err);
                        container.innerHTML = '<div class="text-center text-danger small py-4"><?= esc(lang('App.failed_to_load_data'), 'js') ?></div>';
                    });
            });
        }

        // Top Customers Filter
        const topCustomersFilter = document.getElementById('topCustomersFilter');
        if (topCustomersFilter) {
            topCustomersFilter.addEventListener('change', function() {
                const filter = this.value;
                const container = document.getElementById('topCustomersContainer');
                container.innerHTML = '<div class="text-center py-4"><div class="spinner-border spinner-border-sm text-info"></div></div>';

                fetch('<?= site_url('dashboard/top-data') ?>?filter=' + filter)
                    .then(res => res.json())
                    .then(data => {
                        let html = '';
                        if (data.is_comparison) {
                            html += '<div class="fw-bold small text-muted text-uppercase mb-2" style="font-size: 0.68rem;">' + data.current_fy_label + ' (<?= esc(lang('App.current'), 'js') ?>)</div>';
                            if (data.current_customers && data.current_customers.length > 0) {
                                data.current_customers.forEach((cust, i) => {
                                    html += renderCustomerRow(cust, 'bg-info text-info');
                                });
                            } else {
                                html += '<div class="text-muted small py-1"><?= esc(lang('App.no_data'), 'js') ?></div>';
                            }

                            html += '<div class="fw-bold small text-muted text-uppercase mt-3 mb-2" style="font-size: 0.68rem;">' + data.last_fy_label + ' (<?= esc(lang('App.previous'), 'js') ?>)</div>';
                            if (data.last_customers && data.last_customers.length > 0) {
                                data.last_customers.forEach((cust, i) => {
                                    html += renderCustomerRow(cust, 'bg-secondary text-secondary');
                                });
                            } else {
                                html += '<div class="text-muted small py-1"><?= esc(lang('App.no_data'), 'js') ?></div>';
                            }
                        } else {
                            if (data.customers && data.customers.length > 0) {
                                data.customers.forEach((cust, i) => {
                                    html += renderCustomerRow(cust, 'bg-info text-info');
                                });
                            } else {
                                html = '<div class="text-center text-muted small py-4"><?= esc(lang('App.no_data_available'), 'js') ?></div>';
                            }
                        }
                        container.innerHTML = html;
                    })
                    .catch(err => {
                        console.error('Error fetching top customers:', err);
                        container.innerHTML = '<div class="text-center text-danger small py-4"><?= esc(lang('App.failed_to_load_data'), 'js') ?></div>';
                    });
            });
        }

        function renderProductRow(prod, rank, badgeClass) {
            const href = prod.product_id ? ('<?= site_url('products/view/') ?>' + prod.product_id) : '<?= site_url('products') ?>';
            return `
                <a href="${href}" class="list-group-item list-group-item-action px-0 d-flex align-items-center gap-2 border-bottom border-light text-decoration-none">
                    <div class="${badgeClass} bg-opacity-10 rounded fw-bold text-center" style="width: 32px; height: 32px; line-height: 32px; flex: 0 0 auto;">
                        ${rank}
                    </div>
                    <div style="min-width: 0; flex: 1 1 auto;">
                        <div class="fw-bold text-dark small" style="white-space: normal; word-break: break-word;">${escapeHtml(prod.product_name)}</div>
                        <div class="text-muted small"><?= esc(lang('App.vol_short'), 'js') ?>: ${Number(prod.total_qty).toLocaleString()} <?= esc(lang('App.units'), 'js') ?></div>
                    </div>
                    <div class="text-end fw-bolder text-success" style="font-size: 0.85rem; flex: 0 0 auto; white-space: nowrap;">
                        ₹${Number(prod.total_revenue).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})}
                    </div>
                </a>
            `;
        }

        function renderCustomerRow(cust, badgeClass) {
            const initial = (cust.name || 'C').charAt(0).toUpperCase();
            const href = cust.customer_id ? ('<?= site_url('customers/view/') ?>' + cust.customer_id) : '<?= site_url('customers') ?>';
            return `
                <a href="${href}" class="list-group-item list-group-item-action px-0 d-flex align-items-center gap-2 border-bottom border-light text-decoration-none">
                    <div class="${badgeClass} bg-opacity-10 rounded-circle fw-bold text-center" style="width: 32px; height: 32px; line-height: 32px; font-size: 14px; flex: 0 0 auto;">
                        ${initial}
                    </div>
                    <div style="min-width: 0; flex: 1 1 auto;">
                        <div class="fw-bold text-dark small" style="white-space: normal; word-break: break-word;">${escapeHtml(cust.name)}</div>
                        <div class="text-muted small"><?= esc(lang('App.orders'), 'js') ?>: ${cust.total_orders}</div>
                    </div>
                    <div class="text-end fw-bolder text-primary" style="font-size: 0.85rem; flex: 0 0 auto; white-space: nowrap;">
                        ₹${Number(cust.total_spent).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})}
                    </div>
                </a>
            `;
        }

        function escapeHtml(str) {
            if (!str) return '';
            return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }
    });
</script>
<?= $this->endSection() ?>