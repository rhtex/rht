<?= $this->extend('layouts/master') ?>

<?= $this->section('content') ?>
<style>
    .pl-preview-surface {
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
        border-radius: 12px;
        padding: 20px;
        min-height: 220px;
    }
    .pl-grid {
        display: grid;
        gap: 14px;
        grid-template-columns: repeat(2, 1fr);
    }
    .pl-grid.cols-1 { grid-template-columns: 1fr; }
    .pl-grid.cols-2 { grid-template-columns: repeat(2, 1fr); }
    .pl-grid.cols-3 { grid-template-columns: repeat(3, 1fr); }

    .pl-label-card {
        background: #ffffff;
        border: 2px solid #0f172a;
        border-radius: 6px;
        padding: 16px 18px;
        color: #000000;
        font-family: Arial, Helvetica, sans-serif;
        break-inside: avoid;
        page-break-inside: avoid;
    }
    .pl-label-card.no-border {
        border: 1px dashed #cbd5e1;
    }
    .pl-to-prefix {
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #334155;
        margin-bottom: 4px;
    }
    .pl-to-name {
        font-size: 18px;
        font-weight: 800;
        margin-bottom: 6px;
        color: #000000;
    }
    .pl-to-address {
        font-size: 14px;
        line-height: 1.5;
        white-space: pre-line;
        color: #0f172a;
    }
    .pl-to-phone {
        margin-top: 8px;
        font-size: 14px;
        font-weight: 700;
        color: #000000;
    }

    /* Font size presets */
    .pl-grid.size-sm .pl-to-prefix { font-size: 11px; }
    .pl-grid.size-sm .pl-to-name { font-size: 15px; }
    .pl-grid.size-sm .pl-to-address,
    .pl-grid.size-sm .pl-to-phone { font-size: 12px; }

    .pl-grid.size-lg .pl-to-prefix { font-size: 14px; }
    .pl-grid.size-lg .pl-to-name { font-size: 22px; }
    .pl-grid.size-lg .pl-to-address,
    .pl-grid.size-lg .pl-to-phone { font-size: 16px; }

    @media (max-width: 768px) {
        .pl-grid.cols-2,
        .pl-grid.cols-3 {
            grid-template-columns: 1fr;
        }
    }

    @media print {
        .app-header,
        .app-sidebar,
        .app-footer,
        .no-print {
            display: none !important;
        }
        .app-wrapper,
        .app-main,
        .app-content,
        .container-fluid {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
            background: #ffffff !important;
        }
        .pl-preview-surface {
            background: #ffffff !important;
            border: 0 !important;
            padding: 0 !important;
        }
        .pl-label-card {
            border-radius: 0 !important;
        }
        .pl-label-card.no-border {
            border: 0 !important;
        }
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2 no-print">
    <div>
        <h4 class="mb-0 fw-bold"><i class="fas fa-tags text-primary me-2"></i>Print Label</h4>
        <div class="text-muted small">Select vendors, configure label layout, and print from the live preview below</div>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-primary btn-sm shadow-sm" id="plPrintBtn" disabled onclick="window.print()">
            <i class="fas fa-print me-1"></i> Print Labels (<span id="plTotalCountBadge">0</span>)
        </button>
    </div>
</div>

<!-- Configuration Card -->
<div class="card border-0 shadow-sm mb-4 no-print">
    <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
        <span class="fw-semibold"><i class="fas fa-sliders-h text-secondary me-2"></i>Label Configuration</span>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-secondary btn-xs btn-sm py-0 px-2" id="plSelectAllBtn">Select All</button>
            <button type="button" class="btn btn-outline-danger btn-xs btn-sm py-0 px-2" id="plClearAllBtn">Clear</button>
        </div>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-12 col-lg-6">
                <label for="plVendorSelect" class="form-label fw-semibold small mb-1">Select Vendors</label>
                <select id="plVendorSelect" class="form-select select2" multiple="multiple" data-placeholder="Search and select one or more vendors...">
                    <?php foreach ($vendors as $v): ?>
                        <option value="<?= (int) $v['id'] ?>">
                            <?= esc($v['name']) ?><?= !empty($v['city']) ? ' (' . esc($v['city']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text small">You can select multiple vendors. Preview updates automatically below.</div>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label for="plColumnsSelect" class="form-label fw-semibold small mb-1">Labels Per Row</label>
                <select id="plColumnsSelect" class="form-select form-select-sm no-select2">
                    <option value="1">1 per row (Large)</option>
                    <option value="2" selected>2 per row (Standard)</option>
                    <option value="3">3 per row (Compact)</option>
                </select>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label for="plFontSizeSelect" class="form-label fw-semibold small mb-1">Font Size</label>
                <select id="plFontSizeSelect" class="form-select form-select-sm no-select2">
                    <option value="sm">Small</option>
                    <option value="md" selected>Medium</option>
                    <option value="lg">Large</option>
                </select>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label for="plCopiesInput" class="form-label fw-semibold small mb-1">Copies / Vendor</label>
                <input type="number" id="plCopiesInput" class="form-control form-control-sm" value="1" min="1" max="20">
            </div>

            <div class="col-12 d-flex flex-wrap gap-4 pt-1">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="plShowToPrefix" checked>
                    <label class="form-check-label small" for="plShowToPrefix">Show "To:" Prefix</label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="plShowPhone" checked>
                    <label class="form-check-label small" for="plShowPhone">Show Phone Number</label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="plShowBorder" checked>
                    <label class="form-check-label small" for="plShowBorder">Show Label Border</label>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Live Print Preview Below -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center no-print">
        <span class="fw-semibold"><i class="fas fa-eye text-primary me-2"></i>Print Preview</span>
        <span class="small text-muted" id="plPreviewMeta">0 label(s) ready</span>
    </div>
    <div class="card-body p-3">
        <div class="pl-preview-surface" id="plPreviewSurface">
            <div class="text-center text-muted py-5" id="plEmptyState">
                <i class="fas fa-tags fa-2x mb-2 opacity-50"></i>
                <div class="fw-semibold">No vendors selected</div>
                <div class="small">Choose one or more vendors above to preview and print address labels here.</div>
            </div>
            <div class="pl-grid cols-2 size-md d-none" id="plPreviewGrid"></div>
        </div>
    </div>
</div>

<script>
(function() {
    const vendorsData = <?= json_encode(array_column($vendors, null, 'id'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

    const vendorSelect   = document.getElementById('plVendorSelect');
    const colsSelect     = document.getElementById('plColumnsSelect');
    const fontSelect     = document.getElementById('plFontSizeSelect');
    const copiesInput    = document.getElementById('plCopiesInput');
    const showToPrefix   = document.getElementById('plShowToPrefix');
    const showPhone      = document.getElementById('plShowPhone');
    const showBorder     = document.getElementById('plShowBorder');
    const selectAllBtn   = document.getElementById('plSelectAllBtn');
    const clearAllBtn    = document.getElementById('plClearAllBtn');
    const previewGrid    = document.getElementById('plPreviewGrid');
    const emptyState     = document.getElementById('plEmptyState');
    const printBtn       = document.getElementById('plPrintBtn');
    const totalBadge     = document.getElementById('plTotalCountBadge');
    const previewMeta    = document.getElementById('plPreviewMeta');

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function getSelectedVendorIds() {
        if (!vendorSelect) return [];
        return Array.from(vendorSelect.selectedOptions).map(opt => opt.value).filter(Boolean);
    }

    function renderPreview() {
        const selectedIds = getSelectedVendorIds();
        const cols        = colsSelect ? colsSelect.value : '2';
        const fontSize    = fontSelect ? fontSelect.value : 'md';
        const copies      = Math.max(1, Math.min(20, parseInt(copiesInput ? copiesInput.value : '1', 10) || 1));
        const useTo       = showToPrefix ? showToPrefix.checked : true;
        const usePhone    = showPhone ? showPhone.checked : true;
        const useBorder   = showBorder ? showBorder.checked : true;

        previewGrid.className = 'pl-grid cols-' + cols + ' size-' + fontSize;

        if (!selectedIds.length) {
            previewGrid.innerHTML = '';
            previewGrid.classList.add('d-none');
            emptyState.classList.remove('d-none');
            if (printBtn) printBtn.disabled = true;
            if (totalBadge) totalBadge.textContent = '0';
            if (previewMeta) previewMeta.textContent = '0 label(s) ready';
            return;
        }

        let html = '';
        let totalLabels = 0;

        selectedIds.forEach(function(id) {
            const v = vendorsData[id];
            if (!v) return;

            for (let c = 0; c < copies; c++) {
                totalLabels++;
                const addrHtml = v.address
                    ? escapeHtml(v.address)
                    : '<span class="text-muted fst-italic">Address not recorded</span>';
                const phoneHtml = (usePhone && v.phone)
                    ? '<div class="pl-to-phone">Ph: ' + escapeHtml(v.phone) + '</div>'
                    : '';
                const toHtml = useTo ? '<div class="pl-to-prefix">To:</div>' : '';

                html += '<div class="pl-label-card' + (useBorder ? '' : ' no-border') + '">'
                    + toHtml
                    + '<div class="pl-to-name">' + escapeHtml(v.name) + '</div>'
                    + '<div class="pl-to-address">' + addrHtml + '</div>'
                    + phoneHtml
                    + '</div>';
            }
        });

        previewGrid.innerHTML = html;
        previewGrid.classList.remove('d-none');
        emptyState.classList.add('d-none');
        if (printBtn) printBtn.disabled = totalLabels === 0;
        if (totalBadge) totalBadge.textContent = String(totalLabels);
        if (previewMeta) previewMeta.textContent = totalLabels + ' label(s) ready (' + selectedIds.length + ' vendor' + (selectedIds.length > 1 ? 's' : '') + ')';
    }

    document.addEventListener('DOMContentLoaded', function() {
        if (window.jQuery && jQuery.fn.select2) {
            const $sel = jQuery(vendorSelect);
            $sel.select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: 'Search and select one or more vendors...',
                closeOnSelect: false
            });
            $sel.on('change', renderPreview);
        } else if (vendorSelect) {
            vendorSelect.addEventListener('change', renderPreview);
        }

        [colsSelect, fontSelect, copiesInput, showToPrefix, showPhone, showBorder].forEach(function(el) {
            if (!el) return;
            el.addEventListener('change', renderPreview);
            el.addEventListener('input', renderPreview);
        });

        if (selectAllBtn && vendorSelect) {
            selectAllBtn.addEventListener('click', function() {
                Array.from(vendorSelect.options).forEach(opt => { opt.selected = true; });
                if (window.jQuery) {
                    jQuery(vendorSelect).trigger('change');
                } else {
                    renderPreview();
                }
            });
        }

        if (clearAllBtn && vendorSelect) {
            clearAllBtn.addEventListener('click', function() {
                Array.from(vendorSelect.options).forEach(opt => { opt.selected = false; });
                if (window.jQuery) {
                    jQuery(vendorSelect).trigger('change');
                } else {
                    renderPreview();
                }
            });
        }

        renderPreview();
    });
})();
</script>
<?= $this->endSection() ?>
