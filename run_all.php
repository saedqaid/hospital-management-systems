<?php
/**
 * HMS - All-in-one: Start MySQL, Reset DB, Run Tests
 * This script handles everything in a single PHP process.
 */

echo "╔══════════════════════════════════════════════╗\n";
echo "║   HMS - Complete Setup & Test Runner         ║\n";
echo "╚══════════════════════════════════════════════╝\n\n";

// Step 1: Check MySQL
echo "📡 Step 1: Checking MySQL...\n";
$maxRetries = 3;
$connected = false;

for ($retry = 0; $retry < $maxRetries; $retry++) {
    try {
        $pdo = new PDO('mysql:host=127.0.0.1;port=3306;charset=utf8mb4', 'root', '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5
        ]);
        $connected = true;
        echo "  ✅ MySQL is running\n";
        break;
    } catch (PDOException $e) {
        echo "  ⏳ MySQL not ready, starting... (attempt " . ($retry + 1) . ")\n";
        if (PHP_OS_FAMILY === 'Windows') {
            exec('taskkill /F /IM mysqld.exe 2>NUL');
            sleep(2);
            $pidFile = 'C:\\xampp\\mysql\\data\\mysql.pid';
            if (file_exists($pidFile)) @unlink($pidFile);
            pclose(popen('start /B "" "C:\\xampp\\mysql\\bin\\mysqld.exe" --defaults-file="C:\\xampp\\mysql\\bin\\my.ini" --standalone --skip-grant-tables 2>NUL', 'r'));
            sleep(15);
        }
    }
}

if (!$connected) {
    echo "  ❌ Cannot connect to MySQL. Please start XAMPP MySQL manually.\n";
    exit(1);
}

// Step 2: Reset Database
echo "\n📦 Step 2: Resetting database...\n";
try {
    $pdo->exec("DROP DATABASE IF EXISTS `hms_db`");
    echo "  ✅ Database dropped\n";
    $pdo->exec("CREATE DATABASE `hms_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "  ✅ Database created\n";

    $pdo->exec("USE `hms_db`");

    // Load schema
    $schemaPath = __DIR__ . '/database/schema.sql';
    $schemaSql = file_get_contents($schemaPath);
    // Remove CREATE/USE DATABASE statements (we already created it)
    $schemaSql = preg_replace('/CREATE DATABASE.*?;/s', '', $schemaSql);
    $schemaSql = preg_replace('/USE `hms_db`;/', '', $schemaSql);
    $pdo->exec($schemaSql);
    echo "  ✅ Schema loaded\n";

    // Load seed
    $seedPath = __DIR__ . '/database/seed.sql';
    $seedSql = file_get_contents($seedPath);
    $seedSql = preg_replace('/USE `hms_db`;/', '', $seedSql);
    $pdo->exec($seedSql);
    echo "  ✅ Seed data loaded\n";

    // Verify tables
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "  📊 Tables created: " . count($tables) . " (" . implode(', ', $tables) . ")\n";

} catch (PDOException $e) {
    echo "  ❌ DB Error: " . $e->getMessage() . "\n";
    exit(1);
}

// Step 3: Run Tests
echo "\n🧪 Step 3: Running Tests...\n";
echo str_repeat('=', 50) . "\n";

$passed = 0;
$failed = 0;
$results = [];

function test(string $name, callable $fn): void {
    global $passed, $failed, $results;
    try {
        $fn();
        $passed++;
        $results[] = ['name' => $name, 'status' => 'PASS'];
        echo "  ✅ {$name}\n";
    } catch (Throwable $e) {
        $failed++;
        $results[] = ['name' => $name, 'status' => 'FAIL', 'error' => $e->getMessage()];
        echo "  ❌ {$name}: {$e->getMessage()}\n";
    }
}

// Use the same $pdo connection for all tests
$db = $pdo;

echo "\n📋 Schema Tests\n" . str_repeat('-', 40) . "\n";
$requiredTables = ['roles','users','departments','doctors','patients','appointments',
    'prescriptions','prescription_items','medicines','laboratory_tests',
    'laboratory_requests','laboratory_results','invoices','invoice_items','audit_logs'];
foreach ($requiredTables as $tbl) {
    test("Table '{$tbl}' exists", function() use ($db, $tbl) {
        $r = $db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='hms_db' AND table_name='{$tbl}'")->fetchColumn();
        if ($r != 1) throw new RuntimeException("Missing");
    });
}

echo "\n🌱 Seed Data Tests\n" . str_repeat('-', 40) . "\n";
$seedChecks = ['users' => 9, 'roles' => 6, 'doctors' => 3, 'patients' => 5, 'medicines' => 15, 'departments' => 7, 'appointments' => 7];
foreach ($seedChecks as $table => $expected) {
    test("{$table} has {$expected} records", function() use ($db, $table, $expected) {
        $c = $db->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
        if ((int)$c !== $expected) throw new RuntimeException("Got {$c}");
    });
}

echo "\n🔐 Auth Tests\n" . str_repeat('-', 40) . "\n";
$pwTests = ['admin@hms.local' => 'Admin@123', 'doctor1@hms.local' => 'Doctor@123', 'patient1@hms.local' => 'Patient@123', 'lab@hms.local' => 'Lab@123', 'pharma@hms.local' => 'Pharma@123', 'recept@hms.local' => 'Recept@123'];
foreach ($pwTests as $email => $pw) {
    test("Password OK: {$email}", function() use ($db, $email, $pw) {
        $hash = $db->query("SELECT password_hash FROM users WHERE email='{$email}'")->fetchColumn();
        if (!$hash) throw new RuntimeException("User not found");
        if (!password_verify($pw, $hash)) throw new RuntimeException("Hash mismatch");
    });
}

echo "\n🔗 FK Integrity Tests\n" . str_repeat('-', 40) . "\n";
test("Doctors → Users FK valid", function() use ($db) {
    $c = $db->query("SELECT COUNT(*) FROM doctors d LEFT JOIN users u ON d.user_id=u.id WHERE u.id IS NULL")->fetchColumn();
    if ($c != 0) throw new RuntimeException("{$c} orphans");
});
test("Patients → Users FK valid", function() use ($db) {
    $c = $db->query("SELECT COUNT(*) FROM patients p LEFT JOIN users u ON p.user_id=u.id WHERE p.user_id IS NOT NULL AND u.id IS NULL")->fetchColumn();
    if ($c != 0) throw new RuntimeException("{$c} orphans");
});
test("Appointments → Patients/Doctors FK valid", function() use ($db) {
    $c = $db->query("SELECT COUNT(*) FROM appointments a LEFT JOIN patients p ON a.patient_id=p.id LEFT JOIN doctors d ON a.doctor_id=d.id WHERE p.id IS NULL OR d.id IS NULL")->fetchColumn();
    if ($c != 0) throw new RuntimeException("{$c} orphans");
});

echo "\n📁 File Tests\n" . str_repeat('-', 40) . "\n";
$files = ['index.php','config/config.php','config/database.php','database/schema.sql','database/seed.sql',
    'app/Core/Database.php','app/Core/Router.php','app/Core/Controller.php','app/Core/Model.php',
    'app/Core/Session.php','app/Core/Auth.php','app/Core/Csrf.php','app/Core/Validator.php','app/Core/Logger.php',
    'app/Controllers/AuthController.php','app/Controllers/DashboardController.php',
    'app/Controllers/PatientController.php','app/Controllers/DoctorController.php',
    'app/Controllers/AppointmentController.php','app/Controllers/PrescriptionController.php',
    'app/Controllers/MedicineController.php','app/Controllers/LaboratoryController.php',
    'app/Controllers/BillingController.php','app/Controllers/ReportController.php',
    'app/Controllers/UserController.php','views/layouts/app.php','views/auth/login.php',
    'views/dashboard/index.php','views/patients/index.php','views/doctors/index.php',
    'views/appointments/index.php','views/medicines/index.php','views/laboratory/index.php',
    'views/billing/index.php','views/reports/index.php','views/users/index.php',
    'assets/css/style.css','.htaccess'];
foreach ($files as $f) {
    test("File: {$f}", function() use ($f) {
        if (!file_exists(__DIR__ . '/' . $f)) throw new RuntimeException("Missing");
    });
}

// Summary
echo "\n" . str_repeat('═', 50) . "\n";
echo "📊 FINAL RESULTS\n";
echo str_repeat('═', 50) . "\n";
$total = $passed + $failed;
$rate = $total > 0 ? round($passed / $total * 100, 1) : 0;
echo "  Total:  {$total}\n";
echo "  Passed: {$passed} ✅\n";
echo "  Failed: {$failed} ❌\n";
echo "  Rate:   {$rate}%\n";
echo str_repeat('═', 50) . "\n";

// Save results
$report = ['timestamp' => date('Y-m-d H:i:s'), 'total' => $total, 'passed' => $passed, 'failed' => $failed, 'rate' => $rate, 'results' => $results];
file_put_contents(__DIR__ . '/tests/test_results.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo "\n📄 Results saved to tests/test_results.json\n";
exit($failed > 0 ? 1 : 0);
