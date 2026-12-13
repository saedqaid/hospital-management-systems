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
use App\Services\BedManagementService;

echo "=====================================================\n";
echo "🛏️ RUNNING PHASE 1 ADT & BED MANAGEMENT ATOMIC TESTS\n";
echo "=====================================================\n";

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

$bedService = new BedManagementService();

// Find two available beds for testing
$beds = $db->fetchAll("SELECT id, bed_number FROM beds WHERE status = 'Available' LIMIT 2");
if (count($beds) < 2) {
    // If not enough available, make two available for test
    $db->execute("UPDATE beds SET status = 'Available' LIMIT 2");
    $beds = $db->fetchAll("SELECT id, bed_number FROM beds WHERE status = 'Available' LIMIT 2");
}

$bedA = $beds[0];
$bedB = $beds[1];

// Clean up any existing active admission for patient 2 and patient 3 for testing
$db->execute("UPDATE admissions SET status = 'Discharged' WHERE patient_id IN (2, 3) AND status = 'Admitted'");

// 1. Successful Admission & Bed Locking
$admResult = $bedService->admitPatient(2, 1, (int)$bedA['id'], 'Emergency', 'Acute appendicitis monitoring');
assertCondition($admResult['status'] === 'Admitted', "Patient 2 admitted successfully (Admission: {$admResult['admission_number']})");
$admissionId = $admResult['admission_id'];

// Verify bed A is now Occupied
$statusA = $db->fetchColumn("SELECT status FROM beds WHERE id = ?", [$bedA['id']]);
assertCondition($statusA === 'Occupied', "Bed {$bedA['bed_number']} state atomically locked to 'Occupied'");

// 2. Prevent Double Assignment of the same bed
$doubleAssignBlocked = false;
try {
    $bedService->admitPatient(3, 1, (int)$bedA['id'], 'Elective', 'Attempting double booking');
} catch (\Exception $e) {
    $doubleAssignBlocked = true;
}
assertCondition($doubleAssignBlocked === true, "Safety Rule: Attempt to assign occupied bed was rejected with rollback");

// 3. Prevent Duplicate Active Admission for the same patient
$dupAdmissionBlocked = false;
try {
    $bedService->admitPatient(2, 1, (int)$bedB['id'], 'Elective', 'Attempting second admission for same patient');
} catch (\Exception $e) {
    $dupAdmissionBlocked = true;
}
assertCondition($dupAdmissionBlocked === true, "Safety Rule: Patient already admitted cannot be admitted again");

// 4. Test Bed Transfer
$transferResult = $bedService->transferPatient($admissionId, (int)$bedB['id'], 'Transferred to step-down unit');
assertCondition(!empty($transferResult['transfer_id']), "Patient transfer executed successfully (Transfer ID: {$transferResult['transfer_id']})");

// Verify Old Bed became 'Cleaning'
$statusAAfterTransfer = $db->fetchColumn("SELECT status FROM beds WHERE id = ?", [$bedA['id']]);
assertCondition($statusAAfterTransfer === 'Cleaning', "Source Bed {$bedA['bed_number']} automatically set to 'Cleaning'");

// Verify Target Bed became 'Occupied'
$statusBAfterTransfer = $db->fetchColumn("SELECT status FROM beds WHERE id = ?", [$bedB['id']]);
assertCondition($statusBAfterTransfer === 'Occupied', "Target Bed {$bedB['bed_number']} atomically set to 'Occupied'");

// Verify Transfer History recorded
$transferRecord = $db->fetchOne("SELECT * FROM bed_transfers WHERE id = ?", [$transferResult['transfer_id']]);
assertCondition((int)$transferRecord['from_bed_id'] === (int)$bedA['id'] && (int)$transferRecord['to_bed_id'] === (int)$bedB['id'], "bed_transfers logged from_bed and to_bed correctly");

// 5. Test Patient Discharge
$dischargeResult = $bedService->dischargePatient($admissionId, 'Recovered', 'Patient discharged in stable condition');
assertCondition($dischargeResult['discharge_condition'] === 'Recovered', "Patient discharged successfully");

// Verify Admission state is 'Discharged'
$admStatus = $db->fetchColumn("SELECT status FROM admissions WHERE id = ?", [$admissionId]);
assertCondition($admStatus === 'Discharged', "Admission status transitioned to 'Discharged'");

// Verify Bed B is now 'Cleaning'
$statusBAfterDischarge = $db->fetchColumn("SELECT status FROM beds WHERE id = ?", [$bedB['id']]);
assertCondition($statusBAfterDischarge === 'Cleaning', "Discharged Bed {$bedB['bed_number']} transitioned to 'Cleaning'");

// 6. Test Bed Sanitization to 'Available'
$cleanedA = $bedService->markBedCleaned((int)$bedA['id']);
$cleanedB = $bedService->markBedCleaned((int)$bedB['id']);
assertCondition($cleanedA === true && $cleanedB === true, "Sanitized beds marked as cleaned");

$statusAFinal = $db->fetchColumn("SELECT status FROM beds WHERE id = ?", [$bedA['id']]);
$statusBFinal = $db->fetchColumn("SELECT status FROM beds WHERE id = ?", [$bedB['id']]);
assertCondition($statusAFinal === 'Available' && $statusBFinal === 'Available', "Cleaned beds restored to 'Available' for new patients");

echo "\nADT & Bed Management Test Summary: Passed: {$testsPassed} | Failed: {$testsFailed}\n";
exit($testsFailed > 0 ? 1 : 0);
