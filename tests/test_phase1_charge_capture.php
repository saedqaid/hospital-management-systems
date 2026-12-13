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
use App\Services\ChargeCaptureService;

echo "=====================================================\n";
echo "💳 RUNNING PHASE 1 IDEMPOTENT CHARGE CAPTURE TESTS\n";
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

$chargeService = new ChargeCaptureService();

// 1. Setup a clean test patient & encounter
$db->execute("INSERT INTO clinical_encounters (patient_id, doctor_id, encounter_type, chief_complaint, status, encounter_datetime) VALUES (1, 1, 'Outpatient', 'Charge Test Encounter', 'Completed', NOW())");
$encounterId = (int)$db->lastInsertId();

// 2. Test Consultation Charge Capture
$encCharge = $chargeService->captureEncounterCharge($encounterId);
assertCondition($encCharge['status'] === 'CAPTURED', "First Consultation Charge successfully captured");
assertCondition($encCharge['amount'] > 0, "Consultation charge has valid non-zero amount ({$encCharge['amount']})");
$firstInvoiceId = $encCharge['invoice_id'];

// 3. Test IDEMPOTENCY: Calling captureEncounterCharge again for the same encounter MUST be skipped!
$dupCharge = $chargeService->captureEncounterCharge($encounterId);
assertCondition($dupCharge['status'] === 'ALREADY_CAPTURED', "Idempotency Confirmed: Duplicate Consultation Charge rejected/skipped");
assertCondition($dupCharge['invoice_id'] === $firstInvoiceId, "Idempotency returns existing invoice ID");

// Verify only 1 invoice item exists for this encounter
$itemCount = (int)$db->fetchColumn(
    "SELECT COUNT(*) FROM charge_events WHERE source_table = 'clinical_encounters' AND source_id = ? AND event_type = 'Consultation'",
    [$encounterId]
);
assertCondition($itemCount === 1, "Exactly one charge event recorded for encounter (0 duplicates)");

// 4. Test Lab Charge Capture & Idempotency
// Insert a test lab request
$db->execute("INSERT INTO laboratory_requests (patient_id, encounter_id, doctor_id, test_id, requested_date, status, created_at) VALUES (1, ?, 1, 1, CURDATE(), 'Completed', NOW())", [$encounterId]);
$labReqId = (int)$db->lastInsertId();

$labCharge1 = $chargeService->captureLabCharge($labReqId);
assertCondition($labCharge1['status'] === 'CAPTURED', "Lab Test Charge captured successfully");

$labCharge2 = $chargeService->captureLabCharge($labReqId);
assertCondition($labCharge2['status'] === 'ALREADY_CAPTURED', "Idempotency Confirmed: Duplicate Lab Test Charge skipped");

// 5. Test Radiology Charge Capture & Idempotency
$db->execute("INSERT INTO radiology_requests (patient_id, encounter_id, doctor_id, test_id, priority, requested_date, status, created_at) VALUES (1, ?, 1, 1, 'Routine', CURDATE(), 'Performed', NOW())", [$encounterId]);
$radReqId = (int)$db->lastInsertId();

$radCharge1 = $chargeService->captureRadiologyCharge($radReqId);
assertCondition($radCharge1['status'] === 'CAPTURED', "Radiology Study Charge captured successfully");

$radCharge2 = $chargeService->captureRadiologyCharge($radReqId);
assertCondition($radCharge2['status'] === 'ALREADY_CAPTURED', "Idempotency Confirmed: Duplicate Radiology Charge skipped");

// 6. Verify invoice totals
$invoice = $db->fetchOne("SELECT * FROM invoices WHERE id = ?", [$firstInvoiceId]);
assertCondition((float)$invoice['total_amount'] > 0, "Invoice #{$invoice['invoice_number']} total automatically updated ({$invoice['total_amount']})");
assertCondition(in_array($invoice['payment_status'], ['Unpaid', 'Partial'], true), "Active invoice payment status is open ('{$invoice['payment_status']}')");

echo "\nCharge Capture Test Summary: Passed: {$testsPassed} | Failed: {$testsFailed}\n";
exit($testsFailed > 0 ? 1 : 0);
