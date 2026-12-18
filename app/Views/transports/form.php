<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= isset($transport) ? lang("App.edit") . ' Transport' : lang("App.add_new") . ' Transport' ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0"><?= $title ?></h1>
            </div>
        </div>
    </div>
</div>

<div class="content">
    <div class="container-fluid">
        <div class="card">
            <div class="card-body">
                <?php $isEdit = isset($transport); ?>
                <form action="<?= $isEdit ? site_url('transports/update/'.$transport['id']) : site_url('transports/store') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Transport Name</label>
                            <input type="text" name="transport_name" class="form-control" value="<?= old('transport_name', $isEdit ? $transport['transport_name'] : '') ?>" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Transport Type</label>
                            <select name="transport_type" class="form-select" required>
                                <option value="Parcel Service" <?= old('transport_type', $isEdit ? ($transport['transport_type'] ?? 'Parcel Service') : 'Parcel Service') === 'Parcel Service' ? 'selected' : '' ?>>Parcel Service</option>
                                <option value="Courier Service" <?= old('transport_type', $isEdit ? ($transport['transport_type'] ?? '') : '') === 'Courier Service' ? 'selected' : '' ?>>Courier Service</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Transport Code</label>
                            <input type="text" name="transport_code" class="form-control" value="<?= old('transport_code', $isEdit ? $transport['transport_code'] : '') ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Zoho Transporter ID</label>
                            <input type="text" name="zoho_transporter_id" class="form-control" value="<?= old('zoho_transporter_id', $isEdit ? ($transport['zoho_transporter_id'] ?? '') : '') ?>" placeholder="e.g. 4600000000123">
                            <div class="form-text small text-muted">ID from Zoho Books / Inventory Transporters list.</div>
                        </div>

                        <?php
                            $existingParams = [];
                            if ($isEdit && !empty($transport['tracking_query_params'])) {
                                $decoded = json_decode((string) $transport['tracking_query_params'], true);
                                if (is_array($decoded)) {
                                    $existingParams = $decoded;
                                }
                            }
                            $oldKeys = old('tracking_param_key');
                            $oldVals = old('tracking_param_val');
                            if (is_array($oldKeys)) {
                                $existingParams = [];
                                foreach ($oldKeys as $idx => $ok) {
                                    $existingParams[] = ['key' => $ok, 'value' => $oldVals[$idx] ?? ''];
                                }
                            }
                        ?>
                        <div class="col-12 mb-3">
                            <div class="border rounded p-3 bg-light">
                                <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                    <label class="form-label fw-semibold mb-0"><i class="fas fa-link text-primary me-1"></i> Tracking URL &amp; Query Parameters</label>
                                    <span class="small text-muted">Use <code>{tracking_no}</code> as placeholder for the LR / Waybill / Tracking number</span>
                                </div>
                                <div class="mb-2">
                                    <input type="url" name="tracking_url" id="tracking_url_input" class="form-control"
                                           value="<?= esc(old('tracking_url', $isEdit ? ($transport['tracking_url'] ?? '') : '')) ?>"
                                           placeholder="https://courier.com/track or https://courier.com/track/{tracking_no}">
                                </div>
                                <div class="mb-2">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="small fw-semibold text-secondary">Query Parameters (Optional)</span>
                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" id="addTrackingParamBtn">
                                            <i class="fas fa-plus me-1"></i> Add Parameter
                                        </button>
                                    </div>
                                    <div id="trackingParamsContainer" class="d-flex flex-column gap-2">
                                        <?php foreach ($existingParams as $ep): ?>
                                            <div class="row g-2 align-items-center tracking-param-row">
                                                <div class="col-5">
                                                    <input type="text" name="tracking_param_key[]" class="form-control form-control-sm param-key" placeholder="Param name (e.g. awb, lrno)" value="<?= esc($ep['key'] ?? '') ?>">
                                                </div>
                                                <div class="col-6">
                                                    <input type="text" name="tracking_param_val[]" class="form-control form-control-sm param-val" placeholder="Value (e.g. {tracking_no})" value="<?= esc($ep['value'] ?? '') ?>">
                                                </div>
                                                <div class="col-1 text-end">
                                                    <button type="button" class="btn btn-sm btn-outline-danger remove-param-btn py-0 px-2" title="Remove"><i class="fas fa-times"></i></button>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <div class="small text-muted mt-2" id="trackingUrlPreviewWrap" style="display:none;">
                                    <span class="fw-semibold text-dark">Preview (sample <code>LR123456</code>):</span>
                                    <code id="trackingUrlPreview" class="text-primary text-break"></code>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label">Branch Name</label>
                            <input type="text" name="branch" class="form-control" value="<?= old('branch', $isEdit ? $transport['branch'] : '') ?>" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Branch Phone</label>
                            <input type="text" name="branch_phone_number" class="form-control" value="<?= old('branch_phone_number', $isEdit ? $transport['branch_phone_number'] : '') ?>" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Branch GST</label>
                            <input type="text" name="branch_gst_number" class="form-control" value="<?= old('branch_gst_number', $isEdit ? $transport['branch_gst_number'] : '') ?>">
                        </div>

                        <div class="col-md-12 mb-3">
                            <label class="form-label">Branch Address</label>
                            <textarea name="branch_address" class="form-control" rows="3" required><?= old('branch_address', $isEdit ? $transport['branch_address'] : '') ?></textarea>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">State</label>
                            <select name="state_id" id="state_id" class="form-control select2">
                                <option value="">Select State</option>
                                <?php foreach($states as $state): ?>
                                <option value="<?= $state['id'] ?>" <?= old('state_id', ($isEdit ? $transport['state_id'] : '')) == $state['id'] ? 'selected' : '' ?>>
                                    <?= $state['name'] ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Country</label>
                            <select name="country_id" id="country_id" class="form-control select2">
                                <option value="">Select Country</option>
                                <?php foreach($countries as $country): ?>
                                <option value="<?= $country['id'] ?>" <?= old('country_id', ($isEdit ? $transport['country_id'] : ($default_country_id ?? ''))) == $country['id'] ? 'selected' : '' ?>>
                                    <?= $country['name'] ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Update' : 'Save' ?></button>
                        <a href="<?= site_url('transports') ?>" class="btn btn-secondary"><?= lang("App.cancel") ?></a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    $('#country_id').change(function() {
        const countryId = $(this).val();
        if (countryId) {
            $.ajax({
                url: '<?= site_url('master-data/states/') ?>' + countryId,
                type: 'GET',
                dataType: 'json',
                success: function(data) {
                    $('#state_id').empty();
                    $('#state_id').append('<option value="">Select State</option>');
                    $.each(data, function(key, value) {
                        $('#state_id').append('<option value="' + value.id + '">' + value.name + '</option>');
                    });
                }
            });
        } else {
            $('#state_id').empty();
            $('#state_id').append('<option value="">Select State</option>');
        }
    });

    function buildPreview() {
        var base = ($('#tracking_url_input').val() || '').trim();
        if (!base) {
            $('#trackingUrlPreviewWrap').hide();
            return;
        }
        if (!/^https?:\/\//i.test(base)) {
            base = 'https://' + base.replace(/^\/+/, '');
        }
        var sample = 'LR123456';
        var hadPlaceholder = /\{(tracking_no|tracking_number|lr|waybill)\}/i.test(base);
        var url = base.replace(/\{(tracking_no|tracking_number|lr|waybill)\}/gi, sample);
        var params = [];
        $('#trackingParamsContainer .tracking-param-row').each(function() {
            var k = ($(this).find('.param-key').val() || '').trim();
            var v = ($(this).find('.param-val').val() || '');
            if (k) {
                v = v.trim() === '' ? sample : v.replace(/\{(tracking_no|tracking_number|lr|waybill)\}/gi, sample);
                params.push(encodeURIComponent(k) + '=' + encodeURIComponent(v));
            }
        });
        if (params.length > 0) {
            var sep = url.indexOf('?') !== -1 ? ((url.endsWith('?') || url.endsWith('&')) ? '' : '&') : '?';
            url += sep + params.join('&');
        } else if (!hadPlaceholder && (url.endsWith('=') || url.endsWith('/'))) {
            url += sample;
        }
        $('#trackingUrlPreview').text(url);
        $('#trackingUrlPreviewWrap').show();
    }

    $('#addTrackingParamBtn').on('click', function() {
        var row = '<div class="row g-2 align-items-center tracking-param-row">'
            + '<div class="col-5"><input type="text" name="tracking_param_key[]" class="form-control form-control-sm param-key" placeholder="Param name (e.g. awb, lrno)"></div>'
            + '<div class="col-6"><input type="text" name="tracking_param_val[]" class="form-control form-control-sm param-val" placeholder="Value (e.g. {tracking_no})" value="{tracking_no}"></div>'
            + '<div class="col-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger remove-param-btn py-0 px-2" title="Remove"><i class="fas fa-times"></i></button></div>'
            + '</div>';
        $('#trackingParamsContainer').append(row);
        buildPreview();
    });

    $(document).on('click', '.remove-param-btn', function() {
        $(this).closest('.tracking-param-row').remove();
        buildPreview();
    });

    $(document).on('input', '#tracking_url_input, .param-key, .param-val', buildPreview);
    buildPreview();
});
</script>
<?= $this->endSection() ?>
