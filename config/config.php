<?php
/**
 * Hospital Management System - Global Configuration
 */

// ── Application ──────────────────────────────────────────────
define('APP_NAME',    'Hospital Management System');
define('APP_NAME_AR', 'نظام إدارة المستشفى');
define('APP_VERSION', '1.0.0');
define('APP_URL',     'http://localhost/hms');
define('APP_ROOT',    dirname(__DIR__));
define('BASE_PATH',   APP_ROOT);
define('BASE_URL',    APP_URL);


// ── Paths ─────────────────────────────────────────────────────
define('VIEWS_PATH',    APP_ROOT . '/views/');
define('UPLOADS_PATH',  APP_ROOT . '/uploads/');

// ── Session ───────────────────────────────────────────────────
define('SESSION_TIMEOUT', 1800); // 30 minutes
define('SESSION_NAME',    'HMS_SESSION');

// ── Roles ─────────────────────────────────────────────────────
define('ROLE_ADMIN',        1);
define('ROLE_DOCTOR',       2);
define('ROLE_PATIENT',      3);
define('ROLE_LAB_STAFF',    4);
define('ROLE_PHARMACIST',   5);
define('ROLE_RECEPTIONIST', 6);
define('ROLE_SUPER_ADMIN',  7);
define('ROLE_NURSE',        8);
define('ROLE_RADIOLOGIST',  9);
define('ROLE_ACCOUNTANT',   10);
define('ROLE_STOREKEEPER',  11);

define('ROLE_NAMES', [
    ROLE_ADMIN        => 'System Administrator',
    ROLE_DOCTOR       => 'Doctor',
    ROLE_PATIENT      => 'Patient',
    ROLE_LAB_STAFF    => 'Laboratory Staff',
    ROLE_PHARMACIST   => 'Pharmacist',
    ROLE_RECEPTIONIST => 'Receptionist',
    ROLE_SUPER_ADMIN  => 'Super Administrator',
    ROLE_NURSE        => 'Nurse',
    ROLE_RADIOLOGIST  => 'Radiologist',
    ROLE_ACCOUNTANT   => 'Accountant',
    ROLE_STOREKEEPER  => 'Storekeeper',
]);


// ── Pagination ────────────────────────────────────────────────
define('RECORDS_PER_PAGE', 15);

// ── Date/Time ─────────────────────────────────────────────────
date_default_timezone_set('Asia/Riyadh');
define('DATE_FORMAT',      'd/m/Y');
define('DATETIME_FORMAT',  'd/m/Y H:i');
define('DB_DATE_FORMAT',   'Y-m-d');

// ── Error Handling ────────────────────────────────────────────
ini_set('display_errors', 1);   // Set to 0 in production
ini_set('log_errors',     1);
error_reporting(E_ALL);
