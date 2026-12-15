<ul class="nav nav-pills mb-3 gap-1">
    <li class="nav-item">
        <a class="nav-link <?= ($activeTab ?? '') === 'dashboard' ? 'active' : 'bg-body-secondary' ?>" href="<?= site_url('bought_notes') ?>">
            <i class="fas fa-chart-pie me-1"></i> Dashboard
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= ($activeTab ?? '') === 'manage' ? 'active' : 'bg-body-secondary' ?>" href="<?= site_url('bought_notes/manage' . (!empty($period) ? '?period=' . $period : '')) ?>">
            <i class="fas fa-plus-circle me-1"></i> Add / Manage
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= ($activeTab ?? '') === 'history' ? 'active' : 'bg-body-secondary' ?>" href="<?= site_url('bought_notes/history' . (!empty($period) ? '?period=' . $period : '')) ?>">
            <i class="fas fa-history me-1"></i> View / History
        </a>
    </li>
</ul>
