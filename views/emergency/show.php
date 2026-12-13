<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <div class="d-flex align-items-center gap-2">
            <h4 class="mb-0 text-danger fw-bold"><i class="bi bi-hospital me-2"></i>ملف حالة الطوارئ</h4>
            <?php
            $triageColors = [
                'Level1-Resuscitation' => 'bg-danger text-white',
                'Level2-Emergent' => 'bg-warning text-dark',
                'Level3-Urgent' => 'bg-primary text-white',
                'Level4-LessUrgent' => 'bg-info text-dark',
                'Level5-NonUrgent' => 'bg-secondary text-white'
            ];
            $triageLabels = [
                'Level1-Resuscitation' => 'المستوى 1: إنعاش فوري (Immediate)',
                'Level2-Emergent' => 'المستوى 2: طارئ حرج (Emergent)',
                'Level3-Urgent' => 'المستوى 3: عاجل (Urgent)',
                'Level4-LessUrgent' => 'المستوى 4: أقل إلحاحاً (Less Urgent)',
                'Level5-NonUrgent' => 'المستوى 5: غير عاجل (Non-Urgent)'
            ];
            ?>
            <span class="badge <?= $triageColors[$visit['triage_level']] ?? 'bg-secondary' ?> fs-6 py-2 px-3 fw-bold">
                <?= $triageLabels[$visit['triage_level']] ?? $visit['triage_level'] ?>
            </span>
            <span class="badge bg-light text-dark border">
                <?= $visit['status'] ?>
            </span>
        </div>
        <p class="text-muted mb-0">وقت الوصول: <?= date('H:i - Y/m/d', strtotime($visit['arrival_datetime'])) ?> | مسجّل الفرز: <?= htmlspecialchars($visit['nurse_name'] ?: 'النظام') ?></p>
    </div>
    <div class="d-flex gap-2">
        <a href="/emergency" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-right me-1"></i> لوحة الطوارئ
        </a>
        <a href="/patients/show?id=<?= $visit['patient_id'] ?>" class="btn btn-outline-primary">
            <i class="bi bi-folder2-open me-1"></i> الملف الطبي الكامل
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- Left Column: Patient Profile & Vitals -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="card-title mb-0 fw-bold"><i class="bi bi-person me-2 text-primary"></i>بيانات المريض</h6>
            </div>
            <div class="card-body">
                <h5 class="fw-bold text-dark mb-1"><?= htmlspecialchars($visit['patient_name']) ?></h5>
                <div class="text-muted mb-3">رقم الملف: <?= htmlspecialchars($visit['patient_number']) ?></div>
                <hr>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">فصيلة الدم:</span>
                    <span class="badge bg-danger"><?= htmlspecialchars($visit['blood_type'] ?: 'غير محدد') ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">الجنس:</span>
                    <span><?= $visit['patient_gender'] === 'Male' ? 'ذكر' : 'أنثى' ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">طريقة الوصول:</span>
                    <span class="fw-bold"><?= $visit['arrival_mode'] ?></span>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-muted">طبيب الطوارئ:</span>
                    <span><?= $visit['doctor_name'] ? 'د. ' . htmlspecialchars($visit['doctor_name']) : 'لم يحدد بعد' ?></span>
                </div>
            </div>
        </div>

        <!-- Latest Vitals Quick Glance -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="card-title mb-0 fw-bold"><i class="bi bi-activity me-2 text-danger"></i>العلامات الحيوية الأخيرة</h6>
            </div>
            <div class="card-body">
                <?php if ($visit['temperature_c'] || $visit['pulse_rate'] || $visit['oxygen_saturation']): ?>
                    <div class="row g-2 text-center">
                        <div class="col-6">
                            <div class="p-2 border rounded bg-light">
                                <div class="text-muted small">ضغط الدم</div>
                                <div class="fw-bold fs-6 text-dark"><?= $visit['systolic_bp'] ? $visit['systolic_bp'] . '/' . $visit['diastolic_bp'] : '—' ?></div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2 border rounded bg-light">
                                <div class="text-muted small">معدل النبض</div>
                                <div class="fw-bold fs-6 text-dark"><?= $visit['pulse_rate'] ? $visit['pulse_rate'] . ' bpm' : '—' ?></div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2 border rounded bg-light">
                                <div class="text-muted small">درجة الحرارة</div>
                                <div class="fw-bold fs-6 text-dark"><?= $visit['temperature_c'] ? $visit['temperature_c'] . ' °C' : '—' ?></div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2 border rounded bg-light">
                                <div class="text-muted small">الأكسجين (SpO2)</div>
                                <div class="fw-bold fs-6 <?= ($visit['oxygen_saturation'] && $visit['oxygen_saturation'] < 94) ? 'text-danger' : 'text-success' ?>">
                                    <?= $visit['oxygen_saturation'] ? $visit['oxygen_saturation'] . '%' : '—' ?>
                                </div>
                            </div>
                        </div>
                        <?php if ($visit['blood_glucose_mg']): ?>
                            <div class="col-12">
                                <div class="p-2 border rounded bg-light">
                                    <div class="text-muted small">سكر الدم السريع</div>
                                    <div class="fw-bold fs-6 text-dark"><?= $visit['blood_glucose_mg'] ?> mg/dL</div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted small mb-0">لم تسجل علامات حيوية بعد.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Right Column: Complaint & Clinical Disposition -->
    <div class="col-lg-8">
        <!-- Chief Complaint Card -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="card-title mb-0 fw-bold text-dark"><i class="bi bi-chat-left-dots me-2 text-danger"></i>الشكوى الرئيسية والأعراض الأولية</h6>
            </div>
            <div class="card-body">
                <p class="lead fs-6 text-dark mb-0">
                    <?= nl2br(htmlspecialchars($visit['chief_complaint'])) ?>
                </p>
            </div>
        </div>

        <!-- Clinical Disposition Form -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="card-title mb-0 fw-bold text-dark"><i class="bi bi-signpost-2 me-2 text-primary"></i>تحديد المسار والعلاج الإكلينيكي (Disposition)</h5>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="/emergency/disposition">
                    <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::generate() ?>">
                    <input type="hidden" name="visit_id" value="<?= $visit['id'] ?>">

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">القرار الإكلينيكي / مسار الحالة <span class="text-danger">*</span></label>
                            <select name="status" class="form-select" required>
                                <option value="Under-Treatment" <?= $visit['status'] === 'Under-Treatment' ? 'selected' : '' ?>>تحت العلاج والملاحظة في الطوارئ</option>
                                <option value="Admitted" <?= $visit['status'] === 'Admitted' ? 'selected' : '' ?>>تنويم المريض (نقل إلى قسم التنويم والأسرة)</option>
                                <option value="Discharged" <?= $visit['status'] === 'Discharged' ? 'selected' : '' ?>>خروج وتحسن الحالة (Discharge)</option>
                                <option value="Transferred" <?= $visit['status'] === 'Transferred' ? 'selected' : '' ?>>تحويل لمنشأة متخصصة أخرى</option>
                            </select>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-bold">ملاحظات المسار الطبي والخروج / التنويم</label>
                            <textarea name="disposition_notes" class="form-control" rows="3" placeholder="اكتب خطة العلاج، توصيات الخروج، أو أسباب التنويم..."><?= htmlspecialchars($visit['disposition_notes'] ?: '') ?></textarea>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check2-circle me-1"></i> حفظ وتحديث مسار الحالة
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Vital Signs History for this visit -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="card-title mb-0 fw-bold text-dark"><i class="bi bi-clock-history me-2 text-secondary"></i>سجل قراءات العلامات الحيوية للمريض</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">التوقيت</th>
                                <th>الحرارة</th>
                                <th>الضغط</th>
                                <th>النبض</th>
                                <th>التنفس</th>
                                <th>SpO2</th>
                                <th>السكر</th>
                                <th>المسجّل</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($vitals)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-3 text-muted">لا توجد قراءات مسجلة.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($vitals as $v): ?>
                                    <tr>
                                        <td class="ps-3 text-muted small"><?= date('H:i - m/d', strtotime($v['recorded_at'])) ?></td>
                                        <td><?= $v['temperature_c'] ? $v['temperature_c'] . '°C' : '—' ?></td>
                                        <td><?= $v['systolic_bp'] ? $v['systolic_bp'] . '/' . $v['diastolic_bp'] : '—' ?></td>
                                        <td><?= $v['pulse_rate'] ? $v['pulse_rate'] . ' bpm' : '—' ?></td>
                                        <td><?= $v['respiratory_rate'] ?: '—' ?></td>
                                        <td><span class="badge <?= ($v['oxygen_saturation'] && $v['oxygen_saturation'] < 94) ? 'bg-danger' : 'bg-light text-dark border' ?>"><?= $v['oxygen_saturation'] ? $v['oxygen_saturation'] . '%' : '—' ?></span></td>
                                        <td><?= $v['blood_glucose_mg'] ?: '—' ?></td>
                                        <td class="small text-muted"><?= htmlspecialchars($v['recorded_by_name'] ?: 'النظام') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
