<?php
$from_date         = $dash['from_date'] ?? date('Y-m-d', strtotime('-29 days'));
$to_date           = $dash['to_date'] ?? date('Y-m-d');
$days_span         = (int)($dash['days_span'] ?? 30);
$kpi               = $dash['kpi'] ?? array();
$daily_series      = $dash['daily_series'] ?? array();
$fulfillment_split = $dash['fulfillment_split'] ?? array('fg_ready'=>0,'in_plan'=>0,'net_shortage'=>0);
$fg_rows           = $dash['fg_stock_rows'] ?? array();
$customer_queue    = $dash['customer_queue'] ?? array();
$top_customers     = $dash['top_customers'] ?? array();
$recent_dispatches = $dash['recent_dispatches'] ?? array();

$todayYmd   = date('Y-m-d');
$last7Ymd   = date('Y-m-d', strtotime('-6 days'));
$last30Ymd  = date('Y-m-d', strtotime('-29 days'));
$last60Ymd  = date('Y-m-d', strtotime('-59 days'));
$monthStart = date('Y-m-01');
?>
<style>
    .dspd-wrap { color: var(--erp-text); padding-bottom: 24px; }
    .dspd-hero {
        background: var(--erp-surface); border: 1px solid var(--erp-border);
        border-radius: 14px; padding: 14px 18px; margin-bottom: 14px;
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
        box-shadow: var(--erp-shadow);
    }
    .dspd-hero h4 { margin: 0; font-size: 18px; font-weight: 800; color: var(--erp-text-strong); display: flex; align-items: center; gap: 9px; }
    .dspd-hero p  { margin: 2px 0 0; font-size: 12px; color: var(--erp-text-muted); }
    .dspd-filter  { display: flex; align-items: center; gap: 7px; flex-wrap: wrap; }
    .dspd-filter input[type="date"] {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border-strong); color: var(--erp-text-strong);
        border-radius: 8px; padding: 5px 9px; font-size: 12px;
    }
    .dspd-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 8px;
        font-size: 12px; font-weight: 700; text-decoration: none !important; border: 1px solid var(--erp-border-strong);
        background: var(--erp-surface-2); color: var(--erp-text-strong) !important; cursor: pointer;
    }
    .dspd-btn:hover { border-color: #e37209; color: var(--erp-accent-text) !important; }
    .dspd-btn.primary { background: #e37209 !important; border-color: #e37209 !important; color: #ffffff !important; }
    .dspd-btn.info    { background: #0284c7 !important; border-color: #0369a1 !important; color: #ffffff !important; }
    .dspd-chip {
        padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text);
    }
    .dspd-chip.active, .dspd-chip:hover { background: #e37209; border-color: #e37209; color: #fff; }

    .dspd-kpis { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
    @media (max-width: 1250px) { .dspd-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 650px)  { .dspd-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .dspd-kpi {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 12px;
        padding: 13px 15px; border-left: 4px solid #e37209; box-shadow: var(--erp-shadow);
    }
    .dspd-kpi.green  { border-left-color: #10b981; }
    .dspd-kpi.cyan   { border-left-color: #06b6d4; }
    .dspd-kpi.amber  { border-left-color: #f59e0b; }
    .dspd-kpi.purple { border-left-color: #8b5cf6; }
    .dspd-kpi.red    { border-left-color: #ef4444; }
    .dspd-kpi .kl { font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .45px; color: var(--erp-text-muted); }
    .dspd-kpi .kv { font-size: 19px; font-weight: 800; color: var(--erp-text-strong); margin: 4px 0 2px; line-height: 1.15; }
    .dspd-kpi .ks { font-size: 11px; color: var(--erp-text-muted); }

    .dspd-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border);
        border-radius: 14px; padding: 15px 17px; margin-bottom: 16px; box-shadow: var(--erp-shadow);
    }
    .dspd-sec {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
        font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: .55px;
        color: var(--erp-text-strong); margin-bottom: 12px; padding-bottom: 8px;
        border-bottom: 1px solid var(--erp-border);
    }
    .dspd-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
    .dspd-tbl th {
        background: var(--erp-thead-bg); color: var(--erp-text-strong); font-size: 10.5px;
        text-transform: uppercase; font-weight: 800; padding: 8px 9px;
        border-bottom: 1px solid var(--erp-border); white-space: nowrap;
    }
    .dspd-tbl td { padding: 7px 9px; border-bottom: 1px solid var(--erp-border); color: var(--erp-text); vertical-align: middle; }
    .dspd-tbl tr:hover td { background: var(--erp-row-hover); }
    .dspd-b { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 700; white-space: nowrap; }
    .dspd-b.ok   { background: var(--erp-green-soft); color: var(--erp-green); }
    .dspd-b.warn { background: var(--erp-amber-soft); color: var(--erp-amber); }
    .dspd-b.bad  { background: var(--erp-red-soft);   color: var(--erp-red); }
    .dspd-b.info { background: var(--erp-cyan-soft);  color: var(--erp-cyan); }
</style>

<div class="main-content dspd-wrap">
    <!-- Hero Header -->
    <div class="dspd-hero">
        <div>
            <h4><i class="i-Truck text-warning"></i> Dispatch, Sales &amp; FG Stock Analytics Dashboard</h4>
            <p>Last <?php echo $days_span; ?> Days daily wire rope dispatches, revenue trend, FG ready stock, top customers &amp; FIFO order fulfillment queue</p>
        </div>
        <div class="dspd-filter">
            <button type="button" class="dspd-chip <?php echo ($from_date === $last7Ymd && $to_date === $todayYmd) ? 'active' : ''; ?>" onclick="quickDspDash('<?php echo $last7Ymd; ?>','<?php echo $todayYmd; ?>')">7D</button>
            <button type="button" class="dspd-chip <?php echo ($from_date === $last30Ymd && $to_date === $todayYmd) ? 'active' : ''; ?>" onclick="quickDspDash('<?php echo $last30Ymd; ?>','<?php echo $todayYmd; ?>')">Last 30 Days</button>
            <button type="button" class="dspd-chip <?php echo ($from_date === $monthStart && $to_date === $todayYmd) ? 'active' : ''; ?>" onclick="quickDspDash('<?php echo $monthStart; ?>','<?php echo $todayYmd; ?>')">This Month</button>
            <button type="button" class="dspd-chip <?php echo ($from_date === $last60Ymd && $to_date === $todayYmd) ? 'active' : ''; ?>" onclick="quickDspDash('<?php echo $last60Ymd; ?>','<?php echo $todayYmd; ?>')">60D</button>
            <input type="date" id="dspd_fdate" value="<?php echo htmlspecialchars($from_date); ?>">
            <span style="color:var(--erp-text-muted); font-size:11.5px;">to</span>
            <input type="date" id="dspd_tdate" value="<?php echo htmlspecialchars($to_date); ?>">
            <button type="button" class="dspd-btn primary" onclick="reloadDspDash()">Apply</button>
            <a class="dspd-btn info" href="<?php echo base_url('index.php/Welcome/home?Dispatch/add_dispatch'); ?>">+ Dispatch Bill</a>
            <a class="dspd-btn" href="<?php echo base_url('index.php/Welcome/home?Dispatch/add_schedule'); ?>">+ Order</a>
        </div>
    </div>

    <!-- 6 KPI Cards -->
    <div class="dspd-kpis">
        <div class="dspd-kpi green">
            <div class="kl">Dispatched Revenue</div>
            <div class="kv" style="color:var(--erp-green);">₹<?php echo number_format(floatval($kpi['grand_amt'] ?? 0), 0); ?></div>
            <div class="ks"><?php echo intval($kpi['bills_cnt'] ?? 0); ?> Invoices &bull; Taxable: ₹<?php echo number_format(floatval($kpi['taxable_amt'] ?? 0), 0); ?></div>
        </div>
        <div class="dspd-kpi cyan">
            <div class="kl">Net Weight Shipped</div>
            <div class="kv" style="color:var(--erp-cyan);"><?php echo number_format(floatval($kpi['net_kg'] ?? 0), 1); ?> Kg</div>
            <div class="ks">Gross: <?php echo number_format(floatval($kpi['gross_kg'] ?? 0), 1); ?> Kg &bull; <?php echo intval($kpi['reels'] ?? 0); ?> Reels</div>
        </div>
        <div class="dspd-kpi">
            <div class="kl">FG Ready Warehouse</div>
            <div class="kv" style="color:var(--erp-accent-text);"><?php echo number_format(floatval($kpi['total_fg_kg'] ?? 0), 1); ?> Kg</div>
            <div class="ks"><?php echo count($fg_rows); ?> FG Spec Lines in stock</div>
        </div>
        <div class="dspd-kpi amber">
            <div class="kl">Customer Backlog</div>
            <div class="kv" style="color:var(--erp-amber);"><?php echo number_format(floatval($kpi['total_pending_kg'] ?? 0), 1); ?> Kg</div>
            <div class="ks">Pending across active orders</div>
        </div>
        <div class="dspd-kpi red">
            <div class="kl">Net Production Shortage</div>
            <div class="kv" style="color:<?php echo floatval($kpi['total_shortage_kg'] ?? 0) > 0 ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;"><?php echo number_format(floatval($kpi['total_shortage_kg'] ?? 0), 1); ?> Kg</div>
            <div class="ks">Unplanned demand gap</div>
        </div>
        <div class="dspd-kpi purple">
            <div class="kl">Urgent / Overdue</div>
            <div class="kv"><?php echo intval($kpi['urgent_cnt'] ?? 0); ?> Orders</div>
            <div class="ks">Priority dispatch attention</div>
        </div>
    </div>

    <!-- HERO CHART: Daily Dispatch Weight (Kg) vs Revenue (₹) -->
    <div class="dspd-card">
        <div class="dspd-sec">
            <span>🚚 Last <?php echo $days_span; ?> Days — Daily Dispatched Weight (Kg) vs Invoice Revenue (₹)</span>
            <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">Cyan Bars = Net Dispatched (Kg) &bull; Green Line = Invoice Grand Total (₹)</span>
        </div>
        <div id="dspTrendChart" style="min-height:320px;"></div>
    </div>

    <!-- Row 2: 3 Breakdown Charts -->
    <div class="row">
        <div class="col-lg-4 mb-3">
            <div class="dspd-card h-100 mb-0">
                <div class="dspd-sec">
                    <span>Top Customers by Revenue (₹)</span>
                    <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;"><?php echo count($top_customers); ?> Active Buyers</span>
                </div>
                <div id="dspCustBar" style="min-height:260px;"></div>
            </div>
        </div>
        <div class="col-lg-4 mb-3">
            <div class="dspd-card h-100 mb-0">
                <div class="dspd-sec">
                    <span>Order Fulfillment Coverage</span>
                    <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">FG vs Plan vs Shortage</span>
                </div>
                <div id="dspFulfillDonut" style="min-height:260px;"></div>
            </div>
        </div>
        <div class="col-lg-4 mb-3">
            <div class="dspd-card h-100 mb-0">
                <div class="dspd-sec">
                    <span>FG Ready Stock by Product (Kg)</span>
                    <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">Warehouse Availability</span>
                </div>
                <div id="dspFgBar" style="min-height:260px;"></div>
            </div>
        </div>
    </div>

    <!-- Row 3: Priority Queue & Recent Dispatch Bills -->
    <div class="row">
        <div class="col-lg-6 mb-3">
            <div class="dspd-card h-100 mb-0">
                <div class="dspd-sec">
                    <span>FIFO Customer Dispatch Queue (<?php echo count($customer_queue); ?>)</span>
                    <a href="<?php echo base_url('index.php/Welcome/home?Dispatch/schedule_list'); ?>" style="font-size:11px; color:var(--erp-cyan); text-decoration:none; text-transform:none;">Full Schedule &rarr;</a>
                </div>
                <div class="table-responsive" style="max-height:290px; overflow-y:auto;">
                    <table class="dspd-tbl">
                        <thead><tr><th>Customer</th><th>Product &amp; Grade</th><th class="text-right">Pending</th><th class="text-center">Due Date</th><th class="text-center">Priority</th></tr></thead>
                        <tbody>
                            <?php if (!empty($customer_queue)): foreach ($customer_queue as $cq): ?>
                            <tr>
                                <td style="font-weight:800; color:var(--erp-text-strong);"><?php echo htmlspecialchars($cq['customer_name'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars(($cq['product_name'] ?? '') . (!empty($cq['grade_name']) ? ' (' . $cq['grade_name'] . ')' : '')); ?></td>
                                <td class="text-right" style="font-weight:800; color:var(--erp-amber);"><?php echo number_format(floatval($cq['pending_qty'] ?? 0), 1); ?> Kg</td>
                                <td class="text-center" style="white-space:nowrap;"><?php echo !empty($cq['to_date']) ? date('d M', strtotime($cq['to_date'])) : '—'; ?></td>
                                <td class="text-center"><span class="dspd-b <?php echo ($cq['priority'] ?? '') === 'Urgent' ? 'bad' : (($cq['priority'] ?? '') === 'High' ? 'warn' : 'info'); ?>"><?php echo htmlspecialchars($cq['priority'] ?? 'Normal'); ?></span></td>
                            </tr>
                            <?php endforeach; else: ?>
                            <tr><td colspan="5" class="text-center" style="padding:20px; color:var(--erp-green);">No pending dispatch queue items!</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-3">
            <div class="dspd-card h-100 mb-0">
                <div class="dspd-sec">
                    <span>Recent Dispatch Invoices (<?php echo count($recent_dispatches); ?>)</span>
                    <a href="<?php echo base_url('index.php/Welcome/home?Dispatch/dispatch_list'); ?>" style="font-size:11px; color:var(--erp-cyan); text-decoration:none; text-transform:none;">All Dispatches &rarr;</a>
                </div>
                <div class="table-responsive" style="max-height:290px; overflow-y:auto;">
                    <table class="dspd-tbl">
                        <thead><tr><th>Invoice / Date</th><th>Customer</th><th class="text-right">Net Kg</th><th class="text-right">Amount (₹)</th><th class="text-center">Vehicle</th></tr></thead>
                        <tbody>
                            <?php if (!empty($recent_dispatches)): foreach ($recent_dispatches as $rd): ?>
                            <tr>
                                <td>
                                    <div style="font-weight:800; color:var(--erp-text-strong);">#<?php echo htmlspecialchars($rd['dispatch_no']); ?></div>
                                    <div style="font-size:11px; color:var(--erp-text-muted);"><?php echo date('d M Y', strtotime($rd['entry_date'])); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($rd['cname'] ?: 'Customer'); ?></td>
                                <td class="text-right" style="font-weight:800; color:var(--erp-cyan);"><?php echo number_format(floatval($rd['net_kg']), 1); ?></td>
                                <td class="text-right" style="font-weight:800; color:var(--erp-green);">₹<?php echo number_format(floatval($rd['grandtotal2']), 0); ?></td>
                                <td class="text-center" style="font-size:11px;"><?php echo htmlspecialchars($rd['vehicle_no'] ?: '—'); ?></td>
                            </tr>
                            <?php endforeach; else: ?>
                            <tr><td colspan="5" class="text-center" style="padding:20px; color:var(--erp-text-muted);">No dispatches recorded yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function quickDspDash(f, t) { $('#dspd_fdate').val(f); $('#dspd_tdate').val(t); reloadDspDash(); }
function reloadDspDash() {
    var f = $('#dspd_fdate').val(), t = $('#dspd_tdate').val();
    if (typeof showPage === 'function') showPage('Welcome/dispatch_dashboard?from_date=' + encodeURIComponent(f) + '&to_date=' + encodeURIComponent(t));
    else window.location.href = '<?php echo base_url(); ?>index.php/Welcome/home?Welcome/dispatch_dashboard&from_date=' + encodeURIComponent(f) + '&to_date=' + encodeURIComponent(t);
}

(function initDispatchCharts() {
    if (typeof ApexCharts === 'undefined') return;
    var isLight = (document.documentElement.getAttribute('data-theme') === 'light');
    var gridClr = isLight ? '#e2e8f0' : 'rgba(255,255,255,0.08)';
    var daily   = <?php echo json_encode($daily_series); ?>;
    var custs   = <?php echo json_encode($top_customers); ?>;
    var fgs     = <?php echo json_encode(array_slice($fg_rows, 0, 8)); ?>;
    var fsplit  = <?php echo json_encode($fulfillment_split); ?>;

    // 1. Daily Dispatch Weight vs Revenue Combo
    var el1 = document.querySelector('#dspTrendChart');
    if (el1 && daily && daily.length) {
        new ApexCharts(el1, {
            chart: { type: 'line', height: 320, toolbar: { show: true }, background: 'transparent' },
            theme: { mode: isLight ? 'light' : 'dark' },
            series: [
                { name: 'Net Dispatched (Kg)', type: 'column', data: daily.map(function(r){ return parseFloat(r.net_kg || 0); }) },
                { name: 'Invoice Revenue (₹)', type: 'line', data: daily.map(function(r){ return parseFloat(r.grand_amt || 0); }) }
            ],
            colors: ['#06b6d4', '#10b981'],
            stroke: { width: [0, 3], curve: 'smooth' },
            plotOptions: { bar: { borderRadius: 4, columnWidth: '58%' } },
            markers: { size: [0, 4] },
            dataLabels: { enabled: false },
            xaxis: { categories: daily.map(function(r){ return r.label; }), labels: { rotate: -45, style: { fontSize: '10px' } } },
            yaxis: [
                { title: { text: 'Net Weight (Kg)' }, min: 0 },
                { opposite: true, title: { text: 'Revenue (₹)' }, min: 0 }
            ],
            tooltip: {
                shared: true, intersect: false,
                custom: function({ dataPointIndex }) {
                    var d = daily[dataPointIndex];
                    if (!d) return '';
                    return '<div style="padding:8px 10px; font-size:11.5px; line-height:1.5;">' +
                           '<div style="font-weight:800; margin-bottom:4px;">' + d.date + '</div>' +
                           '<div>🚚 Dispatched: <b style="color:#06b6d4;">' + d.net_kg.toFixed(1) + ' Kg</b> (' + d.bills_cnt + ' Bills)</div>' +
                           '<div>💰 Revenue: <b style="color:#10b981;">₹' + Math.round(d.grand_amt).toLocaleString('en-IN') + '</b></div></div>';
                }
            },
            grid: { borderColor: gridClr },
            legend: { position: 'top' }
        }).render();
    }

    // 2. Top Customers Bar
    var el2 = document.querySelector('#dspCustBar');
    if (el2) {
        if (custs && custs.length) {
            new ApexCharts(el2, {
                chart: { type: 'bar', height: 260, toolbar: { show: false }, background: 'transparent' },
                theme: { mode: isLight ? 'light' : 'dark' },
                series: [{ name: 'Revenue (₹)', data: custs.map(function(c){ return Math.round(parseFloat(c.amt || 0)); }) }],
                colors: ['#10b981'],
                plotOptions: { bar: { horizontal: true, borderRadius: 5, barHeight: '55%' } },
                dataLabels: { enabled: false },
                xaxis: { categories: custs.map(function(c){ return (c.cname || 'Customer').substring(0, 18); }) },
                tooltip: { y: { formatter: function(v){ return '₹' + Math.round(v).toLocaleString('en-IN'); } } },
                grid: { borderColor: gridClr }
            }).render();
        } else {
            el2.innerHTML = '<div style="text-align:center; padding:70px 10px; color:var(--erp-text-muted); font-size:12px;">No customer dispatches in this range.</div>';
        }
    }

    // 3. Order Fulfillment Donut
    var el3 = document.querySelector('#dspFulfillDonut');
    if (el3) {
        var oVals = [parseFloat(fsplit.fg_ready || 0), parseFloat(fsplit.in_plan || 0), parseFloat(fsplit.net_shortage || 0)];
        if (oVals[0] + oVals[1] + oVals[2] > 0) {
            new ApexCharts(el3, {
                chart: { type: 'donut', height: 260, background: 'transparent' },
                theme: { mode: isLight ? 'light' : 'dark' },
                series: oVals,
                labels: ['FG Ready Stock', 'In Active Plan', 'Net Shortage'],
                colors: ['#10b981', '#06b6d4', '#ef4444'],
                legend: { position: 'bottom' },
                tooltip: { y: { formatter: function(v){ return v.toLocaleString('en-IN') + ' Kg'; } } }
            }).render();
        } else {
            el3.innerHTML = '<div style="text-align:center; padding:70px 10px; color:var(--erp-text-muted); font-size:12px;">No open customer backlog.</div>';
        }
    }

    // 4. FG Ready Stock Bar
    var el4 = document.querySelector('#dspFgBar');
    if (el4) {
        if (fgs && fgs.length) {
            new ApexCharts(el4, {
                chart: { type: 'bar', height: 260, toolbar: { show: false }, background: 'transparent' },
                theme: { mode: isLight ? 'light' : 'dark' },
                series: [{ name: 'FG Ready (Kg)', data: fgs.map(function(f){ return Math.round(parseFloat(f.fg_kg || 0)); }) }],
                colors: ['#e37209'],
                plotOptions: { bar: { horizontal: true, borderRadius: 5, barHeight: '55%' } },
                dataLabels: { enabled: false },
                xaxis: { categories: fgs.map(function(f){ return ((f.product_name || 'FG') + (f.grade_name ? ' ' + f.grade_name : '')).substring(0, 20); }) },
                tooltip: { y: { formatter: function(v){ return v.toLocaleString('en-IN') + ' Kg'; } } },
                grid: { borderColor: gridClr }
            }).render();
        } else {
            el4.innerHTML = '<div style="text-align:center; padding:70px 10px; color:var(--erp-text-muted); font-size:12px;">No FG stock currently on floor.</div>';
        }
    }
})();
</script>
