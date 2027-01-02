<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'AuthController::login');
$routes->get('login', 'AuthController::login');
$routes->post('attemptLogin', 'AuthController::attemptLogin');
$routes->get('logout', 'AuthController::logout');
$routes->get('lang/(:segment)', 'Home::lang/$1');

// Token-protected cron URL for shared hosting (no CLI/spark required)
$routes->get('cron/whatsapp/owner-summary', 'WhatsAppSettingsController::cronOwnerSummary');
$routes->get('cron/quotations/expire-old-drafts', 'QuotationController::cronExpireOldDrafts');

// Official Meta WhatsApp Cloud API Webhook (verification GET + events POST)
$routes->get('webhook/whatsapp', 'WhatsAppWebhookController::verify');
$routes->post('webhook/whatsapp', 'WhatsAppWebhookController::receive');



    // Dashboard protected group
    $routes->group('', ['filter' => 'auth'], function ($routes) {
        $routes->get('dashboard', 'Home::index');
        $routes->get('dashboard/chart-data', 'Home::getChartData');
        $routes->get('dashboard/top-data', 'Home::getTopData');
        $routes->get('dashboard/category-chart-data', 'Home::categoryChartData');


    // Profile
    $routes->get('profile', 'AuthController::profile');
    $routes->get('profile/change_password', 'AuthController::changePassword');
    $routes->post('profile/change_password', 'AuthController::updatePassword');

    // Countries
    $routes->get('countries', 'CountryController::index', ['filter' => 'permission:country.view']);
    $routes->get('countries/create', 'CountryController::create', ['filter' => 'permission:country.create']);
    $routes->post('countries/store', 'CountryController::store', ['filter' => 'permission:country.create']);
    $routes->get('countries/edit/(:num)', 'CountryController::edit/$1', ['filter' => 'permission:country.edit']);
    $routes->post('countries/update/(:num)', 'CountryController::update/$1', ['filter' => 'permission:country.edit']);
    $routes->get('countries/delete/(:num)', 'CountryController::delete/$1', ['filter' => 'permission:country.delete']);

    // States
    $routes->get('states', 'StateController::index', ['filter' => 'permission:state.view']);
    $routes->get('states/create', 'StateController::create', ['filter' => 'permission:state.create']);
    $routes->post('states/store', 'StateController::store', ['filter' => 'permission:state.create']);
    $routes->get('states/edit/(:num)', 'StateController::edit/$1', ['filter' => 'permission:state.edit']);
    $routes->post('states/update/(:num)', 'StateController::update/$1', ['filter' => 'permission:state.edit']);
    $routes->get('states/delete/(:num)', 'StateController::delete/$1', ['filter' => 'permission:state.delete']);

    // Agents
    $routes->get('agents', 'AgentController::index', ['filter' => 'permission:agent.view']);
    $routes->get('agents/create', 'AgentController::create', ['filter' => 'permission:agent.create']);
    $routes->post('agents/store', 'AgentController::store', ['filter' => 'permission:agent.create']);
    $routes->get('agents/view/(:num)', 'AgentController::view/$1', ['filter' => 'permission:agent.view']);
    $routes->get('agents/edit/(:num)', 'AgentController::edit/$1', ['filter' => 'permission:agent.edit']);
    $routes->post('agents/update/(:num)', 'AgentController::update/$1', ['filter' => 'permission:agent.edit']);
    $routes->get('agents/delete/(:num)', 'AgentController::delete/$1', ['filter' => 'permission:agent.delete']);

    // Transports
    $routes->get('transports', 'TransportController::index', ['filter' => 'permission:transport.view']);
    $routes->post('transports/sync-zoho', 'TransportController::syncFromZoho', ['filter' => 'permission:transport.edit']);
    $routes->get('transports/create', 'TransportController::create', ['filter' => 'permission:transport.create']);
    $routes->post('transports/store', 'TransportController::store', ['filter' => 'permission:transport.create']);
    $routes->get('transports/view/(:num)', 'TransportController::view/$1', ['filter' => 'permission:transport.view']);
    $routes->get('transports/edit/(:num)', 'TransportController::edit/$1', ['filter' => 'permission:transport.edit']);
    $routes->post('transports/update/(:num)', 'TransportController::update/$1', ['filter' => 'permission:transport.edit']);
    $routes->get('transports/delete/(:num)', 'TransportController::delete/$1', ['filter' => 'permission:transport.delete']);

    // Indian Banks (Operations)
    $routes->get('indian_banks', 'IndianBankController::index', ['filter' => 'permission:indian_bank.view']);
    $routes->get('indian_banks/create', 'IndianBankController::create', ['filter' => 'permission:indian_bank.create']);
    $routes->post('indian_banks/store', 'IndianBankController::store', ['filter' => 'permission:indian_bank.create']);
    $routes->get('indian_banks/edit/(:num)', 'IndianBankController::edit/$1', ['filter' => 'permission:indian_bank.edit']);
    $routes->post('indian_banks/update/(:num)', 'IndianBankController::update/$1', ['filter' => 'permission:indian_bank.edit']);
    $routes->get('indian_banks/delete/(:num)', 'IndianBankController::delete/$1', ['filter' => 'permission:indian_bank.delete']);

    // Cheque Deposits
    $routes->get('cheque_deposits', 'ChequeDepositController::index', ['filter' => 'permission:cheque_deposit.view']);
    $routes->get('cheque_deposits/create', 'ChequeDepositController::create', ['filter' => 'permission:cheque_deposit.create']);
    $routes->post('cheque_deposits/store', 'ChequeDepositController::store', ['filter' => 'permission:cheque_deposit.create']);
    $routes->get('cheque_deposits/view/(:num)', 'ChequeDepositController::view/$1', ['filter' => 'permission:cheque_deposit.view']);
    $routes->get('cheque_deposits/edit/(:num)', 'ChequeDepositController::edit/$1', ['filter' => 'permission:cheque_deposit.edit']);
    $routes->post('cheque_deposits/update/(:num)', 'ChequeDepositController::update/$1', ['filter' => 'permission:cheque_deposit.edit']);
    $routes->post('cheque_deposits/upload-image/(:num)', 'ChequeDepositController::uploadImage/$1', ['filter' => 'permission:cheque_deposit.edit']);
    $routes->post('cheque_deposits/upload-challan/(:num)', 'ChequeDepositController::uploadChallan/$1', ['filter' => 'permission:cheque_deposit.edit']);
    $routes->post('cheque_deposits/update-status/(:num)', 'ChequeDepositController::updateStatus/$1', ['filter' => 'permission:cheque_deposit.edit']);
    $routes->post('cheque_deposits/reschedule/(:num)', 'ChequeDepositController::reschedule/$1', ['filter' => 'permission:cheque_deposit.edit']);
    $routes->post('cheque_deposits/redeposit/(:num)', 'ChequeDepositController::redeposit/$1', ['filter' => 'permission:cheque_deposit.edit']);
    $routes->post('cheque_deposits/link-payment/(:num)', 'ChequeDepositController::linkPayment/$1', ['filter' => 'permission:cheque_deposit.edit']);
    $routes->get('cheque_deposits/customer-last-bank/(:num)', 'ChequeDepositController::customerLastBank/$1', ['filter' => 'permission:cheque_deposit.view']);
    $routes->get('cheque_deposits/history/(:num)', 'ChequeDepositController::history/$1', ['filter' => 'permission:cheque_deposit.view']);
    $routes->get('cheque_deposits/delete/(:num)', 'ChequeDepositController::delete/$1', ['filter' => 'permission:cheque_deposit.delete']);

    // Vehicles
    $routes->get('vehicles', 'VehicleController::index', ['filter' => 'permission:vehicle.view']);
    $routes->get('vehicles/create', 'VehicleController::create', ['filter' => 'permission:vehicle.create']);
    $routes->post('vehicles/store', 'VehicleController::store', ['filter' => 'permission:vehicle.create']);
    $routes->get('vehicles/edit/(:num)', 'VehicleController::edit/$1', ['filter' => 'permission:vehicle.edit']);
    $routes->post('vehicles/update/(:num)', 'VehicleController::update/$1', ['filter' => 'permission:vehicle.edit']);
    $routes->get('vehicles/delete/(:num)', 'VehicleController::delete/$1', ['filter' => 'permission:vehicle.delete']);

    // User Management
    $routes->get('users', 'UserController::index', ['filter' => 'permission:user.view']);
    $routes->get('users/create', 'UserController::create', ['filter' => 'permission:user.create']);
    $routes->post('users/store', 'UserController::store', ['filter' => 'permission:user.create']);
    $routes->get('users/edit/(:num)', 'UserController::edit/$1', ['filter' => 'permission:user.edit']);
    $routes->post('users/update/(:num)', 'UserController::update/$1', ['filter' => 'permission:user.edit']);
    $routes->get('users/delete/(:num)', 'UserController::delete/$1', ['filter' => 'permission:user.delete']);
    $routes->get('users/convert/(:num)', 'UserController::convertFromEmployee/$1', ['filter' => 'permission:user.create']);
    $routes->post('users/store-conversion', 'UserController::storeFromEmployee', ['filter' => 'permission:user.create']);

    // Role Management
    $routes->get('roles', 'RoleController::index', ['filter' => 'permission:role.view']);
    $routes->get('roles/create', 'RoleController::create', ['filter' => 'permission:role.create']);
    $routes->post('roles/store', 'RoleController::store', ['filter' => 'permission:role.create']);
    $routes->get('roles/edit/(:num)', 'RoleController::edit/$1', ['filter' => 'permission:role.edit']);
    $routes->post('roles/update/(:num)', 'RoleController::update/$1', ['filter' => 'permission:role.edit']);
    $routes->get('roles/delete/(:num)', 'RoleController::delete/$1', ['filter' => 'permission:role.delete']);
    $routes->get('roles/permissions/(:num)', 'RoleController::permissions/$1', ['filter' => 'permission:role.edit']);
    $routes->post('roles/permissions/update/(:num)', 'RoleController::updatePermissions/$1', ['filter' => 'permission:role.edit']);

    // Module Management
    $routes->get('modules', 'ModuleController::index', ['filter' => 'permission:module.view']);
    $routes->get('modules/create', 'ModuleController::create', ['filter' => 'permission:module.create']);
    $routes->post('modules/store', 'ModuleController::store', ['filter' => 'permission:module.create']);
    $routes->get('modules/edit/(:num)', 'ModuleController::edit/$1', ['filter' => 'permission:module.edit']);
    $routes->post('modules/update/(:num)', 'ModuleController::update/$1', ['filter' => 'permission:module.edit']);
    $routes->get('modules/delete/(:num)', 'ModuleController::delete/$1', ['filter' => 'permission:module.delete']);

    // Permission Management
    $routes->get('permissions', 'PermissionController::index', ['filter' => 'permission:permission.view']);
    $routes->get('permissions/create', 'PermissionController::create', ['filter' => 'permission:permission.create']);
    $routes->post('permissions/store', 'PermissionController::store', ['filter' => 'permission:permission.create']);
    $routes->get('permissions/edit/(:num)', 'PermissionController::edit/$1', ['filter' => 'permission:permission.edit']);
    $routes->post('permissions/update/(:num)', 'PermissionController::update/$1', ['filter' => 'permission:permission.edit']);
    $routes->get('permissions/delete/(:num)', 'PermissionController::delete/$1', ['filter' => 'permission:permission.delete']);

    // Employee Management
    $routes->get('employees', 'EmployeeController::index', ['filter' => 'permission:employee.view']);
    $routes->get('employees/create', 'EmployeeController::create', ['filter' => 'permission:employee.create']);
    $routes->post('employees/store', 'EmployeeController::store', ['filter' => 'permission:employee.create']);
    $routes->get('employees/view/(:num)', 'EmployeeController::view/$1', ['filter' => 'permission:employee.view']);
    $routes->get('employees/edit/(:num)', 'EmployeeController::edit/$1', ['filter' => 'permission:employee.edit']);
    $routes->post('employees/update/(:num)', 'EmployeeController::update/$1', ['filter' => 'permission:employee.edit']);
    $routes->get('employees/delete/(:num)', 'EmployeeController::delete/$1', ['filter' => 'permission:employee.delete']);

    // Attendance Management
    $routes->get('attendance', 'AttendanceController::index', ['filter' => 'permission:attendance.view']);
    $routes->post('attendance/store', 'AttendanceController::store', ['filter' => 'permission:attendance.create']);
    $routes->get('attendance/report', 'AttendanceController::report', ['filter' => 'permission:attendance.view']);
    $routes->get('attendance/shortfall', 'AttendanceController::shortfall', ['filter' => 'permission:attendance.view']);

    // Loan Management
    $routes->get('loans', 'LoanController::index', ['filter' => 'permission:loan.view']);
    $routes->get('loans/create', 'LoanController::create', ['filter' => 'permission:loan.create']);
    $routes->post('loans/store', 'LoanController::store', ['filter' => 'permission:loan.create']);
    $routes->get('loans/view/(:num)', 'LoanController::view/$1', ['filter' => 'permission:loan.view']);
    $routes->get('loans/edit/(:num)', 'LoanController::edit/$1', ['filter' => 'permission:loan.edit']);
    $routes->post('loans/update/(:num)', 'LoanController::update/$1', ['filter' => 'permission:loan.edit']);
    $routes->get('loans/delete/(:num)', 'LoanController::delete/$1', ['filter' => 'permission:loan.delete']);

    // Setting Management
    $routes->get('settings', 'SettingController::index', ['filter' => 'permission:setting.view']);
    $routes->post('settings/update', 'SettingController::update', ['filter' => 'permission:setting.edit']);

    // Print Settings / Document Print Configuration
    $routes->group('settings/print', ['filter' => 'permission:setting.view'], function ($routes) {
        $routes->get('', 'PrintSettingsController::index');
        $routes->post('save', 'PrintSettingsController::save', ['filter' => 'permission:setting.edit']);
        $routes->post('reset', 'PrintSettingsController::reset', ['filter' => 'permission:setting.edit']);
        $routes->post('copy', 'PrintSettingsController::copy', ['filter' => 'permission:setting.edit']);
        $routes->match(['get', 'post'], 'preview', 'PrintSettingsController::preview');
        $routes->match(['get', 'post'], 'pdf-preview', 'PrintSettingsController::pdfPreview');
    });

    // Salary Management
    $routes->get('salaries', 'SalaryController::index', ['filter' => 'permission:salary.view']);
    $routes->get('salaries/calculate', 'SalaryController::calculate', ['filter' => 'permission:salary.create']);
    $routes->post('salaries/process', 'SalaryController::process', ['filter' => 'permission:salary.create']);
    $routes->get('salaries/payslip/(:num)', 'SalaryController::payslip/$1', ['filter' => 'permission:salary.view']);
    $routes->get('salaries/mark-paid/(:num)', 'SalaryController::markPaid/$1', ['filter' => 'permission:salary.edit']);
    $routes->get('salaries/mark-unpaid/(:num)', 'SalaryController::markUnpaid/$1', ['filter' => 'permission:salary.edit']);
    $routes->get('salaries/delete/(:num)', 'SalaryController::delete/$1', ['filter' => 'permission:salary.delete']);

    // Bank Account Management
    $routes->get('bank_accounts', 'BankAccountController::index', ['filter' => 'permission:bank_account.view']);
    $routes->get('bank_accounts/create', 'BankAccountController::create', ['filter' => 'permission:bank_account.create']);
    $routes->post('bank_accounts/store', 'BankAccountController::store', ['filter' => 'permission:bank_account.create']);
    $routes->get('bank_accounts/edit/(:num)', 'BankAccountController::edit/$1', ['filter' => 'permission:bank_account.edit']);
    $routes->post('bank_accounts/update/(:num)', 'BankAccountController::update/$1', ['filter' => 'permission:bank_account.edit']);
    $routes->get('bank_accounts/delete/(:num)', 'BankAccountController::delete/$1', ['filter' => 'permission:bank_account.delete']);

    // Bank Transaction Management (Statements)
    $routes->get('bank_accounts/statement/(:num)', 'BankTransactionController::index/$1', ['filter' => 'permission:bank_account.view']);
    $routes->post('bank_accounts/transactions/store', 'BankTransactionController::store', ['filter' => 'permission:bank_account.edit']);

    // UPI QR (Finance -> UPI QR)
    $routes->get('upi_qr', 'UpiQrController::index', ['filter' => 'permission:bank_account.view']);
    $routes->match(['GET', 'POST'], 'upi_qr/generate', 'UpiQrController::generate', ['filter' => 'permission:bank_account.view']);
    $routes->post('upi_qr/save', 'UpiQrController::save', ['filter' => 'permission:bank_account.view']);
    $routes->get('upi_qr/print/(:num)', 'UpiQrController::printView/$1', ['filter' => 'permission:bank_account.view']);
    $routes->post('upi_qr/delete/(:num)', 'UpiQrController::delete/$1', ['filter' => 'permission:bank_account.view']);

    // Bought Note (Purchases -> Bought Note)
    $routes->get('bought_notes', 'BoughtNoteController::index', ['filter' => 'permission:bill.view']);
    $routes->get('bought_notes/manage', 'BoughtNoteController::manage', ['filter' => 'permission:bill.view']);
    $routes->get('bought_notes/history', 'BoughtNoteController::history', ['filter' => 'permission:bill.view']);
    $routes->get('bought_notes/suppliers', 'BoughtNoteController::suppliers', ['filter' => 'permission:bill.view']);
    $routes->post('bought_notes/store', 'BoughtNoteController::store', ['filter' => 'permission:bill.view']);
    $routes->post('bought_notes/update/(:num)', 'BoughtNoteController::update/$1', ['filter' => 'permission:bill.view']);
    $routes->post('bought_notes/delete/(:num)', 'BoughtNoteController::delete/$1', ['filter' => 'permission:bill.view']);
    $routes->post('bought_notes/clear-period', 'BoughtNoteController::clearPeriod', ['filter' => 'permission:bill.view']);
    $routes->post('bought_notes/import-csv', 'BoughtNoteController::importCsv', ['filter' => 'permission:bill.view']);
    $routes->get('bought_notes/export-csv', 'BoughtNoteController::exportCsv', ['filter' => 'permission:bill.view']);
    $routes->get('bought_notes/export-txt', 'BoughtNoteController::exportTxt', ['filter' => 'permission:bill.view']);
    $routes->get('bought_notes/print', 'BoughtNoteController::printRegister', ['filter' => 'permission:bill.view']);

    // Purchase Suspense Transactions
    $routes->get('suspense', 'SuspenseController::index', ['filter' => 'permission:suspense.view']);
    $routes->get('suspense/create', 'SuspenseController::create', ['filter' => 'permission:suspense.create']);
    $routes->post('suspense/store', 'SuspenseController::store', ['filter' => 'permission:suspense.create']);
    $routes->get('suspense/view/(:num)', 'SuspenseController::view/$1', ['filter' => 'permission:suspense.view']);
    $routes->get('suspense/edit/(:num)', 'SuspenseController::edit/$1', ['filter' => 'permission:suspense.edit']);
    $routes->post('suspense/update/(:num)', 'SuspenseController::update/$1', ['filter' => 'permission:suspense.edit']);
    $routes->post('suspense/update-status/(:num)', 'SuspenseController::updateStatus/$1', ['filter' => 'permission:suspense.edit']);
    $routes->get('suspense/delete-check/(:num)', 'SuspenseController::deleteCheck/$1', ['filter' => 'permission:suspense.delete']);
    $routes->post('suspense/delete/(:num)', 'SuspenseController::delete/$1', ['filter' => 'permission:suspense.delete']);

    // Purchase Orders
    $routes->get('purchase_orders', 'PurchaseOrderController::index', ['filter' => 'permission:purchase_order.view']);
    $routes->get('purchase_orders/create', 'PurchaseOrderController::create', ['filter' => 'permission:purchase_order.create']);
    $routes->post('purchase_orders/store', 'PurchaseOrderController::store', ['filter' => 'permission:purchase_order.create']);
    $routes->get('purchase_orders/view/(:num)', 'PurchaseOrderController::view/$1', ['filter' => 'permission:purchase_order.view']);
    $routes->get('purchase_orders/edit/(:num)', 'PurchaseOrderController::edit/$1', ['filter' => 'permission:purchase_order.edit']);
    $routes->post('purchase_orders/update/(:num)', 'PurchaseOrderController::update/$1', ['filter' => 'permission:purchase_order.edit']);
    $routes->post('purchase_orders/update-status/(:num)', 'PurchaseOrderController::updateStatus/$1', ['filter' => 'permission:purchase_order.edit']);
    $routes->get('purchase_orders/convert-bill/(:num)', 'PurchaseOrderController::convertToBill/$1', ['filter' => 'permission:bill.create']);
    $routes->get('purchase_orders/print/(:num)', 'PurchaseOrderController::print/$1', ['filter' => 'permission:purchase_order.view']);
    $routes->get('purchase_orders/delete-check/(:num)', 'PurchaseOrderController::deleteCheck/$1', ['filter' => 'permission:purchase_order.delete']);
    $routes->post('purchase_orders/delete/(:num)', 'PurchaseOrderController::delete/$1', ['filter' => 'permission:purchase_order.delete']);
    $routes->get('bank_accounts/transactions/edit/(:num)', 'BankTransactionController::edit/$1', ['filter' => 'permission:bank_account.edit']);
    $routes->post('bank_accounts/transactions/update/(:num)', 'BankTransactionController::update/$1', ['filter' => 'permission:bank_account.edit']);
    $routes->get('bank_accounts/transactions/delete/(:num)', 'BankTransactionController::delete/$1', ['filter' => 'permission:bank_account.edit']);

    // Bank Reconciliation
    $routes->get('reconciliation', 'ReconciliationController::index', ['filter' => 'permission:bank_account.view']);
    $routes->get('reconciliation/account/(:num)', 'ReconciliationController::account/$1', ['filter' => 'permission:bank_account.view']);
    $routes->post('reconciliation/match', 'ReconciliationController::match', ['filter' => 'permission:bank_account.edit']);
    $routes->post('reconciliation/unmatch', 'ReconciliationController::unmatch', ['filter' => 'permission:bank_account.edit']);
    $routes->get('reconciliation/report/(:num)/(:any)/(:any)', 'ReconciliationController::report/$1/$2/$3', ['filter' => 'permission:bank_account.view']);

    // Calendar Routes
    $routes->group('calendar', ['filter' => 'permission:calendar.view'], function ($routes) {
        $routes->get('/', 'CalendarController::index');
        $routes->get('notifications', 'CalendarController::notifications');
        $routes->get('create', 'CalendarController::create', ['filter' => 'permission:calendar.create']);
        $routes->get('view/(:num)', 'CalendarController::view/$1');
        $routes->get('edit/(:num)', 'CalendarController::edit/$1', ['filter' => 'permission:calendar.edit']);
        $routes->get('history', 'CalendarController::history');
        $routes->get('fetch', 'CalendarController::fetchEvents');
        $routes->post('store', 'CalendarController::store', ['filter' => 'permission:calendar.create']);
        $routes->post('update/(:num)', 'CalendarController::update/$1', ['filter' => 'permission:calendar.edit']);
        $routes->post('progress/(:num)', 'CalendarController::logProgress/$1', ['filter' => 'permission:calendar.edit']);
        $routes->post('delete/(:num)', 'CalendarController::delete/$1', ['filter' => 'permission:calendar.delete']);
        $routes->get('check', 'CalendarController::checkReminders');
    });

    // Expense Management
    $routes->get('expenses', 'ExpenseController::index', ['filter' => 'permission:expense.view']);
    $routes->get('expenses/create', 'ExpenseController::create', ['filter' => 'permission:expense.create']);
    $routes->post('expenses/store', 'ExpenseController::store', ['filter' => 'permission:expense.create']);
    $routes->get('expenses/view/(:num)', 'ExpenseController::view/$1', ['filter' => 'permission:expense.view']);
    $routes->get('expenses/edit/(:num)', 'ExpenseController::edit/$1', ['filter' => 'permission:expense.edit']);
    $routes->post('expenses/update/(:num)', 'ExpenseController::update/$1', ['filter' => 'permission:expense.edit']);
    $routes->post('expenses/upload-receipt/(:num)', 'ExpenseController::uploadReceipt/$1', ['filter' => 'permission:expense.edit']);
    $routes->post('expenses/delete-receipt/(:num)', 'ExpenseController::deleteReceipt/$1', ['filter' => 'permission:expense.edit']);
    $routes->get('expenses/delete/(:num)', 'ExpenseController::delete/$1', ['filter' => 'permission:expense.delete']);

    // Expense Category Management
    $routes->get('expense_categories', 'ExpenseCategoryController::index', ['filter' => 'permission:expense.view']);
    $routes->get('expense_categories/view/(:num)', 'ExpenseCategoryController::view/$1', ['filter' => 'permission:expense.view']);
    $routes->get('expense_categories/create', 'ExpenseCategoryController::create', ['filter' => 'permission:expense.create']);
    $routes->post('expense_categories/store', 'ExpenseCategoryController::store', ['filter' => 'permission:expense.create']);
    $routes->get('expense_categories/edit/(:num)', 'ExpenseCategoryController::edit/$1', ['filter' => 'permission:expense.edit']);
    $routes->post('expense_categories/update/(:num)', 'ExpenseCategoryController::update/$1', ['filter' => 'permission:expense.edit']);
    $routes->get('expense_categories/delete/(:num)', 'ExpenseCategoryController::delete/$1', ['filter' => 'permission:expense.delete']);

    // Sales (Customers) Management
    $routes->get('customers', 'CustomerController::index', ['filter' => 'permission:customer.view']);
    $routes->get('customers/datatable', 'CustomerController::datatable', ['filter' => 'permission:customer.view']);
    $routes->get('customers/create', 'CustomerController::create', ['filter' => 'permission:customer.create']);
    $routes->post('customers/store', 'CustomerController::store', ['filter' => 'permission:customer.create']);
    $routes->get('customers/view/(:num)', 'CustomerController::view/$1', ['filter' => 'permission:customer.view']);
    $routes->get('customers/edit/(:num)', 'CustomerController::edit/$1', ['filter' => 'permission:customer.edit']);
    $routes->post('customers/update/(:num)', 'CustomerController::update/$1', ['filter' => 'permission:customer.edit']);
    $routes->get('customers/delete/(:num)', 'CustomerController::delete/$1', ['filter' => 'permission:customer.delete']);
    $routes->get('customers/statement/(:num)', 'CustomerController::statement/$1', ['filter' => 'permission:customer.view']);
    $routes->get('customers/details/(:num)', 'CustomerController::getDetails/$1', ['filter' => 'permission:customer.view']);

    // Sales Returns
    $routes->get('sales_returns', 'SalesReturnController::index', ['filter' => 'permission:invoice.view']);
    $routes->get('sales_returns/create', 'SalesReturnController::create', ['filter' => 'permission:invoice.edit']);
    $routes->get('sales_returns/customer-invoices/(:num)', 'SalesReturnController::getCustomerInvoices/$1', ['filter' => 'permission:invoice.view']);
    $routes->get('sales_returns/invoice-items/(:num)', 'SalesReturnController::getInvoiceItems/$1', ['filter' => 'permission:invoice.view']);
    $routes->post('sales_returns/store', 'SalesReturnController::store', ['filter' => 'permission:invoice.edit']);
    $routes->get('sales_returns/view/(:num)', 'SalesReturnController::view/$1', ['filter' => 'permission:invoice.view']);
    $routes->get('sales_returns/print/(:num)', 'SalesReturnController::print/$1', ['filter' => 'permission:invoice.view']);
    $routes->post('sales_returns/upload-copy/(:num)', 'SalesReturnController::uploadCopy/$1', ['filter' => 'permission:invoice.edit']);
    $routes->post('sales_returns/delete-copy/(:num)', 'SalesReturnController::deleteCopy/$1', ['filter' => 'permission:invoice.edit']);
    $routes->get('sales_returns/delete-check/(:num)', 'SalesReturnController::deleteCheck/$1', ['filter' => 'permission:invoice.delete']);
    $routes->post('sales_returns/delete/(:num)', 'SalesReturnController::delete/$1', ['filter' => 'permission:invoice.delete']);

    // e-Way Bills (Zoho Books API Integration)
    $routes->get('eway_bills', 'EwayBillController::index', ['filter' => 'permission:eway_bill.view']);
    $routes->get('eway_bills/view/(:num)', 'EwayBillController::view/$1', ['filter' => 'permission:eway_bill.view']);
    $routes->get('eway_bills/print/(:num)', 'EwayBillController::print/$1', ['filter' => 'permission:eway_bill.view']);
    $routes->get('eway_bills/sync/(:num)', 'EwayBillController::sync/$1', ['filter' => 'permission:eway_bill.view']);
    $routes->get('eway_bills/pull-zoho/(:num)', 'EwayBillController::pullFromZoho/$1', ['filter' => 'permission:eway_bill.view']);

    // Purchase (Vendors) Management
    $routes->get('vendors', 'VendorController::index', ['filter' => 'permission:vendor.view']);
    $routes->get('vendors/create', 'VendorController::create', ['filter' => 'permission:vendor.create']);
    $routes->post('vendors/store', 'VendorController::store', ['filter' => 'permission:vendor.create']);
    $routes->get('vendors/details/(:num)', 'VendorController::getDetails/$1', ['filter' => 'permission:vendor.view']);
    $routes->get('vendors/view/(:num)', 'VendorController::view/$1', ['filter' => 'permission:vendor.view']);
    $routes->get('vendors/edit/(:num)', 'VendorController::edit/$1', ['filter' => 'permission:vendor.edit']);
    $routes->post('vendors/update/(:num)', 'VendorController::update/$1', ['filter' => 'permission:vendor.edit']);
    $routes->get('vendors/delete/(:num)', 'VendorController::delete/$1', ['filter' => 'permission:vendor.delete']);
    $routes->get('vendors/statement/(:num)', 'VendorController::statement/$1', ['filter' => 'permission:vendor.view']);

    // Return Shipments
    $routes->get('vendors/returns/shipments', 'VendorController::listShipments', ['filter' => 'permission:vendor.view']);
    $routes->post('vendors/returns/shipments/update/(:num)', 'VendorController::updateShipment/$1', ['filter' => 'permission:vendor.edit']);
    $routes->post('vendors/returns/shipments/update-status/(:num)', 'VendorController::updateShipmentStatus/$1', ['filter' => 'permission:vendor.edit']);

    // Inventory (Categories)
    $routes->get('product_categories', 'ProductCategoryController::index', ['filter' => 'permission:product_category.view']);
    $routes->post('product_categories/store', 'ProductCategoryController::store', ['filter' => 'permission:product_category.create']);
    $routes->get('product_categories/edit/(:num)', 'ProductCategoryController::edit/$1', ['filter' => 'permission:product_category.edit']);
    $routes->post('product_categories/update/(:num)', 'ProductCategoryController::update/$1', ['filter' => 'permission:product_category.edit']);
    $routes->get('product_categories/delete/(:num)', 'ProductCategoryController::delete/$1', ['filter' => 'permission:product_category.delete']);

    // Inventory (Products)
    $routes->get('products', 'ProductController::index', ['filter' => 'permission:product.view']);
    $routes->get('products/approvals', 'ProductController::approvals', ['filter' => 'permission:product.edit']);
    $routes->get('products/create', 'ProductController::create', ['filter' => 'permission:product.create']);
    $routes->post('products/store', 'ProductController::store', ['filter' => 'permission:product.create']);
    $routes->get('products/view/(:num)', 'ProductController::view/$1', ['filter' => 'permission:product.view']);
    $routes->get('products/edit/(:num)', 'ProductController::edit/$1', ['filter' => 'permission:product.edit']);
    $routes->post('products/update/(:num)', 'ProductController::update/$1', ['filter' => 'permission:product.edit']);
    $routes->get('products/delete/(:num)', 'ProductController::delete/$1', ['filter' => 'permission:product.delete']);
    $routes->post('products/addItem/(:num)', 'ProductController::addItem/$1', ['filter' => 'permission:product.create']);
    $routes->post('products/approveItem/(:num)', 'ProductController::approveItem/$1', ['filter' => 'permission:product.edit']);
    $routes->post('products/rejectItem/(:num)', 'ProductController::rejectItem/$1', ['filter' => 'permission:product.edit']);
    $routes->post('products/markDamaged/(:num)', 'ProductController::markDamaged/$1', ['filter' => 'permission:product.edit']);
    $routes->get('products/barcode/(:segment)', 'ProductController::getByBarcode/$1', ['filter' => 'permission:product.view']);
    $routes->get('products/live-list', 'ProductController::liveList', ['filter' => 'permission:product.view']);
    $routes->get('products/quick-meta', 'ProductController::quickMeta', ['filter' => 'permission:product.view']);
    $routes->post('products/quick-store', 'ProductController::quickStore', ['filter' => 'permission:product.create']);

    // Production (Weavers)
    $routes->get('production/weavers', 'WeaverController::index', ['filter' => 'permission:weaver.view']);
    $routes->get('production/weavers/create', 'WeaverController::create', ['filter' => 'permission:weaver.create']);
    $routes->post('production/weavers/store', 'WeaverController::store', ['filter' => 'permission:weaver.create']);
    $routes->get('production/weavers/edit/(:num)', 'WeaverController::edit/$1', ['filter' => 'permission:weaver.edit']);
    $routes->post('production/weavers/update/(:num)', 'WeaverController::update/$1', ['filter' => 'permission:weaver.edit']);
    $routes->get('production/weavers/delete/(:num)', 'WeaverController::delete/$1', ['filter' => 'permission:weaver.delete']);

    // Bills
    $routes->get('bills', 'BillController::index', ['filter' => 'permission:bill.view']);
    $routes->get('bills/check-duplicate', 'BillController::checkDuplicate', ['filter' => 'permission:bill.view']);
    $routes->get('bills/vendor-pos/(:num)', 'BillController::getVendorPurchaseOrders/$1', ['filter' => 'permission:bill.view']);
    $routes->get('bills/create', 'BillController::create', ['filter' => 'permission:bill.create']);
    $routes->get('bills/clone/(:num)', 'BillController::clone/$1', ['filter' => 'permission:bill.create']);
    $routes->post('bills/store', 'BillController::store', ['filter' => 'permission:bill.create']);
    $routes->get('bills/view/(:num)', 'BillController::view/$1', ['filter' => 'permission:bill.view']);
    $routes->get('bills/edit/(:num)', 'BillController::edit/$1', ['filter' => 'permission:bill.edit']);
    $routes->post('bills/update/(:num)', 'BillController::update/$1', ['filter' => 'permission:bill.edit']);
    $routes->post('bills/update-transport/(:num)', 'BillController::updateTransport/$1', ['filter' => 'permission:bill.edit']);
    $routes->get('bills/mark-open/(:num)', 'BillController::markAsOpen/$1', ['filter' => 'permission:bill.edit']);
    $routes->post('bills/void/(:num)', 'BillController::delete/$1', ['filter' => 'permission:bill.delete']);
    $routes->post('bills/delete/(:num)', 'BillController::destroy/$1', ['filter' => 'permission:bill.delete']);
    $routes->get('bills/delete-check/(:num)', 'BillController::deleteCheck/$1', ['filter' => 'permission:bill.delete']);
    $routes->get('bills/payment/(:num)', 'BillController::recordPayment/$1', ['filter' => 'permission:bill.edit']);
    $routes->post('bills/payment/(:num)', 'BillController::storePayment/$1', ['filter' => 'permission:bill.edit']);
    $routes->get('bills/preview-payment-advice/(:num)', 'BillController::previewPaymentAdvice/$1', ['filter' => 'permission:bill.view']);
    $routes->get('bills/advice-preview-data/(:num)', 'BillController::advicePreviewData/$1', ['filter' => 'permission:bill.view']);
    $routes->post('bills/send-payment-advice/(:num)', 'BillController::sendPaymentAdvice/$1', ['filter' => 'permission:bill.edit']);
    $routes->get('bills/print/(:num)', 'BillController::print/$1', ['filter' => 'permission:bill.view']);
    $routes->post('bills/upload-copy/(:num)', 'BillController::uploadCopy/$1', ['filter' => 'permission:bill.edit']);
    $routes->post('bills/delete-copy/(:num)', 'BillController::deleteCopy/$1', ['filter' => 'permission:bill.edit']);
    $routes->post('bills/upload-transport-lr/(:num)', 'BillController::uploadTransportLr/$1', ['filter' => 'permission:bill.edit']);
    $routes->post('bills/delete-transport-lr/(:num)', 'BillController::deleteTransportLr/$1', ['filter' => 'permission:bill.edit']);

    // Vendor Credits
    $routes->get('vendor_credits', 'VendorCreditController::index', ['filter' => 'permission:vendor_credit.view']);
    $routes->get('vendor_credits/create', 'VendorCreditController::create', ['filter' => 'permission:vendor_credit.create']);
    $routes->post('vendor_credits/store', 'VendorCreditController::store', ['filter' => 'permission:vendor_credit.create']);
    $routes->get('vendor_credits/edit/(:num)', 'VendorCreditController::edit/$1', ['filter' => 'permission:vendor_credit.edit']);
    $routes->post('vendor_credits/update/(:num)', 'VendorCreditController::update/$1', ['filter' => 'permission:vendor_credit.edit']);
    $routes->get('vendor_credits/delete-check/(:num)', 'VendorCreditController::deleteCheck/$1', ['filter' => 'permission:vendor_credit.delete']);
    $routes->get('vendor_credits/delete/(:num)', 'VendorCreditController::delete/$1', ['filter' => 'permission:vendor_credit.delete']);
    $routes->post('vendor_credits/delete/(:num)', 'VendorCreditController::delete/$1', ['filter' => 'permission:vendor_credit.delete']);
    $routes->get('vendor_credits/vendor-bills/(:num)', 'VendorCreditController::vendorBills/$1', ['filter' => 'permission:vendor_credit.view']);
    $routes->get('vendor_credits/bill-items/(:num)', 'VendorCreditController::billItems/$1', ['filter' => 'permission:vendor_credit.view']);
    $routes->get('vendor_credits/view/(:num)', 'VendorCreditController::view/$1', ['filter' => 'permission:vendor_credit.view']);
    $routes->get('vendor_credits/print/(:num)', 'VendorCreditController::print/$1', ['filter' => 'permission:vendor_credit.view']);
    $routes->get('vendor_credits/sync-zoho', 'VendorCreditController::syncZoho', ['filter' => 'permission:vendor_credit.view']);

    // Quotations
    $routes->get('quotations', 'QuotationController::index', ['filter' => 'permission:quotation.view']);
    $routes->get('quotations/create', 'QuotationController::create', ['filter' => 'permission:quotation.create']);
    $routes->post('quotations/store', 'QuotationController::store', ['filter' => 'permission:quotation.create']);
    $routes->get('quotations/view/(:num)', 'QuotationController::view/$1', ['filter' => 'permission:quotation.view']);
    $routes->get('quotations/edit/(:num)', 'QuotationController::edit/$1', ['filter' => 'permission:quotation.edit']);
    $routes->post('quotations/update/(:num)', 'QuotationController::update/$1', ['filter' => 'permission:quotation.edit']);
    $routes->post('quotations/update-status/(:num)', 'QuotationController::updateStatus/$1', ['filter' => 'permission:quotation.edit']);
    $routes->post('quotations/update-transport/(:num)', 'QuotationController::updateTransport/$1', ['filter' => 'permission:quotation.edit']);
    $routes->post('quotations/update-delivery-status/(:num)', 'QuotationController::updateDeliveryStatus/$1', ['filter' => 'permission:quotation.edit']);
    $routes->post('quotations/expire-old-drafts', 'QuotationController::expireOldDrafts', ['filter' => 'permission:quotation.edit']);
    $routes->post('quotations/sync-statuses-zoho', 'QuotationController::syncStatusesToZoho', ['filter' => 'permission:quotation.edit']);
    $routes->get('quotations/delete-check/(:num)', 'QuotationController::deleteCheck/$1', ['filter' => 'permission:quotation.delete']);
    $routes->get('quotations/delete/(:num)', 'QuotationController::delete/$1', ['filter' => 'permission:quotation.delete']);
    $routes->post('quotations/delete/(:num)', 'QuotationController::delete/$1', ['filter' => 'permission:quotation.delete']);
    $routes->get('quotations/print/(:num)', 'QuotationController::print/$1', ['filter' => 'permission:quotation.view']);
    $routes->get('quotations/convert-so/(:num)', 'QuotationController::convertToSalesOrder/$1', ['filter' => 'permission:sales_order.create']);
    $routes->get('quotations/convert-invoice/(:num)', 'QuotationController::convertToInvoice/$1', ['filter' => 'permission:invoice.create']);

    // Sales Orders
    $routes->get('sales_orders', 'SalesOrderController::index', ['filter' => 'permission:sales_order.view']);
    $routes->get('sales_orders/create', 'SalesOrderController::create', ['filter' => 'permission:sales_order.create']);
    $routes->post('sales_orders/store', 'SalesOrderController::store', ['filter' => 'permission:sales_order.create']);
    $routes->get('sales_orders/view/(:num)', 'SalesOrderController::view/$1', ['filter' => 'permission:sales_order.view']);
    $routes->get('sales_orders/edit/(:num)', 'SalesOrderController::edit/$1', ['filter' => 'permission:sales_order.edit']);
    $routes->post('sales_orders/update/(:num)', 'SalesOrderController::update/$1', ['filter' => 'permission:sales_order.edit']);
    $routes->get('sales_orders/delete-check/(:num)', 'SalesOrderController::deleteCheck/$1', ['filter' => 'permission:sales_order.delete']);
    $routes->get('sales_orders/delete/(:num)', 'SalesOrderController::delete/$1', ['filter' => 'permission:sales_order.delete']);
    $routes->post('sales_orders/delete/(:num)', 'SalesOrderController::delete/$1', ['filter' => 'permission:sales_order.delete']);
    $routes->get('sales_orders/print/(:num)', 'SalesOrderController::print/$1', ['filter' => 'permission:sales_order.view']);
    $routes->get('sales_orders/convert/(:num)', 'SalesOrderController::convertToInvoice/$1', ['filter' => 'permission:invoice.create']);

    // Customer Orders
    $routes->get('customer_orders', 'CustomerOrderController::index', ['filter' => 'permission:sales_order.view']);
    $routes->get('customer_orders/view/(:num)', 'CustomerOrderController::view/$1', ['filter' => 'permission:sales_order.view']);
    $routes->get('customer_orders/create', 'CustomerOrderController::create', ['filter' => 'permission:sales_order.create']);
    $routes->post('customer_orders/store', 'CustomerOrderController::store', ['filter' => 'permission:sales_order.create']);
    $routes->get('customer_orders/edit/(:num)', 'CustomerOrderController::edit/$1', ['filter' => 'permission:sales_order.edit']);
    $routes->post('customer_orders/update/(:num)', 'CustomerOrderController::update/$1', ['filter' => 'permission:sales_order.edit']);
    $routes->get('customer_orders/toggle-status/(:num)', 'CustomerOrderController::toggleStatus/$1', ['filter' => 'permission:sales_order.edit']);
    $routes->get('customer_orders/delete/(:num)', 'CustomerOrderController::delete/$1', ['filter' => 'permission:sales_order.delete']);
    $routes->get('customer_orders/by-customer/(:num)', 'CustomerOrderController::byCustomer/$1', ['filter' => 'permission:invoice.view']);

    // Invoices
    $routes->get('invoices', 'InvoiceController::index', ['filter' => 'permission:invoice.view']);
    $routes->get('invoices/create', 'InvoiceController::create', ['filter' => 'permission:invoice.create']);
    $routes->get('invoices/clone/(:num)', 'InvoiceController::clone/$1', ['filter' => 'permission:invoice.create']);
    $routes->post('invoices/store', 'InvoiceController::store', ['filter' => 'permission:invoice.create']);
    $routes->get('invoices/view/(:num)', 'InvoiceController::view/$1', ['filter' => 'permission:invoice.view']);
    $routes->get('invoices/edit/(:num)', 'InvoiceController::edit/$1', ['filter' => 'permission:invoice.edit']);
    $routes->post('invoices/update/(:num)', 'InvoiceController::update/$1', ['filter' => 'permission:invoice.edit']);
    $routes->post('invoices/delete/(:num)', 'InvoiceController::delete/$1', ['filter' => 'permission:invoice.delete']);
    $routes->get('invoices/delete-check/(:num)', 'InvoiceController::deleteCheck/$1', ['filter' => 'permission:invoice.delete']);
    $routes->get('invoices/payment/(:num)', 'InvoiceController::recordPayment/$1', ['filter' => 'permission:invoice.edit']);
    $routes->post('invoices/payment/(:num)', 'InvoiceController::storePayment/$1', ['filter' => 'permission:invoice.edit']);
    $routes->get('invoices/print/(:num)', 'InvoiceController::print/$1', ['filter' => 'permission:invoice.view']);
    $routes->get('invoices/mark-sent/(:num)', 'InvoiceController::markAsSent/$1', ['filter' => 'permission:invoice.edit']);
    $routes->get('invoices/tracking', 'InvoiceController::tracking', ['filter' => 'permission:invoice.view']);
    $routes->post('invoices/update-waybill/(:num)', 'InvoiceController::updateWaybill/$1', ['filter' => 'permission:invoice.edit']);
    $routes->post('invoices/update-gst-address/(:num)', 'InvoiceController::updateGstAddress/$1', ['filter' => 'permission:invoice.edit']);
    $routes->post('invoices/quick-update-customer-gst-address/(:num)', 'InvoiceController::quickUpdateCustomerGstAddress/$1', ['filter' => 'permission:invoice.create']);
    $routes->post('invoices/pull-ewaybill/(:num)', 'InvoiceController::pullEwaybill/$1', ['filter' => 'permission:invoice.edit']);
    $routes->post('invoices/update-delivery-status/(:num)', 'InvoiceController::updateDeliveryStatus/$1', ['filter' => 'permission:invoice.edit']);
    $routes->post('invoices/sync-carrier-status/(:num)', 'InvoiceController::syncCarrierStatus/$1', ['filter' => 'permission:invoice.edit']);
    $routes->post('invoices/sync-all-carriers', 'InvoiceController::syncAllCarriers', ['filter' => 'permission:invoice.edit']);
    $routes->get('invoices/doc-tracking', 'InvoiceController::docTracking', ['filter' => 'permission:invoice.view']);
    $routes->get('invoices/print-dispatch/(:num)', 'InvoiceController::printDispatch/$1', ['filter' => 'permission:invoice.view']);
    $routes->post('invoices/update-doc-details/(:num)', 'InvoiceController::updateDocDetails/$1', ['filter' => 'permission:invoice.edit']);
    $routes->post('invoices/update-doc-status/(:num)', 'InvoiceController::updateDocStatus/$1', ['filter' => 'permission:invoice.edit']);
    $routes->post('invoices/send-whatsapp-invoice/(:num)', 'InvoiceController::sendWhatsAppInvoice/$1', ['filter' => 'permission:invoice.edit']);
    $routes->post('invoices/send-whatsapp-dispatch/(:num)', 'InvoiceController::sendWhatsAppDispatch/$1', ['filter' => 'permission:invoice.edit']);
    $routes->get('invoices/history/(:num)', 'InvoiceController::getHistory/$1', ['filter' => 'permission:invoice.view']);

    // Customer Receipts (Invoice Payments)
    $routes->get('invoice_payments', 'InvoicePaymentController::index', ['filter' => 'permission:invoice.view']);
    $routes->get('invoice_payments/view/(:num)', 'InvoicePaymentController::view/$1', ['filter' => 'permission:invoice.view']);
    $routes->get('invoice_payments/edit/(:num)', 'InvoicePaymentController::edit/$1', ['filter' => 'permission:invoice.edit']);
    $routes->post('invoice_payments/update/(:num)', 'InvoicePaymentController::update/$1', ['filter' => 'permission:invoice.edit']);
    $routes->post('invoice_payments/delete/(:num)', 'InvoicePaymentController::delete/$1', ['filter' => 'permission:invoice.edit']);
    $routes->get('invoice_payments/delete-check/(:num)', 'InvoicePaymentController::deleteCheck/$1', ['filter' => 'permission:invoice.edit']);

    // Vendor Payments
    $routes->get('payments', 'PaymentController::index', ['filter' => 'permission:bill.view']);
    $routes->get('payments/create', 'PaymentController::create', ['filter' => 'permission:bill.edit']);
    $routes->get('payments/create/(:num)', 'PaymentController::create/$1', ['filter' => 'permission:bill.edit']);
    $routes->post('payments/store', 'PaymentController::store', ['filter' => 'permission:bill.edit']);
    $routes->get('payments/vendor-bills/(:num)', 'PaymentController::vendorBills/$1', ['filter' => 'permission:bill.view']);
    $routes->get('payments/view/(:num)', 'PaymentController::view/$1', ['filter' => 'permission:bill.view']);
    $routes->get('payments/edit/(:num)', 'PaymentController::edit/$1', ['filter' => 'permission:bill.edit']);
    $routes->post('payments/update/(:num)', 'PaymentController::update/$1', ['filter' => 'permission:bill.edit']);
    $routes->post('payments/delete/(:num)', 'PaymentController::delete/$1', ['filter' => 'permission:bill.edit']);
    $routes->get('payments/delete-check/(:num)', 'PaymentController::deleteCheck/$1', ['filter' => 'permission:bill.edit']);

    // Agent Payments
    $routes->get('agent-payments', 'AgentPaymentController::index', ['filter' => 'permission:agent_payments.view']);
    $routes->get('agent-payments/datatable', 'AgentPaymentController::datatable', ['filter' => 'permission:agent_payments.view']);
    $routes->get('agent-payments/create', 'AgentPaymentController::create', ['filter' => 'permission:agent_payments.create']);
    $routes->get('agent-payments/create/(:num)', 'AgentPaymentController::create/$1', ['filter' => 'permission:agent_payments.create']);
    $routes->post('agent-payments/store', 'AgentPaymentController::store', ['filter' => 'permission:agent_payments.create']);
    $routes->get('agent-payments/view/(:num)', 'AgentPaymentController::view/$1', ['filter' => 'permission:agent_payments.view']);
    $routes->get('agent-payments/delete/(:num)', 'AgentPaymentController::delete/$1', ['filter' => 'permission:agent_payments.delete']);
    $routes->get('agent-payments/pending-commissions/(:num)', 'AgentPaymentController::getPendingCommissions/$1', ['filter' => 'permission:agent_payments.view']);
    $routes->get('agent-payments/reports', 'AgentPaymentController::reports', ['filter' => 'permission:agent_payments.reports']);
    $routes->get('agent-payments/preview-report', 'AgentPaymentController::previewReport', ['filter' => 'permission:agent_payments.view']);

    // Master Data AJAX
    $routes->get('master-data/states/(:num)', 'MasterDataController::getStatesByCountry/$1');
    $routes->get('master-data/product-by-barcode', 'MasterDataController::getProductByBarcode');

    // API Routes for n8n Integration
    $routes->group('api', ['filter' => 'apiauth'], function ($routes) {
        // Customer APIs
        $routes->get('customers', 'ApiController::getCustomers');
        $routes->get('customers/(:num)', 'ApiController::getCustomer/$1');
        $routes->put('customers/(:num)', 'ApiController::updateCustomer/$1');
        $routes->post('customers/(:num)/address/sync', 'ApiController::syncCustomerAddress/$1');

        // Vendor APIs
        $routes->get('vendors', 'ApiController::getVendors');
        $routes->get('vendors/(:num)', 'ApiController::getVendor/$1');
        $routes->put('vendors/(:num)', 'ApiController::updateVendor/$1');
        $routes->post('vendors/(:num)/address/sync', 'ApiController::syncVendorAddress/$1');
    });

    // Expense Management
    $routes->get('expenses', 'ExpenseController::index', ['filter' => 'permission:expense.view']);
    $routes->get('expenses/create', 'ExpenseController::create', ['filter' => 'permission:expense.create']);
    $routes->post('expenses/store', 'ExpenseController::store', ['filter' => 'permission:expense.create']);
    $routes->get('expenses/view/(:num)', 'ExpenseController::view/$1', ['filter' => 'permission:expense.view']);
    $routes->get('expenses/edit/(:num)', 'ExpenseController::edit/$1', ['filter' => 'permission:expense.edit']);
    $routes->post('expenses/update/(:num)', 'ExpenseController::update/$1', ['filter' => 'permission:expense.edit']);
    $routes->post('expenses/upload-receipt/(:num)', 'ExpenseController::uploadReceipt/$1', ['filter' => 'permission:expense.edit']);
    $routes->post('expenses/delete-receipt/(:num)', 'ExpenseController::deleteReceipt/$1', ['filter' => 'permission:expense.edit']);
    $routes->get('expenses/delete/(:num)', 'ExpenseController::delete/$1', ['filter' => 'permission:expense.delete']);

    // Expense Category Management
    $routes->get('expense_categories', 'ExpenseCategoryController::index', ['filter' => 'permission:expense.view']);
    $routes->get('expense_categories/view/(:num)', 'ExpenseCategoryController::view/$1', ['filter' => 'permission:expense.view']);
    $routes->get('expense_categories/create', 'ExpenseCategoryController::create', ['filter' => 'permission:expense.create']);
    $routes->post('expense_categories/store', 'ExpenseCategoryController::store', ['filter' => 'permission:expense.create']);
    $routes->get('expense_categories/edit/(:num)', 'ExpenseCategoryController::edit/$1', ['filter' => 'permission:expense.edit']);
    $routes->post('expense_categories/update/(:num)', 'ExpenseCategoryController::update/$1', ['filter' => 'permission:expense.edit']);
    $routes->get('expense_categories/delete/(:num)', 'ExpenseCategoryController::delete/$1', ['filter' => 'permission:expense.delete']);

    // Sales (Customers) Management
    $routes->get('customers', 'CustomerController::index', ['filter' => 'permission:customer.view']);
    $routes->get('customers/datatable', 'CustomerController::datatable', ['filter' => 'permission:customer.view']);
    $routes->get('customers/create', 'CustomerController::create', ['filter' => 'permission:customer.create']);
    $routes->post('customers/store', 'CustomerController::store', ['filter' => 'permission:customer.create']);
    $routes->get('customers/view/(:num)', 'CustomerController::view/$1', ['filter' => 'permission:customer.view']);
    $routes->get('customers/edit/(:num)', 'CustomerController::edit/$1', ['filter' => 'permission:customer.edit']);
    $routes->post('customers/update/(:num)', 'CustomerController::update/$1', ['filter' => 'permission:customer.edit']);
    $routes->get('customers/delete/(:num)', 'CustomerController::delete/$1', ['filter' => 'permission:customer.delete']);
    $routes->get('customers/statement/(:num)', 'CustomerController::statement/$1', ['filter' => 'permission:customer.view']);
    $routes->get('customers/details/(:num)', 'CustomerController::getDetails/$1', ['filter' => 'permission:customer.view']);

    // Sales Returns
    $routes->get('sales_returns', 'SalesReturnController::index', ['filter' => 'permission:invoice.view']);
    $routes->get('sales_returns/create', 'SalesReturnController::create', ['filter' => 'permission:invoice.edit']);
    $routes->get('sales_returns/customer-invoices/(:num)', 'SalesReturnController::getCustomerInvoices/$1', ['filter' => 'permission:invoice.view']);
    $routes->get('sales_returns/invoice-items/(:num)', 'SalesReturnController::getInvoiceItems/$1', ['filter' => 'permission:invoice.view']);
    $routes->post('sales_returns/store', 'SalesReturnController::store', ['filter' => 'permission:invoice.edit']);
    $routes->get('sales_returns/view/(:num)', 'SalesReturnController::view/$1', ['filter' => 'permission:invoice.view']);
    $routes->get('sales_returns/print/(:num)', 'SalesReturnController::print/$1', ['filter' => 'permission:invoice.view']);
    $routes->post('sales_returns/upload-copy/(:num)', 'SalesReturnController::uploadCopy/$1', ['filter' => 'permission:invoice.edit']);
    $routes->post('sales_returns/delete-copy/(:num)', 'SalesReturnController::deleteCopy/$1', ['filter' => 'permission:invoice.edit']);
    $routes->get('sales_returns/delete-check/(:num)', 'SalesReturnController::deleteCheck/$1', ['filter' => 'permission:invoice.delete']);
    $routes->post('sales_returns/delete/(:num)', 'SalesReturnController::delete/$1', ['filter' => 'permission:invoice.delete']);

    // e-Way Bills (Zoho Books API Integration)
    $routes->get('eway_bills', 'EwayBillController::index', ['filter' => 'permission:eway_bill.view']);
    $routes->get('eway_bills/view/(:num)', 'EwayBillController::view/$1', ['filter' => 'permission:eway_bill.view']);
    $routes->get('eway_bills/print/(:num)', 'EwayBillController::print/$1', ['filter' => 'permission:eway_bill.view']);
    $routes->get('eway_bills/sync/(:num)', 'EwayBillController::sync/$1', ['filter' => 'permission:eway_bill.view']);
    $routes->get('eway_bills/pull-zoho/(:num)', 'EwayBillController::pullFromZoho/$1', ['filter' => 'permission:eway_bill.view']);

    // Purchase (Vendors) Management
    $routes->get('vendors', 'VendorController::index', ['filter' => 'permission:vendor.view']);
    $routes->get('vendors/returns', 'VendorController::pendingReturns', ['filter' => 'permission:vendor.view']);
    $routes->get('vendors/create', 'VendorController::create', ['filter' => 'permission:vendor.create']);
    $routes->post('vendors/store', 'VendorController::store', ['filter' => 'permission:vendor.create']);
    $routes->get('vendors/details/(:num)', 'VendorController::getDetails/$1', ['filter' => 'permission:vendor.view']);
    $routes->get('vendors/view/(:num)', 'VendorController::view/$1', ['filter' => 'permission:vendor.view']);
    $routes->get('vendors/edit/(:num)', 'VendorController::edit/$1', ['filter' => 'permission:vendor.edit']);
    $routes->post('vendors/update/(:num)', 'VendorController::update/$1', ['filter' => 'permission:vendor.edit']);
    $routes->get('vendors/delete/(:num)', 'VendorController::delete/$1', ['filter' => 'permission:vendor.delete']);
    $routes->get('vendors/statement/(:num)', 'VendorController::statement/$1', ['filter' => 'permission:vendor.view']);
    $routes->post('vendors/processReturn/(:num)', 'VendorController::processReturn/$1', ['filter' => 'permission:vendor.edit']);

    // Return Shipments
    $routes->get('vendors/returns/shipments', 'VendorController::listShipments', ['filter' => 'permission:vendor.view']);
    $routes->post('vendors/returns/shipments/update/(:num)', 'VendorController::updateShipment/$1', ['filter' => 'permission:vendor.edit']);
    $routes->post('vendors/returns/shipments/update-status/(:num)', 'VendorController::updateShipmentStatus/$1', ['filter' => 'permission:vendor.edit']);

    // Inventory (Categories)
    $routes->get('product_categories', 'ProductCategoryController::index', ['filter' => 'permission:product_category.view']);
    $routes->post('product_categories/store', 'ProductCategoryController::store', ['filter' => 'permission:product_category.create']);
    $routes->get('product_categories/edit/(:num)', 'ProductCategoryController::edit/$1', ['filter' => 'permission:product_category.edit']);
    $routes->post('product_categories/update/(:num)', 'ProductCategoryController::update/$1', ['filter' => 'permission:product_category.edit']);
    $routes->get('product_categories/delete/(:num)', 'ProductCategoryController::delete/$1', ['filter' => 'permission:product_category.delete']);

    // Inventory (Products)
    $routes->get('products', 'ProductController::index', ['filter' => 'permission:product.view']);
    $routes->get('products/approvals', 'ProductController::approvals', ['filter' => 'permission:product.edit']);
    $routes->get('products/create', 'ProductController::create', ['filter' => 'permission:product.create']);
    $routes->post('products/store', 'ProductController::store', ['filter' => 'permission:product.create']);
    $routes->get('products/view/(:num)', 'ProductController::view/$1', ['filter' => 'permission:product.view']);
    $routes->get('products/edit/(:num)', 'ProductController::edit/$1', ['filter' => 'permission:product.edit']);
    $routes->post('products/update/(:num)', 'ProductController::update/$1', ['filter' => 'permission:product.edit']);
    $routes->get('products/delete/(:num)', 'ProductController::delete/$1', ['filter' => 'permission:product.delete']);
    $routes->post('products/addItem/(:num)', 'ProductController::addItem/$1', ['filter' => 'permission:product.create']);
    $routes->post('products/approveItem/(:num)', 'ProductController::approveItem/$1', ['filter' => 'permission:product.edit']);
    $routes->post('products/rejectItem/(:num)', 'ProductController::rejectItem/$1', ['filter' => 'permission:product.edit']);
    $routes->post('products/markDamaged/(:num)', 'ProductController::markDamaged/$1', ['filter' => 'permission:product.edit']);
    $routes->get('products/barcode/(:segment)', 'ProductController::getByBarcode/$1', ['filter' => 'permission:product.view']);
    $routes->get('products/live-list', 'ProductController::liveList', ['filter' => 'permission:product.view']);
    $routes->get('products/quick-meta', 'ProductController::quickMeta', ['filter' => 'permission:product.view']);
    $routes->post('products/quick-store', 'ProductController::quickStore', ['filter' => 'permission:product.create']);

    // Production (Weavers)
    $routes->get('production/weavers', 'WeaverController::index', ['filter' => 'permission:weaver.view']);
    $routes->get('production/weavers/view/(:num)', 'WeaverController::view/$1', ['filter' => 'permission:weaver.view']);
    $routes->get('production/weavers/create', 'WeaverController::create', ['filter' => 'permission:weaver.create']);
    $routes->post('production/weavers/store', 'WeaverController::store', ['filter' => 'permission:weaver.create']);
    $routes->get('production/weavers/edit/(:num)', 'WeaverController::edit/$1', ['filter' => 'permission:weaver.edit']);
    $routes->post('production/weavers/update/(:num)', 'WeaverController::update/$1', ['filter' => 'permission:weaver.edit']);
    $routes->get('production/weavers/delete/(:num)', 'WeaverController::delete/$1', ['filter' => 'permission:weaver.delete']);

    // Production (Job Work Vendors)
    $routes->get('production/vendors', 'ProductionVendorController::index', ['filter' => 'permission:production_vendor.view']);
    $routes->get('production/vendors/view/(:num)', 'ProductionVendorController::view/$1', ['filter' => 'permission:production_vendor.view']);
    $routes->get('production/vendors/create', 'ProductionVendorController::create', ['filter' => 'permission:production_vendor.create']);
    $routes->post('production/vendors/store', 'ProductionVendorController::store', ['filter' => 'permission:production_vendor.create']);
    $routes->get('production/vendors/edit/(:num)', 'ProductionVendorController::edit/$1', ['filter' => 'permission:production_vendor.edit']);
    $routes->post('production/vendors/update/(:num)', 'ProductionVendorController::update/$1', ['filter' => 'permission:production_vendor.edit']);
    $routes->get('production/vendors/delete/(:num)', 'ProductionVendorController::delete/$1', ['filter' => 'permission:production_vendor.delete']);

    // Production (Agreements)
    $routes->get('production/agreements', 'ProductionAgreementController::index', ['filter' => 'permission:production_agreement.view']);
    $routes->get('production/agreements/view/(:num)', 'ProductionAgreementController::view/$1', ['filter' => 'permission:production_agreement.view']);
    $routes->get('production/agreements/create', 'ProductionAgreementController::create', ['filter' => 'permission:production_agreement.create']);
    $routes->post('production/agreements/store', 'ProductionAgreementController::store', ['filter' => 'permission:production_agreement.create']);
    $routes->get('production/agreements/edit/(:num)', 'ProductionAgreementController::edit/$1', ['filter' => 'permission:production_agreement.edit']);
    $routes->post('production/agreements/update/(:num)', 'ProductionAgreementController::update/$1', ['filter' => 'permission:production_agreement.edit']);
    $routes->get('production/agreements/delete/(:num)', 'ProductionAgreementController::delete/$1', ['filter' => 'permission:production_agreement.delete']);

    // Production (Yarn Master)
    $routes->get('production/yarns/master', 'ProductionYarnController::masterIndex', ['filter' => 'permission:yarn_master.view']);
    $routes->get('production/yarns/master/create', 'ProductionYarnController::masterCreate', ['filter' => 'permission:yarn_master.create']);
    $routes->post('production/yarns/master/store', 'ProductionYarnController::masterStore', ['filter' => 'permission:yarn_master.create']);
    $routes->get('production/yarns/master/edit/(:num)', 'ProductionYarnController::masterEdit/$1', ['filter' => 'permission:yarn_master.edit']);
    $routes->post('production/yarns/master/update/(:num)', 'ProductionYarnController::masterUpdate/$1', ['filter' => 'permission:yarn_master.edit']);
    $routes->get('production/yarns/master/delete/(:num)', 'ProductionYarnController::masterDelete/$1', ['filter' => 'permission:yarn_master.delete']);

    // Production (Colors CRUD)
    $routes->get('production/colors', 'ColorController::index', ['filter' => 'permission:color.view']);
    $routes->get('production/colors/create', 'ColorController::create', ['filter' => 'permission:color.create']);
    $routes->post('production/colors/store', 'ColorController::store', ['filter' => 'permission:color.create']);
    $routes->get('production/colors/edit/(:num)', 'ColorController::edit/$1', ['filter' => 'permission:color.edit']);
    $routes->post('production/colors/update/(:num)', 'ColorController::update/$1', ['filter' => 'permission:color.edit']);
    $routes->get('production/colors/delete/(:num)', 'ColorController::delete/$1', ['filter' => 'permission:color.delete']);

    // Production (Spinning Mills CRUD)
    $routes->get('production/spinning-mills', 'SpinningMillController::index', ['filter' => 'permission:spinning_mill.view']);
    $routes->get('production/spinning-mills/create', 'SpinningMillController::create', ['filter' => 'permission:spinning_mill.create']);
    $routes->post('production/spinning-mills/store', 'SpinningMillController::store', ['filter' => 'permission:spinning_mill.create']);
    $routes->get('production/spinning-mills/edit/(:num)', 'SpinningMillController::edit/$1', ['filter' => 'permission:spinning_mill.edit']);
    $routes->post('production/spinning-mills/update/(:num)', 'SpinningMillController::update/$1', ['filter' => 'permission:spinning_mill.edit']);
    $routes->get('production/spinning-mills/delete/(:num)', 'SpinningMillController::delete/$1', ['filter' => 'permission:spinning_mill.delete']);

    // Production (Yarns)
    $routes->get('production/yarns', 'ProductionYarnController::index', ['filter' => 'permission:yarn.view']);
    $routes->get('production/yarns/view/(:num)', 'ProductionYarnController::view/$1', ['filter' => 'permission:yarn.view']);

    // Production (Yarn Purchases)
    $routes->get('production/yarn-purchases', 'YarnPurchaseController::index', ['filter' => 'permission:yarn_purchase.view']);
    $routes->get('production/yarn-purchases/view/(:num)', 'YarnPurchaseController::view/$1', ['filter' => 'permission:yarn_purchase.view']);
    $routes->get('production/yarn-purchases/create', 'YarnPurchaseController::create', ['filter' => 'permission:yarn_purchase.create']);
    $routes->post('production/yarn-purchases/store', 'YarnPurchaseController::store', ['filter' => 'permission:yarn_purchase.create']);
    $routes->get('production/yarn-purchases/edit/(:num)', 'YarnPurchaseController::edit/$1', ['filter' => 'permission:yarn_purchase.edit']);
    $routes->post('production/yarn-purchases/update/(:num)', 'YarnPurchaseController::update/$1', ['filter' => 'permission:yarn_purchase.edit']);
    $routes->get('production/yarn-purchases/delete/(:num)', 'YarnPurchaseController::delete/$1', ['filter' => 'permission:yarn_purchase.delete']);
    $routes->get('production/yarn-purchases/supplier-bills/(:num)', 'YarnPurchaseController::supplierBills/$1', ['filter' => 'permission:yarn_purchase.view']);

    // Production (Yarn Inventory)
    $routes->get('production/yarn-inventory', 'YarnInventoryController::index', ['filter' => 'permission:yarn_inventory.view']);
    $routes->get('production/yarn-inventory/history', 'YarnInventoryController::history', ['filter' => 'permission:yarn_inventory.view']);
    $routes->get('production/yarn-job-work-all-dcs', 'YarnBeamController::allDcs', ['filter' => 'permission:yarn_inventory.view']);



    // Production (Yarn Dyeing)
    $routes->get('production/yarn-dyeing', 'YarnDyeingController::index', ['filter' => 'permission:yarn_dyeing.view']);
    $routes->get('production/yarn-dyeing/create', 'YarnDyeingController::create', ['filter' => 'permission:yarn_dyeing.create']);
    $routes->post('production/yarn-dyeing/store', 'YarnDyeingController::store', ['filter' => 'permission:yarn_dyeing.create']);
    $routes->get('production/yarn-dyeing/view/(:num)', 'YarnDyeingController::view/$1', ['filter' => 'permission:yarn_dyeing.view']);
    $routes->get('production/yarn-dyeing/edit/(:num)', 'YarnDyeingController::edit/$1', ['filter' => 'permission:yarn_dyeing.edit']);
    $routes->post('production/yarn-dyeing/update/(:num)', 'YarnDyeingController::update/$1', ['filter' => 'permission:yarn_dyeing.edit']);
    $routes->get('production/yarn-dyeing/delete/(:num)', 'YarnDyeingController::delete/$1', ['filter' => 'permission:yarn_dyeing.delete']);
    $routes->get('production/yarn-dyeing/receipt-create/(:num)', 'YarnDyeingController::receiptCreate/$1', ['filter' => 'permission:yarn_dyeing.create']);
    $routes->post('production/yarn-dyeing/receipt-store/(:num)', 'YarnDyeingController::receiptStore/$1', ['filter' => 'permission:yarn_dyeing.create']);
    $routes->get('production/yarn-dyeing/receipt-view/(:num)', 'YarnDyeingController::receiptView/$1', ['filter' => 'permission:yarn_dyeing.view']);
    $routes->get('production/yarn-dyeing/receipt-edit/(:num)', 'YarnDyeingController::receiptEdit/$1', ['filter' => 'permission:yarn_dyeing.edit']);
    $routes->post('production/yarn-dyeing/receipt-update/(:num)', 'YarnDyeingController::receiptUpdate/$1', ['filter' => 'permission:yarn_dyeing.edit']);
    $routes->get('production/yarn-dyeing/receipt-delete/(:num)', 'YarnDyeingController::receiptDelete/$1', ['filter' => 'permission:yarn_dyeing.delete']);

    // Production (Yarn Warping & Sizing)
    $routes->get('production/yarn-warping-sizing', 'YarnWarpingSizingController::index', ['filter' => 'permission:yarn_warping_sizing.view']);
    $routes->get('production/yarn-warping-sizing/create', 'YarnWarpingSizingController::create', ['filter' => 'permission:yarn_warping_sizing.create']);
    $routes->post('production/yarn-warping-sizing/store', 'YarnWarpingSizingController::store', ['filter' => 'permission:yarn_warping_sizing.create']);
    $routes->get('production/yarn-warping-sizing/view/(:num)', 'YarnWarpingSizingController::view/$1', ['filter' => 'permission:yarn_warping_sizing.view']);
    $routes->get('production/yarn-warping-sizing/edit/(:num)', 'YarnWarpingSizingController::edit/$1', ['filter' => 'permission:yarn_warping_sizing.edit']);
    $routes->post('production/yarn-warping-sizing/update/(:num)', 'YarnWarpingSizingController::update/$1', ['filter' => 'permission:yarn_warping_sizing.edit']);
    $routes->get('production/yarn-warping-sizing/delete/(:num)', 'YarnWarpingSizingController::delete/$1', ['filter' => 'permission:yarn_warping_sizing.delete']);
    $routes->get('production/yarn-warping-sizing/receipt-create/(:num)', 'YarnWarpingSizingController::receiptCreate/$1', ['filter' => 'permission:yarn_warping_sizing.create']);
    $routes->post('production/yarn-warping-sizing/receipt-store/(:num)', 'YarnWarpingSizingController::receiptStore/$1', ['filter' => 'permission:yarn_warping_sizing.create']);
    $routes->get('production/yarn-warping-sizing/receipt-edit/(:num)', 'YarnWarpingSizingController::receiptEdit/$1', ['filter' => 'permission:yarn_warping_sizing.edit']);
    $routes->post('production/yarn-warping-sizing/receipt-update/(:num)', 'YarnWarpingSizingController::receiptUpdate/$1', ['filter' => 'permission:yarn_warping_sizing.edit']);
    $routes->get('production/yarn-warping-sizing/receipt-view/(:num)', 'YarnWarpingSizingController::receiptView/$1', ['filter' => 'permission:yarn_warping_sizing.view']);
    $routes->get('production/yarn-warping-sizing/receipt-delete/(:num)', 'YarnWarpingSizingController::receiptDelete/$1', ['filter' => 'permission:yarn_warping_sizing.delete']);

    // Production (Yarn Twisting)
    $routes->get('production/yarn-twisting', 'YarnTwistingController::index', ['filter' => 'permission:yarn_twisting.view']);
    $routes->get('production/yarn-twisting/create', 'YarnTwistingController::create', ['filter' => 'permission:yarn_twisting.create']);
    $routes->post('production/yarn-twisting/store', 'YarnTwistingController::store', ['filter' => 'permission:yarn_twisting.create']);
    $routes->get('production/yarn-twisting/view/(:num)', 'YarnTwistingController::view/$1', ['filter' => 'permission:yarn_twisting.view']);
    $routes->get('production/yarn-twisting/edit/(:num)', 'YarnTwistingController::edit/$1', ['filter' => 'permission:yarn_twisting.edit']);
    $routes->post('production/yarn-twisting/update/(:num)', 'YarnTwistingController::update/$1', ['filter' => 'permission:yarn_twisting.edit']);
    $routes->get('production/yarn-twisting/delete/(:num)', 'YarnTwistingController::delete/$1', ['filter' => 'permission:yarn_twisting.delete']);
    $routes->get('production/yarn-twisting/receipt-create/(:num)', 'YarnTwistingController::receiptCreate/$1', ['filter' => 'permission:yarn_twisting.create']);
    $routes->post('production/yarn-twisting/receipt-store/(:num)', 'YarnTwistingController::receiptStore/$1', ['filter' => 'permission:yarn_twisting.create']);
    $routes->get('production/yarn-twisting/receipt-delete/(:num)', 'YarnTwistingController::receiptDelete/$1', ['filter' => 'permission:yarn_twisting.delete']);

    // Production (Yarn Weaving)
    $routes->get('production/yarn-weaving', 'YarnWeavingController::index', ['filter' => 'permission:yarn_weaving.view']);
    $routes->get('production/yarn-weaving/create', 'YarnWeavingController::create', ['filter' => 'permission:yarn_weaving.create']);
    $routes->post('production/yarn-weaving/store', 'YarnWeavingController::store', ['filter' => 'permission:yarn_weaving.create']);
    $routes->get('production/yarn-weaving/view/(:num)', 'YarnWeavingController::view/$1', ['filter' => 'permission:yarn_weaving.view']);
    $routes->get('production/yarn-weaving/edit/(:num)', 'YarnWeavingController::edit/$1', ['filter' => 'permission:yarn_weaving.edit']);
    $routes->post('production/yarn-weaving/update/(:num)', 'YarnWeavingController::update/$1', ['filter' => 'permission:yarn_weaving.edit']);
    $routes->get('production/yarn-weaving/delete/(:num)', 'YarnWeavingController::delete/$1', ['filter' => 'permission:yarn_weaving.delete']);
    $routes->get('production/yarn-weaving/receipt-create/(:num)', 'YarnWeavingController::receiptCreate/$1', ['filter' => 'permission:yarn_weaving.create']);
    $routes->post('production/yarn-weaving/receipt-store/(:num)', 'YarnWeavingController::receiptStore/$1', ['filter' => 'permission:yarn_weaving.create']);
    $routes->get('production/yarn-weaving/receipt-delete/(:num)', 'YarnWeavingController::receiptDelete/$1', ['filter' => 'permission:yarn_weaving.delete']);

    // Production (Yarn Beams)
    $routes->get('production/yarn-beams', 'YarnBeamController::index', ['filter' => 'permission:yarn_beam.view']);
    $routes->post('production/yarn-beams/store', 'YarnBeamController::store', ['filter' => 'permission:yarn_beam.create']);
    $routes->get('production/yarn-beams/ledger/(:num)', 'YarnBeamController::ledger/$1', ['filter' => 'permission:yarn_beam.view']);
    $routes->post('production/yarn-beams/update-condition/(:num)', 'YarnBeamController::updateCondition/$1', ['filter' => 'permission:yarn_beam.create']);
    $routes->get('production/load-warps', 'YarnBeamController::loadedWarps', ['filter' => 'permission:yarn_beam.view']);

    // Production (Yarn Reports)
    $routes->get('production/yarn-reports', 'YarnReportController::index', ['filter' => 'permission:yarn_report.view']);
    $routes->get('production/yarns/create', 'ProductionYarnController::create', ['filter' => 'permission:yarn.create']);
    $routes->post('production/yarns/store', 'ProductionYarnController::store', ['filter' => 'permission:yarn.create']);
    $routes->get('production/yarns/edit/(:num)', 'ProductionYarnController::edit/$1', ['filter' => 'permission:yarn.edit']);
    $routes->post('production/yarns/update/(:num)', 'ProductionYarnController::update/$1', ['filter' => 'permission:yarn.edit']);
    $routes->get('production/yarns/delete/(:num)', 'ProductionYarnController::delete/$1', ['filter' => 'permission:yarn.delete']);

    // Bills
    $routes->get('bills', 'BillController::index', ['filter' => 'permission:bill.view']);
    $routes->get('bills/check-duplicate', 'BillController::checkDuplicate', ['filter' => 'permission:bill.view']);
    $routes->get('bills/vendor-pos/(:num)', 'BillController::getVendorPurchaseOrders/$1', ['filter' => 'permission:bill.view']);
    $routes->get('bills/create', 'BillController::create', ['filter' => 'permission:bill.create']);
    $routes->get('bills/clone/(:num)', 'BillController::clone/$1', ['filter' => 'permission:bill.create']);
    $routes->post('bills/store', 'BillController::store', ['filter' => 'permission:bill.create']);
    $routes->get('bills/view/(:num)', 'BillController::view/$1', ['filter' => 'permission:bill.view']);
    $routes->get('bills/edit/(:num)', 'BillController::edit/$1', ['filter' => 'permission:bill.edit']);
    $routes->post('bills/update/(:num)', 'BillController::update/$1', ['filter' => 'permission:bill.edit']);
    $routes->post('bills/update-transport/(:num)', 'BillController::updateTransport/$1', ['filter' => 'permission:bill.edit']);
    $routes->get('bills/mark-open/(:num)', 'BillController::markAsOpen/$1', ['filter' => 'permission:bill.edit']);
    $routes->post('bills/void/(:num)', 'BillController::delete/$1', ['filter' => 'permission:bill.delete']);
    $routes->post('bills/delete/(:num)', 'BillController::destroy/$1', ['filter' => 'permission:bill.delete']);
    $routes->get('bills/delete-check/(:num)', 'BillController::deleteCheck/$1', ['filter' => 'permission:bill.delete']);
    $routes->get('bills/payment/(:num)', 'BillController::recordPayment/$1', ['filter' => 'permission:bill.edit']);
    $routes->post('bills/payment/(:num)', 'BillController::storePayment/$1', ['filter' => 'permission:bill.edit']);
    $routes->get('bills/preview-payment-advice/(:num)', 'BillController::previewPaymentAdvice/$1', ['filter' => 'permission:bill.view']);
    $routes->get('bills/advice-preview-data/(:num)', 'BillController::advicePreviewData/$1', ['filter' => 'permission:bill.view']);
    $routes->post('bills/send-payment-advice/(:num)', 'BillController::sendPaymentAdvice/$1', ['filter' => 'permission:bill.edit']);
    $routes->get('bills/print/(:num)', 'BillController::print/$1', ['filter' => 'permission:bill.view']);
    $routes->post('bills/upload-copy/(:num)', 'BillController::uploadCopy/$1', ['filter' => 'permission:bill.edit']);
    $routes->post('bills/delete-copy/(:num)', 'BillController::deleteCopy/$1', ['filter' => 'permission:bill.edit']);
    $routes->post('bills/upload-transport-lr/(:num)', 'BillController::uploadTransportLr/$1', ['filter' => 'permission:bill.edit']);
    $routes->post('bills/delete-transport-lr/(:num)', 'BillController::deleteTransportLr/$1', ['filter' => 'permission:bill.edit']);

    // Quotations
    $routes->get('quotations', 'QuotationController::index', ['filter' => 'permission:quotation.view']);
    $routes->get('quotations/create', 'QuotationController::create', ['filter' => 'permission:quotation.create']);
    $routes->post('quotations/store', 'QuotationController::store', ['filter' => 'permission:quotation.create']);
    $routes->get('quotations/view/(:num)', 'QuotationController::view/$1', ['filter' => 'permission:quotation.view']);
    $routes->get('quotations/edit/(:num)', 'QuotationController::edit/$1', ['filter' => 'permission:quotation.edit']);
    $routes->post('quotations/update/(:num)', 'QuotationController::update/$1', ['filter' => 'permission:quotation.edit']);
    $routes->post('quotations/update-status/(:num)', 'QuotationController::updateStatus/$1', ['filter' => 'permission:quotation.edit']);
    $routes->post('quotations/update-transport/(:num)', 'QuotationController::updateTransport/$1', ['filter' => 'permission:quotation.edit']);
    $routes->post('quotations/update-delivery-status/(:num)', 'QuotationController::updateDeliveryStatus/$1', ['filter' => 'permission:quotation.edit']);
    $routes->post('quotations/expire-old-drafts', 'QuotationController::expireOldDrafts', ['filter' => 'permission:quotation.edit']);
    $routes->post('quotations/sync-statuses-zoho', 'QuotationController::syncStatusesToZoho', ['filter' => 'permission:quotation.edit']);
    $routes->get('quotations/delete-check/(:num)', 'QuotationController::deleteCheck/$1', ['filter' => 'permission:quotation.delete']);
    $routes->get('quotations/delete/(:num)', 'QuotationController::delete/$1', ['filter' => 'permission:quotation.delete']);
    $routes->post('quotations/delete/(:num)', 'QuotationController::delete/$1', ['filter' => 'permission:quotation.delete']);
    $routes->get('quotations/print/(:num)', 'QuotationController::print/$1', ['filter' => 'permission:quotation.view']);
    $routes->get('quotations/convert-so/(:num)', 'QuotationController::convertToSalesOrder/$1', ['filter' => 'permission:sales_order.create']);
    $routes->get('quotations/convert-invoice/(:num)', 'QuotationController::convertToInvoice/$1', ['filter' => 'permission:invoice.create']);

    // Sales Orders
    $routes->get('sales_orders', 'SalesOrderController::index', ['filter' => 'permission:sales_order.view']);
    $routes->get('sales_orders/create', 'SalesOrderController::create', ['filter' => 'permission:sales_order.create']);
    $routes->post('sales_orders/store', 'SalesOrderController::store', ['filter' => 'permission:sales_order.create']);
    $routes->get('sales_orders/view/(:num)', 'SalesOrderController::view/$1', ['filter' => 'permission:sales_order.view']);
    $routes->get('sales_orders/edit/(:num)', 'SalesOrderController::edit/$1', ['filter' => 'permission:sales_order.edit']);
    $routes->post('sales_orders/update/(:num)', 'SalesOrderController::update/$1', ['filter' => 'permission:sales_order.edit']);
    $routes->get('sales_orders/delete-check/(:num)', 'SalesOrderController::deleteCheck/$1', ['filter' => 'permission:sales_order.delete']);
    $routes->get('sales_orders/delete/(:num)', 'SalesOrderController::delete/$1', ['filter' => 'permission:sales_order.delete']);
    $routes->post('sales_orders/delete/(:num)', 'SalesOrderController::delete/$1', ['filter' => 'permission:sales_order.delete']);
    $routes->get('sales_orders/print/(:num)', 'SalesOrderController::print/$1', ['filter' => 'permission:sales_order.view']);
    $routes->get('sales_orders/convert/(:num)', 'SalesOrderController::convertToInvoice/$1', ['filter' => 'permission:invoice.create']);

    // Customer Orders
    $routes->get('customer_orders', 'CustomerOrderController::index', ['filter' => 'permission:sales_order.view']);
    $routes->get('customer_orders/view/(:num)', 'CustomerOrderController::view/$1', ['filter' => 'permission:sales_order.view']);
    $routes->get('customer_orders/create', 'CustomerOrderController::create', ['filter' => 'permission:sales_order.create']);
    $routes->post('customer_orders/store', 'CustomerOrderController::store', ['filter' => 'permission:sales_order.create']);
    $routes->get('customer_orders/edit/(:num)', 'CustomerOrderController::edit/$1', ['filter' => 'permission:sales_order.edit']);
    $routes->post('customer_orders/update/(:num)', 'CustomerOrderController::update/$1', ['filter' => 'permission:sales_order.edit']);
    $routes->get('customer_orders/toggle-status/(:num)', 'CustomerOrderController::toggleStatus/$1', ['filter' => 'permission:sales_order.edit']);
    $routes->get('customer_orders/delete/(:num)', 'CustomerOrderController::delete/$1', ['filter' => 'permission:sales_order.delete']);
    $routes->get('customer_orders/by-customer/(:num)', 'CustomerOrderController::byCustomer/$1', ['filter' => 'permission:invoice.view']);

    // Invoices
    $routes->get('invoices', 'InvoiceController::index', ['filter' => 'permission:invoice.view']);
    $routes->get('invoices/create', 'InvoiceController::create', ['filter' => 'permission:invoice.create']);
    $routes->get('invoices/clone/(:num)', 'InvoiceController::clone/$1', ['filter' => 'permission:invoice.create']);
    $routes->post('invoices/store', 'InvoiceController::store', ['filter' => 'permission:invoice.create']);
    $routes->get('invoices/view/(:num)', 'InvoiceController::view/$1', ['filter' => 'permission:invoice.view']);
    $routes->get('invoices/edit/(:num)', 'InvoiceController::edit/$1', ['filter' => 'permission:invoice.edit']);
    $routes->post('invoices/update/(:num)', 'InvoiceController::update/$1', ['filter' => 'permission:invoice.edit']);
    $routes->post('invoices/delete/(:num)', 'InvoiceController::delete/$1', ['filter' => 'permission:invoice.delete']);
    $routes->get('invoices/delete-check/(:num)', 'InvoiceController::deleteCheck/$1', ['filter' => 'permission:invoice.delete']);
    $routes->get('invoices/payment/(:num)', 'InvoiceController::recordPayment/$1', ['filter' => 'permission:invoice.edit']);
    $routes->post('invoices/payment/(:num)', 'InvoiceController::storePayment/$1', ['filter' => 'permission:invoice.edit']);
    $routes->get('invoices/print/(:num)', 'InvoiceController::print/$1', ['filter' => 'permission:invoice.view']);
    $routes->get('invoices/mark-sent/(:num)', 'InvoiceController::markAsSent/$1', ['filter' => 'permission:invoice.edit']);
    $routes->get('invoices/tracking', 'InvoiceController::tracking', ['filter' => 'permission:invoice.view']);
    $routes->post('invoices/update-waybill/(:num)', 'InvoiceController::updateWaybill/$1', ['filter' => 'permission:invoice.edit']);
    $routes->post('invoices/update-gst-address/(:num)', 'InvoiceController::updateGstAddress/$1', ['filter' => 'permission:invoice.edit']);
    $routes->post('invoices/quick-update-customer-gst-address/(:num)', 'InvoiceController::quickUpdateCustomerGstAddress/$1', ['filter' => 'permission:invoice.create']);
    $routes->post('invoices/pull-ewaybill/(:num)', 'InvoiceController::pullEwaybill/$1', ['filter' => 'permission:invoice.edit']);
    $routes->post('invoices/update-delivery-status/(:num)', 'InvoiceController::updateDeliveryStatus/$1', ['filter' => 'permission:invoice.edit']);
    $routes->post('invoices/sync-carrier-status/(:num)', 'InvoiceController::syncCarrierStatus/$1', ['filter' => 'permission:invoice.edit']);
    $routes->post('invoices/sync-all-carriers', 'InvoiceController::syncAllCarriers', ['filter' => 'permission:invoice.edit']);
    $routes->get('invoices/doc-tracking', 'InvoiceController::docTracking', ['filter' => 'permission:invoice.view']);
    $routes->get('invoices/print-dispatch/(:num)', 'InvoiceController::printDispatch/$1', ['filter' => 'permission:invoice.view']);
    $routes->post('invoices/update-doc-details/(:num)', 'InvoiceController::updateDocDetails/$1', ['filter' => 'permission:invoice.edit']);
    $routes->post('invoices/update-doc-status/(:num)', 'InvoiceController::updateDocStatus/$1', ['filter' => 'permission:invoice.edit']);
    $routes->post('invoices/send-whatsapp-invoice/(:num)', 'InvoiceController::sendWhatsAppInvoice/$1', ['filter' => 'permission:invoice.edit']);
    $routes->post('invoices/send-whatsapp-dispatch/(:num)', 'InvoiceController::sendWhatsAppDispatch/$1', ['filter' => 'permission:invoice.edit']);
    $routes->get('invoices/history/(:num)', 'InvoiceController::getHistory/$1', ['filter' => 'permission:invoice.view']);

    // Customer Receipts (Invoice Payments)
    $routes->get('invoice_payments', 'InvoicePaymentController::index', ['filter' => 'permission:invoice.view']);
    $routes->get('invoice_payments/view/(:num)', 'InvoicePaymentController::view/$1', ['filter' => 'permission:invoice.view']);
    $routes->get('invoice_payments/edit/(:num)', 'InvoicePaymentController::edit/$1', ['filter' => 'permission:invoice.edit']);
    $routes->post('invoice_payments/update/(:num)', 'InvoicePaymentController::update/$1', ['filter' => 'permission:invoice.edit']);
    $routes->post('invoice_payments/delete/(:num)', 'InvoicePaymentController::delete/$1', ['filter' => 'permission:invoice.edit']);
    $routes->get('invoice_payments/delete-check/(:num)', 'InvoicePaymentController::deleteCheck/$1', ['filter' => 'permission:invoice.edit']);

    // Vendor Payments
    $routes->get('payments', 'PaymentController::index', ['filter' => 'permission:bill.view']);
    $routes->get('payments/create', 'PaymentController::create', ['filter' => 'permission:bill.edit']);
    $routes->get('payments/create/(:num)', 'PaymentController::create/$1', ['filter' => 'permission:bill.edit']);
    $routes->post('payments/store', 'PaymentController::store', ['filter' => 'permission:bill.edit']);
    $routes->get('payments/vendor-bills/(:num)', 'PaymentController::vendorBills/$1', ['filter' => 'permission:bill.view']);
    $routes->get('payments/view/(:num)', 'PaymentController::view/$1', ['filter' => 'permission:bill.view']);
    $routes->get('payments/edit/(:num)', 'PaymentController::edit/$1', ['filter' => 'permission:bill.edit']);
    $routes->post('payments/update/(:num)', 'PaymentController::update/$1', ['filter' => 'permission:bill.edit']);
    $routes->post('payments/delete/(:num)', 'PaymentController::delete/$1', ['filter' => 'permission:bill.edit']);
    $routes->get('payments/delete-check/(:num)', 'PaymentController::deleteCheck/$1', ['filter' => 'permission:bill.edit']);

    // Tax Routes
    $routes->group('settings/taxes', function ($routes) {
        $routes->get('', 'TaxController::index', ['filter' => 'permission:tax.view']);
        $routes->get('new', 'TaxController::new', ['filter' => 'permission:tax.create']);
        $routes->post('create', 'TaxController::create', ['filter' => 'permission:tax.create']);
        $routes->get('edit/(:num)', 'TaxController::edit/$1', ['filter' => 'permission:tax.edit']);
        $routes->post('update/(:num)', 'TaxController::update/$1', ['filter' => 'permission:tax.edit']);
        $routes->get('delete/(:num)', 'TaxController::delete/$1', ['filter' => 'permission:tax.delete']);
    });
        // Production (Weavers)
    $routes->get('production/weavers', 'WeaverController::index', ['filter' => 'permission:weaver.view']);
    $routes->get('production/weavers/view/(:num)', 'WeaverController::view/$1', ['filter' => 'permission:weaver.view']);
    $routes->get('production/weavers/create', 'WeaverController::create', ['filter' => 'permission:weaver.create']);
    $routes->post('production/weavers/store', 'WeaverController::store', ['filter' => 'permission:weaver.create']);
    $routes->get('production/weavers/edit/(:num)', 'WeaverController::edit/$1', ['filter' => 'permission:weaver.edit']);
    $routes->post('production/weavers/update/(:num)', 'WeaverController::update/$1', ['filter' => 'permission:weaver.edit']);
    $routes->get('production/weavers/delete/(:num)', 'WeaverController::delete/$1', ['filter' => 'permission:weaver.delete']);

    // Production (Looms)
    $routes->post('production/looms/store', 'LoomController::store', ['filter' => 'permission:weaver.edit']);
    $routes->post('production/looms/update/(:num)', 'LoomController::update/$1', ['filter' => 'permission:weaver.edit']);
    $routes->post('production/looms/delete/(:num)', 'LoomController::delete/$1', ['filter' => 'permission:weaver.edit']);
    $routes->get('production/looms/view/(:num)', 'LoomController::view/$1', ['filter' => 'permission:weaver.view']);
    $routes->get('production/looms/by-weaver/(:num)', 'LoomController::getLoomsByWeaver/$1', ['filter' => 'permission:weaver.view']);

    // Loom Ledgers
    $routes->post('production/loom-ledgers/store', 'LoomLedgerController::store', ['filter' => 'permission:weaver.edit']);
    $routes->post('production/loom-ledgers/update/(:num)', 'LoomLedgerController::update/$1', ['filter' => 'permission:weaver.edit']);
    $routes->post('production/loom-ledgers/delete/(:num)', 'LoomLedgerController::delete/$1', ['filter' => 'permission:weaver.edit']);
    $routes->post('production/loom-ledgers/payment/(:num)', 'LoomLedgerController::addPayment/$1', ['filter' => 'permission:weaver.edit']);
    $routes->post('production/loom-ledgers/reverse/(:num)', 'LoomLedgerController::reverseTransaction/$1', ['filter' => 'permission:weaver.edit']);

    // Weaver Personal Ledgers
    $routes->post('production/weaver-ledgers/store', 'WeaverLedgerController::store', ['filter' => 'permission:weaver.edit']);
    $routes->post('production/weaver-ledgers/update/(:num)', 'WeaverLedgerController::update/$1', ['filter' => 'permission:weaver.edit']);
    $routes->post('production/weaver-ledgers/delete/(:num)', 'WeaverLedgerController::delete/$1', ['filter' => 'permission:weaver.edit']);
    $routes->post('production/weaver-ledgers/payment/(:num)', 'WeaverLedgerController::addPayment/$1', ['filter' => 'permission:weaver.edit']);
    $routes->post('production/weaver-ledgers/reverse/(:num)', 'WeaverLedgerController::reverseTransaction/$1', ['filter' => 'permission:weaver.edit']);

    // Warp & Weft Allocation
    $routes->get('production/warp-allocations', 'WarpAllocationController::index', ['filter' => 'permission:warp_allocation.view']);
    $routes->get('production/warp-allocations/create', 'WarpAllocationController::create', ['filter' => 'permission:warp_allocation.create']);
    $routes->post('production/warp-allocations/store', 'WarpAllocationController::store', ['filter' => 'permission:warp_allocation.create']);
    $routes->get('production/warp-allocations/view/(:num)', 'WarpAllocationController::view/$1', ['filter' => 'permission:warp_allocation.view']);
    $routes->get('production/warp-allocations/delete/(:num)', 'WarpAllocationController::delete/$1', ['filter' => 'permission:warp_allocation.delete']);

    // Production Receipts
    $routes->get('production/receipts', 'ProductionReceiptController::index', ['filter' => 'permission:production_receipt.view']);
    $routes->get('production/receipts/create/(:num)', 'ProductionReceiptController::create/$1', ['filter' => 'permission:production_receipt.create']);
    $routes->post('production/receipts/store/(:num)', 'ProductionReceiptController::store/$1', ['filter' => 'permission:production_receipt.create']);
    $routes->get('production/receipts/view/(:num)', 'ProductionReceiptController::view/$1', ['filter' => 'permission:production_receipt.view']);
    $routes->get('production/receipts/delete/(:num)', 'ProductionReceiptController::delete/$1', ['filter' => 'permission:production_receipt.delete']);

    // Production (Yarn Beams)
    $routes->get('production/yarn-beams', 'YarnBeamController::index', ['filter' => 'permission:yarn_beam.view']);
    $routes->get('production/yarn-beams/create', 'YarnBeamController::create', ['filter' => 'permission:yarn_beam.create']);
    $routes->post('production/yarn-beams/store', 'YarnBeamController::store', ['filter' => 'permission:yarn_beam.create']);
    $routes->get('production/yarn-beams/delete/(:num)', 'YarnBeamController::delete/$1', ['filter' => 'permission:yarn_beam.delete']);
    
    // Yarn Inventory (Just assuming basic ones for now based on previous)
    $routes->get('production/yarn-inventory', 'YarnInventoryController::index', ['filter' => 'permission:yarn_inventory.view']);

    $routes->group('bulk-upload', ['filter' => 'permission:customer.create'], function($routes){
        $routes->get('form', 'BulkUploadController::showForm');
        $routes->post('process', 'BulkUploadController::process');
    });

    // Zoho Books Integration (Settings -> Integrations -> Zoho Books)
    $routes->group('settings/integrations/zoho', ['filter' => 'permission:setting.view'], function ($routes) {
        $routes->get('', 'ZohoSettingsController::index');
        $routes->post('save', 'ZohoSettingsController::save', ['filter' => 'permission:setting.edit']);
        $routes->get('connect', 'ZohoSettingsController::connect', ['filter' => 'permission:setting.edit']);
        $routes->get('callback', 'ZohoSettingsController::callback', ['filter' => 'permission:setting.edit']);
        $routes->post('test', 'ZohoSettingsController::testConnection', ['filter' => 'permission:setting.edit']);
        $routes->post('refresh-token', 'ZohoSettingsController::refreshToken', ['filter' => 'permission:setting.edit']);
        $routes->post('disconnect', 'ZohoSettingsController::disconnect', ['filter' => 'permission:setting.edit']);
        $routes->post('select-organization', 'ZohoSettingsController::selectOrganization', ['filter' => 'permission:setting.edit']);

        // Synchronization Dashboard & Manual Actions
        $routes->get('sync', 'ZohoSyncController::dashboard');
        $routes->get('sync-progress', 'ZohoSyncController::syncProgress');
        $routes->post('sync-from-zoho', 'ZohoSyncController::syncFromZoho', ['filter' => 'permission:setting.edit']);
        $routes->post('sync-to-zoho', 'ZohoSyncController::syncToZoho', ['filter' => 'permission:setting.edit']);
        $routes->post('full-sync', 'ZohoSyncController::fullSync', ['filter' => 'permission:setting.edit']);
        $routes->post('sync-module', 'ZohoSyncController::syncModule', ['filter' => 'permission:setting.edit']);
        $routes->post('sync-records', 'ZohoSyncController::syncSelectedRecords', ['filter' => 'permission:setting.edit']);
        $routes->post('pull-by-number', 'ZohoSyncController::pullByNumber', ['filter' => 'permission:setting.edit']);
        $routes->get('sync-record/(:segment)/(:num)', 'ZohoSyncController::syncSingleRecord/$1/$2');
        $routes->post('sync-record/(:segment)/(:num)', 'ZohoSyncController::syncSingleRecord/$1/$2', ['filter' => 'permission:setting.edit']);
        $routes->post('retry-failed', 'ZohoSyncController::retryFailed', ['filter' => 'permission:setting.edit']);
        $routes->get('module-records/(:segment)', 'ZohoSyncController::fetchModuleRecords/$1');

        // Conflicts, Reconciliation & Logs
        $routes->get('unsynced', 'ZohoSyncController::unsynced');
        $routes->post('unsynced/delete', 'ZohoSyncController::deleteUnsyncedRecord', ['filter' => 'permission:setting.edit']);
        $routes->post('unsynced/bulk-delete', 'ZohoSyncController::bulkDeleteUnsyncedRecords', ['filter' => 'permission:setting.edit']);
        $routes->get('conflicts', 'ZohoSyncController::conflicts');
        $routes->post('conflicts/resolve/(:num)', 'ZohoSyncController::resolveConflict/$1', ['filter' => 'permission:setting.edit']);
        $routes->get('reconciliation', 'ZohoSyncController::reconciliation');
        $routes->get('logs', 'ZohoSyncController::logs');
        $routes->get('logs/payload/(:num)', 'ZohoSyncController::logPayload/$1');
        $routes->post('logs/prune', 'ZohoSyncController::pruneOldLogs', ['filter' => 'permission:setting.edit']);
    });

    // Amazon Seller Integration (Settings -> Integrations -> Amazon Seller)
    $routes->group('settings/integrations/amazon', ['filter' => 'permission:setting.view'], function ($routes) {
        $routes->get('', 'AmazonSettingsController::index');
        $routes->post('save', 'AmazonSettingsController::save', ['filter' => 'permission:setting.edit']);
        $routes->post('test', 'AmazonSettingsController::testConnection', ['filter' => 'permission:setting.edit']);
    });

    // WhatsApp Meta Cloud API Integration (Settings -> Integrations -> WhatsApp Meta API)
    $routes->group('settings/integrations/whatsapp', ['filter' => 'permission:setting.view'], function ($routes) {
        $routes->get('', 'WhatsAppSettingsController::index');
        $routes->post('save', 'WhatsAppSettingsController::save', ['filter' => 'permission:setting.edit']);
        $routes->post('test', 'WhatsAppSettingsController::testConnection', ['filter' => 'permission:setting.edit']);
        $routes->post('send-test', 'WhatsAppSettingsController::sendTestMessage', ['filter' => 'permission:setting.edit']);
        $routes->post('send-owner-summary', 'WhatsAppSettingsController::sendOwnerSummary', ['filter' => 'permission:setting.edit']);
        $routes->post('regenerate-cron-key', 'WhatsAppSettingsController::regenerateCronKey', ['filter' => 'permission:setting.edit']);
        $routes->get('templates', 'WhatsAppSettingsController::fetchTemplates', ['filter' => 'permission:setting.view']);
    });

    // WhatsApp Inbox (Sent & Received Messages Portal)
    $routes->group('whatsapp', function ($routes) {
        $routes->get('', 'WhatsAppInboxController::index');
        $routes->get('conversations', 'WhatsAppInboxController::conversations');
        $routes->get('messages/(:segment)', 'WhatsAppInboxController::messages/$1');
        $routes->post('send', 'WhatsAppInboxController::send');
    });

    // Amazon E-Commerce Orders
    $routes->group('amazon_orders', ['filter' => 'permission:amazon_ecommerce.view'], function ($routes) {
        $routes->get('', 'AmazonOrderController::index');
        $routes->get('view/(:num)', 'AmazonOrderController::view/$1');
        $routes->post('update-processing/(:num)', 'AmazonOrderController::updateProcessing/$1', ['filter' => 'permission:amazon_ecommerce.edit']);
        $routes->post('sync', 'AmazonOrderController::sync', ['filter' => 'permission:amazon_ecommerce.edit']);
        $routes->post('import-report', 'AmazonOrderController::importReport', ['filter' => 'permission:amazon_ecommerce.create']);
        $routes->post('store-manual', 'AmazonOrderController::storeManual', ['filter' => 'permission:amazon_ecommerce.create']);
        $routes->post('delete/(:num)', 'AmazonOrderController::delete/$1', ['filter' => 'permission:amazon_ecommerce.delete']);
    });

    // Amazon Products Catalog (Standalone)
    $routes->group('amazon_products', ['filter' => 'permission:amazon_ecommerce.view'], function ($routes) {
        $routes->get('', 'AmazonProductController::index');
        $routes->post('save', 'AmazonProductController::save', ['filter' => 'permission:amazon_ecommerce.edit']);
        $routes->post('sync-from-orders', 'AmazonProductController::syncFromOrders', ['filter' => 'permission:amazon_ecommerce.edit']);
        $routes->post('delete/(:num)', 'AmazonProductController::delete/$1', ['filter' => 'permission:amazon_ecommerce.delete']);
    });

    // Amazon Credit Notes & Returns (Standalone)
    $routes->group('amazon_credit_notes', ['filter' => 'permission:amazon_ecommerce.view'], function ($routes) {
        $routes->get('', 'AmazonCreditNoteController::index');
        $routes->get('create', 'AmazonCreditNoteController::create', ['filter' => 'permission:amazon_ecommerce.create']);
        $routes->post('store', 'AmazonCreditNoteController::store', ['filter' => 'permission:amazon_ecommerce.create']);
        $routes->get('view/(:num)', 'AmazonCreditNoteController::view/$1');
        $routes->post('update-status/(:num)', 'AmazonCreditNoteController::updateStatus/$1', ['filter' => 'permission:amazon_ecommerce.edit']);
        $routes->post('delete/(:num)', 'AmazonCreditNoteController::delete/$1', ['filter' => 'permission:amazon_ecommerce.delete']);
    });

    // Amazon Reports & Analytics (Standalone)
    $routes->group('amazon_reports', ['filter' => 'permission:amazon_ecommerce.view'], function ($routes) {
        $routes->get('', 'AmazonReportController::index');
        $routes->get('export-csv', 'AmazonReportController::exportCsv');
    });

    // GST Verification (Operations -> GST Verification)
    $routes->group('gst_verification', ['filter' => 'permission:gst_verification.view'], function ($routes) {
        $routes->get('', 'GstVerificationController::index');
        $routes->post('update-status', 'GstVerificationController::updateStatus', ['filter' => 'permission:gst_verification.edit']);
        $routes->post('bulk-update', 'GstVerificationController::bulkUpdate', ['filter' => 'permission:gst_verification.edit']);
        $routes->get('export-csv', 'GstVerificationController::exportCsv');
    });

    // All Tracking (Operations -> All Tracking)
    $routes->group('all_tracking', ['filter' => 'permission:all_tracking.view'], function ($routes) {
        $routes->get('', 'AllTrackingController::index');
        $routes->get('create-custom', 'AllTrackingController::createCustom', ['filter' => 'permission:all_tracking.create']);
        $routes->get('view-custom/(:num)', 'AllTrackingController::viewCustom/$1');
        $routes->get('edit-custom/(:num)', 'AllTrackingController::editCustom/$1', ['filter' => 'permission:all_tracking.edit']);
        $routes->post('save-custom', 'AllTrackingController::saveCustom', ['filter' => 'permission:all_tracking.create']);
        $routes->post('update-custom-status/(:num)', 'AllTrackingController::updateCustomStatus/$1', ['filter' => 'permission:all_tracking.edit']);
        $routes->post('update-status/(:segment)/(:num)', 'AllTrackingController::updateStatus/$1/$2', ['filter' => 'permission:all_tracking.edit']);
        $routes->post('delete-custom/(:num)', 'AllTrackingController::deleteCustom/$1', ['filter' => 'permission:all_tracking.delete']);
        $routes->get('print-label/(:segment)/(:num)', 'AllTrackingController::printLabel/$1/$2');
        $routes->get('print-labels', 'AllTrackingController::printMultipleLabels');
    });

    // Print Label (Operations -> Print Label)
    $routes->get('print_labels', 'PrintLabelController::index', ['filter' => 'permission:print_label.view']);

    // GST Filings tracker (Reports -> GST Filings)
    $routes->get('gst_filings', 'GstFilingController::index', ['filter' => 'permission:invoice.view']);
    $routes->get('gst_filings/create', 'GstFilingController::create', ['filter' => 'permission:invoice.view']);
    $routes->get('gst_filings/edit/(:num)', 'GstFilingController::edit/$1', ['filter' => 'permission:invoice.view']);
    $routes->get('gst_filings/erp-figures', 'GstFilingController::erpFiguresJson', ['filter' => 'permission:invoice.view']);
    $routes->post('gst_filings/save', 'GstFilingController::save', ['filter' => 'permission:invoice.view']);
    $routes->post('gst_filings/delete/(:num)', 'GstFilingController::delete/$1', ['filter' => 'permission:invoice.view']);

    // Reports (Document reports + GST report with bulk invoice PDF)
    $routes->get('reports', 'ReportController::index', ['filter' => 'permission:invoice.view']);
    $routes->get('reports/gst', 'ReportController::gst', ['filter' => 'permission:invoice.view']);
    $routes->match(['GET', 'POST'], 'reports/gst/invoices-pdf', 'ReportController::gstInvoicesPdf', ['filter' => 'permission:invoice.view']);
    $routes->get('reports/gstr3b', 'ReportController::gstr3b', ['filter' => 'permission:bill.view']);
    $routes->get('reports/(:segment)', 'ReportController::documents/$1', ['filter' => 'permission:invoice.view']);

    // Transport Check Logs (Settings -> Transport Check Logs)
    $routes->get('settings/transport-check-logs', 'TransportCheckLogController::index', ['filter' => 'permission:setting.view']);

    // Database Backup Routes
    $routes->group('settings/backup', ['filter' => 'permission:setting.view'], function ($routes) {
        $routes->get('', 'BackupController::index');
        $routes->post('create', 'BackupController::create', ['filter' => 'permission:setting.edit']);
        $routes->get('restore-page', 'BackupController::restorePage', ['filter' => 'permission:setting.edit']);
        $routes->get('restore-log/(:segment)', 'BackupController::viewRestoreLog/$1', ['filter' => 'permission:setting.view']);
        $routes->post('upload-restore-ajax', 'BackupController::uploadAndRestoreAjax', ['filter' => 'permission:setting.edit']);
        $routes->post('upload-restore', 'BackupController::uploadAndRestore', ['filter' => 'permission:setting.edit']);
        $routes->get('download/(:segment)', 'BackupController::download/$1', ['filter' => 'permission:setting.view']);
        $routes->post('restore/(:segment)', 'BackupController::restore/$1', ['filter' => 'permission:setting.edit']);
        $routes->post('email/(:segment)', 'BackupController::email/$1', ['filter' => 'permission:setting.edit']);
        $routes->post('gdrive/(:segment)', 'BackupController::gdrive/$1', ['filter' => 'permission:setting.edit']);
        $routes->post('delete/(:segment)', 'BackupController::delete/$1', ['filter' => 'permission:setting.edit']);
        $routes->post('config', 'BackupController::updateConfig', ['filter' => 'permission:setting.edit']);
    });

    // Maintenance Mode Routes (Web UI Toggle)
    $routes->group('settings/maintenance', ['filter' => 'permission:setting.view'], function ($routes) {
        $routes->get('', 'MaintenanceController::index');
        $routes->post('toggle', 'MaintenanceController::toggle', ['filter' => 'permission:setting.edit']);
    });
});
