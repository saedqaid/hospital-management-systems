<?php
$baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
?>

<div class="container-fluid py-4" dir="rtl">
    <!-- Header & Actions -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="<?= $baseUrl ?>/appointments" class="text-decoration-none">المواعيد</a></li>
                    <li class="breadcrumb-item active" aria-current="page">تفاصيل الموعد #<?= htmlspecialchars((string)$appointment['id']) ?></li>
                </ol>
            </nav>
            <h1 class="h3 mb-0 text-gray-800 fw-bold">
                <i class="bi bi-calendar-event text-primary me-2"></i>موعد رقم #<?= htmlspecialchars((string)$appointment['id']) ?>
            </h1>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="<?= $baseUrl ?>/appointments" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-right me-1"></i>العودة للقائمة
            </a>
            <a href="<?= $baseUrl ?>/appointments/edit/<?= $appointment['id'] ?>" class="btn btn-primary">
                <i class="bi bi-pencil me-1"></i>تعديل الموعد
            </a>
            <a href="<?= $baseUrl ?>/prescriptions/create?appointment_id=<?= $appointment['id'] ?>&patient_id=<?= $appointment['patient_id'] ?>&doctor_id=<?= $appointment['doctor_id'] ?>" 
               class="btn btn-success">
                <i class="bi bi-file-earmark-medical me-1"></i>تحرير وصفة طبية
            </a>
        </div>
    </div>

    <!-- Status Banner -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3 d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="fs-4 text-secondary">
                    <i class="bi bi-clock-history"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">الحالة الحالية:</span>
                    <?php
                    $statusClass = 'bg-secondary';
                    $statusLabel = $appointment['status'];
                    switch ($appointment['status']) {
                        case 'scheduled':
                            $statusClass = 'bg-info-subtle text-info border border-info-subtle';
                            $statusLabel = 'مجدول';
                            break;
                        case 'confirmed':
                            $statusClass = 'bg-primary-subtle text-primary border border-primary-subtle';
                            $statusLabel = 'مؤكد';
                            break;
                        case 'in_progress':
                            $statusClass = 'bg-warning-subtle text-warning-emphasis border border-warning-subtle';
                            $statusLabel = 'قيد الكشف حالياً';
                            break;
                        case 'completed':
                            $statusClass = 'bg-success-subtle text-success border border-success-subtle';
                            $statusLabel = 'مكتمل ومغلق';
                            break;
                        case 'cancelled':
                            $statusClass = 'bg-danger-subtle text-danger border border-danger-subtle';
                            $statusLabel = 'تم الإلغاء';
                            break;
                    }
                    ?>
                    <span class="badge <?= $statusClass ?> fs-6 px-3 py-2 fw-semibold">
                        <?= htmlspecialchars($statusLabel) ?>
                    </span>
                    <?php if (!empty($appointment['queue_number'])): ?>
                        <span class="badge bg-dark text-white fs-6 px-3 py-2 ms-2 fw-bold">
                            <i class="bi bi-ticket-perforated me-1"></i>رقم الانتظار: <?= $appointment['queue_number'] ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Status Change Buttons -->
            <div class="d-flex gap-2 flex-wrap">
                <?php if (empty($appointment['queue_number']) && $appointment['status'] !== 'completed' && $appointment['status'] !== 'cancelled'): ?>
                    <a href="<?= $baseUrl ?>/appointments/checkIn/<?= $appointment['id'] ?>" class="btn btn-info btn-sm text-white">
                        <i class="bi bi-box-arrow-in-right me-1"></i>تسجيل وصول (Check-In)
                    </a>
                <?php endif; ?>

                <?php if ($appointment['status'] !== 'in_progress' && $appointment['status'] !== 'In Consultation' && $appointment['status'] !== 'completed' && $appointment['status'] !== 'cancelled'): ?>
                    <form method="POST" action="<?= $baseUrl ?>/appointments/updateStatus/<?= $appointment['id'] ?>" class="d-inline">
                        <?= \App\Core\Csrf::tokenField() ?>
                        <input type="hidden" name="status" value="In Consultation">
                        <button type="submit" class="btn btn-warning btn-sm">
                            <i class="bi bi-play-circle me-1"></i>بدء المعاينة السريرية
                        </button>
                    </form>
                <?php endif; ?>

                <?php if ($appointment['status'] !== 'completed' && $appointment['status'] !== 'Completed' && $appointment['status'] !== 'cancelled'): ?>
                    <a href="<?= $baseUrl ?>/appointments/complete/<?= $appointment['id'] ?>" 
                       class="btn btn-success btn-sm"
                       onclick="return confirm('هل أنت متأكد من اكتمال الموعد بنجاح؟');">
                        <i class="bi bi-check2-circle me-1"></i>إنهاء كـ مكتمل
                    </a>
                    <a href="<?= $baseUrl ?>/appointments/cancel/<?= $appointment['id'] ?>" 
                       class="btn btn-outline-danger btn-sm"
                       onclick="return confirm('هل تريد بالتأكيد إلغاء هذا الموعد؟');">
                        <i class="bi bi-x-circle me-1"></i>إلغاء الموعد
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>


    <div class="row g-4">
        <!-- Patient Information Card -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 fw-bold text-dark">
                        <i class="bi bi-person-circle text-primary me-2"></i>بيانات المريض
                    </h5>
                    <span class="badge bg-light text-secondary border">ملف رقم: <?= htmlspecialchars($appointment['patient_number'] ?? '---') ?></span>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center mb-4">
                        <div class="rounded-circle bg-primary-subtle text-primary p-3 me-3 fs-3">
                            <i class="bi bi-person-fill"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-1 text-dark">
                                <?= htmlspecialchars($appointment['patient_name'] ?? ($appointment['patient_first_name'] . ' ' . $appointment['patient_last_name'])) ?>
                            </h5>
                            <span class="text-muted">
                                <?= ($appointment['patient_gender'] ?? '') === 'male' ? 'ذكر' : (($appointment['patient_gender'] ?? '') === 'female' ? 'أنثى' : '') ?>
                                <?php if (!empty($appointment['patient_dob'])): ?>
                                    - تاريخ الميلاد: <?= htmlspecialchars($appointment['patient_dob']) ?>
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>

                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted"><i class="bi bi-telephone me-2"></i>رقم الهاتف:</span>
                            <span class="fw-semibold text-dark"><?= htmlspecialchars($appointment['patient_phone'] ?? 'غير متوفر') ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted"><i class="bi bi-envelope me-2"></i>البريد الإلكتروني:</span>
                            <span class="fw-semibold text-dark"><?= htmlspecialchars($appointment['patient_email'] ?? 'غير متوفر') ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted"><i class="bi bi-droplet-half text-danger me-2"></i>فصيلة الدم:</span>
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle fw-bold">
                                <?= htmlspecialchars($appointment['patient_blood_type'] ?? 'غير محددة') ?>
                            </span>
                        </li>
                        <li class="list-group-item px-0">
                            <span class="text-muted d-block mb-1"><i class="bi bi-exclamation-triangle text-warning me-2"></i>الحساسية الدوائية / الغذائية:</span>
                            <div class="p-2 rounded bg-light small text-dark">
                                <?= htmlspecialchars($appointment['patient_allergies'] ?? 'لا توجد حساسية مسجلة') ?>
                            </div>
                        </li>
                        <li class="list-group-item px-0">
                            <span class="text-muted d-block mb-1"><i class="bi bi-heart-pulse text-info me-2"></i>الأمراض المزمنة:</span>
                            <div class="p-2 rounded bg-light small text-dark">
                                <?= htmlspecialchars($appointment['patient_chronic_conditions'] ?? 'لا توجد أمراض مزمنة مسجلة') ?>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Doctor Information Card -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 fw-bold text-dark">
                        <i class="bi bi-person-badge text-success me-2"></i>بيانات الطبيب والعيادة
                    </h5>
                    <?php if (!empty($appointment['department_name'])): ?>
                        <span class="badge bg-info-subtle text-info border border-info-subtle">
                            <?= htmlspecialchars($appointment['department_name']) ?>
                        </span>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center mb-4">
                        <div class="rounded-circle bg-success-subtle text-success p-3 me-3 fs-3">
                            <i class="bi bi-hospital"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-1 text-dark">
                                د. <?= htmlspecialchars($appointment['doctor_name'] ?? ($appointment['doctor_first_name'] . ' ' . $appointment['doctor_last_name'])) ?>
                            </h5>
                            <span class="text-primary fw-semibold">
                                <?= htmlspecialchars($appointment['doctor_specialization'] ?? 'طبيب عام') ?>
                            </span>
                        </div>
                    </div>

                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted"><i class="bi bi-door-open me-2"></i>رقم العيادة / الغرفة:</span>
                            <span class="fw-semibold text-dark"><?= htmlspecialchars($appointment['doctor_room_number'] ?? 'غير محدد') ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted"><i class="bi bi-telephone me-2"></i>هاتف العيادة:</span>
                            <span class="fw-semibold text-dark"><?= htmlspecialchars($appointment['doctor_phone'] ?? '---') ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted"><i class="bi bi-envelope me-2"></i>البريد المهني:</span>
                            <span class="fw-semibold text-dark"><?= htmlspecialchars($appointment['doctor_email'] ?? '---') ?></span>
                        </li>
                        <li class="list-group-item px-0">
                            <span class="text-muted d-block mb-1"><i class="bi bi-clock me-2"></i>توقيت الحجز:</span>
                            <div class="d-flex justify-content-between align-items-center p-2 rounded bg-light">
                                <span class="fw-bold text-dark">
                                    <i class="bi bi-calendar3 me-1 text-primary"></i><?= htmlspecialchars($appointment['appointment_date']) ?>
                                </span>
                                <span class="fw-bold text-dark">
                                    <i class="bi bi-alarm me-1 text-primary"></i><?= htmlspecialchars(date('h:i A', strtotime($appointment['appointment_time']))) ?>
                                </span>
                                <span class="badge bg-secondary-subtle text-secondary">
                                    المدة: <?= htmlspecialchars((string)($appointment['duration_minutes'] ?? 30)) ?> دقيقة
                                </span>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Appointment Reason & Medical Notes -->
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="card-title mb-0 fw-bold text-dark">
                        <i class="bi bi-clipboard2-pulse text-warning me-2"></i>تفاصيل الزيارة والملاحظات الطبية
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="fw-bold text-secondary small mb-1">سبب الزيارة / الشكوى:</label>
                            <div class="p-3 bg-light rounded border-start border-4 border-primary">
                                <?= !empty($appointment['reason']) ? nl2br(htmlspecialchars($appointment['reason'])) : '<span class="text-muted">لم يتم إدخال سبب محدد للزيارة</span>' ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="fw-bold text-secondary small mb-1">الملاحظات الطبية / الإدارية:</label>
                            <div class="p-3 bg-light rounded border-start border-4 border-info">
                                <?= !empty($appointment['notes']) ? nl2br(htmlspecialchars($appointment['notes'])) : '<span class="text-muted">لا توجد ملاحظات إضافية مسجلة</span>' ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Linked Prescriptions Table -->
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 fw-bold text-dark">
                        <i class="bi bi-capsule text-danger me-2"></i>الوصفات الطبية المرتبطة بهذا الموعد
                    </h5>
                    <a href="<?= $baseUrl ?>/prescriptions/create?appointment_id=<?= $appointment['id'] ?>&patient_id=<?= $appointment['patient_id'] ?>&doctor_id=<?= $appointment['doctor_id'] ?>" 
                       class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-plus-circle me-1"></i>إضافة وصفة جديدة
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center" style="width: 80px;">رقم الوصفة</th>
                                    <th>التشخيص السريري</th>
                                    <th>تاريخ الإصدار</th>
                                    <th>عدد الأدوية</th>
                                    <th class="text-center">الحالة</th>
                                    <th class="text-center" style="width: 130px;">الإجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($prescriptions)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">
                                            <i class="bi bi-prescription2 fs-2 d-block text-secondary mb-2"></i>
                                            <span>لم يتم تحرير وصفات طبية لهذا الموعد حتى الآن</span>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($prescriptions as $p): ?>
                                        <tr>
                                            <td class="text-center fw-bold">#<?= htmlspecialchars((string)$p['id']) ?></td>
                                            <td class="fw-semibold text-dark"><?= htmlspecialchars($p['diagnosis'] ?? '---') ?></td>
                                            <td><?= htmlspecialchars($p['issued_date']) ?></td>
                                            <td>
                                                <span class="badge bg-secondary-subtle text-secondary">
                                                    <?= htmlspecialchars((string)($p['items_count'] ?? 0)) ?> أصناف
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-success-subtle text-success">
                                                    <?= htmlspecialchars($p['status'] ?? 'active') ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <a href="<?= $baseUrl ?>/prescriptions/show/<?= $p['id'] ?>" class="btn btn-sm btn-outline-info">
                                                    <i class="bi bi-eye"></i> عرض الوصفة
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
