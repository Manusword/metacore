<?php
$from_date    = $dash['from_date'] ?? date('Y-m-d', strtotime('-29 days'));
$to_date      = $dash['to_date'] ?? date('Y-m-d');
$days_span    = (int)($dash['days_span'] ?? 30);
$kpi          = $dash['kpi'] ?? array();
$daily_series = $dash['daily_series'] ?? array();
$mc_downtime  = $dash['mc_downtime'] ?? array();
$stage_counts = $dash['stage_counts'] ?? array();
$machines     = $dash['machines'] ?? array();
$bd_map       = $dash['bd_map'] ?? array();
$open_bds     = $dash['open_bds'] ?? array();
$cat_split    = $dash['cat_split'] ?? array('MBD'=>0,'EBD'=>0,'Other'=>0);
$recent_parts = $dash['recent_parts'] ?? array();

$todayYmd   = date('Y-m-d');
$last7Ymd   = date('Y-m-d', strtotime('-6 days'));
$last30Ymd  = date('Y-m-d', strtotime('-29 days'));
$last60Ymd  = date('Y-m-d', strtotime('-59 days'));
$monthStart = date('Y-m-01');
?>
<style>
    .mcd-wrap { color: var(--erp-text); padding-bottom: 24px; }
    .mcd-hero {
        background: var(--erp-surface); border: 1px solid var(--erp-border);
        border-radius: 14px; padding: 14px 18px; margin-bottom: 14px;
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
        box-shadow: var(--erp-shadow);
    }
    .mcd-hero h4 { margin: 0; font-size: 18px; font-weight: 800; color: var(--erp-text-strong); display: flex; align-items: center; gap: 9px; }
    .mcd-hero p  { margin: 2px 0 0; font-size: 12px; color: var(--erp-text-muted); }
    .mcd-filter  { display: flex; align-items: center; gap: 7px; flex-wrap: wrap; }
    .mcd-filter input[type="date"] {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border-strong); color: var(--erp-text-strong);
        border-radius: 8px; padding: 5px 9px; font-size: 12px;
    }
    .mcd-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 8px;
        font-size: 12px; font-weight: 700; text-decoration: none !important; border: 1px solid var(--erp-border-strong);
        background: var(--erp-surface-2); color: var(--erp-text-strong) !important; cursor: pointer;
    }
    .mcd-btn:hover { border-color: #e37209; color: var(--erp-accent-text) !important; }
    .mcd-btn.primary { background: #e37209 !important; border-color: #e37209 !important; color: #ffffff !important; }
    .mcd-btn.danger  { background: #dc2626 !important; border-color: #b91c1c !important; color: #ffffff !important; }
    .mcd-chip {
        padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text);
    }
    .mcd-chip.active, .mcd-chip:hover { background: #e37209; border-color: #e37209; color: #fff; }

    .mcd-kpis { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
    @media (max-width: 1250px) { .mcd-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 650px)  { .mcd-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .mcd-kpi {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 12px;
        padding: 13px 15px; border-left: 4px solid #e37209; box-shadow: var(--erp-shadow);
    }
    .mcd-kpi.green  { border-left-color: #10b981; }
    .mcd-kpi.cyan   { border-left-color: #06b6d4; }
    .mcd-kpi.amber  { border-left-color: #f59e0b; }
    .mcd-kpi.purple { border-left-color: #8b5cf6; }
    .mcd-kpi.red    { border-left-color: #ef4444; }
    .mcd-kpi .kl { font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .45px; color: var(--erp-text-muted); }
    .mcd-kpi .kv { font-size: 19px; font-weight: 800; color: var(--erp-text-strong); margin: 4px 0 2px; line-height: 1.15; }
    .mcd-kpi .ks { font-size: 11px; color: var(--erp-text-muted); }

    .mcd-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border);
        border-radius: 14px; padding: 15px 17px; margin-bottom: 16px; box-shadow: var(--erp-shadow);
    }
    .mcd-sec {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
        font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: .55px;
        color: var(--erp-text-strong); margin-bottom: 12px; padding-bottom: 8px;
        border-bottom: 1px solid var(--erp-border);
    }
    .mcd-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
    .mcd-tbl th {
        background: var(--erp-thead-bg); color: var(--erp-text-strong); font-size: 10.5px;
        text-transform: uppercase; font-weight: 800; padding: 8px 9px;
        border-bottom: 1px solid var(--erp-border); white-space: nowrap;
    }
    .mcd-tbl td { padding: 7px 9px; border-bottom: 1px solid var(--erp-border); color: var(--erp-text); vertical-align: middle; }
    .mcd-tbl tr:hover td { background: var(--erp-row-hover); }
    .mcd-b { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 700; white-space: nowrap; }
    .mcd-b.ok   { background: var(--erp-green-soft); color: var(--erp-green); }
    .mcd-b.warn { background: var(--erp-amber-soft); color: var(--erp-amber); }
    .mcd-b.bad  { background: var(--erp-red-soft);   color: var(--erp-red); }
    .mcd-b.info { background: var(--erp-cyan-soft);  color: var(--erp-cyan); }
</style>

<div class="main-content mcd-wrap">
    <!-- Hero Header -->
    <div class="mcd-hero">
        <div>
            <h4><i class="i-Wrench text-warning"></i> Machine Fleet &amp; Maintenance Health Dashboard</h4>
            <p>Last <?php echo $days_span; ?> Days live machine availability, breakdown trends, MTTR, downtime hotspots &amp; spare consumption</p>
        </div>
        <div class="mcd-filter">
            <button type="button" class="mcd-chip <?php echo ($from_date === $last7Ymd && $to_date === $todayYmd) ? 'active' : ''; ?>" onclick="quickMcDash('<?php echo $last7Ymd; ?>','<?php echo $todayYmd; ?>')">7D</button>
            <button type="button" class="mcd-chip <?php echo ($from_date === $last30Ymd && $to_date === $todayYmd) ? 'active' : ''; ?>" onclick="quickMcDash('<?php echo $last30Ymd; ?>','<?php echo $todayYmd; ?>')">Last 30 Days</button>
            <button type="button" class="mcd-chip <?php echo ($from_date === $monthStart && $to_date === $todayYmd) ? 'active' : ''; ?>" onclick="quickMcDash('<?php echo $monthStart; ?>','<?php echo $todayYmd; ?>')">This Month</button>
            <button type="button" class="mcd-chip <?php echo ($from_date === $last60Ymd && $to_date === $todayYmd) ? 'active' : ''; ?>" onclick="quickMcDash('<?php echo $last60Ymd; ?>','<?php echo $todayYmd; ?>')">60D</button>
            <input type="date" id="mcd_fdate" value="<?php echo htmlspecialchars($from_date); ?>">
            <span style="color:var(--erp-text-muted); font-size:11.5px;">to</span>
            <input type="date" id="mcd_tdate" value="<?php echo htmlspecialchars($to_date); ?>">
            <button type="button" class="mcd-btn primary" onclick="reloadMcDash()">Apply</button>
            <a class="mcd-btn danger" href="<?php echo base_url('index.php/Welcome/home?Maintenance/add_breakdown'); ?>">+ Log Breakdown</a>
            <a class="mcd-btn" href="<?php echo base_url('index.php/Welcome/home?Machine/list'); ?>">Fleet List</a>
        </div>
    </div>

    <!-- 6 KPI Cards -->
    <div class="mcd-kpis">
        <div class="mcd-kpi green">
            <div class="kl">Fleet Availability</div>
            <div class="kv" style="color:<?php echo floatval($kpi['avail_pct'] ?? 100) >= 85 ? 'var(--erp-green)' : 'var(--erp-red)'; ?>;"><?php echo number_format(floatval($kpi['avail_pct'] ?? 100), 1); ?>%</div>
            <div class="ks"><?php echo intval($kpi['working_mc'] ?? 0); ?> Working &bull; <?php echo intval($kpi['down_mc'] ?? 0); ?> Down / <?php echo intval($kpi['total_mc'] ?? 0); ?> Total</div>
        </div>
        <div class="mcd-kpi red">
            <div class="kl">Open Breakdowns</div>
            <div class="kv" style="color:<?php echo intval($kpi['open_bds_cnt'] ?? 0) > 0 ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;"><?php echo intval($kpi['open_bds_cnt'] ?? 0); ?> Active</div>
            <div class="ks"><?php echo intval($kpi['period_bds_cnt'] ?? 0); ?> Total in selected period</div>
        </div>
        <div class="mcd-kpi">
            <div class="kl">Total Downtime</div>
            <div class="kv" style="color:var(--erp-accent-text);"><?php echo number_format(floatval($kpi['downtime_hrs'] ?? 0), 1); ?> Hrs</div>
            <div class="ks">MTTR: <b><?php echo number_format(floatval($kpi['mttr_hrs'] ?? 0), 1); ?> Hrs/BD</b></div>
        </div>
        <div class="mcd-kpi amber">
            <div class="kl">Maintenance Cost</div>
            <div class="kv" style="color:var(--erp-amber);">₹<?php echo number_format(floatval($kpi['total_cost'] ?? 0), 0); ?></div>
            <div class="ks">Spares &amp; external repair spend</div>
        </div>
        <div class="mcd-kpi cyan">
            <div class="kl">MBD vs EBD Split</div>
            <div class="kv" style="color:var(--erp-cyan);"><?php echo intval($cat_split['MBD'] ?? 0); ?> / <?php echo intval($cat_split['EBD'] ?? 0); ?></div>
            <div class="ks">Mech / Elec &bull; Other: <?php echo intval($cat_split['Other'] ?? 0); ?></div>
        </div>
        <div class="mcd-kpi purple">
            <div class="kl">Spares Replaced</div>
            <div class="kv"><?php echo count($recent_parts); ?> Items</div>
            <div class="ks">Recent breakdown spare entries</div>
        </div>
    </div>

    <!-- HERO CHART: Daily Breakdown Count vs Downtime Hours -->
    <div class="mcd-card">
        <div class="mcd-sec">
            <span>🔧 Last <?php echo $days_span; ?> Days — Daily Breakdown Frequency vs Downtime Hours (Hrs)</span>
            <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">Red Bars = Downtime (Hrs) &bull; Orange Line = Breakdown Count</span>
        </div>
        <div id="mcTrendChart" style="min-height:310px;"></div>
    </div>

    <!-- Row 2: 3 Breakdown Charts -->
    <div class="row">
        <div class="col-lg-5 mb-3">
            <div class="mcd-card h-100 mb-0">
                <div class="mcd-sec">
                    <span>Machine-Wise Downtime Hotspots (Hrs)</span>
                    <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">Highest impact machines</span>
                </div>
                <div id="mcDownBar" style="min-height:255px;"></div>
            </div>
        </div>
        <div class="col-lg-3 mb-3">
            <div class="mcd-card h-100 mb-0">
                <div class="mcd-sec">
                    <span>Breakdown Category</span>
                    <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">MBD / EBD / Other</span>
                </div>
                <div id="mcCatDonut" style="min-height:255px;"></div>
            </div>
        </div>
        <div class="col-lg-4 mb-3">
            <div class="mcd-card h-100 mb-0">
                <div class="mcd-sec">
                    <span>Machine Fleet by Stage</span>
                    <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;"><?php echo intval($kpi['total_mc'] ?? 0); ?> Assets</span>
                </div>
                <div id="mcStageDonut" style="min-height:255px;"></div>
            </div>
        </div>
    </div>

    <!-- Row 3: Live Open Breakdowns & Fleet Status Table -->
    <div class="row">
        <div class="col-lg-6 mb-3">
            <div class="mcd-card h-100 mb-0">
                <div class="mcd-sec">
                    <span>Live Open Breakdowns (<?php echo count($open_bds); ?>)</span>
                    <a href="<?php echo base_url('index.php/Welcome/home?Maintenance/list_breakdown'); ?>" style="font-size:11px; color:var(--erp-cyan); text-decoration:none; text-transform:none;">All Breakdowns &rarr;</a>
                </div>
                <div class="table-responsive" style="max-height:290px; overflow-y:auto;">
                    <table class="mcd-tbl">
                        <thead><tr><th>Machine</th><th>Type</th><th>Problem</th><th class="text-center">Status</th><th class="text-center">Action</th></tr></thead>
                        <tbody>
                            <?php if (!empty($open_bds)): foreach ($open_bds as $bd): ?>
                            <tr>
                                <td style="font-weight:800; color:var(--erp-text-strong);"><?php echo htmlspecialchars($bd['mname'] ?: ('M/C #' . $bd['mc_no'])); ?></td>
                                <td><span class="mcd-b info"><?php echo htmlspecialchars($bd['type2'] ?: 'BD'); ?></span></td>
                                <td style="font-size:11.5px;"><?php echo htmlspecialchars(mb_strimwidth((string)$bd['problem'], 0, 42, '...')); ?></td>
                                <td class="text-center"><span class="mcd-b bad"><?php echo htmlspecialchars($bd['active']); ?></span></td>
                                <td class="text-center"><a class="mcd-btn" style="padding:3px 8px; font-size:11px;" href="<?php echo base_url('index.php/Welcome/home?Maintenance/add_breakdown/' . intval($bd['maint_problem_id'])); ?>">Update</a></td>
                            </tr>
                            <?php endforeach; else: ?>
                            <tr><td colspan="5" class="text-center" style="padding:20px; color:var(--erp-green); font-weight:700;">Zero open breakdowns — all machines running smoothly!</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-3">
            <div class="mcd-card h-100 mb-0">
                <div class="mcd-sec">
                    <span>Machine Fleet Health &amp; Period Output (<?php echo count($machines); ?>)</span>
                    <a href="<?php echo base_url('index.php/Welcome/home?Machine/list'); ?>" style="font-size:11px; color:var(--erp-cyan); text-decoration:none; text-transform:none;">Machine Timeline &rarr;</a>
                </div>
                <div class="table-responsive" style="max-height:290px; overflow-y:auto;">
                    <table class="mcd-tbl">
                        <thead><tr><th>Machine Name</th><th>Stage</th><th class="text-right">Period Kg</th><th class="text-center">Eff %</th><th class="text-center">Status</th></tr></thead>
                        <tbody>
                            <?php foreach ($machines as $m):
                                $mid = intval($m['mc_id']);
                                $bi  = $bd_map[$mid] ?? null;
                                $is_dn = ($bi && !empty($bi['has_full_stop'])) || ($m['status'] === 'Under Maintenance');
                            ?>
                            <tr>
                                <td style="font-weight:800; color:var(--erp-text-strong);"><?php echo htmlspecialchars($m['name']); ?></td>
                                <td style="font-size:11px; color:var(--erp-text-muted);"><?php echo htmlspecialchars($m['process_stage'] ?: $m['type']); ?></td>
                                <td class="text-right" style="font-weight:700; color:var(--erp-green);"><?php echo number_format(floatval($m['month_kg']), 1); ?></td>
                                <td class="text-center"><?php echo floatval($m['month_eff']) > 0 ? number_format(floatval($m['month_eff']), 1) . '%' : '—'; ?></td>
                                <td class="text-center"><span class="mcd-b <?php echo $is_dn ? 'bad' : 'ok'; ?>"><?php echo $is_dn ? 'Breakdown' : 'Working'; ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function quickMcDash(f, t) { $('#mcd_fdate').val(f); $('#mcd_tdate').val(t); reloadMcDash(); }
function reloadMcDash() {
    var f = $('#mcd_fdate').val(), t = $('#mcd_tdate').val();
    if (typeof showPage === 'function') showPage('Welcome/machine_dashboard?from_date=' + encodeURIComponent(f) + '&to_date=' + encodeURIComponent(t));
    else window.location.href = '<?php echo base_url(); ?>index.php/Welcome/home?Welcome/machine_dashboard&from_date=' + encodeURIComponent(f) + '&to_date=' + encodeURIComponent(t);
}

(function initMachineCharts() {
    if (typeof ApexCharts === 'undefined') return;
    var isLight = (document.documentElement.getAttribute('data-theme') === 'light');
    var gridClr = isLight ? '#e2e8f0' : 'rgba(255,255,255,0.08)';
    var daily   = <?php echo json_encode($daily_series); ?>;
    var mcDown  = <?php echo json_encode($mc_downtime); ?>;
    var stages  = <?php echo json_encode($stage_counts); ?>;

    // 1. Daily Breakdowns vs Downtime
    var el1 = document.querySelector('#mcTrendChart');
    if (el1 && daily && daily.length) {
        new ApexCharts(el1, {
            chart: { type: 'line', height: 310, toolbar: { show: true }, background: 'transparent' },
            theme: { mode: isLight ? 'light' : 'dark' },
            series: [
                { name: 'Downtime (Hrs)', type: 'column', data: daily.map(function(r){ return parseFloat(r.down_hrs || 0); }) },
                { name: 'Breakdowns (Count)', type: 'line', data: daily.map(function(r){ return parseInt(r.bd_cnt || 0, 10); }) }
            ],
            colors: ['#ef4444', '#e37209'],
            stroke: { width: [0, 3], curve: 'smooth' },
            plotOptions: { bar: { borderRadius: 4, columnWidth: '58%' } },
            markers: { size: [0, 4] },
            dataLabels: { enabled: false },
            xaxis: { categories: daily.map(function(r){ return r.label; }), labels: { rotate: -45, style: { fontSize: '10px' } } },
            yaxis: [
                { title: { text: 'Downtime (Hrs)' }, min: 0 },
                { opposite: true, title: { text: 'Breakdown Count' }, min: 0, forceNiceScale: true }
            ],
            grid: { borderColor: gridClr },
            legend: { position: 'top' }
        }).render();
    }

    // 2. Machine Downtime Bar
    var el2 = document.querySelector('#mcDownBar');
    if (el2) {
        if (mcDown && mcDown.length) {
            new ApexCharts(el2, {
                chart: { type: 'bar', height: 255, toolbar: { show: false }, background: 'transparent' },
                theme: { mode: isLight ? 'light' : 'dark' },
                series: [{ name: 'Downtime (Hrs)', data: mcDown.map(function(m){ return parseFloat(m.hrs || 0); }) }],
                colors: ['#ef4444'],
                plotOptions: { bar: { horizontal: true, borderRadius: 5, barHeight: '55%' } },
                dataLabels: { enabled: false },
                xaxis: { categories: mcDown.map(function(m){ return (m.name || 'M/C').substring(0, 18); }) },
                tooltip: { y: { formatter: function(v){ return v.toFixed(1) + ' Hrs'; } } },
                grid: { borderColor: gridClr }
            }).render();
        } else {
            el2.innerHTML = '<div style="text-align:center; padding:70px 10px; color:var(--erp-green); font-size:12px; font-weight:700;">No machine downtime recorded in this period!</div>';
        }
    }

    // 3. Breakdown Type Donut
    var el3 = document.querySelector('#mcCatDonut');
    if (el3) {
        var cVals = [<?php echo intval($cat_split['MBD'] ?? 0); ?>, <?php echo intval($cat_split['EBD'] ?? 0); ?>, <?php echo intval($cat_split['Other'] ?? 0); ?>];
        if (cVals[0] + cVals[1] + cVals[2] > 0) {
            new ApexCharts(el3, {
                chart: { type: 'donut', height: 255, background: 'transparent' },
                theme: { mode: isLight ? 'light' : 'dark' },
                series: cVals,
                labels: ['Mechanical (MBD)', 'Electrical (EBD)', 'Other / Process'],
                colors: ['#ef4444', '#f59e0b', '#06b6d4'],
                legend: { position: 'bottom' }
            }).render();
        } else {
            el3.innerHTML = '<div style="text-align:center; padding:70px 10px; color:var(--erp-text-muted); font-size:12px;">Zero breakdowns logged.</div>';
        }
    }

    // 4. Fleet by Process Stage Donut
    var el4 = document.querySelector('#mcStageDonut');
    if (el4) {
        var sKeys = Object.keys(stages || {});
        if (sKeys.length) {
            new ApexCharts(el4, {
                chart: { type: 'donut', height: 255, background: 'transparent' },
                theme: { mode: isLight ? 'light' : 'dark' },
                series: sKeys.map(function(k){ return parseInt(stages[k], 10); }),
                labels: sKeys,
                colors: ['#e37209', '#10b981', '#06b6d4', '#8b5cf6', '#f59e0b', '#ef4444'],
                legend: { position: 'bottom' }
            }).render();
        }
    }
})();
</script>
