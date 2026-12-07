<?= $this->extend('layouts/master') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2 d-print-none">
    <div>
        <h4 class="mb-0"><i class="fab fa-amazon text-warning me-2"></i>Credit Note <span class="font-monospace"><?= esc($note['credit_note_number']) ?></span></h4>
        <div class="text-muted small">Date: <?= esc(date('d M Y', strtotime($note['credit_note_date']))) ?> &middot; <?= esc($note['return_type']) ?></div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= site_url('amazon_credit_notes') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1"></i> Back
        </a>
        <button type="button" class="btn btn-outline-dark btn-sm" onclick="window.print()">
            <i class="fas fa-print me-1"></i> Print
        </button>
        <form action="<?= site_url('amazon_credit_notes/delete/' . $note['id']) ?>" method="post" onsubmit="return confirm('Delete this credit note?');">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-danger btn-sm"><i class="fas fa-trash me-1"></i> Delete</button>
        </form>
    </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show d-print-none">
        <i class="fas fa-check-circle me-1"></i> <?= esc(session()->getFlashdata('success')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3 pb-3 border-bottom">
                    <div>
                        <h5 class="fw-bold mb-1">AMAZON CREDIT NOTE</h5>
                        <div class="font-monospace text-muted"><?= esc($note['credit_note_number']) ?></div>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-<?= $note['status'] === 'Refunded' ? 'success' : ($note['status'] === 'Cancelled' ? 'danger' : 'info text-dark') ?> fs-6">
                            <?= esc($note['status']) ?>
                        </span>
                        <div class="small text-muted mt-1">Date: <?= esc(date('d M Y', strtotime($note['credit_note_date']))) ?></div>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="small text-muted text-uppercase fw-bold">Buyer &amp; Order Reference</div>
                        <div class="fw-semibold"><?= esc($note['buyer_name'] ?: 'Amazon Customer') ?></div>
                        <div class="small text-muted">
                            Amazon Order ID:
                            <?php if (!empty($note['amazon_order_id_fk'])): ?>
                                <a href="<?= site_url('amazon_orders/view/' . $note['amazon_order_id_fk']) ?>" class="font-monospace"><?= esc($note['amazon_order_id']) ?></a>
                            <?php else: ?>
                                <span class="font-monospace"><?= esc($note['amazon_order_id'] ?: '-') ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted text-uppercase fw-bold">Return Details</div>
                        <div class="small">Type: <strong><?= esc($note['return_type']) ?></strong></div>
                        <div class="small text-muted">Reason: <?= esc($note['reason'] ?: '-') ?></div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 erp-responsive-items-table">
                        <thead class="table-light">
                            <tr>
                                <th>Product / SKU / ASIN</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Unit Price</th>
                                <th class="text-end">Tax</th>
                                <th class="text-end">Line Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($note['items'] ?? [] as $it): ?>
                                <tr>
                                    <td data-label="Product">
                                        <div class="fw-semibold"><?= esc($it['title']) ?></div>
                                        <div class="small text-muted font-monospace">
                                            <?= !empty($it['seller_sku']) ? 'SKU: ' . esc($it['seller_sku']) : '' ?>
                                            <?= !empty($it['asin']) ? ' · ASIN: ' . esc($it['asin']) : '' ?>
                                        </div>
                                    </td>
                                    <td data-label="Qty" class="text-center"><?= (int) $it['quantity'] ?></td>
                                    <td data-label="Unit Price" class="text-end">&#8377;<?= number_format((float) $it['unit_price'], 2) ?></td>
                                    <td data-label="Tax" class="text-end">&#8377;<?= number_format((float) $it['tax_amount'], 2) ?></td>
                                    <td data-label="Total" class="text-end fw-bold">&#8377;<?= number_format((float) $it['line_total'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="4" class="text-end text-muted">Subtotal:</td>
                                <td class="text-end">&#8377;<?= number_format((float) $note['subtotal'], 2) ?></td>
                            </tr>
                            <tr>
                                <td colspan="4" class="text-end text-muted">Tax:</td>
                                <td class="text-end">&#8377;<?= number_format((float) $note['tax_amount'], 2) ?></td>
                            </tr>
                            <?php if ((float) $note['restocking_fee'] > 0): ?>
                                <tr>
                                    <td colspan="4" class="text-end text-muted">Restocking / Deduction Fee:</td>
                                    <td class="text-end text-warning">-&#8377;<?= number_format((float) $note['restocking_fee'], 2) ?></td>
                                </tr>
                            <?php endif; ?>
                            <tr>
                                <td colspan="4" class="text-end fw-bold">Total Refund Amount:</td>
                                <td class="text-end fw-bold fs-5 text-danger">&#8377;<?= number_format((float) $note['refund_amount'], 2) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <?php if (!empty($note['notes'])): ?>
                    <div class="mt-3 pt-2 border-top small text-muted">
                        <strong>Notes:</strong> <?= esc($note['notes']) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4 d-print-none">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold">Update Credit Note Status</h6>
            </div>
            <div class="card-body">
                <form action="<?= site_url('amazon_credit_notes/update-status/' . $note['id']) ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <select name="status" class="form-select">
                            <?php foreach (['Draft', 'Issued', 'Refunded', 'Cancelled'] as $st): ?>
                                <option value="<?= esc($st) ?>" <?= ($note['status'] ?? '') === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="fas fa-check me-1"></i> Update Status
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
