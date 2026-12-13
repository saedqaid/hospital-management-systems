<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Validator;
use App\Models\LaboratoryRequest;
use App\Models\LaboratoryTest;

class LaboratoryController extends Controller
{
    private LaboratoryRequest $requestModel;
    private LaboratoryTest $testModel;

    public function __construct()
    {
        $this->requestModel = new LaboratoryRequest();
        $this->testModel = new LaboratoryTest();
    }

    /**
     * Display a listing of laboratory requests.
     */
    public function index(): void
    {
        $this->requireRole(['admin', 'doctor', 'lab_staff']);

        $filters = [
            'status'   => trim((string)$this->input('status', '')),
            'priority' => trim((string)$this->input('priority', '')),
            'search'   => trim((string)$this->input('search', '')),
        ];

        // If logged-in user is a doctor, they can choose to see their own or all
        $filterDoctor = $this->input('my_requests') === '1' && Auth::role() === 'doctor';
        if ($filterDoctor) {
            $db = Database::getInstance();
            $doc = $db->fetchOne("SELECT id FROM doctors WHERE user_id = ?", [Auth::id()]);
            if ($doc) {
                $filters['doctor_id'] = $doc['id'];
            }
        }

        $requests = $this->requestModel->findWithDetails(null, $filters);
        $statusCounts = $this->requestModel->getStatusCounts();

        $this->view('laboratory/index', [
            'pageTitle'     => 'إدارة الفحوصات والتحاليل المخبرية',
            'requests'      => $requests,
            'statusCounts'  => $statusCounts,
            'filters'       => $filters,
            'filterDoctor'  => $filterDoctor,
        ]);
    }

    /**
     * Show form to create a new laboratory request.
     */
    public function create(): void
    {
        $this->requireRole(['admin', 'doctor', 'lab_staff']);

        $db = Database::getInstance();

        // Get active patients
        $patients = $db->fetchAll(
            "SELECT id, patient_number, first_name, last_name, phone 
             FROM patients 
             WHERE status = 'Active' 
             ORDER BY first_name ASC, last_name ASC"
        );

        // Get active doctors
        $doctors = $db->fetchAll(
            "SELECT d.id, u.first_name, u.last_name, d.specialization 
             FROM doctors d 
             JOIN users u ON d.user_id = u.id 
             WHERE u.status = 'Active' 
             ORDER BY u.first_name ASC"
        );

        // Current logged-in doctor ID (if doctor)
        $currentDoctorId = null;
        if (Auth::role() === 'doctor') {
            $doc = $db->fetchOne("SELECT id FROM doctors WHERE user_id = ?", [Auth::id()]);
            if ($doc) {
                $currentDoctorId = (int)$doc['id'];
            }
        }

        // Get active laboratory tests
        $tests = $this->testModel->getActiveTests();

        $this->view('laboratory/create', [
            'pageTitle'       => 'طلب فحص مخبري جديد',
            'patients'        => $patients,
            'doctors'         => $doctors,
            'tests'           => $tests,
            'currentDoctorId' => $currentDoctorId,
            'errors'          => [],
            'old'             => [
                'requested_date' => date('Y-m-d'),
                'priority'       => 'Routine',
            ],
        ]);
    }

    /**
     * Store newly created lab request.
     */
    public function store(): void
    {
        $this->requireRole(['admin', 'doctor', 'lab_staff']);
        Csrf::check();

        $data = $this->allInput();

        $validator = Validator::make($data)
            ->required('patient_id', 'المريض')
            ->numeric('patient_id', 'المريض')
            ->required('doctor_id', 'الطبيب')
            ->numeric('doctor_id', 'الطبيب')
            ->required('test_id', 'نوع الفحص')
            ->numeric('test_id', 'نوع الفحص')
            ->required('requested_date', 'تاريخ الطلب')
            ->date('requested_date', 'تاريخ الطلب')
            ->required('priority', 'درجة الأولوية')
            ->in('priority', ['Routine', 'Urgent', 'Stat'], 'درجة الأولوية');

        if ($validator->fails()) {
            $this->setFlash('error', $validator->firstError() ?? 'يرجى مراجعة الحقول المطلوبة');
            $db = Database::getInstance();
            $patients = $db->fetchAll("SELECT id, patient_number, first_name, last_name, phone FROM patients WHERE status = 'Active' ORDER BY first_name ASC");
            $doctors = $db->fetchAll("SELECT d.id, u.first_name, u.last_name, d.specialization FROM doctors d JOIN users u ON d.user_id = u.id WHERE u.status = 'Active' ORDER BY u.first_name ASC");
            $tests = $this->testModel->getActiveTests();

            $this->view('laboratory/create', [
                'pageTitle'       => 'طلب فحص مخبري جديد',
                'patients'        => $patients,
                'doctors'         => $doctors,
                'tests'           => $tests,
                'currentDoctorId' => !empty($data['doctor_id']) ? (int)$data['doctor_id'] : null,
                'errors'          => $validator->errors(),
                'old'             => $data,
            ]);
            return;
        }

        $insertData = [
            'patient_id'     => (int)$data['patient_id'],
            'doctor_id'      => (int)$data['doctor_id'],
            'test_id'        => (int)$data['test_id'],
            'requested_date' => $data['requested_date'],
            'priority'       => $data['priority'],
            'clinical_notes' => !empty($data['clinical_notes']) ? trim($data['clinical_notes']) : null,
            'status'         => 'Pending',
        ];

        $requestId = $this->requestModel->create($insertData);

        $this->setFlash('success', 'تم إرسال طلب الفحص المخبري بنجاح برقم #' . $requestId);
        $this->redirect('laboratory/' . $requestId);
    }

    /**
     * Show lab request details and existing results.
     */
    public function show(int|string $id): void
    {
        $this->requireRole(['admin', 'doctor', 'lab_staff']);

        $requestId = (int)$id;
        $request = $this->requestModel->findWithDetails($requestId);

        if (!$request) {
            $this->setFlash('error', 'طلب الفحص المخبري غير موجود');
            $this->redirect('laboratory');
            return;
        }

        $this->view('laboratory/show', [
            'pageTitle' => 'تفاصيل الفحص المخبري #' . $request['id'],
            'request'   => $request,
            'errors'    => [],
        ]);
    }

    /**
     * Add or update lab result (Lab Staff and Admin only).
     */
    public function addResult(int|string $id): void
    {
        $this->requireRole(['admin', 'lab_staff']);
        Csrf::check();

        $requestId = (int)$id;
        $request = $this->requestModel->findWithDetails($requestId);

        if (!$request) {
            $this->setFlash('error', 'طلب الفحص المخبري غير موجود');
            $this->redirect('laboratory');
            return;
        }

        $data = $this->allInput();

        $validator = Validator::make($data)
            ->required('result_value', 'قيمة / نتيجة الفحص');

        if ($validator->fails()) {
            $this->setFlash('error', $validator->firstError() ?? 'يرجى إدخال نتيجة الفحص');
            $this->view('laboratory/show', [
                'pageTitle' => 'تفاصيل الفحص المخبري #' . $request['id'],
                'request'   => $request,
                'errors'    => $validator->errors(),
            ]);
            return;
        }

        $resultData = [
            'result_value'     => trim($data['result_value']),
            'result_unit'      => !empty($data['result_unit']) ? trim($data['result_unit']) : ($request['test_unit'] ?? null),
            'is_abnormal'      => !empty($data['is_abnormal']) ? 1 : 0,
            'flag'             => $data['flag'] ?? (!empty($data['is_abnormal']) ? 'Abnormal' : 'Normal'),
            'technician_notes' => !empty($data['technician_notes']) ? trim($data['technician_notes']) : null,
        ];

        $userId = (int)Auth::id();
        $this->requestModel->saveResult($requestId, $resultData, $userId);

        // 1. Auto-capture lab charge idempotently
        try {
            $chargeService = new \App\Services\ChargeCaptureService();
            $chargeService->captureLabCharge($requestId, $userId);
        } catch (\Exception $e) {
            \App\Core\Logger::warning("Could not auto-capture lab charge: " . $e->getMessage());
        }

        // 2. Alert physician if result is critical
        if (($resultData['flag'] ?? '') === 'Critical' && !empty($request['doctor_id'])) {
            try {
                $notifService = new \App\Services\NotificationService();
                $notifService->notifyCriticalLabResult(
                    $requestId,
                    (int)$request['doctor_id'],
                    $request['test_name'] ?? 'Lab Test',
                    $resultData['result_value'],
                    'Critical'
                );
            } catch (\Exception $e) {
                \App\Core\Logger::warning("Could not send critical lab notification: " . $e->getMessage());
            }
        }

        // 3. Update CPOE Clinical Order status
        try {
            $db = \App\Core\Database::getInstance();
            $linkedOrder = $db->fetchOne("SELECT id FROM clinical_orders WHERE order_type = 'LABORATORY' AND specific_order_id = ?", [$requestId]);
            if ($linkedOrder) {
                $orderService = new \App\Services\ClinicalOrderService();
                $orderService->updateOrderStatus((int)$linkedOrder['id'], \App\Services\ClinicalOrderService::STATUS_RESULT_AVAILABLE);
            }
        } catch (\Exception $e) {
            \App\Core\Logger::warning("Could not sync clinical order status: " . $e->getMessage());
        }

        $this->setFlash('success', 'تم اعتماد وحفظ نتيجة الفحص وتوثيق الرسوم آلياً بنجاح');
        $this->redirect('laboratory/' . $requestId);
    }

    /**
     * Collect patient specimen
     */
    public function collectSample(int|string $id): void
    {
        $this->requireRole(['admin', 'lab_staff', 'nurse']);
        $requestId = (int)$id;

        if ($this->requestModel->collectSample($requestId, (int)Auth::id())) {
            $this->setFlash('success', 'تم سحب وتسجيل استلام العينة المخبرية بنجاح');
        } else {
            $this->setFlash('error', 'تعذر تسجيل سحب العينة');
        }

        $this->redirect('laboratory/' . $requestId);
    }

    /**
     * Verify laboratory result
     */
    public function verify(int|string $id): void
    {
        $this->requireRole(['admin', 'doctor', 'lab_staff']);
        $requestId = (int)$id;

        if ($this->requestModel->verifyResult($requestId, (int)Auth::id())) {
            $this->setFlash('success', 'تم اعتماد وتدقيق النتيجة المخبرية رسمياً');
        } else {
            $this->setFlash('error', 'تعذر اعتماد النتيجة');
        }

        $this->redirect('laboratory/' . $requestId);
    }
}

