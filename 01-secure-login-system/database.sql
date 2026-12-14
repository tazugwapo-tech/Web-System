-- ═══════════════════════════════════════════════════════════════════════
--  LunasCare Patient Portal — Secure Login System (v2)
--  Import in phpMyAdmin (Import tab) or run:  mysql -u root < database.sql
--  This DROPS and recreates the lunas_portal_db database (re-import to reset the demo).
-- ═══════════════════════════════════════════════════════════════════════
SET time_zone = '+08:00';

DROP DATABASE IF EXISTS lunas_portal_db;
CREATE DATABASE lunas_portal_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lunas_portal_db;

CREATE TABLE users (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name           VARCHAR(100) NOT NULL,
    email               VARCHAR(255) NOT NULL,
    password_hash       VARCHAR(255) NOT NULL,            -- Argon2id (older bcrypt hashes are upgraded at login)
    is_active           TINYINT(1)   NOT NULL DEFAULT 1,
    totp_enabled        TINYINT(1)   NOT NULL DEFAULT 0,
    totp_secret         VARCHAR(255) NULL,                -- AES-256-GCM encrypted with storage/app.key
    totp_last_step      BIGINT UNSIGNED NULL,             -- last accepted 30-second step: blocks code replay
    password_changed_at DATETIME     NOT NULL,
    last_login_at       DATETIME     NULL,
    last_login_ip       VARCHAR(45)  NULL,
    created_at          DATETIME     NOT NULL,
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

-- One row per signed-in device. The browser holds a random token; only its SHA-256 is stored here.
CREATE TABLE user_sessions (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED NOT NULL,
    token_hash    CHAR(64)     NOT NULL,
    ip_address    VARCHAR(45)  NOT NULL,
    user_agent    VARCHAR(255) NOT NULL,
    created_at    DATETIME     NOT NULL,
    last_seen_at  DATETIME     NOT NULL,
    revoked_at    DATETIME     NULL,
    revoke_reason VARCHAR(40)  NULL,
    UNIQUE KEY uq_sessions_token (token_hash),
    KEY idx_sessions_user (user_id, revoked_at),
    CONSTRAINT fk_sessions_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- "Don't ask for a code on this device" — split token: public selector + hashed validator.
CREATE TABLE trusted_devices (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id        INT UNSIGNED NOT NULL,
    selector       CHAR(18)     NOT NULL,
    validator_hash CHAR(64)     NOT NULL,
    user_agent     VARCHAR(255) NOT NULL,
    created_at     DATETIME     NOT NULL,
    expires_at     DATETIME     NOT NULL,
    last_used_at   DATETIME     NULL,
    UNIQUE KEY uq_trusted_selector (selector),
    CONSTRAINT fk_trusted_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE recovery_codes (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    code_hash  CHAR(64)     NOT NULL,                     -- HMAC-SHA256 with the secret app key
    used_at    DATETIME     NULL,
    created_at DATETIME     NOT NULL,
    KEY idx_recovery_lookup (user_id, code_hash),
    CONSTRAINT fk_recovery_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Source of truth for the exponential backoff and the per-IP limit.
CREATE TABLE login_attempts (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email      VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45)  NOT NULL,
    success    TINYINT(1)   NOT NULL,
    created_at DATETIME     NOT NULL,
    KEY idx_attempts_email (email, success, created_at),
    KEY idx_attempts_ip (ip_address, success, created_at)
) ENGINE=InnoDB;

CREATE TABLE security_events (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NULL,
    email      VARCHAR(255) NULL,
    event      VARCHAR(40)  NOT NULL,
    details    VARCHAR(255) NULL,
    ip_address VARCHAR(45)  NOT NULL,
    user_agent VARCHAR(255) NULL,
    created_at DATETIME     NOT NULL,
    KEY idx_events_user (user_id, id),
    KEY idx_events_ip (event, ip_address, created_at)
) ENGINE=InnoDB;

-- A little clinic data so the portal has something to show after sign-in.
CREATE TABLE appointments (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id   INT UNSIGNED NOT NULL,
    service      VARCHAR(100) NOT NULL,
    doctor_name  VARCHAR(100) NOT NULL,
    room         VARCHAR(40)  NOT NULL,
    scheduled_at DATETIME     NOT NULL,
    CONSTRAINT fk_appointments_patient FOREIGN KEY (patient_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Demo patient → email: maria@example.com   passphrase: sunny jeepney mango
-- Seeded with an OLD bcrypt hash on purpose: at the first sign-in the app upgrades it to Argon2id
-- (compare password_hash before and after, and see "Password hash upgraded" on the Security page).
INSERT INTO users (id, full_name, email, password_hash, password_changed_at, created_at) VALUES
(1, 'Maria Santos', 'maria@example.com', '$2y$12$P6u6ACdJ6oAf0qpsSlVCBOEv4PZT1X4fbAVWRGewE5K5Uzg.YTO4G', NOW() - INTERVAL 40 DAY, NOW() - INTERVAL 40 DAY);

INSERT INTO appointments (patient_id, service, doctor_name, room, scheduled_at) VALUES
(1, 'General check-up',       'Dr. Ramon Villanueva', 'Room 2',  DATE(NOW() + INTERVAL 3 DAY) + INTERVAL 9 HOUR),
(1, 'Blood test (fasting)',   'Laboratory',           'Lab A',   DATE(NOW() + INTERVAL 10 DAY) + INTERVAL 7 HOUR),
(1, 'Follow-up consultation', 'Dr. Ramon Villanueva', 'Room 2',  DATE(NOW() + INTERVAL 24 DAY) + INTERVAL 14 HOUR + INTERVAL 30 MINUTE);
