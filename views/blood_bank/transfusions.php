<!-- Quick Navigation Bar -->
<div class="card shadow-sm mb-4 border-0">
    <div class="card-body p-2 d-flex justify-content-between align-items-center flex-wrap bg-light rounded">
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/blood-bank" class="btn btn-outline-danger btn-sm"><i class="bi bi-speedometer2"></i> لوحة المراقبة</a>
            <a href="<?= BASE_URL ?>/blood-bank/donors" class="btn btn-outline-danger btn-sm"><i class="bi bi-person-plus"></i> إدارة المتبرعين والتبرع</a>
            <a href="<?= BASE_URL ?>/blood-bank/units" class="btn btn-outline-danger btn-sm"><i class="bi bi-shield-check"></i> المخزون وفحص الفيروسات</a>
            <a href="<?= BASE_URL ?>/blood-bank/crossmatch" class="btn btn-outline-danger btn-sm"><i class="bi bi-arrow-left-right"></i> فحص التوافق وحجز الوحدات</a>
            <a href="<?= BASE_URL ?>/blood-bank/transfusions" class="btn btn-danger btn-sm"><i class="bi bi-activity"></i> تسريب الدم السريري ومراقبة الآثار</a>
        </div>
    </div>
</div>

<!-- Issued Units Ready for Bedside Administration -->
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-bold text-info"><i class="bi bi-box-seam me-2"></i> وحدات تم صرفها بانتظار بدء التسريب السريري</h5>
        <span class="badge bg-info text-dark"><?= count($issuedUnits) ?> وحدة جاهزة للتسريب</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th># الصرف</th>
                        <th>المريض</th>
                        <th>الفصيلة</th>
                        <th>رقم الوحدة</th>
                        <th>المكون</th>
                        <th>وقت الصرف</th>
                        <th>الموظف الصارف</th>
                        <th>الإجراء السريري</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($issuedUnits)): ?>
                        <tr><td colspan="8" class="text-center py-4 text-muted">لا توجد وحدات مصروفة حالياً بانتظار التسريب.</td></tr>
                    <?php else: ?>
                        <?php foreach ($issuedUnits as $iu): ?>
                        <tr>
                            <td>#<?= $iu['id'] ?></td>
                            <td>
                                <strong><?= htmlspecialchars($iu['first_name'] . ' ' . $iu['last_name']) ?></strong>
                                <div class="small text-muted"><?= htmlspecialchars($iu['patient_number']) ?></div>
                            </td>
                            <td><span class="badge bg-danger"><?= htmlspecialchars($iu['blood_type']) ?></span></td>
                            <td><code><?= htmlspecialchars($iu['unit_number']) ?></code></td>
                            <td><?= htmlspecialchars($iu['component_type']) ?></td>
                            <td><?= date('Y-m-d H:i', strtotime($iu['issued_at'])) ?></td>
                            <td><small><?= htmlspecialchars($iu['issuer_first'] . ' ' . $iu['issuer_last']) ?></small></td>
                            <td>
                                <button class="btn btn-sm btn-danger" onclick="openStartTxModal(<?= $iu['id'] ?>, '<?= htmlspecialchars($iu['first_name'] . ' ' . $iu['last_name']) ?>', '<?= htmlspecialchars($iu['unit_number']) ?>', '<?= $iu['blood_group'] ?>')">
                                    <i class="bi bi-play-circle"></i> بدء التسريب (تحقق مزدوج)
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

<!-- Active Bedside Transfusions -->
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-bold text-warning text-dark"><i class="bi bi-hourglass-split me-2"></i> عمليات نقل دم جارية حالياً عند السرير (In-Progress)</h5>
        <span class="badge bg-warning text-dark"><?= count($activeTransfusions) ?> جارية</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>المريض</th>
                        <th>الوحدة / المكون</th>
                        <th>بدء التسريب</th>
                        <th>الممرض 1 / الممرض 2</th>
                        <th>علامات البداية (0 دقيقة)</th>
                        <th>علامات الـ 15 دقيقة</th>
                        <th>الإجراءات السريرية</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($activeTransfusions)): ?>
                        <tr><td colspan="8" class="text-center py-4 text-muted">لا توجد عمليات نقل دم جارية في هذه اللحظة.</td></tr>
                    <?php else: ?>
                        <?php foreach ($activeTransfusions as $at): ?>
                        <tr>
                            <td>#<?= $at['id'] ?></td>
                            <td>
                                <strong><?= htmlspecialchars($at['first_name'] . ' ' . $at['last_name']) ?></strong>
                                <div class="small text-muted"><?= htmlspecialchars($at['patient_number']) ?> (<?= $at['blood_type'] ?>)</div>
                            </td>
                            <td>
                                <code><?= htmlspecialchars($at['unit_number']) ?></code>
                                <span class="badge bg-danger ms-1"><?= htmlspecialchars($at['blood_group']) ?></span>
                                <div class="small text-muted"><?= htmlspecialchars($at['component_type']) ?></div>
                            </td>
                            <td><?= date('H:i', strtotime($at['started_at'])) ?> <small class="text-muted">(<?= date('Y-m-d', strtotime($at['started_at'])) ?>)</small></td>
                            <td>
                                <small class="d-block">1: <?= htmlspecialchars($at['nurse1_first'] . ' ' . $at['nurse1_last']) ?></small>
                                <small class="text-muted">2: <?= htmlspecialchars($at['nurse2_first'] . ' ' . $at['nurse2_last']) ?></small>
                            </td>
                            <td>
                                <small>BP: <?= $at['baseline_bp_sys'] ?>/<?= $at['baseline_bp_dia'] ?> | HR: <?= $at['baseline_pulse'] ?> | T: <?= $at['baseline_temp_c'] ?>°C</small>
                            </td>
                            <td>
                                <?php if (!empty($at['vitals_15m_bp_sys'])): ?>
                                    <span class="badge bg-success"><i class="bi bi-check"></i> موثقة: <?= $at['vitals_15m_bp_sys'] ?>/<?= $at['vitals_15m_bp_dia'] ?> | T: <?= $at['vitals_15m_temp_c'] ?>°C</span>
                                <?php else: ?>
                                    <span class="badge bg-danger"><i class="bi bi-exclamation-circle"></i> مطلوب قياسها الآن</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <button class="btn btn-outline-primary" onclick="openVitalsModal(<?= $at['id'] ?>, 'vitals_15m', 'تسجيل علامات الـ 15 دقيقة')">
                                        <i class="bi bi-heart-pulse"></i> علامات 15د
                                    </button>
                                    <button class="btn btn-outline-success" onclick="openVitalsModal(<?= $at['id'] ?>, 'post_transfusion', 'توثيق اكتمال النقل والعلامات النهائية')">
                                        <i class="bi bi-check2-all"></i> إكمال التسريب
                                    </button>
                                    <button class="btn btn-danger" onclick="openReactionModal(<?= $at['id'] ?>, '<?= htmlspecialchars($at['first_name'] . ' ' . $at['last_name']) ?>', '<?= htmlspecialchars($at['unit_number']) ?>')">
                                        <i class="bi bi-exclamation-octagon"></i> إيقاف (تحسس)
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Transfusion History -->
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0 fw-bold"><i class="bi bi-clock-history me-2"></i> سجل عمليات نقل الدم المكتملة والموقوفة</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>المريض</th>
                        <th>الوحدة</th>
                        <th>الفصيلة / المكون</th>
                        <th>تاريخ البدء والانتهاء</th>
                        <th>الحالة النهائية</th>
                        <th>تقرير التفاعل العكسي</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transfusionHistory)): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">لا توجد عمليات سابقة مؤرشفة.</td></tr>
                    <?php else: ?>
                        <?php foreach ($transfusionHistory as $th): ?>
                        <tr>
                            <td>#<?= $th['id'] ?></td>
                            <td>
                                <strong><?= htmlspecialchars($th['first_name'] . ' ' . $th['last_name']) ?></strong>
                                <div class="small text-muted"><?= htmlspecialchars($th['patient_number']) ?></div>
                            </td>
                            <td><code><?= htmlspecialchars($th['unit_number']) ?></code></td>
                            <td><?= htmlspecialchars($th['blood_group']) ?> (<?= htmlspecialchars($th['component_type']) ?>)</td>
                            <td>
                                <div>بدء: <?= date('Y-m-d H:i', strtotime($th['started_at'])) ?></div>
                                <div class="small text-muted">انتهاء: <?= $th['completed_at'] ? date('Y-m-d H:i', strtotime($th['completed_at'])) : '—' ?></div>
                            </td>
                            <td>
                                <?php if ($th['status'] === 'Completed'): ?>
                                    <span class="badge bg-success"><i class="bi bi-check-circle"></i> اكتمل بنجاح</span>
                                <?php else: ?>
                                    <span class="badge bg-danger"><i class="bi bi-exclamation-octagon"></i> أوقف لتفاعل عكسي</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($th['reaction_type'])): ?>
                                    <span class="badge bg-danger"><?= htmlspecialchars($th['reaction_type']) ?> (<?= htmlspecialchars($th['reaction_severity']) ?>)</span>
                                <?php else: ?>
                                    <span class="text-muted">لا يوجد تفاعل عكسي (آمن)</span>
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

<!-- Modal: Start Bedside Transfusion -->
<div class="modal fade" id="startTxModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="<?= BASE_URL ?>/blood-bank/transfusions/start">
                <input type="hidden" name="issue_id" id="startTxIssueId">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="bi bi-shield-lock-fill me-2"></i> التحقق السريري المزدوج وبدء نقل الدم</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger py-2">
                        المريض: <strong id="startTxPatient"></strong> | الوحدة: <strong id="startTxUnit"></strong> (<span id="startTxGroup"></span>)
                        <div class="small mt-1">تنبيه سلامة المرضى: يلزم حضور وتوقيع ممرضين اثنين عند السرير للتأكد من هوية المريض ومطابقة كيس الدم.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">اختر الممرض الثاني للتحقق المزدوج (Dual Signoff) *</label>
                        <select name="nurse_secondary_id" class="form-select" required>
                            <option value="">-- اختر الممرض الشاهد --</option>
                            <?php foreach ($nurses as $n): ?>
                            <option value="<?= $n['id'] ?>"><?= htmlspecialchars($n['first_name'] . ' ' . $n['last_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="border p-3 rounded bg-light mb-3">
                        <h6 class="fw-bold text-danger mb-2">العلامات الحيوية عند نقطة الصفر (Baseline Vitals):</h6>
                        <div class="row g-2">
                            <div class="col-md-3">
                                <label class="form-label small">الضغط الانقباضي</label>
                                <input type="number" name="baseline_bp_sys" class="form-control" placeholder="120" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small">الضغط الانبساطي</label>
                                <input type="number" name="baseline_bp_dia" class="form-control" placeholder="80" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small">النبض</label>
                                <input type="number" name="baseline_pulse" class="form-control" placeholder="75" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small">الحرارة (°C)</label>
                                <input type="number" step="0.1" name="baseline_temp_c" class="form-control" placeholder="37.0" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small">معدل التنفس</label>
                                <input type="number" name="baseline_resp_rate" class="form-control" placeholder="16" required>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">ملاحظات سريرية</label>
                        <input type="text" name="clinical_notes" class="form-control" placeholder="موقع القنية الوريدية، سرعة التنقيط المبدئية...">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-danger"><i class="bi bi-play-circle"></i> بدء التسريب السريري الآن</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Record Vitals -->
<div class="modal fade" id="recordVitalsModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="vitalsForm" action="">
                <input type="hidden" name="stage" id="vitalsStage">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="vitalsModalTitle"><i class="bi bi-heart-pulse-fill me-2"></i> توثيق العلامات الحيوية</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label">الضغط الانقباضي (SBP)</label>
                            <input type="number" name="bp_sys" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">الضغط الانبساطي (DBP)</label>
                            <input type="number" name="bp_dia" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">النبض</label>
                            <input type="number" name="pulse" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">الحرارة (°C)</label>
                            <input type="number" step="0.1" name="temp_c" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">معدل التنفس</label>
                            <input type="number" name="resp_rate" class="form-control" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> حفظ العلامات</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Report Adverse Reaction -->
<div class="modal fade" id="reactionModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-danger">
            <form method="POST" id="reactionForm" action="">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="bi bi-exclamation-octagon-fill me-2"></i> إيقاف النقل فوراً والإبلاغ عن تفاعل تحسسي خطير</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger">
                        المريض: <strong id="rxPatient"></strong> | الوحدة: <strong id="rxUnit"></strong>
                        <div class="fw-bold mt-1">تنبيه: سيتم إيقاف نقل الدم فوراً وإرسال إشعار طارئ للأطباء والمختبر المركزي.</div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">نوع التفاعل العكسي *</label>
                            <select name="reaction_type" class="form-select" required>
                                <option value="Acute Hemolytic">انحلال دم حاد (Acute Hemolytic)</option>
                                <option value="Febrile Non-Hemolytic">حمى غير انحلالية (Febrile Non-Hemolytic)</option>
                                <option value="Allergic / Urticarial">تحسس جلدي / شرى (Allergic / Urticarial)</option>
                                <option value="Anaphylactic">صدمة تأقية (Anaphylactic)</option>
                                <option value="TRALI (Lung Injury)">إصابة الرئة الحادة الناتجة عن نقل الدم (TRALI)</option>
                                <option value="TACO (Volume Overload)">فرط الحمل الدوراني (TACO)</option>
                                <option value="Septic / Bacterial">تجرثم الدم (Septic / Bacterial)</option>
                                <option value="Other">أخرى</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">شدة التفاعل *</label>
                            <select name="severity" class="form-select" required>
                                <option value="Moderate">متوسط (Moderate)</option>
                                <option value="Severe">شديد (Severe)</option>
                                <option value="Life-Threatening">مهدد للحياة (Life-Threatening)</option>
                                <option value="Mild">طفيف (Mild)</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">الأعراض السريرية المشاهدة *</label>
                            <textarea name="symptoms" class="form-control" rows="2" placeholder="قشعريرة، ارتفاع حرارة، هبوط ضغط، ضيق تنفس، حكة..." required></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">الإجراءات المتخذة فوراً *</label>
                            <textarea name="action_taken" class="form-control" rows="2" placeholder="تم إيقاف النقل فوراً، الحفاظ على الخط الوريدي بمحلول ملحي، استدعاء طبيب القسم..." required></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">ملاحظات إضافية</label>
                            <input type="text" name="notes" class="form-control" placeholder="أي تفاصيل أخرى...">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-danger"><i class="bi bi-shield-x"></i> إيقاف النقل وإرسال البلاغ الطارئ</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openStartTxModal(issueId, patientName, unitNum, unitGroup) {
    document.getElementById('startTxIssueId').value = issueId;
    document.getElementById('startTxPatient').innerText = patientName;
    document.getElementById('startTxUnit').innerText = unitNum;
    document.getElementById('startTxGroup').innerText = unitGroup;
    new bootstrap.Modal(document.getElementById('startTxModal')).show();
}

function openVitalsModal(txId, stage, title) {
    document.getElementById('vitalsStage').value = stage;
    document.getElementById('vitalsModalTitle').innerText = title;
    document.getElementById('vitalsForm').action = '<?= BASE_URL ?>/blood-bank/transfusions/' + txId + '/vitals';
    new bootstrap.Modal(document.getElementById('recordVitalsModal')).show();
}

function openReactionModal(txId, patientName, unitNum) {
    document.getElementById('rxPatient').innerText = patientName;
    document.getElementById('rxUnit').innerText = unitNum;
    document.getElementById('reactionForm').action = '<?= BASE_URL ?>/blood-bank/transfusions/' + txId + '/reaction';
    new bootstrap.Modal(document.getElementById('reactionModal')).show();
}
</script>
