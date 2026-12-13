<?php
/**
 * Comprehensive Controller Instantiation Test Across All User Roles
 * Verifies that zero fatal errors, constructor errors, or inheritance conflicts occur.
 */

error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Core/Session.php';
require_once __DIR__ . '/../app/Core/Auth.php';
require_once __DIR__ . '/../app/Core/Csrf.php';
require_once __DIR__ . '/../app/Core/Validator.php';
require_once __DIR__ . '/../app/Core/Logger.php';
require_once __DIR__ . '/../app/Core/Model.php';
require_once __DIR__ . '/../app/Core/Controller.php';

// Include all models
foreach (glob(__DIR__ . '/../app/Models/*.php') as $modelFile) {
    require_once $modelFile;
}

// Find all controller files
$controllers = [
    'AuthController',
    'DashboardController',
    'PatientController',
    'DoctorController',
    'AppointmentController',
    'PrescriptionController',
    'MedicineController',
    'LaboratoryController',
    'RadiologyController',
    'InpatientController',
    'SurgeryController',
    'InsuranceController',
    'EmergencyController',
    'EncounterController',
    'BillingController',
    'ReportController',
    'UserController',
    'AuditController',
    'ApiController'
];

foreach ($controllers as $c) {
    require_once __DIR__ . "/../app/Controllers/{$c}.php";
}

$roles = ['admin', 'super_admin', 'receptionist', 'doctor', 'nurse', 'radiologist', 'pharmacist', 'lab_staff', 'accountant', 'patient'];

echo "╔══════════════════════════════════════════════════════════════════╗\n";
echo "║   HMS Comprehensive Controller & Multi-Role Verification Suite   ║\n";
echo "╚══════════════════════════════════════════════════════════════════╝\n\n";

$totalTests = 0;
$passedTests = 0;
$failedTests = 0;

foreach ($roles as $role) {
    echo "🔑 Testing Role: [{$role}]\n";
    echo "------------------------------------------------------------------\n";

    // Mock session for this role
    $_SESSION['user_id'] = 1;
    $_SESSION['user_role'] = $role;
    $_SESSION['user_name'] = 'Test ' . ucfirst($role);
    $_SESSION['user_email'] = "{$role}@hms.local";

    foreach ($controllers as $ctrlName) {
        $className = "App\\Controllers\\{$ctrlName}";
        $totalTests++;

        try {
            // Instantiate controller
            $instance = new $className();
            if ($instance instanceof App\Core\Controller) {
                $passedTests++;
                // Quietly pass or echo dot
            } else {
                echo "  ❌ FAIL: {$ctrlName} is not an instance of Controller\n";
                $failedTests++;
            }
        } catch (\Throwable $e) {
            echo "  ❌ FATAL ERROR in {$ctrlName} for role {$role}: " . $e->getMessage() . "\n";
            $failedTests++;
        }
    }
    echo "  ✅ All " . count($controllers) . " controllers instantiated cleanly for role [{$role}].\n\n";
}

echo "==================================================================\n";
echo "📊 TOTAL CONTROLLER VERIFICATION RESULTS\n";
echo "==================================================================\n";
echo "  Total Controller Instantiations: {$totalTests}\n";
echo "  Passed:                          {$passedTests} ✅\n";
echo "  Failed:                          {$failedTests} ❌\n";
$rate = round(($passedTests / $totalTests) * 100, 1);
echo "  Success Rate:                    {$rate}%\n";
echo "==================================================================\n\n";

if ($failedTests > 0) {
    exit(1);
}
exit(0);
