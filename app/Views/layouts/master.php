<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php $sectionTitle = trim((string) $this->renderSection('title')); ?>
    <title><?= esc(get_setting('app_name', 'RasiDev HR')) ?><?= $sectionTitle !== '' ? ' | ' . $sectionTitle : (!empty($title) ? ' | ' . esc($title) : '') ?></title>
    <?= view('layouts/_favicon') ?>

    <!-- Google Font: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- OverlayScrollbars -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/overlayscrollbars/2.3.0/styles/overlayscrollbars.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- AdminLTE 4 -->
    <link rel="stylesheet" href="https://unpkg.com/admin-lte@4.0.0-beta2/dist/css/adminlte.min.css" crossorigin="anonymous">
    <!-- Select2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />
    
    <!-- Custom Sidebar Styles -->
    <link rel="stylesheet" href="<?= base_url('assets/css/sidebar_colors.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/sidebar_colors.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/custom.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/custom.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/list-ui.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/list-ui.css') ?>">
    <!-- DataTables -->
    <link href="https://cdn.datatables.net/v/bs5/dt-1.13.8/datatables.min.css" rel="stylesheet">
    <!-- Flatpickr (Datepicker) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">


    <style>
        body { font-family: 'Inter', sans-serif !important; }
        .app-header {
            background: #fff;
            box-shadow: 0 .125rem .25rem rgba(0,0,0,.075);
        }
        .main-sidebar {
            background-color: #343a40;
        }
    </style>
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary text-sm <?= service('request')->getUserAgent()->isMobile() ? 'is-mobile-device' : '' ?>">
    <script>
        (function () {
            var ua = navigator.userAgent || '';
            var isIOS = /iPad|iPhone|iPod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
            var isTouch = isIOS || ('ontouchstart' in window) || (navigator.maxTouchPoints > 0);
            window.ERP_IS_IOS = isIOS;
            window.ERP_IS_TOUCH = isTouch;
            if (isTouch) document.body.classList.add('is-touch-device');
            if (isIOS) document.body.classList.add('is-ios-device');
        })();
    </script>
    <div class="app-wrapper">
        
        <!-- Header -->
        <?= $this->include('layouts/header') ?>

        <!-- Sidebar -->
        <?= $this->include('layouts/sidebar') ?>

        <!-- Main Content -->
        <main class="app-main">
            <!-- Content Header (Page header) -->
            <div class="app-content-header">
                <div class="container-fluid">
                    <?= $this->renderSection('header') ?>
                </div>
            </div>
            
            <!-- Main content -->
            <div class="app-content">
                <div class="container-fluid">
                    <?php if ($flashSuccess = session()->getFlashdata('success')) : ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?= is_array($flashSuccess) ? implode('<br>', array_map(fn($v) => is_scalar($v) ? (string) $v : json_encode($v), $flashSuccess)) : $flashSuccess ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>
                    <?php if ($flashError = session()->getFlashdata('error')) : ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?= is_array($flashError) ? implode('<br>', array_map(fn($v) => is_scalar($v) ? (string) $v : json_encode($v), $flashError)) : $flashError ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <?= $this->renderSection('content') ?>
                </div>
            </div>
        </main>

        <!-- Footer -->
        <?= $this->include('layouts/footer') ?>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.3.0/browser/overlayscrollbars.browser.es6.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.min.js" crossorigin="anonymous"></script>
    <script>
        // Prevent AdminLTE 4 PushMenu from auto-expanding or auto-collapsing the sidebar
        // on mobile/iPad/tablet (any width, portrait or landscape) when vertical scrolling
        // hides/shows the browser address bar (height-only resize where innerWidth is unchanged).
        (function () {
            let lastViewportWidth = window.innerWidth;
            window.addEventListener('resize', function (e) {
                const currentWidth = window.innerWidth;
                if (currentWidth === lastViewportWidth) {
                    e.stopImmediatePropagation();
                    return;
                }
                lastViewportWidth = currentWidth;
            }, true);
        })();
    </script>
    <script src="https://unpkg.com/admin-lte@4.0.0-beta2/dist/js/adminlte.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <!-- DataTables -->
    <script src="https://cdn.datatables.net/v/bs5/dt-1.13.8/datatables.min.js"></script>
    <!-- Flatpickr -->
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    
    <script>
        const SELECTOR_SIDEBAR_WRAPPER = ".sidebar-wrapper";
        const Default = {
            scrollbarTheme: "os-theme-light",
            scrollbarAutoHide: "leave",
            scrollbarClickScroll: true,
        };
        document.addEventListener("DOMContentLoaded", function() {
            const sidebarWrapper = document.querySelector(SELECTOR_SIDEBAR_WRAPPER);
            const isTouchOrCompact = window.innerWidth < 992 || (window.matchMedia && window.matchMedia('(pointer: coarse)').matches);
            if (
                sidebarWrapper &&
                !isTouchOrCompact &&
                typeof OverlayScrollbarsGlobal?.OverlayScrollbars !== "undefined"
            ) {
                OverlayScrollbarsGlobal.OverlayScrollbars(sidebarWrapper, {
                    scrollbars: {
                        theme: Default.scrollbarTheme,
                        autoHide: Default.scrollbarAutoHide,
                        clickScroll: Default.scrollbarClickScroll,
                    },
                });
            }

            // Ensure mobile/tablet sidebar starts cleanly closed and tapping the backdrop ALWAYS closes it
            if (window.innerWidth <= 991.98) {
                document.body.classList.remove('sidebar-open');
                document.body.classList.add('sidebar-collapse');
            }
            document.addEventListener('click', function (e) {
                if (window.innerWidth > 991.98) return;
                if (e.target && e.target.classList && e.target.classList.contains('sidebar-overlay')) {
                    document.body.classList.remove('sidebar-open');
                    document.body.classList.add('sidebar-collapse');
                }
            });
            // Keep body.sidebar-open and body.sidebar-collapse mutually exclusive on mobile/tablet
            document.addEventListener('click', function (e) {
                if (window.innerWidth > 991.98) return;
                var toggleBtn = e.target && e.target.closest ? e.target.closest('[data-lte-toggle="sidebar"]') : null;
                if (!toggleBtn) return;
                setTimeout(function () {
                    if (document.body.classList.contains('sidebar-collapse')) {
                        document.body.classList.remove('sidebar-open');
                    }
                }, 0);
            });
            window.initStyledSelects = function(root) {
                const $scope = root ? $(root) : $(document);
                $scope.find('select.select2, select.form-select:not(.select2):not(.no-select2):not(.flatpickr-monthDropdown-months):not([multiple])').each(function() {
                    const $el = $(this);
                    if ($el.hasClass('select2-hidden-accessible')) return;
                    if (!$el.hasClass('select2')) {
                        if ($el.closest('.dataTables_length, .dt-length').length) return;
                        const inlineStyle = ($el.attr('style') || '').replace(/\s+/g, '');
                        if (inlineStyle.indexOf('width:50px') !== -1 || inlineStyle.indexOf('width:55px') !== -1) return;
                    }
                    const $modal = $el.closest('.modal');
                    const inGridCol = $el.parent().is('[class*="col-"]');
                    const inCompactHeaderOrGroup = !inGridCol && $el.closest('.card-header, .input-group').length > 0;
                    const hasExplicitWidth = $el.data('width') || ($el.attr('style') && $el.attr('style').indexOf('width') !== -1);
                    const opts = {
                        theme: 'bootstrap-5',
                        width: $el.data('width') ? $el.data('width') : (inCompactHeaderOrGroup || hasExplicitWidth ? 'resolve' : '100%'),
                        width: $el.data('width') ? $el.data('width') : (inCompactHeaderOrGroup || hasExplicitWidth ? 'resolve' : '100%'),
                        dropdownAutoWidth: inCompactHeaderOrGroup,
                        placeholder: $el.data('placeholder'),
                        minimumResultsForSearch: $el.hasClass('select2') ? 0 : 7
                    };
                    if ($el.hasClass('form-select-sm')) {
                        opts.selectionCssClass = 'select2--small';
                        opts.dropdownCssClass = 'select2--small';
                    }
                    if ($modal.length) {
                        opts.dropdownParent = $modal;
                    }
                    $el.select2(opts);
                    $el.off('select2:select.nativeBridge select2:clear.nativeBridge')
                       .on('select2:select.nativeBridge select2:clear.nativeBridge', function() {
                           this.dispatchEvent(new Event('change', { bubbles: true }));
                       });
                });
            };
            setTimeout(function() { window.initStyledSelects(); }, 0);

            // Sync +/- toggle icons on collapsible filter cards and re-init hidden Select2 widths
            document.addEventListener('show.bs.collapse', function(e) {
                const icon = e.target.closest('.card')?.querySelector('.filter-toggle-icon, #filterToggleIcon');
                if (icon) { icon.classList.remove('fa-plus'); icon.classList.add('fa-minus'); }
            });
            document.addEventListener('shown.bs.collapse', function(e) {
                if (window.initStyledSelects) window.initStyledSelects(e.target);
            });

            // Line-item qty: on focus, keep 0 as 0 for Invoices/Bills (just select); auto-set 1 on Sales Orders/Purchase Returns
            document.addEventListener('focusin', function(e) {
                const el = e.target;
                if (!el || el.tagName !== 'INPUT') return;
                if (!el.classList.contains('item-qty') && !el.classList.contains('qty') && !el.classList.contains('vc-qty')) return;
                const p = (window.location.pathname || '').toLowerCase();
                if (p.indexOf('/invoices/') !== -1 || p.indexOf('/bills/') !== -1) {
                    setTimeout(function() { try { el.select(); } catch (err) {} }, 0);
                    return;
                }
                const val = parseFloat(el.value);
                if (el.value === '' || (!isNaN(val) && val === 0)) {
                    el.value = '1';
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                    setTimeout(function() { try { el.select(); } catch (err) {} }, 0);
                }
            });

            // After interactively selecting a product in line items, focus the qty field (instead of HSN)
            $(document).on('select2:select', 'select.product-select, select.vc-prod-select', function() {
                const row = this.closest('tr');
                if (!row) return;
                const qtyInput = row.querySelector('input.item-qty, input.qty, input.vc-qty');
                if (qtyInput) {
                    setTimeout(function() { qtyInput.focus(); }, 60);
                }
            });

            // Keep Tab order clean in line-item tables: skip HSN & readonly Amount inputs
            function applyLineItemTabOrder(root) {
                const scope = root || document;
                scope.querySelectorAll('#itemsBody input.item-hsn, #itemsBody input.hsn, #itemsBody input.item-amount, #itemsBody input.amount, #vcItemsBody input.vc-hsn, #vcItemsBody input.vc-amt').forEach(function(el) {
                    el.setAttribute('tabindex', '-1');
                });
            }
            applyLineItemTabOrder(document);
            ['itemsBody', 'vcItemsBody'].forEach(function(tbodyId) {
                const tbody = document.getElementById(tbodyId);
                if (tbody && window.MutationObserver) {
                    new MutationObserver(function() {
                        applyLineItemTabOrder(tbody.closest('table') || document);
                    }).observe(tbody, { childList: true });
                }
            });

            // On pressing Tab from Rate:
            // - Invoices & Sales Returns -> next row Product Selection + open dropdown
            // - Bills & Purchase Returns -> next row Description
            document.addEventListener('keydown', function(e) {
                if (e.key !== 'Tab' || e.shiftKey) return;
                const el = e.target;
                if (!el || el.tagName !== 'INPUT') return;
                if (!el.classList.contains('item-rate') && !el.classList.contains('rate') && !el.classList.contains('vc-rate')) return;

                const path = (window.location.pathname || '').toLowerCase();
                const isInvOrSr = path.indexOf('/invoices/') !== -1 || path.indexOf('/sales_returns/') !== -1;
                const isBillOrPr = path.indexOf('/bills/') !== -1 || path.indexOf('/vendor_credits/') !== -1;
                if (!isInvOrSr && !isBillOrPr) return;

                const row = el.closest('tr');
                if (!row) return;
                e.preventDefault();

                const findNextItemRow = function(r) {
                    let cur = r.nextElementSibling;
                    while (cur) {
                        if (cur.querySelector('.product-select, .vc-prod-select, .item-desc, .vc-desc')) {
                            return cur;
                        }
                        cur = cur.nextElementSibling;
                    }
                    return null;
                };

                let nextRow = findNextItemRow(row);
                if (!nextRow) {
                    const addBelowBtn = row.querySelector('.add-row-below-btn, .add-row-below, .vc-add-below');
                    if (addBelowBtn) {
                        addBelowBtn.click();
                    } else if (typeof window.addLineItem === 'function') {
                        window.addLineItem(false, row);
                    } else if (typeof window.addNewRow === 'function') {
                        window.addNewRow(null, row);
                    } else if (typeof window.addVcRow === 'function') {
                        window.addVcRow(null, row);
                    } else {
                        const globalAdd = document.querySelector('#addEmptyRowBtn, #btnAddVcItem');
                        if (globalAdd) globalAdd.click();
                    }
                    nextRow = findNextItemRow(row);
                }

                if (!nextRow) return;

                if (isInvOrSr) {
                    const nextProd = nextRow.querySelector('select.product-select');
                    if (nextProd) {
                        setTimeout(function() {
                            if (window.jQuery && jQuery(nextProd).data('select2')) {
                                jQuery(nextProd).select2('open');
                            } else {
                                nextProd.focus();
                            }
                        }, 50);
                    }
                } else if (isBillOrPr) {
                    const nextDesc = nextRow.querySelector('input.item-desc, input.vc-desc');
                    if (nextDesc) {
                        setTimeout(function() {
                            nextDesc.focus();
                            try { nextDesc.select(); } catch (err) {}
                        }, 50);
                    }
                }
            });

            // Global copy-to-clipboard button handler (.copy-tracking-btn)
            document.addEventListener('click', function(e) {
                const btn = e.target.closest('.copy-tracking-btn');
                if (!btn) return;
                const text = btn.getAttribute('data-copy') || '';
                if (!text) return;

                const showCopied = function() {
                    const origHtml = btn.innerHTML;
                    btn.innerHTML = '<i class="fas fa-check text-success"></i>';
                    setTimeout(function() { btn.innerHTML = origHtml; }, 1500);
                };

                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(text).then(showCopied).catch(function() {
                        fallbackCopyText(text, showCopied);
                    });
                } else {
                    fallbackCopyText(text, showCopied);
                }

                function fallbackCopyText(val, cb) {
                    const ta = document.createElement('textarea');
                    ta.value = val;
                    ta.style.position = 'fixed';
                    ta.style.opacity = '0';
                    document.body.appendChild(ta);
                    ta.select();
                    try { document.execCommand('copy'); } catch (err) {}
                    document.body.removeChild(ta);
                    cb();
                }
            });
            document.addEventListener('hide.bs.collapse', function(e) {
                const icon = e.target.closest('.card')?.querySelector('.filter-toggle-icon, #filterToggleIcon');
                if (icon) { icon.classList.remove('fa-minus'); icon.classList.add('fa-plus'); }
            });

            // Initialize Flatpickr for all date inputs (respecting min/max attributes)
            window.initDatePickers = function(root) {
                if (typeof flatpickr !== 'function') return;
                (root || document).querySelectorAll("input[type=date]").forEach(function(el) {
                    if (el._flatpickr) return;
                    const fpOpts = {
                        dateFormat: "Y-m-d", // Format for the backend
                        altInput: true,      // Create a visually distinct text input
                        altFormat: "d-m-Y",  // Display format (dd-mm-yyyy) for the user
                        allowInput: true
                    };
                    if (el.getAttribute('min')) fpOpts.minDate = el.getAttribute('min');
                    if (el.getAttribute('max')) fpOpts.maxDate = el.getAttribute('max');
                    flatpickr(el, fpOpts);
                });
            };
            window.initDatePickers(document);
        });

        // Global Back button behavior: go back to previous screen when navigated within the app
        document.addEventListener("click", function(e) {
            const backBtn = e.target.closest("a.btn");
            if (!backBtn) return;
            if (backBtn.hasAttribute("data-no-history-back") || backBtn.target === "_blank") return;
            const href = backBtn.getAttribute("href") || "";
            if (!href || href === "#" || href.startsWith("javascript:")) return;

            const hasBackIcon = !!backBtn.querySelector(".fa-arrow-left, .fa-chevron-left");
            const txt = (backBtn.textContent || "").trim().toLowerCase();
            const isBackText = txt === "back" || txt.startsWith("back to ");
            if (!hasBackIcon && !isBackText) return;

            const sameOriginRef = document.referrer && document.referrer.indexOf(window.location.origin) === 0;
            if (window.history.length > 1 && sameOriginRef && document.referrer !== window.location.href) {
                e.preventDefault();
                window.history.back();
            }
        });

        // Global client-side image compression for all <input type="file"> uploads
        window.compressImageFile = function(file, maxDim, quality) {
            maxDim = maxDim || 1600;
            quality = quality || 0.78;
            return new Promise(function(resolve) {
                if (!file || !/^image\/(jpeg|png|webp)$/i.test(file.type) || file.size <= 150 * 1024) {
                    return resolve(file);
                }
                const img = new Image();
                const url = URL.createObjectURL(file);
                img.onload = function() {
                    URL.revokeObjectURL(url);
                    let w = img.naturalWidth || img.width;
                    let h = img.naturalHeight || img.height;
                    if (!w || !h) return resolve(file);
                    if (w > maxDim || h > maxDim) {
                        if (w >= h) { h = Math.round(h * maxDim / w); w = maxDim; }
                        else { w = Math.round(w * maxDim / h); h = maxDim; }
                    }
                    const canvas = document.createElement('canvas');
                    canvas.width = w; canvas.height = h;
                    canvas.getContext('2d').drawImage(img, 0, 0, w, h);
                    const outType = file.type === 'image/webp' ? 'image/webp' : 'image/jpeg';
                    const outExt  = outType === 'image/webp' ? '.webp' : '.jpg';
                    canvas.toBlob(function(blob) {
                        if (!blob || blob.size >= file.size) return resolve(file);
                        const newName = file.name.replace(/\.[^.]+$/, '') + outExt;
                        resolve(new File([blob], newName, { type: outType, lastModified: Date.now() }));
                    }, outType, quality);
                };
                img.onerror = function() { URL.revokeObjectURL(url); resolve(file); };
                img.src = url;
            });
        };

        document.addEventListener('change', async function(e) {
            const inp = e.target;
            if (!inp || inp.tagName !== 'INPUT' || inp.type !== 'file') return;
            if (inp.dataset.compressing === '1' || !inp.files || !inp.files.length) return;
            const hasCompressible = Array.from(inp.files).some(f => /^image\/(jpeg|png|webp)$/i.test(f.type) && f.size > 150 * 1024);
            if (!hasCompressible) return;

            const dt = new DataTransfer();
            for (const f of inp.files) {
                dt.items.add(await window.compressImageFile(f));
            }
            inp.dataset.compressing = '1';
            inp.files = dt.files;
            delete inp.dataset.compressing;
        }, true);

        // Global Save / Update Loader on POST form submissions across all pages
        (function() {
            const loaderEl = document.createElement('div');
            loaderEl.id = 'globalSaveLoader';
            loaderEl.setAttribute('aria-live', 'polite');
            loaderEl.style.cssText = 'position:fixed;inset:0;z-index:99999;background:rgba(15,23,42,0.45);backdrop-filter:blur(2px);display:none;align-items:center;justify-content:center;padding:16px;';
            loaderEl.innerHTML = '<div class="bg-white rounded-4 shadow-lg px-4 py-3 text-center" style="min-width:220px;max-width:90vw;">' +
                '<div class="spinner-border text-primary mb-2" role="status" style="width:2.2rem;height:2.2rem;"></div>' +
                '<div id="globalSaveLoaderText" class="fw-bold text-dark small">Saving data, please wait...</div>' +
                '</div>';
            document.body.appendChild(loaderEl);

            window.showGlobalLoader = function(msg) {
                const txt = document.getElementById('globalSaveLoaderText');
                if (txt) txt.textContent = msg || 'Saving data, please wait...';
                loaderEl.style.display = 'flex';
            };
            window.hideGlobalLoader = function() {
                loaderEl.style.display = 'none';
                document.querySelectorAll('form[data-submitting="1"]').forEach(f => {
                    delete f.dataset.submitting;
                    f.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(btn => {
                        btn.disabled = false;
                    });
                });
            };

            document.addEventListener('submit', function(e) {
                if (e.defaultPrevented) return;
                const form = e.target;
                if (!form || form.tagName !== 'FORM') return;
                if ((form.method || '').toLowerCase() !== 'post') return;
                if (form.target === '_blank' || form.hasAttribute('data-no-loader')) return;

                if (form.dataset.submitting === '1') {
                    e.preventDefault();
                    return;
                }
                form.dataset.submitting = '1';

                const isUpdate = (form.action || '').toLowerCase().indexOf('update') !== -1;
                window.showGlobalLoader(isUpdate ? 'Updating data, please wait...' : 'Saving data, please wait...');

                setTimeout(function() {
                    form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(btn => {
                        btn.disabled = true;
                    });
                }, 0);
            });

            window.addEventListener('pageshow', function() {
                window.hideGlobalLoader();
            });
        })();
    </script>
    <?= $this->renderSection('scripts') ?>
    <!-- Line Item Drag & Drop Reordering -->
    <script src="<?= base_url('assets/js/line-item-dnd.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/line-item-dnd.js') ?>"></script>
    <!-- List UI Enhancements -->
    <script src="<?= base_url('assets/js/list-ui.js') ?>"></script>

    <!-- Global Send Payment Advice Preview & Email Modal -->
    <div class="modal fade" id="erpManualPaymentAdviceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-fullscreen-md-down modal-dialog-centered">
            <form id="erpManualAdviceForm" action="" method="post" class="modal-content">
                <?= csrf_field() ?>
                <div class="modal-header bg-primary text-white py-2">
                    <h5 class="modal-title fs-6 fw-bold"><i class="fas fa-envelope me-2"></i>Payment Advice Email &amp; PDF Preview</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="row g-3">
                        <div class="col-lg-5">
                            <div class="small text-muted mb-2">
                                Payment: <strong id="erpAdvicePayNo" class="text-dark"></strong> &middot; Vendor: <strong id="erpAdviceVendorName" class="text-dark"></strong>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold mb-1">To (Recipient Email) <span class="text-danger">*</span></label>
                                <input type="email" name="recipient_email" id="erpAdviceEmailInput" class="form-control form-control-sm" placeholder="vendor@example.com" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold mb-1">Email Subject <span class="text-danger">*</span></label>
                                <input type="text" name="email_subject" id="erpAdviceSubjectInput" class="form-control form-control-sm" required>
                            </div>
                            <div class="mb-0">
                                <label class="form-label small fw-semibold mb-1">Email Content <span class="text-danger">*</span></label>
                                <textarea name="email_body" id="erpAdviceBodyInput" rows="10" class="form-control form-control-sm" required></textarea>
                                <div class="form-text small">The Payment Advice PDF shown on the right will be attached automatically.</div>
                            </div>
                        </div>
                        <div class="col-lg-7">
                            <div class="small fw-semibold text-muted mb-1"><i class="fas fa-file-pdf text-danger me-1"></i>Payment Advice PDF Template Preview</div>
                            <div class="border rounded bg-light" style="height: 430px; overflow: hidden;">
                                <iframe id="erpAdvicePreviewFrame" src="about:blank" class="w-100 h-100 border-0 d-block bg-white"></iframe>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer flex-wrap gap-2">
                    <a href="#" id="erpAdviceDownloadBtn" class="btn btn-outline-danger me-auto" download>
                        <i class="fas fa-file-pdf me-1"></i> Download PDF
                    </a>
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane me-1"></i> Send Payment Advice PDF
                    </button>
                </div>
            </form>
        </div>
    </div>
    <script>
        (function() {
            const modalEl = document.getElementById('erpManualPaymentAdviceModal');
            const frameEl = document.getElementById('erpAdvicePreviewFrame');
            if (modalEl && frameEl) {
                modalEl.addEventListener('hidden.bs.modal', function() {
                    frameEl.src = 'about:blank';
                });
            }
        })();

        window.openSendPaymentAdviceModal = function(paymentId, paymentNo, vendorName, vendorEmail) {
            const modalEl   = document.getElementById('erpManualPaymentAdviceModal');
            const form      = document.getElementById('erpManualAdviceForm');
            const noEl      = document.getElementById('erpAdvicePayNo');
            const vendEl    = document.getElementById('erpAdviceVendorName');
            const emailEl   = document.getElementById('erpAdviceEmailInput');
            const subjEl    = document.getElementById('erpAdviceSubjectInput');
            const bodyEl    = document.getElementById('erpAdviceBodyInput');
            const frameEl   = document.getElementById('erpAdvicePreviewFrame');
            const dlBtn     = document.getElementById('erpAdviceDownloadBtn');
            if (!modalEl || !form) return;

            form.action = '<?= site_url('bills/send-payment-advice/') ?>' + paymentId;
            if (dlBtn) dlBtn.href = '<?= site_url('bills/preview-payment-advice/') ?>' + paymentId + '?download=1';
            if (noEl) noEl.textContent = paymentNo || ('#' + paymentId);
            if (vendEl) vendEl.textContent = vendorName || 'Vendor';
            if (emailEl) emailEl.value = vendorEmail || '';
            if (subjEl) subjEl.value = 'Payment Advice - ' + (paymentNo || ('#' + paymentId));
            if (bodyEl) bodyEl.value = 'Loading email content...';
            if (frameEl) frameEl.src = '<?= site_url('bills/preview-payment-advice/') ?>' + paymentId;

            bootstrap.Modal.getOrCreateInstance(modalEl).show();

            fetch('<?= site_url('bills/advice-preview-data/') ?>' + paymentId)
                .then(r => r.json())
                .then(data => {
                    if (noEl && data.payment_number) noEl.textContent = data.payment_number;
                    if (vendEl && data.vendor_name) vendEl.textContent = data.vendor_name;
                    if (emailEl && !emailEl.value && data.vendor_email) emailEl.value = data.vendor_email;
                    if (subjEl && data.subject) subjEl.value = data.subject;
                    if (bodyEl && data.body) bodyEl.value = data.body;
                })
                .catch(() => {});
        };
    </script>

    <!-- Global Print Preview Modal (Bills, Invoices, Sales Returns, Purchase Returns) -->
    <div class="modal fade" id="erpPrintPreviewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-fullscreen-md-down modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header py-2 bg-light flex-wrap gap-2">
                    <h5 class="modal-title fs-6 fw-bold"><i class="fas fa-print text-primary me-2"></i><span id="erpPrintModalTitle">Print Preview</span></h5>
                    <div class="d-flex align-items-center flex-wrap gap-2 ms-auto">
                        <a href="#" id="erpPrintDownloadBtn" class="btn btn-sm btn-outline-secondary" download>
                            <i class="fas fa-download me-1"></i> Download
                        </a>
                        <button type="button" id="erpPrintShareBtn" class="btn btn-sm btn-success d-inline-flex d-lg-none align-items-center">
                            <i class="fas fa-share-alt me-1"></i> Share
                        </button>
                        <button type="button" id="erpPrintNowBtn" class="btn btn-sm btn-primary">
                            <i class="fas fa-print me-1"></i> Print
                        </button>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                </div>
                <div class="modal-body p-0 position-relative bg-secondary-subtle" style="height: 80vh; min-height: 65vh;">
                    <div id="erpPrintLoading" class="position-absolute top-50 start-50 translate-middle text-center">
                        <div class="spinner-border text-primary" role="status"></div>
                        <div class="small text-muted mt-2">Loading document...</div>
                    </div>
                    <iframe id="erpPrintIframe" src="about:blank" class="w-100 h-100 border-0 d-block bg-white" style="position: relative; z-index: 1;"></iframe>
                </div>
            </div>
        </div>
    </div>
    <script>
        (function() {
            const modalEl = document.getElementById('erpPrintPreviewModal');
            const iframe = document.getElementById('erpPrintIframe');
            const loading = document.getElementById('erpPrintLoading');
            const titleEl = document.getElementById('erpPrintModalTitle');
            const dlBtn = document.getElementById('erpPrintDownloadBtn');
            const shareBtn = document.getElementById('erpPrintShareBtn');
            const printBtn = document.getElementById('erpPrintNowBtn');
            if (!modalEl || !iframe) return;

            window.erpSharePdf = async function(pdfUrl, docTitle, btn) {
                if (!pdfUrl || pdfUrl === '#') return;
                const title = (docTitle || 'Document').trim();
                const origHtml = btn ? btn.innerHTML : null;
                if (btn) {
                    btn.disabled = true;
                    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Preparing PDF...';
                }
                try {
                    const absUrl = new URL(pdfUrl, window.location.origin).href;
                    const resp = await fetch(absUrl, { credentials: 'same-origin' });
                    if (!resp.ok) throw new Error('PDF fetch failed: ' + resp.status);
                    const blob = await resp.blob();
                    let pdfName = '';
                    const cd = resp.headers.get('Content-Disposition') || '';
                    const mUtf = cd.match(/filename\*=UTF-8''([^;]+)/i);
                    const mPlain = cd.match(/filename="?([^";]+)"?/i);
                    if (mUtf && mUtf[1]) {
                        pdfName = decodeURIComponent(mUtf[1].trim());
                    } else if (mPlain && mPlain[1]) {
                        pdfName = mPlain[1].trim();
                    }
                    if (!pdfName) {
                        const safeName = title.replace(/[^a-zA-Z0-9_-]+/g, '_').replace(/^_+|_+$/g, '') || 'document';
                        pdfName = safeName + '.pdf';
                    } else if (!/\.pdf$/i.test(pdfName)) {
                        pdfName += '.pdf';
                    }
                    const file = new File([blob], pdfName, { type: blob.type || 'application/pdf' });

                    if (navigator.share && (!navigator.canShare || navigator.canShare({ files: [file] }))) {
                        try {
                            await navigator.share({ title: pdfName.replace(/\.pdf$/i, ''), files: [file] });
                            return;
                        } catch (shareErr) {
                            if (shareErr && shareErr.name === 'AbortError') return;
                            // Mobile browsers expire user-gesture during slow PDF generation -> show one-tap Share modal with ready File
                            if (typeof window.showReadyPdfShare === 'function') {
                                window.showReadyPdfShare(file, pdfName, absUrl);
                                return;
                            }
                        }
                    }

                    if (navigator.share) {
                        try {
                            await navigator.share({ title: pdfName.replace(/\.pdf$/i, ''), url: absUrl });
                            return;
                        } catch (urlErr) {
                            if (urlErr && urlErr.name === 'AbortError') return;
                        }
                    }

                    // Fallback: trigger direct file download
                    const objUrl = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = objUrl;
                    a.download = pdfName;
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    setTimeout(() => URL.revokeObjectURL(objUrl), 5000);
                } catch (err) {
                    if (!err || err.name !== 'AbortError') {
                        window.location.href = pdfUrl;
                    }
                } finally {
                    if (btn && origHtml !== null) {
                        btn.disabled = false;
                        btn.innerHTML = origHtml;
                    }
                }
            };

            window.showReadyPdfShare = function(file, pdfName, fallbackUrl) {
                const pickerEl = document.getElementById('erpInvoiceShareModal');
                const readyBox = document.getElementById('erpReadyShareBox');
                const readyBtn = document.getElementById('erpReadyShareTapBtn');
                const readyName = document.getElementById('erpReadyShareName');
                if (!pickerEl || !readyBox || !readyBtn) return;
                if (readyName) readyName.textContent = pdfName;
                readyBox.classList.remove('d-none');
                readyBtn.onclick = function() {
                    if (navigator.share) {
                        navigator.share({ title: pdfName.replace(/\.pdf$/i, ''), files: [file] })
                            .then(() => {
                                readyBox.classList.add('d-none');
                                bootstrap.Modal.getOrCreateInstance(pickerEl).hide();
                            })
                            .catch(err => {
                                if (err && err.name !== 'AbortError') {
                                    window.location.href = fallbackUrl;
                                }
                            });
                    } else {
                        window.location.href = fallbackUrl;
                    }
                };
                bootstrap.Modal.getOrCreateInstance(pickerEl).show();
            };

            if (shareBtn) {
                shareBtn.addEventListener('click', function() {
                    const url = (dlBtn && dlBtn.getAttribute('href')) || iframe.src;
                    if (url && url.indexOf('/invoices/print/') !== -1) {
                        window.openInvoiceSharePicker(url, titleEl ? titleEl.textContent : 'Invoice PDF', shareBtn);
                        return;
                    }
                    window.erpSharePdf(url, titleEl ? titleEl.textContent : 'Document PDF', shareBtn);
                });
            }

            window.openInvoiceSharePicker = function(baseUrl, docTitle, triggerBtn) {
                const pickerEl = document.getElementById('erpInvoiceShareModal');
                if (!pickerEl) {
                    window.erpSharePdf(baseUrl, docTitle, triggerBtn);
                    return;
                }
                const cleanBase = baseUrl.split('?')[0];
                pickerEl.dataset.baseUrl = cleanBase;
                pickerEl.dataset.docTitle = docTitle || 'Invoice PDF';
                const errEl = document.getElementById('erpInvShareErr');
                if (errEl) errEl.classList.add('d-none');
                const readyBox = document.getElementById('erpReadyShareBox');
                if (readyBox) readyBox.classList.add('d-none');
                const chkOrig = document.getElementById('erpInvShareOriginal');
                const chkTrans = document.getElementById('erpInvShareTransporter');
                const chkEwb = document.getElementById('erpInvShareEwaybill');
                if (chkOrig) chkOrig.checked = true;
                if (chkTrans) chkTrans.checked = true;
                if (chkEwb) chkEwb.checked = true;
                // Close parent preview modal if open so backdrop never blocks clicks on mobile
                const previewModal = document.getElementById('erpPrintPreviewModal');
                if (previewModal && previewModal.classList.contains('show')) {
                    bootstrap.Modal.getOrCreateInstance(previewModal).hide();
                }
                setTimeout(() => {
                    bootstrap.Modal.getOrCreateInstance(pickerEl).show();
                }, (previewModal && previewModal.classList.contains('show')) ? 180 : 0);
            };

            // Event delegation so the listener always works even though #erpInvoiceShareModal markup appears below this script
            document.addEventListener('click', function(e) {
                const confirmInvShareBtn = e.target.closest('#erpInvoiceShareConfirmBtn');
                if (!confirmInvShareBtn) return;
                const pickerEl = document.getElementById('erpInvoiceShareModal');
                if (!pickerEl) return;
                const orig = document.getElementById('erpInvShareOriginal')?.checked ? '1' : '0';
                const trans = document.getElementById('erpInvShareTransporter')?.checked ? '1' : '0';
                const ewb = document.getElementById('erpInvShareEwaybill')?.checked ? '1' : '0';
                const errEl = document.getElementById('erpInvShareErr');
                if (orig === '0' && trans === '0' && ewb === '0') {
                    if (errEl) errEl.classList.remove('d-none');
                    return;
                }
                if (errEl) errEl.classList.add('d-none');
                const base = pickerEl.dataset.baseUrl || '';
                const title = pickerEl.dataset.docTitle || 'Invoice PDF';
                const finalUrl = `${base}?pdf=1&original=${orig}&transporter=${trans}&ewaybill=${ewb}&download=1`;
                window.erpSharePdf(finalUrl, title, confirmInvShareBtn);
            });

            // Also add a mobile/tablet Share button next to standalone PDF / Print links
            function attachPdfShareButtons(root) {
                if (!root || !root.querySelectorAll) return;
                const selector = 'a.erp-print-modal, a[href*="/bills/print/"], a[href*="/invoices/print/"], a[href*="/sales_returns/print/"], a[href*="/vendor_credits/print/"], a[href*="/bills/preview-payment-advice/"], a[href*="pdf=1"], a[href*="download-pdf"]';
                root.querySelectorAll(selector).forEach(function(link) {
                    if (link.closest('#erpPrintPreviewModal') || link.dataset.erpShareAttached === '1') return;
                    if (link.closest('nav.app-header, aside.app-sidebar')) return;
                    const href = link.getAttribute('href');
                    if (!href || href === '#') return;
                    link.dataset.erpShareAttached = '1';

                    const sBtn = document.createElement('button');
                    sBtn.type = 'button';
                    sBtn.className = 'btn btn-sm btn-success d-inline-flex d-lg-none align-items-center erp-mobile-pdf-share-btn';
                    sBtn.title = 'Share PDF';
                    sBtn.innerHTML = '<i class="fas fa-share-alt me-1"></i> Share';
                    sBtn.addEventListener('click', function(ev) {
                        ev.preventDefault();
                        ev.stopPropagation();
                        const isInv = href.indexOf('/invoices/print/') !== -1;
                        const docTitle = link.getAttribute('title') || (link.textContent || 'Document').trim() || 'Document PDF';
                        if (isInv) {
                            window.openInvoiceSharePicker(href, docTitle, sBtn);
                            return;
                        }
                        const dlUrl = href + (href.indexOf('?') === -1 ? '?' : '&') + 'download=1';
                        window.erpSharePdf(dlUrl, docTitle, sBtn);
                    });
                    link.insertAdjacentElement('afterend', sBtn);
                });
            }

            document.addEventListener('DOMContentLoaded', function() {
                attachPdfShareButtons(document.body);
                const obs = new MutationObserver(function(muts) {
                    muts.forEach(function(m) {
                        m.addedNodes.forEach(function(n) {
                            if (n.nodeType === 1) attachPdfShareButtons(n);
                        });
                    });
                });
                obs.observe(document.body, { childList: true, subtree: true });
            });

            iframe.addEventListener('load', function() {
                if (loading) loading.style.display = 'none';
            });

            if (printBtn) {
                printBtn.addEventListener('click', function() {
                    try {
                        if (typeof iframe.contentWindow.printIframePdf === 'function') {
                            iframe.contentWindow.printIframePdf();
                        } else {
                            iframe.contentWindow.focus();
                            iframe.contentWindow.print();
                        }
                    } catch (err) {
                        window.open(iframe.src, '_blank');
                    }
                });
            }

            modalEl.addEventListener('hidden.bs.modal', function() {
                iframe.src = 'about:blank';
            });

            document.addEventListener('click', function(e) {
                const link = e.target.closest('a.erp-print-modal, a[href*="/bills/print/"], a[href*="/invoices/print/"], a[href*="/sales_returns/print/"], a[href*="/vendor_credits/print/"], a[href*="/bills/preview-payment-advice/"]');
                if (!link || link.closest('#erpPrintPreviewModal')) return;
                const href = link.getAttribute('href');
                if (!href || href === '#') return;

                e.preventDefault();
                if (loading) loading.style.display = 'block';
                if (titleEl) {
                    if (href.indexOf('/bills/print/') !== -1) titleEl.textContent = 'Purchase Bill Print Preview';
                    else if (href.indexOf('/invoices/print/') !== -1) titleEl.textContent = 'Invoice Print Preview';
                    else if (href.indexOf('/sales_returns/print/') !== -1) titleEl.textContent = 'Sales Return Print Preview';
                    else if (href.indexOf('/vendor_credits/print/') !== -1) titleEl.textContent = 'Purchase Return Print Preview';
                    else if (href.indexOf('/bills/preview-payment-advice/') !== -1) titleEl.textContent = 'Payment Advice PDF';
                    else titleEl.textContent = 'Print Preview';
                }
                const isInv = href.indexOf('/invoices/print/') !== -1;

                if (dlBtn) {
                    dlBtn.href = isInv
                        ? href + (href.indexOf('?') === -1 ? '?' : '&') + 'pdf=1&original=1&transporter=1&ewaybill=1&download=1'
                        : href + (href.indexOf('?') === -1 ? '?' : '&') + 'download=1';
                }
                iframe.src = href;
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            });
        })();
    </script>

    <!-- Invoice Share Document Picker Modal -->
    <div class="modal fade" id="erpInvoiceShareModal" tabindex="-1" aria-hidden="true" style="z-index: 1080;">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content shadow border-0">
                <div class="modal-header bg-success text-white py-2">
                    <h6 class="modal-title fw-bold mb-0"><i class="fas fa-share-alt me-2"></i>Select Documents to Share</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="small text-muted mb-2">Choose which copies/documents to include in the shared PDF:</div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="erpInvShareOriginal" checked>
                        <label class="form-check-label fw-semibold" for="erpInvShareOriginal">Original for Recipient (Invoice)</label>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="erpInvShareTransporter" checked>
                        <label class="form-check-label fw-semibold" for="erpInvShareTransporter">Duplicate for Transporter</label>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="erpInvShareEwaybill" checked>
                        <label class="form-check-label fw-semibold" for="erpInvShareEwaybill">e-Way Bill</label>
                    </div>
                    <div id="erpInvShareErr" class="text-danger small fw-semibold d-none mt-2">
                        Please select at least one document to share.
                    </div>
                    <div id="erpReadyShareBox" class="alert alert-success py-2 px-2 mt-3 mb-0 d-none">
                        <div class="small fw-semibold mb-1"><i class="fas fa-check-circle me-1"></i>PDF ready: <span id="erpReadyShareName"></span></div>
                        <button type="button" id="erpReadyShareTapBtn" class="btn btn-sm btn-success w-100 fw-semibold">
                            <i class="fas fa-paper-plane me-1"></i> Tap to Share PDF
                        </button>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-sm btn-success fw-semibold" id="erpInvoiceShareConfirmBtn">
                        <i class="fas fa-share-alt me-1"></i> Share PDF
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Global Association-Check Delete Confirmation Modal -->
    <div class="modal fade" id="erpDeleteConfirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="erpDeleteConfirmForm" action="" method="post" class="modal-content">
                <?= csrf_field() ?>
                <div class="modal-header bg-danger text-white py-2">
                    <h5 class="modal-title fs-6 fw-bold"><i class="fas fa-exclamation-triangle me-2"></i><span id="erpDeleteModalTitle">Confirm Delete</span></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3">
                    <div id="erpDeleteLoading" class="text-center py-3">
                        <div class="spinner-border spinner-border-sm text-danger me-2"></div>
                        <span class="small text-muted">Checking associated records...</span>
                    </div>
                    <div id="erpDeleteContent" class="d-none">
                        <p id="erpDeleteMessage" class="mb-2 fw-semibold"></p>
                        <div id="erpDeleteAssociations" class="list-group list-group-flush small mb-0"></div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="erpDeleteConfirmSubmitBtn" class="btn btn-danger btn-sm" disabled>
                        <i class="fas fa-trash me-1"></i> Confirm &amp; Delete
                    </button>
                </div>
            </form>
        </div>
    </div>
    <script>
        (function() {
            const delModal = document.getElementById('erpDeleteConfirmModal');
            const delForm  = document.getElementById('erpDeleteConfirmForm');
            const titleEl  = document.getElementById('erpDeleteModalTitle');
            const loadEl   = document.getElementById('erpDeleteLoading');
            const contEl   = document.getElementById('erpDeleteContent');
            const msgEl    = document.getElementById('erpDeleteMessage');
            const assocEl  = document.getElementById('erpDeleteAssociations');
            const submitEl = document.getElementById('erpDeleteConfirmSubmitBtn');
            const esc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));

            document.addEventListener('click', function(e) {
                const btn = e.target.closest('button[data-erp-delete-check]');
                if (!btn || !delModal || !delForm) return;
                e.preventDefault();

                const checkUrl = btn.getAttribute('data-erp-delete-check');
                const delUrl   = btn.getAttribute('data-erp-delete-url');
                delForm.action = delUrl || '';
                if (titleEl) titleEl.textContent = 'Checking Associations...';
                if (loadEl) loadEl.classList.remove('d-none');
                if (contEl) contEl.classList.add('d-none');
                if (assocEl) assocEl.innerHTML = '';
                if (submitEl) submitEl.disabled = true;

                bootstrap.Modal.getOrCreateInstance(delModal).show();

                fetch(checkUrl)
                    .then(r => r.json())
                    .then(data => {
                        if (loadEl) loadEl.classList.add('d-none');
                        if (contEl) contEl.classList.remove('d-none');
                        if (titleEl && data.title) titleEl.textContent = data.title;
                        if (msgEl) {
                            msgEl.textContent = data.message || 'Confirm deletion?';
                            msgEl.className = 'mb-2 fw-semibold ' + (data.can_delete ? 'text-dark' : 'text-danger');
                        }
                        const assocs = data.associations || [];
                        if (assocEl) {
                            assocEl.innerHTML = assocs.length
                                ? assocs.map(a => `<div class="list-group-item px-2 py-2 ${a.blocking ? 'list-group-item-danger' : 'list-group-item-warning'}">
                                    <div class="fw-bold">${a.blocking ? '<i class="fas fa-ban me-1"></i>' : '<i class="fas fa-link me-1"></i>'}${esc(a.label)}</div>
                                    <div class="small">${esc(a.detail)}</div>
                                </div>`).join('')
                                : '<div class="list-group-item px-2 py-2 text-success"><i class="fas fa-check-circle me-1"></i>No blocking associations found.</div>';
                        }
                        if (submitEl) submitEl.disabled = !data.can_delete;
                    })
                    .catch(() => {
                        if (loadEl) loadEl.classList.add('d-none');
                        if (contEl) contEl.classList.remove('d-none');
                        if (msgEl) msgEl.textContent = 'Unable to verify associations. Please try again.';
                        if (submitEl) submitEl.disabled = true;
                    });
            });
        })();

        // Navigate between line-item fields: ArrowUp/ArrowDown (same column), ArrowLeft/ArrowRight (next/prev focus)
        document.addEventListener('keydown', function(e) {
            const isVert = (e.key === 'ArrowUp' || e.key === 'ArrowDown');
            const isHorz = (e.key === 'ArrowLeft' || e.key === 'ArrowRight');
            if (!isVert && !isHorz) return;
            if (document.querySelector('.select2-container--open')) return;

            const el = e.target.closest('input, textarea, select, .select2-selection[tabindex]');
            if (!el || el.disabled || el.readOnly) return;
            const tbody = el.closest('tbody');
            if (!tbody) return;

            if (isHorz) {
                const isInItemsTable = Boolean(tbody.querySelector('[name^="items["], input.item-qty, input.vc-qty'));
                if (!isInItemsTable) return;

                if (el.tagName !== 'SELECT' && !el.classList.contains('select2-selection') && typeof el.selectionStart === 'number') {
                    const valLen = (el.value || '').length;
                    const allSelected = (el.selectionStart === 0 && el.selectionEnd === valLen);
                    if (!allSelected) {
                        if (e.key === 'ArrowLeft' && el.selectionStart > 0) return;
                        if (e.key === 'ArrowRight' && el.selectionEnd < valLen) return;
                    }
                }

                const focusables = Array.from(tbody.querySelectorAll(
                    'input:not([type="hidden"]):not([disabled]):not([readonly]), textarea:not([disabled]):not([readonly]), select:not([disabled]), .select2-selection[tabindex]'
                )).filter(function(node) {
                    if (node.tagName === 'SELECT' && node.classList.contains('select2-hidden-accessible')) return false;
                    return node.offsetParent !== null;
                });

                const idx = focusables.indexOf(el);
                if (idx === -1) return;
                const nextIdx = e.key === 'ArrowRight' ? idx + 1 : idx - 1;
                if (nextIdx >= 0 && nextIdx < focusables.length) {
                    e.preventDefault();
                    const target = focusables[nextIdx];
                    target.focus();
                    if (typeof target.select === 'function' && target.tagName !== 'SELECT') {
                        target.select();
                    }
                }
                return;
            }

            const name = el.getAttribute('name') || '';
            const m = name.match(/^items\[\d+\]\[([^\]]+)\]/);
            if (!m && !el.classList.contains('item-qty') && !el.classList.contains('vc-qty')) return;

            let selector = m
                ? '[name^="items["][name$="[' + CSS.escape(m[1]) + ']"]'
                : 'input.item-qty, input.vc-qty';

            const peers = Array.from(tbody.querySelectorAll(selector)).filter(function(node) {
                return !node.disabled && !node.readOnly && node.offsetParent !== null;
            });
            const idx = peers.indexOf(el);
            if (idx === -1) return;

            const nextIdx = e.key === 'ArrowDown' ? idx + 1 : idx - 1;
            e.preventDefault();
            if (nextIdx >= 0 && nextIdx < peers.length) {
                const target = peers[nextIdx];
                target.focus();
                if (typeof target.select === 'function' && target.tagName !== 'SELECT') {
                    target.select();
                }
            }
        });
    </script>

    <?php $isMobileDevice = service('request')->getUserAgent()->isMobile(); ?>
    <!-- Global Full-Size Image Viewer Modal -->
    <div class="modal fade" id="globalImageViewerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg bg-dark text-white">
                <div class="modal-header border-secondary py-2">
                    <h6 class="modal-title fw-bold mb-0 text-truncate" id="globalImageViewerTitle">
                        <i class="fas fa-image me-2 text-info"></i><span>Image Preview</span>
                    </h6>
                    <div class="d-flex align-items-center gap-2 ms-auto">
                        <button type="button" id="globalImageRotateBtn" class="btn btn-sm btn-outline-light" title="Rotate Image">
                            <i class="fas fa-redo"></i>
                        </button>
                        <button type="button" id="globalImageWhatsAppBtn" class="btn btn-sm btn-success" title="Share via WhatsApp">
                            <i class="fab fa-whatsapp"></i>
                        </button>
                        <?php if ($isMobileDevice): ?>
                            <button type="button" id="globalImageShareBtn" class="btn btn-sm btn-outline-info" title="Share">
                                <i class="fas fa-share-alt me-1"></i> Share
                            </button>
                        <?php endif; ?>
                        <a href="#" id="globalImageDownloadBtn" download class="btn btn-sm btn-outline-light" title="Download Image">
                            <i class="fas fa-download me-1"></i> Download
                        </a>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                </div>
                <div class="modal-body d-flex align-items-center justify-content-center p-2 p-md-3" style="background:#111; min-height: 55vh; max-height: 82vh; overflow: auto;">
                    <img id="globalImageViewerImg" src="" alt="Preview" class="img-fluid rounded shadow" style="max-height: 75vh; object-fit: contain; transition: transform 0.2s ease;">
                </div>
            </div>
        </div>
    </div>
    <script>
    (function() {
        var modalEl = document.getElementById('globalImageViewerModal');
        var imgEl   = document.getElementById('globalImageViewerImg');
        var titleEl = document.getElementById('globalImageViewerTitle');
        var dlEl    = document.getElementById('globalImageDownloadBtn');
        var shareBtn = document.getElementById('globalImageShareBtn');
        var waBtn    = document.getElementById('globalImageWhatsAppBtn');
        var rotateBtn = document.getElementById('globalImageRotateBtn');
        var currentImgUrl = '';
        var currentImgTitle = 'Image';
        var currentRotation = 0;

        function applyRotation() {
            if (!imgEl) return;
            imgEl.style.transform = currentRotation ? ('rotate(' + currentRotation + 'deg)') : '';
        }

        window.openImageViewerModal = function(src, title) {
            if (!src || !modalEl || !imgEl) return;
            currentImgUrl = src;
            currentImgTitle = title || 'Image Preview';
            currentRotation = 0;
            applyRotation();
            imgEl.src = src;
            if (titleEl) {
                var sp = titleEl.querySelector('span');
                if (sp) sp.textContent = currentImgTitle;
            }
            if (dlEl) dlEl.href = src;
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        };

        document.addEventListener('click', function(e) {
            var trigger = e.target.closest('.erp-img-view');
            if (!trigger) return;
            var src = trigger.getAttribute('data-img-src') || trigger.getAttribute('href') || '';
            if (!src || src === '#') return;
            e.preventDefault();
            var title = trigger.getAttribute('data-img-title') || trigger.getAttribute('title') || 'Image Preview';
            window.openImageViewerModal(src, title);
        });

        if (modalEl) {
            modalEl.addEventListener('hidden.bs.modal', function() {
                currentRotation = 0;
                applyRotation();
                if (imgEl) imgEl.src = '';
            });
        }

        if (rotateBtn) {
            rotateBtn.addEventListener('click', function() {
                currentRotation = (currentRotation + 90) % 360;
                applyRotation();
            });
        }

        if (waBtn) {
            waBtn.addEventListener('click', async function() {
                if (!currentImgUrl) return;
                var absUrl = currentImgUrl;
                try { absUrl = new URL(currentImgUrl, window.location.origin).href; } catch (e) {}
                if (navigator.share) {
                    try {
                        var resp = await fetch(absUrl);
                        var blob = await resp.blob();
                        var rawName = absUrl.split('/').pop().split('?')[0] || 'image.jpg';
                        var file = new File([blob], rawName, { type: blob.type || 'image/jpeg' });
                        if (navigator.canShare && navigator.canShare({ files: [file] })) {
                            await navigator.share({ files: [file], title: currentImgTitle });
                            return;
                        }
                    } catch (err) {
                        if (err && err.name === 'AbortError') return;
                    }
                }
                var waUrl = 'https://wa.me/?text=' + encodeURIComponent((currentImgTitle ? currentImgTitle + '\n' : '') + absUrl);
                window.open(waUrl, '_blank', 'noopener,noreferrer');
            });
        }

        if (shareBtn) {
            if (!navigator.share) {
                shareBtn.classList.add('d-none');
            } else {
                shareBtn.addEventListener('click', async function() {
                    if (!currentImgUrl) return;
                    try {
                        var resp = await fetch(currentImgUrl);
                        var blob = await resp.blob();
                        var rawName = currentImgUrl.split('/').pop().split('?')[0] || 'image.jpg';
                        var file = new File([blob], rawName, { type: blob.type || 'image/jpeg' });
                        if (navigator.canShare && navigator.canShare({ files: [file] })) {
                            await navigator.share({ files: [file], title: currentImgTitle });
                            return;
                        }
                    } catch (err) {}
                    try {
                        await navigator.share({ title: currentImgTitle, url: currentImgUrl });
                    } catch (err) {}
                });
            }
        }
    })();
    </script>
    <script>
    (function() {
        function syncInvTransportModal(modalEl) {
            if (!modalEl) return;
            var typeEl = modalEl.querySelector('.inv-tr-type');
            if (!typeEl) return;
            var tType = typeEl.value;
            modalEl.querySelectorAll('.inv-tr-selected').forEach(function(el) {
                el.classList.toggle('d-none', !tType);
            });
            modalEl.querySelectorAll('.inv-tr-only').forEach(function(el) {
                el.classList.toggle('d-none', tType !== 'Transport');
            });
            var wbWrap = modalEl.querySelector('.inv-tr-wb-wrap');
            var remWrap = modalEl.querySelector('.inv-tr-remarks-wrap');
            var wbNo = modalEl.querySelector('.inv-tr-wb-no');
            var wbDate = modalEl.querySelector('.inv-tr-wb-date');
            if (tType === 'Transport') {
                if (wbWrap) wbWrap.classList.remove('d-none');
                if (remWrap) remWrap.classList.add('d-none');
                if (wbNo) wbNo.required = true;
                if (wbDate) wbDate.required = true;
            } else if (tType) {
                if (wbWrap) wbWrap.classList.add('d-none');
                if (remWrap) remWrap.classList.remove('d-none');
                if (wbNo) wbNo.required = false;
                if (wbDate) wbDate.required = false;
            } else {
                if (wbWrap) wbWrap.classList.add('d-none');
                if (remWrap) remWrap.classList.add('d-none');
                if (wbNo) wbNo.required = false;
                if (wbDate) wbDate.required = false;
            }
            if (window.jQuery && jQuery.fn.select2) {
                var $m = jQuery(modalEl);
                [
                    { sel: '.inv-tr-name', ph: '-- Select Transport --', show: tType === 'Transport' },
                    { sel: '.inv-tr-mp', ph: '-- Select Employee --', show: !!tType },
                    { sel: '.inv-tr-mv', ph: '-- Select Vehicle --', show: !!tType }
                ].forEach(function(o) {
                    var $el = $m.find(o.sel);
                    if (o.show && $el.length && !$el.hasClass('select2-hidden-accessible')) {
                        $el.select2({ theme: 'bootstrap-5', width: '100%', allowClear: true, placeholder: o.ph, dropdownParent: $m });
                    }
                });
            }
            var mp = (modalEl.querySelector('.inv-tr-mp') || {}).value || '';
            var mpWrap = modalEl.querySelector('.inv-tr-mp-other-wrap');
            var mpInp = modalEl.querySelector('.inv-tr-mp-other');
            if (mpWrap) {
                if (tType && mp === 'Others') {
                    mpWrap.classList.remove('d-none');
                } else {
                    mpWrap.classList.add('d-none');
                    if (mpInp && mp !== 'Others') mpInp.value = '';
                }
            }
            var mv = (modalEl.querySelector('.inv-tr-mv') || {}).value || '';
            var mvWrap = modalEl.querySelector('.inv-tr-mv-other-wrap');
            var mvInp = modalEl.querySelector('.inv-tr-mv-other');
            if (mvWrap) {
                if (tType && mv === 'Others') {
                    mvWrap.classList.remove('d-none');
                } else {
                    mvWrap.classList.add('d-none');
                    if (mvInp && mv !== 'Others') mvInp.value = '';
                }
            }
            var cost = tType === 'Transport' ? (parseFloat((modalEl.querySelector('.inv-tr-cost') || {}).value) || 0) : 0;
            var gst = tType === 'Transport' ? (parseFloat((modalEl.querySelector('.inv-tr-gst') || {}).value) || 0) : 0;
            var door = tType === 'Transport' ? (parseFloat((modalEl.querySelector('.inv-tr-door') || {}).value) || 0) : 0;
            var move = parseFloat((modalEl.querySelector('.inv-tr-move') || {}).value) || 0;
            var gstAmt = (gst > 0 && cost > 0) ? (cost * gst / 100) : 0;
            var total = cost + gstAmt + door + move;
            var badge = modalEl.querySelector('.inv-tr-total-badge');
            if (badge) {
                badge.textContent = 'Total: \u20B9' + total.toFixed(2);
                badge.classList.toggle('d-none', !tType);
            }
        }

        function syncBillTransportModal(modalEl) {
            if (!modalEl) return;
            var typeEl = modalEl.querySelector('.bill-tr-type');
            if (!typeEl) return;
            var tType = typeEl.value;
            modalEl.querySelectorAll('.bill-tr-only').forEach(function(el) {
                el.classList.toggle('d-none', tType !== 'Transport');
            });
            if (tType === 'Transport' && window.jQuery && jQuery.fn.select2) {
                var $sel = jQuery(modalEl).find('.bill-tr-name');
                if ($sel.length && !$sel.hasClass('select2-hidden-accessible')) {
                    $sel.select2({ theme: 'bootstrap-5', width: '100%', allowClear: true, placeholder: '-- Select Transport --', dropdownParent: jQuery(modalEl) });
                }
            }
            var cost = parseFloat((modalEl.querySelector('.bill-tr-cost') || {}).value) || 0;
            var gst = tType === 'Transport' ? (parseFloat((modalEl.querySelector('.bill-tr-gst') || {}).value) || 0) : 0;
            var unload = parseFloat((modalEl.querySelector('.bill-tr-unloading') || {}).value) || 0;
            var doorDel = tType === 'Transport' ? (parseFloat((modalEl.querySelector('.bill-tr-door-delivery') || {}).value) || 0) : 0;
            var gstAmt = (gst > 0 && cost > 0) ? (cost * gst / 100) : 0;
            var total = cost + gstAmt + unload + doorDel;
            var badge = modalEl.querySelector('.bill-tr-total-badge');
            if (badge) badge.textContent = 'Total: \u20B9' + total.toFixed(2);
        }

        document.addEventListener('shown.bs.modal', function(e) {
            if (e.target && window.initDatePickers) window.initDatePickers(e.target);
            if (e.target && e.target.classList.contains('inv-transport-modal')) syncInvTransportModal(e.target);
            if (e.target && e.target.classList.contains('bill-transport-modal')) syncBillTransportModal(e.target);
        });
        document.addEventListener('change', function(e) {
            var invM = e.target && e.target.closest ? e.target.closest('.inv-transport-modal') : null;
            if (invM) syncInvTransportModal(invM);
            var billM = e.target && e.target.closest ? e.target.closest('.bill-transport-modal') : null;
            if (billM) syncBillTransportModal(billM);
        });
        document.addEventListener('input', function(e) {
            var invM = e.target && e.target.closest ? e.target.closest('.inv-transport-modal') : null;
            if (invM) syncInvTransportModal(invM);
            var billM = e.target && e.target.closest ? e.target.closest('.bill-transport-modal') : null;
            if (billM) syncBillTransportModal(billM);
        });
        document.addEventListener('click', function(e) {
            var invCam = e.target && e.target.closest ? e.target.closest('.inv-tr-wb-cam') : null;
            if (invCam) {
                var invM = invCam.closest('.inv-transport-modal');
                var inp = invM ? invM.querySelector('.inv-tr-wb-img') : null;
                if (inp) {
                    if (window.ERP_IS_IOS && typeof window.erpOpenCameraForInput === 'function') {
                        window.erpOpenCameraForInput(inp);
                    } else {
                        inp.setAttribute('capture', 'environment');
                        inp.click();
                        setTimeout(function() { inp.removeAttribute('capture'); }, 150);
                    }
                }
            }
            var billCam = e.target && e.target.closest ? e.target.closest('.bill-tr-lr-cam') : null;
            if (billCam) {
                var billM = billCam.closest('.bill-transport-modal');
                var bInp = billM ? billM.querySelector('.bill-tr-lr-input') : null;
                if (bInp) {
                    if (window.ERP_IS_IOS && typeof window.erpOpenCameraForInput === 'function') {
                        window.erpOpenCameraForInput(bInp);
                    } else {
                        bInp.setAttribute('capture', 'environment');
                        bInp.click();
                        setTimeout(function() { bInp.removeAttribute('capture'); }, 150);
                    }
                }
            }
        });
        if (window.jQuery) {
            jQuery(document).on('change', '.inv-transport-modal select', function() {
                syncInvTransportModal(this.closest('.inv-transport-modal'));
            });
            jQuery(document).on('change', '.bill-transport-modal select', function() {
                syncBillTransportModal(this.closest('.bill-transport-modal'));
            });
        }

        // Inline validation for Sales & Purchase line items (qty / rate > 0, except trailing blank last line)
        function clearLineItemFieldError(input) {
            if (!input) return;
            input.classList.remove('is-invalid');
            var holder = input.closest('td') || input.parentNode;
            if (holder) {
                holder.querySelectorAll('.line-item-inline-error').forEach(function(el) { el.remove(); });
            }
        }

        function setLineItemFieldError(input, msg) {
            if (!input) return;
            clearLineItemFieldError(input);
            input.classList.add('is-invalid');
            var holder = input.closest('td') || input.parentNode;
            if (holder) {
                var div = document.createElement('div');
                div.className = 'invalid-feedback d-block line-item-inline-error';
                div.style.fontSize = '0.75rem';
                div.textContent = msg;
                holder.appendChild(div);
            }
        }

        document.addEventListener('submit', function(e) {
            var form = e.target;
            if (!form || form.tagName !== 'FORM') return;
            var rows = form.querySelectorAll('tr.item-row, tr.vc-item-row');
            if (!rows.length) return;

            form.querySelectorAll('.line-item-inline-error').forEach(function(el) { el.remove(); });
            rows.forEach(function(r) {
                r.querySelectorAll('.is-invalid').forEach(function(el) { el.classList.remove('is-invalid'); });
            });

            var firstInvalid = null;
            rows.forEach(function(row, idx) {
                var prodEl = row.querySelector('select[name*="[product_id]"], .product-select, .vc-product');
                var descEl = row.querySelector('input[name*="[description]"], textarea[name*="[description]"], .desc-input, .product-description, .vc-desc');
                var prodVal = prodEl ? String(prodEl.value || '').trim() : '';
                var descVal = descEl ? String(descEl.value || '').trim() : '';

                // Skip trailing blank last line when there is more than one row
                if (rows.length > 1 && idx === rows.length - 1 && !prodVal && !descVal) {
                    return;
                }

                var qtyEl = row.querySelector('input[name*="[quantity]"], .qty, .item-qty, .vc-qty');
                var rateEl = row.querySelector('input[name*="[rate]"], .rate, .item-rate, .vc-rate');
                var qtyVal = qtyEl ? (parseFloat(qtyEl.value) || 0) : 0;
                var rateVal = rateEl ? (parseFloat(rateEl.value) || 0) : 0;

                if (qtyEl && qtyVal <= 0) {
                    setLineItemFieldError(qtyEl, 'Qty must be > 0');
                    if (!firstInvalid) firstInvalid = qtyEl;
                }
                if (rateEl && rateVal <= 0) {
                    setLineItemFieldError(rateEl, 'Rate must be > 0');
                    if (!firstInvalid) firstInvalid = rateEl;
                }
            });

            if (firstInvalid) {
                e.preventDefault();
                e.stopImmediatePropagation();
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                try { firstInvalid.focus(); } catch (err) {}
            }
        }, true);

        document.addEventListener('input', function(e) {
            var el = e.target;
            if (!el || !el.classList || !el.classList.contains('is-invalid')) return;
            var row = el.closest('tr.item-row, tr.vc-item-row');
            if (!row) return;
            if ((parseFloat(el.value) || 0) > 0) {
                clearLineItemFieldError(el);
            }
        });
    })();
    </script>
    <script>
    (function() {
        document.addEventListener('DOMContentLoaded', function() {
            var path = window.location.pathname || '';
            if (!/\/(create|edit|view|form|manage)(\/|$)/i.test(path)) return;
            var main = document.querySelector('main.app-main');
            if (!main) return;

            // Skip if page already has a Back button
            if (main.querySelector('i.fa-arrow-left, i.fa-chevron-left, [onclick*="history.back"], .erp-auto-back-btn')) {
                return;
            }
            var hasBackText = Array.prototype.some.call(main.querySelectorAll('a.btn, button.btn'), function(el) {
                var txt = (el.textContent || '').trim().toLowerCase();
                return txt === 'back' || txt.indexOf('back to ') === 0 || txt === 'à®ªà®¿à®©à¯à®šà¯†à®²à¯';
            });
            if (hasBackText) return;

            var target = main.querySelector('.app-content > .container-fluid') || main.querySelector('.container-fluid');
            if (!target) return;

            var wrap = document.createElement('div');
            wrap.className = 'mb-2 erp-auto-back-wrap d-print-none';
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-sm btn-outline-secondary fw-semibold shadow-sm erp-auto-back-btn';
            btn.innerHTML = '<i class="fas fa-arrow-left me-1"></i> Back';
            btn.addEventListener('click', function() {
                if (document.referrer && document.referrer.indexOf(window.location.origin) === 0 && document.referrer !== window.location.href) {
                    window.history.back();
                } else if (window.history.length > 1) {
                    window.history.back();
                } else {
                    window.location.href = '<?= site_url('dashboard') ?>';
                }
            });
            wrap.appendChild(btn);
            target.insertBefore(wrap, target.firstChild);
        });
    })();
    </script>

    <!-- Global Quick Add Inventory Product Modal & Live DB Product Sync -->
    <div class="modal fade" id="erpQuickProductModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white py-2">
                    <h5 class="modal-title fs-6 fw-bold"><i class="fas fa-box-open me-2"></i>Add New Product</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="erpQuickProductForm" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div id="erpQuickProductAlert" class="alert alert-danger py-2 px-3 small d-none"></div>
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label class="form-label small fw-semibold">Product Name <span class="text-danger">*</span></label>
                                <input type="text" name="product_name" id="erpQpName" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Barcode (Scan to set)</label>
                                <input type="text" name="barcode" id="erpQpBarcode" class="form-control form-control-sm" placeholder="Optional barcode for quick search">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Category <span class="text-danger">*</span></label>
                                <select name="category_id" id="erpQpCategory" class="form-select form-select-sm" required>
                                    <option value="">Select Category</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">HSN Code</label>
                                <input type="text" name="hsn_code" id="erpQpHsn" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Unit (e.g., Pcs, Kg)</label>
                                <input type="text" name="unit" id="erpQpUnit" class="form-control form-control-sm" placeholder="Pcs">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Selling Price (₹)</label>
                                <input type="number" name="selling_price" id="erpQpPrice" class="form-control form-control-sm" step="any" min="0" value="0.00">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Default Tax</label>
                                <select name="tax_id" id="erpQpTax" class="form-select form-select-sm">
                                    <option value="">No Tax</option>
                                </select>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-semibold">Status</label>
                                <select name="status" id="erpQpStatus" class="form-select form-select-sm">
                                    <option value="active" selected>Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-semibold">Description</label>
                                <textarea name="description" id="erpQpDesc" class="form-control form-control-sm" rows="3"></textarea>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-semibold">Common Product Images (Thumbnails)</label>
                                <input type="file" name="product_images[]" id="erpQpImages" class="form-control form-control-sm" multiple accept="image/*">
                                <small class="text-muted">You can select multiple images.</small>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm" id="erpQpSubmitBtn">
                            <i class="fas fa-save me-1"></i> Save Product
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    (function() {
        const SELECTOR = 'select.product-select, select.co-product-select, select.vc-prod-select';
        const canCreateProduct = <?= can('product.create') ? 'true' : 'false' ?>;
        const csrfName = '<?= csrf_token() ?>';
        const csrfCookieName = '<?= config('Security')->cookieName ?>';
        let currentCsrfHash = '<?= csrf_hash() ?>';

        function getLiveCsrfToken() {
            const m = document.cookie.match(new RegExp('(?:^|;\\s*)' + csrfCookieName.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '=([^;]+)'));
            if (m && m[1]) {
                currentCsrfHash = decodeURIComponent(m[1]);
                return currentCsrfHash;
            }
            const inp = document.querySelector('input[name="' + csrfName + '"]');
            if (inp && inp.value) {
                currentCsrfHash = inp.value;
            }
            return currentCsrfHash;
        }

        function syncCsrfInputs(newHash) {
            if (!newHash) return;
            currentCsrfHash = newHash;
            document.querySelectorAll('input[name="' + csrfName + '"]').forEach(el => {
                el.value = newHash;
            });
        }

        let lastFetchAt = 0;
        let inflightPromise = null;
        let cachedProducts = null;
        let metaLoaded = false;
        let targetSelectAfterCreate = null;

        function hasProductLineItems() {
            return document.querySelector(SELECTOR) !== null;
        }

        function buildOptionsHtml(products, placeholderText) {
            let html = `<option value="">${escapeHtml(placeholderText || '-- Select Product --')}</option>`;
            for (const p of products) {
                const id = String(p.id);
                const name = String(p.product_name || '');
                const hsn = String(p.hsn_code || '');
                const rate = p.selling_price != null ? String(p.selling_price) : '0';
                const gst = p.tax_percentage != null ? String(p.tax_percentage) : '0';
                const unit = String(p.unit || 'Pcs');
                const barcode = String(p.barcode || '');
                html += `<option value="${escapeHtml(id)}" data-name="${escapeHtml(name)}" data-hsn="${escapeHtml(hsn)}" data-rate="${escapeHtml(rate)}" data-gst="${escapeHtml(gst)}" data-tax="${escapeHtml(gst)}" data-unit="${escapeHtml(unit)}" data-barcode="${escapeHtml(barcode)}">${escapeHtml(name)}</option>`;
            }
            return html;
        }

        function escapeHtml(s) {
            return String(s == null ? '' : s).replace(/[&<>"']/g, function(m) {
                return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m];
            });
        }

        function syncAllSelects(products) {
            const selects = document.querySelectorAll(SELECTOR);
            selects.forEach(function(sel) {
                const currentVal = sel.value;
                const firstOpt = sel.querySelector('option[value=""]') || sel.options[0];
                const placeholder = firstOpt ? firstOpt.textContent : '-- Select Product --';
                const nextHtml = buildOptionsHtml(products, placeholder);

                // Avoid unnecessary DOM thrash if identical
                if (sel.dataset.erpProdCount === String(products.length) && sel.dataset.erpProdSig === (products[0]?.id + ':' + products[products.length - 1]?.id)) {
                    // Still update if a product name/price changed or new product added
                }
                sel.innerHTML = nextHtml;
                if (currentVal !== '' && sel.querySelector(`option[value="${CSS.escape(currentVal)}"]`)) {
                    sel.value = currentVal;
                }
                if (window.jQuery && window.jQuery(sel).data('select2')) {
                    window.jQuery(sel).trigger('change.select2');
                }
            });
            // Keep global cached template strings fresh if any view uses _productOptionsHtml
            if (typeof window._productOptionsHtml !== 'undefined') {
                window._productOptionsHtml = buildOptionsHtml(products, '-- Select Product --');
            }
        }

        function refreshProductsFromDb(force) {
            if (!hasProductLineItems()) return Promise.resolve([]);
            const now = Date.now();
            if (!force && inflightPromise) return inflightPromise;
            if (!force && cachedProducts && (now - lastFetchAt) < 1500) {
                syncAllSelects(cachedProducts);
                return Promise.resolve(cachedProducts);
            }

            inflightPromise = fetch('<?= site_url('products/live-list') ?>?_=' + now, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store'
            })
            .then(r => r.json())
            .then(res => {
                if (res && res.success && Array.isArray(res.products)) {
                    cachedProducts = res.products;
                    lastFetchAt = Date.now();
                    syncAllSelects(cachedProducts);
                    return cachedProducts;
                }
                return cachedProducts || [];
            })
            .catch(() => cachedProducts || [])
            .finally(() => { inflightPromise = null; });

            return inflightPromise;
        }
        window._erpRefreshProductsFromDb = refreshProductsFromDb;

        function loadQuickMeta() {
            if (metaLoaded) return Promise.resolve();
            return fetch('<?= site_url('products/quick-meta') ?>', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(res => {
                if (!res || !res.success) return;
                const catSel = document.getElementById('erpQpCategory');
                const taxSel = document.getElementById('erpQpTax');
                if (catSel && Array.isArray(res.categories)) {
                    catSel.innerHTML = '<option value="">-- Select Category --</option>' +
                        res.categories.map(c => {
                            const label = String(c.indented_name || c.category_name || '').replace(/&nbsp;/gi, '\u00A0');
                            return `<option value="${escapeHtml(c.id)}">${escapeHtml(label)}</option>`;
                        }).join('');
                }
                if (taxSel && Array.isArray(res.taxes)) {
                    taxSel.innerHTML = '<option value="">No Tax (0%)</option>' +
                        res.taxes.map(t => `<option value="${escapeHtml(t.id)}">${escapeHtml(t.name)} (${escapeHtml(t.percentage)}%)</option>`).join('');
                }
                metaLoaded = true;
            })
            .catch(() => {});
        }

        function openQuickProductModal(targetSelect) {
            targetSelectAfterCreate = targetSelect || null;
            const modalEl = document.getElementById('erpQuickProductModal');
            const alertEl = document.getElementById('erpQuickProductAlert');
            const formEl  = document.getElementById('erpQuickProductForm');
            if (!modalEl || !formEl) return;
            if (alertEl) alertEl.classList.add('d-none');
            formEl.reset();
            const unitEl = document.getElementById('erpQpUnit');
            if (unitEl) unitEl.value = 'Pcs';
            loadQuickMeta();
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
            setTimeout(() => {
                const nameEl = document.getElementById('erpQpName');
                if (nameEl) nameEl.focus();
            }, 250);
        }
        window.openErpQuickProductModal = openQuickProductModal;

        function injectNewProductButton() {
            if (!canCreateProduct || !hasProductLineItems()) return;
            if (document.getElementById('erpQuickAddProductBtn')) return;

            // Find an existing "+ Add Item" / "+ Add Row" / "+ Add Design" button
            const candidates = Array.from(document.querySelectorAll('button, a.btn'));
            let anchorBtn = document.getElementById('addEmptyRowBtn')
                || document.getElementById('addItemBtn')
                || document.getElementById('addRowBtn')
                || document.getElementById('coAddDesignBtn')
                || document.getElementById('vcAddItemBtn')
                || document.querySelector('button[onclick*="addRow"], button[onclick*="addItem"]')
                || candidates.find(b => /\b(add item|add item line|add row|add design|add line)\b/i.test((b.textContent || '').trim()));

            const newBtn = document.createElement('button');
            newBtn.type = 'button';
            newBtn.id = 'erpQuickAddProductBtn';
            newBtn.className = 'btn btn-sm btn-light fw-semibold text-primary border shadow-sm';
            newBtn.title = 'Create a new inventory product directly';
            newBtn.innerHTML = '<i class="fas fa-plus-circle me-1"></i> New Product';
            newBtn.addEventListener('click', function() {
                // Find first empty product select as target
                const emptySel = Array.from(document.querySelectorAll(SELECTOR)).find(s => !s.value);
                openQuickProductModal(emptySel || null);
            });

            if (anchorBtn && anchorBtn.parentElement) {
                anchorBtn.parentElement.insertBefore(newBtn, anchorBtn);
            } else {
                const firstSel = document.querySelector(SELECTOR);
                const card = firstSel ? firstSel.closest('.card') : null;
                const header = card ? card.querySelector('.card-header') : null;
                if (header) {
                    newBtn.className = 'btn btn-sm btn-light text-primary fw-semibold ms-auto';
                    header.appendChild(newBtn);
                }
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            if (!hasProductLineItems()) return;

            injectNewProductButton();
            // Always pull fresh products from DB on page load
            refreshProductsFromDb(true);

            // Refresh from DB whenever a product dropdown is opened or focused
            if (window.jQuery) {
                window.jQuery(document).on('select2:open', SELECTOR, function() {
                    refreshProductsFromDb(false);
                });
            }
            document.addEventListener('focusin', function(e) {
                const sel = e.target.closest ? e.target.closest(SELECTOR) : null;
                if (sel) refreshProductsFromDb(false);
            });

            // Watch for newly added line-item rows and populate them with fresh DB products
            const tbodies = new Set();
            document.querySelectorAll(SELECTOR).forEach(s => {
                const tb = s.closest('tbody');
                if (tb) tbodies.add(tb);
            });
            tbodies.forEach(tb => {
                const obs = new MutationObserver(function(mutations) {
                    let addedSelect = false;
                    for (const m of mutations) {
                        for (const node of m.addedNodes) {
                            if (node.nodeType === 1 && (node.matches?.(SELECTOR) || node.querySelector?.(SELECTOR))) {
                                addedSelect = true;
                                break;
                            }
                        }
                        if (addedSelect) break;
                    }
                    if (addedSelect) {
                        refreshProductsFromDb(true);
                    }
                });
                obs.observe(tb, { childList: true, subtree: true });
            });

            // Quick Add Product form submit
            const qpForm = document.getElementById('erpQuickProductForm');
            const qpAlert = document.getElementById('erpQuickProductAlert');
            const qpBtn = document.getElementById('erpQpSubmitBtn');
            if (qpForm && qpBtn) {
                qpForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    if (qpAlert) qpAlert.classList.add('d-none');
                    qpBtn.disabled = true;
                    qpBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Saving...';

                    const fd = new FormData(qpForm);
                    const liveToken = getLiveCsrfToken();
                    fd.set(csrfName, liveToken);

                    fetch('<?= site_url('products/quick-store') ?>', {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': liveToken
                        },
                        body: fd
                    })
                    .then(async r => {
                        const raw = await r.text();
                        let res = null;
                        try { res = JSON.parse(raw); } catch (_) {}
                        if (res && res.csrf_hash) {
                            syncCsrfInputs(res.csrf_hash);
                        } else {
                            // Refresh from cookie after POST
                            getLiveCsrfToken();
                            syncCsrfInputs(currentCsrfHash);
                        }
                        if (!r.ok || !res || !res.success || !res.product) {
                            const errMsg = (res && res.message)
                                ? res.message
                                : ('Server error (HTTP ' + r.status + '). Please refresh and try again.');
                            if (qpAlert) {
                                qpAlert.textContent = errMsg;
                                qpAlert.classList.remove('d-none');
                            }
                            return;
                        }

                        const newProdId = String(res.product.id);
                        refreshProductsFromDb(true).then(() => {
                            let target = targetSelectAfterCreate && document.body.contains(targetSelectAfterCreate)
                                ? targetSelectAfterCreate
                                : Array.from(document.querySelectorAll(SELECTOR)).find(s => !s.value);

                            if (target) {
                                target.value = newProdId;
                                if (window.jQuery) {
                                    window.jQuery(target).val(newProdId).trigger('change');
                                } else {
                                    target.dispatchEvent(new Event('change', { bubbles: true }));
                                }
                            }

                            const modalEl = document.getElementById('erpQuickProductModal');
                            if (modalEl) bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                        });
                    })
                    .catch((err) => {
                        if (qpAlert) {
                            qpAlert.textContent = 'Request failed: ' + (err && err.message ? err.message : 'Network error');
                            qpAlert.classList.remove('d-none');
                        }
                    })
                    .finally(() => {
                        qpBtn.disabled = false;
                        qpBtn.innerHTML = '<i class="fas fa-save me-1"></i> Save Product';
                    });
                });
            }
        });
    })();
    </script>

    <!-- Global iOS/iPadOS Live Camera Modal (works around Chrome-on-iOS capture="environment" black viewfinder bug) -->
    <div class="modal" id="erpGlobalCameraModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" style="z-index: 1085;">
        <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
            <div class="modal-content bg-dark text-white border-0">
                <div class="modal-header py-2 border-secondary">
                    <h6 class="modal-title fw-bold mb-0"><i class="fas fa-camera text-success me-2"></i>Live Camera</h6>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-sm btn-outline-light py-0 px-2 d-none" id="erpGlobalCamFlipBtn" title="Switch Camera">
                            <i class="fas fa-sync-alt me-1"></i>Flip
                        </button>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                </div>
                <div class="modal-body p-2 text-center d-flex flex-column justify-content-center align-items-center" style="min-height: 300px;">
                    <div id="erpGlobalCamStatus" class="text-white-50 small py-3">
                        <i class="fas fa-spinner fa-spin me-1"></i> Starting camera...
                    </div>
                    <div id="erpGlobalCamError" class="alert alert-warning text-start small w-100 d-none mb-2"></div>
                    <video id="erpGlobalCamVideo" autoplay muted playsinline webkit-playsinline class="w-100 rounded d-none" style="min-height: 260px; max-height: 62vh; background: #000; object-fit: cover;"></video>
                    <canvas id="erpGlobalCamCanvas" class="d-none"></canvas>
                </div>
                <div class="modal-footer py-2 border-secondary justify-content-between flex-wrap gap-2">
                    <button type="button" class="btn btn-sm btn-outline-light" id="erpGlobalCamGalleryBtn">
                        <i class="fas fa-images me-1"></i> Photo Library / Native Picker
                    </button>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-sm btn-success fw-bold px-3 d-none" id="erpGlobalCamCaptureBtn">
                            <i class="fas fa-camera me-1"></i> Capture Photo
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <input type="file" id="erpGlobalCamPickerInput" accept="image/*" data-skip-global-img-confirm="1" style="position:absolute;width:0.1px;height:0.1px;opacity:0;overflow:hidden;clip:rect(0,0,0,0);">

    <!-- Global Image Upload Preview & Confirmation Modal (applies to every image upload across the app) -->
    <div class="modal" id="erpGlobalImageConfirmModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" style="z-index: 1095;">
        <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
            <div class="modal-content bg-dark text-white border-0">
                <div class="modal-header py-2 border-secondary">
                    <h6 class="modal-title fw-bold mb-0"><i class="fas fa-image text-success me-2"></i>Confirm Image Before Upload</h6>
                    <button type="button" class="btn-close btn-close-white erp-global-img-cancel" aria-label="Close"></button>
                </div>
                <div class="modal-body p-2 text-center d-flex flex-column justify-content-center align-items-center">
                    <img src="" alt="Image Preview" class="img-fluid rounded" id="erpGlobalImgConfirmPreview" style="max-height: 65vh; object-fit: contain;">
                    <div id="erpGlobalImgConfirmMeta" class="text-white-50 small mt-2"></div>
                    <div class="text-white-50 small mt-1">Review the image and tap <strong>Confirm Image</strong> to attach it, or <strong>Retake</strong> to open the camera again.</div>
                </div>
                <div class="modal-footer py-2 border-secondary justify-content-between flex-wrap gap-2">
                    <button type="button" class="btn btn-sm btn-warning fw-semibold" id="erpGlobalImgConfirmRetakeBtn">
                        <i class="fas fa-redo me-1"></i> Retake
                    </button>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-secondary erp-global-img-cancel">Cancel</button>
                        <button type="button" class="btn btn-sm btn-success fw-bold px-3" id="erpGlobalImgConfirmOkBtn">
                            <i class="fas fa-check me-1"></i> Confirm Image
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function () {
        var confirmModalEl = document.getElementById('erpGlobalImageConfirmModal');
        var previewImgEl   = document.getElementById('erpGlobalImgConfirmPreview');
        var metaEl         = document.getElementById('erpGlobalImgConfirmMeta');
        var okBtn          = document.getElementById('erpGlobalImgConfirmOkBtn');
        var retakeBtn      = document.getElementById('erpGlobalImgConfirmRetakeBtn');
        var cancelBtns     = document.querySelectorAll('.erp-global-img-cancel');

        var pendingInput   = null;
        var pendingUrl     = null;

        function isImageFile(file) {
            if (!file) return false;
            if (file.type && file.type.indexOf('image/') === 0) return true;
            return /\.(jpg|jpeg|png|webp|gif|heic|heif)$/i.test(file.name || '');
        }

        function revokeUrl() {
            if (pendingUrl) {
                try { URL.revokeObjectURL(pendingUrl); } catch (e) {}
                pendingUrl = null;
            }
        }

        function formatBytes(bytes) {
            if (!bytes || bytes <= 0) return '';
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
            return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
        }

        function triggerCameraForInput(inp) {
            if (!inp) return;
            if (window.ERP_IS_IOS && typeof window.erpOpenCameraForInput === 'function') {
                window.erpOpenCameraForInput(inp);
                return;
            }
            // If this input itself is a capture input, re-click it directly
            if (inp.hasAttribute('capture')) {
                inp.value = '';
                inp.click();
                return;
            }
            // Otherwise try a sibling/nearby camera button in the same field group
            var group = inp.closest('.input-group, .d-flex, .col-12, .mb-1, .mb-2, .mb-3');
            var camBtn = group ? group.querySelector('button[title*="Photo"], button[title*="Camera"], button[id*="Camera"], .inv-tr-wb-cam, .bill-tr-lr-cam, .btn-challan-camera') : null;
            if (camBtn) {
                camBtn.click();
                return;
            }
            inp.setAttribute('capture', 'environment');
            inp.value = '';
            inp.click();
            setTimeout(function () { inp.removeAttribute('capture'); }, 150);
        }

        if (confirmModalEl) {
            confirmModalEl.addEventListener('shown.bs.modal', function () {
                var backdrops = document.querySelectorAll('.modal-backdrop');
                if (backdrops.length > 1) {
                    backdrops[backdrops.length - 1].style.zIndex = '1092';
                }
            });
            confirmModalEl.addEventListener('hidden.bs.modal', function () {
                if (document.querySelector('.modal.show')) {
                    document.body.classList.add('modal-open');
                }
            });
        }

        // Capture-phase listener: intercepts EVERY image <input type="file"> change app-wide
        document.addEventListener('change', function (e) {
            var inp = e.target;
            if (!inp || inp.tagName !== 'INPUT' || inp.type !== 'file') return;
            if (inp.getAttribute('data-skip-global-img-confirm') === '1') return;
            if (inp.multiple) return;

            if (inp.dataset.erpImgConfirmed === '1') {
                delete inp.dataset.erpImgConfirmed;
                return;
            }

            var file = inp.files && inp.files[0];
            if (!file || !isImageFile(file)) return;

            // Pause propagation until the user confirms the image in the preview modal
            e.stopImmediatePropagation();
            pendingInput = inp;
            revokeUrl();
            pendingUrl = URL.createObjectURL(file);
            if (previewImgEl) previewImgEl.src = pendingUrl;
            if (metaEl) {
                var sz = formatBytes(file.size);
                metaEl.textContent = (file.name || 'Selected image') + (sz ? ' (' + sz + ')' : '');
            }
            setTimeout(function () {
                if (confirmModalEl) {
                    bootstrap.Modal.getOrCreateInstance(confirmModalEl).show();
                }
            }, 80);
        }, true);

        if (okBtn) {
            okBtn.addEventListener('click', function () {
                var inp = pendingInput;
                pendingInput = null;
                if (confirmModalEl) bootstrap.Modal.getOrCreateInstance(confirmModalEl).hide();
                if (inp) {
                    inp.dataset.erpImgConfirmed = '1';
                    setTimeout(function () {
                        try { inp.dispatchEvent(new Event('change', { bubbles: true })); } catch (e) {}
                    }, 60);
                }
            });
        }

        if (retakeBtn) {
            retakeBtn.addEventListener('click', function () {
                var inp = pendingInput;
                pendingInput = null;
                if (inp) inp.value = '';
                revokeUrl();
                if (confirmModalEl) bootstrap.Modal.getOrCreateInstance(confirmModalEl).hide();
                setTimeout(function () {
                    triggerCameraForInput(inp);
                }, 120);
            });
        }

        cancelBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var inp = pendingInput;
                pendingInput = null;
                if (inp) inp.value = '';
                revokeUrl();
                if (confirmModalEl) bootstrap.Modal.getOrCreateInstance(confirmModalEl).hide();
            });
        });
    })();
    </script>

    <script>
    (function () {
        if (!window.ERP_IS_IOS) return;

        var modalEl = document.getElementById('erpGlobalCameraModal');
        var videoEl = document.getElementById('erpGlobalCamVideo');
        var canvasEl = document.getElementById('erpGlobalCamCanvas');
        var statusEl = document.getElementById('erpGlobalCamStatus');
        var errorEl = document.getElementById('erpGlobalCamError');
        var captureBtn = document.getElementById('erpGlobalCamCaptureBtn');
        var flipBtn = document.getElementById('erpGlobalCamFlipBtn');
        var galleryBtn = document.getElementById('erpGlobalCamGalleryBtn');
        var pickerInput = document.getElementById('erpGlobalCamPickerInput');

        var activeStream = null;
        var activeTargetInput = null;
        var currentFacing = 'environment';
        var videoWatchdog = null;

        function stopStream() {
            if (videoWatchdog) {
                clearTimeout(videoWatchdog);
                videoWatchdog = null;
            }
            if (activeStream) {
                try { activeStream.getTracks().forEach(function (t) { t.stop(); }); } catch (e) {}
                activeStream = null;
            }
            if (videoEl) {
                videoEl.onloadedmetadata = null;
                videoEl.srcObject = null;
                videoEl.classList.add('d-none');
            }
        }

        function deliverFileToTarget(file) {
            var target = activeTargetInput;
            if (!target || !file) return;
            try {
                var dt = new DataTransfer();
                dt.items.add(file);
                target.files = dt.files;
            } catch (e) {}
            stopStream();
            var inst = bootstrap.Modal.getInstance(modalEl);
            if (inst) inst.hide();
            setTimeout(function () {
                try { target.dispatchEvent(new Event('change', { bubbles: true })); } catch (e) {}
            }, 120);
        }

        function startCamera(facing) {
            stopStream();
            currentFacing = facing || 'environment';
            if (errorEl) { errorEl.classList.add('d-none'); errorEl.innerHTML = ''; }
            if (captureBtn) captureBtn.classList.add('d-none');
            if (flipBtn) flipBtn.classList.add('d-none');
            if (statusEl) {
                statusEl.classList.remove('d-none');
                statusEl.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Starting camera...';
            }

            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                if (statusEl) statusEl.classList.add('d-none');
                if (errorEl) {
                    errorEl.innerHTML = 'Live camera requires HTTPS. Tap <strong>Photo Library / Native Picker</strong> below to take or choose a photo.';
                    errorEl.classList.remove('d-none');
                }
                return;
            }

            var constraints = { video: { facingMode: { ideal: currentFacing } }, audio: false };
            navigator.mediaDevices.getUserMedia(constraints)
                .catch(function () {
                    return navigator.mediaDevices.getUserMedia({ video: true, audio: false });
                })
                .then(function (stream) {
                    activeStream = stream;
                    videoEl.muted = true;
                    videoEl.setAttribute('muted', '');
                    videoEl.setAttribute('autoplay', '');
                    videoEl.setAttribute('playsinline', '');
                    videoEl.setAttribute('webkit-playsinline', '');
                    videoEl.srcObject = stream;
                    videoEl.classList.remove('d-none');
                    if (statusEl) statusEl.classList.add('d-none');
                    if (captureBtn) captureBtn.classList.remove('d-none');
                    if (flipBtn) flipBtn.classList.remove('d-none');

                    var tryPlay = function () {
                        var p = videoEl.play();
                        if (p && typeof p.catch === 'function') p.catch(function () {});
                    };
                    videoEl.onloadedmetadata = tryPlay;
                    tryPlay();

                    // Watchdog: if video frames never arrive after 3s (e.g. iOS Chrome camera hardware blocked), show guidance
                    videoWatchdog = setTimeout(function () {
                        if (activeStream && (!videoEl.videoWidth || videoEl.readyState < 2)) {
                            var bName = /CriOS/i.test(navigator.userAgent || '') ? 'Chrome' : 'Safari';
                            if (errorEl) {
                                errorEl.innerHTML = 'Camera preview did not start. Please check <strong>iPhone/iPad Settings &rarr; ' + bName + ' &rarr; Camera</strong> (ensure it is ON), or tap <strong>Photo Library / Native Picker</strong> below.';
                                errorEl.classList.remove('d-none');
                            }
                        }
                    }, 3000);
                })
                .catch(function (err) {
                    if (statusEl) statusEl.classList.add('d-none');
                    var browserName = /CriOS/i.test(navigator.userAgent || '') ? 'Chrome' : 'Safari';
                    var reason = (err && err.name === 'NotAllowedError')
                        ? 'Camera permission is turned off for <strong>' + browserName + '</strong>.'
                        : 'Could not start live camera (' + ((err && err.name) || 'unavailable') + ').';
                    if (errorEl) {
                        errorEl.innerHTML = reason + '<br>On iPhone/iPad: open <strong>Settings &rarr; ' + browserName + ' &rarr; Camera</strong> and enable it, or tap <strong>Photo Library / Native Picker</strong> below (then choose <em>Take Photo</em>).';
                        errorEl.classList.remove('d-none');
                    }
                });
        }

        if (modalEl) {
            modalEl.addEventListener('shown.bs.modal', function () {
                var backdrops = document.querySelectorAll('.modal-backdrop');
                if (backdrops.length > 1) {
                    backdrops[backdrops.length - 1].style.zIndex = '1080';
                }
            });
            modalEl.addEventListener('hidden.bs.modal', function () {
                stopStream();
                if (document.querySelector('.modal.show')) {
                    document.body.classList.add('modal-open');
                }
            });
        }

        if (flipBtn) {
            flipBtn.addEventListener('click', function () {
                startCamera(currentFacing === 'environment' ? 'user' : 'environment');
            });
        }

        if (captureBtn) {
            captureBtn.addEventListener('click', function () {
                if (!videoEl || !canvasEl || !videoEl.videoWidth) return;
                var maxDim = 1600;
                var w = videoEl.videoWidth;
                var h = videoEl.videoHeight;
                if (w > maxDim || h > maxDim) {
                    if (w >= h) { h = Math.round(h * maxDim / w); w = maxDim; }
                    else { w = Math.round(w * maxDim / h); h = maxDim; }
                }
                canvasEl.width = w;
                canvasEl.height = h;
                canvasEl.getContext('2d').drawImage(videoEl, 0, 0, w, h);
                canvasEl.toBlob(function (blob) {
                    if (!blob) return;
                    var file = new File([blob], 'photo_' + Date.now() + '.jpg', { type: 'image/jpeg' });
                    deliverFileToTarget(file);
                }, 'image/jpeg', 0.85);
            });
        }

        if (galleryBtn && pickerInput) {
            galleryBtn.addEventListener('click', function () {
                pickerInput.value = '';
                pickerInput.click();
            });
            pickerInput.addEventListener('change', function () {
                if (this.files && this.files[0]) {
                    deliverFileToTarget(this.files[0]);
                }
            });
        }

        window.erpOpenCameraForInput = function (targetInput) {
            if (!targetInput || !modalEl) return;
            activeTargetInput = targetInput;
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
            startCamera('environment');
        };

        // Intercept programmatic .click() on any <input type="file" capture="..."> on iOS/iPadOS
        // so all camera buttons across the entire app use the working live camera modal + non-capture picker fallback.
        var origInputClick = HTMLInputElement.prototype.click;
        HTMLInputElement.prototype.click = function () {
            if (this.type === 'file' && this.hasAttribute('capture') && this.id !== 'erpGlobalCamPickerInput' && modalEl) {
                window.erpOpenCameraForInput(this);
                return;
            }
            return origInputClick.apply(this, arguments);
        };
    })();
    </script>
<?php if (session('lang') === 'ta'): ?>
    <script src="<?= base_url('assets/js/i18n-ta-map.js') ?>?v=<?= @filemtime(FCPATH . 'assets/js/i18n-ta-map.js') ?>"></script>
    <script src="<?= base_url('assets/js/i18n-ta.js') ?>?v=<?= @filemtime(FCPATH . 'assets/js/i18n-ta.js') ?>"></script>
<?php endif; ?>
</body>
</html>
