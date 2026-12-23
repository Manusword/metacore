<?php
$rows = (isset($res2) && is_array($res2)) ? $res2 : array();
$bmap = (isset($bd_map) && is_array($bd_map)) ? $bd_map : array();
$total_mc = count($rows);
$working_mc = 0;
$maint_mc = 0;
$strander_mc = 0;
$closer_mc = 0;
$total_open_bd_mc = 0;

foreach ($rows as $r) {
    $mid = intval($r['mc_id']);
    $bi = isset($bmap[$mid]) ? $bmap[$mid] : null;
    $st = isset($r['status']) ? $r['status'] : '';
    if (($bi && $bi['has_full_stop']) || $st === 'Under Maintenance') {
        $maint_mc++;
        if ($bi && $bi['open_count'] > 0) $total_open_bd_mc++;
    } elseif ($st === 'Working') {
        $working_mc++;
    }

    $ps = isset($r['process_stage']) ? $r['process_stage'] : '';
    if ($ps === 'Stranding') $strander_mc++;
    elseif ($ps === 'Rope Closing') $closer_mc++;
}
?>

<style>
    .mct-kpi-grid { display: grid; grid-template-columns: repeat(4, minmax(150px, 1fr)); gap: 12px; margin-bottom: 16px; }
    @media (max-width: 900px) { .mct-kpi-grid { grid-template-columns: repeat(2, 1fr); } }
    .mct-kpi {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-left: 3px solid #e37209;
        border-radius: 9px; padding: 12px 15px;
    }
    .mct-kpi.green { border-left-color: #4ade80; }
    .mct-kpi.cyan { border-left-color: #38bdf8; }
    .mct-kpi.amber { border-left-color: #f59e0b; }
    .mct-kpi-lbl { font-size: 11px; text-transform: uppercase; color: var(--erp-text-muted); font-weight: 600; }
    .mct-kpi-val { font-size: 21px; font-weight: 800; color: var(--erp-text-strong); margin-top: 2px; }

    .mct-card { background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px; overflow: hidden; }
    .mct-tbl { width: 100%; border-collapse: collapse; font-size: 12px; color: var(--erp-text); }
    .mct-tbl thead th {
        background: var(--erp-thead-bg); color: var(--erp-text-label); font-size: 11px; font-weight: 700;
        text-transform: uppercase; padding: 10px; border-bottom: 1px solid var(--erp-border); white-space: nowrap;
    }
    .mct-tbl tbody td { padding: 9px 10px; border-bottom: 1px solid var(--erp-border-soft); vertical-align: middle; }
    .mct-tbl tbody tr:hover { background: var(--erp-input-ro); }
    .mct-pill { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 10px; font-weight: 700; white-space: nowrap; }
    .mct-ok { background: rgba(34,197,94,0.18); color: var(--erp-green); border: 1px solid rgba(34,197,94,0.4); }
    .mct-warn { background: rgba(251,146,60,0.18); color: var(--erp-accent-text); border: 1px solid rgba(251,146,60,0.4); }
    .mct-off { background: rgba(239,68,68,0.18); color: var(--erp-red); border: 1px solid rgba(239,68,68,0.4); }
    .mct-stage { background: rgba(56,189,248,0.15); color: var(--erp-cyan); border: 1px solid rgba(56,189,248,0.35); }
    .mct-muted { color: var(--erp-text-muted); font-size: 11px; }
    .mct-edit-btn {
        display: inline-flex; align-items: center; gap: 4px;
        background: rgba(227,114,9,0.18); border: 1px solid rgba(227,114,9,0.45);
        color: var(--erp-accent-text) !important; padding: 4px 10px; border-radius: 5px;
        font-size: 11px; font-weight: 700; text-decoration: none !important;
    }
    .mct-edit-btn:hover { background: #e37209; color: #ffffff !important; }
</style>

<div class="mct-kpi-grid">
    <div class="mct-kpi">
        <div class="mct-kpi-lbl">Total Machines</div>
        <div class="mct-kpi-val"><?php echo number_format($total_mc); ?></div>
    </div>
    <div class="mct-kpi green">
        <div class="mct-kpi-lbl">Working / Maintenance</div>
        <div class="mct-kpi-val"><?php echo $working_mc; ?> / <span style="color: var(--erp-accent-text);"><?php echo $maint_mc; ?></span></div>
    </div>
    <div class="mct-kpi cyan">
        <div class="mct-kpi-lbl">Stranding Machines</div>
        <div class="mct-kpi-val"><?php echo $strander_mc; ?></div>
    </div>
    <div class="mct-kpi amber">
        <div class="mct-kpi-lbl">Rope Closing Machines</div>
        <div class="mct-kpi-val"><?php echo $closer_mc; ?></div>
    </div>
</div>

<div class="mct-card">
    <?php if (empty($rows)) { ?>
        <div style="text-align:center; padding:38px 20px; color: var(--erp-text-muted);">
            <strong style="display:block; color: var(--erp-text-strong); font-size:15px; margin-bottom:5px;">No machines found.</strong>
            Click <b>"+ Add New Machine"</b> to configure your Rope &amp; Strand machines.
        </div>
    <?php } else { ?>
        <div class="table-responsive">
            <table class="mct-tbl" id="printed_table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Machine &amp; Dept</th>
                        <th>Type &amp; Stage</th>
                        <th>Bobbins / Spools</th>
                        <th>Input Wire (mm)</th>
                        <th>Output Dia (mm)</th>
                        <th>Constructions &amp; Material</th>
                        <th>Speed / Capstan / Lay</th>
                        <th>Live Status &amp; Breakdown Effort</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $i = 1;
                    foreach ($rows as $r) {
                        $in_range = (!empty($r['min_base_size']) || !empty($r['max_base_size'])) ? ($r['min_base_size'] . ' – ' . $r['max_base_size'] . ' mm') : '-';
                        $out_range = (!empty($r['min_finish_size']) || !empty($r['max_finish_size'])) ? ($r['min_finish_size'] . ' – ' . $r['max_finish_size'] . ' mm') : '-';
                        $lay_range = (!empty($r['lay_length_min']) || !empty($r['lay_length_max'])) ? ($r['lay_length_min'] . '–' . $r['lay_length_max'] . ' mm') : '';
                    ?>
                        <tr>
                            <td class="mct-muted"><?php echo $i++; ?></td>
                            <td>
                                <div style="font-weight:700; color: var(--erp-accent-text); font-size:13px;"><?php echo htmlspecialchars(!empty($r['name']) ? $r['name'] : '-'); ?></div>
                                <div class="mct-muted">
                                    <?php echo htmlspecialchars(!empty($r['dname']) ? $r['dname'] : 'Dept #' . $r['dept']); ?>
                                    <?php if (!empty($r['machine_code'])) echo ' | ' . htmlspecialchars($r['machine_code']); ?>
                                </div>
                            </td>
                            <td>
                                <div style="font-weight:600; color: var(--erp-text-strong);"><?php echo htmlspecialchars(!empty($r['type']) ? $r['type'] : '-'); ?></div>
                                <?php if (!empty($r['process_stage'])) { ?>
                                    <div style="margin-top:3px;"><span class="mct-pill mct-stage"><?php echo htmlspecialchars($r['process_stage']); ?></span></div>
                                <?php } ?>
                            </td>
                            <td>
                                <div style="font-weight:600; color: var(--erp-text-strong);">
                                    <?php echo (!empty($r['no_of_bobbins']) && (int)$r['no_of_bobbins'] > 0) ? (int)$r['no_of_bobbins'] . ' Bobbins' : '-'; ?>
                                </div>
                                <div class="mct-muted">
                                    <?php
                                    $sp = array();
                                    if (!empty($r['payoff_bobbin_size'])) $sp[] = 'In: ' . $r['payoff_bobbin_size'];
                                    if (!empty($r['takeup_bobbin_size'])) $sp[] = 'Out: ' . $r['takeup_bobbin_size'];
                                    echo htmlspecialchars(!empty($sp) ? implode(' | ', $sp) : '');
                                    ?>
                                </div>
                            </td>
                            <td style="font-weight:600; color: var(--erp-cyan);"><?php echo htmlspecialchars($in_range); ?></td>
                            <td style="font-weight:700; color: var(--erp-green);"><?php echo htmlspecialchars($out_range); ?></td>
                            <td>
                                <div style="color: var(--erp-text-strong); font-weight:600;"><?php echo htmlspecialchars(!empty($r['supported_constructions']) ? $r['supported_constructions'] : '-'); ?></div>
                                <div class="mct-muted"><?php echo htmlspecialchars(!empty($r['material_supported']) ? $r['material_supported'] : 'SS / GI'); ?></div>
                            </td>
                            <td>
                                <div>
                                    <?php
                                    $spd = array();
                                    if (!empty($r['max_speed'])) $spd[] = $r['max_speed'] . ' RPM';
                                    if (!empty($r['line_speed_mpm'])) $spd[] = $r['line_speed_mpm'] . ' m/min';
                                    echo htmlspecialchars(!empty($spd) ? implode(' | ', $spd) : '-');
                                    ?>
                                </div>
                                <div class="mct-muted">
                                    <?php
                                    $extra = array();
                                    if (!empty($r['capstan'])) $extra[] = 'Cap: ' . $r['capstan'] . 'mm';
                                    if ($lay_range !== '') $extra[] = 'Lay: ' . $lay_range;
                                    if (!empty($r['motor_hp'])) $extra[] = $r['motor_hp'];
                                    echo htmlspecialchars(!empty($extra) ? implode(' | ', $extra) : '');
                                    ?>
                                </div>
                            </td>
                            <td>
                                <?php
                                $mid = intval($r['mc_id']);
                                $bi = isset($bmap[$mid]) ? $bmap[$mid] : null;
                                $st = isset($r['status']) ? $r['status'] : '';

                                if ($bi && $bi['has_full_stop']) {
                                    $lo = $bi['latest_open'];
                                    $oh = floor(intval($lo['ongoing_min']) / 60);
                                    $om = intval($lo['ongoing_min']) % 60;
                                    echo '<span class="mct-pill mct-off" style="font-weight:800;">UNDER BREAKDOWN</span>';
                                    echo '<div style="font-size:11px; color:var(--erp-red); font-weight:700; margin-top:3px;">' . htmlspecialchars($lo['problem']) . ' (' . $oh . 'h ' . $om . 'm)</div>';
                                } elseif ($bi && $bi['has_partial_issue']) {
                                    $lo = $bi['latest_open'];
                                    echo '<span class="mct-pill mct-warn">PARTIAL ISSUE</span>';
                                    echo '<div style="font-size:11px; color:var(--erp-amber); margin-top:3px;">' . htmlspecialchars($lo['problem']) . '</div>';
                                } elseif ($st === 'Working') {
                                    echo '<span class="mct-pill mct-ok">Working</span>';
                                } elseif ($st === 'Under Maintenance' || $st === 'Idle / Standby') {
                                    echo '<span class="mct-pill mct-warn">' . htmlspecialchars($st) . '</span>';
                                } else {
                                    echo '<span class="mct-pill mct-off">' . htmlspecialchars($st ? $st : 'Inactive') . '</span>';
                                }

                                // Cumulative Breakdown Effort (Count, Downtime Hrs, Parts Cost)
                                if ($bi && $bi['total_breakdowns'] > 0) {
                                    $hrs = round($bi['total_downtime_min'] / 60, 1);
                                    echo '<div class="mct-muted" style="margin-top:3px;">'
                                        . $bi['total_breakdowns'] . ' BD(s) &bull; ' . $hrs . 'h Down'
                                        . ($bi['total_cost'] > 0 ? ' &bull; ₹' . number_format($bi['total_cost'], 0) : '')
                                        . '</div>';
                                } else {
                                    echo '<div class="mct-muted" style="margin-top:3px;">0 Breakdowns ✓</div>';
                                }
                                ?>
                            </td>
                            <td class="text-center" style="white-space:nowrap;">
                                <div class="d-flex justify-content-center flex-wrap" style="gap:4px;">
                                    <?php if (!empty($r['gear_chart_code'])): ?>
                                    <a class="mct-edit-btn" style="background:rgba(124,58,237,0.16); border-color:rgba(124,58,237,0.45); color:#7c3aed !important;" href="<?php echo base_url('index.php/Machine/gear_chart/' . $mid); ?>" target="_blank" rel="noopener" title="Open Gear Ratio &amp; Pitch Chart (<?php echo htmlspecialchars($r['gear_chart_code']); ?>)">
                                        &#9881; Gear
                                    </a>
                                    <?php endif; ?>
                                    <a class="mct-edit-btn" style="background:var(--erp-cyan-soft); border-color:rgba(2,132,199,0.45); color:var(--erp-cyan) !important;" href="<?php echo base_url() . 'index.php/Welcome/home?Machine/history/' . $mid; ?>" title="Open Full Machine Breakdown, Parts, Production &amp; QC Timeline">
                                        History
                                    </a>
                                    <a class="mct-edit-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Machine/add/' . $mid; ?>">Edit</a>
                                </div>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } ?>
</div>
