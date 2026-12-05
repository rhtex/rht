<div class="card card-outline card-primary shadow-sm h-100">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <div>
            <span class="badge bg-primary text-uppercase me-2">Vendor Credit</span>
            <h4 class="d-inline mb-0 fw-bold"><?= esc($credit['reference_no']) ?></h4>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <?php if (empty($_GET['mode']) || $_GET['mode'] !== 'single'): ?>
                <a href="<?= site_url('vendor_credits/view/' . $credit['id']) ?>?mode=single" target="_blank" class="btn btn-sm btn-light border fw-semibold shadow-sm text-dark" title="Open in standalone full page">
                    <i class="fas fa-external-link-alt me-1 text-primary"></i> Full View
                </a>
            <?php endif; ?>
            <?php if (can('vendor_credit.edit')): ?>
                <a href="<?= site_url('vendor_credits/edit/' . $credit['id']) ?>" class="btn btn-sm btn-outline-secondary" title="Edit">
                    <i class="fas fa-edit me-1"></i> Edit
                </a>
            <?php endif; ?>
            <?php if (can('vendor_credit.delete') && (float) ($credit['used_amount'] ?? 0) <= 0): ?>
                <a href="<?= site_url('vendor_credits/delete/' . $credit['id']) ?>" class="btn btn-sm btn-outline-danger" title="Delete"
                   onclick="return confirm('Delete this vendor credit?')">
                    <i class="fas fa-trash"></i>
                </a>
            <?php endif; ?>
            <a href="<?= site_url('vendor_credits/print/' . $credit['id']) ?>" target="_blank" class="btn btn-sm btn-info text-white" title="Print Debit Note">
                <i class="fas fa-print me-1"></i> Print
            </a>
            <span class="badge bg-<?= in_array($credit['status'], ['Closed', 'Used']) ? 'success' : ($credit['status'] === 'Partial' ? 'warning' : 'primary') ?> fs-6">
                <?= esc($credit['status']) ?>
            </span>
        </div>
    </div>
    <div class="card-body">
        <div class="row g-3 mb-4">
            <div class="col-sm-6">
                <small class="text-muted d-block text-uppercase fw-bold">Vendor</small>
                <div class="fs-5 fw-bold text-dark">
                    <?php if (!empty($credit['vendor_id'])): ?>
                        <a href="<?= site_url('vendors/view/' . $credit['vendor_id']) ?>" class="text-decoration-none text-primary" title="View Vendor Details">
                            <?= esc($credit['vendor_name'] ?? 'N/A') ?> <i class="fas fa-external-link-alt small ms-1" style="font-size: 0.72rem;"></i>
                        </a>
                    <?php else: ?>
                        <?= esc($credit['vendor_name'] ?? 'N/A') ?>
                    <?php endif; ?>
                </div>
                <?php
                $addrParts = array_filter([
                    trim((string) ($credit['vendor_address1'] ?? '')),
                    trim((string) ($credit['vendor_address2'] ?? '')),
                    trim((string) ($credit['vendor_city'] ?? '')),
                    trim((string) ($credit['vendor_state'] ?? '')),
                    trim((string) ($credit['vendor_pincode'] ?? '')),
                ]);
                ?>
                <?php if (!empty($addrParts)): ?>
                    <div class="small text-muted mt-1"><i class="fas fa-map-marker-alt me-1"></i><?= esc(implode(', ', $addrParts)) ?></div>
                <?php endif; ?>
                <?php if (!empty($credit['vendor_phone'])): ?>
                    <div class="small text-muted"><i class="fas fa-phone me-1"></i><?= esc($credit['vendor_phone']) ?></div>
                <?php endif; ?>
                <?php if (!empty($credit['vendor_whatsapp']) && $credit['vendor_whatsapp'] !== ($credit['vendor_phone'] ?? '')): ?>
                    <div class="small text-muted"><i class="fab fa-whatsapp text-success me-1"></i><?= esc($credit['vendor_whatsapp']) ?></div>
                <?php endif; ?>
                <?php if (!empty($credit['vendor_email'])): ?>
                    <div class="small text-muted"><i class="fas fa-envelope me-1"></i><?= esc($credit['vendor_email']) ?></div>
                <?php endif; ?>
                <?php if (!empty($credit['vendor_gstin'])): ?>
                    <div class="small text-muted"><i class="fas fa-id-card me-1"></i>GSTIN: <?= esc($credit['vendor_gstin']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-sm-6 text-sm-end">
                <small class="text-muted d-block text-uppercase fw-bold">Credit / Debit Note Date</small>
                <div class="fs-6 fw-semibold text-dark">
                    <?= !empty($credit['credit_note_date']) ? date('d M Y', strtotime($credit['credit_note_date'])) : 'N/A' ?>
                </div>
                <div class="mt-2">
                    <small class="text-muted d-block text-uppercase fw-bold">Applied / Linked Bill</small>
                    <?php if (!empty($credit['bill_number'])): ?>
                        <a href="<?= site_url('bills') ?>?bill_number=<?= urlencode($credit['bill_number']) ?>" class="badge bg-light text-primary border text-decoration-none">
                            <i class="fas fa-file-invoice-dollar me-1"></i>Bill #<?= esc($credit['bill_number']) ?>
                        </a>
                        <?php if (!empty($credit['bill_date']) || !empty($credit['bill_total_amount'])): ?>
                            <div class="small text-muted mt-1">
                                <?= !empty($credit['bill_date']) ? date('d M Y', strtotime($credit['bill_date'])) : '' ?>
                                <?= !empty($credit['bill_total_amount']) ? ' &middot; ₹' . number_format((float) $credit['bill_total_amount'], 2) : '' ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="small text-muted">Not linked to a specific bill</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Line Items -->
        <div class="mb-4">
            <small class="text-muted text-uppercase fw-bold d-block mb-2"><i class="fas fa-list me-1"></i> Line Items</small>
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 40px;">#</th>
                            <th>Item / Description</th>
                            <th>HSN</th>
                            <th class="text-center">Qty</th>
                            <th class="text-end">Rate</th>
                            <th class="text-center">GST %</th>
                            <th class="text-end">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($credit['items'])): ?>
                            <?php foreach ($credit['items'] as $idx => $it): ?>
                                <tr>
                                    <td class="text-muted"><?= $idx + 1 ?></td>
                                    <td>
                                        <div class="fw-semibold"><?= esc($it['product_name'] ?: $it['description']) ?></div>
                                        <?php if (!empty($it['product_name']) && !empty($it['description']) && $it['description'] !== $it['product_name']): ?>
                                            <div class="small text-muted"><?= esc($it['description']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small"><?= esc($it['hsn_code'] ?: '-') ?></td>
                                    <td class="text-center"><?= rtrim(rtrim(number_format((float) $it['quantity'], 2, '.', ''), '0'), '.') ?></td>
                                    <td class="text-end">₹<?= number_format((float) $it['rate'], 2) ?></td>
                                    <td class="text-center"><?= (float) $it['tax_percentage'] ?>%</td>
                                    <td class="text-end fw-bold">₹<?= number_format((float) $it['amount'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td class="text-muted">1</td>
                                <td>
                                    <div class="fw-semibold"><?= esc(!empty($credit['notes']) ? $credit['notes'] : 'Vendor Credit / Debit Adjustment') ?></div>
                                    <?php if (!empty($credit['bill_number'])): ?>
                                        <div class="small text-muted">Against Bill #<?= esc($credit['bill_number']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="small">-</td>
                                <td class="text-center">1</td>
                                <td class="text-end">₹<?= number_format((float) ($credit['amount'] ?? 0), 2) ?></td>
                                <td class="text-center">-</td>
                                <td class="text-end fw-bold">₹<?= number_format((float) ($credit['amount'] ?? 0), 2) ?></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card bg-light border-0 mb-4">
            <div class="card-body p-3">
                <div class="row text-center">
                    <div class="col-4 border-end">
                        <small class="text-muted text-uppercase fw-bold d-block">Credit Amount</small>
                        <span class="fs-4 fw-bold text-primary">₹<?= number_format((float) ($credit['amount'] ?? 0), 2) ?></span>
                    </div>
                    <div class="col-4 border-end">
                        <small class="text-muted text-uppercase fw-bold d-block">Used Amount</small>
                        <span class="fs-4 fw-bold text-success">₹<?= number_format((float) ($credit['used_amount'] ?? 0), 2) ?></span>
                    </div>
                    <div class="col-4">
                        <small class="text-muted text-uppercase fw-bold d-block">Remaining Balance</small>
                        <span class="fs-4 fw-bold <?= (float) ($credit['balance'] ?? 0) > 0.01 ? 'text-danger' : 'text-muted' ?>">
                            ₹<?= number_format((float) ($credit['balance'] ?? 0), 2) ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="mb-3">
            <small class="text-muted text-uppercase fw-bold d-block mb-1">Notes / Remarks</small>
            <div class="p-2 bg-light rounded border small text-dark"><?= !empty($credit['notes']) ? nl2br(esc($credit['notes'])) : '<span class="text-muted">No notes</span>' ?></div>
        </div>

        <div class="row g-2 pt-2 border-top small text-muted">
            <div class="col-sm-4">
                <strong>Created:</strong> <?= !empty($credit['created_at']) ? date('d M Y, h:i A', strtotime($credit['created_at'])) : '-' ?>
            </div>
            <div class="col-sm-4">
                <strong>Updated:</strong> <?= !empty($credit['updated_at']) ? date('d M Y, h:i A', strtotime($credit['updated_at'])) : '-' ?>
            </div>
            <div class="col-sm-4 text-sm-end">
                <strong>Created By:</strong> <?= esc($credit['created_by_name'] ?? 'System / Zoho Sync') ?>
            </div>
        </div>
    </div>
</div>
