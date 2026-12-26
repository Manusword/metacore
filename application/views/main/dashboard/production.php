<?php
$from_date       = $dash['from_date'] ?? date('Y-m-d', strtotime('-29 days'));
$to_date         = $dash['to_date'] ?? date('Y-m-d');
$days_span       = (int)($dash['days_span'] ?? 30);
$kpi             = $dash['kpi'] ?? array();
$by_mc           = $dash['by_mc'] ?? array();
$by_op           = $dash['by_op'] ?? array();
$daily_series    = $dash['daily_series'] ?? array();
$mat_split       = $dash['mat_split'] ?? array('SS' => 0, 'GI' => 0);
$prod_mix        = $dash['prod_mix'] ?? array();
$scrap_by_reason = $dash['scrap_by_reason'] ?? array();
$recent_scrap    = $dash['recent_scrap'] ?? array();
$active_plans    = $dash['active_plans'] ?? array();
$bd_map          = $dash['bd_map'] ?? array();

$todayYmd   = date('Y-m-d');
$last7Ymd   = date('Y-m-d', strtotime('-6 days'));
$last30Ymd  = date('Y-m-d', strtotime('-29 days'));
$last60Ymd  = date('Y-m-d', strtotime('-59 days'));
$monthStart = date('Y-m-01');
?>
<style>
    .prdd-wrap { color: var(--erp-text); padding-bottom: 24px; }
    .prdd-hero {
        background: var(--erp-surface); border: 1px solid var(--erp-border);
        border-radius: 14px; padding: 14px 18px; margin-bottom: 14px;
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
        box-shadow: var(--erp-shadow);
    }
    .prdd-hero h4 { margin: 0; font-size: 18px; font-weight: 800; color: var(--erp-text-strong); display: flex; align-items: center; gap: 9px; }
    .prdd-hero p  { margin: 2px 0 0; font-size: 12px; color: var(--erp-text-muted); }
    .prdd-filter  { display: flex; align-items: center; gap: 7px; flex-wrap: wrap; }
    .prdd-filter input[type="date"] {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border-strong); color: var(--erp-text-strong);
        border-radius: 8px; padding: 5px 9px; font-size: 12px;
    }
    .prdd-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 8px;
        font-size: 12px; font-weight: 700; text-decoration: none !important; border: 1px solid var(--erp-border-strong);
        background: var(--erp-surface-2); color: var(--erp-text-strong) !important; cursor: pointer;
    }
    .prdd-btn:hover { border-color: #e37209; color: var(--erp-accent-text) !important; }
    .prdd-btn.primary { background: #e37209 !important; border-color: #e37209 !important; color: #ffffff !important; }
    .prdd-btn.info    { background: #0284c7 !important; border-color: #0369a1 !important; color: #ffffff !important; }
    .prdd-chip {
        padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text);
    }
    .prdd-chip.active, .prdd-chip:hover { background: #e37209; border-color: #e37209; color: #fff; }

    .prdd-kpis { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
    @media (max-width: 1250px) { .prdd-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 650px)  { .prdd-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .prdd-kpi {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 12px;
        padding: 13px 15px; border-left: 4px solid #e37209; box-shadow: var(--erp-shadow);
    }
    .prdd-kpi.green  { border-left-color: #10b981; }
    .prdd-kpi.cyan   { border-left-color: #06b6d4; }
    .prdd-kpi.amber  { border-left-color: #f59e0b; }
    .prdd-kpi.purple { border-left-color: #8b5cf6; }
    .prdd-kpi.red    { border-left-color: #ef4444; }
    .prdd-kpi .kl { font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .45px; color: var(--erp-text-muted); }
    .prdd-kpi .kv { font-size: 19px; font-weight: 800; color: var(--erp-text-strong); margin: 4px 0 2px; line-height: 1.15; }
    .prdd-kpi .ks { font-size: 11px; color: var(--erp-text-muted); }

    .prdd-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border);
        border-radius: 14px; padding: 15px 17px; margin-bottom: 16px; box-shadow: var(--erp-shadow);
    }
    .prdd-sec {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
        font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: .55px;
        color: var(--erp-text-strong); margin-bottom: 12px; padding-bottom: 8px;
        border-bottom: 1px solid var(--erp-border);
    }
    .prdd-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
    .prdd-tbl th {
        background: var(--erp-thead-bg); color: var(--erp-text-strong); font-size: 10.5px;
        text-transform: uppercase; font-weight: 800; padding: 8px 9px;
        border-bottom: 1px solid var(--erp-border); white-space: nowrap;
    }
    .prdd-tbl td { padding: 7px 9px; border-bottom: 1px solid var(--erp-border); color: var(--erp-text); vertical-align: middle; }
    .prdd-tbl tr:hover td { background: var(--erp-row-hover); }
    .prdd-b { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 700; white-space: nowrap; }
    .prdd-b.ok   { background: var(--erp-green-soft); color: var(--erp-green); }
    .prdd-b.warn { background: var(--erp-amber-soft); color: var(--erp-amber); }
    .prdd-b.bad  { background: var(--erp-red-soft);   color: var(--erp-red); }
    .prdd-b.info { background: var(--erp-cyan-soft);  color: var(--erp-cyan); }
</style>

<div class="main-content prdd-wrap">
    <!-- Hero Header -->
    <div class="prdd-hero">
        <div>
            <h4><i class="i-Gear text-warning"></i> Wire Rope &amp; Strand Production Analytics Dashboard</h4>
            <p>Last <?php echo $days_span; ?> Days FG/WIP output, machine OEE efficiency, shift balance, active plans, operators &amp; scrap monitoring</p>
        </div>
        <div class="prdd-filter">
            <button type="button" class="prdd-chip <?php echo ($from_date === $last7Ymd && $to_date === $todayYmd) ? 'active' : ''; ?>" onclick="quickPrdDash('<?php echo $last7Ymd; ?>','<?php echo $todayYmd; ?>')">7D</button>
            <button type="button" class="prdd-chip <?php echo ($from_date === $last30Ymd && $to_date === $todayYmd) ? 'active' : ''; ?>" onclick="quickPrdDash('<?php echo $last30Ymd; ?>','<?php echo $todayYmd; ?>')">Last 30 Days</button>
            <button type="button" class="prdd-chip <?php echo ($from_date === $monthStart && $to_date === $todayYmd) ? 'active' : ''; ?>" onclick="quickPrdDash('<?php echo $monthStart; ?>','<?php echo $todayYmd; ?>')">This Month</button>
            <button type="button" class="prdd-chip <?php echo ($from_date === $last60Ymd && $to_date === $todayYmd) ? 'active' : ''; ?>" onclick="quickPrdDash('<?php echo $last60Ymd; ?>','<?php echo $todayYmd; ?>')">60D</button>
            <input type="date" id="prdd_fdate" value="<?php echo htmlspecialchars($from_date); ?>">
            <span style="color:var(--erp-text-muted); font-size:11.5px;">to</span>
            <input type="date" id="prdd_tdate" value="<?php echo htmlspecialchars($to_date); ?>">
            <button type="button" class="prdd-btn primary" onclick="reloadPrdDash()">Apply</button>
            <a class="prdd-btn info" href="<?php echo base_url('index.php/Welcome/home?Production/rope_pro_add'); ?>">+ Prod Entry</a>
            <a class="prdd-btn" href="<?php echo base_url('index.php/Welcome/home?Production/add_scrap'); ?>">+ Scrap</a>
        </div>
    </div>

    <!-- 6 KPI Cards -->
    <div class="prdd-kpis">
        <div class="prdd-kpi green">
            <div class="kl">Total Output (Kg)</div>
            <div class="kv" style="color:var(--erp-green);"><?php echo number_format(floatval($kpi['total_kg'] ?? 0), 1); ?> Kg</div>
            <div class="ks">FG: <b><?php echo number_format(floatval($kpi['fg_kg'] ?? 0), 1); ?></b> &bull; WIP: <?php echo number_format(floatval($kpi['wip_kg'] ?? 0), 1); ?> Kg</div>
        </div>
        <div class="prdd-kpi cyan">
            <div class="kl">Length &amp; Spools</div>
            <div class="kv" style="color:var(--erp-cyan);"><?php echo number_format(floatval($kpi['total_mtr'] ?? 0), 0); ?> m</div>
            <div class="ks"><?php echo intval($kpi['total_spools'] ?? 0); ?> Spools &bull; <?php echo intval($kpi['entries_cnt'] ?? 0); ?> Runs</div>
        </div>
        <div class="prdd-kpi">
            <div class="kl">Avg Efficiency</div>
            <div class="kv" style="color:var(--erp-accent-text);"><?php echo number_format(floatval($kpi['avg_eff'] ?? 0), 1); ?>%</div>
            <div class="ks">Run: <?php echo number_format(floatval($kpi['run_hrs'] ?? 0), 1); ?>h &bull; Down: <?php echo number_format(floatval($kpi['down_hrs'] ?? 0), 1); ?>h</div>
        </div>
        <div class="prdd-kpi purple">
            <div class="kl">Active Plans Progress</div>
            <div class="kv"><?php echo number_format(floatval($kpi['plan_pct'] ?? 0), 1); ?>%</div>
            <div class="ks"><?php echo intval($kpi['active_plans_cnt'] ?? 0); ?> Plans (<?php echo number_format(floatval($kpi['plan_done_kg'] ?? 0), 0); ?>/<?php echo number_format(floatval($kpi['plan_target_kg'] ?? 0), 0); ?> Kg)</div>
        </div>
        <div class="prdd-kpi amber">
            <div class="kl">Shift A vs Shift B</div>
            <div class="kv" style="color:var(--erp-amber);"><?php echo number_format(floatval($kpi['shift_a_kg'] ?? 0), 0); ?> / <?php echo number_format(floatval($kpi['shift_b_kg'] ?? 0), 0); ?></div>
            <div class="ks">Kg produced across shifts</div>
        </div>
        <div class="prdd-kpi red">
            <div class="kl">Total Scrap &amp; Rate</div>
            <div class="kv" style="color:var(--erp-red);"><?php echo number_format(floatval($kpi['total_scrap'] ?? 0), 1); ?> Kg</div>
            <div class="ks">Rate: <b><?php echo number_format(floatval($kpi['scrap_pct'] ?? 0), 2); ?>%</b> &bull; Est: ₹<?php echo number_format(floatval($kpi['scrap_est_val'] ?? 0), 0); ?></div>
        </div>
    </div>

    <!-- HERO CHART: Daily Production (FG + WIP) vs Efficiency (%) & Scrap (Kg) -->
    <div class="prdd-card">
        <div class="prdd-sec">
            <span>⚙ Last <?php echo $days_span; ?> Days — Daily FG &amp; WIP Production (Kg) vs Scrap (Kg) &amp; Efficiency (%)</span>
            <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">Green = FG Kg &bull; Cyan = WIP Kg &bull; Red = Scrap Kg &bull; Orange Line = Avg Eff %</span>
        </div>
        <div id="prdDailyChart" style="min-height:330px;"></div>
    </div>

    <!-- Date-Wise Machine OEE Trend Graph -->
    <div class="prdd-card">
        <div class="prdd-sec">
            <span>&#9881; Date-Wise Machine OEE % Trend</span>
            <button type="button" class="prdd-btn" onclick="showPage('Plantops/oee?from_date=' + encodeURIComponent($('#prdd_fdate').val()) + '&to_date=' + encodeURIComponent($('#prdd_tdate').val()))">Open Full Date-Wise OEE &#8599;</button>
        </div>
        <div id="prdDailyOeeChart" style="min-height:245px;"></div>
    </div>

    <!-- Row 2: Machine Performance + Shift/Material Split + Scrap Breakdown -->
    <div class="row">
        <div class="col-lg-5 mb-3">
            <div class="prdd-card h-100 mb-0">
                <div class="prdd-sec">
                    <span>Machine-Wise Output (Kg) &amp; Efficiency (%)</span>
                    <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;"><?php echo count($by_mc); ?> Active Machines</span>
                </div>
                <div id="prdMcChart" style="min-height:265px;"></div>
            </div>
        </div>
        <div class="col-lg-3 mb-3">
            <div class="prdd-card h-100 mb-0">
                <div class="prdd-sec">
                    <span>Shift &amp; SS/GI Mix</span>
                    <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">Output Kg</span>
                </div>
                <div id="prdShiftDonut" style="min-height:265px;"></div>
            </div>
        </div>
        <div class="col-lg-4 mb-3">
            <div class="prdd-card h-100 mb-0">
                <div class="prdd-sec">
                    <span>Scrap by Cause (Kg)</span>
                    <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">SS: <?php echo number_format(floatval($kpi['ss_scrap_kg'] ?? 0), 1); ?> | GI: <?php echo number_format(floatval($kpi['gi_scrap_kg'] ?? 0), 1); ?> Kg</span>
                </div>
                <div id="prdScrapBar" style="min-height:265px;"></div>
            </div>
        </div>
    </div>

    <!-- Row 3: Active Plans & Operator Leaderboard + Recent Scrap -->
    <div class="row">
        <div class="col-lg-6 mb-3">
            <div class="prdd-card h-100 mb-0">
                <div class="prdd-sec">
                    <span>Operator Output &amp; Efficiency Leaderboard</span>
                    <a href="<?php echo base_url('index.php/Welcome/home?Production/list'); ?>" style="font-size:11px; color:var(--erp-cyan); text-decoration:none; text-transform:none;">Production Log &rarr;</a>
                </div>
                <div class="table-responsive" style="max-height:280px; overflow-y:auto;">
                    <table class="prdd-tbl">
                        <thead><tr><th>Operator</th><th class="text-center">Runs</th><th class="text-right">Output (Kg)</th><th class="text-right">Scrap (Kg)</th><th class="text-center">Avg Eff</th></tr></thead>
                        <tbody>
                            <?php if (!empty($by_op)): foreach (array_slice($by_op, 0, 10) as $op): ?>
                            <tr>
                                <td style="font-weight:800; color:var(--erp-text-strong);"><?php echo htmlspecialchars($op['name']); ?></td>
                                <td class="text-center"><?php echo intval($op['runs']); ?></td>
                                <td class="text-right" style="font-weight:800; color:var(--erp-green);"><?php echo number_format(floatval($op['kg']), 1); ?></td>
                                <td class="text-right" style="color:var(--erp-red);"><?php echo number_format(floatval($op['scrap']), 1); ?></td>
                                <td class="text-center"><span class="prdd-b <?php echo floatval($op['avg_eff']) >= 80 ? 'ok' : (floatval($op['avg_eff']) >= 60 ? 'warn' : 'bad'); ?>"><?php echo number_format(floatval($op['avg_eff']), 1); ?>%</span></td>
                            </tr>
                            <?php endforeach; else: ?>
                            <tr><td colspan="5" class="text-center" style="padding:20px; color:var(--erp-text-muted);">No production runs in this period.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-3">
            <div class="prdd-card h-100 mb-0">
                <div class="prdd-sec">
                    <span>Recent Scrap Entries &amp; Active Production Plans</span>
                    <a href="<?php echo base_url('index.php/Welcome/home?Production/scrap_list'); ?>" style="font-size:11px; color:var(--erp-cyan); text-decoration:none; text-transform:none;">Scrap Report &rarr;</a>
                </div>
                <div class="table-responsive" style="max-height:280px; overflow-y:auto;">
                    <table class="prdd-tbl">
                        <thead><tr><th>Date / Shift</th><th>Machine / Source</th><th>Reason</th><th class="text-right">Scrap (Kg)</th><th class="text-right">Value (₹)</th></tr></thead>
                        <tbody>
                            <?php if (!empty($recent_scrap)): foreach ($recent_scrap as $rs):
                                $q1s = floatval($rs['qty1'] ?? 0);
                                $q2s = floatval($rs['qty2'] ?? 0);
                                $shLbl = ($q1s > 0 && $q2s > 0) ? 'A+B' : ($q1s > 0 ? 'A' : ($q2s > 0 ? 'B' : ($rs['shift'] ?? '-')));
                            ?>
                            <tr>
                                <td><b><?php echo date('d M', strtotime($rs['entry_date'])); ?></b> <small style="color:var(--erp-text-muted);">Sh-<?php echo htmlspecialchars($shLbl); ?></small></td>
                                <td style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($rs['mc_name'] ?: ($rs['material_type'] . ' Scrap')); ?></td>
                                <td><span class="prdd-b warn"><?php echo htmlspecialchars($rs['scrap_category'] ?: 'Process'); ?></span></td>
                                <td class="text-right" style="font-weight:800; color:var(--erp-red);"><?php echo number_format(floatval($rs['total_scrap']), 2); ?></td>
                                <td class="text-right">₹<?php echo number_format(floatval($rs['est_value']), 0); ?></td>
                            </tr>
                            <?php endforeach; else: ?>
                            <tr><td colspan="5" class="text-center" style="padding:20px; color:var(--erp-text-muted);">No scrap yard entries in this date range.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function quickPrdDash(f, t) { $('#prdd_fdate').val(f); $('#prdd_tdate').val(t); reloadPrdDash(); }
function reloadPrdDash() {
    var f = $('#prdd_fdate').val(), t = $('#prdd_tdate').val();
    if (typeof showPage === 'function') showPage('Welcome/production_dashboard?from_date=' + encodeURIComponent(f) + '&to_date=' + encodeURIComponent(t));
    else window.location.href = '<?php echo base_url(); ?>index.php/Welcome/home?Welcome/production_dashboard&from_date=' + encodeURIComponent(f) + '&to_date=' + encodeURIComponent(t);
}

(function initProdCharts() {
    if (typeof ApexCharts === 'undefined') return;
    var isLight = (document.documentElement.getAttribute('data-theme') === 'light');
    var gridClr = isLight ? '#e2e8f0' : 'rgba(255,255,255,0.08)';
    var daily   = <?php echo json_encode($daily_series); ?>;
    var byMc    = <?php echo json_encode($by_mc); ?>;
    var sReason = <?php echo json_encode($scrap_by_reason); ?>;

    // 1. Daily Production vs Scrap & Efficiency Combo (shared left Y-axis scale for FG, WIP & Scrap)
    var el1 = document.querySelector('#prdDailyChart');
    if (el1 && daily && daily.length) {
        var kgMax = Math.max(10, Math.max.apply(null, daily.map(function(r){ return Math.max(parseFloat(r.fg_kg || 0), parseFloat(r.wip_kg || 0), parseFloat(r.scrap_kg || 0)); }))) * 1.15;
        kgMax = Math.ceil(kgMax / 10) * 10;
        new ApexCharts(el1, {
            chart: { type: 'line', height: 330, toolbar: { show: true }, background: 'transparent' },
            theme: { mode: isLight ? 'light' : 'dark' },
            series: [
                { name: 'FG Produced (Kg)', type: 'column', data: daily.map(function(r){ return parseFloat(r.fg_kg || 0); }) },
                { name: 'WIP Produced (Kg)', type: 'column', data: daily.map(function(r){ return parseFloat(r.wip_kg || 0); }) },
                { name: 'Scrap (Kg)', type: 'column', data: daily.map(function(r){ return parseFloat(r.scrap_kg || 0); }) },
                { name: 'Avg Efficiency (%)', type: 'line', data: daily.map(function(r){ return parseFloat(r.avg_eff || 0); }) }
            ],
            colors: ['#10b981', '#06b6d4', '#ef4444', '#e37209'],
            stroke: { width: [0, 0, 0, 3], curve: 'smooth' },
            plotOptions: { bar: { borderRadius: 3, columnWidth: '64%' } },
            markers: { size: [0, 0, 0, 3.5] },
            dataLabels: { enabled: false },
            xaxis: { categories: daily.map(function(r){ return r.label; }), labels: { rotate: -45, style: { fontSize: '10px' } } },
            yaxis: [
                { title: { text: 'Output & Scrap (Kg)' }, min: 0, max: kgMax },
                { show: false, min: 0, max: kgMax },
                { show: false, min: 0, max: kgMax },
                { opposite: true, title: { text: 'Efficiency (%)' }, min: 0, max: 120 }
            ],
            grid: { borderColor: gridClr },
            legend: { position: 'top' }
        }).render();
    }

    // 2. Machine-Wise Output & Efficiency Dual Chart
    var el2 = document.querySelector('#prdMcChart');
    if (el2) {
        if (byMc && byMc.length) {
            var topMc = byMc.slice(0, 8);
            new ApexCharts(el2, {
                chart: { type: 'line', height: 265, toolbar: { show: false }, background: 'transparent' },
                theme: { mode: isLight ? 'light' : 'dark' },
                series: [
                    { name: 'Output (Kg)', type: 'column', data: topMc.map(function(m){ return Math.round(parseFloat(m.kg || 0)); }) },
                    { name: 'Avg Eff (%)', type: 'line', data: topMc.map(function(m){ return parseFloat(m.avg_eff || 0); }) }
                ],
                colors: ['#10b981', '#e37209'],
                stroke: { width: [0, 3], curve: 'smooth' },
                plotOptions: { bar: { borderRadius: 4, columnWidth: '55%' } },
                markers: { size: [0, 4] },
                xaxis: { categories: topMc.map(function(m){ return (m.mc_name || 'M/C').substring(0, 14); }), labels: { rotate: -25, style: { fontSize: '10px' } } },
                yaxis: [
                    { title: { text: 'Kg' }, min: 0 },
                    { opposite: true, title: { text: 'Eff %' }, min: 0, max: 110 }
                ],
                grid: { borderColor: gridClr },
                legend: { position: 'top' }
            }).render();
        } else {
            el2.innerHTML = '<div style="text-align:center; padding:70px 10px; color:var(--erp-text-muted); font-size:12px;">No machine runs in selected period.</div>';
        }
    }

    // 3. Shift & Material Split Donut
    var el3 = document.querySelector('#prdShiftDonut');
    if (el3) {
        var shVals = [<?php echo round(floatval($kpi['shift_a_kg'] ?? 0), 1); ?>, <?php echo round(floatval($kpi['shift_b_kg'] ?? 0), 1); ?>];
        if (shVals[0] + shVals[1] > 0) {
            new ApexCharts(el3, {
                chart: { type: 'donut', height: 265, background: 'transparent' },
                theme: { mode: isLight ? 'light' : 'dark' },
                series: shVals,
                labels: ['Shift A (Kg)', 'Shift B (Kg)'],
                colors: ['#06b6d4', '#8b5cf6'],
                legend: { position: 'bottom' },
                tooltip: { y: { formatter: function(v){ return v.toLocaleString('en-IN') + ' Kg'; } } }
            }).render();
        } else {
            el3.innerHTML = '<div style="text-align:center; padding:70px 10px; color:var(--erp-text-muted); font-size:12px;">No shift data yet.</div>';
        }
    }

    // 4. Scrap by Reason Horizontal Bar
    var el4 = document.querySelector('#prdScrapBar');
    if (el4) {
        var rKeys = Object.keys(sReason || {});
        if (rKeys.length) {
            new ApexCharts(el4, {
                chart: { type: 'bar', height: 265, toolbar: { show: false }, background: 'transparent' },
                theme: { mode: isLight ? 'light' : 'dark' },
                series: [{ name: 'Scrap (Kg)', data: rKeys.map(function(k){ return parseFloat(sReason[k] || 0); }) }],
                colors: ['#ef4444'],
                plotOptions: { bar: { horizontal: true, borderRadius: 5, barHeight: '55%' } },
                dataLabels: { enabled: false },
                xaxis: { categories: rKeys },
                tooltip: { y: { formatter: function(v){ return v.toFixed(2) + ' Kg'; } } },
                grid: { borderColor: gridClr }
            }).render();
        } else {
            el4.innerHTML = '<div style="text-align:center; padding:70px 10px; color:var(--erp-text-muted); font-size:12px;">No categorized scrap logged in this range.</div>';
        }
    }

    // 5. Date-Wise Machine OEE % Trend Chart
    var elOee = document.querySelector('#prdDailyOeeChart');
    if (elOee && daily && daily.length) {
        new ApexCharts(elOee, {
            chart: { type: 'area', height: 245, toolbar: { show: false }, background: 'transparent' },
            theme: { mode: isLight ? 'light' : 'dark' },
            series: [
                { name: 'Daily OEE (%)', data: daily.map(function(r){ return parseFloat(r.oee_pct || 0); }) },
                { name: 'Avg Efficiency (%)', data: daily.map(function(r){ return parseFloat(r.avg_eff || 0); }) }
            ],
            colors: ['#16a34a', '#e37209'],
            stroke: { width: [3, 2], curve: 'smooth', dashArray: [0, 4] },
            fill: { type: 'gradient', gradient: { opacityFrom: 0.35, opacityTo: 0.04 } },
            dataLabels: { enabled: false },
            xaxis: { categories: daily.map(function(r){ return r.label; }), labels: { rotate: -35, style: { fontSize: '10px' } } },
            yaxis: { min: 0, max: 110, title: { text: 'OEE / Eff %' } },
            grid: { borderColor: gridClr },
            legend: { position: 'top' }
        }).render();
    }
})();
</script>
