<?php
namespace App\Models;

use App\Core\Model;

class Surgery extends Model
{
    protected string $table = 'surgeries';

    public function findWithDetails(int $id): ?array
    {
        $sql = "SELECT s.*,
                       CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                       p.patient_number, p.gender AS patient_gender, p.date_of_birth, p.blood_type,
                       CONCAT(u_surg.first_name, ' ', u_surg.last_name) AS lead_surgeon_name,
                       u_surg.phone AS surgeon_phone,
                       CONCAT(u_anes.first_name, ' ', u_anes.last_name) AS anesthesiologist_name,
                       ot.name AS theatre_name, ot.room_number AS theatre_room, ot.theatre_type
                FROM surgeries s
                JOIN patients p ON s.patient_id = p.id
                JOIN doctors d_surg ON s.lead_surgeon_id = d_surg.id
                JOIN users u_surg ON d_surg.user_id = u_surg.id
                LEFT JOIN doctors d_anes ON s.anesthesiologist_id = d_anes.id
                LEFT JOIN users u_anes ON d_anes.user_id = u_anes.id
                JOIN operating_theatres ot ON s.theatre_id = ot.id
                WHERE s.id = ?";
        return $this->db->fetch($sql, [$id]) ?: null;
    }

    public function getAllWithFilters(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $where = ["1=1"];
        $params = [];

        if (!empty($filters['date'])) {
            $where[] = "s.scheduled_date = ?";
            $params[] = $filters['date'];
        }
        if (!empty($filters['theatre_id'])) {
            $where[] = "s.theatre_id = ?";
            $params[] = $filters['theatre_id'];
        }
        if (!empty($filters['status'])) {
            $where[] = "s.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['search'])) {
            $where[] = "(p.first_name LIKE ? OR p.last_name LIKE ? OR s.procedure_name LIKE ? OR s.surgery_number LIKE ?)";
            $term = '%' . $filters['search'] . '%';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $whereClause = implode(' AND ', $where);

        $countSql = "SELECT COUNT(*) FROM surgeries s 
                     JOIN patients p ON s.patient_id = p.id 
                     WHERE {$whereClause}";
        $total = (int)$this->db->fetchColumn($countSql, $params);

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT s.*,
                       CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                       p.patient_number,
                       CONCAT(u_surg.first_name, ' ', u_surg.last_name) AS lead_surgeon_name,
                       ot.name AS theatre_name, ot.room_number AS theatre_room
                FROM surgeries s
                JOIN patients p ON s.patient_id = p.id
                JOIN doctors d_surg ON s.lead_surgeon_id = d_surg.id
                JOIN users u_surg ON d_surg.user_id = u_surg.id
                JOIN operating_theatres ot ON s.theatre_id = ot.id
                WHERE {$whereClause}
                ORDER BY s.scheduled_date DESC, s.scheduled_start_time ASC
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

    public function checkTheatreAvailability(int $theatreId, string $date, string $startTime, string $endTime, ?int $excludeSurgeryId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM surgeries 
                WHERE theatre_id = ? 
                  AND scheduled_date = ? 
                  AND status NOT IN ('Cancelled', 'Completed')
                  AND ((scheduled_start_time < ? AND scheduled_end_time > ?)
                    OR (scheduled_start_time >= ? AND scheduled_start_time < ?))";
        
        $params = [$theatreId, $date, $endTime, $startTime, $startTime, $endTime];

        if ($excludeSurgeryId !== null) {
            $sql .= " AND id != ?";
            $params[] = $excludeSurgeryId;
        }

        $count = (int)$this->db->fetchColumn($sql, $params);
        return $count === 0;
    }

    public function generateSurgeryNumber(): string
    {
        $year = date('Y');
        $sql = "SELECT MAX(id) FROM surgeries";
        $nextId = ((int)$this->db->fetchColumn($sql)) + 1;
        return sprintf('SURG-%s-%04d', $year, $nextId);
    }
}
