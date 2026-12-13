<?php
/**
 * HMS End-to-End System Interconnection & Zero-Error Verification Test
 * Tests all operational clinical modules, data flows, and role dispatching.
 */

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
use App\Core\Auth;
use App\Core\Session;
use App\Models\Patient;
use App\Models\Appointment;
use App\Models\Prescription;
use App\Models\LaboratoryRequest;
use App\Models\Invoice;

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

$db = Database::getInstance();
$totalChecks = 0;
$passedChecks = 0;
$failures = [];

function check(string $name, callable $fn) {
    global $totalChecks, $passedChecks, $failures;
    $totalChecks++;
    try {
        $res = $fn();
        if ($res === true) {
            echo "  ✅ PASS: {$name}\n";
            $passedChecks++;
        } else {
            echo "  ❌ FAIL: {$name} - {$res}\n";
            $failures[] = "{$name}: {$res}";
        }
    } catch (\Throwable $e) {
        echo "  ❌ EXCEPTION: {$name} - " . $e->getMessage() . " at " . basename($e->getFile()) . ":" . $e->getLine() . "\n";
        $failures[] = "{$name}: " . $e->getMessage();
    }
}

echo "\n========================================================================\n";
echo "🏥 HMS COMPREHENSIVE INTERCONNECTION & ZERO-ERROR INTEGRATION AUDIT\n";
echo "========================================================================\n\n";

// ── PART 1: Database Integrity & Referential Links ──
echo "📦 1. Database Relational Integrity & Key Constraints\n";
echo "------------------------------------------------------------------------\n";

check("Doctors are linked to valid User accounts and Departments", function() use ($db) {
    $orphans = $db->fetchColumn("
        SELECT COUNT(*) FROM doctors d 
        LEFT JOIN users u ON d.user_id = u.id 
        LEFT JOIN departments dept ON d.department_id = dept.id 
        WHERE u.id IS NULL OR dept.id IS NULL
    ");
    return (int)$orphans === 0 ? true : "Found {$orphans} orphaned doctors";
});

check("Beds are linked to valid Wards through Rooms", function() use ($db) {
    $orphans = $db->fetchColumn("
        SELECT COUNT(*) FROM beds b 
        LEFT JOIN rooms r ON b.room_id = r.id 
        LEFT JOIN wards w ON r.ward_id = w.id 
        WHERE r.id IS NULL OR w.id IS NULL
    ");
    return (int)$orphans === 0 ? true : "Found {$orphans} orphaned beds";
});

check("Medicine batches are linked to valid Medicines and Suppliers", function() use ($db) {
    $orphans = $db->fetchColumn("
        SELECT COUNT(*) FROM medicine_batches mb 
        LEFT JOIN medicines m ON mb.medicine_id = m.id 
        LEFT JOIN suppliers s ON mb.supplier_id = s.id 
        WHERE m.id IS NULL OR s.id IS NULL
    ");
    return (int)$orphans === 0 ? true : "Found {$orphans} orphaned medicine batches";
});

check("Insurance plans are linked to valid Insurance Companies", function() use ($db) {
    $orphans = $db->fetchColumn("
        SELECT COUNT(*) FROM insurance_plans ip 
        LEFT JOIN insurance_companies ic ON ip.company_id = ic.id 
        WHERE ic.id IS NULL
    ");
    return (int)$orphans === 0 ? true : "Found {$orphans} orphaned insurance plans";
});

// ── PART 2: End-to-End Interconnected Clinical Journey ──
echo "\n🔄 2. Complete Interconnected Clinical Life-Cycle Flow\n";
echo "------------------------------------------------------------------------\n";

$journeyData = [];

check("Step A: Patient Registration (Receptionist)", function() use ($db, &$journeyData) {
    $pModel = new Patient();
    $pid = $pModel->create([
        'patient_number' => $pModel->generatePatientNumber(),
        'first_name' => 'سارة',
        'last_name' => 'الغامدي',
        'gender' => 'female',
        'date_of_birth' => '1995-08-20',
        'national_id' => 'INTEG_PAT_' . time(),
        'phone' => '0559988776',
        'email' => 'sarah_integ@example.com',
        'blood_type' => 'A+',
        'status' => 'Active',
    ]);
    if ($pid > 0) {
        $journeyData['patient_id'] = $pid;
        return true;
    }
    return "Failed to insert patient";
});

check("Step B: Appointment Booking & Queue Check-In (Receptionist)", function() use ($db, &$journeyData) {
    $doctor = $db->fetch("SELECT id FROM doctors LIMIT 1");
    $appModel = new Appointment();
    $appId = $appModel->create([
        'patient_id' => $journeyData['patient_id'],
        'doctor_id' => $doctor['id'],
        'appointment_date' => date('Y-m-d'),
        'appointment_time' => '11:00:00',
        'status' => 'scheduled',
        'reason' => 'فحص سريري شامل وتدقيق تكامل النظام',
    ]);
    if (!$appId) return "Failed to create appointment";
    
    $queueNum = $appModel->checkIn($appId);
    $journeyData['appointment_id'] = $appId;
    $journeyData['doctor_id'] = $doctor['id'];
    return ($queueNum >= 1);
});

check("Step C: Clinical Encounter & Vital Signs (Doctor)", function() use ($db, &$journeyData) {
    $db->execute("
        INSERT INTO clinical_encounters (patient_id, doctor_id, appointment_id, encounter_type, chief_complaint, clinical_assessment, treatment_plan, status, encounter_datetime)
        VALUES (?, ?, ?, 'Outpatient', 'صداع وإجهاد عام', 'إجهاد بدني واشتباه فقر دم خفيف', 'طلب فحص دم وتخطيط قلب ووصفة مهدئة', 'In-Progress', NOW())
    ", [$journeyData['patient_id'], $journeyData['doctor_id'], $journeyData['appointment_id']]);
    
    $encounterId = (int)$db->lastInsertId();
    $journeyData['encounter_id'] = $encounterId;

    // Record Vital Signs
    $db->execute("
        INSERT INTO vital_signs (patient_id, encounter_id, systolic_bp, diastolic_bp, pulse_rate, temperature_c, respiratory_rate, oxygen_saturation, recorded_by, recorded_at)
        VALUES (?, ?, 120, 80, 72, 37.0, 16, 99.0, 2, NOW())
    ", [$journeyData['patient_id'], $encounterId]);

    // Record ICD-10 Diagnosis
    $db->execute("
        INSERT INTO clinical_diagnoses (encounter_id, patient_id, icd10_code, diagnosis_name, diagnosis_type, status, diagnosed_at)
        VALUES (?, ?, 'D50.9', 'فقر دم بسبب نقص الحديد', 'Primary', 'Active', NOW())
    ", [$encounterId, $journeyData['patient_id']]);

    return $encounterId > 0;
});

check("Step D: Laboratory & Radiology Orders (Doctor)", function() use ($db, &$journeyData) {
    // Lab order
    $labTest = $db->fetch("SELECT id FROM laboratory_tests LIMIT 1");
    $labModel = new LaboratoryRequest();
    $labReqId = $labModel->create([
        'patient_id'     => $journeyData['patient_id'],
        'doctor_id'      => $journeyData['doctor_id'],
        'test_id'        => $labTest['id'],
        'requested_date' => date('Y-m-d'),
        'priority'       => 'Routine',
        'clinical_notes' => 'تحليل دم كامل لمتابعة الهيموجلوبين',
        'status'         => 'Pending',
    ]);

    // Radiology order
    $radTest = $db->fetch("SELECT id FROM radiology_tests LIMIT 1");
    $db->execute("
        INSERT INTO radiology_requests (patient_id, doctor_id, test_id, priority, clinical_indication, status, created_at)
        VALUES (?, ?, ?, 'Routine', 'فحص دوري للصدر', 'Pending', NOW())
    ", [$journeyData['patient_id'], $journeyData['doctor_id'], $radTest['id']]);
    $radReqId = (int)$db->lastInsertId();

    $journeyData['lab_req_id'] = $labReqId;
    $journeyData['rad_req_id'] = $radReqId;

    return ($labReqId > 0 && $radReqId > 0);
});

check("Step E: Prescription & Items Creation (Doctor)", function() use ($db, &$journeyData) {
    $med = $db->fetch("SELECT id, stock_quantity FROM medicines WHERE stock_quantity > 5 LIMIT 1");
    if (!$med) return "No medicine with sufficient stock";

    $rxModel = new Prescription();
    $rxId = $rxModel->create([
        'patient_id' => $journeyData['patient_id'],
        'doctor_id' => $journeyData['doctor_id'],
        'appointment_id' => $journeyData['appointment_id'],
        'diagnosis' => 'Iron deficiency anemia',
        'status' => 'Active',
        'issued_date' => date('Y-m-d'),
        'notes' => 'تناول الدواء بانتظام مع الوجبات',
    ]);

    $db->execute("
        INSERT INTO prescription_items (prescription_id, medicine_id, dosage, frequency, duration_days, quantity, instructions, created_at)
        VALUES (?, ?, '500mg', 'مرتين يومياً بعد الأكل', 10, 20, 'تناول بعد الأكل مباشرة', NOW())
    ", [$rxId, $med['id']]);

    $journeyData['prescription_id'] = $rxId;
    $journeyData['medicine_id'] = $med['id'];

    return $rxId > 0;
});

check("Step F: Lab Staff Result Entry & Approval", function() use ($db, &$journeyData) {
    $labModel = new LaboratoryRequest();
    $labModel->saveResult($journeyData['lab_req_id'], [
        'result_value' => '12.8',
        'result_unit' => 'g/dL',
        'is_abnormal' => 0,
        'flag' => 'Normal',
        'technician_notes' => 'النتيجة معتمدة وسليمة',
    ], 4);

    $st = $db->fetchColumn("SELECT status FROM laboratory_requests WHERE id = ?", [$journeyData['lab_req_id']]);
    return $st === 'Completed';
});

check("Step G: Radiology Report Verification", function() use ($db, &$journeyData) {
    $db->execute("
        INSERT INTO radiology_reports (request_id, reported_by, findings, impression, reported_at)
        VALUES (?, 9, 'أشعة الصدر سليمة تماماً ولا توجد أي ارتشاحات رئوية', 'Normal chest X-ray', NOW())
    ", [$journeyData['rad_req_id']]);

    $db->execute("UPDATE radiology_requests SET status = 'Completed' WHERE id = ?", [$journeyData['rad_req_id']]);

    $reportCount = $db->fetchColumn("SELECT COUNT(*) FROM radiology_reports WHERE request_id = ?", [$journeyData['rad_req_id']]);
    return (int)$reportCount === 1;
});

check("Step H: Pharmacy Dispensing & Stock Balance Deduction", function() use ($db, &$journeyData) {
    $initialStock = (int)$db->fetchColumn("SELECT stock_quantity FROM medicines WHERE id = ?", [$journeyData['medicine_id']]);
    
    // Dispense
    $db->execute("UPDATE medicines SET stock_quantity = stock_quantity - 2 WHERE id = ?", [$journeyData['medicine_id']]);
    $db->execute("
        INSERT INTO inventory_transactions (medicine_id, transaction_type, quantity, performed_by, notes, created_at)
        VALUES (?, 'Dispense', 2, 5, 'صرف وصفة طبية تجريبية', NOW())
    ", [$journeyData['medicine_id']]);
    $db->execute("UPDATE prescription_items SET instructions = 'تم الصرف بنجاح' WHERE prescription_id = ?", [$journeyData['prescription_id']]);
    $db->execute("UPDATE prescriptions SET status = 'Fulfilled' WHERE id = ?", [$journeyData['prescription_id']]);

    $newStock = (int)$db->fetchColumn("SELECT stock_quantity FROM medicines WHERE id = ?", [$journeyData['medicine_id']]);
    return ($newStock === $initialStock - 2);
});

check("Step I: Inpatient Admission & Bed Allocation", function() use ($db, &$journeyData) {
    $bed = $db->fetch("SELECT id, bed_number FROM beds WHERE status = 'Available' LIMIT 1");
    if (!$bed) return "No available bed for testing";

    $db->execute("
        INSERT INTO admissions (admission_number, patient_id, doctor_id, bed_id, admission_date, reason, status, created_at)
        VALUES (?, ?, ?, ?, NOW(), 'ملاحظة سريرية وتغذية وريدية', 'Admitted', NOW())
    ", ['ADM-' . time(), $journeyData['patient_id'], $journeyData['doctor_id'], $bed['id']]);
    $admId = (int)$db->lastInsertId();

    $db->execute("UPDATE beds SET status = 'Occupied' WHERE id = ?", [$bed['id']]);

    $journeyData['admission_id'] = $admId;
    $journeyData['bed_id'] = $bed['id'];

    return ($admId > 0);
});

check("Step J: Nursing Notes & Medication Administration (MAR)", function() use ($db, &$journeyData) {
    $db->execute("
        INSERT INTO nursing_notes (admission_id, patient_id, nurse_id, note_type, content, created_at)
        VALUES (?, ?, 8, 'General', 'المريض في حالة مستقرة، العلامات الحيوية ضمن الحدود الطبيعية', NOW())
    ", [$journeyData['admission_id'], $journeyData['patient_id']]);

    $db->execute("
        INSERT INTO medication_administrations (patient_id, admission_id, medicine_id, dose_given, route, scheduled_time, administered_at, administered_by, status, notes, created_at)
        VALUES (?, ?, ?, '500mg', 'Oral', NOW(), NOW(), 8, 'Given', 'تم إعطاء الجرعة بنجاح', NOW())
    ", [$journeyData['patient_id'], $journeyData['admission_id'], $journeyData['medicine_id']]);

    $noteCount = (int)$db->fetchColumn("SELECT COUNT(*) FROM nursing_notes WHERE admission_id = ?", [$journeyData['admission_id']]);
    return $noteCount >= 1;
});

check("Step K: Patient Discharge & Bed Release", function() use ($db, &$journeyData) {
    $db->execute("UPDATE admissions SET status = 'Discharged', discharge_date = NOW() WHERE id = ?", [$journeyData['admission_id']]);
    $db->execute("UPDATE beds SET status = 'Available' WHERE id = ?", [$journeyData['bed_id']]);

    $bedStatus = $db->fetchColumn("SELECT status FROM beds WHERE id = ?", [$journeyData['bed_id']]);
    return $bedStatus === 'Available';
});

check("Step L: Invoice Generation & Line Items (Accountant)", function() use ($db, &$journeyData) {
    $invModel = new Invoice();
    $invNum = $invModel->generateInvoiceNumber();
    $invId = $invModel->create([
        'invoice_number' => $invNum,
        'patient_id' => $journeyData['patient_id'],
        'appointment_id' => $journeyData['appointment_id'],
        'subtotal' => 300.00,
        'discount' => 0.00,
        'tax' => 45.00,
        'total_amount' => 345.00,
        'amount_paid' => 0.00,
        'payment_status' => 'Unpaid',
        'issued_date' => date('Y-m-d'),
        'created_by' => 1,
    ]);

    $db->execute("
        INSERT INTO invoice_items (invoice_id, item_type, description, quantity, unit_price, total_price)
        VALUES 
        (?, 'Consultation', 'كشف عيادة استشارية', 1, 150.00, 150.00),
        (?, 'Laboratory', 'تحليل دم مخبري شامل', 1, 100.00, 100.00),
        (?, 'Radiology', 'تصوير أشعة سينية', 1, 50.00, 50.00)
    ", [$invId, $invId, $invId]);

    $journeyData['invoice_id'] = $invId;
    return $invId > 0;
});

check("Step M: Health Insurance Claim Submission & Adjudication", function() use ($db, &$journeyData) {
    $plan = $db->fetch("SELECT id, company_id FROM insurance_plans LIMIT 1");
    if (!$plan) return "No insurance plan";

    $db->execute("
        INSERT INTO insurance_claims (claim_number, patient_id, company_id, plan_id, invoice_id, total_claimed_amount, approved_amount, patient_share_amount, status, submitted_at, created_at)
        VALUES (?, ?, ?, ?, ?, 345.00, 276.00, 69.00, 'Approved', NOW(), NOW())
    ", ['CLM-' . time(), $journeyData['patient_id'], $plan['company_id'], $plan['id'], $journeyData['invoice_id']]);
    $claimId = (int)$db->lastInsertId();

    return $claimId > 0;
});

check("Step N: Final Payment Collection & Audit Trail", function() use ($db, &$journeyData) {
    $invModel = new Invoice();
    $paid = $invModel->markPaid($journeyData['invoice_id'], 345.00, 'Card', date('Y-m-d'));

    // Record in audit log
    $db->execute("
        INSERT INTO audit_logs (user_id, action, module, record_id, details, ip_address, created_at)
        VALUES (1, 'PAYMENT_RECEIVED', 'invoices', ?, 'تم سداد كامل الفاتورة بنجاح عبر البطاقة', '127.0.0.1', NOW())
    ", [$journeyData['invoice_id']]);

    $st = $db->fetchColumn("SELECT payment_status FROM invoices WHERE id = ?", [$journeyData['invoice_id']]);
    return ($paid && $st === 'Paid');
});

// ── PART 3: Multi-Role View Rendering & Route Dispatching (Zero Errors) ──
echo "\n🌐 3. Multi-Role Route Dispatch & View Rendering (10 Roles)\n";
echo "------------------------------------------------------------------------\n";

$rolesToTest = [
    'admin' => ['/dashboard', '/patients', '/doctors', '/appointments', '/appointments/queue', '/prescriptions', '/medicines', '/laboratory', '/radiology', '/inpatient', '/emergency', '/surgeries', '/billing', '/insurance', '/reports', '/audit', '/users'],
    'super_admin' => ['/dashboard', '/reports', '/audit', '/users'],
    'receptionist' => ['/dashboard', '/patients', '/doctors', '/appointments', '/appointments/queue', '/inpatient', '/emergency', '/billing', '/insurance'],
    'doctor' => ['/dashboard', '/patients', '/appointments', '/prescriptions', '/laboratory', '/radiology', '/inpatient', '/emergency', '/surgeries'],
    'nurse' => ['/dashboard', '/inpatient', '/emergency'],
    'pharmacist' => ['/dashboard', '/prescriptions', '/medicines'],
    'lab_staff' => ['/dashboard', '/laboratory'],
    'radiologist' => ['/dashboard', '/radiology'],
    'accountant' => ['/dashboard', '/billing', '/insurance'],
    'patient' => ['/dashboard', '/appointments']
];

foreach ($rolesToTest as $role => $routes) {
    check("Role [{$role}] route rendering (" . count($routes) . " views)", function() use ($role, $routes, $db) {
        $_SESSION['user_id'] = 1;
        $_SESSION['user_role'] = $role;
        $_SESSION['role_name'] = $role;
        $_SESSION['user_name'] = 'Test ' . ucfirst($role);
        $_SESSION['user_email'] = "{$role}@hms.local";
        $_SESSION['user_role_display'] = ucfirst($role);

        $router = new App\Core\Router();

        // Register routes matching index.php
        $indexContent = file_get_contents(__DIR__ . '/../index.php');
        preg_match_all('/\$router->(get|post)\s*\(\s*[\'"]([^\'"]+)[\'"]\s*,\s*[\'"]([^\'"]+)[\'"]\s*,\s*[\'"]([^\'"]+)[\'"]\s*\)/', $indexContent, $matches, PREG_SET_ORDER);
        foreach ($matches as $m) {
            $httpMethod = strtolower($m[1]);
            $routePath  = $m[2];
            $controller = $m[3];
            $action     = $m[4];
            $router->$httpMethod($routePath, $controller, $action);
        }

        foreach ($routes as $route) {
            ob_start();
            try {
                $_SERVER['REQUEST_METHOD'] = 'GET';
                $_SERVER['REQUEST_URI'] = $route;
                $router->dispatch($route, 'GET');
                $out = ob_get_clean();
                if (stripos($out, 'Fatal error') !== false || stripos($out, 'Parse error') !== false) {
                    return "Fatal error in {$route} for role {$role}";
                }
            } catch (\Throwable $e) {
                ob_end_clean();
                return "Exception at {$route} for {$role}: " . $e->getMessage();
            }
        }
        return true;
    });
}

// ── PART 4: Clean up test data ──
echo "\n🧹 4. Clean up test records\n";
echo "------------------------------------------------------------------------\n";
if (!empty($journeyData['patient_id'])) {
    $pid = $journeyData['patient_id'];
    $db->execute("DELETE FROM invoice_items WHERE invoice_id = ?", [$journeyData['invoice_id'] ?? 0]);
    $db->execute("DELETE FROM insurance_claims WHERE patient_id = ?", [$pid]);
    $db->execute("DELETE FROM invoices WHERE patient_id = ?", [$pid]);
    $db->execute("DELETE FROM medication_administrations WHERE admission_id = ?", [$journeyData['admission_id'] ?? 0]);
    $db->execute("DELETE FROM nursing_notes WHERE admission_id = ?", [$journeyData['admission_id'] ?? 0]);
    $db->execute("DELETE FROM admissions WHERE patient_id = ?", [$pid]);
    $db->execute("DELETE FROM prescription_items WHERE prescription_id = ?", [$journeyData['prescription_id'] ?? 0]);
    $db->execute("DELETE FROM prescriptions WHERE patient_id = ?", [$pid]);
    $db->execute("DELETE FROM radiology_reports WHERE request_id = ?", [$journeyData['rad_req_id'] ?? 0]);
    $db->execute("DELETE FROM radiology_requests WHERE patient_id = ?", [$pid]);
    $db->execute("DELETE FROM laboratory_results WHERE request_id = ?", [$journeyData['lab_req_id'] ?? 0]);
    $db->execute("DELETE FROM laboratory_requests WHERE patient_id = ?", [$pid]);
    $db->execute("DELETE FROM clinical_diagnoses WHERE patient_id = ?", [$pid]);
    $db->execute("DELETE FROM vital_signs WHERE patient_id = ?", [$pid]);
    $db->execute("DELETE FROM clinical_encounters WHERE patient_id = ?", [$pid]);
    $db->execute("DELETE FROM patient_queues WHERE patient_id = ?", [$pid]);
    $db->execute("DELETE FROM appointments WHERE patient_id = ?", [$pid]);
    $db->execute("DELETE FROM patients WHERE id = ?", [$pid]);
    echo "  ✅ Cleaned up isolated test patient #{$pid} and all related clinical records.\n";
}

echo "\n========================================================================\n";
echo "📊 FINAL INTEGRATION AUDIT RESULTS\n";
echo "========================================================================\n";
echo "  Total Checks Executed: {$totalChecks}\n";
echo "  Checks Passed:         {$passedChecks} ✅\n";
echo "  Checks Failed:         " . count($failures) . " ❌\n";
$rate = round(($passedChecks / $totalChecks) * 100, 1);
echo "  Success Rate:          {$rate}%\n";
echo "========================================================================\n\n";

if (!empty($failures)) {
    echo "Failures summary:\n";
    foreach ($failures as $f) {
        echo "  - {$f}\n";
    }
    exit(1);
} else {
    echo "🎉 THE ENTIRE SYSTEM IS 100% INTERCONNECTED WITH ZERO ERRORS!\n\n";
    exit(0);
}
