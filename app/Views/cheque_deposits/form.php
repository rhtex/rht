<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h1 class="m-0"><i class="fas fa-money-check-alt text-primary me-2"></i><?= esc($title) ?></h1>
    <a href="<?= site_url('cheque_deposits') ?>" class="btn btn-sm btn-secondary">
        <i class="fas fa-arrow-left me-1"></i> Back to Cheque Deposits
    </a>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$isEdit = !empty($deposit);
$actionUrl = $isEdit ? site_url('cheque_deposits/update/' . $deposit['id']) : site_url('cheque_deposits/store');

$selectedPaymentId = old('invoice_payment_id', $deposit['invoice_payment_id'] ?? ($prefill_payment['id'] ?? ''));
$selectedCustId    = old('customer_id', $deposit['customer_id'] ?? ($prefill_payment['customer_id'] ?? ''));
$selectedBankId    = old('bank_account_id', $deposit['bank_account_id'] ?? ($prefill_payment['bank_account_id'] ?? ''));
$chequeNumber      = old('cheque_number', $deposit['cheque_number'] ?? ($prefill_payment['reference_number'] ?? ''));
$chequeDate        = old('cheque_date', $deposit['cheque_date'] ?? ($prefill_payment['payment_date'] ?? date('Y-m-d')));
$chequeBankName    = old('cheque_bank_name', $deposit['cheque_bank_name'] ?? '');
$depositDate       = old('deposit_date', $deposit['deposit_date'] ?? date('Y-m-d'));
$amount            = old('amount', $deposit['amount'] ?? ($prefill_payment['amount'] ?? ''));
$status            = old('status', $deposit['status'] ?? 'Deposited');
$notes             = old('notes', $deposit['notes'] ?? ($prefill_payment['notes'] ?? ''));
?>

<div class="card shadow-sm">
    <div class="card-header text-white py-2 px-3">
        <h6 class="mb-0 fw-bold text-uppercase">
            <i class="fas fa-university me-1"></i> <?= $isEdit ? 'Update Cheque Deposit' : 'Deposit Received Cheque' ?>
        </h6>
    </div>
    <form method="post" action="<?= $actionUrl ?>">
        <?= csrf_field() ?>
        <div class="card-body">
            <?php if (!empty($pending_payments)): ?>
            <div class="alert alert-light border mb-3">
                <label class="form-label fw-bold text-primary mb-1">
                    <i class="fas fa-link me-1"></i> Link Received Customer Cheque Payment (Optional)
                </label>
                <select name="invoice_payment_id" id="invoicePaymentSelect" class="form-select select2">
                    <option value="">-- Manual Entry / Select Received Cheque Payment --</option>
                    <?php foreach ($pending_payments as $pmt): ?>
                        <option value="<?= (int) $pmt['id'] ?>"
                            data-customer="<?= (int) $pmt['customer_id'] ?>"
                            data-cheque="<?= esc($pmt['reference_number'] ?? '') ?>"
                            data-date="<?= esc($pmt['payment_date'] ?? '') ?>"
                            data-amount="<?= esc($pmt['amount'] ?? '') ?>"
                            data-notes="<?= esc($pmt['notes'] ?? '') ?>"
                            <?= ((string) $selectedPaymentId === (string) $pmt['id']) ? 'selected' : '' ?>>
                            <?= esc($pmt['customer_name'] ?? 'Customer') ?> |
                            Chq: <?= esc($pmt['reference_number'] ?: $pmt['payment_number']) ?> |
                            <?= date('d M Y', strtotime($pmt['payment_date'])) ?> |
                            ₹<?= number_format((float) $pmt['amount'], 2) ?>
                            <?= !empty($pmt['invoice_number']) ? ' (' . esc($pmt['invoice_number']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">Selecting a received cheque payment auto-fills Customer, Cheque Number, Date, and Amount.</div>
            </div>
            <?php endif; ?>

            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Deposit #</label>
                    <input type="text" name="deposit_number" class="form-control fw-bold bg-light" value="<?= esc($deposit_number) ?>" readonly>
                </div>
                <div class="col-md-5">
                    <label class="form-label fw-semibold">Customer <span class="text-danger">*</span></label>
                    <select name="customer_id" id="customerIdSelect" class="form-select select2" required>
                        <option value="">-- Select Customer --</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= ((string) $selectedCustId === (string) $c['id']) ? 'selected' : '' ?>>
                                <?= esc($c['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                    <select name="status" id="statusSelect" class="form-select" required>
                        <?php foreach (['Received', 'Deposited', 'Cleared', 'Bounced'] as $st): ?>
                            <option value="<?= $st ?>" <?= ($status === $st) ? 'selected' : '' ?>><?= $st ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Cheque Number <span class="text-danger">*</span></label>
                    <input type="text" name="cheque_number" id="chequeNumberInput" class="form-control fw-bold" value="<?= esc($chequeNumber) ?>" placeholder="e.g. 007344" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Cheque Date <span class="text-danger">*</span></label>
                    <input type="date" name="cheque_date" id="chequeDateInput" class="form-control" value="<?= esc($chequeDate) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Customer's Bank</label>
                    <input type="text" name="cheque_bank_name" class="form-control" value="<?= esc($chequeBankName) ?>" placeholder="e.g. KVB, CUB, HDFC">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Amount (₹) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="amount" id="amountInput" class="form-control text-end fw-bold" value="<?= esc($amount) ?>" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Deposit To Bank Account</label>
                    <select name="bank_account_id" id="bankAccountSelect" class="form-select select2">
                        <option value="">-- Select Bank Account --</option>
                        <?php foreach ($bank_accounts as $b): ?>
                            <option value="<?= (int) $b['id'] ?>" <?= ((string) $selectedBankId === (string) $b['id']) ? 'selected' : '' ?>>
                                <?= esc($b['bank_name']) ?> (<?= esc($b['account_number']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Deposit Date</label>
                    <input type="date" name="deposit_date" class="form-control" value="<?= esc($depositDate) ?>">
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold">Notes</label>
                    <textarea name="notes" id="notesInput" rows="2" class="form-control" placeholder="Optional remarks..."><?= esc($notes) ?></textarea>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="<?= site_url('cheque_deposits') ?>" class="btn btn-secondary btn-sm">Cancel</a>
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fas fa-save me-1"></i> <?= $isEdit ? 'Update Cheque Deposit' : 'Save Cheque Deposit' ?>
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const pmtSelect = document.getElementById('invoicePaymentSelect');
    if (pmtSelect) {
        $(pmtSelect).on('change select2:select', function() {
            const opt = this.options[this.selectedIndex];
            if (!opt || !opt.value) return;
            const custId = opt.getAttribute('data-customer') || '';
            const cheque = opt.getAttribute('data-cheque') || '';
            const dt     = opt.getAttribute('data-date') || '';
            const amt    = opt.getAttribute('data-amount') || '';
            const notes  = opt.getAttribute('data-notes') || '';

            if (custId) {
                $('#customerIdSelect').val(custId).trigger('change.select2');
            }
            if (cheque) document.getElementById('chequeNumberInput').value = cheque;
            if (dt) document.getElementById('chequeDateInput').value = dt;
            if (amt) document.getElementById('amountInput').value = amt;
            if (notes) document.getElementById('notesInput').value = notes;
        });
    }
});
</script>
<?= $this->endSection() ?>
