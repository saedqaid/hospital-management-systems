<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;

class ApiController extends Controller
{
    protected Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    private function jsonResponse(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    public function getPatients(): void
    {
        $search = trim($this->get('search', ''));
        $where = "status = 'Active'";
        $params = [];

        if (!empty($search)) {
            $where .= " AND (first_name LIKE ? OR last_name LIKE ? OR patient_number LIKE ?)";
            $term = "%{$search}%";
            $params = [$term, $term, $term];
        }

        $patients = $this->db->fetchAll(
            "SELECT id, patient_number, first_name, last_name, date_of_birth, gender, blood_type, phone, email, insurance_provider 
             FROM patients WHERE {$where} ORDER BY first_name ASC LIMIT 50",
            $params
        );

        $this->jsonResponse([
            'status' => 'success',
            'count' => count($patients),
            'data' => $patients
        ]);
    }

    public function getPatient(string|int|null $id = null): void
    {
        $patientId = $id ? (int)$id : (int)$this->get('id');
        $patient = $this->db->fetch("SELECT * FROM patients WHERE id = ?", [$patientId]);

        if (!$patient) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Patient not found'], 404);
            return;
        }

        $vitals = $this->db->fetchAll("SELECT * FROM vital_signs WHERE patient_id = ? ORDER BY recorded_at DESC LIMIT 5", [$patientId]);
        $allergies = $this->db->fetchAll("SELECT * FROM patient_allergies WHERE patient_id = ?", [$patientId]);
        $encounters = $this->db->fetchAll("SELECT * FROM clinical_encounters WHERE patient_id = ? ORDER BY encounter_datetime DESC LIMIT 5", [$patientId]);

        $this->jsonResponse([
            'status' => 'success',
            'data' => [
                'profile' => $patient,
                'vitals' => $vitals,
                'allergies' => $allergies,
                'recent_encounters' => $encounters
            ]
        ]);
    }

    public function getDoctors(): void
    {
        $deptId = $this->get('department_id');
        $sql = "SELECT d.id, CONCAT(u.first_name, ' ', u.last_name) AS full_name, d.specialization, d.consultation_fee, dept.name AS department_name
                FROM doctors d
                JOIN users u ON d.user_id = u.id
                JOIN departments dept ON d.department_id = dept.id
                WHERE u.status = 'Active'";
        $params = [];

        if ($deptId) {
            $sql .= " AND d.department_id = ?";
            $params[] = (int)$deptId;
        }

        $sql .= " ORDER BY u.first_name ASC";
        $doctors = $this->db->fetchAll($sql, $params);

        $this->jsonResponse([
            'status' => 'success',
            'count' => count($doctors),
            'data' => $doctors
        ]);
    }

    public function getQueue(): void
    {
        $doctorId = $this->get('doctor_id');
        $date = $this->get('date', date('Y-m-d'));

        $sql = "SELECT pq.*, CONCAT(p.first_name, ' ', p.last_name) AS patient_name, p.patient_number,
                       CONCAT(u.first_name, ' ', u.last_name) AS doctor_name
                FROM patient_queues pq
                JOIN patients p ON pq.patient_id = p.id
                JOIN doctors d ON pq.doctor_id = d.id
                JOIN users u ON d.user_id = u.id
                WHERE pq.queue_date = ?";
        $params = [$date];

        if ($doctorId) {
            $sql .= " AND pq.doctor_id = ?";
            $params[] = (int)$doctorId;
        }

        $sql .= " ORDER BY pq.queue_number ASC";
        $queue = $this->db->fetchAll($sql, $params);

        $this->jsonResponse([
            'status' => 'success',
            'date' => $date,
            'count' => count($queue),
            'data' => $queue
        ]);
    }

    public function getMedicines(): void
    {
        $lowStockOnly = $this->get('low_stock');
        $sql = "SELECT id, name, generic_name, brand_name, category, dosage_form, stock_quantity, reorder_level, unit_price 
                FROM medicines WHERE status = 'Active'";
        
        if ($lowStockOnly) {
            $sql .= " AND stock_quantity <= reorder_level";
        }

        $sql .= " ORDER BY name ASC";
        $meds = $this->db->fetchAll($sql);

        $this->jsonResponse([
            'status' => 'success',
            'count' => count($meds),
            'data' => $meds
        ]);
    }

    public function getHospitalStats(): void
    {
        $stats = [
            'patients_total' => (int)$this->db->fetchColumn("SELECT COUNT(*) FROM patients"),
            'doctors_total' => (int)$this->db->fetchColumn("SELECT COUNT(*) FROM doctors"),
            'active_inpatient_admissions' => (int)$this->db->fetchColumn("SELECT COUNT(*) FROM admissions WHERE status = 'Admitted'"),
            'available_beds' => (int)$this->db->fetchColumn("SELECT COUNT(*) FROM beds WHERE status = 'Available'"),
            'active_emergency_cases' => (int)$this->db->fetchColumn("SELECT COUNT(*) FROM emergency_visits WHERE status IN ('Triage', 'Waiting', 'Under-Treatment')"),
            'scheduled_surgeries_today' => (int)$this->db->fetchColumn("SELECT COUNT(*) FROM surgeries WHERE scheduled_date = CURDATE()"),
            'appointments_today' => (int)$this->db->fetchColumn("SELECT COUNT(*) FROM appointments WHERE appointment_date = CURDATE()"),
            'timestamp' => date('Y-m-d H:i:s')
        ];

        $this->jsonResponse([
            'status' => 'success',
            'data' => $stats
        ]);
    }
}
