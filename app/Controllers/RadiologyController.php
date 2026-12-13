<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Validator;

class RadiologyController extends Controller
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * List radiology requests
     */
    public function index(): void
    {
        $this->requireRole(['admin', 'doctor', 'radiologist']);

        $status = $this->input('status', '');
        $params = [];
        $sql = "SELECT rr.*, rt.name AS test_name, rt.modality,
                       CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                       p.patient_number,
                       CONCAT(ud.first_name, ' ', ud.last_name) AS doctor_name,
                       CONCAT(ur.first_name, ' ', ur.last_name) AS radiologist_name
                FROM radiology_requests rr
                JOIN radiology_tests rt ON rr.test_id = rt.id
                JOIN patients p ON rr.patient_id = p.id
                JOIN doctors d ON rr.doctor_id = d.id
                JOIN users ud ON d.user_id = ud.id
                LEFT JOIN users ur ON rr.radiologist_id = ur.id";

        if (!empty($status)) {
            $sql .= " WHERE rr.status = ?";
            $params[] = $status;
        }

        $sql .= " ORDER BY rr.requested_date DESC, rr.id DESC";
        $requests = $this->db->fetchAll($sql, $params);

        $counts = $this->db->fetchOne("
            SELECT COUNT(*) AS total,
                   SUM(CASE WHEN status = 'Ordered' THEN 1 ELSE 0 END) AS ordered_count,
                   SUM(CASE WHEN status = 'Scheduled' THEN 1 ELSE 0 END) AS scheduled_count,
                   SUM(CASE WHEN status = 'Performed' THEN 1 ELSE 0 END) AS performed_count,
                   SUM(CASE WHEN status IN ('Reported', 'Verified') THEN 1 ELSE 0 END) AS completed_count
            FROM radiology_requests
        ");

        $this->view('radiology/index', [
            'pageTitle' => 'إدارة الفحوصات والتقارير الإشعاعية',
            'requests'  => $requests,
            'counts'    => $counts,
            'status'    => $status,
        ]);
    }

    /**
     * Show form to order new radiology examination
     */
    public function create(): void
    {
        $this->requireRole(['admin', 'doctor']);

        $patients = $this->db->fetchAll("SELECT id, patient_number, first_name, last_name FROM patients WHERE status = 'Active' ORDER BY first_name");
        $doctors = $this->db->fetchAll("SELECT d.id, u.first_name, u.last_name, d.specialization FROM doctors d JOIN users u ON d.user_id = u.id ORDER BY u.first_name");
        $tests = $this->db->fetchAll("SELECT * FROM radiology_tests WHERE status = 'Active' ORDER BY modality, name");

        $this->view('radiology/create', [
            'pageTitle' => 'طلب فحص إشعاعي جديد',
            'patients'  => $patients,
            'doctors'   => $doctors,
            'tests'     => $tests,
            'preselectedPatientId' => (int)$this->input('patient_id', 0),
        ]);
    }

    /**
     * Store new radiology request
     */
    public function store(): void
    {
        $this->requireRole(['admin', 'doctor']);
        Csrf::check();

        $data = $this->allInput();
        $validator = Validator::make($data)
            ->required('patient_id', 'المريض')
            ->required('doctor_id', 'الطبيب المعالج')
            ->required('test_id', 'فحص الأشعة')
            ->required('requested_date', 'تاريخ الطلب');

        if ($validator->fails()) {
            $this->setFlash('error', $validator->firstError() ?? 'يرجى تصحيح الأخطاء في النموذج');
            $this->redirect('radiology/create');
            return;
        }

        $this->db->execute(
            "INSERT INTO radiology_requests (patient_id, doctor_id, test_id, priority, clinical_indication, requested_date, status)
             VALUES (?, ?, ?, ?, ?, ?, 'Ordered')",
            [
                (int)$data['patient_id'],
                (int)$data['doctor_id'],
                (int)$data['test_id'],
                $data['priority'] ?? 'Routine',
                trim($data['clinical_indication'] ?? ''),
                $data['requested_date'],
            ]
        );

        $id = $this->db->lastInsertId();
        $this->setFlash('success', 'تم تسجيل طلب فحص الأشعة بنجاح برقم #' . $id);
        $this->redirect('radiology/' . $id);
    }

    /**
     * Show request and diagnosis report
     */
    public function show(int|string $id): void
    {
        $this->requireRole(['admin', 'doctor', 'radiologist']);
        $reqId = (int)$id;

        $request = $this->db->fetchOne("
            SELECT rr.*, rt.name AS test_name, rt.modality, rt.body_part, rt.price,
                   p.patient_number, p.first_name AS patient_first_name, p.last_name AS patient_last_name,
                   p.gender AS patient_gender, p.date_of_birth AS patient_dob, p.phone AS patient_phone,
                   p.blood_type AS patient_blood_type,
                   CONCAT(ud.first_name, ' ', ud.last_name) AS doctor_name,
                   d.specialization AS doctor_specialization,
                   rep.id AS report_id, rep.findings, rep.impression, rep.recommendations,
                   rep.image_file_path, rep.reported_at, rep.verified_at,
                   CONCAT(ur.first_name, ' ', ur.last_name) AS radiologist_name,
                   CONCAT(uv.first_name, ' ', uv.last_name) AS verifier_name
            FROM radiology_requests rr
            JOIN radiology_tests rt ON rr.test_id = rt.id
            JOIN patients p ON rr.patient_id = p.id
            JOIN doctors d ON rr.doctor_id = d.id
            JOIN users ud ON d.user_id = ud.id
            LEFT JOIN radiology_reports rep ON rr.id = rep.request_id
            LEFT JOIN users ur ON rep.reported_by = ur.id
            LEFT JOIN users uv ON rep.verified_by = uv.id
            WHERE rr.id = ?
        ", [$reqId]);

        if (!$request) {
            $this->setFlash('error', 'طلب الأشعة غير موجود');
            $this->redirect('radiology');
            return;
        }

        $this->view('radiology/show', [
            'pageTitle' => 'تفاصيل فحص الأشعة #' . $request['id'],
            'request'   => $request,
        ]);
    }

    /**
     * Perform examination status update
     */
    public function perform(int|string $id): void
    {
        $this->requireRole(['admin', 'radiologist']);
        $reqId = (int)$id;

        $this->db->execute(
            "UPDATE radiology_requests SET status = 'Performed', radiologist_id = ? WHERE id = ?",
            [(int)Auth::id(), $reqId]
        );

        $this->setFlash('success', 'تم تأكيد إجراء وتصوير فحص الأشعة بنجاح');
        $this->redirect('radiology/' . $reqId);
    }

    /**
     * Submit diagnostic radiologist report
     */
    public function saveReport(int|string $id): void
    {
        $this->requireRole(['admin', 'radiologist']);
        Csrf::check();

        $reqId = (int)$id;
        $findings = trim($_POST['findings'] ?? '');
        $impression = trim($_POST['impression'] ?? '');
        $recommendations = trim($_POST['recommendations'] ?? '');

        if (empty($findings) || empty($impression)) {
            $this->setFlash('error', 'يرجى تعبئة المشاهدات الطبية والاستنتاج التشخيصي');
            $this->redirect('radiology/' . $reqId);
            return;
        }

        $existing = $this->db->fetchOne("SELECT id FROM radiology_reports WHERE request_id = ?", [$reqId]);

        if ($existing) {
            $this->db->execute(
                "UPDATE radiology_reports SET findings = ?, impression = ?, recommendations = ?, reported_by = ?, reported_at = NOW() WHERE id = ?",
                [$findings, $impression, $recommendations, (int)Auth::id(), $existing['id']]
            );
        } else {
            $this->db->execute(
                "INSERT INTO radiology_reports (request_id, findings, impression, recommendations, reported_by, reported_at)
                 VALUES (?, ?, ?, ?, ?, NOW())",
                [$reqId, $findings, $impression, $recommendations, (int)Auth::id()]
            );
        }

        $this->db->execute("UPDATE radiology_requests SET status = 'Reported', radiologist_id = ? WHERE id = ?", [(int)Auth::id(), $reqId]);

        $this->setFlash('success', 'تم اعتماد تقرير الأشعة التشخيصي بنجاح');
        $this->redirect('radiology/' . $reqId);
    }
}
