-- ============================================================
-- Hospital Management System - Seed Data (Demo / Test Data)
-- NOTE: This file contains DEMO DATA for testing and demonstration.
-- All names, IDs, and medical data are fictional.
-- Database: hms_db
-- ============================================================

USE `hms_db`;

-- ============================================================
-- Roles
-- ============================================================
INSERT INTO `roles` (`id`, `name`, `display_name`, `description`) VALUES
(1, 'admin',       'System Administrator', 'Full system access and configuration'),
(2, 'doctor',      'Doctor',               'Clinical staff with prescription and lab ordering privileges'),
(3, 'patient',     'Patient',              'Patient with access to own health records'),
(4, 'lab_staff',   'Laboratory Staff',     'Lab technicians who process test orders and enter results'),
(5, 'pharmacist',  'Pharmacist',           'Manages medicines, stock and fulfills prescriptions'),
(6, 'receptionist','Receptionist',         'Front-desk staff managing appointments and patient registration');

-- ============================================================
-- Users (passwords are bcrypt of: Admin@123, Doctor@123, Patient@123, Lab@123, Pharma@123, Recept@123)
-- ============================================================
INSERT INTO `users` (`id`,`role_id`,`first_name`,`last_name`,`email`,`password_hash`,`phone`,`gender`,`date_of_birth`,`status`) VALUES
(1, 1, 'System',   'Admin',    'admin@hms.local',     '$2y$12$ZZ3XCj7Vhr.RvCLn1YJMy.ZFsoAfqYYkXeaEP9fo5tK8HNFhEolvy', '+966500000001', 'Male',   '1985-01-01', 'Active'),
(2, 2, 'Ahmad',    'Al-Rashid','doctor1@hms.local',   '$2y$12$rjz5fT8j5qg1758NxlnrZukfOISW2tZmQh0O1fNbwpvn.AdlEBA4.', '+966500000002', 'Male',   '1978-03-15', 'Active'),
(3, 2, 'Sara',     'Hassan',   'doctor2@hms.local',   '$2y$12$rjz5fT8j5qg1758NxlnrZukfOISW2tZmQh0O1fNbwpvn.AdlEBA4.', '+966500000003', 'Female', '1982-07-22', 'Active'),
(4, 2, 'Khalid',   'Mansour',  'doctor3@hms.local',   '$2y$12$rjz5fT8j5qg1758NxlnrZukfOISW2tZmQh0O1fNbwpvn.AdlEBA4.', '+966500000004', 'Male',   '1975-11-08', 'Active'),
(5, 3, 'Mohammed', 'Al-Otaibi','patient1@hms.local',  '$2y$12$7mHOn3yNiufRMSWitpfL8u.KDlmaU2mxNFgIpoS5j2a/ZPszsEElq', '+966500000010', 'Male',   '1990-05-20', 'Active'),
(6, 3, 'Fatima',   'Al-Zahrani','patient2@hms.local', '$2y$12$7mHOn3yNiufRMSWitpfL8u.KDlmaU2mxNFgIpoS5j2a/ZPszsEElq', '+966500000011', 'Female', '1995-09-12', 'Active'),
(7, 4, 'Layla',    'Ibrahim',  'lab@hms.local',       '$2y$12$gjo1LtKMtVOlbtXDah.ig.FXXfq4K.d2bZMyceU6tHcgx6/hPjP8q', '+966500000020', 'Female', '1992-02-28', 'Active'),
(8, 5, 'Omar',     'Al-Ghamdi','pharma@hms.local',    '$2y$12$EiJga67iLlIeVkzTeqA7zua7gH5BY.wAfC6HgexkHJ4K3XwSl0FLK', '+966500000030', 'Male',   '1988-06-14', 'Active'),
(9, 6, 'Nour',     'Al-Shehri','recept@hms.local',    '$2y$12$G70hUPFf69Mscy3tvDTag.trK5pLxnP3TjxIYRn0dQDZJpo4UmJ7a', '+966500000040', 'Female', '1993-11-03', 'Active');

-- ============================================================
-- Departments
-- ============================================================
INSERT INTO `departments` (`id`,`name`,`description`,`phone`,`location`) VALUES
(1, 'Cardiology',         'Heart and cardiovascular diseases',           '+966112220001', 'Building A, Floor 2'),
(2, 'Pediatrics',         'Medical care for infants, children and teens','+966112220002', 'Building B, Floor 1'),
(3, 'Orthopedics',        'Bone, joint and musculoskeletal conditions',  '+966112220003', 'Building A, Floor 3'),
(4, 'Neurology',          'Brain, spinal cord and nervous system',       '+966112220004', 'Building C, Floor 2'),
(5, 'General Medicine',   'Primary care and general internal medicine',  '+966112220005', 'Building A, Floor 1'),
(6, 'Laboratory',         'Diagnostic laboratory services',              '+966112220006', 'Building D, Floor 1'),
(7, 'Pharmacy',           'Hospital pharmacy and drug dispensing',       '+966112220007', 'Building A, Ground Floor');

-- ============================================================
-- Doctors
-- ============================================================
INSERT INTO `doctors` (`id`,`user_id`,`department_id`,`specialization`,`license_number`,`qualification`,`years_experience`,`consultation_fee`,`room_number`,`available_days`,`available_from`,`available_to`) VALUES
(1, 2, 1, 'Cardiologist',         'SA-CARD-2005-001', 'MD, FACC, Saudi Board Cardiology',        18, 300.00, 'A-201', 'Mon,Tue,Wed,Thu', '08:00:00', '16:00:00'),
(2, 3, 2, 'Pediatrician',         'SA-PEDI-2010-002', 'MD, DCH, Arab Board Pediatrics',          14, 200.00, 'B-101', 'Mon,Tue,Thu,Sun',  '09:00:00', '17:00:00'),
(3, 4, 3, 'Orthopedic Surgeon',   'SA-ORTH-2002-003', 'MD, FRCS, Arab Board Orthopedics',        22, 350.00, 'A-301', 'Sun,Mon,Wed,Thu', '07:30:00', '15:30:00');

-- ============================================================
-- Patients (Demo - fictional identities)
-- ============================================================
INSERT INTO `patients` (`id`,`user_id`,`patient_number`,`first_name`,`last_name`,`date_of_birth`,`gender`,`national_id`,`phone`,`email`,`blood_type`,`allergies`,`chronic_conditions`,`emergency_contact_name`,`emergency_contact_phone`,`status`,`registered_by`) VALUES
(1, 5, 'HMS-000001','Mohammed','Al-Otaibi',  '1990-05-20','Male',  '1234567890','+966500000010','patient1@hms.local','O+', 'Penicillin',       'Hypertension, Type 2 Diabetes', 'Ahmed Al-Otaibi',   '+966500000012', 'Active', 9),
(2, 6, 'HMS-000002','Fatima',  'Al-Zahrani', '1995-09-12','Female','0987654321','+966500000011','patient2@hms.local','A+', 'Sulfa drugs',       NULL,                            'Khalid Al-Zahrani', '+966500000013', 'Active', 9),
(3, NULL,'HMS-000003','Yousef', 'Al-Harbi',  '1965-12-01','Male',  '1122334455','+966500000014',NULL,               'B-', 'Aspirin, Ibuprofen','Coronary Artery Disease, CKD',  'Maha Al-Harbi',     '+966500000015', 'Active', 9),
(4, NULL,'HMS-000004','Aisha',  'Al-Mutairi','2018-03-10','Female','9988776655','+966500000016',NULL,               'AB+',NULL,               NULL,                            'Reem Al-Mutairi',   '+966500000017', 'Active', 9),
(5, NULL,'HMS-000005','Ibrahim','Khalid',    '1978-07-25','Male',  '5544332211','+966500000018',NULL,               'O-', 'Codeine',           'Asthma',                        'Noura Khalid',      '+966500000019', 'Active', 9);

-- ============================================================
-- Appointments (Demo)
-- ============================================================
INSERT INTO `appointments` (`id`,`patient_id`,`doctor_id`,`appointment_date`,`appointment_time`,`duration_minutes`,`reason`,`status`,`created_by`) VALUES
(1,  1, 1, CURDATE(),                    '09:00:00', 30, 'Routine cardiac checkup and medication review',   'Scheduled', 9),
(2,  2, 2, CURDATE(),                    '10:00:00', 30, 'Child fever and respiratory symptoms',             'Scheduled', 9),
(3,  3, 1, DATE_SUB(CURDATE(), INTERVAL 7 DAY), '11:00:00', 30, 'Chest pain evaluation and ECG',            'Completed', 9),
(4,  4, 2, DATE_SUB(CURDATE(), INTERVAL 5 DAY), '09:30:00', 30, 'Vaccination and growth checkup',           'Completed', 9),
(5,  5, 3, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '08:00:00', 45, 'Knee pain post-trauma evaluation',         'Scheduled', 9),
(6,  1, 1, DATE_ADD(CURDATE(), INTERVAL 7 DAY), '14:00:00', 30, 'Follow-up blood pressure monitoring',     'Scheduled', 9),
(7,  3, 1, DATE_SUB(CURDATE(), INTERVAL 14 DAY),'09:00:00', 30, 'Initial consultation - chest pain',        'Completed', 9);

-- ============================================================
-- Medicines (Demo catalog)
-- ============================================================
INSERT INTO `medicines` (`id`,`generic_name`,`brand_name`,`category`,`dosage_form`,`strength`,`unit`,`unit_price`,`stock_quantity`,`reorder_level`,`expiry_date`,`manufacturer`,`status`) VALUES
(1,  'Metformin HCl',     'Glucophage',   'Antidiabetic',     'Tablet',    '500mg',     'Tablet',  0.50,  500, 50, '2026-12-31', 'Merck',        'Available'),
(2,  'Amlodipine',        'Norvasc',      'Antihypertensive', 'Tablet',    '5mg',       'Tablet',  1.20,  300, 30, '2026-06-30', 'Pfizer',       'Available'),
(3,  'Atorvastatin',      'Lipitor',      'Statin',           'Tablet',    '20mg',      'Tablet',  2.50,  200, 20, '2025-09-30', 'Pfizer',       'Available'),
(4,  'Amoxicillin',       'Amoxil',       'Antibiotic',       'Capsule',   '500mg',     'Capsule', 0.80,  400, 40, '2025-12-31', 'GSK',          'Available'),
(5,  'Ibuprofen',         'Advil',        'NSAID',            'Tablet',    '400mg',     'Tablet',  0.30,  600, 60, '2026-03-31', 'Pfizer',       'Available'),
(6,  'Paracetamol',       'Panadol',      'Analgesic',        'Tablet',    '500mg',     'Tablet',  0.15,  1000,100,'2027-01-31', 'GSK',          'Available'),
(7,  'Omeprazole',        'Prilosec',     'PPI',              'Capsule',   '20mg',      'Capsule', 1.50,  250, 25, '2026-08-31', 'AstraZeneca',  'Available'),
(8,  'Salbutamol',        'Ventolin',     'Bronchodilator',   'Inhaler',   '100mcg/dose','Inhaler',25.00, 50,  10, '2025-11-30', 'GSK',          'Available'),
(9,  'Aspirin',           'Aspirin',      'Antiplatelet',     'Tablet',    '81mg',      'Tablet',  0.20,  800, 80, '2026-09-30', 'Bayer',        'Available'),
(10, 'Lisinopril',        'Zestril',      'ACE Inhibitor',    'Tablet',    '10mg',      'Tablet',  1.80,  150, 15, '2025-10-31', 'AstraZeneca',  'Available'),
(11, 'Furosemide',        'Lasix',        'Diuretic',         'Tablet',    '40mg',      'Tablet',  0.60,  200, 20, '2026-05-31', 'Sanofi',       'Available'),
(12, 'Cetirizine',        'Zyrtec',       'Antihistamine',    'Tablet',    '10mg',      'Tablet',  0.40,  350, 35, '2026-11-30', 'UCB',          'Available'),
(13, 'Azithromycin',      'Zithromax',    'Antibiotic',       'Tablet',    '500mg',     'Tablet',  3.50,  100, 10, '2025-08-31', 'Pfizer',       'Available'),
(14, 'Insulin Glargine',  'Lantus',       'Insulin',          'Injection', '100U/ml',   'Vial',    85.00, 30,  5,  '2025-07-31', 'Sanofi',       'Available'),
(15, 'Warfarin',          'Coumadin',     'Anticoagulant',    'Tablet',    '5mg',       'Tablet',  1.10,  80,  10, '2026-02-28', 'BMS',          'Available');

-- ============================================================
-- Laboratory Tests Catalog
-- ============================================================
INSERT INTO `laboratory_tests` (`id`,`name`,`category`,`description`,`normal_range`,`unit`,`price`,`turnaround_hours`) VALUES
(1,  'Complete Blood Count (CBC)',         'Hematology',   'Full blood cell analysis',                        'WBC: 4.5-11 x10^9/L',  'x10^9/L', 80.00,  4),
(2,  'Blood Glucose (Fasting)',            'Biochemistry', 'Fasting blood sugar level',                       '70-100',                'mg/dL',   40.00,  2),
(3,  'HbA1c (Glycated Hemoglobin)',        'Biochemistry', 'Long-term blood glucose control',                 '<5.7%',                 '%',       100.00, 24),
(4,  'Lipid Profile',                      'Biochemistry', 'Total cholesterol, LDL, HDL, Triglycerides',      'TC <200 mg/dL',         'mg/dL',   120.00, 6),
(5,  'Liver Function Tests (LFT)',         'Biochemistry', 'ALT, AST, ALP, Bilirubin',                        'ALT: 7-56 U/L',         'U/L',     150.00, 8),
(6,  'Kidney Function Tests (KFT)',        'Biochemistry', 'Creatinine, BUN, eGFR',                           'Creatinine: 0.6-1.2',   'mg/dL',   130.00, 6),
(7,  'Urine Analysis (Urinalysis)',        'Urinalysis',   'Physical, chemical and microscopic urine analysis','Normal',              'N/A',     50.00,  3),
(8,  'Thyroid Stimulating Hormone (TSH)', 'Endocrinology','Thyroid function assessment',                      '0.4-4.0',               'mIU/L',   120.00, 24),
(9,  'C-Reactive Protein (CRP)',           'Immunology',   'Inflammation marker',                             '<10',                   'mg/L',    90.00,  4),
(10, 'ECG (Electrocardiogram)',            'Cardiology',   '12-lead electrocardiogram interpretation',        'Normal sinus rhythm',   'N/A',     100.00, 1),
(11, 'Chest X-Ray',                        'Radiology',    'Posteroanterior chest radiograph',                'Normal cardiothoracic ratio','N/A',150.00, 2),
(12, 'Prothrombin Time (PT/INR)',          'Hematology',   'Coagulation / clotting time',                     'INR: 0.9-1.1',          'ratio',   80.00,  3);

-- ============================================================
-- Prescriptions (linked to completed appointments)
-- ============================================================
INSERT INTO `prescriptions` (`id`,`patient_id`,`doctor_id`,`appointment_id`,`diagnosis`,`notes`,`issued_date`,`status`) VALUES
(1, 3, 1, 3, 'Hypertensive Heart Disease with left ventricular hypertrophy. Chronic Kidney Disease Stage 2.',
   'Monitor BP daily. Limit sodium intake. Follow low-potassium diet. Return if dyspnea worsens.',
   DATE_SUB(CURDATE(), INTERVAL 7 DAY), 'Active'),
(2, 4, 2, 4, 'Upper respiratory tract infection with moderate fever. No bacterial etiology confirmed.',
   'Rest and adequate hydration. Avoid cold exposure. Return if fever persists beyond 3 days.',
   DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'Active');

-- ============================================================
-- Prescription Items
-- ============================================================
INSERT INTO `prescription_items` (`prescription_id`,`medicine_id`,`dosage`,`frequency`,`duration_days`,`quantity`,`instructions`) VALUES
(1, 2,  '5mg',   'Once daily in the morning', 30, 30, 'Take with or without food at the same time daily'),
(1, 3,  '20mg',  'Once daily at bedtime',      30, 30, 'Take at night. Avoid grapefruit juice'),
(1, 11, '40mg',  'Twice daily',               14, 28, 'Monitor potassium levels. Take with water'),
(2, 6,  '500mg', 'Every 6 hours as needed',    5, 20, 'Do not exceed 4g per day. Take after food'),
(2, 12, '10mg',  'Once daily at bedtime',       7,  7, 'May cause drowsiness. Avoid driving');

-- ============================================================
-- Laboratory Requests
-- ============================================================
INSERT INTO `laboratory_requests` (`id`,`patient_id`,`doctor_id`,`appointment_id`,`test_id`,`requested_date`,`priority`,`clinical_notes`,`status`,`technician_id`) VALUES
(1, 3, 1, 3, 1, DATE_SUB(CURDATE(), INTERVAL 7 DAY), 'Urgent',  'Patient with chest pain - rule out MI', 'Completed', 7),
(2, 3, 1, 3, 6, DATE_SUB(CURDATE(), INTERVAL 7 DAY), 'Routine', 'CKD monitoring - check creatinine',    'Completed', 7),
(3, 3, 1, 7, 4, DATE_SUB(CURDATE(), INTERVAL 14 DAY),'Routine', 'Lipid profile for CAD risk assessment','Completed', 7),
(4, 1, 1, 1, 2, CURDATE(),                           'Routine', 'Routine DM monitoring',                'Pending',   NULL),
(5, 1, 1, 1, 3, CURDATE(),                           'Routine', 'HbA1c for glycemic control',           'Pending',   NULL),
(6, 2, 2, 2, 1, CURDATE(),                           'Urgent',  'CBC for suspected infection',          'In-Progress',7);

-- ============================================================
-- Laboratory Results (for completed requests)
-- ============================================================
INSERT INTO `laboratory_results` (`request_id`,`result_value`,`result_unit`,`is_abnormal`,`technician_notes`,`reported_by`,`reported_at`) VALUES
(1, 'WBC: 7.2, RBC: 4.5, Hemoglobin: 13.2, Hematocrit: 39.6%, Platelets: 220', 'x10^9/L', 0, 'Results within normal limits. No evidence of acute inflammatory process.',                          7, DATE_SUB(NOW(), INTERVAL 6 DAY) + INTERVAL 4 HOUR),
(2, 'Creatinine: 1.8, BUN: 28, eGFR: 42',                                       'mg/dL',   1, 'Elevated creatinine consistent with CKD Stage 3a. Recommend nephrology referral.',                  7, DATE_SUB(NOW(), INTERVAL 6 DAY) + INTERVAL 6 HOUR),
(3, 'Total Cholesterol: 245, LDL: 160, HDL: 38, Triglycerides: 235',            'mg/dL',   1, 'Dyslipidemia: Elevated TC, LDL and TG with low HDL. High cardiovascular risk. Statin therapy recommended.',7, DATE_SUB(NOW(), INTERVAL 13 DAY)+ INTERVAL 6 HOUR);

-- ============================================================
-- Invoices
-- ============================================================
INSERT INTO `invoices` (`id`,`invoice_number`,`patient_id`,`appointment_id`,`subtotal`,`discount`,`tax`,`total_amount`,`amount_paid`,`payment_status`,`payment_method`,`issued_date`,`paid_date`,`created_by`) VALUES
(1, 'INV-2024-000001', 3, 3, 630.00, 0.00, 0.00, 630.00, 630.00, 'Paid', 'Card',      DATE_SUB(CURDATE(), INTERVAL 7 DAY),  DATE_SUB(CURDATE(), INTERVAL 7 DAY),  9),
(2, 'INV-2024-000002', 4, 4, 233.00, 0.00, 0.00, 233.00, 233.00, 'Paid', 'Cash',      DATE_SUB(CURDATE(), INTERVAL 5 DAY),  DATE_SUB(CURDATE(), INTERVAL 5 DAY),  9),
(3, 'INV-2024-000003', 1, 1, 420.00, 0.00, 0.00, 420.00, 0.00,   'Unpaid', NULL,      CURDATE(), NULL, 9),
(4, 'INV-2024-000004', 3, 7, 570.00, 0.00, 0.00, 570.00, 570.00, 'Paid', 'Insurance', DATE_SUB(CURDATE(), INTERVAL 14 DAY), DATE_SUB(CURDATE(), INTERVAL 13 DAY), 9);

-- ============================================================
-- Invoice Items
-- ============================================================
INSERT INTO `invoice_items` (`invoice_id`,`item_type`,`description`,`quantity`,`unit_price`,`total_price`) VALUES
-- Invoice 1 (patient 3, visit 7-days ago)
(1, 'Consultation', 'Cardiology Consultation - Dr. Ahmad Al-Rashid', 1, 300.00, 300.00),
(1, 'Lab Test',     'Complete Blood Count (CBC)',                      1,  80.00,  80.00),
(1, 'Lab Test',     'Kidney Function Tests (KFT)',                     1, 130.00, 130.00),
(1, 'Medication',   'Amlodipine 5mg x30 Tablets',                    30,   1.20,  36.00),
(1, 'Medication',   'Atorvastatin 20mg x30 Tablets',                  30,   2.50,  75.00),
(1, 'Medication',   'Furosemide 40mg x28 Tablets',                   28,   0.33,   9.00),
-- Invoice 2 (patient 4, visit 5-days ago)
(2, 'Consultation', 'Pediatrics Consultation - Dr. Sara Hassan',       1, 200.00, 200.00),
(2, 'Medication',   'Paracetamol 500mg x20 Tablets',                  20,   0.15,   3.00),
(2, 'Medication',   'Cetirizine 10mg x7 Tablets',                      7,   0.40,   2.80),
(2, 'Other',        'Nursing and administrative fees',                  1,  27.20,  27.20),
-- Invoice 3 (patient 1, today - unpaid)
(3, 'Consultation', 'Cardiology Consultation - Dr. Ahmad Al-Rashid',  1, 300.00, 300.00),
(3, 'Lab Test',     'Blood Glucose (Fasting)',                         1,  40.00,  40.00),
(3, 'Lab Test',     'HbA1c (Glycated Hemoglobin)',                     1, 100.00, 100.00),
-- Invoice 4 (patient 3, 14-days ago)
(4, 'Consultation', 'Cardiology Consultation - Dr. Ahmad Al-Rashid',  1, 300.00, 300.00),
(4, 'Lab Test',     'Lipid Profile',                                   1, 120.00, 120.00),
(4, 'Other',        'Administrative fees',                             1,  50.00,  50.00),
(4, 'Medication',   'Atorvastatin 20mg x30 Tablets (initial supply)', 30,   2.50,  75.00),
(4, 'Medication',   'Aspirin 81mg x30 Tablets',                       30,   0.17,   5.10),
(4, 'Medication',   'Amlodipine 5mg x30 Tablets',                     30,   1.20,  36.00);

-- ============================================================
-- Audit Logs (sample initial entries)
-- ============================================================
INSERT INTO `audit_logs` (`user_id`,`action`,`module`,`record_id`,`ip_address`,`details`) VALUES
(1, 'SYSTEM_INIT',  'System',     NULL, '127.0.0.1', 'Hospital Management System initialized. Admin account created.'),
(9, 'CREATE',       'Patients',   1,    '127.0.0.1', 'New patient registered: Mohammed Al-Otaibi (HMS-000001)'),
(9, 'CREATE',       'Patients',   2,    '127.0.0.1', 'New patient registered: Fatima Al-Zahrani (HMS-000002)'),
(9, 'CREATE',       'Appointments',1,   '127.0.0.1', 'Appointment booked for Mohammed Al-Otaibi with Dr. Ahmad Al-Rashid'),
(2, 'CREATE',       'Prescriptions',1,  '127.0.0.1', 'Prescription issued for Yousef Al-Harbi - Diagnosis: Hypertensive Heart Disease');
