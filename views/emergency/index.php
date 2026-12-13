<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1 text-danger fw-bold"><i class="bi bi-hospital-fill me-2"></i>قسم الطوارئ والفرز الطبي السريع (Emergency Triage)</h4>
        <p class="text-muted mb-0">لوحة تحكم قسم الحوادث والطوارئ وفق معيار الفرز الطبي العالمي ESI (Emergency Severity Index)</p>
    </div>
    <div>
        <a href="/emergency/create" class="btn btn-danger">
            <i class="bi bi-plus-circle me-1"></i> استقبال وفرز حالة جديدة
        </a>
    </div>
</div>

<!-- Real-Time Triage KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm stat-card">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon bg-secondary bg-opacity-10 text-secondary me-3">
                        <i class="bi bi-people-fill fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small">حالات الطوارئ النشطة</div>
                        <h4 class="fw-bold mb-0 text-dark"><?= number_format($kpis['active_er']) ?></h4>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm stat-card border-start border-danger border-4">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon bg-danger bg-opacity-10 text-danger me-3">
                        <i class="bi bi-exclamation-octagon-fill fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small">إنعاش فوري (Level 1)</div>
                        <h4 class="fw-bold mb-0 text-danger"><?= number_format($kpis['level1_critical']) ?></h4>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm stat-card border-start border-warning border-4">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning me-3">
                        <i class="bi bi-heart-pulse-fill fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small">حالات طارئة حرجة (Level 2)</div>
                        <h4 class="fw-bold mb-0 text-warning"><?= number_format($kpis['level2_emergent']) ?></h4>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm stat-card">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary me-3">
                        <i class="bi bi-calendar-check fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small">إجمالي حالات اليوم</div>
                        <h4 class="fw-bold mb-0 text-primary"><?= number_format($kpis['today_total']) ?></h4>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="/emergency" class="row g-3">
            <div class="col-md-4">
                <label class="form-label small text-muted">البحث</label>
                <input type="text" name="search" class="form-control" placeholder="اسم المريض، رقم الملف، الشكوى..." value="<?= htmlspecialchars($filters['search']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted">مستوى الفرز (Acuity)</label>
                <select name="triage_level" class="form-select">
                    <option value="">جميع المستويات</option>
                    <option value="Level1-Resuscitation" <?= $filters['triage_level'] === 'Level1-Resuscitation' ? 'selected' : '' ?>>المستوى 1: إنعاش فوري (Resuscitation)</option>
                    <option value="Level2-Emergent" <?= $filters['triage_level'] === 'Level2-Emergent' ? 'selected' : '' ?>>المستوى 2: طارئ حرج (Emergent)</option>
                    <option value="Level3-Urgent" <?= $filters['triage_level'] === 'Level3-Urgent' ? 'selected' : '' ?>>المستوى 3: عاجل (Urgent)</option>
                    <option value="Level4-LessUrgent" <?= $filters['triage_level'] === 'Level4-LessUrgent' ? 'selected' : '' ?>>المستوى 4: أقل إلحاحاً (Less Urgent)</option>
                    <option value="Level5-NonUrgent" <?= $filters['triage_level'] === 'Level5-NonUrgent' ? 'selected' : '' ?>>المستوى 5: غير طارئ (Non-Urgent)</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted">حالة المريض في القسم</label>
                <select name="status" class="form-select">
                    <option value="">جميع الحالات النشطة والمنتهية</option>
                    <option value="Triage" <?= $filters['status'] === 'Triage' ? 'selected' : '' ?>>تحت الفرز</option>
                    <option value="Waiting" <?= $filters['status'] === 'Waiting' ? 'selected' : '' ?>>بانتظار الطبيب</option>
                    <option value="Under-Treatment" <?= $filters['status'] === 'Under-Treatment' ? 'selected' : '' ?>>تحت العلاج والملاحظة</option>
                    <option value="Admitted" <?= $filters['status'] === 'Admitted' ? 'selected' : '' ?>>تم التنويم</option>
                    <option value="Discharged" <?= $filters['status'] === 'Discharged' ? 'selected' : '' ?>>غادر القسم (خروج)</option>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i> تصفية</button>
                <a href="/emergency" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- ER Board Table -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">مستوى الفرز</th>
                        <th>المريض</th>
                        <th>طريقة الوصول</th>
                        <th>الشكوى الرئيسية</th>
                        <th>العلامات الحيوية عند الوصول</th>
                        <th>وقت الوصول</th>
                        <th>الحالة الحالية</th>
                        <th class="text-end pe-3">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($visits)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-check-circle display-6 d-block mb-2 text-success"></i>
                                لا توجد حالات طوارئ مطابقة لمعايير البحث في الوقت الحالي.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($visits as $v): ?>
                            <tr>
                                <td class="ps-3">
                                    <?php
                                    $triageColors = [
                                        'Level1-Resuscitation' => 'bg-danger text-white border border-danger',
                                        'Level2-Emergent' => 'bg-warning text-dark',
                                        'Level3-Urgent' => 'bg-primary text-white',
                                        'Level4-LessUrgent' => 'bg-info text-dark',
                                        'Level5-NonUrgent' => 'bg-secondary text-white'
                                    ];
                                    $triageLabels = [
                                        'Level1-Resuscitation' => '1 - إنعاش فوري',
                                        'Level2-Emergent' => '2 - طارئ حرج',
                                        'Level3-Urgent' => '3 - عاجل',
                                        'Level4-LessUrgent' => '4 - غير عاجل',
                                        'Level5-NonUrgent' => '5 - روتيني'
                                    ];
                                    ?>
                                    <span class="badge <?= $triageColors[$v['triage_level']] ?? 'bg-secondary' ?> fs-6 py-2 px-3 fw-bold">
                                        <?= $triageLabels[$v['triage_level']] ?? $v['triage_level'] ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= htmlspecialchars($v['patient_name']) ?></div>
                                    <small class="text-muted">#<?= htmlspecialchars($v['patient_number']) ?> (<?= $v['patient_gender'] === 'Male' ? 'ذكر' : 'أنثى' ?>)</small>
                                </td>
                                <td>
                                    <?php if ($v['arrival_mode'] === 'Ambulance'): ?>
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger">
                                            <i class="bi bi-truck me-1"></i> إسعاف
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-dark border">
                                            <i class="bi bi-person-walking me-1"></i> مراجع مباشر
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td style="max-width: 250px;">
                                    <div class="text-truncate fw-medium text-dark"><?= htmlspecialchars($v['chief_complaint']) ?></div>
                                </td>
                                <td>
                                    <?php if ($v['temperature_c'] || $v['pulse_rate'] || $v['oxygen_saturation']): ?>
                                        <div class="small">
                                            <?php if ($v['systolic_bp']): ?>
                                                <span class="badge bg-light text-dark border me-1">BP: <?= $v['systolic_bp'] ?>/<?= $v['diastolic_bp'] ?></span>
                                            <?php endif; ?>
                                            <?php if ($v['pulse_rate']): ?>
                                                <span class="badge bg-light text-dark border me-1">HR: <?= $v['pulse_rate'] ?> bpm</span>
                                            <?php endif; ?>
                                            <?php if ($v['oxygen_saturation']): ?>
                                                <span class="badge <?= $v['oxygen_saturation'] < 94 ? 'bg-danger text-white' : 'bg-light text-dark border' ?>">SpO2: <?= $v['oxygen_saturation'] ?>%</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted small">لم تقاس بعد</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small class="text-muted"><i class="bi bi-clock me-1"></i><?= date('H:i - Y/m/d', strtotime($v['arrival_datetime'])) ?></small>
                                </td>
                                <td>
                                    <?php
                                    $statusBadges = [
                                        'Triage' => 'bg-info text-dark',
                                        'Waiting' => 'bg-warning text-dark',
                                        'Under-Treatment' => 'bg-primary',
                                        'Admitted' => 'bg-success',
                                        'Discharged' => 'bg-secondary',
                                        'Transferred' => 'bg-dark'
                                    ];
                                    $statusNames = [
                                        'Triage' => 'تحت الفرز',
                                        'Waiting' => 'بانتظار المعاينة',
                                        'Under-Treatment' => 'تحت العلاج',
                                        'Admitted' => 'تم التنويم',
                                        'Discharged' => 'خروج',
                                        'Transferred' => 'تم التحويل'
                                    ];
                                    ?>
                                    <span class="badge <?= $statusBadges[$v['status']] ?? 'bg-secondary' ?>">
                                        <?= $statusNames[$v['status']] ?? $v['status'] ?>
                                    </span>
                                </td>
                                <td class="text-end pe-3">
                                    <a href="/emergency/show?id=<?= $v['id'] ?>" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-clipboard2-pulse me-1"></i> فتح الحالة
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
