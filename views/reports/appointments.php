<?php
/**
 * Appointment Statistics Report View
 * @var int $totalAppointments
 * @var array $byStatus
 * @var array $byDoctor
 * @var array $byMonth
 * @var int $todayTotal
 * @var int $todayCompleted
 * @var int $todayPending
 */
?>

<div class="container-fluid py-4" dir="rtl">
    <!-- Breadcrumb & Header -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= htmlspecialchars(BASE_URL . '/reports') ?>" class="text-decoration-none">التقارير</a></li>
            <li class="breadcrumb-item active" aria-current="page">إحصائيات المواعيد</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="h3 fw-bold text-dark mb-1">
                <i class="bi bi-calendar2-check-fill text-info me-2"></i>تقرير إحصائيات المواعيد والعيادات
            </h2>
            <p class="text-muted mb-0">تحليل أداء الأطباء، إشغال العيادات، حالات الحجوزات، والاتجاهات الشهرية</p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= htmlspecialchars(BASE_URL . '/reports') ?>" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-right me-1"></i>العودة للوحة التقارير
            </a>
            <button onclick="window.print()" class="btn btn-info text-white">
                <i class="bi bi-printer me-1"></i>طباعة التقرير
            </button>
        </div>
    </div>

    <!-- Overall Appointment Stat Cards -->
    <div class="row g-3 mb-4">
        <!-- Total Appointments -->
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted small mb-1">إجمالي المواعيد المحجوزة</p>
                            <h3 class="fw-bold mb-0 text-primary"><?= number_format($totalAppointments) ?></h3>
                            <small class="text-muted">حجز في النظام</small>
                        </div>
                        <div class="p-3 bg-primary-subtle text-primary rounded-circle">
                            <i class="bi bi-calendar3 fs-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Completed Appointments -->
        <div class="col-sm-6 col-xl-3">
            <?php 
            $completedCount = 0;
            foreach ($byStatus as $st) {
                if (($st['status'] ?? '') === 'completed') {
                    $completedCount = (int) $st['count'];
                    break;
                }
            }
            $completedPct = $totalAppointments > 0 ? round(($completedCount / $totalAppointments) * 100, 1) : 0;
            ?>
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted small mb-1">المواعيد المكتملة</p>
                            <h3 class="fw-bold mb-0 text-success"><?= number_format($completedCount) ?></h3>
                            <span class="badge bg-success-subtle text-success mt-1"><?= $completedPct ?>% نسبة الإنجاز</span>
                        </div>
                        <div class="p-3 bg-success-subtle text-success rounded-circle">
                            <i class="bi bi-check-circle-fill fs-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Today's Appointments -->
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted small mb-1">مواعيد اليوم</p>
                            <h3 class="fw-bold mb-0 text-info"><?= number_format($todayTotal) ?></h3>
                            <span class="badge bg-info-subtle text-info mt-1">
                                مكتمل: <?= $todayCompleted ?> | قادم: <?= $todayPending ?>
                            </span>
                        </div>
                        <div class="p-3 bg-info-subtle text-info rounded-circle">
                            <i class="bi bi-clock-history fs-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cancelled Appointments -->
        <div class="col-sm-6 col-xl-3">
            <?php 
            $cancelledCount = 0;
            foreach ($byStatus as $st) {
                if (($st['status'] ?? '') === 'cancelled') {
                    $cancelledCount = (int) $st['count'];
                    break;
                }
            }
            $cancelledPct = $totalAppointments > 0 ? round(($cancelledCount / $totalAppointments) * 100, 1) : 0;
            ?>
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted small mb-1">المواعيد الملغاة</p>
                            <h3 class="fw-bold mb-0 text-danger"><?= number_format($cancelledCount) ?></h3>
                            <span class="badge bg-danger-subtle text-danger mt-1"><?= $cancelledPct ?>% نسبة الإلغاء</span>
                        </div>
                        <div class="p-3 bg-danger-subtle text-danger rounded-circle">
                            <i class="bi bi-x-circle-fill fs-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Row: Appointments by Status & Monthly Trend -->
    <div class="row g-4 mb-4">
        <!-- By Status Table -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-pie-chart-fill text-info me-2"></i>إحصائيات الحجوزات حسب الحالة
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>الحالة</th>
                                    <th>عدد الحجوزات</th>
                                    <th>النسبة</th>
                                    <th style="width: 30%;">البيان</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($byStatus)): ?>
                                    <?php 
                                    $statusMeta = [
                                        'completed' => ['label' => 'مكتمل بنجاح', 'badge' => 'bg-success', 'bar' => 'bg-success'],
                                        'scheduled' => ['label' => 'مجدول', 'badge' => 'bg-primary', 'bar' => 'bg-primary'],
                                        'confirmed' => ['label' => 'مؤكد', 'badge' => 'bg-info', 'bar' => 'bg-info'],
                                        'pending'   => ['label' => 'قيد المراجعة', 'badge' => 'bg-warning text-dark', 'bar' => 'bg-warning'],
                                        'cancelled' => ['label' => 'ملغي', 'badge' => 'bg-danger', 'bar' => 'bg-danger'],
                                        'no_show'   => ['label' => 'لم يحضر المريض', 'badge' => 'bg-secondary', 'bar' => 'bg-secondary'],
                                    ];
                                    ?>
                                    <?php foreach ($byStatus as $row): ?>
                                        <?php 
                                        $s = $row['status'] ?? 'unknown';
                                        $meta = $statusMeta[$s] ?? ['label' => $s, 'badge' => 'bg-secondary', 'bar' => 'bg-secondary'];
                                        $pct = $totalAppointments > 0 ? round(($row['count'] / $totalAppointments) * 100, 1) : 0;
                                        ?>
                                        <tr>
                                            <td>
                                                <span class="badge <?= $meta['badge'] ?> px-2 py-1">
                                                    <?= htmlspecialchars($meta['label']) ?>
                                                </span>
                                            </td>
                                            <td class="fw-bold"><?= number_format($row['count']) ?></td>
                                            <td><?= $pct ?>%</td>
                                            <td>
                                                <div class="progress" style="height: 8px;">
                                                    <div class="progress-bar <?= $meta['bar'] ?>" role="progressbar" style="width: <?= $pct ?>%"></div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">لا توجد بيانات مواعيد مسجلة</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Appointments by Month -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-bar-chart-line text-primary me-2"></i>المواعيد الشهرية (آخر 12 شهر)
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>الشهر</th>
                                    <th>الإجمالي</th>
                                    <th>مكتمل</th>
                                    <th>ملغي</th>
                                    <th style="width: 28%;">نسبة الإنجاز</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($byMonth)): ?>
                                    <?php foreach ($byMonth as $m): ?>
                                        <?php 
                                        $rate = ($m['total_count'] > 0) 
                                            ? round(($m['completed_count'] / $m['total_count']) * 100, 1) 
                                            : 0;
                                        ?>
                                        <tr>
                                            <td class="fw-bold">
                                                <i class="bi bi-calendar-check me-2 text-muted"></i>
                                                <?= htmlspecialchars($m['month']) ?>
                                            </td>
                                            <td class="fw-bold"><?= number_format($m['total_count']) ?></td>
                                            <td class="text-success fw-bold"><?= number_format($m['completed_count']) ?></td>
                                            <td class="text-danger"><?= number_format($m['cancelled_count']) ?></td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="progress flex-grow-1" style="height: 8px;">
                                                        <div class="progress-bar bg-success" role="progressbar" style="width: <?= $rate ?>%"></div>
                                                    </div>
                                                    <span class="small fw-bold"><?= $rate ?>%</span>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">لا توجد بيانات شهرية متوفرة</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Appointments by Doctor Table -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0 text-dark">
                <i class="bi bi-person-badge-fill text-primary me-2"></i>إحصائيات المواعيد حسب الطبيب والعيادة
            </h5>
            <span class="badge bg-light text-muted border">مرتب حسب إجمالي الحجوزات</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>الطبيب</th>
                            <th>القسم / التخصص</th>
                            <th>إجمالي المواعيد</th>
                            <th>المكتملة</th>
                            <th>الملغاة</th>
                            <th>قيد المتابعة</th>
                            <th style="width: 25%;">معدل إنجاز الطبيب</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($byDoctor)): ?>
                            <?php foreach ($byDoctor as $doc): ?>
                                <?php 
                                $totalDoc = (int) $doc['total_appointments'];
                                $compDoc = (int) $doc['completed_count'];
                                $rate = $totalDoc > 0 ? round(($compDoc / $totalDoc) * 100, 1) : 0;
                                ?>
                                <tr>
                                    <td class="fw-bold">
                                        <i class="bi bi-person-circle me-2 text-primary"></i>
                                        د. <?= htmlspecialchars($doc['doctor_name'] ?? 'طبيب غير محدد') ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            <?= htmlspecialchars($doc['department_name'] ?? $doc['specialization'] ?? 'عام') ?>
                                        </span>
                                    </td>
                                    <td class="fw-bold"><?= number_format($totalDoc) ?></td>
                                    <td class="text-success fw-bold"><?= number_format($compDoc) ?></td>
                                    <td class="text-danger"><?= number_format($doc['cancelled_count']) ?></td>
                                    <td class="text-info"><?= number_format($doc['pending_count']) ?></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress flex-grow-1" style="height: 8px;">
                                                <div class="progress-bar bg-info" role="progressbar" style="width: <?= $rate ?>%"></div>
                                            </div>
                                            <span class="small fw-bold"><?= $rate ?>%</span>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">لا يوجد أطباء أو مواعيد مسجلة</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
