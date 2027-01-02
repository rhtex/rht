<?= $this->extend('layouts/master') ?>

<?= $this->section('content') ?>
<div class="container-fluid px-2 px-sm-3">
    <div class="row mb-2 align-items-center">
        <div class="col-12 col-sm-6">
            <h1 class="m-0 text-dark fs-4 fs-sm-3"><?= esc($title) ?></h1>
        </div>
        <div class="col-sm-6 d-none d-sm-block">
            <ol class="breadcrumb float-sm-end mb-0">
                <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= base_url('bills') ?>">Purchase Bills</a></li>
                <li class="breadcrumb-item active"><?= ($bill && empty($is_clone)) ? 'Edit' : (!empty($is_clone) ? 'Clone' : 'Create') ?></li>
            </ol>
        </div>
    </div>

    <form id="billForm"
        action="<?= ($bill && empty($is_clone)) ? site_url('bills/update/' . $bill['id']) : site_url('bills/store') ?>"
        method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="is_inter_state" id="isInterStateField"
            value="<?= $bill['is_inter_state'] ?? 0 ?>">

<style>
    .gst-container {
        font-size: 0.85rem;
    }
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
        background: #fff;
    }
    .gst-table .form-control:focus, .gst-table .form-select:focus {
        border-color: #86b7fe;
    }
    .gst-summary-table td {
        padding: 6px 12px;
        vertical-align: middle;
        border-bottom: 1px solid #dee2e6;
    }
    .gst-summary-label {
        font-weight: 600;
        color: #333;
    }
    .grand-total-row {
        background-color: #f8fafc;
        color: #334155;
        font-size: 1.1rem;
        font-weight: bold;
    }
    .glass-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(255, 255, 255, 0.85);
        backdrop-filter: blur(2px);
        z-index: 10;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        opacity: 0;
        pointer-events: none;
        transition: opacity 0.2s ease;
    }
    .glass-overlay.active {
        opacity: 1;
        pointer-events: all;
    }
    .scan-feedback {
        transition: all 0.3s ease;
    }
    .gst-container .select2-container {
        width: 100% !important;
        max-width: 100% !important;
        min-width: 0 !important;
    }
    .gst-container .select2-container .select2-selection--single .select2-selection__rendered {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    @media (min-width: 992px) {
        .border-end-lg { border-right: 1px solid var(--bs-border-color, #dee2e6) !important; }
        .border-bottom-lg-0 { border-bottom: 0 !important; }
    }
    @media (max-width: 1199.98px) {
        .gst-container .form-control,
        .gst-container .form-select {
            min-height: 40px;
            font-size: 0.92rem;
            padding: 6px 10px;
        }
        .gst-container .select2-container {
            margin-bottom: 6px;
        }
        .gst-container .select2-container .select2-selection--single {
            min-height: 40px !important;
            height: auto !important;
            display: flex;
            align-items: center;
        }
        .gst-summary-table td {
            padding: 6px 10px;
        }
        #itemsTable {
            display: block !important;
            width: 100% !important;
            min-width: 0 !important;
            max-width: 100% !important;
            border: 0;
        }
        #itemsTable thead {
            display: none;
        }
        #itemsTable tbody {
            display: block;
            width: 100% !important;
            padding: 10px;
            background: #f8fafc;
        }
        #itemsTable tbody tr.item-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
            gap: 10px;
            width: 100% !important;
            max-width: 100% !important;
            box-sizing: border-box;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 12px;
            margin-bottom: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }
        #itemsTable tbody tr.item-row:last-child {
            margin-bottom: 0;
        }
        #itemsTable tbody tr.item-row > td {
            display: block;
            width: 100% !important;
            border: 0 !important;
            padding: 0 !important;
            text-align: left !important;
            min-width: 0;
            max-width: 100%;
            overflow: hidden;
            white-space: normal !important;
        }
        #itemsTable tbody tr.item-row > td[data-label]::before {
            content: attr(data-label);
            display: block;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 4px;
            letter-spacing: 0.3px;
        }
        #itemsTable tbody tr.item-row > td.bill-col-num {
            grid-column: 1 / 2;
            display: flex;
            align-items: center;
            font-size: 0.9rem;
            color: #1e3a8a !important;
            border-bottom: 1px solid #f1f5f9 !important;
            padding-bottom: 6px !important;
        }
        #itemsTable tbody tr.item-row > td.bill-col-num::before {
            content: "Item #";
            display: inline;
            margin-right: 4px;
            margin-bottom: 0;
            font-size: 0.85rem;
        }
        #itemsTable tbody tr.item-row > td.bill-col-actions {
            grid-column: 2 / 3;
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 8px;
            border-bottom: 1px solid #f1f5f9 !important;
            padding-bottom: 6px !important;
        }
        #itemsTable tbody tr.item-row > td.bill-col-actions .btn {
            min-width: 34px;
            min-height: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 4px 8px !important;
            margin: 0 !important;
        }
        #itemsTable tbody tr.item-row > td.bill-col-actions .btn i {
            font-size: 1rem !important;
        }
        #itemsTable tbody tr.item-row > td.bill-col-product {
            grid-column: 1 / -1;
        }
        #itemsTable tbody tr.item-row > td.bill-col-amount {
            grid-column: 1 / -1;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #eff6ff;
            border: 1px solid #bfdbfe !important;
            border-radius: 8px;
            padding: 8px 12px !important;
            margin-top: 2px;
        }
        #itemsTable tbody tr.item-row > td.bill-col-amount::before {
            margin-bottom: 0;
            font-size: 0.78rem;
            color: #1e3a8a;
        }
        #itemsTable tbody tr.item-row > td.bill-col-amount .item-amount-display {
            font-size: 1.05rem;
            color: #1e3a8a;
        }
        #itemsTable tbody tr.item-row .item-qty,
        #itemsTable tbody tr.item-row .item-rate,
        #itemsTable tbody tr.item-row .item-hsn {
            text-align: left !important;
        }
        .position-relative > .table-responsive {
            overflow-x: visible !important;
        }
    }
    @media (max-width: 575.98px) {
        #calculatedDiscount {
            max-width: 100% !important;
        }
    }
</style>

<div class="gst-container mb-4">
    <div class="card border-0 rounded-4 shadow-sm overflow-hidden">
        
        <!-- TOP ROW: Party & Voucher Details -->
        <div class="row g-0 border-bottom border-secondary-subtle">
            
            <!-- LEFT: Vendor Details -->
            <div class="col-lg-6 border-bottom border-bottom-lg-0 border-end-lg border-secondary-subtle p-3">
                <div class="d-flex justify-content-between align-items-center rounded-2 px-3 py-2 mb-3 text-white" style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);">
                    <h6 class="fw-bold mb-0 text-uppercase"><i class="fas fa-truck me-1"></i> Billed By (Vendor)</h6>
                    <span id="taxModeIndicator" class="badge bg-light text-dark" style="display: none;">
                        <span id="taxModeText">Tax Mode</span>
                    </span>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Select Vendor <span class="text-danger">*</span></label>
                    <select name="vendor_id" id="vendorSelect" class="form-select select2" required>
                        <option value="">-- Search Vendor --</option>
                        <?php $selectedVendId = old('vendor_id', $bill['vendor_id'] ?? ($preselected_vendor_id ?? '')); ?>
                        <?php foreach ($vendors as $vendor): ?>
                            <option value="<?= $vendor['id'] ?>" <?= ((string) $selectedVendId === (string) $vendor['id']) ? 'selected' : '' ?>>
                                <?= esc($vendor['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="vendorAddressSection" style="display: none;">
                    <div class="row">
                        <div class="col-sm-12 mb-2">
                            <label class="form-label text-primary">Office / Billing Address</label>
                            <div id="vendorAddressDisplay" class="border p-2 bg-light rounded" style="min-height: 60px; white-space: pre-wrap; font-size: 0.8rem;"></div>
                        </div>
                    </div>

                    <div class="row mt-1">
                        <div class="col-sm-6">
                            <span class="text-muted"><i class="fas fa-phone me-1"></i> Phone:</span>
                            <span id="vendorPhone" class="fw-semibold"></span>
                        </div>
                        <div class="col-sm-6">
                            <span class="text-muted"><i class="fab fa-whatsapp text-success me-1"></i> WA:</span>
                            <span id="vendorWhatsapp" class="fw-semibold"></span>
                        </div>
                    </div>
                    <div class="row mt-1">
                        <div class="col-sm-12">
                            <span class="text-muted"><i class="fas fa-id-card me-1"></i> GSTIN:</span>
                            <span id="vendorGstin" class="fw-semibold badge bg-light text-dark border"></span>
                            <span id="vendorGstType" class="badge bg-secondary ms-1"></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT: Bill & Voucher Details -->
            <div class="col-lg-6 p-3 bg-light bg-opacity-25">
                <div class="rounded-2 px-3 py-2 mb-3 text-white" style="background: linear-gradient(135deg, #4338ca 0%, #6366f1 100%);">
                    <h6 class="fw-bold mb-0 text-uppercase"><i class="fas fa-file-invoice-dollar me-1"></i> Purchase Bill Details</h6>
                </div>
                
                <div class="row g-2">
                    <div class="col-sm-6">
                        <label class="form-label">Bill Number <span class="text-danger">*</span></label>
                        <input type="text" name="bill_number" id="billNumberInput" class="form-control fw-bold"
                            value="<?= esc(old('bill_number', $bill['bill_number'] ?? '')) ?>" placeholder="e.g. BILL-001 or Supplier Bill #" required>
                        <div id="billNumberDuplicateAlert" class="mt-1 d-none">
                            <span class="text-danger small fw-semibold">
                                <i class="fas fa-exclamation-triangle me-1"></i>This Bill # already exists for this vendor!
                                <a href="javascript:void(0)" id="viewExistingBillsLink" class="text-danger text-decoration-underline fw-bold ms-1">View Existing Bills (<span id="existingBillsCount">0</span>)</a>
                            </span>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label">Bill Date <span class="text-danger">*</span></label>
                        <input type="date" name="bill_date" class="form-control"
                            value="<?= $bill['bill_date'] ?? date('Y-m-d') ?>" required>
                    </div>

                    <div class="col-sm-6">
                        <label class="form-label">Due Date <span class="text-danger">*</span></label>
                        <input type="date" name="due_date" class="form-control"
                            value="<?= $bill['due_date'] ?? date('Y-m-d', strtotime('+30 days')) ?>" required>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label">Reference # / PO #</label>
                        <?php
                        $currentRef = trim((string) old('reference_number', $bill['reference_number'] ?? ''));
                        $vendorPos  = $vendor_pos ?? [];
                        $poNums     = array_column($vendorPos, 'purchase_order_number');
                        ?>
                        <select name="reference_number" id="referenceNumberInput" class="form-select">
                            <option value="">-- Select PO / Reference # --</option>
                            <?php foreach ($vendorPos as $po): ?>
                                <?php $poNum = (string) $po['purchase_order_number']; ?>
                                <option value="<?= esc($poNum) ?>" <?= $currentRef === $poNum ? 'selected' : '' ?>>
                                    <?= esc($poNum) ?> (<?= date('d M Y', strtotime($po['order_date'])) ?> - ₹<?= number_format((float) $po['total_amount'], 2) ?>)
                                </option>
                            <?php endforeach; ?>
                            <?php if ($currentRef !== '' && !in_array($currentRef, $poNums, true)): ?>
                                <option value="<?= esc($currentRef) ?>" selected><?= esc($currentRef) ?></option>
                            <?php endif; ?>
                        </select>
                        <div id="refNumberDuplicateAlert" class="mt-1 d-none">
                            <span class="text-danger small fw-semibold">
                                <i class="fas fa-exclamation-triangle me-1"></i>This Reference # already exists for this vendor!
                                <a href="javascript:void(0)" id="viewExistingRefBillsLink" class="text-danger text-decoration-underline fw-bold ms-1">View Existing Bills (<span id="existingRefBillsCount">0</span>)</a>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- BARCODE & QUICK SCANNER -->
        <div class="d-flex flex-wrap align-items-center gap-2 position-relative text-white border-bottom border-secondary-subtle p-2 px-3" style="background: linear-gradient(135deg, #5b21b6 0%, #7c3aed 100%);">
            <h6 class="mb-0 text-uppercase fw-bold me-2"><i class="fas fa-list me-1"></i> Item Details</h6>
            <div class="input-group input-group-sm flex-grow-1" style="min-width: 190px; max-width: 320px;">
                <span class="input-group-text bg-white text-dark"><i class="fas fa-barcode"></i></span>
                <input type="text" id="barcodeScannerInput" class="form-control" placeholder="Scan barcode or type & press enter...">
            </div>
            <span id="scanFeedback" class="small text-white-50"></span>
            
            <div class="ms-sm-auto d-flex gap-2">
                <button type="button" class="btn btn-sm btn-success" id="addEmptyRowBtn">
                    <i class="fas fa-plus me-1"></i> Add Line Item
                </button>
            </div>
        </div>

        <!-- ITEMS TABLE CONTAINER WITH GLASS OVERLAY -->
        <div class="position-relative">
            <div id="lineItemsOverlay" class="glass-overlay <?= (!empty($bill['vendor_id']) || !empty(old('vendor_id')) || !empty($preselected_vendor_id)) ? '' : 'active' ?>">
                <div class="bg-white p-3 border border-secondary-subtle text-center shadow rounded-3">
                    <i class="fas fa-lock fs-3 text-muted mb-2"></i>
                    <h6 class="fw-bold text-uppercase">Vendor Required</h6>
                    <p class="small text-muted mb-0">Please select a vendor above to enable item entry.</p>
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
                            <th width="3%" class="text-center">#</th>
                            <th width="22%">Product / Item Description</th>
                            <th width="14%">Expense Category</th>
                            <th width="10%">HSN / SAC</th>
                            <th width="8%" class="text-center">Quantity</th>
                            <th width="10%" class="text-end">Rate (₹)</th>
                            <th width="11%">GST Rate</th>
                            <th width="12%" class="text-end">Amount (₹)</th>
                            <th width="4%" class="text-center"><i class="fas fa-trash"></i></th>
                        </tr>
                    </thead>
                    <tbody id="itemsBody">
                        <?php if (!empty($bill['items'])): ?>
                            <?php foreach ($bill['items'] as $index => $item): ?>
                                <tr class="item-row" data-index="<?= $index ?>">
                                    <td class="text-center row-number fw-bold text-muted bill-col-num"><?= $index + 1 ?></td>
                                    <td class="bill-col-product" data-label="Product / Item Description">
                                        <select name="items[<?= $index ?>][product_id]" class="form-select form-select-sm product-select select2 mb-1">
                                            <option value="">-- Custom Item / Select Product --</option>
                                            <?php foreach ($products as $prod): ?>
                                                <option value="<?= $prod['id'] ?>" 
                                                    data-rate="<?= $prod['cost_price'] ?? $prod['purchase_price'] ?? $prod['rate'] ?? 0 ?>" 
                                                    data-hsn="<?= $prod['hsn_code'] ?? '' ?>" 
                                                    data-tax="<?= $prod['tax_percentage'] ?? 0 ?>"
                                                    <?= ($item['product_id'] == $prod['id']) ? 'selected' : '' ?>>
                                                    <?php $pCode = trim((string) ($prod['product_code'] ?? $prod['sku'] ?? '')); ?><?= esc($prod['product_name']) ?><?= $pCode !== '' ? ' (' . esc($pCode) . ')' : '' ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <input type="text" name="items[<?= $index ?>][description]" class="form-control form-control-sm item-desc" placeholder="Item description" value="<?= esc($item['description']) ?>" required>
                                    </td>
                                    <td data-label="Expense Category">
                                        <select name="items[<?= $index ?>][expense_category_id]" class="form-select form-select-sm item-expense-category">
                                            <option value="">-- Category --</option>
                                            <?php foreach ($expense_categories ?? [] as $ec): ?>
                                                <option value="<?= (int) $ec['id'] ?>" <?= ((string) ($item['expense_category_id'] ?? '') === (string) $ec['id']) ? 'selected' : '' ?>>
                                                    <?= esc($ec['category_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td data-label="HSN / SAC">
                                        <input type="text" name="items[<?= $index ?>][hsn_code]" class="form-control form-control-sm item-hsn text-center" value="<?= esc($item['hsn_code'] ?: '5208') ?>">
                                    </td>
                                    <td data-label="Quantity">
                                        <input type="number" step="any" name="items[<?= $index ?>][quantity]" class="form-control form-control-sm item-qty text-center fw-bold" value="<?= $item['quantity'] + 0 ?>" min="0">
                                    </td>
                                    <td data-label="Rate (₹)">
                                        <input type="number" step="any" name="items[<?= $index ?>][rate]" class="form-control form-control-sm item-rate text-end fw-bold" value="<?= number_format($item['rate'], 2, '.', '') ?>" min="0" required>
                                    </td>
                                    <td data-label="GST Rate">
                                        <select name="items[<?= $index ?>][tax_percentage]" class="form-select form-select-sm item-tax">
                                            <option value="0" <?= ((float)$item['tax_percentage'] == 0) ? 'selected' : '' ?>>GST 0%</option>
                                            <?php foreach ($taxes as $tax): ?>
                                                <option value="<?= $tax['percentage'] ?>" <?= ((float)$item['tax_percentage'] == (float)$tax['percentage']) ? 'selected' : '' ?>>
                                                    GST <?= $tax['percentage'] + 0 ?>%
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td class="text-end bill-col-amount" data-label="Amount (₹)">
                                        <span class="item-amount-display fw-bold">0.00</span>
                                        <input type="hidden" name="items[<?= $index ?>][amount]" class="item-amount" value="<?= $item['amount'] ?? 0 ?>">
                                    </td>
                                    <td class="text-center text-nowrap bill-col-actions">
                                        <button type="button" class="btn btn-sm btn-link text-success add-row-below-btn p-0 me-2" title="Add Line Item Below"><i class="fas fa-plus-circle fs-6"></i></button>
                                        <button type="button" class="btn btn-sm btn-link text-danger remove-row-btn p-0" title="Delete Row"><i class="fas fa-times-circle fs-6"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <!-- Initial Empty Row -->
                            <tr class="item-row" data-index="0">
                                <td class="text-center row-number fw-bold text-muted bill-col-num">1</td>
                                <td class="bill-col-product" data-label="Product / Item Description">
                                    <select name="items[0][product_id]" class="form-select form-select-sm product-select select2 mb-1">
                                        <option value="">-- Custom Item / Select Product --</option>
                                        <?php foreach ($products as $prod): ?>
                                            <option value="<?= $prod['id'] ?>" 
                                                data-rate="<?= $prod['cost_price'] ?? $prod['purchase_price'] ?? $prod['rate'] ?? 0 ?>" 
                                                data-hsn="<?= $prod['hsn_code'] ?? '' ?>" 
                                                data-tax="<?= $prod['tax_percentage'] ?? 0 ?>">
                                                <?php $pCode = trim((string) ($prod['product_code'] ?? $prod['sku'] ?? '')); ?><?= esc($prod['product_name']) ?><?= $pCode !== '' ? ' (' . esc($pCode) . ')' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="text" name="items[0][description]" class="form-control form-control-sm item-desc" placeholder="Item description" required>
                                </td>
                                <td data-label="Expense Category">
                                    <?php
                                    $defaultExpCatId = 0;
                                    foreach ($expense_categories ?? [] as $ecItem) {
                                        if (strcasecmp(trim((string) ($ecItem['category_name'] ?? '')), 'Saree Purchase') === 0) {
                                            $defaultExpCatId = (int) $ecItem['id'];
                                            break;
                                        }
                                    }
                                    ?>
                                    <select name="items[0][expense_category_id]" class="form-select form-select-sm item-expense-category">
                                        <option value="">-- Category --</option>
                                        <?php foreach ($expense_categories ?? [] as $ec): ?>
                                            <option value="<?= (int) $ec['id'] ?>" <?= ((int) $ec['id'] === $defaultExpCatId) ? 'selected' : '' ?>><?= esc($ec['category_name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td data-label="HSN / SAC">
                                    <input type="text" name="items[0][hsn_code]" class="form-control form-control-sm item-hsn text-center" value="5208">
                                </td>
                                <td data-label="Quantity">
                                    <input type="number" step="any" name="items[0][quantity]" class="form-control form-control-sm item-qty text-center fw-bold" value="0" min="0">
                                </td>
                                <td data-label="Rate (₹)">
                                    <input type="number" step="any" name="items[0][rate]" class="form-control form-control-sm item-rate text-end fw-bold" value="0.00" min="0" required>
                                </td>
                                <td data-label="GST Rate">
                                    <select name="items[0][tax_percentage]" class="form-select form-select-sm item-tax">
                                        <option value="0">GST 0%</option>
                                        <?php foreach ($taxes as $tax): ?>
                                            <option value="<?= $tax['percentage'] ?>" <?= ((float)$tax['percentage'] == 5) ? 'selected' : '' ?>>
                                                GST <?= $tax['percentage'] + 0 ?>%
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td class="text-end bill-col-amount" data-label="Amount (₹)">
                                    <span class="item-amount-display fw-bold">0.00</span>
                                    <input type="hidden" name="items[0][amount]" class="item-amount" value="0">
                                </td>
                                <td class="text-center text-nowrap bill-col-actions">
                                    <button type="button" class="btn btn-sm btn-link text-success add-row-below-btn p-0 me-2" title="Add Line Item Below"><i class="fas fa-plus-circle fs-6"></i></button>
                                    <button type="button" class="btn btn-sm btn-link text-danger remove-row-btn p-0" title="Delete Row"><i class="fas fa-times-circle fs-6"></i></button>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- BOTTOM ROW: Notes/Terms & Summary Totals -->
        <div class="row g-0 border-top">
            <!-- Left: Transport Details, Notes & Terms -->
            <div class="col-lg-7 p-3 border-bottom border-bottom-lg-0 border-end-lg">
                <?php
                    $selTrType     = old('transport_type', $bill['transport_type'] ?? '');
                    $selTrPaidType = old('transport_paid_type', $bill['transport_paid_type'] ?? '');
                    $selTrName     = old('transport_name', $bill['transport_name'] ?? '');
                    $selTrCost     = old('transport_cost', $bill['transport_cost'] ?? 0);
                    $selTrGst      = old('transport_gst', $bill['transport_gst'] ?? 0);
                    $selTrDel      = old('transport_delivery_charges', $bill['transport_delivery_charges'] ?? 0);
                    $selTrUnload   = old('transport_unloading_cost', $bill['transport_unloading_cost'] ?? 0);
                    $selTrDoorDel  = old('transport_door_delivery_charges', $bill['transport_door_delivery_charges'] ?? 0);
                    $existingLr    = empty($is_clone) ? ($bill['transport_lr_image'] ?? '') : '';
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
                            <select name="transport_type" id="billTransportType" class="form-select form-select-sm no-select2" required>
                                <option value="">-- Select Transport Type --</option>
                                <option value="Transport" <?= $selTrType === 'Transport' ? 'selected' : '' ?>>Transport</option>
                                <option value="Self Pickup" <?= $selTrType === 'Self Pickup' ? 'selected' : '' ?>>Self Pickup</option>
                                <option value="Vendor Delivery" <?= $selTrType === 'Vendor Delivery' ? 'selected' : '' ?>>Vendor Delivery</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label">Paid Type</label>
                            <select name="transport_paid_type" id="billTransportPaidType" class="form-select form-select-sm no-select2">
                                <option value="">-- Select Paid Type --</option>
                                <option value="Topay (Company Paid)" <?= in_array($selTrPaidType, ['Topay (Company Paid)', 'Topay'], true) ? 'selected' : '' ?>>Topay (Company Paid)</option>
                                <option value="Paid (Vendor Paid)" <?= in_array($selTrPaidType, ['Paid (Vendor Paid)', 'Paid'], true) ? 'selected' : '' ?>>Paid (Vendor Paid)</option>
                            </select>
                        </div>
                        <div class="col-12 bill-transport-only <?= $isTrMode ? '' : 'd-none' ?>">
                            <label class="form-label">Transport Name</label>
                            <select name="transport_name" id="billTransportName" class="form-select form-select-sm no-select2">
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
                            <label class="form-label">Delivery Date <small class="text-muted">(Expense Month)</small></label>
                            <input type="date" name="transport_delivery_date" id="billTransportDeliveryDate" class="form-control form-control-sm" value="<?= esc(!empty($bill['transport_delivery_date']) ? date('Y-m-d', strtotime($bill['transport_delivery_date'])) : '') ?>">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Transport Cost (₹)</label>
                            <input type="number" step="0.01" min="0" name="transport_cost" id="billTransportCost" class="form-control form-control-sm text-end" value="<?= esc($selTrCost) ?>">
                        </div>
                        <div class="col-6 col-sm-4 bill-transport-only <?= $isTrMode ? '' : 'd-none' ?>">
                            <label class="form-label">Transport GST (%)</label>
                            <select name="transport_gst" id="billTransportGst" class="form-select form-select-sm no-select2">
                                <?php foreach ([0, 5, 12, 18, 28] as $gp): ?>
                                    <option value="<?= $gp ?>" <?= ((float) $selTrGst === (float) $gp) ? 'selected' : '' ?>><?= $gp ?>%</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6 col-sm-6">
                            <label class="form-label">Unloading Cost (₹)</label>
                            <input type="number" step="0.01" min="0" name="transport_unloading_cost" id="billTransportUnloading" class="form-control form-control-sm text-end" value="<?= esc($selTrUnload) ?>">
                        </div>
                        <div class="col-6 col-sm-6 bill-transport-only <?= $isTrMode ? '' : 'd-none' ?>">
                            <label class="form-label">Door Delivery Charges (₹)</label>
                            <input type="number" step="0.01" min="0" name="transport_door_delivery_charges" id="billTransportDoorDelivery" class="form-control form-control-sm text-end" value="<?= esc($selTrDoorDel) ?>">
                        </div>
                        <div class="col-12 bill-transport-only <?= $isTrMode ? '' : 'd-none' ?>">
                            <label class="form-label">Transport LR Image</label>
                            <div class="input-group input-group-sm">
                                <input type="file" name="transport_lr_image" id="billTransportLrImage" class="form-control" accept="image/*">
                                <button type="button" id="billTransportCameraBtn" class="btn btn-outline-primary d-xl-none" title="Take Photo">
                                    <i class="fas fa-camera"></i>
                                </button>
                            </div>
                            <input type="file" id="billTransportCameraInput" class="d-none" accept="image/*" capture="environment">
                            <div id="billTransportLrPreview" class="mt-2 <?= empty($existingLr) ? 'd-none' : '' ?>">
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
                            <span class="small text-muted" id="billTransportBreakdown"></span>
                            <span class="fw-bold text-primary small">
                                Total Transport Cost: <span id="billTransportTotalDisplay" class="fs-6">₹0.00</span>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label"><i class="fas fa-sticky-note me-1"></i> Vendor / Purchase Notes</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="Internal purchase notes..."><?= esc($bill['notes'] ?? '') ?></textarea>
                </div>
                <div>
                    <label class="form-label"><i class="fas fa-gavel me-1"></i> Payment & Purchase Terms</label>
                    <textarea name="terms" class="form-control" rows="3" placeholder="Payment terms, delivery conditions, vendor agreement..."><?= esc($bill['terms'] ?? "1. Payment terms: As agreed with vendor.\n2. Goods verified upon delivery.") ?></textarea>
                </div>
            </div>

            <!-- Right: Summary -->
            <div class="col-lg-5">
                <table class="table table-borderless gst-summary-table mb-0 w-100">
                    <tr>
                        <td width="42%" class="gst-summary-label">Total Quantity</td>
                        <td width="58%"><input type="text" id="totalQtyDisplay" class="form-control text-end fw-bold bg-light" readonly value="0"></td>
                    </tr>
                    <tr>
                        <td width="42%" class="gst-summary-label">Taxable Subtotal</td>
                        <td width="58%"><input type="text" id="subtotal" class="form-control text-end fw-bold bg-light" readonly value="0.00"></td>
                    </tr>
                    <tr>
                        <td class="gst-summary-label align-middle">Less: Discount</td>
                        <td>
                            <div class="d-flex flex-column flex-sm-row gap-1">
                                <div class="input-group flex-grow-1">
                                    <input type="number" step="any" name="discount_amount" id="discountAmountInput" class="form-control text-end" value="<?= esc($bill['discount_amount'] ?? 0) ?>" min="0" style="min-width: 60px;">
                                    <select name="discount_type" id="discountType" class="form-select no-select2" style="max-width: 60px; flex: 0 0 60px;">
                                        <option value="Percentage" <?= ((($bill['discount_type'] ?? '') == 'Percentage') || empty($bill['discount_type'])) ? 'selected' : '' ?>>%</option>
                                        <option value="Amount" <?= (($bill['discount_type'] ?? '') == 'Amount') ? 'selected' : '' ?>>₹</option>
                                    </select>
                                </div>
                                <input type="text" id="calculatedDiscount" class="form-control text-end text-danger bg-light flex-shrink-0" readonly value="0.00" style="max-width: 95px;">
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="gst-summary-label">Total Taxable Amount</td>
                        <td><input type="text" id="taxableAmount" class="form-control text-end fw-bold bg-light" readonly value="0.00"></td>
                    </tr>

                    <tbody id="taxBreakdownBody">
                        <!-- JS injected tax rows -->
                    </tbody>

                    <tr>
                        <td class="gst-summary-label border-top border-secondary-subtle">Total Tax</td>
                        <td class="border-top border-secondary-subtle"><input type="text" id="taxAmount" class="form-control text-end fw-bold bg-light" readonly value="0.00"></td>
                    </tr>
                    <tr>
                        <td class="gst-summary-label">Add: Shipping</td>
                        <td><input type="number" step="any" min="0" name="shipping_charge" id="shippingChargeInput" class="form-control text-end" value="<?= esc($bill['shipping_charge'] ?? 0) ?>"></td>
                    </tr>
                    <tr>
                        <td class="gst-summary-label">
                            <input type="text" name="adjustment_label" class="form-control form-control-sm" placeholder="Custom Adjustment Label" value="<?= esc(old('adjustment_label', $bill['adjustment_label'] ?? 'Adjustment')) ?>">
                        </td>
                        <td><input type="number" step="any" name="adjustment_amount" id="customAdjustmentInput" class="form-control text-end" value="<?= esc(old('adjustment_amount', $bill['adjustment_amount'] ?? 0)) ?>"></td>
                    </tr>
                    <tr>
                        <td class="gst-summary-label">Round Off</td>
                        <td><input type="number" step="any" name="roundoff_amount" id="roundoffInput" class="form-control text-end no-spinner" data-auto="<?= !empty($bill) ? 'false' : 'true' ?>" value="<?= esc(number_format((float)($bill['roundoff_amount'] ?? 0), 2, '.', '')) ?>"></td>
                    </tr>
                    <tr class="grand-total-row border-top border-secondary-subtle">
                        <td class="py-3">Grand Total (₹)</td>
                        <td class="py-3"><input type="text" id="grandTotalDisplay" class="form-control text-end fw-bold bg-transparent border-0 fs-5" readonly value="0.00"></td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- FORM ACTION BUTTONS -->
        <div class="card-footer bg-white p-3">
            <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center w-100">
                <a href="<?= site_url('bills') ?>" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Back to Bills
                </a>
                <div class="d-flex flex-wrap align-items-center gap-2 ms-sm-auto">
                    <div id="vendorAdvanceFooterNotice" class="alert alert-info py-1 px-3 mb-0 small d-none align-items-center gap-2 border-info" style="border-radius: 8px;">
                        <i class="fas fa-wallet text-primary"></i>
                        <span id="vendorAdvanceFooterText"></span>
                    </div>
                    <button type="submit" class="btn btn-primary px-4 shadow-sm">
                        <i class="fas fa-check-circle me-1"></i> <?= $bill ? 'Update Purchase Bill' : 'Save Purchase Bill' ?>
                    </button>
                </div>
            </div>
        </div>

    </div>
</div>
</form>
</div>

<!-- MODAL: Existing Bills with Same Vendor -->
<div class="modal fade" id="existingBillsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-danger text-white py-2">
                <h6 class="modal-title fw-bold" id="existingBillsModalTitle">
                    <i class="fas fa-exclamation-circle me-2"></i>Existing Bills for this Vendor
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <div class="alert alert-warning py-2 small mb-3">
                    <i class="fas fa-info-circle me-1"></i> The following bill(s) were found with matching bill/reference number for this vendor.
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Bill #</th>
                                <th>Reference #</th>
                                <th>Date</th>
                                <th>Due Date</th>
                                <th class="text-end">Total Amount</th>
                                <th class="text-end">Balance</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody id="existingBillsModalTbody">
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- TEMPLATE ROW FOR ADDING PRODUCTS DYNAMICALLY -->
<template id="rowTemplate">
    <tr class="item-row">
        <td class="text-center row-number fw-bold text-muted bill-col-num"></td>
        <td class="bill-col-product" data-label="Product / Item Description">
            <select class="form-select form-select-sm product-select select2-dynamic mb-1">
                <option value="">-- Custom Item / Select Product --</option>
                <?php foreach ($products as $prod): ?>
                    <option value="<?= $prod['id'] ?>" 
                        data-rate="<?= $prod['cost_price'] ?? $prod['purchase_price'] ?? $prod['rate'] ?? 0 ?>" 
                        data-hsn="<?= $prod['hsn_code'] ?? '' ?>" 
                        data-tax="<?= $prod['tax_percentage'] ?? 0 ?>">
                        <?php $pCode = trim((string) ($prod['product_code'] ?? $prod['sku'] ?? '')); ?><?= esc($prod['product_name']) ?><?= $pCode !== '' ? ' (' . esc($pCode) . ')' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="text" class="form-control form-control-sm item-desc" placeholder="Item description" required>
        </td>
        <td data-label="Expense Category">
            <?php
            $defaultExpCatId = 0;
            foreach ($expense_categories ?? [] as $ecItem) {
                if (strcasecmp(trim((string) ($ecItem['category_name'] ?? '')), 'Saree Purchase') === 0) {
                    $defaultExpCatId = (int) $ecItem['id'];
                    break;
                }
            }
            ?>
            <select class="form-select form-select-sm item-expense-category">
                <option value="">-- Category --</option>
                <?php foreach ($expense_categories ?? [] as $ec): ?>
                    <option value="<?= (int) $ec['id'] ?>" <?= ((int) $ec['id'] === $defaultExpCatId) ? 'selected' : '' ?>><?= esc($ec['category_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </td>
        <td data-label="HSN / SAC">
            <input type="text" class="form-control form-control-sm item-hsn text-center" value="5208">
        </td>
        <td data-label="Quantity">
            <input type="number" step="any" class="form-control form-control-sm item-qty text-center fw-bold" value="0" min="0">
        </td>
        <td data-label="Rate (₹)">
            <input type="number" step="any" class="form-control form-control-sm item-rate text-end fw-bold" value="0.00" min="0" required>
        </td>
        <td data-label="GST Rate">
            <select class="form-select form-select-sm item-tax">
                <option value="0">GST 0%</option>
                <?php foreach ($taxes as $tax): ?>
                    <option value="<?= $tax['percentage'] ?>" <?= ((float)$tax['percentage'] == 5) ? 'selected' : '' ?>>
                        GST <?= $tax['percentage'] + 0 ?>%
                    </option>
                <?php endforeach; ?>
            </select>
        </td>
        <td class="text-end bill-col-amount" data-label="Amount (₹)">
            <span class="item-amount-display fw-bold">0.00</span>
            <input type="hidden" class="item-amount" value="0">
        </td>
        <td class="text-center text-nowrap bill-col-actions">
            <button type="button" class="btn btn-sm btn-link text-success add-row-below-btn p-0 me-2" title="Add Line Item Below"><i class="fas fa-plus-circle fs-6"></i></button>
            <button type="button" class="btn btn-sm btn-link text-danger remove-row-btn p-0" title="Delete Row"><i class="fas fa-times-circle fs-6"></i></button>
        </td>
    </tr>
</template>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let isInterState = <?= !empty($bill['is_inter_state']) ? 'true' : 'false' ?>;

    // Initialize Select2 elements
    function initSelect2(element) {
        if (typeof $.fn.select2 !== 'undefined') {
            $(element).select2({
                theme: 'bootstrap-5',
                width: '100%'
            });
        }
    }

    $('.select2').each(function() {
        initSelect2(this);
    });

    // Handle Vendor Selection
    $('#vendorSelect').on('change', function() {
        const vendorId = $(this).val();
        if (!vendorId) {
            $('#vendorAddressSection').slideUp();
            $('#taxModeIndicator').hide();
            $('#lineItemsOverlay').addClass('active');
            $('#vendorAdvanceFooterNotice').addClass('d-none').removeClass('d-flex');
            return;
        }
        $('#lineItemsOverlay').removeClass('active');

        fetch(`<?= site_url('vendors/details/') ?>${vendorId}`)
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    $('#vendorAddressDisplay').text(data.billing_address || 'N/A');
                    $('#vendorPhone').text(data.phone || 'N/A');
                    $('#vendorWhatsapp').text(data.whatsapp_number || 'N/A');
                    $('#vendorGstin').text(data.gstin || 'URP / Not Registered');
                    $('#vendorGstType').text(data.gst_type || 'Unregistered');
                    $('#vendorAddressSection').slideDown();

                    // Show any unapplied vendor advance near the Save Purchase Bill button
                    const advBal = parseFloat(data.advance_balance || 0) || 0;
                    const advCount = parseInt(data.advance_count || 0, 10) || 0;
                    if (advBal > 0.005) {
                        const advFmt = advBal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                        const advList = Array.isArray(data.advances)
                            ? data.advances.map(a => '#' + (a.payment_number || a.id) + ' (₹' + Number(a.unapplied_amount || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ')').join(', ')
                            : '';
                        $('#vendorAdvanceFooterText').html(
                            `<strong>Advance Paid Available: ₹${advFmt}</strong>` +
                            (advCount > 0 ? ` <span class="text-muted">(${advCount} advance${advCount > 1 ? 's' : ''})</span>` : '')
                        );
                        $('#vendorAdvanceFooterNotice')
                            .attr('title', advList ? 'Unapplied Advances: ' + advList : '')
                            .removeClass('d-none')
                            .addClass('d-flex');
                    } else {
                        $('#vendorAdvanceFooterNotice').addClass('d-none').removeClass('d-flex');
                    }

                    // Tax mode determination
                    isInterState = data.is_inter_state;
                    $('#isInterStateField').val(isInterState ? 1 : 0);

                    if (isInterState) {
                        $('#taxModeIndicator').show().removeClass('bg-secondary bg-primary').addClass('bg-info').find('#taxModeText').text('Inter-State (IGST)');
                    } else {
                        $('#taxModeIndicator').show().removeClass('bg-secondary bg-info').addClass('bg-primary').find('#taxModeText').text('Intra-State (CGST + SGST)');
                    }

                    recalculateAll();
                }
            })
            .catch(err => {
                console.error("Error fetching vendor info:", err);
            });
    });

    // Trigger vendor load if editing
    if ($('#vendorSelect').val()) {
        $('#vendorSelect').trigger('change');
    }

    // Barcode Scanner Listener
    const barcodeInput = document.getElementById('barcodeScannerInput');
    const glassOverlay = document.getElementById('tableGlassOverlay');
    const scanFeedback = document.getElementById('scanFeedback');

    barcodeInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const code = this.value.trim();
            if (!code) return;

            glassOverlay.classList.add('active');
            scanFeedback.innerHTML = `<span class="text-primary"><i class="fas fa-spinner fa-spin"></i> Searching ${code}...</span>`;

            fetch(`<?= site_url('master-data/product-by-barcode') ?>?barcode=${encodeURIComponent(code)}`)
                .then(res => res.json())
                .then(data => {
                    glassOverlay.classList.remove('active');
                    if (data && data.status === 'success' && data.product) {
                        addProductRow(data.product);
                        scanFeedback.innerHTML = `<span class="text-success"><i class="fas fa-check"></i> Added: ${data.product.product_name}</span>`;
                        barcodeInput.value = '';
                        barcodeInput.focus();
                    } else {
                        scanFeedback.innerHTML = `<span class="text-danger"><i class="fas fa-exclamation-triangle"></i> Not found: ${code}</span>`;
                        barcodeInput.select();
                    }
                })
                .catch(err => {
                    glassOverlay.classList.remove('active');
                    scanFeedback.innerHTML = `<span class="text-danger">Error scanning barcode</span>`;
                });
        }
    });

    // Add Empty Row
    $('#addEmptyRowBtn').on('click', function() {
        if (!$('#vendorSelect').val()) {
            alert('Please select a vendor first.');
            if ($('#vendorSelect').hasClass('select2-hidden-accessible')) {
                $('#vendorSelect').select2('open');
            } else {
                $('#vendorSelect').focus();
            }
            return;
        }
        addNewRow();
    });

    $(document).on('click', '.add-row-below-btn', function() {
        addNewRow(null, this.closest('tr'));
    });

    function addNewRow(productData = null, afterRow = null) {
        if (!$('#vendorSelect').val()) {
            return null;
        }
        const tbody = document.getElementById('itemsBody');
        const template = document.getElementById('rowTemplate');
        const clone = template.content.cloneNode(true);
        const tr = clone.querySelector('tr');
        
        if (afterRow && afterRow.parentNode === tbody) {
            afterRow.insertAdjacentElement('afterend', tr);
        } else {
            tbody.appendChild(tr);
        }
        reindexRows();

        const newSelect = $(tr).find('.product-select');
        initSelect2(newSelect);

        if (window.initStyledSelects) {
            window.initStyledSelects(tr);
        }

        if (productData) {
            newSelect.val(productData.id).trigger('change');
            $(tr).find('.item-desc').val(productData.product_name || productData.name);
            $(tr).find('.item-hsn').val(productData.hsn_code || '5208');
            $(tr).find('.item-rate').val(parseFloat(productData.cost_price || productData.purchase_price || productData.rate || 0).toFixed(2));
            if (productData.tax_percentage !== undefined) {
                $(tr).find('.item-tax').val(productData.tax_percentage).trigger('change.select2');
            }
        }

        recalculateAll();
        return tr;
    }

    function addProductRow(product) {
        let existingRow = null;
        $('#itemsBody .item-row').each(function() {
            const pid = $(this).find('.product-select').val();
            if (pid == product.id) {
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
                firstRow.find('.item-desc').val(product.product_name || product.name);
                firstRow.find('.item-hsn').val(product.hsn_code || '5208');
                firstRow.find('.item-rate').val(parseFloat(product.cost_price || product.purchase_price || product.rate || 0).toFixed(2));
                if (product.tax_percentage !== undefined) {
                    firstRow.find('.item-tax').val(product.tax_percentage).trigger('change.select2');
                }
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
            $(this).find('.item-expense-category').attr('name', `items[${index}][expense_category_id]`);
            $(this).find('.item-desc').attr('name', `items[${index}][description]`);
            $(this).find('.item-hsn').attr('name', `items[${index}][hsn_code]`);
            $(this).find('.item-qty').attr('name', `items[${index}][quantity]`);
            $(this).find('.item-rate').attr('name', `items[${index}][rate]`);
            $(this).find('.item-tax').attr('name', `items[${index}][tax_percentage]`);
            $(this).find('.item-amount').attr('name', `items[${index}][amount]`);

            const hasContent = Boolean($(this).find('.product-select').val() || $(this).find('.item-desc').val().trim() || parseFloat($(this).find('.item-rate').val() || 0) > 0);
            $(this).find('.item-desc').prop('required', rows.length === 1 || hasContent);
        });
    }

    // Automatically append a new blank row when typing in the last row's item description
    $(document).on('input', '.item-desc', function() {
        const tr = $(this).closest('tr');
        const val = $(this).val().trim();
        $(this).prop('required', $('#itemsBody .item-row').length === 1 || val !== '' || Boolean(tr.find('.product-select').val()));
        if (val !== '' && tr.is($('#itemsBody .item-row').last())) {
            addNewRow();
        }
    });

    $(document).on('keydown', '.item-desc', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const tr = $(this).closest('tr');
            let nextRow = tr.next('.item-row');
            if (!nextRow.length) {
                nextRow = $(addNewRow());
            }
            const nextDesc = nextRow.find('.item-desc')[0];
            if (nextDesc) nextDesc.focus();
        }
    });

    $('#billForm').on('submit', function() {
        $('#itemsBody .item-row').each(function() {
            if ($('#itemsBody .item-row').length <= 1) return false;
            const pid  = $(this).find('.product-select').val();
            const desc = ($(this).find('.item-desc').val() || '').trim();
            const qty  = parseFloat($(this).find('.item-qty').val() || 0);
            const rate = parseFloat($(this).find('.item-rate').val() || 0);
            if ((!pid && desc === '' && rate <= 0) || qty <= 0) {
                $(this).remove();
            }
        });
        reindexRows();
    });

    $(document).on('change', '.product-select', function() {
        const tr = $(this).closest('tr');
        const selected = $(this).find(':selected');
        const pid = $(this).val();

        if (pid) {
            const rate = selected.data('rate') || 0;
            const hsn = selected.data('hsn') || '5208';
            const tax = selected.data('tax') || 0;
            const text = selected.text().trim();

            if (!tr.find('.item-desc').val()) {
                tr.find('.item-desc').val(text.split('(')[0].trim());
            }
            tr.find('.item-hsn').val(hsn);
            tr.find('.item-rate').val(parseFloat(rate).toFixed(2));
            tr.find('.item-tax').val(tax).trigger('change.select2');
        }
        recalculateRow(tr);
        recalculateAll();

        // Automatically append a new blank row at the bottom if a product was selected on the last row
        if (pid && tr.is($('#itemsBody .item-row').last())) {
            addNewRow();
        }

        if (pid) {
            setTimeout(() => {
                const qtyInput = tr.find('.item-qty')[0];
                if (qtyInput) {
                    qtyInput.focus();
                    qtyInput.select();
                }
            }, 50);
        }
    });

    $(document).on('click', '.remove-row-btn', function() {
        if ($('#itemsBody .item-row').length > 1) {
            $(this).closest('tr').remove();
            reindexRows();
            recalculateAll();
        } else {
            const tr = $(this).closest('tr');
            tr.find('.product-select').val('').trigger('change');
            tr.find('.item-desc').val('');
            tr.find('.item-hsn').val('5208');
            tr.find('.item-qty').val('0');
            tr.find('.item-rate').val('0.00');
            tr.find('.item-tax').val('0').trigger('change.select2');
            recalculateRow(tr);
            recalculateAll();
        }
    });

    $(document).on('input change', '.item-qty, .item-rate, .item-tax', function() {
        recalculateRow($(this).closest('tr'));
        recalculateAll();
    });

    $('#discountType, #discountAmountInput, #shippingChargeInput, #roundoffInput, #customAdjustmentInput').on('input change', function() {
        if (this.id === 'roundoffInput') {
            $(this).data('auto', false);
        }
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
                if (!taxGroups[taxPct]) taxGroups[taxPct] = 0;
                taxGroups[taxPct] += lineAmount;
            }
        });

        // Discount calculation
        const discType = $('#discountType').val();
        const discInput = parseFloat($('#discountAmountInput').val()) || 0;
        let totalDiscount = 0;

        if (discType === 'Percentage') {
            const cappedPercent = Math.min(Math.max(discInput, 0), 100);
            totalDiscount = (subtotal * cappedPercent) / 100;
        } else {
            totalDiscount = Math.min(Math.max(discInput, 0), subtotal);
        }

        // Taxes with proportional discount (round each GST component to 2 decimals before summing)
        const round2 = (v) => Math.round((v + Number.EPSILON) * 100) / 100;
        let totalTax = 0;
        const taxBody = document.getElementById('taxBreakdownBody');
        taxBody.innerHTML = '';

        Object.keys(taxGroups).sort((a, b) => a - b).forEach(slab => {
            const slabAmount = taxGroups[slab];
            const slabProportionalDiscount = subtotal > 0 ? (slabAmount / subtotal) * totalDiscount : 0;
            const taxableValue = Math.max(0, slabAmount - slabProportionalDiscount);
            const rate = parseFloat(slab);
            const slabTax = (taxableValue * rate) / 100;

            if (isInterState) {
                const igstRounded = round2(slabTax);
                totalTax = round2(totalTax + igstRounded);
                taxBody.innerHTML += `
                    <tr>
                        <td class="gst-summary-label text-primary">Add: IGST (${rate}%)</td>
                        <td><input type="text" class="form-control text-end text-primary fw-bold bg-light" readonly value="${igstRounded.toFixed(2)}"></td>
                    </tr>
                `;
            } else {
                const halfRounded = round2(slabTax / 2);
                const halfRate = rate / 2;
                totalTax = round2(totalTax + halfRounded + halfRounded);
                taxBody.innerHTML += `
                    <tr>
                        <td class="gst-summary-label text-primary">Add: CGST (${halfRate}%)</td>
                        <td><input type="text" class="form-control text-end text-primary fw-bold bg-light" readonly value="${halfRounded.toFixed(2)}"></td>
                    </tr>
                    <tr>
                        <td class="gst-summary-label text-primary">Add: SGST (${halfRate}%)</td>
                        <td><input type="text" class="form-control text-end text-primary fw-bold bg-light" readonly value="${halfRounded.toFixed(2)}"></td>
                    </tr>
                `;
            }
        });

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

        const totalTaxable = Math.max(0, subtotal - totalDiscount);
        $('#totalQtyDisplay').val(Number.isInteger(totalQty) ? String(totalQty) : totalQty.toFixed(2));
        $('#subtotal').val(subtotal.toFixed(2));
        $('#calculatedDiscount').val(totalDiscount.toFixed(2));
        $('#taxableAmount').val(totalTaxable.toFixed(2));
        $('#taxAmount').val(totalTax.toFixed(2));
        $('#grandTotalDisplay').val(grandTotal.toFixed(2));
    }

    $('#roundoffInput').on('input change', function() {
        $(this).data('auto', false);
    });

    $('#itemsBody .item-row').each(function() {
        recalculateRow($(this));
    });
    recalculateAll();

    // -------------------------------------------------------------
    // Live Inline Duplicate Bill Number Check for Selected Vendor
    // -------------------------------------------------------------
    const currentBillId = <?= (int) ($bill['id'] ?? 0) ?>;
    let cachedDuplicateBills = [];

    function renderDuplicateModalRows(bills) {
        const tbody = document.getElementById('existingBillsModalTbody');
        if (!tbody) return;
        if (!bills || bills.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8" class="text-center py-3 text-muted">No bills found.</td></tr>';
            return;
        }

        let html = '';
        bills.forEach(function(b) {
            const statusBadgeClass = b.status === 'Paid' ? 'bg-success' : (b.status === 'Overdue' ? 'bg-danger' : 'bg-primary');
            const totalFmt = parseFloat(b.total_amount || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            const balFmt   = parseFloat(b.balance || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            html += `
                <tr>
                    <td class="fw-bold text-primary">${b.bill_number || '-'}</td>
                    <td>${b.reference_number || '-'}</td>
                    <td>${b.bill_date || '-'}</td>
                    <td>${b.due_date || '-'}</td>
                    <td class="text-end fw-bold">₹${totalFmt}</td>
                    <td class="text-end text-danger fw-bold">₹${balFmt}</td>
                    <td class="text-center"><span class="badge ${statusBadgeClass}">${b.status || 'Open'}</span></td>
                    <td class="text-center">
                        <a href="<?= site_url('bills/view/') ?>${b.id}?mode=single" target="_blank" class="btn btn-xs btn-outline-primary" title="View Bill Details">
                            <i class="fas fa-eye me-1"></i> View
                        </a>
                    </td>
                </tr>
            `;
        });
        tbody.innerHTML = html;
    }

    function checkBillDuplicate(field) {
        const vendorId = $('#vendorSelect').val();
        const billNumber = (field === 'bill' ? $('#billNumberInput').val() : $('#referenceNumberInput').val())?.trim();
        const alertBox   = field === 'bill' ? $('#billNumberDuplicateAlert') : $('#refNumberDuplicateAlert');
        const countSpan  = field === 'bill' ? $('#existingBillsCount') : $('#existingRefBillsCount');

        if (!vendorId || !billNumber) {
            alertBox.addClass('d-none');
            return;
        }

        const url = `<?= site_url('bills/check-duplicate') ?>?vendor_id=${encodeURIComponent(vendorId)}&bill_number=${encodeURIComponent(billNumber)}&exclude_id=${currentBillId}`;

        fetch(url, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(r => r.json())
        .then(res => {
            if (res && res.has_duplicate) {
                cachedDuplicateBills = res.bills || [];
                countSpan.text(res.count);
                alertBox.removeClass('d-none');
            } else {
                alertBox.addClass('d-none');
            }
        })
        .catch(err => {
            console.error("Duplicate check error:", err);
        });
    }

    function loadVendorPurchaseOrders(vendorId, preserveRef) {
        const sel = $('#referenceNumberInput');
        const currentVal = preserveRef !== undefined ? preserveRef : (sel.val() || '');
        sel.empty().append('<option value="">-- Select PO / Reference # --</option>');
        if (!vendorId) {
            if (currentVal) sel.append(new Option(currentVal, currentVal, true, true));
            return;
        }
        fetch(`<?= site_url('bills/vendor-pos/') ?>${encodeURIComponent(vendorId)}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(res => {
            const list = (res && res.purchase_orders) ? res.purchase_orders : [];
            let matched = false;
            list.forEach(po => {
                const num = po.purchase_order_number || '';
                const amt = parseFloat(po.total_amount || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                const label = `${num} (${po.order_date || ''} - ₹${amt})`;
                const isSel = currentVal !== '' && currentVal === num;
                if (isSel) matched = true;
                sel.append(new Option(label, num, isSel, isSel));
            });
            if (currentVal && !matched) {
                sel.append(new Option(currentVal, currentVal, true, true));
            }
            checkBillDuplicate('ref');
        })
        .catch(err => console.error('Vendor PO fetch error:', err));
    }

    // Debounced listeners for bill_number and reference_number
    let dupTimer = null;
    $('#billNumberInput').on('input blur', function() {
        clearTimeout(dupTimer);
        dupTimer = setTimeout(() => checkBillDuplicate('bill'), 350);
    });

    $('#referenceNumberInput').on('change', function() {
        checkBillDuplicate('ref');
    });

    $('#vendorSelect').on('change', function() {
        loadVendorPurchaseOrders($(this).val(), '');
        setTimeout(() => {
            checkBillDuplicate('bill');
        }, 200);
    });

    // Modal popup triggers
    $('#viewExistingBillsLink, #viewExistingRefBillsLink').on('click', function(e) {
        e.preventDefault();
        renderDuplicateModalRows(cachedDuplicateBills);
        const modalEl = document.getElementById('existingBillsModal');
        if (modalEl) {
            const modal = new bootstrap.Modal(modalEl);
            modal.show();
        }
    });

    // Transport Type toggle & live total calculation
    function updateBillTransportTotal() {
        const isTransport = ($('#billTransportType').val() === 'Transport');
        const cost    = Math.max(0, parseFloat($('#billTransportCost').val()) || 0);
        const gst     = isTransport ? Math.max(0, parseFloat($('#billTransportGst').val()) || 0) : 0;
        const unload  = Math.max(0, parseFloat($('#billTransportUnloading').val()) || 0);
        const doorDel = isTransport ? Math.max(0, parseFloat($('#billTransportDoorDelivery').val()) || 0) : 0;
        const gstAmt  = (gst > 0 && cost > 0) ? +(cost * gst / 100).toFixed(2) : 0;
        const total   = +(cost + gstAmt + unload + doorDel).toFixed(2);

        $('#billTransportTotalDisplay').text('₹' + total.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        const parts = [];
        if (cost > 0) parts.push('Transport: ₹' + cost.toFixed(2));
        if (gstAmt > 0) parts.push('GST (' + gst + '%): ₹' + gstAmt.toFixed(2));
        if (del > 0) parts.push('Delivery: ₹' + del.toFixed(2));
        if (unload > 0) parts.push('Unloading: ₹' + unload.toFixed(2));
        if (doorDel > 0) parts.push('Door Delivery: ₹' + doorDel.toFixed(2));
        $('#billTransportBreakdown').text(parts.length > 1 ? parts.join(' + ') : '');
    }

    function initBillTransportSelect2() {
        const $trName = $('#billTransportName');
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

    function toggleBillTransportFields() {
        const isTransport = ($('#billTransportType').val() === 'Transport');
        $('.bill-transport-only').toggleClass('d-none', !isTransport);
        if (isTransport) {
            initBillTransportSelect2();
        } else {
            $('#billTransportGst').val('0');
            $('#billTransportDoorDelivery').val('0');
        }
        updateBillTransportTotal();
    }
    $('#billTransportType').on('change', toggleBillTransportFields);
    $('#billTransportCost, #billTransportUnloading, #billTransportDoorDelivery').on('input', updateBillTransportTotal);
    $('#billTransportGst').on('change', updateBillTransportTotal);
    toggleBillTransportFields();

    // Transport LR Image preview + mobile camera capture
    const lrInp  = document.getElementById('billTransportLrImage');
    const lrPrev = document.getElementById('billTransportLrPreview');
    const lrCamBtn = document.getElementById('billTransportCameraBtn');
    const lrCamInp = document.getElementById('billTransportCameraInput');
    function previewBillLr(file) {
        if (!file || !lrPrev) return;
        const reader = new FileReader();
        reader.onload = function(ev) {
            let img = lrPrev.querySelector('img');
            if (!img) {
                lrPrev.innerHTML = '<img src="" alt="Transport LR Preview" class="img-thumbnail" style="max-height: 80px;">';
                img = lrPrev.querySelector('img');
            }
            img.src = ev.target.result;
            lrPrev.classList.remove('d-none');
        };
        reader.readAsDataURL(file);
    }
    if (lrInp) {
        lrInp.addEventListener('change', function() {
            if (this.files && this.files[0]) previewBillLr(this.files[0]);
        });
    }
    if (lrCamBtn && lrCamInp) {
        lrCamBtn.addEventListener('click', function() { lrCamInp.value = ''; lrCamInp.click(); });
        lrCamInp.addEventListener('change', function() {
            if (!this.files || !this.files.length) return;
            const file = this.files[0];
            try {
                const dt = new DataTransfer();
                dt.items.add(file);
                lrInp.files = dt.files;
            } catch (e) {}
            previewBillLr(file);
        });
    }
});
</script>
<?= $this->endSection() ?>
