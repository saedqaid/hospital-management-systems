-- Migration 008: Phase A — ICU Hardening & Clinical Care Plan
-- Enforces clinical safety, decouples severity scores from predictions, adds ICU Care Plans.

SET FOREIGN_KEY_CHECKS = 0;

-- 1. ICU Clinical Care Plans
CREATE TABLE IF NOT EXISTS `icu_care_plans` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `icu_admission_id` INT UNSIGNED NOT NULL,
  `plan_date` DATE NOT NULL,
  `target_goals` TEXT NOT NULL,
  `ventilation_strategy` VARCHAR(255) NULL,
  `sedation_target` VARCHAR(100) NULL,
  `nutrition_plan` VARCHAR(255) NULL,
  `fluid_balance_target` VARCHAR(100) NULL,
  `weaning_readiness` ENUM('Not Ready','Assessing','Weaning Active','Extubated') NOT NULL DEFAULT 'Not Ready',
  `code_status` ENUM('Full Code','DNR','DNI','Comfort Care Only') NOT NULL DEFAULT 'Full Code',
  `reviewed_by` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NULL,
  INDEX `idx_icu_care_adm` (`icu_admission_id`, `plan_date`),
  CONSTRAINT `fk_icu_care_adm` FOREIGN KEY (`icu_admission_id`) REFERENCES `icu_admissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_icu_care_user` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Enhance icu_scores with model versioning and clinical safety classification
ALTER TABLE `icu_scores` 
  ADD COLUMN IF NOT EXISTS `model_version` VARCHAR(50) NOT NULL DEFAULT 'Cohort Benchmark' AFTER `score_type`,
  ADD COLUMN IF NOT EXISTS `clinical_interpretation` VARCHAR(255) NULL AFTER `mortality_prediction_percent`,
  ADD COLUMN IF NOT EXISTS `is_individual_prediction` TINYINT(1) NOT NULL DEFAULT 0 AFTER `clinical_interpretation`;

-- 3. Enhance icu_devices with integration status (Differentiating Assignment vs Real-Time Hardware Driver)
ALTER TABLE `icu_devices`
  ADD COLUMN IF NOT EXISTS `integration_status` ENUM('NOT_CONNECTED','DIRECT_INTERFACE','HL7_BRIDGE') NOT NULL DEFAULT 'NOT_CONNECTED' AFTER `status`,
  ADD COLUMN IF NOT EXISTS `interface_protocol` VARCHAR(50) NULL AFTER `integration_status`;

SET FOREIGN_KEY_CHECKS = 1;
