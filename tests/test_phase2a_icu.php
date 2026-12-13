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
use App\Services\IcuService;
use App\Services\ClinicalOrderService;

echo "====================================================================\n";
echo "🏥 ENTERPRISE HMS — PHASE 2A ICU MODULE VERIFICATION SUITE\n";
echo "====================================================================\n\n";

$db = Database::getInstance();
$icuService = new IcuService();
$orderService = new ClinicalOrderService();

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
// 1. SETUP CLEAN ICU PATIENT & TEST BED
// --------------------------------------------------------------------
echo "\n--- [1] ICU Admission & Bed Management Integration ---\n";

$db->execute("INSERT INTO patients (patient_number, first_name, last_name, date_of_birth, gender, phone, status, created_at)
              VALUES ('ICU-PT-" . time() . "', 'Rashid', 'Salem', '1965-03-12', 'Male', '0507778899', 'Active', NOW())");
$patientId = (int)$db->lastInsertId();

// Find an available bed (or make one available)
$bed = $db->fetchOne("SELECT id, bed_number, room_id FROM beds WHERE status = 'Available' LIMIT 1");
if (!$bed) {
    $db->execute("UPDATE beds SET status = 'Available' LIMIT 1");
    $bed = $db->fetchOne("SELECT id, bed_number, room_id FROM beds WHERE status = 'Available' LIMIT 1");
}
$bedId = (int)$bed['id'];

// Admit patient to ICU
$admissionResult = $icuService->admitPatientToIcu(
    $patientId,
    $bedId,
    1, // doctor_id
    null, // auto-create encounter
    null, // auto-create admission
    IcuService::VENT_INVASIVE,
    15, // apache2 initial
    4,  // sofa initial
    1   // user_id
);

$icuAdmId = (int)$admissionResult['icu_admission_id'];
assertCondition($icuAdmId > 0 && !empty($admissionResult['admission_number']), "ICU Admission created successfully (#{$admissionResult['admission_number']})");
assertCondition($admissionResult['status'] === 'Active', "ICU Admission status is Active");

// Verify bed status updated to 'Occupied'
$bedAfter = $db->fetchOne("SELECT status FROM beds WHERE id = ?", [$bedId]);
assertCondition($bedAfter['status'] === 'Occupied', "Bed #{$bed['bed_number']} automatically set to 'Occupied'");

// Verify double-admission prevention on occupied bed
$doubleAdmitBlocked = false;
try {
    $icuService->admitPatientToIcu($patientId, $bedId, 1);
} catch (\Exception $e) {
    $doubleAdmitBlocked = true;
}
assertCondition($doubleAdmitBlocked === true, "Atomic Safety: Double-admission to already occupied bed rejected");


// --------------------------------------------------------------------
// 2. HOURLY VITAL SIGN & FLUID BALANCE MONITORING
// --------------------------------------------------------------------
echo "\n--- [2] Hourly Bedside Vital Charting & Automated Calculations ---\n";

$chartData = [
    'recorded_at'        => date('Y-m-d H:i:s'),
    'temperature_c'      => 38.2,
    'heart_rate'         => 115,
    'systolic_bp'        => 110,
    'diastolic_bp'       => 70,
    'respiratory_rate'   => 22,
    'spo2'               => 94.5,
    'fio2_percent'       => 40,
    'gcs_eye'            => 3,
    'gcs_verbal'         => 4,
    'gcs_motor'          => 5,
    'pupils'             => 'Equal and reactive',
    'iv_fluids_ml'       => 500,
    'blood_products_ml'  => 0,
    'urine_output_ml'    => 120,
    'drain_output_ml'    => 30,
    'blood_glucose_mgdl' => 145.0,
    'clinical_notes'     => 'Patient stable on mechanical ventilation, sedated.'
];

$chartRes = $icuService->recordHourlyChart($icuAdmId, $chartData, 1);
assertCondition($chartRes['chart_id'] > 0, "Bedside hourly vitals chart recorded (#{$chartRes['chart_id']})");

// Verify MAP calculation: (2*70 + 110)/3 = (140+110)/3 = 250/3 = 83.3
assertCondition(abs($chartRes['map'] - 83.3) < 0.2, "Automated MAP calculated correctly ({$chartRes['map']} mmHg)");

// Verify GCS total: 3 + 4 + 5 = 12
assertCondition($chartRes['gcs_total'] === 12, "Automated GCS total calculated correctly ({$chartRes['gcs_total']}/15)");

// Test Critical Value Trigger: MAP < 65 & SpO2 < 88
$criticalChartData = [
    'temperature_c' => 39.1,
    'heart_rate'    => 155,
    'systolic_bp'   => 75,
    'diastolic_bp'  => 45, // MAP = 55 mmHg (< 65!)
    'spo2'          => 84.0 // Severe hypoxia (< 88%!)
];
$criticalRes = $icuService->recordHourlyChart($icuAdmId, $criticalChartData, 1);
assertCondition($criticalRes['is_critical'] === true, "Critical clinical alert triggered on severe hypotension & hypoxia");
assertCondition(count($criticalRes['alerts']) >= 2, "Multiple critical thresholds identified (" . implode(', ', $criticalRes['alerts']) . ")");


// --------------------------------------------------------------------
// 3. LIFE-SUPPORT DEVICE ATTACHMENT & DETACHMENT LIFECYCLE
// --------------------------------------------------------------------
echo "\n--- [3] Life-Support Devices Lifecycle (Ventilator & Pumps) ---\n";

// Find available ventilator
$vent = $db->fetchOne("SELECT id, device_code, model FROM icu_devices WHERE device_type = 'Ventilator' AND status = 'Available' LIMIT 1");
if (!$vent) {
    $db->execute("INSERT INTO icu_devices (device_code, device_type, model, status, created_at) VALUES ('VENT-TEST-99', 'Ventilator', 'Hamilton-C6 Test', 'Available', NOW())");
    $vent = $db->fetchOne("SELECT id, device_code, model FROM icu_devices WHERE device_code = 'VENT-TEST-99'");
}
$ventId = (int)$vent['id'];

// Attach ventilator
$ventAssign = $icuService->assignDevice($icuAdmId, $ventId, 'Mode: PRVC, PEEP: 10, FiO2: 50%, TV: 480ml', 1);
assertCondition($ventAssign['assignment_id'] > 0, "Ventilator {$vent['device_code']} attached to patient");

$ventDb = $db->fetchOne("SELECT status FROM icu_devices WHERE id = ?", [$ventId]);
assertCondition($ventDb['status'] === 'In-Use', "Ventilator status updated to 'In-Use'");

$admVent = $db->fetchOne("SELECT ventilator_status FROM icu_admissions WHERE id = ?", [$icuAdmId]);
assertCondition($admVent['ventilator_status'] === 'Invasive', "ICU admission ventilator_status synchronized to 'Invasive'");

// Detach ventilator
$detachSuccess = $icuService->removeDevice((int)$ventAssign['assignment_id'], 1);
assertCondition($detachSuccess === true, "Ventilator detached successfully");

$ventDbAfter = $db->fetchOne("SELECT status FROM icu_devices WHERE id = ?", [$ventId]);
assertCondition($ventDbAfter['status'] === 'Available', "Ventilator status returned to 'Available'");

$admVentAfter = $db->fetchOne("SELECT ventilator_status FROM icu_admissions WHERE id = ?", [$icuAdmId]);
assertCondition($admVentAfter['ventilator_status'] === 'None', "ICU admission ventilator_status reset to 'None'");


// --------------------------------------------------------------------
// 4. CLINICAL SCORING ENGINES (SOFA & APACHE II)
// --------------------------------------------------------------------
echo "\n--- [4] Clinical Severity Scoring (SOFA & APACHE II) ---\n";

// SOFA calculation
$sofaRes = $icuService->calculateSofaScore(
    $icuAdmId,
    2, // Respiration (PaO2/FiO2 200-300)
    1, // Coagulation (Platelets 100-150k)
    1, // Liver (Bilirubin 1.2-1.9)
    2, // Cardio (Dopamine <= 5)
    2, // CNS (GCS 10-12)
    1, // Renal (Creatinine 1.2-1.9)
    1,
    'Post-extubation organ assessment'
);
// Total SOFA = 2 + 1 + 1 + 2 + 2 + 1 = 9
assertCondition($sofaRes['score'] === 9, "SOFA score correctly calculated (Score: 9/24)");
assertCondition($sofaRes['mortality'] === 20.0, "SOFA mortality correlation correct ({$sofaRes['mortality']}%)");

// APACHE II calculation
$apacheRes = $icuService->calculateApache2Score(
    $icuAdmId,
    14, // Acute Physiology Score (APS)
    3,  // Age 65-74 = 3 points
    2,  // Chronic health points
    1,
    '24-hour physiological evaluation'
);
// Total APACHE II = 14 + 3 + 2 = 19
assertCondition($apacheRes['score'] === 19, "APACHE II score correctly calculated (Score: 19/71)");
assertCondition($apacheRes['mortality'] === 25.0, "APACHE II hospital mortality prediction correct ({$apacheRes['mortality']}%)");


// --------------------------------------------------------------------
// 5. EMERGENCY RESUSCITATION & CRITICAL EVENT LOGGING
// --------------------------------------------------------------------
echo "\n--- [5] Emergency Procedures & Critical Events ---\n";

$eventRes = $icuService->logIcuEvent(
    $icuAdmId,
    'Code Blue',
    'Ventricular tachycardia resolved with 150J synchronized cardioversion and Amiodarone 300mg IV.',
    'Stabilized',
    1
);
assertCondition($eventRes['event_id'] > 0 && $eventRes['outcome'] === 'Stabilized', "Critical Event 'Code Blue' logged successfully with Stabilized outcome");


// --------------------------------------------------------------------
// 6. CPOE INTEGRATION WITHIN ICU ENCOUNTER
// --------------------------------------------------------------------
echo "\n--- [6] ICU CPOE Diagnostics & Medication Anchoring ---\n";

$encounterId = (int)$admissionResult['encounter_id'];
$labTest = $db->fetchOne("SELECT id, name FROM laboratory_tests WHERE status = 'Active' LIMIT 1");
$icuLabOrder = $orderService->createLabOrder($encounterId, $patientId, 1, (int)$labTest['id'], 'Stat', 'Arterial Blood Gas (ABG)');
assertCondition($icuLabOrder['order_id'] > 0, "CPOE Stat Lab Order anchored to ICU encounter #{$encounterId}");


// --------------------------------------------------------------------
// 7. STEP-DOWN, DISCHARGE & AUTOMATIC BED CHARGE CAPTURE
// --------------------------------------------------------------------
echo "\n--- [7] Step-Down / Discharge & Automatic Charge Capture ---\n";

$dischargeRes = $icuService->dischargeOrStepDown(
    $icuAdmId,
    'Home',
    null,
    'Patient fully recovered from respiratory failure, hemodynamically stable.',
    1
);
assertCondition($dischargeRes['status'] === 'Discharged', "ICU Admission status updated to 'Discharged'");

// Verify ICU Bed status is 'Cleaning'
$bedDischarged = $db->fetchOne("SELECT status FROM beds WHERE id = ?", [$bedId]);
assertCondition($bedDischarged['status'] === 'Cleaning', "ICU Bed #{$bed['bed_number']} transitioned to 'Cleaning' lifecycle");

// Verify automatic bed day charge was recorded in charge_events
$chargeRec = $db->fetchOne(
    "SELECT * FROM charge_events WHERE source_table = 'admissions' AND source_id = ?",
    [(int)$admissionResult['admission_id']]
);
assertCondition(!empty($chargeRec) && $chargeRec['amount'] > 0, "ICU Bed Day accommodation automatically captured in billing (\${$chargeRec['amount']})");


// --------------------------------------------------------------------
// 8. RBAC PERMISSIONS VERIFICATION
// --------------------------------------------------------------------
echo "\n--- [8] ICU Granular RBAC Permissions Check ---\n";

// Doctor session
$doctorUser = $db->fetchOne("SELECT u.* FROM users u JOIN roles r ON u.role_id = r.id WHERE r.name = 'doctor' LIMIT 1");
Session::set('user_id', $doctorUser['id']);
Auth::refreshPermissions();

assertCondition(Auth::can('icu.view') === true, "Doctor has 'icu.view' permission");
assertCondition(Auth::can('icu.admit') === true, "Doctor has 'icu.admit' permission");
assertCondition(Auth::can('icu.chart') === true, "Doctor has 'icu.chart' permission");
assertCondition(Auth::can('icu.scores') === true, "Doctor has 'icu.scores' permission");

// Nurse session
$nurseUser = $db->fetchOne("SELECT u.* FROM users u JOIN roles r ON u.role_id = r.id WHERE r.name = 'nurse' LIMIT 1");
if ($nurseUser) {
    Session::set('user_id', $nurseUser['id']);
    Auth::refreshPermissions();
    assertCondition(Auth::can('icu.chart') === true, "Nurse has 'icu.chart' permission");
    assertCondition(Auth::can('icu.admit') === false, "Nurse is restricted from 'icu.admit'");
}


// --------------------------------------------------------------------
// SUMMARY
// --------------------------------------------------------------------
echo "\n====================================================================\n";
echo "🏥 PHASE 2A ICU MODULE VERIFICATION SUMMARY\n";
echo "====================================================================\n";
echo "Total Assertions: " . ($testsPassed + $testsFailed) . "\n";
echo "Passed: {$testsPassed}\n";
echo "Failed: {$testsFailed}\n";
echo "Success Rate: " . round(($testsPassed / ($testsPassed + $testsFailed)) * 100, 1) . "%\n";
echo "Module Status: " . ($testsFailed === 0 ? "OPERATIONAL / END_TO_END_VERIFIED" : "FAILED") . "\n";
echo "====================================================================\n";

exit($testsFailed > 0 ? 1 : 0);
