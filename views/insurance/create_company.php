<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1 text-primary fw-bold"><i class="bi bi-building-add me-2"></i>إضافة شركة تأمين جديدة</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="/dashboard">الرئيسية</a></li>
                <li class="breadcrumb-item"><a href="/insurance">التأمين</a></li>
                <li class="breadcrumb-item active">إضافة شركة</li>
            </ol>
        </nav>
    </div>
    <a href="/insurance/companies" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-right me-1"></i> العودة للشركات
    </a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="card-title mb-0 fw-bold">بيانات شركة التأمين والخطة الابتدائية</h5>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="/insurance/companies">
                    <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::generate() ?>">

                    <div class="row g-3 mb-4">
                        <div class="col-md-8">
                            <label class="form-label fw-bold">اسم الشركة <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="مثال: شركة الدرع العربي للتأمين" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">كود الشركة (Code) <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control" placeholder="مثال: SHIELD-SA" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">رقم الهاتف المباشر <span class="text-danger">*</span></label>
                            <input type="text" name="phone" class="form-control" placeholder="920000000" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">البريد الإلكتروني للتحكيم</label>
                            <input type="email" name="email" class="form-control" placeholder="claims@insurance.com">
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-bold">رابط بوابة المطالبات (Portal URL)</label>
                            <input type="url" name="portal_url" class="form-control" placeholder="https://claims-portal.com">
                        </div>
                    </div>

                    <h6 class="fw-bold text-primary border-bottom pb-2 mb-3">الخطة التأمينية الافتراضية</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">اسم الخطة / الفئة</label>
                            <input type="text" name="plan_name" class="form-control" placeholder="مثال: الفئة الفضية (Silver Class)" value="الخطة الأساسية الشاملة">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">نسبة التغطية (%)</label>
                            <input type="number" step="0.01" name="coverage_percentage" class="form-control" value="80.00" min="0" max="100">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">مبلغ التحمل (ر.س)</label>
                            <input type="number" step="0.01" name="copay_amount" class="form-control" value="50.00" min="0">
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 border-top pt-3">
                        <a href="/insurance/companies" class="btn btn-light">إلغاء</a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check-circle me-1"></i> حفظ شركة التأمين
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
