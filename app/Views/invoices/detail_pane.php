<!-- Invoice Detail Pane Content -->
<div class="invoice-detail-content">
    <!-- Invoice Actions Bar -->
    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <h4 class="mb-0 fw-bold text-dark"><i class="fas fa-file-invoice text-primary me-2"></i><?= esc($invoice['invoice_number']) ?></h4>
            <?php
            $statusColors = [
                'Draft'          => 'secondary',
                'Open'           => 'primary',
                'Paid'           => 'success',
                'Partially Paid' => 'info',
                'Overdue'        => 'danger',
                'Void'           => 'dark'
            ];
            $color = $statusColors[$invoice['status']] ?? 'secondary';
            ?>
            <span class="badge text-bg-<?= $color ?>"><?= esc($invoice['status']) ?></span>
            <?= function_exists('zoho_sync_badge') ? zoho_sync_badge('invoices', (int) $invoice['id']) : '' ?>
        </div>
        <div class="d-flex gap-2 align-items-center flex-wrap">
            <a href="<?= site_url('invoices/view/' . $invoice['id']) ?>?mode=single" class="btn btn-sm btn-outline-dark" title="Open Full Standalone Page">
                <i class="fas fa-external-link-alt me-1"></i> Full Page View
            </a>
            <?php if ($invoice['status'] == 'Draft' && can('invoice.edit')): ?>
                <a href="<?= site_url('invoices/mark-sent/' . $invoice['id']) ?>" class="btn btn-sm btn-success">
                    <i class="fas fa-paper-plane me-1"></i> Mark Sent
                </a>
            <?php endif; ?>
            <?php if ($invoice['status'] != 'Void' && $invoice['status'] != 'Paid' && can('invoice.edit')): ?>
                <a href="<?= site_url('invoices/edit/' . $invoice['id']) ?>" class="btn btn-sm btn-warning">
                    <i class="fas fa-edit me-1"></i> Edit
                </a>
            <?php endif; ?>
            <?php if ($invoice['balance'] > 0 && $invoice['status'] != 'Void' && can('invoice.edit')): ?>
                <a href="<?= site_url('invoices/payment/' . $invoice['id']) ?>" class="btn btn-sm btn-success">
                    <i class="fas fa-money-bill-wave me-1"></i> Payment
                </a>
            <?php endif; ?>
            <a href="<?= site_url('invoices/print/' . $invoice['id']) ?>" class="btn btn-sm btn-info text-white erp-print-modal">
                <i class="fas fa-print me-1"></i> Print
            </a>
            <?php if (can('invoice.edit')): ?>
                <form method="post" action="<?= site_url('invoices/send-whatsapp-invoice/' . $invoice['id']) ?>" class="d-inline" onsubmit="return confirm('Send Invoice details via Meta WhatsApp API to this customer?');">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-outline-success" title="Send Invoice via WhatsApp (No payment reminder)">
                        <i class="fab fa-whatsapp me-1"></i> WA Invoice
                    </button>
                </form>
                <?php if (!empty($invoice['waybill_number']) || !empty($invoice['transport_name'])): ?>
                    <form method="post" action="<?= site_url('invoices/send-whatsapp-dispatch/' . $invoice['id']) ?>" class="d-inline" onsubmit="return confirm('Send Dispatch / LR Tracking update via Meta WhatsApp API to this customer?');">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-outline-success" title="Send Dispatch / LR Tracking via WhatsApp">
                            <i class="fas fa-truck me-1"></i> WA Dispatch
                        </button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
            <?php if (can('invoice.create')): ?>
                <a href="<?= site_url('invoices/clone/' . $invoice['id']) ?>" class="btn btn-sm btn-outline-secondary" title="Clone Invoice">
                    <i class="fas fa-copy me-1"></i> Clone
                </a>
            <?php endif; ?>
            <?php if (!in_array($invoice['status'], ['Void', 'Draft'], true) && can('invoice.edit')): ?>
                <a href="<?= site_url('sales_returns/create?invoice_id=' . $invoice['id'] . '&customer_id=' . $invoice['customer_id']) ?>" class="btn btn-sm btn-outline-warning text-dark" title="Create Credit Note &amp; Apply to Invoice">
                    <i class="fas fa-undo me-1"></i> Credit Note
                </a>
            <?php endif; ?>
            <?php
            $ewbAction = $ewbState['action'] ?? 'generate';
            $ewbRecord = $ewbState['eway_bill'] ?? null;
            ?>
            <?php if ($ewbAction === 'view' && $ewbRecord && can('eway_bill.view')): ?>
                <?php
                $ewbUrl = !empty($ewbRecord['id'])
                    ? site_url('eway_bills/view/' . $ewbRecord['id'])
                    : site_url('eway_bills?search=' . urlencode((string) ($ewbRecord['ewaybill_number'] ?? '')));
                ?>
                <a href="<?= $ewbUrl ?>" class="btn btn-sm btn-outline-success" title="View e-Way Bill<?= !empty($ewbRecord['ewaybill_number']) ? ' #' . esc($ewbRecord['ewaybill_number']) : '' ?>">
                    <i class="fas fa-truck me-1"></i> View e-Way Bill
                </a>
            <?php endif; ?>
            <?php if (can('invoice.edit')): ?>
                <button type="button"
                        class="btn btn-sm btn-outline-info text-dark fw-semibold btn-pull-zoho-ewb"
                        data-invoice-id="<?= (int) $invoice['id'] ?>"
                        data-url="<?= site_url('invoices/pull-ewaybill/' . $invoice['id']) ?>"
                        data-csrf-name="<?= csrf_token() ?>"
                        data-csrf-hash="<?= csrf_hash() ?>"
                        title="Pull e-Way Bill from Zoho Books">
                    <i class="fas fa-cloud-download-alt me-1"></i> Pull e-Way Bill from Zoho
                </button>
            <?php endif; ?>
            <?php if (can('invoice.delete')): ?>
                <button type="button" class="btn btn-sm btn-danger" title="Delete Invoice"
                    data-erp-delete-check="<?= site_url('invoices/delete-check/' . $invoice['id']) ?>"
                    data-erp-delete-url="<?= site_url('invoices/delete/' . $invoice['id']) ?>">
                    <i class="fas fa-trash me-1"></i> Delete
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Overview Details Cards -->
    <div class="row g-3 mb-3">
        <!-- Column 1: Invoice Details -->
        <div class="col-lg-4">
            <div class="card card-outline card-primary h-100 shadow-none border">
                <div class="card-header py-2 text-white" style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%) !important;">
                    <h6 class="card-title m-0 fw-bold text-white"><i class="fas fa-user me-1"></i> Customer & Invoice Details</h6>
                </div>
                <div class="card-body p-2">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <th class="text-muted" width="42%">Customer:</th>
                            <td class="fw-bold text-dark">
                                <?php if (!empty($invoice['customer_id'])): ?>
                                    <a href="<?= site_url('customers/view/' . $invoice['customer_id']) ?>" class="text-decoration-none text-primary" title="View Customer Details">
                                        <?= esc($invoice['customer_name']) ?> <i class="fas fa-external-link-alt small ms-1" style="font-size: 0.72rem;"></i>
                                    </a>
                                <?php else: ?>
                                    <?= esc($invoice['customer_name']) ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php if (!empty($invoice['customer_state'])): ?>
                            <tr><th class="text-muted">Place of Supply:</th><td><?= esc($invoice['customer_state']) ?></td></tr>
                        <?php endif; ?>
                        <tr><th class="text-muted">Invoice Date:</th><td class="fw-semibold"><?= date('d/m/Y', strtotime($invoice['invoice_date'])) ?></td></tr>
                        <tr><th class="text-muted">Due Date:</th><td class="fw-semibold"><?= date('d/m/Y', strtotime($invoice['due_date'])) ?></td></tr>
                        <tr><th class="text-muted">P.O Number:</th><td><?= esc($invoice['reference_number']) ?: '-' ?></td></tr>
                        <tr><th class="text-muted">P.O Date:</th><td><?= $invoice['po_date'] ? date('d/m/Y', strtotime($invoice['po_date'])) : '-' ?></td></tr>
                        <?php if (!empty($invoice['so_number'])): ?>
                            <tr><th class="text-muted">SO Number:</th><td>
                                <?php if (!empty($linked_sales_order)): ?>
                                    <a href="<?= site_url('sales_orders/view/' . $linked_sales_order['id']) ?>" class="badge bg-primary text-decoration-none">
                                        <i class="fas fa-shopping-cart me-1"></i> <?= esc($invoice['so_number']) ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-primary fw-bold"><?= esc($invoice['so_number']) ?></span>
                                <?php endif; ?>
                            </td></tr>
                        <?php endif; ?>
                        <?php if (!empty($invoice['so_date'])): ?>
                            <tr><th class="text-muted">SO Date:</th><td><?= date('d/m/Y', strtotime($invoice['so_date'])) ?></td></tr>
                        <?php endif; ?>
                        <?php if (!empty($linked_quotation)): ?>
                            <tr><th class="text-muted">Source Quote:</th><td>
                                <a href="<?= site_url('quotations/view/' . $linked_quotation['id']) ?>" class="badge bg-info text-decoration-none">
                                    <i class="fas fa-file-invoice me-1"></i> <?= esc($linked_quotation['quotation_number']) ?>
                                </a>
                            </td></tr>
                        <?php endif; ?>
                        <?php if (!empty($invoice['selection_type'])): ?>
                            <tr><th class="text-muted">Selection:</th><td><span class="badge bg-secondary"><?= esc($invoice['selection_type']) ?></span></td></tr>
                        <?php endif; ?>
                        <?php if (!empty($agent)): ?>
                            <tr><th class="text-muted">Agent:</th><td><?= esc($agent['agent_name']) ?></td></tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>

        <!-- Column 2: Waybill Details -->
        <div class="col-lg-4">
            <div class="card card-outline card-success h-100 shadow-none border">
                <div class="card-header py-2 text-white" style="background: linear-gradient(135deg, #0f766e 0%, #0d9488 100%) !important;">
                    <h6 class="card-title m-0 fw-bold text-white"><i class="fas fa-truck me-1"></i> Waybill Details</h6>
                </div>
                <div class="card-body p-2">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><th class="text-muted" width="42%">Transport:</th><td><?= esc($invoice['transport_name']) ?: '-' ?></td></tr>
                        <?php $wbUrl = \App\Models\TransportModel::resolveTrackingUrl($invoice['transport_name'] ?? '', $invoice['waybill_number'] ?? ''); ?>
                        <tr><th class="text-muted">Waybill / LR:</th><td><?php if ($wbUrl): ?><a href="<?= esc($wbUrl) ?>" target="_blank" rel="noopener noreferrer" class="fw-semibold text-decoration-none"><?= esc($invoice['waybill_number']) ?> <i class="fas fa-external-link-alt fa-xs ms-1"></i></a><?php else: ?><?= esc($invoice['waybill_number']) ?: '-' ?><?php endif; ?><?php if (!empty($invoice['waybill_number'])): ?><button type="button" class="btn btn-sm btn-link text-secondary p-0 ms-2 copy-tracking-btn" data-copy="<?= esc($invoice['waybill_number']) ?>" title="Copy Waybill / LR #"><i class="far fa-copy"></i></button><?php endif; ?></td></tr>
                        <tr><th class="text-muted">Waybill Date:</th><td><?= $invoice['waybill_date'] ? date('d/m/Y', strtotime($invoice['waybill_date'])) : '-' ?></td></tr>
                        <tr>
                            <th class="text-muted">e-Way Bill No:</th>
                            <td>
                                <?php if (!empty($invoice['ewaybill_number'])): ?>
                                    <span class="badge bg-success font-monospace">
                                        <i class="fas fa-truck-loading me-1"></i><?= esc($invoice['ewaybill_number']) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th class="text-muted">Delivery:</th>
                            <td>
                                <?php
                                $delStatusColors = [
                                    'Pending'    => 'secondary',
                                    'Booked'     => 'info',
                                    'In Transit' => 'primary',
                                    'Delivered'  => 'success',
                                    'Cancelled'  => 'danger'
                                ];
                                $delColor = $delStatusColors[$invoice['delivery_status']] ?? 'secondary';
                                ?>
                                <span class="badge bg-<?= $delColor ?>"><?= esc($invoice['delivery_status']) ?></span>
                            </td>
                        </tr>
                        <tr>
                            <th class="text-muted">Delivery Date:</th>
                            <td>
                                <?php if (!empty($invoice['delivered_date'])): ?>
                                    <?= date('d/m/Y', strtotime($invoice['delivered_date'])) ?>
                                    <?php if (!empty($invoice['waybill_date'])): ?>
                                        <?php
                                        $wbDiff = (new \DateTime(date('Y-m-d', strtotime($invoice['waybill_date']))))->diff(new \DateTime(date('Y-m-d', strtotime($invoice['delivered_date']))));
                                        if (!$wbDiff->invert):
                                            $wbDays = (int) $wbDiff->days;
                                        ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle ms-1">
                                                <?= $wbDays === 0 ? 'Same day' : ($wbDays === 1 ? '1 day' : $wbDays . ' days') ?>
                                            </span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php if (!empty($invoice['waybill_image'])): ?>
                            <tr>
                                <th class="text-muted">Waybill Img:</th>
                                <td>
                                    <a href="<?= base_url('uploads/waybills/' . rawurlencode($invoice['waybill_image'])) ?>" class="erp-img-view" data-img-title="Waybill Image">
                                        <img src="<?= base_url('uploads/waybills/' . rawurlencode($invoice['waybill_image'])) ?>" alt="Waybill" style="max-width: 110px; cursor: pointer;" class="img-thumbnail">
                                    </a>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>

        <!-- Column 3: Invoice Doc Details -->
        <div class="col-lg-4">
            <div class="card card-outline card-info h-100 shadow-none border">
                <div class="card-header py-2 text-white" style="background: linear-gradient(135deg, #9d174d 0%, #db2777 100%) !important;">
                    <h6 class="card-title m-0 fw-bold text-white"><i class="fas fa-file-contract me-1"></i> Invoice Doc Details</h6>
                </div>
                <div class="card-body p-2">
                    <?php
                    $docStatusColors = [
                        'Pending'    => 'secondary',
                        'Dispatched' => 'primary',
                        'Delivered'  => 'success',
                        'Returned'   => 'danger',
                        'Not Needed' => 'dark',
                    ];
                    $docStatus = $invoice['doc_status'] ?? 'Pending';
                    $docColor  = $docStatusColors[$docStatus] ?? 'secondary';
                    ?>
                    <table class="table table-sm table-borderless mb-0">
                        <tr><th class="text-muted" width="42%">Doc Courier:</th><td><?= !empty($invoice['doc_courier_name']) ? esc($invoice['doc_courier_name']) : '-' ?></td></tr>
                        <?php $docUrl = \App\Models\TransportModel::resolveTrackingUrl($invoice['doc_courier_name'] ?? '', $invoice['doc_tracking_number'] ?? ''); ?>
                        <tr><th class="text-muted">Doc Track #:</th><td class="fw-semibold"><?php if ($docUrl): ?><a href="<?= esc($docUrl) ?>" target="_blank" rel="noopener noreferrer" class="text-decoration-none"><?= esc($invoice['doc_tracking_number']) ?> <i class="fas fa-external-link-alt fa-xs ms-1"></i></a><?php else: ?><?= !empty($invoice['doc_tracking_number']) ? esc($invoice['doc_tracking_number']) : '-' ?><?php endif; ?><?php if (!empty($invoice['doc_tracking_number'])): ?><button type="button" class="btn btn-sm btn-link text-secondary p-0 ms-2 copy-tracking-btn" data-copy="<?= esc($invoice['doc_tracking_number']) ?>" title="Copy Doc Tracking #"><i class="far fa-copy"></i></button><?php endif; ?></td></tr>
                        <tr><th class="text-muted">Dispatched:</th><td><?= !empty($invoice['doc_dispatched_date']) ? date('d/m/Y', strtotime($invoice['doc_dispatched_date'])) : '-' ?></td></tr>
                        <tr>
                            <th class="text-muted">Doc Status:</th>
                            <td>
                                <span class="badge bg-<?= $docColor ?>"><?= esc($docStatus) ?></span>
                            </td>
                        </tr>
                        <tr>
                            <th class="text-muted">Doc Delivery Date:</th>
                            <td>
                                <?php if (!empty($invoice['doc_received_date'])): ?>
                                    <?= date('d/m/Y', strtotime($invoice['doc_received_date'])) ?>
                                    <?php if (!empty($invoice['doc_dispatched_date'])): ?>
                                        <?php
                                        $docDiff = (new \DateTime(date('Y-m-d', strtotime($invoice['doc_dispatched_date']))))->diff(new \DateTime(date('Y-m-d', strtotime($invoice['doc_received_date']))));
                                        if (!$docDiff->invert):
                                            $docDays = (int) $docDiff->days;
                                        ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle ms-1">
                                                <?= $docDays === 0 ? 'Same day' : ($docDays === 1 ? '1 day' : $docDays . ' days') ?>
                                            </span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php if (!empty($invoice['doc_image'])): ?>
                            <tr>
                                <th class="text-muted">Doc LR Img:</th>
                                <td>
                                    <a href="<?= base_url('uploads/doc_tracking/' . rawurlencode($invoice['doc_image'])) ?>" class="erp-img-view" data-img-title="Doc LR Image">
                                        <img src="<?= base_url('uploads/doc_tracking/' . rawurlencode($invoice['doc_image'])) ?>" alt="Doc LR Image" style="max-width: 110px; cursor: pointer;" class="img-thumbnail">
                                    </a>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?= view('invoices/_gst_address_details_card', ['invoice' => $invoice]) ?>

    <?= view('invoices/_transport_details_card', ['invoice' => $invoice]) ?>

    <!-- Line Items Table -->
    <?php
    $totalQty = 0.0;
    foreach (($invoice['items'] ?? []) as $it) {
        $totalQty += (float) ($it['quantity'] ?? 0);
    }
    ?>
    <div class="card card-outline card-secondary mb-3 shadow-none border">
        <div class="card-header py-2 text-white d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #5b21b6 0%, #7c3aed 100%) !important;">
            <h6 class="card-title m-0 fw-bold text-white"><i class="fas fa-boxes me-1"></i> Line Items (<?= count($invoice['items'] ?? []) ?>)</h6>
            <span class="badge bg-light text-dark">Total Qty: <?= $totalQty + 0 ?></span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th width="4%">#</th>
                            <th width="38%">Item & Description</th>
                            <th>HSN Code</th>
                            <th class="text-center">Qty</th>
                            <th class="text-end">Rate</th>
                            <th class="text-center">GST %</th>
                            <th class="text-end">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (($invoice['items'] ?? []) as $index => $item): ?>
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
                                <td class="text-end">₹<?= number_format($item['rate'], 2) ?></td>
                                <td class="text-center"><span class="badge bg-light text-dark border"><?= $item['tax_percentage'] + 0 ?>%</span></td>
                                <td class="text-end fw-bold">₹<?= number_format($item['amount'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-secondary">
                        <tr>
                            <td colspan="3" class="text-end fw-bold">Total Qty:</td>
                            <td class="text-center fw-bold"><?= $totalQty + 0 ?></td>
                            <td colspan="2" class="text-end fw-bold">Subtotal:</td>
                            <td class="text-end fw-bold">₹<?= number_format($invoice['subtotal'], 2) ?></td>
                        </tr>
                        
                        <?php $actualDiscount = ($invoice['discount_amount'] > 0) ? (($invoice['discount_type'] == 'Percentage') ? ($invoice['subtotal'] * $invoice['discount_amount'] / 100) : $invoice['discount_amount']) : 0; ?>
                        <?php if ($invoice['discount_amount'] > 0): ?>
                            <tr>
                                <td colspan="6" class="text-end text-danger">Discount (<?= $invoice['discount_type'] == 'Percentage' ? ($invoice['discount_amount']+0).'%' : 'Fixed' ?>):</td>
                                <td class="text-end text-danger fw-bold">-₹<?= number_format($actualDiscount, 2) ?></td>
                            </tr>
                        <?php endif; ?>
                        <tr>
                            <td colspan="6" class="text-end fw-bold">Total Taxable Amount:</td>
                            <td class="text-end fw-bold">₹<?= number_format(max(0, (float)$invoice['subtotal'] - (float)$actualDiscount), 2) ?></td>
                        </tr>

                        <?php
                        $cgstGroups = [];
                        $sgstGroups = [];
                        $igstGroups = [];
                        
                        $grossSubtotal = (float)$invoice['subtotal'];
                        $discVal = 0;
                        if ($invoice['discount_amount'] > 0) {
                            $discVal = ($invoice['discount_type'] == 'Percentage') ? ($grossSubtotal * (float)$invoice['discount_amount'] / 100) : (float)$invoice['discount_amount'];
                        }

                        foreach ($invoice['items'] as $item) {
                            $rate = (float)$item['tax_percentage'];
                            if ($rate > 0) {
                                $itemGross = (float)$item['quantity'] * (float)$item['rate'];
                                $itemDiscount = ($grossSubtotal > 0) ? ($itemGross / $grossSubtotal * $discVal) : 0;
                                $taxableVal = $itemGross - $itemDiscount;
                                
                                $taxAmt = ($taxableVal * $rate) / 100;
                                
                                if (!empty($invoice['is_inter_state'])) {
                                    if (!isset($igstGroups["$rate"])) $igstGroups["$rate"] = 0;
                                    $igstGroups["$rate"] += $taxAmt;
                                } else {
                                    $halfRate = $rate / 2;
                                    $halfTax = $taxAmt / 2;
                                    if (!isset($cgstGroups["$halfRate"])) $cgstGroups["$halfRate"] = 0;
                                    if (!isset($sgstGroups["$halfRate"])) $sgstGroups["$halfRate"] = 0;
                                    $cgstGroups["$halfRate"] += $halfTax;
                                    $sgstGroups["$halfRate"] += $halfTax;
                                }
                            }
                        }
                        ksort($cgstGroups);
                        ksort($sgstGroups);
                        ksort($igstGroups);
                        ?>

                        <?php if ($invoice['is_inter_state']): ?>
                            <?php foreach($igstGroups as $r => $amt): ?>
                                <tr><td colspan="6" class="text-end">IGST (<?= $r+0 ?>%):</td><td class="text-end">₹<?= number_format($amt, 2) ?></td></tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <?php foreach($cgstGroups as $r => $amt): ?>
                                <tr><td colspan="6" class="text-end">CGST (<?= $r+0 ?>%):</td><td class="text-end">₹<?= number_format($amt, 2) ?></td></tr>
                            <?php endforeach; ?>
                            
                            <?php foreach($sgstGroups as $r => $amt): ?>
                                <tr><td colspan="6" class="text-end">SGST (<?= $r+0 ?>%):</td><td class="text-end">₹<?= number_format($amt, 2) ?></td></tr>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <?php if ($invoice['shipping_charge'] > 0): ?>
                            <tr><td colspan="6" class="text-end">Shipping Charges:</td><td class="text-end">₹<?= number_format($invoice['shipping_charge'], 2) ?></td></tr>
                        <?php endif; ?>

                        <?php if (!empty($invoice['adjustment_amount']) && (float) $invoice['adjustment_amount'] != 0): ?>
                            <tr><td colspan="6" class="text-end"><?= esc(!empty($invoice['adjustment_label']) ? $invoice['adjustment_label'] : 'Adjustment') ?>:</td><td class="text-end">₹<?= number_format((float) $invoice['adjustment_amount'], 2) ?></td></tr>
                        <?php endif; ?>
                        <?php if ($invoice['roundoff_amount'] != 0): ?>
                            <tr><td colspan="6" class="text-end">Roundoff:</td><td class="text-end">₹<?= number_format($invoice['roundoff_amount'], 2) ?></td></tr>
                        <?php endif; ?>

                        <tr class="table-primary"><td colspan="6" class="text-end fw-bold fs-5">Total:</td><td class="text-end fw-bold fs-5">₹<?= number_format($invoice['total_amount'], 2) ?></td></tr>
                        <?php 
                        $totalCredits = !empty($invoice['credit_notes']) ? array_sum(array_column($invoice['credit_notes'], 'total_amount')) : 0;
                        $totalReceipts = !empty($invoice['payments']) ? array_sum(array_column($invoice['payments'], 'amount')) : 0;
                        ?>
                        <?php if ($totalReceipts > 0): ?>
                            <tr class="table-light"><td colspan="6" class="text-end">Payments Received:</td><td class="text-end text-success fw-semibold">₹<?= number_format($totalReceipts, 2) ?></td></tr>
                        <?php endif; ?>
                        <?php if ($totalCredits > 0): ?>
                            <tr class="table-light"><td colspan="6" class="text-end">Credits Applied (CN):</td><td class="text-end text-danger fw-semibold">₹<?= number_format($totalCredits, 2) ?></td></tr>
                        <?php endif; ?>
                        <tr class="table-warning"><td colspan="6" class="text-end fw-bold">Balance Due:</td><td class="text-end fw-bold text-danger">₹<?= number_format($invoice['balance'], 2) ?></td></tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- Receipts / Payments -->
    <?php if (!empty($invoice['payments'])): ?>
        <div class="card card-outline card-success mb-3 shadow-none border">
            <div class="card-header py-2 text-white d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #be185d 0%, #e11d48 100%) !important;">
                <h6 class="card-title m-0 fw-bold text-white"><i class="fas fa-receipt me-1"></i> Receipts & Payments (<?= count($invoice['payments']) ?>)</h6>
                <span class="badge bg-light text-success fw-bold small">
                    ₹<?= number_format(array_sum(array_column($invoice['payments'], 'amount')), 2) ?>
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Receipt #</th>
                                <th>Date</th>
                                <th>Mode</th>
                                <th class="text-end">Amount</th>
                                <th class="text-end">Deductions</th>
                                <th class="text-end">Total Settled</th>
                                <th>Reference</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($invoice['payments'] as $payment): ?>
                                <tr>
                                    <td class="fw-bold">
                                        <a href="<?= site_url('invoice_payments/view/' . $payment['id']) ?>" class="text-primary text-decoration-none">
                                            <?= esc($payment['payment_number']) ?>
                                        </a>
                                    </td>
                                    <td><?= date('d/m/Y', strtotime($payment['payment_date'])) ?></td>
                                    <td><span class="badge bg-light text-dark border"><?= esc($payment['payment_mode']) ?></span></td>
                                    <td class="text-end fw-semibold">₹<?= number_format($payment['amount'], 2) ?></td>
                                    <td class="text-end text-danger">
                                        <?php 
                                        $ded = ($payment['discount_amount'] ?? 0) + ($payment['mahimai_amount'] ?? 0) + ($payment['postal_charges'] ?? 0);
                                        echo ($ded > 0) ? '₹' . number_format($ded, 2) : '-';
                                        ?>
                                    </td>
                                    <td class="text-end fw-bold text-success">₹<?= number_format($payment['amount'] + $ded, 2) ?></td>
                                    <td><?= esc($payment['reference_number']) ?: '-' ?></td>
                                    <td class="text-center">
                                        <a href="<?= site_url('invoice_payments/view/' . $payment['id']) ?>" class="btn btn-xs btn-outline-primary py-0 px-1" title="View Receipt" target="_blank">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Credit Notes / Returns -->
    <?php if (!empty($invoice['credit_notes'])): ?>
        <div class="card card-outline card-warning mb-3 shadow-none border">
            <div class="card-header py-2 text-white d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #92400e 0%, #d97706 100%) !important;">
                <h6 class="card-title m-0 fw-bold text-white"><i class="fas fa-undo me-1"></i> Credit Notes / Returns (<?= count($invoice['credit_notes']) ?>)</h6>
                <span class="badge bg-light text-dark fw-bold small">
                    ₹<?= number_format(array_sum(array_column($invoice['credit_notes'], 'total_amount')), 2) ?>
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Credit Note #</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th class="text-end">Total Credited</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($invoice['credit_notes'] as $cn): ?>
                                <tr>
                                    <td class="fw-bold">
                                        <a href="<?= site_url('sales_returns/view/' . $cn['id']) ?>?mode=single" class="text-primary text-decoration-none">
                                            <?= esc($cn['return_number']) ?>
                                        </a>
                                    </td>
                                    <td><?= date('d/m/Y', strtotime($cn['return_date'])) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $cn['status'] == 'Closed' ? 'success' : ($cn['status'] == 'Void' ? 'danger' : 'warning text-dark') ?>" style="font-size: 0.65rem;">
                                            <?= esc($cn['status']) ?>
                                        </span>
                                    </td>
                                    <td class="text-end fw-bold text-danger">₹<?= number_format($cn['total_amount'], 2) ?></td>
                                    <td class="text-center">
                                        <a href="<?= site_url('sales_returns/view/' . $cn['id']) ?>?mode=single" class="btn btn-xs btn-outline-primary py-0 px-1" title="View Credit Note" target="_blank">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Notes & Terms -->
    <?php if (!empty($invoice['notes']) || !empty($invoice['terms'])): ?>
        <div class="row g-2 mb-3">
            <?php if (!empty($invoice['notes'])): ?>
                <div class="col-md-6">
                    <div class="p-2 border rounded bg-light">
                        <strong class="small text-muted text-uppercase d-block mb-1">Notes:</strong>
                        <div class="small"><?= nl2br(esc((string) $invoice['notes'])) ?></div>
                    </div>
                </div>
            <?php endif; ?>
            <?php if (!empty($invoice['terms'])): ?>
                <div class="col-md-6">
                    <div class="p-2 border rounded bg-light">
                        <strong class="small text-muted text-uppercase d-block mb-1">Terms:</strong>
                        <div class="small"><?= nl2br(esc((string) $invoice['terms'])) ?></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

