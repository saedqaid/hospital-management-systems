<div class="container-fluid py-2">
    <!-- Breadcrumb & Title -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/medicines" class="text-decoration-none">الأدوية</a></li>
                    <li class="breadcrumb-item active" aria-current="page">إضافة دواء جديد</li>
                </ol>
            </nav>
            <h3 class="fw-bold mb-0"><i class="bi bi-plus-circle text-primary me-2"></i>إضافة دواء جديد إلى الصيدلية</h3>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/medicines" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-right me-1"></i> العودة للقائمة
            </a>
        </div>
    </div>

    <!-- Form Card -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3">
            <h6 class="mb-0 fw-bold"><i class="bi bi-info-circle me-2"></i>بيانات الدواء والمخزون</h6>
        </div>
        <div class="card-body p-4">
            <form action="<?= BASE_URL ?>/medicines/store" method="POST" autocomplete="off">
                <?= \App\Core\Csrf::tokenField() ?>

                <div class="row g-3">
                    <!-- Generic Name -->
                    <div class="col-md-6">
                        <label for="generic_name" class="form-label fw-bold">الاسم العلمي (Generic Name) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= isset($errors['generic_name']) ? 'is-invalid' : '' ?>" id="generic_name" name="generic_name" value="<?= htmlspecialchars($old['generic_name'] ?? '') ?>" placeholder="مثال: Paracetamol, Amoxicillin" required>
                        <?php if (isset($errors['generic_name'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['generic_name']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Brand Name -->
                    <div class="col-md-6">
                        <label for="brand_name" class="form-label fw-bold">الاسم التجاري (Brand Name)</label>
                        <input type="text" class="form-control" id="brand_name" name="brand_name" value="<?= htmlspecialchars($old['brand_name'] ?? '') ?>" placeholder="مثال: Panadol, Augmentin">
                    </div>

                    <!-- Category -->
                    <div class="col-md-4">
                        <label for="category" class="form-label fw-bold">التصنيف الدوائي</label>
                        <input type="text" class="form-control" id="category" name="category" list="categoryList" value="<?= htmlspecialchars($old['category'] ?? '') ?>" placeholder="مثال: مسكنات، مضادات حيوية">
                        <datalist id="categoryList">
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= htmlspecialchars($cat) ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>

                    <!-- Dosage Form -->
                    <div class="col-md-4">
                        <label for="dosage_form" class="form-label fw-bold">الشكل الصيدلاني <span class="text-danger">*</span></label>
                        <select class="form-select <?= isset($errors['dosage_form']) ? 'is-invalid' : '' ?>" id="dosage_form" name="dosage_form" required>
                            <option value="">-- اختر الشكل الصيدلاني --</option>
                            <?php 
                            $forms = [
                                'Tablet' => 'أقراص (Tablet)',
                                'Capsule' => 'كبسولات (Capsule)',
                                'Syrup' => 'شراب (Syrup)',
                                'Injection' => 'حقن (Injection)',
                                'Cream' => 'مرهم / كريم (Cream)',
                                'Drops' => 'قطرات (Drops)',
                                'Inhaler' => 'بخاخ (Inhaler)',
                                'Suppository' => 'تحاميل (Suppository)',
                                'Patch' => 'لصقات طبية (Patch)',
                                'Other' => 'أخرى (Other)'
                            ];
                            foreach ($forms as $key => $lbl): 
                            ?>
                                <option value="<?= $key ?>" <?= (($old['dosage_form'] ?? 'Tablet') === $key) ? 'selected' : '' ?>><?= $lbl ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['dosage_form'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['dosage_form']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Strength -->
                    <div class="col-md-2">
                        <label for="strength" class="form-label fw-bold">التركيز / العيار</label>
                        <input type="text" class="form-control" id="strength" name="strength" value="<?= htmlspecialchars($old['strength'] ?? '') ?>" placeholder="مثال: 500mg, 10mg/5ml">
                    </div>

                    <!-- Unit -->
                    <div class="col-md-2">
                        <label for="unit" class="form-label fw-bold">وحدة الصرف <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= isset($errors['unit']) ? 'is-invalid' : '' ?>" id="unit" name="unit" value="<?= htmlspecialchars($old['unit'] ?? 'قرص') ?>" placeholder="قرص، علبة، زجاجة..." required>
                        <?php if (isset($errors['unit'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['unit']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Stock Quantity -->
                    <div class="col-md-3">
                        <label for="stock_quantity" class="form-label fw-bold">الكمية الابتدائية بالمخزون <span class="text-danger">*</span></label>
                        <input type="number" min="0" class="form-control <?= isset($errors['stock_quantity']) ? 'is-invalid' : '' ?>" id="stock_quantity" name="stock_quantity" value="<?= htmlspecialchars($old['stock_quantity'] ?? '0') ?>" required>
                        <?php if (isset($errors['stock_quantity'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['stock_quantity']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Reorder Level -->
                    <div class="col-md-3">
                        <label for="reorder_level" class="form-label fw-bold">حد إعادة الطلب (تنبيه النقص)</label>
                        <input type="number" min="0" class="form-control" id="reorder_level" name="reorder_level" value="<?= htmlspecialchars($old['reorder_level'] ?? '10') ?>">
                        <div class="form-text small">يتم إرسال تنبيه عند انخفاض الكمية عن هذا الحد</div>
                    </div>

                    <!-- Unit Price -->
                    <div class="col-md-3">
                        <label for="unit_price" class="form-label fw-bold">سعر البيع للوحدة (ريال) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" class="form-control <?= isset($errors['unit_price']) ? 'is-invalid' : '' ?>" id="unit_price" name="unit_price" value="<?= htmlspecialchars($old['unit_price'] ?? '0.00') ?>" required>
                        <?php if (isset($errors['unit_price'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['unit_price']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Expiry Date -->
                    <div class="col-md-3">
                        <label for="expiry_date" class="form-label fw-bold">تاريخ انتهاء الصلاحية</label>
                        <input type="date" class="form-control" id="expiry_date" name="expiry_date" value="<?= htmlspecialchars($old['expiry_date'] ?? '') ?>">
                    </div>

                    <!-- Manufacturer -->
                    <div class="col-md-6">
                        <label for="manufacturer" class="form-label fw-bold">الشركة المصنعة / المورد</label>
                        <input type="text" class="form-control" id="manufacturer" name="manufacturer" value="<?= htmlspecialchars($old['manufacturer'] ?? '') ?>" placeholder="اسم الشركة الدوائية أو الوكيل">
                    </div>

                    <!-- Status -->
                    <div class="col-md-6">
                        <label for="status" class="form-label fw-bold">حالة الدواء <span class="text-danger">*</span></label>
                        <select class="form-select <?= isset($errors['status']) ? 'is-invalid' : '' ?>" id="status" name="status" required>
                            <option value="Available" <?= (($old['status'] ?? 'Available') === 'Available') ? 'selected' : '' ?>>متاح للوصف والصرف (Available)</option>
                            <option value="Out of Stock" <?= (($old['status'] ?? '') === 'Out of Stock') ? 'selected' : '' ?>>نفد المخزون (Out of Stock)</option>
                            <option value="Discontinued" <?= (($old['status'] ?? '') === 'Discontinued') ? 'selected' : '' ?>>متوقف / غير مفعل (Discontinued)</option>
                        </select>
                        <?php if (isset($errors['status'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['status']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Description -->
                    <div class="col-12">
                        <label for="description" class="form-label fw-bold">الوصف ودواعي ومحاذير الاستعمال</label>
                        <textarea class="form-control" id="description" name="description" rows="3" placeholder="ملاحظات دوائية، الجرعة الاعتيادية، شروط التخزين..."><?= htmlspecialchars($old['description'] ?? '') ?></textarea>
                    </div>
                </div>

                <hr class="my-4">

                <div class="d-flex justify-content-end gap-2">
                    <a href="<?= BASE_URL ?>/medicines" class="btn btn-light px-4">إلغاء</a>
                    <button type="submit" class="btn btn-primary px-5">
                        <i class="bi bi-check-circle me-1"></i> حفظ الدواء
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
