# Project Architecture — LedgerCore ERP

## 1. Layered MVC & Service Architecture
LedgerCore ERP separates HTTP transport, authorization, exact monetary domain logic, and persistence cleanly:

```
public/index.php        ── Front controller & static asset guard
routes/web.php          ── 19 ERP modules + Customer Portal + Auth routes
routes/api.php          ── Versioned REST API (/api/v1/*)
app/Middleware/         ── AuthMiddleware, GuestMiddleware, CsrfMiddleware, PermissionMiddleware
app/Controllers/        ── 24 thin controllers handling input validation & responses
app/Services/           ── Authoritative business logic & double-entry bookkeeping
app/Support/            ── Money (bcmath), Security (AES-256-CBC + masking), Totp (2FA), Helpers
app/Core/               ── Application, Router, Database (OCI/SQLite/MySQL), Session, Mailer, AuditLogger
resources/views/        ── Responsive layouts, partials, module views, print stylesheets
database/oracle/        ── Primary Oracle 12c+/19c/21c/23ai DDL, constraints, PL/SQL triggers & views
```

## 2. Exact Decimal Monetary Design
- Frontend JavaScript (`public/assets/js/erp.js`) only renders live preview estimates.
- **All authoritative calculations** (`InvoiceService::calculateLines`, `AccountingService`, `PaymentService`, `ReportService`) execute on the PHP backend via `App\Support\Money` using `bcmath` at scale 2–8 with deterministic half-up rounding.
- Intra-state GST splits `CGST + SGST` absorb odd-paisa rounding cleanly (`SGST = Tax - CGST`) so line totals always balance to the exact paisa.

## 3. Double-Entry Ledger Guarantees
Every posted transaction generates a balanced journal entry inside `Database::transaction()`:
- **Sales Invoice**: Dr `1200 Accounts Receivable` | Cr `4000 Sales Revenue`, Cr `2210/2220/2230 Output GST`
- **Customer Payment**: Dr `1000 Cash` / `1100 Bank` | Cr `1200 Accounts Receivable`
- **Purchase Bill**: Dr `5000 Purchases/COGS`, Dr `1310/1320/1330 Input GST` | Cr `2000 Accounts Payable`
- **Vendor Payment**: Dr `2000 Accounts Payable` | Cr `1000 Cash` / `1100 Bank`
- **Expense Approved**: Dr `5100–5900 Expense Account`, Dr `1300 Input Tax` | Cr `1100 Bank`
- **Credit Note**: Dr `4100 Sales Returns`, Dr `Output GST` | Cr `1200 Accounts Receivable`
- **Debit Note**: Dr `2000 Accounts Payable` | Cr `5050 Purchase Returns`, Cr `1300 Input Tax`

Posted journal entries are immutable. Corrections create an explicit **Reversal Journal Entry** (`is_reversal = 1`, `reversed_entry_id`) and mark the original entry `reversed`.

## 4. Multi-Company Isolation
Every operational table includes `company_id` with foreign key constraints and composite indexes. Controllers resolve `current_company_id()` from the authenticated session, and services validate that customers, vendors, bank accounts, tax rates, and chart-of-accounts records belong strictly to the active `company_id`.
