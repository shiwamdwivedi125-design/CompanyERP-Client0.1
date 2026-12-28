-- =============================================================================
-- LEDGERCORE ERP — ORACLE CONSTRAINTS, FOREIGN KEYS & INDEXES
-- File: 02_constraints_indexes.sql
-- =============================================================================

-- UNIQUE CONSTRAINTS
ALTER TABLE companies ADD CONSTRAINT uq_companies_code UNIQUE (code);
ALTER TABLE company_settings ADD CONSTRAINT uq_comp_set_key UNIQUE (company_id, setting_key);
ALTER TABLE users ADD CONSTRAINT uq_users_email UNIQUE (email);
ALTER TABLE roles ADD CONSTRAINT uq_roles_slug UNIQUE (slug);
ALTER TABLE permissions ADD CONSTRAINT uq_perms_slug UNIQUE (slug);
ALTER TABLE customers ADD CONSTRAINT uq_cust_co_code UNIQUE (company_id, customer_code);
ALTER TABLE vendors ADD CONSTRAINT uq_vend_co_code UNIQUE (company_id, vendor_code);
ALTER TABLE chart_of_accounts ADD CONSTRAINT uq_coa_co_code UNIQUE (company_id, code);
ALTER TABLE journal_entries ADD CONSTRAINT uq_je_co_num UNIQUE (company_id, entry_number);
ALTER TABLE quotations ADD CONSTRAINT uq_quot_co_num UNIQUE (company_id, quotation_number);
ALTER TABLE invoices ADD CONSTRAINT uq_inv_co_num UNIQUE (company_id, invoice_number);
ALTER TABLE credit_notes ADD CONSTRAINT uq_cn_co_num UNIQUE (company_id, note_number);
ALTER TABLE purchases ADD CONSTRAINT uq_pur_co_num UNIQUE (company_id, purchase_number);
ALTER TABLE debit_notes ADD CONSTRAINT uq_dn_co_num UNIQUE (company_id, note_number);
ALTER TABLE payments ADD CONSTRAINT uq_pay_co_num UNIQUE (company_id, payment_number);
ALTER TABLE expenses ADD CONSTRAINT uq_exp_co_num UNIQUE (company_id, expense_number);
ALTER TABLE incomes ADD CONSTRAINT uq_inc_co_num UNIQUE (company_id, income_number);
ALTER TABLE tax_categories ADD CONSTRAINT uq_taxcat_co_code UNIQUE (company_id, code);
ALTER TABLE tax_rates ADD CONSTRAINT uq_taxrate_co_code UNIQUE (company_id, code);
ALTER TABLE reminders ADD CONSTRAINT uq_rem_co_key UNIQUE (company_id, reminder_key);
ALTER TABLE failed_jobs ADD CONSTRAINT uq_failed_jobs_uuid UNIQUE (uuid);

-- CHECK CONSTRAINTS (Financial Integrity Rules)
ALTER TABLE journal_entries ADD CONSTRAINT ck_je_balanced CHECK (status <> 'posted' OR total_debit = total_credit);
ALTER TABLE journal_entry_lines ADD CONSTRAINT ck_jel_nonneg CHECK (debit >= 0 AND credit >= 0);
ALTER TABLE journal_entry_lines ADD CONSTRAINT ck_jel_oneside CHECK (NOT (debit > 0 AND credit > 0));
ALTER TABLE invoices ADD CONSTRAINT ck_inv_paid_nonneg CHECK (paid_amount >= 0 AND outstanding_amount >= 0);
ALTER TABLE purchases ADD CONSTRAINT ck_pur_paid_nonneg CHECK (paid_amount >= 0 AND outstanding_amount >= 0);
ALTER TABLE payments ADD CONSTRAINT ck_pay_amt_pos CHECK (amount > 0);
ALTER TABLE expenses ADD CONSTRAINT ck_exp_amt_pos CHECK (amount > 0 AND total_amount >= amount);
ALTER TABLE incomes ADD CONSTRAINT ck_inc_amt_pos CHECK (amount > 0 AND total_amount >= amount);
ALTER TABLE bank_transactions ADD CONSTRAINT ck_btx_amt_pos CHECK (amount > 0);
ALTER TABLE chart_of_accounts ADD CONSTRAINT ck_coa_type CHECK (account_type IN ('asset','liability','equity','revenue','expense'));
ALTER TABLE chart_of_accounts ADD CONSTRAINT ck_coa_nb CHECK (normal_balance IN ('debit','credit'));

-- FOREIGN KEY CONSTRAINTS
ALTER TABLE company_settings ADD CONSTRAINT fk_cset_co FOREIGN KEY (company_id) REFERENCES companies(id);
ALTER TABLE users ADD CONSTRAINT fk_usr_co FOREIGN KEY (company_id) REFERENCES companies(id);
ALTER TABLE users ADD CONSTRAINT fk_usr_cust FOREIGN KEY (customer_id) REFERENCES customers(id);
ALTER TABLE role_permissions ADD CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE;
ALTER TABLE role_permissions ADD CONSTRAINT fk_rp_perm FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE;
ALTER TABLE user_roles ADD CONSTRAINT fk_ur_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;
ALTER TABLE user_roles ADD CONSTRAINT fk_ur_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE;
ALTER TABLE user_roles ADD CONSTRAINT fk_ur_co FOREIGN KEY (company_id) REFERENCES companies(id);

ALTER TABLE customers ADD CONSTRAINT fk_cust_co FOREIGN KEY (company_id) REFERENCES companies(id);
ALTER TABLE vendors ADD CONSTRAINT fk_vend_co FOREIGN KEY (company_id) REFERENCES companies(id);
ALTER TABLE tax_categories ADD CONSTRAINT fk_tcat_co FOREIGN KEY (company_id) REFERENCES companies(id);
ALTER TABLE tax_rates ADD CONSTRAINT fk_trate_co FOREIGN KEY (company_id) REFERENCES companies(id);
ALTER TABLE tax_rates ADD CONSTRAINT fk_trate_cat FOREIGN KEY (tax_category_id) REFERENCES tax_categories(id);
ALTER TABLE products_services ADD CONSTRAINT fk_prod_co FOREIGN KEY (company_id) REFERENCES companies(id);
ALTER TABLE products_services ADD CONSTRAINT fk_prod_tax FOREIGN KEY (tax_rate_id) REFERENCES tax_rates(id);

ALTER TABLE chart_of_accounts ADD CONSTRAINT fk_coa_co FOREIGN KEY (company_id) REFERENCES companies(id);
ALTER TABLE chart_of_accounts ADD CONSTRAINT fk_coa_parent FOREIGN KEY (parent_id) REFERENCES chart_of_accounts(id);
ALTER TABLE accounting_periods ADD CONSTRAINT fk_per_co FOREIGN KEY (company_id) REFERENCES companies(id);
ALTER TABLE journal_entries ADD CONSTRAINT fk_je_co FOREIGN KEY (company_id) REFERENCES companies(id);
ALTER TABLE journal_entries ADD CONSTRAINT fk_je_per FOREIGN KEY (period_id) REFERENCES accounting_periods(id);
ALTER TABLE journal_entries ADD CONSTRAINT fk_je_rev FOREIGN KEY (reversed_entry_id) REFERENCES journal_entries(id);
ALTER TABLE journal_entry_lines ADD CONSTRAINT fk_jel_co FOREIGN KEY (company_id) REFERENCES companies(id);
ALTER TABLE journal_entry_lines ADD CONSTRAINT fk_jel_je FOREIGN KEY (journal_entry_id) REFERENCES journal_entries(id);
ALTER TABLE journal_entry_lines ADD CONSTRAINT fk_jel_acc FOREIGN KEY (account_id) REFERENCES chart_of_accounts(id);

ALTER TABLE quotations ADD CONSTRAINT fk_quot_co FOREIGN KEY (company_id) REFERENCES companies(id);
ALTER TABLE quotations ADD CONSTRAINT fk_quot_cust FOREIGN KEY (customer_id) REFERENCES customers(id);
ALTER TABLE quotation_items ADD CONSTRAINT fk_qi_quot FOREIGN KEY (quotation_id) REFERENCES quotations(id) ON DELETE CASCADE;
ALTER TABLE invoices ADD CONSTRAINT fk_inv_co FOREIGN KEY (company_id) REFERENCES companies(id);
ALTER TABLE invoices ADD CONSTRAINT fk_inv_cust FOREIGN KEY (customer_id) REFERENCES customers(id);
ALTER TABLE invoices ADD CONSTRAINT fk_inv_quot FOREIGN KEY (quotation_id) REFERENCES quotations(id);
ALTER TABLE invoices ADD CONSTRAINT fk_inv_je FOREIGN KEY (journal_entry_id) REFERENCES journal_entries(id);
ALTER TABLE invoice_items ADD CONSTRAINT fk_ii_inv FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE;
ALTER TABLE credit_notes ADD CONSTRAINT fk_cn_co FOREIGN KEY (company_id) REFERENCES companies(id);
ALTER TABLE credit_notes ADD CONSTRAINT fk_cn_cust FOREIGN KEY (customer_id) REFERENCES customers(id);
ALTER TABLE credit_notes ADD CONSTRAINT fk_cn_inv FOREIGN KEY (invoice_id) REFERENCES invoices(id);

ALTER TABLE purchases ADD CONSTRAINT fk_pur_co FOREIGN KEY (company_id) REFERENCES companies(id);
ALTER TABLE purchases ADD CONSTRAINT fk_pur_vend FOREIGN KEY (vendor_id) REFERENCES vendors(id);
ALTER TABLE purchases ADD CONSTRAINT fk_pur_je FOREIGN KEY (journal_entry_id) REFERENCES journal_entries(id);
ALTER TABLE purchase_items ADD CONSTRAINT fk_pi_pur FOREIGN KEY (purchase_id) REFERENCES purchases(id) ON DELETE CASCADE;
ALTER TABLE debit_notes ADD CONSTRAINT fk_dn_co FOREIGN KEY (company_id) REFERENCES companies(id);
ALTER TABLE debit_notes ADD CONSTRAINT fk_dn_vend FOREIGN KEY (vendor_id) REFERENCES vendors(id);
ALTER TABLE debit_notes ADD CONSTRAINT fk_dn_pur FOREIGN KEY (purchase_id) REFERENCES purchases(id);

ALTER TABLE bank_accounts ADD CONSTRAINT fk_ba_co FOREIGN KEY (company_id) REFERENCES companies(id);
ALTER TABLE bank_accounts ADD CONSTRAINT fk_ba_coa FOREIGN KEY (ledger_account_id) REFERENCES chart_of_accounts(id);
ALTER TABLE payments ADD CONSTRAINT fk_pay_co FOREIGN KEY (company_id) REFERENCES companies(id);
ALTER TABLE payments ADD CONSTRAINT fk_pay_cust FOREIGN KEY (customer_id) REFERENCES customers(id);
ALTER TABLE payments ADD CONSTRAINT fk_pay_vend FOREIGN KEY (vendor_id) REFERENCES vendors(id);
ALTER TABLE payments ADD CONSTRAINT fk_pay_inv FOREIGN KEY (invoice_id) REFERENCES invoices(id);
ALTER TABLE payments ADD CONSTRAINT fk_pay_pur FOREIGN KEY (purchase_id) REFERENCES purchases(id);
ALTER TABLE payments ADD CONSTRAINT fk_pay_ba FOREIGN KEY (bank_account_id) REFERENCES bank_accounts(id);
ALTER TABLE payment_allocations ADD CONSTRAINT fk_pa_pay FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE;

ALTER TABLE expense_categories ADD CONSTRAINT fk_ec_co FOREIGN KEY (company_id) REFERENCES companies(id);
ALTER TABLE expenses ADD CONSTRAINT fk_exp_co FOREIGN KEY (company_id) REFERENCES companies(id);
ALTER TABLE expenses ADD CONSTRAINT fk_exp_cat FOREIGN KEY (category_id) REFERENCES expense_categories(id);
ALTER TABLE incomes ADD CONSTRAINT fk_inc_co FOREIGN KEY (company_id) REFERENCES companies(id);
ALTER TABLE bank_transactions ADD CONSTRAINT fk_btx_co FOREIGN KEY (company_id) REFERENCES companies(id);
ALTER TABLE bank_transactions ADD CONSTRAINT fk_btx_ba FOREIGN KEY (bank_account_id) REFERENCES bank_accounts(id);
ALTER TABLE bank_reconciliations ADD CONSTRAINT fk_br_co FOREIGN KEY (company_id) REFERENCES companies(id);
ALTER TABLE bank_reconciliations ADD CONSTRAINT fk_br_ba FOREIGN KEY (bank_account_id) REFERENCES bank_accounts(id);

ALTER TABLE tax_records ADD CONSTRAINT fk_trec_co FOREIGN KEY (company_id) REFERENCES companies(id);
ALTER TABLE notifications ADD CONSTRAINT fk_not_co FOREIGN KEY (company_id) REFERENCES companies(id);
ALTER TABLE reminders ADD CONSTRAINT fk_rem_co FOREIGN KEY (company_id) REFERENCES companies(id);
ALTER TABLE reminders ADD CONSTRAINT fk_rem_inv FOREIGN KEY (invoice_id) REFERENCES invoices(id);
ALTER TABLE attachments ADD CONSTRAINT fk_att_co FOREIGN KEY (company_id) REFERENCES companies(id);

-- PERFORMANCE INDEXES
CREATE INDEX ix_inv_co_status_dt ON invoices(company_id, status, due_date);
CREATE INDEX ix_inv_cust ON invoices(company_id, customer_id);
CREATE INDEX ix_quot_co_status ON quotations(company_id, status);
CREATE INDEX ix_pur_co_status_dt ON purchases(company_id, status, due_date);
CREATE INDEX ix_pay_co_dt ON payments(company_id, payment_date);
CREATE INDEX ix_exp_co_dt ON expenses(company_id, expense_date, status);
CREATE INDEX ix_inc_co_dt ON incomes(company_id, income_date);
CREATE INDEX ix_je_co_dt ON journal_entries(company_id, entry_date, status);
CREATE INDEX ix_jel_acc ON journal_entry_lines(company_id, account_id);
CREATE INDEX ix_jel_je ON journal_entry_lines(journal_entry_id);
CREATE INDEX ix_btx_ba_dt ON bank_transactions(bank_account_id, txn_date);
CREATE INDEX ix_trec_co_dt ON tax_records(company_id, tax_date, direction);
CREATE INDEX ix_aud_co_dt ON audit_logs(company_id, created_at);
CREATE INDEX ix_not_usr_read ON notifications(company_id, user_id, is_read);
CREATE INDEX ix_sess_usr ON sessions(user_id);
CREATE INDEX ix_sess_act ON sessions(last_activity);
