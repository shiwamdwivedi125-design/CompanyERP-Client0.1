-- =============================================================================
-- LEDGERCORE ERP — MASTER ORACLE SQL*PLUS INSTALLER
-- Run: sqlplus user/pass@//host:1521/FREEPDB1 @install_oracle.sql
-- =============================================================================
SET ECHO ON
SET FEEDBACK ON
SET SQLBLANKLINES ON
WHENEVER SQLERROR EXIT FAILURE

PROMPT Installing LedgerCore ERP tables...
@@01_schema.sql

PROMPT Installing constraints, foreign keys, and indexes...
@@02_constraints_indexes.sql

PROMPT Installing PL/SQL triggers, procedures, and views...
@@03_triggers_procedures.sql

PROMPT Done! Now run Laravel seeder against Oracle:
PROMPT   php artisan db:seed --force
EXIT SUCCESS
