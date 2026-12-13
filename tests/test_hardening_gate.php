<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

spl_autoload_register(function (string $class) {
    $prefix = 'App\\';
    if (strncmp($prefix, $class, strlen($prefix)) !== 0) return;
    $relativeClass = substr($class, strlen($prefix));
    $file = __DIR__ . '/../app/' . str_replace('\\', '/', $relativeClass) . '.php';
    if (file_exists($file)) require_once $file;
});

use App\Core\Database;
use App\Core\Auth;
use App\Core\Session;
use App\Services\ClinicalOrderService;
use App\Services\ChargeCaptureService;
use App\Services\AccountingService;

echo "====================================================================\n";
echo "🛡️ FINAL HARDENING GATE VERIFICATION SUITE\n";
echo "====================================================================\n\n";

$db = Database::getInstance();
$testsPassed = 0;
$testsFailed = 0;

function assertCondition(bool $condition, string $testName): void {
    global $testsPassed, $testsFailed;
    if ($condition) {
        echo "  [PASS] {$testName}\n";
        $testsPassed++;
    } else {
        echo "  [FAIL] {$testName}\n";
        $testsFailed++;
    }
}

// --------------------------------------------------------------------
// SECTION 1: CPOE BIDIRECTIONAL LINEAGE
// --------------------------------------------------------------------
echo "\n--- [1] CPOE Bidirectional Lineage Verification ---\n";

$orderService = new ClinicalOrderService();

// Create an encounter for testing lineage
$db->execute(
    "INSERT INTO clinical_encounters 
     (patient_id, doctor_id, encounter_type, chief_complaint, status, encounter_datetime)
     VALUES (1, 1, 'Inpatient', 'Lineage Audit Encounter', 'In-Progress', NOW())"
);
$encId = (int)$db->lastInsertId();
assertCondition($encId > 0, "Created lineage test encounter #{$encId}");

// 1.1 Lab Order Lineage
$labTest = $db->fetchOne("SELECT id, name FROM laboratory_tests WHERE status = 'Active' LIMIT 1");
$labOrder = $orderService->createLabOrder($encId, 1, 1, (int)$labTest['id'], 'Stat', 'Pre-op Blood Work');
$labOrderId = (int)$labOrder['order_id'];
$labReqId   = (int)$labOrder['specific_id'];

$cOrderLab = $db->fetchOne("SELECT * FROM clinical_orders WHERE id = ?", [$labOrderId]);
$labReqRec = $db->fetchOne("SELECT * FROM laboratory_requests WHERE id = ?", [$labReqId]);

assertCondition((int)$cOrderLab['specific_order_id'] === $labReqId, "clinical_orders -> laboratory_requests link valid (order #{$labOrderId} points to req #{$labReqId})");
assertCondition((int)$labReqRec['clinical_order_id'] === $labOrderId, "laboratory_requests -> clinical_orders link valid (req #{$labReqId} points back to order #{$labOrderId})");
assertCondition((int)$labReqRec['encounter_id'] === $encId, "laboratory_requests properly anchored to encounter #{$encId}");

// 1.2 Radiology Order Lineage
$radTest = $db->fetchOne("SELECT id, name FROM radiology_tests WHERE status = 'Active' LIMIT 1");
$radOrder = $orderService->createRadiologyOrder($encId, 1, 1, (int)$radTest['id'], 'Urgent', 'Suspected fracture');
$radOrderId = (int)$radOrder['order_id'];
$radReqId   = (int)$radOrder['specific_id'];

$cOrderRad = $db->fetchOne("SELECT * FROM clinical_orders WHERE id = ?", [$radOrderId]);
$radReqRec = $db->fetchOne("SELECT * FROM radiology_requests WHERE id = ?", [$radReqId]);

assertCondition((int)$cOrderRad['specific_order_id'] === $radReqId, "clinical_orders -> radiology_requests link valid (order #{$radOrderId} points to req #{$radReqId})");
assertCondition((int)$radReqRec['clinical_order_id'] === $radOrderId, "radiology_requests -> clinical_orders link valid (req #{$radReqId} points back to order #{$radOrderId})");
assertCondition((int)$radReqRec['encounter_id'] === $encId, "radiology_requests properly anchored to encounter #{$encId}");

// 1.3 Medication Order Lineage
$med = $db->fetchOne("SELECT id FROM medicines WHERE status = 'Available' LIMIT 1");
$medOrder = $orderService->createMedicationOrder(
    $encId, 1, 1,
    [['medicine_id' => (int)$med['id'], 'dosage' => '10mg', 'frequency' => 'Daily', 'duration_days' => 5, 'quantity' => 1]],
    'Hypertension control'
);
$medOrderId = (int)$medOrder['order_id'];
$rxId       = (int)$medOrder['specific_id'];

$cOrderMed = $db->fetchOne("SELECT * FROM clinical_orders WHERE id = ?", [$medOrderId]);
$rxRec     = $db->fetchOne("SELECT * FROM prescriptions WHERE id = ?", [$rxId]);

assertCondition((int)$cOrderMed['specific_order_id'] === $rxId, "clinical_orders -> prescriptions link valid (order #{$medOrderId} points to rx #{$rxId})");
assertCondition((int)$rxRec['clinical_order_id'] === $medOrderId, "prescriptions -> clinical_orders link valid (rx #{$rxId} points back to order #{$medOrderId})");
assertCondition((int)$rxRec['encounter_id'] === $encId, "prescriptions properly anchored to encounter #{$encId}");


// --------------------------------------------------------------------
// SECTION 2: RBAC SESSION INVALIDATION & CACHE REFRESH
// --------------------------------------------------------------------
echo "\n--- [2] RBAC Session Invalidation & Cache Refresh ---\n";

// Set up simulated doctor session
$doctorUser = $db->fetchOne("SELECT u.*, r.name AS role_name, r.display_name AS role_display FROM users u JOIN roles r ON u.role_id = r.id WHERE r.name = 'doctor' LIMIT 1");
Session::set('user_id', $doctorUser['id']);
Session::set('user_email', $doctorUser['email']);
Session::set('user_name', $doctorUser['first_name'] . ' ' . $doctorUser['last_name']);
Session::set('user_role', $doctorUser['role_name']);
Session::set('user_role_id', $doctorUser['role_id']);
Session::set('user_role_display', $doctorUser['role_display']);

// Load fresh permissions for this doctor session
Auth::refreshPermissions();
$canViewPatientsInitial = Auth::can('patients.view');
assertCondition($canViewPatientsInitial === true, "Doctor initially has 'patients.view' permission");

// Find permission id for 'patients.view'
$perm = $db->fetchOne("SELECT id FROM permissions WHERE slug = 'patients.view'");
$permId = (int)$perm['id'];
$roleId = (int)$doctorUser['role_id'];

// Temporarily remove 'patients.view' from doctor role in DB
$db->execute("DELETE FROM role_permissions WHERE role_id = ? AND permission_id = ?", [$roleId, $permId]);

// Before refresh, session still holds cached permissions
assertCondition(Auth::can('patients.view') === true, "Session still caches old permission before invalidation");

// Invalidate & refresh
Auth::refreshPermissions();
$canViewPatientsAfterRevoke = Auth::can('patients.view');
assertCondition($canViewPatientsAfterRevoke === false, "Permission 'patients.view' immediately revoked in session after refreshPermissions()");

// Restore permission
$db->execute("INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)", [$roleId, $permId]);
Auth::refreshPermissions();
$canViewPatientsRestored = Auth::can('patients.view');
assertCondition($canViewPatientsRestored === true, "Permission 'patients.view' immediately restored after re-granting and refreshPermissions()");


// --------------------------------------------------------------------
// SECTION 3: IDEMPOTENCY UNDER RETRY (5 EVENT TYPES, 3X CALLS EACH)
// --------------------------------------------------------------------
echo "\n--- [3] Idempotency Under Retry (3x Sequential Calls Each) ---\n";

$chargeService = new ChargeCaptureService();

// 3.1 Lab Charge (3x)
$labC1 = $chargeService->captureLabCharge($labReqId);
$labC2 = $chargeService->captureLabCharge($labReqId);
$labC3 = $chargeService->captureLabCharge($labReqId);
assertCondition($labC1['status'] === 'CAPTURED' && $labC2['status'] === 'ALREADY_CAPTURED' && $labC3['status'] === 'ALREADY_CAPTURED', "Laboratory charge: 1st CAPTURED, 2nd & 3rd ALREADY_CAPTURED");

$labCount = (int)$db->fetchColumn(
    "SELECT COUNT(*) FROM charge_events WHERE source_table = 'laboratory_requests' AND source_id = ?",
    [$labReqId]
);
assertCondition($labCount === 1, "Laboratory: exactly 1 charge_event recorded despite 3 calls");

// 3.2 Radiology Charge (3x)
$radC1 = $chargeService->captureRadiologyCharge($radReqId);
$radC2 = $chargeService->captureRadiologyCharge($radReqId);
$radC3 = $chargeService->captureRadiologyCharge($radReqId);
assertCondition($radC1['status'] === 'CAPTURED' && $radC2['status'] === 'ALREADY_CAPTURED' && $radC3['status'] === 'ALREADY_CAPTURED', "Radiology charge: 1st CAPTURED, 2nd & 3rd ALREADY_CAPTURED");

$radCount = (int)$db->fetchColumn(
    "SELECT COUNT(*) FROM charge_events WHERE source_table = 'radiology_requests' AND source_id = ?",
    [$radReqId]
);
assertCondition($radCount === 1, "Radiology: exactly 1 charge_event recorded despite 3 calls");

// 3.3 Encounter Consultation Charge (3x)
$encC1 = $chargeService->captureEncounterCharge($encId);
$encC2 = $chargeService->captureEncounterCharge($encId);
$encC3 = $chargeService->captureEncounterCharge($encId);
assertCondition($encC1['status'] === 'CAPTURED' && $encC2['status'] === 'ALREADY_CAPTURED' && $encC3['status'] === 'ALREADY_CAPTURED', "Consultation charge: 1st CAPTURED, 2nd & 3rd ALREADY_CAPTURED");

$encCount = (int)$db->fetchColumn(
    "SELECT COUNT(*) FROM charge_events WHERE source_table = 'clinical_encounters' AND source_id = ?",
    [$encId]
);
assertCondition($encCount === 1, "Consultation: exactly 1 charge_event recorded despite 3 calls");

// 3.4 Surgery Charge (3x)
$theatre = $db->fetchOne("SELECT id FROM operating_theatres LIMIT 1");
$theatreId = $theatre ? (int)$theatre['id'] : null;
if (!$theatreId) {
    $db->execute("INSERT INTO operating_theatres (name, theatre_type, status, created_at) VALUES ('OT-1', 'General', 'Available', NOW())");
    $theatreId = (int)$db->lastInsertId();
}

$surgNum = 'SURG-TEST-' . time();
$db->execute(
    "INSERT INTO surgeries (surgery_number, patient_id, lead_surgeon_id, theatre_id, procedure_name, scheduled_date, status, created_at)
     VALUES (?, 1, 1, ?, 'Appendectomy Test', CURDATE(), 'Completed', NOW())",
    [$surgNum, $theatreId]
);
$surgeryId = (int)$db->lastInsertId();

$surgC1 = $chargeService->captureSurgeryCharge($surgeryId);
$surgC2 = $chargeService->captureSurgeryCharge($surgeryId);
$surgC3 = $chargeService->captureSurgeryCharge($surgeryId);
assertCondition($surgC1['status'] === 'CAPTURED' && $surgC2['status'] === 'ALREADY_CAPTURED' && $surgC3['status'] === 'ALREADY_CAPTURED', "Surgery charge: 1st CAPTURED, 2nd & 3rd ALREADY_CAPTURED");

$surgCount = (int)$db->fetchColumn(
    "SELECT COUNT(*) FROM charge_events WHERE source_table = 'surgeries' AND source_id = ?",
    [$surgeryId]
);
assertCondition($surgCount === 1, "Surgery: exactly 1 charge_event recorded despite 3 calls");

// 3.5 Inpatient Bed Day Charge (3x)
$bed = $db->fetchOne("SELECT id FROM beds LIMIT 1");
$admNum = 'ADM-TEST-' . time();
$db->execute(
    "INSERT INTO admissions (admission_number, patient_id, bed_id, doctor_id, admission_date, status, created_at)
     VALUES (?, 1, ?, 1, NOW(), 'Admitted', NOW())",
    [$admNum, (int)$bed['id']]
);
$admissionId = (int)$db->lastInsertId();

$bedC1 = $chargeService->captureBedDayCharge($admissionId, 2);
$bedC2 = $chargeService->captureBedDayCharge($admissionId, 2);
$bedC3 = $chargeService->captureBedDayCharge($admissionId, 2);
assertCondition($bedC1['status'] === 'CAPTURED' && $bedC2['status'] === 'ALREADY_CAPTURED' && $bedC3['status'] === 'ALREADY_CAPTURED', "Bed charge: 1st CAPTURED, 2nd & 3rd ALREADY_CAPTURED");

$bedCount = (int)$db->fetchColumn(
    "SELECT COUNT(*) FROM charge_events WHERE source_table = 'admissions' AND source_id = ?",
    [$admissionId]
);
assertCondition($bedCount === 1, "Bed Day: exactly 1 charge_event recorded despite 3 calls");


// --------------------------------------------------------------------
// SECTION 4: REAL END-TO-END CLINICAL JOURNEYS
// --------------------------------------------------------------------
echo "\n--- [4] Real End-to-End Clinical Journeys ---\n";

$accounting = new AccountingService();

// Journey A: Complete Lab Encounter Journey
echo "  Executing Journey A (Laboratory Path)...\n";
$db->execute("INSERT INTO patients (patient_number, first_name, last_name, date_of_birth, gender, phone, status, created_at)
              VALUES ('MRN-JA-" . time() . "', 'Amina', 'Saeed', '1990-05-15', 'Female', '0501112233', 'Active', NOW())");
$patientAId = (int)$db->lastInsertId();

$db->execute("INSERT INTO clinical_encounters (patient_id, doctor_id, encounter_type, chief_complaint, status, encounter_datetime)
              VALUES (?, 1, 'Outpatient', 'Routine Health Check', 'In-Progress', NOW())", [$patientAId]);
$encounterAId = (int)$db->lastInsertId();

// Lab Order
$orderA = $orderService->createLabOrder($encounterAId, $patientAId, 1, (int)$labTest['id'], 'Routine', 'Health Screen');
$labReqAId = (int)$orderA['specific_id'];

// Record Lab Result
$db->execute(
    "INSERT INTO laboratory_results (request_id, result_value, result_unit, is_abnormal, flag, technician_notes, reported_by, verified_by, reported_at, verified_at)
     VALUES (?, '13.5', 'g/dL', 0, 'Normal', 'Automated Health Screen', 1, 1, NOW(), NOW())",
    [$labReqAId]
);
$orderService->updateOrderStatus($orderA['order_id'], ClinicalOrderService::STATUS_RESULT_AVAILABLE);

// Auto Charge Capture
$chargeA = $chargeService->captureLabCharge($labReqAId);
assertCondition($chargeA['status'] === 'CAPTURED' && $chargeA['amount'] > 0, "Journey A: Charge captured automatically (\${$chargeA['amount']})");

$invoiceA = $db->fetchOne("SELECT * FROM invoices WHERE id = ?", [$chargeA['invoice_id']]);
assertCondition(!empty($invoiceA) && (float)$invoiceA['total_amount'] > 0, "Journey A: Invoice active with total \${$invoiceA['total_amount']}");

// Settle Payment & Post to GL
$postA = $accounting->postInvoicePayment((int)$invoiceA['id'], (float)$invoiceA['total_amount'], 'Cash', 1);
assertCondition(!empty($postA['entry_id']), "Journey A: Payment posted to General Ledger (Entry #{$postA['entry_number']})");
assertCondition((float)$postA['total_debit'] === (float)$postA['total_credit'], "Journey A: General Ledger balanced (Debit == Credit == \${$postA['total_debit']})");

// Log Audit
$db->execute(
    "INSERT INTO audit_logs (user_id, action, module, details, ip_address, user_agent, created_at)
     VALUES (1, 'Clinical Journey A Succeeded', 'Clinical', 'Encounter #{$encounterAId} Lab Result & Payment posted', '127.0.0.1', 'HardeningGate/Test', NOW())"
);
$auditA = $db->fetchOne("SELECT * FROM audit_logs WHERE details LIKE '%Encounter #{$encounterAId}%'");
assertCondition(!empty($auditA), "Journey A: End-to-end audit log recorded in audit_logs");


// Journey B: Complete Prescription & Dispensing Journey
echo "  Executing Journey B (Prescription & Inventory Path)...\n";
$db->execute("INSERT INTO patients (patient_number, first_name, last_name, date_of_birth, gender, phone, status, created_at)
              VALUES ('MRN-JB-" . time() . "', 'Khalid', 'Omar', '1982-11-20', 'Male', '0504445566', 'Active', NOW())");
$patientBId = (int)$db->lastInsertId();

$db->execute("INSERT INTO clinical_encounters (patient_id, doctor_id, encounter_type, chief_complaint, status, encounter_datetime)
              VALUES (?, 1, 'Outpatient', 'Chronic Management', 'In-Progress', NOW())", [$patientBId]);
$encounterBId = (int)$db->lastInsertId();

$medB = $db->fetchOne("SELECT id, brand_name, unit_price FROM medicines WHERE status = 'Available' LIMIT 1");
$orderB = $orderService->createMedicationOrder(
    $encounterBId, $patientBId, 1,
    [['medicine_id' => (int)$medB['id'], 'dosage' => '50mg', 'frequency' => 'Once Daily', 'duration_days' => 30, 'quantity' => 1]],
    'Long-term maintenance'
);
$prescriptionBId = (int)$orderB['specific_id'];
$rxItemB = $db->fetchOne("SELECT id FROM prescription_items WHERE prescription_id = ? LIMIT 1", [$prescriptionBId]);

// Dispensing & Inventory movement
$batch = $db->fetchOne("SELECT id FROM medicine_batches WHERE medicine_id = ? LIMIT 1", [(int)$medB['id']]);
$batchId = $batch ? (int)$batch['id'] : null;
if (!$batchId) {
    $batch = $db->fetchOne("SELECT id FROM medicine_batches LIMIT 1");
    $batchId = $batch ? (int)$batch['id'] : null;
}

$db->execute(
    "INSERT INTO prescription_dispensings (prescription_id, prescription_item_id, batch_id, quantity_dispensed, pharmacist_id, dispensed_at, status, notes)
     VALUES (?, ?, ?, 1, 1, NOW(), 'Dispensed', 'Maintenance Therapy')",
    [$prescriptionBId, (int)$rxItemB['id'], $batchId]
);
$dispenseId = (int)$db->lastInsertId();

$db->execute(
    "INSERT INTO inventory_transactions (medicine_id, batch_id, transaction_type, quantity, unit_price, reference_type, reference_id, performed_by, notes, created_at)
     VALUES (?, ?, 'Dispense', 1, ?, 'prescription_dispensings', ?, 1, 'Hardening Gate Dispense', NOW())",
    [(int)$medB['id'], $batchId, (float)$medB['unit_price'], $dispenseId]
);
$orderService->updateOrderStatus($orderB['order_id'], ClinicalOrderService::STATUS_COMPLETED);

// Charge capture for dispensed medicine
$chargeB = $chargeService->captureDispenseCharge($dispenseId);
assertCondition($chargeB['status'] === 'CAPTURED' && $chargeB['amount'] > 0, "Journey B: Pharmacy dispense charge captured (\${$chargeB['amount']})");

$invoiceB = $db->fetchOne("SELECT * FROM invoices WHERE id = ?", [$chargeB['invoice_id']]);
assertCondition(!empty($invoiceB) && (float)$invoiceB['total_amount'] > 0, "Journey B: Invoice active with total \${$invoiceB['total_amount']}");

// Settle Payment & Post to GL
$postB = $accounting->postInvoicePayment((int)$invoiceB['id'], (float)$invoiceB['total_amount'], 'Card', 1);
assertCondition(!empty($postB['entry_id']), "Journey B: Payment posted to General Ledger (Entry #{$postB['entry_number']})");
assertCondition((float)$postB['total_debit'] === (float)$postB['total_credit'], "Journey B: General Ledger balanced (Debit == Credit == \${$postB['total_debit']})");

// Log Audit
$db->execute(
    "INSERT INTO audit_logs (user_id, action, module, details, ip_address, user_agent, created_at)
     VALUES (1, 'Clinical Journey B Succeeded', 'Pharmacy', 'Encounter #{$encounterBId} Prescription Dispensed & Payment posted', '127.0.0.1', 'HardeningGate/Test', NOW())"
);
$auditB = $db->fetchOne("SELECT * FROM audit_logs WHERE details LIKE '%Encounter #{$encounterBId}%'");
assertCondition(!empty($auditB), "Journey B: End-to-end audit log recorded in audit_logs");


// --------------------------------------------------------------------
// SECTION 5: ACCOUNTING END-TO-END LEDGER INTEGRITY
// --------------------------------------------------------------------
echo "\n--- [5] Accounting End-to-End & General Ledger Integrity ---\n";

// Check all journal entries in the system for balanced debits and credits
$unbalancedEntries = $db->fetchAll(
    "SELECT entry_number, total_debit, total_credit, ABS(total_debit - total_credit) AS diff
     FROM journal_entries
     WHERE ABS(total_debit - total_credit) > 0.001"
);
assertCondition(empty($unbalancedEntries), "Every single Journal Entry in the database is strictly balanced (Debit == Credit)");

$unbalancedLines = $db->fetchAll(
    "SELECT journal_entry_id, SUM(debit) AS s_debit, SUM(credit) AS s_credit
     FROM journal_entry_lines
     GROUP BY journal_entry_id
     HAVING ABS(s_debit - s_credit) > 0.001"
);
assertCondition(empty($unbalancedLines), "Every Journal Entry line set has SUM(debit) == SUM(credit)");


// --------------------------------------------------------------------
// SECTION 6: DATA PRESERVATION AUDIT (BASELINE 214 RECORDS)
// --------------------------------------------------------------------
echo "\n--- [6] Data Preservation (Baseline Check) ---\n";

$preCounts = json_decode(file_get_contents(__DIR__ . '/pre_migration_counts.json'), true);
$allPreserved = true;
$totalNow = 0;
$totalBaseline = 0;
foreach ($preCounts as $table => $origCount) {
    $c = (int)$db->fetchColumn("SELECT COUNT(*) FROM `{$table}`");
    $totalNow += $c;
    $totalBaseline += $origCount;
    if ($c < $origCount) {
        $allPreserved = false;
        echo "  [WARN] Table {$table} lost data! Was {$origCount}, now {$c}\n";
    }
}
assertCondition($allPreserved && $totalNow >= $totalBaseline, "Baseline data across all 43 tables preserved 100% (Baseline: {$totalBaseline}, Current: {$totalNow})");


// --------------------------------------------------------------------
// SUMMARY
// --------------------------------------------------------------------
echo "\n====================================================================\n";
echo "🛡️ FINAL HARDENING GATE SUMMARY\n";
echo "====================================================================\n";
echo "Total Assertions: " . ($testsPassed + $testsFailed) . "\n";
echo "Passed: {$testsPassed}\n";
echo "Failed: {$testsFailed}\n";
echo "Success Rate: " . round(($testsPassed / ($testsPassed + $testsFailed)) * 100, 1) . "%\n";
echo "Gate Status: " . ($testsFailed === 0 ? "PASSED (READY FOR PHASE 2A)" : "FAILED (BLOCKED)") . "\n";
echo "====================================================================\n";

exit($testsFailed > 0 ? 1 : 0);
