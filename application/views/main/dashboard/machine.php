<?php
$from_date    = isset($dash['from_date']) ? $dash['from_date'] : date('Y-m-01');
$to_date      = isset($dash['to_date']) ? $dash['to_date'] : date('Y-m-d');
$kpi          = isset($dash['kpi']) ? $dash['kpi'] : array();
$machines     = isset($dash['machines']) ? $dash['machines'] : array();
$bd_map       = isset($dash['bd_map']) ? $dash['bd_map'] : array();
$open_bds     = isset($dash['open_bds']) ? $dash['open_bds'] : array();
$cat_split    = isset($dash['cat_split']) ? $dash['cat_split'] : array('MBD' => 0, 'EBD' => 0, 'Other' => 0);
$recent_parts = isset($dash['recent_parts']) ? $dash['recent_parts'] : array();
?>
<style>
    .mcd-wrap { color: var(--erp-text); }
    .mcd-hero {
        background: var(--erp-surface); border: 1px solid var(--erp-border);
        border-radius: 14px; padding: 14px 18px; margin-bottom: 16px;
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
    }
    .mcd-hero h4 { margin: 0; font-size: 18px; font-weight: 800; color: var(--erp-text-strong); display: flex; align-items: center; gap: 9px; }
    .mcd-hero p { margin: 2px 0 0; font-size: 12px; color: var(--erp-text-muted); }
    .mcd-filter { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .mcd-filter input[type="date"] {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border); color: var(--erp-text-strong);
        border-radius: 8px; padding: 6px 10px; font-size: 12px;
    }
    .mcd-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 7px 12px; border-radius: 8px;
        font-size: 12px; font-weight: 700; text-decoration: none !important; border: 1px solid var(--erp-border);
        background: var(--erp-surface-2); color: var(--erp-text-strong) !important; cursor: pointer;
    }
    .mcd-btn:hover { border-color: var(--erp-accent-text); color: var(--erp-accent-text) !important; }
    .mcd-btn.danger { background: var(--erp-red-soft); border-color: rgba(239,68,68,.35); color: var(--erp-red) !important; }
    .mcd-btn.primary { background: var(--erp-accent-soft); border-color: rgba(129,140,248,.4); color: var(--erp-accent-text) !important; }

    .mcd-kpis { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
    @media (max-width: 1250px) { .mcd-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 650px) { .mcd-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .mcd-kpi {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 12px;
        padding: 13px 15px; border-left: 4px solid var(--erp-accent-text);
    }
    .mcd-kpi.green { border-left-color: var(--erp-green); }
    .mcd-kpi.red   { border-left-color: var(--erp-red); }
    .mcd-kpi.amber { border-left-color: var(--erp-amber); }
    .mcd-kpi.cyan  { border-left-color: var(--erp-cyan); }
    .mcd-kpi .kl { font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; color: var(--erp-text-muted); }
    .mcd-kpi .kv { font-size: 21px; font-weight: 800; color: var(--erp-text-strong); margin: 4px 0 2px; line-height: 1.15; }
    .mcd-kpi .ks { font-size: 11px; color: var(--erp-text-muted); }

    .mcd-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border);
        border-radius: 14px; padding: 15px 17px; margin-bottom: 16px;
    }
    .mcd-sec {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
        font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: .6px;
        color: var(--erp-text-strong); margin-bottom: 12px; padding-bottom: 8px;
        border-bottom: 1px solid var(--erp-border);
    }
    .mcd-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
    @media (max-width: 1300px) { .mcd-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 850px)  { .mcd-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 550px)  { .mcd-grid { grid-template-columns: 1fr; } }

    .mc-tile {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border); border-radius: 12px;
        padding: 12px 13px; border-top: 3px solid var(--erp-green); display: flex; flex-direction: column; justify-content: space-between; gap: 8px;
    }
    .mc-tile.down { border-top-color: var(--erp-red); background: var(--erp-red-soft); }
    .mc-tile.warn { border-top-color: var(--erp-amber); }
    .mc-title { font-size: 13px; font-weight: 800; color: var(--erp-text-strong); line-height: 1.25; }
    .mc-meta  { font-size: 11px; color: var(--erp-text-muted); margin-top: 2px; }
    .mc-foot  { display: flex; justify-content: space-between; align-items: center; gap: 6px; padding-top: 7px; border-top: 1px solid var(--erp-border); font-size: 11px; }

    .mcd-b { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 999px; font-size: 10px; font-weight: 800; white-space: nowrap; }
    .mcd-b.ok   { background: var(--erp-green-soft); color: var(--erp-green); }
    .mcd-b.warn { background: var(--erp-amber-soft); color: var(--erp-amber); }
    .mcd-b.bad  { background: var(--erp-red-soft);   color: var(--erp-red); }
    .mcd-b.info { background: var(--erp-cyan-soft);  color: var(--erp-cyan); }

    .mcd-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
    .mcd-tbl th {
        background: var(--erp-thead-bg); color: var(--erp-text-muted); font-size: 10.5px;
        text-transform: uppercase; letter-spacing: .45px; font-weight: 700;
        padding: 8px 10px; border-bottom: 1px solid var(--erp-border); white-space: nowrap;
    }
    .mcd-tbl td { padding: 8px 10px; border-bottom: 1px solid var(--erp-border); color: var(--erp-text); vertical-align: middle; }
    .mcd-tbl tr:hover td { background: var(--erp-row-hover); }
</style>

<div class="main-content mcd-wrap">
    <div class="mcd-hero">
        <div>
            <h4><i class="i-Wrench text-warning"></i> Machine &amp; Maintenance Health Dashboard</h4>
            <p>Live Wire Rope plant floor machine status, active breakdowns, downtime hours, MTTR &amp; spare parts cost</p>
        </div>
        <div class="mcd-filter">
            <input type="date" id="mcd_fdate" value="<?php echo htmlspecialchars($from_date); ?>">
            <span style="color:var(--erp-text-muted); font-size:12px;">to</span>
            <input type="date" id="mcd_tdate" value="<?php echo htmlspecialchars($to_date); ?>">
            <button type="button" class="mcd-btn primary" onclick="reloadMcdDash()"><i class="i-Filter-2"></i> Apply</button>
            <a class="mcd-btn danger" href="<?php echo base_url() . 'index.php/Welcome/home?Maintenance/add_breakdown'; ?>">+ Log Breakdown</a>
            <a class="mcd-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Machine/list'; ?>">Machine Master</a>
            <a class="mcd-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Welcome/factory_dashboard'; ?>">Master View</a>
        </div>
    </div>

    <!-- 6 KPI Cards -->
    <div class="mcd-kpis">
        <div class="mcd-kpi green">
            <div class="kl">Plant Availability</div>
            <div class="kv"><?php echo number_format(floatval($kpi['avail_pct']), 1); ?>%</div>
            <div class="ks"><?php echo intval($kpi['working_mc']); ?> Working / <?php echo intval($kpi['total_mc']); ?> Total M/Cs</div>
        </div>
        <div class="mcd-kpi red">
            <div class="kl">Under Breakdown</div>
            <div class="kv"><?php echo intval($kpi['down_mc']); ?> M/Cs</div>
            <div class="ks"><?php echo intval($kpi['open_bds_cnt']); ?> Open Breakdown Ticket(s)</div>
        </div>
        <div class="mcd-kpi amber">
            <div class="kl">Period Breakdowns</div>
            <div class="kv"><?php echo intval($kpi['period_bds_cnt']); ?></div>
            <div class="ks">MBD: <?php echo intval($cat_split['MBD']); ?> &bull; EBD: <?php echo intval($cat_split['EBD']); ?> &bull; Other: <?php echo intval($cat_split['Other']); ?></div>
        </div>
        <div class="mcd-kpi red">
            <div class="kl">Total Downtime</div>
            <div class="kv"><?php echo number_format(floatval($kpi['downtime_hrs']), 1); ?> hrs</div>
            <div class="ks">Includes open ongoing tickets</div>
        </div>
        <div class="mcd-kpi cyan">
            <div class="kl">MTTR (Avg Repair)</div>
            <div class="kv"><?php echo number_format(floatval($kpi['mttr_hrs']), 1); ?> hrs</div>
            <div class="ks">Mean Time To Repair</div>
        </div>
        <div class="mcd-kpi">
            <div class="kl">Maintenance Cost</div>
            <div class="kv">₹<?php echo number_format(floatval($kpi['total_cost']), 0); ?></div>
            <div class="ks">Spares + Labour in period</div>
        </div>
    </div>

    <!-- Live Plant Floor Machine Health Grid -->
    <div class="mcd-card">
        <div class="mcd-sec">
            <span>Live Plant Floor Machine Status (<?php echo count($machines); ?> Machines)</span>
            <div style="display:flex; gap:8px; align-items:center;">
                <span class="mcd-b ok">Working: <?php echo intval($kpi['working_mc']); ?></span>
                <span class="mcd-b bad">Down: <?php echo intval($kpi['down_mc']); ?></span>
            </div>
        </div>
        <div class="mcd-grid">
            <?php foreach ($machines as $m) {
                $mid = intval($m['mc_id']);
                $bi = isset($bd_map[$mid]) ? $bd_map[$mid] : null;
                $is_down = (($bi && !empty($bi['has_full_stop'])) || $m['status'] === 'Under Maintenance');
                $is_warn = (!$is_down && $bi && intval($bi['open_count']) > 0);
                $t_cls = $is_down ? 'down' : ($is_warn ? 'warn' : '');
            ?>
                <div class="mc-tile <?php echo $t_cls; ?>">
                    <div>
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:6px;">
                            <div class="mc-title"><?php echo htmlspecialchars($m['name']); ?></div>
                            <?php if ($is_down) { ?>
                                <span class="mcd-b bad">DOWN</span>
                            <?php } elseif ($is_warn) { ?>
                                <span class="mcd-b warn">MINOR BD</span>
                            <?php } else { ?>
                                <span class="mcd-b ok">WORKING</span>
                            <?php } ?>
                        </div>
                        <div class="mc-meta">
                            <?php echo htmlspecialchars($m['process_stage'] ?: ($m['type'] ?: 'Production')); ?>
                            <?php if (!empty($m['no_of_bobbins'])) echo ' &bull; ' . intval($m['no_of_bobbins']) . ' Bobbins'; ?>
                        </div>
                        <?php if ($bi && !empty($bi['top_problem'])) { ?>
                            <div style="margin-top:6px; font-size:11px; color:var(--erp-red); font-weight:700;">
                                Issue: <?php echo htmlspecialchars($bi['top_problem']); ?>
                            </div>
                        <?php } else { ?>
                            <div style="margin-top:6px; font-size:11px; color:var(--erp-text-muted);">
                                Period Out: <strong style="color:var(--erp-text-strong);"><?php echo number_format(floatval($m['month_kg']), 1); ?> Kg</strong>
                                <?php if (floatval($m['month_eff']) > 0) echo ' &bull; Eff ' . number_format(floatval($m['month_eff']), 0) . '%'; ?>
                            </div>
                        <?php } ?>
                    </div>
                    <div class="mc-foot">
                        <a href="<?php echo base_url() . 'index.php/Welcome/home?Machine/history/' . $mid; ?>" style="font-weight:700; color:var(--erp-cyan);">Timeline &rarr;</a>
                        <?php if ($bi && !empty($bi['latest_bd_id'])) { ?>
                            <a href="<?php echo base_url() . 'index.php/Welcome/home?Maintenance/add_breakdown/' . intval($bi['latest_bd_id']); ?>" style="font-weight:700; color:var(--erp-red);">Resolve BD</a>
                        <?php } else { ?>
                            <a href="<?php echo base_url() . 'index.php/Welcome/home?Maintenance/add_breakdown/0/' . $mid; ?>" style="font-weight:700; color:var(--erp-amber);">+ Breakdown</a>
                        <?php } ?>
                    </div>
                </div>
            <?php } ?>
        </div>
    </div>

    <!-- Open Breakdowns + Category Split Chart -->
    <div class="row">
        <div class="col-lg-8 mb-3">
            <div class="mcd-card h-100 mb-0">
                <div class="mcd-sec">
                    <span>Active / Open Breakdowns Queue</span>
                    <a href="<?php echo base_url() . 'index.php/Welcome/home?Maintenance/list_breakdown'; ?>" style="font-size:11px; color:var(--erp-cyan);">All Breakdowns &rarr;</a>
                </div>
                <div class="table-responsive">
                    <table class="mcd-tbl">
                        <thead>
                            <tr>
                                <th>Machine</th>
                                <th>Type / Priority</th>
                                <th>Problem Reported</th>
                                <th>Since</th>
                                <th>Status</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($open_bds)) { ?>
                                <tr><td colspan="6" class="text-center" style="padding:22px; color:var(--erp-green); font-weight:700;">All machines healthy — zero open breakdowns!</td></tr>
                            <?php } else { foreach ($open_bds as $b) {
                                $p = $b['priority'] ?: 'Medium';
                                $pc = ($p === 'Urgent') ? 'bad' : (($p === 'High') ? 'warn' : 'info');
                            ?>
                                <tr>
                                    <td>
                                        <strong style="color:var(--erp-text-strong);"><?php echo htmlspecialchars($b['mname'] ?: ('M/C #' . $b['mc_no'])); ?></strong>
                                        <div style="font-size:10.5px; color:var(--erp-text-muted);"><?php echo htmlspecialchars($b['process_stage'] ?: ''); ?></div>
                                    </td>
                                    <td>
                                        <span class="mcd-b <?php echo $pc; ?>"><?php echo htmlspecialchars($p); ?></span>
                                        <div style="font-size:10.5px; color:var(--erp-text-muted); margin-top:2px;"><?php echo htmlspecialchars($b['type2'] ?: 'MBD'); ?></div>
                                    </td>
                                    <td style="font-weight:600; color:var(--erp-text-strong);"><?php echo htmlspecialchars($b['problem'] ?: '-'); ?></td>
                                    <td style="white-space:nowrap; font-size:11px;"><?php echo $this->Base->change_date_dmy($b['break_down_date']); ?></td>
                                    <td><span class="mcd-b warn"><?php echo htmlspecialchars($b['active']); ?></span></td>
                                    <td class="text-center">
                                        <a href="<?php echo base_url() . 'index.php/Welcome/home?Maintenance/add_breakdown/' . intval($b['maint_problem_id']); ?>" style="font-weight:700; color:var(--erp-accent-text);">Update / Resolve</a>
                                    </td>
                                </tr>
                            <?php } } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="mcd-card h-100 mb-0">
                <div class="mcd-sec">
                    <span>Fault Split (MBD vs EBD)</span>
                    <span style="font-size:11px; color:var(--erp-text-muted);">Selected Period</span>
                </div>
                <div id="mcdFaultChart" style="min-height:230px;"></div>
            </div>
        </div>
    </div>

    <!-- Recent Spare Parts Replaced -->
    <div class="mcd-card">
        <div class="mcd-sec">
            <span>Recent Spare Parts Replaced in Maintenance</span>
            <a href="<?php echo base_url() . 'index.php/Welcome/home?Maintenance/list_breakdown'; ?>" style="font-size:11px; color:var(--erp-cyan);">Maintenance Log &rarr;</a>
        </div>
        <div class="table-responsive">
            <table class="mcd-tbl">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Machine</th>
                        <th>Spare Part Used</th>
                        <th>Breakdown Reason</th>
                        <th class="text-right">Qty</th>
                        <th class="text-right">Cost (₹)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent_parts)) { ?>
                        <tr><td colspan="6" class="text-center" style="padding:18px; color:var(--erp-text-muted);">No spare parts consumed in maintenance yet.</td></tr>
                    <?php } else { foreach ($recent_parts as $pt) { ?>
                        <tr>
                            <td style="white-space:nowrap; font-size:11px;"><?php echo !empty($pt['break_down_date']) ? $this->Base->change_date_dmy($pt['break_down_date']) : '-'; ?></td>
                            <td style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($pt['mname'] ?: '-'); ?></td>
                            <td style="font-weight:700; color:var(--erp-accent-text);"><?php echo htmlspecialchars(isset($pt['part_name']) ? $pt['part_name'] : '-'); ?></td>
                            <td style="font-size:11px; color:var(--erp-text-muted);"><?php echo htmlspecialchars($pt['problem'] ?: '-'); ?></td>
                            <td class="text-right"><?php echo number_format(floatval(isset($pt['qty']) ? $pt['qty'] : 0), 2) . ' ' . htmlspecialchars(isset($pt['unit']) ? $pt['unit'] : ''); ?></td>
                            <td class="text-right" style="font-weight:700; color:var(--erp-amber);">₹<?php echo number_format(floatval(isset($pt['total_cost']) ? $pt['total_cost'] : 0), 2); ?></td>
                        </tr>
                    <?php } } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function reloadMcdDash() {
        var f = $('#mcd_fdate').val();
        var t = $('#mcd_tdate').val();
        if (typeof showPage === 'function') {
            showPage('Welcome/machine_dashboard?from_date=' + encodeURIComponent(f) + '&to_date=' + encodeURIComponent(t));
        } else {
            window.location.href = '<?php echo base_url(); ?>index.php/Welcome/home?Welcome/machine_dashboard&from_date=' + encodeURIComponent(f) + '&to_date=' + encodeURIComponent(t);
        }
    }
    (function() {
        var el = document.querySelector('#mcdFaultChart');
        if (!el || typeof ApexCharts === 'undefined') return;
        var vals = [<?php echo intval($cat_split['MBD']); ?>, <?php echo intval($cat_split['EBD']); ?>, <?php echo intval($cat_split['Other']); ?>];
        if ((vals[0] + vals[1] + vals[2]) === 0) {
            el.innerHTML = '<div style="padding:70px 12px; text-align:center; color:var(--erp-text-muted); font-size:12.5px;">No breakdowns recorded in this period.</div>';
            return;
        }
        var isLight = (document.documentElement.getAttribute('data-theme') === 'light');
        var chart = new ApexCharts(el, {
            chart: { type: 'donut', height: 240, background: 'transparent' },
            theme: { mode: isLight ? 'light' : 'dark' },
            series: vals,
            labels: ['Mechanical (MBD)', 'Electrical (EBD)', 'Other / Utility'],
            colors: ['#ef4444', '#f59e0b', '#06b6d4'],
            legend: { position: 'bottom' },
            dataLabels: { enabled: true }
        });
        chart.render();
    })();
</script>
