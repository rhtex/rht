<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-3 align-items-center">
    <div class="col-sm-8"><h1 class="m-0"><i class="fas fa-file-invoice text-success me-2"></i><?= esc($title) ?></h1></div>
    <div class="col-sm-4 text-end">
        <a href="<?= site_url('gst_filings') ?>" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Back</a>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$v = static function (string $k, $def = '') use ($row, $prefill) {
    $val = old($k, $row[$k] ?? ($prefill[$k] ?? $def));
    return esc((string) $val);
};
$money = static function (string $k) use ($row) {
    $val = old($k, $row[$k] ?? 0);
    return esc(number_format((float) $val, 2, '.', ''));
};
$curType = old('return_type', $row['return_type'] ?? ($prefill['return_type'] ?? 'GSTR-3B'));
$curStatus = old('status', $row['status'] ?? 'Pending');
$moneyInput = static function (string $name, string $label, string $cls = 'col-6 col-md-3') use ($money) {
    return '<div class="' . $cls . '"><label class="form-label small mb-1">' . $label . '</label>'
        . '<input type="number" step="0.01" name="' . $name . '" id="f_' . $name . '" class="form-control form-control-sm gst-money" value="' . $money($name) . '"></div>';
};
?>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-1"></i> <?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<form action="<?= site_url('gst_filings/save') ?>" method="post" id="gstFilingForm">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) ($row['id'] ?? 0) ?>">

    <!-- 1. Return details -->
    <div class="card shadow-sm mb-3">
        <div class="card-header py-2"><strong><i class="fas fa-info-circle text-primary me-1"></i> Return Details</strong></div>
        <div class="card-body"><div class="row g-3">
            <div class="col-md-3">
                <label class="form-label small mb-1">Return Type *</label>
                <select name="return_type" id="f_return_type" class="form-select form-select-sm no-select2" required>
                    <?php foreach ($types as $k => $label): ?>
                        <option value="<?= esc($k) ?>" <?= $k === $curType ? 'selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2" id="periodWrap">
                <label class="form-label small mb-1">Tax Period (Month) *</label>
                <input type="month" name="tax_period" id="f_tax_period" class="form-control form-control-sm" value="<?= $v('tax_period') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Financial Year</label>
                <select name="financial_year" id="f_financial_year" class="form-select form-select-sm no-select2">
                    <?php $curFy = old('financial_year', $row['financial_year'] ?? ''); foreach ($fyList as $f): ?>
                        <option value="<?= esc($f) ?>" <?= $f === $curFy ? 'selected' : '' ?>><?= esc($f) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">GSTIN</label>
                <?php $gstinVal = (string) old('gstin', ($row['gstin'] ?? '') ?: $lastGstin); ?>
                <input type="text" name="gstin" class="form-control form-control-sm text-uppercase <?= $gstinVal !== '' ? 'bg-light' : '' ?>" maxlength="15" value="<?= esc($gstinVal) ?>" <?= $gstinVal !== '' ? 'readonly' : '' ?>>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Status</label>
                <select name="status" id="f_status" class="form-select form-select-sm no-select2">
                    <?php foreach ($statuses as $s): ?>
                        <option value="<?= esc($s) ?>" <?= $s === $curStatus ? 'selected' : '' ?>><?= esc($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small mb-1">Due Date</label>
                <input type="date" name="due_date" id="f_due_date" class="form-control form-control-sm" value="<?= $v('due_date') ?>">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small mb-1">Filed Date</label>
                <input type="date" name="filed_date" class="form-control form-control-sm" value="<?= $v('filed_date') ?>">
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label small mb-1">ARN (Acknowledgement Ref. No.)</label>
                <input type="text" name="arn" class="form-control form-control-sm" maxlength="40" value="<?= $v('arn') ?>">
            </div>
        </div></div>
    </div>

    <!-- 2. Approximate figures -->
    <div class="card shadow-sm mb-3">
        <div class="card-header py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <strong><i class="fas fa-calculator text-warning me-1"></i> Approximate / Estimated Figures (before filing)</strong>
            <button type="button" class="btn btn-sm btn-outline-primary" id="btnEstFromErp"><i class="fas fa-magic me-1"></i> Fill from ERP data</button>
        </div>
        <div class="card-body"><div class="row g-3">
            <?= $moneyInput('est_output_tax', 'Est. Output Tax') ?>
            <?= $moneyInput('est_itc', 'Est. ITC Available') ?>
            <?= $moneyInput('est_net_payable', 'Est. Net Payable') ?>
            <div class="col-12 small text-muted" id="erpHint"></div>
        </div></div>
    </div>

    <!-- 3. Actual filed -->
    <div class="card shadow-sm mb-3">
        <div class="card-header py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <strong><i class="fas fa-check-double text-success me-1"></i> Actual Filed Figures</strong>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="btnFiledFromErp"><i class="fas fa-copy me-1"></i> Start from ERP figures</button>
        </div>
        <div class="card-body">
            <div class="fw-semibold small text-muted mb-2">Outward supplies &amp; output tax liability</div>
            <div class="row g-3 mb-3">
                <?= $moneyInput('out_taxable', 'Taxable Value', 'col-6 col-md-2') ?>
                <?= $moneyInput('out_igst', 'IGST', 'col-6 col-md-2') ?>
                <?= $moneyInput('out_cgst', 'CGST', 'col-6 col-md-2') ?>
                <?= $moneyInput('out_sgst', 'SGST', 'col-6 col-md-2') ?>
                <?= $moneyInput('out_cess', 'Cess', 'col-6 col-md-2') ?>
                <div class="col-6 col-md-2"><label class="form-label small mb-1">Total Output Tax</label><div class="form-control form-control-sm bg-light fw-bold" id="calcOutput">0.00</div></div>
            </div>
            <div class="fw-semibold small text-muted mb-2">Input Tax Credit (ITC) claimed</div>
            <div class="row g-3 mb-3">
                <?= $moneyInput('itc_igst', 'ITC IGST', 'col-6 col-md-2') ?>
                <?= $moneyInput('itc_cgst', 'ITC CGST', 'col-6 col-md-2') ?>
                <?= $moneyInput('itc_sgst', 'ITC SGST', 'col-6 col-md-2') ?>
                <?= $moneyInput('itc_cess', 'ITC Cess', 'col-6 col-md-2') ?>
                <?= $moneyInput('itc_reversed', 'ITC Reversed', 'col-6 col-md-2') ?>
                <div class="col-6 col-md-2"><label class="form-label small mb-1">Net ITC</label><div class="form-control form-control-sm bg-light fw-bold" id="calcItc">0.00</div></div>
            </div>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label small mb-1">Net Tax Payable (Output &minus; Net ITC)</label><div class="form-control form-control-sm bg-light fw-bold" id="calcNet">0.00</div></div>
                <div class="col-md-8 small text-muted align-self-end" id="calcVsEst"></div>
            </div>
        </div>
    </div>

    <!-- 4. Payment -->
    <div class="card shadow-sm mb-3">
        <div class="card-header py-2"><strong><i class="fas fa-rupee-sign text-success me-1"></i> Payment Details</strong></div>
        <div class="card-body"><div class="row g-3">
            <?= $moneyInput('paid_igst', 'Cash Paid IGST', 'col-6 col-md-2') ?>
            <?= $moneyInput('paid_cgst', 'Cash Paid CGST', 'col-6 col-md-2') ?>
            <?= $moneyInput('paid_sgst', 'Cash Paid SGST', 'col-6 col-md-2') ?>
            <?= $moneyInput('paid_cess', 'Cash Paid Cess', 'col-6 col-md-2') ?>
            <div class="col-6 col-md-2"><label class="form-label small mb-1">Total Cash Paid</label><div class="form-control form-control-sm bg-light fw-bold" id="calcCash">0.00</div></div>
            <div class="col-12 d-none d-md-block"></div>
            <?= $moneyInput('interest', 'Interest', 'col-6 col-md-2') ?>
            <?= $moneyInput('late_fee', 'Late Fee', 'col-6 col-md-2') ?>
            <?= $moneyInput('penalty', 'Penalty', 'col-6 col-md-2') ?>
            <div class="col-6 col-md-3">
                <label class="form-label small mb-1">Payment Date</label>
                <input type="date" name="payment_date" class="form-control form-control-sm" value="<?= $v('payment_date') ?>">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small mb-1">Challan No. (CIN)</label>
                <input type="text" name="challan_no" class="form-control form-control-sm" maxlength="40" value="<?= $v('challan_no') ?>">
            </div>
        </div></div>
    </div>

    <!-- 5. Balances & notes -->
    <div class="card shadow-sm mb-3">
        <div class="card-header py-2"><strong><i class="fas fa-wallet text-info me-1"></i> Balances &amp; Notes</strong></div>
        <div class="card-body"><div class="row g-3">
            <?= $moneyInput('itc_carry_forward', 'ITC Carried Forward (closing balance)', 'col-6 col-md-3') ?>
            <?= $moneyInput('refund_claimed', 'Refund Claimed', 'col-6 col-md-3') ?>
            <div class="col-12">
                <label class="form-label small mb-1">Notes (reconciliation differences, mismatches in GSTR-2B, etc.)</label>
                <textarea name="notes" rows="3" class="form-control form-control-sm"><?= $v('notes') ?></textarea>
            </div>
        </div></div>
    </div>

    <div class="d-flex gap-2 mb-4">
        <button type="submit" class="btn btn-success"><i class="fas fa-save me-1"></i> Save Filing</button>
        <a href="<?= site_url('gst_filings') ?>" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>

<script>
(function() {
    const $ = (id) => document.getElementById(id);
    const num = (id) => parseFloat(($(id) || {}).value) || 0;
    const fmt = (n) => n.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    const typeEl = $('f_return_type'), periodEl = $('f_tax_period'), fyEl = $('f_financial_year'), dueEl = $('f_due_date');
    let erpCache = null;

    function fyOf(ym) {
        const [y, m] = ym.split('-').map(Number);
        const s = m >= 4 ? y : y - 1;
        return s + '-' + String((s + 1) % 100).padStart(2, '0');
    }
    function pad(n) { return String(n).padStart(2, '0'); }

    function isAnnual() { return ['GSTR-9', 'GSTR-9C'].includes(typeEl.value); }

    function syncPeriodUi() {
        const annual = isAnnual();
        $('periodWrap').style.display = annual ? 'none' : '';
        if (annual) periodEl.value = '';
    }

    function suggestDue() {
        if (dueEl.dataset.touched === '1') return;
        const t = typeEl.value;
        if (isAnnual()) {
            const fy = fyEl.value;
            if (fy) dueEl.value = (parseInt(fy.substr(0, 4), 10) + 1) + '-12-31';
            return;
        }
        if (!periodEl.value) return;
        let [y, m] = periodEl.value.split('-').map(Number);
        m += 1; if (m > 12) { m = 1; y++; }
        const day = {'GSTR-1': 11, 'GSTR-3B': 20, 'GSTR-2B': 14, 'CMP-08': 18}[t];
        if (day) dueEl.value = y + '-' + pad(m) + '-' + pad(day);
    }

    function onPeriodChange() {
        if (periodEl.value) fyEl.value = fyOf(periodEl.value);
        erpCache = null;
        suggestDue();
    }

    function recalc() {
        const out = num('f_out_igst') + num('f_out_cgst') + num('f_out_sgst') + num('f_out_cess');
        const itc = num('f_itc_igst') + num('f_itc_cgst') + num('f_itc_sgst') + num('f_itc_cess') - num('f_itc_reversed');
        const cash = num('f_paid_igst') + num('f_paid_cgst') + num('f_paid_sgst') + num('f_paid_cess');
        $('calcOutput').textContent = fmt(out);
        $('calcItc').textContent = fmt(itc);
        $('calcNet').textContent = fmt(out - itc);
        $('calcCash').textContent = fmt(cash);
        const est = num('f_est_net_payable');
        const hint = $('calcVsEst');
        if (est !== 0 || out !== 0) {
            const d = (out - itc) - est;
            hint.innerHTML = 'Filed vs estimate difference: <strong class="' + (Math.abs(d) < 1 ? 'text-success' : 'text-danger') + '">' + (d >= 0 ? '+' : '-') + fmt(Math.abs(d)) + '</strong>';
        } else { hint.textContent = ''; }
    }

    async function loadErp() {
        if (erpCache) return erpCache;
        const q = (!isAnnual() && periodEl.value)
            ? 'period=' + encodeURIComponent(periodEl.value)
            : 'fy=' + encodeURIComponent(fyEl.value);
        const res = await fetch('<?= site_url('gst_filings/erp-figures') ?>?' + q + '&reversed=' + encodeURIComponent(num('f_itc_reversed')), {headers: {'X-Requested-With': 'XMLHttpRequest'}});
        if (!res.ok) throw new Error('Could not load ERP figures');
        erpCache = await res.json();
        return erpCache;
    }
    const setVal = (id, v) => { const el = $(id); if (el) el.value = (Math.round(v * 100) / 100).toFixed(2); };
    const erpBreakdown = (e) => 'ERP ITC: bills ' + fmt(e.itc_gross) + ' \u2212 debit notes ' + fmt(e.debit_note_itc)
        + ' \u2212 recorded reversal ' + fmt(e.itc_reversed) + ' = ' + fmt(e.itc_total)
        + '. GSTR-3B Table 5 (Bought Notes Exempt/Non-GST Inward Supplies): ' + fmt(e.bought_notes_inward || 0)
        + ' (' + (e.bought_notes_count || 0) + ' entries).'
        + ' Rule 37 exposure (bills unpaid > 180 days, not included): ' + fmt(e.rule37_exposure) + '.';

    $('btnEstFromErp').addEventListener('click', async function() {
        try {
            const e = await loadErp();
            setVal('f_est_output_tax', e.output_tax);
            setVal('f_est_itc', e.itc_total);
            setVal('f_est_net_payable', e.net_payable);
            $('erpHint').textContent = 'ERP computed from invoices (less sales returns) and bills (less debit notes) of vendors with a GSTIN for the selected period. ' + erpBreakdown(e);
            recalc();
        } catch (err) { alert(err.message); }
    });

    $('btnFiledFromErp').addEventListener('click', async function() {
        try {
            const e = await loadErp();
            setVal('f_out_taxable', e.taxable);
            setVal('f_out_igst', e.igst); setVal('f_out_cgst', e.cgst); setVal('f_out_sgst', e.sgst);
            setVal('f_itc_igst', e.itc_igst); setVal('f_itc_cgst', e.itc_cgst); setVal('f_itc_sgst', e.itc_sgst);
            $('erpHint').textContent = 'Filed fields were pre-filled from ERP figures (ITC is net of debit notes). Edit them to match the actual return you filed. ' + erpBreakdown(e);
            recalc();
        } catch (err) { alert(err.message); }
    });

    dueEl.addEventListener('input', function() { dueEl.dataset.touched = '1'; });
    typeEl.addEventListener('change', function() { syncPeriodUi(); erpCache = null; suggestDue(); });
    periodEl.addEventListener('change', onPeriodChange);
    fyEl.addEventListener('change', function() { erpCache = null; suggestDue(); });
    document.querySelectorAll('.gst-money').forEach(function(el) { el.addEventListener('input', recalc); });
    $('f_itc_reversed').addEventListener('input', function() { erpCache = null; });

    if (dueEl.value) dueEl.dataset.touched = '1';
    syncPeriodUi();
    if (!isAnnual() && periodEl.value) {
        fyEl.value = fyOf(periodEl.value);
    } else if (!fyEl.value) {
        fyEl.selectedIndex = Math.max(0, Array.from(fyEl.options).findIndex(o => o.value === fyOf(new Date().toISOString().substr(0, 7))));
    }
    suggestDue();
    recalc();
})();
</script>
<?= $this->endSection() ?>
