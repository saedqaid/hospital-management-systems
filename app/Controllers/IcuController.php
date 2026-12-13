<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Services\IcuService;
use Exception;

class IcuController extends Controller
{
    private Database $db;
    private IcuService $icuService;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->icuService = new IcuService();
    }

    /**
     * ICU Command Center & Dashboard
     */
    public function index(): void
    {
        $this->requireRole(['admin', 'doctor', 'nurse']);

        $activePatients = $this->icuService->getActiveIcuPatients();
        $availableDevices = $this->icuService->getAvailableDevices();

        // Statistics
        $totalIcuBeds = (int)$this->db->fetchColumn(
            "SELECT COUNT(*) FROM beds b JOIN rooms r ON b.room_id = r.id WHERE r.room_type = 'ICU'"
        );
        if ($totalIcuBeds === 0) {
            $totalIcuBeds = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM beds");
        }

        $occupiedIcuBeds = count($activePatients);
        $ventilatedCount = count(array_filter($activePatients, fn($p) => $p['ventilator_status'] !== 'None'));

        $this->view('icu/index', [
            'pageTitle'         => 'وحدة العناية المركزة (ICU) — شاشة المراقبة السريرية',
            'activePatients'    => $activePatients,
            'availableDevices'  => $availableDevices,
            'totalIcuBeds'      => $totalIcuBeds,
            'occupiedIcuBeds'   => $occupiedIcuBeds,
            'availableIcuBeds'  => max(0, $totalIcuBeds - $occupiedIcuBeds),
            'ventilatedCount'   => $ventilatedCount
        ]);
    }

    /**
     * Form to admit patient to ICU
     */
    public function create(): void
    {
        $this->requireRole(['admin', 'doctor', 'nurse']);

        $patients = $this->db->fetchAll("SELECT id, patient_number, first_name, last_name, phone FROM patients WHERE status = 'Active' ORDER BY first_name ASC");
        
        // Find available ICU beds or any available beds
        $beds = $this->db->fetchAll(
            "SELECT b.id, b.bed_number, r.room_number, r.room_type, r.daily_rate
             FROM beds b
             JOIN rooms r ON b.room_id = r.id
             WHERE b.status = 'Available'
             ORDER BY (r.room_type = 'ICU') DESC, r.room_number, b.bed_number"
        );

        $doctors = $this->db->fetchAll(
            "SELECT d.id, u.first_name, u.last_name, d.specialization
             FROM doctors d
             JOIN users u ON d.user_id = u.id
             WHERE d.status = 'Active'"
        );

        $this->view('icu/create', [
            'pageTitle' => 'دخول مريض جديد إلى العناية المركزة (ICU Admission)',
            'patients'  => $patients,
            'beds'      => $beds,
            'doctors'   => $doctors
        ]);
    }

    /**
     * Store new ICU Admission
     */
    public function store(): void
    {
        $this->requireRole(['admin', 'doctor']);

        $patientId = (int)$this->post('patient_id');
        $bedId = (int)$this->post('bed_id');
        $doctorId = (int)$this->post('doctor_id');
        $ventilatorStatus = $this->post('ventilator_status', 'None');
        $apache2 = $this->post('apache2_initial') !== '' ? (int)$this->post('apache2_initial') : null;
        $sofa = $this->post('sofa_initial') !== '' ? (int)$this->post('sofa_initial') : null;

        if (!$patientId || !$bedId || !$doctorId) {
            Session::setFlash('error', 'يرجى اختيار المريض والسرير والطبيب المسؤول');
            $this->redirect('icu/create');
            return;
        }

        try {
            $result = $this->icuService->admitPatientToIcu(
                $patientId,
                $bedId,
                $doctorId,
                null,
                null,
                $ventilatorStatus,
                $apache2,
                $sofa,
                Auth::id() ?: 1
            );

            Session::setFlash('success', "تم إدخال المريض بنجاح إلى العناية المركزة برقم دخول: {$result['admission_number']}");
            $this->redirect("icu/{$result['icu_admission_id']}");
        } catch (Exception $e) {
            Session::setFlash('error', 'خطأ في عملية الدخول: ' . $e->getMessage());
            $this->redirect('icu/create');
        }
    }

    /**
     * Bedside Monitor & Clinical Detail Workspace
     */
    public function show(string $id): void
    {
        $this->requireRole(['admin', 'doctor', 'nurse']);
        $icuAdmissionId = (int)$id;

        $details = $this->icuService->getIcuAdmissionDetails($icuAdmissionId);
        if (!$details) {
            Session::setFlash('error', 'سجل العناية المركزة غير موجود');
            $this->redirect('icu');
            return;
        }

        $availableDevices = $this->icuService->getAvailableDevices();
        $availableBeds = $this->db->fetchAll(
            "SELECT b.id, b.bed_number, r.room_number, r.room_type 
             FROM beds b JOIN rooms r ON b.room_id = r.id 
             WHERE b.status = 'Available' AND r.room_type != 'ICU'"
        );

        $this->view('icu/show', [
            'pageTitle'        => "شاشة المراقبة السريرية — سرير {$details['admission']['bed_number']}",
            'admission'        => $details['admission'],
            'charts'           => $details['charts'],
            'devices'          => $details['devices'],
            'scores'           => $details['scores'],
            'events'           => $details['events'],
            'availableDevices' => $availableDevices,
            'availableBeds'    => $availableBeds
        ]);
    }

    /**
     * Record hourly bedside vital chart
     */
    public function addChart(string $id): void
    {
        $this->requireRole(['admin', 'doctor', 'nurse']);
        $icuAdmissionId = (int)$id;

        $data = [
            'recorded_at'        => $this->post('recorded_at') ?: date('Y-m-d H:i:s'),
            'temperature_c'      => $this->post('temperature_c') !== '' ? (float)$this->post('temperature_c') : null,
            'heart_rate'         => $this->post('heart_rate') !== '' ? (int)$this->post('heart_rate') : null,
            'systolic_bp'        => $this->post('systolic_bp') !== '' ? (int)$this->post('systolic_bp') : null,
            'diastolic_bp'       => $this->post('diastolic_bp') !== '' ? (int)$this->post('diastolic_bp') : null,
            'respiratory_rate'   => $this->post('respiratory_rate') !== '' ? (int)$this->post('respiratory_rate') : null,
            'spo2'               => $this->post('spo2') !== '' ? (float)$this->post('spo2') : null,
            'fio2_percent'       => $this->post('fio2_percent') !== '' ? (int)$this->post('fio2_percent') : null,
            'gcs_eye'            => $this->post('gcs_eye') !== '' ? (int)$this->post('gcs_eye') : null,
            'gcs_verbal'         => $this->post('gcs_verbal') !== '' ? (int)$this->post('gcs_verbal') : null,
            'gcs_motor'          => $this->post('gcs_motor') !== '' ? (int)$this->post('gcs_motor') : null,
            'pupils'             => $this->post('pupils') ?: null,
            'iv_fluids_ml'       => (int)($this->post('iv_fluids_ml') ?? 0),
            'blood_products_ml'  => (int)($this->post('blood_products_ml') ?? 0),
            'urine_output_ml'    => (int)($this->post('urine_output_ml') ?? 0),
            'drain_output_ml'    => (int)($this->post('drain_output_ml') ?? 0),
            'blood_glucose_mgdl' => $this->post('blood_glucose_mgdl') !== '' ? (float)$this->post('blood_glucose_mgdl') : null,
            'clinical_notes'     => $this->post('clinical_notes') ?: null
        ];

        try {
            $res = $this->icuService->recordHourlyChart($icuAdmissionId, $data, Auth::id() ?: 1);
            if ($res['is_critical']) {
                Session::setFlash('warning', "تم حفظ القراءات! تنبيه سريري: " . implode(', ', $res['alerts']));
            } else {
                Session::setFlash('success', 'تم تسجيل المؤشرات الحيوية السريرية بنجاح');
            }
        } catch (Exception $e) {
            Session::setFlash('error', 'خطأ في حفظ المؤشرات: ' . $e->getMessage());
        }

        $this->redirect("icu/{$icuAdmissionId}");
    }

    /**
     * Attach life-support device
     */
    public function assignDevice(string $id): void
    {
        $this->requireRole(['admin', 'doctor', 'nurse']);
        $icuAdmissionId = (int)$id;

        $deviceId = (int)$this->post('device_id');
        $settings = $this->post('settings');

        try {
            $res = $this->icuService->assignDevice($icuAdmissionId, $deviceId, $settings, Auth::id() ?: 1);
            Session::setFlash('success', "تم توصيل الجهاز بنجاح: {$res['device_code']} ({$res['model']})");
        } catch (Exception $e) {
            Session::setFlash('error', 'خطأ في توصيل الجهاز: ' . $e->getMessage());
        }

        $this->redirect("icu/{$icuAdmissionId}");
    }

    /**
     * Detach life-support device
     */
    public function removeDevice(string $id, string $assignmentId): void
    {
        $this->requireRole(['admin', 'doctor', 'nurse']);
        $icuAdmissionId = (int)$id;
        $assignId = (int)$assignmentId;

        try {
            $this->icuService->removeDevice($assignId, Auth::id() ?: 1);
            Session::setFlash('success', 'تم فصل الجهاز بنجاح وإعادته للجاهزية');
        } catch (Exception $e) {
            Session::setFlash('error', 'خطأ في فصل الجهاز: ' . $e->getMessage());
        }

        $this->redirect("icu/{$icuAdmissionId}");
    }

    /**
     * Calculate Clinical Score (SOFA / APACHE II)
     */
    public function calculateScore(string $id): void
    {
        $this->requireRole(['admin', 'doctor']);
        $icuAdmissionId = (int)$id;

        $scoreType = $this->post('score_type');

        try {
            if ($scoreType === 'SOFA') {
                $resp = (int)$this->post('sofa_resp', 0);
                $coag = (int)$this->post('sofa_coag', 0);
                $liv  = (int)$this->post('sofa_liver', 0);
                $card = (int)$this->post('sofa_cardio', 0);
                $cns  = (int)$this->post('sofa_cns', 0);
                $ren  = (int)$this->post('sofa_renal', 0);

                $res = $this->icuService->calculateSofaScore($icuAdmissionId, $resp, $coag, $liv, $card, $cns, $ren, Auth::id() ?: 1);
                Session::setFlash('success', "تم حساب مقياس SOFA بنجاح: النتيجة {$res['score']}/24 (نسبة الوفيات المتوقعة: {$res['mortality']}%)");
            } elseif ($scoreType === 'APACHE_II') {
                $aps = (int)$this->post('apache_aps', 0);
                $age = (int)$this->post('apache_age', 0);
                $chr = (int)$this->post('apache_chronic', 0);

                $res = $this->icuService->calculateApache2Score($icuAdmissionId, $aps, $age, $chr, Auth::id() ?: 1);
                Session::setFlash('success', "تم حساب مقياس APACHE II بنجاح: النتيجة {$res['score']}/71 (نسبة الوفيات المتوقعة: {$res['mortality']}%)");
            }
        } catch (Exception $e) {
            Session::setFlash('error', 'خطأ في احتساب المقياس السريري: ' . $e->getMessage());
        }

        $this->redirect("icu/{$icuAdmissionId}");
    }

    /**
     * Log emergency procedure or critical event
     */
    public function logEvent(string $id): void
    {
        $this->requireRole(['admin', 'doctor', 'nurse']);
        $icuAdmissionId = (int)$id;

        $type    = $this->post('event_type');
        $details = $this->post('details');
        $outcome = $this->post('outcome', 'Stabilized');

        if (empty($type) || empty($details)) {
            Session::setFlash('error', 'يرجى تحديد نوع الحدث والتفاصيل');
            $this->redirect("icu/{$icuAdmissionId}");
            return;
        }

        try {
            $this->icuService->logIcuEvent($icuAdmissionId, $type, $details, $outcome, Auth::id() ?: 1);
            Session::setFlash('success', "تم توثيق الحدث الطارئ: {$type}");
        } catch (Exception $e) {
            Session::setFlash('error', 'خطأ في توثيق الحدث: ' . $e->getMessage());
        }

        $this->redirect("icu/{$icuAdmissionId}");
    }

    /**
     * Add or update ICU Care Plan
     */
    public function addCarePlan(string $id): void
    {
        $this->requireRole(['admin', 'doctor']);
        $icuAdmissionId = (int)$id;

        $data = [
            'plan_date'            => $this->post('plan_date') ?: date('Y-m-d'),
            'target_goals'         => $this->post('target_goals') ?: 'Supportive critical care',
            'ventilation_strategy' => $this->post('ventilation_strategy'),
            'sedation_target'      => $this->post('sedation_target'),
            'nutrition_plan'       => $this->post('nutrition_plan'),
            'fluid_balance_target' => $this->post('fluid_balance_target'),
            'weaning_readiness'    => $this->post('weaning_readiness', 'Not Ready'),
            'code_status'          => $this->post('code_status', 'Full Code')
        ];

        try {
            $this->icuService->saveCarePlan($icuAdmissionId, $data, Auth::id() ?: 1);
            Session::setFlash('success', 'تم حفظ خطة الرعاية السريرية المركزة (ICU Care Plan) بنجاح');
        } catch (Exception $e) {
            Session::setFlash('error', 'خطأ في حفظ خطة الرعاية: ' . $e->getMessage());
        }

        $this->redirect("icu/{$icuAdmissionId}");
    }

    /**
     * Discharge or Step Down patient from ICU
     */
    public function discharge(string $id): void
    {
        $this->requireRole(['admin', 'doctor']);
        $icuAdmissionId = (int)$id;

        $disposition = $this->post('discharge_disposition', 'Ward');
        $newWardBedId = $this->post('new_bed_id') ? (int)$this->post('new_bed_id') : null;
        $summary = $this->post('discharge_summary');

        try {
            $res = $this->icuService->dischargeOrStepDown($icuAdmissionId, $disposition, $newWardBedId, $summary, Auth::id() ?: 1);
            Session::setFlash('success', "تم إنهاء إقامة المريض بالعناية المركزة ({$res['status']}) وإرسال السرير للتعقيم والفوترة");
            $this->redirect('icu');
        } catch (Exception $e) {
            Session::setFlash('error', 'خطأ في خروج المريض: ' . $e->getMessage());
            $this->redirect("icu/{$icuAdmissionId}");
        }
    }
}
