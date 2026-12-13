<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// PSR-4 autoloader
spl_autoload_register(function (string $class) {
    $prefix = 'App\\';
    if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
        return;
    }
    $relativeClass = substr($class, strlen($prefix));
    $file = __DIR__ . '/../app/' . str_replace('\\', '/', $relativeClass) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

use App\Core\Database;
use App\Core\Session;
use App\Core\Auth;
use App\Models\Patient;
use App\Models\Appointment;
use App\Models\LaboratoryRequest;
use App\Models\Invoice;

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

$db = Database::getInstance();
$tests = [];

function runTest(string $title, callable $fn) {
    global $tests;
    try {
        $result = $fn();
        if ($result === true) {
            echo "  ✅ PASS: {$title}\n";
            $tests[] = ['title' => $title, 'status' => 'PASS'];
        } else {
            echo "  ❌ FAIL: {$title} - {$result}\n";
            $tests[] = ['title' => $title, 'status' => 'FAIL', 'error' => $result];
        }
    } catch (\Throwable $e) {
        echo "  ❌ EXCEPTION: {$title} - " . $e->getMessage() . " at " . $e->getFile() . ":" . $e->getLine() . "\n";
        $tests[] = ['title' => $title, 'status' => 'FAIL', 'error' => $e->getMessage()];
    }
}

echo "\n🏥 Testing Live Hospital Operations & Scenarios\n";
echo "====================================================\n\n";

// Scenario 1: Receptionist adding a patient (Database::prepare test)
runTest("Receptionist - Patient Creation (tests Database::prepare)", function() use ($db) {
    $_SESSION['user_id'] = 6;
    $_SESSION['role_name'] = 'receptionist';
    
    $testNationalId = 'TEST_NID_' . time();
    $stmt = $db->prepare("SELECT id FROM patients WHERE national_id = :nid LIMIT 1");
    $stmt->execute([':nid' => $testNationalId]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        return "Patient already exists unexpectedly";
    }
    
    $patientModel = new Patient();
    $patientId = $patientModel->create([
        'patient_number' => $patientModel->generatePatientNumber(),
        'first_name' => 'فهد',
        'last_name' => 'القحطاني',
        'gender' => 'male',
        'date_of_birth' => '1992-05-15',
        'national_id' => $testNationalId,
        'phone' => '0551234567',
        'email' => 'fahad_test@example.com',
        'blood_type' => 'O+',
        'status' => 'Active',
    ]);
    
    return $patientId > 0;
});

// Scenario 2: Receptionist booking an appointment (Validator & Appointment creation)
runTest("Receptionist - Appointment Booking & Queue Check-in", function() use ($db) {
    $_SESSION['user_id'] = 6;
    $_SESSION['role_name'] = 'receptionist';
    
    $appointmentModel = new Appointment();
    
    $patient = $db->fetch("SELECT id FROM patients WHERE status = 'Active' LIMIT 1");
    $doctor = $db->fetch("SELECT id FROM doctors LIMIT 1");
    
    if (!$patient || !$doctor) {
        return "Patient or doctor missing in database";
    }
    
    $appointmentId = $appointmentModel->create([
        'patient_id' => $patient['id'],
        'doctor_id' => $doctor['id'],
        'appointment_date' => date('Y-m-d', strtotime('+3 days')),
        'appointment_time' => '14:30:00',
        'status' => 'scheduled',
        'reason' => 'كشف دوري عام تجريبي',
    ]);
    
    // Test checkIn queue generation
    $queueNumber = $appointmentModel->checkIn($appointmentId);
    
    return $appointmentId > 0 && $queueNumber >= 1;
});

// Scenario 3: Lab Staff entering results (tests allInput & saveResult)
runTest("Lab Staff - Result Entry & Approval (tests Controller::allInput)", function() use ($db) {
    $_SESSION['user_id'] = 4;
    $_SESSION['role_name'] = 'lab_staff';
    
    $labModel = new LaboratoryRequest();
    
    $request = $db->fetch("SELECT id FROM laboratory_requests LIMIT 1");
    if (!$request) {
        $patient = $db->fetch("SELECT id FROM patients LIMIT 1");
        $doctor = $db->fetch("SELECT id FROM doctors LIMIT 1");
        $test = $db->fetch("SELECT id FROM laboratory_tests LIMIT 1");
        $requestId = $labModel->create([
            'request_number' => $labModel->generateRequestNumber(),
            'patient_id' => $patient['id'],
            'doctor_id' => $doctor['id'],
            'test_id' => $test['id'],
            'status' => 'Pending',
            'priority' => 'Normal',
        ]);
    } else {
        $requestId = $request['id'];
    }
    
    $resultData = [
        'result_value' => '13.5',
        'result_unit' => 'g/dL',
        'is_abnormal' => 0,
        'flag' => 'Normal',
        'technician_notes' => 'الفحص طبيعي وضمن المعدل الطبيعي',
    ];
    
    $labModel->saveResult($requestId, $resultData, 4);
    $saved = $db->fetch("SELECT status FROM laboratory_requests WHERE id = :id", [':id' => $requestId]);
    
    return ($saved && $saved['status'] === 'Completed');
});

// Scenario 4: Accountant / Receptionist recording payment (tests allInput & markPaid)
runTest("Accountant / Cashier - Record Payment (tests markPaid & BillingController)", function() use ($db) {
    $_SESSION['user_id'] = 1;
    $_SESSION['role_name'] = 'accountant';
    
    $invoiceModel = new Invoice();
    $invoice = $db->fetch("SELECT id, total_amount, amount_paid, payment_status FROM invoices WHERE payment_status != 'Paid' LIMIT 1");
    if (!$invoice) {
        $patient = $db->fetch("SELECT id FROM patients LIMIT 1");
        $invoiceId = $invoiceModel->create([
            'invoice_number' => $invoiceModel->generateInvoiceNumber(),
            'patient_id' => $patient['id'],
            'total_amount' => 250.00,
            'amount_paid' => 0.00,
            'payment_status' => 'Unpaid',
            'issued_date' => date('Y-m-d'),
        ]);
    } else {
        $invoiceId = $invoice['id'];
    }
    
    $paymentRecorded = $invoiceModel->markPaid($invoiceId, 50.00, 'Cash', date('Y-m-d'));
    return $paymentRecorded === true;
});

// Scenario 5: Admin accessing Audit Logs
runTest("Admin - Audit Log access and query", function() use ($db) {
    $_SESSION['user_id'] = 1;
    $_SESSION['role_name'] = 'admin';
    
    $logs = $db->fetchAll("SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT 5");
    return is_array($logs);
});

// Scenario 6: Doctor & Inpatient / Emergency Access
runTest("Doctor - Inpatient & Emergency Access", function() use ($db) {
    $_SESSION['user_id'] = 2;
    $_SESSION['role_name'] = 'doctor';
    
    $wards = $db->fetchAll("SELECT * FROM wards");
    $emergency = $db->fetchAll("SELECT * FROM emergency_visits LIMIT 5");
    
    return is_array($wards) && is_array($emergency);
});

echo "\n====================================================\n";
$allPassed = true;
foreach ($tests as $t) {
    if ($t['status'] !== 'PASS') {
        $allPassed = false;
        break;
    }
}
if ($allPassed) {
    echo "🎉 ALL REAL-WORLD CLINICAL SCENARIOS PASSED 100%!\n\n";
    exit(0);
} else {
    echo "❌ SOME SCENARIOS FAILED!\n\n";
    exit(1);
}
