<?php

namespace App\Models;

use App\Core\Model;
use App\Core\Database;
use PDO;
use Exception;

class Prescription extends Model
{
    protected string $table = 'prescriptions';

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
     * Find prescription with patient, doctor, and items details
     */
    public function findWithDetails(int $id): ?array
    {
        $db = $this->getConnection();
        $sql = "SELECT pr.*, 
                       p.first_name AS patient_first_name, 
                       p.last_name AS patient_last_name,
                       CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                       p.patient_number,
                       p.phone AS patient_phone,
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
                       d.license_number AS doctor_license_number,
                       d.room_number AS doctor_room_number,
                       dept.name AS department_name,
                       a.appointment_date,
                       a.appointment_time
                FROM {$this->table} pr
                INNER JOIN patients p ON pr.patient_id = p.id
                INNER JOIN doctors d ON pr.doctor_id = d.id
                INNER JOIN users u ON d.user_id = u.id
                LEFT JOIN departments dept ON d.department_id = dept.id
                LEFT JOIN appointments a ON pr.appointment_id = a.id
                WHERE pr.id = :id
                LIMIT 1";

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $prescription = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$prescription) {
            return null;
        }

        // Attach items
        $prescription['items'] = $this->getItems($id);

        return $prescription;
    }

    /**
     * Get prescription items with medicine details
     */
    public function getItems(int $prescriptionId): array
    {
        $db = $this->getConnection();
        $sql = "SELECT pi.*, 
                       m.brand_name, 
                       m.generic_name, 
                       m.category AS medicine_category, 
                       m.dosage_form, 
                       m.strength, 
                       m.unit,
                       m.unit_price,
                       m.stock_quantity
                FROM prescription_items pi
                INNER JOIN medicines m ON pi.medicine_id = m.id
                WHERE pi.prescription_id = :prescription_id
                ORDER BY pi.id ASC";

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':prescription_id', $prescriptionId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get all prescriptions with patient and doctor details and optional filters
     */
    public function getAllWithDetails(array $filters = []): array
    {
        $db = $this->getConnection();
        $sql = "SELECT pr.*, 
                       p.first_name AS patient_first_name, 
                       p.last_name AS patient_last_name,
                       CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                       p.patient_number,
                       u.first_name AS doctor_first_name, 
                       u.last_name AS doctor_last_name,
                       CONCAT(u.first_name, ' ', u.last_name) AS doctor_name,
                       d.specialization AS doctor_specialization,
                       COUNT(pi.id) AS items_count
                FROM {$this->table} pr
                INNER JOIN patients p ON pr.patient_id = p.id
                INNER JOIN doctors d ON pr.doctor_id = d.id
                INNER JOIN users u ON d.user_id = u.id
                LEFT JOIN prescription_items pi ON pr.id = pi.prescription_id
                WHERE 1=1";

        $params = [];

        if (!empty($filters['patient_id'])) {
            $sql .= " AND pr.patient_id = :patient_id";
            $params[':patient_id'] = (int)$filters['patient_id'];
        }

        if (!empty($filters['doctor_id'])) {
            $sql .= " AND pr.doctor_id = :doctor_id";
            $params[':doctor_id'] = (int)$filters['doctor_id'];
        }

        if (!empty($filters['status'])) {
            $sql .= " AND pr.status = :status";
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['date_from'])) {
            $sql .= " AND pr.issued_date >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $sql .= " AND pr.issued_date <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }

        if (!empty($filters['search'])) {
            $sql .= " AND (p.first_name LIKE :search 
                           OR p.last_name LIKE :search 
                           OR p.patient_number LIKE :search 
                           OR pr.diagnosis LIKE :search)";
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        $sql .= " GROUP BY pr.id ORDER BY pr.issued_date DESC, pr.id DESC";

        $stmt = $db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get prescriptions by patient ID
     */
    public function getByPatient(int $patientId): array
    {
        $db = $this->getConnection();
        $sql = "SELECT pr.*, 
                       u.first_name AS doctor_first_name, 
                       u.last_name AS doctor_last_name,
                       CONCAT(u.first_name, ' ', u.last_name) AS doctor_name,
                       d.specialization AS doctor_specialization,
                       COUNT(pi.id) AS items_count
                FROM {$this->table} pr
                INNER JOIN doctors d ON pr.doctor_id = d.id
                INNER JOIN users u ON d.user_id = u.id
                LEFT JOIN prescription_items pi ON pr.id = pi.prescription_id
                WHERE pr.patient_id = :patient_id
                GROUP BY pr.id
                ORDER BY pr.issued_date DESC, pr.id DESC";

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':patient_id', $patientId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Create prescription with dynamic medicine items inside a transaction
     */
    public function createWithItems(array $prescriptionData, array $items): int|false
    {
        $db = $this->getConnection();

        try {
            $db->beginTransaction();

            $fields = ['patient_id', 'doctor_id', 'appointment_id', 'diagnosis', 'notes', 'issued_date', 'status'];
            $insertFields = [];
            $placeholders = [];
            $values = [];

            foreach ($fields as $field) {
                if (array_key_exists($field, $prescriptionData)) {
                    $insertFields[] = $field;
                    $placeholders[] = ":{$field}";
                    $values[":{$field}"] = $prescriptionData[$field];
                }
            }

            $sql = "INSERT INTO {$this->table} (" . implode(', ', $insertFields) . ") VALUES (" . implode(', ', $placeholders) . ")";
            $stmt = $db->prepare($sql);
            $stmt->execute($values);

            $prescriptionId = (int)$db->lastInsertId();

            // Insert prescription items
            $itemSql = "INSERT INTO prescription_items 
                        (prescription_id, medicine_id, dosage, frequency, duration_days, quantity, instructions) 
                        VALUES (:prescription_id, :medicine_id, :dosage, :frequency, :duration_days, :quantity, :instructions)";
            $itemStmt = $db->prepare($itemSql);

            foreach ($items as $item) {
                if (empty($item['medicine_id'])) {
                    continue;
                }

                $itemStmt->execute([
                    ':prescription_id' => $prescriptionId,
                    ':medicine_id'     => (int)$item['medicine_id'],
                    ':dosage'          => trim($item['dosage'] ?? ''),
                    ':frequency'       => trim($item['frequency'] ?? ''),
                    ':duration_days'   => !empty($item['duration_days']) ? (int)$item['duration_days'] : 1,
                    ':quantity'        => !empty($item['quantity']) ? (int)$item['quantity'] : 1,
                    ':instructions'    => trim($item['instructions'] ?? ''),
                ]);
            }

            $db->commit();
            return $prescriptionId;
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log("Failed to create prescription: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update prescription status
     */
    public function updateStatus(int $id, string $status): bool
    {
        $db = $this->getConnection();
        $stmt = $db->prepare("UPDATE {$this->table} SET status = :status WHERE id = :id");
        $stmt->bindValue(':status', $status);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
