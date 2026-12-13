<?php

namespace App\Models;

use App\Core\Model;
use App\Core\Database;
use PDO;

class Doctor extends Model
{
    protected string $table = 'doctors';

    /**
     * Get database connection
     */
    protected function getDb(): PDO
    {
        if (isset($this->db) && $this->db instanceof PDO) {
            return $this->db;
        }
        return Database::getInstance();
    }

    /**
     * Find doctor by ID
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
     * Find doctor with associated user details
     */
    public function findWithUser(int $id): ?array
    {
        $sql = "SELECT d.*, 
                       u.first_name, 
                       u.last_name, 
                       u.email, 
                       u.phone, 
                       u.gender, 
                       u.date_of_birth, 
                       u.address, 
                       u.avatar, 
                       u.status AS user_status
                FROM {$this->table} d
                INNER JOIN users u ON d.user_id = u.id
                WHERE d.id = :id
                LIMIT 1";

        $db = $this->getDb();
        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    /**
     * Find doctor with associated user and department details
     */
    public function findWithDepartment(int $id): ?array
    {
        $sql = "SELECT d.*, 
                       u.first_name, 
                       u.last_name, 
                       u.email, 
                       u.phone, 
                       u.gender, 
                       u.date_of_birth, 
                       u.address, 
                       u.avatar, 
                       u.status AS user_status,
                       dep.name AS department_name,
                       dep.description AS department_description,
                       dep.location AS department_location,
                       dep.phone AS department_phone
                FROM {$this->table} d
                INNER JOIN users u ON d.user_id = u.id
                LEFT JOIN departments dep ON d.department_id = dep.id
                WHERE d.id = :id
                LIMIT 1";

        $db = $this->getDb();
        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    /**
     * Find doctor by user_id
     */
    public function findByUserId(int $userId): ?array
    {
        $sql = "SELECT d.*, 
                       u.first_name, 
                       u.last_name, 
                       u.email, 
                       u.phone, 
                       dep.name AS department_name
                FROM {$this->table} d
                INNER JOIN users u ON d.user_id = u.id
                LEFT JOIN departments dep ON d.department_id = dep.id
                WHERE d.user_id = :user_id
                LIMIT 1";

        $db = $this->getDb();
        $stmt = $db->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    /**
     * Get available doctors, optionally filtering by specific day of the week
     */
    public function getAvailable(?string $day = null): array
    {
        $db = $this->getDb();
        $sql = "SELECT d.*, 
                       u.first_name, 
                       u.last_name, 
                       u.avatar, 
                       dep.name AS department_name
                FROM {$this->table} d
                INNER JOIN users u ON d.user_id = u.id
                LEFT JOIN departments dep ON d.department_id = dep.id
                WHERE u.status = 'active'";

        $params = [];
        if (!empty($day)) {
            $sql .= " AND (d.available_days LIKE :day OR d.available_days IS NULL OR d.available_days = '')";
            $params[':day'] = '%' . trim($day) . '%';
        }

        $sql .= " ORDER BY u.first_name ASC, u.last_name ASC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Paginated doctors list with user and department info, and optional filters
     */
    public function paginateDoctors(int $page = 1, int $perPage = 15, ?string $search = null, ?int $departmentId = null): array
    {
        $db = $this->getDb();
        $conditions = [];
        $params = [];

        if (!empty($search)) {
            $term = '%' . trim($search) . '%';
            $conditions[] = "(u.first_name LIKE :term1 
                             OR u.last_name LIKE :term2 
                             OR CONCAT(u.first_name, ' ', u.last_name) LIKE :term3 
                             OR d.specialization LIKE :term4 
                             OR d.license_number LIKE :term5 
                             OR d.room_number LIKE :term6)";
            $params[':term1'] = $term;
            $params[':term2'] = $term;
            $params[':term3'] = $term;
            $params[':term4'] = $term;
            $params[':term5'] = $term;
            $params[':term6'] = $term;
        }

        if (!empty($departmentId)) {
            $conditions[] = "d.department_id = :dept_id";
            $params[':dept_id'] = $departmentId;
        }

        $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

        // Count total
        $countSql = "SELECT COUNT(*) 
                     FROM {$this->table} d
                     INNER JOIN users u ON d.user_id = u.id
                     LEFT JOIN departments dep ON d.department_id = dep.id
                     {$whereClause}";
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
        $sql = "SELECT d.*, 
                       u.first_name, 
                       u.last_name, 
                       u.email, 
                       u.phone, 
                       u.avatar, 
                       u.status AS user_status,
                       dep.name AS department_name
                FROM {$this->table} d
                INNER JOIN users u ON d.user_id = u.id
                LEFT JOIN departments dep ON d.department_id = dep.id
                {$whereClause}
                ORDER BY d.id DESC
                LIMIT :limit OFFSET :offset";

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
     * Get doctors by department ID
     */
    public function getByDepartment(int $departmentId): array
    {
        $db = $this->getDb();
        $sql = "SELECT d.*, 
                       u.first_name, 
                       u.last_name, 
                       u.avatar, 
                       u.status AS user_status
                FROM {$this->table} d
                INNER JOIN users u ON d.user_id = u.id
                WHERE d.department_id = :dept_id
                ORDER BY u.first_name ASC";

        $stmt = $db->prepare($sql);
        $stmt->execute([':dept_id' => $departmentId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get doctor appointments
     */
    public function getAppointments(int $doctorId, ?string $date = null, int $limit = 50): array
    {
        $db = $this->getDb();
        $sql = "SELECT a.*, 
                       p.patient_number, 
                       p.first_name AS patient_first_name, 
                       p.last_name AS patient_last_name,
                       p.phone AS patient_phone,
                       p.gender AS patient_gender
                FROM appointments a
                INNER JOIN patients p ON a.patient_id = p.id
                WHERE a.doctor_id = :doctor_id";

        $params = [':doctor_id' => $doctorId];

        if (!empty($date)) {
            $sql .= " AND a.appointment_date = :date";
            $params[':date'] = $date;
        }

        $sql .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC LIMIT :limit";

        $stmt = $db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get users with 'doctor' role who can be assigned as doctors
     */
    public function getEligibleUsers(?int $currentDoctorUserId = null): array
    {
        $db = $this->getDb();
        $sql = "SELECT u.id, u.first_name, u.last_name, u.email, u.phone 
                FROM users u
                INNER JOIN roles r ON u.role_id = r.id
                WHERE r.name = 'doctor' 
                  AND (u.id NOT IN (SELECT user_id FROM doctors) " . 
                  ($currentDoctorUserId ? "OR u.id = :current_user_id" : "") . ")
                ORDER BY u.first_name ASC, u.last_name ASC";

        $stmt = $db->prepare($sql);
        if ($currentDoctorUserId) {
            $stmt->bindValue(':current_user_id', $currentDoctorUserId, PDO::PARAM_INT);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Create doctor record
     */
    public function create(array $data): int
    {
        $db = $this->getDb();

        $fields = [
            'user_id', 'department_id', 'specialization', 'license_number',
            'qualification', 'years_experience', 'consultation_fee',
            'room_number', 'bio', 'available_days', 'available_from', 'available_to'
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
     * Update doctor record
     */
    public function update(int $id, array $data): bool
    {
        $db = $this->getDb();

        $allowedFields = [
            'department_id', 'specialization', 'license_number',
            'qualification', 'years_experience', 'consultation_fee',
            'room_number', 'bio', 'available_days', 'available_from', 'available_to'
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
     * Delete doctor record
     */
    public function delete(int $id): bool
    {
        $db = $this->getDb();
        $stmt = $db->prepare("DELETE FROM {$this->table} WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}
