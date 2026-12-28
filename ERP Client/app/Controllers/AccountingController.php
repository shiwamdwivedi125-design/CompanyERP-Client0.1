<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AuditLogger;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\AccountingService;
use App\Services\ReportService;

final class AccountingController
{
    public function index(Request $r): void
    {
        $co = current_company_id();
        $tab = $r->str('tab', 'journals');
        $entries = Database::paginate(
            "SELECT * FROM journal_entries WHERE company_id = ? ORDER BY entry_date DESC, id DESC",
            "SELECT COUNT(*) FROM journal_entries WHERE company_id = ?",
            [$co],
            $r->int('page', 1),
            20
        );
        $accounts = Database::select("SELECT * FROM chart_of_accounts WHERE company_id = ? AND is_active = 1 ORDER BY code ASC", [$co]);
        $periods = Database::select("SELECT * FROM accounting_periods WHERE company_id = ? ORDER BY start_date DESC", [$co]);
        $tb = ReportService::trialBalance($co, $r->str('as_of', date('Y-m-d')));

        $glAccountId = $r->int('account_id');
        if ($glAccountId <= 0 && !empty($accounts)) {
            $glAccountId = (int) $accounts[0]['id'];
        }
        $glFrom = $r->str('from', date('Y-01-01'));
        $glTo = $r->str('to', date('Y-m-d'));
        $ledger = $glAccountId > 0 ? ReportService::generalLedger($co, $glAccountId, $glFrom, $glTo) : null;

        // Cash Book & Bank Book
        $cashAcc = Database::selectOne("SELECT id FROM chart_of_accounts WHERE company_id = ? AND code = '1000'", [$co]);
        $bankAcc = Database::selectOne("SELECT id FROM chart_of_accounts WHERE company_id = ? AND code = '1100'", [$co]);
        $cashBook = $cashAcc ? ReportService::generalLedger($co, (int) $cashAcc['id'], $glFrom, $glTo) : null;
        $bankBook = $bankAcc ? ReportService::generalLedger($co, (int) $bankAcc['id'], $glFrom, $glTo) : null;

        Response::view('accounting/index', [
            'title'       => 'Accounting & General Ledger',
            'tab'         => $tab,
            'entries'     => $entries,
            'accounts'    => $accounts,
            'periods'     => $periods,
            'tb'          => $tb,
            'ledger'      => $ledger,
            'glAccountId' => $glAccountId,
            'glFrom'      => $glFrom,
            'glTo'        => $glTo,
            'cashBook'    => $cashBook,
            'bankBook'    => $bankBook,
        ]);
    }

    public function showJournal(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        $entry = Database::selectOne('SELECT * FROM journal_entries WHERE id = ? AND company_id = ?', [$id, $co]);
        if (!$entry) {
            Response::abort(404);
        }
        $lines = Database::select(
            "SELECT l.*, c.code AS account_code, c.name AS account_name, c.account_type
             FROM journal_entry_lines l INNER JOIN chart_of_accounts c ON c.id = l.account_id
             WHERE l.journal_entry_id = ? AND l.company_id = ? ORDER BY l.id ASC",
            [$id, $co]
        );
        Response::view('accounting/journal_show', ['title' => $entry['entry_number'], 'entry' => $entry, 'lines' => $lines]);
    }

    public function storeJournal(Request $r): void
    {
        $co = current_company_id();
        try {
            $accIds = (array) $r->input('account_id', []);
            $debits = (array) $r->input('debit', []);
            $credits = (array) $r->input('credit', []);
            $descs = (array) $r->input('line_description', []);
            $lines = [];
            foreach ($accIds as $i => $aid) {
                if ((int) $aid <= 0) continue;
                $lines[] = [
                    'account_id'  => (int) $aid,
                    'debit'       => $debits[$i] ?? 0,
                    'credit'      => $credits[$i] ?? 0,
                    'description' => $descs[$i] ?? $r->str('description'),
                ];
            }
            $id = AccountingService::postJournalEntry(
                $co,
                $r->str('entry_date', date('Y-m-d')),
                $r->str('description', 'Manual Journal Entry'),
                $lines,
                'manual'
            );
            Response::redirect("/accounting/journals/{$id}", 'success', 'Balanced journal entry posted to General Ledger.');
        } catch (\Throwable $e) {
            Response::redirect('/accounting?tab=new', 'danger', $e->getMessage());
        }
    }

    public function reverseJournal(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        try {
            $revId = AccountingService::reverseEntry($co, $id, $r->str('reason', 'Authorized reversal'));
            Response::redirect("/accounting/journals/{$revId}", 'success', 'Reversal journal entry posted (original entry preserved).');
        } catch (\Throwable $e) {
            Response::redirect("/accounting/journals/{$id}", 'danger', $e->getMessage());
        }
    }

    public function togglePeriod(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        $period = Database::selectOne('SELECT * FROM accounting_periods WHERE id = ? AND company_id = ?', [$id, $co]);
        if (!$period) {
            Response::abort(404);
        }
        $newStatus = $period['status'] === 'open' ? 'closed' : 'open';
        Database::update('accounting_periods', [
            'status'     => $newStatus,
            'closed_by'  => $newStatus === 'closed' ? Auth::id() : null,
            'closed_at'  => $newStatus === 'closed' ? Database::now() : null,
            'updated_at' => Database::now(),
        ], 'id = ? AND company_id = ?', [$id, $co]);
        AuditLogger::log("period.{$newStatus}", 'accounting_periods', $id, "Marked period {$period['name']} as {$newStatus}");
        Response::redirect('/accounting?tab=periods', 'success', "Accounting period {$period['name']} is now {$newStatus}.");
    }

    public function storePeriod(Request $r): void
    {
        $co = current_company_id();
        Database::insert('accounting_periods', [
            'company_id' => $co,
            'name'       => $r->str('name'),
            'start_date' => $r->str('start_date'),
            'end_date'   => $r->str('end_date'),
            'status'     => 'open',
            'notes'      => $r->str('notes'),
            'created_at' => Database::now(),
            'updated_at' => Database::now(),
        ]);
        Response::redirect('/accounting?tab=periods', 'success', 'Accounting period created.');
    }
}
