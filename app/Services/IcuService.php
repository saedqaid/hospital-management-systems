<?php
namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use Exception;

/**
 * Enterprise ICU (Intensive Care Unit) Clinical Service.
 * Coordinates critical care admissions, 24/7 hourly vital charting,
 * life-support device monitoring, clinical scoring (SOFA / APACHE II),
 * emergency resuscitation events, and bed lifecycle integration.
 */
class IcuService
{
    public const STATUS_ACTIVE       = 'Active';
    public const STATUS_STEPPED_DOWN = 'Stepped-Down';
    public const STATUS_DISCHARGED   = 'Discharged';
    public const STATUS_TRANSFERRED  = 'Transferred';
    public const STATUS_DECEASED     = 'Deceased';

    public const VENT_NONE         = 'None';
    public const VENT_INVASIVE     = 'Invasive';
    public const VENT_NON_INVASIVE = 'Non-Invasive';
    public const VENT_WEANING      = 'Weaning';

    protected Database $db;
    protected BedManagementService $bedService;
    protected ChargeCaptureService $chargeService;
    protected NotificationService $notificationService;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->bedService = new BedManagementService();
        $this->chargeService = new ChargeCaptureService();
        $this->notificationService = new NotificationService();
    }

    /**
     * Admit a patient into the ICU.
     */
    public function admitPatientToIcu(
        int $patientId,
        int $bedId,
        int $doctorId,
        ?int $encounterId = null,
        ?int $admissionId = null,
        string $ventilatorStatus = self::VENT_NONE,
        ?int $apache2Initial = null,
        ?int $sofaInitial = null,
        int $userId = 1
    ): array {
        return $this->db->transaction(function () use (
            $patientId, $bedId, $doctorId, $encounterId, $admissionId,
            $ventilatorStatus, $apache2Initial, $sofaInitial, $userId
        ) {
            // 1. Validate bed availability and room
            $bed = $this->db->fetchOne(
                "SELECT b.*, r.room_number, r.room_type, r.daily_rate 
                 FROM beds b 
                 JOIN rooms r ON b.room_id = r.id 
                 WHERE b.id = ? FOR UPDATE",
                [$bedId]
            );
            if (!$bed) {
                throw new Exception("Bed ID {$bedId} not found.");
            }
            if ($bed['status'] !== 'Available') {
                throw new Exception("Bed {$bed['bed_number']} is not available (Current status: {$bed['status']}).");
            }

            // 2. Ensure active clinical encounter exists
            if (!$encounterId) {
                $this->db->execute(
                    "INSERT INTO clinical_encounters 
                     (patient_id, doctor_id, encounter_type, chief_complaint, status, encounter_datetime)
                     VALUES (?, ?, 'Inpatient', 'Emergency ICU Admission', 'In-Progress', NOW())",
                    [$patientId, $doctorId]
                );
                $encounterId = (int)$this->db->lastInsertId();
            }

            // 3. Ensure base hospital admission exists
            if (!$admissionId) {
                $admNum = 'ADM-ICU-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
                $this->db->execute(
                    "INSERT INTO admissions 
                     (admission_number, patient_id, bed_id, doctor_id, admission_type, reason, admission_date, status, admitted_by, created_at)
                     VALUES (?, ?, ?, ?, 'Emergency', 'ICU Critical Care Admission', NOW(), 'Admitted', ?, NOW())",
                    [$admNum, $patientId, $bedId, $doctorId, $userId]
                );
                $admissionId = (int)$this->db->lastInsertId();
            }

            // 4. Mark bed as Occupied
            $this->db->execute("UPDATE beds SET status = 'Occupied' WHERE id = ?", [$bedId]);

            // 5. Generate ICU Admission Record
            $icuAdmNumber = 'ICU-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $this->db->execute(
                "INSERT INTO icu_admissions 
                 (admission_number, patient_id, encounter_id, admission_id, bed_id, assigned_doctor_id, admission_date, ventilator_status, apache2_initial, sofa_initial, status, created_by, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, NOW(), ?, ?, ?, 'Active', ?, NOW())",
                [
                    $icuAdmNumber,
                    $patientId,
                    $encounterId,
                    $admissionId,
                    $bedId,
                    $doctorId,
                    $ventilatorStatus,
                    $apache2Initial,
                    $sofaInitial,
                    $userId
                ]
            );
            $icuAdmissionId = (int)$this->db->lastInsertId();

            // Record initial scores if supplied
            if ($sofaInitial !== null) {
                $this->db->execute(
                    "INSERT INTO icu_scores (icu_admission_id, score_type, score_value, calculated_by, calculated_at, notes)
                     VALUES (?, 'SOFA', ?, ?, NOW(), 'Initial Admission Score')",
                    [$icuAdmissionId, $sofaInitial, $userId]
                );
            }
            if ($apache2Initial !== null) {
                $this->db->execute(
                    "INSERT INTO icu_scores (icu_admission_id, score_type, score_value, calculated_by, calculated_at, notes)
                     VALUES (?, 'APACHE_II', ?, ?, NOW(), 'Initial Admission Score')",
                    [$icuAdmissionId, $apache2Initial, $userId]
                );
            }

            Logger::info("Patient admitted to ICU", [
                'icu_admission_id' => $icuAdmissionId,
                'admission_number' => $icuAdmNumber,
                'patient_id' => $patientId,
                'bed_id' => $bedId
            ]);

            return [
                'icu_admission_id' => $icuAdmissionId,
                'admission_number' => $icuAdmNumber,
                'encounter_id'     => $encounterId,
                'admission_id'     => $admissionId,
                'bed_id'           => $bedId,
                'status'           => self::STATUS_ACTIVE
            ];
        });
    }

    /**
     * Record hourly bedside vital signs, neurological assessments, and fluid balances.
     */
    public function recordHourlyChart(int $icuAdmissionId, array $chartData, int $userId = 1): array
    {
        $icuAdm = $this->db->fetchOne("SELECT * FROM icu_admissions WHERE id = ? AND status = 'Active'", [$icuAdmissionId]);
        if (!$icuAdm) {
            throw new Exception("Active ICU admission #{$icuAdmissionId} not found.");
        }

        $recordedAt = $chartData['recorded_at'] ?? date('Y-m-d H:i:s');
        $temp = isset($chartData['temperature_c']) ? (float)$chartData['temperature_c'] : null;
        $hr   = isset($chartData['heart_rate']) ? (int)$chartData['heart_rate'] : null;
        $sbp  = isset($chartData['systolic_bp']) ? (int)$chartData['systolic_bp'] : null;
        $dbp  = isset($chartData['diastolic_bp']) ? (int)$chartData['diastolic_bp'] : null;

        // Auto-calculate Mean Arterial Pressure (MAP) if SBP & DBP provided: MAP = (2*DBP + SBP) / 3
        $map = isset($chartData['mean_arterial_pressure']) 
            ? (float)$chartData['mean_arterial_pressure'] 
            : (($sbp !== null && $dbp !== null) ? round(((2 * $dbp) + $sbp) / 3.0, 1) : null);

        $rr       = isset($chartData['respiratory_rate']) ? (int)$chartData['respiratory_rate'] : null;
        $spo2     = isset($chartData['spo2']) ? (float)$chartData['spo2'] : null;
        $fio2     = isset($chartData['fio2_percent']) ? (int)$chartData['fio2_percent'] : null;
        $gcsEye   = isset($chartData['gcs_eye']) ? (int)$chartData['gcs_eye'] : null;
        $gcsVerb  = isset($chartData['gcs_verbal']) ? (int)$chartData['gcs_verbal'] : null;
        $gcsMot   = isset($chartData['gcs_motor']) ? (int)$chartData['gcs_motor'] : null;
        $gcsTotal = isset($chartData['gcs_total']) 
            ? (int)$chartData['gcs_total'] 
            : (($gcsEye !== null && $gcsVerb !== null && $gcsMot !== null) ? ($gcsEye + $gcsVerb + $gcsMot) : null);

        $pupils   = $chartData['pupils'] ?? null;
        $ivIn     = (int)($chartData['iv_fluids_ml'] ?? 0);
        $bloodIn  = (int)($chartData['blood_products_ml'] ?? 0);
        $urineOut = (int)($chartData['urine_output_ml'] ?? 0);
        $drainOut = (int)($chartData['drain_output_ml'] ?? 0);
        $glucose  = isset($chartData['blood_glucose_mgdl']) ? (float)$chartData['blood_glucose_mgdl'] : null;
        $notes    = $chartData['clinical_notes'] ?? null;

        $this->db->execute(
            "INSERT INTO icu_hourly_charts 
             (icu_admission_id, recorded_at, recorded_by, temperature_c, heart_rate, systolic_bp, diastolic_bp, 
              mean_arterial_pressure, respiratory_rate, spo2, fio2_percent, gcs_eye, gcs_verbal, gcs_motor, 
              gcs_total, pupils, iv_fluids_ml, blood_products_ml, urine_output_ml, drain_output_ml, 
              blood_glucose_mgdl, clinical_notes, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())",
            [
                $icuAdmissionId, $recordedAt, $userId, $temp, $hr, $sbp, $dbp,
                $map, $rr, $spo2, $fio2, $gcsEye, $gcsVerb, $gcsMot,
                $gcsTotal, $pupils, $ivIn, $bloodIn, $urineOut, $drainOut,
                $glucose, $notes
            ]
        );
        $chartId = (int)$this->db->lastInsertId();

        // Clinical Critical Alerts Detection
        $criticalAlerts = [];
        if ($map !== null && $map < 65.0) {
            $criticalAlerts[] = "Critically low MAP ({$map} mmHg < 65)";
        }
        if ($spo2 !== null && $spo2 < 88.0) {
            $criticalAlerts[] = "Severe Hypoxia (SpO2 {$spo2}% < 88%)";
        }
        if ($hr !== null && ($hr > 150 || $hr < 40)) {
            $criticalAlerts[] = "Hemodynamic Instability (HR {$hr} bpm)";
        }
        if ($gcsTotal !== null && $gcsTotal <= 8) {
            $criticalAlerts[] = "Severe Neurological Depression (GCS {$gcsTotal} <= 8)";
        }

        if (!empty($criticalAlerts)) {
            $alertMsg = "ICU Bed Alert for Admission #{$icuAdm['admission_number']}: " . implode('; ', $criticalAlerts);
            $this->notificationService->notifyCriticalVitalSign(
                (int)($icuAdm['encounter_id'] ?? 0),
                (int)$icuAdm['assigned_doctor_id'],
                'ICU Bedside Vitals',
                'Critical Instability',
                $alertMsg
            );
            Logger::warning("ICU Bedside Critical Threshold Triggered", [
                'icu_admission_id' => $icuAdmissionId,
                'alerts' => $criticalAlerts
            ]);
        }

        return [
            'chart_id'    => $chartId,
            'map'         => $map,
            'gcs_total'   => $gcsTotal,
            'is_critical' => !empty($criticalAlerts),
            'alerts'      => $criticalAlerts
        ];
    }

    /**
     * Attach an ICU life-support device to a patient.
     */
    public function assignDevice(int $icuAdmissionId, int $deviceId, ?string $settings = null, int $userId = 1): array
    {
        return $this->db->transaction(function () use ($icuAdmissionId, $deviceId, $settings, $userId) {
            $icuAdm = $this->db->fetchOne("SELECT * FROM icu_admissions WHERE id = ? AND status = 'Active'", [$icuAdmissionId]);
            if (!$icuAdm) {
                throw new Exception("Active ICU admission #{$icuAdmissionId} not found.");
            }

            $device = $this->db->fetchOne("SELECT * FROM icu_devices WHERE id = ? FOR UPDATE", [$deviceId]);
            if (!$device) {
                throw new Exception("Device #{$deviceId} not found.");
            }
            if ($device['status'] !== 'Available') {
                throw new Exception("Device {$device['device_code']} ({$device['model']}) is not available (Status: {$device['status']}).");
            }

            // 1. Mark device as In-Use
            $this->db->execute("UPDATE icu_devices SET status = 'In-Use', updated_at = NOW() WHERE id = ?", [$deviceId]);

            // 2. Record Assignment
            $this->db->execute(
                "INSERT INTO icu_device_assignments 
                 (icu_admission_id, device_id, assigned_by, assigned_at, status, settings)
                 VALUES (?, ?, ?, NOW(), 'Active', ?)",
                [$icuAdmissionId, $deviceId, $userId, $settings]
            );
            $assignmentId = (int)$this->db->lastInsertId();

            // 3. Update Ventilator Status on ICU admission if ventilator
            if ($device['device_type'] === 'Ventilator') {
                $this->db->execute(
                    "UPDATE icu_admissions SET ventilator_status = 'Invasive', updated_at = NOW() WHERE id = ?",
                    [$icuAdmissionId]
                );
            }

            Logger::info("ICU Device assigned", [
                'icu_admission_id' => $icuAdmissionId,
                'device_code' => $device['device_code'],
                'settings' => $settings
            ]);

            return [
                'assignment_id' => $assignmentId,
                'device_code'   => $device['device_code'],
                'device_type'   => $device['device_type'],
                'model'         => $device['model'],
                'status'        => 'Active'
            ];
        });
    }

    /**
     * Detach an ICU device from a patient.
     */
    public function removeDevice(int $assignmentId, int $userId = 1): bool
    {
        return $this->db->transaction(function () use ($assignmentId, $userId) {
            $assignment = $this->db->fetchOne("SELECT * FROM icu_device_assignments WHERE id = ? AND status = 'Active'", [$assignmentId]);
            if (!$assignment) {
                return false;
            }

            // Mark assignment as Detached
            $this->db->execute(
                "UPDATE icu_device_assignments SET status = 'Detached', removed_at = NOW() WHERE id = ?",
                [$assignmentId]
            );

            // Mark device as Available
            $this->db->execute(
                "UPDATE icu_devices SET status = 'Available', updated_at = NOW() WHERE id = ?",
                [$assignment['device_id']]
            );

            // Check if any active ventilators remain for this admission
            $remainingVents = (int)$this->db->fetchColumn(
                "SELECT COUNT(*) FROM icu_device_assignments ida
                 JOIN icu_devices d ON ida.device_id = d.id
                 WHERE ida.icu_admission_id = ? AND ida.status = 'Active' AND d.device_type = 'Ventilator'",
                [$assignment['icu_admission_id']]
            );
            if ($remainingVents === 0) {
                $this->db->execute(
                    "UPDATE icu_admissions SET ventilator_status = 'None', updated_at = NOW() WHERE id = ?",
                    [$assignment['icu_admission_id']]
                );
            }

            return true;
        });
    }

    /**
     * Calculate and record SOFA (Sequential Organ Failure Assessment) Score.
     * Scale 0-24 based on 6 organ systems.
     */
    public function calculateSofaScore(
        int $icuAdmissionId,
        int $respirationPoints, // 0-4 (PaO2/FiO2 ratio)
        int $coagulationPoints, // 0-4 (Platelets)
        int $liverPoints,       // 0-4 (Bilirubin)
        int $cardioPoints,      // 0-4 (MAP / Vasopressors)
        int $cnsPoints,         // 0-4 (GCS)
        int $renalPoints,       // 0-4 (Creatinine / Urine output)
        int $userId = 1,
        ?string $notes = null
    ): array {
        $total = $respirationPoints + $coagulationPoints + $liverPoints + $cardioPoints + $cnsPoints + $renalPoints;
        
        // Estimated ICU mortality risk correlation
        $mortality = match (true) {
            $total <= 6   => 10.0,
            $total <= 9   => 20.0,
            $total <= 12  => 50.0,
            $total <= 14  => 60.0,
            default       => 85.0
        };

        $params = json_encode([
            'respiration' => $respirationPoints,
            'coagulation' => $coagulationPoints,
            'liver'       => $liverPoints,
            'cardio'      => $cardioPoints,
            'cns'         => $cnsPoints,
            'renal'       => $renalPoints
        ]);

        $interpretation = "Organ Dysfunction Severity Indicator (Historical Cohort Benchmark: ~{$mortality}%. NOT an individual deterministic prognosis).";

        $this->db->execute(
            "INSERT INTO icu_scores (icu_admission_id, score_type, model_version, score_value, mortality_prediction_percent, clinical_interpretation, is_individual_prediction, parameters_json, calculated_by, calculated_at, notes)
             VALUES (?, 'SOFA', 'SOFA-1996-Cohort', ?, ?, ?, 0, ?, ?, NOW(), ?)",
            [$icuAdmissionId, $total, $mortality, $interpretation, $params, $userId, $notes]
        );
        $scoreId = (int)$this->db->lastInsertId();

        return [
            'score_id'                  => $scoreId,
            'score_type'                => 'SOFA',
            'model_version'             => 'SOFA-1996-Cohort',
            'score'                     => $total,
            'mortality'                 => $mortality,
            'clinical_interpretation'   => $interpretation,
            'is_individual_prediction'  => false
        ];
    }

    /**
     * Calculate and record APACHE II Score (Acute Physiology and Chronic Health Evaluation).
     */
    public function calculateApache2Score(
        int $icuAdmissionId,
        int $acutePhysiologyScore, // Sum of 12 physiological variables (0-60)
        int $agePoints,            // Age weighting (0-6)
        int $chronicHealthPoints,  // Severe organ insufficiency or immunocompromise (0-5)
        int $userId = 1,
        ?string $notes = null
    ): array {
        $total = $acutePhysiologyScore + $agePoints + $chronicHealthPoints;

        // Estimated hospital mortality percentage benchmark
        $mortality = match (true) {
            $total <= 4   => 4.0,
            $total <= 9   => 8.0,
            $total <= 14  => 15.0,
            $total <= 19  => 25.0,
            $total <= 24  => 40.0,
            $total <= 29  => 55.0,
            $total <= 34  => 75.0,
            default       => 85.0
        };

        $params = json_encode([
            'acute_physiology_score' => $acutePhysiologyScore,
            'age_points'             => $agePoints,
            'chronic_health_points'  => $chronicHealthPoints
        ]);

        $interpretation = "Acute Physiology Severity Index (Cohort Mortality Benchmark: ~{$mortality}%. Clinical reference only).";

        $this->db->execute(
            "INSERT INTO icu_scores (icu_admission_id, score_type, model_version, score_value, mortality_prediction_percent, clinical_interpretation, is_individual_prediction, parameters_json, calculated_by, calculated_at, notes)
             VALUES (?, 'APACHE_II', 'APACHE-II-1985-Cohort', ?, ?, ?, 0, ?, ?, NOW(), ?)",
            [$icuAdmissionId, $total, $mortality, $interpretation, $params, $userId, $notes]
        );
        $scoreId = (int)$this->db->lastInsertId();

        return [
            'score_id'                  => $scoreId,
            'score_type'                => 'APACHE_II',
            'model_version'             => 'APACHE-II-1985-Cohort',
            'score'                     => $total,
            'mortality'                 => $mortality,
            'clinical_interpretation'   => $interpretation,
            'is_individual_prediction'  => false
        ];
    }

    /**
     * Log a Critical ICU Emergency Event (e.g. Code Blue, Intubation, Cardiac Arrest).
     */
    public function logIcuEvent(
        int $icuAdmissionId,
        string $eventType,
        string $details,
        string $outcome = 'Stabilized',
        int $userId = 1
    ): array {
        $this->db->execute(
            "INSERT INTO icu_events (icu_admission_id, event_type, event_time, recorded_by, details, outcome, created_at)
             VALUES (?, ?, NOW(), ?, ?, ?, NOW())",
            [$icuAdmissionId, $eventType, $userId, $details, $outcome]
        );
        $eventId = (int)$this->db->lastInsertId();

        Logger::warning("ICU Critical Event Logged: {$eventType}", [
            'icu_admission_id' => $icuAdmissionId,
            'outcome' => $outcome
        ]);

        return [
            'event_id'   => $eventId,
            'event_type' => $eventType,
            'outcome'    => $outcome
        ];
    }

    /**
     * Step down patient to general ward or discharge from ICU.
     */
    public function dischargeOrStepDown(
        int $icuAdmissionId,
        string $disposition = 'Ward',
        ?int $newWardBedId = null,
        ?string $summary = null,
        int $userId = 1
    ): array {
        return $this->db->transaction(function () use ($icuAdmissionId, $disposition, $newWardBedId, $summary, $userId) {
            $icuAdm = $this->db->fetchOne("SELECT * FROM icu_admissions WHERE id = ? AND status = 'Active'", [$icuAdmissionId]);
            if (!$icuAdm) {
                throw new Exception("Active ICU admission #{$icuAdmissionId} not found.");
            }

            $currentBedId = (int)$icuAdm['bed_id'];

            // 1. Detach all active devices and return them to Available
            $activeAssignments = $this->db->fetchAll(
                "SELECT id, device_id FROM icu_device_assignments WHERE icu_admission_id = ? AND status = 'Active'",
                [$icuAdmissionId]
            );
            foreach ($activeAssignments as $assign) {
                $this->db->execute("UPDATE icu_device_assignments SET status = 'Detached', removed_at = NOW() WHERE id = ?", [$assign['id']]);
                $this->db->execute("UPDATE icu_devices SET status = 'Available', updated_at = NOW() WHERE id = ?", [$assign['device_id']]);
            }

            // 2. Handle Bed transition
            if ($disposition === 'Ward' && $newWardBedId) {
                // Step-down transfer
                $this->bedService->transferPatient((int)$icuAdm['admission_id'], $newWardBedId, 'ICU Step-down to General Ward', $userId);
                $newStatus = self::STATUS_STEPPED_DOWN;
            } else {
                // Discharge / Free ICU Bed for cleaning
                $this->db->execute("UPDATE beds SET status = 'Cleaning' WHERE id = ?", [$currentBedId]);
                $newStatus = ($disposition === 'Morgue') ? self::STATUS_DECEASED : self::STATUS_DISCHARGED;
            }

            // 3. Update ICU Admission status
            $this->db->execute(
                "UPDATE icu_admissions 
                 SET status = ?, discharge_date = NOW(), discharge_disposition = ?, discharge_summary = ?, updated_at = NOW()
                 WHERE id = ?",
                [$newStatus, $disposition, $summary, $icuAdmissionId]
            );

            // 4. Capture ICU Bed Day Charges automatically
            if ($icuAdm['admission_id']) {
                try {
                    $this->chargeService->captureBedDayCharge((int)$icuAdm['admission_id'], 1, $userId);
                } catch (\Throwable $e) {
                    Logger::warning("Non-blocking charge capture during ICU discharge", ['error' => $e->getMessage()]);
                }
            }

            Logger::info("ICU Admission closed", [
                'icu_admission_id' => $icuAdmissionId,
                'status' => $newStatus,
                'disposition' => $disposition
            ]);

            return [
                'icu_admission_id' => $icuAdmissionId,
                'status'           => $newStatus,
                'disposition'      => $disposition
            ];
        });
    }

    /**
     * Get active ICU dashboard patients.
     */
    public function getActiveIcuPatients(): array
    {
        return $this->db->fetchAll(
            "SELECT ia.*, 
                    p.patient_number, p.first_name, p.last_name, p.gender, p.date_of_birth,
                    b.bed_number, r.room_number, r.room_type,
                    u.first_name AS doctor_first_name, u.last_name AS doctor_last_name,
                    (SELECT heart_rate FROM icu_hourly_charts WHERE icu_admission_id = ia.id ORDER BY recorded_at DESC LIMIT 1) AS latest_hr,
                    (SELECT systolic_bp FROM icu_hourly_charts WHERE icu_admission_id = ia.id ORDER BY recorded_at DESC LIMIT 1) AS latest_sbp,
                    (SELECT diastolic_bp FROM icu_hourly_charts WHERE icu_admission_id = ia.id ORDER BY recorded_at DESC LIMIT 1) AS latest_dbp,
                    (SELECT mean_arterial_pressure FROM icu_hourly_charts WHERE icu_admission_id = ia.id ORDER BY recorded_at DESC LIMIT 1) AS latest_map,
                    (SELECT spo2 FROM icu_hourly_charts WHERE icu_admission_id = ia.id ORDER BY recorded_at DESC LIMIT 1) AS latest_spo2,
                    (SELECT gcs_total FROM icu_hourly_charts WHERE icu_admission_id = ia.id ORDER BY recorded_at DESC LIMIT 1) AS latest_gcs,
                    (SELECT COUNT(*) FROM icu_device_assignments WHERE icu_admission_id = ia.id AND status = 'Active') AS attached_devices_count
             FROM icu_admissions ia
             JOIN patients p ON ia.patient_id = p.id
             JOIN beds b ON ia.bed_id = b.id
             JOIN rooms r ON b.room_id = r.id
             JOIN doctors d ON ia.assigned_doctor_id = d.id
             JOIN users u ON d.user_id = u.id
             WHERE ia.status = 'Active'
             ORDER BY ia.admission_date DESC"
        );
    }

    /**
     * Get complete details and history for an ICU admission.
     */
    public function getIcuAdmissionDetails(int $icuAdmissionId): ?array
    {
        $admission = $this->db->fetchOne(
            "SELECT ia.*, 
                    p.patient_number, p.first_name, p.last_name, p.gender, p.date_of_birth, p.blood_type, p.allergies,
                    b.bed_number, r.room_number, r.room_type,
                    u.first_name AS doctor_first_name, u.last_name AS doctor_last_name
             FROM icu_admissions ia
             JOIN patients p ON ia.patient_id = p.id
             JOIN beds b ON ia.bed_id = b.id
             JOIN rooms r ON b.room_id = r.id
             JOIN doctors d ON ia.assigned_doctor_id = d.id
             JOIN users u ON d.user_id = u.id
             WHERE ia.id = ?",
            [$icuAdmissionId]
        );
        if (!$admission) {
            return null;
        }

        $charts = $this->db->fetchAll(
            "SELECT c.*, u.first_name AS recorded_by_name
             FROM icu_hourly_charts c
             JOIN users u ON c.recorded_by = u.id
             WHERE c.icu_admission_id = ?
             ORDER BY c.recorded_at DESC LIMIT 48",
            [$icuAdmissionId]
        );

        $devices = $this->db->fetchAll(
            "SELECT ida.*, d.device_code, d.device_type, d.model, d.serial_number
             FROM icu_device_assignments ida
             JOIN icu_devices d ON ida.device_id = d.id
             WHERE ida.icu_admission_id = ?
             ORDER BY ida.id DESC",
            [$icuAdmissionId]
        );

        $scores = $this->db->fetchAll(
            "SELECT s.*, u.first_name AS calculated_by_name
             FROM icu_scores s
             JOIN users u ON s.calculated_by = u.id
             WHERE s.icu_admission_id = ?
             ORDER BY s.calculated_at DESC",
            [$icuAdmissionId]
        );

        $events = $this->db->fetchAll(
            "SELECT e.*, u.first_name AS recorded_by_name
             FROM icu_events e
             JOIN users u ON e.recorded_by = u.id
             WHERE e.icu_admission_id = ?
             ORDER BY e.event_time DESC",
            [$icuAdmissionId]
        );

        $carePlans = $this->getCarePlans($icuAdmissionId);

        return [
            'admission'  => $admission,
            'charts'     => $charts,
            'devices'    => $devices,
            'scores'     => $scores,
            'events'     => $events,
            'care_plans' => $carePlans
        ];
    }

    /**
     * Save an ICU Clinical Care Plan.
     */
    public function saveCarePlan(int $icuAdmissionId, array $data, int $userId = 1): array
    {
        $planDate = $data['plan_date'] ?? date('Y-m-d');
        $goals = $data['target_goals'] ?? 'Supportive critical care';
        $ventStrat = $data['ventilation_strategy'] ?? null;
        $sedation = $data['sedation_target'] ?? null;
        $nutrition = $data['nutrition_plan'] ?? null;
        $fluidTarget = $data['fluid_balance_target'] ?? null;
        $weaning = $data['weaning_readiness'] ?? 'Not Ready';
        $codeStatus = $data['code_status'] ?? 'Full Code';

        $this->db->execute(
            "INSERT INTO icu_care_plans 
             (icu_admission_id, plan_date, target_goals, ventilation_strategy, sedation_target, nutrition_plan, fluid_balance_target, weaning_readiness, code_status, reviewed_by, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())",
            [$icuAdmissionId, $planDate, $goals, $ventStrat, $sedation, $nutrition, $fluidTarget, $weaning, $codeStatus, $userId]
        );
        $planId = (int)$this->db->lastInsertId();

        Logger::info("ICU Care Plan saved", [
            'plan_id' => $planId,
            'icu_admission_id' => $icuAdmissionId
        ]);

        return [
            'plan_id' => $planId,
            'plan_date' => $planDate,
            'code_status' => $codeStatus
        ];
    }

    /**
     * Get active/latest care plans for an ICU admission.
     */
    public function getCarePlans(int $icuAdmissionId): array
    {
        return $this->db->fetchAll(
            "SELECT cp.*, u.first_name AS reviewed_by_name
             FROM icu_care_plans cp
             JOIN users u ON cp.reviewed_by = u.id
             WHERE cp.icu_admission_id = ?
             ORDER BY cp.plan_date DESC, cp.id DESC",
            [$icuAdmissionId]
        );
    }

    /**
     * Get available ICU devices.
     */
    public function getAvailableDevices(?string $type = null): array
    {
        if ($type) {
            return $this->db->fetchAll(
                "SELECT * FROM icu_devices WHERE status = 'Available' AND device_type = ? ORDER BY device_code ASC",
                [$type]
            );
        }
        return $this->db->fetchAll("SELECT * FROM icu_devices WHERE status = 'Available' ORDER BY device_type, device_code ASC");
    }
}
