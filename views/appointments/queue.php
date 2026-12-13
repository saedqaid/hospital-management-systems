<?php
$baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
?>

<div class="container-fluid py-4" dir="rtl">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h1 class="h3 mb-1 text-gray-800 fw-bold">
                <i class="bi bi-people-fill text-primary me-2"></i>شاشة طابور الانتظار بالعيادات
            </h1>
            <p class="text-muted small mb-0">متابعة فورية لتسلسل المرضى ودخول غرف الكشف</p>
        </div>
        <div>
            <a href="<?= $baseUrl ?>/appointments" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-right me-1"></i>العودة لجدول المواعيد
            </a>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" action="<?= $baseUrl ?>/appointments/queue" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small fw-bold">اختر العيادة / الطبيب:</label>
                    <select name="doctor_id" class="form-select" onchange="this.form.submit()">
                        <?php foreach ($doctors as $doc): ?>
                            <option value="<?= $doc['id'] ?>" <?= $selectedDoctorId == $doc['id'] ? 'selected' : '' ?>>
                                د. <?= htmlspecialchars($doc['first_name'] . ' ' . $doc['last_name']) ?> (<?= htmlspecialchars($doc['specialization'] ?? '') ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">تاريخ الطابور:</label>
                    <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($selectedDate) ?>" onchange="this.form.submit()">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-arrow-clockwise me-1"></i>تحديث القائمة
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Live Queue Board -->
    <div class="row g-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold text-dark">
                        <i class="bi bi-ticket-detailed text-primary me-2"></i>قائمة المرضى في الانتظار (<?= count($queue) ?> مريض)
                    </h5>
                    <span class="badge bg-success-subtle text-success border px-3 py-1">طابور اليوم نشط</span>
                </div>
                <div class="card-body p-0">
                    <?php if (!empty($queue)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center" style="width: 100px;">رقم الدور</th>
                                        <th>اسم المريض</th>
                                        <th>رقم الملف</th>
                                        <th>وقت الموعد</th>
                                        <th>سبب الزيارة</th>
                                        <th class="text-center">حالة الانتظار</th>
                                        <th class="text-center">الإجراء</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($queue as $q): ?>
                                        <tr class="<?= $q['status'] === 'In-Consultation' ? 'table-warning' : '' ?>">
                                            <td class="text-center">
                                                <span class="badge bg-dark text-white rounded-circle p-3 fs-5" style="width: 48px; height: 48px; display: inline-flex; align-items: center; justify-content: center;">
                                                    <?= $q['queue_number'] ?>
                                                </span>
                                            </td>
                                            <td class="fw-bold fs-6">
                                                <?= htmlspecialchars($q['patient_name']) ?>
                                            </td>
                                            <td class="font-monospace text-muted">
                                                <?= htmlspecialchars($q['patient_number']) ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($q['appointment_time'] ?? '-') ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($q['reason'] ?? 'فحص عام') ?>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($q['status'] === 'Waiting'): ?>
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2">
                                                        <i class="bi bi-hourglass-split me-1"></i>في صالة الانتظار
                                                    </span>
                                                <?php elseif ($q['status'] === 'In-Consultation'): ?>
                                                    <span class="badge bg-primary text-white px-3 py-2 animate-pulse">
                                                        <i class="bi bi-heart-pulse me-1"></i>داخل غرفة الكشف
                                                    </span>
                                                <?php elseif ($q['status'] === 'Completed'): ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">
                                                        <i class="bi bi-check-circle me-1"></i>اكتمل الكشف
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-light text-dark border px-3 py-2">
                                                        <?= htmlspecialchars($q['status']) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <?php if (!empty($q['appointment_id'])): ?>
                                                    <a href="<?= $baseUrl ?>/appointments/show/<?= $q['appointment_id'] ?>" class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-folder2-open me-1"></i>فتح الملف
                                                    </a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-ticket-perforated fs-1 d-block mb-2 text-secondary opacity-50"></i>
                            <h5>لا يوجد مرضى في طابور الانتظار لهذا الطبيب اليوم</h5>
                            <p class="small">يتم إدراج المرضى في الطابور تلقائياً بمجرد تسجيل الوصول (Check-In) بالاستقبال.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
