<?php
namespace App\Models;

use App\Core\Model;

class InsuranceClaim extends Model
{
    protected string $table = 'insurance_claims';

    public function findWithDetails(int $id): ?array
    {
        $sql = "SELECT c.*,
                       CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                       p.patient_number, p.phone AS patient_phone,
                       comp.name AS company_name, comp.code AS company_code, comp.email AS company_email,
                       plan.plan_name, plan.coverage_percentage,
                       inv.invoice_number, inv.total_amount AS invoice_total, inv.payment_status
                FROM insurance_claims c
                JOIN patients p ON c.patient_id = p.id
                JOIN insurance_companies comp ON c.company_id = comp.id
                JOIN insurance_plans plan ON c.plan_id = plan.id
                JOIN invoices inv ON c.invoice_id = inv.id
                WHERE c.id = ?";
        return $this->db->fetch($sql, [$id]) ?: null;
    }

    public function getAllWithFilters(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $where = ["1=1"];
        $params = [];

        if (!empty($filters['company_id'])) {
            $where[] = "c.company_id = ?";
            $params[] = $filters['company_id'];
        }
        if (!empty($filters['status'])) {
            $where[] = "c.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['search'])) {
            $where[] = "(c.claim_number LIKE ? OR p.first_name LIKE ? OR p.last_name LIKE ? OR inv.invoice_number LIKE ?)";
            $term = '%' . $filters['search'] . '%';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $whereClause = implode(' AND ', $where);

        $countSql = "SELECT COUNT(*) FROM insurance_claims c 
                     JOIN patients p ON c.patient_id = p.id 
                     JOIN invoices inv ON c.invoice_id = inv.id 
                     WHERE {$whereClause}";
        $total = (int)$this->db->fetchColumn($countSql, $params);

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT c.*,
                       CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                       p.patient_number,
                       comp.name AS company_name,
                       plan.plan_name,
                       inv.invoice_number
                FROM insurance_claims c
                JOIN patients p ON c.patient_id = p.id
                JOIN insurance_companies comp ON c.company_id = comp.id
                JOIN insurance_plans plan ON c.plan_id = plan.id
                JOIN invoices inv ON c.invoice_id = inv.id
                WHERE {$whereClause}
                ORDER BY c.created_at DESC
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

    public function generateClaimNumber(): string
    {
        $year = date('Y');
        $sql = "SELECT MAX(id) FROM insurance_claims";
        $nextId = ((int)$this->db->fetchColumn($sql)) + 1;
        return sprintf('CLM-%s-%05d', $year, $nextId);
    }

    public function adjudicate(int $claimId, string $status, float $approvedAmount, ?string $rejectionReason = null): bool
    {
        $sql = "UPDATE insurance_claims 
                SET status = ?, approved_amount = ?, rejection_reason = ?, adjudicated_at = NOW() 
                WHERE id = ?";
        return (bool)$this->db->query($sql, [$status, $approvedAmount, $rejectionReason, $claimId]);
    }
}
