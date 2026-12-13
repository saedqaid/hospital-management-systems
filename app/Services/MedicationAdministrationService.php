<?php
namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use Exception;

/**
 * Medication Administration Record (MAR) Service.
 * Manages inpatient nursing medication schedules, dose administrations, and omissions.
 */
class MedicationAdministrationService
{
    protected Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Schedule medication doses for an admitted patient.
     * $scheduledTimes: array of DATETIME strings (e.g. ['2026-09-22 08:00:00', '2026-09-22 20:00:00'])
     */
    public function scheduleDoses(
        int $admissionId,
        int $patientId,
        ?int $prescriptionItemId,
        int $medicineId,
        string $dose,
        string $route,
        array $scheduledTimes
    ): array {
        if (empty($scheduledTimes)) {
            throw new Exception("Must provide at least one scheduled administration time.");
        }

        $createdIds = [];
        $this->db->transaction(function () use ($admissionId, $patientId, $prescriptionItemId, $medicineId, $dose, $route, $scheduledTimes, &$createdIds) {
            foreach ($scheduledTimes as $time) {
                $this->db->execute(
                    "INSERT INTO medication_administrations 
                     (patient_id, admission_id, prescription_item_id, medicine_id, dose_given, route, scheduled_time, status, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 'Scheduled', NOW())",
                    [$patientId, $admissionId, $prescriptionItemId, $medicineId, $dose, $route, $time]
                );
                $createdIds[] = (int)$this->db->lastInsertId();
            }
        });

        Logger::info("Scheduled MAR doses for admission {$admissionId}", [
            'count' => count($createdIds),
            'medicine_id' => $medicineId
        ]);

        return [
            'admission_id' => $admissionId,
            'scheduled_count' => count($createdIds),
            'administration_ids' => $createdIds
        ];
    }

    /**
     * Nurse documents dose administration (Given).
     */
    public function administerDose(int $administrationId, int $nurseUserId, ?string $notes = null): array
    {
        $admin = $this->db->fetchOne("SELECT * FROM medication_administrations WHERE id = ?", [$administrationId]);
        if (!$admin) {
            throw new Exception("MAR Record ID {$administrationId} not found.");
        }
        if ($admin['status'] === 'Given') {
            throw new Exception("Dose has already been administered.");
        }

        $this->db->execute(
            "UPDATE medication_administrations 
             SET status = 'Given', administered_at = NOW(), administered_by = ?, notes = COALESCE(?, notes)
             WHERE id = ?",
            [$nurseUserId, $notes, $administrationId]
        );

        Logger::info("Medication dose administered", [
            'administration_id' => $administrationId,
            'nurse_id' => $nurseUserId
        ]);

        return [
            'administration_id' => $administrationId,
            'status' => 'Given',
            'administered_at' => date('Y-m-d H:i:s'),
            'administered_by' => $nurseUserId
        ];
    }

    /**
     * Nurse documents dose omission (Missed, Refused, Withheld).
     */
    public function recordOmission(int $administrationId, int $nurseUserId, string $status, string $reason): array
    {
        $allowed = ['Missed', 'Refused', 'Withheld'];
        if (!in_array($status, $allowed, true)) {
            throw new Exception("Invalid omission status. Allowed: " . implode(', ', $allowed));
        }

        $admin = $this->db->fetchOne("SELECT * FROM medication_administrations WHERE id = ?", [$administrationId]);
        if (!$admin) {
            throw new Exception("MAR Record ID {$administrationId} not found.");
        }

        $this->db->execute(
            "UPDATE medication_administrations 
             SET status = ?, administered_at = NOW(), administered_by = ?, reason_if_not_given = ?
             WHERE id = ?",
            [$status, $nurseUserId, $reason, $administrationId]
        );

        Logger::info("Medication dose omission recorded", [
            'administration_id' => $administrationId,
            'status' => $status,
            'reason' => $reason
        ]);

        return [
            'administration_id' => $administrationId,
            'status' => $status,
            'reason' => $reason
        ];
    }

    /**
     * Fetch the 24-hour MAR timeline for an admitted patient.
     */
    public function getAdmissionMAR(int $admissionId): array
    {
        return $this->db->fetchAll(
            "SELECT ma.*, m.brand_name AS medicine_name, u.first_name AS nurse_first_name, u.last_name AS nurse_last_name
             FROM medication_administrations ma
             JOIN medicines m ON ma.medicine_id = m.id
             LEFT JOIN users u ON ma.administered_by = u.id
             WHERE ma.admission_id = ?
             ORDER BY ma.scheduled_time ASC",
            [$admissionId]
        );
    }
}
