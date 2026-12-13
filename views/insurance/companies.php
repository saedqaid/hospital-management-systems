<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1 text-primary fw-bold"><i class="bi bi-buildings me-2"></i>شركات وخطط التأمين الصحي المعتمدة</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="/dashboard">الرئيسية</a></li>
                <li class="breadcrumb-item"><a href="/insurance">مطالبات التأمين</a></li>
                <li class="breadcrumb-item active">الشركات والخطط</li>
            </ol>
        </nav>
    </div>
    <div>
        <a href="/insurance/companies/create" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i> إضافة شركة تأمين جديدة
        </a>
    </div>
</div>

<div class="row g-4">
    <?php foreach ($companies as $comp): ?>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 fw-bold text-dark">
                        <i class="bi bi-shield-check text-primary me-2"></i><?= htmlspecialchars($comp['name']) ?>
                    </h5>
                    <span class="badge bg-primary"><?= htmlspecialchars($comp['code']) ?></span>
                </div>
                <div class="card-body">
                    <div class="row mb-3 text-muted small">
                        <div class="col-sm-6">
                            <i class="bi bi-telephone me-1"></i> <?= htmlspecialchars($comp['phone']) ?>
                        </div>
                        <div class="col-sm-6">
                            <i class="bi bi-envelope me-1"></i> <?= htmlspecialchars($comp['email'] ?: '—') ?>
                        </div>
                    </div>

                    <h6 class="fw-bold text-secondary mb-2">الخطط والتغطيات التأمينية:</h6>
                    <?php if (empty($comp['plans'])): ?>
                        <div class="alert alert-light border py-2 text-muted small mb-0">لا توجد خطط مسجلة لهذه الشركة بعد.</div>
                    <?php else: ?>
                        <div class="list-group list-group-flush border rounded">
                            <?php foreach ($comp['plans'] as $plan): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center py-2">
                                    <div>
                                        <div class="fw-semibold text-dark"><?= htmlspecialchars($plan['plan_name']) ?></div>
                                        <small class="text-muted">الحد السنوي: <?= $plan['max_annual_limit'] ? number_format($plan['max_annual_limit'], 0) . ' ر.س' : 'مفتوح' ?></small>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-success fs-6"><?= $plan['coverage_percentage'] ?>% تغطية</span>
                                        <div class="small text-muted">تحمل المريض: <?= number_format($plan['copay_amount'], 2) ?> ر.س</div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
