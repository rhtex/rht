<?= $this->extend('layouts/master') ?>

<?= $this->section('content') ?>
<style>
    .pl-preview-surface {
        background: #f1f5f9;
        border: 1px dashed #cbd5e1;
        border-radius: 12px;
        padding: 20px;
        min-height: 220px;
    }
    .pl-a4-sheet-wrap {
        margin: 0 auto 20px auto;
        max-width: 820px;
    }
    .pl-a4-sheet-wrap:last-child {
        margin-bottom: 0;
    }
    .pl-sheet-label {
        font-size: 12px;
        font-weight: 600;
        color: #64748b;
        margin-bottom: 6px;
        display: flex;
        justify-content: space-between;
    }
    .pl-a4-sheet {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06);
        padding: 14px;
        display: grid;
        gap: 12px;
        min-height: 520px;
    }
    .pl-grid {
        display: grid;
        gap: 14px;
        grid-template-columns: repeat(2, 1fr);
    }
    .pl-grid.cols-1, .pl-a4-sheet.cols-1 { grid-template-columns: 1fr; }
    .pl-grid.cols-2, .pl-a4-sheet.cols-2 { grid-template-columns: repeat(2, 1fr); }
    .pl-grid.cols-3, .pl-a4-sheet.cols-3 { grid-template-columns: repeat(3, 1fr); }

    .pl-a4-sheet.rows-2 { grid-template-rows: repeat(2, 1fr); }
    .pl-a4-sheet.rows-3 { grid-template-rows: repeat(3, 1fr); }
    .pl-a4-sheet.rows-4 { grid-template-rows: repeat(4, 1fr); }
    .pl-a4-sheet.rows-5 { grid-template-rows: repeat(5, 1fr); }

    .pl-label-card {
        background: #ffffff;
        border: 2px solid #0f172a;
        border-radius: 6px;
        padding: 14px 16px;
        color: #000000;
        font-family: Arial, Helvetica, sans-serif;
        break-inside: avoid;
        page-break-inside: avoid;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }
    .pl-label-card.no-border {
        border: 1px dashed #cbd5e1;
    }
    .pl-label-card.pl-empty-slot {
        border: 1px dashed #cbd5e1;
        background: #f8fafc;
        color: #94a3b8;
        align-items: center;
        text-align: center;
        font-size: 12px;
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
        margin-bottom: 5px;
        color: #000000;
    }
    .pl-to-address {
        font-size: 14px;
        line-height: 1.45;
        color: #0f172a;
    }
    .pl-to-address-line {
        display: block;
    }
    .pl-to-phone {
        margin-top: 7px;
        font-size: 14px;
        font-weight: 700;
        color: #000000;
    }

    /* Font size presets */
    .size-sm .pl-to-prefix { font-size: 10px; }
    .size-sm .pl-to-name { font-size: 14px; }
    .size-sm .pl-to-address,
    .size-sm .pl-to-phone { font-size: 12px; }

    .size-lg .pl-to-prefix { font-size: 14px; }
    .size-lg .pl-to-name { font-size: 21px; }
    .size-lg .pl-to-address,
    .size-lg .pl-to-phone { font-size: 16px; }

    @media (max-width: 768px) {
        .pl-grid.cols-2,
        .pl-grid.cols-3,
        .pl-a4-sheet.cols-2,
        .pl-a4-sheet.cols-3 {
            grid-template-columns: 1fr;
            grid-template-rows: auto;
        }
        .pl-a4-sheet {
            min-height: auto;
        }
    }

    @page {
        size: A4 portrait;
        margin: 8mm;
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
        .container-fluid,
        .card,
        .card-body {
            margin: 0 !important;
            padding: 0 !important;
            border: 0 !important;
            box-shadow: none !important;
            width: 100% !important;
            max-width: 100% !important;
            background: #ffffff !important;
        }
        .pl-preview-surface {
            background: #ffffff !important;
            border: 0 !important;
            padding: 0 !important;
        }
        .pl-a4-sheet-wrap {
            max-width: 100% !important;
            margin: 0 !important;
            page-break-after: always;
            break-after: page;
        }
        .pl-a4-sheet-wrap:last-child {
            page-break-after: auto;
            break-after: auto;
        }
        .pl-a4-sheet {
            border: 0 !important;
            box-shadow: none !important;
            padding: 0 !important;
            height: 281mm !important;
            min-height: 281mm !important;
            gap: 2mm !important;
        }
        .pl-label-card {
            border-radius: 0 !important;
        }
        .pl-label-card.no-border {
            border: 0 !important;
        }
        .pl-label-card.pl-empty-slot {
            visibility: hidden !important;
            border: 0 !important;
            background: transparent !important;
        }
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2 no-print">
    <div>
        <h4 class="mb-0 fw-bold"><i class="fas fa-tags text-primary me-2"></i>Print Label</h4>
        <div class="text-muted small">Select vendors or customers, configure A4 sheet layout, and print from the live preview below</div>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-primary btn-sm shadow-sm" id="plPrintBtn" disabled onclick="plPrintLabels()">
            <i class="fas fa-print me-1"></i> Print Labels (<span id="plTotalCountBadge">0</span>)
        </button>
    </div>
</div>

<!-- Configuration Card -->
<div class="card border-0 shadow-sm mb-4 no-print">
    <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="fw-semibold"><i class="fas fa-sliders-h text-secondary me-2"></i>Label Configuration</span>
        <div class="d-flex align-items-center gap-2">
            <div class="btn-group btn-group-sm" role="group" aria-label="Party Filter">
                <button type="button" class="btn btn-outline-primary active pl-type-filter" data-filter="all">All</button>
                <button type="button" class="btn btn-outline-primary pl-type-filter" data-filter="vendor">Vendors</button>
                <button type="button" class="btn btn-outline-primary pl-type-filter" data-filter="customer">Customers</button>
            </div>
            <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2" id="plSelectAllBtn">Select All</button>
            <button type="button" class="btn btn-outline-danger btn-sm py-1 px-2" id="plClearAllBtn">Clear</button>
        </div>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-12 col-lg-4">
                <label for="plPartySelect" class="form-label fw-semibold small mb-1">Select Vendors / Customers</label>
                <select id="plPartySelect" class="form-select select2" multiple="multiple" data-placeholder="Search and select vendors or customers...">
                    <optgroup label="Vendors">
                        <?php foreach ($parties as $p): ?>
                            <?php if ($p['type'] === 'vendor'): ?>
                                <option value="<?= esc($p['key']) ?>" data-party-type="vendor">
                                    [Vendor] <?= esc($p['name']) ?><?= !empty($p['city']) ? ' (' . esc($p['city']) . ')' : '' ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </optgroup>
                    <optgroup label="Customers">
                        <?php foreach ($parties as $p): ?>
                            <?php if ($p['type'] === 'customer'): ?>
                                <option value="<?= esc($p['key']) ?>" data-party-type="customer">
                                    [Customer] <?= esc($p['name']) ?><?= !empty($p['city']) ? ' (' . esc($p['city']) . ')' : '' ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </optgroup>
                </select>
                <div class="form-text small">Select one or more vendors/customers. Live preview updates below.</div>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label for="plSheetPreset" class="form-label fw-semibold small mb-1">A4 Sheet Preset</label>
                <select id="plSheetPreset" class="form-select form-select-sm no-select2">
                    <option value="1x2">2 / A4 (1 &times; 2)</option>
                    <option value="2x2">4 / A4 (2 &times; 2)</option>
                    <option value="2x3">6 / A4 (2 &times; 3)</option>
                    <option value="2x4">8 / A4 (2 &times; 4)</option>
                    <option value="2x5">10 / A4 (2 &times; 5)</option>
                    <option value="2x6" selected>12 / A4 (2 &times; 6)</option>
                    <option value="3x4">12 / A4 (3 &times; 4)</option>
                    <option value="custom">Custom Grid</option>
                </select>
            </div>

            <div class="col-3 col-md-2 col-lg-1">
                <label for="plColsInput" class="form-label fw-semibold small mb-1">Columns</label>
                <input type="number" id="plColsInput" class="form-control form-control-sm" value="2" min="1" max="6">
            </div>

            <div class="col-3 col-md-2 col-lg-1">
                <label for="plRowsInput" class="form-label fw-semibold small mb-1">Rows</label>
                <input type="number" id="plRowsInput" class="form-control form-control-sm" value="6" min="1" max="12">
            </div>

            <div class="col-4 col-md-2 col-lg-2">
                <label for="plEmptyBeforeInput" class="form-label fw-semibold small mb-1">Empty Before 1st</label>
                <input type="number" id="plEmptyBeforeInput" class="form-control form-control-sm" value="0" min="0" max="50" title="Number of empty label slots before the first address">
            </div>

            <div class="col-4 col-md-2 col-lg-1">
                <label for="plFontSizeSelect" class="form-label fw-semibold small mb-1">Font</label>
                <select id="plFontSizeSelect" class="form-select form-select-sm no-select2">
                    <option value="sm">Small</option>
                    <option value="md" selected>Medium</option>
                    <option value="lg">Large</option>
                </select>
            </div>

            <div class="col-4 col-md-1 col-lg-1">
                <label for="plCopiesInput" class="form-label fw-semibold small mb-1">Copies</label>
                <input type="number" id="plCopiesInput" class="form-control form-control-sm" value="1" min="1" max="50">
            </div>

            <div class="col-6 col-md-4 col-lg-2">
                <label for="plLabelSizePreset" class="form-label fw-semibold small mb-1">Label Size</label>
                <select id="plLabelSizePreset" class="form-select form-select-sm no-select2">
                    <option value="auto" selected>Auto (Fit Grid)</option>
                    <option value="100x45">100 &times; 45 mm</option>
                    <option value="100x50">100 &times; 50 mm</option>
                    <option value="99x38">99 &times; 38 mm</option>
                    <option value="99x67">99 &times; 67 mm</option>
                    <option value="63.5x38.1">63.5 &times; 38.1 mm</option>
                    <option value="100x70">100 &times; 70 mm</option>
                    <option value="custom">Custom (mm)</option>
                </select>
            </div>

            <div class="col-3 col-md-2 col-lg-1">
                <label for="plLabelWidthInput" class="form-label fw-semibold small mb-1">W (mm)</label>
                <input type="number" id="plLabelWidthInput" class="form-control form-control-sm" placeholder="Auto" min="20" max="210" step="0.5">
            </div>

            <div class="col-3 col-md-2 col-lg-1">
                <label for="plLabelHeightInput" class="form-label fw-semibold small mb-1">H (mm)</label>
                <input type="number" id="plLabelHeightInput" class="form-control form-control-sm" placeholder="Auto" min="15" max="297" step="0.5">
            </div>

            <div class="col-12"><hr class="my-1"><div class="small fw-semibold text-muted">Page Margins &amp; Gaps (mm) &mdash; A4 210 &times; 297</div></div>
            <div class="col-6 col-md-2 col-lg-1">
                <label for="plMarginTop" class="form-label small mb-1">Top</label>
                <input type="number" id="plMarginTop" class="form-control form-control-sm" value="8" min="0" max="60" step="0.5">
            </div>
            <div class="col-6 col-md-2 col-lg-1">
                <label for="plMarginBottom" class="form-label small mb-1">Bottom</label>
                <input type="number" id="plMarginBottom" class="form-control form-control-sm" value="8" min="0" max="60" step="0.5">
            </div>
            <div class="col-6 col-md-2 col-lg-1">
                <label for="plMarginLeft" class="form-label small mb-1">Left</label>
                <input type="number" id="plMarginLeft" class="form-control form-control-sm" value="4" min="0" max="60" step="0.5">
            </div>
            <div class="col-6 col-md-2 col-lg-1">
                <label for="plMarginRight" class="form-label small mb-1">Right</label>
                <input type="number" id="plMarginRight" class="form-control form-control-sm" value="4" min="0" max="60" step="0.5">
            </div>
            <div class="col-6 col-md-2 col-lg-2">
                <label for="plRowGap" class="form-label small mb-1">Gap between labels (row)</label>
                <input type="number" id="plRowGap" class="form-control form-control-sm" value="2" min="0" max="30" step="0.5">
            </div>
            <div class="col-6 col-md-2 col-lg-2">
                <label for="plColGap" class="form-label small mb-1">Gap between columns</label>
                <input type="number" id="plColGap" class="form-control form-control-sm" value="2" min="0" max="30" step="0.5">
            </div>

            <div class="col-12 col-lg-4">
                <label for="plCustomMessage" class="form-label fw-semibold small mb-1">Custom Message (Above "To:")</label>
                <input type="text" id="plCustomMessage" class="form-control form-control-sm" placeholder="Optional, e.g. FRAGILE / HANDLE WITH CARE">
            </div>

            <div class="col-12 col-lg-8 d-flex flex-wrap align-items-end gap-4 pb-1">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="plShowToPrefix" checked>
                    <label class="form-check-label small" for="plShowToPrefix">Show "To:" Prefix</label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="plShowPhone" checked>
                    <label class="form-check-label small" for="plShowPhone">Show Phone Number</label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="plShowBorder">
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
                <div class="fw-semibold">No vendors or customers selected</div>
                <div class="small">Choose one or more vendors/customers above to preview and print address labels here.</div>
            </div>
            <div id="plPreviewContainer" class="d-none"></div>
        </div>
    </div>
</div>

<script>
(function() {
    const partiesData = <?= json_encode(array_column($parties, null, 'key'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

    const partySelect      = document.getElementById('plPartySelect');
    const sheetPreset      = document.getElementById('plSheetPreset');
    const colsInput        = document.getElementById('plColsInput');
    const rowsInput        = document.getElementById('plRowsInput');
    const emptyBeforeInput = document.getElementById('plEmptyBeforeInput');
    const labelSizePreset  = document.getElementById('plLabelSizePreset');
    const labelWidthInput  = document.getElementById('plLabelWidthInput');
    const labelHeightInput = document.getElementById('plLabelHeightInput');
    const fontSelect       = document.getElementById('plFontSizeSelect');
    const marginTopInput    = document.getElementById('plMarginTop');
    const marginBottomInput = document.getElementById('plMarginBottom');
    const marginLeftInput   = document.getElementById('plMarginLeft');
    const marginRightInput  = document.getElementById('plMarginRight');
    const rowGapInput       = document.getElementById('plRowGap');
    const colGapInput       = document.getElementById('plColGap');
    const copiesInput      = document.getElementById('plCopiesInput');
    const customMsgInput   = document.getElementById('plCustomMessage');
    const showToPrefix     = document.getElementById('plShowToPrefix');
    const showPhone        = document.getElementById('plShowPhone');
    const showBorder       = document.getElementById('plShowBorder');
    const selectAllBtn     = document.getElementById('plSelectAllBtn');
    const clearAllBtn      = document.getElementById('plClearAllBtn');
    const previewContainer = document.getElementById('plPreviewContainer');
    const emptyState       = document.getElementById('plEmptyState');
    const printBtn         = document.getElementById('plPrintBtn');
    const totalBadge       = document.getElementById('plTotalCountBadge');
    const previewMeta      = document.getElementById('plPreviewMeta');
    const filterButtons    = document.querySelectorAll('.pl-type-filter');

    let activeTypeFilter = 'all';

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function getSelectedKeys() {
        if (!partySelect) return [];
        return Array.from(partySelect.selectedOptions).map(opt => opt.value).filter(Boolean);
    }

    let lastLayout = { mT: 8, mB: 8, mL: 4, mR: 4, areaW: 202, areaH: 280 };
    const PAGE_CSS = `
    .pl-page, .pl-page * { box-sizing: border-box; }
    .pl-page-wrap { width: 210mm; margin: 0 auto 14px auto; page-break-after: always; break-after: page; }
    .pl-page-wrap:last-child { page-break-after: auto; break-after: auto; margin-bottom: 0; }
    .pl-page { width: 210mm; height: 296mm; background: #ffffff; overflow: hidden; position: relative; font-family: Arial, Helvetica, sans-serif; color: #000000; }
    .pl-page-grid { display: grid; }
    .pl-page .pl-label-card {
        background: #ffffff; border: 1.5px solid #0f172a; border-radius: 0; padding: 7px 10px; color: #000000;
        display: flex; flex-direction: column; justify-content: center; overflow: hidden;
        break-inside: avoid; page-break-inside: avoid; min-width: 0; min-height: 0;
    }
    .pl-page .pl-label-card.no-border { border: 0; }
    .pl-page .pl-label-card.pl-empty-slot { border: 1px dashed #cbd5e1; background: #f8fafc; color: #94a3b8; align-items: center; font-size: 11px; }
    .pl-page .pl-custom-msg { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.3px; color: #0f172a; border-bottom: 1px dashed #94a3b8; padding-bottom: 2px; margin-bottom: 3px; }
    .pl-page .pl-to-prefix { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px; color: #334155; margin-bottom: 2px; }
    .pl-page .pl-to-name { font-size: 15px; font-weight: 800; margin-bottom: 3px; color: #000000; }
    .pl-page .pl-to-address { font-size: 12.5px; line-height: 1.35; color: #0f172a; }
    .pl-page .pl-to-address-line { display: block; }
    .pl-page .pl-to-phone { margin-top: 4px; font-size: 12.5px; font-weight: 700; color: #000000; }
    .pl-page.size-sm .pl-custom-msg { font-size: 9.5px; }
    .pl-page.size-sm .pl-to-prefix { font-size: 10px; }
    .pl-page.size-sm .pl-to-name { font-size: 13px; }
    .pl-page.size-sm .pl-to-address, .pl-page.size-sm .pl-to-phone { font-size: 11px; }
    .pl-page.size-lg .pl-custom-msg { font-size: 12.5px; }
    .pl-page.size-lg .pl-to-prefix { font-size: 12px; }
    .pl-page.size-lg .pl-to-name { font-size: 18px; }
    .pl-page.size-lg .pl-to-address, .pl-page.size-lg .pl-to-phone { font-size: 14px; }
    .pl-page .text-muted { color: #64748b !important; font-style: italic; }
    `;
    (function() {
        const st = document.createElement('style');
        st.id = 'plPageCss';
        st.textContent = PAGE_CSS + ' #plPreviewContainer { overflow-x: auto; padding-bottom: 6px; } #plPreviewContainer .pl-page { box-shadow: 0 2px 10px rgba(15,23,42,.25); }';
        document.head.appendChild(st);
    })();
    function buildLabelCardHtml(p, useTo, usePhone, useBorder, cardStyle, customMsg) {
        const lines = [];
        if (p.street) {
            lines.push('<span class="pl-to-address-line">' + escapeHtml(p.street) + '</span>');
        }
        if (p.city_pincode) {
            lines.push('<span class="pl-to-address-line">' + escapeHtml(p.city_pincode) + '</span>');
        }
        if (p.state) {
            lines.push('<span class="pl-to-address-line">' + escapeHtml(p.state) + '</span>');
        }

        const addrHtml = lines.length
            ? lines.join('')
            : '<span class="text-muted fst-italic">Address not recorded</span>';

        const phoneHtml = (usePhone && p.phone)
            ? '<div class="pl-to-phone">Ph: ' + escapeHtml(p.phone) + '</div>'
            : '';
        const customHtml = customMsg ? '<div class="pl-custom-msg">' + escapeHtml(customMsg) + '</div>' : '';
        const toHtml = useTo ? '<div class="pl-to-prefix">To:</div>' : '';

        return '<div class="pl-label-card' + (useBorder ? '' : ' no-border') + '"' + (cardStyle ? ' style="' + cardStyle + '"' : '') + '>'
            + customHtml
            + toHtml
            + '<div class="pl-to-name">' + escapeHtml(p.name) + '</div>'
            + '<div class="pl-to-address">' + addrHtml + '</div>'
            + phoneHtml
            + '</div>';
    }

    function applyPresetToInputs() {
        const preset = sheetPreset ? sheetPreset.value : 'auto';
        if (rowsInput) rowsInput.disabled = false;
        if (preset !== 'custom' && preset.includes('x')) {
            const [c, r] = preset.split('x');
            if (colsInput) colsInput.value = c;
            if (rowsInput) rowsInput.value = r;
        }
    }

    function onGridInputEdited() {
        if (!sheetPreset) return;
        const c = parseInt(colsInput ? colsInput.value : '2', 10) || 2;
        const r = parseInt(rowsInput ? rowsInput.value : '4', 10) || 4;
        const candidate = c + 'x' + r;
        const hasPreset = Array.from(sheetPreset.options).some(opt => opt.value === candidate);
        if (sheetPreset.value !== 'auto') {
            sheetPreset.value = hasPreset ? candidate : 'custom';
        }
    }

    function applyLabelSizePreset() {
        if (!labelSizePreset) return;
        const val = labelSizePreset.value;
        if (val === 'auto') {
            if (labelWidthInput) labelWidthInput.value = '';
            if (labelHeightInput) labelHeightInput.value = '';
            return;
        }
        if (val !== 'custom' && val.includes('x')) {
            const [w, h] = val.split('x');
            if (labelWidthInput) labelWidthInput.value = w;
            if (labelHeightInput) labelHeightInput.value = h;
        }
    }

    function onLabelSizeEdited() {
        if (!labelSizePreset) return;
        const w = labelWidthInput ? labelWidthInput.value.trim() : '';
        const h = labelHeightInput ? labelHeightInput.value.trim() : '';
        if (!w && !h) {
            labelSizePreset.value = 'auto';
            return;
        }
        const candidate = w + 'x' + h;
        const hasPreset = Array.from(labelSizePreset.options).some(opt => opt.value === candidate);
        labelSizePreset.value = hasPreset ? candidate : 'custom';
    }

    function renderPreview() {
        const selectedKeys = getSelectedKeys();
        const preset       = sheetPreset ? sheetPreset.value : 'auto';
        const cols         = Math.max(1, Math.min(6, parseInt(colsInput ? colsInput.value : '2', 10) || 2));
        const rows         = Math.max(1, Math.min(12, parseInt(rowsInput ? rowsInput.value : '6', 10) || 6));
        const emptyBefore  = Math.max(0, Math.min(50, parseInt(emptyBeforeInput ? emptyBeforeInput.value : '0', 10) || 0));
        const labelW       = parseFloat(labelWidthInput ? labelWidthInput.value : '') || 0;
        const labelH       = parseFloat(labelHeightInput ? labelHeightInput.value : '') || 0;
        const hasFixedSize = labelW > 0 && labelH > 0;
        const fontSize     = fontSelect ? fontSelect.value : 'md';
        const copies       = Math.max(1, Math.min(50, parseInt(copiesInput ? copiesInput.value : '1', 10) || 1));
        const useTo        = showToPrefix ? showToPrefix.checked : true;
        const usePhone     = showPhone ? showPhone.checked : true;
        const useBorder    = showBorder ? showBorder.checked : true;

        if (!selectedKeys.length) {
            previewContainer.innerHTML = '';
            previewContainer.classList.add('d-none');
            emptyState.classList.remove('d-none');
            if (printBtn) printBtn.disabled = true;
            if (totalBadge) totalBadge.textContent = '0';
            if (previewMeta) previewMeta.textContent = '0 label(s) ready';
            return;
        }

        const num = function(el, def, min, max) {
            const v = parseFloat(el ? el.value : '');
            const n = isNaN(v) ? def : v;
            return Math.max(min, Math.min(max, n));
        };
        const mT = num(marginTopInput, 8, 0, 60);
        const mB = num(marginBottomInput, 8, 0, 60);
        const mL = num(marginLeftInput, 4, 0, 60);
        const mR = num(marginRightInput, 4, 0, 60);
        const rowGap = num(rowGapInput, 2, 0, 30);
        const colGap = num(colGapInput, 2, 0, 30);
        const PAGE_W = 210, PAGE_H = 296;
        const areaW = PAGE_W - mL - mR;
        const areaH = PAGE_H - mT - mB;

        const cardStyle = '';
        const cards = [];
        for (let e = 0; e < emptyBefore; e++) {
            cards.push('<div class="pl-label-card pl-empty-slot"><span>Empty Slot #' + (e + 1) + '</span></div>');
        }

        const customMsg = customMsgInput ? customMsgInput.value.trim() : '';
        let addressCount = 0;
        selectedKeys.forEach(function(key) {
            const p = partiesData[key];
            if (!p) return;
            for (let c = 0; c < copies; c++) {
                addressCount++;
                cards.push(buildLabelCardHtml(p, useTo, usePhone, useBorder, cardStyle, customMsg));
            }
        });

        let html = '';
        let sizeWarn = '';
        const perSheet = cols * rows;
        const totalSheets = Math.max(1, Math.ceil(cards.length / perSheet));

        let effW = (areaW - (cols - 1) * colGap) / cols;
        let effH = (areaH - (rows - 1) * rowGap) / rows;
        if (hasFixedSize) {
            effW = labelW;
            effH = labelH;
            const needW = cols * labelW + (cols - 1) * colGap;
            const needH = rows * labelH + (rows - 1) * rowGap;
            if (needW > areaW + 0.01 || needH > areaH + 0.01) {
                const maxCols = Math.max(1, Math.floor((areaW + colGap) / (labelW + colGap)));
                const maxRows = Math.max(1, Math.floor((areaH + rowGap) / (labelH + rowGap)));
                sizeWarn = 'Warning: ' + cols + ' × ' + rows + ' labels of ' + labelW + '×' + labelH + ' mm need '
                    + needW.toFixed(1) + '×' + needH.toFixed(1) + ' mm but the printable area is '
                    + areaW.toFixed(1) + '×' + areaH.toFixed(1) + ' mm. Max that fits: ' + maxCols + ' cols × ' + maxRows + ' rows.';
            }
        } else if (effW <= 0 || effH <= 0) {
            sizeWarn = 'Warning: margins/gaps leave no room for labels. Reduce margins, gaps, rows or columns.';
        }

        lastLayout = { mT: mT, mB: mB, mL: mL, mR: mR, areaW: areaW, areaH: areaH };
        const sizeLabel = ' · ' + effW.toFixed(1) + '×' + effH.toFixed(1) + ' mm each';
        const colTrack = hasFixedSize ? (labelW + 'mm') : 'minmax(0, 1fr)';
        const rowTrack = hasFixedSize ? (labelH + 'mm') : 'minmax(0, 1fr)';
        const pageStyle = 'padding: ' + mT + 'mm ' + mR + 'mm ' + mB + 'mm ' + mL + 'mm;';
        const gridStyle = 'width: ' + areaW + 'mm; height: ' + areaH + 'mm; column-gap: ' + colGap + 'mm; row-gap: ' + rowGap + 'mm;'
            + ' grid-template-columns: repeat(' + cols + ', ' + colTrack + '); grid-template-rows: repeat(' + rows + ', ' + rowTrack + ');'
            + ' justify-content: start; align-content: start;';

        for (let s = 0; s < totalSheets; s++) {
            const slice = cards.slice(s * perSheet, (s + 1) * perSheet);
            html += '<div class="pl-page-wrap">'
                + '<div class="pl-sheet-label no-print">'
                + '<span>A4 Sheet ' + (s + 1) + ' of ' + totalSheets + ' (' + cols + ' &times; ' + rows + ' = ' + perSheet + '/sheet' + sizeLabel + ')</span>'
                + '<span>' + slice.length + ' / ' + perSheet + ' slots</span>'
                + '</div>'
                + '<div class="pl-page size-' + fontSize + '" style="' + pageStyle + '">'
                + '<div class="pl-page-grid" style="' + gridStyle + '">' + slice.join('') + '</div>'
                + '</div>'
                + '</div>';
        }

        if (previewMeta) {
            previewMeta.textContent = addressCount + ' label(s)'
                + (emptyBefore > 0 ? ' + ' + emptyBefore + ' empty' : '')
                + ' across ' + totalSheets + ' A4 sheet(s)' + sizeLabel;
        }

        if (sizeWarn) {
            html = '<div class="alert alert-warning small py-2 no-print">' + sizeWarn + '</div>' + html;
        }
        previewContainer.innerHTML = html;
        previewContainer.classList.remove('d-none');
        emptyState.classList.add('d-none');
        if (printBtn) printBtn.disabled = addressCount === 0;
        if (totalBadge) totalBadge.textContent = String(addressCount);
    }

    function applyPartyFilter(filterType) {
        activeTypeFilter = filterType;
        if (!partySelect) return;

        Array.from(partySelect.options).forEach(function(opt) {
            const pType = opt.getAttribute('data-party-type');
            const shouldDisable = (filterType !== 'all' && pType !== filterType);
            opt.disabled = shouldDisable;
        });

        if (window.jQuery && jQuery.fn.select2) {
            jQuery(partySelect).select2('destroy').select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: 'Search and select vendors or customers...',
                closeOnSelect: false
            });
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        if (window.jQuery && jQuery.fn.select2) {
            const $sel = jQuery(partySelect);
            $sel.select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: 'Search and select vendors or customers...',
                closeOnSelect: false
            });
            $sel.on('change', renderPreview);
        } else if (partySelect) {
            partySelect.addEventListener('change', renderPreview);
        }

        if (sheetPreset) {
            sheetPreset.addEventListener('change', function() {
                applyPresetToInputs();
                renderPreview();
            });
        }

        [colsInput, rowsInput].forEach(function(el) {
            if (!el) return;
            el.addEventListener('change', function() {
                onGridInputEdited();
                renderPreview();
            });
            el.addEventListener('input', function() {
                onGridInputEdited();
                renderPreview();
            });
        });

        if (labelSizePreset) {
            labelSizePreset.addEventListener('change', function() {
                applyLabelSizePreset();
                renderPreview();
            });
        }

        [labelWidthInput, labelHeightInput].forEach(function(el) {
            if (!el) return;
            el.addEventListener('change', function() {
                onLabelSizeEdited();
                renderPreview();
            });
            el.addEventListener('input', function() {
                onLabelSizeEdited();
                renderPreview();
            });
        });

        [emptyBeforeInput, fontSelect, copiesInput, customMsgInput, showToPrefix, showPhone, showBorder, marginTopInput, marginBottomInput, marginLeftInput, marginRightInput, rowGapInput, colGapInput].forEach(function(el) {
            if (!el) return;
            el.addEventListener('change', renderPreview);
            el.addEventListener('input', renderPreview);
        });

        filterButtons.forEach(function(btn) {
            btn.addEventListener('click', function() {
                filterButtons.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                applyPartyFilter(btn.getAttribute('data-filter') || 'all');
            });
        });

        if (selectAllBtn && partySelect) {
            selectAllBtn.addEventListener('click', function() {
                Array.from(partySelect.options).forEach(function(opt) {
                    const pType = opt.getAttribute('data-party-type');
                    if (activeTypeFilter === 'all' || pType === activeTypeFilter) {
                        opt.selected = true;
                    }
                });
                if (window.jQuery) {
                    jQuery(partySelect).trigger('change');
                } else {
                    applyPresetToInputs();
        renderPreview();
                }
            });
        }

        if (clearAllBtn && partySelect) {
            clearAllBtn.addEventListener('click', function() {
                Array.from(partySelect.options).forEach(opt => { opt.selected = false; });
                if (window.jQuery) {
                    jQuery(partySelect).trigger('change');
                } else {
                    applyPresetToInputs();
        renderPreview();
                }
            });
        }

        applyPresetToInputs();
        renderPreview();
    });

    window.plPrintLabels = function() {
        if (!previewContainer || previewContainer.classList.contains('d-none') || !previewContainer.innerHTML.trim()) {
            return;
        }

        const printWin = window.open('', '_blank');
        if (!printWin) {
            alert('Please allow pop-ups for this site to print labels.');
            return;
        }

        const printHtml = `<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Print Labels</title>
<style>
    @page { size: A4 portrait; margin: ${lastLayout.mT}mm ${lastLayout.mR}mm ${lastLayout.mB}mm ${lastLayout.mL}mm; }
    html, body { margin: 0; padding: 0; background: #e2e8f0; }
    .print-toolbar {
        width: 210mm; margin: 10px auto; padding: 8px 12px; background: #ffffff;
        border: 1px solid #cbd5e1; border-radius: 6px;
        display: flex; justify-content: space-between; align-items: center;
        font-family: Arial, Helvetica, sans-serif; font-size: 13px;
    }
    .print-toolbar button {
        background: #1d4ed8; color: #ffffff; border: 0; padding: 7px 16px;
        border-radius: 6px; font-weight: 600; cursor: pointer; font-size: 13px;
    }
    .no-print { display: none !important; }
    ${PAGE_CSS}
    .pl-page { box-shadow: 0 2px 8px rgba(15,23,42,.2); }
    .pl-page .pl-label-card.pl-empty-slot { visibility: hidden !important; border: 0 !important; background: transparent !important; }
    @media print {
        html, body { background: #ffffff; }
        .print-toolbar { display: none !important; }
        .pl-page-wrap { margin: 0 !important; width: ${lastLayout.areaW}mm !important; }
        .pl-page { width: ${lastLayout.areaW}mm !important; height: ${lastLayout.areaH}mm !important; padding: 0 !important; }
        .pl-page { box-shadow: none !important; }
    }
</style>
</head>
<body>
    <div class="print-toolbar">
        <strong>Address Labels &mdash; A4 (210 &times; 297 mm)</strong>
        <button type="button" onclick="window.print()">Print Now</button>
    </div>
    ${previewContainer.innerHTML}
    <script>
        window.addEventListener('load', function() {
            setTimeout(function() { window.print(); }, 250);
        });
    <\/script>
</body>
</html>`;

        printWin.document.open();
        printWin.document.write(printHtml);
        printWin.document.close();
    };
})();
</script>
<?= $this->endSection() ?>
