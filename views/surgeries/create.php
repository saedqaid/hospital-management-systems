<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1 text-primary fw-bold"><i class="bi bi-calendar-plus me-2"></i>جدولة عملية جراحية</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="/dashboard">الرئيسية</a></li>
                <li class="breadcrumb-item"><a href="/surgeries">العمليات الجراحية</a></li>
                <li class="breadcrumb-item active">جدولة جديدة</li>
            </ol>
        </nav>
    </div>
    <a href="/surgeries" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-right me-1"></i> العودة للقائمة
    </a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="card-title mb-0 fw-bold text-dark">بيانات الإجراء الجراحي والفريق الطبي</h5>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="/surgeries">
                    <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::generate() ?>">

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">المريض <span class="text-danger">*</span></label>
                            <select name="patient_id" class="form-select" required>
                                <option value="">-- اختر المريض --</option>
                                <?php foreach ($patients as $pat): ?>
                                    <option value="<?= $pat['id'] ?>">
                                        <?= htmlspecialchars($pat['full_name']) ?> (<?= $pat['patient_number'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">غرفة العمليات (OT) <span class="text-danger">*</span></label>
                            <select name="theatre_id" class="form-select" required>
                                <option value="">-- اختر غرفة العمليات --</option>
                                <?php foreach ($theatres as $ot): ?>
                                    <option value="<?= $ot['id'] ?>">
                                        <?= htmlspecialchars($ot['name']) ?> - <?= $ot['room_number'] ?> (<?= $ot['status'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">الجراح الرئيسي (Lead Surgeon) <span class="text-danger">*</span></label>
                            <select name="lead_surgeon_id" class="form-select" required>
                                <option value="">-- اختر الجراح --</option>
                                <?php foreach ($doctors as $doc): ?>
                                    <option value="<?= $doc['id'] ?>">
                                        د. <?= htmlspecialchars($doc['full_name']) ?> (<?= htmlspecialchars($doc['specialization']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">طبيب التخدير (Anesthesiologist)</label>
                            <select name="anesthesiologist_id" class="form-select">
                                <option value="">-- اختياري --</option>
                                <?php foreach ($doctors as $doc): ?>
                                    <option value="<?= $doc['id'] ?>">
                                        د. <?= htmlspecialchars($doc['full_name']) ?> (<?= htmlspecialchars($doc['specialization']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-bold">اسم الإجراء الجراحي (Procedure Name) <span class="text-danger">*</span></label>
                            <input type="text" name="procedure_name" class="form-control" placeholder="مثال: استئصال الزائدة الدودية بالمنظار (Laparoscopic Appendectomy)" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold">تاريخ العملية <span class="text-danger">*</span></label>
                            <input type="date" name="scheduled_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold">وقت البدء المتوقع <span class="text-danger">*</span></label>
                            <input type="time" name="scheduled_start_time" class="form-control" value="09:00" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold">وقت الانتهاء المتوقع <span class="text-danger">*</span></label>
                            <input type="time" name="scheduled_end_time" class="form-control" value="11:00" required>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-bold">التشخيص قبل الجراحة (Pre-Operative Diagnosis)</label>
                            <textarea name="pre_op_diagnosis" class="form-control" rows="3" placeholder="اكتب التشخيص الإكلينيكي المبدئي ودواعي التدخل الجراحي..."></textarea>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 border-top pt-3">
                        <a href="/surgeries" class="btn btn-light">إلغاء</a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check-circle me-1"></i> حفظ وجدولة العملية
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
