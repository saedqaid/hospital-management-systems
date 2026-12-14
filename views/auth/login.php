<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'تسجيل الدخول - نظام إدارة المستشفى') ?></title>
    <!-- Bootstrap 5.3 RTL -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Custom HMS Styles -->
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="login-page">
    <div class="card login-card shadow-lg border-0 bg-white m-3">
        <div class="card-body p-4 p-sm-5">
            <!-- System Logo & Header -->
            <div class="text-center mb-4">
                <div class="d-inline-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary rounded-circle mb-3 p-3" style="width: 76px; height: 76px;">
                    <i class="bi bi-hospital fs-1"></i>
                </div>
                <h4 class="fw-bold text-dark mb-1"><?= htmlspecialchars(defined('APP_NAME_AR') ? APP_NAME_AR : 'نظام إدارة المستشفى') ?></h4>
                <p class="text-muted small mb-0"><?= htmlspecialchars(defined('APP_NAME') ? APP_NAME : 'Hospital Management System') ?></p>
            </div>

            <!-- Flash Messages -->
            <?php
            $flashMessages = \App\Core\Session::getAllFlash();
            foreach ($flashMessages as $type => $message):
                $alertClass = match ($type) {
                    'error', 'danger' => 'danger',
                    'success' => 'success',
                    'warning' => 'warning',
                    default => 'info',
                };
                $iconClass = match ($type) {
                    'error', 'danger' => 'bi-exclamation-octagon-fill',
                    'success' => 'bi-check-circle-fill',
                    'warning' => 'bi-exclamation-triangle-fill',
                    default => 'bi-info-circle-fill',
                };
            ?>
                <div class="alert alert-<?= $alertClass ?> d-flex align-items-center mb-3 alert-dismissible fade show" role="alert">
                    <i class="bi <?= $iconClass ?> me-2 flex-shrink-0 fs-5"></i>
                    <div class="flex-grow-1 small"><?= htmlspecialchars($message) ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endforeach; ?>

            <!-- Login Form -->
            <form action="<?= BASE_URL ?>/login" method="POST" novalidate>
                <?= \App\Core\Csrf::tokenField() ?>

                <div class="mb-3">
                    <label for="email" class="form-label text-secondary fw-semibold small">
                        <i class="bi bi-envelope me-1"></i> البريد الإلكتروني
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted border-start-0"><i class="bi bi-at"></i></span>
                        <input type="email"
                               class="form-control"
                               id="email"
                               name="email"
                               placeholder="name@example.com"
                               required
                               autocomplete="email"
                               autofocus>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label text-secondary fw-semibold small">
                        <i class="bi bi-key me-1"></i> كلمة المرور
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted border-start-0"><i class="bi bi-lock"></i></span>
                        <input type="password"
                               class="form-control"
                               id="password"
                               name="password"
                               placeholder="••••••••"
                               required
                               autocomplete="current-password">
                    </div>
                </div>

                <div class="d-grid gap-2 mb-3">
                    <button type="submit" class="btn btn-primary btn-lg shadow-sm fw-bold">
                        <i class="bi bi-box-arrow-in-left me-1"></i> تسجيل الدخول
                    </button>
                </div>
            </form>
        </div>

        <div class="card-footer bg-light border-0 py-3 text-center text-muted small rounded-bottom-4">
            <span>&copy; <?= date('Y') ?> <?= htmlspecialchars(defined('APP_NAME_AR') ? APP_NAME_AR : 'نظام إدارة المستشفى') ?> - جميع الحقوق محفوظة</span>
            <div class="mt-1">تصميم وتحليل النظام: سعيد عبدالقادر الصبري | MIT License © 2026</div>
        </div>
    </div>

    <!-- Bootstrap 5.3 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
