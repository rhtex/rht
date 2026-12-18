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
                <li class="breadcrumb-item"><a href="<?= base_url('sales_orders') ?>">Sales Orders</a></li>
                <li class="breadcrumb-item active"><?= $order ? 'Edit' : 'Create' ?></li>
            </ol>
        </div>
    </div>

    <?php
    $selectedCustId = $order['customer_id'] ?? ($quotation['customer_id'] ?? ($preselected_customer_id ?? null));
    $activeItems = !empty($order['items']) ? $order['items'] : (!empty($quotation['items']) ? $quotation['items'] : []);
    ?>
    <form id="orderForm"
        action="<?= $order ? site_url('sales_orders/update/' . $order['id']) : site_url('sales_orders/store') ?>"
        method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="is_inter_state" id="isInterStateField"
            value="<?= $order['is_inter_state'] ?? ($quotation['is_inter_state'] ?? 0) ?>">
        <input type="hidden" name="quotation_id"
            value="<?= esc($order['quotation_id'] ?? ($quotation['id'] ?? '')) ?>">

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
        background-color: #fff;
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
</style>

<div class="gst-container mb-4">
    <div class="card border-0 rounded-4 shadow-sm overflow-hidden">
        
        <!-- TOP ROW: Party & Voucher Details -->
        <div class="row g-0 border-bottom border-secondary-subtle">
            
            <!-- LEFT: Party Details -->
            <div class="col-lg-6 border-bottom border-bottom-lg-0 border-end-lg border-secondary-subtle p-3">
                <div class="d-flex justify-content-between align-items-center rounded-2 px-3 py-2 mb-3 text-white" style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);">
                    <h6 class="fw-bold mb-0 text-uppercase"><i class="fas fa-user-tie me-1"></i> Billed To</h6>
                    <span id="taxModeIndicator" class="badge bg-light text-dark" style="display: none;">
                        <span id="taxModeText">Tax Mode</span>
                    </span>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Select Customer <span class="text-danger">*</span></label>
                    <select name="customer_id" id="customerSelect" class="form-select select2" required>
                        <option value="">-- Search Customer --</option>
                        <?php foreach ($customers as $customer): ?>
                            <option value="<?= $customer['id'] ?>" <?= ($selectedCustId == $customer['id']) ? 'selected' : '' ?>>
                                <?= esc($customer['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="customerAddressSection" style="<?= ($selectedCustId) ? '' : 'display: none;' ?>">
                    <div class="row">
                        <div class="col-sm-6 mb-2">
                            <label class="form-label text-primary">Billing Address</label>
                            <div id="billingAddressDisplay" class="border p-2 bg-light rounded" style="min-height: 80px; white-space: pre-wrap; font-size: 0.8rem;"></div>
                        </div>
                        <div class="col-sm-6 mb-2">
                            <label class="form-label text-primary">Shipping Address</label>
                            <div id="shippingAddressDisplay" class="border p-2 bg-light rounded" style="min-height: 80px; white-space: pre-wrap; font-size: 0.8rem;"></div>
                        </div>
                    </div>
                    
                    <div class="row mt-2 bg-light border rounded p-2 m-0 g-2">
                        <div class="col-12 col-sm-6">
                            <label class="form-label">Phone:</label> <span id="customerPhone" class="fw-bold">-</span><br>
                            <label class="form-label">WhatsApp:</label> <span id="customerWhatsapp" class="fw-bold text-success">-</span>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label">GST Type:</label> <span id="customerGstType" class="badge bg-dark">-</span><br>
                            <label class="form-label">GSTIN:</label> <span id="customerGstin" class="fw-bold text-primary">-</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT: Voucher Details -->
            <div class="col-lg-6 p-3">
                <div class="rounded-2 px-3 py-2 mb-3 text-white" style="background: linear-gradient(135deg, #4338ca 0%, #6366f1 100%);">
                    <h6 class="fw-bold text-uppercase mb-0"><i class="fas fa-shopping-cart me-1"></i> Sales Order Details</h6>
                </div>
                
                <div class="row g-2 mb-2">
                    <div class="col-sm-6">
                        <label class="form-label">Order No.</label>
                        <input type="text" name="sales_order_number" class="form-control fw-bold bg-light" value="<?= esc($order['sales_order_number'] ?? $order_number) ?>" readonly>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label">Agent (Optional)</label>
                        <div class="input-group">
                            <select name="agent_id" id="agentSelect" class="form-select select2">
                                <option value="">-- None --</option>
                                <?php foreach ($agents as $agent): ?>
                                    <option value="<?= $agent['id'] ?>" data-commission="<?= $agent['commission_percentage'] ?>" <?= (($order['agent_id'] ?? ($quotation['agent_id'] ?? null)) == $agent['id']) ? 'selected' : '' ?>>
                                        <?= esc($agent['agent_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <input type="number" step="any" min="0" max="100" name="agent_commission_percent" id="agentCommissionPercent"
                                class="form-control text-end" style="max-width: 80px;" placeholder="%" title="Commission %"
                                value="<?= esc($order['agent_commission_percent'] ?? ($quotation['agent_commission_percent'] ?? 0)) ?>">
                            <span class="input-group-text bg-light text-muted" style="font-size: 0.75rem;">%</span>
                        </div>
                    </div>
                </div>

                <div class="row g-2 mb-2">
                    <div class="col-sm-6">
                        <label class="form-label">Order Date <span class="text-danger">*</span></label>
                        <input type="date" name="order_date" id="orderDate" class="form-control" value="<?= esc($order['order_date'] ?? date('Y-m-d')) ?>" required>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label">Expected Shipment Date</label>
                        <input type="date" name="shipment_date" id="shipmentDate" class="form-control" value="<?= esc($order['shipment_date'] ?? date('Y-m-d', strtotime('+3 days'))) ?>">
                    </div>
                </div>
                
                <div class="row g-2 mb-2">
                    <div class="col-sm-6">
                        <label class="form-label">P.O Number</label>
                        <input type="text" name="reference_number" class="form-control" placeholder="Purchase Order Ref" value="<?= esc($order['reference_number'] ?? (!empty($quotation['quotation_number']) ? 'Quotation: ' . $quotation['quotation_number'] : '')) ?>">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label">Selection Type</label>
                        <select name="selection_type" class="form-select">
                            <option value="">-- Select Selection Type --</option>
                            <option value="Personal Selection" <?= (($order['selection_type'] ?? '') == 'Personal Selection') ? 'selected' : '' ?>>Personal Selection</option>
                            <option value="Company Selection" <?= (($order['selection_type'] ?? '') == 'Company Selection') ? 'selected' : '' ?>>Company Selection</option>
                            <option value="Whatsapp Selection" <?= (($order['selection_type'] ?? '') == 'Whatsapp Selection') ? 'selected' : '' ?>>Whatsapp Selection</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- DISPATCH & LOGISTICS BLOCK -->
        <div class="row g-2 border-bottom border-secondary-subtle bg-light p-3 align-items-end">
            <div class="col-md-6">
                <label class="form-label">Transport Name</label>
                <select name="transport_name" id="transportSelect" class="form-select select2">
                    <option value="">-- Select Transport --</option>
                    <?php foreach ($transports as $transport): ?>
                        <option value="<?= esc($transport['transport_name']) ?>" <?= (($order['transport_name'] ?? ($quotation['transport_name'] ?? '')) == $transport['transport_name']) ? 'selected' : '' ?>>
                            <?= esc($transport['transport_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Waybill / LR No.</label>
                <input type="text" name="waybill_number" class="form-control" value="<?= esc($order['waybill_number'] ?? ($quotation['waybill_number'] ?? '')) ?>" placeholder="LR No. (Optional)">
            </div>
        </div>

        <!-- LINE ITEMS -->
        <div class="position-relative" id="lineItemsCardWrapper">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 text-white border-bottom border-secondary-subtle p-2 px-3" style="background: linear-gradient(135deg, #5b21b6 0%, #7c3aed 100%);">
                <div class="d-flex align-items-center gap-2">
                    <h6 class="mb-0 text-uppercase fw-bold"><i class="fas fa-list me-1"></i> Item Details</h6>
                    <span id="barcodeStatusMsg" class="badge bg-success-subtle text-success scan-feedback d-none" style="display: none;"></span>
                </div>
                <div class="d-flex flex-wrap gap-2 flex-grow-1 flex-sm-grow-0 justify-content-end">
                    <div class="input-group input-group-sm flex-grow-1" style="min-width: 185px; max-width: 280px;">
                        <span class="input-group-text bg-white"><i class="fas fa-barcode"></i></span>
                        <input type="text" id="barcodeScanner" class="form-control" placeholder="Scan Barcode & Press Enter..." autocomplete="off">
                    </div>
                    <button type="button" class="btn btn-sm btn-success" onclick="addLineItem()">
                        <i class="fas fa-plus"></i> Add Item
                    </button>
                </div>
            </div>
            
            <div class="table-responsive erp-table-wrap-visible position-relative p-0 m-0 border-bottom border-secondary-subtle">
                <!-- Blur Overlay -->
                <div class="glass-overlay <?= ($selectedCustId) ? '' : 'active' ?>" id="lineItemsOverlay">
                    <div class="bg-white p-3 border border-secondary-subtle text-center shadow rounded-3">
                        <i class="fas fa-lock fs-3 text-muted mb-2"></i>
                        <h6 class="fw-bold text-uppercase">Customer Required</h6>
                        <p class="small text-muted mb-0">Please select a customer above to enable item entry.</p>
                    </div>
                </div>

                <table class="table table-bordered border-secondary-subtle table-sm mb-0 gst-table erp-responsive-items-table" id="itemsTable">
                    <thead>
                        <tr>
                            <th width="3%" class="text-center">#</th>
                            <th width="32%">Product & Description</th>
                            <th width="12%">HSN/SAC</th>
                            <th width="10%" class="text-end">Qty</th>
                            <th width="12%" class="text-end">Rate (₹)</th>
                            <th width="14%" class="text-end">GST %</th>
                            <th width="12%" class="text-end">Amount (₹)</th>
                            <th width="5%" class="text-center">Del</th>
                        </tr>
                    </thead>
                    <tbody id="itemsBody">
                        <?php if (!empty($activeItems)): ?>
                            <?php foreach ($activeItems as $index => $item): ?>
                                <tr class="item-row">
                                    <td class="text-center fw-bold index-column text-muted erp-col-num"><?= $index + 1 ?></td>
                                    <td class="erp-col-full" data-label="Product &amp; Description">
                                        <select name="items[<?= $index ?>][product_id]" class="form-select product-select select2">
                                            <option value="">-- Select Product --</option>
                                            <?php foreach ($products as $product): ?>
                                                <option value="<?= $product['id'] ?>" data-hsn="<?= esc($product['hsn_code']) ?>"
                                                    data-rate="<?= $product['selling_price'] ?>"
                                                    data-gst="<?= $product['tax_percentage'] ?>"
                                                    <?= ($item['product_id'] == $product['id']) ? 'selected' : '' ?>>
                                                    <?= esc($product['product_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <input type="text" name="items[<?= $index ?>][description]" class="form-control form-control-sm mt-1 desc-input"
                                            placeholder="Item specifications / notes..." value="<?= esc($item['description'] ?? '') ?>">
                                    </td>
                                    <td data-label="HSN / SAC"><input type="text" name="items[<?= $index ?>][hsn_code]" class="form-control text-center hsn" value="<?= esc($item['hsn_code'] ?? '') ?>"></td>
                                    <td data-label="Qty"><input type="number" name="items[<?= $index ?>][quantity]" class="form-control text-end qty" value="<?= esc($item['quantity']) ?>" step="any" min="0.01" required oninput="calculateRow(this)" onchange="calculateRow(this)"></td>
                                    <td data-label="Rate (₹)"><input type="number" name="items[<?= $index ?>][rate]" class="form-control text-end rate" value="<?= esc($item['rate']) ?>" step="any" min="0" required oninput="calculateRow(this)" onchange="calculateRow(this)"></td>
                                    <td data-label="GST %">
                                        <select name="items[<?= $index ?>][tax_percentage]" class="form-select text-end gst" onchange="calculateRow(this)">
                                            <option value="0">0%</option>
                                            <?php foreach ($taxes as $tax): ?>
                                                <option value="<?= $tax['percentage'] ?>" <?= ((float)$item['tax_percentage'] == (float)$tax['percentage']) ? 'selected' : '' ?>>
                                                    GST <?= $tax['percentage'] + 0 ?>%
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td class="erp-col-amount" data-label="Amount (₹)"><input type="text" class="form-control text-end fw-bold amount bg-light" readonly value="<?= number_format($item['amount'] ?? ($item['quantity'] * $item['rate']), 2, '.', '') ?>"></td>
                                    <td class="text-center text-nowrap erp-col-actions">
                                        <button type="button" class="btn btn-sm text-success p-0 me-2" onclick="addLineItem(this.closest('tr'))" title="Add Line Item Below"><i class="fas fa-plus-circle"></i></button>
                                        <button type="button" class="btn btn-sm text-danger p-0" onclick="removeRow(this)" title="Delete Row"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr class="item-row">
                                <td class="text-center fw-bold index-column text-muted erp-col-num">1</td>
                                <td class="erp-col-full" data-label="Product &amp; Description">
                                    <select name="items[0][product_id]" class="form-select product-select select2">
                                        <option value="">-- Select Product --</option>
                                        <?php foreach ($products as $product): ?>
                                            <option value="<?= $product['id'] ?>" data-hsn="<?= esc($product['hsn_code']) ?>"
                                                data-rate="<?= $product['selling_price'] ?>"
                                                data-gst="<?= $product['tax_percentage'] ?>">
                                                <?= esc($product['product_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="text" name="items[0][description]" class="form-control form-control-sm mt-1 desc-input" placeholder="Item specifications / notes...">
                                </td>
                                <td data-label="HSN / SAC"><input type="text" name="items[0][hsn_code]" class="form-control text-center hsn"></td>
                                <td data-label="Qty"><input type="number" name="items[0][quantity]" class="form-control text-end qty" value="0" step="any" min="0.01" required oninput="calculateRow(this)" onchange="calculateRow(this)"></td>
                                <td data-label="Rate (₹)"><input type="number" name="items[0][rate]" class="form-control text-end rate" value="0.00" step="any" min="0" required oninput="calculateRow(this)" onchange="calculateRow(this)"></td>
                                <td data-label="GST %">
                                    <select name="items[0][tax_percentage]" class="form-select text-end gst" onchange="calculateRow(this)">
                                        <option value="0">0%</option>
                                        <?php foreach ($taxes as $tax): ?>
                                            <option value="<?= $tax['percentage'] ?>">
                                                GST <?= $tax['percentage'] + 0 ?>%
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td class="erp-col-amount" data-label="Amount (₹)"><input type="text" class="form-control text-end fw-bold amount bg-light" readonly value="0.00"></td>
                                <td class="text-center text-nowrap erp-col-actions">
                                    <button type="button" class="btn btn-sm text-success p-0 me-2" onclick="addLineItem(this.closest('tr'))" title="Add Line Item Below"><i class="fas fa-plus-circle"></i></button>
                                    <button type="button" class="btn btn-sm text-danger p-0" onclick="removeRow(this)" title="Delete Row"><i class="fas fa-trash"></i></button>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- FOOTER: Notes & Summary -->
        <div class="row g-0">
            <!-- LEFT: Notes -->
            <div class="col-lg-7 border-bottom border-bottom-lg-0 border-end-lg border-secondary-subtle p-3 d-flex flex-column">
                <div class="mb-3">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control bg-light" rows="3" placeholder="Add notes for the customer..."><?= esc($order['notes'] ?? ($quotation['notes'] ?? '')) ?></textarea>
                </div>
                <div class="mt-auto">
                    <label class="form-label">Terms & Conditions</label>
                    <textarea name="terms" class="form-control bg-light" rows="3" placeholder="Terms..."><?= esc($order['terms'] ?? ($quotation['terms'] ?? "1. Standard sales order terms apply.\n2. Goods once confirmed will be processed for delivery as per schedule.")) ?></textarea>
                </div>
            </div>
            
            <!-- RIGHT: Summary -->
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
                                    <input type="number" step="any" name="discount_amount" id="discount_amount" class="form-control text-end" style="min-width: 60px;"
                                        value="<?= esc($order['discount_amount'] ?? ($quotation['discount_amount'] ?? 0)) ?>" min="0" oninput="calculateTotals()" onchange="calculateTotals()">
                                    <select name="discount_type" id="discount_type" class="form-select no-select2" style="max-width: 60px; flex: 0 0 60px;" onchange="calculateTotals()">
                                        <option value="Percentage" <?= ((($order['discount_type'] ?? ($quotation['discount_type'] ?? '')) == 'Percentage') || empty($order['discount_type'])) ? 'selected' : '' ?>>%</option>
                                        <option value="Fixed" <?= (($order['discount_type'] ?? ($quotation['discount_type'] ?? '')) == 'Fixed') ? 'selected' : '' ?>>₹</option>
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
                        <td><input type="number" name="shipping_charge" id="shipping_charge" class="form-control text-end"
                            value="<?= esc($order['shipping_charge'] ?? ($quotation['shipping_charge'] ?? 0)) ?>" min="0" step="any" oninput="calculateTotals()" onchange="calculateTotals()"></td>
                    </tr>
                    <tr>
                        <td class="gst-summary-label">
                            <input type="text" name="adjustment_label" class="form-control form-control-sm" placeholder="Custom Adjustment Label"
                                value="<?= esc(old('adjustment_label', $order['adjustment_label'] ?? ($quotation['adjustment_label'] ?? 'Adjustment'))) ?>">
                        </td>
                        <td><input type="number" step="any" name="adjustment_amount" id="adjustment_amount" class="form-control text-end"
                            value="<?= esc(old('adjustment_amount', $order['adjustment_amount'] ?? ($quotation['adjustment_amount'] ?? 0))) ?>" oninput="calculateTotals()" onchange="calculateTotals()"></td>
                    </tr>
                    <tr>
                        <td class="gst-summary-label">Round Off</td>
                        <td><input type="number" step="any" name="roundoff_amount" id="roundoff_amount" class="form-control text-end no-spinner"
                            data-auto="<?= !empty($order) ? 'false' : 'true' ?>"
                            value="<?= esc(number_format((float)($order['roundoff_amount'] ?? ($quotation['roundoff_amount'] ?? 0)), 2, '.', '')) ?>"
                            oninput="onManualRoundoff()" onchange="onManualRoundoff()"></td>
                    </tr>
                    <tr class="grand-total-row border-top border-secondary-subtle">
                        <td class="py-3">Grand Total (₹)</td>
                        <td class="py-3"><input type="text" id="totalAmount" name="total_amount" class="form-control text-end fw-bold bg-transparent border-0 fs-5" readonly value="0.00"></td>
                    </tr>
                </table>
                <div class="p-3 text-end bg-light border-top border-secondary-subtle">
                    <a href="<?= site_url('sales_orders') ?>" class="btn btn-secondary me-2">Cancel</a>
                    <button type="submit" id="submitBtn" class="btn btn-dark fw-bold"><i class="fas fa-save me-1"></i> Save Order</button>
                </div>
            </div>
        </div>
    </div>
</div>
</form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    let rowIndex = <?= (!empty($activeItems)) ? count($activeItems) : 1 ?>;
    let isInterState = <?= (!empty($order['is_inter_state']) || !empty($quotation['is_inter_state'])) ? 'true' : 'false' ?>;

    // Global caches for clean HTML templates
    let _productOptionsHtml = '';
    let _taxOptionsHtml = '';

    function addLineItem(afterRow = null, silent = false) {
        const customerId = $('#customerSelect').val();
        if (!customerId) {
            if (!silent) {
                alert('Please select a customer first.');
                $('#customerSelect').select2('open');
            }
            return;
        }

        const tbody = document.getElementById('itemsBody');
        const row = document.createElement('tr');
        row.className = 'item-row';

        const productOptions = _productOptionsHtml || document.querySelector('.product-select').innerHTML;
        const taxOptions = _taxOptionsHtml || document.querySelector('.gst').innerHTML;

        row.innerHTML = `
            <td class="text-center fw-bold index-column text-muted erp-col-num">${document.querySelectorAll('.item-row').length + 1}</td>
            <td class="erp-col-full" data-label="Product &amp; Description">
                <select name="items[${rowIndex}][product_id]" class="form-select product-select select2">
                    ${productOptions}
                </select>
                <input type="text" name="items[${rowIndex}][description]" class="form-control form-control-sm mt-1 desc-input" placeholder="Item specifications / notes...">
            </td>
            <td data-label="HSN / SAC"><input type="text" name="items[${rowIndex}][hsn_code]" class="form-control text-center hsn"></td>
            <td data-label="Qty"><input type="number" name="items[${rowIndex}][quantity]" class="form-control text-end qty" value="0" step="any" min="0.01" required oninput="calculateRow(this)" onchange="calculateRow(this)"></td>
            <td data-label="Rate (₹)"><input type="number" name="items[${rowIndex}][rate]" class="form-control text-end rate" value="0.00" step="any" min="0" required oninput="calculateRow(this)" onchange="calculateRow(this)"></td>
            <td data-label="GST %">
                <select name="items[${rowIndex}][tax_percentage]" class="form-select text-end gst" onchange="calculateRow(this)">
                    ${taxOptions}
                </select>
            </td>
            <td class="erp-col-amount" data-label="Amount (₹)"><input type="text" class="form-control text-end fw-bold amount bg-light" readonly value="0.00"></td>
            <td class="text-center text-nowrap erp-col-actions">
                <button type="button" class="btn btn-sm text-success p-0 me-2" onclick="addLineItem(this.closest('tr'))" title="Add Line Item Below"><i class="fas fa-plus-circle"></i></button>
                <button type="button" class="btn btn-sm text-danger p-0" onclick="removeRow(this)" title="Delete Row"><i class="fas fa-trash"></i></button>
            </td>
        `;
        if (afterRow && afterRow.parentNode === tbody) {
            afterRow.insertAdjacentElement('afterend', row);
        } else {
            tbody.appendChild(row);
        }

        const newSelect = row.querySelector('.product-select');
        initSelect2(newSelect);

        if (window.initStyledSelects) {
            window.initStyledSelects(row);
        }

        updateRowTaxOptions(row.querySelector('.gst'), isInterState);

        rowIndex++;
        updateIndices();
    }

    function updateProductDetails(select) {
        const $select = $(select);
        const $option = $select.find(':selected');

        if (!$option.val()) return;

        const row = $select.closest('tr')[0];
        if (!row) return;

        const hsn = $option.attr('data-hsn') || '';
        const rate = parseFloat($option.attr('data-rate')) || 0;
        const gstAttr = $option.attr('data-gst');
        const prodName = $option.text().trim();

        row.querySelector('.hsn').value = hsn;
        row.querySelector('.rate').value = rate.toFixed(2);

        const descInput = row.querySelector('.desc-input');
        if (descInput) {
            descInput.value = prodName;
        }

        if (gstAttr !== undefined && gstAttr !== null && gstAttr !== '') {
            const gstVal = parseFloat(gstAttr);
            const gstSelect = row.querySelector('.gst');
            let matched = false;

            for (let i = 0; i < gstSelect.options.length; i++) {
                if (parseFloat(gstSelect.options[i].value) === gstVal) {
                    gstSelect.selectedIndex = i;
                    matched = true;
                    break;
                }
            }

            if (!matched) {
                gstSelect.value = "0";
            }
            $(gstSelect).trigger('change.select2');
        }

        calculateRow(select);

        // Automatically append a new blank row at the bottom if this is the last row
        const $allRows = $('#itemsBody tr.item-row');
        const isLastRow = $select.closest('tr').is($allRows.last());
        if (isLastRow) {
            addLineItem(null, true);
        }

        // Move focus to the qty field after Select2 finishes closing
        setTimeout(() => {
            const qtyInput = row.querySelector('.qty');
            if (qtyInput) {
                qtyInput.focus();
                qtyInput.select();
            }
        }, 50);
    }

    function removeRow(btn) {
        const rows = document.querySelectorAll('.item-row');
        if (rows.length > 1) {
            btn.closest('tr').remove();
            updateIndices();
            calculateTotals();
        } else {
            alert('At least one item row is required.');
        }
    }

    function updateIndices() {
        document.querySelectorAll('.item-row').forEach((row, index) => {
            row.querySelector('.index-column').textContent = index + 1;
        });
    }

    $(document).on('input', '.desc-input', function() {
        const tr = $(this).closest('tr');
        if ($(this).val().trim() !== '' && tr.is($('#itemsBody tr.item-row').last())) {
            addLineItem(null, true);
        }
    });

    $(document).on('keydown', '.desc-input', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const tr = $(this).closest('tr');
            let nextRow = tr.next('tr.item-row');
            if (!nextRow.length) {
                addLineItem(null, true);
                nextRow = tr.next('tr.item-row');
            }
            const nextDesc = nextRow.find('.desc-input')[0];
            if (nextDesc) nextDesc.focus();
        }
    });

    $('#itemsBody').closest('form').on('submit', function() {
        $('#itemsBody tr.item-row').each(function() {
            if ($('#itemsBody tr.item-row').length <= 1) return false;
            const pid  = $(this).find('.product-select').val();
            const desc = ($(this).find('.desc-input').val() || '').trim();
            const rate = parseFloat($(this).find('.rate').val() || 0);
            if (!pid && desc === '' && rate <= 0) {
                $(this).remove();
            }
        });
        updateIndices();
    });

    function calculateRow(input) {
        const row = input.closest('tr');
        const qty = parseFloat(row.querySelector('.qty').value) || 0;
        const rate = parseFloat(row.querySelector('.rate').value) || 0;
        const amount = qty * rate;
        row.querySelector('.amount').value = amount.toFixed(2);
        calculateTotals();
    }

    function calculateTotals() {
        let grossSubtotal = 0;
        let totalQty = 0;
        const itemRows = document.querySelectorAll('.item-row');
        const itemData = [];

        itemRows.forEach(row => {
            const qty = parseFloat(row.querySelector('.qty').value) || 0;
            const rate = parseFloat(row.querySelector('.rate').value) || 0;
            const amount = qty * rate;
            const gstPercentage = parseFloat(row.querySelector('.gst').value) || 0;

            totalQty += qty;
            grossSubtotal += amount;
            itemData.push({ amount, gstPercentage });
        });

        const discountInput = parseFloat(document.getElementById('discount_amount').value) || 0;
        const discountType = document.getElementById('discount_type').value;
        let totalDiscount = 0;

        if (discountType === 'Percentage') {
            const cappedPercent = Math.min(Math.max(discountInput, 0), 100);
            totalDiscount = (grossSubtotal * cappedPercent) / 100;
        } else {
            totalDiscount = Math.min(Math.max(discountInput, 0), grossSubtotal);
        }

        const round2 = (v) => Math.round((v + Number.EPSILON) * 100) / 100;
        let taxBreakdown = {};

        itemData.forEach(item => {
            const itemDiscount = (grossSubtotal > 0) ? (item.amount / grossSubtotal * totalDiscount) : 0;
            const taxableValue = Math.max(0, item.amount - itemDiscount);
            const taxAmount = (taxableValue * item.gstPercentage) / 100;

            if (item.gstPercentage > 0) {
                taxBreakdown[item.gstPercentage] = (taxBreakdown[item.gstPercentage] || 0) + taxAmount;
            }
        });

        const taxBody = document.getElementById('taxBreakdownBody');
        taxBody.innerHTML = '';
        let totalTax = 0;

        Object.keys(taxBreakdown).sort((a, b) => a - b).forEach(percentage => {
            const amount = taxBreakdown[percentage];
            const rate = parseFloat(percentage);

            if (isInterState) {
                const igstRounded = round2(amount);
                totalTax = round2(totalTax + igstRounded);
                taxBody.innerHTML += `
                    <tr>
                        <td class="gst-summary-label text-primary">Add: IGST (${rate}%)</td>
                        <td><input type="text" class="form-control text-end text-primary fw-bold bg-light" readonly value="${igstRounded.toFixed(2)}"></td>
                    </tr>
                `;
            } else {
                const halfRounded = round2(amount / 2);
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

        const shipping = Math.max(0, parseFloat(document.getElementById('shipping_charge').value) || 0);
        const adjEl = document.getElementById('adjustment_amount');
        const customAdj = adjEl ? (parseFloat(adjEl.value) || 0) : 0;
        const roundoffEl = document.getElementById('roundoff_amount');
        const preRoundoffTotal = round2((grossSubtotal - totalDiscount) + totalTax + shipping + customAdj);
        let roundoff = 0;
        let netTotal = 0;

        if (roundoffEl && roundoffEl.dataset.auto === 'false') {
            roundoff = parseFloat(roundoffEl.value) || 0;
            netTotal = Math.max(0, round2(preRoundoffTotal + roundoff));
        } else {
            netTotal = Math.round(preRoundoffTotal);
            roundoff = round2(netTotal - preRoundoffTotal);
            if (roundoffEl) {
                roundoffEl.value = roundoff.toFixed(2);
            }
        }

        const totalTaxable = Math.max(0, grossSubtotal - totalDiscount);

        const qtyEl = document.getElementById('totalQtyDisplay');
        if (qtyEl) qtyEl.value = Number.isInteger(totalQty) ? String(totalQty) : totalQty.toFixed(2);
        document.getElementById('subtotal').value = grossSubtotal.toFixed(2);
        document.getElementById('calculatedDiscount').value = totalDiscount.toFixed(2);
        document.getElementById('taxableAmount').value = totalTaxable.toFixed(2);
        document.getElementById('taxAmount').value = totalTax.toFixed(2);
        document.getElementById('totalAmount').value = netTotal.toFixed(2);
    }

    function onManualRoundoff() {
        const el = document.getElementById('roundoff_amount');
        if (el) el.dataset.auto = 'false';
        calculateTotals();
    }

    function updateRowTaxOptions(select, interState) {
        if (!select) return;
        for (let i = 0; i < select.options.length; i++) {
            const opt = select.options[i];
            const pct = opt.value ? parseFloat(opt.value) : 0;
            opt.text = 'GST ' + pct + '%';
        }
        if (window.jQuery && $(select).data('select2')) {
            $(select).trigger('change.select2');
        }
    }

    function updateAllTaxOptions(interState) {
        document.querySelectorAll('.gst').forEach(select => {
            updateRowTaxOptions(select, interState);
        });
    }

    function fetchCustomerDetails(customerId) {
        const taxModeIndicator = $('#taxModeIndicator');
        const taxModeText = $('#taxModeText');

        if (!customerId) {
            isInterState = false;
            $('#isInterStateField').val(0);
            taxModeIndicator.hide();
            $('#customerAddressSection').slideUp();
            $('#lineItemsOverlay').addClass('active');
            $('#billingAddressDisplay').text('');
            $('#shippingAddressDisplay').text('');
            calculateTotals();
            return;
        }

        $('#customerAddressSection').slideDown();
        $('#lineItemsOverlay').removeClass('active');

        fetch('<?= site_url('customers/details') ?>/' + customerId)
            .then(response => {
                if (!response.ok) throw new Error('Network response was not ok');
                return response.json();
            })
            .then(data => {
                isInterState = !!data.is_inter_state;
                $('#isInterStateField').val(isInterState ? 1 : 0);

                $('#billingAddressDisplay').text(data.billing_address || 'N/A');
                $('#shippingAddressDisplay').text(data.shipping_address || 'N/A');

                $('#customerPhone').text(data.phone || 'N/A');
                $('#customerWhatsapp').text(data.whatsapp_number || 'N/A');
                $('#customerGstType').text(data.gst_type || 'Unregistered');
                $('#customerGstin').text(data.gstin || 'N/A');

                taxModeIndicator.show();
                if (isInterState) {
                    taxModeIndicator.removeClass('bg-secondary bg-success').addClass('bg-info');
                    taxModeText.text('Inter-State (IGST)');
                } else {
                    taxModeIndicator.removeClass('bg-secondary bg-info').addClass('bg-success');
                    taxModeText.text('Intra-State (CGST + SGST)');
                }

                updateAllTaxOptions(isInterState);

                if (data.agent_id && !$('#agentSelect').val()) {
                    $('#agentSelect').val(data.agent_id).trigger('change');
                    if (data.agent_commission) {
                        $('#agentCommissionPercent').val(data.agent_commission);
                    }
                }

                calculateTotals();
            })
            .catch(error => {
                console.error('Error fetching customer details:', error);
                taxModeIndicator.show().removeClass('bg-info bg-success').addClass('bg-warning');
                taxModeText.text('Tax mode default');
            });
    }

    function initSelect2(element) {
        const config = {
            theme: 'bootstrap-5',
            placeholder: '-- Select --',
            allowClear: true,
            width: '100%'
        };

        if (element) {
            const select = $(element);
            if (select.data('select2')) {
                select.select2('destroy');
            }
            select.select2(config);
        } else {
            $('.select2').each(function () {
                initSelect2(this);
            });
        }
    }

    function showBarcodeFeedback(msg, isError = false) {
        const $badge = $('#barcodeStatusMsg');
        $badge.text(msg).removeClass('d-none');
        if (isError) {
            $badge.removeClass('bg-success-subtle text-success')
                  .addClass('bg-danger-subtle text-danger');
        } else {
            $badge.removeClass('bg-danger-subtle text-danger')
                  .addClass('bg-success-subtle text-success');
        }
        $badge.stop(true, true).fadeIn().delay(2500).fadeOut(function () {
            $(this).addClass('d-none');
        });
    }

    function addProductByBarcodeData(product) {
        let existingRow = null;
        document.querySelectorAll('.item-row').forEach(row => {
            const select = row.querySelector('.product-select');
            if (select && select.value == product.id) {
                existingRow = row;
            }
        });

        if (existingRow) {
            const qtyInput = existingRow.querySelector('.qty');
            qtyInput.value = (parseFloat(qtyInput.value) || 0) + 1;
            calculateRow(qtyInput);
            showBarcodeFeedback(`Qty +1: ${product.product_name}`);
        } else {
            const rows = document.querySelectorAll('.item-row');
            let targetRow = null;
            if (rows.length === 1) {
                const firstRowSelect = rows[0].querySelector('.product-select');
                if (!firstRowSelect.value) {
                    targetRow = rows[0];
                }
            }

            if (!targetRow) {
                addLineItem();
                const updatedRows = document.querySelectorAll('.item-row');
                targetRow = updatedRows[updatedRows.length - 1];
            }

            const select = targetRow.querySelector('.product-select');
            $(select).val(product.id).trigger('change');
            showBarcodeFeedback(`Added: ${product.product_name}`);
        }
    }

    $(document).ready(function () {
        const $productSelect = $('.product-select').first();
        const $gstSelect = $('.gst').first();

        if ($productSelect.length) {
            const $clone = $productSelect.clone();
            $clone.find('option').prop('selected', false).removeAttr('selected');
            _productOptionsHtml = $clone.html();
        }

        if ($gstSelect.length) {
            const $clone = $gstSelect.clone();
            $clone.find('option').prop('selected', false).removeAttr('selected');
            _taxOptionsHtml = $clone.html();
        }

        initSelect2();

        $('#agentSelect').on('change', function () {
            const selectedOption = $(this).find(':selected');
            const commission = selectedOption.data('commission');
            if (commission !== undefined && commission !== null && commission !== '') {
                $('#agentCommissionPercent').val(commission);
            } else if (!$(this).val()) {
                $('#agentCommissionPercent').val(0);
            }
        });

        $(document).on('change select2:select', '.product-select', function () {
            updateProductDetails(this);
        });

        $('#customerSelect').on('change select2:select', function () {
            const customerId = $(this).val();
            fetchCustomerDetails(customerId);
        });

        const initialCustomerId = $('#customerSelect').val();
        if (initialCustomerId) {
            fetchCustomerDetails(initialCustomerId);
        } else {
            calculateTotals();
        }

        $('#barcodeScanner').on('keypress', function (e) {
            if (e.which === 13) {
                e.preventDefault();

                const customerId = $('#customerSelect').val();
                if (!customerId) {
                    showBarcodeFeedback('Please select a customer first!', true);
                    $('#customerSelect').select2('open');
                    return;
                }

                const barcode = $(this).val().trim();
                if (!barcode) return;

                const $input = $(this);
                $input.prop('disabled', true);

                $.ajax({
                    url: '<?= site_url('master-data/product-by-barcode') ?>',
                    method: 'GET',
                    data: { barcode: barcode },
                    success: function (response) {
                        if (response.success && response.data) {
                            addProductByBarcodeData(response.data);
                            $input.val('');
                        } else {
                            showBarcodeFeedback('Product not found for barcode: ' + barcode, true);
                            $input.select();
                        }
                    },
                    error: function (xhr) {
                        showBarcodeFeedback('Product not found for barcode: ' + barcode, true);
                        $input.select();
                    },
                    complete: function () {
                        $input.prop('disabled', false).focus();
                    }
                });
            }
        });

        $('#orderForm').on('submit', function (e) {
            if (!this.checkValidity()) {
                return true;
            }
            const $btn = $('#submitBtn');
            $btn.prop('disabled', true);
            $btn.html('<i class="fas fa-spinner fa-spin me-1"></i> Saving...');
        });
    });
</script>
<?= $this->endSection() ?>
