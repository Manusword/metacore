<?php
$rows = (isset($res2) && is_array($res2)) ? $res2 : array();

$tot_kwh = 0.0; $tot_cost = 0.0; $tot_prod = 0.0;
$pf_sum = 0.0; $pf_cnt = 0; $peak_md = 0.0; $tot_dg_hrs = 0.0; $tot_dg_units = 0.0;

foreach ($rows as $r) {
    $tot_kwh      += (float)$r['units_kwh'];
    $tot_cost     += (float)$r['total_cost'];
    $tot_prod     += (float)$r['prod_kg'];
    $tot_dg_hrs   += (float)$r['dg_hours'];
    $tot_dg_units += (float)$r['dg_units_kwh'];
    if ((float)$r['power_factor'] > 0) { $pf_sum += (float)$r['power_factor']; $pf_cnt++; }
    if ((float)$r['max_demand_kva'] > $peak_md) $peak_md = (float)$r['max_demand_kva'];
}

$days_cnt    = count($rows);
$avg_kwh     = $days_cnt > 0 ? round($tot_kwh / $days_cnt, 1) : 0;
$avg_pf      = $pf_cnt > 0 ? round($pf_sum / $pf_cnt, 3) : 0;
$avg_kwh_kg  = $tot_prod > 0 ? round($tot_kwh / $tot_prod, 2) : 0;
$avg_cost_kg = $tot_prod > 0 ? round($tot_cost / $tot_prod, 2) : 0;
?>
<style>
.el-kpis { display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:10px; margin-bottom:14px; }
.el-kpi {
    background: var(--erp-surface-2); border: 1px solid var(--erp-border); border-left: 3px solid #e37209;
    border-radius: 9px; padding: 10px 13px;
}
.el-kpi.green  { border-left-color: #10b981; }
.el-kpi.cyan   { border-left-color: #06b6d4; }
.el-kpi.purple { border-left-color: #8b5cf6; }
.el-kpi.amber  { border-left-color: #f59e0b; }
.el-kpi .l { font-size:10px; font-weight:700; text-transform:uppercase; color:var(--erp-text-muted); }
.el-kpi .v { font-size:19px; font-weight:800; color:var(--erp-text-strong); margin-top:2px; }
.el-kpi .s { font-size:10.5px; color:var(--erp-text-muted); margin-top:2px; }

.el-tbl-wrap { overflow-x:auto; border:1px solid var(--erp-border); border-radius:10px; }
.el-tbl { width:100%; border-collapse:collapse; font-size:12px; color:var(--erp-text); margin:0 !important; }
.el-tbl th {
    background:var(--erp-thead-bg) !important; color:var(--erp-text-strong) !important;
    border:1px solid var(--erp-border) !important; padding:8px 7px !important;
    font-size:10.5px; font-weight:800; text-transform:uppercase; white-space:nowrap;
}
.el-tbl td {
    border:1px solid var(--erp-border) !important; padding:7px !important;
    vertical-align:middle !important; color:var(--erp-text) !important;
}
.el-tbl tbody tr:nth-child(even) td { background:var(--erp-row-even); }
.el-tbl tbody tr:hover td { background:var(--erp-row-hover); }
.el-tbl tfoot td {
    background:var(--erp-thead-bg) !important; font-weight:800;
    color:var(--erp-text-strong) !important; border:1px solid var(--erp-border-strong) !important;
}
.el-pill { display:inline-block; padding:2px 7px; border-radius:6px; font-size:10.5px; font-weight:800; white-space:nowrap; }
.el-pill.ok   { background:rgba(16,185,129,0.18); color:#34d399; }
.el-pill.warn { background:rgba(245,158,11,0.20); color:#fde68a; border:1px solid rgba(251,191,36,0.45); }
.el-pill.bad  { background:rgba(239,68,68,0.22);  color:#fecaca; border:1px solid rgba(248,113,113,0.45); }
html[data-theme="light"] .el-pill.ok   { background:#dcfce7; color:#15803d; }
html[data-theme="light"] .el-pill.warn { background:#fef3c7; color:#92400e; border-color:#fbbf24; }
html[data-theme="light"] .el-pill.bad  { background:#fee2e2; color:#991b1b; border-color:#f87171; }
.el-tbl tbody tr.el-row-warn td { background:rgba(245,158,11,0.06) !important; }
html[data-theme="light"] .el-tbl tbody tr.el-row-warn td { background:#fffbeb !important; }
.el-act {
    display:inline-flex; align-items:center; gap:3px; padding:3px 9px; border-radius:5px;
    font-size:11px; font-weight:700; text-decoration:none !important; cursor:pointer; border:none;
}
.el-act.edit { background:#e37209; color:#fff !important; }
.el-act.del  { background:#dc2626; color:#fff !important; }
</style>

<div class="el-kpis">
    <div class="el-kpi">
        <div class="l">Total Energy Consumed</div>
        <div class="v" style="color:var(--erp-accent-text);"><?php echo ind_num($tot_kwh, 1); ?> kWh</div>
        <div class="s">Daily Avg: <?php echo ind_num($avg_kwh, 1); ?> kWh (<?php echo ind_num($days_cnt); ?> Days)</div>
    </div>
    <div class="el-kpi green">
        <div class="l">Total Wire Production</div>
        <div class="v" style="color:var(--erp-green);"><?php echo ind_num($tot_prod, 1); ?> Kg</div>
        <div class="s">Same Date Range Output</div>
    </div>
    <div class="el-kpi cyan">
        <div class="l">Specific Energy</div>
        <div class="v" style="color:var(--erp-cyan);"><?php echo $avg_kwh_kg > 0 ? (ind_num($avg_kwh_kg, 2) . ' kWh/Kg') : '—'; ?></div>
        <div class="s">Power Cost: <?php echo $avg_cost_kg > 0 ? ('₹' . ind_num($avg_cost_kg, 2) . '/Kg') : '—'; ?></div>
    </div>
    <div class="el-kpi amber">
        <div class="l">Est. Electricity Cost</div>
        <div class="v" style="color:var(--erp-amber);">₹<?php echo ind_num($tot_cost, 0); ?></div>
        <div class="s">DG: <?php echo ind_num($tot_dg_hrs, 1); ?>h (<?php echo ind_num($tot_dg_units, 0); ?> kWh)</div>
    </div>
    <div class="el-kpi purple">
        <div class="l">Avg PF &amp; Peak MD</div>
        <div class="v"><?php echo number_format($avg_pf, 3); ?> PF</div>
        <div class="s">Peak Max Demand: <?php echo ind_num($peak_md, 1); ?> kVA</div>
    </div>
</div>

<div class="el-tbl-wrap">
    <table class="el-tbl" id="printed_table">
        <thead>
            <tr>
                <th class="text-center">#</th>
                <th>Date &amp; Time</th>
                <th>Gate Meter</th>
                <th class="text-right">Opening kWh</th>
                <th class="text-right">Closing kWh</th>
                <th class="text-center">MF</th>
                <th class="text-right">Net Units (kWh)</th>
                <th class="text-center">PF</th>
                <th class="text-right">Peak MD (kVA)</th>
                <th class="text-right">Day Prod (Kg)</th>
                <th class="text-right">kWh / Kg</th>
                <th class="text-right">Cost (₹)</th>
                <th>Recorded By / Note</th>
                <th class="text-center">Action</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($rows)): ?>
            <tr><td colspan="14" class="text-center" style="padding:26px !important; color:var(--erp-text-muted);">No gate meter readings found in this date range. Click <b>+ Add Gate Reading</b> to log today's reading.</td></tr>
        <?php else: $i = 1; foreach ($rows as $r):
            $pfv = (float)$r['power_factor'];
            $pfCls = ($pfv >= 0.95) ? 'ok' : (($pfv >= 0.90) ? 'warn' : 'bad');
            $pk = (float)$r['prod_kg'];
            $kk = (float)$r['kwh_per_kg'];
            $recName = trim((string)($r['emp_name'] ?: ($r['recorded_by'] ?? '')));
            $mdVal   = (float)$r['max_demand_kva'];
            $hasGap  = ($recName === '' || $mdVal <= 0 || $pfv < 0.90);
        ?>
            <tr class="<?php echo $hasGap ? 'el-row-warn' : ''; ?>">
                <td class="text-center"><?php echo $i++; ?></td>
                <td style="white-space:nowrap;">
                    <div style="font-weight:800; color:var(--erp-text-strong);"><?php echo date('d-m-Y', strtotime($r['reading_date'])); ?></div>
                    <div style="font-size:10.5px; color:var(--erp-text-muted);"><?php echo htmlspecialchars($r['reading_time'] ?: '08:00'); ?></div>
                </td>
                <td style="font-weight:700;"><?php echo htmlspecialchars($r['meter_name']); ?></td>
                <td class="text-right"><?php echo ind_num((float)$r['prev_kwh'], 1); ?></td>
                <td class="text-right" style="font-weight:700;"><?php echo ind_num((float)$r['curr_kwh'], 1); ?></td>
                <td class="text-center"><?php echo number_format((float)$r['multiplying_factor'], 2); ?></td>
                <td class="text-right" style="font-weight:800; color:var(--erp-accent-text);"><?php echo ind_num((float)$r['units_kwh'], 1); ?></td>
                <td class="text-center"><span class="el-pill <?php echo $pfCls; ?>"><?php echo number_format($pfv, 3); ?><?php echo $pfv < 0.90 ? ' ⚠' : ''; ?></span></td>
                <td class="text-right">
                    <?php if ($mdVal > 0): ?>
                        <?php echo ind_num($mdVal, 1); ?>
                    <?php else: ?>
                        <span class="el-pill warn">⚠ MD Blank</span>
                    <?php endif; ?>
                </td>
                <td class="text-right" style="font-weight:700; color:<?php echo ($pk > 0) ? 'var(--erp-green)' : 'var(--erp-text-muted)'; ?>;">
                    <?php echo $pk > 0 ? (ind_num($pk, 1) . ' Kg') : '0.0'; ?>
                </td>
                <td class="text-right" style="font-weight:800; color:var(--erp-cyan);">
                    <?php echo $kk > 0 ? ind_num($kk, 2) : '—'; ?>
                </td>
                <td class="text-right" style="font-weight:700; color:var(--erp-green);">₹<?php echo ind_num((float)$r['total_cost'], 0); ?></td>
                <td style="max-width:190px;">
                    <?php if ($recName !== ''): ?>
                        <div style="font-weight:600; font-size:11.5px;"><?php echo htmlspecialchars($recName); ?></div>
                    <?php else: ?>
                        <span class="el-pill warn">⚠ Recorded By Blank</span>
                    <?php endif; ?>
                    <?php if (!empty($r['remarks'])): ?>
                        <div style="font-size:10.5px; color:var(--erp-text-muted);"><?php echo htmlspecialchars($r['remarks']); ?></div>
                    <?php endif; ?>
                </td>
                <td class="text-center" style="white-space:nowrap;">
                    <a href="<?php echo base_url('index.php/Welcome/home?Maintenance/add_meter_reading/' . (int)$r['id']); ?>" class="el-act edit">✏ Edit</a>
                    <button type="button" class="el-act del" onclick="deleteEnergyRow(<?php echo (int)$r['id']; ?>, '<?php echo date('d-m-Y', strtotime($r['reading_date'])); ?>')">🗑</button>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="6" class="text-right">TOTAL / AVERAGE:</td>
                <td class="text-right" style="color:var(--erp-accent-text) !important;"><?php echo ind_num($tot_kwh, 1); ?> kWh</td>
                <td class="text-center"><?php echo number_format($avg_pf, 3); ?></td>
                <td class="text-right"><?php echo ind_num($peak_md, 1); ?></td>
                <td class="text-right" style="color:var(--erp-green) !important;"><?php echo ind_num($tot_prod, 1); ?> Kg</td>
                <td class="text-right" style="color:var(--erp-cyan) !important;"><?php echo $avg_kwh_kg > 0 ? ind_num($avg_kwh_kg, 2) : '—'; ?></td>
                <td class="text-right" style="color:var(--erp-green) !important;">₹<?php echo ind_num($tot_cost, 0); ?></td>
                <td colspan="2"></td>
            </tr>
        </tfoot>
        <?php endif; ?>
    </table>
</div>
