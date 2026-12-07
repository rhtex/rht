<?= $this->extend('layouts/master') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h4 class="mb-0"><i class="fab fa-amazon text-warning me-2"></i>Amazon E-Commerce Orders</h4>
        <div class="text-muted small">
            Track Amazon Seller Central orders, fulfillment status, tracking &amp; payouts
            <?php if (!empty($lastSyncAt)): ?>
                &middot; Last synced: <strong><?= esc(date('d M Y, h:i A', strtotime($lastSyncAt))) ?></strong>
            <?php endif; ?>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= site_url('settings/integrations/amazon') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-cog me-1"></i> Amazon Settings
        </a>
        <button type="button" class="btn btn-outline-info btn-sm" data-bs-toggle="modal" data-bs-target="#importAmazonReportModal">
            <i class="fas fa-file-upload me-1"></i> Import Seller Report
        </button>
        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#manualAmazonOrderModal">
            <i class="fas fa-plus me-1"></i> Add Order
        </button>
        <form action="<?= site_url('amazon_orders/sync') ?>" method="post" class="d-inline">
            <?= csrf_field() ?>
            <input type="hidden" name="days" value="30">
            <button type="submit" class="btn btn-warning btn-sm fw-semibold" <?= !$amazonEnabled ? 'title="Enable Amazon SP-API in Settings first"' : '' ?>>
                <i class="fas fa-sync-alt me-1"></i> Sync SP-API
            </button>
        </form>
    </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-1"></i> <?= esc(session()->getFlashdata('success')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-triangle me-1"></i> <?= esc(session()->getFlashdata('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Summary KPIs -->
<div class="row g-2 mb-3">
    <div class="col-6 col-md-4 col-lg">
        <div class="bt-stat bg-white p-3 rounded shadow-sm border-start border-4 border-primary h-100">
            <div class="text-muted small">Total Orders</div>
            <div class="fs-4 fw-bold"><?= number_format((int) ($stats['total_orders'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg">
        <div class="bt-stat bg-white p-3 rounded shadow-sm border-start border-4 border-warning h-100">
            <div class="text-muted small">Pending / Unshipped</div>
            <div class="fs-4 fw-bold text-warning"><?= number_format((int) ($stats['pending_orders'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg">
        <div class="bt-stat bg-white p-3 rounded shadow-sm border-start border-4 border-success h-100">
            <div class="text-muted small">Shipped</div>
            <div class="fs-4 fw-bold text-success"><?= number_format((int) ($stats['shipped_orders'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-6 col-lg">
        <div class="bt-stat bg-white p-3 rounded shadow-sm border-start border-4 border-danger h-100">
            <div class="text-muted small">Cancelled / Returned</div>
            <div class="fs-4 fw-bold text-danger"><?= number_format((int) ($stats['cancelled_returned'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-lg">
        <div class="bt-stat bg-white p-3 rounded shadow-sm border-start border-4 border-info h-100">
            <div class="text-muted small">Gross Sales (Est. Payout)</div>
            <div class="fs-5 fw-bold text-info">&#8377;<?= number_format((float) ($stats['total_sales'] ?? 0), 2) ?></div>
            <div class="small text-muted">Net: &#8377;<?= number_format((float) ($stats['total_payout'] ?? 0), 2) ?></div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card shadow-sm border-0 mb-3">
    <div class="card-body py-2">
        <form method="get" action="<?= site_url('amazon_orders') ?>" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <label class="form-label small text-muted mb-1">Search Order ID / SKU / Buyer</label>
                <input type="text" name="search" class="form-control form-control-sm" placeholder="408-..., SKU, City, Buyer" value="<?= esc($filters['search'] ?? '') ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small text-muted mb-1">Amazon Status</label>
                <select name="order_status" class="form-select form-select-sm">
                    <option value="">All</option>
                    <?php foreach (['Pending', 'Unshipped', 'PartiallyShipped', 'Shipped', 'Canceled', 'Unfulfillable'] as $st): ?>
                        <option value="<?= esc($st) ?>" <?= ($filters['order_status'] ?? '') === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small text-muted mb-1">ERP Processing</label>
                <select name="processing_status" class="form-select form-select-sm">
                    <option value="">All</option>
                    <?php foreach (['New', 'Packing', 'Ready to Ship', 'Shipped', 'Delivered', 'Cancelled', 'Returned'] as $pst): ?>
                        <option value="<?= esc($pst) ?>" <?= ($filters['processing_status'] ?? '') === $pst ? 'selected' : '' ?>><?= esc($pst) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-1">
                <label class="form-label small text-muted mb-1">Channel</label>
                <select name="fulfillment_channel" class="form-select form-select-sm">
                    <option value="">All</option>
                    <option value="MFN" <?= ($filters['fulfillment_channel'] ?? '') === 'MFN' ? 'selected' : '' ?>>MFN</option>
                    <option value="AFN" <?= ($filters['fulfillment_channel'] ?? '') === 'AFN' ? 'selected' : '' ?>>AFN (FBA)</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small text-muted mb-1">From Date</label>
                <input type="date" name="from_date" class="form-control form-control-sm" value="<?= esc($filters['from_date'] ?? '') ?>">
            </div>
            <div class="col-6 col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="fas fa-filter me-1"></i> Filter</button>
                <a href="<?= site_url('amazon_orders') ?>" class="btn btn-outline-secondary btn-sm"><i class="fas fa-times"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Orders List -->
<div class="card shadow-sm border-0">
    <div class="card-body p-0">
        <?php if (empty($orders)): ?>
            <div class="text-center py-5 px-3 text-muted">
                <i class="fab fa-amazon fa-3x text-warning mb-3 opacity-75"></i>
                <h5>No Amazon Orders Found</h5>
                <p class="small mb-3">Sync orders using Amazon SP-API or upload a Seller Central Order Report (.tsv / .csv).</p>
                <div class="d-flex justify-content-center gap-2 flex-wrap">
                    <button type="button" class="btn btn-outline-info btn-sm" data-bs-toggle="modal" data-bs-target="#importAmazonReportModal">
                        <i class="fas fa-file-upload me-1"></i> Import Seller Report
                    </button>
                    <a href="<?= site_url('settings/integrations/amazon') ?>" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-cog me-1"></i> Configure SP-API
                    </a>
                </div>
            </div>
        <?php else: ?>
            <!-- Mobile Card View -->
            <div class="erp-mobile-list p-2">
                <?php foreach ($orders as $o): ?>
                    <div class="card mb-2 border shadow-sm">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <a href="<?= site_url('amazon_orders/view/' . $o['id']) ?>" class="fw-bold text-decoration-none font-monospace">
                                    <?= esc($o['amazon_order_id']) ?>
                                </a>
                                <span class="badge bg-<?= $o['order_status'] === 'Shipped' ? 'success' : ($o['order_status'] === 'Canceled' ? 'danger' : 'warning text-dark') ?>">
                                    <?= esc($o['order_status']) ?>
                                </span>
                            </div>
                            <div class="small text-muted mb-2">
                                <?= !empty($o['purchase_date']) ? esc(date('d M Y, h:i A', strtotime($o['purchase_date']))) : '-' ?>
                                &middot; <?= esc($o['fulfillment_channel']) ?>
                                &middot; <?= (int) $o['total_qty'] ?> qty
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="small">
                                    <strong><?= esc($o['buyer_name'] ?: 'Amazon Customer') ?></strong>
                                    <?php if (!empty($o['shipping_city'])): ?>
                                        <span class="text-muted"> (<?= esc($o['shipping_city']) ?>)</span>
                                    <?php endif; ?>
                                </div>
                                <div class="fw-bold">&#8377;<?= number_format((float) $o['order_total'], 2) ?></div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top">
                                <span class="badge bg-light text-dark border">ERP: <?= esc($o['erp_processing_status']) ?></span>
                                <a href="<?= site_url('amazon_orders/view/' . $o['id']) ?>" class="btn btn-sm btn-outline-primary">Process / View</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Desktop Table View -->
            <div class="erp-desktop-wrap table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Order ID &amp; Date</th>
                            <th>Buyer / Destination</th>
                            <th>Channel</th>
                            <th class="text-center">Items</th>
                            <th>Amazon Status</th>
                            <th>ERP Processing</th>
                            <th class="text-end">Total / Payout</th>
                            <th>ERP Invoice</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $o): ?>
                            <tr>
                                <td>
                                    <a href="<?= site_url('amazon_orders/view/' . $o['id']) ?>" class="fw-bold text-decoration-none font-monospace">
                                        <?= esc($o['amazon_order_id']) ?>
                                    </a>
                                    <div class="small text-muted">
                                        <?= !empty($o['purchase_date']) ? esc(date('d M Y, h:i A', strtotime($o['purchase_date']))) : '-' ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= esc($o['buyer_name'] ?: 'Amazon Customer') ?></div>
                                    <div class="small text-muted">
                                        <?= esc(trim(($o['shipping_city'] ?? '') . (!empty($o['shipping_state']) ? ', ' . $o['shipping_state'] : ''))) ?: '-' ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $o['fulfillment_channel'] === 'AFN' ? 'info text-dark' : 'secondary' ?>">
                                        <?= esc($o['fulfillment_channel'] === 'AFN' ? 'FBA (AFN)' : 'Seller (MFN)') ?>
                                    </span>
                                    <div class="small text-muted"><?= esc($o['payment_method'] ?? 'Prepaid') ?></div>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border"><?= (int) $o['total_qty'] ?> pcs</span>
                                </td>
                                <td>
                                    <?php
                                        $amzBadge = match ($o['order_status']) {
                                            'Shipped' => 'success',
                                            'Canceled', 'Cancelled', 'Unfulfillable' => 'danger',
                                            'Unshipped', 'PartiallyShipped' => 'warning text-dark',
                                            default => 'secondary',
                                        };
                                    ?>
                                    <span class="badge bg-<?= $amzBadge ?>"><?= esc($o['order_status']) ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border"><?= esc($o['erp_processing_status']) ?></span>
                                    <?php if (!empty($o['tracking_number'])): ?>
                                        <div class="small text-muted font-monospace"><?= esc($o['tracking_number']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="fw-bold">&#8377;<?= number_format((float) $o['order_total'], 2) ?></div>
                                    <div class="small text-success">Net: &#8377;<?= number_format((float) $o['net_payout'], 2) ?></div>
                                </td>
                                <td>
                                    <?php if (!empty($o['invoice_id'])): ?>
                                        <a href="<?= site_url('invoices/view/' . $o['invoice_id']) ?>" class="badge bg-success-subtle text-success text-decoration-none border border-success-subtle">
                                            <?= esc($o['invoice_number'] ?: ('INV #' . $o['invoice_id'])) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small">Not Linked</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="<?= site_url('amazon_orders/view/' . $o['id']) ?>" class="btn btn-sm btn-outline-primary" title="View & Process">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Import Seller Central Report Modal -->
<div class="modal fade" id="importAmazonReportModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= site_url('amazon_orders/import-report') ?>" method="post" enctype="multipart/form-data" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-file-upload text-info me-2"></i>Import Amazon Seller Order Report</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">
                    Download your Order Report from <strong>Seller Central &rarr; Orders &rarr; Order Reports</strong> and upload the <code>.txt</code>, <code>.tsv</code>, or <code>.csv</code> file here.
                </p>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Order Report File (.tsv / .txt / .csv)</label>
                    <input type="file" name="report_file" class="form-control" accept=".tsv,.txt,.csv" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-info text-white"><i class="fas fa-upload me-1"></i> Import Orders</button>
            </div>
        </form>
    </div>
</div>

<!-- Manual Amazon Order Modal -->
<div class="modal fade" id="manualAmazonOrderModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="<?= site_url('amazon_orders/store-manual') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title"><i class="fab fa-amazon text-warning me-2"></i>Record Amazon Order Manually</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Amazon Order ID *</label>
                        <input type="text" name="amazon_order_id" class="form-control font-monospace" placeholder="e.g. 408-1234567-8901234" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Order Date</label>
                        <input type="datetime-local" name="purchase_date" class="form-control" value="<?= date('Y-m-d\TH:i') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Channel</label>
                        <select name="fulfillment_channel" class="form-select">
                            <option value="MFN">MFN (Easy Ship / Self)</option>
                            <option value="AFN">AFN (FBA)</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Buyer Name</label>
                        <input type="text" name="buyer_name" class="form-control" placeholder="Customer Name">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Shipping City</label>
                        <input type="text" name="shipping_city" class="form-control" placeholder="City">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Shipping State</label>
                        <input type="text" name="shipping_state" class="form-control" placeholder="State">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Seller SKU</label>
                        <input type="text" name="seller_sku" class="form-control" placeholder="ERP Product Code / SKU">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Item Title *</label>
                        <input type="text" name="title" class="form-control" placeholder="Product Name" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Qty *</label>
                        <input type="number" name="quantity" class="form-control" min="1" value="1" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Item Price (&#8377;)</label>
                        <input type="number" step="0.01" name="item_price" class="form-control" value="0.00" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Tax (&#8377;)</label>
                        <input type="number" step="0.01" name="item_tax" class="form-control" value="0.00">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Shipping (&#8377;)</label>
                        <input type="number" step="0.01" name="shipping_price" class="form-control" value="0.00">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Save Order</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
