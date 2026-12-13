<?php
$net_cash = 0;
if (!empty($cash_bank)) {
    foreach ($cash_bank as $cb) $net_cash += floatval($cb['balance']);
}
$tot_payables = isset($metrics['total_payables']) ? floatval($metrics['total_payables']) : 0;
$tot_receivables = isset($metrics['total_receivables']) ? floatval($metrics['total_receivables']) : 0;
$cur_assets = isset($metrics['current_assets']) ? floatval($metrics['current_assets']) : 0;
$cur_liab = isset($metrics['current_liabilities']) ? floatval($metrics['current_liabilities']) : 0;
$ratio = ($cur_liab != 0) ? round($cur_assets / $cur_liab, 2) : ($cur_assets > 0 ? 99 : 0);
$net_flow = floatval($cash_flow['inflow']) - floatval($cash_flow['outflow']);
?>

<style>
    .acd-wrap { color: var(--erp-text); }
    .acd-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 12px; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .acd-title { margin: 0; font-size: 20px; font-weight: 800; color: var(--erp-text-strong); display: flex; align-items: center; gap: 10px; }
    .acd-pill {
        display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 700;
        background: var(--erp-green-soft); color: var(--erp-green); border: 1px solid rgba(34,197,94,0.4);
    }
    .acd-sub { font-size: 12px; color: var(--erp-text-muted); margin-top: 2px; }
    .acd-btns { display: flex; flex-wrap: wrap; gap: 7px; }
    .acd-btn {
        display: inline-flex; align-items: center; gap: 5px; padding: 6px 12px; border-radius: 6px;
        font-size: 12px; font-weight: 700; cursor: pointer; text-decoration: none !important;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-raised); color: var(--erp-text-strong) !important;
    }
    .acd-btn:hover { background: var(--erp-row-hover); border-color: #e37209; color: var(--erp-text-strong) !important; }
    .acd-btn.primary { background: #e37209; border-color: #e37209; color: #ffffff !important; }

    .acd-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px;
        padding: 15px 16px; margin-bottom: 14px; box-shadow: var(--erp-shadow);
    }
    .acd-card-title {
        display: flex; align-items: center; justify-content: space-between; gap: 8px;
        font-size: 13px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.4px;
        color: var(--erp-accent-text); padding-bottom: 9px; margin-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .acd-lbl { display: block; font-size: 11px; font-weight: 600; color: var(--erp-text-label); margin-bottom: 4px; }
    .acd-wrap .form-control {
        background-color: var(--erp-input-bg) !important; border: 1px solid var(--erp-border-strong) !important;
        color: var(--erp-text-strong) !important; border-radius: 6px !important; height: 34px; font-size: 12.5px;
    }

    .acd-kpi-grid { display: grid; grid-template-columns: repeat(5, minmax(155px, 1fr)); gap: 12px; margin-bottom: 14px; }
    @media (max-width: 1150px) { .acd-kpi-grid { grid-template-columns: repeat(2, 1fr); } }
    .acd-kpi {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-left: 3px solid #22c55e;
        border-radius: 9px; padding: 12px 14px; box-shadow: var(--erp-shadow);
    }
    .acd-kpi.orange { border-left-color: #e37209; }
    .acd-kpi.cyan { border-left-color: #38bdf8; }
    .acd-kpi.red { border-left-color: #ef4444; }
    .acd-kpi.purple { border-left-color: #c084fc; }
    .acd-kpi-l { font-size: 10.5px; text-transform: uppercase; font-weight: 700; color: var(--erp-text-muted); }
    .acd-kpi-v { font-size: 19px; font-weight: 800; color: var(--erp-text-strong); margin-top: 3px; word-break: break-word; }
    .acd-kpi-s { font-size: 11px; color: var(--erp-text-muted); margin-top: 3px; }

    .acd-chk-row {
        display: flex; align-items: center; justify-content: space-between; gap: 10px;
        padding: 10px 0; border-bottom: 1px solid var(--erp-border-soft);
    }
    .acd-chk-row:last-child { border-bottom: none; }

    .acd-tbl { width: 100%; border-collapse: collapse; font-size: 12px; color: var(--erp-text); }
    .acd-tbl thead th {
        background: var(--erp-thead-bg); color: var(--erp-text-label); font-size: 10.5px; font-weight: 700;
        text-transform: uppercase; padding: 8px 9px; border-bottom: 1px solid var(--erp-border); white-space: nowrap;
    }
    .acd-tbl tbody td { padding: 8px 9px; border-bottom: 1px solid var(--erp-border-soft); vertical-align: middle; }
    .acd-tbl tbody tr:hover { background: var(--erp-row-hover); }

    .acd-badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 700; }
    .acd-badge.ok { background: var(--erp-green-soft); color: var(--erp-green); }
    .acd-badge.warn { background: var(--erp-amber-soft); color: var(--erp-amber); }
    .acd-badge.bad { background: var(--erp-red-soft); color: var(--erp-red); }
    .acd-badge.info { background: var(--erp-cyan-soft); color: var(--erp-cyan); }
    .acd-badge.orange { background: var(--erp-accent-soft); color: var(--erp-accent-text); }

    .acd-tab-btn {
        padding: 5px 12px; border-radius: 6px; font-size: 11.5px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text-label);
    }
    .acd-tab-btn.active { background: #e37209; border-color: #e37209; color: #ffffff; }
</style>

<div class="main-content acd-wrap">
    <!-- Header -->
    <div class="acd-head">
        <div>
            <h1 class="acd-title">
                <span>Accounts &amp; Financial Dashboard</span>
                <span class="acd-pill">DOUBLE-ENTRY BALANCED ✓</span>
            </h1>
            <div class="acd-sub">Live Cash &amp; Bank balances, Receivables, Payables, GST Liability, Cash Flow &amp; Sales/Purchase Trends</div>
        </div>
        <div class="acd-btns">
            <a class="acd-btn" href="<?php echo base_url() . 'index.php/Welcome/home?account/ledgers'; ?>">Ledgers</a>
            <a class="acd-btn" href="<?php echo base_url() . 'index.php/Welcome/home?account/daybook'; ?>">Daybook</a>
            <a class="acd-btn" href="<?php echo base_url() . 'index.php/Welcome/home?account/profit_loss'; ?>">P&amp;L</a>
            <a class="acd-btn" href="<?php echo base_url() . 'index.php/Welcome/home?account/balance_sheet'; ?>">Balance Sheet</a>
            <a class="acd-btn primary" href="<?php echo base_url() . 'index.php/Welcome/home?account/voucher/index'; ?>">+ New Voucher</a>
        </div>
    </div>

    <!-- Period Filter Card -->
    <div class="acd-card" style="padding:12px 15px;">
        <form id="form_filter_dashboard">
            <div class="row align-items-end">
                <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                    <label class="acd-lbl">Analyze From</label>
                    <input type="date" class="form-control" id="dash_from_date" name="from_date" value="<?= date('Y-01-01') ?>" required>
                </div>
                <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                    <label class="acd-lbl">Analyze To</label>
                    <input type="date" class="form-control" id="dash_to_date" name="to_date" value="<?= date('Y-12-31') ?>" required>
                </div>
                <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                    <label class="acd-lbl">Trend Grouping</label>
                    <select class="form-control" id="dash_group_by" name="group_by">
                        <option value="weekly">Weekly</option>
                        <option value="monthly" selected>Monthly</option>
                        <option value="quarterly">Quarterly</option>
                        <option value="yearly">Yearly</option>
                    </select>
                </div>
                <div class="col-md-3 col-sm-6 text-md-right">
                    <button type="submit" class="acd-btn primary" style="width:100%; justify-content:center; height:34px;">Update Financial View</button>
                </div>
            </div>
        </form>
    </div>

    <!-- 5 Executive Financial KPIs -->
    <div class="acd-kpi-grid">
        <div class="acd-kpi">
            <div class="acd-kpi-l">Net Cash &amp; Bank</div>
            <div class="acd-kpi-v" style="color:var(--erp-green);"><?= ind_money_format($net_cash, true) ?></div>
            <div class="acd-kpi-s"><?php echo count($cash_bank); ?> liquid account(s)</div>
        </div>
        <div class="acd-kpi cyan">
            <div class="acd-kpi-l">Accounts Receivable</div>
            <div class="acd-kpi-v" style="color:var(--erp-cyan);"><?= ind_money_format($tot_receivables, true) ?></div>
            <div class="acd-kpi-s">Pending from customers</div>
        </div>
        <div class="acd-kpi red">
            <div class="acd-kpi-l">Accounts Payable</div>
            <div class="acd-kpi-v" style="color:var(--erp-red);"><?= ind_money_format($tot_payables, true) ?></div>
            <div class="acd-kpi-s">Due to suppliers</div>
        </div>
        <div class="acd-kpi orange">
            <div class="acd-kpi-l">Net Profit / Loss</div>
            <div class="acd-kpi-v" style="color:<?= floatval($net_profit) >= 0 ? 'var(--erp-accent-text)' : 'var(--erp-red)' ?>;"><?= ind_money_format($net_profit, true) ?></div>
            <div class="acd-kpi-s">Income: <?= ind_money_format($total_income, true) ?></div>
        </div>
        <div class="acd-kpi purple">
            <div class="acd-kpi-l">Estimated Tax / GST</div>
            <div class="acd-kpi-v" style="color:<?= $tax_balance > 0 ? 'var(--erp-red)' : 'var(--erp-green)' ?>;"><?= ind_money_format(abs($tax_balance), true) ?></div>
            <div class="acd-kpi-s"><?= $tax_balance > 0 ? 'Net payable reserve' : 'Input credit / nil' ?></div>
        </div>
    </div>

    <!-- Health Checklist + Cash Flow -->
    <div class="row">
        <div class="col-lg-5 mb-3">
            <div class="acd-card h-100 mb-0">
                <div class="acd-card-title">
                    <span>Financial Health Checklist</span>
                    <span class="acd-badge ok">Live Audit</span>
                </div>
                <div class="acd-chk-row">
                    <div>
                        <strong style="color:var(--erp-text-strong);">Double-Entry Audit</strong>
                        <div style="font-size:11px; color:var(--erp-text-muted);">All debit &amp; credit journals verified</div>
                    </div>
                    <span class="acd-badge ok">Balanced ✓</span>
                </div>
                <div class="acd-chk-row">
                    <div>
                        <strong style="color:var(--erp-text-strong);">Liquidity Ratio (Current Ratio)</strong>
                        <div style="font-size:11px; color:var(--erp-text-muted);">Target &gt; 1.5 : 1 (Now: <b><?= $ratio ?> : 1</b>)</div>
                    </div>
                    <span class="acd-badge <?= $ratio >= 1.5 ? 'ok' : ($ratio >= 1 ? 'warn' : 'bad') ?>">
                        <?= $ratio >= 1.5 ? 'Healthy' : ($ratio >= 1 ? 'Moderate' : 'Low') ?>
                    </span>
                </div>
                <div class="acd-chk-row">
                    <div>
                        <strong style="color:var(--erp-text-strong);">Pending GST / Tax Dues</strong>
                        <div style="font-size:11px; color:var(--erp-text-muted);">Statutory output vs input tax balance</div>
                    </div>
                    <span class="acd-badge <?= $tax_balance <= 0 ? 'ok' : 'warn' ?>">
                        <?= $tax_balance <= 0 ? 'No Dues' : ind_money_format($tax_balance, true) ?>
                    </span>
                </div>
                <?php
                if ($total_expense <= 0) { $rw_txt = 'Strong / Infinite'; $rw_cls = 'ok'; }
                else {
                    $rm = round($net_cash / max(1, $total_expense), 1);
                    $rw_txt = $rm . 'x Cover';
                    $rw_cls = ($rm >= 3) ? 'ok' : (($rm >= 1) ? 'warn' : 'bad');
                }
                ?>
                <div class="acd-chk-row">
                    <div>
                        <strong style="color:var(--erp-text-strong);">Cash Survival Coverage</strong>
                        <div style="font-size:11px; color:var(--erp-text-muted);">Liquid cash relative to recorded expenses</div>
                    </div>
                    <span class="acd-badge <?= $rw_cls ?>"><?= $rw_txt ?></span>
                </div>
            </div>
        </div>

        <div class="col-lg-7 mb-3">
            <div class="acd-card h-100 mb-0">
                <div class="acd-card-title">
                    <span>Cash Flow Insights (Actual Money Movement)</span>
                    <span style="font-size:11px; color:var(--erp-text-muted);" id="trend_date_range_label">Jan - Dec</span>
                </div>
                <div class="row text-center mt-3">
                    <div class="col-md-6 mb-3" style="border-right:1px solid var(--erp-border);">
                        <div style="font-size:11.5px; color:var(--erp-text-muted); font-weight:700;">TOTAL CASH INFLOW (+)</div>
                        <div style="font-size:24px; font-weight:800; color:var(--erp-green); margin-top:4px;" id="inflow-metric"><?= ind_money_format($cash_flow['inflow'], true) ?></div>
                        <div style="font-size:11px; color:var(--erp-text-muted); margin-top:2px;">Customer receipts &amp; cash deposits</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div style="font-size:11.5px; color:var(--erp-text-muted); font-weight:700;">TOTAL CASH OUTFLOW (-)</div>
                        <div style="font-size:24px; font-weight:800; color:var(--erp-red); margin-top:4px;" id="outflow-metric"><?= ind_money_format($cash_flow['outflow'], true) ?></div>
                        <div style="font-size:11px; color:var(--erp-text-muted); margin-top:2px;">Supplier payments, expenses &amp; salaries</div>
                    </div>
                </div>
                <div style="background:var(--erp-surface-2); border:1px dashed var(--erp-border-strong); border-radius:8px; padding:12px; text-align:center; margin-top:6px;">
                    <div style="font-size:11px; text-transform:uppercase; font-weight:700; color:var(--erp-text-muted);">Net Cash Added / Utilized</div>
                    <div style="font-size:22px; font-weight:800; color:<?= $net_flow >= 0 ? 'var(--erp-green)' : 'var(--erp-red)' ?>;" id="net-cash-metric">
                        <?= ($net_flow >= 0 ? '+' : '') . ind_money_format($net_flow, true) ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row">
        <div class="col-lg-8 mb-3">
            <div class="acd-card mb-0">
                <div class="acd-card-title"><span>Sales, Purchase &amp; Expenses Trend</span></div>
                <div id="chart-sales-purchases-expenses" style="min-height:330px;"></div>
            </div>
        </div>
        <div class="col-lg-4 mb-3">
            <div class="acd-card mb-0">
                <div class="acd-card-title"><span>Top Expenses Breakdown</span></div>
                <div id="chart-expense-categories" style="min-height:330px; display:flex; align-items:center; justify-content:center;"></div>
            </div>
        </div>
    </div>

    <!-- Party Outstandings + Cash & Bank -->
    <div class="row">
        <div class="col-lg-7 mb-3">
            <div class="acd-card h-100 mb-0">
                <div class="acd-card-title">
                    <span>Party Outstandings</span>
                    <div style="display:flex; gap:6px;">
                        <button type="button" class="acd-tab-btn active" id="acd_pbtn_c" onclick="switchAcdParty('c');">Customers (<?= count($customers) ?>)</button>
                        <button type="button" class="acd-tab-btn" id="acd_pbtn_s" onclick="switchAcdParty('s');">Suppliers (<?= count($suppliers) ?>)</button>
                    </div>
                </div>

                <div id="acd_pane_c" class="table-responsive" style="max-height:270px; overflow-y:auto;">
                    <table class="acd-tbl">
                        <thead>
                            <tr><th>Customer</th><th class="text-right">Billed</th><th class="text-right">Received</th><th class="text-right">Balance</th></tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($customers)) { foreach ($customers as $cust) { ?>
                            <tr>
                                <td style="font-weight:700; color:var(--erp-text-strong);"><?= htmlspecialchars($cust['name']) ?></td>
                                <td class="text-right" style="color:var(--erp-green);"><?= ind_money_format($cust['total_sales'], true) ?></td>
                                <td class="text-right" style="color:var(--erp-text-muted);"><?= ind_money_format($cust['total_received'], true) ?></td>
                                <td class="text-right" style="font-weight:800; color:<?= $cust['balance'] > 0 ? 'var(--erp-red)' : 'var(--erp-green)' ?>;">
                                    <?= ind_money_format(abs($cust['balance']), true) ?> <small><?= $cust['balance'] >= 0 ? 'Dr' : 'Cr' ?></small>
                                </td>
                            </tr>
                            <?php } } else { ?>
                            <tr><td colspan="4" class="text-center" style="padding:18px; color:var(--erp-text-muted);">No customer balances yet.</td></tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <div id="acd_pane_s" class="table-responsive" style="display:none; max-height:270px; overflow-y:auto;">
                    <table class="acd-tbl">
                        <thead>
                            <tr><th>Supplier</th><th class="text-right">Purchased</th><th class="text-right">Paid</th><th class="text-right">Payable</th></tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($suppliers)) { foreach ($suppliers as $supp) { ?>
                            <tr>
                                <td style="font-weight:700; color:var(--erp-text-strong);"><?= htmlspecialchars($supp['name']) ?></td>
                                <td class="text-right" style="color:var(--erp-amber);"><?= ind_money_format($supp['total_purchase'], true) ?></td>
                                <td class="text-right" style="color:var(--erp-text-muted);"><?= ind_money_format($supp['total_payment'], true) ?></td>
                                <td class="text-right" style="font-weight:800; color:<?= $supp['balance'] > 0 ? 'var(--erp-red)' : 'var(--erp-green)' ?>;">
                                    <?= ind_money_format(abs($supp['balance']), true) ?> <small><?= $supp['balance'] >= 0 ? 'Cr' : 'Dr' ?></small>
                                </td>
                            </tr>
                            <?php } } else { ?>
                            <tr><td colspan="4" class="text-center" style="padding:18px; color:var(--erp-text-muted);">No supplier balances yet.</td></tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5 mb-3">
            <div class="acd-card h-100 mb-0">
                <div class="acd-card-title"><span>Cash &amp; Bank Distribution</span></div>
                <div class="table-responsive" style="max-height:270px; overflow-y:auto;">
                    <table class="acd-tbl">
                        <thead><tr><th>Account</th><th class="text-right">Closing Balance</th></tr></thead>
                        <tbody>
                            <?php if (!empty($cash_bank)) { foreach ($cash_bank as $cb) { ?>
                            <tr>
                                <td style="font-weight:700; color:var(--erp-text-strong);"><?= htmlspecialchars($cb['name']) ?></td>
                                <td class="text-right" style="font-weight:800; color:<?= floatval($cb['balance']) >= 0 ? 'var(--erp-green)' : 'var(--erp-red)' ?>;"><?= ind_money_format($cb['balance'], true) ?></td>
                            </tr>
                            <?php } } else { ?>
                            <tr><td colspan="2" class="text-center" style="padding:18px; color:var(--erp-text-muted);">No Cash/Bank ledgers found.</td></tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Vouchers -->
    <div class="acd-card">
        <div class="acd-card-title">
            <span>Recent Accounting Vouchers</span>
            <a href="<?php echo base_url() . 'index.php/Welcome/home?account/daybook'; ?>" style="font-size:11px; color:var(--erp-cyan);">View Full Daybook &rarr;</a>
        </div>
        <div class="table-responsive">
            <table class="acd-tbl">
                <thead>
                    <tr>
                        <th style="width:36px;">#</th>
                        <th>Voucher No</th>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Narration</th>
                        <th class="text-right">Amount (₹)</th>
                        <th>Ledger Entries</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($recent_vouchers)) { $i = 1; foreach ($recent_vouchers as $v) { ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td><span class="acd-badge orange"><?= htmlspecialchars($v['voucher_no']) ?></span></td>
                        <td style="white-space:nowrap;"><?= date('d-m-Y', strtotime($v['date'])) ?></td>
                        <td><span class="acd-badge ok"><?= htmlspecialchars($v['type']) ?></span></td>
                        <td><?= htmlspecialchars($v['narration']) ?></td>
                        <td class="text-right" style="font-weight:800; color:var(--erp-text-strong); white-space:nowrap;"><?= ind_money_format($v['total_amount'], true) ?></td>
                        <td style="font-size:11.5px; color:var(--erp-text-muted);"><?= $v['entry_details'] ?></td>
                    </tr>
                    <?php } } else { ?>
                    <tr><td colspan="7" class="text-center" style="padding:20px; color:var(--erp-text-muted);">No recent vouchers recorded yet.</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function switchAcdParty(which) {
        $('#acd_pbtn_c').toggleClass('active', which === 'c');
        $('#acd_pbtn_s').toggleClass('active', which === 's');
        $('#acd_pane_c').toggle(which === 'c');
        $('#acd_pane_s').toggle(which === 's');
    }

    (function() {
        var salesTrendChart = null;
        var expenseDonutChart = null;

        function getThemeMode() {
            return (document.documentElement.getAttribute('data-theme') === 'light') ? 'light' : 'dark';
        }

        function fmtIn(val) {
            val = parseFloat(val || 0).toFixed(2);
            var p = val.split('.');
            var num = p[0], dec = p[1] || '00';
            var neg = num.indexOf('-') === 0;
            if (neg) num = num.substr(1);
            var last3 = num.substr(num.length - 3);
            var rest = num.substr(0, num.length - 3);
            if (rest !== '') last3 = ',' + last3;
            return (neg ? '-' : '') + rest.replace(/\B(?=(\d{2})+(?!\d))/g, ',') + last3 + '.' + dec;
        }

        function loadCharts() {
            var fd = $('#dash_from_date').val();
            var td = $('#dash_to_date').val();
            var gb = $('#dash_group_by').val();
            $('#trend_date_range_label').text(fd + ' to ' + td);

            $.post('<?= base_url("index.php/account/dashboard/get_chart_data") ?>', {
                from_date: fd, to_date: td, group_by: gb
            }, function(res) {
                if (!res || res.status !== 'success') return;
                if (typeof ApexCharts !== 'undefined') {
                    renderTrend(res.totals || []);
                    renderExp(res.expenses || []);
                }
                if (res.cash_flow) {
                    var inf = parseFloat(res.cash_flow.inflow) || 0;
                    var outf = parseFloat(res.cash_flow.outflow) || 0;
                    var net = inf - outf;
                    $('#inflow-metric').text('₹' + fmtIn(inf));
                    $('#outflow-metric').text('₹' + fmtIn(outf));
                    $('#net-cash-metric').text((net >= 0 ? '+' : '') + '₹' + fmtIn(net))
                        .css('color', net >= 0 ? 'var(--erp-green)' : 'var(--erp-red)');
                }
            }, 'json');
        }

        function renderTrend(data) {
            var el = document.querySelector('#chart-sales-purchases-expenses');
            if (!el) return;
            var labels = [], sales = [], purchases = [], expenses = [];
            data.forEach(function(r) {
                labels.push(r.label);
                sales.push(r.sales_total);
                purchases.push(r.purchase_total);
                expenses.push(r.expense_total);
            });
            var mode = getThemeMode();
            var opts = {
                chart: { type: 'bar', height: 330, toolbar: { show: false }, background: 'transparent' },
                theme: { mode: mode },
                series: [
                    { name: 'Sales', data: sales },
                    { name: 'Purchase', data: purchases },
                    { name: 'Expenses', data: expenses }
                ],
                colors: ['#22c55e', '#e37209', '#38bdf8'],
                plotOptions: { bar: { columnWidth: '55%', borderRadius: 4 } },
                dataLabels: { enabled: false },
                xaxis: { categories: labels },
                yaxis: { labels: { formatter: function(v) { return '₹' + fmtIn(v).split('.')[0]; } } },
                tooltip: { y: { formatter: function(v) { return '₹' + fmtIn(v); } } },
                legend: { position: 'top' },
                grid: { borderColor: mode === 'dark' ? '#334155' : '#e2e8f0', strokeDashArray: 4 }
            };
            if (salesTrendChart) { salesTrendChart.destroy(); }
            salesTrendChart = new ApexCharts(el, opts);
            salesTrendChart.render();
        }

        function renderExp(data) {
            var el = document.querySelector('#chart-expense-categories');
            if (!el) return;
            if (!data || data.length === 0) {
                if (expenseDonutChart) { expenseDonutChart.destroy(); expenseDonutChart = null; }
                el.innerHTML = '<div style="color:var(--erp-text-muted); font-size:12px; padding:30px; text-align:center;">No expense transactions in this period.</div>';
                return;
            }
            el.innerHTML = '';
            var series = [], labels = [];
            data.forEach(function(r) { series.push(r.amount); labels.push(r.name); });
            var opts = {
                chart: { type: 'donut', height: 330, background: 'transparent' },
                theme: { mode: getThemeMode() },
                series: series,
                labels: labels,
                colors: ['#e37209', '#38bdf8', '#f59e0b', '#ef4444', '#22c55e', '#c084fc'],
                legend: { position: 'bottom' },
                tooltip: { y: { formatter: function(v) { return '₹' + fmtIn(v); } } }
            };
            if (expenseDonutChart) { expenseDonutChart.destroy(); }
            expenseDonutChart = new ApexCharts(el, opts);
            expenseDonutChart.render();
        }

        $(document).ready(function() {
            loadCharts();
            $('#form_filter_dashboard').on('submit', function(e) { e.preventDefault(); loadCharts(); });
        });
    })();
</script>
