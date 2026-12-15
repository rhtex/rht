<style>
    .bn-nav-tabs {
        display: inline-flex;
        flex-wrap: wrap;
        gap: 8px;
        background: #ffffff;
        padding: 6px;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.05);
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
        transition: all 0.16s ease;
    }
    .bn-nav-btn.btn-dashboard {
        color: #1d4ed8;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
    }
    .bn-nav-btn.btn-dashboard:hover {
        background: #dbeafe;
        color: #1e40af;
    }
    .bn-nav-btn.btn-manage {
        color: #047857;
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
    }
    .bn-nav-btn.btn-manage:hover {
        background: #d1fae5;
        color: #065f46;
    }
    .bn-nav-btn.btn-history {
        color: #6d28d9;
        background: #f5f3ff;
        border: 1px solid #ddd6fe;
    }
    .bn-nav-btn.btn-history:hover {
        background: #ede9fe;
        color: #5b21b6;
    }
    .bn-nav-btn.active-dashboard {
        background: linear-gradient(135deg, #2563eb, #1d4ed8);
        color: #ffffff;
        border-color: #1d4ed8;
        box-shadow: 0 3px 8px rgba(37, 99, 235, 0.28);
    }
    .bn-nav-btn.active-manage {
        background: linear-gradient(135deg, #059669, #047857);
        color: #ffffff;
        border-color: #047857;
        box-shadow: 0 3px 8px rgba(5, 150, 105, 0.28);
    }
    .bn-nav-btn.active-history {
        background: linear-gradient(135deg, #7c3aed, #6d28d9);
        color: #ffffff;
        border-color: #6d28d9;
        box-shadow: 0 3px 8px rgba(124, 58, 237, 0.28);
    }
    @media (max-width: 576px) {
        .bn-nav-tabs { width: 100%; }
        .bn-nav-btn { flex: 1 1 auto; justify-content: center; padding: 8px 10px; font-size: 0.82rem; }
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
    </div>
</div>
