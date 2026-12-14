<?php
// LunasCare Booking — settings. XAMPP defaults: MySQL user "root" with an empty password.

const APP_NAME = 'LunasCare Booking';
const BUILD    = 'vulnerable';            // only changes the banner at the top of every page

const DB_HOST = 'localhost';
const DB_PORT = 3306;
const DB_NAME = 'lunas_hunt_vulnerable';
const DB_USER = 'root';
const DB_PASS = '';

const SESSION_NAME = 'LUNAS_HUNT_VULN';   // each build has its own cookie, so both can be open at once
const IDLE_MINUTES = 30;

const ROLES        = ['patient', 'doctor', 'admin'];
const PASSWORD_MIN = 15;                  // NIST SP 800-63B-4: 15+ characters, no composition rules
const PASSWORD_MAX = 128;
const ARGON2_OPTIONS = ['memory_cost' => 19456, 'time_cost' => 2, 'threads' => 1];   // OWASP baseline for Argon2id

const CANCEL_HOURS = 24;                  // patients may cancel online until 24 hours before the visit
const CLINIC_SLOTS = ['09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '16:00'];
