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
use App\Services\MedicationAdministrationService;
use App\Services\NotificationService;

echo "=====================================================\n";
echo "💊 RUNNING PHASE 1 MAR & NOTIFICATION TESTS\n";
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

$marService = new MedicationAdministrationService();
$notifService = new NotificationService();

// 1. Setup a test admission
$admNum = 'ADM-MAR-' . strtoupper(bin2hex(random_bytes(3)));
$db->execute("INSERT INTO admissions (admission_number, patient_id, doctor_id, bed_id, admission_date, status) VALUES (?, 1, 1, 1, NOW(), 'Admitted')", [$admNum]);
$admissionId = (int)$db->lastInsertId();

$med = $db->fetchOne("SELECT id FROM medicines LIMIT 1");
$medId = (int)$med['id'];

// 2. Test Scheduling MAR Doses
$scheduleResult = $marService->scheduleDoses(
    $admissionId, 1, null, $medId,
    '500mg', 'Oral',
    [date('Y-m-d H:i:s', strtotime('+2 hours')), date('Y-m-d H:i:s', strtotime('+8 hours'))]
);
assertCondition($scheduleResult['scheduled_count'] === 2, "Scheduled 2 medication doses for patient");
$dose1Id = $scheduleResult['administration_ids'][0];
$dose2Id = $scheduleResult['administration_ids'][1];

// 3. Test Administering Dose (Given)
$nurseUserId = 9; // Receptionist/Nurse user ID
$givenResult = $marService->administerDose($dose1Id, $nurseUserId, 'Administered with water after meal');
assertCondition($givenResult['status'] === 'Given', "First dose documented as 'Given' by nurse");

$dose1Record = $db->fetchOne("SELECT * FROM medication_administrations WHERE id = ?", [$dose1Id]);
assertCondition(!empty($dose1Record['administered_at']) && (int)$dose1Record['administered_by'] === $nurseUserId, "MAR record contains timestamp and nurse ID");

// Prevent administering twice
$doubleGiveBlocked = false;
try {
    $marService->administerDose($dose1Id, $nurseUserId);
} catch (\Exception $e) {
    $doubleGiveBlocked = true;
}
assertCondition($doubleGiveBlocked === true, "Safety Rule: Cannot mark already given dose as given again");

// 4. Test Omission Recording (Missed / Refused)
$omissionResult = $marService->recordOmission($dose2Id, $nurseUserId, 'Refused', 'Patient was sleeping and refused medication');
assertCondition($omissionResult['status'] === 'Refused', "Second dose recorded as 'Refused' with clinical rationale");

$dose2Record = $db->fetchOne("SELECT * FROM medication_administrations WHERE id = ?", [$dose2Id]);
assertCondition($dose2Record['reason_if_not_given'] === 'Patient was sleeping and refused medication', "MAR record preserved refusal reason");

// 5. Test MAR Timeline
$marTimeline = $marService->getAdmissionMAR($admissionId);
assertCondition(count($marTimeline) === 2, "getAdmissionMAR returned full administration sheet for admission");

// 6. Test Notification Service: Critical Lab Result
$testReqId = rand(10000, 99999);
$labNotif = $notifService->notifyCriticalLabResult($testReqId, 1, 'Potassium (Serum) #' . $testReqId, '6.8 mmol/L', 'Critical High');
assertCondition($labNotif['status'] === 'SENT', "Critical Lab Alert successfully dispatched to attending physician");
$notifId = $labNotif['notification_id'];

// 7. Test Notification Deduplication (same event within 1 hour)
$dupNotif = $notifService->notifyCriticalLabResult($testReqId, 1, 'Potassium (Serum) #' . $testReqId, '6.8 mmol/L', 'Critical High');
assertCondition($dupNotif['status'] === 'DUPLICATE_SKIPPED', "Deduplication: Duplicate critical notification prevented");

// 8. Test Notification Feed and Mark Read
$doctorUserId = 2;
$feed = $notifService->getUserNotifications($doctorUserId, true);
assertCondition(is_array($feed), "Physician notifications feed retrieved");

$markRead = $notifService->markAsRead($notifId, $doctorUserId);
assertCondition($markRead === true, "Notification marked as read");

$readStatus = (int)$db->fetchColumn("SELECT is_read FROM notifications WHERE id = ?", [$notifId]);
assertCondition($readStatus === 1, "Notification state updated to is_read = 1 in database");

echo "\nMAR & Notifications Test Summary: Passed: {$testsPassed} | Failed: {$testsFailed}\n";
exit($testsFailed > 0 ? 1 : 0);
