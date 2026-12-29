<?= $this->extend('layouts/master') ?>

<?= $this->section('content') ?>
<?php
$companyState = strtolower(trim((string) get_setting('company_state', 'Tamil Nadu')));
$existingItems = $po['items'] ?? [];
?>
<div class="container-fluid px-2 px-sm-3">
    <div class="row mb-2 align-items-center">
        <div class="col-12 col-sm-6">
            <h1 class="m-0 text-dark fs-4 fs-sm-3"><?= esc($title) ?></h1>
        </div>
        <div class="col-sm-6 d-none d-sm-block">
            <ol class="breadcrumb float-sm-end mb-0">
                <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>"><?= lang('App.home') ?></a></li>
                <li class="breadcrumb-item"><a href="<?= base_url('purchase_orders') ?>"><?= lang('App.purchase_orders') ?></a></li>
                <li class="breadcrumb-item active"><?= $po ? lang('App.edit') : lang('App.create_new') ?></li>
            </ol>
        </div>
    </div>

    <form id="poForm" action="<?= $po ? site_url('purchase_orders/update/' . $po['id']) : site_url('purchase_orders/store') ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="is_inter_state" id="isInterStateField" value="<?= (int) ($po['is_inter_state'] ?? 0) ?>">

<style>
    .gst-container { font-size: 0.85rem; }
    .gst-container .form-label { font-weight: 600; margin-bottom: 2px; color: #444; font-size: 0.75rem; text-transform: uppercase; }
    .gst-container .form-control, .gst-container .form-select { font-size: 0.85rem; padding: 5px 8px; border-radius: 6px; border: 1px solid #e2e8f0; height: auto; box-shadow: 0 1px 2px rgba(0,0,0,0.02); transition: all 0.2s ease; }
    .gst-container .form-control:focus, .gst-container .form-select:focus { border-color: #94a3b8; box-shadow: 0 0 0 3px rgba(148, 163, 184, 0.15); }
    .gst-container .select2-container--bootstrap-5 .select2-selection { font-size: 0.85rem; padding: 2px 4px; border-radius: 6px; border: 1px solid #e2e8f0; min-height: 32px; }
    .gst-table th { background-color: #f8fafc !important; color: #475569; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; vertical-align: middle; padding: 8px 6px !important; border-bottom: 2px solid #e2e8f0 !important; }
    .gst-table td { padding: 4px !important; vertical-align: middle; }
    .gst-table .form-control, .gst-table .form-select { border: 1px solid #e2e8f0; background: #fff; }
    .gst-table .form-control:focus, .gst-table .form-select:focus { border-color: #86b7fe; }
    .gst-summary-table td { padding: 6px 12px; vertical-align: middle; border-bottom: 1px solid #dee2e6; }
    .gst-summary-label { font-weight: 600; color: #333; }
    .grand-total-row { background-color: #f8fafc; color: #334155; font-size: 1.1rem; font-weight: bold; }
    .glass-overlay { position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(255,255,255,0.85); backdrop-filter: blur(2px); z-index: 10; display: flex; flex-direction: column; align-items: center; justify-content: center; opacity: 0; pointer-events: none; transition: opacity 0.2s ease; }
    .glass-overlay.active { opacity: 1; pointer-events: all; }
    .gst-container .select2-container { width: 100% !important; max-width: 100% !important; min-width: 0 !important; }
    .gst-container .select2-container .select2-selection--single .select2-selection__rendered { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    @media (min-width: 992px) {
        .border-end-lg { border-right: 1px solid var(--bs-border-color, #dee2e6) !important; }
        .border-bottom-lg-0 { border-bottom: 0 !important; }
    }
    @media (max-width: 1199.98px) {
        .gst-container .form-control, .gst-container .form-select { min-height: 40px; font-size: 0.92rem; padding: 6px 10px; }
        .gst-container .select2-container { margin-bottom: 6px; }
        .gst-container .select2-container .select2-selection--single { min-height: 40px !important; height: auto !important; display: flex; align-items: center; }
        #itemsTable { display: block !important; width: 100% !important; min-width: 0 !important; max-width: 100% !important; border: 0; }
        #itemsTable thead { display: none; }
        #itemsTable tbody { display: block; width: 100% !important; padding: 10px; background: #f8fafc; }
        #itemsTable tbody tr.item-row { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 10px; width: 100% !important; background: #fff; border: 1px solid #cbd5e1; border-radius: 10px; padding: 12px; margin-bottom: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        #itemsTable tbody tr.item-row:last-child { margin-bottom: 0; }
        #itemsTable tbody tr.item-row > td { display: block; width: 100% !important; border: 0 !important; padding: 0 !important; text-align: left !important; min-width: 0; max-width: 100%; overflow: hidden; white-space: normal !important; }
        #itemsTable tbody tr.item-row > td[data-label]::before { content: attr(data-label); display: block; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: #64748b; margin-bottom: 4px; letter-spacing: 0.3px; }
        #itemsTable tbody tr.item-row > td.bill-col-num { grid-column: 1 / 2; display: flex; align-items: center; font-size: 0.9rem; color: #1e3a8a !important; border-bottom: 1px solid #f1f5f9 !important; padding-bottom: 6px !important; }
        #itemsTable tbody tr.item-row > td.bill-col-num::before { content: "Item #"; display: inline; margin-right: 4px; margin-bottom: 0; font-size: 0.85rem; }
        #itemsTable tbody tr.item-row > td.bill-col-actions { grid-column: 2 / 3; display: flex; justify-content: flex-end; align-items: center; gap: 8px; border-bottom: 1px solid #f1f5f9 !important; padding-bottom: 6px !important; }
        #itemsTable tbody tr.item-row > td.bill-col-product { grid-column: 1 / -1; }
        #itemsTable tbody tr.item-row > td.bill-col-amount { grid-column: 1 / -1; display: flex; justify-content: space-between; align-items: center; background: #eff6ff; border: 1px solid #bfdbfe !important; border-radius: 8px; padding: 8px 12px !important; margin-top: 2px; }
        #itemsTable tbody tr.item-row > td.bill-col-amount::before { margin-bottom: 0; font-size: 0.78rem; color: #1e3a8a; }
        #itemsTable tbody tr.item-row > td.bill-col-amount .item-amount-display { font-size: 1.05rem; color: #1e3a8a; }
        #itemsTable tbody tr.item-row .item-qty, #itemsTable tbody tr.item-row .item-rate, #itemsTable tbody tr.item-row .item-hsn { text-align: left !important; }
        .position-relative > .table-responsive { overflow-x: visible !important; }
    }
    @media (max-width: 575.98px) { #calculatedDiscount { max-width: 100% !important; } }
</style>

<div class="gst-container mb-4">
    <div class="card border-0 rounded-4 shadow-sm overflow-hidden">

        <!-- TOP ROW: Party & Order Details -->
        <div class="row g-0 border-bottom border-secondary-subtle">
            <!-- LEFT: Vendor Details -->
            <div class="col-lg-6 border-bottom border-bottom-lg-0 border-end-lg border-secondary-subtle p-3">
                <div class="d-flex justify-content-between align-items-center rounded-2 px-3 py-2 mb-3 text-white" style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);">
                    <h6 class="fw-bold mb-0 text-uppercase"><i class="fas fa-truck me-1"></i> <?= lang('App.vendors') ?></h6>
                    <span id="taxModeIndicator" class="badge bg-light text-dark">
                        <span id="taxModeText"><?= !empty($po['is_inter_state']) ? 'Inter-State (IGST)' : 'Intra-State (CGST + SGST)' ?></span>
                    </span>
                </div>

                <div class="mb-3">
                    <label class="form-label"><?= lang('App.vendors') ?> <span class="text-danger">*</span></label>
                    <select name="vendor_id" id="vendorSelect" class="form-select select2" required>
                        <option value=""><?= lang('App.select_vendor') ?></option>
                        <?php $selectedVendId = old('vendor_id', $po['vendor_id'] ?? ''); ?>
                        <?php foreach ($vendors as $v): ?>
                            <?php $vState = strtolower(trim((string) ($v['state_name'] ?? ''))); ?>
                            <option value="<?= $v['id'] ?>"
                                    data-state="<?= esc($vState) ?>"
                                    data-phone="<?= esc($v['phone'] ?? '') ?>"
                                    data-gstin="<?= esc($v['gstin'] ?? '') ?>"
                                    data-city="<?= esc($v['city'] ?? '') ?>"
                                    <?= ((string) $selectedVendId === (string) $v['id']) ? 'selected' : '' ?>>
                                <?= esc($v['name']) ?><?= !empty($v['city']) ? ' (' . esc($v['city']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="vendorMetaSection" class="p-2 bg-light rounded border small" style="<?= !empty($selectedVendId) ? '' : 'display: none;' ?>">
                    <div class="row">
                        <div class="col-sm-6"><span class="text-muted"><i class="fas fa-phone me-1"></i> Phone:</span> <span id="vendorPhone" class="fw-semibold">-</span></div>
                        <div class="col-sm-6"><span class="text-muted"><i class="fas fa-map-marker-alt me-1"></i> Location:</span> <span id="vendorCity" class="fw-semibold">-</span></div>
                        <div class="col-sm-12 mt-1"><span class="text-muted"><i class="fas fa-id-card me-1"></i> GSTIN:</span> <span id="vendorGstin" class="badge bg-white text-dark border">-</span></div>
                    </div>
                </div>
            </div>

            <!-- RIGHT: Purchase Order Details -->
            <div class="col-lg-6 p-3 bg-light bg-opacity-25">
                <div class="rounded-2 px-3 py-2 mb-3 text-white" style="background: linear-gradient(135deg, #4338ca 0%, #6366f1 100%);">
                    <h6 class="fw-bold mb-0 text-uppercase"><i class="fas fa-file-signature me-1"></i> Purchase Order Details</h6>
                </div>

                <div class="row g-2">
                    <div class="col-sm-6">
                        <label class="form-label">PO Number <span class="text-danger">*</span></label>
                        <input type="text" name="purchase_order_number" class="form-control fw-bold"
                               value="<?= esc(old('purchase_order_number', $po['purchase_order_number'] ?? $po_number)) ?>" required>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label"><?= lang('App.order_date') ?> <span class="text-danger">*</span></label>
                        <input type="date" name="order_date" class="form-control"
                               value="<?= esc(old('order_date', $po['order_date'] ?? date('Y-m-d'))) ?>" required>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label"><?= lang('App.expected_delivery') ?></label>
                        <input type="date" name="delivery_date" class="form-control"
                               value="<?= esc(old('delivery_date', $po['delivery_date'] ?? date('Y-m-d', strtotime('+7 days')))) ?>">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label"><?= lang('App.status') ?></label>
                        <?php $curStatus = old('status', $po['status'] ?? 'Draft'); ?>
                        <select name="status" class="form-select">
                            <?php foreach (\App\Controllers\PurchaseOrderController::MANUAL_STATUSES as $st): ?>
                                <option value="<?= esc($st) ?>" <?= $curStatus === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-12">
                        <label class="form-label">Reference # / Vendor Quote #</label>
                        <input type="text" name="reference_number" class="form-control"
                               value="<?= esc(old('reference_number', $po['reference_number'] ?? '')) ?>" placeholder="Vendor Quotation / Enquiry Ref">
                    </div>
                </div>
            </div>
        </div>

        <!-- BARCODE & QUICK SCANNER -->
        <div class="d-flex flex-wrap align-items-center gap-2 position-relative text-white border-bottom border-secondary-subtle p-2 px-3" style="background: linear-gradient(135deg, #5b21b6 0%, #7c3aed 100%);">
            <h6 class="mb-0 text-uppercase fw-bold me-2"><i class="fas fa-list me-1"></i> <?= lang('App.item_details') ?></h6>
            <div class="input-group input-group-sm flex-grow-1" style="min-width: 190px; max-width: 320px;">
                <span class="input-group-text bg-white text-dark"><i class="fas fa-barcode"></i></span>
                <input type="text" id="barcodeScannerInput" class="form-control" placeholder="<?= esc(lang('App.scan_barcode_hint')) ?>">
            </div>
            <span id="scanFeedback" class="small text-white-50"></span>

            <div class="ms-sm-auto d-flex gap-2">
                <button type="button" class="btn btn-sm btn-success" id="addEmptyRowBtn">
                    <i class="fas fa-plus me-1"></i> <?= lang('App.add_line_item') ?>
                </button>
            </div>
        </div>

        <!-- ITEMS TABLE CONTAINER WITH GLASS OVERLAY -->
        <div class="position-relative">
            <div id="lineItemsOverlay" class="glass-overlay <?= !empty($selectedVendId) ? '' : 'active' ?>">
                <div class="bg-white p-3 border border-secondary-subtle text-center shadow rounded-3">
                    <i class="fas fa-lock fs-3 text-muted mb-2"></i>
                    <h6 class="fw-bold text-uppercase"><?= lang('App.vendor_required') ?></h6>
                    <p class="small text-muted mb-0"><?= lang('App.vendor_required_hint') ?></p>
                </div>
            </div>
            <div id="tableGlassOverlay" class="glass-overlay">
                <div class="spinner-border text-primary mb-2" role="status"></div>
                <h6 class="fw-bold text-dark">Adding Product via Barcode...</h6>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered gst-table mb-0 align-middle" id="itemsTable">
                    <thead>
                        <tr>
                            <th width="4%" class="text-center">#</th>
                            <th width="34%">Product / Item Description</th>
                            <th width="11%">HSN / SAC</th>
                            <th width="10%" class="text-center">Quantity</th>
                            <th width="12%" class="text-end">Rate (₹)</th>
                            <th width="12%">GST Rate</th>
                            <th width="13%" class="text-end">Amount (₹)</th>
                            <th width="4%" class="text-center"><i class="fas fa-trash"></i></th>
                        </tr>
                    </thead>
                    <tbody id="itemsBody">
                        <?php
                        $rowsToRender = !empty($existingItems) ? $existingItems : [['product_id' => '', 'description' => '', 'hsn_code' => '5208', 'quantity' => 0, 'rate' => 0, 'tax_percentage' => 5]];
                        ?>
                        <?php foreach ($rowsToRender as $index => $item): ?>
                            <tr class="item-row" data-index="<?= $index ?>">
                                <td class="text-center row-number fw-bold text-muted bill-col-num"><?= $index + 1 ?></td>
                                <td class="bill-col-product" data-label="Product / Item Description">
                                    <select name="items[<?= $index ?>][product_id]" class="form-select form-select-sm product-select select2 mb-1">
                                        <option value="">-- Custom Item / Select Product --</option>
                                        <?php foreach ($products as $prod): ?>
                                            <option value="<?= $prod['id'] ?>"
                                                    data-rate="<?= $prod['cost_price'] ?? $prod['purchase_price'] ?? $prod['rate'] ?? 0 ?>"
                                                    data-hsn="<?= esc($prod['hsn_code'] ?? '') ?>"
                                                    data-tax="<?= $prod['tax_percentage'] ?? 0 ?>"
                                                    <?= ((string) ($item['product_id'] ?? '') === (string) $prod['id']) ? 'selected' : '' ?>>
                                                <?= esc($prod['product_name']) ?> <?= !empty($prod['barcode']) ? '(' . esc($prod['barcode']) . ')' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="text" name="items[<?= $index ?>][description]" class="form-control form-control-sm item-desc" value="<?= esc($item['description'] ?? '') ?>" placeholder="Item description">
                                </td>
                                <td data-label="HSN / SAC">
                                    <input type="text" name="items[<?= $index ?>][hsn_code]" class="form-control form-control-sm item-hsn text-center" value="<?= esc($item['hsn_code'] ?? '5208') ?>">
                                </td>
                                <td data-label="Quantity">
                                    <input type="number" step="any" name="items[<?= $index ?>][quantity]" class="form-control form-control-sm item-qty text-center fw-bold" value="<?= (float) ($item['quantity'] ?? 0) ?>" min="0">
                                </td>
                                <td data-label="Rate (₹)">
                                    <input type="number" step="any" name="items[<?= $index ?>][rate]" class="form-control form-control-sm item-rate text-end" value="<?= number_format((float) ($item['rate'] ?? 0), 2, '.', '') ?>" min="0">
                                </td>
                                <td data-label="GST Rate">
                                    <select name="items[<?= $index ?>][tax_percentage]" class="form-select form-select-sm item-tax">
                                        <option value="0" <?= (float) ($item['tax_percentage'] ?? 0) == 0 ? 'selected' : '' ?>>0% GST</option>
                                        <?php foreach ($taxes as $tax): ?>
                                            <option value="<?= $tax['percentage'] ?>" <?= (float) ($item['tax_percentage'] ?? 0) == (float) $tax['percentage'] ? 'selected' : '' ?>>
                                                <?= (float) $tax['percentage'] ?>% GST
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td class="text-end fw-bold bill-col-amount" data-label="Amount (₹)">
                                    <span class="item-amount-display">0.00</span>
                                    <input type="hidden" name="items[<?= $index ?>][amount]" class="item-amount" value="0.00">
                                </td>
                                <td class="text-center bill-col-actions">
                                    <button type="button" class="btn btn-sm text-danger p-0 remove-row-btn" title="Delete Row"><i class="fas fa-trash"></i></button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- BOTTOM ROW: Notes/Terms & Summary -->
        <div class="row g-0 border-top border-secondary-subtle">
            <div class="col-lg-7 p-3 border-bottom border-bottom-lg-0 border-end-lg border-secondary-subtle">
                <div class="mb-3">
                    <label class="form-label"><?= lang('App.notes') ?></label>
                    <textarea name="notes" rows="2" class="form-control" placeholder="<?= esc(lang('App.notes_for_vendor_hint')) ?>"><?= esc(old('notes', $po['notes'] ?? '')) ?></textarea>
                </div>
                <div>
                    <label class="form-label"><?= lang('App.terms_and_conditions') ?></label>
                    <textarea name="terms" rows="2" class="form-control" placeholder="<?= esc(lang('App.terms_hint')) ?>"><?= esc(old('terms', $po['terms'] ?? '')) ?></textarea>
                </div>
            </div>

            <div class="col-lg-5">
                <table class="table table-borderless gst-summary-table mb-0 w-100">
                    <tr>
                        <td width="42%" class="gst-summary-label"><?= lang('App.total_quantity') ?></td>
                        <td width="58%"><input type="text" id="totalQtyDisplay" class="form-control text-end fw-bold bg-light" readonly value="0"></td>
                    </tr>
                    <tr>
                        <td width="42%" class="gst-summary-label"><?= lang('App.taxable_subtotal') ?></td>
                        <td width="58%"><input type="text" id="subtotal" class="form-control text-end fw-bold bg-light" readonly value="0.00"></td>
                    </tr>
                    <tr>
                        <td class="gst-summary-label align-middle"><?= lang('App.less_discount') ?></td>
                        <td>
                            <div class="d-flex flex-column flex-sm-row gap-1">
                                <div class="input-group flex-grow-1">
                                    <input type="number" step="any" name="discount_amount" id="discountAmountInput" class="form-control text-end" value="<?= esc(old('discount_amount', $po['discount_amount'] ?? 0)) ?>" min="0" style="min-width: 60px;">
                                    <select name="discount_type" id="discountType" class="form-select no-select2" style="max-width: 60px; flex: 0 0 60px;">
                                        <option value="Fixed" <?= old('discount_type', $po['discount_type'] ?? 'Fixed') === 'Fixed' ? 'selected' : '' ?>>₹</option>
                                        <option value="Percentage" <?= old('discount_type', $po['discount_type'] ?? 'Fixed') === 'Percentage' ? 'selected' : '' ?>>%</option>
                                    </select>
                                </div>
                                <input type="text" id="calculatedDiscount" class="form-control text-end text-danger bg-light flex-shrink-0" readonly value="0.00" style="max-width: 95px;">
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="gst-summary-label"><?= lang('App.total_taxable_amount') ?></td>
                        <td><input type="text" id="taxableAmount" class="form-control text-end fw-bold bg-light" readonly value="0.00"></td>
                    </tr>

                    <tbody id="taxBreakdownBody"></tbody>

                    <tr>
                        <td class="gst-summary-label border-top border-secondary-subtle"><?= lang('App.total_tax') ?></td>
                        <td class="border-top border-secondary-subtle"><input type="text" id="taxAmount" class="form-control text-end fw-bold bg-light" readonly value="0.00"></td>
                    </tr>
                    <tr>
                        <td class="gst-summary-label"><?= lang('App.add_shipping') ?></td>
                        <td><input type="number" step="any" min="0" name="shipping_charge" id="shippingChargeInput" class="form-control text-end" value="<?= esc(old('shipping_charge', $po['shipping_charge'] ?? 0)) ?>"></td>
                    </tr>
                    <tr>
                        <td class="gst-summary-label">
                            <input type="text" name="adjustment_label" class="form-control form-control-sm" placeholder="Adjustment Label" value="<?= esc(old('adjustment_label', $po['adjustment_label'] ?? 'Adjustment')) ?>">
                        </td>
                        <td><input type="number" step="any" name="adjustment_amount" id="customAdjustmentInput" class="form-control text-end" value="<?= esc(old('adjustment_amount', $po['adjustment_amount'] ?? 0)) ?>"></td>
                    </tr>
                    <tr>
                        <td class="gst-summary-label"><?= lang('App.round_off') ?></td>
                        <td><input type="number" step="any" name="roundoff_amount" id="roundoffInput" class="form-control text-end no-spinner" data-auto="<?= !empty($po) ? 'false' : 'true' ?>" value="<?= esc(number_format((float) ($po['roundoff_amount'] ?? 0), 2, '.', '')) ?>"></td>
                    </tr>
                    <tr class="grand-total-row border-top border-secondary-subtle">
                        <td class="py-3"><?= lang('App.grand_total') ?> (₹)</td>
                        <td class="py-3"><input type="text" id="grandTotalDisplay" class="form-control text-end fw-bold bg-transparent border-0 fs-5" readonly value="0.00"></td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- FOOTER -->
        <div class="card-footer bg-white p-3">
            <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center w-100">
                <a href="<?= site_url('purchase_orders') ?>" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i> <?= lang('App.back_to_list') ?>
                </a>
                <div class="d-flex gap-2 ms-sm-auto">
                    <button type="submit" class="btn btn-primary px-4 shadow-sm">
                        <i class="fas fa-check-circle me-1"></i> <?= $po ? lang('App.update_purchase_order') : lang('App.save_purchase_order') ?>
                    </button>
                </div>
            </div>
        </div>

    </div>
</div>
</form>
</div>

<template id="rowTemplate">
    <tr class="item-row">
        <td class="text-center row-number fw-bold text-muted bill-col-num"></td>
        <td class="bill-col-product" data-label="Product / Item Description">
            <select class="form-select form-select-sm product-select mb-1">
                <option value="">-- Custom Item / Select Product --</option>
                <?php foreach ($products as $prod): ?>
                    <option value="<?= $prod['id'] ?>"
                            data-rate="<?= $prod['cost_price'] ?? $prod['purchase_price'] ?? $prod['rate'] ?? 0 ?>"
                            data-hsn="<?= esc($prod['hsn_code'] ?? '') ?>"
                            data-tax="<?= $prod['tax_percentage'] ?? 0 ?>">
                        <?= esc($prod['product_name']) ?> <?= !empty($prod['barcode']) ? '(' . esc($prod['barcode']) . ')' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="text" class="form-control form-control-sm item-desc" placeholder="Item description">
        </td>
        <td data-label="HSN / SAC">
            <input type="text" class="form-control form-control-sm item-hsn text-center" value="5208">
        </td>
        <td data-label="Quantity">
            <input type="number" step="any" class="form-control form-control-sm item-qty text-center fw-bold" value="0" min="0">
        </td>
        <td data-label="Rate (₹)">
            <input type="number" step="any" class="form-control form-control-sm item-rate text-end" value="0.00" min="0">
        </td>
        <td data-label="GST Rate">
            <select class="form-select form-select-sm item-tax">
                <option value="0">0% GST</option>
                <?php foreach ($taxes as $tax): ?>
                    <option value="<?= $tax['percentage'] ?>"><?= (float) $tax['percentage'] ?>% GST</option>
                <?php endforeach; ?>
            </select>
        </td>
        <td class="text-end fw-bold bill-col-amount" data-label="Amount (₹)">
            <span class="item-amount-display">0.00</span>
            <input type="hidden" class="item-amount" value="0.00">
        </td>
        <td class="text-center bill-col-actions">
            <button type="button" class="btn btn-sm text-danger p-0 remove-row-btn" title="Delete Row"><i class="fas fa-trash"></i></button>
        </td>
    </tr>
</template>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const companyState = <?= json_encode($companyState) ?>;
    let isInterState = <?= (int) ($po['is_inter_state'] ?? 0) ?> === 1;

    function round2(n) { return Math.round((n + Number.EPSILON) * 100) / 100; }

    function updateVendorMeta() {
        const opt = $('#vendorSelect').find(':selected');
        const vid = $('#vendorSelect').val();
        if (vid) {
            $('#lineItemsOverlay').removeClass('active');
            $('#vendorMetaSection').show();
            $('#vendorPhone').text(opt.data('phone') || '-');
            $('#vendorCity').text(opt.data('city') || '-');
            $('#vendorGstin').text(opt.data('gstin') || 'Unregistered');
            const vState = String(opt.data('state') || '').toLowerCase().trim();
            isInterState = Boolean(vState && companyState && vState !== companyState);
            $('#isInterStateField').val(isInterState ? '1' : '0');
            $('#taxModeText').text(isInterState ? 'Inter-State (IGST)' : 'Intra-State (CGST + SGST)');
        } else {
            $('#lineItemsOverlay').addClass('active');
            $('#vendorMetaSection').hide();
        }
        recalculateAll();
    }

    $('#vendorSelect').on('change', updateVendorMeta);

    function addNewRow(productData = null) {
        const tpl = document.getElementById('rowTemplate');
        const clone = tpl.content.cloneNode(true);
        const tr = clone.querySelector('tr');
        document.getElementById('itemsBody').appendChild(tr);
        if (typeof jQuery !== 'undefined' && $.fn.select2) {
            $(tr).find('.product-select').select2({ theme: 'bootstrap-5', width: '100%' });
        }
        reindexRows();

        if (productData) {
            $(tr).find('.product-select').val(productData.id).trigger('change.select2');
            $(tr).find('.item-desc').val(productData.product_name || productData.name || '');
            $(tr).find('.item-hsn').val(productData.hsn_code || '5208');
            $(tr).find('.item-qty').val('1');
            $(tr).find('.item-rate').val(parseFloat(productData.cost_price || productData.purchase_price || productData.rate || 0).toFixed(2));
            if (productData.tax_percentage !== undefined) {
                $(tr).find('.item-tax').val(productData.tax_percentage);
            }
            recalculateRow($(tr));
        }
        recalculateAll();
        return tr;
    }

    function addProductRow(product) {
        let existingRow = null;
        $('#itemsBody .item-row').each(function() {
            if ($(this).find('.product-select').val() == product.id) {
                existingRow = this;
                return false;
            }
        });

        if (existingRow) {
            const qtyInput = $(existingRow).find('.item-qty');
            qtyInput.val(parseFloat(qtyInput.val() || 0) + 1);
            recalculateRow($(existingRow));
            recalculateAll();
        } else {
            const firstRow = $('#itemsBody .item-row').first();
            if (firstRow.length && !firstRow.find('.product-select').val() && !firstRow.find('.item-desc').val()) {
                firstRow.find('.product-select').val(product.id).trigger('change');
                firstRow.find('.item-qty').val('1');
                recalculateRow(firstRow);
                recalculateAll();
            } else {
                addNewRow(product);
            }
        }
    }

    function reindexRows() {
        const rows = $('#itemsBody .item-row');
        rows.each(function(index) {
            $(this).attr('data-index', index);
            $(this).find('.row-number').text(index + 1);
            $(this).find('.product-select').attr('name', `items[${index}][product_id]`);
            $(this).find('.item-desc').attr('name', `items[${index}][description]`);
            $(this).find('.item-hsn').attr('name', `items[${index}][hsn_code]`);
            $(this).find('.item-qty').attr('name', `items[${index}][quantity]`);
            $(this).find('.item-rate').attr('name', `items[${index}][rate]`);
            $(this).find('.item-tax').attr('name', `items[${index}][tax_percentage]`);
            $(this).find('.item-amount').attr('name', `items[${index}][amount]`);
        });
    }

    $('#addEmptyRowBtn').on('click', function() { addNewRow(); });

    $(document).on('input', '.item-desc', function() {
        const tr = $(this).closest('tr');
        if ($(this).val().trim() !== '' && tr.is($('#itemsBody .item-row').last())) {
            addNewRow();
        }
    });

    $(document).on('keydown', '.item-desc', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const tr = $(this).closest('tr');
            let nextRow = tr.next('.item-row');
            if (!nextRow.length) nextRow = $(addNewRow());
            const nextDesc = nextRow.find('.item-desc')[0];
            if (nextDesc) nextDesc.focus();
        }
    });

    $(document).on('change', '.product-select', function() {
        const tr = $(this).closest('tr');
        const selected = $(this).find(':selected');
        const pid = $(this).val();
        if (pid) {
            if (!tr.find('.item-desc').val()) {
                tr.find('.item-desc').val(selected.text().split('(')[0].trim());
            }
            tr.find('.item-hsn').val(selected.data('hsn') || '5208');
            tr.find('.item-rate').val(parseFloat(selected.data('rate') || 0).toFixed(2));
            tr.find('.item-tax').val(selected.data('tax') || 0);
            if (parseFloat(tr.find('.item-qty').val() || 0) === 0) {
                tr.find('.item-qty').val('1');
            }
        }
        recalculateRow(tr);
        recalculateAll();
        if (pid && tr.is($('#itemsBody .item-row').last())) {
            addNewRow();
        }
        if (pid) {
            setTimeout(() => {
                const qtyInput = tr.find('.item-qty')[0];
                if (qtyInput) { qtyInput.focus(); qtyInput.select(); }
            }, 50);
        }
    });

    $(document).on('click', '.remove-row-btn', function() {
        if ($('#itemsBody .item-row').length > 1) {
            $(this).closest('tr').remove();
            reindexRows();
        } else {
            const tr = $(this).closest('tr');
            tr.find('.product-select').val('').trigger('change.select2');
            tr.find('.item-desc').val('');
            tr.find('.item-hsn').val('5208');
            tr.find('.item-qty').val('0');
            tr.find('.item-rate').val('0.00');
            tr.find('.item-tax').val('0');
            recalculateRow(tr);
        }
        recalculateAll();
    });

    $(document).on('input change', '.item-qty, .item-rate, .item-tax', function() {
        recalculateRow($(this).closest('tr'));
        recalculateAll();
    });

    $('#discountType, #discountAmountInput, #shippingChargeInput, #roundoffInput, #customAdjustmentInput').on('input change', function() {
        if (this.id === 'roundoffInput') $(this).data('auto', false);
        recalculateAll();
    });

    function recalculateRow(tr) {
        const qty = parseFloat(tr.find('.item-qty').val()) || 0;
        const rate = parseFloat(tr.find('.item-rate').val()) || 0;
        const amount = qty * rate;
        tr.find('.item-amount-display').text(amount.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        tr.find('.item-amount').val(amount.toFixed(2));
    }

    function recalculateAll() {
        let subtotal = 0;
        let totalQty = 0;
        let taxGroups = {};

        $('#itemsBody .item-row').each(function() {
            const qty = parseFloat($(this).find('.item-qty').val()) || 0;
            const rate = parseFloat($(this).find('.item-rate').val()) || 0;
            const taxPct = parseFloat($(this).find('.item-tax').val()) || 0;
            const lineAmount = qty * rate;
            totalQty += qty;
            subtotal += lineAmount;
            if (lineAmount > 0 && taxPct > 0) {
                taxGroups[taxPct] = (taxGroups[taxPct] || 0) + lineAmount;
            }
        });

        const discVal = parseFloat($('#discountAmountInput').val()) || 0;
        const discType = $('#discountType').val();
        const totalDiscount = discType === 'Percentage' ? round2(subtotal * discVal / 100) : discVal;
        const taxFactor = (subtotal > 0 && totalDiscount > 0) ? Math.max(0, (subtotal - totalDiscount) / subtotal) : 1;

        let totalTax = 0;
        let taxHtml = '';
        Object.keys(taxGroups).sort((a, b) => parseFloat(a) - parseFloat(b)).forEach(rateStr => {
            const rate = parseFloat(rateStr);
            const scaledTax = (taxGroups[rateStr] * taxFactor) * (rate / 100);
            if (isInterState) {
                const igst = round2(scaledTax);
                totalTax += igst;
                taxHtml += `<tr><td class="gst-summary-label text-primary">Add: IGST (${rate}%)</td><td><input type="text" class="form-control text-end text-primary fw-bold bg-light" readonly value="${igst.toFixed(2)}"></td></tr>`;
            } else {
                const half = round2(scaledTax / 2);
                const halfRate = rate / 2;
                totalTax += (half + half);
                taxHtml += `<tr><td class="gst-summary-label text-primary">Add: CGST (${halfRate}%)</td><td><input type="text" class="form-control text-end text-primary fw-bold bg-light" readonly value="${half.toFixed(2)}"></td></tr>`;
                taxHtml += `<tr><td class="gst-summary-label text-primary">Add: SGST (${halfRate}%)</td><td><input type="text" class="form-control text-end text-primary fw-bold bg-light" readonly value="${half.toFixed(2)}"></td></tr>`;
            }
        });
        totalTax = round2(totalTax);
        $('#taxBreakdownBody').html(taxHtml);

        const shipping = Math.max(0, parseFloat($('#shippingChargeInput').val()) || 0);
        const customAdj = parseFloat($('#customAdjustmentInput').val()) || 0;
        let roundoff = parseFloat($('#roundoffInput').val()) || 0;
        const baseGrandTotal = round2((subtotal - totalDiscount) + totalTax + shipping + customAdj);
        let grandTotal = 0;

        if ($('#roundoffInput').data('auto') !== false && $('#roundoffInput').attr('data-auto') !== 'false') {
            grandTotal = Math.round(baseGrandTotal);
            roundoff = round2(grandTotal - baseGrandTotal);
            $('#roundoffInput').val(roundoff.toFixed(2));
        } else {
            grandTotal = Math.max(0, round2(baseGrandTotal + roundoff));
        }

        $('#totalQtyDisplay').val(Number.isInteger(totalQty) ? String(totalQty) : totalQty.toFixed(2));
        $('#subtotal').val(subtotal.toFixed(2));
        $('#calculatedDiscount').val(totalDiscount.toFixed(2));
        $('#taxableAmount').val(Math.max(0, subtotal - totalDiscount).toFixed(2));
        $('#taxAmount').val(totalTax.toFixed(2));
        $('#grandTotalDisplay').val(grandTotal.toFixed(2));
    }

    // Barcode Scanner Lookup
    $('#barcodeScannerInput').on('keydown', function(e) {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        const code = $(this).val().trim();
        if (!code) return;
        $('#tableGlassOverlay').addClass('active');
        fetch(`<?= site_url('master-data/product-by-barcode') ?>?barcode=${encodeURIComponent(code)}`)
            .then(r => r.json())
            .then(res => {
                if (res && res.success && res.product) {
                    addProductRow(res.product);
                    $('#scanFeedback').text('Added: ' + res.product.product_name);
                    $('#barcodeScannerInput').val('');
                } else {
                    $('#scanFeedback').text('Barcode not found: ' + code);
                }
            })
            .catch(() => $('#scanFeedback').text('Scan lookup failed'))
            .finally(() => $('#tableGlassOverlay').removeClass('active'));
    });

    $('#itemsBody .item-row').each(function() { recalculateRow($(this)); });
    updateVendorMeta();
});
</script>
<?= $this->endSection() ?>
