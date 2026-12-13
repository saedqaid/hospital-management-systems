<?php
$baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
?>

<div class="container-fluid py-4" dir="rtl">
    <!-- Breadcrumb & Back -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="<?= $baseUrl ?>/prescriptions" class="text-decoration-none">الوصفات الطبية</a></li>
                    <li class="breadcrumb-item active" aria-current="page">تحرير وصفة طبية جديدة</li>
                </ol>
            </nav>
            <h1 class="h3 mb-0 text-gray-800 fw-bold">
                <i class="bi bi-prescription text-primary me-2"></i>تحرير وصفة طبية جديدة
            </h1>
        </div>
        <a href="<?= $baseUrl ?>/prescriptions" class="btn btn-outline-secondary d-flex align-items-center gap-2">
            <i class="bi bi-arrow-right"></i>
            <span>العودة للوصفات</span>
        </a>
    </div>

    <?php if (!empty($appointmentInfo)): ?>
        <div class="alert alert-info d-flex align-items-center mb-4 shadow-sm border-0">
            <i class="bi bi-info-circle-fill fs-4 me-3"></i>
            <div>
                <strong>مرتبطة بالموعد الطبي #<?= htmlspecialchars((string)$appointmentInfo['id']) ?>:</strong>
                بتاريخ <?= htmlspecialchars($appointmentInfo['appointment_date']) ?> للمريض 
                <strong><?= htmlspecialchars($appointmentInfo['first_name'] . ' ' . $appointmentInfo['last_name']) ?></strong>
            </div>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= $baseUrl ?>/prescriptions/store" id="prescriptionForm">
        <?= \App\Core\Csrf::tokenField() ?>
        <?php if (!empty($appointmentId)): ?>
            <input type="hidden" name="appointment_id" value="<?= htmlspecialchars((string)$appointmentId) ?>">
        <?php endif; ?>

        <!-- Basic Info Card -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="card-title mb-0 fw-bold text-dark">
                    <i class="bi bi-person-lines-fill text-primary me-2"></i>البيانات الأساسية للوصفة
                </h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-4">
                    <!-- Patient -->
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
                                    $isSelected = (isset($old['patient_id']) && $old['patient_id'] == $p['id']) || 
                                                  (isset($selectedPatientId) && $selectedPatientId == $p['id']);
                                    ?>
                                    <option value="<?= htmlspecialchars((string)$p['id']) ?>" <?= $isSelected ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($p['first_name'] . ' ' . $p['last_name']) ?> 
                                        (رقم الملف: <?= htmlspecialchars($p['patient_number'] ?? '---') ?>)
                                        <?= !empty($p['blood_type']) ? ' [' . htmlspecialchars($p['blood_type']) . ']' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Doctor -->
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
                                    $isSelected = (isset($old['doctor_id']) && $old['doctor_id'] == $d['id']) || 
                                                  (isset($selectedDoctorId) && $selectedDoctorId == $d['id']);
                                    ?>
                                    <option value="<?= htmlspecialchars((string)$d['id']) ?>" <?= $isSelected ? 'selected' : '' ?>>
                                        د. <?= htmlspecialchars($d['first_name'] . ' ' . $d['last_name']) ?>
                                        (<?= htmlspecialchars($d['specialization'] ?? 'عام') ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Issued Date -->
                    <div class="col-md-4">
                        <label for="issued_date" class="form-label fw-bold text-dark">
                            تاريخ الإصدار <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-calendar-check"></i></span>
                            <input type="date" class="form-control" id="issued_date" name="issued_date" 
                                   value="<?= htmlspecialchars($old['issued_date'] ?? date('Y-m-d')) ?>" required>
                        </div>
                    </div>

                    <!-- Status -->
                    <div class="col-md-4">
                        <label for="status" class="form-label fw-bold text-dark">حالة الوصفة</label>
                        <select class="form-select" id="status" name="status">
                            <option value="active" <?= (isset($old['status']) && $old['status'] === 'active') ? 'selected' : '' ?>>نشطة (جاهزة للصرف)</option>
                            <option value="dispensed" <?= (isset($old['status']) && $old['status'] === 'dispensed') ? 'selected' : '' ?>>تم الصرف</option>
                        </select>
                    </div>

                    <!-- Diagnosis -->
                    <div class="col-md-12">
                        <label for="diagnosis" class="form-label fw-bold text-dark">
                            التشخيص السريري / الحالة المرضية <span class="text-danger">*</span>
                        </label>
                        <input type="text" class="form-control" id="diagnosis" name="diagnosis" 
                               placeholder="مثال: التهاب الشعب الهوائية الحاد، ارتفاع ضغط الدم الأساسي، حساسية موسمية..." 
                               value="<?= htmlspecialchars($old['diagnosis'] ?? '') ?>" required>
                    </div>

                    <!-- Doctor Notes -->
                    <div class="col-md-12">
                        <label for="notes" class="form-label fw-bold text-dark">ملاحظات الطبيب / نصائح عامة للمريض</label>
                        <textarea class="form-control" id="notes" name="notes" rows="2" 
                                  placeholder="أي تعليمات خاصة بالحمية الغذائية، الراحة، أو موعد المراجعة القادم..."><?= htmlspecialchars($old['notes'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Prescribed Medicines Section -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="card-title mb-0 fw-bold text-dark">
                        <i class="bi bi-capsule text-danger me-2"></i>الأدوية والعلاجات الموصوفة
                    </h5>
                    <small class="text-muted">أضف الأدوية والجرعات والتكرار المناسب لكل علاج</small>
                </div>
                <button type="button" class="btn btn-outline-primary btn-sm d-flex align-items-center gap-1" id="addMedicineBtn">
                    <i class="bi bi-plus-circle"></i>
                    <span>إضافة دواء آخر</span>
                </button>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0" id="medicinesTable">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 25%;">الدواء الموصوف <span class="text-danger">*</span></th>
                                <th style="width: 15%;">الجرعة <span class="text-danger">*</span></th>
                                <th style="width: 15%;">التكرار</th>
                                <th style="width: 12%;">المدة (بالأيام)</th>
                                <th style="width: 10%;">الكمية</th>
                                <th style="width: 18%;">تعليمات الاستخدام</th>
                                <th class="text-center" style="width: 5%;">حذف</th>
                            </tr>
                        </thead>
                        <tbody id="medicineRowsContainer">
                            <!-- Initial Row -->
                            <tr class="medicine-row" data-row="0">
                                <td>
                                    <select class="form-select select-medicine" name="items[0][medicine_id]" required>
                                        <option value="">-- اختر الدواء --</option>
                                        <?php foreach ($medicines as $med): ?>
                                            <option value="<?= htmlspecialchars((string)$med['id']) ?>" 
                                                    data-form="<?= htmlspecialchars($med['dosage_form'] ?? '') ?>"
                                                    data-strength="<?= htmlspecialchars($med['strength'] ?? '') ?>">
                                                <?= htmlspecialchars($med['brand_name']) ?>
                                                <?php if (!empty($med['generic_name'])): ?>
                                                    (<?= htmlspecialchars($med['generic_name']) ?>)
                                                <?php endif; ?>
                                                <?= !empty($med['strength']) ? ' - ' . htmlspecialchars($med['strength']) : '' ?>
                                                <?= !empty($med['dosage_form']) ? ' [' . htmlspecialchars($med['dosage_form']) . ']' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <input type="text" class="form-control" name="items[0][dosage]" 
                                           placeholder="مثال: 500 ملغ / 1 قرص" required>
                                </td>
                                <td>
                                    <input type="text" class="form-control" name="items[0][frequency]" 
                                           placeholder="مثال: 3 مرات يومياً / كل 8 ساعات">
                                </td>
                                <td>
                                    <input type="number" class="form-control" name="items[0][duration_days]" 
                                           min="1" max="365" value="7" placeholder="أيام">
                                </td>
                                <td>
                                    <input type="number" class="form-control" name="items[0][quantity]" 
                                           min="1" max="50" value="1" placeholder="العدد">
                                </td>
                                <td>
                                    <input type="text" class="form-control" name="items[0][instructions]" 
                                           placeholder="مثال: بعد الأكل / قبل النوم">
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-outline-danger btn-sm remove-row-btn" disabled title="لا يمكن حذف الصف الوحيد">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card-footer bg-light py-3 d-flex justify-content-between align-items-center">
                <button type="button" class="btn btn-outline-primary d-flex align-items-center gap-2" id="addMedicineBtnFooter">
                    <i class="bi bi-plus-lg"></i>
                    <span>إضافة دواء جديد للوصفة</span>
                </button>
                <small class="text-muted">يجب أن تحتوي الوصفة على دواء واحد كحد أدنى</small>
            </div>
        </div>

        <!-- Submit & Actions -->
        <div class="d-flex justify-content-end gap-3 mb-5">
            <a href="<?= $baseUrl ?>/prescriptions" class="btn btn-light px-4">إلغاء</a>
            <button type="submit" class="btn btn-primary px-5 fw-bold d-flex align-items-center gap-2 shadow-sm">
                <i class="bi bi-check-circle"></i>
                <span>حفظ وإصدار الوصفة الطبية</span>
            </button>
        </div>
    </form>
</div>

<!-- JavaScript for Dynamic Rows -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    let rowIndex = 1;
    const container = document.getElementById('medicineRowsContainer');
    const addBtnHeader = document.getElementById('addMedicineBtn');
    const addBtnFooter = document.getElementById('addMedicineBtnFooter');

    // Medicine options HTML extracted from the first select
    const firstSelect = document.querySelector('.select-medicine');
    const medicineOptionsHtml = firstSelect ? firstSelect.innerHTML : '';

    function addRow() {
        const tr = document.createElement('tr');
        tr.className = 'medicine-row';
        tr.dataset.row = rowIndex;

        tr.innerHTML = `
            <td>
                <select class="form-select select-medicine" name="items[${rowIndex}][medicine_id]" required>
                    ${medicineOptionsHtml}
                </select>
            </td>
            <td>
                <input type="text" class="form-control" name="items[${rowIndex}][dosage]" 
                       placeholder="مثال: 500 ملغ / 1 قرص" required>
            </td>
            <td>
                <input type="text" class="form-control" name="items[${rowIndex}][frequency]" 
                       placeholder="مثال: 3 مرات يومياً / كل 8 ساعات">
            </td>
            <td>
                <input type="number" class="form-control" name="items[${rowIndex}][duration_days]" 
                       min="1" max="365" value="7" placeholder="أيام">
            </td>
            <td>
                <input type="number" class="form-control" name="items[${rowIndex}][quantity]" 
                       min="1" max="50" value="1" placeholder="العدد">
            </td>
            <td>
                <input type="text" class="form-control" name="items[${rowIndex}][instructions]" 
                       placeholder="مثال: بعد الأكل / قبل النوم">
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-outline-danger btn-sm remove-row-btn" title="حذف هذا الدواء">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        `;

        container.appendChild(tr);
        rowIndex++;
        updateRemoveButtons();
    }

    function updateRemoveButtons() {
        const rows = container.querySelectorAll('.medicine-row');
        const removeButtons = container.querySelectorAll('.remove-row-btn');

        if (rows.length <= 1) {
            removeButtons.forEach(btn => {
                btn.disabled = true;
                btn.title = 'لا يمكن حذف الصف الوحيد';
            });
        } else {
            removeButtons.forEach(btn => {
                btn.disabled = false;
                btn.title = 'حذف هذا الدواء';
            });
        }
    }

    addBtnHeader.addEventListener('click', addRow);
    addBtnFooter.addEventListener('click', addRow);

    container.addEventListener('click', function(e) {
        const btn = e.target.closest('.remove-row-btn');
        if (btn && !btn.disabled) {
            const tr = btn.closest('.medicine-row');
            if (tr) {
                tr.remove();
                updateRemoveButtons();
            }
        }
    });

    updateRemoveButtons();
});
</script>
