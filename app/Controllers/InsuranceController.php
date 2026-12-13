<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Models\InsuranceClaim;

class InsuranceController extends Controller
{
    private InsuranceClaim $claimModel;
    protected Database $db;

    public function __construct()
    {
        $this->requireAuth();
        $this->claimModel = new InsuranceClaim();
        $this->db = Database::getInstance();
    }

    public function index(): void
    {
        $filters = [
            'company_id' => $this->get('company_id', ''),
            'status' => $this->get('status', ''),
            'search' => $this->get('search', ''),
        ];

        $page = (int)$this->get('page', 1);
        $result = $this->claimModel->getAllWithFilters($filters, $page, 15);

        // Calculate KPI summary directly from real database records (no mock numbers)
        $stats = [
            'total_claims' => (int)$this->db->fetchColumn("SELECT COUNT(*) FROM insurance_claims"),
            'total_claimed_amount' => (float)$this->db->fetchColumn("SELECT COALESCE(SUM(total_claimed_amount), 0) FROM insurance_claims"),
            'approved_amount' => (float)$this->db->fetchColumn("SELECT COALESCE(SUM(approved_amount), 0) FROM insurance_claims WHERE status IN ('Approved', 'Partially-Approved')"),
            'pending_count' => (int)$this->db->fetchColumn("SELECT COUNT(*) FROM insurance_claims WHERE status IN ('Draft', 'Submitted', 'Under-Review')")
        ];

        $companies = $this->db->fetchAll("SELECT * FROM insurance_companies WHERE status = 'Active' ORDER BY name ASC");

        $this->render('insurance/index', [
            'claims' => $result['data'],
            'pagination' => $result,
            'companies' => $companies,
            'filters' => $filters,
            'stats' => $stats,
            'title' => 'إدارة مطالبات التأمين الصحي'
        ]);
    }

    public function companies(): void
    {
        $companies = $this->db->fetchAll("SELECT * FROM insurance_companies ORDER BY name ASC");
        foreach ($companies as &$comp) {
            $comp['plans'] = $this->db->fetchAll("SELECT * FROM insurance_plans WHERE company_id = ?", [$comp['id']]);
        }

        $this->render('insurance/companies', [
            'companies' => $companies,
            'title' => 'شركات وخطط التأمين الطبي'
        ]);
    }

    public function createCompany(): void
    {
        $this->render('insurance/create_company', [
            'title' => 'إضافة شركة تأمين جديدة'
        ]);
    }

    public function storeCompany(): void
    {
        $this->requireCsrf();

        $name = trim($this->post('name', ''));
        $code = strtoupper(trim($this->post('code', '')));
        $phone = trim($this->post('phone', ''));
        $email = trim($this->post('email', ''));
        $portalUrl = trim($this->post('portal_url', ''));

        if (empty($name) || empty($code) || empty($phone)) {
            Session::flash('error', 'يرجى إدخال اسم الشركة، الكود، ورقم الهاتف.');
            $this->redirect('/insurance/companies/create');
            return;
        }

        $exists = $this->db->fetchColumn("SELECT COUNT(*) FROM insurance_companies WHERE code = ?", [$code]);
        if ($exists) {
            Session::flash('error', 'كود شركة التأمين مسجل مسبقاً.');
            $this->redirect('/insurance/companies/create');
            return;
        }

        $this->db->query(
            "INSERT INTO insurance_companies (name, code, phone, email, portal_url, status) VALUES (?, ?, ?, ?, ?, 'Active')",
            [$name, $code, $phone, $email, $portalUrl]
        );
        $companyId = $this->db->lastInsertId();

        // Add default plan
        $planName = trim($this->post('plan_name', ''));
        $coverage = (float)$this->post('coverage_percentage', 80.00);
        $copay = (float)$this->post('copay_amount', 0.00);

        if (!empty($planName)) {
            $this->db->query(
                "INSERT INTO insurance_plans (company_id, plan_name, coverage_percentage, copay_amount, status) VALUES (?, ?, ?, ?, 'Active')",
                [$companyId, $planName, $coverage, $copay]
            );
        }

        $this->logActivity('Create Insurance Company', "Added insurance company {$name} ({$code})");
        Session::flash('success', 'تمت إضافة شركة التأمين بنجاح.');
        $this->redirect('/insurance/companies');
    }

    public function show(string|int|null $id = null): void
    {
        $claimId = $id ? (int)$id : (int)$this->get('id');
        $claim = $this->claimModel->findWithDetails($claimId);

        if (!$claim) {
            Session::flash('error', 'لم يتم العثور على المطالبة المطلوبة.');
            $this->redirect('/insurance');
            return;
        }

        // Fetch invoice items
        $items = $this->db->fetchAll("SELECT * FROM invoice_items WHERE invoice_id = ?", [$claim['invoice_id']]);

        $this->render('insurance/show', [
            'claim' => $claim,
            'items' => $items,
            'title' => 'تفاصيل المطالبة التأمينية - ' . $claim['claim_number']
        ]);
    }

    public function adjudicate(string|int|null $id = null): void
    {
        $this->requireCsrf();
        $claimId = $id ? (int)$id : (int)$this->post('claim_id');
        $status = $this->post('status');
        $approvedAmount = (float)$this->post('approved_amount', 0.00);
        $rejectionReason = trim($this->post('rejection_reason', ''));

        if (!in_array($status, ['Approved', 'Partially-Approved', 'Rejected'])) {
            Session::flash('error', 'حالة اعتماد غير صحيحة.');
            $this->redirect('/insurance/show?id=' . $claimId);
            return;
        }

        $claim = $this->claimModel->find($claimId);
        if (!$claim) {
            Session::flash('error', 'المطالبة غير موجودة.');
            $this->redirect('/insurance');
            return;
        }

        $this->claimModel->adjudicate($claimId, $status, $approvedAmount, $rejectionReason);

        // Update invoice balance if approved
        if (in_array($status, ['Approved', 'Partially-Approved']) && $approvedAmount > 0) {
            $invoice = $this->db->fetch("SELECT * FROM invoices WHERE id = ?", [$claim['invoice_id']]);
            if ($invoice) {
                $newPaid = (float)$invoice['paid_amount'] + $approvedAmount;
                $newStatus = ($newPaid >= (float)$invoice['total_amount']) ? 'Paid' : 'Partial';
                $this->db->query("UPDATE invoices SET paid_amount = ?, payment_status = ? WHERE id = ?", [$newPaid, $newStatus, $claim['invoice_id']]);
            }
        }

        $this->logActivity('Adjudicate Claim', "Adjudicated claim #{$claimId} to {$status} with approved amount {$approvedAmount}");
        Session::flash('success', "تم تسجيل قرار التحكيم للمطالبة بنجاح ({$status}).");
        $this->redirect('/insurance/show?id=' . $claimId);
    }
}
