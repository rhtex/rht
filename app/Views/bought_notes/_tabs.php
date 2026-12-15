<style>
    .bn-nav-tabs {
        display: inline-flex;
        flex-wrap: wrap;
        gap: 8px;
        background: #0f172a;
        padding: 7px;
        border-radius: 12px;
        border: 1px solid #1e293b;
        box-shadow: 0 3px 10px rgba(15, 23, 42, 0.18);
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
        color: #bae6fd;
        background: #172554;
        border: 1px solid #1d4ed8;
    }
    .bn-nav-btn.btn-dashboard:hover {
        background: #1e3a8a;
        color: #ffffff;
    }
    .bn-nav-btn.btn-manage {
        color: #a7f3d0;
        background: #064e3b;
        border: 1px solid #059669;
    }
    .bn-nav-btn.btn-manage:hover {
        background: #065f46;
        color: #ffffff;
    }
    .bn-nav-btn.btn-history {
        color: #ddd6fe;
        background: #2e1065;
        border: 1px solid #7c3aed;
    }
    .bn-nav-btn.btn-history:hover {
        background: #4c1d95;
        color: #ffffff;
    }
    .bn-nav-btn.active-dashboard {
        background: linear-gradient(135deg, #2563eb, #1e40af);
        color: #ffffff;
        border-color: #60a5fa;
        box-shadow: 0 3px 10px rgba(37, 99, 235, 0.45);
    }
    .bn-nav-btn.active-manage {
        background: linear-gradient(135deg, #059669, #047857);
        color: #ffffff;
        border-color: #34d399;
        box-shadow: 0 3px 10px rgba(5, 150, 105, 0.45);
    }
    .bn-nav-btn.active-history {
        background: linear-gradient(135deg, #7c3aed, #5b21b6);
        color: #ffffff;
        border-color: #a78bfa;
        box-shadow: 0 3px 10px rgba(124, 58, 237, 0.45);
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
