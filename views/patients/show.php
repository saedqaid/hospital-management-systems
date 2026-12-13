<?php
$age = null;
if (!empty($patient['date_of_birth'])) {
    try {
        $dob = new \DateTime($patient['date_of_birth']);
        $now = new \DateTime();
        $age = $now->diff($dob)->y;
    } catch (\Exception $e) {
        $age = null;
    }
}
?>

<div class="container-fluid py-4">
    <!-- Breadcrumb & Actions Bar -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h2 class="h3 fw-bold text-gray-800 mb-1">
                <i class="bi bi-person-vcard text-primary me-2"></i>ملف المريض: <?= htmlspecialchars(($patient['first_name'] ?? '') . ' ' . ($patient['last_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
            </h2>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/dashboard" class="text-decoration-none">لوحة التحكم</a></li>
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/patients" class="text-decoration-none">إدارة المرضى</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($patient['patient_number'] ?? '', ENT_QUOTES, 'UTF-8') ?></li>
                </ol>
            </nav>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline-secondary px-3 shadow-sm d-print-none" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> طباعة الملف
            </button>
            <a href="<?= BASE_URL ?>/appointments/create?patient_id=<?= (int)$patient['id'] ?>" class="btn btn-outline-primary px-3 shadow-sm d-print-none">
                <i class="bi bi-calendar-plus me-1"></i> حجز موعد
            </a>
            <a href="<?= BASE_URL ?>/patients/edit?id=<?= (int)$patient['id'] ?>" class="btn btn-primary px-3 shadow-sm d-print-none">
                <i class="bi bi-pencil-square me-1"></i> تعديل البيانات
            </a>
            <a href="<?= BASE_URL ?>/patients" class="btn btn-light px-3 border shadow-sm d-print-none">
                <i class="bi bi-arrow-right me-1"></i> العودة
            </a>
        </div>
    </div>

    <!-- Quick Overview Header Card -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="row align-items-center g-3">
                <div class="col-auto">
                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center shadow" 
                         style="width: 72px; height: 72px; font-size: 1.8rem; font-weight: bold;">
                        <?= mb_substr(htmlspecialchars($patient['first_name'] ?? '', ENT_QUOTES, 'UTF-8'), 0, 1) ?>
                    </div>
                </div>
                <div class="col">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <h4 class="fw-bold mb-0 text-dark">
                            <?= htmlspecialchars(($patient['first_name'] ?? '') . ' ' . ($patient['last_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                        </h4>
                        <span class="badge bg-secondary-subtle text-dark border font-monospace px-2 py-1">
                            <?= htmlspecialchars($patient['patient_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <?php if (($patient['status'] ?? '') === 'active'): ?>
                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">
                                <i class="bi bi-check-circle me-1"></i>نشط
                            </span>
                        <?php else: ?>
                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-1">
                                <i class="bi bi-dash-circle me-1"></i>غير نشط
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex flex-wrap gap-4 text-muted small mt-2">
                        <span>
                            <i class="bi bi-card-text me-1 text-primary"></i> 
                            رقم الهوية: <strong><?= htmlspecialchars($patient['national_id'] ?? 'غير متوفر', ENT_QUOTES, 'UTF-8') ?></strong>
                        </span>
                        <span>
                            <i class="bi bi-telephone me-1 text-primary"></i> 
                            الهاتف: <strong dir="ltr"><?= htmlspecialchars($patient['phone'] ?? 'غير متوفر', ENT_QUOTES, 'UTF-8') ?></strong>
                        </span>
                        <?php if (!empty($patient['email'])): ?>
                            <span>
                                <i class="bi bi-envelope me-1 text-primary"></i> 
                                البريد: <strong><?= htmlspecialchars($patient['email'], ENT_QUOTES, 'UTF-8') ?></strong>
                            </span>
                        <?php endif; ?>
                        <span>
                            <i class="bi bi-calendar3 me-1 text-primary"></i> 
                            العمر: <strong><?= $age !== null ? $age . ' سنة' : 'غير محدد' ?></strong>
                        </span>
                        <?php if (!empty($patient['blood_type'])): ?>
                            <span>
                                <i class="bi bi-droplet-fill me-1 text-danger"></i> 
                                فصيلة الدم: <span class="badge bg-danger text-white"><?= htmlspecialchars($patient['blood_type'], ENT_QUOTES, 'UTF-8') ?></span>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Patient Information Details Grid -->
    <div class="row g-4 mb-4">
        <!-- Personal & Contact Information -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="card-title mb-0 fw-bold text-dark">
                        <i class="bi bi-person-lines-fill text-primary me-2"></i>المعلومات الشخصية والاتصال
                    </h6>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3 px-4">
                            <span class="text-muted">الاسم الكامل</span>
                            <span class="fw-semibold"><?= htmlspecialchars(($patient['first_name'] ?? '') . ' ' . ($patient['last_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3 px-4">
                            <span class="text-muted">الجنس</span>
                            <span class="fw-semibold">
                                <?= ($patient['gender'] ?? '') === 'male' ? 'ذكر' : 'أنثى' ?>
                            </span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3 px-4">
                            <span class="text-muted">تاريخ الميلاد</span>
                            <span class="fw-semibold"><?= htmlspecialchars($patient['date_of_birth'] ?? 'غير مسجل', ENT_QUOTES, 'UTF-8') ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3 px-4">
                            <span class="text-muted">العنوان السكني</span>
                            <span class="fw-semibold"><?= htmlspecialchars($patient['address'] ?? 'غير مسجل', ENT_QUOTES, 'UTF-8') ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3 px-4">
                            <span class="text-muted">تاريخ التسجيل بالمنظومة</span>
                            <span class="fw-semibold text-secondary small">
                                <?= !empty($patient['created_at']) ? htmlspecialchars(date('Y-m-d H:i', strtotime($patient['created_at'])), ENT_QUOTES, 'UTF-8') : 'غير متوفر' ?>
                            </span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Medical & Insurance Details -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="card-title mb-0 fw-bold text-dark">
                        <i class="bi bi-heart-pulse-fill text-danger me-2"></i>البيانات الطبية والتأمينية
                    </h6>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3 px-4">
                            <span class="text-muted">فصيلة الدم</span>
                            <span>
                                <?php if (!empty($patient['blood_type'])): ?>
                                    <span class="badge bg-danger text-white rounded-pill px-3 py-1"><?= htmlspecialchars($patient['blood_type'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php else: ?>
                                    <span class="text-muted">غير محدد</span>
                                <?php endif; ?>
                            </span>
                        </li>
                        <li class="list-group-item py-3 px-4">
                            <span class="text-muted d-block mb-1">الحساسية والمحاذير:</span>
                            <?php if (!empty($allergiesList)): ?>
                                <div class="d-flex flex-wrap gap-1 mb-2">
                                    <?php foreach ($allergiesList as $alg): ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle py-1 px-2">
                                            <i class="bi bi-exclamation-octagon me-1"></i><?= htmlspecialchars($alg['allergen']) ?> (<?= htmlspecialchars($alg['severity']) ?>)
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($patient['allergies'])): ?>
                                <div class="p-2 bg-danger-subtle text-danger rounded border border-danger-subtle small fw-semibold">
                                    <i class="bi bi-exclamation-triangle me-1"></i><?= nl2br(htmlspecialchars($patient['allergies'], ENT_QUOTES, 'UTF-8')) ?>
                                </div>
                            <?php elseif (empty($allergiesList)): ?>
                                <span class="text-success small"><i class="bi bi-check-circle me-1"></i>لا توجد حساسية مسجلة</span>
                            <?php endif; ?>
                        </li>

                        <li class="list-group-item py-3 px-4">
                            <span class="text-muted d-block mb-1">الأمراض المزمنة:</span>
                            <?php if (!empty($patient['chronic_conditions'])): ?>
                                <div class="p-2 bg-warning-subtle text-warning-emphasis rounded border border-warning-subtle small fw-semibold">
                                    <i class="bi bi-activity me-1"></i><?= nl2br(htmlspecialchars($patient['chronic_conditions'], ENT_QUOTES, 'UTF-8')) ?>
                                </div>
                            <?php else: ?>
                                <span class="text-muted small">لا توجد أمراض مزمنة مسجلة</span>
                            <?php endif; ?>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3 px-4">
                            <span class="text-muted">جهة اتصال الطوارئ</span>
                            <span class="fw-semibold">
                                <?= htmlspecialchars($patient['emergency_contact_name'] ?? 'غير مسجل', ENT_QUOTES, 'UTF-8') ?>
                                <?php if (!empty($patient['emergency_contact_phone'])): ?>
                                    (<span dir="ltr"><?= htmlspecialchars($patient['emergency_contact_phone'], ENT_QUOTES, 'UTF-8') ?></span>)
                                <?php endif; ?>
                            </span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3 px-4">
                            <span class="text-muted">بيانات التأمين الطبي</span>
                            <span class="fw-semibold">
                                <?php if (!empty($patient['insurance_provider'])): ?>
                                    <?= htmlspecialchars($patient['insurance_provider'], ENT_QUOTES, 'UTF-8') ?> 
                                    <span class="badge bg-light text-dark border ms-1 font-monospace">
                                        <?= htmlspecialchars($patient['insurance_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">دفع نقدي / لا يوجد تأمين</span>
                                <?php endif; ?>
                            </span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabs Section: Medical History -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom p-0">
            <ul class="nav nav-tabs card-header-tabs mx-3 mt-2" id="patientTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active fw-bold py-3 px-4 text-primary" id="appointments-tab" data-bs-toggle="tab" data-bs-target="#appointments" type="button" role="tab" aria-controls="appointments" aria-selected="true">
                        <i class="bi bi-calendar2-week me-2"></i>المواعيد 
                        <span class="badge bg-primary text-white rounded-pill ms-1"><?= count($appointments ?? []) ?></span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold py-3 px-4 text-dark" id="encounters-tab" data-bs-toggle="tab" data-bs-target="#encounters" type="button" role="tab" aria-controls="encounters" aria-selected="false">
                        <i class="bi bi-clipboard2-pulse me-2"></i>الزيارات السريرية
                        <span class="badge bg-info text-white rounded-pill ms-1"><?= count($encounters ?? []) ?></span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold py-3 px-4 text-dark" id="vitals-tab" data-bs-toggle="tab" data-bs-target="#vitals" type="button" role="tab" aria-controls="vitals" aria-selected="false">
                        <i class="bi bi-heart-pulse me-2"></i>العلامات الحيوية
                        <span class="badge bg-danger text-white rounded-pill ms-1"><?= count($vitals ?? []) ?></span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold py-3 px-4 text-dark" id="prescriptions-tab" data-bs-toggle="tab" data-bs-target="#prescriptions" type="button" role="tab" aria-controls="prescriptions" aria-selected="false">
                        <i class="bi bi-prescription2 me-2"></i>الوصفات الطبية
                        <span class="badge bg-secondary-subtle text-dark rounded-pill ms-1"><?= count($prescriptions ?? []) ?></span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold py-3 px-4 text-dark" id="lab-tab" data-bs-toggle="tab" data-bs-target="#lab" type="button" role="tab" aria-controls="lab" aria-selected="false">
                        <i class="bi bi-eyedropper me-2"></i>المختبر
                        <span class="badge bg-secondary-subtle text-dark rounded-pill ms-1"><?= count($labResults ?? []) ?></span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold py-3 px-4 text-dark" id="radiology-tab" data-bs-toggle="tab" data-bs-target="#radiology" type="button" role="tab" aria-controls="radiology" aria-selected="false">
                        <i class="bi bi-radioactive me-2"></i>الأشعة
                        <span class="badge bg-secondary-subtle text-dark rounded-pill ms-1"><?= count($radiology ?? []) ?></span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold py-3 px-4 text-dark" id="admissions-tab" data-bs-toggle="tab" data-bs-target="#admissions" type="button" role="tab" aria-controls="admissions" aria-selected="false">
                        <i class="bi bi-hospital me-2"></i>التنويم
                        <span class="badge bg-secondary-subtle text-dark rounded-pill ms-1"><?= count($admissions ?? []) ?></span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold py-3 px-4 text-dark" id="invoices-tab" data-bs-toggle="tab" data-bs-target="#invoices" type="button" role="tab" aria-controls="invoices" aria-selected="false">
                        <i class="bi bi-receipt me-2"></i>الفواتير
                        <span class="badge bg-secondary-subtle text-dark rounded-pill ms-1"><?= count($invoices ?? []) ?></span>
                    </button>
                </li>
            </ul>
        </div>

        <div class="card-body p-4">
            <div class="tab-content" id="patientTabsContent">
                
                <!-- Tab 1: Appointments -->
                <div class="tab-pane fade show active" id="appointments" role="tabpanel" aria-labelledby="appointments-tab">
                    <?php if (!empty($appointments)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>التاريخ والوقت</th>
                                        <th>الطبيب المعالج</th>
                                        <th>القسم</th>
                                        <th>سبب الزيارة</th>
                                        <th class="text-center">الحالة</th>
                                        <th class="text-center">إجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($appointments as $apt): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold"><?= htmlspecialchars($apt['appointment_date'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                                                <div class="small text-muted" dir="ltr"><?= htmlspecialchars($apt['appointment_time'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                                            </td>
                                            <td>
                                                <div class="fw-semibold">
                                                    د. <?= htmlspecialchars(($apt['doctor_first_name'] ?? '') . ' ' . ($apt['doctor_last_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                                </div>
                                                <div class="small text-muted"><?= htmlspecialchars($apt['doctor_specialization'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                                            </td>
                                            <td><?= htmlspecialchars($apt['department_name'] ?? 'عام', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($apt['reason'] ?? 'كشف دوري', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td class="text-center">
                                                <?php
                                                $status = $apt['status'] ?? 'pending';
                                                $badges = [
                                                    'scheduled' => 'bg-info-subtle text-info border-info-subtle',
                                                    'completed' => 'bg-success-subtle text-success border-success-subtle',
                                                    'cancelled' => 'bg-danger-subtle text-danger border-danger-subtle',
                                                    'pending'   => 'bg-warning-subtle text-warning border-warning-subtle'
                                                ];
                                                $labels = [
                                                    'scheduled' => 'مجدول',
                                                    'completed' => 'مكتمل',
                                                    'cancelled' => 'ملغي',
                                                    'pending'   => 'قيد الانتظار'
                                                ];
                                                ?>
                                                <span class="badge border rounded-pill px-3 py-1 <?= $badges[$status] ?? 'bg-light text-dark' ?>">
                                                    <?= $labels[$status] ?? $status ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <a href="<?= BASE_URL ?>/appointments/show?id=<?= (int)$apt['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-eye"></i> عرض
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-calendar-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                            <h6>لا توجد مواعيد سابقة مسجلة لهذا المريض</h6>
                            <a href="<?= BASE_URL ?>/appointments/create?patient_id=<?= (int)$patient['id'] ?>" class="btn btn-sm btn-outline-primary mt-2">
                                <i class="bi bi-plus-lg me-1"></i> حجز موعد جديد
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Tab 2: Encounters (Clinical Visits) -->
                <div class="tab-pane fade" id="encounters" role="tabpanel" aria-labelledby="encounters-tab">
                    <?php if (!empty($encounters)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>تاريخ الزيارة</th>
                                        <th>الطبيب المعالج</th>
                                        <th>نوع الزيارة</th>
                                        <th>الشكوى الرئيسية</th>
                                        <th>التقييم والخطة</th>
                                        <th class="text-center">الحالة</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($encounters as $enc): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold"><?= htmlspecialchars(date('Y-m-d H:i', strtotime($enc['encounter_datetime']))) ?></div>
                                            </td>
                                            <td>
                                                <div class="fw-semibold">د. <?= htmlspecialchars($enc['doctor_name']) ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($enc['specialization'] ?? '') ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary-subtle text-dark border"><?= htmlspecialchars($enc['encounter_type']) ?></span>
                                            </td>
                                            <td><?= htmlspecialchars($enc['chief_complaint']) ?></td>
                                            <td>
                                                <div class="small text-truncate" style="max-width: 250px;">
                                                    <?= htmlspecialchars($enc['clinical_assessment'] ?? $enc['treatment_plan'] ?? '-') ?>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-<?= $enc['status'] === 'Completed' ? 'success' : 'primary' ?>-subtle text-<?= $enc['status'] === 'Completed' ? 'success' : 'primary' ?> border px-2 py-1">
                                                    <?= htmlspecialchars($enc['status']) ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-clipboard2-pulse fs-1 d-block mb-2 text-secondary opacity-50"></i>
                            <h6>لا توجد زيارات سريرية مسجلة بعد لهذا المريض</h6>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Tab 3: Vital Signs -->
                <div class="tab-pane fade" id="vitals" role="tabpanel" aria-labelledby="vitals-tab">
                    <?php if (!empty($vitals)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>تاريخ القياس</th>
                                        <th>الحرارة (°C)</th>
                                        <th>ضغط الدم (mmHg)</th>
                                        <th>النبض (bpm)</th>
                                        <th>الأكسجين (SpO2)</th>
                                        <th>الوزن / الطول</th>
                                        <th>سجل بواسطة</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($vitals as $v): ?>
                                        <tr>
                                            <td><?= htmlspecialchars(date('Y-m-d H:i', strtotime($v['recorded_at']))) ?></td>
                                            <td>
                                                <span class="badge bg-<?= ($v['temperature_c'] ?? 37) > 37.8 ? 'danger' : 'light' ?> text-dark border">
                                                    <?= $v['temperature_c'] !== null ? $v['temperature_c'] . ' °C' : '-' ?>
                                                </span>
                                            </td>
                                            <td>
                                                <strong><?= $v['systolic_bp'] ?? '-' ?></strong> / <?= $v['diastolic_bp'] ?? '-' ?>
                                            </td>
                                            <td><?= $v['pulse_rate'] !== null ? $v['pulse_rate'] : '-' ?></td>
                                            <td>
                                                <span class="badge bg-<?= ($v['oxygen_saturation'] ?? 100) < 95 ? 'warning' : 'success' ?>-subtle text-dark border">
                                                    <?= $v['oxygen_saturation'] !== null ? $v['oxygen_saturation'] . '%' : '-' ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?= $v['weight_kg'] !== null ? $v['weight_kg'] . ' kg' : '-' ?> / 
                                                <?= $v['height_cm'] !== null ? $v['height_cm'] . ' cm' : '-' ?>
                                            </td>
                                            <td class="small text-muted"><?= htmlspecialchars($v['recorded_by_name'] ?? 'طاقم التمريض') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-heart-pulse fs-1 d-block mb-2 text-secondary opacity-50"></i>
                            <h6>لا توجد علامات حيوية مسجلة لهذا المريض</h6>
                        </div>
                    <?php endif; ?>
                </div>


                <!-- Tab 2: Prescriptions -->
                <div class="tab-pane fade" id="prescriptions" role="tabpanel" aria-labelledby="prescriptions-tab">
                    <?php if (!empty($prescriptions)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>تاريخ الوصفة</th>
                                        <th>الطبيب</th>
                                        <th>التشخيص</th>
                                        <th class="text-center">عدد الأدوية</th>
                                        <th class="text-center">الحالة</th>
                                        <th class="text-center">إجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($prescriptions as $rx): ?>
                                        <tr>
                                            <td class="font-monospace text-muted">#<?= (int)$rx['id'] ?></td>
                                            <td><?= htmlspecialchars($rx['issued_date'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td>د. <?= htmlspecialchars(($rx['doctor_first_name'] ?? '') . ' ' . ($rx['doctor_last_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($rx['diagnosis'] ?? 'غير محدد', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td class="text-center">
                                                <span class="badge bg-primary-subtle text-primary rounded-pill px-3">
                                                    <?= (int)($rx['items_count'] ?? 0) ?> دواء
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">
                                                    <?= htmlspecialchars($rx['status'] ?? 'معتمد', ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <a href="<?= BASE_URL ?>/prescriptions/show?id=<?= (int)$rx['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-eye"></i> تفاصيل الوصفة
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-file-earmark-medical fs-1 d-block mb-2 text-secondary opacity-50"></i>
                            <h6>لا توجد وصفات طبية مسجلة لهذا المريض حتى الآن</h6>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Tab 3: Lab Results -->
                <div class="tab-pane fade" id="lab" role="tabpanel" aria-labelledby="lab-tab">
                    <?php if (!empty($labResults)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>الفحص المخبري</th>
                                        <th>تاريخ الطلب</th>
                                        <th>النتيجة</th>
                                        <th>المعدل الطبيعي</th>
                                        <th class="text-center">حالة النتيجة</th>
                                        <th class="text-center">حالة الطلب</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($labResults as $lab): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold"><?= htmlspecialchars($lab['test_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                                                <div class="small text-muted"><?= htmlspecialchars($lab['test_category'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                                            </td>
                                            <td><?= htmlspecialchars($lab['requested_date'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td>
                                                <?php if (!empty($lab['result_value'])): ?>
                                                    <strong><?= htmlspecialchars($lab['result_value'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                    <span class="small text-muted"><?= htmlspecialchars($lab['result_unit'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted small">قيد المعالجة بالمختبر</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($lab['normal_range'] ?? 'غير متوفر', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td class="text-center">
                                                <?php if (!empty($lab['is_abnormal'])): ?>
                                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1">
                                                        <i class="bi bi-exclamation-circle me-1"></i>غير طبيعي
                                                    </span>
                                                <?php elseif (!empty($lab['result_value'])): ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">
                                                        <i class="bi bi-check-circle me-1"></i>طبيعي
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-light text-muted border px-2 py-1">بانتظار الفحص</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-3 py-1">
                                                    <?= htmlspecialchars($lab['status'] ?? 'pending', ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-clipboard2-pulse fs-1 d-block mb-2 text-secondary opacity-50"></i>
                            <h6>لا توجد فحوصات مخبرية مطلوبة أو مسجلة لهذا المريض</h6>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Tab 5: Radiology -->
                <div class="tab-pane fade" id="radiology" role="tabpanel" aria-labelledby="radiology-tab">
                    <?php if (!empty($radiology)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>تاريخ الفحص</th>
                                        <th>اسم الفحص</th>
                                        <th>نوع الجهاز (Modality)</th>
                                        <th>الطبيب الطالب</th>
                                        <th>التقرير التشخيصي</th>
                                        <th class="text-center">الحالة</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($radiology as $rad): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($rad['requested_date']) ?></td>
                                            <td class="fw-bold"><?= htmlspecialchars($rad['test_name']) ?></td>
                                            <td><span class="badge bg-primary-subtle text-primary border"><?= htmlspecialchars($rad['modality']) ?></span></td>
                                            <td>د. <?= htmlspecialchars($rad['doctor_name']) ?></td>
                                            <td>
                                                <?php if (!empty($rad['impression'])): ?>
                                                    <div class="small fw-semibold"><?= htmlspecialchars($rad['impression']) ?></div>
                                                    <?php if (!empty($rad['radiologist_name'])): ?>
                                                        <small class="text-muted">الأخصائي: د. <?= htmlspecialchars($rad['radiologist_name']) ?></small>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="badge bg-light text-muted border">قيد الإجراء أو التقرير</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-<?= $rad['status'] === 'Reported' || $rad['status'] === 'Verified' ? 'success' : 'warning' ?>-subtle text-dark border px-2 py-1">
                                                    <?= htmlspecialchars($rad['status']) ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-radioactive fs-1 d-block mb-2 text-secondary opacity-50"></i>
                            <h6>لا توجد فحوصات أشعة مسجلة لهذا المريض</h6>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Tab 6: Admissions (Inpatient) -->
                <div class="tab-pane fade" id="admissions" role="tabpanel" aria-labelledby="admissions-tab">
                    <?php if (!empty($admissions)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>رقم التنويم</th>
                                        <th>تاريخ الدخول</th>
                                        <th>الجناح / الغرفة / السرير</th>
                                        <th>الطبيب المشرف</th>
                                        <th>سبب التنويم</th>
                                        <th>تاريخ الخروج</th>
                                        <th class="text-center">الحالة</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($admissions as $adm): ?>
                                        <tr>
                                            <td class="font-monospace fw-bold"><?= htmlspecialchars($adm['admission_number']) ?></td>
                                            <td><?= htmlspecialchars(date('Y-m-d H:i', strtotime($adm['admission_date']))) ?></td>
                                            <td>
                                                <span class="fw-semibold"><?= htmlspecialchars($adm['ward_name']) ?></span> - 
                                                غرفة <?= htmlspecialchars($adm['room_number']) ?> (سرير <?= htmlspecialchars($adm['bed_number']) ?>)
                                            </td>
                                            <td>د. <?= htmlspecialchars($adm['doctor_name']) ?></td>
                                            <td><?= htmlspecialchars($adm['reason']) ?></td>
                                            <td><?= $adm['discharge_date'] ? htmlspecialchars(date('Y-m-d H:i', strtotime($adm['discharge_date']))) : '<span class="badge bg-success-subtle text-success">منوم حالياً</span>' ?></td>
                                            <td class="text-center">
                                                <span class="badge bg-<?= $adm['status'] === 'Admitted' ? 'primary' : 'secondary' ?>-subtle text-dark border px-2 py-1">
                                                    <?= htmlspecialchars($adm['status']) ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-hospital fs-1 d-block mb-2 text-secondary opacity-50"></i>
                            <h6>لا توجد سجلات تنويم بالمستشفى لهذا المريض</h6>
                        </div>
                    <?php endif; ?>
                </div>


                <!-- Tab 4: Invoices -->
                <div class="tab-pane fade" id="invoices" role="tabpanel" aria-labelledby="invoices-tab">
                    <?php if (!empty($invoices)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>رقم الفاتورة</th>
                                        <th>تاريخ الإصدار</th>
                                        <th>المبلغ الإجمالي</th>
                                        <th>المبلغ المدفوع</th>
                                        <th class="text-center">حالة السداد</th>
                                        <th class="text-center">طريقة الدفع</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($invoices as $inv): ?>
                                        <tr>
                                            <td class="font-monospace fw-bold">
                                                <?= htmlspecialchars($inv['invoice_number'] ?? ('#' . $inv['id']), ENT_QUOTES, 'UTF-8') ?>
                                            </td>
                                            <td><?= htmlspecialchars($inv['issued_date'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td class="fw-bold"><?= number_format((float)($inv['total_amount'] ?? 0), 2) ?> ر.س</td>
                                            <td class="text-success"><?= number_format((float)($inv['amount_paid'] ?? 0), 2) ?> ر.س</td>
                                            <td class="text-center">
                                                <?php
                                                $pStatus = $inv['payment_status'] ?? 'unpaid';
                                                $pBadges = [
                                                    'paid' => 'bg-success-subtle text-success border-success-subtle',
                                                    'partial' => 'bg-warning-subtle text-warning border-warning-subtle',
                                                    'unpaid' => 'bg-danger-subtle text-danger border-danger-subtle'
                                                ];
                                                $pLabels = [
                                                    'paid' => 'مدفوعة بالكامل',
                                                    'partial' => 'مدفوعة جزئياً',
                                                    'unpaid' => 'غير مدفوعة'
                                                ];
                                                ?>
                                                <span class="badge border rounded-pill px-3 py-1 <?= $pBadges[$pStatus] ?? 'bg-light text-dark' ?>">
                                                    <?= $pLabels[$pStatus] ?? $pStatus ?>
                                                </span>
                                            </td>
                                            <td class="text-center text-muted small">
                                                <?= htmlspecialchars($inv['payment_method'] ?? 'نقدي', ENT_QUOTES, 'UTF-8') ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-wallet2 fs-1 d-block mb-2 text-secondary opacity-50"></i>
                            <h6>لا توجد فواتير أو مطالبات مالية مسجلة لهذا المريض</h6>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
</div>
