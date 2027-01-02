<!-- Carrier Tracking Sync Error Log Modal -->
<div class="modal fade" id="mssSyncErrorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white py-2">
                <h5 class="modal-title fs-6 fw-bold">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <span id="mssErrModalTitle">Carrier Status Fetch Failed</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger py-2 px-3 mb-3 small fw-semibold" id="mssErrModalMessage"></div>
                <div class="d-flex flex-wrap gap-2 mb-3 small" id="mssErrModalMeta"></div>
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label class="form-label small fw-bold text-uppercase text-muted mb-0">
                        <i class="fas fa-terminal me-1"></i> Detailed Fetch Log
                    </label>
                    <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" id="mssErrCopyLogBtn">
                        <i class="far fa-copy me-1"></i> Copy Log
                    </button>
                </div>
                <pre id="mssErrModalLog" class="bg-dark text-light p-3 rounded small mb-0" style="max-height: 280px; overflow: auto; white-space: pre-wrap; word-break: break-word;"></pre>
            </div>
            <div class="modal-footer py-2">
                <a href="#" target="_blank" rel="noopener noreferrer" id="mssErrOpenCarrierBtn" class="btn btn-sm btn-outline-primary d-none">
                    <i class="fas fa-external-link-alt me-1"></i> Open Carrier Site
                </a>
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<script>
window.showMssSyncErrorModal = function(res, fallbackMsg) {
    res = res || {};
    var titleEl = document.getElementById('mssErrModalTitle');
    var msgEl   = document.getElementById('mssErrModalMessage');
    var metaEl  = document.getElementById('mssErrModalMeta');
    var logEl   = document.getElementById('mssErrModalLog');
    var openBtn = document.getElementById('mssErrOpenCarrierBtn');
    var copyBtn = document.getElementById('mssErrCopyLogBtn');

    var invLabel = res.invoice_number ? (' (' + res.invoice_number + ')') : '';
    if (titleEl) titleEl.textContent = 'Carrier Status Fetch Failed' + invLabel;
    if (msgEl) msgEl.textContent = res.message || fallbackMsg || 'Unable to fetch tracking details from carrier website.';

    var chips = [];
    if (res.transport_name) chips.push('<span class="badge bg-light text-dark border">Transport: ' + res.transport_name + '</span>');
    if (res.lr_number) chips.push('<span class="badge bg-light text-dark border">LR #: ' + res.lr_number + '</span>');
    if (res.booking_mobile) chips.push('<span class="badge bg-light text-dark border">Booking Mob: ' + res.booking_mobile + '</span>');
    if (res.receiver_mobile) chips.push('<span class="badge bg-light text-dark border">Receiver Mob: ' + res.receiver_mobile + '</span>');
    if (metaEl) metaEl.innerHTML = chips.join('');

    var lines = Array.isArray(res.debug_log) && res.debug_log.length
        ? res.debug_log
        : ['[' + new Date().toLocaleTimeString() + '] ' + (res.message || fallbackMsg || 'Unknown error')];
    if (logEl) logEl.textContent = lines.join('\n');

    if (openBtn) {
        if (res.tracking_url) {
            openBtn.href = res.tracking_url;
            openBtn.classList.remove('d-none');
        } else {
            openBtn.classList.add('d-none');
        }
    }

    if (copyBtn && !copyBtn._bound) {
        copyBtn._bound = true;
        copyBtn.addEventListener('click', function() {
            var txt = (logEl ? logEl.textContent : '') || '';
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(txt).then(function() {
                    copyBtn.innerHTML = '<i class="fas fa-check text-success me-1"></i> Copied';
                    setTimeout(function() { copyBtn.innerHTML = '<i class="far fa-copy me-1"></i> Copy Log'; }, 1500);
                });
            }
        });
    }

    var modalEl = document.getElementById('mssSyncErrorModal');
    if (modalEl && window.bootstrap) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
};
</script>
