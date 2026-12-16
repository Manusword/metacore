<?php
$hx         = isset($hr_extra) && is_array($hr_extra) ? $hr_extra : array();
$hx_kpi     = $hx['kpi'] ?? array();
$hx_daily   = $hx['daily_att'] ?? array();
$hx_depts   = $hx['dept_headcount'] ?? array();
$hx_shifts  = $hx['shift_split'] ?? array();
$hx_cats    = $hx['cat_split'] ?? array();
$hx_ctc     = $hx['dept_ctc'] ?? array();
$hx_days    = intval($hx['days'] ?? 30);
$hx_uid     = 'hrx_' . substr(md5(uniqid('', true)), 0, 6);
?>
<style>
    .hrx-wrap { margin-top: 22px; padding-top: 16px; border-top: 2px dashed var(--erp-border-strong, #cbd5e1); color: var(--erp-text); }
    .hrx-head {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 14px;
        padding: 13px 17px; margin-bottom: 14px; display: flex; flex-wrap: wrap; align-items: center;
        justify-content: space-between; gap: 10px; box-shadow: var(--erp-shadow);
    }
    .hrx-head h5 { margin: 0; font-size: 16px; font-weight: 800; color: var(--erp-text-strong); display: flex; align-items: center; gap: 8px; }
    .hrx-head p  { margin: 2px 0 0; font-size: 12px; color: var(--erp-text-muted); }
    .hrx-kpis { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 11px; margin-bottom: 14px; }
    @media (max-width: 1200px) { .hrx-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 650px)  { .hrx-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .hrx-kpi {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 12px;
        padding: 11px 14px; border-left: 4px solid #e37209; box-shadow: var(--erp-shadow);
    }
    .hrx-kpi.green  { border-left-color: #10b981; }
    .hrx-kpi.cyan   { border-left-color: #06b6d4; }
    .hrx-kpi.amber  { border-left-color: #f59e0b; }
    .hrx-kpi.purple { border-left-color: #8b5cf6; }
    .hrx-kpi.red    { border-left-color: #ef4444; }
    .hrx-kpi .kl { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .45px; color: var(--erp-text-muted); }
    .hrx-kpi .kv { font-size: 18px; font-weight: 800; color: var(--erp-text-strong); margin: 3px 0 1px; }
    .hrx-kpi .ks { font-size: 11px; color: var(--erp-text-muted); }
    .hrx-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border);
        border-radius: 14px; padding: 14px 16px; margin-bottom: 16px; box-shadow: var(--erp-shadow);
    }
    .hrx-sec {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
        font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: .5px;
        color: var(--erp-text-strong); margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px solid var(--erp-border);
    }
    .hrx-btn {
        display: inline-flex; align-items: center; gap: 5px; padding: 5px 11px; border-radius: 8px;
        font-size: 11.5px; font-weight: 700; text-decoration: none !important;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text-strong) !important;
    }
    .hrx-btn:hover { border-color: #e37209; color: var(--erp-accent-text) !important; }
</style>

<div class="hrx-wrap">
    <div class="hrx-head">
        <div>
            <h5><i class="i-Bar-Chart text-warning"></i> Extended HR Visual Analytics (Last <?php echo $hx_days; ?> Days)</h5>
            <p>Live Attendance Presence vs Absenteeism &amp; OT Trend, Department Headcount, Shift Split &amp; Department Payroll Footprint</p>
        </div>
        <div style="display:flex; gap:6px; flex-wrap:wrap;">
            <a class="hrx-btn" href="<?php echo base_url('index.php/Welcome/home?Hr/att_entry'); ?>">+ Attendance Entry</a>
            <a class="hrx-btn" href="<?php echo base_url('index.php/Welcome/home?Hr/punch_reports2'); ?>">Punch Report</a>
            <a class="hrx-btn" href="<?php echo base_url('index.php/Welcome/home?Hr/salary_reports'); ?>">Salary Reports</a>
        </div>
    </div>

    <div class="hrx-kpis">
        <div class="hrx-kpi green">
            <div class="kl">Attendance Rate</div>
            <div class="kv" style="color:var(--erp-green);"><?php echo number_format(floatval($hx_kpi['att_rate_pct'] ?? 0), 1); ?>%</div>
            <div class="ks">Last <?php echo $hx_days; ?> days compliance</div>
        </div>
        <div class="hrx-kpi cyan">
            <div class="kl">Present Marks</div>
            <div class="kv" style="color:var(--erp-cyan);"><?php echo number_format(intval($hx_kpi['present_marks'] ?? 0)); ?></div>
            <div class="ks">Verified duty punches</div>
        </div>
        <div class="hrx-kpi red">
            <div class="kl">Absent Marks</div>
            <div class="kv" style="color:var(--erp-red);"><?php echo number_format(intval($hx_kpi['absent_marks'] ?? 0)); ?></div>
            <div class="ks">Unplanned absence days</div>
        </div>
        <div class="hrx-kpi amber">
            <div class="kl">Leave Marks</div>
            <div class="kv" style="color:var(--erp-amber);"><?php echo number_format(intval($hx_kpi['leave_marks'] ?? 0)); ?></div>
            <div class="ks">CL / SL / EL / OL</div>
        </div>
        <div class="hrx-kpi purple">
            <div class="kl">Late Punches</div>
            <div class="kv"><?php echo number_format(intval($hx_kpi['late_marks'] ?? 0)); ?></div>
            <div class="ks">&gt;10 min late arrival</div>
        </div>
        <div class="hrx-kpi">
            <div class="kl">Overtime Logged</div>
            <div class="kv" style="color:var(--erp-accent-text);"><?php echo number_format(floatval($hx_kpi['ot_hours'] ?? 0), 1); ?> Hrs</div>
            <div class="ks">Across <?php echo count($hx_depts); ?> departments</div>
        </div>
    </div>

    <!-- Chart 1: 30-Day Attendance & OT Combo -->
    <div class="hrx-card">
        <div class="hrx-sec">
            <span>👥 Last <?php echo $hx_days; ?> Days — Daily Attendance (Present / Absent / Leave) &amp; Overtime Hours Trend</span>
            <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">Green = Present &bull; Red = Absent &bull; Amber = Leave/Half &bull; Orange Line = OT Hrs</span>
        </div>
        <div id="<?php echo $hx_uid; ?>_att" style="min-height:295px;"></div>
    </div>

    <!-- Charts 2, 3, 4 -->
    <div class="row">
        <div class="col-lg-4 mb-3">
            <div class="hrx-card h-100 mb-0">
                <div class="hrx-sec">
                    <span>Department Headcount</span>
                    <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">Active Staff</span>
                </div>
                <div id="<?php echo $hx_uid; ?>_dept" style="min-height:245px;"></div>
            </div>
        </div>
        <div class="col-lg-4 mb-3">
            <div class="hrx-card h-100 mb-0">
                <div class="hrx-sec">
                    <span>Shift &amp; Staff Category Split</span>
                    <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">Active Workforce</span>
                </div>
                <div id="<?php echo $hx_uid; ?>_shift" style="min-height:245px;"></div>
            </div>
        </div>
        <div class="col-lg-4 mb-3">
            <div class="hrx-card h-100 mb-0">
                <div class="hrx-sec">
                    <span>Department Payroll Cost (₹/Mo)</span>
                    <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">Active CTC / Gross</span>
                </div>
                <div id="<?php echo $hx_uid; ?>_ctc" style="min-height:245px;"></div>
            </div>
        </div>
    </div>
</div>

<script>
(function initHrExtraCharts_<?php echo $hx_uid; ?>() {
    if (typeof ApexCharts === 'undefined') return;
    var isLight = (document.documentElement.getAttribute('data-theme') === 'light');
    var gridClr = isLight ? '#e2e8f0' : 'rgba(255,255,255,0.08)';
    var daily   = <?php echo json_encode($hx_daily); ?>;
    var depts   = <?php echo json_encode($hx_depts); ?>;
    var shifts  = <?php echo json_encode($hx_shifts); ?>;
    var ctc     = <?php echo json_encode($hx_ctc); ?>;

    var el1 = document.querySelector('#<?php echo $hx_uid; ?>_att');
    if (el1 && daily && daily.length) {
        new ApexCharts(el1, {
            chart: { type: 'line', height: 295, toolbar: { show: true }, background: 'transparent' },
            theme: { mode: isLight ? 'light' : 'dark' },
            series: [
                { name: 'Present (P)', type: 'column', data: daily.map(function(r){ return r.P || 0; }) },
                { name: 'Absent (A)', type: 'column', data: daily.map(function(r){ return r.A || 0; }) },
                { name: 'Leave / Half Day', type: 'column', data: daily.map(function(r){ return (r.L || 0) + (r.H || 0); }) },
                { name: 'OT Hours', type: 'line', data: daily.map(function(r){ return parseFloat(r.ot || 0); }) }
            ],
            colors: ['#10b981', '#ef4444', '#f59e0b', '#e37209'],
            stroke: { width: [0, 0, 0, 3], curve: 'smooth' },
            plotOptions: { bar: { borderRadius: 3, columnWidth: '62%' } },
            markers: { size: [0, 0, 0, 3.5] },
            dataLabels: { enabled: false },
            xaxis: { categories: daily.map(function(r){ return r.label; }), labels: { rotate: -45, style: { fontSize: '10px' } } },
            yaxis: [
                { title: { text: 'Employees' }, min: 0 },
                { show: false, min: 0 },
                { show: false, min: 0 },
                { opposite: true, title: { text: 'OT Hours' }, min: 0 }
            ],
            grid: { borderColor: gridClr },
            legend: { position: 'top' }
        }).render();
    }

    var el2 = document.querySelector('#<?php echo $hx_uid; ?>_dept');
    if (el2) {
        if (depts && depts.length) {
            new ApexCharts(el2, {
                chart: { type: 'bar', height: 245, toolbar: { show: false }, background: 'transparent' },
                theme: { mode: isLight ? 'light' : 'dark' },
                series: [{ name: 'Employees', data: depts.slice(0, 8).map(function(d){ return parseInt(d.cnt || 0, 10); }) }],
                colors: ['#06b6d4'],
                plotOptions: { bar: { horizontal: true, borderRadius: 5, barHeight: '55%' } },
                dataLabels: { enabled: true },
                xaxis: { categories: depts.slice(0, 8).map(function(d){ return (d.dept_name || 'Dept').substring(0, 18); }) },
                grid: { borderColor: gridClr }
            }).render();
        } else {
            el2.innerHTML = '<div style="text-align:center; padding:60px 10px; color:var(--erp-text-muted); font-size:12px;">No active employees yet.</div>';
        }
    }

    var el3 = document.querySelector('#<?php echo $hx_uid; ?>_shift');
    if (el3) {
        if (shifts && shifts.length) {
            new ApexCharts(el3, {
                chart: { type: 'donut', height: 245, background: 'transparent' },
                theme: { mode: isLight ? 'light' : 'dark' },
                series: shifts.map(function(s){ return parseInt(s.cnt || 0, 10); }),
                labels: shifts.map(function(s){ return s.shift_lbl; }),
                colors: ['#e37209', '#10b981', '#06b6d4', '#8b5cf6', '#f59e0b'],
                legend: { position: 'bottom' }
            }).render();
        } else {
            el3.innerHTML = '<div style="text-align:center; padding:60px 10px; color:var(--erp-text-muted); font-size:12px;">No shift data yet.</div>';
        }
    }

    var el4 = document.querySelector('#<?php echo $hx_uid; ?>_ctc');
    if (el4) {
        var ctcValid = (ctc || []).filter(function(c){ return parseFloat(c.monthly_cost || 0) > 0; });
        if (ctcValid.length) {
            new ApexCharts(el4, {
                chart: { type: 'bar', height: 245, toolbar: { show: false }, background: 'transparent' },
                theme: { mode: isLight ? 'light' : 'dark' },
                series: [{ name: 'Monthly Payroll (₹)', data: ctcValid.slice(0, 8).map(function(c){ return Math.round(parseFloat(c.monthly_cost || 0)); }) }],
                colors: ['#8b5cf6'],
                plotOptions: { bar: { horizontal: true, borderRadius: 5, barHeight: '55%' } },
                dataLabels: { enabled: false },
                xaxis: { categories: ctcValid.slice(0, 8).map(function(c){ return (c.dept_name || 'Dept').substring(0, 18); }) },
                tooltip: { y: { formatter: function(v){ return '₹' + Math.round(v).toLocaleString('en-IN'); } } },
                grid: { borderColor: gridClr }
            }).render();
        } else {
            el4.innerHTML = '<div style="text-align:center; padding:60px 10px; color:var(--erp-text-muted); font-size:12px;">No CTC / salary figures configured yet.</div>';
        }
    }
})();
</script>
