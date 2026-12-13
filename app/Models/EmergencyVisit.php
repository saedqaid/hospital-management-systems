<?php
namespace App\Models;

use App\Core\Model;

class EmergencyVisit extends Model
{
    protected string $table = 'emergency_visits';

    public function findWithDetails(int $id): ?array
    {
        $sql = "SELECT ev.*,
                       CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                       p.patient_number, p.gender AS patient_gender, p.date_of_birth, p.blood_type, p.phone AS patient_phone,
                       CONCAT(u_nurse.first_name, ' ', u_nurse.last_name) AS nurse_name,
                       CONCAT(u_doc.first_name, ' ', u_doc.last_name) AS doctor_name,
                       vs.temperature_c, vs.systolic_bp, vs.diastolic_bp, vs.pulse_rate,
                       vs.respiratory_rate, vs.oxygen_saturation, vs.blood_glucose_mg
                FROM emergency_visits ev
                JOIN patients p ON ev.patient_id = p.id
                LEFT JOIN users u_nurse ON ev.triage_nurse_id = u_nurse.id
                LEFT JOIN doctors d ON ev.assigned_doctor_id = d.id
                LEFT JOIN users u_doc ON d.user_id = u_doc.id
                LEFT JOIN vital_signs vs ON vs.id = (
                    SELECT id FROM vital_signs WHERE patient_id = ev.patient_id ORDER BY recorded_at DESC LIMIT 1
                )
                WHERE ev.id = ?";
        return $this->db->fetch($sql, [$id]) ?: null;
    }

    public function getAllWithFilters(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $where = ["1=1"];
        $params = [];

        if (!empty($filters['triage_level'])) {
            $where[] = "ev.triage_level = ?";
            $params[] = $filters['triage_level'];
        }
        if (!empty($filters['status'])) {
            $where[] = "ev.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['search'])) {
            $where[] = "(p.first_name LIKE ? OR p.last_name LIKE ? OR p.patient_number LIKE ? OR ev.chief_complaint LIKE ?)";
            $term = '%' . $filters['search'] . '%';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $whereClause = implode(' AND ', $where);

        $countSql = "SELECT COUNT(*) FROM emergency_visits ev 
                     JOIN patients p ON ev.patient_id = p.id 
                     WHERE {$whereClause}";
        $total = (int)$this->db->fetchColumn($countSql, $params);

        $offset = ($page - 1) * $perPage;
        // Priority order: Level 1 first, then Level 2, etc., then arrival time
        $sql = "SELECT ev.*,
                       CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                       p.patient_number, p.gender AS patient_gender,
                       CONCAT(u_doc.first_name, ' ', u_doc.last_name) AS doctor_name,
                       vs.temperature_c, vs.systolic_bp, vs.diastolic_bp, vs.pulse_rate, vs.oxygen_saturation
                FROM emergency_visits ev
                JOIN patients p ON ev.patient_id = p.id
                LEFT JOIN doctors d ON ev.assigned_doctor_id = d.id
                LEFT JOIN users u_doc ON d.user_id = u_doc.id
                LEFT JOIN vital_signs vs ON vs.id = (
                    SELECT id FROM vital_signs WHERE patient_id = ev.patient_id ORDER BY recorded_at DESC LIMIT 1
                )
                WHERE {$whereClause}
                ORDER BY 
                    CASE ev.status 
                        WHEN 'Triage' THEN 1 
                        WHEN 'Waiting' THEN 2 
                        WHEN 'Under-Treatment' THEN 3 
                        ELSE 4 
                    END ASC,
                    CASE ev.triage_level
                        WHEN 'Level1-Resuscitation' THEN 1
                        WHEN 'Level2-Emergent' THEN 2
                        WHEN 'Level3-Urgent' THEN 3
                        WHEN 'Level4-LessUrgent' THEN 4
                        WHEN 'Level5-NonUrgent' THEN 5
                    END ASC,
                    ev.arrival_datetime ASC
                LIMIT {$perPage} OFFSET {$offset}";

        $items = $this->db->fetchAll($sql, $params);

        return [
            'data' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => ceil($total / $perPage) ?: 1
        ];
    }

    public function getEmergencyKPIs(): array
    {
        $today = date('Y-m-d');
        return [
            'active_er' => (int)$this->db->fetchColumn("SELECT COUNT(*) FROM emergency_visits WHERE status IN ('Triage', 'Waiting', 'Under-Treatment')"),
            'level1_critical' => (int)$this->db->fetchColumn("SELECT COUNT(*) FROM emergency_visits WHERE triage_level = 'Level1-Resuscitation' AND status IN ('Triage', 'Waiting', 'Under-Treatment')"),
            'level2_emergent' => (int)$this->db->fetchColumn("SELECT COUNT(*) FROM emergency_visits WHERE triage_level = 'Level2-Emergent' AND status IN ('Triage', 'Waiting', 'Under-Treatment')"),
            'today_total' => (int)$this->db->fetchColumn("SELECT COUNT(*) FROM emergency_visits WHERE DATE(arrival_datetime) = ?", [$today])
        ];
    }
}
