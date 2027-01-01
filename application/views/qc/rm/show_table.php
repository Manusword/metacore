<!-- KPI Summary -->
<div class="rmrep-kpis">
    <div class="rmrep-kpi" style="border-left:4px solid #475569;">
        <div class="k">Inspected RM Batches</div>
        <div class="v"><?php echo intval($summary['batches']); ?></div>
        <div class="s">Total incoming RM lots</div>
    </div>
    <div class="rmrep-kpi" style="border-left:4px solid #16a34a;">
        <div class="k">Passed &rarr; Store</div>
        <div class="v" style="color:#16a34a;"><?php echo number_format(floatval($summary['pass_qty']), 2); ?> Kg</div>
        <div class="s">Clean QC accepted</div>
    </div>
    <div class="rmrep-kpi" style="border-left:4px solid #d97706;">
        <div class="k">Deviation &rarr; Store (Watch)</div>
        <div class="v" style="color:#d97706;"><?php echo number_format(floatval($summary['dev_qty']), 2); ?> Kg</div>
        <div class="s"><?php echo intval($summary['dev_coils']); ?> Coil(s) active on deviation</div>
    </div>
    <div class="rmrep-kpi" style="border-left:4px solid #dc2626;">
        <div class="k">Rejected (Held Out of Store)</div>
        <div class="v" style="color:#dc2626;"><?php echo number_format(floatval($summary['rej_qty']), 2); ?> Kg</div>
        <div class="s"><?php echo intval($summary['rej_coils']); ?> Coil(s) for Supplier Return</div>
    </div>
    <div class="rmrep-kpi" style="border-left:4px solid #e37209;">
        <div class="k">Net Posted to Store</div>
        <div class="v" style="color:#e37209;"><?php echo number_format(floatval($summary['store_qty']), 2); ?> Kg</div>
        <div class="s">Pass + Deviation live in Store</div>
    </div>
    <?php $inc_rm_cnt = intval($summary['incomplete_batches'] ?? 0); ?>
    <div class="rmrep-kpi" style="border-left:4px solid <?php echo $inc_rm_cnt > 0 ? '#d97706' : '#16a34a'; ?>;">
        <div class="k">Data Completeness</div>
        <div class="v" style="color:<?php echo $inc_rm_cnt > 0 ? '#d97706' : '#16a34a'; ?>;"><?php echo $inc_rm_cnt > 0 ? ($inc_rm_cnt . ' Incomplete') : '100% Complete'; ?></div>
        <div class="s"><?php echo $inc_rm_cnt > 0 ? 'Missing TC No / Chem / BL' : 'All TC & coil readings entered'; ?></div>
    </div>
</div>

<?php if (empty($batches)): ?>
    <div style="text-align:center;padding:38px 20px;background:var(--erp-surface,#fff);border:1px solid var(--erp-border,#e2e8f0);border-radius:12px;">
        <div style="font-size:15px;font-weight:800;color:var(--erp-text-strong,#0f172a);">No Incoming RM QC records found</div>
        <div style="font-size:12px;color:var(--erp-text-muted,#64748b);margin:6px 0 14px;">Inspect a pending RM Purchase Invoice to release material into Store Stock.</div>
        <button type="button" class="rmrep-btn rmrep-btn-primary" onclick="showPage('Qc/rm_qc_add')">+ Start Incoming RM QC</button>
    </div>
<?php else: ?>
    <?php foreach ($batches as $b):
        $ov = $b['overall_status'];
        $bcls = ($ov === 'Pass') ? 'rmrep-b-pass' : (($ov === 'Deviation') ? 'rmrep-b-dev' : (($ov === 'Reject') ? 'rmrep-b-rej' : 'rmrep-b-part'));
        $cs = $b['chem_status'];
        $ccls = ($cs === 'Pass') ? 'rmrep-b-pass' : (($cs === 'Deviation') ? 'rmrep-b-dev' : 'rmrep-b-rej');
        $insp_dt = (!empty($b['inspection_date']) && $b['inspection_date'] !== '0000-00-00') ? date('d M Y', strtotime($b['inspection_date'])) : '-';
        $inv_dt  = (!empty($b['invoice_date']) && $b['invoice_date'] !== '0000-00-00') ? date('d M Y', strtotime($b['invoice_date'])) : '';
        $is_inc  = !empty($b['is_incomplete']);
        $miss_tc = !empty($b['missing_tc']);
        $miss_ht = !empty($b['missing_heat']);
        $miss_in = !empty($b['missing_inspector']);
        $miss_ch = !empty($b['missing_chem']);
        $miss_ch_f = !empty($b['missing_chem_fields']) ? implode('/', $b['missing_chem_fields']) : '';
        $m_bl_c  = intval($b['coils_missing_bl'] ?? 0);
        $m_dia_c = intval($b['coils_missing_dia'] ?? 0);
        $m_zn_c  = intval($b['coils_missing_zinc'] ?? 0);
        $m_tr_c  = intval($b['coils_missing_torsion'] ?? 0);
    ?>
    <div class="rmrep-batch <?php echo $is_inc ? 'rmrep-batch-inc' : ''; ?>">
        <div class="rmrep-batch-hd">
            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
                <span style="font-size:14px;font-weight:900;color:var(--erp-text-strong,#0f172a);"><?php echo htmlspecialchars($b['rm_qc_no']); ?></span>
                <span class="rmrep-badge <?php echo $bcls; ?>"><?php echo htmlspecialchars($ov); ?></span>
                <span class="rmrep-badge <?php echo $miss_ch ? 'rmrep-b-warn' : $ccls; ?>">TC Chem: <?php echo $miss_ch ? ('Incomplete (' . htmlspecialchars($miss_ch_f) . ')') : htmlspecialchars($cs); ?></span>
                <span class="rmrep-badge rmrep-b-neu"><?php echo htmlspecialchars($b['material_type'] . ($b['grade_name'] ? ' • ' . $b['grade_name'] : '')); ?></span>
                <span style="font-size:13px;font-weight:800;color:#e37209;"><?php echo htmlspecialchars($b['product_name']); ?></span>
                <?php if ($miss_tc): ?><span class="rmrep-badge rmrep-b-miss" title="Supplier Mill Test Certificate number is missing">&#9888; TC No Missing</span><?php endif; ?>
                <?php if ($miss_ht): ?><span class="rmrep-badge rmrep-b-miss" title="Heat / Lot number is missing">&#9888; Heat No Missing</span><?php endif; ?>
                <?php if ($miss_ch): ?><span class="rmrep-badge rmrep-b-warn" title="Observed TC chemical composition values missing">&#9888; Chem Missing (<?php echo htmlspecialchars($miss_ch_f); ?>)</span><?php endif; ?>
                <?php if ($miss_in): ?><span class="rmrep-badge rmrep-b-warn" title="QC Inspector name was left blank">&#9888; Inspector Missing</span><?php endif; ?>
                <?php if ($m_bl_c > 0): ?><span class="rmrep-badge rmrep-b-miss" title="Coils saved without Breaking Load / UTS readings">&#9888; <?php echo $m_bl_c; ?> Coil(s) BL/UTS Pending</span><?php endif; ?>
                <?php if ($m_dia_c > 0): ?><span class="rmrep-badge rmrep-b-miss">&#9888; <?php echo $m_dia_c; ?> Coil(s) Dia Missing</span><?php endif; ?>
                <?php if ($m_zn_c > 0): ?><span class="rmrep-badge rmrep-b-warn">&#9888; <?php echo $m_zn_c; ?> Coil(s) Zinc Pending</span><?php endif; ?>
            </div>
            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
                <span style="font-size:12px;font-weight:700;color:var(--erp-text-muted,#475569);">
                    Store Posted: <strong style="color:#16a34a;"><?php echo number_format(floatval($b['posted_store_qty']), 2); ?> Kg</strong> / <?php echo number_format(floatval($b['invoiced_qty']), 2); ?> Kg
                </span>
                <span class="rmrep-badge rmrep-b-pass">Pass: <?php echo number_format(floatval($b['pass_qty']), 2); ?> Kg</span>
                <span class="rmrep-badge rmrep-b-dev">Dev: <?php echo number_format(floatval($b['deviation_qty']), 2); ?> Kg</span>
                <span class="rmrep-badge rmrep-b-rej">Fail: <?php echo number_format(floatval($b['reject_qty']), 2); ?> Kg</span>
                <button type="button" class="rmrep-btn" style="padding:4px 9px;" onclick="showPage('Store/raw_material_stock')" title="Open Connected RM Store Stock">📦 Store Stock</button>
                <a target="_blank" class="rmrep-btn" style="padding:4px 9px;text-decoration:none;" href="<?php echo base_url('index.php/Welcome/home?Traceability/index&q=' . rawurlencode((string)($b['heat_no'] ?: $b['rm_qc_no']))); ?>" title="Trace Heat Lot Forward to Spools & Dispatch">🔗 Trace Heat</a>
                <button type="button" class="rmrep-btn" style="padding:4px 10px;" onclick="showPage('Qc/rm_qc_add/<?php echo intval($b['id']); ?>')">Edit</button>
                <button type="button" class="rmrep-btn rmrep-btn-danger" style="padding:4px 10px;" onclick="deleteRmQcBatch(<?php echo intval($b['id']); ?>,'<?php echo htmlspecialchars($b['rm_qc_no'], ENT_QUOTES); ?>')">Delete</button>
            </div>
        </div>

        <!-- Batch Meta + Chemical TC Strip -->
        <div style="padding:9px 16px;border-bottom:1px solid var(--erp-border,#e2e8f0);font-size:12px;display:flex;flex-wrap:wrap;gap:14px;align-items:center;color:var(--erp-text-muted,#475569);">
            <span><strong>Supplier:</strong> <?php echo htmlspecialchars($b['supplier_name']); ?></span>
            <span><strong>Invoice:</strong> <?php echo htmlspecialchars($b['invoice_no']); ?><?php echo $inv_dt ? ' (' . $inv_dt . ')' : ''; ?></span>
            <span><strong>Inspected:</strong> <?php echo $insp_dt; ?> <?php if (!empty($b['inspector_name'])): ?>by <strong><?php echo htmlspecialchars($b['inspector_name']); ?></strong><?php else: ?><span class="rmrep-badge rmrep-b-warn">&#9888; No Inspector</span><?php endif; ?></span>
            <span><strong>TC No:</strong> <?php if (!empty($b['tc_no'])): ?><?php echo htmlspecialchars($b['tc_no']); ?><?php else: ?><span class="rmrep-badge rmrep-b-miss">&#9888; Missing</span><?php endif; ?></span>
            <span><strong>Heat No:</strong> <?php if (!empty($b['heat_no'])): ?><?php echo htmlspecialchars($b['heat_no']); ?><?php else: ?><span class="rmrep-badge rmrep-b-miss">&#9888; Missing</span><?php endif; ?></span>
            <span><strong>Chemical Obs:</strong>
                C: <?php echo ($b['c_obs'] !== null && $b['c_obs'] !== '') ? $b['c_obs'] . '%' : '<span class="rmrep-badge rmrep-b-warn">Missing</span>'; ?> &bull;
                Mn: <?php echo ($b['mn_obs'] !== null && $b['mn_obs'] !== '') ? $b['mn_obs'] . '%' : '<span class="rmrep-badge rmrep-b-warn">Missing</span>'; ?> &bull;
                Si: <?php echo ($b['si_obs'] !== null && $b['si_obs'] !== '') ? $b['si_obs'] . '%' : '<span class="rmrep-badge rmrep-b-warn">Missing</span>'; ?> &bull;
                P: <?php echo ($b['p_obs'] !== null && $b['p_obs'] !== '') ? $b['p_obs'] . '%' : '-'; ?> &bull;
                S: <?php echo ($b['s_obs'] !== null && $b['s_obs'] !== '') ? $b['s_obs'] . '%' : '-'; ?>
                <?php if ($b['material_type'] === 'SS'): ?>
                    &bull; Cr: <?php echo ($b['cr_obs'] !== null && $b['cr_obs'] !== '') ? $b['cr_obs'] . '%' : '<span class="rmrep-badge rmrep-b-warn">Missing</span>'; ?>
                    &bull; Ni: <?php echo ($b['ni_obs'] !== null && $b['ni_obs'] !== '') ? $b['ni_obs'] . '%' : '<span class="rmrep-badge rmrep-b-warn">Missing</span>'; ?>
                <?php endif; ?>
            </span>
        </div>

        <!-- Coil-wise table -->
        <div style="overflow-x:auto;">
            <table class="rmrep-tbl">
                <thead>
                    <tr>
                        <th>Coil No.</th>
                        <th>Heat No.</th>
                        <th>Wt (Kg)</th>
                        <th>Dia (mm)</th>
                        <th>BL (kgf)</th>
                        <th>UTS (kgf/mm² / MPa)</th>
                        <th>Torsion</th>
                        <th>%RA</th>
                        <th>Zinc (g/m²)</th>
                        <th>Bend</th>
                        <th>Surface / Wrap</th>
                        <th>QC Decision</th>
                        <th>Remarks / Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($b['coils'] as $c):
                        $dc = $c['qc_decision'];
                        $dcls = ($dc === 'Pass') ? 'rmrep-b-pass' : (($dc === 'Deviation') ? 'rmrep-b-dev' : 'rmrep-b-rej');
                    ?>
                    <tr>
                        <td style="font-weight:800;"><?php echo htmlspecialchars($c['coil_no']); ?></td>
                        <td><?php echo !empty($c['heat_no']) ? htmlspecialchars($c['heat_no']) : (!empty($b['heat_no']) ? htmlspecialchars($b['heat_no']) : '<span class="rmrep-badge rmrep-b-warn">&#9888; No Heat</span>'); ?></td>
                        <td style="font-weight:700;"><?php echo number_format(floatval($c['coil_weight']), 2); ?></td>
                        <td><?php echo floatval($c['obs_dia']) > 0 ? number_format(floatval($c['obs_dia']), 3) : '<span class="rmrep-badge rmrep-b-miss">&#9888; Dia Missing</span>'; ?></td>
                        <td><?php echo floatval($c['breaking_load_kgf']) > 0 ? number_format(floatval($c['breaking_load_kgf']), 2) : '<span class="rmrep-badge rmrep-b-miss">&#9888; BL Missing</span>'; ?></td>
                        <td><?php echo floatval($c['uts_kgf_mm2']) > 0 ? (number_format(floatval($c['uts_kgf_mm2']), 1) . ' / ' . number_format(floatval($c['uts_mpa']), 0)) : '<span class="rmrep-badge rmrep-b-miss">&#9888; UTS Missing</span>'; ?></td>
                        <td><?php echo intval($c['torsion_turns']) > 0 ? intval($c['torsion_turns']) : '<span class="rmrep-badge rmrep-b-warn">&#9888; Pending</span>'; ?></td>
                        <td><?php echo floatval($c['ra_per']) > 0 ? number_format(floatval($c['ra_per']), 1) . '%' : '-'; ?></td>
                        <td><?php echo floatval($c['zinc_coating']) > 0 ? number_format(floatval($c['zinc_coating']), 1) : ($b['material_type'] === 'SS' ? 'N/A' : '<span class="rmrep-badge rmrep-b-warn">&#9888; Zn Pending</span>'); ?></td>
                        <td><?php echo intval($c['bend_test']) > 0 ? intval($c['bend_test']) : '-'; ?></td>
                        <td><?php echo htmlspecialchars($c['surface']); ?><?php echo ($c['wrap_test'] && $c['wrap_test'] !== 'N/A') ? ' (' . htmlspecialchars($c['wrap_test']) . ')' : ''; ?></td>
                        <td>
                            <span class="rmrep-badge <?php echo $dcls; ?>"><?php echo htmlspecialchars($dc); ?></span>
                            <?php if ($dc === 'Reject' && intval($c['was_deviation']) === 1): ?>
                                <div style="font-size:10px;color:#b45309;font-weight:700;margin-top:2px;">Was Deviation</div>
                            <?php endif; ?>
                            <?php if ($dc === 'Reject' && $c['return_status'] === 'Returned'): ?>
                                <div style="font-size:10px;color:#15803d;font-weight:700;margin-top:2px;">Returned ✓</div>
                                <?php if (!empty($c['settlement_status']) && $c['settlement_status'] !== 'Pending'): ?>
                                    <div style="font-size:9.5px;color:#2563eb;font-weight:700;"><?php echo htmlspecialchars($c['settlement_status']); ?></div>
                                <?php else: ?>
                                    <div style="font-size:9.5px;color:#dc2626;font-weight:700;">Settlement Pending</div>
                                <?php endif; ?>
                            <?php elseif ($dc === 'Reject' && $c['return_status'] === 'In Transit'): ?>
                                <div style="font-size:10px;color:#d97706;font-weight:700;margin-top:2px;">In Transit</div>
                            <?php elseif ($dc === 'Reject'): ?>
                                <div style="font-size:10px;color:#dc2626;font-weight:700;margin-top:2px;">At Factory (Return Pending)</div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                                <span style="font-size:11.5px;color:var(--erp-text-muted,#475569);">
                                    <?php echo htmlspecialchars($dc === 'Reject' ? ($c['reject_reason'] ?: $c['remarks']) : $c['remarks']); ?>
                                </span>
                                <?php if ($dc === 'Deviation'): ?>
                                    <button type="button" class="rmrep-btn rmrep-btn-danger" style="padding:3px 9px;font-size:11px;white-space:nowrap;"
                                        onclick="failDeviationCoil(<?php echo intval($c['id']); ?>,'<?php echo htmlspecialchars($c['coil_no'], ENT_QUOTES); ?>',<?php echo floatval($c['coil_weight']); ?>)">
                                        Mark Failed / Reject
                                    </button>
                                <?php elseif ($dc === 'Reject' && $c['return_status'] !== 'Returned'): ?>
                                    <button type="button" class="rmrep-btn" style="padding:3px 9px;font-size:11px;white-space:nowrap;"
                                        onclick="showPage('Qc/rm_reject_list')">
                                        Return &rarr;
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>
