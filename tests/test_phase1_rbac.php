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

use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;

Session::start();

echo "=====================================================\n";
echo "🔐 RUNNING PHASE 1 RBAC & PERMISSION TESTS\n";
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

// 1. Unauthenticated test
Session::destroy();
assertCondition(Auth::can('patients.view') === false, "Unauthenticated user denied all permissions");
assertCondition(Auth::hasRole('admin') === false, "Unauthenticated user has no role");

// Helper to simulate user login
function simulateUser(int $userId): void {
    $db = Database::getInstance();
    $u = $db->fetchOne("SELECT u.*, r.name as role_name, r.display_name as role_display FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?", [$userId]);
    Session::set('user_id', $u['id']);
    Session::set('user_email', $u['email']);
    Session::set('user_role', $u['role_name']);
    Session::set('user_role_id', (int)$u['role_id']);
    Session::set('user_role_display', $u['role_display']);
    
    $perms = $db->fetchAll(
        "SELECT p.slug FROM role_permissions rp JOIN permissions p ON rp.permission_id = p.id WHERE rp.role_id = ?",
        [(int)$u['role_id']]
    );
    Session::set('user_permissions', array_column($perms, 'slug'));
}

// 2. Doctor Role Tests (User ID 2)
simulateUser(2);
assertCondition(Auth::role() === 'doctor', "User 2 logged in as Doctor");
assertCondition(Auth::can('encounters.create') === true, "Doctor can create encounters");
assertCondition(Auth::can('laboratory.order') === true, "Doctor can order lab tests");
assertCondition(Auth::can('radiology.order') === true, "Doctor can order radiology tests");
assertCondition(Auth::can('pharmacy.prescribe') === true, "Doctor can prescribe medication");
assertCondition(Auth::can('admission.create') === true, "Doctor can admit patients");
assertCondition(Auth::can('users.manage') === false, "Doctor CANNOT manage users (Deny)");
assertCondition(Auth::can('laboratory.result.enter') === false, "Doctor CANNOT enter lab results (Cross-department Deny)");
assertCondition(Auth::can('pharmacy.dispense') === false, "Doctor CANNOT dispense medication (Cross-role Deny)");

// 3. Lab Staff Role Tests (User ID 7)
simulateUser(7);
assertCondition(Auth::role() === 'lab_staff', "User 7 logged in as Lab Staff");
assertCondition(Auth::can('laboratory.view') === true, "Lab staff can view laboratory");
assertCondition(Auth::can('laboratory.result.enter') === true, "Lab staff can enter results");
assertCondition(Auth::can('laboratory.result.verify') === true, "Lab staff can verify results");
assertCondition(Auth::can('radiology.report.create') === false, "Lab staff CANNOT write radiology reports (Cross-department Deny)");
assertCondition(Auth::can('pharmacy.dispense') === false, "Lab staff CANNOT dispense medication");
assertCondition(Auth::can('encounters.create') === false, "Lab staff CANNOT start encounters");

// 4. Pharmacist Role Tests (User ID 8)
simulateUser(8);
assertCondition(Auth::role() === 'pharmacist', "User 8 logged in as Pharmacist");
assertCondition(Auth::can('pharmacy.view') === true, "Pharmacist can view pharmacy");
assertCondition(Auth::can('pharmacy.dispense') === true, "Pharmacist can dispense medication");
assertCondition(Auth::can('pharmacy.stock.adjust') === true, "Pharmacist can adjust stock");
assertCondition(Auth::can('laboratory.result.enter') === false, "Pharmacist CANNOT enter lab results");
assertCondition(Auth::can('surgery.schedule') === false, "Pharmacist CANNOT schedule surgeries");

// 5. Receptionist Role Tests (User ID 9)
simulateUser(9);
assertCondition(Auth::role() === 'receptionist', "User 9 logged in as Receptionist");
assertCondition(Auth::can('patients.create') === true, "Receptionist can register patients");
assertCondition(Auth::can('appointments.create') === true, "Receptionist can book appointments");
assertCondition(Auth::can('queue.manage') === true, "Receptionist can manage queues");
assertCondition(Auth::can('laboratory.result.enter') === false, "Receptionist CANNOT enter lab results");
assertCondition(Auth::can('pharmacy.prescribe') === false, "Receptionist CANNOT prescribe medicine");
assertCondition(Auth::can('users.manage') === false, "Receptionist CANNOT manage users");

// 6. Admin Role Tests (User ID 1)
simulateUser(1);
assertCondition(Auth::role() === 'admin', "User 1 logged in as Admin");
assertCondition(Auth::can('users.manage') === true, "Admin can manage users");
assertCondition(Auth::can('roles.manage') === true, "Admin can manage roles");
assertCondition(Auth::can('audit.view') === true, "Admin can view audit logs");
assertCondition(Auth::can('billing.create') === true, "Admin can create billing");
assertCondition(Auth::can('emergency.treat') === false, "Admin CANNOT treat emergency patients clinically");

// 7. Backward Compatibility Check (hasRole)
assertCondition(Auth::hasRole('admin') === true, "Auth::hasRole('admin') compatibility check passes");
assertCondition(Auth::hasRole(['doctor', 'admin']) === true, "Auth::hasRole array compatibility check passes");
assertCondition(Auth::hasRole('pharmacist') === false, "Auth::hasRole rejects non-matching role");

// 8. Super Admin Wildcard Check
Session::set('user_role', 'super_admin');
Session::set('user_permissions', []);
assertCondition(Auth::can('any.arbitrary.super.action') === true, "Super Admin has universal bypass for all permissions");

echo "\nRBAC Test Summary: Passed: {$testsPassed} | Failed: {$testsFailed}\n";
exit($testsFailed > 0 ? 1 : 0);
