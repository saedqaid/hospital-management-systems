<?php
/**
 * Master Phase 1 Test Runner
 * Orchestrates all architectural verification test suites
 */

$testSuites = [
    'RBAC & Granular Permissions'     => __DIR__ . '/test_phase1_rbac.php',
    'Database Integrity & Safety'     => __DIR__ . '/test_phase1_db_integrity.php',
    'Unified Encounter & CPOE Engine' => __DIR__ . '/test_phase1_cpoe_encounter.php',
    'Idempotent Charge Capture'       => __DIR__ . '/test_phase1_charge_capture.php',
    'ADT Bed Atomic Transactions'     => __DIR__ . '/test_phase1_adt_transactions.php',
    'MAR & Notifications Service'     => __DIR__ . '/test_phase1_mar_notifications.php',
    'Balanced Double-Entry Accounting'=> __DIR__ . '/test_phase1_accounting.php',
    'Clinical Journey Regression'     => __DIR__ . '/test_clinical_journey.php',
    'All Controllers All Roles'       => __DIR__ . '/test_all_controllers_all_roles.php',
    'Final Hardening Gate'            => __DIR__ . '/test_hardening_gate.php',
    'Phase 2A ICU Critical Care'      => __DIR__ . '/test_phase2a_icu.php',
    'Phase 2B Blood Bank & Transfusion' => __DIR__ . '/test_phase2b_blood_bank.php'
];

echo "====================================================================\n";
echo "🏥 ENTERPRISE HMS — PHASE 1 MASTER VERIFICATION SUITE\n";
echo "====================================================================\n\n";

$suiteResults = [];
$phpBin = 'C:\\xampp\\php\\php.exe';

foreach ($testSuites as $name => $path) {
    echo "▶️ Running Suite: {$name}...\n";
    $output = [];
    $returnCode = 0;
    exec("\"{$phpBin}\" \"{$path}\" 2>&1", $output, $returnCode);
    
    $status = ($returnCode === 0) ? 'PASS' : 'FAIL';
    $suiteResults[$name] = [
        'status' => $status,
        'code'   => $returnCode,
        'output' => implode("\n", array_slice($output, -10))
    ];
    
    if ($status === 'PASS') {
        echo "   ✅ PASSED\n";
    } else {
        echo "   ❌ FAILED (Code: {$returnCode})\n";
        echo "   Last output: " . end($output) . "\n";
    }
    echo "\n";
}

echo "====================================================================\n";
echo "📊 PHASE 1 MASTER TEST SUMMARY\n";
echo "====================================================================\n";
$totalSuites = count($suiteResults);
$passedSuites = count(array_filter($suiteResults, fn($r) => $r['status'] === 'PASS'));

foreach ($suiteResults as $name => $res) {
    printf("%-36s : %s\n", $name, $res['status'] === 'PASS' ? '✅ PASS' : '❌ FAIL');
}

echo "\nTotal Suites: {$totalSuites} | Passed: {$passedSuites} | Failed: " . ($totalSuites - $passedSuites) . "\n";
echo "Master Success Rate: " . round(($passedSuites / $totalSuites) * 100, 1) . "%\n";
echo "====================================================================\n";

exit($passedSuites === $totalSuites ? 0 : 1);
