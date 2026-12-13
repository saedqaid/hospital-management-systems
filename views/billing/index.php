<div class="container-fluid py-2">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-receipt-cutoff text-primary me-2"></i>إدارة الفواتير والتحصيل المالي</h3>
            <p class="text-muted mb-0">سجل الفواتير الصادرة، متابعة المدفوعات والتحصيل</p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/billing/create" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1"></i> إنشاء فاتورة جديدة
            </a>
        </div>
    </div>

    <!-- Summary Metric Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm border-start border-primary border-4">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-bold">إجمالي المطالبات</span>
                            <h4 class="fw-bold mb-0 mt-1"><?= number_format((float)$summary['total_invoiced'], 2) ?> <small class="fs-6 text-muted">ريال</small></h4>
                            <small class="text-muted"><?= (int)$summary['total_count'] ?> فاتورة مسجلة</small>
                        </div>
                        <div class="bg-primary-subtle text-primary p-3 rounded-circle">
                            <i class="bi bi-cash-stack fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm border-start border-success border-4">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-bold">المبالغ المحصلة</span>
                            <h4 class="fw-bold mb-0 mt-1 text-success"><?= number_format((float)$summary['total_collected'], 2) ?> <small class="fs-6 text-muted">ريال</small></h4>
                            <small class="text-success"><?= (int)$summary['paid_count'] ?> فاتورة مسددة بالكامل</small>
                        </div>
                        <div class="bg-success-subtle text-success p-3 rounded-circle">
                            <i class="bi bi-wallet2 fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm border-start border-danger border-4">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-bold">المستحقات المتبقية</span>
                            <h4 class="fw-bold mb-0 mt-1 text-danger"><?= number_format((float)$summary['total_outstanding'], 2) ?> <small class="fs-6 text-muted">ريال</small></h4>
                            <small class="text-danger"><?= (int)$summary['unpaid_count'] ?> غير مسددة / <?= (int)$summary['partial_count'] ?> جزئية</small>
                        </div>
                        <div class="bg-danger-subtle text-danger p-3 rounded-circle">
                            <i class="bi bi-exclamation-octagon fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm border-start border-warning border-4">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-bold">نسبة التحصيل</span>
                            <?php 
                            $collectionRate = ($summary['total_invoiced'] > 0) 
                                ? round(($summary['total_collected'] / $summary['total_invoiced']) * 100, 1) 
                                : 0;
                            ?>
                            <h4 class="fw-bold mb-0 mt-1 text-warning"><?= $collectionRate ?>%</h4>
                            <div class="progress mt-2" style="height: 5px;">
                                <div class="progress-bar bg-warning" role="progressbar" style="width: <?= min(100, $collectionRate) ?>%"></div>
                            </div>
                        </div>
                        <div class="bg-warning-subtle text-warning p-3 rounded-circle">
                            <i class="bi bi-pie-chart fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form action="<?= BASE_URL ?>/billing" method="GET" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small fw-bold">البحث برقم الفاتورة، أو اسم/رقم المريض</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="INV-2026-..., اسم المريض، الرقم الطبي..." value="<?= htmlspecialchars($filters['search'] ?? '') ?>">
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label small fw-bold">حالة السداد</label>
                    <select name="status" class="form-select">
                        <option value="">-- جميع حالات السداد --</option>
                        <option value="Paid" <?= ($filters['status'] === 'Paid') ? 'selected' : '' ?>>مسددة بالكامل (Paid)</option>
                        <option value="Partial" <?= ($filters['status'] === 'Partial') ? 'selected' : '' ?>>مسددة جزئياً (Partial)</option>
                        <option value="Unpaid" <?= ($filters['status'] === 'Unpaid') ? 'selected' : '' ?>>غير مسددة (Unpaid)</option>
                        <option value="Cancelled" <?= ($filters['status'] === 'Cancelled') ? 'selected' : '' ?>>ملغاة (Cancelled)</option>
                    </select>
                </div>

                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-secondary w-100">
                        <i class="bi bi-funnel me-1"></i> تصفية
                    </button>
                    <?php if (!empty($filters['search']) || !empty($filters['status'])): ?>
                        <a href="<?= BASE_URL ?>/billing" class="btn btn-outline-secondary" title="إعادة ضبط">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Invoices Table Card -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-bold"><i class="bi bi-table me-2"></i>قائمة الفواتير المسجلة (<?= count($invoices) ?>)</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col">رقم الفاتورة</th>
                        <th scope="col">المريض</th>
                        <th scope="col">تاريخ الإصدار</th>
                        <th scope="col">تاريخ الاستحقاق</th>
                        <th scope="col">إجمالي المبلغ</th>
                        <th scope="col">المدفوع</th>
                        <th scope="col">المتبقي</th>
                        <th scope="col">طريقة الدفع</th>
                        <th scope="col">حالة السداد</th>
                        <th scope="col" class="text-center">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($invoices)): ?>
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="bi bi-receipt fs-1 d-block mb-2"></i>
                                لا توجد فواتير مسجلة مطابقة للبحث
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($invoices as $inv): ?>
                            <?php 
                                $remaining = max(0, (float)$inv['total_amount'] - (float)$inv['amount_paid']);
                            ?>
                            <tr>
                                <td>
                                    <a href="<?= BASE_URL ?>/billing/<?= (int)$inv['id'] ?>" class="fw-bold text-decoration-none text-primary">
                                        <?= htmlspecialchars($inv['invoice_number']) ?>
                                    </a>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark">
                                        <?= htmlspecialchars($inv['patient_first_name'] . ' ' . $inv['patient_last_name']) ?>
                                    </div>
                                    <small class="text-muted">
                                        <i class="bi bi-person-badge me-1"></i><?= htmlspecialchars($inv['patient_number']) ?>
                                    </small>
                                </td>
                                <td><?= htmlspecialchars(date('d/m/Y', strtotime($inv['issued_date']))) ?></td>
                                <td>
                                    <?php if (!empty($inv['due_date'])): ?>
                                        <span class="<?= (strtotime($inv['due_date']) < time() && $inv['payment_status'] !== 'Paid') ? 'text-danger fw-bold' : 'text-muted' ?>">
                                            <?= htmlspecialchars(date('d/m/Y', strtotime($inv['due_date']))) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong class="text-dark"><?= number_format((float)$inv['total_amount'], 2) ?></strong>
                                    <small class="text-muted">ريال</small>
                                </td>
                                <td>
                                    <span class="text-success fw-bold"><?= number_format((float)$inv['amount_paid'], 2) ?></span>
                                    <small class="text-muted">ريال</small>
                                </td>
                                <td>
                                    <?php if ($remaining > 0): ?>
                                        <span class="text-danger fw-bold"><?= number_format($remaining, 2) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">0.00</span>
                                    <?php endif; ?>
                                    <small class="text-muted">ريال</small>
                                </td>
                                <td>
                                    <?php
                                    $methods = [
                                        'Cash'          => 'نقداً (Cash)',
                                        'Card'          => 'بطاقة (Card)',
                                        'Insurance'     => 'تأمين (Insurance)',
                                        'Bank Transfer' => 'تحويل بنكي',
                                    ];
                                    echo htmlspecialchars($methods[$inv['payment_method']] ?? ($inv['payment_method'] ?: '-'));
                                    ?>
                                </td>
                                <td>
                                    <?php if ($inv['payment_status'] === 'Paid'): ?>
                                        <span class="badge bg-success">
                                            <i class="bi bi-check-circle-fill me-1"></i>مدفوعة بالكامل
                                        </span>
                                    <?php elseif ($inv['payment_status'] === 'Partial'): ?>
                                        <span class="badge bg-warning text-dark">
                                            <i class="bi bi-clock-history me-1"></i>دفع جزئي
                                        </span>
                                    <?php elseif ($inv['payment_status'] === 'Unpaid'): ?>
                                        <span class="badge bg-danger">
                                            <i class="bi bi-x-circle-fill me-1"></i>غير مدفوعة
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">ملغاة</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <a href="<?= BASE_URL ?>/billing/<?= (int)$inv['id'] ?>" class="btn btn-sm btn-outline-primary" title="عرض الفاتورة والطباعة">
                                        <i class="bi bi-eye me-1"></i> عرض
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
