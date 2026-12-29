<?= $this->extend('layouts/master') ?>

<?= $this->section('content') ?>
<div class="container-fluid">
    <div class="row mb-2 align-items-center">
        <div class="col-12 col-sm-6">
            <h1 class="m-0 text-dark fs-4 fs-sm-3"><?= $title ?></h1>
        </div>
        <div class="col-sm-6 d-none d-sm-block">
            <ol class="breadcrumb float-sm-end mb-0">
                <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= base_url('invoices') ?>">Invoices</a></li>
                <li class="breadcrumb-item active">View</li>
            </ol>
        </div>
    </div>

    <!-- Mobile Quick Summary Banner -->
    <div class="erp-mobile-list mb-3">
        <div class="erp-mobile-card mb-0" style="cursor: default;">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div style="min-width: 0; flex: 1 1 auto;">
                    <div class="fw-bold text-primary"><?= esc($invoice['invoice_number']) ?></div>
                    <div class="fw-semibold text-dark mt-1" style="white-space: normal; word-break: break-word;">
                        <?php if (!empty($invoice['customer_id'])): ?>
                            <a href="<?= site_url('customers/view/' . $invoice['customer_id']) ?>" class="text-decoration-none text-dark">
                                <?= esc($invoice['customer_name']) ?> <i class="fas fa-external-link-alt small text-primary ms-1"></i>
                            </a>
                        <?php else: ?>
                            <?= esc($invoice['customer_name']) ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="text-end" style="flex: 0 0 auto;">
                    <?php
                    $statusColorsTop = [
                        'Draft' => 'secondary',
                        'Open' => 'primary',
                        'Paid' => 'success',
                        'Partially Paid' => 'info',
                        'Overdue' => 'danger',
                        'Void' => 'dark'
                    ];
                    $topColor = $statusColorsTop[$invoice['status']] ?? 'secondary';
                    ?>
                    <span class="badge text-bg-<?= $topColor ?>"><?= esc($invoice['status']) ?></span>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-center gap-2 mt-2 pt-2 border-top">
                <div>
                    <div class="text-muted small">Total: <strong class="text-dark">₹<?= format_inr((float)$invoice['total_amount']) ?></strong></div>
                    <div class="text-muted small">Date: <?= date('d/m/Y', strtotime($invoice['invoice_date'])) ?></div>
                </div>
                <div class="text-end">
                    <div class="small text-muted">Balance Due</div>
                    <div class="fw-bold <?= $invoice['balance'] > 0 ? 'text-danger' : 'text-success' ?>">
                        ₹<?= format_inr((float)$invoice['balance']) ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Invoice Header -->
    <div class="card card-outline card-primary">
        <div class="card-header text-white d-flex flex-wrap justify-content-between align-items-center gap-2" style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%) !important;">
            <h3 class="card-title text-white fw-bold mb-0"><i class="fas fa-file-invoice-dollar me-2"></i>Invoice Information</h3>
            <div class="card-tools d-flex flex-wrap gap-2 align-items-center ms-auto">
                <?php if (empty($is_single)): ?>
                    <a href="<?= site_url('invoices/view/' . $invoice['id']) ?>?mode=single" class="btn btn-sm btn-light border fw-semibold shadow-sm text-dark d-none d-lg-inline-flex align-items-center" title="View Full Standalone Page">
                        <i class="fas fa-expand me-1 text-primary"></i> Full Page View
                    </a>
                <?php else: ?>
                    <a href="<?= site_url('invoices') ?>" class="btn btn-sm btn-light border fw-semibold shadow-sm text-dark d-none d-lg-inline-flex align-items-center" title="Back to Split Invoices View">
                        <i class="fas fa-columns me-1 text-primary"></i> Split View
                    </a>
                <?php endif; ?>
                <?php if ($invoice['status'] == 'Draft' && can('invoice.edit')): ?>
                    <a href="<?= site_url('invoices/mark-sent/' . $invoice['id']) ?>" class="btn btn-sm btn-success">
                        <i class="fas fa-paper-plane me-1"></i> Mark as Sent
                    </a>
                <?php endif; ?>
                <?php if ($invoice['status'] != 'Void' && $invoice['status'] != 'Paid' && can('invoice.edit')): ?>
                    <a href="<?= site_url('invoices/edit/' . $invoice['id']) ?>" class="btn btn-sm btn-warning">
                        <i class="fas fa-edit me-1"></i> Edit
                    </a>
                <?php endif; ?>
                <?php if ($invoice['balance'] > 0 && $invoice['status'] != 'Void' && can('invoice.edit')): ?>
                    <a href="<?= site_url('invoices/payment/' . $invoice['id']) ?>" class="btn btn-sm btn-success">
                        <i class="fas fa-money-bill me-1"></i> Record Payment
                    </a>
                <?php endif; ?>
                <a href="<?= site_url('invoices/print/' . $invoice['id']) ?>" class="btn btn-sm btn-info text-white erp-print-modal">
                    <i class="fas fa-print me-1"></i> Print
                </a>
                <?php if (can('invoice.edit')): ?>
                    <form method="post" action="<?= site_url('invoices/send-whatsapp-invoice/' . $invoice['id']) ?>" class="d-inline" onsubmit="return confirm('Send Invoice details via Meta WhatsApp API to this customer?');">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-success" title="Send Invoice via WhatsApp (No payment reminder)">
                            <i class="fab fa-whatsapp me-1"></i> WA Invoice
                        </button>
                    </form>
                    <?php if (!empty($invoice['waybill_number']) || !empty($invoice['transport_name'])): ?>
                        <form method="post" action="<?= site_url('invoices/send-whatsapp-dispatch/' . $invoice['id']) ?>" class="d-inline" onsubmit="return confirm('Send Dispatch / LR Tracking update via Meta WhatsApp API to this customer?');">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm btn-outline-light fw-semibold" title="Send Dispatch / LR Tracking via WhatsApp">
                                <i class="fab fa-whatsapp me-1"></i> WA Dispatch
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
                    <a href="<?= site_url('sales_returns/create?invoice_id=' . $invoice['id'] . '&customer_id=' . $invoice['customer_id']) ?>" class="btn btn-sm btn-light border fw-semibold text-dark" title="Create Credit Note &amp; Apply to Invoice">
                        <i class="fas fa-undo me-1 text-warning"></i> Credit Note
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
                    <form method="post" action="<?= site_url('invoices/pull-ewaybill/' . $invoice['id']) ?>" class="d-inline">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-light border fw-semibold text-primary" title="Pull e-Way Bill from Zoho Books">
                            <i class="fas fa-cloud-download-alt me-1"></i> Pull e-Way Bill from Zoho
                        </button>
                    </form>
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
        <div class="card-body">
            <div class="row g-3">
                <!-- Column 1: Invoice Details -->
                <div class="col-lg-4">
                    <h6 class="text-primary border-bottom pb-1 mb-2 fw-bold">Invoice Details</h6>
                    <table class="table table-sm mb-0">
                                <tr><th width="42%">Invoice Number:</th><td class="fw-bold"><?= esc($invoice['invoice_number']) ?></td></tr>
                                <tr>
                                    <th>Customer:</th>
                                    <td>
                                        <?php if (!empty($invoice['customer_id'])): ?>
                                            <a href="<?= site_url('customers/view/' . $invoice['customer_id']) ?>" class="text-decoration-none text-primary fw-bold" title="View Customer Details">
                                                <?= esc($invoice['customer_name']) ?> <i class="fas fa-external-link-alt small ms-1" style="font-size: 0.75rem;"></i>
                                            </a>
                                        <?php else: ?>
                                            <span class="fw-bold"><?= esc($invoice['customer_name']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr><th>Invoice Date:</th><td><?= date('d/m/Y', strtotime($invoice['invoice_date'])) ?></td></tr>
                                <tr><th>Due Date:</th><td><?= date('d/m/Y', strtotime($invoice['due_date'])) ?></td></tr>
                                <tr><th>P.O number:</th><td><?= esc($invoice['reference_number']) ?: '-' ?></td></tr>
                                <tr><th>P.O Date:</th><td><?= $invoice['po_date'] ? date('d/m/Y', strtotime($invoice['po_date'])) : '-' ?></td></tr>
                                <tr><th>Status:</th>
                                    <td>
                                        <?php
                                        $statusColors = [
                                            'Draft' => 'secondary',
                                            'Open' => 'primary',
                                            'Paid' => 'success',
                                            'Partially Paid' => 'info',
                                            'Overdue' => 'danger',
                                            'Void' => 'dark'
                                        ];
                                        $color = $statusColors[$invoice['status']] ?? 'secondary';
                                        ?>
                                        <span class="badge text-bg-<?= $color ?>"><?= $invoice['status'] ?></span>
                                        <?= function_exists('zoho_sync_badge') ? zoho_sync_badge('invoices', (int) $invoice['id']) : '' ?>
                                    </td>
                                </tr>
                                <?php if (!empty($invoice['so_number'])): ?>
                                    <tr><th>SO Number:</th><td>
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
                                    <tr><th>SO Date:</th><td><?= date('d/m/Y', strtotime($invoice['so_date'])) ?></td></tr>
                                <?php endif; ?>
                                <?php if (!empty($linked_quotation)): ?>
                                    <tr><th>Source Quotation:</th><td>
                                        <a href="<?= site_url('quotations/view/' . $linked_quotation['id']) ?>" class="badge bg-info text-decoration-none">
                                            <i class="fas fa-file-invoice me-1"></i> <?= esc($linked_quotation['quotation_number']) ?>
                                        </a>
                                    </td></tr>
                                <?php endif; ?>
                                <?php if (!empty($invoice['selection_type'])): ?>
                                    <tr><th>Selection Type:</th><td><span class="badge bg-secondary"><?= esc($invoice['selection_type']) ?></span></td></tr>
                                <?php endif; ?>
                            </table>
                        </div>
                        <!-- Column 2: Waybill Details -->
                        <div class="col-lg-4">
                            <h6 class="text-primary border-bottom pb-1 mb-2 fw-bold">Waybill Details</h6>
                            <table class="table table-sm mb-0">
                                <tr><th width="42%">Transport:</th><td><?= esc($invoice['transport_name']) ?: '-' ?></td></tr>
                                <?php $wbUrl = \App\Models\TransportModel::resolveTrackingUrl($invoice['transport_name'] ?? '', $invoice['waybill_number'] ?? ''); ?>
                                <tr><th>Waybill / LR:</th><td><?php if ($wbUrl): ?><a href="<?= esc($wbUrl) ?>" target="_blank" rel="noopener noreferrer" class="fw-semibold text-decoration-none"><?= esc($invoice['waybill_number']) ?> <i class="fas fa-external-link-alt fa-xs ms-1"></i></a><?php else: ?><?= esc($invoice['waybill_number']) ?: '-' ?><?php endif; ?><?php if (!empty($invoice['waybill_number'])): ?><button type="button" class="btn btn-sm btn-link text-secondary p-0 ms-2 copy-tracking-btn" data-copy="<?= esc($invoice['waybill_number']) ?>" title="Copy Waybill / LR #"><i class="far fa-copy"></i></button><?php endif; ?></td></tr>
                                <tr><th>Waybill Date:</th><td><?= $invoice['waybill_date'] ? date('d/m/Y', strtotime($invoice['waybill_date'])) : '-' ?></td></tr>
                                <tr>
                                    <th>e-Way Bill No:</th>
                                    <td>
                                        <?php if (!empty($invoice['ewaybill_number'])): ?>
                                            <span class="badge bg-success font-monospace fs-6">
                                                <i class="fas fa-truck-loading me-1"></i><?= esc($invoice['ewaybill_number']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr><th>No. of Bales:</th><td><?= esc($invoice['bales_count'] ?? ($invoice['packages_count'] ?? '')) !== '' ? esc($invoice['bales_count'] ?? $invoice['packages_count']) : '-' ?></td></tr>
                                <tr>
                                    <th>Delivery Status:</th>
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
                                    <th>Delivery Date:</th>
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
                                <?php if ($invoice['waybill_image']): ?>
                                    <tr>
                                        <th>Waybill Image:</th>
                                        <td>
                                            <a href="<?= base_url('uploads/waybills/' . rawurlencode($invoice['waybill_image'])) ?>" class="erp-img-view" data-img-title="Waybill Image">
                                                <img src="<?= base_url('uploads/waybills/' . rawurlencode($invoice['waybill_image'])) ?>" alt="Waybill" style="max-width: 150px; cursor: pointer;" class="img-thumbnail">
                                            </a>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </table>
                        </div>

                <!-- Column 3: Invoice Doc Details -->
                <div class="col-lg-4">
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
                    <h6 class="text-primary border-bottom pb-1 mb-2 fw-bold">Invoice Doc Details</h6>
                    <table class="table table-sm mb-0">
                        <tr><th width="42%">Doc Courier:</th><td><?= !empty($invoice['doc_courier_name']) ? esc($invoice['doc_courier_name']) : '-' ?></td></tr>
                        <?php $docUrl = \App\Models\TransportModel::resolveTrackingUrl($invoice['doc_courier_name'] ?? '', $invoice['doc_tracking_number'] ?? ''); ?>
                        <tr><th>Doc Tracking #:</th><td class="fw-semibold"><?php if ($docUrl): ?><a href="<?= esc($docUrl) ?>" target="_blank" rel="noopener noreferrer" class="text-decoration-none"><?= esc($invoice['doc_tracking_number']) ?> <i class="fas fa-external-link-alt fa-xs ms-1"></i></a><?php else: ?><?= !empty($invoice['doc_tracking_number']) ? esc($invoice['doc_tracking_number']) : '-' ?><?php endif; ?><?php if (!empty($invoice['doc_tracking_number'])): ?><button type="button" class="btn btn-sm btn-link text-secondary p-0 ms-2 copy-tracking-btn" data-copy="<?= esc($invoice['doc_tracking_number']) ?>" title="Copy Doc Tracking #"><i class="far fa-copy"></i></button><?php endif; ?></td></tr>
                        <tr><th>Doc Dispatched:</th><td><?= !empty($invoice['doc_dispatched_date']) ? date('d/m/Y', strtotime($invoice['doc_dispatched_date'])) : '-' ?></td></tr>
                        <tr>
                            <th>Doc Status:</th>
                            <td>
                                <span class="badge bg-<?= $docColor ?>"><?= esc($docStatus) ?></span>
                            </td>
                        </tr>
                        <tr>
                            <th>Doc Delivery Date:</th>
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
                                <th>Doc LR Image:</th>
                                <td>
                                    <a href="<?= base_url('uploads/doc_tracking/' . rawurlencode($invoice['doc_image'])) ?>" class="erp-img-view" data-img-title="Doc LR Image">
                                        <img src="<?= base_url('uploads/doc_tracking/' . rawurlencode($invoice['doc_image'])) ?>" alt="Doc LR Image" style="max-width: 150px; cursor: pointer;" class="img-thumbnail">
                                    </a>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Agent Commission Information -->
    <?php if (!empty($invoice['agent_id']) && !empty($agent)): ?>
    <div class="card card-outline card-info">
        <div class="card-header text-white" style="background: linear-gradient(135deg, #9d174d 0%, #db2777 100%) !important;">
            <h3 class="card-title text-white fw-bold"><i class="fas fa-user-tie me-1"></i> Agent Commission</h3>
            <?php if ($invoice['agent_commission_status'] == 'Unpaid' && $invoice['agent_commission_amount'] > 0): ?>
                <div class="card-tools">
                    <a href="<?= site_url('agent-payments/create/' . $invoice['agent_id']) ?>" class="btn btn-sm btn-success">
                        <i class="fas fa-hand-holding-usd"></i> Pay Commission
                    </a>
                </div>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <table class="table table-sm">
                        <tr><th width="40%">Agent Name:</th><td><?= esc($agent['agent_name']) ?></td></tr>
                        <tr><th>Phone:</th><td><?= esc($agent['phone_number']) ?></td></tr>
                        <tr><th>Commission Rate:</th><td><?= number_format($invoice['agent_commission_percent'], 2) ?>%</td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-sm">
                        <tr><th width="40%">Commission Amount:</th><td class="fw-bold">₹<?= number_format($invoice['agent_commission_amount'], 2) ?></td></tr>
                        <tr><th>Status:</th>
                            <td>
                                <?php if ($invoice['agent_commission_status'] == 'Paid'): ?>
                                    <span class="badge text-bg-success"><i class="fas fa-check"></i> Paid</span>
                                <?php else: ?>
                                    <span class="badge text-bg-warning"><i class="fas fa-clock"></i> Unpaid</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php if ($invoice['agent_commission_status'] == 'Paid' && $invoice['agent_commission_paid_at']): ?>
                        <tr><th>Paid On:</th><td><?= date('d/m/Y', strtotime($invoice['agent_commission_paid_at'])) ?></td></tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?= view('invoices/_gst_address_details_card', ['invoice' => $invoice]) ?>

    <?= view('invoices/_transport_details_card', ['invoice' => $invoice]) ?>

    <!-- Line Items -->
    <?php
    $totalQty = 0.0;
    foreach (($invoice['items'] ?? []) as $it) {
        $totalQty += (float) ($it['quantity'] ?? 0);
    }
    ?>
    <div class="card card-outline card-secondary">
        <div class="card-header text-white d-flex flex-wrap justify-content-between align-items-center gap-2" style="background: linear-gradient(135deg, #5b21b6 0%, #7c3aed 100%) !important;">
            <h3 class="card-title text-white fw-bold mb-0"><i class="fas fa-boxes me-2"></i>Line Items</h3>
            <span class="badge bg-light text-dark ms-auto">Total Quantity: <?= $totalQty + 0 ?></span>
        </div>
        <div class="card-body p-0">
            <?php
            // Group taxes by percentage (mirroring BILL logic)
            $cgstGroups = [];
            $sgstGroups = [];
            $igstGroups = [];

            $subtotal = $invoice['subtotal'];
            $discountAmt = ($invoice['discount_type'] == 'Percentage') ? ($subtotal * $invoice['discount_amount'] / 100) : $invoice['discount_amount'];

            foreach ($invoice['items'] as $item) {
                $itemAmt = $item['quantity'] * $item['rate'];
                $itemDiscount = ($subtotal > 0) ? ($itemAmt / $subtotal * $discountAmt) : 0;
                $taxableVal = $itemAmt - $itemDiscount;

                $cr = (float)($item['cgst_rate'] ?? 0);
                if ($cr > 0) {
                    if (!isset($cgstGroups["$cr"])) $cgstGroups["$cr"] = 0;
                    $cgstGroups["$cr"] += ($taxableVal * $cr) / 100;
                }

                $sr = (float)($item['sgst_rate'] ?? 0);
                if ($sr > 0) {
                    if (!isset($sgstGroups["$sr"])) $sgstGroups["$sr"] = 0;
                    $sgstGroups["$sr"] += ($taxableVal * $sr) / 100;
                }

                $ir = (float)($item['igst_rate'] ?? 0);
                if ($ir > 0) {
                    if (!isset($igstGroups["$ir"])) $igstGroups["$ir"] = 0;
                    $igstGroups["$ir"] += ($taxableVal * $ir) / 100;
                }
            }

            ksort($cgstGroups);
            ksort($sgstGroups);
            ksort($igstGroups);

            $totalCredits = !empty($invoice['credit_notes']) ? array_sum(array_column($invoice['credit_notes'], 'total_amount')) : 0;
            $totalReceipts = !empty($invoice['payments']) ? array_sum(array_column($invoice['payments'], 'amount')) : 0;
            ?>

            <!-- Mobile Line Items Cards -->
            <div class="erp-mobile-list p-2 bg-light">
                <?php foreach ($invoice['items'] as $index => $item): ?>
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
                                Qty: <?= $item['quantity'] ?> &times; ₹<?= format_inr((float)$item['rate']) ?>
                                <?php if ((float)$item['tax_percentage'] > 0): ?>
                                    &middot; GST <?= $item['tax_percentage'] ?>%
                                <?php endif; ?>
                                <?php if (!empty($hsn)): ?>
                                    &middot; HSN <?= esc($hsn) ?>
                                <?php endif; ?>
                            </span>
                            <span class="fw-bold small text-dark" style="flex: 0 0 auto; white-space: nowrap;">
                                ₹<?= format_inr((float)$item['amount']) ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>

                <!-- Mobile Invoice Totals Summary -->
                <div class="bg-white border rounded-3 p-3 mt-1">
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="text-muted">Total Quantity</span>
                        <span class="fw-semibold"><?= $totalQty + 0 ?></span>
                    </div>
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="text-muted">Subtotal</span>
                        <span class="fw-semibold">₹<?= format_inr((float)$invoice['subtotal']) ?></span>
                    </div>
                    <?php $actualDiscount = ($invoice['discount_amount'] > 0) ? (($invoice['discount_type'] == 'Percentage') ? ($invoice['subtotal'] * $invoice['discount_amount'] / 100) : $invoice['discount_amount']) : 0; ?>
                    <?php if ($invoice['discount_amount'] > 0): ?>
                        <div class="d-flex justify-content-between small text-danger mb-1">
                            <span>Discount (<?= $invoice['discount_type'] == 'Percentage' ? esc($invoice['discount_amount']).'%' : 'Fixed' ?>)</span>
                            <span>-₹<?= format_inr((float)$actualDiscount) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="text-muted fw-semibold">Total Taxable Amount</span>
                        <span class="fw-semibold">₹<?= format_inr(max(0, (float)$invoice['subtotal'] - (float)$actualDiscount)) ?></span>
                    </div>
                    <?php if ($invoice['is_inter_state']): ?>
                        <?php foreach($igstGroups as $r => $amt): ?>
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">IGST (<?= $r+0 ?>%)</span>
                                <span>₹<?= format_inr((float)$amt) ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <?php foreach($cgstGroups as $r => $amt): ?>
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">CGST (<?= $r+0 ?>%)</span>
                                <span>₹<?= format_inr((float)$amt) ?></span>
                            </div>
                        <?php endforeach; ?>
                        <?php foreach($sgstGroups as $r => $amt): ?>
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">SGST (<?= $r+0 ?>%)</span>
                                <span>₹<?= format_inr((float)$amt) ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <?php if ($invoice['shipping_charge'] > 0): ?>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted">Shipping Charges</span>
                            <span>₹<?= format_inr((float)$invoice['shipping_charge']) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($invoice['adjustment_amount']) && (float) $invoice['adjustment_amount'] != 0): ?>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted"><?= esc(!empty($invoice['adjustment_label']) ? $invoice['adjustment_label'] : 'Adjustment') ?></span>
                            <span>₹<?= format_inr((float) $invoice['adjustment_amount']) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if ($invoice['roundoff_amount'] != 0): ?>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted">Roundoff</span>
                            <span>₹<?= format_inr((float)$invoice['roundoff_amount']) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between fw-bold border-top pt-2 mt-2">
                        <span>Total</span>
                        <span class="text-primary">₹<?= format_inr((float)$invoice['total_amount']) ?></span>
                    </div>
                    <?php if ($totalReceipts > 0): ?>
                        <div class="d-flex justify-content-between small text-success mt-1">
                            <span>Payments Received</span>
                            <span class="fw-semibold">₹<?= format_inr((float)$totalReceipts) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if ($totalCredits > 0): ?>
                        <div class="d-flex justify-content-between small text-danger mt-1">
                            <span>Credits Applied (CN)</span>
                            <span class="fw-semibold">₹<?= format_inr((float)$totalCredits) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between fw-bold border-top pt-2 mt-2">
                        <span>Balance Due</span>
                        <span class="<?= $invoice['balance'] > 0 ? 'text-danger' : 'text-success' ?>">₹<?= format_inr((float)$invoice['balance']) ?></span>
                    </div>
                </div>
            </div>

            <div class="table-responsive erp-desktop-wrap">
                <table class="table table-striped mb-0">
                <thead class="table-light">
                    <tr>
                        <th width="5%">#</th>
                        <th width="40%">Item & Description</th>
                        <th>HSN Code</th>
                        <th>Quantity</th>
                        <th>Rate</th>
                        <th>GST %</th>
                        <th class="text-end">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($invoice['items'] as $index => $item): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td>
                                <strong><?= esc(!empty($item['product_name']) ? $item['product_name'] : ($item['description'] ?? '-')) ?></strong>
                                <?php if (!empty($item['description']) && !empty($item['product_name']) && $item['description'] !== $item['product_name']): ?>
                                    <br><small class="text-muted"><?= esc($item['description']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= esc(!empty($item['hsn_code']) ? $item['hsn_code'] : ($item['product_hsn'] ?? '-')) ?></td>
                            <td><?= $item['quantity'] ?></td>
                            <td>₹<?= number_format($item['rate'], 2) ?></td>
                            <td><?= $item['tax_percentage'] ?>%</td>
                            <td class="text-end">₹<?= number_format($item['amount'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="table-secondary">
                    <tr>
                        <td colspan="3" class="text-end fw-bold">Total Qty:</td>
                        <td class="fw-bold"><?= $totalQty + 0 ?></td>
                        <td colspan="2" class="text-end fw-bold">Subtotal:</td>
                        <td class="text-end">₹<?= number_format($invoice['subtotal'], 2) ?></td>
                    </tr>
                    
                    <?php $actualDiscount = ($invoice['discount_amount'] > 0) ? (($invoice['discount_type'] == 'Percentage') ? ($invoice['subtotal'] * $invoice['discount_amount'] / 100) : $invoice['discount_amount']) : 0; ?>
                    <?php if ($invoice['discount_amount'] > 0): ?>
                        <tr><td colspan="6" class="text-end text-danger">Discount (<?= $invoice['discount_type'] == 'Percentage' ? esc($invoice['discount_amount']).'%' : 'Fixed' ?>):</td><td class="text-end text-danger">-₹<?= number_format($actualDiscount, 2) ?></td></tr>
                    <?php endif; ?>
                    <tr><td colspan="6" class="text-end fw-bold">Total Taxable Amount:</td><td class="text-end fw-bold">₹<?= number_format(max(0, (float)$invoice['subtotal'] - (float)$actualDiscount), 2) ?></td></tr>

                    <?php
                    // Group taxes by percentage (mirroring BILL logic but more robust)
                    $cgstGroups = [];
                    $sgstGroups = [];
                    $igstGroups = [];
                    
                    $subtotal = $invoice['subtotal'];
                    $discountAmt = ($invoice['discount_type'] == 'Percentage') ? ($subtotal * $invoice['discount_amount'] / 100) : $invoice['discount_amount'];

                    foreach ($invoice['items'] as $item) {
                        $itemAmt = $item['quantity'] * $item['rate'];
                        $itemDiscount = ($subtotal > 0) ? ($itemAmt / $subtotal * $discountAmt) : 0;
                        $taxableVal = $itemAmt - $itemDiscount;
                        
                        // CGST
                        $cr = (float)($item['cgst_rate'] ?? 0);
                        if ($cr > 0) {
                            if (!isset($cgstGroups["$cr"])) $cgstGroups["$cr"] = 0;
                            $cgstGroups["$cr"] += ($taxableVal * $cr) / 100;
                        }
                        
                        // SGST
                        $sr = (float)($item['sgst_rate'] ?? 0);
                        if ($sr > 0) {
                            if (!isset($sgstGroups["$sr"])) $sgstGroups["$sr"] = 0;
                            $sgstGroups["$sr"] += ($taxableVal * $sr) / 100;
                        }
                        
                        // IGST
                        $ir = (float)($item['igst_rate'] ?? 0);
                        if ($ir > 0) {
                            if (!isset($igstGroups["$ir"])) $igstGroups["$ir"] = 0;
                            $igstGroups["$ir"] += ($taxableVal * $ir) / 100;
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
                    <tr class="table-info"><td colspan="6" class="text-end fw-bold">Balance Due:</td><td class="text-end fw-bold">₹<?= number_format($invoice['balance'], 2) ?></td></tr>
                </tfoot>
            </table>
            </div>
        </div>
    </div>

    <!-- Receipts / Payment History -->
    <?php if (!empty($invoice['payments'])): ?>
    <div class="card card-outline card-success mb-3">
        <div class="card-header text-white d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #be185d 0%, #e11d48 100%) !important;">
            <h3 class="card-title text-white fw-bold mb-0"><i class="fas fa-receipt me-2"></i>Receipt History (<?= count($invoice['payments']) ?>)</h3>
            <span class="badge bg-light text-success fw-bold">
                Total Receipts: ₹<?= number_format(array_sum(array_column($invoice['payments'], 'amount')), 2) ?>
            </span>
        </div>
        <div class="card-body p-0">
            <div class="erp-mobile-list p-2 bg-light">
                <?php foreach ($invoice['payments'] as $payment): ?>
                    <?php $ded = ($payment['discount_amount'] ?? 0) + ($payment['mahimai_amount'] ?? 0) + ($payment['postal_charges'] ?? 0); ?>
                    <a href="<?= site_url('invoice_payments/view/' . $payment['id']) ?>" class="erp-mobile-card">
                        <div class="fw-bold text-primary"><?= esc($payment['payment_number']) ?></div>
                        <div class="d-flex justify-content-between align-items-start gap-2 mt-1">
                            <span class="text-muted small" style="white-space: normal; word-break: break-word; min-width: 0; flex: 1 1 auto;">
                                <?= date('d/m/Y', strtotime($payment['payment_date'])) ?> &middot; <?= esc($payment['payment_mode']) ?>
                                <?php if (!empty($payment['reference_number'])): ?>
                                    &middot; Ref: <?= esc($payment['reference_number']) ?>
                                <?php endif; ?>
                                <?php if ($ded > 0): ?>
                                    &middot; Ded: ₹<?= format_inr((float)$ded) ?>
                                <?php endif; ?>
                            </span>
                            <span class="fw-bold small text-success" style="flex: 0 0 auto; white-space: nowrap;">
                                ₹<?= format_inr((float)($payment['amount'] + $ded)) ?>
                            </span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
            <div class="table-responsive erp-desktop-wrap">
                <table class="table table-striped align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Receipt #</th>
                            <th>Date</th>
                            <th>Mode</th>
                            <th class="text-end">Cash/Bank Amount</th>
                            <th class="text-end">Deductions</th>
                            <th class="text-end">Total Settlement</th>
                            <th>Reference</th>
                            <th>Notes</th>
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
                                    if ($ded > 0): 
                                    ?>
                                        ₹<?= number_format($ded, 2) ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td class="text-end fw-bold text-success">₹<?= number_format($payment['amount'] + $ded, 2) ?></td>
                                <td><?= esc($payment['reference_number']) ?: '-' ?></td>
                                <td class="small text-muted"><?= esc($payment['notes']) ?: '-' ?></td>
                                <td class="text-center">
                                    <a href="<?= site_url('invoice_payments/view/' . $payment['id']) ?>" class="btn btn-xs btn-outline-primary py-0 px-2" title="View Receipt">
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

    <!-- Credit Note / Return History -->
    <?php if (!empty($invoice['credit_notes'])): ?>
    <div class="card card-outline card-warning mb-3">
        <div class="card-header text-white d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #92400e 0%, #d97706 100%) !important;">
            <h3 class="card-title text-white fw-bold mb-0"><i class="fas fa-undo me-2"></i>Credit Note / Sales Return History (<?= count($invoice['credit_notes']) ?>)</h3>
            <span class="badge bg-light text-dark fw-bold">
                Total Credited: ₹<?= number_format(array_sum(array_column($invoice['credit_notes'], 'total_amount')), 2) ?>
            </span>
        </div>
        <div class="card-body p-0">
            <div class="erp-mobile-list p-2 bg-light">
                <?php foreach ($invoice['credit_notes'] as $cn): ?>
                    <a href="<?= site_url('sales_returns/view/' . $cn['id']) ?>?mode=single" class="erp-mobile-card">
                        <div class="fw-bold text-primary"><?= esc($cn['return_number']) ?></div>
                        <div class="d-flex justify-content-between align-items-start gap-2 mt-1">
                            <span class="text-muted small" style="white-space: normal; word-break: break-word; min-width: 0; flex: 1 1 auto;">
                                <?= date('d/m/Y', strtotime($cn['return_date'])) ?> &middot; <?= esc($cn['status']) ?>
                                <?php if (!empty($cn['reason'])): ?>
                                    &middot; <?= esc($cn['reason']) ?>
                                <?php endif; ?>
                            </span>
                            <span class="fw-bold small text-danger" style="flex: 0 0 auto; white-space: nowrap;">
                                ₹<?= format_inr((float)$cn['total_amount']) ?>
                            </span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
            <div class="table-responsive erp-desktop-wrap">
                <table class="table table-striped align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Credit Note #</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Reason</th>
                            <th class="text-end">Subtotal</th>
                            <th class="text-end">Tax Amount</th>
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
                                    <span class="badge bg-<?= $cn['status'] == 'Closed' ? 'success' : ($cn['status'] == 'Void' ? 'danger' : 'warning text-dark') ?>">
                                        <?= esc($cn['status']) ?>
                                    </span>
                                </td>
                                <td><?= esc($cn['reason']) ?: '<span class="text-muted">-</span>' ?></td>
                                <td class="text-end">₹<?= number_format($cn['subtotal'] ?? 0, 2) ?></td>
                                <td class="text-end">₹<?= number_format($cn['tax_amount'] ?? 0, 2) ?></td>
                                <td class="text-end fw-bold text-danger">₹<?= number_format($cn['total_amount'], 2) ?></td>
                                <td class="text-center">
                                    <a href="<?= site_url('sales_returns/view/' . $cn['id']) ?>?mode=single" class="btn btn-xs btn-outline-primary py-0 px-2" title="View Credit Note">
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
    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <div class="card card-outline card-info h-100">
                <div class="card-header text-white" style="background: linear-gradient(135deg, #4338ca 0%, #6366f1 100%) !important;"><h3 class="card-title text-white fw-bold mb-0"><i class="fas fa-sticky-note me-2"></i>Notes</h3></div>
                <div class="card-body"><?= nl2br(esc($invoice['notes'])) ?: 'No notes provided.' ?></div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card card-outline card-info h-100">
                <div class="card-header text-white" style="background: linear-gradient(135deg, #6b21a8 0%, #9333ea 100%) !important;"><h3 class="card-title text-white fw-bold mb-0"><i class="fas fa-file-contract me-2"></i>Terms & Conditions</h3></div>
                <div class="card-body"><?= nl2br(esc($invoice['terms'])) ?: 'Standard terms apply.' ?></div>
            </div>
        </div>
    </div>

    <!-- Delivery History Timeline -->
    <div class="card card-outline card-info mb-3">
        <div class="card-header text-white d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #78350f 0%, #b45309 100%) !important;">
            <h3 class="card-title text-white fw-bold mb-0"><i class="fas fa-history me-1"></i> Delivery History</h3>
            <div class="card-tools ms-auto">
                <button type="button" class="btn btn-tool text-white" data-card-widget="collapse">
                    <i class="fas fa-minus"></i>
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="timeline-v2">
                <?php if (empty($history)): ?>
                    <p class="text-muted text-center p-3 mb-0">No tracking history available yet.</p>
                <?php else: ?>
                    <?php foreach ($history as $h): ?>
                        <div class="timeline-item">
                            <div class="timeline-date"><?= date('d/m/Y H:i', strtotime($h['created_at'])) ?> by <?= esc($h['user_name'] ?: 'System') ?></div>
                            <div class="timeline-content">
                                <span class="timeline-status text-primary"><?= esc($h['status']) ?></span>
                                <div class="mt-1"><?= esc($h['description']) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <style>
    .timeline-v2 { position: relative; padding: 10px 0; }
    .timeline-item { padding: 10px 0 10px 40px; position: relative; border-left: 2px solid #e9ecef; margin-left: 20px; }
    .timeline-item::before { content: ''; position: absolute; left: -9px; top: 15px; width: 16px; height: 16px; border-radius: 50%; background: #007bff; border: 3px solid #fff; }
    .timeline-date { font-size: 0.85rem; color: #6c757d; margin-bottom: 5px; }
    .timeline-content { background: #f8f9fa; padding: 10px 15px; border-radius: 8px; }
    .timeline-status { font-weight: 600; color: #343a40; }
    </style>
</div>
<?= $this->endSection() ?>
