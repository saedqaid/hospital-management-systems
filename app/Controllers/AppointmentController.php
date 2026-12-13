<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Validator;
use App\Core\Session;
use App\Core\Database;
use App\Models\Appointment;
use PDO;

class AppointmentController extends Controller
{
    protected Appointment $appointmentModel;
    protected PDO $db;

    public function __construct()
    {
        // Require authentication for all appointment actions
        if (!Auth::check()) {
            Session::setFlash('error', 'يرجى تسجيل الدخول للوصول إلى نظام المواعيد');
            $this->redirectTo('/login');
            return;
        }

        $this->appointmentModel = new Appointment();
        $dbInstance = Database::getInstance();
        $this->db = method_exists($dbInstance, 'getConnection') ? $dbInstance->getConnection() : $dbInstance;
    }

    /**
     * Safe redirect helper
     */
    protected function redirectTo(string $path): void
    {
        if (method_exists(parent::class, 'redirect')) {
            parent::redirect($path);
            return;
        }

        $url = $path;
        if (!str_starts_with($path, 'http://') && !str_starts_with($path, 'https://')) {
            $base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
            $url = $base . '/' . ltrim($path, '/');
        }
        header("Location: {$url}");
        exit;
    }

    /**
     * Safe render helper
     */
    protected function renderView(string $view, array $data = []): void
    {
        $this->view($view, $data);
    }

    /**
     * List appointments with filters
     */
    public function index(): void
    {
        $filters = [
            'date_from' => $_GET['date_from'] ?? '',
            'date_to'   => $_GET['date_to'] ?? '',
            'doctor_id' => $_GET['doctor_id'] ?? '',
            'status'    => $_GET['status'] ?? '',
        ];

        // If logged-in user is a doctor, restrict or default to their doctor_id
        $currentUser = Auth::user();
        $isDoctor = false;
        $userDoctorId = null;

        if (isset($currentUser['role']) && $currentUser['role'] === 'doctor') {
            $isDoctor = true;
            $stmt = $this->db->prepare("SELECT id FROM doctors WHERE user_id = :user_id LIMIT 1");
            $stmt->bindValue(':user_id', $currentUser['id'], PDO::PARAM_INT);
            $stmt->execute();
            $userDoctorId = $stmt->fetchColumn();

            if ($userDoctorId && empty($filters['doctor_id'])) {
                $filters['doctor_id'] = $userDoctorId;
            }
        }

        $appointments = $this->appointmentModel->getAllWithDetails($filters);

        // Fetch doctors for filter dropdown
        $stmtDoctors = $this->db->query("
            SELECT d.id, u.first_name, u.last_name, d.specialization 
            FROM doctors d 
            INNER JOIN users u ON d.user_id = u.id 
            ORDER BY u.first_name ASC
        ");
        $doctors = $stmtDoctors->fetchAll(PDO::FETCH_ASSOC);

        $this->renderView('appointments/index', [
            'title'        => 'إدارة المواعيد',
            'appointments' => $appointments,
            'doctors'      => $doctors,
            'filters'      => $filters,
            'isDoctor'     => $isDoctor,
            'userDoctorId' => $userDoctorId,
        ]);
    }

    /**
     * Show create appointment form
     */
    public function create(): void
    {
        // Fetch active patients
        $stmtPatients = $this->db->query("
            SELECT id, first_name, last_name, patient_number, phone 
            FROM patients 
            ORDER BY first_name ASC, last_name ASC
        ");
        $patients = $stmtPatients->fetchAll(PDO::FETCH_ASSOC);

        // Fetch active doctors
        $stmtDoctors = $this->db->query("
            SELECT d.id, u.first_name, u.last_name, d.specialization, d.room_number 
            FROM doctors d 
            INNER JOIN users u ON d.user_id = u.id 
            ORDER BY u.first_name ASC
        ");
        $doctors = $stmtDoctors->fetchAll(PDO::FETCH_ASSOC);

        // Default doctor if logged in as doctor
        $selectedDoctorId = $_GET['doctor_id'] ?? null;
        $selectedPatientId = $_GET['patient_id'] ?? null;

        $currentUser = Auth::user();
        if (!$selectedDoctorId && isset($currentUser['role']) && $currentUser['role'] === 'doctor') {
            $stmt = $this->db->prepare("SELECT id FROM doctors WHERE user_id = :user_id LIMIT 1");
            $stmt->bindValue(':user_id', $currentUser['id'], PDO::PARAM_INT);
            $stmt->execute();
            $selectedDoctorId = $stmt->fetchColumn() ?: null;
        }

        $this->renderView('appointments/create', [
            'title'             => 'حجز موعد جديد',
            'patients'          => $patients,
            'doctors'           => $doctors,
            'selectedDoctorId'  => $selectedDoctorId,
            'selectedPatientId' => $selectedPatientId,
            'old'               => $_SESSION['_old_input'] ?? [],
        ]);

        unset($_SESSION['_old_input']);
    }

    /**
     * Store new appointment
     */
    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirectTo('/appointments');
            return;
        }

        // Validate CSRF token if method exists
        if (class_exists(Csrf::class) && method_exists(Csrf::class, 'validate')) {
            $token = $_POST['_csrf_token'] ?? $_POST['_token'] ?? $_POST['csrf_token'] ?? '';
            if (!Csrf::validate($token)) {
                Session::setFlash('error', 'رمز التحقق من الأمان غير صالح، يرجى إعادة المحاولة');
                $this->redirectTo('/appointments/create');
                return;
            }
        }

        $patientId = trim($_POST['patient_id'] ?? '');
        $doctorId = trim($_POST['doctor_id'] ?? '');
        $appointmentDate = trim($_POST['appointment_date'] ?? '');
        $appointmentTime = trim($_POST['appointment_time'] ?? '');
        $durationMinutes = trim($_POST['duration_minutes'] ?? '30');
        $reason = trim($_POST['reason'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        $status = trim($_POST['status'] ?? 'scheduled');

        // Validation
        $errors = [];
        if (empty($patientId) || !is_numeric($patientId)) {
            $errors[] = 'يرجى اختيار المريض';
        }
        if (empty($doctorId) || !is_numeric($doctorId)) {
            $errors[] = 'يرجى اختيار الطبيب';
        }
        if (empty($appointmentDate)) {
            $errors[] = 'يرجى تحديد تاريخ الموعد';
        }
        if (empty($appointmentTime)) {
            $errors[] = 'يرجى تحديد وقت الموعد';
        }

        // Optional Validator class integration
        if (class_exists(Validator::class)) {
            $rules = [
                'patient_id'       => 'required|numeric',
                'doctor_id'        => 'required|numeric',
                'appointment_date' => 'required|date',
                'appointment_time' => 'required',
            ];
            $validator = new Validator();
            if (method_exists($validator, 'validate')) {
                $validator->validate($_POST, $rules);
                if (method_exists($validator, 'fails') && $validator->fails()) {
                    $errors = array_merge($errors, method_exists($validator, 'getErrors') ? $validator->getErrors() : ['يرجى تصحيح الأخطاء في النموذج']);
                }
            }
        }

        // Check for schedule conflict
        if (empty($errors)) {
            if ($this->appointmentModel->hasConflict((int)$doctorId, $appointmentDate, $appointmentTime)) {
                $errors[] = 'لدى هذا الطبيب موعد آخر محجوز في نفس التاريخ والوقت المحدد';
            }
        }

        if (!empty($errors)) {
            $_SESSION['_old_input'] = $_POST;
            Session::setFlash('error', implode('<br>', $errors));
            $this->redirectTo('/appointments/create');
            return;
        }

        $currentUserId = Auth::id() ?? (Auth::user()['id'] ?? null);

        $data = [
            'patient_id'       => (int)$patientId,
            'doctor_id'        => (int)$doctorId,
            'appointment_date' => $appointmentDate,
            'appointment_time' => $appointmentTime,
            'duration_minutes' => !empty($durationMinutes) ? (int)$durationMinutes : 30,
            'reason'           => $reason,
            'status'           => in_array($status, ['scheduled', 'confirmed', 'in_progress', 'completed', 'cancelled']) ? $status : 'scheduled',
            'notes'            => $notes,
            'created_by'       => $currentUserId ? (int)$currentUserId : null,
        ];

        $appointmentId = $this->appointmentModel->create($data);

        if ($appointmentId) {
            Session::setFlash('success', 'تم حجز الموعد بنجاح');
            $this->redirectTo('/appointments/show/' . $appointmentId);
        } else {
            $_SESSION['_old_input'] = $_POST;
            Session::setFlash('error', 'حدث خطأ أثناء حجز الموعد، يرجى المحاولة مرة أخرى');
            $this->redirectTo('/appointments/create');
        }
    }

    /**
     * Show appointment details
     */
    public function show(int|string|null $id = null): void
    {
        $id = $id ? (int)$id : (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $appointment = $this->appointmentModel->findWithDetails($id);

        if (!$appointment) {
            Session::setFlash('error', 'الموعد المطلوب غير موجود');
            $this->redirectTo('/appointments');
            return;
        }

        // Fetch prescriptions associated with this appointment or patient
        $stmtPrescriptions = $this->db->prepare("
            SELECT pr.*, 
                   COUNT(pi.id) AS items_count 
            FROM prescriptions pr
            LEFT JOIN prescription_items pi ON pr.id = pi.prescription_id
            WHERE pr.appointment_id = :appointment_id
            GROUP BY pr.id
            ORDER BY pr.issued_date DESC
        ");
        $stmtPrescriptions->bindValue(':appointment_id', $id, PDO::PARAM_INT);
        $stmtPrescriptions->execute();
        $prescriptions = $stmtPrescriptions->fetchAll(PDO::FETCH_ASSOC);

        $this->renderView('appointments/show', [
            'title'         => 'تفاصيل الموعد #' . $id,
            'appointment'   => $appointment,
            'prescriptions' => $prescriptions,
        ]);
    }

    /**
     * Show edit appointment form
     */
    public function edit(int|string|null $id = null): void
    {
        $id = $id ? (int)$id : (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $appointment = $this->appointmentModel->findWithDetails($id);

        if (!$appointment) {
            Session::setFlash('error', 'الموعد المطلوب غير موجود');
            $this->redirectTo('/appointments');
            return;
        }

        // Fetch patients
        $stmtPatients = $this->db->query("
            SELECT id, first_name, last_name, patient_number, phone 
            FROM patients 
            ORDER BY first_name ASC, last_name ASC
        ");
        $patients = $stmtPatients->fetchAll(PDO::FETCH_ASSOC);

        // Fetch doctors
        $stmtDoctors = $this->db->query("
            SELECT d.id, u.first_name, u.last_name, d.specialization, d.room_number 
            FROM doctors d 
            INNER JOIN users u ON d.user_id = u.id 
            ORDER BY u.first_name ASC
        ");
        $doctors = $stmtDoctors->fetchAll(PDO::FETCH_ASSOC);

        $this->renderView('appointments/edit', [
            'title'       => 'تعديل الموعد #' . $id,
            'appointment' => $appointment,
            'patients'    => $patients,
            'doctors'     => $doctors,
        ]);
    }

    /**
     * Update appointment
     */
    public function update(int|string|null $id = null): void
    {
        $id = $id ? (int)$id : (int)($_POST['id'] ?? $_GET['id'] ?? 0);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirectTo('/appointments');
            return;
        }

        if (class_exists(Csrf::class) && method_exists(Csrf::class, 'validate')) {
            $token = $_POST['_csrf_token'] ?? $_POST['_token'] ?? $_POST['csrf_token'] ?? '';
            if (!Csrf::validate($token)) {
                Session::setFlash('error', 'رمز التحقق من الأمان غير صالح، يرجى إعادة المحاولة');
                $this->redirectTo('/appointments/edit/' . $id);
                return;
            }
        }

        $existing = $this->appointmentModel->find($id);
        if (!$existing) {
            Session::setFlash('error', 'الموعد المطلوب غير موجود');
            $this->redirectTo('/appointments');
            return;
        }

        $patientId = trim($_POST['patient_id'] ?? '');
        $doctorId = trim($_POST['doctor_id'] ?? '');
        $appointmentDate = trim($_POST['appointment_date'] ?? '');
        $appointmentTime = trim($_POST['appointment_time'] ?? '');
        $durationMinutes = trim($_POST['duration_minutes'] ?? '30');
        $reason = trim($_POST['reason'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        $status = trim($_POST['status'] ?? 'scheduled');

        $errors = [];
        if (empty($patientId) || !is_numeric($patientId)) {
            $errors[] = 'يرجى اختيار المريض';
        }
        if (empty($doctorId) || !is_numeric($doctorId)) {
            $errors[] = 'يرجى اختيار الطبيب';
        }
        if (empty($appointmentDate)) {
            $errors[] = 'يرجى تحديد تاريخ الموعد';
        }
        if (empty($appointmentTime)) {
            $errors[] = 'يرجى تحديد وقت الموعد';
        }

        // Check conflicts excluding current appointment
        if (empty($errors)) {
            if ($this->appointmentModel->hasConflict((int)$doctorId, $appointmentDate, $appointmentTime, $id)) {
                $errors[] = 'لدى هذا الطبيب موعد آخر محجوز في نفس التاريخ والوقت المحدد';
            }
        }

        if (!empty($errors)) {
            Session::setFlash('error', implode('<br>', $errors));
            $this->redirectTo('/appointments/edit/' . $id);
            return;
        }

        $data = [
            'patient_id'       => (int)$patientId,
            'doctor_id'        => (int)$doctorId,
            'appointment_date' => $appointmentDate,
            'appointment_time' => $appointmentTime,
            'duration_minutes' => !empty($durationMinutes) ? (int)$durationMinutes : 30,
            'reason'           => $reason,
            'status'           => $status,
            'notes'            => $notes,
        ];

        $updated = $this->appointmentModel->update($id, $data);

        if ($updated) {
            Session::setFlash('success', 'تم تحديث الموعد بنجاح');
            $this->redirectTo('/appointments/show/' . $id);
        } else {
            Session::setFlash('error', 'حدث خطأ أثناء تحديث الموعد');
            $this->redirectTo('/appointments/edit/' . $id);
        }
    }

    /**
     * Delete appointment
     */
    public function delete(int|string|null $id = null): void
    {
        $id = $id ? (int)$id : (int)($_POST['id'] ?? $_GET['id'] ?? 0);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirectTo('/appointments');
            return;
        }

        if (class_exists(Csrf::class) && method_exists(Csrf::class, 'validate')) {
            $token = $_POST['_csrf_token'] ?? $_POST['_token'] ?? $_POST['csrf_token'] ?? '';
            if (!Csrf::validate($token)) {
                Session::setFlash('error', 'رمز التحقق من الأمان غير صالح');
                $this->redirectTo('/appointments');
                return;
            }
        }

        $appointment = $this->appointmentModel->find($id);
        if (!$appointment) {
            Session::setFlash('error', 'الموعد غير موجود');
            $this->redirectTo('/appointments');
            return;
        }

        if ($this->appointmentModel->delete($id)) {
            Session::setFlash('success', 'تم حذف الموعد بنجاح');
        } else {
            Session::setFlash('error', 'تعذر حذف الموعد');
        }

        $this->redirectTo('/appointments');
    }

    /**
     * Change status to completed
     */
    public function complete(int|string|null $id = null): void
    {
        $id = $id ? (int)$id : (int)($_POST['id'] ?? $_GET['id'] ?? 0);
        if ($this->appointmentModel->updateStatus($id, 'completed')) {
            Session::setFlash('success', 'تم تغيير حالة الموعد إلى مكتمل بنجاح');
        } else {
            Session::setFlash('error', 'تعذر تحديث حالة الموعد');
        }

        $this->redirectTo('/appointments/show/' . $id);
    }

    /**
     * Change status to cancelled
     */
    public function cancel(int|string|null $id = null): void
    {
        $id = $id ? (int)$id : (int)($_POST['id'] ?? $_GET['id'] ?? 0);
        if ($this->appointmentModel->updateStatus($id, 'cancelled')) {
            Session::setFlash('success', 'تم إلغاء الموعد بنجاح');
        } else {
            Session::setFlash('error', 'تعذر إلغاء الموعد');
        }

        $this->redirectTo('/appointments/show/' . $id);
    }

    /**
     * Generic status update
     */
    public function updateStatus(int|string|null $id = null): void
    {
        $id = $id ? (int)$id : (int)($_POST['id'] ?? $_GET['id'] ?? 0);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirectTo('/appointments');
            return;
        }

        $status = $_POST['status'] ?? '';
        $validStatuses = ['scheduled', 'confirmed', 'in_progress', 'completed', 'cancelled', 'Scheduled', 'Confirmed', 'Checked-In', 'Waiting', 'In Consultation', 'Completed', 'Cancelled', 'No-Show'];

        if (in_array($status, $validStatuses)) {
            $this->appointmentModel->updateStatus($id, $status);
            Session::setFlash('success', 'تم تحديث حالة الموعد بنجاح');
        } else {
            Session::setFlash('error', 'حالة الموعد غير صالحة');
        }

        $this->redirectTo('/appointments/show/' . $id);
    }

    /**
     * Check-in patient and assign queue number
     */
    public function checkIn(int|string|null $id = null): void
    {
        $id = $id ? (int)$id : (int)($_POST['id'] ?? $_GET['id'] ?? 0);
        $result = $this->appointmentModel->checkIn($id);

        if ($result['success']) {
            Session::setFlash('success', 'تم تسجيل وصول المريض بنجاح. رقم الانتظار: ' . $result['queue_number']);
        } else {
            Session::setFlash('error', $result['message'] ?? 'فشل تسجيل الوصول');
        }

        $this->redirectTo('/appointments/show/' . $id);
    }

    /**
     * View waiting queue for clinics
     */
    public function queue(): void
    {
        $doctorId = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0;
        $date = $_GET['date'] ?? date('Y-m-d');

        // Fetch doctors list
        $stmtDoctors = $this->db->query("SELECT d.id, u.first_name, u.last_name, d.specialization FROM doctors d JOIN users u ON d.user_id = u.id ORDER BY u.first_name");
        $doctors = $stmtDoctors->fetchAll(PDO::FETCH_ASSOC);

        if ($doctorId <= 0 && !empty($doctors)) {
            $doctorId = (int)$doctors[0]['id'];
        }

        $queue = $this->appointmentModel->getDoctorQueue($doctorId, $date);

        $this->renderView('appointments/queue', [
            'title' => 'شاشة طابور الانتظار بالعيادات',
            'queue' => $queue,
            'doctors' => $doctors,
            'selectedDoctorId' => $doctorId,
            'selectedDate' => $date
        ]);
    }
}

