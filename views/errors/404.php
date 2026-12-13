<?php
/**
 * 404 Error View - Page Not Found
 * Captured by the main layout (views/layouts/app.php).
 */
?>
<div class="row justify-content-center py-5">
    <div class="col-md-8 col-lg-6 text-center">
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
            <div class="mb-4">
                <div class="d-inline-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary rounded-circle" style="width: 100px; height: 100px;">
                    <i class="bi bi-question-diamond fs-1"></i>
                </div>
            </div>
            <h1 class="display-4 fw-bold text-dark mb-2">404</h1>
            <h4 class="fw-bold text-secondary mb-3">الصفحة المطلوبة غير موجودة</h4>
            <p class="text-muted mb-4">
                عذراً، لم نتمكن من العثور على الصفحة التي تبحث عنها. ربما تم نقلها، أو تم حذفها، أو أن الرابط الذي اتبعته غير صحيح.
            </p>
            <div class="d-flex justify-content-center gap-2">
                <a href="<?= BASE_URL ?>/dashboard" class="btn btn-primary px-4 py-2">
                    <i class="bi bi-house-door me-1"></i> العودة للوحة التحكم
                </a>
                <button onclick="window.history.back()" class="btn btn-outline-secondary px-4 py-2">
                    <i class="bi bi-arrow-right me-1"></i> رجوع للخلف
                </button>
            </div>
        </div>
    </div>
</div>
