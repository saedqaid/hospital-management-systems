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
use App\Services\AccountingService;

echo "=====================================================\n";
echo "📊 RUNNING PHASE 1 BALANCED ACCOUNTING & GL TESTS\n";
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

$accService = new AccountingService();

// 1. Test Balanced Manual Double-Entry Journal
$balancedLines = [
    ['account_code' => '1010', 'debit' => 250.00, 'credit' => 0.00, 'description' => 'Cash received'],
    ['account_code' => '4020', 'debit' => 0.00, 'credit' => 250.00, 'description' => 'Laboratory test revenue']
];
$je = $accService->createJournalEntry('ManualReceipt', 999, 'Laboratory Service Cash Receipt', $balancedLines, 1);
assertCondition(!empty($je['entry_id']) && !empty($je['entry_number']), "Balanced Journal Entry created (#{$je['entry_number']})");
assertCondition($je['total_debit'] === 250.00 && $je['total_credit'] === 250.00, "Strict Double-Entry Balance: Debit (250) == Credit (250)");

// Verify lines in database
$savedLines = $db->fetchAll("SELECT * FROM journal_entry_lines WHERE journal_entry_id = ?", [$je['entry_id']]);
assertCondition(count($savedLines) === 2, "Exactly 2 balancing journal entry lines stored");

// 2. Test Rejection of Unbalanced Journal Entry
$unbalancedLines = [
    ['account_code' => '1010', 'debit' => 300.00, 'credit' => 0.00],
    ['account_code' => '4010', 'debit' => 0.00, 'credit' => 250.00] // Off by 50!
];
$unbalancedRejected = false;
try {
    $accService->createJournalEntry('TestInvalid', 1, 'Unbalanced Entry', $unbalancedLines);
} catch (\Exception $e) {
    $unbalancedRejected = true;
}
assertCondition($unbalancedRejected === true, "Safety Rule: Unbalanced Journal Entry rejected with Exception (Debit != Credit)");

// 3. Test Auto-Posting Invoice Payment to General Ledger
// Pick or create test invoice
$invoice = $db->fetchOne("SELECT id, total_amount, invoice_number FROM invoices LIMIT 1");
$postResult = $accService->postInvoicePayment((int)$invoice['id'], 150.00, 'Cash', 1);
assertCondition(!empty($postResult['entry_id']), "Invoice payment auto-posted to General Ledger (#{$postResult['entry_number']})");
assertCondition($postResult['total_debit'] === 150.00 && $postResult['total_credit'] === 150.00, "Payment GL Entry perfectly balanced: Debit ({$postResult['total_debit']}) == Credit ({$postResult['total_credit']})");

echo "\nAccounting Test Summary: Passed: {$testsPassed} | Failed: {$testsFailed}\n";
exit($testsFailed > 0 ? 1 : 0);
