<!-- Quick Navigation Bar -->
<div class="card shadow-sm mb-4 border-0">
    <div class="card-body p-2 d-flex justify-content-between align-items-center flex-wrap bg-light rounded">
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/blood-bank" class="btn btn-outline-danger btn-sm"><i class="bi bi-speedometer2"></i> لوحة المراقبة</a>
            <a href="<?= BASE_URL ?>/blood-bank/donors" class="btn btn-outline-danger btn-sm"><i class="bi bi-person-plus"></i> إدارة المتبرعين والتبرع</a>
            <a href="<?= BASE_URL ?>/blood-bank/units" class="btn btn-outline-danger btn-sm"><i class="bi bi-shield-check"></i> المخزون وفحص الفيروسات</a>
            <a href="<?= BASE_URL ?>/blood-bank/crossmatch" class="btn btn-danger btn-sm"><i class="bi bi-arrow-left-right"></i> فحص التوافق وحجز الوحدات</a>
            <a href="<?= BASE_URL ?>/blood-bank/transfusions" class="btn btn-outline-danger btn-sm"><i class="bi bi-activity"></i> تسريب الدم السريري</a>
        </div>
    </div>
</div>

<!-- Pending Clinical Blood Orders -->
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-bold text-danger"><i class="bi bi-clipboard2-pulse me-2"></i> طلبات نقل الدم السريرية المعلقة (CPOE Blood Orders)</h5>
        <span class="badge bg-danger"><?= count($pendingOrders) ?> طلب معلق</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>رقم الطلب</th>
                        <th>المريض</th>
                        <th>فصيلة المريض</th>
                        <th>رقم المعاينة</th>
                        <th>المحتوى / المكون المطلوب</th>
                        <th>الأولوية</th>
                        <th>دواعي الطلب</th>
                        <th>الإجراء</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($pendingOrders)): ?>
                        <tr><td colspan="8" class="text-center py-4 text-muted">لا توجد طلبات دم معلقة حالياً من الأطباء.</td></tr>
                    <?php else: ?>
                        <?php foreach ($pendingOrders as $ord): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($ord['order_number']) ?></code></td>
                            <td>
                                <strong><?= htmlspecialchars($ord['first_name'] . ' ' . $ord['last_name']) ?></strong>
                                <div class="small text-muted"><?= htmlspecialchars($ord['patient_number']) ?></div>
                            </td>
                            <td><span class="badge bg-danger fs-6"><?= htmlspecialchars($ord['blood_type'] ?: 'غير محدد') ?></span></td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($ord['encounter_number']) ?></span></td>
                            <td><strong><?= htmlspecialchars($ord['order_title']) ?></strong></td>
                            <td>
                                <?php if ($ord['priority'] === 'Stat'): ?>
                                    <span class="badge bg-danger">STAT عاجل فوراً</span>
                                <?php elseif ($ord['priority'] === 'Urgent'): ?>
                                    <span class="badge bg-warning text-dark">عاجل</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">روتيني</span>
                                <?php endif; ?>
                            </td>
                            <td><small class="text-muted"><?= htmlspecialchars($ord['clinical_indications'] ?? '—') ?></small></td>
                            <td>
                                <button class="btn btn-sm btn-danger" onclick="setupCrossmatch(<?= $ord['encounter_id'] ?>, <?= $ord['patient_id'] ?>, <?= $ord['id'] ?>, '<?= htmlspecialchars($ord['first_name'] . ' ' . $ord['last_name']) ?>', '<?= $ord['blood_type'] ?>')">
                                    <i class="bi bi-arrow-left-right"></i> إجراء التوافق
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Perform Crossmatch Form -->
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0 fw-bold text-primary"><i class="bi bi-eyedropper me-2"></i> إجراء فحص التوافق المخبري (ABO / Rh Crossmatch)</h5>
    </div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/blood-bank/crossmatch">
            <input type="hidden" name="clinical_order_id" id="xmOrderId">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">معرف المعاينة السريرية *</label>
                    <input type="number" name="encounter_id" id="xmEncounterId" class="form-control" placeholder="Encounter ID" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">معرف المريض *</label>
                    <input type="number" name="patient_id" id="xmPatientId" class="form-control" placeholder="Patient ID" required>
                    <div id="xmPatientInfo" class="form-text text-danger fw-bold"></div>
                </div>
                <div class="col-md-4">
                    <label class="form-label">اختر وحدة الدم المفحوصة والمتاحة *</label>
                    <select name="unit_id" class="form-select" required>
                        <option value="">-- اختر وحدة دم متاحة --</option>
                        <?php foreach ($availableUnits as $u): ?>
                        <option value="<?= $u['id'] ?>">
                            [<?= $u['blood_group'] ?>] <?= $u['unit_number'] ?> - <?= $u['component_type'] ?> (انتهاء: <?= date('Y-m-d', strtotime($u['expiry_date'])) ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">طريقة الفحص</label>
                    <select name="method" class="form-select">
                        <option value="Major Crossmatch / Gel Card">Gel Card / Coombs</option>
                        <option value="Saline Tube Immediate Spin">Saline Tube</option>
                        <option value="AHG Crossmatch">AHG Complete</option>
                    </select>
                </div>
                <div class="col-md-9">
                    <label class="form-label">ملاحظات الفحص</label>
                    <input type="text" name="notes" class="form-control" placeholder="مثال: توافق تام في طور antiglobulin، لا يوجد تراص...">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="reserve_now" value="1" id="reserveNow" checked>
                        <label class="form-check-label fw-bold" for="reserveNow">
                            حجز الوحدة فوراً إذا كانت متوافقة
                        </label>
                    </div>
                </div>
                <div class="col-12 text-end">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-play-circle"></i> تنفيذ فحص التوافق واعتماد النتيجة</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Active Reservations & Dispensing Workbench -->
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-bold text-success"><i class="bi bi-bookmark-star-fill me-2"></i> الوحدات المحجوزة الجاهزة للصرف (Active Reservations)</h5>
        <span class="badge bg-success"><?= count($activeReservations) ?> وحدة جاهزة</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th># الحجز</th>
                        <th>المريض</th>
                        <th>فصيلة المريض</th>
                        <th>رقم الوحدة</th>
                        <th>فصيلة الوحدة / المكون</th>
                        <th>تاريخ انتهاء الحجز</th>
                        <th>رقم المعاينة</th>
                        <th>الصرف السريري</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($activeReservations)): ?>
                        <tr><td colspan="8" class="text-center py-4 text-muted">لا توجد وحدات محجوزة بانتظار الصرف.</td></tr>
                    <?php else: ?>
                        <?php foreach ($activeReservations as $res): ?>
                        <tr>
                            <td>#<?= $res['id'] ?></td>
                            <td>
                                <strong><?= htmlspecialchars($res['first_name'] . ' ' . $res['last_name']) ?></strong>
                                <div class="small text-muted"><?= htmlspecialchars($res['patient_number']) ?></div>
                            </td>
                            <td><span class="badge bg-danger"><?= htmlspecialchars($res['patient_blood_type']) ?></span></td>
                            <td><code><?= htmlspecialchars($res['unit_number']) ?></code></td>
                            <td>
                                <span class="badge bg-danger"><?= htmlspecialchars($res['blood_group']) ?></span>
                                <span class="badge bg-secondary"><?= htmlspecialchars($res['component_type']) ?></span>
                            </td>
                            <td><?= date('Y-m-d H:i', strtotime($res['expires_at'])) ?></td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($res['encounter_number']) ?></span></td>
                            <td>
                                <button class="btn btn-sm btn-success" onclick="openIssueModal(<?= $res['id'] ?>, '<?= htmlspecialchars($res['unit_number']) ?>', '<?= htmlspecialchars($res['first_name'] . ' ' . $res['last_name']) ?>', '<?= $res['blood_group'] ?>')">
                                    <i class="bi bi-box-arrow-up-right"></i> صرف الوحدة (Issue)
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Issue Blood Product (Dual Sign-Off) -->
<div class="modal fade" id="issueModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="<?= BASE_URL ?>/blood-bank/issue">
                <input type="hidden" name="reservation_id" id="issueReservationId">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="bi bi-shield-check me-2"></i> الصرف المزدوج لوحدة الدم (Double Verification Sign-off)</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2">
                        المريض: <strong id="issuePatientName"></strong> | الوحدة: <strong id="issueUnitNum"></strong> (<span id="issueUnitGroup"></span>)
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">اختر الموظف المستلم (التمريض أو ناقل الدم) *</label>
                        <select name="received_by" class="form-select" required>
                            <option value="">-- اختر المستلم المسجل --</option>
                            <?php foreach ($clinicalStaff as $cs): ?>
                            <option value="<?= $cs['id'] ?>">
                                <?= htmlspecialchars($cs['first_name'] . ' ' . $cs['last_name']) ?> (<?= htmlspecialchars($cs['role']) ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="border p-3 rounded bg-light mb-3">
                        <label class="form-label fw-bold text-danger mb-2">قائمة التحقق الإلزامية قبل الصرف:</label>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="chk_integrity" id="chk1" required>
                            <label class="form-check-label" for="chk1">سلامة كيس الدم وعدم وجود تسريب أو خثرات غير طبيعية</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="chk_expiry" id="chk2" required>
                            <label class="form-check-label" for="chk2">التحقق من تاريخ الصلاحية وساعة السحب</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="chk_identity" id="chk3" required>
                            <label class="form-check-label" for="chk3">التحقق المزدوج من هوية المريض ورقم المعاينة السريرية</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="chk_group" id="chk4" required>
                            <label class="form-check-label" for="chk4">مطابقة فصيلة الوحدة مع تقرير التوافق المخبري</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-check-lg"></i> تأكيد الصرف وتحرير الوحدة للقسم</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function setupCrossmatch(encounterId, patientId, orderId, patientName, patientBloodType) {
    document.getElementById('xmEncounterId').value = encounterId;
    document.getElementById('xmPatientId').value = patientId;
    document.getElementById('xmOrderId').value = orderId;
    document.getElementById('xmPatientInfo').innerText = 'المريض المحدد: ' + patientName + ' (فصيلة الدم: ' + patientBloodType + ')';
    window.scrollTo({ top: 300, behavior: 'smooth' });
}

function openIssueModal(resId, unitNum, patientName, unitGroup) {
    document.getElementById('issueReservationId').value = resId;
    document.getElementById('issueUnitNum').innerText = unitNum;
    document.getElementById('issuePatientName').innerText = patientName;
    document.getElementById('issueUnitGroup').innerText = unitGroup;
    new bootstrap.Modal(document.getElementById('issueModal')).show();
}
</script>
