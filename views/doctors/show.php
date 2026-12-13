<div class="d-flex justify-content-between align-items-center mb-4">
    <h4><i class="bi bi-person-badge"></i> ملف الطبيب</h4>
    <div>
        <a href="<?= BASE_URL ?>/doctors/<?= $doctor['id'] ?>/edit" class="btn btn-warning"><i class="bi bi-pencil"></i> تعديل</a>
        <a href="<?= BASE_URL ?>/doctors" class="btn btn-secondary">رجوع</a>
    </div>
</div>
<div class="row g-4">
    <div class="col-md-4">
        <div class="card"><div class="card-body text-center">
            <i class="bi bi-person-circle" style="font-size:4rem;color:#0d6efd"></i>
            <h5 class="mt-2"><?= htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']) ?></h5>
            <p class="text-muted"><?= htmlspecialchars($doctor['specialization']) ?></p>
            <span class="badge bg-info"><?= htmlspecialchars($doctor['department_name'] ?? 'بدون قسم') ?></span>
        </div></div>
        <div class="card mt-3"><div class="card-body">
            <h6>معلومات التواصل</h6>
            <p><i class="bi bi-envelope"></i> <?= htmlspecialchars($doctor['email']) ?></p>
            <p><i class="bi bi-telephone"></i> <?= htmlspecialchars($doctor['user_phone'] ?? '-') ?></p>
            <p><i class="bi bi-door-open"></i> غرفة: <?= htmlspecialchars($doctor['room_number'] ?? '-') ?></p>
        </div></div>
    </div>
    <div class="col-md-8">
        <div class="card mb-3"><div class="card-body">
            <h6>التفاصيل المهنية</h6>
            <div class="row">
                <div class="col-6"><strong>الترخيص:</strong> <?= htmlspecialchars($doctor['license_number'] ?? '-') ?></div>
                <div class="col-6"><strong>المؤهل:</strong> <?= htmlspecialchars($doctor['qualification'] ?? '-') ?></div>
                <div class="col-6"><strong>الخبرة:</strong> <?= $doctor['years_experience'] ?? 0 ?> سنة</div>
                <div class="col-6"><strong>رسوم الاستشارة:</strong> <?= number_format($doctor['consultation_fee'], 2) ?> ر.س</div>
                <div class="col-6"><strong>الأيام:</strong> <?= htmlspecialchars($doctor['available_days'] ?? '-') ?></div>
                <div class="col-6"><strong>الدوام:</strong> <?= $doctor['available_from'] ?? '-' ?> - <?= $doctor['available_to'] ?? '-' ?></div>
            </div>
        </div></div>
        <div class="card"><div class="card-body">
            <h6>المواعيد الأخيرة</h6>
            <table class="table table-sm">
                <thead><tr><th>المريض</th><th>التاريخ</th><th>الوقت</th><th>الحالة</th></tr></thead>
                <tbody>
                <?php if (empty($appointments)): ?>
                    <tr><td colspan="4" class="text-center text-muted">لا توجد مواعيد</td></tr>
                <?php else: foreach ($appointments as $apt): ?>
                    <tr>
                        <td><?= htmlspecialchars($apt['patient_first'] . ' ' . $apt['patient_last']) ?></td>
                        <td><?= $apt['appointment_date'] ?></td>
                        <td><?= $apt['appointment_time'] ?></td>
                        <td><span class="badge bg-<?= $apt['status'] === 'Completed' ? 'success' : ($apt['status'] === 'Cancelled' ? 'danger' : 'info') ?>"><?= $apt['status'] ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div></div>
    </div>
</div>
