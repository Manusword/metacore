<?php
$sum = isset($summary) ? $summary : array('batch_count'=>0,'total_coils'=>0,'pass'=>0,'deviation'=>0,'fail'=>0,'int_fail'=>0,'ext_fail'=>0,'pass_pct'=>0,'total_wt'=>0);
$coils = isset($coils) ? $coils : array();
$batches = isset($batches) ? $batches : array();
?>
<!-- 6 Live KPIs -->
<div class="qcr-kpis">
    <div class="qcr-kpi">
        <div class="kl">Batches Inspected</div>
        <div class="kv"><?php echo intval($sum['batch_count']); ?></div>
        <div class="ks">Production runs tested</div>
    </div>
    <div class="qcr-kpi acc">
        <div class="kl">Total Spools Tested</div>
        <div class="kv"><?php echo intval($sum['total_coils']); ?></div>
        <div class="ks">Wt: <?php echo number_format(floatval($sum['total_wt']), 1); ?> Kg</div>
    </div>
    <div class="qcr-kpi green">
        <div class="kl">Pass Spools</div>
        <div class="kv" style="color:var(--erp-green);"><?php echo intval($sum['pass']); ?></div>
        <div class="ks">Pass Rate: <?php echo number_format(floatval($sum['pass_pct']), 1); ?>%</div>
    </div>
    <div class="qcr-kpi amber">
        <div class="kl">Deviation Spools</div>
        <div class="kv" style="color:var(--erp-amber);"><?php echo intval($sum['deviation']); ?></div>
        <div class="ks">Approved / customer dev.</div>
    </div>
    <div class="qcr-kpi red">
        <div class="kl">Fail / Hold Spools</div>
        <div class="kv" style="color:var(--erp-red);"><?php echo intval($sum['fail']); ?></div>
        <div class="ks">Rejected / Rework</div>
    </div>
    <div class="qcr-kpi red">
        <div class="kl">Spec Deviations</div>
        <div class="kv"><?php echo intval($sum['int_fail']); ?> / <?php echo intval($sum['ext_fail']); ?></div>
        <div class="ks">Internal Fail / External Fail</div>
    </div>
</div>
<?php
$inc_b_cnt = intval($sum['incomplete_batches'] ?? 0);
$inc_s_cnt = intval($sum['incomplete_spools'] ?? 0);
if ($inc_b_cnt > 0 || $inc_s_cnt > 0):
?>
<div style="margin-bottom:14px; padding:10px 14px; border-radius:10px; border:1px solid rgba(217,119,6,0.45); border-left:4px solid #d97706; background:var(--erp-amber-soft, rgba(245,158,11,0.12)); color:var(--erp-text-strong); font-size:12px; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px;">
    <div>
        <strong style="color:var(--erp-amber, #d97706);">&#9888; Incomplete QC Readings Detected:</strong>
        <b><?php echo $inc_b_cnt; ?></b> Batch(es) / <b><?php echo $inc_s_cnt; ?></b> Spool(s) have missing Inspector, Breaking Load (TTM), Lay Length, or Length (m). Click <b>Edit Spools</b> to complete partial inspections.
    </div>
    <span class="qcr-b dev"><?php echo $inc_s_cnt; ?> Spool(s) Pending Full Data</span>
</div>
<?php endif; ?>

<div class="qcr-card">
    <div class="qcr-tabs">
        <button type="button" class="qcr-tab active" id="qcr_t_batches" onclick="switchQcRepTab('batches')">Batch / Production Run Summary (<?php echo count($batches); ?>)</button>
        <button type="button" class="qcr-tab" id="qcr_t_spools" onclick="switchQcRepTab('spools')">Spool / Coil-Wise Report (<?php echo count($coils); ?>) &mdash; Internal vs External Compare</button>
    </div>

    <!-- TAB 1 (DEFAULT): BATCH / PRODUCTION RUN SUMMARY -->
    <div id="qcr_pane_batches" class="table-responsive">
        <table class="qcr-tbl" id="qc_batch_export_tbl">
            <thead>
                <tr>
                    <th>#</th>
                    <th>QC Batch &amp; Date</th>
                    <th>Machine &amp; Plan</th>
                    <th>Product &amp; Grade</th>
                    <th>Plan Customers</th>
                    <th class="text-right">Spools</th>
                    <th class="text-right">Pass / Dev / Fail</th>
                    <th class="text-right">Avg BL (kN)</th>
                    <th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($batches)) { ?>
                    <tr><td colspan="9" class="text-center" style="padding:22px; color:var(--erp-text-muted);">No QC batches found.</td></tr>
                <?php } else {
                    $bi = 1;
                    foreach ($batches as $b) {
                        $cnames = array();
                        foreach ($b['plan_customers'] as $pc) $cnames[] = $pc['customer_name'];
                        $b_inc = !empty($b['is_incomplete']);
                ?>
                    <tr<?php if ($b_inc) echo ' style="border-left:3px solid #d97706;"'; ?>>
                        <td><?php echo $bi++; ?></td>
                        <td>
                            <strong style="color:var(--erp-text-strong);"><?php echo htmlspecialchars($b['qc_batch_no']); ?></strong>
                            <div style="font-size:10.5px; color:var(--erp-text-muted);"><?php echo date('d M Y', strtotime($b['entry_date'])); ?> &bull; Shift <?php echo htmlspecialchars($b['shift']); ?></div>
                            <div style="margin-top:3px; display:flex; flex-wrap:wrap; gap:4px; align-items:center;">
                                <?php if (!empty($b['inspector_name'])): ?>
                                    <span style="font-size:10px; color:var(--erp-text-muted);">Insp: <b><?php echo htmlspecialchars($b['inspector_name']); ?></b></span>
                                <?php else: ?>
                                    <span class="qcr-b dev" title="QC Inspector name is missing">&#9888; Inspector Missing</span>
                                <?php endif; ?>
                                <?php if (intval($b['missing_bl_cnt'] ?? 0) > 0): ?>
                                    <span class="qcr-b fail" title="Spools missing TTM Breaking Load">&#9888; BL Missing (<?php echo intval($b['missing_bl_cnt']); ?>)</span>
                                <?php endif; ?>
                                <?php if (intval($b['missing_lay_cnt'] ?? 0) > 0): ?>
                                    <span class="qcr-b dev" title="Spools missing Lay Length">&#9888; Lay Missing (<?php echo intval($b['missing_lay_cnt']); ?>)</span>
                                <?php endif; ?>
                                <?php if (intval($b['missing_len_cnt'] ?? 0) > 0): ?>
                                    <span class="qcr-b dev" title="Spools missing Length in meters">&#9888; Len Missing (<?php echo intval($b['missing_len_cnt']); ?>)</span>
                                <?php endif; ?>
                                <?php if (intval($b['missing_dia_cnt'] ?? 0) > 0): ?>
                                    <span class="qcr-b fail" title="Spools missing Observed Diameter">&#9888; Dia Missing (<?php echo intval($b['missing_dia_cnt']); ?>)</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($b['mc_name']); ?></strong>
                            <?php if (!empty($b['plan_code'])) echo '<div style="font-size:10.5px; color:var(--erp-text-muted);">Plan: ' . htmlspecialchars($b['plan_code']) . ' (Run #' . intval($b['prod_entry_id']) . ')</div>'; ?>
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($b['product_name']); ?></strong>
                            <div style="font-size:10.5px; color:var(--erp-text-muted);"><?php echo htmlspecialchars($b['construction']); ?> &bull; Grade: <?php echo htmlspecialchars($b['grade_name']); ?></div>
                        </td>
                        <td>
                            <?php echo !empty($cnames) ? '<span class="qcr-b acc">' . htmlspecialchars(implode(', ', $cnames)) . '</span>' : '<span class="qcr-b na">Internal</span>'; ?>
                        </td>
                        <td class="text-right"><strong><?php echo intval($b['total']); ?></strong> <span style="font-size:10.5px; color:var(--erp-text-muted);">(<?php echo number_format(floatval($b['wt']), 1); ?> Kg)</span></td>
                        <td class="text-right" style="white-space:nowrap;">
                            <span class="qcr-b pass"><?php echo intval($b['pass']); ?> P</span>
                            <span class="qcr-b dev"><?php echo intval($b['dev']); ?> D</span>
                            <span class="qcr-b fail"><?php echo intval($b['fail']); ?> F</span>
                        </td>
                        <td class="text-right" style="font-weight:800;">
                            <?php if (floatval($b['avg_bl_kn']) > 0): ?>
                                <?php echo number_format(floatval($b['avg_bl_kn']), 3); ?> kN
                            <?php else: ?>
                                <span class="qcr-b fail">&#9888; BL Pending</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center" style="white-space:nowrap;">
                            <a target="_blank" class="qcr-act" style="text-decoration:none; background:var(--erp-accent-soft); border-color:rgba(227,114,9,0.45); color:var(--erp-accent-text) !important;" href="<?php echo base_url() . 'index.php/Welcome/print_qc_stickers/' . intval($b['id']); ?>" title="Print 2x1 inch QR Stickers for all spools in this batch">Print Stickers (QR)</a>
                            <a target="_blank" class="qcr-act" style="text-decoration:none; border-color:rgba(99,102,241,0.45); color:#6366f1 !important;" href="<?php echo base_url('index.php/Welcome/home?Traceability/index&q=' . rawurlencode((string)$b['qc_batch_no'])); ?>" title="Trace Batch -> RM Heat & Customer Dispatch">🔗 Trace</a>
                            <button type="button" class="qcr-act" onclick="showPage('Dispatch/dispatch_list')" title="Open Connected Dispatch Register">🧾 Dispatch</button>
                            <?php if (intval($b['fail']) > 0): ?>
                            <button type="button" class="qcr-act" style="border-color:rgba(239,68,68,0.45); color:#dc2626 !important;" onclick="showPage('Redbin/index')" title="Open Connected Red Bin Rejection Analysis">🗑 Red Bin</button>
                            <?php endif; ?>
                            <button type="button" class="qcr-act" onclick="qcrGo('Qc/long_test_add/<?php echo intval($b['id']); ?>')">Edit Spools</button>
                            <button type="button" class="qcr-act del" onclick="deleteQcBatch(<?php echo intval($b['id']); ?>, '<?php echo htmlspecialchars(addslashes($b['qc_batch_no'])); ?>')">Del</button>
                        </td>
                    </tr>
                <?php } } ?>
            </tbody>
        </table>
    </div>

    <!-- TAB 2: SPOOL / COIL-WISE SPEC COMPARISON TABLE -->
    <div id="qcr_pane_spools" class="table-responsive" style="display:none;">
        <table class="qcr-tbl" id="qc_spool_export_tbl">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Batch / Date / M/C</th>
                    <th>Spool / Wt / Len / Joints</th>
                    <th>Product / Grade / Plan</th>
                    <th>Obs. Dia &amp; Lay</th>
                    <th class="text-right">Obs. BL &amp; UTS</th>
                    <th>Internal Spec Compare</th>
                    <th>External Customer(s) Compare (from Plan)</th>
                    <th class="text-center">QC Decision</th>
                    <th class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($coils)) { ?>
                    <tr><td colspan="10" class="text-center" style="padding:26px; color:var(--erp-text-muted);">No spool QC test records found for selected filters. Click <b>+ New QC Inspection</b> above to start testing a production run.</td></tr>
                <?php } else {
                    $i = 1;
                    foreach ($coils as $c) {
                        $dec = $c['qc_decision'] ?: 'Pass';
                        $d_cls = ($dec === 'Pass') ? 'pass' : (($dec === 'Deviation') ? 'dev' : 'fail');
                        $int_sp = isset($c['int_spec']) ? $c['int_spec'] : null;
                        $int_ev = isset($c['int_eval']) ? $c['int_eval'] : array('status'=>'N/A','reasons'=>array());
                        $ext_list = isset($c['ext_comparisons']) ? $c['ext_comparisons'] : array();
                ?>
                    <tr<?php if (!empty($c['is_incomplete'])) echo ' style="border-left:3px solid #d97706;"'; ?>>
                        <td style="color:var(--erp-text-muted); font-weight:700;"><?php echo $i++; ?></td>
                        <td style="white-space:nowrap;">
                            <strong style="color:var(--erp-text-strong);"><?php echo htmlspecialchars($c['qc_batch_no']); ?></strong>
                            <div style="font-size:10.5px; color:var(--erp-text-muted);">
                                <?php echo date('d M Y', strtotime($c['entry_date'])); ?> (S-<?php echo htmlspecialchars($c['shift']); ?>) &bull; <?php echo htmlspecialchars($c['mc_name']); ?>
                            </div>
                            <div style="margin-top:2px;">
                                <?php if (!empty($c['inspector_name'])): ?>
                                    <span style="font-size:10px; color:var(--erp-text-muted);">Insp: <?php echo htmlspecialchars($c['inspector_name']); ?></span>
                                <?php else: ?>
                                    <span class="qcr-b dev">&#9888; Inspector Missing</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td style="white-space:nowrap;">
                            <strong style="color:var(--erp-accent-text);"><?php echo htmlspecialchars($c['coil_no']); ?></strong>
                            <div style="font-size:10.5px; color:var(--erp-text-muted); display:flex; flex-wrap:wrap; gap:4px; align-items:center; margin-top:2px;">
                                <?php if (floatval($c['coil_weight']) > 0): ?>
                                    <span><?php echo number_format(floatval($c['coil_weight']), 1); ?> Kg</span>
                                <?php else: ?>
                                    <span class="qcr-b fail">&#9888; Wt 0</span>
                                <?php endif; ?>
                                <?php if (floatval(isset($c['length_mtr']) ? $c['length_mtr'] : 0) > 0): ?>
                                    <span>&bull; <?php echo number_format(floatval($c['length_mtr']), 0); ?> m</span>
                                <?php else: ?>
                                    <span class="qcr-b dev">&#9888; Len Missing</span>
                                <?php endif; ?>
                                <span>&bull; Jnt: <b><?php echo intval(isset($c['no_of_joints']) ? $c['no_of_joints'] : 0); ?></b></span>
                            </div>
                        </td>
                        <td>
                            <strong style="color:var(--erp-text-strong);"><?php echo htmlspecialchars($c['product_name']); ?></strong>
                            <div style="font-size:10.5px; color:var(--erp-text-muted);">
                                <?php echo htmlspecialchars($c['construction'] ?: '-'); ?> &bull; Grade: <b><?php echo htmlspecialchars($c['grade_name'] ?: '-'); ?></b>
                                <?php if (!empty($c['plan_code'])) echo ' &bull; Plan: <b>' . htmlspecialchars($c['plan_code']) . '</b>'; ?>
                            </div>
                        </td>
                        <td style="white-space:nowrap;">
                            <?php if (floatval($c['finish_size']) > 0): ?>
                                <strong><?php echo number_format(floatval($c['finish_size']), 3); ?> mm</strong>
                            <?php else: ?>
                                <span class="qcr-b fail">&#9888; Dia Missing</span>
                            <?php endif; ?>
                            <div style="font-size:10.5px; color:var(--erp-text-muted); margin-top:2px;">
                                <?php if (floatval($c['lay_length']) > 0): ?>
                                    Lay: <?php echo number_format(floatval($c['lay_length']), 1); ?> mm
                                <?php else: ?>
                                    <span class="qcr-b dev">&#9888; Lay Missing</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="text-right" style="white-space:nowrap;">
                            <?php if (floatval($c['breaking_load_kn']) > 0 || floatval($c['breaking_load']) > 0): ?>
                                <strong style="color:var(--erp-text-strong);"><?php echo number_format(floatval($c['breaking_load_kn']), 3); ?> kN</strong>
                                <div style="font-size:10.5px; color:var(--erp-text-muted);">
                                    <?php echo number_format(floatval($c['breaking_load']), 1); ?> kgf &bull; <b><?php echo number_format(floatval($c['uts']), 0); ?> MPa</b>
                                </div>
                            <?php else: ?>
                                <span class="qcr-b fail">&#9888; BL / TTM Missing</span>
                            <?php endif; ?>
                        </td>
                        <td style="min-width:160px;">
                            <?php if (!empty($int_sp)) {
                                $int_bcls = ($int_ev['status'] === 'Pass') ? 'pass' : (($int_ev['status'] === 'Pending') ? 'dev' : 'fail');
                            ?>
                                <div class="cmp-pill">
                                    <span>&ge;<?php echo number_format(floatval($int_sp['bl_min_kn']), 2); ?> kN | <?php echo number_format(floatval($int_sp['min_size']), 2) . '–' . number_format(floatval($int_sp['max_size']), 2); ?></span>
                                    <span class="qcr-b <?php echo $int_bcls; ?>"><?php echo strtoupper($int_ev['status']); ?></span>
                                </div>
                                <?php if (!empty($int_ev['reasons'])) { ?>
                                    <div style="font-size:10px; color:<?php echo ($int_ev['status'] === 'Pending') ? 'var(--erp-amber)' : 'var(--erp-red)'; ?>; font-weight:700;"><?php echo htmlspecialchars(implode(', ', $int_ev['reasons'])); ?></div>
                                <?php } ?>
                            <?php } else { ?>
                                <span class="qcr-b na">No Internal Spec</span>
                            <?php } ?>
                        </td>
                        <td style="min-width:205px;">
                            <?php if (empty($ext_list)) { ?>
                                <span class="qcr-b na">Internal / Stock Run</span>
                            <?php } else { foreach ($ext_list as $ec) {
                                $es = $ec['spec'];
                                $ev = $ec['eval'];
                                $st = $ev['status'];
                                $bcls = ($st === 'Pass') ? 'pass' : (($st === 'Fail') ? 'fail' : (($st === 'Pending') ? 'dev' : 'na'));
                            ?>
                                <div class="cmp-pill">
                                    <div>
                                        <strong style="color:var(--erp-accent-text);"><?php echo htmlspecialchars($ec['customer_name']); ?></strong>
                                        <?php if (!empty($es)) { ?>
                                            <span style="color:var(--erp-text-muted);">(&ge;<?php echo number_format(floatval($es['bl_min_kn']), 2); ?> kN)</span>
                                        <?php } ?>
                                    </div>
                                    <span class="qcr-b <?php echo $bcls; ?>"><?php echo ($st === 'N/A') ? 'NO SPEC' : strtoupper($st); ?></span>
                                </div>
                                <?php if (!empty($ev['reasons'])) { ?>
                                    <div style="font-size:10px; color:<?php echo ($st === 'Pending') ? 'var(--erp-amber)' : 'var(--erp-red)'; ?>; font-weight:700; margin-bottom:2px;"><?php echo htmlspecialchars($ec['customer_name'] . ': ' . implode(', ', $ev['reasons'])); ?></div>
                                <?php } ?>
                            <?php } } ?>
                        </td>
                        <td class="text-center">
                            <span class="qcr-b <?php echo $d_cls; ?>"><?php echo strtoupper($dec); ?></span>
                            <?php if (!empty($c['nc_reason'])) { ?>
                                <div style="font-size:10px; color:var(--erp-text-muted); max-width:120px; margin:2px auto 0;"><?php echo htmlspecialchars($c['nc_reason']); ?></div>
                            <?php } ?>
                        </td>
                        <td class="text-center" style="white-space:nowrap;">
                            <a target="_blank" class="qcr-act" style="text-decoration:none;" href="<?php echo base_url() . 'index.php/Welcome/print_qc_stickers/' . intval($c['qc_log_test_id']); ?>" title="Print QR Sticker">&#127991; QR</a>
                            <button type="button" class="qcr-act" onclick="qcrGo('Qc/track_finish_rod_form/<?php echo urlencode((string)$c['coil_no']); ?>')" title="Trace Lot & Spool End-to-End">&#128269; Trace</button>
                            <button type="button" class="qcr-act" onclick="qcrGo('Qc/long_test_add/<?php echo intval($c['qc_log_test_id']); ?>')">Edit</button>
                            <button type="button" class="qcr-act del" onclick="deleteQcCoil(<?php echo intval($c['id']); ?>, '<?php echo htmlspecialchars(addslashes($c['coil_no'])); ?>')">Del</button>
                        </td>
                    </tr>
                <?php } } ?>
            </tbody>
        </table>
    </div>
</div>
