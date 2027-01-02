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
                <li class="breadcrumb-item"><a href="<?= base_url('bills') ?>">Bills</a></li>
                <li class="breadcrumb-item active">Record Payment</li>
            </ol>
        </div>
    </div>

    <div class="row">
        <?php
        $pendingAmt = isset($pending_amount)
            ? round(max(0.0, (float) $pending_amount), 2)
            : round(max(0.0, (float) ($bill['total_amount'] ?? 0) - (float) ($bill['paid_amount'] ?? 0)), 2);
        $pendingAmtStr = number_format($pendingAmt, 2, '.', '');
        ?>
        <!-- Bill Summary -->
        <div class="col-md-5">
            <div class="card card-outline card-info">
                <div class="card-header">
                    <h3 class="card-title">Bill Summary</h3>
                </div>
                <div class="card-body">
                    <table class="table table-sm">
                        <tr>
                            <th>Bill Number:</th>
                            <td><?= esc($bill['bill_number']) ?></td>
                        </tr>
                        <tr>
                            <th>Vendor:</th>
                            <td><?= esc($bill['vendor_name']) ?></td>
                        </tr>
                        <tr>
                            <th>Bill Date:</th>
                            <td><?= date('d/m/Y', strtotime($bill['bill_date'])) ?></td>
                        </tr>
                        <tr>
                            <th>Due Date:</th>
                            <td><?= date('d/m/Y', strtotime($bill['due_date'])) ?></td>
                        </tr>
                        <tr>
                            <th>Total Amount:</th>
                            <td class="fw-bold">₹<?= number_format($bill['total_amount'], 2) ?></td>
                        </tr>
                        <tr>
                            <th>Paid Amount:</th>
                            <td class="text-success">₹<?= number_format($bill['paid_amount'], 2) ?></td>
                        </tr>
                        <tr class="table-warning">
                            <th>Pending Balance Due:</th>
                            <td class="fw-bold fs-5">₹<?= number_format($pendingAmt, 2) ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Payment Form -->
        <div class="col-md-7">
            <?php
            $totAvailAdv = array_sum(array_map(fn($a) => (float) ($a['unapplied_amount'] ?? 0), $available_advances ?? []));
            $totAvailCred = array_sum(array_map(fn($c) => (float) ($c['balance'] ?? 0), $available_credits ?? []));
            ?>
            <?php if ($totAvailAdv > 0.005 || $totAvailCred > 0.005): ?>
                <div class="alert alert-info shadow-sm mb-3">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Advance / Credit Available:</strong>
                    This vendor already has
                    <?php if ($totAvailAdv > 0.005): ?>
                        <strong>₹<?= number_format($totAvailAdv, 2) ?></strong> in unapplied Advance
                    <?php endif; ?>
                    <?php if ($totAvailAdv > 0.005 && $totAvailCred > 0.005): ?> and <?php endif; ?>
                    <?php if ($totAvailCred > 0.005): ?>
                        <strong>₹<?= number_format($totAvailCred, 2) ?></strong> in unused Vendor Credit
                    <?php endif; ?>.
                    You can apply it below to settle this bill!
                </div>
            <?php endif; ?>
            <div class="card card-outline card-success">
                <div class="card-header">
                    <h3 class="card-title">Payment Details</h3>
                </div>
                <form action="<?= site_url('bills/payment/' . $bill['id']) ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Payment Date <span class="text-danger">*</span></label>
                                    <input type="date" name="payment_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Gross Settlement Amount <span class="text-danger">*</span></label>
                                    <input type="number" name="gross_settlement" id="gross_settlement" class="form-control fw-bold" step="any" min="0.01" max="<?= $pendingAmtStr ?>" value="<?= $pendingAmtStr ?>" required oninput="calculateFromGross()">
                                    <small class="text-muted">Pending bill balance to settle (Max: ₹<?= number_format($pendingAmt, 2) ?>)</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label text-success fw-bold">Amount to Pay (Cash/Bank)</label>
                                    <input type="number" name="amount" id="net_amount" class="form-control fw-bold bg-light" step="any" max="<?= $pendingAmtStr ?>" value="<?= $pendingAmtStr ?>" readonly>
                                    <small class="text-muted">Net pending payment after all deductions</small>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Post-sale Discount</label>
                                    <div class="input-group">
                                        <input type="number" id="ded_discount_pct" class="form-control" placeholder="%" step="any" oninput="calculateFromPct('discount')">
                                        <input type="number" name="discount_amount" id="ded_discount" class="form-control" step="any" value="0.00" oninput="calculateNetByAmount()">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Mahimai Amount</label>
                                    <div class="input-group">
                                        <input type="number" id="ded_mahimai_pct" class="form-control" placeholder="%" step="any" oninput="calculateFromPct('mahimai')">
                                        <input type="number" name="mahimai_amount" id="ded_mahimai" class="form-control" step="any" value="0.00" oninput="calculateNetByAmount()">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Postal Charges</label>
                                    <input type="number" name="postal_charges" id="ded_postal" class="form-control" step="any" value="0.00" oninput="calculateNetByAmount()">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Payment Mode <span class="text-danger">*</span></label>
                                    <select name="payment_mode" class="form-select" required>
                                        <option value="Bank Transfer" selected>Bank Transfer</option>
                                        <option value="Cash">Cash</option>
                                        <option value="Cheque">Cheque</option>
                                        <option value="UPI">UPI</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Bank Account <span class="text-danger" id="bankReqStar">*</span></label>
                                    <select name="bank_account_id" id="bankAccountSelect" class="form-select" required>
                                        <option value="">-- Select Bank Account --</option>
                                        <?php foreach ($bank_accounts as $account): ?>
                                            <option value="<?= $account['id'] ?>" <?= (isset($bill['bank_account_id']) && $bill['bank_account_id'] == $account['id']) ? 'selected' : '' ?>>
                                                <?= esc($account['bank_name']) ?> - <?= esc($account['account_number']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <?php if (!empty($available_advances) || !empty($available_credits)): ?>
                        <div class="border rounded p-2 mb-3 bg-light">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <span class="fw-bold small text-primary text-uppercase">
                                    <i class="fas fa-wallet me-1"></i> Apply Existing Advance / Unused Credit <span class="text-muted fw-normal text-none">(Optional — leave 0 to ignore)</span>
                                </span>
                                <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" id="billIgnoreAllAdvBtn">Ignore All</button>
                            </div>
                            <?php foreach ($available_advances ?? [] as $adv): ?>
                                <?php $avail = (float) ($adv['unapplied_amount'] ?? 0); ?>
                                <div class="row g-2 align-items-center mb-1">
                                    <div class="col-sm-6 small">
                                        <strong>Advance #<?= esc($adv['payment_number']) ?></strong>
                                        <span class="text-muted">(<?= date('d/m/Y', strtotime($adv['payment_date'])) ?>)</span>
                                        <span class="badge bg-info text-dark ms-1">Avail: ₹<?= number_format($avail, 2) ?></span>
                                    </div>
                                    <div class="col-sm-4">
                                        <input type="number" step="0.01" min="0" max="<?= number_format($avail, 2, '.', '') ?>"
                                            name="apply_advances[<?= (int) $adv['id'] ?>]"
                                            class="form-control form-control-sm text-end apply-credit-input"
                                            data-avail="<?= number_format($avail, 2, '.', '') ?>"
                                            value="0.00" oninput="calculateNetByAmount()">
                                    </div>
                                    <div class="col-sm-2 text-end">
                                        <button type="button" class="btn btn-xs btn-outline-primary use-avail-btn">Use</button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            <?php foreach ($available_credits ?? [] as $cred): ?>
                                <?php $avail = (float) ($cred['balance'] ?? 0); ?>
                                <div class="row g-2 align-items-center mb-1">
                                    <div class="col-sm-6 small">
                                        <strong>Credit <?= esc($cred['reference_no'] ?: ('CN-' . $cred['id'])) ?></strong>
                                        <span class="text-muted">(<?= !empty($cred['credit_note_date']) ? date('d/m/Y', strtotime($cred['credit_note_date'])) : '-' ?>)</span>
                                        <span class="badge bg-warning text-dark ms-1">Avail: ₹<?= number_format($avail, 2) ?></span>
                                    </div>
                                    <div class="col-sm-4">
                                        <input type="number" step="0.01" min="0" max="<?= number_format($avail, 2, '.', '') ?>"
                                            name="apply_credits[<?= (int) $cred['id'] ?>]"
                                            class="form-control form-control-sm text-end apply-credit-input"
                                            data-avail="<?= number_format($avail, 2, '.', '') ?>"
                                            value="0.00" oninput="calculateNetByAmount()">
                                    </div>
                                    <div class="col-sm-2 text-end">
                                        <button type="button" class="btn btn-xs btn-outline-primary use-avail-btn">Use</button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

                        <script>
                        const MAX_PENDING_AMOUNT = <?= json_encode($pendingAmt) ?>;

                        function calculateFromGross() {
                            const grossEl = document.getElementById('gross_settlement');
                            let grossVal = parseFloat(grossEl.value) || 0;
                            if (grossVal > MAX_PENDING_AMOUNT) {
                                grossVal = MAX_PENDING_AMOUNT;
                                grossEl.value = grossVal.toFixed(2);
                            }
                            calculateFromPct('discount');
                            calculateFromPct('mahimai');
                            calculateNetByAmount();
                        }

                        function calculateFromPct(type) {
                            const gross = parseFloat(document.getElementById('gross_settlement').value) || 0;
                            const pct = parseFloat(document.getElementById('ded_' + type + '_pct').value) || 0;
                            const amountField = document.getElementById('ded_' + type);

                            if (pct > 0) {
                                const amount = (gross * pct) / 100;
                                amountField.value = amount.toFixed(2);
                            }
                            calculateNetByAmount();
                        }

                        function calculateNetByAmount() {
                            const gross = parseFloat(document.getElementById('gross_settlement').value) || 0;
                            const discount = parseFloat(document.getElementById('ded_discount').value) || 0;
                            const mahimai = parseFloat(document.getElementById('ded_mahimai').value) || 0;
                            const postal = parseFloat(document.getElementById('ded_postal').value) || 0;

                            let appliedAdvCred = 0;
                            document.querySelectorAll('.apply-credit-input').forEach(inp => {
                                const maxA = parseFloat(inp.dataset.avail || 0) || 0;
                                let v = parseFloat(inp.value || 0) || 0;
                                if (v > maxA) { v = maxA; inp.value = v.toFixed(2); }
                                if (v < 0) { v = 0; inp.value = '0.00'; }
                                appliedAdvCred += v;
                            });

                            const net = Math.max(0, gross - discount - mahimai - postal - appliedAdvCred);
                            document.getElementById('net_amount').value = net.toFixed(2);

                            const bankSel = document.getElementById('bankAccountSelect');
                            const bankStar = document.getElementById('bankReqStar');
                            if (bankSel) {
                                bankSel.required = net > 0.005;
                            }
                            if (bankStar) {
                                bankStar.style.display = net > 0.005 ? 'inline' : 'none';
                            }
                        }

                        document.addEventListener('click', function(e) {
                            const btn = e.target.closest('.use-avail-btn');
                            if (!btn) return;
                            const row = btn.closest('.row');
                            const inp = row?.querySelector('.apply-credit-input');
                            if (!inp) return;
                            const netNow = parseFloat(document.getElementById('net_amount').value) || 0;
                            const curVal = parseFloat(inp.value) || 0;
                            const avail = parseFloat(inp.dataset.avail || 0) || 0;
                            const useAmt = Math.min(avail, netNow + curVal);
                            inp.value = Math.max(0, useAmt).toFixed(2);
                            calculateNetByAmount();
                        });

                        document.getElementById('billIgnoreAllAdvBtn')?.addEventListener('click', function() {
                            document.querySelectorAll('.apply-credit-input').forEach(function(inp) {
                                inp.value = '0.00';
                            });
                            calculateNetByAmount();
                        });

                        document.addEventListener('DOMContentLoaded', calculateNetByAmount);
                        </script>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label class="form-label">Reference Number (Transaction ID)</label>
                                    <input type="text" name="reference_number" class="form-control" placeholder="Cheque number, transaction ID, etc.">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label class="form-label">Notes</label>
                                    <textarea name="notes" class="form-control" rows="3" placeholder="Additional payment notes..."></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <div class="d-flex justify-content-end gap-2">
                            <a href="<?= site_url('bills/view/' . $bill['id']) ?>" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-check"></i> Record Payment
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
