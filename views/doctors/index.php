<div class="d-flex justify-content-between align-items-center mb-4">
    <h4><i class="bi bi-person-badge"></i> الأطباء</h4>
    <?php if (\App\Core\Auth::isAdmin()): ?>
    <a href="<?= BASE_URL ?>/doctors/create" class="btn btn-primary"><i class="bi bi-plus-lg"></i> إضافة طبيب</a>
    <?php endif; ?>
</div>
<div class="card">
    <div class="card-body">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-8">
                <input type="text" name="search" class="form-control" placeholder="بحث بالاسم أو التخصص..." value="<?= htmlspecialchars($search ?? '') ?>">
            </div>
            <div class="col-md-2"><button class="btn btn-outline-primary w-100">بحث</button></div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr><th>#</th><th>الاسم</th><th>التخصص</th><th>القسم</th><th>رسوم الاستشارة</th><th>الحالة</th><th>إجراءات</th></tr>
                </thead>
                <tbody>
                <?php if (empty($doctors)): ?>
                    <tr><td colspan="7" class="text-center text-muted">لا توجد بيانات</td></tr>
                <?php else: ?>
                    <?php foreach ($doctors as $d): ?>
                    <tr>
                        <td><?= $d['id'] ?></td>
                        <td><?= htmlspecialchars($d['first_name'] . ' ' . $d['last_name']) ?></td>
                        <td><?= htmlspecialchars($d['specialization']) ?></td>
                        <td><?= htmlspecialchars($d['department_name'] ?? '-') ?></td>
                        <td><?= number_format($d['consultation_fee'], 2) ?> ر.س</td>
                        <td><span class="badge bg-<?= $d['user_status'] === 'Active' ? 'success' : 'secondary' ?>"><?= $d['user_status'] ?></span></td>
                        <td>
                            <a href="<?= BASE_URL ?>/doctors/<?= $d['id'] ?>" class="btn btn-sm btn-info"><i class="bi bi-eye"></i></a>
                            <a href="<?= BASE_URL ?>/doctors/<?= $d['id'] ?>/edit" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
