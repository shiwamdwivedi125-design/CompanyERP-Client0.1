# Testing Documentation

## 1. Running Automated Tests
Execute the automated suite using an isolated in-memory database:
```bash
php artisan test
# or
php tests/run_tests.php
```

## 2. Covered Scenarios (41 Assertions)
- **Authentication & Security**: Bcrypt verification, RBAC permissions matrix (Sales vs Customer vs Super Admin), RFC 6238 TOTP 2FA verification, executable/double-extension upload rejection.
- **Invoice & GST Calculation**: Line subtotal, header discount allocation, CGST + SGST intra-state split, IGST inter-state calculation.
- **Partial Payment Reconciliation**: `₹10,000` invoice + `₹4,000` partial payment -> `paid_amount = 4000.00`, `outstanding_amount = 6000.00`, `status = partially_paid`, bank balance updated by `₹4,000.00`, overpayment blocked, final `₹6,000` settles to `paid`.
- **Quotation Conversion**: Preserves quotation as `converted` and blocks duplicate conversions.
- **Double-Entry Invariants**: Unbalanced journal entries rejected; closed accounting period posting rejected; reversal entries preserve original entries; every DB journal entry passes `total_debit = total_credit`.
- **Statutory Financial Reports**: Trial Balance balanced, P&L derived from posted revenue/expense accounts, Balance Sheet satisfies `Assets = Liabilities + Equity`.
- **Multi-Company Isolation**: Company 2 cannot bill a customer belonging to Company 1.
- **PDF & Reminders**: Pure-PHP PDF 1.4 header check and same-day duplicate reminder guard.
