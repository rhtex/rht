<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$isEdit    = !empty($credit);
$actionUrl = $isEdit ? site_url('vendor_credits/update/' . $credit['id']) : site_url('vendor_credits/store');
$vendorId  = old('vendor_id', $credit['vendor_id'] ?? ($prefill_vendor_id ?? ''));
$billId    = old('bill_id', $credit['bill_id'] ?? ($prefill_bill_id ?? ''));
$refNo     = old('reference_no', $credit['reference_no'] ?? $reference_no);
$dateVal   = old('credit_note_date', $credit['credit_note_date'] ?? date('Y-m-d'));
$amountVal = old('amount', $credit['amount'] ?? '0.00');
$notesVal  = old('notes', $credit['notes'] ?? '');
?>

<style>
    .gst-container { font-size: 0.85rem; }
    .gst-container .form-label {
        font-weight: 600;
        margin-bottom: 2px;
        color: #444;
        font-size: 0.75rem;
        text-transform: uppercase;
    }
    .gst-container .form-control, .gst-container .form-select {
        font-size: 0.85rem;
        padding: 5px 8px;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
        height: auto;
        box-shadow: 0 1px 2px rgba(0,0,0,0.02);
        transition: all 0.2s ease;
    }
    .gst-container .form-control:focus, .gst-container .form-select:focus {
        border-color: #94a3b8;
        box-shadow: 0 0 0 3px rgba(148, 163, 184, 0.15);
    }
    .gst-container .select2-container--bootstrap-5 .select2-selection {
        font-size: 0.85rem;
        padding: 2px 4px;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
        min-height: 32px;
    }
    .gst-table th {
        background-color: #f8fafc !important;
        color: #475569;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        vertical-align: middle;
        padding: 8px 6px !important;
        border-bottom: 2px solid #e2e8f0 !important;
    }
    .gst-table td {
        padding: 4px !important;
        vertical-align: middle;
    }
    .gst-table .form-control, .gst-table .form-select {
        border: 1px solid #e2e8f0;
        background-color: #fff;
    }
    .gst-summary-table td {
        padding: 6px 12px;
        vertical-align: middle;
        border-bottom: 1px solid #dee2e6;
    }
    .gst-summary-label { font-weight: 600; color: #333; }
    .grand-total-row { background-color: #e9ecef; font-size: 1.05rem; font-weight: bold; }
    .gst-container input[type="number"]::-webkit-outer-spin-button,
    .gst-container input[type="number"]::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .gst-container input[type="number"] {
        -moz-appearance: textfield;
        appearance: textfield;
    }
</style>

<div class="gst-container container-fluid px-2 px-sm-3 mb-4">
    <form method="post" action="<?= $actionUrl ?>" id="vcForm" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="is_inter_state" id="isInterStateField" value="<?= (int) ($credit['is_inter_state'] ?? 0) ?>">
        <div class="card border-0 rounded-4 shadow-sm overflow-hidden">
            <div class="card-header text-white py-3 px-4 d-flex align-items-center">
                <h5 class="mb-0 fw-bold">
                    <i class="fas fa-undo-alt me-2"></i><?= $isEdit ? 'Edit Vendor Credit / Debit Note' : 'Create Vendor Credit / Debit Note' ?>
                </h5>
                <a href="<?= site_url('vendor_credits') ?>" class="btn btn-sm btn-light text-dark fw-semibold ms-auto">
                    <i class="fas fa-arrow-left me-1"></i> Back
                </a>
            </div>

            <!-- TOP ROW: Vendor & Debit Note Details -->
            <div class="row g-0 border-bottom border-secondary-subtle">
                <!-- LEFT: Vendor Details -->
                <div class="col-lg-6 border-bottom border-bottom-lg-0 border-end-lg border-secondary-subtle p-3">
                    <div class="d-flex justify-content-between align-items-center rounded-2 px-3 py-2 mb-3 text-white" style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);">
                        <h6 class="fw-bold mb-0 text-uppercase"><i class="fas fa-truck me-1"></i> Debit To (Vendor)</h6>
                        <span id="taxModeIndicator" class="badge bg-light text-dark" style="display: none;">
                            <span id="taxModeText">Tax Mode</span>
                        </span>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Select Vendor <span class="text-danger">*</span></label>
                        <select name="vendor_id" id="vendorSelect" class="form-select select2" required>
                            <option value="">-- Search Vendor --</option>
                            <?php foreach ($vendors as $v): ?>
                                <option value="<?= (int) $v['id'] ?>" <?= ((string) $vendorId === (string) $v['id']) ? 'selected' : '' ?>>
                                    <?= esc($v['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div id="vendorDetailsBox" class="p-2 bg-light rounded border border-secondary-subtle small" style="display: none;">
                        <div class="fw-bold text-dark mb-1" id="vNameDisplay"></div>
                        <label class="form-label text-primary mb-1" style="font-size: 0.7rem;">Office / Billing Address</label>
                        <div class="text-muted mb-2 bg-white border rounded p-2" id="vAddressDisplay" style="white-space: pre-wrap; font-size: 0.8rem;"></div>
                        <div class="row g-1 mb-1">
                            <div class="col-sm-6">
                                <span class="text-muted"><i class="fas fa-phone me-1"></i> Phone:</span>
                                <span id="vPhoneDisplay" class="fw-semibold"></span>
                            </div>
                            <div class="col-sm-6">
                                <span class="text-muted"><i class="fab fa-whatsapp text-success me-1"></i> WA:</span>
                                <span id="vWhatsappDisplay" class="fw-semibold"></span>
                            </div>
                        </div>
                        <div class="row g-1">
                            <div class="col-sm-12">
                                <span class="text-muted"><i class="fas fa-id-card me-1"></i> GSTIN:</span>
                                <span id="vGstinDisplay" class="fw-semibold badge bg-white text-dark border"></span>
                                <span id="vGstTypeDisplay" class="badge bg-secondary ms-1"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RIGHT: Voucher Details -->
                <div class="col-lg-6 p-3">
                    <div class="rounded-2 px-3 py-2 mb-3 text-white" style="background: linear-gradient(135deg, #4338ca 0%, #6366f1 100%);">
                        <h6 class="fw-bold text-uppercase mb-0"><i class="fas fa-file-invoice-dollar me-1"></i> Vendor Credit / Debit Note Details</h6>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-sm-6">
                            <label class="form-label">Reference / Debit Note # <span class="text-danger">*</span></label>
                            <input type="text" name="reference_no" class="form-control fw-bold" value="<?= esc($refNo) ?>" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label">Credit / Debit Note Date <span class="text-danger">*</span></label>
                            <input type="date" name="credit_note_date" class="form-control" value="<?= esc($dateVal) ?>" required>
                        </div>
                    </div>

                    <div class="row g-2">
                        <div class="col-12">
                            <label class="form-label">Linked Purchase Bill (Optional)</label>
                            <select name="bill_id" id="billSelect" class="form-select select2">
                                <option value="">-- None / General Vendor Credit --</option>
                                <?php foreach ($bills as $b): ?>
                                    <option value="<?= (int) $b['id'] ?>" <?= ((string) $billId === (string) $b['id']) ? 'selected' : '' ?>>
                                        <?= esc($b['bill_number']) ?> | <?= date('d M Y', strtotime($b['bill_date'])) ?> | ₹<?= number_format((float) $b['total_amount'], 2) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- LINE ITEMS HEADER + BARCODE SCANNER -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 text-white border-bottom border-secondary-subtle p-2 px-3" style="background: linear-gradient(135deg, #5b21b6 0%, #7c3aed 100%);">
                <div class="d-flex align-items-center gap-2">
                    <h6 class="mb-0 text-uppercase fw-bold"><i class="fas fa-list me-1"></i> Item Details</h6>
                    <span id="barcodeStatusMsg" class="badge bg-success-subtle text-success d-none" style="display: none;"></span>
                </div>
                <div class="d-flex flex-wrap gap-2 flex-grow-1 flex-sm-grow-0 justify-content-end">
                    <div class="input-group input-group-sm flex-grow-1" style="min-width: 185px; max-width: 280px;">
                        <span class="input-group-text bg-white"><i class="fas fa-barcode"></i></span>
                        <input type="text" id="barcodeScanner" class="form-control" placeholder="Scan Barcode &amp; Press Enter..." autocomplete="off">
                    </div>
                    <button type="button" id="btnAddVcItem" class="btn btn-sm btn-success">
                        <i class="fas fa-plus"></i> Add Item
                    </button>
                </div>
            </div>

            <!-- LINE ITEMS TABLE -->
            <div class="table-responsive erp-table-wrap-visible p-0 m-0 border-bottom border-secondary-subtle">
                <table class="table table-bordered gst-table mb-0 align-middle erp-responsive-items-table" id="vcItemsTable">
                    <thead>
                        <tr>
                            <th width="4%" class="text-center">#</th>
                            <th width="24%">Product / Item</th>
                            <th width="22%">Description</th>
                            <th width="10%">HSN / SAC</th>
                            <th width="9%" class="text-center">Qty</th>
                            <th width="11%" class="text-end">Rate (₹)</th>
                            <th width="10%">GST %</th>
                            <th width="12%" class="text-end">Amount (₹)</th>
                            <th width="4%" class="text-center"><i class="fas fa-trash"></i></th>
                        </tr>
                    </thead>
                    <tbody id="vcItemsBody">
                        <?php
                        $existingItems = !empty($credit['items']) ? $credit['items'] : [[]];
                        foreach ($existingItems as $idx => $it):
                        ?>
                        <tr class="vc-item-row">
                            <td class="text-center fw-bold text-muted vc-row-num erp-col-num"><?= $idx + 1 ?></td>
                            <td class="erp-col-full" data-label="Product / Item">
                                <select name="items[<?= $idx ?>][product_id]" class="form-select form-select-sm vc-prod-select select2">
                                    <option value="">-- Custom Item --</option>
                                    <?php foreach ($products ?? [] as $p): ?>
                                        <option value="<?= (int) $p['id'] ?>"
                                            data-name="<?= esc($p['product_name']) ?>"
                                            data-hsn="<?= esc($p['hsn_code'] ?? '') ?>"
                                            data-rate="<?= esc($p['selling_price'] ?? 0) ?>"
                                            data-tax="<?= esc($p['tax_percentage'] ?? 0) ?>"
                                            <?= ((int) ($it['product_id'] ?? 0) === (int) $p['id']) ? 'selected' : '' ?>>
                                            <?= esc($p['product_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td class="erp-col-full" data-label="Description"><input type="text" name="items[<?= $idx ?>][description]" class="form-control form-control-sm vc-desc" value="<?= esc($it['description'] ?? '') ?>" placeholder="Item description"></td>
                            <td data-label="HSN / SAC"><input type="text" name="items[<?= $idx ?>][hsn_code]" class="form-control form-control-sm vc-hsn" value="<?= esc($it['hsn_code'] ?? '') ?>"></td>
                            <td data-label="Qty"><input type="number" step="any" min="0.01" name="items[<?= $idx ?>][quantity]" class="form-control form-control-sm text-center vc-qty" value="<?= esc($it['quantity'] ?? 0) ?>"></td>
                            <td data-label="Rate (₹)"><input type="number" step="any" min="0" name="items[<?= $idx ?>][rate]" class="form-control form-control-sm text-end vc-rate" value="<?= esc($it['rate'] ?? 0) ?>"></td>
                            <td data-label="GST %">
                                <select name="items[<?= $idx ?>][tax_percentage]" class="form-select form-select-sm vc-tax">
                                    <option value="0">GST 0%</option>
                                    <?php foreach ($taxes ?? [] as $tx): ?>
                                        <option value="<?= $tx['percentage'] ?>" <?= ((float) ($it['tax_percentage'] ?? 0) == (float) $tx['percentage']) ? 'selected' : '' ?>>
                                            GST <?= $tx['percentage'] + 0 ?>%
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td class="erp-col-amount" data-label="Amount (₹)"><input type="text" class="form-control form-control-sm text-end fw-bold vc-amt bg-light" value="<?= number_format((float) ($it['amount'] ?? 0), 2, '.', '') ?>" readonly></td>
                            <td class="text-center text-nowrap erp-col-actions">
                                <button type="button" class="btn btn-sm btn-link text-success p-0 me-1 vc-add-below" title="Add Row Below"><i class="fas fa-plus-circle"></i></button>
                                <button type="button" class="btn btn-sm btn-link text-danger p-0 vc-del-row" title="Remove"><i class="fas fa-times-circle"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- BOTTOM ROW: Notes & Totals -->
            <div class="row g-0">
                <div class="col-lg-7 border-bottom border-bottom-lg-0 border-end-lg border-secondary-subtle p-3 d-flex flex-column">
                    <?php
                        $selTrType     = old('transport_type', $credit['transport_type'] ?? '');
                        $selTrPaidType = old('transport_paid_type', $credit['transport_paid_type'] ?? '');
                        $selTrName     = old('transport_name', $credit['transport_name'] ?? '');
                        $selTrCost     = old('transport_cost', $credit['transport_cost'] ?? 0);
                        $selTrGst      = old('transport_gst', $credit['transport_gst'] ?? 0);
                        $selTrDel      = old('transport_delivery_charges', $credit['transport_delivery_charges'] ?? 0);
                        $selTrUnload   = old('transport_unloading_cost', $credit['transport_unloading_cost'] ?? 0);
                        $selTrDoorDel  = old('transport_door_delivery_charges', $credit['transport_door_delivery_charges'] ?? 0);
                        $existingLr    = $credit['transport_lr_image'] ?? '';
                        $knownTrNames  = array_column($transports ?? [], 'transport_name');
                        $isTrMode      = ($selTrType === 'Transport');
                    ?>
                    <div class="border rounded p-3 mb-3 bg-light">
                        <div class="fw-bold text-primary small text-uppercase mb-2">
                            <i class="fas fa-truck me-1"></i> Transport &amp; Delivery Details
                        </div>
                        <div class="row g-2">
                            <div class="col-12 col-sm-6">
                                <label class="form-label">Transport Type <span class="text-danger">*</span></label>
                                <select name="transport_type" id="vcTransportType" class="form-select form-select-sm no-select2" required>
                                    <option value="">-- Select Transport Type --</option>
                                    <option value="Transport" <?= $selTrType === 'Transport' ? 'selected' : '' ?>>Transport</option>
                                    <option value="Self Pickup" <?= $selTrType === 'Self Pickup' ? 'selected' : '' ?>>Self Pickup</option>
                                    <option value="Vendor Delivery" <?= $selTrType === 'Vendor Delivery' ? 'selected' : '' ?>>Vendor Delivery</option>
                                </select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label">Paid Type</label>
                                <select name="transport_paid_type" id="vcTransportPaidType" class="form-select form-select-sm no-select2">
                                    <option value="">-- Select Paid Type --</option>
                                    <option value="Topay (Company Paid)" <?= in_array($selTrPaidType, ['Topay (Company Paid)', 'Topay'], true) ? 'selected' : '' ?>>Topay (Company Paid)</option>
                                    <option value="Paid (Vendor Paid)" <?= in_array($selTrPaidType, ['Paid (Vendor Paid)', 'Paid'], true) ? 'selected' : '' ?>>Paid (Vendor Paid)</option>
                                </select>
                            </div>
                            <div class="col-12 vc-transport-only <?= $isTrMode ? '' : 'd-none' ?>">
                                <label class="form-label">Transport Name</label>
                                <select name="transport_name" id="vcTransportName" class="form-select form-select-sm no-select2">
                                    <option value="">-- Search / Select Transport --</option>
                                    <?php foreach ($transports ?? [] as $tr): ?>
                                        <?php
                                            $tName   = (string) ($tr['transport_name'] ?? '');
                                            $tBranch = trim((string) ($tr['branch'] ?? ''));
                                            if (strcasecmp($tBranch, 'Main Branch') === 0) {
                                                $tBranch = '';
                                            }
                                            $tLabel = $tName . ($tBranch !== '' ? ' (' . $tBranch . ')' : '');
                                        ?>
                                        <option value="<?= esc($tName) ?>" <?= $selTrName === $tName ? 'selected' : '' ?>><?= esc($tLabel) ?></option>
                                    <?php endforeach; ?>
                                    <?php if ($selTrName !== '' && !in_array($selTrName, $knownTrNames, true)): ?>
                                        <option value="<?= esc($selTrName) ?>" selected><?= esc($selTrName) ?></option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="col-12 col-sm-4">
                                <label class="form-label">Transport Cost (₹)</label>
                                <input type="number" step="0.01" min="0" name="transport_cost" id="vcTransportCost" class="form-control form-control-sm text-end" value="<?= esc($selTrCost) ?>">
                            </div>
                            <div class="col-6 col-sm-4 vc-transport-only <?= $isTrMode ? '' : 'd-none' ?>">
                                <label class="form-label">Transport GST (%)</label>
                                <select name="transport_gst" id="vcTransportGst" class="form-select form-select-sm no-select2">
                                    <?php foreach ([0, 5, 12, 18, 28] as $gp): ?>
                                        <option value="<?= $gp ?>" <?= ((float) $selTrGst === (float) $gp) ? 'selected' : '' ?>><?= $gp ?>%</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6 col-sm-4 vc-transport-only <?= $isTrMode ? '' : 'd-none' ?>">
                                <label class="form-label">Delivery Charges (₹)</label>
                                <input type="number" step="0.01" min="0" name="transport_delivery_charges" id="vcTransportDelivery" class="form-control form-control-sm text-end" value="<?= esc($selTrDel) ?>">
                            </div>
                            <div class="col-6 col-sm-6">
                                <label class="form-label">Unloading Cost (₹)</label>
                                <input type="number" step="0.01" min="0" name="transport_unloading_cost" id="vcTransportUnloading" class="form-control form-control-sm text-end" value="<?= esc($selTrUnload) ?>">
                            </div>
                            <div class="col-6 col-sm-6 vc-transport-only <?= $isTrMode ? '' : 'd-none' ?>">
                                <label class="form-label">Door Delivery Charges (₹)</label>
                                <input type="number" step="0.01" min="0" name="transport_door_delivery_charges" id="vcTransportDoorDelivery" class="form-control form-control-sm text-end" value="<?= esc($selTrDoorDel) ?>">
                            </div>
                            <div class="col-12 vc-transport-only <?= $isTrMode ? '' : 'd-none' ?>">
                                <label class="form-label">Transport LR Image</label>
                                <div class="input-group input-group-sm">
                                    <input type="file" name="transport_lr_image" id="vcTransportLrImage" class="form-control" accept="image/*">
                                    <button type="button" id="vcTransportCameraBtn" class="btn btn-outline-primary d-xl-none" title="Take Photo">
                                        <i class="fas fa-camera"></i>
                                    </button>
                                </div>
                                <input type="file" id="vcTransportCameraInput" class="d-none" accept="image/*" capture="environment">
                                <div id="vcTransportLrPreview" class="mt-2 <?= empty($existingLr) ? 'd-none' : '' ?>">
                                    <?php if (!empty($existingLr)): ?>
                                        <a href="<?= base_url($existingLr) ?>" class="erp-img-view" data-img-title="Transport LR Image">
                                            <img src="<?= base_url($existingLr) ?>" alt="Transport LR" class="img-thumbnail" style="max-height: 80px;">
                                        </a>
                                    <?php else: ?>
                                        <img src="" alt="Transport LR Preview" class="img-thumbnail" style="max-height: 80px;">
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-12 mt-2 pt-2 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <span class="small text-muted" id="vcTransportBreakdown"></span>
                                <span class="fw-bold text-primary small">
                                    Total Transport Cost: <span id="vcTransportTotalDisplay" class="fs-6">₹0.00</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label">Notes / Reason</label>
                        <textarea name="notes" rows="3" class="form-control bg-light" placeholder="Reason for vendor credit / debit note..."><?= esc($notesVal) ?></textarea>
                    </div>
                </div>
                <div class="col-lg-5">
                    <table class="table table-borderless gst-summary-table mb-0 w-100">
                        <tr>
                            <td width="42%" class="gst-summary-label">Total Quantity</td>
                            <td width="58%"><input type="text" id="vcTotalQty" class="form-control text-end fw-bold bg-light" readonly value="0"></td>
                        </tr>
                        <tr>
                            <td width="42%" class="gst-summary-label">Taxable Subtotal</td>
                            <td width="58%"><input type="text" id="vcSubtotal" class="form-control text-end fw-bold bg-light" readonly value="0.00"></td>
                        </tr>
                        <tr>
                            <td class="gst-summary-label align-middle">Less: Discount</td>
                            <td>
                                <div class="d-flex flex-column flex-sm-row gap-1">
                                    <div class="input-group flex-grow-1">
                                        <input type="number" step="any" name="discount_amount" id="vcDiscountAmount" class="form-control text-end" style="min-width: 60px;"
                                            value="<?= esc(old('discount_amount', $credit['discount_amount'] ?? 0)) ?>" min="0">
                                        <select name="discount_type" id="vcDiscountType" class="form-select no-select2" style="max-width: 60px; flex: 0 0 60px;">
                                            <?php $curDiscType = old('discount_type', $credit['discount_type'] ?? 'Percentage'); ?>
                                            <option value="Percentage" <?= $curDiscType === 'Percentage' ? 'selected' : '' ?>>%</option>
                                            <option value="Fixed" <?= $curDiscType === 'Fixed' ? 'selected' : '' ?>>₹</option>
                                        </select>
                                    </div>
                                    <input type="text" id="vcCalculatedDiscount" class="form-control text-end text-danger bg-light flex-shrink-0" readonly value="0.00" style="max-width: 95px;">
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td class="gst-summary-label">Total Taxable Amount</td>
                            <td><input type="text" id="vcTaxableAmount" class="form-control text-end fw-bold bg-light" readonly value="0.00"></td>
                        </tr>

                        <tbody id="vcTaxBreakdownBody"></tbody>

                        <tr>
                            <td class="gst-summary-label border-top border-secondary-subtle">Total Tax</td>
                            <td class="border-top border-secondary-subtle"><input type="text" id="vcTaxTotal" class="form-control text-end fw-bold bg-light" readonly value="0.00"></td>
                        </tr>
                        <tr>
                            <td class="gst-summary-label">Add: Shipping</td>
                            <td>
                                <input type="number" name="shipping_charge" id="vcShippingCharge" class="form-control text-end"
                                    value="<?= esc(old('shipping_charge', $credit['shipping_charge'] ?? 0)) ?>" min="0" step="any">
                            </td>
                        </tr>
                        <tr>
                            <td class="gst-summary-label">
                                <input type="text" name="adjustment_label" class="form-control form-control-sm" placeholder="Custom Adjustment Label"
                                    value="<?= esc(old('adjustment_label', $credit['adjustment_label'] ?? 'Adjustment')) ?>">
                            </td>
                            <td>
                                <input type="number" step="any" name="adjustment_amount" id="vcAdjustmentAmount" class="form-control text-end"
                                    value="<?= esc(old('adjustment_amount', $credit['adjustment_amount'] ?? 0)) ?>">
                            </td>
                        </tr>
                        <tr>
                            <td class="gst-summary-label">Round Off</td>
                            <td>
                                <input type="number" step="any" name="roundoff_amount" id="vcRoundoffAmount" class="form-control text-end no-spinner"
                                    data-auto="<?= $isEdit ? 'false' : 'true' ?>"
                                    value="<?= esc(number_format((float) old('roundoff_amount', $credit['roundoff_amount'] ?? 0), 2, '.', '')) ?>">
                            </td>
                        </tr>
                        <tr class="grand-total-row border-top border-secondary-subtle">
                            <td class="py-3">Grand Total (₹)</td>
                            <td class="py-3">
                                <input type="number" step="0.01" min="0.01" name="amount" id="totalCreditAmount"
                                    class="form-control text-end fw-bold bg-transparent border-0 fs-5"
                                    value="<?= esc(number_format((float) $amountVal, 2, '.', '')) ?>" required>
                            </td>
                        </tr>
                    </table>
                    <div class="p-3 text-end bg-light border-top border-secondary-subtle">
                        <a href="<?= site_url('vendor_credits') ?>" class="btn btn-secondary me-2">Cancel</a>
                        <button type="submit" class="btn btn-dark fw-bold">
                            <i class="fas fa-save me-1"></i> <?= $isEdit ? 'Update Vendor Credit' : 'Save Vendor Credit' ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const vendorSel       = document.getElementById('vendorSelect');
    const billSel         = document.getElementById('billSelect');
    const itemsBody       = document.getElementById('vcItemsBody');
    const btnAddItem      = document.getElementById('btnAddVcItem');
    const subtotalInp     = document.getElementById('vcSubtotal');
    const discInp         = document.getElementById('vcDiscountAmount');
    const discTypeSel     = document.getElementById('vcDiscountType');
    const calcDiscInp     = document.getElementById('vcCalculatedDiscount');
    const taxableInp      = document.getElementById('vcTaxableAmount');
    const taxBody         = document.getElementById('vcTaxBreakdownBody');
    const taxTotalInp     = document.getElementById('vcTaxTotal');
    const shippingInp     = document.getElementById('vcShippingCharge');
    const customAdjInp    = document.getElementById('vcAdjustmentAmount');
    const roundoffInp     = document.getElementById('vcRoundoffAmount');
    const totalAmountInp  = document.getElementById('totalCreditAmount');
    const interStateField = document.getElementById('isInterStateField');
    let isInterState      = <?= (int) ($credit['is_inter_state'] ?? 0) === 1 ? 'true' : 'false' ?>;
    let rowIdx            = <?= !empty($credit['items']) ? count($credit['items']) : 1 ?>;

    const prodOptionsHtml = `<option value="">-- Custom Item --</option><?php foreach ($products ?? [] as $p): ?><option value="<?= (int) $p['id'] ?>" data-name="<?= esc($p['product_name']) ?>" data-hsn="<?= esc($p['hsn_code'] ?? '') ?>" data-rate="<?= esc($p['selling_price'] ?? 0) ?>" data-tax="<?= esc($p['tax_percentage'] ?? 0) ?>"><?= esc($p['product_name']) ?></option><?php endforeach; ?>`;
    const taxOptionsHtml  = `<option value="0">GST 0%</option><?php foreach ($taxes ?? [] as $tx): ?><option value="<?= $tx['percentage'] ?>">GST <?= $tx['percentage'] + 0 ?>%</option><?php endforeach; ?>`;

    function loadVendorDetails(vid) {
        const box = document.getElementById('vendorDetailsBox');
        const taxInd = document.getElementById('taxModeIndicator');
        if (!vid) {
            if (box) box.style.display = 'none';
            if (taxInd) taxInd.style.display = 'none';
            return;
        }
        fetch('<?= site_url('vendors/details') ?>/' + vid)
            .then(r => r.json())
            .then(data => {
                if (!data || data.status !== 'success') return;
                const selectedName = vendorSel?.options[vendorSel.selectedIndex]?.text?.trim() || '';
                document.getElementById('vNameDisplay').textContent = data.name || selectedName;
                document.getElementById('vAddressDisplay').textContent = data.billing_address || 'N/A';
                document.getElementById('vPhoneDisplay').textContent = data.phone || 'N/A';
                const waEl = document.getElementById('vWhatsappDisplay');
                if (waEl) waEl.textContent = data.whatsapp_number || 'N/A';
                document.getElementById('vGstinDisplay').textContent = data.gstin || 'URP / Not Registered';
                const gstTypeEl = document.getElementById('vGstTypeDisplay');
                if (gstTypeEl) gstTypeEl.textContent = data.gst_type || 'Unregistered';
                if (box) box.style.display = 'block';

                isInterState = Boolean(data.is_inter_state);
                if (interStateField) interStateField.value = isInterState ? '1' : '0';
                const txtEl = document.getElementById('taxModeText');
                if (txtEl && taxInd) {
                    txtEl.textContent = isInterState ? 'Inter-State (IGST)' : 'Intra-State (CGST + SGST)';
                    taxInd.className = 'badge ' + (isInterState ? 'bg-info text-dark' : 'bg-light text-dark');
                    taxInd.style.display = 'inline-block';
                }
                recalcVcItems();
            })
            .catch(() => {});
    }

    function renumberRows() {
        itemsBody.querySelectorAll('.vc-item-row').forEach((tr, i) => {
            const num = tr.querySelector('.vc-row-num');
            if (num) num.textContent = String(i + 1);
        });
    }

    function recalcVcItems() {
        let subSum = 0;
        let totalQty = 0;
        const rows = itemsBody.querySelectorAll('.vc-item-row');
        rows.forEach(tr => {
            const qty  = parseFloat(tr.querySelector('.vc-qty')?.value || 0) || 0;
            const rate = parseFloat(tr.querySelector('.vc-rate')?.value || 0) || 0;
            const tax  = parseFloat(tr.querySelector('.vc-tax')?.value || 0) || 0;
            const base = qty * rate;
            const amt  = base + (base * (tax / 100));
            const amtEl = tr.querySelector('.vc-amt');
            if (amtEl) amtEl.value = amt.toFixed(2);
            totalQty += qty;
            subSum += base;
        });

        const discVal  = parseFloat(discInp?.value || 0) || 0;
        const discType = discTypeSel ? discTypeSel.value : 'Percentage';
        const discAmt  = discType === 'Percentage' ? (subSum * (discVal / 100)) : discVal;
        const taxable  = Math.max(0, subSum - discAmt);
        const ratio    = subSum > 0 ? Math.max(0, taxable / subSum) : 1;

        const round2 = (v) => Math.round((v + Number.EPSILON) * 100) / 100;
        let totalTax = 0;
        const taxBuckets = {};
        rows.forEach(tr => {
            const qty  = parseFloat(tr.querySelector('.vc-qty')?.value || 0) || 0;
            const rate = parseFloat(tr.querySelector('.vc-rate')?.value || 0) || 0;
            const tax  = parseFloat(tr.querySelector('.vc-tax')?.value || 0) || 0;
            const rowTaxable = (qty * rate) * ratio;
            const rowTax = rowTaxable * (tax / 100);
            if (tax > 0) {
                const key = tax.toString();
                taxBuckets[key] = (taxBuckets[key] || 0) + rowTax;
            }
        });

        let html = '';
        Object.keys(taxBuckets).sort((a, b) => parseFloat(a) - parseFloat(b)).forEach(rateStr => {
            const amt = taxBuckets[rateStr];
            if (isInterState) {
                const igstRounded = round2(amt);
                totalTax = round2(totalTax + igstRounded);
                html += `<tr><td class="gst-summary-label">IGST (${rateStr}%)</td><td class="text-end fw-semibold">₹${igstRounded.toFixed(2)}</td></tr>`;
            } else {
                const halfRate = (parseFloat(rateStr) / 2).toFixed(2).replace(/\.00$/, '').replace(/(\.\d)0$/, '$1');
                const halfRounded = round2(amt / 2);
                totalTax = round2(totalTax + halfRounded + halfRounded);
                html += `<tr><td class="gst-summary-label">CGST (${halfRate}%)</td><td class="text-end fw-semibold">₹${halfRounded.toFixed(2)}</td></tr>`;
                html += `<tr><td class="gst-summary-label">SGST (${halfRate}%)</td><td class="text-end fw-semibold">₹${halfRounded.toFixed(2)}</td></tr>`;
            }
        });
        if (taxBody) {
            taxBody.innerHTML = html;
        }

        const shipping = parseFloat(shippingInp?.value || 0) || 0;
        const customAdj = parseFloat(customAdjInp?.value || 0) || 0;
        const preRound = round2(taxable + totalTax + shipping + customAdj);
        let roundoff = parseFloat(roundoffInp?.value || 0) || 0;
        if (roundoffInp && roundoffInp.dataset.auto !== 'false') {
            roundoff = round2(Math.round(preRound) - preRound);
            roundoffInp.value = roundoff.toFixed(2);
        }

        const vcQtyEl = document.getElementById('vcTotalQty');
        if (vcQtyEl) vcQtyEl.value = Number.isInteger(totalQty) ? String(totalQty) : totalQty.toFixed(2);
        if (subtotalInp) subtotalInp.value = subSum.toFixed(2);
        if (calcDiscInp) calcDiscInp.value = '-' + discAmt.toFixed(2);
        if (taxableInp) taxableInp.value = taxable.toFixed(2);
        if (taxTotalInp) taxTotalInp.value = totalTax.toFixed(2);
        if (totalAmountInp && (subSum > 0 || rows.length > 1 || shipping > 0)) {
            totalAmountInp.value = Math.max(0, preRound + roundoff).toFixed(2);
        }
    }

    function createVcRowElement(prefill = null) {
        const idx = rowIdx++;
        const tr = document.createElement('tr');
        tr.className = 'vc-item-row';
        tr.innerHTML = `
            <td class="text-center fw-bold text-muted vc-row-num erp-col-num">1</td>
            <td class="erp-col-full" data-label="Product / Item"><select name="items[${idx}][product_id]" class="form-select form-select-sm vc-prod-select select2">${prodOptionsHtml}</select></td>
            <td class="erp-col-full" data-label="Description"><input type="text" name="items[${idx}][description]" class="form-control form-control-sm vc-desc" placeholder="Item description"></td>
            <td data-label="HSN / SAC"><input type="text" name="items[${idx}][hsn_code]" class="form-control form-control-sm vc-hsn"></td>
            <td data-label="Qty"><input type="number" step="any" min="0.01" name="items[${idx}][quantity]" class="form-control form-control-sm text-center vc-qty" value="0"></td>
            <td data-label="Rate (₹)"><input type="number" step="any" min="0" name="items[${idx}][rate]" class="form-control form-control-sm text-end vc-rate" value="0"></td>
            <td data-label="GST %"><select name="items[${idx}][tax_percentage]" class="form-select form-select-sm vc-tax">${taxOptionsHtml}</select></td>
            <td class="erp-col-amount" data-label="Amount (₹)"><input type="text" class="form-control form-control-sm text-end fw-bold vc-amt bg-light" value="0.00" readonly></td>
            <td class="text-center text-nowrap erp-col-actions">
                <button type="button" class="btn btn-sm btn-link text-success p-0 me-1 vc-add-below" title="Add Row Below"><i class="fas fa-plus-circle"></i></button>
                <button type="button" class="btn btn-sm btn-link text-danger p-0 vc-del-row" title="Remove"><i class="fas fa-times-circle"></i></button>
            </td>
        `;
        return tr;
    }

    function addVcRow(prefill = null, afterRow = null) {
        const tr = createVcRowElement(prefill);
        if (afterRow && afterRow.parentNode === itemsBody) {
            afterRow.insertAdjacentElement('afterend', tr);
        } else {
            itemsBody.appendChild(tr);
        }
        if (window.initStyledSelects) window.initStyledSelects(tr);
        if (prefill) {
            const prodId = prefill.product_id ?? prefill.id ?? '';
            if (prodId) {
                const ps = tr.querySelector('.vc-prod-select');
                $(ps).val(String(prodId)).trigger('change.select2');
            }
            tr.querySelector('.vc-desc').value = prefill.description || prefill.product_name || '';
            tr.querySelector('.vc-hsn').value  = prefill.hsn_code || prefill.product_hsn || '';
            tr.querySelector('.vc-qty').value  = prefill.quantity ?? 0;
            tr.querySelector('.vc-rate').value = prefill.rate ?? prefill.selling_price ?? 0;
            const taxVal = parseFloat(prefill.tax_percentage ?? 0) || 0;
            const taxSel = tr.querySelector('.vc-tax');
            if (taxSel) {
                const matchedOpt = Array.from(taxSel.options).find(o => Math.abs(parseFloat(o.value) - taxVal) < 0.001);
                $(taxSel).val(matchedOpt ? matchedOpt.value : '0').trigger('change.select2');
            }
        }
        renumberRows();
        recalcVcItems();
    }

    if (vendorSel && billSel) {
        let billFetchSeq = 0;
        $(vendorSel).on('change', function() {
            const vid = this.value;
            loadVendorDetails(vid);
            billSel.innerHTML = '<option value="">-- None / General Vendor Credit --</option>';
            if (!vid) {
                $(billSel).trigger('change.select2');
                return;
            }
            const seq = ++billFetchSeq;
            fetch('<?= site_url('vendor_credits/vendor-bills') ?>/' + vid)
                .then(r => r.json())
                .then(rows => {
                    if (seq !== billFetchSeq) return;
                    billSel.innerHTML = '<option value="">-- None / General Vendor Credit --</option>';
                    const seen = new Set();
                    (Array.isArray(rows) ? rows : []).forEach(b => {
                        if (seen.has(String(b.id))) return;
                        seen.add(String(b.id));
                        const opt = document.createElement('option');
                        opt.value = b.id;
                        opt.textContent = `${b.bill_number} | ${b.bill_date} | ₹${Number(b.total_amount || 0).toFixed(2)}`;
                        billSel.appendChild(opt);
                    });
                    $(billSel).trigger('change.select2');
                })
                .catch(() => {});
        });
        if (vendorSel.value) {
            loadVendorDetails(vendorSel.value);
        }

        let billItemsSeq = 0;
        function loadBillItems(bid) {
            if (!bid || !itemsBody) return;
            const seq = ++billItemsSeq;
            fetch('<?= site_url('vendor_credits/bill-items') ?>/' + bid)
                .then(r => r.json())
                .then(res => {
                    if (seq !== billItemsSeq || !res || res.status !== 'success') return;
                    if (Array.isArray(res.items) && res.items.length > 0) {
                        itemsBody.innerHTML = '';
                        res.items.forEach(item => addVcRow(item));
                    }
                    if (res.bill) {
                        if (discInp) discInp.value = Number(res.bill.discount_amount || 0).toFixed(2);
                        if (discTypeSel && res.bill.discount_type) discTypeSel.value = res.bill.discount_type;
                        if (shippingInp) shippingInp.value = Number(res.bill.shipping_charge || 0).toFixed(2);
                        if (roundoffInp) roundoffInp.dataset.auto = 'true';
                    }
                    recalcVcItems();
                })
                .catch(() => {});
        }

        $(billSel).on('change', function() {
            if (this.value) {
                loadBillItems(this.value);
            }
        });
        <?php if (!$isEdit && !empty($billId)): ?>
        if (billSel.value) {
            loadBillItems(billSel.value);
        }
        <?php endif; ?>
    }

    if (btnAddItem && itemsBody) {
        btnAddItem.addEventListener('click', () => addVcRow());

        $(document).on('change select2:select', '.vc-prod-select', function() {
            const opt = this.options[this.selectedIndex];
            const tr = this.closest('tr');
            if (!opt || !opt.value || !tr) return;
            tr.querySelector('.vc-desc').value = opt.getAttribute('data-name') || '';
            tr.querySelector('.vc-hsn').value  = opt.getAttribute('data-hsn') || '';
            tr.querySelector('.vc-rate').value = opt.getAttribute('data-rate') || '0';
            const taxSel = tr.querySelector('.vc-tax');
            if (taxSel) $(taxSel).val(opt.getAttribute('data-tax') || '0').trigger('change.select2');
            recalcVcItems();
            const rows = itemsBody.querySelectorAll('.vc-item-row');
            if (rows.length && tr === rows[rows.length - 1]) {
                addVcRow();
            }
        });

        $(document).on('input', '.vc-desc', function() {
            const tr = this.closest('tr');
            const rows = itemsBody.querySelectorAll('.vc-item-row');
            if (this.value.trim() !== '' && rows.length && tr === rows[rows.length - 1]) {
                addVcRow();
            }
        });

        $(document).on('keydown', '.vc-desc', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const tr = this.closest('tr');
                let nextRow = tr ? tr.nextElementSibling : null;
                if (!nextRow || !nextRow.classList.contains('vc-item-row')) {
                    addVcRow();
                    nextRow = tr ? tr.nextElementSibling : null;
                }
                const nextDesc = nextRow ? nextRow.querySelector('.vc-desc') : null;
                if (nextDesc) nextDesc.focus();
            }
        });

        $('#vcForm').on('submit', function() {
            const rows = Array.from(itemsBody.querySelectorAll('.vc-item-row'));
            rows.forEach(tr => {
                if (itemsBody.querySelectorAll('.vc-item-row').length <= 1) return;
                const pid  = tr.querySelector('.vc-prod-select')?.value || '';
                const desc = (tr.querySelector('.vc-desc')?.value || '').trim();
                const rate = parseFloat(tr.querySelector('.vc-rate')?.value || '0') || 0;
                if (!pid && desc === '' && rate <= 0) {
                    tr.remove();
                }
            });
            renumberRows();
        });

        $(document).on('input change', '.vc-qty, .vc-rate, .vc-tax', recalcVcItems);
        $(document).on('click', '.vc-add-below', function() {
            addVcRow(null, this.closest('tr'));
        });
        $(document).on('click', '.vc-del-row', function() {
            if (itemsBody.querySelectorAll('.vc-item-row').length <= 1) {
                const tr = this.closest('tr');
                $(tr).find('.vc-prod-select').val('').trigger('change.select2');
                tr.querySelector('.vc-desc').value = '';
                tr.querySelector('.vc-hsn').value  = '';
                tr.querySelector('.vc-qty').value  = '0';
                tr.querySelector('.vc-rate').value = '0';
                $(tr.querySelector('.vc-tax')).val('0').trigger('change.select2');
            } else {
                this.closest('tr').remove();
                renumberRows();
            }
            recalcVcItems();
        });
        if (discInp) discInp.addEventListener('input', recalcVcItems);
        if (discTypeSel) discTypeSel.addEventListener('change', recalcVcItems);
        if (shippingInp) shippingInp.addEventListener('input', recalcVcItems);
        if (customAdjInp) customAdjInp.addEventListener('input', recalcVcItems);
        if (roundoffInp) {
            roundoffInp.addEventListener('input', function() {
                this.dataset.auto = 'false';
                recalcVcItems();
            });
        }
        $(document).on('keydown', '#vcForm input[type="number"]', function(e) {
            if (e.key === 'ArrowUp' || e.key === 'ArrowDown') e.preventDefault();
        });
        $(document).on('wheel', '#vcForm input[type="number"]', function() {
            this.blur();
        });
    }

    const barcodeInp = document.getElementById('barcodeScanner');
    if (barcodeInp) {
        barcodeInp.addEventListener('keydown', function(e) {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            const code = this.value.trim();
            if (!code) return;
            this.value = '';
            fetch('<?= site_url('master-data/product-by-barcode') ?>?barcode=' + encodeURIComponent(code))
                .then(r => r.json())
                .then(res => {
                    if (res && res.product) {
                        addVcRow(res.product);
                    }
                })
                .catch(() => {});
        });
    }

    recalcVcItems();

    function initVcTransportSelect2() {
        const $trName = $('#vcTransportName');
        if (!$trName.length || !$.fn.select2) return;
        if ($trName.hasClass('select2-hidden-accessible')) {
            $trName.select2('destroy');
        }
        $trName.select2({
            theme: 'bootstrap-5',
            width: '100%',
            placeholder: '-- Search / Select Transport --',
            allowClear: true
        });
    }

    function updateVcTransportTotal() {
        const isTransport = ($('#vcTransportType').val() === 'Transport');
        const cost    = Math.max(0, parseFloat($('#vcTransportCost').val()) || 0);
        const gst     = isTransport ? Math.max(0, parseFloat($('#vcTransportGst').val()) || 0) : 0;
        const del     = isTransport ? Math.max(0, parseFloat($('#vcTransportDelivery').val()) || 0) : 0;
        const unload  = Math.max(0, parseFloat($('#vcTransportUnloading').val()) || 0);
        const doorDel = isTransport ? Math.max(0, parseFloat($('#vcTransportDoorDelivery').val()) || 0) : 0;
        const gstAmt  = (gst > 0 && cost > 0) ? +(cost * gst / 100).toFixed(2) : 0;
        const total   = +(cost + gstAmt + del + unload + doorDel).toFixed(2);

        $('#vcTransportTotalDisplay').text('₹' + total.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        const parts = [];
        if (cost > 0) parts.push('Transport: ₹' + cost.toFixed(2));
        if (gstAmt > 0) parts.push('GST (' + gst + '%): ₹' + gstAmt.toFixed(2));
        if (del > 0) parts.push('Delivery: ₹' + del.toFixed(2));
        if (unload > 0) parts.push('Unloading: ₹' + unload.toFixed(2));
        if (doorDel > 0) parts.push('Door Delivery: ₹' + doorDel.toFixed(2));
        $('#vcTransportBreakdown').text(parts.length > 1 ? parts.join(' + ') : '');
    }

    function toggleVcTransportFields() {
        const isTransport = ($('#vcTransportType').val() === 'Transport');
        $('.vc-transport-only').toggleClass('d-none', !isTransport);
        if (isTransport) {
            initVcTransportSelect2();
        } else {
            $('#vcTransportGst').val('0');
            $('#vcTransportDelivery').val('0');
            $('#vcTransportDoorDelivery').val('0');
        }
        updateVcTransportTotal();
    }

    $('#vcTransportType').on('change', toggleVcTransportFields);
    $('#vcTransportCost, #vcTransportDelivery, #vcTransportUnloading, #vcTransportDoorDelivery').on('input', updateVcTransportTotal);
    $('#vcTransportGst').on('change', updateVcTransportTotal);
    toggleVcTransportFields();

    const vcLrInp  = document.getElementById('vcTransportLrImage');
    const vcLrPrev = document.getElementById('vcTransportLrPreview');
    const vcCamBtn = document.getElementById('vcTransportCameraBtn');
    const vcCamInp = document.getElementById('vcTransportCameraInput');
    function previewVcLr(file) {
        if (!file || !vcLrPrev) return;
        const reader = new FileReader();
        reader.onload = function(ev) {
            let img = vcLrPrev.querySelector('img');
            if (!img) {
                vcLrPrev.innerHTML = '<img src="" alt="Transport LR Preview" class="img-thumbnail" style="max-height: 80px;">';
                img = vcLrPrev.querySelector('img');
            }
            img.src = ev.target.result;
            vcLrPrev.classList.remove('d-none');
        };
        reader.readAsDataURL(file);
    }
    if (vcLrInp) {
        vcLrInp.addEventListener('change', function() {
            if (this.files && this.files[0]) previewVcLr(this.files[0]);
        });
    }
    if (vcCamBtn && vcCamInp) {
        vcCamBtn.addEventListener('click', function() { vcCamInp.value = ''; vcCamInp.click(); });
        vcCamInp.addEventListener('change', function() {
            if (!this.files || !this.files.length) return;
            const file = this.files[0];
            try {
                const dt = new DataTransfer();
                dt.items.add(file);
                vcLrInp.files = dt.files;
            } catch (e) {}
            previewVcLr(file);
        });
    }
});
</script>
<?= $this->endSection() ?>
