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
                    <li class="breadcrumb-item active" aria-current="page">حجز موعد جديد</li>
                </ol>
            </nav>
            <h1 class="h3 mb-0 text-gray-800 fw-bold">
                <i class="bi bi-calendar-plus text-primary me-2"></i>حجز موعد جديد
            </h1>
        </div>
        <a href="<?= $baseUrl ?>/appointments" class="btn btn-outline-secondary d-flex align-items-center gap-2">
            <i class="bi bi-arrow-right"></i>
            <span>العودة للمواعيد</span>
        </a>
    </div>

    <!-- Form Card -->
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="card-title mb-0 fw-bold text-dark">
                        <i class="bi bi-info-circle text-primary me-2"></i>بيانات الموعد الطبي
                    </h5>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="<?= $baseUrl ?>/appointments/store" id="appointmentForm">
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
                                            <?php 
                                            $pId = $p['id'];
                                            $isSelected = (isset($old['patient_id']) && $old['patient_id'] == $pId) || 
                                                          (isset($selectedPatientId) && $selectedPatientId == $pId);
                                            ?>
                                            <option value="<?= htmlspecialchars((string)$pId) ?>" <?= $isSelected ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($p['first_name'] . ' ' . $p['last_name']) ?> 
                                                (رقم الملف: <?= htmlspecialchars($p['patient_number'] ?? '---') ?>)
                                                <?= !empty($p['phone']) ? ' - ' . htmlspecialchars($p['phone']) : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-text">اختر المريض المسجل بالنظام أو قم بتسجيل مريض جديد أولاً</div>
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
                                            <?php 
                                            $dId = $d['id'];
                                            $isSelected = (isset($old['doctor_id']) && $old['doctor_id'] == $dId) || 
                                                          (isset($selectedDoctorId) && $selectedDoctorId == $dId);
                                            ?>
                                            <option value="<?= htmlspecialchars((string)$dId) ?>" <?= $isSelected ? 'selected' : '' ?>>
                                                د. <?= htmlspecialchars($d['first_name'] . ' ' . $d['last_name']) ?>
                                                (<?= htmlspecialchars($d['specialization'] ?? 'عام') ?>)
                                                <?= !empty($d['room_number']) ? ' - عيادة رقم ' . htmlspecialchars($d['room_number']) : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-text">حدد الطبيب المختص لإجراء المعاينة</div>
                            </div>

                            <!-- Date -->
                            <div class="col-md-4">
                                <label for="appointment_date" class="form-label fw-bold text-dark">
                                    تاريخ الموعد <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-calendar3"></i></span>
                                    <input type="date" class="form-control" id="appointment_date" name="appointment_date" 
                                           min="<?= date('Y-m-d') ?>"
                                           value="<?= htmlspecialchars($old['appointment_date'] ?? date('Y-m-d')) ?>" required>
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
                                           value="<?= htmlspecialchars($old['appointment_time'] ?? '09:00') ?>" required>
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
                                           value="<?= htmlspecialchars($old['duration_minutes'] ?? '30') ?>">
                                </div>
                                <div class="form-text">المدة الافتراضية 30 دقيقة</div>
                            </div>

                            <!-- Status -->
                            <div class="col-md-6">
                                <label for="status" class="form-label fw-bold text-dark">حالة الموعد</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="scheduled" <?= (isset($old['status']) && $old['status'] === 'scheduled') ? 'selected' : '' ?>>مجدول</option>
                                    <option value="confirmed" <?= (isset($old['status']) && $old['status'] === 'confirmed') ? 'selected' : '' ?>>مؤكد</option>
                                </select>
                            </div>

                            <!-- Reason for visit -->
                            <div class="col-md-12">
                                <label for="reason" class="form-label fw-bold text-dark">
                                    سبب الزيارة / الشكوى الرئيسية
                                </label>
                                <input type="text" class="form-control" id="reason" name="reason" 
                                       placeholder="مثال: فحص دوري، ألم في المفاصل، متابعة ضغط الدم..."
                                       value="<?= htmlspecialchars($old['reason'] ?? '') ?>">
                            </div>

                            <!-- Notes -->
                            <div class="col-md-12">
                                <label for="notes" class="form-label fw-bold text-dark">ملاحظات إضافية</label>
                                <textarea class="form-control" id="notes" name="notes" rows="3" 
                                          placeholder="أي ملاحظات هامة للموعد أو متطلبات خاصة للمريض..."><?= htmlspecialchars($old['notes'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="d-flex justify-content-end gap-2">
                            <a href="<?= $baseUrl ?>/appointments" class="btn btn-light px-4">إلغاء</a>
                            <button type="submit" class="btn btn-primary px-5 fw-bold d-flex align-items-center gap-2">
                                <i class="bi bi-check-circle"></i>
                                <span>حفظ وتأكيد الموعد</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
