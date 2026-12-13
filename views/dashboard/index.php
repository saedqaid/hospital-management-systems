<?php
/**
 * Dashboard View
 * Captured by the main layout (views/layouts/app.php).
 *
 * @var string $role
 * @var array $user
 * @var array $stats
 * @var array $recentAppointments
 * @var array $additionalData
 * @var string $today
 */
?>

<!-- Header & Quick Actions -->
<div class="row mb-4 align-items-center">
    <div class="col-md-7 mb-3 mb-md-0">
        <h2 class="fw-bold text-dark mb-1">
            <i class="bi bi-speedometer2 text-primary me-2"></i>لوحة التحكم
        </h2>
        <p class="text-muted mb-0">
            مرحباً بك، <strong class="text-dark"><?= htmlspecialchars($user['name'] ?? '') ?></strong> 
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-2"><?= htmlspecialchars($user['role_display'] ?? '') ?></span>
            <span class="text-secondary mx-2">|</span>
            <i class="bi bi-calendar3 me-1"></i><?= date('Y/m/d') ?>
        </p>
    </div>
    <div class="col-md-5 text-md-start">
        <div class="d-flex flex-wrap gap-2 justify-content-md-end">
            <?php if (in_array($role, ['admin', 'receptionist'], true)): ?>
                <a href="<?= BASE_URL ?>/appointments/create" class="btn btn-primary btn-sm shadow-sm">
                    <i class="bi bi-calendar-plus me-1"></i>حجز موعد
                </a>
                <a href="<?= BASE_URL ?>/patients/create" class="btn btn-success btn-sm shadow-sm">
                    <i class="bi bi-person-plus me-1"></i>تسجيل مريض
                </a>
                <a href="<?= BASE_URL ?>/billing/create" class="btn btn-outline-secondary btn-sm shadow-sm">
                    <i class="bi bi-receipt me-1"></i>فاتورة جديدة
                </a>
            <?php elseif ($role === 'doctor'): ?>
                <a href="<?= BASE_URL ?>/prescriptions/create" class="btn btn-primary btn-sm shadow-sm">
                    <i class="bi bi-file-earmark-plus me-1"></i>تحرير وصفة
                </a>
                <a href="<?= BASE_URL ?>/laboratory/create" class="btn btn-info btn-sm shadow-sm text-white">
                    <i class="bi bi-droplet me-1"></i>طلب فحص
                </a>
                <a href="<?= BASE_URL ?>/appointments" class="btn btn-outline-secondary btn-sm shadow-sm">
                    <i class="bi bi-calendar-check me-1"></i>جدول المواعيد
                </a>
            <?php elseif ($role === 'patient'): ?>
                <a href="<?= BASE_URL ?>/appointments/create" class="btn btn-primary btn-sm shadow-sm">
                    <i class="bi bi-calendar-plus me-1"></i>طلب موعد جديد
                </a>
                <a href="<?= BASE_URL ?>/prescriptions" class="btn btn-outline-primary btn-sm shadow-sm">
                    <i class="bi bi-capsule me-1"></i>وصفاتي الطبية
                </a>
            <?php elseif ($role === 'pharmacist'): ?>
                <a href="<?= BASE_URL ?>/medicines/create" class="btn btn-success btn-sm shadow-sm">
                    <i class="bi bi-plus-circle me-1"></i>إضافة دواء
                </a>
                <a href="<?= BASE_URL ?>/prescriptions" class="btn btn-primary btn-sm shadow-sm">
                    <i class="bi bi-file-medical me-1"></i>قائمة الوصفات
                </a>
            <?php elseif ($role === 'lab_staff'): ?>
                <a href="<?= BASE_URL ?>/laboratory" class="btn btn-primary btn-sm shadow-sm">
                    <i class="bi bi-list-check me-1"></i>فحوصات بانتظار النتائج
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Stat Cards Section -->
<div class="row g-3 mb-4">
    <?php if (in_array($role, ['admin', 'receptionist'], true)): ?>
        <!-- Admin & Receptionist Stat Cards -->
        <div class="col-12 col-sm-6 col-xl">
            <div class="card stat-card border-0 shadow-sm h-100 bg-white">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div>
                        <span class="text-muted small fw-semibold">إجمالي المرضى</span>
                        <h3 class="stat-number text-dark mb-0 mt-1"><?= number_format($stats['total_patients'] ?? 0) ?></h3>
                    </div>
                    <div class="stat-icon text-primary bg-primary bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-people-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl">
            <div class="card stat-card border-0 shadow-sm h-100 bg-white">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div>
                        <span class="text-muted small fw-semibold">الأطباء</span>
                        <h3 class="stat-number text-dark mb-0 mt-1"><?= number_format($stats['total_doctors'] ?? 0) ?></h3>
                    </div>
                    <div class="stat-icon text-info bg-info bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-person-badge-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl">
            <div class="card stat-card border-0 shadow-sm h-100 bg-white">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div>
                        <span class="text-muted small fw-semibold">مواعيد اليوم</span>
                        <h3 class="stat-number text-dark mb-0 mt-1"><?= number_format($stats['appointments_today'] ?? 0) ?></h3>
                    </div>
                    <div class="stat-icon text-success bg-success bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-calendar2-check-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl">
            <div class="card stat-card border-0 shadow-sm h-100 bg-white">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div>
                        <span class="text-muted small fw-semibold">فحوصات معلقة</span>
                        <h3 class="stat-number text-dark mb-0 mt-1"><?= number_format($stats['pending_lab_requests'] ?? 0) ?></h3>
                    </div>
                    <div class="stat-icon text-warning bg-warning bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl">
            <div class="card stat-card border-0 shadow-sm h-100 bg-white">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div>
                        <span class="text-muted small fw-semibold">الإيرادات المحصلة</span>
                        <h3 class="stat-number text-dark mb-0 mt-1"><?= number_format($stats['revenue'] ?? 0, 2) ?> <small class="fs-6 fw-normal text-muted">ر.س</small></h3>
                    </div>
                    <div class="stat-icon text-success bg-success bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($role === 'doctor'): ?>
        <!-- Doctor Stat Cards -->
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card stat-card border-0 shadow-sm h-100 bg-white">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div>
                        <span class="text-muted small fw-semibold">مواعيد اليوم</span>
                        <h3 class="stat-number text-primary mb-0 mt-1"><?= number_format($stats['appointments_today'] ?? 0) ?></h3>
                    </div>
                    <div class="stat-icon text-primary bg-primary bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-calendar-day-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card stat-card border-0 shadow-sm h-100 bg-white">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div>
                        <span class="text-muted small fw-semibold">مواعيد قادمة</span>
                        <h3 class="stat-number text-info mb-0 mt-1"><?= number_format($stats['appointments_scheduled'] ?? 0) ?></h3>
                    </div>
                    <div class="stat-icon text-info bg-info bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-clock-history"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card stat-card border-0 shadow-sm h-100 bg-white">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div>
                        <span class="text-muted small fw-semibold">المرضى الذين عاينتهم</span>
                        <h3 class="stat-number text-success mb-0 mt-1"><?= number_format($stats['total_patients'] ?? 0) ?></h3>
                    </div>
                    <div class="stat-icon text-success bg-success bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-people-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card stat-card border-0 shadow-sm h-100 bg-white">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div>
                        <span class="text-muted small fw-semibold">فحوصات قيد المتابعة</span>
                        <h3 class="stat-number text-warning mb-0 mt-1"><?= number_format($stats['pending_lab_requests'] ?? 0) ?></h3>
                    </div>
                    <div class="stat-icon text-warning bg-warning bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-droplet-half"></i>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($role === 'patient'): ?>
        <!-- Patient Stat Cards -->
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card stat-card border-0 shadow-sm h-100 bg-white">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div>
                        <span class="text-muted small fw-semibold">مواعيدي القادمة</span>
                        <h3 class="stat-number text-primary mb-0 mt-1"><?= number_format($stats['upcoming_appointments'] ?? 0) ?></h3>
                    </div>
                    <div class="stat-icon text-primary bg-primary bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-calendar2-check"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card stat-card border-0 shadow-sm h-100 bg-white">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div>
                        <span class="text-muted small fw-semibold">وصفاتي النشطة</span>
                        <h3 class="stat-number text-success mb-0 mt-1"><?= number_format($stats['active_prescriptions'] ?? 0) ?></h3>
                    </div>
                    <div class="stat-icon text-success bg-success bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-capsule"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card stat-card border-0 shadow-sm h-100 bg-white">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div>
                        <span class="text-muted small fw-semibold">الفحوصات المخبرية</span>
                        <h3 class="stat-number text-info mb-0 mt-1"><?= number_format($stats['total_lab_requests'] ?? 0) ?></h3>
                    </div>
                    <div class="stat-icon text-info bg-info bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-droplet"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card stat-card border-0 shadow-sm h-100 bg-white">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div>
                        <span class="text-muted small fw-semibold">رصيد غير مسدد</span>
                        <h3 class="stat-number text-danger mb-0 mt-1"><?= number_format($stats['unpaid_balance'] ?? 0, 2) ?> <small class="fs-6 fw-normal">ر.س</small></h3>
                    </div>
                    <div class="stat-icon text-danger bg-danger bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-receipt"></i>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($role === 'pharmacist'): ?>
        <!-- Pharmacist Stat Cards -->
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card stat-card border-0 shadow-sm h-100 bg-white">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div>
                        <span class="text-muted small fw-semibold">إجمالي الأدوية المتوفرة</span>
                        <h3 class="stat-number text-primary mb-0 mt-1"><?= number_format($stats['total_medicines'] ?? 0) ?></h3>
                    </div>
                    <div class="stat-icon text-primary bg-primary bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-capsule"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card stat-card border-0 shadow-sm h-100 bg-white">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div>
                        <span class="text-muted small fw-semibold">أدوية على وشك النفاد</span>
                        <h3 class="stat-number text-warning mb-0 mt-1"><?= number_format($stats['low_stock_medicines'] ?? 0) ?></h3>
                    </div>
                    <div class="stat-icon text-warning bg-warning bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card stat-card border-0 shadow-sm h-100 bg-white">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div>
                        <span class="text-muted small fw-semibold">أدوية نفدت من المخزن</span>
                        <h3 class="stat-number text-danger mb-0 mt-1"><?= number_format($stats['out_of_stock'] ?? 0) ?></h3>
                    </div>
                    <div class="stat-icon text-danger bg-danger bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-x-circle"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card stat-card border-0 shadow-sm h-100 bg-white">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div>
                        <span class="text-muted small fw-semibold">وصفات تنتظر الصرف</span>
                        <h3 class="stat-number text-info mb-0 mt-1"><?= number_format($stats['pending_prescriptions'] ?? 0) ?></h3>
                    </div>
                    <div class="stat-icon text-info bg-info bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-file-earmark-medical"></i>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($role === 'lab_staff'): ?>
        <!-- Lab Staff Stat Cards -->
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card stat-card border-0 shadow-sm h-100 bg-white">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div>
                        <span class="text-muted small fw-semibold">طلبات فحص معلقة</span>
                        <h3 class="stat-number text-warning mb-0 mt-1"><?= number_format($stats['pending_lab_requests'] ?? 0) ?></h3>
                    </div>
                    <div class="stat-icon text-warning bg-warning bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card stat-card border-0 shadow-sm h-100 bg-white">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div>
                        <span class="text-muted small fw-semibold">فحوصات قيد الإجراء</span>
                        <h3 class="stat-number text-info mb-0 mt-1"><?= number_format($stats['in_progress_requests'] ?? 0) ?></h3>
                    </div>
                    <div class="stat-icon text-info bg-info bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-gear-wide-connected"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card stat-card border-0 shadow-sm h-100 bg-white">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div>
                        <span class="text-muted small fw-semibold">فحوصات أُنجزت اليوم</span>
                        <h3 class="stat-number text-success mb-0 mt-1"><?= number_format($stats['completed_today'] ?? 0) ?></h3>
                    </div>
                    <div class="stat-icon text-success bg-success bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-check2-circle"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card stat-card border-0 shadow-sm h-100 bg-white">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div>
                        <span class="text-muted small fw-semibold">دليل الفحوصات المتاحة</span>
                        <h3 class="stat-number text-primary mb-0 mt-1"><?= number_format($stats['active_catalog_tests'] ?? 0) ?></h3>
                    </div>
                    <div class="stat-icon text-primary bg-primary bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-card-checklist"></i>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Main Content Row -->
<div class="row g-4">
    <!-- Left / Primary Column (Appointments or Records) -->
    <div class="col-lg-8">
        <?php if ($role === 'patient'): ?>
            <!-- Patient Appointments -->
            <div class="card border-0 shadow-sm bg-white mb-4">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-calendar-check text-primary me-2"></i>مواعيدي الطبية
                    </h5>
                    <a href="<?= BASE_URL ?>/appointments" class="btn btn-sm btn-outline-primary">عرض الكل</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>الطبيب</th>
                                    <th>التخصص</th>
                                    <th>التاريخ والوقت</th>
                                    <th>العيادة</th>
                                    <th>الحالة</th>
                                    <th>الإجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($recentAppointments)): ?>
                                    <?php foreach ($recentAppointments as $appt): ?>
                                        <tr>
                                            <td class="fw-semibold text-dark">د. <?= htmlspecialchars($appt['doctor_name'] ?? '-') ?></td>
                                            <td class="text-muted small"><?= htmlspecialchars($appt['specialization'] ?? '-') ?></td>
                                            <td>
                                                <div><?= htmlspecialchars($appt['appointment_date'] ?? '') ?></div>
                                                <small class="text-muted"><?= htmlspecialchars(substr($appt['appointment_time'] ?? '', 0, 5)) ?></small>
                                            </td>
                                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($appt['room_number'] ?? 'عام') ?></span></td>
                                            <td>
                                                <?php
                                                $status = $appt['status'] ?? 'Scheduled';
                                                $badgeClass = match ($status) {
                                                    'Scheduled' => 'badge-scheduled',
                                                    'Completed' => 'badge-completed',
                                                    'Cancelled' => 'badge-cancelled',
                                                    default     => 'badge-secondary',
                                                };
                                                $statusAr = match ($status) {
                                                    'Scheduled' => 'مؤكد',
                                                    'Completed' => 'مكتمل',
                                                    'Cancelled' => 'ملغي',
                                                    'No-Show'   => 'لم يحضر',
                                                    default     => $status,
                                                };
                                                ?>
                                                <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($statusAr) ?></span>
                                            </td>
                                            <td>
                                                <a href="<?= BASE_URL ?>/appointments/<?= $appt['id'] ?>" class="btn btn-sm btn-light border">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">
                                            <i class="bi bi-calendar-x fs-3 d-block mb-2 text-secondary"></i>
                                            لا توجد مواعيد مسجلة حالياً
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Patient Recent Prescriptions -->
            <div class="card border-0 shadow-sm bg-white">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-file-earmark-medical text-success me-2"></i>الوصفات الطبية الحديثة
                    </h5>
                    <a href="<?= BASE_URL ?>/prescriptions" class="btn btn-sm btn-outline-success">عرض الكل</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>الطبيب</th>
                                    <th>التشخيص</th>
                                    <th>تاريخ الإصدار</th>
                                    <th>الحالة</th>
                                    <th>الإجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($additionalData['prescriptions'])): ?>
                                    <?php foreach ($additionalData['prescriptions'] as $presc): ?>
                                        <tr>
                                            <td class="fw-semibold text-dark">د. <?= htmlspecialchars($presc['doctor_name'] ?? '-') ?></td>
                                            <td><?= htmlspecialchars($presc['diagnosis'] ?? '-') ?></td>
                                            <td class="text-muted small"><?= htmlspecialchars($presc['issued_date'] ?? '-') ?></td>
                                            <td>
                                                <?php
                                                $pStatus = $presc['status'] ?? 'Active';
                                                $pBadge = match ($pStatus) {
                                                    'Active'    => 'badge-active',
                                                    'Fulfilled' => 'badge-completed',
                                                    'Cancelled' => 'badge-cancelled',
                                                    default     => 'badge-secondary',
                                                };
                                                $pStatusAr = match ($pStatus) {
                                                    'Active'    => 'نشطة',
                                                    'Fulfilled' => 'تم الصرف',
                                                    'Cancelled' => 'ملغية',
                                                    default     => $pStatus,
                                                };
                                                ?>
                                                <span class="badge <?= $pBadge ?>"><?= htmlspecialchars($pStatusAr) ?></span>
                                            </td>
                                            <td>
                                                <a href="<?= BASE_URL ?>/prescriptions/<?= $presc['id'] ?>" class="btn btn-sm btn-light border">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">لا توجد وصفات طبية حديثة</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        <?php elseif ($role === 'pharmacist'): ?>
            <!-- Pharmacist Prescriptions Table -->
            <div class="card border-0 shadow-sm bg-white">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-file-earmark-medical text-primary me-2"></i>الوصفات الطبية المطلوب صرفها
                    </h5>
                    <a href="<?= BASE_URL ?>/prescriptions" class="btn btn-sm btn-outline-primary">عرض كل الوصفات</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>رقم الوصفة</th>
                                    <th>المريض</th>
                                    <th>الطبيب المعالج</th>
                                    <th>التشخيص</th>
                                    <th>تاريخ الإصدار</th>
                                    <th>الحالة</th>
                                    <th>الإجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($additionalData['recentPrescriptions'])): ?>
                                    <?php foreach ($additionalData['recentPrescriptions'] as $presc): ?>
                                        <tr>
                                            <td class="fw-bold">#<?= htmlspecialchars((string) $presc['id']) ?></td>
                                            <td>
                                                <div class="fw-semibold text-dark"><?= htmlspecialchars($presc['patient_name'] ?? '-') ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($presc['patient_number'] ?? '') ?></small>
                                            </td>
                                            <td>د. <?= htmlspecialchars($presc['doctor_name'] ?? '-') ?></td>
                                            <td class="text-truncate" style="max-width: 180px;"><?= htmlspecialchars($presc['diagnosis'] ?? '-') ?></td>
                                            <td class="text-muted small"><?= htmlspecialchars($presc['issued_date'] ?? '-') ?></td>
                                            <td>
                                                <span class="badge badge-active"><?= htmlspecialchars($presc['status'] === 'Active' ? 'بانتظار الصرف' : $presc['status']) ?></span>
                                            </td>
                                            <td>
                                                <a href="<?= BASE_URL ?>/prescriptions/<?= $presc['id'] ?>" class="btn btn-sm btn-primary">
                                                    <i class="bi bi-box-arrow-up-right me-1"></i>صرف
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">لا توجد وصفات طبية حالياً</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        <?php elseif ($role === 'lab_staff'): ?>
            <!-- Lab Staff Requests Table -->
            <div class="card border-0 shadow-sm bg-white">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-droplet text-danger me-2"></i>طلبات الفحوصات المخبرية الحديثة
                    </h5>
                    <a href="<?= BASE_URL ?>/laboratory" class="btn btn-sm btn-outline-danger">عرض جميع الطلبات</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>رقم الطلب</th>
                                    <th>الفحص المطلوب</th>
                                    <th>المريض</th>
                                    <th>الطبيب الطالب</th>
                                    <th>الأولوية</th>
                                    <th>الحالة</th>
                                    <th>الإجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($additionalData['recentLabRequests'])): ?>
                                    <?php foreach ($additionalData['recentLabRequests'] as $lab): ?>
                                        <tr>
                                            <td class="fw-bold">#<?= htmlspecialchars((string) $lab['id']) ?></td>
                                            <td class="fw-semibold text-dark"><?= htmlspecialchars($lab['test_name'] ?? '-') ?></td>
                                            <td>
                                                <div><?= htmlspecialchars($lab['patient_name'] ?? '-') ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($lab['patient_number'] ?? '') ?></small>
                                            </td>
                                            <td>د. <?= htmlspecialchars($lab['doctor_name'] ?? '-') ?></td>
                                            <td>
                                                <?php
                                                $prio = $lab['priority'] ?? 'Routine';
                                                $prioBadge = match ($prio) {
                                                    'Stat', 'Urgent' => 'bg-danger',
                                                    default => 'bg-secondary',
                                                };
                                                $prioAr = match ($prio) {
                                                    'Routine' => 'عادي',
                                                    'Urgent'  => 'عاجل',
                                                    'Stat'    => 'طارئ جداً',
                                                    default   => $prio,
                                                };
                                                ?>
                                                <span class="badge <?= $prioBadge ?>"><?= htmlspecialchars($prioAr) ?></span>
                                            </td>
                                            <td>
                                                <?php
                                                $lStatus = $lab['status'] ?? 'Pending';
                                                $lBadge = match ($lStatus) {
                                                    'Pending'     => 'badge-pending',
                                                    'In-Progress' => 'badge-scheduled',
                                                    'Completed'   => 'badge-completed',
                                                    'Cancelled'   => 'badge-cancelled',
                                                    default       => 'badge-secondary',
                                                };
                                                $lStatusAr = match ($lStatus) {
                                                    'Pending'     => 'معلق',
                                                    'In-Progress' => 'قيد المعالجة',
                                                    'Completed'   => 'مكتمل',
                                                    'Cancelled'   => 'ملغي',
                                                    default       => $lStatus,
                                                };
                                                ?>
                                                <span class="badge <?= $lBadge ?>"><?= htmlspecialchars($lStatusAr) ?></span>
                                            </td>
                                            <td>
                                                <a href="<?= BASE_URL ?>/laboratory/<?= $lab['id'] ?>" class="btn btn-sm btn-primary">
                                                    <i class="bi bi-pencil-square me-1"></i>تسجيل نتيجة
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">لا توجد طلبات فحص مخبري حالياً</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- Admin, Doctor, Receptionist: Recent Appointments Table -->
            <div class="card border-0 shadow-sm bg-white">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-calendar-week text-primary me-2"></i>المواعيد الحديثة
                    </h5>
                    <a href="<?= BASE_URL ?>/appointments" class="btn btn-sm btn-outline-primary">عرض جميع المواعيد</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>المريض</th>
                                    <?php if ($role !== 'doctor'): ?>
                                        <th>الطبيب</th>
                                    <?php endif; ?>
                                    <th>التاريخ والوقت</th>
                                    <th>السبب</th>
                                    <th>الحالة</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($recentAppointments)): ?>
                                    <?php foreach ($recentAppointments as $appt): ?>
                                        <tr>
                                            <td class="fw-bold text-muted">#<?= htmlspecialchars((string) $appt['id']) ?></td>
                                            <td>
                                                <div class="fw-semibold text-dark"><?= htmlspecialchars($appt['patient_name'] ?? '-') ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($appt['patient_number'] ?? '') ?></small>
                                            </td>
                                            <?php if ($role !== 'doctor'): ?>
                                                <td>
                                                    <div class="fw-semibold">د. <?= htmlspecialchars($appt['doctor_name'] ?? '-') ?></div>
                                                    <small class="text-muted"><?= htmlspecialchars($appt['specialization'] ?? '') ?></small>
                                                </td>
                                            <?php endif; ?>
                                            <td>
                                                <div><?= htmlspecialchars($appt['appointment_date'] ?? '') ?></div>
                                                <small class="text-muted"><i class="bi bi-clock me-1"></i><?= htmlspecialchars(substr($appt['appointment_time'] ?? '', 0, 5)) ?></small>
                                            </td>
                                            <td class="text-truncate" style="max-width: 160px;"><?= htmlspecialchars($appt['reason'] ?? '-') ?></td>
                                            <td>
                                                <?php
                                                $st = $appt['status'] ?? 'Scheduled';
                                                $stClass = match ($st) {
                                                    'Scheduled' => 'badge-scheduled',
                                                    'Completed' => 'badge-completed',
                                                    'Cancelled' => 'badge-cancelled',
                                                    'No-Show'   => 'badge-inactive',
                                                    default     => 'badge-secondary',
                                                };
                                                $stAr = match ($st) {
                                                    'Scheduled' => 'مؤكد',
                                                    'Completed' => 'مكتمل',
                                                    'Cancelled' => 'ملغي',
                                                    'No-Show'   => 'لم يحضر',
                                                    default     => $st,
                                                };
                                                ?>
                                                <span class="badge <?= $stClass ?>"><?= htmlspecialchars($stAr) ?></span>
                                            </td>
                                            <td>
                                                <a href="<?= BASE_URL ?>/appointments/<?= $appt['id'] ?>" class="btn btn-sm btn-light border" title="تفاصيل الموعد">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="<?= $role === 'doctor' ? 6 : 7 ?>" class="text-center py-4 text-muted">
                                            <i class="bi bi-calendar-x fs-3 d-block mb-2 text-secondary"></i>
                                            لا توجد مواعيد مسجلة حديثاً
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Right / Secondary Column (Quick Actions, Notifications, & Info) -->
    <div class="col-lg-4">
        <!-- Quick Actions Panel -->
        <div class="card border-0 shadow-sm bg-white mb-4">
            <div class="card-header bg-white border-bottom py-3">
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-lightning-charge text-warning me-2"></i>الإجراءات السريعة
                </h6>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <?php if (in_array($role, ['admin', 'receptionist'], true)): ?>
                        <a href="<?= BASE_URL ?>/patients/create" class="btn btn-light text-start border p-2 d-flex align-items-center">
                            <i class="bi bi-person-plus-fill text-success fs-5 me-2"></i>
                            <div>
                                <div class="fw-semibold text-dark">تسجيل مريض جديد</div>
                                <small class="text-muted">إضافة ملف وسجل طبي لمريض جديد</small>
                            </div>
                        </a>
                        <a href="<?= BASE_URL ?>/appointments/create" class="btn btn-light text-start border p-2 d-flex align-items-center">
                            <i class="bi bi-calendar-plus text-primary fs-5 me-2"></i>
                            <div>
                                <div class="fw-semibold text-dark">حجز موعد طبي</div>
                                <small class="text-muted">جدولة موعد مع طبيب مختص</small>
                            </div>
                        </a>
                        <a href="<?= BASE_URL ?>/billing/create" class="btn btn-light text-start border p-2 d-flex align-items-center">
                            <i class="bi bi-receipt text-warning fs-5 me-2"></i>
                            <div>
                                <div class="fw-semibold text-dark">إصدار فاتورة</div>
                                <small class="text-muted">تحصيل رسوم كشف أو علاج</small>
                            </div>
                        </a>
                        <?php if ($role === 'admin'): ?>
                            <a href="<?= BASE_URL ?>/doctors/create" class="btn btn-light text-start border p-2 d-flex align-items-center">
                                <i class="bi bi-person-badge-fill text-info fs-5 me-2"></i>
                                <div>
                                    <div class="fw-semibold text-dark">إضافة طبيب جديد</div>
                                    <small class="text-muted">تسجيل بيانات طبيب وتحديد التخصص</small>
                                </div>
                            </a>
                            <a href="<?= BASE_URL ?>/reports" class="btn btn-light text-start border p-2 d-flex align-items-center">
                                <i class="bi bi-graph-up text-secondary fs-5 me-2"></i>
                                <div>
                                    <div class="fw-semibold text-dark">التقارير والإحصائيات</div>
                                    <small class="text-muted">متابعة الأداء الإداري والمالي</small>
                                </div>
                            </a>
                        <?php endif; ?>

                    <?php elseif ($role === 'doctor'): ?>
                        <a href="<?= BASE_URL ?>/prescriptions/create" class="btn btn-light text-start border p-2 d-flex align-items-center">
                            <i class="bi bi-file-earmark-medical text-primary fs-5 me-2"></i>
                            <div>
                                <div class="fw-semibold text-dark">كتابة وصفة طبية</div>
                                <small class="text-muted">وصف علاج لمريض مسجل</small>
                            </div>
                        </a>
                        <a href="<?= BASE_URL ?>/laboratory/create" class="btn btn-light text-start border p-2 d-flex align-items-center">
                            <i class="bi bi-droplet-fill text-danger fs-5 me-2"></i>
                            <div>
                                <div class="fw-semibold text-dark">طلب فحص مخبري</div>
                                <small class="text-muted">طلب تحاليل وفحوصات دم وغيرها</small>
                            </div>
                        </a>
                        <a href="<?= BASE_URL ?>/patients" class="btn btn-light text-start border p-2 d-flex align-items-center">
                            <i class="bi bi-folder2-open text-info fs-5 me-2"></i>
                            <div>
                                <div class="fw-semibold text-dark">ملفات المرضى</div>
                                <small class="text-muted">استعراض السجلات الطبية السابقة</small>
                            </div>
                        </a>

                    <?php elseif ($role === 'patient'): ?>
                        <a href="<?= BASE_URL ?>/appointments/create" class="btn btn-light text-start border p-2 d-flex align-items-center">
                            <i class="bi bi-calendar-plus text-primary fs-5 me-2"></i>
                            <div>
                                <div class="fw-semibold text-dark">حجز موعد كشف</div>
                                <small class="text-muted">اختر الطبيب والموعد المناسب لك</small>
                            </div>
                        </a>
                        <a href="<?= BASE_URL ?>/prescriptions" class="btn btn-light text-start border p-2 d-flex align-items-center">
                            <i class="bi bi-capsule text-success fs-5 me-2"></i>
                            <div>
                                <div class="fw-semibold text-dark">أدويتي الحالية</div>
                                <small class="text-muted">استعراض الجرعات والتعليمات</small>
                            </div>
                        </a>
                        <a href="<?= BASE_URL ?>/laboratory" class="btn btn-light text-start border p-2 d-flex align-items-center">
                            <i class="bi bi-file-earmark-bar-graph text-info fs-5 me-2"></i>
                            <div>
                                <div class="fw-semibold text-dark">نتائج التحاليل</div>
                                <small class="text-muted">عرض تقارير الفحوصات الطبية</small>
                            </div>
                        </a>
                        <a href="<?= BASE_URL ?>/billing" class="btn btn-light text-start border p-2 d-flex align-items-center">
                            <i class="bi bi-credit-card text-warning fs-5 me-2"></i>
                            <div>
                                <div class="fw-semibold text-dark">فواتير العلاج</div>
                                <small class="text-muted">كشف الفواتير وحالة الدفع</small>
                            </div>
                        </a>

                    <?php else: ?>
                        <a href="<?= BASE_URL ?>/medicines" class="btn btn-light text-start border p-2 d-flex align-items-center">
                            <i class="bi bi-capsule text-primary fs-5 me-2"></i>
                            <div>
                                <div class="fw-semibold text-dark">إدارة مخزون الأدوية</div>
                                <small class="text-muted">تحديث الكميات ومراجعة الصلاحية</small>
                            </div>
                        </a>
                        <a href="<?= BASE_URL ?>/laboratory" class="btn btn-light text-start border p-2 d-flex align-items-center">
                            <i class="bi bi-droplet text-danger fs-5 me-2"></i>
                            <div>
                                <div class="fw-semibold text-dark">سجل الفحوصات المخبرية</div>
                                <small class="text-muted">إدارة التحاليل وإصدار النتائج</small>
                            </div>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- System Information / Hospital Working Hours -->
        <div class="card border-0 shadow-sm bg-white">
            <div class="card-header bg-white border-bottom py-3">
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-info-circle text-info me-2"></i>معلومات النظام والخدمات
                </h6>
            </div>
            <div class="card-body">
                <ul class="list-unstyled mb-0 small text-secondary">
                    <li class="mb-2 d-flex align-items-center justify-content-between">
                        <span><i class="bi bi-clock me-1 text-primary"></i> ساعات الطوارئ:</span>
                        <strong class="text-success">24 / 7 على مدار الساعة</strong>
                    </li>
                    <li class="mb-2 d-flex align-items-center justify-content-between">
                        <span><i class="bi bi-building me-1 text-primary"></i> العيادات الخارجية:</span>
                        <span class="text-dark">8:00 ص - 10:00 م</span>
                    </li>
                    <li class="mb-2 d-flex align-items-center justify-content-between">
                        <span><i class="bi bi-telephone me-1 text-primary"></i> هاتف الاستعلامات:</span>
                        <span class="text-dark" dir="ltr">920000000</span>
                    </li>
                    <li class="d-flex align-items-center justify-content-between">
                        <span><i class="bi bi-shield-check me-1 text-primary"></i> حالة الاتصال:</span>
                        <span class="badge bg-success-subtle text-success border border-success-subtle">نظام آمن ونشط</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>
