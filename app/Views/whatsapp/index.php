<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?>WhatsApp Inbox<?= $this->endSection() ?>

<?= $this->section('content') ?>
<style>
    .wa-shell {
        display: flex;
        height: calc(100vh - 150px);
        min-height: 500px;
        border: 1px solid #d1d7db;
        border-radius: 10px;
        overflow: hidden;
        background: #fff;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.06);
    }
    .wa-sidebar {
        width: 340px;
        max-width: 100%;
        border-right: 1px solid #e9edef;
        display: flex;
        flex-direction: column;
        background: #fff;
        flex-shrink: 0;
    }
    .wa-sidebar-header {
        background: #f0f2f5;
        padding: 10px 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 1px solid #e9edef;
    }
    .wa-search-box {
        padding: 8px 10px;
        border-bottom: 1px solid #f0f2f5;
        background: #fff;
    }
    .wa-conv-list {
        flex: 1;
        overflow-y: auto;
    }
    .wa-conv-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 11px 14px;
        border-bottom: 1px solid #f0f2f5;
        cursor: pointer;
        text-decoration: none;
        color: inherit;
        transition: background 0.12s;
    }
    .wa-conv-item:hover { background: #f5f6f6; }
    .wa-conv-item.active { background: #f0f2f5; }
    .wa-avatar {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        background: #25d366;
        color: #fff;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 1rem;
    }
    .wa-conv-meta { min-width: 0; flex: 1; }
    .wa-conv-name { font-weight: 600; font-size: 0.92rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .wa-conv-preview { font-size: 0.8rem; color: #667781; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .wa-conv-right { text-align: right; flex-shrink: 0; }
    .wa-conv-time { font-size: 0.72rem; color: #667781; }
    .wa-unread-badge {
        display: inline-block;
        min-width: 20px;
        height: 20px;
        line-height: 20px;
        padding: 0 6px;
        border-radius: 999px;
        background: #25d366;
        color: #fff;
        font-size: 0.7rem;
        font-weight: 700;
        margin-top: 3px;
    }
    .wa-chat {
        flex: 1;
        display: flex;
        flex-direction: column;
        background-color: #efeae2;
        background-image: radial-gradient(rgba(11, 20, 26, 0.04) 1px, transparent 0);
        background-size: 18px 18px;
        min-width: 0;
    }
    .wa-chat-header {
        background: #f0f2f5;
        padding: 10px 16px;
        display: flex;
        align-items: center;
        gap: 10px;
        border-bottom: 1px solid #d1d7db;
    }
    .wa-messages {
        flex: 1;
        overflow-y: auto;
        padding: 16px 20px;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .wa-bubble {
        max-width: 72%;
        padding: 7px 10px 5px;
        border-radius: 8px;
        font-size: 0.9rem;
        line-height: 1.38;
        box-shadow: 0 1px 1px rgba(0, 0, 0, 0.08);
        position: relative;
        word-wrap: break-word;
        white-space: pre-wrap;
    }
    .wa-bubble.inbound {
        align-self: flex-start;
        background: #fff;
        border-top-left-radius: 2px;
    }
    .wa-bubble.outbound {
        align-self: flex-end;
        background: #d9fdd3;
        border-top-right-radius: 2px;
    }
    .wa-bubble-meta {
        font-size: 0.68rem;
        color: #667781;
        text-align: right;
        margin-top: 3px;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 4px;
    }
    .wa-tick-read { color: #53bdeb; }
    .wa-tick-failed { color: #dc3545; }
    .wa-composer {
        background: #f0f2f5;
        padding: 10px 14px;
        border-top: 1px solid #d1d7db;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .wa-composer textarea {
        resize: none;
        border-radius: 20px;
        padding: 8px 14px;
        max-height: 110px;
        font-size: 0.9rem;
    }
    .wa-empty {
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        color: #667781;
        text-align: center;
        padding: 24px;
    }
    @media (max-width: 767.98px) {
        .wa-shell { height: calc(100vh - 130px); }
        .wa-sidebar { width: 100%; }
        .wa-shell.chat-open .wa-sidebar { display: none; }
        .wa-shell:not(.chat-open) .wa-chat { display: none; }
        .wa-bubble { max-width: 88%; }
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
    <div>
        <h4 class="mb-0"><i class="fab fa-whatsapp text-success me-2"></i>WhatsApp Inbox</h4>
        <div class="text-muted small">All messages sent &amp; received via Meta WhatsApp Cloud API</div>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#newWaChatModal">
            <i class="fas fa-plus me-1"></i> New Chat
        </button>
        <?php if (can('setting.view')): ?>
            <a href="<?= site_url('settings/integrations/whatsapp') ?>" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-cog me-1"></i> API Settings
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if (!$isConfigured): ?>
    <div class="alert alert-warning py-2 small mb-2">
        <i class="fas fa-exclamation-triangle me-1"></i> Meta WhatsApp Cloud API credentials are not configured yet.
        <?php if (can('setting.view')): ?>
            <a href="<?= site_url('settings/integrations/whatsapp') ?>" class="fw-semibold">Configure now</a>.
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="wa-shell <?= $selectedPhone !== '' ? 'chat-open' : '' ?>" id="waShell">
    <!-- Left Sidebar: Conversations -->
    <div class="wa-sidebar">
        <div class="wa-sidebar-header">
            <span class="fw-bold small text-dark"><i class="fas fa-comments text-success me-1"></i> Chats</span>
            <button type="button" class="btn btn-link btn-sm text-secondary p-0" id="waRefreshList" title="Refresh">
                <i class="fas fa-sync-alt"></i>
            </button>
        </div>
        <div class="wa-search-box">
            <input type="text" class="form-control form-control-sm" id="waSearchInput" value="<?= esc($search) ?>" placeholder="Search name, phone, or message...">
        </div>
        <div class="wa-conv-list" id="waConvList">
            <?php if (empty($conversations)): ?>
                <div class="text-center text-muted small py-5 px-3">
                    <i class="fab fa-whatsapp fa-2x mb-2 text-success opacity-50"></i><br>
                    No messages yet.<br>Start a chat or configure your Meta webhook to receive incoming messages.
                </div>
            <?php else: ?>
                <?php foreach ($conversations as $conv): ?>
                    <?php
                    $isActive = ($selectedPhone === $conv['contact_phone']);
                    $initial = strtoupper(mb_substr(trim((string) $conv['contact_name']), 0, 1)) ?: '#';
                    $timeLbl = !empty($conv['last_timestamp']) ? date('d/m H:i', strtotime($conv['last_timestamp'])) : '';
                    ?>
                    <a href="<?= site_url('whatsapp?phone=' . urlencode($conv['contact_phone'])) ?>"
                       class="wa-conv-item <?= $isActive ? 'active' : '' ?>"
                       data-phone="<?= esc($conv['contact_phone']) ?>">
                        <div class="wa-avatar"><?= esc($initial) ?></div>
                        <div class="wa-conv-meta">
                            <div class="wa-conv-name"><?= esc($conv['contact_name']) ?></div>
                            <div class="wa-conv-preview">
                                <?php if ($conv['last_direction'] === 'outbound'): ?>
                                    <span class="text-muted">You: </span>
                                <?php endif; ?>
                                <?= esc(mb_substr($conv['last_body'], 0, 50)) ?>
                            </div>
                        </div>
                        <div class="wa-conv-right">
                            <div class="wa-conv-time"><?= esc($timeLbl) ?></div>
                            <?php if ((int) $conv['unread_count'] > 0): ?>
                                <span class="wa-unread-badge"><?= (int) $conv['unread_count'] ?></span>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right Panel: Active Chat -->
    <div class="wa-chat">
        <?php if ($selectedPhone !== '' && $activeContact): ?>
            <div class="wa-chat-header">
                <a href="<?= site_url('whatsapp') ?>" class="btn btn-sm btn-link text-dark d-md-none p-0 me-1" title="Back to chats">
                    <i class="fas fa-arrow-left"></i>
                </a>
                <div class="wa-avatar" style="width:38px;height:38px;font-size:0.9rem;">
                    <?= esc(strtoupper(mb_substr(trim((string) $activeContact['name']), 0, 1)) ?: '#') ?>
                </div>
                <div class="flex-grow-1 min-w-0">
                    <div class="fw-bold text-dark text-truncate" id="waActiveName"><?= esc($activeContact['name']) ?></div>
                    <div class="small text-muted font-monospace" id="waActivePhone">+<?= esc($activeContact['phone']) ?></div>
                </div>
            </div>

            <div class="wa-messages" id="waMessages"></div>

            <form class="wa-composer" id="waSendForm">
                <input type="hidden" name="phone" id="waTargetPhone" value="<?= esc($selectedPhone) ?>">
                <textarea class="form-control" name="message" id="waMessageInput" rows="1" placeholder="Type a message..." required></textarea>
                <button type="submit" class="btn btn-success rounded-circle d-flex align-items-center justify-content-center" style="width:42px;height:42px;flex-shrink:0;" id="waSendBtn" title="Send">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </form>
        <?php else: ?>
            <div class="wa-empty">
                <i class="fab fa-whatsapp fa-4x text-success opacity-50 mb-3"></i>
                <h5 class="fw-semibold text-dark">RHT WhatsApp Inbox</h5>
                <p class="small mb-3" style="max-width:360px;">Select a conversation on the left to view sent and received messages, or click <strong>New Chat</strong> to message a customer or vendor directly.</p>
                <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#newWaChatModal">
                    <i class="fas fa-plus me-1"></i> Start New Chat
                </button>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- New Chat Modal -->
<div class="modal fade" id="newWaChatModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white py-2">
                <h6 class="modal-title fw-bold"><i class="fab fa-whatsapp me-2"></i>Start New WhatsApp Chat</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pick Customer / Vendor (Optional)</label>
                    <select class="form-select form-select-sm" id="waQuickContactSelect">
                        <option value="">-- Select Contact --</option>
                        <?php foreach ($quickContacts as $qc): ?>
                            <option value="<?= esc($qc['phone']) ?>">[<?= esc($qc['type']) ?>] <?= esc($qc['name']) ?> (<?= esc($qc['phone']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">WhatsApp Number</label>
                    <input type="text" class="form-control font-monospace" id="waNewChatPhone" placeholder="e.g. 9876543210 or 919876543210">
                    <div class="form-text">10-digit numbers automatically use your default country code.</div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success btn-sm" id="waOpenNewChatBtn"><i class="fas fa-comments me-1"></i> Open Chat</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const initialMessages = <?= json_encode($messages ?? []) ?>;
    const selectedPhone = <?= json_encode($selectedPhone ?? '') ?>;
    const csrfName = '<?= csrf_token() ?>';
    const csrfHash = '<?= csrf_hash() ?>';

    const messagesEl = document.getElementById('waMessages');
    const convListEl = document.getElementById('waConvList');
    const searchInput = document.getElementById('waSearchInput');

    function escapeHtml(str) {
        return String(str == null ? '' : str).replace(/[&<>"']/g, function (m) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m];
        });
    }

    function formatTime(dt) {
        if (!dt) return '';
        const d = new Date(dt.replace(' ', 'T'));
        if (isNaN(d.getTime())) return dt;
        const dd = String(d.getDate()).padStart(2, '0');
        const mm = String(d.getMonth() + 1).padStart(2, '0');
        const hh = String(d.getHours()).padStart(2, '0');
        const mi = String(d.getMinutes()).padStart(2, '0');
        return `${dd}/${mm} ${hh}:${mi}`;
    }

    function statusTick(msg) {
        if (msg.direction !== 'outbound') return '';
        const st = String(msg.status || '').toLowerCase();
        if (st === 'read') return '<i class="fas fa-check-double wa-tick-read" title="Read"></i>';
        if (st === 'delivered') return '<i class="fas fa-check-double" title="Delivered"></i>';
        if (st === 'failed') return `<i class="fas fa-exclamation-circle wa-tick-failed" title="${escapeHtml(msg.error_message || 'Failed')}"></i>`;
        return '<i class="fas fa-check" title="Sent"></i>';
    }

    function renderMessages(list, scrollToBottom) {
        if (!messagesEl) return;
        const nearBottom = (messagesEl.scrollHeight - messagesEl.scrollTop - messagesEl.clientHeight) < 120;
        if (!list || !list.length) {
            messagesEl.innerHTML = '<div class="text-center text-muted small my-auto py-4">No messages in this conversation yet. Send a message below to start!</div>';
            return;
        }
        messagesEl.innerHTML = list.map(m => {
            const dir = m.direction === 'inbound' ? 'inbound' : 'outbound';
            const typeBadge = (m.message_type && m.message_type !== 'text')
                ? `<div class="small fw-semibold text-uppercase text-success mb-1" style="font-size:0.65rem;">${escapeHtml(m.message_type)}</div>`
                : '';
            const errNote = (m.status === 'failed' && m.error_message)
                ? `<div class="small text-danger mt-1" style="font-size:0.72rem;"><i class="fas fa-exclamation-triangle me-1"></i>${escapeHtml(m.error_message)}</div>`
                : '';
            return `<div class="wa-bubble ${dir}">
                ${typeBadge}
                <div>${escapeHtml(m.body || '')}</div>
                ${errNote}
                <div class="wa-bubble-meta">
                    <span>${escapeHtml(formatTime(m.message_timestamp || m.created_at))}</span>
                    ${statusTick(m)}
                </div>
            </div>`;
        }).join('');
        if (scrollToBottom || nearBottom) {
            messagesEl.scrollTop = messagesEl.scrollHeight;
        }
    }

    function renderConversations(list) {
        if (!convListEl) return;
        if (!list || !list.length) {
            convListEl.innerHTML = '<div class="text-center text-muted small py-5 px-3"><i class="fab fa-whatsapp fa-2x mb-2 text-success opacity-50"></i><br>No conversations found.</div>';
            return;
        }
        convListEl.innerHTML = list.map(c => {
            const isActive = (selectedPhone === c.contact_phone) ? 'active' : '';
            const initial = (String(c.contact_name || '#').trim().charAt(0) || '#').toUpperCase();
            const prefix = c.last_direction === 'outbound' ? '<span class="text-muted">You: </span>' : '';
            const preview = String(c.last_body || '').substring(0, 50);
            const badge = Number(c.unread_count || 0) > 0 ? `<span class="wa-unread-badge">${Number(c.unread_count)}</span>` : '';
            return `<a href="<?= site_url('whatsapp') ?>?phone=${encodeURIComponent(c.contact_phone)}" class="wa-conv-item ${isActive}">
                <div class="wa-avatar">${escapeHtml(initial)}</div>
                <div class="wa-conv-meta">
                    <div class="wa-conv-name">${escapeHtml(c.contact_name || c.contact_phone)}</div>
                    <div class="wa-conv-preview">${prefix}${escapeHtml(preview)}</div>
                </div>
                <div class="wa-conv-right">
                    <div class="wa-conv-time">${escapeHtml(formatTime(c.last_timestamp))}</div>
                    ${badge}
                </div>
            </a>`;
        }).join('');
    }

    function pollConversations() {
        const q = searchInput ? encodeURIComponent(searchInput.value.trim()) : '';
        fetch(`<?= site_url('whatsapp/conversations') ?>?q=${q}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(res => {
            if (res && res.success) {
                renderConversations(res.conversations || []);
            }
        })
        .catch(() => {});
    }

    function pollMessages() {
        if (!selectedPhone || !messagesEl) return;
        fetch(`<?= site_url('whatsapp/messages') ?>/${encodeURIComponent(selectedPhone)}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(res => {
            if (res && res.success) {
                renderMessages(res.messages || [], false);
            }
        })
        .catch(() => {});
    }

    if (messagesEl) {
        renderMessages(initialMessages, true);
    }

    const btnRefresh = document.getElementById('waRefreshList');
    if (btnRefresh) {
        btnRefresh.addEventListener('click', function () {
            pollConversations();
            pollMessages();
        });
    }

    if (searchInput) {
        let timer = null;
        searchInput.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(pollConversations, 300);
        });
    }

    // Composer send
    const sendForm = document.getElementById('waSendForm');
    const msgInput = document.getElementById('waMessageInput');
    const sendBtn = document.getElementById('waSendBtn');
    if (sendForm && msgInput && sendBtn) {
        msgInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendForm.dispatchEvent(new Event('submit'));
            }
        });
        sendForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const text = msgInput.value.trim();
            const phone = document.getElementById('waTargetPhone').value;
            if (!text || !phone) return;
            sendBtn.disabled = true;
            sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            const fd = new FormData();
            fd.append('phone', phone);
            fd.append('message', text);
            fd.append(csrfName, csrfHash);

            fetch('<?= site_url('whatsapp/send') ?>', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            })
            .then(r => r.json())
            .then(res => {
                if (res && res.success) {
                    msgInput.value = '';
                    renderMessages(res.messages || [], true);
                    pollConversations();
                } else {
                    alert((res && res.message) ? res.message : 'Failed to send message.');
                    pollMessages();
                }
            })
            .catch(() => alert('Network error sending WhatsApp message.'))
            .finally(() => {
                sendBtn.disabled = false;
                sendBtn.innerHTML = '<i class="fas fa-paper-plane"></i>';
                msgInput.focus();
            });
        });
    }

    // New chat modal
    const qcSelect = document.getElementById('waQuickContactSelect');
    const newPhoneInput = document.getElementById('waNewChatPhone');
    const openNewBtn = document.getElementById('waOpenNewChatBtn');
    if (qcSelect && newPhoneInput) {
        qcSelect.addEventListener('change', function () {
            if (this.value) newPhoneInput.value = this.value;
        });
    }
    if (openNewBtn && newPhoneInput) {
        openNewBtn.addEventListener('click', function () {
            const p = newPhoneInput.value.replace(/\D+/g, '');
            if (!p || p.length < 10) {
                alert('Please enter a valid WhatsApp phone number.');
                return;
            }
            const formatted = p.length === 10 ? ('91' + p) : p;
            window.location.href = `<?= site_url('whatsapp') ?>?phone=${encodeURIComponent(formatted)}`;
        });
    }

    // Auto-poll every 10s (shared-hosting friendly)
    setInterval(function () {
        if (document.hidden) return;
        pollConversations();
        pollMessages();
    }, 10000);
});
</script>
<?= $this->endSection() ?>
