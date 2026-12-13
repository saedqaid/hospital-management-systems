<?php
$old = \App\Core\Session::getFlash('old') ?? [];
$errors = $errors ?? (\App\Core\Session::getFlash('errors') ?? []);
?>

<div class="container-fluid py-4">
    <!-- Breadcrumb & Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h2 class="h3 fw-bold text-gray-800 mb-1">
                <i class="bi bi-person-plus-fill text-primary me-2"></i>تسجيل مريض جديد
            </h2>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/dashboard" class="text-decoration-none">لوحة التحكم</a></li>
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/patients" class="text-decoration-none">إدارة المرضى</a></li>
                    <li class="breadcrumb-item active" aria-current="page">إضافة مريض جديد</li>
                </ol>
            </nav>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/patients" class="btn btn-outline-secondary px-3 shadow-sm">
                <i class="bi bi-arrow-right me-1"></i> العودة للقائمة
            </a>
        </div>
    </div>

    <!-- Error Alert if validation failed -->
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
            <div class="d-flex align-items-center mb-2">
                <i class="bi bi-exclamation-octagon-fill fs-5 me-2"></i>
                <strong>يرجى تصحيح الأخطاء التالية قبل المتابعة:</strong>
            </div>
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $field => $errMsg): ?>
                    <li><?= htmlspecialchars($errMsg, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="إغلاق"></button>
        </div>
    <?php endif; ?>

    <!-- Form Card -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 border-bottom">
            <h5 class="card-title mb-0 fw-bold text-dark">
                <i class="bi bi-card-checklist text-primary me-2"></i>استمارة بيانات المريض
            </h5>
        </div>
        <div class="card-body p-4">
            <form method="POST" action="<?= BASE_URL ?>/patients/store" novalidate>
                <?= \App\Core\Csrf::tokenField() ?>

                <!-- القسم الأول: المعلومات الشخصية الأساسية -->
                <div class="mb-4">
                    <h6 class="fw-bold text-primary border-bottom pb-2 mb-3">
                        <i class="bi bi-person-badge me-2"></i>المعلومات الشخصية الأساسية
                    </h6>
                    <div class="row g-3">
                        <div class="col-md-6 col-lg-4">
                            <label for="first_name" class="form-label fw-semibold">
                                الاسم الأول <span class="text-danger">*</span>
                            </label>
                            <input type="text" 
                                   class="form-control <?= isset($errors['first_name']) ? 'is-invalid' : '' ?>" 
                                   id="first_name" 
                                   name="first_name" 
                                   value="<?= htmlspecialchars($old['first_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" 
                                   placeholder="أدخل الاسم الأول" 
                                   required>
                            <?php if (isset($errors['first_name'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['first_name'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6 col-lg-4">
                            <label for="last_name" class="form-label fw-semibold">
                                اسم العائلة / اللقب <span class="text-danger">*</span>
                            </label>
                            <input type="text" 
                                   class="form-control <?= isset($errors['last_name']) ? 'is-invalid' : '' ?>" 
                                   id="last_name" 
                                   name="last_name" 
                                   value="<?= htmlspecialchars($old['last_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" 
                                   placeholder="أدخل اسم العائلة" 
                                   required>
                            <?php if (isset($errors['last_name'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['last_name'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6 col-lg-4">
                            <label for="national_id" class="form-label fw-semibold">
                                رقم الهوية الوطنية / الإقامة <span class="text-danger">*</span>
                            </label>
                            <input type="text" 
                                   class="form-control <?= isset($errors['national_id']) ? 'is-invalid' : '' ?>" 
                                   id="national_id" 
                                   name="national_id" 
                                   value="<?= htmlspecialchars($old['national_id'] ?? '', ENT_QUOTES, 'UTF-8') ?>" 
                                   placeholder="مثال: 1029384756" 
                                   required>
                            <?php if (isset($errors['national_id'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['national_id'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6 col-lg-4">
                            <label for="date_of_birth" class="form-label fw-semibold">تاريخ الميلاد</label>
                            <input type="date" 
                                   class="form-control <?= isset($errors['date_of_birth']) ? 'is-invalid' : '' ?>" 
                                   id="date_of_birth" 
                                   name="date_of_birth" 
                                   value="<?= htmlspecialchars($old['date_of_birth'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div class="col-md-6 col-lg-4">
                            <label class="form-label fw-semibold d-block">
                                الجنس <span class="text-danger">*</span>
                            </label>
                            <div class="d-flex gap-4 pt-1">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="gender" id="gender_male" value="male" 
                                           <?= ($old['gender'] ?? 'male') === 'male' ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="gender_male">
                                        <i class="bi bi-gender-male text-info me-1"></i> ذكر
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="gender" id="gender_female" value="female" 
                                           <?= ($old['gender'] ?? '') === 'female' ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="gender_female">
                                        <i class="bi bi-gender-female text-danger me-1"></i> أنثى
                                    </label>
                                </div>
                            </div>
                            <?php if (isset($errors['gender'])): ?>
                                <div class="text-danger small mt-1"><?= htmlspecialchars($errors['gender'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6 col-lg-4">
                            <label for="status" class="form-label fw-semibold">حالة الملف</label>
                            <select class="form-select" id="status" name="status">
                                <option value="active" <?= ($old['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>نشط</option>
                                <option value="inactive" <?= ($old['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>غير نشط</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- القسم الثاني: معلومات الاتصال والعنوان -->
                <div class="mb-4">
                    <h6 class="fw-bold text-primary border-bottom pb-2 mb-3">
                        <i class="bi bi-telephone-inbound me-2"></i>معلومات الاتصال والعنوان
                    </h6>
                    <div class="row g-3">
                        <div class="col-md-6 col-lg-4">
                            <label for="phone" class="form-label fw-semibold">
                                رقم الهاتف الجوال <span class="text-danger">*</span>
                            </label>
                            <div class="input-group" dir="ltr">
                                <input type="text" 
                                       class="form-control text-start <?= isset($errors['phone']) ? 'is-invalid' : '' ?>" 
                                       id="phone" 
                                       name="phone" 
                                       value="<?= htmlspecialchars($old['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>" 
                                       placeholder="05XXXXXXXX" 
                                       required>
                                <span class="input-group-text bg-light"><i class="bi bi-telephone"></i></span>
                            </div>
                            <?php if (isset($errors['phone'])): ?>
                                <div class="text-danger small mt-1"><?= htmlspecialchars($errors['phone'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6 col-lg-4">
                            <label for="email" class="form-label fw-semibold">البريد الإلكتروني</label>
                            <div class="input-group" dir="ltr">
                                <input type="email" 
                                       class="form-control text-start <?= isset($errors['email']) ? 'is-invalid' : '' ?>" 
                                       id="email" 
                                       name="email" 
                                       value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" 
                                       placeholder="example@domain.com">
                                <span class="input-group-text bg-light"><i class="bi bi-envelope"></i></span>
                            </div>
                            <?php if (isset($errors['email'])): ?>
                                <div class="text-danger small mt-1"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-12 col-lg-4">
                            <label for="address" class="form-label fw-semibold">العنوان الوطني / السكن</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="address" 
                                   name="address" 
                                   value="<?= htmlspecialchars($old['address'] ?? '', ENT_QUOTES, 'UTF-8') ?>" 
                                   placeholder="المدينة، الحي، الشارع...">
                        </div>
                    </div>
                </div>

                <!-- القسم الثالث: البيانات الطبية والسجل الصحي -->
                <div class="mb-4">
                    <h6 class="fw-bold text-primary border-bottom pb-2 mb-3">
                        <i class="bi bi-heart-pulse me-2"></i>البيانات الطبية والسجل الصحي
                    </h6>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="blood_type" class="form-label fw-semibold">فصيلة الدم</label>
                            <select class="form-select font-monospace" id="blood_type" name="blood_type">
                                <option value="">-- اختر فصيلة الدم --</option>
                                <?php 
                                $bloodTypes = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
                                foreach ($bloodTypes as $bt): 
                                ?>
                                    <option value="<?= $bt ?>" <?= ($old['blood_type'] ?? '') === $bt ? 'selected' : '' ?>><?= $bt ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label for="allergies" class="form-label fw-semibold">الحساسية المعروفة</label>
                            <textarea class="form-control" 
                                      id="allergies" 
                                      name="allergies" 
                                      rows="2" 
                                      placeholder="حساسية البنسلين، أطعمة، لدغات..."><?= htmlspecialchars($old['allergies'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                            <div class="form-text small">اتركه فارغاً إن لم توجد أي حساسية دوائية أو غذائية.</div>
                        </div>

                        <div class="col-md-4">
                            <label for="chronic_conditions" class="form-label fw-semibold">الأمراض المزمنة</label>
                            <textarea class="form-control" 
                                      id="chronic_conditions" 
                                      name="chronic_conditions" 
                                      rows="2" 
                                      placeholder="السكري، ضغط الدم، الربو..."><?= htmlspecialchars($old['chronic_conditions'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                            <div class="form-text small">الأمراض المزمنة التي يعاني منها المريض حالياً.</div>
                        </div>
                    </div>
                </div>

                <!-- القسم الرابع: بيانات الطوارئ والتأمين الطبي -->
                <div class="mb-4">
                    <h6 class="fw-bold text-primary border-bottom pb-2 mb-3">
                        <i class="bi bi-shield-plus me-2"></i>بيانات الطوارئ والتأمين الطبي
                    </h6>
                    <div class="row g-3">
                        <div class="col-md-6 col-lg-3">
                            <label for="emergency_contact_name" class="form-label fw-semibold">اسم جهة الاتصال للطوارئ</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="emergency_contact_name" 
                                   name="emergency_contact_name" 
                                   value="<?= htmlspecialchars($old['emergency_contact_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" 
                                   placeholder="اسم قريب أو مسؤول">
                        </div>

                        <div class="col-md-6 col-lg-3">
                            <label for="emergency_contact_phone" class="form-label fw-semibold">هاتف الطوارئ</label>
                            <div class="input-group" dir="ltr">
                                <input type="text" 
                                       class="form-control text-start" 
                                       id="emergency_contact_phone" 
                                       name="emergency_contact_phone" 
                                       value="<?= htmlspecialchars($old['emergency_contact_phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>" 
                                       placeholder="05XXXXXXXX">
                                <span class="input-group-text bg-light"><i class="bi bi-telephone-fill text-danger"></i></span>
                            </div>
                        </div>

                        <div class="col-md-6 col-lg-3">
                            <label for="insurance_provider" class="form-label fw-semibold">شركة التأمين الطبي</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="insurance_provider" 
                                   name="insurance_provider" 
                                   value="<?= htmlspecialchars($old['insurance_provider'] ?? '', ENT_QUOTES, 'UTF-8') ?>" 
                                   placeholder="مثال: بوبا، التعاونية، ميدغلف...">
                        </div>

                        <div class="col-md-6 col-lg-3">
                            <label for="insurance_number" class="form-label fw-semibold">رقم وثيقة التأمين / البوليصة</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="insurance_number" 
                                   name="insurance_number" 
                                   value="<?= htmlspecialchars($old['insurance_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>" 
                                   placeholder="رقم البطاقة التأمينية">
                        </div>
                    </div>
                </div>

                <!-- Actions Footer -->
                <div class="border-top pt-4 mt-4 d-flex justify-content-end gap-2">
                    <a href="<?= BASE_URL ?>/patients" class="btn btn-light px-4">
                        <i class="bi bi-x-circle me-1"></i> إلغاء
                    </a>
                    <button type="submit" class="btn btn-primary px-5 shadow-sm">
                        <i class="bi bi-check-lg me-1"></i> حفظ وتثبيت المريض
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
