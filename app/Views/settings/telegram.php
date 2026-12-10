<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?>Telegram Bot Settings<?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
    <div>
        <h1 class="h3 mb-0"><i class="fab fa-telegram-plane text-info me-2"></i>Telegram Bot Settings</h1>
        <small class="text-muted">Configure your Telegram Bot API token, test connectivity, and manage vendor Chat IDs</small>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row g-3">
    <div class="col-lg-5">
        <div class="card card-outline card-info shadow-sm mb-3">
            <div class="card-header">
                <h5 class="card-title mb-0 fw-bold"><i class="fas fa-robot me-2 text-info"></i>Bot API Configuration</h5>
            </div>
            <form action="<?= site_url('settings/telegram/save') ?>" method="post">
                <?= csrf_field() ?>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Enable Telegram Notifications</label>
                        <select class="form-select" name="telegram_enabled">
                            <option value="1" <?= ($telegram_enabled ?? '1') === '1' ? 'selected' : '' ?>>Enabled</option>
                            <option value="0" <?= ($telegram_enabled ?? '1') === '0' ? 'selected' : '' ?>>Disabled</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold">Telegram Bot Token (from @BotFather)</label>
                        <input type="password" class="form-control" name="telegram_bot_token"
                            placeholder="<?= !empty($has_bot_token) ? '•••••••• (Saved - leave blank to keep)' : 'e.g. 123456789:ABCdefGHIjklMNOpqrsTUVwxyz' ?>">
                        <div class="form-text">
                            Create or manage your bot in <code>@BotFather</code> on Telegram, copy the HTTP API token, and save it here.
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-end">
                    <button type="submit" class="btn btn-info text-white">
                        <i class="fas fa-save me-1"></i> Save Telegram Settings
                    </button>
                </div>
            </form>
        </div>

        <div class="card card-outline card-secondary shadow-sm">
            <div class="card-header">
                <h5 class="card-title mb-0 fw-bold"><i class="fas fa-paper-plane me-2 text-secondary"></i>Test Bot Connection</h5>
            </div>
            <form action="<?= site_url('settings/telegram/test') ?>" method="post">
                <?= csrf_field() ?>
                <div class="card-body">
                    <div class="mb-2">
                        <label class="form-label fw-semibold">Test Chat ID <span class="text-muted fw-normal">(Optional)</span></label>
                        <input type="text" class="form-control" name="test_chat_id" placeholder="Leave blank to verify token, or enter Chat ID for sample msg">
                        <div class="form-text">
                            Enter a Chat ID from the Subscribers list on the right to send a test message, or leave blank to check the Bot Token.
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-end">
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="fas fa-plug me-1"></i> Test Connection
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card card-outline card-primary shadow-sm">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h5 class="card-title mb-0 fw-bold"><i class="fas fa-users me-2 text-primary"></i>Bot Subscribers (Accepted Users)</h5>
                <button type="button" class="btn btn-sm btn-info text-white ms-auto" onclick="loadTelegramSubscribers(true)">
                    <i class="fas fa-sync-alt me-1"></i> Sync from Telegram
                </button>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-2">
                    Anyone who opens your bot in Telegram and taps <strong>Start</strong> is saved here permanently so you can link their Chat ID to a Vendor.
                </p>
                <div id="tgSyncStatus"></div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Name / Last Message</th>
                                <th>Username</th>
                                <th>Chat ID</th>
                                <th>Last Seen</th>
                                <th style="min-width: 230px;">Link to Vendor</th>
                            </tr>
                        </thead>
                        <tbody id="tgSubscribersBody">
                            <?php if (empty($subscribers)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        No subscribers synced yet. Click <strong>Sync from Telegram</strong> above.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($subscribers as $s): ?>
                                    <?php $fullName = trim(($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? '')) ?: 'Telegram User'; ?>
                                    <tr>
                                        <td>
                                            <strong><?= esc($fullName) ?></strong>
                                            <?php if (!empty($s['last_message'])): ?>
                                                <div class="small text-muted"><?= esc($s['last_message']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= !empty($s['username']) ? '@' . esc($s['username']) : '<span class="text-muted">-</span>' ?></td>
                                        <td>
                                            <code><?= esc($s['chat_id']) ?></code>
                                            <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-1 ms-1"
                                                onclick="navigator.clipboard?.writeText('<?= esc($s['chat_id'], 'js') ?>')" title="Copy Chat ID">
                                                <i class="fas fa-copy"></i>
                                            </button>
                                        </td>
                                        <td class="small"><?= !empty($s['last_seen_at']) ? esc($s['last_seen_at']) : '-' ?></td>
                                        <td>
                                            <div class="input-group input-group-sm">
                                                <select class="form-select form-select-sm tg-vendor-select" data-chat-id="<?= esc($s['chat_id']) ?>">
                                                    <option value="">-- Select Vendor --</option>
                                                    <?php foreach ($vendors as $v): ?>
                                                        <option value="<?= (int) $v['id'] ?>" <?= ((string) ($s['vendor_id'] ?? '') === (string) $v['id']) ? 'selected' : '' ?>>
                                                            <?= esc($v['name']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="button" class="btn btn-outline-primary" onclick="linkTelegramVendor(this, '<?= esc($s['chat_id'], 'js') ?>')">Link</button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
let tgCsrfToken = '<?= csrf_hash() ?>';
const tgCsrfName = '<?= csrf_token() ?>';

function escHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
}

function loadTelegramSubscribers(refresh = true) {
    const tbody = document.getElementById('tgSubscribersBody');
    const statusEl = document.getElementById('tgSyncStatus');
    if (tbody) tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-3"><div class="spinner-border spinner-border-sm me-2"></div>Syncing from Telegram...</td></tr>';
    if (statusEl) statusEl.innerHTML = '';

    fetch('<?= site_url('settings/telegram-subscribers') ?>?refresh=' + (refresh ? '1' : '0'))
        .then(r => r.json())
        .then(data => {
            if (data.csrf_hash) tgCsrfToken = data.csrf_hash;
            if (statusEl) {
                if (data.error) {
                    statusEl.innerHTML = '<div class="alert alert-warning py-2 small mb-2">' + escHtml(data.error) + '</div>';
                } else {
                    statusEl.innerHTML = '<div class="alert alert-success py-2 small mb-2">Synced ' + (data.synced || 0) + ' update(s). Showing ' + (data.subscribers?.length || 0) + ' saved subscriber(s).</div>';
                }
            }
            const subs = data.subscribers || [];
            const vendors = data.vendors || [];
            if (!subs.length) {
                tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">No users have started the bot yet. Ask vendors to open your bot and tap <strong>Start</strong>, then click Sync.</td></tr>';
                return;
            }
            tbody.innerHTML = subs.map(s => {
                const fullName = [s.first_name, s.last_name].filter(Boolean).join(' ') || 'Telegram User';
                const uname = s.username ? '@' + s.username : '<span class="text-muted">-</span>';
                const seen = s.last_seen_at ? escHtml(s.last_seen_at) : '-';
                const opts = '<option value="">-- Select Vendor --</option>' + vendors.map(v =>
                    `<option value="${v.id}" ${String(v.id) === String(s.vendor_id || '') ? 'selected' : ''}>${escHtml(v.name)}</option>`
                ).join('');
                return `<tr>
                    <td><strong>${escHtml(fullName)}</strong><div class="small text-muted">${escHtml(s.last_message || '')}</div></td>
                    <td>${uname}</td>
                    <td><code>${escHtml(s.chat_id)}</code> <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-1 ms-1" onclick="navigator.clipboard?.writeText('${escHtml(s.chat_id)}')" title="Copy Chat ID"><i class="fas fa-copy"></i></button></td>
                    <td class="small">${seen}</td>
                    <td>
                        <div class="input-group input-group-sm">
                            <select class="form-select form-select-sm tg-vendor-select" data-chat-id="${escHtml(s.chat_id)}">${opts}</select>
                            <button type="button" class="btn btn-outline-primary" onclick="linkTelegramVendor(this, '${escHtml(s.chat_id)}')">Link</button>
                        </div>
                    </td>
                </tr>`;
            }).join('');
        })
        .catch(() => {
            if (tbody) tbody.innerHTML = '<tr><td colspan="5" class="text-center text-danger py-3">Failed to load subscribers.</td></tr>';
        });
}

function linkTelegramVendor(btn, chatId) {
    const select = btn.closest('.input-group')?.querySelector('.tg-vendor-select');
    const vendorId = select ? select.value : '';
    if (!vendorId) {
        alert('Please select a vendor first.');
        return;
    }
    btn.disabled = true;
    const fd = new FormData();
    fd.append(tgCsrfName, tgCsrfToken);
    fd.append('chat_id', chatId);
    fd.append('vendor_id', vendorId);

    fetch('<?= site_url('settings/telegram-link-vendor') ?>', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.csrf_hash) tgCsrfToken = data.csrf_hash;
            btn.disabled = false;
            if (data.ok) {
                btn.className = 'btn btn-success';
                btn.textContent = 'Linked';
                setTimeout(() => { btn.className = 'btn btn-outline-primary'; btn.textContent = 'Link'; }, 2000);
            } else {
                alert(data.error || 'Failed to link vendor.');
            }
        })
        .catch(() => { btn.disabled = false; alert('Failed to link vendor.'); });
}
</script>
<?= $this->endSection() ?>
