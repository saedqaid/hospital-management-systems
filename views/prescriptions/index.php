<?php
$baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
?>

<div class="container-fluid py-4" dir="rtl">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h1 class="h3 mb-1 text-gray-800 fw-bold">
                <i class="bi bi-file-earmark-medical text-primary me-2"></i>إدارة الوصفات الطبية
            </h1>
            <p class="text-muted mb-0">سجل الوصفات الدوائية الصادرة، وصرف الأدوية للمرضى</p>
        </div>
        <?php if ($userRole === 'doctor' || $userRole === 'admin'): ?>
            <a href="<?= $baseUrl ?>/prescriptions/create" class="btn btn-primary d-flex align-items-center gap-2 shadow-sm">
                <i class="bi bi-plus-circle"></i>
                <span>تحرير وصفة طبية جديدة</span>
            </a>
        <?php endif; ?>
    </div>

    <!-- Filters Card -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="<?= $baseUrl ?>/prescriptions" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label for="search" class="form-label fw-semibold text-secondary small">بحث بالاسم أو التشخيص</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                        <input type="text" class="form-control" id="search" name="search" 
                               placeholder="اسم المريض، رقم الملف، التشخيص..."
                               value="<?= htmlspecialchars($filters['search'] ?? '') ?>">
                    </div>
                </div>

                <div class="col-md-2">
                    <label for="date_from" class="form-label fw-semibold text-secondary small">من تاريخ</label>
                    <input type="date" class="form-control" id="date_from" name="date_from" 
                           value="<?= htmlspecialchars($filters['date_from'] ?? '') ?>">
                </div>

                <div class="col-md-2">
                    <label for="date_to" class="form-label fw-semibold text-secondary small">إلى تاريخ</label>
                    <input type="date" class="form-control" id="date_to" name="date_to" 
                           value="<?= htmlspecialchars($filters['date_to'] ?? '') ?>">
                </div>

                <?php if ($userRole !== 'doctor'): ?>
                <div class="col-md-2">
                    <label for="doctor_id" class="form-label fw-semibold text-secondary small">الطبيب المعالج</label>
                    <select class="form-select" id="doctor_id" name="doctor_id">
                        <option value="">جميع الأطباء</option>
                        <?php foreach ($doctors as $doc): ?>
                            <option value="<?= htmlspecialchars((string)$doc['id']) ?>" 
                                <?= (!empty($filters['doctor_id']) && $filters['doctor_id'] == $doc['id']) ? 'selected' : '' ?>>
                                د. <?= htmlspecialchars($doc['first_name'] . ' ' . $doc['last_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <div class="col-md-<?= ($userRole === 'doctor') ? '3' : '2' ?>">
                    <label for="status" class="form-label fw-semibold text-secondary small">الحالة</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">جميع الحالات</option>
                        <option value="active" <?= (!empty($filters['status']) && $filters['status'] === 'active') ? 'selected' : '' ?>>نشطة (بانتظار الصرف)</option>
                        <option value="dispensed" <?= (!empty($filters['status']) && $filters['status'] === 'dispensed') ? 'selected' : '' ?>>تم الصرف</option>
                        <option value="cancelled" <?= (!empty($filters['status']) && $filters['status'] === 'cancelled') ? 'selected' : '' ?>>ملغاة</option>
                    </select>
                </div>

                <div class="col-md-1 d-flex gap-2">
                    <button type="submit" class="btn btn-secondary w-100" title="تصفية">
                        <i class="bi bi-funnel"></i>
                    </button>
                    <a href="<?= $baseUrl ?>/prescriptions" class="btn btn-outline-secondary" title="إعادة تعيين">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Prescriptions Table Card -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold text-dark">
                <i class="bi bi-list-ul me-2 text-primary"></i>سجل الوصفات
                <span class="badge bg-light text-dark ms-2 fw-normal fs-6"><?= count($prescriptions) ?> وصفة</span>
            </h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" style="width: 80px;">رقم الوصفة</th>
                            <th>المريض</th>
                            <th>الطبيب المعالج</th>
                            <th>التشخيص السريري</th>
                            <th>تاريخ الإصدار</th>
                            <th class="text-center">الأدوية</th>
                            <th class="text-center">الحالة</th>
                            <th class="text-center" style="width: 140px;">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($prescriptions)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-prescription2 fs-1 d-block mb-3 text-secondary"></i>
                                    <span class="fs-5">لا توجد وصفات طبية مسجلة وفقاً لمعايير البحث</span>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($prescriptions as $p): ?>
                                <tr>
                                    <td class="text-center fw-bold text-secondary">
                                        #<?= htmlspecialchars((string)$p['id']) ?>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-circle bg-info-subtle text-info fw-bold rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 38px; height: 38px;">
                                                <i class="bi bi-person-fill"></i>
                                            </div>
                                            <div>
                                                <span class="fw-bold text-dark d-block">
                                                    <?= htmlspecialchars($p['patient_name'] ?? ($p['patient_first_name'] . ' ' . $p['last_name'])) ?>
                                                </span>
                                                <small class="text-muted">ملف رقم: <?= htmlspecialchars($p['patient_number'] ?? '---') ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="fw-semibold text-dark d-block">
                                            د. <?= htmlspecialchars($p['doctor_name'] ?? ($p['doctor_first_name'] . ' ' . $p['doctor_last_name'])) ?>
                                        </span>
                                        <small class="text-muted"><?= htmlspecialchars($p['doctor_specialization'] ?? '') ?></small>
                                    </td>
                                    <td>
                                        <span class="fw-semibold text-dark text-truncate d-inline-block" style="max-width: 200px;" title="<?= htmlspecialchars($p['diagnosis']) ?>">
                                            <?= htmlspecialchars($p['diagnosis']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <i class="bi bi-calendar-check text-secondary me-1"></i>
                                        <?= htmlspecialchars($p['issued_date']) ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-dark border">
                                            <i class="bi bi-capsule me-1 text-primary"></i><?= htmlspecialchars((string)($p['items_count'] ?? 0)) ?> أصناف
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <?php
                                        $badgeClass = 'bg-secondary';
                                        $statusText = $p['status'];
                                        switch ($p['status']) {
                                            case 'active':
                                                $badgeClass = 'bg-warning-subtle text-warning-emphasis border border-warning-subtle';
                                                $statusText = 'نشطة (بانتظار الصرف)';
                                                break;
                                            case 'dispensed':
                                                $badgeClass = 'bg-success-subtle text-success border border-success-subtle';
                                                $statusText = 'تم الصرف';
                                                break;
                                            case 'cancelled':
                                                $badgeClass = 'bg-danger-subtle text-danger border border-danger-subtle';
                                                $statusText = 'ملغاة';
                                                break;
                                        }
                                        ?>
                                        <span class="badge <?= $badgeClass ?> px-3 py-2 fw-semibold">
                                            <?= htmlspecialchars($statusText) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group" role="group">
                                            <a href="<?= $baseUrl ?>/prescriptions/show/<?= $p['id'] ?>" 
                                               class="btn btn-sm btn-outline-info" title="عرض الوصفة وطباعتها">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <?php if (($userRole === 'pharmacist' || $userRole === 'admin') && $p['status'] === 'active'): ?>
                                                <a href="<?= $baseUrl ?>/prescriptions/dispense/<?= $p['id'] ?>" 
                                                   class="btn btn-sm btn-outline-success" title="صرف الدواء الآن"
                                                   onclick="return confirm('هل تؤكد صرف جميع الأدوية المذكورة في هذه الوصفة للمريض؟');">
                                                    <i class="bi bi-check2-all"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
