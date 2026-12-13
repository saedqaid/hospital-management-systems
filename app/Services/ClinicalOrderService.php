<?php
namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use Exception;

/**
 * Unified Clinical Order Architecture (CPOE Engine).
 * Orchestrates orders across Laboratory, Radiology, Medication, Blood,
 * Procedure, Nursing, Diet, and Consultations while preserving specialized schemas.
 */
class ClinicalOrderService
{
    public const TYPE_LABORATORY    = 'LABORATORY';
    public const TYPE_RADIOLOGY      = 'RADIOLOGY';
    public const TYPE_MEDICATION     = 'MEDICATION';
    public const TYPE_BLOOD          = 'BLOOD';
    public const TYPE_PROCEDURE      = 'PROCEDURE';
    public const TYPE_NURSING        = 'NURSING';
    public const TYPE_DIET           = 'DIET';
    public const TYPE_REFERRAL       = 'REFERRAL';
    public const TYPE_CONSULTATION   = 'CONSULTATION';

    public const STATUS_CREATED          = 'Created';
    public const STATUS_ORDERED          = 'Ordered';
    public const STATUS_ACCEPTED         = 'Accepted';
    public const STATUS_IN_PROGRESS      = 'In Progress';
    public const STATUS_COMPLETED        = 'Completed';
    public const STATUS_RESULT_AVAILABLE = 'Result Available';
    public const STATUS_VERIFIED         = 'Verified';
    public const STATUS_CANCELLED        = 'Cancelled';
    public const STATUS_CLOSED           = 'Closed';

    protected Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Create a Laboratory Order anchored to an encounter.
     */
    public function createLabOrder(
        int $encounterId,
        int $patientId,
        int $doctorId,
        int $testId,
        string $priority = 'Routine',
        ?string $clinicalIndications = null
    ): array {
        $test = $this->db->fetchOne("SELECT name FROM laboratory_tests WHERE id = ?", [$testId]);
        if (!$test) {
            throw new Exception("Laboratory test ID {$testId} not found.");
        }

        $orderNumber = 'ORD-LAB-' . strtoupper(bin2hex(random_bytes(4)));

        return $this->db->transaction(function () use ($encounterId, $patientId, $doctorId, $testId, $test, $priority, $clinicalIndications, $orderNumber) {
            // 1. Specialized request in laboratory_requests
            $this->db->execute(
                "INSERT INTO laboratory_requests 
                 (patient_id, encounter_id, doctor_id, test_id, priority, clinical_notes, requested_date, status, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, CURDATE(), 'Pending', NOW())",
                [$patientId, $encounterId, $doctorId, $testId, $priority, $clinicalIndications]
            );
            $labReqId = (int)$this->db->lastInsertId();

            // 2. Core Clinical Order registry
            $this->db->execute(
                "INSERT INTO clinical_orders 
                 (order_number, encounter_id, patient_id, doctor_id, order_type, order_title, priority, status, specific_order_id, clinical_indications)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $orderNumber,
                    $encounterId,
                    $patientId,
                    $doctorId,
                    self::TYPE_LABORATORY,
                    "Lab: " . $test['name'],
                    $priority,
                    self::STATUS_ORDERED,
                    $labReqId,
                    $clinicalIndications
                ]
            );
            $orderId = (int)$this->db->lastInsertId();

            // Link specialized record back to clinical_orders (bidirectional lineage)
            $this->db->execute(
                "UPDATE laboratory_requests SET clinical_order_id = ? WHERE id = ?",
                [$orderId, $labReqId]
            );

            Logger::info("Clinical Lab Order created: {$orderNumber}", [
                'order_id' => $orderId,
                'encounter_id' => $encounterId,
                'test_id' => $testId
            ]);

            return [
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'specific_id' => $labReqId,
                'type' => self::TYPE_LABORATORY,
                'title' => $test['name'],
                'status' => self::STATUS_ORDERED
            ];
        });
    }

    /**
     * Create a Radiology Order anchored to an encounter.
     */
    public function createRadiologyOrder(
        int $encounterId,
        int $patientId,
        int $doctorId,
        int $testId,
        string $priority = 'Routine',
        ?string $clinicalIndications = null
    ): array {
        $test = $this->db->fetchOne("SELECT name, modality FROM radiology_tests WHERE id = ?", [$testId]);
        if (!$test) {
            throw new Exception("Radiology test ID {$testId} not found.");
        }

        $orderNumber = 'ORD-RAD-' . strtoupper(bin2hex(random_bytes(4)));

        return $this->db->transaction(function () use ($encounterId, $patientId, $doctorId, $testId, $test, $priority, $clinicalIndications, $orderNumber) {
            // 1. Specialized request in radiology_requests
            $this->db->execute(
                "INSERT INTO radiology_requests 
                 (patient_id, encounter_id, doctor_id, test_id, priority, clinical_indication, requested_date, status, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, CURDATE(), 'Ordered', NOW())",
                [$patientId, $encounterId, $doctorId, $testId, $priority, $clinicalIndications]
            );
            $radReqId = (int)$this->db->lastInsertId();

            // 2. Core Clinical Order registry
            $this->db->execute(
                "INSERT INTO clinical_orders 
                 (order_number, encounter_id, patient_id, doctor_id, order_type, order_title, priority, status, specific_order_id, clinical_indications)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $orderNumber,
                    $encounterId,
                    $patientId,
                    $doctorId,
                    self::TYPE_RADIOLOGY,
                    "Rad [{$test['modality']}]: " . $test['name'],
                    $priority,
                    self::STATUS_ORDERED,
                    $radReqId,
                    $clinicalIndications
                ]
            );
            $orderId = (int)$this->db->lastInsertId();

            // Link specialized record back to clinical_orders (bidirectional lineage)
            $this->db->execute(
                "UPDATE radiology_requests SET clinical_order_id = ? WHERE id = ?",
                [$orderId, $radReqId]
            );

            Logger::info("Clinical Radiology Order created: {$orderNumber}", [
                'order_id' => $orderId,
                'encounter_id' => $encounterId,
                'test_id' => $testId
            ]);

            return [
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'specific_id' => $radReqId,
                'type' => self::TYPE_RADIOLOGY,
                'title' => $test['name'],
                'status' => self::STATUS_ORDERED
            ];
        });
    }

    /**
     * Create a Medication Order (Prescription) anchored to an encounter.
     * Items structure: [['medicine_id' => int, 'dosage' => string, 'frequency' => string, 'duration' => string, 'quantity' => int, 'instructions' => string]]
     */
    public function createMedicationOrder(
        int $encounterId,
        int $patientId,
        int $doctorId,
        array $items,
        ?string $clinicalNotes = null
    ): array {
        if (empty($items)) {
            throw new Exception("Medication order must contain at least one prescription item.");
        }

        $orderNumber = 'ORD-MED-' . strtoupper(bin2hex(random_bytes(4)));

        return $this->db->transaction(function () use ($encounterId, $patientId, $doctorId, $items, $clinicalNotes, $orderNumber) {
            // 1. Specialized prescription header
            $this->db->execute(
                "INSERT INTO prescriptions 
                 (patient_id, encounter_id, doctor_id, diagnosis, notes, issued_date, status, created_at)
                 VALUES (?, ?, ?, ?, ?, CURDATE(), 'Active', NOW())",
                [$patientId, $encounterId, $doctorId, $clinicalNotes ?? 'Clinical Encounter Order', $clinicalNotes]
            );
            $prescriptionId = (int)$this->db->lastInsertId();

            $medNames = [];
            foreach ($items as $it) {
                $med = $this->db->fetchOne("SELECT brand_name, generic_name FROM medicines WHERE id = ?", [$it['medicine_id']]);
                $medNames[] = $med ? ($med['brand_name'] ?: $med['generic_name']) : 'Medication';

                $durationDays = isset($it['duration_days']) ? (int)$it['duration_days'] : (int)filter_var($it['duration'] ?? 7, FILTER_SANITIZE_NUMBER_INT);
                $durationDays = $durationDays > 0 ? $durationDays : 7;

                $this->db->execute(
                    "INSERT INTO prescription_items
                     (prescription_id, medicine_id, dosage, frequency, duration_days, quantity, instructions)
                     VALUES (?, ?, ?, ?, ?, ?, ?)",
                    [
                        $prescriptionId,
                        $it['medicine_id'],
                        $it['dosage'] ?? '1 dose',
                        $it['frequency'] ?? 'Daily',
                        $durationDays,
                        $it['quantity'] ?? 1,
                        $it['instructions'] ?? null
                    ]
                );
            }

            // 2. Core Clinical Order registry
            $title = "Rx: " . implode(', ', array_slice($medNames, 0, 3)) . (count($medNames) > 3 ? '...' : '');
            $this->db->execute(
                "INSERT INTO clinical_orders 
                 (order_number, encounter_id, patient_id, doctor_id, order_type, order_title, priority, status, specific_order_id, clinical_indications)
                 VALUES (?, ?, ?, ?, ?, ?, 'Routine', ?, ?, ?)",
                [
                    $orderNumber,
                    $encounterId,
                    $patientId,
                    $doctorId,
                    self::TYPE_MEDICATION,
                    $title,
                    self::STATUS_ORDERED,
                    $prescriptionId,
                    $clinicalNotes
                ]
            );
            $orderId = (int)$this->db->lastInsertId();

            // Link specialized record back to clinical_orders (bidirectional lineage)
            $this->db->execute(
                "UPDATE prescriptions SET clinical_order_id = ? WHERE id = ?",
                [$orderId, $prescriptionId]
            );

            Logger::info("Clinical Medication Order created: {$orderNumber}", [
                'order_id' => $orderId,
                'encounter_id' => $encounterId,
                'items_count' => count($items)
            ]);

            return [
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'specific_id' => $prescriptionId,
                'type' => self::TYPE_MEDICATION,
                'title' => $title,
                'status' => self::STATUS_ORDERED
            ];
        });
    }

    /**
     * Create a Blood Product Order anchored to an encounter.
     */
    public function createBloodOrder(
        int $encounterId,
        int $patientId,
        int $doctorId,
        string $componentType,
        int $unitsCount = 1,
        string $priority = 'Routine',
        ?string $clinicalIndications = null
    ): array {
        $title = "Blood Product: {$unitsCount}x {$componentType}";
        return $this->createGenericOrder(
            $encounterId,
            $patientId,
            $doctorId,
            self::TYPE_BLOOD,
            $title,
            $priority,
            $clinicalIndications
        );
    }

    /**
     * Create Generic Clinical Orders (Blood, Procedure, Nursing, Diet, Referral, Consultation).
     */
    public function createGenericOrder(
        int $encounterId,
        int $patientId,
        int $doctorId,
        string $orderType,
        string $orderTitle,
        string $priority = 'Routine',
        ?string $clinicalIndications = null
    ): array {
        $allowed = [
            self::TYPE_BLOOD, self::TYPE_PROCEDURE, self::TYPE_NURSING,
            self::TYPE_DIET, self::TYPE_REFERRAL, self::TYPE_CONSULTATION
        ];
        if (!in_array($orderType, $allowed, true)) {
            throw new Exception("Invalid generic order type: {$orderType}");
        }

        $prefix = match ($orderType) {
            self::TYPE_BLOOD        => 'ORD-BLD-',
            self::TYPE_PROCEDURE    => 'ORD-PRC-',
            self::TYPE_NURSING      => 'ORD-NUR-',
            self::TYPE_DIET         => 'ORD-DIT-',
            self::TYPE_REFERRAL     => 'ORD-REF-',
            self::TYPE_CONSULTATION => 'ORD-CON-',
            default                 => 'ORD-GEN-'
        };
        $orderNumber = $prefix . strtoupper(bin2hex(random_bytes(4)));

        $this->db->execute(
            "INSERT INTO clinical_orders 
             (order_number, encounter_id, patient_id, doctor_id, order_type, order_title, priority, status, clinical_indications)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $orderNumber,
                $encounterId,
                $patientId,
                $doctorId,
                $orderType,
                $orderTitle,
                $priority,
                self::STATUS_ORDERED,
                $clinicalIndications
            ]
        );
        $orderId = (int)$this->db->lastInsertId();

        return [
            'order_id' => $orderId,
            'order_number' => $orderNumber,
            'type' => $orderType,
            'title' => $orderTitle,
            'status' => self::STATUS_ORDERED
        ];
    }

    /**
     * Synchronize and update status across Clinical Order and specialized table.
     */
    public function updateOrderStatus(int $orderId, string $newStatus, ?string $notes = null): bool
    {
        $order = $this->db->fetchOne("SELECT * FROM clinical_orders WHERE id = ?", [$orderId]);
        if (!$order) {
            return false;
        }

        $this->db->transaction(function () use ($order, $newStatus, $notes) {
            $completedAt = in_array($newStatus, [self::STATUS_COMPLETED, self::STATUS_VERIFIED, self::STATUS_CLOSED], true)
                ? date('Y-m-d H:i:s')
                : null;

            $this->db->execute(
                "UPDATE clinical_orders 
                 SET status = ?, completed_at = COALESCE(completed_at, ?)
                 WHERE id = ?",
                [$newStatus, $completedAt, $order['id']]
            );

            // Synchronize with specialized tables
            if ($order['specific_order_id']) {
                if ($order['order_type'] === self::TYPE_LABORATORY) {
                    $labStatus = match ($newStatus) {
                        self::STATUS_ACCEPTED, self::STATUS_IN_PROGRESS => 'Processing',
                        self::STATUS_RESULT_AVAILABLE, self::STATUS_COMPLETED => 'Completed',
                        self::STATUS_VERIFIED => 'Verified',
                        self::STATUS_CANCELLED => 'Cancelled',
                        default => 'Processing'
                    };
                    $this->db->execute(
                        "UPDATE laboratory_requests SET status = ? WHERE id = ?",
                        [$labStatus, $order['specific_order_id']]
                    );
                } elseif ($order['order_type'] === self::TYPE_RADIOLOGY) {
                    $radStatus = match ($newStatus) {
                        self::STATUS_IN_PROGRESS => 'Scheduled',
                        self::STATUS_COMPLETED => 'Performed',
                        self::STATUS_RESULT_AVAILABLE => 'Reported',
                        self::STATUS_VERIFIED => 'Verified',
                        self::STATUS_CANCELLED => 'Cancelled',
                        default => 'Scheduled'
                    };
                    $this->db->execute(
                        "UPDATE radiology_requests SET status = ? WHERE id = ?",
                        [$radStatus, $order['specific_order_id']]
                    );
                } elseif ($order['order_type'] === self::TYPE_MEDICATION) {
                    if ($newStatus === self::STATUS_COMPLETED || $newStatus === self::STATUS_VERIFIED) {
                        $this->db->execute(
                            "UPDATE prescriptions SET status = 'Fulfilled' WHERE id = ?",
                            [$order['specific_order_id']]
                        );
                    } elseif ($newStatus === self::STATUS_CANCELLED) {
                        $this->db->execute(
                            "UPDATE prescriptions SET status = 'Cancelled' WHERE id = ?",
                            [$order['specific_order_id']]
                        );
                    }
                }
            }
        });

        return true;
    }

    /**
     * Get all active and completed orders for an encounter.
     */
    public function getEncounterOrders(int $encounterId): array
    {
        return $this->db->fetchAll(
            "SELECT co.*, u.first_name AS doctor_first_name, u.last_name AS doctor_last_name
             FROM clinical_orders co
             JOIN doctors d ON co.doctor_id = d.id
             JOIN users u ON d.user_id = u.id
             WHERE co.encounter_id = ?
             ORDER BY co.id DESC",
            [$encounterId]
        );
    }
}
