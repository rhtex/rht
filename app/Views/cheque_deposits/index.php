<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h1 class="m-0"><i class="fas fa-money-check-alt text-primary me-2"></i><?= esc($title) ?></h1>
    <?php if (can('cheque_deposit.create')): ?>
        <a href="<?= site_url('cheque_deposits/create') ?>" class="btn btn-primary btn-sm">
            <i class="fas fa-plus me-1"></i> New Cheque Deposit
        </a>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- Summary Stat Cards -->
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="bt-stat bt-g-blue">
            <div class="bt-stat-label">Total Cheques</div>
            <div class="bt-stat-value"><?= (int) ($stats['total_count'] ?? 0) ?></div>
            <div class="small opacity-75">₹<?= format_inr((float) ($stats['total_amount'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="bt-stat bt-g-amber">
            <div class="bt-stat-label">Received (To Deposit)</div>
            <div class="bt-stat-value"><?= (int) ($stats['received_count'] ?? 0) ?></div>
            <div class="small opacity-75">₹<?= format_inr((float) ($stats['received_amount'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="bt-stat bt-g-purple">
            <div class="bt-stat-label">Deposited</div>
            <div class="bt-stat-value"><?= (int) ($stats['deposited_count'] ?? 0) ?></div>
            <div class="small opacity-75">₹<?= format_inr((float) ($stats['deposited_amount'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="bt-stat bt-g-teal">
            <div class="bt-stat-label">Rescheduled</div>
            <div class="bt-stat-value"><?= (int) ($stats['rescheduled_count'] ?? 0) ?></div>
            <div class="small opacity-75">₹<?= format_inr((float) ($stats['rescheduled_amount'] ?? 0)) ?></div>
        </div>
    </div>
</div>

<!-- Filter Card -->
<div class="card shadow-sm mb-3">
    <div class="card-header py-2 text-white d-flex justify-content-between align-items-center" style="cursor: pointer;" data-bs-toggle="collapse" data-bs-target="#filterCollapse" aria-expanded="false">
        <span><i class="fas fa-filter me-1"></i> Filters</span>
        <i class="fas fa-plus filter-toggle-icon"></i>
    </div>
    <div id="filterCollapse" class="collapse <?= (!empty($filters['search']) || !in_array(($filters['status'] ?? 'active'), ['active', ''], true) || !empty($filters['customer_id']) || !empty($filters['bank_account_id'])) ? 'show' : '' ?>">
        <div class="card-body py-2">
            <form method="get" action="<?= site_url('cheque_deposits') ?>" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label mb-1">Search</label>
                    <input type="text" name="search" class="form-control form-control-sm" value="<?= esc($filters['search'] ?? '') ?>" placeholder="Deposit #, Cheque #, Customer...">
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="active" <?= ($filters['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Without Cleared</option>
                        <option value="all" <?= ($filters['status'] ?? 'active') === 'all' ? 'selected' : '' ?>>All Statuses</option>
                        <?php foreach (['Received', 'Rescheduled', 'Deposited', 'Cleared', 'Bounced'] as $st): ?>
                            <option value="<?= $st ?>" <?= ($filters['status'] ?? '') === $st ? 'selected' : '' ?>><?= $st ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label mb-1">Customer</label>
                    <select name="customer_id" class="form-select form-select-sm select2">
                        <option value="">All Customers</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= ((string) ($filters['customer_id'] ?? '') === (string) $c['id']) ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-1">Deposit Bank</label>
                    <select name="bank_account_id" class="form-select form-select-sm select2">
                        <option value="">All Banks</option>
                        <?php foreach ($bank_accounts as $b): ?>
                            <option value="<?= $b['id'] ?>" <?= ((string) ($filters['bank_account_id'] ?? '') === (string) $b['id']) ? 'selected' : '' ?>><?= esc($b['bank_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="fas fa-search me-1"></i> Apply</button>
                    <a href="<?= site_url('cheque_deposits') ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Deposits List -->
<div class="card shadow-sm">
    <div class="card-body p-0">
        <!-- Mobile List -->
        <div class="erp-mobile-list p-2 bg-light">
            <?php if (empty($deposits)): ?>
                <div class="text-center py-4 text-muted">No cheque deposit records found.</div>
            <?php else: ?>
                <?php foreach ($deposits as $row): ?>
                    <a href="<?= site_url('cheque_deposits/view/' . $row['id']) ?>" class="erp-mobile-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-dark"><?= esc($row['deposit_number']) ?> &middot; Chq #<?= esc($row['cheque_number']) ?></span>
                            <?php
                            $badgeClass = match ($row['status']) {
                                'Cleared'     => 'bg-success',
                                'Deposited'   => 'bg-primary',
                                'Rescheduled' => 'bg-info text-dark',
                                'Bounced'     => 'bg-danger',
                                default     => 'bg-warning text-dark',
                            };
                            ?>
                            <span class="badge <?= $badgeClass ?>"><?= esc($row['status']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-1 small text-muted">
                            <span><?= esc($row['customer_name'] ?? '-') ?> &middot; <?= date('d M Y', strtotime($row['cheque_date'])) ?></span>
                            <span class="fw-bold text-dark">₹<?= format_inr((float) $row['amount']) ?></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Desktop Table -->
        <div class="table-responsive erp-desktop-wrap">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 45px;">#</th>
                        <th>Deposit #</th>
                        <th>Customer</th>
                        <th>Cheque Details</th>
                        <th>Deposit Bank & Date</th>
                        <th class="text-end">Amount</th>
                        <th class="text-center">Status</th>
                        <th class="text-end" style="width: 190px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($deposits)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="fas fa-money-check-alt fa-3x mb-3 text-secondary"></i>
                                <p class="mb-2">No cheque deposit records found.</p>
                                <?php if (can('cheque_deposit.create')): ?>
                                    <a href="<?= site_url('cheque_deposits/create') ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-plus me-1"></i> Record First Cheque Deposit
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($deposits as $i => $row): ?>
                            <tr class="cheque-row" data-href="<?= esc(site_url('cheque_deposits/view/' . $row['id'])) ?>" style="cursor: pointer;">
                                <td class="text-muted"><?= $i + 1 ?></td>
                                <td>
                                    <span class="fw-bold font-monospace text-primary"><?= esc($row['deposit_number']) ?></span>
                                    <?php if (!empty($row['invoice_number'])): ?>
                                        <div class="small text-muted">Inv: <?= esc($row['invoice_number']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="fw-semibold"><?= esc($row['customer_name'] ?? '-') ?></td>
                                <td>
                                    <div class="fw-bold font-monospace"><?= esc($row['cheque_number']) ?></div>
                                    <div class="small text-muted">
                                        <?= date('d M Y', strtotime($row['cheque_date'])) ?>
                                        <?php if (!empty($row['cheque_bank_name'])): ?>
                                            &middot; <?= esc($row['cheque_bank_name']) ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if (!empty($row['bank_name'])): ?>
                                        <div class="fw-semibold"><?= esc($row['bank_name']) ?></div>
                                        <div class="small text-muted"><?= !empty($row['deposit_date']) ? date('d M Y', strtotime($row['deposit_date'])) : '-' ?></div>
                                    <?php else: ?>
                                        <span class="text-muted small">Not deposited yet</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end fw-bold">₹<?= format_inr((float) $row['amount']) ?></td>
                                <td class="text-center">
                                    <?php
                                    $badgeClass = match ($row['status']) {
                                        'Cleared'     => 'bg-success',
                                        'Deposited'   => 'bg-primary',
                                        'Rescheduled' => 'bg-info text-dark',
                                        'Bounced'     => 'bg-danger',
                                        default     => 'bg-warning text-dark',
                                    };
                                    ?>
                                    <span class="badge <?= $badgeClass ?>"><?= esc($row['status']) ?></span>
                                    <?php if ((int) ($row['redeposit_count'] ?? 0) > 0): ?>
                                        <div class="mt-1"><span class="badge bg-info text-dark">Redeposited x<?= (int) $row['redeposit_count'] ?></span></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <?php if (can('cheque_deposit.edit')): ?>
                                            <?php if (in_array($row['status'], ['Received', 'Rescheduled'], true)): ?>
                                                <button type="button" class="btn btn-outline-primary" title="Deposit to Bank"
                                                    onclick="openDepositModal(<?= (int) $row['id'] ?>, '<?= esc($row['cheque_number']) ?>')">
                                                    <i class="fas fa-university"></i>
                                                </button>
                                                <button type="button" class="btn btn-outline-info text-dark" title="Reschedule Cheque"
                                                    onclick="openGeneralRescheduleModal(<?= (int) $row['id'] ?>, '<?= esc($row['cheque_number']) ?>', '<?= esc($row['deposit_date'] ?? '') ?>')">
                                                    <i class="fas fa-calendar-alt"></i>
                                                </button>
                                                <button type="button" class="btn btn-outline-warning text-dark" title="Balance Failed"
                                                    onclick="openRescheduleModal(<?= (int) $row['id'] ?>, '<?= esc($row['cheque_number']) ?>', '<?= esc($row['deposit_date'] ?? '') ?>')">
                                                    <i class="fas fa-calendar-times"></i>
                                                </button>
                                            <?php elseif ($row['status'] === 'Deposited'): ?>
                                                <button type="button" class="btn btn-outline-success" title="Mark Cleared"
                                                    onclick="openClearModal(<?= (int) $row['id'] ?>, '<?= esc($row['cheque_number']) ?>', '<?= esc($row['customer_name'] ?? 'Customer') ?>', '<?= number_format((float) $row['amount'], 2) ?>')">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                                <button type="button" class="btn btn-outline-info text-dark" title="Reschedule Cheque"
                                                    onclick="openGeneralRescheduleModal(<?= (int) $row['id'] ?>, '<?= esc($row['cheque_number']) ?>', '<?= esc($row['deposit_date'] ?? '') ?>')">
                                                    <i class="fas fa-calendar-alt"></i>
                                                </button>
                                                <button type="button" class="btn btn-outline-warning text-dark" title="Balance Failed"
                                                    onclick="openRescheduleModal(<?= (int) $row['id'] ?>, '<?= esc($row['cheque_number']) ?>', '<?= esc($row['deposit_date'] ?? '') ?>')">
                                                    <i class="fas fa-calendar-times"></i>
                                                </button>
                                                <button type="button" class="btn btn-outline-danger" title="Mark Bounced"
                                                    onclick="openBounceModal(<?= (int) $row['id'] ?>, '<?= esc($row['cheque_number']) ?>')">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            <?php elseif ($row['status'] === 'Bounced'): ?>
                                                <button type="button" class="btn btn-outline-warning text-dark" title="Redeposit Cheque"
                                                    onclick="openRedepositModal(<?= (int) $row['id'] ?>, '<?= esc($row['cheque_number']) ?>', <?= (int) ($row['bank_account_id'] ?? 0) ?>)">
                                                    <i class="fas fa-redo"></i>
                                                </button>
                                            <?php endif; ?>
                                            <a href="<?= site_url('cheque_deposits/edit/' . $row['id']) ?>" class="btn btn-outline-secondary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        <?php endif; ?>
                                        <?php if (can('cheque_deposit.create')): ?>
                                            <a href="<?= site_url('cheque_deposits/create?clone_id=' . $row['id']) ?>" class="btn btn-outline-primary" title="Clone (except Cheque #)">
                                                <i class="fas fa-copy"></i>
                                            </a>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-outline-info" title="View History"
                                            onclick="openHistoryModal(<?= (int) $row['id'] ?>, '<?= esc($row['cheque_number']) ?>')">
                                            <i class="fas fa-history"></i>
                                        </button>
                                        <?php if (can('cheque_deposit.delete')): ?>
                                            <a href="<?= site_url('cheque_deposits/delete/' . $row['id']) ?>" class="btn btn-outline-danger" title="Delete"
                                               onclick="return confirm('Delete this cheque deposit record?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Quick Deposit Modal -->
<div class="modal fade" id="depositModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" id="depositForm" action="" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="status" value="Deposited">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-university me-2"></i> Deposit Cheque <span id="modalChequeNo"></span></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Deposit To Bank Account <span class="text-danger">*</span></label>
                        <select name="bank_account_id" class="form-select" required>
                            <option value="">-- Select Bank Account --</option>
                            <?php foreach ($bank_accounts as $b): ?>
                                <option value="<?= $b['id'] ?>"><?= esc($b['bank_name']) ?> (<?= esc($b['account_number']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Deposit Date <span class="text-danger">*</span></label>
                        <input type="date" name="deposit_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold"><i class="fas fa-receipt text-primary me-1"></i> Upload Deposit Challan (Optional)</label>
                        <input type="file" name="challan_image" class="form-control form-control-sm" accept="image/*">
                        <div class="form-text small text-muted">Upload photo/scan of the bank deposit challan (max 5MB).</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Mark Deposited</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function openDepositModal(id, chequeNo) {
    document.getElementById('depositForm').action = '<?= site_url('cheque_deposits/update-status') ?>/' + id;
    document.getElementById('modalChequeNo').textContent = '#' + chequeNo;
    new bootstrap.Modal(document.getElementById('depositModal')).show();
}

function openBounceModal(id, chequeNo) {
    document.getElementById('bounceForm').action = '<?= site_url('cheque_deposits/update-status') ?>/' + id;
    document.getElementById('bounceChequeNo').textContent = '#' + chequeNo;
    document.getElementById('bounceRemarks').value = '';
    const bf = document.getElementById('idxBounceBankFees');
    const bg = document.getElementById('idxBounceGstPct');
    const bs = document.getElementById('idxBounceChargeSummary');
    if (bf) bf.value = '';
    if (bg) bg.value = '18';
    if (bs) bs.classList.add('d-none');
    new bootstrap.Modal(document.getElementById('bounceModal')).show();
}

function updateIdxBounceSummary() {
    const bf = document.getElementById('idxBounceBankFees');
    const bg = document.getElementById('idxBounceGstPct');
    const bs = document.getElementById('idxBounceChargeSummary');
    if (!bf || !bg || !bs) return;
    const fees = parseFloat(bf.value) || 0;
    const gst  = parseFloat(bg.value) || 0;
    if (fees > 0) {
        const tax = +(fees * gst / 100).toFixed(2);
        const tot = +(fees + tax).toFixed(2);
        bs.innerHTML = 'Will record in Expenses as <strong>Cheque Bounce Charges</strong>: ₹' + fees.toFixed(2)
            + (gst > 0 ? ' + GST (' + gst + '%) ₹' + tax.toFixed(2) : '')
            + ' = <strong class="text-danger">₹' + tot.toFixed(2) + '</strong>';
        bs.classList.remove('d-none');
    } else {
        bs.classList.add('d-none');
    }
}

function openRedepositModal(id, chequeNo, bankId) {
    document.getElementById('redepositForm').action = '<?= site_url('cheque_deposits/redeposit') ?>/' + id;
    document.getElementById('redepositChequeNo').textContent = '#' + chequeNo;
    document.getElementById('redepositBankId').value = bankId > 0 ? String(bankId) : '';
    document.getElementById('redepositRemarks').value = '';
    new bootstrap.Modal(document.getElementById('redepositModal')).show();
}

function openHistoryModal(id, chequeNo) {
    document.getElementById('historyChequeNo').textContent = '#' + chequeNo;
    const body = document.getElementById('historyModalBody');
    body.innerHTML = '<div class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin me-1"></i> Loading history...</div>';
    new bootstrap.Modal(document.getElementById('historyModal')).show();

    fetch('<?= site_url('cheque_deposits/history') ?>/' + id)
        .then(r => r.json())
        .then(data => {
            const items = data.history || [];
            if (!items.length) {
                body.innerHTML = '<div class="text-center py-4 text-muted">No history recorded yet.</div>';
                return;
            }
            let html = '<div class="list-group list-group-flush">';
            items.forEach(item => {
                const bank = item.bank_name ? `${item.bank_name}${item.account_number ? ' (' + item.account_number + ')' : ''}` : '-';
                const depDate = item.deposit_date || '-';
                const transition = item.status_from ? `${item.status_from} &rarr; <strong>${item.status_to}</strong>` : `<strong>${item.status_to}</strong>`;
                const remarks = item.remarks ? `<div class="small text-muted mt-1"><i class="fas fa-comment-alt me-1"></i>${escapeHtml(item.remarks)}</div>` : '';
                html += `<div class="list-group-item px-0">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-dark">${escapeHtml(item.action)} <span class="fw-normal small text-muted ms-1">(${transition})</span></span>
                        <span class="small text-muted">${escapeHtml(item.created_at || '')}</span>
                    </div>
                    <div class="small text-muted mt-1">
                        Bank: <strong>${escapeHtml(bank)}</strong> &middot; Deposit Date: <strong>${escapeHtml(depDate)}</strong>
                        ${item.user_name ? ' &middot; By: ' + escapeHtml(item.user_name) : ''}
                    </div>
                    ${remarks}
                </div>`;
            });
            html += '</div>';
            body.innerHTML = html;
        })
        .catch(() => {
            body.innerHTML = '<div class="text-center py-4 text-danger">Failed to load history.</div>';
        });
}

function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}

function openClearModal(id, chequeNo, customerName, amount) {
    document.getElementById('clearForm').action = '<?= site_url('cheque_deposits/update-status') ?>/' + id;
    document.getElementById('clearChequeNo').textContent = '#' + chequeNo;
    document.getElementById('clearCustomerName').textContent = customerName || '-';
    document.getElementById('clearAmount').textContent = '₹' + amount;
    document.getElementById('clearRemarks').value = '';
    new bootstrap.Modal(document.getElementById('clearModal')).show();
}

function openRescheduleModal(id, chequeNo, currentDate) {
    document.getElementById('rescheduleForm').action = '<?= site_url('cheque_deposits/reschedule') ?>/' + id;
    document.getElementById('rescheduleChequeNo').textContent = '#' + chequeNo;
    document.getElementById('rescheduleCurrentDate').textContent = currentDate || 'Not set';
    document.getElementById('rescheduleNewDate').value = '<?= date('Y-m-d', strtotime('+1 day')) ?>';
    document.getElementById('rescheduleRemarks').value = '';
    new bootstrap.Modal(document.getElementById('rescheduleModal')).show();
}

function openGeneralRescheduleModal(id, chequeNo, currentDate) {
    document.getElementById('generalRescheduleForm').action = '<?= site_url('cheque_deposits/reschedule') ?>/' + id;
    document.getElementById('genRescheduleChequeNo').textContent = '#' + chequeNo;
    document.getElementById('genRescheduleCurrentDate').textContent = currentDate || 'Not set';
    document.getElementById('genRescheduleReason').value = '';
    document.getElementById('genOtherReasonWrap').classList.add('d-none');
    const oi = document.getElementById('genOtherReasonInput');
    oi.value = '';
    oi.required = false;
    document.getElementById('genRescheduleNewDate').value = '<?= date('Y-m-d', strtotime('+1 day')) ?>';
    document.getElementById('genRescheduleRemarks').value = '';
    new bootstrap.Modal(document.getElementById('generalRescheduleModal')).show();
}

function toggleIdxGenOtherReason(sel) {
    const isOther = (sel.value === 'Others');
    document.getElementById('genOtherReasonWrap').classList.toggle('d-none', !isOther);
    const oi = document.getElementById('genOtherReasonInput');
    oi.required = isOther;
    if (!isOther) oi.value = '';
}

document.addEventListener('click', function(e) {
    const row = e.target.closest('tr.cheque-row[data-href]');
    if (!row) return;
    if (e.target.closest('a, button, input, select, textarea, .btn, form')) return;
    const href = row.getAttribute('data-href');
    if (href) {
        window.location.href = href;
    }
});
</script>

<!-- General Reschedule Cheque Modal -->
<div class="modal fade" id="generalRescheduleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="generalRescheduleForm" method="post" action="">
            <?= csrf_field() ?>
            <input type="hidden" name="reschedule_type" value="general">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-info text-dark">
                    <h5 class="modal-title fw-bold"><i class="fas fa-calendar-alt me-2"></i> Reschedule Cheque <span id="genRescheduleChequeNo"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="small text-muted mb-3">
                        Current Deposit Date: <strong id="genRescheduleCurrentDate"></strong>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Reason <span class="text-danger">*</span></label>
                        <select name="reason" id="genRescheduleReason" class="form-select" onchange="toggleIdxGenOtherReason(this)" required>
                            <option value="">-- Select Reason --</option>
                            <option value="On Customer Request">On Customer Request</option>
                            <option value="Missed the Schedule">Missed the Schedule</option>
                            <option value="Others">Others</option>
                        </select>
                    </div>
                    <div class="mb-3 d-none" id="genOtherReasonWrap">
                        <label class="form-label fw-semibold">Other Reason / Comments <span class="text-danger">*</span></label>
                        <input type="text" name="other_reason" id="genOtherReasonInput" class="form-control" placeholder="Enter specific reason / comments...">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">New Deposit Date <span class="text-danger">*</span></label>
                        <input type="date" name="deposit_date" id="genRescheduleNewDate" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold">Remarks (Optional)</label>
                        <textarea name="remarks" id="genRescheduleRemarks" rows="2" class="form-control" placeholder="Additional remarks..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-info text-dark btn-sm fw-semibold">
                        <i class="fas fa-calendar-check me-1"></i> Reschedule Cheque
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Balance Failed / Reschedule Deposit Date Modal -->
<div class="modal fade" id="rescheduleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="rescheduleForm" method="post" action="">
            <?= csrf_field() ?>
            <input type="hidden" name="reschedule_type" value="balance_failed">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title fw-bold"><i class="fas fa-calendar-times me-2"></i> Balance Failed <span id="rescheduleChequeNo"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning bg-warning-subtle border-warning-subtle text-dark py-2 px-3 small mb-3">
                        Balance check failed before bounce. Reschedule the deposit date without bouncing the cheque.
                        <div class="mt-1">Current Deposit Date: <strong id="rescheduleCurrentDate"></strong></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">New Deposit Date <span class="text-danger">*</span></label>
                        <input type="date" name="deposit_date" id="rescheduleNewDate" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold">Remarks (Optional)</label>
                        <textarea name="remarks" id="rescheduleRemarks" rows="2" class="form-control" placeholder="e.g. Customer requested to hold due to insufficient balance..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning text-dark btn-sm fw-semibold">
                        <i class="fas fa-calendar-check me-1"></i> Reschedule Deposit
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Mark Cleared Confirmation Modal -->
<div class="modal fade" id="clearModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="clearForm" method="post" action="">
            <?= csrf_field() ?>
            <input type="hidden" name="status" value="Cleared">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="fas fa-check-circle me-2"></i> Confirm Cheque Cleared <span id="clearChequeNo"></span></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-success bg-success-subtle border-success-subtle text-dark py-2 px-3 small mb-3">
                        Are you sure you want to mark this cheque as <strong>Cleared</strong>?
                        <div class="mt-1">
                            Party: <strong id="clearCustomerName"></strong> &middot;
                            Amount: <strong id="clearAmount"></strong>
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold small">Clearance Remarks (Optional)</label>
                        <textarea name="remarks" id="clearRemarks" rows="2" class="form-control" placeholder="e.g. Credited in bank statement..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm fw-semibold">
                        <i class="fas fa-check me-1"></i> Yes, Mark Cleared
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Mark Bounced Modal -->
<div class="modal fade" id="bounceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" id="bounceForm" action="">
            <?= csrf_field() ?>
            <input type="hidden" name="status" value="Bounced">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="fas fa-exclamation-triangle me-2"></i> Mark Cheque Bounced <span id="bounceChequeNo"></span></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Bounce Reason / Remarks</label>
                        <textarea name="remarks" id="bounceRemarks" rows="2" class="form-control" placeholder="e.g. Insufficient funds, signature mismatch..."></textarea>
                    </div>
                    <div class="border rounded p-2 bg-light">
                        <div class="small fw-bold text-danger mb-2"><i class="fas fa-receipt me-1"></i> Bank Bounce Charges (Optional &mdash; Recorded in Expenses)</div>
                        <div class="row g-2">
                            <div class="col-12 col-sm-5">
                                <label class="form-label fw-semibold small mb-1">Bank Fees (₹)</label>
                                <input type="number" step="0.01" min="0" name="bank_fees" id="idxBounceBankFees" class="form-control form-control-sm" placeholder="0.00" oninput="updateIdxBounceSummary()">
                            </div>
                            <div class="col-6 col-sm-3">
                                <label class="form-label fw-semibold small mb-1">GST %</label>
                                <select name="gst_percent" id="idxBounceGstPct" class="form-select form-select-sm" onchange="updateIdxBounceSummary()">
                                    <option value="0">0%</option>
                                    <option value="5">5%</option>
                                    <option value="12">12%</option>
                                    <option value="18" selected>18%</option>
                                    <option value="28">28%</option>
                                </select>
                            </div>
                            <div class="col-6 col-sm-4">
                                <label class="form-label fw-semibold small mb-1">Charge Date</label>
                                <input type="date" name="bounce_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
                            </div>
                        </div>
                        <div id="idxBounceChargeSummary" class="small text-muted mt-2 d-none"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger"><i class="fas fa-times me-1"></i> Mark Bounced</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Redeposit Modal -->
<div class="modal fade" id="redepositModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" id="redepositForm" action="" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title"><i class="fas fa-redo me-2"></i> Redeposit Cheque <span id="redepositChequeNo"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Deposit To Bank Account <span class="text-danger">*</span></label>
                        <select name="bank_account_id" id="redepositBankId" class="form-select" required>
                            <option value="">-- Select Bank Account --</option>
                            <?php foreach ($bank_accounts as $b): ?>
                                <option value="<?= $b['id'] ?>"><?= esc($b['bank_name']) ?> (<?= esc($b['account_number']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Redeposit Date <span class="text-danger">*</span></label>
                        <input type="date" name="deposit_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold">Remarks</label>
                        <textarea name="remarks" id="redepositRemarks" rows="2" class="form-control" placeholder="Optional redeposit note..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning text-dark fw-semibold"><i class="fas fa-redo me-1"></i> Redeposit Cheque</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- History Modal -->
<div class="modal fade" id="historyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title"><i class="fas fa-history me-2"></i> Cheque History <span id="historyChequeNo"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="historyModalBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
