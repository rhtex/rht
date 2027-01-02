<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= lang('App.invoice_tracking') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-fluid">
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0 text-dark">Sales Tracking</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-end">
                <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= base_url('invoices') ?>">Invoices</a></li>
                <li class="breadcrumb-item active">Tracking</li>
            </ol>
        </div>
    </div>

    <ul class="nav nav-tabs mb-3">
        <li class="nav-item">
            <a class="nav-link active fw-semibold" href="<?= site_url('invoices/tracking') ?>">
                <i class="fas fa-truck-loading text-info me-1"></i> <?= lang('App.invoice_tracking') ?>
                <span class="ms-1 d-inline-flex align-items-center justify-content-center" style="min-width: 22px; height: 22px; padding: 0 6px; border-radius: 999px; background-color: #dc2626; color: #ffffff; font-size: 0.72rem; font-weight: 700; line-height: 1;">
                    <?= (int) ($tab_counts['parcel_pending'] ?? 0) ?>
                </span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link fw-semibold" href="<?= site_url('invoices/doc-tracking') ?>">
                <i class="fas fa-file-contract text-warning me-1"></i> <?= lang('App.invoice_doc_tracking') ?>
                <span class="ms-1 d-inline-flex align-items-center justify-content-center" style="min-width: 22px; height: 22px; padding: 0 6px; border-radius: 999px; background-color: #dc2626; color: #ffffff; font-size: 0.72rem; font-weight: 700; line-height: 1;">
                    <?= (int) ($tab_counts['doc_pending'] ?? 0) ?>
                </span>
            </a>
        </li>
    </ul>

    <!-- Filters -->
    <?php $hasActiveFilters = !empty($filters['customer_id']) || (!empty($filters['delivery_status']) && $filters['delivery_status'] !== 'pending_active') || !empty($filters['search']); ?>
    <div class="card card-outline card-info mb-4">
        <div class="card-header d-flex justify-content-between align-items-center" style="cursor: pointer;" data-bs-toggle="collapse" data-bs-target="#trackingFilterCollapse" aria-expanded="<?= $hasActiveFilters ? 'true' : 'false' ?>">
            <h3 class="card-title mb-0"><i class="fas fa-filter me-2"></i>Filters</h3>
            <div class="card-tools ms-auto">
                <button type="button" class="btn btn-tool" aria-label="Toggle Filters">
                    <i class="fas <?= $hasActiveFilters ? 'fa-minus' : 'fa-plus' ?> filter-toggle-icon"></i>
                </button>
            </div>
        </div>
        <div id="trackingFilterCollapse" class="collapse <?= $hasActiveFilters ? 'show' : '' ?>">
        <div class="card-body">
            <form action="" method="get" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Customer</label>
                    <select name="customer_id" class="form-select select2">
                        <option value="">All Customers</option>
                        <?php foreach($customers as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= (strval($filters['customer_id']) === strval($c['id'])) ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Delivery Status</label>
                    <select name="delivery_status" class="form-select">
                        <option value="pending_active" <?= ($filters['delivery_status'] == 'pending_active') ? 'selected' : '' ?>>Pending, Booked & In Transit</option>
                        <option value="all" <?= ($filters['delivery_status'] == 'all') ? 'selected' : '' ?>>All Statuses</option>
                        <option value="Pending" <?= ($filters['delivery_status'] == 'Pending') ? 'selected' : '' ?>>Pending</option>
                        <option value="Booked" <?= ($filters['delivery_status'] == 'Booked') ? 'selected' : '' ?>>Booked</option>
                        <option value="In Transit" <?= ($filters['delivery_status'] == 'In Transit') ? 'selected' : '' ?>>In Transit</option>
                        <option value="Delivered" <?= ($filters['delivery_status'] == 'Delivered') ? 'selected' : '' ?>>Delivered</option>
                        <option value="Cancelled" <?= ($filters['delivery_status'] == 'Cancelled') ? 'selected' : '' ?>>Cancelled</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Search Invoice #</label>
                    <input type="text" name="search" class="form-control" value="<?= esc($filters['search']) ?>" placeholder="Search...">
                </div>
                <div class="col-md-3 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                    <a href="<?= site_url('invoices/tracking') ?>" class="btn btn-secondary w-100">Reset</a>
                </div>
            </form>
        </div>
        </div>
    </div>

    <?php if (!empty($quotation_parcels)): ?>
    <div class="card card-outline card-info mb-4">
        <div class="card-header d-flex justify-content-between align-items-center text-white" style="background: linear-gradient(135deg, #0f766e 0%, #0d9488 100%) !important;">
            <h3 class="card-title text-white fw-bold mb-0">
                <i class="fas fa-file-invoice me-2"></i>Quotation Parcels — Samples Sent to Customer (<?= count($quotation_parcels) ?>)
            </h3>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0 align-middle lu-keep-actions">
                    <thead class="table-light">
                        <tr>
                            <th>Quotation #</th>
                            <th>Customer</th>
                            <th>Transport</th>
                            <th>Waybill / LR</th>
                            <th class="text-center">Bales</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $qpColors = [
                            'Pending'    => 'secondary',
                            'Booked'     => 'info',
                            'In Transit' => 'primary',
                            'Delivered'  => 'success',
                            'Cancelled'  => 'danger',
                        ];
                        ?>
                        <?php foreach ($quotation_parcels as $qp): ?>
                            <?php
                            $qpStatus = $qp['delivery_status'] ?: 'Pending';
                            $qpBadge  = $qpColors[$qpStatus] ?? 'secondary';
                            $qpUrl    = \App\Models\TransportModel::resolveTrackingUrl($qp['transport_name'] ?? '', $qp['waybill_number'] ?? '');
                            ?>
                            <tr>
                                <td>
                                    <a href="<?= site_url('quotations/view/' . $qp['id']) ?>?mode=single" class="fw-bold text-primary text-decoration-none">
                                        <?= esc($qp['quotation_number']) ?>
                                    </a>
                                    <small class="text-muted d-block"><?= !empty($qp['quotation_date']) ? date('d/m/Y', strtotime($qp['quotation_date'])) : '-' ?></small>
                                </td>
                                <td class="fw-semibold"><?= esc($qp['customer_name'] ?? '-') ?></td>
                                <td><?= esc($qp['transport_name'] ?? '-') ?: '-' ?></td>
                                <td>
                                    <?php $qpWb = trim((string) ($qp['waybill_number'] ?? '')); ?>
                                    <?php if ($qpWb !== ''): ?>
                                        <div class="d-inline-flex align-items-center gap-1 flex-wrap">
                                            <?php if ($qpUrl): ?>
                                                <a href="<?= esc($qpUrl) ?>" target="_blank" rel="noopener noreferrer" class="fw-semibold text-decoration-none">
                                                    <?= esc($qpWb) ?> <i class="fas fa-external-link-alt fa-xs ms-1"></i>
                                                </a>
                                            <?php else: ?>
                                                <span class="fw-semibold text-dark"><?= esc($qpWb) ?></span>
                                            <?php endif; ?>
                                            <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-1 copy-tracking-btn" data-copy="<?= esc($qpWb) ?>" title="Copy tracking number">
                                                <i class="far fa-copy"></i>
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                    <?php if (!empty($qp['waybill_date'])): ?>
                                        <small class="text-muted d-block"><?= date('d/m/Y', strtotime($qp['waybill_date'])) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center"><?= ($qp['bales_count'] ?? '') !== '' && $qp['bales_count'] !== null ? (int) $qp['bales_count'] : '-' ?></td>
                                <td>
                                    <span class="badge bg-<?= $qpBadge ?>"><?= esc($qpStatus) ?></span>
                                    <?php if (!empty($qp['delivered_date'])): ?>
                                        <small class="text-muted d-block"><?= date('d/m/Y', strtotime($qp['delivered_date'])) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <?php if (can('quotation.edit')): ?>
                                        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#quotationTransportModal_<?= (int) $qp['id'] ?>" title="Update Transport & Delivery">
                                            <i class="fas fa-truck me-1"></i> Update
                                        </button>
                                    <?php endif; ?>
                                    <a href="<?= site_url('quotations/view/' . $qp['id']) ?>?mode=single" class="btn btn-sm btn-info text-white" title="View Quotation">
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
    <?php foreach ($quotation_parcels as $qp): ?>
        <?= view('quotations/_update_transport_modal', ['quotation' => $qp, 'transports' => $transports ?? []]) ?>
    <?php endforeach; ?>
    <?php endif; ?>

    <div class="card card-outline card-primary">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h3 class="card-title mb-0">Shipments (Total: <?= $total_count ?>)</h3>
            <?php if (can('invoice.edit')): ?>
            <button type="button" class="btn btn-sm btn-dark fw-semibold" id="btnSyncAllCarriers" onclick="syncAllCarriersNow(this)" title="Auto-syncs every hour (9 AM–7 PM IST, Mon–Sat). Click to sync all pending MSS / AKR / A1 / VRL / India Post shipments now.">
                <i class="fas fa-sync-alt me-1"></i> Sync All Carriers (MSS / AKR / A1 / VRL / India Post)
            </button>
            <?php endif; ?>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0 lu-keep-actions">
                    <thead class="table-light">
                        <tr>
                            <th>Invoice #</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Transport</th>
                            <th>Waybill Status</th>
                            <th>Delivery Status</th>
                            <th width="200">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="tracking-tbody">
                        <?php if (empty($invoices)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4">
                                    <div class="text-muted">
                                        <i class="fas fa-check-circle fa-3x mb-3 text-success"></i>
                                        <p class="mb-0">No shipments found!</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?= view('invoices/tracking_rows', ['invoices' => $invoices]) ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php if ($has_more): ?>
        <div class="card-footer text-center">
            <button id="load-more-btn" class="btn btn-outline-primary" data-offset="<?= $offset + $limit ?>">
                View More <i class="fas fa-chevron-down ms-2"></i>
            </button>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Waybill Update Modal -->
<div class="modal fade" id="updateWaybillModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-fullscreen-sm-down modal-dialog-scrollable">
        <div class="modal-content">
            <form id="updateWaybillForm" action="" method="post" enctype="multipart/form-data" class="d-flex flex-column h-100" style="min-height: 0; max-height: 100%; overflow: hidden;">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Waybill &amp; Transport Details: <span id="waybillInvoiceNumber"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- Transport & Delivery Details -->
                    <div class="card border shadow-none mb-3">
                        <div class="card-header py-2 bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <span class="fw-bold small text-uppercase"><i class="fas fa-truck text-primary me-1"></i> Transport &amp; Delivery Details</span>
                            <span class="badge bg-primary text-white fs-6 fw-semibold modal-tr-selected-field d-none" id="modalTrTotalBadge">Total: ₹0.00</span>
                        </div>
                        <div class="card-body p-2 p-sm-3">
                            <!-- Section 1: Transport & Movement -->
                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-sm-6 col-lg-4">
                                    <label class="form-label small fw-semibold mb-1">Transport Type <span class="text-danger">*</span></label>
                                    <select name="transport_type" id="modalTrType" class="form-select form-select-sm no-select2" required>
                                        <option value="">-- Select Transport Type --</option>
                                        <option value="Transport">Transport</option>
                                        <option value="Customer Pickup">Customer Pickup</option>
                                        <option value="Company Delivery">Company Delivery</option>
                                    </select>
                                </div>
                                <div class="col-12 col-sm-6 col-lg-4 modal-tr-selected-field d-none">
                                    <label class="form-label small fw-semibold mb-1">Paid Type</label>
                                    <select name="transport_paid_type" id="modalTrPaidType" class="form-select form-select-sm no-select2">
                                        <option value="">-- Select Paid Type --</option>
                                        <option value="Topay (Customer Paid)">Topay (Customer Paid)</option>
                                        <option value="Paid (Company Paid)">Paid (Company Paid)</option>
                                    </select>
                                </div>
                                <div class="col-12 col-sm-6 col-lg-4 modal-tr-only-field d-none">
                                    <label class="form-label small fw-semibold mb-1">Transport Name</label>
                                    <select name="transport_name" id="modalTrName" class="form-select form-select-sm no-select2">
                                        <option value="">-- Select Transport --</option>
                                        <?php foreach ($transports ?? [] as $tr): ?>
                                            <option value="<?= esc($tr['transport_name']) ?>">
                                                <?= esc($tr['transport_name']) ?><?= !empty($tr['branch']) ? ' (' . esc($tr['branch']) . ')' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-sm-6 col-lg-4 modal-tr-selected-field d-none">
                                    <label class="form-label small fw-semibold mb-1">Movement Person</label>
                                    <select name="transport_movement_person" id="modalTrMovementPerson" class="form-select form-select-sm no-select2">
                                        <option value="">-- Select Employee --</option>
                                        <?php foreach ($employees ?? [] as $emp): ?>
                                            <?php
                                                $empName = trim(($emp['first_name'] ?? '') . ' ' . ($emp['last_name'] ?? ''));
                                                if ($empName === '') continue;
                                                $empMeta = array_filter([
                                                    trim((string) ($emp['employee_role'] ?? '')),
                                                    trim((string) ($emp['mobile_number'] ?? '')),
                                                ]);
                                                $empLabel = $empName . (!empty($empMeta) ? ' (' . implode(' - ', $empMeta) . ')' : '');
                                            ?>
                                            <option value="<?= esc($empName) ?>"><?= esc($empLabel) ?></option>
                                        <?php endforeach; ?>
                                        <option value="Others">Others</option>
                                    </select>
                                </div>
                                <div class="col-12 col-sm-6 col-lg-4 d-none" id="modalTrMovementPersonOtherWrap">
                                    <label class="form-label small fw-semibold mb-1">Movement Person Name</label>
                                    <input type="text" name="transport_movement_person_other" id="modalTrMovementPersonOther" class="form-control form-control-sm" placeholder="Enter name manually">
                                </div>
                                <div class="col-12 col-sm-6 col-lg-4 modal-tr-selected-field d-none">
                                    <label class="form-label small fw-semibold mb-1">Movement Vehicle</label>
                                    <select name="transport_movement_vehicle" id="modalTrMovementVehicle" class="form-select form-select-sm no-select2">
                                        <option value="">-- Select Vehicle --</option>
                                        <?php foreach ($vehicles ?? [] as $veh): ?>
                                            <?php
                                                $vNum = trim((string) ($veh['vehicle_number'] ?? ''));
                                                if ($vNum === '') continue;
                                                $vName = trim((string) ($veh['vehicle_name'] ?? ''));
                                                $vLabel = $vNum . ($vName !== '' ? ' (' . $vName . ')' : '');
                                            ?>
                                            <option value="<?= esc($vNum) ?>"><?= esc($vLabel) ?></option>
                                        <?php endforeach; ?>
                                        <option value="Others">Others</option>
                                    </select>
                                </div>
                                <div class="col-12 col-sm-6 col-lg-4 d-none" id="modalTrMovementVehicleOtherWrap">
                                    <label class="form-label small fw-semibold mb-1">Vehicle Number</label>
                                    <input type="text" name="transport_movement_vehicle_other" id="modalTrMovementVehicleOther" class="form-control form-control-sm" placeholder="Enter vehicle number">
                                </div>
                            </div>

                            <!-- Section 2: Charges -->
                            <div class="modal-tr-selected-field d-none mt-3 pt-2 border-top">
                                <div class="small fw-bold text-muted text-uppercase mb-2"><i class="fas fa-rupee-sign me-1"></i> Charges</div>
                                <div class="row g-2 align-items-end">
                                    <div class="col-12 col-sm-6 col-lg-3 modal-tr-only-field d-none">
                                        <label class="form-label small fw-semibold mb-1">Transport Cost</label>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text">₹</span>
                                            <input type="number" step="0.01" min="0" name="transport_cost" id="modalTrCost" class="form-control text-end" value="0">
                                        </div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-lg-3 modal-tr-only-field d-none">
                                        <label class="form-label small fw-semibold mb-1">GST %</label>
                                        <select name="transport_gst" id="modalTrGst" class="form-select form-select-sm no-select2">
                                            <?php foreach ([0, 5, 12, 18, 28] as $g): ?>
                                                <option value="<?= $g ?>"><?= $g ?>%</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-12 col-sm-6 col-lg-3 modal-tr-only-field d-none">
                                        <label class="form-label small fw-semibold mb-1">Door Delivery</label>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text">₹</span>
                                            <input type="number" step="0.01" min="0" name="transport_door_delivery_charges" id="modalTrDoorDelivery" class="form-control text-end" value="0">
                                        </div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-lg-3 modal-tr-selected-field d-none">
                                        <label class="form-label small fw-semibold mb-1">Movement Cost</label>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text">₹</span>
                                            <input type="number" step="0.01" min="0" name="transport_movement_cost" id="modalTrMovement" class="form-control text-end" value="0">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Section 3A: Waybill Details (Transport only) -->
                            <div id="modalWaybillFieldsWrap" class="d-none mt-3 pt-2 border-top">
                                <div class="small fw-bold text-muted text-uppercase mb-2"><i class="fas fa-receipt me-1"></i> Waybill / LR Details</div>
                                <div class="row g-2">
                                    <div class="col-12 col-sm-6">
                                        <label class="form-label small fw-semibold mb-1">Waybill / LR Number <span class="text-danger">*</span></label>
                                        <input type="text" name="waybill_number" id="modalWaybillNumber" class="form-control form-control-sm" placeholder="Enter Waybill / LR No.">
                                    </div>
                                    <div class="col-12 col-sm-6">
                                        <label class="form-label small fw-semibold mb-1">Waybill Date <span class="text-danger">*</span></label>
                                        <input type="date" name="waybill_date" id="modalWaybillDate" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-12 col-sm-6">
                                        <label class="form-label small fw-semibold mb-1">Booking Mobile #</label>
                                        <input type="tel" name="booking_mobile" id="modalBookingMobile" class="form-control form-control-sm" placeholder="Sender / Booking mobile">
                                    </div>
                                    <div class="col-12 col-sm-6">
                                        <label class="form-label small fw-semibold mb-1">Receiver Mobile #</label>
                                        <input type="tel" name="receiver_mobile" id="modalReceiverMobile" class="form-control form-control-sm" placeholder="Customer / Receiver mobile">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold mb-1">Waybill Image / Photo</label>
                                        <div class="input-group input-group-sm">
                                            <input type="file" name="waybill_image" id="modalWaybillImage" class="form-control" accept="image/*">
                                            <button type="button" class="btn btn-outline-primary" id="btnWaybillCamera" title="Take Photo with Camera">
                                                <i class="fas fa-camera me-1"></i> Camera
                                            </button>
                                        </div>
                                        <input type="file" id="modalWaybillCameraInput" accept="image/*" capture="environment" class="d-none">
                                        <small class="text-muted" id="waybillImageHelp">Accepted formats: JPG, PNG. Max size: 2MB</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Section 3B: Remarks (Customer Pickup / Company Delivery) -->
                            <div id="modalRemarksWrap" class="d-none mt-3 pt-2 border-top">
                                <label class="form-label small fw-semibold mb-1"><i class="fas fa-comment-alt me-1"></i> Remarks</label>
                                <textarea name="transport_remarks" id="modalTrRemarks" rows="2" class="form-control form-control-sm" placeholder="Enter pickup / delivery remarks..."></textarea>
                            </div>
                        </div>
                    </div>

                    <div id="waybillAutoSentNotice" class="alert alert-info py-2 px-3 small mb-0" style="display: none;">
                        <i class="fas fa-info-circle me-1"></i> This invoice is currently <strong>Draft</strong>. Updating waybill will set delivery status to <strong>Booked</strong> and automatically mark the invoice as <strong>Sent (Open)</strong>.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Update Waybill</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delivery Status Update Modal -->
<div class="modal fade" id="updateDeliveryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <form id="updateDeliveryForm" action="" method="post" class="d-flex flex-column h-100" style="min-height: 0; max-height: 100%; overflow: hidden;">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Delivery Status: <span id="deliveryInvoiceNumber"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Update Status <span class="text-danger">*</span></label>
                        <select name="delivery_status" id="modalDeliveryStatus" class="form-select no-select2" required>
                            <option value="Pending">Pending</option>
                            <option value="Booked">Booked</option>
                            <option value="In Transit">In Transit</option>
                            <option value="Delivered">Delivered</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="mb-3" id="deliveredDateGroup" style="display: none;">
                        <label class="form-label">Delivered Date <span class="text-danger">*</span></label>
                        <input type="date" name="delivered_date" id="modalDeliveredDate" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div id="modalAutoSentNotice" class="alert alert-info py-2 px-3 small mb-0" style="display: none;">
                        <i class="fas fa-info-circle me-1"></i> This invoice is currently <strong>Draft</strong>. Setting delivery status to <strong id="autoSentStatusName">Booked</strong> will automatically mark the invoice as <strong>Sent (Open)</strong>.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-info">Update Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Tracking Details Modal -->
<div class="modal fade" id="trackingDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-fullscreen-sm-down modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-shipping-fast text-primary me-2"></i>Tracking Details: <span id="tdInvoiceNumber"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="trackingDetailBody"></div>
            <div class="modal-footer d-flex flex-wrap justify-content-between gap-2">
                <a id="tdViewInvoiceLink" href="#" class="btn btn-outline-dark btn-sm"><i class="fas fa-external-link-alt me-1"></i> View Invoice</a>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-primary btn-sm" id="tdOpenWaybillBtn"><i class="fas fa-truck me-1"></i> Waybill</button>
                    <?php if (can('invoice.edit')): ?>
                    <button type="button" class="btn btn-outline-success btn-sm" id="tdSendDispatchWaBtn"><i class="fab fa-whatsapp me-1"></i> Send Dispatch WA</button>
                    <?php endif; ?>
                    <button type="button" class="btn btn-success btn-sm" id="tdOpenDeliveryBtn"><i class="fas fa-check-circle me-1"></i> Delivery</button>
                    <button type="button" class="btn btn-info btn-sm text-white" id="tdOpenHistoryBtn"><i class="fas fa-history me-1"></i> History</button>
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- History Modal -->
<div class="modal fade" id="historyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-fullscreen-sm-down modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Status History: <span id="historyInvoiceNumber"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="historyTimeline" class="timeline-v2">
                    <div class="text-center p-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<style>
.timeline-v2 {
    position: relative;
    padding: 20px 0;
}
.timeline-item {
    padding: 10px 0 10px 40px;
    position: relative;
    border-left: 2px solid #e9ecef;
    margin-left: 20px;
}
.timeline-item::before {
    content: '';
    position: absolute;
    left: -9px;
    top: 15px;
    width: 16px;
    height: 16px;
    border-radius: 50%;
    background: #007bff;
    border: 3px solid #fff;
}
.timeline-date {
    font-size: 0.85rem;
    color: #6c757d;
    margin-bottom: 5px;
}
.timeline-content {
    background: #f8f9fa;
    padding: 10px 15px;
    border-radius: 8px;
}
.timeline-status {
    font-weight: 600;
    color: #343a40;
}
</style>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    $('#load-more-btn').on('click', function() {
        const btn = $(this);
        const offset = btn.data('offset');
        const originalText = btn.html();
        
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>Loading...');

        // Get current filter params
        const urlParams = new URLSearchParams(window.location.search);
        urlParams.set('offset', offset);

        $.ajax({
            url: '<?= site_url('invoices/tracking') ?>?' + urlParams.toString(),
            method: 'GET',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            success: function(html) {
                if (html.trim()) {
                    $('#tracking-tbody').append(html);
                    const newOffset = offset + <?= $limit ?>;
                    btn.data('offset', newOffset);
                    btn.prop('disabled', false).html(originalText);
                    
                    // Hide button if no more
                    if (newOffset >= <?= $total_count ?>) {
                        btn.parent().hide();
                    }
                } else {
                    btn.parent().hide();
                }
            },
            error: function() {
                btn.prop('disabled', false).html(originalText);
                alert('Error loading more records.');
            }
        });
    });

    // Click row to view all tracking details
    $('#tracking-tbody').on('click', 'tr.tracking-row', function(e) {
        if ($(e.target).closest('a, button, input, select, textarea, label, form, .btn').length) return;
        const raw = $(this).attr('data-tracking');
        if (!raw) return;
        try {
            openTrackingDetailModal(JSON.parse(raw));
        } catch (err) {
            console.error('Failed to parse tracking data', err);
        }
    });

    // Camera button for mobile waybill photo capture
    $('#btnWaybillCamera').on('click', function() {
        document.getElementById('modalWaybillCameraInput').click();
    });
    $('#modalWaybillCameraInput').on('change', function() {
        const file = this.files && this.files[0];
        if (!file) return;
        const mainInput = document.getElementById('modalWaybillImage');
        try {
            const dt = new DataTransfer();
            dt.items.add(file);
            mainInput.files = dt.files;
            document.getElementById('waybillImageHelp').textContent = 'Captured: ' + file.name;
        } catch (err) {
            mainInput.removeAttribute('name');
            this.setAttribute('name', 'waybill_image');
            document.getElementById('waybillImageHelp').textContent = 'Captured: ' + file.name;
        }
    });
});

function escTrackingHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
}

function fmtTrackingDate(val) {
    if (!val) return '-';
    const parts = String(val).split('-');
    return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : val;
}

function openTrackingDetailModal(data) {
    const modalEl = document.getElementById('trackingDetailModal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    document.getElementById('tdInvoiceNumber').textContent = data.invoice_number || '';
    document.getElementById('tdViewInvoiceLink').href = '<?= site_url('invoices/view') ?>/' + data.id + '?mode=single';

    const waybillImgHtml = data.waybill_image
        ? `<div class="mt-2"><a href="<?= base_url('uploads/waybills') ?>/${encodeURIComponent(data.waybill_image)}" class="erp-img-view" data-img-title="Waybill LR Image"><img src="<?= base_url('uploads/waybills') ?>/${encodeURIComponent(data.waybill_image)}" alt="Waybill" class="img-fluid rounded border" style="max-height: 220px;"></a></div>`
        : '<span class="text-muted">Not Uploaded</span>';

    const docImgHtml = data.doc_image
        ? `<div class="mt-2"><a href="<?= base_url('uploads/doc_tracking') ?>/${encodeURIComponent(data.doc_image)}" class="erp-img-view" data-img-title="Document LR Image"><img src="<?= base_url('uploads/doc_tracking') ?>/${encodeURIComponent(data.doc_image)}" alt="Document LR Image" class="img-fluid rounded border" style="max-height: 220px;"></a></div>`
        : '<span class="text-muted">Not Uploaded</span>';

    document.getElementById('trackingDetailBody').innerHTML = `
        <div class="row g-3">
            <div class="col-md-6">
                <div class="card h-100 border">
                    <div class="card-header py-2 bg-light fw-bold">Invoice & Transport</div>
                    <div class="card-body p-2">
                        <table class="table table-sm table-borderless mb-0">
                            <tr><th class="text-muted" width="44%">Invoice #</th><td class="fw-bold">${escTrackingHtml(data.invoice_number)} (${escTrackingHtml(data.status || '-')})</td></tr>
                            <tr><th class="text-muted">Invoice Date</th><td>${fmtTrackingDate(data.invoice_date)}</td></tr>
                            <tr><th class="text-muted">Customer</th><td>${escTrackingHtml(data.customer_name || 'N/A')}</td></tr>
                            <tr><th class="text-muted">Transport</th><td>${escTrackingHtml(data.transport_name || 'Not Selected')}</td></tr>
                            <tr><th class="text-muted">Bales / Pkgs</th><td>${escTrackingHtml(data.bales_count || '-')}</td></tr>
                            <tr><th class="text-muted">E-Way Bill #</th><td>${escTrackingHtml(data.ewaybill_number || '-')}</td></tr>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100 border">
                    <div class="card-header py-2 bg-light fw-bold">Waybill & Delivery</div>
                    <div class="card-body p-2">
                        <table class="table table-sm table-borderless mb-0">
                            <tr><th class="text-muted" width="44%">Waybill / LR #</th><td class="fw-bold">${data.waybill_tracking_url ? `<a href="${escTrackingHtml(data.waybill_tracking_url)}" target="_blank" rel="noopener noreferrer" class="text-decoration-none">${escTrackingHtml(data.waybill_number || '-')} <i class="fas fa-external-link-alt fa-xs ms-1"></i></a>` : escTrackingHtml(data.waybill_number || '-')} ${data.waybill_number ? `<button type="button" class="btn btn-sm btn-link text-secondary p-0 ms-2 copy-tracking-btn" data-copy="${escTrackingHtml(data.waybill_number)}" title="Copy Waybill / LR #"><i class="far fa-copy"></i></button>` : ''}</td></tr>
                            <tr><th class="text-muted">Waybill Date</th><td>${fmtTrackingDate(data.waybill_date)}</td></tr>
                            <tr><th class="text-muted">Transport Type</th><td>${escTrackingHtml(data.transport_type || '-')}</td></tr>
                            ${data.transport_paid_type ? `<tr><th class="text-muted">Paid Type</th><td><span class="badge ${data.transport_paid_type === 'Paid (Company Paid)' ? 'bg-success' : 'bg-secondary'}">${escTrackingHtml(data.transport_paid_type)}</span></td></tr>` : ''}
                            ${data.transport_type === 'Transport' ? `<tr><th class="text-muted">Transport Cost</th><td>₹${parseFloat(data.transport_cost || 0).toFixed(2)}</td></tr><tr><th class="text-muted">GST / Door Delivery</th><td>${parseFloat(data.transport_gst || 0)}% / ₹${parseFloat(data.transport_door_delivery_charges || 0).toFixed(2)}</td></tr>` : ''}
                            ${parseFloat(data.transport_movement_cost || 0) > 0 ? `<tr><th class="text-muted">Movement Cost</th><td>₹${parseFloat(data.transport_movement_cost || 0).toFixed(2)}</td></tr>` : ''}
                            ${data.transport_movement_person ? `<tr><th class="text-muted">Movement Person</th><td>${escTrackingHtml(data.transport_movement_person)}</td></tr>` : ''}
                            ${data.transport_movement_vehicle ? `<tr><th class="text-muted">Movement Vehicle</th><td>${escTrackingHtml(data.transport_movement_vehicle)}</td></tr>` : ''}
                            ${data.transport_remarks ? `<tr><th class="text-muted">Remarks</th><td>${escTrackingHtml(data.transport_remarks)}</td></tr>` : ''}
                            <tr><th class="text-muted">Total Transport</th><td class="fw-bold text-primary">₹${(
                                (data.transport_type === 'Transport' ? (parseFloat(data.transport_cost || 0) + (parseFloat(data.transport_cost || 0) * parseFloat(data.transport_gst || 0) / 100) + parseFloat(data.transport_delivery_charges || 0) + parseFloat(data.transport_door_delivery_charges || 0)) : 0) +
                                (parseFloat(data.transport_movement_cost || 0))
                            ).toFixed(2)}</td></tr>
                            <tr><th class="text-muted">Delivery Status</th><td><span class="badge bg-info text-dark">${escTrackingHtml(data.delivery_status || 'Pending')}</span>${data.carrier_live_status ? ` <span class="badge bg-primary ms-1">${escTrackingHtml(data.carrier_live_status)}</span>` : ''}</td></tr>
                            <tr><th class="text-muted">Delivered Date</th><td>${fmtTrackingDate(data.delivered_date)}</td></tr>
                            ${data.booking_mobile ? `<tr><th class="text-muted">Booking Mobile</th><td>${escTrackingHtml(data.booking_mobile)}</td></tr>` : ''}
                            ${data.receiver_mobile ? `<tr><th class="text-muted">Receiver Mobile</th><td>${escTrackingHtml(data.receiver_mobile)}</td></tr>` : ''}
                        </table>
                    </div>
                </div>
            </div>
            ${data.carrier_transit_details ? (() => {
                const td = data.carrier_transit_details;
                const stepsHtml = Array.isArray(td.steps) && td.steps.length
                    ? `<div class="d-flex flex-wrap gap-1 mb-2">${td.steps.map(s => `<span class="badge ${s.current ? 'bg-primary' : (s.completed ? 'bg-success' : 'bg-light text-muted border')}">${s.completed ? '✓ ' : ''}${escTrackingHtml(s.label)}</span>`).join('<span class="text-muted small align-self-center">→</span>')}</div>`
                    : '';
                const detRows = td.details ? Object.entries(td.details).map(([k, v]) => `<tr><th class="text-muted" width="38%">${escTrackingHtml(k)}</th><td>${escTrackingHtml(v)}</td></tr>`).join('') : '';
                const timelineHtml = Array.isArray(td.timeline) && td.timeline.length
                    ? `<div class="mt-2 pt-2 border-top"><div class="small fw-bold text-muted mb-1">Transit Timeline</div><ul class="list-unstyled mb-0 small">${td.timeline.map(ev => `<li class="mb-1"><i class="fas fa-dot-circle text-primary me-1"></i><strong>${escTrackingHtml(ev.title || '')}</strong>${ev.loc ? ` &mdash; ${escTrackingHtml(ev.loc)}` : ''}${ev.time ? ` <span class="text-muted">(${escTrackingHtml(ev.time)})</span>` : ''}</li>`).join('')}</ul></div>`
                    : '';
                return `
                <div class="col-12">
                    <div class="card border border-primary">
                        <div class="card-header py-2 bg-primary bg-opacity-10 fw-bold d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <span><i class="fas fa-route text-primary me-1"></i> Carrier Live Transit Details (${escTrackingHtml(td.carrier || data.transport_name || '')})</span>
                            ${data.carrier_last_synced_at ? `<small class="text-muted fw-normal">Synced: ${escTrackingHtml(data.carrier_last_synced_at)}</small>` : ''}
                        </div>
                        <div class="card-body p-2">
                            ${stepsHtml}
                            <table class="table table-sm table-borderless mb-0">
                                ${(td.from || td.to) ? `<tr><th class="text-muted" width="38%">Route</th><td class="fw-semibold">${escTrackingHtml(td.from || '-')} &rarr; ${escTrackingHtml(td.to || '-')}</td></tr>` : ''}
                                ${detRows}
                                ${td.delivery_branch ? `<tr><th class="text-muted">Delivery Branch</th><td class="fw-semibold">${escTrackingHtml(td.delivery_branch)}${td.branch_address ? `<div class="small text-muted fw-normal">${escTrackingHtml(td.branch_address)}</div>` : ''}${td.branch_phone ? `<div class="small text-primary fw-normal"><i class="fas fa-phone-alt me-1"></i>${escTrackingHtml(td.branch_phone)}</div>` : ''}</td></tr>` : ''}
                            </table>
                            ${timelineHtml}
                        </div>
                    </div>
                </div>`;
            })() : ''}
            <div class="col-md-6">
                <div class="card h-100 border">
                    <div class="card-header py-2 bg-light fw-bold">Document Tracking</div>
                    <div class="card-body p-2">
                        <table class="table table-sm table-borderless mb-0">
                            <tr><th class="text-muted" width="44%">Courier</th><td>${escTrackingHtml(data.doc_courier_name || '-')}</td></tr>
                            <tr><th class="text-muted">Doc Tracking #</th><td class="fw-bold">${data.doc_tracking_url ? `<a href="${escTrackingHtml(data.doc_tracking_url)}" target="_blank" rel="noopener noreferrer" class="text-decoration-none">${escTrackingHtml(data.doc_tracking_number || '-')} <i class="fas fa-external-link-alt fa-xs ms-1"></i></a>` : escTrackingHtml(data.doc_tracking_number || '-')} ${data.doc_tracking_number ? `<button type="button" class="btn btn-sm btn-link text-secondary p-0 ms-2 copy-tracking-btn" data-copy="${escTrackingHtml(data.doc_tracking_number)}" title="Copy Doc Tracking #"><i class="far fa-copy"></i></button>` : ''}</td></tr>
                            <tr><th class="text-muted">Dispatched</th><td>${fmtTrackingDate(data.doc_dispatched_date)}</td></tr>
                            <tr><th class="text-muted">Doc Status</th><td>${escTrackingHtml(data.doc_status || '-')}</td></tr>
                            <tr><th class="text-muted">Received</th><td>${fmtTrackingDate(data.doc_received_date)}</td></tr>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100 border">
                    <div class="card-header py-2 bg-light fw-bold">Waybill Image</div>
                    <div class="card-body p-2 text-center">${waybillImgHtml}</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100 border">
                    <div class="card-header py-2 bg-light fw-bold">Document LR Image</div>
                    <div class="card-body p-2 text-center">${docImgHtml}</div>
                </div>
            </div>
        </div>
    `;

    document.getElementById('tdOpenWaybillBtn').onclick = function() {
        modal.hide();
        openWaybillModal(data);
    };
    const waBtn = document.getElementById('tdSendDispatchWaBtn');
    if (waBtn) {
        waBtn.onclick = function() {
            if (!confirm('Send dispatch / LR tracking update via WhatsApp to this customer?')) return;
            const origHtml = waBtn.innerHTML;
            waBtn.disabled = true;
            waBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Sending...';
            const fd = new FormData();
            fd.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');
            fetch('<?= site_url('invoices/send-whatsapp-dispatch') ?>/' + data.id, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            })
            .then(r => r.json())
            .then(res => {
                alert((res && res.message) ? res.message : 'Done');
            })
            .catch(() => alert('Failed to send WhatsApp dispatch update.'))
            .finally(() => {
                waBtn.disabled = false;
                waBtn.innerHTML = origHtml;
            });
        };
    }
    document.getElementById('tdOpenDeliveryBtn').onclick = function() {
        modal.hide();
        openDeliveryModal(data);
    };
    document.getElementById('tdOpenHistoryBtn').onclick = function() {
        modal.hide();
        openHistoryModal(data);
    };

    modal.show();
}

function initModalTrSelect2IfVisible() {
    if ($('#modalTrType').val() === 'Transport' && $.fn.select2 && !$('#modalTrName').hasClass('select2-hidden-accessible')) {
        $('#modalTrName').select2({
            theme: 'bootstrap-5',
            width: '100%',
            allowClear: true,
            placeholder: '-- Select Transport --',
            dropdownParent: $('#updateWaybillModal')
        });
    }
}

function initModalMovementPersonSelect2IfVisible() {
    if ($.fn.select2 && !$('#modalTrMovementPerson').hasClass('select2-hidden-accessible')) {
        $('#modalTrMovementPerson').select2({
            theme: 'bootstrap-5',
            width: '100%',
            allowClear: true,
            placeholder: '-- Select Employee --',
            dropdownParent: $('#updateWaybillModal')
        });
    }
    if ($.fn.select2 && !$('#modalTrMovementVehicle').hasClass('select2-hidden-accessible')) {
        $('#modalTrMovementVehicle').select2({
            theme: 'bootstrap-5',
            width: '100%',
            allowClear: true,
            placeholder: '-- Select Vehicle --',
            dropdownParent: $('#updateWaybillModal')
        });
    }
}

function calcModalTrTotal() {
    const tType = $('#modalTrType').val();
    const cost = (tType === 'Transport') ? (parseFloat($('#modalTrCost').val()) || 0) : 0;
    const gst = (tType === 'Transport') ? (parseFloat($('#modalTrGst').val()) || 0) : 0;
    const movement = parseFloat($('#modalTrMovement').val()) || 0;
    const doorDel = (tType === 'Transport') ? (parseFloat($('#modalTrDoorDelivery').val()) || 0) : 0;
    const gstAmt = (gst > 0 && cost > 0) ? (cost * gst / 100) : 0;
    const total = cost + gstAmt + movement + doorDel;
    $('#modalTrTotalBadge').text('Total: ₹' + total.toFixed(2));
}

function toggleModalTrDetails() {
    const tType = $('#modalTrType').val();
    if (tType === 'Transport') {
        $('.modal-tr-selected-field').removeClass('d-none');
        $('.modal-tr-only-field').removeClass('d-none');
        $('#modalWaybillFieldsWrap').removeClass('d-none');
        $('#modalWaybillNumber, #modalWaybillDate').prop('required', true);
        $('#modalRemarksWrap').addClass('d-none');
        initModalTrSelect2IfVisible();
        initModalMovementPersonSelect2IfVisible();
        toggleModalMovementPersonOther();
        toggleModalMovementVehicleOther();
    } else if (tType) {
        $('.modal-tr-selected-field').removeClass('d-none');
        $('.modal-tr-only-field').addClass('d-none');
        $('#modalWaybillFieldsWrap').addClass('d-none');
        $('#modalWaybillNumber, #modalWaybillDate').prop('required', false);
        $('#modalRemarksWrap').removeClass('d-none');
        initModalMovementPersonSelect2IfVisible();
        toggleModalMovementPersonOther();
        toggleModalMovementVehicleOther();
    } else {
        $('.modal-tr-selected-field').addClass('d-none');
        $('.modal-tr-only-field').addClass('d-none');
        $('#modalTrMovementPersonOtherWrap').addClass('d-none');
        $('#modalTrMovementVehicleOtherWrap').addClass('d-none');
        $('#modalWaybillFieldsWrap').addClass('d-none');
        $('#modalWaybillNumber, #modalWaybillDate').prop('required', false);
        $('#modalRemarksWrap').addClass('d-none');
    }
    calcModalTrTotal();
}

function toggleModalMovementPersonOther() {
    if ($('#modalTrType').val() && $('#modalTrMovementPerson').val() === 'Others') {
        $('#modalTrMovementPersonOtherWrap').removeClass('d-none');
    } else {
        $('#modalTrMovementPersonOtherWrap').addClass('d-none');
        $('#modalTrMovementPersonOther').val('');
    }
}

function toggleModalMovementVehicleOther() {
    if ($('#modalTrType').val() && $('#modalTrMovementVehicle').val() === 'Others') {
        $('#modalTrMovementVehicleOtherWrap').removeClass('d-none');
    } else {
        $('#modalTrMovementVehicleOtherWrap').addClass('d-none');
        $('#modalTrMovementVehicleOther').val('');
    }
}

$('#modalTrType').on('change', toggleModalTrDetails);
$('#modalTrMovementPerson').on('change', toggleModalMovementPersonOther);
$('#modalTrMovementVehicle').on('change', toggleModalMovementVehicleOther);
$('#modalTrCost, #modalTrGst, #modalTrMovement, #modalTrDoorDelivery').on('input change', calcModalTrTotal);

function openWaybillModal(data) {
    const modal = new bootstrap.Modal(document.getElementById('updateWaybillModal'));
    document.getElementById('waybillInvoiceNumber').textContent = data.invoice_number;
    document.getElementById('modalWaybillNumber').value = data.waybill_number || '';
    const defaultBookingMob = <?= json_encode(trim((string) (get_setting('company_phone', '') ?: get_setting('company_mobile', '')))) ?>;
    const bmEl = document.getElementById('modalBookingMobile');
    const rmEl = document.getElementById('modalReceiverMobile');
    if (bmEl) bmEl.value = (data.booking_mobile || '').trim() || defaultBookingMob;
    if (rmEl) rmEl.value = (data.receiver_mobile || '').trim() || (data.customer_phone || '').trim();
    const waybillDateEl = document.getElementById('modalWaybillDate');
    waybillDateEl.value = data.waybill_date || '';
    if (waybillDateEl._flatpickr) {
        waybillDateEl._flatpickr.setDate(data.waybill_date || '', false);
    }

    $('#modalTrType').val(data.transport_type || '');
    let paidTypeVal = data.transport_paid_type || '';
    if (paidTypeVal === 'Topay' || paidTypeVal === 'To Pay') paidTypeVal = 'Topay (Customer Paid)';
    if (paidTypeVal === 'Paid') paidTypeVal = 'Paid (Company Paid)';
    $('#modalTrPaidType').val(paidTypeVal);
    const trName = data.transport_name || '';
    if (trName && $('#modalTrName option[value="' + trName.replace(/"/g, '\\"') + '"]').length === 0) {
        $('#modalTrName').append(new Option(trName, trName, true, true));
    }
    $('#modalTrName').val(trName).trigger('change');
    $('#modalTrCost').val(data.transport_cost !== undefined && data.transport_cost !== null ? data.transport_cost : '0');
    $('#modalTrGst').val(data.transport_gst !== undefined && data.transport_gst !== null ? String(parseFloat(data.transport_gst) || 0) : '0');
    $('#modalTrDelivery').val(data.transport_delivery_charges !== undefined && data.transport_delivery_charges !== null ? data.transport_delivery_charges : '0');
    $('#modalTrMovement').val(data.transport_movement_cost !== undefined && data.transport_movement_cost !== null ? data.transport_movement_cost : '0');
    const mpVal = data.transport_movement_person || '';
    if (mpVal && $('#modalTrMovementPerson option[value="' + mpVal.replace(/"/g, '\\"') + '"]').length === 0) {
        $('#modalTrMovementPerson').val('Others').trigger('change');
        $('#modalTrMovementPersonOther').val(mpVal);
    } else {
        $('#modalTrMovementPerson').val(mpVal).trigger('change');
        $('#modalTrMovementPersonOther').val('');
    }
    toggleModalMovementPersonOther();
    const mvVal = data.transport_movement_vehicle || '';
    if (mvVal && $('#modalTrMovementVehicle option[value="' + mvVal.replace(/"/g, '\\"') + '"]').length === 0) {
        $('#modalTrMovementVehicle').val('Others').trigger('change');
        $('#modalTrMovementVehicleOther').val(mvVal);
    } else {
        $('#modalTrMovementVehicle').val(mvVal).trigger('change');
        $('#modalTrMovementVehicleOther').val('');
    }
    toggleModalMovementVehicleOther();
    $('#modalTrDoorDelivery').val(data.transport_door_delivery_charges !== undefined && data.transport_door_delivery_charges !== null ? data.transport_door_delivery_charges : '0');
    $('#modalTrRemarks').val(data.transport_remarks || '');
    toggleModalTrDetails();

    const mainImgInput = document.getElementById('modalWaybillImage');
    const camImgInput = document.getElementById('modalWaybillCameraInput');
    if (mainImgInput) {
        mainImgInput.value = '';
        mainImgInput.setAttribute('name', 'waybill_image');
    }
    if (camImgInput) {
        camImgInput.value = '';
        camImgInput.removeAttribute('name');
    }
    const imgHelp = document.getElementById('waybillImageHelp');
    if (imgHelp) imgHelp.textContent = 'Accepted formats: JPG, PNG. Max size: 2MB';
    
    const waybillNotice = document.getElementById('waybillAutoSentNotice');
    if (waybillNotice) {
        waybillNotice.style.display = (data.status === 'Draft') ? 'block' : 'none';
    }

    document.getElementById('updateWaybillForm').action = '<?= site_url('invoices/update-waybill') ?>/' + data.id;
    modal.show();
}

function openDeliveryModal(data) {
    const modal = new bootstrap.Modal(document.getElementById('updateDeliveryModal'));
    document.getElementById('deliveryInvoiceNumber').textContent = data.invoice_number;
    const defaultStatus = data.delivery_status ? data.delivery_status.trim() : 'Pending';
    const delStatusSelect = document.getElementById('modalDeliveryStatus');
    delStatusSelect.value = defaultStatus || 'Pending';
    
    const delDateGroup = document.getElementById('deliveredDateGroup');
    const autoSentNotice = document.getElementById('modalAutoSentNotice');
    const autoSentStatusName = document.getElementById('autoSentStatusName');

    function checkDeliveryState() {
        const val = delStatusSelect.value;
        delDateGroup.style.display = val === 'Delivered' ? 'block' : 'none';
        document.getElementById('modalDeliveredDate').required = (val === 'Delivered');

        if (autoSentNotice) {
            if (data.status === 'Draft' && ['Booked', 'In Transit', 'Delivered'].includes(val)) {
                if (autoSentStatusName) autoSentStatusName.textContent = val;
                autoSentNotice.style.display = 'block';
            } else {
                autoSentNotice.style.display = 'none';
            }
        }
    }
    
    delStatusSelect.onchange = checkDeliveryState;
    checkDeliveryState();

    document.getElementById('updateDeliveryForm').action = '<?= site_url('invoices/update-delivery-status') ?>/' + data.id;
    modal.show();
}

function openHistoryModal(data) {
    const modal = new bootstrap.Modal(document.getElementById('historyModal'));
    document.getElementById('historyInvoiceNumber').textContent = data.invoice_number;
    const historyContainer = document.getElementById('historyTimeline');
    
    historyContainer.innerHTML = '<div class="text-center p-4"><div class="spinner-border text-primary"></div></div>';
    
    fetch('<?= site_url('invoices/history') ?>/' + data.id)
        .then(response => response.json())
        .then(history => {
            if (history.length === 0) {
                historyContainer.innerHTML = '<div class="alert alert-info">No history recorded yet.</div>';
            } else {
                let html = '';
                history.forEach(item => {
                    const date = new Date(item.created_at).toLocaleString();
                    html += `
                        <div class="timeline-item">
                            <div class="timeline-date">${date} by ${item.user_name || 'System'}</div>
                            <div class="timeline-content">
                                <span class="timeline-status text-primary">${item.status}</span>
                                <div class="mt-1">${item.description || ''}</div>
                            </div>
                        </div>
                    `;
                });
                historyContainer.innerHTML = html;
            }
        });
        
    modal.show();
}

function copyTextToClipboard(text, onDone) {
    if (!text) { if (onDone) onDone(); return; }
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(function() { if (onDone) onDone(); }).catch(function() {
            fallbackCopyText(text, onDone);
        });
    } else {
        fallbackCopyText(text, onDone);
    }
}
function fallbackCopyText(val, cb) {
    const ta = document.createElement('textarea');
    ta.value = val;
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    try { document.execCommand('copy'); } catch (err) {}
    document.body.removeChild(ta);
    if (cb) cb();
}
function showTrackToast(msg) {
    let el = document.getElementById('erpTrackToast');
    if (!el) {
        el = document.createElement('div');
        el.id = 'erpTrackToast';
        el.style.cssText = 'position:fixed;bottom:20px;right:20px;z-index:1090;background:#1e293b;color:#fff;padding:10px 16px;border-radius:8px;box-shadow:0 6px 20px rgba(0,0,0,0.25);font-size:0.85rem;font-weight:600;max-width:90vw;';
        document.body.appendChild(el);
    }
    el.innerHTML = '<i class="fas fa-clipboard-check text-warning me-2"></i>' + msg;
    el.style.display = 'block';
    clearTimeout(el._t);
    el._t = setTimeout(function() { el.style.display = 'none'; }, 4000);
}
function trackAndUpdateDelivery(data) {
    const lr = (data.waybill_number || '').trim();
    const trName = (data.transport_name || '').trim();
    const targetUrl = (data.tracking_url || '').trim()
        || (trName ? ('https://www.google.com/search?q=' + encodeURIComponent(trName + ' parcel tracking')) : '');

    copyTextToClipboard(lr, function() {
        if (lr) {
            showTrackToast('LR #' + lr + ' copied — paste on carrier site, then update status here.');
        }
    });
    if (targetUrl) {
        window.open(targetUrl, '_blank', 'noopener,noreferrer');
    }
    openDeliveryModal(data);
}

let erpMssCsrfHash = '<?= csrf_hash() ?>';
function syncAllCarriersNow(btnEl) {
    if (!btnEl || btnEl.disabled) return;
    const origHtml = btnEl.innerHTML;
    btnEl.disabled = true;
    btnEl.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Syncing All...';

    const fd = new FormData();
    fd.append('<?= csrf_token() ?>', erpMssCsrfHash);

    fetch('<?= site_url('invoices/sync-all-carriers') ?>', {
        method: 'POST',
        body: fd,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.text().then(txt => {
        try { return { ok: r.ok, status: r.status, data: JSON.parse(txt) }; }
        catch (e) { return { ok: false, status: r.status, data: { success: false, message: 'Invalid server response (HTTP ' + r.status + ').', debug_log: ['HTTP Status: ' + r.status, txt.slice(0, 1200)] } }; }
    }))
    .then(({ ok, status, data: res }) => {
        if (res.csrf_hash) erpMssCsrfHash = res.csrf_hash;
        btnEl.disabled = false;
        btnEl.innerHTML = origHtml;
        if (!ok || !res.success) {
            showMssSyncErrorModal(res, 'Some shipments failed to sync (HTTP ' + status + ').');
            if ((res.updated || 0) > 0) {
                setTimeout(() => location.reload(), 3000);
            }
            return;
        }
        showTrackToast('<span class="text-success">' + (res.message || 'All carriers synced!') + '</span>');
        if ((res.updated || 0) > 0) {
            setTimeout(() => location.reload(), 1200);
        }
    })
    .catch((err) => {
        btnEl.disabled = false;
        btnEl.innerHTML = origHtml;
        showMssSyncErrorModal({ message: 'Network error during carrier sync.', debug_log: [String(err)] });
    });
}
function syncMssStatus(invoiceId, btnEl) {
    if (!btnEl || btnEl.disabled) return;
    const origHtml = btnEl.innerHTML;
    btnEl.disabled = true;
    btnEl.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span> Fetching...</span>';

    const fd = new FormData();
    fd.append('<?= csrf_token() ?>', erpMssCsrfHash);

    fetch('<?= site_url('invoices/sync-carrier-status') ?>/' + invoiceId, {
        method: 'POST',
        body: fd,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.text().then(txt => {
        try { return { ok: r.ok, status: r.status, data: JSON.parse(txt) }; }
        catch (e) { return { ok: false, status: r.status, data: { success: false, message: 'Invalid server response (HTTP ' + r.status + ').', debug_log: ['HTTP Status: ' + r.status, 'Raw response:', txt.slice(0, 1200)] } }; }
    }))
    .then(({ ok, status, data: res }) => {
        if (res.csrf_hash) erpMssCsrfHash = res.csrf_hash;
        if (!ok || !res.success) {
            showMssSyncErrorModal(res, 'HTTP ' + status + ' error while fetching MSS status.');
            btnEl.disabled = false;
            btnEl.innerHTML = origHtml;
            return;
        }
        showTrackToast('<span class="text-success">' + (res.message || 'Status updated!') + '</span>');
        // Update row delivery status badge live
        const tr = btnEl.closest('tr');
        if (tr) {
            const statusCell = tr.cells[5];
            if (statusCell) {
                const colorMap = {
                    'Pending': 'secondary',
                    'Booked': 'info',
                    'In Transit': 'primary',
                    'Delivered': 'success',
                    'Cancelled': 'danger'
                };
                const col = colorMap[res.delivery_status] || 'primary';
                let html = '<span class="badge bg-' + col + '">' + res.delivery_status + '</span>';
                if (res.raw_status && res.raw_status.toLowerCase() !== res.delivery_status.toLowerCase()) {
                    html += '<div class="small mt-1 text-primary fw-semibold">' + res.raw_status + '</div>';
                }
                if (res.delivery_branch) {
                    html += '<div class="small text-muted" style="font-size:0.74rem;"><i class="fas fa-map-marker-alt me-1"></i>' + res.delivery_branch + '</div>';
                }
                if (res.synced_at) {
                    html += '<div class="small text-muted" style="font-size:0.7rem;"><i class="far fa-clock me-1"></i>Checked: ' + res.synced_at + '</div>';
                }
                if (res.delivery_status === 'Delivered' && res.delivered_date) {
                    const p = res.delivered_date.split('-');
                    if (p.length === 3) {
                        html += '<div class="small mt-1 text-muted">' + p[2] + '/' + p[1] + '/' + p[0] + '</div>';
                    }
                }
                statusCell.innerHTML = html;
            }
            // Keep View modal payload in sync immediately without requiring a page reload
            try {
                const payload = JSON.parse(tr.getAttribute('data-tracking') || '{}');
                payload.delivery_status = res.delivery_status || payload.delivery_status;
                if (res.delivered_date) payload.delivered_date = res.delivered_date;
                payload.carrier_live_status = res.raw_status || payload.carrier_live_status;
                if (res.transit_details) payload.carrier_transit_details = res.transit_details;
                if (res.synced_at) payload.carrier_last_synced_at = res.synced_at;
                tr.setAttribute('data-tracking', JSON.stringify(payload));
            } catch (e) {}
        }
        btnEl.disabled = false;
        btnEl.innerHTML = '<i class="fas fa-check text-success"></i><span> Synced</span>';
        setTimeout(function() { btnEl.innerHTML = origHtml; }, 2500);
    })
    .catch((err) => {
        showMssSyncErrorModal({
            message: 'Network error while fetching MSS status.',
            debug_log: ['Client fetch() failed:', String(err && err.message ? err.message : err)]
        });
        btnEl.disabled = false;
        btnEl.innerHTML = origHtml;
    });
}

document.addEventListener('click', function(e) {
    const btn = e.target.closest('.copy-tracking-btn');
    if (!btn) return;
    e.stopPropagation();
    e.preventDefault();
    const text = btn.getAttribute('data-copy') || '';
    if (!text) return;

    const showCopied = function() {
        const origHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check text-success"></i>';
        setTimeout(function() { btn.innerHTML = origHtml; }, 1500);
    };

    copyTextToClipboard(text, showCopied);
});
</script>
<?= view('common/_mss_error_log_modal') ?>
<?= $this->endSection() ?>
