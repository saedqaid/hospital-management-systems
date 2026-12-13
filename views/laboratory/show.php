<div class="container-fluid py-2">
    <!-- Breadcrumb & Top Bar -->
    <div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/laboratory" class="text-decoration-none">المختبر</a></li>
                    <li class="breadcrumb-item active" aria-current="page">تفاصيل طلب الفحص #<?= (int)$request['id'] ?></li>
                </ol>
            </nav>
            <h3 class="fw-bold mb-0">
                <i class="bi bi-file-earmark-medical text-primary me-2"></i>تقرير الفحص المخبري #<?= (int)$request['id'] ?>
            </h3>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <?php if ($request['status'] === 'Pending'): ?>
                <a href="<?= BASE_URL ?>/laboratory/<?= (int)$request['id'] ?>/collect" class="btn btn-warning text-dark">
                    <i class="bi bi-droplet-half me-1"></i> سحب / استلام العينة
                </a>
            <?php endif; ?>
            <?php if ($request['status'] === 'Completed'): ?>
                <a href="<?= BASE_URL ?>/laboratory/<?= (int)$request['id'] ?>/verify" class="btn btn-success" onclick="return confirm('هل أنت متأكد من اعتماد وتدقيق النتيجة المخبرية رسمياً؟');">
                    <i class="bi bi-shield-check me-1"></i> اعتماد النتيجة نهائياً
                </a>
            <?php endif; ?>
            <button onclick="window.print()" class="btn btn-outline-dark">
                <i class="bi bi-printer me-1"></i> طباعة التقرير
            </button>
            <a href="<?= BASE_URL ?>/laboratory" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-right me-1"></i> العودة للقائمة
            </a>
        </div>
    </div>


    <!-- Printable Header (Visible only on print) -->
    <div class="d-none d-print-block text-center border-bottom pb-3 mb-4">
        <h2 class="fw-bold mb-1"><?= APP_NAME_AR ?></h2>
        <h5 class="text-muted mb-1"><?= APP_NAME ?> - قسم المختبر والتحاليل الطبية</h5>
        <p class="small text-muted mb-0">تقرير نتائج التحاليل المخبرية | رقم التقرير: LAB-<?= str_pad($request['id'], 6, '0', STR_PAD_LEFT) ?></p>
    </div>

    <div class="row g-4">
        <!-- Left / Top Column: Request & Patient Info -->
        <div class="col-lg-5">
            <!-- Patient Card -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-person-fill text-primary me-2"></i>بيانات المريض</h6>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td class="text-muted" style="width: 35%;">اسم المريض:</td>
                            <td class="fw-bold text-dark fs-6"><?= htmlspecialchars($request['patient_first_name'] . ' ' . $request['patient_last_name']) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">الرقم الطبي:</td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($request['patient_number']) ?></span></td>
                        </tr>
                        <tr>
                            <td class="text-muted">الجنس:</td>
                            <td><?= $request['patient_gender'] === 'Male' ? 'ذكر' : ($request['patient_gender'] === 'Female' ? 'أنثى' : 'غير محدد') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">تاريخ الميلاد:</td>
                            <td><?= htmlspecialchars($request['patient_dob'] ?? 'غير مسجل') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">فصيلة الدم:</td>
                            <td><span class="badge bg-danger-subtle text-danger"><?= htmlspecialchars($request['patient_blood_type'] ?? 'Unknown') ?></span></td>
                        </tr>
                        <tr>
                            <td class="text-muted">رقم الهاتف:</td>
                            <td dir="ltr" class="text-end"><?= htmlspecialchars($request['patient_phone']) ?></td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Doctor & Test Meta Card -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-info-circle text-primary me-2"></i>بيانات الفحص والطبيب</h6>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td class="text-muted" style="width: 35%;">الطبيب المحيل:</td>
                            <td class="fw-bold">د. <?= htmlspecialchars($request['doctor_first_name'] . ' ' . $request['doctor_last_name']) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">التخصص:</td>
                            <td><?= htmlspecialchars($request['doctor_specialization']) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">تاريخ الطلب:</td>
                            <td><?= htmlspecialchars(date('d/m/Y', strtotime($request['requested_date']))) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">درجة الأولوية:</td>
                            <td>
                                <?php if ($request['priority'] === 'Stat'): ?>
                                    <span class="badge bg-danger">طارئة وفورية (Stat)</span>
                                <?php elseif ($request['priority'] === 'Urgent'): ?>
                                    <span class="badge bg-warning text-dark">عاجلة (Urgent)</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary-subtle text-secondary">عادية (Routine)</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">حالة الفحص:</td>
                            <td>
                                <?php if ($request['status'] === 'Completed'): ?>
                                    <span class="badge bg-success">مكتمل ومُعتمد</span>
                                <?php elseif ($request['status'] === 'In-Progress'): ?>
                                    <span class="badge bg-info text-dark">قيد التحليل المخبري</span>
                                <?php elseif ($request['status'] === 'Cancelled'): ?>
                                    <span class="badge bg-secondary">ملغي</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">قيد الانتظار</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Clinical Notes Card -->
            <?php if (!empty($request['clinical_notes'])): ?>
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white py-3">
                        <h6 class="mb-0 fw-bold"><i class="bi bi-chat-left-text text-primary me-2"></i>الملاحظات السريرية من الطبيب</h6>
                    </div>
                    <div class="card-body">
                        <p class="mb-0 text-muted" style="white-space: pre-wrap;"><?= htmlspecialchars($request['clinical_notes']) ?></p>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Right / Bottom Column: Test Details & Results -->
        <div class="col-lg-7">
            <!-- Test Parameters Card -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-eyedropper text-primary me-2"></i>معلومات الفحص المطلوب</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-7">
                            <span class="text-muted small d-block">اسم الفحص</span>
                            <h5 class="fw-bold text-dark mb-0"><?= htmlspecialchars($request['test_name']) ?></h5>
                            <span class="badge bg-light text-secondary border mt-1"><?= htmlspecialchars($request['test_category'] ?? 'فحوصات عامة') ?></span>
                        </div>
                        <div class="col-md-5 text-md-end">
                            <span class="text-muted small d-block">تكلفة الفحص</span>
                            <h5 class="fw-bold text-success mb-0"><?= number_format((float)$request['test_price'], 2) ?> ريال</h5>
                        </div>
                        <div class="col-md-6 border-top pt-2">
                            <span class="text-muted small d-block">المعدل الطبيعي القياسي (Normal Range)</span>
                            <span class="fw-bold"><?= htmlspecialchars($request['test_normal_range'] ?? 'غير محدد') ?></span>
                        </div>
                        <div class="col-md-6 border-top pt-2">
                            <span class="text-muted small d-block">وحدة القياس القياسية</span>
                            <span class="fw-bold"><?= htmlspecialchars($request['test_unit'] ?? '-') ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Existing Result View Card -->
            <?php if (!empty($request['result_id'])): ?>
                <div class="card shadow-sm border-0 mb-4 border-top border-4 <?= !empty($request['is_abnormal']) ? 'border-danger' : 'border-success' ?>">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-bold">
                            <i class="bi bi-file-earmark-check text-success me-2"></i>النتيجة المخبرية المعتمدة
                        </h6>
                        <?php if (!empty($request['is_abnormal'])): ?>
                            <span class="badge bg-danger fs-6"><i class="bi bi-exclamation-triangle-fill me-1"></i>غير طبيعية (Abnormal)</span>
                        <?php else: ?>
                            <span class="badge bg-success fs-6"><i class="bi bi-check-circle-fill me-1"></i>ضمن المعدل الطبيعي (Normal)</span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body p-4">
                        <div class="p-3 rounded bg-light mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="text-muted small d-block">القيمة المسجلة للفحص:</span>
                                    <h2 class="fw-bold mb-0 <?= !empty($request['is_abnormal']) ? 'text-danger' : 'text-success' ?>">
                                        <?= htmlspecialchars($request['result_value']) ?>
                                        <small class="fs-5 text-muted"><?= htmlspecialchars($request['result_unit'] ?? '') ?></small>
                                    </h2>
                                </div>
                                <div class="text-end">
                                    <span class="text-muted small d-block">المعدل المرجعي:</span>
                                    <span class="fw-bold fs-6 text-dark"><?= htmlspecialchars($request['test_normal_range'] ?? '-') ?></span>
                                </div>
                            </div>
                        </div>

                        <?php if (!empty($request['technician_notes'])): ?>
                            <div class="mb-3">
                                <label class="fw-bold small text-muted">ملاحظات أخصائي المختبر السريرية:</label>
                                <div class="p-3 bg-white border rounded">
                                    <?= nl2br(htmlspecialchars($request['technician_notes'])) ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="row pt-3 border-top text-muted small">
                            <div class="col-sm-6">
                                <span>أخصائي المختبر: </span>
                                <strong><?= htmlspecialchars(($request['tech_first_name'] ?? '') . ' ' . ($request['tech_last_name'] ?? 'طاقم المختبر')) ?></strong>
                            </div>
                            <div class="col-sm-6 text-sm-end">
                                <span>تاريخ ووقت الاعتماد: </span>
                                <strong><?= htmlspecialchars(date('d/m/Y H:i', strtotime($request['reported_at']))) ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Result Entry / Edit Form for Lab Staff & Admin -->
            <?php if (\App\Core\Auth::hasRole(['admin', 'lab_staff'])): ?>
                <div class="card shadow-sm border-0 d-print-none">
                    <div class="card-header bg-white py-3">
                        <h6 class="mb-0 fw-bold">
                            <i class="bi bi-pencil-square text-primary me-2"></i>
                            <?= !empty($request['result_id']) ? 'تعديل أو إعادة تقييم النتيجة' : 'إدخال نتيجة الفحص المخبري' ?>
                        </h6>
                    </div>
                    <div class="card-body p-4">
                        <form action="<?= BASE_URL ?>/laboratory/<?= (int)$request['id'] ?>/result" method="POST">
                            <?= \App\Core\Csrf::tokenField() ?>

                            <div class="row g-3">
                                <!-- Result Value -->
                                <div class="col-md-7">
                                    <label for="result_value" class="form-label fw-bold">قيمة النتيجة <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-lg <?= isset($errors['result_value']) ? 'is-invalid' : '' ?>" id="result_value" name="result_value" value="<?= htmlspecialchars($request['result_value'] ?? '') ?>" placeholder="مثال: 12.5 أو Positive أو 95" required>
                                    <?php if (isset($errors['result_value'])): ?>
                                        <div class="invalid-feedback"><?= htmlspecialchars($errors['result_value']) ?></div>
                                    <?php endif; ?>
                                </div>

                                <!-- Result Unit -->
                                <div class="col-md-5">
                                    <label for="result_unit" class="form-label fw-bold">وحدة القياس</label>
                                    <input type="text" class="form-control form-control-lg" id="result_unit" name="result_unit" value="<?= htmlspecialchars($request['result_unit'] ?? $request['test_unit'] ?? '') ?>" placeholder="mg/dL, g/L, mmol/L...">
                                </div>

                                <!-- Is Abnormal Checkbox -->
                                <div class="col-12">
                                    <div class="form-check form-switch p-2 bg-light rounded border">
                                        <input class="form-check-input ms-0 me-3" type="checkbox" role="switch" id="is_abnormal" name="is_abnormal" value="1" <?= (!empty($request['is_abnormal'])) ? 'checked' : '' ?>>
                                        <label class="form-check-label fw-bold text-danger" for="is_abnormal">
                                            <i class="bi bi-exclamation-triangle-fill me-1"></i> هذه النتيجة غير طبيعية / خارج النطاق القياسي (Abnormal)
                                        </label>
                                    </div>
                                </div>

                                <!-- Technician Notes -->
                                <div class="col-12">
                                    <label for="technician_notes" class="form-label fw-bold">تقرير وملاحظات فني المختبر</label>
                                    <textarea class="form-control" id="technician_notes" name="technician_notes" rows="3" placeholder="ملاحظات العينة، تعليقات على النتائج الشاذة، إلخ..."><?= htmlspecialchars($request['technician_notes'] ?? '') ?></textarea>
                                </div>

                                <div class="col-12 text-end mt-4">
                                    <button type="submit" class="btn btn-primary px-5 py-2">
                                        <i class="bi bi-check2-circle me-1"></i> اعتماد وحفظ النتيجة
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
