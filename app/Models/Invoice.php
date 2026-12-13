<?php

namespace App\Models;

use App\Core\Model;

class Invoice extends Model
{
    protected string $table = 'invoices';

    /**
     * Generate a unique invoice number like INV-YYYY-000001.
     *
     * @return string
     */
    public function generateInvoiceNumber(): string
    {
        $year = date('Y');
        $prefix = "INV-{$year}-";

        $sql = "SELECT `invoice_number` FROM `{$this->table}` 
                WHERE `invoice_number` LIKE ? 
                ORDER BY `id` DESC LIMIT 1";

        $lastInvoice = $this->queryOne($sql, ["{$prefix}%"]);

        if ($lastInvoice) {
            $numPart = (int)substr($lastInvoice['invoice_number'], strlen($prefix));
            $nextNum = $numPart + 1;
        } else {
            $nextNum = 1;
        }

        return $prefix . str_pad((string)$nextNum, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Find a single invoice by ID with all patient, doctor, creator details, and line items.
     *
     * @param int $id
     * @return array|null
     */
    public function findWithDetails(int $id): ?array
    {
        $sql = "SELECT 
                    i.*,
                    p.patient_number,
                    p.first_name AS patient_first_name,
                    p.last_name AS patient_last_name,
                    p.national_id AS patient_national_id,
                    p.phone AS patient_phone,
                    p.email AS patient_email,
                    p.address AS patient_address,
                    p.insurance_provider,
                    p.insurance_number,
                    app.appointment_date,
                    app.appointment_time,
                    cu.first_name AS created_by_first_name,
                    cu.last_name AS created_by_last_name
                FROM `{$this->table}` i
                JOIN `patients` p ON i.patient_id = p.id
                LEFT JOIN `appointments` app ON i.appointment_id = app.id
                LEFT JOIN `users` cu ON i.created_by = cu.id
                WHERE i.id = ? 
                LIMIT 1";

        $invoice = $this->queryOne($sql, [$id]);

        if (!$invoice) {
            return null;
        }

        // Fetch invoice line items
        $itemsSql = "SELECT * FROM `invoice_items` WHERE `invoice_id` = ? ORDER BY `id` ASC";
        $invoice['items'] = $this->db->fetchAll($itemsSql, [$id]);

        return $invoice;
    }

    /**
     * Get list of invoices with details and filters.
     *
     * @param array $filters
     * @return array
     */
    public function getAllWithDetails(array $filters = []): array
    {
        $sql = "SELECT 
                    i.*,
                    p.patient_number,
                    p.first_name AS patient_first_name,
                    p.last_name AS patient_last_name,
                    p.phone AS patient_phone,
                    cu.first_name AS created_by_first_name,
                    cu.last_name AS created_by_last_name
                FROM `{$this->table}` i
                JOIN `patients` p ON i.patient_id = p.id
                LEFT JOIN `users` cu ON i.created_by = cu.id";

        $conditions = [];
        $params = [];

        if (!empty($filters['status'])) {
            $conditions[] = "i.payment_status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['search'])) {
            $conditions[] = "(i.invoice_number LIKE ? OR p.patient_number LIKE ? OR p.first_name LIKE ? OR p.last_name LIKE ?)";
            $kw = "%{$filters['search']}%";
            $params[] = $kw;
            $params[] = $kw;
            $params[] = $kw;
            $params[] = $kw;
        }

        if (!empty($filters['patient_id'])) {
            $conditions[] = "i.patient_id = ?";
            $params[] = (int)$filters['patient_id'];
        }

        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(" AND ", $conditions);
        }

        $sql .= " ORDER BY i.id DESC";

        return $this->query($sql, $params);
    }

    /**
     * Create an invoice with its line items inside a database transaction.
     *
     * @param array $invoiceData
     * @param array $items
     * @return int Invoice ID
     * @throws \Exception
     */
    public function createWithItems(array $invoiceData, array $items): int
    {
        $this->db->beginTransaction();

        try {
            // Insert Invoice header
            $invoiceId = $this->create($invoiceData);

            // Insert line items
            $itemSql = "INSERT INTO `invoice_items` 
                        (`invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `total_price`) 
                        VALUES (?, ?, ?, ?, ?, ?)";

            foreach ($items as $item) {
                $qty = max(1, (int)($item['quantity'] ?? 1));
                $unitPrice = (float)($item['unit_price'] ?? 0);
                $totalPrice = $qty * $unitPrice;

                $this->db->execute($itemSql, [
                    $invoiceId,
                    $item['item_type'] ?? 'Other',
                    $item['description'],
                    $qty,
                    $unitPrice,
                    $totalPrice,
                ]);
            }

            $this->db->commit();
            return $invoiceId;
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Mark an invoice as paid (or partially paid).
     *
     * @param int $id
     * @param float $amountPaid
     * @param string $paymentMethod
     * @param string|null $paidDate
     * @return bool
     */
    public function markPaid(int $id, float $amountPaid, string $paymentMethod, ?string $paidDate = null): bool
    {
        $invoice = $this->findById($id);
        if (!$invoice) {
            return false;
        }

        $totalAmount = (float)$invoice['total_amount'];
        $newAmountPaid = (float)$invoice['amount_paid'] + $amountPaid;

        if ($newAmountPaid >= $totalAmount) {
            $status = 'Paid';
        } elseif ($newAmountPaid > 0) {
            $status = 'Partial';
        } else {
            $status = 'Unpaid';
        }

        $sql = "UPDATE `{$this->table}` 
                SET `amount_paid` = ?, 
                    `payment_status` = ?, 
                    `payment_method` = ?, 
                    `paid_date` = ? 
                WHERE `id` = ?";

        return $this->db->execute($sql, [
            $newAmountPaid,
            $status,
            $paymentMethod,
            $paidDate ?: date('Y-m-d'),
            $id,
        ]);
    }

    /**
     * Get financial statistics for billing summary.
     *
     * @return array
     */
    public function getFinancialSummary(): array
    {
        $sql = "SELECT 
                    COUNT(*) as total_count,
                    COALESCE(SUM(`total_amount`), 0) as total_invoiced,
                    COALESCE(SUM(`amount_paid`), 0) as total_collected,
                    COALESCE(SUM(`total_amount` - `amount_paid`), 0) as total_outstanding,
                    SUM(CASE WHEN `payment_status` = 'Paid' THEN 1 ELSE 0 END) as paid_count,
                    SUM(CASE WHEN `payment_status` = 'Unpaid' THEN 1 ELSE 0 END) as unpaid_count,
                    SUM(CASE WHEN `payment_status` = 'Partial' THEN 1 ELSE 0 END) as partial_count
                FROM `{$this->table}`";

        $row = $this->queryOne($sql);
        return [
            'total_count'       => (int)($row['total_count'] ?? 0),
            'total_invoiced'    => (float)($row['total_invoiced'] ?? 0),
            'total_collected'   => (float)($row['total_collected'] ?? 0),
            'total_outstanding' => max(0, (float)($row['total_outstanding'] ?? 0)),
            'paid_count'        => (int)($row['paid_count'] ?? 0),
            'unpaid_count'      => (int)($row['unpaid_count'] ?? 0),
            'partial_count'     => (int)($row['partial_count'] ?? 0),
        ];
    }
}
