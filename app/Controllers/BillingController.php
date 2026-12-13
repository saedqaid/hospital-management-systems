<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Validator;
use App\Models\Invoice;

class BillingController extends Controller
{
    private Invoice $invoiceModel;

    public function __construct()
    {
        $this->invoiceModel = new Invoice();
    }

    /**
     * Display a listing of invoices with financial summary and filters.
     */
    public function index(): void
    {
        $this->requireRole(['admin', 'super_admin', 'accountant', 'receptionist']);

        $filters = [
            'status' => trim((string)$this->input('status', '')),
            'search' => trim((string)$this->input('search', '')),
        ];

        $invoices = $this->invoiceModel->getAllWithDetails($filters);
        $summary = $this->invoiceModel->getFinancialSummary();

        $this->view('billing/index', [
            'pageTitle' => 'إدارة الفواتير والتحصيل المالي',
            'invoices'  => $invoices,
            'summary'   => $summary,
            'filters'   => $filters,
        ]);
    }

    /**
     * Show form to create a new invoice with dynamic line items.
     */
    public function create(): void
    {
        $this->requireRole(['admin', 'super_admin', 'accountant', 'receptionist']);

        $db = Database::getInstance();
        $patients = $db->fetchAll(
            "SELECT id, patient_number, first_name, last_name, phone, insurance_provider, insurance_number 
             FROM patients 
             WHERE status = 'Active' 
             ORDER BY first_name ASC, last_name ASC"
        );

        $invoiceNumber = $this->invoiceModel->generateInvoiceNumber();

        $this->view('billing/create', [
            'pageTitle'     => 'إنشاء فاتورة جديدة',
            'patients'      => $patients,
            'invoiceNumber' => $invoiceNumber,
            'errors'        => [],
            'old'           => [
                'issued_date' => date('Y-m-d'),
                'due_date'    => date('Y-m-d', strtotime('+7 days')),
            ],
        ]);
    }

    /**
     * Store newly created invoice with line items in database.
     */
    public function store(): void
    {
        $this->requireRole(['admin', 'super_admin', 'accountant', 'receptionist']);
        Csrf::check();

        $data = $this->allInput();

        $validator = Validator::make($data)
            ->required('patient_id', 'المريض')
            ->numeric('patient_id', 'المريض')
            ->required('issued_date', 'تاريخ الفاتورة')
            ->date('issued_date', 'تاريخ الفاتورة');

        // Validate line items
        $descriptions = $data['item_description'] ?? [];
        $types = $data['item_type'] ?? [];
        $quantities = $data['item_quantity'] ?? [];
        $prices = $data['item_price'] ?? [];

        $validItems = [];
        $subtotal = 0.0;

        if (is_array($descriptions)) {
            foreach ($descriptions as $i => $desc) {
                $desc = trim((string)$desc);
                if ($desc === '') {
                    continue;
                }

                $qty = max(1, (int)($quantities[$i] ?? 1));
                $price = max(0.0, (float)($prices[$i] ?? 0));
                $type = in_array($types[$i] ?? '', ['Consultation', 'Medication', 'Lab Test', 'Room Charge', 'Other'], true)
                    ? $types[$i]
                    : 'Other';

                $lineTotal = $qty * $price;
                $subtotal += $lineTotal;

                $validItems[] = [
                    'item_type'   => $type,
                    'description' => $desc,
                    'quantity'    => $qty,
                    'unit_price'  => $price,
                    'total_price' => $lineTotal,
                ];
            }
        }

        if (empty($validItems)) {
            $this->setFlash('error', 'يجب إضافة بند واحد على الأقل في الفاتورة');
            $this->redirect('billing/create');
            return;
        }

        if ($validator->fails()) {
            $this->setFlash('error', $validator->firstError() ?? 'يرجى مراجعة البيانات المدخلة');
            $this->redirect('billing/create');
            return;
        }

        $discount = max(0.0, (float)($data['discount'] ?? 0));
        $tax = max(0.0, (float)($data['tax'] ?? 0));
        $totalAmount = max(0.0, ($subtotal - $discount) + $tax);
        $amountPaid = max(0.0, (float)($data['amount_paid'] ?? 0));

        if ($amountPaid >= $totalAmount && $totalAmount > 0) {
            $paymentStatus = 'Paid';
        } elseif ($amountPaid > 0) {
            $paymentStatus = 'Partial';
        } else {
            $paymentStatus = 'Unpaid';
        }

        $invoiceNumber = !empty($data['invoice_number']) ? trim($data['invoice_number']) : $this->invoiceModel->generateInvoiceNumber();

        $invoiceData = [
            'invoice_number' => $invoiceNumber,
            'patient_id'     => (int)$data['patient_id'],
            'appointment_id' => !empty($data['appointment_id']) ? (int)$data['appointment_id'] : null,
            'subtotal'       => $subtotal,
            'discount'       => $discount,
            'tax'            => $tax,
            'total_amount'   => $totalAmount,
            'amount_paid'    => $amountPaid,
            'payment_status' => $paymentStatus,
            'payment_method' => !empty($data['payment_method']) ? $data['payment_method'] : null,
            'issued_date'    => $data['issued_date'],
            'due_date'       => !empty($data['due_date']) ? $data['due_date'] : null,
            'paid_date'      => ($amountPaid > 0) ? date('Y-m-d') : null,
            'notes'          => !empty($data['notes']) ? trim($data['notes']) : null,
            'created_by'     => (int)Auth::id(),
        ];

        try {
            $invoiceId = $this->invoiceModel->createWithItems($invoiceData, $validItems);
            $this->setFlash('success', "تم إنشاء الفاتورة {$invoiceNumber} بنجاح");
            $this->redirect('billing/' . $invoiceId);
        } catch (\Throwable $e) {
            $this->setFlash('error', 'حدث خطأ أثناء حفظ الفاتورة: ' . $e->getMessage());
            $this->redirect('billing/create');
        }
    }

    /**
     * Show invoice details (printable layout).
     */
    public function show(int|string $id): void
    {
        $this->requireRole(['admin', 'super_admin', 'accountant', 'receptionist']);

        $invoiceId = (int)$id;
        $invoice = $this->invoiceModel->findWithDetails($invoiceId);

        if (!$invoice) {
            $this->setFlash('error', 'الفاتورة المطلوبة غير موجودة');
            $this->redirect('billing');
            return;
        }

        $this->view('billing/show', [
            'pageTitle' => 'فاتورة رقم ' . $invoice['invoice_number'],
            'invoice'   => $invoice,
        ]);
    }

    /**
     * Record a payment against an existing invoice.
     */
    public function markPaid(int|string $id): void
    {
        $this->requireRole(['admin', 'super_admin', 'accountant', 'receptionist']);
        Csrf::check();

        $invoiceId = (int)$id;
        $invoice = $this->invoiceModel->findById($invoiceId);

        if (!$invoice) {
            $this->setFlash('error', 'الفاتورة المطلوبة غير موجودة');
            $this->redirect('billing');
            return;
        }

        $data = $this->allInput();

        $validator = Validator::make($data)
            ->required('amount', 'المبلغ المدفوع')
            ->numeric('amount', 'المبلغ المدفوع')
            ->required('payment_method', 'طريقة الدفع')
            ->in('payment_method', ['Cash', 'Card', 'Insurance', 'Bank Transfer'], 'طريقة الدفع');

        if ($validator->fails()) {
            $this->setFlash('error', $validator->firstError() ?? 'يرجى التأكد من صحة بيانات الدفع');
            $this->redirect('billing/' . $invoiceId);
            return;
        }

        $amount = (float)$data['amount'];
        if ($amount <= 0) {
            $this->setFlash('error', 'يجب أن يكون المبلغ المدفوع أكبر من صفر');
            $this->redirect('billing/' . $invoiceId);
            return;
        }

        $paymentMethod = $data['payment_method'];
        $paidDate = !empty($data['paid_date']) ? $data['paid_date'] : date('Y-m-d');

        $this->invoiceModel->markPaid($invoiceId, $amount, $paymentMethod, $paidDate);

        // Auto-post balanced Double-Entry Journal Entry
        try {
            $accountingService = new \App\Services\AccountingService();
            $accountingService->postInvoicePayment($invoiceId, $amount, $paymentMethod, \App\Core\Auth::id() ?: 1);
        } catch (\Exception $e) {
            \App\Core\Logger::warning("Could not auto-post journal entry: " . $e->getMessage());
        }

        $this->setFlash('success', 'تم تسجيل الدفعة بنجاح وتحديث حالة الفاتورة وترحيل القيد المحاسبي');
        $this->redirect('billing/' . $invoiceId);
    }
}
