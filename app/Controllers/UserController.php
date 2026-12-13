<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use App\Core\Validator;
use App\Core\Csrf;
use App\Models\User;
use PDO;

class UserController extends Controller
{
    /**
     * User model instance
     */
    private User $userModel;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->userModel = new User();
    }

    /**
     * Verify that the current user is an authenticated administrator
     */
    private function requireAdmin(): void
    {
        $this->requireRole(['admin', 'super_admin']);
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
     * Validate CSRF token helper
     */
    private function validateCsrf(): bool
    {
        $token = $_POST['csrf_token'] ?? '';
        if (class_exists(Csrf::class)) {
            if (method_exists(Csrf::class, 'validate')) {
                return (bool) Csrf::validate($token);
            }
            if (method_exists(Csrf::class, 'verify')) {
                return (bool) Csrf::verify($token);
            }
            if (method_exists(Csrf::class, 'check')) {
                return (bool) Csrf::check($token);
            }
        }
        return true;
    }

    /**
     * 1. List users with roles
     */
    public function index(): void
    {
        $this->requireAdmin();
        $users = $this->userModel->findWithRole();
        $roles = $this->userModel->getAllRoles();

        $this->view('users/index', [
            'users' => $users,
            'roles' => $roles,
        ]);
    }

    /**
     * 2. Show create user form
     */
    public function create(): void
    {
        $this->requireAdmin();
        $roles = $this->userModel->getAllRoles();

        $this->view('users/create', [
            'roles' => $roles,
            'formData' => [],
            'errors' => Session::getFlash('errors') ?? [],
        ]);
    }

    /**
     * 3. Store newly created user
     */
    public function store(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/users');
            return;
        }

        if (!$this->validateCsrf()) {
            Session::setFlash('error', 'انتهت صلاحية الجلسة، يرجى إعادة المحاولة.');
            $this->redirect('/users/create');
            return;
        }

        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $roleId = (int) ($_POST['role_id'] ?? 0);
        $phone = trim($_POST['phone'] ?? '');
        $gender = trim($_POST['gender'] ?? '');
        $dateOfBirth = trim($_POST['date_of_birth'] ?? '');
        $status = trim($_POST['status'] ?? 'active');
        $address = trim($_POST['address'] ?? '');

        // Validation
        $errors = [];

        if (empty($firstName)) {
            $errors['first_name'] = 'الاسم الأول مطلوب';
        }
        if (empty($lastName)) {
            $errors['last_name'] = 'اسم العائلة مطلوب';
        }
        if (empty($email)) {
            $errors['email'] = 'البريد الإلكتروني مطلوب';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'صيغة البريد الإلكتروني غير صحيحة';
        } else {
            // Check if email already registered
            $existing = $this->userModel->findByEmail($email);
            if ($existing) {
                $errors['email'] = 'البريد الإلكتروني مسجل مسبقاً لمستخدم آخر';
            }
        }

        if (empty($password)) {
            $errors['password'] = 'كلمة المرور مطلوبة';
        } elseif (strlen($password) < 6) {
            $errors['password'] = 'يجب ألا تقل كلمة المرور عن 6 أحرف';
        }

        if ($roleId <= 0) {
            $errors['role_id'] = 'يرجى اختيار دور وظيفي للمستخدم';
        }

        if (!empty($errors)) {
            Session::setFlash('errors', $errors);
            Session::setFlash('error', 'يرجى تصحيح الأخطاء الموضحة أدناه');
            $roles = $this->userModel->getAllRoles();
            $this->view('users/create', [
                'roles' => $roles,
                'formData' => $_POST,
                'errors' => $errors,
            ]);
            return;
        }

        // Hash password
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        // Prepare data for insertion
        $userData = [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'password_hash' => $passwordHash,
            'role_id' => $roleId,
            'phone' => !empty($phone) ? $phone : null,
            'gender' => in_array($gender, ['male', 'female']) ? $gender : null,
            'date_of_birth' => !empty($dateOfBirth) ? $dateOfBirth : null,
            'address' => !empty($address) ? $address : null,
            'status' => in_array($status, ['active', 'inactive', 'suspended']) ? $status : 'active',
        ];

        try {
            $this->userModel->createUser($userData);
            Session::setFlash('success', 'تم إنشاء حساب المستخدم بنجاح');
            $this->redirect('/users');
        } catch (\Throwable $e) {
            Session::setFlash('error', 'حدث خطأ أثناء حفظ المستخدم: ' . $e->getMessage());
            $this->redirect('/users/create');
        }
    }

    /**
     * 4. Show edit user form
     */
    public function edit($id = null): void
    {
        $this->requireAdmin();
        $userId = (int) ($id ?? ($_GET['id'] ?? 0));

        if ($userId <= 0) {
            Session::setFlash('error', 'معرف المستخدم غير صحيح');
            $this->redirect('/users');
            return;
        }

        $user = $this->userModel->findWithRole($userId);
        if (!$user) {
            Session::setFlash('error', 'المستخدم غير موجود');
            $this->redirect('/users');
            return;
        }

        $roles = $this->userModel->getAllRoles();

        $this->view('users/edit', [
            'user' => $user,
            'roles' => $roles,
            'errors' => Session::getFlash('errors') ?? [],
        ]);
    }

    /**
     * 5. Update user information
     */
    public function update($id = null): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/users');
            return;
        }

        $userId = (int) ($id ?? ($_POST['id'] ?? ($_GET['id'] ?? 0)));

        if ($userId <= 0) {
            Session::setFlash('error', 'معرف المستخدم غير صحيح');
            $this->redirect('/users');
            return;
        }

        $user = $this->userModel->findWithRole($userId);
        if (!$user) {
            Session::setFlash('error', 'المستخدم المطلوب غير موجود');
            $this->redirect('/users');
            return;
        }

        if (!$this->validateCsrf()) {
            Session::setFlash('error', 'انتهت صلاحية الجلسة، يرجى إعادة المحاولة.');
            $this->redirect("/users/edit/{$userId}");
            return;
        }

        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $roleId = (int) ($_POST['role_id'] ?? 0);
        $phone = trim($_POST['phone'] ?? '');
        $gender = trim($_POST['gender'] ?? '');
        $dateOfBirth = trim($_POST['date_of_birth'] ?? '');
        $status = trim($_POST['status'] ?? 'active');
        $address = trim($_POST['address'] ?? '');

        // Validation
        $errors = [];

        if (empty($firstName)) {
            $errors['first_name'] = 'الاسم الأول مطلوب';
        }
        if (empty($lastName)) {
            $errors['last_name'] = 'اسم العائلة مطلوب';
        }
        if (empty($email)) {
            $errors['email'] = 'البريد الإلكتروني مطلوب';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'صيغة البريد الإلكتروني غير صحيحة';
        } else {
            // Check unique email excluding current user
            $existing = $this->userModel->findByEmail($email, $userId);
            if ($existing) {
                $errors['email'] = 'البريد الإلكتروني مسجل مسبقاً لمستخدم آخر';
            }
        }

        // Password is optional on update, but if filled, must be at least 6 characters
        if (!empty($password) && strlen($password) < 6) {
            $errors['password'] = 'يجب ألا تقل كلمة المرور عن 6 أحرف عند التغيير';
        }

        if ($roleId <= 0) {
            $errors['role_id'] = 'يرجى اختيار دور وظيفي للمستخدم';
        }

        if (!empty($errors)) {
            Session::setFlash('errors', $errors);
            Session::setFlash('error', 'يرجى تصحيح الأخطاء الموضحة أدناه');
            $roles = $this->userModel->getAllRoles();
            $this->view('users/edit', [
                'user' => array_merge($user, $_POST),
                'roles' => $roles,
                'errors' => $errors,
            ]);
            return;
        }

        // Prepare updated data
        $updateData = [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'role_id' => $roleId,
            'phone' => !empty($phone) ? $phone : null,
            'gender' => in_array($gender, ['male', 'female']) ? $gender : null,
            'date_of_birth' => !empty($dateOfBirth) ? $dateOfBirth : null,
            'address' => !empty($address) ? $address : null,
            'status' => in_array($status, ['active', 'inactive', 'suspended']) ? $status : 'active',
        ];

        // Hash and update password only if provided
        if (!empty($password)) {
            $updateData['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }

        try {
            $this->userModel->updateUser($userId, $updateData);
            Session::setFlash('success', 'تم تحديث بيانات المستخدم بنجاح');
            $this->redirect('/users');
        } catch (\Throwable $e) {
            Session::setFlash('error', 'حدث خطأ أثناء التحديث: ' . $e->getMessage());
            $this->redirect("/users/edit/{$userId}");
        }
    }
}
