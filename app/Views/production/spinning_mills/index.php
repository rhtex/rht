<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-3 align-items-center">
    <div class="col-sm-6">
        <h1 class="m-0"><i class="fas fa-city text-primary me-2"></i>Spinning Mills</h1>
    </div>
    <div class="col-sm-6 text-end">
        <div class="d-inline-flex gap-2 align-items-center">
            <a href="<?= site_url('production/spinning-mills') ?>" class="btn btn-sm btn-outline-secondary" title="Refresh List">
                <i class="fas fa-sync-alt me-1"></i> Refresh
            </a>
            <a href="<?= site_url('production/spinning-mills/create') ?>" class="btn btn-sm btn-primary">
                <i class="fas fa-plus me-1"></i> Add Spinning Mill
            </a>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$totalMills    = count($mills ?? []);
$activeMills   = 0;
$inactiveMills = 0;
foreach ($mills ?? [] as $m) {
    if (($m['status'] ?? '') === 'Active') {
        $activeMills++;
    } else {
        $inactiveMills++;
    }
}
?>

<div class="row g-2 g-md-3 mb-3">
    <div class="col-6 col-md-4">
        <div class="bt-stat bt-g-blue" style="cursor:default;">
            <i class="fas fa-city bt-stat-icon"></i>
            <div class="bt-stat-num"><?= number_format($totalMills) ?></div>
            <div class="bt-stat-label">Total Spinning Mills</div>
            <div class="progress"><div class="progress-bar" style="width:100%"></div></div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="bt-stat bt-g-green" style="cursor:default;">
            <i class="fas fa-check-circle bt-stat-icon"></i>
            <div class="bt-stat-num"><?= number_format($activeMills) ?></div>
            <div class="bt-stat-label">Active Mills</div>
            <div class="progress"><div class="progress-bar" style="width:<?= ($totalMills > 0) ? min(100, round(($activeMills / $totalMills) * 100)) : 0 ?>%"></div></div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="bt-stat bt-g-slate" style="cursor:default;">
            <i class="fas fa-pause-circle bt-stat-icon"></i>
            <div class="bt-stat-num"><?= number_format($inactiveMills) ?></div>
            <div class="bt-stat-label">Inactive Mills</div>
            <div class="progress"><div class="progress-bar" style="width:<?= ($totalMills > 0) ? min(100, round(($inactiveMills / $totalMills) * 100)) : 0 ?>%"></div></div>
        </div>
    </div>
</div>

<div class="card card-outline card-secondary shadow-sm">
    <div class="card-header py-2 bg-white">
        <h3 class="card-title fw-bold">Spinning Mill Master</h3>
    </div>
    <div class="card-body p-0">
        <!-- Mobile Card List -->
        <div class="erp-mobile-list p-2 bg-light">
            <?php if (!empty($mills)): ?>
                <?php foreach ($mills as $mill): ?>
                    <div class="erp-mobile-card">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div class="fw-bold text-dark" style="white-space: normal; word-break: break-word; line-height: 1.35; min-width: 0; flex: 1 1 auto;">
                                <?= esc($mill['name']) ?>
                            </div>
                            <span class="badge text-bg-<?= ($mill['status'] ?? '') === 'Active' ? 'success' : 'secondary' ?>" style="flex: 0 0 auto;">
                                <?= esc($mill['status'] ?? 'Inactive') ?>
                            </span>
                        </div>
                        <div class="text-muted small mt-1">
                            <?= esc($mill['code'] ? 'Code: ' . $mill['code'] : '') ?>
                            <?= (!empty($mill['code']) && !empty($mill['location'])) ? ' &middot; ' : '' ?>
                            <?= esc($mill['location'] ?: '') ?>
                            <?= !empty($mill['phone']) ? ' &middot; ' . esc($mill['phone']) : '' ?>
                        </div>
                        <div class="d-flex justify-content-end gap-2 mt-2 pt-2 border-top">
                            <a href="<?= site_url('production/spinning-mills/edit/' . $mill['id']) ?>" class="btn btn-xs btn-outline-warning">
                                <i class="fas fa-edit me-1"></i>Edit
                            </a>
                            <a href="<?= site_url('production/spinning-mills/delete/' . $mill['id']) ?>" class="btn btn-xs btn-outline-danger" onclick="return confirm('Delete spinning mill <?= esc($mill['name'], 'js') ?>?')">
                                <i class="fas fa-trash me-1"></i>Delete
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center text-muted py-4">No spinning mills found.</div>
            <?php endif; ?>
        </div>

        <!-- Desktop Table -->
        <div class="table-responsive erp-desktop-wrap">
            <table class="table table-striped table-hover align-middle mb-0 w-100">
                <thead class="table-light">
                    <tr>
                        <th class="text-center" style="width: 48px;">#</th>
                        <th>Mill Name</th>
                        <th>Code</th>
                        <th>Location</th>
                        <th>Contact Person</th>
                        <th>Phone</th>
                        <th class="text-center">Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($mills)): ?>
                        <?php foreach ($mills as $idx => $mill): ?>
                            <tr>
                                <td class="text-center text-muted fw-semibold"><?= $idx + 1 ?></td>
                                <td class="fw-semibold text-dark"><?= esc($mill['name']) ?></td>
                                <td><code class="text-dark"><?= esc($mill['code'] ?: '-') ?></code></td>
                                <td><?= esc($mill['location'] ?: '-') ?></td>
                                <td><?= esc($mill['contact_person'] ?: '-') ?></td>
                                <td class="text-nowrap"><?= esc($mill['phone'] ?: '-') ?></td>
                                <td class="text-center">
                                    <span class="badge text-bg-<?= ($mill['status'] ?? '') === 'Active' ? 'success' : 'secondary' ?>">
                                        <?= esc($mill['status'] ?? 'Inactive') ?>
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= site_url('production/spinning-mills/edit/' . $mill['id']) ?>" class="btn btn-outline-warning" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="<?= site_url('production/spinning-mills/delete/' . $mill['id']) ?>" class="btn btn-outline-danger" title="Delete" onclick="return confirm('Delete spinning mill <?= esc($mill['name'], 'js') ?>?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                <i class="fas fa-city fa-2x text-muted mb-2 d-block"></i>
                                No spinning mills recorded yet.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
