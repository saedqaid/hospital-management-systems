<?php
namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use Exception;

/**
 * Enterprise Blood Bank & Transfusion Medicine Service.
 * Manages the entire transfusion medicine lifecycle:
 * Donor Intake -> Donation -> Mandatory Screening -> Quarantine / Release ->
 * ABO/Rh Crossmatching -> Reservation -> Dual-Signoff Dispense ->
 * Dual-Nurse Bedside Administration -> Vitals Tracking -> Adverse Reaction Safety.
 */
class BloodBankService
{
    protected Database $db;
    protected ChargeCaptureService $chargeService;
    protected NotificationService $notificationService;
    protected ClinicalOrderService $orderService;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->chargeService = new ChargeCaptureService();
        $this->notificationService = new NotificationService();
        $this->orderService = new ClinicalOrderService();
    }

    /**
     * Register a new blood donor.
     */
    public function registerDonor(array $data, int $userId = 1): array
    {
        $existing = $this->db->fetchOne("SELECT id FROM blood_donors WHERE national_id = ?", [$data['national_id']]);
        if ($existing) {
            throw new Exception("Donor with National ID '{$data['national_id']}' is already registered.");
        }

        $donorNumber = 'BD-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));

        $this->db->execute(
            "INSERT INTO blood_donors 
             (donor_number, first_name, last_name, gender, date_of_birth, national_id, blood_group, phone, email, eligibility_status, deferral_reason, deferral_end_date)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $donorNumber,
                $data['first_name'],
                $data['last_name'],
                $data['gender'],
                $data['date_of_birth'],
                $data['national_id'],
                $data['blood_group'],
                $data['phone'] ?? null,
                $data['email'] ?? null,
                $data['eligibility_status'] ?? 'Eligible',
                $data['deferral_reason'] ?? null,
                $data['deferral_end_date'] ?? null
            ]
        );
        $donorId = (int)$this->db->lastInsertId();

        $this->logAudit($userId, 'DONOR_REGISTERED', 'blood_bank', [
            'donor_id' => $donorId,
            'donor_number' => $donorNumber,
            'blood_group' => $data['blood_group']
        ]);

        return $this->getDonor($donorId);
    }

    /**
     * Get donor by ID.
     */
    public function getDonor(int $id): array
    {
        $donor = $this->db->fetchOne("SELECT * FROM blood_donors WHERE id = ?", [$id]);
        if (!$donor) {
            throw new Exception("Blood donor ID {$id} not found.");
        }
        return $donor;
    }

    /**
     * Record a blood donation and immediately place product in quarantine.
     */
    public function recordDonation(int $donorId, array $data, int $phlebotomistId = 1): array
    {
        $donor = $this->getDonor($donorId);
        if ($donor['eligibility_status'] !== 'Eligible') {
            throw new Exception("Donor {$donor['donor_number']} is currently {$donor['eligibility_status']}: {$donor['deferral_reason']}");
        }

        $screeningStatus = $data['screening_status'] ?? 'Passed';
        if (isset($data['hemoglobin_g_dl']) && (float)$data['hemoglobin_g_dl'] < 12.0) {
            $screeningStatus = 'Failed';
        }

        $donationNumber = 'DON-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));

        return $this->db->transaction(function () use ($donorId, $donor, $data, $phlebotomistId, $donationNumber, $screeningStatus) {
            $this->db->execute(
                "INSERT INTO blood_donations 
                 (donation_number, donor_id, donation_date, donation_type, volume_ml, systolic_bp, diastolic_bp, pulse, temperature_c, hemoglobin_g_dl, screening_status, screening_notes, phlebotomist_id)
                 VALUES (?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $donationNumber,
                    $donorId,
                    $data['donation_type'] ?? 'Allogeneic',
                    $data['volume_ml'] ?? 450,
                    $data['systolic_bp'] ?? null,
                    $data['diastolic_bp'] ?? null,
                    $data['pulse'] ?? null,
                    $data['temperature_c'] ?? null,
                    $data['hemoglobin_g_dl'] ?? null,
                    $screeningStatus,
                    $data['screening_notes'] ?? null,
                    $phlebotomistId
                ]
            );
            $donationId = (int)$this->db->lastInsertId();

            $unit = null;
            if ($screeningStatus === 'Passed') {
                $componentType = $data['component_type'] ?? 'Packed RBCs';
                $shelfDays = match ($componentType) {
                    'Packed RBCs' => 42,
                    'Whole Blood' => 35,
                    'Platelets' => 5,
                    'Fresh Frozen Plasma (FFP)', 'Cryoprecipitate' => 365,
                    default => 42
                };

                $unitNumber = 'BU-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
                $expiryDate = date('Y-m-d H:i:s', strtotime("+{$shelfDays} days"));

                $this->db->execute(
                    "INSERT INTO blood_units 
                     (donation_id, unit_number, blood_group, component_type, volume_ml, collection_date, expiry_date, storage_location, status, testing_status)
                     VALUES (?, ?, ?, ?, ?, NOW(), ?, ?, 'Quarantined', 'Pending')",
                    [
                        $donationId,
                        $unitNumber,
                        $donor['blood_group'],
                        $componentType,
                        $data['volume_ml'] ?? 450,
                        $expiryDate,
                        $data['storage_location'] ?? 'Main Refrigerator A1'
                    ]
                );
                $unitId = (int)$this->db->lastInsertId();
                $unit = $this->db->fetchOne("SELECT * FROM blood_units WHERE id = ?", [$unitId]);

                // Update donor stats
                $this->db->execute(
                    "UPDATE blood_donors 
                     SET total_donations = total_donations + 1, last_donation_date = CURDATE()
                     WHERE id = ?",
                    [$donorId]
                );
            }

            $this->logAudit($phlebotomistId, 'DONATION_RECORDED', 'blood_bank', [
                'donation_id' => $donationId,
                'donation_number' => $donationNumber,
                'screening_status' => $screeningStatus,
                'unit_id' => $unit ? $unit['id'] : null
            ]);

            return [
                'donation_id' => $donationId,
                'donation_number' => $donationNumber,
                'screening_status' => $screeningStatus,
                'unit' => $unit
            ];
        });
    }

    /**
     * Record mandatory infectious disease screening tests on a blood unit.
     * If all negative -> Cleared & Available. If any reactive -> Failed & Discarded.
     */
    public function recordScreeningTests(int $unitId, array $tests, int $testedByUserId = 1, ?int $verifiedByUserId = null): array
    {
        $unit = $this->db->fetchOne("SELECT * FROM blood_units WHERE id = ?", [$unitId]);
        if (!$unit) {
            throw new Exception("Blood unit ID {$unitId} not found.");
        }

        $hiv = $tests['hiv_status'] ?? 'Non-Reactive';
        $hbv = $tests['hbv_status'] ?? 'Non-Reactive';
        $hcv = $tests['hcv_status'] ?? 'Non-Reactive';
        $syphilis = $tests['syphilis_status'] ?? 'Non-Reactive';
        $malaria = $tests['malaria_status'] ?? 'Negative';

        $isClear = ($hiv === 'Non-Reactive') &&
                    ($hbv === 'Non-Reactive') &&
                    ($hcv === 'Non-Reactive') &&
                    ($syphilis === 'Non-Reactive') &&
                    ($malaria === 'Negative');

        $overallResult = $isClear ? 'Cleared' : 'Failed';

        return $this->db->transaction(function () use ($unitId, $tests, $hiv, $hbv, $hcv, $syphilis, $malaria, $isClear, $overallResult, $testedByUserId, $verifiedByUserId) {
            $this->db->execute(
                "INSERT INTO blood_testing 
                 (unit_id, hiv_status, hbv_status, hcv_status, syphilis_status, malaria_status, overall_result, tested_by, verified_by, tested_at, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)",
                [
                    $unitId,
                    $hiv,
                    $hbv,
                    $hcv,
                    $syphilis,
                    $malaria,
                    $overallResult,
                    $testedByUserId,
                    $verifiedByUserId,
                    $tests['notes'] ?? null
                ]
            );
            $testId = (int)$this->db->lastInsertId();

            if ($isClear) {
                $this->db->execute(
                    "UPDATE blood_units 
                     SET testing_status = 'Cleared', status = 'Available'
                     WHERE id = ?",
                    [$unitId]
                );
            } else {
                $this->db->execute(
                    "UPDATE blood_units 
                     SET testing_status = 'Failed', status = 'Discarded', 
                         discard_reason = 'Failed infectious disease screening',
                         discarded_by = ?, discarded_at = NOW()
                     WHERE id = ?",
                    [$testedByUserId, $unitId]
                );
            }

            $this->logAudit($testedByUserId, 'UNIT_SCREENING_TESTED', 'blood_bank', [
                'unit_id' => $unitId,
                'overall_result' => $overallResult,
                'status' => $isClear ? 'Available' : 'Discarded'
            ]);

            return [
                'test_id' => $testId,
                'unit_id' => $unitId,
                'overall_result' => $overallResult,
                'unit_status' => $isClear ? 'Available' : 'Discarded'
            ];
        });
    }

    /**
     * Strict Medical Compatibility Matrix for ABO/Rh antigens & antibodies.
     */
    public function checkCompatibility(string $patientBloodGroup, string $unitBloodGroup, string $componentType): bool
    {
        $patientBloodGroup = strtoupper(trim($patientBloodGroup));
        $unitBloodGroup = strtoupper(trim($unitBloodGroup));

        // 1. Packed Red Blood Cells (RBC) & Whole Blood compatibility
        if (in_array($componentType, ['Packed RBCs', 'Whole Blood'], true)) {
            $rbcCompatibility = [
                'O-'  => ['O-'],
                'O+'  => ['O-', 'O+'],
                'A-'  => ['O-', 'A-'],
                'A+'  => ['O-', 'O+', 'A-', 'A+'],
                'B-'  => ['O-', 'B-'],
                'B+'  => ['O-', 'O+', 'B-', 'B+'],
                'AB-' => ['O-', 'A-', 'B-', 'AB-'],
                'AB+' => ['O-', 'O+', 'A-', 'A+', 'B-', 'B+', 'AB-', 'AB+']
            ];

            $allowed = $rbcCompatibility[$patientBloodGroup] ?? [];
            return in_array($unitBloodGroup, $allowed, true);
        }

        // 2. Fresh Frozen Plasma (FFP) & Cryoprecipitate compatibility (Reverse of RBC)
        if (in_array($componentType, ['Fresh Frozen Plasma (FFP)', 'Cryoprecipitate'], true)) {
            $stripRh = fn($bg) => rtrim($bg, '+-');
            $pABO = $stripRh($patientBloodGroup);
            $uABO = $stripRh($unitBloodGroup);

            $plasmaCompatibility = [
                'AB' => ['AB'],
                'A'  => ['A', 'AB'],
                'B'  => ['B', 'AB'],
                'O'  => ['O', 'A', 'B', 'AB']
            ];

            $allowed = $plasmaCompatibility[$pABO] ?? [];
            return in_array($uABO, $allowed, true);
        }

        // 3. Platelets: ABO identical strongly preferred; compatible plasma acceptable
        if ($componentType === 'Platelets') {
            if ($patientBloodGroup === $unitBloodGroup) {
                return true;
            }
            $stripRh = fn($bg) => rtrim($bg, '+-');
            $pABO = $stripRh($patientBloodGroup);
            $uABO = $stripRh($unitBloodGroup);
            return in_array($uABO, ['AB', $pABO], true);
        }

        return false;
    }

    /**
     * Perform ABO/Rh Compatibility Crossmatch for an encounter/patient against a blood unit.
     */
    public function performCrossmatch(
        int $encounterId,
        int $patientId,
        int $unitId,
        int $testedByUserId = 1,
        ?int $clinicalOrderId = null,
        string $method = 'Gel Card / Coombs',
        ?string $notes = null
    ): array {
        $patient = $this->db->fetchOne("SELECT id, blood_type FROM patients WHERE id = ?", [$patientId]);
        if (!$patient || empty($patient['blood_type'])) {
            throw new Exception("Patient blood type is missing or not registered for patient ID {$patientId}.");
        }

        $unit = $this->db->fetchOne("SELECT * FROM blood_units WHERE id = ?", [$unitId]);
        if (!$unit) {
            throw new Exception("Blood unit ID {$unitId} not found.");
        }

        if ($unit['testing_status'] !== 'Cleared' || $unit['status'] !== 'Available') {
            throw new Exception("Blood unit {$unit['unit_number']} cannot be crossmatched: current status is '{$unit['status']}', testing is '{$unit['testing_status']}'.");
        }

        if (strtotime($unit['expiry_date']) < time()) {
            throw new Exception("Blood unit {$unit['unit_number']} is expired (expiry: {$unit['expiry_date']}).");
        }

        $patientGroup = $patient['blood_type'];
        $unitGroup = $unit['blood_group'];
        $isCompatible = $this->checkCompatibility($patientGroup, $unitGroup, $unit['component_type']);
        $result = $isCompatible ? 'Compatible' : 'Incompatible';

        return $this->db->transaction(function () use (
            $encounterId, $patientId, $unitId, $clinicalOrderId, $patientGroup,
            $unitGroup, $result, $method, $testedByUserId, $notes, $isCompatible
        ) {
            $this->db->execute(
                "INSERT INTO blood_crossmatches 
                 (clinical_order_id, encounter_id, patient_id, unit_id, patient_blood_group, unit_blood_group, compatibility_result, crossmatch_method, crossmatched_by, tested_at, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)",
                [
                    $clinicalOrderId,
                    $encounterId,
                    $patientId,
                    $unitId,
                    $patientGroup,
                    $unitGroup,
                    $result,
                    $method,
                    $testedByUserId,
                    $notes
                ]
            );
            $crossmatchId = (int)$this->db->lastInsertId();

            // Capture idempotent fee for crossmatch testing
            $this->chargeService->captureCrossmatchCharge($crossmatchId, $testedByUserId);

            // Update clinical order if provided
            if ($clinicalOrderId) {
                $orderStatus = $isCompatible ? ClinicalOrderService::STATUS_RESULT_AVAILABLE : ClinicalOrderService::STATUS_IN_PROGRESS;
                $this->orderService->updateOrderStatus($clinicalOrderId, $orderStatus);
            }

            $this->logAudit($testedByUserId, 'CROSSMATCH_PERFORMED', 'blood_bank', [
                'crossmatch_id' => $crossmatchId,
                'unit_id' => $unitId,
                'patient_id' => $patientId,
                'result' => $result
            ]);

            return [
                'crossmatch_id' => $crossmatchId,
                'compatibility_result' => $result,
                'patient_blood_group' => $patientGroup,
                'unit_blood_group' => $unitGroup,
                'is_compatible' => $isCompatible
            ];
        });
    }

    /**
     * Reserve a compatible blood unit for a patient encounter.
     * STRICT SAFETY GATE: Incompatible units CANNOT be reserved!
     */
    public function reserveUnit(int $crossmatchId, int $reservedByUserId = 1, int $hoursValid = 48): array
    {
        $xm = $this->db->fetchOne("SELECT * FROM blood_crossmatches WHERE id = ?", [$crossmatchId]);
        if (!$xm) {
            throw new Exception("Blood crossmatch ID {$crossmatchId} not found.");
        }

        // CLINICAL SAFETY GATE
        if ($xm['compatibility_result'] !== 'Compatible') {
            throw new Exception("CRITICAL SAFETY REJECTION: Cannot reserve incompatible blood unit! Crossmatch ID {$crossmatchId} result is '{$xm['compatibility_result']}'.");
        }

        $unit = $this->db->fetchOne("SELECT * FROM blood_units WHERE id = ?", [$xm['unit_id']]);
        if (!$unit || $unit['status'] !== 'Available') {
            throw new Exception("Blood unit {$xm['unit_id']} is not available for reservation (current status: " . ($unit['status'] ?? 'unknown') . ").");
        }

        $expiresAt = date('Y-m-d H:i:s', strtotime("+{$hoursValid} hours"));

        return $this->db->transaction(function () use ($crossmatchId, $xm, $expiresAt, $reservedByUserId) {
            $this->db->execute(
                "UPDATE blood_units SET status = 'Reserved' WHERE id = ?",
                [$xm['unit_id']]
            );

            $this->db->execute(
                "INSERT INTO blood_reservations 
                 (crossmatch_id, unit_id, encounter_id, patient_id, reserved_by, reserved_at, expires_at, status)
                 VALUES (?, ?, ?, ?, ?, NOW(), ?, 'Active')",
                [
                    $crossmatchId,
                    $xm['unit_id'],
                    $xm['encounter_id'],
                    $xm['patient_id'],
                    $reservedByUserId,
                    $expiresAt
                ]
            );
            $reservationId = (int)$this->db->lastInsertId();

            $this->logAudit($reservedByUserId, 'UNIT_RESERVED', 'blood_bank', [
                'reservation_id' => $reservationId,
                'unit_id' => $xm['unit_id'],
                'patient_id' => $xm['patient_id'],
                'expires_at' => $expiresAt
            ]);

            return [
                'reservation_id' => $reservationId,
                'unit_id' => $xm['unit_id'],
                'encounter_id' => $xm['encounter_id'],
                'expires_at' => $expiresAt,
                'status' => 'Active'
            ];
        });
    }

    /**
     * Issue / Dispense a reserved blood product with dual-signoff verification.
     */
    public function issueUnit(int $reservationId, int $issuedByUserId, int $receivedByUserId, array $checklist = []): array
    {
        $res = $this->db->fetchOne("SELECT * FROM blood_reservations WHERE id = ?", [$reservationId]);
        if (!$res || $res['status'] !== 'Active') {
            throw new Exception("Blood reservation ID {$reservationId} is not active.");
        }

        if (strtotime($res['expires_at']) < time()) {
            $this->db->execute("UPDATE blood_reservations SET status = 'Expired' WHERE id = ?", [$reservationId]);
            $this->db->execute("UPDATE blood_units SET status = 'Available' WHERE id = ?", [$res['unit_id']]);
            throw new Exception("Blood reservation {$reservationId} has expired.");
        }

        return $this->db->transaction(function () use ($res, $reservationId, $issuedByUserId, $receivedByUserId, $checklist) {
            $this->db->execute(
                "INSERT INTO blood_issues 
                 (reservation_id, unit_id, encounter_id, patient_id, issued_by, received_by, issued_at, verification_checklist)
                 VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)",
                [
                    $reservationId,
                    $res['unit_id'],
                    $res['encounter_id'],
                    $res['patient_id'],
                    $issuedByUserId,
                    $receivedByUserId,
                    json_encode($checklist)
                ]
            );
            $issueId = (int)$this->db->lastInsertId();

            $this->db->execute("UPDATE blood_reservations SET status = 'Issued' WHERE id = ?", [$reservationId]);
            $this->db->execute("UPDATE blood_units SET status = 'Issued' WHERE id = ?", [$res['unit_id']]);

            // Capture blood product charge
            $this->chargeService->captureBloodProductCharge($issueId, $issuedByUserId);

            $this->logAudit($issuedByUserId, 'UNIT_ISSUED', 'blood_bank', [
                'issue_id' => $issueId,
                'unit_id' => $res['unit_id'],
                'received_by' => $receivedByUserId
            ]);

            return [
                'issue_id' => $issueId,
                'unit_id' => $res['unit_id'],
                'encounter_id' => $res['encounter_id'],
                'patient_id' => $res['patient_id'],
                'issued_at' => date('Y-m-d H:i:s')
            ];
        });
    }

    /**
     * Bedside Transfusion Start with dual-nurse verification and baseline vitals.
     */
    public function startBedsideTransfusion(
        int $issueId,
        int $nursePrimaryId,
        int $nurseSecondaryId,
        array $baselineVitals,
        ?string $notes = null
    ): array {
        if ($nursePrimaryId <= 0 || $nurseSecondaryId <= 0) {
            throw new Exception("Mandatory dual verification required: two registered clinicians must sign off.");
        }

        $issue = $this->db->fetchOne("SELECT * FROM blood_issues WHERE id = ?", [$issueId]);
        if (!$issue) {
            throw new Exception("Blood issue ID {$issueId} not found.");
        }

        $existing = $this->db->fetchOne("SELECT id FROM blood_transfusions WHERE issue_id = ?", [$issueId]);
        if ($existing) {
            throw new Exception("A transfusion has already been initiated for blood issue ID {$issueId}.");
        }

        return $this->db->transaction(function () use ($issue, $issueId, $nursePrimaryId, $nurseSecondaryId, $baselineVitals, $notes) {
            $this->db->execute(
                "INSERT INTO blood_transfusions 
                 (issue_id, unit_id, encounter_id, patient_id, nurse_primary_id, nurse_secondary_id, started_at, status, baseline_bp_sys, baseline_bp_dia, baseline_pulse, baseline_temp_c, baseline_resp_rate, clinical_notes)
                 VALUES (?, ?, ?, ?, ?, ?, NOW(), 'In_Progress', ?, ?, ?, ?, ?, ?)",
                [
                    $issueId,
                    $issue['unit_id'],
                    $issue['encounter_id'],
                    $issue['patient_id'],
                    $nursePrimaryId,
                    $nurseSecondaryId,
                    $baselineVitals['bp_sys'] ?? null,
                    $baselineVitals['bp_dia'] ?? null,
                    $baselineVitals['pulse'] ?? null,
                    $baselineVitals['temp_c'] ?? null,
                    $baselineVitals['resp_rate'] ?? null,
                    $notes
                ]
            );
            $transfusionId = (int)$this->db->lastInsertId();

            $this->db->execute("UPDATE blood_units SET status = 'Transfused' WHERE id = ?", [$issue['unit_id']]);

            // Capture bedside administration fee
            $this->chargeService->captureTransfusionCharge($transfusionId, $nursePrimaryId);

            $this->logAudit($nursePrimaryId, 'TRANSFUSION_STARTED', 'blood_bank', [
                'transfusion_id' => $transfusionId,
                'unit_id' => $issue['unit_id'],
                'nurse_secondary' => $nurseSecondaryId
            ]);

            return [
                'transfusion_id' => $transfusionId,
                'status' => 'In_Progress',
                'started_at' => date('Y-m-d H:i:s')
            ];
        });
    }

    /**
     * Record 15-Minute or Post-Transfusion vitals.
     */
    public function recordTransfusionVitals(int $transfusionId, string $stage, array $vitals, int $userId = 1): array
    {
        $tx = $this->db->fetchOne("SELECT * FROM blood_transfusions WHERE id = ?", [$transfusionId]);
        if (!$tx) {
            throw new Exception("Blood transfusion ID {$transfusionId} not found.");
        }

        if ($tx['status'] === 'Stopped_Adverse_Reaction') {
            throw new Exception("Cannot update vitals: Transfusion was stopped due to adverse reaction.");
        }

        if ($stage === 'vitals_15m') {
            $this->db->execute(
                "UPDATE blood_transfusions 
                 SET vitals_15m_bp_sys = ?, vitals_15m_bp_dia = ?, vitals_15m_pulse = ?, vitals_15m_temp_c = ?, vitals_15m_resp_rate = ?
                 WHERE id = ?",
                [
                    $vitals['bp_sys'] ?? null,
                    $vitals['bp_dia'] ?? null,
                    $vitals['pulse'] ?? null,
                    $vitals['temp_c'] ?? null,
                    $vitals['resp_rate'] ?? null,
                    $transfusionId
                ]
            );
        } elseif ($stage === 'post_transfusion') {
            $this->db->execute(
                "UPDATE blood_transfusions 
                 SET post_transfusion_bp_sys = ?, post_transfusion_bp_dia = ?, post_transfusion_pulse = ?, post_transfusion_temp_c = ?, post_transfusion_resp_rate = ?,
                     status = 'Completed', completed_at = NOW()
                 WHERE id = ?",
                [
                    $vitals['bp_sys'] ?? null,
                    $vitals['bp_dia'] ?? null,
                    $vitals['pulse'] ?? null,
                    $vitals['temp_c'] ?? null,
                    $vitals['resp_rate'] ?? null,
                    $transfusionId
                ]
            );
        }

        $this->logAudit($userId, 'TRANSFUSION_VITALS_RECORDED', 'blood_bank', [
            'transfusion_id' => $transfusionId,
            'stage' => $stage
        ]);

        return $this->db->fetchOne("SELECT * FROM blood_transfusions WHERE id = ?", [$transfusionId]);
    }

    /**
     * Report an adverse transfusion reaction immediately.
     * Stops transfusion, records adverse incident, triggers critical clinical notification.
     */
    public function reportTransfusionReaction(int $transfusionId, array $reactionData, int $reportedByUserId = 1): array
    {
        $tx = $this->db->fetchOne("SELECT * FROM blood_transfusions WHERE id = ?", [$transfusionId]);
        if (!$tx) {
            throw new Exception("Transfusion ID {$transfusionId} not found.");
        }

        return $this->db->transaction(function () use ($tx, $transfusionId, $reactionData, $reportedByUserId) {
            // Immediately halt transfusion
            $this->db->execute(
                "UPDATE blood_transfusions 
                 SET status = 'Stopped_Adverse_Reaction', completed_at = NOW()
                 WHERE id = ?",
                [$transfusionId]
            );

            // Record adverse reaction
            $this->db->execute(
                "INSERT INTO transfusion_reactions 
                 (transfusion_id, reaction_type, severity, occurred_at, symptoms, action_taken, reported_by, investigation_status, investigation_notes)
                 VALUES (?, ?, ?, NOW(), ?, ?, ?, 'Under_Investigation', ?)",
                [
                    $transfusionId,
                    $reactionData['reaction_type'] ?? 'Acute Hemolytic',
                    $reactionData['severity'] ?? 'Severe',
                    $reactionData['symptoms'] ?? 'Chills, fever, hemoglobinuria, hypotension',
                    $reactionData['action_taken'] ?? 'Transfusion stopped immediately, IV normal saline infused, attending notified',
                    $reportedByUserId,
                    $reactionData['notes'] ?? null
                ]
            );
            $reactionId = (int)$this->db->lastInsertId();

            // Dispatch urgent notification to attending staff
            $this->notificationService->notifyTransfusionReaction(
                $reactionId,
                $reportedByUserId,
                (int)$tx['patient_id'],
                $reactionData['reaction_type'] ?? 'Acute Hemolytic',
                $reactionData['severity'] ?? 'Severe'
            );

            $this->logAudit($reportedByUserId, 'TRANSFUSION_REACTION_ALERT', 'blood_bank', [
                'transfusion_id' => $transfusionId,
                'reaction_id' => $reactionId,
                'reaction_type' => $reactionData['reaction_type'],
                'severity' => $reactionData['severity']
            ]);

            return [
                'reaction_id' => $reactionId,
                'transfusion_id' => $transfusionId,
                'status' => 'Stopped_Adverse_Reaction',
                'reaction_type' => $reactionData['reaction_type']
            ];
        });
    }

    /**
     * Get inventory matrix by blood group and component type.
     */
    public function getInventorySummary(): array
    {
        $rows = $this->db->fetchAll(
            "SELECT blood_group, component_type, status, COUNT(*) as unit_count, SUM(volume_ml) as total_volume_ml
             FROM blood_units
             GROUP BY blood_group, component_type, status"
        );

        $groups = ['A+','A-','B+','B-','AB+','AB-','O+','O-'];
        $matrix = [];
        foreach ($groups as $g) {
            $matrix[$g] = [
                'Available' => 0,
                'Quarantined' => 0,
                'Reserved' => 0,
                'Issued' => 0,
                'Total' => 0
            ];
        }

        foreach ($rows as $r) {
            $g = $r['blood_group'];
            $st = $r['status'];
            if (isset($matrix[$g][$st])) {
                $matrix[$g][$st] += (int)$r['unit_count'];
            }
            if (isset($matrix[$g]['Total'])) {
                $matrix[$g]['Total'] += (int)$r['unit_count'];
            }
        }

        return [
            'matrix' => $matrix,
            'details' => $rows
        ];
    }

    /**
     * Get units nearing expiration within given days.
     */
    public function getExpiringUnits(int $days = 7): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM blood_units 
             WHERE status = 'Available' AND expiry_date <= DATE_ADD(NOW(), INTERVAL ? DAY)
             ORDER BY expiry_date ASC",
            [$days]
        );
    }

    /**
     * Internal audit log helper.
     */
    protected function logAudit(int $userId, string $action, string $module, array $details): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'CLI/Service';

        $this->db->execute(
            "INSERT INTO audit_logs (user_id, action, module, details, ip_address, user_agent, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())",
            [$userId, $action, $module, json_encode($details), $ip, $ua]
        );
    }
}
