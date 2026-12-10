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
                <li class="breadcrumb-item"><a href="<?= base_url('payments') ?>">Payments</a></li>
                <li class="breadcrumb-item active">View Details</li>
            </ol>
        </div>
    </div>

    <div class="row">
        <div class="col-md-10 col-lg-8">
            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="fas fa-check-circle me-1"></i> <?= esc(session()->getFlashdata('success')) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-triangle me-1"></i> <?= esc(session()->getFlashdata('error')) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <div class="card card-outline card-info">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h3 class="card-title mb-0">
                        Payment Transaction Information
                        <?= function_exists('zoho_sync_badge') ? zoho_sync_badge('vendor_payments', (int) $payment['id']) : '' ?>
                    </h3>
                    <div class="card-tools d-flex align-items-center flex-wrap gap-2 ms-auto">
                        <form action="<?= site_url('settings/integrations/zoho/sync-record/vendor_payments/' . (int) $payment['id']) ?>" method="post" class="d-inline m-0">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm btn-primary" title="Sync this payment to Zoho Books">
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
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <a href="<?= site_url('payments') ?>" class="btn btn-sm btn-secondary">
                            <i class="fas fa-arrow-left"></i> Back to List
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h5>Payment Basics</h5>
                            <table class="table table-bordered table-sm">
                                <tr><th width="40%">Payment #</th><td><?= esc($payment['payment_number']) ?></td></tr>
                                <tr><th>Date</th><td><?= date('d/m/Y', strtotime($payment['payment_date'])) ?></td></tr>
                                <tr>
                                    <th>Vendor</th>
                                    <td>
                                        <?php if (!empty($payment['vendor_id'])): ?>
                                            <a href="<?= site_url('vendors/view/' . $payment['vendor_id']) ?>" class="text-decoration-none text-primary fw-bold" title="View Vendor Details">
                                                <?= esc($payment['vendor_name']) ?> <i class="fas fa-external-link-alt small ms-1" style="font-size: 0.72rem;"></i>
                                            </a>
                                        <?php else: ?>
                                            <?= esc($payment['vendor_name']) ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr><th>Bill Reference</th><td><a href="<?= site_url('bills/view/' . $payment['bill_id']) ?>"><?= esc($payment['bill_number']) ?></a></td></tr>
                                <tr><th>Mode</th><td><?= esc($payment['payment_mode']) ?></td></tr>
                                <tr><th>Reference #</th><td><?= esc($payment['reference_number']) ?: '-' ?></td></tr>
                            </table>

                            <h5 class="mt-4">Bank Details</h5>
                            <table class="table table-bordered table-sm">
                                <tr><th width="40%">Bank Name</th><td><?= esc($payment['bank_name']) ?: '-' ?></td></tr>
                                <tr><th>Account #</th><td><?= esc($payment['account_number']) ?: '-' ?></td></tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h5>Financial Breakdown</h5>
                            <table class="table table-bordered">
                                <tr class="table-success">
                                    <th width="50%">Cash/Bank Amount</th>
                                    <td class="text-right fw-bold">₹<?= number_format($payment['amount'], 2) ?></td>
                                </tr>
                                <tr class="table-danger">
                                    <th>Post-sale Discount</th>
                                    <td class="text-right">₹<?= number_format($payment['discount_amount'], 2) ?></td>
                                </tr>
                                <tr class="table-danger">
                                    <th>Mahimai Amount</th>
                                    <td class="text-right">₹<?= number_format($payment['mahimai_amount'], 2) ?></td>
                                </tr>
                                <tr class="table-danger">
                                    <th>Postal Charges</th>
                                    <td class="text-right">₹<?= number_format($payment['postal_charges'], 2) ?></td>
                                </tr>
                                <tr class="table-primary">
                                    <th class="fs-5">Total Settled</th>
                                    <?php $settlement = $payment['amount'] + $payment['discount_amount'] + $payment['mahimai_amount'] + $payment['postal_charges']; ?>
                                    <td class="text-right fw-bold fs-5">₹<?= number_format($settlement, 2) ?></td>
                                </tr>
                            </table>

                            <?php if ($payment['notes']): ?>
                                <div class="mt-4">
                                    <strong>Notes:</strong><br>
                                    <p class="text-muted"><?= nl2br(esc($payment['notes'])) ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="card-footer text-muted small">
                    Created on: <?= date('d/m/Y H:i', strtotime($payment['created_at'])) ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
