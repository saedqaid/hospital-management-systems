-- HMS Database Backup
-- Generated: 2026-09-21 04:10:12
-- Database: hms_db

SET FOREIGN_KEY_CHECKS=0;


-- ------------------------------------------------------------
-- Table structure for `admissions`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `admissions`;
CREATE TABLE `admissions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `admission_number` varchar(30) NOT NULL,
  `patient_id` int(10) unsigned NOT NULL,
  `doctor_id` int(10) unsigned NOT NULL,
  `bed_id` int(10) unsigned NOT NULL,
  `admission_type` enum('Emergency','Elective','Transfer') NOT NULL DEFAULT 'Elective',
  `reason` text NOT NULL,
  `admission_date` datetime NOT NULL DEFAULT current_timestamp(),
  `discharge_date` datetime DEFAULT NULL,
  `discharge_summary` text DEFAULT NULL,
  `discharge_condition` enum('Recovered','Improved','Unchanged','Transferred','Died','AMA') DEFAULT NULL COMMENT 'Against Medical Advice',
  `status` enum('Admitted','Discharged','Transferred','Cancelled') NOT NULL DEFAULT 'Admitted',
  `admitted_by` int(10) unsigned DEFAULT NULL,
  `discharged_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admission_number` (`admission_number`),
  KEY `idx_admission_patient` (`patient_id`),
  KEY `idx_admission_doctor` (`doctor_id`),
  KEY `idx_admission_bed` (`bed_id`),
  KEY `idx_admission_status` (`status`),
  CONSTRAINT `fk_admission_bed` FOREIGN KEY (`bed_id`) REFERENCES `beds` (`id`),
  CONSTRAINT `fk_admission_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_admission_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Table structure for `appointments`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `appointments`;
CREATE TABLE `appointments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` int(10) unsigned NOT NULL,
  `doctor_id` int(10) unsigned NOT NULL,
  `appointment_date` date NOT NULL,
  `appointment_time` time NOT NULL,
  `duration_minutes` smallint(5) unsigned NOT NULL DEFAULT 30,
  `queue_number` smallint(5) unsigned DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('Scheduled','Confirmed','Checked-In','Waiting','In Consultation','Completed','Cancelled','No-Show') NOT NULL DEFAULT 'Scheduled',
  `checked_in_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_appointments_patient` (`patient_id`),
  KEY `idx_appointments_doctor` (`doctor_id`),
  KEY `idx_appointments_date` (`appointment_date`),
  KEY `idx_appointments_status` (`status`),
  KEY `fk_appointments_created_by` (`created_by`),
  CONSTRAINT `fk_appointments_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_appointments_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_appointments_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `appointments`
INSERT INTO `appointments` (`id`, `patient_id`, `doctor_id`, `appointment_date`, `appointment_time`, `duration_minutes`, `queue_number`, `reason`, `status`, `checked_in_at`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES ('1', '1', '1', '2026-09-20', '09:00:00', '30', NULL, 'Routine cardiac checkup and medication review', 'Scheduled', NULL, NULL, '9', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `appointments` (`id`, `patient_id`, `doctor_id`, `appointment_date`, `appointment_time`, `duration_minutes`, `queue_number`, `reason`, `status`, `checked_in_at`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES ('2', '2', '2', '2026-09-20', '10:00:00', '30', NULL, 'Child fever and respiratory symptoms', 'Scheduled', NULL, NULL, '9', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `appointments` (`id`, `patient_id`, `doctor_id`, `appointment_date`, `appointment_time`, `duration_minutes`, `queue_number`, `reason`, `status`, `checked_in_at`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES ('3', '3', '1', '2026-09-13', '11:00:00', '30', NULL, 'Chest pain evaluation and ECG', 'Completed', NULL, NULL, '9', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `appointments` (`id`, `patient_id`, `doctor_id`, `appointment_date`, `appointment_time`, `duration_minutes`, `queue_number`, `reason`, `status`, `checked_in_at`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES ('4', '4', '2', '2026-09-15', '09:30:00', '30', NULL, 'Vaccination and growth checkup', 'Completed', NULL, NULL, '9', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `appointments` (`id`, `patient_id`, `doctor_id`, `appointment_date`, `appointment_time`, `duration_minutes`, `queue_number`, `reason`, `status`, `checked_in_at`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES ('5', '5', '3', '2026-09-22', '08:00:00', '45', NULL, 'Knee pain post-trauma evaluation', 'Scheduled', NULL, NULL, '9', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `appointments` (`id`, `patient_id`, `doctor_id`, `appointment_date`, `appointment_time`, `duration_minutes`, `queue_number`, `reason`, `status`, `checked_in_at`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES ('6', '1', '1', '2026-09-27', '14:00:00', '30', NULL, 'Follow-up blood pressure monitoring', 'Scheduled', NULL, NULL, '9', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `appointments` (`id`, `patient_id`, `doctor_id`, `appointment_date`, `appointment_time`, `duration_minutes`, `queue_number`, `reason`, `status`, `checked_in_at`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES ('7', '3', '1', '2026-09-06', '09:00:00', '30', NULL, 'Initial consultation - chest pain', 'Completed', NULL, NULL, '9', '2026-09-20 22:13:51', '2026-09-20 22:13:51');


-- ------------------------------------------------------------
-- Table structure for `audit_logs`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `module` varchar(100) DEFAULT NULL,
  `record_id` int(10) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_audit_user_id` (`user_id`),
  KEY `idx_audit_action` (`action`),
  KEY `idx_audit_created_at` (`created_at`),
  CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `audit_logs`
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `module`, `record_id`, `ip_address`, `user_agent`, `details`, `created_at`) VALUES ('1', '1', 'SYSTEM_INIT', 'System', NULL, '127.0.0.1', NULL, 'Hospital Management System initialized. Admin account created.', '2026-09-20 22:13:51');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `module`, `record_id`, `ip_address`, `user_agent`, `details`, `created_at`) VALUES ('2', '9', 'CREATE', 'Patients', '1', '127.0.0.1', NULL, 'New patient registered: Mohammed Al-Otaibi (HMS-000001)', '2026-09-20 22:13:51');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `module`, `record_id`, `ip_address`, `user_agent`, `details`, `created_at`) VALUES ('3', '9', 'CREATE', 'Patients', '2', '127.0.0.1', NULL, 'New patient registered: Fatima Al-Zahrani (HMS-000002)', '2026-09-20 22:13:51');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `module`, `record_id`, `ip_address`, `user_agent`, `details`, `created_at`) VALUES ('4', '9', 'CREATE', 'Appointments', '1', '127.0.0.1', NULL, 'Appointment booked for Mohammed Al-Otaibi with Dr. Ahmad Al-Rashid', '2026-09-20 22:13:51');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `module`, `record_id`, `ip_address`, `user_agent`, `details`, `created_at`) VALUES ('5', '2', 'CREATE', 'Prescriptions', '1', '127.0.0.1', NULL, 'Prescription issued for Yousef Al-Harbi - Diagnosis: Hypertensive Heart Disease', '2026-09-20 22:13:51');


-- ------------------------------------------------------------
-- Table structure for `beds`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `beds`;
CREATE TABLE `beds` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `room_id` int(10) unsigned NOT NULL,
  `bed_number` varchar(20) NOT NULL,
  `status` enum('Available','Occupied','Reserved','Maintenance') NOT NULL DEFAULT 'Available',
  `notes` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bed_room_num` (`room_id`,`bed_number`),
  KEY `idx_bed_status` (`status`),
  CONSTRAINT `fk_beds_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `beds`
INSERT INTO `beds` (`id`, `room_id`, `bed_number`, `status`, `notes`, `created_at`) VALUES ('1', '1', 'B-201-1', 'Available', NULL, '2026-09-21 03:47:49');
INSERT INTO `beds` (`id`, `room_id`, `bed_number`, `status`, `notes`, `created_at`) VALUES ('2', '1', 'B-201-2', 'Available', NULL, '2026-09-21 03:47:49');
INSERT INTO `beds` (`id`, `room_id`, `bed_number`, `status`, `notes`, `created_at`) VALUES ('3', '2', 'B-202-1', 'Available', NULL, '2026-09-21 03:47:49');
INSERT INTO `beds` (`id`, `room_id`, `bed_number`, `status`, `notes`, `created_at`) VALUES ('4', '3', 'B-301-1', 'Available', NULL, '2026-09-21 03:47:49');
INSERT INTO `beds` (`id`, `room_id`, `bed_number`, `status`, `notes`, `created_at`) VALUES ('5', '4', 'ICU-B1', 'Available', NULL, '2026-09-21 03:47:49');


-- ------------------------------------------------------------
-- Table structure for `clinical_diagnoses`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `clinical_diagnoses`;
CREATE TABLE `clinical_diagnoses` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `encounter_id` int(10) unsigned NOT NULL,
  `patient_id` int(10) unsigned NOT NULL,
  `icd10_code` varchar(20) DEFAULT NULL,
  `diagnosis_name` varchar(255) NOT NULL,
  `diagnosis_type` enum('Primary','Secondary','Differential','Provisional') NOT NULL DEFAULT 'Primary',
  `status` enum('Active','Resolved','Chronic') NOT NULL DEFAULT 'Active',
  `notes` text DEFAULT NULL,
  `diagnosed_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_diagnoses_encounter` (`encounter_id`),
  KEY `idx_diagnoses_patient` (`patient_id`),
  CONSTRAINT `fk_diag_encounter` FOREIGN KEY (`encounter_id`) REFERENCES `clinical_encounters` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_diag_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Table structure for `clinical_encounters`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `clinical_encounters`;
CREATE TABLE `clinical_encounters` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` int(10) unsigned NOT NULL,
  `doctor_id` int(10) unsigned NOT NULL,
  `appointment_id` int(10) unsigned DEFAULT NULL,
  `encounter_type` enum('Outpatient','Emergency','Inpatient','FollowUp','Teleconsultation') NOT NULL DEFAULT 'Outpatient',
  `chief_complaint` text NOT NULL,
  `history_of_present_illness` text DEFAULT NULL,
  `physical_examination` text DEFAULT NULL,
  `clinical_assessment` text DEFAULT NULL,
  `treatment_plan` text DEFAULT NULL,
  `follow_up_date` date DEFAULT NULL,
  `status` enum('In-Progress','Completed','Cancelled') NOT NULL DEFAULT 'In-Progress',
  `encounter_datetime` datetime NOT NULL DEFAULT current_timestamp(),
  `completed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_encounter_patient` (`patient_id`),
  KEY `idx_encounter_doctor` (`doctor_id`),
  KEY `idx_encounter_appt` (`appointment_id`),
  CONSTRAINT `fk_encounter_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_encounter_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_encounter_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Table structure for `departments`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `departments`;
CREATE TABLE `departments` (
  `id` smallint(5) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `head_user_id` int(10) unsigned DEFAULT NULL COMMENT 'FK to users (doctor who heads this dept)',
  `phone` varchar(20) DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_departments_name` (`name`),
  KEY `fk_departments_head_user` (`head_user_id`),
  CONSTRAINT `fk_departments_head_user` FOREIGN KEY (`head_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `departments`
INSERT INTO `departments` (`id`, `name`, `description`, `head_user_id`, `phone`, `location`, `created_at`) VALUES ('1', 'Cardiology', 'Heart and cardiovascular diseases', NULL, '+966112220001', 'Building A, Floor 2', '2026-09-20 22:13:51');
INSERT INTO `departments` (`id`, `name`, `description`, `head_user_id`, `phone`, `location`, `created_at`) VALUES ('2', 'Pediatrics', 'Medical care for infants, children and teens', NULL, '+966112220002', 'Building B, Floor 1', '2026-09-20 22:13:51');
INSERT INTO `departments` (`id`, `name`, `description`, `head_user_id`, `phone`, `location`, `created_at`) VALUES ('3', 'Orthopedics', 'Bone, joint and musculoskeletal conditions', NULL, '+966112220003', 'Building A, Floor 3', '2026-09-20 22:13:51');
INSERT INTO `departments` (`id`, `name`, `description`, `head_user_id`, `phone`, `location`, `created_at`) VALUES ('4', 'Neurology', 'Brain, spinal cord and nervous system', NULL, '+966112220004', 'Building C, Floor 2', '2026-09-20 22:13:51');
INSERT INTO `departments` (`id`, `name`, `description`, `head_user_id`, `phone`, `location`, `created_at`) VALUES ('5', 'General Medicine', 'Primary care and general internal medicine', NULL, '+966112220005', 'Building A, Floor 1', '2026-09-20 22:13:51');
INSERT INTO `departments` (`id`, `name`, `description`, `head_user_id`, `phone`, `location`, `created_at`) VALUES ('6', 'Laboratory', 'Diagnostic laboratory services', NULL, '+966112220006', 'Building D, Floor 1', '2026-09-20 22:13:51');
INSERT INTO `departments` (`id`, `name`, `description`, `head_user_id`, `phone`, `location`, `created_at`) VALUES ('7', 'Pharmacy', 'Hospital pharmacy and drug dispensing', NULL, '+966112220007', 'Building A, Ground Floor', '2026-09-20 22:13:51');


-- ------------------------------------------------------------
-- Table structure for `doctors`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `doctors`;
CREATE TABLE `doctors` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `department_id` smallint(5) unsigned DEFAULT NULL,
  `specialization` varchar(150) NOT NULL,
  `license_number` varchar(80) DEFAULT NULL,
  `qualification` varchar(255) DEFAULT NULL,
  `years_experience` tinyint(3) unsigned DEFAULT 0,
  `consultation_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `room_number` varchar(20) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `available_days` varchar(100) DEFAULT NULL COMMENT 'e.g. Mon,Tue,Wed',
  `available_from` time DEFAULT NULL,
  `available_to` time DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_doctors_user_id` (`user_id`),
  KEY `idx_doctors_department` (`department_id`),
  KEY `idx_doctors_specialization` (`specialization`),
  CONSTRAINT `fk_doctors_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_doctors_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `doctors`
INSERT INTO `doctors` (`id`, `user_id`, `department_id`, `specialization`, `license_number`, `qualification`, `years_experience`, `consultation_fee`, `room_number`, `bio`, `available_days`, `available_from`, `available_to`, `created_at`, `updated_at`) VALUES ('1', '2', '1', 'Cardiologist', 'SA-CARD-2005-001', 'MD, FACC, Saudi Board Cardiology', '18', '300.00', 'A-201', NULL, 'Mon,Tue,Wed,Thu', '08:00:00', '16:00:00', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `doctors` (`id`, `user_id`, `department_id`, `specialization`, `license_number`, `qualification`, `years_experience`, `consultation_fee`, `room_number`, `bio`, `available_days`, `available_from`, `available_to`, `created_at`, `updated_at`) VALUES ('2', '3', '2', 'Pediatrician', 'SA-PEDI-2010-002', 'MD, DCH, Arab Board Pediatrics', '14', '200.00', 'B-101', NULL, 'Mon,Tue,Thu,Sun', '09:00:00', '17:00:00', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `doctors` (`id`, `user_id`, `department_id`, `specialization`, `license_number`, `qualification`, `years_experience`, `consultation_fee`, `room_number`, `bio`, `available_days`, `available_from`, `available_to`, `created_at`, `updated_at`) VALUES ('3', '4', '3', 'Orthopedic Surgeon', 'SA-ORTH-2002-003', 'MD, FRCS, Arab Board Orthopedics', '22', '350.00', 'A-301', NULL, 'Sun,Mon,Wed,Thu', '07:30:00', '15:30:00', '2026-09-20 22:13:51', '2026-09-20 22:13:51');


-- ------------------------------------------------------------
-- Table structure for `emergency_visits`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `emergency_visits`;
CREATE TABLE `emergency_visits` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` int(10) unsigned NOT NULL,
  `triage_level` enum('Level1-Resuscitation','Level2-Emergent','Level3-Urgent','Level4-LessUrgent','Level5-NonUrgent') NOT NULL DEFAULT 'Level3-Urgent',
  `arrival_mode` enum('Ambulance','Walk-in','Police','Transfer') NOT NULL DEFAULT 'Walk-in',
  `chief_complaint` text NOT NULL,
  `triage_nurse_id` int(10) unsigned DEFAULT NULL,
  `assigned_doctor_id` int(10) unsigned DEFAULT NULL,
  `status` enum('Triage','Waiting','Under-Treatment','Admitted','Discharged','Transferred','Deceased') NOT NULL DEFAULT 'Triage',
  `disposition_notes` text DEFAULT NULL,
  `arrival_datetime` datetime NOT NULL DEFAULT current_timestamp(),
  `disposition_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_er_patient` (`patient_id`),
  KEY `idx_er_status` (`status`),
  KEY `idx_er_triage` (`triage_level`),
  KEY `fk_er_nurse` (`triage_nurse_id`),
  KEY `fk_er_doctor` (`assigned_doctor_id`),
  CONSTRAINT `fk_er_doctor` FOREIGN KEY (`assigned_doctor_id`) REFERENCES `doctors` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_er_nurse` FOREIGN KEY (`triage_nurse_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_er_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `emergency_visits`
INSERT INTO `emergency_visits` (`id`, `patient_id`, `triage_level`, `arrival_mode`, `chief_complaint`, `triage_nurse_id`, `assigned_doctor_id`, `status`, `disposition_notes`, `arrival_datetime`, `disposition_datetime`) VALUES ('1', '1', 'Level2-Emergent', 'Ambulance', 'ألم شديد في الصدر وضيق تنفس حاد وصعوبة في الشهيق', NULL, NULL, 'Waiting', NULL, '2026-09-21 04:00:31', NULL);


-- ------------------------------------------------------------
-- Table structure for `insurance_claims`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `insurance_claims`;
CREATE TABLE `insurance_claims` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `claim_number` varchar(40) NOT NULL,
  `invoice_id` int(10) unsigned NOT NULL,
  `patient_id` int(10) unsigned NOT NULL,
  `company_id` int(10) unsigned NOT NULL,
  `plan_id` int(10) unsigned NOT NULL,
  `total_claimed_amount` decimal(12,2) NOT NULL,
  `approved_amount` decimal(12,2) DEFAULT NULL,
  `patient_share_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('Draft','Submitted','Under-Review','Approved','Partially-Approved','Rejected') NOT NULL DEFAULT 'Draft',
  `rejection_reason` text DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `adjudicated_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_claim_number` (`claim_number`),
  KEY `idx_claim_invoice` (`invoice_id`),
  KEY `idx_claim_company` (`company_id`),
  KEY `fk_claim_patient` (`patient_id`),
  KEY `fk_claim_plan` (`plan_id`),
  CONSTRAINT `fk_claim_company` FOREIGN KEY (`company_id`) REFERENCES `insurance_companies` (`id`),
  CONSTRAINT `fk_claim_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_claim_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_claim_plan` FOREIGN KEY (`plan_id`) REFERENCES `insurance_plans` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Table structure for `insurance_companies`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `insurance_companies`;
CREATE TABLE `insurance_companies` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `code` varchar(50) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `portal_url` varchar(255) DEFAULT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_insurance_code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `insurance_companies`
INSERT INTO `insurance_companies` (`id`, `name`, `code`, `phone`, `email`, `portal_url`, `status`, `created_at`) VALUES ('1', 'ÔÑßÉ ÈæÈÇ ÇáÚÑÈíÉ ááÊÃãíä ÇáÊÚÇæäí', 'BUPA-SA', '8002440307', 'claims@bupa.com.sa', NULL, 'Active', '2026-09-21 03:50:46');
INSERT INTO `insurance_companies` (`id`, `name`, `code`, `phone`, `email`, `portal_url`, `status`, `created_at`) VALUES ('2', 'ÔÑßÉ ÇáÊÚÇæäíÉ ááÊÃãíä', 'TAWUNIYA-SA', '920019990', 'medical@tawuniya.com.sa', NULL, 'Active', '2026-09-21 03:50:46');
INSERT INTO `insurance_companies` (`id`, `name`, `code`, `phone`, `email`, `portal_url`, `status`, `created_at`) VALUES ('4', 'شركة التعاونية للتأمين', 'TAWUNIYA', '920019990', 'medical@tawuniya.com.sa', 'https://portal.tawuniya.com.sa', 'Active', '2026-09-21 04:00:31');
INSERT INTO `insurance_companies` (`id`, `name`, `code`, `phone`, `email`, `portal_url`, `status`, `created_at`) VALUES ('5', 'شركة ميدغلف للتأمين', 'MEDGULF', '8004414442', 'approval@medgulf.com.sa', 'https://claims.medgulf.com.sa', 'Active', '2026-09-21 04:00:31');


-- ------------------------------------------------------------
-- Table structure for `insurance_plans`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `insurance_plans`;
CREATE TABLE `insurance_plans` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `plan_name` varchar(150) NOT NULL,
  `coverage_percentage` decimal(5,2) NOT NULL DEFAULT 80.00 COMMENT 'e.g. 80.00%',
  `max_annual_limit` decimal(12,2) DEFAULT NULL,
  `copay_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `deductible` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  PRIMARY KEY (`id`),
  KEY `idx_ins_plan_company` (`company_id`),
  CONSTRAINT `fk_ins_plan_company` FOREIGN KEY (`company_id`) REFERENCES `insurance_companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `insurance_plans`
INSERT INTO `insurance_plans` (`id`, `company_id`, `plan_name`, `coverage_percentage`, `max_annual_limit`, `copay_amount`, `deductible`, `status`) VALUES ('1', '1', 'ÇáÝÆÉ ÇáÐåÈíÉ (VIP Gold)', '90.00', NULL, '20.00', '0.00', 'Active');
INSERT INTO `insurance_plans` (`id`, `company_id`, `plan_name`, `coverage_percentage`, `max_annual_limit`, `copay_amount`, `deductible`, `status`) VALUES ('2', '1', 'ÇáÝÆÉ ÇáÝÖíÉ (Silver)', '80.00', NULL, '50.00', '0.00', 'Active');
INSERT INTO `insurance_plans` (`id`, `company_id`, `plan_name`, `coverage_percentage`, `max_annual_limit`, `copay_amount`, `deductible`, `status`) VALUES ('3', '2', 'ÇáÈáÇÊíäí ÇáÔÇãá (Platinum)', '100.00', NULL, '0.00', '0.00', 'Active');
INSERT INTO `insurance_plans` (`id`, `company_id`, `plan_name`, `coverage_percentage`, `max_annual_limit`, `copay_amount`, `deductible`, `status`) VALUES ('4', '1', 'الفئة الذهبية (Gold Class)', '80.00', '500000.00', '50.00', '0.00', 'Active');
INSERT INTO `insurance_plans` (`id`, `company_id`, `plan_name`, `coverage_percentage`, `max_annual_limit`, `copay_amount`, `deductible`, `status`) VALUES ('5', '1', 'الفئة البلاتينية (VIP Platinum)', '95.00', '1000000.00', '20.00', '0.00', 'Active');
INSERT INTO `insurance_plans` (`id`, `company_id`, `plan_name`, `coverage_percentage`, `max_annual_limit`, `copay_amount`, `deductible`, `status`) VALUES ('6', '4', 'فئة الفضي الشامل (Silver)', '75.00', '300000.00', '75.00', '0.00', 'Active');
INSERT INTO `insurance_plans` (`id`, `company_id`, `plan_name`, `coverage_percentage`, `max_annual_limit`, `copay_amount`, `deductible`, `status`) VALUES ('7', '4', 'فئة التميز الماسي (Diamond)', '90.00', '750000.00', '30.00', '0.00', 'Active');
INSERT INTO `insurance_plans` (`id`, `company_id`, `plan_name`, `coverage_percentage`, `max_annual_limit`, `copay_amount`, `deductible`, `status`) VALUES ('8', '5', 'البرنامج الأساسي (Standard)', '80.00', '250000.00', '50.00', '0.00', 'Active');


-- ------------------------------------------------------------
-- Table structure for `inventory_transactions`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `inventory_transactions`;
CREATE TABLE `inventory_transactions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `medicine_id` int(10) unsigned NOT NULL,
  `batch_id` int(10) unsigned DEFAULT NULL,
  `transaction_type` enum('Receipt','Dispense','Return','Adjustment','Damage','Expiry-Disposal') NOT NULL,
  `quantity` int(11) NOT NULL COMMENT 'Positive for additions, negative for deductions',
  `unit_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `reference_type` varchar(50) DEFAULT NULL COMMENT 'e.g. Prescription, PO',
  `reference_id` int(10) unsigned DEFAULT NULL,
  `performed_by` int(10) unsigned NOT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_inv_tx_med` (`medicine_id`),
  KEY `idx_inv_tx_batch` (`batch_id`),
  KEY `fk_inv_tx_user` (`performed_by`),
  CONSTRAINT `fk_inv_tx_batch` FOREIGN KEY (`batch_id`) REFERENCES `medicine_batches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_inv_tx_med` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_inv_tx_user` FOREIGN KEY (`performed_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Table structure for `invoice_items`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `invoice_items`;
CREATE TABLE `invoice_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `invoice_id` int(10) unsigned NOT NULL,
  `item_type` enum('Consultation','Medication','Lab Test','Room Charge','Other') NOT NULL,
  `description` varchar(255) NOT NULL,
  `quantity` smallint(5) unsigned NOT NULL DEFAULT 1,
  `unit_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_invoice_items_invoice` (`invoice_id`),
  CONSTRAINT `fk_invoice_items_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `invoice_items`
INSERT INTO `invoice_items` (`id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `total_price`, `created_at`) VALUES ('1', '1', 'Consultation', 'Cardiology Consultation - Dr. Ahmad Al-Rashid', '1', '300.00', '300.00', '2026-09-20 22:13:51');
INSERT INTO `invoice_items` (`id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `total_price`, `created_at`) VALUES ('2', '1', 'Lab Test', 'Complete Blood Count (CBC)', '1', '80.00', '80.00', '2026-09-20 22:13:51');
INSERT INTO `invoice_items` (`id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `total_price`, `created_at`) VALUES ('3', '1', 'Lab Test', 'Kidney Function Tests (KFT)', '1', '130.00', '130.00', '2026-09-20 22:13:51');
INSERT INTO `invoice_items` (`id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `total_price`, `created_at`) VALUES ('4', '1', 'Medication', 'Amlodipine 5mg x30 Tablets', '30', '1.20', '36.00', '2026-09-20 22:13:51');
INSERT INTO `invoice_items` (`id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `total_price`, `created_at`) VALUES ('5', '1', 'Medication', 'Atorvastatin 20mg x30 Tablets', '30', '2.50', '75.00', '2026-09-20 22:13:51');
INSERT INTO `invoice_items` (`id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `total_price`, `created_at`) VALUES ('6', '1', 'Medication', 'Furosemide 40mg x28 Tablets', '28', '0.33', '9.00', '2026-09-20 22:13:51');
INSERT INTO `invoice_items` (`id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `total_price`, `created_at`) VALUES ('7', '2', 'Consultation', 'Pediatrics Consultation - Dr. Sara Hassan', '1', '200.00', '200.00', '2026-09-20 22:13:51');
INSERT INTO `invoice_items` (`id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `total_price`, `created_at`) VALUES ('8', '2', 'Medication', 'Paracetamol 500mg x20 Tablets', '20', '0.15', '3.00', '2026-09-20 22:13:51');
INSERT INTO `invoice_items` (`id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `total_price`, `created_at`) VALUES ('9', '2', 'Medication', 'Cetirizine 10mg x7 Tablets', '7', '0.40', '2.80', '2026-09-20 22:13:51');
INSERT INTO `invoice_items` (`id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `total_price`, `created_at`) VALUES ('10', '2', 'Other', 'Nursing and administrative fees', '1', '27.20', '27.20', '2026-09-20 22:13:51');
INSERT INTO `invoice_items` (`id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `total_price`, `created_at`) VALUES ('11', '3', 'Consultation', 'Cardiology Consultation - Dr. Ahmad Al-Rashid', '1', '300.00', '300.00', '2026-09-20 22:13:51');
INSERT INTO `invoice_items` (`id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `total_price`, `created_at`) VALUES ('12', '3', 'Lab Test', 'Blood Glucose (Fasting)', '1', '40.00', '40.00', '2026-09-20 22:13:51');
INSERT INTO `invoice_items` (`id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `total_price`, `created_at`) VALUES ('13', '3', 'Lab Test', 'HbA1c (Glycated Hemoglobin)', '1', '100.00', '100.00', '2026-09-20 22:13:51');
INSERT INTO `invoice_items` (`id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `total_price`, `created_at`) VALUES ('14', '4', 'Consultation', 'Cardiology Consultation - Dr. Ahmad Al-Rashid', '1', '300.00', '300.00', '2026-09-20 22:13:51');
INSERT INTO `invoice_items` (`id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `total_price`, `created_at`) VALUES ('15', '4', 'Lab Test', 'Lipid Profile', '1', '120.00', '120.00', '2026-09-20 22:13:51');
INSERT INTO `invoice_items` (`id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `total_price`, `created_at`) VALUES ('16', '4', 'Other', 'Administrative fees', '1', '50.00', '50.00', '2026-09-20 22:13:51');
INSERT INTO `invoice_items` (`id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `total_price`, `created_at`) VALUES ('17', '4', 'Medication', 'Atorvastatin 20mg x30 Tablets (initial supply)', '30', '2.50', '75.00', '2026-09-20 22:13:51');
INSERT INTO `invoice_items` (`id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `total_price`, `created_at`) VALUES ('18', '4', 'Medication', 'Aspirin 81mg x30 Tablets', '30', '0.17', '5.10', '2026-09-20 22:13:51');
INSERT INTO `invoice_items` (`id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `total_price`, `created_at`) VALUES ('19', '4', 'Medication', 'Amlodipine 5mg x30 Tablets', '30', '1.20', '36.00', '2026-09-20 22:13:51');
INSERT INTO `invoice_items` (`id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `total_price`, `created_at`) VALUES ('20', '5', 'Consultation', 'كشف واستشارة طبية عامة', '1', '100.00', '100.00', '2026-09-21 03:56:28');
INSERT INTO `invoice_items` (`id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `total_price`, `created_at`) VALUES ('21', '5', 'Other', 'مضادات', '3', '1000.00', '3000.00', '2026-09-21 03:56:28');


-- ------------------------------------------------------------
-- Table structure for `invoices`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `invoices`;
CREATE TABLE `invoices` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `invoice_number` varchar(30) NOT NULL COMMENT 'e.g. INV-2024-000001',
  `patient_id` int(10) unsigned NOT NULL,
  `appointment_id` int(10) unsigned DEFAULT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `tax` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `amount_paid` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payment_status` enum('Unpaid','Partial','Paid','Cancelled') NOT NULL DEFAULT 'Unpaid',
  `payment_method` enum('Cash','Card','Insurance','Bank Transfer') DEFAULT NULL,
  `issued_date` date NOT NULL,
  `due_date` date DEFAULT NULL,
  `paid_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_invoices_number` (`invoice_number`),
  KEY `idx_invoices_patient` (`patient_id`),
  KEY `idx_invoices_appointment` (`appointment_id`),
  KEY `idx_invoices_payment_status` (`payment_status`),
  KEY `fk_invoices_created_by` (`created_by`),
  CONSTRAINT `fk_invoices_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_invoices_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_invoices_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `invoices`
INSERT INTO `invoices` (`id`, `invoice_number`, `patient_id`, `appointment_id`, `subtotal`, `discount`, `tax`, `total_amount`, `amount_paid`, `payment_status`, `payment_method`, `issued_date`, `due_date`, `paid_date`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES ('1', 'INV-2024-000001', '3', '3', '630.00', '0.00', '0.00', '630.00', '630.00', 'Paid', 'Card', '2026-09-13', NULL, '2026-09-13', NULL, '9', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `invoices` (`id`, `invoice_number`, `patient_id`, `appointment_id`, `subtotal`, `discount`, `tax`, `total_amount`, `amount_paid`, `payment_status`, `payment_method`, `issued_date`, `due_date`, `paid_date`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES ('2', 'INV-2024-000002', '4', '4', '233.00', '0.00', '0.00', '233.00', '233.00', 'Paid', 'Cash', '2026-09-15', NULL, '2026-09-15', NULL, '9', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `invoices` (`id`, `invoice_number`, `patient_id`, `appointment_id`, `subtotal`, `discount`, `tax`, `total_amount`, `amount_paid`, `payment_status`, `payment_method`, `issued_date`, `due_date`, `paid_date`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES ('3', 'INV-2024-000003', '1', '1', '420.00', '0.00', '0.00', '420.00', '0.00', 'Unpaid', NULL, '2026-09-20', NULL, NULL, NULL, '9', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `invoices` (`id`, `invoice_number`, `patient_id`, `appointment_id`, `subtotal`, `discount`, `tax`, `total_amount`, `amount_paid`, `payment_status`, `payment_method`, `issued_date`, `due_date`, `paid_date`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES ('4', 'INV-2024-000004', '3', '7', '570.00', '0.00', '0.00', '570.00', '570.00', 'Paid', 'Insurance', '2026-09-06', NULL, '2026-09-07', NULL, '9', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `invoices` (`id`, `invoice_number`, `patient_id`, `appointment_id`, `subtotal`, `discount`, `tax`, `total_amount`, `amount_paid`, `payment_status`, `payment_method`, `issued_date`, `due_date`, `paid_date`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES ('5', 'INV-2026-000001', '2', NULL, '3100.00', '0.00', '15.00', '3115.00', '3115.00', 'Paid', 'Insurance', '2026-09-21', '2026-09-28', '2026-09-21', NULL, '1', '2026-09-21 03:56:28', '2026-09-21 03:56:55');


-- ------------------------------------------------------------
-- Table structure for `laboratory_requests`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `laboratory_requests`;
CREATE TABLE `laboratory_requests` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` int(10) unsigned NOT NULL,
  `doctor_id` int(10) unsigned NOT NULL,
  `appointment_id` int(10) unsigned DEFAULT NULL,
  `test_id` int(10) unsigned NOT NULL,
  `requested_date` date NOT NULL,
  `priority` enum('Routine','Urgent','Stat') NOT NULL DEFAULT 'Routine',
  `clinical_notes` text DEFAULT NULL,
  `status` enum('Pending','Sample-Collected','Processing','Completed','Verified','Cancelled') NOT NULL DEFAULT 'Pending',
  `technician_id` int(10) unsigned DEFAULT NULL,
  `sample_collected_at` datetime DEFAULT NULL,
  `sample_collected_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_lab_req_patient` (`patient_id`),
  KEY `idx_lab_req_doctor` (`doctor_id`),
  KEY `idx_lab_req_test` (`test_id`),
  KEY `idx_lab_req_status` (`status`),
  KEY `fk_lab_req_appointment` (`appointment_id`),
  KEY `fk_lab_req_tech` (`technician_id`),
  KEY `fk_lab_req_collector` (`sample_collected_by`),
  CONSTRAINT `fk_lab_req_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_lab_req_collector` FOREIGN KEY (`sample_collected_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_lab_req_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_lab_req_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_lab_req_tech` FOREIGN KEY (`technician_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_lab_req_test` FOREIGN KEY (`test_id`) REFERENCES `laboratory_tests` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `laboratory_requests`
INSERT INTO `laboratory_requests` (`id`, `patient_id`, `doctor_id`, `appointment_id`, `test_id`, `requested_date`, `priority`, `clinical_notes`, `status`, `technician_id`, `sample_collected_at`, `sample_collected_by`, `created_at`, `updated_at`) VALUES ('1', '3', '1', '3', '1', '2026-09-13', 'Urgent', 'Patient with chest pain - rule out MI', 'Completed', '7', NULL, NULL, '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `laboratory_requests` (`id`, `patient_id`, `doctor_id`, `appointment_id`, `test_id`, `requested_date`, `priority`, `clinical_notes`, `status`, `technician_id`, `sample_collected_at`, `sample_collected_by`, `created_at`, `updated_at`) VALUES ('2', '3', '1', '3', '6', '2026-09-13', 'Routine', 'CKD monitoring - check creatinine', 'Completed', '7', NULL, NULL, '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `laboratory_requests` (`id`, `patient_id`, `doctor_id`, `appointment_id`, `test_id`, `requested_date`, `priority`, `clinical_notes`, `status`, `technician_id`, `sample_collected_at`, `sample_collected_by`, `created_at`, `updated_at`) VALUES ('3', '3', '1', '7', '4', '2026-09-06', 'Routine', 'Lipid profile for CAD risk assessment', 'Completed', '7', NULL, NULL, '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `laboratory_requests` (`id`, `patient_id`, `doctor_id`, `appointment_id`, `test_id`, `requested_date`, `priority`, `clinical_notes`, `status`, `technician_id`, `sample_collected_at`, `sample_collected_by`, `created_at`, `updated_at`) VALUES ('4', '1', '1', '1', '2', '2026-09-20', 'Routine', 'Routine DM monitoring', 'Pending', NULL, NULL, NULL, '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `laboratory_requests` (`id`, `patient_id`, `doctor_id`, `appointment_id`, `test_id`, `requested_date`, `priority`, `clinical_notes`, `status`, `technician_id`, `sample_collected_at`, `sample_collected_by`, `created_at`, `updated_at`) VALUES ('5', '1', '1', '1', '3', '2026-09-20', 'Routine', 'HbA1c for glycemic control', 'Pending', NULL, NULL, NULL, '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `laboratory_requests` (`id`, `patient_id`, `doctor_id`, `appointment_id`, `test_id`, `requested_date`, `priority`, `clinical_notes`, `status`, `technician_id`, `sample_collected_at`, `sample_collected_by`, `created_at`, `updated_at`) VALUES ('6', '2', '2', '2', '1', '2026-09-20', 'Urgent', 'CBC for suspected infection', '', '7', NULL, NULL, '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `laboratory_requests` (`id`, `patient_id`, `doctor_id`, `appointment_id`, `test_id`, `requested_date`, `priority`, `clinical_notes`, `status`, `technician_id`, `sample_collected_at`, `sample_collected_by`, `created_at`, `updated_at`) VALUES ('7', '1', '3', NULL, '5', '2026-09-20', 'Urgent', NULL, 'Pending', NULL, NULL, NULL, '2026-09-20 22:21:43', '2026-09-20 22:21:43');


-- ------------------------------------------------------------
-- Table structure for `laboratory_results`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `laboratory_results`;
CREATE TABLE `laboratory_results` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `request_id` int(10) unsigned NOT NULL,
  `result_value` text NOT NULL,
  `result_unit` varchar(50) DEFAULT NULL,
  `is_abnormal` tinyint(1) NOT NULL DEFAULT 0,
  `flag` enum('Normal','High','Low','Abnormal','Critical') NOT NULL DEFAULT 'Normal',
  `technician_notes` text DEFAULT NULL,
  `reported_by` int(10) unsigned DEFAULT NULL,
  `verified_by` int(10) unsigned DEFAULT NULL,
  `reported_at` datetime NOT NULL DEFAULT current_timestamp(),
  `verified_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_lab_result_request` (`request_id`),
  KEY `idx_lab_result_reported_by` (`reported_by`),
  KEY `fk_lab_result_verified_by` (`verified_by`),
  CONSTRAINT `fk_lab_result_reported_by` FOREIGN KEY (`reported_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_lab_result_request` FOREIGN KEY (`request_id`) REFERENCES `laboratory_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_lab_result_verified_by` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `laboratory_results`
INSERT INTO `laboratory_results` (`id`, `request_id`, `result_value`, `result_unit`, `is_abnormal`, `flag`, `technician_notes`, `reported_by`, `verified_by`, `reported_at`, `verified_at`) VALUES ('1', '1', 'WBC: 7.2, RBC: 4.5, Hemoglobin: 13.2, Hematocrit: 39.6%, Platelets: 220', 'x10^9/L', '0', 'Normal', 'Results within normal limits. No evidence of acute inflammatory process.', '7', NULL, '2026-09-15 02:13:51', NULL);
INSERT INTO `laboratory_results` (`id`, `request_id`, `result_value`, `result_unit`, `is_abnormal`, `flag`, `technician_notes`, `reported_by`, `verified_by`, `reported_at`, `verified_at`) VALUES ('2', '2', 'Creatinine: 1.8, BUN: 28, eGFR: 42', 'mg/dL', '1', 'Normal', 'Elevated creatinine consistent with CKD Stage 3a. Recommend nephrology referral.', '7', NULL, '2026-09-15 04:13:51', NULL);
INSERT INTO `laboratory_results` (`id`, `request_id`, `result_value`, `result_unit`, `is_abnormal`, `flag`, `technician_notes`, `reported_by`, `verified_by`, `reported_at`, `verified_at`) VALUES ('3', '3', 'Total Cholesterol: 245, LDL: 160, HDL: 38, Triglycerides: 235', 'mg/dL', '1', 'Normal', 'Dyslipidemia: Elevated TC, LDL and TG with low HDL. High cardiovascular risk. Statin therapy recommended.', '7', NULL, '2026-09-08 04:13:51', NULL);


-- ------------------------------------------------------------
-- Table structure for `laboratory_tests`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `laboratory_tests`;
CREATE TABLE `laboratory_tests` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(200) NOT NULL,
  `category` varchar(100) DEFAULT NULL COMMENT 'e.g. Hematology, Biochemistry',
  `description` text DEFAULT NULL,
  `normal_range` varchar(200) DEFAULT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `turnaround_hours` tinyint(3) unsigned NOT NULL DEFAULT 24,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_lab_tests_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `laboratory_tests`
INSERT INTO `laboratory_tests` (`id`, `name`, `category`, `description`, `normal_range`, `unit`, `price`, `turnaround_hours`, `status`, `created_at`) VALUES ('1', 'Complete Blood Count (CBC)', 'Hematology', 'Full blood cell analysis', 'WBC: 4.5-11 x10^9/L', 'x10^9/L', '80.00', '4', 'Active', '2026-09-20 22:13:51');
INSERT INTO `laboratory_tests` (`id`, `name`, `category`, `description`, `normal_range`, `unit`, `price`, `turnaround_hours`, `status`, `created_at`) VALUES ('2', 'Blood Glucose (Fasting)', 'Biochemistry', 'Fasting blood sugar level', '70-100', 'mg/dL', '40.00', '2', 'Active', '2026-09-20 22:13:51');
INSERT INTO `laboratory_tests` (`id`, `name`, `category`, `description`, `normal_range`, `unit`, `price`, `turnaround_hours`, `status`, `created_at`) VALUES ('3', 'HbA1c (Glycated Hemoglobin)', 'Biochemistry', 'Long-term blood glucose control', '<5.7%', '%', '100.00', '24', 'Active', '2026-09-20 22:13:51');
INSERT INTO `laboratory_tests` (`id`, `name`, `category`, `description`, `normal_range`, `unit`, `price`, `turnaround_hours`, `status`, `created_at`) VALUES ('4', 'Lipid Profile', 'Biochemistry', 'Total cholesterol, LDL, HDL, Triglycerides', 'TC <200 mg/dL', 'mg/dL', '120.00', '6', 'Active', '2026-09-20 22:13:51');
INSERT INTO `laboratory_tests` (`id`, `name`, `category`, `description`, `normal_range`, `unit`, `price`, `turnaround_hours`, `status`, `created_at`) VALUES ('5', 'Liver Function Tests (LFT)', 'Biochemistry', 'ALT, AST, ALP, Bilirubin', 'ALT: 7-56 U/L', 'U/L', '150.00', '8', 'Active', '2026-09-20 22:13:51');
INSERT INTO `laboratory_tests` (`id`, `name`, `category`, `description`, `normal_range`, `unit`, `price`, `turnaround_hours`, `status`, `created_at`) VALUES ('6', 'Kidney Function Tests (KFT)', 'Biochemistry', 'Creatinine, BUN, eGFR', 'Creatinine: 0.6-1.2', 'mg/dL', '130.00', '6', 'Active', '2026-09-20 22:13:51');
INSERT INTO `laboratory_tests` (`id`, `name`, `category`, `description`, `normal_range`, `unit`, `price`, `turnaround_hours`, `status`, `created_at`) VALUES ('7', 'Urine Analysis (Urinalysis)', 'Urinalysis', 'Physical, chemical and microscopic urine analysis', 'Normal', 'N/A', '50.00', '3', 'Active', '2026-09-20 22:13:51');
INSERT INTO `laboratory_tests` (`id`, `name`, `category`, `description`, `normal_range`, `unit`, `price`, `turnaround_hours`, `status`, `created_at`) VALUES ('8', 'Thyroid Stimulating Hormone (TSH)', 'Endocrinology', 'Thyroid function assessment', '0.4-4.0', 'mIU/L', '120.00', '24', 'Active', '2026-09-20 22:13:51');
INSERT INTO `laboratory_tests` (`id`, `name`, `category`, `description`, `normal_range`, `unit`, `price`, `turnaround_hours`, `status`, `created_at`) VALUES ('9', 'C-Reactive Protein (CRP)', 'Immunology', 'Inflammation marker', '<10', 'mg/L', '90.00', '4', 'Active', '2026-09-20 22:13:51');
INSERT INTO `laboratory_tests` (`id`, `name`, `category`, `description`, `normal_range`, `unit`, `price`, `turnaround_hours`, `status`, `created_at`) VALUES ('10', 'ECG (Electrocardiogram)', 'Cardiology', '12-lead electrocardiogram interpretation', 'Normal sinus rhythm', 'N/A', '100.00', '1', 'Active', '2026-09-20 22:13:51');
INSERT INTO `laboratory_tests` (`id`, `name`, `category`, `description`, `normal_range`, `unit`, `price`, `turnaround_hours`, `status`, `created_at`) VALUES ('11', 'Chest X-Ray', 'Radiology', 'Posteroanterior chest radiograph', 'Normal cardiothoracic ratio', 'N/A', '150.00', '2', 'Active', '2026-09-20 22:13:51');
INSERT INTO `laboratory_tests` (`id`, `name`, `category`, `description`, `normal_range`, `unit`, `price`, `turnaround_hours`, `status`, `created_at`) VALUES ('12', 'Prothrombin Time (PT/INR)', 'Hematology', 'Coagulation / clotting time', 'INR: 0.9-1.1', 'ratio', '80.00', '3', 'Active', '2026-09-20 22:13:51');


-- ------------------------------------------------------------
-- Table structure for `medical_services`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `medical_services`;
CREATE TABLE `medical_services` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(200) NOT NULL,
  `code` varchar(50) NOT NULL,
  `category` enum('Consultation','Laboratory','Radiology','Nursing','Surgery','Inpatient','Emergency','Pharmacy','Other') NOT NULL DEFAULT 'Other',
  `standard_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `description` text DEFAULT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_service_code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `medical_services`
INSERT INTO `medical_services` (`id`, `name`, `code`, `category`, `standard_price`, `description`, `status`) VALUES ('1', 'كشف استشاري عام', 'SRV-CONS-01', 'Consultation', '150.00', 'معاينة وفحص إكلينيكي بواسطة استشاري', 'Active');
INSERT INTO `medical_services` (`id`, `name`, `code`, `category`, `standard_price`, `description`, `status`) VALUES ('2', 'كشف متابعة دورية', 'SRV-CONS-02', 'Consultation', '75.00', 'متابعة للمرضى المسجلين خلال أسبوعين', 'Active');
INSERT INTO `medical_services` (`id`, `name`, `code`, `category`, `standard_price`, `description`, `status`) VALUES ('3', 'استقبال وفحص طوارئ مع إنعاش أولي', 'SRV-EMERG-01', 'Emergency', '200.00', 'تقييم وفرز طوارئ مع تركيب قنية ومحاليل أولية', 'Active');
INSERT INTO `medical_services` (`id`, `name`, `code`, `category`, `standard_price`, `description`, `status`) VALUES ('4', 'استئصال الزائدة الدودية بالمنظار (Laparoscopic Appendectomy)', 'SRV-SURG-01', 'Surgery', '6500.00', 'جراحة استئصال الزائدة بالمنظار شاملاً التخدير', 'Active');
INSERT INTO `medical_services` (`id`, `name`, `code`, `category`, `standard_price`, `description`, `status`) VALUES ('5', 'استئصال المرارة بالمنظار (Laparoscopic Cholecystectomy)', 'SRV-SURG-02', 'Surgery', '8500.00', 'استئصال المرارة شاملاً فريق التخدير والتمريض والجراحة', 'Active');
INSERT INTO `medical_services` (`id`, `name`, `code`, `category`, `standard_price`, `description`, `status`) VALUES ('6', 'إصلاح فتق إربي بالشبكة (Hernia Repair)', 'SRV-SURG-03', 'Surgery', '5000.00', 'إصلاح الفتق وتركيب شبكة جراحية', 'Active');
INSERT INTO `medical_services` (`id`, `name`, `code`, `category`, `standard_price`, `description`, `status`) VALUES ('7', 'رعاية تمريضية وملاحظة علامات حيوية متقدمة', 'SRV-NURS-01', 'Nursing', '80.00', 'متابعة نبض، ضغط، سكر، أكسجين وقياسات دورية', 'Active');
INSERT INTO `medical_services` (`id`, `name`, `code`, `category`, `standard_price`, `description`, `status`) VALUES ('8', 'إقامة يومية سريرية جناح عام', 'SRV-INP-01', 'Inpatient', '350.00', 'إقامة وتنويم ليلة واحدة شاملة التغذية والتمريض', 'Active');
INSERT INTO `medical_services` (`id`, `name`, `code`, `category`, `standard_price`, `description`, `status`) VALUES ('9', 'إقامة يومية وحدة العناية المركزة ICU', 'SRV-INP-02', 'Inpatient', '1800.00', 'إقامة ليلة واحدة سرير مراقبة حيوية فائقة العناية المركزة', 'Active');


-- ------------------------------------------------------------
-- Table structure for `medication_administrations`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `medication_administrations`;
CREATE TABLE `medication_administrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` int(10) unsigned NOT NULL,
  `admission_id` int(10) unsigned DEFAULT NULL,
  `prescription_item_id` int(10) unsigned DEFAULT NULL,
  `medicine_id` int(10) unsigned NOT NULL,
  `dose_given` varchar(100) NOT NULL,
  `route` enum('Oral','IV','IM','SC','Inhalation','Topical','Rectal','Other') NOT NULL DEFAULT 'Oral',
  `scheduled_time` datetime NOT NULL,
  `administered_at` datetime DEFAULT NULL,
  `administered_by` int(10) unsigned DEFAULT NULL,
  `status` enum('Scheduled','Given','Missed','Refused','Withheld') NOT NULL DEFAULT 'Scheduled',
  `reason_if_not_given` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_med_admin_patient` (`patient_id`),
  KEY `idx_med_admin_adm` (`admission_id`),
  KEY `idx_med_admin_med` (`medicine_id`),
  KEY `fk_med_admin_by` (`administered_by`),
  CONSTRAINT `fk_med_admin_adm` FOREIGN KEY (`admission_id`) REFERENCES `admissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_med_admin_by` FOREIGN KEY (`administered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_med_admin_med` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`),
  CONSTRAINT `fk_med_admin_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Table structure for `medicine_batches`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `medicine_batches`;
CREATE TABLE `medicine_batches` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `medicine_id` int(10) unsigned NOT NULL,
  `supplier_id` int(10) unsigned DEFAULT NULL,
  `batch_number` varchar(80) NOT NULL,
  `manufacture_date` date DEFAULT NULL,
  `expiry_date` date NOT NULL,
  `purchase_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `selling_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `quantity_received` int(10) unsigned NOT NULL DEFAULT 0,
  `quantity_remaining` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('Available','Depleted','Expired','Quarantined') NOT NULL DEFAULT 'Available',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_batch_med_num` (`medicine_id`,`batch_number`),
  KEY `idx_batch_expiry` (`expiry_date`),
  KEY `idx_batch_status` (`status`),
  KEY `fk_batch_supplier` (`supplier_id`),
  CONSTRAINT `fk_batch_med` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_batch_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `medicine_batches`
INSERT INTO `medicine_batches` (`id`, `medicine_id`, `supplier_id`, `batch_number`, `manufacture_date`, `expiry_date`, `purchase_price`, `selling_price`, `quantity_received`, `quantity_remaining`, `status`, `created_at`) VALUES ('1', '1', '1', 'BATCH-2026-A1', NULL, '2028-03-21', '5.00', '10.00', '500', '480', 'Available', '2026-09-21 03:47:33');
INSERT INTO `medicine_batches` (`id`, `medicine_id`, `supplier_id`, `batch_number`, `manufacture_date`, `expiry_date`, `purchase_price`, `selling_price`, `quantity_received`, `quantity_remaining`, `status`, `created_at`) VALUES ('2', '2', '2', 'BATCH-2026-B2', NULL, '2027-09-21', '12.00', '25.00', '200', '190', 'Available', '2026-09-21 03:47:33');
INSERT INTO `medicine_batches` (`id`, `medicine_id`, `supplier_id`, `batch_number`, `manufacture_date`, `expiry_date`, `purchase_price`, `selling_price`, `quantity_received`, `quantity_remaining`, `status`, `created_at`) VALUES ('3', '3', '1', 'BATCH-2026-C3', NULL, '2028-09-21', '8.00', '15.00', '300', '300', 'Available', '2026-09-21 03:47:33');


-- ------------------------------------------------------------
-- Table structure for `medicines`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `medicines`;
CREATE TABLE `medicines` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `generic_name` varchar(200) NOT NULL,
  `brand_name` varchar(200) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `dosage_form` enum('Tablet','Capsule','Syrup','Injection','Cream','Drops','Inhaler','Suppository','Patch','Other') NOT NULL DEFAULT 'Tablet',
  `strength` varchar(50) DEFAULT NULL COMMENT 'e.g. 500mg, 10mg/5ml',
  `unit` varchar(30) NOT NULL DEFAULT 'Tablet',
  `unit_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `stock_quantity` int(10) unsigned NOT NULL DEFAULT 0,
  `reorder_level` int(10) unsigned NOT NULL DEFAULT 10,
  `expiry_date` date DEFAULT NULL,
  `manufacturer` varchar(200) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` enum('Available','Out of Stock','Discontinued') NOT NULL DEFAULT 'Available',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_medicines_generic_name` (`generic_name`),
  KEY `idx_medicines_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `medicines`
INSERT INTO `medicines` (`id`, `generic_name`, `brand_name`, `category`, `dosage_form`, `strength`, `unit`, `unit_price`, `stock_quantity`, `reorder_level`, `expiry_date`, `manufacturer`, `description`, `status`, `created_at`, `updated_at`) VALUES ('1', 'Metformin HCl', 'Glucophage', 'Antidiabetic', 'Tablet', '500mg', 'Tablet', '0.50', '500', '50', '2026-12-31', 'Merck', NULL, 'Available', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `medicines` (`id`, `generic_name`, `brand_name`, `category`, `dosage_form`, `strength`, `unit`, `unit_price`, `stock_quantity`, `reorder_level`, `expiry_date`, `manufacturer`, `description`, `status`, `created_at`, `updated_at`) VALUES ('2', 'Amlodipine', 'Norvasc', 'Antihypertensive', 'Tablet', '5mg', 'Tablet', '1.20', '300', '30', '2026-06-30', 'Pfizer', NULL, 'Available', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `medicines` (`id`, `generic_name`, `brand_name`, `category`, `dosage_form`, `strength`, `unit`, `unit_price`, `stock_quantity`, `reorder_level`, `expiry_date`, `manufacturer`, `description`, `status`, `created_at`, `updated_at`) VALUES ('3', 'Atorvastatin', 'Lipitor', 'Statin', 'Tablet', '20mg', 'Tablet', '2.50', '200', '20', '2025-09-30', 'Pfizer', NULL, 'Available', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `medicines` (`id`, `generic_name`, `brand_name`, `category`, `dosage_form`, `strength`, `unit`, `unit_price`, `stock_quantity`, `reorder_level`, `expiry_date`, `manufacturer`, `description`, `status`, `created_at`, `updated_at`) VALUES ('4', 'Amoxicillin', 'Amoxil', 'Antibiotic', 'Capsule', '500mg', 'Capsule', '0.80', '400', '40', '2025-12-31', 'GSK', NULL, 'Available', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `medicines` (`id`, `generic_name`, `brand_name`, `category`, `dosage_form`, `strength`, `unit`, `unit_price`, `stock_quantity`, `reorder_level`, `expiry_date`, `manufacturer`, `description`, `status`, `created_at`, `updated_at`) VALUES ('5', 'Ibuprofen', 'Advil', 'NSAID', 'Tablet', '400mg', 'Tablet', '0.30', '600', '60', '2026-03-31', 'Pfizer', NULL, 'Available', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `medicines` (`id`, `generic_name`, `brand_name`, `category`, `dosage_form`, `strength`, `unit`, `unit_price`, `stock_quantity`, `reorder_level`, `expiry_date`, `manufacturer`, `description`, `status`, `created_at`, `updated_at`) VALUES ('6', 'Paracetamol', 'Panadol', 'Analgesic', 'Tablet', '500mg', 'Tablet', '0.15', '1000', '100', '2027-01-31', 'GSK', NULL, 'Available', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `medicines` (`id`, `generic_name`, `brand_name`, `category`, `dosage_form`, `strength`, `unit`, `unit_price`, `stock_quantity`, `reorder_level`, `expiry_date`, `manufacturer`, `description`, `status`, `created_at`, `updated_at`) VALUES ('7', 'Omeprazole', 'Prilosec', 'PPI', 'Capsule', '20mg', 'Capsule', '1.50', '250', '25', '2026-08-31', 'AstraZeneca', NULL, 'Available', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `medicines` (`id`, `generic_name`, `brand_name`, `category`, `dosage_form`, `strength`, `unit`, `unit_price`, `stock_quantity`, `reorder_level`, `expiry_date`, `manufacturer`, `description`, `status`, `created_at`, `updated_at`) VALUES ('8', 'Salbutamol', 'Ventolin', 'Bronchodilator', 'Inhaler', '100mcg/dose', 'Inhaler', '25.00', '50', '10', '2025-11-30', 'GSK', NULL, 'Available', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `medicines` (`id`, `generic_name`, `brand_name`, `category`, `dosage_form`, `strength`, `unit`, `unit_price`, `stock_quantity`, `reorder_level`, `expiry_date`, `manufacturer`, `description`, `status`, `created_at`, `updated_at`) VALUES ('9', 'Aspirin', 'Aspirin', 'Antiplatelet', 'Tablet', '81mg', 'Tablet', '0.20', '800', '80', '2026-09-30', 'Bayer', NULL, 'Available', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `medicines` (`id`, `generic_name`, `brand_name`, `category`, `dosage_form`, `strength`, `unit`, `unit_price`, `stock_quantity`, `reorder_level`, `expiry_date`, `manufacturer`, `description`, `status`, `created_at`, `updated_at`) VALUES ('10', 'Lisinopril', 'Zestril', 'ACE Inhibitor', 'Tablet', '10mg', 'Tablet', '1.80', '150', '15', '2025-10-31', 'AstraZeneca', NULL, 'Available', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `medicines` (`id`, `generic_name`, `brand_name`, `category`, `dosage_form`, `strength`, `unit`, `unit_price`, `stock_quantity`, `reorder_level`, `expiry_date`, `manufacturer`, `description`, `status`, `created_at`, `updated_at`) VALUES ('11', 'Furosemide', 'Lasix', 'Diuretic', 'Tablet', '40mg', 'Tablet', '0.60', '200', '20', '2026-05-31', 'Sanofi', NULL, 'Available', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `medicines` (`id`, `generic_name`, `brand_name`, `category`, `dosage_form`, `strength`, `unit`, `unit_price`, `stock_quantity`, `reorder_level`, `expiry_date`, `manufacturer`, `description`, `status`, `created_at`, `updated_at`) VALUES ('12', 'Cetirizine', 'Zyrtec', 'Antihistamine', 'Tablet', '10mg', 'Tablet', '0.40', '350', '35', '2026-11-30', 'UCB', NULL, 'Available', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `medicines` (`id`, `generic_name`, `brand_name`, `category`, `dosage_form`, `strength`, `unit`, `unit_price`, `stock_quantity`, `reorder_level`, `expiry_date`, `manufacturer`, `description`, `status`, `created_at`, `updated_at`) VALUES ('13', 'Azithromycin', 'Zithromax', 'Antibiotic', 'Tablet', '500mg', 'Tablet', '3.50', '100', '10', '2025-08-31', 'Pfizer', NULL, 'Available', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `medicines` (`id`, `generic_name`, `brand_name`, `category`, `dosage_form`, `strength`, `unit`, `unit_price`, `stock_quantity`, `reorder_level`, `expiry_date`, `manufacturer`, `description`, `status`, `created_at`, `updated_at`) VALUES ('14', 'Insulin Glargine', 'Lantus', 'Insulin', 'Injection', '100U/ml', 'Vial', '85.00', '30', '5', '2025-07-31', 'Sanofi', NULL, 'Available', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `medicines` (`id`, `generic_name`, `brand_name`, `category`, `dosage_form`, `strength`, `unit`, `unit_price`, `stock_quantity`, `reorder_level`, `expiry_date`, `manufacturer`, `description`, `status`, `created_at`, `updated_at`) VALUES ('15', 'Warfarin', 'Coumadin', 'Anticoagulant', 'Tablet', '5mg', 'Tablet', '1.10', '80', '10', '2026-02-28', 'BMS', NULL, 'Available', '2026-09-20 22:13:51', '2026-09-20 22:13:51');


-- ------------------------------------------------------------
-- Table structure for `notifications`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `type` enum('Info','Warning','Alert','Success') NOT NULL DEFAULT 'Info',
  `link_url` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `read_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_notif_user` (`user_id`,`is_read`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Table structure for `nursing_notes`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `nursing_notes`;
CREATE TABLE `nursing_notes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `admission_id` int(10) unsigned DEFAULT NULL,
  `patient_id` int(10) unsigned NOT NULL,
  `nurse_id` int(10) unsigned NOT NULL,
  `note_type` enum('General','Shift-Handover','Incident','Physician-Call','Progress') NOT NULL DEFAULT 'General',
  `content` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_nursing_adm` (`admission_id`),
  KEY `idx_nursing_patient` (`patient_id`),
  KEY `idx_nursing_nurse` (`nurse_id`),
  CONSTRAINT `fk_nursing_adm` FOREIGN KEY (`admission_id`) REFERENCES `admissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_nursing_nurse` FOREIGN KEY (`nurse_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_nursing_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Table structure for `operating_theatres`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `operating_theatres`;
CREATE TABLE `operating_theatres` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `room_number` varchar(30) NOT NULL,
  `theatre_type` enum('General','Cardiothoracic','Orthopedic','Neurosurgery','Ophthalmic','Minor') NOT NULL DEFAULT 'General',
  `status` enum('Available','Occupied','Cleaning','Maintenance') NOT NULL DEFAULT 'Available',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_theatre_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `operating_theatres`
INSERT INTO `operating_theatres` (`id`, `name`, `room_number`, `theatre_type`, `status`, `created_at`) VALUES ('1', 'ÛÑÝÉ ÇáÚãáíÇÊ ÇáÑÆíÓíÉ 1', 'OR-101', 'General', 'Available', '2026-09-21 03:50:46');
INSERT INTO `operating_theatres` (`id`, `name`, `room_number`, `theatre_type`, `status`, `created_at`) VALUES ('2', 'ÛÑÝÉ ÌÑÇÍÉ Çáíæã ÇáæÇÍÏ', 'OR-102', 'Minor', 'Available', '2026-09-21 03:50:46');
INSERT INTO `operating_theatres` (`id`, `name`, `room_number`, `theatre_type`, `status`, `created_at`) VALUES ('3', 'غرفة العمليات الرئيسية 1 (الجراحة العامة)', 'OT-101', 'General', 'Available', '2026-09-21 04:00:31');
INSERT INTO `operating_theatres` (`id`, `name`, `room_number`, `theatre_type`, `status`, `created_at`) VALUES ('4', 'غرفة العمليات 2 (جراحة العظام)', 'OT-102', 'Orthopedic', 'Available', '2026-09-21 04:00:31');
INSERT INTO `operating_theatres` (`id`, `name`, `room_number`, `theatre_type`, `status`, `created_at`) VALUES ('5', 'غرفة العمليات 3 (جراحة القلب والصدر)', 'OT-103', 'Cardiothoracic', 'Available', '2026-09-21 04:00:31');
INSERT INTO `operating_theatres` (`id`, `name`, `room_number`, `theatre_type`, `status`, `created_at`) VALUES ('6', 'غرفة العمليات الصغرى', 'OT-001', 'Minor', 'Available', '2026-09-21 04:00:31');


-- ------------------------------------------------------------
-- Table structure for `patient_allergies`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `patient_allergies`;
CREATE TABLE `patient_allergies` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` int(10) unsigned NOT NULL,
  `allergen` varchar(150) NOT NULL,
  `allergy_type` enum('Medication','Food','Environmental','Other') NOT NULL DEFAULT 'Medication',
  `severity` enum('Mild','Moderate','Severe','Life-Threatening') NOT NULL DEFAULT 'Moderate',
  `reaction` text DEFAULT NULL,
  `identified_date` date DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_allergies_patient` (`patient_id`),
  KEY `fk_allergies_creator` (`created_by`),
  CONSTRAINT `fk_allergies_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_allergies_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Table structure for `patient_queues`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `patient_queues`;
CREATE TABLE `patient_queues` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `appointment_id` int(10) unsigned DEFAULT NULL,
  `patient_id` int(10) unsigned NOT NULL,
  `doctor_id` int(10) unsigned NOT NULL,
  `queue_date` date NOT NULL,
  `queue_number` smallint(5) unsigned NOT NULL,
  `status` enum('Waiting','Called','In-Consultation','Completed','Skipped','No-Show') NOT NULL DEFAULT 'Waiting',
  `called_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_queue_doc_date_num` (`doctor_id`,`queue_date`,`queue_number`),
  KEY `idx_queue_patient` (`patient_id`),
  KEY `fk_queue_appointment` (`appointment_id`),
  CONSTRAINT `fk_queue_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_queue_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_queue_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Table structure for `patients`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `patients`;
CREATE TABLE `patients` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL COMMENT 'NULL if registered by staff without portal account',
  `patient_number` varchar(20) NOT NULL COMMENT 'Unique hospital patient ID e.g. HMS-000001',
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `date_of_birth` date NOT NULL,
  `gender` enum('Male','Female','Other') NOT NULL,
  `national_id` varchar(50) DEFAULT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `blood_type` enum('A+','A-','B+','B-','AB+','AB-','O+','O-','Unknown') NOT NULL DEFAULT 'Unknown',
  `allergies` text DEFAULT NULL,
  `chronic_conditions` text DEFAULT NULL,
  `emergency_contact_name` varchar(150) DEFAULT NULL,
  `emergency_contact_phone` varchar(20) DEFAULT NULL,
  `insurance_provider` varchar(100) DEFAULT NULL,
  `insurance_number` varchar(80) DEFAULT NULL,
  `status` enum('Active','Inactive','Discharged','Deceased') NOT NULL DEFAULT 'Active',
  `registered_by` int(10) unsigned DEFAULT NULL COMMENT 'FK to users (staff who registered)',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_patients_patient_number` (`patient_number`),
  UNIQUE KEY `uq_patients_national_id` (`national_id`),
  KEY `idx_patients_user_id` (`user_id`),
  KEY `idx_patients_status` (`status`),
  KEY `idx_patients_phone` (`phone`),
  KEY `fk_patients_registered_by` (`registered_by`),
  CONSTRAINT `fk_patients_registered_by` FOREIGN KEY (`registered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_patients_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `patients`
INSERT INTO `patients` (`id`, `user_id`, `patient_number`, `first_name`, `last_name`, `date_of_birth`, `gender`, `national_id`, `phone`, `email`, `address`, `blood_type`, `allergies`, `chronic_conditions`, `emergency_contact_name`, `emergency_contact_phone`, `insurance_provider`, `insurance_number`, `status`, `registered_by`, `created_at`, `updated_at`) VALUES ('1', '5', 'HMS-000001', 'Mohammed', 'Al-Otaibi', '1990-05-20', 'Male', '1234567890', '+966500000010', 'patient1@hms.local', NULL, 'O+', 'Penicillin', 'Hypertension, Type 2 Diabetes', 'Ahmed Al-Otaibi', '+966500000012', NULL, NULL, 'Active', '9', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `patients` (`id`, `user_id`, `patient_number`, `first_name`, `last_name`, `date_of_birth`, `gender`, `national_id`, `phone`, `email`, `address`, `blood_type`, `allergies`, `chronic_conditions`, `emergency_contact_name`, `emergency_contact_phone`, `insurance_provider`, `insurance_number`, `status`, `registered_by`, `created_at`, `updated_at`) VALUES ('2', '6', 'HMS-000002', 'Fatima', 'Al-Zahrani', '1995-09-12', 'Female', '0987654321', '+966500000011', 'patient2@hms.local', NULL, 'A+', 'Sulfa drugs', NULL, 'Khalid Al-Zahrani', '+966500000013', NULL, NULL, 'Active', '9', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `patients` (`id`, `user_id`, `patient_number`, `first_name`, `last_name`, `date_of_birth`, `gender`, `national_id`, `phone`, `email`, `address`, `blood_type`, `allergies`, `chronic_conditions`, `emergency_contact_name`, `emergency_contact_phone`, `insurance_provider`, `insurance_number`, `status`, `registered_by`, `created_at`, `updated_at`) VALUES ('3', NULL, 'HMS-000003', 'Yousef', 'Al-Harbi', '1965-12-01', 'Male', '1122334455', '+966500000014', NULL, NULL, 'B-', 'Aspirin, Ibuprofen', 'Coronary Artery Disease, CKD', 'Maha Al-Harbi', '+966500000015', NULL, NULL, 'Active', '9', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `patients` (`id`, `user_id`, `patient_number`, `first_name`, `last_name`, `date_of_birth`, `gender`, `national_id`, `phone`, `email`, `address`, `blood_type`, `allergies`, `chronic_conditions`, `emergency_contact_name`, `emergency_contact_phone`, `insurance_provider`, `insurance_number`, `status`, `registered_by`, `created_at`, `updated_at`) VALUES ('4', NULL, 'HMS-000004', 'Aisha', 'Al-Mutairi', '2018-03-10', 'Female', '9988776655', '+966500000016', NULL, NULL, 'AB+', NULL, NULL, 'Reem Al-Mutairi', '+966500000017', NULL, NULL, 'Active', '9', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `patients` (`id`, `user_id`, `patient_number`, `first_name`, `last_name`, `date_of_birth`, `gender`, `national_id`, `phone`, `email`, `address`, `blood_type`, `allergies`, `chronic_conditions`, `emergency_contact_name`, `emergency_contact_phone`, `insurance_provider`, `insurance_number`, `status`, `registered_by`, `created_at`, `updated_at`) VALUES ('5', NULL, 'HMS-000005', 'Ibrahim', 'Khalid', '1978-07-25', 'Male', '5544332211', '+966500000018', NULL, NULL, 'O-', 'Codeine', 'Asthma', 'Noura Khalid', '+966500000019', NULL, NULL, 'Active', '9', '2026-09-20 22:13:51', '2026-09-20 22:13:51');


-- ------------------------------------------------------------
-- Table structure for `permissions`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `permissions`;
CREATE TABLE `permissions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `module` varchar(50) NOT NULL,
  `action` varchar(50) NOT NULL,
  `slug` varchar(100) NOT NULL COMMENT 'e.g. patients.create, lab.verify',
  `display_name` varchar(150) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_perm_slug` (`slug`),
  KEY `idx_perm_module` (`module`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Table structure for `prescription_dispensings`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `prescription_dispensings`;
CREATE TABLE `prescription_dispensings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `prescription_id` int(10) unsigned NOT NULL,
  `prescription_item_id` int(10) unsigned NOT NULL,
  `batch_id` int(10) unsigned DEFAULT NULL,
  `quantity_dispensed` smallint(5) unsigned NOT NULL,
  `pharmacist_id` int(10) unsigned NOT NULL,
  `dispensed_at` datetime NOT NULL DEFAULT current_timestamp(),
  `status` enum('Dispensed','Returned') NOT NULL DEFAULT 'Dispensed',
  `notes` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_dispensing_presc` (`prescription_id`),
  KEY `fk_disp_item` (`prescription_item_id`),
  KEY `fk_disp_batch` (`batch_id`),
  KEY `fk_disp_pharmacist` (`pharmacist_id`),
  CONSTRAINT `fk_disp_batch` FOREIGN KEY (`batch_id`) REFERENCES `medicine_batches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_disp_item` FOREIGN KEY (`prescription_item_id`) REFERENCES `prescription_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_disp_pharmacist` FOREIGN KEY (`pharmacist_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_disp_presc` FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Table structure for `prescription_items`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `prescription_items`;
CREATE TABLE `prescription_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `prescription_id` int(10) unsigned NOT NULL,
  `medicine_id` int(10) unsigned NOT NULL,
  `dosage` varchar(100) NOT NULL COMMENT 'e.g. 500mg',
  `frequency` varchar(100) NOT NULL COMMENT 'e.g. Twice daily',
  `duration_days` tinyint(3) unsigned NOT NULL DEFAULT 7,
  `quantity` smallint(5) unsigned NOT NULL DEFAULT 1,
  `instructions` text DEFAULT NULL COMMENT 'e.g. Take after meals',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_prescription_items_presc` (`prescription_id`),
  KEY `idx_prescription_items_med` (`medicine_id`),
  CONSTRAINT `fk_prescription_items_medicine` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`),
  CONSTRAINT `fk_prescription_items_prescription` FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `prescription_items`
INSERT INTO `prescription_items` (`id`, `prescription_id`, `medicine_id`, `dosage`, `frequency`, `duration_days`, `quantity`, `instructions`, `created_at`) VALUES ('1', '1', '2', '5mg', 'Once daily in the morning', '30', '30', 'Take with or without food at the same time daily', '2026-09-20 22:13:51');
INSERT INTO `prescription_items` (`id`, `prescription_id`, `medicine_id`, `dosage`, `frequency`, `duration_days`, `quantity`, `instructions`, `created_at`) VALUES ('2', '1', '3', '20mg', 'Once daily at bedtime', '30', '30', 'Take at night. Avoid grapefruit juice', '2026-09-20 22:13:51');
INSERT INTO `prescription_items` (`id`, `prescription_id`, `medicine_id`, `dosage`, `frequency`, `duration_days`, `quantity`, `instructions`, `created_at`) VALUES ('3', '1', '11', '40mg', 'Twice daily', '14', '28', 'Monitor potassium levels. Take with water', '2026-09-20 22:13:51');
INSERT INTO `prescription_items` (`id`, `prescription_id`, `medicine_id`, `dosage`, `frequency`, `duration_days`, `quantity`, `instructions`, `created_at`) VALUES ('4', '2', '6', '500mg', 'Every 6 hours as needed', '5', '20', 'Do not exceed 4g per day. Take after food', '2026-09-20 22:13:51');
INSERT INTO `prescription_items` (`id`, `prescription_id`, `medicine_id`, `dosage`, `frequency`, `duration_days`, `quantity`, `instructions`, `created_at`) VALUES ('5', '2', '12', '10mg', 'Once daily at bedtime', '7', '7', 'May cause drowsiness. Avoid driving', '2026-09-20 22:13:51');


-- ------------------------------------------------------------
-- Table structure for `prescriptions`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `prescriptions`;
CREATE TABLE `prescriptions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` int(10) unsigned NOT NULL,
  `doctor_id` int(10) unsigned NOT NULL,
  `appointment_id` int(10) unsigned DEFAULT NULL,
  `diagnosis` text NOT NULL,
  `notes` text DEFAULT NULL,
  `issued_date` date NOT NULL,
  `status` enum('Active','Fulfilled','Cancelled') NOT NULL DEFAULT 'Active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_prescriptions_patient` (`patient_id`),
  KEY `idx_prescriptions_doctor` (`doctor_id`),
  KEY `idx_prescriptions_appointment` (`appointment_id`),
  CONSTRAINT `fk_prescriptions_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_prescriptions_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_prescriptions_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `prescriptions`
INSERT INTO `prescriptions` (`id`, `patient_id`, `doctor_id`, `appointment_id`, `diagnosis`, `notes`, `issued_date`, `status`, `created_at`, `updated_at`) VALUES ('1', '3', '1', '3', 'Hypertensive Heart Disease with left ventricular hypertrophy. Chronic Kidney Disease Stage 2.', 'Monitor BP daily. Limit sodium intake. Follow low-potassium diet. Return if dyspnea worsens.', '2026-09-13', 'Active', '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `prescriptions` (`id`, `patient_id`, `doctor_id`, `appointment_id`, `diagnosis`, `notes`, `issued_date`, `status`, `created_at`, `updated_at`) VALUES ('2', '4', '2', '4', 'Upper respiratory tract infection with moderate fever. No bacterial etiology confirmed.', 'Rest and adequate hydration. Avoid cold exposure. Return if fever persists beyond 3 days.', '2026-09-15', 'Active', '2026-09-20 22:13:51', '2026-09-20 22:13:51');


-- ------------------------------------------------------------
-- Table structure for `radiology_reports`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `radiology_reports`;
CREATE TABLE `radiology_reports` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `request_id` int(10) unsigned NOT NULL,
  `findings` text NOT NULL,
  `impression` text NOT NULL,
  `recommendations` text DEFAULT NULL,
  `image_file_path` varchar(255) DEFAULT NULL,
  `reported_by` int(10) unsigned NOT NULL,
  `verified_by` int(10) unsigned DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `reported_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rad_report_req` (`request_id`),
  KEY `fk_rad_report_reporter` (`reported_by`),
  KEY `fk_rad_report_verifier` (`verified_by`),
  CONSTRAINT `fk_rad_report_reporter` FOREIGN KEY (`reported_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_rad_report_request` FOREIGN KEY (`request_id`) REFERENCES `radiology_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rad_report_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Table structure for `radiology_requests`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `radiology_requests`;
CREATE TABLE `radiology_requests` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` int(10) unsigned NOT NULL,
  `doctor_id` int(10) unsigned NOT NULL,
  `test_id` int(10) unsigned NOT NULL,
  `appointment_id` int(10) unsigned DEFAULT NULL,
  `encounter_id` int(10) unsigned DEFAULT NULL,
  `priority` enum('Routine','Urgent','Stat') NOT NULL DEFAULT 'Routine',
  `clinical_indication` text DEFAULT NULL,
  `requested_date` date NOT NULL,
  `status` enum('Ordered','Scheduled','Performed','Reported','Verified','Cancelled') NOT NULL DEFAULT 'Ordered',
  `radiologist_id` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rad_req_patient` (`patient_id`),
  KEY `idx_rad_req_doctor` (`doctor_id`),
  KEY `idx_rad_req_test` (`test_id`),
  KEY `idx_rad_req_status` (`status`),
  KEY `fk_rad_req_radiologist` (`radiologist_id`),
  CONSTRAINT `fk_rad_req_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rad_req_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rad_req_radiologist` FOREIGN KEY (`radiologist_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_rad_req_test` FOREIGN KEY (`test_id`) REFERENCES `radiology_tests` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Table structure for `radiology_tests`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `radiology_tests`;
CREATE TABLE `radiology_tests` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(200) NOT NULL,
  `modality` enum('X-Ray','CT-Scan','MRI','Ultrasound','Fluoroscopy','Mammography','DEXA') NOT NULL DEFAULT 'X-Ray',
  `body_part` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rad_test_name` (`name`),
  KEY `idx_rad_modality` (`modality`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `radiology_tests`
INSERT INTO `radiology_tests` (`id`, `name`, `modality`, `body_part`, `description`, `price`, `status`, `created_at`) VALUES ('1', 'Chest X-Ray PA View', 'X-Ray', 'Chest', 'Standard posterior-anterior chest radiograph', '120.00', 'Active', '2026-09-21 03:28:29');
INSERT INTO `radiology_tests` (`id`, `name`, `modality`, `body_part`, `description`, `price`, `status`, `created_at`) VALUES ('2', 'Brain MRI with Contrast', 'MRI', 'Brain', 'High resolution magnetic resonance imaging of brain', '850.00', 'Active', '2026-09-21 03:28:29');
INSERT INTO `radiology_tests` (`id`, `name`, `modality`, `body_part`, `description`, `price`, `status`, `created_at`) VALUES ('3', 'Abdominal & Pelvic CT Scan', 'CT-Scan', 'Abdomen', 'Contrast-enhanced computed tomography', '650.00', 'Active', '2026-09-21 03:28:29');
INSERT INTO `radiology_tests` (`id`, `name`, `modality`, `body_part`, `description`, `price`, `status`, `created_at`) VALUES ('4', 'Abdominal Ultrasound', 'Ultrasound', 'Abdomen', 'Comprehensive abdominal organ sonography', '200.00', 'Active', '2026-09-21 03:28:29');


-- ------------------------------------------------------------
-- Table structure for `role_permissions`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `role_permissions`;
CREATE TABLE `role_permissions` (
  `role_id` tinyint(3) unsigned NOT NULL,
  `permission_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`),
  KEY `fk_role_perm_permission` (`permission_id`),
  CONSTRAINT `fk_role_perm_permission` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_role_perm_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Table structure for `roles`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
  `id` tinyint(3) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `display_name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `roles`
INSERT INTO `roles` (`id`, `name`, `display_name`, `description`, `created_at`) VALUES ('1', 'admin', 'System Administrator', 'Full system access and configuration', '2026-09-20 22:13:51');
INSERT INTO `roles` (`id`, `name`, `display_name`, `description`, `created_at`) VALUES ('2', 'doctor', 'Doctor', 'Clinical staff with prescription and lab ordering privileges', '2026-09-20 22:13:51');
INSERT INTO `roles` (`id`, `name`, `display_name`, `description`, `created_at`) VALUES ('3', 'patient', 'Patient', 'Patient with access to own health records', '2026-09-20 22:13:51');
INSERT INTO `roles` (`id`, `name`, `display_name`, `description`, `created_at`) VALUES ('4', 'lab_staff', 'Laboratory Staff', 'Lab technicians who process test orders and enter results', '2026-09-20 22:13:51');
INSERT INTO `roles` (`id`, `name`, `display_name`, `description`, `created_at`) VALUES ('5', 'pharmacist', 'Pharmacist', 'Manages medicines, stock and fulfills prescriptions', '2026-09-20 22:13:51');
INSERT INTO `roles` (`id`, `name`, `display_name`, `description`, `created_at`) VALUES ('6', 'receptionist', 'Receptionist', 'Front-desk staff managing appointments and patient registration', '2026-09-20 22:13:51');
INSERT INTO `roles` (`id`, `name`, `display_name`, `description`, `created_at`) VALUES ('7', 'super_admin', 'Ù…Ø¯ÙŠØ± Ø§Ù„Ù†Ø¸Ø§Ù… Ø§Ù„Ø£Ø¹Ù„Ù‰', 'Full system control and governance', '2026-09-21 01:58:50');
INSERT INTO `roles` (`id`, `name`, `display_name`, `description`, `created_at`) VALUES ('8', 'nurse', 'ØªÙ…Ø±ÙŠØ¶', 'Nursing care, triage, vitals, medication administration', '2026-09-21 01:58:50');
INSERT INTO `roles` (`id`, `name`, `display_name`, `description`, `created_at`) VALUES ('9', 'radiologist', 'Ø£Ø®ØµØ§Ø¦ÙŠ Ø£Ø´Ø¹Ø©', 'Radiology imaging and diagnostic report signing', '2026-09-21 01:58:50');
INSERT INTO `roles` (`id`, `name`, `display_name`, `description`, `created_at`) VALUES ('10', 'accountant', 'Ù…Ø­Ø§Ø³Ø¨ Ù…Ø§Ù„ÙŠ', 'Billing, invoices, payments, insurance claims', '2026-09-21 01:58:50');
INSERT INTO `roles` (`id`, `name`, `display_name`, `description`, `created_at`) VALUES ('11', 'storekeeper', 'Ø£Ù…ÙŠÙ† Ù…Ø³ØªÙˆØ¯Ø¹', 'Pharmacy and hospital warehouse inventory control', '2026-09-21 01:58:50');


-- ------------------------------------------------------------
-- Table structure for `rooms`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `rooms`;
CREATE TABLE `rooms` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ward_id` int(10) unsigned NOT NULL,
  `room_number` varchar(30) NOT NULL,
  `room_type` enum('General','Semi-Private','Private','ICU','Isolation') NOT NULL DEFAULT 'General',
  `daily_rate` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('Available','Occupied','Cleaning','Maintenance') NOT NULL DEFAULT 'Available',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_room_ward_num` (`ward_id`,`room_number`),
  CONSTRAINT `fk_rooms_ward` FOREIGN KEY (`ward_id`) REFERENCES `wards` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `rooms`
INSERT INTO `rooms` (`id`, `ward_id`, `room_number`, `room_type`, `daily_rate`, `status`, `created_at`) VALUES ('1', '1', '201', 'General', '250.00', 'Available', '2026-09-21 03:47:49');
INSERT INTO `rooms` (`id`, `ward_id`, `room_number`, `room_type`, `daily_rate`, `status`, `created_at`) VALUES ('2', '1', '202', 'Private', '600.00', 'Available', '2026-09-21 03:47:49');
INSERT INTO `rooms` (`id`, `ward_id`, `room_number`, `room_type`, `daily_rate`, `status`, `created_at`) VALUES ('3', '2', '301', 'General', '250.00', 'Available', '2026-09-21 03:47:49');
INSERT INTO `rooms` (`id`, `ward_id`, `room_number`, `room_type`, `daily_rate`, `status`, `created_at`) VALUES ('4', '3', 'ICU-1', 'ICU', '1500.00', 'Available', '2026-09-21 03:47:49');


-- ------------------------------------------------------------
-- Table structure for `suppliers`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `suppliers`;
CREATE TABLE `suppliers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `phone` varchar(30) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `tax_number` varchar(50) DEFAULT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_supplier_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `suppliers`
INSERT INTO `suppliers` (`id`, `name`, `contact_person`, `phone`, `email`, `address`, `tax_number`, `status`, `created_at`) VALUES ('1', 'ÔÑßÉ ÇáÍíÇÉ ááÊæÑíÏÇÊ ÇáØÈíÉ', 'ã. ÃÍãÏ ÇáäÇÕÑ', '0501122334', 'sales@alhayat-med.com', NULL, NULL, 'Active', '2026-09-21 03:47:33');
INSERT INTO `suppliers` (`id`, `name`, `contact_person`, `phone`, `email`, `address`, `tax_number`, `status`, `created_at`) VALUES ('2', 'ÇáãÓÊæÏÚ ÇáÏæÇÆí ÇáãÑßÒí', 'Ï. ÓÇãí ÝåÏ', '0559988776', 'pharma@central-depot.com', NULL, NULL, 'Active', '2026-09-21 03:47:33');


-- ------------------------------------------------------------
-- Table structure for `surgeries`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `surgeries`;
CREATE TABLE `surgeries` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `surgery_number` varchar(30) NOT NULL,
  `patient_id` int(10) unsigned NOT NULL,
  `lead_surgeon_id` int(10) unsigned NOT NULL,
  `anesthesiologist_id` int(10) unsigned DEFAULT NULL,
  `theatre_id` int(10) unsigned NOT NULL,
  `procedure_name` varchar(255) NOT NULL,
  `scheduled_date` date NOT NULL,
  `scheduled_start_time` time NOT NULL,
  `scheduled_end_time` time NOT NULL,
  `actual_start_time` datetime DEFAULT NULL,
  `actual_end_time` datetime DEFAULT NULL,
  `pre_op_diagnosis` text DEFAULT NULL,
  `post_op_diagnosis` text DEFAULT NULL,
  `operation_notes` text DEFAULT NULL,
  `complications` text DEFAULT NULL,
  `status` enum('Scheduled','In-Progress','Completed','Cancelled','Postponed') NOT NULL DEFAULT 'Scheduled',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_surgery_number` (`surgery_number`),
  KEY `idx_surg_patient` (`patient_id`),
  KEY `idx_surg_surgeon` (`lead_surgeon_id`),
  KEY `idx_surg_theatre` (`theatre_id`),
  KEY `fk_surg_anesth` (`anesthesiologist_id`),
  CONSTRAINT `fk_surg_anesth` FOREIGN KEY (`anesthesiologist_id`) REFERENCES `doctors` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_surg_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_surg_surgeon` FOREIGN KEY (`lead_surgeon_id`) REFERENCES `doctors` (`id`),
  CONSTRAINT `fk_surg_theatre` FOREIGN KEY (`theatre_id`) REFERENCES `operating_theatres` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `surgeries`
INSERT INTO `surgeries` (`id`, `surgery_number`, `patient_id`, `lead_surgeon_id`, `anesthesiologist_id`, `theatre_id`, `procedure_name`, `scheduled_date`, `scheduled_start_time`, `scheduled_end_time`, `actual_start_time`, `actual_end_time`, `pre_op_diagnosis`, `post_op_diagnosis`, `operation_notes`, `complications`, `status`, `created_at`, `updated_at`) VALUES ('1', 'SURG-2026-001', '2', '1', NULL, '1', 'استئصال الزائدة الدودية بالمنظار (Laparoscopic Appendectomy)', '2026-09-22', '09:00:00', '11:00:00', NULL, NULL, 'التهاب حاد في الزائدة الدودية مع ألم في الربع السفلي الأيمن', NULL, NULL, NULL, 'Scheduled', '2026-09-21 04:00:31', '2026-09-21 04:00:31');


-- ------------------------------------------------------------
-- Table structure for `users`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `role_id` tinyint(3) unsigned NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `gender` enum('Male','Female','Other') DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `address` text DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `status` enum('Active','Inactive','Suspended') NOT NULL DEFAULT 'Active',
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role_id` (`role_id`),
  KEY `idx_users_status` (`status`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `users`
INSERT INTO `users` (`id`, `role_id`, `first_name`, `last_name`, `email`, `password_hash`, `phone`, `gender`, `date_of_birth`, `address`, `avatar`, `status`, `last_login`, `created_at`, `updated_at`) VALUES ('1', '1', 'System', 'Admin', 'admin@hms.local', '$2y$12$ZZ3XCj7Vhr.RvCLn1YJMy.ZFsoAfqYYkXeaEP9fo5tK8HNFhEolvy', '+966500000001', 'Male', '1985-01-01', NULL, NULL, 'Active', '2026-09-21 03:55:00', '2026-09-20 22:13:51', '2026-09-21 03:55:00');
INSERT INTO `users` (`id`, `role_id`, `first_name`, `last_name`, `email`, `password_hash`, `phone`, `gender`, `date_of_birth`, `address`, `avatar`, `status`, `last_login`, `created_at`, `updated_at`) VALUES ('2', '2', 'Ahmad', 'Al-Rashid', 'doctor1@hms.local', '$2y$12$rjz5fT8j5qg1758NxlnrZukfOISW2tZmQh0O1fNbwpvn.AdlEBA4.', '+966500000002', 'Male', '1978-03-15', NULL, NULL, 'Active', '2026-09-20 22:17:05', '2026-09-20 22:13:51', '2026-09-20 22:17:05');
INSERT INTO `users` (`id`, `role_id`, `first_name`, `last_name`, `email`, `password_hash`, `phone`, `gender`, `date_of_birth`, `address`, `avatar`, `status`, `last_login`, `created_at`, `updated_at`) VALUES ('3', '2', 'Sara', 'Hassan', 'doctor2@hms.local', '$2y$12$rjz5fT8j5qg1758NxlnrZukfOISW2tZmQh0O1fNbwpvn.AdlEBA4.', '+966500000003', 'Female', '1982-07-22', NULL, NULL, 'Active', NULL, '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `users` (`id`, `role_id`, `first_name`, `last_name`, `email`, `password_hash`, `phone`, `gender`, `date_of_birth`, `address`, `avatar`, `status`, `last_login`, `created_at`, `updated_at`) VALUES ('4', '2', 'Khalid', 'Mansour', 'doctor3@hms.local', '$2y$12$rjz5fT8j5qg1758NxlnrZukfOISW2tZmQh0O1fNbwpvn.AdlEBA4.', '+966500000004', 'Male', '1975-11-08', NULL, NULL, 'Active', NULL, '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `users` (`id`, `role_id`, `first_name`, `last_name`, `email`, `password_hash`, `phone`, `gender`, `date_of_birth`, `address`, `avatar`, `status`, `last_login`, `created_at`, `updated_at`) VALUES ('5', '3', 'Mohammed', 'Al-Otaibi', 'patient1@hms.local', '$2y$12$7mHOn3yNiufRMSWitpfL8u.KDlmaU2mxNFgIpoS5j2a/ZPszsEElq', '+966500000010', 'Male', '1990-05-20', NULL, NULL, 'Active', NULL, '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `users` (`id`, `role_id`, `first_name`, `last_name`, `email`, `password_hash`, `phone`, `gender`, `date_of_birth`, `address`, `avatar`, `status`, `last_login`, `created_at`, `updated_at`) VALUES ('6', '3', 'Fatima', 'Al-Zahrani', 'patient2@hms.local', '$2y$12$7mHOn3yNiufRMSWitpfL8u.KDlmaU2mxNFgIpoS5j2a/ZPszsEElq', '+966500000011', 'Female', '1995-09-12', NULL, NULL, 'Active', NULL, '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `users` (`id`, `role_id`, `first_name`, `last_name`, `email`, `password_hash`, `phone`, `gender`, `date_of_birth`, `address`, `avatar`, `status`, `last_login`, `created_at`, `updated_at`) VALUES ('7', '4', 'Layla', 'Ibrahim', 'lab@hms.local', '$2y$12$gjo1LtKMtVOlbtXDah.ig.FXXfq4K.d2bZMyceU6tHcgx6/hPjP8q', '+966500000020', 'Female', '1992-02-28', NULL, NULL, 'Active', NULL, '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `users` (`id`, `role_id`, `first_name`, `last_name`, `email`, `password_hash`, `phone`, `gender`, `date_of_birth`, `address`, `avatar`, `status`, `last_login`, `created_at`, `updated_at`) VALUES ('8', '5', 'Omar', 'Al-Ghamdi', 'pharma@hms.local', '$2y$12$EiJga67iLlIeVkzTeqA7zua7gH5BY.wAfC6HgexkHJ4K3XwSl0FLK', '+966500000030', 'Male', '1988-06-14', NULL, NULL, 'Active', NULL, '2026-09-20 22:13:51', '2026-09-20 22:13:51');
INSERT INTO `users` (`id`, `role_id`, `first_name`, `last_name`, `email`, `password_hash`, `phone`, `gender`, `date_of_birth`, `address`, `avatar`, `status`, `last_login`, `created_at`, `updated_at`) VALUES ('9', '6', 'Nour', 'Al-Shehri', 'recept@hms.local', '$2y$12$G70hUPFf69Mscy3tvDTag.trK5pLxnP3TjxIYRn0dQDZJpo4UmJ7a', '+966500000040', 'Female', '1993-11-03', NULL, NULL, 'Active', NULL, '2026-09-20 22:13:51', '2026-09-20 22:13:51');


-- ------------------------------------------------------------
-- Table structure for `vital_signs`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `vital_signs`;
CREATE TABLE `vital_signs` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` int(10) unsigned NOT NULL,
  `encounter_id` int(10) unsigned DEFAULT NULL,
  `temperature_c` decimal(4,1) DEFAULT NULL COMMENT 'Celsius',
  `systolic_bp` smallint(5) unsigned DEFAULT NULL COMMENT 'mmHg',
  `diastolic_bp` smallint(5) unsigned DEFAULT NULL COMMENT 'mmHg',
  `pulse_rate` smallint(5) unsigned DEFAULT NULL COMMENT 'bpm',
  `respiratory_rate` smallint(5) unsigned DEFAULT NULL COMMENT 'breaths/min',
  `oxygen_saturation` decimal(4,1) DEFAULT NULL COMMENT 'SpO2 %',
  `weight_kg` decimal(5,2) DEFAULT NULL,
  `height_cm` decimal(5,2) DEFAULT NULL,
  `bmi` decimal(4,1) DEFAULT NULL,
  `blood_glucose_mg` decimal(5,1) DEFAULT NULL,
  `recorded_by` int(10) unsigned DEFAULT NULL,
  `recorded_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_vitals_patient` (`patient_id`),
  KEY `idx_vitals_encounter` (`encounter_id`),
  KEY `fk_vitals_recorded_by` (`recorded_by`),
  CONSTRAINT `fk_vitals_encounter` FOREIGN KEY (`encounter_id`) REFERENCES `clinical_encounters` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_vitals_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_vitals_recorded_by` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `vital_signs`
INSERT INTO `vital_signs` (`id`, `patient_id`, `encounter_id`, `temperature_c`, `systolic_bp`, `diastolic_bp`, `pulse_rate`, `respiratory_rate`, `oxygen_saturation`, `weight_kg`, `height_cm`, `bmi`, `blood_glucose_mg`, `recorded_by`, `recorded_at`) VALUES ('1', '1', NULL, '37.4', '155', '95', '110', '24', '93.5', '78.00', NULL, NULL, '145.0', NULL, '2026-09-21 04:00:31');


-- ------------------------------------------------------------
-- Table structure for `wards`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `wards`;
CREATE TABLE `wards` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `department_id` smallint(5) unsigned DEFAULT NULL,
  `gender` enum('Male','Female','Mixed','Pediatric') NOT NULL DEFAULT 'Mixed',
  `floor_number` varchar(20) DEFAULT NULL,
  `total_capacity` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('Active','Maintenance','Closed') NOT NULL DEFAULT 'Active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ward_dept` (`department_id`),
  CONSTRAINT `fk_wards_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `wards`
INSERT INTO `wards` (`id`, `name`, `department_id`, `gender`, `floor_number`, `total_capacity`, `status`, `created_at`) VALUES ('1', 'ÌäÇÍ ÇáÌÑÇÍÉ ÇáÚÇãÉ - ÑÌÇá', '1', 'Male', 'ÇáØÇÈÞ ÇáËÇäí', '20', 'Active', '2026-09-21 03:47:49');
INSERT INTO `wards` (`id`, `name`, `department_id`, `gender`, `floor_number`, `total_capacity`, `status`, `created_at`) VALUES ('2', 'ÌäÇÍ ÇáÈÇØäíÉ - ÓíÏÇÊ', '1', 'Female', 'ÇáØÇÈÞ ÇáËÇáË', '15', 'Active', '2026-09-21 03:47:49');
INSERT INTO `wards` (`id`, `name`, `department_id`, `gender`, `floor_number`, `total_capacity`, `status`, `created_at`) VALUES ('3', 'æÍÏÉ ÇáÚäÇíÉ ÇáãÑßÒÉ (ICU)', '1', 'Mixed', 'ÇáØÇÈÞ ÇáÃæá', '10', 'Active', '2026-09-21 03:47:49');

SET FOREIGN_KEY_CHECKS=1;
