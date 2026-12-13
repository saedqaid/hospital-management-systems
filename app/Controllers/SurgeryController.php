<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Models\Surgery;

class SurgeryController extends Controller
{
    private Surgery $surgeryModel;
    protected Database $db;

    public function __construct()
    {
        $this->requireAuth();
        $this->surgeryModel = new Surgery();
        $this->db = Database::getInstance();
    }

    public function index(): void
    {
        $filters = [
            'date' => $this->get('date', ''),
            'theatre_id' => $this->get('theatre_id', ''),
            'status' => $this->get('status', ''),
            'search' => $this->get('search', ''),
        ];

        $page = (int)$this->get('page', 1);
        $result = $this->surgeryModel->getAllWithFilters($filters, $page, 15);

        // Load theatres for filter dropdown
        $theatres = $this->db->fetchAll("SELECT * FROM operating_theatres ORDER BY name ASC");

        $this->render('surgeries/index', [
            'surgeries' => $result['data'],
            'pagination' => $result,
            'theatres' => $theatres,
            'filters' => $filters,
            'title' => 'جدول العمليات الجراحية'
        ]);
    }

    public function create(): void
    {
        $patients = $this->db->fetchAll("SELECT id, patient_number, CONCAT(first_name, ' ', last_name) AS full_name FROM patients WHERE status = 'Active' ORDER BY first_name ASC");
        $doctors = $this->db->fetchAll("SELECT d.id, CONCAT(u.first_name, ' ', u.last_name) AS full_name, d.specialization 
                                        FROM doctors d JOIN users u ON d.user_id = u.id WHERE u.status = 'Active' ORDER BY u.first_name ASC");
        $theatres = $this->db->fetchAll("SELECT * FROM operating_theatres WHERE status != 'Maintenance' ORDER BY name ASC");

        $this->render('surgeries/create', [
            'patients' => $patients,
            'doctors' => $doctors,
            'theatres' => $theatres,
            'title' => 'جدولة عملية جراحية جديدة'
        ]);
    }

    public function store(): void
    {
        $this->requireCsrf();

        $patientId = (int)$this->post('patient_id');
        $leadSurgeonId = (int)$this->post('lead_surgeon_id');
        $anesthesiologistId = $this->post('anesthesiologist_id') ? (int)$this->post('anesthesiologist_id') : null;
        $theatreId = (int)$this->post('theatre_id');
        $procedureName = trim($this->post('procedure_name', ''));
        $scheduledDate = trim($this->post('scheduled_date', ''));
        $scheduledStartTime = trim($this->post('scheduled_start_time', ''));
        $scheduledEndTime = trim($this->post('scheduled_end_time', ''));
        $preOpDiagnosis = trim($this->post('pre_op_diagnosis', ''));

        if (!$patientId || !$leadSurgeonId || !$theatreId || empty($procedureName) || empty($scheduledDate) || empty($scheduledStartTime) || empty($scheduledEndTime)) {
            Session::flash('error', 'يرجى ملء جميع الحقول الإلزامية لتسجيل العملية.');
            $this->redirect('/surgeries/create');
            return;
        }

        // Validate time range
        if (strtotime($scheduledStartTime) >= strtotime($scheduledEndTime)) {
            Session::flash('error', 'وقت الانتهاء يجب أن يكون بعد وقت البدء.');
            $this->redirect('/surgeries/create');
            return;
        }

        // Check theatre availability
        if (!$this->surgeryModel->checkTheatreAvailability($theatreId, $scheduledDate, $scheduledStartTime, $scheduledEndTime)) {
            Session::flash('error', 'غرفة العمليات المختارة محجوزة في هذا التوقيت! يرجى اختيار موعد آخر أو غرفة عمليات بديلة.');
            $this->redirect('/surgeries/create');
            return;
        }

        $surgeryNumber = $this->surgeryModel->generateSurgeryNumber();

        $surgeryId = $this->surgeryModel->create([
            'surgery_number' => $surgeryNumber,
            'patient_id' => $patientId,
            'lead_surgeon_id' => $leadSurgeonId,
            'anesthesiologist_id' => $anesthesiologistId,
            'theatre_id' => $theatreId,
            'procedure_name' => $procedureName,
            'scheduled_date' => $scheduledDate,
            'scheduled_start_time' => $scheduledStartTime,
            'scheduled_end_time' => $scheduledEndTime,
            'pre_op_diagnosis' => $preOpDiagnosis,
            'status' => 'Scheduled'
        ]);

        $this->logActivity('Schedule Surgery', "Scheduled surgery {$surgeryNumber} for patient ID {$patientId}");
        Session::flash('success', "تمت جدولة العملية الجراحية بنجاح برقم: {$surgeryNumber}");
        $this->redirect('/surgeries/show?id=' . $surgeryId);
    }

    public function show(string|int|null $id = null): void
    {
        $surgeryId = $id ? (int)$id : (int)$this->get('id');
        $surgery = $this->surgeryModel->findWithDetails($surgeryId);

        if (!$surgery) {
            Session::flash('error', 'لم يتم العثور على العملية المطلوبة.');
            $this->redirect('/surgeries');
            return;
        }

        $this->render('surgeries/show', [
            'surgery' => $surgery,
            'title' => 'ملف العملية الجراحية - ' . $surgery['surgery_number']
        ]);
    }

    public function updateStatus(string|int|null $id = null): void
    {
        $this->requireCsrf();
        $surgeryId = $id ? (int)$id : (int)$this->post('surgery_id');
        $newStatus = $this->post('status');

        $validStatuses = ['Scheduled', 'In-Progress', 'Completed', 'Cancelled', 'Postponed'];
        if (!in_array($newStatus, $validStatuses)) {
            Session::flash('error', 'حالة غير صالحة.');
            $this->redirect('/surgeries/show?id=' . $surgeryId);
            return;
        }

        $surgery = $this->surgeryModel->find($surgeryId);
        if (!$surgery) {
            Session::flash('error', 'العملية غير موجودة.');
            $this->redirect('/surgeries');
            return;
        }

        $updateData = ['status' => $newStatus];

        if ($newStatus === 'In-Progress') {
            $updateData['actual_start_time'] = date('Y-m-d H:i:s');
            // Set theatre to Occupied
            $this->db->query("UPDATE operating_theatres SET status = 'Occupied' WHERE id = ?", [$surgery['theatre_id']]);
        } elseif ($newStatus === 'Completed') {
            $updateData['actual_end_time'] = date('Y-m-d H:i:s');
            $updateData['post_op_diagnosis'] = $this->post('post_op_diagnosis') ?: $surgery['post_op_diagnosis'];
            $updateData['operation_notes'] = $this->post('operation_notes') ?: $surgery['operation_notes'];
            $updateData['complications'] = $this->post('complications') ?: $surgery['complications'];
            // Set theatre to Cleaning
            $this->db->query("UPDATE operating_theatres SET status = 'Cleaning' WHERE id = ?", [$surgery['theatre_id']]);
        } elseif (in_array($newStatus, ['Cancelled', 'Postponed'])) {
            $this->db->query("UPDATE operating_theatres SET status = 'Available' WHERE id = ?", [$surgery['theatre_id']]);
        }

        $this->surgeryModel->update($surgeryId, $updateData);
        $this->logActivity('Update Surgery Status', "Updated surgery #{$surgeryId} to {$newStatus}");

        Session::flash('success', "تم تحديث حالة العملية الجراحية إلى: {$newStatus}");
        $this->redirect('/surgeries/show?id=' . $surgeryId);
    }
}
