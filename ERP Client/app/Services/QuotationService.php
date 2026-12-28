<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\AuditLogger;
use App\Core\Auth;
use App\Core\Database;
use RuntimeException;

final class QuotationService
{
    public static function create(int $companyId, array $data, array $rawItems): int
    {
        $customer = Database::selectOne('SELECT id FROM customers WHERE id = ? AND company_id = ?', [(int) $data['customer_id'], $companyId]);
        if (!$customer) {
            throw new RuntimeException('Selected customer does not belong to this company.');
        }
        $isInterstate = !empty($data['is_interstate']);
        $calc = InvoiceService::calculateLines($companyId, $rawItems, $data['discount_amount'] ?? 0, $isInterstate);

        return Database::transaction(static function () use ($companyId, $data, $calc, $isInterstate) {
            $company = Database::selectOne('SELECT currency_code FROM companies WHERE id = ?', [$companyId]);
            $number = NumberingService::next($companyId, 'quotations', 'quotation_number', 'QTN', 'quotation_prefix');
            $now = Database::now();

            $qid = Database::insert('quotations', [
                'company_id'       => $companyId,
                'customer_id'      => (int) $data['customer_id'],
                'quotation_number' => $number,
                'quotation_date'   => (string) ($data['quotation_date'] ?? date('Y-m-d')),
                'valid_until'      => (string) ($data['valid_until'] ?? date('Y-m-d', strtotime('+15 days'))),
                'currency_code'    => (string) ($company['currency_code'] ?? 'INR'),
                'place_of_supply'  => (string) ($data['place_of_supply'] ?? ''),
                'is_interstate'    => $isInterstate ? 1 : 0,
                'subtotal'         => $calc['subtotal'],
                'discount_amount'  => $calc['discount_amount'],
                'taxable_amount'   => $calc['taxable_amount'],
                'tax_amount'       => $calc['tax_amount'],
                'cgst_amount'      => $calc['cgst_amount'],
                'sgst_amount'      => $calc['sgst_amount'],
                'igst_amount'      => $calc['igst_amount'],
                'grand_total'      => $calc['grand_total'],
                'status'           => 'draft',
                'notes'            => (string) ($data['notes'] ?? ''),
                'terms'            => (string) ($data['terms'] ?? ''),
                'created_by'       => Auth::id(),
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);

            foreach ($calc['items'] as $item) {
                Database::insert('quotation_items', array_merge($item, [
                    'quotation_id' => $qid,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]));
            }

            NotificationService::notify($companyId, 'quotation_created', "New Quotation {$number}", "Quotation worth {$calc['grand_total']} created.", "/quotations/{$qid}", 'business_admin');
            AuditLogger::log('quotation.created', 'quotations', $qid, "Created quotation {$number}");
            return $qid;
        });
    }

    /**
     * Atomically convert an accepted quotation into a draft invoice,
     * preserving the original quotation and blocking duplicate conversion.
     */
    public static function convertToInvoice(int $companyId, int $quotationId): int
    {
        $quot = Database::selectOne('SELECT * FROM quotations WHERE id = ? AND company_id = ?', [$quotationId, $companyId]);
        if (!$quot) {
            throw new RuntimeException('Quotation not found.');
        }
        if ($quot['status'] === 'converted' || !empty($quot['converted_invoice_id'])) {
            throw new RuntimeException("Quotation {$quot['quotation_number']} has already been converted into an invoice.");
        }
        if (in_array($quot['status'], ['rejected', 'expired'], true)) {
            throw new RuntimeException("Cannot convert a {$quot['status']} quotation.");
        }

        $items = Database::select('SELECT * FROM quotation_items WHERE quotation_id = ? ORDER BY sort_order ASC', [$quotationId]);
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

        return Database::transaction(static function () use ($companyId, $quotationId, $quot, $rawItems) {
            $invId = InvoiceService::create($companyId, [
                'customer_id'     => $quot['customer_id'],
                'quotation_id'    => $quotationId,
                'invoice_date'    => date('Y-m-d'),
                'due_date'        => date('Y-m-d', strtotime('+30 days')),
                'currency_code'   => $quot['currency_code'],
                'place_of_supply' => $quot['place_of_supply'],
                'is_interstate'   => (bool) $quot['is_interstate'],
                'notes'           => $quot['notes'],
                'terms'           => $quot['terms'],
            ], $rawItems, false);

            Database::update('quotations', [
                'status'               => 'converted',
                'converted_invoice_id' => $invId,
                'updated_at'           => Database::now(),
            ], 'id = ? AND company_id = ?', [$quotationId, $companyId]);

            AuditLogger::log('quotation.converted', 'quotations', $quotationId, "Converted {$quot['quotation_number']} to Invoice #{$invId}");
            return $invId;
        });
    }
}
