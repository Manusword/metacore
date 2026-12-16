<?php
$rows = isset($designs) && is_array($designs) ? $designs : [];
?>
<div class="pd-tbl-wrap">
    <table class="pd-tbl">
        <thead>
            <tr>
                <th>#</th>
                <th>Code &amp; Stage</th>
                <th>Product / Design Name</th>
                <th>Material &amp; Grade</th>
                <th>Construction &amp; Dia</th>
                <th>Wire / Strand Layer Recipe</th>
                <th>Wires &amp; Wt/m</th>
                <th>Machine &amp; Lay</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($rows)): ?>
            <tr>
                <td colspan="10" style="text-align:center; padding:28px !important; color:var(--erp-muted);">
                    No product designs matched your filters. Click <strong>+ New Product Design</strong> to create one.
                </td>
            </tr>
        <?php else: ?>
            <?php $i = 1; foreach ($rows as $r):
                $s = (int)$r['stage_no'];
                $sCls = $s === 1 ? 's1' : ($s === 2 ? 's2' : 's3');
                $sTxt = $s === 1 ? 'Stage 1' : ($s === 2 ? 'Stage 2' : 'Stage 3');
                $matCls = ($r['material_type'] === 'SS') ? 'ss' : 'gi';
                $isFg   = ($r['is_fg_sellable'] === 'Yes');
                $wtGm   = (float)$r['calc_wt_per_mtr_gm'];
                $layers = $r['layers'] ?? [];
            ?>
            <tr>
                <td style="text-align:center; font-weight:700;"><?= $i++ ?></td>
                <td style="white-space:nowrap;">
                    <div style="font-weight:800; font-size:12.5px;"><?= htmlspecialchars($r['design_code']) ?></div>
                    <div style="margin-top:3px; display:flex; gap:4px; flex-wrap:wrap;">
                        <span class="pd-pill <?= $sCls ?>"><?= $sTxt ?></span>
                        <span class="pd-pill <?= $isFg ? 'fg' : 'semi' ?>"><?= $isFg ? 'FG Sellable' : 'Semi-FG' ?></span>
                    </div>
                </td>
                <td style="min-width:170px;">
                    <div style="font-weight:800;"><?= htmlspecialchars($r['design_name']) ?></div>
                    <?php if (!empty($r['fg_product_name']) && $r['fg_product_name'] !== $r['design_name']): ?>
                        <div style="font-size:11px; color:var(--erp-muted);">FG: <?= htmlspecialchars($r['fg_product_name']) ?></div>
                    <?php endif; ?>
                    <?php if ((int)$r['parent_usage_count'] > 0): ?>
                        <div style="font-size:10.5px; color:#3b82f6; margin-top:2px;">🔗 Used in <?= (int)$r['parent_usage_count'] ?> parent design(s)</div>
                    <?php endif; ?>
                </td>
                <td style="white-space:nowrap;">
                    <span class="pd-pill <?= $matCls ?>"><?= htmlspecialchars($r['material_type']) ?></span>
                    <?php if (!empty($r['grade_name'])): ?>
                        <span class="pd-pill semi"><?= htmlspecialchars($r['grade_name']) ?></span>
                    <?php endif; ?>
                </td>
                <td style="white-space:nowrap;">
                    <strong><?= htmlspecialchars($r['construction'] ?: '—') ?></strong>
                    <div style="font-size:11px; color:var(--erp-muted);"><?= number_format((float)$r['nominal_dia_mm'], 2) ?> mm</div>
                </td>
                <td style="min-width:250px;">
                    <?php foreach ($layers as $ly):
                        $srcBadge = $ly['component_source'] === 'RM' ? 'RM' : ($ly['component_source'] === 'STAGE1' ? 'S1' : 'S2');
                    ?>
                        <span class="pd-recipe-chip">
                            <strong><?= htmlspecialchars($ly['layer_role']) ?>:</strong>
                            <?= (int)$ly['wire_qty'] ?>×
                            [<?= $srcBadge ?>] <?= htmlspecialchars($ly['component_label']) ?>
                        </span>
                    <?php endforeach; ?>
                </td>
                <td style="white-space:nowrap;">
                    <div><strong><?= (int)$r['total_wires'] ?></strong> wires</div>
                    <div style="font-size:11px; color:#10b981; font-weight:700;"><?= number_format($wtGm, 2) ?> gm/m</div>
                    <div style="font-size:10.5px; color:var(--erp-muted);"><?= number_format($wtGm, 2) ?> Kg/km</div>
                </td>
                <td style="min-width:130px;">
                    <div style="font-size:11.5px; font-weight:700;"><?= htmlspecialchars($r['recommended_machine_type'] ?: '—') ?></div>
                    <div style="font-size:11px; color:var(--erp-muted);">
                        <?= htmlspecialchars($r['lay_direction']) ?>
                        <?= (float)$r['lay_length_mm'] > 0 ? ' • Pitch ' . number_format((float)$r['lay_length_mm'], 1) . ' mm' : '' ?>
                    </div>
                </td>
                <td style="text-align:center;">
                    <button type="button"
                            class="pd-pill <?= $r['status'] === 'Active' ? 'active' : 'inact' ?>"
                            style="border:none; cursor:pointer;"
                            onclick="togglePdStatus(<?= (int)$r['id'] ?>)"
                            title="Click to toggle status">
                        <?= htmlspecialchars($r['status']) ?>
                    </button>
                </td>
                <td style="white-space:nowrap;">
                    <div style="display:flex; gap:4px; flex-wrap:wrap;">
                        <a href="<?= site_url('Welcome/home?Productdesign/view/' . (int)$r['id']) ?>" class="pd-act-btn" title="View 3-Stage Tree & Batch Calculator">🌳 Tree</a>
                        <a href="<?= site_url('Welcome/home?Productdesign/add/' . (int)$r['id']) ?>" class="pd-act-btn" title="Edit Design">✏ Edit</a>
                        <a href="<?= base_url('index.php/Productdesign/print_design/' . (int)$r['id']) ?>" target="_blank" class="pd-act-btn" title="Print Engineering Sheet">🖨</a>
                        <button type="button" class="pd-act-btn del" onclick="deletePd(<?= (int)$r['id'] ?>, '<?= htmlspecialchars(addslashes($r['design_code'])) ?>')" title="Delete">🗑</button>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
