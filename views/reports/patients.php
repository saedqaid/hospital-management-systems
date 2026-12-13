<?php
/**
 * Patient Statistics Report View
 * @var int $totalPatients
 * @var array $byGender
 * @var array $byBloodType
 * @var array $byStatus
 * @var array $byInsurance
 * @var int $insuredCount
 * @var int $uninsuredCount
 */
?>

<div class="container-fluid py-4" dir="rtl">
    <!-- Breadcrumb & Header -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= htmlspecialchars(BASE_URL . '/reports') ?>" class="text-decoration-none">التقارير</a></li>
            <li class="breadcrumb-item active" aria-current="page">إحصائيات المرضى</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="h3 fw-bold text-dark mb-1">
                <i class="bi bi-people-fill text-primary me-2"></i>تقرير إحصائيات المرضى
            </h2>
            <p class="text-muted mb-0">تحليل ديموغرافي شامل للمرضى المسجلين في النظام، فصائل الدم، والتأمين الصحي</p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= htmlspecialchars(BASE_URL . '/reports') ?>" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-right me-1"></i>العودة للوحة التقارير
            </a>
            <button onclick="window.print()" class="btn btn-primary">
                <i class="bi bi-printer me-1"></i>طباعة التقرير
            </button>
        </div>
    </div>

    <!-- Stat Cards Row -->
    <div class="row g-3 mb-4">
        <!-- Total Patients -->
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted small mb-1">إجمالي المرضى المسجلين</p>
                            <h3 class="fw-bold mb-0 text-primary"><?= number_format($totalPatients) ?></h3>
                            <small class="text-muted">ملف طبي نشط في النظام</small>
                        </div>
                        <div class="p-3 bg-primary-subtle text-primary rounded-circle">
                            <i class="bi bi-hospital fs-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Active Patients -->
        <div class="col-sm-6 col-xl-3">
            <?php 
            $activeCount = 0;
            foreach ($byStatus as $s) {
                if (($s['status'] ?? '') === 'active' || ($s['status'] ?? '') === 'نشط') {
                    $activeCount += (int) $s['count'];
                }
            }
            $activePct = $totalPatients > 0 ? round(($activeCount / $totalPatients) * 100, 1) : 0;
            ?>
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted small mb-1">المرضى النشطون</p>
                            <h3 class="fw-bold mb-0 text-success"><?= number_format($activeCount) ?></h3>
                            <span class="badge bg-success-subtle text-success mt-1"><?= $activePct ?>% من الإجمالي</span>
                        </div>
                        <div class="p-3 bg-success-subtle text-success rounded-circle">
                            <i class="bi bi-person-check fs-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Insured Patients -->
        <div class="col-sm-6 col-xl-3">
            <?php 
            $insuredPct = $totalPatients > 0 ? round(($insuredCount / $totalPatients) * 100, 1) : 0;
            ?>
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted small mb-1">مرضى لديهم تأمين</p>
                            <h3 class="fw-bold mb-0 text-info"><?= number_format($insuredCount) ?></h3>
                            <span class="badge bg-info-subtle text-info mt-1"><?= $insuredPct ?>% مشمول بالتأمين</span>
                        </div>
                        <div class="p-3 bg-info-subtle text-info rounded-circle">
                            <i class="bi bi-shield-check fs-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Uninsured Patients -->
        <div class="col-sm-6 col-xl-3">
            <?php 
            $uninsuredPct = $totalPatients > 0 ? round(($uninsuredCount / $totalPatients) * 100, 1) : 0;
            ?>
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted small mb-1">مرضى علاج نقدي (بدون تأمين)</p>
                            <h3 class="fw-bold mb-0 text-warning"><?= number_format($uninsuredCount) ?></h3>
                            <span class="badge bg-warning-subtle text-warning mt-1"><?= $uninsuredPct ?>% دفع نقدي</span>
                        </div>
                        <div class="p-3 bg-warning-subtle text-warning rounded-circle">
                            <i class="bi bi-wallet2 fs-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tables Section -->
    <div class="row g-4">
        <!-- By Gender Table -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-gender-ambiguous text-primary me-2"></i>توزيع المرضى حسب الجنس
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>الجنس</th>
                                    <th>العدد</th>
                                    <th>النسبة المئوية</th>
                                    <th style="width: 35%;">التوزيع البياني</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($byGender)): ?>
                                    <?php 
                                    $genderTranslations = [
                                        'male'   => ['label' => 'ذكر', 'icon' => 'bi-gender-male text-primary', 'color' => 'bg-primary'],
                                        'female' => ['label' => 'أنثى', 'icon' => 'bi-gender-female text-danger', 'color' => 'bg-danger'],
                                    ];
                                    ?>
                                    <?php foreach ($byGender as $row): ?>
                                        <?php 
                                        $gKey = strtolower(trim($row['gender'] ?? ''));
                                        $meta = $genderTranslations[$gKey] ?? ['label' => $row['gender'], 'icon' => 'bi-person text-secondary', 'color' => 'bg-secondary'];
                                        $pct = $totalPatients > 0 ? round(($row['count'] / $totalPatients) * 100, 1) : 0;
                                        ?>
                                        <tr>
                                            <td class="fw-bold">
                                                <i class="bi <?= $meta['icon'] ?> me-2"></i>
                                                <?= htmlspecialchars($meta['label']) ?>
                                            </td>
                                            <td class="fw-bold"><?= number_format($row['count']) ?></td>
                                            <td><?= $pct ?>%</td>
                                            <td>
                                                <div class="progress" style="height: 8px;">
                                                    <div class="progress-bar <?= $meta['color'] ?>" role="progressbar" style="width: <?= $pct ?>%"></div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">لا توجد بيانات مسجلة</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- By Status Table -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-activity text-success me-2"></i>توزيع المرضى حسب حالة الملف
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>الحالة</th>
                                    <th>العدد</th>
                                    <th>النسبة المئوية</th>
                                    <th style="width: 35%;">التوزيع البياني</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($byStatus)): ?>
                                    <?php 
                                    $statusConfig = [
                                        'active'    => ['label' => 'نشط', 'badge' => 'bg-success', 'bar' => 'bg-success'],
                                        'inactive'  => ['label' => 'غير نشط', 'badge' => 'bg-secondary', 'bar' => 'bg-secondary'],
                                        'suspended' => ['label' => 'معلق', 'badge' => 'bg-warning text-dark', 'bar' => 'bg-warning'],
                                        'deceased'  => ['label' => 'متوفى', 'badge' => 'bg-dark', 'bar' => 'bg-dark'],
                                    ];
                                    ?>
                                    <?php foreach ($byStatus as $row): ?>
                                        <?php 
                                        $sKey = strtolower(trim($row['status'] ?? ''));
                                        $meta = $statusConfig[$sKey] ?? ['label' => $row['status'], 'badge' => 'bg-info', 'bar' => 'bg-info'];
                                        $pct = $totalPatients > 0 ? round(($row['count'] / $totalPatients) * 100, 1) : 0;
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
                                        <td colspan="4" class="text-center py-4 text-muted">لا توجد بيانات مسجلة</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- By Blood Type Table -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-droplet-fill text-danger me-2"></i>توزيع المرضى حسب فصيلة الدم
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>فصيلة الدم</th>
                                    <th>عدد المرضى</th>
                                    <th>النسبة المئوية</th>
                                    <th style="width: 35%;">التوزيع</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($byBloodType)): ?>
                                    <?php foreach ($byBloodType as $row): ?>
                                        <?php 
                                        $pct = $totalPatients > 0 ? round(($row['count'] / $totalPatients) * 100, 1) : 0;
                                        ?>
                                        <tr>
                                            <td class="fw-bold">
                                                <span class="badge bg-danger-subtle text-danger fs-6 px-2">
                                                    <i class="bi bi-droplet me-1"></i><?= htmlspecialchars($row['blood_type']) ?>
                                                </span>
                                            </td>
                                            <td class="fw-bold"><?= number_format($row['count']) ?></td>
                                            <td><?= $pct ?>%</td>
                                            <td>
                                                <div class="progress" style="height: 8px;">
                                                    <div class="progress-bar bg-danger" role="progressbar" style="width: <?= $pct ?>%"></div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">لا توجد فصائل دم مسجلة</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- By Insurance Provider Table -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-shield-shaded text-info me-2"></i>التوزيع حسب شركات التأمين
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>شركة التأمين</th>
                                    <th>عدد المشتركين</th>
                                    <th>النسبة من الإجمالي</th>
                                    <th style="width: 35%;">التوزيع</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($byInsurance)): ?>
                                    <?php foreach ($byInsurance as $row): ?>
                                        <?php 
                                        $pct = $totalPatients > 0 ? round(($row['count'] / $totalPatients) * 100, 1) : 0;
                                        ?>
                                        <tr>
                                            <td class="fw-bold">
                                                <i class="bi bi-building me-2 text-muted"></i>
                                                <?= htmlspecialchars($row['provider_name']) ?>
                                            </td>
                                            <td class="fw-bold"><?= number_format($row['count']) ?></td>
                                            <td><?= $pct ?>%</td>
                                            <td>
                                                <div class="progress" style="height: 8px;">
                                                    <div class="progress-bar bg-info" role="progressbar" style="width: <?= $pct ?>%"></div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">لا توجد بيانات شركات تأمين مسجلة</td>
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
