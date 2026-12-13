<div class="container-fluid py-2">
    <!-- Breadcrumb & Title -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/billing" class="text-decoration-none">الفواتير</a></li>
                    <li class="breadcrumb-item active" aria-current="page">إنشاء فاتورة جديدة</li>
                </ol>
            </nav>
            <h3 class="fw-bold mb-0"><i class="bi bi-file-earmark-plus text-primary me-2"></i>إصدار فاتورة علاجية جديدة</h3>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/billing" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-right me-1"></i> العودة للقائمة
            </a>
        </div>
    </div>

    <!-- Main Invoice Form -->
    <form action="<?= BASE_URL ?>/billing/store" method="POST" id="invoiceForm">
        <?= \App\Core\Csrf::tokenField() ?>

        <div class="row g-4">
            <!-- Left Column: Patient & Invoice Header Data -->
            <div class="col-lg-8">
                <!-- Header Card -->
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white py-3">
                        <h6 class="mb-0 fw-bold"><i class="bi bi-person-lines-fill text-primary me-2"></i>بيانات الفاتورة والمريض</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <!-- Invoice Number -->
                            <div class="col-md-6">
                                <label for="invoice_number" class="form-label fw-bold">رقم الفاتورة المرجعي <span class="text-danger">*</span></label>
                                <input type="text" class="form-control bg-light fw-bold text-primary" id="invoice_number" name="invoice_number" value="<?= htmlspecialchars($invoiceNumber) ?>" readonly required>
                            </div>

                            <!-- Patient Select -->
                            <div class="col-md-6">
                                <label for="patient_id" class="form-label fw-bold">المريض <span class="text-danger">*</span></label>
                                <select class="form-select <?= isset($errors['patient_id']) ? 'is-invalid' : '' ?>" id="patient_id" name="patient_id" required>
                                    <option value="">-- اختر المريض --</option>
                                    <?php foreach ($patients as $p): ?>
                                        <option value="<?= (int)$p['id'] ?>" data-insurance="<?= htmlspecialchars($p['insurance_provider'] ?? '') ?>">
                                            <?= htmlspecialchars($p['first_name'] . ' ' . $p['last_name']) ?> (<?= htmlspecialchars($p['patient_number']) ?>) - <?= htmlspecialchars($p['phone']) ?>
                                            <?= !empty($p['insurance_provider']) ? ' [تأمين: ' . htmlspecialchars($p['insurance_provider']) . ']' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Issued Date -->
                            <div class="col-md-4">
                                <label for="issued_date" class="form-label fw-bold">تاريخ الإصدار <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="issued_date" name="issued_date" value="<?= htmlspecialchars($old['issued_date'] ?? date('Y-m-d')) ?>" required>
                            </div>

                            <!-- Due Date -->
                            <div class="col-md-4">
                                <label for="due_date" class="form-label fw-bold">تاريخ الاستحقاق</label>
                                <input type="date" class="form-control" id="due_date" name="due_date" value="<?= htmlspecialchars($old['due_date'] ?? date('Y-m-d', strtotime('+7 days'))) ?>">
                            </div>

                            <!-- Payment Method -->
                            <div class="col-md-4">
                                <label for="payment_method" class="form-label fw-bold">طريقة الدفع المتوقعة</label>
                                <select class="form-select" id="payment_method" name="payment_method">
                                    <option value="Cash">نقداً (Cash)</option>
                                    <option value="Card">بطاقة بنكية (Card)</option>
                                    <option value="Insurance">تأمين صحي (Insurance)</option>
                                    <option value="Bank Transfer">تحويل بنكي (Bank Transfer)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Line Items Card -->
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-bold"><i class="bi bi-list-check text-primary me-2"></i>بنود الفاتورة والخدمات الطبية</h6>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="addRowBtn">
                            <i class="bi bi-plus-lg me-1"></i> إضافة بند
                        </button>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle mb-0" id="itemsTable">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 22%;">نوع الخدمة</th>
                                        <th style="width: 38%;">البيان / الوصف <span class="text-danger">*</span></th>
                                        <th style="width: 12%;">الكمية</th>
                                        <th style="width: 14%;">سعر الوحدة</th>
                                        <th style="width: 14%;">المجموع</th>
                                        <th style="width: 5%;" class="text-center"></th>
                                    </tr>
                                </thead>
                                <tbody id="itemsTableBody">
                                    <!-- Default Row 1 -->
                                    <tr class="item-row">
                                        <td>
                                            <select name="item_type[]" class="form-select form-select-sm item-type">
                                                <option value="Consultation">استشارة وكشف (Consultation)</option>
                                                <option value="Medication">أدوية وعلاجات (Medication)</option>
                                                <option value="Lab Test">فحص مخبري (Lab Test)</option>
                                                <option value="Room Charge">غرفة وإقامة (Room Charge)</option>
                                                <option value="Other">خدمات أخرى (Other)</option>
                                            </select>
                                        </td>
                                        <td>
                                            <input type="text" name="item_description[]" class="form-control form-control-sm item-desc" placeholder="وصف الخدمة أو العلاج" value="كشف واستشارة طبية عامة" required>
                                        </td>
                                        <td>
                                            <input type="number" name="item_quantity[]" min="1" value="1" class="form-control form-control-sm text-center item-qty" required>
                                        </td>
                                        <td>
                                            <input type="number" name="item_price[]" step="0.01" min="0" value="100.00" class="form-control form-control-sm text-end item-price" required>
                                        </td>
                                        <td>
                                            <input type="text" class="form-control form-control-sm text-end bg-light item-total" value="100.00" readonly>
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-danger border-0 remove-row-btn" title="حذف هذا البند">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Notes Card -->
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white py-3">
                        <h6 class="mb-0 fw-bold"><i class="bi bi-chat-square-text text-primary me-2"></i>ملاحظات وشروط الفاتورة</h6>
                    </div>
                    <div class="card-body">
                        <textarea name="notes" id="notes" class="form-control" rows="3" placeholder="أي ملاحظات تخص السداد، التغطية التأمينية، أو تقرير الاستشارة..."></textarea>
                    </div>
                </div>
            </div>

            <!-- Right Column: Financial Calculation & Actions -->
            <div class="col-lg-4">
                <div class="card shadow-sm border-0 sticky-top" style="top: 20px;">
                    <div class="card-header bg-primary text-white py-3">
                        <h6 class="mb-0 fw-bold"><i class="bi bi-calculator me-2"></i>الملخص المالي للفاتورة</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between mb-3 pb-2 border-bottom">
                            <span class="text-muted">المجموع الفرعي:</span>
                            <span class="fw-bold fs-6"><span id="subtotalDisplay">100.00</span> ريال</span>
                        </div>

                        <!-- Discount -->
                        <div class="mb-3">
                            <label for="discount" class="form-label small fw-bold">الخصم المالي (ريال):</label>
                            <input type="number" step="0.01" min="0" class="form-control text-end" id="discount" name="discount" value="0.00">
                        </div>

                        <!-- Tax / VAT -->
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="tax" class="form-label small fw-bold mb-0">ضريبة القيمة المضافة (15%):</label>
                                <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none" id="calcVatBtn">حساب 15%</button>
                            </div>
                            <input type="number" step="0.01" min="0" class="form-control text-end" id="tax" name="tax" value="15.00">
                        </div>

                        <div class="d-flex justify-content-between mb-3 py-3 border-top border-bottom bg-light px-2 rounded">
                            <span class="fw-bold fs-5 text-dark">المبلغ الإجمالي:</span>
                            <span class="fw-bold fs-5 text-primary"><span id="totalDisplay">115.00</span> ريال</span>
                        </div>

                        <!-- Amount Paid Now -->
                        <div class="mb-3">
                            <label for="amount_paid" class="form-label small fw-bold text-success">المبلغ المدفوع مقدماً / الآن:</label>
                            <div class="input-group">
                                <input type="number" step="0.01" min="0" class="form-control text-end fw-bold text-success" id="amount_paid" name="amount_paid" value="0.00">
                                <button type="button" class="btn btn-outline-success" id="payFullBtn" title="دفع كامل المبلغ">كامل المبلغ</button>
                            </div>
                        </div>

                        <!-- Remaining Balance -->
                        <div class="d-flex justify-content-between mb-4 pb-2 border-bottom">
                            <span class="text-muted fw-bold">المتبقي غير المدفوع:</span>
                            <span class="fw-bold text-danger fs-6"><span id="remainingDisplay">115.00</span> ريال</span>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary py-2 fw-bold">
                                <i class="bi bi-check2-circle me-1"></i> حفظ وإصدار الفاتورة
                            </button>
                            <a href="<?= BASE_URL ?>/billing" class="btn btn-light">إلغاء</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- JavaScript for Dynamic Line Items & Calculations -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const tableBody = document.getElementById('itemsTableBody');
    const addRowBtn = document.getElementById('addRowBtn');
    const discountInput = document.getElementById('discount');
    const taxInput = document.getElementById('tax');
    const amountPaidInput = document.getElementById('amount_paid');
    const subtotalDisplay = document.getElementById('subtotalDisplay');
    const totalDisplay = document.getElementById('totalDisplay');
    const remainingDisplay = document.getElementById('remainingDisplay');
    const calcVatBtn = document.getElementById('calcVatBtn');
    const payFullBtn = document.getElementById('payFullBtn');

    function calculateRow(row) {
        const qty = parseFloat(row.querySelector('.item-qty').value) || 0;
        const price = parseFloat(row.querySelector('.item-price').value) || 0;
        const total = (qty * price).toFixed(2);
        row.querySelector('.item-total').value = total;
        return qty * price;
    }

    function calculateAll() {
        let subtotal = 0;
        const rows = tableBody.querySelectorAll('.item-row');
        rows.forEach(function(row) {
            subtotal += calculateRow(row);
        });

        subtotalDisplay.innerText = subtotal.toFixed(2);

        const discount = parseFloat(discountInput.value) || 0;
        const tax = parseFloat(taxInput.value) || 0;
        const grandTotal = Math.max(0, (subtotal - discount) + tax);

        totalDisplay.innerText = grandTotal.toFixed(2);

        const paid = parseFloat(amountPaidInput.value) || 0;
        const remaining = Math.max(0, grandTotal - paid);
        remainingDisplay.innerText = remaining.toFixed(2);
    }

    // Add Row
    addRowBtn.addEventListener('click', function() {
        const tr = document.createElement('tr');
        tr.className = 'item-row';
        tr.innerHTML = `
            <td>
                <select name="item_type[]" class="form-select form-select-sm item-type">
                    <option value="Consultation">استشارة وكشف (Consultation)</option>
                    <option value="Medication">أدوية وعلاجات (Medication)</option>
                    <option value="Lab Test">فحص مخبري (Lab Test)</option>
                    <option value="Room Charge">غرفة وإقامة (Room Charge)</option>
                    <option value="Other" selected>خدمات أخرى (Other)</option>
                </select>
            </td>
            <td>
                <input type="text" name="item_description[]" class="form-control form-control-sm item-desc" placeholder="وصف الخدمة أو العلاج" required>
            </td>
            <td>
                <input type="number" name="item_quantity[]" min="1" value="1" class="form-control form-control-sm text-center item-qty" required>
            </td>
            <td>
                <input type="number" name="item_price[]" step="0.01" min="0" value="0.00" class="form-control form-control-sm text-end item-price" required>
            </td>
            <td>
                <input type="text" class="form-control form-control-sm text-end bg-light item-total" value="0.00" readonly>
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger border-0 remove-row-btn" title="حذف هذا البند">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        `;
        tableBody.appendChild(tr);
        calculateAll();
    });

    // Remove Row
    tableBody.addEventListener('click', function(e) {
        const removeBtn = e.target.closest('.remove-row-btn');
        if (removeBtn) {
            const rows = tableBody.querySelectorAll('.item-row');
            if (rows.length > 1) {
                removeBtn.closest('tr').remove();
                calculateAll();
            } else {
                alert('يجب الإبقاء على بند واحد على الأقل.');
            }
        }
    });

    // Input changes
    tableBody.addEventListener('input', function(e) {
        if (e.target.classList.contains('item-qty') || e.target.classList.contains('item-price')) {
            calculateAll();
        }
    });

    discountInput.addEventListener('input', calculateAll);
    taxInput.addEventListener('input', calculateAll);
    amountPaidInput.addEventListener('input', calculateAll);

    // Calc 15% VAT
    calcVatBtn.addEventListener('click', function() {
        let subtotal = 0;
        tableBody.querySelectorAll('.item-row').forEach(r => subtotal += calculateRow(r));
        const discount = parseFloat(discountInput.value) || 0;
        const taxable = Math.max(0, subtotal - discount);
        const vat = taxable * 0.15;
        taxInput.value = vat.toFixed(2);
        calculateAll();
    });

    // Pay Full
    payFullBtn.addEventListener('click', function() {
        let subtotal = 0;
        tableBody.querySelectorAll('.item-row').forEach(r => subtotal += calculateRow(r));
        const discount = parseFloat(discountInput.value) || 0;
        const tax = parseFloat(taxInput.value) || 0;
        const grandTotal = Math.max(0, (subtotal - discount) + tax);
        amountPaidInput.value = grandTotal.toFixed(2);
        calculateAll();
    });

    calculateAll();
});
</script>
