<?= $this->extend('layouts/master') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h4 class="mb-0">
            <i class="fab fa-amazon text-warning me-2"></i>
            Order <span class="font-monospace"><?= esc($order['amazon_order_id']) ?></span>
        </h4>
        <div class="text-muted small">
            Purchased: <?= !empty($order['purchase_date']) ? esc(date('d M Y, h:i A', strtotime($order['purchase_date']))) : '-' ?>
            &middot; <?= esc($order['sales_channel'] ?? 'Amazon.in') ?>
            &middot; <?= esc($order['fulfillment_channel'] === 'AFN' ? 'FBA (Amazon Fulfilled)' : 'MFN (Merchant Fulfilled)') ?>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= site_url('amazon_orders') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1"></i> Back to Orders
        </a>
        <?php if (!empty($order['invoice_id'])): ?>
            <a href="<?= site_url('invoices/view/' . $order['invoice_id']) ?>" class="btn btn-success btn-sm">
                <i class="fas fa-file-invoice me-1"></i> View ERP Invoice (<?= esc($order['invoice_number'] ?: ('#' . $order['invoice_id'])) ?>)
            </a>
        <?php endif; ?>
        <form action="<?= site_url('amazon_orders/delete/' . $order['id']) ?>" method="post" onsubmit="return confirm('Delete this Amazon order record?');">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-danger btn-sm">
                <i class="fas fa-trash me-1"></i> Delete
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

<div class="row g-3">
    <div class="col-lg-8">
        <!-- Buyer & Shipping Details -->
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6 border-end-lg">
                        <div class="text-muted small text-uppercase fw-bold mb-1">Buyer &amp; Shipping Address</div>
                        <div class="fw-bold"><?= esc($order['buyer_name'] ?: 'Amazon Customer') ?></div>
                        <?php if (!empty($order['shipping_address_line1'])): ?>
                            <div class="small"><?= esc($order['shipping_address_line1']) ?></div>
                        <?php endif; ?>
                        <div class="small text-muted">
                            <?= esc(trim(($order['shipping_city'] ?? '') . ', ' . ($order['shipping_state'] ?? '') . ' ' . ($order['shipping_postal_code'] ?? ''), ', ')) ?>
                            <?= !empty($order['shipping_country']) ? ' (' . esc($order['shipping_country']) . ')' : '' ?>
                        </div>
                        <?php if (!empty($order['buyer_phone'])): ?>
                            <div class="small mt-1"><i class="fas fa-phone me-1 text-muted"></i> <?= esc($order['buyer_phone']) ?></div>
                        <?php endif; ?>
                        <?php if (!empty($order['buyer_email'])): ?>
                            <div class="small"><i class="fas fa-envelope me-1 text-muted"></i> <?= esc($order['buyer_email']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small text-uppercase fw-bold mb-1">Marketplace &amp; Payment Info</div>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted">Amazon Status:</span>
                            <span class="badge bg-<?= $order['order_status'] === 'Shipped' ? 'success' : 'warning text-dark' ?>"><?= esc($order['order_status']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted">ERP Processing:</span>
                            <span class="badge bg-info text-dark"><?= esc($order['erp_processing_status']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted">Payment Method:</span>
                            <span class="fw-semibold"><?= esc($order['payment_method'] ?? 'Prepaid') ?></span>
                        </div>
                        <div class="d-flex justify-content-between small">
                            <span class="text-muted">Currency:</span>
                            <span class="fw-semibold"><?= esc($order['currency'] ?? 'INR') ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Order Line Items -->
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold"><i class="fas fa-box-open text-primary me-2"></i>Order Items</h6>
                <span class="badge bg-light text-dark border"><?= count($order['items'] ?? []) ?> Line(s)</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 erp-responsive-items-table">
                        <thead class="table-light">
                            <tr>
                                <th>Product / SKU / ASIN</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Item Price</th>
                                <th class="text-end">Tax</th>
                                <th class="text-end">Shipping</th>
                                <th class="text-end">Line Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $totalQty = 0; ?>
                            <?php foreach ($order['items'] ?? [] as $item): ?>
                                <?php $totalQty += (int) ($item['quantity_ordered'] ?? 0); ?>
                                <tr>
                                    <td data-label="Product">
                                        <div class="fw-semibold"><?= esc($item['title'] ?: 'Amazon Product') ?></div>
                                        <div class="small text-muted font-monospace">
                                            <?php if (!empty($item['seller_sku'])): ?>SKU: <?= esc($item['seller_sku']) ?><?php endif; ?>
                                            <?php if (!empty($item['asin'])): ?> &middot; ASIN: <?= esc($item['asin']) ?><?php endif; ?>
                                        </div>
                                        <?php if (!empty($item['erp_product_name'])): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle small mt-1">
                                                Linked ERP: <?= esc($item['erp_product_name']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Qty" class="text-center fw-bold"><?= (int) $item['quantity_ordered'] ?></td>
                                    <td data-label="Item Price" class="text-end">&#8377;<?= number_format((float) $item['item_price'], 2) ?></td>
                                    <td data-label="Tax" class="text-end">&#8377;<?= number_format((float) $item['item_tax'], 2) ?></td>
                                    <td data-label="Shipping" class="text-end">&#8377;<?= number_format((float) $item['shipping_price'], 2) ?></td>
                                    <td data-label="Line Total" class="text-end fw-bold">&#8377;<?= number_format((float) $item['line_total'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td class="fw-bold">Totals (<?= $totalQty ?> pcs)</td>
                                <td class="text-center fw-bold"><?= $totalQty ?></td>
                                <td colspan="3" class="text-end small text-muted">
                                    Tax: &#8377;<?= number_format((float) $order['tax_total'], 2) ?> &middot;
                                    Shipping: &#8377;<?= number_format((float) $order['shipping_total'], 2) ?> &middot;
                                    Discount: -&#8377;<?= number_format((float) $order['discount_total'], 2) ?>
                                </td>
                                <td class="text-end fw-bold fs-6">&#8377;<?= number_format((float) $order['order_total'], 2) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <!-- ERP Order Processing Form -->
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold"><i class="fas fa-tasks text-warning me-2"></i>ERP Order Processing</h6>
            </div>
            <div class="card-body">
                <form action="<?= site_url('amazon_orders/update-processing/' . $order['id']) ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">ERP Processing Status</label>
                        <select name="erp_processing_status" class="form-select form-select-sm">
                            <?php foreach (['New', 'Packing', 'Ready to Ship', 'Shipped', 'Delivered', 'Cancelled', 'Returned'] as $st): ?>
                                <option value="<?= esc($st) ?>" <?= ($order['erp_processing_status'] ?? '') === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Courier / Carrier Name</label>
                        <input type="text" name="courier_name" class="form-control form-control-sm" placeholder="e.g. Amazon Easy Ship, ATS, Delhivery" value="<?= esc($order['courier_name'] ?? '') ?>">
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-7">
                            <label class="form-label small fw-semibold">Tracking / AWB No.</label>
                            <input type="text" name="tracking_number" class="form-control form-control-sm font-monospace" value="<?= esc($order['tracking_number'] ?? '') ?>">
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-semibold">Shipped Date</label>
                            <input type="date" name="shipped_date" class="form-control form-control-sm" value="<?= esc($order['shipped_date'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Amazon Fee (&#8377;)</label>
                            <input type="number" step="0.01" name="marketplace_fee" class="form-control form-control-sm" value="<?= esc(number_format((float) ($order['marketplace_fee'] ?? 0), 2, '.', '')) ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Est. Net Payout</label>
                            <input type="text" class="form-control form-control-sm bg-light fw-bold text-success" value="&#8377;<?= number_format((float) ($order['net_payout'] ?? 0), 2) ?>" readonly>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Internal Processing Notes</label>
                        <textarea name="notes" rows="2" class="form-control form-control-sm" placeholder="Packing, return, or settlement notes..."><?= esc($order['notes'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="fas fa-save me-1"></i> Update Order Processing
                    </button>
                </form>
            </div>
        </div>

        <!-- Convert to ERP Invoice -->
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold"><i class="fas fa-file-invoice text-success me-2"></i>ERP Billing &amp; Invoice</h6>
            </div>
            <div class="card-body">
                <?php if (!empty($order['invoice_id'])): ?>
                    <p class="small text-success mb-2"><i class="fas fa-check-circle me-1"></i> Linked to ERP Invoice <strong><?= esc($order['invoice_number'] ?: ('#' . $order['invoice_id'])) ?></strong>.</p>
                    <a href="<?= site_url('invoices/view/' . $order['invoice_id']) ?>" class="btn btn-success btn-sm w-100">
                        <i class="fas fa-external-link-alt me-1"></i> Open ERP Invoice
                    </a>
                <?php else: ?>
                    <form action="<?= site_url('amazon_orders/create-invoice/' . $order['id']) ?>" method="post">
                        <?= csrf_field() ?>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Select ERP Customer</label>
                            <select name="customer_id" class="form-select form-select-sm" required>
                                <option value="">-- Choose Customer --</option>
                                <?php foreach ($customers as $cust): ?>
                                    <option value="<?= (int) $cust['id'] ?>" <?= ((string) $defaultCustomerId === (string) $cust['id']) ? 'selected' : '' ?>>
                                        <?= esc($cust['name'] . (!empty($cust['contact_person']) ? ' (' . $cust['contact_person'] . ')' : '')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-outline-success btn-sm w-100">
                            <i class="fas fa-file-invoice-dollar me-1"></i> Create ERP Invoice
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
