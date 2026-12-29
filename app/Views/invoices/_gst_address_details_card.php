<?php
$invId       = (int) ($invoice['id'] ?? 0);
$custId      = (int) ($invoice['customer_id'] ?? 0);
$custName    = trim((string) ($invoice['customer_name'] ?? ''));
$gstType     = trim((string) ($invoice['customer_gst_type'] ?? 'Unregistered'));
$gstin       = trim((string) ($invoice['customer_gstin'] ?? ''));
$phone       = trim((string) ($invoice['customer_phone'] ?? ''));
$whatsapp    = trim((string) ($invoice['customer_whatsapp'] ?? ''));
$isInter     = !empty($invoice['is_inter_state']);

$billLine1   = trim((string) ($invoice['customer_address_1'] ?? ''));
$billLine2   = trim((string) ($invoice['customer_address_2'] ?? ''));
$billCity    = trim((string) ($invoice['customer_city'] ?? ''));
$billStateId = (int) ($invoice['customer_state_id'] ?? 0);
$billState   = trim((string) ($invoice['customer_state'] ?? ''));
$billStCode  = trim((string) ($invoice['customer_state_gst_code'] ?? ''));
$billPin     = trim((string) ($invoice['customer_pincode'] ?? ''));

$shipLine1   = trim((string) ($invoice['shipping_address_1'] ?? ''));
$shipLine2   = trim((string) ($invoice['shipping_address_2'] ?? ''));
$shipCity    = trim((string) ($invoice['shipping_city'] ?? ''));
$shipStateId = (int) ($invoice['shipping_state_id'] ?? 0);
$shipState   = trim((string) ($invoice['shipping_state'] ?? ''));
$shipStCode  = trim((string) ($invoice['shipping_state_gst_code'] ?? ''));
$shipPin     = trim((string) ($invoice['shipping_pincode'] ?? ''));

$formatAddr = static function (string $l1, string $l2, string $city, string $state, string $stCode, string $pin): string {
    $lines = [];
    if ($l1 !== '') $lines[] = $l1;
    if ($l2 !== '') $lines[] = $l2;
    $cityState = [];
    if ($city !== '') $cityState[] = $city;
    if ($state !== '') $cityState[] = $state . ($stCode !== '' ? " ({$stCode})" : '');
    $tail = implode(', ', $cityState);
    if ($pin !== '') $tail .= ($tail !== '' ? ' - ' : '') . $pin;
    if ($tail !== '') $lines[] = $tail;
    return implode("\n", $lines);
};

$billingText  = $formatAddr($billLine1, $billLine2, $billCity, $billState, $billStCode, $billPin);
$hasShipAddr  = ($shipLine1 !== '' || $shipCity !== '' || $shipState !== '' || $shipPin !== '');
$shippingText = $hasShipAddr
    ? $formatAddr($shipLine1, $shipLine2, $shipCity, $shipState, $shipStCode, $shipPin)
    : $billingText;

$sameAsBilling = !$hasShipAddr || (
    $shipLine1 === $billLine1 &&
    $shipLine2 === $billLine2 &&
    $shipCity === $billCity &&
    $shipStateId === $billStateId &&
    $shipPin === $billPin
);

$hasGstAddress = ($gstin !== '' || $billingText !== '' || $shippingText !== '');

$statesList = $states ?? [];
if (empty($statesList)) {
    $db = \Config\Database::connect();
    if ($db->tableExists('states')) {
        $statesList = $db->table('states')
            ->select('id, name, gst_state_code')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
    }
}

$modalId    = 'invUpdateGstAddressModal_' . $invId;
$canEditInv = function_exists('can') ? can('invoice.edit') : (function_exists('has_permission') ? has_permission('invoice.edit') : true);
?>
<div class="card card-outline card-primary shadow-sm mb-3">
    <div class="card-header py-2 bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h6 class="card-title m-0 fw-bold"><i class="fas fa-address-card text-primary me-1"></i> GST &amp; Address Details</h6>
        <div class="d-flex flex-wrap align-items-center gap-1 gap-sm-2">
            <span class="badge bg-dark"><?= esc($gstType ?: 'Unregistered') ?></span>
            <?php if ($gstin !== ''): ?>
                <span class="badge bg-primary">GSTIN: <?= esc($gstin) ?></span>
            <?php endif; ?>
            <span class="badge <?= $isInter ? 'bg-info text-dark' : 'bg-success' ?>">
                <?= $isInter ? 'Inter-State (IGST)' : 'Intra-State (CGST + SGST)' ?>
            </span>
            <?php if ($invId > 0 && $custId > 0 && $canEditInv): ?>
                <button type="button" class="btn btn-outline-primary btn-xs py-1 px-2" data-bs-toggle="modal" data-bs-target="#<?= $modalId ?>">
                    <i class="fas fa-edit me-1"></i> <?= $hasGstAddress ? 'Update GST & Address' : 'Add GST & Address' ?>
                </button>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body py-2 bg-light-subtle">
        <div class="row g-2 small">
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="border rounded px-2 py-1 bg-white h-100">
                    <div class="text-muted">GST Type / GSTIN</div>
                    <div class="fw-semibold">
                        <?= esc($gstType ?: 'Unregistered') ?>
                        <?php if ($gstin !== ''): ?>
                            <div class="text-primary"><?= esc($gstin) ?></div>
                        <?php else: ?>
                            <div class="text-muted">No GSTIN</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="border rounded px-2 py-1 bg-white h-100">
                    <div class="text-muted">Place of Supply &amp; Contact</div>
                    <div class="fw-semibold">
                        <?= esc($billState !== '' ? $billState . ($billStCode !== '' ? " ({$billStCode})" : '') : '-') ?>
                    </div>
                    <div class="text-muted" style="font-size: 0.78rem;">
                        <?= $phone !== '' ? 'Ph: ' . esc($phone) : '' ?>
                        <?= ($phone !== '' && $whatsapp !== '') ? ' · ' : '' ?>
                        <?= $whatsapp !== '' ? 'WA: ' . esc($whatsapp) : '' ?>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-3">
                <div class="border rounded px-2 py-1 bg-white h-100">
                    <div class="text-muted">Billing Address</div>
                    <div class="fw-semibold" style="white-space: pre-line;"><?= esc($billingText ?: 'Not set') ?></div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-3">
                <div class="border rounded px-2 py-1 bg-white h-100">
                    <div class="text-muted">
                        Shipping Address
                        <?php if ($sameAsBilling && $billingText !== ''): ?>
                            <span class="badge bg-light text-secondary border ms-1" style="font-size: 0.68rem;">Same as Billing</span>
                        <?php endif; ?>
                    </div>
                    <div class="fw-semibold" style="white-space: pre-line;"><?= esc($shippingText ?: 'Not set') ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($invId > 0 && $custId > 0 && $canEditInv): ?>
<div class="modal fade inv-gst-address-modal" id="<?= $modalId ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-fullscreen-sm-down modal-dialog-scrollable">
        <div class="modal-content">
            <form action="<?= site_url('invoices/update-gst-address/' . $invId) ?>" method="post" class="d-flex flex-column h-100" style="min-height: 0; max-height: 100%; overflow: hidden;">
                <?= csrf_field() ?>
                <div class="modal-header py-2">
                    <h6 class="modal-title fw-bold mb-0">
                        <i class="fas fa-address-card text-primary me-2"></i>Update GST &amp; Address Details
                        <?php if ($custName !== ''): ?>
                            <span class="text-muted fw-normal">(<?= esc($custName) ?>)</span>
                        <?php endif; ?>
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-2 p-sm-3">
                    <!-- GST & Contact -->
                    <div class="card border shadow-none mb-2">
                        <div class="card-header py-2 bg-light">
                            <span class="fw-bold small text-uppercase"><i class="fas fa-file-invoice text-primary me-1"></i> GST &amp; Contact Details</span>
                        </div>
                        <div class="card-body p-2 p-sm-3">
                            <div class="row g-2">
                                <div class="col-12 col-sm-6 col-lg-3">
                                    <label class="form-label small fw-semibold mb-1">GST Type <span class="text-danger">*</span></label>
                                    <select name="gst_type" class="form-select form-select-sm no-select2" required>
                                        <?php foreach (['Regular', 'Composition', 'Unregistered', 'Consumer'] as $gt): ?>
                                            <option value="<?= $gt ?>" <?= $gstType === $gt ? 'selected' : '' ?>><?= $gt ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-sm-6 col-lg-3">
                                    <label class="form-label small fw-semibold mb-1">GSTIN</label>
                                    <input type="text" name="gstin" class="form-control form-control-sm text-uppercase" maxlength="15" placeholder="15-digit GSTIN" value="<?= esc($gstin) ?>" oninput="this.value=this.value.toUpperCase();">
                                </div>
                                <div class="col-12 col-sm-6 col-lg-3">
                                    <label class="form-label small fw-semibold mb-1">Phone</label>
                                    <input type="text" name="phone" class="form-control form-control-sm" maxlength="20" placeholder="Phone number" value="<?= esc($phone) ?>">
                                </div>
                                <div class="col-12 col-sm-6 col-lg-3">
                                    <label class="form-label small fw-semibold mb-1">WhatsApp</label>
                                    <input type="text" name="whatsapp_number" class="form-control form-control-sm" maxlength="20" placeholder="WhatsApp number" value="<?= esc($whatsapp) ?>">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Billing Address -->
                    <div class="card border shadow-none mb-2">
                        <div class="card-header py-2 bg-light">
                            <span class="fw-bold small text-uppercase"><i class="fas fa-map-marker-alt text-primary me-1"></i> Billing Address</span>
                        </div>
                        <div class="card-body p-2 p-sm-3">
                            <div class="row g-2">
                                <div class="col-12 col-md-6">
                                    <label class="form-label small fw-semibold mb-1">Address Line 1 <span class="text-danger">*</span></label>
                                    <input type="text" name="billing_address_line1" class="form-control form-control-sm ga-bill-l1" required maxlength="255" value="<?= esc($billLine1) ?>" placeholder="Door No, Street, Area">
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label small fw-semibold mb-1">Address Line 2</label>
                                    <input type="text" name="billing_address_line2" class="form-control form-control-sm ga-bill-l2" maxlength="255" value="<?= esc($billLine2) ?>" placeholder="Landmark / Locality">
                                </div>
                                <div class="col-12 col-sm-4">
                                    <label class="form-label small fw-semibold mb-1">City <span class="text-danger">*</span></label>
                                    <input type="text" name="billing_city" class="form-control form-control-sm ga-bill-city" required maxlength="100" value="<?= esc($billCity) ?>" placeholder="City">
                                </div>
                                <div class="col-12 col-sm-5">
                                    <label class="form-label small fw-semibold mb-1">State <span class="text-danger">*</span></label>
                                    <select name="billing_state_id" class="form-select form-select-sm no-select2 ga-bill-state" required>
                                        <option value="">-- Select State --</option>
                                        <?php foreach ($statesList as $st): ?>
                                            <option value="<?= (int) $st['id'] ?>" <?= $billStateId === (int) $st['id'] ? 'selected' : '' ?>>
                                                <?= esc($st['name']) ?><?= !empty($st['gst_state_code']) ? ' (' . esc($st['gst_state_code']) . ')' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-sm-3">
                                    <label class="form-label small fw-semibold mb-1">Pincode <span class="text-danger">*</span></label>
                                    <input type="text" name="billing_pincode" class="form-control form-control-sm ga-bill-pin" required maxlength="10" value="<?= esc($billPin) ?>" placeholder="Pincode">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Shipping Address -->
                    <div class="card border shadow-none mb-0">
                        <div class="card-header py-2 bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <span class="fw-bold small text-uppercase"><i class="fas fa-shipping-fast text-primary me-1"></i> Shipping Address</span>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input ga-same-billing" type="checkbox" name="same_as_billing" value="1" id="sameAsBilling_<?= $invId ?>" <?= $sameAsBilling ? 'checked' : '' ?>>
                                <label class="form-check-label small fw-semibold" for="sameAsBilling_<?= $invId ?>">Same as Billing Address</label>
                            </div>
                        </div>
                        <div class="card-body p-2 p-sm-3 ga-ship-wrap <?= $sameAsBilling ? 'd-none' : '' ?>">
                            <div class="row g-2">
                                <div class="col-12 col-md-6">
                                    <label class="form-label small fw-semibold mb-1">Address Line 1</label>
                                    <input type="text" name="shipping_address_line1" class="form-control form-control-sm ga-ship-l1" maxlength="255" value="<?= esc($shipLine1 ?: $billLine1) ?>" placeholder="Door No, Street, Area">
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label small fw-semibold mb-1">Address Line 2</label>
                                    <input type="text" name="shipping_address_line2" class="form-control form-control-sm ga-ship-l2" maxlength="255" value="<?= esc($shipLine2 ?: $billLine2) ?>" placeholder="Landmark / Locality">
                                </div>
                                <div class="col-12 col-sm-4">
                                    <label class="form-label small fw-semibold mb-1">City</label>
                                    <input type="text" name="shipping_city" class="form-control form-control-sm ga-ship-city" maxlength="100" value="<?= esc($shipCity ?: $billCity) ?>" placeholder="City">
                                </div>
                                <div class="col-12 col-sm-5">
                                    <label class="form-label small fw-semibold mb-1">State</label>
                                    <select name="shipping_state_id" class="form-select form-select-sm no-select2 ga-ship-state">
                                        <option value="">-- Select State --</option>
                                        <?php foreach ($statesList as $st): ?>
                                            <?php $selShipSt = $shipStateId ?: $billStateId; ?>
                                            <option value="<?= (int) $st['id'] ?>" <?= $selShipSt === (int) $st['id'] ? 'selected' : '' ?>>
                                                <?= esc($st['name']) ?><?= !empty($st['gst_state_code']) ? ' (' . esc($st['gst_state_code']) . ')' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-sm-3">
                                    <label class="form-label small fw-semibold mb-1">Pincode</label>
                                    <input type="text" name="shipping_pincode" class="form-control form-control-sm ga-ship-pin" maxlength="10" value="<?= esc($shipPin ?: $billPin) ?>" placeholder="Pincode">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="fas fa-save me-1"></i> Save GST &amp; Address Details
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
(function () {
    const modal = document.getElementById('<?= $modalId ?>');
    if (!modal || modal.dataset.gaBound === '1') return;
    modal.dataset.gaBound = '1';

    // Move modal to document.body so split-view overflow/stacking never clips it
    if (modal.parentElement !== document.body) {
        const existing = document.querySelectorAll('body > #<?= $modalId ?>');
        existing.forEach(el => { if (el !== modal) el.remove(); });
        document.body.appendChild(modal);
    }

    const chk = modal.querySelector('.ga-same-billing');
    const shipWrap = modal.querySelector('.ga-ship-wrap');
    if (chk && shipWrap) {
        chk.addEventListener('change', function () {
            if (this.checked) {
                shipWrap.classList.add('d-none');
            } else {
                shipWrap.classList.remove('d-none');
                // Copy current billing values if shipping fields are blank
                const pairs = [
                    ['.ga-bill-l1', '.ga-ship-l1'],
                    ['.ga-bill-l2', '.ga-ship-l2'],
                    ['.ga-bill-city', '.ga-ship-city'],
                    ['.ga-bill-state', '.ga-ship-state'],
                    ['.ga-bill-pin', '.ga-ship-pin'],
                ];
                pairs.forEach(([bSel, sSel]) => {
                    const bEl = modal.querySelector(bSel);
                    const sEl = modal.querySelector(sSel);
                    if (bEl && sEl && !sEl.value) {
                        sEl.value = bEl.value;
                    }
                });
            }
        });
    }
})();
</script>
<?php endif; ?>
