<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use PDO;
use PDOStatement;

class ReportController extends Controller
{
    /**
     * Database instance / connection helper
     */
    private ?PDO $pdo = null;

    /**
     * Constructor
     */
    public function __construct()
    {
    }

    /**
     * Verify that the current user is an authenticated administrator
     */
    private function requireAdmin(): void
    {
        $this->requireRole(['admin', 'super_admin']);
    }

    /**
     * Get PDO connection from Database singleton
     */
    private function getPdo(): PDO
    {
        if ($this->pdo !== null) {
            return $this->pdo;
        }

        $db = Database::getInstance();

        if (method_exists($db, 'getConnection')) {
            $conn = $db->getConnection();
            if ($conn instanceof PDO) {
                $this->pdo = $conn;
                return $this->pdo;
            }
        }

        if (method_exists($db, 'getPdo')) {
            $conn = $db->getPdo();
            if ($conn instanceof PDO) {
                $this->pdo = $conn;
                return $this->pdo;
            }
        }

        if ($db instanceof PDO) {
            $this->pdo = $db;
            return $this->pdo;
        }

        if (isset($db->pdo) && $db->pdo instanceof PDO) {
            $this->pdo = $db->pdo;
            return $this->pdo;
        }

        if (isset($db->connection) && $db->connection instanceof PDO) {
            $this->pdo = $db->connection;
            return $this->pdo;
        }

        // Fallback or wrapper proxy
        return $db;
    }

    /**
     * Execute a SQL query and return all results as associative array
     */
    private function fetchAll(string $sql, array $params = []): array
    {
        $db = Database::getInstance();
        if (method_exists($db, 'query')) {
            try {
                $res = $db->query($sql, $params);
                if ($res instanceof PDOStatement) {
                    return $res->fetchAll(PDO::FETCH_ASSOC);
                }
                if (is_array($res)) {
                    return $res;
                }
            } catch (\Throwable $e) {
                // Fallback to direct PDO execution
            }
        }

        $pdo = $this->getPdo();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Execute a SQL query and return a single row
     */
    private function fetchOne(string $sql, array $params = []): ?array
    {
        $rows = $this->fetchAll($sql, $params);
        return !empty($rows) ? $rows[0] : null;
    }

    /**
     * Execute a SQL query and return a scalar value
     */
    private function fetchValue(string $sql, array $params = [], $default = 0)
    {
        $row = $this->fetchOne($sql, $params);
        if ($row !== null) {
            return reset($row);
        }
        return $default;
    }

    /**
     * Redirect helper ensuring BASE_URL is respected
     */
    protected function redirect($url): void
    {
        if (defined('BASE_URL') && strpos($url, 'http') !== 0) {
            $url = rtrim(BASE_URL, '/') . '/' . ltrim($url, '/');
        }
        header("Location: {$url}");
        exit;
    }

    /**
     * 1. Report Dashboard (index)
     */
    public function index(): void
    {
        $this->requireAdmin();
        // 1. Patient KPIs
        $totalPatients = (int) $this->fetchValue("SELECT COUNT(*) FROM patients");
        $activePatients = (int) $this->fetchValue("SELECT COUNT(*) FROM patients WHERE status = 'active'");

        // 2. Appointment KPIs
        $totalAppointments = (int) $this->fetchValue("SELECT COUNT(*) FROM appointments");
        $todayAppointments = (int) $this->fetchValue(
            "SELECT COUNT(*) FROM appointments WHERE appointment_date = CURRENT_DATE()"
        );
        $completedAppointments = (int) $this->fetchValue(
            "SELECT COUNT(*) FROM appointments WHERE status = 'completed'"
        );
        $pendingAppointments = (int) $this->fetchValue(
            "SELECT COUNT(*) FROM appointments WHERE status IN ('scheduled', 'pending', 'confirmed')"
        );

        // 3. Financial KPIs
        $totalRevenue = (float) $this->fetchValue("SELECT COALESCE(SUM(amount_paid), 0) FROM invoices");
        $totalBilled = (float) $this->fetchValue("SELECT COALESCE(SUM(total_amount), 0) FROM invoices");
        $unpaidAmount = (float) $this->fetchValue(
            "SELECT COALESCE(SUM(total_amount - amount_paid), 0) FROM invoices WHERE payment_status != 'paid'"
        );
        $paidInvoicesCount = (int) $this->fetchValue(
            "SELECT COUNT(*) FROM invoices WHERE payment_status = 'paid'"
        );
        $unpaidInvoicesCount = (int) $this->fetchValue(
            "SELECT COUNT(*) FROM invoices WHERE payment_status != 'paid'"
        );

        // 4. Appointments by Status breakdown
        $appointmentsByStatus = $this->fetchAll(
            "SELECT status, COUNT(*) AS count 
             FROM appointments 
             GROUP BY status 
             ORDER BY count DESC"
        );

        // 5. Invoices Summary by Status
        $invoicesByStatus = $this->fetchAll(
            "SELECT payment_status, 
                    COUNT(*) AS count, 
                    COALESCE(SUM(total_amount), 0) AS total_amount, 
                    COALESCE(SUM(amount_paid), 0) AS amount_paid 
             FROM invoices 
             GROUP BY payment_status"
        );

        // 6. Recent Appointments
        $recentAppointments = $this->fetchAll(
            "SELECT a.id, a.appointment_date, a.appointment_time, a.status, a.reason,
                    CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                    p.patient_number,
                    CONCAT(u.first_name, ' ', u.last_name) AS doctor_name
             FROM appointments a
             LEFT JOIN patients p ON a.patient_id = p.id
             LEFT JOIN doctors d ON a.doctor_id = d.id
             LEFT JOIN users u ON d.user_id = u.id
             ORDER BY a.appointment_date DESC, a.appointment_time DESC
             LIMIT 5"
        );

        $this->view('reports/index', [
            'totalPatients' => $totalPatients,
            'activePatients' => $activePatients,
            'totalAppointments' => $totalAppointments,
            'todayAppointments' => $todayAppointments,
            'completedAppointments' => $completedAppointments,
            'pendingAppointments' => $pendingAppointments,
            'totalRevenue' => $totalRevenue,
            'totalBilled' => $totalBilled,
            'unpaidAmount' => $unpaidAmount,
            'paidInvoicesCount' => $paidInvoicesCount,
            'unpaidInvoicesCount' => $unpaidInvoicesCount,
            'appointmentsByStatus' => $appointmentsByStatus,
            'invoicesByStatus' => $invoicesByStatus,
            'recentAppointments' => $recentAppointments,
        ]);
    }

    /**
     * 2. Patient Statistics Report
     */
    public function patients(): void
    {
        $this->requireAdmin();
        $totalPatients = (int) $this->fetchValue("SELECT COUNT(*) FROM patients");

        // 1. By Gender
        $byGender = $this->fetchAll(
            "SELECT COALESCE(NULLIF(gender, ''), 'غير محدد') AS gender, 
                    COUNT(*) AS count 
             FROM patients 
             GROUP BY gender 
             ORDER BY count DESC"
        );

        // 2. By Blood Type
        $byBloodType = $this->fetchAll(
            "SELECT COALESCE(NULLIF(blood_type, ''), 'غير محدد') AS blood_type, 
                    COUNT(*) AS count 
             FROM patients 
             GROUP BY blood_type 
             ORDER BY count DESC"
        );

        // 3. By Status
        $byStatus = $this->fetchAll(
            "SELECT COALESCE(NULLIF(status, ''), 'غير محدد') AS status, 
                    COUNT(*) AS count 
             FROM patients 
             GROUP BY status 
             ORDER BY count DESC"
        );

        // 4. By Insurance Provider
        $byInsurance = $this->fetchAll(
            "SELECT COALESCE(NULLIF(insurance_provider, ''), 'بدون تأمين') AS provider_name,
                    COUNT(*) AS count
             FROM patients
             GROUP BY provider_name
             ORDER BY count DESC"
        );

        // Calculate insured vs uninsured
        $insuredCount = (int) $this->fetchValue(
            "SELECT COUNT(*) FROM patients WHERE insurance_provider IS NOT NULL AND insurance_provider != ''"
        );
        $uninsuredCount = $totalPatients - $insuredCount;

        $this->view('reports/patients', [
            'totalPatients' => $totalPatients,
            'byGender' => $byGender,
            'byBloodType' => $byBloodType,
            'byStatus' => $byStatus,
            'byInsurance' => $byInsurance,
            'insuredCount' => $insuredCount,
            'uninsuredCount' => $uninsuredCount,
        ]);
    }

    /**
     * 3. Financial Statistics Report
     */
    public function financial(): void
    {
        $this->requireAdmin();
        // 1. Aggregate totals
        $totalRevenue = (float) $this->fetchValue("SELECT COALESCE(SUM(amount_paid), 0) FROM invoices");
        $totalBilled = (float) $this->fetchValue("SELECT COALESCE(SUM(total_amount), 0) FROM invoices");
        $totalDiscount = (float) $this->fetchValue("SELECT COALESCE(SUM(discount), 0) FROM invoices");
        $totalTax = (float) $this->fetchValue("SELECT COALESCE(SUM(tax), 0) FROM invoices");
        $unpaidAmount = (float) $this->fetchValue(
            "SELECT COALESCE(SUM(total_amount - amount_paid), 0) FROM invoices WHERE payment_status != 'paid'"
        );
        $totalInvoices = (int) $this->fetchValue("SELECT COUNT(*) FROM invoices");

        // 2. Paid / Unpaid breakdown
        $invoicesByStatus = $this->fetchAll(
            "SELECT payment_status,
                    COUNT(*) AS invoice_count,
                    COALESCE(SUM(total_amount), 0) AS total_billed,
                    COALESCE(SUM(amount_paid), 0) AS total_paid,
                    COALESCE(SUM(total_amount - amount_paid), 0) AS balance_due
             FROM invoices
             GROUP BY payment_status
             ORDER BY invoice_count DESC"
        );

        // 3. Revenue by Payment Method
        $byPaymentMethod = $this->fetchAll(
            "SELECT COALESCE(NULLIF(payment_method, ''), 'غير محدد') AS payment_method,
                    COUNT(*) AS invoice_count,
                    COALESCE(SUM(amount_paid), 0) AS total_collected
             FROM invoices
             WHERE amount_paid > 0
             GROUP BY payment_method
             ORDER BY total_collected DESC"
        );

        // 4. Revenue by Month (Last 12 months)
        $revenueByMonth = $this->fetchAll(
            "SELECT DATE_FORMAT(COALESCE(paid_date, issued_date), '%Y-%m') AS month,
                    COUNT(*) AS invoice_count,
                    COALESCE(SUM(total_amount), 0) AS total_billed,
                    COALESCE(SUM(amount_paid), 0) AS total_collected,
                    COALESCE(SUM(total_amount - amount_paid), 0) AS total_unpaid
             FROM invoices
             WHERE COALESCE(paid_date, issued_date) IS NOT NULL
             GROUP BY DATE_FORMAT(COALESCE(paid_date, issued_date), '%Y-%m')
             ORDER BY month DESC
             LIMIT 12"
        );

        // 5. Recent Invoices
        $recentInvoices = $this->fetchAll(
            "SELECT i.id, i.invoice_number, i.total_amount, i.amount_paid, 
                    i.payment_status, i.payment_method, i.issued_date,
                    CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                    p.patient_number
             FROM invoices i
             LEFT JOIN patients p ON i.patient_id = p.id
             ORDER BY i.issued_date DESC, i.id DESC
             LIMIT 10"
        );

        $this->view('reports/financial', [
            'totalRevenue' => $totalRevenue,
            'totalBilled' => $totalBilled,
            'totalDiscount' => $totalDiscount,
            'totalTax' => $totalTax,
            'unpaidAmount' => $unpaidAmount,
            'totalInvoices' => $totalInvoices,
            'invoicesByStatus' => $invoicesByStatus,
            'byPaymentMethod' => $byPaymentMethod,
            'revenueByMonth' => $revenueByMonth,
            'recentInvoices' => $recentInvoices,
        ]);
    }

    /**
     * 4. Appointment Statistics Report
     */
    public function appointments(): void
    {
        $this->requireAdmin();
        $totalAppointments = (int) $this->fetchValue("SELECT COUNT(*) FROM appointments");

        // 1. By Status
        $byStatus = $this->fetchAll(
            "SELECT status, COUNT(*) AS count 
             FROM appointments 
             GROUP BY status 
             ORDER BY count DESC"
        );

        // 2. By Doctor
        $byDoctor = $this->fetchAll(
            "SELECT d.id AS doctor_id,
                    CONCAT(u.first_name, ' ', u.last_name) AS doctor_name,
                    dep.name AS department_name,
                    d.specialization,
                    COUNT(a.id) AS total_appointments,
                    SUM(CASE WHEN a.status = 'completed' THEN 1 ELSE 0 END) AS completed_count,
                    SUM(CASE WHEN a.status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_count,
                    SUM(CASE WHEN a.status IN ('scheduled', 'pending', 'confirmed') THEN 1 ELSE 0 END) AS pending_count
             FROM doctors d
             JOIN users u ON d.user_id = u.id
             LEFT JOIN departments dep ON d.department_id = dep.id
             LEFT JOIN appointments a ON a.doctor_id = d.id
             GROUP BY d.id, u.first_name, u.last_name, dep.name, d.specialization
             ORDER BY total_appointments DESC"
        );

        // 3. By Month (Last 12 months)
        $byMonth = $this->fetchAll(
            "SELECT DATE_FORMAT(appointment_date, '%Y-%m') AS month,
                    COUNT(*) AS total_count,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_count,
                    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_count,
                    SUM(CASE WHEN status IN ('scheduled', 'pending', 'confirmed') THEN 1 ELSE 0 END) AS pending_count
             FROM appointments
             WHERE appointment_date IS NOT NULL
             GROUP BY DATE_FORMAT(appointment_date, '%Y-%m')
             ORDER BY month DESC
             LIMIT 12"
        );

        // 4. Today's Appointments breakdown
        $todayTotal = (int) $this->fetchValue(
            "SELECT COUNT(*) FROM appointments WHERE appointment_date = CURRENT_DATE()"
        );
        $todayCompleted = (int) $this->fetchValue(
            "SELECT COUNT(*) FROM appointments WHERE appointment_date = CURRENT_DATE() AND status = 'completed'"
        );
        $todayPending = (int) $this->fetchValue(
            "SELECT COUNT(*) FROM appointments WHERE appointment_date = CURRENT_DATE() AND status IN ('scheduled', 'pending', 'confirmed')"
        );

        $this->view('reports/appointments', [
            'totalAppointments' => $totalAppointments,
            'byStatus' => $byStatus,
            'byDoctor' => $byDoctor,
            'byMonth' => $byMonth,
            'todayTotal' => $todayTotal,
            'todayCompleted' => $todayCompleted,
            'todayPending' => $todayPending,
        ]);
    }
}
