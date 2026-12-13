<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Patient;
use PDO;

class PatientController extends Controller
{
    protected Patient $patientModel;
    protected array $allowedRoles = ['admin', 'receptionist', 'doctor'];

    public function __construct()
    {
        $this->patientModel = new Patient();
    }

    /**
     * Ensure the user is authenticated and authorized
     */
    protected function authorizeAccess(): void
    {
        if (!Auth::check()) {
            Session::setFlash('danger', 'يجب تسجيل الدخول أولاً للوصول إلى هذه الصفحة');
            $this->redirect('/login');
        }

        $user = Auth::user();
        $userRole = null;

        if (is_array($user)) {
            $userRole = $user['role_name'] ?? $user['role'] ?? null;
            if (!$userRole && !empty($user['role_id'])) {
                $db = Database::getInstance();
                $stmt = $db->prepare("SELECT name FROM roles WHERE id = :id");
                $stmt->execute([':id' => $user['role_id']]);
                $userRole = $stmt->fetchColumn();
            }
        } elseif (is_object($user)) {
            $userRole = $user->role_name ?? $user->role ?? null;
            if (!$userRole && !empty($user->role_id)) {
                $db = Database::getInstance();
                $stmt = $db->prepare("SELECT name FROM roles WHERE id = :id");
                $stmt->execute([':id' => $user->role_id]);
                $userRole = $stmt->fetchColumn();
            }
        }

        if (method_exists(Auth::class, 'hasRole')) {
            $hasAccess = false;
            foreach ($this->allowedRoles as $role) {
                if (Auth::hasRole($role)) {
                    $hasAccess = true;
                    break;
                }
            }
            if (!$hasAccess) {
                Session::setFlash('danger', 'غير مصرح لك بالوصول إلى إدارة المرضى');
                $this->redirect('/dashboard');
            }
        } else {
            if ($userRole && !in_array($userRole, $this->allowedRoles, true)) {
                Session::setFlash('danger', 'غير مصرح لك بالوصول إلى إدارة المرضى');
                $this->redirect('/dashboard');
            }
        }
    }

    /**
     * Render view with layout fallback
     */
    protected function renderView(string $view, array $data = []): void
    {
        extract($data);

        // Check if parent controller provides view/render method
        if (method_exists(get_parent_class($this), 'render')) {
            parent::render($view, $data);
            return;
        }

        if (method_exists(get_parent_class($this), 'view')) {
            parent::view($view, $data);
            return;
        }

        $viewPath = dirname(__DIR__, 2) . '/views/' . $view . '.php';
        $layoutPath = dirname(__DIR__, 2) . '/views/layouts/app.php';

        if (file_exists($viewPath)) {
            ob_start();
            require $viewPath;
            $content = ob_get_clean();

            if (file_exists($layoutPath)) {
                require $layoutPath;
            } else {
                echo $content;
            }
        } else {
            echo "View [{$view}] not found.";
        }
    }

    /**
     * Safe redirect
     */
    protected function redirect(string $path): void
    {
        if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) {
            header("Location: {$path}");
        } else {
            $url = rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
            header("Location: {$url}");
        }
        exit;
    }

    /**
     * Helper to log audit events
     */
    protected function logAudit(string $action, ?int $recordId, string $details): void
    {
        try {
            $db = Database::getInstance();
            $userId = Auth::id() ?: null;
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

            $stmt = $db->prepare("INSERT INTO audit_logs (user_id, action, module, record_id, ip_address, user_agent, details) 
                                  VALUES (:user_id, :action, 'patients', :record_id, :ip_address, :user_agent, :details)");
            $stmt->execute([
                ':user_id' => $userId,
                ':action' => $action,
                ':record_id' => $recordId,
                ':ip_address' => $ipAddress,
                ':user_agent' => mb_substr($userAgent, 0, 255),
                ':details' => $details
            ]);
        } catch (\Exception $e) {
            // Log failure should not break request execution
        }
    }

    /**
     * Display a listing of patients (paginated, searchable, filterable)
     */
    public function index(): void
    {
        $this->authorizeAccess();

        $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $status = isset($_GET['status']) && in_array($_GET['status'], ['active', 'inactive'], true) ? $_GET['status'] : '';
        $perPage = 10;

        $pagination = $this->patientModel->paginatePatients($page, $perPage, $search ?: null, $status ?: null);

        $this->renderView('patients/index', [
            'title' => 'إدارة المرضى',
            'patients' => $pagination['data'],
            'total' => $pagination['total'],
            'currentPage' => $pagination['current_page'],
            'totalPages' => $pagination['total_pages'],
            'perPage' => $pagination['per_page'],
            'search' => $search,
            'status' => $status,
        ]);
    }

    /**
     * Show form to create a new patient
     */
    public function create(): void
    {
        $this->authorizeAccess();

        $this->renderView('patients/create', [
            'title' => 'إضافة مريض جديد',
            'patient' => [],
            'errors' => Session::getFlash('errors') ?? []
        ]);
    }

    /**
     * Store a newly created patient in storage
     */
    public function store(): void
    {
        $this->authorizeAccess();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/patients');
        }

        // CSRF Check
        if (class_exists(Csrf::class) && method_exists(Csrf::class, 'validate')) {
            $token = $_POST['csrf_token'] ?? '';
            if (!Csrf::validate($token)) {
                Session::setFlash('danger', 'رمز التحقق (CSRF) غير صالح، يرجى إعادة المحاولة');
                $this->redirect('/patients/create');
            }
        }

        // Validation
        $errors = [];
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $gender = trim($_POST['gender'] ?? '');
        $nationalId = trim($_POST['national_id'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $dateOfBirth = !empty($_POST['date_of_birth']) ? $_POST['date_of_birth'] : null;
        $bloodType = trim($_POST['blood_type'] ?? '');
        $allergies = trim($_POST['allergies'] ?? '');
        $chronicConditions = trim($_POST['chronic_conditions'] ?? '');
        $emergencyName = trim($_POST['emergency_contact_name'] ?? '');
        $emergencyPhone = trim($_POST['emergency_contact_phone'] ?? '');
        $insuranceProvider = trim($_POST['insurance_provider'] ?? '');
        $insuranceNumber = trim($_POST['insurance_number'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $status = in_array($_POST['status'] ?? 'active', ['active', 'inactive'], true) ? $_POST['status'] : 'active';

        if (empty($firstName)) {
            $errors['first_name'] = 'الاسم الأول مطلوب';
        }
        if (empty($lastName)) {
            $errors['last_name'] = 'اسم العائلة مطلوب';
        }
        if (empty($gender) || !in_array($gender, ['male', 'female'], true)) {
            $errors['gender'] = 'يرجى تحديد الجنس بشكل صحيح';
        }
        if (empty($nationalId)) {
            $errors['national_id'] = 'رقم الهوية الوطنية أو الإقامة مطلوب';
        } else {
            // Check uniqueness of national_id
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT id FROM patients WHERE national_id = :nid LIMIT 1");
            $stmt->execute([':nid' => $nationalId]);
            if ($stmt->fetch()) {
                $errors['national_id'] = 'رقم الهوية الوطنية مسجل مسبقاً لمريض آخر';
            }
        }
        if (empty($phone)) {
            $errors['phone'] = 'رقم الهاتف مطلوب';
        }
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'البريد الإلكتروني المدخل غير صالح';
        }

        if (!empty($errors)) {
            Session::setFlash('danger', 'يرجى تصحيح الأخطاء في النموذج');
            Session::setFlash('errors', $errors);
            Session::setFlash('old', $_POST);
            $this->redirect('/patients/create');
        }

        $userId = Auth::id() ?: null;

        $data = [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'date_of_birth' => $dateOfBirth,
            'gender' => $gender,
            'national_id' => $nationalId,
            'phone' => $phone,
            'email' => $email ?: null,
            'address' => $address ?: null,
            'blood_type' => $bloodType ?: null,
            'allergies' => $allergies ?: null,
            'chronic_conditions' => $chronicConditions ?: null,
            'emergency_contact_name' => $emergencyName ?: null,
            'emergency_contact_phone' => $emergencyPhone ?: null,
            'insurance_provider' => $insuranceProvider ?: null,
            'insurance_number' => $insuranceNumber ?: null,
            'status' => $status,
            'registered_by' => $userId
        ];

        try {
            $patientId = $this->patientModel->create($data);
            $this->logAudit('create', $patientId, "تم تسجيل مريض جديد بنجاح: {$firstName} {$lastName}");
            Session::setFlash('success', 'تمت إضافة بيانات المريض بنجاح');
            $this->redirect('/patients/show?id=' . $patientId);
        } catch (\Exception $e) {
            Session::setFlash('danger', 'حدث خطأ أثناء حفظ بيانات المريض: ' . $e->getMessage());
            $this->redirect('/patients/create');
        }
    }

    /**
     * Display the specified patient detail with appointments, prescriptions, and lab results
     */
    public function show(string|int|null $id = null): void
    {
        $this->authorizeAccess();

        $patientId = !empty($id) ? (int)$id : (int)($_GET['id'] ?? 0);
        if ($patientId <= 0) {
            Session::setFlash('warning', 'معرّف المريض غير صحيح');
            $this->redirect('/patients');
        }

        $patient = $this->patientModel->findWithUser($patientId);
        if (!$patient) {
            Session::setFlash('danger', 'لم يتم العثور على المريض المطلوب');
            $this->redirect('/patients');
        }

        $id = $patientId;


        $appointments = $this->patientModel->getAppointments($id);
        $prescriptions = $this->patientModel->getPrescriptions($id);
        $labResults = $this->patientModel->getLabResults($id);
        $invoices = $this->patientModel->getInvoices($id);
        $encounters = $this->patientModel->getEncounters($id);
        $vitals = $this->patientModel->getVitalSigns($id);
        $allergiesList = $this->patientModel->getAllergies($id);
        $diagnoses = $this->patientModel->getDiagnoses($id);
        $radiology = $this->patientModel->getRadiology($id);
        $admissions = $this->patientModel->getAdmissions($id);

        $this->renderView('patients/show', [
            'title' => 'ملف المريض: ' . $patient['first_name'] . ' ' . $patient['last_name'],
            'patient' => $patient,
            'appointments' => $appointments,
            'prescriptions' => $prescriptions,
            'labResults' => $labResults,
            'invoices' => $invoices,
            'encounters' => $encounters,
            'vitals' => $vitals,
            'allergiesList' => $allergiesList,
            'diagnoses' => $diagnoses,
            'radiology' => $radiology,
            'admissions' => $admissions,
        ]);
    }


    /**
     * Show form for editing the specified patient
     */
    public function edit(string|int|null $id = null): void
    {
        $this->authorizeAccess();

        $patientId = !empty($id) ? (int)$id : (int)($_GET['id'] ?? 0);
        if ($patientId <= 0) {
            Session::setFlash('warning', 'معرّف المريض غير صحيح');
            $this->redirect('/patients');
        }

        $patient = $this->patientModel->find($patientId);
        if (!$patient) {
            Session::setFlash('danger', 'لم يتم العثور على بيانات المريض');
            $this->redirect('/patients');
        }

        $this->renderView('patients/edit', [
            'title' => 'تعديل بيانات المريض: ' . $patient['first_name'] . ' ' . $patient['last_name'],
            'patient' => $patient,
            'errors' => Session::getFlash('errors') ?? []
        ]);
    }

    /**
     * Update the specified patient in storage
     */
    public function update(string|int|null $id = null): void
    {
        $this->authorizeAccess();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/patients');
        }

        $patientId = !empty($id) ? (int)$id : (int)($_POST['id'] ?? ($_GET['id'] ?? 0));
        if ($patientId <= 0) {
            Session::setFlash('warning', 'معرّف المريض غير صحيح');
            $this->redirect('/patients');
        }
        $id = $patientId;

        $patient = $this->patientModel->find($id);

        if (!$patient) {
            Session::setFlash('danger', 'لم يتم العثور على المريض');
            $this->redirect('/patients');
        }

        // CSRF Check
        if (class_exists(Csrf::class) && method_exists(Csrf::class, 'validate')) {
            $token = $_POST['csrf_token'] ?? '';
            if (!Csrf::validate($token)) {
                Session::setFlash('danger', 'رمز التحقق (CSRF) غير صالح');
                $this->redirect('/patients/edit?id=' . $id);
            }
        }

        // Validation
        $errors = [];
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $gender = trim($_POST['gender'] ?? '');
        $nationalId = trim($_POST['national_id'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $dateOfBirth = !empty($_POST['date_of_birth']) ? $_POST['date_of_birth'] : null;
        $bloodType = trim($_POST['blood_type'] ?? '');
        $allergies = trim($_POST['allergies'] ?? '');
        $chronicConditions = trim($_POST['chronic_conditions'] ?? '');
        $emergencyName = trim($_POST['emergency_contact_name'] ?? '');
        $emergencyPhone = trim($_POST['emergency_contact_phone'] ?? '');
        $insuranceProvider = trim($_POST['insurance_provider'] ?? '');
        $insuranceNumber = trim($_POST['insurance_number'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $status = in_array($_POST['status'] ?? 'active', ['active', 'inactive'], true) ? $_POST['status'] : 'active';

        if (empty($firstName)) {
            $errors['first_name'] = 'الاسم الأول مطلوب';
        }
        if (empty($lastName)) {
            $errors['last_name'] = 'اسم العائلة مطلوب';
        }
        if (empty($gender) || !in_array($gender, ['male', 'female'], true)) {
            $errors['gender'] = 'يرجى تحديد الجنس بشكل صحيح';
        }
        if (empty($nationalId)) {
            $errors['national_id'] = 'رقم الهوية الوطنية مطلوب';
        } else {
            // Check uniqueness excluding current patient
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT id FROM patients WHERE national_id = :nid AND id != :id LIMIT 1");
            $stmt->execute([':nid' => $nationalId, ':id' => $id]);
            if ($stmt->fetch()) {
                $errors['national_id'] = 'رقم الهوية الوطنية مسجل مسبقاً لمريض آخر';
            }
        }
        if (empty($phone)) {
            $errors['phone'] = 'رقم الهاتف مطلوب';
        }
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'البريد الإلكتروني غير صالح';
        }

        if (!empty($errors)) {
            Session::setFlash('danger', 'يرجى تصحيح الأخطاء في النموذج');
            Session::setFlash('errors', $errors);
            $this->redirect('/patients/edit?id=' . $id);
        }

        $data = [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'date_of_birth' => $dateOfBirth,
            'gender' => $gender,
            'national_id' => $nationalId,
            'phone' => $phone,
            'email' => $email ?: null,
            'address' => $address ?: null,
            'blood_type' => $bloodType ?: null,
            'allergies' => $allergies ?: null,
            'chronic_conditions' => $chronicConditions ?: null,
            'emergency_contact_name' => $emergencyName ?: null,
            'emergency_contact_phone' => $emergencyPhone ?: null,
            'insurance_provider' => $insuranceProvider ?: null,
            'insurance_number' => $insuranceNumber ?: null,
            'status' => $status
        ];

        try {
            $this->patientModel->update($id, $data);
            $this->logAudit('update', $id, "تم تحديث بيانات المريض: {$firstName} {$lastName}");
            Session::setFlash('success', 'تم تحديث بيانات المريض بنجاح');
            $this->redirect('/patients/show?id=' . $id);
        } catch (\Exception $e) {
            Session::setFlash('danger', 'حدث خطأ أثناء تحديث بيانات المريض: ' . $e->getMessage());
            $this->redirect('/patients/edit?id=' . $id);
        }
    }

    /**
     * Remove the specified patient from storage
     */
    public function delete(string|int|null $id = null): void
    {
        $this->authorizeAccess();

        $patientId = !empty($id) ? (int)$id : (int)($_POST['id'] ?? ($_GET['id'] ?? 0));
        if ($patientId <= 0) {
            Session::setFlash('warning', 'معرّف المريض غير صحيح');
            $this->redirect('/patients');
        }
        $id = $patientId;


        // CSRF Check for POST delete
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && class_exists(Csrf::class) && method_exists(Csrf::class, 'validate')) {
            $token = $_POST['csrf_token'] ?? '';
            if (!Csrf::validate($token)) {
                Session::setFlash('danger', 'رمز التحقق (CSRF) غير صالح');
                $this->redirect('/patients');
            }
        }

        $patient = $this->patientModel->find($id);
        if (!$patient) {
            Session::setFlash('danger', 'لم يتم العثور على المريض المطلوب');
            $this->redirect('/patients');
        }

        // Check related records to prevent foreign key errors
        $db = Database::getInstance();
        $stmtAppointments = $db->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = :id");
        $stmtAppointments->execute([':id' => $id]);
        $hasAppointments = (int)$stmtAppointments->fetchColumn();

        if ($hasAppointments > 0) {
            // Soft delete: update status to inactive
            $this->patientModel->update($id, ['status' => 'inactive']);
            $this->logAudit('deactivate', $id, "تم تعطيل حساب المريض لوجود سجلات ومواعيد مرتبطة به");
            Session::setFlash('warning', 'تم تغيير حالة المريض إلى (غير نشط) لوجود سجلات ومواعيد طبية مرتبطة به');
        } else {
            // Delete directly
            $this->patientModel->delete($id);
            $this->logAudit('delete', $id, "تم حذف المريض نهائياً");
            Session::setFlash('success', 'تم حذف المريض بنجاح');
        }

        $this->redirect('/patients');
    }
}
