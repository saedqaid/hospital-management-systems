-- ====================================================================
-- HMS Phase 1 Core Architecture Migration: Granular RBAC, Unified CPOE,
-- Bed ADT Consistency, Idempotent Charge Capture, and Accounting Pre-Posting
-- ====================================================================

-- 1. ADD encounter_id TO EXISTING DIAGNOSTIC & PRESCRIPTION TABLES
-- (Preserves existing data, allows NULL for historical records)
ALTER TABLE `laboratory_requests` 
  ADD COLUMN IF NOT EXISTS `encounter_id` INT UNSIGNED NULL AFTER `patient_id`,
  ADD CONSTRAINT `fk_lab_req_encounter` FOREIGN KEY IF NOT EXISTS (`encounter_id`) REFERENCES `clinical_encounters` (`id`) ON DELETE SET NULL,
  ADD INDEX IF NOT EXISTS `idx_lab_req_encounter` (`encounter_id`);

ALTER TABLE `radiology_requests` 
  ADD COLUMN IF NOT EXISTS `encounter_id` INT UNSIGNED NULL AFTER `patient_id`,
  ADD CONSTRAINT `fk_rad_req_encounter` FOREIGN KEY IF NOT EXISTS (`encounter_id`) REFERENCES `clinical_encounters` (`id`) ON DELETE SET NULL,
  ADD INDEX IF NOT EXISTS `idx_rad_req_encounter` (`encounter_id`);

ALTER TABLE `prescriptions` 
  ADD COLUMN IF NOT EXISTS `encounter_id` INT UNSIGNED NULL AFTER `patient_id`,
  ADD CONSTRAINT `fk_prescriptions_encounter` FOREIGN KEY IF NOT EXISTS (`encounter_id`) REFERENCES `clinical_encounters` (`id`) ON DELETE SET NULL,
  ADD INDEX IF NOT EXISTS `idx_prescriptions_encounter` (`encounter_id`);

-- 2. UNIFIED CLINICAL ORDERS TABLE (CPOE Architecture)
CREATE TABLE IF NOT EXISTS `clinical_orders` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `order_number` VARCHAR(50) NOT NULL UNIQUE,
  `encounter_id` INT UNSIGNED NULL,
  `patient_id` INT UNSIGNED NOT NULL,
  `doctor_id` INT UNSIGNED NOT NULL,
  `order_type` ENUM('LABORATORY','RADIOLOGY','MEDICATION','BLOOD','PROCEDURE','NURSING','DIET','REFERRAL','CONSULTATION') NOT NULL,
  `order_title` VARCHAR(255) NOT NULL,
  `priority` ENUM('Routine','Urgent','Stat') NOT NULL DEFAULT 'Routine',
  `status` ENUM('Created','Ordered','Accepted','In Progress','Completed','Result Available','Verified','Cancelled','Closed') NOT NULL DEFAULT 'Ordered',
  `specific_order_id` INT UNSIGNED NULL,
  `clinical_indications` TEXT NULL,
  `ordered_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `completed_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_order_encounter` FOREIGN KEY (`encounter_id`) REFERENCES `clinical_encounters` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_order_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`),
  CONSTRAINT `fk_order_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`),
  INDEX `idx_order_enc` (`encounter_id`),
  INDEX `idx_order_patient` (`patient_id`),
  INDEX `idx_order_type_status` (`order_type`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. BED TRANSFERS AUDIT HISTORY (ADT Consistency)
CREATE TABLE IF NOT EXISTS `bed_transfers` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `admission_id` INT UNSIGNED NOT NULL,
  `from_bed_id` INT UNSIGNED NOT NULL,
  `to_bed_id` INT UNSIGNED NOT NULL,
  `transferred_by` INT UNSIGNED NOT NULL,
  `reason` TEXT NULL,
  `transferred_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_transfer_admission` FOREIGN KEY (`admission_id`) REFERENCES `admissions` (`id`),
  CONSTRAINT `fk_transfer_from_bed` FOREIGN KEY (`from_bed_id`) REFERENCES `beds` (`id`),
  CONSTRAINT `fk_transfer_to_bed` FOREIGN KEY (`to_bed_id`) REFERENCES `beds` (`id`),
  CONSTRAINT `fk_transfer_user` FOREIGN KEY (`transferred_by`) REFERENCES `users` (`id`),
  INDEX `idx_transfer_admission` (`admission_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. CHARGE CAPTURE EVENTS (Idempotent Auto-Billing)
CREATE TABLE IF NOT EXISTS `charge_events` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `event_type` ENUM('Consultation','Laboratory','Radiology','Medication','Surgery','BedCharge','Other') NOT NULL,
  `source_table` VARCHAR(64) NOT NULL,
  `source_id` INT UNSIGNED NOT NULL,
  `patient_id` INT UNSIGNED NOT NULL,
  `invoice_id` INT UNSIGNED NULL,
  `invoice_item_id` INT UNSIGNED NULL,
  `service_code` VARCHAR(50) NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `status` ENUM('Pending','Billed','Cancelled') NOT NULL DEFAULT 'Billed',
  `idempotency_key` VARCHAR(128) NOT NULL UNIQUE,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_charge_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`),
  CONSTRAINT `fk_charge_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_charge_item` FOREIGN KEY (`invoice_item_id`) REFERENCES `invoice_items` (`id`) ON DELETE SET NULL,
  INDEX `idx_charge_source` (`source_table`, `source_id`),
  INDEX `idx_charge_patient` (`patient_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. CHART OF ACCOUNTS & GENERAL LEDGER PREPARATION
CREATE TABLE IF NOT EXISTS `accounting_chart` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(20) NOT NULL UNIQUE,
  `name` VARCHAR(100) NOT NULL,
  `account_type` ENUM('Asset','Liability','Equity','Revenue','Expense') NOT NULL,
  `status` ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `journal_entries` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `entry_number` VARCHAR(50) NOT NULL UNIQUE,
  `entry_date` DATE NOT NULL,
  `reference_type` VARCHAR(50) NOT NULL,
  `reference_id` INT UNSIGNED NOT NULL,
  `description` VARCHAR(255) NOT NULL,
  `total_debit` DECIMAL(12,2) NOT NULL,
  `total_credit` DECIMAL(12,2) NOT NULL,
  `posted_by` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_je_posted_by` FOREIGN KEY (`posted_by`) REFERENCES `users` (`id`),
  INDEX `idx_je_ref` (`reference_type`, `reference_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `journal_entry_lines` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `journal_entry_id` INT UNSIGNED NOT NULL,
  `account_id` INT UNSIGNED NOT NULL,
  `debit` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `credit` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `line_description` VARCHAR(255) NULL,
  CONSTRAINT `fk_jel_entry` FOREIGN KEY (`journal_entry_id`) REFERENCES `journal_entries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_jel_account` FOREIGN KEY (`account_id`) REFERENCES `accounting_chart` (`id`),
  INDEX `idx_jel_account` (`account_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. POPULATE STANDARD CHART OF ACCOUNTS (IF NOT EXISTS)
INSERT IGNORE INTO `accounting_chart` (`code`, `name`, `account_type`) VALUES
('1010', 'Cash on Hand - Cashier', 'Asset'),
('1020', 'Accounts Receivable - Patients & Insurance', 'Asset'),
('1030', 'Pharmacy Medication Inventory', 'Asset'),
('2010', 'Patient Advance Deposits & Unearned Revenue', 'Liability'),
('4010', 'Outpatient Consultation Revenue', 'Revenue'),
('4020', 'Laboratory Diagnostic Revenue', 'Revenue'),
('4030', 'Radiology Imaging Revenue', 'Revenue'),
('4040', 'Pharmacy Medication Revenue', 'Revenue'),
('4050', 'Inpatient Room & Bed Revenue', 'Revenue'),
('4060', 'Surgery & Theatre Revenue', 'Revenue'),
('5010', 'Cost of Goods Sold - Pharmaceuticals', 'Expense');

-- 7. POPULATE GRANULAR PERMISSIONS CATALOG (IF NOT EXISTS)
INSERT IGNORE INTO `permissions` (`module`, `action`, `slug`, `display_name`, `description`) VALUES
-- Patients
('patients', 'view', 'patients.view', 'عرض المرضى', 'عرض سجلات وملفات المرضى'),
('patients', 'create', 'patients.create', 'إنشاء ملف مريض', 'تسجيل وإضافة مريض جديد'),
('patients', 'edit', 'patients.edit', 'تعديل ملف مريض', 'تحديث بيانات مريض'),
('patients', 'delete', 'patients.delete', 'حذف ملف مريض', 'تعطيل أو أرشفة ملف مريض'),

-- Appointments & Queue
('appointments', 'view', 'appointments.view', 'عرض المواعيد', 'استعراض مواعيد العيادات'),
('appointments', 'create', 'appointments.create', 'حجز موعد', 'حجز موعد جديد لمريض'),
('appointments', 'edit', 'appointments.edit', 'تعديل موعد', 'تعديل أو إعادة جدولة موعد'),
('appointments', 'cancel', 'appointments.cancel', 'إلغاء موعد', 'إلغاء حجز موعد'),
('appointments', 'manage', 'queue.manage', 'إدارة الطابور', 'إدارة دور وانتظار العيادات'),

-- Clinical Encounters & EHR
('encounters', 'view', 'encounters.view', 'عرض المعاينات', 'استعراض المعاينات السريرية'),
('encounters', 'create', 'encounters.create', 'بدء معاينة سريرية', 'فتح جلسة كشف ومعاينة طبية'),
('encounters', 'edit', 'encounters.edit', 'تعديل المعاينة', 'توثيق العلامات والتشخيص والملاحظات'),
('encounters', 'close', 'encounters.close', 'إغلاق المعاينة', 'اعتماد وخاتمة الجلسة السريرية'),

-- CPOE Orders
('orders', 'view', 'orders.view', 'عرض الأوامر الطبية', 'استعراض أوامر الطبيب'),
('orders', 'create', 'orders.create', 'إنشاء أمر طبي', 'إصدار طلبات الفحوصات والوصفات'),
('orders', 'cancel', 'orders.cancel', 'إلغاء أمر طبي', 'إلغاء أمر سريري غير منفذ'),

-- Laboratory
('laboratory', 'view', 'laboratory.view', 'عرض المختبر', 'استعراض طلبات وفحوصات المختبر'),
('laboratory', 'order', 'laboratory.order', 'طلب فحص مخبري', 'إصدار طلب تحليل مخبري'),
('laboratory', 'result_enter', 'laboratory.result.enter', 'إدخال نتائج التحاليل', 'تسجيل نتائج وقيم التحاليل'),
('laboratory', 'result_verify', 'laboratory.result.verify', 'اعتماد نتائج التحاليل', 'مراجعة واعتماد النتائج المخبرية'),

-- Radiology
('radiology', 'view', 'radiology.view', 'عرض الأشعة', 'استعراض طلبات الأشعة والتصوير'),
('radiology', 'order', 'radiology.order', 'طلب فحص أشعة', 'إصدار طلب تصوير إشعاعي'),
('radiology', 'report_create', 'radiology.report.create', 'إجراء وتوثيق الأشعة', 'كتابة تقرير الأشعة'),
('radiology', 'report_verify', 'radiology.report.verify', 'اعتماد تقرير الأشعة', 'مراجعة وتوقيع تقرير الأشعة النهائي'),

-- Pharmacy & Inventory
('pharmacy', 'view', 'pharmacy.view', 'عرض الصيدلية والمخزون', 'استعراض دليل الأدوية والمخزون'),
('pharmacy', 'prescribe', 'pharmacy.prescribe', 'كتابة وصفة دوائية', 'إنشاء وصفة طبية لمريض'),
('pharmacy', 'dispense', 'pharmacy.dispense', 'صرف الوصفات الطبية', 'صرف العلاج والخصم من التشغيلات'),
('pharmacy', 'stock_adjust', 'pharmacy.stock.adjust', 'تسوية وتعديل المخزون', 'إضافة شحنات وتعديل رصيد الأدوية'),

-- Inpatient ADT & Bed Management
('inpatient', 'view', 'admission.view', 'عرض التنويم والأسرة', 'استعراض نزلاء المستشفى والغرف'),
('inpatient', 'create', 'admission.create', 'إدخال مريض للتنويم', 'تنويم مريض وحجز سرير'),
('inpatient', 'transfer', 'admission.transfer', 'نقل مريض بين الأسرة', 'تحويل مريض إلى غرفة أو سرير آخر'),
('inpatient', 'discharge', 'admission.discharge', 'تسجيل خروج مريض', 'إتمام إجراءات الخروج الطبي للمريض'),
('inpatient', 'manage_beds', 'bed.manage', 'إدارة غرف وأسرة المستشفى', 'تجهيز وصيانة وتنظيف الأسرة والغرف'),

-- Nursing & MAR
('nursing', 'notes_view', 'nursing.notes.view', 'عرض السجلات التمريضية', 'الاطلاع على ملاحظات التمريض'),
('nursing', 'notes_create', 'nursing.notes.create', 'تدوين ملاحظة تمريضية', 'تسجيل ملاحظات متابعة المنومين'),
('nursing', 'mar_view', 'nursing.mar.view', 'عرض جدول إعطاء الأدوية', 'استعراض سجل الجرعات الدوائية للمريض'),
('nursing', 'mar_administer', 'nursing.mar.administer', 'توثيق إعطاء الجرعة الدوائية', 'تأكيد إعطاء الدواء في مواعيده المحددة'),

-- Surgeries & OR
('surgery', 'view', 'surgery.view', 'عرض العمليات الجراحية', 'استعراض جدول العمليات وغرف العمليات'),
('surgery', 'schedule', 'surgery.schedule', 'جدولة عملية جراحية', 'حجز غرفة عمليات وتحديد الطاقم الجراحي'),
('surgery', 'update', 'surgery.update', 'تحديث حالة وسجل الجراحة', 'توثيق مجريات ومرحلة العملية'),

-- Emergency (ER)
('emergency', 'view', 'emergency.view', 'عرض قسم الطوارئ', 'استعراض حالات الطوارئ الحالية'),
('emergency', 'triage', 'emergency.triage', 'فرز الحالات الطارئة', 'تقييم درجة خطورة الحالة (Triage Levels)'),
('emergency', 'treat', 'emergency.treat', 'علاج الحالات الإسعافية', 'مباشرة الرعاية الطارئة'),
('emergency', 'disposition', 'emergency.disposition', 'اتخاذ قرار مسار الحالة', 'تحديد خروج أو تنويم أو تحويل مريض الطوارئ'),

-- Billing & Finance
('billing', 'view', 'billing.view', 'عرض الفواتير والحسابات', 'استعراض فواتير المرضى والمطالبات'),
('billing', 'create', 'billing.create', 'إنشاء فاتورة خدمات', 'إصدار فاتورة بنود وخدمات طبية'),
('billing', 'pay', 'billing.pay', 'تحصيل وسداد الفاتورة', 'استلام الدفعات النقدية والبطاقات'),
('billing', 'refund', 'billing.refund', 'استرداد وإلغاء مالي', 'إلغاء فاتورة أو إرجاع مبالغ'),

-- Insurance
('insurance', 'view', 'insurance.view', 'عرض شركات وبوالص التأمين', 'استعراض عقود وشركات التأمين'),
('insurance', 'create_claim', 'insurance.claim.create', 'إنشاء مطالبة تأمين', 'رفع مطالبة تغطية لشركة التأمين'),
('insurance', 'process_claim', 'insurance.claim.process', 'معالجة واعتماد المطالبات', 'توثيق موافقات واستقطاعات التأمين'),

-- Accounting & GL
('accounting', 'view', 'accounting.view', 'عرض القيود والدفاتر المحاسبية', 'استعراض دليل الحسابات وقيود اليومية'),
('accounting', 'post', 'accounting.post', 'ترحيل القيود المالية', 'اعتماد وترحيل المعاملات إلى الأستاذ العام'),

-- Reports & BI
('reports', 'clinical', 'reports.clinical', 'تقارير الأداء السريري', 'تقارير المراجعة الإكلينيكية والإحصائية'),
('reports', 'financial', 'reports.financial', 'التقارير المالية والتنفيذية', 'تقارير الإيرادات ونسب الإشغال ومؤشرات الأداء'),

-- Administration & Security
('admin', 'manage_users', 'users.manage', 'إدارة المستخدمين', 'إنشاء وإدارة حسابات موظفي المستشفى'),
('admin', 'manage_roles', 'roles.manage', 'إدارة الأدوار والصلاحيات', 'تعديل وتخصيص صلاحيات المنظومة'),
('admin', 'view_audit', 'audit.view', 'سجل التدقيق والحوكمة', 'الاطلاع على سجل الأحداث الأمنية والعمليات');

-- 8. MAP PERMISSIONS TO ROLES (LEAST-PRIVILEGE ROLE-PERMISSION MAPPINGS)
-- Helper procedure/block to assign permissions cleanly:
-- We will link permissions by slug to corresponding role IDs.
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id
FROM `roles` r
CROSS JOIN `permissions` p
WHERE r.name IN ('super_admin');

-- Admin Role Mappings (id = 1)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 1, p.id FROM `permissions` p
WHERE p.slug IN (
  'patients.view', 'patients.create', 'patients.edit',
  'appointments.view', 'appointments.create', 'appointments.edit', 'queue.manage',
  'encounters.view',
  'orders.view',
  'laboratory.view',
  'radiology.view',
  'pharmacy.view',
  'admission.view', 'bed.manage',
  'surgery.view',
  'emergency.view',
  'billing.view', 'billing.create', 'billing.pay',
  'insurance.view', 'insurance.claim.create',
  'accounting.view',
  'reports.clinical', 'reports.financial',
  'users.manage', 'roles.manage', 'audit.view'
);

-- Doctor Role Mappings (id = 2)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 2, p.id FROM `permissions` p
WHERE p.slug IN (
  'patients.view', 'patients.edit',
  'appointments.view', 'appointments.edit', 'queue.manage',
  'encounters.view', 'encounters.create', 'encounters.edit', 'encounters.close',
  'orders.view', 'orders.create', 'orders.cancel',
  'laboratory.view', 'laboratory.order',
  'radiology.view', 'radiology.order',
  'pharmacy.view', 'pharmacy.prescribe',
  'admission.view', 'admission.create',
  'nursing.notes.view', 'nursing.mar.view',
  'surgery.view', 'surgery.schedule', 'surgery.update',
  'emergency.view', 'emergency.treat', 'emergency.disposition',
  'reports.clinical'
);

-- Patient Role Mappings (id = 3)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 3, p.id FROM `permissions` p
WHERE p.slug IN (
  'appointments.view', 'appointments.create',
  'encounters.view'
);

-- Lab Staff Role Mappings (id = 4)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 4, p.id FROM `permissions` p
WHERE p.slug IN (
  'patients.view',
  'orders.view',
  'laboratory.view', 'laboratory.result.enter', 'laboratory.result.verify'
);

-- Pharmacist Role Mappings (id = 5)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 5, p.id FROM `permissions` p
WHERE p.slug IN (
  'patients.view',
  'orders.view',
  'pharmacy.view', 'pharmacy.dispense', 'pharmacy.stock.adjust'
);

-- Receptionist Role Mappings (id = 6)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 6, p.id FROM `permissions` p
WHERE p.slug IN (
  'patients.view', 'patients.create', 'patients.edit',
  'appointments.view', 'appointments.create', 'appointments.edit', 'appointments.cancel', 'queue.manage',
  'admission.view', 'admission.create',
  'emergency.view',
  'billing.view'
);

-- Nurse Role Mappings (id = 8)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 8, p.id FROM `permissions` p
WHERE p.slug IN (
  'patients.view',
  'appointments.view', 'queue.manage',
  'encounters.view', 'encounters.edit',
  'orders.view',
  'admission.view', 'bed.manage',
  'nursing.notes.view', 'nursing.notes.create', 'nursing.mar.view', 'nursing.mar.administer',
  'emergency.view', 'emergency.triage'
);

-- Radiologist Role Mappings (id = 9)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 9, p.id FROM `permissions` p
WHERE p.slug IN (
  'patients.view',
  'orders.view',
  'radiology.view', 'radiology.report.create', 'radiology.report.verify'
);

-- Accountant Role Mappings (id = 10)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 10, p.id FROM `permissions` p
WHERE p.slug IN (
  'patients.view',
  'billing.view', 'billing.create', 'billing.pay', 'billing.refund',
  'insurance.view', 'insurance.claim.create', 'insurance.claim.process',
  'accounting.view', 'accounting.post',
  'reports.financial'
);

-- Storekeeper Role Mappings (id = 11)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 11, p.id FROM `permissions` p
WHERE p.slug IN (
  'pharmacy.view', 'pharmacy.stock.adjust'
);
