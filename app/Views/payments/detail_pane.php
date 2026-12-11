<div class="card card-outline card-info shadow-sm mb-0">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h5 class="card-title mb-0 fw-bold">
                <?= esc($payment['payment_number']) ?>
                <?= function_exists('zoho_sync_badge') ? zoho_sync_badge('vendor_payments', (int) $payment['id']) : '' ?>
            </h5>
            <div class="small text-muted">
                <?= date('d/m/Y', strtotime($payment['payment_date'])) ?> &middot; <?= esc($payment['vendor_name']) ?>
            </div>
        </div>
        <div class="d-flex align-items-center flex-wrap gap-2 ms-auto">
            <form action="<?= site_url('settings/integrations/zoho/sync-record/vendor_payments/' . (int) $payment['id']) ?>" method="post" class="d-inline m-0">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-primary" title="Sync to Zoho Books">
                    <i class="fas fa-sync-alt me-1"></i> Sync to Zoho
                </button>
            </form>
            <button type="button" class="btn btn-sm btn-success" title="Email Payment Advice PDF to Vendor"
                onclick="openSendPaymentAdviceModal(<?= (int) $payment['id'] ?>, '<?= esc($payment['payment_number'] ?? ('#' . $payment['id']), 'js') ?>', '<?= esc($payment['vendor_name'] ?? '', 'js') ?>', '<?= esc($payment['vendor_email'] ?? '', 'js') ?>')">
                <i class="fas fa-envelope me-1"></i> Send Advice
            </button>
            <button type="button" class="btn btn-sm btn-info text-white" title="Send Payment Notification via Telegram"
                onclick="openSendPaymentTelegramModal(<?= (int) $payment['id'] ?>, '<?= esc($payment['payment_number'] ?? ('#' . $payment['id']), 'js') ?>', '<?= esc($payment['vendor_name'] ?? '', 'js') ?>', '<?= esc($payment['vendor_telegram_chat_id'] ?? '', 'js') ?>')">
                <i class="fab fa-telegram-plane me-1"></i> Telegram
            </button>
            <a href="<?= site_url('bills/preview-payment-advice/' . (int) $payment['id'] . '?pdf=1') ?>" class="btn btn-sm btn-outline-danger erp-print-modal" title="View & Download Payment Advice PDF">
                <i class="fas fa-file-pdf me-1"></i> Advice PDF
            </a>
            <a href="<?= site_url('payments/edit/' . $payment['id']) ?>" class="btn btn-sm btn-warning">
                <i class="fas fa-edit me-1"></i> Edit
            </a>
            <?php if (can('bill.edit')): ?>
                <form action="<?= site_url('payments/delete/' . (int) $payment['id']) ?>" method="post" class="d-inline m-0"
                    onsubmit="return confirm('Are you sure you want to delete Payment #<?= esc($payment['payment_number'], 'js') ?>? This will also delete it from Zoho Books and restore bill balance(s).');">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-danger" title="Delete Payment">
                        <i class="fas fa-trash me-1"></i> Delete
                    </button>
                </form>
            <?php endif; ?>
            <a href="<?= site_url('payments/view/' . $payment['id']) ?>" class="btn btn-sm btn-outline-secondary" title="Open Full Page">
                <i class="fas fa-external-link-alt"></i>
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <h6 class="fw-bold text-primary text-uppercase small mb-2">Payment Details</h6>
                <table class="table table-sm table-bordered mb-3">
                    <tr><th width="42%">Payment #</th><td class="fw-semibold"><?= esc($payment['payment_number']) ?></td></tr>
                    <tr><th>Date</th><td><?= date('d/m/Y', strtotime($payment['payment_date'])) ?></td></tr>
                    <tr>
                        <th>Vendor</th>
                        <td>
                            <?php if (!empty($payment['vendor_id'])): ?>
                                <a href="<?= site_url('vendors/view/' . $payment['vendor_id']) ?>" class="text-decoration-none fw-bold">
                                    <?= esc($payment['vendor_name']) ?>
                                </a>
                            <?php else: ?>
                                <?= esc($payment['vendor_name']) ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Bill #</th>
                        <td>
                            <?php if (!empty($allocations)): ?>
                                <div class="d-flex flex-wrap gap-1">
                                    <?php foreach ($allocations as $al): ?>
                                        <a href="<?= site_url('bills/view/' . (int) $al['bill_id']) ?>" class="badge bg-primary-subtle text-primary border text-decoration-none">
                                            #<?= esc($al['bill_number']) ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php elseif (!empty($payment['bill_id'])): ?>
                                <a href="<?= site_url('bills/view/' . $payment['bill_id']) ?>" class="text-decoration-none fw-semibold">
                                    <?= esc($payment['bill_number']) ?>
                                </a>
                            <?php else: ?>
                                <span class="badge bg-info text-dark">Advance</span>
                            <?php endif; ?>
                            <?php if ((float) ($payment['unapplied_amount'] ?? 0) > 0.005): ?>
                                <div class="mt-1"><span class="badge bg-warning text-dark">Advance: ₹<?= number_format((float) $payment['unapplied_amount'], 2) ?></span></div>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr><th>Mode</th><td><?= esc($payment['payment_mode'] ?: '-') ?></td></tr>
                    <tr><th>Reference #</th><td><?= esc($payment['reference_number']) ?: '-' ?></td></tr>
                    <tr><th>Bank</th><td><?= esc($payment['bank_name']) ?: '-' ?></td></tr>
                    <tr><th>Account #</th><td><?= esc($payment['account_number']) ?: '-' ?></td></tr>
                </table>
            </div>
            <div class="col-md-6">
                <h6 class="fw-bold text-primary text-uppercase small mb-2">Financial Breakdown</h6>
                <?php
                    $deductions = (float) ($payment['discount_amount'] ?? 0) + (float) ($payment['mahimai_amount'] ?? 0) + (float) ($payment['postal_charges'] ?? 0);
                    $settlement = (float) ($payment['amount'] ?? 0) + $deductions;
                ?>
                <table class="table table-sm table-bordered mb-3">
                    <tr class="table-success">
                        <th width="55%">Cash / Bank Paid</th>
                        <td class="text-end fw-bold">&#8377;<?= number_format((float) $payment['amount'], 2) ?></td>
                    </tr>
                    <tr>
                        <th>Post-sale Discount</th>
                        <td class="text-end text-danger">&#8377;<?= number_format((float) ($payment['discount_amount'] ?? 0), 2) ?></td>
                    </tr>
                    <tr>
                        <th>Mahimai Amount</th>
                        <td class="text-end text-danger">&#8377;<?= number_format((float) ($payment['mahimai_amount'] ?? 0), 2) ?></td>
                    </tr>
                    <tr>
                        <th>Postal Charges</th>
                        <td class="text-end text-danger">&#8377;<?= number_format((float) ($payment['postal_charges'] ?? 0), 2) ?></td>
                    </tr>
                    <tr class="table-primary">
                        <th class="fw-bold">Total Settled</th>
                        <td class="text-end fw-bold fs-6">&#8377;<?= number_format($settlement, 2) ?></td>
                    </tr>
                </table>

                <?php if (!empty($payment['notes'])): ?>
                    <div class="small bg-light p-2 rounded border">
                        <strong>Notes:</strong><br>
                        <span class="text-muted"><?= nl2br(esc($payment['notes'])) ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($allocations)): ?>
            <div class="mt-3">
                <h6 class="fw-bold text-primary text-uppercase small mb-2">Bills Settled in This Payment</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Bill #</th>
                                <th>Date</th>
                                <th class="text-end">Discount</th>
                                <th class="text-end">Applied</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allocations as $al): ?>
                                <tr>
                                    <td>
                                        <a href="<?= site_url('bills/view/' . (int) $al['bill_id']) ?>" class="fw-semibold text-decoration-none">
                                            <?= esc($al['bill_number']) ?>
                                        </a>
                                    </td>
                                    <td><?= !empty($al['bill_date']) ? date('d/m/Y', strtotime($al['bill_date'])) : '-' ?></td>
                                    <td class="text-end text-danger">&#8377;<?= number_format((float) ($al['discount_amount'] ?? 0), 2) ?></td>
                                    <td class="text-end fw-bold text-success">&#8377;<?= number_format((float) ($al['amount'] ?? 0), 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if ((float) ($payment['unapplied_amount'] ?? 0) > 0.005): ?>
                                <tr class="table-warning">
                                    <td colspan="3" class="text-end fw-semibold">Unapplied Advance:</td>
                                    <td class="text-end fw-bold">&#8377;<?= number_format((float) $payment['unapplied_amount'], 2) ?></td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
