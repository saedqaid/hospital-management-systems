<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1 text-primary fw-bold"><i class="bi bi-shield-check me-2"></i>إدارة مطالبات التأمين الصحي</h4>
        <p class="text-muted mb-0">متابعة مطالبات التأمين الطبي، التدقيق المالي، والتحكيم مع الشركات الضامنة</p>
    </div>
    <div class="d-flex gap-2">
        <a href="/insurance/companies" class="btn btn-outline-primary">
            <i class="bi bi-buildings me-1"></i> شركات وخطط التأمين
        </a>
    </div>
</div>

<!-- Real KPI Metrics -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm stat-card">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary me-3">
                        <i class="bi bi-file-earmark-medical fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small">إجمالي المطالبات</div>
                        <h4 class="fw-bold mb-0"><?= number_format($stats['total_claims']) ?></h4>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm stat-card">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon bg-info bg-opacity-10 text-info me-3">
                        <i class="bi bi-cash-stack fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small">إجمالي مبالغ المطالبات</div>
                        <h4 class="fw-bold mb-0"><?= number_format($stats['total_claimed_amount'], 2) ?> <small class="fs-6 text-muted">ر.س</small></h4>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm stat-card">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon bg-success bg-opacity-10 text-success me-3">
                        <i class="bi bi-check-circle fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small">المبالغ المعتمدة والمحصلة</div>
                        <h4 class="fw-bold mb-0 text-success"><?= number_format($stats['approved_amount'], 2) ?> <small class="fs-6 text-muted">ر.س</small></h4>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm stat-card">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning me-3">
                        <i class="bi bi-hourglass-split fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small">مطالبات قيد المراجعة</div>
                        <h4 class="fw-bold mb-0 text-warning"><?= number_format($stats['pending_count']) ?></h4>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filter card -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="/insurance" class="row g-3">
            <div class="col-md-4">
                <label class="form-label small text-muted">البحث</label>
                <input type="text" name="search" class="form-control" placeholder="رقم المطالبة، اسم المريض، رقم الفاتورة..." value="<?= htmlspecialchars($filters['search']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted">شركة التأمين</label>
                <select name="company_id" class="form-select">
                    <option value="">جميع الشركات</option>
                    <?php foreach ($companies as $comp): ?>
                        <option value="<?= $comp['id'] ?>" <?= $filters['company_id'] == $comp['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($comp['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted">حالة المطالبة</label>
                <select name="status" class="form-select">
                    <option value="">جميع الحالات</option>
                    <option value="Draft" <?= $filters['status'] === 'Draft' ? 'selected' : '' ?>>مسودة</option>
                    <option value="Submitted" <?= $filters['status'] === 'Submitted' ? 'selected' : '' ?>>تم الإرسال</option>
                    <option value="Under-Review" <?= $filters['status'] === 'Under-Review' ? 'selected' : '' ?>>قيد المراجعة</option>
                    <option value="Approved" <?= $filters['status'] === 'Approved' ? 'selected' : '' ?>>معتمدة</option>
                    <option value="Rejected" <?= $filters['status'] === 'Rejected' ? 'selected' : '' ?>>مرفوضة</option>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i> تصفية</button>
                <a href="/insurance" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Claims Table -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">رقم المطالبة</th>
                        <th>المريض</th>
                        <th>شركة التأمين</th>
                        <th>الخطة التأمينية</th>
                        <th>رقم الفاتورة</th>
                        <th>المبلغ المطالب به</th>
                        <th>المبلغ المعتمد</th>
                        <th>الحالة</th>
                        <th class="text-end pe-3">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($claims)): ?>
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-file-earmark-x display-6 d-block mb-2 text-secondary"></i>
                                لا توجد مطالبات تأمينية مسجلة مطابقة لمعايير البحث.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($claims as $claim): ?>
                            <tr>
                                <td class="ps-3 fw-bold text-primary">
                                    <?= htmlspecialchars($claim['claim_number']) ?>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= htmlspecialchars($claim['patient_name']) ?></div>
                                    <small class="text-muted">#<?= htmlspecialchars($claim['patient_number']) ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">
                                        <?= htmlspecialchars($claim['company_name']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="small text-muted"><?= htmlspecialchars($claim['plan_name']) ?></span>
                                </td>
                                <td>
                                    <span class="fw-medium text-dark"><?= htmlspecialchars($claim['invoice_number']) ?></span>
                                </td>
                                <td class="fw-bold">
                                    <?= number_format($claim['total_claimed_amount'], 2) ?> ر.س
                                </td>
                                <td class="fw-bold text-success">
                                    <?= $claim['approved_amount'] !== null ? number_format($claim['approved_amount'], 2) . ' ر.س' : '—' ?>
                                </td>
                                <td>
                                    <?php
                                    $claimBadges = [
                                        'Draft' => 'bg-secondary',
                                        'Submitted' => 'bg-info text-dark',
                                        'Under-Review' => 'bg-warning text-dark',
                                        'Approved' => 'bg-success',
                                        'Partially-Approved' => 'bg-primary',
                                        'Rejected' => 'bg-danger'
                                    ];
                                    $claimStatusNames = [
                                        'Draft' => 'مسودة',
                                        'Submitted' => 'مرسلة',
                                        'Under-Review' => 'قيد التدقيق',
                                        'Approved' => 'معتمدة بالكامل',
                                        'Partially-Approved' => 'معتمدة جزئياً',
                                        'Rejected' => 'مرفوضة'
                                    ];
                                    ?>
                                    <span class="badge <?= $claimBadges[$claim['status']] ?? 'bg-secondary' ?>">
                                        <?= $claimStatusNames[$claim['status']] ?? $claim['status'] ?>
                                    </span>
                                </td>
                                <td class="text-end pe-3">
                                    <a href="/insurance/show?id=<?= $claim['id'] ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-clipboard2-check me-1"></i> مراجعة وتحكيم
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
