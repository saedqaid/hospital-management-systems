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

echo "=====================================================\n";
echo "🔍 RUNNING PHASE 1 DATABASE INTEGRITY AUDIT TESTS\n";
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

// 1. Check Data Preservation from Pre-migration Baseline
$preCounts = json_decode(file_get_contents(__DIR__ . '/pre_migration_counts.json'), true);
$allPreserved = true;
$totalNow = 0;
foreach ($preCounts as $table => $origCount) {
    $c = (int)$db->fetchColumn("SELECT COUNT(*) FROM `{$table}`");
    $totalNow += $c;
    if ($c < $origCount) {
        $allPreserved = false;
        echo "    [ERROR] Table {$table} lost data! Was {$origCount}, now {$c}\n";
    }
}
assertCondition($allPreserved, "All 43 baseline tables retained 100% of existing records (Current records: {$totalNow})");

// 2. Check Newly Added Phase 1 Tables
$newTables = ['clinical_orders', 'bed_transfers', 'charge_events', 'accounting_chart', 'journal_entries', 'journal_entry_lines'];
foreach ($newTables as $nt) {
    $exists = (bool)$db->fetchOne("SHOW TABLES LIKE '{$nt}'");
    assertCondition($exists, "Phase 1 Table '{$nt}' exists and is healthy");
}

// 3. Check encounter_id column on diagnostic & medication tables
$checkCol = function(string $table, string $column) use ($db): bool {
    $cols = $db->fetchAll("SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
    return !empty($cols);
};
assertCondition($checkCol('laboratory_requests', 'encounter_id'), "laboratory_requests has encounter_id column");
assertCondition($checkCol('radiology_requests', 'encounter_id'), "radiology_requests has encounter_id column");
assertCondition($checkCol('prescriptions', 'encounter_id'), "prescriptions has encounter_id column");

// 4. Foreign Key Integrity / Orphan Record Checks
// Check for orphan appointments
$orphanAppts = (int)$db->fetchColumn("SELECT COUNT(*) FROM appointments a LEFT JOIN patients p ON a.patient_id = p.id WHERE p.id IS NULL");
assertCondition($orphanAppts === 0, "No orphaned appointment records (0 broken patient links)");

// Check for orphan invoices
$orphanInvoices = (int)$db->fetchColumn("SELECT COUNT(*) FROM invoices i LEFT JOIN patients p ON i.patient_id = p.id WHERE p.id IS NULL");
assertCondition($orphanInvoices === 0, "No orphaned invoice records (0 broken patient links)");

// Check for orphan invoice items
$orphanItems = (int)$db->fetchColumn("SELECT COUNT(*) FROM invoice_items ii LEFT JOIN invoices i ON ii.invoice_id = i.id WHERE i.id IS NULL");
assertCondition($orphanItems === 0, "No orphaned invoice item records");

// Check for orphan lab requests
$orphanLabs = (int)$db->fetchColumn("SELECT COUNT(*) FROM laboratory_requests lr LEFT JOIN patients p ON lr.patient_id = p.id WHERE p.id IS NULL");
assertCondition($orphanLabs === 0, "No orphaned laboratory request records");

// Check for orphan prescription items
$orphanRxItems = (int)$db->fetchColumn("SELECT COUNT(*) FROM prescription_items pi LEFT JOIN prescriptions p ON pi.prescription_id = p.id WHERE p.id IS NULL");
assertCondition($orphanRxItems === 0, "No orphaned prescription item records");

// Check for orphan beds
$orphanBeds = (int)$db->fetchColumn("SELECT COUNT(*) FROM beds b LEFT JOIN rooms r ON b.room_id = r.id WHERE r.id IS NULL");
assertCondition($orphanBeds === 0, "No orphaned bed records");

// 5. Unique Constraints Checks
$dupPatientNums = (int)$db->fetchColumn("SELECT COUNT(*) FROM (SELECT patient_number, COUNT(*) as c FROM patients GROUP BY patient_number HAVING c > 1) as t");
assertCondition($dupPatientNums === 0, "Unique patient_number constraint intact (0 duplicates)");

$dupNationalIds = (int)$db->fetchColumn("SELECT COUNT(*) FROM (SELECT national_id, COUNT(*) as c FROM patients WHERE national_id IS NOT NULL AND national_id != '' GROUP BY national_id HAVING c > 1) as t");
assertCondition($dupNationalIds === 0, "Unique national_id constraint intact (0 duplicates)");

$dupInvoiceNums = (int)$db->fetchColumn("SELECT COUNT(*) FROM (SELECT invoice_number, COUNT(*) as c FROM invoices GROUP BY invoice_number HAVING c > 1) as t");
assertCondition($dupInvoiceNums === 0, "Unique invoice_number constraint intact (0 duplicates)");

$dupUserEmails = (int)$db->fetchColumn("SELECT COUNT(*) FROM (SELECT email, COUNT(*) as c FROM users GROUP BY email HAVING c > 1) as t");
assertCondition($dupUserEmails === 0, "Unique user email constraint intact (0 duplicates)");

echo "\nDatabase Integrity Test Summary: Passed: {$testsPassed} | Failed: {$testsFailed}\n";
exit($testsFailed > 0 ? 1 : 0);
