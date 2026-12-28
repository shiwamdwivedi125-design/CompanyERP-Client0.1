<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\AuditLogger;
use App\Core\Auth;
use App\Core\Database;
use App\Support\Money;
use RuntimeException;

final class PurchaseService
{
    public static function create(int $companyId, array $data, array $rawItems, bool $postNow = true): int
    {
        $vendor = Database::selectOne('SELECT id FROM vendors WHERE id = ? AND company_id = ?', [(int) $data['vendor_id'], $companyId]);
        if (!$vendor) {
            throw new RuntimeException('Selected vendor does not belong to this company.');
        }

        $isInterstate = !empty($data['is_interstate']);
        $calc = InvoiceService::calculateLines($companyId, $rawItems, $data['discount_amount'] ?? 0, $isInterstate);

        return Database::transaction(static function () use ($companyId, $data, $calc, $isInterstate, $postNow) {
            $company = Database::selectOne('SELECT currency_code FROM companies WHERE id = ?', [$companyId]);
            $number = NumberingService::next($companyId, 'purchases', 'purchase_number', 'PO');
            $now = Database::now();

            $purId = Database::insert('purchases', [
                'company_id'         => $companyId,
                'vendor_id'          => (int) $data['vendor_id'],
                'purchase_number'    => $number,
                'vendor_inv_number'  => (string) ($data['vendor_inv_number'] ?? ''),
                'purchase_date'      => (string) ($data['purchase_date'] ?? date('Y-m-d')),
                'due_date'           => (string) ($data['due_date'] ?? date('Y-m-d', strtotime('+30 days'))),
                'currency_code'      => (string) ($company['currency_code'] ?? 'INR'),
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
                'debit_note_amount'  => '0.00',
                'outstanding_amount' => $calc['grand_total'],
                'status'             => 'draft',
                'notes'              => (string) ($data['notes'] ?? ''),
                'created_by'         => Auth::id(),
                'created_at'         => $now,
                'updated_at'         => $now,
            ]);

            foreach ($calc['items'] as $item) {
                Database::insert('purchase_items', array_merge($item, [
                    'purchase_id' => $purId,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]));
            }

            if ($postNow) {
                self::post($companyId, $purId);
            }

            return $purId;
        });
    }

    public static function post(int $companyId, int $purchaseId): void
    {
        $pur = Database::selectOne('SELECT * FROM purchases WHERE id = ? AND company_id = ?', [$purchaseId, $companyId]);
        if (!$pur || $pur['status'] !== 'draft') {
            throw new RuntimeException('Purchase bill is not in draft status.');
        }

        Database::transaction(static function () use ($companyId, $purchaseId, $pur) {
            $jeId = AccountingService::postPurchaseBill($companyId, $pur);
            $now = Database::now();
            Database::update('purchases', [
                'journal_entry_id' => $jeId,
                'status'           => 'posted',
                'posted_at'        => $now,
                'updated_at'       => $now,
            ], 'id = ? AND company_id = ?', [$purchaseId, $companyId]);

            if (Money::isPositive($pur['tax_amount'])) {
                Database::insert('tax_records', [
                    'company_id'     => $companyId,
                    'source_type'    => 'purchase',
                    'source_id'      => $purchaseId,
                    'tax_date'       => $pur['purchase_date'],
                    'direction'      => 'input',
                    'taxable_amount' => $pur['taxable_amount'],
                    'cgst_amount'    => $pur['cgst_amount'],
                    'sgst_amount'    => $pur['sgst_amount'],
                    'igst_amount'    => $pur['igst_amount'],
                    'total_tax'      => $pur['tax_amount'],
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
            }

            AuditLogger::log('purchase.posted', 'purchases', $purchaseId, "Posted purchase {$pur['purchase_number']}");
        });
    }

    public static function recalculateBalance(int $companyId, int $purchaseId): void
    {
        $pur = Database::selectOne('SELECT * FROM purchases WHERE id = ? AND company_id = ?', [$purchaseId, $companyId]);
        if (!$pur) {
            return;
        }
        $paid = (string) (Database::scalar(
            "SELECT COALESCE(SUM(amount), 0) FROM payments WHERE company_id = ? AND purchase_id = ? AND payment_type = 'vendor' AND status = 'completed'",
            [$companyId, $purchaseId]
        ) ?? '0');
        $dn = (string) (Database::scalar(
            "SELECT COALESCE(SUM(total_amount), 0) FROM debit_notes WHERE company_id = ? AND purchase_id = ? AND status = 'posted'",
            [$companyId, $purchaseId]
        ) ?? '0');

        $out = Money::maxZero(Money::sub(Money::sub($pur['grand_total'], $paid), $dn));
        $status = $pur['status'];
        if (!in_array($status, ['draft', 'cancelled'], true)) {
            if (Money::eq($out, '0.00')) {
                $status = 'paid';
            } elseif (Money::isPositive($paid) || Money::isPositive($dn)) {
                $status = 'partially_paid';
            } elseif (strtotime($pur['due_date']) < strtotime(date('Y-m-d'))) {
                $status = 'overdue';
            } else {
                $status = 'posted';
            }
        }
        Database::update('purchases', [
            'paid_amount'        => Money::norm($paid),
            'debit_note_amount'  => Money::norm($dn),
            'outstanding_amount' => $out,
            'status'             => $status,
            'updated_at'         => Database::now(),
        ], 'id = ? AND company_id = ?', [$purchaseId, $companyId]);
    }
}
