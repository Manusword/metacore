<?php
$d = $design ?? [];
$items = $d['items'] ?? [];
$rmBreakdown = $rm_breakdown ?? [];
$subStages = $sub_stages ?? [];
$wtGm = (float)($d['calc_wt_per_mtr_gm'] ?? 0);
$scrapPct = (float)($d['scrap_allowance_pct'] ?? 2.0);
$s = (int)($d['stage_no'] ?? 1);

$renderTreeM = function($node, $depth = 0) use (&$renderTreeM) {
    $st = (int)($node['stage_no'] ?? 1);
    $stClr = $st === 1 ? '#10b981' : ($st === 2 ? '#3b82f6' : '#8b5cf6');
    $padL = $depth > 0 ? 'margin-left:16px; padding-left:12px; border-left:2px dashed var(--erp-border);' : '';
    echo '<div style="border:1px solid var(--erp-border); border-radius:8px; padding:8px 10px; margin-bottom:7px; background:var(--erp-surface-2); ' . ($depth === 0 ? 'border-color:#e37209;' : '') . '">';
    echo '<div style="display:flex; flex-wrap:wrap; align-items:center; gap:6px; font-size:12px;">';
    echo '<span style="padding:2px 7px; border-radius:5px; font-size:10px; font-weight:800; background:rgba(148,163,184,0.16); color:' . $stClr . '; border:1px solid ' . $stClr . ';">Stage ' . $st . '</span>';
    if (!empty($node['layer_role'])) {
        echo '<span style="padding:2px 6px; border-radius:5px; font-size:10px; font-weight:700; background:var(--erp-surface-3); color:var(--erp-text-muted);">' . htmlspecialchars($node['layer_role']) . ' × ' . (int)$node['qty'] . '</span>';
    }
    echo '<strong style="color:var(--erp-text-strong);">' . htmlspecialchars($node['design_code'] . ' — ' . $node['design_name']) . '</strong>';
    echo '<span style="margin-left:auto; font-size:11px; color:var(--erp-text-muted);">' . htmlspecialchars($node['construction']) . ' • ' . number_format((float)$node['nominal_dia_mm'], 2) . ' mm • ' . (int)$node['total_wires'] . 'w • ' . number_format((float)$node['wt_per_mtr_gm'], 2) . ' g/m</span>';
    echo '</div>';
    if (!empty($node['children'])) {
        echo '<div style="margin-top:7px; ' . $padL . '">';
        foreach ($node['children'] as $ch) {
            if (($ch['type'] ?? '') === 'RM') {
                echo '<div style="display:flex; flex-wrap:wrap; align-items:center; gap:6px; padding:5px 8px; margin-bottom:4px; border-radius:6px; background:var(--erp-surface); border:1px solid var(--erp-border); font-size:11.5px;">';
                echo '<span style="padding:1px 6px; border-radius:4px; font-size:10px; font-weight:800; background:rgba(245,158,11,0.16); color:#d97706;">RM Wire</span>';
                echo '<span style="font-size:10.5px; color:var(--erp-text-muted); font-weight:700;">' . htmlspecialchars($ch['layer_role']) . '</span>';
                echo '<strong style="color:var(--erp-text-strong);">' . (int)$ch['qty'] . ' × ' . htmlspecialchars($ch['label']) . '</strong>';
                echo '<span style="margin-left:auto; font-size:11px; color:var(--erp-text-muted);">Dia ' . number_format((float)$ch['wire_dia_mm'], 2) . ' mm • ' . htmlspecialchars($ch['lay_dir']) . ' (×' . number_format((float)$ch['lay_factor'], 3) . ') • ' . number_format((float)$ch['wt_per_mtr_gm'], 2) . ' g/m</span>';
                echo '</div>';
            } else {
                $renderTreeM($ch, $depth + 1);
            }
        }
        echo '</div>';
    }
    echo '</div>';
};
?>
<div style="color:var(--erp-text); font-size:12px;">
    <!-- Top Spec Summary Grid -->
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(140px, 1fr)); gap:8px; margin-bottom:12px;">
        <div style="background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:8px; padding:8px 10px;">
            <div style="font-size:10px; text-transform:uppercase; color:var(--erp-text-muted); font-weight:700;">Design Code</div>
            <div style="font-size:13.5px; font-weight:800; color:var(--erp-accent-text);"><?= htmlspecialchars($d['design_code']) ?> (Stage <?= $s ?>)</div>
        </div>
        <div style="background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:8px; padding:8px 10px;">
            <div style="font-size:10px; text-transform:uppercase; color:var(--erp-text-muted); font-weight:700;">Construction &amp; Dia</div>
            <div style="font-size:13.5px; font-weight:800; color:var(--erp-text-strong);"><?= htmlspecialchars($d['construction']) ?> • <?= number_format((float)$d['nominal_dia_mm'], 2) ?> mm</div>
        </div>
        <div style="background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:8px; padding:8px 10px;">
            <div style="font-size:10px; text-transform:uppercase; color:var(--erp-text-muted); font-weight:700;">Material &amp; Grade</div>
            <div style="font-size:13.5px; font-weight:800; color:var(--erp-cyan);"><?= htmlspecialchars($d['material_type'] . ' ' . ($d['grade_name'] ?: '')) ?></div>
        </div>
        <div style="background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:8px; padding:8px 10px;">
            <div style="font-size:10px; text-transform:uppercase; color:var(--erp-text-muted); font-weight:700;">Wires &amp; Net Wt</div>
            <div style="font-size:13.5px; font-weight:800; color:var(--erp-green);"><?= (int)$d['total_wires'] ?>w • <?= number_format($wtGm, 2) ?> g/m</div>
        </div>
        <div style="background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:8px; padding:8px 10px;">
            <div style="font-size:10px; text-transform:uppercase; color:var(--erp-text-muted); font-weight:700;">Machine &amp; Lay</div>
            <div style="font-size:11.5px; font-weight:700; color:var(--erp-text-strong);"><?= htmlspecialchars($d['recommended_machine_type'] ?: '-') ?></div>
            <div style="font-size:10.5px; color:var(--erp-text-muted);"><?= htmlspecialchars($d['lay_direction']) ?><?= (float)$d['lay_length_mm'] > 0 ? ' • Pitch ' . number_format((float)$d['lay_length_mm'], 1) . ' mm' : '' ?></div>
        </div>
    </div>

    <!-- 3-Stage Hierarchy Tree -->
    <div style="font-size:11.5px; font-weight:800; text-transform:uppercase; color:var(--erp-accent-text); margin-bottom:6px;">
        1. 3-Stage Wire Construction Tree
    </div>
    <?php $renderTreeM($tree, 0); ?>

    <?php if (!empty($subStages)): ?>
    <div style="font-size:11.5px; font-weight:800; text-transform:uppercase; color:var(--erp-cyan); margin:12px 0 6px;">
        2. Intermediate Sub-Stage Strands (Stage 1 / Stage 2)
    </div>
    <div class="table-responsive">
        <table style="width:100%; border-collapse:collapse; font-size:11.5px;">
            <thead>
                <tr style="background:var(--erp-thead-bg);">
                    <th style="padding:6px 7px; border:1px solid var(--erp-border);">Stage</th>
                    <th style="padding:6px 7px; border:1px solid var(--erp-border);">Sub-Design</th>
                    <th style="padding:6px 7px; border:1px solid var(--erp-border);">Machine</th>
                    <th style="padding:6px 7px; border:1px solid var(--erp-border); text-align:center;">Qty / Unit</th>
                    <th style="padding:6px 7px; border:1px solid var(--erp-border); text-align:right;">Kg / 1000m</th>
                    <th style="padding:6px 7px; border:1px solid var(--erp-border); text-align:right;">WIP Semi-FG Stock</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($subStages as $ss): ?>
                <tr>
                    <td style="padding:5px 7px; border:1px solid var(--erp-border); font-weight:700;">Stage <?= (int)$ss['stage_no'] ?></td>
                    <td style="padding:5px 7px; border:1px solid var(--erp-border); font-weight:700;"><?= htmlspecialchars($ss['design_code'] . ' — ' . $ss['design_name']) ?></td>
                    <td style="padding:5px 7px; border:1px solid var(--erp-border);"><?= htmlspecialchars($ss['machine_type'] ?: '-') ?></td>
                    <td style="padding:5px 7px; border:1px solid var(--erp-border); text-align:center; font-weight:700;"><?= (int)$ss['qty_per_unit'] ?></td>
                    <td style="padding:5px 7px; border:1px solid var(--erp-border); text-align:right;"><?= number_format((float)$ss['wt_per_mtr_gm'], 2) ?> Kg</td>
                    <td style="padding:5px 7px; border:1px solid var(--erp-border); text-align:right; font-weight:700; color:var(--erp-cyan);"><?= number_format((float)($ss['wip_stock'] ?? 0), 2) ?> Kg</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <!-- Exploded Base RM Single Wires -->
    <div style="font-size:11.5px; font-weight:800; text-transform:uppercase; color:var(--erp-green); margin:12px 0 6px;">
        <?= !empty($subStages) ? '3.' : '2.' ?> Exploded Base RM Single Wires (Per 1,000 m • +<?= number_format($scrapPct, 1) ?>% Scrap)
    </div>
    <div class="table-responsive">
        <table style="width:100%; border-collapse:collapse; font-size:11.5px;">
            <thead>
                <tr style="background:var(--erp-thead-bg);">
                    <th style="padding:6px 7px; border:1px solid var(--erp-border);">Base RM Wire</th>
                    <th style="padding:6px 7px; border:1px solid var(--erp-border); text-align:center;">Dia (mm)</th>
                    <th style="padding:6px 7px; border:1px solid var(--erp-border); text-align:center;">Wires</th>
                    <th style="padding:6px 7px; border:1px solid var(--erp-border); text-align:right;">BOM Share</th>
                    <th style="padding:6px 7px; border:1px solid var(--erp-border); text-align:right;">Gross Kg / 1000m</th>
                    <th style="padding:6px 7px; border:1px solid var(--erp-border); text-align:right;">Store / WIP Stock</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rmBreakdown as $rm):
                    $grKg = (float)$rm['kg_per_1000m'] * (1 + $scrapPct / 100);
                ?>
                <tr>
                    <td style="padding:5px 7px; border:1px solid var(--erp-border); font-weight:800;"><?= htmlspecialchars($rm['rm_name']) ?></td>
                    <td style="padding:5px 7px; border:1px solid var(--erp-border); text-align:center;"><?= number_format((float)$rm['wire_dia_mm'], 2) ?></td>
                    <td style="padding:5px 7px; border:1px solid var(--erp-border); text-align:center; font-weight:700;"><?= (int)$rm['total_wire_count'] ?></td>
                    <td style="padding:5px 7px; border:1px solid var(--erp-border); text-align:right;"><?= number_format((float)$rm['pct_share'], 1) ?>%</td>
                    <td style="padding:5px 7px; border:1px solid var(--erp-border); text-align:right; font-weight:800; color:var(--erp-accent-text);"><?= number_format($grKg, 2) ?> Kg</td>
                    <td style="padding:5px 7px; border:1px solid var(--erp-border); text-align:right; font-weight:700; color:var(--erp-green);">
                        Store: <?= number_format((float)$rm['store_stock'], 1) ?> | WIP: <?= number_format((float)$rm['wip_stock'], 1) ?> Kg
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div style="display:flex; flex-wrap:wrap; justify-content:flex-end; gap:8px; margin-top:14px; padding-top:10px; border-top:1px solid var(--erp-border);">
        <a href="<?= base_url('index.php/Productdesign/print_design/' . (int)$d['id']) ?>" target="_blank" style="padding:6px 12px; border-radius:6px; background:#0284c7; color:#fff !important; font-weight:700; text-decoration:none; font-size:12px;">🖨 Print Spec Sheet</a>
        <a href="<?= site_url('Welcome/home?Productdesign/add/' . (int)$d['id']) ?>" target="_blank" style="padding:6px 12px; border-radius:6px; background:#e37209; color:#fff !important; font-weight:700; text-decoration:none; font-size:12px;">✏ Edit Design</a>
        <a href="<?= site_url('Welcome/home?Productdesign/view/' . (int)$d['id']) ?>" target="_blank" style="padding:6px 12px; border-radius:6px; background:#15803d; color:#fff !important; font-weight:700; text-decoration:none; font-size:12px;">🧮 Full Batch Calculator</a>
    </div>
</div>
