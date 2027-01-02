<?php foreach ($invoices as $inv): ?>
    <?php
    $docTrackingPayload = [
        'id' => $inv['id'],
        'invoice_number' => $inv['invoice_number'],
        'invoice_date' => $inv['invoice_date'] ?? '',
        'status' => $inv['status'] ?? '',
        'customer_name' => $inv['customer_name'] ?? 'N/A',
        'transport_name' => $inv['transport_name'] ?? '',
        'waybill_number' => $inv['waybill_number'] ?? '',
        'waybill_date' => $inv['waybill_date'] ?? '',
        'waybill_image' => $inv['waybill_image'] ?? '',
        'delivery_status' => $inv['delivery_status'] ?? 'Pending',
        'delivered_date' => $inv['delivered_date'] ?? '',
        'ewaybill_number' => $inv['ewaybill_number'] ?? '',
        'bales_count' => $inv['bales_count'] ?? ($inv['packages_count'] ?? ''),
        'doc_courier_name' => $inv['doc_courier_name'] ?? '',
        'doc_tracking_number' => $inv['doc_tracking_number'] ?? '',
        'doc_dispatched_date' => $inv['doc_dispatched_date'] ?? '',
        'doc_status' => $inv['doc_status'] ?? 'Pending',
        'doc_received_date' => $inv['doc_received_date'] ?? '',
        'doc_live_status' => $inv['doc_live_status'] ?? '',
        'doc_transit_details' => !empty($inv['doc_transit_details']) ? (json_decode((string) $inv['doc_transit_details'], true) ?: null) : null,
        'doc_image' => $inv['doc_image'] ?? '',
        'doc_cost' => $inv['doc_cost'] ?? 0,
        'doc_gst' => $inv['doc_gst'] ?? 0,
        'doc_total_cost' => $inv['doc_total_cost'] ?? 0,
        'doc_movement_person' => $inv['doc_movement_person'] ?? '',
        'doc_tracking_url' => \App\Models\TransportModel::resolveTrackingUrl($inv['doc_courier_name'] ?? '', $inv['doc_tracking_number'] ?? '') ?? '',
        'waybill_tracking_url' => \App\Models\TransportModel::resolveTrackingUrl($inv['transport_name'] ?? '', $inv['waybill_number'] ?? '') ?? '',
    ];
    ?>
    <tr class="doc-tracking-row" style="cursor: pointer;" data-doc-tracking="<?= htmlspecialchars(json_encode($docTrackingPayload), ENT_QUOTES, 'UTF-8') ?>">
        <td class="fw-bold"><?= esc($inv['invoice_number']) ?></td>
        <td><?= date('d/m/Y', strtotime($inv['invoice_date'])) ?></td>
        <td><?= esc($inv['customer_name'] ?? 'N/A') ?></td>
        <td>
            <?php if ($inv['doc_courier_name']): ?>
                <?php
                $docTrackNum = trim((string) ($inv['doc_tracking_number'] ?? ''));
                $docTrackUrl = $docTrackNum !== '' ? \App\Models\TransportModel::resolveTrackingUrl($inv['doc_courier_name'] ?? '', $docTrackNum) : null;
                ?>
                <strong><?= esc($inv['doc_courier_name']) ?></strong><br>
                <?php if ($docTrackNum !== ''): ?>
                <small class="text-muted d-inline-flex align-items-center gap-1 flex-wrap">Tracking:
                    <?php if ($docTrackUrl): ?>
                        <a href="<?= esc($docTrackUrl) ?>" target="_blank" rel="noopener noreferrer" onclick="event.stopPropagation();" class="text-primary fw-semibold text-decoration-none">
                            <?= esc($docTrackNum) ?> <i class="fas fa-external-link-alt fa-xs"></i>
                        </a>
                    <?php else: ?>
                        <span class="fw-semibold text-dark"><?= esc($docTrackNum) ?></span>
                    <?php endif; ?>
                    <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-1 copy-tracking-btn" data-copy="<?= esc($docTrackNum) ?>" onclick="event.stopPropagation();" title="Copy tracking number">
                        <i class="far fa-copy"></i>
                    </button>
                </small><br>
                <?php endif; ?>
                <small class="text-muted">Date: <?= date('d/m/Y', strtotime($inv['doc_dispatched_date'])) ?></small>
                <?php if ((float) ($inv['doc_total_cost'] ?? 0) > 0): ?>
                    <br><small class="text-primary fw-semibold">Cost: ₹<?= number_format((float) $inv['doc_total_cost'], 2) ?></small>
                <?php endif; ?>
                <?php if (!empty($inv['doc_movement_person'])): ?>
                    <br><small class="text-muted">Person: <?= esc($inv['doc_movement_person']) ?></small>
                <?php endif; ?>
                <?php if (!empty($inv['doc_image'])): ?>
                    <br><a href="<?= base_url('uploads/doc_tracking/' . rawurlencode($inv['doc_image'])) ?>" class="badge bg-light text-primary border mt-1 text-decoration-none erp-img-view" data-img-title="Document LR Image"><i class="fas fa-image me-1"></i>LR Image</a>
                <?php endif; ?>
            <?php else: ?>
                <span class="text-muted italic">Not Dispatched</span>
            <?php endif; ?>
        </td>
        <td>
            <?php
            $statusColors = [
                'Pending' => 'secondary',
                'Dispatched' => 'primary',
                'Delivered' => 'success',
                'Returned' => 'danger',
                'Not Needed' => 'dark'
            ];
            $color = $statusColors[$inv['doc_status']] ?? 'secondary';
            ?>
            <span class="badge bg-<?= $color ?>"><?= esc($inv['doc_status']) ?></span>
            <?php
            $docLiveSt = trim((string) ($inv['doc_live_status'] ?? ''));
            $docTrDet  = !empty($inv['doc_transit_details']) ? (json_decode((string) $inv['doc_transit_details'], true) ?: []) : [];
            $docTrLoc  = trim((string) ($docTrDet['delivery_branch'] ?? $docTrDet['to'] ?? ''));
            ?>
            <?php if ($docLiveSt !== '' && strcasecmp($docLiveSt, (string) ($inv['doc_status'] ?? '')) !== 0): ?>
                <div class="small mt-1 text-primary fw-semibold"><?= esc($docLiveSt) ?></div>
            <?php endif; ?>
            <?php if ($docTrLoc !== ''): ?>
                <div class="small text-muted" style="font-size:0.74rem;"><i class="fas fa-map-marker-alt me-1"></i><?= esc($docTrLoc) ?></div>
            <?php endif; ?>
            <?php $docCheckedAt = !empty($inv['doc_last_synced_at']) ? $inv['doc_last_synced_at'] : ($docTrDet['synced_at'] ?? ''); ?>
            <?php if (!empty($docCheckedAt)): ?>
                <div class="small text-muted" style="font-size:0.7rem;" title="Last Checked Time"><i class="far fa-clock me-1"></i>Checked: <?= esc(date('d M, h:i A', strtotime($docCheckedAt))) ?></div>
            <?php endif; ?>
            <?php if ($inv['doc_status'] == 'Delivered' && ($inv['doc_received_date'] ?? null)): ?>
                <div class="small mt-1 text-muted">Rec'd: <?= date('d/m/Y', strtotime($inv['doc_received_date'])) ?></div>
            <?php endif; ?>
        </td>
        <td>
            <div class="d-flex flex-wrap justify-content-start justify-content-md-end gap-1 w-100">
                <?php
                $btnDocNum = trim((string) ($inv['doc_tracking_number'] ?? ''));
                $btnDocUrl = $btnDocNum !== '' ? (\App\Models\TransportModel::resolveTrackingUrl($inv['doc_courier_name'] ?? '', $btnDocNum) ?? '') : '';
                $isDocIp   = $btnDocNum !== '' && \App\Libraries\IndiaPostTrackingClient::isIndiaPost($inv['doc_courier_name'] ?? '', $btnDocUrl);
                ?>
                <?php if ($isDocIp): ?>
                <button type="button" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-2 rounded fw-semibold"
                        title="Fetch live India Post status and update here"
                        onclick="event.stopPropagation(); syncDocIndiaPost(<?= (int) $inv['id'] ?>, this)">
                    <i class="fas fa-sync-alt"></i><span> Fetch India Post</span>
                </button>
                <?php endif; ?>
                <?php if ($btnDocNum !== ''): ?>
                <button type="button" class="btn btn-warning text-dark btn-sm d-inline-flex align-items-center gap-2 rounded fw-semibold"
                        title="Copy tracking #, open courier site &amp; open Status modal"
                        onclick="event.stopPropagation(); trackAndUpdateDoc(<?= htmlspecialchars(json_encode([
                            'id' => $inv['id'],
                            'invoice_number' => $inv['invoice_number'],
                            'doc_status' => $inv['doc_status'],
                            'doc_courier_name' => $inv['doc_courier_name'] ?? '',
                            'doc_tracking_number' => $btnDocNum,
                            'tracking_url' => $btnDocUrl,
                        ]), ENT_QUOTES, 'UTF-8') ?>)">
                    <i class="fas fa-external-link-alt"></i><span> Track &amp; Update</span>
                </button>
                <?php endif; ?>
                <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-2 rounded" 
                        onclick="openDocDetailsModal(<?= htmlspecialchars(json_encode([
                            'id' => $inv['id'],
                            'invoice_number' => $inv['invoice_number'],
                            'doc_courier_name' => $inv['doc_courier_name'],
                            'doc_tracking_number' => $inv['doc_tracking_number'],
                            'doc_dispatched_date' => $inv['doc_dispatched_date'],
                            'doc_cost' => $inv['doc_cost'] ?? 0,
                            'doc_gst' => $inv['doc_gst'] ?? 0,
                            'doc_movement_person' => $inv['doc_movement_person'] ?? '',
                            'doc_image' => $inv['doc_image'] ?? ''
                        ])) ?>)">
                    <i class="fas fa-paper-plane"></i><span> Dispatch</span>
                </button>
                <button type="button" class="btn btn-success btn-sm d-inline-flex align-items-center gap-2 rounded" 
                        onclick="openDocStatusModal(<?= htmlspecialchars(json_encode([
                            'id' => $inv['id'],
                            'invoice_number' => $inv['invoice_number'],
                            'doc_status' => $inv['doc_status']
                        ])) ?>)">
                    <i class="fas fa-check-double"></i><span> Status</span>
                </button>
                <button type="button" class="btn btn-info btn-sm d-inline-flex align-items-center gap-2 rounded text-white" 
                        onclick="openHistoryModal(<?= htmlspecialchars(json_encode([
                            'id' => $inv['id'],
                            'invoice_number' => $inv['invoice_number']
                        ])) ?>)">
                    <i class="fas fa-history"></i><span> History</span>
                </button>
                <a href="<?= site_url('invoices/print-dispatch/' . $inv['id']) ?>" target="_blank"
                   class="btn btn-dark btn-sm d-inline-flex align-items-center gap-2 rounded"
                   title="Print Goods Dispatch Details">
                    <i class="fas fa-print"></i><span> Print</span>
                </a>
            </div>
        </td>
    </tr>
<?php endforeach; ?>
