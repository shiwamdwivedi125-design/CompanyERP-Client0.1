-- =============================================================================
-- LEDGERCORE ERP — OPTIONAL MYSQL 8.0+ ALTERNATIVE SCHEMA
-- Primary target is Oracle Database (see database/oracle/install_oracle.sql)
-- =============================================================================
CREATE DATABASE IF NOT EXISTS ledgercore_erp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ledgercore_erp;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS companies (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    legal_name VARCHAR(250),
    code VARCHAR(40) NOT NULL UNIQUE,
    email VARCHAR(180),
    phone VARCHAR(50),
    website VARCHAR(200),
    address_line1 VARCHAR(255),
    address_line2 VARCHAR(255),
    city VARCHAR(100),
    state VARCHAR(100),
    state_code VARCHAR(10),
    postal_code VARCHAR(20),
    country VARCHAR(100) DEFAULT 'India',
    tax_number VARCHAR(60),
    gstin VARCHAR(20),
    pan_number VARCHAR(20),
    currency_code VARCHAR(10) NOT NULL DEFAULT 'INR',
    currency_symbol VARCHAR(10) NOT NULL DEFAULT '₹',
    timezone VARCHAR(64) NOT NULL DEFAULT 'Asia/Kolkata',
    fiscal_year_start TINYINT NOT NULL DEFAULT 4,
    logo_path VARCHAR(500),
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Note: For full 38-table parity on MySQL 8.0+, run:
--   php artisan migrate --connection=mysql
-- (translates SQLite/Oracle canonical DDL to InnoDB with DECIMAL(18,2) & FKs)
SET FOREIGN_KEY_CHECKS = 1;
