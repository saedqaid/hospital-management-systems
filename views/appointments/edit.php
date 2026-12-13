<?php
$baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
?>

<div class="container-fluid py-4" dir="rtl">
    <!-- Breadcrumb & Back -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="<?= $baseUrl ?>/appointments" class="text-decoration-none">المواعيد</a></li>
                    <li class="breadcrumb-item"><a href="<?= $baseUrl ?>/appointments/show/<?= $appointment['id'] ?>" class="text-decoration-none">موعد #<?= $appointment['id'] ?></a></li>
                    <li class="breadcrumb-item active" aria-current="page">تعديل الموعد</li>
                </ol>
            </nav>
            <h1 class="h3 mb-0 text-gray-800 fw-bold">
                <i class="bi bi-pencil-square text-primary me-2"></i>تعديل الموعد #<?= htmlspecialchars((string)$appointment['id']) ?>
            </h1>
        </div>
        <a href="<?= $baseUrl ?>/appointments/show/<?= $appointment['id'] ?>" class="btn btn-outline-secondary d-flex align-items-center gap-2">
            <i class="bi bi-arrow-right"></i>
            <span>العودة للتفاصيل</span>
        </a>
    </div>

    <!-- Form Card -->
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 fw-bold text-dark">
                        <i class="bi bi-calendar2-range text-primary me-2"></i>تحديث بيانات الحجز
                    </h5>
                    <span class="badge bg-light text-secondary border">معرف الموعد: <?= $appointment['id'] ?></span>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="<?= $baseUrl ?>/appointments/update/<?= $appointment['id'] ?>" id="editAppointmentForm">
                        <?= \App\Core\Csrf::tokenField() ?>

                        <div class="row g-4">
                            <!-- Patient Selection -->
                            <div class="col-md-6">
                                <label for="patient_id" class="form-label fw-bold text-dark">
                                    المريض <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                                    <select class="form-select" id="patient_id" name="patient_id" required>
                                        <option value="">-- اختر المريض --</option>
                                        <?php foreach ($patients as $p): ?>
                                            <option value="<?= htmlspecialchars((string)$p['id']) ?>" 
                                                <?= ($appointment['patient_id'] == $p['id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($p['first_name'] . ' ' . $p['last_name']) ?> 
                                                (رقم الملف: <?= htmlspecialchars($p['patient_number'] ?? '---') ?>)
                                                <?= !empty($p['phone']) ? ' - ' . htmlspecialchars($p['phone']) : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Doctor Selection -->
                            <div class="col-md-6">
                                <label for="doctor_id" class="form-label fw-bold text-dark">
                                    الطبيب المعالج <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-person-badge"></i></span>
                                    <select class="form-select" id="doctor_id" name="doctor_id" required>
                                        <option value="">-- اختر الطبيب المعالج --</option>
                                        <?php foreach ($doctors as $d): ?>
                                            <option value="<?= htmlspecialchars((string)$d['id']) ?>" 
                                                <?= ($appointment['doctor_id'] == $d['id']) ? 'selected' : '' ?>>
                                                د. <?= htmlspecialchars($d['first_name'] . ' ' . $d['last_name']) ?>
                                                (<?= htmlspecialchars($d['specialization'] ?? 'عام') ?>)
                                                <?= !empty($d['room_number']) ? ' - عيادة رقم ' . htmlspecialchars($d['room_number']) : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Date -->
                            <div class="col-md-4">
                                <label for="appointment_date" class="form-label fw-bold text-dark">
                                    تاريخ الموعد <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-calendar3"></i></span>
                                    <input type="date" class="form-control" id="appointment_date" name="appointment_date" 
                                           value="<?= htmlspecialchars($appointment['appointment_date']) ?>" required>
                                </div>
                            </div>

                            <!-- Time -->
                            <div class="col-md-4">
                                <label for="appointment_time" class="form-label fw-bold text-dark">
                                    وقت الموعد <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-clock"></i></span>
                                    <input type="time" class="form-control" id="appointment_time" name="appointment_time" 
                                           value="<?= htmlspecialchars(substr($appointment['appointment_time'], 0, 5)) ?>" required>
                                </div>
                            </div>

                            <!-- Duration -->
                            <div class="col-md-4">
                                <label for="duration_minutes" class="form-label fw-bold text-dark">
                                    مدة الكشف (بالدقائق)
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-hourglass-split"></i></span>
                                    <input type="number" class="form-control" id="duration_minutes" name="duration_minutes" 
                                           min="10" max="180" step="5"
                                           value="<?= htmlspecialchars((string)($appointment['duration_minutes'] ?? 30)) ?>">
                                </div>
                            </div>

                            <!-- Status -->
                            <div class="col-md-6">
                                <label for="status" class="form-label fw-bold text-dark">حالة الموعد</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="scheduled" <?= ($appointment['status'] === 'scheduled') ? 'selected' : '' ?>>مجدول</option>
                                    <option value="confirmed" <?= ($appointment['status'] === 'confirmed') ? 'selected' : '' ?>>مؤكد</option>
                                    <option value="in_progress" <?= ($appointment['status'] === 'in_progress') ? 'selected' : '' ?>>قيد الكشف</option>
                                    <option value="completed" <?= ($appointment['status'] === 'completed') ? 'selected' : '' ?>>مكتمل</option>
                                    <option value="cancelled" <?= ($appointment['status'] === 'cancelled') ? 'selected' : '' ?>>ملغي</option>
                                </select>
                            </div>

                            <!-- Reason for visit -->
                            <div class="col-md-12">
                                <label for="reason" class="form-label fw-bold text-dark">
                                    سبب الزيارة / الشكوى الرئيسية
                                </label>
                                <input type="text" class="form-control" id="reason" name="reason" 
                                       placeholder="سبب الزيارة..."
                                       value="<?= htmlspecialchars($appointment['reason'] ?? '') ?>">
                            </div>

                            <!-- Notes -->
                            <div class="col-md-12">
                                <label for="notes" class="form-label fw-bold text-dark">ملاحظات إضافية</label>
                                <textarea class="form-control" id="notes" name="notes" rows="3" 
                                          placeholder="أي ملاحظات هامة للموعد..."><?= htmlspecialchars($appointment['notes'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="d-flex justify-content-between align-items-center">
                            <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteAppointmentModal">
                                <i class="bi bi-trash me-1"></i>حذف الموعد
                            </button>

                            <div class="d-flex gap-2">
                                <a href="<?= $baseUrl ?>/appointments/show/<?= $appointment['id'] ?>" class="btn btn-light px-4">إلغاء</a>
                                <button type="submit" class="btn btn-primary px-5 fw-bold d-flex align-items-center gap-2">
                                    <i class="bi bi-check2"></i>
                                    <span>تحديث بيانات الموعد</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteAppointmentModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-bottom-0">
                <h5 class="modal-title fw-bold text-danger">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>تأكيد حذف الموعد
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                هل أنت متأكد من رغبتك في حذف هذا الموعد نهائياً من قاعدة البيانات؟ لا يمكن التراجع عن هذا الإجراء.
            </div>
            <div class="modal-footer border-top-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">تراجع</button>
                <form method="POST" action="<?= $baseUrl ?>/appointments/delete/<?= $appointment['id'] ?>">
                    <?= \App\Core\Csrf::tokenField() ?>
                    <button type="submit" class="btn btn-danger">تأكيد الحذف</button>
                </form>
            </div>
        </div>
    </div>
</div>
