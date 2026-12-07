<?= $this->extend('layouts/master') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h4 class="mb-0"><i class="fab fa-amazon text-warning me-2"></i>Amazon Products &amp; Catalog</h4>
        <div class="text-muted small">Manage standalone Amazon Seller SKUs, ASINs, FNSKUs, pricing, GST &amp; inventory</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <form action="<?= site_url('amazon_products/sync-from-orders') ?>" method="post" class="d-inline">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-info btn-sm">
                <i class="fas fa-sync-alt me-1"></i> Sync SKUs from Orders
            </button>
        </form>
        <button type="button" class="btn btn-primary btn-sm" onclick="openAmazonProductModal()">
            <i class="fas fa-plus me-1"></i> Add Amazon Product
        </button>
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

<!-- KPI Summary -->
<div class="row g-2 mb-3">
    <div class="col-6 col-md-3">
        <div class="bt-stat bg-white p-3 rounded shadow-sm border-start border-4 border-primary h-100">
            <div class="text-muted small">Total SKUs</div>
            <div class="fs-4 fw-bold"><?= number_format((int) ($stats['total_skus'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="bt-stat bg-white p-3 rounded shadow-sm border-start border-4 border-success h-100">
            <div class="text-muted small">Active Listings</div>
            <div class="fs-4 fw-bold text-success"><?= number_format((int) ($stats['active_skus'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="bt-stat bg-white p-3 rounded shadow-sm border-start border-4 border-danger h-100">
            <div class="text-muted small">Out of Stock</div>
            <div class="fs-4 fw-bold text-danger"><?= number_format((int) ($stats['out_of_stock'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="bt-stat bg-white p-3 rounded shadow-sm border-start border-4 border-info h-100">
            <div class="text-muted small">Stock Value (<?= number_format((int) ($stats['total_stock_units'] ?? 0)) ?> units)</div>
            <div class="fs-5 fw-bold text-info">&#8377;<?= number_format((float) ($stats['inventory_value'] ?? 0), 2) ?></div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card shadow-sm border-0 mb-3">
    <div class="card-body py-2">
        <form method="get" action="<?= site_url('amazon_products') ?>" class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
                <label class="form-label small text-muted mb-1">Search SKU / ASIN / FNSKU / Title</label>
                <input type="text" name="search" class="form-control form-control-sm" placeholder="SKU, ASIN, Product title, Brand..." value="<?= esc($filters['search'] ?? '') ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small text-muted mb-1">Fulfillment</label>
                <select name="fulfillment_type" class="form-select form-select-sm">
                    <option value="">All</option>
                    <option value="MFN" <?= ($filters['fulfillment_type'] ?? '') === 'MFN' ? 'selected' : '' ?>>MFN (Seller)</option>
                    <option value="AFN" <?= ($filters['fulfillment_type'] ?? '') === 'AFN' ? 'selected' : '' ?>>AFN (FBA)</option>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small text-muted mb-1">Listing Status</label>
                <select name="listing_status" class="form-select form-select-sm">
                    <option value="">All</option>
                    <?php foreach (['Active', 'Inactive', 'Out of Stock', 'Suppressed'] as $st): ?>
                        <option value="<?= esc($st) ?>" <?= ($filters['listing_status'] ?? '') === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="fas fa-filter me-1"></i> Filter</button>
                <a href="<?= site_url('amazon_products') ?>" class="btn btn-outline-secondary btn-sm"><i class="fas fa-times"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Catalog Table -->
<div class="card shadow-sm border-0">
    <div class="card-body p-0">
        <?php if (empty($products)): ?>
            <div class="text-center py-5 px-3 text-muted">
                <i class="fas fa-boxes fa-3x text-warning mb-3 opacity-75"></i>
                <h5>No Amazon Products Yet</h5>
                <p class="small mb-3">Add your Amazon SKUs manually or click <strong>Sync SKUs from Orders</strong> to populate from existing orders.</p>
            </div>
        <?php else: ?>
            <!-- Mobile Card View -->
            <div class="erp-mobile-list p-2">
                <?php foreach ($products as $p): ?>
                    <div class="card mb-2 border shadow-sm">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <span class="fw-bold font-monospace"><?= esc($p['seller_sku']) ?></span>
                                <span class="badge bg-<?= $p['listing_status'] === 'Active' ? 'success' : ($p['listing_status'] === 'Out of Stock' ? 'danger' : 'secondary') ?>">
                                    <?= esc($p['listing_status']) ?>
                                </span>
                            </div>
                            <div class="fw-semibold small mb-1"><?= esc($p['title']) ?></div>
                            <div class="small text-muted mb-2">
                                <?= !empty($p['asin']) ? 'ASIN: ' . esc($p['asin']) . ' &middot; ' : '' ?>
                                <?= esc($p['fulfillment_type']) ?> &middot; Sold: <?= (int) $p['total_sold_qty'] ?>
                            </div>
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                <div>
                                    <span class="fw-bold">&#8377;<?= number_format((float) $p['selling_price'], 2) ?></span>
                                    <span class="small text-muted ms-2">Stock: <strong><?= (int) $p['stock_qty'] ?></strong></span>
                                </div>
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-primary" onclick='openAmazonProductModal(<?= json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit</button>
                                </div>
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
                            <th>Seller SKU / ASIN</th>
                            <th>Product Title &amp; Brand</th>
                            <th>Fulfillment</th>
                            <th class="text-end">MRP / Selling</th>
                            <th class="text-center">GST %</th>
                            <th class="text-center">Stock / Sold</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $p): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold font-monospace"><?= esc($p['seller_sku']) ?></div>
                                    <div class="small text-muted font-monospace">
                                        <?= !empty($p['asin']) ? 'ASIN: ' . esc($p['asin']) : '-' ?>
                                        <?= !empty($p['fnsku']) ? ' &middot; ' . esc($p['fnsku']) : '' ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= esc($p['title']) ?></div>
                                    <div class="small text-muted">
                                        <?= esc(trim(($p['brand'] ?? '') . (!empty($p['category']) ? ' · ' . $p['category'] : ''))) ?: '-' ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $p['fulfillment_type'] === 'AFN' ? 'info text-dark' : 'secondary' ?>">
                                        <?= esc($p['fulfillment_type'] === 'AFN' ? 'FBA (AFN)' : 'Seller (MFN)') ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="fw-bold">&#8377;<?= number_format((float) $p['selling_price'], 2) ?></div>
                                    <?php if ((float) $p['mrp'] > 0): ?>
                                        <div class="small text-muted text-decoration-line-through">&#8377;<?= number_format((float) $p['mrp'], 2) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center"><?= number_format((float) $p['gst_rate'], 1) ?>%</td>
                                <td class="text-center">
                                    <span class="badge bg-<?= ((int) $p['stock_qty'] <= 0) ? 'danger' : 'light text-dark border' ?>">
                                        <?= (int) $p['stock_qty'] ?> avail
                                    </span>
                                    <div class="small text-muted"><?= (int) $p['total_sold_qty'] ?> sold</div>
                                </td>
                                <td>
                                    <?php
                                        $badge = match ($p['listing_status']) {
                                            'Active' => 'success',
                                            'Out of Stock', 'Suppressed' => 'danger',
                                            default => 'secondary',
                                        };
                                    ?>
                                    <span class="badge bg-<?= $badge ?>"><?= esc($p['listing_status']) ?></span>
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-primary" onclick='openAmazonProductModal(<?= json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <form action="<?= site_url('amazon_products/delete/' . $p['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Delete SKU <?= esc($p['seller_sku']) ?>?');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add / Edit Amazon Product Modal -->
<div class="modal fade" id="amazonProductModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="<?= site_url('amazon_products/save') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="amz_prod_id" value="0">
            <div class="modal-header">
                <h5 class="modal-title" id="amzProdModalTitle"><i class="fab fa-amazon text-warning me-2"></i>Add Amazon Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Seller SKU *</label>
                        <input type="text" name="seller_sku" id="amz_prod_sku" class="form-control font-monospace" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">ASIN</label>
                        <input type="text" name="asin" id="amz_prod_asin" class="form-control font-monospace" placeholder="B0XXXXXXXX">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">FNSKU (FBA)</label>
                        <input type="text" name="fnsku" id="amz_prod_fnsku" class="form-control font-monospace" placeholder="X00XXXXXXX">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Listing Title *</label>
                        <input type="text" name="title" id="amz_prod_title" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Brand</label>
                        <input type="text" name="brand" id="amz_prod_brand" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Category</label>
                        <input type="text" name="category" id="amz_prod_category" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Fulfillment Type</label>
                        <select name="fulfillment_type" id="amz_prod_fulfillment" class="form-select">
                            <option value="MFN">MFN (Merchant Fulfilled)</option>
                            <option value="AFN">AFN (FBA)</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">MRP (&#8377;)</label>
                        <input type="number" step="0.01" name="mrp" id="amz_prod_mrp" class="form-control" value="0.00">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Selling Price (&#8377;)</label>
                        <input type="number" step="0.01" name="selling_price" id="amz_prod_price" class="form-control" value="0.00">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">GST Rate (%)</label>
                        <input type="number" step="0.01" name="gst_rate" id="amz_prod_gst" class="form-control" value="5.00">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Listing Status</label>
                        <select name="listing_status" id="amz_prod_status" class="form-select">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                            <option value="Out of Stock">Out of Stock</option>
                            <option value="Suppressed">Suppressed</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Available Stock Qty</label>
                        <input type="number" name="stock_qty" id="amz_prod_stock" class="form-control" value="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Reserved Qty</label>
                        <input type="number" name="reserved_qty" id="amz_prod_reserved" class="form-control" value="0">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Catalog Notes</label>
                        <textarea name="notes" id="amz_prod_notes" rows="2" class="form-control"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Save Product</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAmazonProductModal(data) {
    const isEdit = !!data;
    document.getElementById('amzProdModalTitle').innerHTML = isEdit
        ? '<i class="fab fa-amazon text-warning me-2"></i>Edit Amazon Product'
        : '<i class="fab fa-amazon text-warning me-2"></i>Add Amazon Product';

    document.getElementById('amz_prod_id').value = isEdit ? data.id : 0;
    document.getElementById('amz_prod_sku').value = isEdit ? (data.seller_sku || '') : '';
    document.getElementById('amz_prod_asin').value = isEdit ? (data.asin || '') : '';
    document.getElementById('amz_prod_fnsku').value = isEdit ? (data.fnsku || '') : '';
    document.getElementById('amz_prod_title').value = isEdit ? (data.title || '') : '';
    document.getElementById('amz_prod_brand').value = isEdit ? (data.brand || '') : '';
    document.getElementById('amz_prod_category').value = isEdit ? (data.category || '') : '';
    document.getElementById('amz_prod_fulfillment').value = isEdit ? (data.fulfillment_type || 'MFN') : 'MFN';
    document.getElementById('amz_prod_mrp').value = isEdit ? (data.mrp || '0.00') : '0.00';
    document.getElementById('amz_prod_price').value = isEdit ? (data.selling_price || '0.00') : '0.00';
    document.getElementById('amz_prod_gst').value = isEdit ? (data.gst_rate || '0.00') : '5.00';
    document.getElementById('amz_prod_status').value = isEdit ? (data.listing_status || 'Active') : 'Active';
    document.getElementById('amz_prod_stock').value = isEdit ? (data.stock_qty || 0) : 0;
    document.getElementById('amz_prod_reserved').value = isEdit ? (data.reserved_qty || 0) : 0;
    document.getElementById('amz_prod_notes').value = isEdit ? (data.notes || '') : '';

    new bootstrap.Modal(document.getElementById('amazonProductModal')).show();
}
</script>
<?= $this->endSection() ?>
