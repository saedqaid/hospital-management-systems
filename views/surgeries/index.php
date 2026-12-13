<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1 text-primary fw-bold"><i class="bi bi-heart-pulse-fill me-2"></i>جدول غرف العمليات الجراحية</h4>
        <p class="text-muted mb-0">إدارة جدول العمليات، حجز غرف العمليات ومتابعة التقارير الجراحية</p>
    </div>
    <div>
        <a href="/surgeries/create" class="btn btn-primary">
            <i class="bi bi-calendar-plus me-1"></i> جدولة عملية جديدة
        </a>
    </div>
</div>

<!-- Filter card -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="/surgeries" class="row g-3">
            <div class="col-md-3">
                <label class="form-label small text-muted">البحث</label>
                <input type="text" name="search" class="form-control" placeholder="اسم المريض، العملية، رقم الجراحة..." value="<?= htmlspecialchars($filters['search']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted">غرفة العمليات</label>
                <select name="theatre_id" class="form-select">
                    <option value="">جميع غرف العمليات</option>
                    <?php foreach ($theatres as $t): ?>
                        <option value="<?= $t['id'] ?>" <?= $filters['theatre_id'] == $t['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($t['name']) ?> (<?= $t['room_number'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted">التاريخ</label>
                <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($filters['date']) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted">الحالة</label>
                <select name="status" class="form-select">
                    <option value="">جميع الحالات</option>
                    <option value="Scheduled" <?= $filters['status'] === 'Scheduled' ? 'selected' : '' ?>>مجدولة</option>
                    <option value="In-Progress" <?= $filters['status'] === 'In-Progress' ? 'selected' : '' ?>>جارية الآن</option>
                    <option value="Completed" <?= $filters['status'] === 'Completed' ? 'selected' : '' ?>>مكتملة</option>
                    <option value="Cancelled" <?= $filters['status'] === 'Cancelled' ? 'selected' : '' ?>>ملغاة</option>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i> تصفية</button>
                <a href="/surgeries" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Surgeries Table -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">رقم العملية</th>
                        <th>المريض</th>
                        <th>اسم الإجراء الجراحي</th>
                        <th>غرفة العمليات</th>
                        <th>الجراح الرئيسي</th>
                        <th>الموعد والتوقيت</th>
                        <th>الحالة</th>
                        <th class="text-end pe-3">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($surgeries)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-clipboard-x display-6 d-block mb-2 text-secondary"></i>
                                لا توجد عمليات جراحية مسجلة مطابقة لمعايير البحث.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($surgeries as $surg): ?>
                            <tr>
                                <td class="ps-3 fw-bold text-primary">
                                    <?= htmlspecialchars($surg['surgery_number']) ?>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= htmlspecialchars($surg['patient_name']) ?></div>
                                    <small class="text-muted">#<?= htmlspecialchars($surg['patient_number']) ?></small>
                                </td>
                                <td>
                                    <span class="fw-medium text-dark"><?= htmlspecialchars($surg['procedure_name']) ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">
                                        <i class="bi bi-door-closed me-1"></i><?= htmlspecialchars($surg['theatre_name']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="text-secondary"><i class="bi bi-person-badge me-1"></i>د. <?= htmlspecialchars($surg['lead_surgeon_name']) ?></div>
                                </td>
                                <td>
                                    <div><i class="bi bi-calendar3 me-1 text-muted"></i><?= date('Y-m-d', strtotime($surg['scheduled_date'])) ?></div>
                                    <small class="text-muted"><i class="bi bi-clock me-1"></i><?= substr($surg['scheduled_start_time'], 0, 5) ?> - <?= substr($surg['scheduled_end_time'], 0, 5) ?></small>
                                </td>
                                <td>
                                    <?php
                                    $statusBadges = [
                                        'Scheduled' => 'bg-info text-dark',
                                        'In-Progress' => 'bg-warning text-dark animate-pulse',
                                        'Completed' => 'bg-success',
                                        'Cancelled' => 'bg-danger',
                                        'Postponed' => 'bg-secondary'
                                    ];
                                    $statusNames = [
                                        'Scheduled' => 'مجدولة',
                                        'In-Progress' => 'جارية الآن',
                                        'Completed' => 'مكتملة',
                                        'Cancelled' => 'ملغاة',
                                        'Postponed' => 'مؤجلة'
                                    ];
                                    ?>
                                    <span class="badge <?= $statusBadges[$surg['status']] ?? 'bg-secondary' ?>">
                                        <?= $statusNames[$surg['status']] ?? $surg['status'] ?>
                                    </span>
                                </td>
                                <td class="text-end pe-3">
                                    <a href="/surgeries/show?id=<?= $surg['id'] ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-file-earmark-medical me-1"></i> تفاصيل العملية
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
