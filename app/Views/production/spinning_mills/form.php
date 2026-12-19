<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-2">
    <div class="col-sm-6">
        <h1 class="fw-bold text-dark">
            <i class="fas fa-city text-primary me-2"></i><?= isset($mill) ? 'Edit Spinning Mill' : 'Add Spinning Mill' ?>
        </h1>
    </div>
    <div class="col-sm-6 text-end">
        <a href="<?= site_url('production/spinning-mills') ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3 shadow-none">
            <i class="fas fa-arrow-left me-1"></i> Back
        </a>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4" style="border-radius: 12px; max-width: 720px; margin: auto;">
    <div class="card-header border-0 py-3" style="background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);">
        <h5 class="card-title text-white mb-0 fw-bold">
            <i class="fas fa-industry me-2"></i><?= isset($mill) ? 'Spinning Mill Details' : 'New Spinning Mill Details' ?>
        </h5>
    </div>
    <form action="<?= isset($mill) ? site_url('production/spinning-mills/update/' . $mill['id']) : site_url('production/spinning-mills/store') ?>" method="post">
        <?= csrf_field() ?>
        <div class="card-body p-4 bg-white">
            <?php if (session()->has('errors')): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach (session('errors') as $e): ?>
                            <li><?= esc($e) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label fw-semibold">Mill Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="<?= esc(old('name', $mill['name'] ?? '')) ?>" required placeholder="e.g. Birla Spinning Mills, KPR Mill">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Mill Code</label>
                    <input type="text" name="code" class="form-control" value="<?= esc(old('code', $mill['code'] ?? '')) ?>" placeholder="e.g. SM-01">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Location / City</label>
                    <input type="text" name="location" class="form-control" value="<?= esc(old('location', $mill['location'] ?? '')) ?>" placeholder="e.g. Coimbatore, Erode">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Contact Person</label>
                    <input type="text" name="contact_person" class="form-control" value="<?= esc(old('contact_person', $mill['contact_person'] ?? '')) ?>" placeholder="Contact person name">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Phone</label>
                    <input type="text" name="phone" class="form-control" value="<?= esc(old('phone', $mill['phone'] ?? '')) ?>" placeholder="Phone / Mobile number">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-select" required>
                        <option value="Active" <?= old('status', $mill['status'] ?? 'Active') === 'Active' ? 'selected' : '' ?>>Active</option>
                        <option value="Inactive" <?= old('status', $mill['status'] ?? 'Active') === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Notes</label>
                    <textarea name="notes" rows="2" class="form-control" placeholder="Optional remarks about yarn quality, counts supplied, etc."><?= esc(old('notes', $mill['notes'] ?? '')) ?></textarea>
                </div>
            </div>
        </div>
        <div class="card-footer text-end bg-light border-top p-3">
            <button type="submit" class="btn btn-success rounded-pill px-4 shadow-sm">
                <i class="fas fa-check-circle me-1"></i> <?= isset($mill) ? 'Update Spinning Mill' : 'Save Spinning Mill' ?>
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
