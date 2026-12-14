<?php
/**
 * LunasCare Clinic Dashboard — settings.
 * XAMPP's default MySQL account is "root" with an EMPTY password. Change DB_PASS if yours has one.
 */
const APP_NAME  = 'LunasCare Clinic';
const APP_DEBUG = false;          // true shows error details — never on a live server
const DEMO_MODE = true;           // true shows the demo accounts on the sign-in page

const DB_HOST = 'localhost';
const DB_PORT = 3306;
const DB_NAME = 'lunas_clinic_db';
const DB_USER = 'root';
const DB_PASS = '';

const SESSION_COOKIE    = 'LUNAS_CLINIC';
const IDLE_MINUTES      = 30;
const MAX_HOURS         = 10;     // a clinic shift
const FAILED_LOGIN_MAX  = 5;      // wrong passwords within LOCK_MINUTES → locked for LOCK_MINUTES
const LOCK_MINUTES      = 15;
const PASSWORD_MIN      = 15;     // NIST SP 800-63B-4 minimum when the password is the only factor
const ARGON2_OPTIONS    = ['memory_cost' => 19456, 'time_cost' => 2, 'threads' => 1];   // OWASP baseline

const CANCEL_HOURS_BEFORE = 24;   // patients may cancel up to 24 hours before the appointment
const CLINIC_HOURS = ['09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '16:00'];

// NIST RBAC "Static Separation of Duty": no single person may hold both roles of a pair.
// The person who manages accounts must not also be able to write prescriptions.
const ROLE_CONFLICTS = [['admin', 'doctor']];

date_default_timezone_set('Asia/Manila');
