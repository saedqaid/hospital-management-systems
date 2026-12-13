<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Models\EmergencyVisit;

class EmergencyController extends Controller
{
    private EmergencyVisit $erModel;
    protected Database $db;

    public function __construct()
    {
        $this->requireAuth();
        $this->erModel = new EmergencyVisit();
        $this->db = Database::getInstance();
    }

    public function index(): void
    {
        $filters = [
            'triage_level' => $this->get('triage_level', ''),
            'status' => $this->get('status', ''),
            'search' => $this->get('search', ''),
        ];

        $page = (int)$this->get('page', 1);
        $result = $this->erModel->getAllWithFilters($filters, $page, 15);
        $kpis = $this->erModel->getEmergencyKPIs();

        $this->render('emergency/index', [
            'visits' => $result['data'],
            'pagination' => $result,
            'filters' => $filters,
            'kpis' => $kpis,
            'title' => 'قسم الطوارئ والفرز الطبي (ER Triage)'
        ]);
    }

    public function create(): void
    {
        $patients = $this->db->fetchAll("SELECT id, patient_number, CONCAT(first_name, ' ', last_name) AS full_name, phone, blood_type 
                                         FROM patients WHERE status = 'Active' ORDER BY first_name ASC");
        $doctors = $this->db->fetchAll("SELECT d.id, CONCAT(u.first_name, ' ', u.last_name) AS full_name, d.specialization 
                                        FROM doctors d JOIN users u ON d.user_id = u.id WHERE u.status = 'Active' ORDER BY u.first_name ASC");

        $this->render('emergency/create', [
            'patients' => $patients,
            'doctors' => $doctors,
            'title' => 'استقبال حالة طوارئ وفرز سريري جديد'
        ]);
    }

    public function store(): void
    {
        $this->requireCsrf();

        $patientId = (int)$this->post('patient_id');
        $triageLevel = $this->post('triage_level', 'Level3-Urgent');
        $arrivalMode = $this->post('arrival_mode', 'Walk-in');
        $chiefComplaint = trim($this->post('chief_complaint', ''));
        $assignedDoctorId = $this->post('assigned_doctor_id') ? (int)$this->post('assigned_doctor_id') : null;

        if (!$patientId || empty($chiefComplaint)) {
            Session::flash('error', 'يرجى تحديد المريض وكتابة الشكوى الرئيسية.');
            $this->redirect('/emergency/create');
            return;
        }

        $userId = Auth::id();

        $visitId = $this->erModel->create([
            'patient_id' => $patientId,
            'triage_level' => $triageLevel,
            'arrival_mode' => $arrivalMode,
            'chief_complaint' => $chiefComplaint,
            'triage_nurse_id' => $userId,
            'assigned_doctor_id' => $assignedDoctorId,
            'status' => 'Waiting',
            'arrival_datetime' => date('Y-m-d H:i:s')
        ]);

        // Record arrival vital signs if provided
        $temperature = $this->post('temperature_c') ? (float)$this->post('temperature_c') : null;
        $systolic = $this->post('systolic_bp') ? (int)$this->post('systolic_bp') : null;
        $diastolic = $this->post('diastolic_bp') ? (int)$this->post('diastolic_bp') : null;
        $pulse = $this->post('pulse_rate') ? (int)$this->post('pulse_rate') : null;
        $respiratory = $this->post('respiratory_rate') ? (int)$this->post('respiratory_rate') : null;
        $spo2 = $this->post('oxygen_saturation') ? (float)$this->post('oxygen_saturation') : null;
        $glucose = $this->post('blood_glucose_mg') ? (float)$this->post('blood_glucose_mg') : null;

        if ($temperature || $systolic || $pulse || $spo2) {
            $this->db->query(
                "INSERT INTO vital_signs (patient_id, temperature_c, systolic_bp, diastolic_bp, pulse_rate, respiratory_rate, oxygen_saturation, blood_glucose_mg, recorded_by, recorded_at) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())",
                [$patientId, $temperature, $systolic, $diastolic, $pulse, $respiratory, $spo2, $glucose, $userId]
            );
        }

        $this->logActivity('ER Triage Intake', "Admitted patient ID {$patientId} to ER under triage {$triageLevel}");
        Session::flash('success', 'تم تسجيل واستقبال حالة الطوارئ وتحديد مستوى الفرز بنجاح.');
        $this->redirect('/emergency/show?id=' . $visitId);
    }

    public function show(string|int|null $id = null): void
    {
        $visitId = $id ? (int)$id : (int)$this->get('id');
        $visit = $this->erModel->findWithDetails($visitId);

        if (!$visit) {
            Session::flash('error', 'لم يتم العثور على سجل الطوارئ المطلوب.');
            $this->redirect('/emergency');
            return;
        }

        // All vital signs recorded for this patient
        $vitals = $this->db->fetchAll(
            "SELECT vs.*, CONCAT(u.first_name, ' ', u.last_name) AS recorded_by_name 
             FROM vital_signs vs 
             LEFT JOIN users u ON vs.recorded_by = u.id 
             WHERE vs.patient_id = ? 
             ORDER BY vs.recorded_at DESC LIMIT 10",
            [$visit['patient_id']]
        );

        $this->render('emergency/show', [
            'visit' => $visit,
            'vitals' => $vitals,
            'title' => 'ملف حالة الطوارئ - ' . $visit['patient_name']
        ]);
    }

    public function disposition(string|int|null $id = null): void
    {
        $this->requireCsrf();
        $visitId = $id ? (int)$id : (int)$this->post('visit_id');
        $status = $this->post('status');
        $dispositionNotes = trim($this->post('disposition_notes', ''));

        $valid = ['Triage', 'Waiting', 'Under-Treatment', 'Admitted', 'Discharged', 'Transferred', 'Deceased'];
        if (!in_array($status, $valid)) {
            Session::flash('error', 'حالة غير صالحة.');
            $this->redirect('/emergency/show?id=' . $visitId);
            return;
        }

        $visit = $this->erModel->find($visitId);
        if (!$visit) {
            Session::flash('error', 'السجل غير موجود.');
            $this->redirect('/emergency');
            return;
        }

        $updateData = [
            'status' => $status,
            'disposition_notes' => $dispositionNotes
        ];

        if (in_array($status, ['Admitted', 'Discharged', 'Transferred', 'Deceased'])) {
            $updateData['disposition_datetime'] = date('Y-m-d H:i:s');
        }

        $this->erModel->update($visitId, $updateData);
        $this->logActivity('ER Disposition', "Updated ER visit #{$visitId} status to {$status}");

        Session::flash('success', "تم تحديث مسار حالة الطوارئ بنجاح ({$status}).");

        if ($status === 'Admitted') {
            // Forward to Inpatient Admission for bed booking
            $this->redirect('/inpatient/create?patient_id=' . $visit['patient_id']);
            return;
        }

        $this->redirect('/emergency/show?id=' . $visitId);
    }
}
