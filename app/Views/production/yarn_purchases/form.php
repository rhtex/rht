<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= isset($purchase) ? lang("App.edit") . ' Yarn Purchase' : 'Add Yarn Purchase' ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-2">
    <div class="col-sm-6">
        <h1><?= isset($purchase) ? lang("App.edit") . ' Yarn Purchase' : 'Add Yarn Purchase' ?></h1>
    </div>
    <div class="col-sm-6 text-end">
        <a href="<?= site_url('production/yarn-purchases') ?>" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <form action="<?= isset($purchase) ? site_url('production/yarn-purchases/update/'.$purchase['id']) : site_url('production/yarn-purchases/store') ?>" method="post">
        <?= csrf_field() ?>
        <div class="card-body">
            <?php if (session()->has('errors')) : ?>
                <div class="alert alert-danger">
                    <ul>
                    <?php foreach (session('errors') as $error) : ?>
                        <li><?= $error ?></li>
                    <?php endforeach ?>
                    </ul>
                </div>
            <?php endif ?>

            <div class="row">
                <!-- Basic Purchase Details -->
                <div class="col-md-12 mb-2"><h5 class="text-primary"><i class="fas fa-file-invoice"></i> Purchase Invoice Details</h5><hr></div>
                
                <div class="col-md-4 mb-3">
                    <label class="form-label">Purchase Date <span class="text-danger">*</span></label>
                    <input type="date" name="purchase_date" class="form-control" value="<?= old('purchase_date', $purchase['purchase_date'] ?? date('Y-m-d')) ?>" required>
                </div>
                <?php
                    $rawSupplier   = (string) old('supplier', $purchase['supplier'] ?? '');
                    $supplierNames = array_column($suppliers ?? [], 'name');
                    $isOtherSup    = ($rawSupplier === '__other__') || ($rawSupplier !== '' && !in_array($rawSupplier, $supplierNames, true));
                    $customSupVal  = (string) old('custom_supplier', ($rawSupplier !== '__other__' && $isOtherSup) ? $rawSupplier : '');

                    $rawInvoice    = (string) old('invoice_number', $purchase['invoice_number'] ?? '');
                    $customInvVal  = (string) old('custom_invoice_number', $rawInvoice !== '__other__' ? $rawInvoice : '');
                ?>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Supplier / Vendor <span class="text-danger">*</span></label>
                    <select name="supplier" id="supplierSelect" class="form-select select2" required>
                        <option value="">-- Select Supplier --</option>
                        <?php foreach ($suppliers ?? [] as $sup): ?>
                            <option value="<?= esc($sup['name']) ?>" data-vendor-id="<?= (int) $sup['id'] ?>" <?= (!$isOtherSup && $rawSupplier === $sup['name']) ? 'selected' : '' ?>>
                                <?= esc($sup['name']) ?>
                            </option>
                        <?php endforeach; ?>
                        <option value="__other__" <?= $isOtherSup ? 'selected' : '' ?>>Others</option>
                    </select>
                </div>
                <div class="col-md-4 mb-3 <?= $isOtherSup ? '' : 'd-none' ?>" id="customSupplierWrap">
                    <label class="form-label">Supplier Name (Others) <span class="text-danger">*</span></label>
                    <input type="text" name="custom_supplier" id="customSupplierInput" class="form-control" value="<?= esc($customSupVal) ?>" placeholder="Enter Supplier Name" <?= $isOtherSup ? 'required' : '' ?>>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Invoice Number <span class="text-danger">*</span></label>
                    <select name="invoice_number" id="invoiceSelect" class="form-select select2" required>
                        <option value="">-- Select Supplier First --</option>
                        <option value="__other__" <?= ($rawInvoice === '__other__' || $isOtherSup) ? 'selected' : '' ?>>Others</option>
                    </select>
                </div>
                <div class="col-md-4 mb-3 <?= ($rawInvoice === '__other__' || $isOtherSup) ? '' : 'd-none' ?>" id="customInvoiceWrap">
                    <label class="form-label">Invoice Number (Others) <span class="text-danger">*</span></label>
                    <input type="text" name="custom_invoice_number" id="customInvoiceInput" class="form-control font-monospace" value="<?= esc($customInvVal) ?>" placeholder="Enter Invoice Number" <?= ($rawInvoice === '__other__' || $isOtherSup) ? 'required' : '' ?>>
                </div>

                <!-- Yarn Specifications -->
                <div class="col-md-12 mt-3 mb-2"><h5 class="text-primary"><i class="fas fa-tags"></i> Yarn Specifications</h5><hr></div>

                <div class="col-md-4 mb-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <label class="form-label">Mill Name <span class="text-danger">*</span></label>
                        <a href="<?= site_url('production/spinning-mills/create') ?>" target="_blank" class="small text-decoration-none"><i class="fas fa-plus"></i> Add Mill</a>
                    </div>
                    <?php
                        $selMill   = old('mill_name', $purchase['mill_name'] ?? '');
                        $millNames = array_column($mills ?? [], 'name');
                    ?>
                    <select name="mill_name" class="form-select select2" required>
                        <option value="">-- Select Spinning Mill --</option>
                        <?php foreach ($mills ?? [] as $m): ?>
                            <option value="<?= esc($m['name']) ?>" <?= $selMill === $m['name'] ? 'selected' : '' ?>>
                                <?= esc($m['name']) ?><?= !empty($m['location']) ? ' (' . esc($m['location']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                        <?php if ($selMill !== '' && !in_array($selMill, $millNames, true)): ?>
                            <option value="<?= esc($selMill) ?>" selected><?= esc($selMill) ?></option>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Yarn Count <span class="text-danger">*</span></label>
                    <input type="text" name="yarn_count" class="form-control" value="<?= old('yarn_count', $purchase['yarn_count'] ?? '') ?>" required placeholder="e.g. 40s, 60s, 80s, 2/40s">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Material Type <span class="text-danger">*</span></label>
                    <input type="text" name="material_type" class="form-control" value="<?= old('material_type', $purchase['material_type'] ?? 'Cotton Yarn') ?>" required placeholder="e.g. Cotton, Polyester, Silk">
                </div>
                <?php
                    $selYarnType = old('yarn_type', $purchase['yarn_type'] ?? 'Raw');
                    $selColor    = old('color', $purchase['color'] ?? '');
                    if ($selYarnType === 'Raw' && $selColor === 'Raw') {
                        $selColor = '';
                    }
                ?>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Yarn Type <span class="text-danger">*</span></label>
                    <select name="yarn_type" id="yarnTypeSelect" class="form-select" required>
                        <option value="Raw" <?= $selYarnType === 'Raw' ? 'selected' : '' ?>>Raw Yarn</option>
                        <option value="Dyed" <?= $selYarnType === 'Dyed' ? 'selected' : '' ?>>Dyed Yarn</option>
                    </select>
                </div>
                <div class="col-md-4 mb-3 <?= $selYarnType === 'Dyed' ? '' : 'd-none' ?>" id="yarnColorWrap">
                    <div class="d-flex justify-content-between align-items-center">
                        <label class="form-label">Yarn Color <span class="text-danger">*</span></label>
                        <a href="<?= site_url('production/colors/create') ?>" target="_blank" class="small text-decoration-none"><i class="fas fa-plus"></i> Add Color</a>
                    </div>
                    <?php $colorNames = array_column($colors ?? [], 'name'); ?>
                    <select name="color" id="yarnColorInput" class="form-select" <?= $selYarnType === 'Dyed' ? 'required' : '' ?>>
                        <option value="">-- Select Color --</option>
                        <?php foreach ($colors ?? [] as $clr): ?>
                            <option value="<?= esc($clr['name']) ?>" data-palette="<?= esc($clr['color_palette'] ?? '') ?>" <?= $selColor === $clr['name'] ? 'selected' : '' ?>>
                                <?= esc($clr['name']) ?><?= !empty($clr['code']) ? ' (' . esc($clr['code']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                        <?php if ($selColor !== '' && !in_array($selColor, $colorNames, true)): ?>
                            <option value="<?= esc($selColor) ?>" data-palette="" selected><?= esc($selColor) ?></option>
                        <?php endif; ?>
                    </select>
                </div>
                <?php
                    $selDyeingFactory = (string) old('dyeing_factory_name', $purchase['dyeing_factory_name'] ?? '');
                    $allFactoryNames  = [];
                    foreach ($dyeingFactories ?? [] as $grpNames) {
                        foreach ($grpNames as $fn) {
                            $allFactoryNames[] = $fn;
                        }
                    }
                ?>
                <div class="col-md-4 mb-3 <?= $selYarnType === 'Dyed' ? '' : 'd-none' ?>" id="dyeingFactoryWrap">
                    <label class="form-label">Dyeing Factory Name</label>
                    <select name="dyeing_factory_name" id="dyeingFactorySelect" class="form-select select2">
                        <option value="">-- Select Dyeing Factory --</option>
                        <?php foreach ($dyeingFactories ?? [] as $grpLabel => $grpNames): ?>
                            <?php if (!empty($grpNames)): ?>
                                <optgroup label="<?= esc($grpLabel) ?>">
                                    <?php foreach ($grpNames as $fn): ?>
                                        <option value="<?= esc($fn) ?>" <?= $selDyeingFactory === $fn ? 'selected' : '' ?>>
                                            <?= esc($fn) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <?php if ($selDyeingFactory !== '' && !in_array($selDyeingFactory, $allFactoryNames, true)): ?>
                            <option value="<?= esc($selDyeingFactory) ?>" selected><?= esc($selDyeingFactory) ?></option>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Warp / Weft <span class="text-danger">*</span></label>
                    <select name="warp_weft" class="form-select" required>
                        <option value="Warp" <?= (old('warp_weft', $purchase['warp_weft'] ?? '') === 'Warp') ? 'selected' : '' ?>>Warp</option>
                        <option value="Weft" <?= (old('warp_weft', $purchase['warp_weft'] ?? '') === 'Weft') ? 'selected' : '' ?>>Weft</option>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">CSP (Strength)</label>
                    <input type="text" name="csp" class="form-control" value="<?= old('csp', $purchase['csp'] ?? '') ?>" placeholder="e.g. 2400, 2600">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Lot Number</label>
                    <input type="text" name="lot_number" class="form-control" value="<?= old('lot_number', $purchase['lot_number'] ?? '') ?>" placeholder="e.g. LOT-552">
                </div>

                <!-- Weight and Costing -->
                <div class="col-md-12 mt-3 mb-2"><h5 class="text-primary"><i class="fas fa-coins"></i> Weight & Costing</h5><hr></div>

                <div class="col-md-2 mb-3">
                    <label class="form-label">Number of Bags</label>
                    <input type="number" name="number_bags" id="number_bags" class="form-control" value="<?= old('number_bags', $purchase['number_bags'] ?? '0') ?>">
                </div>
                <div class="col-md-2 mb-3">
                    <label class="form-label">Number of Cones</label>
                    <input type="number" name="number_cones" id="number_cones" class="form-control" value="<?= old('number_cones', $purchase['number_cones'] ?? '0') ?>">
                </div>
                <div class="col-md-2 mb-3">
                    <label class="form-label">Weight per Bag (Kg)</label>
                    <input type="number" step="any" id="weight_per_bag" class="form-control" value="<?= isset($purchase) && ($purchase['number_bags'] ?? 0) > 0 ? number_format($purchase['total_weight_kg'] / $purchase['number_bags'], 2, '.', '') : '' ?>" placeholder="Optional helper">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Total Weight (Kg) <span class="text-danger">*</span></label>
                    <input type="number" step="any" name="total_weight_kg" id="total_weight_kg" class="form-control" value="<?= old('total_weight_kg', $purchase['total_weight_kg'] ?? '') ?>" required placeholder="0.00">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Rate per Kg <span class="text-danger">*</span></label>
                    <input type="number" step="any" name="rate_per_kg" id="rate_per_kg" class="form-control" value="<?= old('rate_per_kg', $purchase['rate_per_kg'] ?? '') ?>" required placeholder="₹ 0.00">
                </div>
                <input type="hidden" name="gst_percent" id="gst_percent" value="0">
                <div class="col-md-3 mb-3">
                    <label class="form-label">Transport Charges</label>
                    <input type="number" step="any" name="transport_charges" id="transport_charges" class="form-control" value="<?= old('transport_charges', $purchase['transport_charges'] ?? '0.00') ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Other Charges</label>
                    <input type="number" step="any" name="other_charges" id="other_charges" class="form-control" value="<?= old('other_charges', $purchase['other_charges'] ?? '0.00') ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Warehouse Location</label>
                    <input type="text" name="warehouse_location" class="form-control" value="<?= old('warehouse_location', $purchase['warehouse_location'] ?? 'Main Warehouse') ?>" placeholder="e.g. Warehouse A">
                </div>

                <div class="col-md-12 mt-3">
                    <div class="card card-outline card-success bg-light">
                        <div class="card-body py-3">
                            <h6 class="text-success mb-3"><i class="fas fa-calculator"></i> Live Landed Cost Estimation</h6>
                            <div class="row g-3 text-center">
                                <div class="col-md-3 mb-2">
                                    <span class="text-muted d-block text-sm">Base Value</span>
                                    <h5 id="lbl_base_value" class="mb-0 font-weight-bold">₹0.00</h5>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <span class="text-muted d-block text-sm">Transport per Kg</span>
                                    <h5 id="lbl_transport_per_kg" class="mb-0 font-weight-bold">₹0.00</h5>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <span class="text-muted d-block text-sm">Other Charges per Kg</span>
                                    <h5 id="lbl_other_per_kg" class="mb-0 font-weight-bold">₹0.00</h5>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <span class="text-muted d-block text-sm">Landed Cost / Kg</span>
                                    <h5 id="lbl_landed_excl_tax" class="mb-0 text-primary font-weight-bold">₹0.00</h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-footer text-end">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Purchase Invoice</button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    $(document).ready(function() {
        var $bags = $('#number_bags');
        var $weightPerBag = $('#weight_per_bag');
        var $totalWeight = $('#total_weight_kg');
        var $rate = $('#rate_per_kg');
        var $transport = $('#transport_charges');
        var $other = $('#other_charges');

        // Auto-calculate Total Weight from Bags * Weight per Bag
        function calculateTotalWeight() {
            var bagsVal = parseFloat($bags.val()) || 0;
            var wpbVal = parseFloat($weightPerBag.val()) || 0;
            if (bagsVal > 0 && wpbVal > 0) {
                $totalWeight.val((bagsVal * wpbVal).toFixed(2));
            }
            calculateLandedCost();
        }

        $bags.on('input', calculateTotalWeight);
        $weightPerBag.on('input', calculateTotalWeight);
        $totalWeight.on('input', calculateLandedCost);
        $rate.on('input', calculateLandedCost);
        $transport.on('input', calculateLandedCost);
        $other.on('input', calculateLandedCost);

        // Live Landed Cost Calculation
        function calculateLandedCost() {
            var weight = parseFloat($totalWeight.val()) || 0;
            var rateVal = parseFloat($rate.val()) || 0;
            var transportVal = parseFloat($transport.val()) || 0;
            var otherVal = parseFloat($other.val()) || 0;

            var baseValue = weight * rateVal;
            var totalExclTax = baseValue + transportVal + otherVal;

            var transportPerKg = weight > 0 ? (transportVal / weight) : 0;
            var otherPerKg = weight > 0 ? (otherVal / weight) : 0;
            var landedExclTaxPerKg = weight > 0 ? (totalExclTax / weight) : 0;

            $('#lbl_base_value').text('₹' + baseValue.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
            $('#lbl_transport_per_kg').text('₹' + transportPerKg.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
            $('#lbl_other_per_kg').text('₹' + otherPerKg.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
            $('#lbl_landed_excl_tax').text('₹' + landedExclTaxPerKg.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
        }

        // Initial calculation
        calculateLandedCost();

        function formatColorOption(state) {
            if (!state.id) return state.text;
            var palette = $(state.element).data('palette') || '';
            var $wrap = $('<span class="d-inline-flex align-items-center gap-2"></span>');
            if (palette) {
                $wrap.append(
                    $('<span></span>').css({
                        display: 'inline-block',
                        width: '14px',
                        height: '14px',
                        borderRadius: '3px',
                        border: '1px solid rgba(0,0,0,0.25)',
                        backgroundColor: palette,
                        flexShrink: 0
                    })
                );
            }
            $wrap.append($('<span></span>').text(state.text));
            return $wrap;
        }

        if ($.fn.select2) {
            $('#yarnColorInput').select2({
                theme: 'bootstrap-5',
                width: '100%',
                templateResult: formatColorOption,
                templateSelection: formatColorOption
            });
        }

        function toggleYarnColorField() {
            var isDyed = ($('#yarnTypeSelect').val() === 'Dyed');
            $('#yarnColorWrap').toggleClass('d-none', !isDyed);
            $('#dyeingFactoryWrap').toggleClass('d-none', !isDyed);
            $('#yarnColorInput').prop('required', isDyed);
            if (!isDyed) {
                $('#yarnColorInput').val('').trigger('change.select2');
                $('#dyeingFactorySelect').val('').trigger('change.select2');
            } else {
                $('#yarnColorInput').trigger('change.select2');
                $('#dyeingFactorySelect').trigger('change.select2');
            }
        }
        $('#yarnTypeSelect').on('change', toggleYarnColorField);
        toggleYarnColorField();

        // Supplier -> Invoice Number cascading + Others handling
        var $supSel     = $('#supplierSelect');
        var $supWrap    = $('#customSupplierWrap');
        var $supInput   = $('#customSupplierInput');
        var $invSel     = $('#invoiceSelect');
        var $invWrap    = $('#customInvoiceWrap');
        var $invInput   = $('#customInvoiceInput');
        var initialInv  = <?= json_encode($rawInvoice) ?>;
        var billsUrl    = '<?= site_url('production/yarn-purchases/supplier-bills') ?>/';

        function toggleCustomInvoice() {
            var isOther = ($invSel.val() === '__other__');
            $invWrap.toggleClass('d-none', !isOther);
            $invInput.prop('required', isOther);
            if (!isOther) {
                $invInput.val('');
            }
        }

        function setInvoiceOptions(optionsHtml, selectedVal) {
            $invSel.html(optionsHtml);
            if (selectedVal !== undefined && selectedVal !== null) {
                $invSel.val(selectedVal);
            }
            $invSel.trigger('change.select2');
            toggleCustomInvoice();
        }

        function onSupplierChanged(preselectInvoice) {
            var val = $supSel.val();
            var isOtherSup = (val === '__other__');
            $supWrap.toggleClass('d-none', !isOtherSup);
            $supInput.prop('required', isOtherSup);
            if (!isOtherSup) {
                $supInput.val('');
            }

            if (!val) {
                setInvoiceOptions('<option value="">-- Select Supplier First --</option><option value="__other__">Others</option>', '');
                return;
            }

            if (isOtherSup) {
                setInvoiceOptions('<option value="__other__">Others</option>', '__other__');
                if (preselectInvoice && preselectInvoice !== '__other__') {
                    $invInput.val(preselectInvoice);
                }
                return;
            }

            var opt = $supSel.find('option:selected');
            var vendorId = opt.data('vendor-id');
            if (!vendorId) {
                setInvoiceOptions('<option value="">-- Select Invoice --</option><option value="__other__">Others</option>', '');
                return;
            }

            setInvoiceOptions('<option value="">Loading invoices...</option>', '');
            fetch(billsUrl + encodeURIComponent(vendorId))
                .then(function(r) { return r.json(); })
                .then(function(bills) {
                    var html = '<option value="">-- Select Invoice --</option>';
                    var foundPre = false;
                    (bills || []).forEach(function(b) {
                        var bNo = b.bill_number || '';
                        if (!bNo) return;
                        var bDate = b.bill_date ? b.bill_date.split('-').reverse().join('/') : '';
                        var label = bNo + (bDate ? ' (' + bDate + ')' : '');
                        var escVal = $('<div>').text(bNo).html();
                        var escLbl = $('<div>').text(label).html();
                        html += '<option value="' + escVal + '">' + escLbl + '</option>';
                        if (preselectInvoice && preselectInvoice === bNo) {
                            foundPre = true;
                        }
                    });
                    html += '<option value="__other__">Others</option>';

                    if (preselectInvoice && preselectInvoice !== '') {
                        if (foundPre) {
                            setInvoiceOptions(html, preselectInvoice);
                        } else {
                            setInvoiceOptions(html, '__other__');
                            if (preselectInvoice !== '__other__') {
                                $invInput.val(preselectInvoice);
                            }
                        }
                    } else {
                        setInvoiceOptions(html, '');
                    }
                })
                .catch(function() {
                    setInvoiceOptions('<option value="">-- Select Invoice --</option><option value="__other__">Others</option>', '');
                });
        }

        $supSel.on('change', function() { onSupplierChanged(''); });
        $invSel.on('change', toggleCustomInvoice);

        // Initialize on load (for Edit / validation retry)
        if ($supSel.val()) {
            onSupplierChanged(initialInv);
        } else {
            toggleCustomInvoice();
        }
    });
</script>
<?= $this->endSection() ?>
