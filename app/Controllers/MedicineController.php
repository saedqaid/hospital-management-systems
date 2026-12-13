<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Validator;
use App\Models\Medicine;

class MedicineController extends Controller
{
    private Medicine $medicineModel;

    public function __construct()
    {
        $this->medicineModel = new Medicine();
    }

    /**
     * Display a listing of medicines with stock alerts and filters.
     */
    public function index(): void
    {
        $this->requireRole(['admin', 'pharmacist']);

        $search = trim((string)$this->input('search', ''));
        $category = trim((string)$this->input('category', ''));
        $status = trim((string)$this->input('status', ''));
        $lowStockOnly = $this->input('low_stock') === '1';

        $medicines = $this->medicineModel->getMedicines($search, $category, $status, $lowStockOnly);
        $lowStockCount = $this->medicineModel->countLowStock();
        $categories = $this->medicineModel->getCategories();

        $this->view('medicines/index', [
            'pageTitle'     => 'إدارة الأدوية والمخزون الصيدلاني',
            'medicines'     => $medicines,
            'lowStockCount' => $lowStockCount,
            'categories'    => $categories,
            'search'        => $search,
            'category'      => $category,
            'status'        => $status,
            'lowStockOnly'  => $lowStockOnly,
        ]);
    }

    /**
     * Show form to create a new medicine.
     */
    public function create(): void
    {
        $this->requireRole(['admin', 'pharmacist']);

        $categories = $this->medicineModel->getCategories();

        $this->view('medicines/create', [
            'pageTitle'  => 'إضافة دواء جديد',
            'categories' => $categories,
            'errors'     => [],
            'old'        => [],
        ]);
    }

    /**
     * Store newly created medicine in database.
     */
    public function store(): void
    {
        $this->requireRole(['admin', 'pharmacist']);
        Csrf::check();

        $data = $this->allInput();

        $validator = Validator::make($data)
            ->required('generic_name', 'الاسم العلمي')
            ->minLength('generic_name', 2, 'الاسم العلمي')
            ->required('dosage_form', 'الشكل الصيدلاني')
            ->required('unit', 'وحدة القياس')
            ->required('unit_price', 'سعر الوحدة')
            ->numeric('unit_price', 'سعر الوحدة')
            ->required('stock_quantity', 'كمية المخزون')
            ->numeric('stock_quantity', 'كمية المخزون')
            ->numeric('reorder_level', 'حد إعادة الطلب')
            ->in('dosage_form', ['Tablet', 'Capsule', 'Syrup', 'Injection', 'Cream', 'Drops', 'Inhaler', 'Suppository', 'Patch', 'Other'], 'الشكل الصيدلاني')
            ->in('status', ['Available', 'Out of Stock', 'Discontinued'], 'الحالة');

        if ($validator->fails()) {
            $this->setFlash('error', $validator->firstError() ?? 'يرجى التحقق من صحة البيانات المدخلة');
            $this->view('medicines/create', [
                'pageTitle'  => 'إضافة دواء جديد',
                'categories' => $this->medicineModel->getCategories(),
                'errors'     => $validator->errors(),
                'old'        => $data,
            ]);
            return;
        }

        $stockQuantity = (int)$data['stock_quantity'];
        $status = $data['status'];
        if ($stockQuantity <= 0 && $status === 'Available') {
            $status = 'Out of Stock';
        }

        $insertData = [
            'generic_name'   => trim($data['generic_name']),
            'brand_name'     => !empty($data['brand_name']) ? trim($data['brand_name']) : null,
            'category'       => !empty($data['category']) ? trim($data['category']) : null,
            'dosage_form'    => $data['dosage_form'],
            'strength'       => !empty($data['strength']) ? trim($data['strength']) : null,
            'unit'           => trim($data['unit']),
            'unit_price'     => (float)$data['unit_price'],
            'stock_quantity' => $stockQuantity,
            'reorder_level'  => !empty($data['reorder_level']) ? (int)$data['reorder_level'] : 10,
            'expiry_date'    => !empty($data['expiry_date']) ? $data['expiry_date'] : null,
            'manufacturer'   => !empty($data['manufacturer']) ? trim($data['manufacturer']) : null,
            'description'    => !empty($data['description']) ? trim($data['description']) : null,
            'status'         => $status,
        ];

        $this->medicineModel->create($insertData);

        $this->setFlash('success', 'تمت إضافة الدواء بنجاح إلى المخزون');
        $this->redirect('medicines');
    }

    /**
     * Show form to edit an existing medicine.
     */
    public function edit(int|string $id): void
    {
        $this->requireRole(['admin', 'pharmacist']);

        $medicine = $this->medicineModel->findById((int)$id);
        if (!$medicine) {
            $this->setFlash('error', 'الدواء المطلوب غير موجود');
            $this->redirect('medicines');
            return;
        }

        $categories = $this->medicineModel->getCategories();

        $this->view('medicines/edit', [
            'pageTitle'  => 'تعديل بيانات الدواء: ' . htmlspecialchars($medicine['generic_name']),
            'medicine'   => $medicine,
            'categories' => $categories,
            'errors'     => [],
        ]);
    }

    /**
     * Update medicine in database.
     */
    public function update(int|string $id): void
    {
        $this->requireRole(['admin', 'pharmacist']);
        Csrf::check();

        $medicineId = (int)$id;
        $medicine = $this->medicineModel->findById($medicineId);
        if (!$medicine) {
            $this->setFlash('error', 'الدواء المطلوب غير موجود');
            $this->redirect('medicines');
            return;
        }

        $data = $this->allInput();

        $validator = Validator::make($data)
            ->required('generic_name', 'الاسم العلمي')
            ->minLength('generic_name', 2, 'الاسم العلمي')
            ->required('dosage_form', 'الشكل الصيدلاني')
            ->required('unit', 'وحدة القياس')
            ->required('unit_price', 'سعر الوحدة')
            ->numeric('unit_price', 'سعر الوحدة')
            ->required('stock_quantity', 'كمية المخزون')
            ->numeric('stock_quantity', 'كمية المخزون')
            ->numeric('reorder_level', 'حد إعادة الطلب')
            ->in('dosage_form', ['Tablet', 'Capsule', 'Syrup', 'Injection', 'Cream', 'Drops', 'Inhaler', 'Suppository', 'Patch', 'Other'], 'الشكل الصيدلاني')
            ->in('status', ['Available', 'Out of Stock', 'Discontinued'], 'الحالة');

        if ($validator->fails()) {
            $this->setFlash('error', $validator->firstError() ?? 'يرجى تصحيح الأخطاء أدناه');
            $this->view('medicines/edit', [
                'pageTitle'  => 'تعديل بيانات الدواء',
                'medicine'   => array_merge($medicine, $data),
                'categories' => $this->medicineModel->getCategories(),
                'errors'     => $validator->errors(),
            ]);
            return;
        }

        $stockQuantity = (int)$data['stock_quantity'];
        $status = $data['status'];
        if ($stockQuantity <= 0 && $status === 'Available') {
            $status = 'Out of Stock';
        }

        $updateData = [
            'generic_name'   => trim($data['generic_name']),
            'brand_name'     => !empty($data['brand_name']) ? trim($data['brand_name']) : null,
            'category'       => !empty($data['category']) ? trim($data['category']) : null,
            'dosage_form'    => $data['dosage_form'],
            'strength'       => !empty($data['strength']) ? trim($data['strength']) : null,
            'unit'           => trim($data['unit']),
            'unit_price'     => (float)$data['unit_price'],
            'stock_quantity' => $stockQuantity,
            'reorder_level'  => !empty($data['reorder_level']) ? (int)$data['reorder_level'] : 10,
            'expiry_date'    => !empty($data['expiry_date']) ? $data['expiry_date'] : null,
            'manufacturer'   => !empty($data['manufacturer']) ? trim($data['manufacturer']) : null,
            'description'    => !empty($data['description']) ? trim($data['description']) : null,
            'status'         => $status,
        ];

        $this->medicineModel->update($medicineId, $updateData);

        $this->setFlash('success', 'تم تحديث بيانات الدواء بنجاح');
        $this->redirect('medicines');
    }
}
