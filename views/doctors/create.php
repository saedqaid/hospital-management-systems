<h4 class="mb-4"><i class="bi bi-plus-lg"></i> إضافة طبيب جديد</h4>
<div class="card"><div class="card-body">
<form method="POST" action="<?= BASE_URL ?>/doctors/store">
    <?= \App\Core\Csrf::tokenField() ?>
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label">المستخدم (حساب الطبيب)</label>
            <select name="user_id" class="form-select" required>
                <option value="">اختر مستخدم...</option>
                <?php foreach ($users as $u): ?>
                <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['first_name'] . ' ' . $u['last_name'] . ' - ' . $u['email']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label">القسم</label>
            <select name="department_id" class="form-select">
                <option value="">اختر قسم...</option>
                <?php foreach ($departments as $dep): ?>
                <option value="<?= $dep['id'] ?>"><?= htmlspecialchars($dep['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6"><label class="form-label">التخصص</label><input type="text" name="specialization" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">رقم الترخيص</label><input type="text" name="license_number" class="form-control"></div>
        <div class="col-md-6"><label class="form-label">المؤهل</label><input type="text" name="qualification" class="form-control"></div>
        <div class="col-md-3"><label class="form-label">سنوات الخبرة</label><input type="number" name="years_experience" class="form-control" min="0"></div>
        <div class="col-md-3"><label class="form-label">رسوم الاستشارة</label><input type="number" name="consultation_fee" class="form-control" step="0.01" min="0"></div>
        <div class="col-md-3"><label class="form-label">رقم الغرفة</label><input type="text" name="room_number" class="form-control"></div>
        <div class="col-md-3"><label class="form-label">الأيام المتاحة</label><input type="text" name="available_days" class="form-control" placeholder="Mon,Tue,Wed"></div>
        <div class="col-md-3"><label class="form-label">من الساعة</label><input type="time" name="available_from" class="form-control"></div>
        <div class="col-md-3"><label class="form-label">إلى الساعة</label><input type="time" name="available_to" class="form-control"></div>
    </div>
    <div class="mt-4">
        <button type="submit" class="btn btn-success"><i class="bi bi-check-lg"></i> حفظ</button>
        <a href="<?= BASE_URL ?>/doctors" class="btn btn-secondary">إلغاء</a>
    </div>
</form>
</div></div>
