<?php

namespace App\Models;

use App\Core\Model;
use App\Core\Database;
use PDO;

class Patient extends Model
{
    protected string $table = 'patients';

    /**
     * Get database connection
     */
    protected function getDb(): \PDO
    {
        return Database::getInstance()->getConnection();
    }

    /**
     * Find patient by ID
     */
    public function find(int $id): ?array
    {
        $db = $this->getDb();
        $stmt = $db->prepare("SELECT * FROM {$this->table} WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    /**
     * Find patient with associated user record and creator info
     */
    public function findWithUser(int $id): ?array
    {
        $sql = "SELECT p.*, 
                       u.email AS user_email, 
                       u.avatar AS user_avatar, 
                       u.status AS user_status,
                       creator.first_name AS creator_first_name,
                       creator.last_name AS creator_last_name
                FROM {$this->table} p
                LEFT JOIN users u ON p.user_id = u.id
                LEFT JOIN users creator ON p.registered_by = creator.id
                WHERE p.id = :id
                LIMIT 1";

        $db = $this->getDb();
        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    /**
     * Search patients by name, patient_number, national_id, or phone
     */
    public function search(string $term, int $limit = 20, int $offset = 0): array
    {
        $db = $this->getDb();
        $searchTerm = '%' . trim($term) . '%';

        $sql = "SELECT p.* 
                FROM {$this->table} p
                WHERE p.patient_number LIKE :term1
                   OR p.first_name LIKE :term2
                   OR p.last_name LIKE :term3
                   OR CONCAT(p.first_name, ' ', p.last_name) LIKE :term4
                   OR p.national_id LIKE :term5
                   OR p.phone LIKE :term6
                   OR p.email LIKE :term7
                ORDER BY p.id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':term1', $searchTerm, PDO::PARAM_STR);
        $stmt->bindValue(':term2', $searchTerm, PDO::PARAM_STR);
        $stmt->bindValue(':term3', $searchTerm, PDO::PARAM_STR);
        $stmt->bindValue(':term4', $searchTerm, PDO::PARAM_STR);
        $stmt->bindValue(':term5', $searchTerm, PDO::PARAM_STR);
        $stmt->bindValue(':term6', $searchTerm, PDO::PARAM_STR);
        $stmt->bindValue(':term7', $searchTerm, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Count search results
     */
    public function countSearch(string $term): int
    {
        $db = $this->getDb();
        $searchTerm = '%' . trim($term) . '%';

        $sql = "SELECT COUNT(*) as total 
                FROM {$this->table} p
                WHERE p.patient_number LIKE :term1
                   OR p.first_name LIKE :term2
                   OR p.last_name LIKE :term3
                   OR CONCAT(p.first_name, ' ', p.last_name) LIKE :term4
                   OR p.national_id LIKE :term5
                   OR p.phone LIKE :term6
                   OR p.email LIKE :term7";

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':term1', $searchTerm, PDO::PARAM_STR);
        $stmt->bindValue(':term2', $searchTerm, PDO::PARAM_STR);
        $stmt->bindValue(':term3', $searchTerm, PDO::PARAM_STR);
        $stmt->bindValue(':term4', $searchTerm, PDO::PARAM_STR);
        $stmt->bindValue(':term5', $searchTerm, PDO::PARAM_STR);
        $stmt->bindValue(':term6', $searchTerm, PDO::PARAM_STR);
        $stmt->bindValue(':term7', $searchTerm, PDO::PARAM_STR);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return (int)($row['total'] ?? 0);
    }

    /**
     * Get patients by status
     */
    public function getByStatus(string $status, int $limit = 50, int $offset = 0): array
    {
        $db = $this->getDb();
        $sql = "SELECT * FROM {$this->table} WHERE status = :status ORDER BY id DESC LIMIT :limit OFFSET :offset";
        $stmt = $db->prepare($sql);
        $stmt->bindValue(':status', $status, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Count patients by status
     */
    public function countByStatus(string $status): int
    {
        $db = $this->getDb();
        $stmt = $db->prepare("SELECT COUNT(*) FROM {$this->table} WHERE status = :status");
        $stmt->execute([':status' => $status]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Paginated patient list with optional search and status filter
     */
    public function paginatePatients(int $page = 1, int $perPage = 15, ?string $search = null, ?string $status = null): array
    {
        $db = $this->getDb();
        $conditions = [];
        $params = [];

        if (!empty($search)) {
            $term = '%' . trim($search) . '%';
            $conditions[] = "(patient_number LIKE :term1 
                             OR first_name LIKE :term2 
                             OR last_name LIKE :term3 
                             OR CONCAT(first_name, ' ', last_name) LIKE :term4 
                             OR national_id LIKE :term5 
                             OR phone LIKE :term6)";
            $params[':term1'] = $term;
            $params[':term2'] = $term;
            $params[':term3'] = $term;
            $params[':term4'] = $term;
            $params[':term5'] = $term;
            $params[':term6'] = $term;
        }

        if (!empty($status)) {
            $conditions[] = "status = :status";
            $params[':status'] = $status;
        }

        $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

        // Count total records
        $countSql = "SELECT COUNT(*) FROM {$this->table} {$whereClause}";
        $countStmt = $db->prepare($countSql);
        foreach ($params as $key => $val) {
            $countStmt->bindValue($key, $val);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();

        $totalPages = $total > 0 ? (int)ceil($total / $perPage) : 1;
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        // Fetch records
        $sql = "SELECT * FROM {$this->table} {$whereClause} ORDER BY id DESC LIMIT :limit OFFSET :offset";
        $stmt = $db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'data' => $data,
            'total' => $total,
            'current_page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Generate unique patient number (e.g. PAT-202609-0001)
     */
    public function generatePatientNumber(): string
    {
        $db = $this->getDb();
        $prefix = 'PAT-' . date('Ym') . '-';
        $sql = "SELECT patient_number FROM {$this->table} WHERE patient_number LIKE :prefix ORDER BY id DESC LIMIT 1";
        $stmt = $db->prepare($sql);
        $stmt->execute([':prefix' => $prefix . '%']);
        $lastNumber = $stmt->fetchColumn();

        if ($lastNumber) {
            $seq = (int)substr($lastNumber, strlen($prefix)) + 1;
        } else {
            $seq = 1;
        }

        return $prefix . str_pad((string)$seq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Create patient record
     */
    public function create(array $data): int
    {
        $db = $this->getDb();

        if (empty($data['patient_number'])) {
            $data['patient_number'] = $this->generatePatientNumber();
        }

        $fields = [
            'user_id', 'patient_number', 'first_name', 'last_name',
            'date_of_birth', 'gender', 'national_id', 'phone', 'email',
            'address', 'blood_type', 'allergies', 'chronic_conditions',
            'emergency_contact_name', 'emergency_contact_phone',
            'insurance_provider', 'insurance_number', 'status', 'registered_by'
        ];

        $insertData = [];
        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                $insertData[$field] = $data[$field];
            }
        }

        $columns = implode(', ', array_keys($insertData));
        $placeholders = ':' . implode(', :', array_keys($insertData));

        $sql = "INSERT INTO {$this->table} ({$columns}) VALUES ({$placeholders})";
        $stmt = $db->prepare($sql);
        $stmt->execute($insertData);

        return (int)$db->lastInsertId();
    }

    /**
     * Update patient record
     */
    public function update(int $id, array $data): bool
    {
        $db = $this->getDb();

        $allowedFields = [
            'user_id', 'first_name', 'last_name', 'date_of_birth',
            'gender', 'national_id', 'phone', 'email', 'address',
            'blood_type', 'allergies', 'chronic_conditions',
            'emergency_contact_name', 'emergency_contact_phone',
            'insurance_provider', 'insurance_number', 'status'
        ];

        $updates = [];
        $params = [':id' => $id];

        foreach ($allowedFields as $field) {
            if (array_key_exists($field, $data)) {
                $updates[] = "{$field} = :{$field}";
                $params[":{$field}"] = $data[$field];
            }
        }

        if (empty($updates)) {
            return false;
        }

        $sql = "UPDATE {$this->table} SET " . implode(', ', $updates) . " WHERE id = :id";
        $stmt = $db->prepare($sql);

        return $stmt->execute($params);
    }

    /**
     * Delete patient record
     */
    public function delete(int $id): bool
    {
        $db = $this->getDb();
        $stmt = $db->prepare("DELETE FROM {$this->table} WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Get patient appointments
     */
    public function getAppointments(int $patientId): array
    {
        $db = $this->getDb();
        $sql = "SELECT a.*, 
                       u.first_name AS doctor_first_name, 
                       u.last_name AS doctor_last_name,
                       d.specialization AS doctor_specialization,
                       dep.name AS department_name
                FROM appointments a
                LEFT JOIN doctors d ON a.doctor_id = d.id
                LEFT JOIN users u ON d.user_id = u.id
                LEFT JOIN departments dep ON d.department_id = dep.id
                WHERE a.patient_id = :patient_id
                ORDER BY a.appointment_date DESC, a.appointment_time DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute([':patient_id' => $patientId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get patient prescriptions with medication count
     */
    public function getPrescriptions(int $patientId): array
    {
        $db = $this->getDb();
        $sql = "SELECT pr.*, 
                       u.first_name AS doctor_first_name, 
                       u.last_name AS doctor_last_name,
                       (SELECT COUNT(*) FROM prescription_items WHERE prescription_id = pr.id) AS items_count
                FROM prescriptions pr
                LEFT JOIN doctors d ON pr.doctor_id = d.id
                LEFT JOIN users u ON d.user_id = u.id
                WHERE pr.patient_id = :patient_id
                ORDER BY pr.issued_date DESC, pr.id DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute([':patient_id' => $patientId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get patient lab test requests and results
     */
    public function getLabResults(int $patientId): array
    {
        $db = $this->getDb();
        $sql = "SELECT lr.*, 
                       lt.name AS test_name, 
                       lt.category AS test_category, 
                       lt.normal_range, 
                       lt.unit AS test_unit,
                       res.result_value, 
                       res.result_unit, 
                       res.is_abnormal, 
                       res.technician_notes, 
                       res.reported_at,
                       u_doc.first_name AS doctor_first_name,
                       u_doc.last_name AS doctor_last_name,
                       u_tech.first_name AS tech_first_name,
                       u_tech.last_name AS tech_last_name
                FROM laboratory_requests lr
                LEFT JOIN laboratory_tests lt ON lr.test_id = lt.id
                LEFT JOIN laboratory_results res ON lr.id = res.request_id
                LEFT JOIN doctors d ON lr.doctor_id = d.id
                LEFT JOIN users u_doc ON d.user_id = u_doc.id
                LEFT JOIN users u_tech ON lr.technician_id = u_tech.id
                WHERE lr.patient_id = :patient_id
                ORDER BY lr.requested_date DESC, lr.id DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute([':patient_id' => $patientId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get patient invoices
     */
    public function getInvoices(int $patientId): array
    {
        $db = $this->getDb();
        $sql = "SELECT i.* 
                FROM invoices i
                WHERE i.patient_id = :patient_id
                ORDER BY i.issued_date DESC, i.id DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute([':patient_id' => $patientId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get patient clinical encounters
     */
    public function getEncounters(int $patientId): array
    {
        $db = $this->getDb();
        $sql = "SELECT ce.*, 
                       CONCAT(u.first_name, ' ', u.last_name) AS doctor_name,
                       d.specialization
                FROM clinical_encounters ce
                JOIN doctors d ON ce.doctor_id = d.id
                JOIN users u ON d.user_id = u.id
                WHERE ce.patient_id = :patient_id
                ORDER BY ce.encounter_datetime DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute([':patient_id' => $patientId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get patient vital signs history
     */
    public function getVitalSigns(int $patientId): array
    {
        $db = $this->getDb();
        $sql = "SELECT vs.*, CONCAT(u.first_name, ' ', u.last_name) AS recorded_by_name
                FROM vital_signs vs
                LEFT JOIN users u ON vs.recorded_by = u.id
                WHERE vs.patient_id = :patient_id
                ORDER BY vs.recorded_at DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute([':patient_id' => $patientId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get structured patient allergies
     */
    public function getAllergies(int $patientId): array
    {
        $db = $this->getDb();
        $sql = "SELECT * FROM patient_allergies 
                WHERE patient_id = :patient_id 
                ORDER BY severity DESC, id DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute([':patient_id' => $patientId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get patient diagnoses list
     */
    public function getDiagnoses(int $patientId): array
    {
        $db = $this->getDb();
        $sql = "SELECT cd.*, ce.encounter_datetime 
                FROM clinical_diagnoses cd
                JOIN clinical_encounters ce ON cd.encounter_id = ce.id
                WHERE cd.patient_id = :patient_id
                ORDER BY cd.diagnosed_at DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute([':patient_id' => $patientId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get patient radiology reports
     */
    public function getRadiology(int $patientId): array
    {
        $db = $this->getDb();
        $sql = "SELECT rr.*, rt.name AS test_name, rt.modality,
                       CONCAT(ud.first_name, ' ', ud.last_name) AS doctor_name,
                       CONCAT(ur.first_name, ' ', ur.last_name) AS radiologist_name,
                       rep.findings, rep.impression, rep.recommendations
                FROM radiology_requests rr
                JOIN radiology_tests rt ON rr.test_id = rt.id
                JOIN doctors d ON rr.doctor_id = d.id
                JOIN users ud ON d.user_id = ud.id
                LEFT JOIN users ur ON rr.radiologist_id = ur.id
                LEFT JOIN radiology_reports rep ON rr.id = rep.request_id
                WHERE rr.patient_id = :patient_id
                ORDER BY rr.requested_date DESC, rr.id DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute([':patient_id' => $patientId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get patient admissions
     */
    public function getAdmissions(int $patientId): array
    {
        $db = $this->getDb();
        $sql = "SELECT adm.*, 
                       b.bed_number, r.room_number, r.room_type, w.name AS ward_name,
                       CONCAT(u.first_name, ' ', u.last_name) AS doctor_name
                FROM admissions adm
                JOIN beds b ON adm.bed_id = b.id
                JOIN rooms r ON b.room_id = r.id
                JOIN wards w ON r.ward_id = w.id
                JOIN doctors d ON adm.doctor_id = d.id
                JOIN users u ON d.user_id = u.id
                WHERE adm.patient_id = :patient_id
                ORDER BY adm.admission_date DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute([':patient_id' => $patientId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

