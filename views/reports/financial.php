<?php
/**
 * Financial Statistics Report View
 * @var float $totalRevenue
 * @var float $totalBilled
 * @var float $totalDiscount
 * @var float $totalTax
 * @var float $unpaidAmount
 * @var int $totalInvoices
 * @var array $invoicesByStatus
 * @var array $byPaymentMethod
 * @var array $revenueByMonth
 * @var array $recentInvoices
 */
?>

<div class="container-fluid py-4" dir="rtl">
    <!-- Breadcrumb & Header -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= htmlspecialchars(BASE_URL . '/reports') ?>" class="text-decoration-none">التقارير</a></li>
            <li class="breadcrumb-item active" aria-current="page">التقرير المالي</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="h3 fw-bold text-dark mb-1">
                <i class="bi bi-cash-stack text-success me-2"></i>التقرير المالي وإحصائيات الإيرادات
            </h2>
            <p class="text-muted mb-0">متابعة دقيقة لحركة الفواتير، التحصيل المالي، الإيرادات الشهرية ومستحقات المستشفى</p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= htmlspecialchars(BASE_URL . '/reports') ?>" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-right me-1"></i>العودة للوحة التقارير
            </a>
            <button onclick="window.print()" class="btn btn-success">
                <i class="bi bi-printer me-1"></i>طباعة التقرير
            </button>
        </div>
    </div>

    <!-- Financial KPI Stat Cards -->
    <div class="row g-3 mb-4">
        <!-- Total Revenue Collected -->
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted small mb-1">إجمالي الإيرادات المحصلة</p>
                            <h3 class="fw-bold mb-0 text-success"><?= number_format($totalRevenue, 2) ?></h3>
                            <small class="text-muted">ريال سعودي</small>
                        </div>
                        <div class="p-3 bg-success-subtle text-success rounded-circle">
                            <i class="bi bi-check2-circle fs-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Billed Invoices -->
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted small mb-1">إجمالي قيمة الفواتير الصادرة</p>
                            <h3 class="fw-bold mb-0 text-primary"><?= number_format($totalBilled, 2) ?></h3>
                            <span class="badge bg-primary-subtle text-primary mt-1"><?= number_format($totalInvoices) ?> فاتورة</span>
                        </div>
                        <div class="p-3 bg-primary-subtle text-primary rounded-circle">
                            <i class="bi bi-receipt-cutoff fs-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Unpaid / Outstanding Amount -->
        <div class="col-sm-6 col-xl-3">
            <?php 
            $unpaidPct = $totalBilled > 0 ? round(($unpaidAmount / $totalBilled) * 100, 1) : 0;
            ?>
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted small mb-1">المستحقات غير المحصلة</p>
                            <h3 class="fw-bold mb-0 text-danger"><?= number_format($unpaidAmount, 2) ?></h3>
                            <span class="badge bg-danger-subtle text-danger mt-1"><?= $unpaidPct ?>% متبقي</span>
                        </div>
                        <div class="p-3 bg-danger-subtle text-danger rounded-circle">
                            <i class="bi bi-exclamation-octagon fs-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Discounts & Taxes -->
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted small mb-1">الخصومات والضرائب</p>
                            <div class="d-flex gap-2 align-items-center mt-1">
                                <div>
                                    <small class="text-muted d-block">خصومات:</small>
                                    <span class="fw-bold text-dark"><?= number_format($totalDiscount, 2) ?></span>
                                </div>
                                <div class="border-start ps-2">
                                    <small class="text-muted d-block">ضرائب:</small>
                                    <span class="fw-bold text-dark"><?= number_format($totalTax, 2) ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="p-3 bg-light rounded-circle text-secondary">
                            <i class="bi bi-calculator fs-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Table Section 1: Invoices by Payment Status (Paid / Unpaid) -->
    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-pie-chart-fill text-primary me-2"></i>ملخص حالة الفواتير والتحصيل
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>حالة الفاتورة</th>
                                    <th>عدد الفواتير</th>
                                    <th>إجمالي المطالبات</th>
                                    <th>المبالغ المحصلة</th>
                                    <th>المتبقي للتحصيل</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($invoicesByStatus)): ?>
                                    <?php 
                                    $statusMeta = [
                                        'paid' => ['label' => 'مدفوعة بالكامل', 'badge' => 'bg-success'],
                                        'unpaid' => ['label' => 'غير مدفوعة', 'badge' => 'bg-danger'],
                                        'partial' => ['label' => 'مدفوعة جزئياً', 'badge' => 'bg-warning text-dark'],
                                        'cancelled' => ['label' => 'ملغاة', 'badge' => 'bg-secondary'],
                                    ];
                                    ?>
                                    <?php foreach ($invoicesByStatus as $row): ?>
                                        <?php 
                                        $s = $row['payment_status'] ?? 'unknown';
                                        $badge = $statusMeta[$s] ?? ['label' => $s, 'badge' => 'bg-secondary'];
                                        ?>
                                        <tr>
                                            <td>
                                                <span class="badge <?= $badge['badge'] ?> px-2 py-1">
                                                    <?= htmlspecialchars($badge['label']) ?>
                                                </span>
                                            </td>
                                            <td class="fw-bold"><?= number_format($row['invoice_count']) ?></td>
                                            <td><?= number_format($row['total_billed'], 2) ?> ر.س</td>
                                            <td class="text-success fw-bold"><?= number_format($row['total_paid'], 2) ?> ر.س</td>
                                            <td class="text-danger fw-bold"><?= number_format($row['balance_due'], 2) ?> ر.س</td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">لا توجد بيانات فواتير متوفرة</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Table Section 2: Revenue by Payment Method -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-credit-card-2-front text-info me-2"></i>الإيرادات حسب طريقة الدفع
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>طريقة الدفع</th>
                                    <th>عدد العمليات</th>
                                    <th>المحصل</th>
                                    <th>النسبة</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($byPaymentMethod)): ?>
                                    <?php 
                                    $methodTranslations = [
                                        'cash' => ['label' => 'نقداً (كاش)', 'icon' => 'bi-cash'],
                                        'credit_card' => ['label' => 'بطاقة ائتمان / مدى', 'icon' => 'bi-credit-card'],
                                        'bank_transfer' => ['label' => 'تحويل بنكي', 'icon' => 'bi-bank'],
                                        'insurance' => ['label' => 'تأمين طبي', 'icon' => 'bi-shield-check'],
                                    ];
                                    ?>
                                    <?php foreach ($byPaymentMethod as $method): ?>
                                        <?php 
                                        $mKey = strtolower(trim($method['payment_method'] ?? ''));
                                        $mInfo = $methodTranslations[$mKey] ?? ['label' => $method['payment_method'], 'icon' => 'bi-wallet'];
                                        $pct = $totalRevenue > 0 ? round(($method['total_collected'] / $totalRevenue) * 100, 1) : 0;
                                        ?>
                                        <tr>
                                            <td>
                                                <i class="bi <?= $mInfo['icon'] ?> me-2 text-primary"></i>
                                                <?= htmlspecialchars($mInfo['label']) ?>
                                            </td>
                                            <td class="fw-bold"><?= number_format($method['invoice_count']) ?></td>
                                            <td class="text-success fw-bold"><?= number_format($method['total_collected'], 2) ?> ر.س</td>
                                            <td>
                                                <span class="badge bg-light text-dark border"><?= $pct ?>%</span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">لا توجد عمليات دفع مسجلة</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Table Section 3: Revenue by Month -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0 text-dark">
                <i class="bi bi-calendar3 text-success me-2"></i>تقرير الإيرادات الشهرية (آخر 12 شهر)
            </h5>
            <span class="badge bg-light text-secondary border">تحديث لحظي</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>الشهر</th>
                            <th>عدد الفواتير</th>
                            <th>إجمالي المطالبات</th>
                            <th>الإيرادات المحصلة</th>
                            <th>المبالغ المتبقية</th>
                            <th style="width: 20%;">نسبة التحصيل</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($revenueByMonth)): ?>
                            <?php foreach ($revenueByMonth as $m): ?>
                                <?php 
                                $collectionRate = ($m['total_billed'] > 0) 
                                    ? round(($m['total_collected'] / $m['total_billed']) * 100, 1) 
                                    : 0;
                                $rateClass = $collectionRate >= 80 ? 'bg-success' : ($collectionRate >= 50 ? 'bg-warning' : 'bg-danger');
                                ?>
                                <tr>
                                    <td class="fw-bold">
                                        <i class="bi bi-calendar-event me-2 text-muted"></i>
                                        <?= htmlspecialchars($m['month']) ?>
                                    </td>
                                    <td class="fw-bold"><?= number_format($m['invoice_count']) ?></td>
                                    <td><?= number_format($m['total_billed'], 2) ?> ر.س</td>
                                    <td class="text-success fw-bold"><?= number_format($m['total_collected'], 2) ?> ر.س</td>
                                    <td class="text-danger"><?= number_format($m['total_unpaid'], 2) ?> ر.س</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress flex-grow-1" style="height: 8px;">
                                                <div class="progress-bar <?= $rateClass ?>" role="progressbar" style="width: <?= min(100, $collectionRate) ?>%"></div>
                                            </div>
                                            <span class="small fw-bold"><?= $collectionRate ?>%</span>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">لا توجد بيانات شهرية مسجلة</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Table Section 4: Recent Invoices List -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0 text-dark">
                <i class="bi bi-receipt text-primary me-2"></i>أحدث الفواتير المسجلة
            </h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>رقم الفاتورة</th>
                            <th>المريض</th>
                            <th>رقم الملف</th>
                            <th>تاريخ الإصدار</th>
                            <th>طريقة الدفع</th>
                            <th>الإجمالي</th>
                            <th>المحصل</th>
                            <th>حالة الدفع</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($recentInvoices)): ?>
                            <?php 
                            $statusMeta = [
                                'paid' => ['label' => 'مدفوعة', 'badge' => 'bg-success'],
                                'unpaid' => ['label' => 'غير مدفوعة', 'badge' => 'bg-danger'],
                                'partial' => ['label' => 'جزئي', 'badge' => 'bg-warning text-dark'],
                                'cancelled' => ['label' => 'ملغاة', 'badge' => 'bg-secondary'],
                            ];
                            ?>
                            <?php foreach ($recentInvoices as $inv): ?>
                                <?php 
                                $s = $inv['payment_status'] ?? 'unknown';
                                $badge = $statusMeta[$s] ?? ['label' => $s, 'badge' => 'bg-secondary'];
                                ?>
                                <tr>
                                    <td class="fw-bold text-primary">#<?= htmlspecialchars($inv['invoice_number'] ?? $inv['id']) ?></td>
                                    <td><?= htmlspecialchars($inv['patient_name'] ?? 'غير معروف') ?></td>
                                    <td><span class="badge bg-light text-dark"><?= htmlspecialchars($inv['patient_number'] ?? '-') ?></span></td>
                                    <td><?= htmlspecialchars($inv['issued_date'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($inv['payment_method'] ?? '-') ?></td>
                                    <td class="fw-bold"><?= number_format($inv['total_amount'], 2) ?> ر.س</td>
                                    <td class="text-success fw-bold"><?= number_format($inv['amount_paid'], 2) ?> ر.س</td>
                                    <td>
                                        <span class="badge <?= $badge['badge'] ?>">
                                            <?= htmlspecialchars($badge['label']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">لا توجد فواتير مسجلة</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
