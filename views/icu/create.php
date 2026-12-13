<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-danger text-white py-3">
                <h5 class="fw-bold mb-0"><i class="bi bi-hospital me-2"></i> دخول مريض جديد إلى العناية المركزة (ICU Admission)</h5>
            </div>
            <div class="card-body p-4">
                <form action="<?= BASE_URL ?>/icu/store" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::generate() ?>">

                    <div class="row g-3">
                        <!-- Patient Selection -->
                        <div class="col-md-12">
                            <label class="form-label fw-bold">المريض <span class="text-danger">*</span></label>
                            <select name="patient_id" class="form-select select2" required>
                                <option value="">-- اختر المريض --</option>
                                <?php foreach ($patients as $p): ?>
                                <option value="<?= $p['id'] ?>">
                                    <?= htmlspecialchars($p['first_name'] . ' ' . $p['last_name']) ?> (ملف: <?= htmlspecialchars($p['patient_number']) ?> - هاتف: <?= htmlspecialchars($p['phone'] ?? '—') ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Bed Selection -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold">السرير المتاح <span class="text-danger">*</span></label>
                            <select name="bed_id" class="form-select" required>
                                <option value="">-- اختر السرير --</option>
                                <?php foreach ($beds as $b): ?>
                                <option value="<?= $b['id'] ?>">
                                    سرير <?= htmlspecialchars($b['bed_number']) ?> - غرفة <?= htmlspecialchars($b['room_number']) ?> (نوع: <?= htmlspecialchars($b['room_type']) ?> - سعر اليوم: <?= $b['daily_rate'] ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Assigned Doctor -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold">طبيب العناية المركزة المشرف <span class="text-danger">*</span></label>
                            <select name="doctor_id" class="form-select" required>
                                <option value="">-- اختر الطبيب المعالج --</option>
                                <?php foreach ($doctors as $doc): ?>
                                <option value="<?= $doc['id'] ?>">
                                    د. <?= htmlspecialchars($doc['first_name'] . ' ' . $doc['last_name']) ?> (<?= htmlspecialchars($doc['specialization'] ?? 'العناية المركزة') ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Ventilator Status -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold">حالة التنفس الصناعي الأولية</label>
                            <select name="ventilator_status" class="form-select">
                                <option value="None">بدون جهاز تنفس (Room Air / Mask)</option>
                                <option value="Invasive">تنفس صناعي اختراقي (Intubated / ETT)</option>
                                <option value="Non-Invasive">تنفس غير اختراقي (NIV / BiPAP / CPAP)</option>
                                <option value="Weaning">مرحلة الفطام (Weaning)</option>
                            </select>
                        </div>

                        <!-- Initial Scores -->
                        <div class="col-md-3">
                            <label class="form-label fw-bold">مقياس SOFA المبدئي (0-24)</label>
                            <input type="number" name="sofa_initial" class="form-control" min="0" max="24" placeholder="اختياري">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-bold">مقياس APACHE II (0-71)</label>
                            <input type="number" name="apache2_initial" class="form-control" min="0" max="71" placeholder="اختياري">
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-top d-flex justify-content-between">
                        <a href="<?= BASE_URL ?>/icu" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-right me-1"></i> إلغاء ورجوع
                        </a>
                        <button type="submit" class="btn btn-danger px-4">
                            <i class="bi bi-check2-circle me-1"></i> تأكيد الدخول إلى العناية المركزة
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
