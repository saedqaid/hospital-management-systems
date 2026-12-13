<div class="container-fluid py-2">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-droplet-half text-primary me-2"></i>قسم التحاليل والمختبر الطبي</h3>
            <p class="text-muted mb-0">إدارة ومتابعة طلبات الفحوصات المخبرية وإدخال النتائج</p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/laboratory/create" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1"></i> طلب فحص جديد
            </a>
        </div>
    </div>

    <!-- Status Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm border-start border-primary border-4">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-bold">إجمالي الفحوصات</span>
                            <h3 class="fw-bold mb-0 mt-1"><?= (int)$statusCounts['total'] ?></h3>
                        </div>
                        <div class="bg-primary-subtle text-primary p-3 rounded-circle">
                            <i class="bi bi-journal-medical fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm border-start border-warning border-4">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-bold">قيد الانتظار</span>
                            <h3 class="fw-bold mb-0 mt-1 text-warning"><?= (int)$statusCounts['pending'] ?></h3>
                        </div>
                        <div class="bg-warning-subtle text-warning p-3 rounded-circle">
                            <i class="bi bi-hourglass-split fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm border-start border-success border-4">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-bold">فحوصات مكتملة</span>
                            <h3 class="fw-bold mb-0 mt-1 text-success"><?= (int)$statusCounts['completed'] ?></h3>
                        </div>
                        <div class="bg-success-subtle text-success p-3 rounded-circle">
                            <i class="bi bi-check2-circle fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm border-start border-danger border-4">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-bold">عاجلة / طارئة معلقة</span>
                            <h3 class="fw-bold mb-0 mt-1 text-danger"><?= (int)$statusCounts['urgent_pending'] ?></h3>
                        </div>
                        <div class="bg-danger-subtle text-danger p-3 rounded-circle">
                            <i class="bi bi-exclamation-diamond fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form action="<?= BASE_URL ?>/laboratory" method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-bold">البحث (رقم/اسم المريض، نوع الفحص)</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="اسم المريض، الرقم الطبي، اسم الفحص..." value="<?= htmlspecialchars($filters['search'] ?? '') ?>">
                    </div>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-bold">حالة الطلب</label>
                    <select name="status" class="form-select">
                        <option value="">-- جميع الحالات --</option>
                        <option value="Pending" <?= ($filters['status'] === 'Pending') ? 'selected' : '' ?>>قيد الانتظار (Pending)</option>
                        <option value="In-Progress" <?= ($filters['status'] === 'In-Progress') ? 'selected' : '' ?>>قيد التنفيذ (In-Progress)</option>
                        <option value="Completed" <?= ($filters['status'] === 'Completed') ? 'selected' : '' ?>>مكتمل (Completed)</option>
                        <option value="Cancelled" <?= ($filters['status'] === 'Cancelled') ? 'selected' : '' ?>>ملغي (Cancelled)</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label small fw-bold">درجة الأولوية</label>
                    <select name="priority" class="form-select">
                        <option value="">-- جميع الأولويات --</option>
                        <option value="Routine" <?= ($filters['priority'] === 'Routine') ? 'selected' : '' ?>>عادية (Routine)</option>
                        <option value="Urgent" <?= ($filters['priority'] === 'Urgent') ? 'selected' : '' ?>>عاجلة (Urgent)</option>
                        <option value="Stat" <?= ($filters['priority'] === 'Stat') ? 'selected' : '' ?>>طارئة وفورية (Stat)</option>
                    </select>
                </div>

                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-secondary w-100">
                        <i class="bi bi-funnel me-1"></i> تصفية
                    </button>
                    <?php if (!empty($filters['search']) || !empty($filters['status']) || !empty($filters['priority']) || !empty($filterDoctor)): ?>
                        <a href="<?= BASE_URL ?>/laboratory" class="btn btn-outline-secondary" title="إعادة ضبط">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    <?php endif; ?>
                </div>

                <?php if (\App\Core\Auth::role() === 'doctor'): ?>
                    <div class="col-12 mt-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="my_requests" value="1" id="myRequestsCheck" <?= !empty($filterDoctor) ? 'checked' : '' ?> onchange="this.form.submit()">
                            <label class="form-check-label fw-bold" for="myRequestsCheck">
                                عرض الفحوصات الخاصة بمرضاي فقط
                            </label>
                        </div>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Requests Table Card -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-bold"><i class="bi bi-table me-2"></i>قائمة طلبات الفحص المخبري (<?= count($requests) ?>)</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col">المريض</th>
                        <th scope="col">الفحص المطلوب</th>
                        <th scope="col">الطبيب الطالب</th>
                        <th scope="col">تاريخ الطلب</th>
                        <th scope="col">الأولوية</th>
                        <th scope="col">الحالة</th>
                        <th scope="col">النتيجة</th>
                        <th scope="col" class="text-center">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($requests)): ?>
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-droplet fs-1 d-block mb-2"></i>
                                لا توجد طلبات فحص مخبري مطابقة
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($requests as $req): ?>
                            <tr>
                                <td>
                                    <span class="fw-bold text-dark">#<?= (int)$req['id'] ?></span>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark">
                                        <?= htmlspecialchars($req['patient_first_name'] . ' ' . $req['patient_last_name']) ?>
                                    </div>
                                    <small class="text-muted">
                                        <i class="bi bi-person-vcard me-1"></i><?= htmlspecialchars($req['patient_number']) ?>
                                    </small>
                                </td>
                                <td>
                                    <div class="fw-bold"><?= htmlspecialchars($req['test_name']) ?></div>
                                    <span class="badge bg-light text-secondary border">
                                        <?= htmlspecialchars($req['test_category'] ?? 'عام') ?>
                                    </span>
                                </td>
                                <td>
                                    <div>د. <?= htmlspecialchars($req['doctor_first_name'] . ' ' . $req['doctor_last_name']) ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($req['doctor_specialization']) ?></small>
                                </td>
                                <td>
                                    <div><?= htmlspecialchars(date('d/m/Y', strtotime($req['requested_date']))) ?></div>
                                </td>
                                <td>
                                    <?php if ($req['priority'] === 'Stat'): ?>
                                        <span class="badge bg-danger text-white"><i class="bi bi-lightning-fill me-1"></i>طارئة فورا (Stat)</span>
                                    <?php elseif ($req['priority'] === 'Urgent'): ?>
                                        <span class="badge bg-warning text-dark"><i class="bi bi-exclamation-triangle-fill me-1"></i>عاجلة (Urgent)</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary">عادية (Routine)</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($req['status'] === 'Completed'): ?>
                                        <span class="badge bg-success"><i class="bi bi-check2 me-1"></i>مكتمل</span>
                                    <?php elseif ($req['status'] === 'In-Progress'): ?>
                                        <span class="badge bg-info text-dark"><i class="bi bi-gear-wide-connected me-1"></i>قيد التحليل</span>
                                    <?php elseif ($req['status'] === 'Cancelled'): ?>
                                        <span class="badge bg-secondary">ملغي</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>قيد الانتظار</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($req['result_id'])): ?>
                                        <?php if (!empty($req['is_abnormal'])): ?>
                                            <span class="badge bg-danger-subtle text-danger border border-danger">
                                                <i class="bi bi-exclamation-circle-fill me-1"></i>غير طبيعي
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-success-subtle text-success border border-success">
                                                <i class="bi bi-check-circle-fill me-1"></i>طبيعي
                                            </span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted small">لم تُسجل</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <a href="<?= BASE_URL ?>/laboratory/<?= (int)$req['id'] ?>" class="btn btn-sm btn-outline-primary" title="عرض التفاصيل وإدخال النتيجة">
                                        <i class="bi bi-eye me-1"></i> عرض التفاصيل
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
