<?php

namespace App\Models;

use App\Core\Model;
use App\Core\Database;
use PDO;

class Appointment extends Model
{
    protected string $table = 'appointments';

    /**
     * Get database connection helper
     */
    protected function getConnection(): PDO
    {
        if (isset($this->db) && $this->db instanceof PDO) {
            return $this->db;
        }
        $db = Database::getInstance();
        if (method_exists($db, 'getConnection')) {
            return $db->getConnection();
        }
        return $db;
    }

    /**
     * Find appointment with patient and doctor details
     */
    public function findWithDetails(int $id): ?array
    {
        $db = $this->getConnection();
        $sql = "SELECT a.*, 
                       p.first_name AS patient_first_name, 
                       p.last_name AS patient_last_name,
                       CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                       p.patient_number,
                       p.phone AS patient_phone,
                       p.email AS patient_email,
                       p.gender AS patient_gender,
                       p.date_of_birth AS patient_dob,
                       p.blood_type AS patient_blood_type,
                       p.allergies AS patient_allergies,
                       p.chronic_conditions AS patient_chronic_conditions,
                       u.first_name AS doctor_first_name, 
                       u.last_name AS doctor_last_name,
                       CONCAT(u.first_name, ' ', u.last_name) AS doctor_name,
                       u.phone AS doctor_phone,
                       u.email AS doctor_email,
                       d.specialization AS doctor_specialization,
                       d.room_number AS doctor_room_number,
                       dept.name AS department_name
                FROM {$this->table} a
                INNER JOIN patients p ON a.patient_id = p.id
                INNER JOIN doctors d ON a.doctor_id = d.id
                INNER JOIN users u ON d.user_id = u.id
                LEFT JOIN departments dept ON d.department_id = dept.id
                WHERE a.id = :id
                LIMIT 1";

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    /**
     * Get all appointments with patient and doctor details and optional filters
     */
    public function getAllWithDetails(array $filters = []): array
    {
        $db = $this->getConnection();
        $sql = "SELECT a.*, 
                       p.first_name AS patient_first_name, 
                       p.last_name AS patient_last_name,
                       CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                       p.patient_number,
                       p.phone AS patient_phone,
                       u.first_name AS doctor_first_name, 
                       u.last_name AS doctor_last_name,
                       CONCAT(u.first_name, ' ', u.last_name) AS doctor_name,
                       d.specialization AS doctor_specialization,
                       dept.name AS department_name
                FROM {$this->table} a
                INNER JOIN patients p ON a.patient_id = p.id
                INNER JOIN doctors d ON a.doctor_id = d.id
                INNER JOIN users u ON d.user_id = u.id
                LEFT JOIN departments dept ON d.department_id = dept.id
                WHERE 1=1";

        $params = [];

        if (!empty($filters['date_from'])) {
            $sql .= " AND a.appointment_date >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $sql .= " AND a.appointment_date <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }

        if (!empty($filters['appointment_date'])) {
            $sql .= " AND a.appointment_date = :appointment_date";
            $params[':appointment_date'] = $filters['appointment_date'];
        }

        if (!empty($filters['doctor_id'])) {
            $sql .= " AND a.doctor_id = :doctor_id";
            $params[':doctor_id'] = (int)$filters['doctor_id'];
        }

        if (!empty($filters['patient_id'])) {
            $sql .= " AND a.patient_id = :patient_id";
            $params[':patient_id'] = (int)$filters['patient_id'];
        }

        if (!empty($filters['status'])) {
            $sql .= " AND a.status = :status";
            $params[':status'] = $filters['status'];
        }

        $sql .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";

        $stmt = $db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get today's appointments
     */
    public function getTodayAppointments(?int $doctorId = null): array
    {
        $db = $this->getConnection();
        $today = date('Y-m-d');
        $sql = "SELECT a.*, 
                       p.first_name AS patient_first_name, 
                       p.last_name AS patient_last_name,
                       CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                       p.patient_number,
                       p.phone AS patient_phone,
                       u.first_name AS doctor_first_name, 
                       u.last_name AS doctor_last_name,
                       CONCAT(u.first_name, ' ', u.last_name) AS doctor_name,
                       d.specialization AS doctor_specialization
                FROM {$this->table} a
                INNER JOIN patients p ON a.patient_id = p.id
                INNER JOIN doctors d ON a.doctor_id = d.id
                INNER JOIN users u ON d.user_id = u.id
                WHERE a.appointment_date = :today";

        $params = [':today' => $today];

        if ($doctorId !== null) {
            $sql .= " AND a.doctor_id = :doctor_id";
            $params[':doctor_id'] = $doctorId;
        }

        $sql .= " ORDER BY a.appointment_time ASC";

        $stmt = $db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get appointments by doctor ID
     */
    public function getByDoctor(int $doctorId): array
    {
        $db = $this->getConnection();
        $sql = "SELECT a.*, 
                       p.first_name AS patient_first_name, 
                       p.last_name AS patient_last_name,
                       CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                       p.patient_number,
                       p.phone AS patient_phone,
                       u.first_name AS doctor_first_name, 
                       u.last_name AS doctor_last_name,
                       CONCAT(u.first_name, ' ', u.last_name) AS doctor_name,
                       d.specialization AS doctor_specialization
                FROM {$this->table} a
                INNER JOIN patients p ON a.patient_id = p.id
                INNER JOIN doctors d ON a.doctor_id = d.id
                INNER JOIN users u ON d.user_id = u.id
                WHERE a.doctor_id = :doctor_id
                ORDER BY a.appointment_date DESC, a.appointment_time DESC";

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':doctor_id', $doctorId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get appointments by patient ID
     */
    public function getByPatient(int $patientId): array
    {
        $db = $this->getConnection();
        $sql = "SELECT a.*, 
                       p.first_name AS patient_first_name, 
                       p.last_name AS patient_last_name,
                       CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                       p.patient_number,
                       u.first_name AS doctor_first_name, 
                       u.last_name AS doctor_last_name,
                       CONCAT(u.first_name, ' ', u.last_name) AS doctor_name,
                       d.specialization AS doctor_specialization
                FROM {$this->table} a
                INNER JOIN patients p ON a.patient_id = p.id
                INNER JOIN doctors d ON a.doctor_id = d.id
                INNER JOIN users u ON d.user_id = u.id
                WHERE a.patient_id = :patient_id
                ORDER BY a.appointment_date DESC, a.appointment_time DESC";

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':patient_id', $patientId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Find raw appointment by ID
     */
    public function find(int $id): ?array
    {
        $db = $this->getConnection();
        $stmt = $db->prepare("SELECT * FROM {$this->table} WHERE id = :id LIMIT 1");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    /**
     * Create new appointment
     */
    public function create(array $data): int
    {
        $db = $this->getConnection();
        $fields = [
            'patient_id',
            'doctor_id',
            'appointment_date',
            'appointment_time',
            'duration_minutes',
            'reason',
            'status',
            'notes',
            'created_by'
        ];

        $insertFields = [];
        $placeholders = [];
        $values = [];

        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                $insertFields[] = $field;
                $placeholders[] = ":{$field}";
                $values[":{$field}"] = $data[$field];
            }
        }

        $sql = "INSERT INTO {$this->table} (" . implode(', ', $insertFields) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $db->prepare($sql);

        if ($stmt->execute($values)) {
            return (int)$db->lastInsertId();
        }

        return 0;
    }

    /**
     * Update appointment
     */
    public function update(int $id, array $data): bool
    {
        $db = $this->getConnection();
        $allowedFields = [
            'patient_id',
            'doctor_id',
            'appointment_date',
            'appointment_time',
            'duration_minutes',
            'reason',
            'status',
            'notes'
        ];

        $setParts = [];
        $values = [':id' => $id];

        foreach ($allowedFields as $field) {
            if (array_key_exists($field, $data)) {
                $setParts[] = "{$field} = :{$field}";
                $values[":{$field}"] = $data[$field];
            }
        }

        if (empty($setParts)) {
            return false;
        }

        $sql = "UPDATE {$this->table} SET " . implode(', ', $setParts) . " WHERE id = :id";
        $stmt = $db->prepare($sql);

        return $stmt->execute($values);
    }

    /**
     * Delete appointment
     */
    public function delete(int $id): bool
    {
        $db = $this->getConnection();
        $stmt = $db->prepare("DELETE FROM {$this->table} WHERE id = :id");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Update appointment status
     */
    public function updateStatus(int $id, string $status): bool
    {
        $db = $this->getConnection();
        $stmt = $db->prepare("UPDATE {$this->table} SET status = :status WHERE id = :id");
        $stmt->bindValue(':status', $status);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Check if doctor has conflicting appointment
     */
    public function hasConflict(int $doctorId, string $date, string $time, ?int $excludeId = null): bool
    {
        $db = $this->getConnection();
        $sql = "SELECT COUNT(*) FROM {$this->table} 
                WHERE doctor_id = :doctor_id 
                  AND appointment_date = :date 
                  AND appointment_time = :time 
                  AND status NOT IN ('cancelled', 'no_show', 'Cancelled', 'No-Show')";

        if ($excludeId !== null) {
            $sql .= " AND id != :exclude_id";
        }

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':doctor_id', $doctorId, PDO::PARAM_INT);
        $stmt->bindValue(':date', $date);
        $stmt->bindValue(':time', $time);
        if ($excludeId !== null) {
            $stmt->bindValue(':exclude_id', $excludeId, PDO::PARAM_INT);
        }
        $stmt->execute();

        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Perform patient check-in: assign queue number and register in patient_queues table
     */
    public function checkIn(int $appointmentId): array
    {
        $db = $this->getConnection();
        $appt = $this->find($appointmentId);
        if (!$appt) {
            return ['success' => false, 'message' => 'الموعد غير موجود'];
        }

        $doctorId = (int)$appt['doctor_id'];
        $date = $appt['appointment_date'];

        // Get max queue number for doctor today
        $stmtNum = $db->prepare("SELECT COALESCE(MAX(queue_number), 0) + 1 FROM patient_queues WHERE doctor_id = ? AND queue_date = ?");
        $stmtNum->execute([$doctorId, $date]);
        $queueNum = (int)$stmtNum->fetchColumn();

        // Update appointment status to Checked-In
        $stmtUp = $db->prepare("UPDATE {$this->table} SET status = 'Checked-In', queue_number = ?, checked_in_at = NOW() WHERE id = ?");
        $stmtUp->execute([$queueNum, $appointmentId]);

        // Insert or update patient_queues
        $stmtQ = $db->prepare("INSERT INTO patient_queues (appointment_id, patient_id, doctor_id, queue_date, queue_number, status)
                               VALUES (?, ?, ?, ?, ?, 'Waiting')
                               ON DUPLICATE KEY UPDATE queue_number = VALUES(queue_number), status = 'Waiting'");
        $stmtQ->execute([$appointmentId, $appt['patient_id'], $doctorId, $date, $queueNum]);

        return ['success' => true, 'queue_number' => $queueNum, 'appointment_id' => $appointmentId];
    }

    /**
     * Get real-time doctor waiting queue
     */
    public function getDoctorQueue(int $doctorId, ?string $date = null): array
    {
        $db = $this->getConnection();
        $date = $date ?: date('Y-m-d');

        $sql = "SELECT pq.*, 
                       CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                       p.patient_number, p.phone AS patient_phone,
                       a.appointment_time, a.reason
                FROM patient_queues pq
                JOIN patients p ON pq.patient_id = p.id
                LEFT JOIN appointments a ON pq.appointment_id = a.id
                WHERE pq.doctor_id = ? AND pq.queue_date = ?
                ORDER BY pq.queue_number ASC";

        $stmt = $db->prepare($sql);
        $stmt->execute([$doctorId, $date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

