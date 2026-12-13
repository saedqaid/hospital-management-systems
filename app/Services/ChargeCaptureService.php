<?php
namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use Exception;

/**
 * Idempotent Central Charge Capture Service.
 * Translates completed clinical events into billed invoice items without duplication.
 */
class ChargeCaptureService
{
    public const EVENT_CONSULTATION = 'Consultation';
    public const EVENT_LABORATORY   = 'Laboratory';
    public const EVENT_RADIOLOGY    = 'Radiology';
    public const EVENT_MEDICATION   = 'Medication';
    public const EVENT_SURGERY      = 'Surgery';
    public const EVENT_BED_CHARGE   = 'BedCharge';
    public const EVENT_BLOOD_BANK   = 'BloodBank';
    public const EVENT_OTHER        = 'Other';

    protected Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Get or create an active (open/unpaid) invoice for the patient.
     */
    protected function getOrCreateActiveInvoice(int $patientId, ?int $appointmentId = null, int $userId = 1): array
    {
        $invoice = $this->db->fetchOne(
            "SELECT * FROM invoices 
             WHERE patient_id = ? AND payment_status IN ('Unpaid', 'Partial') 
             ORDER BY id DESC LIMIT 1",
            [$patientId]
        );

        if ($invoice) {
            return $invoice;
        }

        // Create new invoice
        $invoiceNumber = 'INV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $this->db->execute(
            "INSERT INTO invoices 
             (invoice_number, patient_id, appointment_id, issued_date, subtotal, tax, discount, total_amount, amount_paid, payment_status, created_by, created_at)
             VALUES (?, ?, ?, CURDATE(), 0.00, 0.00, 0.00, 0.00, 0.00, 'Unpaid', ?, NOW())",
            [$invoiceNumber, $patientId, $appointmentId, $userId]
        );
        $id = (int)$this->db->lastInsertId();

        return $this->db->fetchOne("SELECT * FROM invoices WHERE id = ?", [$id]);
    }

    /**
     * Core idempotent charge recorder.
     */
    public function recordCharge(
        string $eventType,
        string $sourceTable,
        int $sourceId,
        int $patientId,
        string $itemDescription,
        float $amount,
        int $quantity = 1,
        ?string $serviceCode = null,
        ?int $appointmentId = null,
        int $userId = 1
    ): array {
        $idempotencyKey = "{$sourceTable}:{$sourceId}:{$eventType}";

        // 1. Idempotency Check: Return existing charge if already captured
        $existing = $this->db->fetchOne(
            "SELECT * FROM charge_events WHERE idempotency_key = ?",
            [$idempotencyKey]
        );
        if ($existing) {
            Logger::info("Charge capture idempotent hit, skipping duplicate", [
                'idempotency_key' => $idempotencyKey,
                'charge_id' => $existing['id']
            ]);
            return [
                'status' => 'ALREADY_CAPTURED',
                'charge_event' => $existing,
                'invoice_id' => $existing['invoice_id'],
                'invoice_item_id' => $existing['invoice_item_id']
            ];
        }

        // 2. Atomic Transaction for Charge Event + Invoice Item + Invoice Totals
        return $this->db->transaction(function () use (
            $eventType, $sourceTable, $sourceId, $patientId, $itemDescription,
            $amount, $quantity, $serviceCode, $appointmentId, $userId, $idempotencyKey
        ) {
            $invoice = $this->getOrCreateActiveInvoice($patientId, $appointmentId, $userId);
            $invoiceId = (int)$invoice['id'];

            $totalLinePrice = $amount * $quantity;

            // Map item_type to existing enum in invoice_items: ('Consultation','Medication','Lab Test','Room Charge','Other')
            $itemType = match ($eventType) {
                self::EVENT_CONSULTATION => 'Consultation',
                self::EVENT_LABORATORY   => 'Lab Test',
                self::EVENT_MEDICATION   => 'Medication',
                self::EVENT_BED_CHARGE   => 'Room Charge',
                default                  => 'Other'
            };

            // Insert into invoice_items
            $this->db->execute(
                "INSERT INTO invoice_items 
                 (invoice_id, item_type, description, quantity, unit_price, total_price)
                 VALUES (?, ?, ?, ?, ?, ?)",
                [$invoiceId, $itemType, $itemDescription, $quantity, $amount, $totalLinePrice]
            );
            $itemId = (int)$this->db->lastInsertId();

            // Update invoice totals
            $this->db->execute(
                "UPDATE invoices 
                 SET subtotal = subtotal + ?, total_amount = total_amount + ?, updated_at = NOW()
                 WHERE id = ?",
                [$totalLinePrice, $totalLinePrice, $invoiceId]
            );

            // Record Charge Event with unique idempotency key
            $this->db->execute(
                "INSERT INTO charge_events 
                 (event_type, source_table, source_id, patient_id, invoice_id, invoice_item_id, service_code, amount, status, idempotency_key, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Billed', ?, NOW())",
                [$eventType, $sourceTable, $sourceId, $patientId, $invoiceId, $itemId, $serviceCode, $totalLinePrice, $idempotencyKey]
            );
            $chargeEventId = (int)$this->db->lastInsertId();

            Logger::info("Charge successfully captured", [
                'charge_event_id' => $chargeEventId,
                'invoice_id' => $invoiceId,
                'amount' => $totalLinePrice,
                'idempotency_key' => $idempotencyKey
            ]);

            return [
                'status' => 'CAPTURED',
                'charge_event_id' => $chargeEventId,
                'invoice_id' => $invoiceId,
                'invoice_item_id' => $itemId,
                'amount' => $totalLinePrice
            ];
        });
    }

    /**
     * Charge for Completed Clinical Encounter (Consultation).
     */
    public function captureEncounterCharge(int $encounterId, int $userId = 1): array
    {
        $enc = $this->db->fetchOne(
            "SELECT ce.*, d.consultation_fee, u.first_name, u.last_name
             FROM clinical_encounters ce
             JOIN doctors d ON ce.doctor_id = d.id
             JOIN users u ON d.user_id = u.id
             WHERE ce.id = ?",
            [$encounterId]
        );
        if (!$enc) {
            throw new Exception("Clinical Encounter {$encounterId} not found.");
        }

        $fee = (float)($enc['consultation_fee'] > 0 ? $enc['consultation_fee'] : 150.00);
        $desc = "Consultation: Dr. {$enc['first_name']} {$enc['last_name']} ({$enc['encounter_type']})";

        return $this->recordCharge(
            self::EVENT_CONSULTATION,
            'clinical_encounters',
            $encounterId,
            (int)$enc['patient_id'],
            $desc,
            $fee,
            1,
            'CONS-001',
            $enc['appointment_id'] ? (int)$enc['appointment_id'] : null,
            $userId
        );
    }

    /**
     * Charge for Completed Laboratory Request.
     */
    public function captureLabCharge(int $labRequestId, int $userId = 1): array
    {
        $req = $this->db->fetchOne(
            "SELECT lr.*, lt.name AS test_name, lt.price
             FROM laboratory_requests lr
             JOIN laboratory_tests lt ON lr.test_id = lt.id
             WHERE lr.id = ?",
            [$labRequestId]
        );
        if (!$req) {
            throw new Exception("Laboratory request {$labRequestId} not found.");
        }

        $fee = (float)($req['price'] > 0 ? $req['price'] : 50.00);
        $desc = "Lab Test: {$req['test_name']}";

        return $this->recordCharge(
            self::EVENT_LABORATORY,
            'laboratory_requests',
            $labRequestId,
            (int)$req['patient_id'],
            $desc,
            $fee,
            1,
            'LAB-001',
            $req['appointment_id'] ? (int)$req['appointment_id'] : null,
            $userId
        );
    }

    /**
     * Charge for Performed Radiology Request.
     */
    public function captureRadiologyCharge(int $radiologyRequestId, int $userId = 1): array
    {
        $req = $this->db->fetchOne(
            "SELECT rr.*, rt.name AS test_name, rt.price, rt.modality
             FROM radiology_requests rr
             JOIN radiology_tests rt ON rr.test_id = rt.id
             WHERE rr.id = ?",
            [$radiologyRequestId]
        );
        if (!$req) {
            throw new Exception("Radiology request {$radiologyRequestId} not found.");
        }

        $fee = (float)($req['price'] > 0 ? $req['price'] : 120.00);
        $desc = "Radiology [{$req['modality']}]: {$req['test_name']}";

        return $this->recordCharge(
            self::EVENT_RADIOLOGY,
            'radiology_requests',
            $radiologyRequestId,
            (int)$req['patient_id'],
            $desc,
            $fee,
            1,
            $req['code'] ?? 'RAD-001',
            null,
            $userId
        );
    }

    /**
     * Charge for Dispensed Medication Batch.
     */
    public function captureDispenseCharge(int $dispenseId, int $userId = 1): array
    {
        $disp = $this->db->fetchOne(
            "SELECT pd.*, pi.medicine_id, COALESCE(m.brand_name, m.generic_name) AS med_name, m.unit_price, p.patient_id
             FROM prescription_dispensings pd
             JOIN prescription_items pi ON pd.prescription_item_id = pi.id
             JOIN medicines m ON pi.medicine_id = m.id
             JOIN prescriptions p ON pd.prescription_id = p.id
             WHERE pd.id = ?",
            [$dispenseId]
        );
        if (!$disp) {
            throw new Exception("Prescription dispensing {$dispenseId} not found.");
        }

        $fee = (float)($disp['unit_price'] > 0 ? $disp['unit_price'] : 25.00);
        $qty = (int)($disp['quantity_dispensed'] > 0 ? $disp['quantity_dispensed'] : 1);
        $desc = "Pharmacy: {$disp['med_name']} (Qty: {$qty})";

        return $this->recordCharge(
            self::EVENT_MEDICATION,
            'prescription_dispensings',
            $dispenseId,
            (int)$disp['patient_id'],
            $desc,
            $fee,
            $qty,
            'MED-PHARM',
            null,
            $userId
        );
    }

    /**
     * Charge for Completed Surgery.
     */
    public function captureSurgeryCharge(int $surgeryId, float $customFee = 0.0, int $userId = 1): array
    {
        $surg = $this->db->fetchOne("SELECT * FROM surgeries WHERE id = ?", [$surgeryId]);
        if (!$surg) {
            throw new Exception("Surgery {$surgeryId} not found.");
        }

        $fee = $customFee > 0 ? $customFee : 1500.00;
        $desc = "Surgical Procedure: {$surg['procedure_name']} (#{$surg['surgery_number']})";

        return $this->recordCharge(
            self::EVENT_SURGERY,
            'surgeries',
            $surgeryId,
            (int)$surg['patient_id'],
            $desc,
            $fee,
            1,
            'SURG-001',
            null,
            $userId
        );
    }

    /**
     * Charge for Inpatient Room Accommodation Days.
     */
    public function captureBedDayCharge(int $admissionId, int $days = 1, int $userId = 1): array
    {
        $adm = $this->db->fetchOne(
            "SELECT a.*, r.daily_rate, b.bed_number, r.room_number
             FROM admissions a
             JOIN beds b ON a.bed_id = b.id
             JOIN rooms r ON b.room_id = r.id
             WHERE a.id = ?",
            [$admissionId]
        );
        if (!$adm) {
            throw new Exception("Admission {$admissionId} not found.");
        }

        $dailyRate = (float)($adm['daily_rate'] > 0 ? $adm['daily_rate'] : 200.00);
        $desc = "Inpatient Room Charge: Room {$adm['room_number']} Bed {$adm['bed_number']} ({$days} days)";

        return $this->recordCharge(
            self::EVENT_BED_CHARGE,
            'admissions',
            $admissionId,
            (int)$adm['patient_id'],
            $desc,
            $dailyRate,
            $days,
            'BED-DAY',
            null,
            $userId
        );
    }

    /**
     * Charge for Blood Crossmatch compatibility testing.
     */
    public function captureCrossmatchCharge(int $crossmatchId, int $userId = 1): array
    {
        $xm = $this->db->fetchOne("SELECT * FROM blood_crossmatches WHERE id = ?", [$crossmatchId]);
        if (!$xm) {
            throw new Exception("Blood crossmatch {$crossmatchId} not found.");
        }

        $desc = "Blood Crossmatch & Compatibility Testing: Patient {$xm['patient_blood_group']} vs Unit {$xm['unit_blood_group']}";
        return $this->recordCharge(
            self::EVENT_BLOOD_BANK,
            'blood_crossmatches',
            $crossmatchId,
            (int)$xm['patient_id'],
            $desc,
            120.00,
            1,
            'BLD-XM-01',
            null,
            $userId
        );
    }

    /**
     * Charge for Blood Product Unit Issued.
     */
    public function captureBloodProductCharge(int $issueId, int $userId = 1): array
    {
        $issue = $this->db->fetchOne(
            "SELECT bi.*, bu.blood_group, bu.component_type, bu.unit_number 
             FROM blood_issues bi
             JOIN blood_units bu ON bi.unit_id = bu.id
             WHERE bi.id = ?",
            [$issueId]
        );
        if (!$issue) {
            throw new Exception("Blood issue {$issueId} not found.");
        }

        $price = match ($issue['component_type']) {
            'Packed RBCs' => 250.00,
            'Fresh Frozen Plasma (FFP)' => 200.00,
            'Platelets' => 300.00,
            'Cryoprecipitate' => 220.00,
            default => 250.00
        };

        $desc = "Blood Product: {$issue['component_type']} ({$issue['blood_group']} - {$issue['unit_number']})";
        return $this->recordCharge(
            self::EVENT_BLOOD_BANK,
            'blood_issues',
            $issueId,
            (int)$issue['patient_id'],
            $desc,
            $price,
            1,
            'BLD-PRD-01',
            null,
            $userId
        );
    }

    /**
     * Charge for Bedside Blood Transfusion Administration Fee.
     */
    public function captureTransfusionCharge(int $transfusionId, int $userId = 1): array
    {
        $tx = $this->db->fetchOne("SELECT * FROM blood_transfusions WHERE id = ?", [$transfusionId]);
        if (!$tx) {
            throw new Exception("Blood transfusion {$transfusionId} not found.");
        }

        $desc = "Bedside Blood Transfusion Administration & Clinical Monitoring";
        return $this->recordCharge(
            self::EVENT_BLOOD_BANK,
            'blood_transfusions',
            $transfusionId,
            (int)$tx['patient_id'],
            $desc,
            80.00,
            1,
            'BLD-ADM-01',
            null,
            $userId
        );
    }
}

