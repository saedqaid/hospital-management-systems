<div class="container-fluid py-4" dir="rtl">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h1 class="h3 mb-1 text-gray-800 fw-bold">
                <i class="bi bi-radioactive text-primary me-2"></i>قسم الفحوصات الإشعاعية والتصوير الطبي
            </h1>
            <p class="text-muted small mb-0">متابعة طلبات التصوير بالأشعة، الرنين المغناطيسي، المقطعي، والسونار</p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/radiology/create" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i>طلب فحص أشعة جديد
            </a>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 border-start border-4 border-primary">
                <span class="text-muted small">إجمالي الطلبات</span>
                <h3 class="fw-bold mb-0 text-primary"><?= (int)($counts['total'] ?? 0) ?></h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 border-start border-4 border-warning">
                <span class="text-muted small">بانتظار الإجراء (Ordered)</span>
                <h3 class="fw-bold mb-0 text-warning"><?= (int)($counts['ordered_count'] ?? 0) ?></h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 border-start border-4 border-info">
                <span class="text-muted small">تم التصوير (Performed)</span>
                <h3 class="fw-bold mb-0 text-info"><?= (int)($counts['performed_count'] ?? 0) ?></h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 border-start border-4 border-success">
                <span class="text-muted small">تم كتابة التقرير (Reported)</span>
                <h3 class="fw-bold mb-0 text-success"><?= (int)($counts['completed_count'] ?? 0) ?></h3>
            </div>
        </div>
    </div>

    <!-- Requests Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0 fw-bold text-dark"><i class="bi bi-list-ul text-primary me-2"></i>طلبات الأشعة والفحوصات</h5>
        </div>
        <div class="card-body p-0">
            <?php if (!empty($requests)): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th># الطلب</th>
                                <th>تاريخ الطلب</th>
                                <th>المريض</th>
                                <th>الفحص المطلوب</th>
                                <th>نوع الجهاز (Modality)</th>
                                <th>الطبيب المحيل</th>
                                <th class="text-center">الأولوية</th>
                                <th class="text-center">الحالة</th>
                                <th class="text-center">الإجراء</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requests as $r): ?>
                                <tr>
                                    <td class="font-monospace fw-bold">#<?= $r['id'] ?></td>
                                    <td><?= htmlspecialchars($r['requested_date']) ?></td>
                                    <td>
                                        <div class="fw-bold"><?= htmlspecialchars($r['patient_name']) ?></div>
                                        <small class="text-muted font-monospace"><?= htmlspecialchars($r['patient_number']) ?></small>
                                    </td>
                                    <td class="fw-semibold text-primary"><?= htmlspecialchars($r['test_name']) ?></td>
                                    <td><span class="badge bg-secondary-subtle text-dark border"><?= htmlspecialchars($r['modality']) ?></span></td>
                                    <td>د. <?= htmlspecialchars($r['doctor_name']) ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-<?= $r['priority'] === 'Stat' ? 'danger' : ($r['priority'] === 'Urgent' ? 'warning text-dark' : 'secondary-subtle text-secondary') ?>">
                                            <?= htmlspecialchars($r['priority']) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <?php
                                        $badgeColor = match($r['status']) {
                                            'Ordered' => 'warning text-dark',
                                            'Performed' => 'info text-dark',
                                            'Reported', 'Verified' => 'success',
                                            default => 'secondary'
                                        };
                                        ?>
                                        <span class="badge bg-<?= $badgeColor ?> px-3 py-1">
                                            <?= htmlspecialchars($r['status']) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <a href="<?= BASE_URL ?>/radiology/<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-eye me-1"></i>معاينة وتقرير
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-radioactive fs-1 d-block mb-2 text-secondary opacity-50"></i>
                    <h5>لا توجد طلبات أشعة مسجلة حالياً</h5>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
