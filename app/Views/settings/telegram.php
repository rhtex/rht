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
                                <th style="min-width: 280px;">Map to Vendor / Customer / Employee</th>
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
                                    <?php
                                    $fullName = trim(($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? '')) ?: 'Telegram User';
                                    $defaultType = !empty($s['employee_id']) && empty($s['vendor_id']) && empty($s['customer_id'])
                                        ? 'employee'
                                        : (!empty($s['customer_id']) && empty($s['vendor_id']) ? 'customer' : 'vendor');
                                    $list = $defaultType === 'employee'
                                        ? ($employees ?? [])
                                        : ($defaultType === 'customer' ? ($customers ?? []) : ($vendors ?? []));
                                    $selectedId = $defaultType === 'employee'
                                        ? ($s['employee_id'] ?? '')
                                        : ($defaultType === 'customer' ? ($s['customer_id'] ?? '') : ($s['vendor_id'] ?? ''));
                                    ?>
                                    <tr>
                                        <td>
                                            <strong><?= esc($fullName) ?></strong>
                                            <div class="d-flex flex-wrap gap-1 mt-1">
                                                <?php foreach ($s['mapped_vendors'] ?? [] as $mv): ?>
                                                    <span class="badge bg-primary-subtle text-primary border">
                                                        Vendor: <?= esc($mv['name']) ?>
                                                        <button type="button" class="btn-close ms-1" style="font-size: 0.55em; vertical-align: middle;" title="Unlink" onclick="unlinkTelegramEntity('vendor', <?= (int) $mv['id'] ?>)"></button>
                                                    </span>
                                                <?php endforeach; ?>
                                                <?php foreach ($s['mapped_customers'] ?? [] as $mc): ?>
                                                    <span class="badge bg-success-subtle text-success border">
                                                        Customer: <?= esc($mc['name']) ?>
                                                        <button type="button" class="btn-close ms-1" style="font-size: 0.55em; vertical-align: middle;" title="Unlink" onclick="unlinkTelegramEntity('customer', <?= (int) $mc['id'] ?>)"></button>
                                                    </span>
                                                <?php endforeach; ?>
                                                <?php foreach ($s['mapped_employees'] ?? [] as $me): ?>
                                                    <span class="badge bg-info-subtle text-info border">
                                                        Employee: <?= esc($me['name']) ?>
                                                        <button type="button" class="btn-close ms-1" style="font-size: 0.55em; vertical-align: middle;" title="Unlink" onclick="unlinkTelegramEntity('employee', <?= (int) $me['id'] ?>)"></button>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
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
                                                <select class="form-select form-select-sm tg-type-select" style="max-width: 112px;" onchange="onTgTypeChange(this)">
                                                    <option value="vendor" <?= $defaultType === 'vendor' ? 'selected' : '' ?>>Vendor</option>
                                                    <option value="customer" <?= $defaultType === 'customer' ? 'selected' : '' ?>>Customer</option>
                                                    <option value="employee" <?= $defaultType === 'employee' ? 'selected' : '' ?>>Employee</option>
                                                </select>
                                                <select class="form-select form-select-sm tg-entity-select" data-chat-id="<?= esc($s['chat_id']) ?>"
                                                    data-vendor-id="<?= esc($s['vendor_id'] ?? '') ?>" data-customer-id="<?= esc($s['customer_id'] ?? '') ?>" data-employee-id="<?= esc($s['employee_id'] ?? '') ?>">
                                                    <option value="">-- Select --</option>
                                                    <?php foreach ($list as $item): ?>
                                                        <option value="<?= (int) $item['id'] ?>" <?= ((string) $selectedId === (string) $item['id']) ? 'selected' : '' ?>>
                                                            <?= esc($item['name']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="button" class="btn btn-outline-primary" onclick="linkTelegramEntity(this, '<?= esc($s['chat_id'], 'js') ?>')">Map</button>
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
let tgVendorsList = <?= json_encode(array_map(fn($v) => ['id' => (int) $v['id'], 'name' => $v['name']], $vendors ?? [])) ?>;
let tgCustomersList = <?= json_encode(array_map(fn($c) => ['id' => (int) $c['id'], 'name' => $c['name']], $customers ?? [])) ?>;
let tgEmployeesList = <?= json_encode(array_map(fn($e) => ['id' => (int) $e['id'], 'name' => $e['name']], $employees ?? [])) ?>;

function escHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
}

function buildEntityOptions(type, selectedId) {
    const list = type === 'employee' ? tgEmployeesList : (type === 'customer' ? tgCustomersList : tgVendorsList);
    return '<option value="">-- Select --</option>' + list.map(item =>
        `<option value="${item.id}" ${String(item.id) === String(selectedId || '') ? 'selected' : ''}>${escHtml(item.name)}</option>`
    ).join('');
}

function onTgTypeChange(typeSel) {
    const group = typeSel.closest('.input-group');
    const entitySel = group?.querySelector('.tg-entity-select');
    if (!entitySel) return;
    const type = typeSel.value;
    const preId = type === 'employee' ? entitySel.dataset.employeeId : (type === 'customer' ? entitySel.dataset.customerId : entitySel.dataset.vendorId);
    entitySel.innerHTML = buildEntityOptions(type, preId);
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
            if (Array.isArray(data.vendors)) tgVendorsList = data.vendors;
            if (Array.isArray(data.customers)) tgCustomersList = data.customers;
            if (Array.isArray(data.employees)) tgEmployeesList = data.employees;
            if (statusEl) {
                if (data.error) {
                    statusEl.innerHTML = '<div class="alert alert-warning py-2 small mb-2">' + escHtml(data.error) + '</div>';
                } else {
                    statusEl.innerHTML = '<div class="alert alert-success py-2 small mb-2">Synced ' + (data.synced || 0) + ' update(s). Showing ' + (data.subscribers?.length || 0) + ' saved subscriber(s).</div>';
                }
            }
            const subs = data.subscribers || [];
            if (!subs.length) {
                tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">No users have started the bot yet. Ask customers/vendors to open your bot and tap <strong>Start</strong>, then click Sync.</td></tr>';
                return;
            }
            tbody.innerHTML = subs.map(s => {
                const fullName = [s.first_name, s.last_name].filter(Boolean).join(' ') || 'Telegram User';
                const uname = s.username ? '@' + s.username : '<span class="text-muted">-</span>';
                const seen = s.last_seen_at ? escHtml(s.last_seen_at) : '-';
                const defaultType = (s.employee_id && !s.vendor_id && !s.customer_id) ? 'employee' : ((s.customer_id && !s.vendor_id) ? 'customer' : 'vendor');
                const selId = defaultType === 'employee' ? (s.employee_id || '') : (defaultType === 'customer' ? (s.customer_id || '') : (s.vendor_id || ''));
                const badges = [
                    ...(s.mapped_vendors || []).map(v => `<span class="badge bg-primary-subtle text-primary border">Vendor: ${escHtml(v.name)} <button type="button" class="btn-close ms-1" style="font-size: 0.55em; vertical-align: middle;" title="Unlink" onclick="unlinkTelegramEntity('vendor', ${v.id})"></button></span>`),
                    ...(s.mapped_customers || []).map(c => `<span class="badge bg-success-subtle text-success border">Customer: ${escHtml(c.name)} <button type="button" class="btn-close ms-1" style="font-size: 0.55em; vertical-align: middle;" title="Unlink" onclick="unlinkTelegramEntity('customer', ${c.id})"></button></span>`),
                    ...(s.mapped_employees || []).map(e => `<span class="badge bg-info-subtle text-info border">Employee: ${escHtml(e.name)} <button type="button" class="btn-close ms-1" style="font-size: 0.55em; vertical-align: middle;" title="Unlink" onclick="unlinkTelegramEntity('employee', ${e.id})"></button></span>`)
                ].join(' ');
                return `<tr>
                    <td><strong>${escHtml(fullName)}</strong><div class="d-flex flex-wrap gap-1 mt-1">${badges}</div><div class="small text-muted">${escHtml(s.last_message || '')}</div></td>
                    <td>${uname}</td>
                    <td><code>${escHtml(s.chat_id)}</code> <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-1 ms-1" onclick="navigator.clipboard?.writeText('${escHtml(s.chat_id)}')" title="Copy Chat ID"><i class="fas fa-copy"></i></button></td>
                    <td class="small">${seen}</td>
                    <td>
                        <div class="input-group input-group-sm">
                            <select class="form-select form-select-sm tg-type-select" style="max-width: 112px;" onchange="onTgTypeChange(this)">
                                <option value="vendor" ${defaultType === 'vendor' ? 'selected' : ''}>Vendor</option>
                                <option value="customer" ${defaultType === 'customer' ? 'selected' : ''}>Customer</option>
                                <option value="employee" ${defaultType === 'employee' ? 'selected' : ''}>Employee</option>
                            </select>
                            <select class="form-select form-select-sm tg-entity-select" data-chat-id="${escHtml(s.chat_id)}" data-vendor-id="${escHtml(s.vendor_id || '')}" data-customer-id="${escHtml(s.customer_id || '')}" data-employee-id="${escHtml(s.employee_id || '')}">
                                ${buildEntityOptions(defaultType, selId)}
                            </select>
                            <button type="button" class="btn btn-outline-primary" onclick="linkTelegramEntity(this, '${escHtml(s.chat_id)}')">Map</button>
                        </div>
                    </td>
                </tr>`;
            }).join('');
        })
        .catch(() => {
            if (tbody) tbody.innerHTML = '<tr><td colspan="5" class="text-center text-danger py-3">Failed to load subscribers.</td></tr>';
        });
}

function linkTelegramEntity(btn, chatId) {
    const group = btn.closest('.input-group');
    const typeSel = group?.querySelector('.tg-type-select');
    const entitySel = group?.querySelector('.tg-entity-select');
    const entityType = typeSel ? typeSel.value : 'vendor';
    const entityId = entitySel ? entitySel.value : '';
    if (!entityId) {
        alert('Please select a ' + entityType + ' first.');
        return;
    }
    btn.disabled = true;
    const fd = new FormData();
    fd.append(tgCsrfName, tgCsrfToken);
    fd.append('chat_id', chatId);
    fd.append('entity_type', entityType);
    fd.append('entity_id', entityId);

    fetch('<?= site_url('settings/telegram-link-vendor') ?>', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.csrf_hash) tgCsrfToken = data.csrf_hash;
            btn.disabled = false;
            if (data.ok) {
                if (entitySel) {
                    if (entityType === 'employee') entitySel.dataset.employeeId = entityId;
                    else if (entityType === 'customer') entitySel.dataset.customerId = entityId;
                    else entitySel.dataset.vendorId = entityId;
                }
                btn.className = 'btn btn-success';
                btn.textContent = 'Mapped';
                setTimeout(() => { loadTelegramSubscribers(false); }, 800);
            } else {
                alert(data.error || 'Failed to map record.');
            }
        })
        .catch(() => { btn.disabled = false; alert('Failed to map record.'); });
}

function unlinkTelegramEntity(entityType, entityId) {
    const fd = new FormData();
    fd.append(tgCsrfName, tgCsrfToken);
    fd.append('entity_type', entityType);
    fd.append('entity_id', entityId);

    fetch('<?= site_url('settings/telegram-unlink-entity') ?>', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.csrf_hash) tgCsrfToken = data.csrf_hash;
            if (data.ok) {
                loadTelegramSubscribers(false);
            } else {
                alert(data.error || 'Failed to unlink record.');
            }
        })
        .catch(() => { alert('Failed to unlink record.'); });
}
</script>
<?= $this->endSection() ?>
