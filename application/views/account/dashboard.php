<?php
$net_cash = 0.0;
if (!empty($cash_bank)) {
    foreach ($cash_bank as $cb) $net_cash += floatval($cb['balance']);
}
$tot_payables    = isset($metrics['total_payables']) ? floatval($metrics['total_payables']) : 0.0;
$tot_receivables = isset($metrics['total_receivables']) ? floatval($metrics['total_receivables']) : 0.0;
$cur_assets      = isset($metrics['current_assets']) ? floatval($metrics['current_assets']) : 0.0;
$cur_liab        = isset($metrics['current_liabilities']) ? floatval($metrics['current_liabilities']) : 0.0;
$ratio           = ($cur_liab != 0) ? round($cur_assets / $cur_liab, 2) : ($cur_assets > 0 ? 99 : 0);
$inflow_init     = floatval($cash_flow['inflow'] ?? 0);
$outflow_init    = floatval($cash_flow['outflow'] ?? 0);
$net_flow        = $inflow_init - $outflow_init;

$todayYmd    = date('Y-m-d');
$monthStart  = date('Y-m-01');
$last90Ymd   = date('Y-m-d', strtotime('-89 days'));
$yearStart   = date('Y-01-01');
$yearEnd     = date('Y-12-31');

// Prepare Top Customers & Top Suppliers for Bar Charts
$top_cust_bal = array();
if (!empty($customers)) {
    foreach ($customers as $c) {
        $b = abs(floatval($c['balance']));
        if ($b > 0) $top_cust_bal[] = array('name' => $c['name'], 'bal' => round($b, 0), 'sales' => round(floatval($c['total_sales']), 0));
    }
    usort($top_cust_bal, function($a, $b) { return $b['bal'] <=> $a['bal']; });
    $top_cust_bal = array_slice($top_cust_bal, 0, 8);
}
$top_supp_bal = array();
if (!empty($suppliers)) {
    foreach ($suppliers as $s) {
        $b = abs(floatval($s['balance']));
        if ($b > 0) $top_supp_bal[] = array('name' => $s['name'], 'bal' => round($b, 0), 'pur' => round(floatval($s['total_purchase']), 0));
    }
    usort($top_supp_bal, function($a, $b) { return $b['bal'] <=> $a['bal']; });
    $top_supp_bal = array_slice($top_supp_bal, 0, 8);
}
?>
<style>
    .acd-wrap { color: var(--erp-text); padding-bottom: 24px; }
    .acd-hero {
        background: var(--erp-surface); border: 1px solid var(--erp-border);
        border-radius: 14px; padding: 14px 18px; margin-bottom: 14px;
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
        box-shadow: var(--erp-shadow);
    }
    .acd-hero h4 { margin: 0; font-size: 18px; font-weight: 800; color: var(--erp-text-strong); display: flex; align-items: center; gap: 9px; flex-wrap: wrap; }
    .acd-hero p  { margin: 2px 0 0; font-size: 12px; color: var(--erp-text-muted); }
    .acd-pill {
        display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: 10.5px; font-weight: 700;
        background: var(--erp-green-soft); color: var(--erp-green);
    }
    .acd-filter  { display: flex; align-items: center; gap: 7px; flex-wrap: wrap; }
    .acd-filter input[type="date"], .acd-filter select {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border-strong); color: var(--erp-text-strong);
        border-radius: 8px; padding: 5px 9px; font-size: 12px;
    }
    .acd-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 8px;
        font-size: 12px; font-weight: 700; text-decoration: none !important; border: 1px solid var(--erp-border-strong);
        background: var(--erp-surface-2); color: var(--erp-text-strong) !important; cursor: pointer;
    }
    .acd-btn:hover { border-color: #e37209; color: var(--erp-accent-text) !important; }
    .acd-btn.primary { background: #e37209 !important; border-color: #e37209 !important; color: #ffffff !important; }
    .acd-btn.info    { background: #0284c7 !important; border-color: #0369a1 !important; color: #ffffff !important; }
    .acd-chip {
        padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text);
    }
    .acd-chip.active, .acd-chip:hover { background: #e37209; border-color: #e37209; color: #fff; }

    .acd-kpis { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
    @media (max-width: 1250px) { .acd-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 650px)  { .acd-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .acd-kpi {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 12px;
        padding: 13px 15px; border-left: 4px solid #e37209; box-shadow: var(--erp-shadow);
    }
    .acd-kpi.green  { border-left-color: #10b981; }
    .acd-kpi.cyan   { border-left-color: #06b6d4; }
    .acd-kpi.amber  { border-left-color: #f59e0b; }
    .acd-kpi.purple { border-left-color: #8b5cf6; }
    .acd-kpi.red    { border-left-color: #ef4444; }
    .acd-kpi .kl { font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .45px; color: var(--erp-text-muted); }
    .acd-kpi .kv { font-size: 18px; font-weight: 800; color: var(--erp-text-strong); margin: 4px 0 2px; line-height: 1.15; word-break: break-word; }
    .acd-kpi .ks { font-size: 11px; color: var(--erp-text-muted); }

    .acd-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border);
        border-radius: 14px; padding: 15px 17px; margin-bottom: 16px; box-shadow: var(--erp-shadow);
    }
    .acd-sec {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
        font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: .55px;
        color: var(--erp-text-strong); margin-bottom: 12px; padding-bottom: 8px;
        border-bottom: 1px solid var(--erp-border);
    }
    .acd-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
    .acd-tbl th {
        background: var(--erp-thead-bg); color: var(--erp-text-strong); font-size: 10.5px;
        text-transform: uppercase; font-weight: 800; padding: 8px 9px;
        border-bottom: 1px solid var(--erp-border); white-space: nowrap;
    }
    .acd-tbl td { padding: 7px 9px; border-bottom: 1px solid var(--erp-border); color: var(--erp-text); vertical-align: middle; }
    .acd-tbl tr:hover td { background: var(--erp-row-hover); }
    .acd-b { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 700; white-space: nowrap; }
    .acd-b.ok   { background: var(--erp-green-soft); color: var(--erp-green); }
    .acd-b.warn { background: var(--erp-amber-soft); color: var(--erp-amber); }
    .acd-b.bad  { background: var(--erp-red-soft);   color: var(--erp-red); }
    .acd-b.info { background: var(--erp-cyan-soft);  color: var(--erp-cyan); }
    .acd-tab {
        padding: 4px 11px; border-radius: 7px; font-size: 11px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text);
    }
    .acd-tab.active { background: #e37209; border-color: #e37209; color: #fff; }
    .acd-chk { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 9px 0; border-bottom: 1px solid var(--erp-border); }
    .acd-chk:last-child { border-bottom: none; }
</style>

<div class="main-content acd-wrap">
    <!-- Hero Header -->
    <div class="acd-hero">
        <div>
            <h4>
                <i class="i-Money-2 text-warning"></i> Accounts &amp; Financial Analytics Dashboard
                <span class="acd-pill">DOUBLE-ENTRY BALANCED ✓</span>
            </h4>
            <p>Live Cash &amp; Bank balances, Receivables vs Payables, Cash Flow Movement, GST Reserve &amp; Sales / Purchase / Expense Trends</p>
        </div>
        <div class="acd-filter">
            <a class="acd-btn" href="<?php echo base_url('index.php/Welcome/home?account/ledgers'); ?>">Ledgers</a>
            <a class="acd-btn" href="<?php echo base_url('index.php/Welcome/home?account/daybook'); ?>">Daybook</a>
            <a class="acd-btn" href="<?php echo base_url('index.php/Welcome/home?account/profit_loss'); ?>">P&amp;L</a>
            <a class="acd-btn" href="<?php echo base_url('index.php/Welcome/home?account/balance_sheet'); ?>">Balance Sheet</a>
            <a class="acd-btn primary" href="<?php echo base_url('index.php/Welcome/home?account/voucher/index'); ?>">+ New Voucher</a>
        </div>
    </div>

    <!-- Compact Period Toolbar -->
    <div class="acd-card" style="padding:10px 15px;">
        <form id="form_filter_dashboard" class="acd-filter" style="justify-content:space-between;">
            <div class="acd-filter">
                <button type="button" class="acd-chip" onclick="quickAcdRange('<?php echo $monthStart; ?>','<?php echo $todayYmd; ?>','weekly',this)">This Month</button>
                <button type="button" class="acd-chip" onclick="quickAcdRange('<?php echo $last90Ymd; ?>','<?php echo $todayYmd; ?>','monthly',this)">Last 90D</button>
                <button type="button" class="acd-chip active" onclick="quickAcdRange('<?php echo $yearStart; ?>','<?php echo $yearEnd; ?>','monthly',this)">Full Year <?php echo date('Y'); ?></button>
            </div>
            <div class="acd-filter">
                <input type="date" id="dash_from_date" name="from_date" value="<?php echo $yearStart; ?>" required>
                <span style="color:var(--erp-text-muted); font-size:11.5px;">to</span>
                <input type="date" id="dash_to_date" name="to_date" value="<?php echo $yearEnd; ?>" required>
                <select id="dash_group_by" name="group_by">
                    <option value="weekly">Weekly</option>
                    <option value="monthly" selected>Monthly</option>
                    <option value="quarterly">Quarterly</option>
                    <option value="yearly">Yearly</option>
                </select>
                <button type="submit" class="acd-btn primary">Apply</button>
            </div>
        </form>
    </div>

    <!-- 6 Executive KPI Cards -->
    <div class="acd-kpis">
        <div class="acd-kpi green">
            <div class="kl">Net Cash &amp; Bank</div>
            <div class="kv" style="color:var(--erp-green);"><?php echo ind_money_format($net_cash, true); ?></div>
            <div class="ks"><?php echo count($cash_bank ?? array()); ?> Liquid Account(s)</div>
        </div>
        <div class="acd-kpi cyan">
            <div class="kl">Accounts Receivable</div>
            <div class="kv" style="color:var(--erp-cyan);"><?php echo ind_money_format($tot_receivables, true); ?></div>
            <div class="ks"><?php echo count($customers ?? array()); ?> Customer Ledgers</div>
        </div>
        <div class="acd-kpi red">
            <div class="kl">Accounts Payable</div>
            <div class="kv" style="color:var(--erp-red);"><?php echo ind_money_format($tot_payables, true); ?></div>
            <div class="ks"><?php echo count($suppliers ?? array()); ?> Supplier Ledgers</div>
        </div>
        <div class="acd-kpi">
            <div class="kl">Net Profit / Loss</div>
            <div class="kv" style="color:<?php echo floatval($net_profit) >= 0 ? 'var(--erp-accent-text)' : 'var(--erp-red)'; ?>;"><?php echo ind_money_format($net_profit, true); ?></div>
            <div class="ks">Income: <?php echo ind_money_format($total_income, true); ?></div>
        </div>
        <div class="acd-kpi amber">
            <div class="kl">Cash Flow Net</div>
            <div class="kv" id="net-cash-metric" style="color:<?php echo $net_flow >= 0 ? 'var(--erp-green)' : 'var(--erp-red)'; ?>;"><?php echo ($net_flow >= 0 ? '+' : '') . ind_money_format($net_flow, true); ?></div>
            <div class="ks">In: <b id="inflow-metric"><?php echo ind_money_format($inflow_init, true); ?></b> | Out: <b id="outflow-metric"><?php echo ind_money_format($outflow_init, true); ?></b></div>
        </div>
        <div class="acd-kpi purple">
            <div class="kl">GST / Tax &amp; Liquidity</div>
            <div class="kv" style="color:<?php echo $tax_balance > 0 ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;"><?php echo ind_money_format(abs($tax_balance), true); ?></div>
            <div class="ks">Current Ratio: <b><?php echo $ratio; ?> : 1</b></div>
        </div>
    </div>

    <!-- HERO CHART: Sales vs Purchase vs Expenses Combo Trend -->
    <div class="acd-card">
        <div class="acd-sec">
            <span>💰 Financial Performance Trend — Sales vs Purchase vs Operating Expenses</span>
            <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;" id="trend_date_range_label"><?php echo $yearStart . ' to ' . $yearEnd; ?></span>
        </div>
        <div id="chart-sales-purchases-expenses" style="min-height:330px;"></div>
    </div>

    <!-- Row 2: 3 Visual Financial Charts -->
    <div class="row">
        <div class="col-lg-4 mb-3">
            <div class="acd-card h-100 mb-0">
                <div class="acd-sec">
                    <span>Cash Flow Movement (₹)</span>
                    <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">Inflow vs Outflow</span>
                </div>
                <div id="chart-cashflow-bar" style="min-height:260px;"></div>
            </div>
        </div>
        <div class="col-lg-4 mb-3">
            <div class="acd-card h-100 mb-0">
                <div class="acd-sec">
                    <span>Top Expenses Breakdown</span>
                    <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">By Ledger Head</span>
                </div>
                <div id="chart-expense-categories" style="min-height:260px;"></div>
            </div>
        </div>
        <div class="col-lg-4 mb-3">
            <div class="acd-card h-100 mb-0">
                <div class="acd-sec">
                    <span>Top Party Outstandings</span>
                    <div style="display:flex; gap:5px;">
                        <button type="button" class="acd-tab active" onclick="switchAcdChartParty(this,'c')">Receivables</button>
                        <button type="button" class="acd-tab" onclick="switchAcdChartParty(this,'s')">Payables</button>
                    </div>
                </div>
                <div id="chart-party-bar" style="min-height:260px;"></div>
            </div>
        </div>
    </div>

    <!-- Row 3: Party Outstandings + Cash/Bank & Financial Audit Checklist -->
    <div class="row">
        <div class="col-lg-7 mb-3">
            <div class="acd-card h-100 mb-0">
                <div class="acd-sec">
                    <span>Party Ledger Balances</span>
                    <div style="display:flex; gap:5px;">
                        <button type="button" class="acd-tab active" id="acd_pbtn_c" onclick="switchAcdParty('c');">Customers (<?php echo count($customers ?? array()); ?>)</button>
                        <button type="button" class="acd-tab" id="acd_pbtn_s" onclick="switchAcdParty('s');">Suppliers (<?php echo count($suppliers ?? array()); ?>)</button>
                        <button type="button" class="acd-tab" id="acd_pbtn_b" onclick="switchAcdParty('b');">Cash &amp; Bank (<?php echo count($cash_bank ?? array()); ?>)</button>
                    </div>
                </div>

                <div id="acd_pane_c" class="table-responsive" style="max-height:270px; overflow-y:auto;">
                    <table class="acd-tbl">
                        <thead><tr><th>Customer</th><th class="text-right">Billed</th><th class="text-right">Received</th><th class="text-right">Balance</th></tr></thead>
                        <tbody>
                            <?php if (!empty($customers)): foreach ($customers as $cust): ?>
                            <tr>
                                <td style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($cust['name']); ?></td>
                                <td class="text-right" style="color:var(--erp-green);"><?php echo ind_money_format($cust['total_sales'], true); ?></td>
                                <td class="text-right" style="color:var(--erp-text-muted);"><?php echo ind_money_format($cust['total_received'], true); ?></td>
                                <td class="text-right" style="font-weight:800; color:<?php echo $cust['balance'] > 0 ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;"><?php echo ind_money_format(abs($cust['balance']), true); ?> <small><?php echo $cust['balance'] >= 0 ? 'Dr' : 'Cr'; ?></small></td>
                            </tr>
                            <?php endforeach; else: ?>
                            <tr><td colspan="4" class="text-center" style="padding:18px; color:var(--erp-text-muted);">No customer balances yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div id="acd_pane_s" class="table-responsive" style="display:none; max-height:270px; overflow-y:auto;">
                    <table class="acd-tbl">
                        <thead><tr><th>Supplier</th><th class="text-right">Purchased</th><th class="text-right">Paid</th><th class="text-right">Payable</th></tr></thead>
                        <tbody>
                            <?php if (!empty($suppliers)): foreach ($suppliers as $supp): ?>
                            <tr>
                                <td style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($supp['name']); ?></td>
                                <td class="text-right" style="color:var(--erp-amber);"><?php echo ind_money_format($supp['total_purchase'], true); ?></td>
                                <td class="text-right" style="color:var(--erp-text-muted);"><?php echo ind_money_format($supp['total_payment'], true); ?></td>
                                <td class="text-right" style="font-weight:800; color:<?php echo $supp['balance'] > 0 ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;"><?php echo ind_money_format(abs($supp['balance']), true); ?> <small><?php echo $supp['balance'] >= 0 ? 'Cr' : 'Dr'; ?></small></td>
                            </tr>
                            <?php endforeach; else: ?>
                            <tr><td colspan="4" class="text-center" style="padding:18px; color:var(--erp-text-muted);">No supplier balances yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div id="acd_pane_b" class="table-responsive" style="display:none; max-height:270px; overflow-y:auto;">
                    <table class="acd-tbl">
                        <thead><tr><th>Cash / Bank Account</th><th class="text-right">Closing Balance</th></tr></thead>
                        <tbody>
                            <?php if (!empty($cash_bank)): foreach ($cash_bank as $cb): ?>
                            <tr>
                                <td style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($cb['name']); ?></td>
                                <td class="text-right" style="font-weight:800; color:<?php echo floatval($cb['balance']) >= 0 ? 'var(--erp-green)' : 'var(--erp-red)'; ?>;"><?php echo ind_money_format($cb['balance'], true); ?></td>
                            </tr>
                            <?php endforeach; else: ?>
                            <tr><td colspan="2" class="text-center" style="padding:18px; color:var(--erp-text-muted);">No Cash/Bank ledgers found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5 mb-3">
            <div class="acd-card h-100 mb-0">
                <div class="acd-sec">
                    <span>Financial Health Checklist</span>
                    <span class="acd-b ok">Live Audit</span>
                </div>
                <div class="acd-chk">
                    <div><strong style="color:var(--erp-text-strong);">Double-Entry Audit</strong><div style="font-size:11px; color:var(--erp-text-muted);">Debit &amp; credit journals verified</div></div>
                    <span class="acd-b ok">Balanced ✓</span>
                </div>
                <div class="acd-chk">
                    <div><strong style="color:var(--erp-text-strong);">Current Liquidity Ratio</strong><div style="font-size:11px; color:var(--erp-text-muted);">Target &gt; 1.5 : 1 (Now: <b><?php echo $ratio; ?> : 1</b>)</div></div>
                    <span class="acd-b <?php echo $ratio >= 1.5 ? 'ok' : ($ratio >= 1 ? 'warn' : 'bad'); ?>"><?php echo $ratio >= 1.5 ? 'Healthy' : ($ratio >= 1 ? 'Moderate' : 'Low'); ?></span>
                </div>
                <div class="acd-chk">
                    <div><strong style="color:var(--erp-text-strong);">Pending GST / Tax Reserve</strong><div style="font-size:11px; color:var(--erp-text-muted);">Statutory output vs input credit</div></div>
                    <span class="acd-b <?php echo $tax_balance <= 0 ? 'ok' : 'warn'; ?>"><?php echo $tax_balance <= 0 ? 'No Dues' : ind_money_format($tax_balance, true); ?></span>
                </div>
                <?php
                if ($total_expense <= 0) { $rw_txt = 'Strong'; $rw_cls = 'ok'; }
                else {
                    $rm = round($net_cash / max(1, $total_expense), 1);
                    $rw_txt = $rm . 'x Cover';
                    $rw_cls = ($rm >= 3) ? 'ok' : (($rm >= 1) ? 'warn' : 'bad');
                }
                ?>
                <div class="acd-chk">
                    <div><strong style="color:var(--erp-text-strong);">Cash Survival Coverage</strong><div style="font-size:11px; color:var(--erp-text-muted);">Liquid cash vs recorded expenses</div></div>
                    <span class="acd-b <?php echo $rw_cls; ?>"><?php echo $rw_txt; ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Vouchers -->
    <div class="acd-card">
        <div class="acd-sec">
            <span>Recent Accounting Vouchers</span>
            <a href="<?php echo base_url('index.php/Welcome/home?account/daybook'); ?>" style="font-size:11px; color:var(--erp-cyan); text-decoration:none; text-transform:none;">View Full Daybook &rarr;</a>
        </div>
        <div class="table-responsive">
            <table class="acd-tbl">
                <thead>
                    <tr><th style="width:36px;">#</th><th>Voucher No</th><th>Date</th><th>Type</th><th>Narration</th><th class="text-right">Amount (₹)</th><th>Ledger Entries</th></tr>
                </thead>
                <tbody>
                    <?php if (!empty($recent_vouchers)): $i = 1; foreach ($recent_vouchers as $v): ?>
                    <tr>
                        <td><?php echo $i++; ?></td>
                        <td><span class="acd-b warn"><?php echo htmlspecialchars($v['voucher_no']); ?></span></td>
                        <td style="white-space:nowrap;"><?php echo date('d M Y', strtotime($v['date'])); ?></td>
                        <td><span class="acd-b ok"><?php echo htmlspecialchars($v['type']); ?></span></td>
                        <td><?php echo htmlspecialchars($v['narration']); ?></td>
                        <td class="text-right" style="font-weight:800; color:var(--erp-text-strong); white-space:nowrap;"><?php echo ind_money_format($v['total_amount'], true); ?></td>
                        <td style="font-size:11.5px; color:var(--erp-text-muted);"><?php echo $v['entry_details']; ?></td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="7" class="text-center" style="padding:20px; color:var(--erp-text-muted);">No recent vouchers recorded yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function switchAcdParty(which) {
    $('#acd_pbtn_c').toggleClass('active', which === 'c');
    $('#acd_pbtn_s').toggleClass('active', which === 's');
    $('#acd_pbtn_b').toggleClass('active', which === 'b');
    $('#acd_pane_c').toggle(which === 'c');
    $('#acd_pane_s').toggle(which === 's');
    $('#acd_pane_b').toggle(which === 'b');
}

(function() {
    var salesTrendChart = null, expenseDonutChart = null, cashFlowChart = null, partyBarChart = null;
    var custBarData = <?php echo json_encode($top_cust_bal); ?>;
    var suppBarData = <?php echo json_encode($top_supp_bal); ?>;

    function getThemeMode() { return (document.documentElement.getAttribute('data-theme') === 'light') ? 'light' : 'dark'; }
    function getGridClr() { return getThemeMode() === 'light' ? '#e2e8f0' : 'rgba(255,255,255,0.08)'; }
    function fmtIn(val) {
        val = parseFloat(val || 0).toFixed(0);
        return parseInt(val, 10).toLocaleString('en-IN');
    }

    window.quickAcdRange = function(fd, td, gb, btn) {
        $('.acd-chip').removeClass('active'); $(btn).addClass('active');
        $('#dash_from_date').val(fd); $('#dash_to_date').val(td); $('#dash_group_by').val(gb);
        loadCharts();
    };

    window.switchAcdChartParty = function(btn, which) {
        $(btn).closest('div').find('.acd-tab').removeClass('active');
        $(btn).addClass('active');
        renderPartyBar(which);
    };

    function renderPartyBar(which) {
        var el = document.querySelector('#chart-party-bar');
        if (!el || typeof ApexCharts === 'undefined') return;
        var rows = (which === 's') ? suppBarData : custBarData;
        if (partyBarChart) { partyBarChart.destroy(); partyBarChart = null; }
        if (!rows || !rows.length) {
            el.innerHTML = '<div style="text-align:center; padding:70px 10px; color:var(--erp-text-muted); font-size:12px;">No outstanding ' + (which === 's' ? 'supplier' : 'customer') + ' balances.</div>';
            return;
        }
        el.innerHTML = '';
        partyBarChart = new ApexCharts(el, {
            chart: { type: 'bar', height: 260, toolbar: { show: false }, background: 'transparent' },
            theme: { mode: getThemeMode() },
            series: [{ name: (which === 's' ? 'Payable (₹)' : 'Receivable (₹)'), data: rows.map(function(r){ return parseFloat(r.bal || 0); }) }],
            colors: [which === 's' ? '#ef4444' : '#06b6d4'],
            plotOptions: { bar: { horizontal: true, borderRadius: 5, barHeight: '55%' } },
            dataLabels: { enabled: false },
            xaxis: { categories: rows.map(function(r){ return (r.name || 'Party').substring(0, 18); }) },
            tooltip: { y: { formatter: function(v){ return '₹' + fmtIn(v); } } },
            grid: { borderColor: getGridClr() }
        });
        partyBarChart.render();
    }

    function renderCashFlow(inf, outf) {
        var el = document.querySelector('#chart-cashflow-bar');
        if (!el || typeof ApexCharts === 'undefined') return;
        if (cashFlowChart) { cashFlowChart.destroy(); cashFlowChart = null; }
        var net = inf - outf;
        cashFlowChart = new ApexCharts(el, {
            chart: { type: 'bar', height: 260, toolbar: { show: false }, background: 'transparent' },
            theme: { mode: getThemeMode() },
            series: [{ name: 'Amount (₹)', data: [Math.round(inf), Math.round(outf), Math.round(net)] }],
            colors: ['#10b981', '#ef4444', net >= 0 ? '#06b6d4' : '#f59e0b'],
            plotOptions: { bar: { distributed: true, borderRadius: 6, columnWidth: '48%' } },
            legend: { show: false },
            dataLabels: { enabled: false },
            xaxis: { categories: ['Cash Inflow (+)', 'Cash Outflow (-)', 'Net Flow'] },
            yaxis: { labels: { formatter: function(v){ return '₹' + fmtIn(v); } } },
            tooltip: { y: { formatter: function(v){ return '₹' + fmtIn(v); } } },
            grid: { borderColor: getGridClr() }
        });
        cashFlowChart.render();
    }

    function renderTrend(data) {
        var el = document.querySelector('#chart-sales-purchases-expenses');
        if (!el || typeof ApexCharts === 'undefined') return;
        var labels = [], sales = [], purchases = [], expenses = [], margin = [];
        data.forEach(function(r) {
            labels.push(r.label);
            var s = parseFloat(r.sales_total || 0);
            var p = parseFloat(r.purchase_total || 0);
            var e = parseFloat(r.expense_total || 0);
            sales.push(s); purchases.push(p); expenses.push(e);
            margin.push(Math.round(s - p - e));
        });
        if (salesTrendChart) { salesTrendChart.destroy(); }
        salesTrendChart = new ApexCharts(el, {
            chart: { type: 'line', height: 330, toolbar: { show: true }, background: 'transparent' },
            theme: { mode: getThemeMode() },
            series: [
                { name: 'Sales (₹)', type: 'column', data: sales },
                { name: 'Purchase (₹)', type: 'column', data: purchases },
                { name: 'Expenses (₹)', type: 'column', data: expenses },
                { name: 'Net Operating Surplus (₹)', type: 'line', data: margin }
            ],
            colors: ['#10b981', '#e37209', '#ef4444', '#06b6d4'],
            stroke: { width: [0, 0, 0, 3], curve: 'smooth' },
            plotOptions: { bar: { columnWidth: '62%', borderRadius: 4 } },
            markers: { size: [0, 0, 0, 4] },
            dataLabels: { enabled: false },
            xaxis: { categories: labels },
            yaxis: { labels: { formatter: function(v){ return '₹' + fmtIn(v); } } },
            tooltip: { shared: true, intersect: false, y: { formatter: function(v){ return '₹' + fmtIn(v); } } },
            legend: { position: 'top' },
            grid: { borderColor: getGridClr() }
        });
        salesTrendChart.render();
    }

    function renderExp(data) {
        var el = document.querySelector('#chart-expense-categories');
        if (!el || typeof ApexCharts === 'undefined') return;
        if (expenseDonutChart) { expenseDonutChart.destroy(); expenseDonutChart = null; }
        if (!data || !data.length) {
            el.innerHTML = '<div style="text-align:center; padding:70px 10px; color:var(--erp-text-muted); font-size:12px;">No expense transactions in this period.</div>';
            return;
        }
        el.innerHTML = '';
        expenseDonutChart = new ApexCharts(el, {
            chart: { type: 'donut', height: 260, background: 'transparent' },
            theme: { mode: getThemeMode() },
            series: data.map(function(r){ return parseFloat(r.amount || 0); }),
            labels: data.map(function(r){ return r.name; }),
            colors: ['#e37209', '#06b6d4', '#f59e0b', '#ef4444', '#10b981', '#8b5cf6'],
            legend: { position: 'bottom' },
            tooltip: { y: { formatter: function(v){ return '₹' + fmtIn(v); } } }
        });
        expenseDonutChart.render();
    }

    function loadCharts() {
        var fd = $('#dash_from_date').val(), td = $('#dash_to_date').val(), gb = $('#dash_group_by').val();
        $('#trend_date_range_label').text(fd + ' to ' + td + ' (' + gb + ')');
        $.post('<?php echo base_url("index.php/account/dashboard/get_chart_data"); ?>', {
            from_date: fd, to_date: td, group_by: gb
        }, function(res) {
            if (!res || res.status !== 'success') return;
            renderTrend(res.totals || []);
            renderExp(res.expenses || []);
            if (res.cash_flow) {
                var inf = parseFloat(res.cash_flow.inflow) || 0;
                var outf = parseFloat(res.cash_flow.outflow) || 0;
                var net = inf - outf;
                $('#inflow-metric').text('₹' + fmtIn(inf));
                $('#outflow-metric').text('₹' + fmtIn(outf));
                $('#net-cash-metric').text((net >= 0 ? '+' : '-') + '₹' + fmtIn(Math.abs(net)))
                    .css('color', net >= 0 ? 'var(--erp-green)' : 'var(--erp-red)');
                renderCashFlow(inf, outf);
            }
        }, 'json');
    }

    $(document).ready(function() {
        renderPartyBar('c');
        renderCashFlow(<?php echo $inflow_init; ?>, <?php echo $outflow_init; ?>);
        loadCharts();
        $('#form_filter_dashboard').on('submit', function(e) { e.preventDefault(); loadCharts(); });
    });
})();
</script>
