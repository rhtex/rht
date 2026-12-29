<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?>WhatsApp Meta API Settings<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h4 class="mb-0"><i class="fab fa-whatsapp text-success me-2"></i>WhatsApp Meta Cloud API</h4>
        <div class="text-muted small">Configure the official Meta WhatsApp Business Cloud API directly (Graph API)</div>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= site_url('whatsapp') ?>" class="btn btn-success btn-sm">
            <i class="fab fa-whatsapp me-1"></i> Open WhatsApp Inbox
        </a>
        <a href="<?= site_url('settings') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1"></i> App Settings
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
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h6 class="mb-0 fw-bold"><i class="fas fa-cog text-success me-2"></i>Official Meta API Configuration</h6>
                <div class="d-flex align-items-center gap-2">
                    <?php if ($isConfigured): ?>
                        <span class="badge bg-info-subtle text-info border border-info-subtle px-2 py-1">Credentials Saved</span>
                    <?php else: ?>
                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1">Setup Needed</span>
                    <?php endif; ?>
                    <?php if (($config['whatsapp_enabled'] ?? '0') === '1'): ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">Enabled</span>
                    <?php else: ?>
                        <span class="badge bg-secondary-subtle text-secondary border px-2 py-1">Disabled</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-body">
                <form action="<?= site_url('settings/integrations/whatsapp/save') ?>" method="post">
                    <?= csrf_field() ?>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <div class="form-check form-switch mt-1">
                                <input class="form-check-input" type="checkbox" id="whatsapp_enabled" name="whatsapp_enabled" value="1" <?= ($config['whatsapp_enabled'] ?? '0') === '1' ? 'checked' : '' ?>>
                                <label class="form-check-label fw-semibold" for="whatsapp_enabled">Enable WhatsApp Meta API</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small mb-1">Graph API Version</label>
                            <select name="whatsapp_api_version" class="form-select form-select-sm">
                                <?php foreach ($apiVersions as $ver): ?>
                                    <option value="<?= esc($ver) ?>" <?= ($config['whatsapp_api_version'] ?? 'v22.0') === $ver ? 'selected' : '' ?>>
                                        <?= esc($ver) ?><?= $ver === 'v22.0' ? ' (Recommended)' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <hr class="my-3">
                    <h6 class="fw-bold mb-3"><i class="fas fa-key text-success me-2"></i>Meta Business Credentials</h6>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Phone Number ID <span class="text-danger">*</span></label>
                            <input type="text" name="whatsapp_phone_number_id" class="form-control font-monospace" placeholder="e.g. 123456789012345" value="<?= esc($config['whatsapp_phone_number_id'] ?? '') ?>" required>
                            <div class="form-text">From Meta App Dashboard → WhatsApp → API Setup.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">WhatsApp Business Account ID (WABA ID)</label>
                            <input type="text" name="whatsapp_waba_id" class="form-control font-monospace" placeholder="e.g. 987654321098765" value="<?= esc($config['whatsapp_waba_id'] ?? '') ?>">
                            <div class="form-text">Required to fetch your approved message templates.</div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Permanent Access Token (System User Token) <span class="text-danger">*</span></label>
                        <input type="password" name="whatsapp_access_token" class="form-control font-monospace" autocomplete="new-password"
                               placeholder="<?= !empty($config['whatsapp_access_token']) ? '•••••••••••••••••••• (Saved — leave blank to keep)' : 'EAAGm0PX4ZCps...' ?>">
                        <div class="form-text">Generate a permanent token in Meta Business Settings → System Users with <code>whatsapp_business_messaging</code> and <code>whatsapp_business_management</code> permissions.</div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Default Country Code</label>
                            <div class="input-group">
                                <span class="input-group-text">+</span>
                                <input type="text" name="whatsapp_default_country_code" class="form-control font-monospace" placeholder="91" value="<?= esc($config['whatsapp_default_country_code'] ?? '91') ?>">
                            </div>
                            <div class="form-text">Prepended automatically to 10-digit numbers (India: 91).</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Default Template Language</label>
                            <input type="text" name="whatsapp_default_template_lang" class="form-control font-monospace" placeholder="en_US" value="<?= esc($config['whatsapp_default_template_lang'] ?? 'en_US') ?>">
                            <div class="form-text">Example: <code>en_US</code>, <code>en</code>, <code>ta</code>.</div>
                        </div>
                    </div>

                    <hr class="my-3">
                    <h6 class="fw-bold mb-3"><i class="fas fa-bell text-primary me-2"></i>Daily Owner Summary (Morning Brief)</h6>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <div class="form-check form-switch mt-1">
                                <input class="form-check-input" type="checkbox" id="whatsapp_owner_summary_enabled" name="whatsapp_owner_summary_enabled" value="1" <?= ($config['whatsapp_owner_summary_enabled'] ?? '0') === '1' ? 'checked' : '' ?>>
                                <label class="form-check-label fw-semibold" for="whatsapp_owner_summary_enabled">Enable Daily Owner Summary</label>
                            </div>
                            <div class="form-text">Works on shared hosting via the Cron URL below (no <code>php spark</code> required).</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Owner WhatsApp Number(s)</label>
                            <input type="text" name="whatsapp_owner_phone" class="form-control font-monospace" placeholder="e.g. 9876543210 or 9876543210, 9123456789" value="<?= esc($config['whatsapp_owner_phone'] ?? '') ?>">
                            <div class="form-text">Comma-separated for multiple management numbers.</div>
                        </div>
                    </div>

                    <?php if (!empty($cronUrl)): ?>
                        <div class="bg-light border rounded p-2 mb-3">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
                                <span class="small fw-semibold"><i class="fas fa-clock text-primary me-1"></i> Shared Hosting Cron URL (cPanel / cron-job.org)</span>
                                <?php if (!empty($lastSummaryDate)): ?>
                                    <span class="badge bg-info-subtle text-info border border-info-subtle">Last sent: <?= esc($lastSummaryDate) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="input-group input-group-sm mb-1">
                                <input type="text" class="form-control font-monospace" id="waCronUrlInput" value="<?= esc($cronUrl) ?>" readonly>
                                <button type="button" class="btn btn-outline-primary" id="btnCopyCronUrl" title="Copy Cron URL"><i class="fas fa-copy"></i> Copy URL</button>
                            </div>
                            <div class="small text-muted">
                                cPanel Cron command (runs once daily at 8:00 AM):
                                <code class="user-select-all d-block mt-1">curl -s "<?= esc($cronUrl) ?>" &gt;/dev/null 2&gt;&amp;1</code>
                            </div>
                            <div class="mt-2">
                                <small class="text-muted">Auto-skipped if already sent today. Add <code>&amp;force=1</code> to test re-sending.</small>
                            </div>
                        </div>
                    <?php endif; ?>

                    <hr class="my-3">
                    <h6 class="fw-bold mb-3"><i class="fas fa-file-alt text-info me-2"></i>Approved Meta Template Mapping (Optional)</h6>
                    <div class="form-text mb-2">Leave blank to send standard text messages (within 24h window). Fill approved Meta template names for reliable delivery outside 24h. Note: <strong>Customer payment notifications are intentionally disabled.</strong></div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Owner Summary Template</label>
                            <input type="text" name="whatsapp_tpl_owner_summary" class="form-control font-monospace form-control-sm" placeholder="e.g. owner_daily_summary" value="<?= esc($config['whatsapp_tpl_owner_summary'] ?? '') ?>">
                            <div class="form-text">1 param: <code>{{1}}</code> summary</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Invoice Template</label>
                            <input type="text" name="whatsapp_tpl_invoice" class="form-control font-monospace form-control-sm" placeholder="e.g. invoice_created" value="<?= esc($config['whatsapp_tpl_invoice'] ?? '') ?>">
                            <div class="form-text">4 params: name, inv#, date, total</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Dispatch / LR Template</label>
                            <input type="text" name="whatsapp_tpl_dispatch" class="form-control font-monospace form-control-sm" placeholder="e.g. dispatch_lr_update" value="<?= esc($config['whatsapp_tpl_dispatch'] ?? '') ?>">
                            <div class="form-text">6 params: name, inv#, transport, LR#, status, URL</div>
                        </div>
                    </div>

                    <hr class="my-3">
                    <h6 class="fw-bold mb-3"><i class="fas fa-shield-alt text-secondary me-2"></i>Webhook Security (Optional)</h6>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Webhook Verify Token</label>
                            <input type="text" name="whatsapp_webhook_verify_token" class="form-control font-monospace" placeholder="Custom secret string for webhook verification" value="<?= esc($config['whatsapp_webhook_verify_token'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Meta App Secret</label>
                            <input type="password" name="whatsapp_app_secret" class="form-control font-monospace" autocomplete="new-password"
                                   placeholder="<?= !empty($config['whatsapp_app_secret']) ? '•••••••••••••••• (Saved — leave blank to keep)' : 'Optional for X-Hub-Signature-256 verification' ?>">
                        </div>
                    </div>

                    <div class="row g-3 mb-2">
                        <div class="col-md-12">
                            <div class="bg-light border rounded p-2 small">
                                <strong>Webhook Callback URL</strong> (paste into Meta App Dashboard → WhatsApp → Configuration → Webhook, subscribe to <code>messages</code>):
                                <code class="d-block mt-1 user-select-all"><?= esc(site_url('webhook/whatsapp')) ?></code>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-4">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save me-1"></i> Save WhatsApp Settings
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card shadow-sm border-0 mt-3">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold"><i class="fas fa-file-alt text-primary me-2"></i>Approved Message Templates</h6>
                <button type="button" class="btn btn-outline-primary btn-sm" id="btnLoadTemplates" <?= empty($config['whatsapp_waba_id']) ? 'disabled' : '' ?>>
                    <i class="fas fa-sync-alt me-1"></i> Load Templates
                </button>
            </div>
            <div class="card-body">
                <div id="templatesResult" class="text-muted small">
                    <?php if (empty($config['whatsapp_waba_id'])): ?>
                        Save your <strong>WABA ID</strong> and <strong>Access Token</strong> above to load templates directly from Meta.
                    <?php else: ?>
                        Click <strong>Load Templates</strong> to fetch your templates from Meta Graph API.
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold"><i class="fas fa-plug text-success me-2"></i>Connection Test</h6>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-3">Verify your Phone Number ID and Access Token directly against <code>graph.facebook.com</code>.</p>
                <button type="button" class="btn btn-outline-success w-100" id="btnTestMetaConn" <?= !$isConfigured ? 'disabled' : '' ?>>
                    <i class="fas fa-check-circle me-1"></i> Test Meta API Connection
                </button>
                <div id="testConnResult" class="mt-3 small"></div>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold"><i class="fas fa-chart-line text-primary me-2"></i>Daily Owner Summary</h6>
            </div>
            <div class="card-body">
                <pre class="bg-light border rounded p-2 small mb-2" style="white-space: pre-wrap; max-height: 200px; overflow-y: auto; font-size: 0.78rem;"><?= esc($ownerSummaryPreview ?? '') ?></pre>
                <button type="button" class="btn btn-primary btn-sm w-100" id="btnSendOwnerSummary" <?= (!$isConfigured || empty($config['whatsapp_owner_phone'])) ? 'disabled' : '' ?>>
                    <i class="fas fa-paper-plane me-1"></i> Send Morning Brief Now
                </button>
                <div id="ownerSummaryResult" class="mt-2 small"></div>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold"><i class="fab fa-whatsapp text-success me-2"></i>Send Test Message</h6>
            </div>
            <div class="card-body">
                <form id="sendTestWaForm">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold mb-1">Recipient Number</label>
                        <input type="text" class="form-control form-control-sm font-monospace" name="test_phone" id="waTestPhone" placeholder="e.g. 9876543210 or 919876543210" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold mb-1">Message Mode</label>
                        <select class="form-select form-select-sm" name="test_mode" id="waTestMode">
                            <option value="template" selected>Template (Recommended for 1st test)</option>
                            <option value="text">Free-form Text (24h window only)</option>
                        </select>
                    </div>
                    <div id="waTemplateFields">
                        <div class="mb-2">
                            <label class="form-label small fw-semibold mb-1">Template Name</label>
                            <input type="text" class="form-control form-control-sm font-monospace" name="test_template_name" value="hello_world" placeholder="hello_world">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold mb-1">Language Code</label>
                            <input type="text" class="form-control form-control-sm font-monospace" name="test_template_lang" value="<?= esc($config['whatsapp_default_template_lang'] ?? 'en_US') ?>">
                        </div>
                    </div>
                    <div id="waTextField" class="d-none mb-2">
                        <label class="form-label small fw-semibold mb-1">Text Message</label>
                        <textarea class="form-control form-control-sm" name="test_message" rows="2" placeholder="Test message from RHT ERP"></textarea>
                    </div>
                    <button type="submit" class="btn btn-success btn-sm w-100 mt-1" id="btnSendTestWa" <?= !$isConfigured ? 'disabled' : '' ?>>
                        <i class="fas fa-paper-plane me-1"></i> Send Test Message
                    </button>
                </form>
                <div id="sendTestResult" class="mt-2 small"></div>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold"><i class="fas fa-info-circle text-info me-2"></i>Quick Setup Guide</h6>
            </div>
            <div class="card-body small text-muted">
                <ol class="ps-3 mb-0">
                    <li class="mb-1">Go to <a href="https://developers.facebook.com/" target="_blank" rel="noopener noreferrer">Meta for Developers</a> (My Apps) and create/open a <strong>Business</strong> app.</li>
                    <li class="mb-1">Add the <strong>WhatsApp</strong> product and open <em>API Setup</em> (<a href="https://developers.facebook.com/docs/whatsapp/cloud-api/get-started/" target="_blank" rel="noopener noreferrer">setup guide</a>).</li>
                    <li class="mb-1">Copy your <strong>Phone Number ID</strong> and <strong>WhatsApp Business Account ID</strong>.</li>
                    <li class="mb-1">In <a href="https://business.facebook.com/settings/system-users" target="_blank" rel="noopener noreferrer">Meta Business Settings → System Users</a>, create a System User with <code>whatsapp_business_messaging</code> &amp; <code>whatsapp_business_management</code> and generate a permanent token.</li>
                    <li>Save here, click <strong>Test Meta API Connection</strong>, and send a <code>hello_world</code> test template.</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modeSelect = document.getElementById('waTestMode');
    const tplFields = document.getElementById('waTemplateFields');
    const txtField = document.getElementById('waTextField');
    if (modeSelect) {
        modeSelect.addEventListener('change', function () {
            const isText = this.value === 'text';
            tplFields.classList.toggle('d-none', isText);
            txtField.classList.toggle('d-none', !isText);
        });
    }

    const csrfName = '<?= csrf_token() ?>';
    const csrfHash = '<?= csrf_hash() ?>';

    const btnTest = document.getElementById('btnTestMetaConn');
    const testResult = document.getElementById('testConnResult');
    if (btnTest) {
        btnTest.addEventListener('click', function () {
            btnTest.disabled = true;
            btnTest.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Testing...';
            testResult.innerHTML = '';
            const fd = new FormData();
            fd.append(csrfName, csrfHash);

            fetch('<?= site_url('settings/integrations/whatsapp/test') ?>', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            })
            .then(r => r.json())
            .then(res => {
                const cls = res.success ? 'alert-success' : 'alert-danger';
                const icon = res.success ? 'fa-check-circle' : 'fa-times-circle';
                testResult.innerHTML = `<div class="alert ${cls} py-2 px-3 mb-0"><i class="fas ${icon} me-1"></i> ${escapeHtml(res.message || '')}</div>`;
            })
            .catch(() => {
                testResult.innerHTML = '<div class="alert alert-danger py-2 px-3 mb-0">Request failed. Please try again.</div>';
            })
            .finally(() => {
                btnTest.disabled = false;
                btnTest.innerHTML = '<i class="fas fa-check-circle me-1"></i> Test Meta API Connection';
            });
        });
    }

    const btnCopyCron = document.getElementById('btnCopyCronUrl');
    const cronInput = document.getElementById('waCronUrlInput');
    if (btnCopyCron && cronInput) {
        btnCopyCron.addEventListener('click', function () {
            cronInput.select();
            cronInput.setSelectionRange(0, 99999);
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(cronInput.value);
            } else {
                document.execCommand('copy');
            }
            const orig = btnCopyCron.innerHTML;
            btnCopyCron.innerHTML = '<i class="fas fa-check"></i> Copied';
            setTimeout(() => { btnCopyCron.innerHTML = orig; }, 1800);
        });
    }

    const btnOwner = document.getElementById('btnSendOwnerSummary');
    const ownerResult = document.getElementById('ownerSummaryResult');
    if (btnOwner && ownerResult) {
        btnOwner.addEventListener('click', function () {
            btnOwner.disabled = true;
            btnOwner.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Sending...';
            ownerResult.innerHTML = '';
            const fd = new FormData();
            fd.append(csrfName, csrfHash);

            fetch('<?= site_url('settings/integrations/whatsapp/send-owner-summary') ?>', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            })
            .then(r => r.json())
            .then(res => {
                const cls = res.success ? 'alert-success' : 'alert-danger';
                const icon = res.success ? 'fa-check-circle' : 'fa-times-circle';
                ownerResult.innerHTML = `<div class="alert ${cls} py-2 px-3 mb-0"><i class="fas ${icon} me-1"></i> ${escapeHtml(res.message || '')}</div>`;
            })
            .catch(() => {
                ownerResult.innerHTML = '<div class="alert alert-danger py-2 px-3 mb-0">Request failed. Please try again.</div>';
            })
            .finally(() => {
                btnOwner.disabled = false;
                btnOwner.innerHTML = '<i class="fas fa-paper-plane me-1"></i> Send Morning Brief Now';
            });
        });
    }

    const sendForm = document.getElementById('sendTestWaForm');
    const btnSend = document.getElementById('btnSendTestWa');
    const sendResult = document.getElementById('sendTestResult');
    if (sendForm && btnSend) {
        sendForm.addEventListener('submit', function (e) {
            e.preventDefault();
            btnSend.disabled = true;
            btnSend.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Sending...';
            sendResult.innerHTML = '';
            const fd = new FormData(sendForm);
            fd.append(csrfName, csrfHash);

            fetch('<?= site_url('settings/integrations/whatsapp/send-test') ?>', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            })
            .then(r => r.json())
            .then(res => {
                const cls = res.success ? 'alert-success' : 'alert-danger';
                const icon = res.success ? 'fa-check-circle' : 'fa-times-circle';
                let extra = '';
                if (res.success && res.message_id) {
                    extra = `<div class="mt-1 font-monospace text-muted" style="font-size:11px;">ID: ${escapeHtml(res.message_id)}</div>`;
                }
                sendResult.innerHTML = `<div class="alert ${cls} py-2 px-3 mb-0"><i class="fas ${icon} me-1"></i> ${escapeHtml(res.message || '')}${extra}</div>`;
            })
            .catch(() => {
                sendResult.innerHTML = '<div class="alert alert-danger py-2 px-3 mb-0">Request failed. Please try again.</div>';
            })
            .finally(() => {
                btnSend.disabled = false;
                btnSend.innerHTML = '<i class="fas fa-paper-plane me-1"></i> Send Test Message';
            });
        });
    }

    const btnTpl = document.getElementById('btnLoadTemplates');
    const tplResult = document.getElementById('templatesResult');
    if (btnTpl && tplResult) {
        btnTpl.addEventListener('click', function () {
            btnTpl.disabled = true;
            btnTpl.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Loading...';
            fetch('<?= site_url('settings/integrations/whatsapp/templates') ?>', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(res => {
                if (!res.success) {
                    tplResult.innerHTML = `<div class="alert alert-danger py-2 px-3 mb-0">${escapeHtml(res.message || 'Failed to load templates.')}</div>`;
                    return;
                }
                const list = res.templates || [];
                if (!list.length) {
                    tplResult.innerHTML = '<div class="text-muted">No message templates found for this WABA ID.</div>';
                    return;
                }
                const rows = list.map(t => {
                    const st = String(t.status || '').toUpperCase();
                    const badge = st === 'APPROVED' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary';
                    return `<tr>
                        <td class="font-monospace fw-semibold">${escapeHtml(t.name || '')}</td>
                        <td><span class="badge ${badge}">${escapeHtml(st)}</span></td>
                        <td>${escapeHtml(t.language || '')}</td>
                        <td>${escapeHtml(t.category || '')}</td>
                    </tr>`;
                }).join('');
                tplResult.innerHTML = `<div class="table-responsive"><table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Name</th><th>Status</th><th>Language</th><th>Category</th></tr></thead>
                    <tbody>${rows}</tbody>
                </table></div>`;
            })
            .catch(() => {
                tplResult.innerHTML = '<div class="alert alert-danger py-2 px-3 mb-0">Failed to load templates.</div>';
            })
            .finally(() => {
                btnTpl.disabled = false;
                btnTpl.innerHTML = '<i class="fas fa-sync-alt me-1"></i> Load Templates';
            });
        });
    }

    function escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, function (m) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m];
        });
    }
});
</script>
<?= $this->endSection() ?>
