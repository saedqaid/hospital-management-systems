<?php
/**
 * Users List View
 * @var array $users
 * @var array $roles
 */
use App\Core\Session;

$flashSuccess = Session::getFlash('success');
$flashError = Session::getFlash('error');
?>

<div class="container-fluid py-4" dir="rtl">
    <!-- Header Section -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="h3 fw-bold text-dark mb-1">
                <i class="bi bi-people-fill text-primary me-2"></i>إدارة مستخدمي النظام
            </h2>
            <p class="text-muted mb-0">عرض وإدارة الحسابات، الأدوار الوظيفية، وصلاحيات الوصول للنظام</p>
        </div>
        <div>
            <a href="<?= htmlspecialchars(BASE_URL . '/users/create') ?>" class="btn btn-primary shadow-sm">
                <i class="bi bi-person-plus-fill me-1"></i>إضافة مستخدم جديد
            </a>
        </div>
    </div>

    <!-- Flash Messages -->
    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>
            <?= htmlspecialchars($flashSuccess) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <?= htmlspecialchars($flashError) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Summary Stats Bar -->
    <?php
    $totalUsers = count($users);
    $activeCount = 0;
    $rolesCount = [];
    foreach ($users as $u) {
        if (($u['status'] ?? '') === 'active') {
            $activeCount++;
        }
        $rName = $u['role_name'] ?? 'other';
        $rolesCount[$rName] = ($rolesCount[$rName] ?? 0) + 1;
    }
    ?>
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small">إجمالي المستخدمين</span>
                        <h4 class="fw-bold mb-0 text-dark"><?= number_format($totalUsers) ?></h4>
                    </div>
                    <div class="p-2 bg-primary-subtle text-primary rounded">
                        <i class="bi bi-people fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small">الحسابات النشطة</span>
                        <h4 class="fw-bold mb-0 text-success"><?= number_format($activeCount) ?></h4>
                    </div>
                    <div class="p-2 bg-success-subtle text-success rounded">
                        <i class="bi bi-person-check fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small">الأطباء</span>
                        <h4 class="fw-bold mb-0 text-info"><?= number_format($rolesCount['doctor'] ?? 0) ?></h4>
                    </div>
                    <div class="p-2 bg-info-subtle text-info rounded">
                        <i class="bi bi-heart-pulse fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small">مدراء النظام</span>
                        <h4 class="fw-bold mb-0 text-danger"><?= number_format($rolesCount['admin'] ?? 0) ?></h4>
                    </div>
                    <div class="p-2 bg-danger-subtle text-danger rounded">
                        <i class="bi bi-shield-lock fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Users Table Card -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="fw-bold mb-0 text-dark">قائمة المستخدمين</h5>
            <div class="text-muted small">
                إجمالي السجلات: <span class="fw-bold text-dark"><?= count($users) ?></span>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 5%;">#</th>
                            <th>المستخدم</th>
                            <th>البريد الإلكتروني</th>
                            <th>الدور الوظيفي</th>
                            <th>رقم الهاتف</th>
                            <th>الحالة</th>
                            <th>آخر تسجيل دخول</th>
                            <th class="text-center" style="width: 12%;">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($users)): ?>
                            <?php 
                            $roleBadges = [
                                'admin'        => ['label' => 'مدير النظام', 'class' => 'bg-danger-subtle text-danger border border-danger-subtle'],
                                'doctor'       => ['label' => 'طبيب', 'class' => 'bg-primary-subtle text-primary border border-primary-subtle'],
                                'receptionist' => ['label' => 'موظف استقبال', 'class' => 'bg-info-subtle text-info border border-info-subtle'],
                                'pharmacist'   => ['label' => 'صيدلي', 'class' => 'bg-success-subtle text-success border border-success-subtle'],
                                'lab_staff'    => ['label' => 'فني مختبر', 'class' => 'bg-warning-subtle text-warning border border-warning-subtle'],
                                'patient'      => ['label' => 'مريض', 'class' => 'bg-secondary-subtle text-secondary border border-secondary-subtle'],
                            ];

                            $statusBadges = [
                                'active'    => ['label' => 'نشط', 'class' => 'bg-success'],
                                'inactive'  => ['label' => 'غير نشط', 'class' => 'bg-secondary'],
                                'suspended' => ['label' => 'معلق', 'class' => 'bg-warning text-dark'],
                            ];
                            ?>
                            <?php foreach ($users as $user): ?>
                                <?php 
                                $rKey = $user['role_name'] ?? '';
                                $roleDisplay = $user['role_display_name'] ?? ($roleBadges[$rKey]['label'] ?? $rKey);
                                $roleClass = $roleBadges[$rKey]['class'] ?? 'bg-light text-dark border';

                                $sKey = $user['status'] ?? 'active';
                                $statusInfo = $statusBadges[$sKey] ?? ['label' => $sKey, 'class' => 'bg-secondary'];
                                ?>
                                <tr>
                                    <td><?= (int) $user['id'] ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="bg-primary-subtle text-primary fw-bold rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 38px; height: 38px; min-width: 38px;">
                                                <?= mb_substr($user['first_name'] ?? '', 0, 1, 'UTF-8') ?>
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark">
                                                    <?= htmlspecialchars(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?>
                                                </div>
                                                <small class="text-muted">
                                                    <?= ($user['gender'] ?? '') === 'male' ? 'ذكر' : (($user['gender'] ?? '') === 'female' ? 'أنثى' : '') ?>
                                                </small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <a href="mailto:<?= htmlspecialchars($user['email'] ?? '') ?>" class="text-decoration-none">
                                            <?= htmlspecialchars($user['email'] ?? '-') ?>
                                        </a>
                                    </td>
                                    <td>
                                        <span class="badge <?= $roleClass ?> px-2 py-1">
                                            <?= htmlspecialchars($roleDisplay) ?>
                                        </span>
                                    </td>
                                    <td dir="ltr" class="text-end">
                                        <?= htmlspecialchars($user['phone'] ?? '-') ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= $statusInfo['class'] ?> px-2 py-1">
                                            <?= htmlspecialchars($statusInfo['label']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (!empty($user['last_login'])): ?>
                                            <span class="small text-muted" title="<?= htmlspecialchars($user['last_login']) ?>">
                                                <i class="bi bi-clock me-1"></i><?= htmlspecialchars($user['last_login']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted small">لم يسجل دخول</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <a href="<?= htmlspecialchars(BASE_URL . '/users/edit/' . $user['id']) ?>" 
                                           class="btn btn-sm btn-outline-primary"
                                           title="تعديل المستخدم">
                                            <i class="bi bi-pencil-square me-1"></i>تعديل
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-person-x fs-1 d-block mb-2 text-secondary"></i>
                                    لا يوجد مستخدمون مسجلون حالياً
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
