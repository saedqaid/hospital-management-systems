-- ====================================================================
-- Migration 009: Phase 2B — Blood Bank & Transfusion Medicine Schema
-- Comprehensive Donor Management, Infectious Screening, ABO/Rh Crossmatch,
-- Double-Verification Dispense, Bedside Transfusion & Adverse Reaction Safety
-- ====================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- 1. BLOOD DONORS
CREATE TABLE IF NOT EXISTS `blood_donors` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `donor_number` VARCHAR(30) UNIQUE NOT NULL,
  `first_name` VARCHAR(100) NOT NULL,
  `last_name` VARCHAR(100) NOT NULL,
  `gender` ENUM('Male','Female','Other') NOT NULL,
  `date_of_birth` DATE NOT NULL,
  `national_id` VARCHAR(50) UNIQUE NOT NULL,
  `blood_group` ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
  `phone` VARCHAR(30) NULL,
  `email` VARCHAR(100) NULL,
  `eligibility_status` ENUM('Eligible','Temporarily_Deferred','Permanently_Deferred') NOT NULL DEFAULT 'Eligible',
  `deferral_reason` TEXT NULL,
  `deferral_end_date` DATE NULL,
  `last_donation_date` DATE NULL,
  `total_donations` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_donor_blood_group` (`blood_group`),
  INDEX `idx_donor_eligibility` (`eligibility_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. BLOOD DONATIONS
CREATE TABLE IF NOT EXISTS `blood_donations` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `donation_number` VARCHAR(30) UNIQUE NOT NULL,
  `donor_id` INT UNSIGNED NOT NULL,
  `donation_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `donation_type` ENUM('Allogeneic','Autologous','Directed','Apheresis') NOT NULL DEFAULT 'Allogeneic',
  `volume_ml` INT UNSIGNED NOT NULL DEFAULT 450,
  `systolic_bp` INT UNSIGNED NULL,
  `diastolic_bp` INT UNSIGNED NULL,
  `pulse` INT UNSIGNED NULL,
  `temperature_c` DECIMAL(4,1) NULL,
  `hemoglobin_g_dl` DECIMAL(4,1) NULL,
  `screening_status` ENUM('Passed','Failed') NOT NULL DEFAULT 'Passed',
  `screening_notes` TEXT NULL,
  `phlebotomist_id` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_donation_donor` (`donor_id`),
  INDEX `idx_donation_date` (`donation_date`),
  CONSTRAINT `fk_donations_donor` FOREIGN KEY (`donor_id`) REFERENCES `blood_donors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_donations_user` FOREIGN KEY (`phlebotomist_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. BLOOD UNITS (Inventory)
CREATE TABLE IF NOT EXISTS `blood_units` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `donation_id` INT UNSIGNED NULL,
  `unit_number` VARCHAR(30) UNIQUE NOT NULL,
  `blood_group` ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
  `component_type` ENUM('Whole Blood','Packed RBCs','Fresh Frozen Plasma (FFP)','Platelets','Cryoprecipitate') NOT NULL,
  `volume_ml` INT UNSIGNED NOT NULL DEFAULT 450,
  `collection_date` DATETIME NOT NULL,
  `expiry_date` DATETIME NOT NULL,
  `storage_location` VARCHAR(100) NOT NULL DEFAULT 'Main Refrigerator A1',
  `status` ENUM('Quarantined','Available','Reserved','Issued','Transfused','Discarded','Expired') NOT NULL DEFAULT 'Quarantined',
  `testing_status` ENUM('Pending','Cleared','Failed') NOT NULL DEFAULT 'Pending',
  `discard_reason` TEXT NULL,
  `discarded_by` INT UNSIGNED NULL,
  `discarded_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_unit_group_type` (`blood_group`, `component_type`),
  INDEX `idx_unit_status` (`status`),
  INDEX `idx_unit_expiry` (`expiry_date`),
  CONSTRAINT `fk_unit_donation` FOREIGN KEY (`donation_id`) REFERENCES `blood_donations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_unit_discard_user` FOREIGN KEY (`discarded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. BLOOD TESTING (Mandatory Infectious Screening)
CREATE TABLE IF NOT EXISTS `blood_testing` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `unit_id` INT UNSIGNED NOT NULL,
  `hiv_status` ENUM('Non-Reactive','Reactive') NOT NULL DEFAULT 'Non-Reactive',
  `hbv_status` ENUM('Non-Reactive','Reactive') NOT NULL DEFAULT 'Non-Reactive',
  `hcv_status` ENUM('Non-Reactive','Reactive') NOT NULL DEFAULT 'Non-Reactive',
  `syphilis_status` ENUM('Non-Reactive','Reactive') NOT NULL DEFAULT 'Non-Reactive',
  `malaria_status` ENUM('Negative','Positive') NOT NULL DEFAULT 'Negative',
  `overall_result` ENUM('Cleared','Failed') NOT NULL,
  `tested_by` INT UNSIGNED NOT NULL,
  `verified_by` INT UNSIGNED NULL,
  `tested_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `notes` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_btest_unit` (`unit_id`),
  CONSTRAINT `fk_blood_test_unit` FOREIGN KEY (`unit_id`) REFERENCES `blood_units` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_blood_test_user` FOREIGN KEY (`tested_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_blood_test_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. BLOOD CROSSMATCHES (Compatibility Testing)
CREATE TABLE IF NOT EXISTS `blood_crossmatches` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `clinical_order_id` INT UNSIGNED NULL,
  `encounter_id` INT UNSIGNED NOT NULL,
  `patient_id` INT UNSIGNED NOT NULL,
  `unit_id` INT UNSIGNED NOT NULL,
  `patient_blood_group` VARCHAR(10) NOT NULL,
  `unit_blood_group` VARCHAR(10) NOT NULL,
  `compatibility_result` ENUM('Compatible','Incompatible') NOT NULL,
  `crossmatch_method` VARCHAR(100) NOT NULL DEFAULT 'Major Crossmatch / Gel Card',
  `crossmatched_by` INT UNSIGNED NOT NULL,
  `tested_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `notes` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_bxm_patient` (`patient_id`),
  INDEX `idx_bxm_encounter` (`encounter_id`),
  INDEX `idx_bxm_unit` (`unit_id`),
  CONSTRAINT `fk_bxm_order` FOREIGN KEY (`clinical_order_id`) REFERENCES `clinical_orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_bxm_encounter` FOREIGN KEY (`encounter_id`) REFERENCES `clinical_encounters` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bxm_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bxm_unit` FOREIGN KEY (`unit_id`) REFERENCES `blood_units` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_bxm_user` FOREIGN KEY (`crossmatched_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. BLOOD RESERVATIONS
CREATE TABLE IF NOT EXISTS `blood_reservations` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `crossmatch_id` INT UNSIGNED NOT NULL,
  `unit_id` INT UNSIGNED NOT NULL,
  `encounter_id` INT UNSIGNED NOT NULL,
  `patient_id` INT UNSIGNED NOT NULL,
  `reserved_by` INT UNSIGNED NOT NULL,
  `reserved_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at` DATETIME NOT NULL,
  `status` ENUM('Active','Issued','Expired','Cancelled') NOT NULL DEFAULT 'Active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_bres_status` (`status`),
  INDEX `idx_bres_unit` (`unit_id`),
  CONSTRAINT `fk_bres_xm` FOREIGN KEY (`crossmatch_id`) REFERENCES `blood_crossmatches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bres_unit` FOREIGN KEY (`unit_id`) REFERENCES `blood_units` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_bres_enc` FOREIGN KEY (`encounter_id`) REFERENCES `clinical_encounters` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bres_pat` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bres_user` FOREIGN KEY (`reserved_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. BLOOD ISSUES (Double-Verification Release)
CREATE TABLE IF NOT EXISTS `blood_issues` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `reservation_id` INT UNSIGNED NULL,
  `unit_id` INT UNSIGNED NOT NULL,
  `encounter_id` INT UNSIGNED NOT NULL,
  `patient_id` INT UNSIGNED NOT NULL,
  `issued_by` INT UNSIGNED NOT NULL,
  `received_by` INT UNSIGNED NOT NULL,
  `issued_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `verification_checklist` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_bissue_enc` (`encounter_id`),
  CONSTRAINT `fk_bissue_res` FOREIGN KEY (`reservation_id`) REFERENCES `blood_reservations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_bissue_unit` FOREIGN KEY (`unit_id`) REFERENCES `blood_units` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_bissue_enc` FOREIGN KEY (`encounter_id`) REFERENCES `clinical_encounters` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bissue_pat` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bissue_issuer` FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_bissue_receiver` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. BLOOD TRANSFUSIONS (Bedside Administration & Vitals Tracking)
CREATE TABLE IF NOT EXISTS `blood_transfusions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `issue_id` INT UNSIGNED NOT NULL,
  `unit_id` INT UNSIGNED NOT NULL,
  `encounter_id` INT UNSIGNED NOT NULL,
  `patient_id` INT UNSIGNED NOT NULL,
  `nurse_primary_id` INT UNSIGNED NOT NULL,
  `nurse_secondary_id` INT UNSIGNED NOT NULL,
  `started_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `completed_at` DATETIME NULL,
  `status` ENUM('In_Progress','Completed','Stopped_Adverse_Reaction') NOT NULL DEFAULT 'In_Progress',
  `baseline_bp_sys` INT UNSIGNED NULL,
  `baseline_bp_dia` INT UNSIGNED NULL,
  `baseline_pulse` INT UNSIGNED NULL,
  `baseline_temp_c` DECIMAL(4,1) NULL,
  `baseline_resp_rate` INT UNSIGNED NULL,
  `vitals_15m_bp_sys` INT UNSIGNED NULL,
  `vitals_15m_bp_dia` INT UNSIGNED NULL,
  `vitals_15m_pulse` INT UNSIGNED NULL,
  `vitals_15m_temp_c` DECIMAL(4,1) NULL,
  `vitals_15m_resp_rate` INT UNSIGNED NULL,
  `post_transfusion_bp_sys` INT UNSIGNED NULL,
  `post_transfusion_bp_dia` INT UNSIGNED NULL,
  `post_transfusion_pulse` INT UNSIGNED NULL,
  `post_transfusion_temp_c` DECIMAL(4,1) NULL,
  `post_transfusion_resp_rate` INT UNSIGNED NULL,
  `clinical_notes` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_btx_enc` (`encounter_id`),
  INDEX `idx_btx_pat` (`patient_id`),
  INDEX `idx_btx_status` (`status`),
  CONSTRAINT `fk_btx_issue` FOREIGN KEY (`issue_id`) REFERENCES `blood_issues` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_btx_unit` FOREIGN KEY (`unit_id`) REFERENCES `blood_units` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_btx_enc` FOREIGN KEY (`encounter_id`) REFERENCES `clinical_encounters` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_btx_pat` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_btx_nurse1` FOREIGN KEY (`nurse_primary_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_btx_nurse2` FOREIGN KEY (`nurse_secondary_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. TRANSFUSION REACTIONS (Adverse Event Management)
CREATE TABLE IF NOT EXISTS `transfusion_reactions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `transfusion_id` INT UNSIGNED NOT NULL,
  `reaction_type` ENUM('Acute Hemolytic','Febrile Non-Hemolytic','Allergic / Urticarial','Anaphylactic','TRALI (Lung Injury)','TACO (Volume Overload)','Septic / Bacterial','Delayed Hemolytic','Other') NOT NULL,
  `severity` ENUM('Mild','Moderate','Severe','Life-Threatening') NOT NULL,
  `occurred_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `symptoms` TEXT NOT NULL,
  `action_taken` TEXT NOT NULL,
  `reported_by` INT UNSIGNED NOT NULL,
  `investigation_status` ENUM('Under_Investigation','Confirmed','Ruled_Out') NOT NULL DEFAULT 'Under_Investigation',
  `investigation_notes` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_trx_transfusion` (`transfusion_id`),
  CONSTRAINT `fk_trx_transfusion` FOREIGN KEY (`transfusion_id`) REFERENCES `blood_transfusions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_trx_reporter` FOREIGN KEY (`reported_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. SEED RBAC PERMISSIONS FOR BLOOD BANK
INSERT IGNORE INTO `permissions` (`slug`, `module`, `action`, `display_name`, `description`) VALUES
('blood.view', 'blood_bank', 'view', 'View Blood Bank', 'Access blood bank dashboard, inventory, and donors'),
('blood.donor', 'blood_bank', 'donor', 'Manage Donors', 'Register and screen blood donors'),
('blood.unit', 'blood_bank', 'unit', 'Manage Blood Units', 'Process donations and record infectious disease screening'),
('blood.crossmatch', 'blood_bank', 'crossmatch', 'Perform Crossmatch', 'Perform ABO/Rh compatibility testing and reserve units'),
('blood.issue', 'blood_bank', 'issue', 'Issue Blood Products', 'Release blood units with dual verification'),
('blood.transfuse', 'blood_bank', 'transfuse', 'Administer Transfusion', 'Verify and administer bedside blood transfusions'),
('blood.reaction', 'blood_bank', 'reaction', 'Report Transfusion Reaction', 'Report adverse transfusion events and reactions');

-- Map permissions to appropriate roles
-- Admin: all permissions
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r CROSS JOIN `permissions` p
WHERE r.name = 'admin' AND p.slug LIKE 'blood.%';

-- Doctor: view, crossmatch, reaction
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r JOIN `permissions` p ON p.slug IN ('blood.view', 'blood.crossmatch', 'blood.reaction')
WHERE r.name = 'doctor';

-- Lab Staff: view, donor, unit, crossmatch, issue
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r JOIN `permissions` p ON p.slug IN ('blood.view', 'blood.donor', 'blood.unit', 'blood.crossmatch', 'blood.issue')
WHERE r.name = 'lab_staff';

-- Nurse: view, issue, transfuse, reaction
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r JOIN `permissions` p ON p.slug IN ('blood.view', 'blood.issue', 'blood.transfuse', 'blood.reaction')
WHERE r.name = 'nurse';

-- Modify charge_events to include BloodBank
ALTER TABLE `charge_events` MODIFY COLUMN `event_type` ENUM('Consultation','Laboratory','Radiology','Medication','Surgery','BedCharge','BloodBank','Other') NOT NULL;

SET FOREIGN_KEY_CHECKS = 1;
