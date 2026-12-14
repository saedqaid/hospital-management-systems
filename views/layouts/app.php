<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'HMS') ?> - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<?php if (\App\Core\Auth::check()): ?>
<?php $currentUser = \App\Core\Auth::user(); ?>
<!-- Sidebar -->
<div class="d-flex" id="wrapper">
    <div class="sidebar bg-dark text-white" id="sidebar">
        <div class="sidebar-header p-3 border-bottom border-secondary">
            <h5 class="mb-0"><i class="bi bi-hospital"></i> HMS</h5>
            <small class="text-muted">نظام إدارة المستشفى</small>
        </div>
        <nav class="nav flex-column p-2">
            <a class="nav-link text-white" href="<?= BASE_URL ?>/dashboard"><i class="bi bi-speedometer2"></i> لوحة التحكم</a>

            <?php if (\App\Core\Auth::hasRole(['admin','receptionist','doctor'])): ?>
            <a class="nav-link text-white" href="<?= BASE_URL ?>/patients"><i class="bi bi-people"></i> المرضى</a>
            <?php endif; ?>

            <?php if (\App\Core\Auth::hasRole(['admin','receptionist'])): ?>
            <a class="nav-link text-white" href="<?= BASE_URL ?>/doctors"><i class="bi bi-person-badge"></i> الأطباء</a>
            <?php endif; ?>

            <?php if (\App\Core\Auth::hasRole(['admin','receptionist','doctor','patient'])): ?>
            <a class="nav-link text-white" href="<?= BASE_URL ?>/appointments"><i class="bi bi-calendar-check"></i> المواعيد</a>
            <a class="nav-link text-white" href="<?= BASE_URL ?>/appointments/queue"><i class="bi bi-people-fill"></i> طابور الانتظار</a>
            <?php endif; ?>


            <?php if (\App\Core\Auth::hasRole(['admin','doctor','pharmacist'])): ?>
            <a class="nav-link text-white" href="<?= BASE_URL ?>/prescriptions"><i class="bi bi-file-earmark-medical"></i> الوصفات</a>
            <?php endif; ?>

            <?php if (\App\Core\Auth::hasRole(['admin','pharmacist'])): ?>
            <a class="nav-link text-white" href="<?= BASE_URL ?>/medicines"><i class="bi bi-capsule"></i> الأدوية</a>
            <?php endif; ?>

            <?php if (\App\Core\Auth::hasRole(['admin','doctor','lab_staff'])): ?>
            <a class="nav-link text-white" href="<?= BASE_URL ?>/laboratory"><i class="bi bi-droplet"></i> المختبر</a>
            <?php endif; ?>

            <?php if (\App\Core\Auth::hasRole(['admin','doctor','radiologist'])): ?>
            <a class="nav-link text-white" href="<?= BASE_URL ?>/radiology"><i class="bi bi-radioactive"></i> الأشعة والتصوير</a>
            <?php endif; ?>

            <?php if (\App\Core\Auth::hasRole(['admin','doctor','nurse','receptionist'])): ?>
            <a class="nav-link text-white" href="<?= BASE_URL ?>/inpatient"><i class="bi bi-hospital"></i> التنويم والأجنحة</a>
            <?php endif; ?>

            <?php if (\App\Core\Auth::can('icu.view') || \App\Core\Auth::hasRole(['admin','doctor','nurse'])): ?>
            <a class="nav-link text-white" href="<?= BASE_URL ?>/icu"><i class="bi bi-activity"></i> العناية المركزة (ICU)</a>
            <?php endif; ?>

            <?php if (\App\Core\Auth::can('blood.view') || \App\Core\Auth::hasRole(['admin','doctor','lab_staff','nurse'])): ?>
            <a class="nav-link text-white" href="<?= BASE_URL ?>/blood-bank"><i class="bi bi-droplet-half"></i> بنك الدم ونقل الدم</a>
            <?php endif; ?>



            <?php if (\App\Core\Auth::hasRole(['admin','doctor','nurse','receptionist'])): ?>
            <a class="nav-link text-white" href="<?= BASE_URL ?>/emergency"><i class="bi bi-heart-pulse"></i> قسم الطوارئ والفرز</a>
            <?php endif; ?>

            <?php if (\App\Core\Auth::hasRole(['admin','doctor'])): ?>
            <a class="nav-link text-white" href="<?= BASE_URL ?>/surgeries"><i class="bi bi-scissors"></i> العمليات الجراحية</a>
            <?php endif; ?>

            <?php if (\App\Core\Auth::hasRole(['admin','receptionist','accountant'])): ?>
            <a class="nav-link text-white" href="<?= BASE_URL ?>/billing"><i class="bi bi-receipt"></i> الفواتير والتحصيل</a>
            <a class="nav-link text-white" href="<?= BASE_URL ?>/insurance"><i class="bi bi-shield-check"></i> التأمين الطبي</a>
            <?php endif; ?>

            <?php if (\App\Core\Auth::hasRole(['admin','super_admin'])): ?>
            <a class="nav-link text-white" href="<?= BASE_URL ?>/reports"><i class="bi bi-graph-up"></i> التقارير والتحليلات</a>
            <a class="nav-link text-white" href="<?= BASE_URL ?>/audit"><i class="bi bi-shield-lock"></i> سجل التدقيق والأمان</a>
            <a class="nav-link text-white" href="<?= BASE_URL ?>/users"><i class="bi bi-gear"></i> المستخدمين والصلاحيات</a>
            <?php endif; ?>
        </nav>
    </div>

    <!-- Page Content -->
    <div id="page-content" class="flex-grow-1">
        <!-- Top Navbar -->
        <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm px-3">
            <button class="btn btn-sm btn-outline-secondary me-2" id="sidebarToggle"><i class="bi bi-list"></i></button>
            <span class="navbar-text me-auto fw-bold"><?= htmlspecialchars($pageTitle ?? 'لوحة التحكم') ?></span>
            <div class="dropdown">
                <button class="btn btn-light dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle"></i> <?= htmlspecialchars($currentUser['name'] ?? 'المستخدم') ?>
                    <span class="badge bg-primary"><?= htmlspecialchars($currentUser['role_display'] ?? $currentUser['role'] ?? '') ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-start">
                    <li><a class="dropdown-item" href="<?= BASE_URL ?>/logout"><i class="bi bi-box-arrow-right"></i> تسجيل الخروج</a></li>
                </ul>
            </div>
        </nav>

        <!-- Flash Messages -->
        <div class="container-fluid p-4">
            <?php foreach (\App\Core\Session::getAllFlash() as $type => $msg): ?>
            <div class="alert alert-<?= in_array($type, ['error', 'danger']) ? 'danger' : ($type === 'success' ? 'success' : ($type === 'warning' ? 'warning' : 'info')) ?> alert-dismissible fade show">
                <?php if (is_array($msg)): ?>
                    <ul class="mb-0 ps-3">
                        <?php foreach ($msg as $m): ?>
                            <li><?= htmlspecialchars((string)$m) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <?= htmlspecialchars((string)$msg) ?>
                <?php endif; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endforeach; ?>

            <!-- Main Content -->
            <?= $content ?>
        </div>
        <footer class="text-center text-muted small py-2">
            تصميم وتحليل النظام: سعيد عبدالقادر الصبري | MIT License © 2026
        </footer>
    </div>
</div>
<?php else: ?>
    <!-- No sidebar for guest pages (login) -->
    <?= $content ?>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>

</body>
</html>
