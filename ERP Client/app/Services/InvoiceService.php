<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\AuditLogger;
use App\Core\Auth;
use App\Core\Database;
use App\Support\Money;
use RuntimeException;

final class InvoiceService
{
    /**
     * Exact backend line-item & GST calculation for Quotations, Invoices, and Purchases.
     * Supports intra-state (CGST + SGST) and inter-state (IGST) tax rules.
     */
    public static function calculateLines(int $companyId, array $rawItems, float|string $docDiscount = 0, bool $isInterstate = false): array
    {
        $items = [];
        $subtotal = '0.00';
        $lineDiscountSum = '0.00';

        // Pre-pass to compute gross subtotal
        $parsed = [];
        foreach ($rawItems as $idx => $row) {
            $desc = trim((string) ($row['description'] ?? ''));
            $qty = Money::norm($row['quantity'] ?? 0, 4);
            $price = Money::norm($row['unit_price'] ?? 0, 2);
            if ($desc === '' || !Money::isPositive($qty, 4)) {
                continue;
            }
            if (Money::isNegative($price)) {
                throw new RuntimeException('Unit price cannot be negative.');
            }
            $gross = Money::mul($qty, $price, 2);
            $lDisc = Money::maxZero(Money::norm($row['discount_amount'] ?? 0, 2));
            if (Money::cmp($lDisc, $gross) > 0) {
                $lDisc = $gross;
            }
            $taxRateId = !empty($row['tax_rate_id']) ? (int) $row['tax_rate_id'] : null;
            $taxRate = '0.00';
            if ($taxRateId) {
                $tr = Database::selectOne(
                    'SELECT rate FROM tax_rates WHERE id = ? AND company_id = ?',
                    [$taxRateId, $companyId]
                );
                if ($tr) {
                    $taxRate = Money::norm($tr['rate'], 4);
                }
            } elseif (isset($row['tax_rate']) && is_numeric($row['tax_rate'])) {
                $taxRate = Money::norm($row['tax_rate'], 4);
            }
            $subtotal = Money::add($subtotal, $gross);
            $lineDiscountSum = Money::add($lineDiscountSum, $lDisc);
            $parsed[] = [
                'product_id'      => !empty($row['product_id']) ? (int) $row['product_id'] : null,
                'description'     => substr($desc, 0, 500),
                'hsn_sac_code'    => substr(trim((string) ($row['hsn_sac_code'] ?? '')), 0, 20),
                'quantity'        => $qty,
                'unit_price'      => $price,
                'gross'           => $gross,
                'discount_amount' => $lDisc,
                'tax_rate_id'     => $taxRateId,
                'tax_rate'        => $taxRate,
                'sort_order'      => (int) $idx,
            ];
        }

        if (empty($parsed)) {
            throw new RuntimeException('At least one valid line item with description and positive quantity is required.');
        }

        $headerDisc = Money::maxZero(Money::norm($docDiscount, 2));
        $netBeforeHeader = Money::sub($subtotal, $lineDiscountSum);
        if (Money::cmp($headerDisc, $netBeforeHeader) > 0) {
            $headerDisc = $netBeforeHeader;
        }
        $totalDiscount = Money::add($lineDiscountSum, $headerDisc);
        $taxableTotal = Money::sub($subtotal, $totalDiscount);

        $taxTotal = '0.00';
        $cgstTotal = '0.00';
        $sgstTotal = '0.00';
        $igstTotal = '0.00';

        // Proportionally allocate header discount so line taxes always reconcile exactly
        $remainingHeader = $headerDisc;
        $lastIdx = count($parsed) - 1;
        foreach ($parsed as $i => $p) {
            $lineNet = Money::sub($p['gross'], $p['discount_amount']);
            if ($i === $lastIdx) {
                $alloc = $remainingHeader;
            } elseif (Money::isPositive($netBeforeHeader)) {
                $ratio = Money::div($lineNet, $netBeforeHeader, 6);
                $alloc = Money::mul($headerDisc, $ratio, 2);
                $remainingHeader = Money::sub($remainingHeader, $alloc);
            } else {
                $alloc = '0.00';
            }
            $lineTaxable = Money::maxZero(Money::sub($lineNet, $alloc));
            $lineTax = Money::percent($lineTaxable, $p['tax_rate'], 2);
            if ($isInterstate) {
                $cgst = '0.00';
                $sgst = '0.00';
                $igst = $lineTax;
            } else {
                $cgst = Money::div($lineTax, '2', 2);
                $sgst = Money::sub($lineTax, $cgst); // absorbs 0.01 rounding seamlessly
                $igst = '0.00';
            }
            $lineTotal = Money::add($lineTaxable, $lineTax);

            $taxTotal = Money::add($taxTotal, $lineTax);
            $cgstTotal = Money::add($cgstTotal, $cgst);
            $sgstTotal = Money::add($sgstTotal, $sgst);
            $igstTotal = Money::add($igstTotal, $igst);

            $items[] = [
                'product_id'      => $p['product_id'],
                'description'     => $p['description'],
                'hsn_sac_code'    => $p['hsn_sac_code'],
                'quantity'        => $p['quantity'],
                'unit_price'      => $p['unit_price'],
                'discount_amount' => $p['discount_amount'],
                'tax_rate_id'     => $p['tax_rate_id'],
                'tax_rate'        => $p['tax_rate'],
                'tax_amount'      => $lineTax,
                'cgst_amount'     => $cgst,
                'sgst_amount'     => $sgst,
                'igst_amount'     => $igst,
                'line_total'      => $lineTotal,
                'sort_order'      => $p['sort_order'],
            ];
        }

        $grandTotal = Money::add($taxableTotal, $taxTotal);

        return [
            'items'           => $items,
            'subtotal'        => $subtotal,
            'discount_amount' => $totalDiscount,
            'taxable_amount'  => $taxableTotal,
            'tax_amount'      => $taxTotal,
            'cgst_amount'     => $cgstTotal,
            'sgst_amount'     => $sgstTotal,
            'igst_amount'     => $igstTotal,
            'grand_total'     => $grandTotal,
        ];
    }

    public static function create(int $companyId, array $data, array $rawItems, bool $postNow = false): int
    {
        $customer = Database::selectOne(
            'SELECT * FROM customers WHERE id = ? AND company_id = ?',
            [(int) $data['customer_id'], $companyId]
        );
        if (!$customer) {
            throw new RuntimeException('Selected customer does not belong to this company.');
        }

        $isInterstate = !empty($data['is_interstate']);
        $calc = self::calculateLines($companyId, $rawItems, $data['discount_amount'] ?? 0, $isInterstate);

        return Database::transaction(static function () use ($companyId, $data, $calc, $isInterstate, $postNow) {
            $company = Database::selectOne('SELECT currency_code FROM companies WHERE id = ?', [$companyId]);
            $number = !empty($data['invoice_number'])
                ? trim((string) $data['invoice_number'])
                : NumberingService::next($companyId, 'invoices', 'invoice_number', 'INV', 'invoice_prefix');

            $now = Database::now();
            $invId = Database::insert('invoices', [
                'company_id'         => $companyId,
                'customer_id'        => (int) $data['customer_id'],
                'quotation_id'       => !empty($data['quotation_id']) ? (int) $data['quotation_id'] : null,
                'invoice_number'     => $number,
                'invoice_date'       => (string) ($data['invoice_date'] ?? date('Y-m-d')),
                'due_date'           => (string) ($data['due_date'] ?? date('Y-m-d', strtotime('+30 days'))),
                'currency_code'      => (string) ($data['currency_code'] ?? $company['currency_code'] ?? 'INR'),
                'place_of_supply'    => (string) ($data['place_of_supply'] ?? ''),
                'is_interstate'      => $isInterstate ? 1 : 0,
                'subtotal'           => $calc['subtotal'],
                'discount_amount'    => $calc['discount_amount'],
                'taxable_amount'     => $calc['taxable_amount'],
                'tax_amount'         => $calc['tax_amount'],
                'cgst_amount'        => $calc['cgst_amount'],
                'sgst_amount'        => $calc['sgst_amount'],
                'igst_amount'        => $calc['igst_amount'],
                'grand_total'        => $calc['grand_total'],
                'paid_amount'        => '0.00',
                'credit_amount'      => '0.00',
                'outstanding_amount' => $calc['grand_total'],
                'status'             => 'draft',
                'notes'              => (string) ($data['notes'] ?? ''),
                'terms'              => (string) ($data['terms'] ?? ''),
                'created_by'         => Auth::id(),
                'created_at'         => $now,
                'updated_at'         => $now,
            ]);

            foreach ($calc['items'] as $item) {
                Database::insert('invoice_items', array_merge($item, [
                    'invoice_id' => $invId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }

            AuditLogger::log('invoice.created', 'invoices', $invId, "Created draft invoice {$number} ({$calc['grand_total']})");

            if ($postNow) {
                self::post($companyId, $invId);
            }

            return $invId;
        });
    }

    public static function updateDraft(int $companyId, int $invoiceId, array $data, array $rawItems): void
    {
        $inv = Database::selectOne('SELECT * FROM invoices WHERE id = ? AND company_id = ?', [$invoiceId, $companyId]);
        if (!$inv) {
            throw new RuntimeException('Invoice not found.');
        }
        if ($inv['status'] !== 'draft') {
            throw new RuntimeException('Only draft invoices can be edited. Use Credit Notes or Cancellation/Reversal for posted invoices.');
        }

        $isInterstate = !empty($data['is_interstate']);
        $calc = self::calculateLines($companyId, $rawItems, $data['discount_amount'] ?? 0, $isInterstate);

        Database::transaction(static function () use ($companyId, $invoiceId, $data, $calc, $isInterstate, $inv) {
            $now = Database::now();
            Database::update('invoices', [
                'customer_id'        => (int) $data['customer_id'],
                'invoice_date'       => (string) ($data['invoice_date'] ?? $inv['invoice_date']),
                'due_date'           => (string) ($data['due_date'] ?? $inv['due_date']),
                'place_of_supply'    => (string) ($data['place_of_supply'] ?? ''),
                'is_interstate'      => $isInterstate ? 1 : 0,
                'subtotal'           => $calc['subtotal'],
                'discount_amount'    => $calc['discount_amount'],
                'taxable_amount'     => $calc['taxable_amount'],
                'tax_amount'         => $calc['tax_amount'],
                'cgst_amount'        => $calc['cgst_amount'],
                'sgst_amount'        => $calc['sgst_amount'],
                'igst_amount'        => $calc['igst_amount'],
                'grand_total'        => $calc['grand_total'],
                'outstanding_amount' => $calc['grand_total'],
                'notes'              => (string) ($data['notes'] ?? ''),
                'terms'              => (string) ($data['terms'] ?? ''),
                'updated_at'         => $now,
            ], 'id = ? AND company_id = ?', [$invoiceId, $companyId]);

            Database::execute('DELETE FROM invoice_items WHERE invoice_id = ?', [$invoiceId]);
            foreach ($calc['items'] as $item) {
                Database::insert('invoice_items', array_merge($item, [
                    'invoice_id' => $invoiceId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }

            AuditLogger::log('invoice.updated', 'invoices', $invoiceId, "Updated draft invoice {$inv['invoice_number']}");
        });
    }

    /**
     * Post invoice: creates balanced double-entry journal entry & records GST tax ledger entry.
     */
    public static function post(int $companyId, int $invoiceId): void
    {
        $inv = Database::selectOne('SELECT * FROM invoices WHERE id = ? AND company_id = ?', [$invoiceId, $companyId]);
        if (!$inv) {
            throw new RuntimeException('Invoice not found.');
        }
        if ($inv['status'] !== 'draft') {
            throw new RuntimeException("Invoice {$inv['invoice_number']} is already {$inv['status']}.");
        }

        Database::transaction(static function () use ($companyId, $invoiceId, $inv) {
            $jeId = AccountingService::postSalesInvoice($companyId, $inv);
            $now = Database::now();
            $status = (strtotime($inv['due_date']) < strtotime(date('Y-m-d'))) ? 'overdue' : 'sent';

            Database::update('invoices', [
                'journal_entry_id' => $jeId,
                'status'           => $status,
                'posted_at'        => $now,
                'sent_at'          => $now,
                'updated_at'       => $now,
            ], 'id = ? AND company_id = ?', [$invoiceId, $companyId]);

            if (Money::isPositive($inv['tax_amount'])) {
                Database::insert('tax_records', [
                    'company_id'     => $companyId,
                    'source_type'    => 'invoice',
                    'source_id'      => $invoiceId,
                    'tax_date'       => $inv['invoice_date'],
                    'direction'      => 'output',
                    'taxable_amount' => $inv['taxable_amount'],
                    'cgst_amount'    => $inv['cgst_amount'],
                    'sgst_amount'    => $inv['sgst_amount'],
                    'igst_amount'    => $inv['igst_amount'],
                    'total_tax'      => $inv['tax_amount'],
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
            }

            NotificationService::notify(
                $companyId,
                'invoice_posted',
                "Invoice {$inv['invoice_number']} Posted",
                "Invoice for {$inv['grand_total']} posted to General Ledger.",
                "/invoices/{$invoiceId}",
                'accountant'
            );

            AuditLogger::log('invoice.posted', 'invoices', $invoiceId, "Posted invoice {$inv['invoice_number']} (JE #{$jeId})");
        });
    }

    /**
     * Recalculate invoice paid/credit/outstanding strictly from posted payment allocations & credit notes.
     */
    public static function recalculateBalance(int $companyId, int $invoiceId): array
    {
        $inv = Database::selectOne('SELECT * FROM invoices WHERE id = ? AND company_id = ?', [$invoiceId, $companyId]);
        if (!$inv) {
            throw new RuntimeException('Invoice not found.');
        }

        $paid = (string) (Database::scalar(
            "SELECT COALESCE(SUM(amount), 0) FROM payments
             WHERE company_id = ? AND invoice_id = ? AND payment_type = 'customer' AND status = 'completed'",
            [$companyId, $invoiceId]
        ) ?? '0');

        $credited = (string) (Database::scalar(
            "SELECT COALESCE(SUM(total_amount), 0) FROM credit_notes
             WHERE company_id = ? AND invoice_id = ? AND status = 'posted'",
            [$companyId, $invoiceId]
        ) ?? '0');

        $paidNorm = Money::norm($paid);
        $credNorm = Money::norm($credited);
        $outstanding = Money::maxZero(Money::sub(Money::sub($inv['grand_total'], $paidNorm), $credNorm));

        $status = $inv['status'];
        if ($status !== 'cancelled' && $status !== 'draft') {
            if (Money::eq($outstanding, '0.00') && (Money::isPositive($paidNorm) || Money::isPositive($credNorm))) {
                $status = 'paid';
            } elseif (Money::isPositive($paidNorm) || Money::isPositive($credNorm)) {
                $status = 'partially_paid';
            } elseif (strtotime($inv['due_date']) < strtotime(date('Y-m-d'))) {
                $status = 'overdue';
            } else {
                $status = 'sent';
            }
        }

        Database::update('invoices', [
            'paid_amount'        => $paidNorm,
            'credit_amount'      => $credNorm,
            'outstanding_amount' => $outstanding,
            'status'             => $status,
            'updated_at'         => Database::now(),
        ], 'id = ? AND company_id = ?', [$invoiceId, $companyId]);

        return [
            'grand_total'        => Money::norm($inv['grand_total']),
            'paid_amount'        => $paidNorm,
            'credit_amount'      => $credNorm,
            'outstanding_amount' => $outstanding,
            'status'             => $status,
        ];
    }

    public static function cancel(int $companyId, int $invoiceId, string $reason): void
    {
        $inv = Database::selectOne('SELECT * FROM invoices WHERE id = ? AND company_id = ?', [$invoiceId, $companyId]);
        if (!$inv) {
            throw new RuntimeException('Invoice not found.');
        }
        if ($inv['status'] === 'cancelled') {
            throw new RuntimeException('Invoice is already cancelled.');
        }
        if (Money::isPositive($inv['paid_amount'])) {
            throw new RuntimeException('Cannot cancel an invoice with recorded payments. Refund or reverse the payments first.');
        }

        Database::transaction(static function () use ($companyId, $invoiceId, $inv, $reason) {
            if (!empty($inv['journal_entry_id'])) {
                AccountingService::reverseEntry($companyId, (int) $inv['journal_entry_id'], "Cancelled invoice {$inv['invoice_number']}: {$reason}");
            }
            Database::update('invoices', [
                'status'             => 'cancelled',
                'outstanding_amount' => '0.00',
                'cancelled_at'       => Database::now(),
                'cancel_reason'      => substr($reason, 0, 500),
                'updated_at'         => Database::now(),
            ], 'id = ? AND company_id = ?', [$invoiceId, $companyId]);

            AuditLogger::log('invoice.cancelled', 'invoices', $invoiceId, "Cancelled {$inv['invoice_number']}: {$reason}");
        });
    }

    public static function duplicate(int $companyId, int $invoiceId): int
    {
        $inv = Database::selectOne('SELECT * FROM invoices WHERE id = ? AND company_id = ?', [$invoiceId, $companyId]);
        if (!$inv) {
            throw new RuntimeException('Invoice not found.');
        }
        $items = Database::select('SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY sort_order ASC', [$invoiceId]);
        $rawItems = array_map(static fn ($it) => [
            'product_id'      => $it['product_id'],
            'description'     => $it['description'],
            'hsn_sac_code'    => $it['hsn_sac_code'],
            'quantity'        => $it['quantity'],
            'unit_price'      => $it['unit_price'],
            'discount_amount' => $it['discount_amount'],
            'tax_rate_id'     => $it['tax_rate_id'],
            'tax_rate'        => $it['tax_rate'],
        ], $items);

        return self::create($companyId, [
            'customer_id'     => $inv['customer_id'],
            'invoice_date'    => date('Y-m-d'),
            'due_date'        => date('Y-m-d', strtotime('+30 days')),
            'currency_code'   => $inv['currency_code'],
            'place_of_supply' => $inv['place_of_supply'],
            'is_interstate'   => (bool) $inv['is_interstate'],
            'notes'           => $inv['notes'],
            'terms'           => $inv['terms'],
        ], $rawItems, false);
    }

    public static function issueCreditNote(int $companyId, int $invoiceId, string $subtotal, string $taxRate, string $reason, ?string $date = null): int
    {
        $inv = Database::selectOne('SELECT * FROM invoices WHERE id = ? AND company_id = ?', [$invoiceId, $companyId]);
        if (!$inv || in_array($inv['status'], ['draft', 'cancelled'], true)) {
            throw new RuntimeException('Credit notes can only be issued for posted invoices.');
        }
        $sub = Money::norm($subtotal);
        if (!Money::isPositive($sub)) {
            throw new RuntimeException('Credit note amount must be greater than zero.');
        }
        $tax = Money::percent($sub, $taxRate);
        $isInter = (bool) $inv['is_interstate'];
        $cgst = $isInter ? '0.00' : Money::div($tax, '2');
        $sgst = $isInter ? '0.00' : Money::sub($tax, $cgst);
        $igst = $isInter ? $tax : '0.00';
        $total = Money::add($sub, $tax);

        if (Money::cmp($total, $inv['outstanding_amount']) > 0) {
            throw new RuntimeException("Credit note total ({$total}) exceeds invoice outstanding balance ({$inv['outstanding_amount']}).");
        }

        return Database::transaction(static function () use ($companyId, $invoiceId, $inv, $sub, $tax, $cgst, $sgst, $igst, $total, $reason, $date) {
            $noteDate = $date ?: date('Y-m-d');
            $number = NumberingService::next($companyId, 'credit_notes', 'note_number', 'CN');
            $lines = [
                [
                    'account_id'  => AccountingService::accountIdByCode($companyId, '4100'),
                    'debit'       => $sub,
                    'credit'      => '0.00',
                    'description' => "Sales Return / Credit Note {$number}",
                    'customer_id' => (int) $inv['customer_id'],
                ],
            ];
            if (Money::isPositive($cgst)) {
                $lines[] = ['account_id' => AccountingService::accountIdByCode($companyId, '2210'), 'debit' => $cgst, 'credit' => '0.00', 'description' => "CGST Reversal {$number}"];
            }
            if (Money::isPositive($sgst)) {
                $lines[] = ['account_id' => AccountingService::accountIdByCode($companyId, '2220'), 'debit' => $sgst, 'credit' => '0.00', 'description' => "SGST Reversal {$number}"];
            }
            if (Money::isPositive($igst)) {
                $lines[] = ['account_id' => AccountingService::accountIdByCode($companyId, '2230'), 'debit' => $igst, 'credit' => '0.00', 'description' => "IGST Reversal {$number}"];
            }
            $lines[] = [
                'account_id'  => AccountingService::accountIdByCode($companyId, '1200'),
                'debit'       => '0.00',
                'credit'      => $total,
                'description' => "AR Credit Note {$number} against {$inv['invoice_number']}",
                'customer_id' => (int) $inv['customer_id'],
            ];

            $jeId = AccountingService::postJournalEntry($companyId, $noteDate, "Credit Note {$number} ({$inv['invoice_number']})", $lines, 'credit_note', $invoiceId);
            $cnId = Database::insert('credit_notes', [
                'company_id'       => $companyId,
                'customer_id'      => (int) $inv['customer_id'],
                'invoice_id'       => $invoiceId,
                'journal_entry_id' => $jeId,
                'note_number'      => $number,
                'note_date'        => $noteDate,
                'reason'           => $reason,
                'subtotal'         => $sub,
                'tax_amount'       => $tax,
                'cgst_amount'      => $cgst,
                'sgst_amount'      => $sgst,
                'igst_amount'      => $igst,
                'total_amount'     => $total,
                'status'           => 'posted',
                'created_by'       => Auth::id(),
                'created_at'       => Database::now(),
                'updated_at'       => Database::now(),
            ]);

            self::recalculateBalance($companyId, $invoiceId);
            AuditLogger::log('credit_note.issued', 'credit_notes', $cnId, "Issued {$number} for {$total} against {$inv['invoice_number']}");
            return $cnId;
        });
    }
}
