<?php foreach ($invoices as $inv): ?>
    <?php
    $trackingPayload = [
        'id' => $inv['id'],
        'invoice_number' => $inv['invoice_number'],
        'invoice_date' => $inv['invoice_date'] ?? '',
        'status' => $inv['status'] ?? '',
        'customer_name' => $inv['customer_name'] ?? 'N/A',
        'customer_phone' => $inv['customer_phone'] ?? '',
        'transport_name' => $inv['transport_name'] ?? '',
        'waybill_number' => $inv['waybill_number'] ?? '',
        'booking_mobile' => $inv['booking_mobile'] ?? '',
        'receiver_mobile' => $inv['receiver_mobile'] ?? '',
        'waybill_date' => $inv['waybill_date'] ?? '',
        'waybill_image' => $inv['waybill_image'] ?? '',
        'transport_amount' => $inv['transport_amount'] ?? 0,
        'transport_pay_type' => $inv['transport_pay_type'] ?? 'To Pay',
        'waybill_shipping_charge' => $inv['waybill_shipping_charge'] ?? 0,
        'transport_type' => $inv['transport_type'] ?? '',
        'transport_paid_type' => $inv['transport_paid_type'] ?? '',
        'transport_cost' => $inv['transport_cost'] ?? 0,
        'transport_gst' => $inv['transport_gst'] ?? 0,
        'transport_delivery_charges' => $inv['transport_delivery_charges'] ?? 0,
        'transport_movement_cost' => $inv['transport_movement_cost'] ?? 0,
        'transport_movement_person' => $inv['transport_movement_person'] ?? '',
                            'transport_movement_vehicle' => $inv['transport_movement_vehicle'] ?? '',
        'transport_door_delivery_charges' => $inv['transport_door_delivery_charges'] ?? 0,
        'transport_lr_image' => $inv['transport_lr_image'] ?? '',
        'transport_remarks' => $inv['transport_remarks'] ?? '',
        'delivery_status' => $inv['delivery_status'] ?? 'Pending',
        'delivered_date' => $inv['delivered_date'] ?? '',
        'carrier_live_status' => $inv['carrier_live_status'] ?? '',
        'carrier_transit_details' => !empty($inv['carrier_transit_details']) ? (json_decode((string) $inv['carrier_transit_details'], true) ?: null) : null,
        'carrier_last_synced_at' => $inv['carrier_last_synced_at'] ?? '',
        'ewaybill_number' => $inv['ewaybill_number'] ?? '',
        'bales_count' => $inv['bales_count'] ?? ($inv['packages_count'] ?? ''),
        'doc_courier_name' => $inv['doc_courier_name'] ?? '',
        'doc_tracking_number' => $inv['doc_tracking_number'] ?? '',
        'doc_dispatched_date' => $inv['doc_dispatched_date'] ?? '',
        'doc_status' => $inv['doc_status'] ?? '',
        'doc_received_date' => $inv['doc_received_date'] ?? '',
        'doc_image' => $inv['doc_image'] ?? '',
        'waybill_tracking_url' => \App\Models\TransportModel::resolveTrackingUrl($inv['transport_name'] ?? '', $inv['waybill_number'] ?? '') ?? '',
        'doc_tracking_url' => \App\Models\TransportModel::resolveTrackingUrl($inv['doc_courier_name'] ?? '', $inv['doc_tracking_number'] ?? '') ?? '',
    ];
    ?>
    <tr class="tracking-row" style="cursor: pointer;" data-tracking="<?= htmlspecialchars(json_encode($trackingPayload), ENT_QUOTES, 'UTF-8') ?>">
        <td>
            <div class="fw-bold"><?= esc($inv['invoice_number']) ?></div>
            <?php
            $invStatusColors = [
                'Draft'          => 'secondary',
                'Open'           => 'info',
                'Paid'           => 'success',
                'Partially Paid' => 'warning',
                'Overdue'        => 'danger',
                'Void'           => 'dark'
            ];
            $invColor = $invStatusColors[$inv['status']] ?? 'secondary';
            ?>
            <span class="badge bg-<?= $invColor ?>" title="Invoice Status"><?= esc($inv['status']) ?></span>
        </td>
        <td><?= date('d/m/Y', strtotime($inv['invoice_date'])) ?></td>
        <td><?= esc($inv['customer_name'] ?? 'N/A') ?></td>
        <td>
            <div><?= esc($inv['transport_name']) ?: '<span class="text-muted">Not Selected</span>' ?></div>
            <?php
            $wbNum      = trim((string) ($inv['waybill_number'] ?? ''));
            $wbTrackUrl = $wbNum !== '' ? \App\Models\TransportModel::resolveTrackingUrl($inv['transport_name'] ?? '', $wbNum) : null;
            ?>
            <?php if ($wbNum !== ''): ?>
                <div class="small mt-1 d-inline-flex align-items-center gap-1 flex-wrap">
                    <?php if ($wbTrackUrl): ?>
                        <a href="<?= esc($wbTrackUrl) ?>" target="_blank" rel="noopener noreferrer" onclick="event.stopPropagation();" class="text-primary text-decoration-none fw-semibold">
                            <i class="fas fa-external-link-alt me-1"></i><?= esc($wbNum) ?>
                        </a>
                    <?php else: ?>
                        <span class="fw-semibold text-dark">
                            <i class="fas fa-barcode me-1 text-muted"></i><?= esc($wbNum) ?>
                        </span>
                    <?php endif; ?>
                    <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-1 copy-tracking-btn" data-copy="<?= esc($wbNum) ?>" onclick="event.stopPropagation();" title="Copy tracking number">
                        <i class="far fa-copy"></i>
                    </button>
                </div>
            <?php endif; ?>
        </td>
        <td>
            <?php
            $isLegacyWaybillComplete = preg_match('/(\d+)$/', (string) ($inv['invoice_number'] ?? ''), $invNumMatch) && ((int) $invNumMatch[1] <= 1942);
            $isWaybillComplete = $isLegacyWaybillComplete || ($inv['waybill_number'] && $inv['waybill_date'] && $inv['waybill_image']);
            ?>
            <?php if ($isWaybillComplete): ?>
                <span class="badge bg-success">Complete</span>
            <?php else: ?>
                <?php if (!$inv['waybill_number']): ?>
                    <span class="badge bg-warning text-dark">No Number</span>
                <?php endif; ?>
                <?php if (!$inv['waybill_date']): ?>
                    <span class="badge bg-warning text-dark">No Date</span>
                <?php endif; ?>
                <?php if (!$inv['waybill_image']): ?>
                    <span class="badge bg-warning text-dark">No Image</span>
                <?php endif; ?>
            <?php endif; ?>
        </td>
        <td>
            <?php
            $delStatusColors = [
                'Pending'    => 'secondary',
                'Booked'     => 'info',
                'In Transit' => 'primary',
                'Delivered'  => 'success',
                'Cancelled'  => 'danger'
            ];
            $delColor = $delStatusColors[$inv['delivery_status']] ?? 'secondary';
            ?>
            <span class="badge bg-<?= $delColor ?>"><?= esc($inv['delivery_status']) ?></span>
            <?php
            $liveSt = trim((string) ($inv['carrier_live_status'] ?? ''));
            $trDet  = !empty($inv['carrier_transit_details']) ? (json_decode((string) $inv['carrier_transit_details'], true) ?: []) : [];
            $trBr   = trim((string) ($trDet['delivery_branch'] ?? ''));
            ?>
            <?php if ($liveSt !== '' && strcasecmp($liveSt, (string) ($inv['delivery_status'] ?? '')) !== 0): ?>
                <div class="small mt-1 text-primary fw-semibold"><?= esc($liveSt) ?></div>
            <?php endif; ?>
            <?php if ($trBr !== ''): ?>
                <div class="small text-muted" style="font-size:0.74rem;"><i class="fas fa-map-marker-alt me-1"></i><?= esc($trBr) ?></div>
            <?php endif; ?>
            <?php if (!empty($inv['carrier_last_synced_at'])): ?>
                <div class="small text-muted" style="font-size:0.7rem;" title="Last Checked Time"><i class="far fa-clock me-1"></i>Checked: <?= esc(date('d M, h:i A', strtotime($inv['carrier_last_synced_at']))) ?></div>
            <?php endif; ?>
            <?php if ($inv['delivery_status'] == 'Delivered' && ($inv['delivered_date'] ?? null)): ?>
                <div class="small mt-1 text-muted"><?= date('d/m/Y', strtotime($inv['delivered_date'])) ?></div>
            <?php endif; ?>
        </td>
        <td>
            <div class="d-flex flex-wrap justify-content-start justify-content-md-end gap-1 w-100">
                <?php
                $isMssRow = $wbNum !== '' && \App\Libraries\MssTrackingClient::isMssTransport($inv['transport_name'] ?? '', $wbTrackUrl ?: '');
                $isAkrRow = $wbNum !== '' && \App\Libraries\AkrTrackingClient::isAkrTransport($inv['transport_name'] ?? '', $wbTrackUrl ?: '');
                $isA1Row  = $wbNum !== '' && \App\Libraries\A1TrackingClient::isA1Transport($inv['transport_name'] ?? '', $wbTrackUrl ?: '');
                $isVrlRow = $wbNum !== '' && \App\Libraries\VrlTrackingClient::isVrlTransport($inv['transport_name'] ?? '', $wbTrackUrl ?: '');
                $isIpRow  = $wbNum !== '' && \App\Libraries\IndiaPostTrackingClient::isIndiaPost($inv['transport_name'] ?? '', $wbTrackUrl ?: '');
                $liveCarrierLbl = $isAkrRow ? 'AKR' : ($isA1Row ? 'A1' : ($isVrlRow ? 'VRL' : ($isIpRow ? 'India Post' : 'MSS')));
                ?>
                <?php if ($isMssRow || $isAkrRow || $isA1Row || $isVrlRow || $isIpRow): ?>
                <button type="button" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-2 rounded fw-semibold"
                        title="Fetch live status directly from <?= $liveCarrierLbl ?> website and update here"
                        onclick="event.stopPropagation(); syncMssStatus(<?= (int) $inv['id'] ?>, this)">
                    <i class="fas fa-sync-alt"></i><span> Fetch <?= $liveCarrierLbl ?></span>
                </button>
                <?php endif; ?>
                <?php if ($wbNum !== ''): ?>
                <button type="button" class="btn btn-warning text-dark btn-sm d-inline-flex align-items-center gap-2 rounded fw-semibold"
                        title="Copy LR #, open carrier tracking site &amp; open Delivery Status modal"
                        onclick="event.stopPropagation(); trackAndUpdateDelivery(<?= htmlspecialchars(json_encode([
                            'id' => $inv['id'],
                            'invoice_number' => $inv['invoice_number'],
                            'delivery_status' => $inv['delivery_status'],
                            'status' => $inv['status'],
                            'transport_name' => $inv['transport_name'] ?? '',
                            'waybill_number' => $wbNum,
                            'tracking_url' => $wbTrackUrl ?: '',
                        ]), ENT_QUOTES, 'UTF-8') ?>)">
                    <i class="fas fa-external-link-alt"></i><span> Track &amp; Update</span>
                </button>
                <?php endif; ?>
                <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-2 rounded" 
                        onclick="openWaybillModal(<?= htmlspecialchars(json_encode([
                            'id' => $inv['id'],
                            'invoice_number' => $inv['invoice_number'],
                            'waybill_number' => $inv['waybill_number'],
                            'waybill_date' => $inv['waybill_date'],
                            'booking_mobile' => $inv['booking_mobile'] ?? '',
                            'receiver_mobile' => $inv['receiver_mobile'] ?? '',
                            'customer_phone' => $inv['customer_phone'] ?? '',
                            'transport_type' => $inv['transport_type'] ?? '',
                            'transport_paid_type' => $inv['transport_paid_type'] ?? '',
                            'transport_name' => $inv['transport_name'] ?? '',
                            'transport_cost' => $inv['transport_cost'] ?? 0,
                            'transport_gst' => $inv['transport_gst'] ?? 0,
                            'transport_delivery_charges' => $inv['transport_delivery_charges'] ?? 0,
                            'transport_movement_cost' => $inv['transport_movement_cost'] ?? 0,
                            'transport_movement_person' => $inv['transport_movement_person'] ?? '',
                            'transport_movement_vehicle' => $inv['transport_movement_vehicle'] ?? '',
                            'transport_door_delivery_charges' => $inv['transport_door_delivery_charges'] ?? 0,
                            'transport_lr_image' => $inv['transport_lr_image'] ?? '',
                            'transport_remarks' => $inv['transport_remarks'] ?? '',
                            'status' => $inv['status']
                        ])) ?>)">
                    <i class="fas fa-truck"></i><span> Waybill</span>
                </button>
                <button type="button" class="btn btn-success btn-sm d-inline-flex align-items-center gap-2 rounded" 
                        onclick="openDeliveryModal(<?= htmlspecialchars(json_encode([
                            'id' => $inv['id'],
                            'invoice_number' => $inv['invoice_number'],
                            'delivery_status' => $inv['delivery_status'],
                            'status' => $inv['status']
                        ])) ?>)">
                    <i class="fas fa-check-circle"></i><span> Delivery</span>
                </button>
                <button type="button" class="btn btn-info btn-sm d-inline-flex align-items-center gap-2 rounded text-white" 
                        onclick="openHistoryModal(<?= htmlspecialchars(json_encode([
                            'id' => $inv['id'],
                            'invoice_number' => $inv['invoice_number']
                        ])) ?>)">
                    <i class="fas fa-history"></i><span> History</span>
                </button>
            </div>
        </td>
    </tr>
<?php endforeach; ?>
