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
use App\Services\ClinicalOrderService;

echo "=====================================================\n";
echo "🏥 RUNNING PHASE 1 UNIFIED ENCOUNTER & CPOE TESTS\n";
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

$orderService = new ClinicalOrderService();

// 1. Create a clean test clinical encounter
$db->execute(
    "INSERT INTO clinical_encounters 
     (patient_id, doctor_id, encounter_type, chief_complaint, status, encounter_datetime)
     VALUES (1, 1, 'Outpatient', 'Automated CPOE Test Encounter', 'In-Progress', NOW())"
);
$encounterId = (int)$db->lastInsertId();
assertCondition($encounterId > 0, "Created Clinical Encounter #{$encounterId}");

// 2. Test Lab Order via CPOE
$labTest = $db->fetchOne("SELECT id, name FROM laboratory_tests WHERE status = 'Active' LIMIT 1");
$labOrder = $orderService->createLabOrder($encounterId, 1, 1, (int)$labTest['id'], 'Urgent', 'Routine lipid screening');
assertCondition(!empty($labOrder['order_id']) && !empty($labOrder['specific_id']), "CPOE Lab Order created (ID: {$labOrder['order_id']})");

// Verify laboratory_requests has encounter_id anchored
$labReq = $db->fetchOne("SELECT * FROM laboratory_requests WHERE id = ?", [$labOrder['specific_id']]);
assertCondition((int)$labReq['encounter_id'] === $encounterId, "laboratory_requests correctly anchored to encounter_id ({$encounterId})");
assertCondition($labReq['priority'] === 'Urgent', "laboratory_requests priority correctly set to 'Urgent'");

// 3. Test Radiology Order via CPOE
$radTest = $db->fetchOne("SELECT id, name FROM radiology_tests WHERE status = 'Active' LIMIT 1");
$radOrder = $orderService->createRadiologyOrder($encounterId, 1, 1, (int)$radTest['id'], 'Stat', 'Persistent chest pain');
assertCondition(!empty($radOrder['order_id']) && !empty($radOrder['specific_id']), "CPOE Radiology Order created (ID: {$radOrder['order_id']})");

// Verify radiology_requests has encounter_id anchored
$radReq = $db->fetchOne("SELECT * FROM radiology_requests WHERE id = ?", [$radOrder['specific_id']]);
assertCondition((int)$radReq['encounter_id'] === $encounterId, "radiology_requests correctly anchored to encounter_id ({$encounterId})");

// 4. Test Medication Order via CPOE
$med = $db->fetchOne("SELECT id, brand_name, generic_name FROM medicines WHERE status = 'Available' LIMIT 1");
$medOrder = $orderService->createMedicationOrder(
    $encounterId, 1, 1,
    [['medicine_id' => (int)$med['id'], 'dosage' => '500mg', 'frequency' => 'BID', 'duration' => '7 days', 'quantity' => 2, 'instructions' => 'After meals']],
    'Treating bacterial infection'
);
assertCondition(!empty($medOrder['order_id']) && !empty($medOrder['specific_id']), "CPOE Medication Order created (ID: {$medOrder['order_id']})");

// Verify prescriptions has encounter_id anchored
$prescription = $db->fetchOne("SELECT * FROM prescriptions WHERE id = ?", [$medOrder['specific_id']]);
assertCondition((int)$prescription['encounter_id'] === $encounterId, "prescriptions correctly anchored to encounter_id ({$encounterId})");

// 5. Test Generic Orders (Blood, Procedure, Nursing, Diet, Referral, Consultation)
$bloodOrder = $orderService->createGenericOrder($encounterId, 1, 1, ClinicalOrderService::TYPE_BLOOD, 'Order 2 units Packed RBCs', 'Urgent', 'Severe Anemia');
assertCondition($bloodOrder['type'] === 'BLOOD' && !empty($bloodOrder['order_number']), "CPOE Blood Order registered successfully");

$dietOrder = $orderService->createGenericOrder($encounterId, 1, 1, ClinicalOrderService::TYPE_DIET, 'Diabetic Low-Sodium Diet', 'Routine');
assertCondition($dietOrder['type'] === 'DIET', "CPOE Diet Order registered successfully");

$refOrder = $orderService->createGenericOrder($encounterId, 1, 1, ClinicalOrderService::TYPE_REFERRAL, 'Cardiology Referral for Echo', 'Routine');
assertCondition($refOrder['type'] === 'REFERRAL', "CPOE Referral Order registered successfully");

// 6. Test Lifecycle Status Synchronization
$syncSuccess = $orderService->updateOrderStatus($labOrder['order_id'], ClinicalOrderService::STATUS_RESULT_AVAILABLE);
assertCondition($syncSuccess === true, "CPOE Lab Order status updated to 'Result Available'");

$updatedLabReq = $db->fetchOne("SELECT status FROM laboratory_requests WHERE id = ?", [$labOrder['specific_id']]);
assertCondition($updatedLabReq['status'] === 'Completed', "Specialized laboratory_requests synchronized to 'Completed'");

// 7. Test getEncounterOrders returns all unified orders
$allOrders = $orderService->getEncounterOrders($encounterId);
assertCondition(count($allOrders) >= 6, "getEncounterOrders returned all registered clinical orders (" . count($allOrders) . " orders)");

echo "\nCPOE & Encounter Test Summary: Passed: {$testsPassed} | Failed: {$testsFailed}\n";
exit($testsFailed > 0 ? 1 : 0);
