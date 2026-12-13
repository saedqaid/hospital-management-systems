<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;

/**
 * DashboardController
 * Loads statistical metrics, recent appointments, and role-specific information
 * for administrators, doctors, patients, receptionists, pharmacists, and lab staff.
 */
class DashboardController extends Controller
{
    /**
     * Display the system dashboard according to user role.
     */
    public function index(): void
    {
        $this->requireAuth();

        $user = Auth::user();
        $role = Auth::role() ?? 'guest';
        $userId = Auth::id();
        $db = Database::getInstance();
        $today = date('Y-m-d');

        $stats = [];
        $recentAppointments = [];
        $additionalData = [];

        switch ($role) {
            case 'doctor':
                // Fetch doctor record linked to current user
                $doctor = $db->fetchOne(
                    "SELECT id, department_id, specialization, room_number FROM doctors WHERE user_id = ? LIMIT 1",
                    [$userId]
                );
                $doctorId = $doctor ? (int) $doctor['id'] : 0;

                $todayAppts = $db->fetchOne(
                    "SELECT COUNT(*) AS cnt FROM appointments WHERE doctor_id = ? AND appointment_date = ?",
                    [$doctorId, $today]
                );
                $scheduledAppts = $db->fetchOne(
                    "SELECT COUNT(*) AS cnt FROM appointments WHERE doctor_id = ? AND status = 'Scheduled'",
                    [$doctorId]
                );
                $completedAppts = $db->fetchOne(
                    "SELECT COUNT(*) AS cnt FROM appointments WHERE doctor_id = ? AND status = 'Completed'",
                    [$doctorId]
                );
                $totalPatientsTreated = $db->fetchOne(
                    "SELECT COUNT(DISTINCT patient_id) AS cnt FROM appointments WHERE doctor_id = ?",
                    [$doctorId]
                );
                $activePrescriptions = $db->fetchOne(
                    "SELECT COUNT(*) AS cnt FROM prescriptions WHERE doctor_id = ? AND status = 'Active'",
                    [$doctorId]
                );
                $pendingLabRequests = $db->fetchOne(
                    "SELECT COUNT(*) AS cnt FROM laboratory_requests WHERE doctor_id = ? AND status = 'Pending'",
                    [$doctorId]
                );

                $stats = [
                    'appointments_today'    => (int) ($todayAppts['cnt'] ?? 0),
                    'appointments_scheduled' => (int) ($scheduledAppts['cnt'] ?? 0),
                    'appointments_completed' => (int) ($completedAppts['cnt'] ?? 0),
                    'total_patients'        => (int) ($totalPatientsTreated['cnt'] ?? 0),
                    'active_prescriptions'  => (int) ($activePrescriptions['cnt'] ?? 0),
                    'pending_lab_requests'  => (int) ($pendingLabRequests['cnt'] ?? 0),
                ];

                $recentAppointments = $db->fetchAll(
                    "SELECT a.*, 
                            CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                            p.patient_number,
                            p.phone AS patient_phone,
                            p.gender AS patient_gender,
                            p.blood_type AS patient_blood_type
                     FROM appointments a
                     JOIN patients p ON a.patient_id = p.id
                     WHERE a.doctor_id = ?
                     ORDER BY a.appointment_date DESC, a.appointment_time DESC
                     LIMIT 10",
                    [$doctorId]
                );

                $additionalData['doctorInfo'] = $doctor;
                break;

            case 'patient':
                // Fetch patient record linked to current user
                $patient = $db->fetchOne(
                    "SELECT id, patient_number, blood_type FROM patients WHERE user_id = ? LIMIT 1",
                    [$userId]
                );
                $patientId = $patient ? (int) $patient['id'] : 0;

                $upcomingAppts = $db->fetchOne(
                    "SELECT COUNT(*) AS cnt FROM appointments 
                     WHERE patient_id = ? AND appointment_date >= ? AND status = 'Scheduled'",
                    [$patientId, $today]
                );
                $activePrescriptions = $db->fetchOne(
                    "SELECT COUNT(*) AS cnt FROM prescriptions 
                     WHERE patient_id = ? AND status = 'Active'",
                    [$patientId]
                );
                $totalLabRequests = $db->fetchOne(
                    "SELECT COUNT(*) AS cnt FROM laboratory_requests WHERE patient_id = ?",
                    [$patientId]
                );
                $unpaidInvoices = $db->fetchOne(
                    "SELECT COUNT(*) AS cnt, COALESCE(SUM(total_amount - amount_paid), 0) AS balance 
                     FROM invoices 
                     WHERE patient_id = ? AND payment_status IN ('Unpaid', 'Partial')",
                    [$patientId]
                );

                $stats = [
                    'upcoming_appointments' => (int) ($upcomingAppts['cnt'] ?? 0),
                    'active_prescriptions'  => (int) ($activePrescriptions['cnt'] ?? 0),
                    'total_lab_requests'    => (int) ($totalLabRequests['cnt'] ?? 0),
                    'unpaid_invoices_count' => (int) ($unpaidInvoices['cnt'] ?? 0),
                    'unpaid_balance'        => (float) ($unpaidInvoices['balance'] ?? 0),
                ];

                $recentAppointments = $db->fetchAll(
                    "SELECT a.*, 
                            CONCAT(u.first_name, ' ', u.last_name) AS doctor_name,
                            doc.specialization,
                            doc.room_number
                     FROM appointments a
                     JOIN doctors doc ON a.doctor_id = doc.id
                     JOIN users u ON doc.user_id = u.id
                     WHERE a.patient_id = ?
                     ORDER BY a.appointment_date DESC, a.appointment_time DESC
                     LIMIT 10",
                    [$patientId]
                );

                $additionalData['prescriptions'] = $db->fetchAll(
                    "SELECT pr.*, 
                            CONCAT(u.first_name, ' ', u.last_name) AS doctor_name,
                            doc.specialization
                     FROM prescriptions pr
                     JOIN doctors doc ON pr.doctor_id = doc.id
                     JOIN users u ON doc.user_id = u.id
                     WHERE pr.patient_id = ?
                     ORDER BY pr.issued_date DESC
                     LIMIT 5",
                    [$patientId]
                );
                $additionalData['patientInfo'] = $patient;
                break;

            case 'pharmacist':
                $totalMedicines = $db->fetchOne("SELECT COUNT(*) AS cnt FROM medicines WHERE status = 'Available'");
                $lowStock = $db->fetchOne(
                    "SELECT COUNT(*) AS cnt FROM medicines WHERE stock_quantity <= reorder_level AND status = 'Available'"
                );
                $outOfStock = $db->fetchOne(
                    "SELECT COUNT(*) AS cnt FROM medicines WHERE stock_quantity = 0 OR status = 'Out of Stock'"
                );
                $pendingPrescriptions = $db->fetchOne(
                    "SELECT COUNT(*) AS cnt FROM prescriptions WHERE status = 'Active'"
                );

                $stats = [
                    'total_medicines'       => (int) ($totalMedicines['cnt'] ?? 0),
                    'low_stock_medicines'   => (int) ($lowStock['cnt'] ?? 0),
                    'out_of_stock'          => (int) ($outOfStock['cnt'] ?? 0),
                    'pending_prescriptions' => (int) ($pendingPrescriptions['cnt'] ?? 0),
                ];

                $additionalData['recentPrescriptions'] = $db->fetchAll(
                    "SELECT pr.*, 
                            CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                            p.patient_number,
                            CONCAT(u.first_name, ' ', u.last_name) AS doctor_name
                     FROM prescriptions pr
                     JOIN patients p ON pr.patient_id = p.id
                     JOIN doctors doc ON pr.doctor_id = doc.id
                     JOIN users u ON doc.user_id = u.id
                     ORDER BY pr.issued_date DESC
                     LIMIT 10"
                );
                break;

            case 'lab_staff':
                $pendingRequests = $db->fetchOne(
                    "SELECT COUNT(*) AS cnt FROM laboratory_requests WHERE status = 'Pending'"
                );
                $inProgressRequests = $db->fetchOne(
                    "SELECT COUNT(*) AS cnt FROM laboratory_requests WHERE status = 'In-Progress'"
                );
                $completedToday = $db->fetchOne(
                    "SELECT COUNT(*) AS cnt FROM laboratory_results WHERE DATE(reported_at) = ?",
                    [$today]
                );
                $activeTestsCatalog = $db->fetchOne(
                    "SELECT COUNT(*) AS cnt FROM laboratory_tests WHERE status = 'Active'"
                );

                $stats = [
                    'pending_lab_requests'  => (int) ($pendingRequests['cnt'] ?? 0),
                    'in_progress_requests'  => (int) ($inProgressRequests['cnt'] ?? 0),
                    'completed_today'       => (int) ($completedToday['cnt'] ?? 0),
                    'active_catalog_tests'  => (int) ($activeTestsCatalog['cnt'] ?? 0),
                ];

                $additionalData['recentLabRequests'] = $db->fetchAll(
                    "SELECT lr.*, 
                            lt.name AS test_name,
                            CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                            p.patient_number,
                            CONCAT(u.first_name, ' ', u.last_name) AS doctor_name
                     FROM laboratory_requests lr
                     JOIN laboratory_tests lt ON lr.test_id = lt.id
                     JOIN patients p ON lr.patient_id = p.id
                     JOIN doctors doc ON lr.doctor_id = doc.id
                     JOIN users u ON doc.user_id = u.id
                     ORDER BY lr.requested_date DESC, lr.id DESC
                     LIMIT 10"
                );
                break;

            case 'admin':
            case 'receptionist':
            default:
                // Global hospital statistics for Admin and Receptionist
                $patientsCount = $db->fetchOne("SELECT COUNT(*) AS cnt FROM patients WHERE status != 'Deceased'");
                $doctorsCount = $db->fetchOne("SELECT COUNT(*) AS cnt FROM doctors");
                $todayAppts = $db->fetchOne(
                    "SELECT COUNT(*) AS cnt FROM appointments WHERE appointment_date = ?",
                    [$today]
                );
                $pendingLab = $db->fetchOne(
                    "SELECT COUNT(*) AS cnt FROM laboratory_requests WHERE status = 'Pending'"
                );
                $revenue = $db->fetchOne(
                    "SELECT COALESCE(SUM(amount_paid), 0) AS total FROM invoices WHERE payment_status IN ('Paid', 'Partial')"
                );
                $activePrescriptions = $db->fetchOne(
                    "SELECT COUNT(*) AS cnt FROM prescriptions WHERE status = 'Active'"
                );

                $stats = [
                    'total_patients'        => (int) ($patientsCount['cnt'] ?? 0),
                    'total_doctors'         => (int) ($doctorsCount['cnt'] ?? 0),
                    'appointments_today'    => (int) ($todayAppts['cnt'] ?? 0),
                    'pending_lab_requests'  => (int) ($pendingLab['cnt'] ?? 0),
                    'revenue'               => (float) ($revenue['total'] ?? 0),
                    'active_prescriptions'  => (int) ($activePrescriptions['cnt'] ?? 0),
                ];

                $recentAppointments = $db->fetchAll(
                    "SELECT a.*, 
                            CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                            p.patient_number,
                            CONCAT(u.first_name, ' ', u.last_name) AS doctor_name,
                            doc.specialization
                     FROM appointments a
                     JOIN patients p ON a.patient_id = p.id
                     JOIN doctors doc ON a.doctor_id = doc.id
                     JOIN users u ON doc.user_id = u.id
                     LEFT JOIN departments d ON doc.department_id = d.id
                     ORDER BY a.appointment_date DESC, a.appointment_time DESC
                     LIMIT 10"
                );

                $additionalData['recentPatients'] = $db->fetchAll(
                    "SELECT p.* 
                     FROM patients p 
                     ORDER BY p.id DESC 
                     LIMIT 5"
                );
                break;
        }

        $this->view('dashboard/index', [
            'pageTitle'          => 'لوحة التحكم',
            'role'               => $role,
            'user'               => $user,
            'stats'              => $stats,
            'recentAppointments' => $recentAppointments,
            'additionalData'     => $additionalData,
            'today'              => $today,
        ]);
    }
}
