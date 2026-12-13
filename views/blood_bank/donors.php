<!-- Quick Navigation Bar -->
<div class="card shadow-sm mb-4 border-0">
    <div class="card-body p-2 d-flex justify-content-between align-items-center flex-wrap bg-light rounded">
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/blood-bank" class="btn btn-outline-danger btn-sm"><i class="bi bi-speedometer2"></i> لوحة المراقبة</a>
            <a href="<?= BASE_URL ?>/blood-bank/donors" class="btn btn-danger btn-sm"><i class="bi bi-person-plus"></i> إدارة المتبرعين والتبرع</a>
            <a href="<?= BASE_URL ?>/blood-bank/units" class="btn btn-outline-danger btn-sm"><i class="bi bi-shield-check"></i> المخزون وفحص الفيروسات</a>
            <a href="<?= BASE_URL ?>/blood-bank/crossmatch" class="btn btn-outline-danger btn-sm"><i class="bi bi-arrow-left-right"></i> فحص التوافق وحجز الوحدات</a>
            <a href="<?= BASE_URL ?>/blood-bank/transfusions" class="btn btn-outline-danger btn-sm"><i class="bi bi-activity"></i> تسريب الدم السريري</a>
        </div>
        <div>
            <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#newDonorModal">
                <i class="bi bi-plus-circle"></i> تسجيل متبرع جديد
            </button>
        </div>
    </div>
</div>

<!-- Search Bar -->
<div class="card shadow-sm mb-4">
    <div class="card-body py-3">
        <form method="GET" action="<?= BASE_URL ?>/blood-bank/donors" class="row g-2 align-items-center">
            <div class="col-md-10">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="ابحث برقم المتبرع، رقم الهوية الوطنية، أو الاسم..." value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-danger w-100"><i class="bi bi-search"></i> بحث</button>
            </div>
        </form>
    </div>
</div>

<!-- Donors List -->
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-bold"><i class="bi bi-people-fill text-danger me-2"></i> سجل المتبرعين بالدم</h5>
        <span class="badge bg-secondary"><?= count($donors) ?> متبرع</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>رقم المتبرع</th>
                        <th>الاسم الكامل</th>
                        <th>الهوية الوطنية</th>
                        <th>الفصيلة</th>
                        <th>الجنس / العمر</th>
                        <th>الحالة والأهلية</th>
                        <th>إجمالي التبرعات</th>
                        <th>آخر تبرع</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($donors)): ?>
                        <tr><td colspan="9" class="text-center py-4 text-muted">لا يوجد متبرعين مسجلين حالياً مطابخين للبحث.</td></tr>
                    <?php else: ?>
                        <?php foreach ($donors as $d): ?>
                        <tr>
                            <td><span class="badge bg-dark"><?= htmlspecialchars($d['donor_number']) ?></span></td>
                            <td class="fw-bold"><?= htmlspecialchars($d['first_name'] . ' ' . $d['last_name']) ?></td>
                            <td><?= htmlspecialchars($d['national_id']) ?></td>
                            <td><span class="badge bg-danger fs-6"><?= htmlspecialchars($d['blood_group']) ?></span></td>
                            <td>
                                <?= $d['gender'] === 'Male' ? 'ذكر' : 'أنثى' ?>
                                <small class="text-muted">(<?= date_diff(date_create($d['date_of_birth']), date_create('today'))->y ?> سنة)</small>
                            </td>
                            <td>
                                <?php if ($d['eligibility_status'] === 'Eligible'): ?>
                                    <span class="badge bg-success"><i class="bi bi-check-circle"></i> مؤهل</span>
                                <?php elseif ($d['eligibility_status'] === 'Temporarily_Deferred'): ?>
                                    <span class="badge bg-warning text-dark"><i class="bi bi-clock"></i> مؤجل مؤقتاً</span>
                                <?php else: ?>
                                    <span class="badge bg-danger"><i class="bi bi-slash-circle"></i> مستبعد نهائياً</span>
                                <?php endif; ?>
                            </td>
                            <td class="fw-bold text-center"><?= $d['total_donations'] ?></td>
                            <td><?= $d['last_donation_date'] ? date('Y-m-d', strtotime($d['last_donation_date'])) : '—' ?></td>
                            <td>
                                <?php if ($d['eligibility_status'] === 'Eligible'): ?>
                                <button class="btn btn-sm btn-danger" onclick="openDonationModal(<?= $d['id'] ?>, '<?= htmlspecialchars($d['first_name'] . ' ' . $d['last_name']) ?>', '<?= $d['blood_group'] ?>')">
                                    <i class="bi bi-heart-pulse"></i> تسجيل تبرع
                                </button>
                                <?php else: ?>
                                <button class="btn btn-sm btn-secondary" disabled title="المتبرع غير مؤهل حالياً">
                                    <i class="bi bi-slash-circle"></i> غير متاح
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: New Donor Registration -->
<div class="modal fade" id="newDonorModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="<?= BASE_URL ?>/blood-bank/donors">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="bi bi-person-plus-fill me-2"></i> تسجيل متبرع دم جديد</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">الاسم الأول *</label>
                            <input type="text" name="first_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">الاسم الأخير *</label>
                            <input type="text" name="last_name" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">الجنس *</label>
                            <select name="gender" class="form-select" required>
                                <option value="Male">ذكر</option>
                                <option value="Female">أنثى</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">تاريخ الميلاد *</label>
                            <input type="date" name="date_of_birth" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">الهوية الوطنية / الإقامة *</label>
                            <input type="text" name="national_id" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">فصيلة الدم *</label>
                            <select name="blood_group" class="form-select" required>
                                <option value="O+">O+</option>
                                <option value="O-">O-</option>
                                <option value="A+">A+</option>
                                <option value="A-">A-</option>
                                <option value="B+">B+</option>
                                <option value="B-">B-</option>
                                <option value="AB+">AB+</option>
                                <option value="AB-">AB-</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">رقم الهاتف</label>
                            <input type="text" name="phone" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">البريد الإلكتروني</label>
                            <input type="email" name="email" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">الأهلية المبدئية</label>
                            <select name="eligibility_status" class="form-select">
                                <option value="Eligible">مؤهل للتبرع (Eligible)</option>
                                <option value="Temporarily_Deferred">مؤجل مؤقتاً (Temporarily Deferred)</option>
                                <option value="Permanently_Deferred">مستبعد نهائياً (Permanently Deferred)</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-danger"><i class="bi bi-save"></i> حفظ المتبرع</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Record Donation -->
<div class="modal fade" id="recordDonationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="<?= BASE_URL ?>/blood-bank/donations">
                <input type="hidden" name="donor_id" id="modalDonorId">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="bi bi-heart-pulse-fill me-2"></i> سحب تبرع جديد وتجهيز وحدة الدم</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2">
                        المتبرع: <strong id="modalDonorName"></strong> | الفصيلة: <strong id="modalDonorGroup"></strong>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">نوع المكون المستهدف *</label>
                            <select name="component_type" class="form-select" required>
                                <option value="Packed RBCs">خلايا دم حمراء مكدسة (Packed RBCs)</option>
                                <option value="Whole Blood">دم كامل (Whole Blood)</option>
                                <option value="Platelets">صفائح دموية (Platelets)</option>
                                <option value="Fresh Frozen Plasma (FFP)">بلازما طازجة مجمدة (FFP)</option>
                                <option value="Cryoprecipitate">راسب قري قرصي (Cryoprecipitate)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">حجم السحب (مل) *</label>
                            <input type="number" name="volume_ml" class="form-control" value="450" required>
                        </div>
                        <div class="col-12"><hr class="my-1"><small class="fw-bold text-danger">الفحص السريري المبدئي والعلامات الحيوية قبل السحب:</small></div>
                        <div class="col-md-3">
                            <label class="form-label">الضغط الانقباضي (SBP)</label>
                            <input type="number" name="systolic_bp" class="form-control" placeholder="مثال: 120">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">الضغط الانبساطي (DBP)</label>
                            <input type="number" name="diastolic_bp" class="form-control" placeholder="مثال: 80">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">النبض</label>
                            <input type="number" name="pulse" class="form-control" placeholder="مثال: 72">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">الحرارة (°C)</label>
                            <input type="number" step="0.1" name="temperature_c" class="form-control" placeholder="36.8">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">الهيموجلوبين (g/dL)</label>
                            <input type="number" step="0.1" name="hemoglobin_g_dl" class="form-control" placeholder="مثال: 14.5">
                        </div>
                        <div class="col-12">
                            <label class="form-label">ملاحظات الفاحص الطبي</label>
                            <textarea name="screening_notes" class="form-control" rows="2" placeholder="أي ملاحظات حول اللياقة أو الوريد..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-danger"><i class="bi bi-check-circle"></i> اعتماد التبرع وإدخال الوحدة للحجر</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openDonationModal(donorId, donorName, donorGroup) {
    document.getElementById('modalDonorId').value = donorId;
    document.getElementById('modalDonorName').innerText = donorName;
    document.getElementById('modalDonorGroup').innerText = donorGroup;
    new bootstrap.Modal(document.getElementById('recordDonationModal')).show();
}
</script>
