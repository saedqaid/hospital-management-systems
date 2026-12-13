<div class="container-fluid py-4" dir="rtl">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1 text-gray-800 fw-bold">
                <i class="bi bi-hospital text-primary me-2"></i>تسجيل تنويم مريض بالمستشفى
            </h1>
            <p class="text-muted small mb-0">تخصيص سرير شاغر ومتابعة الرعاية السريرية الداخلية</p>
        </div>
        <a href="<?= BASE_URL ?>/inpatient" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-right me-1"></i>العودة للقائمة
        </a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <form method="POST" action="<?= BASE_URL ?>/inpatient/store">
                <?= \App\Core\Csrf::tokenField() ?>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">اختر المريض <span class="text-danger">*</span></label>
                        <select name="patient_id" class="form-select" required>
                            <option value="">-- حدد المريض --</option>
                            <?php foreach ($patients as $p): ?>
                                <option value="<?= $p['id'] ?>" <?= $preselectedPatientId == $p['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($p['first_name'] . ' ' . $p['last_name']) ?> (<?= htmlspecialchars($p['patient_number']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">الطبيب المشرف على التنويم <span class="text-danger">*</span></label>
                        <select name="doctor_id" class="form-select" required>
                            <option value="">-- حدد الطبيب --</option>
                            <?php foreach ($doctors as $d): ?>
                                <option value="<?= $d['id'] ?>">
                                    د. <?= htmlspecialchars($d['first_name'] . ' ' . $d['last_name']) ?> (<?= htmlspecialchars($d['specialization'] ?? '') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-8">
                        <label class="form-label fw-bold">السرير الشاغر المطلوب تخصيصه <span class="text-danger">*</span></label>
                        <select name="bed_id" class="form-select" required>
                            <option value="">-- اختر من الأسرّة الشاغرة فقط --</option>
                            <?php foreach ($availableBeds as $b): ?>
                                <option value="<?= $b['id'] ?>">
                                    <?= htmlspecialchars($b['ward_name']) ?> - غرفة <?= htmlspecialchars($b['room_number']) ?> (<?= htmlspecialchars($b['room_type']) ?>) - سرير [<?= htmlspecialchars($b['bed_number']) ?>] - (<?= number_format((float)$b['daily_rate'], 2) ?> ر.س/يوم)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">يتم عرض الأسرّة الشاغرة المتاحة فقط، لمنع الحجز المزدوج لأي سرير مشغول.</small>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold">نوع الدخول</label>
                        <select name="admission_type" class="form-select">
                            <option value="Elective">تنويم مجدول / اختياري (Elective)</option>
                            <option value="Emergency">دخول طوارئ (Emergency)</option>
                            <option value="Transfer">تحويل من قسم آخر (Transfer)</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-bold">سبب التنويم والتشخيص المبدئي <span class="text-danger">*</span></label>
                        <textarea name="reason" class="form-control" rows="3" placeholder="أسباب الحاجة للتنويم، التشخيص الأولي، والفحوصات المطلوبة خلال الإقامة..." required></textarea>
                    </div>

                    <div class="col-12 text-end mt-4">
                        <button type="submit" class="btn btn-primary px-5 py-2">
                            <i class="bi bi-check2-circle me-1"></i>تأكيد التنويم وحجز السرير
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
