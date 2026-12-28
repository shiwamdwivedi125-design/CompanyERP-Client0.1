<div class="page-header">
    <div><h1 class="page-title">Accounting &amp; Double-Entry General Ledger</h1><p class="page-subtitle">Strict Debit = Credit enforcement, reversals, Cash/Bank Books, Trial Balance &amp; Period Controls.</p></div>
</div>

<div class="tabs">
    <a class="tab-link <?= $tab === 'journals' ? 'active' : '' ?>" href="/accounting?tab=journals">Journal Entries</a>
    <?php if (can('accounting.post')): ?><a class="tab-link <?= $tab === 'new' ? 'active' : '' ?>" href="/accounting?tab=new">+ Post Journal Entry</a><?php endif; ?>
    <a class="tab-link <?= $tab === 'gl' ? 'active' : '' ?>" href="/accounting?tab=gl">General Ledger</a>
    <a class="tab-link <?= $tab === 'tb' ? 'active' : '' ?>" href="/accounting?tab=tb">Trial Balance</a>
    <a class="tab-link <?= $tab === 'cashbook' ? 'active' : '' ?>" href="/accounting?tab=cashbook">Cash &amp; Bank Book</a>
    <a class="tab-link <?= $tab === 'periods' ? 'active' : '' ?>" href="/accounting?tab=periods">Accounting Periods</a>
</div>

<?php if ($tab === 'new' && can('accounting.post')): ?>
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Post Manual Balanced Journal Entry</h2>
        <span id="jeBalStatus" class="badge badge-danger">DIFF: 0.00</span>
    </div>
    <div class="card-body">
        <form method="post" action="/accounting/journals">
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="form-group"><label>Entry Date *</label><input type="date" name="entry_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                <div class="form-group"><label>Description *</label><input type="text" name="description" class="form-control" required placeholder="Adjustment / Accrual entry"></div>
            </div>
            <div class="table-responsive mb-3">
                <table class="erp-table" id="journalLinesTable">
                    <thead><tr><th>Account *</th><th>Line Narration</th><th class="num">Debit</th><th class="num">Credit</th></tr></thead>
                    <tbody>
                    <?php for ($rIdx = 0; $rIdx < 2; $rIdx++): ?>
                        <tr>
                            <td>
                                <select name="account_id[]" class="form-control" required>
                                    <option value="">-- Select Account --</option>
                                    <?php foreach ($accounts as $a): ?><option value="<?= (int) $a['id'] ?>"><?= e($a['code'] . ' — ' . $a['name']) ?> (<?= ucfirst((string) $a['account_type']) ?>)</option><?php endforeach; ?>
                                </select>
                            </td>
                            <td><input type="text" name="line_description[]" class="form-control"></td>
                            <td><input type="number" step="0.01" min="0" name="debit[]" class="form-control num je-dr" value="0.00"></td>
                            <td><input type="number" step="0.01" min="0" name="credit[]" class="form-control num je-cr" value="0.00"></td>
                        </tr>
                    <?php endfor; ?>
                    </tbody>
                    <tfoot><tr><td colspan="2" class="d-flex justify-between align-center"><button type="button" id="addJeLineBtn" class="btn btn-outline btn-sm">+ Add Line</button><strong>TOTAL</strong></td><td class="num" id="jeTotalDr">0.00</td><td class="num" id="jeTotalCr">0.00</td></tr></tfoot>
                </table>
            </div>
            <button type="submit" class="btn btn-primary">Post Journal Entry</button>
        </form>
    </div>
</div>

<?php elseif ($tab === 'gl'): ?>
<div class="card">
    <form method="get" action="/accounting" class="filter-bar">
        <input type="hidden" name="tab" value="gl">
        <select name="account_id" class="form-control" style="min-width:260px;">
            <?php foreach ($accounts as $a): ?><option value="<?= (int) $a['id'] ?>" <?= (int) $glAccountId === (int) $a['id'] ? 'selected' : '' ?>><?= e($a['code'] . ' — ' . $a['name']) ?></option><?php endforeach; ?>
        </select>
        <input type="date" name="from" class="form-control" value="<?= e($glFrom) ?>">
        <input type="date" name="to" class="form-control" value="<?= e($glTo) ?>">
        <button type="submit" class="btn btn-dark btn-sm">Load Ledger</button>
    </form>
    <?php if ($ledger && $ledger['account']): ?>
    <div class="card-body p-0 table-responsive">
        <table class="erp-table">
            <thead><tr><th>Date</th><th>Entry #</th><th>Description</th><th class="num">Debit</th><th class="num">Credit</th><th class="num">Running Balance</th></tr></thead>
            <tbody>
                <tr><td colspan="5" class="fw-600">Opening Balance</td><td class="num fw-600"><?= money($ledger['opening']) ?></td></tr>
                <?php foreach ($ledger['lines'] as $l): ?>
                <tr>
                    <td><?= fmt_date($l['entry_date']) ?></td>
                    <td><a href="/accounting/journals/<?= (int) $l['journal_entry_id'] ?>" class="mono"><?= e($l['entry_number']) ?></a></td>
                    <td><?= e($l['description']) ?></td>
                    <td class="num"><?= (float) $l['debit'] > 0 ? money($l['debit']) : '—' ?></td>
                    <td class="num"><?= (float) $l['credit'] > 0 ? money($l['credit']) : '—' ?></td>
                    <td class="num fw-600"><?= money($l['running_balance']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot><tr><td colspan="5">Closing Balance</td><td class="num"><?= money($ledger['closing']) ?></td></tr></tfoot>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php elseif ($tab === 'tb'): ?>
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Trial Balance (As of <?= fmt_date($tb['as_of']) ?>)</h2>
        <?= $tb['balanced'] ? '<span class="badge badge-success">DEBITS = CREDITS (BALANCED)</span>' : '<span class="badge badge-danger">OUT OF BALANCE</span>' ?>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="erp-table">
            <thead><tr><th>Code</th><th>Account Name</th><th>Category</th><th class="num">Debit Balance</th><th class="num">Credit Balance</th></tr></thead>
            <tbody>
            <?php foreach ($tb['lines'] as $l): ?>
                <tr>
                    <td class="mono"><?= e($l['code']) ?></td>
                    <td><?= e($l['name']) ?></td>
                    <td><?= ucfirst((string) $l['account_type']) ?></td>
                    <td class="num"><?= (float) $l['debit'] > 0 ? money($l['debit']) : '—' ?></td>
                    <td class="num"><?= (float) $l['credit'] > 0 ? money($l['credit']) : '—' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr><td colspan="3">TOTAL</td><td class="num"><?= money($tb['total_debit']) ?></td><td class="num"><?= money($tb['total_credit']) ?></td></tr></tfoot>
        </table>
    </div>
</div>

<?php elseif ($tab === 'cashbook'): ?>
<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2 class="card-title">Cash Book (Account 1000)</h2><strong>Closing: <?= money($cashBook['closing'] ?? 0) ?></strong></div>
        <div class="card-body p-0 table-responsive">
            <table class="erp-table">
                <thead><tr><th>Date</th><th>Ref</th><th>Particulars</th><th class="num">Debit</th><th class="num">Credit</th><th class="num">Balance</th></tr></thead>
                <tbody>
                <?php if (empty($cashBook['lines'])): ?><tr><td colspan="6" class="empty-state">No cash entries in period.</td></tr>
                <?php else: foreach ($cashBook['lines'] as $l): ?>
                    <tr><td><?= fmt_date($l['entry_date']) ?></td><td class="mono"><?= e($l['entry_number']) ?></td><td><?= e($l['description']) ?></td><td class="num"><?= money($l['debit']) ?></td><td class="num"><?= money($l['credit']) ?></td><td class="num fw-600"><?= money($l['running_balance']) ?></td></tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Bank Book (Account 1100)</h2><strong>Closing: <?= money($bankBook['closing'] ?? 0) ?></strong></div>
        <div class="card-body p-0 table-responsive">
            <table class="erp-table">
                <thead><tr><th>Date</th><th>Ref</th><th>Particulars</th><th class="num">Debit</th><th class="num">Credit</th><th class="num">Balance</th></tr></thead>
                <tbody>
                <?php if (empty($bankBook['lines'])): ?><tr><td colspan="6" class="empty-state">No bank entries in period.</td></tr>
                <?php else: foreach ($bankBook['lines'] as $l): ?>
                    <tr><td><?= fmt_date($l['entry_date']) ?></td><td class="mono"><?= e($l['entry_number']) ?></td><td><?= e($l['description']) ?></td><td class="num"><?= money($l['debit']) ?></td><td class="num"><?= money($l['credit']) ?></td><td class="num fw-600"><?= money($l['running_balance']) ?></td></tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php elseif ($tab === 'periods'): ?>
<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2 class="card-title">Accounting Periods</h2></div>
        <div class="card-body p-0 table-responsive">
            <table class="erp-table">
                <thead><tr><th>Period</th><th>Start</th><th>End</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($periods as $pr): ?>
                    <tr>
                        <td class="fw-600"><?= e($pr['name']) ?></td>
                        <td><?= fmt_date($pr['start_date']) ?></td>
                        <td><?= fmt_date($pr['end_date']) ?></td>
                        <td><?= status_badge((string) $pr['status']) ?></td>
                        <td>
                            <?php if (can('accounting.periods')): ?>
                                <form method="post" action="/accounting/periods/<?= (int) $pr['id'] ?>/toggle" style="margin:0;">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-sm <?= $pr['status'] === 'open' ? 'btn-danger' : 'btn-success' ?>"><?= $pr['status'] === 'open' ? 'Close Period' : 'Re-open' ?></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if (can('accounting.periods')): ?>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Add Accounting Period</h2></div>
        <div class="card-body">
            <form method="post" action="/accounting/periods">
                <?= csrf_field() ?>
                <div class="form-group"><label>Period Name *</label><input type="text" name="name" class="form-control" required placeholder="FY 2027-28"></div>
                <div class="form-grid">
                    <div class="form-group"><label>Start Date *</label><input type="date" name="start_date" class="form-control" required></div>
                    <div class="form-group"><label>End Date *</label><input type="date" name="end_date" class="form-control" required></div>
                </div>
                <button type="submit" class="btn btn-primary">Create Period</button>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php else: ?>
<div class="card">
    <div class="card-header"><h2 class="card-title">Posted Journal Entries</h2></div>
    <div class="card-body p-0 table-responsive">
        <table class="erp-table">
            <thead><tr><th>Entry #</th><th>Date</th><th>Source</th><th>Description</th><th class="num">Total Debit</th><th class="num">Total Credit</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php if (empty($entries['data'])): ?><tr><td colspan="8" class="empty-state">No journal entries yet.</td></tr>
            <?php else: foreach ($entries['data'] as $je): ?>
                <tr>
                    <td><a href="/accounting/journals/<?= (int) $je['id'] ?>" class="mono fw-600"><?= e($je['entry_number']) ?></a></td>
                    <td><?= fmt_date($je['entry_date']) ?></td>
                    <td><span class="badge badge-info"><?= e($je['reference_type'] ?: 'manual') ?></span></td>
                    <td><?= e($je['description']) ?></td>
                    <td class="num"><?= money($je['total_debit']) ?></td>
                    <td class="num"><?= money($je['total_credit']) ?></td>
                    <td><?= status_badge((string) $je['status']) ?></td>
                    <td><a href="/accounting/journals/<?= (int) $je['id'] ?>" class="btn btn-outline btn-sm">Inspect</a></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?= \App\Core\View::partial('pagination', ['paged' => $entries]) ?>
</div>
<?php endif; ?>
