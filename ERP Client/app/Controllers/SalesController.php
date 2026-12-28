<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AuditLogger;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\InvoiceService;
use App\Support\Money;

final class SalesController
{
    public function index(Request $r): void
    {
        $co = current_company_id();
        $stats = [
            'total_sales'   => (string) (Database::scalar("SELECT COALESCE(SUM(grand_total),0) FROM invoices WHERE company_id = ? AND status NOT IN ('draft','cancelled')", [$co]) ?? '0'),
            'collected'     => (string) (Database::scalar("SELECT COALESCE(SUM(paid_amount),0) FROM invoices WHERE company_id = ?", [$co]) ?? '0'),
            'outstanding'   => (string) (Database::scalar("SELECT COALESCE(SUM(outstanding_amount),0) FROM invoices WHERE company_id = ? AND status IN ('sent','partially_paid','overdue')", [$co]) ?? '0'),
            'credit_notes'  => (string) (Database::scalar("SELECT COALESCE(SUM(total_amount),0) FROM credit_notes WHERE company_id = ?", [$co]) ?? '0'),
            'products_cnt'  => (int) (Database::scalar("SELECT COUNT(*) FROM products_services WHERE company_id = ? AND is_active = 1", [$co]) ?? 0),
        ];
        $products = Database::select(
            "SELECT p.*, t.name AS tax_name, t.rate AS tax_rate FROM products_services p LEFT JOIN tax_rates t ON t.id = p.tax_rate_id WHERE p.company_id = ? ORDER BY p.id DESC",
            [$co]
        );
        $taxRates = Database::select('SELECT * FROM tax_rates WHERE company_id = ? AND is_active = 1 ORDER BY rate ASC', [$co]);
        $creditNotes = Database::select(
            "SELECT cn.*, c.name AS customer_name, i.invoice_number FROM credit_notes cn
             INNER JOIN customers c ON c.id = cn.customer_id
             LEFT JOIN invoices i ON i.id = cn.invoice_id
             WHERE cn.company_id = ? ORDER BY cn.id DESC LIMIT 20",
            [$co]
        );
        $postedInvoices = Database::select(
            "SELECT id, invoice_number, outstanding_amount FROM invoices WHERE company_id = ? AND status IN ('sent','partially_paid','overdue') AND outstanding_amount > 0 ORDER BY id DESC",
            [$co]
        );

        Response::view('sales/index', [
            'title'          => 'Sales, Catalog & Credit Notes',
            'stats'          => $stats,
            'products'       => $products,
            'taxRates'       => $taxRates,
            'creditNotes'    => $creditNotes,
            'postedInvoices' => $postedInvoices,
        ]);
    }

    public function storeProduct(Request $r): void
    {
        $co = current_company_id();
        $name = $r->str('name');
        if ($name === '') {
            Response::redirect('/sales', 'danger', 'Product/Service name is required.');
        }
        $id = Database::insert('products_services', [
            'company_id'   => $co,
            'sku'          => $r->str('sku'),
            'name'         => $name,
            'item_type'    => $r->str('item_type', 'service'),
            'description'  => $r->str('description'),
            'hsn_sac_code' => $r->str('hsn_sac_code'),
            'unit'         => $r->str('unit', 'Nos'),
            'unit_price'   => Money::norm($r->input('unit_price', 0)),
            'cost_price'   => Money::norm($r->input('cost_price', 0)),
            'tax_rate_id'  => $r->int('tax_rate_id') ?: null,
            'is_active'    => 1,
            'created_at'   => Database::now(),
            'updated_at'   => Database::now(),
        ]);
        AuditLogger::log('product.created', 'products_services', $id, "Created catalog item {$name}");
        Response::redirect('/sales', 'success', "Product/service '{$name}' added.");
    }

    public function storeCreditNote(Request $r): void
    {
        $co = current_company_id();
        try {
            InvoiceService::issueCreditNote(
                $co,
                $r->int('invoice_id'),
                (string) $r->input('subtotal', '0'),
                (string) $r->input('tax_rate', '0'),
                $r->str('reason', 'Sales return / adjustment'),
                $r->str('note_date') ?: null
            );
            Response::redirect('/sales', 'success', 'Credit note issued and posted to General Ledger.');
        } catch (\Throwable $e) {
            Response::redirect('/sales', 'danger', $e->getMessage());
        }
    }
}
