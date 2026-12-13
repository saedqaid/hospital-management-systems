<div class="row mb-4 align-items-center">
    <div class="col-md-6">
        <h3 class="fw-bold mb-0 text-dark"><i class="bi bi-activity text-danger me-2"></i> وحدة العناية المركزة (ICU Command Center)</h3>
        <p class="text-muted mb-0">المراقبة اللحظية للحالات الحرجة، أجهزة دعم الحياة، والمؤشرات الحيوية</p>
    </div>
    <div class="col-md-6 text-md-end mt-3 mt-md-0">
        <?php if (\App\Core\Auth::can('icu.admit') || \App\Core\Auth::hasRole(['admin', 'doctor'])): ?>
        <a href="<?= BASE_URL ?>/icu/create" class="btn btn-danger shadow-sm">
            <i class="bi bi-plus-circle me-1"></i> دخول حالة حرجة جديدة
        </a>
        <?php endif; ?>
        <button class="btn btn-outline-secondary shadow-sm" type="button" data-bs-toggle="collapse" data-bs-target="#devicesCatalog">
            <i class="bi bi-cpu me-1"></i> جاهزية الأجهزة (<?= count($availableDevices) ?> متاح)
        </button>
    </div>
</div>

<!-- Stats Bar -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body d-flex align-items-center">
                <div class="rounded-circle bg-danger bg-opacity-10 p-3 text-danger me-3">
                    <i class="bi bi-hospital fs-3"></i>
                </div>
                <div>
                    <h6 class="text-muted mb-1">إجمالي أسرة العناية</h6>
                    <h4 class="fw-bold mb-0"><?= $totalIcuBeds ?> سرير</h4>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body d-flex align-items-center">
                <div class="rounded-circle bg-warning bg-opacity-10 p-3 text-warning me-3">
                    <i class="bi bi-person-fill-exclamation fs-3"></i>
                </div>
                <div>
                    <h6 class="text-muted mb-1">الأسرة المشغولة</h6>
                    <h4 class="fw-bold mb-0"><?= $occupiedIcuBeds ?> حالة</h4>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body d-flex align-items-center">
                <div class="rounded-circle bg-success bg-opacity-10 p-3 text-success me-3">
                    <i class="bi bi-check-circle fs-3"></i>
                </div>
                <div>
                    <h6 class="text-muted mb-1">الأسرة الشاغرة</h6>
                    <h4 class="fw-bold mb-0"><?= $availableIcuBeds ?> سرير</h4>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body d-flex align-items-center">
                <div class="rounded-circle bg-primary bg-opacity-10 p-3 text-primary me-3">
                    <i class="bi bi-lungs fs-3"></i>
                </div>
                <div>
                    <h6 class="text-muted mb-1">على أجهزة التنفس</h6>
                    <h4 class="fw-bold mb-0"><?= $ventilatedCount ?> مريض</h4>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Devices Catalog Collapse -->
<div class="collapse mb-4" id="devicesCatalog">
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white py-3 fw-bold">
            <i class="bi bi-cpu text-primary me-1"></i> الأجهزة والمعدات الطبية المتاحة بوحدة العناية المركزة
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>كود الجهاز</th>
                            <th>نوع الجهاز</th>
                            <th>الموديل</th>
                            <th>الرقم التسلسلي</th>
                            <th>الحالة</th>
                            <th>آخر صيانة</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($availableDevices)): ?>
                        <tr><td colspan="6" class="text-center py-3 text-muted">لا توجد أجهزة شاغرة حالياً</td></tr>
                        <?php else: ?>
                        <?php foreach ($availableDevices as $d): ?>
                        <tr>
                            <td class="fw-bold text-primary"><?= htmlspecialchars($d['device_code']) ?></td>
                            <td><span class="badge bg-secondary"><?= htmlspecialchars($d['device_type']) ?></span></td>
                            <td><?= htmlspecialchars($d['model']) ?></td>
                            <td><?= htmlspecialchars($d['serial_number'] ?? '—') ?></td>
                            <td><span class="badge bg-success">جاهز للتشغيل</span></td>
                            <td><?= htmlspecialchars($d['last_maintenance_date'] ?? 'حديث') ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Active ICU Bed Matrix -->
<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-grid-3x3-gap-fill text-danger me-2"></i> لوحة مراقبة المرضى المقيمين بالعناية</h5>
        <span class="badge bg-danger rounded-pill px-3 py-2"><?= count($activePatients) ?> حالات نشطة</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>السرير / الغرفة</th>
                        <th>المريض</th>
                        <th>الطبيب المعالج</th>
                        <th>دعم التنفس</th>
                        <th>المؤشرات الحيوية اللحظية</th>
                        <th>الأجهزة المتصلة</th>
                        <th>تاريخ الدخول</th>
                        <th class="text-center">إجراء</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($activePatients)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-5">
                            <i class="bi bi-heart-pulse text-muted fs-1 d-block mb-2"></i>
                            <span class="text-muted fw-bold">لا يوجد مرضى منومين بوحدة العناية المركزة حالياً</span>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($activePatients as $pt): ?>
                    <tr>
                        <td>
                            <div class="fw-bold fs-6 text-danger">سرير <?= htmlspecialchars($pt['bed_number']) ?></div>
                            <small class="text-muted">غرفة <?= htmlspecialchars($pt['room_number']) ?></small>
                        </td>
                        <td>
                            <div class="fw-bold"><?= htmlspecialchars($pt['first_name'] . ' ' . $pt['last_name']) ?></div>
                            <small class="text-muted">ملف: <?= htmlspecialchars($pt['patient_number']) ?> | <?= htmlspecialchars($pt['gender']) ?></small>
                        </td>
                        <td>
                            <div class="fw-bold">د. <?= htmlspecialchars($pt['doctor_first_name'] . ' ' . $pt['doctor_last_name']) ?></div>
                        </td>
                        <td>
                            <?php if ($pt['ventilator_status'] === 'Invasive'): ?>
                                <span class="badge bg-danger"><i class="bi bi-lungs-fill me-1"></i> تنفس صناعي اختراقي</span>
                            <?php elseif ($pt['ventilator_status'] === 'Non-Invasive'): ?>
                                <span class="badge bg-warning text-dark"><i class="bi bi-lungs me-1"></i> غير اختراقي (BiPAP)</span>
                            <?php elseif ($pt['ventilator_status'] === 'Weaning'): ?>
                                <span class="badge bg-info text-dark"><i class="bi bi-arrow-repeat me-1"></i> مرحلة الفطام</span>
                            <?php else: ?>
                                <span class="badge bg-light text-dark border">بدون جهاز تنفس</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="d-flex gap-2 flex-wrap">
                                <?php if ($pt['latest_hr']): ?>
                                    <span class="badge bg-secondary" title="Heart Rate"><i class="bi bi-heart-pulse text-danger"></i> <?= $pt['latest_hr'] ?> bpm</span>
                                <?php endif; ?>
                                <?php if ($pt['latest_sbp'] && $pt['latest_dbp']): ?>
                                    <span class="badge bg-secondary" title="Blood Pressure"><i class="bi bi-speedometer2"></i> <?= $pt['latest_sbp'] ?>/<?= $pt['latest_dbp'] ?></span>
                                <?php endif; ?>
                                <?php if ($pt['latest_map']): ?>
                                    <span class="badge <?= $pt['latest_map'] < 65 ? 'bg-danger' : 'bg-success' ?>" title="Mean Arterial Pressure">MAP <?= $pt['latest_map'] ?></span>
                                <?php endif; ?>
                                <?php if ($pt['latest_spo2']): ?>
                                    <span class="badge <?= $pt['latest_spo2'] < 90 ? 'bg-danger' : 'bg-primary' ?>" title="Oxygen Saturation">SpO2 <?= $pt['latest_spo2'] ?>%</span>
                                <?php endif; ?>
                                <?php if ($pt['latest_gcs']): ?>
                                    <span class="badge <?= $pt['latest_gcs'] <= 8 ? 'bg-danger' : 'bg-info text-dark' ?>" title="GCS Score">GCS <?= $pt['latest_gcs'] ?>/15</span>
                                <?php endif; ?>
                                <?php if (!$pt['latest_hr'] && !$pt['latest_map']): ?>
                                    <small class="text-muted">في انتظار القراءات الأولى</small>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">
                                <i class="bi bi-cpu text-primary me-1"></i> <?= $pt['attached_devices_count'] ?> أجهزة
                            </span>
                        </td>
                        <td>
                            <small><?= date('Y-m-d H:i', strtotime($pt['admission_date'])) ?></small>
                        </td>
                        <td class="text-center">
                            <a href="<?= BASE_URL ?>/icu/<?= $pt['id'] ?>" class="btn btn-sm btn-primary shadow-sm">
                                <i class="bi bi-display me-1"></i> شاشة المراقبة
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
