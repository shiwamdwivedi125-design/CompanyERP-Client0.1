<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\AuditLogger;
use App\Core\Auth;
use App\Core\Database;
use App\Support\Money;
use RuntimeException;

final class PaymentService
{
    public static function recordCustomerPayment(int $companyId, array $data): int
    {
        $amount = Money::norm($data['amount'] ?? 0);
        if (!Money::isPositive($amount)) {
            throw new RuntimeException('Payment amount must be greater than zero.');
        }

        $invoiceId = !empty($data['invoice_id']) ? (int) $data['invoice_id'] : null;
        $customerId = !empty($data['customer_id']) ? (int) $data['customer_id'] : null;

        if ($invoiceId) {
            $inv = Database::selectOne('SELECT * FROM invoices WHERE id = ? AND company_id = ?', [$invoiceId, $companyId]);
            if (!$inv) {
                throw new RuntimeException('Invoice not found.');
            }
            if (in_array($inv['status'], ['draft', 'cancelled'], true)) {
                throw new RuntimeException('Cannot record payment against a draft or cancelled invoice.');
            }
            if (Money::cmp($amount, $inv['outstanding_amount']) > 0) {
                throw new RuntimeException("Payment amount ({$amount}) exceeds outstanding balance ({$inv['outstanding_amount']}).");
            }
            $customerId = (int) $inv['customer_id'];
        }

        if (!$customerId) {
            throw new RuntimeException('Customer is required to record a customer payment.');
        }

        return Database::transaction(static function () use ($companyId, $data, $amount, $invoiceId, $customerId) {
            $number = NumberingService::next($companyId, 'payments', 'payment_number', 'PAY', 'payment_prefix');
            $now = Database::now();
            $bankId = !empty($data['bank_account_id']) ? (int) $data['bank_account_id'] : null;
            if (!$bankId) {
                $def = Database::scalar('SELECT id FROM bank_accounts WHERE company_id = ? AND is_active = 1 ORDER BY is_default DESC, id ASC', [$companyId]);
                $bankId = $def ? (int) $def : null;
            }
            $payDate = (string) ($data['payment_date'] ?? date('Y-m-d'));
            $method = (string) ($data['payment_method'] ?? 'bank_transfer');

            $payId = Database::insert('payments', [
                'company_id'       => $companyId,
                'payment_number'   => $number,
                'payment_type'     => 'customer',
                'customer_id'      => $customerId,
                'invoice_id'       => $invoiceId,
                'bank_account_id'  => $bankId,
                'payment_date'     => $payDate,
                'amount'           => $amount,
                'payment_method'   => $method,
                'reference_number' => (string) ($data['reference_number'] ?? ''),
                'transaction_id'   => (string) ($data['transaction_id'] ?? ''),
                'status'           => 'completed',
                'notes'            => (string) ($data['notes'] ?? ''),
                'created_by'       => Auth::id(),
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);

            if ($invoiceId) {
                Database::insert('payment_allocations', [
                    'company_id'    => $companyId,
                    'payment_id'    => $payId,
                    'invoice_id'    => $invoiceId,
                    'allocated_amt' => $amount,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
            }

            $payRow = Database::selectOne('SELECT * FROM payments WHERE id = ?', [$payId]);
            $jeId = AccountingService::postCustomerPayment($companyId, $payRow);
            Database::update('payments', ['journal_entry_id' => $jeId], 'id = ?', [$payId]);

            if ($bankId) {
                BankingService::recordMovement($companyId, $bankId, $payDate, 'deposit', 'in', $amount, "Customer Payment {$number}", (string) ($data['reference_number'] ?? $number), $jeId, $payId, 'system');
            }

            if ($invoiceId) {
                InvoiceService::recalculateBalance($companyId, $invoiceId);
            }

            NotificationService::notify($companyId, 'payment_received', "Payment {$number} Received", "Received {$amount} via {$method}.", "/payments/{$payId}", 'finance_staff');
            AuditLogger::log('payment.customer', 'payments', $payId, "Recorded customer payment {$number} for {$amount}");
            return $payId;
        });
    }

    public static function recordVendorPayment(int $companyId, array $data): int
    {
        $amount = Money::norm($data['amount'] ?? 0);
        if (!Money::isPositive($amount)) {
            throw new RuntimeException('Payment amount must be greater than zero.');
        }

        $purchaseId = !empty($data['purchase_id']) ? (int) $data['purchase_id'] : null;
        $vendorId = !empty($data['vendor_id']) ? (int) $data['vendor_id'] : null;

        if ($purchaseId) {
            $pur = Database::selectOne('SELECT * FROM purchases WHERE id = ? AND company_id = ?', [$purchaseId, $companyId]);
            if (!$pur) {
                throw new RuntimeException('Purchase bill not found.');
            }
            if (Money::cmp($amount, $pur['outstanding_amount']) > 0) {
                throw new RuntimeException("Payment amount ({$amount}) exceeds vendor bill balance ({$pur['outstanding_amount']}).");
            }
            $vendorId = (int) $pur['vendor_id'];
        }
        if (!$vendorId) {
            throw new RuntimeException('Vendor is required to record a vendor payment.');
        }

        return Database::transaction(static function () use ($companyId, $data, $amount, $purchaseId, $vendorId) {
            $number = NumberingService::next($companyId, 'payments', 'payment_number', 'PAY', 'payment_prefix');
            $now = Database::now();
            $bankId = !empty($data['bank_account_id']) ? (int) $data['bank_account_id'] : null;
            if (!$bankId) {
                $def = Database::scalar('SELECT id FROM bank_accounts WHERE company_id = ? AND is_active = 1 ORDER BY is_default DESC, id ASC', [$companyId]);
                $bankId = $def ? (int) $def : null;
            }
            $payDate = (string) ($data['payment_date'] ?? date('Y-m-d'));
            $method = (string) ($data['payment_method'] ?? 'bank_transfer');

            $payId = Database::insert('payments', [
                'company_id'       => $companyId,
                'payment_number'   => $number,
                'payment_type'     => 'vendor',
                'vendor_id'        => $vendorId,
                'purchase_id'      => $purchaseId,
                'bank_account_id'  => $bankId,
                'payment_date'     => $payDate,
                'amount'           => $amount,
                'payment_method'   => $method,
                'reference_number' => (string) ($data['reference_number'] ?? ''),
                'transaction_id'   => (string) ($data['transaction_id'] ?? ''),
                'status'           => 'completed',
                'notes'            => (string) ($data['notes'] ?? ''),
                'created_by'       => Auth::id(),
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);

            if ($purchaseId) {
                Database::insert('payment_allocations', [
                    'company_id'    => $companyId,
                    'payment_id'    => $payId,
                    'purchase_id'   => $purchaseId,
                    'allocated_amt' => $amount,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
            }

            $payRow = Database::selectOne('SELECT * FROM payments WHERE id = ?', [$payId]);
            $jeId = AccountingService::postVendorPayment($companyId, $payRow);
            Database::update('payments', ['journal_entry_id' => $jeId], 'id = ?', [$payId]);

            if ($bankId) {
                BankingService::recordMovement($companyId, $bankId, $payDate, 'withdrawal', 'out', $amount, "Vendor Payment {$number}", (string) ($data['reference_number'] ?? $number), $jeId, $payId, 'system');
            }

            if ($purchaseId) {
                PurchaseService::recalculateBalance($companyId, $purchaseId);
            }

            AuditLogger::log('payment.vendor', 'payments', $payId, "Recorded vendor payment {$number} for {$amount}");
            return $payId;
        });
    }

    public static function refund(int $companyId, int $paymentId, string $reason): void
    {
        $pay = Database::selectOne('SELECT * FROM payments WHERE id = ? AND company_id = ?', [$paymentId, $companyId]);
        if (!$pay || $pay['status'] !== 'completed') {
            throw new RuntimeException('Only completed payments can be refunded.');
        }

        Database::transaction(static function () use ($companyId, $paymentId, $pay, $reason) {
            if (!empty($pay['journal_entry_id'])) {
                AccountingService::reverseEntry($companyId, (int) $pay['journal_entry_id'], "Refund of {$pay['payment_number']}: {$reason}");
            }
            Database::update('payments', [
                'status'      => 'refunded',
                'refunded_at' => Database::now(),
                'updated_at'  => Database::now(),
            ], 'id = ? AND company_id = ?', [$paymentId, $companyId]);

            if (!empty($pay['bank_account_id'])) {
                $dir = $pay['payment_type'] === 'customer' ? 'out' : 'in';
                BankingService::recordMovement($companyId, (int) $pay['bank_account_id'], date('Y-m-d'), 'refund', $dir, (string) $pay['amount'], "Refund {$pay['payment_number']}: {$reason}", $pay['payment_number'], null, $paymentId, 'system');
            }
            if (!empty($pay['invoice_id'])) {
                InvoiceService::recalculateBalance($companyId, (int) $pay['invoice_id']);
            }
            if (!empty($pay['purchase_id'])) {
                PurchaseService::recalculateBalance($companyId, (int) $pay['purchase_id']);
            }
            AuditLogger::log('payment.refunded', 'payments', $paymentId, "Refunded {$pay['payment_number']}: {$reason}");
        });
    }
}
