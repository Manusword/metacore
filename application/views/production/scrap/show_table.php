<?php
$rows = (isset($res2) && is_array($res2)) ? $res2 : array();
$run_rows = (isset($prod_run_scrap) && is_array($prod_run_scrap)) ? $prod_run_scrap : array();

$yard_kg = 0.0; $ss_kg = 0.0; $gi_kg = 0.0; $est_val = 0.0;
$shift_a_tot = 0.0; $shift_b_tot = 0.0;
$by_mc = array();
$by_reason = array();

foreach ($rows as $r) {
    $tk = (float)($r['total_scrap'] ?? 0);
    $yard_kg += $tk;
    $shift_a_tot += (float)($r['qty1'] ?? 0);
    $shift_b_tot += (float)($r['qty2'] ?? 0);
    $est_val += (float)($r['est_value'] ?? 0);
    if (strtoupper($r['material_type'] ?? '') === 'SS') $ss_kg += $tk;
    else $gi_kg += $tk;

    $mc = !empty($r['mc_name']) ? $r['mc_name'] : 'General / Floor';
    $by_mc[$mc] = ($by_mc[$mc] ?? 0) + $tk;

    $rs = !empty($r['scrap_category']) ? $r['scrap_category'] : 'Other';
    $by_reason[$rs] = ($by_reason[$rs] ?? 0) + $tk;
}

$run_kg = 0.0;
foreach ($run_rows as $rr) {
    $rk = (float)($rr['scrap_qty'] ?? 0);
    $run_kg += $rk;
    if (stripos((string)($rr['material_grade'] ?? ''), 'SS') !== false) $ss_kg += $rk;
    else $gi_kg += $rk;
    $mc = !empty($rr['mc_name']) ? $rr['mc_name'] : 'Machine Run';
    $by_mc[$mc] = ($by_mc[$mc] ?? 0) + $rk;
}

$grand_scrap = round($yard_kg + $run_kg, 2);
arsort($by_mc);
arsort($by_reason);
$top_mc_name = !empty($by_mc) ? array_key_first($by_mc) : '—';
$top_mc_val  = !empty($by_mc) ? reset($by_mc) : 0;
$top_rs_name = !empty($by_reason) ? array_key_first($by_reason) : '—';
$top_rs_val  = !empty($by_reason) ? reset($by_reason) : 0;
?>

<style>
.scl-kpis { display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:10px; margin-bottom:14px; }
.scl-kpi {
    background: var(--erp-surface-2); border: 1px solid var(--erp-border); border-left: 3px solid #ef4444;
    border-radius: 9px; padding: 10px 13px;
}
.scl-kpi.cyan   { border-left-color: #06b6d4; }
.scl-kpi.amber  { border-left-color: #f59e0b; }
.scl-kpi.green  { border-left-color: #10b981; }
.scl-kpi.purple { border-left-color: #8b5cf6; }
.scl-kpi .l { font-size:10px; font-weight:700; text-transform:uppercase; color:var(--erp-text-muted); }
.scl-kpi .v { font-size:19px; font-weight:800; color:var(--erp-text-strong); margin-top:2px; }
.scl-kpi .s { font-size:10.5px; color:var(--erp-text-muted); margin-top:2px; }

.scl-subtabs { display:flex; flex-wrap:wrap; gap:6px; margin-bottom:12px; }
.scl-stab {
    padding:6px 13px; border-radius:8px; font-size:12px; font-weight:700; cursor:pointer;
    background:var(--erp-surface-2); border:1px solid var(--erp-border-strong); color:var(--erp-text);
}
.scl-stab.active { background:#e37209 !important; border-color:#e37209 !important; color:#fff !important; }

.scl-tbl-wrap { overflow-x:auto; border:1px solid var(--erp-border); border-radius:10px; }
.scl-tbl { width:100%; border-collapse:collapse; font-size:12px; color:var(--erp-text); margin:0 !important; }
.scl-tbl th {
    background:var(--erp-thead-bg) !important; color:var(--erp-text-strong) !important;
    border:1px solid var(--erp-border) !important; padding:8px 7px !important;
    font-size:10.5px; font-weight:800; text-transform:uppercase; white-space:nowrap;
}
.scl-tbl td {
    border:1px solid var(--erp-border) !important; padding:7px !important;
    vertical-align:middle !important; color:var(--erp-text) !important;
}
.scl-tbl tbody tr:nth-child(even) td { background:var(--erp-row-even); }
.scl-tbl tbody tr:hover td { background:var(--erp-row-hover); }
.scl-tbl tfoot td {
    background:var(--erp-thead-bg) !important; font-weight:800;
    color:var(--erp-text-strong) !important; border:1px solid var(--erp-border-strong) !important;
}
.scl-pill { display:inline-block; padding:2px 7px; border-radius:6px; font-size:10.5px; font-weight:800; white-space:nowrap; }
.scl-pill.ss   { background:rgba(6,182,212,0.16); color:#0891b2; border:1px solid rgba(6,182,212,0.35); }
.scl-pill.gi   { background:rgba(245,158,11,0.16); color:#d97706; border:1px solid rgba(245,158,11,0.35); }
.scl-pill.yard { background:rgba(239,68,68,0.15); color:#dc2626; }
.scl-pill.sold { background:rgba(16,185,129,0.16); color:#059669; }
.scl-pill.rew  { background:rgba(59,130,246,0.16); color:#2563eb; }
.scl-act {
    display:inline-flex; align-items:center; gap:3px; padding:3px 9px; border-radius:5px;
    font-size:11px; font-weight:700; text-decoration:none !important; cursor:pointer; border:none;
}
.scl-act.edit { background:#e37209; color:#fff !important; }
.scl-act.del  { background:#dc2626; color:#fff !important; }
</style>

<!-- KPI Strip -->
<div class="scl-kpis">
    <div class="scl-kpi">
        <div class="l">Total Combined Scrap</div>
        <div class="v" style="color:var(--erp-red);"><?php echo number_format($grand_scrap, 2); ?> Kg</div>
        <div class="s">Yard Entries: <?php echo number_format($yard_kg, 1); ?> • Run Scrap: <?php echo number_format($run_kg, 1); ?> Kg</div>
    </div>
    <div class="scl-kpi cyan">
        <div class="l">SS Scrap (304)</div>
        <div class="v" style="color:var(--erp-cyan);"><?php echo number_format($ss_kg, 2); ?> Kg</div>
        <div class="s">Stainless Steel Wire Scrap</div>
    </div>
    <div class="scl-kpi amber">
        <div class="l">GI Scrap</div>
        <div class="v" style="color:var(--erp-amber);"><?php echo number_format($gi_kg, 2); ?> Kg</div>
        <div class="s">Galvanized Iron Wire Scrap</div>
    </div>
    <div class="scl-kpi green">
        <div class="l">Est. Recovery Value</div>
        <div class="v" style="color:var(--erp-green);">₹<?php echo number_format($est_val, 0); ?></div>
        <div class="s"><?php echo count($rows); ?> Scrap Yard Entries</div>
    </div>
    <div class="scl-kpi purple">
        <div class="l">Top Machine / Reason</div>
        <div class="v" style="font-size:13.5px;"><?php echo htmlspecialchars($top_mc_name); ?> (<?php echo number_format($top_mc_val, 1); ?> Kg)</div>
        <div class="s">Reason: <?php echo htmlspecialchars($top_rs_name); ?> (<?php echo number_format($top_rs_val, 1); ?> Kg)</div>
    </div>
</div>

<!-- Sub-Tabs -->
<div class="scl-subtabs">
    <button type="button" class="scl-stab active" onclick="switchSclPane('yard', this)">1. Scrap Yard Register (<?php echo count($rows); ?>)</button>
    <button type="button" class="scl-stab" onclick="switchSclPane('runs', this)">2. Shift Production Entry Scrap (<?php echo count($run_rows); ?>)</button>
    <button type="button" class="scl-stab" onclick="switchSclPane('analysis', this)">3. Machine &amp; Reason Analysis</button>
</div>

<!-- PANE 1: SCRAP YARD REGISTER -->
<div id="scl_pane_yard" class="scl-pane">
    <div class="scl-tbl-wrap">
        <table class="scl-tbl" id="printed_table">
            <thead>
                <tr>
                    <th class="text-center">#</th>
                    <th>Scrap # &amp; Date</th>
                    <th>Machine &amp; Stage</th>
                    <th>Material, Grade &amp; Dia</th>
                    <th>Plan / Product</th>
                    <th>Scrap Reason &amp; Condition</th>
                    <th class="text-right">Shift A (Kg)</th>
                    <th class="text-right">Shift B (Kg)</th>
                    <th class="text-right">Total (Kg)</th>
                    <th class="text-right">Est. Value (₹)</th>
                    <th class="text-center">Disposition</th>
                    <th class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="12" class="text-center" style="padding:26px !important; color:var(--erp-text-muted);">No scrap yard entries in this date range. Click <b>+ Add Scrap Entry</b> to record scrap.</td></tr>
            <?php else:
                $i = 1;
                foreach ($rows as $r):
                    $mat = strtoupper($r['material_type'] ?? 'GI');
                    $disp = $r['disposition'] ?? 'In Scrap Yard';
                    $dCls = ($disp === 'Sent for Sale') ? 'sold' : (($disp === 'Reworked') ? 'rew' : 'yard');
            ?>
                <tr>
                    <td class="text-center"><?php echo $i++; ?></td>
                    <td style="white-space:nowrap;">
                        <div style="font-weight:800; color:var(--erp-accent-text);"><?php echo htmlspecialchars($r['scrap_no'] ?: ('SCR-' . $r['scrap_id'])); ?></div>
                        <div style="font-size:11px; color:var(--erp-text-muted);"><?php echo !empty($r['entry_date']) ? date('d-m-Y', strtotime($r['entry_date'])) : '-'; ?></div>
                    </td>
                    <td>
                        <div style="font-weight:700;"><?php echo htmlspecialchars($r['mc_name'] ?: 'General / Floor'); ?></div>
                        <div style="font-size:11px; color:var(--erp-text-muted);"><?php echo htmlspecialchars($r['process_stage'] ?: '-'); ?></div>
                    </td>
                    <td style="white-space:nowrap;">
                        <span class="scl-pill <?php echo ($mat === 'SS') ? 'ss' : 'gi'; ?>"><?php echo htmlspecialchars($mat); ?></span>
                        <?php if (!empty($r['grade_name'])): ?>
                            <strong style="margin-left:3px;"><?php echo htmlspecialchars($r['grade_name']); ?></strong>
                        <?php endif; ?>
                        <?php if (!empty($r['wire_dia'])): ?>
                            <div style="font-size:11px; color:var(--erp-text-muted); margin-top:2px;">Dia: <?php echo htmlspecialchars($r['wire_dia']); ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($r['plan_code'])): ?>
                            <div style="font-weight:700; color:var(--erp-cyan);"><?php echo htmlspecialchars($r['plan_code']); ?></div>
                        <?php endif; ?>
                        <div style="font-size:11px; color:var(--erp-text-muted);"><?php echo htmlspecialchars($r['product_name'] ?: ($r['plan_spec'] ?: '—')); ?></div>
                    </td>
                    <td>
                        <div style="font-weight:700;"><?php echo htmlspecialchars($r['scrap_category'] ?: '-'); ?></div>
                        <div style="font-size:10.5px; color:var(--erp-text-muted);"><?php echo htmlspecialchars($r['scrap_condition'] ?: ''); ?><?php echo !empty($r['remarks']) ? (' • ' . htmlspecialchars($r['remarks'])) : ''; ?></div>
                    </td>
                    <td class="text-right" style="white-space:nowrap;">
                        <b><?php echo number_format((float)$r['qty1'], 2); ?></b>
                        <?php if (!empty($r['person1_name']) || !empty($r['person1'])): ?>
                            <div style="font-size:10px; color:var(--erp-text-muted);"><?php echo htmlspecialchars($r['person1_name'] ?: $r['person1']); ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="text-right" style="white-space:nowrap;">
                        <b><?php echo number_format((float)$r['qty2'], 2); ?></b>
                        <?php if (!empty($r['person2_name']) || !empty($r['person2'])): ?>
                            <div style="font-size:10px; color:var(--erp-text-muted);"><?php echo htmlspecialchars($r['person2_name'] ?: $r['person2']); ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="text-right" style="font-weight:800; color:var(--erp-red); white-space:nowrap;"><?php echo number_format((float)$r['total_scrap'], 2); ?> Kg</td>
                    <td class="text-right" style="font-weight:700; color:var(--erp-green); white-space:nowrap;">
                        ₹<?php echo number_format((float)$r['est_value'], 0); ?>
                        <?php if ((float)$r['est_rate'] > 0): ?><div style="font-size:10px; color:var(--erp-text-muted);">@₹<?php echo number_format((float)$r['est_rate'], 0); ?>/Kg</div><?php endif; ?>
                    </td>
                    <td class="text-center"><span class="scl-pill <?php echo $dCls; ?>"><?php echo htmlspecialchars($disp); ?></span></td>
                    <td class="text-center" style="white-space:nowrap;">
                        <a href="<?php echo base_url('index.php/Welcome/home?Production/add_scrap/' . (int)$r['scrap_id']); ?>" class="scl-act edit">✏ Edit</a>
                        <button type="button" class="scl-act del" onclick="deleteScrapRow(<?php echo (int)$r['scrap_id']; ?>, '<?php echo htmlspecialchars(addslashes($r['scrap_no'])); ?>')">🗑</button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="6" class="text-right">TOTAL SCRAP YARD REGISTER:</td>
                    <td class="text-right"><?php echo number_format($shift_a_tot, 2); ?> Kg</td>
                    <td class="text-right"><?php echo number_format($shift_b_tot, 2); ?> Kg</td>
                    <td class="text-right" style="color:var(--erp-red) !important;"><?php echo number_format($yard_kg, 2); ?> Kg</td>
                    <td class="text-right" style="color:var(--erp-green) !important;">₹<?php echo number_format($est_val, 0); ?></td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>

<!-- PANE 2: SHIFT PRODUCTION ENTRY SCRAP -->
<div id="scl_pane_runs" class="scl-pane" style="display:none;">
    <div class="scl-tbl-wrap">
        <table class="scl-tbl">
            <thead>
                <tr>
                    <th class="text-center">#</th>
                    <th>Date &amp; Shift</th>
                    <th>Machine &amp; Plan</th>
                    <th>Product Spec &amp; Material</th>
                    <th>Operator</th>
                    <th class="text-right">Output (Kg)</th>
                    <th class="text-right">Run Scrap (Kg)</th>
                    <th class="text-right">Scrap %</th>
                    <th class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($run_rows)): ?>
                <tr><td colspan="9" class="text-center" style="padding:24px !important; color:var(--erp-text-muted);">No scrap recorded inside shift production entries in this range.</td></tr>
            <?php else: $j = 1; foreach ($run_rows as $rr):
                $outk = (float)$rr['total_qty'];
                $sck  = (float)$rr['scrap_qty'];
                $spct = ($outk + $sck) > 0 ? round(($sck / ($outk + $sck)) * 100, 2) : 0;
            ?>
                <tr>
                    <td class="text-center"><?php echo $j++; ?></td>
                    <td style="white-space:nowrap;"><b><?php echo date('d-m-Y', strtotime($rr['entry_date'])); ?></b> • Shift <?php echo htmlspecialchars($rr['shift']); ?></td>
                    <td><b><?php echo htmlspecialchars($rr['mc_name'] ?: ('M/C #' . $rr['mc_id'])); ?></b><?php echo !empty($rr['plan_code']) ? (' <span style="color:var(--erp-cyan);">(' . htmlspecialchars($rr['plan_code']) . ')</span>') : ''; ?></td>
                    <td><?php echo htmlspecialchars($rr['spec_label']); ?> <small style="color:var(--erp-text-muted);">(<?php echo htmlspecialchars($rr['material_grade']); ?>)</small></td>
                    <td><?php echo htmlspecialchars($rr['op_name'] ?: $rr['operator_id'] ?: '—'); ?></td>
                    <td class="text-right"><?php echo number_format($outk, 2); ?></td>
                    <td class="text-right" style="font-weight:800; color:var(--erp-red);"><?php echo number_format($sck, 2); ?> Kg</td>
                    <td class="text-right" style="font-weight:700; white-space:nowrap;">
                        <?php echo number_format($spct, 2); ?>%
                        <?php if ($spct > 5): ?>
                            <span class="scl-pill yard" style="margin-left:4px;">&#9888; High Scrap</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <a href="<?php echo base_url('index.php/Welcome/home?Production/rope_pro_add/' . (int)$rr['entry_id']); ?>" class="scl-act edit">✏ Edit Run</a>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- PANE 3: MACHINE & REASON ANALYSIS -->
<div id="scl_pane_analysis" class="scl-pane" style="display:none;">
    <div class="row">
        <div class="col-md-6 mb-3">
            <h6 style="font-weight:800; color:var(--erp-accent-text); margin-bottom:8px;">Machine-Wise Total Scrap (Yard + Shift Runs)</h6>
            <div class="scl-tbl-wrap">
                <table class="scl-tbl">
                    <thead><tr><th>Machine</th><th class="text-right">Scrap (Kg)</th><th class="text-right">Share %</th></tr></thead>
                    <tbody>
                    <?php if (empty($by_mc)): ?>
                        <tr><td colspan="3" class="text-center" style="padding:18px;">No data.</td></tr>
                    <?php else: foreach ($by_mc as $mname => $mkg):
                        $mpct = $grand_scrap > 0 ? round(($mkg / $grand_scrap) * 100, 1) : 0;
                    ?>
                        <tr>
                            <td style="font-weight:700;"><?php echo htmlspecialchars($mname); ?></td>
                            <td class="text-right" style="font-weight:800; color:var(--erp-red);"><?php echo number_format($mkg, 2); ?> Kg</td>
                            <td class="text-right"><?php echo $mpct; ?>%</td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <h6 style="font-weight:800; color:var(--erp-accent-text); margin-bottom:8px;">Reason-Wise Scrap Breakdown</h6>
            <div class="scl-tbl-wrap">
                <table class="scl-tbl">
                    <thead><tr><th>Scrap Reason / Category</th><th class="text-right">Scrap (Kg)</th><th class="text-right">Share %</th></tr></thead>
                    <tbody>
                    <?php if (empty($by_reason)): ?>
                        <tr><td colspan="3" class="text-center" style="padding:18px;">No data.</td></tr>
                    <?php else: foreach ($by_reason as $rname => $rkg):
                        $rpct = $yard_kg > 0 ? round(($rkg / $yard_kg) * 100, 1) : 0;
                    ?>
                        <tr>
                            <td style="font-weight:700;"><?php echo htmlspecialchars($rname); ?></td>
                            <td class="text-right" style="font-weight:800; color:var(--erp-amber);"><?php echo number_format($rkg, 2); ?> Kg</td>
                            <td class="text-right"><?php echo $rpct; ?>%</td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function switchSclPane(pane, btn) {
    $('.scl-pane').hide();
    $('#scl_pane_' + pane).show();
    $('.scl-stab').removeClass('active');
    if (btn) $(btn).addClass('active');
}
</script>
