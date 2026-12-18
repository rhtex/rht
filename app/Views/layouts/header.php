<nav class="app-header navbar navbar-expand bg-body-secondary shadow-sm" data-bs-theme="dark">
    <div class="container-fluid">
        <!-- Start Navbar Links -->
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button">
                    <i class="fas fa-bars"></i>
                </a>
            </li>
            <li class="nav-item d-none d-md-block">
                <a href="<?= site_url('dashboard') ?>" class="nav-link"><?= lang('App.home') ?></a>
            </li>
        </ul>
        <!-- End Navbar Links -->

        <!-- Start Navbar Links -->
        <ul class="navbar-nav ms-auto">
            <?php if (can('calendar.view') || session('role') === 'admin'): ?>
                <?php
                    $hdrNotifications = (new \App\Models\CalendarReminderModel())->getPendingNotifications();
                    $hdrNotifCount    = count($hdrNotifications);
                    $hdrToday         = date('Y-m-d');
                    $hdrOverdueCount  = 0;
                    foreach ($hdrNotifications as $hn) {
                        if ((string) $hn['reminder_date'] < $hdrToday) {
                            $hdrOverdueCount++;
                        }
                    }
                ?>
                <!-- Task Notifications Dropdown -->
                <li class="nav-item dropdown">
                    <a class="nav-link position-relative" data-bs-toggle="dropdown" href="#" aria-label="Notifications" title="Task Notifications">
                        <i class="fas fa-bell"></i>
                        <?php if ($hdrNotifCount > 0): ?>
                            <span class="badge bg-<?= $hdrOverdueCount > 0 ? 'danger' : 'warning text-dark' ?> navbar-badge rounded-pill" style="font-size: 0.65rem;">
                                <?= $hdrNotifCount > 99 ? '99+' : $hdrNotifCount ?>
                            </span>
                        <?php endif; ?>
                    </a>
                    <div class="dropdown-menu dropdown-menu-lg dropdown-menu-end p-0 shadow" data-bs-theme="light" style="width: 340px; max-width: 92vw;">
                        <div class="dropdown-header bg-light d-flex justify-content-between align-items-center py-2 px-3 border-bottom">
                            <span class="fw-bold text-dark"><i class="fas fa-bell text-warning me-1"></i> Task Notifications</span>
                            <span class="badge bg-<?= $hdrOverdueCount > 0 ? 'danger' : 'primary' ?> rounded-pill"><?= $hdrNotifCount ?></span>
                        </div>
                        <div style="max-height: 360px; overflow-y: auto;">
                            <?php if (empty($hdrNotifications)): ?>
                                <div class="text-center text-muted py-4 px-3 small">
                                    <i class="fas fa-check-circle text-success fa-lg mb-1 d-block"></i>
                                    No uncompleted tasks for today or past days.
                                </div>
                            <?php else: ?>
                                <?php foreach ($hdrNotifications as $hn): ?>
                                    <?php $hnOverdue = (string) $hn['reminder_date'] < $hdrToday; ?>
                                    <a href="<?= site_url('calendar/view/' . $hn['id']) ?>" class="dropdown-item py-2 px-3 border-bottom <?= $hnOverdue ? 'bg-danger-subtle bg-opacity-25' : '' ?>" style="white-space: normal;">
                                        <div class="d-flex justify-content-between align-items-start gap-2">
                                            <span class="fw-semibold text-dark small text-truncate" style="max-width: 215px;">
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
                    <a class="nav-link" data-bs-toggle="dropdown" href="#">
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
                        <a href="<?= site_url('profile/change_password') ?>" class="btn btn-sm btn-primary fw-semibold flex-fill text-center">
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
