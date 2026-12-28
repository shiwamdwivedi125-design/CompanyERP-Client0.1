<?php

declare(strict_types=1);

use App\Controllers\AccountingController;
use App\Controllers\AuditLogController;
use App\Controllers\AuthController;
use App\Controllers\BankAccountController;
use App\Controllers\ChartOfAccountsController;
use App\Controllers\CustomerController;
use App\Controllers\DashboardController;
use App\Controllers\ExpenseController;
use App\Controllers\IncomeController;
use App\Controllers\InvoiceController;
use App\Controllers\NotificationController;
use App\Controllers\PaymentController;
use App\Controllers\PortalController;
use App\Controllers\PurchaseController;
use App\Controllers\QuotationController;
use App\Controllers\ReportController;
use App\Controllers\SalesController;
use App\Controllers\SettingController;
use App\Controllers\TaxController;
use App\Controllers\TransactionController;
use App\Controllers\UserController;
use App\Controllers\VendorController;
use App\Core\Response;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\GuestMiddleware;
use App\Middleware\PermissionMiddleware;

$auth = AuthMiddleware::class;
$csrf = CsrfMiddleware::class;
$guest = GuestMiddleware::class;
$perm = PermissionMiddleware::class;

// Root redirect
$router->get('/', static function () {
    Response::redirect(\App\Core\Auth::check() ? (\App\Core\Auth::isCustomer() ? '/portal' : '/dashboard') : '/login');
});

// Guest Auth Routes
$router->group('', [$guest, $csrf], static function ($r) {
    $r->get('/login', [AuthController::class, 'showLogin']);
    $r->post('/login', [AuthController::class, 'login']);
    $r->get('/register', [AuthController::class, 'showRegister']);
    $r->post('/register', [AuthController::class, 'register']);
    $r->get('/forgot-password', [AuthController::class, 'showForgot']);
    $r->post('/forgot-password', [AuthController::class, 'sendReset']);
    $r->get('/reset-password', [AuthController::class, 'showReset']);
    $r->post('/reset-password', [AuthController::class, 'resetPassword']);
    $r->get('/two-factor', [AuthController::class, 'showTwoFactor']);
    $r->post('/two-factor', [AuthController::class, 'verifyTwoFactor']);
});

// Authenticated ERP Routes
$router->group('', [$auth, $csrf], static function ($r) use ($perm) {
    $r->post('/logout', [AuthController::class, 'logout']);
    $r->get('/profile', [AuthController::class, 'profile']);
    $r->post('/profile', [AuthController::class, 'updateProfile']);
    $r->post('/profile/password', [AuthController::class, 'updatePassword']);
    $r->post('/profile/two-factor', [AuthController::class, 'toggleTwoFactor']);

    // Customer Portal
    $r->get('/portal', [PortalController::class, 'index']);
    $r->get('/portal/invoices/{id}/pdf', [PortalController::class, 'downloadInvoice']);

    // 1. Dashboard & Global Search
    $r->get('/dashboard', [DashboardController::class, 'index'], ["{$perm}:dashboard.view"]);
    $r->get('/search', [DashboardController::class, 'globalSearch']);
    $r->post('/company/switch', [DashboardController::class, 'switchCompany']);

    // 2. Customers
    $r->get('/customers', [CustomerController::class, 'index'], ["{$perm}:customers.view"]);
    $r->get('/customers/create', [CustomerController::class, 'create'], ["{$perm}:customers.manage"]);
    $r->post('/customers', [CustomerController::class, 'store'], ["{$perm}:customers.manage"]);
    $r->get('/customers/{id}', [CustomerController::class, 'show'], ["{$perm}:customers.view"]);
    $r->get('/customers/{id}/edit', [CustomerController::class, 'edit'], ["{$perm}:customers.manage"]);
    $r->post('/customers/{id}', [CustomerController::class, 'update'], ["{$perm}:customers.manage"]);
    $r->post('/customers/{id}/archive', [CustomerController::class, 'archive'], ["{$perm}:customers.manage"]);

    // 3. Vendors
    $r->get('/vendors', [VendorController::class, 'index'], ["{$perm}:vendors.view"]);
    $r->get('/vendors/create', [VendorController::class, 'create'], ["{$perm}:vendors.manage"]);
    $r->post('/vendors', [VendorController::class, 'store'], ["{$perm}:vendors.manage"]);
    $r->get('/vendors/{id}', [VendorController::class, 'show'], ["{$perm}:vendors.view"]);
    $r->get('/vendors/{id}/edit', [VendorController::class, 'edit'], ["{$perm}:vendors.manage"]);
    $r->post('/vendors/{id}', [VendorController::class, 'update'], ["{$perm}:vendors.manage"]);

    // 4. Sales, Catalog & Credit Notes
    $r->get('/sales', [SalesController::class, 'index'], ["{$perm}:sales.view"]);
    $r->post('/sales/products', [SalesController::class, 'storeProduct'], ["{$perm}:sales.manage"]);
    $r->post('/sales/credit-notes', [SalesController::class, 'storeCreditNote'], ["{$perm}:sales.manage"]);

    // 5. Quotations
    $r->get('/quotations', [QuotationController::class, 'index'], ["{$perm}:quotations.view"]);
    $r->get('/quotations/create', [QuotationController::class, 'create'], ["{$perm}:quotations.manage"]);
    $r->post('/quotations', [QuotationController::class, 'store'], ["{$perm}:quotations.manage"]);
    $r->get('/quotations/{id}', [QuotationController::class, 'show'], ["{$perm}:quotations.view"]);
    $r->post('/quotations/{id}/status', [QuotationController::class, 'status'], ["{$perm}:quotations.manage"]);
    $r->post('/quotations/{id}/convert', [QuotationController::class, 'convert'], ["{$perm}:quotations.manage"]);
    $r->get('/quotations/{id}/pdf', [QuotationController::class, 'pdf'], ["{$perm}:quotations.view"]);
    $r->post('/quotations/{id}/email', [QuotationController::class, 'email'], ["{$perm}:quotations.manage"]);

    // 6. Invoices
    $r->get('/invoices', [InvoiceController::class, 'index'], ["{$perm}:invoices.view"]);
    $r->get('/invoices/create', [InvoiceController::class, 'create'], ["{$perm}:invoices.create"]);
    $r->post('/invoices', [InvoiceController::class, 'store'], ["{$perm}:invoices.create"]);
    $r->get('/invoices/{id}', [InvoiceController::class, 'show'], ["{$perm}:invoices.view"]);
    $r->get('/invoices/{id}/edit', [InvoiceController::class, 'edit'], ["{$perm}:invoices.create"]);
    $r->post('/invoices/{id}', [InvoiceController::class, 'update'], ["{$perm}:invoices.create"]);
    $r->post('/invoices/{id}/post', [InvoiceController::class, 'post'], ["{$perm}:invoices.post"]);
    $r->post('/invoices/{id}/duplicate', [InvoiceController::class, 'duplicate'], ["{$perm}:invoices.create"]);
    $r->post('/invoices/{id}/cancel', [InvoiceController::class, 'cancel'], ["{$perm}:invoices.cancel"]);
    $r->post('/invoices/{id}/payment', [InvoiceController::class, 'recordPayment'], ["{$perm}:payments.manage"]);
    $r->get('/invoices/{id}/pdf', [InvoiceController::class, 'pdf'], ["{$perm}:invoices.view"]);
    $r->post('/invoices/{id}/email', [InvoiceController::class, 'email'], ["{$perm}:invoices.view"]);
    $r->post('/invoices/{id}/reminder', [InvoiceController::class, 'sendReminder'], ["{$perm}:reminders.manage"]);

    // 7. Payments
    $r->get('/payments', [PaymentController::class, 'index'], ["{$perm}:payments.view"]);
    $r->get('/payments/create', [PaymentController::class, 'create'], ["{$perm}:payments.manage"]);
    $r->post('/payments', [PaymentController::class, 'store'], ["{$perm}:payments.manage"]);
    $r->get('/payments/{id}', [PaymentController::class, 'show'], ["{$perm}:payments.view"]);
    $r->get('/payments/{id}/receipt', [PaymentController::class, 'receipt'], ["{$perm}:payments.view"]);
    $r->post('/payments/{id}/refund', [PaymentController::class, 'refund'], ["{$perm}:payments.refund"]);

    // 8. Income & Expenses
    $r->get('/incomes', [IncomeController::class, 'index'], ["{$perm}:income.view"]);
    $r->post('/incomes', [IncomeController::class, 'store'], ["{$perm}:income.manage"]);
    $r->get('/expenses', [ExpenseController::class, 'index'], ["{$perm}:expenses.view"]);
    $r->post('/expenses', [ExpenseController::class, 'store'], ["{$perm}:expenses.create"]);
    $r->post('/expenses/{id}/approve', [ExpenseController::class, 'approve'], ["{$perm}:expenses.approve"]);
    $r->post('/expenses/{id}/reject', [ExpenseController::class, 'reject'], ["{$perm}:expenses.approve"]);
    $r->get('/expenses/{id}/receipt', [ExpenseController::class, 'receipt'], ["{$perm}:expenses.view"]);

    // 9. Purchases
    $r->get('/purchases', [PurchaseController::class, 'index'], ["{$perm}:purchases.view"]);
    $r->get('/purchases/create', [PurchaseController::class, 'create'], ["{$perm}:purchases.manage"]);
    $r->post('/purchases', [PurchaseController::class, 'store'], ["{$perm}:purchases.manage"]);
    $r->get('/purchases/{id}', [PurchaseController::class, 'show'], ["{$perm}:purchases.view"]);
    $r->post('/purchases/{id}/payment', [PurchaseController::class, 'recordPayment'], ["{$perm}:payments.manage"]);
    $r->post('/purchases/{id}/debit-note', [PurchaseController::class, 'storeDebitNote'], ["{$perm}:purchases.manage"]);

    // 10. Bank Accounts
    $r->get('/bank-accounts', [BankAccountController::class, 'index'], ["{$perm}:banking.view"]);
    $r->post('/bank-accounts', [BankAccountController::class, 'store'], ["{$perm}:banking.manage"]);

    // 11. Transactions & Bank Reconciliation
    $r->get('/transactions', [TransactionController::class, 'index'], ["{$perm}:banking.view"]);
    $r->post('/transactions', [TransactionController::class, 'store'], ["{$perm}:banking.manage"]);
    $r->post('/transactions/import-csv', [TransactionController::class, 'importCsv'], ["{$perm}:banking.reconcile"]);
    $r->get('/transactions/reconciliations', [TransactionController::class, 'reconciliations'], ["{$perm}:banking.view"]);
    $r->post('/transactions/reconciliations', [TransactionController::class, 'storeReconciliation'], ["{$perm}:banking.reconcile"]);

    // 12. Accounting / General Ledger / Periods
    $r->get('/accounting', [AccountingController::class, 'index'], ["{$perm}:accounting.view"]);
    $r->post('/accounting/journals', [AccountingController::class, 'storeJournal'], ["{$perm}:accounting.post"]);
    $r->get('/accounting/journals/{id}', [AccountingController::class, 'showJournal'], ["{$perm}:accounting.view"]);
    $r->post('/accounting/journals/{id}/reverse', [AccountingController::class, 'reverseJournal'], ["{$perm}:accounting.reverse"]);
    $r->post('/accounting/periods', [AccountingController::class, 'storePeriod'], ["{$perm}:accounting.periods"]);
    $r->post('/accounting/periods/{id}/toggle', [AccountingController::class, 'togglePeriod'], ["{$perm}:accounting.periods"]);

    // 13. Chart of Accounts
    $r->get('/chart-of-accounts', [ChartOfAccountsController::class, 'index'], ["{$perm}:accounting.view"]);
    $r->post('/chart-of-accounts', [ChartOfAccountsController::class, 'store'], ["{$perm}:coa.manage"]);

    // 14. Tax Management
    $r->get('/tax', [TaxController::class, 'index'], ["{$perm}:tax.view"]);
    $r->post('/tax/rates', [TaxController::class, 'storeRate'], ["{$perm}:tax.manage"]);

    // 15. Financial Reports
    $r->get('/reports', [ReportController::class, 'index'], ["{$perm}:reports.view"]);

    // 16. Notifications & Payment Reminders
    $r->get('/notifications', [NotificationController::class, 'index'], ["{$perm}:notifications.view"]);
    $r->post('/notifications/read', [NotificationController::class, 'markRead'], ["{$perm}:notifications.view"]);
    $r->post('/notifications/reminders/run', [NotificationController::class, 'runReminders'], ["{$perm}:reminders.manage"]);

    // 17. User Management & RBAC
    $r->get('/users', [UserController::class, 'index'], ["{$perm}:users.manage"]);
    $r->post('/users', [UserController::class, 'store'], ["{$perm}:users.manage"]);
    $r->post('/users/{id}/toggle', [UserController::class, 'toggleStatus'], ["{$perm}:users.manage"]);
    $r->post('/users/roles/permissions', [UserController::class, 'updateRolePermissions'], ["{$perm}:users.manage"]);

    // 18. Audit Logs
    $r->get('/audit-logs', [AuditLogController::class, 'index'], ["{$perm}:audit.view"]);

    // 19. Settings
    $r->get('/settings', [SettingController::class, 'index'], ["{$perm}:settings.manage"]);
    $r->post('/settings', [SettingController::class, 'update'], ["{$perm}:settings.manage"]);

    // 20. Secure Attachments
    $r->post('/attachments', [\App\Controllers\AttachmentController::class, 'store'], ["{$perm}:invoices.view"]);
    $r->get('/attachments/{id}', [\App\Controllers\AttachmentController::class, 'download'], ["{$perm}:invoices.view"]);
});
