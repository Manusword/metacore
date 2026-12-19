<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<style>
.oee-wrap { padding: 14px; color: var(--erp-text); }
.oee-card { background:var(--erp-surface-card); border:1px solid var(--erp-border); border-radius:10px; padding:16px; margin-bottom:14px; box-shadow:var(--erp-shadow); }
.oee-kpi { background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:9px; padding:12px 14px; border-left:4px solid #e37209; }
.oee-kpi .kl { font-size:11px; color:var(--erp-text-muted); text-transform:uppercase; font-weight:700; }
.oee-kpi .kv { font-size:22px; font-weight:800; color:var(--erp-text-strong); margin-top:3px; }
.oee-tbl { width:100%; border-collapse:collapse; font-size:12.5px; }
.oee-tbl th { background:var(--erp-thead-bg); color:var(--erp-text-strong); padding:8px; border-bottom:1px solid var(--erp-border); text-align:left; white-space:nowrap; }
.oee-tbl td { padding:8px; border-bottom:1px solid var(--erp-border-soft); vertical-align:middle; }
.oee-bar { height:7px; border-radius:999px; background:var(--erp-surface-2); overflow:hidden; margin-top:4px; }
.oee-bar > div { height:100%; border-radius:999px; }
.oee-badge { display:inline-block; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:800; }
.oee-badge.hi { background:var(--erp-green-soft); color:var(--erp-green); }
.oee-badge.md { background:var(--erp-amber-soft); color:var(--erp-amber); }
.oee-badge.lo { background:var(--erp-red-soft); color:var(--erp-red); }
</style>

<div class="oee-wrap">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
        <div>
            <h3 style="margin:0; font-size:20px; font-weight:800; color:var(--erp-text-strong);">&#9881; Machine OEE &amp; Shift Target vs Actual</h3>
            <div style="font-size:12px; color:var(--erp-text-muted);">OEE = Availability (Run Hrs / Planned Hrs) &times; Performance (Actual / Target Kg) &times; Quality (Good / Total Output)</div>
        </div>
        <form onsubmit="loadOeeRange(); return false;" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
            <input type="date" id="oee_from" class="form-control form-control-sm" value="<?php echo htmlspecialchars($from_date); ?>" style="width:145px;" />
            <input type="date" id="oee_to" class="form-control form-control-sm" value="<?php echo htmlspecialchars($to_date); ?>" style="width:145px;" />
            <button type="submit" class="btn btn-sm btn-primary">Filter</button>
        </form>
    </div>

    <div class="row mb-3">
        <div class="col-md-3 mb-2"><div class="oee-kpi" style="border-left-color:#22c55e;"><div class="kl">Plant Avg OEE %</div><div class="kv" style="color:var(--erp-green);"><?php echo number_format($avg_oee, 1); ?>%</div></div></div>
        <div class="col-md-3 mb-2"><div class="oee-kpi" style="border-left-color:#38bdf8;"><div class="kl">Actual Output vs Target</div><div class="kv"><?php echo number_format($sum_actual, 0); ?> <small style="font-size:12px;color:var(--erp-text-muted);">/ <?php echo number_format($sum_target, 0); ?> Kg</small></div></div></div>
        <div class="col-md-3 mb-2"><div class="oee-kpi" style="border-left-color:#f59e0b;"><div class="kl">Total Scrap</div><div class="kv" style="color:var(--erp-amber);"><?php echo number_format($sum_scrap, 1); ?> Kg</div></div></div>
        <div class="col-md-3 mb-2"><div class="oee-kpi" style="border-left-color:#ef4444;"><div class="kl">Breakdown / Downtime</div><div class="kv" style="color:var(--erp-red);"><?php echo number_format($sum_down, 1); ?> Hrs</div></div></div>
    </div>

    <div class="oee-card">
        <h5 style="margin:0 0 8px; font-size:14.5px; font-weight:800; color:var(--erp-text-strong);">&#128202; Machine-Wise Target vs Actual Output (Kg) &amp; OEE %</h5>
        <div id="oeeChart" style="width:100%; height:290px;"></div>
    </div>

    <div class="oee-card">
        <div style="overflow-x:auto;">
            <table class="oee-tbl">
                <thead>
                    <tr>
                        <th>Machine</th>
                        <th>Stage</th>
                        <th class="text-right">Daily Target (Kg)</th>
                        <th class="text-right">Period Target</th>
                        <th class="text-right">Actual (Kg)</th>
                        <th class="text-right">Scrap (Kg)</th>
                        <th class="text-right">Downtime</th>
                        <th class="text-center">Avail %</th>
                        <th class="text-center">Perf %</th>
                        <th class="text-center">Qual %</th>
                        <th class="text-center">OEE %</th>
                        <th class="text-center">Set Target</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="12" class="text-center" style="padding:20px;color:var(--erp-text-muted);">No machines found.</td></tr>
                    <?php else: foreach ($rows as $r):
                        $ocls = ($r['oee_pct'] >= 75) ? 'hi' : (($r['oee_pct'] >= 50) ? 'md' : 'lo');
                        $ocol = ($r['oee_pct'] >= 75) ? '#22c55e' : (($r['oee_pct'] >= 50) ? '#f59e0b' : '#ef4444');
                    ?>
                        <tr>
                            <td><b><?php echo htmlspecialchars($r['name']); ?></b><?php if (!empty($r['machine_code'])) echo '<br><small style="color:var(--erp-text-muted);">' . htmlspecialchars($r['machine_code']) . '</small>'; ?></td>
                            <td><small><?php echo htmlspecialchars($r['stage'] ?: '—'); ?></small></td>
                            <td class="text-right"><b><?php echo number_format($r['daily_target'], 0); ?> Kg</b><br><small style="color:var(--erp-text-muted);"><?php echo $r['planned_hrs_d']; ?>h/day</small></td>
                            <td class="text-right"><?php echo number_format($r['period_target'], 0); ?> Kg<br><small style="color:var(--erp-text-muted);"><?php echo $r['active_days']; ?>d run</small></td>
                            <td class="text-right" style="font-weight:800; color:var(--erp-green);"><?php echo number_format($r['actual_kg'], 1); ?></td>
                            <td class="text-right" style="color:var(--erp-amber);"><?php echo number_format($r['scrap_kg'], 1); ?></td>
                            <td class="text-right" style="color:var(--erp-red);"><?php echo number_format($r['down_hrs'], 1); ?> h<br><small><?php echo $r['bd_cnt']; ?> BD</small></td>
                            <td class="text-center"><?php echo $r['avail_pct']; ?>%</td>
                            <td class="text-center"><?php echo $r['perf_pct']; ?>%</td>
                            <td class="text-center"><?php echo $r['qual_pct']; ?>%</td>
                            <td class="text-center" style="min-width:95px;">
                                <span class="oee-badge <?php echo $ocls; ?>"><?php echo $r['oee_pct']; ?>%</span>
                                <div class="oee-bar"><div style="width:<?php echo min(100, $r['oee_pct']); ?>%; background:<?php echo $ocol; ?>;"></div></div>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-xs btn-outline-primary" onclick="editMcTarget(<?php echo $r['mc_id']; ?>, '<?php echo htmlspecialchars(addslashes($r['name'])); ?>', <?php echo $r['daily_target']; ?>, <?php echo $r['planned_hrs_d']; ?>)">&#9881; Target</button>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function loadOeeRange() {
    var f = $('#oee_from').val(), t = $('#oee_to').val();
    showPage('Plantops/oee?from_date=' + encodeURIComponent(f) + '&to_date=' + encodeURIComponent(t));
}
function editMcTarget(mcId, name, curTgt, curHrs) {
    var nt = prompt('Daily Production Target (Kg) for ' + name + ':', curTgt);
    if (nt === null || parseFloat(nt) <= 0) return;
    var nh = prompt('Planned Operating Hours per Day (e.g. 8, 16, 24):', curHrs);
    if (nh === null || parseFloat(nh) <= 0) return;
    $.post('<?php echo base_url("index.php/Plantops/oee_target_save"); ?>', {
        machine_id: mcId, daily_target_kg: nt, planned_hours_per_day: nh
    }, function(r) {
        if (r && r.status === 'success') loadOeeRange();
        else alert(r ? r.message : 'Failed');
    }, 'json');
}
(function() {
    if (typeof echarts === 'undefined') return;
    var rows = <?php echo json_encode(array_slice($rows, 0, 12)); ?>;
    var names = rows.map(function(r){ return r.name; });
    var tgts  = rows.map(function(r){ return r.period_target; });
    var acts  = rows.map(function(r){ return r.actual_kg; });
    var oees  = rows.map(function(r){ return r.oee_pct; });
    var ch = echarts.init(document.getElementById('oeeChart'));
    ch.setOption({
        tooltip: { trigger: 'axis' },
        legend: { data: ['Target (Kg)', 'Actual (Kg)', 'OEE %'], textStyle: { color: '#94a3b8' } },
        grid: { left: 55, right: 55, bottom: 55, top: 38 },
        xAxis: { type: 'category', data: names, axisLabel: { rotate: 20, color: '#94a3b8', fontSize: 11 } },
        yAxis: [
            { type: 'value', name: 'Kg', axisLabel: { color: '#94a3b8' } },
            { type: 'value', name: 'OEE %', max: 100, axisLabel: { color: '#22c55e', formatter: '{value}%' } }
        ],
        series: [
            { name: 'Target (Kg)', type: 'bar', data: tgts, itemStyle: { color: 'rgba(148,163,184,0.38)', borderRadius: [4,4,0,0] } },
            { name: 'Actual (Kg)', type: 'bar', data: acts, itemStyle: { color: '#e37209', borderRadius: [4,4,0,0] } },
            { name: 'OEE %', type: 'line', yAxisIndex: 1, data: oees, smooth: true, itemStyle: { color: '#22c55e' }, lineStyle: { width: 3 } }
        ]
    });
    window.addEventListener('resize', function(){ ch.resize(); });
})();
</script>
