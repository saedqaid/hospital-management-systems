<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1 text-danger fw-bold"><i class="bi bi-hospital me-2"></i>استقبال وفرز حالة طوارئ (ER Triage Intake)</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="/dashboard">الرئيسية</a></li>
                <li class="breadcrumb-item"><a href="/emergency">قسم الطوارئ</a></li>
                <li class="breadcrumb-item active">استقبال وفرز</li>
            </ol>
        </nav>
    </div>
    <a href="/emergency" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-right me-1"></i> العودة لقسم الطوارئ
    </a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="card-title mb-0 fw-bold text-dark">بيانات الفرز الطبي واستقبال الحالة</h5>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="/emergency">
                    <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::generate() ?>">

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">المريض <span class="text-danger">*</span></label>
                            <select name="patient_id" class="form-select" required>
                                <option value="">-- اختر المريض --</option>
                                <?php foreach ($patients as $p): ?>
                                    <option value="<?= $p['id'] ?>">
                                        <?= htmlspecialchars($p['full_name']) ?> (#<?= $p['patient_number'] ?>) - <?= $p['phone'] ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-bold">طريقة الوصول <span class="text-danger">*</span></label>
                            <select name="arrival_mode" class="form-select" required>
                                <option value="Walk-in">مراجع مباشر (Walk-in)</option>
                                <option value="Ambulance">سيارة إسعاف (Ambulance)</option>
                                <option value="Transfer">محول من منشأة أخرى (Transfer)</option>
                                <option value="Police">إحضار أمني / شرطة (Police)</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-bold">طبيب الطوارئ المعين</label>
                            <select name="assigned_doctor_id" class="form-select">
                                <option value="">-- اختياري --</option>
                                <?php foreach ($doctors as $d): ?>
                                    <option value="<?= $d['id'] ?>">د. <?= htmlspecialchars($d['full_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Triage Level Selection (ESI) -->
                        <div class="col-md-12">
                            <label class="form-label fw-bold">مستوى الفرز السريري (ESI Triage Level) <span class="text-danger">*</span></label>
                            <div class="row g-2">
                                <div class="col-md">
                                    <input type="radio" class="btn-check" name="triage_level" id="triage1" value="Level1-Resuscitation" autocomplete="off">
                                    <label class="btn btn-outline-danger w-100 text-start py-2" for="triage1">
                                        <div class="fw-bold">المستوى 1: إنعاش فوري</div>
                                        <small class="d-block text-muted">توقف قلب، غيبوبة، ضيق حاد</small>
                                    </label>
                                </div>
                                <div class="col-md">
                                    <input type="radio" class="btn-check" name="triage_level" id="triage2" value="Level2-Emergent" autocomplete="off">
                                    <label class="btn btn-outline-warning w-100 text-start py-2" for="triage2">
                                        <div class="fw-bold text-dark">المستوى 2: طارئ حرج</div>
                                        <small class="d-block text-muted">ألم صدر حاد، اشتباه جلطة</small>
                                    </label>
                                </div>
                                <div class="col-md">
                                    <input type="radio" class="btn-check" name="triage_level" id="triage3" value="Level3-Urgent" autocomplete="off" checked>
                                    <label class="btn btn-outline-primary w-100 text-start py-2" for="triage3">
                                        <div class="fw-bold">المستوى 3: عاجل</div>
                                        <small class="d-block text-muted">ألم بطن شديد، كسر مغلق</small>
                                    </label>
                                </div>
                                <div class="col-md">
                                    <input type="radio" class="btn-check" name="triage_level" id="triage4" value="Level4-LessUrgent" autocomplete="off">
                                    <label class="btn btn-outline-info w-100 text-start py-2" for="triage4">
                                        <div class="fw-bold text-dark">المستوى 4: أقل إلحاحاً</div>
                                        <small class="d-block text-muted">جرح سطحي، التواء كاحل</small>
                                    </label>
                                </div>
                                <div class="col-md">
                                    <input type="radio" class="btn-check" name="triage_level" id="triage5" value="Level5-NonUrgent" autocomplete="off">
                                    <label class="btn btn-outline-secondary w-100 text-start py-2" for="triage5">
                                        <div class="fw-bold">المستوى 5: غير طارئ</div>
                                        <small class="d-block text-muted">تغيير ضماد، فحص دوري</small>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-bold">الشكوى الرئيسية والأعراض الأولية (Chief Complaint) <span class="text-danger">*</span></label>
                            <textarea name="chief_complaint" class="form-control" rows="3" placeholder="صف سبب المراجعة والأعراض التي يشكو منها المريض بدقة..." required></textarea>
                        </div>
                    </div>

                    <!-- Vital Signs Intake -->
                    <h6 class="fw-bold text-danger border-bottom pb-2 mb-3">
                        <i class="bi bi-activity me-1"></i> قياس العلامات الحيوية عند الوصول (Arrival Vital Signs)
                    </h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-3">
                            <label class="form-label small">درجة الحرارة (°C)</label>
                            <input type="number" step="0.1" name="temperature_c" class="form-control" placeholder="37.0">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">ضغط الدم الانقباضي (Sys)</label>
                            <input type="number" name="systolic_bp" class="form-control" placeholder="120">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">ضغط الدم الانبساطي (Dia)</label>
                            <input type="number" name="diastolic_bp" class="form-control" placeholder="80">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">معدل النبض (HR / bpm)</label>
                            <input type="number" name="pulse_rate" class="form-control" placeholder="75">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">معدل التنفس (RR / min)</label>
                            <input type="number" name="respiratory_rate" class="form-control" placeholder="18">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">تشبع الأكسجين (SpO2 %)</label>
                            <input type="number" step="0.1" name="oxygen_saturation" class="form-control" placeholder="98.0">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">سكر الدم السريع (mg/dL)</label>
                            <input type="number" step="0.1" name="blood_glucose_mg" class="form-control" placeholder="110.0">
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 border-top pt-3">
                        <a href="/emergency" class="btn btn-light">إلغاء</a>
                        <button type="submit" class="btn btn-danger px-4">
                            <i class="bi bi-check-circle me-1"></i> تسجيل واستقبال الحالة
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
