-- =============================================================================
-- LEDGERCORE ERP — SQLITE DEVELOPMENT / TESTING SCHEMA
-- Mirrors database/oracle/01_schema.sql + 02_constraints_indexes.sql 1:1
-- =============================================================================
PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS companies (
    id                  INTEGER PRIMARY KEY AUTOINCREMENT,
    name                TEXT NOT NULL,
    legal_name          TEXT,
    code                TEXT NOT NULL UNIQUE,
    email               TEXT,
    phone               TEXT,
    website             TEXT,
    address_line1       TEXT,
    address_line2       TEXT,
    city                TEXT,
    state               TEXT,
    state_code          TEXT,
    postal_code         TEXT,
    country             TEXT DEFAULT 'India',
    tax_number          TEXT,
    gstin               TEXT,
    pan_number          TEXT,
    currency_code       TEXT NOT NULL DEFAULT 'INR',
    currency_symbol     TEXT NOT NULL DEFAULT '₹',
    timezone            TEXT NOT NULL DEFAULT 'Asia/Kolkata',
    fiscal_year_start   INTEGER NOT NULL DEFAULT 4,
    logo_path           TEXT,
    is_active           INTEGER NOT NULL DEFAULT 1,
    created_at          TEXT DEFAULT (datetime('now')),
    updated_at          TEXT DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS company_settings (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id      INTEGER NOT NULL,
    setting_group   TEXT NOT NULL DEFAULT 'general',
    setting_key     TEXT NOT NULL,
    setting_value   TEXT,
    is_encrypted    INTEGER NOT NULL DEFAULT 0,
    created_at      TEXT DEFAULT (datetime('now')),
    updated_at      TEXT DEFAULT (datetime('now')),
    UNIQUE(company_id, setting_key),
    FOREIGN KEY(company_id) REFERENCES companies(id)
);

CREATE TABLE IF NOT EXISTS customers (
    id                  INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id          INTEGER NOT NULL,
    customer_code       TEXT NOT NULL,
    name                TEXT NOT NULL,
    company_name        TEXT,
    email               TEXT,
    phone               TEXT,
    address_line1       TEXT,
    address_line2       TEXT,
    city                TEXT,
    state               TEXT,
    state_code          TEXT,
    postal_code         TEXT,
    country             TEXT DEFAULT 'India',
    tax_number          TEXT,
    gstin               TEXT,
    category            TEXT DEFAULT 'Standard',
    opening_balance     NUMERIC NOT NULL DEFAULT 0,
    credit_limit        NUMERIC NOT NULL DEFAULT 0,
    payment_terms_days  INTEGER NOT NULL DEFAULT 30,
    status              TEXT NOT NULL DEFAULT 'active',
    notes               TEXT,
    archived_at         TEXT,
    created_at          TEXT DEFAULT (datetime('now')),
    updated_at          TEXT DEFAULT (datetime('now')),
    UNIQUE(company_id, customer_code),
    FOREIGN KEY(company_id) REFERENCES companies(id)
);

CREATE TABLE IF NOT EXISTS users (
    id                      INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id              INTEGER NOT NULL,
    customer_id             INTEGER,
    name                    TEXT NOT NULL,
    email                   TEXT NOT NULL UNIQUE,
    phone                   TEXT,
    password                TEXT NOT NULL,
    avatar_path             TEXT,
    status                  TEXT NOT NULL DEFAULT 'active',
    must_change_password    INTEGER NOT NULL DEFAULT 0,
    two_factor_enabled      INTEGER NOT NULL DEFAULT 0,
    two_factor_secret       TEXT,
    two_factor_recovery     TEXT,
    last_login_at           TEXT,
    last_login_ip           TEXT,
    email_verified_at       TEXT,
    remember_token          TEXT,
    created_at              TEXT DEFAULT (datetime('now')),
    updated_at              TEXT DEFAULT (datetime('now')),
    FOREIGN KEY(company_id) REFERENCES companies(id),
    FOREIGN KEY(customer_id) REFERENCES customers(id)
);

CREATE TABLE IF NOT EXISTS password_reset_tokens (
    email       TEXT PRIMARY KEY,
    token       TEXT NOT NULL,
    created_at  TEXT DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS roles (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    slug        TEXT NOT NULL UNIQUE,
    name        TEXT NOT NULL,
    description TEXT,
    is_system   INTEGER NOT NULL DEFAULT 0,
    created_at  TEXT DEFAULT (datetime('now')),
    updated_at  TEXT DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS permissions (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    slug        TEXT NOT NULL UNIQUE,
    module      TEXT NOT NULL,
    name        TEXT NOT NULL,
    description TEXT,
    created_at  TEXT DEFAULT (datetime('now')),
    updated_at  TEXT DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS role_permissions (
    role_id         INTEGER NOT NULL,
    permission_id   INTEGER NOT NULL,
    PRIMARY KEY(role_id, permission_id),
    FOREIGN KEY(role_id) REFERENCES roles(id) ON DELETE CASCADE,
    FOREIGN KEY(permission_id) REFERENCES permissions(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS user_roles (
    user_id     INTEGER NOT NULL,
    role_id     INTEGER NOT NULL,
    company_id  INTEGER NOT NULL,
    PRIMARY KEY(user_id, role_id, company_id),
    FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY(role_id) REFERENCES roles(id) ON DELETE CASCADE,
    FOREIGN KEY(company_id) REFERENCES companies(id)
);

CREATE TABLE IF NOT EXISTS vendors (
    id                  INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id          INTEGER NOT NULL,
    vendor_code         TEXT NOT NULL,
    name                TEXT NOT NULL,
    company_name        TEXT,
    email               TEXT,
    phone               TEXT,
    address_line1       TEXT,
    address_line2       TEXT,
    city                TEXT,
    state               TEXT,
    state_code          TEXT,
    postal_code         TEXT,
    country             TEXT DEFAULT 'India',
    tax_number          TEXT,
    gstin               TEXT,
    category            TEXT DEFAULT 'Supplier',
    opening_balance     NUMERIC NOT NULL DEFAULT 0,
    payment_terms_days  INTEGER NOT NULL DEFAULT 30,
    status              TEXT NOT NULL DEFAULT 'active',
    notes               TEXT,
    archived_at         TEXT,
    created_at          TEXT DEFAULT (datetime('now')),
    updated_at          TEXT DEFAULT (datetime('now')),
    UNIQUE(company_id, vendor_code),
    FOREIGN KEY(company_id) REFERENCES companies(id)
);

CREATE TABLE IF NOT EXISTS tax_categories (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id      INTEGER NOT NULL,
    code            TEXT NOT NULL,
    name            TEXT NOT NULL,
    jurisdiction    TEXT DEFAULT 'India GST',
    description     TEXT,
    is_active       INTEGER NOT NULL DEFAULT 1,
    created_at      TEXT DEFAULT (datetime('now')),
    updated_at      TEXT DEFAULT (datetime('now')),
    UNIQUE(company_id, code),
    FOREIGN KEY(company_id) REFERENCES companies(id)
);

CREATE TABLE IF NOT EXISTS tax_rates (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id      INTEGER NOT NULL,
    tax_category_id INTEGER NOT NULL,
    name            TEXT NOT NULL,
    code            TEXT NOT NULL,
    rate            NUMERIC NOT NULL DEFAULT 0,
    cgst_rate       NUMERIC NOT NULL DEFAULT 0,
    sgst_rate       NUMERIC NOT NULL DEFAULT 0,
    igst_rate       NUMERIC NOT NULL DEFAULT 0,
    is_compound     INTEGER NOT NULL DEFAULT 0,
    is_default      INTEGER NOT NULL DEFAULT 0,
    effective_from  TEXT,
    effective_to    TEXT,
    is_active       INTEGER NOT NULL DEFAULT 1,
    created_at      TEXT DEFAULT (datetime('now')),
    updated_at      TEXT DEFAULT (datetime('now')),
    UNIQUE(company_id, code),
    FOREIGN KEY(company_id) REFERENCES companies(id),
    FOREIGN KEY(tax_category_id) REFERENCES tax_categories(id)
);

CREATE TABLE IF NOT EXISTS products_services (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id      INTEGER NOT NULL,
    sku             TEXT,
    name            TEXT NOT NULL,
    item_type       TEXT NOT NULL DEFAULT 'service',
    description     TEXT,
    hsn_sac_code    TEXT,
    unit            TEXT DEFAULT 'Nos',
    unit_price      NUMERIC NOT NULL DEFAULT 0,
    cost_price      NUMERIC NOT NULL DEFAULT 0,
    tax_rate_id     INTEGER,
    is_active       INTEGER NOT NULL DEFAULT 1,
    created_at      TEXT DEFAULT (datetime('now')),
    updated_at      TEXT DEFAULT (datetime('now')),
    FOREIGN KEY(company_id) REFERENCES companies(id),
    FOREIGN KEY(tax_rate_id) REFERENCES tax_rates(id)
);

CREATE TABLE IF NOT EXISTS chart_of_accounts (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id      INTEGER NOT NULL,
    parent_id       INTEGER,
    code            TEXT NOT NULL,
    name            TEXT NOT NULL,
    account_type    TEXT NOT NULL CHECK(account_type IN ('asset','liability','equity','revenue','expense')),
    sub_type        TEXT,
    normal_balance  TEXT NOT NULL CHECK(normal_balance IN ('debit','credit')),
    description     TEXT,
    is_system       INTEGER NOT NULL DEFAULT 0,
    is_active       INTEGER NOT NULL DEFAULT 1,
    created_at      TEXT DEFAULT (datetime('now')),
    updated_at      TEXT DEFAULT (datetime('now')),
    UNIQUE(company_id, code),
    FOREIGN KEY(company_id) REFERENCES companies(id),
    FOREIGN KEY(parent_id) REFERENCES chart_of_accounts(id)
);

CREATE TABLE IF NOT EXISTS accounting_periods (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id  INTEGER NOT NULL,
    name        TEXT NOT NULL,
    start_date  TEXT NOT NULL,
    end_date    TEXT NOT NULL,
    status      TEXT NOT NULL DEFAULT 'open',
    closed_by   INTEGER,
    closed_at   TEXT,
    notes       TEXT,
    created_at  TEXT DEFAULT (datetime('now')),
    updated_at  TEXT DEFAULT (datetime('now')),
    FOREIGN KEY(company_id) REFERENCES companies(id)
);

CREATE TABLE IF NOT EXISTS journal_entries (
    id                  INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id          INTEGER NOT NULL,
    period_id           INTEGER,
    entry_number        TEXT NOT NULL,
    entry_date          TEXT NOT NULL,
    reference_type      TEXT,
    reference_id        INTEGER,
    description         TEXT NOT NULL,
    total_debit         NUMERIC NOT NULL DEFAULT 0,
    total_credit        NUMERIC NOT NULL DEFAULT 0,
    status              TEXT NOT NULL DEFAULT 'posted',
    is_reversal         INTEGER NOT NULL DEFAULT 0,
    reversed_entry_id   INTEGER,
    created_by          INTEGER,
    posted_by           INTEGER,
    posted_at           TEXT,
    created_at          TEXT DEFAULT (datetime('now')),
    updated_at          TEXT DEFAULT (datetime('now')),
    UNIQUE(company_id, entry_number),
    CHECK(status <> 'posted' OR round(total_debit, 2) = round(total_credit, 2)),
    FOREIGN KEY(company_id) REFERENCES companies(id),
    FOREIGN KEY(period_id) REFERENCES accounting_periods(id),
    FOREIGN KEY(reversed_entry_id) REFERENCES journal_entries(id)
);

CREATE TABLE IF NOT EXISTS journal_entry_lines (
    id                  INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id          INTEGER NOT NULL,
    journal_entry_id    INTEGER NOT NULL,
    account_id          INTEGER NOT NULL,
    description         TEXT,
    debit               NUMERIC NOT NULL DEFAULT 0 CHECK(debit >= 0),
    credit              NUMERIC NOT NULL DEFAULT 0 CHECK(credit >= 0),
    customer_id         INTEGER,
    vendor_id           INTEGER,
    created_at          TEXT DEFAULT (datetime('now')),
    updated_at          TEXT DEFAULT (datetime('now')),
    CHECK(NOT (debit > 0 AND credit > 0)),
    FOREIGN KEY(company_id) REFERENCES companies(id),
    FOREIGN KEY(journal_entry_id) REFERENCES journal_entries(id),
    FOREIGN KEY(account_id) REFERENCES chart_of_accounts(id)
);

CREATE TABLE IF NOT EXISTS quotations (
    id                      INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id              INTEGER NOT NULL,
    customer_id             INTEGER NOT NULL,
    quotation_number        TEXT NOT NULL,
    quotation_date          TEXT NOT NULL,
    valid_until             TEXT NOT NULL,
    currency_code           TEXT NOT NULL DEFAULT 'INR',
    place_of_supply         TEXT,
    is_interstate           INTEGER NOT NULL DEFAULT 0,
    subtotal                NUMERIC NOT NULL DEFAULT 0,
    discount_amount         NUMERIC NOT NULL DEFAULT 0,
    taxable_amount          NUMERIC NOT NULL DEFAULT 0,
    tax_amount              NUMERIC NOT NULL DEFAULT 0,
    cgst_amount             NUMERIC NOT NULL DEFAULT 0,
    sgst_amount             NUMERIC NOT NULL DEFAULT 0,
    igst_amount             NUMERIC NOT NULL DEFAULT 0,
    grand_total             NUMERIC NOT NULL DEFAULT 0,
    status                  TEXT NOT NULL DEFAULT 'draft',
    converted_invoice_id    INTEGER,
    notes                   TEXT,
    terms                   TEXT,
    created_by              INTEGER,
    sent_at                 TEXT,
    accepted_at             TEXT,
    rejected_at             TEXT,
    created_at              TEXT DEFAULT (datetime('now')),
    updated_at              TEXT DEFAULT (datetime('now')),
    UNIQUE(company_id, quotation_number),
    FOREIGN KEY(company_id) REFERENCES companies(id),
    FOREIGN KEY(customer_id) REFERENCES customers(id)
);

CREATE TABLE IF NOT EXISTS quotation_items (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    quotation_id    INTEGER NOT NULL,
    product_id      INTEGER,
    description     TEXT NOT NULL,
    hsn_sac_code    TEXT,
    quantity        NUMERIC NOT NULL DEFAULT 1,
    unit_price      NUMERIC NOT NULL DEFAULT 0,
    discount_amount NUMERIC NOT NULL DEFAULT 0,
    tax_rate_id     INTEGER,
    tax_rate        NUMERIC NOT NULL DEFAULT 0,
    tax_amount      NUMERIC NOT NULL DEFAULT 0,
    cgst_amount     NUMERIC NOT NULL DEFAULT 0,
    sgst_amount     NUMERIC NOT NULL DEFAULT 0,
    igst_amount     NUMERIC NOT NULL DEFAULT 0,
    line_total      NUMERIC NOT NULL DEFAULT 0,
    sort_order      INTEGER NOT NULL DEFAULT 0,
    created_at      TEXT DEFAULT (datetime('now')),
    updated_at      TEXT DEFAULT (datetime('now')),
    FOREIGN KEY(quotation_id) REFERENCES quotations(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS invoices (
    id                  INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id          INTEGER NOT NULL,
    customer_id         INTEGER NOT NULL,
    quotation_id        INTEGER,
    journal_entry_id    INTEGER,
    invoice_number      TEXT NOT NULL,
    invoice_date        TEXT NOT NULL,
    due_date            TEXT NOT NULL,
    currency_code       TEXT NOT NULL DEFAULT 'INR',
    place_of_supply     TEXT,
    is_interstate       INTEGER NOT NULL DEFAULT 0,
    subtotal            NUMERIC NOT NULL DEFAULT 0,
    discount_amount     NUMERIC NOT NULL DEFAULT 0,
    taxable_amount      NUMERIC NOT NULL DEFAULT 0,
    tax_amount          NUMERIC NOT NULL DEFAULT 0,
    cgst_amount         NUMERIC NOT NULL DEFAULT 0,
    sgst_amount         NUMERIC NOT NULL DEFAULT 0,
    igst_amount         NUMERIC NOT NULL DEFAULT 0,
    grand_total         NUMERIC NOT NULL DEFAULT 0,
    paid_amount         NUMERIC NOT NULL DEFAULT 0 CHECK(paid_amount >= 0),
    credit_amount       NUMERIC NOT NULL DEFAULT 0 CHECK(credit_amount >= 0),
    outstanding_amount  NUMERIC NOT NULL DEFAULT 0 CHECK(outstanding_amount >= 0),
    status              TEXT NOT NULL DEFAULT 'draft',
    notes               TEXT,
    terms               TEXT,
    created_by          INTEGER,
    posted_at           TEXT,
    sent_at             TEXT,
    cancelled_at        TEXT,
    cancel_reason       TEXT,
    created_at          TEXT DEFAULT (datetime('now')),
    updated_at          TEXT DEFAULT (datetime('now')),
    UNIQUE(company_id, invoice_number),
    FOREIGN KEY(company_id) REFERENCES companies(id),
    FOREIGN KEY(customer_id) REFERENCES customers(id),
    FOREIGN KEY(quotation_id) REFERENCES quotations(id),
    FOREIGN KEY(journal_entry_id) REFERENCES journal_entries(id)
);

CREATE TABLE IF NOT EXISTS invoice_items (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    invoice_id      INTEGER NOT NULL,
    product_id      INTEGER,
    description     TEXT NOT NULL,
    hsn_sac_code    TEXT,
    quantity        NUMERIC NOT NULL DEFAULT 1,
    unit_price      NUMERIC NOT NULL DEFAULT 0,
    discount_amount NUMERIC NOT NULL DEFAULT 0,
    tax_rate_id     INTEGER,
    tax_rate        NUMERIC NOT NULL DEFAULT 0,
    tax_amount      NUMERIC NOT NULL DEFAULT 0,
    cgst_amount     NUMERIC NOT NULL DEFAULT 0,
    sgst_amount     NUMERIC NOT NULL DEFAULT 0,
    igst_amount     NUMERIC NOT NULL DEFAULT 0,
    line_total      NUMERIC NOT NULL DEFAULT 0,
    sort_order      INTEGER NOT NULL DEFAULT 0,
    created_at      TEXT DEFAULT (datetime('now')),
    updated_at      TEXT DEFAULT (datetime('now')),
    FOREIGN KEY(invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS credit_notes (
    id                  INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id          INTEGER NOT NULL,
    customer_id         INTEGER NOT NULL,
    invoice_id          INTEGER,
    journal_entry_id    INTEGER,
    note_number         TEXT NOT NULL,
    note_date           TEXT NOT NULL,
    reason              TEXT,
    subtotal            NUMERIC NOT NULL DEFAULT 0,
    tax_amount          NUMERIC NOT NULL DEFAULT 0,
    cgst_amount         NUMERIC NOT NULL DEFAULT 0,
    sgst_amount         NUMERIC NOT NULL DEFAULT 0,
    igst_amount         NUMERIC NOT NULL DEFAULT 0,
    total_amount        NUMERIC NOT NULL DEFAULT 0,
    status              TEXT NOT NULL DEFAULT 'posted',
    created_by          INTEGER,
    created_at          TEXT DEFAULT (datetime('now')),
    updated_at          TEXT DEFAULT (datetime('now')),
    UNIQUE(company_id, note_number),
    FOREIGN KEY(company_id) REFERENCES companies(id),
    FOREIGN KEY(customer_id) REFERENCES customers(id),
    FOREIGN KEY(invoice_id) REFERENCES invoices(id)
);

CREATE TABLE IF NOT EXISTS purchases (
    id                  INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id          INTEGER NOT NULL,
    vendor_id           INTEGER NOT NULL,
    journal_entry_id    INTEGER,
    purchase_number     TEXT NOT NULL,
    vendor_inv_number   TEXT,
    purchase_date       TEXT NOT NULL,
    due_date            TEXT NOT NULL,
    currency_code       TEXT NOT NULL DEFAULT 'INR',
    is_interstate       INTEGER NOT NULL DEFAULT 0,
    subtotal            NUMERIC NOT NULL DEFAULT 0,
    discount_amount     NUMERIC NOT NULL DEFAULT 0,
    taxable_amount      NUMERIC NOT NULL DEFAULT 0,
    tax_amount          NUMERIC NOT NULL DEFAULT 0,
    cgst_amount         NUMERIC NOT NULL DEFAULT 0,
    sgst_amount         NUMERIC NOT NULL DEFAULT 0,
    igst_amount         NUMERIC NOT NULL DEFAULT 0,
    grand_total         NUMERIC NOT NULL DEFAULT 0,
    paid_amount         NUMERIC NOT NULL DEFAULT 0 CHECK(paid_amount >= 0),
    debit_note_amount   NUMERIC NOT NULL DEFAULT 0 CHECK(debit_note_amount >= 0),
    outstanding_amount  NUMERIC NOT NULL DEFAULT 0 CHECK(outstanding_amount >= 0),
    status              TEXT NOT NULL DEFAULT 'draft',
    notes               TEXT,
    created_by          INTEGER,
    posted_at           TEXT,
    created_at          TEXT DEFAULT (datetime('now')),
    updated_at          TEXT DEFAULT (datetime('now')),
    UNIQUE(company_id, purchase_number),
    FOREIGN KEY(company_id) REFERENCES companies(id),
    FOREIGN KEY(vendor_id) REFERENCES vendors(id),
    FOREIGN KEY(journal_entry_id) REFERENCES journal_entries(id)
);

CREATE TABLE IF NOT EXISTS purchase_items (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    purchase_id     INTEGER NOT NULL,
    product_id      INTEGER,
    description     TEXT NOT NULL,
    hsn_sac_code    TEXT,
    quantity        NUMERIC NOT NULL DEFAULT 1,
    unit_price      NUMERIC NOT NULL DEFAULT 0,
    discount_amount NUMERIC NOT NULL DEFAULT 0,
    tax_rate_id     INTEGER,
    tax_rate        NUMERIC NOT NULL DEFAULT 0,
    tax_amount      NUMERIC NOT NULL DEFAULT 0,
    cgst_amount     NUMERIC NOT NULL DEFAULT 0,
    sgst_amount     NUMERIC NOT NULL DEFAULT 0,
    igst_amount     NUMERIC NOT NULL DEFAULT 0,
    line_total      NUMERIC NOT NULL DEFAULT 0,
    sort_order      INTEGER NOT NULL DEFAULT 0,
    created_at      TEXT DEFAULT (datetime('now')),
    updated_at      TEXT DEFAULT (datetime('now')),
    FOREIGN KEY(purchase_id) REFERENCES purchases(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS debit_notes (
    id                  INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id          INTEGER NOT NULL,
    vendor_id           INTEGER NOT NULL,
    purchase_id         INTEGER,
    journal_entry_id    INTEGER,
    note_number         TEXT NOT NULL,
    note_date           TEXT NOT NULL,
    reason              TEXT,
    subtotal            NUMERIC NOT NULL DEFAULT 0,
    tax_amount          NUMERIC NOT NULL DEFAULT 0,
    cgst_amount         NUMERIC NOT NULL DEFAULT 0,
    sgst_amount         NUMERIC NOT NULL DEFAULT 0,
    igst_amount         NUMERIC NOT NULL DEFAULT 0,
    total_amount        NUMERIC NOT NULL DEFAULT 0,
    status              TEXT NOT NULL DEFAULT 'posted',
    created_by          INTEGER,
    created_at          TEXT DEFAULT (datetime('now')),
    updated_at          TEXT DEFAULT (datetime('now')),
    UNIQUE(company_id, note_number),
    FOREIGN KEY(company_id) REFERENCES companies(id),
    FOREIGN KEY(vendor_id) REFERENCES vendors(id),
    FOREIGN KEY(purchase_id) REFERENCES purchases(id)
);

CREATE TABLE IF NOT EXISTS bank_accounts (
    id                  INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id          INTEGER NOT NULL,
    ledger_account_id   INTEGER NOT NULL,
    account_name        TEXT NOT NULL,
    bank_name           TEXT NOT NULL,
    account_number_enc  TEXT,
    account_last4       TEXT,
    ifsc_swift          TEXT,
    branch              TEXT,
    account_type        TEXT NOT NULL DEFAULT 'current',
    currency_code       TEXT NOT NULL DEFAULT 'INR',
    opening_balance     NUMERIC NOT NULL DEFAULT 0,
    current_balance     NUMERIC NOT NULL DEFAULT 0,
    is_default          INTEGER NOT NULL DEFAULT 0,
    is_active           INTEGER NOT NULL DEFAULT 1,
    created_at          TEXT DEFAULT (datetime('now')),
    updated_at          TEXT DEFAULT (datetime('now')),
    FOREIGN KEY(company_id) REFERENCES companies(id),
    FOREIGN KEY(ledger_account_id) REFERENCES chart_of_accounts(id)
);

CREATE TABLE IF NOT EXISTS payments (
    id                  INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id          INTEGER NOT NULL,
    payment_number      TEXT NOT NULL,
    payment_type        TEXT NOT NULL,
    customer_id         INTEGER,
    vendor_id           INTEGER,
    invoice_id          INTEGER,
    purchase_id         INTEGER,
    bank_account_id     INTEGER,
    journal_entry_id    INTEGER,
    payment_date        TEXT NOT NULL,
    amount              NUMERIC NOT NULL CHECK(amount > 0),
    payment_method      TEXT NOT NULL,
    reference_number    TEXT,
    transaction_id      TEXT,
    gateway_name        TEXT,
    gateway_verified    INTEGER NOT NULL DEFAULT 0,
    status              TEXT NOT NULL DEFAULT 'completed',
    notes               TEXT,
    created_by          INTEGER,
    refunded_at         TEXT,
    created_at          TEXT DEFAULT (datetime('now')),
    updated_at          TEXT DEFAULT (datetime('now')),
    UNIQUE(company_id, payment_number),
    FOREIGN KEY(company_id) REFERENCES companies(id),
    FOREIGN KEY(customer_id) REFERENCES customers(id),
    FOREIGN KEY(vendor_id) REFERENCES vendors(id),
    FOREIGN KEY(invoice_id) REFERENCES invoices(id),
    FOREIGN KEY(purchase_id) REFERENCES purchases(id),
    FOREIGN KEY(bank_account_id) REFERENCES bank_accounts(id)
);

CREATE TABLE IF NOT EXISTS payment_allocations (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id      INTEGER NOT NULL,
    payment_id      INTEGER NOT NULL,
    invoice_id      INTEGER,
    purchase_id     INTEGER,
    allocated_amt   NUMERIC NOT NULL,
    created_at      TEXT DEFAULT (datetime('now')),
    updated_at      TEXT DEFAULT (datetime('now')),
    FOREIGN KEY(company_id) REFERENCES companies(id),
    FOREIGN KEY(payment_id) REFERENCES payments(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS expense_categories (
    id                  INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id          INTEGER NOT NULL,
    name                TEXT NOT NULL,
    ledger_account_id   INTEGER,
    description         TEXT,
    is_active           INTEGER NOT NULL DEFAULT 1,
    created_at          TEXT DEFAULT (datetime('now')),
    updated_at          TEXT DEFAULT (datetime('now')),
    FOREIGN KEY(company_id) REFERENCES companies(id)
);

CREATE TABLE IF NOT EXISTS expenses (
    id                  INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id          INTEGER NOT NULL,
    expense_number      TEXT NOT NULL,
    category_id         INTEGER NOT NULL,
    vendor_id           INTEGER,
    bank_account_id     INTEGER,
    tax_rate_id         INTEGER,
    journal_entry_id    INTEGER,
    expense_date        TEXT NOT NULL,
    description         TEXT NOT NULL,
    amount              NUMERIC NOT NULL CHECK(amount > 0),
    tax_amount          NUMERIC NOT NULL DEFAULT 0,
    total_amount        NUMERIC NOT NULL,
    payment_method      TEXT NOT NULL DEFAULT 'bank_transfer',
    reference_number    TEXT,
    status              TEXT NOT NULL DEFAULT 'pending',
    receipt_path        TEXT,
    approved_by         INTEGER,
    approved_at         TEXT,
    rejected_reason     TEXT,
    notes               TEXT,
    created_by          INTEGER,
    created_at          TEXT DEFAULT (datetime('now')),
    updated_at          TEXT DEFAULT (datetime('now')),
    UNIQUE(company_id, expense_number),
    FOREIGN KEY(company_id) REFERENCES companies(id),
    FOREIGN KEY(category_id) REFERENCES expense_categories(id)
);

CREATE TABLE IF NOT EXISTS incomes (
    id                  INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id          INTEGER NOT NULL,
    income_number       TEXT NOT NULL,
    category            TEXT NOT NULL,
    customer_id         INTEGER,
    bank_account_id     INTEGER,
    ledger_account_id   INTEGER,
    tax_rate_id         INTEGER,
    journal_entry_id    INTEGER,
    income_date         TEXT NOT NULL,
    description         TEXT NOT NULL,
    amount              NUMERIC NOT NULL CHECK(amount > 0),
    tax_amount          NUMERIC NOT NULL DEFAULT 0,
    total_amount        NUMERIC NOT NULL,
    payment_method      TEXT NOT NULL DEFAULT 'bank_transfer',
    reference_number    TEXT,
    document_path       TEXT,
    status              TEXT NOT NULL DEFAULT 'posted',
    notes               TEXT,
    created_by          INTEGER,
    created_at          TEXT DEFAULT (datetime('now')),
    updated_at          TEXT DEFAULT (datetime('now')),
    UNIQUE(company_id, income_number),
    FOREIGN KEY(company_id) REFERENCES companies(id)
);

CREATE TABLE IF NOT EXISTS bank_transactions (
    id                  INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id          INTEGER NOT NULL,
    bank_account_id     INTEGER NOT NULL,
    counter_bank_id     INTEGER,
    journal_entry_id    INTEGER,
    payment_id          INTEGER,
    txn_date            TEXT NOT NULL,
    txn_type            TEXT NOT NULL,
    direction           TEXT NOT NULL,
    amount              NUMERIC NOT NULL CHECK(amount > 0),
    balance_after       NUMERIC,
    reference_number    TEXT,
    description         TEXT NOT NULL,
    source              TEXT NOT NULL DEFAULT 'manual',
    is_reconciled       INTEGER NOT NULL DEFAULT 0,
    reconciliation_id   INTEGER,
    reconciled_at       TEXT,
    created_by          INTEGER,
    created_at          TEXT DEFAULT (datetime('now')),
    updated_at          TEXT DEFAULT (datetime('now')),
    FOREIGN KEY(company_id) REFERENCES companies(id),
    FOREIGN KEY(bank_account_id) REFERENCES bank_accounts(id)
);

CREATE TABLE IF NOT EXISTS bank_reconciliations (
    id                  INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id          INTEGER NOT NULL,
    bank_account_id     INTEGER NOT NULL,
    statement_date      TEXT NOT NULL,
    opening_balance     NUMERIC NOT NULL DEFAULT 0,
    statement_balance   NUMERIC NOT NULL,
    book_balance        NUMERIC NOT NULL,
    difference          NUMERIC NOT NULL DEFAULT 0,
    matched_count       INTEGER NOT NULL DEFAULT 0,
    status              TEXT NOT NULL DEFAULT 'completed',
    notes               TEXT,
    reconciled_by       INTEGER,
    created_at          TEXT DEFAULT (datetime('now')),
    updated_at          TEXT DEFAULT (datetime('now')),
    FOREIGN KEY(company_id) REFERENCES companies(id),
    FOREIGN KEY(bank_account_id) REFERENCES bank_accounts(id)
);

CREATE TABLE IF NOT EXISTS tax_records (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id      INTEGER NOT NULL,
    tax_rate_id     INTEGER,
    source_type     TEXT NOT NULL,
    source_id       INTEGER NOT NULL,
    tax_date        TEXT NOT NULL,
    direction       TEXT NOT NULL,
    taxable_amount  NUMERIC NOT NULL DEFAULT 0,
    cgst_amount     NUMERIC NOT NULL DEFAULT 0,
    sgst_amount     NUMERIC NOT NULL DEFAULT 0,
    igst_amount     NUMERIC NOT NULL DEFAULT 0,
    total_tax       NUMERIC NOT NULL DEFAULT 0,
    hsn_sac_code    TEXT,
    created_at      TEXT DEFAULT (datetime('now')),
    updated_at      TEXT DEFAULT (datetime('now')),
    FOREIGN KEY(company_id) REFERENCES companies(id)
);

CREATE TABLE IF NOT EXISTS notifications (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id  INTEGER NOT NULL,
    user_id     INTEGER,
    role_slug   TEXT,
    type        TEXT NOT NULL,
    title       TEXT NOT NULL,
    message     TEXT NOT NULL,
    link_url    TEXT,
    is_read     INTEGER NOT NULL DEFAULT 0,
    read_at     TEXT,
    created_at  TEXT DEFAULT (datetime('now')),
    updated_at  TEXT DEFAULT (datetime('now')),
    FOREIGN KEY(company_id) REFERENCES companies(id)
);

CREATE TABLE IF NOT EXISTS reminders (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id      INTEGER NOT NULL,
    invoice_id      INTEGER NOT NULL,
    reminder_type   TEXT NOT NULL,
    reminder_key    TEXT NOT NULL,
    scheduled_date  TEXT NOT NULL,
    sent_to         TEXT,
    channel         TEXT NOT NULL DEFAULT 'email',
    status          TEXT NOT NULL DEFAULT 'sent',
    error_message   TEXT,
    sent_at         TEXT,
    created_at      TEXT DEFAULT (datetime('now')),
    updated_at      TEXT DEFAULT (datetime('now')),
    UNIQUE(company_id, reminder_key),
    FOREIGN KEY(company_id) REFERENCES companies(id),
    FOREIGN KEY(invoice_id) REFERENCES invoices(id)
);

CREATE TABLE IF NOT EXISTS attachments (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id      INTEGER NOT NULL,
    attachable_type TEXT NOT NULL,
    attachable_id   INTEGER NOT NULL,
    original_name   TEXT NOT NULL,
    stored_path     TEXT NOT NULL,
    mime_type       TEXT NOT NULL,
    file_size       INTEGER NOT NULL,
    uploaded_by     INTEGER,
    created_at      TEXT DEFAULT (datetime('now')),
    updated_at      TEXT DEFAULT (datetime('now')),
    FOREIGN KEY(company_id) REFERENCES companies(id)
);

CREATE TABLE IF NOT EXISTS audit_logs (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id      INTEGER,
    user_id         INTEGER,
    event           TEXT NOT NULL,
    auditable_type  TEXT,
    auditable_id    INTEGER,
    description     TEXT,
    old_values      TEXT,
    new_values      TEXT,
    ip_address      TEXT,
    user_agent      TEXT,
    created_at      TEXT DEFAULT (datetime('now'))
);

CREATE INDEX IF NOT EXISTS ix_inv_co_status_dt ON invoices(company_id, status, due_date);
CREATE INDEX IF NOT EXISTS ix_inv_cust ON invoices(company_id, customer_id);
CREATE INDEX IF NOT EXISTS ix_quot_co_status ON quotations(company_id, status);
CREATE INDEX IF NOT EXISTS ix_pur_co_status_dt ON purchases(company_id, status, due_date);
CREATE INDEX IF NOT EXISTS ix_pay_co_dt ON payments(company_id, payment_date);
CREATE INDEX IF NOT EXISTS ix_exp_co_dt ON expenses(company_id, expense_date, status);
CREATE INDEX IF NOT EXISTS ix_inc_co_dt ON incomes(company_id, income_date);
CREATE INDEX IF NOT EXISTS ix_je_co_dt ON journal_entries(company_id, entry_date, status);
CREATE INDEX IF NOT EXISTS ix_jel_acc ON journal_entry_lines(company_id, account_id);
CREATE INDEX IF NOT EXISTS ix_jel_je ON journal_entry_lines(journal_entry_id);
CREATE INDEX IF NOT EXISTS ix_btx_ba_dt ON bank_transactions(bank_account_id, txn_date);
CREATE INDEX IF NOT EXISTS ix_trec_co_dt ON tax_records(company_id, tax_date, direction);
CREATE INDEX IF NOT EXISTS ix_aud_co_dt ON audit_logs(company_id, created_at);
CREATE INDEX IF NOT EXISTS ix_not_usr_read ON notifications(company_id, user_id, is_read);
