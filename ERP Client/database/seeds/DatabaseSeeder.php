<?php

declare(strict_types=1);

namespace Database\Seeds;

use App\Core\Auth;
use App\Core\Database;
use App\Services\AccountingService;
use App\Services\BankingService;
use App\Services\InvoiceService;
use App\Services\NotificationService;
use App\Services\PaymentService;
use App\Services\PurchaseService;
use App\Services\QuotationService;
use App\Support\Security;

final class DatabaseSeeder
{
    public static function run(): void
    {
        $existing = Database::scalar('SELECT COUNT(*) FROM companies');
        if ((int) $existing > 0) {
            return;
        }

        $now = Database::now();

        // 1. COMPANIES (Multi-Company Setup)
        $co1 = Database::insert('companies', [
            'name'              => 'Apex Precision Pvt. Ltd.',
            'legal_name'        => 'Apex Precision Technologies Private Limited',
            'code'              => 'APEX',
            'email'             => 'accounts@apexprecision.example',
            'phone'             => '+91 22 4000 1200',
            'website'           => 'https://apexprecision.example',
            'address_line1'     => '402 Solaris Business Hub, Andheri East',
            'city'              => 'Mumbai',
            'state'             => 'Maharashtra',
            'state_code'        => '27',
            'postal_code'       => '400069',
            'country'           => 'India',
            'gstin'             => '27AABCA1234F1Z5',
            'pan_number'        => 'AABCA1234F',
            'currency_code'     => 'INR',
            'currency_symbol'   => '₹',
            'timezone'          => 'Asia/Kolkata',
            'fiscal_year_start' => 4,
            'is_active'         => 1,
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);

        $co2 = Database::insert('companies', [
            'name'              => 'NovaTech Consulting LLP',
            'legal_name'        => 'NovaTech Advisory & Consulting LLP',
            'code'              => 'NOVA',
            'email'             => 'finance@novatech.example',
            'phone'             => '+91 80 4500 9000',
            'address_line1'     => '18 Brigade Tech Park, Whitefield',
            'city'              => 'Bengaluru',
            'state'             => 'Karnataka',
            'state_code'        => '29',
            'postal_code'       => '560066',
            'country'           => 'India',
            'gstin'             => '29AABCN5678G1Z9',
            'pan_number'        => 'AABCN5678G',
            'currency_code'     => 'INR',
            'currency_symbol'   => '₹',
            'timezone'          => 'Asia/Kolkata',
            'fiscal_year_start' => 4,
            'is_active'         => 1,
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);

        // 2. ROLES & PERMISSIONS
        $rolesDef = [
            'super_admin'    => ['Super Admin', 'Complete system access across all companies, settings, and security.'],
            'business_admin' => ['Business Admin', 'Company operations, approvals, dashboards, staff, and financial reports.'],
            'accountant'     => ['Accountant', 'Invoices, income, expenses, taxes, journal entries, and reports.'],
            'finance_staff'  => ['Finance Staff', 'Bank accounts, payments, transactions, and reconciliation.'],
            'sales_staff'    => ['Sales Staff', 'Customers, quotations, sales invoices, and payment tracking.'],
            'customer'       => ['Customer', 'Personal portal access for own invoices, quotations, and payments.'],
        ];
        $roleIds = [];
        foreach ($rolesDef as $slug => [$name, $desc]) {
            $roleIds[$slug] = Database::insert('roles', [
                'slug'        => $slug,
                'name'        => $name,
                'description' => $desc,
                'is_system'   => 1,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }

        $permsDef = [
            // Dashboard
            ['dashboard.view', 'dashboard', 'View Financial Dashboard'],
            // Customers & Vendors
            ['customers.view', 'customers', 'View Customers'],
            ['customers.manage', 'customers', 'Create/Edit/Archive Customers'],
            ['vendors.view', 'vendors', 'View Vendors'],
            ['vendors.manage', 'vendors', 'Create/Edit/Archive Vendors'],
            // Sales & Quotations
            ['sales.view', 'sales', 'View Sales & Products'],
            ['sales.manage', 'sales', 'Manage Products & Credit Notes'],
            ['quotations.view', 'quotations', 'View Quotations'],
            ['quotations.manage', 'quotations', 'Create/Edit/Convert Quotations'],
            // Invoices
            ['invoices.view', 'invoices', 'View Invoices'],
            ['invoices.create', 'invoices', 'Create & Edit Draft Invoices'],
            ['invoices.post', 'invoices', 'Post Invoices to Ledger'],
            ['invoices.cancel', 'invoices', 'Cancel/Reverse Posted Invoices'],
            // Payments
            ['payments.view', 'payments', 'View Payments'],
            ['payments.manage', 'payments', 'Record Customer & Vendor Payments'],
            ['payments.refund', 'payments', 'Refund/Reverse Payments'],
            // Income & Expenses
            ['income.view', 'income', 'View Income'],
            ['income.manage', 'income', 'Record Business Income'],
            ['expenses.view', 'expenses', 'View Expenses'],
            ['expenses.create', 'expenses', 'Create Expenses'],
            ['expenses.approve', 'expenses', 'Approve/Reject Expenses'],
            // Purchases
            ['purchases.view', 'purchases', 'View Purchases'],
            ['purchases.manage', 'purchases', 'Create/Post Purchases & Debit Notes'],
            // Banking
            ['banking.view', 'banking', 'View Bank Accounts & Transactions'],
            ['banking.manage', 'banking', 'Manage Bank Accounts & Transactions'],
            ['banking.reconcile', 'banking', 'Import CSV & Reconcile Banks'],
            ['banking.unmask', 'banking', 'View Sensitive Bank Account Details'],
            // Accounting & CoA
            ['accounting.view', 'accounting', 'View General Ledger & Journal Entries'],
            ['accounting.post', 'accounting', 'Post Manual Journal Entries'],
            ['accounting.reverse', 'accounting', 'Reverse Posted Journal Entries'],
            ['accounting.periods', 'accounting', 'Close/Manage Accounting Periods'],
            ['coa.manage', 'accounting', 'Manage Chart of Accounts'],
            // Tax
            ['tax.view', 'tax', 'View Tax Summaries'],
            ['tax.manage', 'tax', 'Configure Tax Rates & Rules'],
            // Reports
            ['reports.view', 'reports', 'View & Export Financial Reports'],
            // Notifications & Reminders
            ['notifications.view', 'notifications', 'View Notifications'],
            ['reminders.manage', 'reminders', 'Send Payment Reminders'],
            // Users, Audit, Settings
            ['users.manage', 'users', 'Manage Users, Roles & Permissions'],
            ['audit.view', 'audit', 'View Audit Logs'],
            ['settings.manage', 'settings', 'Manage Company Settings'],
            ['portal.access', 'portal', 'Access Customer Portal'],
        ];

        $permIds = [];
        foreach ($permsDef as [$slug, $module, $name]) {
            $permIds[$slug] = Database::insert('permissions', [
                'slug'       => $slug,
                'module'     => $module,
                'name'       => $name,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $roleMatrix = [
            'super_admin' => array_keys($permIds),
            'business_admin' => [
                'dashboard.view', 'customers.view', 'customers.manage', 'vendors.view', 'vendors.manage',
                'sales.view', 'sales.manage', 'quotations.view', 'quotations.manage',
                'invoices.view', 'invoices.create', 'invoices.post', 'invoices.cancel',
                'payments.view', 'payments.manage', 'income.view', 'income.manage',
                'expenses.view', 'expenses.create', 'expenses.approve', 'purchases.view', 'purchases.manage',
                'banking.view', 'accounting.view', 'tax.view', 'reports.view',
                'notifications.view', 'reminders.manage', 'audit.view', 'users.manage',
            ],
            'accountant' => [
                'dashboard.view', 'customers.view', 'vendors.view', 'sales.view', 'sales.manage',
                'quotations.view', 'invoices.view', 'invoices.create', 'invoices.post', 'invoices.cancel',
                'payments.view', 'income.view', 'income.manage', 'expenses.view', 'expenses.create', 'expenses.approve',
                'purchases.view', 'purchases.manage', 'banking.view',
                'accounting.view', 'accounting.post', 'accounting.reverse', 'accounting.periods', 'coa.manage',
                'tax.view', 'tax.manage', 'reports.view', 'notifications.view', 'reminders.manage',
            ],
            'finance_staff' => [
                'dashboard.view', 'customers.view', 'vendors.view', 'invoices.view', 'purchases.view',
                'payments.view', 'payments.manage', 'payments.refund', 'expenses.view',
                'banking.view', 'banking.manage', 'banking.reconcile', 'banking.unmask',
                'reports.view', 'notifications.view', 'reminders.manage',
            ],
            'sales_staff' => [
                'dashboard.view', 'customers.view', 'customers.manage', 'sales.view',
                'quotations.view', 'quotations.manage', 'invoices.view', 'invoices.create',
                'payments.view', 'notifications.view', 'reminders.manage',
            ],
            'customer' => ['portal.access', 'notifications.view'],
        ];

        foreach ($roleMatrix as $rSlug => $pSlugs) {
            foreach ($pSlugs as $pSlug) {
                Database::insert('role_permissions', [
                    'role_id'       => $roleIds[$rSlug],
                    'permission_id' => $permIds[$pSlug],
                ]);
            }
        }

        // 3. SEED COA, TAXES, PERIODS, EXPENSE CATEGORIES, SETTINGS FOR BOTH COMPANIES
        $co1Data = self::seedCompanyDefaults($co1, 'APEX', 'HDFC Corporate Account', 'HDFC Bank', '50200045891234', 'HDFC0000123');
        self::seedCompanyDefaults($co2, 'NOVA', 'ICICI Business Current', 'ICICI Bank', '00420501987654', 'ICIC0000042');

        // 4. USERS (Demo dev credentials — Password@123)
        $hash = password_hash('Password@123', PASSWORD_BCRYPT);
        $adminId = self::createUser($co1, 'Arjun Mehta', 'admin@ledgercore.local', '+91 98201 11001', $hash, $roleIds['super_admin']);
        self::createUser($co1, 'Priya Sharma', 'badmin@ledgercore.local', '+91 98201 11002', $hash, $roleIds['business_admin']);
        self::createUser($co1, 'Rohan Kulkarni', 'accountant@ledgercore.local', '+91 98201 11003', $hash, $roleIds['accountant']);
        self::createUser($co1, 'Neha Verma', 'finance@ledgercore.local', '+91 98201 11004', $hash, $roleIds['finance_staff']);
        self::createUser($co1, 'Kabir Nair', 'sales@ledgercore.local', '+91 98201 11005', $hash, $roleIds['sales_staff']);
        self::createUser($co2, 'Sneha Rao', 'novaadmin@ledgercore.local', '+91 99001 22001', $hash, $roleIds['business_admin']);

        // Set actor context so audit logs & journal entries attribute cleanly
        Auth::setTestContext($adminId, $co1);

        // 5. CUSTOMERS & VENDORS (Company 1)
        $cust1 = Database::insert('customers', [
            'company_id' => $co1, 'customer_code' => 'CUST-0001', 'name' => 'Rajesh Patel',
            'company_name' => 'Skyline Retail Pvt. Ltd.', 'email' => 'rajesh@skylineretail.example',
            'phone' => '+91 98200 33110', 'address_line1' => '12 Link Road, Malad West',
            'city' => 'Mumbai', 'state' => 'Maharashtra', 'state_code' => '27', 'postal_code' => '400064',
            'gstin' => '27AABCS1122K1Z4', 'category' => 'Enterprise', 'credit_limit' => 500000,
            'payment_terms_days' => 30, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $cust2 = Database::insert('customers', [
            'company_id' => $co1, 'customer_code' => 'CUST-0002', 'name' => 'Meera Iyer',
            'company_name' => 'Vertex Solutions India', 'email' => 'meera@vertexsolutions.example',
            'phone' => '+91 98400 44220', 'address_line1' => '75 Anna Salai',
            'city' => 'Chennai', 'state' => 'Tamil Nadu', 'state_code' => '33', 'postal_code' => '600002',
            'gstin' => '33AABCV9988D1Z2', 'category' => 'Corporate', 'credit_limit' => 350000,
            'payment_terms_days' => 15, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $cust3 = Database::insert('customers', [
            'company_id' => $co1, 'customer_code' => 'CUST-0003', 'name' => 'Vikram Desai',
            'company_name' => 'Horizon Logistics Co.', 'email' => 'accounts@horizonlog.example',
            'phone' => '+91 98111 55330', 'address_line1' => '21 Nariman Point',
            'city' => 'Mumbai', 'state' => 'Maharashtra', 'state_code' => '27', 'postal_code' => '400021',
            'gstin' => '27AABCH7766L1Z8', 'category' => 'SME', 'credit_limit' => 200000,
            'payment_terms_days' => 30, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
        ]);

        // Portal Customer Login linked to Customer 1
        self::createUser($co1, 'Rajesh Patel (Portal)', 'customer@ledgercore.local', '+91 98200 33110', $hash, $roleIds['customer'], $cust1);

        $vend1 = Database::insert('vendors', [
            'company_id' => $co1, 'vendor_code' => 'VEND-0001', 'name' => 'Anil Kapoor',
            'company_name' => 'CloudServe Hosting India', 'email' => 'billing@cloudserve.example',
            'phone' => '+91 98202 66440', 'address_line1' => 'Tower B, Cyber City',
            'city' => 'Pune', 'state' => 'Maharashtra', 'state_code' => '27', 'gstin' => '27AABCC5544M1Z1',
            'category' => 'Cloud & IT', 'payment_terms_days' => 30, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $vend2 = Database::insert('vendors', [
            'company_id' => $co1, 'vendor_code' => 'VEND-0002', 'name' => 'Sunita Joshi',
            'company_name' => 'Metro Office Supplies', 'email' => 'orders@metrooffice.example',
            'phone' => '+91 98203 77550', 'address_line1' => '88 Dadar West',
            'city' => 'Mumbai', 'state' => 'Maharashtra', 'state_code' => '27', 'gstin' => '27AABCM2211P1Z3',
            'category' => 'Office Supplies', 'payment_terms_days' => 15, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
        ]);

        // Company 2 isolated customer (verifies cross-company isolation!)
        Auth::setTestContext($adminId, $co2);
        Database::insert('customers', [
            'company_id' => $co2, 'customer_code' => 'CUST-0001', 'name' => 'Siddharth Menon',
            'company_name' => 'Kaveri Systems Ltd.', 'email' => 'sid@kaverisys.example',
            'city' => 'Bengaluru', 'state' => 'Karnataka', 'state_code' => '29',
            'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
        ]);

        Auth::setTestContext($adminId, $co1);

        // 6. PRODUCTS & SERVICES
        $gst18 = $co1Data['gst18'];
        $gst12 = $co1Data['gst12'];
        $prod1 = Database::insert('products_services', [
            'company_id' => $co1, 'sku' => 'SVC-ERP-01', 'name' => 'ERP Implementation & Customization',
            'item_type' => 'service', 'description' => 'End-to-end ERP deployment, migration & training',
            'hsn_sac_code' => '998314', 'unit' => 'Project', 'unit_price' => 150000, 'cost_price' => 60000,
            'tax_rate_id' => $gst18, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $prod2 = Database::insert('products_services', [
            'company_id' => $co1, 'sku' => 'SVC-AMC-01', 'name' => 'Annual Maintenance & Support',
            'item_type' => 'service', 'description' => 'SLA-backed technical support & updates',
            'hsn_sac_code' => '998315', 'unit' => 'Year', 'unit_price' => 60000, 'cost_price' => 18000,
            'tax_rate_id' => $gst18, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $prod3 = Database::insert('products_services', [
            'company_id' => $co1, 'sku' => 'SVC-AUD-01', 'name' => 'Financial Audit & GST Filing',
            'item_type' => 'service', 'description' => 'Monthly GST reconciliation & advisory',
            'hsn_sac_code' => '998222', 'unit' => 'Month', 'unit_price' => 25000, 'cost_price' => 9000,
            'tax_rate_id' => $gst18, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);

        // 7. OPENING CAPITAL ENTRY (Balanced Double-Entry!)
        $bank1Id = $co1Data['bank_id'];
        $bank1Ledger = $co1Data['bank_ledger'];
        $equityId = AccountingService::accountIdByCode($co1, '3000');
        $jeOpen = AccountingService::postJournalEntry(
            $co1,
            date('Y-m-01', strtotime('-3 months')),
            'Opening Capital Injection — Owner Equity',
            [
                ['account_id' => $bank1Ledger, 'debit' => '500000.00', 'credit' => '0.00', 'description' => 'Initial capital deposited into HDFC Corporate'],
                ['account_id' => $equityId, 'debit' => '0.00', 'credit' => '500000.00', 'description' => 'Paid-up share capital'],
            ],
            'opening',
            $co1
        );
        BankingService::recordMovement($co1, $bank1Id, date('Y-m-01', strtotime('-3 months')), 'deposit', 'in', '500000.00', 'Opening Capital Deposit', 'OPEN-CAP-01', $jeOpen, null, 'system');

        // 8. QUOTATIONS
        QuotationService::create($co1, [
            'customer_id' => $cust3, 'quotation_date' => date('Y-m-d', strtotime('-4 days')),
            'valid_until' => date('Y-m-d', strtotime('+26 days')), 'place_of_supply' => 'Maharashtra',
            'notes' => 'Proposal for Q1 ERP rollout and GST automation.',
        ], [
            ['product_id' => $prod1, 'description' => 'ERP Implementation Phase 1', 'hsn_sac_code' => '998314', 'quantity' => 1, 'unit_price' => 120000, 'tax_rate_id' => $gst18],
        ]);

        // 9. INVOICES & PAYMENTS (Realistic spread across recent months!)
        $m2 = date('Y-m-10', strtotime('-2 months'));
        $m1 = date('Y-m-12', strtotime('-1 month'));
        $m0 = date('Y-m-05');

        // Invoice 1: Paid in full
        $inv1 = InvoiceService::create($co1, [
            'customer_id' => $cust1, 'invoice_date' => $m2, 'due_date' => date('Y-m-d', strtotime($m2 . ' +30 days')),
            'place_of_supply' => 'Maharashtra', 'is_interstate' => false,
            'notes' => 'Thank you for your business!', 'terms' => 'Payment due within 30 days.',
        ], [
            ['product_id' => $prod1, 'description' => 'ERP Implementation & Customization', 'hsn_sac_code' => '998314', 'quantity' => 1, 'unit_price' => 150000, 'tax_rate_id' => $gst18],
        ], true);
        PaymentService::recordCustomerPayment($co1, [
            'invoice_id' => $inv1, 'bank_account_id' => $bank1Id,
            'payment_date' => date('Y-m-d', strtotime($m2 . ' +8 days')),
            'amount' => '177000.00', 'payment_method' => 'bank_transfer',
            'reference_number' => 'NEFT-APEX-8841', 'transaction_id' => 'UTR20261018841',
        ]);

        // Invoice 2: Inter-state IGST, Paid in full
        $inv2 = InvoiceService::create($co1, [
            'customer_id' => $cust2, 'invoice_date' => $m1, 'due_date' => date('Y-m-d', strtotime($m1 . ' +15 days')),
            'place_of_supply' => 'Tamil Nadu', 'is_interstate' => true,
        ], [
            ['product_id' => $prod2, 'description' => 'Annual Maintenance & Support', 'hsn_sac_code' => '998315', 'quantity' => 2, 'unit_price' => 60000, 'tax_rate_id' => $gst18],
        ], true);
        PaymentService::recordCustomerPayment($co1, [
            'invoice_id' => $inv2, 'bank_account_id' => $bank1Id,
            'payment_date' => date('Y-m-d', strtotime($m1 . ' +10 days')),
            'amount' => '141600.00', 'payment_method' => 'bank_transfer',
            'reference_number' => 'RTGS-VTX-4410', 'transaction_id' => 'UTR20261114410',
        ]);

        // Invoice 3: Partially paid (EXACT demonstration of ₹10,000 / ₹4,000 paid / ₹6,000 due!)
        $inv3 = InvoiceService::create($co1, [
            'customer_id' => $cust1, 'invoice_date' => $m0, 'due_date' => date('Y-m-d', strtotime('+20 days')),
            'place_of_supply' => 'Maharashtra', 'is_interstate' => false,
            'notes' => 'Milestone consulting engagement — partial payment received.',
        ], [
            ['description' => 'Accounting Workflow Advisory', 'hsn_sac_code' => '998222', 'quantity' => 1, 'unit_price' => 10000, 'tax_rate' => 0],
        ], true);
        PaymentService::recordCustomerPayment($co1, [
            'invoice_id' => $inv3, 'bank_account_id' => $bank1Id,
            'payment_date' => date('Y-m-d', strtotime($m0 . ' +2 days')),
            'amount' => '4000.00', 'payment_method' => 'upi',
            'reference_number' => 'UPI-SKY-4000', 'transaction_id' => 'UPI6291820031',
        ]);

        // Invoice 4: Overdue (triggers overdue KPI & payment reminder!)
        InvoiceService::create($co1, [
            'customer_id' => $cust3, 'invoice_date' => date('Y-m-d', strtotime('-45 days')),
            'due_date' => date('Y-m-d', strtotime('-15 days')),
            'place_of_supply' => 'Maharashtra', 'is_interstate' => false,
        ], [
            ['product_id' => $prod3, 'description' => 'Financial Audit & GST Filing', 'hsn_sac_code' => '998222', 'quantity' => 2, 'unit_price' => 25000, 'tax_rate_id' => $gst18],
        ], true);

        // 10. PURCHASES & VENDOR PAYMENT
        $pur1 = PurchaseService::create($co1, [
            'vendor_id' => $vend1, 'vendor_inv_number' => 'CS-2026-991',
            'purchase_date' => $m1, 'due_date' => date('Y-m-d', strtotime($m1 . ' +30 days')),
            'notes' => 'Dedicated Oracle Cloud Infrastructure',
        ], [
            ['description' => 'Cloud Server Hosting (Annual)', 'hsn_sac_code' => '998315', 'quantity' => 1, 'unit_price' => 45000, 'tax_rate_id' => $gst18],
        ], true);
        PaymentService::recordVendorPayment($co1, [
            'purchase_id' => $pur1, 'bank_account_id' => $bank1Id,
            'payment_date' => date('Y-m-d', strtotime($m1 . ' +15 days')),
            'amount' => '30000.00', 'payment_method' => 'bank_transfer',
            'reference_number' => 'NEFT-CS-30000',
        ]);

        PurchaseService::create($co1, [
            'vendor_id' => $vend2, 'vendor_inv_number' => 'MOS-2026-312',
            'purchase_date' => $m0, 'due_date' => date('Y-m-d', strtotime('+12 days')),
        ], [
            ['description' => 'Office Stationery & Laser Toner', 'hsn_sac_code' => '4820', 'quantity' => 1, 'unit_price' => 8000, 'tax_rate_id' => $gst12],
        ], true);

        // 11. EXPENSES (Approved & Posted + Pending Approval!)
        $rentCat = (int) Database::scalar('SELECT id FROM expense_categories WHERE company_id = ? AND name = ?', [$co1, 'Office Rent']);
        $salCat = (int) Database::scalar('SELECT id FROM expense_categories WHERE company_id = ? AND name = ?', [$co1, 'Salary']);
        $netCat = (int) Database::scalar('SELECT id FROM expense_categories WHERE company_id = ? AND name = ?', [$co1, 'Internet']);
        $mktCat = (int) Database::scalar('SELECT id FROM expense_categories WHERE company_id = ? AND name = ?', [$co1, 'Marketing']);

        self::seedExpense($co1, 'EXP-2026-0001', $rentCat, $bank1Id, $m1, 'Monthly Office Rent — Solaris Hub', '45000.00', 'approved', $adminId);
        self::seedExpense($co1, 'EXP-2026-0002', $salCat, $bank1Id, $m1, 'Engineering & Finance Payroll', '85000.00', 'approved', $adminId);
        self::seedExpense($co1, 'EXP-2026-0003', $netCat, $bank1Id, $m0, 'Fiber Lease Line — Airtel Business', '4500.00', 'approved', $adminId);
        self::seedExpense($co1, 'EXP-2026-0004', $mktCat, $bank1Id, $m0, 'Digital Marketing Campaign (Pending)', '12000.00', 'pending', null);

        // 12. OTHER INCOME
        $incId = Database::insert('incomes', [
            'company_id' => $co1, 'income_number' => 'INC-2026-0001', 'category' => 'Consulting Rebate',
            'bank_account_id' => $bank1Id, 'ledger_account_id' => AccountingService::accountIdByCode($co1, '4200'),
            'income_date' => $m0, 'description' => 'Partner referral commission received',
            'amount' => '15000.00', 'tax_amount' => '0.00', 'total_amount' => '15000.00',
            'payment_method' => 'bank_transfer', 'reference_number' => 'REF-COM-2026',
            'status' => 'posted', 'created_by' => $adminId, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $incRow = Database::selectOne('SELECT * FROM incomes WHERE id = ?', [$incId]);
        $jeInc = AccountingService::postIncome($co1, $incRow);
        Database::update('incomes', ['journal_entry_id' => $jeInc], 'id = ?', [$incId]);
        BankingService::recordMovement($co1, $bank1Id, $m0, 'deposit', 'in', '15000.00', 'Partner Referral Commission', 'REF-COM-2026', $jeInc, null, 'system');

        // 13. SAMPLE NOTIFICATION
        NotificationService::notify(
            $co1, 'expense_pending', 'Expense Approval Required',
            'EXP-2026-0004 (Digital Marketing Campaign — ₹12,000.00) awaits approval.',
            '/expenses', 'business_admin'
        );

        Auth::setTestContext(null, null);
    }

    private static function createUser(int $companyId, string $name, string $email, string $phone, string $hash, int $roleId, ?int $customerId = null): int
    {
        $now = Database::now();
        $uid = Database::insert('users', [
            'company_id'        => $companyId,
            'customer_id'       => $customerId,
            'name'              => $name,
            'email'             => $email,
            'phone'             => $phone,
            'password'          => $hash,
            'status'            => 'active',
            'email_verified_at' => $now,
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);
        Database::insert('user_roles', [
            'user_id'    => $uid,
            'role_id'    => $roleId,
            'company_id' => $companyId,
        ]);
        return $uid;
    }

    private static function seedExpense(int $companyId, string $num, int $catId, int $bankId, string $date, string $desc, string $amt, string $status, ?int $approver): void
    {
        $now = Database::now();
        $eid = Database::insert('expenses', [
            'company_id'      => $companyId,
            'expense_number'  => $num,
            'category_id'     => $catId,
            'bank_account_id' => $bankId,
            'expense_date'    => $date,
            'description'     => $desc,
            'amount'          => $amt,
            'tax_amount'      => '0.00',
            'total_amount'    => $amt,
            'payment_method'  => 'bank_transfer',
            'status'          => $status,
            'approved_by'     => $approver,
            'approved_at'     => $approver ? $now : null,
            'created_by'      => $approver ?? 1,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);
        if ($status === 'approved') {
            $exp = Database::selectOne('SELECT * FROM expenses WHERE id = ?', [$eid]);
            $jeId = AccountingService::postExpense($companyId, $exp);
            Database::update('expenses', ['journal_entry_id' => $jeId], 'id = ?', [$eid]);
            BankingService::recordMovement($companyId, $bankId, $date, 'withdrawal', 'out', $amt, "Expense {$num}: {$desc}", $num, $jeId, null, 'system');
        }
    }

    private static function seedCompanyDefaults(int $companyId, string $prefix, string $bankName, string $bankOrg, string $accNo, string $ifsc): array
    {
        $now = Database::now();

        // Accounting Period (Current Fiscal Year Open)
        $fyYear = (int) date('n') >= 4 ? (int) date('Y') : (int) date('Y') - 1;
        Database::insert('accounting_periods', [
            'company_id' => $companyId,
            'name'       => "FY {$fyYear}-" . substr((string) ($fyYear + 1), -2),
            'start_date' => "{$fyYear}-04-01",
            'end_date'   => ($fyYear + 1) . "-03-31",
            'status'     => 'open',
            'notes'      => 'Current active financial year',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Chart of Accounts
        $coa = [
            // Assets
            ['1000', 'Cash on Hand', 'asset', 'cash', 'debit', 1],
            ['1100', 'Primary Bank Account', 'asset', 'bank', 'debit', 1],
            ['1110', 'Petty Cash Bank Account', 'asset', 'bank', 'debit', 0],
            ['1200', 'Accounts Receivable', 'asset', 'receivable', 'debit', 1],
            ['1300', 'Input Tax Credit', 'asset', 'tax', 'debit', 1],
            ['1310', 'Input CGST Credit', 'asset', 'tax', 'debit', 1],
            ['1320', 'Input SGST Credit', 'asset', 'tax', 'debit', 1],
            ['1330', 'Input IGST Credit', 'asset', 'tax', 'debit', 1],
            ['1500', 'Office Equipment & Computers', 'asset', 'fixed_asset', 'debit', 0],
            // Liabilities
            ['2000', 'Accounts Payable', 'liability', 'payable', 'credit', 1],
            ['2200', 'Output Tax Payable', 'liability', 'tax', 'credit', 1],
            ['2210', 'Output CGST Payable', 'liability', 'tax', 'credit', 1],
            ['2220', 'Output SGST Payable', 'liability', 'tax', 'credit', 1],
            ['2230', 'Output IGST Payable', 'liability', 'tax', 'credit', 1],
            ['2400', 'Salaries Payable', 'liability', 'current_liability', 'credit', 0],
            // Equity
            ['3000', 'Owner Equity / Share Capital', 'equity', 'equity', 'credit', 1],
            ['3100', 'Opening Balance Equity', 'equity', 'equity', 'credit', 1],
            ['3200', 'Owner Drawings', 'equity', 'drawings', 'debit', 1],
            ['3300', 'Retained Earnings', 'equity', 'equity', 'credit', 1],
            // Revenue
            ['4000', 'Sales Revenue', 'revenue', 'operating_revenue', 'credit', 1],
            ['4100', 'Sales Returns & Allowances', 'revenue', 'contra_revenue', 'debit', 1],
            ['4200', 'Other Operating Income', 'revenue', 'other_income', 'credit', 1],
            ['4300', 'Interest Income', 'revenue', 'other_income', 'credit', 1],
            // Expenses
            ['5000', 'Purchases / Cost of Goods Sold', 'expense', 'cogs', 'debit', 1],
            ['5050', 'Purchase Returns', 'expense', 'cogs', 'credit', 1],
            ['5100', 'Office Rent', 'expense', 'operating_expense', 'debit', 0],
            ['5200', 'Electricity & Utilities', 'expense', 'operating_expense', 'debit', 0],
            ['5300', 'Internet & Telecom', 'expense', 'operating_expense', 'debit', 0],
            ['5400', 'Salaries & Wages', 'expense', 'operating_expense', 'debit', 0],
            ['5500', 'Travel & Conveyance', 'expense', 'operating_expense', 'debit', 0],
            ['5600', 'Marketing & Advertising', 'expense', 'operating_expense', 'debit', 0],
            ['5700', 'Equipment & Supplies', 'expense', 'operating_expense', 'debit', 0],
            ['5800', 'Repairs & Maintenance', 'expense', 'operating_expense', 'debit', 0],
            ['5850', 'Bank Charges & Fees', 'expense', 'operating_expense', 'debit', 1],
            ['5900', 'General & Other Expenses', 'expense', 'operating_expense', 'debit', 1],
        ];
        $accIds = [];
        foreach ($coa as [$code, $name, $type, $sub, $nb, $sys]) {
            $accIds[$code] = Database::insert('chart_of_accounts', [
                'company_id'     => $companyId,
                'code'           => $code,
                'name'           => $name,
                'account_type'   => $type,
                'sub_type'       => $sub,
                'normal_balance' => $nb,
                'is_system'      => $sys,
                'is_active'      => 1,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
        }

        // Default Bank Account
        $bankId = Database::insert('bank_accounts', [
            'company_id'         => $companyId,
            'ledger_account_id'  => $accIds['1100'],
            'account_name'       => $bankName,
            'bank_name'          => $bankOrg,
            'account_number_enc' => Security::encrypt($accNo),
            'account_last4'      => substr($accNo, -4),
            'ifsc_swift'         => $ifsc,
            'branch'             => 'Corporate Branch',
            'account_type'       => 'current',
            'currency_code'      => 'INR',
            'opening_balance'    => 0,
            'current_balance'    => 0,
            'is_default'         => 1,
            'is_active'          => 1,
            'created_at'         => $now,
            'updated_at'         => $now,
        ]);

        // Expense Categories
        $expCats = [
            ['Office Rent', '5100'],
            ['Electricity', '5200'],
            ['Internet', '5300'],
            ['Salary', '5400'],
            ['Travel', '5500'],
            ['Marketing', '5600'],
            ['Equipment', '5700'],
            ['Maintenance', '5800'],
            ['Other', '5900'],
        ];
        foreach ($expCats as [$name, $code]) {
            Database::insert('expense_categories', [
                'company_id'        => $companyId,
                'name'              => $name,
                'ledger_account_id' => $accIds[$code],
                'is_active'         => 1,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
        }

        // Tax Categories & India GST Rates
        $gstCat = Database::insert('tax_categories', [
            'company_id'   => $companyId,
            'code'         => 'GST',
            'name'         => 'Goods and Services Tax (GST)',
            'jurisdiction' => 'India GST',
            'description'  => 'Configurable CGST / SGST / IGST tax slabs',
            'is_active'    => 1,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);

        $gstSlabs = [
            ['GST 0% (Exempt)', 'GST0', 0, 0],
            ['GST 5%', 'GST5', 5, 0],
            ['GST 12%', 'GST12', 12, 0],
            ['GST 18%', 'GST18', 18, 1],
            ['GST 28%', 'GST28', 28, 0],
        ];
        $taxIds = [];
        foreach ($gstSlabs as [$name, $code, $rate, $def]) {
            $half = $rate / 2;
            $taxIds[$code] = Database::insert('tax_rates', [
                'company_id'      => $companyId,
                'tax_category_id' => $gstCat,
                'name'            => $name,
                'code'            => $code,
                'rate'            => $rate,
                'cgst_rate'       => $half,
                'sgst_rate'       => $half,
                'igst_rate'       => $rate,
                'is_default'      => $def,
                'effective_from'  => '2017-07-01',
                'is_active'       => 1,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
        }

        // Default Company Settings
        $settings = [
            ['numbering', 'invoice_prefix', 'INV'],
            ['numbering', 'quotation_prefix', 'QTN'],
            ['numbering', 'payment_prefix', 'PAY'],
            ['tax', 'gst_enabled', '1'],
            ['tax', 'default_tax_rate', '18'],
            ['reminders', 'reminder_enabled', '1'],
            ['reminders', 'reminder_days', '7,3,0'],
            ['invoices', 'default_terms', 'Payment is due within 30 days from invoice date. Late payments may attract interest as per agreement.'],
        ];
        foreach ($settings as [$grp, $k, $v]) {
            Database::insert('company_settings', [
                'company_id'    => $companyId,
                'setting_group' => $grp,
                'setting_key'   => $k,
                'setting_value' => $v,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }

        return [
            'bank_id'     => $bankId,
            'bank_ledger' => $accIds['1100'],
            'gst12'       => $taxIds['GST12'],
            'gst18'       => $taxIds['GST18'],
        ];
    }
}
