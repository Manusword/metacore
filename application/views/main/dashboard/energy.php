<?php
$from_date    = $dash['from_date'] ?? date('Y-m-d', strtotime('-29 days'));
$to_date      = $dash['to_date'] ?? date('Y-m-d');
$days_span    = (int)($dash['days_span'] ?? 30);
$kpi          = $dash['kpi'] ?? array();
$daily_series = $dash['daily_series'] ?? array();

$todayYmd   = date('Y-m-d');
$last7Ymd   = date('Y-m-d', strtotime('-6 days'));
$last30Ymd  = date('Y-m-d', strtotime('-29 days'));
$last60Ymd  = date('Y-m-d', strtotime('-59 days'));
$monthStart = date('Y-m-01');
?>
<style>
    .engd-wrap { color: var(--erp-text); padding-bottom: 24px; }
    .engd-hero {
        background: var(--erp-surface); border: 1px solid var(--erp-border);
        border-radius: 14px; padding: 14px 18px; margin-bottom: 14px;
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
        box-shadow: var(--erp-shadow);
    }
    .engd-hero h4 { margin: 0; font-size: 18px; font-weight: 800; color: var(--erp-text-strong); display: flex; align-items: center; gap: 9px; }
    .engd-hero p  { margin: 2px 0 0; font-size: 12px; color: var(--erp-text-muted); }
    .engd-filter  { display: flex; align-items: center; gap: 7px; flex-wrap: wrap; }
    .engd-filter input[type="date"] {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border-strong); color: var(--erp-text-strong);
        border-radius: 8px; padding: 5px 9px; font-size: 12px;
    }
    .engd-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 7px 12px; border-radius: 8px;
        font-size: 12px; font-weight: 700; text-decoration: none !important; border: 1px solid var(--erp-border-strong);
        background: var(--erp-surface-2); color: var(--erp-text-strong) !important; cursor: pointer;
    }
    .engd-btn:hover { border-color: #e37209; color: var(--erp-accent-text) !important; }
    .engd-btn.primary { background: #e37209 !important; border-color: #e37209 !important; color: #ffffff !important; }
    .engd-btn.info    { background: #0284c7 !important; border-color: #0369a1 !important; color: #ffffff !important; }
    .engd-chip {
        padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text);
    }
    .engd-chip.active, .engd-chip:hover { background: #e37209; border-color: #e37209; color: #fff; }

    .engd-kpis { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
    @media (max-width: 1250px) { .engd-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 650px)  { .engd-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .engd-kpi {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 12px;
        padding: 13px 15px; border-left: 4px solid #e37209; box-shadow: var(--erp-shadow);
    }
    .engd-kpi.green  { border-left-color: #10b981; }
    .engd-kpi.cyan   { border-left-color: #06b6d4; }
    .engd-kpi.amber  { border-left-color: #f59e0b; }
    .engd-kpi.purple { border-left-color: #8b5cf6; }
    .engd-kpi.red    { border-left-color: #ef4444; }
    .engd-kpi .kl { font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .45px; color: var(--erp-text-muted); }
    .engd-kpi .kv { font-size: 20px; font-weight: 800; color: var(--erp-text-strong); margin: 4px 0 2px; line-height: 1.15; }
    .engd-kpi .ks { font-size: 11px; color: var(--erp-text-muted); }

    .engd-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border);
        border-radius: 14px; padding: 15px 17px; margin-bottom: 16px; box-shadow: var(--erp-shadow);
    }
    .engd-sec {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
        font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: .55px;
        color: var(--erp-text-strong); margin-bottom: 12px; padding-bottom: 8px;
        border-bottom: 1px solid var(--erp-border);
    }
    .engd-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
    .engd-tbl th {
        background: var(--erp-thead-bg); color: var(--erp-text-strong); font-size: 10.5px;
        text-transform: uppercase; font-weight: 800; padding: 8px 9px;
        border-bottom: 1px solid var(--erp-border); white-space: nowrap;
    }
    .engd-tbl td { padding: 7px 9px; border-bottom: 1px solid var(--erp-border); color: var(--erp-text); vertical-align: middle; }
    .engd-tbl tr:hover td { background: var(--erp-row-hover); }
    .engd-b { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 700; white-space: nowrap; }
    .engd-b.ok   { background: var(--erp-green-soft); color: var(--erp-green); }
    .engd-b.warn { background: var(--erp-amber-soft); color: var(--erp-amber); }
    .engd-b.bad  { background: var(--erp-red-soft);   color: var(--erp-red); }
    .engd-b.info { background: var(--erp-cyan-soft);  color: var(--erp-cyan); }
</style>

<div class="main-content engd-wrap">
    <!-- Hero Header -->
    <div class="engd-hero">
        <div>
            <h4><i class="i-Flash text-warning"></i> Gate Energy &amp; Production Comparison Dashboard</h4>
            <p>Last <?php echo $days_span; ?> Days daily gate electricity meter consumption (kWh) compared side-by-side with daily Wire Rope &amp; Strand production (Kg)</p>
        </div>
        <div class="engd-filter">
            <button type="button" class="engd-chip <?php echo ($from_date === $last7Ymd && $to_date === $todayYmd) ? 'active' : ''; ?>" onclick="quickEngDash('<?php echo $last7Ymd; ?>','<?php echo $todayYmd; ?>')">7D</button>
            <button type="button" class="engd-chip <?php echo ($from_date === $last30Ymd && $to_date === $todayYmd) ? 'active' : ''; ?>" onclick="quickEngDash('<?php echo $last30Ymd; ?>','<?php echo $todayYmd; ?>')">Last 30 Days</button>
            <button type="button" class="engd-chip <?php echo ($from_date === $monthStart && $to_date === $todayYmd) ? 'active' : ''; ?>" onclick="quickEngDash('<?php echo $monthStart; ?>','<?php echo $todayYmd; ?>')">This Month</button>
            <button type="button" class="engd-chip <?php echo ($from_date === $last60Ymd && $to_date === $todayYmd) ? 'active' : ''; ?>" onclick="quickEngDash('<?php echo $last60Ymd; ?>','<?php echo $todayYmd; ?>')">60D</button>
            <input type="date" id="engd_fdate" value="<?php echo htmlspecialchars($from_date); ?>">
            <span style="color:var(--erp-text-muted); font-size:11.5px;">to</span>
            <input type="date" id="engd_tdate" value="<?php echo htmlspecialchars($to_date); ?>">
            <button type="button" class="engd-btn primary" onclick="reloadEngDash()">Apply</button>
            <a class="engd-btn info" href="<?php echo base_url('index.php/Welcome/home?Maintenance/add_meter_reading'); ?>">+ Gate Reading</a>
            <a class="engd-btn" href="<?php echo base_url('index.php/Welcome/home?Maintenance/list_meter_reading'); ?>">Energy Report</a>
        </div>
    </div>

    <!-- 6 KPI Cards -->
    <div class="engd-kpis">
        <div class="engd-kpi">
            <div class="kl">Total Energy Consumed</div>
            <div class="kv" style="color:var(--erp-accent-text);"><?php echo number_format(floatval($kpi['total_kwh'] ?? 0), 0); ?> kWh</div>
            <div class="ks">Daily Avg: <?php echo number_format(floatval($kpi['avg_daily_kwh'] ?? 0), 1); ?> kWh &bull; <?php echo intval($kpi['reading_days'] ?? 0); ?> Days</div>
        </div>
        <div class="engd-kpi green">
            <div class="kl">Total Production (Kg)</div>
            <div class="kv" style="color:var(--erp-green);"><?php echo number_format(floatval($kpi['total_prod_kg'] ?? 0), 1); ?> Kg</div>
            <div class="ks"><?php echo intval($kpi['active_prod_days'] ?? 0); ?> Active Prod Days &bull; <?php echo number_format(floatval($kpi['total_prod_mtr'] ?? 0), 0); ?> m</div>
        </div>
        <div class="engd-kpi cyan">
            <div class="kl">Specific Energy</div>
            <div class="kv" style="color:var(--erp-cyan);"><?php echo floatval($kpi['spec_kwh_per_kg'] ?? 0) > 0 ? (number_format(floatval($kpi['spec_kwh_per_kg']), 2) . ' kWh/Kg') : '—'; ?></div>
            <div class="ks">Power Cost: <?php echo floatval($kpi['cost_per_kg'] ?? 0) > 0 ? ('₹' . number_format(floatval($kpi['cost_per_kg']), 2) . '/Kg') : '—'; ?></div>
        </div>
        <div class="engd-kpi amber">
            <div class="kl">Est. Power Bill (₹)</div>
            <div class="kv" style="color:var(--erp-amber);">₹<?php echo number_format(floatval($kpi['total_cost'] ?? 0), 0); ?></div>
            <div class="ks">Avg Tariff: ₹<?php echo number_format(floatval($kpi['avg_tariff'] ?? 0), 2); ?> / kWh</div>
        </div>
        <div class="engd-kpi purple">
            <div class="kl">Avg Power Factor (PF)</div>
            <div class="kv"><?php echo number_format(floatval($kpi['avg_pf'] ?? 0), 3); ?></div>
            <div class="ks">Peak MD: <b><?php echo number_format(floatval($kpi['peak_md_kva'] ?? 0), 1); ?> kVA</b></div>
        </div>
        <div class="engd-kpi red">
            <div class="kl">DG Backup Run</div>
            <div class="kv"><?php echo number_format(floatval($kpi['dg_hours'] ?? 0), 1); ?> Hrs</div>
            <div class="ks"><?php echo number_format(floatval($kpi['dg_units'] ?? 0), 0); ?> kWh &bull; <?php echo number_format(floatval($kpi['dg_diesel'] ?? 0), 1); ?> L Diesel</div>
        </div>
    </div>

    <!-- HERO CHART: Last 30 Days Daily Energy (kWh) vs Production (Kg) -->
    <div class="engd-card">
        <div class="engd-sec">
            <span>⚡ Last <?php echo $days_span; ?> Days — Daily Gate Energy (kWh) vs Daily Production Output (Kg)</span>
            <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">Bars = Daily Electricity Units (kWh) &bull; Line = Daily Wire Rope &amp; Strand Production (Kg)</span>
        </div>
        <div id="engVsProdChart" style="min-height:330px;"></div>
    </div>

    <!-- Secondary Charts Row -->
    <div class="row">
        <div class="col-lg-6 mb-3">
            <div class="engd-card h-100 mb-0">
                <div class="engd-sec">
                    <span>Specific Energy (kWh / Kg) &amp; Power Factor Trend</span>
                    <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">Lower kWh/Kg = Better Efficiency</span>
                </div>
                <div id="engEfficiencyChart" style="min-height:245px;"></div>
            </div>
        </div>
        <div class="col-lg-6 mb-3">
            <div class="engd-card h-100 mb-0">
                <div class="engd-sec">
                    <span>Daily Electricity Cost (₹) Trend</span>
                    <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">Total: ₹<?php echo number_format(floatval($kpi['total_cost'] ?? 0), 0); ?></span>
                </div>
                <div id="engCostChart" style="min-height:245px;"></div>
            </div>
        </div>
    </div>

    <!-- Date-by-Date Comparison Table (Newest First) -->
    <div class="engd-card">
        <div class="engd-sec">
            <span>Daily Energy vs Production Comparison Log (<?php echo date('d M', strtotime($from_date)) . ' – ' . date('d M Y', strtotime($to_date)); ?>)</span>
            <a href="<?php echo base_url('index.php/Welcome/home?Maintenance/list_meter_reading'); ?>" style="font-size:11px; color:var(--erp-cyan); text-decoration:none; text-transform:none;">Open Full Energy Report &rarr;</a>
        </div>
        <div class="table-responsive" style="max-height:420px; overflow-y:auto;">
            <table class="engd-tbl">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th class="text-right">Opening kWh</th>
                        <th class="text-right">Closing kWh</th>
                        <th class="text-right">Energy (kWh)</th>
                        <th class="text-right">Production (Kg)</th>
                        <th class="text-right">kWh / Kg</th>
                        <th class="text-right">Power ₹ / Kg</th>
                        <th class="text-center">PF</th>
                        <th class="text-right">Peak MD (kVA)</th>
                        <th class="text-right">Est. Cost (₹)</th>
                        <th class="text-center">Efficiency Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $rev_series = array_reverse($daily_series);
                    foreach ($rev_series as $row):
                        $kwh = (float)$row['kwh'];
                        $pkg = (float)$row['prod_kg'];
                        $kk  = (float)$row['kwh_per_kg'];
                        $pfv = (float)$row['pf'];
                        if (!$row['has_reading'] && $pkg <= 0) {
                            $stBadge = '<span class="engd-b" style="background:var(--erp-surface-2); color:var(--erp-text-muted);">No Entry</span>';
                        } elseif ($pkg <= 0 && $kwh > 0) {
                            $stBadge = '<span class="engd-b warn">Idle / No Prod</span>';
                        } elseif ($kk > 0 && $kk <= 1.2) {
                            $stBadge = '<span class="engd-b ok">Efficient</span>';
                        } elseif ($kk > 1.2 && $kk <= 2.2) {
                            $stBadge = '<span class="engd-b info">Normal</span>';
                        } else {
                            $stBadge = '<span class="engd-b bad">High kWh/Kg</span>';
                        }
                    ?>
                    <tr>
                        <td style="font-weight:800; white-space:nowrap;"><?php echo date('d M Y (D)', strtotime($row['date'])); ?></td>
                        <td class="text-right"><?php echo $row['has_reading'] ? number_format((float)$row['opening_kwh'], 1) : '—'; ?></td>
                        <td class="text-right" style="font-weight:700;"><?php echo $row['has_reading'] ? number_format((float)$row['closing_kwh'], 1) : '—'; ?></td>
                        <td class="text-right" style="font-weight:800; color:var(--erp-accent-text);"><?php echo number_format($kwh, 1); ?></td>
                        <td class="text-right" style="font-weight:800; color:<?php echo ($pkg > 0) ? 'var(--erp-green)' : 'var(--erp-text-muted)'; ?>;"><?php echo number_format($pkg, 1); ?> Kg</td>
                        <td class="text-right" style="font-weight:800; color:var(--erp-cyan);"><?php echo ($kk > 0) ? number_format($kk, 2) : '—'; ?></td>
                        <td class="text-right"><?php echo ((float)$row['cost_per_kg'] > 0) ? ('₹' . number_format((float)$row['cost_per_kg'], 2)) : '—'; ?></td>
                        <td class="text-center" style="font-weight:700;"><?php echo ($pfv > 0) ? number_format($pfv, 3) : '—'; ?></td>
                        <td class="text-right"><?php echo ((float)$row['md_kva'] > 0) ? number_format((float)$row['md_kva'], 1) : '—'; ?></td>
                        <td class="text-right" style="font-weight:700; color:var(--erp-amber);">₹<?php echo number_format((float)$row['cost'], 0); ?></td>
                        <td class="text-center"><?php echo $stBadge; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function quickEngDash(f, t) {
    $('#engd_fdate').val(f);
    $('#engd_tdate').val(t);
    reloadEngDash();
}
function reloadEngDash() {
    var f = $('#engd_fdate').val();
    var t = $('#engd_tdate').val();
    if (typeof showPage === 'function') {
        showPage('Welcome/energy_dashboard?from_date=' + encodeURIComponent(f) + '&to_date=' + encodeURIComponent(t));
    } else {
        window.location.href = '<?php echo base_url(); ?>index.php/Welcome/home?Welcome/energy_dashboard&from_date=' + encodeURIComponent(f) + '&to_date=' + encodeURIComponent(t);
    }
}

(function initEnergyCharts() {
    var raw = <?php echo json_encode($daily_series); ?>;
    if (!raw || !raw.length || typeof ApexCharts === 'undefined') return;

    var isLight = (document.documentElement.getAttribute('data-theme') === 'light');
    var gridClr = isLight ? '#e2e8f0' : 'rgba(255,255,255,0.08)';
    var labels  = raw.map(function(r){ return r.label; });
    var kwhs    = raw.map(function(r){ return parseFloat(r.kwh || 0); });
    var prods   = raw.map(function(r){ return parseFloat(r.prod_kg || 0); });
    var kwhKgs  = raw.map(function(r){ return parseFloat(r.kwh_per_kg || 0); });
    var pfs     = raw.map(function(r){ return parseFloat(r.pf || 0); });
    var costs   = raw.map(function(r){ return Math.round(parseFloat(r.cost || 0)); });

    // 1. Primary 30-Day Combo Chart: Energy (kWh) Bars vs Production (Kg) Line
    var el1 = document.querySelector('#engVsProdChart');
    if (el1) {
        new ApexCharts(el1, {
            chart: { type: 'line', height: 330, toolbar: { show: true }, background: 'transparent' },
            theme: { mode: isLight ? 'light' : 'dark' },
            series: [
                { name: 'Gate Energy (kWh)', type: 'column', data: kwhs },
                { name: 'Wire Production (Kg)', type: 'line', data: prods }
            ],
            colors: ['#e37209', '#10b981'],
            stroke: { width: [0, 3], curve: 'smooth' },
            plotOptions: { bar: { borderRadius: 4, columnWidth: '58%' } },
            markers: { size: [0, 4], hover: { size: 6 } },
            dataLabels: { enabled: false },
            xaxis: { categories: labels, labels: { rotate: -45, style: { fontSize: '10.5px' } } },
            yaxis: [
                { title: { text: 'Energy Consumed (kWh)' }, min: 0 },
                { opposite: true, title: { text: 'Production Output (Kg)' }, min: 0 }
            ],
            tooltip: {
                shared: true,
                intersect: false,
                custom: function({ dataPointIndex }) {
                    var d = raw[dataPointIndex];
                    if (!d) return '';
                    return '<div style="padding:8px 10px; font-size:11.5px; line-height:1.5;">' +
                           '<div style="font-weight:800; margin-bottom:4px;">' + d.date + '</div>' +
                           '<div>⚡ Gate Energy: <b style="color:#e37209;">' + d.kwh.toFixed(1) + ' kWh</b></div>' +
                           '<div>⚙ Wire Production: <b style="color:#10b981;">' + d.prod_kg.toFixed(1) + ' Kg</b></div>' +
                           '<div>📉 Specific Energy: <b style="color:#06b6d4;">' + (d.kwh_per_kg > 0 ? (d.kwh_per_kg.toFixed(2) + ' kWh/Kg') : '—') + '</b></div>' +
                           '<div>💰 Est. Cost: <b>₹' + Math.round(d.cost).toLocaleString('en-IN') + '</b> &bull; PF: <b>' + (d.pf > 0 ? d.pf.toFixed(3) : '—') + '</b></div>' +
                           '</div>';
                }
            },
            grid: { borderColor: gridClr },
            legend: { position: 'top' }
        }).render();
    }

    // 2. Specific Energy & Power Factor Trend
    var el2 = document.querySelector('#engEfficiencyChart');
    if (el2) {
        new ApexCharts(el2, {
            chart: { type: 'line', height: 245, toolbar: { show: false }, background: 'transparent' },
            theme: { mode: isLight ? 'light' : 'dark' },
            series: [
                { name: 'Specific Energy (kWh/Kg)', type: 'column', data: kwhKgs },
                { name: 'Power Factor (PF)', type: 'line', data: pfs }
            ],
            colors: ['#06b6d4', '#8b5cf6'],
            stroke: { width: [0, 2.5], curve: 'smooth' },
            plotOptions: { bar: { borderRadius: 3, columnWidth: '52%' } },
            xaxis: { categories: labels, labels: { rotate: -45, style: { fontSize: '10px' } } },
            yaxis: [
                { title: { text: 'kWh / Kg' }, min: 0 },
                { opposite: true, title: { text: 'Power Factor' }, min: 0.7, max: 1.0 }
            ],
            grid: { borderColor: gridClr },
            legend: { position: 'top' }
        }).render();
    }

    // 3. Daily Electricity Cost (₹)
    var el3 = document.querySelector('#engCostChart');
    if (el3) {
        new ApexCharts(el3, {
            chart: { type: 'bar', height: 245, toolbar: { show: false }, background: 'transparent' },
            theme: { mode: isLight ? 'light' : 'dark' },
            series: [{ name: 'Est. Daily Cost (₹)', data: costs }],
            colors: ['#f59e0b'],
            plotOptions: { bar: { borderRadius: 4, columnWidth: '58%' } },
            dataLabels: { enabled: false },
            xaxis: { categories: labels, labels: { rotate: -45, style: { fontSize: '10px' } } },
            yaxis: { title: { text: 'Cost (₹)' }, min: 0 },
            grid: { borderColor: gridClr }
        }).render();
    }
})();
</script>
