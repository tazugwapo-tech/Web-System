-- ═══════════════════════════════════════════════════════════════════════
--  LunasCare Booking — Access Control Bug Hunt
--  Creates TWO databases with the same tables and the same demo data:
--    lunas_hunt_vulnerable  → used by vulnerable/
--    lunas_hunt_fixed       → used by fixed/
--  so an attack on one build never changes the other.
--  The only difference: lab-result PDFs are stored under counter names (LAB-2026-0001.pdf)
--  in the vulnerable build and under random names in the fixed build (see BUG-02).
--
--  phpMyAdmin → Import → choose this file → Go.   Or:  mysql -u root < database.sql
--  Re-import at any time to reset the demo. All people and records are fictional.
-- ═══════════════════════════════════════════════════════════════════════
SET time_zone = '+08:00';

-- ─────────────────────────────────────────────────────────────
--  lunas_hunt_vulnerable
-- ─────────────────────────────────────────────────────────────
DROP DATABASE IF EXISTS lunas_hunt_vulnerable;
CREATE DATABASE lunas_hunt_vulnerable CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lunas_hunt_vulnerable;

CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(100) NOT NULL,
    email         VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('patient', 'doctor', 'admin') NOT NULL DEFAULT 'patient',
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,
    birthdate     DATE         NULL,
    phone         VARCHAR(20)  NULL,
    created_at    DATETIME     NOT NULL,
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE appointments (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id   INT UNSIGNED NOT NULL,
    doctor_id    INT UNSIGNED NOT NULL,
    scheduled_at DATETIME     NOT NULL,
    reason       VARCHAR(200) NOT NULL,
    status       ENUM('booked', 'completed', 'cancelled') NOT NULL DEFAULT 'booked',
    created_at   DATETIME     NOT NULL,
    updated_at   DATETIME     NOT NULL,
    -- one patient per doctor per hour; a cancelled visit frees its slot (NULL may repeat)
    slot_key     DATETIME AS (IF(status = 'cancelled', NULL, scheduled_at)) STORED,
    UNIQUE KEY uq_doctor_slot (doctor_id, slot_key),
    KEY idx_appt_patient (patient_id, scheduled_at),
    CONSTRAINT fk_appt_patient FOREIGN KEY (patient_id) REFERENCES users (id),
    CONSTRAINT fk_appt_doctor  FOREIGN KEY (doctor_id)  REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE consultations (
    appointment_id INT UNSIGNED  NOT NULL PRIMARY KEY,
    diagnosis      VARCHAR(255)  NOT NULL,
    prescription   VARCHAR(500)  NULL,
    notes          VARCHAR(1000) NULL,
    written_by     INT UNSIGNED  NOT NULL,
    updated_at     DATETIME      NOT NULL,
    CONSTRAINT fk_consult_appt FOREIGN KEY (appointment_id) REFERENCES appointments (id) ON DELETE CASCADE,
    CONSTRAINT fk_consult_by   FOREIGN KEY (written_by)     REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE lab_results (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id     INT UNSIGNED NOT NULL,
    appointment_id INT UNSIGNED NULL,
    test_name      VARCHAR(120) NOT NULL,
    file_name      VARCHAR(100) NOT NULL,
    released_at    DATETIME     NOT NULL,
    UNIQUE KEY uq_lab_file (file_name),
    KEY idx_lab_patient (patient_id),
    CONSTRAINT fk_lab_patient FOREIGN KEY (patient_id)     REFERENCES users (id),
    CONSTRAINT fk_lab_appt    FOREIGN KEY (appointment_id) REFERENCES appointments (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Everyone's password: kape at pandesal
INSERT INTO users (id, full_name, email, password_hash, role, birthdate, phone, created_at) VALUES
(1, 'Rhea Gonzales', 'admin@lunasbook.test', '$argon2id$v=19$m=19456,t=2,p=1$UVN1ZjBzN0xzNVNoQXFNRA$A+YRZBGJ1WlANlI1lYz1WevSN3sm8Z+qUI4E9QtPhdc', 'admin', '1985-02-20', '0917 555 0101', NOW() - INTERVAL 119 DAY),
(2, 'Dr. Ramon Villanueva', 'dr.villanueva@lunasbook.test', '$argon2id$v=19$m=19456,t=2,p=1$UVN1ZjBzN0xzNVNoQXFNRA$A+YRZBGJ1WlANlI1lYz1WevSN3sm8Z+qUI4E9QtPhdc', 'doctor', '1972-07-08', '0917 555 0102', NOW() - INTERVAL 118 DAY),
(3, 'Dr. Liza Tan', 'dr.tan@lunasbook.test', '$argon2id$v=19$m=19456,t=2,p=1$UVN1ZjBzN0xzNVNoQXFNRA$A+YRZBGJ1WlANlI1lYz1WevSN3sm8Z+qUI4E9QtPhdc', 'doctor', '1980-11-23', '0917 555 0103', NOW() - INTERVAL 117 DAY),
(4, 'Dr. Mark Cruz', 'dr.cruz@lunasbook.test', '$argon2id$v=19$m=19456,t=2,p=1$UVN1ZjBzN0xzNVNoQXFNRA$A+YRZBGJ1WlANlI1lYz1WevSN3sm8Z+qUI4E9QtPhdc', 'doctor', '1983-04-30', '0917 555 0104', NOW() - INTERVAL 116 DAY),
(5, 'Kiko Mendoza', 'kiko@lunasbook.test', '$argon2id$v=19$m=19456,t=2,p=1$UVN1ZjBzN0xzNVNoQXFNRA$A+YRZBGJ1WlANlI1lYz1WevSN3sm8Z+qUI4E9QtPhdc', 'patient', '2001-06-12', '0917 555 0105', NOW() - INTERVAL 115 DAY),
(6, 'Lea Bautista', 'lea@lunasbook.test', '$argon2id$v=19$m=19456,t=2,p=1$UVN1ZjBzN0xzNVNoQXFNRA$A+YRZBGJ1WlANlI1lYz1WevSN3sm8Z+qUI4E9QtPhdc', 'patient', '1998-03-14', '0917 555 0106', NOW() - INTERVAL 114 DAY),
(7, 'Nonoy Ramos', 'nonoy@lunasbook.test', '$argon2id$v=19$m=19456,t=2,p=1$UVN1ZjBzN0xzNVNoQXFNRA$A+YRZBGJ1WlANlI1lYz1WevSN3sm8Z+qUI4E9QtPhdc', 'patient', '1960-09-02', '0917 555 0107', NOW() - INTERVAL 113 DAY);

-- Dates are relative to the moment you import, so the demo always has past, today's and upcoming visits.
INSERT INTO appointments (id, patient_id, doctor_id, scheduled_at, reason, status, created_at, updated_at) VALUES
(1, 6, 2, CURDATE() - INTERVAL 20 DAY + INTERVAL 14 HOUR, 'Always thirsty and tired, going to the bathroom often', 'completed', NOW() - INTERVAL 25 DAY, CURDATE() - INTERVAL 20 DAY + INTERVAL 15 HOUR),
(2, 5, 3, CURDATE() - INTERVAL 7 DAY + INTERVAL 10 HOUR, 'Stomach ache and loose stools since yesterday', 'completed', NOW() - INTERVAL 8 DAY, CURDATE() - INTERVAL 7 DAY + INTERVAL 11 HOUR),
(3, 5, 3, DATE_FORMAT(NOW() + INTERVAL 6 HOUR, '%Y-%m-%d %H:00:00'), 'Follow-up: still feeling weak', 'booked', NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 2 DAY),
(4, 5, 2, CURDATE() + INTERVAL 3 DAY + INTERVAL 10 HOUR, 'Medical certificate for work', 'booked', NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY),
(5, 6, 2, CURDATE() + INTERVAL 2 DAY + INTERVAL 9 HOUR, 'Diabetes follow-up', 'booked', NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 3 DAY),
(6, 7, 2, CURDATE() + INTERVAL 11 HOUR, 'Blood pressure check', 'booked', NOW() - INTERVAL 4 DAY, NOW() - INTERVAL 4 DAY),
(7, 7, 4, CURDATE() - INTERVAL 5 DAY + INTERVAL 15 HOUR, 'Twisted ankle playing basketball', 'completed', NOW() - INTERVAL 6 DAY, CURDATE() - INTERVAL 5 DAY + INTERVAL 16 HOUR);

INSERT INTO consultations (appointment_id, diagnosis, prescription, notes, written_by, updated_at) VALUES
(1, 'Type 2 diabetes mellitus (new diagnosis)', 'Metformin 500 mg tablet, twice a day after meals', 'HbA1c 7.8%. Less rice and sweet drinks, walk 30 minutes a day. Recheck in 3 months.', 2, CURDATE() - INTERVAL 20 DAY + INTERVAL 15 HOUR),
(2, 'Acute gastroenteritis', 'Oral rehydration salts after every loose stool', 'Drink plenty of fluids. Come back if you get a fever or see blood in the stool.', 3, CURDATE() - INTERVAL 7 DAY + INTERVAL 11 HOUR),
(7, 'Ankle sprain, grade 1', 'Paracetamol 500 mg every 6 hours as needed for pain', 'Rest, ice, compression and elevation for 3 days.', 4, CURDATE() - INTERVAL 5 DAY + INTERVAL 16 HOUR);

INSERT INTO lab_results (id, patient_id, appointment_id, test_name, file_name, released_at) VALUES
(1, 6, 1,    'HbA1c and fasting blood sugar', 'LAB-2026-0001.pdf', CURDATE() - INTERVAL 20 DAY + INTERVAL 17 HOUR),
(2, 5, 2,    'Complete blood count (CBC)',    'LAB-2026-0002.pdf', CURDATE() - INTERVAL 7 DAY + INTERVAL 13 HOUR),
(3, 7, NULL, 'Lipid profile',                 'LAB-2026-0003.pdf', CURDATE() - INTERVAL 12 DAY + INTERVAL 11 HOUR),
(4, 6, 1,    'Lipid profile',                 'LAB-2026-0004.pdf', CURDATE() - INTERVAL 19 DAY + INTERVAL 10 HOUR);

-- ─────────────────────────────────────────────────────────────
--  lunas_hunt_fixed
-- ─────────────────────────────────────────────────────────────
DROP DATABASE IF EXISTS lunas_hunt_fixed;
CREATE DATABASE lunas_hunt_fixed CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lunas_hunt_fixed;

CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(100) NOT NULL,
    email         VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('patient', 'doctor', 'admin') NOT NULL DEFAULT 'patient',
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,
    birthdate     DATE         NULL,
    phone         VARCHAR(20)  NULL,
    created_at    DATETIME     NOT NULL,
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE appointments (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id   INT UNSIGNED NOT NULL,
    doctor_id    INT UNSIGNED NOT NULL,
    scheduled_at DATETIME     NOT NULL,
    reason       VARCHAR(200) NOT NULL,
    status       ENUM('booked', 'completed', 'cancelled') NOT NULL DEFAULT 'booked',
    created_at   DATETIME     NOT NULL,
    updated_at   DATETIME     NOT NULL,
    -- one patient per doctor per hour; a cancelled visit frees its slot (NULL may repeat)
    slot_key     DATETIME AS (IF(status = 'cancelled', NULL, scheduled_at)) STORED,
    UNIQUE KEY uq_doctor_slot (doctor_id, slot_key),
    KEY idx_appt_patient (patient_id, scheduled_at),
    CONSTRAINT fk_appt_patient FOREIGN KEY (patient_id) REFERENCES users (id),
    CONSTRAINT fk_appt_doctor  FOREIGN KEY (doctor_id)  REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE consultations (
    appointment_id INT UNSIGNED  NOT NULL PRIMARY KEY,
    diagnosis      VARCHAR(255)  NOT NULL,
    prescription   VARCHAR(500)  NULL,
    notes          VARCHAR(1000) NULL,
    written_by     INT UNSIGNED  NOT NULL,
    updated_at     DATETIME      NOT NULL,
    CONSTRAINT fk_consult_appt FOREIGN KEY (appointment_id) REFERENCES appointments (id) ON DELETE CASCADE,
    CONSTRAINT fk_consult_by   FOREIGN KEY (written_by)     REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE lab_results (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id     INT UNSIGNED NOT NULL,
    appointment_id INT UNSIGNED NULL,
    test_name      VARCHAR(120) NOT NULL,
    file_name      VARCHAR(100) NOT NULL,
    released_at    DATETIME     NOT NULL,
    UNIQUE KEY uq_lab_file (file_name),
    KEY idx_lab_patient (patient_id),
    CONSTRAINT fk_lab_patient FOREIGN KEY (patient_id)     REFERENCES users (id),
    CONSTRAINT fk_lab_appt    FOREIGN KEY (appointment_id) REFERENCES appointments (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Everyone's password: kape at pandesal
INSERT INTO users (id, full_name, email, password_hash, role, birthdate, phone, created_at) VALUES
(1, 'Rhea Gonzales', 'admin@lunasbook.test', '$argon2id$v=19$m=19456,t=2,p=1$UVN1ZjBzN0xzNVNoQXFNRA$A+YRZBGJ1WlANlI1lYz1WevSN3sm8Z+qUI4E9QtPhdc', 'admin', '1985-02-20', '0917 555 0101', NOW() - INTERVAL 119 DAY),
(2, 'Dr. Ramon Villanueva', 'dr.villanueva@lunasbook.test', '$argon2id$v=19$m=19456,t=2,p=1$UVN1ZjBzN0xzNVNoQXFNRA$A+YRZBGJ1WlANlI1lYz1WevSN3sm8Z+qUI4E9QtPhdc', 'doctor', '1972-07-08', '0917 555 0102', NOW() - INTERVAL 118 DAY),
(3, 'Dr. Liza Tan', 'dr.tan@lunasbook.test', '$argon2id$v=19$m=19456,t=2,p=1$UVN1ZjBzN0xzNVNoQXFNRA$A+YRZBGJ1WlANlI1lYz1WevSN3sm8Z+qUI4E9QtPhdc', 'doctor', '1980-11-23', '0917 555 0103', NOW() - INTERVAL 117 DAY),
(4, 'Dr. Mark Cruz', 'dr.cruz@lunasbook.test', '$argon2id$v=19$m=19456,t=2,p=1$UVN1ZjBzN0xzNVNoQXFNRA$A+YRZBGJ1WlANlI1lYz1WevSN3sm8Z+qUI4E9QtPhdc', 'doctor', '1983-04-30', '0917 555 0104', NOW() - INTERVAL 116 DAY),
(5, 'Kiko Mendoza', 'kiko@lunasbook.test', '$argon2id$v=19$m=19456,t=2,p=1$UVN1ZjBzN0xzNVNoQXFNRA$A+YRZBGJ1WlANlI1lYz1WevSN3sm8Z+qUI4E9QtPhdc', 'patient', '2001-06-12', '0917 555 0105', NOW() - INTERVAL 115 DAY),
(6, 'Lea Bautista', 'lea@lunasbook.test', '$argon2id$v=19$m=19456,t=2,p=1$UVN1ZjBzN0xzNVNoQXFNRA$A+YRZBGJ1WlANlI1lYz1WevSN3sm8Z+qUI4E9QtPhdc', 'patient', '1998-03-14', '0917 555 0106', NOW() - INTERVAL 114 DAY),
(7, 'Nonoy Ramos', 'nonoy@lunasbook.test', '$argon2id$v=19$m=19456,t=2,p=1$UVN1ZjBzN0xzNVNoQXFNRA$A+YRZBGJ1WlANlI1lYz1WevSN3sm8Z+qUI4E9QtPhdc', 'patient', '1960-09-02', '0917 555 0107', NOW() - INTERVAL 113 DAY);

-- Dates are relative to the moment you import, so the demo always has past, today's and upcoming visits.
INSERT INTO appointments (id, patient_id, doctor_id, scheduled_at, reason, status, created_at, updated_at) VALUES
(1, 6, 2, CURDATE() - INTERVAL 20 DAY + INTERVAL 14 HOUR, 'Always thirsty and tired, going to the bathroom often', 'completed', NOW() - INTERVAL 25 DAY, CURDATE() - INTERVAL 20 DAY + INTERVAL 15 HOUR),
(2, 5, 3, CURDATE() - INTERVAL 7 DAY + INTERVAL 10 HOUR, 'Stomach ache and loose stools since yesterday', 'completed', NOW() - INTERVAL 8 DAY, CURDATE() - INTERVAL 7 DAY + INTERVAL 11 HOUR),
(3, 5, 3, DATE_FORMAT(NOW() + INTERVAL 6 HOUR, '%Y-%m-%d %H:00:00'), 'Follow-up: still feeling weak', 'booked', NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 2 DAY),
(4, 5, 2, CURDATE() + INTERVAL 3 DAY + INTERVAL 10 HOUR, 'Medical certificate for work', 'booked', NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY),
(5, 6, 2, CURDATE() + INTERVAL 2 DAY + INTERVAL 9 HOUR, 'Diabetes follow-up', 'booked', NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 3 DAY),
(6, 7, 2, CURDATE() + INTERVAL 11 HOUR, 'Blood pressure check', 'booked', NOW() - INTERVAL 4 DAY, NOW() - INTERVAL 4 DAY),
(7, 7, 4, CURDATE() - INTERVAL 5 DAY + INTERVAL 15 HOUR, 'Twisted ankle playing basketball', 'completed', NOW() - INTERVAL 6 DAY, CURDATE() - INTERVAL 5 DAY + INTERVAL 16 HOUR);

INSERT INTO consultations (appointment_id, diagnosis, prescription, notes, written_by, updated_at) VALUES
(1, 'Type 2 diabetes mellitus (new diagnosis)', 'Metformin 500 mg tablet, twice a day after meals', 'HbA1c 7.8%. Less rice and sweet drinks, walk 30 minutes a day. Recheck in 3 months.', 2, CURDATE() - INTERVAL 20 DAY + INTERVAL 15 HOUR),
(2, 'Acute gastroenteritis', 'Oral rehydration salts after every loose stool', 'Drink plenty of fluids. Come back if you get a fever or see blood in the stool.', 3, CURDATE() - INTERVAL 7 DAY + INTERVAL 11 HOUR),
(7, 'Ankle sprain, grade 1', 'Paracetamol 500 mg every 6 hours as needed for pain', 'Rest, ice, compression and elevation for 3 days.', 4, CURDATE() - INTERVAL 5 DAY + INTERVAL 16 HOUR);

INSERT INTO lab_results (id, patient_id, appointment_id, test_name, file_name, released_at) VALUES
(1, 6, 1,    'HbA1c and fasting blood sugar', '7deb7cdc8affac6e3970451fe85ea2db.pdf', CURDATE() - INTERVAL 20 DAY + INTERVAL 17 HOUR),
(2, 5, 2,    'Complete blood count (CBC)',    '7bef91d3eb3355e10a7a975fddc0c46f.pdf', CURDATE() - INTERVAL 7 DAY + INTERVAL 13 HOUR),
(3, 7, NULL, 'Lipid profile',                 'c2db771f70f87737932a3ecbf3b2a63e.pdf', CURDATE() - INTERVAL 12 DAY + INTERVAL 11 HOUR),
(4, 6, 1,    'Lipid profile',                 '3dd9970a740094040af9f023e6cac84e.pdf', CURDATE() - INTERVAL 19 DAY + INTERVAL 10 HOUR);
