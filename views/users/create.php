<?php
/**
 * Create User View
 * @var array $roles
 * @var array $formData
 * @var array $errors
 */
use App\Core\Csrf;
use App\Core\Session;

$flashError = Session::getFlash('error');
?>

<div class="container-fluid py-4" dir="rtl">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= htmlspecialchars(BASE_URL . '/users') ?>" class="text-decoration-none">المستخدمين</a></li>
            <li class="breadcrumb-item active" aria-current="page">إضافة مستخدم جديد</li>
        </ol>
    </nav>

    <!-- Header Section -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="h3 fw-bold text-dark mb-1">
                <i class="bi bi-person-plus-fill text-primary me-2"></i>إضافة مستخدم جديد للنظام
            </h2>
            <p class="text-muted mb-0">إنشاء حساب جديد وتحديد الدور الوظيفي والصلاحيات المناسبة</p>
        </div>
        <div>
            <a href="<?= htmlspecialchars(BASE_URL . '/users') ?>" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-right me-1"></i>العودة لقائمة المستخدمين
            </a>
        </div>
    </div>

    <!-- Error Alert -->
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <?= htmlspecialchars($flashError) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Form Card -->
    <div class="row">
        <div class="col-lg-9 col-xl-8">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold mb-0 text-dark">البيانات الأساسية للمستخدم</h5>
                </div>
                <div class="card-body p-4 pt-2">
                    <form action="<?= htmlspecialchars(BASE_URL . '/users/store') ?>" method="POST" novalidate>
                        <!-- CSRF Token -->
                        <?= Csrf::tokenField() ?>

                        <!-- First Name & Last Name -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="first_name" class="form-label fw-bold">الاسم الأول <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                                    <input type="text" 
                                           class="form-control <?= isset($errors['first_name']) ? 'is-invalid' : '' ?>" 
                                           id="first_name" 
                                           name="first_name" 
                                           value="<?= htmlspecialchars($formData['first_name'] ?? '') ?>" 
                                           placeholder="مثال: أحمد" 
                                           required>
                                    <?php if (isset($errors['first_name'])): ?>
                                        <div class="invalid-feedback"><?= htmlspecialchars($errors['first_name']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="last_name" class="form-label fw-bold">اسم العائلة <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                                    <input type="text" 
                                           class="form-control <?= isset($errors['last_name']) ? 'is-invalid' : '' ?>" 
                                           id="last_name" 
                                           name="last_name" 
                                           value="<?= htmlspecialchars($formData['last_name'] ?? '') ?>" 
                                           placeholder="مثال: السعيد" 
                                           required>
                                    <?php if (isset($errors['last_name'])): ?>
                                        <div class="invalid-feedback"><?= htmlspecialchars($errors['last_name']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Email & Password -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="email" class="form-label fw-bold">البريد الإلكتروني <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                    <input type="email" 
                                           class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" 
                                           id="email" 
                                           name="email" 
                                           value="<?= htmlspecialchars($formData['email'] ?? '') ?>" 
                                           placeholder="user@hospital.local" 
                                           dir="ltr"
                                           required>
                                    <?php if (isset($errors['email'])): ?>
                                        <div class="invalid-feedback"><?= htmlspecialchars($errors['email']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="password" class="form-label fw-bold">كلمة المرور <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input type="password" 
                                           class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" 
                                           id="password" 
                                           name="password" 
                                           placeholder="لا تقل عن 6 خانات" 
                                           required>
                                    <?php if (isset($errors['password'])): ?>
                                        <div class="invalid-feedback"><?= htmlspecialchars($errors['password']) ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="form-text small">يجب أن تحتوي كلمة المرور على 6 أحرف على الأقل.</div>
                            </div>
                        </div>

                        <!-- Role & Status -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="role_id" class="form-label fw-bold">الدور الوظيفي <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-shield-check"></i></span>
                                    <select class="form-select <?= isset($errors['role_id']) ? 'is-invalid' : '' ?>" 
                                            id="role_id" 
                                            name="role_id" 
                                            required>
                                        <option value="">-- اختر الدور الوظيفي --</option>
                                        <?php foreach ($roles as $role): ?>
                                            <?php 
                                            $selected = ((string)($formData['role_id'] ?? '') === (string)$role['id']) ? 'selected' : '';
                                            $displayName = !empty($role['display_name']) ? $role['display_name'] : $role['name'];
                                            ?>
                                            <option value="<?= (int) $role['id'] ?>" <?= $selected ?>>
                                                <?= htmlspecialchars($displayName) ?> (<?= htmlspecialchars($role['name']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if (isset($errors['role_id'])): ?>
                                        <div class="invalid-feedback"><?= htmlspecialchars($errors['role_id']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="status" class="form-label fw-bold">حالة الحساب <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-toggle-on"></i></span>
                                    <select class="form-select <?= isset($errors['status']) ? 'is-invalid' : '' ?>" 
                                            id="status" 
                                            name="status" 
                                            required>
                                        <?php 
                                        $currentStatus = $formData['status'] ?? 'active';
                                        ?>
                                        <option value="active" <?= $currentStatus === 'active' ? 'selected' : '' ?>>نشط</option>
                                        <option value="inactive" <?= $currentStatus === 'inactive' ? 'selected' : '' ?>>غير نشط</option>
                                        <option value="suspended" <?= $currentStatus === 'suspended' ? 'selected' : '' ?>>معلق</option>
                                    </select>
                                    <?php if (isset($errors['status'])): ?>
                                        <div class="invalid-feedback"><?= htmlspecialchars($errors['status']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Phone, Gender, Date of Birth -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label for="phone" class="form-label fw-bold">رقم الهاتف</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                                    <input type="text" 
                                           class="form-control" 
                                           id="phone" 
                                           name="phone" 
                                           value="<?= htmlspecialchars($formData['phone'] ?? '') ?>" 
                                           placeholder="05XXXXXXXX" 
                                           dir="ltr">
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label for="gender" class="form-label fw-bold">الجنس</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-gender-ambiguous"></i></span>
                                    <select class="form-select" id="gender" name="gender">
                                        <option value="">-- غير محدد --</option>
                                        <option value="male" <?= ($formData['gender'] ?? '') === 'male' ? 'selected' : '' ?>>ذكر</option>
                                        <option value="female" <?= ($formData['gender'] ?? '') === 'female' ? 'selected' : '' ?>>أنثى</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label for="date_of_birth" class="form-label fw-bold">تاريخ الميلاد</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-calendar"></i></span>
                                    <input type="date" 
                                           class="form-control" 
                                           id="date_of_birth" 
                                           name="date_of_birth" 
                                           value="<?= htmlspecialchars($formData['date_of_birth'] ?? '') ?>">
                                </div>
                            </div>
                        </div>

                        <!-- Address -->
                        <div class="mb-4">
                            <label for="address" class="form-label fw-bold">العنوان</label>
                            <textarea class="form-control" 
                                      id="address" 
                                      name="address" 
                                      rows="2" 
                                      placeholder="المدينة، الحي، اسم الشارع..."><?= htmlspecialchars($formData['address'] ?? '') ?></textarea>
                        </div>

                        <!-- Action Buttons -->
                        <div class="d-flex justify-content-end gap-2 border-top pt-3">
                            <a href="<?= htmlspecialchars(BASE_URL . '/users') ?>" class="btn btn-outline-secondary">
                                إلغاء
                            </a>
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-check-lg me-1"></i>حفظ المستخدم
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Sidebar Info Card -->
        <div class="col-lg-3 col-xl-4">
            <div class="card border-0 shadow-sm rounded-3 bg-light mb-4">
                <div class="card-body p-4">
                    <h6 class="fw-bold text-dark mb-3">
                        <i class="bi bi-info-circle text-primary me-2"></i>إرشادات الأدوار
                    </h6>
                    <ul class="list-unstyled small text-muted mb-0">
                        <li class="mb-2"><strong>مدير النظام (admin):</strong> يملك كافة الصلاحيات على النظام والتقارير والمستخدمين.</li>
                        <li class="mb-2"><strong>طبيب (doctor):</strong> صلاحية إدارة المواعيد، كتابة الوصفات، وطلب التحاليل.</li>
                        <li class="mb-2"><strong>موظف استقبال (receptionist):</strong> حجز المواعيد، تسجيل المرضى، وإصدار الفواتير.</li>
                        <li class="mb-2"><strong>صيدلي (pharmacist):</strong> صرف الأدوية ومتابعة المخزون والوصفات الطبية.</li>
                        <li class="mb-2"><strong>فني مختبر (lab_staff):</strong> إدارة الفحوصات وإدخال نتائج التحاليل المخبرية.</li>
                        <li><strong>مريض (patient):</strong> وصول محدود لحجز المواعيد والاطلاع على الملف الشخصي.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
