<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= isset($vendor) ? lang("App.edit") . ' Vendor' : lang("App.add_new") . ' Vendor' ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-2">
    <div class="col-sm-6">
        <h1><?= isset($vendor) ? '<?= lang("App.edit") ?> Vendor' : '<?= lang("App.add_new") ?> Vendor' ?></h1>
    </div>
    <div class="col-sm-6">
        <a href="<?= site_url('vendors') ?>" class="btn btn-secondary float-sm-end"><?= lang("App.back") ?></a>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <form action="<?= isset($vendor) ? site_url('vendors/update/'.$vendor['id']) : site_url('vendors/store') ?>" method="post">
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
                <!-- Basic Information -->
                <div class="col-md-12 mb-2"><h5 class="text-primary"><i class="fas fa-info-circle"></i> Basic Information</h5><hr></div>
                
                <div class="col-md-4 mb-3">
                    <label class="form-label">Vendor/Company Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="<?= old('name', $vendor['name'] ?? '') ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Contact Person</label>
                    <input type="text" name="contact_person" class="form-control" value="<?= old('contact_person', $vendor['contact_person'] ?? '') ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="active" <?= (old('status', $vendor['status'] ?? '') === 'active') ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= (old('status', $vendor['status'] ?? '') === 'inactive') ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">Phone <span class="text-danger">*</span></label>
                    <input type="text" name="phone" class="form-control" value="<?= old('phone', $vendor['phone'] ?? '') ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">WhatsApp Number</label>
                    <input type="text" name="whatsapp_number" class="form-control" value="<?= old('whatsapp_number', $vendor['whatsapp_number'] ?? '') ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Telegram Chat ID</label>
                    <div class="input-group">
                        <input type="text" name="telegram_chat_id" id="vendorTelegramChatId" class="form-control" value="<?= old('telegram_chat_id', $vendor['telegram_chat_id'] ?? '') ?>" placeholder="e.g. 123456789 or @channel">
                        <button type="button" class="btn btn-outline-info" onclick="openVendorTgPicker()" title="Pick from Bot Subscribers">
                            <i class="fab fa-telegram-plane"></i> Pick
                        </button>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= old('email', $vendor['email'] ?? '') ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Website</label>
                    <input type="url" name="website" class="form-control" value="<?= old('website', $vendor['website'] ?? '') ?>" placeholder="https://">
                </div>

                <!-- GST & Tax Details -->
                <div class="col-md-12 mt-3 mb-2"><h5 class="text-primary"><i class="fas fa-file-invoice-dollar"></i> GST & Tax Details</h5><hr></div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">GST Registration Type <span class="text-danger">*</span></label>
                    <select name="gst_type" class="form-select" required>
                        <?php foreach(['Regular', 'Composition', 'Unregistered'] as $type): ?>
                            <option value="<?= $type ?>" <?= (old('gst_type', $vendor['gst_type'] ?? '') === $type) ? 'selected' : '' ?>><?= $type ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">GSTIN</label>
                    <input type="text" name="gstin" class="form-control" value="<?= old('gstin', $vendor['gstin'] ?? '') ?>" maxlength="15">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">PAN Number</label>
                    <input type="text" name="pan_number" class="form-control" value="<?= old('pan_number', $vendor['pan_number'] ?? '') ?>" maxlength="10">
                </div>

                <!-- Financial Details -->
                <div class="col-md-12 mt-3 mb-2"><h5 class="text-primary"><i class="fas fa-coins"></i> Financial Information</h5><hr></div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Opening Balance</label>
                    <input type="number" step="any" name="opening_balance" class="form-control" value="<?= old('opening_balance', $vendor['opening_balance'] ?? '0.00') ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Balance Type</label>
                    <select name="balance_type" class="form-select">
                        <option value="Cr" <?= (old('balance_type', $vendor['balance_type'] ?? '') === 'Cr') ? 'selected' : '' ?>>Credit (Payable)</option>
                        <option value="Dr" <?= (old('balance_type', $vendor['balance_type'] ?? '') === 'Dr') ? 'selected' : '' ?>>Debit (Receivable/Advance)</option>
                    </select>
                </div>

                <!-- Bank Account Details -->
                <div class="col-md-12 mt-3 mb-2"><h5 class="text-primary"><i class="fas fa-university"></i> Bank Account Details (For Payments)</h5><hr></div>

                <div class="col-md-3 mb-3">
                    <label class="form-label">Bank Name</label>
                    <input type="text" name="bank_name" class="form-control" value="<?= old('bank_name', $vendor['bank_name'] ?? '') ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Account Number</label>
                    <input type="text" name="bank_account_no" class="form-control" value="<?= old('bank_account_no', $vendor['bank_account_no'] ?? '') ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">IFSC Code</label>
                    <input type="text" name="bank_ifsc" class="form-control" value="<?= old('bank_ifsc', $vendor['bank_ifsc'] ?? '') ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Branch Name</label>
                    <input type="text" name="bank_branch" class="form-control" value="<?= old('bank_branch', $vendor['bank_branch'] ?? '') ?>">
                </div>

                <!-- Address Information -->
                <div class="col-md-12 mt-3 mb-2"><h5 class="text-primary"><i class="fas fa-map-marker-alt"></i> Address Information</h5><hr></div>

                <div class="col-md-12">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Address Line 1 <span class="text-danger">*</span></label>
                            <input type="text" name="address_line1" class="form-control" value="<?= old('address_line1', $billing_address['address_line1'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Address Line 2</label>
                            <input type="text" name="address_line2" class="form-control" value="<?= old('address_line2', $billing_address['address_line2'] ?? '') ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">City <span class="text-danger">*</span></label>
                            <input type="text" name="address_city" class="form-control" value="<?= old('address_city', $billing_address['city'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Pincode <span class="text-danger">*</span></label>
                            <input type="text" name="address_pincode" class="form-control" value="<?= old('address_pincode', $billing_address['pincode'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">State <span class="text-danger">*</span></label>
                            <select name="address_state_id" class="form-select" required>
                                <option value="">Select State</option>
                                <?php foreach($states as $state): ?>
                                    <option value="<?= $state['id'] ?>" <?= (old('address_state_id', $billing_address['state_id'] ?? '') == $state['id']) ? 'selected' : '' ?>>
                                        <?= esc($state['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="col-md-12 mb-3">
                    <label class="form-label">Additional Notes</label>
                    <textarea name="notes" class="form-control" rows="2"><?= old('notes', $vendor['notes'] ?? '') ?></textarea>
                </div>
            </div>
        </div>
        <div class="card-footer text-end">
            <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-save"></i> Save Vendor Record</button>
        </div>
    </form>
</div>

<div class="modal fade" id="vendorTgPickerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-info text-white py-2">
                <h5 class="modal-title fs-6 fw-bold"><i class="fab fa-telegram-plane me-2"></i>Pick Telegram Subscriber</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small text-muted">Users who started your Telegram bot:</span>
                    <button type="button" class="btn btn-sm btn-outline-info" onclick="loadVendorTgSubscribers()"><i class="fas fa-sync-alt me-1"></i> Refresh</button>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Name</th><th>Username</th><th>Chat ID</th><th>Linked Vendor</th><th></th></tr>
                        </thead>
                        <tbody id="vendorTgPickerBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
function openVendorTgPicker() {
    const el = document.getElementById('vendorTgPickerModal');
    if (el) bootstrap.Modal.getOrCreateInstance(el).show();
    loadVendorTgSubscribers();
}
function loadVendorTgSubscribers() {
    const tbody = document.getElementById('vendorTgPickerBody');
    if (tbody) tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-3">Loading...</td></tr>';
    fetch('<?= site_url('settings/telegram-subscribers') ?>?refresh=1')
        .then(r => r.json())
        .then(data => {
            const subs = data.subscribers || [];
            if (!subs.length) {
                tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-3">No subscribers found yet.</td></tr>';
                return;
            }
            tbody.innerHTML = subs.map(s => {
                const name = [s.first_name, s.last_name].filter(Boolean).join(' ') || 'Telegram User';
                const uname = s.username ? '@' + s.username : '-';
                const cid = String(s.chat_id || '').replace(/'/g, "\\'");
                return `<tr>
                    <td>${name.replace(/</g, '&lt;')}</td>
                    <td>${uname.replace(/</g, '&lt;')}</td>
                    <td><code>${cid}</code></td>
                    <td class="small text-muted">${(s.vendor_name || '-').replace(/</g, '&lt;')}</td>
                    <td class="text-end"><button type="button" class="btn btn-sm btn-primary" onclick="selectVendorTgChatId('${cid}')">Select</button></td>
                </tr>`;
            }).join('');
        })
        .catch(() => {
            if (tbody) tbody.innerHTML = '<tr><td colspan="5" class="text-center text-danger py-3">Failed to load subscribers.</td></tr>';
        });
}
function selectVendorTgChatId(chatId) {
    const inp = document.getElementById('vendorTelegramChatId');
    if (inp) inp.value = chatId;
    const el = document.getElementById('vendorTgPickerModal');
    if (el) bootstrap.Modal.getOrCreateInstance(el).hide();
}
</script>
<?= $this->endSection() ?>
