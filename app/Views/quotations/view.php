<?= $this->extend('layouts/master') ?>

<?= $this->section('content') ?>
<?php
$soTargetId = !empty($quotation['converted_to_so_id']) ? $quotation['converted_to_so_id'] : (!empty($quotation['linked_so_id']) ? $quotation['linked_so_id'] : null);
$invTargetId = !empty($quotation['converted_to_invoice_id']) ? $quotation['converted_to_invoice_id'] : (!empty($quotation['linked_invoice_id']) ? $quotation['linked_invoice_id'] : null);
$isConvertedToSO = !empty($soTargetId);
$isConvertedToInv = !empty($invTargetId);
$isConverted = $isConvertedToSO || $isConvertedToInv || in_array($quotation['status'], ['Accepted', 'Invoiced'], true);

$statusColors = [
    'Draft'                => 'secondary',
    'Sent'                 => 'info',
    'Samples Sent to Customer'     => 'primary',
    'Waiting for Approval' => 'warning',
    'Accepted'             => 'success',
    'Declined'             => 'danger',
    'Order Cancelled'      => 'danger',
    'Invoiced'             => 'primary',
    'Expired'              => 'dark',
];
$statusColor = $statusColors[$quotation['status']] ?? 'secondary';

$subtotal = (float) ($quotation['subtotal'] ?? 0);
$discAmt = (float) ($quotation['discount_amount'] ?? 0);
$discType = $quotation['discount_type'] ?? 'Fixed';
$totalDiscount = ($discType === 'Percentage') ? ($subtotal * $discAmt / 100) : $discAmt;
$taxableTotal = max(0, $subtotal - $totalDiscount);
$isInterState = !empty($quotation['is_inter_state']);

$totalQty = 0.0;
$taxSlabs = [];
foreach (($quotation['items'] ?? []) as $it) {
    $q = (float) ($it['quantity'] ?? 0);
    $r = (float) ($it['rate'] ?? 0);
    $totalQty += $q;
    $taxRate = (float) ($it['tax_percentage'] ?? 0);
    $lineAmt = $q * $r;
    $lineDisc = ($subtotal > 0) ? ($lineAmt / $subtotal * $totalDiscount) : 0;
    $taxable = max(0, $lineAmt - $lineDisc);
    if (!isset($taxSlabs["$taxRate"])) {
        $taxSlabs["$taxRate"] = ['rate' => $taxRate, 'taxable' => 0.0, 'tax' => 0.0];
    }
    $taxSlabs["$taxRate"]['taxable'] += $taxable;
    $taxSlabs["$taxRate"]['tax'] += ($taxable * $taxRate / 100);
}
ksort($taxSlabs, SORT_NUMERIC);
?>

<div class="container-fluid">
    <div class="row mb-2 align-items-center">
        <div class="col-12 col-sm-6">
            <h1 class="m-0 text-dark fs-4 fs-sm-3"><?= esc($title) ?></h1>
        </div>
        <div class="col-sm-6 d-none d-sm-block">
            <ol class="breadcrumb float-sm-end mb-0">
                <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= base_url('quotations') ?>">Quotations</a></li>
                <li class="breadcrumb-item active">View</li>
            </ol>
        </div>
    </div>

    <!-- Mobile Quick Summary Banner -->
    <div class="erp-mobile-list mb-3">
        <div class="erp-mobile-card mb-0" style="cursor: default;">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div style="min-width: 0; flex: 1 1 auto;">
                    <div class="fw-bold text-primary"><?= esc($quotation['quotation_number']) ?></div>
                    <div class="fw-semibold text-dark mt-1" style="white-space: normal; word-break: break-word;">
                        <?php if (!empty($quotation['customer_id'])): ?>
                            <a href="<?= site_url('customers/view/' . $quotation['customer_id']) ?>" class="text-decoration-none text-dark">
                                <?= esc($quotation['customer_name']) ?> <i class="fas fa-external-link-alt small text-primary ms-1"></i>
                            </a>
                        <?php else: ?>
                            <?= esc($quotation['customer_name']) ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="text-end" style="flex: 0 0 auto;">
                    <span class="badge text-bg-<?= $statusColor ?>"><?= esc($quotation['status']) ?></span>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-center gap-2 mt-2 pt-2 border-top">
                <div>
                    <div class="text-muted small">Date: <?= date('d/m/Y', strtotime($quotation['quotation_date'])) ?></div>
                    <div class="text-muted small">Valid Until: <?= !empty($quotation['expiry_date']) ? date('d/m/Y', strtotime($quotation['expiry_date'])) : '-' ?></div>
                </div>
                <div class="text-end">
                    <div class="small text-muted">Grand Total</div>
                    <div class="fw-bold text-primary">₹<?= format_inr((float) $quotation['total_amount']) ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quotation Header & Overview Card -->
    <div class="card card-outline card-primary">
        <div class="card-header text-white d-flex flex-wrap justify-content-between align-items-center gap-2" style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%) !important;">
            <h3 class="card-title text-white fw-bold mb-0"><i class="fas fa-file-invoice me-2"></i>Quotation Information</h3>
            <div class="card-tools d-flex flex-wrap gap-2 align-items-center ms-auto">
                <?php if (empty($is_single)): ?>
                    <a href="<?= site_url('quotations/view/' . $quotation['id']) ?>?mode=single" class="btn btn-sm btn-light border fw-semibold shadow-sm text-dark d-none d-lg-inline-flex align-items-center" title="View Full Standalone Page">
                        <i class="fas fa-expand me-1 text-primary"></i> Full Page View
                    </a>
                <?php else: ?>
                    <a href="<?= site_url('quotations') ?>" class="btn btn-sm btn-light border fw-semibold shadow-sm text-dark d-none d-lg-inline-flex align-items-center" title="Back to Split Quotations View">
                        <i class="fas fa-columns me-1 text-primary"></i> Split View
                    </a>
                <?php endif; ?>

                <?php if ($isConvertedToSO): ?>
                    <a href="<?= site_url('sales_orders/view/' . $soTargetId) ?>" class="btn btn-sm btn-light border fw-semibold text-primary">
                        <i class="fas fa-shopping-cart me-1"></i> View Sales Order <?= !empty($quotation['converted_so_number']) ? '(' . esc($quotation['converted_so_number']) . ')' : '' ?>
                    </a>
                <?php elseif ($isConvertedToInv): ?>
                    <a href="<?= site_url('invoices/view/' . $invTargetId) ?>" class="btn btn-sm btn-success">
                        <i class="fas fa-file-invoice-dollar me-1"></i> View Invoice <?= !empty($quotation['converted_invoice_number']) ? '(' . esc($quotation['converted_invoice_number']) . ')' : '' ?>
                    </a>
                <?php elseif (!$isConverted): ?>
                    <?php if (can('sales_order.create')): ?>
                        <a href="<?= site_url('quotations/convert-so/' . $quotation['id']) ?>" class="btn btn-sm btn-light border fw-semibold text-primary">
                            <i class="fas fa-shopping-cart me-1"></i> Convert to Sales Order
                        </a>
                    <?php endif; ?>
                    <?php if (can('invoice.create')): ?>
                        <a href="<?= site_url('quotations/convert-invoice/' . $quotation['id']) ?>" class="btn btn-sm btn-success">
                            <i class="fas fa-file-invoice-dollar me-1"></i> Convert to Invoice
                        </a>
                    <?php endif; ?>
                    <?php if (can('quotation.edit')): ?>
                        <a href="<?= site_url('quotations/edit/' . $quotation['id']) ?>" class="btn btn-sm btn-warning">
                            <i class="fas fa-edit me-1"></i> Edit
                        </a>
                    <?php endif; ?>
                <?php endif; ?>

                <a href="<?= site_url('quotations/print/' . $quotation['id']) ?>" class="btn btn-sm btn-info text-white erp-print-modal">
                    <i class="fas fa-print me-1"></i> Print
                </a>

                <?php if (can('quotation.delete')): ?>
                    <button type="button" class="btn btn-sm btn-danger" title="Delete Quotation"
                        data-erp-delete-check="<?= site_url('quotations/delete-check/' . $quotation['id']) ?>"
                        data-erp-delete-url="<?= site_url('quotations/delete/' . $quotation['id']) ?>">
                        <i class="fas fa-trash me-1"></i> Delete
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <div class="card-body">
            <?php if ($isConvertedToSO): ?>
                <div class="alert alert-info d-flex flex-wrap align-items-center gap-2 py-2 mb-3">
                    <i class="fas fa-check-circle"></i>
                    <span>This quotation has been converted to <strong>Sales Order <?= esc($quotation['converted_so_number'] ?? '#' . $soTargetId) ?></strong>.</span>
                    <a href="<?= site_url('sales_orders/view/' . $soTargetId) ?>" class="btn btn-sm btn-primary ms-auto">
                        <i class="fas fa-shopping-cart me-1"></i> View Sales Order &rarr;
                    </a>
                </div>
            <?php elseif ($isConvertedToInv): ?>
                <div class="alert alert-success d-flex flex-wrap align-items-center gap-2 py-2 mb-3">
                    <i class="fas fa-check-circle"></i>
                    <span>This quotation has been converted to <strong>Invoice <?= esc($quotation['converted_invoice_number'] ?? '#' . $invTargetId) ?></strong>.</span>
                    <a href="<?= site_url('invoices/view/' . $invTargetId) ?>" class="btn btn-sm btn-success ms-auto">
                        <i class="fas fa-file-invoice-dollar me-1"></i> View Invoice &rarr;
                    </a>
                </div>
            <?php elseif ($isConverted): ?>
                <div class="alert alert-secondary d-flex align-items-center gap-2 py-2 mb-3">
                    <i class="fas fa-check-circle"></i>
                    <span>This quotation is marked as <strong><?= esc($quotation['status']) ?></strong> and cannot be converted again.</span>
                </div>
            <?php else: ?>
                <div class="alert alert-warning d-flex flex-wrap align-items-center gap-2 py-2 mb-3">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span>This Quotation has <strong>not yet been converted</strong> to a Sales Order or Invoice.</span>
                    <div class="ms-auto d-flex flex-wrap gap-2">
                        <?php if (can('sales_order.create')): ?>
                            <a href="<?= site_url('quotations/convert-so/' . $quotation['id']) ?>" class="btn btn-sm btn-primary">
                                <i class="fas fa-shopping-cart me-1"></i> Convert to SO
                            </a>
                        <?php endif; ?>
                        <?php if (can('invoice.create')): ?>
                            <a href="<?= site_url('quotations/convert-invoice/' . $quotation['id']) ?>" class="btn btn-sm btn-success">
                                <i class="fas fa-file-invoice-dollar me-1"></i> Convert to Invoice
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="row g-3">
                <!-- Column 1: Customer & Quotation Details -->
                <div class="col-lg-4">
                    <div class="card card-outline card-primary h-100 shadow-none border">
                        <div class="card-header py-2 text-white" style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%) !important;">
                            <h6 class="card-title m-0 fw-bold text-white"><i class="fas fa-user me-1"></i> Customer &amp; Quotation Details</h6>
                        </div>
                        <div class="card-body p-2">
                            <table class="table table-sm table-borderless mb-0">
                                <tr><th class="text-muted" width="42%">Quotation #:</th><td class="fw-bold"><?= esc($quotation['quotation_number']) ?></td></tr>
                                <tr>
                                    <th class="text-muted">Customer:</th>
                                    <td>
                                        <?php if (!empty($quotation['customer_id'])): ?>
                                            <a href="<?= site_url('customers/view/' . $quotation['customer_id']) ?>" class="text-decoration-none text-primary fw-bold" title="View Customer Details">
                                                <?= esc($quotation['customer_name']) ?> <i class="fas fa-external-link-alt small ms-1" style="font-size: 0.72rem;"></i>
                                            </a>
                                        <?php else: ?>
                                            <span class="fw-bold"><?= esc($quotation['customer_name']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php if (!empty($quotation['customer_gstin'])): ?>
                                    <tr><th class="text-muted">GSTIN:</th><td><span class="badge bg-light text-dark border"><?= esc($quotation['customer_gstin']) ?></span></td></tr>
                                <?php endif; ?>
                                <?php if (!empty($quotation['customer_phone']) || !empty($quotation['customer_whatsapp'])): ?>
                                    <tr><th class="text-muted">Phone / WA:</th><td><?= esc($quotation['customer_phone'] ?: '-') ?><?= !empty($quotation['customer_whatsapp']) ? ' / ' . esc($quotation['customer_whatsapp']) : '' ?></td></tr>
                                <?php endif; ?>
                                <tr><th class="text-muted">Quotation Date:</th><td class="fw-semibold"><?= date('d/m/Y', strtotime($quotation['quotation_date'])) ?></td></tr>
                                <tr><th class="text-muted">Valid Until:</th><td class="fw-semibold"><?= !empty($quotation['expiry_date']) ? date('d/m/Y', strtotime($quotation['expiry_date'])) : '-' ?></td></tr>
                                <tr><th class="text-muted">P.O / Ref #:</th><td><?= esc($quotation['reference_number']) ?: '-' ?></td></tr>
                                <tr>
                                    <th class="text-muted">Status:</th>
                                    <td>
                                        <div class="d-flex flex-wrap align-items-center gap-1">
                                            <span class="badge text-bg-<?= $statusColor ?>"><?= esc($quotation['status']) ?></span>
                                            <?= function_exists('zoho_sync_badge') ? zoho_sync_badge('quotations', (int) $quotation['id']) : '' ?>
                                        </div>
                                        <?php if (($quotation['status'] ?? '') !== 'Invoiced' && !$isConvertedToSO && !$isConvertedToInv && can('quotation.edit')): ?>
                                            <form action="<?= site_url('quotations/update-status/' . $quotation['id']) ?>" method="post" class="d-flex align-items-center gap-1 mt-2">
                                                <?= csrf_field() ?>
                                                <select name="status" class="form-select form-select-sm">
                                                    <?php foreach (\App\Controllers\QuotationController::MANUAL_STATUSES as $st): ?>
                                                        <option value="<?= esc($st) ?>" <?= ($quotation['status'] ?? '') === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" class="btn btn-sm btn-outline-primary">Update</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Column 2: Dispatch & Tax Details -->
                <?php
                $isSentToCustomer = (($quotation['status'] ?? '') === 'Samples Sent to Customer');
                $hasTransportDetails = trim((string) ($quotation['transport_name'] ?? '')) !== ''
                    || trim((string) ($quotation['waybill_number'] ?? '')) !== ''
                    || trim((string) ($quotation['waybill_date'] ?? '')) !== ''
                    || (($quotation['bales_count'] ?? '') !== '' && $quotation['bales_count'] !== null)
                    || trim((string) ($quotation['waybill_image'] ?? '')) !== ''
                    || !empty($quotation['delivered_date'])
                    || (!empty($quotation['delivery_status']) && $quotation['delivery_status'] !== 'Pending');
                $showTransportDetails = $isSentToCustomer || $hasTransportDetails;
                ?>
                <div class="col-lg-4">
                    <div class="card card-outline card-success h-100 shadow-none border">
                        <div class="card-header py-2 text-white d-flex justify-content-between align-items-center gap-2" style="background: linear-gradient(135deg, #0f766e 0%, #0d9488 100%) !important;">
                            <h6 class="card-title m-0 fw-bold text-white"><i class="fas fa-truck me-1"></i> Dispatch &amp; Tax Details</h6>
                            <?php if ($isSentToCustomer && can('quotation.edit')): ?>
                                <button type="button" class="btn btn-xs btn-light text-dark fw-semibold py-0 px-2" data-bs-toggle="modal" data-bs-target="#quotationTransportModal_<?= (int) $quotation['id'] ?>">
                                    <i class="fas fa-edit me-1"></i> Update Transport
                                </button>
                            <?php endif; ?>
                        </div>
                        <div class="card-body p-2">
                            <table class="table table-sm table-borderless mb-0">
                                <?php if ($showTransportDetails): ?>
                                    <tr><th class="text-muted" width="42%">Transport:</th><td><?= esc($quotation['transport_name']) ?: '-' ?></td></tr>
                                    <?php $wbUrl = \App\Models\TransportModel::resolveTrackingUrl($quotation['transport_name'] ?? '', $quotation['waybill_number'] ?? ''); ?>
                                    <tr>
                                        <th class="text-muted">Waybill / LR:</th>
                                        <td>
                                            <?php if ($wbUrl): ?>
                                                <a href="<?= esc($wbUrl) ?>" target="_blank" rel="noopener noreferrer" class="fw-semibold text-decoration-none"><?= esc($quotation['waybill_number']) ?> <i class="fas fa-external-link-alt fa-xs ms-1"></i></a>
                                            <?php else: ?>
                                                <?= esc($quotation['waybill_number']) ?: '-' ?>
                                            <?php endif; ?>
                                            <?php if (!empty($quotation['waybill_number'])): ?>
                                                <button type="button" class="btn btn-sm btn-link text-secondary p-0 ms-2 copy-tracking-btn" data-copy="<?= esc($quotation['waybill_number']) ?>" title="Copy Waybill / LR #"><i class="far fa-copy"></i></button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <tr><th class="text-muted">Waybill Date:</th><td><?= !empty($quotation['waybill_date']) ? date('d/m/Y', strtotime($quotation['waybill_date'])) : '-' ?></td></tr>
                                    <tr><th class="text-muted">No. of Bales:</th><td><?= ($quotation['bales_count'] ?? '') !== '' && $quotation['bales_count'] !== null ? (int) $quotation['bales_count'] : '-' ?></td></tr>
                                    <?php
                                    $qDelStatus = $quotation['delivery_status'] ?: 'Pending';
                                    $qDelColors = ['Pending' => 'secondary', 'Booked' => 'info', 'In Transit' => 'primary', 'Delivered' => 'success', 'Cancelled' => 'danger'];
                                    ?>
                                    <tr><th class="text-muted">Delivery Status:</th><td><span class="badge bg-<?= $qDelColors[$qDelStatus] ?? 'secondary' ?>"><?= esc($qDelStatus) ?></span></td></tr>
                                    <?php if (!empty($quotation['delivered_date'])): ?>
                                        <tr><th class="text-muted">Delivered Date:</th><td><?= date('d/m/Y', strtotime($quotation['delivered_date'])) ?></td></tr>
                                    <?php endif; ?>
                                    <?php if (!empty($quotation['waybill_image'])): ?>
                                        <tr>
                                            <th class="text-muted">Waybill Image:</th>
                                            <td>
                                                <a href="<?= base_url('uploads/waybills/' . rawurlencode($quotation['waybill_image'])) ?>" class="erp-img-view" data-img-title="Quotation Waybill Image">
                                                    <img src="<?= base_url('uploads/waybills/' . rawurlencode($quotation['waybill_image'])) ?>" alt="Waybill" style="max-width: 110px; cursor: pointer;" class="img-thumbnail">
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <tr><td colspan="2" class="small text-muted fst-italic">Change status to <strong>Samples Sent to Customer</strong> to add transport &amp; parcel tracking details.</td></tr>
                                <?php endif; ?>
                                <tr>
                                    <th class="text-muted">Tax Mode:</th>
                                    <td>
                                        <span class="badge <?= $isInterState ? 'bg-info' : 'bg-primary' ?>">
                                            <?= $isInterState ? 'Inter-State (IGST)' : 'Intra-State (CGST + SGST)' ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php if (!empty($quotation['customer_state'])): ?>
                                    <tr><th class="text-muted">Place of Supply:</th><td><?= esc($quotation['customer_state']) ?></td></tr>
                                <?php endif; ?>
                                <?php if (!empty($quotation['selection_type'])): ?>
                                    <tr><th class="text-muted">Selection Type:</th><td><span class="badge bg-secondary"><?= esc($quotation['selection_type']) ?></span></td></tr>
                                <?php endif; ?>
                                <?php if ($isConvertedToSO): ?>
                                    <tr>
                                        <th class="text-muted">Sales Order:</th>
                                        <td>
                                            <a href="<?= site_url('sales_orders/view/' . $soTargetId) ?>" class="badge bg-primary text-decoration-none">
                                                <i class="fas fa-shopping-cart me-1"></i> <?= esc($quotation['converted_so_number'] ?? 'SO #' . $soTargetId) ?>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                <?php if ($isConvertedToInv): ?>
                                    <tr>
                                        <th class="text-muted">Invoice:</th>
                                        <td>
                                            <a href="<?= site_url('invoices/view/' . $invTargetId) ?>" class="badge bg-success text-decoration-none">
                                                <i class="fas fa-file-invoice-dollar me-1"></i> <?= esc($quotation['converted_invoice_number'] ?? 'INV #' . $invTargetId) ?>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Column 3: Amount & Agent Summary -->
                <div class="col-lg-4">
                    <div class="card card-outline card-info h-100 shadow-none border">
                        <div class="card-header py-2 text-white" style="background: linear-gradient(135deg, #9d174d 0%, #db2777 100%) !important;">
                            <h6 class="card-title m-0 fw-bold text-white"><i class="fas fa-calculator me-1"></i> Amount &amp; Agent Summary</h6>
                        </div>
                        <div class="card-body p-2">
                            <table class="table table-sm table-borderless mb-0">
                                <tr><th class="text-muted" width="42%">Sub Total:</th><td class="fw-semibold">₹<?= format_inr($subtotal) ?></td></tr>
                                <?php if ($totalDiscount > 0): ?>
                                    <tr><th class="text-danger">Discount:</th><td class="text-danger fw-semibold">-₹<?= format_inr($totalDiscount) ?></td></tr>
                                <?php endif; ?>
                                <tr><th class="text-muted">Taxable Amount:</th><td class="fw-semibold">₹<?= format_inr($taxableTotal) ?></td></tr>
                                <tr><th class="text-muted">Total GST:</th><td>₹<?= format_inr((float) ($quotation['tax_amount'] ?? 0)) ?></td></tr>
                                <tr><th class="text-muted">Grand Total:</th><td class="fw-bold text-primary fs-6">₹<?= format_inr((float) $quotation['total_amount']) ?></td></tr>
                                <?php if (!empty($quotation['agent_id'])): ?>
                                    <tr><th class="text-muted">Agent:</th><td><?= esc($quotation['agent_name'] ?? '-') ?> (<?= number_format((float) ($quotation['agent_commission_percent'] ?? 0), 2) ?>%)</td></tr>
                                    <tr><th class="text-muted">Commission:</th><td class="fw-semibold">₹<?= format_inr((float) ($quotation['agent_commission_amount'] ?? 0)) ?></td></tr>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Line Items -->
    <div class="card card-outline card-secondary">
        <div class="card-header text-white d-flex flex-wrap justify-content-between align-items-center gap-2" style="background: linear-gradient(135deg, #5b21b6 0%, #7c3aed 100%) !important;">
            <h3 class="card-title text-white fw-bold mb-0"><i class="fas fa-boxes me-2"></i>Line Items</h3>
            <span class="badge bg-light text-dark ms-auto">Total Quantity: <?= $totalQty + 0 ?></span>
        </div>
        <div class="card-body p-0">
            <!-- Mobile Line Items Cards -->
            <div class="erp-mobile-list p-2 bg-light">
                <?php foreach (($quotation['items'] ?? []) as $index => $item): ?>
                    <?php
                    $itemName = !empty($item['product_name']) ? $item['product_name'] : ($item['description'] ?? '-');
                    $hsn = !empty($item['hsn_code']) ? $item['hsn_code'] : ($item['product_hsn'] ?? '');
                    ?>
                    <div class="erp-mobile-card" style="cursor: default;">
                        <div class="fw-bold text-dark" style="white-space: normal; word-break: break-word; line-height: 1.35;">
                            <span class="text-muted me-1"><?= $index + 1 ?>.</span><?= esc($itemName) ?>
                        </div>
                        <?php if (!empty($item['description']) && !empty($item['product_name']) && $item['description'] !== $item['product_name']): ?>
                            <div class="small text-muted mt-1" style="white-space: normal; word-break: break-word;">
                                <?= esc($item['description']) ?>
                            </div>
                        <?php endif; ?>
                        <div class="d-flex justify-content-between align-items-start gap-2 mt-1">
                            <span class="text-muted small" style="white-space: normal; word-break: break-word; min-width: 0; flex: 1 1 auto;">
                                Qty: <?= $item['quantity'] + 0 ?> &times; ₹<?= format_inr((float) $item['rate']) ?>
                                <?php if ((float) ($item['tax_percentage'] ?? 0) > 0): ?>
                                    &middot; GST <?= $item['tax_percentage'] + 0 ?>%
                                <?php endif; ?>
                                <?php if (!empty($hsn)): ?>
                                    &middot; HSN <?= esc($hsn) ?>
                                <?php endif; ?>
                            </span>
                            <span class="fw-bold small text-dark" style="flex: 0 0 auto; white-space: nowrap;">
                                ₹<?= format_inr((float) $item['amount']) ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>

                <!-- Mobile Totals Summary -->
                <div class="bg-white border rounded-3 p-3 mt-1">
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="text-muted">Total Quantity</span>
                        <span class="fw-semibold"><?= $totalQty + 0 ?></span>
                    </div>
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="text-muted">Subtotal</span>
                        <span class="fw-semibold">₹<?= format_inr($subtotal) ?></span>
                    </div>
                    <?php if ($totalDiscount > 0): ?>
                        <div class="d-flex justify-content-between small text-danger mb-1">
                            <span>Discount (<?= $discType === 'Percentage' ? esc($discAmt) . '%' : 'Fixed' ?>)</span>
                            <span>-₹<?= format_inr($totalDiscount) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="text-muted fw-semibold">Total Taxable Amount</span>
                        <span class="fw-semibold">₹<?= format_inr($taxableTotal) ?></span>
                    </div>
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="text-muted">Total GST</span>
                        <span>₹<?= format_inr((float) ($quotation['tax_amount'] ?? 0)) ?></span>
                    </div>
                    <?php if (!empty($quotation['shipping_charge']) && (float) $quotation['shipping_charge'] > 0): ?>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted">Shipping / Freight</span>
                            <span>₹<?= format_inr((float) $quotation['shipping_charge']) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($quotation['adjustment_amount']) && (float) $quotation['adjustment_amount'] != 0): ?>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted"><?= esc(!empty($quotation['adjustment_label']) ? $quotation['adjustment_label'] : 'Adjustment') ?></span>
                            <span><?= $quotation['adjustment_amount'] > 0 ? '+' : '' ?>₹<?= format_inr((float) $quotation['adjustment_amount']) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($quotation['roundoff_amount']) && (float) $quotation['roundoff_amount'] != 0): ?>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted">Round Off</span>
                            <span><?= $quotation['roundoff_amount'] > 0 ? '+' : '' ?>₹<?= format_inr((float) $quotation['roundoff_amount']) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between fw-bold text-primary border-top pt-2 mt-1">
                        <span>Grand Total</span>
                        <span>₹<?= format_inr((float) $quotation['total_amount']) ?></span>
                    </div>
                </div>
            </div>

            <!-- Desktop Line Items Table -->
            <div class="table-responsive erp-desktop-wrap">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th width="4%" class="text-center">#</th>
                            <th width="42%">Product &amp; Description</th>
                            <th width="12%">HSN / SAC</th>
                            <th width="10%" class="text-center">Qty</th>
                            <th width="12%" class="text-end">Rate (₹)</th>
                            <th width="8%" class="text-center">GST %</th>
                            <th width="12%" class="text-end">Amount (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (($quotation['items'] ?? []) as $index => $item): ?>
                            <tr>
                                <td class="text-center fw-bold text-muted"><?= $index + 1 ?></td>
                                <td>
                                    <strong><?= esc(!empty($item['product_name']) ? $item['product_name'] : ($item['description'] ?? '-')) ?></strong>
                                    <?php if (!empty($item['description']) && !empty($item['product_name']) && $item['description'] !== $item['product_name']): ?>
                                        <br><small class="text-muted"><?= esc($item['description']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?= esc(!empty($item['hsn_code']) ? $item['hsn_code'] : ($item['product_hsn'] ?? '-')) ?></td>
                                <td class="text-center fw-bold"><?= $item['quantity'] + 0 ?></td>
                                <td class="text-end">₹<?= format_inr((float) $item['rate']) ?></td>
                                <td class="text-center"><span class="badge bg-light text-dark border"><?= ($item['tax_percentage'] ?? 0) + 0 ?>%</span></td>
                                <td class="text-end fw-bold">₹<?= format_inr((float) $item['amount']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-secondary">
                        <tr>
                            <td colspan="3" class="text-end fw-bold">Total Qty:</td>
                            <td class="text-center fw-bold"><?= $totalQty + 0 ?></td>
                            <td colspan="2" class="text-end fw-bold">Sub Total:</td>
                            <td class="text-end fw-bold">₹<?= format_inr($subtotal) ?></td>
                        </tr>
                        <?php if ($totalDiscount > 0): ?>
                            <tr>
                                <td colspan="6" class="text-end text-danger fw-bold">Discount (<?= $discType === 'Percentage' ? esc($discAmt) . '%' : 'Fixed' ?>):</td>
                                <td class="text-end text-danger fw-bold">-₹<?= format_inr($totalDiscount) ?></td>
                            </tr>
                        <?php endif; ?>
                        <tr>
                            <td colspan="6" class="text-end fw-bold">Total Taxable Amount:</td>
                            <td class="text-end fw-bold">₹<?= format_inr($taxableTotal) ?></td>
                        </tr>
                        <?php foreach ($taxSlabs as $slab): ?>
                            <?php if ((float) $slab['rate'] <= 0) continue; ?>
                            <?php if ($isInterState): ?>
                                <tr>
                                    <td colspan="6" class="text-end">IGST (<?= $slab['rate'] + 0 ?>%):</td>
                                    <td class="text-end">₹<?= format_inr((float) $slab['tax']) ?></td>
                                </tr>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-end">CGST (<?= ($slab['rate'] / 2) + 0 ?>%):</td>
                                    <td class="text-end">₹<?= format_inr((float) ($slab['tax'] / 2)) ?></td>
                                </tr>
                                <tr>
                                    <td colspan="6" class="text-end">SGST (<?= ($slab['rate'] / 2) + 0 ?>%):</td>
                                    <td class="text-end">₹<?= format_inr((float) ($slab['tax'] / 2)) ?></td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <?php if (!empty($quotation['shipping_charge']) && (float) $quotation['shipping_charge'] > 0): ?>
                            <tr>
                                <td colspan="6" class="text-end">Shipping / Freight:</td>
                                <td class="text-end">₹<?= format_inr((float) $quotation['shipping_charge']) ?></td>
                            </tr>
                        <?php endif; ?>
                        <?php if (!empty($quotation['adjustment_amount']) && (float) $quotation['adjustment_amount'] != 0): ?>
                            <tr>
                                <td colspan="6" class="text-end"><?= esc(!empty($quotation['adjustment_label']) ? $quotation['adjustment_label'] : 'Adjustment') ?>:</td>
                                <td class="text-end"><?= $quotation['adjustment_amount'] > 0 ? '+' : '' ?>₹<?= format_inr((float) $quotation['adjustment_amount']) ?></td>
                            </tr>
                        <?php endif; ?>
                        <?php if (!empty($quotation['roundoff_amount']) && (float) $quotation['roundoff_amount'] != 0): ?>
                            <tr>
                                <td colspan="6" class="text-end">Round Off:</td>
                                <td class="text-end"><?= $quotation['roundoff_amount'] > 0 ? '+' : '' ?>₹<?= format_inr((float) $quotation['roundoff_amount']) ?></td>
                            </tr>
                        <?php endif; ?>
                        <tr class="table-primary">
                            <td colspan="6" class="text-end fw-bold fs-5">Grand Total:</td>
                            <td class="text-end fw-bold fs-5 text-primary">₹<?= format_inr((float) $quotation['total_amount']) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- Notes & Terms (matching invoices/view.php) -->
    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <div class="card card-outline card-info h-100">
                <div class="card-header text-white" style="background: linear-gradient(135deg, #4338ca 0%, #6366f1 100%) !important;">
                    <h3 class="card-title text-white fw-bold mb-0"><i class="fas fa-sticky-note me-2"></i>Notes</h3>
                </div>
                <div class="card-body"><?= nl2br(esc((string) ($quotation['notes'] ?? ''))) ?: 'No notes provided.' ?></div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card card-outline card-info h-100">
                <div class="card-header text-white" style="background: linear-gradient(135deg, #6b21a8 0%, #9333ea 100%) !important;">
                    <h3 class="card-title text-white fw-bold mb-0"><i class="fas fa-file-contract me-2"></i>Terms &amp; Conditions</h3>
                </div>
                <div class="card-body"><?= nl2br(esc((string) ($quotation['terms'] ?? ''))) ?: 'Standard terms apply.' ?></div>
            </div>
        </div>
    </div>
    <?= view('quotations/_update_transport_modal', ['quotation' => $quotation, 'transports' => $transports ?? []]) ?>
</div>
<?= $this->endSection() ?>
