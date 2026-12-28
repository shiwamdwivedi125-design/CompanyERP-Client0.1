-- =============================================================================
-- LEDGERCORE ERP — ORACLE PL/SQL TRIGGERS & INTEGRITY PROCEDURES
-- File: 03_triggers_procedures.sql
-- =============================================================================

-- Prevent deletion of posted journal entries (enforce reversal workflow)
CREATE OR REPLACE TRIGGER trg_je_no_delete_posted
BEFORE DELETE ON journal_entries
FOR EACH ROW
BEGIN
    IF :OLD.status = 'posted' THEN
        RAISE_APPLICATION_ERROR(-20001, 'Posted journal entries cannot be deleted. Create a reversal entry instead.');
    END IF;
END;
/

-- Prevent modification of posted journal entry lines
CREATE OR REPLACE TRIGGER trg_jel_protect_posted
BEFORE UPDATE OR DELETE ON journal_entry_lines
FOR EACH ROW
DECLARE
    v_status VARCHAR2(20);
BEGIN
    SELECT status INTO v_status FROM journal_entries WHERE id = :OLD.journal_entry_id;
    IF v_status = 'posted' THEN
        RAISE_APPLICATION_ERROR(-20002, 'Lines of a posted journal entry are immutable.');
    END IF;
END;
/

-- Prevent posting into closed accounting periods
CREATE OR REPLACE TRIGGER trg_je_period_open
BEFORE INSERT OR UPDATE ON journal_entries
FOR EACH ROW
DECLARE
    v_closed_cnt NUMBER := 0;
BEGIN
    IF :NEW.status = 'posted' THEN
        SELECT COUNT(*)
        INTO v_closed_cnt
        FROM accounting_periods
        WHERE company_id = :NEW.company_id
          AND status = 'closed'
          AND :NEW.entry_date BETWEEN start_date AND end_date;

        IF v_closed_cnt > 0 THEN
            RAISE_APPLICATION_ERROR(-20003, 'Cannot post journal entry into a closed accounting period.');
        END IF;
    END IF;
END;
/

-- Stored procedure to verify Trial Balance equality for a company
CREATE OR REPLACE PROCEDURE sp_verify_trial_balance (
    p_company_id IN NUMBER,
    p_as_of_date IN DATE,
    p_total_dr   OUT NUMBER,
    p_total_cr   OUT NUMBER,
    p_balanced   OUT NUMBER
) AS
BEGIN
    SELECT NVL(SUM(l.debit), 0), NVL(SUM(l.credit), 0)
    INTO p_total_dr, p_total_cr
    FROM journal_entry_lines l
    INNER JOIN journal_entries j ON j.id = l.journal_entry_id
    WHERE l.company_id = p_company_id
      AND j.status = 'posted'
      AND j.entry_date <= p_as_of_date;

    IF p_total_dr = p_total_cr THEN
        p_balanced := 1;
    ELSE
        p_balanced := 0;
    END IF;
END;
/

-- View: Trial Balance (posted entries only)
CREATE OR REPLACE VIEW vw_trial_balance AS
SELECT
    c.company_id,
    c.id AS account_id,
    c.code AS account_code,
    c.name AS account_name,
    c.account_type,
    c.normal_balance,
    NVL(SUM(CASE WHEN j.status = 'posted' THEN l.debit ELSE 0 END), 0) AS total_debit,
    NVL(SUM(CASE WHEN j.status = 'posted' THEN l.credit ELSE 0 END), 0) AS total_credit,
    CASE
        WHEN c.normal_balance = 'debit' THEN
            NVL(SUM(CASE WHEN j.status = 'posted' THEN l.debit - l.credit ELSE 0 END), 0)
        ELSE
            NVL(SUM(CASE WHEN j.status = 'posted' THEN l.credit - l.debit ELSE 0 END), 0)
    END AS net_balance
FROM chart_of_accounts c
LEFT JOIN journal_entry_lines l ON l.account_id = c.id AND l.company_id = c.company_id
LEFT JOIN journal_entries j ON j.id = l.journal_entry_id
GROUP BY c.company_id, c.id, c.code, c.name, c.account_type, c.normal_balance;
