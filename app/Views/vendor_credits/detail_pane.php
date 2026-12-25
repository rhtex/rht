<?php
$statusColors = [
    'Open'    => 'primary',
    'Unused'  => 'primary',
    'Partial' => 'warning',
    'Closed'  => 'success',
    'Used'    => 'success',
    'Void'    => 'dark',
    'Draft'   => 'secondary',
];
$badgeColor = $statusColors[$credit['status'] ?? ''] ?? 'secondary';
$addrParts = array_filter([
    trim((string) ($credit['vendor_address1'] ?? '')),
    trim((string) ($credit['vendor_address2'] ?? '')),
    trim((string) ($credit['vendor_city'] ?? '')),
    trim((string) ($credit['vendor_state'] ?? '')),
    trim((string) ($credit['vendor_pincode'] ?? '')),
]);
$vcIsInter = !empty($credit['is_inter_state']) || (
    !empty($credit['vendor_state_id']) && !empty($company_state_id) && (int) $credit['vendor_state_id'] !== (int) $company_state_id
);
?>
<div class="credit-detail-content">
    <!-- Actions Bar -->
    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <h4 class="mb-0 fw-bold text-dark"><i class="fas fa-undo-alt text-primary me-2"></i><?= esc($credit['reference_no']) ?></h4>
            <span class="badge text-bg-<?= $badgeColor ?>"><?= esc($credit['status']) ?></span>
            <?= function_exists('zoho_sync_badge') ? zoho_sync_badge('vendor_credits', (int) $credit['id']) : '' ?>
        </div>
        <div class="d-flex gap-2 align-items-center flex-wrap">
            <?php if (empty($_GET['mode']) || $_GET['mode'] !== 'single'): ?>
                <a href="<?= site_url('vendor_credits/view/' . $credit['id']) ?>?mode=single" class="btn btn-sm btn-outline-dark" title="Open Full Standalone Page">
                    <i class="fas fa-external-link-alt me-1"></i> Full Page View
                </a>
            <?php endif; ?>
            <?php if (can('vendor_credit.edit')): ?>
                <a href="<?= site_url('vendor_credits/edit/' . $credit['id']) ?>" class="btn btn-sm btn-warning">
                    <i class="fas fa-edit me-1"></i> Edit
                </a>
            <?php endif; ?>
            <a href="<?= site_url('vendor_credits/print/' . $credit['id']) ?>" class="btn btn-sm btn-info text-white erp-print-modal">
                <i class="fas fa-print me-1"></i> Print
            </a>
            <?php if (can('vendor_credit.delete')): ?>
                <button type="button" class="btn btn-sm btn-danger"
                        data-erp-delete-check="<?= site_url('vendor_credits/delete-check/' . $credit['id']) ?>"
                        data-erp-delete-url="<?= site_url('vendor_credits/delete/' . $credit['id']) ?>">
                    <i class="fas fa-trash me-1"></i> Delete
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Overview Details Cards -->
    <div class="row g-3 mb-3">
        <!-- Column 1: Debit Note Details -->
        <div class="col-md-6">
            <div class="card card-outline card-primary h-100 shadow-none border">
                <div class="card-header py-2 bg-light">
                    <h6 class="card-title m-0 fw-bold"><i class="fas fa-info-circle text-primary me-1"></i> Debit Note Details</h6>
                </div>
                <div class="card-body py-2">
                    <table class="table table-sm table-borderless mb-0 small">
                        <tr><th width="42%" class="text-muted">Reference #:</th><td class="fw-bold"><?= esc($credit['reference_no']) ?></td></tr>
                        <tr>
                            <th class="text-muted">Vendor:</th>
                            <td>
                                <?php if (!empty($credit['vendor_id'])): ?>
                                    <a href="<?= site_url('vendors/view/' . $credit['vendor_id']) ?>" class="text-decoration-none text-primary fw-bold">
                                        <?= esc($credit['vendor_name'] ?? 'N/A') ?> <i class="fas fa-external-link-alt small ms-1" style="font-size: 0.7rem;"></i>
                                    </a>
                                <?php else: ?>
                                    <?= esc($credit['vendor_name'] ?? 'N/A') ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr><th class="text-muted">Credit Date:</th><td><?= !empty($credit['credit_note_date']) ? date('d M Y', strtotime($credit['credit_note_date'])) : 'N/A' ?></td></tr>
                        <tr>
                            <th class="text-muted">Tax Mode:</th>
                            <td>
                                <span class="badge <?= $vcIsInter ? 'bg-info text-dark' : 'bg-light text-dark border' ?>">
                                    <?= $vcIsInter ? 'Inter-State (IGST)' : 'Intra-State (CGST + SGST)' ?>
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <th class="text-muted">Linked Bill:</th>
                            <td>
                                <?php if (!empty($credit['bill_number'])): ?>
                                    <a href="<?= site_url('bills') ?>?bill_number=<?= urlencode($credit['bill_number']) ?>" class="text-decoration-none fw-semibold">
                                        #<?= esc($credit['bill_number']) ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Column 2: Vendor Details -->
        <div class="col-md-6">
            <div class="card card-outline card-info h-100 shadow-none border">
                <div class="card-header py-2 bg-light">
                    <h6 class="card-title m-0 fw-bold"><i class="fas fa-building text-info me-1"></i> Vendor Details</h6>
                </div>
                <div class="card-body py-2">
                    <table class="table table-sm table-borderless mb-0 small">
                        <tr><th width="36%" class="text-muted">Address:</th><td><?= !empty($addrParts) ? esc(implode(', ', $addrParts)) : '<span class="text-muted">-</span>' ?></td></tr>
                        <tr><th class="text-muted">Phone:</th><td><?= !empty($credit['vendor_phone']) ? esc($credit['vendor_phone']) : '<span class="text-muted">-</span>' ?></td></tr>
                        <tr><th class="text-muted">WhatsApp:</th><td><?= !empty($credit['vendor_whatsapp']) ? esc($credit['vendor_whatsapp']) : '<span class="text-muted">-</span>' ?></td></tr>
                        <tr><th class="text-muted">Email:</th><td><?= !empty($credit['vendor_email']) ? esc($credit['vendor_email']) : '<span class="text-muted">-</span>' ?></td></tr>
                        <tr>
                            <th class="text-muted">GSTIN:</th>
                            <td>
                                <code><?= esc($credit['vendor_gstin'] ?: '-') ?></code>
                                <?php if (!empty($credit['vendor_gst_type'])): ?>
                                    <span class="badge bg-secondary ms-1"><?= esc($credit['vendor_gst_type']) ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr><th class="text-muted">State:</th><td><?= !empty($credit['vendor_state']) ? esc($credit['vendor_state']) : '<span class="text-muted">-</span>' ?></td></tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Column 3: Amount & Audit -->
        <div class="col-12">
            <div class="card card-outline card-success shadow-none border">
                <div class="card-header py-2 bg-light">
                    <h6 class="card-title m-0 fw-bold"><i class="fas fa-rupee-sign text-success me-1"></i> Amount &amp; Summary</h6>
                </div>
                <div class="card-body py-2">
                    <div class="row g-2 small text-center">
                        <div class="col-4">
                            <div class="text-muted">Credit Amount</div>
                            <div class="fw-bold text-primary fs-6">₹<?= number_format((float) ($credit['amount'] ?? 0), 2) ?></div>
                        </div>
                        <div class="col-4">
                            <div class="text-muted">Used Amount</div>
                            <div class="fw-bold text-success fs-6">₹<?= number_format((float) ($credit['used_amount'] ?? 0), 2) ?></div>
                        </div>
                        <div class="col-4">
                            <div class="text-muted">Remaining Balance</div>
                            <div class="fw-bold fs-6 <?= (float) ($credit['balance'] ?? 0) > 0.01 ? 'text-danger' : 'text-muted' ?>">
                                ₹<?= number_format((float) ($credit['balance'] ?? 0), 2) ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?= view('vendor_credits/_transport_details_card', ['credit' => $credit]) ?>

    <!-- Line Items -->
    <?php
        $vcTotalQty = 0.0;
        if (!empty($credit['items'])) {
            foreach ($credit['items'] as $it) {
                $vcTotalQty += (float) ($it['quantity'] ?? 0);
            }
        } else {
            $vcTotalQty = 1.0;
        }
    ?>
    <div class="card card-outline card-secondary mb-3 shadow-none border">
        <div class="card-header py-2 text-white d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #5b21b6 0%, #7c3aed 100%) !important;">
            <h6 class="card-title m-0 fw-bold text-white"><i class="fas fa-boxes me-1"></i> Line Items (<?= !empty($credit['items']) ? count($credit['items']) : 1 ?>)</h6>
            <span class="badge bg-light text-dark">Total Qty: <?= $vcTotalQty + 0 ?></span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 40px;">#</th>
                            <th>Item / Description</th>
                            <th>HSN</th>
                            <th class="text-center">Qty</th>
                            <th class="text-end">Rate</th>
                            <th class="text-center">GST %</th>
                            <th class="text-end">Tax</th>
                            <th class="text-end">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($credit['items'])): ?>
                            <?php foreach ($credit['items'] as $idx => $it): ?>
                                <tr>
                                    <td class="text-muted"><?= $idx + 1 ?></td>
                                    <td>
                                        <div class="fw-semibold"><?= esc($it['product_name'] ?: $it['description']) ?></div>
                                        <?php if (!empty($it['product_name']) && !empty($it['description']) && $it['description'] !== $it['product_name']): ?>
                                            <div class="small text-muted"><?= esc($it['description']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small"><?= esc($it['hsn_code'] ?: '-') ?></td>
                                    <td class="text-center"><?= rtrim(rtrim(number_format((float) $it['quantity'], 2, '.', ''), '0'), '.') ?></td>
                                    <td class="text-end">₹<?= number_format((float) $it['rate'], 2) ?></td>
                                    <td class="text-center"><?= (float) $it['tax_percentage'] ?>%</td>
                                    <td class="text-end">₹<?= number_format((float) ($it['tax_amount'] ?? 0), 2) ?></td>
                                    <td class="text-end fw-bold">₹<?= number_format((float) $it['amount'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td class="text-muted">1</td>
                                <td>
                                    <div class="fw-semibold"><?= esc(!empty($credit['notes']) ? $credit['notes'] : 'Vendor Credit / Debit Adjustment') ?></div>
                                    <?php if (!empty($credit['bill_number'])): ?>
                                        <div class="small text-muted">Against Bill #<?= esc($credit['bill_number']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="small">-</td>
                                <td class="text-center">1</td>
                                <td class="text-end">₹<?= number_format((float) ($credit['amount'] ?? 0), 2) ?></td>
                                <td class="text-center">-</td>
                                <td class="text-end">₹0.00</td>
                                <td class="text-end fw-bold">₹<?= number_format((float) ($credit['amount'] ?? 0), 2) ?></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                    <tfoot class="table-light">
                        <?php
                            $vcSubtotal  = (float) ($credit['subtotal'] ?? 0);
                            $vcDiscRaw   = (float) ($credit['discount_amount'] ?? 0);
                            $vcDiscType  = $credit['discount_type'] ?? 'Fixed';
                            $vcDiscVal   = ($vcDiscType === 'Percentage' && $vcSubtotal > 0) ? round($vcSubtotal * ($vcDiscRaw / 100), 2) : $vcDiscRaw;
                            $vcCgst      = (float) ($credit['cgst_amount'] ?? 0);
                            $vcSgst      = (float) ($credit['sgst_amount'] ?? 0);
                            $vcIgst      = (float) ($credit['igst_amount'] ?? 0);
                            $vcTaxTotal  = (float) ($credit['tax_amount'] ?? ($vcCgst + $vcSgst + $vcIgst));
                            $vcShipping  = (float) ($credit['shipping_charge'] ?? 0);
                            $vcAdjAmount = (float) ($credit['adjustment_amount'] ?? 0);
                            $vcAdjLabel  = trim((string) ($credit['adjustment_label'] ?? '')) ?: 'Adjustment';
                            $vcRoundoff  = (float) ($credit['roundoff_amount'] ?? 0);

                            if ($vcSubtotal <= 0 && !empty($credit['items'])) {
                                $calcSub = 0.0;
                                $calcTax = 0.0;
                                foreach ($credit['items'] as $it) {
                                    $calcSub += (float) ($it['quantity'] ?? 0) * (float) ($it['rate'] ?? 0);
                                    $calcTax += (float) ($it['tax_amount'] ?? 0);
                                }
                                $vcSubtotal = round($calcSub, 2);
                                if ($vcTaxTotal <= 0 && $calcTax > 0) {
                                    $vcTaxTotal = round($calcTax, 2);
                                    if ($vcIsInter) {
                                        $vcIgst = $vcTaxTotal;
                                    } else {
                                        $vcCgst = round($vcTaxTotal / 2, 2);
                                        $vcSgst = round($vcTaxTotal - $vcCgst, 2);
                                    }
                                }
                                if (abs($vcRoundoff) < 0.001) {
                                    $vcRoundoff = round((float) ($credit['amount'] ?? 0) - ($vcSubtotal - $vcDiscVal + $vcTaxTotal + $vcShipping), 2);
                                }
                            }
                            $hasBreakdown = $vcSubtotal > 0 || $vcDiscVal > 0 || $vcTaxTotal > 0 || $vcShipping > 0 || abs($vcRoundoff) > 0.001;
                        ?>
                        <tr>
                            <th colspan="3" class="text-end text-muted fw-normal">Total Qty:</th>
                            <th class="text-center fw-bold"><?= $vcTotalQty + 0 ?></th>
                            <th colspan="3" class="text-end text-muted fw-normal"></th>
                            <th class="text-end fw-normal"></th>
                        </tr>
                        <?php if ($hasBreakdown): ?>
                            <tr>
                                <th colspan="7" class="text-end text-muted fw-normal">Taxable Subtotal:</th>
                                <th class="text-end fw-normal">₹<?= number_format($vcSubtotal > 0 ? $vcSubtotal : (float) ($credit['amount'] ?? 0), 2) ?></th>
                            </tr>
                            <?php if ($vcDiscVal > 0): ?>
                            <tr>
                                <th colspan="7" class="text-end text-muted fw-normal">
                                    Less: Discount<?= $vcDiscType === 'Percentage' ? ' (' . rtrim(rtrim(number_format($vcDiscRaw, 2), '0'), '.') . '%)' : '' ?>:
                                </th>
                                <th class="text-end text-danger fw-normal">- ₹<?= number_format($vcDiscVal, 2) ?></th>
                            </tr>
                            <?php endif; ?>
                            <?php if ($vcCgst > 0): ?>
                            <tr>
                                <th colspan="7" class="text-end text-muted fw-normal">CGST:</th>
                                <th class="text-end fw-normal">₹<?= number_format($vcCgst, 2) ?></th>
                            </tr>
                            <?php endif; ?>
                            <?php if ($vcSgst > 0): ?>
                            <tr>
                                <th colspan="7" class="text-end text-muted fw-normal">SGST:</th>
                                <th class="text-end fw-normal">₹<?= number_format($vcSgst, 2) ?></th>
                            </tr>
                            <?php endif; ?>
                            <?php if ($vcIgst > 0): ?>
                            <tr>
                                <th colspan="7" class="text-end text-muted fw-normal">IGST:</th>
                                <th class="text-end fw-normal">₹<?= number_format($vcIgst, 2) ?></th>
                            </tr>
                            <?php endif; ?>
                            <?php if ($vcTaxTotal > 0 && $vcCgst <= 0 && $vcSgst <= 0 && $vcIgst <= 0): ?>
                            <tr>
                                <th colspan="7" class="text-end text-muted fw-normal">Total Tax:</th>
                                <th class="text-end fw-normal">₹<?= number_format($vcTaxTotal, 2) ?></th>
                            </tr>
                            <?php endif; ?>
                            <?php if ($vcShipping > 0): ?>
                            <tr>
                                <th colspan="7" class="text-end text-muted fw-normal">Add: Shipping:</th>
                                <th class="text-end fw-normal">₹<?= number_format($vcShipping, 2) ?></th>
                            </tr>
                            <?php endif; ?>
                            <?php if (abs($vcAdjAmount) > 0.001): ?>
                            <tr>
                                <th colspan="7" class="text-end text-muted fw-normal"><?= esc($vcAdjLabel) ?>:</th>
                                <th class="text-end fw-normal"><?= $vcAdjAmount >= 0 ? '' : '- ' ?>₹<?= number_format(abs($vcAdjAmount), 2) ?></th>
                            </tr>
                            <?php endif; ?>
                            <?php if (abs($vcRoundoff) > 0.001): ?>
                            <tr>
                                <th colspan="7" class="text-end text-muted fw-normal">Round Off:</th>
                                <th class="text-end fw-normal"><?= $vcRoundoff >= 0 ? '' : '- ' ?>₹<?= number_format(abs($vcRoundoff), 2) ?></th>
                            </tr>
                            <?php endif; ?>
                        <?php endif; ?>
                        <tr>
                            <th colspan="7" class="text-end">Total Credit Amount:</th>
                        <th class="text-end text-primary">₹<?= number_format((float) ($credit['amount'] ?? 0), 2) ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <div class="mb-3">
        <small class="text-muted text-uppercase fw-bold d-block mb-1">Notes / Remarks</small>
        <div class="p-2 bg-light rounded border small text-dark"><?= !empty($credit['notes']) ? nl2br(esc($credit['notes'])) : '<span class="text-muted">No notes</span>' ?></div>
    </div>

    <div class="row g-2 pt-2 border-top small text-muted">
        <div class="col-sm-4">
            <strong>Created:</strong> <?= !empty($credit['created_at']) ? date('d M Y, h:i A', strtotime($credit['created_at'])) : '-' ?>
        </div>
        <div class="col-sm-4">
            <strong>Updated:</strong> <?= !empty($credit['updated_at']) ? date('d M Y, h:i A', strtotime($credit['updated_at'])) : '-' ?>
        </div>
        <div class="col-sm-4 text-sm-end">
            <strong>Created By:</strong> <?= esc($credit['created_by_name'] ?? 'System / Zoho Sync') ?>
        </div>
    </div>
</div>
