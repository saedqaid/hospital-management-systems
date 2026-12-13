<?php

namespace App\Models;

use App\Core\Model;

class LaboratoryRequest extends Model
{
    protected string $table = 'laboratory_requests';

    /**
     * Find a single request by ID with all joined details, or get a list filtered.
     *
     * @param int|null $id Request ID (if null, returns array of requests matching filters)
     * @param array $filters Associative array of filters (status, priority, search, doctor_id)
     * @return array|null
     */
    public function findWithDetails(?int $id = null, array $filters = []): array|null
    {
        $sql = "SELECT 
                    lr.*,
                    p.patient_number,
                    p.first_name AS patient_first_name,
                    p.last_name AS patient_last_name,
                    p.phone AS patient_phone,
                    p.gender AS patient_gender,
                    p.date_of_birth AS patient_dob,
                    p.blood_type AS patient_blood_type,
                    du.first_name AS doctor_first_name,
                    du.last_name AS doctor_last_name,
                    doc.specialization AS doctor_specialization,
                    lt.name AS test_name,
                    lt.category AS test_category,
                    lt.normal_range AS test_normal_range,
                    lt.unit AS test_unit,
                    lt.price AS test_price,
                    lt.turnaround_hours AS test_turnaround,
                    res.id AS result_id,
                    res.result_value,
                    res.result_unit,
                    res.is_abnormal,
                    res.technician_notes,
                    res.reported_at,
                    res.reported_by,
                    tu.first_name AS tech_first_name,
                    tu.last_name AS tech_last_name
                FROM `{$this->table}` lr
                JOIN `patients` p ON lr.patient_id = p.id
                JOIN `doctors` doc ON lr.doctor_id = doc.id
                JOIN `users` du ON doc.user_id = du.id
                JOIN `laboratory_tests` lt ON lr.test_id = lt.id
                LEFT JOIN `laboratory_results` res ON lr.id = res.request_id
                LEFT JOIN `users` tu ON (res.reported_by = tu.id OR lr.technician_id = tu.id)";

        if ($id !== null) {
            $sql .= " WHERE lr.id = ? LIMIT 1";
            return $this->queryOne($sql, [$id]);
        }

        $conditions = [];
        $params = [];

        if (!empty($filters['status'])) {
            $conditions[] = "lr.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['priority'])) {
            $conditions[] = "lr.priority = ?";
            $params[] = $filters['priority'];
        }

        if (!empty($filters['doctor_id'])) {
            $conditions[] = "lr.doctor_id = ?";
            $params[] = (int)$filters['doctor_id'];
        }

        if (!empty($filters['patient_id'])) {
            $conditions[] = "lr.patient_id = ?";
            $params[] = (int)$filters['patient_id'];
        }

        if (!empty($filters['search'])) {
            $conditions[] = "(p.patient_number LIKE ? OR p.first_name LIKE ? OR p.last_name LIKE ? OR lt.name LIKE ?)";
            $kw = "%{$filters['search']}%";
            $params[] = $kw;
            $params[] = $kw;
            $params[] = $kw;
            $params[] = $kw;
        }

        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(" AND ", $conditions);
        }

        $sql .= " ORDER BY 
                    CASE lr.priority 
                        WHEN 'Stat' THEN 1 
                        WHEN 'Urgent' THEN 2 
                        ELSE 3 
                    END,
                    lr.requested_date DESC, 
                    lr.id DESC";

        return $this->query($sql, $params);
    }

    /**
     * Get counts grouped by status.
     *
     * @return array
     */
    public function getStatusCounts(): array
    {
        $sql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN `status` = 'Pending' THEN 1 ELSE 0 END) as pending_count,
                    SUM(CASE WHEN `status` = 'In-Progress' THEN 1 ELSE 0 END) as in_progress_count,
                    SUM(CASE WHEN `status` = 'Completed' THEN 1 ELSE 0 END) as completed_count,
                    SUM(CASE WHEN `status` = 'Cancelled' THEN 1 ELSE 0 END) as cancelled_count,
                    SUM(CASE WHEN `priority` IN ('Urgent', 'Stat') AND `status` != 'Completed' THEN 1 ELSE 0 END) as urgent_pending_count
                FROM `{$this->table}`";

        $result = $this->queryOne($sql);
        return [
            'total'          => (int)($result['total'] ?? 0),
            'pending'        => (int)($result['pending_count'] ?? 0),
            'in_progress'    => (int)($result['in_progress_count'] ?? 0),
            'completed'      => (int)($result['completed_count'] ?? 0),
            'cancelled'      => (int)($result['cancelled_count'] ?? 0),
            'urgent_pending' => (int)($result['urgent_pending_count'] ?? 0),
        ];
    }

    /**
     * Save or update lab result and mark request as completed.
     *
     * @param int $requestId
     * @param array $resultData
     * @param int $userId
     * @return bool
     */
    public function saveResult(int $requestId, array $resultData, int $userId): bool
    {
        $existing = $this->db->fetchOne("SELECT id FROM `laboratory_results` WHERE `request_id` = ?", [$requestId]);

        if ($existing) {
            $sql = "UPDATE `laboratory_results` 
                    SET `result_value` = ?, 
                        `result_unit` = ?, 
                        `is_abnormal` = ?, 
                        `technician_notes` = ?, 
                        `reported_by` = ?, 
                        `reported_at` = NOW() 
                    WHERE `id` = ?";
            $this->db->execute($sql, [
                $resultData['result_value'],
                $resultData['result_unit'] ?? null,
                !empty($resultData['is_abnormal']) ? 1 : 0,
                $resultData['technician_notes'] ?? null,
                $userId,
                $existing['id'],
            ]);
        } else {
            $sql = "INSERT INTO `laboratory_results` 
                    (`request_id`, `result_value`, `result_unit`, `is_abnormal`, `technician_notes`, `reported_by`, `reported_at`) 
                    VALUES (?, ?, ?, ?, ?, ?, NOW())";
            $this->db->execute($sql, [
                $requestId,
                $resultData['result_value'],
                $resultData['result_unit'] ?? null,
                !empty($resultData['is_abnormal']) ? 1 : 0,
                $resultData['technician_notes'] ?? null,
                $userId,
            ]);
        }

        // Update request status to Completed and assign technician
        $flag = $resultData['flag'] ?? (!empty($resultData['is_abnormal']) ? 'Abnormal' : 'Normal');
        $this->db->execute("UPDATE `laboratory_results` SET `flag` = ? WHERE `request_id` = ?", [$flag, $requestId]);

        $updateSql = "UPDATE `{$this->table}` 
                      SET `status` = 'Completed', `technician_id` = ? 
                      WHERE `id` = ?";
        return $this->db->execute($updateSql, [$userId, $requestId]);
    }

    /**
     * Mark sample as collected
     */
    public function collectSample(int $requestId, int $staffUserId): bool
    {
        return $this->db->execute(
            "UPDATE `{$this->table}` 
             SET `status` = 'Sample-Collected', `sample_collected_at` = NOW(), `sample_collected_by` = ? 
             WHERE `id` = ?",
            [$staffUserId, $requestId]
        );
    }

    /**
     * Verify laboratory result by authorized lab director or doctor
     */
    public function verifyResult(int $requestId, int $verifierUserId): bool
    {
        $this->db->execute(
            "UPDATE `laboratory_results` 
             SET `verified_by` = ?, `verified_at` = NOW() 
             WHERE `request_id` = ?",
            [$verifierUserId, $requestId]
        );

        return $this->db->execute(
            "UPDATE `{$this->table}` 
             SET `status` = 'Verified' 
             WHERE `id` = ?",
            [$requestId]
        );
    }
}

