<div class="table-responsive">
    <table class="qcl-tbl" id="qc_spec_export_table">
        <thead>
            <tr>
                <th>#</th>
                <th>Spec Code</th>
                <th>Product &amp; Construction</th>
                <th>Mat. / Grade</th>
                <th>Dia &amp; Area</th>
                <th class="text-right">Internal UTS (MPa)</th>
                <th class="text-right">Internal BL (kN / kgf)</th>
                <th>External Customer Standards</th>
                <th class="text-center">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($res2)) { ?>
                <tr>
                    <td colspan="9" class="text-center" style="padding:26px; color:var(--erp-text-muted);">
                        No QC Specification Standards found for the selected filter. Click <b>+ Add Specification Standard</b> above to add one.
                    </td>
                </tr>
            <?php } else {
                $i = 1;
                foreach ($res2 as $r) {
                    $mat    = isset($r['material_type']) ? strtoupper($r['material_type']) : 'GI';
                    $pname  = !empty($r['fg_product_name']) ? $r['fg_product_name'] : $r['product_name'];
                    $uts_min = floatval($r['uts_min']);
                    $uts_max = floatval($r['uts_max']);
                    $bl_min_kn = floatval($r['bl_min_kn']);
                    $bl_max_kn = floatval($r['bl_max_kn']);
                    $bl_min_kgf = floatval($r['bl_min_kgf']);
                    $custs = isset($r['customers']) && is_array($r['customers']) ? $r['customers'] : array();
            ?>
                <tr>
                    <td style="color:var(--erp-text-muted); font-weight:700;"><?php echo $i++; ?></td>
                    <td style="white-space:nowrap;">
                        <strong style="color:var(--erp-text-strong);"><?php echo htmlspecialchars($r['spec_code'] ?: ('SPEC-' . $r['id'])); ?></strong>
                        <div style="font-size:10.5px; color:var(--erp-text-muted); margin-top:2px;"><?php echo htmlspecialchars($r['ref_standard'] ?: 'Internal Std'); ?></div>
                        <?php if (isset($r['status']) && $r['status'] !== 'Active') { ?>
                            <span class="qcl-b off">Inactive</span>
                        <?php } ?>
                    </td>
                    <td>
                        <strong style="color:var(--erp-text-strong);"><?php echo htmlspecialchars($pname); ?></strong>
                        <div style="font-size:11px; color:var(--erp-text-muted);">
                            <?php echo htmlspecialchars($r['construction'] ?: '-'); ?> &bull; <?php echo intval($r['wire_count']); ?> wires
                            &bull; Lay <?php echo number_format(floatval($r['lay_length_min']), 0) . '–' . number_format(floatval($r['lay_length_max']), 0); ?>mm (<?php echo htmlspecialchars($r['lay_direction']); ?>)
                        </div>
                    </td>
                    <td style="white-space:nowrap;">
                        <span class="qcl-b <?php echo ($mat === 'SS') ? 'ss' : 'gi'; ?>"><?php echo $mat; ?></span>
                        <div style="font-size:11.5px; font-weight:800; color:var(--erp-text-strong); margin-top:2px;"><?php echo htmlspecialchars($r['grade_name'] ?: '-'); ?></div>
                    </td>
                    <td style="white-space:nowrap;">
                        <strong style="color:var(--erp-text-strong);"><?php echo number_format(floatval($r['size']), 2); ?> mm</strong>
                        <div style="font-size:10.5px; color:var(--erp-text-muted);">
                            <?php echo number_format(floatval($r['min_size']), 3); ?>–<?php echo number_format(floatval($r['max_size']), 3); ?> &bull; A=<?php echo number_format(floatval($r['metallic_area']), 3); ?>mm&sup2;
                        </div>
                    </td>
                    <td class="text-right" style="white-space:nowrap;">
                        <strong style="color:var(--erp-cyan);"><?php echo number_format($uts_min, 0); ?><?php echo ($uts_max > 0) ? '–' . number_format($uts_max, 0) : '+'; ?></strong>
                        <div style="font-size:10.5px; color:var(--erp-text-muted);">MPa (Internal)</div>
                    </td>
                    <td class="text-right" style="white-space:nowrap;">
                        <strong style="color:var(--erp-accent-text);"><?php echo number_format($bl_min_kn, 2); ?><?php echo ($bl_max_kn > 0) ? '–' . number_format($bl_max_kn, 2) : '+'; ?> kN</strong>
                        <div style="font-size:10.5px; color:var(--erp-green); font-weight:700;"><?php echo number_format($bl_min_kgf, 0); ?>+ kgf</div>
                    </td>
                    <td style="min-width:210px;">
                        <?php if (empty($custs)) { ?>
                            <span class="qcl-b int">Internal Only</span>
                        <?php } else { ?>
                            <div class="d-flex flex-column" style="gap:4px;">
                                <?php foreach ($custs as $cs) { ?>
                                    <div style="display:flex; align-items:center; justify-content:space-between; gap:6px; background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:6px; padding:3px 7px; font-size:11px;">
                                        <span style="font-weight:800; color:var(--erp-accent-text);"><?php echo htmlspecialchars($cs['customer_name'] ?: ('Cust #' . $cs['customer_id'])); ?></span>
                                        <span style="color:var(--erp-text-strong); font-weight:700; white-space:nowrap;">
                                            <?php echo number_format(floatval($cs['bl_min_kn']), 2); ?> kN
                                            <small style="color:var(--erp-text-muted);">(<?php echo number_format(floatval($cs['uts_min']), 0); ?> MPa)</small>
                                        </span>
                                    </div>
                                <?php } ?>
                            </div>
                        <?php } ?>
                    </td>
                    <td class="text-center" style="white-space:nowrap;">
                        <button type="button" class="qcl-act" title="Compare Internal & Customers" onclick="viewQcSpec(<?php echo intval($r['id']); ?>)">View</button>
                        <button type="button" class="qcl-act" title="Edit / Add Customers" onclick="qclGo('Qc/spec1_add/<?php echo intval($r['id']); ?>')">Edit</button>
                        <button type="button" class="qcl-act del" title="Delete Spec" onclick="deleteQcSpec(<?php echo intval($r['id']); ?>, '<?php echo htmlspecialchars(addslashes($r['spec_code'] ?: ('#' . $r['id']))); ?>')">Del</button>
                    </td>
                </tr>
            <?php } } ?>
        </tbody>
    </table>
</div>
