<div class="row mb-4">
    <div class="col-md-3">
        <div class="card text-white bg-danger mb-3 shadow-sm">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title text-white-50 mb-1">وحدات الدم المتاحة</h6>
                    <h2 class="mb-0 fw-bold"><?= $totalUnits ?></h2>
                    <small>وحدات مفحوصة وصالحة</small>
                </div>
                <i class="bi bi-droplet-fill fs-1 opacity-50"></i>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-primary mb-3 shadow-sm">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title text-white-50 mb-1">إجمالي المتبرعين</h6>
                    <h2 class="mb-0 fw-bold"><?= $totalDonors ?></h2>
                    <small>متبرع مسجل بالنظام</small>
                </div>
                <i class="bi bi-people-fill fs-1 opacity-50"></i>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-warning text-dark mb-3 shadow-sm">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title text-dark-50 mb-1">وحدات محجوزة لمرضى</h6>
                    <h2 class="mb-0 fw-bold"><?= $activeReservations ?></h2>
                    <small>حجز سريري نشط</small>
                </div>
                <i class="bi bi-bookmark-check-fill fs-1 opacity-50"></i>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-success mb-3 shadow-sm">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title text-white-50 mb-1">عمليات النقل اليوم</h6>
                    <h2 class="mb-0 fw-bold"><?= $transfusionsToday ?></h2>
                    <small>تم تسريبها سريرياً</small>
                </div>
                <i class="bi bi-heart-pulse-fill fs-1 opacity-50"></i>
            </div>
        </div>
    </div>
</div>

<!-- Quick Navigation Bar -->
<div class="card shadow-sm mb-4 border-0">
    <div class="card-body p-2 d-flex gap-2 flex-wrap bg-light rounded">
        <a href="<?= BASE_URL ?>/blood-bank" class="btn btn-danger btn-sm"><i class="bi bi-speedometer2"></i> لوحة المراقبة</a>
        <a href="<?= BASE_URL ?>/blood-bank/donors" class="btn btn-outline-danger btn-sm"><i class="bi bi-person-plus"></i> إدارة المتبرعين والتبرع</a>
        <a href="<?= BASE_URL ?>/blood-bank/units" class="btn btn-outline-danger btn-sm"><i class="bi bi-shield-check"></i> المخزون وفحص الفيروسات</a>
        <a href="<?= BASE_URL ?>/blood-bank/crossmatch" class="btn btn-outline-danger btn-sm"><i class="bi bi-arrow-left-right"></i> فحص التوافق وحجز الوحدات</a>
        <a href="<?= BASE_URL ?>/blood-bank/transfusions" class="btn btn-outline-danger btn-sm"><i class="bi bi-activity"></i> تسريب الدم السريري ومراقبة الآثار</a>
    </div>
</div>

<div class="row">
    <!-- Blood Inventory Matrix -->
    <div class="col-lg-8 mb-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold text-danger"><i class="bi bi-grid-3x3-gap-fill me-2"></i> مصفوفة المخزون حسب فصائل الدم</h5>
                <a href="<?= BASE_URL ?>/blood-bank/units" class="btn btn-sm btn-outline-secondary">عرض التفاصيل الكاملة</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 text-center">
                        <thead class="table-light">
                            <tr>
                                <th>الفصيلة</th>
                                <th>متاح للصرف (Available)</th>
                                <th>في الحجر المخبري (Quarantined)</th>
                                <th>محجوز لمرضى (Reserved)</th>
                                <th>صُرف للأجنحة (Issued)</th>
                                <th>إجمالي الوحدات</th>
                                <th>الحالة</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($inventoryMatrix as $grp => $stats): ?>
                            <tr>
                                <td><span class="badge bg-danger fs-6 px-3 py-2"><?= $grp ?></span></td>
                                <td class="fw-bold text-success fs-6"><?= $stats['Available'] ?></td>
                                <td class="text-warning fw-bold"><?= $stats['Quarantined'] ?></td>
                                <td class="text-primary fw-bold"><?= $stats['Reserved'] ?></td>
                                <td class="text-muted"><?= $stats['Issued'] ?></td>
                                <td class="fw-bold"><?= $stats['Total'] ?></td>
                                <td>
                                    <?php if ($stats['Available'] == 0): ?>
                                        <span class="badge bg-danger">معدوم (Out)</span>
                                    <?php elseif ($stats['Available'] < 3): ?>
                                        <span class="badge bg-warning text-dark">منخفض (Low)</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">آمن (Normal)</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Expiring Units & Alerts -->
    <div class="col-lg-4 mb-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold text-warning"><i class="bi bi-exclamation-triangle-fill me-2"></i> تنبيهات الصلاحية (خلال 7 أيام)</h5>
            </div>
            <div class="card-body">
                <?php if (empty($expiringUnits)): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-shield-check text-success fs-1 d-block mb-2"></i>
                        لا توجد وحدات تقترب من انتهاء الصلاحية حالياً. المخزون آمن.
                    </div>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($expiringUnits as $u): ?>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <div>
                                <span class="badge bg-danger"><?= htmlspecialchars($u['blood_group']) ?></span>
                                <strong class="ms-1"><?= htmlspecialchars($u['unit_number']) ?></strong>
                                <div class="small text-muted"><?= htmlspecialchars($u['component_type']) ?> — موقع: <?= htmlspecialchars($u['storage_location']) ?></div>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-warning text-dark"><?= date('Y-m-d', strtotime($u['expiry_date'])) ?></span>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Recent Bedside Transfusions -->
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-bold text-primary"><i class="bi bi-clock-history me-2"></i> أحدث عمليات نقل الدم السريري</h5>
        <a href="<?= BASE_URL ?>/blood-bank/transfusions" class="btn btn-sm btn-outline-primary">متابعة كافة العمليات</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>المريض</th>
                        <th>وحدة الدم</th>
                        <th>الفصيلة / النوع</th>
                        <th>وقت البدء</th>
                        <th>الحالة السريرية</th>
                        <th>الإجراء</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentTransfusions)): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">لا توجد عمليات تسريب مسجلة بعد.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentTransfusions as $t): ?>
                        <tr>
                            <td>#<?= $t['id'] ?></td>
                            <td>
                                <strong><?= htmlspecialchars($t['patient_first'] . ' ' . $t['patient_last']) ?></strong>
                                <div class="small text-muted"><?= htmlspecialchars($t['patient_number']) ?></div>
                            </td>
                            <td><code><?= htmlspecialchars($t['unit_number']) ?></code></td>
                            <td>
                                <span class="badge bg-danger"><?= htmlspecialchars($t['blood_group']) ?></span>
                                <span class="badge bg-secondary"><?= htmlspecialchars($t['component_type']) ?></span>
                            </td>
                            <td><?= date('Y-m-d H:i', strtotime($t['started_at'])) ?></td>
                            <td>
                                <?php if ($t['status'] === 'In_Progress'): ?>
                                    <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split"></i> جاري التسريب</span>
                                <?php elseif ($t['status'] === 'Completed'): ?>
                                    <span class="badge bg-success"><i class="bi bi-check-circle"></i> اكتمل بنجاح</span>
                                <?php else: ?>
                                    <span class="badge bg-danger"><i class="bi bi-exclamation-octagon"></i> أوقف لتفاعل عكسي</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?= BASE_URL ?>/blood-bank/transfusions" class="btn btn-sm btn-outline-info">
                                    <i class="bi bi-eye"></i> مراقبة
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
