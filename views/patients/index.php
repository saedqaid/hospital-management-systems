<div class="container-fluid py-4">
    <!-- Header & Breadcrumbs -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h2 class="h3 fw-bold text-gray-800 mb-1">
                <i class="bi bi-people-fill text-primary me-2"></i>إدارة المرضى
            </h2>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/dashboard" class="text-decoration-none">لوحة التحكم</a></li>
                    <li class="breadcrumb-item active" aria-current="page">قائمة المرضى</li>
                </ol>
            </nav>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/patients/create" class="btn btn-primary px-4 shadow-sm">
                <i class="bi bi-person-plus-fill me-1"></i> إضافة مريض جديد
            </a>
        </div>
    </div>

    <!-- Search & Filter Card -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <form method="GET" action="<?= BASE_URL ?>/patients" class="row g-3 align-items-end">
                <div class="col-md-6 col-lg-5">
                    <label for="search" class="form-label fw-semibold text-secondary">البحث في السجلات</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0 text-muted">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" class="form-control border-start-0" id="search" name="search" 
                               value="<?= htmlspecialchars($search ?? '', ENT_QUOTES, 'UTF-8') ?>" 
                               placeholder="ابحث برقم المريض، الاسم، رقم الهوية أو الهاتف...">
                    </div>
                </div>
                <div class="col-md-3 col-lg-3">
                    <label for="status" class="form-label fw-semibold text-secondary">الحالة</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">جميع الحالات</option>
                        <option value="active" <?= ($status ?? '') === 'active' ? 'selected' : '' ?>>نشط</option>
                        <option value="inactive" <?= ($status ?? '') === 'inactive' ? 'selected' : '' ?>>غير نشط</option>
                    </select>
                </div>
                <div class="col-md-3 col-lg-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill">
                        <i class="bi bi-filter me-1"></i> تطبيق التصفية
                    </button>
                    <?php if (!empty($search) || !empty($status)): ?>
                        <a href="<?= BASE_URL ?>/patients" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-counterclockwise"></i> إعادة تعيين
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Patients Data Table Card -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0 fw-bold text-dark">
                قائمة المرضى المسجلين 
                <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 ms-2">
                    <?= number_format($total ?? 0) ?> مريض
                </span>
            </h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-secondary">
                        <tr>
                            <th scope="col" class="py-3 px-3 text-center" style="width: 60px;">#</th>
                            <th scope="col" class="py-3">رقم المريض</th>
                            <th scope="col" class="py-3">اسم المريض</th>
                            <th scope="col" class="py-3">رقم الهاتف</th>
                            <th scope="col" class="py-3 text-center">الجنس</th>
                            <th scope="col" class="py-3 text-center">فصيلة الدم</th>
                            <th scope="col" class="py-3 text-center">الحالة</th>
                            <th scope="col" class="py-3 text-center" style="width: 180px;">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($patients)): ?>
                            <?php foreach ($patients as $index => $patient): ?>
                                <tr>
                                    <td class="text-center text-muted fw-semibold px-3">
                                        <?= (($currentPage - 1) * $perPage) + ($index + 1) ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary-subtle text-dark border font-monospace px-2 py-1">
                                            <?= htmlspecialchars($patient['patient_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center me-2" 
                                                 style="width: 38px; height: 38px; font-weight: bold;">
                                                <?= mb_substr(htmlspecialchars($patient['first_name'] ?? '', ENT_QUOTES, 'UTF-8'), 0, 1) ?>
                                            </div>
                                            <div>
                                                <a href="<?= BASE_URL ?>/patients/show?id=<?= (int)$patient['id'] ?>" class="text-decoration-none fw-bold text-dark hover-primary">
                                                    <?= htmlspecialchars(($patient['first_name'] ?? '') . ' ' . ($patient['last_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                                </a>
                                                <div class="small text-muted">
                                                    هوية: <?= htmlspecialchars($patient['national_id'] ?? 'غير مسجل', ENT_QUOTES, 'UTF-8') ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td dir="ltr" class="text-end">
                                        <a href="tel:<?= htmlspecialchars($patient['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="text-decoration-none text-dark">
                                            <i class="bi bi-telephone text-muted me-1"></i><?= htmlspecialchars($patient['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                    </td>
                                    <td class="text-center">
                                        <?php if (($patient['gender'] ?? '') === 'male'): ?>
                                            <span class="badge bg-info-subtle text-info border border-info-subtle px-2 py-1">
                                                <i class="bi bi-gender-male me-1"></i>ذكر
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                                                <i class="bi bi-gender-female me-1"></i>أنثى
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if (!empty($patient['blood_type'])): ?>
                                            <span class="badge bg-danger text-white rounded-pill px-2 py-1 font-monospace">
                                                <?= htmlspecialchars($patient['blood_type'], ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted small">غير محدد</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if (($patient['status'] ?? '') === 'active'): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">
                                                <i class="bi bi-check-circle me-1"></i>نشط
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-1">
                                                <i class="bi bi-dash-circle me-1"></i>غير نشط
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm" role="group">
                                            <a href="<?= BASE_URL ?>/patients/show?id=<?= (int)$patient['id'] ?>" 
                                               class="btn btn-outline-primary" title="عرض التفاصيل">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="<?= BASE_URL ?>/patients/edit?id=<?= (int)$patient['id'] ?>" 
                                               class="btn btn-outline-secondary" title="تعديل البيانات">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                            <button type="button" class="btn btn-outline-danger" 
                                                    title="حذف المريض"
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#deletePatientModal<?= (int)$patient['id'] ?>">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>

                                        <!-- Delete Confirmation Modal -->
                                        <div class="modal fade" id="deletePatientModal<?= (int)$patient['id'] ?>" tabindex="-1" aria-labelledby="modalLabel<?= (int)$patient['id'] ?>" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content">
                                                    <div class="modal-header bg-danger text-white">
                                                        <h5 class="modal-title fs-6" id="modalLabel<?= (int)$patient['id'] ?>">
                                                            <i class="bi bi-exclamation-triangle-fill me-2"></i> تأكيد حذف المريض
                                                        </h5>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                                                    </div>
                                                    <div class="modal-body text-start py-4">
                                                        <p class="mb-2">هل أنت متأكد من رغبتك في حذف ملف المريض التالي؟</p>
                                                        <div class="p-3 bg-light rounded text-dark border">
                                                            <strong><?= htmlspecialchars(($patient['first_name'] ?? '') . ' ' . ($patient['last_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
                                                            <div class="small text-muted mt-1">رقم المريض: <?= htmlspecialchars($patient['patient_number'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                                                        </div>
                                                        <p class="text-danger small mt-3 mb-0">
                                                            <i class="bi bi-info-circle me-1"></i> ملاحظة: إذا كان للمريض مواعيد أو وصفات مسجلة فسيتم تعطيل حسابه بدلاً من حذفه نهائياً لحفظ التاريخ الطبي.
                                                        </p>
                                                    </div>
                                                    <div class="modal-footer bg-light">
                                                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">إلغاء</button>
                                                        <form method="POST" action="<?= BASE_URL ?>/patients/delete" class="d-inline">
                                                            <?= \App\Core\Csrf::tokenField() ?>
                                                            <input type="hidden" name="id" value="<?= (int)$patient['id'] ?>">
                                                            <button type="submit" class="btn btn-danger btn-sm">
                                                                <i class="bi bi-trash me-1"></i> تأكيد الحذف
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <div class="text-muted">
                                        <i class="bi bi-folder-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                        <h6 class="fw-bold">لم يتم العثور على أي نتائج</h6>
                                        <p class="small text-secondary mb-3">لا يوجد مرضى مطابقين لمعايير البحث الحالية.</p>
                                        <a href="<?= BASE_URL ?>/patients/create" class="btn btn-sm btn-primary">
                                            <i class="bi bi-plus-lg me-1"></i> تسجيل مريض جديد الآن
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pagination Footer -->
        <?php if (($totalPages ?? 1) > 1): ?>
            <div class="card-footer bg-white border-top py-3 d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                <div class="small text-muted">
                    عرض السجلات من <?= (($currentPage - 1) * $perPage) + 1 ?> إلى <?= min($currentPage * $perPage, $total) ?> من إجمالي <?= number_format($total) ?> سجل
                </div>
                <nav aria-label="تنقل الصفحات">
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item <?= ($currentPage <= 1) ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= BASE_URL ?>/patients?page=<?= $currentPage - 1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>">
                                <i class="bi bi-chevron-right"></i> السابق
                            </a>
                        </li>
                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <?php if ($p == 1 || $p == $totalPages || ($p >= $currentPage - 2 && $p <= $currentPage + 2)): ?>
                                <li class="page-item <?= ($p == $currentPage) ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= BASE_URL ?>/patients?page=<?= $p ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>">
                                        <?= $p ?>
                                    </a>
                                </li>
                            <?php elseif ($p == 2 || $p == $totalPages - 1): ?>
                                <li class="page-item disabled"><span class="page-link">...</span></li>
                            <?php endif; ?>
                        <?php endfor; ?>
                        <li class="page-item <?= ($currentPage >= $totalPages) ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= BASE_URL ?>/patients?page=<?= $currentPage + 1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>">
                                التالي <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    </div>
</div>
