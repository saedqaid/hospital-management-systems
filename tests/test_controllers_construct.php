<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Core/Session.php';
require_once __DIR__ . '/../app/Core/Auth.php';
require_once __DIR__ . '/../app/Core/Csrf.php';
require_once __DIR__ . '/../app/Core/Model.php';
require_once __DIR__ . '/../app/Core/Controller.php';

// Mock logged-in user so requireAuth() passes
$_SESSION['user_id'] = 1;
$_SESSION['user_role'] = 'admin';

require_once __DIR__ . '/../app/Models/EmergencyVisit.php';
require_once __DIR__ . '/../app/Models/Surgery.php';
require_once __DIR__ . '/../app/Models/InsuranceClaim.php';
require_once __DIR__ . '/../app/Controllers/EmergencyController.php';
require_once __DIR__ . '/../app/Controllers/SurgeryController.php';
require_once __DIR__ . '/../app/Controllers/InsuranceController.php';
require_once __DIR__ . '/../app/Controllers/EncounterController.php';
require_once __DIR__ . '/../app/Controllers/AuditController.php';

echo "Testing controller instantiations...\n";

$er = new App\Controllers\EmergencyController();
echo "  ✅ EmergencyController constructed successfully!\n";

$surg = new App\Controllers\SurgeryController();
echo "  ✅ SurgeryController constructed successfully!\n";

$ins = new App\Controllers\InsuranceController();
echo "  ✅ InsuranceController constructed successfully!\n";

$enc = new App\Controllers\EncounterController();
echo "  ✅ EncounterController constructed successfully!\n";

$aud = new App\Controllers\AuditController();
echo "  ✅ AuditController constructed successfully!\n";

echo "All controllers instantiated with ZERO constructor errors!\n";
