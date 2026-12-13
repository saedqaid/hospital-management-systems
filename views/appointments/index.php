<?php
$baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
?>

<div class="container-fluid py-4" dir="rtl">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h1 class="h3 mb-1 text-gray-800 fw-bold">
                <i class="bi bi-calendar2-check text-primary me-2"></i>إدارة المواعيد
            </h1>
            <p class="text-muted mb-0">عرض وجدولة وإدارة مواعيد المرضى والأطباء</p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= $baseUrl ?>/appointments/create" class="btn btn-primary d-flex align-items-center gap-2 shadow-sm">
                <i class="bi bi-plus-circle"></i>
                <span>حجز موعد جديد</span>
            </a>
        </div>
    </div>

    <!-- Filters Card -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="<?= $baseUrl ?>/appointments" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label for="date_from" class="form-label fw-semibold text-secondary small">من تاريخ</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-calendar"></i></span>
                        <input type="date" class="form-control" id="date_from" name="date_from" 
                               value="<?= htmlspecialchars($filters['date_from'] ?? '') ?>">
                    </div>
                </div>

                <div class="col-md-3">
                    <label for="date_to" class="form-label fw-semibold text-secondary small">إلى تاريخ</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-calendar-event"></i></span>
                        <input type="date" class="form-control" id="date_to" name="date_to" 
                               value="<?= htmlspecialchars($filters['date_to'] ?? '') ?>">
                    </div>
                </div>

                <?php if (empty($isDoctor)): ?>
                <div class="col-md-3">
                    <label for="doctor_id" class="form-label fw-semibold text-secondary small">الطبيب</label>
                    <select class="form-select" id="doctor_id" name="doctor_id">
                        <option value="">جميع الأطباء</option>
                        <?php foreach ($doctors as $doc): ?>
                            <option value="<?= htmlspecialchars((string)$doc['id']) ?>" 
                                <?= (!empty($filters['doctor_id']) && $filters['doctor_id'] == $doc['id']) ? 'selected' : '' ?>>
                                د. <?= htmlspecialchars($doc['first_name'] . ' ' . $doc['last_name']) ?> (<?= htmlspecialchars($doc['specialization'] ?? '') ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <div class="col-md-<?= empty($isDoctor) ? '2' : '4' ?>">
                    <label for="status" class="form-label fw-semibold text-secondary small">الحالة</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">جميع الحالات</option>
                        <option value="scheduled" <?= (!empty($filters['status']) && $filters['status'] === 'scheduled') ? 'selected' : '' ?>>مجدول</option>
                        <option value="confirmed" <?= (!empty($filters['status']) && $filters['status'] === 'confirmed') ? 'selected' : '' ?>>مؤكد</option>
                        <option value="in_progress" <?= (!empty($filters['status']) && $filters['status'] === 'in_progress') ? 'selected' : '' ?>>قيد الكشف</option>
                        <option value="completed" <?= (!empty($filters['status']) && $filters['status'] === 'completed') ? 'selected' : '' ?>>مكتمل</option>
                        <option value="cancelled" <?= (!empty($filters['status']) && $filters['status'] === 'cancelled') ? 'selected' : '' ?>>ملغي</option>
                    </select>
                </div>

                <div class="col-md-<?= empty($isDoctor) ? '1' : '2' ?> d-flex gap-2">
                    <button type="submit" class="btn btn-secondary w-100" title="تصفية">
                        <i class="bi bi-funnel"></i>
                    </button>
                    <a href="<?= $baseUrl ?>/appointments" class="btn btn-outline-secondary" title="إعادة تعيين">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Appointments Table Card -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold text-dark">
                <i class="bi bi-list-task me-2 text-primary"></i>قائمة المواعيد 
                <span class="badge bg-light text-dark ms-2 fw-normal fs-6"><?= count($appointments) ?> موعد</span>
            </h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" style="width: 60px;">#</th>
                            <th>المريض</th>
                            <th>الطبيب المعالج</th>
                            <th>التاريخ</th>
                            <th>الوقت</th>
                            <th>سبب الزيارة</th>
                            <th class="text-center">الحالة</th>
                            <th class="text-center" style="width: 170px;">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($appointments)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-calendar-x fs-1 d-block mb-3 text-secondary"></i>
                                    <span class="fs-5">لا توجد مواعيد مسجلة تطابق معايير البحث</span>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($appointments as $index => $app): ?>
                                <tr>
                                    <td class="text-center text-muted fw-bold"><?= $index + 1 ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-circle bg-primary-subtle text-primary fw-bold rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 38px; height: 38px;">
                                                <i class="bi bi-person"></i>
                                            </div>
                                            <div>
                                                <span class="fw-bold text-dark d-block">
                                                    <?= htmlspecialchars($app['patient_name'] ?? ($app['patient_first_name'] . ' ' . $app['patient_last_name'])) ?>
                                                </span>
                                                <small class="text-muted">
                                                    رقم الملف: <?= htmlspecialchars($app['patient_number'] ?? '---') ?>
                                                    <?php if (!empty($app['patient_phone'])): ?>
                                                        | <i class="bi bi-telephone ms-1"></i><?= htmlspecialchars($app['patient_phone']) ?>
                                                    <?php endif; ?>
                                                </small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="fw-semibold text-dark d-block">
                                            د. <?= htmlspecialchars($app['doctor_name'] ?? ($app['doctor_first_name'] . ' ' . $app['doctor_last_name'])) ?>
                                        </span>
                                        <small class="text-muted">
                                            <?= htmlspecialchars($app['doctor_specialization'] ?? '') ?>
                                            <?php if (!empty($app['department_name'])): ?>
                                                (<?= htmlspecialchars($app['department_name']) ?>)
                                            <?php endif; ?>
                                        </small>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark">
                                            <i class="bi bi-calendar-date text-primary me-1"></i>
                                            <?= htmlspecialchars($app['appointment_date']) ?>
                                        </div>
                                        <?php if ($app['appointment_date'] === date('Y-m-d')): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle small">اليوم</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark">
                                            <i class="bi bi-clock text-secondary me-1"></i>
                                            <?= htmlspecialchars(date('h:i A', strtotime($app['appointment_time']))) ?>
                                        </div>
                                        <small class="text-muted"><?= htmlspecialchars((string)($app['duration_minutes'] ?? 30)) ?> دقيقة</small>
                                    </td>
                                    <td>
                                        <span class="text-truncate d-inline-block" style="max-width: 180px;" title="<?= htmlspecialchars($app['reason'] ?? '') ?>">
                                            <?= htmlspecialchars($app['reason'] ?? '---') ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <?php
                                        $statusClass = 'bg-secondary';
                                        $statusLabel = $app['status'];
                                        switch ($app['status']) {
                                            case 'scheduled':
                                                $statusClass = 'bg-info-subtle text-info border border-info-subtle';
                                                $statusLabel = 'مجدول';
                                                break;
                                            case 'confirmed':
                                                $statusClass = 'bg-primary-subtle text-primary border border-primary-subtle';
                                                $statusLabel = 'مؤكد';
                                                break;
                                            case 'in_progress':
                                                $statusClass = 'bg-warning-subtle text-warning-emphasis border border-warning-subtle';
                                                $statusLabel = 'قيد الكشف';
                                                break;
                                            case 'completed':
                                                $statusClass = 'bg-success-subtle text-success border border-success-subtle';
                                                $statusLabel = 'مكتمل';
                                                break;
                                            case 'cancelled':
                                                $statusClass = 'bg-danger-subtle text-danger border border-danger-subtle';
                                                $statusLabel = 'ملغي';
                                                break;
                                        }
                                        ?>
                                        <span class="badge <?= $statusClass ?> px-3 py-2 fw-semibold">
                                            <?= htmlspecialchars($statusLabel) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group" role="group">
                                            <a href="<?= $baseUrl ?>/appointments/show/<?= $app['id'] ?>" 
                                               class="btn btn-sm btn-outline-info" title="عرض التفاصيل">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="<?= $baseUrl ?>/appointments/edit/<?= $app['id'] ?>" 
                                               class="btn btn-sm btn-outline-primary" title="تعديل">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <?php if ($app['status'] !== 'completed' && $app['status'] !== 'cancelled'): ?>
                                                <a href="<?= $baseUrl ?>/appointments/complete/<?= $app['id'] ?>" 
                                                   class="btn btn-sm btn-outline-success" title="تحديد كمكتمل"
                                                   onclick="return confirm('هل أنت متأكد من إنهاء هذا الموعد وتحديده كمكتمل؟');">
                                                    <i class="bi bi-check2-circle"></i>
                                                </a>
                                                <a href="<?= $baseUrl ?>/appointments/cancel/<?= $app['id'] ?>" 
                                                   class="btn btn-sm btn-outline-danger" title="إلغاء الموعد"
                                                   onclick="return confirm('هل أنت متأكد من رغبتك في إلغاء هذا الموعد؟');">
                                                    <i class="bi bi-x-circle"></i>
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
