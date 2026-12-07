<?= $this->extend('layouts/master') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h4 class="mb-0"><i class="fas fa-file-invoice-dollar text-danger me-2"></i>GST Verification (Filed / Not Filed)</h4>
        <div class="text-muted small">Track GSTR-1 &amp; GSTR-2B filing verification across Purchase Bills, GST Expenses &amp; Sales Invoices</div>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= site_url('gst_verification/export-csv?' . http_build_query($filters)) ?>" class="btn btn-outline-success btn-sm">
            <i class="fas fa-file-csv me-1"></i> Export CSV
        </a>
    </div>
</div>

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

<!-- Summary KPIs -->
<div class="row g-2 mb-3">
    <div class="col-6 col-md-4 col-lg">
        <div class="bt-stat bg-white p-3 rounded shadow-sm border-start border-4 border-primary h-100">
            <div class="text-muted small">Total GST Bills</div>
            <div class="fs-4 fw-bold"><?= number_format((int) $stats['total_count']) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg">
        <div class="bt-stat bg-white p-3 rounded shadow-sm border-start border-4 border-success h-100">
            <div class="text-muted small">Filed / Verified</div>
            <div class="fs-4 fw-bold text-success"><?= number_format((int) $stats['filed_count']) ?></div>
            <div class="small text-muted">Tax: &#8377;<?= number_format((float) $stats['filed_tax'], 2) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg">
        <div class="bt-stat bg-white p-3 rounded shadow-sm border-start border-4 border-warning h-100">
            <div class="text-muted small">Not Filed (Pending)</div>
            <div class="fs-4 fw-bold text-warning"><?= number_format((int) $stats['not_filed_count']) ?></div>
            <div class="small text-muted">Tax: &#8377;<?= number_format((float) $stats['pending_tax'], 2) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-6 col-lg">
        <div class="bt-stat bg-white p-3 rounded shadow-sm border-start border-4 border-danger h-100">
            <div class="text-muted small">Mismatch / Hold</div>
            <div class="fs-4 fw-bold text-danger"><?= number_format((int) $stats['mismatch_count']) ?></div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-lg">
        <div class="bt-stat bg-white p-3 rounded shadow-sm border-start border-4 border-info h-100">
            <div class="text-muted small">Input ITC vs Output GST</div>
            <div class="small fw-bold text-info">Input: &#8377;<?= number_format((float) $stats['input_gst'], 2) ?></div>
            <div class="small fw-bold text-primary">Output: &#8377;<?= number_format((float) $stats['output_gst'], 2) ?></div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card shadow-sm border-0 mb-3">
    <div class="card-body py-2">
        <form method="get" action="<?= site_url('gst_verification') ?>" class="row g-2 align-items-end">
            <div class="col-6 col-md-2">
                <label class="form-label small text-muted mb-1">Bill Type</label>
                <select name="doc_type" class="form-select form-select-sm">
                    <option value="all" <?= $filters['doc_type'] === 'all' ? 'selected' : '' ?>>All GST Bills</option>
                    <option value="bill" <?= $filters['doc_type'] === 'bill' ? 'selected' : '' ?>>Purchase Bills</option>
                    <option value="expense" <?= $filters['doc_type'] === 'expense' ? 'selected' : '' ?>>GST Expenses</option>
                    <option value="invoice" <?= $filters['doc_type'] === 'invoice' ? 'selected' : '' ?>>Sales Invoices</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small text-muted mb-1">Filing Status</label>
                <select name="gst_status" class="form-select form-select-sm">
                    <option value="all" <?= $filters['gst_status'] === 'all' ? 'selected' : '' ?>>All</option>
                    <option value="Not Filed" <?= $filters['gst_status'] === 'Not Filed' ? 'selected' : '' ?>>Not Filed</option>
                    <option value="Filed" <?= $filters['gst_status'] === 'Filed' ? 'selected' : '' ?>>Filed</option>
                    <option value="Mismatch" <?= $filters['gst_status'] === 'Mismatch' ? 'selected' : '' ?>>Mismatch</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small text-muted mb-1">From Date</label>
                <input type="date" name="from_date" class="form-control form-control-sm" value="<?= esc($filters['from_date']) ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small text-muted mb-1">To Date</label>
                <input type="date" name="to_date" class="form-control form-control-sm" value="<?= esc($filters['to_date']) ?>">
            </div>
            <div class="col-8 col-md-2">
                <label class="form-label small text-muted mb-1">Search Bill # / Party / GSTIN</label>
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Bill #, GSTIN..." value="<?= esc($filters['search']) ?>">
            </div>
            <div class="col-4 col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="fas fa-filter me-1"></i> Filter</button>
                <a href="<?= site_url('gst_verification') ?>" class="btn btn-outline-secondary btn-sm"><i class="fas fa-times"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Bulk Update Bar + List -->
<form action="<?= site_url('gst_verification/bulk-update') ?>" method="post" id="gstBulkForm">
    <?= csrf_field() ?>
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="small fw-semibold text-muted">Bulk Action:</span>
                <select name="bulk_status" class="form-select form-select-sm" style="width: 130px">
                    <option value="Filed">Mark Filed</option>
                    <option value="Not Filed">Mark Not Filed</option>
                    <option value="Mismatch">Mark Mismatch</option>
                </select>
                <input type="text" name="bulk_period" class="form-control form-control-sm" style="width: 140px" placeholder="Period (e.g. Dec 2026)" value="<?= date('M Y') ?>">
                <input type="date" name="bulk_date" class="form-control form-control-sm" style="width: 145px" value="<?= date('Y-m-d') ?>">
                <button type="submit" class="btn btn-sm btn-success">
                    <i class="fas fa-check-double me-1"></i> Apply to Selected
                </button>
            </div>
            <span class="small text-muted"><?= count($rows) ?> record(s)</span>
        </div>

        <div class="card-body p-0">
            <?php if (empty($rows)): ?>
                <div class="text-center py-5 px-3 text-muted">
                    <i class="fas fa-check-circle fa-3x text-success mb-3 opacity-75"></i>
                    <h5>No GST Bills Found</h5>
                    <p class="small mb-0">Try expanding the date range or changing the bill type / status filter.</p>
                </div>
            <?php else: ?>
                <!-- Mobile Cards -->
                <div class="erp-mobile-list p-2">
                    <?php foreach ($rows as $r): ?>
                        <?php $st = $r['gst_filed_status'] ?: 'Not Filed'; ?>
                        <div class="card mb-2 border shadow-sm">
                            <div class="card-body p-3">
                                <div class="d-flex justify-content-between align-items-start mb-1">
                                    <div>
                                        <span class="badge bg-<?= $r['doc_type'] === 'invoice' ? 'primary' : ($r['doc_type'] === 'expense' ? 'info text-dark' : 'secondary') ?> me-1">
                                            <?= strtoupper($r['doc_type']) ?>
                                        </span>
                                        <a href="<?= esc($r['view_url']) ?>" class="fw-bold text-decoration-none font-monospace"><?= esc($r['doc_number']) ?></a>
                                    </div>
                                    <span class="badge bg-<?= $st === 'Filed' ? 'success' : ($st === 'Mismatch' ? 'danger' : 'warning text-dark') ?>">
                                        <?= esc($st) ?>
                                    </span>
                                </div>
                                <div class="small fw-semibold"><?= esc($r['party_name'] ?: '-') ?></div>
                                <div class="small text-muted mb-2">
                                    <?= esc(date('d M Y', strtotime($r['doc_date']))) ?>
                                    <?= !empty($r['party_gstin']) ? ' &middot; GSTIN: ' . esc($r['party_gstin']) : '' ?>
                                </div>
                                <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                    <div class="small">
                                        Tax: <strong class="text-primary">&#8377;<?= number_format((float) $r['tax_amount'], 2) ?></strong>
                                        &middot; Total: &#8377;<?= number_format((float) $r['total_amount'], 2) ?>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary" onclick='openGstVerifyModal(<?= json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                        Update
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Desktop Table -->
                <div class="erp-desktop-wrap table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 34px"><input type="checkbox" id="gstSelectAll" class="form-check-input"></th>
                                <th>Type &amp; Bill #</th>
                                <th>Date</th>
                                <th>Party &amp; GSTIN</th>
                                <th class="text-end">Taxable</th>
                                <th class="text-end">GST Tax</th>
                                <th class="text-end">Bill Total</th>
                                <th>GST Filed Status</th>
                                <th>Return Period / Date</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r): ?>
                                <?php
                                    $st = $r['gst_filed_status'] ?: 'Not Filed';
                                    $token = $r['doc_type'] . ':' . $r['doc_id'];
                                    $typeBadge = match ($r['doc_type']) {
                                        'invoice' => ['primary', 'Sales Invoice'],
                                        'expense' => ['info text-dark', 'GST Expense'],
                                        default   => ['secondary', 'Purchase Bill'],
                                    };
                                    $stBadge = match ($st) {
                                        'Filed'    => 'success',
                                        'Mismatch' => 'danger',
                                        default    => 'warning text-dark',
                                    };
                                ?>
                                <tr>
                                    <td><input type="checkbox" name="selected_docs[]" value="<?= esc($token) ?>" class="form-check-input gst-row-cb"></td>
                                    <td>
                                        <span class="badge bg-<?= $typeBadge[0] ?> mb-1"><?= $typeBadge[1] ?></span><br>
                                        <a href="<?= esc($r['view_url']) ?>" class="fw-bold text-decoration-none font-monospace" target="_blank">
                                            <?= esc($r['doc_number']) ?>
                                        </a>
                                    </td>
                                    <td class="small"><?= esc(date('d M Y', strtotime($r['doc_date']))) ?></td>
                                    <td>
                                        <div class="fw-semibold"><?= esc($r['party_name'] ?: '-') ?></div>
                                        <div class="small text-muted font-monospace"><?= esc($r['party_gstin'] ?: 'No GSTIN') ?></div>
                                    </td>
                                    <td class="text-end small">&#8377;<?= number_format((float) $r['subtotal'], 2) ?></td>
                                    <td class="text-end fw-bold text-primary">&#8377;<?= number_format((float) $r['tax_amount'], 2) ?></td>
                                    <td class="text-end fw-bold">&#8377;<?= number_format((float) $r['total_amount'], 2) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $stBadge ?>"><?= esc($st) ?></span>
                                        <?php if (!empty($r['gst_verification_notes'])): ?>
                                            <div class="small text-muted text-truncate" style="max-width: 160px" title="<?= esc($r['gst_verification_notes']) ?>">
                                                <?= esc($r['gst_verification_notes']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small">
                                        <div><?= esc($r['gst_filed_period'] ?: '-') ?></div>
                                        <?php if (!empty($r['gst_filed_date'])): ?>
                                            <div class="text-muted"><?= esc(date('d M Y', strtotime($r['gst_filed_date']))) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <button type="button" class="btn btn-sm btn-outline-primary" onclick='openGstVerifyModal(<?= json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                            <i class="fas fa-edit me-1"></i> Verify
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</form>

<!-- Single Document GST Verification Modal -->
<div class="modal fade" id="gstVerifyModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= site_url('gst_verification/update-status') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="doc_type" id="gv_doc_type">
            <input type="hidden" name="doc_id" id="gv_doc_id">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-check-circle text-success me-2"></i>GST Verification: <span id="gv_doc_title" class="font-monospace"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">GST Filing Status</label>
                    <select name="gst_filed_status" id="gv_status" class="form-select">
                        <option value="Not Filed">Not Filed (Pending)</option>
                        <option value="Filed">Filed / Verified in GSTR</option>
                        <option value="Mismatch">Mismatch / Hold</option>
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Return Period</label>
                        <input type="text" name="gst_filed_period" id="gv_period" class="form-control" placeholder="e.g. Dec 2026 / Q3" value="<?= date('M Y') ?>">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Verified / Filed Date</label>
                        <input type="date" name="gst_filed_date" id="gv_date" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Verification Notes</label>
                    <textarea name="gst_verification_notes" id="gv_notes" rows="2" class="form-control" placeholder="GSTR-2B / GSTR-1 reference or mismatch reason..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Save Verification</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectAll = document.getElementById('gstSelectAll');
    if (selectAll) {
        selectAll.addEventListener('change', function () {
            document.querySelectorAll('.gst-row-cb').forEach(cb => cb.checked = selectAll.checked);
        });
    }
});

function openGstVerifyModal(row) {
    document.getElementById('gv_doc_type').value = row.doc_type;
    document.getElementById('gv_doc_id').value = row.doc_id;
    document.getElementById('gv_doc_title').textContent = row.doc_number;
    document.getElementById('gv_status').value = row.gst_filed_status || 'Not Filed';
    document.getElementById('gv_period').value = row.gst_filed_period || '<?= date('M Y') ?>';
    document.getElementById('gv_date').value = row.gst_filed_date || '<?= date('Y-m-d') ?>';
    document.getElementById('gv_notes').value = row.gst_verification_notes || '';
    new bootstrap.Modal(document.getElementById('gstVerifyModal')).show();
}
</script>
<?= $this->endSection() ?>
