<?php
$d = $design ?? [];
$items = $d['items'] ?? [];
$usedIn = $d['used_in'] ?? [];
$rmBreakdown = $rm_breakdown ?? [];
$subStages = $sub_stages ?? [];
$wtGm = (float)($d['calc_wt_per_mtr_gm'] ?? 0);
$scrapPct = (float)($d['scrap_allowance_pct'] ?? 2.0);
$s = (int)($d['stage_no'] ?? 1);
$sCls = $s === 1 ? 's1' : ($s === 2 ? 's2' : 's3');

$renderTree = function($node, $depth = 0) use (&$renderTree) {
    $isRoot = ($depth === 0);
    $st = (int)($node['stage_no'] ?? 1);
    $stCls = $st === 1 ? 's1' : ($st === 2 ? 's2' : 's3');
    echo '<div class="pd-tree-node ' . ($isRoot ? 'root' : '') . '">';
    echo '<div class="pd-tree-hdr">';
    echo '<span class="pd-pill ' . $stCls . '">Stage ' . $st . '</span>';
    if (!empty($node['layer_role'])) {
        echo '<span class="pd-pill semi">' . htmlspecialchars($node['layer_role']) . ' × ' . (int)$node['qty'] . '</span>';
    }
    echo '<strong>' . htmlspecialchars($node['design_code'] . ' — ' . $node['design_name']) . '</strong>';
    echo '<span class="pd-tree-meta">' . htmlspecialchars($node['construction']) . ' • ' . number_format((float)$node['nominal_dia_mm'], 2) . ' mm • ' . (int)$node['total_wires'] . ' wires • ' . number_format((float)$node['wt_per_mtr_gm'], 2) . ' gm/m</span>';
    echo '</div>';

    if (!empty($node['children'])) {
        echo '<div class="pd-tree-children">';
        foreach ($node['children'] as $ch) {
            if (($ch['type'] ?? '') === 'RM') {
                echo '<div class="pd-tree-leaf">';
                echo '<span class="pd-pill rm">RM Single Wire</span>';
                echo '<span class="pd-pill semi">' . htmlspecialchars($ch['layer_role']) . '</span>';
                echo '<strong>' . (int)$ch['qty'] . ' × ' . htmlspecialchars($ch['label']) . '</strong>';
                echo '<span class="pd-tree-meta">Dia ' . number_format((float)$ch['wire_dia_mm'], 2) . ' mm • Lay ' . htmlspecialchars($ch['lay_dir']) . ' (×' . number_format((float)$ch['lay_factor'], 3) . ') • ' . number_format((float)$ch['wt_per_mtr_gm'], 2) . ' gm/m</span>';
                echo '</div>';
            } else {
                $renderTree($ch, $depth + 1);
            }
        }
        echo '</div>';
    }
    echo '</div>';
};
?>

<style>
.pd-view-page { padding: 4px 2px 28px; color: var(--erp-text); }
.pd-hero {
    background: var(--erp-card-bg);
    border: 1px solid var(--erp-border);
    border-radius: 14px;
    padding: 16px 20px;
    margin-bottom: 14px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}
.pd-hero h3 { margin: 0; font-size: 19px; font-weight: 800; color: var(--erp-text); }
.pd-hero .sub { font-size: 12.5px; color: var(--erp-muted); margin-top: 3px; }
.pd-btn {
    border: 1px solid var(--erp-border);
    background: var(--erp-input-bg, var(--erp-bg));
    color: var(--erp-text);
    border-radius: 9px;
    padding: 7px 14px;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    text-decoration: none;
}
.pd-btn:hover { border-color: var(--erp-accent, #e37209); color: var(--erp-accent, #e37209); }
.pd-btn.primary { background: var(--erp-accent, #e37209); border-color: var(--erp-accent, #e37209); color: #fff; }

.pd-card {
    background: var(--erp-card-bg);
    border: 1px solid var(--erp-border);
    border-radius: 14px;
    padding: 16px 18px;
    margin-bottom: 14px;
}
.pd-sec-title {
    font-size: 13px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: var(--erp-text);
    margin-bottom: 12px;
    padding-bottom: 8px;
    border-bottom: 1px dashed var(--erp-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}
.pd-spec-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
    gap: 10px;
}
.pd-spec-box {
    background: var(--erp-input-bg, var(--erp-bg));
    border: 1px solid var(--erp-border);
    border-radius: 10px;
    padding: 10px 13px;
}
.pd-spec-box .l { font-size: 10.5px; font-weight: 700; text-transform: uppercase; color: var(--erp-muted); }
.pd-spec-box .v { font-size: 14.5px; font-weight: 800; color: var(--erp-text); margin-top: 2px; }

.pd-pill {
    display: inline-flex;
    align-items: center;
    padding: 2px 8px;
    border-radius: 6px;
    font-size: 10.5px;
    font-weight: 800;
    white-space: nowrap;
}
.pd-pill.s1   { background: rgba(16, 185, 129, 0.16); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.35); }
.pd-pill.s2   { background: rgba(59, 130, 246, 0.16); color: #3b82f6; border: 1px solid rgba(59, 130, 246, 0.35); }
.pd-pill.s3   { background: rgba(139, 92, 246, 0.16); color: #8b5cf6; border: 1px solid rgba(139, 92, 246, 0.35); }
.pd-pill.rm   { background: rgba(245, 158, 11, 0.16); color: #d97706; border: 1px solid rgba(245, 158, 11, 0.35); }
.pd-pill.semi { background: rgba(148, 163, 184, 0.15); color: var(--erp-muted); border: 1px solid var(--erp-border); }

/* Visual 3-Stage Tree */
.pd-tree-node {
    border: 1px solid var(--erp-border);
    border-radius: 10px;
    background: var(--erp-input-bg, var(--erp-bg));
    padding: 10px 12px;
    margin-bottom: 8px;
}
.pd-tree-node.root {
    border: 2px solid var(--erp-accent, #e37209);
    background: rgba(227, 114, 9, 0.05);
}
.pd-tree-hdr {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 7px;
    font-size: 13px;
}
.pd-tree-meta {
    font-size: 11.5px;
    color: var(--erp-muted);
    margin-left: auto;
}
.pd-tree-children {
    margin-top: 9px;
    margin-left: 18px;
    padding-left: 14px;
    border-left: 2px dashed var(--erp-border);
}
.pd-tree-leaf {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 7px;
    padding: 7px 10px;
    margin-bottom: 6px;
    border-radius: 8px;
    background: var(--erp-card-bg);
    border: 1px solid var(--erp-border);
    font-size: 12px;
}

/* Tables */
.pd-tbl { width: 100%; border-collapse: collapse; font-size: 12px; color: var(--erp-text); }
.pd-tbl th {
    background: var(--erp-table-head, var(--erp-input-bg)) !important;
    color: var(--erp-text) !important;
    border: 1px solid var(--erp-border) !important;
    padding: 8px 7px;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
}
.pd-tbl td {
    border: 1px solid var(--erp-border) !important;
    padding: 7px;
    vertical-align: middle;
}
.pd-calc-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: end;
    background: var(--erp-input-bg, var(--erp-bg));
    border: 1px solid var(--erp-border);
    border-radius: 10px;
    padding: 12px 14px;
    margin-bottom: 12px;
}
.pd-calc-bar label {
    display: block;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    color: var(--erp-muted);
    margin-bottom: 4px;
}
.pd-calc-bar .form-control {
    height: 36px;
    font-size: 13px;
    font-weight: 700;
    background: var(--erp-card-bg) !important;
    color: var(--erp-text) !important;
    border: 1px solid var(--erp-border) !important;
    border-radius: 8px;
    width: 170px;
}
</style>

<div class="main-content pd-view-page">
    <div class="pd-hero">
        <div>
            <h3>
                <span class="pd-pill <?= $sCls ?>" style="vertical-align:middle; margin-right:6px;">Stage <?= $s ?></span>
                <?= htmlspecialchars($d['design_code'] . ' — ' . $d['design_name']) ?>
            </h3>
            <div class="sub">
                <?= htmlspecialchars($d['stage_label']) ?> •
                <?= htmlspecialchars($d['material_type'] . ' ' . $d['grade_name']) ?> •
                Construction: <strong><?= htmlspecialchars($d['construction']) ?></strong> (<?= number_format((float)$d['nominal_dia_mm'], 2) ?> mm)
            </div>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="<?= site_url('Welcome/home?Productdesign/add/' . (int)$d['id']) ?>" class="pd-btn primary">✏ Edit Design</a>
            <a href="<?= base_url('index.php/Productdesign/print_design/' . (int)$d['id']) ?>" target="_blank" class="pd-btn">🖨 Print Spec Sheet</a>
            <a href="<?= site_url('Welcome/home?Productdesign/list_all') ?>" class="pd-btn">← Back to List</a>
        </div>
    </div>

    <!-- Specification Summary -->
    <div class="pd-card">
        <div class="pd-sec-title"><span>1. Engineering Specification</span><span><?= htmlspecialchars($d['revision_no']) ?> • Status: <strong><?= htmlspecialchars($d['status']) ?></strong></span></div>
        <div class="pd-spec-grid">
            <div class="pd-spec-box"><div class="l">Usage / Linked FG</div><div class="v"><?= $d['is_fg_sellable'] === 'Yes' ? htmlspecialchars($d['fg_product_name'] ?: 'Sellable FG') : 'Intermediate Semi-FG' ?></div></div>
            <div class="pd-spec-box"><div class="l">Material &amp; Grade</div><div class="v"><?= htmlspecialchars($d['material_type'] . ' — ' . ($d['grade_name'] ?: 'Standard')) ?></div></div>
            <div class="pd-spec-box"><div class="l">Construction &amp; Dia</div><div class="v"><?= htmlspecialchars($d['construction']) ?> • <?= number_format((float)$d['nominal_dia_mm'], 2) ?> mm</div></div>
            <div class="pd-spec-box"><div class="l">Total Wires</div><div class="v"><?= (int)$d['total_wires'] ?> Wires</div></div>
            <div class="pd-spec-box"><div class="l">Net Theoretical Weight</div><div class="v" style="color:#10b981;"><?= number_format($wtGm, 2) ?> gm/m (<?= number_format($wtGm, 2) ?> Kg/km)</div></div>
            <div class="pd-spec-box"><div class="l">Lay Direction &amp; Pitch</div><div class="v"><?= htmlspecialchars($d['lay_direction']) ?><?= (float)$d['lay_length_mm'] > 0 ? ' • ' . number_format((float)$d['lay_length_mm'], 1) . ' mm' : '' ?></div></div>
            <div class="pd-spec-box"><div class="l">Machine Type</div><div class="v" style="font-size:12.5px;"><?= htmlspecialchars($d['recommended_machine_type'] ?: '—') ?></div></div>
            <div class="pd-spec-box"><div class="l">Scrap Allowance</div><div class="v"><?= number_format($scrapPct, 2) ?>%</div></div>
        </div>
        <?php if (!empty($d['remarks'])): ?>
            <div style="margin-top:10px; font-size:12px; color:var(--erp-muted);"><strong>Notes:</strong> <?= htmlspecialchars($d['remarks']) ?></div>
        <?php endif; ?>
        <?php if (!empty($usedIn)): ?>
            <div style="margin-top:10px; font-size:12px;">
                <strong>Used Inside Parent Design(s):</strong>
                <?php foreach ($usedIn as $u): ?>
                    <a href="<?= site_url('Welcome/home?Productdesign/view/' . (int)$u['id']) ?>" class="pd-pill s<?= (int)$u['stage_no'] ?>" style="text-decoration:none; margin-left:4px;">
                        <?= htmlspecialchars($u['design_code'] . ' — ' . $u['design_name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- 3-Stage Visual Construction Tree -->
    <div class="pd-card">
        <div class="pd-sec-title"><span>2. Multi-Stage Construction Tree (Full Wire Hierarchy)</span></div>
        <?php $renderTree($tree, 0); ?>
    </div>

    <!-- Interactive Batch Production & RM Explosion Calculator -->
    <div class="pd-card">
        <div class="pd-sec-title">
            <span>3. Recursive Base RM Wire Explosion &amp; Batch Production Calculator</span>
            <span style="font-size:11.5px; color:var(--erp-muted); text-transform:none;">Enter Target Order Kg or Length to compute exact RM &amp; Stage-1/Stage-2 material required</span>
        </div>

        <div class="pd-calc-bar">
            <div>
                <label>Target Order Weight (Kg)</label>
                <input type="number" step="1" min="0" class="form-control" id="calcTargetKg" value="1000" oninput="calcFromKg()">
            </div>
            <div>
                <label>Target Length (Meters)</label>
                <input type="number" step="10" min="0" class="form-control" id="calcTargetMtr" value="<?= $wtGm > 0 ? round(1000000 / $wtGm, 1) : 0 ?>" oninput="calcFromMtr()">
            </div>
            <div>
                <label>Scrap Allowance (%)</label>
                <input type="number" step="0.5" min="0" max="20" class="form-control" id="calcScrapPct" value="<?= number_format($scrapPct, 2, '.', '') ?>" style="width:110px;" oninput="recomputeBatch()">
            </div>
            <div style="margin-left:auto; text-align:right;">
                <div style="font-size:11px; color:var(--erp-muted); font-weight:700; text-transform:uppercase;">Gross RM Required (incl. Scrap)</div>
                <div style="font-size:20px; font-weight:800; color:var(--erp-accent, #e37209);" id="calcGrossTotal">0.00 Kg</div>
            </div>
        </div>

        <?php if (!empty($subStages)): ?>
        <div style="margin-bottom:14px;">
            <div style="font-size:12px; font-weight:800; margin-bottom:6px; color:#3b82f6;">Intermediate Sub-Stage Production Needed (Stage 1 / Stage 2):</div>
            <div style="overflow-x:auto;">
                <table class="pd-tbl">
                    <thead>
                        <tr>
                            <th>Stage</th>
                            <th>Sub-Design</th>
                            <th>Construction &amp; Dia</th>
                            <th>Machine</th>
                            <th style="text-align:center;">Strands / Unit</th>
                            <th style="text-align:right;">Wt (gm/m)</th>
                            <th style="text-align:right;">Required Sub-Strand (Kg)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($subStages as $ss): ?>
                        <tr>
                            <td style="text-align:center;"><span class="pd-pill s<?= (int)$ss['stage_no'] ?>">Stage <?= (int)$ss['stage_no'] ?></span></td>
                            <td>
                                <a href="<?= site_url('Welcome/home?Productdesign/view/' . (int)$ss['design_id']) ?>" style="font-weight:800; color:var(--erp-accent, #e37209);">
                                    <?= htmlspecialchars($ss['design_code'] . ' — ' . $ss['design_name']) ?>
                                </a>
                            </td>
                            <td><?= htmlspecialchars($ss['construction']) ?> (<?= number_format((float)$ss['nominal_dia_mm'], 2) ?> mm)</td>
                            <td><?= htmlspecialchars($ss['machine_type'] ?: '—') ?></td>
                            <td style="text-align:center; font-weight:800;"><?= (int)$ss['qty_per_unit'] ?></td>
                            <td style="text-align:right;"><?= number_format((float)$ss['wt_per_mtr_gm'], 2) ?></td>
                            <td style="text-align:right; font-weight:800; color:#3b82f6;" class="sub-req-kg" data-wt="<?= (float)$ss['wt_per_mtr_gm'] ?>">0.00 Kg</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <div style="font-size:12px; font-weight:800; margin-bottom:6px; color:#10b981;">Exploded Base Single Wire (RM) Requirement:</div>
        <div style="overflow-x:auto;">
            <table class="pd-tbl">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Base RM Single Wire</th>
                        <th style="text-align:center;">Dia (mm)</th>
                        <th style="text-align:center;">Total Wire Count</th>
                        <th style="text-align:right;">Wt / m (gm)</th>
                        <th style="text-align:right;">BOM Share (%)</th>
                        <th style="text-align:right;">Net Req (Kg)</th>
                        <th style="text-align:right;">Gross Req incl. Scrap (Kg)</th>
                        <th style="text-align:right;">Store Stock (Kg)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $ri = 1; foreach ($rmBreakdown as $rm): ?>
                    <tr>
                        <td style="text-align:center;"><?= $ri++ ?></td>
                        <td style="font-weight:800;"><?= htmlspecialchars($rm['rm_name']) ?></td>
                        <td style="text-align:center;"><?= number_format((float)$rm['wire_dia_mm'], 2) ?></td>
                        <td style="text-align:center; font-weight:800;"><?= (int)$rm['total_wire_count'] ?></td>
                        <td style="text-align:right;"><?= number_format((float)$rm['wt_per_mtr_gm'], 2) ?></td>
                        <td style="text-align:right;"><?= number_format((float)$rm['pct_share'], 2) ?>%</td>
                        <td style="text-align:right; font-weight:700;" class="rm-net-kg" data-wt="<?= (float)$rm['wt_per_mtr_gm'] ?>">0.00 Kg</td>
                        <td style="text-align:right; font-weight:800; color:var(--erp-accent, #e37209);" class="rm-gross-kg" data-wt="<?= (float)$rm['wt_per_mtr_gm'] ?>">0.00 Kg</td>
                        <td style="text-align:right; font-weight:700;"><?= number_format((float)$rm['store_stock'], 2) ?> Kg</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
const DESIGN_WT_GM = <?= json_encode($wtGm) ?>;

function calcFromKg() {
    const kg = parseFloat($('#calcTargetKg').val()) || 0;
    if (DESIGN_WT_GM > 0) {
        $('#calcTargetMtr').val(((kg * 1000) / DESIGN_WT_GM).toFixed(1));
    }
    recomputeBatch();
}

function calcFromMtr() {
    const mtr = parseFloat($('#calcTargetMtr').val()) || 0;
    $('#calcTargetKg').val(((mtr * DESIGN_WT_GM) / 1000).toFixed(2));
    recomputeBatch();
}

function recomputeBatch() {
    const mtr   = parseFloat($('#calcTargetMtr').val()) || 0;
    const scrap = parseFloat($('#calcScrapPct').val()) || 0;
    const mult  = 1 + (scrap / 100);
    let grossSum = 0;

    $('.rm-net-kg').each(function() {
        const wt = parseFloat($(this).data('wt')) || 0;
        const netKg = (wt * mtr) / 1000;
        $(this).text(netKg.toFixed(2) + ' Kg');
    });
    $('.rm-gross-kg').each(function() {
        const wt = parseFloat($(this).data('wt')) || 0;
        const grKg = ((wt * mtr) / 1000) * mult;
        grossSum += grKg;
        $(this).text(grKg.toFixed(2) + ' Kg');
    });
    $('.sub-req-kg').each(function() {
        const wt = parseFloat($(this).data('wt')) || 0;
        const reqKg = ((wt * mtr) / 1000) * mult;
        $(this).text(reqKg.toFixed(2) + ' Kg');
    });
    $('#calcGrossTotal').text(grossSum.toFixed(2) + ' Kg');
}

recomputeBatch();
</script>
