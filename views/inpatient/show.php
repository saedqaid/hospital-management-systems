<div class="container-fluid py-4" dir="rtl">
    <div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/inpatient" class="text-decoration-none">التنويم</a></li>
                    <li class="breadcrumb-item active" aria-current="page">ملف إقامة #<?= htmlspecialchars($admission['admission_number']) ?></li>
                </ol>
            </nav>
            <h1 class="h3 mb-0 text-gray-800 fw-bold">
                <i class="bi bi-hospital text-primary me-2"></i>ملف رعاية المريض المنوم: <?= htmlspecialchars($admission['patient_first_name'] . ' ' . $admission['patient_last_name']) ?>
            </h1>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-outline-dark">
                <i class="bi bi-printer me-1"></i>طباعة ملف الإقامة
            </button>
            <a href="<?= BASE_URL ?>/inpatient" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-right me-1"></i>العودة للقائمة
            </a>
        </div>
    </div>

    <!-- Patient & Room Banner -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="row g-3 align-items-center">
                <div class="col-md-3 border-end">
                    <span class="text-muted small d-block">المريض ورقم الملف:</span>
                    <h5 class="fw-bold mb-1 text-dark"><?= htmlspecialchars($admission['patient_first_name'] . ' ' . $admission['patient_last_name']) ?></h5>
                    <span class="badge bg-light text-dark border font-monospace"><?= htmlspecialchars($admission['patient_number']) ?></span>
                </div>
                <div class="col-md-3 border-end">
                    <span class="text-muted small d-block">موقع السرير المحجوز:</span>
                    <h6 class="fw-bold mb-0 text-primary"><?= htmlspecialchars($admission['ward_name']) ?></h6>
                    <small class="text-muted">غرفة <?= htmlspecialchars($admission['room_number']) ?> (<?= htmlspecialchars($admission['room_type']) ?>) - سرير <strong><?= htmlspecialchars($admission['bed_number']) ?></strong></small>
                </div>
                <div class="col-md-3 border-end">
                    <span class="text-muted small d-block">الطبيب المشرف:</span>
                    <h6 class="fw-bold mb-0 text-dark">د. <?= htmlspecialchars($admission['doctor_name']) ?></h6>
                    <small class="text-muted"><?= htmlspecialchars($admission['doctor_specialization'] ?? 'عام') ?></small>
                </div>
                <div class="col-md-3 text-md-end">
                    <span class="text-muted small d-block">الحالة:</span>
                    <span class="badge bg-<?= $admission['status'] === 'Admitted' ? 'primary' : 'secondary' ?> fs-6 px-3 py-2">
                        <?= $admission['status'] === 'Admitted' ? 'منوم حالياً' : 'تم الخروج' ?>
                    </span>
                    <small class="d-block text-muted mt-1">تاريخ الدخول: <?= htmlspecialchars(date('Y-m-d H:i', strtotime($admission['admission_date']))) ?></small>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Nursing Notes Section -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold text-dark">
                        <i class="bi bi-journal-medical text-primary me-2"></i>الملاحظات التمريضية وسجل المتابعة (Nursing Notes)
                    </h6>
                </div>
                <div class="card-body">
                    <?php if ($admission['status'] === 'Admitted'): ?>
                        <form method="POST" action="<?= BASE_URL ?>/inpatient/<?= $admission['id'] ?>/note" class="mb-4 d-print-none">
                            <?= \App\Core\Csrf::tokenField() ?>
                            <div class="input-group mb-2">
                                <select name="note_type" class="form-select" style="max-width: 150px;">
                                    <option value="General">عامة</option>
                                    <option value="Shift-Handover">تسليم وردية</option>
                                    <option value="Progress">تطور الحالة</option>
                                    <option value="Incident">طارئ / حادث</option>
                                </select>
                                <input type="text" name="content" class="form-control" placeholder="أدخل الملاحظة التمريضية..." required>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-send"></i> حفظ
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>

                    <?php if (!empty($nursingNotes)): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($nursingNotes as $nn): ?>
                                <div class="list-group-item px-0 py-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="badge bg-secondary-subtle text-dark border"><?= htmlspecialchars($nn['note_type']) ?></span>
                                        <small class="text-muted"><?= htmlspecialchars(date('Y-m-d H:i', strtotime($nn['created_at']))) ?></small>
                                    </div>
                                    <p class="mb-1 text-dark"><?= nl2br(htmlspecialchars($nn['content'])) ?></p>
                                    <small class="text-muted">الممرض/ـة: <strong><?= htmlspecialchars($nn['nurse_name']) ?></strong></small>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4 text-muted">
                            <i class="bi bi-chat-left-text fs-2 d-block mb-1 text-secondary opacity-50"></i>
                            <p class="small mb-0">لا توجد ملاحظات تمريضية مسجلة حتى الآن.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Medication Administration Record (MAR) & Discharge -->
        <div class="col-lg-6">
            <!-- MAR Card -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold text-dark">
                        <i class="bi bi-capsule text-success me-2"></i>سجل إعطاء الأدوية للمريض (MAR)
                    </h6>
                </div>
                <div class="card-body">
                    <?php if ($admission['status'] === 'Admitted'): ?>
                        <form method="POST" action="<?= BASE_URL ?>/inpatient/<?= $admission['id'] ?>/medication" class="mb-4 d-print-none p-3 bg-light rounded border">
                            <?= \App\Core\Csrf::tokenField() ?>
                            <h6 class="small fw-bold mb-2">توثيق إعطاء جرعة دوائية:</h6>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <select name="medicine_id" class="form-select form-select-sm" required>
                                        <option value="">-- اختر الدواء --</option>
                                        <?php foreach ($medicines as $m): ?>
                                            <option value="<?= $m['id'] ?>">
                                                <?= htmlspecialchars($m['brand_name'] ?? $m['generic_name']) ?> (<?= htmlspecialchars($m['strength'] ?? '') ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <input type="text" name="dose_given" class="form-control form-control-sm" placeholder="الجرعة (مثال: 500mg)" required>
                                </div>
                                <div class="col-md-3">
                                    <select name="route" class="form-select form-select-sm">
                                        <option value="Oral">فموي (Oral)</option>
                                        <option value="IV">وريدي (IV)</option>
                                        <option value="IM">عضلي (IM)</option>
                                        <option value="SC">تحت الجلد (SC)</option>
                                        <option value="Inhalation">استنشاق</option>
                                    </select>
                                </div>
                                <div class="col-12 text-end mt-2">
                                    <button type="submit" class="btn btn-sm btn-success px-4">
                                        <i class="bi bi-check2 me-1"></i>توثيق الإعطاء
                                    </button>
                                </div>
                            </div>
                        </form>
                    <?php endif; ?>

                    <?php if (!empty($medAdmins)): ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>وقت الإعطاء</th>
                                        <th>الدواء</th>
                                        <th>الجرعة / الطريقة</th>
                                        <th>بواسطة</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($medAdmins as $ma): ?>
                                        <tr>
                                            <td><?= htmlspecialchars(date('m/d H:i', strtotime($ma['administered_at']))) ?></td>
                                            <td class="fw-bold"><?= htmlspecialchars($ma['brand_name'] ?? $ma['generic_name']) ?></td>
                                            <td><?= htmlspecialchars($ma['dose_given']) ?> (<?= htmlspecialchars($ma['route']) ?>)</td>
                                            <td class="small text-muted"><?= htmlspecialchars($ma['nurse_name'] ?? 'طاقم التمريض') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4 text-muted">
                            <i class="bi bi-capsule fs-2 d-block mb-1 text-secondary opacity-50"></i>
                            <p class="small mb-0">لم يتم توثيق أي جرعات دوائية بعد.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Discharge Action Card -->
            <?php if ($admission['status'] === 'Admitted' && \App\Core\Auth::hasRole(['admin', 'doctor'])): ?>
                <div class="card border-0 shadow-sm d-print-none border-top border-4 border-danger">
                    <div class="card-header bg-white py-3">
                        <h6 class="mb-0 fw-bold text-danger">
                            <i class="bi bi-box-arrow-left me-2"></i>خروج المريض وإخلاء السرير (Discharge)
                        </h6>
                    </div>
                    <div class="card-body p-4">
                        <form method="POST" action="<?= BASE_URL ?>/inpatient/<?= $admission['id'] ?>/discharge">
                            <?= \App\Core\Csrf::tokenField() ?>

                            <div class="mb-3">
                                <label class="form-label small fw-bold">حالة المريض عند الخروج <span class="text-danger">*</span></label>
                                <select name="discharge_condition" class="form-select form-select-sm" required>
                                    <option value="Recovered">شُفي تماماً (Recovered)</option>
                                    <option value="Improved">تحسنت حالته (Improved)</option>
                                    <option value="Transferred">تحويل لمستشفى آخر (Transferred)</option>
                                    <option value="AMA">خروج ضد النصح الطبي (AMA)</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-bold">ملخص تقرير الخروج والتوصيات (Discharge Summary) <span class="text-danger">*</span></label>
                                <textarea name="discharge_summary" class="form-control" rows="3" placeholder="ملخص الإقامة، نتائج العلاج، الخطة الدوائية المنزلية..." required></textarea>
                            </div>

                            <div class="text-end">
                                <button type="submit" class="btn btn-danger px-4" onclick="return confirm('هل تؤكد إنهاء إقامة المريض وإخلاء السرير في النظام؟');">
                                    <i class="bi bi-door-open me-1"></i>تأكيد إجراء الخروج وإخلاء السرير
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
