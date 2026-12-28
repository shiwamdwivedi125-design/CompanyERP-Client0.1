<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AuditLogger;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;

final class ChartOfAccountsController
{
    public function index(Request $r): void
    {
        $co = current_company_id();
        $accounts = Database::select(
            "SELECT c.*,
                    COALESCE((SELECT SUM(l.debit) FROM journal_entry_lines l INNER JOIN journal_entries j ON j.id = l.journal_entry_id WHERE l.account_id = c.id AND j.status IN ('posted','reversed')), 0) AS dr,
                    COALESCE((SELECT SUM(l.credit) FROM journal_entry_lines l INNER JOIN journal_entries j ON j.id = l.journal_entry_id WHERE l.account_id = c.id AND j.status IN ('posted','reversed')), 0) AS cr
             FROM chart_of_accounts c WHERE c.company_id = ? ORDER BY c.code ASC",
            [$co]
        );
        Response::view('chart_of_accounts/index', ['title' => 'Chart of Accounts', 'accounts' => $accounts]);
    }

    public function store(Request $r): void
    {
        $co = current_company_id();
        $code = trim($r->str('code'));
        $name = trim($r->str('name'));
        $type = $r->str('account_type', 'expense');
        if ($code === '' || $name === '') {
            Response::redirect('/chart-of-accounts', 'danger', 'Account code and name are required.');
        }
        if (Database::scalar('SELECT id FROM chart_of_accounts WHERE company_id = ? AND code = ?', [$co, $code])) {
            Response::redirect('/chart-of-accounts', 'danger', "Account code {$code} already exists.");
        }
        $nb = in_array($type, ['asset', 'expense'], true) ? 'debit' : 'credit';
        $id = Database::insert('chart_of_accounts', [
            'company_id'     => $co,
            'code'           => $code,
            'name'           => $name,
            'account_type'   => $type,
            'sub_type'       => $r->str('sub_type', 'operating_' . $type),
            'normal_balance' => $nb,
            'description'    => $r->str('description'),
            'is_system'      => 0,
            'is_active'      => 1,
            'created_at'     => Database::now(),
            'updated_at'     => Database::now(),
        ]);
        AuditLogger::log('coa.created', 'chart_of_accounts', $id, "Added account {$code} — {$name}");
        Response::redirect('/chart-of-accounts', 'success', "Account {$code} — {$name} created.");
    }
}
