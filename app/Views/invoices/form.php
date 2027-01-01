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
                <li class="breadcrumb-item"><a href="<?= base_url('invoices') ?>">Invoices</a></li>
                <li class="breadcrumb-item active"><?= ($invoice && empty($is_clone)) ? 'Edit' : (!empty($is_clone) ? 'Clone' : 'Create') ?></li>
            </ol>
        </div>
    </div>

    <?php
    $selectedCustId = $invoice['customer_id'] ?? ($sales_order['customer_id'] ?? ($quotation['customer_id'] ?? ($preselected_customer_id ?? null)));
    $activeInvoiceItems = !empty($invoice['items']) ? $invoice['items'] : (!empty($sales_order['items']) ? $sales_order['items'] : (!empty($quotation['items']) ? $quotation['items'] : []));
    ?>
    <form id="invoiceForm"
        action="<?= ($invoice && empty($is_clone)) ? site_url('invoices/update/' . $invoice['id']) : site_url('invoices/store') ?>"
        method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="is_inter_state" id="isInterStateField"
            value="<?= $invoice['is_inter_state'] ?? ($sales_order['is_inter_state'] ?? ($quotation['is_inter_state'] ?? 0)) ?>">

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
        #itemsTable tbody tr.item-row > td.inv-col-num {
            grid-column: 1 / 2;
            display: flex;
            align-items: center;
            font-size: 0.9rem;
            color: #1e3a8a !important;
            border-bottom: 1px solid #f1f5f9 !important;
            padding-bottom: 6px !important;
        }
        #itemsTable tbody tr.item-row > td.inv-col-num::before {
            content: "Item #";
            display: inline;
            margin-right: 4px;
            margin-bottom: 0;
            font-size: 0.85rem;
        }
        #itemsTable tbody tr.item-row > td.inv-col-actions {
            grid-column: 2 / 3;
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 8px;
            border-bottom: 1px solid #f1f5f9 !important;
            padding-bottom: 6px !important;
        }
        #itemsTable tbody tr.item-row > td.inv-col-actions .btn {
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
        #itemsTable tbody tr.item-row > td.inv-col-actions .btn i {
            font-size: 1rem !important;
        }
        #itemsTable tbody tr.item-row > td.inv-col-product {
            grid-column: 1 / -1;
        }
        #itemsTable tbody tr.item-row > td.inv-col-product .design-wrap {
            flex-wrap: wrap;
        }
        #itemsTable tbody tr.item-row > td.inv-col-amount {
            grid-column: 1 / -1;
            background: #eff6ff;
            border: 1px solid #bfdbfe !important;
            border-radius: 8px;
            padding: 8px 12px !important;
            margin-top: 2px;
        }
        #itemsTable tbody tr.item-row > td.inv-col-amount::before {
            color: #1e3a8a;
        }
        #itemsTable tbody tr.item-row > td.inv-col-amount .amount {
            font-size: 1.05rem;
            color: #1e3a8a;
            background: transparent !important;
            border: 0 !important;
            padding: 0 !important;
            min-height: auto;
        }
        #itemsTable tbody tr.item-row .qty,
        #itemsTable tbody tr.item-row .rate,
        #itemsTable tbody tr.item-row .hsn,
        #itemsTable tbody tr.item-row .gst {
            text-align: left !important;
        }
        #lineItemsCardWrapper > .table-responsive {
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
        <div class="card-header text-white py-3 px-3 px-sm-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="mb-0 fw-bold">
                <i class="fas fa-file-invoice-dollar me-2"></i><?= $invoice ? 'Edit Tax Invoice' : 'Create Tax Invoice' ?>
            </h5>
            <span class="badge bg-light text-dark fw-bold px-3 py-2">
                <i class="fas fa-hashtag me-1"></i><?= esc($invoice['invoice_number'] ?? $invoice_number) ?>
            </span>
        </div>
        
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
                            <?php 
                                $cityText = !empty($customer['city']) ? ' - ' . esc($customer['city']) : '';
                                $customerLabel = esc($customer['name']) . $cityText;
                            ?>
                            <option value="<?= $customer['id'] ?>" <?= ($selectedCustId == $customer['id']) ? 'selected' : '' ?>>
                                <?= $customerLabel ?>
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
                    <h6 class="fw-bold text-uppercase mb-0"><i class="fas fa-file-invoice me-1"></i> Invoice Details</h6>
                </div>
                
                <div class="row g-2 mb-2">
                    <div class="col-sm-6">
                        <label class="form-label">Invoice No.</label>
                        <input type="text" name="invoice_number" class="form-control fw-bold bg-light" value="<?= esc($invoice['invoice_number'] ?? $invoice_number) ?>" readonly>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label">Agent (Optional)</label>
                        <div class="input-group">
                            <select name="agent_id" id="agentSelect" class="form-select select2">
                                <option value="">-- None --</option>
                                <?php foreach ($agents as $agent): ?>
                                    <option value="<?= $agent['id'] ?>" data-commission="<?= $agent['commission_percentage'] ?>" <?= ($invoice && $invoice['agent_id'] == $agent['id']) ? 'selected' : '' ?>>
                                        <?= esc($agent['agent_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <input type="number" step="any" min="0" max="100" name="agent_commission_percent" id="agentCommissionPercent"
                                class="form-control text-end" style="max-width: 80px;" placeholder="%" title="Commission %"
                                value="<?= esc($invoice['agent_commission_percent'] ?? 0) ?>">
                            <span class="input-group-text bg-light text-muted" style="font-size: 0.75rem;">%</span>
                        </div>
                    </div>
                </div>

                <div class="row g-2 mb-2">
                    <div class="col-sm-6">
                        <label class="form-label">Invoice Date <span class="text-danger">*</span></label>
                        <input type="date" name="invoice_date" id="invoiceDate" class="form-control" value="<?= esc($invoice['invoice_date'] ?? date('Y-m-d')) ?>" required onchange="calculateDueDate(true)">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label">Due Date <span class="text-danger">*</span></label>
                        <input type="date" name="due_date" id="dueDate" class="form-control text-danger fw-bold" value="<?= esc($invoice['due_date'] ?? date('Y-m-d', strtotime('+30 days'))) ?>" required>
                    </div>
                </div>
                
                <div class="row g-2">
                    <div class="col-sm-6">
                        <label class="form-label">P.O Number</label>
                        <input type="text" name="reference_number" class="form-control" placeholder="Purchase Order Ref" value="<?= esc($invoice['reference_number'] ?? '') ?>">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label">P.O Date</label>
                        <input type="date" name="po_date" class="form-control" value="<?= esc($invoice['po_date'] ?? '') ?>">
                    </div>
                </div>

                <?php
                // Determine SO values: from existing invoice, or from a sales order being converted
                $soNumber      = $invoice['so_number'] ?? ($sales_order['sales_order_number'] ?? '');
                $soDate        = $invoice['so_date']   ?? ($sales_order['order_date'] ?? '');
                $selectionType = $invoice['selection_type'] ?? ($sales_order['selection_type'] ?? '');
                $fromSO        = !empty($sales_order);
                ?>
                <input type="hidden" name="sales_order_id" value="<?= esc($sales_order['id'] ?? '') ?>">
                <input type="hidden" name="quotation_id" value="<?= esc($quotation['id'] ?? '') ?>">
                <div class="row g-2 mt-1">
                    <div class="col-sm-4">
                        <label class="form-label">SO Number
                            <?php if ($fromSO): ?>
                                <span class="badge bg-info text-white ms-1" style="font-size:0.7rem;">Auto-filled from SO</span>
                            <?php endif; ?>
                        </label>
                        <input type="text" name="so_number" class="form-control <?= $fromSO ? 'bg-light' : '' ?>"
                            placeholder="Sales Order No." value="<?= esc($soNumber) ?>"
                            <?= $fromSO ? 'readonly' : '' ?>>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label">SO Date</label>
                        <input type="date" name="so_date" class="form-control <?= $fromSO ? 'bg-light' : '' ?>"
                            value="<?= esc($soDate ? date('Y-m-d', strtotime($soDate)) : '') ?>"
                            <?= $fromSO ? 'readonly' : '' ?>>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label">Selection Type <span class="text-danger">*</span></label>
                        <select name="selection_type" class="form-select" required>
                            <option value="">-- Select Selection Type --</option>
                            <option value="Personal Selection" <?= ($selectionType == 'Personal Selection') ? 'selected' : '' ?>>Personal Selection</option>
                            <option value="Company Selection" <?= ($selectionType == 'Company Selection') ? 'selected' : '' ?>>Company Selection</option>
                            <option value="Whatsapp Selection" <?= ($selectionType == 'Whatsapp Selection') ? 'selected' : '' ?>>Whatsapp Selection</option>
                            <option value="Online Selection" <?= ($selectionType == 'Online Selection') ? 'selected' : '' ?>>Online Selection</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- GST & ADDRESS DETAILS BLOCK (Before Transport & Delivery Details) -->
        <div id="invoiceFormGstAddressBlock" class="border-bottom border-secondary-subtle p-3 bg-white" style="<?= ($selectedCustId) ? '' : 'display: none;' ?>">
            <div class="card card-outline card-primary shadow-none border mb-0">
                <div class="card-header py-2 bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h6 class="card-title m-0 fw-bold"><i class="fas fa-address-card text-primary me-1"></i> GST &amp; Address Details</h6>
                    <div class="d-flex flex-wrap align-items-center gap-1 gap-sm-2">
                        <span id="formGaGstTypeBadge" class="badge bg-dark">Unregistered</span>
                        <span id="formGaTaxModeBadge" class="badge bg-success">Intra-State (CGST + SGST)</span>
                    </div>
                </div>
                <div class="card-body py-2 bg-light-subtle">
                    <div class="row g-2 small">
                        <div class="col-12 col-sm-6 col-lg-3">
                            <div class="border rounded px-2 py-1 bg-white h-100">
                                <div class="text-muted">GST Type / GSTIN</div>
                                <div id="formGaGstTypeText" class="fw-semibold">-</div>
                                <div id="formGaGstinText" class="fw-semibold text-primary">-</div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-3">
                            <div class="border rounded px-2 py-1 bg-white h-100">
                                <div class="text-muted">Place of Supply &amp; Contact</div>
                                <div id="formGaPlaceOfSupply" class="fw-semibold">-</div>
                                <div id="formGaContactText" class="text-muted" style="font-size: 0.78rem;">-</div>
                            </div>
                        </div>
                        <div class="col-12 col-md-6 col-lg-3">
                            <div class="border rounded px-2 py-1 bg-white h-100">
                                <div class="text-muted">Billing Address</div>
                                <div id="formGaBillingText" class="fw-semibold" style="white-space: pre-line;">-</div>
                            </div>
                        </div>
                        <div class="col-12 col-md-6 col-lg-3">
                            <div class="border rounded px-2 py-1 bg-white h-100">
                                <div class="text-muted">Shipping Address</div>
                                <div id="formGaShippingText" class="fw-semibold" style="white-space: pre-line;">-</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- DISPATCH & LOGISTICS BLOCK -->
        <?php
        $prefillTransport = trim((string) ($invoice['transport_name'] ?? ($quotation['transport_name'] ?? ($sales_order['transport_name'] ?? ''))));
        $prefillWaybillNo = trim((string) ($invoice['waybill_number'] ?? ($quotation['waybill_number'] ?? '')));
        $prefillWaybillDt = trim((string) ($invoice['waybill_date'] ?? ($quotation['waybill_date'] ?? '')));
        $prefillBales     = $invoice['bales_count'] ?? ($invoice['packages_count'] ?? (($quotation['bales_count'] ?? '') !== '' && ($quotation['bales_count'] ?? null) !== null ? $quotation['bales_count'] : '1'));
        $transportNamesList = array_column($transports ?? [], 'transport_name');
        ?>
        <div class="border-bottom border-secondary-subtle bg-light p-3">
            <div class="d-flex align-items-center mb-2">
                <h6 class="fw-bold mb-0 text-info"><i class="fas fa-truck me-1"></i> Transport &amp; Delivery Details</h6>
            </div>
            <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Transport Name <span class="text-danger">*</span></label>
                <select name="transport_name" id="transportSelect" class="form-select select2" required>
                    <option value="">-- Select Transport --</option>
                    <?php if ($prefillTransport !== '' && !in_array($prefillTransport, $transportNamesList, true)): ?>
                        <option value="<?= esc($prefillTransport) ?>" selected><?= esc($prefillTransport) ?></option>
                    <?php endif; ?>
                    <?php foreach ($transports as $transport): ?>
                        <option value="<?= esc($transport['transport_name']) ?>" <?= ($prefillTransport !== '' && $prefillTransport == $transport['transport_name']) ? 'selected' : '' ?>>
                            <?= esc($transport['transport_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Waybill / LR No.</label>
                <input type="text" name="waybill_number" class="form-control" value="<?= esc($prefillWaybillNo) ?>" placeholder="LR No.">
            </div>
            <div class="col-md-2">
                <label class="form-label">Waybill Date</label>
                <input type="date" name="waybill_date" class="form-control" value="<?= esc($prefillWaybillDt ? date('Y-m-d', strtotime($prefillWaybillDt)) : '') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">E-Waybill No.</label>
                <input type="text" name="ewaybill_number" class="form-control" value="<?= esc($invoice['ewaybill_number'] ?? '') ?>" placeholder="E-Waybill No.">
            </div>
            <div class="col-md-2">
                <label class="form-label">No. of Bales <span class="text-danger">*</span></label>
                <input type="number" required name="bales_count" class="form-control" min="1" step="1" value="<?= esc($prefillBales) ?>" placeholder="No. of Bales">
            </div>
            </div>
        </div>

        <!-- LINE ITEMS -->
        <div class="position-relative" id="lineItemsCardWrapper">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 text-white border-bottom border-secondary-subtle p-2 px-3" style="background: linear-gradient(135deg, #5b21b6 0%, #7c3aed 100%);">
                <div class="d-flex align-items-center gap-2">
                    <h6 class="mb-0 text-uppercase fw-bold"><i class="fas fa-list me-1"></i> Item Details</h6>
                    <span id="barcodeStatusMsg" class="badge bg-success-subtle text-success scan-feedback d-none" style="display: none;"></span>
                </div>
                <div class="d-flex flex-nowrap align-items-center gap-2 ms-auto" style="min-width: 0;">
                    <div class="input-group input-group-sm" style="width: 230px; max-width: 52vw;">
                        <span class="input-group-text bg-white"><i class="fas fa-barcode"></i></span>
                        <input type="text" id="barcodeScanner" class="form-control" placeholder="Scan Barcode & Press Enter..." autocomplete="off">
                    </div>
                    <button type="button" class="btn btn-sm btn-success text-nowrap flex-shrink-0" onclick="addLineItem()">
                        <i class="fas fa-plus"></i> Add Item
                    </button>
                </div>
            </div>
            
            <div class="table-responsive position-relative p-0 m-0 border-bottom border-secondary-subtle">
                <!-- Blur Overlay -->
                <div class="glass-overlay <?= ($selectedCustId) ? '' : 'active' ?>" id="lineItemsOverlay">
                    <div class="bg-white p-3 border border-secondary-subtle text-center shadow rounded-3">
                        <i class="fas fa-lock fs-3 text-muted mb-2"></i>
                        <h6 class="fw-bold text-uppercase">Customer Required</h6>
                        <p class="small text-muted mb-0">Please select a customer above to enable item entry.</p>
                    </div>
                </div>

                <table class="table table-bordered border-secondary-subtle table-sm mb-0 gst-table" id="itemsTable">
                    <thead>
                        <tr>
                            <th width="3%" class="text-center">#</th>
                            <th width="30%">Product & Description</th>
                            <th width="12%">HSN/SAC</th>
                            <th width="10%" class="text-end">Qty</th>
                            <th width="12%" class="text-end">Rate (₹)</th>
                            <th width="14%" class="text-end">GST %</th>
                            <th width="14%" class="text-end">Amount (₹)</th>
                            <th width="5%" class="text-center">Del</th>
                        </tr>
                    </thead>
                    <tbody id="itemsBody">
                        <?php if (!empty($activeInvoiceItems)): ?>
                            <?php foreach ($activeInvoiceItems as $index => $item): ?>
                                <tr class="item-row">
                                    <td class="text-center fw-bold index-column text-muted inv-col-num"><?= $index + 1 ?></td>
                                    <td class="inv-col-product" data-label="Product &amp; Description">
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
                                        <div class="d-flex gap-1 mt-1 design-wrap">
                                            <select name="items[<?= $index ?>][customer_order_id]" class="form-select form-select-sm design-order-select no-select2 d-none" data-selected="<?= esc($item['customer_order_id'] ?? '') ?>">
                                                <option value="">-- Select Order Design No --</option>
                                            </select>
                                            <input type="text" name="items[<?= $index ?>][design_no]" class="form-control form-control-sm design-no-input"
                                                placeholder="Design No..." value="<?= esc($item['design_no'] ?? '') ?>">
                                        </div>
                                    </td>
                                    <td data-label="HSN / SAC"><input type="text" name="items[<?= $index ?>][hsn_code]" class="form-control text-center hsn" value="<?= esc($item['hsn_code'] ?? '') ?>"></td>
                                    <td data-label="Qty"><input type="number" name="items[<?= $index ?>][quantity]" class="form-control text-end qty" value="<?= esc($item['quantity']) ?>" step="any" min="0.01" required oninput="calculateRow(this)" onchange="calculateRow(this)"></td>
                                    <td data-label="Rate (₹)"><input type="number" name="items[<?= $index ?>][rate]" class="form-control text-end rate" value="<?= esc($item['rate']) ?>" step="any" min="0" required oninput="calculateRow(this)" onchange="calculateRow(this)"></td>
                                    <td data-label="GST %">
                                        <select name="items[<?= $index ?>][tax_percentage]" class="form-select text-end gst" onchange="calculateRow(this)">
                                            <option value="0">0%</option>
                                            <?php foreach ($taxes as $tax): ?>
                                                <option value="<?= $tax['percentage'] ?>" <?= ($item['tax_percentage'] == $tax['percentage']) ? 'selected' : '' ?>>
                                                    GST <?= $tax['percentage'] + 0 ?>%
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php $tax_type = (!empty($item['igst_rate']) && $item['igst_rate'] > 0) ? 'IGST' : 'CGST_SGST'; ?>
                                        <input type="hidden" name="items[<?= $index ?>][tax_type]" class="tax_type" value="<?= $tax_type ?>">
                                    </td>
                                    <td class="inv-col-amount" data-label="Amount (₹)"><input type="text" class="form-control text-end fw-bold amount bg-light" readonly value="<?= number_format($item['amount'] ?? ($item['quantity'] * $item['rate']), 2, '.', '') ?>"></td>
                                    <td class="text-center text-nowrap inv-col-actions">
                                        <button type="button" class="btn btn-sm text-success p-0 me-2" onclick="addLineItem(false, this.closest('tr'))" title="Add Line Item Below"><i class="fas fa-plus-circle"></i></button>
                                        <button type="button" class="btn btn-sm text-danger p-0" onclick="removeRow(this)" title="Delete Row"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr class="item-row">
                                <td class="text-center fw-bold index-column text-muted inv-col-num">1</td>
                                <td class="inv-col-product" data-label="Product &amp; Description">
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
                                    <div class="d-flex gap-1 mt-1 design-wrap">
                                        <select name="items[0][customer_order_id]" class="form-select form-select-sm design-order-select no-select2 d-none">
                                            <option value="">-- Select Order Design No --</option>
                                        </select>
                                        <input type="text" name="items[0][design_no]" class="form-control form-control-sm design-no-input" placeholder="Design No...">
                                    </div>
                                </td>
                                <td data-label="HSN / SAC"><input type="text" name="items[0][hsn_code]" class="form-control text-center hsn"></td>
                                <td data-label="Qty"><input type="number" name="items[0][quantity]" class="form-control text-end qty" value="0" step="any" min="0" oninput="calculateRow(this)" onchange="calculateRow(this)"></td>
                                <td data-label="Rate (₹)"><input type="number" name="items[0][rate]" class="form-control text-end rate" value="0.00" step="any" min="0" oninput="calculateRow(this)" onchange="calculateRow(this)"></td>
                                <td data-label="GST %">
                                    <select name="items[0][tax_percentage]" class="form-select text-end gst" onchange="calculateRow(this)">
                                        <option value="0">0%</option>
                                        <?php foreach ($taxes as $tax): ?>
                                            <option value="<?= $tax['percentage'] ?>">
                                                GST <?= $tax['percentage'] + 0 ?>%
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="hidden" name="items[0][tax_type]" class="tax_type" value="CGST_SGST">
                                </td>
                                <td class="inv-col-amount" data-label="Amount (₹)"><input type="text" class="form-control text-end fw-bold amount bg-light" readonly value="0.00"></td>
                                <td class="text-center text-nowrap inv-col-actions">
                                    <button type="button" class="btn btn-sm text-success p-0 me-2" onclick="addLineItem(false, this.closest('tr'))" title="Add Line Item Below"><i class="fas fa-plus-circle"></i></button>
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
                <?php if (!empty($invoice)): ?>
                <div class="mb-3 p-3 rounded border border-warning-subtle bg-warning-subtle bg-opacity-25">
                    <label class="form-label text-warning-emphasis fw-bold mb-1">
                        <i class="fas fa-edit me-1"></i> Reason for Updating Sent Invoice (Zoho Books)
                    </label>
                    <input type="text" name="zoho_update_reason" class="form-control bg-white"
                        placeholder="e.g. Quantity adjusted, price updated, terms revised"
                        value="Updated invoice details from ERP">
                    <small class="text-muted d-block mt-1">
                        Zoho Books requires a mandatory reason when modifying an invoice that is already created or sent.
                    </small>
                </div>
                <?php endif; ?>

                <?php
                $invPrintCfg = \App\Libraries\PrintConfig::getForDocument('invoice');
                $defaultPrintNotes = $invPrintCfg['default_notes'] ?? '';
                $defaultPrintTerms = $invPrintCfg['default_terms'] ?? "1. Goods once sold cannot be taken back or exchanged.\n2. Please verify the items at the time of delivery.";
                ?>
                <div class="mb-3">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control bg-light" rows="3" placeholder="Leave blank to use default Print Settings notes, or enter custom notes..."><?= esc(isset($invoice['notes']) && trim((string) $invoice['notes']) !== '' ? $invoice['notes'] : $defaultPrintNotes) ?></textarea>
                    <small class="text-muted">Default notes are configured in Print Settings; edit here to override for this invoice.</small>
                </div>
                <div class="mt-auto">
                    <label class="form-label">Terms & Conditions</label>
                    <textarea name="terms" class="form-control bg-light" rows="3" placeholder="Terms..."><?= esc($invoice['terms'] ?? $defaultPrintTerms) ?></textarea>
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
                                        value="<?= esc($invoice['discount_amount'] ?? ($sales_order['discount_amount'] ?? ($quotation['discount_amount'] ?? 0))) ?>" min="0" oninput="calculateTotals()" onchange="calculateTotals()">
                                    <select name="discount_type" id="discount_type" class="form-select no-select2" style="max-width: 60px; flex: 0 0 60px;" onchange="calculateTotals()">
                                        <option value="Percentage" <?= ((($invoice['discount_type'] ?? ($sales_order['discount_type'] ?? ($quotation['discount_type'] ?? ''))) == 'Percentage') || empty($invoice['discount_type'])) ? 'selected' : '' ?>>%</option>
                                        <option value="Fixed" <?= (($invoice['discount_type'] ?? ($sales_order['discount_type'] ?? ($quotation['discount_type'] ?? ''))) == 'Fixed') ? 'selected' : '' ?>>₹</option>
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
                            value="<?= esc($invoice['shipping_charge'] ?? ($sales_order['shipping_charge'] ?? ($quotation['shipping_charge'] ?? 0))) ?>" min="0" step="any" oninput="calculateTotals()" onchange="calculateTotals()"></td>
                    </tr>
                    <tr>
                        <td class="gst-summary-label">
                            <input type="text" name="adjustment_label" class="form-control form-control-sm" placeholder="Custom Adjustment Label"
                                value="<?= esc(old('adjustment_label', $invoice['adjustment_label'] ?? ($sales_order['adjustment_label'] ?? ($quotation['adjustment_label'] ?? 'Adjustment')))) ?>">
                        </td>
                        <td><input type="number" step="any" name="adjustment_amount" id="adjustment_amount" class="form-control text-end"
                            value="<?= esc(old('adjustment_amount', $invoice['adjustment_amount'] ?? ($sales_order['adjustment_amount'] ?? ($quotation['adjustment_amount'] ?? 0)))) ?>" oninput="calculateTotals()" onchange="calculateTotals()"></td>
                    </tr>
                    <tr>
                        <td class="gst-summary-label">Round Off</td>
                        <td><input type="number" step="any" name="roundoff_amount" id="roundoff_amount" class="form-control text-end no-spinner"
                            data-auto="<?= !empty($invoice) ? 'false' : 'true' ?>"
                            value="<?= esc(number_format((float)($invoice['roundoff_amount'] ?? ($sales_order['roundoff_amount'] ?? ($quotation['roundoff_amount'] ?? 0))), 2, '.', '')) ?>"
                            oninput="onManualRoundoff()" onchange="onManualRoundoff()"></td>
                    </tr>
                    <tr class="grand-total-row border-top border-secondary-subtle">
                        <td class="py-3">Grand Total (₹)</td>
                        <td class="py-3"><input type="text" id="totalAmount" name="total_amount" class="form-control text-end fw-bold bg-transparent border-0 fs-5" readonly value="0.00"></td>
                    </tr>
                </table>
                <div class="p-3 d-flex flex-wrap justify-content-end gap-2 bg-light border-top border-secondary-subtle">
                    <a href="<?= site_url('invoices') ?>" class="btn btn-secondary">Cancel</a>
                    <button type="submit" id="submitBtn" class="btn btn-dark fw-bold"><i class="fas fa-save me-1"></i> Save Invoice</button>
                </div>
            </div>
        </div>
    </div>
</div>
</form>
</div>

<?php
$formStatesList = $states ?? [];
if (empty($formStatesList)) {
    $db = \Config\Database::connect();
    if ($db->tableExists('states')) {
        $formStatesList = $db->table('states')
            ->select('id, name, gst_state_code')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
    }
}
?>
<!-- Quick Update Customer GST & Address Modal (at time of invoicing) -->
<div class="modal fade" id="invoiceFormGstAddressModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-fullscreen-sm-down modal-dialog-scrollable">
        <div class="modal-content">
            <form id="invoiceFormGstAddressForm" class="d-flex flex-column h-100" style="min-height: 0; max-height: 100%; overflow: hidden;">
                <div class="modal-header py-2">
                    <h6 class="modal-title fw-bold mb-0">
                        <i class="fas fa-address-card text-primary me-2"></i>Update GST &amp; Address Details
                        <span id="formGaModalCustName" class="text-muted fw-normal"></span>
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-2 p-sm-3">
                    <div id="formGaModalAlert" class="alert alert-danger py-2 small d-none"></div>
                    <div class="card border shadow-none mb-2">
                        <div class="card-header py-2 bg-light">
                            <span class="fw-bold small text-uppercase"><i class="fas fa-file-invoice text-primary me-1"></i> GST &amp; Contact Details</span>
                        </div>
                        <div class="card-body p-2 p-sm-3">
                            <div class="row g-2">
                                <div class="col-12 col-sm-6 col-lg-3">
                                    <label class="form-label small fw-semibold mb-1">GST Type <span class="text-danger">*</span></label>
                                    <select name="gst_type" id="formGa_gst_type" class="form-select form-select-sm no-select2" required>
                                        <option value="Regular">Regular</option>
                                        <option value="Composition">Composition</option>
                                        <option value="Unregistered">Unregistered</option>
                                        <option value="Consumer">Consumer</option>
                                    </select>
                                </div>
                                <div class="col-12 col-sm-6 col-lg-3">
                                    <label class="form-label small fw-semibold mb-1">GSTIN</label>
                                    <input type="text" name="gstin" id="formGa_gstin" class="form-control form-control-sm text-uppercase" maxlength="15" placeholder="15-digit GSTIN" oninput="this.value=this.value.toUpperCase();">
                                </div>
                                <div class="col-12 col-sm-6 col-lg-3">
                                    <label class="form-label small fw-semibold mb-1">Phone</label>
                                    <input type="text" name="phone" id="formGa_phone" class="form-control form-control-sm" maxlength="20" placeholder="Phone number">
                                </div>
                                <div class="col-12 col-sm-6 col-lg-3">
                                    <label class="form-label small fw-semibold mb-1">WhatsApp</label>
                                    <input type="text" name="whatsapp_number" id="formGa_whatsapp" class="form-control form-control-sm" maxlength="20" placeholder="WhatsApp number">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border shadow-none mb-2">
                        <div class="card-header py-2 bg-light">
                            <span class="fw-bold small text-uppercase"><i class="fas fa-map-marker-alt text-primary me-1"></i> Billing Address</span>
                        </div>
                        <div class="card-body p-2 p-sm-3">
                            <div class="row g-2">
                                <div class="col-12 col-md-6">
                                    <label class="form-label small fw-semibold mb-1">Address Line 1 <span class="text-danger">*</span></label>
                                    <input type="text" name="billing_address_line1" id="formGa_bill_l1" class="form-control form-control-sm" required maxlength="255" placeholder="Door No, Street, Area">
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label small fw-semibold mb-1">Address Line 2</label>
                                    <input type="text" name="billing_address_line2" id="formGa_bill_l2" class="form-control form-control-sm" maxlength="255" placeholder="Landmark / Locality">
                                </div>
                                <div class="col-12 col-sm-4">
                                    <label class="form-label small fw-semibold mb-1">City <span class="text-danger">*</span></label>
                                    <input type="text" name="billing_city" id="formGa_bill_city" class="form-control form-control-sm" required maxlength="100" placeholder="City">
                                </div>
                                <div class="col-12 col-sm-5">
                                    <label class="form-label small fw-semibold mb-1">State <span class="text-danger">*</span></label>
                                    <select name="billing_state_id" id="formGa_bill_state" class="form-select form-select-sm no-select2" required>
                                        <option value="">-- Select State --</option>
                                        <?php foreach ($formStatesList as $st): ?>
                                            <option value="<?= (int) $st['id'] ?>">
                                                <?= esc($st['name']) ?><?= !empty($st['gst_state_code']) ? ' (' . esc($st['gst_state_code']) . ')' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-sm-3">
                                    <label class="form-label small fw-semibold mb-1">Pincode <span class="text-danger">*</span></label>
                                    <input type="text" name="billing_pincode" id="formGa_bill_pin" class="form-control form-control-sm" required maxlength="10" placeholder="Pincode">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border shadow-none mb-0">
                        <div class="card-header py-2 bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <span class="fw-bold small text-uppercase"><i class="fas fa-shipping-fast text-primary me-1"></i> Shipping Address</span>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" type="checkbox" name="same_as_billing" value="1" id="formGa_same_billing" checked>
                                <label class="form-check-label small fw-semibold" for="formGa_same_billing">Same as Billing Address</label>
                            </div>
                        </div>
                        <div class="card-body p-2 p-sm-3 d-none" id="formGa_ship_wrap">
                            <div class="row g-2">
                                <div class="col-12 col-md-6">
                                    <label class="form-label small fw-semibold mb-1">Address Line 1</label>
                                    <input type="text" name="shipping_address_line1" id="formGa_ship_l1" class="form-control form-control-sm" maxlength="255" placeholder="Door No, Street, Area">
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label small fw-semibold mb-1">Address Line 2</label>
                                    <input type="text" name="shipping_address_line2" id="formGa_ship_l2" class="form-control form-control-sm" maxlength="255" placeholder="Landmark / Locality">
                                </div>
                                <div class="col-12 col-sm-4">
                                    <label class="form-label small fw-semibold mb-1">City</label>
                                    <input type="text" name="shipping_city" id="formGa_ship_city" class="form-control form-control-sm" maxlength="100" placeholder="City">
                                </div>
                                <div class="col-12 col-sm-5">
                                    <label class="form-label small fw-semibold mb-1">State</label>
                                    <select name="shipping_state_id" id="formGa_ship_state" class="form-select form-select-sm no-select2">
                                        <option value="">-- Select State --</option>
                                        <?php foreach ($formStatesList as $st): ?>
                                            <option value="<?= (int) $st['id'] ?>">
                                                <?= esc($st['name']) ?><?= !empty($st['gst_state_code']) ? ' (' . esc($st['gst_state_code']) . ')' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-sm-3">
                                    <label class="form-label small fw-semibold mb-1">Pincode</label>
                                    <input type="text" name="shipping_pincode" id="formGa_ship_pin" class="form-control form-control-sm" maxlength="10" placeholder="Pincode">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" id="formGaSaveBtn" class="btn btn-sm btn-primary">
                        <i class="fas fa-save me-1"></i> Save GST &amp; Address Details
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    let rowIndex = <?= (!empty($activeInvoiceItems)) ? count($activeInvoiceItems) : 1 ?>;
    let isInterState = <?= (isset($invoice) && !empty($invoice['is_inter_state'])) ? 'true' : (!empty($sales_order['is_inter_state']) || !empty($quotation['is_inter_state']) ? 'true' : 'false') ?>;
    let currentCreditDays = 0;
    let isInitialLoad = <?= (!empty($invoice) || !empty($selectedCustId)) ? 'true' : 'false' ?>;

    // Global caches for clean HTML templates
    let _productOptionsHtml = '';
    let _taxOptionsHtml = '';
    let _customerOrders = [];

    function escHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
    }

    function buildDesignOrderOptionsHtml(selectedId = '') {
        let html = '<option value="">-- Select Order Design No --</option>';
        _customerOrders.forEach(o => {
            const sel = (selectedId && String(selectedId) === String(o.customer_order_id)) ? 'selected' : '';
            const label = escHtml(o.label || (`#${o.design_no} - ${o.product_name}`)) + ` (₹${parseFloat(o.rate || 0).toFixed(2)})`;
            html += `<option value="${o.customer_order_id}" data-design="${escHtml(o.design_no)}" data-product-id="${o.product_id || ''}" data-rate="${o.rate || 0}" ${sel}>${label}</option>`;
        });
        return html;
    }

    function syncDesignOrderSelects() {
        document.querySelectorAll('.design-order-select').forEach(sel => {
            const currentVal = sel.value || sel.getAttribute('data-selected') || '';
            sel.innerHTML = buildDesignOrderOptionsHtml(currentVal);
            sel.removeAttribute('data-selected');
            if (_customerOrders.length > 0) {
                sel.classList.remove('d-none');
            } else {
                sel.classList.add('d-none');
                sel.value = '';
            }
        });
    }

    function loadCustomerOrders(customerId) {
        if (!customerId) {
            _customerOrders = [];
            syncDesignOrderSelects();
            return;
        }
        $.get('<?= site_url('customer_orders/by-customer') ?>/' + customerId, function(res) {
            _customerOrders = (res && res.success && Array.isArray(res.orders)) ? res.orders : [];
            syncDesignOrderSelects();
        }).fail(function() {
            _customerOrders = [];
            syncDesignOrderSelects();
        });
    }

    function calculateDueDate(force = false) {
        // If editing an existing invoice and not forced by user changing invoice date, preserve saved due date
        if (isInitialLoad && !force) return;

        const invoiceDateVal = document.getElementById('invoiceDate').value;
        if (!invoiceDateVal) return;

        // Parse YYYY-MM-DD safely in local time to avoid UTC day-offset issues
        const parts = invoiceDateVal.split('-').map(Number);
        if (parts.length !== 3) return;

        const date = new Date(parts[0], parts[1] - 1, parts[2]);
        date.setDate(date.getDate() + (parseInt(currentCreditDays) || 0));

        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');

        document.getElementById('dueDate').value = `${year}-${month}-${day}`;
    }

    function addLineItem(silent = false, afterRow = null) {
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
            <td class="text-center fw-bold index-column text-muted inv-col-num">${document.querySelectorAll('.item-row').length + 1}</td>
            <td class="inv-col-product" data-label="Product &amp; Description">
                <select name="items[${rowIndex}][product_id]" class="form-select product-select select2">
                    ${productOptions}
                </select>
                <div class="d-flex gap-1 mt-1 design-wrap">
                    <select name="items[${rowIndex}][customer_order_id]" class="form-select form-select-sm design-order-select no-select2 ${_customerOrders.length ? '' : 'd-none'}">
                        ${buildDesignOrderOptionsHtml()}
                    </select>
                    <input type="text" name="items[${rowIndex}][design_no]" class="form-control form-control-sm design-no-input" placeholder="Design No...">
                </div>
            </td>
            <td data-label="HSN / SAC"><input type="text" name="items[${rowIndex}][hsn_code]" class="form-control text-center hsn"></td>
            <td data-label="Qty"><input type="number" name="items[${rowIndex}][quantity]" class="form-control text-end qty" value="0" step="any" min="0" oninput="calculateRow(this)" onchange="calculateRow(this)"></td>
            <td data-label="Rate (₹)"><input type="number" name="items[${rowIndex}][rate]" class="form-control text-end rate" value="0.00" step="any" min="0" oninput="calculateRow(this)" onchange="calculateRow(this)"></td>
            <td data-label="GST %">
                <select name="items[${rowIndex}][tax_percentage]" class="form-select text-end gst" onchange="calculateRow(this)">
                    ${taxOptions}
                </select>
                <input type="hidden" name="items[${rowIndex}][tax_type]" class="tax_type" value="${isInterState ? 'IGST' : 'CGST_SGST'}">
            </td>
            <td class="inv-col-amount" data-label="Amount (₹)"><input type="text" class="form-control text-end fw-bold amount bg-light" readonly value="0.00"></td>
            <td class="text-center text-nowrap inv-col-actions">
                <button type="button" class="btn btn-sm text-success p-0 me-2" onclick="addLineItem(false, this.closest('tr'))" title="Add Line Item Below"><i class="fas fa-plus-circle"></i></button>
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

        // Update labels for the new GST select based on current state
        updateRowTaxOptions(row.querySelector('.gst'), isInterState);

        rowIndex++;
        updateIndices();
    }

    function updateProductDetails(select) {
        const $select = $(select);
        const $option = $select.find(':selected');

        if (!$option.val()) {
            return;
        }

        const row = $select.closest('tr')[0];
        if (!row) return;

        const hsn = $option.attr('data-hsn') || '';
        const rate = parseFloat($option.attr('data-rate')) || 0;
        const gstAttr = $option.attr('data-gst');
        const prodName = $option.text().trim();

        row.querySelector('.hsn').value = hsn;
        row.querySelector('.rate').value = rate.toFixed(2);

        // Auto-fill description if currently empty or matching previous product
        const descInput = row.querySelector('.desc-input');
        if (descInput) {
            descInput.value = prodName;
        }

        // Match GST percentage based on product's configured tax percentage
        const gstSelect = row.querySelector('.gst');
        if (gstSelect) {
            let matched = false;
            // Determine desired tax percentage: from product data-gst or fallback default (5%)
            let targetGst = 5.0;
            if (gstAttr !== undefined && gstAttr !== null && gstAttr !== '') {
                targetGst = parseFloat(gstAttr);
            }

            for (let i = 0; i < gstSelect.options.length; i++) {
                if (parseFloat(gstSelect.options[i].value) === targetGst) {
                    gstSelect.selectedIndex = i;
                    matched = true;
                    break;
                }
            }

            if (!matched && gstSelect.options.length > 0) {
                // If 5% or product GST is not in options, fallback to first non-zero option or 0
                if (gstSelect.options.length > 1) {
                    gstSelect.selectedIndex = 1;
                } else {
                    gstSelect.value = "0";
                }
            }
            $(gstSelect).trigger('change.select2');
        }

        // Ensure tax_type is properly set based on customer inter-state status
        const taxTypeInput = row.querySelector('.tax_type');
        if (taxTypeInput) {
            taxTypeInput.value = isInterState ? 'IGST' : 'CGST_SGST';
        }

        calculateRow(select);

        // Automatically append a new blank row at the bottom if this is the last row
        const $allRows = $('#itemsBody tr.item-row');
        const isLastRow = $select.closest('tr').is($allRows.last());
        if (isLastRow) {
            addLineItem(true);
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

    function enforceTaxType(interState) {
        document.querySelectorAll('.item-row').forEach((row, index) => {
            const taxTypeInput = row.querySelector('.tax_type');
            if (taxTypeInput) {
                taxTypeInput.value = interState ? 'IGST' : 'CGST_SGST';
            }
        });
    }

    function fetchCustomerDetails(customerId, isInitial = false) {
        const taxModeIndicator = $('#taxModeIndicator');
        const taxModeText = $('#taxModeText');

        if (!customerId) {
            isInterState = false;
            window._currentInvoiceCustomerData = null;
            $('#isInterStateField').val(0);
            taxModeIndicator.hide();
            $('#customerAddressSection').slideUp();
            $('#invoiceFormGstAddressBlock').slideUp();
            $('#lineItemsOverlay').addClass('active');
            $('#billingAddressDisplay').text('');
            $('#shippingAddressDisplay').text('');
            calculateTotals();
            return;
        }

        // Show address section & unlock line items
        $('#customerAddressSection').slideDown();
        $('#invoiceFormGstAddressBlock').slideDown();
        $('#lineItemsOverlay').removeClass('active');

        fetch('<?= site_url('customers/details') ?>/' + customerId)
            .then(response => {
                if (!response.ok) throw new Error('Network response was not ok');
                return response.json();
            })
            .then(data => {
                window._currentInvoiceCustomerData = data;
                isInterState = !!data.is_inter_state;
                $('#isInterStateField').val(isInterState ? 1 : 0);
                currentCreditDays = data.credit_period_days || 0;

                // Update addresses
                $('#billingAddressDisplay').text(data.billing_address || 'N/A');
                $('#shippingAddressDisplay').text(data.shipping_address || 'N/A');

                // Update contact info
                $('#customerPhone').text(data.phone || 'N/A');
                $('#customerWhatsapp').text(data.whatsapp_number || 'N/A');
                $('#customerGstType').text(data.gst_type || 'Unregistered');
                $('#customerGstin').text(data.gstin || 'N/A');

                // Update GST & Address Details card (before Transport & Delivery Details)
                const gstTypeVal = data.gst_type || 'Unregistered';
                const gstinRaw   = (data.gstin_raw || '').trim();
                $('#formGaGstTypeBadge').text(gstTypeVal);
                $('#formGaGstTypeText').text(gstTypeVal);
                if (gstinRaw !== '') {
                    $('#formGaGstinBadge').text('GSTIN: ' + gstinRaw).removeClass('d-none');
                    $('#formGaGstinText').text(gstinRaw).removeClass('text-muted').addClass('text-primary');
                } else {
                    $('#formGaGstinBadge').addClass('d-none').text('');
                    $('#formGaGstinText').text('No GSTIN').removeClass('text-primary').addClass('text-muted');
                }
                $('#formGaPlaceOfSupply').text(data.billing_state || '-');
                const contactParts = [];
                if (data.phone) contactParts.push('Ph: ' + data.phone);
                if (data.whatsapp_number) contactParts.push('WA: ' + data.whatsapp_number);
                $('#formGaContactText').text(contactParts.length ? contactParts.join(' · ') : '-');
                $('#formGaBillingText').text((data.billing_address && data.billing_address !== 'N/A') ? data.billing_address : 'Not set');
                $('#formGaShippingText').text((data.shipping_address && data.shipping_address !== 'N/A') ? data.shipping_address : ((data.billing_address && data.billing_address !== 'N/A') ? data.billing_address : 'Not set'));
                if (isInterState) {
                    $('#formGaTaxModeBadge').removeClass('bg-success').addClass('bg-info text-dark').text('Inter-State (IGST)');
                } else {
                    $('#formGaTaxModeBadge').removeClass('bg-info text-dark').addClass('bg-success').text('Intra-State (CGST + SGST)');
                }

                // Update tax indicator badge
                taxModeIndicator.show();
                if (isInterState) {
                    taxModeIndicator.removeClass('bg-secondary bg-success').addClass('bg-info');
                    taxModeText.text('Inter-State (IGST)');
                } else {
                    taxModeIndicator.removeClass('bg-secondary bg-info').addClass('bg-success');
                    taxModeText.text('Intra-State (CGST + SGST)');
                }

                updateAllTaxOptions(isInterState);
                enforceTaxType(isInterState);

                // Auto-refresh GST selection on existing rows if product is selected
                document.querySelectorAll('.item-row').forEach(row => {
                    const prodSelect = row.querySelector('.product-select');
                    if (prodSelect && prodSelect.value) {
                        const opt = prodSelect.options[prodSelect.selectedIndex];
                        const gstAttr = opt ? opt.getAttribute('data-gst') : null;
                        const gstSelect = row.querySelector('.gst');
                        if (gstSelect) {
                            let targetGst = 5.0;
                            if (gstAttr !== undefined && gstAttr !== null && gstAttr !== '') {
                                targetGst = parseFloat(gstAttr);
                            }
                            for (let i = 0; i < gstSelect.options.length; i++) {
                                if (parseFloat(gstSelect.options[i].value) === targetGst) {
                                    gstSelect.selectedIndex = i;
                                    break;
                                }
                            }
                        }
                    }
                });

                // Auto select agent if customer has agent assigned and not already set
                if (data.agent_id && !$('#agentSelect').val()) {
                    $('#agentSelect').val(data.agent_id).trigger('change');
                    if (data.agent_commission) {
                        $('#agentCommissionPercent').val(data.agent_commission);
                    }
                }

                if (!isInitial) {
                    calculateDueDate(false);
                }

                calculateTotals();
                isInitialLoad = false;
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
        // 1. Check if product already exists in item rows
        let existingRow = null;
        document.querySelectorAll('.item-row').forEach(row => {
            const select = row.querySelector('.product-select');
            if (select && select.value == product.id) {
                existingRow = row;
            }
        });

        if (existingRow) {
            // Increment existing quantity
            const qtyInput = existingRow.querySelector('.qty');
            qtyInput.value = (parseFloat(qtyInput.value) || 0) + 1;
            calculateRow(qtyInput);
            showBarcodeFeedback(`Qty +1: ${product.product_name}`);
        } else {
            // Check if first row is untouched/empty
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
        // 1. Capture clean HTML templates before Select2 init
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

        // 2. Initialize all Select2 elements
        initSelect2();

        // 3. Agent selection commission fill
        $('#agentSelect').on('change', function () {
            const selectedOption = $(this).find(':selected');
            const commission = selectedOption.data('commission');
            if (commission !== undefined && commission !== null && commission !== '') {
                $('#agentCommissionPercent').val(commission);
            } else if (!$(this).val()) {
                $('#agentCommissionPercent').val(0);
            }
        });

        // 4. Delegated handler for product selection
        $(document).on('change select2:select', '.product-select', function () {
            updateProductDetails(this);
        });

        // Customer Order Design No selection handler
        $('#itemsBody').on('change', '.design-order-select', function () {
            const opt = $(this).find('option:selected');
            const row = $(this).closest('.item-row');
            if (opt.val()) {
                row.find('.design-no-input').val(opt.data('design') || '');
                const prodId = opt.data('product-id');
                if (prodId) {
                    const $prodSelect = row.find('.product-select');
                    if ($prodSelect.val() != prodId) {
                        $prodSelect.val(prodId).trigger('change');
                    }
                }
                const orderRate = parseFloat(opt.data('rate'));
                if (!isNaN(orderRate) && orderRate > 0) {
                    row.find('.rate').val(orderRate.toFixed(2));
                    calculateRow(row.find('.rate')[0]);
                }
            }
        });

        // 5. Unified customer change handler
        $('#customerSelect').on('change select2:select', function () {
            const customerId = $(this).val();
            fetchCustomerDetails(customerId, false);
            loadCustomerOrders(customerId);
        });

        // 6. Initial customer load if editing existing invoice
        const initialCustomerId = $('#customerSelect').val();
        if (initialCustomerId) {
            fetchCustomerDetails(initialCustomerId, true);
            loadCustomerOrders(initialCustomerId);
        } else {
            calculateTotals();
        }

        // 7. Single clean Barcode Scanning Logic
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

        // 8. Form submit handler with validation and double-submit protection
        $('#invoiceForm').on('submit', function (e) {
            if (!this.checkValidity()) {
                return true;
            }

            // Check if there is at least one valid item with quantity > 0
            let hasValidItem = false;
            $('.item-row').each(function () {
                const prod = $(this).find('.product-select').val();
                const desc = $(this).find('.desc-input').val();
                const qty = parseFloat($(this).find('.qty').val()) || 0;
                if ((prod || (desc && desc.trim())) && qty > 0) {
                    hasValidItem = true;
                }
            });

            if (!hasValidItem) {
                e.preventDefault();
                alert('Please select at least one product with a quantity greater than zero.');
                return false;
            }

            // Remove zero-qty trailing/empty rows cleanly before storing
            $('.item-row').each(function () {
                const qty = parseFloat($(this).find('.qty').val()) || 0;
                if (qty <= 0 && $('.item-row').length > 1) {
                    $(this).remove();
                }
            });

            const $btn = $('#submitBtn');
            $btn.prop('disabled', true);
            $btn.html('<i class="fas fa-spinner fa-spin me-1"></i> Saving...');
            return true;
        });

        // 9. Quick Update Customer GST & Address modal handlers
        $('#formGa_same_billing').on('change', function () {
            if (this.checked) {
                $('#formGa_ship_wrap').addClass('d-none');
            } else {
                $('#formGa_ship_wrap').removeClass('d-none');
                if (!$('#formGa_ship_l1').val()) $('#formGa_ship_l1').val($('#formGa_bill_l1').val());
                if (!$('#formGa_ship_l2').val()) $('#formGa_ship_l2').val($('#formGa_bill_l2').val());
                if (!$('#formGa_ship_city').val()) $('#formGa_ship_city').val($('#formGa_bill_city').val());
                if (!$('#formGa_ship_state').val()) $('#formGa_ship_state').val($('#formGa_bill_state').val());
                if (!$('#formGa_ship_pin').val()) $('#formGa_ship_pin').val($('#formGa_bill_pin').val());
            }
        });

        $('#invoiceFormGstAddressForm').on('submit', function (e) {
            e.preventDefault();
            const customerId = $('#customerSelect').val();
            if (!customerId) return;

            const $alert = $('#formGaModalAlert');
            const $saveBtn = $('#formGaSaveBtn');
            $alert.addClass('d-none').text('');
            $saveBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Saving...');

            const formData = new FormData(this);
            const csrfName = '<?= csrf_token() ?>';
            const csrfCookieName = '<?= config('Security')->cookieName ?? 'csrf_cookie_name' ?>';
            let csrfVal = '';
            const cookieMatch = document.cookie.match(new RegExp('(?:^|;\\s*)' + csrfCookieName.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '=([^;]+)'));
            if (cookieMatch) {
                csrfVal = decodeURIComponent(cookieMatch[1]);
            } else {
                const inp = document.querySelector('input[name="' + csrfName + '"]');
                if (inp) csrfVal = inp.value;
            }
            if (csrfVal) {
                formData.set(csrfName, csrfVal);
            }

            fetch('<?= site_url('invoices/quick-update-customer-gst-address') ?>/' + customerId, {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            })
            .then(r => r.json().then(body => ({ ok: r.ok, body })))
            .then(({ ok, body }) => {
                if (body && body.csrf_hash) {
                    document.querySelectorAll('input[name="' + csrfName + '"]').forEach(el => { el.value = body.csrf_hash; });
                }
                if (!ok || body.status !== 'success') {
                    $alert.text((body && body.message) ? body.message : 'Failed to update GST & Address details.').removeClass('d-none');
                    return;
                }
                const modalEl = document.getElementById('invoiceFormGstAddressModal');
                const modalInst = bootstrap.Modal.getInstance(modalEl);
                if (modalInst) modalInst.hide();
                fetchCustomerDetails(customerId, false);
            })
            .catch(() => {
                $alert.text('Network error saving GST & Address details.').removeClass('d-none');
            })
            .finally(() => {
                $saveBtn.prop('disabled', false).html('<i class="fas fa-save me-1"></i> Save GST &amp; Address Details');
            });
        });
    });

    function openFormGstAddressModal() {
        const customerId = $('#customerSelect').val();
        if (!customerId) {
            alert('Please select a customer first.');
            return;
        }
        const d = window._currentInvoiceCustomerData || {};
        const custLabel = $('#customerSelect option:selected').text().trim();
        $('#formGaModalCustName').text(custLabel ? '(' + custLabel + ')' : '');
        $('#formGaModalAlert').addClass('d-none').text('');

        $('#formGa_gst_type').val(d.gst_type || 'Unregistered');
        $('#formGa_gstin').val(d.gstin_raw || '');
        $('#formGa_phone').val(d.phone || '');
        $('#formGa_whatsapp').val(d.whatsapp_number || '');

        $('#formGa_bill_l1').val(d.billing_address_line1 || '');
        $('#formGa_bill_l2').val(d.billing_address_line2 || '');
        $('#formGa_bill_city').val(d.billing_city || '');
        $('#formGa_bill_state').val(d.billing_state_id || '');
        $('#formGa_bill_pin').val(d.billing_pincode || '');

        const hasShip = Boolean(d.shipping_address_line1 || d.shipping_city || d.shipping_pincode);
        const same = !hasShip || (
            (d.shipping_address_line1 || '') === (d.billing_address_line1 || '') &&
            (d.shipping_address_line2 || '') === (d.billing_address_line2 || '') &&
            (d.shipping_city || '') === (d.billing_city || '') &&
            String(d.shipping_state_id || '') === String(d.billing_state_id || '') &&
            (d.shipping_pincode || '') === (d.billing_pincode || '')
        );

        $('#formGa_ship_l1').val(d.shipping_address_line1 || d.billing_address_line1 || '');
        $('#formGa_ship_l2').val(d.shipping_address_line2 || d.billing_address_line2 || '');
        $('#formGa_ship_city').val(d.shipping_city || d.billing_city || '');
        $('#formGa_ship_state').val(d.shipping_state_id || d.billing_state_id || '');
        $('#formGa_ship_pin').val(d.shipping_pincode || d.billing_pincode || '');

        $('#formGa_same_billing').prop('checked', same);
        $('#formGa_ship_wrap').toggleClass('d-none', same);

        const modalEl = document.getElementById('invoiceFormGstAddressModal');
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
</script>
<?= $this->endSection() ?>