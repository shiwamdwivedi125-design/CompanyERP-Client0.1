<?php

declare(strict_types=1);

define('ERP_ROOT', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    $prefixes = [
        'App\\'            => ERP_ROOT . '/app/',
        'Database\\Seeds\\' => ERP_ROOT . '/database/seeds/',
    ];
    foreach ($prefixes as $prefix => $baseDir) {
        if (str_starts_with($class, $prefix)) {
            $rel = str_replace('\\', '/', substr($class, strlen($prefix)));
            $file = $baseDir . $rel . '.php';
            if (is_file($file)) {
                require $file;
            }
            return;
        }
    }
});

require ERP_ROOT . '/app/Support/Helpers.php';

use App\Core\Application;
use App\Core\Auth;
use App\Core\Database;
use App\Services\AccountingService;
use App\Services\BankingService;
use App\Services\CsvService;
use App\Services\FileUploadService;
use App\Services\InvoiceService;
use App\Services\NumberingService;
use App\Services\PaymentService;
use App\Services\PdfService;
use App\Services\QuotationService;
use App\Services\ReminderService;
use App\Services\ReportService;
use App\Support\Money;
use App\Support\Security;
use App\Support\Totp;
use Database\Seeds\DatabaseSeeder;

Application::boot();

// Run entire test suite on an isolated in-memory SQLite DB so production/dev DB is untouched
$pdo = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$pdo->exec('PRAGMA foreign_keys = ON;');
$pdo->exec((string) file_get_contents(ERP_ROOT . '/database/migrations/sqlite_schema.sql'));
Database::reset($pdo, 'sqlite');
DatabaseSeeder::run();

$passed = 0;
$failed = 0;

function assertTrue(bool $cond, string $label): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "  [PASS] {$label}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$label}\n";
    }
}

function assertEq(mixed $expected, mixed $actual, string $label): void
{
    assertTrue($expected === $actual, $label . " (expected=" . var_export($expected, true) . ", actual=" . var_export($actual, true) . ")");
}

function assertThrows(callable $fn, string $label): void
{
    global $passed, $failed;
    try {
        $fn();
        $failed++;
        echo "  [FAIL] {$label} (expected exception, none thrown)\n";
    } catch (Throwable $e) {
        $passed++;
        echo "  [PASS] {$label} -> " . $e->getMessage() . "\n";
    }
}

echo "===========================================================\n";
echo "LedgerCore ERP — Automated Test Suite\n";
echo "===========================================================\n\n";

// 1. Authentication, Password Hash, RBAC & 2FA
echo "1. Authentication, RBAC & 2FA\n";
$admin = Database::selectOne("SELECT * FROM users WHERE email = 'admin@ledgercore.local'");
$sales = Database::selectOne("SELECT * FROM users WHERE email = 'sales@ledgercore.local'");
$custUser = Database::selectOne("SELECT * FROM users WHERE email = 'customer@ledgercore.local'");
assertTrue(password_verify('Password@123', (string) $admin['password']), 'Password hashing verified');

Auth::setTestContext((int) $sales['id'], 1);
assertTrue(Auth::can('quotations.manage'), 'Sales staff can manage quotations');
assertTrue(!Auth::can('accounting.periods'), 'Sales staff blocked from closing accounting periods');
assertTrue(!Auth::can('users.manage'), 'Sales staff blocked from user management');

Auth::setTestContext((int) $custUser['id'], 1);
assertTrue(Auth::isCustomer(), 'Customer role detected cleanly');
assertTrue(Auth::can('portal.access') && !Auth::can('invoices.post'), 'Customer cannot post invoices');

$secret = Totp::generateSecret();
$code = Totp::code($secret);
assertTrue(Totp::verify($secret, $code), 'RFC 6238 TOTP 2FA verification works');
assertTrue(!Totp::verify($secret, '000000') || $code === '000000', 'Invalid TOTP rejected');

// Switch to Super Admin for Company 1
Auth::setTestContext((int) $admin['id'], 1);
$co1 = 1;

// 2. Customer & Vendor Creation + Archive Restriction
echo "\n2. Customer & Vendor Management\n";
$now = Database::now();
$cId = Database::insert('customers', [
    'company_id' => $co1, 'customer_code' => NumberingService::nextSimple($co1, 'customers', 'customer_code', 'CUST'),
    'name' => 'Test Client Alpha', 'email' => 'alpha@test.example', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
]);
$vId = Database::insert('vendors', [
    'company_id' => $co1, 'vendor_code' => NumberingService::nextSimple($co1, 'vendors', 'vendor_code', 'VEND'),
    'name' => 'Test Vendor Beta', 'email' => 'beta@test.example', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
]);
assertTrue($cId > 0 && $vId > 0, 'Customer and Vendor created');

// 3. Invoice Calculation & Tax Calculation (CGST/SGST & IGST)
echo "\n3. Invoice & GST Calculations\n";
$gst18Id = (int) Database::scalar("SELECT id FROM tax_rates WHERE company_id = 1 AND code = 'GST18'");
$invIntra = InvoiceService::create($co1, [
    'customer_id' => $cId, 'invoice_date' => date('Y-m-d'), 'due_date' => date('Y-m-d', strtotime('+30 days')),
    'discount_amount' => '1000.00', 'is_interstate' => false,
], [
    ['description' => 'ERP License', 'quantity' => 2, 'unit_price' => '5500.00', 'tax_rate_id' => $gst18Id],
], true);
$invRowIntra = Database::selectOne('SELECT * FROM invoices WHERE id = ?', [$invIntra]);
assertEq('11000.00', Money::norm($invRowIntra['subtotal']), 'Subtotal = 2 * 5500 = 11000.00');
assertEq('10000.00', Money::norm($invRowIntra['taxable_amount']), 'Taxable = 11000 - 1000 = 10000.00');
assertEq('1800.00', Money::norm($invRowIntra['tax_amount']), 'GST 18% on 10000 = 1800.00');
assertEq('900.00', Money::norm($invRowIntra['cgst_amount']), 'Intra-state CGST = 900.00');
assertEq('900.00', Money::norm($invRowIntra['sgst_amount']), 'Intra-state SGST = 900.00');
assertEq('11800.00', Money::norm($invRowIntra['grand_total']), 'Grand total = 11800.00');

// 4. Mandatory Prompt Accounting Test: ₹10,000 Invoice -> ₹4,000 Payment -> ₹6,000 Outstanding -> ₹6,000 Payment -> Paid
echo "\n4. Mandatory ₹10,000 / ₹4,000 Partial Payment Accounting Test\n";
$bankId = (int) Database::scalar('SELECT id FROM bank_accounts WHERE company_id = 1 AND is_default = 1');
$bankBefore = (string) Database::scalar('SELECT current_balance FROM bank_accounts WHERE id = ?', [$bankId]);

$inv10kId = InvoiceService::create($co1, [
    'customer_id' => $cId, 'invoice_date' => date('Y-m-d'), 'due_date' => date('Y-m-d', strtotime('+15 days')),
], [
    ['description' => 'Consulting Service', 'quantity' => 1, 'unit_price' => '10000.00', 'tax_rate' => 0],
], true);

$inv10k = Database::selectOne('SELECT * FROM invoices WHERE id = ?', [$inv10kId]);
assertEq('10000.00', Money::norm($inv10k['grand_total']), 'Invoice Total = 10000.00');
assertEq('10000.00', Money::norm($inv10k['outstanding_amount']), 'Initial Outstanding = 10000.00');

PaymentService::recordCustomerPayment($co1, [
    'invoice_id' => $inv10kId, 'bank_account_id' => $bankId,
    'payment_date' => date('Y-m-d'), 'amount' => '4000.00', 'payment_method' => 'bank_transfer',
]);
$invAfterPart = Database::selectOne('SELECT * FROM invoices WHERE id = ?', [$inv10kId]);
assertEq('4000.00', Money::norm($invAfterPart['paid_amount']), 'After ₹4,000 payment: Paid Amount = 4000.00');
assertEq('6000.00', Money::norm($invAfterPart['outstanding_amount']), 'After ₹4,000 payment: Outstanding Amount = 6000.00');
assertEq('partially_paid', $invAfterPart['status'], 'Invoice status updated to partially_paid');

$bankAfter = (string) Database::scalar('SELECT current_balance FROM bank_accounts WHERE id = ?', [$bankId]);
assertEq(Money::add($bankBefore, '4000.00'), Money::norm($bankAfter), 'Bank balance increased by exact ₹4,000.00');

// Overpayment prevention
assertThrows(function () use ($co1, $inv10kId, $bankId) {
    PaymentService::recordCustomerPayment($co1, [
        'invoice_id' => $inv10kId, 'bank_account_id' => $bankId, 'amount' => '7000.00', 'payment_method' => 'cash',
    ]);
}, 'Overpayment exceeding ₹6,000 outstanding balance rejected');

// Pay remaining ₹6,000 -> Full Paid
PaymentService::recordCustomerPayment($co1, [
    'invoice_id' => $inv10kId, 'bank_account_id' => $bankId,
    'payment_date' => date('Y-m-d'), 'amount' => '6000.00', 'payment_method' => 'upi',
]);
$invPaid = Database::selectOne('SELECT * FROM invoices WHERE id = ?', [$inv10kId]);
assertEq('10000.00', Money::norm($invPaid['paid_amount']), 'Full Paid Amount = 10000.00');
assertEq('0.00', Money::norm($invPaid['outstanding_amount']), 'Remaining Outstanding = 0.00');
assertEq('paid', $invPaid['status'], 'Invoice status transitions to paid only with payment records');

// 5. Quotation Conversion & Duplicate Guard
echo "\n5. Quotation Conversion & Duplicate Guard\n";
$qId = QuotationService::create($co1, ['customer_id' => $cId], [
    ['description' => 'Audit Retainer', 'quantity' => 1, 'unit_price' => '20000.00', 'tax_rate_id' => $gst18Id],
]);
$convInvId = QuotationService::convertToInvoice($co1, $qId);
assertTrue($convInvId > 0, 'Quotation converted to invoice');
$qAfter = Database::selectOne('SELECT * FROM quotations WHERE id = ?', [$qId]);
assertEq('converted', $qAfter['status'], 'Original quotation preserved with status=converted');
assertThrows(fn () => QuotationService::convertToInvoice($co1, $qId), 'Duplicate quotation conversion blocked');

// 6. Double-Entry Rules, Reversals & Closed Period Protection
echo "\n6. Double-Entry Bookkeeping & Period Locking\n";
$cashId = AccountingService::accountIdByCode($co1, '1000');
$revId = AccountingService::accountIdByCode($co1, '4000');
assertThrows(function () use ($co1, $cashId, $revId) {
    AccountingService::postJournalEntry($co1, date('Y-m-d'), 'Unbalanced Test', [
        ['account_id' => $cashId, 'debit' => '500.00', 'credit' => '0.00'],
        ['account_id' => $revId, 'debit' => '0.00', 'credit' => '450.00'],
    ]);
}, 'Unbalanced journal entry (500 vs 450) strictly rejected');

$jeGood = AccountingService::postJournalEntry($co1, date('Y-m-d'), 'Balanced Manual Entry', [
    ['account_id' => $cashId, 'debit' => '1500.00', 'credit' => '0.00'],
    ['account_id' => $revId, 'debit' => '0.00', 'credit' => '1500.00'],
]);
$revJe = AccountingService::reverseEntry($co1, $jeGood, 'Test reversal');
assertTrue($revJe > 0, 'Reversal journal entry posted while preserving original entry');

// Closed period guard
$closedPer = Database::insert('accounting_periods', [
    'company_id' => $co1, 'name' => 'Closed Test Year', 'start_date' => '2020-01-01', 'end_date' => '2020-12-31', 'status' => 'closed',
]);
assertThrows(function () use ($co1, $cashId, $revId) {
    AccountingService::postJournalEntry($co1, '2020-06-15', 'Backdated', [
        ['account_id' => $cashId, 'debit' => '100.00', 'credit' => '0.00'],
        ['account_id' => $revId, 'debit' => '0.00', 'credit' => '100.00'],
    ]);
}, 'Posting into closed accounting period blocked');

// Verify EVERY posted JE in database has total_debit == total_credit
$imbalanced = (int) Database::scalar("SELECT COUNT(*) FROM journal_entries WHERE round(total_debit, 2) <> round(total_credit, 2)");
assertEq(0, $imbalanced, 'Every single journal entry in database has Total Debits == Total Credits');

// 7. Banking Transactions & Reconciliation
echo "\n7. Banking, Masking & Reconciliation\n";
$masked = Security::maskAccount('50200045891234');
assertEq('XXXX XXXX 1234', $masked, 'Bank account number masked safely');
BankingService::postManualTransaction($co1, [
    'bank_account_id' => $bankId, 'txn_type' => 'bank_charges', 'txn_date' => date('Y-m-d'),
    'amount' => '250.00', 'description' => 'Monthly SMS & NEFT charges',
]);
$recId = BankingService::reconcile($co1, $bankId, date('Y-m-d'), (string) Database::scalar('SELECT current_balance FROM bank_accounts WHERE id = ?', [$bankId]), []);
assertTrue($recId > 0, 'Bank reconciliation completed');

// 8. Financial Reports: Trial Balance, P&L, Balance Sheet (Assets == Liabilities + Equity)
echo "\n8. Statutory Financial Reports\n";
$tb = ReportService::trialBalance($co1);
assertTrue($tb['balanced'], "Trial Balance balanced ({$tb['total_debit']} == {$tb['total_credit']})");

$pnl = ReportService::profitAndLoss($co1, date('Y-m-d', strtotime('-1 year')), date('Y-m-d'));
assertTrue(Money::isPositive($pnl['total_revenue']), "P&L reports real posted revenue ({$pnl['total_revenue']})");

$bs = ReportService::balanceSheet($co1);
assertTrue($bs['balanced'], "Balance Sheet balanced: Assets ({$bs['total_assets']}) === Liabilities + Equity ({$bs['total_liab_equity']})");

// 9. Multi-Company Isolation
echo "\n9. Multi-Company Data Isolation\n";
assertThrows(function () use ($cId) {
    // Attempt to create an invoice in Company 2 using a Customer belonging to Company 1!
    InvoiceService::create(2, ['customer_id' => $cId], [['description' => 'Cross-tenant leak', 'quantity' => 1, 'unit_price' => 100]]);
}, 'Cross-company customer billing strictly prevented');

// 10. File Upload Security, PDF Generation, CSV & Duplicate Reminder Prevention
echo "\n10. Security, PDF, CSV & Reminders\n";
assertThrows(function () {
    FileUploadService::store([
        'name' => 'shell.php.jpg', 'tmp_name' => __FILE__, 'size' => 100, 'error' => UPLOAD_ERR_OK,
    ]);
}, 'Executable / double-extension file upload blocked');

$pdfBytes = PdfService::documentPdf('Tax Invoice', ['name' => 'Apex Precision', 'currency_code' => 'INR'], ['name' => 'Test Client'], [
    'number' => 'INV-TEST-001', 'status' => 'paid', 'date' => date('Y-m-d'),
    'subtotal' => '10000.00', 'discount_amount' => '0.00', 'taxable_amount' => '10000.00',
    'tax_amount' => '0.00', 'grand_total' => '10000.00', 'paid_amount' => '10000.00', 'outstanding_amount' => '0.00',
], [['description' => 'Consulting', 'quantity' => 1, 'unit_price' => '10000.00', 'tax_rate' => 0, 'tax_amount' => '0.00', 'line_total' => '10000.00']]);
assertTrue(str_starts_with($pdfBytes, '%PDF-1.4'), 'Pure-PHP PDF generator emits valid PDF 1.4 header');

$rem1 = ReminderService::run($co1);
$rem2 = ReminderService::run($co1);
assertEq(0, $rem2['sent'], 'Duplicate payment reminder guard prevented re-sending same day');

echo "\n===========================================================\n";
echo "RESULT: {$passed} PASSED, {$failed} FAILED\n";
echo "===========================================================\n";
exit($failed > 0 ? 1 : 0);
