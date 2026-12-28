# LedgerCore ERP — Custom ERP for Accounting Management

A production-ready, multi-company, double-entry **Accounting Management ERP** built with **PHP 8.3+**, **Oracle Database** as the primary data layer (with SQLite local dev and MySQL optional support), **RESTful API v1**, **Role-Based Access Control (6 roles, 41 permissions)**, **India-ready GST**, **pure-PHP PDF generation**, and a **responsive white/light-gray + dark-sidebar UI** with interactive Canvas financial charts.

---

## Key Capabilities
- **Double-Entry Accounting Engine**: Strict `Total Debits = Total Credits` enforcement using exact `bcmath` decimal arithmetic (`App\Support\Money`), immutable posted journal entries, controlled reversal entries, closed accounting period locks, Cash Book, Bank Book, General Ledger, and Trial Balance.
- **Complete Invoicing & Quotations**: Line-item billing, CGST+SGST / IGST tax calculation, draft editing, PDF export, print stylesheet, email delivery, duplication, partial/full payments, credit notes, and atomic quotation-to-invoice conversion (duplicate conversion prevented).
- **Purchases, Expenses & Income**: Vendor bills, debit notes, expense receipt uploads, permission-gated expense approval workflow, and automatic ledger posting.
- **Banking & Reconciliation**: AES-256 encrypted bank account storage with automatic masking (`XXXX XXXX 1234`), deposits, withdrawals, inter-bank transfers, bank charges, interest, CSV statement import, and reconciliation matching.
- **All 10 Statutory Financial Reports**: Profit & Loss, Balance Sheet (`Assets = Liabilities + Equity`), Cash Flow, Trial Balance, General Ledger, AR Aging, AP Aging, GST/Tax Summary, Income & Expense, and Bank Reconciliation — all exportable to **PDF**, **Excel/CSV**, and **Print**.
- **6 RBAC Roles & Customer Portal**: Super Admin, Business Admin, Accountant, Finance Staff, Sales Staff, and Customer (dedicated Customer Portal `/portal`).
- **Automated Payment Reminders & Notifications**: Duplicate-protected reminder scheduler (`php artisan reminders:send`) + internal role-targeted notifications.
- **Security & Audit Trail**: Bcrypt password hashing, CSRF tokens, prepared SQL statements, XSS output escaping, login rate limiting, optional RFC 6238 TOTP 2FA, secure non-webroot file uploads, and immutable audit logs with IP tracking.

---

## Quick Local Setup (Zero-Config SQLite Development)

1. **Requirements**: PHP 8.3+ with `bcmath`, `pdo`, `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`.
2. **Configure environment**:
   ```bash
   cp .env.example .env
   ```
   *(Default `.env` uses `DB_CONNECTION=sqlite` for instant local execution.)*
3. **Migrate & Seed**:
   ```bash
   php artisan migrate:fresh
   ```
4. **Start the ERP Server**:
   - **Windows**: Double-click `start.bat` or run:
     ```powershell
     php artisan serve 127.0.0.1:8000
     ```
   - **Linux/macOS**:
     ```bash
     ./start.sh
     ```
5. **Open in Browser**: `http://127.0.0.1:8000`

---

## Primary Oracle Database Setup
Oracle Database 12c / 19c / 21c / 23ai is the primary database target.
1. Run the master SQL*Plus installer in `database/oracle/`:
   ```bash
   sqlplus ledgercore/your_password@//localhost:1521/FREEPDB1 @database/oracle/install_oracle.sql
   ```
2. Update `.env`:
   ```env
   DB_CONNECTION=oracle
   ORACLE_HOST=127.0.0.1
   ORACLE_PORT=1521
   ORACLE_SERVICE_NAME=FREEPDB1
   ORACLE_USERNAME=ledgercore
   ORACLE_PASSWORD=your_strong_password
   ```
3. Seed initial data:
   ```bash
   php artisan db:seed
   ```
See [docs/ORACLE_SETUP.md](docs/ORACLE_SETUP.md) for full OCI8 / Yajra Laravel-OCI8 instructions.

---

## Local Demo Credentials (Development Only)
> **SECURITY WARNING**: Disable demo accounts (`DEMO_MODE=false`), remove demo users, and change all passwords before deploying to production!

Password for all demo accounts: `Password@123`

| Role | Email | Portal / Modules |
|---|---|---|
| **Super Admin** | `admin@ledgercore.local` | Full system, multi-company switch, settings, RBAC |
| **Business Admin** | `badmin@ledgercore.local` | Operations, approvals, staff, reports |
| **Accountant** | `accountant@ledgercore.local` | Invoices, expenses, tax, journal entries, reports |
| **Finance Staff** | `finance@ledgercore.local` | Bank accounts, payments, CSV import, reconciliation |
| **Sales Staff** | `sales@ledgercore.local` | Customers, quotations, draft invoices |
| **Customer** | `customer@ledgercore.local` | Dedicated Customer Portal (`/portal`) |

---

## Automated Tests
```bash
php artisan test
# or
php tests/run_tests.php
```

---

## Documentation Index
- [Architecture Overview](docs/ARCHITECTURE.md)
- [Oracle Database Setup Guide](docs/ORACLE_SETUP.md)
- [Production Deployment Guide](docs/DEPLOYMENT.md)
- [User Manual (All Roles)](docs/USER_MANUAL.md)
- [REST API v1 Documentation](docs/API_DOCUMENTATION.md)
- [Testing Guide](docs/TESTING.md)
- [Backup & Restore Procedures](docs/BACKUP_RESTORE.md)
- [Build & Delivery Tracker](PROJECT_PROGRESS.md)
