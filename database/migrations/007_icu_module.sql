-- Migration 007: Phase 2A — ICU Module Schema
-- Provides comprehensive Intensive Care Unit support built upon Core EHR, ADT, CPOE, MAR, and Accounting.

SET FOREIGN_KEY_CHECKS = 0;

-- 1. ICU Admissions
CREATE TABLE IF NOT EXISTS `icu_admissions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `admission_number` VARCHAR(30) UNIQUE NOT NULL,
  `patient_id` INT UNSIGNED NOT NULL,
  `encounter_id` INT UNSIGNED NULL,
  `admission_id` INT UNSIGNED NULL,
  `bed_id` INT UNSIGNED NOT NULL,
  `assigned_doctor_id` INT UNSIGNED NOT NULL,
  `admission_date` DATETIME NOT NULL,
  `discharge_date` DATETIME NULL,
  `ventilator_status` ENUM('None','Invasive','Non-Invasive','Weaning') NOT NULL DEFAULT 'None',
  `apache2_initial` INT NULL,
  `sofa_initial` INT NULL,
  `status` ENUM('Active','Stepped-Down','Discharged','Transferred','Deceased') NOT NULL DEFAULT 'Active',
  `discharge_disposition` ENUM('Ward','Home','Other Hospital','Morgue') NULL,
  `discharge_summary` TEXT NULL,
  `created_by` INT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NULL,
  INDEX `idx_icu_adm_patient` (`patient_id`),
  INDEX `idx_icu_adm_bed` (`bed_id`),
  INDEX `idx_icu_adm_status` (`status`),
  CONSTRAINT `fk_icu_adm_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_icu_adm_encounter` FOREIGN KEY (`encounter_id`) REFERENCES `clinical_encounters` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_icu_adm_admission` FOREIGN KEY (`admission_id`) REFERENCES `admissions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_icu_adm_bed` FOREIGN KEY (`bed_id`) REFERENCES `beds` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_icu_adm_doctor` FOREIGN KEY (`assigned_doctor_id`) REFERENCES `doctors` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. ICU Hourly Charts (Bedside Vitals, Neurological & Fluid Balance)
CREATE TABLE IF NOT EXISTS `icu_hourly_charts` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `icu_admission_id` INT UNSIGNED NOT NULL,
  `recorded_at` DATETIME NOT NULL,
  `recorded_by` INT UNSIGNED NOT NULL,
  `temperature_c` DECIMAL(4,1) NULL,
  `heart_rate` SMALLINT UNSIGNED NULL,
  `systolic_bp` SMALLINT UNSIGNED NULL,
  `diastolic_bp` SMALLINT UNSIGNED NULL,
  `mean_arterial_pressure` DECIMAL(5,1) NULL,
  `respiratory_rate` SMALLINT UNSIGNED NULL,
  `spo2` DECIMAL(4,1) NULL,
  `fio2_percent` SMALLINT UNSIGNED NULL,
  `gcs_eye` TINYINT UNSIGNED NULL,
  `gcs_verbal` TINYINT UNSIGNED NULL,
  `gcs_motor` TINYINT UNSIGNED NULL,
  `gcs_total` TINYINT UNSIGNED NULL,
  `pupils` VARCHAR(50) NULL,
  `iv_fluids_ml` INT NULL DEFAULT 0,
  `blood_products_ml` INT NULL DEFAULT 0,
  `urine_output_ml` INT NULL DEFAULT 0,
  `drain_output_ml` INT NULL DEFAULT 0,
  `blood_glucose_mgdl` DECIMAL(5,1) NULL,
  `clinical_notes` TEXT NULL,
  `created_at` DATETIME NOT NULL,
  INDEX `idx_icu_chart_lookup` (`icu_admission_id`, `recorded_at`),
  CONSTRAINT `fk_icu_chart_admission` FOREIGN KEY (`icu_admission_id`) REFERENCES `icu_admissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_icu_chart_user` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. ICU Devices Catalog
CREATE TABLE IF NOT EXISTS `icu_devices` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `device_code` VARCHAR(50) UNIQUE NOT NULL,
  `device_type` ENUM('Ventilator','Infusion Pump','CRRT','Monitor','Defibrillator','Other') NOT NULL,
  `model` VARCHAR(100) NOT NULL,
  `serial_number` VARCHAR(100) NULL,
  `status` ENUM('Available','In-Use','Maintenance','Decommissioned') NOT NULL DEFAULT 'Available',
  `last_maintenance_date` DATE NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NULL,
  INDEX `idx_icu_dev_status` (`status`),
  INDEX `idx_icu_dev_type` (`device_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. ICU Device Assignments (Connecting device to ICU patient bedside)
CREATE TABLE IF NOT EXISTS `icu_device_assignments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `icu_admission_id` INT UNSIGNED NOT NULL,
  `device_id` INT UNSIGNED NOT NULL,
  `assigned_by` INT UNSIGNED NOT NULL,
  `assigned_at` DATETIME NOT NULL,
  `removed_at` DATETIME NULL,
  `status` ENUM('Active','Detached') NOT NULL DEFAULT 'Active',
  `settings` TEXT NULL,
  `notes` VARCHAR(255) NULL,
  INDEX `idx_icu_dev_assign_lookup` (`icu_admission_id`, `status`),
  CONSTRAINT `fk_icu_assign_adm` FOREIGN KEY (`icu_admission_id`) REFERENCES `icu_admissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_icu_assign_device` FOREIGN KEY (`device_id`) REFERENCES `icu_devices` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_icu_assign_user` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. ICU Clinical Scores (SOFA, APACHE II, GCS Calculation Records)
CREATE TABLE IF NOT EXISTS `icu_scores` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `icu_admission_id` INT UNSIGNED NOT NULL,
  `score_type` ENUM('SOFA','APACHE_II','GCS') NOT NULL,
  `score_value` INT NOT NULL,
  `mortality_prediction_percent` DECIMAL(5,2) NULL,
  `parameters_json` TEXT NULL,
  `calculated_by` INT UNSIGNED NOT NULL,
  `calculated_at` DATETIME NOT NULL,
  `notes` TEXT NULL,
  INDEX `idx_icu_scores_lookup` (`icu_admission_id`, `score_type`),
  CONSTRAINT `fk_icu_score_adm` FOREIGN KEY (`icu_admission_id`) REFERENCES `icu_admissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_icu_score_user` FOREIGN KEY (`calculated_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. ICU Emergency Events & Critical Procedures
CREATE TABLE IF NOT EXISTS `icu_events` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `icu_admission_id` INT UNSIGNED NOT NULL,
  `event_type` ENUM('Cardiac Arrest','Intubation','Extubation','Code Blue','Defibrillation','Central Line Insertion','Arterial Line Insertion','Emergency Resuscitation','Other') NOT NULL,
  `event_time` DATETIME NOT NULL,
  `recorded_by` INT UNSIGNED NOT NULL,
  `details` TEXT NOT NULL,
  `outcome` ENUM('Resolved','Stabilized','Died','Ongoing') NOT NULL DEFAULT 'Stabilized',
  `created_at` DATETIME NOT NULL,
  INDEX `idx_icu_events_adm` (`icu_admission_id`),
  CONSTRAINT `fk_icu_event_adm` FOREIGN KEY (`icu_admission_id`) REFERENCES `icu_admissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_icu_event_user` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Seed ICU Devices
INSERT IGNORE INTO `icu_devices` (`device_code`, `device_type`, `model`, `serial_number`, `status`, `last_maintenance_date`, `created_at`) VALUES
('VENT-ICU-01', 'Ventilator', 'Hamilton-C6 Advanced Ventilator', 'HAM-60192', 'Available', CURDATE(), NOW()),
('VENT-ICU-02', 'Ventilator', 'Dräger Evita V800', 'DRG-88201', 'Available', CURDATE(), NOW()),
('VENT-ICU-03', 'Ventilator', 'Maquet SERVO-u', 'MAQ-41029', 'Available', CURDATE(), NOW()),
('PUMP-ICU-01', 'Infusion Pump', 'B. Braun Space Infusomat', 'BB-109283', 'Available', CURDATE(), NOW()),
('PUMP-ICU-02', 'Infusion Pump', 'Alaris Syringe Pump GH Plus', 'AL-772819', 'Available', CURDATE(), NOW()),
('PUMP-ICU-03', 'Infusion Pump', 'Baxter Sigma Spectrum', 'BX-490192', 'Available', CURDATE(), NOW()),
('CRRT-ICU-01', 'CRRT', 'Fresenius multiFiltratePRO', 'FMC-50192', 'Available', CURDATE(), NOW()),
('MON-ICU-01', 'Monitor', 'Philips IntelliVue MX800', 'PH-889102', 'Available', CURDATE(), NOW()),
('MON-ICU-02', 'Monitor', 'GE CARESCAPE B850', 'GE-309182', 'Available', CURDATE(), NOW()),
('DEFIB-ICU-01', 'Defibrillator', 'ZOLL R Series Plus', 'ZL-991023', 'Available', CURDATE(), NOW());

-- 8. Seed ICU Granular Permissions
INSERT IGNORE INTO `permissions` (`module`, `action`, `slug`, `display_name`, `description`) VALUES
('ICU', 'view', 'icu.view', 'View ICU Dashboard', 'View active ICU patients, vital charts, and equipment'),
('ICU', 'admit', 'icu.admit', 'Admit ICU Patient', 'Admit patient directly or transfer patient to ICU'),
('ICU', 'chart', 'icu.chart', 'Chart ICU Vitals', 'Record hourly vitals, GCS, and fluid intake/output'),
('ICU', 'devices', 'icu.devices', 'Manage ICU Devices', 'Attach, detach, and monitor mechanical ventilators and pumps'),
('ICU', 'scores', 'icu.scores', 'Calculate ICU Scores', 'Calculate and record SOFA, APACHE II, and neurological scores'),
('ICU', 'discharge', 'icu.discharge', 'Discharge ICU Patient', 'Step down or discharge patient from ICU');

-- Map ICU permissions to admin, doctor, and nurse roles
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r, `permissions` p
WHERE r.name IN ('admin', 'doctor') AND p.slug LIKE 'icu.%';

INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r, `permissions` p
WHERE r.name = 'nurse' AND p.slug IN ('icu.view', 'icu.chart', 'icu.devices');

SET FOREIGN_KEY_CHECKS = 1;
