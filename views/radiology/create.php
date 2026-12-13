<div class="container-fluid py-4" dir="rtl">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1 text-gray-800 fw-bold">
                <i class="bi bi-file-earmark-plus text-primary me-2"></i>طلب فحص أشعة جديد
            </h1>
            <p class="text-muted small mb-0">تسجيل طلب تصوير طبي في قسم الأشعة التشخيصية</p>
        </div>
        <a href="<?= BASE_URL ?>/radiology" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-right me-1"></i>العودة للقائمة
        </a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <form method="POST" action="<?= BASE_URL ?>/radiology/store">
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
                        <label class="form-label fw-bold">الطبيب المعالج / الطالب <span class="text-danger">*</span></label>
                        <select name="doctor_id" class="form-select" required>
                            <option value="">-- حدد الطبيب --</option>
                            <?php foreach ($doctors as $d): ?>
                                <option value="<?= $d['id'] ?>">
                                    د. <?= htmlspecialchars($d['first_name'] . ' ' . $d['last_name']) ?> (<?= htmlspecialchars($d['specialization'] ?? '') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">فحص الأشعة المطلوب <span class="text-danger">*</span></label>
                        <select name="test_id" class="form-select" required>
                            <option value="">-- حدد الفحص --</option>
                            <?php foreach ($tests as $t): ?>
                                <option value="<?= $t['id'] ?>">
                                    [<?= htmlspecialchars($t['modality']) ?>] <?= htmlspecialchars($t['name']) ?> - (<?= number_format((float)$t['price'], 2) ?> ر.س)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold">درجة الأولوية <span class="text-danger">*</span></label>
                        <select name="priority" class="form-select" required>
                            <option value="Routine">عادية (Routine)</option>
                            <option value="Urgent">عاجلة (Urgent)</option>
                            <option value="Stat">فورية طارئة (Stat)</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold">تاريخ الطلب <span class="text-danger">*</span></label>
                        <input type="date" name="requested_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-bold">دواعي الفحص السريرية والملاحظات (Clinical Indication)</label>
                        <textarea name="clinical_indication" class="form-control" rows="3" placeholder="اذكر سبب طلب الأشعة والأعراض السريرية المشاهدة..."></textarea>
                    </div>

                    <div class="col-12 text-end mt-4">
                        <button type="submit" class="btn btn-primary px-5 py-2">
                            <i class="bi bi-check2-circle me-1"></i>حفظ وإرسال الطلب
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
