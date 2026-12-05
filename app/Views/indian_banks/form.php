<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h1 class="m-0"><i class="fas fa-landmark text-primary me-2"></i><?= esc($title) ?></h1>
    <a href="<?= site_url('indian_banks') ?>" class="btn btn-sm btn-secondary">
        <i class="fas fa-arrow-left me-1"></i> Back to Indian Banks
    </a>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$isEdit = !empty($bank);
$actionUrl = $isEdit ? site_url('indian_banks/update/' . $bank['id']) : site_url('indian_banks/store');
?>
<div class="card shadow-sm">
    <div class="card-header text-white py-2 px-3">
        <h6 class="mb-0 fw-bold text-uppercase"><?= $isEdit ? 'Edit Indian Bank' : 'Add Indian Bank' ?></h6>
    </div>
    <form method="post" action="<?= $actionUrl ?>">
        <?= csrf_field() ?>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Bank Name <span class="text-danger">*</span></label>
                    <input type="text" name="bank_name" class="form-control" value="<?= esc(old('bank_name', $bank['bank_name'] ?? '')) ?>" placeholder="e.g. State Bank of India" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Short Code</label>
                    <input type="text" name="short_code" class="form-control text-uppercase" value="<?= esc(old('short_code', $bank['short_code'] ?? '')) ?>" placeholder="e.g. SBI">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-select" required>
                        <option value="active" <?= old('status', $bank['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= old('status', $bank['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="<?= site_url('indian_banks') ?>" class="btn btn-secondary btn-sm">Cancel</a>
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fas fa-save me-1"></i> <?= $isEdit ? 'Update Bank' : 'Save Bank' ?>
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
