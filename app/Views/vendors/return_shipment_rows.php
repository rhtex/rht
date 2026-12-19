<?php foreach ($shipments as $shipment): ?>
    <tr>
        <td class="fw-bold erp-col-num" data-label="Ref #"><?= esc($shipment['reference_no']) ?></td>
        <td class="erp-col-full fw-semibold" data-label="Vendor"><?= esc($shipment['vendor_name']) ?></td>
        <td data-label="Date"><?= date('d/m/Y', strtotime($shipment['return_date'])) ?></td>
        <td data-label="Transport"><?= esc($shipment['transport_name']) ?: '<span class="text-muted">Not Set</span>' ?></td>
        <td data-label="Waybill Info">
            <?php if($shipment['waybill_number']): ?>
                <div><?= esc($shipment['waybill_number']) ?></div>
                <small class="text-muted"><?= $shipment['waybill_date'] ? date('d/m/Y', strtotime($shipment['waybill_date'])) : '' ?></small>
                <?php $bales = !empty($shipment['bales_count']) ? $shipment['bales_count'] : (!empty($shipment['packages_count']) ? $shipment['packages_count'] : ''); ?>
                <?php if(!empty($bales)): ?>
                    <div class="small text-muted">
                        <span class="badge bg-secondary"><?= esc($bales) ?> Bales</span>
                    </div>
                <?php endif; ?>
                <?php if($shipment['waybill_image']): ?>
                    <br><a href="<?= base_url('uploads/vendor_returns/' . $shipment['waybill_image']) ?>" class="badge bg-light text-primary border erp-img-view" data-img-title="Return Waybill LR Image"><i class="fas fa-image"></i> View LR</a>
                <?php endif; ?>
            <?php else: ?>
                <span class="badge bg-warning text-dark">Missing LR</span>
            <?php endif; ?>
        </td>
        <td data-label="Delivery Status">
            <?php
            $delStatusColors = [
                'Pending' => 'secondary',
                'In Transit' => 'primary',
                'Completed' => 'success',
                'Cancelled' => 'danger'
            ];
            $delColor = $delStatusColors[$shipment['delivery_status']] ?? 'secondary';
            ?>
            <span class="badge bg-<?= $delColor ?>"><?= esc($shipment['delivery_status']) ?></span>
        </td>
        <td class="erp-col-actions">
            <div class="btn-group w-100 gap-2">
                <button type="button" class="btn btn-sm btn-primary rounded" onclick="openWaybillModal(<?= htmlspecialchars(json_encode($shipment)) ?>)">
                    <i class="fas fa-truck"></i> Waybill
                </button>
                <button type="button" class="btn btn-sm btn-info rounded" onclick="openDeliveryModal(<?= htmlspecialchars(json_encode($shipment)) ?>)">
                    <i class="fas fa-check-circle"></i> Status
                </button>
            </div>
        </td>
    </tr>
<?php endforeach; ?>
