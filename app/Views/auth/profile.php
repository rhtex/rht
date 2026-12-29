<?= $this->extend('layouts/master') ?>

<?= $this->section('content') ?>
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h3 mb-0 fw-bold text-dark"><i class="fas fa-user-circle text-primary me-2"></i><?= lang('App.my_profile') ?></h1>
            <small class="text-muted"><?= lang('App.account_details') ?> &amp; <?= lang('App.employee_details') ?></small>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= site_url('profile/change_password') ?>" class="btn btn-primary btn-sm">
                <i class="fas fa-key me-1"></i> <?= lang('App.change_password') ?>
            </a>
        </div>
    </div>

    <div class="row g-3">
        <!-- Account Details -->
        <div class="col-lg-5">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-light fw-bold d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-id-badge text-primary me-1"></i> <?= lang('App.account_details') ?></span>
                    <span class="badge text-bg-<?= ($user['status'] ?? '') === 'active' ? 'success' : 'secondary' ?>">
                        <?= esc(ucfirst((string) ($user['status'] ?? 'active'))) ?>
                    </span>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3 mb-3 pb-3 border-bottom">
                        <?php if (!empty($employee['photo'])): ?>
                            <img src="<?= base_url($employee['photo']) ?>" alt="Profile Photo" class="rounded-circle border object-fit-cover" style="width: 64px; height: 64px;">
                        <?php else: ?>
                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold fs-4" style="width: 64px; height: 64px;">
                                <?= esc(strtoupper(substr((string) ($user['name'] ?? 'U'), 0, 1))) ?>
                            </div>
                        <?php endif; ?>
                        <div>
                            <h5 class="mb-0 fw-bold text-dark"><?= esc($user['name'] ?? '-') ?></h5>
                            <div class="text-muted small"><?= esc($user['email'] ?? '-') ?></div>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle mt-1">
                                <?= esc($user['role_name'] ?? 'User') ?>
                            </span>
                        </div>
                    </div>

                    <table class="table table-sm table-borderless mb-3">
                        <tr>
                            <th width="40%" class="text-muted"><?= lang('App.name') ?>:</th>
                            <td class="fw-semibold"><?= esc($user['name'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <th class="text-muted"><?= lang('App.email') ?>:</th>
                            <td><?= esc($user['email'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <th class="text-muted"><?= lang('App.role') ?>:</th>
                            <td><?= esc($user['role_name'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <th class="text-muted"><?= lang('App.last_login') ?>:</th>
                            <td><?= !empty($user['last_login_at']) ? date('d/m/Y h:i A', strtotime($user['last_login_at'])) : '-' ?></td>
                        </tr>
                    </table>

                    <a href="<?= site_url('profile/change_password') ?>" class="btn btn-outline-primary btn-sm w-100">
                        <i class="fas fa-key me-1"></i> <?= lang('App.change_password') ?>
                    </a>
                </div>
            </div>
        </div>

        <!-- Employee Details -->
        <div class="col-lg-7">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-light fw-bold d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-user-tie text-info me-1"></i> <?= lang('App.employee_details') ?></span>
                    <?php if (!empty($employee)): ?>
                        <span class="badge text-bg-<?= strtolower((string) ($employee['status'] ?? 'active')) === 'active' ? 'success' : 'secondary' ?>">
                            <?= esc(ucfirst((string) ($employee['status'] ?? 'Active'))) ?>
                        </span>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <?php if (!empty($employee)): ?>
                        <?php
                        $empName = trim(($employee['first_name'] ?? '') . ' ' . ($employee['last_name'] ?? ''));
                        $addrParts = array_filter([
                            $employee['address_line_1'] ?? '',
                            $employee['address_line_2'] ?? '',
                            $employee['village'] ?? '',
                            $employee['city'] ?? '',
                            $employee['state'] ?? '',
                            $employee['country'] ?? '',
                            $employee['pincode'] ?? '',
                        ]);
                        ?>
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <th width="35%" class="text-muted"><?= lang('App.employee_id') ?>:</th>
                                <td class="fw-semibold">#<?= (int) $employee['id'] ?></td>
                            </tr>
                            <tr>
                                <th class="text-muted"><?= lang('App.employee_name') ?>:</th>
                                <td class="fw-bold text-dark"><?= esc($empName ?: '-') ?></td>
                            </tr>
                            <?php if (!empty($employee['employee_role'])): ?>
                            <tr>
                                <th class="text-muted"><?= lang('App.employee_role') ?>:</th>
                                <td><span class="badge bg-light text-dark border"><?= esc($employee['employee_role']) ?></span></td>
                            </tr>
                            <?php endif; ?>
                            <tr>
                                <th class="text-muted"><?= lang('App.mobile_number') ?>:</th>
                                <td><?= esc($employee['mobile_number'] ?: '-') ?></td>
                            </tr>
                            <tr>
                                <th class="text-muted"><?= lang('App.email') ?>:</th>
                                <td><?= esc($employee['email'] ?: '-') ?></td>
                            </tr>
                            <tr>
                                <th class="text-muted"><?= lang('App.joining_date') ?>:</th>
                                <td><?= !empty($employee['joining_date']) ? date('d/m/Y', strtotime($employee['joining_date'])) : '-' ?></td>
                            </tr>
                            <tr>
                                <th class="text-muted"><?= lang('App.address') ?>:</th>
                                <td><?= !empty($addrParts) ? esc(implode(', ', $addrParts)) : '-' ?></td>
                            </tr>
                            <?php if (!empty($employee['guardian_first_name']) || !empty($employee['guardian_mobile_number'])): ?>
                            <tr>
                                <th class="text-muted">Guardian:</th>
                                <td>
                                    <?= esc(trim(($employee['guardian_first_name'] ?? '') . ' ' . ($employee['guardian_last_name'] ?? ''))) ?>
                                    <?= !empty($employee['guardian_mobile_number']) ? ' (' . esc($employee['guardian_mobile_number']) . ')' : '' ?>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </table>
                    <?php else: ?>
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-user-slash fa-2x mb-2 d-block opacity-50"></i>
                            No employee record is linked to your user account.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
