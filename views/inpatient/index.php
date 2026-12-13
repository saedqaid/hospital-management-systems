<div class="container-fluid py-4" dir="rtl">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h1 class="h3 mb-1 text-gray-800 fw-bold">
                <i class="bi bi-hospital text-primary me-2"></i>إدارة التنويم والأجنحة والأسرة
            </h1>
            <p class="text-muted small mb-0">متابعة إشغال الأسرّة، المرضى المنومين، والرعاية التمريضية</p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/inpatient/create" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i>تنويم مريض جديد
            </a>
        </div>
    </div>

    <!-- Bed Occupancy Real-Time Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 border-start border-4 border-primary">
                <span class="text-muted small">إجمالي السعة السريرية</span>
                <h3 class="fw-bold mb-0 text-primary"><?= (int)($bedStats['total_beds'] ?? 0) ?></h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 border-start border-4 border-danger">
                <span class="text-muted small">الأسرة المشغولة حالياً</span>
                <h3 class="fw-bold mb-0 text-danger"><?= (int)($bedStats['occupied_beds'] ?? 0) ?></h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 border-start border-4 border-success">
                <span class="text-muted small">الأسرة المتاحة للاستقبال</span>
                <h3 class="fw-bold mb-0 text-success"><?= (int)($bedStats['available_beds'] ?? 0) ?></h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 border-start border-4 border-warning">
                <span class="text-muted small">أسرة قيد الصيانة / التعقيم</span>
                <h3 class="fw-bold mb-0 text-warning"><?= (int)($bedStats['maintenance_beds'] ?? 0) ?></h3>
            </div>
        </div>
    </div>

    <!-- Inpatient Admissions Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0 fw-bold text-dark"><i class="bi bi-person-wheelchair text-primary me-2"></i>سجلات المرضى المنومين</h5>
        </div>
        <div class="card-body p-0">
            <?php if (!empty($admissions)): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>رقم التنويم</th>
                                <th>تاريخ الدخول</th>
                                <th>المريض</th>
                                <th>الجناح / الغرفة / السرير</th>
                                <th>الطبيب المشرف</th>
                                <th>سبب الدخول</th>
                                <th class="text-center">الحالة</th>
                                <th class="text-center">الإجراء</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($admissions as $adm): ?>
                                <tr>
                                    <td class="font-monospace fw-bold"><?= htmlspecialchars($adm['admission_number']) ?></td>
                                    <td><?= htmlspecialchars(date('Y-m-d H:i', strtotime($adm['admission_date']))) ?></td>
                                    <td>
                                        <div class="fw-bold"><?= htmlspecialchars($adm['patient_first_name'] . ' ' . $adm['patient_last_name']) ?></div>
                                        <small class="text-muted font-monospace"><?= htmlspecialchars($adm['patient_number']) ?></small>
                                    </td>
                                    <td>
                                        <span class="fw-semibold text-primary"><?= htmlspecialchars($adm['ward_name']) ?></span><br>
                                        <small class="text-muted">غرفة <?= htmlspecialchars($adm['room_number']) ?> (<?= htmlspecialchars($adm['room_type']) ?>) - سرير <strong><?= htmlspecialchars($adm['bed_number']) ?></strong></small>
                                    </td>
                                    <td>د. <?= htmlspecialchars($adm['doctor_name']) ?></td>
                                    <td><?= htmlspecialchars($adm['reason']) ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-<?= $adm['status'] === 'Admitted' ? 'primary' : 'secondary' ?> px-3 py-1">
                                            <?= $adm['status'] === 'Admitted' ? 'منوم حالياً' : 'تم الخروج' ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <a href="<?= BASE_URL ?>/inpatient/<?= $adm['id'] ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-clipboard2-pulse me-1"></i>ملف الرعاية
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-hospital fs-1 d-block mb-2 text-secondary opacity-50"></i>
                    <h5>لا يوجد مرضى منومين في هذا التصنيف حالياً</h5>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
