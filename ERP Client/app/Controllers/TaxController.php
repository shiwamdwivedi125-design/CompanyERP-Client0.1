<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AuditLogger;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\ReportService;

final class TaxController
{
    public function index(Request $r): void
    {
        $co = current_company_id();
        $from = $r->str('from', date('Y-01-01'));
        $to = $r->str('to', date('Y-m-d'));
        $categories = Database::select('SELECT * FROM tax_categories WHERE company_id = ? ORDER BY id ASC', [$co]);
        $rates = Database::select(
            'SELECT t.*, c.name AS category_name, c.jurisdiction FROM tax_rates t INNER JOIN tax_categories c ON c.id = t.tax_category_id WHERE t.company_id = ? ORDER BY t.rate ASC',
            [$co]
        );
        $summary = ReportService::taxSummary($co, $from, $to);
        Response::view('tax/index', [
            'title'      => 'Tax & GST Management',
            'categories' => $categories,
            'rates'      => $rates,
            'summary'    => $summary,
            'from'       => $from,
            'to'         => $to,
        ]);
    }

    public function storeRate(Request $r): void
    {
        $co = current_company_id();
        $rate = (float) $r->input('rate', 0);
        if ($rate < 0 || $rate > 100) {
            Response::redirect('/tax', 'danger', 'Tax rate must be between 0% and 100%.');
        }
        $code = strtoupper($r->str('code'));
        if (Database::scalar('SELECT id FROM tax_rates WHERE company_id = ? AND code = ?', [$co, $code])) {
            Response::redirect('/tax', 'danger', "Tax code {$code} already exists.");
        }
        $catId = $r->int('tax_category_id');
        if ($catId <= 0) {
            $catId = (int) Database::scalar('SELECT id FROM tax_categories WHERE company_id = ? ORDER BY id ASC', [$co]);
        }
        $half = round($rate / 2, 4);
        $id = Database::insert('tax_rates', [
            'company_id'      => $co,
            'tax_category_id' => $catId,
            'name'            => $r->str('name'),
            'code'            => $code,
            'rate'            => $rate,
            'cgst_rate'       => $r->input('cgst_rate') !== '' ? (float) $r->input('cgst_rate') : $half,
            'sgst_rate'       => $r->input('sgst_rate') !== '' ? (float) $r->input('sgst_rate') : $half,
            'igst_rate'       => $r->input('igst_rate') !== '' ? (float) $r->input('igst_rate') : $rate,
            'effective_from'  => $r->str('effective_from', date('Y-m-d')),
            'is_active'       => 1,
            'created_at'      => Database::now(),
            'updated_at'      => Database::now(),
        ]);
        AuditLogger::log('tax_rate.created', 'tax_rates', $id, "Created tax rate {$code} ({$rate}%)");
        Response::redirect('/tax', 'success', "Tax rate {$r->str('name')} ({$rate}%) added.");
    }
}
