<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1 text-primary fw-bold"><i class="bi bi-shield-lock-fill me-2"></i>سجل تدقيق وأمان العمليات (Audit Trail)</h4>
        <p class="text-muted mb-0">تتبع زمني لجميع عمليات النظام والمستخدمين والأمان لحوكمة النظام والامتثال الطبي</p>
    </div>
    <div>
        <span class="badge bg-secondary fs-6 py-2 px-3">
            إجمالي السجلات: <?= number_format($pagination['total']) ?>
        </span>
    </div>
</div>

<!-- Filters -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="/audit" class="row g-3">
            <div class="col-md-6">
                <label class="form-label small text-muted">البحث</label>
                <input type="text" name="search" class="form-control" placeholder="الوصف، عنوان IP، اسم المستخدم..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small text-muted">نوع العملية (Action)</label>
                <select name="action" class="form-select">
                    <option value="">جميع العمليات</option>
                    <?php foreach ($actions as $act): ?>
                        <option value="<?= htmlspecialchars($act['action']) ?>" <?= $selectedAction === $act['action'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($act['action']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i> بحث</button>
                <a href="/audit" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Logs Table -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">التوقيت</th>
                        <th>المستخدم</th>
                        <th>العملية (Action)</th>
                        <th>تفاصيل الحدث</th>
                        <th>عنوان IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">لا توجد سجلات تدقيق مطابقة.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td class="ps-3 text-muted small" style="white-space: nowrap;">
                                    <i class="bi bi-clock me-1"></i><?= date('Y-m-d H:i:s', strtotime($log['created_at'])) ?>
                                </td>
                                <td>
                                    <?php if ($log['user_name']): ?>
                                        <div class="fw-semibold text-dark"><?= htmlspecialchars($log['user_name']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($log['email']) ?></small>
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted border">نظام / زائر</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary">
                                        <?= htmlspecialchars($log['action']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="text-dark small"><?= htmlspecialchars($log['details'] ?? $log['description'] ?? '—') ?></div>
                                </td>
                                <td class="text-muted small">
                                    <code><?= htmlspecialchars($log['ip_address'] ?: '—') ?></code>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
