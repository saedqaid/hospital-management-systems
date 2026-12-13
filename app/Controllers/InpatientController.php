<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Validator;

class InpatientController extends Controller
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * List all inpatient admissions and ward bed occupancy
     */
    public function index(): void
    {
        $this->requireRole(['admin', 'doctor', 'nurse', 'receptionist']);

        $status = $this->input('status', 'Admitted');
        $params = [];
        $sql = "SELECT adm.*, 
                       p.first_name AS patient_first_name, p.last_name AS patient_last_name, p.patient_number, p.phone AS patient_phone,
                       CONCAT(u.first_name, ' ', u.last_name) AS doctor_name,
                       d.specialization AS doctor_specialization,
                       b.bed_number, r.room_number, r.room_type, w.name AS ward_name
                FROM admissions adm
                JOIN patients p ON adm.patient_id = p.id
                JOIN doctors d ON adm.doctor_id = d.id
                JOIN users u ON d.user_id = u.id
                JOIN beds b ON adm.bed_id = b.id
                JOIN rooms r ON b.room_id = r.id
                JOIN wards w ON r.ward_id = w.id";

        if (!empty($status)) {
            $sql .= " WHERE adm.status = ?";
            $params[] = $status;
        }

        $sql .= " ORDER BY adm.admission_date DESC";
        $admissions = $this->db->fetchAll($sql, $params);

        // Bed occupancy statistics
        $bedStats = $this->db->fetchOne("
            SELECT COUNT(*) AS total_beds,
                   SUM(CASE WHEN status = 'Occupied' THEN 1 ELSE 0 END) AS occupied_beds,
                   SUM(CASE WHEN status = 'Available' THEN 1 ELSE 0 END) AS available_beds,
                   SUM(CASE WHEN status = 'Maintenance' THEN 1 ELSE 0 END) AS maintenance_beds
            FROM beds
        ");

        $this->view('inpatient/index', [
            'pageTitle'  => 'إدارة التنويم والأجنحة والأسرة',
            'admissions' => $admissions,
            'bedStats'   => $bedStats,
            'status'     => $status,
        ]);
    }

    /**
     * Show form to admit a patient to an available bed
     */
    public function create(): void
    {
        $this->requireRole(['admin', 'doctor', 'receptionist']);

        $patients = $this->db->fetchAll("SELECT id, patient_number, first_name, last_name FROM patients WHERE status = 'Active' ORDER BY first_name");
        $doctors = $this->db->fetchAll("SELECT d.id, u.first_name, u.last_name, d.specialization FROM doctors d JOIN users u ON d.user_id = u.id ORDER BY u.first_name");
        
        // ONLY AVAILABLE BEDS
        $availableBeds = $this->db->fetchAll("
            SELECT b.id, b.bed_number, r.room_number, r.room_type, r.daily_rate, w.name AS ward_name
            FROM beds b
            JOIN rooms r ON b.room_id = r.id
            JOIN wards w ON r.ward_id = w.id
            WHERE b.status = 'Available'
            ORDER BY w.name, r.room_number, b.bed_number
        ");

        $this->view('inpatient/create', [
            'pageTitle'     => 'تسجيل تنويم مريض بالمستشفى',
            'patients'      => $patients,
            'doctors'       => $doctors,
            'availableBeds' => $availableBeds,
            'preselectedPatientId' => (int)$this->input('patient_id', 0),
        ]);
    }

    /**
     * Store new admission and lock bed atomically
     */
    public function store(): void
    {
        $this->requireRole(['admin', 'doctor', 'receptionist']);
        Csrf::check();

        $data = $this->allInput();
        $validator = Validator::make($data)
            ->required('patient_id', 'المريض')
            ->required('doctor_id', 'الطبيب المشرف')
            ->required('bed_id', 'السرير')
            ->required('reason', 'سبب التنويم');

        if ($validator->fails()) {
            $this->setFlash('error', $validator->firstError() ?? 'يرجى إكمال بيانات نموذج التنويم');
            $this->redirect('inpatient/create');
            return;
        }

        $bedId = (int)$data['bed_id'];

        try {
            $bedService = new \App\Services\BedManagementService();
            $result = $bedService->admitPatient(
                (int)$data['patient_id'],
                (int)$data['doctor_id'],
                $bedId,
                $data['admission_type'] ?? 'Elective',
                trim($data['reason']),
                (int)Auth::id()
            );

            // Notify attending doctor
            try {
                $p = $this->db->fetchOne("SELECT CONCAT(first_name, ' ', last_name) AS name FROM patients WHERE id = ?", [(int)$data['patient_id']]);
                $notifService = new \App\Services\NotificationService();
                $notifService->notifyAdmissionEvent($result['admission_id'], (int)$data['doctor_id'], $p['name'] ?? 'Patient', (string)$result['bed_number']);
            } catch (\Exception $ne) {}

            $this->setFlash('success', "تم تنويم المريض بنجاح وتخصيص السرير برقم إشغال {$result['admission_number']}");
            $this->redirect('inpatient/' . $result['admission_id']);
        } catch (\Exception $e) {
            $this->setFlash('error', 'حدث خطأ أثناء إجراء التنويم: ' . $e->getMessage());
            $this->redirect('inpatient/create');
        }
    }

    /**
     * Show admission details, nursing charts, and MAR
     */
    public function show(int|string $id): void
    {
        $this->requireRole(['admin', 'doctor', 'nurse', 'receptionist']);
        $admId = (int)$id;

        $admission = $this->db->fetchOne("
            SELECT adm.*, 
                   p.first_name AS patient_first_name, p.last_name AS patient_last_name, p.patient_number,
                   p.gender AS patient_gender, p.date_of_birth AS patient_dob, p.blood_type AS patient_blood_type,
                   p.phone AS patient_phone,
                   CONCAT(u.first_name, ' ', u.last_name) AS doctor_name,
                   d.specialization AS doctor_specialization,
                   b.bed_number, r.room_number, r.room_type, r.daily_rate, w.name AS ward_name
            FROM admissions adm
            JOIN patients p ON adm.patient_id = p.id
            JOIN doctors d ON adm.doctor_id = d.id
            JOIN users u ON d.user_id = u.id
            JOIN beds b ON adm.bed_id = b.id
            JOIN rooms r ON b.room_id = r.id
            JOIN wards w ON r.ward_id = w.id
            WHERE adm.id = ?
        ", [$admId]);

        if (!$admission) {
            $this->setFlash('error', 'سجل التنويم غير موجود');
            $this->redirect('inpatient');
            return;
        }

        // Fetch nursing notes
        $nursingNotes = $this->db->fetchAll("
            SELECT nn.*, CONCAT(u.first_name, ' ', u.last_name) AS nurse_name
            FROM nursing_notes nn
            JOIN users u ON nn.nurse_id = u.id
            WHERE nn.admission_id = ?
            ORDER BY nn.created_at DESC
        ", [$admId]);

        // Fetch medication administration record (MAR)
        $medAdmins = $this->db->fetchAll("
            SELECT ma.*, m.brand_name, m.generic_name, CONCAT(u.first_name, ' ', u.last_name) AS nurse_name
            FROM medication_administrations ma
            JOIN medicines m ON ma.medicine_id = m.id
            LEFT JOIN users u ON ma.administered_by = u.id
            WHERE ma.admission_id = ?
            ORDER BY ma.scheduled_time DESC
        ", [$admId]);

        $medicines = $this->db->fetchAll("SELECT id, brand_name, generic_name, strength FROM medicines WHERE status = 'Available' ORDER BY brand_name");

        $this->view('inpatient/show', [
            'pageTitle'    => 'ملف التنويم والتمريض #' . $admission['admission_number'],
            'admission'    => $admission,
            'nursingNotes' => $nursingNotes,
            'medAdmins'    => $medAdmins,
            'medicines'    => $medicines,
        ]);
    }

    /**
     * Add nursing note
     */
    public function addNursingNote(int|string $id): void
    {
        $this->requireRole(['admin', 'nurse', 'doctor']);
        Csrf::check();

        $admId = (int)$id;
        $content = trim($_POST['content'] ?? '');
        $noteType = $_POST['note_type'] ?? 'General';

        if (!empty($content)) {
            $adm = $this->db->fetchOne("SELECT patient_id FROM admissions WHERE id = ?", [$admId]);
            if ($adm) {
                $this->db->execute("
                    INSERT INTO nursing_notes (admission_id, patient_id, nurse_id, note_type, content, created_at)
                    VALUES (?, ?, ?, ?, ?, NOW())
                ", [$admId, (int)$adm['patient_id'], (int)Auth::id(), $noteType, $content]);
                $this->setFlash('success', 'تم تسجيل الملاحظة التمريضية بنجاح');
            }
        }

        $this->redirect('inpatient/' . $admId);
    }

    /**
     * Record medication administration (MAR)
     */
    public function recordMedication(int|string $id): void
    {
        $this->requireRole(['admin', 'nurse', 'doctor']);
        Csrf::check();

        $admId = (int)$id;
        $medicineId = (int)($_POST['medicine_id'] ?? 0);
        $dose = trim($_POST['dose_given'] ?? '');
        $route = $_POST['route'] ?? 'Oral';

        if ($medicineId > 0 && !empty($dose)) {
            $adm = $this->db->fetchOne("SELECT patient_id FROM admissions WHERE id = ?", [$admId]);
            if ($adm) {
                $this->db->execute("
                    INSERT INTO medication_administrations 
                    (patient_id, admission_id, medicine_id, dose_given, route, scheduled_time, administered_at, administered_by, status, notes)
                    VALUES (?, ?, ?, ?, ?, NOW(), NOW(), ?, 'Given', ?)
                ", [$adm['patient_id'], $admId, $medicineId, $dose, $route, (int)Auth::id(), trim($_POST['notes'] ?? '')]);
                $this->setFlash('success', 'تم توثيق إعطاء الجرعة الدوائية بنجاح في سجل التمريض');
            }
        }

        $this->redirect('inpatient/' . $admId);
    }

    /**
     * Discharge patient and release bed
     */
    public function discharge(int|string $id): void
    {
        $this->requireRole(['admin', 'doctor']);
        Csrf::check();

        $admId = (int)$id;
        $summary = trim($_POST['discharge_summary'] ?? '');
        $condition = $_POST['discharge_condition'] ?? 'Recovered';

        try {
            $bedService = new \App\Services\BedManagementService();
            $bedService->dischargePatient($admId, $condition, $summary, (int)Auth::id());

            // Auto-capture Bed Day Charge
            try {
                $chargeService = new \App\Services\ChargeCaptureService();
                $chargeService->captureBedDayCharge($admId, 1, (int)Auth::id());
            } catch (\Exception $ce) {
                \App\Core\Logger::warning("Could not auto-capture bed day charge: " . $ce->getMessage());
            }

            $this->setFlash('success', 'تم خروج المريض رسمياً وإخلاء السرير وتوثيق رسوم الإقامة بنجاح');
            $this->redirect('inpatient/' . $admId);
        } catch (\Exception $e) {
            $this->setFlash('error', 'حدث خطأ أثناء إجراء الخروج: ' . $e->getMessage());
            $this->redirect('inpatient/' . $admId);
        }
    }
}
