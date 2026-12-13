-- Migration 006: Add clinical_order_id to specialized diagnostic & prescription tables for bidirectional CPOE lineage
ALTER TABLE `laboratory_requests`
  ADD COLUMN IF NOT EXISTS `clinical_order_id` INT UNSIGNED NULL AFTER `encounter_id`,
  ADD CONSTRAINT `fk_lab_req_clinical_order` FOREIGN KEY IF NOT EXISTS (`clinical_order_id`) REFERENCES `clinical_orders` (`id`) ON DELETE SET NULL,
  ADD INDEX IF NOT EXISTS `idx_lab_req_clinical_order` (`clinical_order_id`);

ALTER TABLE `radiology_requests`
  ADD COLUMN IF NOT EXISTS `clinical_order_id` INT UNSIGNED NULL AFTER `encounter_id`,
  ADD CONSTRAINT `fk_rad_req_clinical_order` FOREIGN KEY IF NOT EXISTS (`clinical_order_id`) REFERENCES `clinical_orders` (`id`) ON DELETE SET NULL,
  ADD INDEX IF NOT EXISTS `idx_rad_req_clinical_order` (`clinical_order_id`);

ALTER TABLE `prescriptions`
  ADD COLUMN IF NOT EXISTS `clinical_order_id` INT UNSIGNED NULL AFTER `encounter_id`,
  ADD CONSTRAINT `fk_prescriptions_clinical_order` FOREIGN KEY IF NOT EXISTS (`clinical_order_id`) REFERENCES `clinical_orders` (`id`) ON DELETE SET NULL,
  ADD INDEX IF NOT EXISTS `idx_prescriptions_clinical_order` (`clinical_order_id`);
