<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?><?= lang("App.add_new") ?> Employee<?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="row mb-2">
    <div class="col-sm-6">
        <h1><?= lang("App.add_new") ?> Employee</h1>
    </div>
    <div class="col-sm-6">
        <a href="<?= site_url('employees') ?>" class="btn btn-secondary float-sm-end">Back to List</a>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-primary card-outline">
    <form action="<?= site_url('employees/store') ?>" method="post" enctype="multipart/form-data">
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

            <!-- Personal Info -->
            <h5 class="text-primary mb-3">Personal Information</h5>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">First Name <span class="text-danger fw-bold">* <small>(Required)</small></span></label>
                    <input type="text" class="form-control" name="first_name" value="<?= old('first_name') ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Last Name <span class="text-danger fw-bold">* <small>(Required)</small></span></label>
                    <input type="text" class="form-control" name="last_name" value="<?= old('last_name') ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" name="email" value="<?= old('email') ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Telegram Chat ID</label>
                    <div class="input-group">
                        <input type="text" class="form-control" name="telegram_chat_id" id="employeeTelegramChatId" value="<?= old('telegram_chat_id') ?>" placeholder="e.g. 123456789">
                        <button type="button" class="btn btn-outline-info" onclick="openEmployeeTgPicker()" title="Pick from Bot Subscribers">
                            <i class="fab fa-telegram-plane"></i> Pick
                        </button>
                    </div>
                </div>
            
                <div class="col-md-4 mb-3">
                    <label class="form-label">Mobile Number <span class="text-danger fw-bold">* <small>(Required)</small></span></label>
                    <input type="text" class="form-control" name="mobile_number" value="<?= old('mobile_number') ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Joining Date <span class="text-danger fw-bold">* <small>(Required)</small></span></label>
                    <input type="date" class="form-control" name="joining_date" value="<?= old('joining_date') ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Status <span class="text-danger fw-bold">* <small>(Required)</small></span></label>
                    <select name="status" class="form-select" required>
                        <option value="active" selected>Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label"><?= lang('App.employment_type') ?> <span class="text-danger fw-bold">* <small>(Required)</small></span></label>
                    <select name="employment_type" class="form-select" required>
                        <option value="Permanent" selected><?= lang('App.permanent') ?></option>
                        <option value="Temporary"><?= lang('App.temporary') ?></option>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Employee Role <span class="text-danger fw-bold">* <small>(Required)</small></span></label>
                    <?php $selEmpRole = old('employee_role', 'Staff'); ?>
                    <select name="employee_role" class="form-select" required>
                        <?php foreach (['Owner', 'Manager', 'Staff', 'Driver', 'Folder'] as $roleOpt): ?>
                            <option value="<?= esc($roleOpt) ?>" <?= $selEmpRole === $roleOpt ? 'selected' : '' ?>><?= esc($roleOpt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Basic Salary <span class="text-danger fw-bold">* <small>(Required)</small></span></label>
                    <input type="number" step="any" class="form-control" name="basic_salary" value="<?= old('basic_salary') ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Daily Working Hours <span class="text-danger fw-bold">* <small>(Required)</small></span></label>
                    <input type="number" step="any" class="form-control" name="daily_working_hours" value="<?= old('daily_working_hours', '8.00') ?>" required>
                </div>
            </div>

            <!-- Guardian Info -->
            <h5 class="text-primary mb-3 mt-4">Guardian Information</h5>
            <div class="row">
                <div class="col-md-3 mb-3">
                    <label class="form-label">First Name</label>
                    <input type="text" class="form-control" name="guardian_first_name" value="<?= old('guardian_first_name') ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Last Name</label>
                    <input type="text" class="form-control" name="guardian_last_name" value="<?= old('guardian_last_name') ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Relationship</label>
                    <select name="guardian_type" class="form-select">
                        <option value="Father">Father</option>
                        <option value="Mother">Mother</option>
                        <option value="Husband">Husband</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Guardian Mobile</label>
                    <input type="text" class="form-control" name="guardian_mobile_number" value="<?= old('guardian_mobile_number') ?>">
                </div>
            </div>
            
            <!-- Address Info -->
            <h5 class="text-primary mb-3 mt-4">Address Details</h5>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Address Line 1</label>
                    <input type="text" class="form-control" name="address_line_1" value="<?= old('address_line_1') ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Address Line 2</label>
                    <input type="text" class="form-control" name="address_line_2" value="<?= old('address_line_2') ?>">
                </div>
            </div>
            <div class="row">
                <div class="col-md-3 mb-3">
                    <label class="form-label">Village</label>
                    <input type="text" class="form-control" name="village" value="<?= old('village') ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">City</label>
                    <input type="text" class="form-control" name="city" value="<?= old('city') ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">State</label>
                    <select name="state_id" id="state_id" class="form-select select2">
                        <option value="">Select State</option>
                        <?php foreach($states as $state): ?>
                            <option value="<?= $state['id'] ?>" <?= old('state_id') == $state['id'] ? 'selected' : '' ?>><?= $state['name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Country</label>
                    <select name="country_id" id="country_id" class="form-select select2">
                        <option value="">Select Country</option>
                        <?php foreach($countries as $country): ?>
                            <option value="<?= $country['id'] ?>" <?= old('country_id', $default_country_id) == $country['id'] ? 'selected' : '' ?>><?= $country['name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Pincode</label>
                    <input type="text" class="form-control" name="pincode" value="<?= old('pincode') ?>">
                </div>
            </div>

            <!-- Documents -->
            <h5 class="text-primary mb-3 mt-4">Documents & Photos</h5>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Employee Photo <span class="text-danger fw-bold">* <small>(Required)</small></span></label>
                    <input type="file" class="form-control" name="photo" accept="image/*" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Address Proof Type</label>
                    <select name="address_proof_type" class="form-select">
                        <option value="Aadhar">Aadhar Card</option>
                        <option value="Voter ID">Voter ID</option>
                        <option value="Driving License">Driving License</option>
                        <option value="Passport">Passport</option>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Proof Number</label>
                    <input type="text" class="form-control" name="address_proof_number" value="<?= old('address_proof_number') ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Proof Front Image</label>
                    <input type="file" class="form-control" name="address_proof_front_image" accept="image/*">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Proof Back Image</label>
                    <input type="file" class="form-control" name="address_proof_back_image" accept="image/*">
                </div>
            </div>

        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary"><?= lang("App.save") ?> Employee</button>
        </div>
    </form>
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
});
</script>
<div class="modal fade" id="employeeTgPickerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-info text-white py-2">
                <h5 class="modal-title fs-6 fw-bold"><i class="fab fa-telegram-plane me-2"></i>Pick Telegram Subscriber</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small text-muted">Users who started your Telegram bot:</span>
                    <button type="button" class="btn btn-sm btn-outline-info" onclick="loadEmployeeTgSubscribers()"><i class="fas fa-sync-alt me-1"></i> Refresh</button>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Name</th><th>Username</th><th>Chat ID</th><th>Linked To</th><th></th></tr>
                        </thead>
                        <tbody id="employeeTgPickerBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
function openEmployeeTgPicker() {
    const el = document.getElementById('employeeTgPickerModal');
    if (el) bootstrap.Modal.getOrCreateInstance(el).show();
    loadEmployeeTgSubscribers();
}
function loadEmployeeTgSubscribers() {
    const tbody = document.getElementById('employeeTgPickerBody');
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
                const linked = [s.vendor_name ? 'Vendor: ' + s.vendor_name : '', s.customer_name ? 'Customer: ' + s.customer_name : '', s.employee_name ? 'Employee: ' + s.employee_name : ''].filter(Boolean).join(' | ') || '-';
                return `<tr>
                    <td>${name.replace(/</g, '&lt;')}</td>
                    <td>${uname.replace(/</g, '&lt;')}</td>
                    <td><code>${cid}</code></td>
                    <td class="small text-muted">${linked.replace(/</g, '&lt;')}</td>
                    <td class="text-end"><button type="button" class="btn btn-sm btn-primary" onclick="selectEmployeeTgChatId('${cid}')">Select</button></td>
                </tr>`;
            }).join('');
        })
        .catch(() => {
            if (tbody) tbody.innerHTML = '<tr><td colspan="5" class="text-center text-danger py-3">Failed to load subscribers.</td></tr>';
        });
}
function selectEmployeeTgChatId(chatId) {
    const inp = document.getElementById('employeeTelegramChatId');
    if (inp) inp.value = chatId;
    const el = document.getElementById('employeeTgPickerModal');
    if (el) bootstrap.Modal.getOrCreateInstance(el).hide();
}
</script>
<?= $this->endSection() ?>
