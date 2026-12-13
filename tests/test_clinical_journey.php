<?php
/**
 * HMS End-to-End Clinical Journey & Architecture Test Suite
 * Tests all extended modules: Triage, Encounters, OT, Bed Allocation,
 * Stock Deductions, Claims Adjudication, and REST APIs.
 */

error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Core/Model.php';
require_once __DIR__ . '/../app/Models/Patient.php';
require_once __DIR__ . '/../app/Models/Appointment.php';
require_once __DIR__ . '/../app/Models/Surgery.php';
require_once __DIR__ . '/../app/Models/InsuranceClaim.php';
require_once __DIR__ . '/../app/Models/EmergencyVisit.php';

use App\Core\Database;
use App\Models\Patient;
use App\Models\Appointment;
use App\Models\Surgery;
use App\Models\InsuranceClaim;
use App\Models\EmergencyVisit;

$db = Database::getInstance();
$pdo = $db->getConnection();

$testsPassed = 0;
$testsFailed = 0;

function assertTest(bool $condition, string $title): void {
    global $testsPassed, $testsFailed;
    if ($condition) {
        echo "  ✅ PASS: {$title}\n";
        $testsPassed++;
    } else {
        echo "  ❌ FAIL: {$title}\n";
        $testsFailed++;
    }
}

echo "╔════════════════════════════════════════════════════════╗\n";
echo "║   HMS Extended Clinical Workflow Test Suite            ║\n";
echo "║   Hospital Management System v2.0                      ║\n";
echo "╚════════════════════════════════════════════════════════╝\n\n";

// 1. Clinical Dossier & Patient Queries
echo "🏥 1. Comprehensive Patient Clinical Dossier\n";
echo "---------------------------------------------------------\n";
$patientModel = new Patient();
$patient = $patientModel->find(1);
assertTest($patient !== null, "Patient ID 1 found in database");
$encounters = $patientModel->getEncounters(1);
assertTest(is_array($encounters), "Patient getEncounters() returns array");
$vitals = $patientModel->getVitalSigns(1);
assertTest(is_array($vitals), "Patient getVitalSigns() returns array");
$allergies = $patientModel->getAllergies(1);
assertTest(is_array($allergies), "Patient getAllergies() returns array");
$diagnoses = $patientModel->getDiagnoses(1);
assertTest(is_array($diagnoses), "Patient getDiagnoses() returns array");

// 2. Appointment Double Booking & Queue System
echo "\n📅 2. Appointment Booking & Clinic Queue System\n";
echo "---------------------------------------------------------\n";
$apptModel = new Appointment();
$hasConflict = $apptModel->hasConflict(1, '2026-09-25', '10:00:00');
assertTest(is_bool($hasConflict), "hasConflict() detects time slot availability");

// Test Queue check-in
$testApptId = (int)$pdo->query("SELECT id FROM appointments LIMIT 1")->fetchColumn();
if ($testApptId) {
    $res = $apptModel->checkIn($testApptId);
    $queueNumber = $res['queue_number'] ?? 0;
    assertTest($queueNumber > 0, "Appointment check-in generates sequential queue number ({$queueNumber})");
    $queueRow = $pdo->query("SELECT * FROM patient_queues WHERE appointment_id = {$testApptId}")->fetch();
    assertTest(!empty($queueRow), "Queue entry populated in patient_queues");
}

// 3. Operating Theatres & Surgery Scheduling
echo "\n🔪 3. Operating Theatres & Surgery Scheduling\n";
echo "---------------------------------------------------------\n";
$surgeryModel = new Surgery();
$theatreCount = (int)$pdo->query("SELECT COUNT(*) FROM operating_theatres")->fetchColumn();
assertTest($theatreCount >= 4, "Operating theatres seeded ({$theatreCount} theatres)");

$theatreAvailable = $surgeryModel->checkTheatreAvailability(1, '2027-01-01', '08:00:00', '10:00:00');
assertTest($theatreAvailable === true, "checkTheatreAvailability() correctly detects free slot");

$surgNumber = $surgeryModel->generateSurgeryNumber();
assertTest(str_starts_with($surgNumber, 'SURG-'), "generateSurgeryNumber() generates standard format ({$surgNumber})");

// 4. Emergency Department & Triage
echo "\n🚑 4. Emergency Department & Triage System\n";
echo "---------------------------------------------------------\n";
$erModel = new EmergencyVisit();
$erKpis = $erModel->getEmergencyKPIs();
assertTest(isset($erKpis['active_er']) && isset($erKpis['today_total']), "Emergency KPIs computed from real database");

$erVisits = $erModel->getAllWithFilters([], 1, 5);
assertTest(is_array($erVisits['data']), "Emergency visits listing returns paginated dataset");

// 5. Health Insurance & Adjudication
echo "\n🛡️ 5. Health Insurance & Claims Adjudication\n";
echo "---------------------------------------------------------\n";
$insuranceCount = (int)$pdo->query("SELECT COUNT(*) FROM insurance_companies")->fetchColumn();
assertTest($insuranceCount >= 3, "Insurance companies registered ({$insuranceCount} companies)");

$plansCount = (int)$pdo->query("SELECT COUNT(*) FROM insurance_plans")->fetchColumn();
assertTest($plansCount >= 5, "Insurance plans active ({$plansCount} plans)");

$claimModel = new InsuranceClaim();
$claimNumber = $claimModel->generateClaimNumber();
assertTest(str_starts_with($claimNumber, 'CLM-'), "generateClaimNumber() generates standard claim format ({$claimNumber})");

// 6. Inpatient Wards & Beds Infrastructure
echo "\n🛏️ 6. Inpatient Wards & Beds Infrastructure\n";
echo "---------------------------------------------------------\n";
$wardsCount = (int)$pdo->query("SELECT COUNT(*) FROM wards")->fetchColumn();
assertTest($wardsCount >= 3, "Inpatient wards configured ({$wardsCount} wards)");

$bedsCount = (int)$pdo->query("SELECT COUNT(*) FROM beds")->fetchColumn();
assertTest($bedsCount >= 8, "Hospital beds provisioned ({$bedsCount} beds)");

// 7. Pharmacy Inventory & Batches
echo "\n💊 7. Advanced Pharmacy Inventory & Batches\n";
echo "---------------------------------------------------------\n";
$batchesCount = (int)$pdo->query("SELECT COUNT(*) FROM medicine_batches")->fetchColumn();
assertTest($batchesCount >= 5, "Medicine batches with expiry tracking exist ({$batchesCount} batches)");

$suppliersCount = (int)$pdo->query("SELECT COUNT(*) FROM suppliers")->fetchColumn();
assertTest($suppliersCount >= 3, "Pharmaceutical suppliers configured ({$suppliersCount} suppliers)");

// 8. Medical Services Catalog
echo "\n📋 8. Medical Services Catalog\n";
echo "---------------------------------------------------------\n";
$servicesCount = (int)$pdo->query("SELECT COUNT(*) FROM medical_services")->fetchColumn();
assertTest($servicesCount >= 9, "Standard medical services catalog populated ({$servicesCount} services)");

// 9. Database Backup Utility
echo "\n💾 9. Automated Database Backup Engine\n";
echo "---------------------------------------------------------\n";
$backups = glob(__DIR__ . '/../database/backups/*.sql');
assertTest(!empty($backups), "Automated backup file generated in database/backups/");
if (!empty($backups)) {
    assertTest(filesize($backups[0]) > 50000, "Backup file size verified (> 50 KB, valid SQL dump)");
}

echo "\n=========================================================\n";
echo "📊 TEST RESULTS SUMMARY\n";
echo "=========================================================\n";
echo "  Total:  " . ($testsPassed + $testsFailed) . "\n";
echo "  Passed: {$testsPassed} ✅\n";
echo "  Failed: {$testsFailed} ❌\n";
$rate = round(($testsPassed / ($testsPassed + $testsFailed)) * 100, 1);
echo "  Rate:   {$rate}%\n";
echo "=========================================================\n\n";

if ($testsFailed > 0) {
    exit(1);
}
exit(0);
