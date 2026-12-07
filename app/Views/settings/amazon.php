<?= $this->extend('layouts/master') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h4 class="mb-0"><i class="fab fa-amazon text-warning me-2"></i>Amazon Seller Integration</h4>
        <div class="text-muted small">Configure Amazon Selling Partner API (SP-API) credentials and order defaults</div>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= site_url('amazon_orders') ?>" class="btn btn-outline-primary btn-sm">
            <i class="fas fa-boxes me-1"></i> Open Amazon Orders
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

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold"><i class="fas fa-cog text-primary me-2"></i>SP-API & Marketplace Configuration</h6>
                <?php if (($config['amazon_enabled'] ?? '0') === '1'): ?>
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">Enabled</span>
                <?php else: ?>
                    <span class="badge bg-secondary-subtle text-secondary border px-2 py-1">Disabled</span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <form action="<?= site_url('settings/integrations/amazon/save') ?>" method="post">
                    <?= csrf_field() ?>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <div class="form-check form-switch mt-1">
                                <input class="form-check-input" type="checkbox" id="amazon_enabled" name="amazon_enabled" value="1" <?= ($config['amazon_enabled'] ?? '0') === '1' ? 'checked' : '' ?>>
                                <label class="form-check-label fw-semibold" for="amazon_enabled">Enable Amazon Integration</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch mt-1">
                                <input class="form-check-input" type="checkbox" id="amazon_auto_sync_enabled" name="amazon_auto_sync_enabled" value="1" <?= ($config['amazon_auto_sync_enabled'] ?? '0') === '1' ? 'checked' : '' ?>>
                                <label class="form-check-label fw-semibold" for="amazon_auto_sync_enabled">Enable Scheduled Auto-Sync</label>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Seller ID / Merchant Token</label>
                            <input type="text" name="amazon_seller_id" class="form-control" placeholder="e.g. A3XXXXXXXXXXXX" value="<?= esc($config['amazon_seller_id'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Default Marketplace</label>
                            <select name="amazon_marketplace_id" id="amazon_marketplace_id" class="form-select">
                                <?php foreach ($marketplaces as $mpId => $mp): ?>
                                    <option value="<?= esc($mpId) ?>" data-region="<?= esc($mp['region']) ?>" <?= ($config['amazon_marketplace_id'] ?? 'A21TJRUUN4KGV') === $mpId ? 'selected' : '' ?>>
                                        <?= esc($mp['name']) ?> (<?= esc($mpId) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">SP-API Region</label>
                            <select name="amazon_region" id="amazon_region" class="form-select">
                                <?php foreach ($regions as $rKey => $rInfo): ?>
                                    <option value="<?= esc($rKey) ?>" <?= ($config['amazon_region'] ?? 'eu') === $rKey ? 'selected' : '' ?>>
                                        <?= esc($rInfo['label']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Default ERP Customer (for Invoicing)</label>
                            <select name="amazon_default_customer_id" class="form-select">
                                <option value="">-- Match / Select at Invoice Creation --</option>
                                <?php foreach ($customers as $cust): ?>
                                    <option value="<?= (int) $cust['id'] ?>" <?= ((string) ($config['amazon_default_customer_id'] ?? '') === (string) $cust['id']) ? 'selected' : '' ?>>
                                        <?= esc($cust['name'] . (!empty($cust['contact_person']) ? ' (' . $cust['contact_person'] . ')' : '')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <hr class="my-4">
                    <h6 class="fw-bold mb-3"><i class="fas fa-key text-warning me-2"></i>Login with Amazon (LWA) Credentials</h6>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">LWA Client ID</label>
                        <input type="text" name="amazon_lwa_client_id" class="form-control font-monospace" placeholder="amzn1.application-oa2-client...." value="<?= esc($config['amazon_lwa_client_id'] ?? '') ?>">
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">LWA Client Secret</label>
                            <input type="password" name="amazon_lwa_client_secret" class="form-control font-monospace" placeholder="<?= !empty($config['amazon_lwa_client_secret']) ? '•••••••••••••••• (Saved - leave blank to keep)' : 'amzn1.oa2-cs.v1....' ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">LWA Refresh Token</label>
                            <input type="password" name="amazon_refresh_token" class="form-control font-monospace" placeholder="<?= !empty($config['amazon_refresh_token']) ? '•••••••••••••••• (Saved - leave blank to keep)' : 'Atzr|IwEBIA...' ?>">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Save Amazon Settings
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold"><i class="fas fa-plug text-success me-2"></i>Connection & Sync Status</h6>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <div class="text-muted small">Last Order Sync</div>
                    <div class="fw-semibold">
                        <?= !empty($config['amazon_last_sync_at']) ? esc(date('d M Y, h:i A', strtotime($config['amazon_last_sync_at']))) : 'Never synced' ?>
                    </div>
                </div>

                <form action="<?= site_url('settings/integrations/amazon/test') ?>" method="post" class="d-grid gap-2">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-success">
                        <i class="fas fa-vial me-1"></i> Test SP-API Connection
                    </button>
                </form>
            </div>
        </div>

        <div class="card shadow-sm border-0 bg-light">
            <div class="card-body small text-muted">
                <div class="fw-bold text-dark mb-2"><i class="fas fa-info-circle text-info me-1"></i>Getting Started</div>
                <p class="mb-2">1. Create an SP-API application in <strong>Amazon Seller Central</strong> &rarr; Apps &amp; Services &rarr; Develop Apps.</p>
                <p class="mb-2">2. Grant <strong>Orders</strong> &amp; <strong>Amazon Fulfillment</strong> roles, authorize your Seller account, and copy the <strong>LWA Client ID</strong>, <strong>Client Secret</strong>, and <strong>Refresh Token</strong>.</p>
                <p class="mb-0">3. Don't have SP-API keys yet? You can still import Seller Central <strong>Order Reports (.tsv / .txt / .csv)</strong> directly inside the <strong>Amazon Orders</strong> module.</p>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const mpSelect = document.getElementById('amazon_marketplace_id');
    const regSelect = document.getElementById('amazon_region');
    if (mpSelect && regSelect) {
        mpSelect.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            const region = opt ? opt.getAttribute('data-region') : '';
            if (region) {
                regSelect.value = region;
            }
        });
    }
});
</script>
<?= $this->endSection() ?>
