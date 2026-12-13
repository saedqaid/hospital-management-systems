<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;

class EncounterController extends Controller
{
    protected Database $db;

    public function __construct()
    {
        $this->requireAuth();
        $this->db = Database::getInstance();
    }

    public function start(): void
    {
        $patientId = (int)$this->get('patient_id');
        $appointmentId = $this->get('appointment_id') ? (int)$this->get('appointment_id') : null;

        if (!$patientId && !$appointmentId) {
            Session::flash('error', 'يرجى تحديد المريض لبدء المعاينة السريرية.');
            $this->redirect('/appointments');
            return;
        }

        if ($appointmentId && !$patientId) {
            $appt = $this->db->fetch("SELECT patient_id, doctor_id FROM appointments WHERE id = ?", [$appointmentId]);
            if ($appt) {
                $patientId = (int)$appt['patient_id'];
            }
        }

        // Resolve current doctor
        $userId = Auth::id();
        $doctor = $this->db->fetch("SELECT id FROM doctors WHERE user_id = ?", [$userId]);
        $doctorId = $doctor ? (int)$doctor['id'] : 1; // Fallback to doctor 1 if admin is conducting

        // Check if there's already an active In-Progress encounter for this appointment or patient today
        $existing = null;
        if ($appointmentId) {
            $existing = $this->db->fetch("SELECT id FROM clinical_encounters WHERE appointment_id = ? AND status = 'In-Progress'", [$appointmentId]);
        }
        if (!$existing) {
            $existing = $this->db->fetch("SELECT id FROM clinical_encounters WHERE patient_id = ? AND status = 'In-Progress' AND DATE(encounter_datetime) = CURDATE()", [$patientId]);
        }

        if ($existing) {
            $this->redirect('/encounters/workspace?id=' . $existing['id']);
            return;
        }

        // Create new clinical encounter
        $this->db->query(
            "INSERT INTO clinical_encounters (patient_id, doctor_id, appointment_id, encounter_type, chief_complaint, status, encounter_datetime) 
             VALUES (?, ?, ?, 'Outpatient', 'معاينة إكلينيكية بالعيادة', 'In-Progress', NOW())",
            [$patientId, $doctorId, $appointmentId]
        );
        $encounterId = $this->db->lastInsertId();

        // Update appointment and queue to In Consultation if linked
        if ($appointmentId) {
            $this->db->query("UPDATE appointments SET status = 'In Consultation' WHERE id = ?", [$appointmentId]);
            $this->db->query("UPDATE patient_queues SET status = 'In-Consultation' WHERE appointment_id = ?", [$appointmentId]);
        }

        $this->redirect('/encounters/workspace?id=' . $encounterId);
    }

    public function workspace(string|int|null $id = null): void
    {
        $encounterId = $id ? (int)$id : (int)$this->get('id');

        $encounter = $this->db->fetch(
            "SELECT ce.*, 
                    CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                    p.patient_number, p.gender, p.date_of_birth, p.blood_type, p.phone,
                    CONCAT(u.first_name, ' ', u.last_name) AS doctor_name,
                    d.specialization
             FROM clinical_encounters ce
             JOIN patients p ON ce.patient_id = p.id
             JOIN doctors d ON ce.doctor_id = d.id
             JOIN users u ON d.user_id = u.id
             WHERE ce.id = ?",
            [$encounterId]
        );

        if (!$encounter) {
            Session::flash('error', 'جلسة المعاينة السريرية غير موجودة.');
            $this->redirect('/appointments');
            return;
        }

        $patientId = $encounter['patient_id'];

        // Patient history & allergies
        $allergies = $this->db->fetchAll("SELECT * FROM patient_allergies WHERE patient_id = ?", [$patientId]);
        $diagnoses = $this->db->fetchAll("SELECT * FROM clinical_diagnoses WHERE encounter_id = ? ORDER BY id DESC", [$encounterId]);
        $vitals = $this->db->fetchAll("SELECT * FROM vital_signs WHERE patient_id = ? ORDER BY recorded_at DESC LIMIT 5", [$patientId]);

        // Catalogs for orders
        $labTests = $this->db->fetchAll("SELECT * FROM laboratory_tests WHERE status = 'Active' ORDER BY name ASC");
        $radTests = $this->db->fetchAll("SELECT * FROM radiology_tests WHERE status = 'Active' ORDER BY name ASC");
        $medicines = $this->db->fetchAll("SELECT * FROM medicines WHERE status = 'Active' AND stock_quantity > 0 ORDER BY brand_name ASC");

        // Unified Clinical Orders
        $orderService = new \App\Services\ClinicalOrderService();
        $clinicalOrders = $orderService->getEncounterOrders($encounterId);

        // Existing orders in this encounter (supports encounter_id + legacy date fallback)
        $orderedLabs = $this->db->fetchAll(
            "SELECT lr.*, lt.name AS test_name,
                    lres.result_value, lres.flag, lres.reference_range
             FROM laboratory_requests lr 
             JOIN laboratory_tests lt ON lr.test_id = lt.id 
             LEFT JOIN laboratory_results lres ON lr.id = lres.request_id
             WHERE lr.encounter_id = ? OR (lr.patient_id = ? AND DATE(lr.created_at) = DATE(?))
             ORDER BY lr.id DESC",
            [$encounterId, $patientId, $encounter['encounter_datetime']]
        );

        $orderedRads = $this->db->fetchAll(
            "SELECT rr.*, rt.name AS test_name, rt.modality,
                    rrp.report_text, rrp.findings, rrp.impression
             FROM radiology_requests rr 
             JOIN radiology_tests rt ON rr.test_id = rt.id 
             LEFT JOIN radiology_reports rrp ON rr.id = rrp.request_id
             WHERE rr.encounter_id = ? OR (rr.patient_id = ? AND DATE(rr.created_at) = DATE(?))
             ORDER BY rr.id DESC",
            [$encounterId, $patientId, $encounter['encounter_datetime']]
        );

        $prescriptions = $this->db->fetchAll(
            "SELECT p.*, (SELECT COUNT(*) FROM prescription_items WHERE prescription_id = p.id) AS item_count 
             FROM prescriptions p 
             WHERE p.encounter_id = ? OR (p.patient_id = ? AND (p.appointment_id = ? OR DATE(p.created_at) = DATE(?)))
             ORDER BY p.id DESC",
            [$encounterId, $patientId, $encounter['appointment_id'], $encounter['encounter_datetime']]
        );

        $this->render('encounters/workspace', [
            'encounter' => $encounter,
            'allergies' => $allergies,
            'diagnoses' => $diagnoses,
            'vitals' => $vitals,
            'labTests' => $labTests,
            'radTests' => $radTests,
            'medicines' => $medicines,
            'clinicalOrders' => $clinicalOrders,
            'orderedLabs' => $orderedLabs,
            'orderedRads' => $orderedRads,
            'prescriptions' => $prescriptions,
            'title' => 'عيادة الفحص الإكلينيكي - ' . $encounter['patient_name']
        ]);
    }

    public function saveNotes(): void
    {
        $this->requireCsrf();
        $encounterId = (int)$this->post('encounter_id');
        $chiefComplaint = trim($this->post('chief_complaint', ''));
        $hpi = trim($this->post('history_of_present_illness', ''));
        $physicalExam = trim($this->post('physical_examination', ''));
        $assessment = trim($this->post('clinical_assessment', ''));
        $treatmentPlan = trim($this->post('treatment_plan', ''));
        $followUp = $this->post('follow_up_date') ?: null;

        $this->db->query(
            "UPDATE clinical_encounters 
             SET chief_complaint = ?, history_of_present_illness = ?, physical_examination = ?, 
                 clinical_assessment = ?, treatment_plan = ?, follow_up_date = ? 
             WHERE id = ?",
            [$chiefComplaint, $hpi, $physicalExam, $assessment, $treatmentPlan, $followUp, $encounterId]
        );

        Session::flash('success', 'تم حفظ الملاحظات الإكلينيكية وخطة العلاج.');
        $this->redirect('/encounters/workspace?id=' . $encounterId);
    }

    public function addVitals(): void
    {
        $this->requireCsrf();
        $encounterId = (int)$this->post('encounter_id');
        $patientId = (int)$this->post('patient_id');

        $temp = $this->post('temperature_c') ? (float)$this->post('temperature_c') : null;
        $sys = $this->post('systolic_bp') ? (int)$this->post('systolic_bp') : null;
        $dia = $this->post('diastolic_bp') ? (int)$this->post('diastolic_bp') : null;
        $pulse = $this->post('pulse_rate') ? (int)$this->post('pulse_rate') : null;
        $rr = $this->post('respiratory_rate') ? (int)$this->post('respiratory_rate') : null;
        $spo2 = $this->post('oxygen_saturation') ? (float)$this->post('oxygen_saturation') : null;
        $weight = $this->post('weight_kg') ? (float)$this->post('weight_kg') : null;
        $height = $this->post('height_cm') ? (float)$this->post('height_cm') : null;

        $bmi = ($weight && $height && $height > 0) ? round($weight / (($height / 100) * ($height / 100)), 1) : null;

        $this->db->query(
            "INSERT INTO vital_signs (patient_id, encounter_id, temperature_c, systolic_bp, diastolic_bp, pulse_rate, respiratory_rate, oxygen_saturation, weight_kg, height_cm, bmi, recorded_by, recorded_at) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())",
            [$patientId, $encounterId, $temp, $sys, $dia, $pulse, $rr, $spo2, $weight, $height, $bmi, Auth::id()]
        );

        Session::flash('success', 'تم توثيق العلامات الحيوية للمريض بنجاح.');
        $this->redirect('/encounters/workspace?id=' . $encounterId);
    }

    public function addDiagnosis(): void
    {
        $this->requireCsrf();
        $encounterId = (int)$this->post('encounter_id');
        $patientId = (int)$this->post('patient_id');
        $icdCode = trim($this->post('icd10_code', ''));
        $name = trim($this->post('diagnosis_name', ''));
        $type = $this->post('diagnosis_type', 'Primary');

        if (empty($name)) {
            Session::flash('error', 'يرجى كتابة اسم التشخيص.');
            $this->redirect('/encounters/workspace?id=' . $encounterId);
            return;
        }

        $this->db->query(
            "INSERT INTO clinical_diagnoses (encounter_id, patient_id, icd10_code, diagnosis_name, diagnosis_type, status, diagnosed_at) 
             VALUES (?, ?, ?, ?, ?, 'Active', NOW())",
            [$encounterId, $patientId, $icdCode, $name, $type]
        );

        Session::flash('success', 'تمت إضافة التشخيص الإكلينيكي.');
        $this->redirect('/encounters/workspace?id=' . $encounterId);
    }

    public function orderLab(): void
    {
        $this->requireCsrf();
        $this->requirePermission('laboratory.order');
        $encounterId = (int)$this->post('encounter_id');
        $patientId = (int)$this->post('patient_id');
        $testId = (int)$this->post('test_id');
        $notes = trim($this->post('notes', ''));
        $priority = $this->post('priority', 'Routine');

        $encounter = $this->db->fetch("SELECT doctor_id FROM clinical_encounters WHERE id = ?", [$encounterId]);
        $doctorId = $encounter ? (int)$encounter['doctor_id'] : 1;

        $orderService = new \App\Services\ClinicalOrderService();
        $orderService->createLabOrder($encounterId, $patientId, $doctorId, $testId, $priority, $notes);

        Session::flash('success', 'تم تسجيل طلب الفحص المخبري ضمن الأوامر السريرية وإرساله للمختبر.');
        $this->redirect('/encounters/workspace?id=' . $encounterId);
    }

    public function orderRadiology(): void
    {
        $this->requireCsrf();
        $this->requirePermission('radiology.order');
        $encounterId = (int)$this->post('encounter_id');
        $patientId = (int)$this->post('patient_id');
        $testId = (int)$this->post('test_id');
        $indication = trim($this->post('clinical_indication', ''));
        $priority = $this->post('priority', 'Routine');

        $encounter = $this->db->fetch("SELECT doctor_id FROM clinical_encounters WHERE id = ?", [$encounterId]);
        $doctorId = $encounter ? (int)$encounter['doctor_id'] : 1;

        $orderService = new \App\Services\ClinicalOrderService();
        $orderService->createRadiologyOrder($encounterId, $patientId, $doctorId, $testId, $priority, $indication);

        Session::flash('success', 'تم تسجيل طلب فحص الأشعة ضمن الأوامر السريرية وإرساله لقسم الأشعة والتصوير.');
        $this->redirect('/encounters/workspace?id=' . $encounterId);
    }

    public function orderMedication(): void
    {
        $this->requireCsrf();
        $this->requirePermission('pharmacy.prescribe');
        $encounterId = (int)$this->post('encounter_id');
        $patientId = (int)$this->post('patient_id');
        $medicineId = (int)$this->post('medicine_id');
        $dosage = trim($this->post('dosage', '1 dose'));
        $frequency = trim($this->post('frequency', 'Daily'));
        $duration = trim($this->post('duration', '5 days'));
        $quantity = (int)$this->post('quantity', 1);
        $instructions = trim($this->post('instructions', ''));

        $encounter = $this->db->fetch("SELECT doctor_id FROM clinical_encounters WHERE id = ?", [$encounterId]);
        $doctorId = $encounter ? (int)$encounter['doctor_id'] : 1;

        $items = [
            [
                'medicine_id' => $medicineId,
                'dosage' => $dosage,
                'frequency' => $frequency,
                'duration' => $duration,
                'quantity' => $quantity,
                'instructions' => $instructions
            ]
        ];

        $orderService = new \App\Services\ClinicalOrderService();
        $orderService->createMedicationOrder($encounterId, $patientId, $doctorId, $items, $instructions);

        Session::flash('success', 'تم إصدار الوصفة الطبية وربطها بالمعاينة السريرية وإرسالها للصيدلية.');
        $this->redirect('/encounters/workspace?id=' . $encounterId);
    }

    public function complete(): void
    {
        $this->requireCsrf();
        $this->requirePermission('encounters.close');
        $encounterId = (int)$this->post('encounter_id');

        $encounter = $this->db->fetch("SELECT appointment_id, patient_id FROM clinical_encounters WHERE id = ?", [$encounterId]);
        if (!$encounter) {
            Session::flash('error', 'الجلسة غير موجودة.');
            $this->redirect('/appointments');
            return;
        }

        // Close encounter
        $this->db->query(
            "UPDATE clinical_encounters SET status = 'Completed', completed_at = NOW() WHERE id = ?",
            [$encounterId]
        );

        // Close linked appointment & queue
        if ($encounter['appointment_id']) {
            $this->db->query("UPDATE appointments SET status = 'Completed' WHERE id = ?", [$encounter['appointment_id']]);
            $this->db->query("UPDATE patient_queues SET status = 'Completed', completed_at = NOW() WHERE appointment_id = ?", [$encounter['appointment_id']]);
        }

        // Automatically capture consultation charge (idempotently)
        try {
            $chargeService = new \App\Services\ChargeCaptureService();
            $chargeService->captureEncounterCharge($encounterId, Auth::id() ?: 1);
        } catch (\Exception $e) {
            \App\Core\Logger::error("Failed to auto-capture encounter charge: " . $e->getMessage());
        }

        $this->logActivity('Complete Encounter', "Completed clinical encounter #{$encounterId} for patient ID {$encounter['patient_id']}");
        Session::flash('success', 'تم إكمال جلسة الكشف الطبي وتوثيق الرسوم آلياً وإغلاق الموعد بنجاح.');
        $this->redirect('/patients/show?id=' . $encounter['patient_id']);
    }
}
