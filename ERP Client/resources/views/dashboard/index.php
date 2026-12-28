<div class="page-header">
    <div>
        <h1 class="page-title">Financial Overview Dashboard</h1>
        <p class="page-subtitle">Real-time metrics computed strictly from posted double-entry ledger records (<?= e(fmt_date($from)) ?> – <?= e(fmt_date($to)) ?>)</p>
    </div>
    <form method="get" action="/dashboard" class="page-actions">
        <select name="period" class="form-control" style="width:auto;" onchange="if(this.value!=='custom')this.form.submit()">
            <option value="today" <?= $period === 'today' ? 'selected' : '' ?>>Today</option>
            <option value="this_week" <?= $period === 'this_week' ? 'selected' : '' ?>>This Week</option>
            <option value="this_month" <?= $period === 'this_month' ? 'selected' : '' ?>>This Month</option>
            <option value="this_quarter" <?= $period === 'this_quarter' ? 'selected' : '' ?>>This Quarter</option>
            <option value="this_year" <?= $period === 'this_year' ? 'selected' : '' ?>>This Year</option>
            <option value="custom" <?= $period === 'custom' ? 'selected' : '' ?>>Custom Range</option>
        </select>
        <input type="date" name="from" class="form-control" style="width:auto;" value="<?= e($from) ?>">
        <input type="date" name="to" class="form-control" style="width:auto;" value="<?= e($to) ?>">
        <button type="submit" class="btn btn-primary btn-sm">Apply</button>
    </form>
</div>

<!-- ROW 1: CORE P&L & BANK KPIs -->
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-accent acc-blue">&#8377;</div>
        <div class="kpi-label">Total Revenue</div>
        <div class="kpi-value"><?= money($kpis['revenue']) ?></div>
        <div class="kpi-meta">This Month: <?= money($kpis['month_income']) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-accent acc-red">&#8595;</div>
        <div class="kpi-label">Total Expenses</div>
        <div class="kpi-value"><?= money($kpis['expenses']) ?></div>
        <div class="kpi-meta">This Month: <?= money($kpis['month_exp']) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-accent acc-green">&#9650;</div>
        <div class="kpi-label">Net Profit</div>
        <div class="kpi-value <?= (float) $kpis['net_profit'] >= 0 ? 'text-success' : 'text-danger' ?>"><?= money($kpis['net_profit']) ?></div>
        <div class="kpi-meta">From posted GL revenue &minus; expenses</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-accent acc-purple">&#127974;</div>
        <div class="kpi-label">Bank Balance</div>
        <div class="kpi-value"><?= money($kpis['bank_balance']) ?></div>
        <div class="kpi-meta">Across all active bank accounts</div>
    </div>
</div>

<!-- ROW 2: AR / AP / INVOICES / QUOTATIONS -->
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-accent acc-amber">&#9203;</div>
        <div class="kpi-label">Outstanding Receivables</div>
        <div class="kpi-value"><?= money($kpis['receivables']) ?></div>
        <div class="kpi-meta"><?= (int) $kpis['unpaid_inv'] ?> unpaid / <?= (int) $kpis['overdue_inv'] ?> overdue</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-accent acc-slate">&#128179;</div>
        <div class="kpi-label">Outstanding Payables</div>
        <div class="kpi-value"><?= money($kpis['payables']) ?></div>
        <div class="kpi-meta">Open vendor bills</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-accent acc-green">&#10004;</div>
        <div class="kpi-label">Paid vs Unpaid Invoices</div>
        <div class="kpi-value"><?= (int) $kpis['paid_inv'] ?> <span style="font-size:15px;font-weight:500;color:#64748b">/ <?= (int) $kpis['unpaid_inv'] ?> open</span></div>
        <div class="kpi-meta">Verified by completed payments</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-accent acc-blue">&#128196;</div>
        <div class="kpi-label">Pending Quotations</div>
        <div class="kpi-value"><?= (int) $kpis['pending_quot'] ?></div>
        <div class="kpi-meta">Awaiting client acceptance</div>
    </div>
</div>

<!-- CHARTS: ALL 6 MANDATORY FINANCIAL CHARTS -->
<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2 class="card-title">Monthly Revenue Chart</h2></div>
        <div class="card-body"><div class="chart-box"><canvas id="chartMonthlyRev"></canvas></div></div>
    </div>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Monthly Expense Chart</h2></div>
        <div class="card-body"><div class="chart-box"><canvas id="chartMonthlyExp"></canvas></div></div>
    </div>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Income vs Expense Chart</h2></div>
        <div class="card-body"><div class="chart-box"><canvas id="chartIncVsExp"></canvas></div></div>
    </div>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Profit &amp; Loss Chart</h2></div>
        <div class="card-body"><div class="chart-box"><canvas id="chartPnl"></canvas></div></div>
    </div>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Revenue Trends</h2></div>
        <div class="card-body"><div class="chart-box"><canvas id="chartRevTrend"></canvas></div></div>
    </div>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Payment Status Chart</h2></div>
        <div class="card-body"><div class="chart-box"><canvas id="chartPayStatus"></canvas></div></div>
    </div>
</div>

<!-- RECENT ACTIVITY -->
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Recent Invoices</h2>
            <a href="/invoices" class="btn btn-outline btn-sm">View All</a>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="erp-table">
                <thead><tr><th>Invoice #</th><th>Customer</th><th class="num">Total</th><th class="num">Due</th><th>Status</th></tr></thead>
                <tbody>
                <?php if (empty($recentInvoices)): ?>
                    <tr><td colspan="5" class="empty-state">No invoices recorded yet.</td></tr>
                <?php else: foreach ($recentInvoices as $inv): ?>
                    <tr>
                        <td><a href="/invoices/<?= (int) $inv['id'] ?>" class="fw-600"><?= e($inv['invoice_number']) ?></a></td>
                        <td><?= e($inv['customer_name']) ?></td>
                        <td class="num"><?= money($inv['grand_total']) ?></td>
                        <td class="num"><?= money($inv['outstanding_amount']) ?></td>
                        <td><?= status_badge((string) $inv['status']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Recent Payments</h2>
            <a href="/payments" class="btn btn-outline btn-sm">View All</a>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="erp-table">
                <thead><tr><th>Payment #</th><th>Party</th><th>Method</th><th class="num">Amount</th><th>Status</th></tr></thead>
                <tbody>
                <?php if (empty($recentPayments)): ?>
                    <tr><td colspan="5" class="empty-state">No payments recorded yet.</td></tr>
                <?php else: foreach ($recentPayments as $p): ?>
                    <tr>
                        <td><a href="/payments/<?= (int) $p['id'] ?>" class="fw-600"><?= e($p['payment_number']) ?></a></td>
                        <td><?= e($p['payment_type'] === 'customer' ? ($p['customer_name'] ?? 'Customer') : ($p['vendor_name'] ?? 'Vendor')) ?></td>
                        <td><?= e(ucwords(str_replace('_', ' ', (string) $p['payment_method']))) ?></td>
                        <td class="num fw-600 <?= $p['payment_type'] === 'customer' ? 'text-success' : 'text-danger' ?>"><?= money($p['amount']) ?></td>
                        <td><?= status_badge((string) $p['status']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const labels = <?= json_encode($charts['labels']) ?>;
    const rev = <?= json_encode($charts['revenue']) ?>;
    const exp = <?= json_encode($charts['expense']) ?>;
    const prof = <?= json_encode($charts['profit']) ?>;
    const statusRaw = <?= json_encode($charts['status']) ?>;

    function renderAll() {
        ErpCharts.barChart('chartMonthlyRev', labels, [{ label: 'Revenue', color: '#2563eb', data: rev }]);
        ErpCharts.barChart('chartMonthlyExp', labels, [{ label: 'Expenses', color: '#dc2626', data: exp }]);
        ErpCharts.barChart('chartIncVsExp', labels, [
            { label: 'Income', color: '#059669', data: rev },
            { label: 'Expense', color: '#f59e0b', data: exp }
        ]);
        ErpCharts.lineChart('chartPnl', labels, [
            { label: 'Net Profit / Loss', color: '#7c3aed', fill: 'rgba(124,58,237,0.10)', data: prof }
        ]);
        ErpCharts.lineChart('chartRevTrend', labels, [
            { label: 'Revenue Trend', color: '#0284c7', fill: 'rgba(2,132,199,0.10)', data: rev }
        ]);
        const colors = { paid: '#059669', partially_paid: '#d97706', overdue: '#dc2626', sent: '#2563eb', draft: '#94a3b8', cancelled: '#475569' };
        ErpCharts.doughnutChart('chartPayStatus', statusRaw.map(s => ({
            label: s.status.replace('_', ' ').toUpperCase(),
            value: Number(s.cnt),
            color: colors[s.status] || '#64748b'
        })));
    }
    renderAll();
    window.addEventListener('resize', renderAll);
});
</script>
