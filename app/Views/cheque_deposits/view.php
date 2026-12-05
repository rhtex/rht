<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <h1 class="m-0"><i class="fas fa-money-check-alt text-primary me-2"></i><?= esc($deposit['deposit_number']) ?></h1>
        <?php
        $badgeClass = match ($deposit['status']) {
            'Cleared'   => 'bg-success',
            'Deposited' => 'bg-primary',
            'Bounced'   => 'bg-danger',
            default     => 'bg-warning text-dark',
        };
        ?>
        <span class="badge <?= $badgeClass ?>"><?= esc($deposit['status']) ?></span>
        <?php if ((int) ($deposit['redeposit_count'] ?? 0) > 0): ?>
            <span class="badge bg-info text-dark">Redeposited x<?= (int) $deposit['redeposit_count'] ?></span>
        <?php endif; ?>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <?php if (can('cheque_deposit.edit')): ?>
            <?php if ($deposit['status'] === 'Received'): ?>
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#depositModal">
                    <i class="fas fa-university me-1"></i> Deposit to Bank
                </button>
            <?php elseif ($deposit['status'] === 'Deposited'): ?>
                <form method="post" action="<?= site_url('cheque_deposits/update-status/' . $deposit['id']) ?>" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="status" value="Cleared">
                    <button type="submit" class="btn btn-sm btn-success">
                        <i class="fas fa-check me-1"></i> Mark Cleared
                    </button>
                </form>
                <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#bounceModal">
                    <i class="fas fa-times me-1"></i> Mark Bounced
                </button>
            <?php elseif ($deposit['status'] === 'Bounced'): ?>
                <button type="button" class="btn btn-sm btn-warning text-dark fw-semibold" data-bs-toggle="modal" data-bs-target="#redepositModal">
                    <i class="fas fa-redo me-1"></i> Redeposit Cheque
                </button>
            <?php endif; ?>
            <a href="<?= site_url('cheque_deposits/edit/' . $deposit['id']) ?>" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-edit me-1"></i> Edit
            </a>
        <?php endif; ?>
        <?php if (can('cheque_deposit.delete')): ?>
            <a href="<?= site_url('cheque_deposits/delete/' . $deposit['id']) ?>" class="btn btn-sm btn-outline-danger"
               onclick="return confirm('Delete this cheque deposit record?')">
                <i class="fas fa-trash me-1"></i> Delete
            </a>
        <?php endif; ?>
        <a href="<?= site_url('cheque_deposits') ?>" class="btn btn-sm btn-secondary">
            <i class="fas fa-arrow-left me-1"></i> Back
        </a>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- Details Card -->
<div class="card shadow-sm mb-3">
    <div class="card-header text-white py-2 px-3">
        <h6 class="mb-0 fw-bold text-uppercase"><i class="fas fa-info-circle me-1"></i> Cheque Deposit Details</h6>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-3">
                <div class="text-muted small">Deposit #</div>
                <div class="fw-bold font-monospace text-primary"><?= esc($deposit['deposit_number']) ?></div>
            </div>
            <div class="col-md-3">
                <div class="text-muted small">Customer</div>
                <div class="fw-semibold"><?= esc($deposit['customer_name'] ?? '-') ?></div>
            </div>
            <div class="col-md-3">
                <div class="text-muted small">Amount</div>
                <div class="fw-bold fs-5 text-dark">₹<?= format_inr((float) $deposit['amount']) ?></div>
            </div>
            <div class="col-md-3">
                <div class="text-muted small">Status</div>
                <div><span class="badge <?= $badgeClass ?>"><?= esc($deposit['status']) ?></span></div>
            </div>

            <div class="col-md-3">
                <div class="text-muted small">Cheque Number</div>
                <div class="fw-bold font-monospace"><?= esc($deposit['cheque_number']) ?></div>
            </div>
            <div class="col-md-3">
                <div class="text-muted small">Cheque Date</div>
                <div class="fw-semibold"><?= !empty($deposit['cheque_date']) ? date('d M Y', strtotime($deposit['cheque_date'])) : '-' ?></div>
            </div>
            <div class="col-md-3">
                <div class="text-muted small">Customer's Bank</div>
                <div class="fw-semibold"><?= esc($deposit['cheque_bank_name'] ?: '-') ?></div>
            </div>
            <div class="col-md-3">
                <div class="text-muted small">Linked Invoice</div>
                <div class="fw-semibold"><?= esc($deposit['invoice_number'] ?: '-') ?></div>
            </div>

            <div class="col-md-6">
                <div class="text-muted small">Deposit To Bank Account</div>
                <div class="fw-semibold">
                    <?php if (!empty($deposit['bank_name'])): ?>
                        <?= esc($deposit['bank_name']) ?>
                        <?= !empty($deposit['account_number']) ? '(' . esc($deposit['account_number']) . ')' : '' ?>
                    <?php else: ?>
                        <span class="text-muted">Not deposited yet</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-6">
                <div class="text-muted small">Deposit Date</div>
                <div class="fw-semibold"><?= !empty($deposit['deposit_date']) ? date('d M Y', strtotime($deposit['deposit_date'])) : '-' ?></div>
            </div>

            <?php if (!empty($deposit['notes'])): ?>
            <div class="col-12">
                <div class="text-muted small">Notes</div>
                <div><?= nl2br(esc($deposit['notes'])) ?></div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- History Card -->
<div class="card shadow-sm">
    <div class="card-header bg-light py-2 px-3">
        <h6 class="mb-0 fw-bold text-uppercase text-dark"><i class="fas fa-history me-1 text-primary"></i> Cheque Deposit History</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date / Time</th>
                        <th>Action</th>
                        <th>Status</th>
                        <th>Bank Account</th>
                        <th>Deposit Date</th>
                        <th>Remarks</th>
                        <th>By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($history)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No history recorded yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($history as $h): ?>
                            <tr>
                                <td class="small text-muted"><?= !empty($h['created_at']) ? date('d M Y, h:i A', strtotime($h['created_at'])) : '-' ?></td>
                                <td class="fw-semibold"><?= esc($h['action']) ?></td>
                                <td>
                                    <?php if (!empty($h['status_from'])): ?>
                                        <span class="text-muted small"><?= esc($h['status_from']) ?> &rarr;</span>
                                    <?php endif; ?>
                                    <span class="fw-bold"><?= esc($h['status_to']) ?></span>
                                </td>
                                <td><?= !empty($h['bank_name']) ? esc($h['bank_name'] . (!empty($h['account_number']) ? ' (' . $h['account_number'] . ')' : '')) : '-' ?></td>
                                <td><?= !empty($h['deposit_date']) ? date('d M Y', strtotime($h['deposit_date'])) : '-' ?></td>
                                <td class="small"><?= esc($h['remarks'] ?: '-') ?></td>
                                <td class="small text-muted"><?= esc($h['user_name'] ?: '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Deposit Modal -->
<div class="modal fade" id="depositModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= site_url('cheque_deposits/update-status/' . $deposit['id']) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="status" value="Deposited">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-university me-2"></i> Deposit Cheque #<?= esc($deposit['cheque_number']) ?></h5>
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
                    <div class="mb-2">
                        <label class="form-label fw-semibold">Deposit Date <span class="text-danger">*</span></label>
                        <input type="date" name="deposit_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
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

<!-- Mark Bounced Modal -->
<div class="modal fade" id="bounceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= site_url('cheque_deposits/update-status/' . $deposit['id']) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="status" value="Bounced">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="fas fa-exclamation-triangle me-2"></i> Mark Cheque Bounced #<?= esc($deposit['cheque_number']) ?></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label fw-semibold">Bounce Reason / Remarks</label>
                        <textarea name="remarks" rows="2" class="form-control" placeholder="e.g. Insufficient funds, signature mismatch..."></textarea>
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
        <form method="post" action="<?= site_url('cheque_deposits/redeposit/' . $deposit['id']) ?>">
            <?= csrf_field() ?>
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title"><i class="fas fa-redo me-2"></i> Redeposit Cheque #<?= esc($deposit['cheque_number']) ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Deposit To Bank Account <span class="text-danger">*</span></label>
                        <select name="bank_account_id" class="form-select" required>
                            <option value="">-- Select Bank Account --</option>
                            <?php foreach ($bank_accounts as $b): ?>
                                <option value="<?= $b['id'] ?>" <?= ((int) ($deposit['bank_account_id'] ?? 0) === (int) $b['id']) ? 'selected' : '' ?>>
                                    <?= esc($b['bank_name']) ?> (<?= esc($b['account_number']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Redeposit Date <span class="text-danger">*</span></label>
                        <input type="date" name="deposit_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold">Remarks</label>
                        <textarea name="remarks" rows="2" class="form-control" placeholder="Optional redeposit note..."></textarea>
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
<?= $this->endSection() ?>
