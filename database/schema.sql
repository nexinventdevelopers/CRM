-- =============================================================
-- Nexinvent CRM — database schema
-- MySQL 5.7+ / MariaDB 10.3+  ·  InnoDB  ·  utf8mb4
-- Import this first, then seed.sql.
-- WARNING: drops existing CRM tables.
-- =============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS email_log;
DROP TABLE IF EXISTS activity_log;
DROP TABLE IF EXISTS document_items;
DROP TABLE IF EXISTS documents;
DROP TABLE IF EXISTS tasks;
DROP TABLE IF EXISTS interactions;
DROP TABLE IF EXISTS leads;
DROP TABLE IF EXISTS pipeline_stages;
DROP TABLE IF EXISTS contacts;
DROP TABLE IF EXISTS companies;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- -------------------------------------------------------------
-- Users & auth
-- -------------------------------------------------------------
CREATE TABLE users (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name           VARCHAR(100) NOT NULL,
    email          VARCHAR(150) NOT NULL,
    password_hash  VARCHAR(255) NOT NULL,
    role           ENUM('admin','staff') NOT NULL DEFAULT 'staff',
    is_active      TINYINT(1)   NOT NULL DEFAULT 1,
    last_login_at  DATETIME     NULL,
    created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE login_attempts (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email         VARCHAR(150) NOT NULL,
    ip_address    VARCHAR(45)  NOT NULL,
    attempted_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_login_attempts_lookup (email, ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Companies & contacts
-- -------------------------------------------------------------
CREATE TABLE companies (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name        VARCHAR(150) NOT NULL,
    industry    VARCHAR(80)  NULL,
    website     VARCHAR(190) NULL,
    phone       VARCHAR(40)  NULL,
    email       VARCHAR(150) NULL,
    address     VARCHAR(190) NULL,
    city        VARCHAR(80)  NULL,
    country     VARCHAR(80)  NULL DEFAULT 'Kenya',
    owner_id    INT UNSIGNED NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_companies_name (name),
    CONSTRAINT fk_companies_owner FOREIGN KEY (owner_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE contacts (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    company_id  INT UNSIGNED NULL,
    first_name  VARCHAR(80)  NOT NULL,
    last_name   VARCHAR(80)  NOT NULL,
    email       VARCHAR(150) NULL,
    phone       VARCHAR(40)  NULL,
    job_title   VARCHAR(100) NULL,
    owner_id    INT UNSIGNED NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_contacts_email (email),
    KEY idx_contacts_name (last_name, first_name),
    CONSTRAINT fk_contacts_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE SET NULL,
    CONSTRAINT fk_contacts_owner   FOREIGN KEY (owner_id)   REFERENCES users (id)     ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Pipeline
-- -------------------------------------------------------------
CREATE TABLE pipeline_stages (
    id         TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name       VARCHAR(50) NOT NULL,
    position   TINYINT UNSIGNED NOT NULL,
    color      VARCHAR(7)  NOT NULL DEFAULT '#64748b',
    is_closed  TINYINT(1)  NOT NULL DEFAULT 0,
    is_won     TINYINT(1)  NOT NULL DEFAULT 0,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE leads (
    id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title                VARCHAR(150) NOT NULL,
    contact_id           INT UNSIGNED NULL,
    company_id           INT UNSIGNED NULL,
    stage_id             TINYINT UNSIGNED NOT NULL,
    value                DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    source               ENUM('website','referral','social','cold_call','event','other') NOT NULL DEFAULT 'other',
    expected_close_date  DATE NULL,
    position             INT UNSIGNED NOT NULL DEFAULT 0,
    lost_reason          VARCHAR(255) NULL,
    closed_at            DATETIME NULL,
    owner_id             INT UNSIGNED NULL,
    created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_leads_stage_position (stage_id, position),
    KEY idx_leads_closed_at (closed_at),
    CONSTRAINT fk_leads_contact FOREIGN KEY (contact_id) REFERENCES contacts (id)        ON DELETE SET NULL,
    CONSTRAINT fk_leads_company FOREIGN KEY (company_id) REFERENCES companies (id)       ON DELETE SET NULL,
    CONSTRAINT fk_leads_stage   FOREIGN KEY (stage_id)   REFERENCES pipeline_stages (id),
    CONSTRAINT fk_leads_owner   FOREIGN KEY (owner_id)   REFERENCES users (id)           ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Interaction log
-- -------------------------------------------------------------
CREATE TABLE interactions (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    type              ENUM('call','meeting','email','note') NOT NULL,
    subject           VARCHAR(150) NOT NULL,
    body              TEXT NULL,
    occurred_at       DATETIME NOT NULL,
    duration_minutes  SMALLINT UNSIGNED NULL,
    contact_id        INT UNSIGNED NULL,
    company_id        INT UNSIGNED NULL,
    lead_id           INT UNSIGNED NULL,
    user_id           INT UNSIGNED NULL,
    created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_interactions_occurred (occurred_at),
    CONSTRAINT fk_interactions_contact FOREIGN KEY (contact_id) REFERENCES contacts (id)  ON DELETE CASCADE,
    CONSTRAINT fk_interactions_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE,
    CONSTRAINT fk_interactions_lead    FOREIGN KEY (lead_id)    REFERENCES leads (id)     ON DELETE SET NULL,
    CONSTRAINT fk_interactions_user    FOREIGN KEY (user_id)    REFERENCES users (id)     ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Tasks & reminders
-- -------------------------------------------------------------
CREATE TABLE tasks (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title             VARCHAR(150) NOT NULL,
    description       TEXT NULL,
    due_at            DATETIME NOT NULL,
    priority          ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
    status            ENUM('open','done') NOT NULL DEFAULT 'open',
    assigned_to       INT UNSIGNED NULL,
    created_by        INT UNSIGNED NULL,
    contact_id        INT UNSIGNED NULL,
    lead_id           INT UNSIGNED NULL,
    completed_at      DATETIME NULL,
    reminder_sent_at  DATETIME NULL,
    created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_tasks_due (due_at),
    KEY idx_tasks_reminder (status, due_at, reminder_sent_at),
    CONSTRAINT fk_tasks_assigned FOREIGN KEY (assigned_to) REFERENCES users (id)    ON DELETE SET NULL,
    CONSTRAINT fk_tasks_creator  FOREIGN KEY (created_by)  REFERENCES users (id)    ON DELETE SET NULL,
    CONSTRAINT fk_tasks_contact  FOREIGN KEY (contact_id)  REFERENCES contacts (id) ON DELETE SET NULL,
    CONSTRAINT fk_tasks_lead     FOREIGN KEY (lead_id)     REFERENCES leads (id)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Quotes & invoices
-- -------------------------------------------------------------
CREATE TABLE documents (
    id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    type               ENUM('quote','invoice') NOT NULL,
    number             VARCHAR(30) NOT NULL,
    company_id         INT UNSIGNED NULL,
    contact_id         INT UNSIGNED NULL,
    lead_id            INT UNSIGNED NULL,
    status             ENUM('draft','sent','accepted','declined','paid','overdue','cancelled') NOT NULL DEFAULT 'draft',
    issue_date         DATE NOT NULL,
    due_date           DATE NULL,
    subtotal           DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    tax_rate           DECIMAL(5,2)  NOT NULL DEFAULT 0.00,
    tax_amount         DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total              DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    currency           CHAR(3) NOT NULL DEFAULT 'KES',
    notes              TEXT NULL,
    converted_from_id  INT UNSIGNED NULL,
    paid_at            DATETIME NULL,
    created_by         INT UNSIGNED NULL,
    created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_documents_number (number),
    KEY idx_documents_type_status (type, status),
    CONSTRAINT fk_documents_company   FOREIGN KEY (company_id)        REFERENCES companies (id) ON DELETE SET NULL,
    CONSTRAINT fk_documents_contact   FOREIGN KEY (contact_id)        REFERENCES contacts (id)  ON DELETE SET NULL,
    CONSTRAINT fk_documents_lead      FOREIGN KEY (lead_id)           REFERENCES leads (id)     ON DELETE SET NULL,
    CONSTRAINT fk_documents_converted FOREIGN KEY (converted_from_id) REFERENCES documents (id) ON DELETE SET NULL,
    CONSTRAINT fk_documents_creator   FOREIGN KEY (created_by)        REFERENCES users (id)     ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE document_items (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    document_id  INT UNSIGNED NOT NULL,
    description  VARCHAR(255) NOT NULL,
    quantity     DECIMAL(10,2) NOT NULL DEFAULT 1.00,
    unit_price   DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    line_total   DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    position     SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY idx_document_items_doc (document_id, position),
    CONSTRAINT fk_document_items_doc FOREIGN KEY (document_id) REFERENCES documents (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Audit, email & settings
-- -------------------------------------------------------------
CREATE TABLE activity_log (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id      INT UNSIGNED NULL,
    action       VARCHAR(40)  NOT NULL,
    entity_type  VARCHAR(40)  NOT NULL,
    entity_id    INT UNSIGNED NULL,
    description  VARCHAR(255) NOT NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_activity_created (created_at),
    CONSTRAINT fk_activity_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE email_log (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    task_id     INT UNSIGNED NULL,
    to_email    VARCHAR(150) NOT NULL,
    subject     VARCHAR(190) NOT NULL,
    body        MEDIUMTEXT NULL,
    driver      ENUM('log','smtp') NOT NULL DEFAULT 'log',
    status      ENUM('sent','failed','skipped') NOT NULL,
    error       TEXT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_email_log_created (created_at),
    CONSTRAINT fk_email_log_task FOREIGN KEY (task_id) REFERENCES tasks (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE settings (
    setting_key    VARCHAR(60) NOT NULL,
    setting_value  TEXT NULL,
    PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
