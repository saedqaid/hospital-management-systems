<h4 class="mb-4"><i class="bi bi-pencil"></i> تعديل بيانات الطبيب</h4>
<div class="card"><div class="card-body">
<form method="POST" action="<?= BASE_URL ?>/doctors/<?= $doctor['id'] ?>/update">
    <?= \App\Core\Csrf::tokenField() ?>
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label">الطبيب</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']) ?>" disabled>
        </div>
        <div class="col-md-6">
            <label class="form-label">القسم</label>
            <select name="department_id" class="form-select">
                <option value="">بدون قسم</option>
                <?php foreach ($departments as $dep): ?>
                <option value="<?= $dep['id'] ?>" <?= ($doctor['department_id'] ?? '') == $dep['id'] ? 'selected' : '' ?>><?= htmlspecialchars($dep['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6"><label class="form-label">التخصص</label><input type="text" name="specialization" class="form-control" value="<?= htmlspecialchars($doctor['specialization']) ?>" required></div>
        <div class="col-md-6"><label class="form-label">رقم الترخيص</label><input type="text" name="license_number" class="form-control" value="<?= htmlspecialchars($doctor['license_number'] ?? '') ?>"></div>
        <div class="col-md-6"><label class="form-label">المؤهل</label><input type="text" name="qualification" class="form-control" value="<?= htmlspecialchars($doctor['qualification'] ?? '') ?>"></div>
        <div class="col-md-3"><label class="form-label">سنوات الخبرة</label><input type="number" name="years_experience" class="form-control" value="<?= $doctor['years_experience'] ?? 0 ?>" min="0"></div>
        <div class="col-md-3"><label class="form-label">رسوم الاستشارة</label><input type="number" name="consultation_fee" class="form-control" step="0.01" value="<?= $doctor['consultation_fee'] ?? 0 ?>"></div>
        <div class="col-md-3"><label class="form-label">رقم الغرفة</label><input type="text" name="room_number" class="form-control" value="<?= htmlspecialchars($doctor['room_number'] ?? '') ?>"></div>
        <div class="col-md-3"><label class="form-label">الأيام المتاحة</label><input type="text" name="available_days" class="form-control" value="<?= htmlspecialchars($doctor['available_days'] ?? '') ?>"></div>
        <div class="col-md-3"><label class="form-label">من الساعة</label><input type="time" name="available_from" class="form-control" value="<?= $doctor['available_from'] ?? '' ?>"></div>
        <div class="col-md-3"><label class="form-label">إلى الساعة</label><input type="time" name="available_to" class="form-control" value="<?= $doctor['available_to'] ?? '' ?>"></div>
    </div>
    <div class="mt-4">
        <button type="submit" class="btn btn-success"><i class="bi bi-check-lg"></i> تحديث</button>
        <a href="<?= BASE_URL ?>/doctors" class="btn btn-secondary">إلغاء</a>
    </div>
</form>
</div></div>
