<?= $this->extend('layouts/master') ?>

<?= $this->section('content') ?>
<div class="container-fluid">
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0 text-dark"><?= $title ?></h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-end">
                <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= base_url('invoices') ?>">Invoices</a></li>
                <li class="breadcrumb-item active">Record Payment</li>
            </ol>
        </div>
    </div>

    <?php
    $pendingAmt = isset($pending_amount)
        ? round(max(0.0, (float) $pending_amount), 2)
        : round(max(0.0, (float) ($invoice['total_amount'] ?? 0) - (float) ($invoice['paid_amount'] ?? 0)), 2);
    $pendingAmtStr = number_format($pendingAmt, 2, '.', '');
    $availAdvances = $available_advances ?? [];
    $totAvailAdv   = array_sum(array_map(fn($a) => (float) ($a['unapplied_amount'] ?? 0), $availAdvances));
    ?>
    <div class="row">
        <!-- Invoice Summary -->
        <div class="col-md-5">
            <div class="card card-outline card-info">
                <div class="card-header">
                    <h3 class="card-title">Invoice Summary</h3>
                </div>
                <div class="card-body">
                    <table class="table table-sm">
                        <tr><th width="40%">Invoice #:</th><td><?= esc($invoice['invoice_number']) ?></td></tr>
                        <tr><th>Customer:</th><td><?= esc($invoice['customer_name']) ?></td></tr>
                        <tr><th>Total Amount:</th><td>₹<?= number_format($invoice['total_amount'], 2) ?></td></tr>
                        <tr><th>Amount Paid:</th><td class="text-success">₹<?= number_format($invoice['paid_amount'], 2) ?></td></tr>
                        <tr class="table-info">
                            <th class="fs-5">Pending Balance:</th>
                            <td class="fw-bold fs-5 text-primary">₹<?= number_format($pendingAmt, 2) ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Payment Form -->
        <div class="col-md-7">
            <?php if ($totAvailAdv > 0.005): ?>
                <div class="alert alert-info shadow-sm mb-3 py-2 px-3">
                    <i class="fas fa-wallet me-2"></i>
                    <strong>Customer Advance Available:</strong>
                    This customer has <strong>₹<?= number_format($totAvailAdv, 2) ?></strong> in unapplied advance.
                    You can apply it below or leave it at <strong>₹0.00</strong> to ignore.
                </div>
            <?php endif; ?>

            <div class="card card-outline card-success">
                <div class="card-header">
                    <h3 class="card-title">Receipt Details</h3>
                </div>
                <form action="<?= site_url('invoices/payment/' . $invoice['id']) ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Date <span class="text-danger">*</span></label>
                                    <input type="date" name="payment_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Total Amount / Gross Settlement <span class="text-danger">*</span></label>
                                    <input type="number" name="gross_settlement" id="gross_settlement" class="form-control fw-bold" step="any" min="0.01" value="<?= $pendingAmtStr ?>" required oninput="calculateFromGross()">
                                    <small class="text-muted">Invoice pending: <strong>₹<?= number_format($pendingAmt, 2) ?></strong>. Any extra amount paid will be saved as <strong>Customer Advance</strong>.</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label text-success fw-bold">Actual Cash/Bank Received</label>
                                    <input type="number" name="amount" id="net_amount" class="form-control fw-bold bg-light" step="any" value="<?= $pendingAmtStr ?>" readonly>
                                    <small class="text-muted" id="netAmountBreakdown">Net receipt after deductions &amp; advance</small>
                                </div>
                            </div>
                        </div>

                        <div id="invExcessAdvanceAlert" class="alert alert-warning py-2 px-3 mb-3 d-none">
                            <div class="fw-bold mb-1">
                                <i class="fas fa-info-circle me-1"></i>
                                Excess Payment Detected — Auto-Split to Customer Advance
                            </div>
                            <div class="small">
                                Excess amount will <strong>not</strong> be over-applied to this invoice:
                                <span class="ms-1 badge bg-success">Applied to Invoice: ₹<span id="invAppliedAmtLabel">0.00</span></span>
                                <span class="ms-1 badge bg-primary">Saved as Customer Advance: ₹<span id="invExcessAdvLabel">0.00</span></span>
                            </div>
                        </div>

                        <?php if (!empty($availAdvances)): ?>
                        <div class="border rounded p-2 mb-3 bg-light">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <span class="fw-bold small text-primary text-uppercase">
                                    <i class="fas fa-wallet me-1"></i> Apply Customer Advance <span class="text-muted fw-normal text-none">(Optional — leave 0 to ignore)</span>
                                </span>
                                <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" id="ignoreAllAdvBtn">
                                    Ignore All
                                </button>
                            </div>
                            <?php foreach ($availAdvances as $adv): ?>
                                <?php $avail = round((float) ($adv['unapplied_amount'] ?? 0), 2); ?>
                                <div class="row g-2 align-items-center mb-1">
                                    <div class="col-sm-6 small">
                                        <strong>Adv #<?= esc($adv['payment_number'] ?: $adv['id']) ?></strong>
                                        <span class="text-muted">(<?= !empty($adv['payment_date']) ? date('d/m/Y', strtotime($adv['payment_date'])) : '-' ?>)</span>
                                        <span class="badge bg-info text-dark ms-1">Avail: ₹<?= number_format($avail, 2) ?></span>
                                    </div>
                                    <div class="col-sm-4">
                                        <input type="number" step="0.01" min="0" max="<?= number_format($avail, 2, '.', '') ?>"
                                            name="apply_advances[<?= (int) $adv['id'] ?>]"
                                            class="form-control form-control-sm text-end inv-apply-adv-input"
                                            data-avail="<?= number_format($avail, 2, '.', '') ?>"
                                            value="0.00" oninput="calculateNetByAmount()">
                                    </div>
                                    <div class="col-sm-2 text-end d-flex gap-1 justify-content-end">
                                        <button type="button" class="btn btn-xs btn-outline-primary inv-use-adv-btn">Use</button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary inv-clear-adv-btn" title="Ignore">&times;</button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Discount</label>
                                    <div class="input-group">
                                        <input type="number" id="ded_discount_pct" class="form-control" placeholder="%" step="any" oninput="calculateFromPct('discount')">
                                        <input type="number" name="discount_amount" id="ded_discount" class="form-control" step="any" value="0" oninput="calculateNetByAmount()">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Mahimai</label>
                                    <div class="input-group">
                                        <input type="number" id="ded_mahimai_pct" class="form-control" placeholder="%" step="any" oninput="calculateFromPct('mahimai')">
                                        <input type="number" name="mahimai_amount" id="ded_mahimai" class="form-control" step="any" value="0" oninput="calculateNetByAmount()">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Postal</label>
                                    <input type="number" name="postal_charges" id="ded_postal" class="form-control" step="any" value="0" oninput="calculateNetByAmount()">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Mode <span class="text-danger" id="invModeReqStar">*</span></label>
                                    <select name="payment_mode" id="invPaymentMode" class="form-select" required>
                                        <option value="Cash">Cash</option>
                                        <option value="Bank Transfer">Bank Transfer</option>
                                        <option value="Cheque">Cheque</option>
                                        <option value="UPI">UPI</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Bank Account</label>
                                    <select name="bank_account_id" class="form-select">
                                        <option value="">-- Select Bank --</option>
                                        <?php foreach ($bank_accounts as $account): ?>
                                            <option value="<?= $account['id'] ?>">
                                                <?= esc($account['bank_name']) ?> (<?= esc($account['account_number']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Reference #</label>
                            <input type="text" name="reference_number" class="form-control" placeholder="Transaction ID, Cheque #, etc.">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-end gap-2">
                        <a href="<?= site_url('invoices/view/' . $invoice['id']) ?>" class="btn btn-secondary"><?= lang("App.cancel") ?></a>
                        <button type="submit" class="btn btn-success"><?= lang("App.save") ?> Receipt</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
const INV_MAX_PENDING = <?= json_encode($pendingAmt) ?>;

function calculateFromGross() {
    calculateFromPct('discount');
    calculateFromPct('mahimai');
    calculateNetByAmount();
}

function calculateFromPct(type) {
    const gross = parseFloat(document.getElementById('gross_settlement').value) || 0;
    const invoicePortion = Math.min(Math.max(0, gross), INV_MAX_PENDING);
    const pct = parseFloat(document.getElementById('ded_' + type + '_pct').value) || 0;
    const amountField = document.getElementById('ded_' + type);

    if (pct > 0) {
        const amount = (invoicePortion * pct) / 100;
        amountField.value = amount.toFixed(2);
    }
    calculateNetByAmount();
}

function calculateNetByAmount() {
    const gross = Math.max(0, parseFloat(document.getElementById('gross_settlement').value) || 0);
    const invoiceApplied = Math.min(gross, INV_MAX_PENDING);
    const excessAdvance = Math.max(0, +(gross - INV_MAX_PENDING).toFixed(2));
    const hasExcess = excessAdvance > 0.005;

    const discount = Math.max(0, parseFloat(document.getElementById('ded_discount').value) || 0);
    const mahimai = Math.max(0, parseFloat(document.getElementById('ded_mahimai').value) || 0);
    const postal = Math.max(0, parseFloat(document.getElementById('ded_postal').value) || 0);

    // Show/hide excess advance banner
    const excessAlert = document.getElementById('invExcessAdvanceAlert');
    if (excessAlert) {
        if (hasExcess) {
            excessAlert.classList.remove('d-none');
            document.getElementById('invAppliedAmtLabel').textContent = invoiceApplied.toFixed(2);
            document.getElementById('invExcessAdvLabel').textContent = excessAdvance.toFixed(2);
        } else {
            excessAlert.classList.add('d-none');
        }
    }

    let appliedAdv = 0;
    document.querySelectorAll('.inv-apply-adv-input').forEach(function (inp) {
        const row = inp.closest('.row');
        const useBtn = row?.querySelector('.inv-use-adv-btn');
        if (hasExcess) {
            inp.value = '0.00';
            inp.disabled = true;
            if (useBtn) useBtn.disabled = true;
            return;
        }
        inp.disabled = false;
        if (useBtn) useBtn.disabled = false;
        const maxA = parseFloat(inp.dataset.avail || 0) || 0;
        let v = parseFloat(inp.value || 0) || 0;
        if (v > maxA) { v = maxA; inp.value = v.toFixed(2); }
        if (v < 0) { v = 0; inp.value = '0.00'; }
        appliedAdv += v;
    });

    const net = Math.max(0, gross - discount - mahimai - postal - appliedAdv);
    document.getElementById('net_amount').value = net.toFixed(2);

    const breakdownEl = document.getElementById('netAmountBreakdown');
    if (breakdownEl) {
        if (hasExcess) {
            breakdownEl.innerHTML = 'Applied to Invoice: <strong class="text-success">₹' + invoiceApplied.toFixed(2) + '</strong> + Customer Advance: <strong class="text-primary">₹' + excessAdvance.toFixed(2) + '</strong>';
        } else if (appliedAdv > 0.005) {
            breakdownEl.innerHTML = 'Cash/Bank: <strong>₹' + net.toFixed(2) + '</strong> + Advance Applied: <strong class="text-primary">₹' + appliedAdv.toFixed(2) + '</strong>';
        } else {
            breakdownEl.textContent = 'Net receipt after deductions & advance';
        }
    }

    const modeSel = document.getElementById('invPaymentMode');
    const modeStar = document.getElementById('invModeReqStar');
    if (modeSel) modeSel.required = net > 0.005;
    if (modeStar) modeStar.style.display = net > 0.005 ? 'inline' : 'none';
}

document.addEventListener('click', function (e) {
    const useBtn = e.target.closest('.inv-use-adv-btn');
    if (useBtn) {
        const row = useBtn.closest('.row');
        const inp = row?.querySelector('.inv-apply-adv-input');
        if (!inp) return;
        const netNow = parseFloat(document.getElementById('net_amount').value) || 0;
        const curVal = parseFloat(inp.value) || 0;
        const avail = parseFloat(inp.dataset.avail || 0) || 0;
        const useAmt = Math.min(avail, netNow + curVal);
        inp.value = Math.max(0, useAmt).toFixed(2);
        calculateNetByAmount();
        return;
    }
    const clrBtn = e.target.closest('.inv-clear-adv-btn');
    if (clrBtn) {
        const row = clrBtn.closest('.row');
        const inp = row?.querySelector('.inv-apply-adv-input');
        if (inp) {
            inp.value = '0.00';
            calculateNetByAmount();
        }
        return;
    }
    if (e.target.closest('#ignoreAllAdvBtn')) {
        document.querySelectorAll('.inv-apply-adv-input').forEach(function (inp) {
            inp.value = '0.00';
        });
        calculateNetByAmount();
    }
});

document.addEventListener('DOMContentLoaded', calculateFromGross);
</script>

<?= $this->endSection() ?>
