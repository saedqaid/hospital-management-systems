<div class="container-fluid py-2">
    <!-- Top Action Bar (Hidden on print) -->
    <div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/billing" class="text-decoration-none">الفواتير</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($invoice['invoice_number']) ?></li>
                </ol>
            </nav>
            <h3 class="fw-bold mb-0"><i class="bi bi-receipt text-primary me-2"></i>فاتورة رقم <?= htmlspecialchars($invoice['invoice_number']) ?></h3>
        </div>
        <div class="d-flex gap-2">
            <?php 
                $remaining = max(0, (float)$invoice['total_amount'] - (float)$invoice['amount_paid']);
            ?>
            <?php if ($remaining > 0): ?>
                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#paymentModal">
                    <i class="bi bi-cash-coin me-1"></i> تسجيل دفعة سداد
                </button>
            <?php endif; ?>
            <button onclick="window.print()" class="btn btn-outline-dark">
                <i class="bi bi-printer me-1"></i> طباعة الفاتورة
            </button>
            <a href="<?= BASE_URL ?>/billing" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-right me-1"></i> العودة للقائمة
            </a>
        </div>
    </div>

    <!-- Invoice Container Card (Clean Printable Layout) -->
    <div class="card shadow-sm border-0 invoice-print-container">
        <div class="card-body p-5">
            <!-- Header Section -->
            <div class="row align-items-center pb-4 mb-4 border-bottom">
                <div class="col-sm-6">
                    <div class="d-flex align-items-center">
                        <div class="bg-primary text-white p-3 rounded-3 me-3">
                            <i class="bi bi-hospital fs-2"></i>
                        </div>
                        <div>
                            <h3 class="fw-bold mb-0 text-dark"><?= APP_NAME_AR ?></h3>
                            <div class="text-muted small"><?= APP_NAME ?></div>
                            <div class="text-muted small">الرقم الضريبي: 300984726100003</div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 text-sm-end mt-3 mt-sm-0">
                    <h3 class="fw-bold text-primary mb-1">فاتورة ضريبية علاجية</h3>
                    <div class="fw-bold text-dark fs-5">#<?= htmlspecialchars($invoice['invoice_number']) ?></div>
                    <div class="mt-2">
                        <?php if ($invoice['payment_status'] === 'Paid'): ?>
                            <span class="badge bg-success fs-6 px-3 py-2">
                                <i class="bi bi-check-circle-fill me-1"></i>مدفوعة بالكامل (PAID)
                            </span>
                        <?php elseif ($invoice['payment_status'] === 'Partial'): ?>
                            <span class="badge bg-warning text-dark fs-6 px-3 py-2">
                                <i class="bi bi-clock-history me-1"></i>مدفوعة جزئياً (PARTIAL)
                            </span>
                        <?php elseif ($invoice['payment_status'] === 'Unpaid'): ?>
                            <span class="badge bg-danger fs-6 px-3 py-2">
                                <i class="bi bi-x-circle-fill me-1"></i>غير مدفوعة (UNPAID)
                            </span>
                        <?php else: ?>
                            <span class="badge bg-secondary fs-6 px-3 py-2">ملغاة (CANCELLED)</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Patient & Invoice Metadata Grid -->
            <div class="row g-4 mb-4 pb-4 border-bottom">
                <!-- Patient Info -->
                <div class="col-sm-6">
                    <h6 class="fw-bold text-muted text-uppercase small mb-3">بيانات المريض (المستفيد)</h6>
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td class="text-muted" style="width: 35%;">الاسم الكامل:</td>
                            <td class="fw-bold text-dark fs-6"><?= htmlspecialchars($invoice['patient_first_name'] . ' ' . $invoice['patient_last_name']) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">الرقم الطبي للملف:</td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($invoice['patient_number']) ?></span></td>
                        </tr>
                        <?php if (!empty($invoice['patient_national_id'])): ?>
                        <tr>
                            <td class="text-muted">رقم الهوية / الإقامة:</td>
                            <td><?= htmlspecialchars($invoice['patient_national_id']) ?></td>
                        </tr>
                        <?php endif; ?>
                        <tr>
                            <td class="text-muted">رقم الجوال:</td>
                            <td dir="ltr" class="text-end"><?= htmlspecialchars($invoice['patient_phone']) ?></td>
                        </tr>
                        <?php if (!empty($invoice['insurance_provider'])): ?>
                        <tr>
                            <td class="text-muted">شركة التأمين:</td>
                            <td><span class="badge bg-info-subtle text-info border"><?= htmlspecialchars($invoice['insurance_provider']) ?> (<?= htmlspecialchars($invoice['insurance_number'] ?? '') ?>)</span></td>
                        </tr>
                        <?php endif; ?>
                    </table>
                </div>

                <!-- Invoice Meta -->
                <div class="col-sm-6">
                    <h6 class="fw-bold text-muted text-uppercase small mb-3">بيانات وتواريخ الفاتورة</h6>
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td class="text-muted" style="width: 35%;">تاريخ الإصدار:</td>
                            <td class="fw-bold"><?= htmlspecialchars(date('d/m/Y', strtotime($invoice['issued_date']))) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">تاريخ الاستحقاق:</td>
                            <td><?= !empty($invoice['due_date']) ? htmlspecialchars(date('d/m/Y', strtotime($invoice['due_date']))) : '-' ?></td>
                        </tr>
                        <?php if (!empty($invoice['paid_date'])): ?>
                        <tr>
                            <td class="text-muted">تاريخ السداد:</td>
                            <td><?= htmlspecialchars(date('d/m/Y', strtotime($invoice['paid_date']))) ?></td>
                        </tr>
                        <?php endif; ?>
                        <tr>
                            <td class="text-muted">طريقة الدفع:</td>
                            <td>
                                <?php
                                $methods = [
                                    'Cash'          => 'نقداً (Cash)',
                                    'Card'          => 'بطاقة بنكية (Card)',
                                    'Insurance'     => 'تأمين طبي (Insurance)',
                                    'Bank Transfer' => 'تحويل بنكي (Bank Transfer)',
                                ];
                                echo htmlspecialchars($methods[$invoice['payment_method']] ?? ($invoice['payment_method'] ?: 'غير محددة'));
                                ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">الموظف المصدر:</td>
                            <td><?= htmlspecialchars(($invoice['created_by_first_name'] ?? '') . ' ' . ($invoice['created_by_last_name'] ?? 'موظف الاستقبال')) ?></td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Line Items Table -->
            <div class="table-responsive mb-4">
                <table class="table table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" style="width: 5%;" class="text-center">#</th>
                            <th scope="col" style="width: 20%;">نوع الخدمة</th>
                            <th scope="col">البيان / تفاصيل الخدمة</th>
                            <th scope="col" style="width: 12%;" class="text-center">الكمية</th>
                            <th scope="col" style="width: 16%;" class="text-end">سعر الوحدة</th>
                            <th scope="col" style="width: 16%;" class="text-end">الإجمالي</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $types = [
                            'Consultation' => 'استشارة طبية',
                            'Medication'   => 'صرف أدوية',
                            'Lab Test'     => 'تحاليل وفحوصات',
                            'Room Charge'  => 'إقامة وسرير',
                            'Other'        => 'خدمات أخرى',
                        ];
                        foreach (($invoice['items'] ?? []) as $index => $item): 
                        ?>
                            <tr>
                                <td class="text-center text-muted"><?= $index + 1 ?></td>
                                <td>
                                    <span class="badge bg-light text-dark border">
                                        <?= htmlspecialchars($types[$item['item_type']] ?? $item['item_type']) ?>
                                    </span>
                                </td>
                                <td>
                                    <strong class="text-dark"><?= htmlspecialchars($item['description']) ?></strong>
                                </td>
                                <td class="text-center"><?= (int)$item['quantity'] ?></td>
                                <td class="text-end"><?= number_format((float)$item['unit_price'], 2) ?> ريال</td>
                                <td class="text-end fw-bold text-dark"><?= number_format((float)$item['total_price'], 2) ?> ريال</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Financial Summary Box -->
            <div class="row justify-content-end mb-4">
                <div class="col-md-5">
                    <div class="bg-light p-4 rounded border">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">المجموع الفرعي:</span>
                            <span class="fw-bold"><?= number_format((float)$invoice['subtotal'], 2) ?> ريال</span>
                        </div>
                        <?php if ((float)$invoice['discount'] > 0): ?>
                            <div class="d-flex justify-content-between mb-2 text-danger">
                                <span>الخصم الممنوح:</span>
                                <span>- <?= number_format((float)$invoice['discount'], 2) ?> ريال</span>
                            </div>
                        <?php endif; ?>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">ضريبة القيمة المضافة (VAT):</span>
                            <span><?= number_format((float)$invoice['tax'], 2) ?> ريال</span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-top border-bottom my-2">
                            <span class="fw-bold fs-5 text-dark">المبلغ الإجمالي النهائي:</span>
                            <span class="fw-bold fs-5 text-primary"><?= number_format((float)$invoice['total_amount'], 2) ?> ريال</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2 text-success">
                            <span class="fw-bold">المبلغ المسدد:</span>
                            <span class="fw-bold"><?= number_format((float)$invoice['amount_paid'], 2) ?> ريال</span>
                        </div>
                        <div class="d-flex justify-content-between pt-2 border-top">
                            <span class="fw-bold <?= $remaining > 0 ? 'text-danger' : 'text-muted' ?>">المبلغ المتبقي:</span>
                            <span class="fw-bold fs-5 <?= $remaining > 0 ? 'text-danger' : 'text-muted' ?>">
                                <?= number_format($remaining, 2) ?> ريال
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Notes Section -->
            <?php if (!empty($invoice['notes'])): ?>
                <div class="p-3 bg-white border rounded mb-4">
                    <h6 class="fw-bold small text-muted mb-1">ملاحظات:</h6>
                    <p class="mb-0 text-muted small"><?= nl2br(htmlspecialchars($invoice['notes'])) ?></p>
                </div>
            <?php endif; ?>

            <!-- Footer & Stamp Section for Print -->
            <div class="row pt-5 mt-4 text-center border-top">
                <div class="col-4">
                    <span class="text-muted small d-block mb-4">توقيع المستلم / المريض</span>
                    <div class="border-bottom mx-auto" style="width: 150px;"></div>
                </div>
                <div class="col-4">
                    <span class="text-muted small d-block mb-4">ختم المستشفى المعتمد</span>
                    <div class="border rounded-circle mx-auto d-flex align-items-center justify-content-center text-muted" style="width: 80px; height: 80px; font-size: 11px;">
                        ختم الإدارة
                    </div>
                </div>
                <div class="col-4">
                    <span class="text-muted small d-block mb-4">أمين الصندوق / المحاسب</span>
                    <div class="border-bottom mx-auto" style="width: 150px;"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Payment Modal (Hidden on Print) -->
<?php if ($remaining > 0): ?>
<div class="modal fade d-print-none" id="paymentModal" tabindex="-1" aria-labelledby="paymentModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?= BASE_URL ?>/billing/<?= (int)$invoice['id'] ?>/pay" method="POST">
                <?= \App\Core\Csrf::tokenField() ?>
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="paymentModalLabel">
                        <i class="bi bi-cash-stack text-success me-2"></i>تسجيل دفعة سداد
                    </h5>
                    <button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-info py-2 small mb-3">
                        المبلغ المتبقي المطلوب سداده: <strong><?= number_format($remaining, 2) ?> ريال</strong>
                    </div>

                    <div class="mb-3">
                        <label for="modal_amount" class="form-label fw-bold">المبلغ المدفوع (ريال) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" max="<?= $remaining ?>" class="form-control form-control-lg fw-bold text-success" id="modal_amount" name="amount" value="<?= number_format($remaining, 2, '.', '') ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="modal_payment_method" class="form-label fw-bold">طريقة الدفع <span class="text-danger">*</span></label>
                        <select class="form-select" id="modal_payment_method" name="payment_method" required>
                            <option value="Cash">نقداً (Cash)</option>
                            <option value="Card" selected>بطاقة بنكية / مدى (Card)</option>
                            <option value="Insurance">تأمين طبي (Insurance)</option>
                            <option value="Bank Transfer">تحويل بنكي (Bank Transfer)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="modal_paid_date" class="form-label fw-bold">تاريخ الدفع</label>
                        <input type="date" class="form-control" id="modal_paid_date" name="paid_date" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-success px-4">
                        <i class="bi bi-check2-circle me-1"></i> تأكيد وحفظ الدفعة
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Print Stylesheet -->
<style>
@media print {
    /* Hide all layout elements not related to the invoice */
    #sidebar,
    .sidebar,
    .navbar,
    .d-print-none,
    .btn,
    .alert {
        display: none !important;
    }

    body, html {
        background-color: #fff !important;
        color: #000 !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    #page-content,
    .container-fluid {
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    .card {
        border: none !important;
        box-shadow: none !important;
    }

    .invoice-print-container .card-body {
        padding: 10px !important;
    }

    .table {
        border-collapse: collapse !important;
    }

    .table td, .table th {
        background-color: transparent !important;
        border-color: #dee2e6 !important;
    }
}
</style>
