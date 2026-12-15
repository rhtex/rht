<style>
    .bn-nav-tabs {
        display: inline-flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    .bn-nav-btn {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 8px 16px;
        border-radius: 8px;
        font-size: 0.875rem;
        font-weight: 600;
        text-decoration: none;
        background: #ffffff;
        transition: all 0.16s ease;
    }
    .bn-nav-btn.btn-dashboard {
        color: #1d4ed8;
        border: 1.5px solid #1d4ed8;
    }
    .bn-nav-btn.btn-dashboard:hover {
        background: #eff6ff;
        color: #1e40af;
    }
    .bn-nav-btn.btn-manage {
        color: #047857;
        border: 1.5px solid #047857;
    }
    .bn-nav-btn.btn-manage:hover {
        background: #ecfdf5;
        color: #065f46;
    }
    .bn-nav-btn.btn-history {
        color: #6d28d9;
        border: 1.5px solid #6d28d9;
    }
    .bn-nav-btn.btn-history:hover {
        background: #f5f3ff;
        color: #5b21b6;
    }
    .bn-nav-btn.btn-suppliers {
        color: #b45309;
        border: 1.5px solid #b45309;
    }
    .bn-nav-btn.btn-suppliers:hover {
        background: #fffbeb;
        color: #92400e;
    }
    .bn-nav-btn.active-dashboard {
        background: linear-gradient(135deg, #2563eb, #1d4ed8);
        color: #ffffff;
        border-color: #1d4ed8;
        transform: translateY(-1px);
        box-shadow: 0 8px 20px rgba(37, 99, 235, 0.45), 0 2px 6px rgba(15, 23, 42, 0.2);
    }
    .bn-nav-btn.active-manage {
        background: linear-gradient(135deg, #059669, #047857);
        color: #ffffff;
        border-color: #047857;
        transform: translateY(-1px);
        box-shadow: 0 8px 20px rgba(5, 150, 105, 0.45), 0 2px 6px rgba(15, 23, 42, 0.2);
    }
    .bn-nav-btn.active-history {
        background: linear-gradient(135deg, #7c3aed, #6d28d9);
        color: #ffffff;
        border-color: #6d28d9;
        transform: translateY(-1px);
        box-shadow: 0 8px 20px rgba(124, 58, 237, 0.45), 0 2px 6px rgba(15, 23, 42, 0.2);
    }
    .bn-nav-btn.active-suppliers {
        background: linear-gradient(135deg, #d97706, #b45309);
        color: #ffffff;
        border-color: #b45309;
        transform: translateY(-1px);
        box-shadow: 0 8px 20px rgba(217, 119, 6, 0.45), 0 2px 6px rgba(15, 23, 42, 0.2);
    }
    @media (max-width: 576px) {
        .bn-nav-tabs { width: 100%; }
        .bn-nav-btn { flex: 1 1 auto; justify-content: center; padding: 8px 10px; font-size: 0.82rem; }
    }
    .card > .card-header.bn-card-header,
    .card:not([class*="card-outline"]) > .card-header.bn-card-header {
        color: #f8fafc !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.16) !important;
    }
    .card > .card-header.bn-card-header.bn-hdr-1,
    .card:not([class*="card-outline"]) > .card-header.bn-card-header.bn-hdr-1 {
        background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%) !important;
    }
    .card > .card-header.bn-card-header.bn-hdr-2,
    .card:not([class*="card-outline"]) > .card-header.bn-card-header.bn-hdr-2 {
        background: linear-gradient(135deg, #064e3b 0%, #059669 100%) !important;
    }
    .card > .card-header.bn-card-header.bn-hdr-3,
    .card:not([class*="card-outline"]) > .card-header.bn-card-header.bn-hdr-3 {
        background: linear-gradient(135deg, #4c1d95 0%, #7c3aed 100%) !important;
    }
    .card > .card-header.bn-card-header.bn-hdr-4,
    .card:not([class*="card-outline"]) > .card-header.bn-card-header.bn-hdr-4 {
        background: linear-gradient(135deg, #134e4a 0%, #0d9488 100%) !important;
    }
    .table thead th,
    .table thead.table-light th {
        background: #f1f5f9 !important;
        background-image: none !important;
        color: #1e293b !important;
        border-bottom: 2px solid #cbd5e1 !important;
    }
    .card > .card-header.bn-card-header strong,
    .card > .card-header.bn-card-header label {
        color: #f8fafc !important;
    }
    .card > .card-header.bn-card-header > strong > i,
    .card > .card-header.bn-card-header strong > i.fas,
    .card > .card-header.bn-card-header strong > i.far {
        color: #fbbf24 !important;
    }
    .card > .card-header.bn-card-header .btn {
        font-weight: 600;
    }
    .card > .card-header.bn-card-header .btn-outline-dark {
        color: #f8fafc;
        border-color: #64748b;
    }
    .card > .card-header.bn-card-header .btn-outline-dark:hover {
        background: #334155;
        color: #ffffff;
    }
    .card > .card-header.bn-card-header .btn-outline-primary {
        color: #93c5fd;
        border-color: #3b82f6;
    }
    .card > .card-header.bn-card-header .btn-outline-primary:hover {
        background: #2563eb;
        color: #ffffff;
    }
    .card > .card-header.bn-card-header .btn-outline-success {
        color: #6ee7b7;
        border-color: #10b981;
    }
    .card > .card-header.bn-card-header .btn-outline-success:hover {
        background: #059669;
        color: #ffffff;
    }
    .card > .card-header.bn-card-header .btn-outline-secondary {
        color: #e2e8f0;
        border-color: #64748b;
    }
    .card > .card-header.bn-card-header .btn-outline-secondary:hover {
        background: #475569;
        color: #ffffff;
    }
    .card > .card-header.bn-card-header .btn-outline-danger {
        color: #fca5a5;
        border-color: #ef4444;
    }
    .card > .card-header.bn-card-header .btn-outline-danger:hover {
        background: #dc2626;
        color: #ffffff;
    }
</style>
<div class="mb-3">
    <div class="bn-nav-tabs" role="tablist">
        <a class="bn-nav-btn btn-dashboard <?= ($activeTab ?? '') === 'dashboard' ? 'active-dashboard' : '' ?>" href="<?= site_url('bought_notes') ?>">
            <i class="fas fa-chart-pie"></i> Dashboard
        </a>
        <a class="bn-nav-btn btn-manage <?= ($activeTab ?? '') === 'manage' ? 'active-manage' : '' ?>" href="<?= site_url('bought_notes/manage' . (!empty($period) ? '?period=' . $period : '')) ?>">
            <i class="fas fa-plus-circle"></i> Add / Manage
        </a>
        <a class="bn-nav-btn btn-history <?= ($activeTab ?? '') === 'history' ? 'active-history' : '' ?>" href="<?= site_url('bought_notes/history') ?>">
            <i class="fas fa-history"></i> View / History
        </a>
        <a class="bn-nav-btn btn-suppliers <?= ($activeTab ?? '') === 'suppliers' ? 'active-suppliers' : '' ?>" href="<?= site_url('bought_notes/suppliers') ?>">
            <i class="fas fa-users"></i> Suppliers
        </a>
    </div>
</div>
