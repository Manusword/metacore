<?php
$rows = (isset($res2) && is_array($res2)) ? $res2 : array();

// Map active Spool QC Inspection batches (qc_log_test) by prod_entry_id so FG runs pending QC stand out clearly
$qc_done_map = array();
$prod_ids = array();
foreach ($rows as $rr) {
    $pid_tmp = intval($rr['entry_id'] ?? 0);
    if ($pid_tmp > 0) $prod_ids[] = $pid_tmp;
}
if (!empty($prod_ids) && $this->db->table_exists('qc_log_test')) {
    $qrows = $this->db->select('id, prod_entry_id, qc_batch_no')
        ->where('status', 'Active')
        ->where_in('prod_entry_id', array_unique($prod_ids))
        ->get('qc_log_test')->result_array();
    foreach ($qrows as $qr) {
        $qc_done_map[intval($qr['prod_entry_id'])] = $qr;
    }
}
$pending_fg_qc_cnt = 0;
$cnt_no_plan = 0;
$cnt_no_rpm_eff = 0;
$cnt_no_lot = 0;
$cnt_hi_scrap = 0;
$cnt_no_down_reason = 0;
foreach ($rows as $rr) {
    $st_tmp = !empty($rr['stock_target']) ? $rr['stock_target'] : 'FG';
    if ($st_tmp === 'FG' && empty($qc_done_map[intval($rr['entry_id'] ?? 0)])) {
        $pending_fg_qc_cnt++;
    }
    if (intval($rr['plan_id'] ?? 0) <= 0) $cnt_no_plan++;
    if (floatval($rr['mc_speed'] ?? 0) <= 0 || floatval($rr['wt_mt'] ?? 0) <= 0 || floatval($rr['eff_per'] ?? 0) <= 0) $cnt_no_rpm_eff++;
    if (trim((string)($rr['rm_heat_nos'] ?? '')) === '') $cnt_no_lot++;
    $rr_kg  = floatval($rr['total_qty'] ?? 0);
    $rr_scr = floatval($rr['scrap_qty'] ?? 0);
    if (($rr_kg + $rr_scr) > 0 && (($rr_scr / ($rr_kg + $rr_scr)) * 100) > 5) $cnt_hi_scrap++;
    if (floatval($rr['down_time'] ?? 0) > 0 && trim((string)($rr['down_reason'] ?? '')) === '') $cnt_no_down_reason++;
}
$total_gap_flags = $cnt_no_plan + $cnt_no_rpm_eff + $cnt_no_lot + $cnt_hi_scrap + $cnt_no_down_reason;

$tot_kg = 0; $tot_fg_kg = 0; $tot_wip_kg = 0;
$tot_mtrs = 0; $tot_tgt_mtrs = 0;
$tot_spools = 0; $tot_scrap = 0;
$tot_run = 0; $tot_down = 0;
$eff_sum = 0; $eff_cnt = 0;
$shift_a = 0; $shift_b = 0;

$op_stats = array();
$mc_stats = array();

foreach ($rows as $r) {
    $kg = floatval(isset($r['total_qty']) ? $r['total_qty'] : 0);
    $mtrs = floatval(isset($r['qty_in_meter']) ? $r['qty_in_meter'] : 0);
    $tmtrs = floatval(isset($r['target_mtrs']) ? $r['target_mtrs'] : 0);
    $sp = intval(isset($r['no_of_spools']) ? $r['no_of_spools'] : 0);
    $sc = floatval(isset($r['scrap_qty']) ? $r['scrap_qty'] : 0);
    $dn = floatval(isset($r['down_time']) ? $r['down_time'] : 0);
    $rn = floatval(isset($r['total_machine_runing_hrs']) ? $r['total_machine_runing_hrs'] : max(0, floatval($r['shift_hours']) - $dn));
    $ef = floatval(isset($r['eff_per']) ? $r['eff_per'] : 0);
    $st = !empty($r['stock_target']) ? $r['stock_target'] : 'FG';

    $tot_kg += $kg;
    if ($st === 'FG') $tot_fg_kg += $kg; else $tot_wip_kg += $kg;
    $tot_mtrs += $mtrs;
    $tot_tgt_mtrs += $tmtrs;
    $tot_spools += $sp;
    $tot_scrap += $sc;
    $tot_run += $rn;
    $tot_down += $dn;
    if ($ef > 0) { $eff_sum += $ef; $eff_cnt++; }
    if (isset($r['shift']) && strtoupper($r['shift']) === 'A') $shift_a++;
    elseif (isset($r['shift']) && strtoupper($r['shift']) === 'B') $shift_b++;

    $op_name = trim(isset($r['op_fullname1']) ? $r['op_fullname1'] : '');
    if ($op_name === '') $op_name = !empty($r['op_name1']) ? $r['op_name1'] : 'Unassigned';
    if (!isset($op_stats[$op_name])) $op_stats[$op_name] = array('entries' => 0, 'kg' => 0, 'mtrs' => 0, 'eff_sum' => 0, 'eff_cnt' => 0, 'scrap' => 0);
    $op_stats[$op_name]['entries']++;
    $op_stats[$op_name]['kg'] += $kg;
    $op_stats[$op_name]['mtrs'] += $mtrs;
    $op_stats[$op_name]['scrap'] += $sc;
    if ($ef > 0) { $op_stats[$op_name]['eff_sum'] += $ef; $op_stats[$op_name]['eff_cnt']++; }

    $mc_name = !empty($r['mc_name']) ? $r['mc_name'] : 'M/C #' . $r['mc_id'];
    if (!isset($mc_stats[$mc_name])) $mc_stats[$mc_name] = array('entries' => 0, 'kg' => 0, 'mtrs' => 0, 'eff_sum' => 0, 'eff_cnt' => 0, 'down' => 0);
    $mc_stats[$mc_name]['entries']++;
    $mc_stats[$mc_name]['kg'] += $kg;
    $mc_stats[$mc_name]['mtrs'] += $mtrs;
    $mc_stats[$mc_name]['down'] += $dn;
    if ($ef > 0) { $mc_stats[$mc_name]['eff_sum'] += $ef; $mc_stats[$mc_name]['eff_cnt']++; }
}

$avg_eff = ($eff_cnt > 0) ? round($eff_sum / $eff_cnt, 1) : 0;
$scrap_pct = ($tot_kg > 0) ? round(($tot_scrap / ($tot_kg + $tot_scrap)) * 100, 2) : 0;
?>

<style>
    .prt-kpi-grid { display: grid; grid-template-columns: repeat(6, minmax(140px, 1fr)); gap: 10px; margin-bottom: 16px; }
    @media (max-width: 1200px) { .prt-kpi-grid { grid-template-columns: repeat(3, 1fr); } }
    @media (max-width: 768px) { .prt-kpi-grid { grid-template-columns: repeat(2, 1fr); } }
    .prt-kpi {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-left: 3px solid #e37209;
        border-radius: 9px; padding: 11px 13px;
    }
    .prt-kpi.green { border-left-color: #4ade80; }
    .prt-kpi.cyan { border-left-color: #38bdf8; }
    .prt-kpi.purple { border-left-color: #c084fc; }
    .prt-kpi.red { border-left-color: #f87171; }
    .prt-kpi.amber { border-left-color: #fbbf24; }
    .prt-kpi-lbl { font-size: 10.5px; text-transform: uppercase; color: var(--erp-text-muted); font-weight: 600; }
    .prt-kpi-val { font-size: 19px; font-weight: 800; color: var(--erp-text-strong); margin-top: 2px; line-height: 1.15; }
    .prt-kpi-sub { font-size: 10.5px; color: var(--erp-text-muted); margin-top: 3px; }

    .prt-card { background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px; overflow: hidden; margin-bottom: 16px; }
    .prt-tbl { width: 100%; border-collapse: collapse; font-size: 12px; color: var(--erp-text); }
    .prt-tbl thead th {
        background: var(--erp-thead-bg); color: var(--erp-text-label); font-size: 10.5px; font-weight: 700;
        text-transform: uppercase; padding: 9px 8px; border-bottom: 1px solid var(--erp-border); white-space: nowrap;
    }
    .prt-tbl tbody td { padding: 8px; border-bottom: 1px solid var(--erp-border-soft); vertical-align: middle; }
    .prt-tbl tbody tr:hover { background: var(--erp-input-ro); }
    .prt-tbl tfoot td { background: var(--erp-surface-2) !important; color: var(--erp-text-strong) !important; font-weight: 700; padding: 9px 8px; border-top: 2px solid #e37209; }

    .prt-pill { display: inline-block; padding: 2px 7px; border-radius: 999px; font-size: 10px; font-weight: 700; white-space: nowrap; }
    .prt-fg { background: rgba(34,197,94,0.18); color: var(--erp-green); border: 1px solid rgba(34,197,94,0.4); }
    .prt-wip { background: rgba(245,158,11,0.18); color: var(--erp-amber); border: 1px solid rgba(245,158,11,0.4); }
    .prt-eff-hi { background: rgba(34,197,94,0.2); color: var(--erp-green); border: 1px solid rgba(34,197,94,0.45); }
    .prt-eff-mid { background: rgba(251,146,60,0.2); color: var(--erp-orange-light); border: 1px solid rgba(251,146,60,0.45); }
    .prt-eff-lo { background: rgba(239,68,68,0.2); color: var(--erp-red-light); border: 1px solid rgba(239,68,68,0.45); }
    .prt-sh { background: rgba(56,189,248,0.16); color: var(--erp-cyan); border: 1px solid rgba(56,189,248,0.35); }
    .prt-muted { color: var(--erp-text-muted); font-size: 10.5px; }
    .prt-act-edit {
        background: rgba(227,114,9,0.2); border: 1px solid rgba(227,114,9,0.45); color: var(--erp-accent-text) !important;
        padding: 3px 8px; border-radius: 4px; font-size: 10.5px; font-weight: 700; text-decoration: none !important;
    }
    .prt-act-del {
        background: rgba(239,68,68,0.18); border: 1px solid rgba(239,68,68,0.45); color: var(--erp-red) !important;
        padding: 3px 7px; border-radius: 4px; font-size: 10.5px; font-weight: 700; cursor: pointer;
    }
    .prt-ai-badge {
        display: inline-block; margin-top: 2px; padding: 1px 6px; border-radius: 999px;
        font-size: 9px; font-weight: 800; background: rgba(99,102,241,0.16); color: #4338ca;
        border: 1px solid rgba(99,102,241,0.45);
    }
    html[data-theme="dark"] .prt-ai-badge { color: #a5b4fc; }
    .prt-flag-red {
        outline: 1.8px solid #dc2626 !important;
        outline-offset: -1px;
        background: rgba(220, 38, 38, 0.09) !important;
    }
    .prt-row-qcpend {
        background: rgba(239, 68, 68, 0.055);
    }
    html[data-theme="dark"] .prt-row-qcpend {
        background: rgba(239, 68, 68, 0.11);
    }
    .prt-qcpend-btn {
        background: #fee2e2; border: 1px solid #ef4444; color: #b91c1c !important;
        padding: 3px 8px; border-radius: 4px; font-size: 10.5px; font-weight: 800; text-decoration: none !important;
    }
    html[data-theme="dark"] .prt-qcpend-btn {
        background: rgba(239, 68, 68, 0.25); border-color: #f87171; color: #fecaca !important;
    }
    .prt-lot-pill {
        display: inline-block; margin-top: 2px; padding: 1px 6px; border-radius: 4px;
        font-size: 10px; font-weight: 700; background: rgba(14,165,233,0.14); color: #0369a1;
        border: 1px solid rgba(14,165,233,0.35);
    }
    html[data-theme="dark"] .prt-lot-pill { color: #7dd3fc; }
    .prt-warn-badge {
        display: inline-flex; align-items: center; gap: 3px; padding: 2px 6px; border-radius: 5px;
        font-size: 10px; font-weight: 800; line-height: 1.25; white-space: nowrap;
    }
    .prt-warn-red {
        background: #fee2e2; color: #b91c1c; border: 1px solid #f87171;
    }
    html[data-theme="dark"] .prt-warn-red {
        background: rgba(239, 68, 68, 0.24); color: #fecaca; border-color: rgba(248, 113, 113, 0.58);
    }
    .prt-warn-amber {
        background: #fef3c7; color: #b45309; border: 1px solid #fbbf24;
    }
    html[data-theme="dark"] .prt-warn-amber {
        background: rgba(245, 158, 11, 0.24); color: #fde68a; border-color: rgba(251, 191, 36, 0.58);
    }
</style>

<?php if ($pending_fg_qc_cnt > 0): ?>
<div style="margin-bottom:10px; padding:9px 14px; border-radius:9px; border:1px solid #ef4444; background:rgba(239,68,68,0.12); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px;">
    <div style="font-size:12.5px; font-weight:800; color:var(--erp-red);">
        &#128308; <?php echo $pending_fg_qc_cnt; ?> FG Production Run(s) Pending Spool QC Inspection
        <span style="font-weight:600; color:var(--erp-text); margin-left:6px;">(Click <b>⏳ QC Pending</b> on any highlighted row to complete Spool QC)</span>
    </div>
    <a href="<?php echo base_url('index.php/Welcome/home?Qc/long_test_add'); ?>" class="prt-qcpend-btn">Open Spool QC Entry &rarr;</a>
</div>
<?php endif; ?>

<?php if ($total_gap_flags > 0): ?>
<div style="margin-bottom:12px; padding:9px 14px; border-radius:9px; border:1px solid rgba(245,158,11,0.55); background:rgba(245,158,11,0.10); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px;">
    <div style="display:flex; align-items:center; flex-wrap:wrap; gap:6px; font-size:12px;">
        <strong style="color:var(--erp-text-strong); margin-right:4px;">&#9888; Incomplete Entry Highlights:</strong>
        <?php if ($cnt_no_plan > 0): ?><span class="prt-warn-badge prt-warn-red">&#9888; No Plan: <?php echo $cnt_no_plan; ?></span><?php endif; ?>
        <?php if ($cnt_no_rpm_eff > 0): ?><span class="prt-warn-badge prt-warn-amber">&#9888; RPM/Eff Missing: <?php echo $cnt_no_rpm_eff; ?></span><?php endif; ?>
        <?php if ($cnt_no_lot > 0): ?><span class="prt-warn-badge prt-warn-amber">&#9888; Lot Missing: <?php echo $cnt_no_lot; ?></span><?php endif; ?>
        <?php if ($cnt_hi_scrap > 0): ?><span class="prt-warn-badge prt-warn-red">&#9888; High Scrap (&gt;5%): <?php echo $cnt_hi_scrap; ?></span><?php endif; ?>
        <?php if ($cnt_no_down_reason > 0): ?><span class="prt-warn-badge prt-warn-red">&#9888; Downtime Reason Missing: <?php echo $cnt_no_down_reason; ?></span><?php endif; ?>
    </div>
    <a href="<?php echo base_url('index.php/Welcome/home?Datahealth/index'); ?>" class="prt-act-edit" style="padding:3px 10px;">Open Data Health &rarr;</a>
</div>
<?php endif; ?>

<!-- KPI Summary Strip -->
<div class="prt-kpi-grid">
    <div class="prt-kpi green">
        <div class="prt-kpi-lbl">Total Output (Kg)</div>
        <div class="prt-kpi-val"><?php echo number_format($tot_kg, 1); ?></div>
        <div class="prt-kpi-sub">FG: <b style="color: var(--erp-green);"><?php echo number_format($tot_fg_kg, 1); ?></b> | WIP: <b style="color: var(--erp-amber);"><?php echo number_format($tot_wip_kg, 1); ?></b></div>
    </div>
    <div class="prt-kpi cyan">
        <div class="prt-kpi-lbl">Total Meters</div>
        <div class="prt-kpi-val"><?php echo number_format($tot_mtrs, 0); ?></div>
        <div class="prt-kpi-sub">Spools / Reels: <?php echo number_format($tot_spools); ?></div>
    </div>
    <div class="prt-kpi purple">
        <div class="prt-kpi-lbl">Avg Efficiency</div>
        <div class="prt-kpi-val" style="color:<?php echo ($avg_eff >= 85 ? '#4ade80' : ($avg_eff >= 70 ? '#fbbf24' : '#f87171')); ?>;"><?php echo $avg_eff; ?>%</div>
        <div class="prt-kpi-sub">Target: <?php echo number_format($tot_tgt_mtrs, 0); ?> m</div>
    </div>
    <div class="prt-kpi red">
        <div class="prt-kpi-lbl">Total Scrap</div>
        <div class="prt-kpi-val"><?php echo number_format($tot_scrap, 1); ?> <span style="font-size:11px; color: var(--erp-text-muted);">Kg</span></div>
        <div class="prt-kpi-sub"><?php echo $scrap_pct; ?>% of total wire</div>
    </div>
    <div class="prt-kpi amber">
        <div class="prt-kpi-lbl">Run / Down Hrs</div>
        <div class="prt-kpi-val"><?php echo number_format($tot_run, 1); ?> <span style="font-size:12px; color: var(--erp-red);">/ <?php echo number_format($tot_down, 1); ?></span></div>
        <div class="prt-kpi-sub">Running vs Downtime hrs</div>
    </div>
    <div class="prt-kpi">
        <div class="prt-kpi-lbl">Shift Entries</div>
        <div class="prt-kpi-val"><?php echo count($rows); ?></div>
        <div class="prt-kpi-sub">Shift A: <?php echo $shift_a; ?> | Shift B: <?php echo $shift_b; ?></div>
    </div>
</div>

<!-- Main Table -->
<div class="prt-card">
    <?php if (empty($rows)) { ?>
        <div style="text-align:center; padding:40px 20px; color: var(--erp-text-muted);">
            <strong style="display:block; color: var(--erp-text-strong); font-size:15px; margin-bottom:5px;">No Rope production entries found for this filter.</strong>
            Click <b>"+ New Production Entry"</b> to log shift production, or click <b>"All Dates"</b> above.
        </div>
    <?php } else { ?>
        <div class="table-responsive">
            <table class="prt-tbl" id="printed_table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date &amp; Shift</th>
                        <th>Machine</th>
                        <th>Plan &amp; Client</th>
                        <th>Rope / Strand Spec &amp; Op</th>
                        <th>RPM / Pitch / WT</th>
                        <th>Operator / Helper</th>
                        <th class="text-right">Run / Down</th>
                        <th class="text-right">Target (m)</th>
                        <th class="text-right">Output (m / Kg)</th>
                        <th class="text-center">Eff %</th>
                        <th class="text-right">Spools / Scrap</th>
                        <th class="text-center">Stock</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $i = 1;
                    foreach ($rows as $r) {
                        $edate = !empty($r['entry_date']) ? $this->Base->change_date_dmy($r['entry_date']) : '-';
                        $spec = !empty($r['spec_label']) ? $r['spec_label'] : (!empty($r['plan_spec']) ? $r['plan_spec'] : trim($r['in_product_name'] . ' -> ' . $r['out_product_name']));
                        $op_disp = trim(isset($r['op_fullname1']) ? $r['op_fullname1'] : '') ?: (!empty($r['op_name1']) ? $r['op_name1'] : '-');
                        $hl_disp = trim(isset($r['op_fullname2']) ? $r['op_fullname2'] : '') ?: (!empty($r['op_name2']) ? $r['op_name2'] : '');
                        $ef = floatval($r['eff_per']);
                        $ef_cls = ($ef >= 85) ? 'prt-eff-hi' : (($ef >= 70) ? 'prt-eff-mid' : 'prt-eff-lo');
                        $st = !empty($r['stock_target']) ? $r['stock_target'] : 'FG';
                        $is_ai = (isset($r['save_by']) && stripos((string)$r['save_by'], 'TG:') === 0);
                        $r_kg = floatval($r['total_qty'] ?? 0);
                        $r_mtr = floatval($r['qty_in_meter'] ?? 0);
                        $r_wt = floatval($r['wt_mt'] ?? 0);
                        $r_scr = floatval($r['scrap_qty'] ?? 0);
                        $r_rpm = floatval($r['mc_speed'] ?? 0);
                        $r_plan_id = intval($r['plan_id'] ?? 0);
                        $r_lot_str = trim((string)($r['rm_heat_nos'] ?? ''));
                        $r_down_hrs = floatval($r['down_time'] ?? 0);
                        $r_down_rsn = trim((string)($r['down_reason'] ?? ''));
                        $flag_plan = ($r_plan_id <= 0);
                        $flag_rpm  = ($r_rpm <= 0 || $r_wt <= 0);
                        $flag_lot  = ($r_lot_str === '');
                        $flag_down_reason = ($r_down_hrs > 0 && $r_down_rsn === '');
                        $flag_out  = false; $out_msg = '';
                        if ($r_mtr > 0 && $r_kg > 0 && $r_wt > 0) {
                            $exp_kg = ($r_mtr * $r_wt) / 1000.0;
                            if ($exp_kg > 0 && abs($r_kg - $exp_kg) / $exp_kg > 0.05) {
                                $flag_out = true;
                                $out_msg = 'Qty Kg (' . round($r_kg, 1) . ') differs from Mtr x WT/m (' . round($exp_kg, 1) . ' Kg)';
                            }
                        }
                        $scr_pct_row = ($r_kg + $r_scr) > 0 ? (($r_scr / ($r_kg + $r_scr)) * 100) : 0;
                        $flag_scrap = ($scr_pct_row > 5);
                        $flag_eff   = ($ef <= 0 || $ef < 45 || $ef > 115);
                        $qc_rec     = $qc_done_map[intval($r['entry_id'])] ?? null;
                        $is_qc_pend = ($st === 'FG' && empty($qc_rec));
                    ?>
                        <tr<?php if ($is_qc_pend) echo ' class="prt-row-qcpend"'; ?>>
                            <td class="prt-muted"><?php echo $i++; ?></td>
                            <td style="white-space:nowrap;">
                                <div style="font-weight:600; color: var(--erp-text-strong);"><?php echo htmlspecialchars($edate); ?></div>
                                <span class="prt-pill prt-sh">Shift <?php echo htmlspecialchars($r['shift']); ?></span>
                                <?php if ($is_ai): ?><br><span class="prt-ai-badge" title="Saved via Telegram AI Bot (<?php echo htmlspecialchars($r['save_by']); ?>)">&#129302; AI Bot</span><?php endif; ?>
                            </td>
                            <td>
                                <div style="font-weight:700; color: var(--erp-accent-text);">
                                    <?php echo htmlspecialchars($r['mc_name']); ?>
                                    <?php
                                    $r_mid = intval($r['mc_id']);
                                    if (!empty($bd_map[$r_mid]) && $bd_map[$r_mid]['has_full_stop']) {
                                        echo ' <span class="prt-pill" style="background:var(--erp-red-soft); color:var(--erp-red); border:1px solid rgba(239,68,68,0.45); font-size:9px;">DOWN</span>';
                                    } elseif (!empty($bd_map[$r_mid]) && $bd_map[$r_mid]['has_partial_issue']) {
                                        echo ' <span class="prt-pill" style="background:var(--erp-amber-soft); color:var(--erp-amber); border:1px solid rgba(245,158,11,0.45); font-size:9px;">ISSUE</span>';
                                    }
                                    ?>
                                </div>
                                <?php if (!empty($r['mc_stage'])) { ?><div class="prt-muted"><?php echo htmlspecialchars($r['mc_stage']); ?></div><?php } ?>
                            </td>
                            <td<?php if ($flag_plan) echo ' class="prt-flag-red" title="No Production Plan linked (plan_id = 0) — click Edit to link Plan"'; ?>>
                                <?php if (!empty($r['plan_code'])) { ?>
                                    <div style="font-weight:700; color: var(--erp-cyan);"><?php echo htmlspecialchars($r['plan_code']); ?></div>
                                <?php } elseif ($r_plan_id > 0) { ?>
                                    <div style="font-weight:700; color: var(--erp-cyan);">P<?php echo $r_plan_id; ?></div>
                                <?php } else { ?>
                                    <div><span class="prt-warn-badge prt-warn-red">&#9888; No Plan</span></div>
                                    <div class="prt-muted" style="margin-top:2px;">Direct Entry</div>
                                <?php } ?>
                                <?php if (!empty($r['customer_name'])) { ?><div class="prt-muted"><?php echo htmlspecialchars($r['customer_name']); ?></div><?php } ?>
                            </td>
                            <td<?php if ($flag_lot) echo ' class="prt-flag-red" title="RM Wire Heat / Lot No. missing — click Edit to assign RM Lot"'; ?>>
                                <div style="font-weight:600; color: var(--erp-text-strong);"><?php echo htmlspecialchars($spec); ?></div>
                                <div class="prt-muted">
                                    Op: <b style="color: var(--erp-text-label);"><?php echo htmlspecialchars(!empty($r['operation']) ? $r['operation'] : 'Finish'); ?></b>
                                    <?php if (!empty($r['input_wire_dia'])) echo ' | Wire: ' . htmlspecialchars($r['input_wire_dia']) . (is_numeric($r['input_wire_dia']) ? ' mm' : ''); ?>
                                </div>
                                <?php if (!$flag_lot): ?>
                                    <div><span class="prt-lot-pill">Lot/Heat: <?php echo htmlspecialchars($r_lot_str); ?></span></div>
                                <?php else: ?>
                                    <div style="margin-top:3px;"><span class="prt-warn-badge prt-warn-amber">&#9888; Lot Missing</span></div>
                                <?php endif; ?>
                            </td>
                            <td class="prt-muted<?php if ($flag_rpm) echo ' prt-flag-red'; ?>" style="white-space:nowrap;"<?php if ($flag_rpm) echo ' title="Missing RPM or WT/Mtr — causes 0% efficiency"'; ?>>
                                <?php if ($r_rpm > 0) { ?>
                                    <div><?php echo floatval($r['mc_speed']); ?> RPM / P:<?php echo floatval($r['pitch']); ?></div>
                                    <div>LS: <?php echo floatval($r['line_speed']); ?> m/m | <?php echo floatval($r['wt_mt']); ?>g</div>
                                    <?php if ($r_wt <= 0): ?>
                                        <div style="margin-top:2px;"><span class="prt-warn-badge prt-warn-amber">&#9888; WT/m Missing</span></div>
                                    <?php endif; ?>
                                <?php } else { ?>
                                    <div><span class="prt-warn-badge prt-warn-amber">&#9888; RPM/Eff Missing</span></div>
                                    <?php if (floatval($r['pitch']) > 0 || $r_wt > 0): ?>
                                        <div style="margin-top:2px;">P:<?php echo floatval($r['pitch']); ?> | <?php echo $r_wt; ?>g</div>
                                    <?php endif; ?>
                                <?php } ?>
                            </td>
                            <td>
                                <div style="font-weight:600; color: var(--erp-text);"><?php echo htmlspecialchars($op_disp); ?></div>
                                <?php if ($hl_disp !== '') { ?><div class="prt-muted">Hlp: <?php echo htmlspecialchars($hl_disp); ?></div><?php } ?>
                            </td>
                            <td class="text-right<?php if ($flag_down_reason) echo ' prt-flag-red'; ?>" style="white-space:nowrap;"<?php if ($flag_down_reason) echo ' title="Downtime > 0 logged without Downtime Reason — click Edit to add root cause"'; ?>>
                                <div style="font-weight:600;"><?php echo number_format(floatval($r['total_machine_runing_hrs']), 1); ?> h</div>
                                <?php if ($r_down_hrs > 0) { ?>
                                    <div style="color: var(--erp-red); font-size:10px; font-weight:700;">-<?php echo number_format($r_down_hrs, 1); ?>h <?php echo htmlspecialchars($r['down_type']); ?></div>
                                    <?php if ($flag_down_reason): ?>
                                        <div style="margin-top:2px;"><span class="prt-warn-badge prt-warn-red">&#9888; Reason Missing</span></div>
                                    <?php else: ?>
                                        <div class="prt-muted" style="font-size:10px; max-width:140px; white-space:normal; margin-left:auto;" title="<?php echo htmlspecialchars($r_down_rsn); ?>"><?php echo htmlspecialchars($r_down_rsn); ?></div>
                                    <?php endif; ?>
                                <?php } ?>
                            </td>
                            <td class="text-right prt-muted"><?php echo floatval($r['target_mtrs']) > 0 ? number_format(floatval($r['target_mtrs']), 0) : '-'; ?></td>
                            <td class="text-right<?php if ($flag_out) echo ' prt-flag-red'; ?>" style="white-space:nowrap;"<?php if ($flag_out) echo ' title="' . htmlspecialchars($out_msg) . '"'; ?>>
                                <div style="font-weight:700; color: var(--erp-green);"><?php echo number_format(floatval($r['total_qty']), 2); ?> Kg</div>
                                <?php if (floatval($r['qty_in_meter']) > 0) { ?>
                                    <div class="prt-muted"><?php echo number_format(floatval($r['qty_in_meter']), 0); ?> Mtrs</div>
                                <?php } ?>
                            </td>
                            <td class="text-center<?php if ($flag_eff) echo ' prt-flag-red'; ?>"<?php if ($flag_eff) echo ' title="Efficiency abnormal (' . round($ef, 1) . '%) — please verify RPM, Pitch &amp; Shift Hours"'; ?>>
                                <?php if ($ef > 0) { ?>
                                    <span class="prt-pill <?php echo $ef_cls; ?>"><?php echo number_format($ef, 1); ?>%</span>
                                    <?php if ($ef < 45 || $ef > 115): ?>
                                        <div style="margin-top:2px;"><span class="prt-warn-badge prt-warn-amber">&#9888; Check Eff</span></div>
                                    <?php endif; ?>
                                <?php } else { ?>
                                    <span class="prt-warn-badge prt-warn-red">&#9888; RPM/Eff Missing</span>
                                <?php } ?>
                            </td>
                            <td class="text-right<?php if ($flag_scrap) echo ' prt-flag-red'; ?>" style="white-space:nowrap;"<?php if ($flag_scrap) echo ' title="High scrap: ' . round($scr_pct_row, 1) . '% (>5% limit) — verify root cause"'; ?>>
                                <div><?php echo intval($r['no_of_spools']); ?> Spools</div>
                                <?php if (floatval($r['scrap_qty']) > 0) { ?>
                                    <div style="color: var(--erp-red); font-size:10.5px;">Scrap: <?php echo number_format(floatval($r['scrap_qty']), 1); ?> Kg<?php if (!$flag_scrap) echo ' (' . round($scr_pct_row, 1) . '%)'; ?></div>
                                    <?php if ($flag_scrap): ?>
                                        <div style="margin-top:2px;"><span class="prt-warn-badge prt-warn-red">&#9888; High Scrap (<?php echo round($scr_pct_row, 1); ?>%)</span></div>
                                    <?php endif; ?>
                                <?php } ?>
                            </td>
                            <td class="text-center" style="white-space:nowrap;">
                                <span class="prt-pill <?php echo ($st === 'FG') ? 'prt-fg' : 'prt-wip'; ?>"><?php echo htmlspecialchars($st); ?></span>
                                <?php if ($is_qc_pend): ?>
                                    <div style="margin-top:3px;"><span class="prt-warn-badge prt-warn-red" title="FG Spool QC Inspection Pending">&#9203; QC Pending</span></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center" style="white-space:nowrap;">
                                <?php if (!empty($qc_rec)): ?>
                                    <a class="prt-act-edit" style="background:var(--erp-green-soft); color:var(--erp-green) !important; border-color:rgba(34,197,94,0.45);" href="<?php echo base_url() . 'index.php/Welcome/home?Qc/long_test_add/' . intval($qc_rec['id']); ?>" title="QC Completed (<?php echo htmlspecialchars($qc_rec['qc_batch_no'] ?? 'Saved'); ?>) — Click to View/Edit">&#10003; QC Done</a>
                                <?php elseif ($is_qc_pend): ?>
                                    <a class="prt-qcpend-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Qc/long_test_add/0/' . (int)$r['entry_id']; ?>" title="Spool QC Inspection Pending — Click to Inspect">&#9203; QC Pending</a>
                                <?php else: ?>
                                    <a class="prt-act-edit" style="background:var(--erp-surface-2); color:var(--erp-text-muted) !important; border-color:var(--erp-border-strong);" href="<?php echo base_url() . 'index.php/Welcome/home?Qc/long_test_add/0/' . (int)$r['entry_id']; ?>" title="Optional WIP Spool QC">+QC</a>
                                <?php endif; ?>
                                <a class="prt-act-edit" style="background:rgba(56,189,248,0.14); color:#0284c7 !important; border-color:rgba(56,189,248,0.4);" href="javascript:void(0)" onclick="showPage('Qc/list_test1')" title="Open Connected QC Inspection Report">🧪 Rep</a>
                                <?php $tr_q_prod = !empty($r['plan_code']) ? $r['plan_code'] : (!empty($r['rm_heat_nos']) ? trim(explode(',', $r['rm_heat_nos'])[0]) : $spec); ?>
                                <a target="_blank" class="prt-act-edit" style="background:rgba(99,102,241,0.14); color:#6366f1 !important; border-color:rgba(99,102,241,0.4);" href="<?php echo base_url('index.php/Welcome/home?Traceability/index&q=' . rawurlencode((string)$tr_q_prod)); ?>" title="Trace Production Run End-to-End">🔗 Trace</a>
                                <a class="prt-act-edit" href="<?php echo base_url() . 'index.php/Welcome/home?Production/rope_pro_add/' . (int)$r['entry_id']; ?>">Edit</a>
                                <button type="button" class="prt-act-del" onclick="deleteRopeProdEntry(<?php echo (int)$r['entry_id']; ?>);">&times;</button>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="7" class="text-right">GRAND TOTAL (<?php echo count($rows); ?> Entries):</td>
                        <td class="text-right"><?php echo number_format($tot_run, 1); ?>h</td>
                        <td class="text-right"><?php echo number_format($tot_tgt_mtrs, 0); ?></td>
                        <td class="text-right" style="color: var(--erp-green) !important;"><?php echo number_format($tot_kg, 2); ?> Kg / <?php echo number_format($tot_mtrs, 0); ?> m</td>
                        <td class="text-center"><?php echo $avg_eff; ?>%</td>
                        <td class="text-right"><?php echo $tot_spools; ?> Sp / <?php echo number_format($tot_scrap, 1); ?> Kg</td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php } ?>
</div>

<!-- Operator & Machine Efficiency Leaderboards -->
<?php if (!empty($rows)) { ?>
<div class="row">
    <div class="col-lg-6 mb-3">
        <div class="prt-card">
            <div style="padding:10px 14px; background: var(--erp-surface-2); border-bottom: 1px solid var(--erp-border); font-size:12px; font-weight:700; color: var(--erp-accent-text);">
                Operator-Wise Output &amp; Efficiency Summary
            </div>
            <div class="table-responsive">
                <table class="prt-tbl">
                    <thead>
                        <tr>
                            <th>Operator</th>
                            <th class="text-center">Shifts</th>
                            <th class="text-right">Output (Mtrs)</th>
                            <th class="text-right">Output (Kg)</th>
                            <th class="text-right">Scrap (Kg)</th>
                            <th class="text-center">Avg Eff %</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($op_stats as $oname => $os) {
                            $oe = ($os['eff_cnt'] > 0) ? round($os['eff_sum'] / $os['eff_cnt'], 1) : 0;
                            $ocls = ($oe >= 85) ? 'prt-eff-hi' : (($oe >= 70) ? 'prt-eff-mid' : 'prt-eff-lo');
                        ?>
                            <tr>
                                <td style="font-weight:600; color: var(--erp-text-strong);"><?php echo htmlspecialchars($oname); ?></td>
                                <td class="text-center"><?php echo $os['entries']; ?></td>
                                <td class="text-right"><?php echo number_format($os['mtrs'], 0); ?></td>
                                <td class="text-right" style="color: var(--erp-green); font-weight:700;"><?php echo number_format($os['kg'], 1); ?></td>
                                <td class="text-right" style="color: var(--erp-red-light);"><?php echo number_format($os['scrap'], 1); ?></td>
                                <td class="text-center"><span class="prt-pill <?php echo $ocls; ?>"><?php echo $oe; ?>%</span></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6 mb-3">
        <div class="prt-card">
            <div style="padding:10px 14px; background: var(--erp-surface-2); border-bottom: 1px solid var(--erp-border); font-size:12px; font-weight:700; color: var(--erp-cyan-bright);">
                Machine-Wise Output, Efficiency &amp; Downtime Summary
            </div>
            <div class="table-responsive">
                <table class="prt-tbl">
                    <thead>
                        <tr>
                            <th>Machine</th>
                            <th class="text-center">Shifts</th>
                            <th class="text-right">Output (Mtrs)</th>
                            <th class="text-right">Output (Kg)</th>
                            <th class="text-right">Down (Hrs)</th>
                            <th class="text-center">Avg Eff %</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($mc_stats as $mname => $ms) {
                            $me = ($ms['eff_cnt'] > 0) ? round($ms['eff_sum'] / $ms['eff_cnt'], 1) : 0;
                            $mcls = ($me >= 85) ? 'prt-eff-hi' : (($me >= 70) ? 'prt-eff-mid' : 'prt-eff-lo');
                        ?>
                            <tr>
                                <td style="font-weight:700; color: var(--erp-accent-text);"><?php echo htmlspecialchars($mname); ?></td>
                                <td class="text-center"><?php echo $ms['entries']; ?></td>
                                <td class="text-right"><?php echo number_format($ms['mtrs'], 0); ?></td>
                                <td class="text-right" style="color: var(--erp-green); font-weight:700;"><?php echo number_format($ms['kg'], 1); ?></td>
                                <td class="text-right" style="color: var(--erp-red-light);"><?php echo number_format($ms['down'], 1); ?></td>
                                <td class="text-center"><span class="prt-pill <?php echo $mcls; ?>"><?php echo $me; ?>%</span></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php } ?>
