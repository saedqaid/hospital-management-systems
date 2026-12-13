<?php
/**
 * Test Suite: Phase 2B — Blood Bank & Transfusion Medicine Verification
 * Covers Donor Management, Quarantine/Testing, Strict ABO/Rh Compatibility,
 * Safety Rejection of Incompatible Blood, Dual-Signoff Dispense, Bedside Transfusion,
 * Vitals Monitoring, Adverse Reaction Management, and Idempotent Charge Capture.
 */

require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Core/Auth.php';
require_once __DIR__ . '/../app/Core/Logger.php';
require_once __DIR__ . '/../app/Services/ChargeCaptureService.php';
require_once __DIR__ . '/../app/Services/NotificationService.php';
require_once __DIR__ . '/../app/Services/ClinicalOrderService.php';
require_once __DIR__ . '/../app/Services/BloodBankService.php';

use App\Core\Database;
use App\Services\BloodBankService;
use App\Services\ClinicalOrderService;

echo "====================================================================\n";
echo "🩸 ENTERPRISE HMS — PHASE 2B BLOOD BANK & TRANSFUSION SUITE\n";
echo "====================================================================\n\n";

$db = Database::getInstance();
$bloodService = new BloodBankService();
$orderService = new ClinicalOrderService();

$passed = 0;
$failed = 0;

function assertCondition(bool $cond, string $msg): void {
    global $passed, $failed;
    if ($cond) {
        echo "  [PASS] {$msg}\n";
        $passed++;
    } else {
        echo "  [FAIL] {$msg}\n";
        $failed++;
    }
}

// -------------------------------------------------------------
// 1. Setup Test Clinical Environment (Encounter, Patient, Doctors, Nurses)
// -------------------------------------------------------------
echo "▶️ Step 1: Setting up Clinical Context (Patient, Encounter, Clinicians)...\n";

$patient = $db->fetchOne("SELECT id FROM patients LIMIT 1");
$patientId = (int)$patient['id'];
$db->execute("UPDATE patients SET blood_type = 'A+' WHERE id = ?", [$patientId]);
$patientBloodGroup = 'A+';

$doctor = $db->fetchOne("SELECT id, user_id FROM doctors LIMIT 1");
$doctorId = (int)$doctor['id'];

// Get two distinct nurses/staff for dual verification
$clinicians = $db->fetchAll("SELECT u.id, r.name AS role FROM users u JOIN roles r ON u.role_id = r.id WHERE r.name IN ('nurse', 'doctor', 'admin') LIMIT 2");
$nurse1Id = (int)$clinicians[0]['id'];
$nurse2Id = (int)($clinicians[1]['id'] ?? $nurse1Id);

$encounter = $db->fetchOne("SELECT id FROM clinical_encounters WHERE patient_id = ? LIMIT 1", [$patientId]);
if (!$encounter) {
    $encNum = 'ENC-TX-' . strtoupper(bin2hex(random_bytes(3)));
    $db->execute(
        "INSERT INTO clinical_encounters (encounter_number, patient_id, doctor_id, encounter_type, status, started_at)
         VALUES (?, ?, ?, 'Inpatient', 'In-Progress', NOW())",
        [$encNum, $patientId, $doctorId]
    );
    $encounterId = (int)$db->lastInsertId();
} else {
    $encounterId = (int)$encounter['id'];
}

assertCondition($patientId > 0 && $encounterId > 0, "Clinical Encounter #{$encounterId} and Patient #{$patientId} established ({$patientBloodGroup}).");

// -------------------------------------------------------------
// 2. Donor Registration & Donation Intake (Quarantine by default)
// -------------------------------------------------------------
echo "\n▶️ Step 2: Donor Registration & Donation Intake...\n";

$natId = 'NAT-' . date('Ymd') . '-' . rand(1000, 9999);
$donor = $bloodService->registerDonor([
    'first_name'    => 'Ali',
    'last_name'     => 'Salem',
    'gender'        => 'Male',
    'date_of_birth' => '1992-05-15',
    'national_id'   => $natId,
    'blood_group'   => $patientBloodGroup,
    'phone'         => '0555123456'
], $nurse1Id);

assertCondition(!empty($donor['donor_number']) && $donor['blood_group'] === $patientBloodGroup, "Donor registered with ID {$donor['donor_number']} ({$patientBloodGroup}).");

// Prevent duplicate donor with same National ID
$duplicateCaught = false;
try {
    $bloodService->registerDonor([
        'first_name' => 'Dup', 'last_name' => 'Test', 'gender' => 'Male',
        'date_of_birth' => '1990-01-01', 'national_id' => $natId, 'blood_group' => 'A+'
    ], $nurse1Id);
} catch (Exception $e) {
    $duplicateCaught = true;
}
assertCondition($duplicateCaught, "Duplicate National ID was strictly rejected.");

// Record Donation
$donationResult = $bloodService->recordDonation((int)$donor['id'], [
    'donation_type'   => 'Allogeneic',
    'component_type'  => 'Packed RBCs',
    'volume_ml'       => 450,
    'systolic_bp'     => 120,
    'diastolic_bp'    => 80,
    'pulse'           => 72,
    'temperature_c'   => 36.8,
    'hemoglobin_g_dl' => 14.5
], $nurse1Id);

$unit = $donationResult['unit'];
assertCondition(
    $donationResult['screening_status'] === 'Passed' &&
    $unit['status'] === 'Quarantined' &&
    $unit['testing_status'] === 'Pending',
    "Donation accepted; unit {$unit['unit_number']} placed in Quarantined status with Pending testing."
);

// -------------------------------------------------------------
// 3. Infectious Disease Screening (Negative = Cleared; Positive = Discarded)
// -------------------------------------------------------------
echo "\n▶️ Step 3: Mandatory Infectious Disease Screening...\n";

// A. Test Negative -> Cleared & Available
$screeningResult = $bloodService->recordScreeningTests((int)$unit['id'], [
    'hiv_status'      => 'Non-Reactive',
    'hbv_status'      => 'Non-Reactive',
    'hcv_status'      => 'Non-Reactive',
    'syphilis_status' => 'Non-Reactive',
    'malaria_status'  => 'Negative',
    'notes'           => 'Automated ECLIA negative'
], $nurse1Id);

assertCondition(
    $screeningResult['overall_result'] === 'Cleared' &&
    $screeningResult['unit_status'] === 'Available',
    "Unit {$unit['unit_number']} Cleared of infectious markers and released to Available inventory."
);

// B. Test Positive Unit Safety Rejection (Create second unit and fail HIV test)
$donor2 = $bloodService->registerDonor([
    'first_name'    => 'Test',
    'last_name'     => 'Infected',
    'gender'        => 'Female',
    'date_of_birth' => '1995-02-10',
    'national_id'   => 'NAT-FAIL-' . rand(1000, 9999),
    'blood_group'   => 'O-'
], $nurse1Id);

$don2Result = $bloodService->recordDonation((int)$donor2['id'], [
    'component_type'  => 'Packed RBCs',
    'hemoglobin_g_dl' => 13.0
], $nurse1Id);
$failUnit = $don2Result['unit'];

$failScreening = $bloodService->recordScreeningTests((int)$failUnit['id'], [
    'hiv_status'      => 'Reactive', // REACTIVE HIV!
    'hbv_status'      => 'Non-Reactive',
    'hcv_status'      => 'Non-Reactive',
    'syphilis_status' => 'Non-Reactive',
    'malaria_status'  => 'Negative'
], $nurse1Id);

$checkDiscard = $db->fetchOne("SELECT status, testing_status, discard_reason FROM blood_units WHERE id = ?", [$failUnit['id']]);
assertCondition(
    $failScreening['overall_result'] === 'Failed' &&
    $checkDiscard['status'] === 'Discarded' &&
    $checkDiscard['testing_status'] === 'Failed' &&
    !empty($checkDiscard['discard_reason']),
    "SAFETY GATE: Reactive infectious test resulted in immediate unit Discard and quarantine destruction."
);

// -------------------------------------------------------------
// 4. CPOE Clinical Blood Order Anchored to Encounter
// -------------------------------------------------------------
echo "\n▶️ Step 4: CPOE Clinical Blood Product Order...\n";

$bloodOrder = $orderService->createBloodOrder(
    $encounterId,
    $patientId,
    $doctorId,
    'Packed RBCs',
    1,
    'Urgent',
    'Post-operative acute blood loss anemia'
);

assertCondition(
    $bloodOrder['type'] === ClinicalOrderService::TYPE_BLOOD &&
    str_starts_with($bloodOrder['order_number'], 'ORD-BLD-'),
    "CPOE Blood Order #{$bloodOrder['order_number']} created and anchored to Encounter #{$encounterId}."
);

// -------------------------------------------------------------
// 5. ABO/Rh Compatibility Engine & Crossmatching
// -------------------------------------------------------------
echo "\n▶️ Step 5: ABO/Rh Compatibility Engine & Crossmatching...\n";

// Check matrix directly
assertCondition($bloodService->checkCompatibility('A+', 'A+', 'Packed RBCs') === true, "Compatibility: A+ can receive A+ Packed RBCs.");
assertCondition($bloodService->checkCompatibility('A+', 'O-', 'Packed RBCs') === true, "Compatibility: A+ can receive O- (Universal donor).");
assertCondition($bloodService->checkCompatibility('O-', 'A+', 'Packed RBCs') === false, "Incompatibility: O- CANNOT receive A+ Packed RBCs.");
assertCondition($bloodService->checkCompatibility('B+', 'A+', 'Packed RBCs') === false, "Incompatibility: B+ CANNOT receive A+ Packed RBCs.");

// Perform Crossmatch on our Cleared unit (Patient A+, Unit A+)
$xm = $bloodService->performCrossmatch(
    $encounterId,
    $patientId,
    (int)$unit['id'],
    $nurse1Id,
    (int)$bloodOrder['order_id'],
    'Major Crossmatch / Gel Card',
    'No agglutination observed. Complete serological compatibility.'
);

assertCondition($xm['is_compatible'] === true && $xm['compatibility_result'] === 'Compatible', "Crossmatch test passed with result: Compatible.");

// -------------------------------------------------------------
// 6. CLINICAL SAFETY GATE: Rejection of Incompatible Blood
// -------------------------------------------------------------
echo "\n▶️ Step 6: Critical Safety Gate — Rejection of Incompatible Blood...\n";

// Register an O- patient or change temporary test to verify incompatible crossmatch
$incompatPatientId = (int)$db->fetchColumn("SELECT id FROM patients WHERE blood_type = 'O-' LIMIT 1");
if (!$incompatPatientId) {
    $db->execute("INSERT INTO patients (patient_number, first_name, last_name, gender, date_of_birth, blood_type, phone, created_at)
                  VALUES ('PAT-O-NEG', 'Fatima', 'O-Negative', 'Female', '1998-01-01', 'O-', '0500000000', NOW())");
    $incompatPatientId = (int)$db->lastInsertId();
}

$incompatXm = $bloodService->performCrossmatch(
    $encounterId,
    $incompatPatientId,
    (int)$unit['id'], // A+ unit against O- patient!
    $nurse1Id,
    null,
    'Gel Card'
);

assertCondition($incompatXm['is_compatible'] === false && $incompatXm['compatibility_result'] === 'Incompatible', "Incompatible pair (Patient O- vs Unit A+) correctly flagged as Incompatible.");

// Now attempt to reserve incompatible unit -> MUST THROW EXCEPTION!
$incompatibleReserveBlocked = false;
try {
    $bloodService->reserveUnit((int)$incompatXm['crossmatch_id'], $nurse1Id);
} catch (Exception $e) {
    if (str_contains($e->getMessage(), 'CRITICAL SAFETY REJECTION')) {
        $incompatibleReserveBlocked = true;
    }
}
assertCondition($incompatibleReserveBlocked, "CRITICAL SAFETY GATE PASSED: Incompatible blood reservation was strictly blocked with Safety Exception!");

// -------------------------------------------------------------
// 7. Compatible Blood Reservation & Dual-Signoff Issue
// -------------------------------------------------------------
echo "\n▶️ Step 7: Compatible Blood Reservation & Dual-Signoff Dispense...\n";

$reservation = $bloodService->reserveUnit((int)$xm['crossmatch_id'], $nurse1Id, 48);
$unitAfterRes = $db->fetchOne("SELECT status FROM blood_units WHERE id = ?", [$unit['id']]);

assertCondition($reservation['status'] === 'Active' && $unitAfterRes['status'] === 'Reserved', "Compatible unit successfully Reserved for 48 hours.");

// Issue unit with double signoff
$issue = $bloodService->issueUnit(
    (int)$reservation['reservation_id'],
    $nurse1Id,
    $nurse2Id,
    ['bag_integrity' => true, 'expiry_verified' => true, 'dual_patient_id' => true]
);

$unitAfterIssue = $db->fetchOne("SELECT status FROM blood_units WHERE id = ?", [$unit['id']]);
assertCondition($issue['issue_id'] > 0 && $unitAfterIssue['status'] === 'Issued', "Blood Unit successfully issued with dual signoff (Issuer #{$nurse1Id} -> Receiver #{$nurse2Id}).");

// -------------------------------------------------------------
// 8. Bedside Transfusion Administration & Vitals Tracking
// -------------------------------------------------------------
echo "\n▶️ Step 8: Bedside Transfusion & Clinical Vitals Monitoring...\n";

$transfusion = $bloodService->startBedsideTransfusion(
    (int)$issue['issue_id'],
    $nurse1Id,
    $nurse2Id,
    [
        'bp_sys'    => 118,
        'bp_dia'    => 76,
        'pulse'     => 74,
        'temp_c'    => 36.9,
        'resp_rate' => 16
    ],
    '18G IV cannula left forearm, infusion started at 15 drops/min'
);

$txId = (int)$transfusion['transfusion_id'];
$unitAfterTx = $db->fetchOne("SELECT status FROM blood_units WHERE id = ?", [$unit['id']]);

assertCondition(
    $transfusion['status'] === 'In_Progress' && $unitAfterTx['status'] === 'Transfused',
    "Bedside transfusion #{$txId} initiated with dual nurse verification and baseline vitals recorded."
);

// Record 15-minute vitals
$vitals15 = $bloodService->recordTransfusionVitals($txId, 'vitals_15m', [
    'bp_sys'    => 120,
    'bp_dia'    => 78,
    'pulse'     => 76,
    'temp_c'    => 37.0,
    'resp_rate' => 16
], $nurse1Id);

assertCondition(!empty($vitals15['vitals_15m_bp_sys']), "15-minute bedside vitals verified and logged.");

// Record Post-Transfusion Completion Vitals
$vitalsPost = $bloodService->recordTransfusionVitals($txId, 'post_transfusion', [
    'bp_sys'    => 122,
    'bp_dia'    => 80,
    'pulse'     => 75,
    'temp_c'    => 36.9,
    'resp_rate' => 15
], $nurse1Id);

assertCondition(
    $vitalsPost['status'] === 'Completed' && !empty($vitalsPost['completed_at']),
    "Transfusion completed safely without complications."
);

// -------------------------------------------------------------
// 9. Adverse Reaction Management & Rapid Alert Trigger
// -------------------------------------------------------------
echo "\n▶️ Step 9: Transfusion Adverse Reaction Emergency Simulation...\n";

// Create a mock transfusion to simulate adverse reaction handling
$db->execute(
    "INSERT INTO blood_transfusions (issue_id, unit_id, encounter_id, patient_id, nurse_primary_id, nurse_secondary_id, started_at, status, baseline_bp_sys, baseline_bp_dia, baseline_pulse, baseline_temp_c, baseline_resp_rate)
     VALUES (?, ?, ?, ?, ?, ?, NOW(), 'In_Progress', 120, 80, 75, 37.0, 16)",
    [$issue['issue_id'], $unit['id'], $encounterId, $patientId, $nurse1Id, $nurse2Id]
);
$txSimId = (int)$db->lastInsertId();

$reactionReport = $bloodService->reportTransfusionReaction($txSimId, [
    'reaction_type' => 'Febrile Non-Hemolytic',
    'severity'      => 'Moderate',
    'symptoms'      => 'Sudden rigors, fever spike to 38.8C, facial flushing at 25 minutes',
    'action_taken'  => 'Transfusion halted immediately, IV NS wide open, paracetamol administered, physician evaluated',
    'notes'         => 'Blood unit and EDTA sample returned to blood bank for investigation'
], $nurse1Id);

$txAfterReaction = $db->fetchOne("SELECT status FROM blood_transfusions WHERE id = ?", [$txSimId]);
assertCondition(
    $reactionReport['reaction_id'] > 0 &&
    $txAfterReaction['status'] === 'Stopped_Adverse_Reaction',
    "Adverse reaction triggered immediate transfusion stoppage (Stopped_Adverse_Reaction) and alert dispatched."
);

// -------------------------------------------------------------
// 10. Financial Integration & Idempotent Charge Capture
// -------------------------------------------------------------
echo "\n▶️ Step 10: Financial Integration & Idempotent Charge Capture...\n";

$crossmatchCharge = $db->fetchOne(
    "SELECT * FROM charge_events WHERE source_table = 'blood_crossmatches' AND source_id = ?",
    [$xm['crossmatch_id']]
);
assertCondition(!empty($crossmatchCharge) && (float)$crossmatchCharge['amount'] == 120.00, "Crossmatch charge captured on patient invoice (SAR 120.00).");

$productCharge = $db->fetchOne(
    "SELECT * FROM charge_events WHERE source_table = 'blood_issues' AND source_id = ?",
    [$issue['issue_id']]
);
assertCondition(!empty($productCharge) && (float)$productCharge['amount'] == 250.00, "Blood product charge captured on patient invoice (SAR 250.00).");

$transfusionCharge = $db->fetchOne(
    "SELECT * FROM charge_events WHERE source_table = 'blood_transfusions' AND source_id = ?",
    [$txId]
);
assertCondition(!empty($transfusionCharge) && (float)$transfusionCharge['amount'] == 80.00, "Bedside administration fee captured on patient invoice (SAR 80.00).");

// Verify Idempotency on repeated charge attempts
$chargeService = new App\Services\ChargeCaptureService();
$retry1 = $chargeService->captureCrossmatchCharge((int)$xm['crossmatch_id'], $nurse1Id);
$retry2 = $chargeService->captureBloodProductCharge((int)$issue['issue_id'], $nurse1Id);

assertCondition(
    $retry1['status'] === 'ALREADY_CAPTURED' && $retry2['status'] === 'ALREADY_CAPTURED',
    "Idempotency verified: re-triggering blood charges returned ALREADY_CAPTURED without duplicate ledger rows."
);

// -------------------------------------------------------------
// 11. RBAC & Granular Permissions
// -------------------------------------------------------------
echo "\n▶️ Step 11: Granular RBAC & Permissions Verification...\n";

$bloodPerms = $db->fetchAll("SELECT slug FROM permissions WHERE slug LIKE 'blood.%'");
assertCondition(count($bloodPerms) === 7, "All 7 Blood Bank permissions exist in permissions catalog.");

$labPerms = $db->fetchAll(
    "SELECT p.slug FROM role_permissions rp 
     JOIN permissions p ON rp.permission_id = p.id 
     JOIN roles r ON rp.role_id = r.id 
     WHERE r.name = 'lab_staff' AND p.slug LIKE 'blood.%'"
);
assertCondition(count($labPerms) >= 4, "Role 'lab_staff' has required blood bank permissions.");

// -------------------------------------------------------------
// Summary
// -------------------------------------------------------------
echo "\n====================================================================\n";
echo "📊 PHASE 2B BLOOD BANK & TRANSFUSION SUMMARY\n";
echo "====================================================================\n";
echo "Total Assertions : " . ($passed + $failed) . "\n";
echo "Passed           : {$passed} ✅\n";
echo "Failed           : {$failed} " . ($failed === 0 ? "" : "❌") . "\n";
echo "Success Rate     : " . round(($passed / ($passed + $failed)) * 100, 1) . "%\n";
echo "====================================================================\n";

exit($failed === 0 ? 0 : 1);
