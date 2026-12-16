<?php
$from_date    = isset($dash['from_date']) ? $dash['from_date'] : date('Y-m-01');
$to_date      = isset($dash['to_date']) ? $dash['to_date'] : date('Y-m-d');
$kpi          = isset($dash['kpi']) ? $dash['kpi'] : array();
$by_mc        = isset($dash['by_mc']) ? $dash['by_mc'] : array();
$by_op        = isset($dash['by_op']) ? $dash['by_op'] : array();
$by_day       = isset($dash['by_day']) ? $dash['by_day'] : array();
$active_plans    = isset($dash['active_plans']) ? $dash['active_plans'] : array();
$bd_map          = isset($dash['bd_map']) ? $dash['bd_map'] : array();
$scrap_by_reason = isset($dash['scrap_by_reason']) ? $dash['scrap_by_reason'] : array();
$recent_scrap    = isset($dash['recent_scrap']) ? $dash['recent_scrap'] : array();

$total_kg   = floatval(isset($kpi['total_kg']) ? $kpi['total_kg'] : 0);
$shift_a_kg = floatval(isset($kpi['shift_a_kg']) ? $kpi['shift_a_kg'] : 0);
$shift_b_kg = floatval(isset($kpi['shift_b_kg']) ? $kpi['shift_b_kg'] : 0);
$sa_pct     = ($total_kg > 0) ? round(($shift_a_kg / $total_kg) * 100, 1) : 50;
$sb_pct     = ($total_kg > 0) ? round(100 - $sa_pct, 1) : 50;
$max_mc_kg  = 1;
foreach ($by_mc as $m) { if ($m['kg'] > $max_mc_kg) $max_mc_kg = $m['kg']; }
?>
<style>
    .prd-wrap { color: var(--erp-text); }
    .prd-hero {
        background: var(--erp-surface); border: 1px solid var(--erp-border);
        border-radius: 14px; padding: 14px 18px; margin-bottom: 16px;
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
    }
    .prd-hero h4 { margin: 0; font-size: 18px; font-weight: 800; color: var(--erp-text-strong); display: flex; align-items: center; gap: 9px; }
    .prd-hero p { margin: 2px 0 0; font-size: 12px; color: var(--erp-text-muted); }
    .prd-filter { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .prd-filter input[type="date"] {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border); color: var(--erp-text-strong);
        border-radius: 8px; padding: 6px 10px; font-size: 12px;
    }
    .prd-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 7px 12px; border-radius: 8px;
        font-size: 12px; font-weight: 700; text-decoration: none !important; border: 1px solid var(--erp-border);
        background: var(--erp-surface-2); color: var(--erp-text-strong) !important; cursor: pointer;
    }
    .prd-btn:hover { border-color: var(--erp-accent-text); color: var(--erp-accent-text) !important; }
    .prd-btn.primary { background: var(--erp-accent-soft); border-color: rgba(129,140,248,.4); color: var(--erp-accent-text) !important; }

    .prd-kpis { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
    @media (max-width: 1250px) { .prd-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 650px) { .prd-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .prd-kpi {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 12px;
        padding: 13px 15px; border-left: 4px solid var(--erp-accent-text);
    }
    .prd-kpi.green { border-left-color: var(--erp-green); }
    .prd-kpi.cyan  { border-left-color: var(--erp-cyan); }
    .prd-kpi.amber { border-left-color: var(--erp-amber); }
    .prd-kpi.red   { border-left-color: var(--erp-red); }
    .prd-kpi .kl { font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; color: var(--erp-text-muted); }
    .prd-kpi .kv { font-size: 21px; font-weight: 800; color: var(--erp-text-strong); margin: 4px 0 2px; line-height: 1.15; }
    .prd-kpi .ks { font-size: 11px; color: var(--erp-text-muted); }

    .prd-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border);
        border-radius: 14px; padding: 15px 17px; margin-bottom: 16px;
    }
    .prd-sec {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
        font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: .6px;
        color: var(--erp-text-strong); margin-bottom: 12px; padding-bottom: 8px;
        border-bottom: 1px solid var(--erp-border);
    }
    .prd-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
    .prd-tbl th {
        background: var(--erp-thead-bg); color: var(--erp-text-muted); font-size: 10.5px;
        text-transform: uppercase; letter-spacing: .45px; font-weight: 700;
        padding: 8px 10px; border-bottom: 1px solid var(--erp-border); white-space: nowrap;
    }
    .prd-tbl td { padding: 8px 10px; border-bottom: 1px solid var(--erp-border); color: var(--erp-text); vertical-align: middle; }
    .prd-tbl tr:hover td { background: var(--erp-row-hover); }

    .prd-b { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 700; white-space: nowrap; }
    .prd-b.ok   { background: var(--erp-green-soft); color: var(--erp-green); }
    .prd-b.warn { background: var(--erp-amber-soft); color: var(--erp-amber); }
    .prd-b.bad  { background: var(--erp-red-soft);   color: var(--erp-red); }
    .prd-b.info { background: var(--erp-cyan-soft);  color: var(--erp-cyan); }
    .prd-b.acc  { background: var(--erp-accent-soft);color: var(--erp-accent-text); }

    .prd-bar-track { height: 7px; border-radius: 999px; background: var(--erp-surface-2); overflow: hidden; margin-top: 4px; }
    .prd-bar-fill  { height: 100%; border-radius: 999px; background: linear-gradient(90deg, #6366f1, #06b6d4); }
    .prd-bar-fill.green { background: linear-gradient(90deg, #10b981, #22c55e); }
    .prd-bar-fill.amber { background: linear-gradient(90deg, #f59e0b, #fbbf24); }
    .prd-bar-fill.red   { background: linear-gradient(90deg, #ef4444, #f87171); }

    .shift-bar { display: flex; height: 12px; border-radius: 999px; overflow: hidden; background: var(--erp-surface-2); margin: 8px 0 6px; }
    .shift-a { background: #6366f1; }
    .shift-b { background: #06b6d4; }
</style>

<div class="main-content prd-wrap">
    <div class="prd-hero">
        <div>
            <h4><i class="i-Gear text-primary"></i> Wire Rope &amp; Strand — Production Dashboard</h4>
            <p>Live stranding &amp; closing output, machine efficiency, shift split, active production plans &amp; operator performance</p>
        </div>
        <div class="prd-filter">
            <input type="date" id="prd_fdate" value="<?php echo htmlspecialchars($from_date); ?>">
            <span style="color:var(--erp-text-muted); font-size:12px;">to</span>
            <input type="date" id="prd_tdate" value="<?php echo htmlspecialchars($to_date); ?>">
            <button type="button" class="prd-btn primary" onclick="reloadPrdDash()"><i class="i-Filter-2"></i> Apply</button>
            <a class="prd-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Production/rope_pro_add'; ?>">+ Log Production</a>
            <a class="prd-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Production/add_scrap'; ?>">+ Log Scrap</a>
            <a class="prd-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Production/scrap_list'; ?>">Scrap Report</a>
            <a class="prd-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Production/plan'; ?>">Production Plan</a>
            <a class="prd-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Welcome/factory_dashboard'; ?>">Master View</a>
        </div>
    </div>

    <!-- 6 KPI Cards -->
    <div class="prd-kpis">
        <div class="prd-kpi green">
            <div class="kl">Total Output (Kg)</div>
            <div class="kv"><?php echo number_format($total_kg, 1); ?> Kg</div>
            <div class="ks">FG: <?php echo number_format(floatval($kpi['fg_kg']), 1); ?> &bull; WIP: <?php echo number_format(floatval($kpi['wip_kg']), 1); ?> Kg</div>
        </div>
        <div class="prd-kpi cyan">
            <div class="kl">Length &amp; Spools</div>
            <div class="kv"><?php echo number_format(floatval($kpi['total_mtr']), 0); ?> m</div>
            <div class="ks"><?php echo intval($kpi['total_spools']); ?> Spools/Reels &bull; <?php echo intval($kpi['entries_cnt']); ?> Runs</div>
        </div>
        <div class="prd-kpi">
            <div class="kl">Avg. Machine Efficiency</div>
            <div class="kv"><?php echo number_format(floatval($kpi['avg_eff']), 1); ?>%</div>
            <div class="ks">Run: <?php echo number_format(floatval($kpi['run_hrs']), 1); ?>h &bull; Down: <?php echo number_format(floatval($kpi['down_hrs']), 1); ?>h</div>
        </div>
        <div class="prd-kpi amber">
            <div class="kl">Active Plans Progress</div>
            <div class="kv"><?php echo intval($kpi['active_plans_cnt']); ?> Plans</div>
            <div class="ks"><?php echo number_format(floatval($kpi['plan_done_kg']), 0); ?> / <?php echo number_format(floatval($kpi['plan_target_kg']), 0); ?> Kg (<?php echo $kpi['plan_pct']; ?>%)</div>
        </div>
        <div class="prd-kpi red">
            <div class="kl">Total Wire Scrap / Loss</div>
            <div class="kv" style="color:var(--erp-red);"><?php echo number_format(floatval($kpi['total_scrap']), 1); ?> Kg</div>
            <div class="ks">
                Rate: <b><?php echo number_format(floatval($kpi['scrap_pct']), 2); ?>%</b> &bull;
                Yard: <?php echo number_format(floatval($kpi['yard_scrap_kg'] ?? 0), 1); ?> / Run: <?php echo number_format(floatval($kpi['run_scrap_kg'] ?? 0), 1); ?> Kg
            </div>
        </div>
        <div class="prd-kpi cyan">
            <div class="kl">Shift A vs Shift B</div>
            <div class="kv"><?php echo $sa_pct; ?>% / <?php echo $sb_pct; ?>%</div>
            <div class="shift-bar"><div class="shift-a" style="width:<?php echo $sa_pct; ?>%"></div><div class="shift-b" style="width:<?php echo $sb_pct; ?>%"></div></div>
            <div class="ks">A: <?php echo number_format($shift_a_kg, 0); ?> Kg &bull; B: <?php echo number_format($shift_b_kg, 0); ?> Kg</div>
        </div>
    </div>

    <!-- Row 1: Daily Output Trend Chart + Machine-Wise Output & Efficiency -->
    <div class="row">
        <div class="col-lg-7 mb-3">
            <div class="prd-card h-100 mb-0">
                <div class="prd-sec">
                    <span>Daily Production Trend (Kg &amp; Meters)</span>
                    <span style="font-size:11px; color:var(--erp-text-muted);"><?php echo count($by_day); ?> Active Production Days</span>
                </div>
                <div id="prdDailyChart" style="min-height:270px;"></div>
            </div>
        </div>
        <div class="col-lg-5 mb-3">
            <div class="prd-card h-100 mb-0">
                <div class="prd-sec">
                    <span>Machine-Wise Output &amp; Live Health</span>
                    <a href="<?php echo base_url() . 'index.php/Welcome/home?Welcome/machine_dashboard'; ?>" style="font-size:11px; color:var(--erp-cyan);">Machine Health &rarr;</a>
                </div>
                <?php if (empty($by_mc)) { ?>
                    <div class="text-center" style="padding:36px 12px; color:var(--erp-text-muted); font-size:12.5px;">No production runs recorded in this date range yet.</div>
                <?php } else { ?>
                    <div style="max-height:290px; overflow-y:auto; padding-right:4px;">
                        <?php foreach ($by_mc as $m) {
                            $mid = intval($m['mc_id']);
                            $bi = isset($bd_map[$mid]) ? $bd_map[$mid] : null;
                            $is_bd = ($bi && $bi['open_count'] > 0);
                            $pct_w = round(($m['kg'] / $max_mc_kg) * 100);
                            $eff = floatval($m['avg_eff']);
                            $eff_cls = ($eff >= 80) ? 'green' : (($eff >= 60) ? 'amber' : 'red');
                        ?>
                            <div style="padding:8px 0; border-bottom:1px solid var(--erp-border);">
                                <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                                    <div>
                                        <strong style="color:var(--erp-text-strong); font-size:12.5px;"><?php echo htmlspecialchars($m['mc_name']); ?></strong>
                                        <?php if ($is_bd) { ?>
                                            <span class="prd-b bad" style="margin-left:4px;">BREAKDOWN</span>
                                        <?php } else { ?>
                                            <span class="prd-b ok" style="margin-left:4px;">OK</span>
                                        <?php } ?>
                                    </div>
                                    <div style="text-align:right; font-size:12px;">
                                        <strong style="color:var(--erp-green);"><?php echo number_format($m['kg'], 1); ?> Kg</strong>
                                        <span style="color:var(--erp-text-muted); font-size:11px;"> &bull; Eff <?php echo number_format($eff, 1); ?>%</span>
                                    </div>
                                </div>
                                <div class="prd-bar-track"><div class="prd-bar-fill <?php echo $eff_cls; ?>" style="width:<?php echo max(4, $pct_w); ?>%;"></div></div>
                                <div style="display:flex; justify-content:space-between; font-size:10.5px; color:var(--erp-text-muted); margin-top:3px;">
                                    <span><?php echo intval($m['runs']); ?> Runs &bull; <?php echo number_format($m['mtr'], 0); ?> m</span>
                                    <span>Down: <?php echo number_format($m['down'], 1); ?>h &bull; Scrap: <?php echo number_format($m['scrap'], 1); ?> Kg</span>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>

    <!-- Row 2: Active Production Plans Progress + Operator Leaderboard -->
    <div class="row">
        <div class="col-lg-8 mb-3">
            <div class="prd-card h-100 mb-0">
                <div class="prd-sec">
                    <span>Active Wire Rope &amp; Strand Production Plans</span>
                    <a href="<?php echo base_url() . 'index.php/Welcome/home?Production/plan'; ?>" style="font-size:11px; color:var(--erp-cyan);">Manage Plans &rarr;</a>
                </div>
                <div class="table-responsive">
                    <table class="prd-tbl">
                        <thead>
                            <tr>
                                <th>Plan &amp; Customer</th>
                                <th>Product / Construction &amp; Grade</th>
                                <th>Input Wire (RM)</th>
                                <th class="text-right">Target (Kg)</th>
                                <th class="text-right">Done (Kg)</th>
                                <th style="width:120px;">Progress</th>
                                <th>Status / Due</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($active_plans)) { ?>
                                <tr><td colspan="7" class="text-center" style="padding:20px; color:var(--erp-text-muted);">No open production plans right now.</td></tr>
                            <?php } else { foreach ($active_plans as $ap) {
                                $tgt = floatval($ap['target_qty']);
                                $don = floatval($ap['produced_qty']);
                                $pp  = ($tgt > 0) ? min(100, round(($don / $tgt) * 100)) : 0;
                                $prio = !empty($ap['priority']) ? $ap['priority'] : 'Normal';
                                $pcls = ($prio === 'Urgent') ? 'bad' : (($prio === 'High') ? 'warn' : 'info');
                            ?>
                                <tr>
                                    <td>
                                        <strong style="color:var(--erp-accent-text);"><?php echo htmlspecialchars($ap['plan_code'] ?: ('Plan #' . $ap['plan_id'])); ?></strong>
                                        <div style="font-size:10.5px; color:var(--erp-text-muted);"><?php echo htmlspecialchars($ap['customer_name'] ?: 'Stock Order'); ?></div>
                                    </td>
                                    <td>
                                        <strong style="color:var(--erp-text-strong);"><?php echo htmlspecialchars(trim(($ap['size'] ?: '') . ' ' . ($ap['construction'] ?: ''))); ?></strong>
                                        <?php if (!empty($ap['grade_name'])) echo ' <span class="prd-b acc">' . htmlspecialchars($ap['grade_name']) . '</span>'; ?>
                                    </td>
                                    <td style="font-size:11px; color:var(--erp-text-muted);"><?php echo htmlspecialchars(!empty($ap['in_name']) ? $ap['in_name'] : (!empty($ap['input_wire_dia']) ? $ap['input_wire_dia'] : '-')); ?></td>
                                    <td class="text-right" style="font-weight:700;"><?php echo number_format($tgt, 1); ?></td>
                                    <td class="text-right" style="font-weight:700; color:var(--erp-green);"><?php echo number_format($don, 1); ?></td>
                                    <td>
                                        <div style="font-size:10.5px; font-weight:700; color:var(--erp-text-strong);"><?php echo $pp; ?>%</div>
                                        <div class="prd-bar-track"><div class="prd-bar-fill <?php echo ($pp >= 80 ? 'green' : ($pp >= 40 ? '' : 'amber')); ?>" style="width:<?php echo max(3, $pp); ?>%;"></div></div>
                                    </td>
                                    <td>
                                        <span class="prd-b <?php echo $pcls; ?>"><?php echo htmlspecialchars($prio); ?></span>
                                        <div style="font-size:10px; color:var(--erp-text-muted); margin-top:2px;"><?php echo (!empty($ap['due_date']) && $ap['due_date'] !== '0000-00-00') ? $this->Base->change_date_dmy($ap['due_date']) : ($ap['status'] ?: 'Planned'); ?></div>
                                    </td>
                                </tr>
                            <?php } } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="prd-card h-100 mb-0">
                <div class="prd-sec">
                    <span>Operator Leaderboard</span>
                    <a href="<?php echo base_url() . 'index.php/Welcome/home?Production/list'; ?>" style="font-size:11px; color:var(--erp-cyan);">Full Report &rarr;</a>
                </div>
                <div class="table-responsive">
                    <table class="prd-tbl">
                        <thead><tr><th>Operator</th><th class="text-right">Runs</th><th class="text-right">Output</th><th class="text-right">Eff %</th></tr></thead>
                        <tbody>
                            <?php if (empty($by_op)) { ?>
                                <tr><td colspan="4" class="text-center" style="padding:20px; color:var(--erp-text-muted);">No operator entries yet.</td></tr>
                            <?php } else { foreach (array_slice($by_op, 0, 10) as $op) { ?>
                                <tr>
                                    <td style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($op['name']); ?></td>
                                    <td class="text-right"><?php echo intval($op['runs']); ?></td>
                                    <td class="text-right" style="font-weight:700; color:var(--erp-green);"><?php echo number_format($op['kg'], 1); ?> Kg</td>
                                    <td class="text-right">
                                        <span class="prd-b <?php echo ($op['avg_eff'] >= 80 ? 'ok' : ($op['avg_eff'] >= 60 ? 'warn' : 'bad')); ?>">
                                            <?php echo number_format($op['avg_eff'], 1); ?>%
                                        </span>
                                    </td>
                                </tr>
                            <?php } } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Row 3: Wire Scrap & Loss Analytics (SS vs GI, Reason Breakdown & Recent Entries) -->
    <?php
        $tot_sc = floatval($kpi['total_scrap'] ?? 0);
        $ss_sc  = floatval($kpi['ss_scrap_kg'] ?? 0);
        $gi_sc  = floatval($kpi['gi_scrap_kg'] ?? 0);
        $ss_sp  = ($tot_sc > 0) ? round(($ss_sc / $tot_sc) * 100, 1) : 0;
        $gi_sp  = ($tot_sc > 0) ? round(100 - $ss_sp, 1) : 0;
        $max_rs = !empty($scrap_by_reason) ? max($scrap_by_reason) : 1;
    ?>
    <div class="row">
        <div class="col-lg-5 mb-3">
            <div class="prd-card h-100 mb-0">
                <div class="prd-sec">
                    <span>♻ Wire Scrap Breakdown (SS vs GI &amp; Root Cause)</span>
                    <a href="<?php echo base_url() . 'index.php/Welcome/home?Production/add_scrap'; ?>" style="font-size:11px; color:var(--erp-accent-text);">+ Add Scrap</a>
                </div>
                <div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:8px; margin-bottom:12px;">
                    <div style="background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:8px; padding:8px 10px;">
                        <div style="font-size:10px; font-weight:700; text-transform:uppercase; color:var(--erp-text-muted);">SS Scrap</div>
                        <div style="font-size:15px; font-weight:800; color:var(--erp-cyan);"><?php echo number_format($ss_sc, 1); ?> Kg</div>
                    </div>
                    <div style="background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:8px; padding:8px 10px;">
                        <div style="font-size:10px; font-weight:700; text-transform:uppercase; color:var(--erp-text-muted);">GI Scrap</div>
                        <div style="font-size:15px; font-weight:800; color:var(--erp-amber);"><?php echo number_format($gi_sc, 1); ?> Kg</div>
                    </div>
                    <div style="background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:8px; padding:8px 10px;">
                        <div style="font-size:10px; font-weight:700; text-transform:uppercase; color:var(--erp-text-muted);">Recovery Val.</div>
                        <div style="font-size:15px; font-weight:800; color:var(--erp-green);">₹<?php echo number_format(floatval($kpi['scrap_est_val'] ?? 0), 0); ?></div>
                    </div>
                </div>

                <?php if ($tot_sc > 0): ?>
                <div style="margin-bottom:12px;">
                    <div style="display:flex; justify-content:space-between; font-size:11px; color:var(--erp-text-muted);">
                        <span>SS: <b><?php echo $ss_sp; ?>%</b></span>
                        <span>GI: <b><?php echo $gi_sp; ?>%</b></span>
                    </div>
                    <div class="shift-bar"><div class="shift-b" style="width:<?php echo $ss_sp; ?>%"></div><div style="background:#f59e0b; width:<?php echo $gi_sp; ?>%"></div></div>
                </div>
                <?php endif; ?>

                <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:var(--erp-text-muted); margin-bottom:6px;">By Scrap Reason (Yard Entries)</div>
                <?php if (empty($scrap_by_reason)): ?>
                    <div class="text-center" style="padding:18px; color:var(--erp-text-muted); font-size:12px;">No scrap yard entries recorded in this date range.</div>
                <?php else: foreach ($scrap_by_reason as $rname => $rkg):
                    $rw = $max_rs > 0 ? round(($rkg / $max_rs) * 100) : 0;
                ?>
                    <div style="margin-bottom:8px;">
                        <div style="display:flex; justify-content:space-between; font-size:11.5px;">
                            <span style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($rname); ?></span>
                            <span style="font-weight:800; color:var(--erp-red);"><?php echo number_format($rkg, 2); ?> Kg</span>
                        </div>
                        <div class="prd-bar-track"><div class="prd-bar-fill red" style="width:<?php echo max(5, $rw); ?>%;"></div></div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>

        <div class="col-lg-7 mb-3">
            <div class="prd-card h-100 mb-0">
                <div class="prd-sec">
                    <span>Recent Scrap Register Entries</span>
                    <a href="<?php echo base_url() . 'index.php/Welcome/home?Production/scrap_list'; ?>" style="font-size:11px; color:var(--erp-cyan);">Full Scrap Report &rarr;</a>
                </div>
                <div class="table-responsive">
                    <table class="prd-tbl">
                        <thead>
                            <tr>
                                <th>Date &amp; Scrap #</th>
                                <th>Machine &amp; Stage</th>
                                <th>Material / Grade</th>
                                <th>Reason</th>
                                <th class="text-right">Scrap (Kg)</th>
                                <th class="text-right">Est. Value</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recent_scrap)): ?>
                                <tr><td colspan="7" class="text-center" style="padding:22px; color:var(--erp-text-muted);">No scrap entries found in this date range.</td></tr>
                            <?php else: foreach ($recent_scrap as $rs):
                                $is_ss = (strtoupper((string)$rs['material_type']) === 'SS');
                                $dp = $rs['disposition'] ?: 'In Scrap Yard';
                                $dp_cls = ($dp === 'Sent for Sale') ? 'ok' : (($dp === 'Reworked') ? 'info' : 'bad');
                            ?>
                                <tr>
                                    <td style="white-space:nowrap;">
                                        <strong style="color:var(--erp-accent-text);"><?php echo htmlspecialchars($rs['scrap_no'] ?: ('SCR-' . $rs['scrap_id'])); ?></strong>
                                        <div style="font-size:10.5px; color:var(--erp-text-muted);"><?php echo date('d-m-Y', strtotime($rs['entry_date'])); ?></div>
                                    </td>
                                    <td>
                                        <strong style="color:var(--erp-text-strong);"><?php echo htmlspecialchars($rs['mc_name'] ?: 'General'); ?></strong>
                                        <div style="font-size:10.5px; color:var(--erp-text-muted);"><?php echo htmlspecialchars($rs['process_stage'] ?: '-'); ?></div>
                                    </td>
                                    <td style="white-space:nowrap;">
                                        <span class="prd-b <?php echo $is_ss ? 'info' : 'warn'; ?>"><?php echo htmlspecialchars($rs['material_type']); ?></span>
                                        <span style="font-weight:700; margin-left:3px;"><?php echo htmlspecialchars($rs['grade_name'] ?: ''); ?></span>
                                        <?php if (!empty($rs['wire_dia'])): ?><div style="font-size:10.5px; color:var(--erp-text-muted);"><?php echo htmlspecialchars($rs['wire_dia']); ?></div><?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="font-weight:700; font-size:11.5px;"><?php echo htmlspecialchars($rs['scrap_category'] ?: '-'); ?></div>
                                        <?php if (!empty($rs['plan_code'])): ?><div style="font-size:10px; color:var(--erp-cyan);"><?php echo htmlspecialchars($rs['plan_code']); ?></div><?php endif; ?>
                                    </td>
                                    <td class="text-right" style="font-weight:800; color:var(--erp-red); white-space:nowrap;"><?php echo number_format((float)$rs['total_scrap'], 2); ?> Kg</td>
                                    <td class="text-right" style="font-weight:700; color:var(--erp-green); white-space:nowrap;">₹<?php echo number_format((float)$rs['est_value'], 0); ?></td>
                                    <td><span class="prd-b <?php echo $dp_cls; ?>"><?php echo htmlspecialchars($dp); ?></span></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function reloadPrdDash() {
        var f = $('#prd_fdate').val();
        var t = $('#prd_tdate').val();
        if (typeof showPage === 'function') {
            showPage('Welcome/production_dashboard?from_date=' + encodeURIComponent(f) + '&to_date=' + encodeURIComponent(t));
        } else {
            window.location.href = '<?php echo base_url(); ?>index.php/Welcome/home?Welcome/production_dashboard&from_date=' + encodeURIComponent(f) + '&to_date=' + encodeURIComponent(t);
        }
    }
    (function() {
        var raw = <?php echo json_encode($by_day); ?>;
        var el = document.querySelector('#prdDailyChart');
        if (!el || typeof ApexCharts === 'undefined') return;
        if (!raw || !raw.length) {
            el.innerHTML = '<div style="padding:80px 12px; text-align:center; color:var(--erp-text-muted); font-size:12.5px;">No daily production entries found for this date range.</div>';
            return;
        }
        var isLight = (document.documentElement.getAttribute('data-theme') === 'light');
        var labels = raw.map(function(r){ return r.date; });
        var kgs    = raw.map(function(r){ return parseFloat(r.kg || 0).toFixed(1); });
        var mtrs   = raw.map(function(r){ return Math.round(parseFloat(r.mtr || 0)); });
        var chart = new ApexCharts(el, {
            chart: { type: 'bar', height: 270, toolbar: { show: false }, background: 'transparent' },
            theme: { mode: isLight ? 'light' : 'dark' },
            series: [
                { name: 'Output (Kg)', type: 'column', data: kgs },
                { name: 'Length (m)',  type: 'line',   data: mtrs }
            ],
            colors: ['#10b981', '#06b6d4'],
            stroke: { width: [0, 3], curve: 'smooth' },
            plotOptions: { bar: { borderRadius: 5, columnWidth: '45%' } },
            dataLabels: { enabled: false },
            xaxis: { categories: labels },
            yaxis: [
                { title: { text: 'Kg' } },
                { opposite: true, title: { text: 'Meters' } }
            ],
            grid: { borderColor: isLight ? '#e2e8f0' : 'rgba(255,255,255,0.08)' },
            legend: { position: 'top' }
        });
        chart.render();
    })();
</script>
