<?php
/**
 * Hospital Management System - Front Controller
 * All requests are routed through this file.
 * System design and analysis: Saeed Abdulqader Al-Sabry (سعيد عبدالقادر الصبري).
 */

// Load configuration
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

// Define BASE_URL
if (!defined('BASE_URL')) {
    define('BASE_URL', APP_URL);
}

// Simple PSR-4-like autoloader
spl_autoload_register(function (string $class) {
    $prefix = 'App\\';
    if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
        return;
    }
    $relativeClass = substr($class, strlen($prefix));
    $file = __DIR__ . '/app/' . str_replace('\\', '/', $relativeClass) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// Start session
App\Core\Session::start();

// Get the request URI and method
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Remove base path from URI if app is in a subdirectory
$basePath = parse_url(APP_URL, PHP_URL_PATH) ?: '';
if ($basePath && $basePath !== '/' && strpos($requestUri, $basePath) === 0) {
    $requestUri = substr($requestUri, strlen($basePath));
}

// Create router and register routes
$router = new App\Core\Router();

// ── Auth routes ──
$router->get('/login',  'AuthController', 'loginForm');
$router->post('/login', 'AuthController', 'login');
$router->get('/logout', 'AuthController', 'logout');

// ── Dashboard ──
$router->get('/',          'DashboardController', 'index');
$router->get('/dashboard', 'DashboardController', 'index');

// ── Patients ──
$router->get('/patients',            'PatientController', 'index');
$router->get('/patients/create',     'PatientController', 'create');
$router->post('/patients/store',     'PatientController', 'store');
$router->get('/patients/show',       'PatientController', 'show');
$router->get('/patients/edit',       'PatientController', 'edit');
$router->post('/patients/update',    'PatientController', 'update');
$router->post('/patients/delete',    'PatientController', 'delete');
$router->get('/patients/{id}',       'PatientController', 'show');
$router->get('/patients/{id}/edit',  'PatientController', 'edit');
$router->post('/patients/{id}/update','PatientController', 'update');
$router->post('/patients/{id}/delete','PatientController', 'delete');


// ── Doctors ──
$router->get('/doctors',             'DoctorController', 'index');
$router->get('/doctors/create',      'DoctorController', 'create');
$router->post('/doctors/store',      'DoctorController', 'store');
$router->get('/doctors/{id}',        'DoctorController', 'show');
$router->get('/doctors/{id}/edit',   'DoctorController', 'edit');
$router->post('/doctors/{id}/update','DoctorController', 'update');
$router->post('/doctors/{id}/delete','DoctorController', 'delete');

// ── Appointments ──
$router->get('/appointments',                  'AppointmentController', 'index');
$router->get('/appointments/queue',            'AppointmentController', 'queue');
$router->get('/appointments/create',           'AppointmentController', 'create');
$router->post('/appointments/store',           'AppointmentController', 'store');
$router->get('/appointments/show',             'AppointmentController', 'show');
$router->get('/appointments/show/{id}',        'AppointmentController', 'show');
$router->get('/appointments/edit',             'AppointmentController', 'edit');
$router->get('/appointments/edit/{id}',        'AppointmentController', 'edit');
$router->post('/appointments/update',          'AppointmentController', 'update');
$router->post('/appointments/update/{id}',     'AppointmentController', 'update');
$router->post('/appointments/delete',          'AppointmentController', 'delete');
$router->post('/appointments/delete/{id}',     'AppointmentController', 'delete');
$router->get('/appointments/checkIn/{id}',     'AppointmentController', 'checkIn');
$router->get('/appointments/complete/{id}',    'AppointmentController', 'complete');
$router->get('/appointments/cancel/{id}',      'AppointmentController', 'cancel');
$router->post('/appointments/updateStatus/{id}','AppointmentController', 'updateStatus');
$router->get('/appointments/{id}',             'AppointmentController', 'show');
$router->get('/appointments/{id}/edit',        'AppointmentController', 'edit');
$router->post('/appointments/{id}/update',     'AppointmentController', 'update');
$router->post('/appointments/{id}/delete',     'AppointmentController', 'delete');


// ── Prescriptions ──
$router->get('/prescriptions',                  'PrescriptionController', 'index');
$router->get('/prescriptions/create',           'PrescriptionController', 'create');
$router->post('/prescriptions/store',           'PrescriptionController', 'store');
$router->get('/prescriptions/show/{id}',        'PrescriptionController', 'show');
$router->get('/prescriptions/dispense/{id}',    'PrescriptionController', 'dispense');
$router->get('/prescriptions/{id}',             'PrescriptionController', 'show');


// ── Medicines ──
$router->get('/medicines',             'MedicineController', 'index');
$router->get('/medicines/create',      'MedicineController', 'create');
$router->post('/medicines/store',      'MedicineController', 'store');
$router->get('/medicines/{id}/edit',   'MedicineController', 'edit');
$router->post('/medicines/{id}/update','MedicineController', 'update');

// ── Laboratory ──
$router->get('/laboratory',                'LaboratoryController', 'index');
$router->get('/laboratory/create',         'LaboratoryController', 'create');
$router->post('/laboratory/store',         'LaboratoryController', 'store');
$router->get('/laboratory/{id}',           'LaboratoryController', 'show');
$router->post('/laboratory/{id}/result',   'LaboratoryController', 'addResult');
$router->get('/laboratory/{id}/collect',   'LaboratoryController', 'collectSample');
$router->get('/laboratory/{id}/verify',    'LaboratoryController', 'verify');
// ── Radiology ──
$router->get('/radiology',                 'RadiologyController', 'index');
$router->get('/radiology/create',          'RadiologyController', 'create');
$router->post('/radiology/store',          'RadiologyController', 'store');
$router->get('/radiology/{id}',            'RadiologyController', 'show');
$router->get('/radiology/{id}/perform',    'RadiologyController', 'perform');
$router->post('/radiology/{id}/report',    'RadiologyController', 'saveReport');

// ── Inpatient & Nursing ──
$router->get('/inpatient',                     'InpatientController', 'index');
$router->get('/inpatient/create',              'InpatientController', 'create');
$router->post('/inpatient/store',              'InpatientController', 'store');
$router->get('/inpatient/{id}',                'InpatientController', 'show');
$router->post('/inpatient/{id}/note',          'InpatientController', 'addNursingNote');
$router->post('/inpatient/{id}/medication',    'InpatientController', 'recordMedication');
$router->post('/inpatient/{id}/discharge',     'InpatientController', 'discharge');

// ── Billing / Invoices ──
$router->get('/billing',              'BillingController', 'index');
$router->get('/billing/create',       'BillingController', 'create');
$router->post('/billing/store',       'BillingController', 'store');
$router->get('/billing/{id}',         'BillingController', 'show');
$router->post('/billing/{id}/pay',    'BillingController', 'markPaid');

// ── Reports ──
$router->get('/reports',          'ReportController', 'index');
$router->get('/reports/patients', 'ReportController', 'patients');
$router->get('/reports/financial','ReportController', 'financial');
$router->get('/reports/appointments','ReportController', 'appointments');

// ── User Management ──
$router->get('/users',             'UserController', 'index');
$router->get('/users/create',      'UserController', 'create');
$router->post('/users/store',      'UserController', 'store');
$router->get('/users/{id}/edit',   'UserController', 'edit');
$router->post('/users/{id}/update','UserController', 'update');

// ── Surgery & Operating Theatres ──
$router->get('/surgeries',                     'SurgeryController', 'index');
$router->get('/surgeries/create',              'SurgeryController', 'create');
$router->post('/surgeries',                    'SurgeryController', 'store');
$router->post('/surgeries/store',              'SurgeryController', 'store');
$router->get('/surgeries/show',                'SurgeryController', 'show');
$router->get('/surgeries/{id}',                'SurgeryController', 'show');
$router->post('/surgeries/update-status',      'SurgeryController', 'updateStatus');
$router->post('/surgeries/{id}/status',        'SurgeryController', 'updateStatus');

// ── Health Insurance & Claims ──
$router->get('/insurance',                     'InsuranceController', 'index');
$router->get('/insurance/companies',           'InsuranceController', 'companies');
$router->get('/insurance/companies/create',    'InsuranceController', 'createCompany');
$router->post('/insurance/companies',          'InsuranceController', 'storeCompany');
$router->get('/insurance/show',                'InsuranceController', 'show');
$router->get('/insurance/{id}',                'InsuranceController', 'show');
$router->post('/insurance/adjudicate',         'InsuranceController', 'adjudicate');

// ── Emergency Department & Triage ──
$router->get('/emergency',                     'EmergencyController', 'index');
$router->get('/emergency/create',              'EmergencyController', 'create');
$router->post('/emergency',                    'EmergencyController', 'store');
$router->post('/emergency/store',              'EmergencyController', 'store');
$router->get('/emergency/show',                'EmergencyController', 'show');
$router->get('/emergency/{id}',                'EmergencyController', 'show');
$router->post('/emergency/disposition',        'EmergencyController', 'disposition');

// ── Clinical Encounters & Doctor Workspace ──
$router->get('/encounters/start',              'EncounterController', 'start');
$router->get('/encounters/workspace',          'EncounterController', 'workspace');
$router->get('/encounters/{id}',               'EncounterController', 'workspace');
$router->post('/encounters/save-notes',        'EncounterController', 'saveNotes');
$router->post('/encounters/add-vitals',        'EncounterController', 'addVitals');
$router->post('/encounters/add-diagnosis',     'EncounterController', 'addDiagnosis');
$router->post('/encounters/order-lab',         'EncounterController', 'orderLab');
$router->post('/encounters/order-radiology',   'EncounterController', 'orderRadiology');
$router->post('/encounters/order-medication',  'EncounterController', 'orderMedication');
$router->post('/encounters/complete',          'EncounterController', 'complete');

// ── Intensive Care Unit (ICU) ──
$router->get('/icu',                          'IcuController', 'index');
$router->get('/icu/create',                   'IcuController', 'create');
$router->post('/icu/store',                   'IcuController', 'store');
$router->get('/icu/{id}',                     'IcuController', 'show');
$router->post('/icu/{id}/chart',              'IcuController', 'addChart');
$router->post('/icu/{id}/device/assign',      'IcuController', 'assignDevice');
$router->post('/icu/{id}/device/{assignId}/remove', 'IcuController', 'removeDevice');
$router->post('/icu/{id}/score',              'IcuController', 'calculateScore');
$router->post('/icu/{id}/event',              'IcuController', 'logEvent');
$router->post('/icu/{id}/care-plan',          'IcuController', 'addCarePlan');
$router->post('/icu/{id}/discharge',          'IcuController', 'discharge');

// ── Blood Bank & Transfusion Medicine ──
$router->get('/blood-bank',                             'BloodBankController', 'index');
$router->get('/blood-bank/donors',                      'BloodBankController', 'donors');
$router->post('/blood-bank/donors',                     'BloodBankController', 'storeDonor');
$router->post('/blood-bank/donations',                  'BloodBankController', 'storeDonation');
$router->get('/blood-bank/units',                       'BloodBankController', 'units');
$router->post('/blood-bank/units/{id}/test',            'BloodBankController', 'recordScreening');
$router->get('/blood-bank/crossmatch',                  'BloodBankController', 'crossmatch');
$router->post('/blood-bank/crossmatch',                 'BloodBankController', 'storeCrossmatch');
$router->post('/blood-bank/issue',                      'BloodBankController', 'issue');
$router->get('/blood-bank/transfusions',                'BloodBankController', 'transfusions');
$router->post('/blood-bank/transfusions/start',         'BloodBankController', 'startTransfusion');
$router->post('/blood-bank/transfusions/{id}/vitals',   'BloodBankController', 'recordVitals');
$router->post('/blood-bank/transfusions/{id}/reaction', 'BloodBankController', 'reportReaction');

// ── Audit Trail & Security Logs ──
$router->get('/audit',                         'AuditController', 'index');

// ── REST API Endpoints (v1) ──
$router->get('/api/v1/patients',               'ApiController', 'getPatients');
$router->get('/api/v1/patients/{id}',          'ApiController', 'getPatient');
$router->get('/api/v1/doctors',                'ApiController', 'getDoctors');
$router->get('/api/v1/queue',                  'ApiController', 'getQueue');
$router->get('/api/v1/medicines',              'ApiController', 'getMedicines');
$router->get('/api/v1/stats',                  'ApiController', 'getHospitalStats');

// Dispatch the request
$router->dispatch($requestUri, $requestMethod);
