<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;

class AuditController extends Controller
{
    protected Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function index(): void
    {
        $this->requireRole(['admin', 'super_admin']);
        $search = trim($this->get('search', ''));
        $action = trim($this->get('action', ''));
        $page = max(1, (int)$this->get('page', 1));
        $perPage = 20;
        $offset = ($page - 1) * $perPage;

        $where = ["1=1"];
        $params = [];

        if (!empty($search)) {
            $where[] = "(al.details LIKE ? OR al.ip_address LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)";
            $term = "%{$search}%";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        if (!empty($action)) {
            $where[] = "al.action = ?";
            $params[] = $action;
        }

        $whereClause = implode(' AND ', $where);

        $total = (int)$this->db->fetchColumn(
            "SELECT COUNT(*) FROM audit_logs al LEFT JOIN users u ON al.user_id = u.id WHERE {$whereClause}",
            $params
        );

        $logs = $this->db->fetchAll(
            "SELECT al.*, CONCAT(u.first_name, ' ', u.last_name) AS user_name, u.email 
             FROM audit_logs al 
             LEFT JOIN users u ON al.user_id = u.id 
             WHERE {$whereClause} 
             ORDER BY al.created_at DESC 
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        $actions = $this->db->fetchAll("SELECT DISTINCT action FROM audit_logs ORDER BY action ASC");

        $this->render('audit/index', [
            'logs' => $logs,
            'actions' => $actions,
            'search' => $search,
            'selectedAction' => $action,
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'last_page' => ceil($total / $perPage) ?: 1
            ],
            'title' => 'سجل تدقيق وأمان العمليات (Audit Trail)'
        ]);
    }
}
