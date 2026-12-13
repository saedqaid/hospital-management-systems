<?php
namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use Exception;

/**
 * Bed & ADT Management Service.
 * Enforces atomic bed state transitions, prevents double-assignments,
 * and maintains complete transfer audit trails.
 */
class BedManagementService
{
    protected Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Admit a patient and occupy a bed within an atomic transaction.
     */
    public function admitPatient(
        int $patientId,
        int $doctorId,
        int $bedId,
        string $admissionType = 'Elective',
        ?string $reason = null,
        int $userId = 1
    ): array {
        return $this->db->transaction(function () use ($patientId, $doctorId, $bedId, $admissionType, $reason, $userId) {
            // 1. Lock and verify bed availability
            $bed = $this->db->fetchOne("SELECT * FROM beds WHERE id = ? FOR UPDATE", [$bedId]);
            if (!$bed) {
                throw new Exception("Bed ID {$bedId} does not exist.");
            }
            if ($bed['status'] !== 'Available') {
                throw new Exception("Bed #{$bed['bed_number']} is not available (Current Status: {$bed['status']}).");
            }

            // 2. Verify patient does not already have an active admission
            $active = $this->db->fetchOne(
                "SELECT id, admission_number FROM admissions WHERE patient_id = ? AND status = 'Admitted' LIMIT 1",
                [$patientId]
            );
            if ($active) {
                throw new Exception("Patient already has an active admission (#{$active['admission_number']}).");
            }

            // 3. Create admission record
            $admissionNumber = 'ADM-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $this->db->execute(
                "INSERT INTO admissions 
                 (admission_number, patient_id, doctor_id, bed_id, admission_type, admission_date, reason, status, created_at)
                 VALUES (?, ?, ?, ?, ?, NOW(), ?, 'Admitted', NOW())",
                [$admissionNumber, $patientId, $doctorId, $bedId, $admissionType, $reason]
            );
            $admissionId = (int)$this->db->lastInsertId();

            // 4. Update bed state to Occupied
            $this->db->execute("UPDATE beds SET status = 'Occupied' WHERE id = ?", [$bedId]);

            Logger::info("Patient admitted to bed successfully", [
                'admission_id' => $admissionId,
                'admission_number' => $admissionNumber,
                'bed_id' => $bedId,
                'patient_id' => $patientId
            ]);

            return [
                'admission_id' => $admissionId,
                'admission_number' => $admissionNumber,
                'bed_id' => $bedId,
                'bed_number' => $bed['bed_number'],
                'status' => 'Admitted'
            ];
        });
    }

    /**
     * Transfer an admitted patient to a new bed with full transfer audit trail.
     */
    public function transferPatient(int $admissionId, int $newBedId, string $reason, int $userId = 1): array
    {
        return $this->db->transaction(function () use ($admissionId, $newBedId, $reason, $userId) {
            // 1. Verify active admission
            $admission = $this->db->fetchOne("SELECT * FROM admissions WHERE id = ? FOR UPDATE", [$admissionId]);
            if (!$admission) {
                throw new Exception("Admission ID {$admissionId} not found.");
            }
            if ($admission['status'] !== 'Admitted') {
                throw new Exception("Cannot transfer patient: Admission is not active (Status: {$admission['status']}).");
            }

            $oldBedId = (int)$admission['bed_id'];
            if ($oldBedId === $newBedId) {
                throw new Exception("Target bed is the same as current bed.");
            }

            // 2. Lock and verify target bed
            $targetBed = $this->db->fetchOne("SELECT * FROM beds WHERE id = ? FOR UPDATE", [$newBedId]);
            if (!$targetBed) {
                throw new Exception("Target Bed ID {$newBedId} does not exist.");
            }
            if ($targetBed['status'] !== 'Available') {
                throw new Exception("Target Bed #{$targetBed['bed_number']} is not available (Current Status: {$targetBed['status']}).");
            }

            // 3. Record transfer in bed_transfers history table
            $this->db->execute(
                "INSERT INTO bed_transfers 
                 (admission_id, from_bed_id, to_bed_id, transferred_by, reason, transferred_at)
                 VALUES (?, ?, ?, ?, ?, NOW())",
                [$admissionId, $oldBedId, $newBedId, $userId, $reason]
            );
            $transferId = (int)$this->db->lastInsertId();

            // 4. Update old bed status to Cleaning
            $this->db->execute("UPDATE beds SET status = 'Cleaning' WHERE id = ?", [$oldBedId]);

            // 5. Update target bed status to Occupied
            $this->db->execute("UPDATE beds SET status = 'Occupied' WHERE id = ?", [$newBedId]);

            // 6. Update admission record to point to new bed
            $this->db->execute("UPDATE admissions SET bed_id = ? WHERE id = ?", [$newBedId, $admissionId]);

            Logger::info("Patient transferred between beds", [
                'transfer_id' => $transferId,
                'admission_id' => $admissionId,
                'from_bed_id' => $oldBedId,
                'to_bed_id' => $newBedId
            ]);

            return [
                'transfer_id' => $transferId,
                'admission_id' => $admissionId,
                'from_bed_id' => $oldBedId,
                'to_bed_id' => $newBedId,
                'new_bed_number' => $targetBed['bed_number']
            ];
        });
    }

    /**
     * Discharge a patient and mark bed for sanitization (Cleaning).
     */
    public function dischargePatient(
        int $admissionId,
        string $dischargeCondition = 'Recovered',
        ?string $dischargeNotes = null,
        int $userId = 1
    ): array {
        return $this->db->transaction(function () use ($admissionId, $dischargeCondition, $dischargeNotes, $userId) {
            $admission = $this->db->fetchOne("SELECT * FROM admissions WHERE id = ? FOR UPDATE", [$admissionId]);
            if (!$admission) {
                throw new Exception("Admission ID {$admissionId} not found.");
            }
            if ($admission['status'] !== 'Admitted') {
                throw new Exception("Cannot discharge: Admission is not active (Status: {$admission['status']}).");
            }

            // 1. Update admission record
            $this->db->execute(
                "UPDATE admissions 
                 SET status = 'Discharged', discharge_date = NOW(), discharge_condition = ?, discharge_summary = ?, discharged_by = ?
                 WHERE id = ?",
                [$dischargeCondition, $dischargeNotes, $userId, $admissionId]
            );

            // 2. Free bed and set to Cleaning state
            $bedId = (int)$admission['bed_id'];
            $this->db->execute("UPDATE beds SET status = 'Cleaning' WHERE id = ?", [$bedId]);

            Logger::info("Patient discharged from admission", [
                'admission_id' => $admissionId,
                'condition' => $dischargeCondition,
                'bed_id' => $bedId
            ]);

            return [
                'admission_id' => $admissionId,
                'discharge_condition' => $dischargeCondition,
                'bed_id' => $bedId,
                'bed_status' => 'Cleaning'
            ];
        });
    }

    /**
     * Mark a cleaned bed as Available for new admissions.
     */
    public function markBedCleaned(int $bedId): bool
    {
        $bed = $this->db->fetchOne("SELECT id, status FROM beds WHERE id = ?", [$bedId]);
        if (!$bed || $bed['status'] !== 'Cleaning') {
            return false;
        }

        $this->db->execute("UPDATE beds SET status = 'Available' WHERE id = ?", [$bedId]);
        Logger::info("Bed sanitized and made available", ['bed_id' => $bedId]);
        return true;
    }
}
