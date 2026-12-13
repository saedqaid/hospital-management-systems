<?php
/**
 * Report Dashboard View
 * @var int $totalPatients
 * @var int $activePatients
 * @var int $totalAppointments
 * @var int $todayAppointments
 * @var int $completedAppointments
 * @var int $pendingAppointments
 * @var float $totalRevenue
 * @var float $totalBilled
 * @var float $unpaidAmount
 * @var int $paidInvoicesCount
 * @var int $unpaidInvoicesCount
 * @var array $appointmentsByStatus
 * @var array $invoicesByStatus
 * @var array $recentAppointments
 */
?>

<div class="container-fluid py-4" dir="rtl">
    <!-- Header Section -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="h3 fw-bold text-dark mb-1">
                <i class="bi bi-graph-up-arrow text-primary me-2"></i>لوحة تحكم التقارير والإحصائيات
            </h2>
            <p class="text-muted mb-0">نظرة شاملة ومحدثة على الأداء الطبي والمالي والإداري للمستشفى</p>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-outline-secondary">
                <i class="bi bi-printer me-1"></i>طباعة التقرير
            </button>
        </div>
    </div>

    <!-- Quick Navigation Cards to Detailed Reports -->
    <div class="row g-4 mb-4">
        <!-- Patient Report Card -->
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm rounded-3 hover-shadow transition">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center mb-3">
                        <div class="bg-primary-subtle text-primary p-3 rounded-circle me-3">
                            <i class="bi bi-people-fill fs-3"></i>
                        </div>
                        <div>
                            <h5 class="card-title fw-bold mb-0">تقرير إحصائيات المرضى</h5>
                            <small class="text-muted">التركيبة السكانية، فصائل الدم، وحالات المرضى</small>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center border-top pt-3">
                        <div>
                            <span class="fs-4 fw-bold text-primary"><?= number_format($totalPatients) ?></span>
                            <span class="text-muted small">مريض مسجل</span>
                        </div>
                        <a href="<?= htmlspecialchars(BASE_URL . '/reports/patients') ?>" class="btn btn-sm btn-primary">
                            عرض التفاصيل <i class="bi bi-arrow-left ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Financial Report Card -->
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm rounded-3 hover-shadow transition">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center mb-3">
                        <div class="bg-success-subtle text-success p-3 rounded-circle me-3">
                            <i class="bi bi-cash-coin fs-3"></i>
                        </div>
                        <div>
                            <h5 class="card-title fw-bold mb-0">التقرير المالي والإيرادات</h5>
                            <small class="text-muted">الفواتير، الإيرادات الشهرية وطرق الدفع</small>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center border-top pt-3">
                        <div>
                            <span class="fs-4 fw-bold text-success"><?= number_format($totalRevenue, 2) ?></span>
                            <span class="text-muted small">ر.س محصل</span>
                        </div>
                        <a href="<?= htmlspecialchars(BASE_URL . '/reports/financial') ?>" class="btn btn-sm btn-success">
                            عرض التفاصيل <i class="bi bi-arrow-left ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Appointment Report Card -->
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm rounded-3 hover-shadow transition">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center mb-3">
                        <div class="bg-info-subtle text-info p-3 rounded-circle me-3">
                            <i class="bi bi-calendar2-check-fill fs-3"></i>
                        </div>
                        <div>
                            <h5 class="card-title fw-bold mb-0">تقرير إحصائيات المواعيد</h5>
                            <small class="text-muted">مواعيد الأطباء، الحالات، والإحصاءات الشهرية</small>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center border-top pt-3">
                        <div>
                            <span class="fs-4 fw-bold text-info"><?= number_format($totalAppointments) ?></span>
                            <span class="text-muted small">إجمالي المواعيد</span>
                        </div>
                        <a href="<?= htmlspecialchars(BASE_URL . '/reports/appointments') ?>" class="btn btn-sm btn-info text-white">
                            عرض التفاصيل <i class="bi bi-arrow-left ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Statistics Summary Row -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted small mb-1">المرضى النشطون</p>
                            <h4 class="fw-bold mb-0 text-dark"><?= number_format($activePatients) ?></h4>
                            <span class="badge bg-success-subtle text-success mt-1">
                                <?= $totalPatients > 0 ? round(($activePatients / $totalPatients) * 100, 1) : 0 ?>% من الإجمالي
                            </span>
                        </div>
                        <div class="p-3 bg-light rounded-circle text-primary">
                            <i class="bi bi-person-check fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted small mb-1">مواعيد اليوم</p>
                            <h4 class="fw-bold mb-0 text-dark"><?= number_format($todayAppointments) ?></h4>
                            <span class="badge bg-info-subtle text-info mt-1">
                                <i class="bi bi-clock me-1"></i>مجدولة اليوم
                            </span>
                        </div>
                        <div class="p-3 bg-light rounded-circle text-info">
                            <i class="bi bi-calendar-event fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted small mb-1">إجمالي المطالبات</p>
                            <h4 class="fw-bold mb-0 text-dark"><?= number_format($totalBilled, 2) ?></h4>
                            <span class="text-muted small">ر.س قيمة الفواتير</span>
                        </div>
                        <div class="p-3 bg-light rounded-circle text-warning">
                            <i class="bi bi-receipt fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted small mb-1">مبالغ مستحقة (غير محصلة)</p>
                            <h4 class="fw-bold mb-0 text-danger"><?= number_format($unpaidAmount, 2) ?></h4>
                            <span class="badge bg-danger-subtle text-danger mt-1">
                                <?= number_format($unpaidInvoicesCount) ?> فاتورة معلقة
                            </span>
                        </div>
                        <div class="p-3 bg-light rounded-circle text-danger">
                            <i class="bi bi-exclamation-triangle fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Data Overview Tables -->
    <div class="row g-4">
        <!-- Appointments Status Overview -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-pie-chart text-primary me-2"></i>حالات المواعيد
                    </h5>
                    <a href="<?= htmlspecialchars(BASE_URL . '/reports/appointments') ?>" class="text-decoration-none small">
                        تقرير المواعيد المفصل <i class="bi bi-arrow-left"></i>
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>الحالة</th>
                                    <th>العدد</th>
                                    <th>النسبة المئوية</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($appointmentsByStatus)): ?>
                                    <?php 
                                    $statusLabels = [
                                        'completed' => ['label' => 'مكتمل', 'class' => 'bg-success'],
                                        'scheduled' => ['label' => 'مجدول', 'class' => 'bg-primary'],
                                        'confirmed' => ['label' => 'مؤكد', 'class' => 'bg-info'],
                                        'pending'   => ['label' => 'قيد الانتظار', 'class' => 'bg-warning text-dark'],
                                        'cancelled' => ['label' => 'ملغي', 'class' => 'bg-danger'],
                                        'no_show'   => ['label' => 'لم يحضر', 'class' => 'bg-secondary'],
                                    ];
                                    ?>
                                    <?php foreach ($appointmentsByStatus as $row): ?>
                                        <?php 
                                        $st = $row['status'] ?? 'unknown';
                                        $badgeInfo = $statusLabels[$st] ?? ['label' => $st, 'class' => 'bg-secondary'];
                                        $percent = $totalAppointments > 0 ? round(($row['count'] / $totalAppointments) * 100, 1) : 0;
                                        ?>
                                        <tr>
                                            <td>
                                                <span class="badge <?= $badgeInfo['class'] ?> me-1">
                                                    <?= htmlspecialchars($badgeInfo['label']) ?>
                                                </span>
                                            </td>
                                            <td class="fw-bold"><?= number_format($row['count']) ?></td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="progress flex-grow-1" style="height: 6px;">
                                                        <div class="progress-bar <?= $badgeInfo['class'] ?>" role="progressbar" style="width: <?= $percent ?>%"></div>
                                                    </div>
                                                    <span class="small text-muted"><?= $percent ?>%</span>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3" class="text-center py-4 text-muted">لا توجد بيانات مواعيد متوفرة</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Invoices & Financial Status Overview -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-wallet2 text-success me-2"></i>ملخص الفواتير والتحصيل
                    </h5>
                    <a href="<?= htmlspecialchars(BASE_URL . '/reports/financial') ?>" class="text-decoration-none small text-success">
                        التقرير المالي المفصل <i class="bi bi-arrow-left"></i>
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>حالة الدفع</th>
                                    <th>عدد الفواتير</th>
                                    <th>إجمالي القيمة</th>
                                    <th>المحصل</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($invoicesByStatus)): ?>
                                    <?php 
                                    $paymentLabels = [
                                        'paid'     => ['label' => 'مدفوعة', 'class' => 'bg-success'],
                                        'unpaid'   => ['label' => 'غير مدفوعة', 'class' => 'bg-danger'],
                                        'partial'  => ['label' => 'مدفوعة جزئياً', 'class' => 'bg-warning text-dark'],
                                        'cancelled'=> ['label' => 'ملغاة', 'class' => 'bg-secondary'],
                                    ];
                                    ?>
                                    <?php foreach ($invoicesByStatus as $inv): ?>
                                        <?php 
                                        $pst = $inv['payment_status'] ?? 'unknown';
                                        $badge = $paymentLabels[$pst] ?? ['label' => $pst, 'class' => 'bg-secondary'];
                                        ?>
                                        <tr>
                                            <td>
                                                <span class="badge <?= $badge['class'] ?>">
                                                    <?= htmlspecialchars($badge['label']) ?>
                                                </span>
                                            </td>
                                            <td class="fw-bold"><?= number_format($inv['count']) ?></td>
                                            <td><?= number_format($inv['total_amount'], 2) ?> ر.س</td>
                                            <td class="text-success fw-bold"><?= number_format($inv['amount_paid'], 2) ?> ر.س</td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">لا توجد بيانات فواتير متوفرة</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Appointments -->
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-clock-history text-secondary me-2"></i>أحدث المواعيد المسجلة
                    </h5>
                    <a href="<?= htmlspecialchars(BASE_URL . '/reports/appointments') ?>" class="btn btn-sm btn-outline-primary">
                        عرض كافة المواعيد
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>المريض</th>
                                    <th>رقم الملف</th>
                                    <th>الطبيب</th>
                                    <th>التاريخ والوقت</th>
                                    <th>سبب الزيارة</th>
                                    <th>الحالة</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($recentAppointments)): ?>
                                    <?php foreach ($recentAppointments as $index => $app): ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td class="fw-bold"><?= htmlspecialchars($app['patient_name'] ?? 'غير معروف') ?></td>
                                            <td><span class="badge bg-light text-dark"><?= htmlspecialchars($app['patient_number'] ?? '-') ?></span></td>
                                            <td>د. <?= htmlspecialchars($app['doctor_name'] ?? 'غير محدد') ?></td>
                                            <td>
                                                <i class="bi bi-calendar3 me-1 text-muted"></i><?= htmlspecialchars($app['appointment_date'] ?? '') ?>
                                                <small class="text-muted ms-1">(<?= htmlspecialchars($app['appointment_time'] ?? '') ?>)</small>
                                            </td>
                                            <td><?= htmlspecialchars($app['reason'] ?? '-') ?></td>
                                            <td>
                                                <?php 
                                                $st = $app['status'] ?? 'unknown';
                                                $badgeInfo = $statusLabels[$st] ?? ['label' => $st, 'class' => 'bg-secondary'];
                                                ?>
                                                <span class="badge <?= $badgeInfo['class'] ?>"><?= htmlspecialchars($badgeInfo['label']) ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">لا توجد مواعيد مسجلة حديثاً</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
