<!-- Quick Navigation Bar -->
<div class="card shadow-sm mb-4 border-0">
    <div class="card-body p-2 d-flex justify-content-between align-items-center flex-wrap bg-light rounded">
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/blood-bank" class="btn btn-outline-danger btn-sm"><i class="bi bi-speedometer2"></i> لوحة المراقبة</a>
            <a href="<?= BASE_URL ?>/blood-bank/donors" class="btn btn-outline-danger btn-sm"><i class="bi bi-person-plus"></i> إدارة المتبرعين والتبرع</a>
            <a href="<?= BASE_URL ?>/blood-bank/units" class="btn btn-danger btn-sm"><i class="bi bi-shield-check"></i> المخزون وفحص الفيروسات</a>
            <a href="<?= BASE_URL ?>/blood-bank/crossmatch" class="btn btn-outline-danger btn-sm"><i class="bi bi-arrow-left-right"></i> فحص التوافق وحجز الوحدات</a>
            <a href="<?= BASE_URL ?>/blood-bank/transfusions" class="btn btn-outline-danger btn-sm"><i class="bi bi-activity"></i> تسريب الدم السريري</a>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card shadow-sm mb-4">
    <div class="card-body py-3">
        <form method="GET" action="<?= BASE_URL ?>/blood-bank/units" class="row g-2 align-items-center">
            <div class="col-md-5">
                <select name="status" class="form-select">
                    <option value="">-- جميع الحالات المخبرية --</option>
                    <option value="Quarantined" <?= $statusFilter === 'Quarantined' ? 'selected' : '' ?>>في الحجر المخبري (Quarantined - بانتظار الفحص)</option>
                    <option value="Available" <?= $statusFilter === 'Available' ? 'selected' : '' ?>>متاح للصرف (Available - مفحوص وسليم)</option>
                    <option value="Reserved" <?= $statusFilter === 'Reserved' ? 'selected' : '' ?>>محجوز لمرضى (Reserved)</option>
                    <option value="Issued" <?= $statusFilter === 'Issued' ? 'selected' : '' ?>>صُرف للأجنحة (Issued)</option>
                    <option value="Transfused" <?= $statusFilter === 'Transfused' ? 'selected' : '' ?>>تم نقله للمريض (Transfused)</option>
                    <option value="Discarded" <?= $statusFilter === 'Discarded' ? 'selected' : '' ?>>مستبعد / تالف (Discarded)</option>
                </select>
            </div>
            <div class="col-md-5">
                <select name="group" class="form-select">
                    <option value="">-- جميع فصائل الدم --</option>
                    <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bg): ?>
                    <option value="<?= $bg ?>" <?= $groupFilter === $bg ? 'selected' : '' ?>><?= $bg ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-danger w-100"><i class="bi bi-filter"></i> تصفية</button>
            </div>
        </form>
    </div>
</div>

<!-- Units Inventory Table -->
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-bold"><i class="bi bi-droplet-half text-danger me-2"></i> سجل وحدات الدم والمكونات</h5>
        <span class="badge bg-secondary"><?= count($units) ?> وحدة مسجلة</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>رقم الوحدة (Barcode)</th>
                        <th>الفصيلة</th>
                        <th>نوع المكون</th>
                        <th>الحجم</th>
                        <th>تاريخ السحب</th>
                        <th>تاريخ الانتهاء</th>
                        <th>موقع التخزين</th>
                        <th>فحص الفيروسات</th>
                        <th>الحالة التشغيلية</th>
                        <th>الإجراء</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($units)): ?>
                        <tr><td colspan="10" class="text-center py-4 text-muted">لا توجد وحدات دم مطابقة للتصفية.</td></tr>
                    <?php else: ?>
                        <?php foreach ($units as $u): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($u['unit_number']) ?></code></td>
                            <td><span class="badge bg-danger fs-6"><?= htmlspecialchars($u['blood_group']) ?></span></td>
                            <td><strong><?= htmlspecialchars($u['component_type']) ?></strong></td>
                            <td><?= $u['volume_ml'] ?> مل</td>
                            <td><?= date('Y-m-d', strtotime($u['collection_date'])) ?></td>
                            <td>
                                <?php 
                                    $isExpired = strtotime($u['expiry_date']) < time();
                                    $isExpiringSoon = !$isExpired && (strtotime($u['expiry_date']) - time() < 7 * 86400);
                                ?>
                                <?php if ($isExpired): ?>
                                    <span class="badge bg-danger"><?= date('Y-m-d', strtotime($u['expiry_date'])) ?> (منتهي)</span>
                                <?php elseif ($isExpiringSoon): ?>
                                    <span class="badge bg-warning text-dark"><?= date('Y-m-d', strtotime($u['expiry_date'])) ?> (قريب)</span>
                                <?php else: ?>
                                    <?= date('Y-m-d', strtotime($u['expiry_date'])) ?>
                                <?php endif; ?>
                            </td>
                            <td><small class="text-muted"><i class="bi bi-geo-alt"></i> <?= htmlspecialchars($u['storage_location']) ?></small></td>
                            <td>
                                <?php if ($u['testing_status'] === 'Cleared'): ?>
                                    <span class="badge bg-success"><i class="bi bi-shield-check"></i> سليم (Cleared)</span>
                                <?php elseif ($u['testing_status'] === 'Pending'): ?>
                                    <span class="badge bg-warning text-dark"><i class="bi bi-clock"></i> قيد الفحص (Pending)</span>
                                <?php else: ?>
                                    <span class="badge bg-danger"><i class="bi bi-x-circle"></i> غير سليم (Failed)</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($u['status'] === 'Available'): ?>
                                    <span class="badge bg-success">متاح للصرف</span>
                                <?php elseif ($u['status'] === 'Quarantined'): ?>
                                    <span class="badge bg-secondary">في الحجر المخبري</span>
                                <?php elseif ($u['status'] === 'Reserved'): ?>
                                    <span class="badge bg-primary">محجوز لمريض</span>
                                <?php elseif ($u['status'] === 'Issued'): ?>
                                    <span class="badge bg-info text-dark">صُرف للسرير</span>
                                <?php elseif ($u['status'] === 'Transfused'): ?>
                                    <span class="badge bg-dark">تم تسريبه</span>
                                <?php else: ?>
                                    <span class="badge bg-danger"><?= htmlspecialchars($u['status']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($u['status'] === 'Quarantined' && $u['testing_status'] === 'Pending'): ?>
                                    <button class="btn btn-sm btn-outline-danger" onclick="openScreeningModal(<?= $u['id'] ?>, '<?= htmlspecialchars($u['unit_number']) ?>', '<?= $u['blood_group'] ?>')">
                                        <i class="bi bi-virus"></i> فحص الفيروسات
                                    </button>
                                <?php elseif ($u['status'] === 'Available'): ?>
                                    <a href="<?= BASE_URL ?>/blood-bank/crossmatch" class="btn btn-sm btn-outline-success">
                                        <i class="bi bi-check2"></i> حجز / تطابق
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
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

<!-- Modal: Viral Screening Form -->
<div class="modal fade" id="screeningModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="screeningForm" action="">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="bi bi-shield-lock-fill me-2"></i> توثيق الفحص المخبري للأمراض المعدية</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning py-2 mb-3">
                        وحدة الدم: <strong id="modalUnitNum"></strong> | الفصيلة: <strong id="modalUnitGroup"></strong>
                        <div class="small text-danger mt-1">تنبيه أمان سريري: أي نتيجة إيجابية ستؤدي فورياً إلى استبعاد الوحدة وإتلافها.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">1. فيروس نقص المناعة المكتسب (HIV 1/2 Ag/Ab) *</label>
                        <select name="hiv_status" class="form-select" required>
                            <option value="Non-Reactive">سلبي / غير تفاعلي (Non-Reactive) ✅</option>
                            <option value="Reactive">إيجابي / تفاعلي (Reactive) ❌</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">2. التهاب الكبد الوبائي ب (HBsAg) *</label>
                        <select name="hbv_status" class="form-select" required>
                            <option value="Non-Reactive">سلبي / غير تفاعلي (Non-Reactive) ✅</option>
                            <option value="Reactive">إيجابي / تفاعلي (Reactive) ❌</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">3. التهاب الكبد الوبائي ج (HCV Ab) *</label>
                        <select name="hcv_status" class="form-select" required>
                            <option value="Non-Reactive">سلبي / غير تفاعلي (Non-Reactive) ✅</option>
                            <option value="Reactive">إيجابي / تفاعلي (Reactive) ❌</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">4. الزهري (Syphilis / VDRL / TPHA) *</label>
                        <select name="syphilis_status" class="form-select" required>
                            <option value="Non-Reactive">سلبي / غير تفاعلي (Non-Reactive) ✅</option>
                            <option value="Reactive">إيجابي / تفاعلي (Reactive) ❌</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">5. طفيلي الملاريا (Malaria Blood Film / Ag) *</label>
                        <select name="malaria_status" class="form-select" required>
                            <option value="Negative">سلبي (Negative) ✅</option>
                            <option value="Positive">إيجابي (Positive) ❌</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">ملاحظات الفاحص المخبري</label>
                        <input type="text" name="notes" class="form-control" placeholder="رقم كيت الفحص أو الملاحظات...">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-danger"><i class="bi bi-check-all"></i> اعتماد النتيجة وتحرير الوحدة</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openScreeningModal(unitId, unitNum, unitGroup) {
    document.getElementById('modalUnitNum').innerText = unitNum;
    document.getElementById('modalUnitGroup').innerText = unitGroup;
    document.getElementById('screeningForm').action = '<?= BASE_URL ?>/blood-bank/units/' + unitId + '/test';
    new bootstrap.Modal(document.getElementById('screeningModal')).show();
}
</script>
