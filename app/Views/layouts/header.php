<nav class="app-header navbar navbar-expand bg-body-secondary shadow-sm" data-bs-theme="dark">
    <div class="container-fluid">
        <!-- Start Navbar Links -->
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button">
                    <i class="fas fa-bars"></i>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= site_url('dashboard') ?>" class="nav-link" title="<?= lang('App.home') ?>">
                    <i class="fas fa-home me-1"></i><span><?= lang('App.home') ?></span>
                </a>
            </li>
        </ul>
        <!-- End Navbar Links -->

        <!-- Start Navbar Links -->
        <ul class="navbar-nav ms-auto">
            <?php
                $canCalNotif    = can('calendar.view') || session('role') === 'admin';
                $canChequeNotif = can('cheque_deposit.view') || session('role') === 'admin';
                $canBillNotif   = can('bill.view') || session('role') === 'admin';
                $canInvNotif    = can('invoice.view') || session('role') === 'admin';
            ?>
            <?php if ($canCalNotif || $canChequeNotif || $canBillNotif || $canInvNotif): ?>
                <?php
                    $hdrBillModel       = $canBillNotif ? new \App\Models\BillModel() : null;
                    $hdrInvModel        = $canInvNotif ? new \App\Models\InvoiceModel() : null;
                    $hdrNotifications   = $canCalNotif ? (new \App\Models\CalendarReminderModel())->getPendingNotifications() : [];
                    $hdrChequeNotifs    = $canChequeNotif ? (new \App\Models\ChequeDepositModel())->getPendingNotifications() : [];
                    $hdrBillCopyNotifs  = $hdrBillModel ? $hdrBillModel->getPendingCopyNotifications(30, 20) : [];
                    $hdrBillTrNotifs    = $hdrBillModel ? $hdrBillModel->getPendingTransportNotifications(20) : [];
                    $hdrInvTrNotifs     = $hdrInvModel ? $hdrInvModel->getPendingTransportNotifications(30, 20) : [];
                    $hdrNotifCount      = count($hdrNotifications) + count($hdrChequeNotifs) + count($hdrBillCopyNotifs) + count($hdrBillTrNotifs) + count($hdrInvTrNotifs);
                    $hdrToday           = date('Y-m-d');
                    $hdrOverdueCount    = 0;
                    foreach ($hdrNotifications as $hn) {
                        if ((string) $hn['reminder_date'] < $hdrToday) {
                            $hdrOverdueCount++;
                        }
                    }
                    foreach ($hdrChequeNotifs as $hc) {
                        $hcDueDate = !empty($hc['deposit_date']) ? (string) $hc['deposit_date'] : (string) $hc['cheque_date'];
                        if ($hcDueDate < $hdrToday) {
                            $hdrOverdueCount++;
                        }
                    }
                    foreach ($hdrBillCopyNotifs as $hbc) {
                        if ((string) ($hbc['bill_date'] ?? '') < $hdrToday) {
                            $hdrOverdueCount++;
                        }
                    }
                    foreach ($hdrBillTrNotifs as $hbt) {
                        if ((string) ($hbt['bill_date'] ?? '') < $hdrToday) {
                            $hdrOverdueCount++;
                        }
                    }
                    foreach ($hdrInvTrNotifs as $hit) {
                        if ((string) ($hit['invoice_date'] ?? '') < $hdrToday) {
                            $hdrOverdueCount++;
                        }
                    }
                ?>
                <!-- Notifications Dropdown -->
                <li class="nav-item dropdown">
                    <a class="nav-link position-relative" data-bs-toggle="dropdown" href="#" role="button" aria-expanded="false" aria-label="Notifications" title="Notifications">
                        <i class="fas fa-bell"></i>
                        <?php if ($hdrNotifCount > 0): ?>
                            <span class="badge bg-<?= $hdrOverdueCount > 0 ? 'danger' : 'warning text-dark' ?> navbar-badge rounded-pill" style="font-size: 0.65rem;">
                                <?= $hdrNotifCount > 99 ? '99+' : $hdrNotifCount ?>
                            </span>
                        <?php endif; ?>
                    </a>
                    <div class="dropdown-menu dropdown-menu-lg dropdown-menu-end p-0 shadow hdr-notif-dropdown" data-bs-theme="light" style="width: 350px; max-width: 92vw;">
                        <div class="dropdown-header bg-light d-flex justify-content-between align-items-center py-2 px-3 border-bottom">
                            <span class="fw-bold text-dark"><i class="fas fa-bell text-warning me-1"></i> Notifications</span>
                            <span class="badge bg-<?= $hdrOverdueCount > 0 ? 'danger' : 'primary' ?> rounded-pill"><?= $hdrNotifCount ?></span>
                        </div>
                        <div class="hdr-notif-list" style="max-height: 360px; overflow-y: auto;">
                            <?php if ($hdrNotifCount === 0): ?>
                                <div class="text-center text-muted py-4 px-3 small">
                                    <i class="fas fa-check-circle text-success fa-lg mb-1 d-block"></i>
                                    No pending tasks or undeposited cheques for today or past days.
                                </div>
                            <?php else: ?>
                                <?php foreach ($hdrChequeNotifs as $hc): ?>
                                    <?php
                                        $hcDueDate      = !empty($hc['deposit_date']) ? (string) $hc['deposit_date'] : (string) $hc['cheque_date'];
                                        $hcOverdue      = $hcDueDate < $hdrToday;
                                        $hcRescheduled  = (($hc['status'] ?? '') === 'Rescheduled');
                                    ?>
                                    <a href="<?= site_url('cheque_deposits/view/' . $hc['id']) ?>" class="dropdown-item py-2 px-3 border-bottom <?= $hcOverdue ? 'bg-danger-subtle bg-opacity-25' : '' ?>" style="white-space: normal;">
                                        <div class="d-flex justify-content-between align-items-start gap-2">
                                            <span class="fw-semibold text-dark small flex-grow-1" style="min-width: 0; line-height: 1.35; word-break: break-word;">
                                                <i class="fas fa-money-check-alt text-info me-1"></i>Cheque #<?= esc($hc['cheque_number']) ?> — <?= esc($hc['customer_name'] ?? 'Customer') ?>
                                            </span>
                                            <span class="d-inline-flex gap-1 flex-shrink-0">
                                                <?php if ($hcRescheduled): ?>
                                                    <span class="badge bg-info text-dark" style="font-size: 0.65rem;">Rescheduled</span>
                                                <?php endif; ?>
                                                <span class="badge <?= $hcOverdue ? 'bg-danger' : 'bg-warning text-dark' ?>" style="font-size: 0.65rem;">
                                                    <?= $hcOverdue ? 'Not Deposited' : 'Due Today' ?>
                                                </span>
                                            </span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mt-1" style="font-size: 0.72rem;">
                                            <span class="<?= $hcOverdue ? 'text-danger fw-semibold' : 'text-muted' ?>">
                                                <i class="far fa-calendar-alt me-1"></i><?= date('d M, Y', strtotime($hcDueDate)) ?>
                                                <?= !empty($hc['cheque_bank_name']) ? ' · ' . esc($hc['cheque_bank_name']) : '' ?>
                                            </span>
                                            <span class="fw-semibold text-dark">
                                                &#8377;<?= number_format((float) $hc['amount'], 2) ?>
                                            </span>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                                <?php foreach ($hdrBillTrNotifs as $hbt): ?>
                                    <a href="<?= site_url('bills/view/' . (int) $hbt['id']) ?>" class="dropdown-item py-2 px-3 border-bottom bg-warning-subtle bg-opacity-25" style="white-space: normal;">
                                        <div class="d-flex justify-content-between align-items-start gap-2">
                                            <span class="fw-semibold text-dark small flex-grow-1" style="min-width: 0; line-height: 1.35; word-break: break-word;">
                                                <i class="fas fa-truck text-warning me-1"></i>Bill #<?= esc($hbt['bill_number']) ?> — <?= esc($hbt['vendor_name'] ?? 'Vendor') ?>
                                            </span>
                                            <span class="badge bg-warning text-dark flex-shrink-0" style="font-size: 0.65rem;">Transport Pending</span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mt-1" style="font-size: 0.72rem;">
                                            <span class="text-muted"><i class="far fa-calendar-alt me-1"></i><?= !empty($hbt['bill_date']) ? date('d M, Y', strtotime($hbt['bill_date'])) : '-' ?></span>
                                            <span class="fw-semibold text-dark">&#8377;<?= number_format((float) ($hbt['total_amount'] ?? 0), 2) ?></span>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                                <?php foreach ($hdrBillCopyNotifs as $hbc): ?>
                                    <a href="<?= site_url('bills/view/' . (int) $hbc['id']) ?>" class="dropdown-item py-2 px-3 border-bottom" style="white-space: normal;">
                                        <div class="d-flex justify-content-between align-items-start gap-2">
                                            <span class="fw-semibold text-dark small flex-grow-1" style="min-width: 0; line-height: 1.35; word-break: break-word;">
                                                <i class="fas fa-file-upload text-danger me-1"></i>Bill #<?= esc($hbc['bill_number']) ?> — <?= esc($hbc['vendor_name'] ?? 'Vendor') ?>
                                            </span>
                                            <span class="badge bg-danger flex-shrink-0" style="font-size: 0.65rem;">Bill Copy Pending</span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mt-1" style="font-size: 0.72rem;">
                                            <span class="text-muted"><i class="far fa-calendar-alt me-1"></i><?= !empty($hbc['bill_date']) ? date('d M, Y', strtotime($hbc['bill_date'])) : '-' ?></span>
                                            <span class="fw-semibold text-dark">&#8377;<?= number_format((float) ($hbc['total_amount'] ?? 0), 2) ?></span>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                                <?php foreach ($hdrInvTrNotifs as $hit): ?>
                                    <a href="<?= site_url('invoices/view/' . (int) $hit['id']) ?>" class="dropdown-item py-2 px-3 border-bottom" style="white-space: normal;">
                                        <div class="d-flex justify-content-between align-items-start gap-2">
                                            <span class="fw-semibold text-dark small flex-grow-1" style="min-width: 0; line-height: 1.35; word-break: break-word;">
                                                <i class="fas fa-shipping-fast text-primary me-1"></i><?= esc($hit['invoice_number']) ?> — <?= esc($hit['customer_name'] ?? 'Customer') ?>
                                            </span>
                                            <span class="badge bg-primary flex-shrink-0" style="font-size: 0.65rem;">Inv Transport</span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mt-1" style="font-size: 0.72rem;">
                                            <span class="text-muted"><i class="far fa-calendar-alt me-1"></i><?= !empty($hit['invoice_date']) ? date('d M, Y', strtotime($hit['invoice_date'])) : '-' ?></span>
                                            <span class="fw-semibold text-dark">&#8377;<?= number_format((float) ($hit['total_amount'] ?? 0), 2) ?></span>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                                <?php foreach ($hdrNotifications as $hn): ?>
                                    <?php $hnOverdue = (string) $hn['reminder_date'] < $hdrToday; ?>
                                    <a href="<?= site_url('calendar/view/' . $hn['id']) ?>" class="dropdown-item py-2 px-3 border-bottom <?= $hnOverdue ? 'bg-danger-subtle bg-opacity-25' : '' ?>" style="white-space: normal;">
                                        <div class="d-flex justify-content-between align-items-start gap-2">
                                            <span class="fw-semibold text-dark small flex-grow-1" style="min-width: 0; line-height: 1.35; word-break: break-word;">
                                                <?= esc($hn['title']) ?>
                                            </span>
                                            <span class="badge <?= $hnOverdue ? 'bg-danger' : 'bg-info text-dark' ?> flex-shrink-0" style="font-size: 0.65rem;">
                                                <?= $hnOverdue ? 'Overdue' : 'Today' ?>
                                            </span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mt-1" style="font-size: 0.72rem;">
                                            <span class="<?= $hnOverdue ? 'text-danger fw-semibold' : 'text-muted' ?>">
                                                <i class="far fa-calendar-alt me-1"></i><?= date('d M, Y', strtotime($hn['reminder_date'])) ?>
                                                <?= !empty($hn['reminder_time']) ? ' · ' . esc(substr((string) $hn['reminder_time'], 0, 5)) : '' ?>
                                            </span>
                                            <span class="text-muted text-truncate" style="max-width: 120px;">
                                                <?= !empty($hn['assigned_name']) ? esc($hn['assigned_name']) : 'Unassigned' ?>
                                            </span>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <a href="<?= site_url('calendar/notifications') ?>" class="dropdown-item dropdown-footer text-center fw-semibold text-primary py-2 bg-light">
                            <i class="fas fa-list-ul me-1"></i> View All Notifications
                        </a>
                    </div>
                </li>
            <?php endif; ?>

            <!-- User Menu Dropdown -->

                <!-- Language Dropdown -->
                <li class="nav-item dropdown">
                    <a class="nav-link" data-bs-toggle="dropdown" href="#" role="button" aria-expanded="false" aria-label="Change Language">
                        <i class="fas fa-globe me-1"></i>
                        <span class="d-none d-md-inline"><?= session('lang') == 'ta' ? 'தமிழ்' : 'English' ?></span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end" data-bs-theme="light">
                        <a href="<?= site_url('lang/en') ?>" class="dropdown-item <?= session('lang') == 'en' ? 'active' : '' ?>">English</a>
                        <a href="<?= site_url('lang/ta') ?>" class="dropdown-item <?= session('lang') == 'ta' ? 'active' : '' ?>">தமிழ் (Tamil)</a>
                    </div>
                </li>

                <li class="nav-item dropdown user-menu">
                <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode(session()->get('name')) ?>&background=random" class="user-image rounded-circle shadow" alt="User Image">
                    <span class="d-none d-md-inline"><?= session()->get('name') ?></span>
                </a>
                <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-end user-account-dropdown" data-bs-theme="light">
                    <!-- User image -->
                    <li class="user-header text-white text-center py-3 px-3">
                        <img src="https://ui-avatars.com/api/?name=<?= urlencode(session()->get('name')) ?>&background=1e293b&color=ffffff&bold=true" class="rounded-circle shadow-sm mb-2 user-popup-avatar" alt="User Image">
                        <p class="mb-0 fw-bold fs-6 text-white">
                            <?= esc(session()->get('name')) ?>
                        </p>
                        <span class="badge bg-light text-primary fw-semibold mt-1 px-3 py-1">
                            <?= esc(ucfirst((string) session()->get('role'))) ?>
                        </span>
                    </li>
                    <!-- Menu Footer-->
                    <li class="user-footer d-flex justify-content-between align-items-center gap-2 px-3 py-2">
                        <a href="<?= site_url('profile') ?>" class="btn btn-sm btn-primary fw-semibold flex-fill text-center">
                            <i class="fas fa-user-cog me-1"></i><?= lang('App.profile') ?>
                        </a>
                        <a href="<?= site_url('logout') ?>" class="btn btn-sm btn-danger fw-semibold flex-fill text-center">
                            <i class="fas fa-sign-out-alt me-1"></i><?= lang('App.sign_out') ?>
                        </a>
                    </li>
                </ul>
            </li>
        </ul>
        <!-- End Navbar Links -->
    </div>
</nav>
