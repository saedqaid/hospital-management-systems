<?php
/**
 * 403 Error View - Access Denied / Forbidden
 * Captured by the main layout (views/layouts/app.php).
 */
?>
<div class="row justify-content-center py-5">
    <div class="col-md-8 col-lg-6 text-center">
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
            <div class="mb-4">
                <div class="d-inline-flex align-items-center justify-content-center bg-danger bg-opacity-10 text-danger rounded-circle" style="width: 100px; height: 100px;">
                    <i class="bi bi-shield-lock-fill fs-1"></i>
                </div>
            </div>
            <h1 class="display-4 fw-bold text-danger mb-2">403</h1>
            <h4 class="fw-bold text-dark mb-3">تم رفض الوصول - غير مصرح</h4>
            <p class="text-muted mb-4">
                عذراً، ليس لديك الصلاحيات اللازمة للوصول إلى هذه الصفحة أو تنفيذ هذا الإجراء. إذا كنت تعتقد أن هذا خطأ، يرجى مراجعة مسؤول النظام.
            </p>
            <div class="d-flex justify-content-center flex-wrap gap-2">
                <a href="<?= BASE_URL ?>/dashboard" class="btn btn-primary px-4 py-2">
                    <i class="bi bi-house-door me-1"></i> العودة للوحة التحكم
                </a>
                <a href="<?= BASE_URL ?>/logout" class="btn btn-outline-danger px-4 py-2">
                    <i class="bi bi-box-arrow-right me-1"></i> تسجيل الدخول بحساب آخر
                </a>
            </div>
        </div>
    </div>
</div>
