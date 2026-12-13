<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Validator;
use App\Core\Session;
use App\Core\Database;
use App\Models\Prescription;
use PDO;

class PrescriptionController extends Controller
{
    protected Prescription $prescriptionModel;
    protected PDO $db;

    public function __construct()
    {
        $this->prescriptionModel = new Prescription();
        $dbInstance = Database::getInstance();
        $this->db = method_exists($dbInstance, 'getConnection') ? $dbInstance->getConnection() : $dbInstance;
    }

    /**
     * Check authentication and authorization
     */
    protected function checkRole(): void
    {
        $this->requireAuth();
        if (!Auth::hasRole(['admin', 'super_admin', 'doctor', 'pharmacist'])) {
            Session::setFlash('error', 'غير مصرح لك بالوصول إلى إدارة الوصفات الطبية. هذه الميزة متاحة فقط للأطباء والصيادلة ومدراء النظام.');
            $this->redirect('/dashboard');
            exit;
        }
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
     * List prescriptions with filters
     */
    public function index(): void
    {
        $this->checkRole();
        $currentUser = Auth::user();
        $userRole = $currentUser['role'] ?? ($currentUser['role_name'] ?? '');

        $filters = [
            'status'    => $_GET['status'] ?? '',
            'doctor_id' => $_GET['doctor_id'] ?? '',
            'patient_id'=> $_GET['patient_id'] ?? '',
            'date_from' => $_GET['date_from'] ?? '',
            'date_to'   => $_GET['date_to'] ?? '',
            'search'    => $_GET['search'] ?? '',
        ];

        // If logged-in user is doctor, default to their doctor ID unless specified
        $isDoctor = false;
        $userDoctorId = null;

        if ($userRole === 'doctor') {
            $isDoctor = true;
            $stmt = $this->db->prepare("SELECT id FROM doctors WHERE user_id = :user_id LIMIT 1");
            $stmt->bindValue(':user_id', $currentUser['id'], PDO::PARAM_INT);
            $stmt->execute();
            $userDoctorId = $stmt->fetchColumn();

            if ($userDoctorId && empty($filters['doctor_id'])) {
                $filters['doctor_id'] = $userDoctorId;
            }
        }

        $prescriptions = $this->prescriptionModel->getAllWithDetails($filters);

        // Fetch doctors for filter dropdown
        $stmtDoctors = $this->db->query("
            SELECT d.id, u.first_name, u.last_name, d.specialization 
            FROM doctors d 
            INNER JOIN users u ON d.user_id = u.id 
            ORDER BY u.first_name ASC
        ");
        $doctors = $stmtDoctors->fetchAll(PDO::FETCH_ASSOC);

        $this->renderView('prescriptions/index', [
            'title'         => 'إدارة الوصفات الطبية',
            'prescriptions' => $prescriptions,
            'doctors'       => $doctors,
            'filters'       => $filters,
            'userRole'      => $userRole,
            'isDoctor'      => $isDoctor,
        ]);
    }

    /**
     * Show create prescription form
     */
    public function create(): void
    {
        $this->checkRole();
        $currentUser = Auth::user();
        $userRole = $currentUser['role'] ?? ($currentUser['role_name'] ?? '');

        // Only doctors, admins and super_admin can write prescriptions (pharmacists dispense)
        if ($userRole !== 'doctor' && $userRole !== 'admin' && $userRole !== 'super_admin') {
            Session::setFlash('error', 'كتابة الوصفات الطبية مقتصرة فقط على الأطباء المصرح لهم.');
            $this->redirectTo('/prescriptions');
            return;
        }

        // Fetch patients
        $stmtPatients = $this->db->query("
            SELECT id, first_name, last_name, patient_number, phone, blood_type, allergies 
            FROM patients 
            ORDER BY first_name ASC, last_name ASC
        ");
        $patients = $stmtPatients->fetchAll(PDO::FETCH_ASSOC);

        // Fetch doctors
        $stmtDoctors = $this->db->query("
            SELECT d.id, u.first_name, u.last_name, d.specialization 
            FROM doctors d 
            INNER JOIN users u ON d.user_id = u.id 
            ORDER BY u.first_name ASC
        ");
        $doctors = $stmtDoctors->fetchAll(PDO::FETCH_ASSOC);

        // Fetch active medicines with stock and form
        $stmtMedicines = $this->db->query("
            SELECT id, brand_name, generic_name, dosage_form, strength, unit, stock_quantity 
            FROM medicines 
            WHERE status = 'active' OR status IS NULL OR status = '1'
            ORDER BY brand_name ASC
        ");
        $medicines = $stmtMedicines->fetchAll(PDO::FETCH_ASSOC);

        // Auto-select doctor if current user is doctor
        $selectedDoctorId = $_GET['doctor_id'] ?? null;
        if (!$selectedDoctorId && $userRole === 'doctor') {
            $stmt = $this->db->prepare("SELECT id FROM doctors WHERE user_id = :user_id LIMIT 1");
            $stmt->bindValue(':user_id', $currentUser['id'], PDO::PARAM_INT);
            $stmt->execute();
            $selectedDoctorId = $stmt->fetchColumn() ?: null;
        }

        $selectedPatientId = $_GET['patient_id'] ?? null;
        $appointmentId = $_GET['appointment_id'] ?? null;

        // If appointment_id is given, fetch appointment info
        $appointmentInfo = null;
        if ($appointmentId) {
            $stmtApp = $this->db->prepare("
                SELECT a.*, p.first_name, p.last_name, p.patient_number 
                FROM appointments a 
                INNER JOIN patients p ON a.patient_id = p.id 
                WHERE a.id = :id LIMIT 1
            ");
            $stmtApp->bindValue(':id', $appointmentId, PDO::PARAM_INT);
            $stmtApp->execute();
            $appointmentInfo = $stmtApp->fetch(PDO::FETCH_ASSOC);

            if ($appointmentInfo) {
                $selectedPatientId = $appointmentInfo['patient_id'];
                if (!$selectedDoctorId) {
                    $selectedDoctorId = $appointmentInfo['doctor_id'];
                }
            }
        }

        $this->renderView('prescriptions/create', [
            'title'             => 'تحرير وصفة طبية جديدة',
            'patients'          => $patients,
            'doctors'           => $doctors,
            'medicines'         => $medicines,
            'selectedDoctorId'  => $selectedDoctorId,
            'selectedPatientId' => $selectedPatientId,
            'appointmentId'     => $appointmentId,
            'appointmentInfo'   => $appointmentInfo,
            'old'               => $_SESSION['_old_prescription'] ?? [],
        ]);

        unset($_SESSION['_old_prescription']);
    }

    /**
     * Store prescription with dynamic items
     */
    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirectTo('/prescriptions');
            return;
        }

        // Validate CSRF token
        if (class_exists(Csrf::class) && method_exists(Csrf::class, 'validate')) {
            $token = $_POST['_csrf_token'] ?? $_POST['_token'] ?? $_POST['csrf_token'] ?? '';
            if (!Csrf::validate($token)) {
                Session::setFlash('error', 'رمز التحقق من الأمان غير صالح، يرجى إعادة المحاولة');
                $this->redirectTo('/prescriptions/create');
                return;
            }
        }

        $patientId = trim($_POST['patient_id'] ?? '');
        $doctorId = trim($_POST['doctor_id'] ?? '');
        $appointmentId = !empty($_POST['appointment_id']) ? (int)$_POST['appointment_id'] : null;
        $issuedDate = trim($_POST['issued_date'] ?? date('Y-m-d'));
        $diagnosis = trim($_POST['diagnosis'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        $status = trim($_POST['status'] ?? 'active');

        $errors = [];
        if (empty($patientId) || !is_numeric($patientId)) {
            $errors[] = 'يرجى اختيار المريض';
        }
        if (empty($doctorId) || !is_numeric($doctorId)) {
            $errors[] = 'يرجى اختيار الطبيب المعالج';
        }
        if (empty($diagnosis)) {
            $errors[] = 'يرجى إدخال التشخيص الطبي';
        }
        if (empty($issuedDate)) {
            $errors[] = 'يرجى تحديد تاريخ إصدار الوصفة';
        }

        // Process items
        $items = [];
        $rawItems = $_POST['items'] ?? [];

        if (!empty($rawItems) && is_array($rawItems)) {
            foreach ($rawItems as $item) {
                if (!empty($item['medicine_id']) && is_numeric($item['medicine_id'])) {
                    $items[] = [
                        'medicine_id'   => (int)$item['medicine_id'],
                        'dosage'        => trim($item['dosage'] ?? ''),
                        'frequency'     => trim($item['frequency'] ?? ''),
                        'duration_days' => !empty($item['duration_days']) ? (int)$item['duration_days'] : 1,
                        'quantity'      => !empty($item['quantity']) ? (int)$item['quantity'] : 1,
                        'instructions'  => trim($item['instructions'] ?? ''),
                    ];
                }
            }
        }

        if (empty($items)) {
            $errors[] = 'يجب إضافة دواء واحد على الأقل في الوصفة الطبية';
        }

        if (!empty($errors)) {
            $_SESSION['_old_prescription'] = $_POST;
            Session::setFlash('error', implode('<br>', $errors));
            $this->redirectTo('/prescriptions/create');
            return;
        }

        $prescriptionData = [
            'patient_id'     => (int)$patientId,
            'doctor_id'      => (int)$doctorId,
            'appointment_id' => $appointmentId,
            'diagnosis'      => $diagnosis,
            'notes'          => $notes,
            'issued_date'    => $issuedDate,
            'status'         => in_array($status, ['active', 'dispensed', 'cancelled']) ? $status : 'active',
        ];

        $prescriptionId = $this->prescriptionModel->createWithItems($prescriptionData, $items);

        if ($prescriptionId) {
            Session::setFlash('success', 'تم حفظ الوصفة الطبية بنجاح برقم #' . $prescriptionId);
            $this->redirectTo('/prescriptions/show/' . $prescriptionId);
        } else {
            $_SESSION['_old_prescription'] = $_POST;
            Session::setFlash('error', 'حدث خطأ أثناء حفظ الوصفة الطبية، يرجى المحاولة لاحقاً');
            $this->redirectTo('/prescriptions/create');
        }
    }

    /**
     * Show prescription details
     */
    public function show(int|string $id): void
    {
        $id = (int)$id;
        $prescription = $this->prescriptionModel->findWithDetails($id);

        if (!$prescription) {
            Session::setFlash('error', 'الوصفة الطبية المطلوبة غير موجودة');
            $this->redirectTo('/prescriptions');
            return;
        }

        $currentUser = Auth::user();
        $userRole = $currentUser['role'] ?? '';

        $this->renderView('prescriptions/show', [
            'title'        => 'تفاصيل الوصفة الطبية #' . $id,
            'prescription' => $prescription,
            'userRole'     => $userRole,
        ]);
    }

    /**
     * Dispense prescription (Pharmacist / Admin action)
     */
    public function dispense(int|string $id): void
    {
        $id = (int)$id;
        $currentUser = Auth::user();
        $userRole = $currentUser['role'] ?? '';

        if ($userRole !== 'pharmacist' && $userRole !== 'admin') {
            Session::setFlash('error', 'صرف الأدوية مقتصر على الصيادلة ومدراء النظام.');
            $this->redirectTo('/prescriptions/show/' . $id);
            return;
        }

        $prescription = $this->prescriptionModel->findWithDetails($id);
        if (!$prescription) {
            Session::setFlash('error', 'الوصفة الطبية غير موجودة');
            $this->redirectTo('/prescriptions');
            return;
        }

        if ($prescription['status'] === 'dispensed') {
            Session::setFlash('error', 'تم صرف هذه الوصفة مسبقاً');
            $this->redirectTo('/prescriptions/show/' . $id);
            return;
        }

        // Check stock availability and perform atomic transaction
        $db = Database::getInstance();
        $db->beginTransaction();

        try {
            // Check all items first
            if (!empty($prescription['items'])) {
                foreach ($prescription['items'] as $item) {
                    $qty = (int)($item['quantity'] ?? 1);
                    $medId = (int)$item['medicine_id'];

                    $med = $db->fetchOne("SELECT brand_name, generic_name, stock_quantity FROM medicines WHERE id = ? FOR UPDATE", [$medId]);
                    if (!$med || (int)$med['stock_quantity'] < $qty) {
                        $db->rollback();
                        $name = $med['brand_name'] ?? ($med['generic_name'] ?? 'دواء #' . $medId);
                        Session::setFlash('error', "الكمية المطلوبة من دواء ({$name}) غير متوفرة في المخزون. الرصيد المتبقي: " . ($med['stock_quantity'] ?? 0));
                        $this->redirectTo('/prescriptions/show/' . $id);
                        return;
                    }

                    // Deduct stock
                    $db->execute("UPDATE medicines SET stock_quantity = stock_quantity - ? WHERE id = ?", [$qty, $medId]);

                    // Record inventory transaction
                    $db->execute(
                        "INSERT INTO inventory_transactions (medicine_id, transaction_type, quantity, unit_price, reference_type, reference_id, performed_by, notes)
                         VALUES (?, 'Dispense', ?, 0.00, 'Prescription', ?, ?, 'صرف وصفة طبية')",
                        [$medId, -$qty, $id, (int)$currentUser['id']]
                    );

                    // Record dispensing log
                    $db->execute(
                        "INSERT INTO prescription_dispensings (prescription_id, prescription_item_id, quantity_dispensed, pharmacist_id, status)
                         VALUES (?, ?, ?, ?, 'Dispensed')",
                        [$id, (int)$item['id'], $qty, (int)$currentUser['id']]
                    );
                }
            }

            $db->execute("UPDATE prescriptions SET status = 'Fulfilled' WHERE id = ?", [$id]);
            $db->commit();

            Session::setFlash('success', 'تم صرف الوصفة الطبية رسمياً، وتسجيل حركة الخصم من المستودع بنجاح');
        } catch (\Exception $e) {
            $db->rollback();
            Session::setFlash('error', 'حدث خطأ أثناء تنفيذ عملية الصرف: ' . $e->getMessage());
        }

        $this->redirectTo('/prescriptions/show/' . $id);
    }

}
