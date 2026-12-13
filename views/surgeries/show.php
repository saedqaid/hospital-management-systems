<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <div class="d-flex align-items-center gap-2">
            <h4 class="mb-0 text-primary fw-bold"><?= htmlspecialchars($surgery['procedure_name']) ?></h4>
            <span class="badge bg-secondary"><?= htmlspecialchars($surgery['surgery_number']) ?></span>
            <?php
            $statusBadges = [
                'Scheduled' => 'bg-info text-dark',
                'In-Progress' => 'bg-warning text-dark',
                'Completed' => 'bg-success',
                'Cancelled' => 'bg-danger',
                'Postponed' => 'bg-secondary'
            ];
            $statusNames = [
                'Scheduled' => 'مجدولة',
                'In-Progress' => 'جارية حالياً في غرفة العمليات',
                'Completed' => 'مكتملة بنجاح',
                'Cancelled' => 'ملغاة',
                'Postponed' => 'مؤجلة'
            ];
            ?>
            <span class="badge <?= $statusBadges[$surgery['status']] ?? 'bg-secondary' ?> fs-6">
                <?= $statusNames[$surgery['status']] ?? $surgery['status'] ?>
            </span>
        </div>
        <p class="text-muted mb-0">سجل وتفاصيل العملية الجراحية والتقرير الطبي</p>
    </div>
    <div class="d-flex gap-2">
        <a href="/surgeries" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-right me-1"></i> جدول العمليات
        </a>
        <button onclick="window.print()" class="btn btn-outline-dark">
            <i class="bi bi-printer me-1"></i> طباعة التقرير
        </button>
    </div>
</div>

<div class="row g-4">
    <!-- Left Column: Patient & Surgical Team Info -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="card-title mb-0 fw-bold"><i class="bi bi-person me-2 text-primary"></i>بيانات المريض</h6>
            </div>
            <div class="card-body">
                <h5 class="fw-bold text-dark mb-1"><?= htmlspecialchars($surgery['patient_name']) ?></h5>
                <div class="text-muted mb-3">رقم الملف: <?= htmlspecialchars($surgery['patient_number']) ?></div>
                <hr>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">فصيلة الدم:</span>
                    <span class="badge bg-danger"><?= htmlspecialchars($surgery['blood_type'] ?: 'غير محدد') ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">الجنس:</span>
                    <span><?= $surgery['patient_gender'] === 'Male' ? 'ذكر' : 'أنثى' ?></span>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-muted">تاريخ الميلاد:</span>
                    <span><?= htmlspecialchars($surgery['date_of_birth'] ?: '—') ?></span>
                </div>
                <div class="mt-3">
                    <a href="/patients/show?id=<?= $surgery['patient_id'] ?>" class="btn btn-sm btn-outline-primary w-100">
                        <i class="bi bi-folder2-open me-1"></i> فتح الملف الطبي الشامل
                    </a>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="card-title mb-0 fw-bold"><i class="bi bi-hospital me-2 text-primary"></i>بيانات الموقع والفريق</h6>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="text-muted small d-block">غرفة العمليات</label>
                    <div class="fw-bold text-dark fs-6"><?= htmlspecialchars($surgery['theatre_name']) ?></div>
                    <small class="text-muted">رقم الغرفة: <?= htmlspecialchars($surgery['theatre_room']) ?> (<?= $surgery['theatre_type'] ?>)</small>
                </div>
                <div class="mb-3">
                    <label class="text-muted small d-block">الجراح الرئيسي</label>
                    <div class="fw-bold text-dark">د. <?= htmlspecialchars($surgery['lead_surgeon_name']) ?></div>
                </div>
                <div class="mb-3">
                    <label class="text-muted small d-block">طبيب التخدير</label>
                    <div class="fw-bold text-dark"><?= $surgery['anesthesiologist_name'] ? 'د. ' . htmlspecialchars($surgery['anesthesiologist_name']) : 'غير محدد' ?></div>
                </div>
                <div class="mb-2">
                    <label class="text-muted small d-block">التاريخ المجدول</label>
                    <div class="fw-semibold text-dark"><?= htmlspecialchars($surgery['scheduled_date']) ?></div>
                    <small class="text-muted"><?= substr($surgery['scheduled_start_time'], 0, 5) ?> - <?= substr($surgery['scheduled_end_time'], 0, 5) ?></small>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Operative Details & Workflow -->
    <div class="col-lg-8">
        <!-- Action Toolbar for Status Transitions -->
        <?php if ($surgery['status'] === 'Scheduled'): ?>
            <div class="alert alert-info border-0 shadow-sm d-flex justify-content-between align-items-center mb-4">
                <div>
                    <i class="bi bi-info-circle-fill me-2 fs-5"></i>
                    <strong>العملية مجدولة وجاهزة للبدء.</strong>
                </div>
                <div class="d-flex gap-2">
                    <form method="POST" action="/surgeries/update-status">
                        <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::generate() ?>">
                        <input type="hidden" name="surgery_id" value="<?= $surgery['id'] ?>">
                        <input type="hidden" name="status" value="In-Progress">
                        <button type="submit" class="btn btn-warning fw-bold text-dark">
                            <i class="bi bi-play-fill me-1"></i> بدء العملية الآن
                        </button>
                    </form>
                    <form method="POST" action="/surgeries/update-status">
                        <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::generate() ?>">
                        <input type="hidden" name="surgery_id" value="<?= $surgery['id'] ?>">
                        <input type="hidden" name="status" value="Cancelled">
                        <button type="submit" class="btn btn-outline-danger" onclick="return confirm('هل أنت متأكد من إلغاء العملية؟')">
                            إلغاء العملية
                        </button>
                    </form>
                </div>
            </div>
        <?php elseif ($surgery['status'] === 'In-Progress'): ?>
            <div class="alert alert-warning border-0 shadow-sm mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <i class="bi bi-hourglass-split me-2 fs-5"></i>
                        <strong>العملية جارية حالياً في غرفة العمليات</strong>
                        <span class="ms-2 small text-muted">(بدأت في: <?= htmlspecialchars($surgery['actual_start_time']) ?>)</span>
                    </div>
                </div>

                <!-- Complete Surgery Form -->
                <div class="card bg-white border">
                    <div class="card-header bg-light py-2">
                        <strong class="text-success"><i class="bi bi-check-circle me-1"></i> إنهاء العملية وتوثيق التقرير الجراحي</strong>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="/surgeries/update-status">
                            <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::generate() ?>">
                            <input type="hidden" name="surgery_id" value="<?= $surgery['id'] ?>">
                            <input type="hidden" name="status" value="Completed">

                            <div class="mb-3">
                                <label class="form-label fw-bold small">التشخيص بعد الجراحة (Post-Operative Diagnosis)</label>
                                <input type="text" name="post_op_diagnosis" class="form-control" required placeholder="التشخيص النهائي بعد الانتهاء من الإجراء الجراحي...">
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold small">تفاصيل وملاحظات العملية الجراحية (Operation Notes)</label>
                                <textarea name="operation_notes" class="form-control" rows="4" required placeholder="سرد تفصيلي لمجريات العملية، طريقة الشق، استئصال أو إصلاح الأنسجة، الخياطة..."></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold small text-danger">المضاعفات إن وجدت (Complications)</label>
                                <input type="text" name="complications" class="form-control" placeholder="لا توجد مضاعفات / نزيف / غيرها...">
                            </div>

                            <button type="submit" class="btn btn-success px-4">
                                <i class="bi bi-check-all me-1"></i> تأكيد اكتمال العملية وتحرير الغرفة للتعقيم
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Operative Report Dossier -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0 fw-bold text-dark"><i class="bi bi-journal-medical me-2 text-primary"></i>التقرير الإكلينيكي الجراحي</h5>
                <?php if ($surgery['actual_start_time']): ?>
                    <span class="badge bg-light text-dark border">
                        الوقت الفعلي: <?= substr($surgery['actual_start_time'], 11, 5) ?> - <?= $surgery['actual_end_time'] ? substr($surgery['actual_end_time'], 11, 5) : 'مستمر' ?>
                    </span>
                <?php endif; ?>
            </div>
            <div class="card-body p-4">
                <div class="mb-4">
                    <h6 class="fw-bold text-secondary mb-2"><i class="bi bi-clipboard2-pulse me-1"></i> التشخيص قبل الجراحة (Pre-Op Diagnosis)</h6>
                    <div class="p-3 bg-light rounded text-dark">
                        <?= nl2br(htmlspecialchars($surgery['pre_op_diagnosis'] ?: 'لا يوجد توثيق قبل الجراحة.')) ?>
                    </div>
                </div>

                <div class="mb-4">
                    <h6 class="fw-bold text-secondary mb-2"><i class="bi bi-clipboard2-check me-1"></i> التشخيص بعد الجراحة (Post-Op Diagnosis)</h6>
                    <div class="p-3 bg-light rounded text-dark">
                        <?= nl2br(htmlspecialchars($surgery['post_op_diagnosis'] ?: 'لم يتم توثيق التشخيص النهائي بعد.')) ?>
                    </div>
                </div>

                <div class="mb-4">
                    <h6 class="fw-bold text-secondary mb-2"><i class="bi bi-file-earmark-text me-1"></i> ملاحظات الإجراء الجراحي (Operative Notes)</h6>
                    <div class="p-3 bg-light rounded text-dark" style="min-height: 100px;">
                        <?= nl2br(htmlspecialchars($surgery['operation_notes'] ?: 'بانتظار توثيق الجراح بعد انتهاء العملية.')) ?>
                    </div>
                </div>

                <?php if ($surgery['complications']): ?>
                    <div class="mb-3">
                        <h6 class="fw-bold text-danger mb-2"><i class="bi bi-exclamation-triangle-fill me-1"></i> المضاعفات المسجلة</h6>
                        <div class="p-3 bg-danger bg-opacity-10 border border-danger rounded text-danger">
                            <?= htmlspecialchars($surgery['complications']) ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
