<?php
$latestChart = !empty($charts) ? $charts[0] : null;
?>

<!-- Patient Banner -->
<div class="card border-0 shadow-sm rounded-3 mb-4 bg-dark text-white">
    <div class="card-body p-4">
        <div class="row align-items-center">
            <div class="col-md-7">
                <div class="d-flex align-items-center mb-2">
                    <span class="badge bg-danger fs-6 me-2">سرير <?= htmlspecialchars($admission['bed_number']) ?></span>
                    <span class="badge bg-secondary me-3">غرفة <?= htmlspecialchars($admission['room_number']) ?> (<?= htmlspecialchars($admission['room_type']) ?>)</span>
                    <h4 class="fw-bold mb-0 text-white"><?= htmlspecialchars($admission['first_name'] . ' ' . $admission['last_name']) ?></h4>
                </div>
                <div class="text-white-50 d-flex flex-wrap gap-3 small">
                    <span><i class="bi bi-person-badge"></i> ملف: <?= htmlspecialchars($admission['patient_number']) ?></span>
                    <span><i class="bi bi-gender-ambiguous"></i> <?= htmlspecialchars($admission['gender']) ?></span>
                    <span><i class="bi bi-calendar"></i> تاريخ الميلاد: <?= htmlspecialchars($admission['date_of_birth']) ?></span>
                    <span><i class="bi bi-droplet-fill text-danger"></i> فصيلة الدم: <?= htmlspecialchars($admission['blood_type'] ?? 'Unknown') ?></span>
                    <span><i class="bi bi-person-check"></i> د. <?= htmlspecialchars($admission['doctor_first_name'] . ' ' . $admission['doctor_last_name']) ?></span>
                </div>
                <?php if (!empty($admission['allergies'])): ?>
                <div class="mt-2 text-warning small">
                    <i class="bi bi-exclamation-triangle-fill"></i> حساسية: <?= htmlspecialchars($admission['allergies']) ?>
                </div>
                <?php endif; ?>
            </div>
            <div class="col-md-5 text-md-end mt-3 mt-md-0">
                <div class="mb-2">
                    <?php if ($admission['ventilator_status'] === 'Invasive'): ?>
                        <span class="badge bg-danger fs-6 px-3 py-2"><i class="bi bi-lungs-fill me-1"></i> تنفس صناعي اختراقي (Invasive ETT)</span>
                    <?php elseif ($admission['ventilator_status'] === 'Non-Invasive'): ?>
                        <span class="badge bg-warning text-dark fs-6 px-3 py-2"><i class="bi bi-lungs me-1"></i> تنفس غير اختراقي (BiPAP/CPAP)</span>
                    <?php elseif ($admission['ventilator_status'] === 'Weaning'): ?>
                        <span class="badge bg-info text-dark fs-6 px-3 py-2"><i class="bi bi-arrow-repeat me-1"></i> مرحلة الفطام (Weaning)</span>
                    <?php else: ?>
                        <span class="badge bg-secondary fs-6 px-3 py-2">بدون جهاز تنفس صناعي</span>
                    <?php endif; ?>
                </div>
                <div class="text-white-50 small">رقم دخول العناية: <?= htmlspecialchars($admission['admission_number']) ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Action Control Toolbar -->
<div class="d-flex flex-wrap gap-2 mb-4 justify-content-between align-items-center">
    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-danger shadow-sm" data-bs-toggle="modal" data-bs-target="#addChartModal">
            <i class="bi bi-plus-circle me-1"></i> تسجيل قراءات حيوية لحظية
        </button>
        <button class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#assignDeviceModal">
            <i class="bi bi-cpu me-1"></i> توصيل جهاز دعم حياة
        </button>
        <button class="btn btn-info text-dark shadow-sm" data-bs-toggle="modal" data-bs-target="#calculateScoreModal">
            <i class="bi bi-calculator me-1"></i> احتساب مقياس (SOFA / APACHE II)
        </button>
        <button class="btn btn-warning text-dark shadow-sm" data-bs-toggle="modal" data-bs-target="#logEventModal">
            <i class="bi bi-exclamation-octagon me-1"></i> توثيق حدث طارئ / إنعاش
        </button>
        <button class="btn btn-outline-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#carePlanModal">
            <i class="bi bi-journal-medical me-1"></i> خطة الرعاية السريرية (Care Plan)
        </button>
    </div>
    <div>
        <?php if ($admission['status'] === 'Active'): ?>
        <button class="btn btn-outline-success shadow-sm" data-bs-toggle="modal" data-bs-target="#dischargeModal">
            <i class="bi bi-box-arrow-right me-1"></i> نقل لجناح عام / خروج من العناية
        </button>
        <?php endif; ?>
    </div>
</div>

<!-- Live Bedside Vital Monitoring Cards (Manual Clinical Charting) -->
<div class="row g-3 mb-4">
    <!-- Heart Rate -->
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm text-center p-3 rounded-3 <?= ($latestChart && ($latestChart['heart_rate'] > 140 || $latestChart['heart_rate'] < 50)) ? 'bg-danger text-white' : 'bg-white' ?>">
            <small class="text-muted text-uppercase fw-bold">نبض القلب</small>
            <h2 class="fw-bold my-1"><?= $latestChart['heart_rate'] ?? '—' ?></h2>
            <small>bpm</small>
        </div>
    </div>
    <!-- Blood Pressure -->
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm text-center p-3 rounded-3 bg-white">
            <small class="text-muted text-uppercase fw-bold">ضغط الدم NIBP</small>
            <h2 class="fw-bold my-1"><?= ($latestChart && $latestChart['systolic_bp']) ? ($latestChart['systolic_bp'] . '/' . $latestChart['diastolic_bp']) : '—' ?></h2>
            <small>mmHg</small>
        </div>
    </div>
    <!-- Mean Arterial Pressure -->
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm text-center p-3 rounded-3 <?= ($latestChart && $latestChart['mean_arterial_pressure'] < 65) ? 'bg-danger text-white' : 'bg-white' ?>">
            <small class="text-muted text-uppercase fw-bold">متوسط الضغط MAP</small>
            <h2 class="fw-bold my-1"><?= $latestChart['mean_arterial_pressure'] ?? '—' ?></h2>
            <small>mmHg (الهدف >= 65)</small>
        </div>
    </div>
    <!-- SpO2 -->
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm text-center p-3 rounded-3 <?= ($latestChart && $latestChart['spo2'] < 90) ? 'bg-danger text-white' : 'bg-white' ?>">
            <small class="text-muted text-uppercase fw-bold">تشبع الأكسجين SpO2</small>
            <h2 class="fw-bold my-1"><?= $latestChart['spo2'] ? ($latestChart['spo2'] . '%') : '—' ?></h2>
            <small>FiO2: <?= $latestChart['fio2_percent'] ? ($latestChart['fio2_percent'] . '%') : 'Room Air' ?></small>
        </div>
    </div>
    <!-- Temperature -->
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm text-center p-3 rounded-3 <?= ($latestChart && $latestChart['temperature_c'] > 38.5) ? 'bg-warning text-dark' : 'bg-white' ?>">
            <small class="text-muted text-uppercase fw-bold">درجة الحرارة</small>
            <h2 class="fw-bold my-1"><?= $latestChart['temperature_c'] ? ($latestChart['temperature_c'] . '°C') : '—' ?></h2>
            <small>Celsius</small>
        </div>
    </div>
    <!-- Glasgow Coma Scale -->
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm text-center p-3 rounded-3 <?= ($latestChart && $latestChart['gcs_total'] <= 8) ? 'bg-danger text-white' : 'bg-white' ?>">
            <small class="text-muted text-uppercase fw-bold">الوعي العصبي GCS</small>
            <h2 class="fw-bold my-1"><?= $latestChart['gcs_total'] ? ($latestChart['gcs_total'] . '/15') : '—' ?></h2>
            <small>E:<?= $latestChart['gcs_eye'] ?? '-' ?> V:<?= $latestChart['gcs_verbal'] ?? '-' ?> M:<?= $latestChart['gcs_motor'] ?? '-' ?></small>
        </div>
    </div>
</div>

<!-- Tabs Container -->
<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white p-0 border-bottom">
        <ul class="nav nav-tabs card-header-tabs m-0 px-3" id="icuTabs" role="tablist">
            <li class="nav-item">
                <button class="nav-link active py-3 fw-bold" data-bs-toggle="tab" data-bs-target="#chartsTab">
                    <i class="bi bi-graph-up text-primary me-1"></i> جدول المراقبة الحيوية اللحظية (Hourly Charts)
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link py-3 fw-bold" data-bs-toggle="tab" data-bs-target="#devicesTab">
                    <i class="bi bi-cpu text-danger me-1"></i> أجهزة دعم الحياة المتصلة (<?= count($devices) ?>)
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link py-3 fw-bold" data-bs-toggle="tab" data-bs-target="#scoresTab">
                    <i class="bi bi-clipboard2-pulse text-info me-1"></i> مقاييس الخطورة السريرية (SOFA / APACHE II)
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link py-3 fw-bold" data-bs-toggle="tab" data-bs-target="#eventsTab">
                    <i class="bi bi-exclamation-triangle text-warning me-1"></i> الأحداث الطارئة والإجراءات الحرجة (<?= count($events) ?>)
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link py-3 fw-bold" data-bs-toggle="tab" data-bs-target="#carePlansTab">
                    <i class="bi bi-journal-medical text-success me-1"></i> خطة الرعاية السريرية المركزة (Care Plans)
                </button>
            </li>
        </ul>
    </div>

    <div class="card-body p-4">
        <div class="tab-content" id="icuTabContent">
            <!-- TAB 1: HOURLY CHARTS -->
            <div class="tab-pane fade show active" id="chartsTab">
                <div class="table-responsive">
                    <table class="table table-hover align-middle table-sm">
                        <thead class="table-light">
                            <tr>
                                <th>الوقت</th>
                                <th>الحرارة</th>
                                <th>النبض</th>
                                <th>الضغط (MAP)</th>
                                <th>التنفس</th>
                                <th>SpO2 (FiO2)</th>
                                <th>GCS</th>
                                <th>السوائل الداخلة</th>
                                <th>السوائل الخارجة (بول/درنقة)</th>
                                <th>السكر</th>
                                <th>الممرض</th>
                                <th>ملاحظات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($charts)): ?>
                            <tr><td colspan="12" class="text-center py-4 text-muted">لا توجد قراءات مسجلة بعد. استخدم زر "تسجيل قراءات حيوية لحظية" أعلاه.</td></tr>
                            <?php else: ?>
                            <?php foreach ($charts as $c): ?>
                            <tr>
                                <td class="fw-bold"><small><?= date('m-d H:i', strtotime($c['recorded_at'])) ?></small></td>
                                <td><?= $c['temperature_c'] ? ($c['temperature_c'] . '°C') : '—' ?></td>
                                <td><span class="badge bg-secondary"><?= $c['heart_rate'] ?? '—' ?></span></td>
                                <td>
                                    <strong><?= ($c['systolic_bp'] && $c['diastolic_bp']) ? "{$c['systolic_bp']}/{$c['diastolic_bp']}" : '—' ?></strong>
                                    <?php if ($c['mean_arterial_pressure']): ?>
                                        <small class="badge <?= $c['mean_arterial_pressure'] < 65 ? 'bg-danger' : 'bg-light text-dark border' ?>">(<?= $c['mean_arterial_pressure'] ?>)</small>
                                    <?php endif; ?>
                                </td>
                                <td><?= $c['respiratory_rate'] ?? '—' ?></td>
                                <td>
                                    <?= $c['spo2'] ? "{$c['spo2']}%" : '—' ?>
                                    <?php if ($c['fio2_percent']): ?>
                                        <small class="text-muted">(<?= $c['fio2_percent'] ?>%)</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($c['gcs_total']): ?>
                                        <span class="badge <?= $c['gcs_total'] <= 8 ? 'bg-danger' : 'bg-info text-dark' ?>"><?= $c['gcs_total'] ?>/15</span>
                                    <?php else: ?>—<?php endif; ?>
                                </td>
                                <td class="text-success small">+<?= ($c['iv_fluids_ml'] + $c['blood_products_ml']) ?> ml</td>
                                <td class="text-danger small">-<?= ($c['urine_output_ml'] + $c['drain_output_ml']) ?> ml</td>
                                <td><?= $c['blood_glucose_mgdl'] ? ($c['blood_glucose_mgdl'] . ' mg/dL') : '—' ?></td>
                                <td><small class="text-muted"><?= htmlspecialchars($c['recorded_by_name']) ?></small></td>
                                <td><small><?= htmlspecialchars($c['clinical_notes'] ?? '') ?></small></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 2: ATTACHED DEVICES -->
            <div class="tab-pane fade" id="devicesTab">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>كود الجهاز</th>
                                <th>نوع الجهاز</th>
                                <th>الموديل</th>
                                <th>إعدادات التشغيل</th>
                                <th>تاريخ التوصيل</th>
                                <th>الحالة</th>
                                <th>إجراء</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($devices)): ?>
                            <tr><td colspan="7" class="text-center py-4 text-muted">لا توجد أجهزة متصلة بالسرير حالياً.</td></tr>
                            <?php else: ?>
                            <?php foreach ($devices as $dev): ?>
                            <tr>
                                <td class="fw-bold text-primary"><?= htmlspecialchars($dev['device_code']) ?></td>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars($dev['device_type']) ?></span></td>
                                <td><?= htmlspecialchars($dev['model']) ?></td>
                                <td><small class="font-monospace text-dark"><?= htmlspecialchars($dev['settings'] ?? 'Default settings') ?></small></td>
                                <td><small><?= date('Y-m-d H:i', strtotime($dev['assigned_at'])) ?></small></td>
                                <td>
                                    <?php if ($dev['status'] === 'Active'): ?>
                                        <span class="badge bg-success">متصل ويعمل</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">تم الفصل (<?= date('m-d H:i', strtotime($dev['removed_at'])) ?>)</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($dev['status'] === 'Active'): ?>
                                    <form action="<?= BASE_URL ?>/icu/<?= $admission['id'] ?>/device/<?= $dev['id'] ?>/remove" method="POST" class="d-inline" onsubmit="return confirm('هل تريد بالتأكيد فصل هذا الجهاز عن المريض؟');">
                                        <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::generate() ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-x-circle me-1"></i> فصل الجهاز
                                        </button>
                                    </form>
                                    <?php else: ?>
                                        <small class="text-muted">—</small>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 3: CLINICAL SCORES -->
            <div class="tab-pane fade" id="scoresTab">
                <div class="alert alert-info py-2 small mb-3">
                    <i class="bi bi-shield-check me-1"></i> <strong>تنبيه السلامة السريرية:</strong> 
                    مقاييس الخطورة (SOFA و APACHE II) هي مؤشرات كمية لشدة الاعتلال العضوي والاختلال الفسيولوجي مقارنة بدراسات المجموعات المرجعية التاريخية (Cohort Benchmarks). 
                    هذه الأرقام لا تُمثل حكماً حتمياً أو تنبؤاً قطعياً بوفاة المريض الفردي، وإنما تُستخدم للاسترشاد الطبي وتحديد مدى الاستجابة للعلاج المكثف.
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>نوع المقياس</th>
                                <th>إصدار النموذج المرجعي</th>
                                <th>مؤشر الشدة (Severity Score)</th>
                                <th>المرجع الإحصائي للخطورة (Cohort Risk)</th>
                                <th>التفسير السريري</th>
                                <th>المُحتسب بواسطة</th>
                                <th>تاريخ الاحتساب</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($scores)): ?>
                            <tr><td colspan="7" class="text-center py-4 text-muted">لا توجد مقاييس خطورة مسجلة للمريض. استخدم زر "احتساب مقياس" أعلاه.</td></tr>
                            <?php else: ?>
                            <?php foreach ($scores as $sc): ?>
                            <tr>
                                <td class="fw-bold"><?= htmlspecialchars($sc['score_type']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($sc['model_version'] ?? 'Standard Cohort') ?></span></td>
                                <td>
                                    <span class="badge <?= ($sc['score_type'] === 'SOFA' && $sc['score_value'] >= 10) || ($sc['score_type'] === 'APACHE_II' && $sc['score_value'] >= 25) ? 'bg-danger' : 'bg-primary' ?> fs-6">
                                        <?= $sc['score_value'] ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($sc['mortality_prediction_percent']): ?>
                                        <span class="badge bg-danger bg-opacity-75">~<?= $sc['mortality_prediction_percent'] ?>% (Benchmark)</span>
                                    <?php else: ?>—<?php endif; ?>
                                </td>
                                <td><small class="text-muted"><?= htmlspecialchars($sc['clinical_interpretation'] ?? $sc['notes'] ?? '—') ?></small></td>
                                <td><small><?= htmlspecialchars($sc['calculated_by_name']) ?></small></td>
                                <td><small><?= date('Y-m-d H:i', strtotime($sc['calculated_at'])) ?></small></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 4: CRITICAL EVENTS -->
            <div class="tab-pane fade" id="eventsTab">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>وقت الحدث</th>
                                <th>نوع الإجراء / الحدث</th>
                                <th>التفاصيل السريرية</th>
                                <th>النتيجة</th>
                                <th>الموثق</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($events)): ?>
                            <tr><td colspan="5" class="text-center py-4 text-muted">لم يتم توثيق أي أحداث طارئة حرجة حتى الآن.</td></tr>
                            <?php else: ?>
                            <?php foreach ($events as $ev): ?>
                            <tr>
                                <td class="fw-bold"><small><?= date('Y-m-d H:i', strtotime($ev['event_time'])) ?></small></td>
                                <td><span class="badge bg-danger"><?= htmlspecialchars($ev['event_type']) ?></span></td>
                                <td><?= htmlspecialchars($ev['details']) ?></td>
                                <td>
                                    <span class="badge <?= $ev['outcome'] === 'Stabilized' ? 'bg-success' : ($ev['outcome'] === 'Died' ? 'bg-dark' : 'bg-warning text-dark') ?>">
                                        <?= htmlspecialchars($ev['outcome']) ?>
                                    </span>
                                </td>
                                <td><small class="text-muted"><?= htmlspecialchars($ev['recorded_by_name']) ?></small></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 5: ICU CARE PLANS -->
            <div class="tab-pane fade" id="carePlansTab">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>تاريخ الخطة</th>
                                <th>الأهداف العلاجية السريرية</th>
                                <th>استراتيجية التنفس</th>
                                <th>المهدئات / التسكين</th>
                                <th>الخطة الغذائية</th>
                                <th>توازن السوائل المستهدف</th>
                                <th>جاهزية الفطام</th>
                                <th>Code Status</th>
                                <th>المشرف</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($care_plans)): ?>
                            <tr><td colspan="9" class="text-center py-4 text-muted">لم يتم توثيق خطة رعاية سريرية بعد. استخدم زر "خطة الرعاية السريرية" أعلاه.</td></tr>
                            <?php else: ?>
                            <?php foreach ($care_plans as $cp): ?>
                            <tr>
                                <td class="fw-bold"><?= htmlspecialchars($cp['plan_date']) ?></td>
                                <td><?= htmlspecialchars($cp['target_goals']) ?></td>
                                <td><small><?= htmlspecialchars($cp['ventilation_strategy'] ?? '—') ?></small></td>
                                <td><small><?= htmlspecialchars($cp['sedation_target'] ?? '—') ?></small></td>
                                <td><small><?= htmlspecialchars($cp['nutrition_plan'] ?? '—') ?></small></td>
                                <td><small><?= htmlspecialchars($cp['fluid_balance_target'] ?? '—') ?></small></td>
                                <td>
                                    <span class="badge <?= $cp['weaning_readiness'] === 'Weaning Active' ? 'bg-success' : ($cp['weaning_readiness'] === 'Assessing' ? 'bg-warning text-dark' : 'bg-secondary') ?>">
                                        <?= htmlspecialchars($cp['weaning_readiness']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?= $cp['code_status'] === 'DNR' ? 'bg-danger' : 'bg-primary' ?>">
                                        <?= htmlspecialchars($cp['code_status']) ?>
                                    </span>
                                </td>
                                <td><small class="text-muted"><?= htmlspecialchars($cp['reviewed_by_name']) ?></small></td>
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

<!-- ================= MODALS ================= -->

<!-- 1. Add Hourly Chart Modal -->
<div class="modal fade" id="addChartModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="<?= BASE_URL ?>/icu/<?= $admission['id'] ?>/chart" method="POST">
                <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::generate() ?>">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title fw-bold"><i class="bi bi-activity me-1"></i> تسجيل قراءات المراقبة السريرية والمدخلات/المخرجات</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-bold">الحرارة (°C)</label>
                            <input type="number" step="0.1" name="temperature_c" class="form-control" placeholder="37.0">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">نبض القلب (bpm)</label>
                            <input type="number" name="heart_rate" class="form-control" placeholder="80">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">الضغط الانقباضي SBP</label>
                            <input type="number" name="systolic_bp" class="form-control" placeholder="120">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">الضغط الانبساطي DBP</label>
                            <input type="number" name="diastolic_bp" class="form-control" placeholder="80">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-bold">معدل التنفس (bpm)</label>
                            <input type="number" name="respiratory_rate" class="form-control" placeholder="16">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">تشبع الأكسجين SpO2 (%)</label>
                            <input type="number" step="0.1" name="spo2" class="form-control" placeholder="98">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">تركيز الأكسجين FiO2 (%)</label>
                            <input type="number" name="fio2_percent" class="form-control" placeholder="21">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">السكر (mg/dL)</label>
                            <input type="number" step="0.1" name="blood_glucose_mgdl" class="form-control" placeholder="110">
                        </div>

                        <div class="col-md-12 border-top pt-2 mt-3">
                            <h6 class="fw-bold text-muted mb-2">مقياس غلاسكو للوعي العصبي (GCS)</h6>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">فتح العين (Eye: 1-4)</label>
                            <select name="gcs_eye" class="form-select form-select-sm">
                                <option value="4">4 - عفوي (Spontaneous)</option>
                                <option value="3">3 - للأمر الصوتي (To speech)</option>
                                <option value="2">2 - للألم (To pain)</option>
                                <option value="1">1 - لا استجابة (None)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">الاستجابة اللفظية (Verbal: 1-5)</label>
                            <select name="gcs_verbal" class="form-select form-select-sm">
                                <option value="5">5 - مدرك ومتزن (Oriented)</option>
                                <option value="4">4 - مشوش (Confused)</option>
                                <option value="3">3 - كلمات غير ملائمة (Inappropriate)</option>
                                <option value="2">2 - أصوات غير مفهومة (Incomprehensible)</option>
                                <option value="1">1 - لا استجابة / أنبوب رغامي (None/ETT)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">الاستجابة الحركية (Motor: 1-6)</label>
                            <select name="gcs_motor" class="form-select form-select-sm">
                                <option value="6">6 - يمتثل للأوامر (Obeys commands)</option>
                                <option value="5">5 - يحدد مكان الألم (Localizes pain)</option>
                                <option value="4">4 - سحب للهروب من الألم (Withdrawal)</option>
                                <option value="3">3 - انثناء شاذ (Flexion/Decorticate)</option>
                                <option value="2">2 - بسط شاذ (Extension/Decerebrate)</option>
                                <option value="1">1 - لا استجابة (None)</option>
                            </select>
                        </div>

                        <div class="col-md-12 border-top pt-2 mt-3">
                            <h6 class="fw-bold text-muted mb-2">توازن السوائل (Fluid Balance - In / Out)</h6>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">محاليل وريدية IV (ml)</label>
                            <input type="number" name="iv_fluids_ml" class="form-control form-control-sm" value="0">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">مشتقات دم (ml)</label>
                            <input type="number" name="blood_products_ml" class="form-control form-control-sm" value="0">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">كمية البول Urine (ml)</label>
                            <input type="number" name="urine_output_ml" class="form-control form-control-sm" value="0">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">مخرجات الدرانق Drains (ml)</label>
                            <input type="number" name="drain_output_ml" class="form-control form-control-sm" value="0">
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-bold">ملاحظات التمريض السريرية</label>
                            <textarea name="clinical_notes" class="form-control" rows="2" placeholder="أي ملاحظات إضافية حول استقرار الحالة أو الاستجابة للأدوية"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-danger px-4">حفظ المؤشرات</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 2. Assign Device Modal -->
<div class="modal fade" id="assignDeviceModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?= BASE_URL ?>/icu/<?= $admission['id'] ?>/device/assign" method="POST">
                <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::generate() ?>">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold"><i class="bi bi-cpu me-1"></i> توصيل جهاز دعم حياة بسرير المريض</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold">اختر الجهاز المتاح <span class="text-danger">*</span></label>
                        <select name="device_id" class="form-select" required>
                            <option value="">-- الأجهزة المتاحة حالياً --</option>
                            <?php foreach ($availableDevices as $dev): ?>
                            <option value="<?= $dev['id'] ?>">
                                [<?= htmlspecialchars($dev['device_type']) ?>] <?= htmlspecialchars($dev['device_code']) ?> - <?= htmlspecialchars($dev['model']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">إعدادات التشغيل الأولية (Settings)</label>
                        <textarea name="settings" class="form-control" rows="3" placeholder="مثال: Mode: PRVC, Rate: 16, PEEP: 8, FiO2: 40%, TV: 450ml"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary px-4">تأكيد التوصيل</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 3. Calculate Score Modal -->
<div class="modal fade" id="calculateScoreModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?= BASE_URL ?>/icu/<?= $admission['id'] ?>/score" method="POST">
                <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::generate() ?>">
                <div class="modal-header bg-info text-dark">
                    <h5 class="modal-title fw-bold"><i class="bi bi-calculator me-1"></i> احتساب مقاييس الخطورة السريرية</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold">نوع المقياس</label>
                        <select name="score_type" id="scoreTypeSelect" class="form-select" onchange="toggleScoreFields()">
                            <option value="SOFA">مقياس فشل الأعضاء المتسلسل (SOFA Score - 0 to 24)</option>
                            <option value="APACHE_II">مقياس التقييم الفسيولوجي والصحي (APACHE II - 0 to 71)</option>
                        </select>
                    </div>

                    <!-- SOFA Fields -->
                    <div id="sofaFields">
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="form-label small">الجهاز التنفسي PaO2/FiO2 (0-4)</label>
                                <input type="number" name="sofa_resp" class="form-control form-control-sm" min="0" max="4" value="0">
                            </div>
                            <div class="col-6">
                                <label class="form-label small">تجلط الدم / الصفائح (0-4)</label>
                                <input type="number" name="sofa_coag" class="form-control form-control-sm" min="0" max="4" value="0">
                            </div>
                            <div class="col-6">
                                <label class="form-label small">الكبد / البيليروبين (0-4)</label>
                                <input type="number" name="sofa_liver" class="form-control form-control-sm" min="0" max="4" value="0">
                            </div>
                            <div class="col-6">
                                <label class="form-label small">القلب والدورة / MAP (0-4)</label>
                                <input type="number" name="sofa_cardio" class="form-control form-control-sm" min="0" max="4" value="0">
                            </div>
                            <div class="col-6">
                                <label class="form-label small">الجهاز العصبي / GCS (0-4)</label>
                                <input type="number" name="sofa_cns" class="form-control form-control-sm" min="0" max="4" value="0">
                            </div>
                            <div class="col-6">
                                <label class="form-label small">الكلى / الكرياتينين (0-4)</label>
                                <input type="number" name="sofa_renal" class="form-control form-control-sm" min="0" max="4" value="0">
                            </div>
                        </div>
                    </div>

                    <!-- APACHE II Fields -->
                    <div id="apacheFields" style="display:none;">
                        <div class="row g-2">
                            <div class="col-12">
                                <label class="form-label small">مجموع النقاط الفسيولوجية الحادة (APS: 0-60)</label>
                                <input type="number" name="apache_aps" class="form-control form-control-sm" min="0" max="60" value="10">
                            </div>
                            <div class="col-6">
                                <label class="form-label small">نقاط العمر (0-6)</label>
                                <input type="number" name="apache_age" class="form-control form-control-sm" min="0" max="6" value="2">
                            </div>
                            <div class="col-6">
                                <label class="form-label small">الأمراض المزمنة (0-5)</label>
                                <input type="number" name="apache_chronic" class="form-control form-control-sm" min="0" max="5" value="0">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-info px-4">حفظ واحتساب النتيجة</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 4. Log Event Modal -->
<div class="modal fade" id="logEventModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?= BASE_URL ?>/icu/<?= $admission['id'] ?>/event" method="POST">
                <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::generate() ?>">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title fw-bold"><i class="bi bi-exclamation-octagon me-1"></i> توثيق إجراء حرج أو حدث إنعاش طارئ</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold">نوع الحدث / الإجراء <span class="text-danger">*</span></label>
                        <select name="event_type" class="form-select" required>
                            <option value="Code Blue">نداء كود أزرق (Code Blue)</option>
                            <option value="Cardiac Arrest">توقف قلب وتنفس (Cardiac Arrest)</option>
                            <option value="Intubation">تنبيب رغامي طارئ (Intubation)</option>
                            <option value="Extubation">نزع الأنبوب الرغامي (Extubation)</option>
                            <option value="Defibrillation">صعق كهربائي / رجفان (Defibrillation)</option>
                            <option value="Central Line Insertion">تركيب قسطرة وريد مركزي (CVC Insertion)</option>
                            <option value="Arterial Line Insertion">تركيب خط شرياني (Arterial Line)</option>
                            <option value="Emergency Resuscitation">إنعاش طارئ (Resuscitation)</option>
                            <option value="Other">إجراء حرج آخر</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">تفاصيل الإجراء والأدوية المستخدمة <span class="text-danger">*</span></label>
                        <textarea name="details" class="form-control" rows="3" required placeholder="مثال: إعطاء أمبولة أدرينالين وعمل CPR لمدة دقيقتين مع عودة الدورة التلقائية (ROSC)"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">نتيجة الإجراء</label>
                        <select name="outcome" class="form-select">
                            <option value="Stabilized">استقرار الحالة (Stabilized / ROSC)</option>
                            <option value="Resolved">تم الإجراء بنجاح تام (Resolved)</option>
                            <option value="Ongoing">المحاولات مستمرة (Ongoing)</option>
                            <option value="Died">وفاة المريض (Died)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-warning px-4">توثيق الحدث</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 5. Discharge / Step-Down Modal -->
<div class="modal fade" id="dischargeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?= BASE_URL ?>/icu/<?= $admission['id'] ?>/discharge" method="POST">
                <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::generate() ?>">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title fw-bold"><i class="bi bi-box-arrow-right me-1"></i> نقل لجناح عام / خروج من العناية المركزة</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold">جهة النقل أو الخروج <span class="text-danger">*</span></label>
                        <select name="discharge_disposition" id="dispositionSelect" class="form-select" onchange="toggleWardBedSelect()">
                            <option value="Ward">نقل إلى قسم التنويم العام (Step-Down to Ward)</option>
                            <option value="Home">خروج للمنزل (Discharge Home)</option>
                            <option value="Other Hospital">تحويل لمستشفى تخصصي آخر</option>
                            <option value="Morgue">وفاة المريض (Morgue)</option>
                        </select>
                    </div>

                    <div class="mb-3" id="wardBedGroup">
                        <label class="form-label fw-bold">اختر سرير التنويم العام الجديد</label>
                        <select name="new_bed_id" class="form-select">
                            <option value="">-- اختر سرير في جناح عام --</option>
                            <?php foreach ($availableBeds as $wb): ?>
                            <option value="<?= $wb['id'] ?>">سرير <?= htmlspecialchars($wb['bed_number']) ?> (غرفة <?= htmlspecialchars($wb['room_number']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">ملخص تقرير الخروج السريري</label>
                        <textarea name="discharge_summary" class="form-control" rows="3" placeholder="استقرار المؤشرات، تحسن وظائف الرئة، التوصيات العلاجية بالجناح العام..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-success px-4">تأكيد الخروج والفوترة</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleScoreFields() {
    var type = document.getElementById('scoreTypeSelect').value;
    document.getElementById('sofaFields').style.display = (type === 'SOFA') ? 'block' : 'none';
    document.getElementById('apacheFields').style.display = (type === 'APACHE_II') ? 'block' : 'none';
}

function toggleWardBedSelect() {
    var disp = document.getElementById('dispositionSelect').value;
    document.getElementById('wardBedGroup').style.display = (disp === 'Ward') ? 'block' : 'none';
}
</script>
