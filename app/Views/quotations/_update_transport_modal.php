<?php
$qId = (int) ($quotation['id'] ?? 0);
$qNo = (string) ($quotation['quotation_number'] ?? ('#' . $qId));
$curTr = trim((string) ($quotation['transport_name'] ?? ''));
$curWb = trim((string) ($quotation['waybill_number'] ?? ''));
$trList = $transports ?? [];
$modalId = 'quotationTransportModal_' . $qId;
$hasCurrentInList = false;
foreach ($trList as $t) {
    if (trim((string) ($t['transport_name'] ?? '')) === $curTr) {
        $hasCurrentInList = true;
        break;
    }
}
?>
<?php if (can('quotation.edit') && $qId > 0): ?>
<div class="modal fade" id="<?= esc($modalId) ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header text-white py-2" style="background: linear-gradient(135deg, #0f766e 0%, #0d9488 100%);">
                <h5 class="modal-title fs-6 fw-bold">
                    <i class="fas fa-truck me-2"></i>Update Transport Details (<?= esc($qNo) ?>)
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= site_url('quotations/update-transport/' . $qId) ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-uppercase text-muted">Transport Name</label>
                        <select name="transport_name" class="form-select form-select-sm">
                            <option value="">-- Select Transport --</option>
                            <?php if ($curTr !== '' && !$hasCurrentInList): ?>
                                <option value="<?= esc($curTr) ?>" selected><?= esc($curTr) ?></option>
                            <?php endif; ?>
                            <?php foreach ($trList as $t): ?>
                                <?php $tName = (string) ($t['transport_name'] ?? ''); ?>
                                <option value="<?= esc($tName) ?>" <?= $curTr === $tName ? 'selected' : '' ?>>
                                    <?= esc($tName) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold text-uppercase text-muted">Waybill / LR Number</label>
                        <input type="text" name="waybill_number" class="form-control form-control-sm" value="<?= esc($curWb) ?>" placeholder="Enter LR / Waybill / Reference number">
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fas fa-save me-1"></i> Save Transport Details
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
