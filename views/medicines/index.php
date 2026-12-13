<div class="container-fluid py-2">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-capsule text-primary me-2"></i>إدارة الأدوية والمستودع</h3>
            <p class="text-muted mb-0">قائمة الأدوية المتوفرة والمخزون الصيدلاني وتنبيهات النواقص</p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/medicines/create" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1"></i> إضافة دواء جديد
            </a>
        </div>
    </div>

    <!-- Low Stock Alert Banner -->
    <?php if ($lowStockCount > 0): ?>
        <div class="alert alert-warning border-warning shadow-sm d-flex align-items-center justify-content-between mb-4">
            <div class="d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill fs-3 text-warning me-3"></i>
                <div>
                    <h6 class="alert-heading fw-bold mb-1">تنبيه انخفاض المخزون</h6>
                    <span class="mb-0">
                        يوجد <strong><?= (int)$lowStockCount ?></strong> أدوية وصلت إلى حد إعادة الطلب أو أقل وتتطلب التوريد فوراً.
                    </span>
                </div>
            </div>
            <div>
                <?php if ($lowStockOnly): ?>
                    <a href="<?= BASE_URL ?>/medicines" class="btn btn-sm btn-outline-dark">
                        <i class="bi bi-list me-1"></i> عرض كافة الأدوية
                    </a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/medicines?low_stock=1" class="btn btn-sm btn-warning text-dark fw-bold">
                        <i class="bi bi-filter me-1"></i> تصفية النواقص فقط
                    </a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Filter & Search Card -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form action="<?= BASE_URL ?>/medicines" method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-bold">البحث بالاسم أو الشركة المصنعة</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="الاسم العلمي، التجاري، المصنع..." value="<?= htmlspecialchars($search ?? '') ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">التصنيف</label>
                    <select name="category" class="form-select">
                        <option value="">-- جميع التصنيفات --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat) ?>" <?= ($category === $cat) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">الحالة</label>
                    <select name="status" class="form-select">
                        <option value="">-- جميع الحالات --</option>
                        <option value="Available" <?= ($status === 'Available') ? 'selected' : '' ?>>متاح (Available)</option>
                        <option value="Out of Stock" <?= ($status === 'Out of Stock') ? 'selected' : '' ?>>نفد المخزون (Out of Stock)</option>
                        <option value="Discontinued" <?= ($status === 'Discontinued') ? 'selected' : '' ?>>متوقف (Discontinued)</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-secondary w-100">
                        <i class="bi bi-funnel me-1"></i> تصفية
                    </button>
                    <?php if (!empty($search) || !empty($category) || !empty($status) || $lowStockOnly): ?>
                        <a href="<?= BASE_URL ?>/medicines" class="btn btn-outline-secondary" title="إعادة ضبط">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Medicines Table Card -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-bold"><i class="bi bi-list-ul me-2"></i>سجل الأدوية المسجلة (<?= count($medicines) ?>)</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col">الاسم العلمي (Generic Name)</th>
                        <th scope="col">الاسم التجاري (Brand Name)</th>
                        <th scope="col">التصنيف</th>
                        <th scope="col">الشكل الصيدلاني</th>
                        <th scope="col" class="text-center">الكمية المتوفرة</th>
                        <th scope="col" class="text-center">حد الطلب</th>
                        <th scope="col">سعر الوحدة</th>
                        <th scope="col">الحالة</th>
                        <th scope="col" class="text-center">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($medicines)): ?>
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                لا توجد أدوية مطابقة للبحث
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($medicines as $index => $med): ?>
                            <?php
                                $isLowStock = ((int)$med['stock_quantity'] <= (int)$med['reorder_level']) && $med['status'] !== 'Discontinued';
                                $isOutOfStock = ((int)$med['stock_quantity'] <= 0);
                            ?>
                            <tr class="<?= $isLowStock ? 'table-warning bg-opacity-25' : '' ?>">
                                <td class="text-muted small"><?= $index + 1 ?></td>
                                <td>
                                    <strong class="text-dark"><?= htmlspecialchars($med['generic_name']) ?></strong>
                                    <?php if (!empty($med['strength'])): ?>
                                        <span class="badge bg-light text-dark border ms-1"><?= htmlspecialchars($med['strength']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= !empty($med['brand_name']) ? htmlspecialchars($med['brand_name']) : '<span class="text-muted">-</span>' ?></td>
                                <td>
                                    <span class="badge bg-secondary-subtle text-secondary"><?= htmlspecialchars($med['category'] ?? 'عام') ?></span>
                                </td>
                                <td>
                                    <i class="bi bi-capsule me-1 text-muted"></i><?= htmlspecialchars($med['dosage_form']) ?>
                                    <small class="text-muted">(<?= htmlspecialchars($med['unit']) ?>)</small>
                                </td>
                                <td class="text-center">
                                    <?php if ($isOutOfStock): ?>
                                        <span class="badge bg-danger p-2 fs-6">
                                            <i class="bi bi-x-circle me-1"></i>0 (نفد)
                                        </span>
                                    <?php elseif ($isLowStock): ?>
                                        <span class="badge bg-warning text-dark p-2 fs-6 border border-warning" title="المخزون أقل من أو يساوي حد إعادة الطلب">
                                            <i class="bi bi-exclamation-triangle-fill text-danger me-1"></i><?= (int)$med['stock_quantity'] ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-success-subtle text-success border border-success p-2 fs-6">
                                            <?= (int)$med['stock_quantity'] ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center text-muted">
                                    <?= (int)$med['reorder_level'] ?>
                                </td>
                                <td>
                                    <span class="fw-bold text-dark"><?= number_format((float)$med['unit_price'], 2) ?></span>
                                    <small class="text-muted">ريال</small>
                                </td>
                                <td>
                                    <?php if ($med['status'] === 'Available'): ?>
                                        <span class="badge bg-success">متاح</span>
                                    <?php elseif ($med['status'] === 'Out of Stock'): ?>
                                        <span class="badge bg-danger">نفد المخزون</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">متوقف</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <a href="<?= BASE_URL ?>/medicines/<?= (int)$med['id'] ?>/edit" class="btn btn-sm btn-outline-primary" title="تعديل الدواء">
                                        <i class="bi bi-pencil-square"></i> تعديل
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
