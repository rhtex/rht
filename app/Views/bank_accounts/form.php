<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= isset($account) ? lang('App.edit') . ' Bank Account' : lang('App.add_new') . ' Bank Account' ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-2">
    <div class="col-sm-6">
        <h1><?= isset($account) ? lang('App.edit') . ' Bank Account' : lang('App.add_new') . ' Bank Account' ?></h1>
    </div>
    <div class="col-sm-6">
        <a href="<?= site_url('bank_accounts') ?>" class="btn btn-secondary float-sm-end">
            <i class="fas fa-arrow-left"></i> Back
        </a>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title"><?= isset($account) ? lang('App.edit') . ' Account Details' : 'New Account Details' ?></h3>
    </div>
    <form action="<?= isset($account) ? site_url('bank_accounts/update/'.$account['id']) : site_url('bank_accounts/store') ?>" method="post">
        <?= csrf_field() ?>
        <div class="card-body">
            <?php if (session()->has('errors')) : ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                    <?php foreach (session('errors') as $error) : ?>
                        <li><?= $error ?></li>
                    <?php endforeach ?>
                    </ul>
                </div>
            <?php endif ?>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="bank_name_select" class="form-label">Bank Name <span class="text-danger" id="bank_name_required_star">*</span></label>
                    <?php
                    $currentBankName = trim((string) old('bank_name', $account['bank_name'] ?? ''));
                    $bankNamesList   = array_column($indian_banks ?? [], 'bank_name');
                    $isKnownBank     = $currentBankName !== '' && in_array($currentBankName, $bankNamesList, true);
                    $isOtherBank     = $currentBankName !== '' && !$isKnownBank;
                    ?>
                    <select id="bank_name_select" class="form-select select2" required>
                        <option value="">-- Select Bank --</option>
                        <?php foreach ($indian_banks ?? [] as $ib): ?>
                            <option value="<?= esc($ib['bank_name']) ?>" <?= ($currentBankName === $ib['bank_name']) ? 'selected' : '' ?>>
                                <?= esc($ib['bank_name']) ?><?= !empty($ib['short_code']) ? ' (' . esc($ib['short_code']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                        <option value="__other__" <?= $isOtherBank ? 'selected' : '' ?>>Other (Enter Manually)</option>
                    </select>
                    <input type="text" id="bank_name_manual" class="form-control mt-2 <?= $isOtherBank ? '' : 'd-none' ?>" value="<?= esc($isOtherBank ? $currentBankName : '') ?>" placeholder="Enter bank name manually..." <?= $isOtherBank ? 'required' : '' ?>>
                    <input type="hidden" name="bank_name" id="bank_name" value="<?= esc($currentBankName) ?>">
                </div>

                <div class="col-md-6 mb-3">
                    <label for="account_type" class="form-label">Account Category <span class="text-danger">*</span></label>
                    <select class="form-select" name="account_type" id="account_type" required>
                        <option value="Bank" <?= old('account_type', $account['account_type'] ?? 'Bank') === 'Bank' ? 'selected' : '' ?>>Bank</option>
                        <option value="Cash" <?= old('account_type', $account['account_type'] ?? '') === 'Cash' ? 'selected' : '' ?>>Cash</option>
                    </select>
                </div>

                <div class="col-md-6 mb-3">
                    <label for="account_sub_type" class="form-label">Account Type <span class="text-danger">*</span></label>
                    <?php
                    $curMode    = old('account_type', $account['account_type'] ?? 'Bank');
                    $curSubType = old('account_sub_type', $account['account_sub_type'] ?? ($curMode === 'Cash' ? 'Cash in Hand' : 'Current Account'));
                    ?>
                    <select class="form-select" name="account_sub_type" id="account_sub_type" data-selected="<?= esc($curSubType) ?>" required></select>
                </div>

                <div class="col-md-6 mb-3">
                    <label for="account_name" class="form-label">Account Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="account_name" id="account_name" value="<?= esc(old('account_name', $account['account_name'] ?? '')) ?>" placeholder="Auto-populated from Bank / Branch / Type" required>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="account_number" class="form-label">Account Number <span class="text-danger" id="account_number_required_star">*</span></label>
                    <input type="text" class="form-control" name="account_number" id="account_number" value="<?= old('account_number', str_starts_with((string) ($account['account_number'] ?? ''), 'CASH-') ? '' : ($account['account_number'] ?? '')) ?>" required>
                </div>

                <div class="col-md-6 mb-3">
                    <label for="branch_name" class="form-label">Branch Name <span class="text-danger" id="branch_name_required_star">*</span></label>
                    <input type="text" class="form-control" name="branch_name" id="branch_name" value="<?= old('branch_name', ($account['branch_name'] ?? '') === 'N/A' ? '' : ($account['branch_name'] ?? '')) ?>" required>
                </div>

                <div class="col-md-6 mb-3" id="ifsc_code_container">
                    <label for="ifsc_code" class="form-label">IFSC Code <span class="text-danger">*</span></label>
                    <input type="text" class="form-control text-uppercase" name="ifsc_code" id="ifsc_code" maxlength="11" minlength="11" placeholder="e.g. SBIN0001234" value="<?= old('ifsc_code', ($account['ifsc_code'] ?? '') === 'N/A' ? '' : ($account['ifsc_code'] ?? '')) ?>" required>
                    <div class="form-text">Must be exactly 11 alphanumeric characters (Bank accounts only).</div>
                </div>

                <div class="col-md-6 mb-3">
                    <label for="current_balance" class="form-label">Current/Opening Balance</label>
                    <input type="number" step="any" class="form-control" name="current_balance" id="current_balance" value="<?= old('current_balance', $account['current_balance'] ?? '0.00') ?>">
                </div>

                <div class="col-md-6 mb-3">
                    <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                    <select class="form-select" name="status" id="status" required>
                        <option value="active" <?= old('status', $account['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= old('status', $account['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> <?= isset($account) ? 'Update Account' : 'Save Account' ?>
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const accountTypeSelect = document.getElementById('account_type');
    const subTypeSelect = document.getElementById('account_sub_type');
    const accountNameInput = document.getElementById('account_name');
    const ifscContainer = document.getElementById('ifsc_code_container');
    const ifscInput = document.getElementById('ifsc_code');
    const accNoInput = document.getElementById('account_number');
    const branchInput = document.getElementById('branch_name');
    const accNoReqStar = document.getElementById('account_number_required_star');
    const branchReqStar = document.getElementById('branch_name_required_star');

    const bankSubTypes = ['Current Account', 'Savings Account', 'Overdraft (OD)', 'Cash Credit (CC)', 'Loan Account', 'Fixed Deposit'];
    const cashSubTypes = ['Cash in Hand', 'Petty Cash', 'Undeposited Funds'];
    let accountNameManuallyEdited = <?= !empty($account['account_name']) ? 'true' : 'false' ?>;

    if (accountNameInput) {
        accountNameInput.addEventListener('input', function () {
            accountNameManuallyEdited = this.value.trim() !== '';
        });
    }

    function populateSubTypes() {
        if (!accountTypeSelect || !subTypeSelect) return;
        const isCash = accountTypeSelect.value === 'Cash';
        const list = isCash ? cashSubTypes : bankSubTypes;
        const desired = subTypeSelect.dataset.selected || subTypeSelect.value || list[0];
        subTypeSelect.innerHTML = '';
        list.forEach(optVal => {
            const opt = document.createElement('option');
            opt.value = optVal;
            opt.textContent = optVal;
            if (optVal === desired) opt.selected = true;
            subTypeSelect.appendChild(opt);
        });
        if (!list.includes(subTypeSelect.value)) {
            subTypeSelect.value = list[0];
        }
        subTypeSelect.dataset.selected = subTypeSelect.value;
    }

    function autoPopulateAccountName() {
        if (!accountNameInput || accountNameManuallyEdited) return;
        const isCash = accountTypeSelect && accountTypeSelect.value === 'Cash';
        const subType = subTypeSelect ? subTypeSelect.value : '';
        if (isCash) {
            accountNameInput.value = subType || 'Cash in Hand';
            return;
        }
        const bName = bankHidden ? bankHidden.value.trim() : '';
        const brName = branchInput ? branchInput.value.trim() : '';
        if (bName && brName) {
            accountNameInput.value = `${bName} - ${brName}`;
        } else if (bName && subType) {
            accountNameInput.value = `${bName} (${subType})`;
        } else if (bName) {
            accountNameInput.value = bName;
        }
    }

    const bankSelect = document.getElementById('bank_name_select');
    const bankManual = document.getElementById('bank_name_manual');
    const bankHidden = document.getElementById('bank_name');
    const bankReqStar = document.getElementById('bank_name_required_star');

    function syncBankName() {
        if (!bankSelect || !bankManual || !bankHidden) return;
        const isCash = accountTypeSelect && accountTypeSelect.value === 'Cash';
        if (bankSelect.value === '__other__') {
            bankManual.classList.remove('d-none');
            if (isCash) {
                bankManual.removeAttribute('required');
            } else {
                bankManual.setAttribute('required', 'required');
            }
            bankHidden.value = bankManual.value.trim();
        } else {
            bankManual.classList.add('d-none');
            bankManual.removeAttribute('required');
            bankHidden.value = bankSelect.value;
        }
    }

        if (bankSelect && bankManual) {
            $(bankSelect).on('change select2:select', function () {
                syncBankName();
                autoPopulateAccountName();
                if (this.value === '__other__') {
                    bankManual.focus();
                }
            });
            bankManual.addEventListener('input', function () {
                syncBankName();
                autoPopulateAccountName();
            });
            syncBankName();
        }
        if (branchInput) {
            branchInput.addEventListener('input', autoPopulateAccountName);
        }
        if (subTypeSelect) {
            subTypeSelect.addEventListener('change', function () {
                subTypeSelect.dataset.selected = this.value;
                autoPopulateAccountName();
            });
        }

    function toggleIfscField() {
        if (!accountTypeSelect || !ifscContainer || !ifscInput) return;

        if (accountTypeSelect.value === 'Cash') {
            ifscContainer.style.display = 'none';
            ifscInput.removeAttribute('required');
            ifscInput.value = '';
            if (bankSelect) bankSelect.removeAttribute('required');
            if (bankReqStar) bankReqStar.style.display = 'none';
            if (accNoInput) accNoInput.removeAttribute('required');
            if (accNoReqStar) accNoReqStar.style.display = 'none';
            if (branchInput) branchInput.removeAttribute('required');
            if (branchReqStar) branchReqStar.style.display = 'none';
        } else {
            ifscContainer.style.display = '';
            ifscInput.setAttribute('required', 'required');
            if (bankSelect) bankSelect.setAttribute('required', 'required');
            if (bankReqStar) bankReqStar.style.display = '';
            if (accNoInput) accNoInput.setAttribute('required', 'required');
            if (accNoReqStar) accNoReqStar.style.display = '';
            if (branchInput) branchInput.setAttribute('required', 'required');
            if (branchReqStar) branchReqStar.style.display = '';
        }
        populateSubTypes();
        syncBankName();
        autoPopulateAccountName();
    }

    if (accountTypeSelect) {
        accountTypeSelect.addEventListener('change', toggleIfscField);
        toggleIfscField();
    }

    if (ifscInput) {
        ifscInput.addEventListener('input', function () {
            this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
        });
    }
});
</script>
<?= $this->endSection() ?>
