<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <div class="d-flex align-items-center gap-2">
            <h4 class="mb-0 text-primary fw-bold">مطالبة تأمينية: <?= htmlspecialchars($claim['claim_number']) ?></h4>
            <?php
            $claimBadges = [
                'Draft' => 'bg-secondary',
                'Submitted' => 'bg-info text-dark',
                'Under-Review' => 'bg-warning text-dark',
                'Approved' => 'bg-success',
                'Partially-Approved' => 'bg-primary',
                'Rejected' => 'bg-danger'
            ];
            $claimStatusNames = [
                'Draft' => 'مسودة',
                'Submitted' => 'مرسلة للشركة',
                'Under-Review' => 'قيد التدقيق والتحكيم',
                'Approved' => 'معتمدة بالكامل',
                'Partially-Approved' => 'معتمدة جزئياً',
                'Rejected' => 'مرفوضة'
            ];
            ?>
            <span class="badge <?= $claimBadges[$claim['status']] ?? 'bg-secondary' ?> fs-6">
                <?= $claimStatusNames[$claim['status']] ?? $claim['status'] ?>
            </span>
        </div>
        <p class="text-muted mb-0">بيانات الفاتورة، تفاصيل التغطية، وقرار التحكيم المالي</p>
    </div>
    <div class="d-flex gap-2">
        <a href="/insurance" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-right me-1"></i> قائمة المطالبات
        </a>
        <a href="/billing/show?id=<?= $claim['invoice_id'] ?>" class="btn btn-outline-primary">
            <i class="bi bi-receipt me-1"></i> فتح الفاتورة الأصلية
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- Left Column: Claim Financial Summary & Patient Details -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="card-title mb-0 fw-bold"><i class="bi bi-person me-2 text-primary"></i>بيانات المريض والمؤمن</h6>
            </div>
            <div class="card-body">
                <h5 class="fw-bold text-dark mb-1"><?= htmlspecialchars($claim['patient_name']) ?></h5>
                <div class="text-muted mb-3">رقم الملف: <?= htmlspecialchars($claim['patient_number']) ?></div>
                <hr>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">شركة التأمين:</span>
                    <span class="fw-bold text-primary"><?= htmlspecialchars($claim['company_name']) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">الخطة التأمينية:</span>
                    <span><?= htmlspecialchars($claim['plan_name']) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">نسبة التغطية:</span>
                    <span class="badge bg-success"><?= $claim['coverage_percentage'] ?>%</span>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-muted">رقم الفاتورة:</span>
                    <span class="fw-medium text-dark"><?= htmlspecialchars($claim['invoice_number']) ?></span>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="card-title mb-0 fw-bold"><i class="bi bi-cash-coin me-2 text-primary"></i>الملخص المالي</h6>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">إجمالي الفاتورة:</span>
                    <span class="fw-bold"><?= number_format($claim['invoice_total'], 2) ?> ر.س</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">المطالب به من التأمين:</span>
                    <span class="fw-bold text-primary"><?= number_format($claim['total_claimed_amount'], 2) ?> ر.س</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">حصة تحمل المريض:</span>
                    <span><?= number_format($claim['patient_share_amount'], 2) ?> ر.س</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between">
                    <span class="text-muted">المبلغ المعتمد النهائي:</span>
                    <span class="fw-bold text-success fs-5">
                        <?= $claim['approved_amount'] !== null ? number_format($claim['approved_amount'], 2) . ' ر.س' : 'قيد التدقيق' ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Services & Adjudication -->
    <div class="col-lg-8">
        <!-- Adjudication Panel -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="card-title mb-0 fw-bold text-dark"><i class="bi bi-clipboard2-check me-2 text-primary"></i>تحكيم واعتماد المطالبة التأمينية</h5>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="/insurance/adjudicate">
                    <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::generate() ?>">
                    <input type="hidden" name="claim_id" value="<?= $claim['id'] ?>">

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">قرار التحكيم <span class="text-danger">*</span></label>
                            <select name="status" class="form-select" required>
                                <option value="Approved" <?= $claim['status'] === 'Approved' ? 'selected' : '' ?>>اعتماد بالكامل (Approved)</option>
                                <option value="Partially-Approved" <?= $claim['status'] === 'Partially-Approved' ? 'selected' : '' ?>>اعتماد جزئي (Partially Approved)</option>
                                <option value="Rejected" <?= $claim['status'] === 'Rejected' ? 'selected' : '' ?>>رفض المطالبة (Rejected)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">المبلغ المعتمد للتحصيل (ر.س) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="approved_amount" class="form-control" 
                                   value="<?= $claim['approved_amount'] !== null ? $claim['approved_amount'] : $claim['total_claimed_amount'] ?>" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label fw-bold">ملاحظات التحكيم / سبب الرفض إن وجد</label>
                            <textarea name="rejection_reason" class="form-control" rows="3" placeholder="اكتب الملاحظات أو البنود غير المشمولة بالتغطية..."><?= htmlspecialchars($claim['rejection_reason'] ?: '') ?></textarea>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check2-circle me-1"></i> حفظ قرار التحكيم والتسوية
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Invoiced Items Table -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="card-title mb-0 fw-bold text-dark"><i class="bi bi-list-check me-2 text-secondary"></i>بنود الفاتورة والخدمات الطبية المرفوعة للتأمين</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">#</th>
                                <th>نوع البند</th>
                                <th>الوصف</th>
                                <th>الكمية</th>
                                <th>سعر الوحدة</th>
                                <th class="text-end pe-3">الإجمالي</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($items)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-3 text-muted">لا توجد بنود مفصلة.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($items as $idx => $item): ?>
                                    <tr>
                                        <td class="ps-3 text-muted"><?= $idx + 1 ?></td>
                                        <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($item['item_type']) ?></span></td>
                                        <td class="fw-medium"><?= htmlspecialchars($item['description']) ?></td>
                                        <td><?= $item['quantity'] ?></td>
                                        <td><?= number_format($item['unit_price'], 2) ?> ر.س</td>
                                        <td class="text-end pe-3 fw-bold"><?= number_format($item['total_price'], 2) ?> ر.س</td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
