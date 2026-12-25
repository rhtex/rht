<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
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
?>
<div class="container-fluid">
    <div class="row mb-2 align-items-center">
        <div class="col-12 col-sm-6">
            <h1 class="m-0 text-dark fs-4 fs-sm-3"><?= esc($title) ?></h1>
        </div>
        <div class="col-sm-6 d-none d-sm-block">
            <ol class="breadcrumb float-sm-end mb-0">
                <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= base_url('vendor_credits') ?>">Vendor Credit/Purchase Returns</a></li>
                <li class="breadcrumb-item active">View</li>
            </ol>
        </div>
    </div>

    <!-- Mobile Quick Summary Banner -->
    <div class="erp-mobile-list mb-3">
        <div class="erp-mobile-card mb-0" style="cursor: default;">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div style="min-width: 0; flex: 1 1 auto;">
                    <div class="fw-bold text-primary"><?= esc($credit['reference_no']) ?></div>
                    <div class="fw-semibold text-dark mt-1" style="white-space: normal; word-break: break-word;">
                        <?php if (!empty($credit['vendor_id'])): ?>
                            <a href="<?= site_url('vendors/view/' . $credit['vendor_id']) ?>" class="text-decoration-none text-dark">
                                <?= esc($credit['vendor_name'] ?? 'N/A') ?> <i class="fas fa-external-link-alt small text-primary ms-1"></i>
                            </a>
                        <?php else: ?>
                            <?= esc($credit['vendor_name'] ?? 'N/A') ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="text-end" style="flex: 0 0 auto;">
                    <span class="badge text-bg-<?= $badgeColor ?>"><?= esc($credit['status']) ?></span>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-center gap-2 mt-2 pt-2 border-top">
                <div>
                    <div class="text-muted small">Total: <strong class="text-dark">₹<?= format_inr((float) ($credit['amount'] ?? 0)) ?></strong></div>
                    <div class="text-muted small">Date: <?= !empty($credit['credit_note_date']) ? date('d/m/Y', strtotime($credit['credit_note_date'])) : '-' ?></div>
                </div>
                <div class="text-end">
                    <div class="small text-muted">Remaining Balance</div>
                    <div class="fw-bold <?= (float) ($credit['balance'] ?? 0) > 0.01 ? 'text-danger' : 'text-success' ?>">
                        ₹<?= format_inr((float) ($credit['balance'] ?? 0)) ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Vendor Credit Header Card -->
    <div class="card card-outline card-primary mb-3">
        <div class="card-header text-white d-flex flex-wrap justify-content-between align-items-center gap-2" style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%) !important;">
            <h3 class="card-title text-white fw-bold mb-0"><i class="fas fa-undo-alt me-2"></i>Vendor Credit Information</h3>
            <div class="card-tools d-flex flex-wrap gap-2 align-items-center ms-auto">
                <a href="<?= site_url('vendor_credits') ?>" class="btn btn-sm btn-light border fw-semibold shadow-sm text-dark d-none d-lg-inline-flex align-items-center" title="Back to Split View">
                    <i class="fas fa-columns me-1 text-primary"></i> Split View
                </a>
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
        <div class="card-body">
            <div class="row g-3">
                <!-- Column 1: Vendor Credit Details -->
                <div class="col-lg-4">
                    <h6 class="text-primary border-bottom pb-1 mb-2 fw-bold">Debit Note Details</h6>
                    <table class="table table-sm mb-0">
                        <tr><th width="42%">Reference #:</th><td class="fw-bold"><?= esc($credit['reference_no']) ?></td></tr>
                        <tr>
                            <th>Vendor:</th>
                            <td>
                                <?php if (!empty($credit['vendor_id'])): ?>
                                    <a href="<?= site_url('vendors/view/' . $credit['vendor_id']) ?>" class="text-decoration-none text-primary fw-bold">
                                        <?= esc($credit['vendor_name'] ?? 'N/A') ?> <i class="fas fa-external-link-alt small ms-1" style="font-size: 0.72rem;"></i>
                                    </a>
                                <?php else: ?>
                                    <?= esc($credit['vendor_name'] ?? 'N/A') ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr><th>Credit Date:</th><td><?= !empty($credit['credit_note_date']) ? date('d M Y', strtotime($credit['credit_note_date'])) : 'N/A' ?></td></tr>
                        <tr>
                            <th>Status:</th>
                            <td>
                                <span class="badge bg-<?= $badgeColor ?>"><?= esc($credit['status']) ?></span>
                                <?= function_exists('zoho_sync_badge') ? zoho_sync_badge('vendor_credits', (int) $credit['id']) : '' ?>
                            </td>
                        </tr>
                        <?php
                            $vcIsInter = !empty($credit['is_inter_state']) || (
                                !empty($credit['vendor_state_id']) && !empty($company_state_id) && (int) $credit['vendor_state_id'] !== (int) $company_state_id
                            );
                        ?>
                        <tr>
                            <th>Tax Mode:</th>
                            <td>
                                <span class="badge <?= $vcIsInter ? 'bg-info text-dark' : 'bg-light text-dark border' ?>">
                                    <?= $vcIsInter ? 'Inter-State (IGST)' : 'Intra-State (CGST + SGST)' ?>
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <th>Linked Bill:</th>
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

                <!-- Column 2: Vendor Address & Contact -->
                <div class="col-lg-4">
                    <h6 class="text-primary border-bottom pb-1 mb-2 fw-bold">Vendor Details</h6>
                    <table class="table table-sm mb-0">
                        <tr><th width="36%">Address:</th><td><?= !empty($addrParts) ? esc(implode(', ', $addrParts)) : '<span class="text-muted">-</span>' ?></td></tr>
                        <tr><th>Phone:</th><td><?= esc($credit['vendor_phone'] ?? '-') ?></td></tr>
                        <tr><th>WhatsApp:</th><td><?= esc($credit['vendor_whatsapp'] ?? '-') ?></td></tr>
                        <tr><th>Email:</th><td><?= !empty($credit['vendor_email']) ? esc($credit['vendor_email']) : '<span class="text-muted">-</span>' ?></td></tr>
                        <tr>
                            <th>GSTIN:</th>
                            <td>
                                <code><?= esc($credit['vendor_gstin'] ?: '-') ?></code>
                                <?php if (!empty($credit['vendor_gst_type'])): ?>
                                    <span class="badge bg-secondary ms-1"><?= esc($credit['vendor_gst_type']) ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr><th>State:</th><td><?= !empty($credit['vendor_state']) ? esc($credit['vendor_state']) : '<span class="text-muted">-</span>' ?></td></tr>
                    </table>
                </div>

                <!-- Column 3: Financial Summary -->
                <div class="col-lg-4">
                    <h6 class="text-primary border-bottom pb-1 mb-2 fw-bold">Amount &amp; Audit</h6>
                    <table class="table table-sm mb-0">
                        <tr><th width="46%">Credit Amount:</th><td class="fw-bold text-primary text-end">₹<?= number_format((float) ($credit['amount'] ?? 0), 2) ?></td></tr>
                        <tr><th>Used Amount:</th><td class="fw-bold text-success text-end">₹<?= number_format((float) ($credit['used_amount'] ?? 0), 2) ?></td></tr>
                        <tr>
                            <th>Remaining Balance:</th>
                            <td class="fw-bold text-end <?= (float) ($credit['balance'] ?? 0) > 0.01 ? 'text-danger' : 'text-muted' ?>">
                                ₹<?= number_format((float) ($credit['balance'] ?? 0), 2) ?>
                            </td>
                        </tr>
                        <tr><th>Created:</th><td class="small text-muted text-end"><?= !empty($credit['created_at']) ? date('d M Y, h:i A', strtotime($credit['created_at'])) : '-' ?></td></tr>
                        <tr><th>Created By:</th><td class="small text-muted text-end"><?= esc($credit['created_by_name'] ?? 'System / Zoho Sync') ?></td></tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?= view('vendor_credits/_transport_details_card', ['credit' => $credit]) ?>

    <!-- Line Items Card -->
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
    <div class="card card-outline card-secondary mb-3">
        <div class="card-header bg-light py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="card-title mb-0 fw-bold text-dark"><i class="fas fa-list me-2 text-primary"></i>Line Items</h5>
            <span class="badge bg-primary ms-auto">Total Quantity: <?= $vcTotalQty + 0 ?></span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive erp-table-wrap-visible">
                <table class="table table-bordered table-hover align-middle mb-0 erp-responsive-items-table">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;" class="text-center">#</th>
                            <th>Product / Description</th>
                            <th>HSN / SAC</th>
                            <th class="text-center">Quantity</th>
                            <th class="text-end">Rate (₹)</th>
                            <th class="text-center">GST %</th>
                            <th class="text-end">Tax (₹)</th>
                            <th class="text-end">Amount (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($credit['items'])): ?>
                            <?php foreach ($credit['items'] as $idx => $it): ?>
                                <tr>
                                    <td class="text-center text-muted erp-col-num" data-label="#"><?= $idx + 1 ?></td>
                                    <td class="erp-col-full" data-label="Product / Description">
                                        <div class="fw-semibold"><?= esc($it['product_name'] ?: $it['description']) ?></div>
                                        <?php if (!empty($it['product_name']) && !empty($it['description']) && $it['description'] !== $it['product_name']): ?>
                                            <div class="small text-muted"><?= esc($it['description']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="HSN / SAC"><?= esc($it['hsn_code'] ?: '-') ?></td>
                                    <td class="text-center" data-label="Quantity"><?= rtrim(rtrim(number_format((float) $it['quantity'], 2, '.', ''), '0'), '.') ?></td>
                                    <td class="text-end" data-label="Rate (₹)">₹<?= number_format((float) $it['rate'], 2) ?></td>
                                    <td class="text-center" data-label="GST %"><?= (float) $it['tax_percentage'] ?>%</td>
                                    <td class="text-end" data-label="Tax (₹)">₹<?= number_format((float) ($it['tax_amount'] ?? 0), 2) ?></td>
                                    <td class="text-end fw-bold erp-col-amount" data-label="Amount (₹)">₹<?= number_format((float) $it['amount'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td class="text-center text-muted">1</td>
                                <td>
                                    <div class="fw-semibold"><?= esc(!empty($credit['notes']) ? $credit['notes'] : 'Vendor Credit / Debit Adjustment') ?></div>
                                    <?php if (!empty($credit['bill_number'])): ?>
                                        <div class="small text-muted">Against Bill #<?= esc($credit['bill_number']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>-</td>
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

                            // Fallback for legacy/Zoho-imported rows whose header financial columns were 0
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
                            <th class="text-end fs-6 text-primary">₹<?= number_format((float) ($credit['amount'] ?? 0), 2) ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <?php if (!empty($credit['notes'])): ?>
    <div class="card card-outline card-secondary">
        <div class="card-header bg-light py-2">
            <h6 class="card-title mb-0 fw-bold text-dark"><i class="fas fa-sticky-note me-2 text-primary"></i>Notes</h6>
        </div>
        <div class="card-body py-2">
            <?= nl2br(esc($credit['notes'])) ?>
        </div>
    </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
