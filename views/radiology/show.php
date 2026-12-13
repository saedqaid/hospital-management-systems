<div class="container-fluid py-4" dir="rtl">
    <div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/radiology" class="text-decoration-none">الأشعة</a></li>
                    <li class="breadcrumb-item active" aria-current="page">طلب فحص #<?= $request['id'] ?></li>
                </ol>
            </nav>
            <h1 class="h3 mb-0 text-gray-800 fw-bold">
                <i class="bi bi-radioactive text-primary me-2"></i>تقرير فحص الأشعة والتصوير الطبي #<?= $request['id'] ?>
            </h1>
        </div>
        <div class="d-flex gap-2">
            <?php if ($request['status'] === 'Ordered'): ?>
                <a href="<?= BASE_URL ?>/radiology/<?= $request['id'] ?>/perform" class="btn btn-info text-white">
                    <i class="bi bi-camera me-1"></i>تأكيد إجراء التصوير (Perform)
                </a>
            <?php endif; ?>
            <button onclick="window.print()" class="btn btn-outline-dark">
                <i class="bi bi-printer me-1"></i>طباعة التقرير
            </button>
            <a href="<?= BASE_URL ?>/radiology" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-right me-1"></i>العودة للقائمة
            </a>
        </div>
    </div>

    <!-- Printable Header -->
    <div class="d-none d-print-block text-center border-bottom pb-3 mb-4">
        <h2 class="fw-bold mb-1"><?= APP_NAME_AR ?></h2>
        <h5 class="text-muted mb-1"><?= APP_NAME ?> - قسم الأشعة والتصوير الطبي</h5>
        <p class="small text-muted mb-0">تقرير تشخيصي معتمد | رقم الطلب: RAD-<?= str_pad($request['id'], 6, '0', STR_PAD_LEFT) ?></p>
    </div>

    <div class="row g-4">
        <!-- Patient and Test Metadata -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-person-fill text-primary me-2"></i>بيانات المريض والفحص</h6>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td class="text-muted" style="width: 35%;">اسم المريض:</td>
                            <td class="fw-bold fs-6"><?= htmlspecialchars($request['patient_first_name'] . ' ' . $request['patient_last_name']) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">الرقم الطبي:</td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($request['patient_number']) ?></span></td>
                        </tr>
                        <tr>
                            <td class="text-muted">الجنس / فصيلة الدم:</td>
                            <td><?= htmlspecialchars($request['patient_gender']) ?> | <?= htmlspecialchars($request['patient_blood_type'] ?? 'Unknown') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">الهاتف:</td>
                            <td dir="ltr" class="text-end"><?= htmlspecialchars($request['patient_phone']) ?></td>
                        </tr>
                        <tr><td colspan="2"><hr class="my-2"></td></tr>
                        <tr>
                            <td class="text-muted">الفحص المطلوب:</td>
                            <td class="fw-bold text-primary"><?= htmlspecialchars($request['test_name']) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">نوع الجهاز:</td>
                            <td><span class="badge bg-primary-subtle text-primary border"><?= htmlspecialchars($request['modality']) ?></span></td>
                        </tr>
                        <tr>
                            <td class="text-muted">عضو الجسم:</td>
                            <td><?= htmlspecialchars($request['body_part'] ?? 'غير محدد') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">الطبيب المحيل:</td>
                            <td>د. <?= htmlspecialchars($request['doctor_name']) ?> (<?= htmlspecialchars($request['doctor_specialization'] ?? '') ?>)</td>
                        </tr>
                        <tr>
                            <td class="text-muted">تاريخ الطلب:</td>
                            <td><?= htmlspecialchars($request['requested_date']) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">حالة الفحص:</td>
                            <td><span class="badge bg-secondary px-3 py-1"><?= htmlspecialchars($request['status']) ?></span></td>
                        </tr>
                    </table>
                </div>
            </div>

            <?php if (!empty($request['clinical_indication'])): ?>
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white py-3">
                        <h6 class="mb-0 fw-bold"><i class="bi bi-chat-left-text text-primary me-2"></i>دواعي الفحص السريرية</h6>
                    </div>
                    <div class="card-body">
                        <p class="mb-0 text-dark"><?= nl2br(htmlspecialchars($request['clinical_indication'])) ?></p>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Radiologist Diagnostic Report -->
        <div class="col-lg-7">
            <?php if (!empty($request['findings'])): ?>
                <div class="card border-0 shadow-sm mb-4 border-top border-4 border-success">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 fw-bold text-success">
                            <i class="bi bi-check-circle-fill me-2"></i>التقرير الطبي التشخيصي المعتمد
                        </h5>
                        <span class="badge bg-success">معتمد رسمياً</span>
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-4">
                            <label class="fw-bold text-muted small d-block mb-1">المشاهدات والفحص الشعاعي (Findings):</label>
                            <div class="p-3 bg-light rounded border text-dark">
                                <?= nl2br(htmlspecialchars($request['findings'])) ?>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="fw-bold text-muted small d-block mb-1">الاستنتاج والتشخيص النهائي (Impression):</label>
                            <div class="p-3 bg-primary-subtle text-dark rounded border border-primary-subtle fw-semibold">
                                <?= nl2br(htmlspecialchars($request['impression'])) ?>
                            </div>
                        </div>

                        <?php if (!empty($request['recommendations'])): ?>
                            <div class="mb-4">
                                <label class="fw-bold text-muted small d-block mb-1">التوصيات الطبية (Recommendations):</label>
                                <div class="p-3 bg-light rounded border text-dark">
                                    <?= nl2br(htmlspecialchars($request['recommendations'])) ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="border-top pt-3 text-muted small d-flex justify-content-between">
                            <span>طبيب الأشعة المشرف: <strong>د. <?= htmlspecialchars($request['radiologist_name'] ?? 'أخصائي الأشعة') ?></strong></span>
                            <span>تاريخ الاعتماد: <strong><?= htmlspecialchars(date('d/m/Y H:i', strtotime($request['reported_at']))) ?></strong></span>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Form for Radiologist to submit report -->
            <?php if (\App\Core\Auth::hasRole(['admin', 'radiologist'])): ?>
                <div class="card border-0 shadow-sm d-print-none">
                    <div class="card-header bg-white py-3">
                        <h6 class="mb-0 fw-bold">
                            <i class="bi bi-pencil-square text-primary me-2"></i>
                            <?= !empty($request['findings']) ? 'تعديل التقرير الشعاعي' : 'تحرير التقرير الشعاعي والتشخيص' ?>
                        </h6>
                    </div>
                    <div class="card-body p-4">
                        <form method="POST" action="<?= BASE_URL ?>/radiology/<?= $request['id'] ?>/report">
                            <?= \App\Core\Csrf::tokenField() ?>

                            <div class="mb-3">
                                <label class="form-label fw-bold">المشاهدات والنتائج (Findings) <span class="text-danger">*</span></label>
                                <textarea name="findings" class="form-control" rows="4" placeholder="اكتب وصفاً مفصلاً لما تم مشاهدته في الصورة الشعاعية..." required><?= htmlspecialchars($request['findings'] ?? '') ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">الاستنتاج والتشخيص (Impression) <span class="text-danger">*</span></label>
                                <textarea name="impression" class="form-control" rows="3" placeholder="التشخيص الشعاعي النهائي..." required><?= htmlspecialchars($request['impression'] ?? '') ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">التوصيات المقترحة (Recommendations)</label>
                                <textarea name="recommendations" class="form-control" rows="2" placeholder="أي فحوصات إضافية أو متابعات مقترحة..."><?= htmlspecialchars($request['recommendations'] ?? '') ?></textarea>
                            </div>

                            <div class="text-end">
                                <button type="submit" class="btn btn-primary px-5">
                                    <i class="bi bi-check2-circle me-1"></i>حفظ واعتماد التقرير
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
