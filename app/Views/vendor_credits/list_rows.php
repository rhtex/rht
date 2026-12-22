<?php foreach ($credits as $c): ?>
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
    $color = $statusColors[$c['status']] ?? 'secondary';
    ?>
    <tr class="credit-row cursor-pointer" 
        data-id="<?= $c['id'] ?>"
        id="credit-row-<?= $c['id'] ?>"
        style="cursor: pointer;">
        <td style="white-space: normal; word-break: break-word;">
            <div class="fw-bold text-primary"><?= esc($c['reference_no']) ?></div>
            <small class="text-muted d-block">
                <?= !empty($c['credit_note_date']) ? date('d/m/Y', strtotime($c['credit_note_date'])) : '' ?>
                <?php if (!empty($c['bill_number'])): ?>
                    <span class="badge bg-light text-dark border ms-1">Bill #<?= esc($c['bill_number']) ?></span>
                <?php endif; ?>
            </small>
            <span class="badge text-bg-<?= $color ?>" style="font-size:0.68rem;"><?= esc($c['status']) ?></span>
        </td>
        <td style="white-space: normal; word-break: break-word;">
            <div class="fw-semibold text-dark"><?= esc($c['vendor_name'] ?? 'N/A') ?></div>
        </td>
        <td class="text-end text-nowrap">
            <div class="fw-bold text-dark">₹<?= number_format((float) ($c['amount'] ?? 0), 2) ?></div>
            <?php if ((float) ($c['balance'] ?? 0) > 0.01): ?>
                <small class="text-danger fw-semibold d-block">Bal: ₹<?= number_format((float) $c['balance'], 2) ?></small>
            <?php else: ?>
                <small class="text-success d-block"><i class="fas fa-check me-1"></i>Settled</small>
            <?php endif; ?>
        </td>
        <td class="text-center">
            <i class="fas fa-chevron-right text-muted small"></i>
        </td>
    </tr>
<?php endforeach; ?>
