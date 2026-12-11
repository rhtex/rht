<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?>Record Vendor Payment / Advance<?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
    <div>
        <h1 class="h3 mb-0"><i class="fas fa-money-bill-wave text-success me-2"></i>Record Vendor Payment / Advance</h1>
        <small class="text-muted">Pay multiple bills in a single transfer and/or record excess as Supplier Advance</small>
    </div>
    <div class="d-flex gap-2">
        <?php if (!empty($selected_vendor_id)): ?>
            <a href="<?= site_url('vendors/view/' . (int) $selected_vendor_id) ?>" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left me-1"></i> Back to Vendor
            </a>
        <?php endif; ?>
        <a href="<?= site_url('payments') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-list me-1"></i> Payments List
        </a>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<form action="<?= site_url('payments/store') ?>" method="post" id="multiVendorPaymentForm">
    <?= csrf_field() ?>

    <div id="vpAdvanceAlertContainer"></div>

    <div class="card card-outline card-success shadow-sm mb-3">
        <div class="card-header py-2">
            <h5 class="card-title mb-0 fw-bold"><i class="fas fa-exchange-alt me-2 text-success"></i>Transfer Details</h5>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Vendor <span class="text-danger">*</span></label>
                    <select name="vendor_id" id="vpVendorSelect" class="form-select select2" required>
                        <option value="">-- Select Vendor --</option>
                        <?php $curVend = old('vendor_id', $selected_vendor_id ?? ''); ?>
                        <?php foreach ($vendors as $v): ?>
                            <option value="<?= (int) $v['id'] ?>" <?= ((string) $curVend === (string) $v['id']) ? 'selected' : '' ?>>
                                <?= esc($v['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Total Payment Amount (₹)</label>
                    <div class="input-group">
                        <input type="number" step="0.01" min="0" name="total_transfer_amount" id="vpTotalTransfer"
                            class="form-control fw-bold text-success" value="<?= esc(old('total_transfer_amount', '0.00')) ?>" placeholder="0.00">
                        <button type="button" class="btn btn-outline-primary" id="vpAutoAllocateBtn" title="Auto-allocate oldest bills first">
                            Auto-Fill Bills
                        </button>
                    </div>
                    <div class="form-text">Enter ₹0 if settling purely from existing Advance/Credit; excess is saved as Advance.</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Payment Date <span class="text-danger">*</span></label>
                    <input type="date" name="payment_date" class="form-control" value="<?= esc(old('payment_date', date('Y-m-d'))) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Payment Mode <span class="text-danger">*</span></label>
                    <?php $curMode = old('payment_mode', 'Bank Transfer'); ?>
                    <select name="payment_mode" class="form-select" required>
                        <?php foreach (['Bank Transfer', 'UPI', 'Cash', 'Cheque', 'Credit Card', 'Debit Card', 'Other'] as $m): ?>
                            <option value="<?= $m ?>" <?= $curMode === $m ? 'selected' : '' ?>><?= $m ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Paid Through (Account) <span class="text-danger" id="vpBankReqStar">*</span></label>
                    <select name="bank_account_id" id="vpBankSelect" class="form-select" required>
                        <option value="">-- Select Account --</option>
                        <?php $curBank = old('bank_account_id', ''); ?>
                        <?php foreach ($bank_accounts as $ba): ?>
                            <option value="<?= (int) $ba['id'] ?>" <?= ((string) $curBank === (string) $ba['id']) ? 'selected' : '' ?>>
                                <?= esc($ba['bank_name']) ?><?= !empty($ba['account_number']) ? ' (' . esc($ba['account_number']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Reference / UTR #</label>
                    <input type="text" name="reference_number" class="form-control" value="<?= esc(old('reference_number', '')) ?>" placeholder="UTR / Cheque / Ref #">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Notes</label>
                    <input type="text" name="notes" class="form-control" value="<?= esc(old('notes', '')) ?>" placeholder="Optional notes">
                </div>
            </div>
        </div>
    </div>

    <div id="vpAdvanceApplyCard" class="card card-outline card-info shadow-sm mb-3 d-none">
        <div class="card-header py-2">
            <h5 class="card-title mb-0 fw-bold text-info"><i class="fas fa-wallet me-2"></i>Apply Existing Advance / Unused Credit</h5>
        </div>
        <div class="card-body py-2" id="vpAdvanceApplyBody"></div>
    </div>

    <div class="card card-outline card-primary shadow-sm mb-3">
        <div class="card-header py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="card-title mb-0 fw-bold"><i class="fas fa-file-invoice-dollar me-2 text-primary"></i>Allocate to Unpaid Bills (Optional)</h5>
            <button type="button" class="btn btn-xs btn-outline-secondary" id="vpClearAllocBtn">Clear Allocations</button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Bill #</th>
                            <th>Bill Date</th>
                            <th class="text-end">Bill Total</th>
                            <th class="text-end">Balance Due</th>
                            <th class="text-end" style="width: 150px;">Discount (₹)</th>
                            <th class="text-end" style="width: 180px;">Payment (₹)</th>
                            <th class="text-end" style="width: 95px;">Quick</th>
                        </tr>
                    </thead>
                    <tbody id="vpBillsBody">
                        <?php if (empty($selected_vendor_id)): ?>
                            <tr><td colspan="7" class="text-center py-4 text-muted">Select a vendor above to load unpaid bills.</td></tr>
                        <?php elseif (empty($unpaid_bills)): ?>
                            <tr><td colspan="7" class="text-center py-4 text-muted">No unpaid bills for this vendor. The full payment amount will be recorded as <strong>Supplier Advance</strong>.</td></tr>
                        <?php else: ?>
                            <?php foreach ($unpaid_bills as $b): ?>
                                <?php $bal = (float) ($b['balance'] ?? 0); ?>
                                <tr class="vp-bill-row" data-bill-id="<?= (int) $b['id'] ?>" data-balance="<?= number_format($bal, 2, '.', '') ?>">
                                    <td class="fw-semibold">
                                        <a href="<?= site_url('bills/view/' . (int) $b['id']) ?>" target="_blank"><?= esc($b['bill_number']) ?></a>
                                    </td>
                                    <td><?= !empty($b['bill_date']) ? date('d/m/Y', strtotime($b['bill_date'])) : '-' ?></td>
                                    <td class="text-end">₹<?= number_format((float) ($b['total_amount'] ?? 0), 2) ?></td>
                                    <td class="text-end fw-bold text-danger">₹<?= number_format($bal, 2) ?></td>
                                    <td>
                                        <input type="number" step="0.01" min="0" max="<?= number_format($bal, 2, '.', '') ?>"
                                            name="allocations[<?= (int) $b['id'] ?>][discount_amount]"
                                            class="form-control form-control-sm text-end vp-disc-input" value="0.00">
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0" max="<?= number_format($bal, 2, '.', '') ?>"
                                            name="allocations[<?= (int) $b['id'] ?>][pay_amount]"
                                            class="form-control form-control-sm text-end fw-bold vp-pay-input" value="0.00">
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-xs btn-outline-success vp-pay-full-btn">Full</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-light">
            <div class="row align-items-center g-2">
                <div class="col-md-8 d-flex flex-wrap gap-4">
                    <div>
                        <span class="small text-muted d-block">Total Transfer</span>
                        <strong class="fs-5 text-dark" id="vpSumTransfer">₹0.00</strong>
                    </div>
                    <div>
                        <span class="small text-muted d-block">Allocated to Bills</span>
                        <strong class="fs-5 text-primary" id="vpSumAllocated">₹0.00</strong>
                    </div>
                    <div>
                        <span class="small text-muted d-block">Advance (Unapplied)</span>
                        <strong class="fs-5 text-info" id="vpSumAdvance">₹0.00</strong>
                    </div>
                </div>
                <div class="col-md-4 text-md-end">
                    <div id="vpOverAllocAlert" class="text-danger small fw-semibold mb-1 d-none">
                        Allocated amount exceeds Total Payment Amount!
                    </div>
                    <button type="submit" class="btn btn-success px-4" id="vpSubmitBtn">
                        <i class="fas fa-check-circle me-1"></i> Save Payment
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function() {
    const tbody = document.getElementById('vpBillsBody');
    const totalInp = document.getElementById('vpTotalTransfer');
    const submitBtn = document.getElementById('vpSubmitBtn');
    const overAlert = document.getElementById('vpOverAllocAlert');
    const advAlertContainer = document.getElementById('vpAdvanceAlertContainer');
    const advApplyCard = document.getElementById('vpAdvanceApplyCard');
    const advApplyBody = document.getElementById('vpAdvanceApplyBody');
    const bankSel = document.getElementById('vpBankSelect');
    const bankStar = document.getElementById('vpBankReqStar');

    const fmt = (n) => '₹' + Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const round2 = (n) => Math.round((Number(n || 0) + Number.EPSILON) * 100) / 100;
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));

    function renderAdvancesAndCredits(advances, credits) {
        const advs = advances || [];
        const creds = credits || [];
        let totAdv = 0, totCred = 0;
        advs.forEach(a => totAdv = round2(totAdv + (parseFloat(a.unapplied_amount || 0) || 0)));
        creds.forEach(c => totCred = round2(totCred + (parseFloat(c.balance || 0) || 0)));

        if (totAdv <= 0.005 && totCred <= 0.005) {
            if (advAlertContainer) advAlertContainer.innerHTML = '';
            if (advApplyCard) advApplyCard.classList.add('d-none');
            if (advApplyBody) advApplyBody.innerHTML = '';
            return;
        }

        const msgParts = [];
        if (totAdv > 0.005) msgParts.push(`<strong>${fmt(totAdv)}</strong> in unapplied Advance`);
        if (totCred > 0.005) msgParts.push(`<strong>${fmt(totCred)}</strong> in unused Vendor Credit`);
        if (advAlertContainer) {
            advAlertContainer.innerHTML = `<div class="alert alert-info shadow-sm mb-3"><i class="fas fa-info-circle me-2"></i><strong>Advance / Credit Available:</strong> This vendor already has ${msgParts.join(' and ')}. You can apply it below against the bills instead of paying again.</div>`;
        }

        let html = '';
        advs.forEach(a => {
            const avail = round2(parseFloat(a.unapplied_amount || 0) || 0);
            const dStr = a.payment_date ? a.payment_date.split('-').reverse().join('/') : '-';
            html += `<div class="row g-2 align-items-center py-1 border-bottom">
                <div class="col-md-7 small"><strong>Advance #${esc(a.payment_number)}</strong> <span class="text-muted">(${esc(dStr)})</span> <span class="badge bg-info text-dark ms-1">Avail: ${fmt(avail)}</span></div>
                <div class="col-md-3"><input type="number" step="0.01" min="0" max="${avail.toFixed(2)}" name="apply_advances[${a.id}]" class="form-control form-control-sm text-end vp-apply-credit" data-avail="${avail.toFixed(2)}" value="0.00"></div>
                <div class="col-md-2 text-end"><button type="button" class="btn btn-xs btn-outline-primary vp-use-credit-btn">Use Full</button></div>
            </div>`;
        });
        creds.forEach(c => {
            const avail = round2(parseFloat(c.balance || 0) || 0);
            const dStr = c.credit_note_date ? c.credit_note_date.split('-').reverse().join('/') : '-';
            const label = c.reference_no || ('CN-' + c.id);
            html += `<div class="row g-2 align-items-center py-1 border-bottom">
                <div class="col-md-7 small"><strong>Credit ${esc(label)}</strong> <span class="text-muted">(${esc(dStr)})</span> <span class="badge bg-warning text-dark ms-1">Avail: ${fmt(avail)}</span></div>
                <div class="col-md-3"><input type="number" step="0.01" min="0" max="${avail.toFixed(2)}" name="apply_credits[${c.id}]" class="form-control form-control-sm text-end vp-apply-credit" data-avail="${avail.toFixed(2)}" value="0.00"></div>
                <div class="col-md-2 text-end"><button type="button" class="btn btn-xs btn-outline-primary vp-use-credit-btn">Use Full</button></div>
            </div>`;
        });
        if (advApplyBody) advApplyBody.innerHTML = html;
        if (advApplyCard) advApplyCard.classList.remove('d-none');
    }

    function recalcSummary() {
        const transfer = round2(parseFloat(totalInp?.value || 0) || 0);
        let appliedCredits = 0;
        document.querySelectorAll('.vp-apply-credit').forEach(inp => {
            const maxA = round2(parseFloat(inp.dataset.avail || 0) || 0);
            let v = round2(Math.max(0, parseFloat(inp.value || 0) || 0));
            if (v > maxA) { v = maxA; inp.value = v.toFixed(2); }
            appliedCredits = round2(appliedCredits + v);
        });
        const totalFunds = round2(transfer + appliedCredits);

        if (bankSel) bankSel.required = transfer > 0.005;
        if (bankStar) bankStar.style.display = transfer > 0.005 ? 'inline' : 'none';

        let allocated = 0;
        document.querySelectorAll('.vp-bill-row').forEach(tr => {
            const bal = parseFloat(tr.dataset.balance || 0) || 0;
            const discEl = tr.querySelector('.vp-disc-input');
            const payEl  = tr.querySelector('.vp-pay-input');
            let disc = round2(Math.max(0, parseFloat(discEl?.value || 0) || 0));
            let pay  = round2(Math.max(0, parseFloat(payEl?.value || 0) || 0));
            if (pay + disc > bal) {
                pay = round2(Math.max(0, bal - disc));
                if (payEl) payEl.value = pay.toFixed(2);
            }
            allocated = round2(allocated + pay);
        });

        const diff = round2(totalFunds - allocated);
        document.getElementById('vpSumTransfer').textContent = fmt(totalFunds);
        document.getElementById('vpSumAllocated').textContent = fmt(allocated);

        const advEl = document.getElementById('vpSumAdvance');
        if (diff < -0.005) {
            advEl.textContent = fmt(0);
            overAlert?.classList.remove('d-none');
            if (submitBtn) submitBtn.disabled = true;
        } else {
            advEl.textContent = fmt(transfer > 0.005 ? Math.max(0, diff) : 0);
            overAlert?.classList.add('d-none');
            if (submitBtn) submitBtn.disabled = false;
        }
    }

    function renderBills(bills) {
        if (!bills || !bills.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">No unpaid bills for this vendor. The full payment amount will be recorded as <strong>Supplier Advance</strong>.</td></tr>';
            recalcSummary();
            return;
        }
        tbody.innerHTML = bills.map(b => {
            const bal = parseFloat(b.balance || 0) || 0;
            const dStr = b.bill_date ? b.bill_date.split('-').reverse().join('/') : '-';
            const esc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
            return `<tr class="vp-bill-row" data-bill-id="${b.id}" data-balance="${bal.toFixed(2)}">
                <td class="fw-semibold"><a href="<?= site_url('bills/view/') ?>${b.id}" target="_blank">${esc(b.bill_number)}</a></td>
                <td>${esc(dStr)}</td>
                <td class="text-end">${fmt(b.total_amount)}</td>
                <td class="text-end fw-bold text-danger">${fmt(bal)}</td>
                <td><input type="number" step="0.01" min="0" max="${bal.toFixed(2)}" name="allocations[${b.id}][discount_amount]" class="form-control form-control-sm text-end vp-disc-input" value="0.00"></td>
                <td><input type="number" step="0.01" min="0" max="${bal.toFixed(2)}" name="allocations[${b.id}][pay_amount]" class="form-control form-control-sm text-end fw-bold vp-pay-input" value="0.00"></td>
                <td class="text-end"><button type="button" class="btn btn-xs btn-outline-success vp-pay-full-btn">Full</button></td>
            </tr>`;
        }).join('');
        recalcSummary();
    }

    $('#vpVendorSelect').on('change', function() {
        const vid = $(this).val();
        if (!vid) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">Select a vendor above to load unpaid bills.</td></tr>';
            renderAdvancesAndCredits([], []);
            recalcSummary();
            return;
        }
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm me-2"></div>Loading unpaid bills...</td></tr>';
        fetch('<?= site_url('payments/vendor-bills/') ?>' + vid)
            .then(r => r.json())
            .then(data => {
                renderAdvancesAndCredits(data.advances || [], data.credits || []);
                renderBills(data.bills || []);
            })
            .catch(() => {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-danger">Failed to load vendor bills.</td></tr>';
            });
    });

    document.addEventListener('input', function(e) {
        if (e.target.matches('#vpTotalTransfer, .vp-pay-input, .vp-disc-input, .vp-apply-credit')) {
            recalcSummary();
        }
    });

    document.addEventListener('click', function(e) {
        const useBtn = e.target.closest('.vp-use-credit-btn');
        if (useBtn) {
            const inp = useBtn.closest('.row')?.querySelector('.vp-apply-credit');
            if (inp) {
                inp.value = (parseFloat(inp.dataset.avail || 0) || 0).toFixed(2);
                recalcSummary();
            }
            return;
        }
        const fullBtn = e.target.closest('.vp-pay-full-btn');
        if (fullBtn) {
            const tr = fullBtn.closest('.vp-bill-row');
            const bal = round2(parseFloat(tr.dataset.balance || 0) || 0);
            const disc = round2(parseFloat(tr.querySelector('.vp-disc-input')?.value || 0) || 0);
            const payEl = tr.querySelector('.vp-pay-input');
            if (payEl) payEl.value = round2(Math.max(0, bal - disc)).toFixed(2);

            let sum = 0;
            document.querySelectorAll('.vp-pay-input').forEach(inp => { sum = round2(sum + (parseFloat(inp.value || 0) || 0)); });
            if (totalInp && (parseFloat(totalInp.value || 0) || 0) < sum) {
                totalInp.value = sum.toFixed(2);
            }
            recalcSummary();
        }
    });

    document.getElementById('vpAutoAllocateBtn')?.addEventListener('click', function() {
        let appliedCredits = 0;
        document.querySelectorAll('.vp-apply-credit').forEach(inp => { appliedCredits = round2(appliedCredits + (parseFloat(inp.value || 0) || 0)); });
        let rem = round2((parseFloat(totalInp?.value || 0) || 0) + appliedCredits);
        if (rem <= 0) {
            alert('Please enter Total Payment Amount or apply an Advance / Credit first.');
            totalInp?.focus();
            return;
        }
        document.querySelectorAll('.vp-bill-row').forEach(tr => {
            const bal = round2(parseFloat(tr.dataset.balance || 0) || 0);
            const disc = round2(parseFloat(tr.querySelector('.vp-disc-input')?.value || 0) || 0);
            const maxPay = round2(Math.max(0, bal - disc));
            const give = round2(Math.min(rem, maxPay));
            const payEl = tr.querySelector('.vp-pay-input');
            if (payEl) payEl.value = give.toFixed(2);
            rem = round2(rem - give);
        });
        recalcSummary();
    });

    document.getElementById('vpClearAllocBtn')?.addEventListener('click', function() {
        document.querySelectorAll('.vp-pay-input, .vp-disc-input').forEach(inp => { inp.value = '0.00'; });
        recalcSummary();
    });

    renderAdvancesAndCredits(<?= json_encode($available_advances ?? []) ?>, <?= json_encode($available_credits ?? []) ?>);
    recalcSummary();
})();
</script>
<?= $this->endSection() ?>
