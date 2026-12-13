<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-1 text-primary fw-bold"><i class="bi bi-person-workspace me-2"></i>عيادة الفحص والمعاينة الإكلينيكية</h4>
        <p class="text-muted mb-0">جلسة كشف طبي نشطة | الطبيب المعالج: د. <?= htmlspecialchars($encounter['doctor_name']) ?> (<?= htmlspecialchars($encounter['specialization']) ?>)</p>
    </div>
    <div class="d-flex gap-2">
        <a href="/appointments/queue" class="btn btn-outline-secondary">
            <i class="bi bi-people me-1"></i> قائمة انتظار العيادة
        </a>
        <form method="POST" action="/encounters/complete">
            <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::generate() ?>">
            <input type="hidden" name="encounter_id" value="<?= $encounter['id'] ?>">
            <button type="submit" class="btn btn-success fw-bold px-4" onclick="return confirm('هل أنت متأكد من إنهاء جلسة الكشف الطبي وإغلاق الموعد؟')">
                <i class="bi bi-check2-all me-1"></i> إنهاء المعاينة واعتماد السجل
            </button>
        </form>
    </div>
</div>

<!-- Patient Header Bar -->
<div class="card border-0 shadow-sm mb-4 bg-light">
    <div class="card-body py-3">
        <div class="row align-items-center">
            <div class="col-md-3">
                <div class="d-flex align-items-center">
                    <div class="avatar-circle bg-primary text-white me-3 p-3 rounded-circle fs-4 fw-bold">
                        <?= mb_substr($encounter['patient_name'], 0, 1) ?>
                    </div>
                    <div>
                        <h5 class="fw-bold text-dark mb-0"><?= htmlspecialchars($encounter['patient_name']) ?></h5>
                        <small class="text-muted">#<?= htmlspecialchars($encounter['patient_number']) ?> | <?= $encounter['gender'] === 'Male' ? 'ذكر' : 'أنثى' ?></small>
                    </div>
                </div>
            </div>
            <div class="col-md-3 border-start">
                <div class="text-muted small">فصيلة الدم</div>
                <span class="badge bg-danger fs-6"><?= htmlspecialchars($encounter['blood_type'] ?: 'غير محدد') ?></span>
                <span class="ms-2 small text-muted">تاريخ الميلاد: <?= htmlspecialchars($encounter['date_of_birth'] ?: '—') ?></span>
            </div>
            <div class="col-md-4 border-start">
                <div class="text-muted small">تنبيهات الحساسية المسجلة</div>
                <?php if (empty($allergies)): ?>
                    <span class="badge bg-success bg-opacity-10 text-success border border-success">لا توجد حساسية دوائية مسجلة</span>
                <?php else: ?>
                    <?php foreach ($allergies as $alg): ?>
                        <span class="badge bg-danger me-1" title="<?= htmlspecialchars($alg['reaction']) ?>">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i><?= htmlspecialchars($alg['allergen']) ?>
                        </span>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <div class="col-md-2 text-end">
                <a href="/patients/show?id=<?= $encounter['patient_id'] ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-box-arrow-up-right me-1"></i> فتح الملف الطبي
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Encounter Tabs -->
<div class="row g-4">
    <!-- Left Column: Main Clinical Note (SOAP) -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="card-title mb-0 fw-bold text-dark"><i class="bi bi-file-earmark-medical me-2 text-primary"></i>السجل الإكلينيكي والفحص الطبي (SOAP)</h5>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="/encounters/save-notes">
                    <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::generate() ?>">
                    <input type="hidden" name="encounter_id" value="<?= $encounter['id'] ?>">

                    <div class="mb-3">
                        <label class="form-label fw-bold">الشكوى الرئيسية (Chief Complaint) <span class="text-danger">*</span></label>
                        <input type="text" name="chief_complaint" class="form-control" value="<?= htmlspecialchars($encounter['chief_complaint']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">تاريخ المرض الحالي (History of Present Illness - HPI)</label>
                        <textarea name="history_of_present_illness" class="form-control" rows="2" placeholder="بداية الأعراض، المدة، الشدة، العوامل المهيجة أو المخففة..."><?= htmlspecialchars($encounter['history_of_present_illness'] ?: '') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">الفحص السريري (Physical Examination)</label>
                        <textarea name="physical_examination" class="form-control" rows="3" placeholder="فحص الجهاز التنفسي، القلب، البطن، الجهاز العصبي..."><?= htmlspecialchars($encounter['physical_examination'] ?: '') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">التقييم الإكلينيكي (Clinical Assessment)</label>
                        <textarea name="clinical_assessment" class="form-control" rows="2" placeholder="التقييم الطبي واستنتاجات الطبيب..."><?= htmlspecialchars($encounter['clinical_assessment'] ?: '') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">خطة العلاج والتوصيات (Treatment Plan)</label>
                        <textarea name="treatment_plan" class="form-control" rows="2" placeholder="خطة العلاج، نصائح المريض، التغذية، الفحوصات المقررة..."><?= htmlspecialchars($encounter['treatment_plan'] ?: '') ?></textarea>
                    </div>

                    <div class="row g-3 align-items-end">
                        <div class="col-md-6">
                            <label class="form-label small text-muted">موعد المتابعة القادم (Follow-up Date)</label>
                            <input type="date" name="follow_up_date" class="form-control" value="<?= htmlspecialchars($encounter['follow_up_date'] ?: '') ?>">
                        </div>
                        <div class="col-md-6 text-end">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-save me-1"></i> حفظ السجل الطبي
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Clinical Diagnoses -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="card-title mb-0 fw-bold"><i class="bi bi-patch-check me-2 text-primary"></i>التشخيص الطبي (ICD-10 Diagnoses)</h6>
            </div>
            <div class="card-body">
                <form method="POST" action="/encounters/add-diagnosis" class="row g-2 mb-3">
                    <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::generate() ?>">
                    <input type="hidden" name="encounter_id" value="<?= $encounter['id'] ?>">
                    <input type="hidden" name="patient_id" value="<?= $encounter['patient_id'] ?>">

                    <div class="col-md-3">
                        <input type="text" name="icd10_code" class="form-control form-control-sm" placeholder="كود ICD-10 (مثال: J06.9)">
                    </div>
                    <div class="col-md-5">
                        <input type="text" name="diagnosis_name" class="form-control form-control-sm" placeholder="اسم التشخيص الطبي..." required>
                    </div>
                    <div class="col-md-2">
                        <select name="diagnosis_type" class="form-select form-select-sm">
                            <option value="Primary">رئيسي (Primary)</option>
                            <option value="Secondary">ثانوي (Secondary)</option>
                            <option value="Provisional">مبدئي (Provisional)</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-plus"></i> إضافة</button>
                    </div>
                </form>

                <?php if (empty($diagnoses)): ?>
                    <p class="text-muted small mb-0">لم يحدد تشخيص لهذه الزيارة بعد.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($diagnoses as $diag): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                                <div>
                                    <span class="badge bg-primary me-2"><?= htmlspecialchars($diag['icd10_code'] ?: 'ICD-10') ?></span>
                                    <strong class="text-dark"><?= htmlspecialchars($diag['diagnosis_name']) ?></strong>
                                </div>
                                <span class="badge bg-light text-dark border"><?= $diag['diagnosis_type'] ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Right Column: Orders & Vitals Panel -->
    <div class="col-lg-5">
        <!-- Vitals Quick Entry -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="card-title mb-0 fw-bold"><i class="bi bi-activity me-2 text-danger"></i>العلامات الحيوية للزيارة</h6>
            </div>
            <div class="card-body">
                <form method="POST" action="/encounters/add-vitals">
                    <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::generate() ?>">
                    <input type="hidden" name="encounter_id" value="<?= $encounter['id'] ?>">
                    <input type="hidden" name="patient_id" value="<?= $encounter['patient_id'] ?>">

                    <div class="row g-2 mb-2">
                        <div class="col-4">
                            <label class="form-label small text-muted mb-0">الحرارة (°C)</label>
                            <input type="number" step="0.1" name="temperature_c" class="form-control form-control-sm" placeholder="37.0">
                        </div>
                        <div class="col-4">
                            <label class="form-label small text-muted mb-0">ضغط انقباضي</label>
                            <input type="number" name="systolic_bp" class="form-control form-control-sm" placeholder="120">
                        </div>
                        <div class="col-4">
                            <label class="form-label small text-muted mb-0">ضغط انبساطي</label>
                            <input type="number" name="diastolic_bp" class="form-control form-control-sm" placeholder="80">
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-4">
                            <label class="form-label small text-muted mb-0">النبض (bpm)</label>
                            <input type="number" name="pulse_rate" class="form-control form-control-sm" placeholder="75">
                        </div>
                        <div class="col-4">
                            <label class="form-label small text-muted mb-0">التنفس (RR)</label>
                            <input type="number" name="respiratory_rate" class="form-control form-control-sm" placeholder="18">
                        </div>
                        <div class="col-4">
                            <label class="form-label small text-muted mb-0">SpO2 %</label>
                            <input type="number" step="0.1" name="oxygen_saturation" class="form-control form-control-sm" placeholder="98">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small text-muted mb-0">الوزن (kg)</label>
                            <input type="number" step="0.1" name="weight_kg" class="form-control form-control-sm" placeholder="70">
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-muted mb-0">الطول (cm)</label>
                            <input type="number" step="0.1" name="height_cm" class="form-control form-control-sm" placeholder="170">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-sm btn-outline-danger w-100">
                        <i class="bi bi-heart-pulse me-1"></i> تسجيل العلامات الحيوية
                    </button>
                </form>
            </div>
        </div>

        <!-- Quick Orders Panel: Labs & Radiology -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="card-title mb-0 fw-bold"><i class="bi bi-eyedropper me-2 text-info"></i>طلب فحص مخبري سريع</h6>
            </div>
            <div class="card-body">
                <form method="POST" action="/encounters/order-lab" class="mb-3">
                    <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::generate() ?>">
                    <input type="hidden" name="encounter_id" value="<?= $encounter['id'] ?>">
                    <input type="hidden" name="patient_id" value="<?= $encounter['patient_id'] ?>">

                    <div class="mb-2">
                        <select name="test_id" class="form-select form-select-sm" required>
                            <option value="">-- اختر الفحص المخبري --</option>
                            <?php foreach ($labTests as $lt): ?>
                                <option value="<?= $lt['id'] ?>"><?= htmlspecialchars($lt['name']) ?> (<?= $lt['category'] ?>) - <?= number_format($lt['price'], 2) ?> ر.س</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="d-flex gap-2">
                        <input type="text" name="notes" class="form-control form-control-sm" placeholder="ملاحظات العينة...">
                        <button type="submit" class="btn btn-sm btn-info text-white"><i class="bi bi-send"></i> طلب</button>
                    </div>
                </form>

                <?php if (!empty($orderedLabs)): ?>
                    <div class="small">
                        <strong>الفحوصات المطلوبة اليوم:</strong>
                        <ul class="list-unstyled mt-1 mb-0">
                            <?php foreach ($orderedLabs as $ol): ?>
                                <li class="d-flex justify-content-between py-1 border-bottom">
                                    <span><?= htmlspecialchars($ol['test_name']) ?></span>
                                    <span class="badge bg-light text-dark border"><?= $ol['status'] ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Orders: Radiology -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="card-title mb-0 fw-bold"><i class="bi bi-x-ray me-2 text-secondary"></i>طلب فحص أشعة وتصوير</h6>
            </div>
            <div class="card-body">
                <form method="POST" action="/encounters/order-radiology" class="mb-3">
                    <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::generate() ?>">
                    <input type="hidden" name="encounter_id" value="<?= $encounter['id'] ?>">
                    <input type="hidden" name="patient_id" value="<?= $encounter['patient_id'] ?>">

                    <div class="mb-2">
                        <select name="test_id" class="form-select form-select-sm" required>
                            <option value="">-- اختر فحص الأشعة --</option>
                            <?php foreach ($radTests as $rt): ?>
                                <option value="<?= $rt['id'] ?>"><?= htmlspecialchars($rt['name']) ?> (<?= $rt['modality'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="d-flex gap-2 mb-2">
                        <input type="text" name="clinical_indication" class="form-control form-control-sm" placeholder="الدواعي السريرية..." required>
                        <select name="priority" class="form-select form-select-sm" style="max-width: 100px;">
                            <option value="Routine">عادي</option>
                            <option value="Urgent">عاجل</option>
                            <option value="Stat">طارئ</option>
                        </select>
                        <button type="submit" class="btn btn-sm btn-dark"><i class="bi bi-send"></i> طلب</button>
                    </div>
                </form>

                <?php if (!empty($orderedRads)): ?>
                    <div class="small">
                        <strong>طلبات الأشعة:</strong>
                        <ul class="list-unstyled mt-1 mb-0">
                            <?php foreach ($orderedRads as $or): ?>
                                <li class="d-flex justify-content-between py-1 border-bottom">
                                    <span><?= htmlspecialchars($or['test_name']) ?></span>
                                    <span class="badge bg-light text-dark border"><?= $or['status'] ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Prescriptions & Direct CPOE Medication Order -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="card-title mb-0 fw-bold"><i class="bi bi-capsule me-2 text-success"></i>إصدار وصفة دوائية مباشرة (CPOE)</h6>
            </div>
            <div class="card-body">
                <form method="POST" action="/encounters/order-medication" class="mb-3">
                    <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::generate() ?>">
                    <input type="hidden" name="encounter_id" value="<?= $encounter['id'] ?>">
                    <input type="hidden" name="patient_id" value="<?= $encounter['patient_id'] ?>">

                    <div class="mb-2">
                        <select name="medicine_id" class="form-select form-select-sm" required>
                            <option value="">-- اختر الدواء من الصيدلية --</option>
                            <?php foreach ($medicines as $med): ?>
                                <option value="<?= $med['id'] ?>"><?= htmlspecialchars($med['brand_name'] ?: $med['name']) ?> (<?= $med['dosage_form'] ?> - <?= $med['strength'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-4">
                            <input type="text" name="dosage" class="form-control form-control-sm" placeholder="الجرعة (مثلاً 500mg)" required>
                        </div>
                        <div class="col-4">
                            <input type="text" name="frequency" class="form-control form-control-sm" placeholder="التكرار (مثلاً مرتين)" required>
                        </div>
                        <div class="col-4">
                            <input type="text" name="duration" class="form-control form-control-sm" placeholder="المدة (مثلاً 5 أيام)" required>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <input type="text" name="instructions" class="form-control form-control-sm" placeholder="تعليمات الاستخدام...">
                        <input type="number" name="quantity" class="form-control form-control-sm" style="max-width: 70px;" value="1" min="1" placeholder="الكمية">
                        <button type="submit" class="btn btn-sm btn-success text-nowrap"><i class="bi bi-check-circle"></i> إصدار</button>
                    </div>
                </form>

                <?php if (!empty($prescriptions)): ?>
                    <div class="small">
                        <strong>الوصفات الصادرة بالزيارة:</strong>
                        <ul class="list-unstyled mt-1 mb-0">
                            <?php foreach ($prescriptions as $p): ?>
                                <li class="d-flex justify-content-between py-1 border-bottom">
                                    <span><?= htmlspecialchars($p['prescription_number']) ?> (<?= $p['item_count'] ?> أصناف)</span>
                                    <span class="badge bg-light text-dark border"><?= $p['status'] ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Unified Clinical Orders & Results Feed -->
        <?php if (!empty($clinicalOrders)): ?>
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="card-title mb-0 fw-bold"><i class="bi bi-list-check me-2 text-primary"></i>سجل الأوامر الطبية والنتائج (CPOE)</h6>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <?php foreach ($clinicalOrders as $co): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                            <div>
                                <strong class="small d-block text-dark"><?= htmlspecialchars($co['order_title']) ?></strong>
                                <span class="badge bg-secondary" style="font-size: 0.7rem;"><?= $co['order_type'] ?></span>
                                <small class="text-muted" style="font-size: 0.75rem;"><?= $co['order_number'] ?></small>
                            </div>
                            <span class="badge <?= $co['status'] === 'Completed' || $co['status'] === 'Result Available' ? 'bg-success' : 'bg-warning text-dark' ?>">
                                <?= $co['status'] ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
