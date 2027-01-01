<!-- Quotation Detail Pane Content -->
<style>
.quotation-detail-content {
    max-width: 100%;
    min-width: 0;
}
.quotation-detail-content .q-overview-table {
    width: 100%;
}
.quotation-detail-content .q-overview-table th {
    width: 38%;
    white-space: normal !important;
    word-break: normal !important;
    overflow-wrap: normal !important;
    vertical-align: top;
}
.quotation-detail-content .q-overview-table td {
    white-space: normal !important;
    word-break: normal !important;
    overflow-wrap: normal !important;
    vertical-align: top;
}
.quotation-detail-content .q-overview-table .form-select-sm {
    min-width: 0;
    width: 100%;
    flex: 1 1 auto;
}
.quotation-detail-content .q-items-table td,
.quotation-detail-content .q-items-table th {
    white-space: normal;
    word-break: normal;
    overflow-wrap: normal;
}
</style>
<div class="quotation-detail-content">
    <?php
    $soTargetId = !empty($quotation['converted_to_so_id']) ? $quotation['converted_to_so_id'] : (!empty($quotation['linked_so_id']) ? $quotation['linked_so_id'] : null);
    $invTargetId = !empty($quotation['converted_to_invoice_id']) ? $quotation['converted_to_invoice_id'] : (!empty($quotation['linked_invoice_id']) ? $quotation['linked_invoice_id'] : null);
    $isConvertedToSO = !empty($soTargetId);
    $isConvertedToInv = !empty($invTargetId);
    $isConverted = $isConvertedToSO || $isConvertedToInv || in_array($quotation['status'], ['Accepted', 'Invoiced'], true);

    $colors = [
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
    $color = $colors[$quotation['status']] ?? 'secondary';

    $subtotal = (float) ($quotation['subtotal'] ?? 0);
    $discAmt = (float) ($quotation['discount_amount'] ?? 0);
    $discType = $quotation['discount_type'] ?? 'Fixed';
    $actualDisc = ($discAmt > 0) ? (($discType === 'Percentage') ? ($subtotal * $discAmt / 100) : $discAmt) : 0.0;
    $taxableTotal = max(0, $subtotal - $actualDisc);
    $isInterState = !empty($quotation['is_inter_state']);

    $dpTotalQty = 0.0;
    $cgstGroups = [];
    $sgstGroups = [];
    $igstGroups = [];
    foreach (($quotation['items'] ?? []) as $it) {
        $q = (float) ($it['quantity'] ?? 0);
        $r = (float) ($it['rate'] ?? 0);
        $dpTotalQty += $q;
        $lineAmt = $q * $r;
        $lineDisc = ($subtotal > 0) ? ($lineAmt / $subtotal * $actualDisc) : 0.0;
        $lineTaxable = max(0, $lineAmt - $lineDisc);
        $taxPct = (float) ($it['tax_percentage'] ?? 0);
        if ($taxPct > 0) {
            if ($isInterState) {
                $k = (string) ($taxPct + 0);
                $igstGroups[$k] = ($igstGroups[$k] ?? 0.0) + ($lineTaxable * $taxPct / 100);
            } else {
                $half = (string) (($taxPct / 2) + 0);
                $cgstGroups[$half] = ($cgstGroups[$half] ?? 0.0) + ($lineTaxable * ($taxPct / 2) / 100);
                $sgstGroups[$half] = ($sgstGroups[$half] ?? 0.0) + ($lineTaxable * ($taxPct / 2) / 100);
            }
        }
    }
    ksort($cgstGroups, SORT_NUMERIC);
    ksort($sgstGroups, SORT_NUMERIC);
    ksort($igstGroups, SORT_NUMERIC);
    ?>

    <!-- Action Bar (matching invoices/detail_pane.php) -->
    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <h4 class="mb-0 fw-bold text-dark"><i class="fas fa-file-invoice text-primary me-2"></i><?= esc($quotation['quotation_number']) ?></h4>
            <span class="badge text-bg-<?= $color ?>"><?= esc($quotation['status']) ?></span>
            <?= function_exists('zoho_sync_badge') ? zoho_sync_badge('quotations', (int) $quotation['id']) : '' ?>
        </div>
        <div class="d-flex gap-2 align-items-center flex-wrap">
            <a href="<?= site_url('quotations/view/' . $quotation['id']) ?>?mode=single" class="btn btn-sm btn-outline-dark" title="Open Full Standalone Page">
                <i class="fas fa-external-link-alt me-1"></i> Full Page View
            </a>
            <?php if ($isConvertedToSO): ?>
                <a href="<?= site_url('sales_orders/view/' . $soTargetId) ?>" class="btn btn-sm btn-primary">
                    <i class="fas fa-shopping-cart me-1"></i> View SO <?= !empty($quotation['converted_so_number']) ? '(' . esc($quotation['converted_so_number']) . ')' : '' ?>
                </a>
            <?php elseif ($isConvertedToInv): ?>
                <a href="<?= site_url('invoices/view/' . $invTargetId) ?>" class="btn btn-sm btn-success">
                    <i class="fas fa-file-invoice-dollar me-1"></i> View Invoice <?= !empty($quotation['converted_invoice_number']) ? '(' . esc($quotation['converted_invoice_number']) . ')' : '' ?>
                </a>
            <?php elseif (!$isConverted): ?>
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
            <button type="button" class="btn btn-sm btn-danger"
                    data-erp-delete-check="<?= site_url('quotations/delete-check/' . $quotation['id']) ?>"
                    data-erp-delete-url="<?= site_url('quotations/delete/' . $quotation['id']) ?>">
                <i class="fas fa-trash me-1"></i> Delete
            </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Status Banner -->
    <?php if ($isConvertedToSO): ?>
        <div class="alert alert-info py-2 mb-3 d-flex align-items-center">
            <i class="fas fa-check-circle me-2 text-info fs-5"></i>
            <span class="small">Converted to <strong>Sales Order <?= esc($quotation['converted_so_number'] ?? '#' . $soTargetId) ?></strong>.</span>
            <a href="<?= site_url('sales_orders/view/' . $soTargetId) ?>" class="btn btn-sm btn-primary ms-auto">
                <i class="fas fa-shopping-cart me-1"></i> View SO &rarr;
            </a>
        </div>
    <?php elseif ($isConvertedToInv): ?>
        <div class="alert alert-success py-2 mb-3 d-flex align-items-center">
            <i class="fas fa-check-circle me-2 text-success fs-5"></i>
            <span class="small">Converted to <strong>Invoice <?= esc($quotation['converted_invoice_number'] ?? '#' . $invTargetId) ?></strong>.</span>
            <a href="<?= site_url('invoices/view/' . $invTargetId) ?>" class="btn btn-sm btn-success ms-auto">
                <i class="fas fa-file-invoice-dollar me-1"></i> View Invoice &rarr;
            </a>
        </div>
    <?php endif; ?>

    <!-- Overview Details Cards (Responsive wrap inside split pane) -->
    <div class="row g-3 mb-3">
        <!-- Card 1: Customer & Quotation Details -->
        <div class="col-12 col-xxl-6">
            <div class="card card-outline card-primary h-100 shadow-none border">
                <div class="card-header py-2 text-white" style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%) !important;">
                    <h6 class="card-title m-0 fw-bold text-white"><i class="fas fa-user me-1"></i> Customer &amp; Quotation Details</h6>
                </div>
                <div class="card-body p-2">
                    <table class="table table-sm table-borderless mb-0 q-overview-table">
                        <tr>
                            <th class="text-muted" width="42%">Customer:</th>
                            <td class="fw-bold text-dark">
                                <?php if (!empty($quotation['customer_id'])): ?>
                                    <a href="<?= site_url('customers/view/' . $quotation['customer_id']) ?>" class="text-decoration-none text-primary" title="View Customer Details">
                                        <?= esc($quotation['customer_name']) ?> <i class="fas fa-external-link-alt small ms-1" style="font-size: 0.72rem;"></i>
                                    </a>
                                <?php else: ?>
                                    <?= esc($quotation['customer_name']) ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php if (!empty($quotation['customer_state'])): ?>
                            <tr><th class="text-muted">Place of Supply:</th><td><?= esc($quotation['customer_state']) ?></td></tr>
                        <?php endif; ?>
                        <?php if (!empty($quotation['customer_gstin'])): ?>
                            <tr><th class="text-muted">GSTIN:</th><td><span class="badge bg-light text-dark border"><?= esc($quotation['customer_gstin']) ?></span></td></tr>
                        <?php endif; ?>
                        <tr><th class="text-muted">Quotation Date:</th><td class="fw-semibold"><?= date('d/m/Y', strtotime($quotation['quotation_date'])) ?></td></tr>
                        <tr><th class="text-muted">Valid Until:</th><td class="fw-semibold"><?= !empty($quotation['expiry_date']) ? date('d/m/Y', strtotime($quotation['expiry_date'])) : '-' ?></td></tr>
                        <tr><th class="text-muted">P.O / Ref #:</th><td><?= esc($quotation['reference_number']) ?: '-' ?></td></tr>
                        <?php if (!$isConvertedToSO && !$isConvertedToInv && ($quotation['status'] ?? '') !== 'Invoiced' && can('quotation.edit')): ?>
                        <tr>
                            <th class="text-muted align-middle">Status:</th>
                            <td>
                                <form action="<?= site_url('quotations/update-status/' . $quotation['id']) ?>" method="post" class="d-flex flex-wrap align-items-center gap-1">
                                    <?= csrf_field() ?>
                                    <select name="status" class="form-select form-select-sm" style="min-width: 140px; flex: 1 1 140px;">
                                        <?php foreach (\App\Controllers\QuotationController::MANUAL_STATUSES as $st): ?>
                                            <option value="<?= esc($st) ?>" <?= ($quotation['status'] ?? '') === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-primary flex-shrink-0">Update</button>
                                </form>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>

        <!-- Card 2: Dispatch & Tax Details -->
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
        <div class="col-12 col-xxl-6">
            <div class="card card-outline card-success h-100 shadow-none border">
                <div class="card-header py-2 text-white d-flex flex-wrap justify-content-between align-items-center gap-2" style="background: linear-gradient(135deg, #0f766e 0%, #0d9488 100%) !important;">
                    <h6 class="card-title m-0 fw-bold text-white"><i class="fas fa-truck me-1"></i> Dispatch &amp; Tax Details</h6>
                    <?php if ($isSentToCustomer && can('quotation.edit')): ?>
                        <button type="button" class="btn btn-xs btn-light text-dark fw-semibold py-0 px-2" data-bs-toggle="modal" data-bs-target="#quotationTransportModal_<?= (int) $quotation['id'] ?>">
                            <i class="fas fa-edit me-1"></i> Update Transport
                        </button>
                    <?php endif; ?>
                </div>
                <div class="card-body p-2">
                    <table class="table table-sm table-borderless mb-0 q-overview-table">
                        <?php if ($showTransportDetails): ?>
                            <tr><th class="text-muted">Transport:</th><td><?= esc($quotation['transport_name']) ?: '-' ?></td></tr>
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

        <!-- Card 3: Amount & Agent Summary -->
        <div class="col-12">
            <div class="card card-outline card-info h-100 shadow-none border">
                <div class="card-header py-2 text-white" style="background: linear-gradient(135deg, #9d174d 0%, #db2777 100%) !important;">
                    <h6 class="card-title m-0 fw-bold text-white"><i class="fas fa-calculator me-1"></i> Amount &amp; Agent Summary</h6>
                </div>
                <div class="card-body p-2">
                    <div class="row g-2">
                        <div class="col-sm-6">
                            <table class="table table-sm table-borderless mb-0 q-overview-table">
                                <tr><th class="text-muted">Subtotal:</th><td class="fw-semibold">₹<?= number_format($subtotal, 2) ?></td></tr>
                                <?php if ($actualDisc > 0): ?>
                                    <tr><th class="text-danger">Discount:</th><td class="text-danger fw-semibold">-₹<?= number_format($actualDisc, 2) ?></td></tr>
                                <?php endif; ?>
                                <tr><th class="text-muted">Taxable:</th><td class="fw-semibold">₹<?= number_format($taxableTotal, 2) ?></td></tr>
                            </table>
                        </div>
                        <div class="col-sm-6">
                            <table class="table table-sm table-borderless mb-0 q-overview-table">
                                <tr><th class="text-muted">Total GST:</th><td>₹<?= number_format((float) ($quotation['tax_amount'] ?? 0), 2) ?></td></tr>
                                <tr><th class="text-muted">Grand Total:</th><td class="fw-bold text-primary fs-6">₹<?= number_format((float) $quotation['total_amount'], 2) ?></td></tr>
                                <?php if (!empty($quotation['agent_id'])): ?>
                                    <tr><th class="text-muted">Agent:</th><td><?= esc($quotation['agent_name'] ?? '-') ?> (<?= number_format((float) ($quotation['agent_commission_percent'] ?? 0), 2) ?>%) · ₹<?= number_format((float) ($quotation['agent_commission_amount'] ?? 0), 2) ?></td></tr>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Line Items Table (matching invoices/detail_pane.php) -->
    <div class="card card-outline card-secondary mb-3 shadow-none border">
        <div class="card-header py-2 text-white d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #5b21b6 0%, #7c3aed 100%) !important;">
            <h6 class="card-title m-0 fw-bold text-white"><i class="fas fa-boxes me-1"></i> Line Items (<?= count($quotation['items'] ?? []) ?>)</h6>
            <span class="badge bg-light text-dark">Total Qty: <?= $dpTotalQty + 0 ?></span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle mb-0 q-items-table">
                    <thead class="table-light">
                        <tr>
                            <th width="4%">#</th>
                            <th width="38%">Item &amp; Description</th>
                            <th>HSN Code</th>
                            <th class="text-center">Qty</th>
                            <th class="text-end">Rate</th>
                            <th class="text-center">GST %</th>
                            <th class="text-end">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (($quotation['items'] ?? []) as $index => $item): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td>
                                    <strong><?= esc(!empty($item['product_name']) ? $item['product_name'] : ($item['description'] ?? '-')) ?></strong>
                                    <?php if (!empty($item['description']) && !empty($item['product_name']) && $item['description'] !== $item['product_name']): ?>
                                        <br><small class="text-muted"><?= esc($item['description']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?= esc(!empty($item['hsn_code']) ? $item['hsn_code'] : ($item['product_hsn'] ?? '-')) ?></td>
                                <td class="text-center fw-semibold"><?= $item['quantity'] + 0 ?></td>
                                <td class="text-end">₹<?= number_format((float) $item['rate'], 2) ?></td>
                                <td class="text-center"><span class="badge bg-light text-dark border"><?= ($item['tax_percentage'] ?? 0) + 0 ?>%</span></td>
                                <td class="text-end fw-bold">₹<?= number_format((float) $item['amount'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-secondary">
                        <tr>
                            <td colspan="3" class="text-end fw-bold">Total Qty:</td>
                            <td class="text-center fw-bold"><?= $dpTotalQty + 0 ?></td>
                            <td colspan="2" class="text-end fw-bold">Subtotal:</td>
                            <td class="text-end fw-bold">₹<?= number_format($subtotal, 2) ?></td>
                        </tr>
                        <?php if ($actualDisc > 0): ?>
                            <tr>
                                <td colspan="6" class="text-end text-danger">Discount (<?= $discType === 'Percentage' ? ($discAmt + 0) . '%' : 'Fixed' ?>):</td>
                                <td class="text-end text-danger fw-bold">-₹<?= number_format($actualDisc, 2) ?></td>
                            </tr>
                        <?php endif; ?>
                        <tr>
                            <td colspan="6" class="text-end fw-bold">Total Taxable Amount:</td>
                            <td class="text-end fw-bold">₹<?= number_format($taxableTotal, 2) ?></td>
                        </tr>
                        <?php if ($isInterState): ?>
                            <?php foreach ($igstGroups as $r => $amt): ?>
                                <tr><td colspan="6" class="text-end">IGST (<?= $r ?>%):</td><td class="text-end">₹<?= number_format($amt, 2) ?></td></tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <?php foreach ($cgstGroups as $r => $amt): ?>
                                <tr><td colspan="6" class="text-end">CGST (<?= $r ?>%):</td><td class="text-end">₹<?= number_format($amt, 2) ?></td></tr>
                            <?php endforeach; ?>
                            <?php foreach ($sgstGroups as $r => $amt): ?>
                                <tr><td colspan="6" class="text-end">SGST (<?= $r ?>%):</td><td class="text-end">₹<?= number_format($amt, 2) ?></td></tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <?php if (!empty($quotation['shipping_charge']) && (float) $quotation['shipping_charge'] > 0): ?>
                            <tr><td colspan="6" class="text-end">Shipping Charges:</td><td class="text-end">₹<?= number_format((float) $quotation['shipping_charge'], 2) ?></td></tr>
                        <?php endif; ?>
                        <?php if (!empty($quotation['adjustment_amount']) && (float) $quotation['adjustment_amount'] != 0): ?>
                            <tr><td colspan="6" class="text-end"><?= esc(!empty($quotation['adjustment_label']) ? $quotation['adjustment_label'] : 'Adjustment') ?>:</td><td class="text-end">₹<?= number_format((float) $quotation['adjustment_amount'], 2) ?></td></tr>
                        <?php endif; ?>
                        <?php if (!empty($quotation['roundoff_amount']) && (float) $quotation['roundoff_amount'] != 0): ?>
                            <tr><td colspan="6" class="text-end">Roundoff:</td><td class="text-end">₹<?= number_format((float) $quotation['roundoff_amount'], 2) ?></td></tr>
                        <?php endif; ?>
                        <tr class="table-primary">
                            <td colspan="6" class="text-end fw-bold fs-5">Total:</td>
                            <td class="text-end fw-bold fs-5">₹<?= number_format((float) $quotation['total_amount'], 2) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- Notes & Terms -->
    <?php if (!empty($quotation['notes']) || !empty($quotation['terms'])): ?>
        <div class="row g-2 mb-3">
            <?php if (!empty($quotation['notes'])): ?>
                <div class="col-md-6">
                    <div class="p-2 border rounded bg-light">
                        <strong class="small text-muted text-uppercase d-block mb-1">Notes:</strong>
                        <div class="small"><?= nl2br(esc((string) $quotation['notes'])) ?></div>
                    </div>
                </div>
            <?php endif; ?>
            <?php if (!empty($quotation['terms'])): ?>
                <div class="col-md-6">
                    <div class="p-2 border rounded bg-light">
                        <strong class="small text-muted text-uppercase d-block mb-1">Terms:</strong>
                        <div class="small"><?= nl2br(esc((string) $quotation['terms'])) ?></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <?= view('quotations/_update_transport_modal', ['quotation' => $quotation, 'transports' => $transports ?? []]) ?>
</div>
