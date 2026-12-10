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
                            <?php if (!empty($payment['bill_id'])): ?>
                                <a href="<?= site_url('bills/view/' . $payment['bill_id']) ?>" class="text-decoration-none fw-semibold">
                                    <?= esc($payment['bill_number']) ?>
                                </a>
                            <?php else: ?>
                                -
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
    </div>
</div>
