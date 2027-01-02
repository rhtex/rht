<aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
    <!-- Sidebar Brand -->
    <div class="sidebar-brand">
        <a href="<?= site_url('dashboard') ?>" class="brand-link">
            <!-- <img src="/assets/img/AdminLTELogo.png" alt="AdminLTE Logo" class="brand-image opacity-75 shadow"> -->
            <span class="brand-text fw-light"><?= get_setting('app_name', 'RasiDev HR') ?></span>
        </a>
    </div>

    <!-- Sidebar Wrapper -->
    <div class="sidebar-wrapper">
        <nav class="mt-2">
            <?php
                $uri = service('uri');
                $segment1 = $uri->getTotalSegments() >= 1 ? $uri->getSegment(1) : '';
                $segment2 = $uri->getTotalSegments() >= 2 ? $uri->getSegment(2) : '';
                $segment3 = $uri->getTotalSegments() >= 3 ? $uri->getSegment(3) : '';
                $segment4 = $uri->getTotalSegments() >= 4 ? $uri->getSegment(4) : '';
                
                $isSales = in_array($segment1, ['customers', 'quotations', 'sales_orders', 'customer_orders', 'invoices', 'eway_bills', 'sales_returns', 'invoice_payments', 'agents', 'agent-payments']);
$isAmazon = in_array($segment1, ['amazon_orders', 'amazon_products', 'amazon_credit_notes', 'amazon_reports']);
                $isPurchases = in_array($segment1, ['vendors', 'purchase_orders', 'bills', 'vendor_credits', 'payments', 'expenses', 'expense_categories', 'bought_notes', 'suspense']);
                $isInventory = in_array($segment1, ['products', 'product_categories']);
                $isProduction = in_array($segment1, ['production', 'weavers']) || ($segment1 === 'production' && $segment2 === 'colors');
                $isOperations = in_array($segment1, ['transports', 'vehicles', 'indian_banks', 'gst_verification', 'all_tracking', 'print_labels']);
                $isFinance = in_array($segment1, ['bank_accounts', 'reconciliation', 'cheque_deposits', 'upi_qr']);
                $isHR = in_array($segment1, ['employees', 'attendance', 'loans', 'salaries']);
                $isCalendar = in_array($segment1, ['calendar']);
                $isReports = ($segment1 === 'reports');
                $isGstFilings = ($segment1 === 'gst_filings');
                $isAdmin = in_array($segment1, ['users', 'roles', 'modules', 'permissions', 'settings', 'countries', 'states']);

                $isUserMgmt = in_array($segment1, ['users', 'roles', 'modules', 'permissions']);
                $isSettingsSection = in_array($segment1, ['settings', 'countries', 'states']);
                $isIntegrations = ($segment1 === 'settings' && $segment2 === 'integrations');

                $quickAdd = static function (string $path, string $permission, string $title = 'Create'): string {
                    if (!can($permission)) {
                        return '';
                    }
                    return '<a href="' . site_url($path) . '" class="sidebar-quick-add" title="' . esc($title) . '"><i class="fas fa-plus"></i></a>';
                };
            ?>
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu" data-accordion="false">
                
                <li class="nav-item">
                    <a href="<?= site_url('dashboard') ?>" class="nav-link">
                        <i class="nav-icon fas fa-tachometer-alt text-info"></i>
                        <p><?= lang('App.dashboard') ?></p>
                    </a>
                </li>


                <?php
                    $sbCanCal    = can('calendar.view') || session('role') === 'admin';
                    $sbCanCheque = can('cheque_deposit.view') || session('role') === 'admin';
                    $sbCanBill   = can('bill.view') || session('role') === 'admin';
                    $sbCanInv    = can('invoice.view') || session('role') === 'admin';
                ?>
                <?php if ($sbCanCal): ?>
                <?php
                    $sbCalTaskCount = (new \App\Models\CalendarReminderModel())->getSidebarPendingTaskCount();
                ?>
                <li class="nav-item has-notif-badge">
                    <a href="<?= site_url('calendar') ?>" class="nav-link <?= ($segment1 == 'calendar' && ($segment2 ?? '') !== 'notifications') ? 'active' : '' ?>">
                        <i class="nav-icon fas fa-calendar-alt text-success"></i>
                        <p><?= lang("App.calendar_tasks") ?></p>
                        <span class="sidebar-notif-badge <?= $sbCalTaskCount > 0 ? 'has-pending' : 'is-empty' ?>"><?= $sbCalTaskCount ?></span>
                    </a>
                </li>
                <?php endif; ?>
                <?php if ($sbCanCal || $sbCanCheque || $sbCanBill || $sbCanInv): ?>
                <?php
                    $sbBillModel  = $sbCanBill ? new \App\Models\BillModel() : null;
                    $sbInvModel   = $sbCanInv ? new \App\Models\InvoiceModel() : null;
                    $sbNotifCount = ($sbCanCal ? count((new \App\Models\CalendarReminderModel())->getPendingNotifications()) : 0)
                        + ($sbCanCheque ? count((new \App\Models\ChequeDepositModel())->getPendingNotifications()) : 0)
                        + ($sbBillModel ? count($sbBillModel->getPendingCopyNotifications(30, 50)) + count($sbBillModel->getPendingTransportNotifications(50)) : 0)
                        + ($sbInvModel ? count($sbInvModel->getPendingTransportNotifications(30, 50)) : 0);
                ?>
                <li class="nav-item has-notif-badge">
                    <a href="<?= site_url('calendar/notifications') ?>" class="nav-link <?= ($segment1 == 'calendar' && ($segment2 ?? '') === 'notifications') ? 'active' : '' ?>">
                        <i class="nav-icon fas fa-bell text-warning"></i>
                        <p><?= lang("App.notifications") ?></p>
                        <span class="sidebar-notif-badge <?= $sbNotifCount > 0 ? 'has-pending' : 'is-empty' ?>"><?= $sbNotifCount ?></span>
                    </a>
                </li>
                <?php endif; ?>

                <?php
                    $sbWaUnread = 0;
                    try {
                        $sbWaModel = new \App\Models\WhatsAppMessageModel();
                        $sbWaUnread = $sbWaModel->getUnreadCount();
                    } catch (\Throwable $e) {
                        $sbWaUnread = 0;
                    }
                ?>
                <li class="nav-item has-notif-badge">
                    <a href="<?= site_url('whatsapp') ?>" class="nav-link <?= ($segment1 === 'whatsapp') ? 'active' : '' ?>">
                        <i class="nav-icon fab fa-whatsapp text-success"></i>
                        <p><?= lang('App.whatsapp_inbox') ?></p>
                        <span class="sidebar-notif-badge <?= $sbWaUnread > 0 ? 'has-pending' : 'is-empty' ?>"><?= $sbWaUnread ?></span>
                    </a>
                </li>

                <!-- SALES -->
                <?php if(can('customer.view') || can('agent.view') || can('invoice.view') || can('agent_payments.view')): ?>
                <li class="nav-item <?= $isSales ? 'menu-open' : '' ?>">
                    <a href="#" class="nav-link <?= $isSales ? 'active' : '' ?>">
                        <i class="nav-icon fas fa-shopping-basket text-primary"></i>
                        <p>
                            <?= lang("App.sales") ?>
                            <i class="nav-arrow fas fa-angle-right"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <?php if(can('customer.view')): ?>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('customers') ?>" class="nav-link">
                                <i class="nav-icon fas fa-user-friends text-success"></i>
                                <p><?= lang("App.customers") ?></p>
                            </a>
                            <?= $quickAdd('customers/create', 'customer.create', 'Add Customer') ?>
                        </li>
                        <?php endif; ?>
                        <?php if(can('quotation.view')): ?>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('quotations') ?>" class="nav-link">
                                <i class="nav-icon fas fa-file-alt text-info"></i>
                                <p><?= lang("App.quotations") ?></p>
                            </a>
                            <?= $quickAdd('quotations/create', 'quotation.create', 'New Quotation') ?>
                        </li>
                        <?php endif; ?>
                        <?php if(can('sales_order.view')): ?>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('sales_orders') ?>" class="nav-link">
                                <i class="nav-icon fas fa-shopping-cart text-warning"></i>
                                <p><?= lang("App.sales_orders") ?></p>
                            </a>
                            <?= $quickAdd('sales_orders/create', 'sales_order.create', 'New Sales Order') ?>
                        </li>
                        <?php endif; ?>
                        <?php if(can('sales_order.view') || can('invoice.view')): ?>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('customer_orders') ?>" class="nav-link <?= $segment1 === 'customer_orders' ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-swatchbook text-primary"></i>
                                <p><?= lang("App.customer_orders") ?></p>
                            </a>
                            <?= $quickAdd('customer_orders/create', 'sales_order.create', 'New Customer Order') ?>
                        </li>
                        <?php endif; ?>
                        <?php if(can('invoice.view')): ?>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('invoices') ?>" class="nav-link">
                                <i class="nav-icon fas fa-file-invoice text-primary"></i>
                                <p><?= lang("App.invoices") ?></p>
                            </a>
                            <?= $quickAdd('invoices/create', 'invoice.create', 'New Invoice') ?>
                        </li>
                        <li class="nav-item">
                            <a href="<?= site_url('invoices/tracking') ?>" class="nav-link <?= ($segment1 === 'invoices' && in_array($segment2, ['tracking', 'doc-tracking'], true)) ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-truck-loading text-info"></i>
                                <p><?= lang("App.tracking") ?></p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="<?= site_url('eway_bills') ?>" class="nav-link <?= ($segment1 === 'eway_bills') ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-truck text-primary"></i>
                                <p><?= lang("App.eway_bills") ?></p>
                            </a>
                        </li>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('sales_returns') ?>" class="nav-link">
                                <i class="nav-icon fas fa-undo text-danger"></i>
                                <p><?= lang("App.sales_returns") ?></p>
                            </a>
                            <?= $quickAdd('sales_returns/create', 'invoice.create', 'New Sales Return') ?>
                        </li>
                        <li class="nav-item">
                            <a href="<?= site_url('invoice_payments') ?>" class="nav-link">
                                <i class="nav-icon fas fa-receipt text-success"></i>
                                <p><?= lang("App.receipts") ?></p>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if(can('agent.view')): ?>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('agents') ?>" class="nav-link">
                                <i class="nav-icon fas fa-user-secret text-warning"></i>
                                <p><?= lang("App.agents") ?></p>
                            </a>
                            <?= $quickAdd('agents/create', 'agent.create', 'Add Agent') ?>
                        </li>
                        <?php endif; ?>
                        <?php if(can('agent_payments.view')): ?>
                        <li class="nav-item">
                            <a href="#" class="nav-link">
                                <i class="nav-icon fas fa-hand-holding-usd text-success"></i>
                                <p>
                                    <?= lang("App.agent_payments") ?>
                                    <i class="nav-arrow fas fa-angle-right"></i>
                                </p>
                            </a>
                            <ul class="nav nav-treeview">
                                <li class="nav-item">
                                    <a href="<?= site_url('agent-payments') ?>" class="nav-link">
                                        <i class="fas fa-list nav-icon text-info"></i>
                                        <p><?= lang("App.all_payments") ?></p>
                                    </a>
                                </li>
                                <?php if(can('agent_payments.create')): ?>
                                <li class="nav-item">
                                    <a href="<?= site_url('agent-payments/create') ?>" class="nav-link">
                                        <i class="fas fa-plus nav-icon text-success"></i>
                                        <p><?= lang("App.record_payment") ?></p>
                                    </a>
                                </li>
                                <?php endif; ?>
                                <?php if(can('agent_payments.reports')): ?>
                                <li class="nav-item">
                                    <a href="<?= site_url('agent-payments/reports') ?>" class="nav-link">
                                        <i class="fas fa-chart-line nav-icon text-warning"></i>
                                        <p><?= lang("App.waiting_payment_report") ?></p>
                                    </a>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </li>
                        <?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>

                <!-- AMAZON E-COMMERCE (Standalone) -->
                <?php if(can('amazon_ecommerce.view')): ?>
                <li class="nav-item <?= $isAmazon ? 'menu-open' : '' ?>">
                    <a href="#" class="nav-link <?= $isAmazon ? 'active' : '' ?>">
                        <i class="nav-icon fab fa-amazon text-warning"></i>
                        <p>
                            <?= lang("App.amazon_ecommerce") ?>
                            <i class="nav-arrow fas fa-angle-right"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <li class="nav-item">
                            <a href="<?= site_url('amazon_orders') ?>" class="nav-link <?= $segment1 === 'amazon_orders' ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-shopping-cart text-info"></i>
                                <p><?= lang("App.orders") ?></p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="<?= site_url('amazon_products') ?>" class="nav-link <?= $segment1 === 'amazon_products' ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-boxes text-primary"></i>
                                <p><?= lang("App.products_catalog") ?></p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="<?= site_url('amazon_credit_notes') ?>" class="nav-link <?= $segment1 === 'amazon_credit_notes' ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-undo-alt text-danger"></i>
                                <p><?= lang("App.credit_notes_returns") ?></p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="<?= site_url('amazon_reports') ?>" class="nav-link <?= $segment1 === 'amazon_reports' ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-chart-bar text-success"></i>
                                <p><?= lang("App.reports") ?></p>
                            </a>
                        </li>
                    </ul>
                </li>
                <?php endif; ?>

                <!-- PURCHASES -->
                <?php if(can('vendor.view') || can('purchase_order.view') || can('expense.view') || can('bill.view') || can('suspense.view')): ?>
                <li class="nav-item <?= $isPurchases ? 'menu-open' : '' ?>">
                    <a href="#" class="nav-link <?= $isPurchases ? 'active' : '' ?>">
                        <i class="nav-icon fas fa-shopping-bag text-warning"></i>
                        <p>
                            <?= lang("App.purchases") ?>
                            <i class="nav-arrow fas fa-angle-right"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <?php if(can('vendor.view')): ?>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('vendors') ?>" class="nav-link">
                                <i class="nav-icon fas fa-store text-info"></i>
                                <p><?= lang("App.vendors") ?></p>
                            </a>
                            <?= $quickAdd('vendors/create', 'vendor.create', 'Add Vendor') ?>
                        </li>
                        <li class="nav-item">
                            <a href="<?= site_url('vendors/returns/shipments') ?>" class="nav-link">
                                <i class="nav-icon fas fa-truck-loading text-success"></i>
                                <p><?= lang("App.return_tracking") ?></p>
                            </a>
                        </li>
                        <?php endif; ?>
                        
                        <?php if(can('purchase_order.view')): ?>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('purchase_orders') ?>" class="nav-link <?= ($segment1 === 'purchase_orders') ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-file-signature text-primary"></i>
                                <p><?= lang("App.purchase_orders") ?></p>
                            </a>
                            <?= $quickAdd('purchase_orders/create', 'purchase_order.create', 'New Purchase Order') ?>
                        </li>
                        <?php endif; ?>

                        <?php if(can('bill.view')): ?>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('bills') ?>" class="nav-link <?= ($segment1 === 'bills') ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-file-invoice-dollar text-primary"></i>
                                <p><?= lang("App.bills") ?></p>
                            </a>
                            <?= $quickAdd('bills/create', 'bill.create', 'New Bill') ?>
                        </li>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('vendor_credits') ?>" class="nav-link <?= ($segment1 === 'vendor_credits') ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-undo-alt text-warning"></i>
                                <p><?= lang("App.purchase_returns") ?></p>
                            </a>
                            <?= $quickAdd('vendor_credits/create', 'vendor_credit.create', 'Add Vendor Credit') ?>
                        </li>
                        <li class="nav-item">
                            <a href="<?= site_url('payments') ?>" class="nav-link <?= ($segment1 === 'payments') ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-money-check-alt text-success"></i>
                                <p><?= lang("App.payments") ?></p>
                            </a>
                        </li>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('bought_notes') ?>" class="nav-link <?= ($segment1 === 'bought_notes') ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-clipboard-list text-info"></i>
                                <p><?= lang("App.bought_note") ?></p>
                            </a>
                            <?= $quickAdd('bought_notes/manage', 'bill.view', 'Add Bought Note') ?>
                        </li>
                        <?php endif; ?>
                        <?php if(can('suspense.view')): ?>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('suspense') ?>" class="nav-link <?= ($segment1 === 'suspense') ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-hourglass-half text-warning"></i>
                                <p><?= lang("App.suspense") ?></p>
                            </a>
                            <?= $quickAdd('suspense/create', 'suspense.create', 'Add Suspense') ?>
                        </li>
                        <?php endif; ?>
                        <?php if(can('expense.view')): ?>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('expenses') ?>" class="nav-link">
                                <i class="nav-icon fas fa-receipt text-danger"></i>
                                <p><?= lang("App.expenses") ?></p>
                            </a>
                            <?= $quickAdd('expenses/create', 'expense.create', 'Add Expense') ?>
                        </li>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('expense_categories') ?>" class="nav-link">
                                <i class="nav-icon fas fa-tags text-warning"></i>
                                <p><?= lang("App.expense_categories") ?></p>
                            </a>
                            <?= $quickAdd('expense_categories/create', 'expense_category.create', 'Add Expense Category') ?>
                        </li>
                        <?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>

                <!-- INVENTORY -->
                <?php if(can('product.view') || can('product_category.view')): ?>
                <li class="nav-item <?= $isInventory ? 'menu-open' : '' ?>">
                    <a href="#" class="nav-link <?= $isInventory ? 'active' : '' ?>">
                        <i class="nav-icon fas fa-boxes text-info"></i>
                        <p>
                            <?= lang("App.inventory") ?>
                            <i class="nav-arrow fas fa-angle-right"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <?php if(can('product.view')): ?>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('products') ?>" class="nav-link">
                                <i class="nav-icon fas fa-boxes text-info"></i>
                                <p><?= lang("App.products") ?></p>
                            </a>
                            <?= $quickAdd('products/create', 'product.create', 'Add Product') ?>
                        </li>
                        <?php endif; ?>
                        <?php if(can('product.edit')): ?>
                        <li class="nav-item">
                            <a href="<?= site_url('products/approvals') ?>" class="nav-link">
                                <i class="nav-icon fas fa-clipboard-check text-warning"></i>
                                <p><?= lang("App.inventory_approvals") ?></p>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if(can('product_category.view')): ?>
                        <li class="nav-item">
                            <a href="<?= site_url('product_categories') ?>" class="nav-link">
                                <i class="nav-icon fas fa-list-alt text-success"></i>
                                <p><?= lang("App.categories") ?></p>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>

                <!-- PRODUCTION -->
                <?php if(can('weaver.view')): ?>
                <li class="nav-item <?= $isProduction ? 'menu-open' : '' ?>">
                    <a href="#" class="nav-link <?= $isProduction ? 'active' : '' ?>">
                        <i class="nav-icon fas fa-industry text-warning"></i>
                        <p>
                            <?= lang("App.production") ?>
                            <i class="nav-arrow fas fa-angle-right"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('production/weavers') ?>" class="nav-link">
                                <i class="nav-icon fas fa-industry text-warning"></i>
                                <p><?= lang("App.weavers") ?></p>
                            </a>
                            <?= $quickAdd('production/weavers/create', 'weaver.create', 'Add Weaver') ?>
                        </li>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('production/vendors') ?>" class="nav-link">
                                <i class="nav-icon fas fa-truck-loading text-success"></i>
                                <p><?= lang("App.job_work_vendors") ?></p>
                            </a>
                            <?= $quickAdd('production/vendors/create', 'production_vendor.create', 'Add Job Work Vendor') ?>
                        </li>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('production/agreements') ?>" class="nav-link">
                                <i class="nav-icon fas fa-file-signature text-warning"></i>
                                <p><?= lang("App.agreements") ?></p>
                            </a>
                            <?= $quickAdd('production/agreements/create', 'production_agreement.create', 'New Agreement') ?>
                        </li>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('production/colors') ?>" class="nav-link <?= $segment2 === 'colors' ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-palette text-primary"></i>
                                <p><?= lang("App.colors") ?></p>
                            </a>
                            <?= $quickAdd('production/colors/create', 'color.create', 'Add Color') ?>
                        </li>
                        <?php if(can('spinning_mill.view')): ?>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('production/spinning-mills') ?>" class="nav-link <?= $segment2 === 'spinning-mills' ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-city text-primary"></i>
                                <p><?= lang("App.spinning_mills") ?></p>
                            </a>
                            <?= $quickAdd('production/spinning-mills/create', 'spinning_mill.create', 'Add Spinning Mill') ?>
                        </li>
                        <?php endif; ?>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('production/yarn-purchases') ?>" class="nav-link">
                                <i class="nav-icon fas fa-shopping-cart text-info"></i>
                                <p><?= lang("App.yarn_purchases") ?></p>
                            </a>
                            <?= $quickAdd('production/yarn-purchases/create', 'yarn_purchase.create', 'New Yarn Purchase') ?>
                        </li>
                        <li class="nav-item">
                            <a href="<?= site_url('production/yarn-inventory') ?>" class="nav-link">
                                <i class="nav-icon fas fa-warehouse text-info"></i>
                                <p><?= lang("App.yarn_inventory") ?></p>
                            </a>
                        </li>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('production/yarn-beams') ?>" class="nav-link <?= strpos(current_url(), 'production/yarn-beams') !== false ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-ring text-info"></i>
                                <p><?= lang("App.beam_tracker") ?></p>
                            </a>
                            <?= $quickAdd('production/yarn-beams/create', 'yarn_beam.create', 'New Yarn Beam') ?>
                        </li>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('production/warp-allocations') ?>" class="nav-link <?= strpos(uri_string(), 'production/warp-allocations') !== false ? 'active' : '' ?>">
                                <i class="far fa-circle nav-icon"></i>
                                <p><?= lang("App.warp_weft_allocations") ?></p>
                            </a>
                            <?= $quickAdd('production/warp-allocations/create', 'warp_allocation.create', 'New Warp Allocation') ?>
                        </li>
                        <li class="nav-item">
                            <a href="<?= site_url('production/receipts') ?>" class="nav-link <?= strpos(current_url(), 'production/receipts') !== false ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-boxes text-success"></i>
                                <p><?= lang("App.production_receipts") ?></p>
                            </a>
                        </li>
                        <?php
                            $isYarnJobWorkActive = in_array($segment2, ['yarn-job-work', 'yarn-dyeing', 'yarn-warping-sizing', 'yarn-twisting', 'yarn-weaving']);
                        ?>
                        <li class="nav-item <?= $isYarnJobWorkActive ? 'menu-open' : '' ?>">
                            <a href="#" class="nav-link <?= $isYarnJobWorkActive ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-tasks text-info"></i>
                                <p>
                                    <?= lang("App.yarn_job_work") ?>
                                    <i class="nav-arrow fas fa-angle-right"></i>
                                </p>
                            </a>
                            <ul class="nav nav-treeview" style="padding-left: 15px;">
                                <li class="nav-item has-quick-add">
                                    <a href="<?= site_url('production/yarn-dyeing') ?>" class="nav-link <?= $segment2 === 'yarn-dyeing' ? 'active' : '' ?>">
                                        <i class="far fa-circle text-primary nav-icon"></i>
                                        <p><?= lang("App.dyeing_challans") ?></p>
                                    </a>
                                    <?= $quickAdd('production/yarn-dyeing/create', 'yarn_dyeing.create', 'New Dyeing Challan') ?>
                                </li>
                                <li class="nav-item has-quick-add">
                                    <a href="<?= site_url('production/yarn-warping-sizing') ?>" class="nav-link <?= $segment2 === 'yarn-warping-sizing' ? 'active' : '' ?>">
                                        <i class="far fa-circle text-info nav-icon"></i>
                                        <p><?= lang("App.warping_sizing") ?></p>
                                    </a>
                                    <?= $quickAdd('production/yarn-warping-sizing/create', 'yarn_warping_sizing.create', 'New Warping & Sizing') ?>
                                </li>
                                <li class="nav-item has-quick-add">
                                    <a href="<?= site_url('production/yarn-twisting') ?>" class="nav-link <?= $segment2 === 'yarn-twisting' ? 'active' : '' ?>">
                                        <i class="far fa-circle text-warning nav-icon"></i>
                                        <p><?= lang("App.twisting_challans") ?></p>
                                    </a>
                                    <?= $quickAdd('production/yarn-twisting/create', 'yarn_twisting.create', 'New Twisting Challan') ?>
                                </li>
                                <li class="nav-item has-quick-add">
                                    <a href="<?= site_url('production/yarn-weaving') ?>" class="nav-link <?= $segment2 === 'yarn-weaving' ? 'active' : '' ?>">
                                        <i class="far fa-circle text-danger nav-icon"></i>
                                        <p><?= lang("App.weaving_challans") ?></p>
                                    </a>
                                    <?= $quickAdd('production/yarn-weaving/create', 'yarn_weaving.create', 'New Weaving Challan') ?>
                                </li>
                            </ul>
                        </li>
                        <li class="nav-item">
                            <a href="<?= site_url('production/yarn-reports') ?>" class="nav-link">
                                <i class="nav-icon fas fa-chart-line text-info"></i>
                                <p><?= lang("App.yarn_reports") ?></p>
                            </a>
                        </li>
                    </ul>
                </li>
                <?php endif; ?>

                <!-- OPERATIONS -->
                <?php if(can('transport.view') || can('vehicle.view') || can('indian_bank.view')): ?>
                <li class="nav-item <?= $isOperations ? 'menu-open' : '' ?>">
                    <a href="#" class="nav-link <?= $isOperations ? 'active' : '' ?>">
                        <i class="nav-icon fas fa-shipping-fast text-danger"></i>
                        <p>
                            <?= lang("App.operations") ?>
                            <i class="nav-arrow fas fa-angle-right"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <?php if(can('transport.view')): ?>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('transports') ?>" class="nav-link <?= ($segment1 === 'transports') ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-truck text-danger"></i>
                                <p><?= lang("App.transports") ?></p>
                            </a>
                            <?= $quickAdd('transports/create', 'transport.create', 'Add Transport') ?>
                        </li>
                        <?php endif; ?>
                        <?php if(can('vehicle.view')): ?>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('vehicles') ?>" class="nav-link <?= ($segment1 === 'vehicles') ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-truck-moving text-warning"></i>
                                <p><?= lang("App.vehicles") ?></p>
                            </a>
                            <?= $quickAdd('vehicles/create', 'vehicle.create', 'Add Vehicle') ?>
                        </li>
                        <?php endif; ?>
                        <?php if(can('indian_bank.view')): ?>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('indian_banks') ?>" class="nav-link <?= ($segment1 === 'indian_banks') ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-landmark text-info"></i>
                                <p><?= lang("App.indian_banks") ?></p>
                            </a>
                            <?= $quickAdd('indian_banks/create', 'indian_bank.create', 'Add Indian Bank') ?>
                        </li>
                        <?php endif; ?>
                        <?php if(can('gst_verification.view')): ?>
                        <li class="nav-item">
                            <a href="<?= site_url('gst_verification') ?>" class="nav-link <?= ($segment1 === 'gst_verification') ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-check-double text-success"></i>
                                <p><?= lang("App.gst_verification") ?></p>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if(can('all_tracking.view')): ?>
                        <li class="nav-item">
                            <a href="<?= site_url('all_tracking') ?>" class="nav-link <?= ($segment1 === 'all_tracking') ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-route text-primary"></i>
                                <p><?= lang("App.all_tracking") ?></p>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if(can('print_label.view')): ?>
                        <li class="nav-item">
                            <a href="<?= site_url('print_labels') ?>" class="nav-link <?= ($segment1 === 'print_labels') ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-tags text-warning"></i>
                                <p><?= lang("App.print_label") ?></p>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>

                <!-- FINANCE -->
                <?php if(can('bank_account.view') || can('cheque_deposit.view')): ?>
                <li class="nav-item <?= $isFinance ? 'menu-open' : '' ?>">
                    <a href="#" class="nav-link <?= $isFinance ? 'active' : '' ?>">
                        <i class="nav-icon fas fa-university text-primary"></i>
                        <p>
                            <?= lang("App.finance") ?>
                            <i class="nav-arrow fas fa-angle-right"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <?php if(can('bank_account.view')): ?>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('bank_accounts') ?>" class="nav-link <?= ($segment1 === 'bank_accounts') ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-university text-primary"></i>
                                <p><?= lang("App.bank_accounts") ?></p>
                            </a>
                            <?= $quickAdd('bank_accounts/create', 'bank_account.create', 'Add Bank Account') ?>
                        </li>
                        <li class="nav-item">
                            <a href="<?= site_url('reconciliation') ?>" class="nav-link <?= ($segment1 === 'reconciliation') ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-check-double text-success"></i>
                                <p><?= lang("App.reconciliation") ?></p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="<?= site_url('upi_qr') ?>" class="nav-link <?= ($segment1 === 'upi_qr') ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-qrcode text-warning"></i>
                                <p><?= lang("App.upi_qr") ?></p>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if(can('cheque_deposit.view')): ?>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('cheque_deposits') ?>" class="nav-link <?= ($segment1 === 'cheque_deposits') ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-money-check-alt text-info"></i>
                                <p><?= lang("App.cheque_deposit") ?></p>
                            </a>
                            <?= $quickAdd('cheque_deposits/create', 'cheque_deposit.create', 'Add Cheque Deposit') ?>
                        </li>
                        <?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>

                <!-- HR MANAGEMENT -->
                <?php if(can('employee.view') || can('attendance.view') || can('loan.view') || can('salary.view')): ?>
                <li class="nav-item <?= $isHR ? 'menu-open' : '' ?>">
                    <a href="#" class="nav-link <?= $isHR ? 'active' : '' ?>">
                        <i class="nav-icon fas fa-users text-info"></i>
                        <p>
                            <?= lang("App.hr_management") ?>
                            <i class="nav-arrow fas fa-angle-right"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <?php if(can('employee.view')): ?>
                        <li class="nav-item has-quick-add">
                            <a href="<?= site_url('employees') ?>" class="nav-link">
                                <i class="nav-icon fas fa-user-tie text-primary"></i>
                                <p><?= lang('App.employees') ?></p>
                            </a>
                            <?= $quickAdd('employees/create', 'employee.create', 'Add Employee') ?>
                        </li>
                        <?php endif; ?>
                        <?php if(can('attendance.view')): ?>
                        <li class="nav-item">
                            <a href="#" class="nav-link">
                                <i class="nav-icon fas fa-calendar-check text-success"></i>
                                <p>
                                    <?= lang('App.attendance') ?>
                                    <i class="nav-arrow fas fa-angle-right"></i>
                                </p>
                            </a>
                            <ul class="nav nav-treeview">
                                <li class="nav-item">
                                    <a href="<?= site_url('attendance') ?>" class="nav-link">
                                        <i class="fas fa-calendar-day nav-icon text-info"></i>
                                        <p><?= lang('App.daily_entry') ?></p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= site_url('attendance/report') ?>" class="nav-link">
                                        <i class="fas fa-calendar-alt nav-icon text-primary"></i>
                                        <p><?= lang('App.monthly_report') ?></p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= site_url('attendance/shortfall') ?>" class="nav-link">
                                        <i class="fas fa-calendar-minus nav-icon text-danger"></i>
                                        <p><?= lang('App.shortfall_report') ?></p>
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <?php endif; ?>
                        <?php if(can('loan.view')): ?>
                        <li class="nav-item">
                            <a href="<?= site_url('loans') ?>" class="nav-link">
                                <i class="nav-icon fas fa-hand-holding-usd text-warning"></i>
                                <p><?= lang('App.loans') ?></p>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if(can('salary.view')): ?>
                        <li class="nav-item">
                            <a href="<?= site_url('salaries') ?>" class="nav-link">
                                <i class="nav-icon fas fa-file-invoice-dollar text-success"></i>
                                <p><?= lang('App.salary') ?></p>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>

                <!-- REPORTS -->
                <?php if(can('invoice.view') || can('bill.view') || can('vendor_credit.view')): ?>
                <li class="nav-item <?= ($isReports || $isGstFilings) ? 'menu-open' : '' ?>">
                    <a href="#" class="nav-link <?= ($isReports || $isGstFilings) ? 'active' : '' ?>">
                        <i class="nav-icon fas fa-chart-bar text-info"></i>
                        <p>
                            Reports
                            <i class="nav-arrow fas fa-angle-right"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <li class="nav-item">
                            <a href="<?= site_url('reports') ?>" class="nav-link <?= ($isReports && $segment2 !== 'gstr3b') ? 'active' : '' ?>">
                                <i class="fas fa-percent nav-icon text-success"></i>
                                <p><?= lang("App.gst_reports") ?></p>
                            </a>
                        </li>
                        <?php if(can('bill.view')): ?>
                        <li class="nav-item">
                            <a href="<?= site_url('reports/gstr3b') ?>" class="nav-link <?= ($segment1 === 'reports' && $segment2 === 'gstr3b') ? 'active' : '' ?>">
                                <i class="fas fa-file-alt nav-icon text-primary"></i>
                                <p>GSTR-3B</p>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if(can('invoice.view')): ?>
                        <li class="nav-item">
                            <a href="<?= site_url('gst_filings') ?>" class="nav-link <?= $isGstFilings ? 'active' : '' ?>">
                                <i class="fas fa-file-invoice nav-icon text-warning"></i>
                                <p><?= lang("App.gst_filings") ?></p>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>

                <!-- ADMINISTRATION -->
                <?php if(can('user.view') || can('role.view') || can('setting.view') || can('module.view') || can('permission.view')): ?>
                <li class="nav-item <?= $isAdmin ? 'menu-open' : '' ?>">
                    <a href="#" class="nav-link <?= $isAdmin ? 'active' : '' ?>">
                        <i class="nav-icon fas fa-shield-alt text-danger"></i>
                        <p>
                            <?= lang('App.admin') ?>
                            <i class="nav-arrow fas fa-angle-right"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <?php if(can('user.view') || can('role.view') || can('module.view') || can('permission.view')): ?>
                        <li class="nav-item <?= $isUserMgmt ? 'menu-open' : '' ?>">
                            <a href="#" class="nav-link <?= $isUserMgmt ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-users-cog text-warning"></i>
                                <p>
                                    <?= lang('App.user_management') ?>
                                    <i class="nav-arrow fas fa-angle-right"></i>
                                </p>
                            </a>
                            <ul class="nav nav-treeview">
                                <?php if(can('user.view')): ?>
                                <li class="nav-item">
                                    <a href="<?= site_url('users') ?>" class="nav-link <?= $segment1 === 'users' ? 'active' : '' ?>">
                                        <i class="fas fa-users nav-icon text-primary"></i>
                                        <p><?= lang('App.users') ?></p>
                                    </a>
                                </li>
                                <?php endif; ?>
                                <?php if(can('role.view')): ?>
                                <li class="nav-item">
                                    <a href="<?= site_url('roles') ?>" class="nav-link <?= $segment1 === 'roles' ? 'active' : '' ?>">
                                        <i class="fas fa-user-shield nav-icon text-danger"></i>
                                        <p><?= lang('App.roles') ?></p>
                                    </a>
                                </li>
                                <?php endif; ?>
                                
                                <?php if(can('module.view')): ?>
                                <li class="nav-item">
                                    <a href="<?= site_url('modules') ?>" class="nav-link <?= $segment1 === 'modules' ? 'active' : '' ?>">
                                        <i class="fas fa-cubes nav-icon text-success"></i>
                                        <p><?= lang("App.modules") ?></p>
                                    </a>
                                </li>
                                <?php endif; ?>

                                <?php if(can('permission.view')): ?>
                                <li class="nav-item">
                                    <a href="<?= site_url('permissions') ?>" class="nav-link <?= $segment1 === 'permissions' ? 'active' : '' ?>">
                                        <i class="fas fa-key nav-icon text-warning"></i>
                                        <p><?= lang("App.permissions") ?></p>
                                    </a>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </li>
                        <?php endif; ?>

                        <?php if(can('setting.view') || can('country.view') || can('state.view')): ?>
                        <li class="nav-item <?= $isSettingsSection ? 'menu-open' : '' ?>">
                            <a href="#" class="nav-link <?= $isSettingsSection ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-cogs text-secondary"></i>
                                <p>
                                    <?= lang('App.settings') ?>
                                    <i class="nav-arrow fas fa-angle-right"></i>
                                </p>
                            </a>
                            <ul class="nav nav-treeview">
                                <?php if(can('setting.view')): ?>
                                <li class="nav-item">
                                    <a href="<?= site_url('settings') ?>" class="nav-link <?= ($segment1 === 'settings' && empty($segment2)) ? 'active' : '' ?>">
                                        <i class="fas fa-tools nav-icon text-info"></i>
                                        <p><?= lang("App.app_settings") ?></p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= site_url('settings/print') ?>" class="nav-link <?= ($segment1 === 'settings' && $segment2 === 'print') ? 'active' : '' ?>">
                                        <i class="fas fa-print nav-icon text-primary"></i>
                                        <p><?= lang("App.print_settings") ?></p>
                                    </a>
                                </li>
                                <?php endif; ?>
                                <?php if(can('country.view')): ?>
                                <li class="nav-item">
                                    <a href="<?= site_url('countries') ?>" class="nav-link <?= $segment1 === 'countries' ? 'active' : '' ?>">
                                        <i class="fas fa-globe nav-icon text-primary"></i>
                                        <p><?= lang("App.countries") ?></p>
                                    </a>
                                </li>
                                <?php endif; ?>
                                <?php if(can('state.view')): ?>
                                <li class="nav-item">
                                    <a href="<?= site_url('states') ?>" class="nav-link <?= $segment1 === 'states' ? 'active' : '' ?>">
                                        <i class="fas fa-map nav-icon text-success"></i>
                                        <p><?= lang("App.states") ?></p>
                                    </a>
                                </li>
                                <?php endif; ?>
                                

                                
                                <?php if(can('tax.view')): ?>
                                <li class="nav-item">
                                    <a href="<?= site_url('settings/taxes') ?>" class="nav-link <?= ($segment1 === 'settings' && $segment2 === 'taxes') ? 'active' : '' ?>">
                                        <i class="fas fa-percent nav-icon text-success"></i>
                                        <p><?= lang("App.taxes") ?></p>
                                    </a>
                                </li>
                                <?php endif; ?>

                                <?php if(session('role') === 'admin' || can('setting.view') || can('zoho.view')): ?>
                                <li class="nav-item <?= $isIntegrations ? 'menu-open' : '' ?>">
                                    <a href="#" class="nav-link <?= $isIntegrations ? 'active' : '' ?>">
                                        <i class="fas fa-plug nav-icon text-warning"></i>
                                        <p>
                                            Integrations
                                            <i class="nav-arrow fas fa-angle-right"></i>
                                        </p>
                                    </a>
                                    <ul class="nav nav-treeview">
                                        <li class="nav-item">
                                            <a href="<?= site_url('settings/integrations/zoho') ?>" class="nav-link <?= ($isIntegrations && $segment3 === 'zoho' && ($segment4 === '' || empty($segment4))) ? 'active' : '' ?>">
                                                <i class="fas fa-book-open nav-icon text-info"></i>
                                                <p><?= lang("App.zoho_books") ?></p>
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a href="<?= site_url('settings/integrations/amazon') ?>" class="nav-link <?= ($isIntegrations && $segment3 === 'amazon') ? 'active' : '' ?>">
                                                <i class="fab fa-amazon nav-icon text-warning"></i>
                                                <p><?= lang("App.amazon_seller") ?></p>
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a href="<?= site_url('settings/integrations/whatsapp') ?>" class="nav-link <?= ($isIntegrations && $segment3 === 'whatsapp') ? 'active' : '' ?>">
                                                <i class="fab fa-whatsapp nav-icon text-success"></i>
                                                <p><?= lang("App.whatsapp_meta") ?></p>
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a href="<?= site_url('settings/integrations/zoho/sync') ?>" class="nav-link <?= ($isIntegrations && $segment4 === 'sync') ? 'active' : '' ?>">
                                                <i class="fas fa-sync-alt nav-icon text-success"></i>
                                                <p><?= lang("App.zoho_sync") ?></p>
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a href="<?= site_url('settings/integrations/zoho/conflicts') ?>" class="nav-link <?= ($isIntegrations && $segment4 === 'conflicts') ? 'active' : '' ?>">
                                                <i class="fas fa-code-branch nav-icon text-danger"></i>
                                                <p><?= lang("App.zoho_conflicts") ?></p>
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a href="<?= site_url('settings/integrations/zoho/reconciliation') ?>" class="nav-link <?= ($isIntegrations && $segment4 === 'reconciliation') ? 'active' : '' ?>">
                                                <i class="fas fa-balance-scale nav-icon text-primary"></i>
                                                <p><?= lang("App.zoho_reconciliation") ?></p>
                                            </a>
                                        </li>
                                    </ul>
                                </li>
                                <?php endif; ?>

                                <?php if(can('setting.view') || session('role') === 'admin'): ?>
                                <li class="nav-item">
                                    <a href="<?= site_url('settings/transport-check-logs') ?>" class="nav-link <?= ($segment1 === 'settings' && $segment2 === 'transport-check-logs') ? 'active' : '' ?>">
                                        <i class="fas fa-shipping-fast nav-icon text-info"></i>
                                        <p>Transport Check Logs</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= site_url('settings/backup') ?>" class="nav-link <?= ($segment1 === 'settings' && $segment2 === 'backup') ? 'active' : '' ?>">
                                        <i class="fas fa-database nav-icon text-warning"></i>
                                        <p><?= lang("App.database_backup") ?></p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= site_url('settings/maintenance') ?>" class="nav-link <?= ($segment1 === 'settings' && $segment2 === 'maintenance') ? 'active' : '' ?>">
                                        <i class="fas fa-tools nav-icon text-danger"></i>
                                        <p><?= lang("App.maintenance_mode") ?></p>
                                    </a>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </li>
                        <?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>
            </ul>
                
        </nav>
    </div>
</aside>
