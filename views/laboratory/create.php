<div class="container-fluid py-2">
    <!-- Breadcrumb & Title -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/laboratory" class="text-decoration-none">المختبر</a></li>
                    <li class="breadcrumb-item active" aria-current="page">طلب فحص جديد</li>
                </ol>
            </nav>
            <h3 class="fw-bold mb-0"><i class="bi bi-file-earmark-plus text-primary me-2"></i>إنشاء طلب فحص مخبري</h3>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/laboratory" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-right me-1"></i> العودة لقائمة الفحوصات
            </a>
        </div>
    </div>

    <!-- Form Card -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3">
            <h6 class="mb-0 fw-bold"><i class="bi bi-clipboard2-pulse me-2"></i>معلومات الطلب الطبي</h6>
        </div>
        <div class="card-body p-4">
            <form action="<?= BASE_URL ?>/laboratory/store" method="POST" autocomplete="off">
                <?= \App\Core\Csrf::tokenField() ?>

                <div class="row g-3">
                    <!-- Patient Select -->
                    <div class="col-md-6">
                        <label for="patient_id" class="form-label fw-bold">المريض <span class="text-danger">*</span></label>
                        <select class="form-select <?= isset($errors['patient_id']) ? 'is-invalid' : '' ?>" id="patient_id" name="patient_id" required>
                            <option value="">-- اختر المريض --</option>
                            <?php foreach ($patients as $p): ?>
                                <option value="<?= (int)$p['id'] ?>" <?= (($old['patient_id'] ?? '') == $p['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($p['first_name'] . ' ' . $p['last_name']) ?> (الرقم الطبي: <?= htmlspecialchars($p['patient_number']) ?>) - هاتف: <?= htmlspecialchars($p['phone']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['patient_id'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['patient_id']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Doctor Select -->
                    <div class="col-md-6">
                        <label for="doctor_id" class="form-label fw-bold">الطبيب المعالج / المحيل <span class="text-danger">*</span></label>
                        <select class="form-select <?= isset($errors['doctor_id']) ? 'is-invalid' : '' ?>" id="doctor_id" name="doctor_id" required>
                            <option value="">-- اختر الطبيب --</option>
                            <?php foreach ($doctors as $d): ?>
                                <option value="<?= (int)$d['id'] ?>" <?= (($old['doctor_id'] ?? $currentDoctorId) == $d['id']) ? 'selected' : '' ?>>
                                    د. <?= htmlspecialchars($d['first_name'] . ' ' . $d['last_name']) ?> (<?= htmlspecialchars($d['specialization']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['doctor_id'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['doctor_id']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Test Select -->
                    <div class="col-md-6">
                        <label for="test_id" class="form-label fw-bold">نوع الفحص المخبري <span class="text-danger">*</span></label>
                        <select class="form-select <?= isset($errors['test_id']) ? 'is-invalid' : '' ?>" id="test_id" name="test_id" required>
                            <option value="">-- اختر الفحص --</option>
                            <?php 
                            $grouped = [];
                            foreach ($tests as $t) {
                                $cat = $t['category'] ?: 'أخرى';
                                $grouped[$cat][] = $t;
                            }
                            foreach ($grouped as $categoryName => $testList): 
                            ?>
                                <optgroup label="<?= htmlspecialchars($categoryName) ?>">
                                    <?php foreach ($testList as $t): ?>
                                        <option value="<?= (int)$t['id'] ?>" <?= (($old['test_id'] ?? '') == $t['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($t['name']) ?> (سعر الفحص: <?= number_format((float)$t['price'], 2) ?> ريال)
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['test_id'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['test_id']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Requested Date -->
                    <div class="col-md-3">
                        <label for="requested_date" class="form-label fw-bold">تاريخ الطلب <span class="text-danger">*</span></label>
                        <input type="date" class="form-control <?= isset($errors['requested_date']) ? 'is-invalid' : '' ?>" id="requested_date" name="requested_date" value="<?= htmlspecialchars($old['requested_date'] ?? date('Y-m-d')) ?>" required>
                        <?php if (isset($errors['requested_date'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['requested_date']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Priority -->
                    <div class="col-md-3">
                        <label for="priority" class="form-label fw-bold">درجة الأولوية <span class="text-danger">*</span></label>
                        <select class="form-select <?= isset($errors['priority']) ? 'is-invalid' : '' ?>" id="priority" name="priority" required>
                            <option value="Routine" <?= (($old['priority'] ?? 'Routine') === 'Routine') ? 'selected' : '' ?>>عادية (Routine)</option>
                            <option value="Urgent" <?= (($old['priority'] ?? '') === 'Urgent') ? 'selected' : '' ?>>عاجلة (Urgent)</option>
                            <option value="Stat" <?= (($old['priority'] ?? '') === 'Stat') ? 'selected' : '' ?>>طارئة وفورية (Stat)</option>
                        </select>
                        <?php if (isset($errors['priority'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['priority']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Clinical Notes -->
                    <div class="col-12">
                        <label for="clinical_notes" class="form-label fw-bold">الملاحظات السريرية / تشخيص الاشتباه والسبب الطبي</label>
                        <textarea class="form-control" id="clinical_notes" name="clinical_notes" rows="4" placeholder="اكتب الملاحظات الطبية أو الأعراض أو سبب طلب التحليل لمساعدة أخصائي المختبر..."><?= htmlspecialchars($old['clinical_notes'] ?? '') ?></textarea>
                    </div>
                </div>

                <hr class="my-4">

                <div class="d-flex justify-content-end gap-2">
                    <a href="<?= BASE_URL ?>/laboratory" class="btn btn-light px-4">إلغاء</a>
                    <button type="submit" class="btn btn-primary px-5">
                        <i class="bi bi-send-check me-1"></i> إرسال الطلب للمختبر
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
