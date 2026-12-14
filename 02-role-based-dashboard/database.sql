-- ═══════════════════════════════════════════════════════════════════════
--  LunasCare Clinic — Role-Based Dashboard (v2)
--  Import in phpMyAdmin (Import tab) or run:  mysql -u root < database.sql
--  This DROPS and recreates lunas_clinic_db (re-import any time to reset the demo).
--  Every demo account uses the passphrase:  malinis na kamay
-- ═══════════════════════════════════════════════════════════════════════
SET time_zone = '+08:00';

DROP DATABASE IF EXISTS lunas_clinic_db;
CREATE DATABASE lunas_clinic_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lunas_clinic_db;

-- ── RBAC: users ──< user_roles >── roles ──< role_permissions >── permissions ──
CREATE TABLE roles (
    id          TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(30)  NOT NULL,
    label       VARCHAR(50)  NOT NULL,
    description VARCHAR(255) NOT NULL,
    UNIQUE KEY uq_roles_name (name)
) ENGINE=InnoDB;

CREATE TABLE permissions (
    id       SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code     VARCHAR(50)  NOT NULL,
    label    VARCHAR(120) NOT NULL,
    category VARCHAR(30)  NOT NULL,
    UNIQUE KEY uq_permissions_code (code)
) ENGINE=InnoDB;

CREATE TABLE role_permissions (
    role_id       TINYINT UNSIGNED  NOT NULL,
    permission_id SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE CASCADE,
    CONSTRAINT fk_rp_perm FOREIGN KEY (permission_id) REFERENCES permissions (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE users (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name            VARCHAR(100) NOT NULL,
    email                VARCHAR(255) NOT NULL,
    password_hash        VARCHAR(255) NOT NULL,
    is_active            TINYINT(1)   NOT NULL DEFAULT 1,
    must_change_password TINYINT(1)   NOT NULL DEFAULT 0,
    session_version      INT UNSIGNED NOT NULL DEFAULT 1,
    last_login_at        DATETIME     NULL,
    created_at           DATETIME     NOT NULL,
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

-- Many-to-many: one person can hold several roles (a nurse who is also a patient).
CREATE TABLE user_roles (
    user_id INT UNSIGNED     NOT NULL,
    role_id TINYINT UNSIGNED NOT NULL,
    PRIMARY KEY (user_id, role_id),
    CONSTRAINT fk_ur_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_ur_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Clinic data ──
CREATE TABLE appointments (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id    INT UNSIGNED NOT NULL,
    doctor_id     INT UNSIGNED NOT NULL,
    scheduled_at  DATETIME     NOT NULL,
    reason        VARCHAR(200) NOT NULL,
    status        ENUM('booked', 'checked_in', 'completed', 'cancelled') NOT NULL DEFAULT 'booked',
    checked_in_at DATETIME     NULL,
    created_at    DATETIME     NOT NULL,
    updated_at    DATETIME     NOT NULL,
    -- A doctor can't be double-booked; a cancelled booking frees its slot (NULL is allowed many times).
    slot_key      DATETIME AS (IF(status = 'cancelled', NULL, scheduled_at)) STORED,
    UNIQUE KEY uq_doctor_slot (doctor_id, slot_key),
    KEY idx_appt_patient (patient_id, scheduled_at),
    CONSTRAINT fk_appt_patient FOREIGN KEY (patient_id) REFERENCES users (id),
    CONSTRAINT fk_appt_doctor FOREIGN KEY (doctor_id) REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE vitals (
    appointment_id INT UNSIGNED  NOT NULL PRIMARY KEY,
    bp_systolic    SMALLINT      NOT NULL,
    bp_diastolic   SMALLINT      NOT NULL,
    pulse          SMALLINT      NOT NULL,
    temperature    DECIMAL(4,1)  NOT NULL,
    weight_kg      DECIMAL(5,1)  NOT NULL,
    recorded_by    INT UNSIGNED  NOT NULL,
    recorded_at    DATETIME      NOT NULL,
    CONSTRAINT fk_vitals_appt FOREIGN KEY (appointment_id) REFERENCES appointments (id) ON DELETE CASCADE,
    CONSTRAINT fk_vitals_by FOREIGN KEY (recorded_by) REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE consultations (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    appointment_id INT UNSIGNED NOT NULL,
    doctor_id      INT UNSIGNED NOT NULL,
    diagnosis      VARCHAR(255) NOT NULL,
    prescription   VARCHAR(500) NULL,
    advice         VARCHAR(500) NULL,
    created_at     DATETIME     NOT NULL,
    UNIQUE KEY uq_consult_appt (appointment_id),
    CONSTRAINT fk_consult_appt FOREIGN KEY (appointment_id) REFERENCES appointments (id) ON DELETE CASCADE,
    CONSTRAINT fk_consult_doctor FOREIGN KEY (doctor_id) REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE audit_log (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NULL,           -- who did it
    patient_id INT UNSIGNED NULL,           -- whose medical data was touched (for "who opened my record")
    email      VARCHAR(255) NULL,
    event      VARCHAR(40)  NOT NULL,
    details    VARCHAR(255) NULL,
    ip_address VARCHAR(45)  NOT NULL,
    created_at DATETIME     NOT NULL,
    KEY idx_audit_event (event, created_at),
    KEY idx_audit_email (email, event, created_at),
    KEY idx_audit_patient (patient_id, event)
) ENGINE=InnoDB;

-- ── Seed: roles and permissions ──
INSERT INTO roles (id, name, label, description) VALUES
(1, 'admin',   'Administrator', 'Manages accounts, roles and the audit log. Sees schedules, never medical notes.'),
(2, 'doctor',  'Doctor',        'Sees own patients, writes diagnoses and prescriptions for own appointments.'),
(3, 'nurse',   'Nurse',         'Runs the daily queue: checks patients in and records vital signs.'),
(4, 'patient', 'Patient',       'Books and cancels own visits and reads own medical records.');

INSERT INTO permissions (id, code, label, category) VALUES
(1,  'dashboard.view',            'Open the dashboard',                                  'General'),
(2,  'profile.manage_own',        'Own name and password',                               'General'),
(3,  'appointment.book',          'Book visits for yourself',                            'Appointments'),
(4,  'appointment.view_own',      'See your own appointments',                           'Appointments'),
(5,  'appointment.cancel_own',    'Cancel your own appointment (24 h before)',           'Appointments'),
(6,  'appointment.view_assigned', 'See appointments booked with you',                    'Appointments'),
(7,  'appointment.view_all',      'See the whole clinic schedule',                       'Appointments'),
(8,  'appointment.checkin',       'Check patients in on the day',                        'Appointments'),
(9,  'vitals.record',             'Record vital signs',                                  'Clinical'),
(10, 'consultation.write',        'Write diagnosis and prescription (own patients)',     'Clinical'),
(11, 'records.view_own',          'Read your own medical records',                       'Clinical'),
(12, 'records.view_patient',      'Read the history of patients you treat',              'Clinical'),
(13, 'users.manage',              'Create accounts, assign roles, deactivate',           'Administration'),
(14, 'roles.manage',              'Change what each role may do',                        'Administration'),
(15, 'audit.view',                'Read the audit log',                                  'Administration');

INSERT INTO role_permissions (role_id, permission_id) VALUES
(1, 1), (1, 2), (1, 7), (1, 13), (1, 14), (1, 15),                   -- Administrator
(2, 1), (2, 2), (2, 6), (2, 10), (2, 12),                            -- Doctor
(3, 1), (3, 2), (3, 7), (3, 8), (3, 9),                              -- Nurse
(4, 1), (4, 2), (4, 3), (4, 4), (4, 5), (4, 11);                     -- Patient

-- ── Seed: people (passphrase for all: malinis na kamay) ──
INSERT INTO users (id, full_name, email, password_hash, created_at) VALUES
(1, 'Carmen Dela Rosa',     'admin@lunascare.test',         '$argon2id$v=19$m=19456,t=2,p=1$VGczZDBtUnpkNEFGdG1DVw$Np+ocHxChSpYOueZrp0WhaBjW4DszU1DhYBxUgDj+3Y', NOW() - INTERVAL 90 DAY),
(2, 'Dr. Ramon Villanueva', 'dr.villanueva@lunascare.test', '$argon2id$v=19$m=19456,t=2,p=1$VGczZDBtUnpkNEFGdG1DVw$Np+ocHxChSpYOueZrp0WhaBjW4DszU1DhYBxUgDj+3Y', NOW() - INTERVAL 90 DAY),
(3, 'Dr. Liza Tan',         'dr.tan@lunascare.test',        '$argon2id$v=19$m=19456,t=2,p=1$VGczZDBtUnpkNEFGdG1DVw$Np+ocHxChSpYOueZrp0WhaBjW4DszU1DhYBxUgDj+3Y', NOW() - INTERVAL 90 DAY),
(4, 'Joy Ramirez',          'nurse.ramirez@lunascare.test', '$argon2id$v=19$m=19456,t=2,p=1$VGczZDBtUnpkNEFGdG1DVw$Np+ocHxChSpYOueZrp0WhaBjW4DszU1DhYBxUgDj+3Y', NOW() - INTERVAL 90 DAY),
(5, 'Maria Santos',         'maria@lunascare.test',         '$argon2id$v=19$m=19456,t=2,p=1$VGczZDBtUnpkNEFGdG1DVw$Np+ocHxChSpYOueZrp0WhaBjW4DszU1DhYBxUgDj+3Y', NOW() - INTERVAL 60 DAY),
(6, 'Pedro Reyes',          'pedro@lunascare.test',         '$argon2id$v=19$m=19456,t=2,p=1$VGczZDBtUnpkNEFGdG1DVw$Np+ocHxChSpYOueZrp0WhaBjW4DszU1DhYBxUgDj+3Y', NOW() - INTERVAL 60 DAY),
(7, 'Ana Lopez',            'ana@lunascare.test',           '$argon2id$v=19$m=19456,t=2,p=1$VGczZDBtUnpkNEFGdG1DVw$Np+ocHxChSpYOueZrp0WhaBjW4DszU1DhYBxUgDj+3Y', NOW() - INTERVAL 60 DAY);

INSERT INTO user_roles (user_id, role_id) VALUES
(1, 1), (2, 2), (3, 2),
(4, 3), (4, 4),                      -- Joy is a nurse AND a patient of the clinic
(5, 4), (6, 4), (7, 4);

-- ── Seed: appointments (dates are relative to the moment you import) ──
INSERT INTO appointments (id, patient_id, doctor_id, scheduled_at, reason, status, checked_in_at, created_at, updated_at) VALUES
(1, 5, 2, CURDATE() + INTERVAL 9 HOUR,                      'Cough and fever for 3 days',     'checked_in', CURDATE() + INTERVAL 8 HOUR + INTERVAL 50 MINUTE, NOW() - INTERVAL 2 DAY, NOW()),
(2, 6, 2, CURDATE() + INTERVAL 10 HOUR,                     'Annual physical exam',           'booked',     NULL, NOW() - INTERVAL 5 DAY,  NOW() - INTERVAL 5 DAY),
(3, 7, 3, CURDATE() + INTERVAL 11 HOUR,                     'Itchy skin rash',                'booked',     NULL, NOW() - INTERVAL 1 DAY,  NOW() - INTERVAL 1 DAY),
(4, 5, 3, CURDATE() - INTERVAL 20 DAY + INTERVAL 14 HOUR,   'Sneezing and runny nose',        'completed',  NULL, NOW() - INTERVAL 25 DAY, NOW() - INTERVAL 20 DAY),
(5, 6, 3, CURDATE() - INTERVAL 10 DAY + INTERVAL 10 HOUR,   'Headaches, blood pressure check','completed',  NULL, NOW() - INTERVAL 12 DAY, NOW() - INTERVAL 10 DAY),
(6, 4, 2, CURDATE() + INTERVAL 5 DAY + INTERVAL 13 HOUR,    'Lower back pain',                'booked',     NULL, NOW() - INTERVAL 1 DAY,  NOW() - INTERVAL 1 DAY),
(7, 5, 2, CURDATE() + INTERVAL 3 DAY + INTERVAL 14 HOUR,    'Follow-up after fever',          'booked',     NULL, NOW() - INTERVAL 1 DAY,  NOW() - INTERVAL 1 DAY);

INSERT INTO vitals (appointment_id, bp_systolic, bp_diastolic, pulse, temperature, weight_kg, recorded_by, recorded_at) VALUES
(1, 118, 76, 92, 38.2, 58.5, 4, CURDATE() + INTERVAL 8 HOUR + INTERVAL 55 MINUTE),
(4, 110, 70, 78, 36.8, 58.0, 4, CURDATE() - INTERVAL 20 DAY + INTERVAL 14 HOUR),
(5, 142, 92, 80, 36.6, 72.4, 4, CURDATE() - INTERVAL 10 DAY + INTERVAL 10 HOUR);

INSERT INTO consultations (appointment_id, doctor_id, diagnosis, prescription, advice, created_at) VALUES
(4, 3, 'Allergic rhinitis', 'Cetirizine 10 mg tablet, once a day for 7 days', 'Avoid dust; come back if it lasts more than 2 weeks.', CURDATE() - INTERVAL 20 DAY + INTERVAL 14 HOUR + INTERVAL 20 MINUTE),
(5, 3, 'Elevated blood pressure', NULL, 'Less salt, walk 30 minutes a day, recheck blood pressure in 4 weeks.', CURDATE() - INTERVAL 10 DAY + INTERVAL 10 HOUR + INTERVAL 25 MINUTE);

INSERT INTO audit_log (user_id, patient_id, email, event, details, ip_address, created_at) VALUES
(3, 5, NULL, 'record_viewed', 'appointment #4', '127.0.0.1', CURDATE() - INTERVAL 20 DAY + INTERVAL 14 HOUR + INTERVAL 5 MINUTE),
(3, 6, NULL, 'record_viewed', 'appointment #5', '127.0.0.1', CURDATE() - INTERVAL 10 DAY + INTERVAL 10 HOUR + INTERVAL 5 MINUTE),
(4, 5, NULL, 'vitals_recorded', 'appointment #1', '127.0.0.1', CURDATE() + INTERVAL 8 HOUR + INTERVAL 55 MINUTE);
