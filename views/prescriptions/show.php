<?php
$baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
?>

<div class="container-fluid py-4" dir="rtl">
    <!-- Header & Action Buttons (Hidden on Print) -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2 d-print-none">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="<?= $baseUrl ?>/prescriptions" class="text-decoration-none">الوصفات الطبية</a></li>
                    <li class="breadcrumb-item active" aria-current="page">وصفة طبية #<?= htmlspecialchars((string)$prescription['id']) ?></li>
                </ol>
            </nav>
            <h1 class="h3 mb-0 text-gray-800 fw-bold">
                <i class="bi bi-file-earmark-medical text-primary me-2"></i>تفاصيل الوصفة الطبية #<?= htmlspecialchars((string)$prescription['id']) ?>
            </h1>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="<?= $baseUrl ?>/prescriptions" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-right me-1"></i>العودة للقائمة
            </a>

            <?php if (($userRole === 'pharmacist' || $userRole === 'admin') && in_array(strtolower($prescription['status']), ['active', 'scheduled'])): ?>
                <a href="<?= $baseUrl ?>/prescriptions/dispense/<?= $prescription['id'] ?>" 
                   class="btn btn-success d-flex align-items-center gap-2"
                   onclick="return confirm('هل تؤكد صرف هذه الأدوية للمريض وتحديث كميات المخزون في الصيدلية؟');">
                    <i class="bi bi-check2-all"></i>
                    <span>صرف الأدوية للمريض</span>
                </a>
            <?php endif; ?>


            <button type="button" class="btn btn-primary d-flex align-items-center gap-2" onclick="window.print()">
                <i class="bi bi-printer"></i>
                <span>طباعة الوصفة (Rx)</span>
            </button>
        </div>
    </div>

    <!-- Main Printable Prescription Sheet -->
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card border shadow-sm p-4 p-md-5 bg-white prescription-card">
                <!-- Hospital / Clinic Printable Header -->
                <div class="border-bottom pb-4 mb-4">
                    <div class="row align-items-center">
                        <div class="col-sm-7 text-start">
                            <h2 class="fw-bold text-primary mb-1">
                                <i class="bi bi-hospital me-2"></i>مستشفى الشفاء التخصصي
                            </h2>
                            <p class="text-muted mb-0 small">قسم العيادات الخارجية والاستشارات الطبية</p>
                            <p class="text-muted mb-0 small">هاتف: 011-4567890 | البريد: info@hospital.com</p>
                        </div>
                        <div class="col-sm-5 text-sm-end mt-3 mt-sm-0">
                            <div class="border p-2 rounded bg-light d-inline-block text-center" style="min-width: 180px;">
                                <span class="text-muted small d-block">رقم الوصفة الطبية</span>
                                <span class="fs-4 fw-bold text-dark font-monospace">#<?= str_pad((string)$prescription['id'], 6, '0', STR_PAD_LEFT) ?></span>
                                <span class="badge <?= $prescription['status'] === 'dispensed' ? 'bg-success' : ($prescription['status'] === 'cancelled' ? 'bg-danger' : 'bg-warning text-dark') ?> d-block mt-1">
                                    <?= $prescription['status'] === 'dispensed' ? 'تم الصرف بالصيدلية' : ($prescription['status'] === 'cancelled' ? 'ملغاة' : 'نشطة / جاهزة للصرف') ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Info Grid: Doctor & Patient -->
                <div class="row g-3 mb-4 pb-3 border-bottom">
                    <div class="col-md-6 border-start-md">
                        <div class="p-3 bg-light rounded h-100">
                            <h6 class="fw-bold text-primary mb-2">
                                <i class="bi bi-person-circle me-1"></i>بيانات المريض
                            </h6>
                            <div class="small">
                                <div class="mb-1">
                                    <span class="text-muted">الاسم:</span> 
                                    <strong class="text-dark"><?= htmlspecialchars($prescription['patient_name'] ?? ($prescription['patient_first_name'] . ' ' . $prescription['patient_last_name'])) ?></strong>
                                </div>
                                <div class="mb-1">
                                    <span class="text-muted">رقم الملف:</span> 
                                    <strong class="font-monospace text-dark"><?= htmlspecialchars($prescription['patient_number'] ?? '---') ?></strong>
                                    | <span class="text-muted">الهاتف:</span> <?= htmlspecialchars($prescription['patient_phone'] ?? '---') ?>
                                </div>
                                <div class="mb-1">
                                    <span class="text-muted">فصيلة الدم:</span> 
                                    <span class="badge bg-danger-subtle text-danger fw-bold"><?= htmlspecialchars($prescription['patient_blood_type'] ?? '---') ?></span>
                                    | <span class="text-muted">الجنس:</span> <?= ($prescription['patient_gender'] ?? '') === 'male' ? 'ذكر' : (($prescription['patient_gender'] ?? '') === 'female' ? 'أنثى' : '---') ?>
                                </div>
                                <?php if (!empty($prescription['patient_allergies'])): ?>
                                    <div class="text-danger mt-1">
                                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                        <strong>الحساسية:</strong> <?= htmlspecialchars($prescription['patient_allergies']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded h-100">
                            <h6 class="fw-bold text-success mb-2">
                                <i class="bi bi-person-badge me-1"></i>بيانات الطبيب المعالج
                            </h6>
                            <div class="small">
                                <div class="mb-1">
                                    <span class="text-muted">الطبيب:</span> 
                                    <strong class="text-dark">د. <?= htmlspecialchars($prescription['doctor_name'] ?? ($prescription['doctor_first_name'] . ' ' . $prescription['doctor_last_name'])) ?></strong>
                                </div>
                                <div class="mb-1">
                                    <span class="text-muted">التخصص:</span> 
                                    <?= htmlspecialchars($prescription['doctor_specialization'] ?? 'عام') ?>
                                    <?php if (!empty($prescription['department_name'])): ?>
                                        (<?= htmlspecialchars($prescription['department_name']) ?>)
                                    <?php endif; ?>
                                </div>
                                <div class="mb-1">
                                    <span class="text-muted">رقم الترخيص الطبي:</span> 
                                    <?= htmlspecialchars($prescription['doctor_license_number'] ?? '---') ?>
                                    <?php if (!empty($prescription['doctor_room_number'])): ?>
                                        | <span class="text-muted">العيادة:</span> <?= htmlspecialchars($prescription['doctor_room_number']) ?>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <span class="text-muted">تاريخ إصدار الوصفة:</span> 
                                    <strong class="text-dark"><?= htmlspecialchars($prescription['issued_date']) ?></strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Diagnosis & Clinical Notes -->
                <div class="mb-4">
                    <div class="p-3 rounded border-start border-4 border-primary bg-light">
                        <div class="mb-2">
                            <span class="text-muted small fw-bold">التشخيص السريري (Clinical Diagnosis):</span>
                            <div class="fs-5 fw-bold text-dark mt-1">
                                <?= htmlspecialchars($prescription['diagnosis']) ?>
                            </div>
                        </div>
                        <?php if (!empty($prescription['notes'])): ?>
                            <div class="mt-2 pt-2 border-top">
                                <span class="text-muted small fw-bold">إرشادات الطبيب العامة:</span>
                                <p class="mb-0 text-secondary mt-1"><?= nl2br(htmlspecialchars($prescription['notes'])) ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Rx Symbol & Medicines Table -->
                <div class="mb-4">
                    <div class="d-flex align-items-center mb-3">
                        <span class="fs-1 fw-bold text-primary font-monospace me-3" style="font-family: 'Times New Roman', serif;">℞</span>
                        <h5 class="fw-bold text-dark mb-0">قائمة الأدوية الموصوفة (Prescribed Medications)</h5>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center" style="width: 50px;">#</th>
                                    <th>اسم الدواء والتركيز</th>
                                    <th>الجرعة</th>
                                    <th>التكرار</th>
                                    <th class="text-center">المدة</th>
                                    <th class="text-center">الكمية</th>
                                    <th>تعليمات الاستخدام</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($prescription['items'])): ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">
                                            لا توجد أدوية مسجلة في هذه الوصفة
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($prescription['items'] as $idx => $item): ?>
                                        <tr>
                                            <td class="text-center fw-bold text-muted"><?= $idx + 1 ?></td>
                                            <td>
                                                <strong class="text-dark d-block">
                                                    <?= htmlspecialchars($item['brand_name'] ?? '') ?>
                                                </strong>
                                                <?php if (!empty($item['generic_name'])): ?>
                                                    <small class="text-muted font-monospace d-block">
                                                        <?= htmlspecialchars($item['generic_name']) ?>
                                                    </small>
                                                <?php endif; ?>
                                                <small class="text-secondary">
                                                    <?= htmlspecialchars($item['strength'] ?? '') ?> 
                                                    <?= !empty($item['dosage_form']) ? ' - ' . htmlspecialchars($item['dosage_form']) : '' ?>
                                                </small>
                                            </td>
                                            <td class="fw-semibold text-primary">
                                                <?= htmlspecialchars($item['dosage']) ?>
                                            </td>
                                            <td>
                                                <?= !empty($item['frequency']) ? htmlspecialchars($item['frequency']) : '---' ?>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-light text-dark border">
                                                    <?= htmlspecialchars((string)($item['duration_days'] ?? 1)) ?> أيام
                                                </span>
                                            </td>
                                            <td class="text-center fw-bold">
                                                <?= htmlspecialchars((string)($item['quantity'] ?? 1)) ?>
                                            </td>
                                            <td class="small text-muted">
                                                <?= !empty($item['instructions']) ? htmlspecialchars($item['instructions']) : 'بحسب إرشادات الطبيب' ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Footer Signatures (For Official Prescription) -->
                <div class="row mt-5 pt-4 border-top">
                    <div class="col-6 text-center">
                        <p class="text-muted mb-4 small">ختم وتوقيع الطبيب المعالج</p>
                        <div class="border-bottom mx-auto" style="width: 180px; height: 35px;"></div>
                        <p class="fw-bold text-dark mt-2 mb-0">د. <?= htmlspecialchars($prescription['doctor_name'] ?? ($prescription['doctor_first_name'] . ' ' . $prescription['doctor_last_name'])) ?></p>
                    </div>
                    <div class="col-6 text-center">
                        <p class="text-muted mb-4 small">ختم الصيدلية والصرف</p>
                        <div class="border-bottom mx-auto" style="width: 180px; height: 35px;"></div>
                        <p class="text-muted mt-2 mb-0 small">صيدلية المستشفى</p>
                    </div>
                </div>

                <!-- Print Footer Disclaimer -->
                <div class="mt-4 pt-3 text-center text-muted small border-top d-print-block">
                    هذه الوصفة الطبية رسمية وصادرة عبر نظام إدارة المستشفى الإلكتروني. يرجى الالتزام بالجرعات المحددة واستشارة الطبيب أو الصيدلي عند حدوث أي أعراض غير معتادة.
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Print Styles -->
<style>
@media print {
    body {
        background-color: #fff !important;
        font-size: 12pt;
    }
    .d-print-none {
        display: none !important;
    }
    .prescription-card {
        border: none !important;
        box-shadow: none !important;
        padding: 0 !important;
    }
    .badge {
        border: 1px solid #000 !important;
        color: #000 !important;
    }
}
</style>
