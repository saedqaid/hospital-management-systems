<?php
/**
 * HMS Phase 2 Seed Script
 * Seeds Operating Theatres, Insurance Companies & Plans, Medical Services, and sample records.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Core/Database.php';

use App\Core\Database;

$db = Database::getInstance();
$pdo = $db->getConnection();

echo "Seeding Phase 2 data...\n";

// 1. Operating Theatres
$theatres = [
    ['name' => 'غرفة العمليات الرئيسية 1 (الجراحة العامة)', 'room_number' => 'OT-101', 'theatre_type' => 'General', 'status' => 'Available'],
    ['name' => 'غرفة العمليات 2 (جراحة العظام)', 'room_number' => 'OT-102', 'theatre_type' => 'Orthopedic', 'status' => 'Available'],
    ['name' => 'غرفة العمليات 3 (جراحة القلب والصدر)', 'room_number' => 'OT-103', 'theatre_type' => 'Cardiothoracic', 'status' => 'Available'],
    ['name' => 'غرفة العمليات الصغرى', 'room_number' => 'OT-001', 'theatre_type' => 'Minor', 'status' => 'Available']
];

foreach ($theatres as $ot) {
    $stmt = $pdo->prepare("INSERT INTO operating_theatres (name, room_number, theatre_type, status) 
                           VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE status = VALUES(status)");
    $stmt->execute([$ot['name'], $ot['room_number'], $ot['theatre_type'], $ot['status']]);
}
echo "✓ Operating Theatres seeded.\n";

// 2. Insurance Companies & Plans
$companies = [
    [
        'name' => 'شركة بوبا العربية للتأمين',
        'code' => 'BUPA-SA',
        'phone' => '8002440307',
        'email' => 'claims@bupa.com.sa',
        'portal_url' => 'https://claims.bupa.com.sa',
        'plans' => [
            ['name' => 'الفئة الذهبية (Gold Class)', 'coverage' => 80.00, 'annual_limit' => 500000.00, 'copay' => 50.00, 'deductible' => 0.00],
            ['name' => 'الفئة البلاتينية (VIP Platinum)', 'coverage' => 95.00, 'annual_limit' => 1000000.00, 'copay' => 20.00, 'deductible' => 0.00],
        ]
    ],
    [
        'name' => 'شركة التعاونية للتأمين',
        'code' => 'TAWUNIYA',
        'phone' => '920019990',
        'email' => 'medical@tawuniya.com.sa',
        'portal_url' => 'https://portal.tawuniya.com.sa',
        'plans' => [
            ['name' => 'فئة الفضي الشامل (Silver)', 'coverage' => 75.00, 'annual_limit' => 300000.00, 'copay' => 75.00, 'deductible' => 0.00],
            ['name' => 'فئة التميز الماسي (Diamond)', 'coverage' => 90.00, 'annual_limit' => 750000.00, 'copay' => 30.00, 'deductible' => 0.00],
        ]
    ],
    [
        'name' => 'شركة ميدغلف للتأمين',
        'code' => 'MEDGULF',
        'phone' => '8004414442',
        'email' => 'approval@medgulf.com.sa',
        'portal_url' => 'https://claims.medgulf.com.sa',
        'plans' => [
            ['name' => 'البرنامج الأساسي (Standard)', 'coverage' => 80.00, 'annual_limit' => 250000.00, 'copay' => 50.00, 'deductible' => 0.00]
        ]
    ]
];

foreach ($companies as $comp) {
    $stmt = $pdo->prepare("INSERT INTO insurance_companies (name, code, phone, email, portal_url, status) 
                           VALUES (?, ?, ?, ?, ?, 'Active') 
                           ON DUPLICATE KEY UPDATE phone=VALUES(phone), email=VALUES(email)");
    $stmt->execute([$comp['name'], $comp['code'], $comp['phone'], $comp['email'], $comp['portal_url']]);
    $companyId = $pdo->lastInsertId();
    if (!$companyId) {
        $stmt2 = $pdo->prepare("SELECT id FROM insurance_companies WHERE code = ?");
        $stmt2->execute([$comp['code']]);
        $companyId = $stmt2->fetchColumn();
    }

    foreach ($comp['plans'] as $p) {
        $stmtPlan = $pdo->prepare("INSERT INTO insurance_plans (company_id, plan_name, coverage_percentage, max_annual_limit, copay_amount, deductible, status) 
                                   VALUES (?, ?, ?, ?, ?, ?, 'Active') 
                                   ON DUPLICATE KEY UPDATE coverage_percentage=VALUES(coverage_percentage)");
        $stmtPlan->execute([$companyId, $p['name'], $p['coverage'], $p['annual_limit'], $p['copay'], $p['deductible']]);
    }
}
echo "✓ Insurance Companies and Plans seeded.\n";

// 3. Medical Services Catalog
$services = [
    ['code' => 'SRV-CONS-01', 'name' => 'كشف استشاري عام', 'category' => 'Consultation', 'price' => 150.00, 'desc' => 'معاينة وفحص إكلينيكي بواسطة استشاري'],
    ['code' => 'SRV-CONS-02', 'name' => 'كشف متابعة دورية', 'category' => 'Consultation', 'price' => 75.00, 'desc' => 'متابعة للمرضى المسجلين خلال أسبوعين'],
    ['code' => 'SRV-EMERG-01', 'name' => 'استقبال وفحص طوارئ مع إنعاش أولي', 'category' => 'Emergency', 'price' => 200.00, 'desc' => 'تقييم وفرز طوارئ مع تركيب قنية ومحاليل أولية'],
    ['code' => 'SRV-SURG-01', 'name' => 'استئصال الزائدة الدودية بالمنظار (Laparoscopic Appendectomy)', 'category' => 'Surgery', 'price' => 6500.00, 'desc' => 'جراحة استئصال الزائدة بالمنظار شاملاً التخدير'],
    ['code' => 'SRV-SURG-02', 'name' => 'استئصال المرارة بالمنظار (Laparoscopic Cholecystectomy)', 'category' => 'Surgery', 'price' => 8500.00, 'desc' => 'استئصال المرارة شاملاً فريق التخدير والتمريض والجراحة'],
    ['code' => 'SRV-SURG-03', 'name' => 'إصلاح فتق إربي بالشبكة (Hernia Repair)', 'category' => 'Surgery', 'price' => 5000.00, 'desc' => 'إصلاح الفتق وتركيب شبكة جراحية'],
    ['code' => 'SRV-NURS-01', 'name' => 'رعاية تمريضية وملاحظة علامات حيوية متقدمة', 'category' => 'Nursing', 'price' => 80.00, 'desc' => 'متابعة نبض، ضغط، سكر، أكسجين وقياسات دورية'],
    ['code' => 'SRV-INP-01', 'name' => 'إقامة يومية سريرية جناح عام', 'category' => 'Inpatient', 'price' => 350.00, 'desc' => 'إقامة وتنويم ليلة واحدة شاملة التغذية والتمريض'],
    ['code' => 'SRV-INP-02', 'name' => 'إقامة يومية وحدة العناية المركزة ICU', 'category' => 'Inpatient', 'price' => 1800.00, 'desc' => 'إقامة ليلة واحدة سرير مراقبة حيوية فائقة العناية المركزة']
];

foreach ($services as $srv) {
    $stmtSrv = $pdo->prepare("INSERT INTO medical_services (name, code, category, standard_price, description, status) 
                             VALUES (?, ?, ?, ?, ?, 'Active') 
                             ON DUPLICATE KEY UPDATE standard_price=VALUES(standard_price), name=VALUES(name)");
    $stmtSrv->execute([$srv['name'], $srv['code'], $srv['category'], $srv['price'], $srv['desc']]);
}
echo "✓ Medical Services Catalog seeded.\n";

// 4. Sample Emergency Visit
$checkEr = $pdo->query("SELECT COUNT(*) FROM emergency_visits")->fetchColumn();
if ($checkEr == 0) {
    $pdo->prepare("INSERT INTO emergency_visits (patient_id, triage_level, arrival_mode, chief_complaint, status, arrival_datetime) 
                   VALUES (1, 'Level2-Emergent', 'Ambulance', 'ألم شديد في الصدر وضيق تنفس حاد وصعوبة في الشهيق', 'Waiting', NOW())")->execute();
    $erId = $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO vital_signs (patient_id, temperature_c, systolic_bp, diastolic_bp, pulse_rate, respiratory_rate, oxygen_saturation, weight_kg, blood_glucose_mg) 
                   VALUES (1, 37.4, 155, 95, 110, 24, 93.5, 78.0, 145.0)")->execute();
    echo "✓ Sample emergency visit & vital signs created.\n";
}

// 5. Sample Surgery Record
$checkSurg = $pdo->query("SELECT COUNT(*) FROM surgeries")->fetchColumn();
if ($checkSurg == 0) {
    $doctor = $pdo->query("SELECT id FROM doctors LIMIT 1")->fetchColumn();
    $theatre = $pdo->query("SELECT id FROM operating_theatres LIMIT 1")->fetchColumn();
    if ($doctor && $theatre) {
        $pdo->prepare("INSERT INTO surgeries (surgery_number, patient_id, lead_surgeon_id, theatre_id, procedure_name, scheduled_date, scheduled_start_time, scheduled_end_time, pre_op_diagnosis, status) 
                       VALUES ('SURG-2026-001', 2, ?, ?, 'استئصال الزائدة الدودية بالمنظار (Laparoscopic Appendectomy)', CURDATE() + INTERVAL 1 DAY, '09:00:00', '11:00:00', 'التهاب حاد في الزائدة الدودية مع ألم في الربع السفلي الأيمن', 'Scheduled')")
            ->execute([$doctor, $theatre]);
        echo "✓ Sample surgery scheduled.\n";
    }
}

// 6. Seed additional suppliers and medicine batches
$suppliers = [
    ['name' => 'شركة الدواء الطبية المحدودة', 'phone' => '0112345678', 'email' => 'sales@al-dawaa.com', 'contact' => 'أحمد الشهري'],
    ['name' => 'مؤسسة التوريدات الدوائية المتحدة', 'phone' => '0123456789', 'email' => 'info@unitedpharma.com', 'contact' => 'خالد السعيد'],
    ['name' => 'شركة المدار للمستلزمات الطبية', 'phone' => '0134567890', 'email' => 'orders@almadar-med.com', 'contact' => 'ياسر القحطاني']
];

foreach ($suppliers as $sup) {
    $stmtSup = $pdo->prepare("INSERT INTO suppliers (name, phone, email, contact_person, status) 
                             VALUES (?, ?, ?, ?, 'Active') 
                             ON DUPLICATE KEY UPDATE phone = VALUES(phone)");
    $stmtSup->execute([$sup['name'], $sup['phone'], $sup['email'], $sup['contact']]);
}
echo "✓ Additional suppliers verified.\n";

// Seed additional batches
$medRows = $pdo->query("SELECT id FROM medicines LIMIT 6")->fetchAll(\PDO::FETCH_COLUMN);
$supId = (int)$pdo->query("SELECT id FROM suppliers LIMIT 1")->fetchColumn();

if (!empty($medRows) && $supId) {
    foreach ($medRows as $idx => $mId) {
        $batchNum = 'BATCH-2026-' . sprintf('%03d', $idx + 1);
        $expiry = date('Y-m-d', strtotime('+' . (6 + $idx * 3) . ' months'));
        $stmtB = $pdo->prepare("INSERT INTO medicine_batches (medicine_id, supplier_id, batch_number, expiry_date, quantity_received, quantity_remaining, purchase_price, selling_price, status) 
                                VALUES (?, ?, ?, ?, 100, 100, 15.00, 25.00, 'Available') 
                                ON DUPLICATE KEY UPDATE quantity_remaining = VALUES(quantity_remaining)");
        $stmtB->execute([$mId, $supId, $batchNum, $expiry]);
    }
}
echo "✓ Additional medicine batches verified.\n";

// 7. Seed additional beds
$roomRows = $pdo->query("SELECT id FROM rooms LIMIT 5")->fetchAll(\PDO::FETCH_COLUMN);
if (!empty($roomRows)) {
    foreach ($roomRows as $rIdx => $rId) {
        for ($b = 1; $b <= 3; $b++) {
            $bedNum = 'BED-' . $rId . '-0' . $b;
            $stmtBed = $pdo->prepare("INSERT INTO beds (room_id, bed_number, status, notes) 
                                      VALUES (?, ?, 'Available', 'سرير مجهز بنظام نداء ومراقبة') 
                                      ON DUPLICATE KEY UPDATE status = VALUES(status)");
            $stmtBed->execute([$rId, $bedNum]);
        }
    }
}
echo "✓ Additional inpatient beds provisioned.\n";

echo "Seeding completed successfully!\n";
