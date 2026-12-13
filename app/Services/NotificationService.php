<?php
namespace App\Services;

use App\Core\Database;
use App\Core\Logger;

/**
 * Clinical & Operational Notification Service.
 * Generates actionable alerts for critical clinical events with built-in deduplication.
 */
class NotificationService
{
    public const TYPE_INFO    = 'Info';
    public const TYPE_WARNING = 'Warning';
    public const TYPE_ALERT   = 'Alert';
    public const TYPE_SUCCESS = 'Success';

    protected Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Send a notification with deduplication prevention.
     */
    public function notifyUser(
        int $userId,
        string $type,
        string $title,
        string $message,
        ?string $linkUrl = null
    ): array {
        // Prevent duplicate notification within 1 hour for the same user, title, and link
        $existing = $this->db->fetchOne(
            "SELECT id FROM notifications 
             WHERE user_id = ? AND title = ? AND link_url <=> ? AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
             LIMIT 1",
            [$userId, $title, $linkUrl]
        );

        if ($existing) {
            return [
                'status' => 'DUPLICATE_SKIPPED',
                'notification_id' => (int)$existing['id']
            ];
        }

        $this->db->execute(
            "INSERT INTO notifications 
             (user_id, title, message, type, link_url, is_read, created_at)
             VALUES (?, ?, ?, ?, ?, 0, NOW())",
            [$userId, $title, $message, $type, $linkUrl]
        );
        $id = (int)$this->db->lastInsertId();

        Logger::info("Notification dispatched", [
            'notification_id' => $id,
            'user_id' => $userId,
            'type' => $type,
            'title' => $title
        ]);

        return [
            'status' => 'SENT',
            'notification_id' => $id
        ];
    }

    /**
     * Alert physician on critical laboratory value.
     */
    public function notifyCriticalLabResult(
        int $requestId,
        int $doctorId,
        string $testName,
        string $value,
        string $flag
    ): array {
        $doctor = $this->db->fetchOne("SELECT user_id FROM doctors WHERE id = ?", [$doctorId]);
        if (!$doctor) {
            return ['status' => 'DOCTOR_NOT_FOUND'];
        }

        $userId = (int)$doctor['user_id'];
        $title = "CRITICAL LAB RESULT: {$testName}";
        $message = "Test '{$testName}' resulted in a critical flag ({$flag}) with value: {$value}. Immediate clinical evaluation required.";
        $link = "/laboratory/{$requestId}";

        return $this->notifyUser($userId, self::TYPE_ALERT, $title, $message, $link);
    }

    /**
     * Alert physician or nurse on critical patient vital signs.
     */
    public function notifyCriticalVitalSign(
        int $encounterId,
        int $doctorId,
        string $vitalName,
        string $value,
        string $dangerNotice
    ): array {
        $doctor = $this->db->fetchOne("SELECT user_id FROM doctors WHERE id = ?", [$doctorId]);
        if (!$doctor) {
            return ['status' => 'DOCTOR_NOT_FOUND'];
        }

        $userId = (int)$doctor['user_id'];
        $title = "CRITICAL VITAL: {$vitalName} ({$value})";
        $message = "Patient vital sign abnormal: {$vitalName} = {$value}. {$dangerNotice}";
        $link = "/encounters/{$encounterId}/workspace";

        return $this->notifyUser($userId, self::TYPE_ALERT, $title, $message, $link);
    }

    /**
     * Notify attending physician upon inpatient admission.
     */
    public function notifyAdmissionEvent(
        int $admissionId,
        int $doctorId,
        string $patientName,
        string $bedNumber
    ): array {
        $doctor = $this->db->fetchOne("SELECT user_id FROM doctors WHERE id = ?", [$doctorId]);
        if (!$doctor) {
            return ['status' => 'DOCTOR_NOT_FOUND'];
        }

        $userId = (int)$doctor['user_id'];
        $title = "Patient Admitted: {$patientName}";
        $message = "Patient {$patientName} has been admitted to Bed #{$bedNumber}. Admission ID #{$admissionId}.";
        $link = "/inpatient/admissions/{$admissionId}";

        return $this->notifyUser($userId, self::TYPE_INFO, $title, $message, $link);
    }

    /**
     * Fetch user's notification feed.
     */
    public function getUserNotifications(int $userId, bool $unreadOnly = false): array
    {
        $sql = "SELECT * FROM notifications WHERE user_id = ?";
        if ($unreadOnly) {
            $sql .= " AND is_read = 0";
        }
        $sql .= " ORDER BY created_at DESC LIMIT 50";

        return $this->db->fetchAll($sql, [$userId]);
    }

    /**
     * Mark notification as read.
     */
    public function markAsRead(int $notificationId, int $userId): bool
    {
        $this->db->execute(
            "UPDATE notifications SET is_read = 1, read_at = NOW() WHERE id = ? AND user_id = ?",
            [$notificationId, $userId]
        );
        return true;
    }

    /**
     * Alert physician and clinical staff on acute transfusion reaction.
     */
    public function notifyTransfusionReaction(
        int $reactionId,
        int $userId,
        int $patientId,
        string $reactionType,
        string $severity
    ): array {
        $title = "TRANSFUSION REACTION ({$severity}): Patient #{$patientId}";
        $message = "Acute adverse transfusion reaction recorded: {$reactionType} (Severity: {$severity}). Immediate clinical intervention required.";
        $link = "/blood-bank/transfusions";

        return $this->notifyUser($userId, self::TYPE_ALERT, $title, $message, $link);
    }
}
