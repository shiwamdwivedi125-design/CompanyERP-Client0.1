# LedgerCore ERP — User Manual

## Role Workflows
1. **Super Admin**: Full access across all companies (top-bar company switcher), Settings (`/settings`), User Management & Role Permissions (`/users`), Audit Logs (`/audit-logs`).
2. **Business Admin**: Monitors KPIs & Charts on `/dashboard`, approves pending Expenses (`/expenses`), reviews Financial Reports (`/reports`) and Quotations (`/quotations`).
3. **Accountant**: Creates/posts Invoices (`/invoices`), records Income (`/incomes`), approves Expenses (`/expenses`), manages Tax Rules (`/tax`), Chart of Accounts (`/chart-of-accounts`), manual Journal Entries & Period Closing (`/accounting`).
4. **Finance Staff**: Manages Bank Accounts (`/bank-accounts`), records Customer/Vendor Payments (`/payments`), logs Bank Transfers/Charges (`/transactions`), imports CSV bank statements and completes Bank Reconciliations (`/transactions/reconciliations`).
5. **Sales Staff**: Manages Customers (`/customers`), creates Quotations (`/quotations`), converts accepted Quotations to draft Invoices, tracks Invoice statuses & dispatches payment reminders.
6. **Customer**: Signs into the Customer Portal (`/portal`) to view own Invoices, download PDFs, inspect Quotations, and review Payment History.

## Key Accounting Rules
- **Invoices**: Draft invoices can be edited freely. Posting an invoice locks line totals and creates a balanced Journal Entry. To adjust a posted invoice, issue a **Credit Note** (`/sales`) or use **Cancel & Reverse** (only when unpaid).
- **Partial Payments**: Open any posted invoice and use **Record Payment** to pay part of the balance; status changes automatically to `Partially Paid` until `Outstanding Amount == 0.00`.
- **Double-Entry**: Every journal entry requires `Total Debits === Total Credits` and an open accounting period. Posted entries cannot be deleted; use **Reverse Journal Entry**.
