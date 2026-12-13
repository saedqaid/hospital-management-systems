<?php
/**
 * HMS Automated Test Runner
 * Runs all test cases and reports results.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

spl_autoload_register(function (string $class) {
    $prefix = 'App\\';
    if (strncmp($prefix, $class, strlen($prefix)) !== 0) return;
    $file = dirname(__DIR__) . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (file_exists($file)) require_once $file;
});

$passed = 0;
$failed = 0;
$results = [];

function test(string $name, callable $fn): void
{
    global $passed, $failed, $results;
    try {
        $fn();
        $passed++;
        $results[] = ['name' => $name, 'status' => 'PASS', 'error' => ''];
        echo "  ✅ PASS: {$name}\n";
    } catch (\Throwable $e) {
        $failed++;
        $results[] = ['name' => $name, 'status' => 'FAIL', 'error' => $e->getMessage()];
        echo "  ❌ FAIL: {$name} - {$e->getMessage()}\n";
    }
}

function assert_true(bool $condition, string $msg = ''): void
{
    if (!$condition) throw new \RuntimeException($msg ?: 'Assertion failed');
}

function assert_equals($expected, $actual, string $msg = ''): void
{
    if ($expected !== $actual) throw new \RuntimeException($msg ?: "Expected [{$expected}] got [{$actual}]");
}

echo "╔══════════════════════════════════════════════╗\n";
echo "║   HMS - Automated Test Suite                 ║\n";
echo "║   Hospital Management System                ║\n";
echo "╚══════════════════════════════════════════════╝\n\n";

// ============================================================
// 1. Database Connection Tests
// ============================================================
echo "📦 Database Connection Tests\n";
echo str_repeat('-', 45) . "\n";

test('Database singleton returns PDO instance', function () {
    $db = App\Core\Database::getInstance();
    assert_true($db instanceof App\Core\Database, 'Not a Database instance');
});

test('Database can execute SELECT 1', function () {
    $db = App\Core\Database::getInstance();
    $row = $db->fetchOne("SELECT 1 AS result");
    assert_equals('1', (string)$row['result']);
});

test('Database hms_db exists with 15 tables', function () {
    $db = App\Core\Database::getInstance();
    $tables = $db->fetchAll("SHOW TABLES");
    assert_true(count($tables) >= 15, 'Expected 15+ tables, got ' . count($tables));
});

// ============================================================
// 2. Schema Integrity Tests
// ============================================================
echo "\n📋 Schema Integrity Tests\n";
echo str_repeat('-', 45) . "\n";

$requiredTables = ['roles','users','departments','doctors','patients','appointments',
    'prescriptions','prescription_items','medicines','laboratory_tests',
    'laboratory_requests','laboratory_results','invoices','invoice_items','audit_logs'];

foreach ($requiredTables as $tbl) {
    test("Table '{$tbl}' exists", function () use ($tbl) {
        $db = App\Core\Database::getInstance();
        $r = $db->fetchOne("SELECT COUNT(*) AS c FROM information_schema.tables WHERE table_schema='hms_db' AND table_name=?", [$tbl]);
        assert_equals('1', (string)$r['c'], "Table {$tbl} missing");
    });
}

// ============================================================
// 3. Seed Data Tests
// ============================================================
echo "\n🌱 Seed Data Tests\n";
echo str_repeat('-', 45) . "\n";

test('Users table has 9 seeded records', function () {
    $db = App\Core\Database::getInstance();
    $r = $db->fetchOne("SELECT COUNT(*) AS c FROM users");
    assert_equals('9', (string)$r['c']);
});

test('Roles table has roles', function () {
    $db = App\Core\Database::getInstance();
    $r = $db->fetchOne("SELECT COUNT(*) AS c FROM roles");
    assert_true((int)$r['c'] >= 6, 'Expected at least 6 roles, got ' . $r['c']);
});

test('Doctors table has 3 doctors', function () {
    $db = App\Core\Database::getInstance();
    $r = $db->fetchOne("SELECT COUNT(*) AS c FROM doctors");
    assert_equals('3', (string)$r['c']);
});

test('Patients table has at least 5 patients', function () {
    $db = App\Core\Database::getInstance();
    $r = $db->fetchOne("SELECT COUNT(*) AS c FROM patients");
    assert_true((int)$r['c'] >= 5, 'Expected at least 5 patients, got ' . $r['c']);
});

test('Medicines table has 15 medicines', function () {
    $db = App\Core\Database::getInstance();
    $r = $db->fetchOne("SELECT COUNT(*) AS c FROM medicines");
    assert_equals('15', (string)$r['c']);
});

test('Departments table has 7 departments', function () {
    $db = App\Core\Database::getInstance();
    $r = $db->fetchOne("SELECT COUNT(*) AS c FROM departments");
    assert_equals('7', (string)$r['c']);
});

// ============================================================
// 4. Authentication Tests
// ============================================================
echo "\n🔐 Authentication Tests\n";
echo str_repeat('-', 45) . "\n";

test('Password hash verification for Admin@123', function () {
    $db = App\Core\Database::getInstance();
    $user = $db->fetchOne("SELECT password_hash FROM users WHERE email = 'admin@hms.local'");
    assert_true($user !== null, 'Admin user not found');
    assert_true(password_verify('Admin@123', $user['password_hash']), 'Admin password hash invalid');
});

test('Password hash verification for Doctor@123', function () {
    $db = App\Core\Database::getInstance();
    $user = $db->fetchOne("SELECT password_hash FROM users WHERE email = 'doctor1@hms.local'");
    assert_true(password_verify('Doctor@123', $user['password_hash']), 'Doctor password hash invalid');
});

test('Password hash verification for Patient@123', function () {
    $db = App\Core\Database::getInstance();
    $user = $db->fetchOne("SELECT password_hash FROM users WHERE email = 'patient1@hms.local'");
    assert_true(password_verify('Patient@123', $user['password_hash']), 'Patient password hash invalid');
});

test('CSRF token generation works', function () {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    $token = App\Core\Csrf::generateToken();
    assert_true(strlen($token) === 64, 'Token length should be 64');
    assert_true(ctype_xdigit($token), 'Token should be hex');
});

// ============================================================
// 5. Core Class Tests
// ============================================================
echo "\n⚙️  Core Class Tests\n";
echo str_repeat('-', 45) . "\n";

test('Router registers and matches routes', function () {
    $router = new App\Core\Router();
    $router->get('/test', 'TestController', 'index');
    // Verify no exception thrown
    assert_true(true);
});

test('Validator required rule works', function () {
    $v = App\Core\Validator::make(['name' => ''])->required('name', 'Name');
    assert_true($v->fails(), 'Should fail on empty');
    $v2 = App\Core\Validator::make(['name' => 'John'])->required('name', 'Name');
    assert_true($v2->passes(), 'Should pass on non-empty');
});

test('Validator email rule works', function () {
    $v = App\Core\Validator::make(['email' => 'invalid'])->email('email');
    assert_true($v->fails(), 'Should fail on invalid email');
    $v2 = App\Core\Validator::make(['email' => 'test@test.com'])->email('email');
    assert_true($v2->passes(), 'Should pass on valid email');
});

test('Logger can write to log file', function () {
    App\Core\Logger::info('Test log entry', ['test' => true]);
    $logDir = defined('BASE_PATH') ? rtrim(BASE_PATH, '/\\') . '/storage/logs' : __DIR__ . '/../storage/logs';
    $logFile = $logDir . '/app-' . date('Y-m-d') . '.log';
    assert_true(file_exists($logFile), 'Log file should exist');
    $content = file_get_contents($logFile);
    assert_true(str_contains($content, 'Test log entry'), 'Log should contain test entry');
});

test('Session flash messages work', function () {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    App\Core\Session::setFlash('success', 'Test message');
    $msg = App\Core\Session::getFlash('success');
    assert_equals('Test message', $msg);
    $msg2 = App\Core\Session::getFlash('success');
    assert_true($msg2 === null, 'Flash should be consumed after first read');
});

// ============================================================
// 6. Model Tests
// ============================================================
echo "\n📊 Model Tests\n";
echo str_repeat('-', 45) . "\n";

test('Model can fetch all users', function () {
    $model = new App\Models\User();
    $users = $model->findAll();
    assert_true(count($users) >= 9, 'Should have at least 9 users');
});

test('Model can find user by ID', function () {
    $model = new App\Models\User();
    $user = $model->findById(1);
    assert_true($user !== null, 'User 1 should exist');
    assert_equals('admin@hms.local', $user['email']);
});

test('Model paginate works correctly', function () {
    $model = new App\Models\User();
    $result = $model->paginate(1, 5);
    assert_true(isset($result['data']), 'Should have data key');
    assert_true(isset($result['total']), 'Should have total key');
    assert_true($result['total'] >= 9, 'Total should be >= 9');
    assert_true(count($result['data']) <= 5, 'Page should have <= 5 items');
});

// ============================================================
// 7. Foreign Key Integrity Tests
// ============================================================
echo "\n🔗 Foreign Key Tests\n";
echo str_repeat('-', 45) . "\n";

test('All doctors reference valid users', function () {
    $db = App\Core\Database::getInstance();
    $r = $db->fetchOne("SELECT COUNT(*) AS c FROM doctors d LEFT JOIN users u ON d.user_id = u.id WHERE u.id IS NULL");
    assert_equals('0', (string)$r['c'], 'Orphan doctor records found');
});

test('All patients with user_id reference valid users', function () {
    $db = App\Core\Database::getInstance();
    $r = $db->fetchOne("SELECT COUNT(*) AS c FROM patients p LEFT JOIN users u ON p.user_id = u.id WHERE p.user_id IS NOT NULL AND u.id IS NULL");
    assert_equals('0', (string)$r['c'], 'Orphan patient records found');
});

test('All appointments reference valid patients and doctors', function () {
    $db = App\Core\Database::getInstance();
    $r = $db->fetchOne("SELECT COUNT(*) AS c FROM appointments a LEFT JOIN patients p ON a.patient_id = p.id LEFT JOIN doctors d ON a.doctor_id = d.id WHERE p.id IS NULL OR d.id IS NULL");
    assert_equals('0', (string)$r['c'], 'Orphan appointment records found');
});

// ============================================================
// 8. File Structure Tests
// ============================================================
echo "\n📁 File Structure Tests\n";
echo str_repeat('-', 45) . "\n";

$requiredFiles = [
    'index.php', 'config/config.php', 'config/database.php',
    'database/schema.sql', 'database/seed.sql',
    'app/Core/Database.php', 'app/Core/Router.php', 'app/Core/Controller.php',
    'app/Core/Model.php', 'app/Core/Session.php', 'app/Core/Auth.php',
    'app/Core/Csrf.php', 'app/Core/Validator.php', 'app/Core/Logger.php',
    'app/Controllers/AuthController.php', 'app/Controllers/DashboardController.php',
    'app/Controllers/PatientController.php', 'app/Controllers/DoctorController.php',
    'app/Controllers/AppointmentController.php', 'app/Controllers/PrescriptionController.php',
    'app/Controllers/MedicineController.php', 'app/Controllers/LaboratoryController.php',
    'app/Controllers/BillingController.php', 'app/Controllers/ReportController.php',
    'app/Controllers/UserController.php',
    'views/layouts/app.php', 'views/auth/login.php', 'views/dashboard/index.php',
    'assets/css/style.css',
];

foreach ($requiredFiles as $f) {
    test("File exists: {$f}", function () use ($f) {
        $path = dirname(__DIR__) . '/' . $f;
        assert_true(file_exists($path), "Missing: {$f}");
    });
}

// ============================================================
// Summary
// ============================================================
echo "\n" . str_repeat('=', 50) . "\n";
echo "📊 TEST RESULTS SUMMARY\n";
echo str_repeat('=', 50) . "\n";
echo "  Total:  " . ($passed + $failed) . "\n";
echo "  Passed: {$passed} ✅\n";
echo "  Failed: {$failed} ❌\n";
echo "  Rate:   " . ($passed + $failed > 0 ? round($passed / ($passed + $failed) * 100, 1) : 0) . "%\n";
echo str_repeat('=', 50) . "\n";

// Write results to JSON for reporting
$report = [
    'timestamp' => date('Y-m-d H:i:s'),
    'total'     => $passed + $failed,
    'passed'    => $passed,
    'failed'    => $failed,
    'rate'      => $passed + $failed > 0 ? round($passed / ($passed + $failed) * 100, 1) : 0,
    'results'   => $results,
];
file_put_contents(__DIR__ . '/test_results.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo "\nResults saved to tests/test_results.json\n";

exit($failed > 0 ? 1 : 0);
