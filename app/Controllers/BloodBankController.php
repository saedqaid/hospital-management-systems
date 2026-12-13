<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Services\BloodBankService;
use Exception;

class BloodBankController extends Controller
{
    private Database $db;
    private BloodBankService $bloodBankService;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->bloodBankService = new BloodBankService();
    }

    /**
     * Blood Bank Overview Dashboard
     */
    public function index(): void
    {
        $this->requireRole(['admin', 'doctor', 'lab_staff', 'nurse']);

        $summary = $this->bloodBankService->getInventorySummary();
        $expiring = $this->bloodBankService->getExpiringUnits(7);

        $totalUnits = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM blood_units WHERE status = 'Available'");
        $totalDonors = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM blood_donors");
        $activeReservations = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM blood_reservations WHERE status = 'Active'");
        $transfusionsToday = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM blood_transfusions WHERE DATE(started_at) = CURDATE()");
        $recentTransfusions = $this->db->fetchAll(
            "SELECT bt.*, p.first_name AS patient_first, p.last_name AS patient_last, p.patient_number,
                    bu.blood_group, bu.component_type, bu.unit_number
             FROM blood_transfusions bt
             JOIN patients p ON bt.patient_id = p.id
             JOIN blood_units bu ON bt.unit_id = bu.id
             ORDER BY bt.id DESC LIMIT 5"
        );

        $this->view('blood_bank/index', [
            'pageTitle'           => 'بنك الدم وطب نقل الدم — لوحة المراقبة المركزية',
            'inventoryMatrix'     => $summary['matrix'],
            'expiringUnits'       => $expiring,
            'totalUnits'          => $totalUnits,
            'totalDonors'         => $totalDonors,
            'activeReservations'  => $activeReservations,
            'transfusionsToday'   => $transfusionsToday,
            'recentTransfusions'  => $recentTransfusions
        ]);
    }

    /**
     * Donors Management
     */
    public function donors(): void
    {
        $this->requireRole(['admin', 'lab_staff']);

        $search = trim($_GET['q'] ?? '');
        if ($search !== '') {
            $donors = $this->db->fetchAll(
                "SELECT * FROM blood_donors 
                 WHERE donor_number LIKE ? OR national_id LIKE ? OR first_name LIKE ? OR last_name LIKE ?
                 ORDER BY id DESC LIMIT 50",
                ["%{$search}%", "%{$search}%", "%{$search}%", "%{$search}%"]
            );
        } else {
            $donors = $this->db->fetchAll("SELECT * FROM blood_donors ORDER BY id DESC LIMIT 50");
        }

        $this->view('blood_bank/donors', [
            'pageTitle' => 'سجل المتبرعين بالدم — Blood Donors Registry',
            'donors'    => $donors,
            'search'    => $search
        ]);
    }

    /**
     * Store new donor
     */
    public function storeDonor(): void
    {
        $this->requireRole(['admin', 'lab_staff']);

        try {
            $data = [
                'first_name'         => trim($_POST['first_name'] ?? ''),
                'last_name'          => trim($_POST['last_name'] ?? ''),
                'gender'             => $_POST['gender'] ?? 'Male',
                'date_of_birth'      => $_POST['date_of_birth'] ?? '',
                'national_id'        => trim($_POST['national_id'] ?? ''),
                'blood_group'        => $_POST['blood_group'] ?? 'O+',
                'phone'              => trim($_POST['phone'] ?? ''),
                'email'              => trim($_POST['email'] ?? ''),
                'eligibility_status' => $_POST['eligibility_status'] ?? 'Eligible'
            ];

            if (empty($data['first_name']) || empty($data['national_id']) || empty($data['date_of_birth'])) {
                throw new Exception("جميع الحقول الإلزامية للمتبرع مطلوبة.");
            }

            $userId = (int)(Auth::id() ?: 1);
            $donor = $this->bloodBankService->registerDonor($data, $userId);

            Session::setFlash('success', "تم تسجيل المتبرع بنجاح برقم: {$donor['donor_number']}");
        } catch (Exception $e) {
            Session::setFlash('error', $e->getMessage());
        }

        $this->redirect('/blood-bank/donors');
    }

    /**
     * Record donation and generate quarantined blood unit
     */
    public function storeDonation(): void
    {
        $this->requireRole(['admin', 'lab_staff']);

        try {
            $donorId = (int)($_POST['donor_id'] ?? 0);
            if ($donorId <= 0) {
                throw new Exception("معرف المتبرع غير صحيح.");
            }

            $data = [
                'donation_type'   => $_POST['donation_type'] ?? 'Allogeneic',
                'component_type'  => $_POST['component_type'] ?? 'Packed RBCs',
                'volume_ml'       => (int)($_POST['volume_ml'] ?? 450),
                'systolic_bp'     => !empty($_POST['systolic_bp']) ? (int)$_POST['systolic_bp'] : null,
                'diastolic_bp'    => !empty($_POST['diastolic_bp']) ? (int)$_POST['diastolic_bp'] : null,
                'pulse'           => !empty($_POST['pulse']) ? (int)$_POST['pulse'] : null,
                'temperature_c'   => !empty($_POST['temperature_c']) ? (float)$_POST['temperature_c'] : null,
                'hemoglobin_g_dl' => !empty($_POST['hemoglobin_g_dl']) ? (float)$_POST['hemoglobin_g_dl'] : null,
                'screening_notes' => trim($_POST['screening_notes'] ?? '')
            ];

            $userId = (int)(Auth::id() ?: 1);
            $result = $this->bloodBankService->recordDonation($donorId, $data, $userId);

            if ($result['screening_status'] === 'Passed') {
                Session::setFlash('success', "تم تسجيل التبرع ({$result['donation_number']}) وإنشاء وحدة الدم المحجورة رقم: {$result['unit']['unit_number']}");
            } else {
                Session::setFlash('warning', "تم تسجيل التبرع برقم: {$result['donation_number']} لكن لم يجتز الفحص المبدئي وتم استبعاده.");
            }
        } catch (Exception $e) {
            Session::setFlash('error', $e->getMessage());
        }

        $this->redirect('/blood-bank/donors');
    }

    /**
     * Blood Units Inventory & Screening Workbench
     */
    public function units(): void
    {
        $this->requireRole(['admin', 'lab_staff']);

        $statusFilter = $_GET['status'] ?? '';
        $groupFilter = $_GET['group'] ?? '';

        $sql = "SELECT bu.*, bd.first_name, bd.last_name, bd.donor_number
                FROM blood_units bu
                LEFT JOIN blood_donations bdn ON bu.donation_id = bdn.id
                LEFT JOIN blood_donors bd ON bdn.donor_id = bd.id
                WHERE 1=1";
        $params = [];

        if ($statusFilter !== '') {
            $sql .= " AND bu.status = ?";
            $params[] = $statusFilter;
        }
        if ($groupFilter !== '') {
            $sql .= " AND bu.blood_group = ?";
            $params[] = $groupFilter;
        }

        $sql .= " ORDER BY bu.id DESC LIMIT 100";
        $units = $this->db->fetchAll($sql, $params);

        $this->view('blood_bank/units', [
            'pageTitle'    => 'مخزون وحدات الدم وفحص الفيروسات — Blood Inventory & Screening',
            'units'        => $units,
            'statusFilter' => $statusFilter,
            'groupFilter'  => $groupFilter
        ]);
    }

    /**
     * Record infectious screening tests for a quarantined unit
     */
    public function recordScreening(int $unitId): void
    {
        $this->requireRole(['admin', 'lab_staff']);

        try {
            $tests = [
                'hiv_status'      => $_POST['hiv_status'] ?? 'Non-Reactive',
                'hbv_status'      => $_POST['hbv_status'] ?? 'Non-Reactive',
                'hcv_status'      => $_POST['hcv_status'] ?? 'Non-Reactive',
                'syphilis_status' => $_POST['syphilis_status'] ?? 'Non-Reactive',
                'malaria_status'  => $_POST['malaria_status'] ?? 'Negative',
                'notes'           => trim($_POST['notes'] ?? '')
            ];

            $userId = (int)(Auth::id() ?: 1);
            $res = $this->bloodBankService->recordScreeningTests($unitId, $tests, $userId, $userId);

            if ($res['overall_result'] === 'Cleared') {
                Session::setFlash('success', "تم اعتماد فحص الفيروسات بنجاح. أصبحت الوحدة متاحة للصرف (Available).");
            } else {
                Session::setFlash('error', "تنبيه خطير: لم تجتز الوحدة الفحص الفيروسي وتم إتلافها واستبعادها (Discarded) فوراً.");
            }
        } catch (Exception $e) {
            Session::setFlash('error', $e->getMessage());
        }

        $this->redirect('/blood-bank/units');
    }

    /**
     * Crossmatch & Compatibility Workbench
     */
    public function crossmatch(): void
    {
        $this->requireRole(['admin', 'doctor', 'lab_staff']);

        // Fetch pending clinical orders for blood products
        $pendingOrders = $this->db->fetchAll(
            "SELECT co.*, p.first_name, p.last_name, p.patient_number, p.blood_type, ce.encounter_number
             FROM clinical_orders co
             JOIN patients p ON co.patient_id = p.id
             JOIN clinical_encounters ce ON co.encounter_id = ce.id
             WHERE co.order_type = 'BLOOD' AND co.status IN ('Ordered', 'Accepted', 'In Progress')
             ORDER BY co.id DESC"
        );

        // Fetch available cleared units
        $availableUnits = $this->db->fetchAll(
            "SELECT * FROM blood_units WHERE status = 'Available' AND testing_status = 'Cleared' ORDER BY blood_group ASC, expiry_date ASC"
        );

        // Recent crossmatch tests
        $recentCrossmatches = $this->db->fetchAll(
            "SELECT bx.*, p.first_name, p.last_name, p.patient_number, bu.unit_number, bu.component_type,
                    br.status AS reservation_status, br.id AS reservation_id
             FROM blood_crossmatches bx
             JOIN patients p ON bx.patient_id = p.id
             JOIN blood_units bu ON bx.unit_id = bu.id
             LEFT JOIN blood_reservations br ON br.crossmatch_id = bx.id
             ORDER BY bx.id DESC LIMIT 20"
        );

        // Available active reservations ready for issuing
        $activeReservations = $this->db->fetchAll(
            "SELECT br.*, p.first_name, p.last_name, p.patient_number, p.blood_type AS patient_blood_type,
                    bu.unit_number, bu.blood_group, bu.component_type, ce.encounter_number
             FROM blood_reservations br
             JOIN patients p ON br.patient_id = p.id
             JOIN blood_units bu ON br.unit_id = bu.id
             JOIN clinical_encounters ce ON br.encounter_id = ce.id
             WHERE br.status = 'Active' AND br.expires_at > NOW()
             ORDER BY br.id DESC"
        );

        $clinicalStaff = $this->db->fetchAll(
            "SELECT u.id, u.first_name, u.last_name, r.name AS role 
             FROM users u 
             JOIN roles r ON u.role_id = r.id 
             WHERE r.name IN ('doctor', 'nurse', 'lab_staff') 
             ORDER BY u.first_name ASC"
        );

        $this->view('blood_bank/crossmatch', [
            'pageTitle'          => 'شاشة التوافق وحجز وحدات الدم — Crossmatch & Reservation',
            'pendingOrders'      => $pendingOrders,
            'availableUnits'     => $availableUnits,
            'recentCrossmatches' => $recentCrossmatches,
            'activeReservations' => $activeReservations,
            'clinicalStaff'      => $clinicalStaff
        ]);
    }

    /**
     * Perform Crossmatch & optionally reserve unit
     */
    public function storeCrossmatch(): void
    {
        $this->requireRole(['admin', 'doctor', 'lab_staff']);

        try {
            $encounterId = (int)($_POST['encounter_id'] ?? 0);
            $patientId   = (int)($_POST['patient_id'] ?? 0);
            $unitId      = (int)($_POST['unit_id'] ?? 0);
            $orderId     = !empty($_POST['clinical_order_id']) ? (int)$_POST['clinical_order_id'] : null;
            $reserveNow  = !empty($_POST['reserve_now']);

            if ($encounterId <= 0 || $patientId <= 0 || $unitId <= 0) {
                throw new Exception("معرف المعاينة، المريض، ووحدة الدم إلزامية لإجراء فحص التوافق.");
            }

            $userId = (int)(Auth::id() ?: 1);
            $xm = $this->bloodBankService->performCrossmatch(
                $encounterId,
                $patientId,
                $unitId,
                $userId,
                $orderId,
                $_POST['method'] ?? 'Major Crossmatch / Gel Card',
                $_POST['notes'] ?? null
            );

            if ($xm['is_compatible']) {
                $msg = "فحص التوافق ناجح ومطابق (Compatible): فصيلة المريض {$xm['patient_blood_group']} مع وحدة {$xm['unit_blood_group']}.";
                if ($reserveNow) {
                    $res = $this->bloodBankService->reserveUnit($xm['crossmatch_id'], $userId, 48);
                    $msg .= " تم حجز الوحدة بنجاح حتى: {$res['expires_at']}.";
                }
                Session::setFlash('success', $msg);
            } else {
                Session::setFlash('error', "تنبيه أمان حرج: فحص التوافق غير مطابق (Incompatible) تماماً! فصيلة المريض {$xm['patient_blood_group']} غير متوافقة مع وحدة {$xm['unit_blood_group']}. يمنع صرف هذه الوحدة.");
            }
        } catch (Exception $e) {
            Session::setFlash('error', $e->getMessage());
        }

        $this->redirect('/blood-bank/crossmatch');
    }

    /**
     * Issue reserved blood unit (Dual Sign-Off)
     */
    public function issue(): void
    {
        $this->requireRole(['admin', 'lab_staff']);

        try {
            $reservationId  = (int)($_POST['reservation_id'] ?? 0);
            $receivedById   = (int)($_POST['received_by'] ?? 0);

            if ($reservationId <= 0 || $receivedById <= 0) {
                throw new Exception("معرف الحجز والمستلم إلزامي لتنفيذ الصرف المزدوج.");
            }

            $issuedById = (int)(Auth::id() ?: 1);
            $checklist = [
                'bag_integrity_checked'   => !empty($_POST['chk_integrity']),
                'expiry_verified'         => !empty($_POST['chk_expiry']),
                'patient_id_dual_checked' => !empty($_POST['chk_identity']),
                'blood_group_matched'     => !empty($_POST['chk_group'])
            ];

            $issue = $this->bloodBankService->issueUnit($reservationId, $issuedById, $receivedById, $checklist);

            Session::setFlash('success', "تم صرف وحدة الدم بنجاح (Issue ID: #{$issue['issue_id']}). الوحدة جاهزة للنقل والتسريب السريري.");
        } catch (Exception $e) {
            Session::setFlash('error', $e->getMessage());
        }

        $this->redirect('/blood-bank/crossmatch');
    }

    /**
     * Bedside Transfusion Management & Monitoring
     */
    public function transfusions(): void
    {
        $this->requireRole(['admin', 'doctor', 'nurse']);

        // Units issued and ready for bedside administration
        $issuedUnits = $this->db->fetchAll(
            "SELECT bi.*, p.first_name, p.last_name, p.patient_number, p.blood_type,
                    bu.unit_number, bu.blood_group, bu.component_type,
                    u_iss.first_name AS issuer_first, u_iss.last_name AS issuer_last
             FROM blood_issues bi
             JOIN patients p ON bi.patient_id = p.id
             JOIN blood_units bu ON bi.unit_id = bu.id
             JOIN users u_iss ON bi.issued_by = u_iss.id
             LEFT JOIN blood_transfusions bt ON bt.issue_id = bi.id
             WHERE bt.id IS NULL
             ORDER BY bi.id DESC"
        );

        // Active transfusions currently in progress
        $activeTransfusions = $this->db->fetchAll(
            "SELECT bt.*, p.first_name, p.last_name, p.patient_number, p.blood_type,
                    bu.unit_number, bu.blood_group, bu.component_type,
                    n1.first_name AS nurse1_first, n1.last_name AS nurse1_last,
                    n2.first_name AS nurse2_first, n2.last_name AS nurse2_last
             FROM blood_transfusions bt
             JOIN patients p ON bt.patient_id = p.id
             JOIN blood_units bu ON bt.unit_id = bu.id
             JOIN users n1 ON bt.nurse_primary_id = n1.id
             JOIN users n2 ON bt.nurse_secondary_id = n2.id
             WHERE bt.status = 'In_Progress'
             ORDER BY bt.id DESC"
        );

        // Completed or stopped transfusions
        $transfusionHistory = $this->db->fetchAll(
            "SELECT bt.*, p.first_name, p.last_name, p.patient_number,
                    bu.unit_number, bu.blood_group, bu.component_type,
                    tr.reaction_type, tr.severity AS reaction_severity
             FROM blood_transfusions bt
             JOIN patients p ON bt.patient_id = p.id
             JOIN blood_units bu ON bt.unit_id = bu.id
             LEFT JOIN transfusion_reactions tr ON tr.transfusion_id = bt.id
             WHERE bt.status IN ('Completed', 'Stopped_Adverse_Reaction')
             ORDER BY bt.id DESC LIMIT 30"
        );

        $nurses = $this->db->fetchAll(
            "SELECT u.id, u.first_name, u.last_name 
             FROM users u 
             JOIN roles r ON u.role_id = r.id 
             WHERE r.name = 'nurse' 
             ORDER BY u.first_name ASC"
        );

        $this->view('blood_bank/transfusions', [
            'pageTitle'          => 'إعطاء ومراقبة نقل الدم السريري — Bedside Transfusion & Monitoring',
            'issuedUnits'        => $issuedUnits,
            'activeTransfusions' => $activeTransfusions,
            'transfusionHistory' => $transfusionHistory,
            'nurses'             => $nurses
        ]);
    }

    /**
     * Start bedside transfusion with dual nurse verification
     */
    public function startTransfusion(): void
    {
        $this->requireRole(['admin', 'nurse', 'doctor']);

        try {
            $issueId          = (int)($_POST['issue_id'] ?? 0);
            $nurseSecondaryId = (int)($_POST['nurse_secondary_id'] ?? 0);
            $nursePrimaryId   = (int)(Auth::id() ?: 1);

            if ($issueId <= 0 || $nurseSecondaryId <= 0) {
                throw new Exception("يلزم توقيع ممرضين اثنين مسجلين (Dual Verification) لبدء التسريب.");
            }

            $baseline = [
                'bp_sys'    => !empty($_POST['baseline_bp_sys']) ? (int)$_POST['baseline_bp_sys'] : null,
                'bp_dia'    => !empty($_POST['baseline_bp_dia']) ? (int)$_POST['baseline_bp_dia'] : null,
                'pulse'     => !empty($_POST['baseline_pulse']) ? (int)$_POST['baseline_pulse'] : null,
                'temp_c'    => !empty($_POST['baseline_temp_c']) ? (float)$_POST['baseline_temp_c'] : null,
                'resp_rate' => !empty($_POST['baseline_resp_rate']) ? (int)$_POST['baseline_resp_rate'] : null
            ];

            $res = $this->bloodBankService->startBedsideTransfusion(
                $issueId,
                $nursePrimaryId,
                $nurseSecondaryId,
                $baseline,
                $_POST['clinical_notes'] ?? null
            );

            Session::setFlash('success', "تم بدء عملية نقل الدم السريري بنجاح (Transfusion #{$res['transfusion_id']}). يرجى فحص العلامات الحيوية بعد 15 دقيقة بدقة.");
        } catch (Exception $e) {
            Session::setFlash('error', $e->getMessage());
        }

        $this->redirect('/blood-bank/transfusions');
    }

    /**
     * Record 15-Minute or Post-Transfusion vitals
     */
    public function recordVitals(int $transfusionId): void
    {
        $this->requireRole(['admin', 'nurse', 'doctor']);

        try {
            $stage = $_POST['stage'] ?? 'vitals_15m';
            $vitals = [
                'bp_sys'    => !empty($_POST['bp_sys']) ? (int)$_POST['bp_sys'] : null,
                'bp_dia'    => !empty($_POST['bp_dia']) ? (int)$_POST['bp_dia'] : null,
                'pulse'     => !empty($_POST['pulse']) ? (int)$_POST['pulse'] : null,
                'temp_c'    => !empty($_POST['temp_c']) ? (float)$_POST['temp_c'] : null,
                'resp_rate' => !empty($_POST['resp_rate']) ? (int)$_POST['resp_rate'] : null
            ];

            $userId = (int)(Auth::id() ?: 1);
            $this->bloodBankService->recordTransfusionVitals($transfusionId, $stage, $vitals, $userId);

            if ($stage === 'post_transfusion') {
                Session::setFlash('success', "تم توثيق العلامات الحيوية الختامية واكتمال عملية نقل الدم بنجاح.");
            } else {
                Session::setFlash('success', "تم توثيق علامات الـ 15 دقيقة الحيوية بنجاح.");
            }
        } catch (Exception $e) {
            Session::setFlash('error', $e->getMessage());
        }

        $this->redirect('/blood-bank/transfusions');
    }

    /**
     * Report adverse transfusion reaction immediately
     */
    public function reportReaction(int $transfusionId): void
    {
        $this->requireRole(['admin', 'doctor', 'nurse']);

        try {
            $data = [
                'reaction_type' => $_POST['reaction_type'] ?? 'Acute Hemolytic',
                'severity'      => $_POST['severity'] ?? 'Severe',
                'symptoms'      => trim($_POST['symptoms'] ?? ''),
                'action_taken'  => trim($_POST['action_taken'] ?? ''),
                'notes'         => trim($_POST['notes'] ?? '')
            ];

            if (empty($data['symptoms']) || empty($data['action_taken'])) {
                throw new Exception("الأعراض والإجراءات المتخذة إلزامية عند الإبلاغ عن تفاعل تحسسي لنقل الدم.");
            }

            $userId = (int)(Auth::id() ?: 1);
            $res = $this->bloodBankService->reportTransfusionReaction($transfusionId, $data, $userId);

            Session::setFlash('warning', "تم إيقاف نقل الدم فوراً وتسجيل تقرير التفاعل العكسي (#{$res['reaction_id']}) وإشعار الأطباء والمختبر.");
        } catch (Exception $e) {
            Session::setFlash('error', $e->getMessage());
        }

        $this->redirect('/blood-bank/transfusions');
    }
}
