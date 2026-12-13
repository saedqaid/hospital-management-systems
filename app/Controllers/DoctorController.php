<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Validator;
use App\Core\Session;
use App\Core\Database;

class DoctorController extends Controller
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function index(): void
    {
        $this->requireRole(['admin', 'receptionist']);
        $search = $_GET['search'] ?? '';
        $sql = "SELECT d.*, u.first_name, u.last_name, u.email, u.phone AS user_phone, u.status AS user_status, dep.name AS department_name
                FROM doctors d
                JOIN users u ON d.user_id = u.id
                LEFT JOIN departments dep ON d.department_id = dep.id";
        $params = [];
        if ($search) {
            $sql .= " WHERE u.first_name LIKE ? OR u.last_name LIKE ? OR d.specialization LIKE ?";
            $params = ["%{$search}%", "%{$search}%", "%{$search}%"];
        }
        $sql .= " ORDER BY d.id DESC";
        $doctors = $this->db->fetchAll($sql, $params);
        $this->view('doctors/index', ['pageTitle' => 'الأطباء', 'doctors' => $doctors, 'search' => $search]);
    }

    public function create(): void
    {
        $this->requireRole(['admin']);
        $departments = $this->db->fetchAll("SELECT * FROM departments ORDER BY name");
        $users = $this->db->fetchAll("SELECT u.* FROM users u WHERE u.role_id = 2 AND u.id NOT IN (SELECT user_id FROM doctors) ORDER BY u.first_name");
        $this->view('doctors/create', ['pageTitle' => 'إضافة طبيب', 'departments' => $departments, 'users' => $users]);
    }

    public function store(): void
    {
        $this->requireRole(['admin']);
        Csrf::check();
        $v = Validator::make($_POST)
            ->required('user_id', 'المستخدم')
            ->required('specialization', 'التخصص')
            ->numeric('consultation_fee', 'رسوم الاستشارة');
        if ($v->fails()) {
            Session::setFlash('error', $v->firstError());
            $this->redirect('doctors/create');
            return;
        }
        $this->db->execute(
            "INSERT INTO doctors (user_id, department_id, specialization, license_number, qualification, years_experience, consultation_fee, room_number, available_days, available_from, available_to)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [$_POST['user_id'], $_POST['department_id'] ?: null, $_POST['specialization'], $_POST['license_number'] ?? '', $_POST['qualification'] ?? '', $_POST['years_experience'] ?? 0, $_POST['consultation_fee'] ?? 0, $_POST['room_number'] ?? '', $_POST['available_days'] ?? '', $_POST['available_from'] ?? null, $_POST['available_to'] ?? null]
        );
        Session::setFlash('success', 'تم إضافة الطبيب بنجاح');
        $this->redirect('doctors');
    }

    public function show(string $id): void
    {
        $this->requireRole(['admin', 'receptionist']);
        $doctor = $this->db->fetchOne(
            "SELECT d.*, u.first_name, u.last_name, u.email, u.phone AS user_phone, u.gender, u.avatar, dep.name AS department_name
             FROM doctors d JOIN users u ON d.user_id = u.id LEFT JOIN departments dep ON d.department_id = dep.id WHERE d.id = ?", [$id]);
        if (!$doctor) { $this->redirect('doctors'); return; }
        $appointments = $this->db->fetchAll(
            "SELECT a.*, p.first_name AS patient_first, p.last_name AS patient_last
             FROM appointments a JOIN patients p ON a.patient_id = p.id WHERE a.doctor_id = ? ORDER BY a.appointment_date DESC LIMIT 20", [$id]);
        $this->view('doctors/show', ['pageTitle' => 'ملف الطبيب', 'doctor' => $doctor, 'appointments' => $appointments]);
    }

    public function edit(string $id): void
    {
        $this->requireRole(['admin']);
        $doctor = $this->db->fetchOne("SELECT d.*, u.first_name, u.last_name FROM doctors d JOIN users u ON d.user_id = u.id WHERE d.id = ?", [$id]);
        if (!$doctor) { $this->redirect('doctors'); return; }
        $departments = $this->db->fetchAll("SELECT * FROM departments ORDER BY name");
        $this->view('doctors/edit', ['pageTitle' => 'تعديل طبيب', 'doctor' => $doctor, 'departments' => $departments]);
    }

    public function update(string $id): void
    {
        $this->requireRole(['admin']);
        Csrf::check();
        $this->db->execute(
            "UPDATE doctors SET department_id=?, specialization=?, license_number=?, qualification=?, years_experience=?, consultation_fee=?, room_number=?, available_days=?, available_from=?, available_to=? WHERE id=?",
            [$_POST['department_id'] ?: null, $_POST['specialization'], $_POST['license_number'] ?? '', $_POST['qualification'] ?? '', $_POST['years_experience'] ?? 0, $_POST['consultation_fee'] ?? 0, $_POST['room_number'] ?? '', $_POST['available_days'] ?? '', $_POST['available_from'] ?? null, $_POST['available_to'] ?? null, $id]
        );
        Session::setFlash('success', 'تم تحديث بيانات الطبيب');
        $this->redirect('doctors');
    }

    public function delete(string $id): void
    {
        $this->requireRole(['admin']);
        Csrf::check();
        $this->db->execute("DELETE FROM doctors WHERE id = ?", [$id]);
        Session::setFlash('success', 'تم حذف الطبيب');
        $this->redirect('doctors');
    }
}
