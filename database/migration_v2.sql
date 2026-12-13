-- ============================================================
-- HMS Clinical & Operational Extension Migration
-- Database: hms_db
-- Version: 2.0.0
-- Preserves all existing 15 tables and relations without data loss.
-- ============================================================

USE `hms_db`;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- 1. Extend Roles with comprehensive healthcare roles
-- ------------------------------------------------------------
INSERT INTO `roles` (`id`, `name`, `display_name`, `description`) VALUES
(7, 'super_admin', 'مدير النظام الأعلى', 'Full system control and governance'),
(8, 'nurse', 'تمريض', 'Nursing care, triage, vitals, medication administration'),
(9, 'radiologist', 'أخصائي أشعة', 'Radiology imaging and diagnostic report signing'),
(10, 'accountant', 'محاسب مالي', 'Billing, invoices, payments, insurance claims'),
(11, 'storekeeper', 'أمين مستودع', 'Pharmacy and hospital warehouse inventory control')
ON DUPLICATE KEY UPDATE `display_name` = VALUES(`display_name`), `description` = VALUES(`description`);

-- ------------------------------------------------------------
-- 2. Granular Permissions & Role-Permission Mapping
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `permissions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `module` VARCHAR(50) NOT NULL,
  `action` VARCHAR(50) NOT NULL,
  `slug` VARCHAR(100) NOT NULL COMMENT 'e.g. patients.create, lab.verify',
  `display_name` VARCHAR(150) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_perm_slug` (`slug`),
  KEY `idx_perm_module` (`module`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `role_permissions` (
  `role_id` TINYINT UNSIGNED NOT NULL,
  `permission_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`role_id`, `permission_id`),
  CONSTRAINT `fk_role_perm_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_role_perm_permission` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. Inpatient Infrastructure (Wards, Rooms, Beds)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `wards` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `department_id` SMALLINT UNSIGNED DEFAULT NULL,
  `gender` ENUM('Male','Female','Mixed','Pediatric') NOT NULL DEFAULT 'Mixed',
  `floor_number` VARCHAR(20) DEFAULT NULL,
  `total_capacity` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('Active','Maintenance','Closed') NOT NULL DEFAULT 'Active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ward_dept` (`department_id`),
  CONSTRAINT `fk_wards_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rooms` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ward_id` INT UNSIGNED NOT NULL,
  `room_number` VARCHAR(30) NOT NULL,
  `room_type` ENUM('General','Semi-Private','Private','ICU','Isolation') NOT NULL DEFAULT 'General',
  `daily_rate` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('Available','Occupied','Cleaning','Maintenance') NOT NULL DEFAULT 'Available',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_room_ward_num` (`ward_id`, `room_number`),
  CONSTRAINT `fk_rooms_ward` FOREIGN KEY (`ward_id`) REFERENCES `wards` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `beds` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `room_id` INT UNSIGNED NOT NULL,
  `bed_number` VARCHAR(20) NOT NULL,
  `status` ENUM('Available','Occupied','Reserved','Maintenance') NOT NULL DEFAULT 'Available',
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bed_room_num` (`room_id`, `bed_number`),
  KEY `idx_bed_status` (`status`),
  CONSTRAINT `fk_beds_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. Clinical Encounters & Comprehensive Medical Dossier
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `clinical_encounters` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id` INT UNSIGNED NOT NULL,
  `doctor_id` INT UNSIGNED NOT NULL,
  `appointment_id` INT UNSIGNED DEFAULT NULL,
  `encounter_type` ENUM('Outpatient','Emergency','Inpatient','FollowUp','Teleconsultation') NOT NULL DEFAULT 'Outpatient',
  `chief_complaint` TEXT NOT NULL,
  `history_of_present_illness` TEXT DEFAULT NULL,
  `physical_examination` TEXT DEFAULT NULL,
  `clinical_assessment` TEXT DEFAULT NULL,
  `treatment_plan` TEXT DEFAULT NULL,
  `follow_up_date` DATE DEFAULT NULL,
  `status` ENUM('In-Progress','Completed','Cancelled') NOT NULL DEFAULT 'In-Progress',
  `encounter_datetime` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `completed_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_encounter_patient` (`patient_id`),
  KEY `idx_encounter_doctor` (`doctor_id`),
  KEY `idx_encounter_appt` (`appointment_id`),
  CONSTRAINT `fk_encounter_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_encounter_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_encounter_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vital_signs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id` INT UNSIGNED NOT NULL,
  `encounter_id` INT UNSIGNED DEFAULT NULL,
  `temperature_c` DECIMAL(4,1) DEFAULT NULL COMMENT 'Celsius',
  `systolic_bp` SMALLINT UNSIGNED DEFAULT NULL COMMENT 'mmHg',
  `diastolic_bp` SMALLINT UNSIGNED DEFAULT NULL COMMENT 'mmHg',
  `pulse_rate` SMALLINT UNSIGNED DEFAULT NULL COMMENT 'bpm',
  `respiratory_rate` SMALLINT UNSIGNED DEFAULT NULL COMMENT 'breaths/min',
  `oxygen_saturation` DECIMAL(4,1) DEFAULT NULL COMMENT 'SpO2 %',
  `weight_kg` DECIMAL(5,2) DEFAULT NULL,
  `height_cm` DECIMAL(5,2) DEFAULT NULL,
  `bmi` DECIMAL(4,1) DEFAULT NULL,
  `blood_glucose_mg` DECIMAL(5,1) DEFAULT NULL,
  `recorded_by` INT UNSIGNED DEFAULT NULL,
  `recorded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vitals_patient` (`patient_id`),
  KEY `idx_vitals_encounter` (`encounter_id`),
  CONSTRAINT `fk_vitals_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_vitals_encounter` FOREIGN KEY (`encounter_id`) REFERENCES `clinical_encounters` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_vitals_recorded_by` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `patient_allergies` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id` INT UNSIGNED NOT NULL,
  `allergen` VARCHAR(150) NOT NULL,
  `allergy_type` ENUM('Medication','Food','Environmental','Other') NOT NULL DEFAULT 'Medication',
  `severity` ENUM('Mild','Moderate','Severe','Life-Threatening') NOT NULL DEFAULT 'Moderate',
  `reaction` TEXT DEFAULT NULL,
  `identified_date` DATE DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_allergies_patient` (`patient_id`),
  CONSTRAINT `fk_allergies_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_allergies_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `clinical_diagnoses` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `encounter_id` INT UNSIGNED NOT NULL,
  `patient_id` INT UNSIGNED NOT NULL,
  `icd10_code` VARCHAR(20) DEFAULT NULL,
  `diagnosis_name` VARCHAR(255) NOT NULL,
  `diagnosis_type` ENUM('Primary','Secondary','Differential','Provisional') NOT NULL DEFAULT 'Primary',
  `status` ENUM('Active','Resolved','Chronic') NOT NULL DEFAULT 'Active',
  `notes` TEXT DEFAULT NULL,
  `diagnosed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_diagnoses_encounter` (`encounter_id`),
  KEY `idx_diagnoses_patient` (`patient_id`),
  CONSTRAINT `fk_diag_encounter` FOREIGN KEY (`encounter_id`) REFERENCES `clinical_encounters` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_diag_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. Inpatient Admissions & Bed Assignments
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admissions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admission_number` VARCHAR(30) NOT NULL,
  `patient_id` INT UNSIGNED NOT NULL,
  `doctor_id` INT UNSIGNED NOT NULL,
  `bed_id` INT UNSIGNED NOT NULL,
  `admission_type` ENUM('Emergency','Elective','Transfer') NOT NULL DEFAULT 'Elective',
  `reason` TEXT NOT NULL,
  `admission_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `discharge_date` DATETIME DEFAULT NULL,
  `discharge_summary` TEXT DEFAULT NULL,
  `discharge_condition` ENUM('Recovered','Improved','Unchanged','Transferred','Died','AMA') DEFAULT NULL COMMENT 'Against Medical Advice',
  `status` ENUM('Admitted','Discharged','Transferred','Cancelled') NOT NULL DEFAULT 'Admitted',
  `admitted_by` INT UNSIGNED DEFAULT NULL,
  `discharged_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admission_number` (`admission_number`),
  KEY `idx_admission_patient` (`patient_id`),
  KEY `idx_admission_doctor` (`doctor_id`),
  KEY `idx_admission_bed` (`bed_id`),
  KEY `idx_admission_status` (`status`),
  CONSTRAINT `fk_admission_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_admission_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_admission_bed` FOREIGN KEY (`bed_id`) REFERENCES `beds` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `nursing_notes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admission_id` INT UNSIGNED DEFAULT NULL,
  `patient_id` INT UNSIGNED NOT NULL,
  `nurse_id` INT UNSIGNED NOT NULL,
  `note_type` ENUM('General','Shift-Handover','Incident','Physician-Call','Progress') NOT NULL DEFAULT 'General',
  `content` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_nursing_adm` (`admission_id`),
  KEY `idx_nursing_patient` (`patient_id`),
  KEY `idx_nursing_nurse` (`nurse_id`),
  CONSTRAINT `fk_nursing_adm` FOREIGN KEY (`admission_id`) REFERENCES `admissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_nursing_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_nursing_nurse` FOREIGN KEY (`nurse_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `medication_administrations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id` INT UNSIGNED NOT NULL,
  `admission_id` INT UNSIGNED DEFAULT NULL,
  `prescription_item_id` INT UNSIGNED DEFAULT NULL,
  `medicine_id` INT UNSIGNED NOT NULL,
  `dose_given` VARCHAR(100) NOT NULL,
  `route` ENUM('Oral','IV','IM','SC','Inhalation','Topical','Rectal','Other') NOT NULL DEFAULT 'Oral',
  `scheduled_time` DATETIME NOT NULL,
  `administered_at` DATETIME DEFAULT NULL,
  `administered_by` INT UNSIGNED DEFAULT NULL,
  `status` ENUM('Scheduled','Given','Missed','Refused','Withheld') NOT NULL DEFAULT 'Scheduled',
  `reason_if_not_given` VARCHAR(255) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_med_admin_patient` (`patient_id`),
  KEY `idx_med_admin_adm` (`admission_id`),
  KEY `idx_med_admin_med` (`medicine_id`),
  CONSTRAINT `fk_med_admin_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_med_admin_adm` FOREIGN KEY (`admission_id`) REFERENCES `admissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_med_admin_med` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`),
  CONSTRAINT `fk_med_admin_by` FOREIGN KEY (`administered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. Emergency Department Triage
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `emergency_visits` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id` INT UNSIGNED NOT NULL,
  `triage_level` ENUM('Level1-Resuscitation','Level2-Emergent','Level3-Urgent','Level4-LessUrgent','Level5-NonUrgent') NOT NULL DEFAULT 'Level3-Urgent',
  `arrival_mode` ENUM('Ambulance','Walk-in','Police','Transfer') NOT NULL DEFAULT 'Walk-in',
  `chief_complaint` TEXT NOT NULL,
  `triage_nurse_id` INT UNSIGNED DEFAULT NULL,
  `assigned_doctor_id` INT UNSIGNED DEFAULT NULL,
  `status` ENUM('Triage','Waiting','Under-Treatment','Admitted','Discharged','Transferred','Deceased') NOT NULL DEFAULT 'Triage',
  `disposition_notes` TEXT DEFAULT NULL,
  `arrival_datetime` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `disposition_datetime` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_er_patient` (`patient_id`),
  KEY `idx_er_status` (`status`),
  KEY `idx_er_triage` (`triage_level`),
  CONSTRAINT `fk_er_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_er_nurse` FOREIGN KEY (`triage_nurse_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_er_doctor` FOREIGN KEY (`assigned_doctor_id`) REFERENCES `doctors` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 7. Radiology Module
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `radiology_tests` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(200) NOT NULL,
  `modality` ENUM('X-Ray','CT-Scan','MRI','Ultrasound','Fluoroscopy','Mammography','DEXA') NOT NULL DEFAULT 'X-Ray',
  `body_part` VARCHAR(100) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rad_test_name` (`name`),
  KEY `idx_rad_modality` (`modality`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `radiology_requests` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id` INT UNSIGNED NOT NULL,
  `doctor_id` INT UNSIGNED NOT NULL,
  `test_id` INT UNSIGNED NOT NULL,
  `appointment_id` INT UNSIGNED DEFAULT NULL,
  `encounter_id` INT UNSIGNED DEFAULT NULL,
  `priority` ENUM('Routine','Urgent','Stat') NOT NULL DEFAULT 'Routine',
  `clinical_indication` TEXT DEFAULT NULL,
  `requested_date` DATE NOT NULL,
  `status` ENUM('Ordered','Scheduled','Performed','Reported','Verified','Cancelled') NOT NULL DEFAULT 'Ordered',
  `radiologist_id` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rad_req_patient` (`patient_id`),
  KEY `idx_rad_req_doctor` (`doctor_id`),
  KEY `idx_rad_req_test` (`test_id`),
  KEY `idx_rad_req_status` (`status`),
  CONSTRAINT `fk_rad_req_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rad_req_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rad_req_test` FOREIGN KEY (`test_id`) REFERENCES `radiology_tests` (`id`),
  CONSTRAINT `fk_rad_req_radiologist` FOREIGN KEY (`radiologist_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `radiology_reports` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `request_id` INT UNSIGNED NOT NULL,
  `findings` TEXT NOT NULL,
  `impression` TEXT NOT NULL,
  `recommendations` TEXT DEFAULT NULL,
  `image_file_path` VARCHAR(255) DEFAULT NULL,
  `reported_by` INT UNSIGNED NOT NULL,
  `verified_by` INT UNSIGNED DEFAULT NULL,
  `verified_at` DATETIME DEFAULT NULL,
  `reported_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rad_report_req` (`request_id`),
  CONSTRAINT `fk_rad_report_request` FOREIGN KEY (`request_id`) REFERENCES `radiology_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rad_report_reporter` FOREIGN KEY (`reported_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_rad_report_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 8. Advanced Pharmacy & Batches Inventory
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `suppliers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `contact_person` VARCHAR(100) DEFAULT NULL,
  `phone` VARCHAR(30) NOT NULL,
  `email` VARCHAR(150) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `tax_number` VARCHAR(50) DEFAULT NULL,
  `status` ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_supplier_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `medicine_batches` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `medicine_id` INT UNSIGNED NOT NULL,
  `supplier_id` INT UNSIGNED DEFAULT NULL,
  `batch_number` VARCHAR(80) NOT NULL,
  `manufacture_date` DATE DEFAULT NULL,
  `expiry_date` DATE NOT NULL,
  `purchase_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `selling_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `quantity_received` INT UNSIGNED NOT NULL DEFAULT 0,
  `quantity_remaining` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('Available','Depleted','Expired','Quarantined') NOT NULL DEFAULT 'Available',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_batch_med_num` (`medicine_id`, `batch_number`),
  KEY `idx_batch_expiry` (`expiry_date`),
  KEY `idx_batch_status` (`status`),
  CONSTRAINT `fk_batch_med` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_batch_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inventory_transactions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `medicine_id` INT UNSIGNED NOT NULL,
  `batch_id` INT UNSIGNED DEFAULT NULL,
  `transaction_type` ENUM('Receipt','Dispense','Return','Adjustment','Damage','Expiry-Disposal') NOT NULL,
  `quantity` INT NOT NULL COMMENT 'Positive for additions, negative for deductions',
  `unit_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `reference_type` VARCHAR(50) DEFAULT NULL COMMENT 'e.g. Prescription, PO',
  `reference_id` INT UNSIGNED DEFAULT NULL,
  `performed_by` INT UNSIGNED NOT NULL,
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_inv_tx_med` (`medicine_id`),
  KEY `idx_inv_tx_batch` (`batch_id`),
  CONSTRAINT `fk_inv_tx_med` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_inv_tx_batch` FOREIGN KEY (`batch_id`) REFERENCES `medicine_batches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_inv_tx_user` FOREIGN KEY (`performed_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `prescription_dispensings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `prescription_id` INT UNSIGNED NOT NULL,
  `prescription_item_id` INT UNSIGNED NOT NULL,
  `batch_id` INT UNSIGNED DEFAULT NULL,
  `quantity_dispensed` SMALLINT UNSIGNED NOT NULL,
  `pharmacist_id` INT UNSIGNED NOT NULL,
  `dispensed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('Dispensed','Returned') NOT NULL DEFAULT 'Dispensed',
  `notes` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_dispensing_presc` (`prescription_id`),
  CONSTRAINT `fk_disp_presc` FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_disp_item` FOREIGN KEY (`prescription_item_id`) REFERENCES `prescription_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_disp_batch` FOREIGN KEY (`batch_id`) REFERENCES `medicine_batches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_disp_pharmacist` FOREIGN KEY (`pharmacist_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 9. Surgery & Operating Theatre
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `operating_theatres` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `room_number` VARCHAR(30) NOT NULL,
  `theatre_type` ENUM('General','Cardiothoracic','Orthopedic','Neurosurgery','Ophthalmic','Minor') NOT NULL DEFAULT 'General',
  `status` ENUM('Available','Occupied','Cleaning','Maintenance') NOT NULL DEFAULT 'Available',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_theatre_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `surgeries` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `surgery_number` VARCHAR(30) NOT NULL,
  `patient_id` INT UNSIGNED NOT NULL,
  `lead_surgeon_id` INT UNSIGNED NOT NULL,
  `anesthesiologist_id` INT UNSIGNED DEFAULT NULL,
  `theatre_id` INT UNSIGNED NOT NULL,
  `procedure_name` VARCHAR(255) NOT NULL,
  `scheduled_date` DATE NOT NULL,
  `scheduled_start_time` TIME NOT NULL,
  `scheduled_end_time` TIME NOT NULL,
  `actual_start_time` DATETIME DEFAULT NULL,
  `actual_end_time` DATETIME DEFAULT NULL,
  `pre_op_diagnosis` TEXT DEFAULT NULL,
  `post_op_diagnosis` TEXT DEFAULT NULL,
  `operation_notes` TEXT DEFAULT NULL,
  `complications` TEXT DEFAULT NULL,
  `status` ENUM('Scheduled','In-Progress','Completed','Cancelled','Postponed') NOT NULL DEFAULT 'Scheduled',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_surgery_number` (`surgery_number`),
  KEY `idx_surg_patient` (`patient_id`),
  KEY `idx_surg_surgeon` (`lead_surgeon_id`),
  KEY `idx_surg_theatre` (`theatre_id`),
  CONSTRAINT `fk_surg_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_surg_surgeon` FOREIGN KEY (`lead_surgeon_id`) REFERENCES `doctors` (`id`),
  CONSTRAINT `fk_surg_anesth` FOREIGN KEY (`anesthesiologist_id`) REFERENCES `doctors` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_surg_theatre` FOREIGN KEY (`theatre_id`) REFERENCES `operating_theatres` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 10. Health Insurance Engine
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `insurance_companies` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `code` VARCHAR(50) NOT NULL,
  `phone` VARCHAR(30) NOT NULL,
  `email` VARCHAR(150) DEFAULT NULL,
  `portal_url` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_insurance_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `insurance_plans` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` INT UNSIGNED NOT NULL,
  `plan_name` VARCHAR(150) NOT NULL,
  `coverage_percentage` DECIMAL(5,2) NOT NULL DEFAULT 80.00 COMMENT 'e.g. 80.00%',
  `max_annual_limit` DECIMAL(12,2) DEFAULT NULL,
  `copay_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `deductible` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  PRIMARY KEY (`id`),
  KEY `idx_ins_plan_company` (`company_id`),
  CONSTRAINT `fk_ins_plan_company` FOREIGN KEY (`company_id`) REFERENCES `insurance_companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `insurance_claims` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `claim_number` VARCHAR(40) NOT NULL,
  `invoice_id` INT UNSIGNED NOT NULL,
  `patient_id` INT UNSIGNED NOT NULL,
  `company_id` INT UNSIGNED NOT NULL,
  `plan_id` INT UNSIGNED NOT NULL,
  `total_claimed_amount` DECIMAL(12,2) NOT NULL,
  `approved_amount` DECIMAL(12,2) DEFAULT NULL,
  `patient_share_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('Draft','Submitted','Under-Review','Approved','Partially-Approved','Rejected') NOT NULL DEFAULT 'Draft',
  `rejection_reason` TEXT DEFAULT NULL,
  `submitted_at` DATETIME DEFAULT NULL,
  `adjudicated_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_claim_number` (`claim_number`),
  KEY `idx_claim_invoice` (`invoice_id`),
  KEY `idx_claim_company` (`company_id`),
  CONSTRAINT `fk_claim_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_claim_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_claim_company` FOREIGN KEY (`company_id`) REFERENCES `insurance_companies` (`id`),
  CONSTRAINT `fk_claim_plan` FOREIGN KEY (`plan_id`) REFERENCES `insurance_plans` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 11. System Notifications
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `message` TEXT NOT NULL,
  `type` ENUM('Info','Warning','Alert','Success') NOT NULL DEFAULT 'Info',
  `link_url` VARCHAR(255) DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `read_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user` (`user_id`, `is_read`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 12. Medical Services Catalog
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `medical_services` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(200) NOT NULL,
  `code` VARCHAR(50) NOT NULL,
  `category` ENUM('Consultation','Laboratory','Radiology','Nursing','Surgery','Inpatient','Emergency','Pharmacy','Other') NOT NULL DEFAULT 'Other',
  `standard_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `description` TEXT DEFAULT NULL,
  `status` ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_service_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 13. Queue Management
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `patient_queues` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `appointment_id` INT UNSIGNED DEFAULT NULL,
  `patient_id` INT UNSIGNED NOT NULL,
  `doctor_id` INT UNSIGNED NOT NULL,
  `queue_date` DATE NOT NULL,
  `queue_number` SMALLINT UNSIGNED NOT NULL,
  `status` ENUM('Waiting','Called','In-Consultation','Completed','Skipped','No-Show') NOT NULL DEFAULT 'Waiting',
  `called_at` DATETIME DEFAULT NULL,
  `completed_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_queue_doc_date_num` (`doctor_id`, `queue_date`, `queue_number`),
  KEY `idx_queue_patient` (`patient_id`),
  CONSTRAINT `fk_queue_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_queue_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_queue_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 14. Add non-breaking schema enhancements to existing tables
-- ------------------------------------------------------------
-- Alter appointments status enum to support comprehensive workflow
ALTER TABLE `appointments` 
  MODIFY COLUMN `status` ENUM('Scheduled','Confirmed','Checked-In','Waiting','In Consultation','Completed','Cancelled','No-Show') NOT NULL DEFAULT 'Scheduled';

-- Add queue number to appointments
ALTER TABLE `appointments`
  ADD COLUMN `queue_number` SMALLINT UNSIGNED DEFAULT NULL AFTER `duration_minutes`,
  ADD COLUMN `checked_in_at` DATETIME DEFAULT NULL AFTER `status`;

-- Add sample tracking & verification columns to laboratory_requests & laboratory_results
ALTER TABLE `laboratory_requests`
  MODIFY COLUMN `status` ENUM('Pending','Sample-Collected','Processing','Completed','Verified','Cancelled') NOT NULL DEFAULT 'Pending',
  ADD COLUMN `sample_collected_at` DATETIME DEFAULT NULL AFTER `technician_id`,
  ADD COLUMN `sample_collected_by` INT UNSIGNED DEFAULT NULL AFTER `sample_collected_at`,
  ADD CONSTRAINT `fk_lab_req_collector` FOREIGN KEY (`sample_collected_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

ALTER TABLE `laboratory_results`
  ADD COLUMN `verified_by` INT UNSIGNED DEFAULT NULL AFTER `reported_by`,
  ADD COLUMN `verified_at` DATETIME DEFAULT NULL AFTER `reported_at`,
  ADD COLUMN `flag` ENUM('Normal','High','Low','Abnormal','Critical') NOT NULL DEFAULT 'Normal' AFTER `is_abnormal`,
  ADD CONSTRAINT `fk_lab_result_verified_by` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

SET FOREIGN_KEY_CHECKS = 1;
