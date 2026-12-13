<?php
namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use Exception;

/**
 * Hospital Accounting & General Ledger Preparation Service.
 * Enforces balanced double-entry bookkeeping (Total Debits == Total Credits).
 */
class AccountingService
{
    protected Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Create a verified Double-Entry Journal Entry.
     * Each line in $lines: ['account_code' => string, 'debit' => float, 'credit' => float, 'description' => string]
     */
    public function createJournalEntry(
        string $referenceType,
        int $referenceId,
        string $description,
        array $lines,
        int $userId = 1
    ): array {
        if (empty($lines)) {
            throw new Exception("Journal entry must contain at least two balancing lines.");
        }

        $totalDebit = 0.0;
        $totalCredit = 0.0;
        $resolvedLines = [];

        foreach ($lines as $line) {
            $code = $line['account_code'];
            $account = $this->db->fetchOne("SELECT id, name FROM accounting_chart WHERE code = ? AND status = 'Active'", [$code]);
            if (!$account) {
                throw new Exception("Accounting account code '{$code}' not found or inactive.");
            }

            $debit = round((float)($line['debit'] ?? 0.0), 2);
            $credit = round((float)($line['credit'] ?? 0.0), 2);

            $totalDebit += $debit;
            $totalCredit += $credit;

            $resolvedLines[] = [
                'account_id' => (int)$account['id'],
                'account_code' => $code,
                'debit' => $debit,
                'credit' => $credit,
                'description' => $line['description'] ?? $description
            ];
        }

        $totalDebit = round($totalDebit, 2);
        $totalCredit = round($totalCredit, 2);

        // Enforce strict double-entry balance
        if (abs($totalDebit - $totalCredit) > 0.001) {
            throw new Exception("Unbalanced Journal Entry! Total Debits ({$totalDebit}) must equal Total Credits ({$totalCredit}).");
        }

        $entryNumber = 'JE-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

        return $this->db->transaction(function () use ($entryNumber, $referenceType, $referenceId, $description, $totalDebit, $totalCredit, $userId, $resolvedLines) {
            // 1. Insert header
            $this->db->execute(
                "INSERT INTO journal_entries 
                 (entry_number, entry_date, reference_type, reference_id, description, total_debit, total_credit, posted_by, created_at)
                 VALUES (?, CURDATE(), ?, ?, ?, ?, ?, ?, NOW())",
                [$entryNumber, $referenceType, $referenceId, $description, $totalDebit, $totalCredit, $userId]
            );
            $entryId = (int)$this->db->lastInsertId();

            // 2. Insert lines
            foreach ($resolvedLines as $rl) {
                $this->db->execute(
                    "INSERT INTO journal_entry_lines 
                     (journal_entry_id, account_id, debit, credit, line_description)
                     VALUES (?, ?, ?, ?, ?)",
                    [$entryId, $rl['account_id'], $rl['debit'], $rl['credit'], $rl['description']]
                );
            }

            Logger::info("Journal Entry posted successfully: {$entryNumber}", [
                'entry_id' => $entryId,
                'total_amount' => $totalDebit,
                'reference' => "{$referenceType}:{$referenceId}"
            ]);

            return [
                'entry_id' => $entryId,
                'entry_number' => $entryNumber,
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'lines_count' => count($resolvedLines)
            ];
        });
    }

    /**
     * Post balanced journal entry upon invoice payment receipt.
     */
    public function postInvoicePayment(int $invoiceId, float $paidAmount, string $paymentMethod = 'Cash', int $userId = 1): array
    {
        $invoice = $this->db->fetchOne("SELECT * FROM invoices WHERE id = ?", [$invoiceId]);
        if (!$invoice) {
            throw new Exception("Invoice {$invoiceId} not found.");
        }

        $items = $this->db->fetchAll("SELECT item_type, SUM(total_price) as total FROM invoice_items WHERE invoice_id = ? GROUP BY item_type", [$invoiceId]);
        
        $lines = [];
        // Debit: Cash or Bank
        $debitAccount = ($paymentMethod === 'Cash' || $paymentMethod === 'Card') ? '1010' : '1020';
        $lines[] = [
            'account_code' => $debitAccount,
            'debit' => $paidAmount,
            'credit' => 0.00,
            'description' => "Payment received for Invoice #{$invoice['invoice_number']} ({$paymentMethod})"
        ];

        // Credit: Distribute across revenue accounts based on invoice items
        $totalItems = (float)array_sum(array_column($items, 'total'));
        $ratio = $totalItems > 0 ? ($paidAmount / $totalItems) : 1.0;

        $creditedSoFar = 0.0;
        foreach ($items as $idx => $item) {
            $accountCode = match ($item['item_type']) {
                'Consultation' => '4010',
                'Lab Test'     => '4020',
                'Medication'   => '4040',
                'Room Charge'  => '4050',
                default        => '4010'
            };

            $portion = round((float)$item['total'] * $ratio, 2);
            // Handle last item rounding difference to guarantee exact balance
            if ($idx === count($items) - 1) {
                $portion = round($paidAmount - $creditedSoFar, 2);
            }
            $creditedSoFar += $portion;

            $lines[] = [
                'account_code' => $accountCode,
                'debit' => 0.00,
                'credit' => $portion,
                'description' => "Revenue: {$item['item_type']} - Invoice #{$invoice['invoice_number']}"
            ];
        }

        // If invoice had no items yet, credit general consultation revenue directly
        if (empty($items)) {
            $lines[] = [
                'account_code' => '4010',
                'debit' => 0.00,
                'credit' => $paidAmount,
                'description' => "General Medical Revenue - Invoice #{$invoice['invoice_number']}"
            ];
        }

        return $this->createJournalEntry(
            'InvoicePayment',
            $invoiceId,
            "Invoice Payment #{$invoice['invoice_number']} via {$paymentMethod}",
            $lines,
            $userId
        );
    }
}
