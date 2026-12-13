-- ============================================================
-- Hospital Management System - Database Schema
-- Database: hms_db
-- Engine: MariaDB 10.4 / MySQL 8.0
-- Charset: utf8mb4_unicode_ci
-- Created: 2024
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";

-- ============================================================
-- Database
-- ============================================================
CREATE DATABASE IF NOT EXISTS `hms_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `hms_db`;

-- ============================================================
-- 1. roles
-- ============================================================
CREATE TABLE IF NOT EXISTS `roles` (
  `id`          TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(50)      NOT NULL,
  `display_name`VARCHAR(100)     NOT NULL,
  `description` VARCHAR(255)     DEFAULT NULL,
  `created_at`  DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 2. users
-- ============================================================
CREATE TABLE IF NOT EXISTS `users` (
  `id`            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `role_id`       TINYINT UNSIGNED NOT NULL,
  `first_name`    VARCHAR(100)    NOT NULL,
  `last_name`     VARCHAR(100)    NOT NULL,
  `email`         VARCHAR(150)    NOT NULL,
  `password_hash` VARCHAR(255)    NOT NULL,
  `phone`         VARCHAR(20)     DEFAULT NULL,
  `gender`        ENUM('Male','Female','Other') DEFAULT NULL,
  `date_of_birth` DATE            DEFAULT NULL,
  `address`       TEXT            DEFAULT NULL,
  `avatar`        VARCHAR(255)    DEFAULT NULL,
  `status`        ENUM('Active','Inactive','Suspended') NOT NULL DEFAULT 'Active',
  `last_login`    DATETIME        DEFAULT NULL,
  `created_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role_id` (`role_id`),
  KEY `idx_users_status`  (`status`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 3. departments
-- ============================================================
CREATE TABLE IF NOT EXISTS `departments` (
  `id`          SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(150)      NOT NULL,
  `description` TEXT              DEFAULT NULL,
  `head_user_id`INT UNSIGNED      DEFAULT NULL COMMENT 'FK to users (doctor who heads this dept)',
  `phone`       VARCHAR(20)       DEFAULT NULL,
  `location`    VARCHAR(100)      DEFAULT NULL,
  `created_at`  DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_departments_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
ALTER TABLE `departments` ADD CONSTRAINT `fk_departments_head_user` FOREIGN KEY (`head_user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;
-- ============================================================
-- 4. doctors
-- ============================================================
CREATE TABLE IF NOT EXISTS `doctors` (
  `id`                 INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `user_id`            INT UNSIGNED    NOT NULL,
  `department_id`      SMALLINT UNSIGNED DEFAULT NULL,
  `specialization`     VARCHAR(150)    NOT NULL,
  `license_number`     VARCHAR(80)     DEFAULT NULL,
  `qualification`      VARCHAR(255)    DEFAULT NULL,
  `years_experience`   TINYINT UNSIGNED DEFAULT 0,
  `consultation_fee`   DECIMAL(10,2)   NOT NULL DEFAULT 0.00,
  `room_number`        VARCHAR(20)     DEFAULT NULL,
  `bio`                TEXT            DEFAULT NULL,
  `available_days`     VARCHAR(100)    DEFAULT NULL COMMENT 'e.g. Mon,Tue,Wed',
  `available_from`     TIME            DEFAULT NULL,
  `available_to`       TIME            DEFAULT NULL,
  `created_at`         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_doctors_user_id` (`user_id`),
  KEY `idx_doctors_department` (`department_id`),
  KEY `idx_doctors_specialization` (`specialization`),
  CONSTRAINT `fk_doctors_user`       FOREIGN KEY (`user_id`)       REFERENCES `users`       (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_doctors_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 5. patients
-- ============================================================
CREATE TABLE IF NOT EXISTS `patients` (
  `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`           INT UNSIGNED DEFAULT NULL COMMENT 'NULL if registered by staff without portal account',
  `patient_number`    VARCHAR(20)  NOT NULL COMMENT 'Unique hospital patient ID e.g. HMS-000001',
  `first_name`        VARCHAR(100) NOT NULL,
  `last_name`         VARCHAR(100) NOT NULL,
  `date_of_birth`     DATE         NOT NULL,
  `gender`            ENUM('Male','Female','Other') NOT NULL,
  `national_id`       VARCHAR(50)  DEFAULT NULL,
  `phone`             VARCHAR(20)  NOT NULL,
  `email`             VARCHAR(150) DEFAULT NULL,
  `address`           TEXT         DEFAULT NULL,
  `blood_type`        ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-','Unknown') NOT NULL DEFAULT 'Unknown',
  `allergies`         TEXT         DEFAULT NULL,
  `chronic_conditions`TEXT         DEFAULT NULL,
  `emergency_contact_name`  VARCHAR(150) DEFAULT NULL,
  `emergency_contact_phone` VARCHAR(20)  DEFAULT NULL,
  `insurance_provider`      VARCHAR(100) DEFAULT NULL,
  `insurance_number`        VARCHAR(80)  DEFAULT NULL,
  `status`            ENUM('Active','Inactive','Discharged','Deceased') NOT NULL DEFAULT 'Active',
  `registered_by`     INT UNSIGNED DEFAULT NULL COMMENT 'FK to users (staff who registered)',
  `created_at`        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_patients_patient_number` (`patient_number`),
  UNIQUE KEY `uq_patients_national_id`    (`national_id`),
  KEY `idx_patients_user_id`    (`user_id`),
  KEY `idx_patients_status`     (`status`),
  KEY `idx_patients_phone`      (`phone`),
  CONSTRAINT `fk_patients_user`          FOREIGN KEY (`user_id`)       REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_patients_registered_by` FOREIGN KEY (`registered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 6. appointments
-- ============================================================
CREATE TABLE IF NOT EXISTS `appointments` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id`     INT UNSIGNED NOT NULL,
  `doctor_id`      INT UNSIGNED NOT NULL,
  `appointment_date` DATE       NOT NULL,
  `appointment_time` TIME       NOT NULL,
  `duration_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  `reason`         TEXT         DEFAULT NULL,
  `status`         ENUM('Scheduled','Completed','Cancelled','No-Show') NOT NULL DEFAULT 'Scheduled',
  `notes`          TEXT         DEFAULT NULL,
  `created_by`     INT UNSIGNED DEFAULT NULL,
  `created_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_appointments_patient`   (`patient_id`),
  KEY `idx_appointments_doctor`    (`doctor_id`),
  KEY `idx_appointments_date`      (`appointment_date`),
  KEY `idx_appointments_status`    (`status`),
  CONSTRAINT `fk_appointments_patient`    FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_appointments_doctor`     FOREIGN KEY (`doctor_id`)  REFERENCES `doctors`  (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_appointments_created_by` FOREIGN KEY (`created_by`) REFERENCES `users`    (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 7. prescriptions
-- ============================================================
CREATE TABLE IF NOT EXISTS `prescriptions` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id`  INT UNSIGNED NOT NULL,
  `doctor_id`   INT UNSIGNED NOT NULL,
  `appointment_id` INT UNSIGNED DEFAULT NULL,
  `diagnosis`   TEXT         NOT NULL,
  `notes`       TEXT         DEFAULT NULL,
  `issued_date` DATE         NOT NULL,
  `status`      ENUM('Active','Fulfilled','Cancelled') NOT NULL DEFAULT 'Active',
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_prescriptions_patient`     (`patient_id`),
  KEY `idx_prescriptions_doctor`      (`doctor_id`),
  KEY `idx_prescriptions_appointment` (`appointment_id`),
  CONSTRAINT `fk_prescriptions_patient`     FOREIGN KEY (`patient_id`)    REFERENCES `patients`     (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_prescriptions_doctor`      FOREIGN KEY (`doctor_id`)     REFERENCES `doctors`      (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_prescriptions_appointment` FOREIGN KEY (`appointment_id`)REFERENCES `appointments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 8. medicines
-- ============================================================
CREATE TABLE IF NOT EXISTS `medicines` (
  `id`              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `generic_name`    VARCHAR(200)    NOT NULL,
  `brand_name`      VARCHAR(200)    DEFAULT NULL,
  `category`        VARCHAR(100)    DEFAULT NULL,
  `dosage_form`     ENUM('Tablet','Capsule','Syrup','Injection','Cream','Drops','Inhaler','Suppository','Patch','Other') NOT NULL DEFAULT 'Tablet',
  `strength`        VARCHAR(50)     DEFAULT NULL COMMENT 'e.g. 500mg, 10mg/5ml',
  `unit`            VARCHAR(30)     NOT NULL DEFAULT 'Tablet',
  `unit_price`      DECIMAL(10,2)   NOT NULL DEFAULT 0.00,
  `stock_quantity`  INT UNSIGNED    NOT NULL DEFAULT 0,
  `reorder_level`   INT UNSIGNED    NOT NULL DEFAULT 10,
  `expiry_date`     DATE            DEFAULT NULL,
  `manufacturer`    VARCHAR(200)    DEFAULT NULL,
  `description`     TEXT            DEFAULT NULL,
  `status`          ENUM('Available','Out of Stock','Discontinued') NOT NULL DEFAULT 'Available',
  `created_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_medicines_generic_name` (`generic_name`),
  KEY `idx_medicines_status`       (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 9. prescription_items
-- ============================================================
CREATE TABLE IF NOT EXISTS `prescription_items` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `prescription_id` INT UNSIGNED NOT NULL,
  `medicine_id`     INT UNSIGNED NOT NULL,
  `dosage`          VARCHAR(100) NOT NULL COMMENT 'e.g. 500mg',
  `frequency`       VARCHAR(100) NOT NULL COMMENT 'e.g. Twice daily',
  `duration_days`   TINYINT UNSIGNED NOT NULL DEFAULT 7,
  `quantity`        SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `instructions`    TEXT         DEFAULT NULL COMMENT 'e.g. Take after meals',
  `created_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_prescription_items_presc` (`prescription_id`),
  KEY `idx_prescription_items_med`   (`medicine_id`),
  CONSTRAINT `fk_prescription_items_prescription` FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_prescription_items_medicine`     FOREIGN KEY (`medicine_id`)     REFERENCES `medicines`     (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 10. laboratory_tests (catalog)
-- ============================================================
CREATE TABLE IF NOT EXISTS `laboratory_tests` (
  `id`              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `name`            VARCHAR(200)  NOT NULL,
  `category`        VARCHAR(100)  DEFAULT NULL COMMENT 'e.g. Hematology, Biochemistry',
  `description`     TEXT          DEFAULT NULL,
  `normal_range`    VARCHAR(200)  DEFAULT NULL,
  `unit`            VARCHAR(50)   DEFAULT NULL,
  `price`           DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `turnaround_hours`TINYINT UNSIGNED NOT NULL DEFAULT 24,
  `status`          ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at`      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_lab_tests_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 11. laboratory_requests
-- ============================================================
CREATE TABLE IF NOT EXISTS `laboratory_requests` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id`      INT UNSIGNED NOT NULL,
  `doctor_id`       INT UNSIGNED NOT NULL,
  `appointment_id`  INT UNSIGNED DEFAULT NULL,
  `test_id`         INT UNSIGNED NOT NULL,
  `requested_date`  DATE         NOT NULL,
  `priority`        ENUM('Routine','Urgent','Stat') NOT NULL DEFAULT 'Routine',
  `clinical_notes`  TEXT         DEFAULT NULL,
  `status`          ENUM('Pending','In-Progress','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  `technician_id`   INT UNSIGNED DEFAULT NULL,
  `created_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_lab_req_patient`  (`patient_id`),
  KEY `idx_lab_req_doctor`   (`doctor_id`),
  KEY `idx_lab_req_test`     (`test_id`),
  KEY `idx_lab_req_status`   (`status`),
  CONSTRAINT `fk_lab_req_patient`     FOREIGN KEY (`patient_id`)    REFERENCES `patients`         (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_lab_req_doctor`      FOREIGN KEY (`doctor_id`)     REFERENCES `doctors`          (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_lab_req_appointment` FOREIGN KEY (`appointment_id`)REFERENCES `appointments`     (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_lab_req_test`        FOREIGN KEY (`test_id`)       REFERENCES `laboratory_tests` (`id`),
  CONSTRAINT `fk_lab_req_tech`        FOREIGN KEY (`technician_id`) REFERENCES `users`            (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 12. laboratory_results
-- ============================================================
CREATE TABLE IF NOT EXISTS `laboratory_results` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `request_id`      INT UNSIGNED NOT NULL,
  `result_value`    TEXT         NOT NULL,
  `result_unit`     VARCHAR(50)  DEFAULT NULL,
  `is_abnormal`     TINYINT(1)   NOT NULL DEFAULT 0,
  `technician_notes`TEXT         DEFAULT NULL,
  `reported_by`     INT UNSIGNED DEFAULT NULL,
  `reported_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_lab_result_request` (`request_id`),
  KEY `idx_lab_result_reported_by` (`reported_by`),
  CONSTRAINT `fk_lab_result_request`     FOREIGN KEY (`request_id`) REFERENCES `laboratory_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_lab_result_reported_by` FOREIGN KEY (`reported_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 13. invoices
-- ============================================================
CREATE TABLE IF NOT EXISTS `invoices` (
  `id`              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `invoice_number`  VARCHAR(30)     NOT NULL COMMENT 'e.g. INV-2024-000001',
  `patient_id`      INT UNSIGNED    NOT NULL,
  `appointment_id`  INT UNSIGNED    DEFAULT NULL,
  `subtotal`        DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
  `discount`        DECIMAL(10,2)   NOT NULL DEFAULT 0.00,
  `tax`             DECIMAL(10,2)   NOT NULL DEFAULT 0.00,
  `total_amount`    DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
  `amount_paid`     DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
  `payment_status`  ENUM('Unpaid','Partial','Paid','Cancelled') NOT NULL DEFAULT 'Unpaid',
  `payment_method`  ENUM('Cash','Card','Insurance','Bank Transfer') DEFAULT NULL,
  `issued_date`     DATE            NOT NULL,
  `due_date`        DATE            DEFAULT NULL,
  `paid_date`       DATE            DEFAULT NULL,
  `notes`           TEXT            DEFAULT NULL,
  `created_by`      INT UNSIGNED    DEFAULT NULL,
  `created_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_invoices_number` (`invoice_number`),
  KEY `idx_invoices_patient`        (`patient_id`),
  KEY `idx_invoices_appointment`    (`appointment_id`),
  KEY `idx_invoices_payment_status` (`payment_status`),
  CONSTRAINT `fk_invoices_patient`     FOREIGN KEY (`patient_id`)    REFERENCES `patients`     (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_invoices_appointment` FOREIGN KEY (`appointment_id`)REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_invoices_created_by`  FOREIGN KEY (`created_by`)    REFERENCES `users`        (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 14. invoice_items
-- ============================================================
CREATE TABLE IF NOT EXISTS `invoice_items` (
  `id`           INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `invoice_id`   INT UNSIGNED    NOT NULL,
  `item_type`    ENUM('Consultation','Medication','Lab Test','Room Charge','Other') NOT NULL,
  `description`  VARCHAR(255)    NOT NULL,
  `quantity`     SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `unit_price`   DECIMAL(10,2)   NOT NULL DEFAULT 0.00,
  `total_price`  DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
  `created_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_invoice_items_invoice` (`invoice_id`),
  CONSTRAINT `fk_invoice_items_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 15. audit_logs
-- ============================================================
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED    DEFAULT NULL,
  `action`      VARCHAR(100)    NOT NULL,
  `module`      VARCHAR(100)    DEFAULT NULL,
  `record_id`   INT UNSIGNED    DEFAULT NULL,
  `ip_address`  VARCHAR(45)     DEFAULT NULL,
  `user_agent`  VARCHAR(500)    DEFAULT NULL,
  `details`     TEXT            DEFAULT NULL,
  `created_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_user_id`   (`user_id`),
  KEY `idx_audit_action`    (`action`),
  KEY `idx_audit_created_at`(`created_at`),
  CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
